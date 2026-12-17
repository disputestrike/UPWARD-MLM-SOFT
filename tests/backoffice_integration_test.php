<?php
declare(strict_types=1);

/*
 * BACKOFFICE (wave 2) integration test against a real MySQL. Builds its own fixtures (two
 * separate organisations under BOT-* member IDs, pack and bottle products, a posted week,
 * ranks, KYC, a customer, a bank account) and removes them first and last. Proves:
 *   home data (rank card, activity countdown, balances in local money), statements, week
 *   drill-down and CSV, tree access limited to the partner's own organisation, team-list
 *   filters and pages, customers, own orders, enrollment with a pack (partner + reserved pack
 *   order at the member price in the new partner's currency + payment link email + welcome
 *   email), paying that order by Paystack through the PAYMENTS pipeline with the reservation
 *   replaced, a lapsed reservation reserved again, profile and password changes, ID card and
 *   certificate rules, the plan page rendered from the live rules, and every page rendered in
 *   a real PHP process without PHP errors.
 */
putenv('APP_ENV=test');
putenv('APP_URL=http://upward.test');
putenv('APP_SECRET=backoffice-integration-secret-at-least-32-bytes');
putenv('COMMISSIONS_ENABLED=0');
putenv('PAYSTACK_SECRET_KEY=sk_test_backoffice_integration_0001');
putenv('PAYSTACK_PUBLIC_KEY=pk_test_backoffice_integration_0001');

require_once __DIR__.'/../m/inc/person_auth.php';
require_once __DIR__.'/../m/inc/payments.php';
require_once __DIR__.'/../m/inc/network.php';
require_once __DIR__.'/../m/inc/compensation_v2.php';
error_reporting(E_ALL);

$db = db();
/* These totals are list prices without delivery zones; zones are tested in switches_shipping_integration_test.php. The
   zones are switched back to how they were when this test ends, however it ends, so the tests after it see them. */
$zonesBefore = []; $__z = $db ? @$db->query('SELECT id,active FROM m_shipping_zones') : false;
while ($__z && ($__row = $__z->fetch_assoc())) $zonesBefore[(int)$__row['id']] = (int)$__row['active'];
register_shutdown_function(static function () use ($db, $zonesBefore): void {
    foreach ($zonesBefore as $zoneId => $active) @$db->query('UPDATE m_shipping_zones SET active='.(int)$active.' WHERE id='.(int)$zoneId);
});
@$db->query("UPDATE m_shipping_zones SET active=0");
if (!$db) { fwrite(STDERR, "FAIL - integration database unavailable\n"); exit(1); }
/* these checks exercise the engine with US fixtures; the country rule (no PV outside Brand Partner program countries) is
   tested in country_program_integration_test.php, so the US runs the program for the length of this test */
$programBefore = (int)(($r = $db->query("SELECT brand_partner_program FROM m_countries WHERE country_code='US'")) ? ($r->fetch_row()[0] ?? 0) : 0);
$db->query("UPDATE m_countries SET brand_partner_program=1 WHERE country_code='US'");
if (function_exists('countries_all')) countries_all(false, true);
$failures = 0;
$passes = 0;
function bot_check(string $name, bool $condition, string $detail = ''): void
{
    global $failures, $passes;
    echo ($condition ? 'PASS' : 'FAIL')." - {$name}".(!$condition && $detail !== '' ? " ({$detail})" : '')."\n";
    if ($condition) $passes++; else $failures++;
}
function bot_x(mysqli $db, string $sql): void
{
    if (!$db->query($sql)) throw new RuntimeException('fixture failed: '.$db->error.' :: '.$sql);
}
function bot_v(mysqli $db, string $sql): mixed
{
    $result = $db->query($sql);
    if (!$result) throw new RuntimeException('query failed: '.$db->error.' :: '.$sql);
    $row = $result->fetch_row();
    return $row[0] ?? null;
}
function bot_rows(mysqli $db, string $sql): array
{
    $result = $db->query($sql);
    if (!$result) throw new RuntimeException('query failed: '.$db->error.' :: '.$sql);
    return $result->fetch_all(MYSQLI_ASSOC);
}
function bot_q(mysqli $db, string $value): string { return "'".$db->real_escape_string($value)."'"; }
function bot_table(mysqli $db, string $table): bool { return (int)bot_v($db, 'SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='.bot_q($db, $table)) > 0; }
function bot_column(mysqli $db, string $name, string $definition): void
{
    if ((int)bot_v($db, "SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='eshop_products' AND COLUMN_NAME=".bot_q($db, $name)) === 0) {
        bot_x($db, "ALTER TABLE eshop_products ADD COLUMN `{$name}` {$definition}");
    }
}
function bot_order(mysqli $db, string $ref): array { return bot_rows($db, 'SELECT * FROM m_orders WHERE ref='.bot_q($db, $ref))[0] ?? []; }
function bot_mail_count(mysqli $db, string $email, string $flow): int { return (int)bot_v($db, 'SELECT COUNT(*) FROM m_email_queue WHERE to_email='.bot_q($db, $email).' AND flow='.bot_q($db, $flow)); }

const BOT_DOMAIN = '@bo-test.example';
const BOT_PASSWORD = 'correct horse battery staple bot';

/* Render one page in a separate PHP process with a given session, GET and POST. PHP warnings,
   notices and fatals are written into the output with a PHP-ERROR / PHP-FATAL marker. */
