<?php
declare(strict_types=1);

function totp_base32_encode(string $bytes): string {
  $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
  $bits = '';
  foreach (str_split($bytes) as $byte) $bits .= str_pad(decbin(ord($byte)), 8, '0', STR_PAD_LEFT);
  $out = '';
  foreach (str_split($bits, 5) as $chunk) {
    $out .= $alphabet[bindec(str_pad($chunk, 5, '0', STR_PAD_RIGHT))];
  }
  return $out;
}

function totp_base32_decode(string $value): string {
  $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
  $value = strtoupper(preg_replace('/[^A-Z2-7]/', '', $value));
  $bits = '';
  foreach (str_split($value) as $char) {
    $index = strpos($alphabet, $char);
    if ($index === false) return '';
    $bits .= str_pad(decbin($index), 5, '0', STR_PAD_LEFT);
  }
  $out = '';
  foreach (str_split($bits, 8) as $chunk) {
    if (strlen($chunk) === 8) $out .= chr(bindec($chunk));
  }
  return $out;
}

function totp_generate_secret(): string { return totp_base32_encode(random_bytes(20)); }

function totp_code(string $secret, ?int $timestamp=null): string {
  $key = totp_base32_decode($secret);
  if ($key === '') return '';
  $counter = intdiv($timestamp ?? time(), 30);
  $binary = pack('N2', intdiv($counter, 4294967296), $counter % 4294967296);
  $hash = hash_hmac('sha1', $binary, $key, true);
  $offset = ord($hash[19]) & 0x0f;
  $number = ((ord($hash[$offset]) & 0x7f) << 24)
    | ((ord($hash[$offset + 1]) & 0xff) << 16)
    | ((ord($hash[$offset + 2]) & 0xff) << 8)
    | (ord($hash[$offset + 3]) & 0xff);
  return str_pad((string)($number % 1000000), 6, '0', STR_PAD_LEFT);
}

/* The 30-second time step whose code matches, or null. The step lets a sign-in remember which code it accepted, so
   the same code cannot be used a second time while it is still valid (go-live audit 2026-11-12, #116). */
function totp_verify_step(string $secret, string $candidate, ?int $now = null): ?int {
  $candidate = preg_replace('/\D/', '', $candidate);
  if (strlen($candidate) !== 6) return null;
  $now = $now ?? time();
  foreach ([-30, 0, 30] as $offset) {
    $code = totp_code($secret, $now + $offset);
    if ($code !== '' && hash_equals($code, $candidate)) return intdiv($now + $offset, 30);
  }
  return null;
}

function totp_verify(string $secret, string $candidate): bool {
  return totp_verify_step($secret, $candidate) !== null;
}

/* A secret as an operator may paste it (spaces, dashes, lower case) in its stored form, or '' when it is not a usable
   base32 secret (at least 80 bits). */
function totp_secret_normalize(string $secret): string {
  $secret = strtoupper(preg_replace('/[\s=-]/', '', $secret));
  return preg_match('/^[A-Z2-7]{16,128}$/', $secret) ? $secret : '';
}

/* The otpauth:// link an authenticator app reads (typed in, or shown as a QR code by any QR tool). */
function totp_setup_uri(string $secret, string $account, string $issuer = 'Upward Admin'): string {
  return 'otpauth://totp/'.rawurlencode($issuer.':'.$account).'?secret='.rawurlencode($secret).'&issuer='.rawurlencode($issuer).'&algorithm=SHA1&digits=6&period=30';
}

function totp_secret_encrypt(string $secret): string {
  $appSecret = (string)(getenv('APP_SECRET') ?: '');
  if (strlen($appSecret) < 32 || !function_exists('openssl_encrypt')) return '';
  $key = hash('sha256', $appSecret, true);
  $iv = random_bytes(12);
  $tag = '';
  $cipher = openssl_encrypt($secret, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag, 'upward-admin-mfa');
  return $cipher === false ? '' : base64_encode($iv.$tag.$cipher);
}

function totp_secret_decrypt(string $encoded): string {
  $appSecret = (string)(getenv('APP_SECRET') ?: '');
  $raw = base64_decode($encoded, true);
  if (strlen($appSecret) < 32 || $raw === false || strlen($raw) < 29 || !function_exists('openssl_decrypt')) return '';
  $iv = substr($raw, 0, 12);
  $tag = substr($raw, 12, 16);
  $cipher = substr($raw, 28);
  $plain = openssl_decrypt($cipher, 'aes-256-gcm', hash('sha256', $appSecret, true), OPENSSL_RAW_DATA, $iv, $tag, 'upward-admin-mfa');
  return is_string($plain) ? $plain : '';
}
