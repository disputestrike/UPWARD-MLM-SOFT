<?php
declare(strict_types=1);

/*
 * The Brand Partner Agreement: every partner accepts the current version once, on first sign-in (or when the
 * owner publishes a new version), before using the Business Center or asking for a payout. The text is the
 * editable page "partner-agreement" (Admin > Content > Pages & policies); the version is the setting
 * BP_AGREEMENT_VERSION (Admin > Switches > Values). Acceptances are kept in m_bp_agreements.
 */

function bp_agreement_version(): string
{
    $v = function_exists('ops_value') ? ops_value('BP_AGREEMENT_VERSION') : '';
    $v = preg_replace('/[^A-Za-z0-9._-]/', '', $v) ?? '';
    return $v !== '' ? substr($v, 0, 40) : '2026-10-11';
}

function bp_agreement_table_ready(mysqli $db): bool
{
    static $ok = null;
    if ($ok !== null) return $ok;
    $q = @$db->query("SHOW TABLES LIKE 'm_bp_agreements'");
    return $ok = ($q && $q->num_rows > 0);
}

function bp_agreement_accepted(mysqli $db, string $personRef): bool
{
    if ($personRef === '' || !bp_agreement_table_ready($db)) return true;   /* nothing to enforce before the table exists */
    $st = $db->prepare('SELECT 1 FROM m_bp_agreements WHERE person_ref=? AND version=? LIMIT 1');
    if (!$st) return true;
    $v = bp_agreement_version();
    $st->bind_param('ss', $personRef, $v);
    return $st->execute() && (bool)$st->get_result()->fetch_row();
}

function bp_agreement_record(mysqli $db, string $personRef, string $memberId): bool
{
    if ($personRef === '' || !bp_agreement_table_ready($db)) return false;
    $st = $db->prepare('INSERT IGNORE INTO m_bp_agreements (person_ref,member_id,version,ip_hash) VALUES (?,?,?,?)');
    if (!$st) return false;
    $v = bp_agreement_version();
    $ip = hash('sha256', (function_exists('client_ip') ? client_ip() : '').'|'.$v);
    $st->bind_param('ssss', $personRef, $memberId, $v, $ip);
    return $st->execute();
}

/* Send a signed-in partner to the agreement page until they have accepted the current version. */
function bp_agreement_require(mysqli $db, array $person): void
{
    if (PHP_SAPI === 'cli') return;   /* pages rendered by the test runner; the web gate is proven by the crawl */
    $script = basename((string)($_SERVER['SCRIPT_NAME'] ?? ''));
    if (in_array($script, ['business-agreement.php', 'business-login.php', 'business-claim.php', 'logout.php'], true)) return;
    if (bp_agreement_accepted($db, (string)($person['person_ref'] ?? ''))) return;
    $next = (string)($_SERVER['REQUEST_URI'] ?? '/m/distributor.php');
    if (!preg_match('~^/m/[A-Za-z0-9_./?&=%-]*$~', $next)) $next = '/m/distributor.php';
    if (!headers_sent()) { header('Location: /m/business-agreement.php?next='.rawurlencode($next), true, 303); exit; }
    exit('Please accept the Brand Partner Agreement first: /m/business-agreement.php');
}

/* ---------- a US partner's taxpayer number, stored encrypted ---------- */

function tax_id_key(): string
{
    return hash('sha256', (string)(getenv('APP_SECRET') ?: '').'|payout-tax-id', true);
}

function tax_id_encrypt(string $plain): string
{
    $iv = random_bytes(12); $tag = '';
    $cipher = openssl_encrypt($plain, 'aes-256-gcm', tax_id_key(), OPENSSL_RAW_DATA, $iv, $tag, '', 16);
    if ($cipher === false) throw new RuntimeException('tax_id_encrypt_failed');
    return $iv.$tag.$cipher;
}

function tax_id_decrypt(string $blob): string
{
    if (strlen($blob) < 29) return '';
    $iv = substr($blob, 0, 12); $tag = substr($blob, 12, 16); $cipher = substr($blob, 28);
    $plain = openssl_decrypt($cipher, 'aes-256-gcm', tax_id_key(), OPENSSL_RAW_DATA, $iv, $tag);
    return $plain === false ? '' : $plain;
}

/* "123-45-6789" or "12-3456789" -> nine digits; '' when it is not a taxpayer number. */
function tax_id_normalise(string $raw): string
{
    $digits = preg_replace('/\D/', '', $raw) ?? '';
    return strlen($digits) === 9 ? $digits : '';
}
