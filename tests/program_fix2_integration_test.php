<?php
declare(strict_types=1);

/*
 * Go-live fixes, package "program" (audit 2026-11-12): the Brand Partner program stays inside the countries that run
 * it, and reads honestly there. Against a real database; pages are requested over HTTP from PHP's built-in server so
 * the real files, redirects and wording are exercised. Each section names the audit finding it proves. Everything
 * made here uses @example.test emails and PG- ids and is removed at the end; the country switches, delivery zones and
 * settings it changes are put back.
 */
putenv('APP_ENV=test');
if ((string)getenv('APP_URL') === '') putenv('APP_URL=http://upward.test');
if (strlen((string)getenv('APP_SECRET')) < 32) putenv('APP_SECRET=program-fix2-ci-secret-at-least-32-characters');
putenv('EMAIL_SENDING_ENABLED=0');
require_once __DIR__.'/../m/inc/auth.php';
require_once __DIR__.'/../m/inc/mailer.php';
require_once __DIR__.'/../m/inc/person_auth.php';
require_once __DIR__.'/../m/inc/orders.php';
require_once __DIR__.'/../m/inc/compensation_close.php';
mysqli_report(MYSQLI_REPORT_OFF);

$db = db();
if (!$db) { fwrite(STDERR, "FAIL - integration database unavailable\n"); exit(1); }
$failures = 0;
function pg(string $name, bool $ok, string $detail = ''): void
{
    global $failures;
    echo ($ok ? 'PASS' : 'FAIL').' - '.$name.($ok || $detail === '' ? '' : ' ['.substr(trim((string)preg_replace('/\s+/', ' ', $detail)), 0, 400).']')."\n";
    if (!$ok) $failures++;
}
function pg_scalar(mysqli $db, string $sql): mixed { $r = $db->query($sql); if (!$r) return null; $row = $r->fetch_row(); return $row[0] ?? null; }
function pg_text(string $html): string { return trim((string)preg_replace('/\s+/', ' ', html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8'))); }

/* the public pages read the products table, which a fresh test database does not have (same definition as the checkout tests) */
$db->query("CREATE TABLE IF NOT EXISTS eshop_products (product_id BIGINT NOT NULL PRIMARY KEY, product_name VARCHAR(190) NOT NULL DEFAULT '', price DECIMAL(10,2) NOT NULL DEFAULT 0, dp DECIMAL(10,2) NOT NULL DEFAULT 0, points DECIMAL(12,4) NOT NULL DEFAULT 0, bv DECIMAL(12,4) NOT NULL DEFAULT 0, qty INT NOT NULL DEFAULT 0, image VARCHAR(255) NOT NULL DEFAULT '', description TEXT NULL, category VARCHAR(80) NOT NULL DEFAULT '', status VARCHAR(4) NOT NULL DEFAULT '1', sku VARCHAR(80) NOT NULL DEFAULT '', is_pack TINYINT NOT NULL DEFAULT 0, pack_pv DECIMAL(12,4) NOT NULL DEFAULT 0, product_type TINYINT NOT NULL DEFAULT 0)");

/* ---------- web servers (PHP's built-in server), as in tests/security_fix2_integration_test.php ---------- */
$pgServers = [];
function pg_server(array $env): int
{
    global $pgServers;
    $port = random_int(20100, 20900);
    while (isset($pgServers[$port])) $port = random_int(20100, 20900);
    $log = tempnam(sys_get_temp_dir(), 'pgsv');
    $base = getenv();
    foreach (['RESEND_API_KEY', 'RESEND_FROM', 'EMAIL_SENDING_ENABLED', 'TRUST_PROXY_HEADERS'] as $drop) unset($base[$drop]);
    $process = proc_open([PHP_BINARY, '-d', 'error_reporting=E_ALL', '-d', 'log_errors=1', '-d', 'html_errors=0', '-S', '127.0.0.1:'.$port, '-t', dirname(__DIR__)],
        [0 => ['pipe', 'r'], 1 => ['file', '/dev/null', 'a'], 2 => ['file', $log, 'a']], $pipes, dirname(__DIR__), array_merge($base, ['TRUST_PROXY_HEADERS' => '1'], $env));
    $up = false;
    for ($i = 0; $i < 60 && !$up; $i++) { $socket = @fsockopen('127.0.0.1', $port, $errno, $errstr, 0.2); if ($socket) { fclose($socket); $up = true; } else usleep(100000); }
    $pgServers[$port] = ['process' => $process, 'log' => $log];
    if (!$up) pg('a test web server started', false);
    return $port;
}
register_shutdown_function(static function (): void {
    global $pgServers;
    foreach ($pgServers as $server) { if (is_resource($server['process'])) { proc_terminate($server['process']); proc_close($server['process']); } @unlink($server['log']); }
});
/* One request as a visitor in $country ('' sends no country). Redirects are not followed. */
function pg_http(int $port, string $method, string $path, array &$jar, string $country = '', array $form = [], string $ip = '198.51.100.21'): array
{
    $headers = ['Accept: text/html', 'X-Forwarded-For: '.$ip];
    if ($country !== '') $headers[] = 'CF-IPCountry: '.$country;
    if ($jar) $headers[] = 'Cookie: '.implode('; ', array_map(static fn($k, $v) => $k.'='.$v, array_keys($jar), $jar));
    $options = ['method' => $method, 'ignore_errors' => true, 'follow_location' => 0, 'max_redirects' => 0, 'timeout' => 60];
    if ($method === 'POST') { $headers[] = 'Content-Type: application/x-www-form-urlencoded'; $options['content'] = http_build_query($form); }
    $options['header'] = implode("\r\n", $headers)."\r\n";
    $body = @file_get_contents('http://127.0.0.1:'.$port.$path, false, stream_context_create(['http' => $options]));
    $lines = function_exists('http_get_last_response_headers') ? (http_get_last_response_headers() ?? []) : ($http_response_header ?? []);
    $status = 0; $location = '';
    foreach ($lines as $line) {
        if (preg_match('#^HTTP/\S+\s+(\d{3})#', $line, $m)) $status = (int)$m[1];
        elseif (stripos($line, 'Location:') === 0) $location = trim(substr($line, 9));
        elseif (stripos($line, 'Set-Cookie:') === 0 && preg_match('/^\s*([^=;\s]+)=([^;]*)/', substr($line, 11), $c)) $jar[$c[1]] = $c[2];
    }
    return ['status' => $status, 'location' => $location, 'body' => (string)$body];
}
function pg_log(int $port): string { global $pgServers; $lines = @file($pgServers[$port]['log'] ?? '') ?: []; return implode(' | ', array_map('trim', array_slice(array_filter($lines, static fn($l) => stripos($l, 'error') !== false || stripos($l, 'warning') !== false), -3))); }
function pg_csrf(string $html): string { return preg_match('/name="csrf" value="([a-f0-9]+)"/', $html, $m) ? $m[1] : ''; }
function pg_post(int $port, string $page, array &$jar, string $country, array $form, string $ip = '198.51.100.21'): array
{
    $get = pg_http($port, 'GET', $page, $jar, $country, [], $ip);
    return pg_http($port, 'POST', $page, $jar, $country, ['csrf' => pg_csrf($get['body'])] + $form, $ip);
}

/* ---------- fixtures ---------- */
$cleanup = static function () use ($db): void {
    $db->query("DELETE i FROM m_order_items i JOIN m_orders o ON o.id=i.order_id WHERE o.email LIKE 'pg-%@example.test'");
    $db->query("DELETE FROM m_volume_events WHERE participant_id LIKE 'PG-%' OR source_participant_id LIKE 'PG-%'");
    $db->query("DELETE FROM m_compensation_events WHERE order_ref IN (SELECT ref FROM m_orders WHERE email LIKE 'pg-%@example.test')");
    $db->query("DELETE FROM m_orders WHERE email LIKE 'pg-%@example.test'");
    $db->query("DELETE FROM m_email_queue WHERE to_email LIKE 'pg-%@example.test'");
    $db->query("DELETE FROM m_comp_week_members WHERE period_ref='PG-PERIOD'");
    $db->query("DELETE FROM m_compensation_periods WHERE period_ref='PG-PERIOD'");
    $db->query("DELETE FROM m_legacy_balances WHERE participant_id LIKE 'PG-%'");
    $db->query("DELETE FROM m_legacy_financial_entries WHERE participant_id LIKE 'PG-%'");
    $db->query("DELETE FROM m_bp_agreements WHERE member_id LIKE 'PG-%'");
    $db->query("DELETE FROM m_account_claim_tokens WHERE person_ref LIKE 'PGREF-%'");
    $db->query("DELETE FROM m_account_credentials WHERE person_ref LIKE 'PGREF-%'");
    $db->query("DELETE FROM m_member_profiles WHERE member_id LIKE 'PG-%'");
    $db->query("DELETE FROM m_sponsor_relationships WHERE member_id LIKE 'PG-%'");
    $db->query("DELETE FROM m_people WHERE legacy_distributor_id LIKE 'PG-%'");
    $db->query("DELETE FROM m_shipping_zones WHERE updated_by='pg-test'");
    $db->query("DELETE FROM m_rate WHERE rkey LIKE 'business-%' OR rkey LIKE 'forgot%' OR rkey LIKE '%198.51.100.2%'");
};
$cleanup();

/* Nigeria runs the program, the United States is retail only (put back at the end) */
$savedCountries = [];
foreach (['NG', 'US'] as $code) { $r = $db->query("SELECT enabled,brand_partner_program,sales_rate,commission_rate FROM m_countries WHERE country_code='{$code}'"); $savedCountries[$code] = $r ? $r->fetch_assoc() : null; }
$db->query("UPDATE m_countries SET enabled=1,brand_partner_program=1,sales_rate=IF(sales_rate>0,sales_rate,1500),commission_rate=IF(commission_rate>0,commission_rate,1000) WHERE country_code='NG'");
$db->query("UPDATE m_countries SET enabled=1,brand_partner_program=0 WHERE country_code='US'");
countries_all(false, true);
/* each country needs a delivery zone for the "we deliver to" notice; an earlier test may have switched them all off */
foreach (['US', 'NG'] as $code) {
    if ((int)pg_scalar($db, "SELECT COUNT(*) FROM m_shipping_zones WHERE country_code='{$code}' AND active=1") === 0) {
        $db->query("INSERT INTO m_shipping_zones (country_code,name,match_kind,match_values,rate_local,active,updated_by) VALUES ('{$code}','PG rest of country','rest','',5,1,'pg-test')");
    }
}
shipping_zones_for('US', true);

$hash = password_hash('pg-partner-password-1', PASSWORD_BCRYPT, ['cost' => 4]);
$people = [   /* id => [home country, has a password here] */
    'PG-NG1' => ['NG', true], 'PG-US1' => ['US', true], 'PG-OLD1' => ['NG', false],
];
foreach ($people as $id => [$home, $hasPassword]) {
    $ref = 'PGREF-'.substr($id, 3); $mail = strtolower($id).'@example.test'; $mailHash = hash('sha256', $mail); $digest = hash('sha256', $id);
    $stmt = $db->prepare("INSERT INTO m_people (person_ref,account_kind,legacy_distributor_id,canonical_email,email_sha256,display_name,current_rank,commission_eligible,status,source_record_sha256) VALUES (?,'distributor',?,?,?,?,0,1,'active',?)");
    $name = 'Pg '.ucfirst(strtolower(substr($id, 3)));
    $stmt->bind_param('ssssss', $ref, $id, $mail, $mailHash, $name, $digest); $stmt->execute();
    $db->query("INSERT INTO m_member_profiles (member_id,country_code,updated_by) VALUES ('{$id}','{$home}','pg-test') ON DUPLICATE KEY UPDATE country_code='{$home}'");
    if ($hasPassword) {
        $db->query("INSERT INTO m_account_credentials (person_ref,password_hash,status,email_verified_at,password_changed_at) VALUES ('{$ref}','{$hash}','active',NOW(),NOW())");
        $db->query("INSERT INTO m_bp_agreements (person_ref,member_id,version,ip_hash) VALUES ('{$ref}','{$id}','".$db->real_escape_string(bp_agreement_version())."','".hash('sha256', 'pg')."')");
    }
}
$queued = static fn(string $flow, string $to): array => ($r = $db->query("SELECT subject,html FROM m_email_queue WHERE flow='".$db->real_escape_string($flow)."' AND to_email='".$db->real_escape_string($to)."'")) ? $r->fetch_all(MYSQLI_ASSOC) : [];

/* =====================================================================================================
 * A. PV follows the program: #59, #77
 * ===================================================================================================== */
pg('#59 PV counts in a program country, not in a retail country, and an unknown code keeps the engine rule', country_pv_counts('NG') && !country_pv_counts('US') && country_pv_counts('ZZ') && country_pv_counts(''));
$placeOrder = static function (string $cc, string $ref, string $sponsor = '') use ($db): bool {
    $c = country_get($cc);
    $order = ['user_id' => '', 'email' => 'pg-buyer-'.strtolower($cc).'@example.test', 'name' => 'Buyer Person', 'phone' => '', 'address' => '1 Test Street',
        'subtotal' => 60.0, 'commissionable_subtotal' => 60.0, 'commissionable_bv' => 50.0, 'discount' => 0, 'shipping' => 0, 'tax' => 0, 'tax_state' => '', 'total' => 60.0,
        'code' => '', 'is_subscription' => 0, 'source' => 'web', 'status' => 'reserved', 'compensation_sponsor_id' => $sponsor, 'attribution' => [],
        'currency' => (string)$c['currency'], 'country_code' => $cc, 'sales_rate' => (float)$c['sales_rate'], 'commission_rate' => (float)$c['commission_rate'], 'price_channel' => 'retail',
        'items' => [['product_id' => 990001, 'name' => 'PG Bottle', 'qty' => 2, 'price' => 30.0, 'sub' => 0, 'unit_bv' => 25.0, 'line_bv' => 50.0, 'net_line_sales' => 60.0, 'is_pack' => 0, 'price_channel' => 'retail']]];
    $db->begin_transaction();
    $made = order_insert($db, $order, $ref);
    $db->commit();
    return (bool)$made;
};
$usRef = 'UP-'.strtoupper(bin2hex(random_bytes(4))); $ngRef = 'UP-'.strtoupper(bin2hex(random_bytes(4)));
$placed = $placeOrder('US', $usRef, 'PG-NG1') && $placeOrder('NG', $ngRef, 'PG-NG1');
$pvOf = static fn(string $ref): array => [(float)pg_scalar($db, "SELECT commissionable_bv FROM m_orders WHERE ref='{$ref}'"),
    (float)pg_scalar($db, "SELECT COALESCE(SUM(i.line_bv)+MAX(i.unit_bv),-1) FROM m_order_items i JOIN m_orders o ON o.id=i.order_id WHERE o.ref='{$ref}'")];
pg('#59 #77 an order placed in a retail country stores 0 PV, on the order and on its lines', $placed && $pvOf($usRef) === [0.0, 0.0], json_encode($pvOf($usRef)));
pg('#59 an order placed in a program country keeps its PV', $pvOf($ngRef) === [50.0, 75.0], json_encode($pvOf($ngRef)));
pg('#77 the money on the retail order is untouched', (float)pg_scalar($db, "SELECT commissionable_subtotal FROM m_orders WHERE ref='{$usRef}'") === 60.0 && (float)pg_scalar($db, "SELECT total FROM m_orders WHERE ref='{$usRef}'") === 60.0);

/* the migration brings stored orders in line: a retail-country order with PV nobody was credited goes to 0; one the engine credited keeps it */
$oldRef = 'UP-'.strtoupper(bin2hex(random_bytes(4))); $creditedRef = 'UP-'.strtoupper(bin2hex(random_bytes(4)));
foreach ([$oldRef, $creditedRef] as $ref) {
    $db->query("INSERT INTO m_orders (ref,email,status,payment_status,payment_provider,currency,country_code,commissionable_subtotal,commissionable_bv,paid_at,user_id,compensation_sponsor_id)
        VALUES ('{$ref}','pg-old-us@example.test','paid','captured','bank_transfer','USD','US',35,25,NOW(),'PG-BUYER','PG-OLD1')");
    $oid = (int)$db->insert_id;
    $db->query("INSERT INTO m_order_items (order_id,product_id,name,qty,price,unit_bv,line_bv,net_line_sales,is_sub,is_pack,price_channel) VALUES ({$oid},990001,'PG Bottle',1,35,25,25,35,0,0,'retail')");
}
/* $creditedRef was paid while the program ran in the United States */
$db->query("UPDATE m_countries SET brand_partner_program=1 WHERE country_code='US'"); countries_all(false, true);
$db->begin_transaction(); compensation_capture_order_tx($db, $creditedRef); $db->commit();
$db->query("UPDATE m_countries SET brand_partner_program=0 WHERE country_code='US'"); countries_all(false, true);
if (!function_exists('migration_table_exists')) {
    function migration_table_exists(mysqli $db, string $table): bool { $q = $db->query("SHOW TABLES LIKE '".$db->real_escape_string($table)."'"); return $q && $q->num_rows > 0; }
}
if (!function_exists('migration_column_exists')) {
    function migration_column_exists(mysqli $db, string $table, string $column): bool { $q = $db->query("SHOW COLUMNS FROM `".$db->real_escape_string($table)."` LIKE '".$db->real_escape_string($column)."'"); return $q && $q->num_rows > 0; }
}
$migration = require __DIR__.'/../database/migrations/20261201_055_program_in_program_countries.php';
$pagesBefore = (string)pg_scalar($db, "SELECT GROUP_CONCAT(CONCAT(slug,':',current_version) ORDER BY slug) FROM m_content_pages");
$migration['up']($db);
pg('#77 migration: a stored retail-country order that earned no PV now shows 0 PV', $pvOf($oldRef) === [0.0, 0.0], json_encode($pvOf($oldRef)));
pg('#77 migration: an order the engine credited PV for keeps its figure', $pvOf($creditedRef) === [25.0, 50.0] && $pvOf($ngRef) === [50.0, 75.0], json_encode($pvOf($creditedRef)));
pg('migration 050 changes nothing when it runs again', (string)pg_scalar($db, "SELECT GROUP_CONCAT(CONCAT(slug,':',current_version) ORDER BY slug) FROM m_content_pages") === $pagesBefore);

/* =====================================================================================================
 * B. Partner emails only to partners whose own country runs the program: #128, #59, #83
 * ===================================================================================================== */
pg('#128 a partner is "in the program" by their own country', country_member_in_program('PG-NG1') && !country_member_in_program('PG-US1') && !country_member_in_program('PG-NOBODY'));
/* paid orders through each partner's link, delivered in Nigeria (PV 50) */
foreach (['PG-NG1' => 'UP-'.strtoupper(bin2hex(random_bytes(4))), 'PG-US1' => 'UP-'.strtoupper(bin2hex(random_bytes(4)))] as $sponsor => $ref) {
    $db->query("INSERT INTO m_orders (ref,email,name,status,payment_status,payment_provider,currency,country_code,total,commissionable_subtotal,commissionable_bv,paid_at,user_id,compensation_sponsor_id)
        VALUES ('{$ref}','pg-buyer-link@example.test','Linked Buyer','paid','captured','bank_transfer','NGN','NG',45000,45000,50,NOW(),'PG-BUYER2','{$sponsor}')");
}
$db->query("UPDATE m_orders SET status='paid',payment_status='captured',paid_at=NOW() WHERE ref='{$usRef}'");   /* the US order through PG-NG1's link, now paid: 0 PV */
notify_scan_team_orders($db);
$ngTeam = $queued('account_team_order', 'pg-ng1@example.test');
pg('#128 an order through a Nigerian partner\'s link, delivered in Nigeria, is announced to them once, with its PV', count($ngTeam) === 1 && strpos($ngTeam[0]['html'], '50 PV') !== false, json_encode(array_column($ngTeam, 'subject')));
pg('#59 the sale delivered in the United States is not announced, and no email says it earned PV', strpos(json_encode($ngTeam), $usRef) === false);
pg('#128 a partner whose own country does not run the program gets no team-order email', $queued('account_team_order', 'pg-us1@example.test') === []);
$db->query("INSERT INTO m_compensation_periods (period_ref,starts_at,ends_at,plan_version,status,posted_at) VALUES ('PG-PERIOD',NOW()-INTERVAL 7 DAY,NOW(),'test','posted',NOW())");
$db->query("INSERT INTO m_comp_week_members (period_ref,participant_id,week_ends_at,gross_points) VALUES ('PG-PERIOD','PG-NG1',NOW(),12.5),('PG-PERIOD','PG-US1',NOW(),9)");
notify_scan_statements($db);
pg('#128 statement emails go to the partner in a program country only', count($queued('account_statement_posted', 'pg-ng1@example.test')) === 1 && $queued('account_statement_posted', 'pg-us1@example.test') === []);

/* activity reminders: both partners bought enough one cycle ago and nothing since, and are 7 days from lapsing */
$rules = comp_rules_current($db);
$cycle = max(1, (int)$rules['cycle_days']); $need = (float)$rules['activity_pv'];
if ($need > 0) {
    $paidAt = date('Y-m-d H:i:s', time() - 86400);
    foreach (['PG-NG1', 'PG-US1'] as $member) {
        $ref = 'UP-'.strtoupper(bin2hex(random_bytes(4)));
        $db->query("INSERT INTO m_orders (ref,email,status,payment_status,payment_provider,currency,country_code,commissionable_subtotal,commissionable_bv,paid_at,user_id,compensation_sponsor_id)
            VALUES ('{$ref}','pg-own-".strtolower(substr($member, 3))."@example.test','paid','captured','bank_transfer','NGN','NG',".($need * 1500).",{$need},'{$paidAt}','{$member}','')");
        $db->begin_transaction(); compensation_capture_order_tx($db, $ref); $db->commit();
    }
    /* the moment 7 days before each one's active status lapses: the cycle after the one their order fell in */
    $partners = activity_distributors($db, true);
    $thenFor = static function (string $member) use ($partners, $paidAt, $cycle): int {
        [, $end] = activity_cycle_bounds(activity_anchor($partners[$member], comp_cutover_date()), (int)strtotime($paidAt), $cycle);
        return $end + $cycle * 86400 - 7 * 86400 + 3600;
    };
    putenv('COMMISSIONS_ENABLED=0');
    $off = compensation_v2_activity_reminders($db, $thenFor('PG-NG1')) + compensation_v2_activity_reminders($db, $thenFor('PG-US1'));
    pg('#83 no activity reminder is queued while commissions are switched off', $off === 0 && $queued('account_activity_reminder', 'pg-ng1@example.test') === [] && $queued('account_activity_reminder', 'pg-us1@example.test') === [], (string)$off);
    putenv('COMMISSIONS_ENABLED=1');
    compensation_v2_activity_reminders($db, $thenFor('PG-NG1'));
    compensation_v2_activity_reminders($db, $thenFor('PG-US1'));
    $reminder = $queued('account_activity_reminder', 'pg-ng1@example.test');
    pg('#83 with commissions on, the partner in a program country is reminded, and the email never says "earning"', count($reminder) === 1 && stripos($reminder[0]['html'], 'earning') === false && strpos($reminder[0]['html'], 'keeps you active') !== false
        && strpos($reminder[0]['html'], '#3b2a0a') !== false && strpos($reminder[0]['html'], rtrim((string)app_url(), '/').'/m/business-login.php') !== false, json_encode(array_column($reminder, 'subject')));
    pg('#128 a partner whose own country does not run the program gets no activity reminder', $queued('account_activity_reminder', 'pg-us1@example.test') === []);
    putenv('COMMISSIONS_ENABLED');
} else {
    pg('#83 #128 activity reminders (skipped: the plan has no activity requirement)', true);
}

/* =====================================================================================================
 * C. Brand Partner prices only where the program runs: #80
 * ===================================================================================================== */
$as = static function (string $id, string $shopCountry): string {
    $_SESSION = ['m_person_ref' => 'PGREF-'.substr($id, 3), 'm_distributor_id' => $id, 'm_last_seen' => time(), 'm_country' => $shopCountry];
    return price_channel_current(false).'/'.price_channel_current(true).'/'.(pricing_member_prices() ? 'tag' : 'no-tag');
};
pg('#80 a Nigerian partner shopping in Nigeria pays Brand Partner prices', $as('PG-NG1', 'NG') === 'member_online/member_smartship/tag', $as('PG-NG1', 'NG'));
pg('#80 the same partner shopping for delivery in the United States pays retail and sees no tag', $as('PG-NG1', 'US') === 'retail/customer_smartship/no-tag', $as('PG-NG1', 'US'));
pg('#80 a partner whose own country is retail only pays retail everywhere', $as('PG-US1', 'US') === 'retail/customer_smartship/no-tag' && $as('PG-US1', 'NG') === 'retail/customer_smartship/no-tag', $as('PG-US1', 'US').' '.$as('PG-US1', 'NG'));
$_SESSION = [];

/* =====================================================================================================
 * D. Policies: the Brand Partner paragraphs only where the program runs: #28, #79
 * ===================================================================================================== */
$builtin = content_builtin_pages();
$_SESSION = ['m_country' => 'US'];
$returnsUs = content_render((string)$builtin['returns']['body_html']); $termsUs = content_render((string)$builtin['terms']['body_html']);
$_SESSION = ['m_country' => 'NG'];
$returnsNg = content_render((string)$builtin['returns']['body_html']); $termsNg = content_render((string)$builtin['terms']['body_html']);
pg('#28 the Returns policy shows a US visitor no Brand Partner or commission wording', stripos($returnsUs, 'Brand Partner') === false && stripos($returnsUs, 'commission') === false && strpos($returnsUs, 'Money-back guarantee') !== false);
pg('#28 a visitor in Nigeria still reads the Brand Partner orders section', strpos($returnsNg, '<h2>Brand Partner orders</h2>') !== false && stripos($returnsNg, 'commission') !== false);
pg('#79 the Terms show a US visitor no Brand Partner or commission wording', stripos($termsUs, 'Brand Partner') === false && stripos($termsUs, 'commission') === false && strpos($termsUs, 'Challenge participation is available without a purchase. Challenge content') !== false);
pg('#79 a visitor in Nigeria still reads the partner paragraph in the Terms', strpos($termsNg, 'Approved partner program') !== false && strpos($termsNg, 'never creates a commission') !== false);
pg('the markers themselves are never printed', strpos($returnsUs.$returnsNg.$termsUs.$termsNg, 'program_only') === false);
$_SESSION = ['m_country' => 'US'];
$edited = content_render('<p>Kept.</p><p>{{program_only}}</p><h2>Partners</h2><p>Only for partners.</p><p>{{/program_only}}</p><p>Also kept.</p>');
pg('a marker an editor saved in its own paragraph still hides its section', $edited === '<p>Kept.</p><p>Also kept.</p>', $edited);
$_SESSION = [];
foreach (['returns' => 'Brand Partner orders', 'terms' => 'Approved partner program'] as $slug => $heading) {
    $stored = (string)pg_scalar($db, "SELECT v.body_html FROM m_content_pages p JOIN m_content_page_versions v ON v.page_id=p.id AND v.version_no=p.current_version WHERE p.slug='{$slug}'");
    pg('#28 #79 the stored '.$slug.' page keeps its partner section inside the program-only markers', strpos($stored, "{{program_only}}\n<h2>".$heading.'</h2>') !== false, substr($stored, 0, 80));
}
$agreement = (string)pg_scalar($db, "SELECT body_html FROM m_content_pages WHERE slug='partner-agreement'");
pg('#78 the Brand Partner Agreement no longer says there is no purchase requirement to join', $agreement === '' || (strpos($agreement, 'no purchase requirement to join') === false && strpos($agreement, 'You join by buying one pack.') !== false));

/* =====================================================================================================
 * E. Old balances: "has been paid" only when nothing is left: #81
 * ===================================================================================================== */
$balance = static function (string $id, string $type, float $amount) use ($db): void {
    $ref = 'PGBAL-'.$id.'-'.$type.'-'.bin2hex(random_bytes(3));
    $db->query("INSERT INTO m_legacy_balances (balance_ref,source_table,source_row_id,participant_id,balance_type,amount,legacy_status,source_record_sha256) VALUES ('{$ref}','pg_test','{$ref}','{$id}','{$type}',{$amount},'1','".hash('sha256', $ref)."')");
};
$balance('PG-NG1', 'payout', 0.0);
$balance('PG-US1', 'payout', 0.0); $balance('PG-US1', 'registration', 150.25);
pg('#81 a partner whose old wallets are all at zero has nothing held', backoffice_legacy_held($db, 'PG-NG1') === []);
pg('#81 a partner with money left in an old wallet has it listed as held', backoffice_legacy_held($db, 'PG-US1') === ['Registration wallet' => 150.25], json_encode(backoffice_legacy_held($db, 'PG-US1')));

/* Lapsed bonuses: the original software wrote a Fast Start it did not pay (the earner had never bought a pack) and the
   $0.00 unilevel lines of an unmet rank to credit_debit_leps, and never paid or showed them. The statement lists only
   what was paid; the lapsed rows stay in the preserved record. */
$entry = static function (string $id, string $source, string $type, float $credit, string $date, string $status = '0') use ($db): void {
    $ref = 'PGLEF-'.strtoupper(bin2hex(random_bytes(6)));
    $db->query("INSERT INTO m_legacy_financial_entries (event_ref,source_table,source_row_id,participant_id,transaction_no,entry_type,credit_amount,debit_amount,legacy_status,occurred_at,source_record_sha256)
        VALUES ('{$ref}','{$source}','{$source}:{$ref}','{$id}','','{$type}',{$credit},0,'{$status}','{$date}','".hash('sha256', $ref)."')");
};
$entry('PG-US1', 'credit_debit', 'Fast Start Income', 12.34, '2024-03-04 10:00:00');
$entry('PG-US1', 'credit_debit_leps', 'Fast Start Income', 56.78, '2024-03-05 10:00:00', '1');
$entry('PG-US1', 'credit_debit_leps', 'Unilevel Bonus', 0.0, '2024-03-06 10:00:00', '1');
$legacyUs = backoffice_legacy_record($db, 'PG-US1');
pg('lapsed: the statement record lists the paid Fast Start and leaves out the two lapsed rows', $legacyUs['total'] === 1 && count($legacyUs['entries']) === 1
    && $legacyUs['entries'][0]['entry_type'] === 'Fast Start Income' && abs((float)$legacyUs['entries'][0]['credit_amount'] - 12.34) < 0.001, json_encode($legacyUs['entries']));
pg('lapsed: the lapsed rows are still in the preserved record', (int)pg_scalar($db, "SELECT COUNT(*) FROM m_legacy_financial_entries WHERE participant_id='PG-US1' AND source_table='credit_debit_leps'") === 2);
$entry('PG-NG1', 'credit_debit_leps', 'Fast Start Income', 9.87, '2024-03-07 10:00:00');
$legacyNg = backoffice_legacy_record($db, 'PG-NG1');
pg('lapsed: a partner whose only old entries lapsed has no entries listed', $legacyNg['total'] === 0 && $legacyNg['entries'] === [], json_encode($legacyNg));

/* Unclosed bonuses: Fast Start, mentorship, binary, rank, Global Leadership and Retail bonuses reached a partner only
   through the original software's weekly close, which paid the status-1 rows and set them to 0. A row still at status 1
   was earned and never paid out, so it is held for review even when every old wallet is at zero. Unilevel and match were
   already added to the payout wallet when earned, so their rows never count again; Fund Transfer rows, closed rows and
   lapsed rows never count. */
$balance('PG-UNC1', 'payout', 0.0);
pg('unclosed: a partner with every wallet at zero and no unclosed bonus has nothing held', backoffice_legacy_held($db, 'PG-UNC1') === []);
$entry('PG-UNC1', 'credit_debit', 'Fast Start Income', 20.01, '2025-12-20 09:00:00', '1');
$entry('PG-UNC1', 'credit_debit', 'Fast Mentorship Bonus', 3.50, '2025-12-20 09:00:00', '1');
$entry('PG-UNC1', 'credit_debit', 'Fast Start Income', 99.00, '2025-11-03 09:00:00', '0');
$entry('PG-UNC1', 'credit_debit', 'Unilevel Bonus', 40.00, '2025-12-20 09:00:00', '1');
$entry('PG-UNC1', 'credit_debit', 'Retail Bonus', 3.00, '2025-12-20 09:00:00', '1');
$entry('PG-UNC1', 'credit_debit', 'Fund Transfer', 500.00, '2025-12-20 09:00:00', '1');
$entry('PG-UNC1', 'credit_debit_leps', 'Fast Start Income', 7.77, '2025-12-20 09:00:00', '1');
$heldUnc = backoffice_legacy_held($db, 'PG-UNC1');
pg('unclosed: the Fast Start, mentorship and Retail Bonus still at status 1 are held (20.01 + 3.50 + 3.00), not the closed, unilevel, transfer or lapsed rows', $heldUnc === ['Bonuses not yet paid out' => 26.51], json_encode($heldUnc));
$balance('PG-UNC2', 'payout', 0.0);
$entry('PG-UNC2', 'credit_debit', 'Retail Bonus', 3.00, '2024-05-30 09:00:00', '1');
pg('unclosed: a partner whose wallets are all zero and whose only unpaid row is a Retail Bonus has it held', backoffice_legacy_held($db, 'PG-UNC2') === ['Bonuses not yet paid out' => 3.0], json_encode(backoffice_legacy_held($db, 'PG-UNC2')));
$entry('PG-US1', 'credit_debit', 'Fast Start Income', 20.01, '2025-12-20 09:00:00', '1');
pg('unclosed: an unclosed bonus is listed after the wallets already held', backoffice_legacy_held($db, 'PG-US1') === ['Registration wallet' => 150.25, 'Bonuses not yet paid out' => 20.01], json_encode(backoffice_legacy_held($db, 'PG-US1')));

/* Weekly payout totals: closing_credit_debit holds one row per partner per weekly close, the total of that week's bonuses
   already listed one by one. It is labelled "Weekly payout total" in its own column, never shown as a credit, and does
   not change what is held. */
$entry('PG-US1', 'closing_credit_debit', 'weekly_close', 32.35, '2024-03-11 23:00:00', '');
pg('weekly: a weekly payout row is recognised by its source table', backoffice_legacy_is_weekly_total(['source_table' => 'closing_credit_debit']) && !backoffice_legacy_is_weekly_total(['source_table' => 'credit_debit']));
pg('weekly: a weekly payout total does not change what is held', backoffice_legacy_held($db, 'PG-US1') === ['Registration wallet' => 150.25, 'Bonuses not yet paid out' => 20.01], json_encode(backoffice_legacy_held($db, 'PG-US1')));

/* =====================================================================================================
 * F. The delivery notice: #101
 * ===================================================================================================== */
$delivered = countries_delivered();
pg('#101 the countries delivered to are the open countries that have a delivery zone', isset($delivered['US'], $delivered['NG']) && !isset($delivered['GB']), json_encode($delivered));
pg('#101 they read as a phrase', countries_phrase(['United States', 'Nigeria']) === 'the United States and Nigeria' && countries_phrase(['Nigeria']) === 'Nigeria' && countries_phrase(['United States', 'Nigeria', 'Ghana']) === 'the United States, Nigeria and Ghana');
$_SESSION = ['m_geo_country' => 'GB'];
pg('#101 a visitor in a country with no delivery zone gets the notice', country_delivery_notice() === $delivered);
$_SESSION = ['m_geo_country' => 'GB', 'm_country' => 'US'];
pg('#101 it goes once they have chosen a country to shop in', country_delivery_notice() === null);
$_SESSION = ['m_geo_country' => 'US'];
$inUs = country_delivery_notice();
$_SESSION = ['m_geo_country' => ''];
pg('#101 a visitor we deliver to, or one whose country is unknown, gets no notice', $inUs === null && country_delivery_notice() === null);
$_SESSION = [];

/* =====================================================================================================
 * G. Pages over HTTP
 * ===================================================================================================== */
$off = pg_server(['EMAIL_SENDING_ENABLED' => '0']);                                                      /* the site cannot send email */
$on = pg_server(['EMAIL_SENDING_ENABLED' => '1', 'RESEND_API_KEY' => 'pg-test-key', 'RESEND_FROM' => 'Upward <pg@example.test>']);   /* it can; no request below makes it send */
$support = company_setting('support_email');
$jar = [];

/* #28 #79 what a visitor sees by country */
$us = pg_http($off, 'GET', '/m/legal.php?doc=returns', $jar, 'US'); $jar = [];
$ng = pg_http($off, 'GET', '/m/legal.php?doc=returns', $jar, 'NG'); $jar = [];
pg('#28 legal.php?doc=returns as a US visitor: no Brand Partner wording, no partner policy tab, no markers', $us['status'] === 200 && stripos($us['body'], 'Brand Partner') === false && strpos($us['body'], 'Partner Disclosure Policy') === false && strpos($us['body'], 'program_only') === false && strpos($us['body'], 'Money-back guarantee') !== false, pg_log($off));
pg('#28 legal.php?doc=returns as a visitor in Nigeria: the Brand Partner orders section and the partner policy tab', $ng['status'] === 200 && strpos($ng['body'], 'Brand Partner orders') !== false && strpos($ng['body'], 'Partner Disclosure Policy') !== false, pg_log($off));
foreach (['/m/income-disclosure.php', '/m/refer.php', '/m/brand-partners.php'] as $path) {
    $r = pg_http($off, 'GET', $path, $jar, 'US'); $jar = [];
    pg('#79 '.$path.' sends a US visitor to the shop', $r['status'] === 302 && $r['location'] === '/m/shop.php', $r['status'].' '.$r['location'].' '.pg_log($off));
}
$site = pg_http($off, 'GET', '/m/sitemap.php', $jar, 'US'); $jar = [];
pg('#79 the sitemap does not list the income disclosure or the Brand Partner page', $site['status'] === 200 && strpos($site['body'], 'income-disclosure') === false && strpos($site['body'], 'brand-partners') === false && strpos($site['body'], '/m/shop.php') !== false);
$signinUs = pg_http($off, 'GET', '/m/business-login.php', $jar, 'US'); $jar = [];
$signinNg = pg_http($off, 'GET', '/m/business-login.php', $jar, 'NG'); $jar = [];
$card = static fn(string $html): string => pg_text((string)(preg_split('~<section class="auth-section">~', $html)[1] ?? ''));
$cardUs = (string)(explode('</section>', (string)(preg_split('~<section class="auth-section">~', $signinUs['body'])[1] ?? ''))[0] ?? '');
pg('#79 the Business Center sign-in stays open to a US visitor with no program wording on it', $signinUs['status'] === 200 && strpos($cardUs, 'Member access') !== false && !preg_match('/Brand Partner|commission|rank|PV|genealogy/i', pg_text($cardUs)), pg_text($cardUs));
pg('#79 a visitor in Nigeria sees the Brand Partner sign-in as before', strpos($signinNg['body'], 'Brand Partner access') !== false && strpos($signinNg['body'], 'Sponsor genealogy') !== false);
pg('#67 the sign-in page always offers "First time since the move? Set your password"', strpos($signinUs['body'], 'First time since the move? Set your password') !== false && strpos($signinNg['body'], 'First time since the move? Set your password') !== false);

/* #78 the join page and the income disclosure, in Nigeria */
$join = pg_http($off, 'GET', '/m/brand-partners.php', $jar, 'NG'); $jar = [];
$joinText = pg_text($join['body']);
pg('#78 the join page says joining means buying one pack, with no "no fee" line, and keeps its headline', $join['status'] === 200 && strpos($joinText, 'Joining means buying one pack.') !== false && stripos($joinText, 'no fee') === false && strpos($joinText, 'Share what you take. Get paid for it.') !== false, pg_log($off));
$disclosure = pg_http($off, 'GET', '/m/income-disclosure.php', $jar, 'NG'); $jar = [];
$disclosureText = pg_text((string)(explode('</section>', (string)(explode('<div class="legal-body">', $disclosure['body'])[1] ?? ''))[0] ?? ''));
pg('#78 the income disclosure is published in plain words', $disclosure['status'] === 200 && strpos($disclosureText, 'pays commission on product sales') !== false && strpos($disclosureText, 'Nobody is paid for recruiting') !== false
    && strpos($disclosureText, 'no earnings history to report yet') !== false && strpos($disclosureText, 'earn little or nothing') !== false && strpos($disclosureText, 'not an investment') !== false && stripos($disclosureText, 'being prepared') === false, $disclosureText);
pg('#78 with no statement published it prints no figures at all', $disclosureText !== '' && !preg_match('/\d/', $disclosureText), $disclosureText);

/* #101 the notice on a page */
$gb = pg_http($off, 'GET', '/m/legal.php?doc=shipping', $jar, 'GB'); $jar = [];
$usPage = pg_http($off, 'GET', '/m/legal.php?doc=shipping', $jar, 'US'); $jar = [];
pg('#101 a visitor in the United Kingdom sees one notice naming the countries delivered to, with no country links (prices follow the visitor)', substr_count($gb['body'], 'class="mk-deliver"') === 1 && strpos($gb['body'], 'We deliver to '.esc(countries_phrase($delivered)).'.') !== false && strpos($gb['body'], 'shop_country=') === false, pg_log($off));
pg('#101 a visitor in the United States sees no notice', $usPage['status'] === 200 && strpos($usPage['body'], 'mk-deliver') === false);
$picked = pg_http($off, 'GET', '/m/legal.php?doc=shipping&shop_country=US', $jar, 'GB');
$after = pg_http($off, 'GET', '/m/legal.php?doc=shipping', $jar, 'GB'); $jar = [];
pg('#101 the notice goes once the visitor picks a country', strpos($after['body'], 'mk-deliver') === false);

/* #15 no page says "check your email" while the site cannot send email */
$queueBefore = (int)pg_scalar($db, 'SELECT COUNT(*) FROM m_email_queue');
$tokensBefore = (int)pg_scalar($db, 'SELECT COUNT(*) FROM m_account_claim_tokens');
$unavailable = static fn(string $body): bool => strpos($body, 'Sign-in emails are not available yet.') !== false && ($support === '' || strpos($body, 'mailto:'.$support) !== false)
    && stripos($body, 'Check your inbox') === false && stripos($body, 'Check your email') === false && stripos($body, 'on its way') === false;
$r = pg_post($off, '/m/business-claim.php', $jar, 'NG', ['member_id' => 'PG-OLD1', 'email' => 'pg-old1@example.test'], '198.51.100.22'); $jar = [];
pg('#15 business-claim.php: "not available yet" and the support address, not "check your inbox"', $unavailable($r['body']), pg_text($card($r['body'])).' '.pg_log($off));
$r = pg_post($off, '/m/business-forgot-id.php', $jar, 'NG', ['email' => 'pg-old1@example.test'], '198.51.100.23'); $jar = [];
pg('#15 business-forgot-id.php: the same', $unavailable($r['body']), pg_log($off));
$r = pg_post($off, '/m/forgot.php', $jar, 'US', ['email' => 'pg-old1@example.test'], '198.51.100.24'); $jar = [];
pg('#15 forgot.php: the same', $unavailable($r['body']), pg_log($off));
$r = pg_post($off, '/m/business-login.php', $jar, 'NG', ['action' => 'setup', 'login' => 'PG-OLD1'], '198.51.100.25'); $jar = [];
pg('#15 business-login.php "Set your password": the same', $unavailable($r['body']), pg_log($off));
pg('#15 while email cannot be sent, no link is issued and nothing is queued', (int)pg_scalar($db, 'SELECT COUNT(*) FROM m_email_queue') === $queueBefore && (int)pg_scalar($db, 'SELECT COUNT(*) FROM m_account_claim_tokens') === $tokensBefore);
putenv('EMAIL_SENDING_ENABLED=0'); putenv('RESEND_API_KEY=x'); putenv('RESEND_FROM=x@example.test');
$noSwitch = mail_can_send();
putenv('EMAIL_SENDING_ENABLED=1'); putenv('RESEND_API_KEY');
$noKey = mail_can_send();
putenv('RESEND_API_KEY=x');
$all = mail_can_send();
putenv('EMAIL_SENDING_ENABLED=0'); putenv('RESEND_API_KEY'); putenv('RESEND_FROM');
pg('#15 email "can be sent" only with the sending switch on and both email keys set', !$noSwitch && !$noKey && $all);
$formOn = pg_http($on, 'GET', '/m/business-claim.php', $jar, 'NG'); $jar = [];
$formOff = pg_http($off, 'GET', '/m/business-claim.php', $jar, 'NG'); $jar = [];
pg('#15 the notice shows before anyone types, and only while email cannot be sent', strpos($formOff['body'], 'Sign-in emails are not available yet.') !== false && strpos($formOn['body'], 'Sign-in emails are not available yet.') === false);

/* #67 a failed sign-in: the same answer and the same way forward, whoever the ID belongs to */
$strip = static fn(string $html): string => (string)preg_replace(['/name="csrf" value="[a-f0-9]+"/', '/value="PG-[A-Z0-9]+"/', '/\s+/'], ['csrf', 'login', ' '], (string)(explode('</section>', (string)(preg_split('~<section class="auth-section">~', $html)[1] ?? ''))[0] ?? ''));
$old = pg_post($on, '/m/business-login.php', $jar, 'NG', ['login' => 'PG-OLD1', 'password' => 'the-old-site-password'], '198.51.100.26'); $jar = [];
$nobody = pg_post($on, '/m/business-login.php', $jar, 'NG', ['login' => 'PG-ZZ99', 'password' => 'the-old-site-password'], '198.51.100.27'); $jar = [];
pg('#67 a carried-over partner typing the old password is told passwords do not carry over and how to set one', strpos($old['body'], 'The ID/email or password is incorrect.') !== false && strpos($old['body'], 'First time since the move?') !== false && strpos($old['body'], 'Passwords from the old site do not carry over') !== false && strpos($old['body'], '>Set your password</button>') !== false, pg_log($on));
pg('#67 the page answers the same for an ID that does not exist: no name, no masked email, nothing to tell them apart', $strip($old['body']) !== '' && $strip($old['body']) === $strip($nobody['body']) && strpos($old['body'], 'pg-old1') === false && strpos($old['body'], '@example.test') === false);
$r = pg_post($on, '/m/business-login.php', $jar, 'NG', ['action' => 'setup', 'login' => 'PG-ZZ99'], '198.51.100.28'); $jar = [];
pg('#67 "Set your password" for an unknown ID gets the same "if that member ID..." answer and sends nothing', strpos($r['body'], 'If that member ID or email is on an account that has not set a password here yet') !== false && (int)pg_scalar($db, 'SELECT COUNT(*) FROM m_account_claim_tokens') === $tokensBefore, pg_log($on));

/* #82 #81 a signed-in partner whose own country does not run the program */
$jarUs = [];
$in = pg_post($off, '/m/business-login.php', $jarUs, 'US', ['login' => 'PG-US1', 'password' => 'pg-partner-password-1'], '198.51.100.29');
$dash = pg_http($off, 'GET', '/m/distributor.php', $jarUs, 'US');
pg('#82 their dashboard says the program is not open in their country and offers no link to enroll', $in['status'] === 302 && $dash['status'] === 200 && strpos($dash['body'], 'The Brand Partner program is not open in United States.') !== false && strpos($dash['body'], '/m/business-enroll.php') === false, $in['status'].' '.$dash['status'].' '.pg_log($off));
$enroll = pg_http($off, 'GET', '/m/business-enroll.php', $jarUs, 'US');
pg('#82 the enroll page sends them back to the dashboard', $enroll['status'] === 303 && $enroll['location'] === '/m/distributor.php', $enroll['status'].' '.$enroll['location']);
$statement = pg_http($off, 'GET', '/m/business-statements.php', $jarUs, 'US');
$statementText = pg_text($statement['body']);
pg('#81 with money left in an old wallet the statement shows it as held for review and does not say everything has been paid', $statement['status'] === 200 && strpos($statementText, 'A balance from the original software is held for review.') !== false && strpos($statementText, 'Registration wallet 150.25') !== false && strpos($statementText, 'has been paid') === false, pg_log($off));
pg('lapsed: the statement page shows the paid Fast Start and not the lapsed one or the $0.00 unilevel line', strpos($statementText, '12.34') !== false && strpos($statementText, '56.78') === false && strpos($statementText, 'Unilevel Bonus') === false, $statementText);
pg('unclosed: the statement page lists the unpaid bonus in the held notice', strpos($statementText, 'Registration wallet 150.25, Bonuses not yet paid out 20.01') !== false && strpos($statementText, 'has been paid') === false, $statementText);
pg('weekly: the statement page labels the weekly payout total in its own column and not as a credit', strpos($statement['body'], 'Weekly payout total') !== false
    && strpos($statement['body'], 'data-label="Weekly payout" class="bo-r">$32.35</td>') !== false && strpos($statement['body'], 'data-label="Credit" class="bo-r">$32.35') === false
    && strpos($statement['body'], 'weekly_close') === false && strpos($statementText, 'It is not extra money.') !== false, $statementText);
$jarNg = [];
pg_post($off, '/m/business-login.php', $jarNg, 'NG', ['login' => 'PG-NG1', 'password' => 'pg-partner-password-1'], '198.51.100.30');
$statementNg = pg_text(pg_http($off, 'GET', '/m/business-statements.php', $jarNg, 'NG')['body']);
pg('#81 with every old wallet at zero the statement says earlier earnings have been paid', strpos($statementNg, 'Everything you earned under the original plan has been paid.') !== false && strpos($statementNg, 'held for review') === false, pg_log($off));
pg('lapsed: a partner whose only old entry lapsed does not see it on the statement page', strpos($statementNg, '9.87') === false, $statementNg);
pg('weekly: the note is shown only where a weekly payout total is listed', strpos($statementNg, 'It is not extra money.') === false, $statementNg);
$dashNg = pg_http($off, 'GET', '/m/distributor.php', $jarNg, 'NG');
pg('#82 a partner in a program country keeps the enroll link', strpos($dashNg['body'], '/m/business-enroll.php') !== false && strpos($dashNg['body'], 'is not open in') === false, pg_log($off));

/* #68 Admin > Email partners: the page's own source, since it needs an admin sign-in to open */
$pe = (string)file_get_contents(__DIR__.'/../m/admin/partner-email.php');
pg('#68 the list starts on the program countries, a click sends at most 100, and the default text is a plain account notice', strpos($pe, "\$src['country'] ?? 'program'") !== false && strpos($pe, 'const PE_BATCH_MAX = 100;') !== false
    && strpos($pe, 'Your Upward account has moved: set your new password') !== false && !preg_match('/your team, your rank/i', $pe));

/* ---------- put everything back ---------- */
$cleanup();
foreach ($savedCountries as $code => $row) if ($row) $db->query("UPDATE m_countries SET enabled=".(int)$row['enabled'].",brand_partner_program=".(int)$row['brand_partner_program'].",sales_rate=".(float)$row['sales_rate'].",commission_rate=".(float)$row['commission_rate']." WHERE country_code='{$code}'");
countries_all(false, true);
echo $failures === 0 ? "\nPROGRAM FIX2 PASS\n" : "\n{$failures} PROGRAM FIX2 FAILURE(S)\n";
exit($failures === 0 ? 0 : 1);
