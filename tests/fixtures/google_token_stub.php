<?php
declare(strict_types=1);

/*
 * A stand-in for Google's OAuth 2.0 token endpoint (https://oauth2.googleapis.com/token), for the "google signin" section of
 * tests/close_gap_integration_test.php. It runs as its own router:
 *     GOOGLE_STUB_DIR=<dir> php -S 127.0.0.1:<port> tests/fixtures/google_token_stub.php
 * and the application reaches it only under APP_ENV=test, through GOOGLE_OAUTH_TOKEN_URL (google_endpoint() in
 * m/inc/google_signin.php). The application never loads this file, and nothing here touches the network.
 *
 * For each authorization code the test writes GOOGLE_STUB_DIR/code-<code>.json:
 *     {"challenge": the PKCE code_challenge the start page sent to Google, "redirect_uri": the one it sent,
 *      "claims": the ID token claims Google would sign}
 * A POST is answered the way Google documents it: 200 {access_token, expires_in, id_token, scope, token_type} when the
 * grant_type, client_id, client_secret, redirect_uri and the PKCE verifier (its S256 equals the challenge) all match; else
 * 400 invalid_grant / unsupported_grant_type or 401 invalid_client. A code works once. Each call is written to
 * GOOGLE_STUB_DIR/calls.log: what was sent, with the secret reduced to "matched or not".
 */
$dir = (string)getenv('GOOGLE_STUB_DIR');
if ($dir === '' || !is_dir($dir)) { http_response_code(404); return; }
header('Content-Type: application/json; charset=utf-8');
$reply = static function (int $status, array $body): void {
    http_response_code($status);
    echo json_encode($body, JSON_UNESCAPED_SLASHES);
    exit;
};
$b64 = static fn(string $bytes): string => rtrim(strtr(base64_encode($bytes), '+/', '-_'), '=');
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') $reply(405, ['error' => 'invalid_request']);

$sent = $_POST;
$code = (string)($sent['code'] ?? '');
$verifier = (string)($sent['code_verifier'] ?? '');
$secretOk = hash_equals((string)getenv('GOOGLE_CLIENT_SECRET'), (string)($sent['client_secret'] ?? ''));
file_put_contents($dir.'/calls.log', json_encode([
    'grant_type' => (string)($sent['grant_type'] ?? ''), 'client_id' => (string)($sent['client_id'] ?? ''), 'secret_matched' => $secretOk,
    'redirect_uri' => (string)($sent['redirect_uri'] ?? ''), 'code' => $code, 'verifier_length' => strlen($verifier),
    'content_type' => (string)($_SERVER['CONTENT_TYPE'] ?? ''),
], JSON_UNESCAPED_SLASHES)."\n", FILE_APPEND | LOCK_EX);

if (($sent['grant_type'] ?? '') !== 'authorization_code') $reply(400, ['error' => 'unsupported_grant_type']);
if (($sent['client_id'] ?? '') !== (string)getenv('GOOGLE_CLIENT_ID') || !$secretOk) $reply(401, ['error' => 'invalid_client', 'error_description' => 'The OAuth client was not found.']);
$file = $dir.'/code-'.preg_replace('/[^A-Za-z0-9_-]/', '', $code).'.json';
if ($code === '' || !is_file($file)) $reply(400, ['error' => 'invalid_grant', 'error_description' => 'Bad Request']);
$held = json_decode((string)file_get_contents($file), true);
@unlink($file);   /* a code works once */
if (!is_array($held) || ($sent['redirect_uri'] ?? '') !== (string)($held['redirect_uri'] ?? '')) $reply(400, ['error' => 'redirect_uri_mismatch']);
if ($verifier === '' || !hash_equals((string)($held['challenge'] ?? ''), $b64(hash('sha256', $verifier, true)))) $reply(400, ['error' => 'invalid_grant', 'error_description' => 'Invalid code verifier.']);

$idToken = $b64((string)json_encode(['alg' => 'RS256', 'kid' => 'stub-key', 'typ' => 'JWT'])).'.'.$b64((string)json_encode($held['claims'] ?? [], JSON_UNESCAPED_SLASHES)).'.'.$b64('stub-signature');
$reply(200, ['access_token' => 'ya29.stub-'.bin2hex(random_bytes(8)), 'expires_in' => 3599, 'id_token' => $idToken,
    'scope' => 'openid https://www.googleapis.com/auth/userinfo.email https://www.googleapis.com/auth/userinfo.profile', 'token_type' => 'Bearer']);
