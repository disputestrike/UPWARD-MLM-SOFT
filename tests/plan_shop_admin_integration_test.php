<?php
declare(strict_types=1);

/*
 * The office side of the Reward Plan's shop (owner, 2026-12-17), driven through the real admin pages: the pack rule saved
 * on its own without taking the pack off sale, the points check on Publish, the lowest price and offers switch in Pricing,
 * office order entry, the job that puts the program packs on sale (and the deploy step that must not), and what a
 * stockist may hold. Every fixture is made here and removed at the end.
 */
putenv('APP_ENV=test');
if ((string)getenv('APP_URL') === '') putenv('APP_URL=http://upward.test');
$refs = ['PRODUCT_APPROVAL_REF' => 'PSA-1', 'CLAIMS_APPROVAL_REF' => 'PSA-2', 'PRICING_APPROVAL_REF' => 'PSA-3', 'FULFILLMENT_APPROVAL_REF' => 'PSA-4'];
foreach ($refs as $k => $v) putenv($k.'='.$v);
require_once __DIR__.'/../m/admin/inc.php';
require_once __DIR__.'/../m/inc/packs.php';
require_once __DIR__.'/../m/inc/orders.php';
require_once __DIR__.'/../m/inc/stockists.php';

$db = db();
if (!$db) { fwrite(STDERR, "FAIL - integration database unavailable\n"); exit(1); }
$failures = 0; $passes = 0;
function pa(string $name, bool $ok, string $detail = ''): void { global $failures, $passes; echo ($ok ? 'PASS' : 'FAIL')." - {$name}".(!$ok && $detail !== '' ? ' ['.substr($detail, 0, 500).']' : '')."\n"; if ($ok) $passes++; else $failures++; }
function pa_sql(mysqli $db, string $sql): void { if (!$db->query($sql)) throw new RuntimeException('fixture failed: '.$db->error.' :: '.$sql); }
function pa_one(mysqli $db, string $sql) { $r = $db->query($sql); if (!$r) throw new RuntimeException($db->error.' :: '.$sql); return $r->fetch_row()[0] ?? null; }
function pa_words(string $html): string { return trim((string)preg_replace('/\s+/', ' ', html_entity_decode((string)preg_replace('/<[^>]*>/', ' ', (string)preg_replace('~<(style|script)[^>]*>.*?</\1>~is', ' ', $html)), ENT_QUOTES | ENT_HTML5, 'UTF-8'))); }

/* one admin page in its own process, as a signed-in administrator */
$csrf = 'psacsrf0123456789abcdef012345678';
$operators = (string)json_encode([['id' => 'psa-owner', 'email' => 'psa-owner@example.test', 'password_hash' => password_hash('plan-shop-admin', PASSWORD_BCRYPT, ['cost' => 4]), 'role' => 'admin']], JSON_UNESCAPED_SLASHES);
$harness = sys_get_temp_dir().'/plan_shop_admin_'.getmypid().'.php';
file_put_contents($harness, <<<'PHP'
<?php
$spec = json_decode((string)file_get_contents($argv[1]), true);
foreach ($spec['env'] as $key => $value) putenv($key.'='.$value);
$_SERVER['REQUEST_METHOD'] = $spec['post'] ? 'POST' : 'GET'; $_SERVER['REMOTE_ADDR'] = '127.0.0.1'; $_SERVER['HTTP_HOST'] = 'upward.test';
$_SERVER['SCRIPT_NAME'] = $_SERVER['PHP_SELF'] = $_SERVER['REQUEST_URI'] = '/'.$spec['page'];
$_GET = $spec['get']; $_POST = $spec['post']; $_REQUEST = array_merge($_GET, $_POST); $_FILES = [];
require $spec['root'].'/m/inc/lib.php';
foreach ($spec['session'] as $key => $value) $_SESSION[$key] = $value;
chdir(dirname($spec['root'].'/'.$spec['page']));
require $spec['root'].'/'.$spec['page'];
PHP);
$page = static function (string $path, array $get = [], array $post = []) use ($harness, $operators, $csrf, $refs): string {
    $spec = tempnam(sys_get_temp_dir(), 'psa');
    file_put_contents($spec, json_encode(['root' => dirname(__DIR__), 'page' => $path, 'get' => $get, 'post' => $post ? $post + ['csrf' => $csrf] : [],
        'session' => ['m_admin' => 1, 'm_admin_last_seen' => time(), 'm_admin_authenticated_at' => time(), 'm_admin_operator_id' => 'psa-owner', 'm_admin_role' => 'admin', 'm_admin_email' => 'psa-owner@example.test', 'm_admin_session_version' => 1, 'm_csrf' => $csrf],
        'env' => $refs + ['APP_ENV' => 'test', 'APP_URL' => (string)getenv('APP_URL'), 'APP_SECRET' => (string)getenv('APP_SECRET'), 'ADMIN_OPERATORS_JSON' => $operators]], JSON_UNESCAPED_SLASHES));
    $out = []; exec(escapeshellarg(PHP_BINARY).' -d display_errors=1 '.escapeshellarg($harness).' '.escapeshellarg($spec).' 2>&1', $out);
    @unlink($spec);
    return implode("\n", $out);
};
$clean = static fn(string $html): bool => $html !== '' && !preg_match('/Fatal error|Warning:|Uncaught|Notice:|Deprecated:/', $html);

