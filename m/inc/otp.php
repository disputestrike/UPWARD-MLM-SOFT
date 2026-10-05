<?php
declare(strict_types=1);

require_once __DIR__.'/sms.php';

function otp_secret(): string
{
    if (function_exists('_app_secret')) {
        $secret = (string)_app_secret();
        if ($secret !== '') return $secret;
    }
    $secret = (string)(getenv('APP_SECRET') ?: '');
    return strlen($secret) >= 32 ? $secret : '';
}

function otp_hash(string $phone, string $purpose, string $code): string
{
    return hash_hmac('sha256', $phone.'|'.$purpose.'|'.$code, otp_secret());
}

function otp_purpose(string $purpose): string
{
    $purpose = preg_replace('/[^a-z0-9_.-]/', '_', strtolower(trim($purpose))) ?? '';
    return substr($purpose !== '' ? $purpose : 'general', 0, 40);
}

function otp_issue(mysqli $db, string $phone, string $purpose): bool
{
    $phone = sms_normalize_phone($phone);
    $purpose = otp_purpose($purpose);
    if ($phone === '' || otp_secret() === '') return false;

    $limit = mysqli_prepare($db, 'SELECT COUNT(*) c FROM m_otp_codes WHERE phone=? AND purpose=? AND created_at>=NOW()-INTERVAL 15 MINUTE');
    if (!$limit) return false;
    mysqli_stmt_bind_param($limit, 'ss', $phone, $purpose);
    mysqli_stmt_execute($limit);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($limit));
    if ((int)($row['c'] ?? 0) >= 3) return false;

    $code = (string)random_int(100000, 999999);
    if (app_env() !== 'production') $GLOBALS['upward_last_otp'][$phone][$purpose] = $code;
    $hash = otp_hash($phone, $purpose, $code);
    $stmt = mysqli_prepare($db, 'INSERT INTO m_otp_codes (phone,purpose,code_hash,expires_at) VALUES (?,?,?,NOW()+INTERVAL 10 MINUTE)');
    if (!$stmt) return false;
    mysqli_stmt_bind_param($stmt, 'sss', $phone, $purpose, $hash);
    if (!mysqli_stmt_execute($stmt)) return false;
    return sms_send($phone, 'Your Upward verification code is '.$code.'. It expires in 10 minutes.', $purpose === 'phone_register' ? 'otp' : $purpose);
}

function otp_verify(mysqli $db, string $phone, string $purpose, string $code): bool
{
    $phone = sms_normalize_phone($phone);
    $purpose = otp_purpose($purpose);
    $code = trim($code);
    if ($phone === '' || !preg_match('/^\d{6}$/', $code) || otp_secret() === '') return false;

    if (!$db->begin_transaction()) return false;
    try {
        $stmt = mysqli_prepare($db, 'SELECT id,code_hash,expires_at,attempts,used_at FROM m_otp_codes WHERE phone=? AND purpose=? ORDER BY id DESC LIMIT 1 FOR UPDATE');
        if (!$stmt) throw new RuntimeException('otp_prepare');
        mysqli_stmt_bind_param($stmt, 'ss', $phone, $purpose);
        if (!mysqli_stmt_execute($stmt)) throw new RuntimeException('otp_select');
        $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        if (!$row || !empty($row['used_at']) || strtotime((string)$row['expires_at']) < time() || (int)$row['attempts'] >= 5) {
            mysqli_commit($db);
            return false;
        }
        $id = (int)$row['id'];
        $ok = hash_equals((string)$row['code_hash'], otp_hash($phone, $purpose, $code));
        if ($ok) {
            $up = mysqli_prepare($db, 'UPDATE m_otp_codes SET used_at=NOW(), attempts=attempts+1 WHERE id=? AND used_at IS NULL');
        } else {
            $up = mysqli_prepare($db, 'UPDATE m_otp_codes SET attempts=attempts+1 WHERE id=?');
        }
        if (!$up) throw new RuntimeException('otp_update_prepare');
        mysqli_stmt_bind_param($up, 'i', $id);
        if (!mysqli_stmt_execute($up)) throw new RuntimeException('otp_update');
        mysqli_commit($db);
        return $ok;
    } catch (Throwable $e) {
        @mysqli_rollback($db);
        return false;
    }
}
