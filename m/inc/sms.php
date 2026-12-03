<?php
declare(strict_types=1);

require_once __DIR__.'/lib.php';

function sms_normalize_phone(string $phone): string
{
    $phone = trim($phone);
    if ($phone === '') return '';
    $phone = preg_replace('/[\s().-]+/', '', $phone) ?? '';
    if (str_starts_with($phone, '00')) $phone = '+'.substr($phone, 2);
    if (preg_match('/^0[789][01][0-9]{8}$/', $phone)) return '+234'.substr($phone, 1);
    if (preg_match('/^234[789][01][0-9]{8}$/', $phone)) return '+'.$phone;
    if (preg_match('/^\+[1-9][0-9]{7,14}$/', $phone)) return $phone;
    return '';
}

function sms_redact_message(string $message, string $purpose): string
{
    $purpose = strtolower(trim($purpose));
    /* A link's query string can carry a signature (a signed order-status or receipt link): the log keeps the address only. */
    $message = preg_replace('~(https?://[^\s?#]+)[?#]\S*~i', '$1', $message) ?? $message;
    if (in_array($purpose, ['otp', 'handover'], true)) {
        return preg_replace('/\d{4,}/', '[redacted]', $message) ?? $message;
    }
    return $message;
}

function sms_log(mysqli $db, string $phone, string $purpose, string $provider, string $status, string $providerRef = '', string $error = '', string $message = ''): void
{
    $redacted = sms_redact_message($message, $purpose);
    $stmt = mysqli_prepare($db, 'INSERT INTO m_sms_log (phone,purpose,provider,status,provider_ref,error,message_redacted) VALUES (?,?,?,?,?,?,?)');
    if (!$stmt) return;
    mysqli_stmt_bind_param($stmt, 'sssssss', $phone, $purpose, $provider, $status, $providerRef, $error, $redacted);
    @mysqli_stmt_execute($stmt);
}

/* True when texts really go out: SMS_PROVIDER is termii and TERMII_API_KEY is set. Otherwise sms_send() only writes the
   text to m_sms_log and still returns true (phone codes rely on that), so a caller that tells someone "we sent you a
   text" asks this first. */
function sms_provider_live(): bool
{
    return strtolower(trim((string)getenv('SMS_PROVIDER'))) === 'termii' && trim((string)getenv('TERMII_API_KEY')) !== '';
}

/* Where Termii takes a text. Termii shows each account its API base URL in its dashboard; TERMII_BASE_URL holds it when
   it is not the long-standing https://api.ng.termii.com. Only an https address is used, or plain http on this machine
   (127.0.0.1 or localhost), which the tests use for a stand-in Termii so they never reach the real one. */
function sms_termii_endpoint(): string
{
    $base = rtrim(trim((string)getenv('TERMII_BASE_URL')), '/');
    if ($base === '' || !preg_match('#^(https://[a-z0-9.-]+|http://(127\.0\.0\.1|localhost))(:[0-9]{1,5})?$#i', $base)) $base = 'https://api.ng.termii.com';
    return $base.'/api/sms/send';
}

/* Termii's route: 'generic' (the default) or 'dnd', which also reaches numbers on the Do-Not-Disturb list and needs
   Termii to switch it on for the account. TERMII_CHANNEL picks it; anything else falls back to 'generic'. */
function sms_termii_channel(): string
{
    $channel = strtolower(trim((string)getenv('TERMII_CHANNEL')));
    return in_array($channel, ['generic', 'dnd'], true) ? $channel : 'generic';
}

function sms_send(string $phone, string $message, string $purpose): bool
{
    $db = db();
    $to = sms_normalize_phone($phone);
    $purpose = substr(preg_replace('/[^a-z0-9_.-]/', '_', strtolower(trim($purpose))) ?? '', 0, 40);
    if ($purpose === '') $purpose = 'general';
    if (!$db || $to === '') return false;

    if (sms_provider_live()) {
        $key = (string)getenv('TERMII_API_KEY');
        $payload = [
            'api_key' => $key,
            'to' => $to,
            'from' => trim((string)(getenv('TERMII_SENDER_ID') ?: '')) ?: 'Upward',
            'sms' => $message,
            'type' => 'plain',
            'channel' => sms_termii_channel(),
        ];
        $ch = curl_init(sms_termii_endpoint());
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 10,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
            CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_SLASHES),
        ]);
        $response = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        $decoded = is_string($response) ? json_decode($response, true) : null;
        $ref = is_array($decoded) ? (string)($decoded['message_id'] ?? $decoded['message'] ?? '') : '';
        $ok = $response !== false && $code >= 200 && $code < 300;
        sms_log($db, $to, $purpose, 'termii', $ok ? 'sent' : 'failed', substr($ref, 0, 190), $ok ? '' : ('http'.$code.($curlError ? ':'.$curlError : '')), $message);
        return $ok;
    }

    sms_log($db, $to, $purpose, 'log', 'logged', '', '', $message);
    return true;
}