/* ---------- the stage ---------- */
pa_sql($db, "CREATE TABLE IF NOT EXISTS eshop_products (product_id BIGINT NOT NULL PRIMARY KEY, product_name VARCHAR(190) NOT NULL DEFAULT '', price DECIMAL(10,2) NOT NULL DEFAULT 0, dp DECIMAL(10,2) NOT NULL DEFAULT 0, points DECIMAL(12,4) NOT NULL DEFAULT 0, bv DECIMAL(12,4) NOT NULL DEFAULT 0, qty INT NOT NULL DEFAULT 0, image VARCHAR(190) NOT NULL DEFAULT '', description TEXT, category VARCHAR(120) NOT NULL DEFAULT '', status VARCHAR(10) NOT NULL DEFAULT '1', sku VARCHAR(80) NOT NULL DEFAULT '', is_pack TINYINT NOT NULL DEFAULT 0, pack_pv DECIMAL(12,4) NOT NULL DEFAULT 0, product_type TINYINT NOT NULL DEFAULT 0)");
if (stripos((string)($db->query("SHOW COLUMNS FROM eshop_products LIKE 'product_id'")->fetch_assoc()['Extra'] ?? ''), 'auto_increment') === false) pa_sql($db, 'ALTER TABLE eshop_products MODIFY product_id BIGINT NOT NULL AUTO_INCREMENT');   /* as the live table is: the admin form adds without an id */
$cols = []; $r = $db->query('SHOW COLUMNS FROM eshop_products'); while ($r && ($c = $r->fetch_assoc())) $cols[$c['Field']] = true;
foreach (['dp' => 'DECIMAL(10,2) NOT NULL DEFAULT 0', 'is_pack' => 'TINYINT NOT NULL DEFAULT 0', 'pack_pv' => 'DECIMAL(12,4) NOT NULL DEFAULT 0', 'product_type' => 'TINYINT NOT NULL DEFAULT 0', 'sku' => "VARCHAR(80) NOT NULL DEFAULT ''"] as $col => $def) if (!isset($cols[$col])) pa_sql($db, "ALTER TABLE eshop_products ADD COLUMN {$col} {$def}");
$ids = '909001,909002,909011,909012,909013';
$tidy = static function () use ($db, $ids): void {
    foreach ($db->query("SELECT product_id FROM eshop_products WHERE sku='UPW-PACK-PSA-NEW'")->fetch_all(MYSQLI_ASSOC) as $__new) {   /* the pack this test adds through the admin form */
        $__id = (int)$__new['product_id'];
        foreach (["DELETE FROM m_pack_items WHERE pack_product_id={$__id}", "DELETE FROM m_catalog_publications WHERE product_id={$__id}", "DELETE FROM m_settings WHERE setting_key='pack.{$__id}'", "DELETE FROM m_settings_audit WHERE setting_key IN ('pack.{$__id}','product.{$__id}')", "DELETE FROM eshop_products WHERE product_id={$__id}"] as $sql) $db->query($sql);
    }
    foreach (["DELETE i FROM m_order_items i JOIN m_orders o ON o.id=i.order_id WHERE o.email LIKE '%@planadmin.test'", "DELETE FROM m_orders WHERE email LIKE '%@planadmin.test'", "DELETE FROM m_email_queue WHERE to_email LIKE '%@planadmin.test'",
        "DELETE FROM m_people WHERE person_ref LIKE 'PSAREF-%'", "DELETE FROM m_product_country_prices WHERE product_id IN ({$ids})", "DELETE FROM m_pack_items WHERE pack_product_id IN ({$ids})", "DELETE FROM m_catalog_publications WHERE product_id IN ({$ids})",
        "DELETE FROM m_stock_movements WHERE product_id IN ({$ids})", "DELETE FROM eshop_products WHERE product_id IN ({$ids})", "DELETE FROM m_settings WHERE setting_key LIKE 'pack.9090%' OR setting_key LIKE 'launch.published.upw_pack_psa%'",
        "DELETE FROM m_settings_audit WHERE setting_key LIKE 'pack.9090%' OR setting_key LIKE 'product.9090%' OR setting_key LIKE 'launch.published.upw_pack_psa%'"] as $sql) $db->query($sql);
};
$keepCountry = $db->query("SELECT sales_rate,commission_rate,enabled,brand_partner_program FROM m_countries WHERE country_code='NG'")->fetch_assoc();
$keepSettings = $db->query("SELECT setting_key,value_json,updated_by FROM m_settings WHERE setting_key LIKE 'pricing.%' OR setting_key LIKE 'plan.%' OR setting_key LIKE 'launch.%'")->fetch_all(MYSQLI_ASSOC);
/* the deploy step also stocks and publishes the real line when it is in this database: put back as it was */
$keepProducts = $db->query('SELECT product_id,qty,status FROM eshop_products')->fetch_all(MYSQLI_ASSOC);
$keepPublications = $db->query('SELECT product_id,publication_status FROM m_catalog_publications')->fetch_all(MYSQLI_ASSOC);
$lastMove = (int)pa_one($db, 'SELECT COALESCE(MAX(id),0) FROM m_stock_movements');
register_shutdown_function(static function () use ($db, $tidy, $keepCountry, $keepSettings, $keepProducts, $keepPublications, $lastMove, $harness): void {
    $tidy(); @unlink($harness);
    $db->query("UPDATE m_countries SET sales_rate={$keepCountry['sales_rate']},commission_rate={$keepCountry['commission_rate']},enabled={$keepCountry['enabled']},brand_partner_program={$keepCountry['brand_partner_program']} WHERE country_code='NG'");
    $db->query("DELETE FROM m_settings WHERE setting_key LIKE 'pricing.%' OR setting_key LIKE 'plan.%' OR setting_key LIKE 'launch.%'");
    foreach ($keepSettings as $row) $db->query("REPLACE INTO m_settings (setting_key,value_json,updated_by) VALUES ('".implode("','", array_map([$db, 'real_escape_string'], array_map('strval', $row)))."')");
    foreach ($keepProducts as $row) $db->query('UPDATE eshop_products SET qty='.(int)$row['qty'].",status='".$db->real_escape_string((string)$row['status'])."' WHERE product_id=".(int)$row['product_id']);
    $known = implode(',', array_map('intval', array_column($keepPublications, 'product_id'))) ?: '0';
    $db->query("DELETE FROM m_catalog_publications WHERE product_id NOT IN ({$known})");
    foreach ($keepPublications as $row) $db->query("UPDATE m_catalog_publications SET publication_status='".$db->real_escape_string((string)$row['publication_status'])."' WHERE product_id=".(int)$row['product_id']);
    $db->query("DELETE FROM m_stock_movements WHERE id>{$lastMove} AND operator='launch-setup'");
});
$tidy();
pa_sql($db, "UPDATE m_countries SET sales_rate=1500,commission_rate=1000,enabled=1,brand_partner_program=1 WHERE country_code='NG'");
pa_sql($db, "DELETE FROM m_settings WHERE setting_key LIKE 'pricing.%' OR setting_key LIKE 'plan.%'");
$add = static function (int $id, string $name, float $price, float $dp, float $pv, int $isPack, array $holds, string $sku, string $status = '1') use ($db): void {
    pa_sql($db, "INSERT INTO eshop_products (product_id,product_name,price,dp,points,bv,qty,image,description,category,status,sku,is_pack,pack_pv,product_type) VALUES ({$id},'{$name}',{$price},{$dp},{$pv},{$pv},".($isPack ? 0 : 400).",'','Label text','capsules','{$status}','{$sku}',{$isPack},".($isPack ? $pv : 0).",{$isPack})");
    foreach ($holds as $b) pa_sql($db, "INSERT INTO m_pack_items (pack_product_id,product_id,qty) VALUES ({$id},{$b},1)");
    if ($status !== '1') return;
    $row = $db->query("SELECT * FROM eshop_products WHERE product_id={$id}")->fetch_assoc();
    pa_sql($db, "INSERT INTO m_catalog_publications (product_id,publication_status,approved_price,approved_points,approved_bv,approved_stock,product_sha256,published_by,published_at) VALUES ({$id},'published',{$price},{$pv},{$pv},".(int)$row['qty'].",'".catalog_product_digest($row)."','psa',NOW())");
};
$add(909001, 'PSA Bottle One', 39.99, 25, 25, 0, [], 'PSA-1'); $add(909002, 'PSA Bottle Two', 39.99, 25, 25, 0, [], 'PSA-2');
$add(909011, 'PSA Duo Pack', 79.98, 50, 50, 1, [909001, 909002], 'PSA-PACK-2');
$add(909012, 'PSA Program Pack', 39.99, 25, 25, 1, [909001], 'UPW-PACK-PSA-1', '0'); $add(909013, 'PSA Every Pack', 79.98, 50, 50, 1, [909001, 909002], 'UPW-PACK-PSA-2', '0');
pa_sql($db, "INSERT INTO m_settings (setting_key,value_json,updated_by) VALUES ('pack.909012','{\"where\":\"program\",\"first_only\":true}','psa')");
foreach (['OLD', 'NEW'] as $tag) pa_sql($db, "INSERT INTO m_people (person_ref,account_kind,legacy_distributor_id,canonical_email,email_sha256,display_name,status,source_record_sha256) VALUES ('PSAREF-{$tag}','distributor','PSA-{$tag}','".strtolower($tag)."@planadmin.test','".hash('sha256', 'psa'.$tag)."','PSA {$tag}','active','".hash('sha256', 'psar'.$tag)."')");
pa_sql($db, "INSERT INTO m_orders (ref,email,user_id,status,payment_status,total) VALUES ('PSA-OLD-1','old@planadmin.test','PSA-OLD','paid','captured',60)");
pa_sql($db, 'INSERT INTO m_order_items (order_id,product_id,name,qty,price,is_pack) VALUES ('.(int)$db->insert_id.",909011,'pack',1,60,1)");
settings_all(true); countries_all(false, true); catalog_publications(true);
$status = static fn(int $id): string => (string)(pa_one($db, "SELECT publication_status FROM m_catalog_publications WHERE product_id={$id}") ?? 'none');
$rule = static function (int $id): array { settings_all(true); return pack_rule(['product_id' => $id]); };

