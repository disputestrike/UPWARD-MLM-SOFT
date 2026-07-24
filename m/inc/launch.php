<?php
declare(strict_types=1);

require_once __DIR__.'/lib.php';

const LAUNCH_SOURCE = 'founding-pilot-v1';
const LAUNCH_LEGAL_VERSION = 'founding-pilot-2026-07-24';

function launch_cohort_options(): array {
    return [
        'dfw_40_54' => 'I am 40–54 and live in DFW',
        'dfw_other' => 'I live in DFW and am another age',
        'outside_40_54' => 'I am 40–54 and live elsewhere',
        'outside_other' => 'None of these',
    ];
}

function launch_friction_options(): array {
    return [
        'too_many_choices' => 'Too many products and choices',
        'forget_routine' => 'I forget to stay consistent',
        'unclear_labels' => 'I do not trust or understand labels',
        'subscription_risk' => 'Subscriptions feel hard to control',
        'other' => 'Something else',
    ];
}

function launch_csrf_token(): string {
    if (empty($_SESSION['launch_csrf'])) {
        $_SESSION['launch_csrf'] = bin2hex(random_bytes(24));
    }
    return (string)$_SESSION['launch_csrf'];
}

function launch_csrf_ok($token): bool {
    return is_string($token)
        && !empty($_SESSION['launch_csrf'])
        && hash_equals((string)$_SESSION['launch_csrf'], $token);
}

function launch_validate(array $input): array {
    $email = strtolower(trim((string)($input['email'] ?? '')));
    $cohort = (string)($input['cohort_fit'] ?? '');
    $friction = (string)($input['routine_friction'] ?? '');

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return [false, 'Enter a valid email address.'];
    }
    if (disposable_email($email)) {
        return [false, 'Use a permanent email address so we can reach you.'];
    }
    if (!array_key_exists($cohort, launch_cohort_options())) {
        return [false, 'Choose the option that best describes you.'];
    }
    if (!array_key_exists($friction, launch_friction_options())) {
        return [false, 'Choose the biggest obstacle to your routine.'];
    }
    if ((string)($input['marketing_consent'] ?? '') !== '1') {
        return [false, 'Confirm that you want founding-pilot email updates.'];
    }
    if (trim((string)($input['company'] ?? '')) !== '') {
        return [false, 'We could not accept that submission.'];
    }

    return [true, [
        'email' => $email,
        'cohort_fit' => $cohort,
        'routine_friction' => $friction,
    ]];
}

function launch_ip_hash(): string {
    $secret = (string)(getenv('APP_SECRET') ?: '');
    if (strlen($secret) < 32) {
        return '';
    }
    return hash_hmac('sha256', client_ip(), $secret);
}

function launch_attribution_value(array $attribution, string $key, int $max): string {
    return mb_substr(trim((string)($attribution[$key] ?? '')), 0, $max);
}

function launch_waitlist_submit(array $input): array {
    [$valid, $result] = launch_validate($input);
    if (!$valid) {
        return [false, (string)$result, 422];
    }

    $ipHash = launch_ip_hash();
    if ($ipHash === '' && app_is_production()) {
        return [false, 'The founding list is temporarily unavailable. Please try again later.', 503];
    }
    if (!rate_limit('launch:'.$ipHash, 5, 3600)) {
        return [false, 'Too many attempts. Please wait before trying again.', 429];
    }

    $db = db();
    if (!$db) {
        return [false, 'The founding list is temporarily unavailable. Please try again later.', 503];
    }

    $attribution = attribution();
    $email = $result['email'];
    $cohort = $result['cohort_fit'];
    $friction = $result['routine_friction'];
    $source = LAUNCH_SOURCE;
    $utmSource = launch_attribution_value($attribution, 'source', 120);
    $utmMedium = launch_attribution_value($attribution, 'medium', 120);
    $utmCampaign = launch_attribution_value($attribution, 'campaign', 120);
    $utmContent = launch_attribution_value($attribution, 'content', 120);
    $utmTerm = launch_attribution_value($attribution, 'term', 120);
    $referrer = launch_attribution_value($attribution, 'referrer', 300);
    $landing = launch_attribution_value($attribution, 'landing', 200);
    $legalVersion = LAUNCH_LEGAL_VERSION;

    mysqli_begin_transaction($db);
    try {
        $waitlist = mysqli_prepare($db, <<<'SQL'
INSERT INTO m_launch_waitlist
  (email,cohort_fit,routine_friction,source,utm_source,utm_medium,utm_campaign,utm_content,utm_term,referrer,landing,ip_hash,consented_at)
VALUES (?,?,?,?,?,?,?,?,?,?,?,?,NOW())
ON DUPLICATE KEY UPDATE
  cohort_fit=VALUES(cohort_fit),
  routine_friction=VALUES(routine_friction),
  ip_hash=VALUES(ip_hash),
  consented_at=VALUES(consented_at),
  updated_at=NOW()
SQL);
        if (!$waitlist) {
            throw new RuntimeException('waitlist_prepare');
        }
        mysqli_stmt_bind_param(
            $waitlist,
            'ssssssssssss',
            $email,
            $cohort,
            $friction,
            $source,
            $utmSource,
            $utmMedium,
            $utmCampaign,
            $utmContent,
            $utmTerm,
            $referrer,
            $landing,
            $ipHash
        );
        if (!mysqli_stmt_execute($waitlist)) {
            throw new RuntimeException('waitlist_write');
        }

        $consent = mysqli_prepare($db, <<<'SQL'
INSERT INTO m_marketing_consent_events
  (email,channel,action,source,legal_version,ip_hash)
VALUES (?,'email','granted',?,?,?)
SQL);
        if (!$consent) {
            throw new RuntimeException('consent_prepare');
        }
        mysqli_stmt_bind_param($consent, 'ssss', $email, $source, $legalVersion, $ipHash);
        if (!mysqli_stmt_execute($consent)) {
            throw new RuntimeException('consent_write');
        }

        mysqli_commit($db);
    } catch (Throwable $error) {
        mysqli_rollback($db);
        error_log('Launch waitlist write failed: '.$error->getMessage());
        return [false, 'The founding list is temporarily unavailable. Please try again later.', 503];
    }

    $_SESSION['launch_joined'] = true;
    return [true, 'You are on the founding list.', 200];
}