function bot_page(string $page, array $session = [], array $get = [], array $post = [], bool $validCsrf = true): string
{
    $root = dirname(__DIR__);
    $env = [];
    foreach (['APP_ENV', 'APP_URL', 'APP_SECRET', 'COMMISSIONS_ENABLED', 'PAYSTACK_SECRET_KEY', 'PAYSTACK_PUBLIC_KEY', 'DB_HOST', 'DB_USER', 'DB_PASS', 'DB_NAME', 'DB_PORT', 'DB_URL', 'MYSQL_URL', 'DATABASE_URL'] as $key) {
        $value = getenv($key);
        if ($value !== false) $env[$key] = (string)$value;
    }
    $spec = ['root' => $root, 'page' => $page, 'session' => $session, 'get' => $get, 'post' => $post, 'csrf' => $validCsrf, 'env' => $env];
    $specFile = tempnam(sys_get_temp_dir(), 'bospec');
    file_put_contents($specFile, json_encode($spec, JSON_UNESCAPED_SLASHES));
    $harness = sys_get_temp_dir().DIRECTORY_SEPARATOR.'backoffice-page-harness-'.getmypid().'.php';
    if (!is_file($harness)) {
        file_put_contents($harness, <<<'PHP'
<?php
$spec = json_decode((string)file_get_contents($argv[1]), true);
foreach ($spec['env'] as $key => $value) putenv($key.'='.$value);
error_reporting(E_ALL);
set_error_handler(static function (int $no, string $message, string $file, int $line): bool { echo PHP_EOL.'PHP-ERROR: '.$message.' @ '.basename($file).':'.$line.PHP_EOL; return true; });
register_shutdown_function(static function (): void { $e = error_get_last(); if ($e && in_array($e['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR], true)) echo PHP_EOL.'PHP-FATAL: '.$e['message'].' @ '.basename($e['file']).':'.$e['line'].PHP_EOL; });
$_SERVER['REQUEST_METHOD'] = $spec['post'] ? 'POST' : 'GET';
$_SERVER['SCRIPT_NAME'] = '/'.$spec['page'];
$_SERVER['PHP_SELF'] = '/'.$spec['page'];
$_SERVER['REQUEST_URI'] = '/'.$spec['page'];
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
$_SERVER['HTTP_HOST'] = 'upward.test';
$_GET = $spec['get'];
$_POST = $spec['post'];
$_REQUEST = array_merge($_GET, $_POST);
$_FILES = [];
require $spec['root'].'/m/inc/auth.php';
foreach ($spec['session'] as $key => $value) $_SESSION[$key] = $value;
if ($spec['post']) $_POST['csrf'] = $spec['csrf'] ? csrf_token() : 'not-the-token';
$_REQUEST = array_merge($_GET, $_POST);
chdir(dirname($spec['root'].'/'.$spec['page']));
try { require $spec['root'].'/'.$spec['page']; } catch (Throwable $e) { echo PHP_EOL.'PHP-FATAL: '.get_class($e).': '.$e->getMessage().' @ '.basename($e->getFile()).':'.$e->getLine().PHP_EOL; }
PHP);
    }
    $process = proc_open([PHP_BINARY, '-d', 'display_errors=0', $harness, $specFile], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
    if (!is_resource($process)) return '';
    $out = (string)stream_get_contents($pipes[1]);
    $err = (string)stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    proc_close($process);
    @unlink($specFile);
    return $out.($err !== '' ? PHP_EOL.'PHP-ERROR: stderr '.$err : '');
}
function bot_clean(string $html): bool
{
    return $html !== '' && preg_match('/PHP-(ERROR|FATAL)|Fatal error|Warning:|Notice:|Deprecated:/', $html) !== 1;
}
function bot_snippet(string $html): string
{
    if (preg_match('/PHP-(ERROR|FATAL)[^\r\n]*/', $html, $m)) return $m[0];
    $text = trim((string)preg_replace('/\s+/', ' ', strip_tags($html)));
    return $text === '' ? '(no output: redirect or exit)' : substr($text, 0, 240);
}

function bot_cleanup(mysqli $db): void
{
    $ids = array_column(bot_rows($db, "SELECT legacy_distributor_id id FROM m_people WHERE canonical_email LIKE '%".BOT_DOMAIN."' OR legacy_distributor_id LIKE 'BOT-%'"), 'id');
    $ids = array_values(array_filter(array_map('strval', $ids), static fn($id) => $id !== ''));
    $refs = array_column(bot_rows($db, "SELECT ref FROM m_orders WHERE email LIKE '%".BOT_DOMAIN."'"), 'ref');
    $orderList = $refs ? implode(',', array_map(static fn($r) => bot_q($db, (string)$r), $refs)) : "''";
    $intentIds = array_column(bot_rows($db, "SELECT id FROM m_payment_intents WHERE order_ref IN ({$orderList}) OR customer_snapshot LIKE '%".BOT_DOMAIN."%'"), 'id');
    $intentList = $intentIds ? implode(',', array_map('intval', $intentIds)) : '0';
    $intentRefs = array_column(bot_rows($db, "SELECT intent_ref FROM m_payment_intents WHERE id IN ({$intentList})"), 'intent_ref');
    $intentRefList = $intentRefs ? implode(',', array_map(static fn($r) => bot_q($db, (string)$r), $intentRefs)) : "''";
    bot_x($db, "DELETE FROM m_inventory_reservations WHERE payment_intent_id IN ({$intentList})");
    if (bot_table($db, 'm_earnings_payments')) bot_x($db, "DELETE FROM m_earnings_payments WHERE order_ref IN ({$orderList})");
    bot_x($db, "DELETE FROM m_payment_events WHERE provider_order_id IN ({$intentRefList}) OR event_id LIKE 'bot-%'");
    bot_x($db, "DELETE FROM m_payment_intents WHERE id IN ({$intentList})");
    if (bot_table($db, 'm_bank_transfer_events')) bot_x($db, "DELETE FROM m_bank_transfer_events WHERE order_ref IN ({$orderList})");
    if (bot_table($db, 'm_bank_transfer_orders')) bot_x($db, "DELETE FROM m_bank_transfer_orders WHERE order_ref IN ({$orderList})");
    if (bot_table($db, 'm_manual_payment_submissions')) bot_x($db, "DELETE FROM m_manual_payment_submissions WHERE order_ref IN ({$orderList})");
    bot_x($db, "DELETE FROM m_order_state_events WHERE order_ref IN ({$orderList})");
    $eventRefs = array_column(bot_rows($db, "SELECT event_ref FROM m_compensation_events WHERE order_ref IN ({$orderList})"), 'event_ref');
    if ($eventRefs) bot_x($db, 'DELETE FROM m_volume_events WHERE source_event_ref IN ('.implode(',', array_map(static fn($r) => bot_q($db, (string)$r), $eventRefs)).')');
    bot_x($db, "DELETE FROM m_compensation_events WHERE order_ref IN ({$orderList})");
    if (bot_table($db, 'm_commissions')) bot_x($db, "DELETE FROM m_commissions WHERE order_ref IN ({$orderList})");
    bot_x($db, "DELETE item FROM m_order_items item JOIN m_orders o ON o.id=item.order_id WHERE o.ref IN ({$orderList})");
    bot_x($db, "DELETE FROM m_orders WHERE ref IN ({$orderList})");
    if (bot_table($db, 'm_payment_authorizations')) bot_x($db, "DELETE FROM m_payment_authorizations WHERE email LIKE '%".BOT_DOMAIN."'");
    bot_x($db, "DELETE FROM m_email_queue WHERE to_email LIKE '%".BOT_DOMAIN."'");
    bot_x($db, "DELETE FROM m_customer_sponsors WHERE email LIKE '%".BOT_DOMAIN."' OR sponsor_member_id LIKE 'BOT-%'");
    bot_x($db, "DELETE FROM m_backoffice_enrollment_events WHERE enrollment_ref IN (SELECT enrollment_ref FROM m_backoffice_enrollments WHERE sponsor_id LIKE 'BOT-%')");
    bot_x($db, "DELETE FROM m_backoffice_enrollments WHERE sponsor_id LIKE 'BOT-%'");
    bot_x($db, "DELETE FROM m_compensation_awards WHERE period_ref LIKE 'BOT-WEEK-%'");
    bot_x($db, "DELETE FROM m_compensation_periods WHERE period_ref LIKE 'BOT-WEEK-%'");
    bot_x($db, "DELETE FROM m_compensation_plan_versions WHERE plan_version='bot-plan-test'");
    if ($ids) {
        $list = implode(',', array_map(static fn($id) => bot_q($db, $id), $ids));
        $people = array_column(bot_rows($db, "SELECT person_ref FROM m_people WHERE legacy_distributor_id IN ({$list})"), 'person_ref');
        $peopleList = $people ? implode(',', array_map(static fn($r) => bot_q($db, (string)$r), $people)) : "''";
        bot_x($db, "DELETE FROM m_kyc_documents WHERE person_ref IN ({$peopleList})");
        bot_x($db, "DELETE FROM m_account_claim_tokens WHERE person_ref IN ({$peopleList})");
        bot_x($db, "DELETE FROM m_account_credentials WHERE person_ref IN ({$peopleList})");
        bot_x($db, "DELETE FROM m_volume_events WHERE participant_id IN ({$list})");
        bot_x($db, "DELETE FROM m_compensation_balances WHERE participant_id IN ({$list})");
        bot_x($db, "DELETE FROM m_rank_events WHERE participant_id IN ({$list})");
        bot_x($db, "DELETE FROM m_rank_status WHERE participant_id IN ({$list})");
        bot_x($db, "DELETE FROM m_member_audit WHERE subject_id IN ({$list})");
        bot_x($db, "DELETE FROM m_member_profiles WHERE member_id IN ({$list})");
        bot_x($db, "DELETE FROM m_binary_closure WHERE member_id IN ({$list}) OR ancestor_id IN ({$list})");
        bot_x($db, "DELETE FROM m_sponsor_closure WHERE member_id IN ({$list}) OR ancestor_id IN ({$list})");
        bot_x($db, "DELETE FROM m_binary_positions WHERE member_id IN ({$list})");
        bot_x($db, "DELETE FROM m_sponsor_relationships WHERE member_id IN ({$list})");
        bot_x($db, "DELETE FROM m_people WHERE legacy_distributor_id IN ({$list})");
    }
    if (bot_table($db, 'm_stock_movements')) bot_x($db, 'DELETE FROM m_stock_movements WHERE product_id IN (900401,900402,900403)');
    if (bot_table($db, 'm_pack_items')) bot_x($db, 'DELETE FROM m_pack_items WHERE pack_product_id=900403');
    if (bot_table($db, 'eshop_products')) bot_x($db, 'DELETE FROM eshop_products WHERE product_id IN (900401,900402,900403)');
    bot_x($db, "DELETE FROM m_bank_account_changes WHERE requested_by LIKE 'test-bo-%'");
    bot_x($db, "DELETE FROM m_bank_accounts WHERE created_by LIKE 'test-bo-%'");
    bot_x($db, "DELETE FROM m_rate WHERE rkey LIKE 'business-%'");
}

/* Recorded Paystack responses: no network. */
$GLOBALS['bot_verify'] = [];
paystack_http_set(static function (string $method, string $url, array $headers, ?string $body): array {
    $payload = $body === null ? [] : (json_decode($body, true) ?: []);
    $path = (string)parse_url($url, PHP_URL_PATH);
    if ($path === '/transaction/initialize') {
        return ['status' => 200, 'body' => json_encode(['status' => true, 'message' => 'Authorization URL created', 'data' => ['authorization_url' => 'https://checkout.paystack.com/'.strtolower(substr((string)$payload['reference'], 3, 12)), 'access_code' => 'acc_bo', 'reference' => $payload['reference']]])];
    }
    if (str_starts_with($path, '/transaction/verify/')) {
        $reference = rawurldecode(substr($path, strlen('/transaction/verify/')));
        $data = $GLOBALS['bot_verify'][$reference] ?? null;
        return $data ? ['status' => 200, 'body' => json_encode(['status' => true, 'message' => 'Verification successful', 'data' => $data])] : ['status' => 400, 'body' => json_encode(['status' => false, 'message' => 'Transaction reference not found'])];
    }
    return ['status' => 404, 'body' => json_encode(['status' => false, 'message' => 'Not found'])];
});
function bot_paystack_tx(string $reference, int $amountMinor, string $email, string $currency = 'NGN'): array
{
    return ['id' => random_int(81000000, 81999999), 'domain' => 'test', 'status' => 'success', 'reference' => $reference, 'amount' => $amountMinor, 'currency' => $currency,
        'paid_at' => gmdate('Y-m-d\TH:i:s.000\Z'), 'channel' => 'card', 'gateway_response' => 'Successful', 'customer' => ['email' => $email],
        'authorization' => ['authorization_code' => 'AUTH_backofficetest01', 'last4' => '4081', 'exp_month' => '12', 'exp_year' => '2031', 'card_type' => 'visa', 'bank' => 'TEST BANK', 'reusable' => true, 'signature' => 'SIG_bo01']];
}

$ngOriginal = null;
try {
    bot_cleanup($db);

    /* ------------------------------------------------------------ fixtures */
    bot_x($db, "CREATE TABLE IF NOT EXISTS eshop_products (product_id BIGINT NOT NULL PRIMARY KEY,product_name VARCHAR(190) NOT NULL DEFAULT '',qty INT NOT NULL DEFAULT 0) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    foreach (['price' => 'DECIMAL(14,2) NOT NULL DEFAULT 0', 'points' => 'DECIMAL(14,4) NOT NULL DEFAULT 0', 'bv' => 'DECIMAL(14,4) NOT NULL DEFAULT 0', 'image' => "VARCHAR(190) NOT NULL DEFAULT ''",
        'description' => 'TEXT NULL', 'category' => "VARCHAR(80) NOT NULL DEFAULT ''", 'status' => "VARCHAR(24) NOT NULL DEFAULT '0'", 'sku' => "VARCHAR(80) NOT NULL DEFAULT ''",
        'dp' => 'DOUBLE NOT NULL DEFAULT 0', 'is_pack' => 'TINYINT(1) NOT NULL DEFAULT 0', 'pack_pv' => 'DECIMAL(14,4) NOT NULL DEFAULT 0', 'product_type' => 'INT NOT NULL DEFAULT 0'] as $name => $definition) bot_column($db, $name, $definition);
    bot_x($db, "INSERT INTO eshop_products (product_id,product_name,price,dp,points,bv,qty,image,description,category,status,sku,is_pack,pack_pv,product_type) VALUES
        (900401,'BO Starter Pack',60,50,50,50,20,'','Backoffice test pack','capsules','1','BOT-900401',1,50,1),
        (900402,'BO Bottle',30,25,25,25,50,'','Backoffice test bottle','capsules','1','BOT-900402',0,0,0)");
    catalog_publications(true);
    $ngOriginal = bot_rows($db, "SELECT sales_rate,commission_rate,shipping_flat_local,free_shipping_threshold_local,vat_rate,enabled FROM m_countries WHERE country_code='NG'")[0] ?? null;
    bot_x($db, "UPDATE m_countries SET sales_rate=1500,commission_rate=1000,shipping_flat_local=0,free_shipping_threshold_local=0,vat_rate=7.5,enabled=1 WHERE country_code='NG'");
    bot_x($db, "UPDATE m_countries SET enabled=1 WHERE country_code='US'");
    countries_all(false, true);
    foreach (['payments.bank_transfer_enabled' => true, 'payments.paystack_enabled' => true, 'payments.paystack_currencies' => ['NGN'], 'payments.bank_transfer_hold_hours' => 72] as $key => $value) {
        setting_save($db, $key, $value, 'test-bo-admin', 'backoffice integration fixture');
    }
    if (function_exists('settings_all')) settings_all(true);
    [$proposed, $changeRef] = bank_account_propose($db, 'create', 0, ['country_code' => 'NG', 'currency' => 'NGN', 'bank_name' => 'BO Test Bank', 'account_name' => 'Upward International LLC', 'account_number' => '0099887766', 'bank_code' => '058', 'instructions' => 'Use the payment reference.', 'sort_order' => 1], 'Backoffice test account', 'test-bo-maker');
    $changeId = (int)bot_v($db, 'SELECT id FROM m_bank_account_changes WHERE change_ref='.bot_q($db, (string)$changeRef));
    [$approved] = bank_account_decide($db, $changeId, 'approve', 'Checked for the test', 'test-bo-checker');
    bot_check('fixture: a Nigerian bank account is live for bank transfer', $proposed && $approved && bank_account_for('NG', 'NGN') !== null);

    $people = [
        ['BOT-ROOT', 'Ada Root', 1], ['BOT-OTHER', 'Other Org Root', 0],
    ];
    foreach ($people as [$id, $name, $rank]) {
        $ref = legacy_person_ref('distributor', $id); $email = strtolower($id).BOT_DOMAIN; $hash = hash('sha256', $email); $digest = hash('sha256', 'bot|'.$id);
        $stmt = $db->prepare("INSERT INTO m_people (person_ref,account_kind,legacy_distributor_id,canonical_email,email_sha256,display_name,phone,current_rank,commission_eligible,status,source_record_sha256) VALUES (?,'distributor',?,?,?,?,'08030000000',?,1,'active',?)");
        $stmt->bind_param('sssssis', $ref, $id, $email, $hash, $name, $rank, $digest);
        $stmt->execute();
    }
    $enroll = static function (string $id, string $name, string $sponsor, string $parent, string $leg) use ($db): void {
        [$ok, $msg] = network_enroll_distributor($db, ['member_id' => $id, 'email' => strtolower($id).BOT_DOMAIN, 'name' => $name, 'phone' => '08030000001', 'sponsor_id' => $sponsor, 'parent_id' => $parent, 'leg' => $leg, 'country_code' => 'NG'], 'test-bo');
        if (!$ok) throw new RuntimeException('enroll '.$id.': '.$msg);
    };
    $enroll('BOT-L1', 'First Left', 'BOT-ROOT', 'BOT-ROOT', 'L');
    $enroll('BOT-R1', 'First Right', 'BOT-ROOT', 'BOT-ROOT', 'R');
    $enroll('BOT-L2', 'Second Left', 'BOT-L1', 'BOT-L1', 'L');
    $enroll('BOT-OTHERC', 'Other Org Child', 'BOT-OTHER', 'BOT-OTHER', 'L');
    bot_x($db, "UPDATE m_people SET current_rank=1 WHERE legacy_distributor_id='BOT-L1'");
    bot_x($db, "INSERT INTO m_member_profiles (member_id,country_code,city,updated_by) VALUES ('BOT-ROOT','NG','Lagos','test-bo') ON DUPLICATE KEY UPDATE country_code='NG'");
    $rootRef = legacy_person_ref('distributor', 'BOT-ROOT');
    $l1Ref = legacy_person_ref('distributor', 'BOT-L1');
    foreach ([$rootRef, $l1Ref] as $personRef) {
        $hash = password_hash(BOT_PASSWORD, PASSWORD_DEFAULT);
        $stmt = $db->prepare("INSERT INTO m_account_credentials (person_ref,password_hash,status,email_verified_at,password_changed_at) VALUES (?,?,'active',NOW(),DATE_SUB(NOW(),INTERVAL 1 DAY))");
        $stmt->bind_param('ss', $personRef, $hash);
        $stmt->execute();
    }
    bot_x($db, "INSERT INTO m_kyc_documents (person_ref,doc_type,doc_subtype,file_id,status,reviewed_by,reviewed_at) VALUES (".bot_q($db, $rootRef).",'id_document','passport',0,'approved','test-bo',NOW()),(".bot_q($db, $rootRef).",'proof_of_address','utility_bill',0,'approved','test-bo',NOW())");
    bot_x($db, "INSERT INTO m_rank_status (participant_id,paid_as_rank,title_rank,trail_json,last_week_ends_at) VALUES ('BOT-ROOT',1,2,'[2,2,1]',DATE_SUB(NOW(),INTERVAL 2 DAY))");
    foreach ([['BOT-ROOT', 0, 1, 40], ['BOT-ROOT', 1, 2, 20], ['BOT-L1', 0, 1, 10], ['BOT-OTHER', 0, 1, 5]] as [$id, $prev, $rank, $daysAgo]) {
        bot_x($db, "INSERT INTO m_rank_events (rank_event_ref,participant_id,previous_rank,achieved_rank,status,evidence_sha256,achieved_at) VALUES ('RANK2-BOT-{$id}-{$rank}','{$id}',{$prev},{$rank},'verified','".hash('sha256', $id.$rank)."',DATE_SUB(NOW(),INTERVAL {$daysAgo} DAY))");
    }
    bot_x($db, "INSERT INTO m_compensation_balances (participant_id,held,available,reserved,lifetime_earned,lifetime_paid,currency) VALUES ('BOT-ROOT',5,12.5,0,40,22.5,'USD')");
    bot_x($db, "INSERT INTO m_compensation_periods (period_ref,period_type,starts_at,ends_at,plan_version,status) VALUES
        ('BOT-WEEK-1','weekly',DATE_SUB(CURDATE(),INTERVAL 14 DAY),DATE_SUB(CURDATE(),INTERVAL 7 DAY),'bot-test','posted'),
        ('BOT-WEEK-2','weekly',DATE_SUB(CURDATE(),INTERVAL 7 DAY),CURDATE(),'bot-test','calculated')");
    bot_x($db, "INSERT INTO m_compensation_awards (award_ref,period_ref,participant_id,source_event_ref,source_participant_id,bonus_type,bonus_level,base_amount,rate,gross_amount,status) VALUES
        ('BOT-AWD-1','BOT-WEEK-1','BOT-ROOT','bot-src-1','bot-cust1".BOT_DOMAIN."','customer',0,50,0.2,10,'available'),
        ('BOT-AWD-2','BOT-WEEK-1','BOT-ROOT','bot-src-2','BOT-L1','fast_start',0,50,0.2,10,'available'),
        ('BOT-AWD-3','BOT-WEEK-1','BOT-OTHER','bot-src-3','BOT-OTHERC','fast_start',0,50,0.2,99,'available'),
        ('BOT-AWD-4','BOT-WEEK-2','BOT-ROOT','bot-src-4','BOT-L1','unilevel',1,50,0.1,5,'held')");

    /* Paid own orders make BOT-ROOT and BOT-L1 active; a paid retail order is credited to BOT-ROOT. */
    $ng = country_get('NG');
    $paidOrder = static function (string $userId, string $personRef, string $email, string $sponsorId, string $channel, float $bv) use ($db): string {
        $o = create_order(['email' => $email, 'name' => 'BOT buyer', 'phone' => '', 'address' => '1 Test Street, Lagos', 'user_id' => $userId, 'purchaser_person_ref' => $personRef,
            'compensation_sponsor_id' => $sponsorId, 'items' => [['product_id' => 900402, 'name' => 'BO Bottle', 'qty' => 2, 'price' => 37500, 'sub' => 0, 'line' => 75000, 'unit_bv' => $bv / 2, 'line_bv' => $bv, 'net_line_sales' => 75000, 'is_pack' => 0, 'price_channel' => $channel]],
            'subtotal' => 75000, 'commissionable_subtotal' => 75000, 'commissionable_bv' => $bv, 'discount' => 0, 'shipping' => 0, 'tax' => 0, 'tax_state' => '', 'total' => 75000, 'code' => '',
            'is_subscription' => 0, 'source' => 'bot-test', 'status' => 'paid', 'currency' => 'NGN', 'country_code' => 'NG', 'sales_rate' => 1500, 'commission_rate' => 1000, 'price_channel' => $channel]);
        if (!$o) throw new RuntimeException('paid order fixture failed');
        bot_x($db, "UPDATE m_orders SET payment_status='captured',payment_provider='bank_transfer',paid_at=NOW(),tracking_number='TRK-BOT-1',carrier='GIG' WHERE ref='".$o['ref']."'");
        $db->begin_transaction(); compensation_capture_order_tx($db, (string)$o['ref']); $db->commit();
        return (string)$o['ref'];
    };
    $rootOrder = $paidOrder('BOT-ROOT', $rootRef, 'bot-root'.BOT_DOMAIN, '', 'member_online', 50);
    $paidOrder('BOT-L1', $l1Ref, 'bot-l1'.BOT_DOMAIN, '', 'member_online', 50);
    bot_x($db, "INSERT INTO m_customer_sponsors (email,user_id,sponsor_member_id,source,locked_at,locked_order_ref) VALUES ('bot-cust1".BOT_DOMAIN."','','BOT-ROOT','referral_link',NOW(),''),('bot-cust2".BOT_DOMAIN."','','BOT-OTHER','referral_link',NULL,'')");
    $custOrder = $paidOrder('', '', 'bot-cust1'.BOT_DOMAIN, 'BOT-ROOT', 'retail', 25);
    $paidOrder('', '', 'bot-cust2'.BOT_DOMAIN, 'BOT-OTHER', 'retail', 25);
    activity_distributors($db, true);
    $root = business_claim_person($db, 'BOT-ROOT', 'bot-root'.BOT_DOMAIN);
    $rootPerson = bot_rows($db, "SELECT * FROM m_people WHERE legacy_distributor_id='BOT-ROOT'")[0];
    $l1Person = bot_rows($db, "SELECT * FROM m_people WHERE legacy_distributor_id='BOT-L1'")[0];
    $session = static fn(string $personRef, string $memberId, int $loginAt = 0): array => ['m_person_ref' => $personRef, 'm_distributor_id' => $memberId, 'm_business_login_at' => $loginAt ?: time(), 'm_last_seen' => time()];
    $asRoot = $session($rootRef, 'BOT-ROOT');
    $asL1 = $session($l1Ref, 'BOT-L1');
    bot_check('fixture: two organisations and a signed-in partner exist', $root !== null && network_is_descendant($db, 'binary', 'BOT-L2', 'BOT-ROOT'));

    /* ------------------------------------------------------------ home */
    $home = backoffice_home($db, $rootPerson);
    bot_check('home: rank card shows paid-as rank and title from rank_status()', $home['rank'] !== null && $home['rank']['paid_as_name'] === backoffice_rank_name(1) && $home['rank']['title_name'] === backoffice_rank_name(2));
    bot_check('home: rank card has the next rank with LTV, STV, customers and weeks progress', is_array($home['rank']['next']) && isset($home['rank']['next']['ltv'][1], $home['rank']['next']['stv'][1], $home['rank']['next']['customers'][1], $home['rank']['next']['weeks'][1]));
    bot_check('home: activity countdown from activity_status(): own 50 PV + customer 25 PV this cycle, active, days left', $home['activity'] !== null && $home['activity']['active'] === true
        && abs((float)$home['activity']['pv'] - 75.0) < 0.001 && (int)$home['activity']['days_left'] > 0 && (int)$home['activity']['days_left'] <= 56 && (float)$home['activity']['binary_rate'] === 0.05,
        json_encode($home['activity']));
    bot_check('home: active personally enrolled partner on the left is reported', !empty($home['activity']['left_active_direct']) && empty($home['activity']['right_active_direct']));
    bot_check('home: balances are in the partner\'s local money (Nigeria, commission rate 1000) with points', $home['money']['currency'] === 'NGN' && abs($home['money']['rate'] - 1000.0) < 0.001
        && backoffice_local((float)$home['balance']['available'], $home['money']) === money_in(12500, 'NGN') && abs((float)$home['balance']['held'] - 5.0) < 0.001);
    bot_check('home: KYC approved and no payout account prompts are computed', $home['kyc'] === 'approved' && $home['payout_profile'] === null);
    bot_check('home: referral link is the pricing referral link', $home['referral'] === pricing_referral_link('BOT-ROOT') && str_contains($home['referral'], 'u=BOT-ROOT'));
    bot_check('home: team snapshot counts left and right', (int)$home['team']['left_count'] === 2 && (int)$home['team']['right_count'] === 1 && (int)$home['team']['sponsored'] === 2, json_encode($home['team']));
    $o = bot_page('m/distributor.php', $asRoot);
    bot_check('page: home renders rank, countdown, local balance, links and the nav', bot_clean($o) && str_contains($o, 'Welcome, Ada Root') && str_contains($o, 'days left') && str_contains($o, esc(money_in(12500, 'NGN')))
        && str_contains($o, 'u=BOT-ROOT') && str_contains($o, 'Business Center menu') && str_contains($o, 'Add payout account'), bot_snippet($o));
    $o = bot_page('m/distributor.php');
    bot_check('page: home without a session shows nothing (redirect to sign-in)', !str_contains($o, 'Welcome,'), bot_snippet($o));

    /* ------------------------------------------------------------ statements */
    $weeks = backoffice_statement($db, 'BOT-ROOT', 52);
    $week = $weeks[0] ?? [];
    bot_check('statements: only approved weeks, per stream', count($weeks) === 1 && ($week['period_ref'] ?? '') === 'BOT-WEEK-1' && abs((float)$week['streams']['customer'] - 10) < 0.001 && abs((float)$week['net'] - 20) < 0.001);
    $lines = backoffice_statement_lines($db, 'BOT-ROOT', 'BOT-WEEK-1');
    bot_check('statements: week drill-down shows only the partner\'s own award lines', $lines !== null && count($lines['lines']) === 2 && !in_array('BOT-AWD-3', array_column($lines['lines'], 'award_ref'), true));
    bot_check('statements: a week not yet approved cannot be opened', backoffice_statement_lines($db, 'BOT-ROOT', 'BOT-WEEK-2') === null);
    $csvRows = backoffice_statement_csv_rows($weeks, $home['money']);
    bot_check('statements: CSV rows carry points and local money', abs((float)$csvRows[0]['net_points'] - 20) < 0.001 && abs((float)$csvRows[0]['net_local'] - 20000) < 0.001 && $csvRows[0]['currency'] === 'NGN');
    bot_check('statements: CSV neutralises spreadsheet formulas but keeps negative numbers', backoffice_csv_cell('=HYPERLINK("x")') === "'=HYPERLINK(\"x\")" && backoffice_csv_cell('-12.50') === '-12.50'
        && str_starts_with(backoffice_csv(['a', 'b'], [['=1+2', '3']]), "a,b\n'=1+2,3"));
    $o = bot_page('m/business-statements.php', $asRoot, ['csv' => '1']);
    bot_check('page: statement CSV download', str_starts_with($o, 'week_start,week_end,status') && str_contains($o, '20000.00') && !str_contains($o, '<html'), substr($o, 0, 160));
    $o = bot_page('m/business-statements.php', $asRoot, ['week' => 'BOT-WEEK-1']);
    bot_check('page: statement week drill-down', bot_clean($o) && str_contains($o, 'Fast Start') && str_contains($o, 'BOT-L1') && !str_contains($o, '99.00'), bot_snippet($o));
    $o = bot_page('m/business-statements.php', $asRoot, ['week' => 'BOT-WEEK-1', 'csv' => '1']);
    bot_check('page: week lines CSV', str_starts_with($o, 'stream,level,from') && str_contains($o, 'Customer commission'), substr($o, 0, 160));

    /* ------------------------------------------------------------ team access */
    bot_check('access: own team members are visible in both trees', backoffice_in_org($db, 'BOT-ROOT', 'BOT-L2') && backoffice_in_org($db, 'BOT-ROOT', 'BOT-L2', 'binary') && backoffice_in_org($db, 'BOT-ROOT', 'BOT-L2', 'sponsor'));
    bot_check('access: another organisation is never visible', !backoffice_in_org($db, 'BOT-ROOT', 'BOT-OTHER') && !backoffice_in_org($db, 'BOT-ROOT', 'BOT-OTHERC') && !backoffice_in_org($db, 'BOT-ROOT', ''));
    bot_check('access: a partner cannot see their upline', !backoffice_in_org($db, 'BOT-L1', 'BOT-ROOT'));
    bot_check('access: tree views refuse members outside the organisation', backoffice_binary_view($db, 'BOT-ROOT', 'BOT-OTHERC') === null && backoffice_sponsor_view($db, 'BOT-ROOT', 'BOT-OTHER') === null);
    $view = backoffice_binary_view($db, 'BOT-ROOT', 'BOT-L1', 3);
    bot_check('tree: drill-down into the team shows the path from the partner and the children', $view !== null && array_column($view['path'], 'member_id') === ['BOT-ROOT'] && ($view['rows'][1][0]['member_id'] ?? '') === 'BOT-L2');
    $view = backoffice_binary_view($db, 'BOT-ROOT', '', 3);
    bot_check('tree: graphical rows are 1, 2, 4 wide with open slots marked', count($view['rows'][0]) === 1 && count($view['rows'][1]) === 2 && count($view['rows'][2]) === 4 && !empty($view['rows'][2][1]['empty']) && ($view['rows'][2][1]['parent'] ?? '') === 'BOT-L1');
    bot_check('tree: search finds only the partner\'s own team', array_column(backoffice_org_search($db, 'BOT-ROOT', 'Second Left'), 'member_id') === ['BOT-L2'] && backoffice_org_search($db, 'BOT-ROOT', 'BOT-OTHER') === []);
    $o = bot_page('m/business-tree.php', $asRoot, ['view' => 'binary', 'root' => 'BOT-OTHERC']);
    bot_check('page: opening another organisation\'s member is refused and shows nothing of them', bot_clean($o) && str_contains($o, 'That member is not in your team') && !str_contains($o, 'Other Org Child'), bot_snippet($o));
    $o = bot_page('m/business-tree.php', $asL1, ['view' => 'sponsor', 'root' => 'BOT-ROOT']);
    bot_check('page: a partner cannot open their sponsor\'s tree', str_contains($o, 'That member is not in your team') && !str_contains($o, 'First Right'), bot_snippet($o));
    $o = bot_page('m/business-tree.php', $asRoot, ['view' => 'binary', 'root' => 'BOT-L1']);
    bot_check('page: placement tree drill-down renders', bot_clean($o) && str_contains($o, 'Second Left') && str_contains($o, 'business-enroll.php?slot='), bot_snippet($o));
    $o = bot_page('m/business-tree.php', $asRoot, ['view' => 'sponsor', 'q' => 'Second']);
    bot_check('page: enrollment tree and team search render', bot_clean($o) && str_contains($o, 'First Left') && str_contains($o, 'BOT-L2'), bot_snippet($o));

    /* ------------------------------------------------------------ team list */
    $ids = static fn(array $list): array => array_column($list['rows'], 'member_id');
    $left = backoffice_team($db, 'BOT-ROOT', ['leg' => 'L']);
    bot_check('team list: leg filter', $ids($left) === ['BOT-L1', 'BOT-L2'], implode(',', $ids($left)));
    $direct = backoffice_team($db, 'BOT-ROOT', ['direct' => '1']);
    bot_check('team list: personally enrolled filter', $ids($direct) === ['BOT-L1', 'BOT-R1'], implode(',', $ids($direct)));
    $active = backoffice_team($db, 'BOT-ROOT', ['active' => 'yes']);
    $inactive = backoffice_team($db, 'BOT-ROOT', ['active' => 'no']);
    bot_check('team list: activity filter uses the engine\'s activity', $ids($active) === ['BOT-L1'] && in_array('BOT-R1', $ids($inactive), true) && !in_array('BOT-L1', $ids($inactive), true), implode(',', $ids($active)).' | '.implode(',', $ids($inactive)));
    bot_check('team list: rank and name filters', $ids(backoffice_team($db, 'BOT-ROOT', ['rank' => '1'])) === ['BOT-L1'] && $ids(backoffice_team($db, 'BOT-ROOT', ['q' => 'Second'])) === ['BOT-L2']);
    bot_check('team list: joined-date filter', count(backoffice_team($db, 'BOT-ROOT', ['joined_from' => date('Y-m-d', strtotime('+1 day'))])['rows']) === 0 && count(backoffice_team($db, 'BOT-ROOT', ['joined_to' => date('Y-m-d')])['rows']) === 3);
    $all = backoffice_team($db, 'BOT-ROOT', [], 1, 10);
    bot_check('team list: rows carry leg, depth and activity; other organisation absent', $all['total'] === 3 && $all['pages'] === 1 && $all['rows'][0]['leg'] !== '' && isset($all['rows'][0]['activity']['active']) && !in_array('BOT-OTHERC', $ids($all), true));
    $enrolledList = backoffice_enrolled($db, 'BOT-ROOT');
    bot_check('team list: personally enrolled with leg and activity', count($enrolledList) === 2 && in_array('L', array_column($enrolledList, 'leg'), true) && in_array('R', array_column($enrolledList, 'leg'), true));
    $o = bot_page('m/business-team.php', $asRoot, ['leg' => 'L', 'active' => 'yes']);
    bot_check('page: team list renders with filters', bot_clean($o) && str_contains($o, 'First Left') && !str_contains($o, 'Second Left</a>'), bot_snippet($o));

    /* ------------------------------------------------------------ customers and orders */
    $customers = backoffice_customers($db, 'BOT-ROOT');
    bot_check('customers: the partner\'s retail customers with their credited orders', $customers['total'] === 1 && ($customers['rows'][0]['email'] ?? '') === 'bot-cust1'.BOT_DOMAIN && (int)$customers['rows'][0]['orders'] === 1 && abs((float)$customers['rows'][0]['pv'] - 25) < 0.001);
    $detail = backoffice_customer_orders($db, 'BOT-ROOT', 'bot-cust1'.BOT_DOMAIN);
    bot_check('customers: one customer\'s orders credited to the partner', $detail !== null && array_column($detail['orders'], 'ref') === [$custOrder]);
    bot_check('customers: another partner\'s customer cannot be opened', backoffice_customer_orders($db, 'BOT-ROOT', 'bot-cust2'.BOT_DOMAIN) === null);
    $o = bot_page('m/business-customers.php', $asRoot, ['c' => 'bot-cust2'.BOT_DOMAIN]);
    bot_check('page: customers refuses another partner\'s customer', bot_clean($o) && str_contains($o, 'not one of yours') && str_contains($o, 'bot-cust1'), bot_snippet($o));
    $orders = backoffice_orders($db, $rootPerson);
    bot_check('orders: own orders with status and tracking', $orders['total'] === 1 && $orders['rows'][0]['ref'] === $rootOrder && $orders['rows'][0]['tracking_number'] === 'TRK-BOT-1');
    $o = bot_page('m/business-orders.php', $asRoot);
    bot_check('page: my orders renders with the invoice link', bot_clean($o) && str_contains($o, '/m/invoice.php?ref='.$rootOrder) && str_contains($o, 'TRK-BOT-1'), bot_snippet($o));

    /* ------------------------------------------------------------ enrollment with a pack */
    $base = ['phone' => '0803 555 0100', 'country_code' => 'NG', 'address' => '12 Allen Avenue', 'city' => 'Ikeja', 'state' => 'Lagos', 'zip' => '', 'product_id' => '900401', 'fulfillment' => 'ship'];
    $bad = backoffice_enroll($db, $rootPerson, $base + ['name' => 'Outside Slot', 'email' => 'bot-outside'.BOT_DOMAIN, 'placement' => 'manual', 'slot' => 'BOT-OTHERC:L']);
    bot_check('enroll: a position in another organisation is refused and nobody is created', !$bad['ok'] && str_contains($bad['message'], 'your own team') && (int)bot_v($db, "SELECT COUNT(*) FROM m_people WHERE canonical_email='bot-outside".BOT_DOMAIN."'") === 0);
    $bad = backoffice_enroll($db, $rootPerson, ['product_id' => '900402'] + $base + ['name' => 'Not A Pack', 'email' => 'bot-nopack'.BOT_DOMAIN, 'placement' => 'auto']);
    bot_check('enroll: a product that is not a pack is refused', !$bad['ok'] && str_contains($bad['message'], 'pack'));
    $bad = backoffice_enroll($db, $rootPerson, $base + ['name' => 'Taken Email', 'email' => 'bot-l1'.BOT_DOMAIN, 'placement' => 'auto']);
    bot_check('enroll: an email that already belongs to a Brand Partner is refused', !$bad['ok'] && str_contains($bad['message'], 'already'));
    $bad = backoffice_enroll($db, $rootPerson, ['state' => 'Atlantis'] + $base + ['name' => 'Bad State', 'email' => 'bot-state'.BOT_DOMAIN, 'placement' => 'auto']);
    bot_check('enroll: a Nigerian state must come from the list', !$bad['ok'] && str_contains($bad['message'], 'state'));

    $result = backoffice_enroll($db, $rootPerson, $base + ['name' => 'Chidi Newpartner', 'email' => 'bot-new1'.BOT_DOMAIN, 'placement' => 'auto_r']);
    $newId = (string)($result['member_id'] ?? '');
    bot_check('enroll: the partner is created with the sponsor and automatic right placement', $result['ok'] && $newId !== ''
        && bot_v($db, 'SELECT sponsor_id FROM m_sponsor_relationships WHERE member_id='.bot_q($db, $newId)) === 'BOT-ROOT'
        && bot_v($db, "SELECT CONCAT(parent_id,':',leg) FROM m_binary_positions WHERE member_id=".bot_q($db, $newId)) === 'BOT-R1:R', json_encode($result));
    bot_check('enroll: the new partner is inside the sponsor\'s organisation with closure rows', backoffice_in_org($db, 'BOT-ROOT', $newId, 'binary') && backoffice_in_org($db, 'BOT-ROOT', $newId, 'sponsor'));
    $e1 = backoffice_enrollment($db, (string)$result['enrollment_ref']);
    $r1 = bot_order($db, (string)$e1['order_ref']);
    $items = backoffice_order_items($db, (int)$r1['id']);
    bot_check('enroll: a reserved first-pack order at the member price in naira (50 x 1500, VAT 7.5%)', (string)$e1['status'] === 'awaiting_payment' && $r1['status'] === 'reserved' && $r1['payment_status'] === 'unpaid'
        && $r1['currency'] === 'NGN' && $r1['price_channel'] === 'member_placed' && abs((float)$r1['subtotal'] - 75000) < 0.01 && abs((float)$r1['tax'] - 5625) < 0.01 && abs((float)$r1['total'] - 80625) < 0.01
        && $r1['user_id'] === $newId && (int)$items[0]['is_pack'] === 1 && abs((float)$r1['commissionable_bv'] - 50) < 0.001, json_encode([$e1['status'] ?? null, $r1['total'] ?? null, $r1['price_channel'] ?? null]));
    bot_check('enroll: bank transfer is the reservation (reference, stock held)', bank_transfer_order($db, (string)$r1['ref']) !== null && (int)bot_v($db, 'SELECT qty FROM eshop_products WHERE product_id=900401') === 19);
    bot_check('enroll: the payment link email is queued (order_payment_link_email)', bot_mail_count($db, 'bot-new1'.BOT_DOMAIN, 'account_payment_link') === 1
        && str_contains((string)bot_v($db, "SELECT html FROM m_email_queue WHERE to_email='bot-new1".BOT_DOMAIN."' AND flow='account_payment_link'"), (string)$r1['ref']));
    bot_check('enroll: the activation email goes through the claim flow with the pay link', bot_mail_count($db, 'bot-new1'.BOT_DOMAIN, 'business_claim') === 1
        && str_contains((string)bot_v($db, "SELECT html FROM m_email_queue WHERE to_email='bot-new1".BOT_DOMAIN."' AND flow='business_claim'"), '/m/business-pay.php?e=')
        && (int)bot_v($db, 'SELECT COUNT(*) FROM m_account_claim_tokens WHERE person_ref='.bot_q($db, legacy_person_ref('distributor', $newId)).' AND used_at IS NULL AND expires_at>DATE_ADD(NOW(),INTERVAL 47 HOUR)') === 1);
    bot_check('enroll: the delivery address is stored on the profile and the order', bot_v($db, 'SELECT city FROM m_member_profiles WHERE member_id='.bot_q($db, $newId)) === 'Ikeja' && str_contains((string)$r1['address'], '12 Allen Avenue'));
    $link = (string)$result['pay_url'];
    parse_str((string)parse_url($link, PHP_URL_QUERY), $linkParts);
    bot_check('pay link: signed link is valid, a changed one is not', backoffice_pay_link_valid((string)$linkParts['e'], (string)$linkParts['x'], (string)$linkParts['s'])
        && !backoffice_pay_link_valid((string)$linkParts['e'], (string)((int)$linkParts['x'] + 1), (string)$linkParts['s']) && !backoffice_pay_link_valid('ENR-0000000000000000', (string)$linkParts['x'], (string)$linkParts['s']));
    $o = bot_page('m/business-pay.php', [], ['e' => $linkParts['e'], 'x' => $linkParts['x'], 's' => $linkParts['s']]);
    bot_check('page: the new partner opens the pay page from the signed link without signing in', bot_clean($o) && str_contains($o, 'Pay for your pack') && str_contains($o, esc(money_in(80625, 'NGN')))
        && str_contains($o, 'Pay by bank transfer') && str_contains($o, 'by card, bank or USSD'), bot_snippet($o));
    $o = bot_page('m/business-pay.php', [], ['e' => $linkParts['e']]);
    bot_check('page: the pay page without a signature or session is not shown', !str_contains($o, 'Pay for your pack'), bot_snippet($o));
    $o = bot_page('m/business-pay.php', $asRoot, ['e' => $linkParts['e']]);
    bot_check('page: the sponsor sees the pack order and history, without the card button', bot_clean($o) && str_contains($o, 'Pack order for Chidi Newpartner') && str_contains($o, 'Pack order reserved') && !str_contains($o, 'by card, bank or USSD</button>'), bot_snippet($o));
    $o = bot_page('m/business-pay.php', $asL1, ['e' => $linkParts['e']]);
    bot_check('page: another partner cannot open the pack order', !str_contains($o, 'Chidi Newpartner') && str_contains($o, 'not available'), bot_snippet($o));

    /* Paystack pays the reserved order through the PAYMENTS pipeline. */
    $start = backoffice_pack_paystack_start($db, $e1, 'pay-link:'.$newId);
    $e1 = backoffice_enrollment($db, (string)$e1['enrollment_ref']);
    bot_check('paystack: a card payment starts for the same lines at the same price as a new checkout', $start['ok'] && str_starts_with((string)$start['authorization_url'], 'https://checkout.paystack.com/')
        && (string)$start['order_ref'] !== (string)$r1['ref'] && (string)$e1['paystack_reference'] === (string)$start['reference']
        && abs((float)bot_v($db, 'SELECT expected_amount FROM m_payment_intents WHERE intent_ref='.bot_q($db, (string)$start['reference'])) - 80625) < 0.01, json_encode($start));
    $again = backoffice_pack_paystack_start($db, $e1, 'pay-link:'.$newId);
    bot_check('paystack: an open card attempt is not started twice', !$again['ok'] && str_contains($again['message'], 'still open'));
    $tx = bot_paystack_tx((string)$start['reference'], 8062500, 'bot-new1'.BOT_DOMAIN);
    $settled = payment_finalize_paystack((string)$start['reference'], $tx, 'bot-evt-1', 'charge.success', hash('sha256', 'bot-evt-1'));
    $reconciled = backoffice_pack_reconcile_open($db, 200);
    $e1 = backoffice_enrollment($db, (string)$e1['enrollment_ref']);
    bot_check('paystack: the scheduled reconcile picks up the card payment', $reconciled['paid'] >= 1, json_encode($reconciled));
    $r2 = bot_order($db, (string)$start['order_ref']);
    bot_check('paystack: settled through the paid-order pipeline (paid, member price, pack, NGN)', !empty($settled['ok']) && $r2 && $r2['payment_status'] === 'captured' && $r2['payment_provider'] === 'paystack'
        && abs((float)$r2['total'] - 80625) < 0.01 && $r2['price_channel'] === 'member_placed' && $r2['user_id'] === $newId, json_encode($settled));
    bot_check('paystack: compensation captured once for the paid pack order', (int)bot_v($db, "SELECT COUNT(*) FROM m_compensation_events WHERE order_ref=".bot_q($db, (string)$r2['ref'])." AND event_type='product_sale'") === 1);
    bot_check('paystack: the enrollment is paid and the reservation it replaced is cancelled', (string)$e1['status'] === 'paid' && (string)$e1['paid_order_ref'] === (string)$r2['ref']
        && bot_order($db, (string)$r1['ref'])['status'] === 'cancelled' && in_array('reservation_replaced', array_column(backoffice_enrollment_events($db, (string)$e1['enrollment_ref']), 'event_type'), true));
    bot_check('paystack: a saved card is keyed to the partner\'s member ID', (string)bot_v($db, "SELECT user_id FROM m_payment_authorizations WHERE email='bot-new1".BOT_DOMAIN."' LIMIT 1") === $newId);
    $again = backoffice_pack_paystack_start($db, $e1, 'pay-link:'.$newId);
    bot_check('paystack: a paid pack cannot be paid again', !$again['ok'] && str_contains($again['message'], 'already paid'));
    bot_check('proof: the cancelled reservation no longer accepts a bank transfer proof', payment_proof_record($db, (string)$r1['ref'], 'guest:x', 'bank_transfer', 'TRF123456', '80625', 'Chidi', ['file' => 'x.png', 'sha256' => str_repeat('a', 64)])[0] === false);

    /* A plain reserved order (no bank account for the currency), manual placement, lapse and reserve again. */
    $result2 = backoffice_enroll($db, $rootPerson, ['country_code' => 'US', 'state' => 'TX', 'zip' => '75001', 'city' => 'Irving', 'address' => '1 Main St'] + $base + ['name' => 'Dana Second', 'email' => 'bot-new2'.BOT_DOMAIN, 'placement' => 'manual', 'slot' => 'BOT-L1:R']);
    $newId2 = (string)($result2['member_id'] ?? '');
    $e2 = backoffice_enrollment($db, (string)($result2['enrollment_ref'] ?? ''));
    $o2 = $e2 ? bot_order($db, (string)$e2['order_ref']) : [];
    bot_check('enroll: a chosen open position in the sponsor\'s team is used', $result2['ok'] && bot_v($db, "SELECT CONCAT(parent_id,':',leg) FROM m_binary_positions WHERE member_id=".bot_q($db, $newId2)) === 'BOT-L1:R', json_encode($result2));
    bot_check('enroll: without bank transfer for the currency, a reserved order in US dollars at the member price', $o2 && $o2['status'] === 'reserved' && $o2['currency'] === 'USD' && abs((float)$o2['subtotal'] - 50) < 0.01
        && bank_transfer_order($db, (string)$o2['ref']) === null && bot_mail_count($db, 'bot-new2'.BOT_DOMAIN, 'account_payment_link') === 1);
    $view2 = backoffice_pack_view($db, $e2);
    bot_check('pay view: Paystack is not offered for a currency it is not enabled for', $view2['open'] && !$view2['paystack'] && empty($view2['bank']['available']));
    order_fulfillment_update($db, (int)$o2['id'], 'cancelled', '', '', 'test-bo');
    $job = require __DIR__.'/../m/cron.d/45-backoffice.php';
    $jobLog = [];
    $job($jobLog);
    $e2 = backoffice_enrollment($db, (string)$e2['enrollment_ref']);
    bot_check('lapse: the scheduled job marks a cancelled reservation as released', (string)$e2['status'] === 'no_order' && in_array('reservation_lapsed', array_column(backoffice_enrollment_events($db, (string)$e2['enrollment_ref']), 'event_type'), true)
        && str_contains(implode(' ', $jobLog), 'Business Center pack orders:'), implode(' | ', $jobLog));
    $o = bot_page('m/business-enroll.php', $asRoot, [], ['act' => 'reserve', 'enrollment_ref' => (string)$e2['enrollment_ref']]);
    $e2 = backoffice_enrollment($db, (string)$e2['enrollment_ref']);
    bot_check('page POST: the sponsor reserves the pack again and a new payment link is sent', bot_clean($o) && (string)$e2['status'] === 'awaiting_payment' && (string)$e2['order_ref'] !== (string)$o2['ref']
        && bot_mail_count($db, 'bot-new2'.BOT_DOMAIN, 'account_payment_link') === 2, bot_snippet($o));
    $o = bot_page('m/business-enroll.php', $asL1, [], ['act' => 'reserve', 'enrollment_ref' => (string)$e2['enrollment_ref']]);
    bot_check('page POST: another partner cannot act on the enrollment', str_contains($o, 'That enrollment is not yours'), bot_snippet($o));

    /* Enrollment through the real page. */
    $o = bot_page('m/business-enroll.php', $asRoot, [], $base + ['act' => 'enroll', 'name' => 'Page Partner', 'email' => 'bot-page'.BOT_DOMAIN, 'placement' => 'auto_l', 'consent' => '1']);
    $pageId = (string)bot_v($db, "SELECT legacy_distributor_id FROM m_people WHERE canonical_email='bot-page".BOT_DOMAIN."'");
    bot_check('page POST: enrollment through the page creates the partner and the reserved pack order', bot_clean($o) && $pageId !== '' && str_contains($o, 'is enrolled and placed')
        && (string)bot_v($db, 'SELECT status FROM m_backoffice_enrollments WHERE member_id='.bot_q($db, $pageId)) === 'awaiting_payment', bot_snippet($o));
    $o = bot_page('m/business-enroll.php', $asRoot, [], $base + ['act' => 'enroll', 'name' => 'Csrf Partner', 'email' => 'bot-csrf'.BOT_DOMAIN, 'placement' => 'auto', 'consent' => '1'], false);
    bot_check('page POST: a bad CSRF token enrolls nobody', (int)bot_v($db, "SELECT COUNT(*) FROM m_people WHERE canonical_email='bot-csrf".BOT_DOMAIN."'") === 0 && str_contains($o, 'session expired'));
    $o = bot_page('m/business-enroll.php', $asRoot, ['slot' => 'BOT-L1:L']);
    bot_check('page: enrollment form renders packs in naira with open positions', bot_clean($o) && str_contains($o, 'BO Starter Pack') && str_contains($o, esc(money_in(75000, 'NGN'))) && str_contains($o, 'Your enrollments') && str_contains($o, 'Chidi Newpartner'), bot_snippet($o));

    /* ------------------------------------------------------------ profile and password */
    [$okProfile, $profileMessage] = backoffice_profile_save($db, $rootPerson, ['display_name' => 'Ada Root', 'phone' => '0803 111 2222', 'address_line1' => '5 Marina', 'city' => 'Lagos Island', 'state' => 'Lagos', 'postal_code' => '', 'country_code' => 'NG']);
    $saved = backoffice_profile($db, 'BOT-ROOT');
    bot_check('profile: phone, address and country are saved and audited', $okProfile && $saved['city'] === 'Lagos Island' && $saved['phone'] === '0803 111 2222'
        && (int)bot_v($db, "SELECT COUNT(*) FROM m_member_audit WHERE subject_id='BOT-ROOT' AND action='profile_updated' AND operator_id='partner:BOT-ROOT'") >= 1, $profileMessage);
    bot_check('profile: the name is locked once identity documents are approved', backoffice_profile_save($db, $rootPerson, ['display_name' => 'Somebody Else', 'country_code' => 'NG'])[0] === false);
    bot_check('profile: a partner without approved documents can correct their name', backoffice_profile_save($db, $l1Person, ['display_name' => 'First Left Corrected', 'country_code' => 'NG'])[0] === true
        && bot_v($db, "SELECT display_name FROM m_people WHERE legacy_distributor_id='BOT-L1'") === 'First Left Corrected');
    bot_check('profile: an unknown state or country is refused', backoffice_profile_save($db, $rootPerson, ['display_name' => 'Ada Root', 'state' => 'Atlantis', 'country_code' => 'NG'])[0] === false
        && backoffice_profile_save($db, $rootPerson, ['display_name' => 'Ada Root', 'country_code' => 'ZZ'])[0] === false);
    [$wrong] = business_change_password($rootRef, 'not my password', 'a brand new secure password', 'a brand new secure password');
    bot_check('password: a wrong current password is refused and counted', !$wrong && (int)bot_v($db, 'SELECT failed_attempts FROM m_account_credentials WHERE person_ref='.bot_q($db, $rootRef)) === 1);
    bot_check('password: short or mismatched new passwords are refused', !business_change_password($rootRef, BOT_PASSWORD, 'short', 'short')[0] && !business_change_password($rootRef, BOT_PASSWORD, 'a brand new secure password', 'another one entirely')[0]);
    $before = time();
    [$changed, $changeMessage] = business_change_password($rootRef, BOT_PASSWORD, 'a brand new secure password', 'a brand new secure password');
    bot_check('password: changed with the current password, hashed, emailed', $changed && password_verify('a brand new secure password', (string)bot_v($db, 'SELECT password_hash FROM m_account_credentials WHERE person_ref='.bot_q($db, $rootRef)))
        && bot_mail_count($db, 'bot-root'.BOT_DOMAIN, 'account_password_changed') === 1 && (int)bot_v($db, 'SELECT failed_attempts FROM m_account_credentials WHERE person_ref='.bot_q($db, $rootRef)) === 0, $changeMessage);
    $o = bot_page('m/distributor.php', $session($rootRef, 'BOT-ROOT', $before - 3600));
    bot_check('password: an older session elsewhere is signed out', !str_contains($o, 'Welcome,'), bot_snippet($o));
    $asRoot = $session($rootRef, 'BOT-ROOT', time());
    $o = bot_page('m/distributor.php', $asRoot);
    bot_check('password: a session that started after the change stays signed in', str_contains($o, 'Welcome, Ada Root'), bot_snippet($o));
    $o = bot_page('m/business-account.php', $asRoot, [], ['act' => 'profile', 'display_name' => 'Ada Root', 'phone' => '0803 999 0000', 'address_line1' => '5 Marina', 'city' => 'Lagos Island', 'state' => 'Lagos', 'postal_code' => '', 'country_code' => 'NG']);
    bot_check('page POST: profile saves through the page', bot_clean($o) && backoffice_profile($db, 'BOT-ROOT')['phone'] === '0803 999 0000', bot_snippet($o));
    $o = bot_page('m/business-account.php', $asRoot, [], ['act' => 'password', 'current' => 'wrong wrong wrong', 'new' => 'yet another secure password', 'confirm' => 'yet another secure password']);
    bot_check('page POST: the password form reports a wrong current password', bot_clean($o) && str_contains($o, 'current password is not correct'), bot_snippet($o));

    /* ------------------------------------------------------------ ID card and certificate */
    $card = backoffice_id_card($db, $rootPerson);
    bot_check('ID card: issued to a partner with approved documents, with their own details', $card['allowed'] && $card['card']['member_id'] === 'BOT-ROOT' && $card['card']['title'] === backoffice_rank_name(2) && $card['card']['country'] === 'Nigeria');
    bot_check('ID card: refused until documents are approved', backoffice_id_card($db, $l1Person)['allowed'] === false);
    $o = bot_page('m/business-card.php', $asRoot, ['id' => 'BOT-L1']);
    bot_check('page: the ID card is always the signed-in partner\'s own (an id parameter is ignored)', bot_clean($o) && str_contains($o, 'BOT-ROOT') && !str_contains($o, 'First Left') && str_contains($o, 'window.print()'), bot_snippet($o));
    $o = bot_page('m/business-card.php', $asL1);
    bot_check('page: the ID card explains it needs approved documents', bot_clean($o) && str_contains($o, 'verification documents are approved') && !str_contains($o, 'ID card front'), bot_snippet($o));
    $cert = backoffice_certificate($db, $rootPerson);
    bot_check('certificate: for the title reached, with the date', $cert['allowed'] && (int)$cert['certificate']['rank'] === 2 && $cert['certificate']['achieved'] !== '' && count($cert['titles']) === 2);
    bot_check('certificate: an earlier title can be printed, a higher one cannot', backoffice_certificate($db, $rootPerson, 1)['allowed'] && !backoffice_certificate($db, $rootPerson, 3)['allowed']);
    bot_check('certificate: no certificate before the first title', !backoffice_certificate($db, bot_rows($db, "SELECT * FROM m_people WHERE legacy_distributor_id='BOT-R1'")[0])['allowed']);
    $o = bot_page('m/business-certificate.php', $asRoot, ['rank' => '1']);
    bot_check('page: certificate renders the chosen title', bot_clean($o) && str_contains($o, esc(backoffice_rank_name(1))) && str_contains($o, 'Ada Root'), bot_snippet($o));

    /* ------------------------------------------------------------ rank achievers */
    $achievers = backoffice_rank_achievers($db, 'BOT-ROOT');
    $achieverIds = array_unique(array_column($achievers, 'participant_id'));
    bot_check('ranks: achievers come only from the partner\'s organisation', in_array('BOT-L1', $achieverIds, true) && in_array('BOT-ROOT', $achieverIds, true) && !in_array('BOT-OTHER', $achieverIds, true));
    $legCounts = backoffice_rank_leg_counts($db, 'BOT-ROOT');
    bot_check('ranks: title counts by leg', isset($legCounts[0]) && array_sum(array_map(static fn($c) => $c['L'] + $c['R'], $legCounts)) === (int)bot_v($db, "SELECT COUNT(DISTINCT member_id) FROM m_binary_closure WHERE ancestor_id='BOT-ROOT'"));

    /* ------------------------------------------------------------ plan from the live rules */
    $rules = comp_rules_default();
    $rules['customer_rate'] = 0.25;
    $rules['ranks'][8]['name'] = 'Upward Crown Ambassador BOT';
    $canonical = comp_rules_canonical($rules);
    $sha = hash('sha256', $canonical);
    $stmt = $db->prepare("INSERT INTO m_compensation_plan_versions (plan_version,effective_from,status,rules_json,rules_sha256,created_by,approved_by,approved_at) VALUES ('bot-plan-test',DATE_SUB(NOW(),INTERVAL 1 MINUTE),'active',?,?,'test-bo','test-bo2',NOW())");
    $stmt->bind_param('ss', $canonical, $sha);
    $stmt->execute();
    $o = bot_page('m/business-plan.php', $asRoot);
    bot_check('page: the plan renders from the live plan rules', bot_clean($o) && str_contains($o, 'Upward Crown Ambassador BOT') && str_contains($o, '25%') && str_contains($o, '/m/income-disclosure.php'), bot_snippet($o));
    bot_check('page: the plan makes no earnings claims', !preg_match('/earn up to|income potential|passive income|get rich|financial freedom|six.figure/i', strip_tags($o)));
    bot_x($db, "DELETE FROM m_compensation_plan_versions WHERE plan_version='bot-plan-test'");

    /* ------------------------------------------------------------ every page renders */
    $newPerson = legacy_person_ref('distributor', $newId);
    $hash = password_hash(BOT_PASSWORD, PASSWORD_DEFAULT);
    $stmt = $db->prepare("INSERT INTO m_account_credentials (person_ref,password_hash,status,email_verified_at,password_changed_at) VALUES (?,?,'active',NOW(),DATE_SUB(NOW(),INTERVAL 1 DAY))");
    $stmt->bind_param('ss', $newPerson, $hash);
    $stmt->execute();
    $asNew = $session($newPerson, $newId);
    $pages = [
        ['m/business-calendar.php', $asRoot, [], 'Calendar'],
        ['m/business-ranks.php', $asRoot, [], 'Recent promotions'],
        ['m/business-account.php', $asRoot, [], 'Change password'],
        ['m/business-customers.php', $asRoot, [], 'bot-cust1'],
        ['m/business-statements.php', $asRoot, [], 'Weekly statements'],
        ['m/business-team.php', $asRoot, [], 'Personally enrolled'],
        ['m/business-tree.php', $asRoot, [], 'Placement tree'],
        ['m/business-enroll.php', $asRoot, [], 'New Brand Partner'],
        ['m/business-orders.php', $asNew, [], 'My orders'],
        ['m/business-pay.php', $asNew, ['e' => (string)$e1['enrollment_ref']], 'This pack is paid'],
        ['m/distributor.php', $asNew, [], 'Welcome, Chidi Newpartner'],
        ['m/business-plan.php', $asRoot, [], 'Team Binary'],
        ['m/business-certificate.php', $asL1, [], 'Certificates are issued'],
        ['m/business-login.php', [], [], 'Brand Partner access'],
        ['m/business-claim.php', [], [], 'Existing Brand Partners'],
    ];
    foreach ($pages as [$page, $sess, $get, $needle]) {
        $o = bot_page($page, $sess, $get);
        bot_check('page renders without PHP errors: '.$page, bot_clean($o) && str_contains($o, $needle), bot_snippet($o));
    }
    $o = bot_page('m/business-calendar.php', $asRoot);
    bot_check('page: calendar shows the cycle and the Smartship prompt', str_contains($o, 'Cycle starts') && str_contains($o, 'Set up Smartship'), bot_snippet($o));

    /* ------------------------------------------------------------ a pack's stock is its bottles' stock (go-live audit 2026-11-12, #76) */
    /* The shop sells a pack while the bottles inside it are in stock (pack_available()), whatever the pack's own stock
       number says; that number is 0 for a pack made of bottles. Enrollment must accept the same pack. */
    if (bot_table($db, 'm_pack_items') && function_exists('pack_available')) {
        bot_x($db, "INSERT INTO eshop_products (product_id,product_name,price,dp,points,bv,qty,image,description,category,status,sku,is_pack,pack_pv,product_type) VALUES
            (900403,'BO Bottles Pack',60,50,50,50,0,'','Backoffice test pack made of bottles','capsules','1','BOT-900403',1,50,1)");
        bot_x($db, 'INSERT INTO m_pack_items (pack_product_id,product_id,qty) VALUES (900403,900402,2)');
        catalog_publications(true);
        pack_items(900403, true);
        $bottlesBefore = (int)bot_v($db, 'SELECT qty FROM eshop_products WHERE product_id=900402');
        $packRow = catalog_everything(static fn() => product(900403));   /* enrollment's view: where the program runs a visitor who is not a partner sees no pack (plan_shop.php) */
        bot_check('pack stock: the shop counts a pack of bottles as in stock though its own stock number is 0', $packRow !== null && (int)$packRow['qty'] === 0 && pack_available($packRow) && $bottlesBefore >= 2, json_encode([$packRow['qty'] ?? null, $bottlesBefore]));
        /* its own phone number: a phone holds at most two unpaid bank-transfer reservations, and the enrollments above used theirs */
        $packBase = ['product_id' => '900403', 'phone' => '0803 555 0176'] + $base;
        $packEnroll = backoffice_enroll($db, $rootPerson, $packBase + ['name' => 'Bola Bottlespack', 'email' => 'bot-new9'.BOT_DOMAIN, 'placement' => 'auto']);
        bot_check('enroll: a pack whose bottles are in stock is accepted, not refused as out of stock', $packEnroll['ok'] && !str_contains((string)$packEnroll['message'], 'out of stock') && !empty($packEnroll['reserved']), (string)($packEnroll['message'] ?? ''));
        bot_check('enroll: the reservation holds the two bottles, not the pack row', (int)bot_v($db, 'SELECT qty FROM eshop_products WHERE product_id=900402') === $bottlesBefore - 2 && (int)bot_v($db, 'SELECT qty FROM eshop_products WHERE product_id=900403') === 0);
        /* with one bottle left the pack cannot be made: the shop stops selling it, and enrollment refuses it the same way */
        bot_x($db, 'UPDATE eshop_products SET qty=1 WHERE product_id=900402');
        pack_items(900403, true);
        $peopleBefore = (int)bot_v($db, 'SELECT COUNT(*) FROM m_people');
        $short = backoffice_enroll($db, $rootPerson, $packBase + ['name' => 'Short Stock', 'email' => 'bot-new10'.BOT_DOMAIN, 'placement' => 'auto']);
        bot_check('enroll: the same pack is refused once its bottles run short, and nobody is created', catalog_everything(static fn() => product(900403)) === null && !$short['ok'] && (int)bot_v($db, 'SELECT COUNT(*) FROM m_people') === $peopleBefore
            && (int)bot_v($db, "SELECT COUNT(*) FROM m_people WHERE canonical_email='bot-new10".BOT_DOMAIN."'") === 0, (string)($short['message'] ?? ''));
    }

    /* ------------------------------------------------------------ static checks on the pages */
    $root = dirname(__DIR__);
    $owned = array_merge(['distributor.php'], array_map('basename', glob($root.'/m/business-*.php') ?: []));
    $support = ['business-support.php', 'business-support-ticket.php', 'business-support-file.php', 'business-kyc.php', 'business-profile.php', 'business-announcements.php', 'business-payout.php'];
    $mine = array_values(array_diff($owned, $support));
    $allLogin = true; $allCsrf = true; $noBadWords = true; $allEscaped = true; $allNav = true; $badPages = [];
    foreach ($mine as $page) {
        $src = (string)file_get_contents($root.'/m/'.$page);
        if (!in_array($page, ['business-login.php', 'business-claim.php', 'business-forgot-id.php', 'business-pay.php'], true) && !str_contains($src, 'business_require_login()')) { $allLogin = false; $badPages[] = $page.':login'; }
        if (str_contains($src, 'method="post"') && !str_contains($src, 'csrf_ok(')) { $allCsrf = false; $badPages[] = $page.':csrf'; }
        if (preg_match('/downline|recruit|passive income|get rich|distributor\b(?!\.php)/i', (string)preg_replace('#/m/distributor\.php#', '', $src))) { $noBadWords = false; $badPages[] = $page.':words'; }
        if (preg_match('/<\?=\s*\$[a-zA-Z_]+\[[^\]]+\]\s*\?>/', $src)) { $allEscaped = false; $badPages[] = $page.':escape'; }
        if (!in_array($page, ['business-login.php', 'business-claim.php', 'business-forgot-id.php', 'business-agreement.php'], true) && !str_contains($src, 'backoffice_nav(')) { $allNav = false; $badPages[] = $page.':nav'; }   /* the agreement page comes before the Business Center, so it has no Business Center navigation */
    }
    bot_check('static: every Business Center page requires sign-in (the pay page checks its own signed link)', $allLogin, implode(', ', $badPages));
    bot_check('static: every page with a POST form verifies CSRF', $allCsrf, implode(', ', $badPages));
    bot_check('static: Brand Partner wording (no "distributor", "downline", "recruit")', $noBadWords, implode(', ', $badPages));
    bot_check('static: page output is escaped (no raw array values echoed)', $allEscaped, implode(', ', $badPages));
    bot_check('static: one Business Center navigation on every page', $allNav, implode(', ', $badPages));
    $enrollSrc = (string)file_get_contents($root.'/m/business-enroll.php');
    bot_check('static: enrollment is rate limited per address and per sponsor', str_contains($enrollSrc, "rate_limit(rate_key('business-enroll')") && str_contains($enrollSrc, "'business-enroll-sponsor:'"));
    bot_check('static: the library is loaded from lib.php MODULE REQUIRES', function_exists('backoffice_home') && str_contains((string)file_get_contents($root.'/m/inc/lib.php'), "require_once __DIR__.'/backoffice.php';"));
} catch (Throwable $e) {
    bot_check('test run completed without an exception', false, get_class($e).': '.$e->getMessage().' @ '.basename($e->getFile()).':'.$e->getLine());
}

try {
    foreach (['payments.bank_transfer_enabled', 'payments.paystack_enabled'] as $key) setting_save($db, $key, false, 'test-bo-admin', 'backoffice integration: reset');
    setting_save($db, 'payments.paystack_currencies', ['NGN'], 'test-bo-admin', 'backoffice integration: reset');
    if ($ngOriginal) {
        $stmt = $db->prepare("UPDATE m_countries SET sales_rate=?,commission_rate=?,shipping_flat_local=?,free_shipping_threshold_local=?,vat_rate=?,enabled=? WHERE country_code='NG'");
        $stmt->bind_param('dddddi', $ngOriginal['sales_rate'], $ngOriginal['commission_rate'], $ngOriginal['shipping_flat_local'], $ngOriginal['free_shipping_threshold_local'], $ngOriginal['vat_rate'], $ngOriginal['enabled']);
        $stmt->execute();
    }
    paystack_http_set(null);
    bot_cleanup($db);
    bot_check('fixtures cleaned up', (int)bot_v($db, "SELECT COUNT(*) FROM m_people WHERE canonical_email LIKE '%".BOT_DOMAIN."'") === 0 && (int)bot_v($db, "SELECT COUNT(*) FROM m_orders WHERE email LIKE '%".BOT_DOMAIN."'") === 0);
} catch (Throwable $e) {
    bot_check('cleanup completed', false, $e->getMessage());
}
@unlink(sys_get_temp_dir().DIRECTORY_SEPARATOR.'backoffice-page-harness-'.getmypid().'.php');
$db->query("UPDATE m_countries SET brand_partner_program={$programBefore} WHERE country_code='US'");
echo $failures === 0 ? "\nBACKOFFICE INTEGRATION PASS ({$passes} checks)\n" : "\n{$failures} BACKOFFICE INTEGRATION FAILURE(S) ({$passes} passed)\n";
exit($failures === 0 ? 0 : 1);