/* ---------- Admin > Products ---------- */
$html = $page('m/admin/products.php', ['id' => 909011]);
pa('the pack page has its own form for where the pack is sold', $clean($html) && str_contains($html, 'value="pack_rule"') && substr_count($html, 'name="pack_where"') === 1, pa_words($html));
$html = $page('m/admin/products.php', ['id' => 909011], ['act' => 'pack_rule', 'product_id' => 909011, 'pack_where' => 'program', 'pack_first_only' => '1']);
pa('saving the pack rule keeps the pack on sale and lists the change under Price history', $clean($html) && $rule(909011) === ['where' => 'program', 'first_only' => true] && $status(909011) === 'published' && str_contains(pa_words($html), 'Pack rule: Only where the Brand Partner program runs, first pack only'), pa_words($html));
$html = $page('m/admin/products.php', ['id' => 909011], ['act' => 'pack_rule', 'product_id' => 909011, 'pack_where' => 'program', 'pack_first_only' => '1']);
pa('saving the same rule again says nothing changed', str_contains(pa_words($html), 'Nothing changed.'), pa_words($html));
$html = $page('m/admin/products.php', ['id' => 909001], ['act' => 'pack_rule', 'product_id' => 909001, 'pack_where' => 'retail']);
pa('a bottle has no pack rule', str_contains(pa_words($html), 'Only an activation or upgrade pack has this rule.') && (int)pa_one($db, "SELECT COUNT(*) FROM m_settings WHERE setting_key='pack.909001'") === 0);
$page('m/admin/products.php', ['id' => 909011], ['act' => 'pack_rule', 'product_id' => 909011, 'pack_where' => 'all']);
pa('and the rule can be lifted', $rule(909011) === ['where' => 'all', 'first_only' => false]);
pa_sql($db, 'UPDATE eshop_products SET bv=15, points=15 WHERE product_id=909002'); pa_sql($db, "UPDATE m_catalog_publications SET publication_status='draft' WHERE product_id=909002");
$html = $page('m/admin/products.php', ['id' => 909002], ['act' => 'publish', 'product_id' => 909002]);
pa('a bottle with 15 points is not published: every bottle carries 25', str_contains(pa_words($html), 'Every bottle carries 25 points') && $status(909002) === 'draft', pa_words($html));
pa_sql($db, 'UPDATE eshop_products SET bv=25, points=25 WHERE product_id=909002');
$page('m/admin/products.php', ['id' => 909002], ['act' => 'publish', 'product_id' => 909002]);
pa('with 25 it is', $status(909002) === 'published');
$row = $db->query('SELECT * FROM eshop_products WHERE product_id=909011')->fetch_assoc(); catalog_publications(true); pack_items(909011, true);
pa('a two-bottle pack must carry 50 points; one sold only in retail countries is left alone', plan_points_problem($row) === '' && str_contains(plan_points_problem(['pack_pv' => 60] + $row), 'carries 50 points'), plan_points_problem(['pack_pv' => 60] + $row));
/* a pack on sale in retail countries with its own points cannot be moved to Nigeria by its rule alone */
pa_sql($db, "UPDATE eshop_products SET pack_pv=60 WHERE product_id=909011");
$page('m/admin/products.php', ['id' => 909011], ['act' => 'pack_rule', 'product_id' => 909011, 'pack_where' => 'retail']);
$html = $page('m/admin/products.php', ['id' => 909011], ['act' => 'pack_rule', 'product_id' => 909011, 'pack_where' => 'program']);
pa('a pack on sale with the wrong points is not moved to a program country by its rule', $rule(909011)['where'] === 'retail' && str_contains(pa_words($html), 'carries 50 points'), pa_words($html));
pa_sql($db, "UPDATE eshop_products SET pack_pv=50 WHERE product_id=909011");
$page('m/admin/products.php', ['id' => 909011], ['act' => 'pack_rule', 'product_id' => 909011, 'pack_where' => 'all']);
$html = $page('m/admin/products.php', ['id' => 909001], ['act' => 'country_prices', 'product_id' => 909001, 'cp' => ['NG' => ['retail' => '54000', 'member' => '44000']]]);
pa('a Nigerian partner price under 45,000 naira is refused on the page, and nothing is saved', (int)pa_one($db, 'SELECT COUNT(*) FROM m_product_country_prices WHERE product_id=909001') === 0 && $clean($html), pa_words($html));
$page('m/admin/products.php', ['id' => 909001], ['act' => 'country_prices', 'product_id' => 909001, 'cp' => ['NG' => ['retail' => '54000', 'member' => '45000']]]);
pa('45,000 and 54,000 are saved as $30 and $36', array_map('floatval', $db->query("SELECT member_usd,retail_usd FROM m_product_country_prices WHERE product_id=909001 AND country_code='NG'")->fetch_row() ?: []) === [30.0, 36.0]);

