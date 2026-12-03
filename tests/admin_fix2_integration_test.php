<?php
declare(strict_types=1);

/*
 * Admin package of the go-live fixes (go-live audit 2026-11-12): the admin tells the owner the truth and the
 * runbooks agree with the code. One section per finding, numbered as in the audit. Real MySQL.
 *
 * Pages are run the way the support test runs them: a small harness sets the request and the admin session, then
 * requires the page. Nothing here reaches the email service: sends go through the $GLOBALS['upward_resend_transport']
 * hook. The test makes every fixture it needs and puts back whatever it changed (switches, zones, weeks, the outbox).
 */
putenv('APP_ENV=test');
putenv('APP_URL=http://upward.test');
putenv('APP_SECRET=admin-fix2-integration-secret-32-bytes!!');
foreach (['STOREFRONT_ENABLED', 'CHECKOUT_ENABLED', 'CHALLENGES_ENABLED', 'CHALLENGE_ENROLLMENT_ENABLED', 'CHALLENGE_PRIVACY_REF', 'OWNER_ALERT_EMAIL', 'TAX_STATE', 'TAX_RATE',
    'RESEND_API_KEY', 'RESEND_FROM', 'EMAIL_SENDING_ENABLED', 'ADMIN_OPERATORS_JSON', 'ADMIN_PASSWORD_HASH', 'US_SALES_TAX', 'CLAIMS_APPROVAL_REF'] as $__name) putenv($__name);
require_once __DIR__.'/../m/inc/lib.php';
require_once __DIR__.'/../m/inc/orders.php';
require_once __DIR__.'/../m/inc/offers.php';
require_once __DIR__.'/../m/inc/mailer.php';
require_once __DIR__.'/../m/inc/challenges.php';
require_once __DIR__.'/../m/inc/operations_control.php';
require_once __DIR__.'/../m/inc/compensation_close.php';
require_once __DIR__.'/../m/inc/launch.php';
require_once __DIR__.'/../m/admin/inc.php';

