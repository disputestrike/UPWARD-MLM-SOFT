<?php
declare(strict_types=1);

require_once __DIR__.'/auth.php';
require_once __DIR__.'/mailer.php';

function business_current_person(): ?array
{
    static $cache = false;
    if ($cache !== false) return $cache;
    $personRef = trim((string)($_SESSION['m_person_ref'] ?? ''));
    if ($personRef === '') return $cache = null;
    if (!session_activity_ok()) { auth_expire_identity(); return $cache = null; }   /* idle: the sign-in ends, the bag stays */
    $db = db();
    if (!$db) return $cache = null;
    $stmt = $db->prepare("SELECT person.*,UNIX_TIMESTAMP(credentials.password_changed_at) business_password_changed_ts
      FROM m_people person JOIN m_account_credentials credentials ON credentials.person_ref=person.person_ref
      WHERE person.person_ref=? AND person.account_kind='distributor' AND person.status='active' AND credentials.status='active' LIMIT 1");
    $stmt->bind_param('s', $personRef);
    if (!$stmt->execute()) return $cache = null;
    $person = $stmt->get_result()->fetch_assoc() ?: null;
    if (!$person) return $cache = null;
    /* A password change signs out every session that started before it (other phones and
       browsers); the session that made the change is renewed by business_change_password(). */
    $changed = (int)($person['business_password_changed_ts'] ?? 0);
    $signedIn = (int)($_SESSION['m_business_login_at'] ?? 0);
    unset($person['business_password_changed_ts']);
    if ($signedIn > 0 && $changed > $signedIn + 5) { auth_logout(); return $cache = null; }
    return $cache = $person;
}

function business_require_login(): void
{
    $person = business_current_person();
    if (!$person) { header('Location: /m/business-login.php'); exit; }
    /* the Brand Partner Agreement comes before anything else in the Business Center */
    if (function_exists('bp_agreement_require') && ($db = db())) bp_agreement_require($db, $person);
}

function business_set_session(array $person): void
{
    if (session_status() === PHP_SESSION_ACTIVE && !headers_sent()) session_regenerate_id(true);
    $_SESSION['m_person_ref'] = (string)$person['person_ref'];
    $_SESSION['m_distributor_id'] = (string)$person['legacy_distributor_id'];
    $_SESSION['m_business_login_at'] = time();
    $_SESSION['m_last_seen'] = time();
    /* Prices and money follow the partner's own country once signed in (when the owner has
       enabled that country); otherwise the visitor's location or the default still applies. */
    if (function_exists('country_for_member') && function_exists('country_set_current')) {
        $home = country_for_member((string)$person['legacy_distributor_id']);
        if ($home !== '') country_set_current($home);
    }
}

/* The one answer to every failed Business Center sign-in. It never says whether the ID or email exists; it does say
   what a member carried over from the original system needs to know (go-live audit 2026-11-12, #67). */
const BUSINESS_LOGIN_FAILED = 'The ID/email or password is incorrect. First time since the move? Passwords from the old site do not carry over: use "Set your password" below.';

function business_login(string $login, string $password): array
{
    $db = db();
    $login = trim($login);
    if (!$db || $login === '' || $password === '') return [false, BUSINESS_LOGIN_FAILED];
    $email = strtolower($login);
    /* Some members from the original system share one email across several accounts; an email
       cannot say which of them is signing in, so those members sign in with their member ID. */
    if (strpos($login, '@') !== false && business_email_account_count($db, $email) > 1) {
        return [false, 'This email is on more than one Brand Partner account. Sign in with your member ID instead.'];
    }
    $stmt = $db->prepare(<<<'SQL'
SELECT person.*,credentials.password_hash,credentials.failed_attempts,credentials.locked_until
FROM m_people person JOIN m_account_credentials credentials ON credentials.person_ref=person.person_ref
WHERE person.account_kind='distributor' AND person.status='active' AND credentials.status='active'
  AND (person.legacy_distributor_id=? OR person.canonical_email=?)
LIMIT 1
SQL);
    $stmt->bind_param('ss', $login, $email);
    if (!$stmt->execute()) return [false, BUSINESS_LOGIN_FAILED];
    $person = $stmt->get_result()->fetch_assoc();
    /* Member IDs are public (they are in every referral link), so wrong passwords must never lock the ACCOUNT: anyone
       could keep a partner, or a whole team, out of the Business Center (go-live audit 2026-11-12, #48). Wrong tries
       are counted per member on the address they come from (8, then a 5-minute wait) and per address (12 in 15
       minutes); a successful sign-in is never counted. The account row is not touched by a failed sign-in. */
    $who = $person ? 'person:'.(string)$person['person_ref'] : $login;
    if (signin_waiting('business-login', $who, 12, 8)) return [false, 'Too many attempts. Please wait before retrying.'];
    if (!$person || !password_verify($password, (string)$person['password_hash'])) {
        signin_failed('business-login', $who, 12, 8);
        return [false, BUSINESS_LOGIN_FAILED];
    }
    $personRef = (string)$person['person_ref'];
    $success = $db->prepare('UPDATE m_account_credentials SET failed_attempts=0,locked_until=NULL,last_login_at=NOW() WHERE person_ref=?');
    $success->bind_param('s', $personRef);
    $success->execute();
    business_set_session($person);
    return [true, 'Signed in.'];
}

function business_email_account_count(mysqli $db, string $email): int
{
    $stmt = $db->prepare("SELECT COUNT(*) FROM m_people WHERE account_kind='distributor' AND status='active' AND canonical_email=?");
    $stmt->bind_param('s', $email);
    if (!$stmt->execute()) return 0;
    return (int)($stmt->get_result()->fetch_row()[0] ?? 0);
}

/* Every active Brand Partner on this email address: [member_id, display_name], up to ten (for "forgot my member ID"). */
function business_member_ids_for_email(string $email): array
{
    $db = db();
    if (!$db) return [];
    $stmt = $db->prepare("SELECT legacy_distributor_id member_id,display_name FROM m_people WHERE account_kind='distributor' AND status='active' AND canonical_email=? ORDER BY legacy_distributor_id LIMIT 10");
    $stmt->bind_param('s', $email);
    return $stmt->execute() ? $stmt->get_result()->fetch_all(MYSQLI_ASSOC) : [];
}

/* Returns the member ID reminder message fields from matching account rows. */
function business_member_ids_message(array $rows): array
{
    $one = count($rows) === 1;
    $lines = array_map(static fn($r) => email_mono((string)$r['member_id']).(trim((string)$r['display_name']) !== '' ? ' ('.esc(notify_first_name((string)$r['display_name'])).')' : ''), $rows);
    $base = function_exists('canonical_base_url') ? rtrim(canonical_base_url(), '/') : '';
    return ['subject' => 'Your Upward member ID', 'heading' => $one ? 'Your member ID' : 'Your member IDs',
        'paragraphs' => [], 'cta' => ['label' => 'Go to sign in', 'url' => $base.'/m/business-login.php'],
        'opts' => ['preheader' => $one ? 'The member ID linked to this email.' : 'The member IDs linked to this email.', 'blocks' => [
            eui_p($one ? 'Here is the member ID linked to this email:' : 'Here are the member IDs linked to this email:'),
            eui_p(implode('<br>', $lines)),
            eui_p('Use '.($one ? 'it' : 'one').' with your password to sign in to the Business Center. If you have not set a password yet, or forgot it, use the link on the sign-in page and we will email you a new one. If you did not ask for this, you can ignore this email.'),
        ]]];
}

/* j*****@gmail.com: enough for a member to recognise their own address. */
function business_mask_email(string $email): string
{
    if (!str_contains($email, '@')) return '';
    [$user, $domain] = explode('@', $email, 2);
    return mb_substr($user, 0, 1).str_repeat('*', max(3, min(8, mb_strlen($user) - 1))).'@'.$domain;
}

/*
 * A Brand Partner who exists (almost always one carried over from the original system) but has
 * not set a password on the new Business Center. Their old password is never accepted: the old
 * system stored passwords unprotected on a server that was compromised. Looked up by member ID,
 * or by email when exactly one account uses it. Returns member_id, email and email_masked, or null.
 */
function business_needs_setup(string $login): ?array
{
    $db = db();
    $login = trim($login);
    if (!$db || $login === '') return null;
    $byEmail = str_contains($login, '@');
    if ($byEmail && business_email_account_count($db, strtolower($login)) !== 1) return null;
    $stmt = $db->prepare(
        "SELECT person.legacy_distributor_id,person.canonical_email FROM m_people person
         LEFT JOIN m_account_credentials credentials ON credentials.person_ref=person.person_ref AND credentials.status='active'
         WHERE person.account_kind='distributor' AND person.status='active' AND credentials.person_ref IS NULL
           AND ".($byEmail ? 'person.canonical_email=?' : 'person.legacy_distributor_id=?')." LIMIT 1");
    $value = $byEmail ? strtolower($login) : $login;
    $stmt->bind_param('s', $value);
    if (!$stmt->execute()) return null;
    $row = $stmt->get_result()->fetch_assoc();
    if (!$row) return null;
    $email = strtolower(trim((string)$row['canonical_email']));
    $valid = (bool)filter_var($email, FILTER_VALIDATE_EMAIL);
    /* An address on more than two accounts is not a family mailbox but a stack: whoever holds it could open every one
       of those Business Centers, so those accounts are set up through support, who checks who the person is. */
    if ($valid && business_email_account_count($db, $email) > 2) $valid = false;
    return ['member_id' => (string)$row['legacy_distributor_id'], 'email' => $valid ? $email : '', 'email_masked' => $valid ? business_mask_email($email) : ''];
}

/* Send the one-time setup link to the email already on the account. The member does not type
   an address, and the link only ever reaches the inbox on file. */
function business_setup_send(string $memberId): bool
{
    $person = business_needs_setup($memberId);
    if (!$person || $person['email'] === '') return false;
    return business_claim_request($person['member_id'], $person['email']);
}

/* The active Brand Partner with this member ID and email, or null. */
function business_claim_person(mysqli $db, string $memberId, string $email): ?array
{
    $stmt = $db->prepare("SELECT person_ref,display_name FROM m_people
      WHERE account_kind='distributor' AND status='active' AND legacy_distributor_id=? AND canonical_email=? LIMIT 1");
    $stmt->bind_param('ss', $memberId, $email);
    if (!$stmt->execute()) return null;
    return $stmt->get_result()->fetch_assoc() ?: null;
}

/* Issue a one-time activation token (only its hash is stored) and retire any earlier one.
   Returns [$token, $claimRef] or null. */
function business_claim_token_issue(mysqli $db, string $personRef, int $ttlSeconds): ?array
{
    $token = bin2hex(random_bytes(32));
    $tokenHash = hash('sha256', $token);
    $claimRef = 'CLAIM-'.strtoupper(bin2hex(random_bytes(12)));
    $ipSecret = trim((string)(getenv('APP_SECRET') ?: ''));
    if ($ipSecret === '') return null;
    $ipHash = hash_hmac('sha256', client_ip(), $ipSecret);
    $expires = date('Y-m-d H:i:s', time() + max(300, $ttlSeconds));
    if (!$db->begin_transaction()) return null;
    try {
        $invalidate = $db->prepare('UPDATE m_account_claim_tokens SET used_at=NOW() WHERE person_ref=? AND used_at IS NULL');
        $invalidate->bind_param('s', $personRef);
        $invalidate->execute();
        $insert = $db->prepare('INSERT INTO m_account_claim_tokens (claim_ref,person_ref,token_sha256,requested_ip_sha256,expires_at) VALUES (?,?,?,?,?)');
        $insert->bind_param('sssss', $claimRef, $personRef, $tokenHash, $ipHash, $expires);
        if (!$insert->execute()) throw new RuntimeException('claim_insert_failed');
        if (!$db->commit()) throw new RuntimeException('claim_commit_failed');
    } catch (Throwable $error) {
        $db->rollback();
        return null;
    }
    return [$token, $claimRef];
}

function business_claim_request(string $memberId, string $email): bool
{
    $db = db();
    $memberId = trim($memberId);
    $email = strtolower(trim($email));
    if (!$db || $memberId === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) return false;
    $person = business_claim_person($db, $memberId, $email);
    if (!$person) return true; // Enumeration-safe public response.
    /* An address on more than two accounts is set up through support (see business_needs_setup()): the same rule on
       this form, so the member-ID-and-email door cannot be used to open every account on a stacked mailbox. The
       answer the page gives is the same either way. */
    if (business_email_account_count($db, $email) > 2) return true;

    $lifetime = 3600;
    $issued = business_claim_token_issue($db, (string)$person['person_ref'], $lifetime);
    if (!$issued) return false;
    [$token, $claimRef] = $issued;
    $name = trim((string)$person['display_name']);
    $url = app_url().'/m/business-claim.php?t='.$token;
    [$subject, $html] = business_claim_email($name, $memberId, $url, $lifetime);
    return (bool)mail_enqueue($email, $name, 'business_claim', $subject, $html, 'business-claim:'.$claimRef);
}

/* Returns the account activation email subject and HTML from claim details. */
function business_claim_email(string $name, string $memberId, string $url, int $lifetime): array
{
    $html = email_render([
        'heading' => 'Activate your Business Center',
        'preheader' => 'Set your password to open your Business Center.',
        'greeting' => email_first_name($name),
        'blocks' => [
            eui_p('Use the button below to set your password and open your Business Center.'),
            eui_rows([['label' => 'Member ID', 'value_html' => email_mono($memberId)]]),
            eui_p(email_link_lifetime_line($lifetime).' Your account records stay as they are.'),
        ],
        'cta' => ['label' => 'Set my password', 'url' => $url],
        'signoff' => true,
    ]);
    return ['Activate your Upward Business Center', $html];
}

/*
 * Support sends one Brand Partner a link to set their password, to the email on their record (correct it first if it
 * is wrong). Used from Admin > Brand Partners after support has checked who the person is, so it also works for an
 * address shared by several accounts. The link lasts 48 hours and replaces any earlier one. Recorded in the member's
 * history. Returns [ok, message].
 */
function business_setup_send_by_support(mysqli $db, string $memberId, string $operator): array
{
    $stmt = $db->prepare("SELECT person.person_ref,person.display_name,person.canonical_email,credentials.person_ref has_password FROM m_people person
        LEFT JOIN m_account_credentials credentials ON credentials.person_ref=person.person_ref AND credentials.status='active'
        WHERE person.account_kind='distributor' AND person.status='active' AND person.legacy_distributor_id=? LIMIT 1");
    if (!$stmt) return [false, 'The member could not be read.'];
    $stmt->bind_param('s', $memberId);
    if (!$stmt->execute()) return [false, 'The member could not be read.'];
    $person = $stmt->get_result()->fetch_assoc();
    if (!$person) return [false, 'Only an active Brand Partner can be sent a link.'];
    $email = strtolower(trim((string)$person['canonical_email']));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) return [false, 'This member has no usable email address. Correct it in the profile first.'];
    if (function_exists('mail_can_send') && !mail_can_send()) return [false, 'Email cannot be sent yet (Admin > Launch checklist, Email). Nothing was sent.'];
    $lifetime = 48 * 3600;
    $issued = business_claim_token_issue($db, (string)$person['person_ref'], $lifetime);
    if (!$issued) return [false, 'The link could not be made. Nothing was sent.'];
    [$token, $claimRef] = $issued;
    $url = app_url().'/m/business-claim.php?t='.$token;
    $setUp = !empty($person['has_password']);
    [$subject, $html] = business_setup_link_email((string)$person['display_name'], $memberId, $url, $lifetime, $setUp);
    if (!mail_enqueue($email, trim((string)$person['display_name']), 'business_claim', $subject, $html, 'business-claim:'.$claimRef)) return [false, 'The email could not be queued. Nothing was sent.'];
    if (function_exists('members_audit')) {
        try { members_audit($db, 'member', $memberId, 'setup_link_sent', ['to' => business_mask_email($email), 'claim_ref' => $claimRef], 'Sent by support', $operator); } catch (Throwable $e) { /* the email is already queued */ }
    }
    return [true, 'A link was sent to '.business_mask_email($email).'. It lasts 48 hours.'];
}

/* Returns the support setup link email subject and HTML from account details. */
function business_setup_link_email(string $displayName, string $memberId, string $url, int $lifetime, bool $setUp): array
{
    $html = email_render([
        'heading' => 'Your Business Center link',
        'preheader' => 'Here is the sign-in link you asked for.',
        'greeting' => email_first_name($displayName),
        'blocks' => [
            eui_p('Here is the link you asked for. It lets you '.($setUp ? 'set a new password for' : 'set up').' your Business Center. '.email_link_lifetime_line($lifetime)),
            eui_rows([['label' => 'Member ID', 'value_html' => email_mono($memberId)]]),
            eui_p('Your account, your team and your history stay as they are. If you did not ask for it, you can ignore this email.'),
        ],
        'cta' => ['label' => 'Open my Business Center', 'url' => $url],
        'signoff' => true,
    ]);
    return ['Your Upward Business Center link', $html];
}

/* Has this Brand Partner set a password on the new Business Center, and when did they last sign in? */
function business_setup_state(mysqli $db, string $memberId): array
{
    $stmt = $db->prepare("SELECT credentials.created_at,credentials.last_login_at FROM m_people person
        JOIN m_account_credentials credentials ON credentials.person_ref=person.person_ref AND credentials.status='active'
        WHERE person.account_kind='distributor' AND person.legacy_distributor_id=? LIMIT 1");
    if (!$stmt) return ['set_up' => false, 'since' => '', 'last_login' => ''];
    $stmt->bind_param('s', $memberId);
    $row = $stmt->execute() ? $stmt->get_result()->fetch_assoc() : null;
    return ['set_up' => (bool)$row, 'since' => (string)($row['created_at'] ?? ''), 'last_login' => (string)($row['last_login_at'] ?? '')];
}

/* Is this setup link still good (not used, not expired)? Lets the page say so before anyone types a password. */
function business_claim_token_valid(string $token): bool
{
    $db = db();
    if (!$db || !preg_match('/^[a-f0-9]{64}$/', $token)) return false;
    $stmt = $db->prepare('SELECT 1 FROM m_account_claim_tokens WHERE token_sha256=? AND used_at IS NULL AND expires_at>NOW() LIMIT 1');
    $hash = hash('sha256', $token);
    $stmt->bind_param('s', $hash);
    return $stmt->execute() && (bool)$stmt->get_result()->fetch_row();
}

function business_claim_complete(string $token, string $password): array
{
    $db = db();
    if (!$db || !preg_match('/^[a-f0-9]{64}$/', $token) || strlen($password) < 12) {
        return [false, 'The activation link is invalid, expired, or the password is too short.'];
    }
    $tokenHash = hash('sha256', $token);
    if (!$db->begin_transaction()) return [false, 'Could not activate access right now.'];
    try {
        $stmt = $db->prepare('SELECT person_ref FROM m_account_claim_tokens WHERE token_sha256=? AND used_at IS NULL AND expires_at>NOW() LIMIT 1 FOR UPDATE');
        $stmt->bind_param('s', $tokenHash);
        if (!$stmt->execute()) throw new RuntimeException('claim_lookup_failed');
        $claim = $stmt->get_result()->fetch_assoc();
        if (!$claim) throw new RuntimeException('claim_invalid');
        $personRef = (string)$claim['person_ref'];
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $credential = $db->prepare(<<<'SQL'
INSERT INTO m_account_credentials (person_ref,password_hash,status,email_verified_at,password_changed_at)
VALUES (?,?,'active',NOW(),NOW())
ON DUPLICATE KEY UPDATE password_hash=VALUES(password_hash),status='active',email_verified_at=NOW(),password_changed_at=NOW(),failed_attempts=0,locked_until=NULL
SQL);
        $credential->bind_param('ss', $personRef, $hash);
        if (!$credential->execute()) throw new RuntimeException('credential_write_failed');
        $used = $db->prepare('UPDATE m_account_claim_tokens SET used_at=NOW() WHERE token_sha256=? AND used_at IS NULL');
        $used->bind_param('s', $tokenHash);
        if (!$used->execute() || $used->affected_rows !== 1) throw new RuntimeException('claim_use_failed');
        $personStmt = $db->prepare('SELECT * FROM m_people WHERE person_ref=? LIMIT 1');
        $personStmt->bind_param('s', $personRef);
        $personStmt->execute();
        $person = $personStmt->get_result()->fetch_assoc();
        if (!$person || !$db->commit()) throw new RuntimeException('claim_commit_failed');
        business_set_session($person);
        return [true, 'Access activated.'];
    } catch (Throwable $error) {
        $db->rollback();
        return [false, 'The activation link is invalid or expired.'];
    }
}

/*
 * Welcome a Brand Partner enrolled by their sponsor: the same one-time activation link as
 * business_claim_request() (it proves the new partner owns the email), valid for 48 hours
 * because the person did not ask for it, plus the link to pay their reserved pack order.
 */
function business_welcome_invite(string $memberId, string $email, string $sponsorName, string $payUrl = ''): bool
{
    $db = db();
    $memberId = trim($memberId);
    $email = strtolower(trim($email));
    if (!$db || $memberId === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) return false;
    $person = business_claim_person($db, $memberId, $email);
    if (!$person) return false;
    $lifetime = 48 * 3600;
    $issued = business_claim_token_issue($db, (string)$person['person_ref'], $lifetime);
    if (!$issued) return false;
    [$token, $claimRef] = $issued;
    $name = trim((string)$person['display_name']);
    $url = app_url().'/m/business-claim.php?t='.$token;
    [$subject, $html] = business_welcome_email($name, $memberId, $sponsorName, $payUrl, $url, $lifetime);
    return (bool)mail_enqueue($email, $name, 'business_claim', $subject, $html, 'business-welcome:'.$claimRef);
}

/* Returns the welcome activation email subject and HTML from invite details. */
function business_welcome_email(string $name, string $memberId, string $sponsorName, string $payUrl, string $url, int $lifetime): array
{
    $blocks = [
        eui_p('Your Brand Partner account is ready. Set your password to open your Business Center, where you see your team, orders, statements and payouts.'),
        eui_rows(array_merge([['label' => 'Member ID', 'value_html' => email_mono($memberId)]], trim($sponsorName) !== '' ? [['label' => 'Enrolled by', 'value' => trim($sponsorName)]] : [])),
        eui_p(email_link_lifetime_line($lifetime).' Use your member ID and this email there.'),
    ];
    if ($payUrl !== '') {
        $blocks[] = eui_p('Your first pack order is reserved. You can pay for it by bank transfer, or by card where available: '.eui_link('pay for your pack', $payUrl).'.');
    }
    $html = email_render([
        'heading' => 'Welcome to Upward',
        'preheader' => 'Your Brand Partner account is ready.',
        'greeting' => email_first_name($name),
        'blocks' => $blocks,
        'cta' => ['label' => 'Activate my Business Center', 'url' => $url],
        'signoff' => true,
    ]);
    return ['Welcome to Upward: activate your Business Center', $html];
}

/*
 * Change a signed-in Brand Partner's password. The current password is required; eight wrong
 * ones pause password changes for 30 minutes (only someone already signed in as this partner
 * can cause that; sign-in itself never locks the account). Every other session is signed out (see
 * business_current_person()); this one is renewed. Returns [ok, message].
 */
function business_change_password(string $personRef, string $current, string $new, string $confirm): array
{
    $db = db();
    if (!$db || $personRef === '') return [false, 'Could not change your password right now.'];
    if (strlen($new) < 12) return [false, 'Use at least 12 characters for your new password.'];
    if (strlen($new) > 200) return [false, 'Use at most 200 characters for your new password.'];
    if (!hash_equals($new, $confirm)) return [false, 'The new passwords do not match.'];
    if (hash_equals($new, $current)) return [false, 'Choose a password different from your current one.'];
    $stmt = $db->prepare("SELECT credentials.password_hash,credentials.locked_until,person.legacy_distributor_id,person.canonical_email,person.display_name
      FROM m_account_credentials credentials JOIN m_people person ON person.person_ref=credentials.person_ref
      WHERE credentials.person_ref=? AND credentials.status='active' AND person.status='active' LIMIT 1");
    $stmt->bind_param('s', $personRef);
    if (!$stmt->execute()) return [false, 'Could not change your password right now.'];
    $row = $stmt->get_result()->fetch_assoc();
    if (!$row) return [false, 'Could not change your password right now.'];
    if (!empty($row['locked_until']) && strtotime((string)$row['locked_until']) > time()) return [false, 'Too many wrong passwords. Wait 30 minutes and try again.'];
    if (!password_verify($current, (string)$row['password_hash'])) {
        $fail = $db->prepare("UPDATE m_account_credentials SET failed_attempts=failed_attempts+1,
          locked_until=CASE WHEN failed_attempts+1>=8 THEN DATE_ADD(NOW(),INTERVAL 30 MINUTE) ELSE locked_until END WHERE person_ref=?");
        $fail->bind_param('s', $personRef);
        @$fail->execute();
        return [false, 'Your current password is not correct.'];
    }
    $hash = password_hash($new, PASSWORD_DEFAULT);
    $update = $db->prepare("UPDATE m_account_credentials SET password_hash=?,password_changed_at=NOW(),failed_attempts=0,locked_until=NULL WHERE person_ref=? AND status='active'");
    $update->bind_param('ss', $hash, $personRef);
    if (!$update->execute() || $update->affected_rows !== 1) return [false, 'Could not change your password right now.'];
    if (session_status() === PHP_SESSION_ACTIVE && !headers_sent()) session_regenerate_id(true);
    $_SESSION['m_business_login_at'] = time();
    $_SESSION['m_last_seen'] = time();
    $memberId = (string)$row['legacy_distributor_id'];
    if (function_exists('members_audit')) {
        try { members_audit($db, 'member', $memberId, 'password_changed', [], 'Brand Partner changed their own password', 'partner:'.$memberId); } catch (Throwable $error) { /* the change stands; the audit table is optional here */ }
    }
    $email = (string)$row['canonical_email'];
    if (filter_var($email, FILTER_VALIDATE_EMAIL) && function_exists('mail_enqueue') && function_exists('email_render')) {
        $now = time();
        [$subject, $html] = business_password_changed_email((string)$row['display_name'], $memberId, $now);
        @mail_enqueue($email, (string)$row['display_name'], 'account_password_changed', $subject, $html, 'password-changed:'.$personRef.':'.$now);
    }
    return [true, 'Password changed. Other phones and browsers were signed out.'];
}

/* Returns the password change email subject and HTML from member details. The date and the time are both in the
   partner's own zone (their profile country; the Settings default zone when it is not set). $country, when given,
   stands in for the profile country (the Admin preview's sample member has no profile). */
function business_password_changed_email(string $displayName, string $memberId, int $now, string $country = ''): array
{
    if ($country === '' && function_exists('country_for_member')) $country = (string)country_for_member($memberId);
    $zone = email_country_zone($country);
    try { $local = (new DateTimeImmutable('@'.$now))->setTimezone(new DateTimeZone($zone)); }
    catch (Throwable $error) { $zone = 'America/Chicago'; $local = (new DateTimeImmutable('@'.$now))->setTimezone(new DateTimeZone($zone)); }
    $html = email_render([
        'heading' => 'Your password was changed',
        'preheader' => 'If this was not you, reset it now.',
        'greeting' => email_first_name($displayName),
        'blocks' => [
            eui_p('The password for your Business Center (member '.email_mono($memberId, false).') was changed on '.esc($local->format('M j, Y')).' at '.esc(email_time($now, $zone)).'. Other phones and browsers were signed out.'),
            eui_p('If this was you, you are all set. If it was not, reset your password now and reply to this email so we can help.'),
        ],
        'cta' => ['label' => 'Open the Business Center', 'url' => app_url().'/m/business-login.php'],
        'signoff' => true,
    ]);
    return ['Your Business Center password was changed', $html];
}