/* ---------- Admin > Pricing ---------- */
$html = $page('m/admin/pricing.php');
pa('the Pricing page shows the lowest bottle price and the offers switch', $clean($html) && str_contains($html, 'name="plan_bottle_floor_usd"') && str_contains($html, 'name="plan_retail_offers"'), pa_words($html));

/* ---------- Admin > Order entry ---------- */
$html = $page('m/admin/order-entry.php');
pa('order entry lists a bottle at its US price and its Nigerian customer and partner prices', $clean($html) && preg_match('/PSA Bottle One[^<]*39\.99, or in Nigeria [^<]*54,000[^<]*\(partner [^<]*45,000/', html_entity_decode($html)) === 1, (string)(preg_match('/<option[^>]*>PSA Bottle One.*?<\/option>/s', $html, $m) ? $m[0] : 'no option'));
$enter = static fn(array $post): string => pa_words($page('m/admin/order-entry.php', [], $post + ['name' => 'PSA Person', 'email' => 'walkin@planadmin.test', 'qty' => '1', 'country_code' => 'NG']));
$page('m/admin/products.php', ['id' => 909011], ['act' => 'pack_rule', 'product_id' => 909011, 'pack_where' => 'program', 'pack_first_only' => '1']);
$orders = static fn(): int => (int)pa_one($db, "SELECT COUNT(*) FROM m_orders WHERE email LIKE '%@planadmin.test'");
$was = $orders();
$said = [$enter(['product_id' => 909011]), $enter(['product_id' => 909011, 'member_id' => 'PSA-OLD']), $enter(['product_id' => 909011, 'member_id' => 'PSA-NEW', 'country_code' => 'US'])];
pa('office entry refuses a pack to someone who is not a partner, a second first pack, and a program pack in the US', str_contains($said[0], 'Enter their member ID') && str_contains($said[1], 'first pack only') && str_contains($said[2], 'is not sold in') && $orders() === $was, (string)json_encode($said));
$said = $enter(['product_id' => 909011, 'member_id' => 'psa-new']);   /* typed in lower case: the ID on file is the one used */
$made = $db->query("SELECT o.subtotal,i.line_bv,i.is_pack FROM m_orders o JOIN m_order_items i ON i.order_id=o.id WHERE BINARY o.user_id='PSA-NEW'")->fetch_assoc() ?: [];
pa('and enters a new partner\'s first pack at 90,000 naira and 50 points', $orders() === $was + 1 && (float)($made['subtotal'] ?? 0) === 90000.0 && (float)($made['line_bv'] ?? 0) === 50.0 && (int)($made['is_pack'] ?? 0) === 1, $said.' '.json_encode($made));
$said = $enter(['product_id' => 909011, 'member_id' => 'PSA-NEW']);
pa('a second one is refused while the first waits to be paid', str_contains($said, 'waiting for payment') && $orders() === $was + 1, $said);