$db = db();
if (!$db) { fwrite(STDERR, "FAIL - integration database unavailable\n"); exit(1); }
$failures = 0; $passes = 0;
function ax(string $name, bool $ok, string $detail = ''): void {
    global $failures, $passes;
    echo ($ok ? 'PASS' : 'FAIL')." - {$name}".(!$ok && $detail !== '' ? " [{$detail}]" : '')."\n";
    if ($ok) $passes++; else $failures++;
}
function ax_sql(mysqli $db, string $sql): void { if (!$db->query($sql)) throw new RuntimeException('fixture failed: '.$db->error.' :: '.$sql); }
function ax_scalar(mysqli $db, string $sql) { $r = $db->query($sql); if (!$r) throw new RuntimeException('query failed: '.$db->error.' :: '.$sql); $row = $r->fetch_row(); return $row[0] ?? null; }
/* the words on a page: styles and scripts dropped, every tag a space, so two table cells never run together */
function ax_text(string $html): string {
    $html = (string)preg_replace('~<(style|script)[^>]*>.*?</>~is', ' ', $html);
    return trim((string)preg_replace('/\s+/', ' ', html_entity_decode((string)preg_replace('/<[^>]*>/', ' ', $html), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
}
function ax_src(string $path): string { return (string)file_get_contents(dirname(__DIR__).'/'.$path); }

/* two named people who can approve money, one who cannot */
$hash = password_hash('admin-fix2-password', PASSWORD_BCRYPT, ['cost' => 4]);
$operatorsJson = (string)json_encode([
    ['id' => 'ax-owner', 'email' => 'ax-owner@example.test', 'password_hash' => $hash, 'role' => 'admin'],
    ['id' => 'ax-finance', 'email' => 'ax-finance@example.test', 'password_hash' => $hash, 'role' => 'finance'],
    ['id' => 'ax-support', 'email' => 'ax-support@example.test', 'password_hash' => $hash, 'role' => 'support'],
], JSON_UNESCAPED_SLASHES);
$session = static fn(string $id, string $role): array => ['m_admin' => 1, 'm_admin_last_seen' => time(), 'm_admin_authenticated_at' => time(), 'm_admin_operator_id' => $id, 'm_admin_role' => $role,
    'm_admin_email' => $id.'@example.test', 'm_admin_session_version' => 1, 'm_csrf' => 'axcsrf0123456789abcdef0123456789'];
$owner = $session('ax-owner', 'admin'); $support = $session('ax-support', 'support');
$csrf = 'axcsrf0123456789abcdef0123456789';

/* Run one admin page in its own process and return what it printed. */
function ax_page(string $page, array $session, array $get = [], array $post = [], array $env = []): string
{
    global $operatorsJson;
    $root = dirname(__DIR__);
    $spec = ['root' => $root, 'page' => $page, 'session' => $session, 'get' => $get, 'post' => $post,
        'env' => $env + ['APP_ENV' => 'test', 'APP_URL' => (string)getenv('APP_URL'), 'APP_SECRET' => (string)getenv('APP_SECRET'), 'ADMIN_OPERATORS_JSON' => $operatorsJson]];
    $specFile = tempnam(sys_get_temp_dir(), 'axspec');
    file_put_contents($specFile, json_encode($spec, JSON_UNESCAPED_SLASHES));
    $harness = sys_get_temp_dir().DIRECTORY_SEPARATOR.'admin-fix2-harness-'.getmypid().'.php';
    if (!is_file($harness)) {
        file_put_contents($harness, <<<'PHP'
<?php
$spec = json_decode((string)file_get_contents($argv[1]), true);
foreach ($spec['env'] as $key => $value) putenv($key.'='.$value);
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
require $spec['root'].'/m/inc/lib.php';
foreach ($spec['session'] as $key => $value) $_SESSION[$key] = $value;
chdir(dirname($spec['root'].'/'.$spec['page']));
require $spec['root'].'/'.$spec['page'];
PHP);
    }
    $out = []; exec(escapeshellarg(PHP_BINARY).' -d display_errors=1 '.escapeshellarg($harness).' '.escapeshellarg($specFile).' 2>&1', $out);
    @unlink($specFile);
    return implode("\n", $out);
}
register_shutdown_function(static function (): void { @unlink(sys_get_temp_dir().DIRECTORY_SEPARATOR.'admin-fix2-harness-'.getmypid().'.php'); });

/* products table as the checkout and pack tests make it (a fresh test database has none) */
ax_sql($db, "CREATE TABLE IF NOT EXISTS eshop_products (product_id BIGINT NOT NULL PRIMARY KEY, product_name VARCHAR(190) NOT NULL DEFAULT '', price DECIMAL(10,2) NOT NULL DEFAULT 0, dp DECIMAL(10,2) NOT NULL DEFAULT 0, points DECIMAL(12,4) NOT NULL DEFAULT 0, bv DECIMAL(12,4) NOT NULL DEFAULT 0, qty INT NOT NULL DEFAULT 0, image VARCHAR(255) NOT NULL DEFAULT '', description TEXT NULL, category VARCHAR(80) NOT NULL DEFAULT '', status VARCHAR(4) NOT NULL DEFAULT '1', sku VARCHAR(80) NOT NULL DEFAULT '', is_pack TINYINT NOT NULL DEFAULT 0, pack_pv DECIMAL(12,4) NOT NULL DEFAULT 0, product_type TINYINT NOT NULL DEFAULT 0)");
$cols = []; $r = $db->query('SHOW COLUMNS FROM eshop_products'); while ($r && ($c = $r->fetch_assoc())) $cols[$c['Field']] = true;
foreach (['dp' => 'DECIMAL(10,2) NOT NULL DEFAULT 0', 'is_pack' => 'TINYINT NOT NULL DEFAULT 0', 'pack_pv' => 'DECIMAL(12,4) NOT NULL DEFAULT 0', 'product_type' => 'TINYINT NOT NULL DEFAULT 0', 'sku' => "VARCHAR(80) NOT NULL DEFAULT ''"] as $col => $def) if (!isset($cols[$col])) ax_sql($db, "ALTER TABLE eshop_products ADD COLUMN `{$col}` {$def}");
$cleanProducts = static function () use ($db): void {
    $db->query('DELETE FROM m_pack_items WHERE pack_product_id BETWEEN 900900 AND 900999 OR product_id BETWEEN 900900 AND 900999');
    $db->query('DELETE FROM m_catalog_publications WHERE product_id BETWEEN 900900 AND 900999');
    $db->query('DELETE FROM m_stock_movements WHERE product_id BETWEEN 900900 AND 900999');
    $db->query('DELETE FROM eshop_products WHERE product_id BETWEEN 900900 AND 900999');
};
$cleanProducts();
/* settings this test changes are put back to what they were */
$keepSettings = [];
$keep = static function (string $key) use ($db, &$keepSettings): void {
    if (array_key_exists($key, $keepSettings)) return;
    $row = $db->query("SELECT value_json,updated_by FROM m_settings WHERE setting_key='".$db->real_escape_string($key)."'")->fetch_assoc();
    $keepSettings[$key] = $row ?: null;
};
$restoreSettings = static function () use ($db, &$keepSettings): void {
    foreach ($keepSettings as $key => $row) {
        $k = $db->real_escape_string($key);
        if ($row === null) $db->query("DELETE FROM m_settings WHERE setting_key='{$k}'");
        else $db->query("INSERT INTO m_settings (setting_key,value_json,updated_by) VALUES ('{$k}','".$db->real_escape_string((string)$row['value_json'])."','".$db->real_escape_string((string)$row['updated_by'])."') ON DUPLICATE KEY UPDATE value_json=VALUES(value_json),updated_by=VALUES(updated_by)");
    }
    settings_all(true);
};
foreach (['ops.owner_alert_email', 'ops.us_sales_tax', 'ops.claims_approval_ref', 'ops.challenges_enabled', 'ops.challenge_privacy_ref', 'ops.email_sending_enabled', 'ops.storefront_enabled', 'ops.checkout_enabled',
    'ops.challenge_approval_ref', 'ops.challenge_community_approval_ref', 'ops.promotions_enabled'] as $__key) $keep($__key);

register_shutdown_function(static function () use ($restoreSettings, $cleanProducts): void { $cleanProducts(); $restoreSettings(); });
/* operators other tests left in the database would count as approvers: they are set aside while this file runs */
@$db->query("UPDATE m_admin_operators SET status='ax-paused' WHERE status='active'");
register_shutdown_function(static function () use ($db): void { @$db->query("UPDATE m_admin_operators SET status='active' WHERE status='ax-paused'"); });

/* =====================================================================================================
 * 37 and 36. Launch checklist: a row is green only when the thing is truly ready
 * ===================================================================================================== */
putenv('ADMIN_OPERATORS_JSON='.json_encode([json_decode($operatorsJson, true)[0], json_decode($operatorsJson, true)[2]]));
$row = launch_row_approvers();
ax('36: one admin and one support person are not two approvers: the row is not ready and names the one', $row[1] === false && str_contains($row[2], 'ax-owner@example.test') && str_contains($row[2], 'Invite a second person'), json_encode($row));
putenv('ADMIN_OPERATORS_JSON='.$operatorsJson);
$row = launch_row_approvers();
ax('36: an admin and a finance person make the row ready, and it names both', $row[1] === true && str_contains($row[2], 'ax-owner@example.test') && str_contains($row[2], 'ax-finance@example.test') && !str_contains($row[2], 'ax-support'), json_encode($row));

putenv('APP_URL=http://upward.test'); $http = launch_row_site_address();
putenv('APP_URL=https://shop.example.test'); $https = launch_row_site_address();
putenv('APP_URL=http://upward.test');
ax('37: the site address row is ready only for an https address', $http[1] === false && $https[1] === true && str_contains($http[2], 'not an https address'));

ops_save($db, 'EMAIL_SENDING_ENABLED', '1', 'ax-owner', 'test');
$noKeys = launch_row_email();
putenv('RESEND_API_KEY=re_test_admin_fix2'); putenv('RESEND_FROM=Upward <orders@example.test>');
$withKeys = launch_row_email();
ops_save($db, 'EMAIL_SENDING_ENABLED', '0', 'ax-owner', 'test');
$switchOff = launch_row_email();
ops_save($db, 'EMAIL_SENDING_ENABLED', '1', 'ax-owner', 'test');
putenv('RESEND_API_KEY'); putenv('RESEND_FROM');
ax('37: "Email can send" needs the switch and both keys', $noKeys[1] === false && str_contains($noKeys[2], 'RESEND_API_KEY') && $withKeys[1] === true && $switchOff[1] === false && str_contains($switchOff[2], 'Email switch'), json_encode([$noKeys, $withKeys, $switchOff]));

ops_save($db, 'OWNER_ALERT_EMAIL', '', 'ax-owner', 'test');
$blank = launch_row_alert_address();
ops_save($db, 'OWNER_ALERT_EMAIL', 'owner.alerts+site@example.test', 'ax-owner', 'test');
$set = launch_row_alert_address();
ax('37: an alert address saved in Admin > Switches keeps its @ and can be sent to', ops_value('OWNER_ALERT_EMAIL') === 'owner.alerts+site@example.test' && owner_alert_address() === 'owner.alerts+site@example.test', ops_value('OWNER_ALERT_EMAIL'));
ax('37: the alert address row is ready only once the owner has set one', $blank[1] === false && str_contains($blank[2], 'Not set') && $set[1] === true && str_contains($set[2], 'owner.alerts+site@example.test'), json_encode([$blank, $set]));
$refused = false; try { ops_save($db, 'OWNER_ALERT_EMAIL', 'not an address', 'ax-owner', 'test'); } catch (InvalidArgumentException $e) { $refused = true; }
ax('37: something that is not an email address is refused, and the saved one stays', $refused && ops_value('OWNER_ALERT_EMAIL') === 'owner.alerts+site@example.test');

$good = sys_get_temp_dir().'/admin-fix2-uploads-'.getmypid(); @mkdir($good, 0775, true);
$ready = launch_row_uploads(['Product photos and banners' => $good]);
$missing = launch_row_uploads(['Product photos and banners' => $good, 'Lab reports' => $good.'/not-there']);
$unset = launch_row_uploads(['Product photos and banners' => '']);
@rmdir($good);
ax('37: the upload folders row is ready only when every folder exists and can be written to', $ready[1] === true && $missing[1] === false && str_contains($missing[2], 'Lab reports') && str_contains($missing[2], 'does not exist') && $unset[1] === false, json_encode([$ready, $missing, $unset]));
ax('37: the row checks the four folders the site saves files to', array_keys(launch_upload_folders()) === ['Product photos and banners', 'Bank-transfer payment proofs', 'Support attachments and ID documents', 'Lab reports']);

ops_save($db, 'CLAIMS_APPROVAL_REF', 'OWNER-APPROVED-2026-10-11', 'ax-owner', 'test');
$placeholder = launch_row_approval('CLAIMS_APPROVAL_REF', 'Health claims', 'The health claims are approved.');
ops_save($db, 'CLAIMS_APPROVAL_REF', 'Counsel memo 2026-11-20', 'ax-owner', 'test');
$real = launch_row_approval('CLAIMS_APPROVAL_REF', 'Health claims', 'The health claims are approved.');
ops_save($db, 'CLAIMS_APPROVAL_REF', '', 'ax-owner', 'test');
$empty = launch_row_approval('CLAIMS_APPROVAL_REF', 'Health claims', 'The health claims are approved.');
ax('37: an approval that still holds the starting placeholder is amber and says to replace it; a real one is ready; a blank one is not', $placeholder[1] === 'amber' && str_contains($placeholder[2], 'replace with the real reference')
    && $real[1] === true && str_contains($real[2], 'Counsel memo 2026-11-20') && $empty[1] === false, json_encode([$placeholder, $real, $empty]));
ops_save($db, 'CLAIMS_APPROVAL_REF', 'OWNER-APPROVED-2026-10-11', 'ax-owner', 'test');

ops_save($db, 'US_SALES_TAX', '', 'ax-owner', 'test');
$undecided = launch_row_sales_tax();
ops_save($db, 'US_SALES_TAX', 'none', 'ax-owner', 'adviser confirmed');
$none = launch_row_sales_tax();
ops_save($db, 'US_SALES_TAX', '', 'ax-owner', 'test');
putenv('TAX_STATE=TX'); putenv('TAX_RATE=8.25'); $charged = launch_row_sales_tax(); putenv('TAX_STATE'); putenv('TAX_RATE');
ax('37: US sales tax is ready only with a decision on record: charged, or "none" typed by the owner', $undecided[1] === false && $none[1] === true && str_contains($none[2], 'no US sales tax') && $charged[1] === true && str_contains($charged[2], '8.25% is charged on orders shipped to TX'), json_encode([$undecided, $none, $charged]));
ax('37: the "none" decision is in the change log with who recorded it', (int)ax_scalar($db, "SELECT COUNT(*) FROM m_settings_audit WHERE setting_key='ops.us_sales_tax' AND changed_by='ax-owner' AND new_value_json='\"none\"' AND reason='adviser confirmed'") >= 1);
ax('37: the checkout row says what checkout itself says', launch_row_checkout_open()[1] === checkout_enabled() && launch_row_shop_open()[1] === (ops_flag('STOREFRONT_ENABLED') && catalog_gate_ready()));

/* the page, with a product the catalogue carries under another SKU (107) */
$hidden = [];
$r = $db->query("SELECT product_id,sku FROM eshop_products WHERE sku='UPW-PRESSBALANCE-60' OR LOWER(product_name)='pressbalance'");
while ($r && ($p = $r->fetch_assoc())) $hidden[(int)$p['product_id']] = (string)$p['sku'];
foreach ($hidden as $pid => $sku) ax_sql($db, "UPDATE eshop_products SET sku=CONCAT('AXHOLD-',sku),product_name=CONCAT('AXHOLD ',product_name) WHERE product_id=".$pid);
ax_sql($db, "INSERT INTO eshop_products (product_id,product_name,price,dp,points,bv,qty,image,description,category,status,sku,is_pack,pack_pv,product_type) VALUES (900901,'PressBalance',30.00,25.00,25,25,40,'','Label text','Healthy Blood Pressure','1','UPW-AX-9101',0,0,0)");
$page = ax_page('m/admin/launch.php', $owner);
$text = ax_text($page);
$at = strpos($page, '<b>PressBalance</b>'); $rowHtml = $at === false ? '' : substr($page, $at, 1400);
ax('107: a product the catalogue carries under another SKU is matched by name, not reported missing', $at !== false && !str_contains(substr($rowHtml, 0, (int)strpos($rowHtml, '</tr>')), 'Not in the catalog') && str_contains($rowHtml, 'products.php?id=900901'), ax_text(substr($rowHtml, 0, 300)));
ax('37: the page shows the new rows', str_contains($text, 'Two people who can approve money actions') && str_contains($text, 'Owner alert address') && str_contains($text, 'Upload folders can be written to') && str_contains($text, 'US sales tax decision') && str_contains($text, 'Email can send'), substr($text, 0, 300));
ax('37: a placeholder approval shows the amber "replace" pill, not "ready"', str_contains($page, '<span class="apill warn">replace</span>') && str_contains($text, 'replace with the real reference') && !str_contains($text, 'they start as OWNER-APPROVED'));
ax_sql($db, 'DELETE FROM eshop_products WHERE product_id=900901');
foreach ($hidden as $pid => $sku) ax_sql($db, "UPDATE eshop_products SET sku='".$db->real_escape_string($sku)."',product_name=SUBSTRING(product_name,8) WHERE product_id=".$pid);

/* =====================================================================================================
 * 39. A switch set on the server: "Set on the server; change it there", and no dead button
 * ===================================================================================================== */
ops_save($db, 'STOREFRONT_ENABLED', '1', 'ax-owner', 'test');
$page = ax_page('m/admin/switches.php', $owner, [], [], ['STOREFRONT_ENABLED' => '1']);
ax('39: a server-set switch says "Set on the server; change it there" and has no button', str_contains($page, 'Set on the server; change it there.') && !str_contains($page, 'name="name" value="STOREFRONT_ENABLED"') && str_contains($page, 'name="name" value="CHECKOUT_ENABLED"'));
$page = ax_page('m/admin/switches.php', $owner, [], ['csrf' => $csrf, 'act' => 'switch', 'name' => 'STOREFRONT_ENABLED', 'value' => '0'], ['STOREFRONT_ENABLED' => '1']);
settings_all(true);
ax('39: a post for a server-set switch saves nothing and says so', str_contains($page, 'set on the server; change it there') && setting('ops.storefront_enabled') === '1', (string)json_encode(setting('ops.storefront_enabled')));
$page = ax_page('m/admin/switches.php', $owner);
ax('39: without the server variable the same switch has its button again', str_contains($page, 'name="name" value="STOREFRONT_ENABLED"') && !str_contains($page, 'Set on the server; change it there.'));
$goLive = ax_src('docs/GO-LIVE.md'); $deploy = ax_src('DEPLOY-RAILWAY.md');

/* =====================================================================================================
 * 42 (the errors half). The dashboard's error counter opens a page that lists the errors
 * ===================================================================================================== */
ax_sql($db, "DELETE FROM m_errors WHERE url LIKE '/m/axfix2-%'");
ax_sql($db, "INSERT INTO m_errors (url,message,file,line,created_at) VALUES
  ('/m/axfix2-old.php','Uncaught Error: axfix2 older failure','/var/www/html/m/axfix2-old.php',12,NOW()-INTERVAL 3 HOUR),
  ('/m/axfix2-old.php','Uncaught Error: axfix2 older failure','/var/www/html/m/axfix2-old.php',12,NOW()-INTERVAL 2 HOUR),
  ('/m/axfix2-new.php','Uncaught Error: axfix2 newest failure','/var/www/html/m/axfix2-new.php',40,NOW()-INTERVAL 5 MINUTE)");
$page = ax_page('m/admin/errors.php', $owner); $text = ax_text($page);
$newAt = strpos($text, 'axfix2 newest failure'); $oldAt = strpos($text, 'axfix2 older failure');
ax('42: the errors page lists each recorded error with its page and message, newest first', $newAt !== false && $oldAt !== false && $newAt < $oldAt && str_contains($text, '/m/axfix2-new.php') && str_contains($text, '/m/axfix2-old.php'), substr($text, 0, 400));
$oldRow = substr($page, (int)strpos($page, '/m/axfix2-old.php'), 900);
ax('42: an error that happened twice is one row with its count', substr_count($page, 'axfix2 older failure') === 1 && (bool)preg_match('~<td class="r">2</td>~', $oldRow), ax_text($oldRow));
$page = ax_page('m/admin/errors.php', $support);
ax('42: the errors page is for the admin role only', !str_contains($page, 'axfix2 newest failure') && (str_contains($page, 'does not permit') || str_contains($page, 'Admin role required')), substr($page, 0, 200));
$page = ax_page('m/admin/dashboard.php', $owner);
ax('42: the dashboard counter links to the errors page', (bool)preg_match('~Page errors in the last 24 hours</div><div class="dval"><a href="/m/admin/errors.php"[^>]*>[0-9,]+</a>~', $page));
ax_sql($db, "DELETE FROM m_errors WHERE url LIKE '/m/axfix2-%'");

/* =====================================================================================================
 * 41. Sales after refunds counts a partly refunded order once and takes its refund off once
 * ===================================================================================================== */
$order = static function (string $ref, string $paymentStatus, float $captured, float $refunded, string $currency = 'USD', float $rate = 1.0, int $daysAgo = 2) use ($db): void {
    $when = date('Y-m-d H:i:s', strtotime('-'.$daysAgo.' days'));
    $stmt = $db->prepare("INSERT INTO m_orders (ref,user_id,email,name,subtotal,commissionable_subtotal,commissionable_bv,discount,shipping,tax,total,currency,amount_expected,amount_captured,amount_refunded,payment_status,paid_at,created_at,status,country_code,sales_rate,commission_rate,price_channel,source)
        VALUES (?,'',?,'Ax Buyer',?,?,0,0,0,0,?,?,?,?,?,?,?,?,'paid','US',?,1,'retail','test')");
    $email = strtolower($ref).'@example.test';
    $stmt->bind_param('ssdddsdddsssd', $ref, $email, $captured, $captured, $captured, $currency, $captured, $captured, $refunded, $paymentStatus, $when, $when, $rate);
    if (!$stmt->execute()) throw new RuntimeException('order fixture failed: '.$stmt->error);
};
ax_sql($db, "DELETE FROM m_orders WHERE ref LIKE 'UP-AXF2%'");
$before = reports_revenue_summary($db);
$order('UP-AXF2CAP1', 'captured', 100.0, 0.0);
$order('UP-AXF2PART', 'partially_refunded', 60.0, 20.0);
$order('UP-AXF2FULL', 'refunded', 40.0, 40.0);
$order('UP-AXF2NGN1', 'partially_refunded', 150000.0, 30000.0, 'NGN', 1500.0);
$after = reports_revenue_summary($db);
$delta = static fn(string $k): float => round((float)$after[$k] - (float)$before[$k], 2);
ax('41: a partly refunded order is counted once in paid orders and money paid in', $delta('orders') === 4.0 && $delta('captured_usd') === 300.0, json_encode([$before, $after]));
ax('41: its refund comes off once: sales after refunds = paid in - refunded', $delta('refunded_usd') === 80.0 && $delta('net_usd') === 220.0 && abs($after['net_usd'] - ($after['captured_usd'] - $after['refunded_usd'])) < 0.011, json_encode($after));
$page = ax_page('m/admin/dashboard.php', $owner); $text = ax_text($page);
ax('41: the dashboard shows that figure, with what was paid in and what was refunded', str_contains($text, 'Sales after refunds '.money($after['net_usd'])) && str_contains($text, money($after['captured_usd']).' paid in, '.money($after['refunded_usd']).' refunded'), substr($text, 0, 500));

/* =====================================================================================================
 * 40. Orders and its CSV show the dates they cover
 * ===================================================================================================== */
$order('UP-AXF2OLD1', 'captured', 55.0, 0.0, 'USD', 1.0, 45);
$filters = reports_orders_filters([]);
ax('40: with no dates chosen the filter carries the last 30 days as real dates', $filters['from'] === date('Y-m-d', strtotime('-29 days')) && $filters['to'] === date('Y-m-d') && reports_orders_default_dates([]) && !reports_orders_default_dates(['from' => '2020-01-01']));
$page = ax_page('m/admin/orders.php', $owner, ['q' => 'UP-AXF2']); $text = ax_text($page);
ax('40: the date boxes show those dates and the heading says it is the last 30 days', str_contains($page, 'name="from" value="'.$filters['from'].'"') && str_contains($page, 'name="to" value="'.$filters['to'].'"') && str_contains($text, '(the last 30 days)'), substr($text, 0, 240));
ax('40: the order from 45 days ago is outside them, and the page says older orders are', str_contains($text, 'UP-AXF2CAP1') && !str_contains($text, 'UP-AXF2OLD1') && str_contains($text, 'Change the dates to see older orders'));
$page = ax_page('m/admin/orders.php', $owner, ['q' => 'UP-AXF2', 'from' => date('Y-m-d', strtotime('-60 days')), 'to' => date('Y-m-d')]);
ax('40: with the From date moved back the older order is listed', str_contains($page, 'UP-AXF2OLD1') && !str_contains(ax_text($page), '(the last 30 days)'));
$csv = ax_page('m/admin/orders.php', $owner, ['q' => 'UP-AXF2', 'export' => 'csv']);
ax('40: the CSV covers the same dates as the page and is named for them', str_contains($csv, 'UP-AXF2CAP1') && !str_contains($csv, 'UP-AXF2OLD1') && str_contains(ax_src('m/admin/orders.php'), "'.\$filters['from'].'-to-'.\$filters['to'].'.csv"));
ax('111: the orders CSV gives the US-dollar value to the cent, not six decimals', str_contains($csv, 'UP-AXF2CAP1') && !preg_match('/,\d+\.\d{3,}(,|$)/m', $csv), substr($csv, 0, 400));
ax_sql($db, "DELETE FROM m_orders WHERE ref LIKE 'UP-AXF2%'");

/* =====================================================================================================
 * 108. Packs are counted by the bottles that make them
 * ===================================================================================================== */
ax_sql($db, "INSERT INTO eshop_products (product_id,product_name,price,dp,points,bv,qty,image,description,category,status,sku,is_pack,pack_pv,product_type) VALUES
 (900910,'AXFIX Bottle A',30.00,25.00,25,25,500,'','A bottle','Heart & Circulation','1','AXFIX-A',0,0,0),
 (900911,'AXFIX Bottle B',30.00,25.00,25,25,500,'','A bottle','Healthy Blood Sugar','1','AXFIX-B',0,0,0),
 (900912,'AXFIX Bottle C',30.00,25.00,25,25,7,'','A bottle','Healthy Blood Sugar','1','AXFIX-C',0,0,0),
 (900920,'AXFIX Full Pack',57.00,50.00,50,50,0,'','','Packs','1','AXFIX-PACK-1',1,50,1),
 (900921,'AXFIX Short Pack',57.00,50.00,50,50,0,'','','Packs','1','AXFIX-PACK-2',1,50,1)");
pack_items_save($db, 900920, [900910 => 1, 900911 => 1]);
pack_items_save($db, 900921, [900912 => 2]);
$find = static fn(array $rows, int $id): ?array => (array_values(array_filter($rows, static fn($r) => (int)$r['product_id'] === $id))[0] ?? null);
$raw = stock_low_items($db); $low = reports_low_stock($db);
ax('108: a pack whose bottles are in stock is not on the low-stock list (its own count of 0 is not stock)', $find($raw, 900920) !== null && $find($low, 900920) === null);
ax('108: a pack whose bottles are running out is listed with the number of packs they make', (int)($find($low, 900921)['qty'] ?? -1) === 3 && (int)($find($low, 900912)['qty'] ?? -1) === 7, json_encode($find($low, 900921)));
ax('108: the Low stock report uses the same list', $find(report_rows($db, 'low-stock', []), 900920) === null && (int)($find(report_rows($db, 'low-stock', []), 900921)['qty'] ?? -1) === 3);
$page = ax_page('m/admin/dashboard.php', $owner);
ax('108: the dashboard does not flag the pack whose bottles are in stock', !str_contains($page, 'AXFIX Full Pack'));

/* =====================================================================================================
 * 44. Price, rate and promo changes are written to the audit trail with who, when, old and new
 * ===================================================================================================== */
ops_save($db, 'PROMOTIONS_ENABLED', '1', 'ax-owner', 'test');
ax_sql($db, "DELETE FROM m_promos WHERE code='AXFIX2'"); ax_sql($db, "DELETE FROM m_settings_audit WHERE setting_key='promo.axfix2' OR setting_key LIKE 'product.9009%'");
$trail = static fn(string $key): array => $db->query("SELECT old_value_json,new_value_json,changed_by,reason,changed_at FROM m_settings_audit WHERE setting_key='".$db->real_escape_string($key)."' ORDER BY id")->fetch_all(MYSQLI_ASSOC);
ax_page('m/admin/promos.php', $owner, [], ['csrf' => $csrf, 'do' => 'add', 'code' => 'axfix2', 'kind' => 'percent', 'value' => '10', 'min_subtotal' => '0', 'label' => '', 'ends_at' => '']);
ax_page('m/admin/promos.php', $owner, [], ['csrf' => $csrf, 'do' => 'add', 'code' => 'AXFIX2', 'kind' => 'percent', 'value' => '30', 'min_subtotal' => '50', 'label' => '', 'ends_at' => '']);
$promoId = (int)ax_scalar($db, "SELECT id FROM m_promos WHERE code='AXFIX2'");
ax_page('m/admin/promos.php', $owner, [], ['csrf' => $csrf, 'do' => 'toggle', 'id' => (string)$promoId]);
ax_page('m/admin/promos.php', $owner, [], ['csrf' => $csrf, 'do' => 'delete', 'id' => (string)$promoId]);
$rows = $trail('promo.axfix2');
$json = static fn(?string $s) => $s === null ? null : json_decode($s, true);
ax('44: creating a promo code is recorded with who made it', count($rows) === 4 && $rows[0]['old_value_json'] === null && ($json($rows[0]['new_value_json'])['percent'] ?? 0) === 10 && $rows[0]['changed_by'] === 'ax-owner' && $rows[0]['reason'] === 'Promo code created', json_encode($rows));
ax('44: changing it records old and new', count($rows) === 4 && ($json($rows[1]['old_value_json'])['percent'] ?? 0) === 10 && ($json($rows[1]['new_value_json'])['percent'] ?? 0) === 30 && (float)($json($rows[1]['new_value_json'])['min_subtotal'] ?? 0) === 50.0);
ax('44: switching it off and deleting it are recorded too', count($rows) === 4 && ($json($rows[2]['old_value_json'])['active'] ?? null) === true && ($json($rows[2]['new_value_json'])['active'] ?? null) === false
    && $json($rows[3]['new_value_json']) === 'deleted' && ($json($rows[3]['old_value_json'])['percent'] ?? 0) === 30 && (int)ax_scalar($db, "SELECT COUNT(*) FROM m_promos WHERE code='AXFIX2'") === 0);
$page = ax_page('m/admin/promos.php', $owner);
ax('44: the promo page lists those changes', str_contains(ax_text($page), 'Recent changes') && str_contains(ax_text($page), 'AXFIX2 Promo code deleted'));

$productForm = static fn(string $price, string $dp): array => ['csrf' => $csrf, 'act' => 'save', 'product_id' => '900910', 'product_name' => 'AXFIX Bottle A', 'price' => $price, 'dp' => $dp, 'points' => '25', 'bv' => '25', 'qty' => '500', 'stock_reason' => '',
    'sku' => 'AXFIX-A', 'category' => 'Heart & Circulation', 'description' => 'A bottle', 'product_type' => '0', 'pack_pv' => '0'];
$page = ax_page('m/admin/products.php', $owner, ['id' => '900910'], $productForm('34.50', '25.00'));
$rows = $trail('product.900910.price');
ax('44: a price change is recorded with who, old and new', count($rows) === 1 && (float)($json($rows[0]['old_value_json'])['price'] ?? 0) === 30.0 && (float)($json($rows[0]['new_value_json'])['price'] ?? 0) === 34.5 && $rows[0]['changed_by'] === 'ax-owner'
    && !isset($json($rows[0]['new_value_json'])['member_price']) && (float)ax_scalar($db, 'SELECT price FROM eshop_products WHERE product_id=900910') === 34.5, json_encode($rows).' '.substr(ax_text($page), 0, 300));
ax_page('m/admin/products.php', $owner, ['id' => '900910'], $productForm('34.50', '25.00'));
ax('44: saving again with the same numbers records nothing more', count($trail('product.900910.price')) === 1);
ax_page('m/admin/products.php', $owner, ['id' => '900910'], ['csrf' => $csrf, 'act' => 'publish', 'product_id' => '900910']);
$rows = $trail('product.900910.published');
ax('44: publishing is recorded with the price that went live', count($rows) === 1 && (float)($json($rows[0]['new_value_json'])['price'] ?? 0) === 34.5 && $rows[0]['changed_by'] === 'ax-owner', json_encode($rows));
$page = ax_page('m/admin/products.php', $owner, ['id' => '900910']);
ax('44: the product page shows its price history', str_contains(ax_text($page), 'Price history') && str_contains(ax_text($page), 'price 30') && str_contains(ax_text($page), 'price 34.5'));
$ng = country_get('NG');
if ($ng) {
    $fields = ['country_code' => 'NG', 'name' => $ng['name'], 'currency' => $ng['currency'], 'currency_symbol' => $ng['currency_symbol'], 'payout_minimum_local' => (string)$ng['payout_minimum_local'], 'shipping_flat_local' => (string)$ng['shipping_flat_local'],
        'free_shipping_threshold_local' => (string)$ng['free_shipping_threshold_local'], 'vat_rate' => (string)$ng['vat_rate'], 'enabled' => (int)$ng['enabled'] === 1 ? '1' : '', 'brand_partner_program' => !empty($ng['brand_partner_program']) ? '1' : '', 'sort_order' => (string)$ng['sort_order']];
    $newRate = (float)$ng['sales_rate'] + 25;
    $saved = pricing_country_save($db, $fields + ['sales_rate' => (string)$newRate, 'commission_rate' => (string)$ng['commission_rate']], 'ax-finance', 'admin fix2 test: rate up', false);
    $h = $db->query("SELECT old_sales_rate,sales_rate,changed_by,reason FROM m_country_rate_history WHERE country_code='NG' ORDER BY id DESC LIMIT 1")->fetch_assoc();
    ax('44: an exchange rate change is in the rate history with who, old and new (already so; kept)', !empty($saved['ok']) && $h && abs((float)$h['old_sales_rate'] - (float)$ng['sales_rate']) < 0.001 && abs((float)$h['sales_rate'] - $newRate) < 0.001 && $h['changed_by'] === 'ax-finance', json_encode([$saved, $h]));
    pricing_country_save($db, $fields + ['sales_rate' => (string)$ng['sales_rate'], 'commission_rate' => (string)$ng['commission_rate']], 'ax-finance', 'admin fix2 test: rate back', false);
} else ax('44: an exchange rate change is in the rate history with who, old and new (already so; kept)', false, 'no NG country row');
ax_sql($db, "DELETE FROM m_settings_audit WHERE setting_key='promo.axfix2' OR setting_key LIKE 'product.9009%'");
ax_sql($db, "DELETE FROM m_country_rate_history WHERE reason LIKE 'admin fix2 test:%'");

/* =====================================================================================================
 * 109. Delivery is edited in one place, and the free-shipping line reads the level checkout uses
 * ===================================================================================================== */
$zq = ['country_code' => 'ZQ', 'name' => 'Axland', 'currency' => 'AXD', 'currency_symbol' => 'A$', 'sales_rate' => '2', 'commission_rate' => '1.5', 'payout_minimum_local' => '100', 'shipping_flat_local' => '10',
    'free_shipping_threshold_local' => '80', 'vat_rate' => '0', 'enabled' => '1', 'sort_order' => '9990'];
$zqClean = static function () use ($db): void {
    $db->query("DELETE FROM m_shipping_zones WHERE country_code='ZQ'"); $db->query("DELETE FROM m_country_rate_history WHERE country_code='ZQ'"); $db->query("DELETE FROM m_countries WHERE country_code='ZQ'");
    countries_all(false, true); shipping_zones_for('ZQ', true);
};
$zqClean();
$made = pricing_country_save($db, $zq, 'ax-finance', 'admin fix2 test country', true);
countries_all(false, true);
$zqRow = country_get('ZQ');
$page = ax_page('m/admin/countries.php', $owner, ['code' => 'ZQ']);
ax('109: a country with no delivery zones still edits its flat rate in Countries & rates', !empty($made['ok']) && (bool)preg_match('~type="number" name="shipping_flat_local"~', $page) && !str_contains($page, 'Delivery prices:'), json_encode($made));
ax_sql($db, "INSERT INTO m_shipping_zones (country_code,name,match_kind,match_values,rate_local,per_extra_unit_local,free_over_local,eta_text,sort_order,active,updated_by) VALUES
  ('ZQ','Alpha state','state','Alpha',5,0,100,'',10,1,'ax-test'),('ZQ','Rest of Axland','rest','',9,0,150,'',90,1,'ax-test')");
shipping_zones_for('ZQ', true);
unset($_SESSION['mship_to']);
$standard = shipping_for_destination($zqRow, 20.0, 1, []);
ax('109: with no address typed the line shows the level checkout uses (the standard zone), not the lowest of any zone', shipping_free_from('ZQ') === 150.0 && (float)$standard['free_over'] === 150.0 && pricing_free_shipping_threshold($zqRow) === 150.0
    && free_shipping_line($zqRow) === 'Free shipping on orders of '.money_in(150.0, 'AXD').' or more', json_encode([shipping_free_from('ZQ'), $standard]));
$_SESSION['mship_to'] = ['state' => 'Alpha', 'zip' => '', 'city' => ''];
$typed = shipping_for_destination($zqRow, 20.0, 1, shipping_session_destination());
ax('109: once the shopper has typed an address it shows that address\'s level, as checkout charges it', shipping_free_from('ZQ') === 100.0 && (float)$typed['free_over'] === 100.0 && pricing_free_shipping_threshold($zqRow) === 100.0);
unset($_SESSION['mship_to']);
ax_sql($db, "UPDATE m_shipping_zones SET free_over_local=0 WHERE country_code='ZQ' AND match_kind='rest'"); shipping_zones_for('ZQ', true);
ax('109: when the standard zone never delivers free, the line is not shown', shipping_free_from('ZQ') === null && free_shipping_line($zqRow) === '');
ax_sql($db, "UPDATE m_shipping_zones SET free_over_local=150 WHERE country_code='ZQ' AND match_kind='rest'"); shipping_zones_for('ZQ', true);
$page = ax_page('m/admin/countries.php', $owner, ['code' => 'ZQ']);
ax('109: once the country has zones, Countries & rates offers no shipping boxes and points to Admin > Shipping', !preg_match('~type="number" name="shipping_flat_local"~', $page) && str_contains($page, 'type="hidden" name="shipping_flat_local" value="10')
    && str_contains($page, 'Delivery prices:') && str_contains($page, '/m/admin/shipping.php?c=ZQ'));
$page = ax_page('m/admin/countries.php', $owner);
ax('109: the countries list shows "2 zones, set in Shipping" for it', (bool)preg_match('~shipping\.php\?c=ZQ">2 zones</a><br><span class="adm-muted">set in Shipping~', $page));
$text = ax_text(ax_page('m/admin/shipping.php', $owner, ['c' => 'ZQ']));
ax('109: the Shipping page says which level the line shows, and that the zones differ', str_contains($text, 'set here and nowhere else') && str_contains($text, 'before they type one it shows '.money_in(150.0, 'AXD')) && str_contains($text, 'have different free-delivery levels'), substr($text, 0, 700));
$text = ax_text(ax_page('m/admin/launch.php', $owner));
ax('109: the Launch checklist shows the zones for the country, not the unused flat rate', str_contains($text, 'Axland AXD ready 2 delivery zones'), substr($text, (int)strpos($text, '3. Countries'), 300));
$zqClean();

/* =====================================================================================================
 * 110. The free-challenges switch follows enrolment: one switch, off until people can join
 * ===================================================================================================== */
$seed = require __DIR__.'/../database/seed/ops.php';
$registry = []; foreach (ops_registry() as $items) foreach ($items as $i) $registry[$i[0]] = $i[3];
ax('110: Free challenges starts off, in the page list and in the seed file', $registry['CHALLENGES_ENABLED'] === '0' && $seed['switches']['CHALLENGES_ENABLED'] === '0' && array_key_exists('CHALLENGE_PRIVACY_REF', $seed['values']) && $seed['values']['CHALLENGE_PRIVACY_REF'] === '');
ops_save($db, 'CHALLENGE_APPROVAL_REF', 'Challenge approval 2026-11', 'ax-owner', 'test'); ops_save($db, 'CHALLENGE_COMMUNITY_APPROVAL_REF', 'Community rules 2026-11', 'ax-owner', 'test');
ops_save($db, 'CHALLENGES_ENABLED', '0', 'ax-owner', 'test'); ops_save($db, 'CHALLENGE_PRIVACY_REF', '', 'ax-owner', 'test');
ax('110: with the switch off nobody can join and the challenge pass is closed', !challenges_enabled() && !challenge_enrollment_enabled());
$page = ax_page('m/admin/switches.php', $owner, [], ['csrf' => $csrf, 'act' => 'switch', 'name' => 'CHALLENGES_ENABLED', 'value' => '1']);
settings_all(true);
ax('110: it cannot be turned on while the privacy notice version is blank', str_contains(ax_text($page), 'Challenge privacy notice version') && str_contains(ax_text($page), 'first, then turn Free challenges on') && !ops_flag('CHALLENGES_ENABLED'));
ax_page('m/admin/switches.php', $owner, [], ['csrf' => $csrf, 'act' => 'value', 'name' => 'CHALLENGE_PRIVACY_REF', 'value' => '2026-11-25']);
$page = ax_page('m/admin/switches.php', $owner, [], ['csrf' => $csrf, 'act' => 'switch', 'name' => 'CHALLENGES_ENABLED', 'value' => '1']);
settings_all(true);
ax('110: with the version filled in, turning the one switch on opens joining', ops_value('CHALLENGE_PRIVACY_REF') === '2026-11-25' && ops_flag('CHALLENGES_ENABLED') && challenges_enabled() && challenge_enrollment_enabled() && str_contains(ax_text($page), 'People can join'));
ops_save($db, 'CHALLENGES_ENABLED', '0', 'ax-owner', 'test');
ax('110: turning it off closes joining again', !challenge_enrollment_enabled());
putenv('CHALLENGE_ENROLLMENT_ENABLED=0'); ops_save($db, 'CHALLENGES_ENABLED', '1', 'ax-owner', 'test');
ax('110: a CHALLENGE_ENROLLMENT_ENABLED variable set on the server still decides by itself', challenges_enabled() && !challenge_enrollment_enabled());
putenv('CHALLENGE_ENROLLMENT_ENABLED');
/* the migration puts an existing site in the same place */
if (!function_exists('migration_table_exists')) { function migration_table_exists(mysqli $db, string $table): bool { $r = $db->query("SHOW TABLES LIKE '".$db->real_escape_string($table)."'"); return (bool)($r && $r->num_rows > 0); } }
$migration = require __DIR__.'/../database/migrations/20261201_056_challenges_follow_enrolment.php';
$setRaw = static function (string $value, string $by) use ($db): void {
    $db->query("INSERT INTO m_settings (setting_key,value_json,updated_by) VALUES ('ops.challenges_enabled','\"{$value}\"','{$by}') ON DUPLICATE KEY UPDATE value_json=VALUES(value_json),updated_by=VALUES(updated_by)"); settings_all(true);
};
ops_save($db, 'CHALLENGE_PRIVACY_REF', '', 'ax-owner', 'test');
$setRaw('1', 'owner-chat-2026-10-11'); $migration['up']($db); settings_all(true);
ax('110: migration 051 turns the untouched starting value off where nobody can join, and records it', setting('ops.challenges_enabled') === '0'
    && (int)ax_scalar($db, "SELECT COUNT(*) FROM m_settings_audit WHERE setting_key='ops.challenges_enabled' AND changed_by='go-live-audit-2026-11-12' AND old_value_json='\"1\"' AND new_value_json='\"0\"'") >= 1);
$migration['up']($db); settings_all(true);
ax('110: running it again changes nothing', setting('ops.challenges_enabled') === '0' && (int)ax_scalar($db, "SELECT COUNT(*) FROM m_settings_audit WHERE setting_key='ops.challenges_enabled' AND changed_by='go-live-audit-2026-11-12'") === 1);
$setRaw('1', 'ax-owner'); $migration['up']($db); settings_all(true);
$personKept = setting('ops.challenges_enabled') === '1';
ops_save($db, 'CHALLENGE_PRIVACY_REF', '2026-11-25', 'ax-owner', 'test'); $setRaw('1', 'owner-chat-2026-10-11'); $migration['up']($db); settings_all(true);
ax('110: a switch a person set, or a site where joining already works, is left on', $personKept && setting('ops.challenges_enabled') === '1');
ax_sql($db, "DELETE FROM m_settings_audit WHERE setting_key='ops.challenges_enabled' AND changed_by='go-live-audit-2026-11-12'");
ax('110: with challenges off, the footer sends "Create free account" to the customer sign-up page', str_contains(ax_src('m/inc/footer.php'), '/m/register.php') && str_contains(ax_src('m/inc/footer.php'), 'challenges_enabled()'));

/* =====================================================================================================
 * 131 and 69. When email is switched on: dead links are expired, waiting owner alerts go out as one digest
 * ===================================================================================================== */
ax_sql($db, "UPDATE m_email_queue SET status='axparked' WHERE status='queued' AND (dedupe_key IS NULL OR dedupe_key NOT LIKE 'axfix2:%')");
register_shutdown_function(static function () use ($db): void { @$db->query("UPDATE m_email_queue SET status='queued' WHERE status='axparked'"); });
ax_sql($db, "DELETE FROM m_email_queue WHERE dedupe_key LIKE 'axfix2:%' OR dedupe_key LIKE 'owner-alert-digest:%'");
$queue = static function (string $key, string $to, string $flow, string $subject, string $age) use ($db): void {
    $stmt = $db->prepare("INSERT INTO m_email_queue (message_ref,to_email,to_name,flow,program_key,program_version,step_key,message_kind,subject,html,payload_sha256,status,delivery_status,dedupe_key,scheduled_at,created_at)
        VALUES (?,?,'Ax',?,'transactional','v1',?,'transactional',?,'<p>axfix2</p>','', 'queued','pending',?,NOW()-INTERVAL {$age},NOW()-INTERVAL {$age})");
    $ref = 'em_'.substr(hash('sha256', $key), 0, 32); $dedupe = 'axfix2:'.$key;
    $stmt->bind_param('ssssss', $ref, $to, $flow, $flow, $subject, $dedupe);
    if (!$stmt->execute()) throw new RuntimeException('queue fixture failed: '.$stmt->error);
};
$queue('reset-old', 'member-a@example.test', 'password_reset', 'Reset your Upward password', '3 DAY');
$queue('claim-old', 'member-b@example.test', 'business_claim', 'Activate your Upward Business Center', '50 HOUR');
$queue('ids-old', 'member-c@example.test', 'account_member_ids', 'Your Upward member ID', '49 HOUR');
$queue('reset-new', 'member-d@example.test', 'password_reset', 'Reset your Upward password', '40 HOUR');
$queue('receipt-old', 'buyer@example.test', 'order_confirmation', 'Your Upward order UP-AXOLD001', '3 DAY');
$queue('alert-1', 'owner@example.test', 'account_ops_alert', '[Upward] Site error on /m/axfix2-contact.php', '30 HOUR');
$queue('alert-2', 'owner@example.test', 'account_ops_alert', '[Upward] Scheduled job failed: axfix2-geoip', '9 HOUR');
$queue('alert-3', 'owner@example.test', 'account_ops_alert', '[Upward] New paid order UP-AXNEW001: $55.00', '2 HOUR');
$queue('alert-fresh', 'owner@example.test', 'account_ops_alert', '[Upward] Site error on /m/axfix2-fresh.php', '10 MINUTE');
$queue('alert-solo', 'second-owner@example.test', 'account_ops_alert', '[Upward] Payment to review: order UP-AXSOLO01', '5 HOUR');
$status = static fn(string $key): string => (string)ax_scalar($db, "SELECT status FROM m_email_queue WHERE dedupe_key='axfix2:".$key."'");
$sentTo = [];
$GLOBALS['upward_resend_transport'] = static function (string $to, string $subject, string $ref) use (&$sentTo): array { $sentTo[] = $to.' | '.$subject; return [true, 'stub-'.$ref]; };
/* while the keys are missing nothing is expired or folded: the queue cannot send anyway */
$log = []; mail_process_queue(100, $log);
ax('69: with no email keys nothing is sent, expired or folded', $sentTo === [] && $status('reset-old') === 'queued' && $status('alert-1') === 'queued');
putenv('RESEND_API_KEY=re_test_admin_fix2'); putenv('RESEND_FROM=Upward <orders@example.test>');
$log = []; mail_process_queue(100, $log);
putenv('RESEND_API_KEY'); putenv('RESEND_FROM'); unset($GLOBALS['upward_resend_transport']);
$sentText = implode("\n", $sentTo);
ax('69: account emails whose link is more than 48 hours old are marked expired, not sent', $status('reset-old') === 'expired' && $status('claim-old') === 'expired' && $status('ids-old') === 'expired'
    && !str_contains($sentText, 'member-a@') && !str_contains($sentText, 'member-b@') && !str_contains($sentText, 'member-c@'), $sentText);
ax('69: a link email inside 48 hours and an old receipt are still sent', $status('reset-new') === 'sent' && $status('receipt-old') === 'sent' && str_contains($sentText, 'member-d@example.test') && str_contains($sentText, 'buyer@example.test'));
$digest = $db->query("SELECT subject,html,status FROM m_email_queue WHERE dedupe_key LIKE 'owner-alert-digest:%' AND to_email='owner@example.test'")->fetch_all(MYSQLI_ASSOC);
ax('131: the three alerts that waited are folded into one digest email', count($digest) === 1 && $digest[0]['status'] === 'sent' && $digest[0]['subject'] === '[Upward] 3 alerts while email was off'
    && $status('alert-1') === 'digested' && $status('alert-2') === 'digested' && $status('alert-3') === 'digested', json_encode(array_column($digest, 'subject')));
$digestText = $digest ? ax_text((string)$digest[0]['html']) : '';
ax('131: the digest lists each alert once, oldest first', $digestText !== '' && strpos($digestText, 'Site error on /m/axfix2-contact.php') < strpos($digestText, 'Scheduled job failed: axfix2-geoip')
    && strpos($digestText, 'Scheduled job failed: axfix2-geoip') < strpos($digestText, 'New paid order UP-AXNEW001') && !str_contains($digestText, '{{FOOTER_NOTICE}}'), $digestText);
ax('131: the owner got one email for them, not three', substr_count($sentText, 'owner@example.test | [Upward] 3 alerts while email was off') === 1 && !str_contains($sentText, "owner@example.test | [Upward] Scheduled job failed"));
ax('131: a fresh alert and a single waiting alert go out as they are', $status('alert-fresh') === 'sent' && $status('alert-solo') === 'sent' && str_contains($sentText, 'second-owner@example.test | [Upward] Payment to review'));
ax('131: the run log says what it did', str_contains(implode("\n", $log), 'expired old link emails=3, owner alerts folded into a digest=3'), implode(' | ', $log));
ax_sql($db, "DELETE FROM m_email_queue WHERE dedupe_key LIKE 'axfix2:%' OR (dedupe_key LIKE 'owner-alert-digest:%' AND to_email='owner@example.test')");
ax_sql($db, "UPDATE m_email_queue SET status='queued' WHERE status='axparked'");

/* =====================================================================================================
 * 130. A commission week with no activity closes by itself; a week with activity still waits for two people
 * ===================================================================================================== */
/* other tests' weeks are set aside (the weekly close works on the newest week), and the rank records it may touch are kept */
ax_sql($db, "UPDATE m_compensation_periods SET period_ref=CONCAT('AXHLD-',SUBSTRING(period_ref,7)),status=CONCAT('axh:',status) WHERE period_ref LIKE 'WEEK2-%'");
ax_sql($db, 'DROP TABLE IF EXISTS ax_rank_status_keep'); ax_sql($db, 'CREATE TABLE ax_rank_status_keep AS SELECT * FROM m_rank_status');
ax_sql($db, 'DROP TABLE IF EXISTS ax_people_rank_keep'); ax_sql($db, "CREATE TABLE ax_people_rank_keep AS SELECT id,current_rank FROM m_people");
$weekRefs = [];
$weekClean = static function () use ($db, &$weekRefs): void {
    foreach ($weekRefs as $ref) { $q = "'".$db->real_escape_string($ref)."'"; foreach (['m_compensation_awards', 'm_binary_carry', 'm_comp_week_members', 'm_comp_period_effects', 'm_compensation_periods'] as $t) @$db->query("DELETE FROM {$t} WHERE period_ref={$q}"); }
    @$db->query("DELETE FROM m_settings_audit WHERE setting_key='comp.empty_week_closed' AND old_value_json LIKE '%2019-0%'");
    if (@$db->query('SELECT 1 FROM ax_rank_status_keep LIMIT 1')) { @$db->query('DELETE FROM m_rank_status'); @$db->query('INSERT INTO m_rank_status SELECT * FROM ax_rank_status_keep'); @$db->query('DROP TABLE ax_rank_status_keep'); }
    if (@$db->query('SELECT 1 FROM ax_people_rank_keep LIMIT 1')) { @$db->query('UPDATE m_people p JOIN ax_people_rank_keep k ON k.id=p.id SET p.current_rank=k.current_rank'); @$db->query('DROP TABLE ax_people_rank_keep'); }
    @$db->query("UPDATE m_compensation_periods SET period_ref=CONCAT('WEEK2-',SUBSTRING(period_ref,7)),status=SUBSTRING(status,5) WHERE period_ref LIKE 'AXHLD-%' AND status LIKE 'axh:%'");
};
register_shutdown_function($weekClean);
try {
    [$aStart, $aEnd] = comp_week_bounds_containing((int)strtotime('2019-01-09 12:00:00'));
    $weekA = compensation_v2_calculate($db, $aStart, $aEnd, 'system:weekly-close');
    $weekRefs[] = $weekA['period_ref'];
    ax('130: a week before the first sale calculates with nothing in it', $weekA['award_count'] === 0 && compensation_close_week_is_empty($db, $weekA['period_ref']), json_encode($weekA));
    $now = (int)strtotime($aEnd) + 14 * 86400 + 3600;
    $line = compensation_close_auto($db, $now);
    $rows = $db->query("SELECT period_ref,status,closed_at,approved_by,posted_by,ends_at FROM m_compensation_periods WHERE period_ref LIKE 'WEEK2-%' ORDER BY ends_at")->fetch_all(MYSQLI_ASSOC);
    foreach ($rows as $r) if (!in_array($r['period_ref'], $weekRefs, true)) $weekRefs[] = $r['period_ref'];
    $allClosed = count($rows) === 3; foreach ($rows as $r) if ($r['status'] !== 'closed' || $r['closed_at'] === null || $r['approved_by'] !== '' || $r['posted_by'] !== '') $allClosed = false;
    ax('130: the scheduler closes the empty week and the two after it in one run, with no approval', $allClosed && $rows[0]['period_ref'] === $weekA['period_ref'], json_encode($rows).' '.$line);
    ax('130: it stops at the week that has not ended, and says what it did', str_contains($line, '3 weeks with no activity closed without approval') && str_contains($line, 'has not ended yet') && !str_contains($line, 'waiting for the week'), $line);
    ax('130: each automatic close is in the audit trail', (int)ax_scalar($db, "SELECT COUNT(*) FROM m_settings_audit WHERE setting_key='comp.empty_week_closed' AND changed_by='system:empty-week' AND old_value_json LIKE '%2019-0%'") === 3);
    /* the next week has something in it: it waits for people */
    [$dStart, $dEnd] = comp_week_bounds_containing((int)strtotime($aEnd) + 14 * 86400 + 3600);
    $weekD = compensation_v2_calculate($db, $dStart, $dEnd, 'system:weekly-close');
    $weekRefs[] = $weekD['period_ref']; $dRef = "'".$db->real_escape_string($weekD['period_ref'])."'";
    $empty0 = compensation_close_week_is_empty($db, $weekD['period_ref']);
    $effect = static function (string $type, array $payload) use ($db, $dRef): void {
        $db->query("DELETE FROM m_comp_period_effects WHERE period_ref={$dRef} AND seq=9001");
        $db->query("INSERT INTO m_comp_period_effects (period_ref,seq,effect_type,target_ref,payload_json) VALUES ({$dRef},9001,'".$type."','AXFIX','".$db->real_escape_string((string)json_encode($payload))."')");
    };
    $effect('rank_status', ['participant_id' => 'AXFIX', 'paid_as_rank' => 0, 'title_rank' => 1, 'previous_title' => 1, 'trail' => [0], 'week_ends_at' => $dEnd]);
    $bookkeeping = compensation_close_week_is_empty($db, $weekD['period_ref']);
    $effect('rank_status', ['participant_id' => 'AXFIX', 'paid_as_rank' => 2, 'title_rank' => 2, 'previous_title' => 1, 'trail' => [2], 'week_ends_at' => $dEnd]);
    $promotion = compensation_close_week_is_empty($db, $weekD['period_ref']);
    $effect('installment_create', ['installment_ref' => 'AXFIX', 'participant_id' => 'AXFIX', 'award_rank' => 2, 'installment_no' => 1, 'installments_total' => 1, 'amount' => 50, 'due_at' => $dEnd]);
    $instalment = compensation_close_week_is_empty($db, $weekD['period_ref']);
    ax('130: the weekly rank bookkeeping alone leaves a week empty; a promotion or an instalment does not', $empty0 && $bookkeeping && !$promotion && !$instalment);
    $line = compensation_close_auto($db, (int)strtotime($dEnd) + 3600);
    ax('130: a week with something in it is not closed: it still waits to be approved and posted', !compensation_close_empty_week($db, $weekD['period_ref']) && (string)ax_scalar($db, "SELECT status FROM m_compensation_periods WHERE period_ref={$dRef}") === 'calculated'
        && str_contains($line, 'waiting for the week ending') && !str_contains($line, 'closed without approval'), $line);
    $db->query("DELETE FROM m_comp_period_effects WHERE period_ref={$dRef} AND seq=9001");
    $db->query("UPDATE m_compensation_periods SET sales_points=120 WHERE period_ref={$dRef}"); $withSales = compensation_close_week_is_empty($db, $weekD['period_ref']);
    $db->query("UPDATE m_compensation_periods SET sales_points=0,award_count=1 WHERE period_ref={$dRef}"); $withAward = compensation_close_week_is_empty($db, $weekD['period_ref']);
    ax('130: a week with sales or an award is never empty', !$withSales && !$withAward);
    ax('130: the scheduler job uses the new close', str_contains(ax_src('m/cron.d/20-compensation.php'), 'compensation_close_auto($db)'));
} catch (Throwable $error) {
    ax('130: the empty-week close ran', false, get_class($error).': '.$error->getMessage());
}
$weekClean(); $weekRefs = [];

/* =====================================================================================================
 * 51 and 54. The runbooks agree with each other and with the code
 * ===================================================================================================== */
$goLive = ax_src('docs/GO-LIVE.md'); $deploy = ax_src('DEPLOY-RAILWAY.md');
$haystack = '';
foreach (['m/inc/*.php', 'm/*.php', 'm/admin/*.php', 'bin/*.php', 'tools/railway_go_live.py', 'deploy/autodeploy/autodeploy.py', 'health.php', 'start.sh', 'Dockerfile', 'tests/ci_integration.sh', 'm/cron.php'] as $glob) foreach (glob(dirname(__DIR__).'/'.$glob) ?: [] as $file) $haystack .= (string)file_get_contents($file);
$unknown = [];
foreach ([$goLive, $deploy] as $doc) { preg_match_all('/`([A-Z][A-Z0-9]*(?:_[A-Z0-9]+)+)(?:=[^`]*)?`/', $doc, $m); foreach (array_unique($m[1]) as $name) if (!str_contains($haystack, $name)) $unknown[$name] = true; }
ax('54: every setting the runbooks name exists in the code', $unknown === [], implode(', ', array_keys($unknown)));
$doNotSet = (string)substr($deploy, (int)strpos($deploy, '**Do not set on the server.'));
$before = (string)substr($deploy, 0, (int)strpos($deploy, '**Do not set on the server.'));
ax('54: PAYPAL_MERCHANT_ID is in the key table, and the proxy setting covers Cloudflare', (bool)preg_match('/\| `PAYPAL_CLIENT_ID`[^\n]*`PAYPAL_MERCHANT_ID`/', $deploy) && (bool)preg_match('/\| `TRUST_PROXY_HEADERS` \|[^\n]*`cloudflare`/', $deploy) && str_contains(ax_src('m/inc/lib.php'), "'cloudflare'"));
ax('54: the runbooks are short', substr_count($goLive, "\n") <= 130 && substr_count($deploy, "\n") <= 110);

/* =====================================================================================================
 * 111. Plain words and rounded numbers on the owner's main pages
 * ===================================================================================================== */
$page = ax_page('m/admin/dashboard.php', $owner); $text = ax_text($page);
$jargon = array_values(array_filter(['Plan A dashboard', 'North-star', 'evidence gate', 'Captured revenue', 'Marketable contacts', 'terminal failures', 'Partner liability', 'Fatal errors', 'Recent DTC', 'readiness matrix', 'Lifecycle enrollments'], static fn($w) => stripos($text, $w) !== false));
ax('111: the dashboard is titled Dashboard and uses plain words', str_contains($page, '<h1>Dashboard</h1>') && $jargon === [], implode(', ', $jargon));
$text = ax_text(ax_page('m/admin/finance.php', $owner));
$jargon = array_values(array_filter(['m_errors', 'tax engine', 'TAX_STATE', 'immutable ledger', 'atomic balance', 'Provider-captured'], static fn($w) => stripos($text, $w) !== false));
ax('111: Finance names no database table and no server variable', $jargon === [] && str_contains($text, 'No US sales tax is charged'), implode(', ', $jargon));
$shown = report_rows_display([['usd_total' => '470.875000', 'gross_total' => '706312.50'], ['usd_total' => '63.275333']]);
ax('111: reports show US-dollar values to the cent', $shown[0]['usd_total'] === '470.88' && $shown[1]['usd_total'] === '63.28' && $shown[0]['gross_total'] === '706312.50');
ax('111: "gross total" is named for what it adds up in each report', report_column_label('sales-day', 'gross_total') === 'Order totals (with delivery and tax)' && report_column_label('sales-product', 'gross_total') === 'Product sales (no delivery or tax)');
$text = ax_text(ax_page('m/admin/report.php', $owner, ['type' => 'sales-product']));
ax('111: the report page uses those headings', str_contains($text, 'Product sales (no delivery or tax)') && str_contains($text, 'US$ value') && !str_contains($text, 'Gross total'));
$text = ax_text(ax_page('m/admin/readiness.php', $owner));
ax('111: Release readiness no longer says a switch needs a Railway variable change', !str_contains($text, 'Railway variable') && str_contains($text, 'Admin > Switches'));

/* ---------- put everything back ---------- */
$cleanProducts();
$restoreSettings();
echo $failures === 0 ? "\nADMIN FIX2 INTEGRATION PASS ({$passes} checks)\n" : "\n{$failures} ADMIN FIX2 INTEGRATION FAILURE(S) of ".($passes + $failures)."\n";
exit($failures === 0 ? 0 : 1);
