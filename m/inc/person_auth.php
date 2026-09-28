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
    if (!session_activity_ok()) { auth_logout(); return $cache = null; }
    $db = db();
    if (!$db) return $cache = null;
    $stmt = $db->prepare("SELECT person.* FROM m_people person JOIN m_account_credentials credentials ON credentials.person_ref=person.person_ref
      WHERE person.person_ref=? AND person.account_kind='distributor' AND person.status='active' AND credentials.status='active' LIMIT 1");
    $stmt->bind_param('s', $personRef);
    if (!$stmt->execute()) return $cache = null;
    return $cache = ($stmt->get_result()->fetch_assoc() ?: null);
}

function business_require_login(): void
{
    if (business_current_person()) return;
    header('Location: /m/business-login.php');
    exit;
}

function business_set_session(array $person): void
{
    if (session_status() === PHP_SESSION_ACTIVE && !headers_sent()) session_regenerate_id(true);
    $_SESSION['m_person_ref'] = (string)$person['person_ref'];
    $_SESSION['m_distributor_id'] = (string)$person['legacy_distributor_id'];
    $_SESSION['m_business_login_at'] = time();
    $_SESSION['m_last_seen'] = time();
}

function business_login(string $login, string $password): array
{
    $db = db();
    $login = trim($login);
    if (!$db || $login === '' || $password === '') return [false, 'The ID/email or password is incorrect.'];
    $email = strtolower($login);
    $stmt = $db->prepare(<<<'SQL'
SELECT person.*,credentials.password_hash,credentials.failed_attempts,credentials.locked_until
FROM m_people person JOIN m_account_credentials credentials ON credentials.person_ref=person.person_ref
WHERE person.account_kind='distributor' AND person.status='active' AND credentials.status='active'
  AND (person.legacy_distributor_id=? OR person.canonical_email=?)
LIMIT 1
SQL);
    $stmt->bind_param('ss', $login, $email);
    if (!$stmt->execute()) return [false, 'The ID/email or password is incorrect.'];
    $person = $stmt->get_result()->fetch_assoc();
    if (!$person || (!empty($person['locked_until']) && strtotime((string)$person['locked_until']) > time())
        || !password_verify($password, (string)$person['password_hash'])) {
        if ($person) {
            $personRef = (string)$person['person_ref'];
            $fail = $db->prepare("UPDATE m_account_credentials SET failed_attempts=failed_attempts+1,
              locked_until=CASE WHEN failed_attempts+1>=8 THEN DATE_ADD(NOW(),INTERVAL 30 MINUTE) ELSE locked_until END WHERE person_ref=?");
            $fail->bind_param('s', $personRef);
            @$fail->execute();
        }
        return [false, 'The ID/email or password is incorrect.'];
    }
    $personRef = (string)$person['person_ref'];
    $success = $db->prepare('UPDATE m_account_credentials SET failed_attempts=0,locked_until=NULL,last_login_at=NOW() WHERE person_ref=?');
    $success->bind_param('s', $personRef);
    $success->execute();
    business_set_session($person);
    return [true, 'Signed in.'];
}

function business_claim_request(string $memberId, string $email): bool
{
    $db = db();
    $memberId = trim($memberId);
    $email = strtolower(trim($email));
    if (!$db || $memberId === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) return false;
    $stmt = $db->prepare("SELECT person_ref,display_name FROM m_people
      WHERE account_kind='distributor' AND status='active' AND legacy_distributor_id=? AND canonical_email=? LIMIT 1");
    $stmt->bind_param('ss', $memberId, $email);
    if (!$stmt->execute()) return false;
    $person = $stmt->get_result()->fetch_assoc();
    if (!$person) return true; // Enumeration-safe public response.

    $personRef = (string)$person['person_ref'];
    $token = bin2hex(random_bytes(32));
    $tokenHash = hash('sha256', $token);
    $claimRef = 'CLAIM-'.strtoupper(bin2hex(random_bytes(12)));
    $ipSecret = trim((string)(getenv('APP_SECRET') ?: ''));
    if ($ipSecret === '') return false;
    $ipHash = hash_hmac('sha256', client_ip(), $ipSecret);
    $expires = date('Y-m-d H:i:s', time() + 3600);
    if (!$db->begin_transaction()) return false;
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
        return false;
    }
    $name = trim((string)$person['display_name']);
    $url = app_url().'/m/business-claim.php?t='.$token;
    $body = '<p>Confirm this email to securely activate the Upward Business Center for member <b>'.esc($memberId).'</b>.</p>'
      .'<p>This one-time link expires in one hour. Existing genealogy, order, volume, rank, and commission records are not changed by activation.</p>';
    $html = email_layout('Activate your Upward Business Center', $body, ['label' => 'Activate business access', 'url' => $url]);
    return (bool)mail_enqueue($email, $name, 'business_claim', 'Activate your Upward Business Center', $html, 'business-claim:'.$claimRef);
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