/* ---------- putting the program packs on sale ---------- */
$deploy = static function () use ($refs): string { foreach ($refs as $k => $v) putenv($k.'='.$v); return (string)shell_exec(escapeshellarg(PHP_BINARY).' '.escapeshellarg(dirname(__DIR__).'/bin/launch-prepare.php').' 2>&1'); };
$out = $deploy();
pa('the deploy step publishes a pack of every country, and leaves a program pack for the scheduler', $status(909013) === 'published' && $status(909012) === 'none' && !str_contains($out, 'stopped without finishing'), $out.' '.$status(909013).' '.$status(909012));
/* a pack the owner has just added, with the same kind of SKU, for the program countries: a draft until Publish is pressed */
$addHtml = $page('m/admin/products.php', [], ['act' => 'add', 'product_name' => 'PSA Family Pack', 'price' => '79.98', 'dp' => '50', 'points' => '50', 'bv' => '50', 'sku' => 'UPW-PACK-PSA-NEW', 'category' => 'capsules', 'description' => 'Two bottles', 'is_pack' => '1', 'pack_pv' => '60', 'product_type' => '1', 'pack_qty' => ['909001' => '1', '909002' => '1'], 'pack_where' => 'program']);
$added = (int)pa_one($db, "SELECT product_id FROM eshop_products WHERE sku='UPW-PACK-PSA-NEW'");
settings_all(true); $log = []; $job = require dirname(__DIR__).'/m/cron.d/48-program-packs.php'; $job($log);
pa('the job puts the program pack on sale', $status(909012) === 'published' && (string)pa_one($db, 'SELECT status FROM eshop_products WHERE product_id=909012') === '1', implode(' ', $log));
pa('a pack the owner has only added stays a draft through the job: Publish puts it on sale, and checks its points', $added > 0 && $rule($added)['where'] === 'program' && $status($added) === 'draft' && (string)pa_one($db, "SELECT status FROM eshop_products WHERE product_id={$added}") === '0', $added.' '.$status($added).' '.pa_words($addHtml));
pa_sql($db, "UPDATE m_catalog_publications SET publication_status='retired' WHERE product_id=909012"); settings_all(true); $job($log);
pa('once only: a program pack the owner takes off sale stays off', $status(909012) === 'retired');

/* ---------- stockists ---------- */
catalog_publications(true); settings_all(true);
$ng = country_get('NG'); $us = country_get('US');
$listed = array_map(static fn($p) => (int)$p['product_id'], stockist_purchasable_products($ng));
pa('a stockist in Nigeria can order bottles and no pack', in_array(909001, $listed, true) && !array_intersect([909011, 909012, 909013], $listed));
pa('in a retail country a stockist keeps the packs sold there', stockist_may_hold($db->query('SELECT * FROM eshop_products WHERE product_id=909013')->fetch_assoc(), $us) && !stockist_may_hold($db->query('SELECT * FROM eshop_products WHERE product_id=909011')->fetch_assoc(), $us));

echo $failures === 0 ? "\nPLAN SHOP ADMIN PASS ({$passes})\n" : "\nPLAN SHOP ADMIN FAIL ({$failures})\n";
exit($failures === 0 ? 0 : 1);
