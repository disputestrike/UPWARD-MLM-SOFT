<?php
declare(strict_types=1);

/*
 * Migration 20261217_098 (the Reward Plan's shop) against a real MySQL, on the nine bottles and three packs as they stand
 * today: 25 points on every bottle, $30 and $36 in Nigeria without lowering any price, the two new packs, where each pack
 * is sold, partner percents at 0, the customer Smartship percent and every US price untouched, products on sale still on
 * sale, and nothing more on a second run. Everything runs inside one transaction that is rolled back.
 */
putenv('APP_ENV=test');
if ((string)getenv('APP_URL') === '') putenv('APP_URL=http://upward.test');
require_once __DIR__.'/../m/admin/inc.php';
require_once __DIR__.'/../m/inc/packs.php';

$db = db();
if (!$db) { fwrite(STDERR, "FAIL - integration database unavailable\n"); exit(1); }
$failures = 0;
function pm_check(string $name, bool $ok, string $detail = ''): void { global $failures; echo ($ok ? 'PASS' : 'FAIL')." - {$name}".(!$ok && $detail !== '' ? " [{$detail}]" : '')."\n"; if (!$ok) $failures++; }
function pm_sql(mysqli $db, string $sql): void { if (!$db->query($sql)) throw new RuntimeException('fixture failed: '.$db->error.' :: '.$sql); }
function pm_rows(mysqli $db, string $sql): array { $r = $db->query($sql); if (!$r) throw new RuntimeException($db->error.' :: '.$sql); return $r->fetch_all(MYSQLI_ASSOC); }
if (!function_exists('migration_table_exists')) {
    function migration_table_exists(mysqli $db, string $table): bool { $q = $db->query("SHOW TABLES LIKE '".$db->real_escape_string($table)."'"); return $q && $q->num_rows > 0; }
}
if (!function_exists('migration_column_exists')) {
    function migration_column_exists(mysqli $db, string $table, string $column): bool { $q = $db->query("SHOW COLUMNS FROM `".$db->real_escape_string($table)."` LIKE '".$db->real_escape_string($column)."'"); return $q && $q->num_rows > 0; }
}
if (!function_exists('migration_exec')) {
    function migration_exec(mysqli $db, string $sql): void { if (!$db->query($sql)) throw new RuntimeException('Migration statement failed: '.$db->error); }
}

pm_sql($db, "CREATE TABLE IF NOT EXISTS eshop_products (product_id BIGINT NOT NULL PRIMARY KEY, product_name VARCHAR(190) NOT NULL DEFAULT '', price DECIMAL(10,2) NOT NULL DEFAULT 0, dp DECIMAL(10,2) NOT NULL DEFAULT 0, points DECIMAL(12,4) NOT NULL DEFAULT 0, bv DECIMAL(12,4) NOT NULL DEFAULT 0, qty INT NOT NULL DEFAULT 0, image VARCHAR(190) NOT NULL DEFAULT '', description TEXT, category VARCHAR(80) NOT NULL DEFAULT '', status VARCHAR(24) NOT NULL DEFAULT '0', sku VARCHAR(80) NOT NULL DEFAULT '', is_pack TINYINT NOT NULL DEFAULT 0, pack_pv DECIMAL(12,4) NOT NULL DEFAULT 0, product_type TINYINT NOT NULL DEFAULT 0)");
$cols = []; $r = $db->query('SHOW COLUMNS FROM eshop_products'); while ($r && ($c = $r->fetch_assoc())) $cols[$c['Field']] = true;
foreach (['dp' => 'DECIMAL(10,2) NOT NULL DEFAULT 0', 'is_pack' => 'TINYINT NOT NULL DEFAULT 0', 'pack_pv' => 'DECIMAL(12,4) NOT NULL DEFAULT 0', 'product_type' => 'TINYINT NOT NULL DEFAULT 0', 'sku' => "VARCHAR(80) NOT NULL DEFAULT ''"] as $col => $def) if (!isset($cols[$col])) pm_sql($db, "ALTER TABLE eshop_products ADD COLUMN {$col} {$def}");
$migration = require __DIR__.'/../database/migrations/20261217_098_reward_plan_shop.php';

/* sku => [retail, member, points, bv, Nigerian retail, Nigerian member] as they are today; null = not set */
$line = [
    'UPW-CELLIFEIQ-60' => [39.99, 25.00, 25, 25, 30.00, null], 'UPW-CARDIOFLOW-60' => [39.99, 25.00, 25, 25, 30.00, null], 'UPW-PRESSBALANCE-60' => [39.99, 25.00, 25, 25, 30.00, null],
    'UPW-GLUCOSEMAX-60' => [39.99, 25.00, 25, 25, 'NULL', 31.00], 'UPW-PRIMEMAX-60' => [39.99, 25.00, 25, 25, 30.00, null], 'UPW-UROBALANCE-60' => [39.99, 25.00, 25, 25, null, null],
    'UPW-MAXDETOX-60' => [34.99, 25.19, 0, 15, 35.78, null], 'UPW-ONFIRE-60' => [49.99, 40.00, 0, 30, 69.90, 45.25], 'UPW-THRIVE-60' => [49.99, 40.00, 0, 40, 79.90, 55.23],
];
$db->begin_transaction();
try {
    pm_sql($db, 'DELETE FROM m_pack_items');
    pm_sql($db, 'UPDATE eshop_products SET is_pack=0 WHERE is_pack=1');
    pm_sql($db, "UPDATE eshop_products SET sku=CONCAT('PMT-OLD-',product_id) WHERE sku LIKE 'UPW-%'");
    pm_sql($db, "DELETE FROM m_settings WHERE setting_key LIKE 'pricing.%' OR setting_key LIKE 'pack.%'");
    pm_sql($db, "INSERT INTO m_settings (setting_key,value_json,updated_by) VALUES ('pricing.online_discount_percent','5','pmt'),('pricing.customer_smartship_discount_percent','10','pmt')");
    $ids = []; $id = 9709100;
    $publish = static function (int $pid, string $status = 'published', string $sha = '') use ($db): void {
        $row = $db->query("SELECT * FROM eshop_products WHERE product_id={$pid}")->fetch_assoc(); $sha = $sha !== '' ? $sha : catalog_product_digest($row);
        pm_sql($db, "INSERT INTO m_catalog_publications (product_id,publication_status,approved_price,approved_points,approved_bv,approved_stock,product_sha256,published_by,published_at) VALUES ({$pid},'{$status}',".(float)$row['price'].','.(float)$row['points'].','.(float)$row['bv'].",500,'{$sha}','pmt',NOW())");
    };
    foreach ($line as $sku => [$price, $dp, $points, $bv, $ngRetail, $ngMember]) {
        $ids[$sku] = ++$id;
        pm_sql($db, "INSERT INTO eshop_products (product_id,product_name,price,dp,points,bv,qty,image,description,category,status,sku,is_pack,pack_pv,product_type) VALUES ({$id},'".ucfirst(strtolower(explode('-', $sku)[1]))."',{$price},{$dp},{$points},{$bv},500,'bottle.jpg','A bottle','9','1','{$sku}',0,0,0)");
        if ($ngRetail !== null) pm_sql($db, "INSERT INTO m_product_country_prices (product_id,country_code,retail_usd,member_usd,updated_by) VALUES ({$id},'NG',{$ngRetail},".($ngMember ?? 'NULL').",'pmt')");
    }
    foreach (['UPW-PACK-STARTER' => [50, 2], 'UPW-PACK-STANDARD' => [100, 4], 'UPW-PACK-PREMIUM' => [150, 6]] as $sku => [$pv, $n]) {
        $ids[$sku] = ++$id;
        pm_sql($db, "INSERT INTO eshop_products (product_id,product_name,price,dp,points,bv,qty,image,description,category,status,sku,is_pack,pack_pv,product_type) VALUES ({$id},'Pack {$n}',".(39.99 * $n).",".(25 * $n).",{$pv},{$pv},0,'','A pack','Packs','1','{$sku}',1,{$pv},1)");
        foreach (array_slice(array_values(array_diff_key($ids, array_flip(['UPW-MAXDETOX-60', 'UPW-ONFIRE-60', 'UPW-THRIVE-60']))), 0, $n) as $bottle) pm_sql($db, "INSERT INTO m_pack_items (pack_product_id,product_id,qty) VALUES ({$id},{$bottle},1)");
    }
    foreach ($ids as $sku => $pid) if ($sku !== 'UPW-THRIVE-60' && $sku !== 'UPW-ONFIRE-60') $publish($pid);
    $publish($ids['UPW-ONFIRE-60'], 'retired');                          /* taken off sale by a person */
    $publish($ids['UPW-THRIVE-60'], 'published', str_repeat('0', 64));   /* edited since it was approved: waits for a person */
    $idList = implode(',', $ids);
    $usBefore = pm_rows($db, "SELECT product_id,product_name,price,dp,status,is_pack,pack_pv,qty FROM eshop_products WHERE product_id IN ({$idList}) ORDER BY product_id");
    $oldContents = pm_rows($db, 'SELECT pack_product_id,product_id,qty FROM m_pack_items ORDER BY pack_product_id,product_id');

    $migration['up']($db);

    $row = static fn(string $sku): array => $db->query("SELECT * FROM eshop_products WHERE sku='{$sku}'")->fetch_assoc() ?: [];
    $ng = static function (string $sku) use ($db, $row): array { $r = $db->query("SELECT retail_usd,member_usd FROM m_product_country_prices WHERE country_code='NG' AND product_id=".(int)$row($sku)['product_id'])->fetch_row(); return $r ? array_map(static fn($v) => $v === null ? null : round((float)$v, 2), $r) : []; };
    $pub = static fn(string $sku): array => $db->query('SELECT * FROM m_catalog_publications WHERE product_id='.(int)$row($sku)['product_id'])->fetch_assoc() ?: [];

    $off = []; foreach (array_keys($line) as $sku) { $r = $row($sku); if ((float)$r['points'] !== 25.0 || (float)$r['bv'] !== 25.0) $off[] = $sku; }
    pm_check('every bottle of the line carries 25 points', $off === [], implode(',', $off));
    pm_check('no US price, member price, name, status or stock changed on any bottle or pack', pm_rows($db, "SELECT product_id,product_name,price,dp,status,is_pack,pack_pv,qty FROM eshop_products WHERE product_id IN ({$idList}) ORDER BY product_id") === $usBefore);
    pm_check('Nigeria: the six launch bottles and MaxDetox are $36 and $30, one with no Nigerian price before included', $ng('UPW-CELLIFEIQ-60') === [36.0, 30.0] && $ng('UPW-PRIMEMAX-60') === [36.0, 30.0] && $ng('UPW-UROBALANCE-60') === [36.0, 30.0] && $ng('UPW-MAXDETOX-60') === [36.0, 30.0], (string)json_encode([$ng('UPW-CELLIFEIQ-60'), $ng('UPW-UROBALANCE-60'), $ng('UPW-MAXDETOX-60')]));
    pm_check('Nigeria: a launch bottle with a partner price but no customer price gets $36, not the US price, and keeps its partner price', $ng('UPW-GLUCOSEMAX-60') === [36.0, 31.0], (string)json_encode($ng('UPW-GLUCOSEMAX-60')));
    pm_check('Nigeria: OnFire and Thrive keep their higher prices', $ng('UPW-ONFIRE-60') === [69.9, 45.25] && $ng('UPW-THRIVE-60') === [79.9, 55.23]);
    $still = []; foreach (['UPW-CELLIFEIQ-60', 'UPW-MAXDETOX-60', 'UPW-PACK-STARTER', 'UPW-PACK-PREMIUM'] as $sku) if ((string)($pub($sku)['publication_status'] ?? '') !== 'published' || !hash_equals((string)$pub($sku)['product_sha256'], catalog_product_digest($row($sku)))) $still[] = $sku;
    pm_check('what was on sale is still on sale, MaxDetox with its new points included', $still === [], implode(',', $still));
    pm_check('a product someone took off sale stays off, and one edited since its approval still waits for a person', (string)$pub('UPW-ONFIRE-60')['publication_status'] === 'retired' && (string)$pub('UPW-THRIVE-60')['product_sha256'] === str_repeat('0', 64));
    $starter = $row('UPW-PACK-STARTER-1'); $personal = $row('UPW-PACK-PERSONAL-2');
    $holds = static fn(array $pack): array => array_map(static fn($r) => (int)$r['product_id'].'x'.(int)$r['qty'], pm_rows($db, 'SELECT product_id,qty FROM m_pack_items WHERE pack_product_id='.(int)($pack['product_id'] ?? 0).' ORDER BY product_id'));
    pm_check('the 1-bottle Starter: CardioFlow, 25 points, a draft until the next deploy publishes it', $starter && $starter['product_name'] === 'Starter Pack' && (float)$starter['pack_pv'] === 25.0 && (float)$starter['bv'] === 25.0 && (int)$starter['is_pack'] === 1 && (int)$starter['product_type'] === 1 && (string)$starter['status'] === '0' && $holds($starter) === [$ids['UPW-CARDIOFLOW-60'].'x1'], (string)json_encode([$starter['product_name'] ?? '', $holds($starter)]));
    pm_check('the Personal Pack: CardioFlow and PressBalance, 50 points', $personal && $personal['product_name'] === 'Personal Pack' && (float)$personal['pack_pv'] === 50.0 && $holds($personal) === [$ids['UPW-CARDIOFLOW-60'].'x1', $ids['UPW-PRESSBALANCE-60'].'x1']);
    settings_all(true);
    pm_check('Starter and Personal: Nigeria only, first pack only', pack_rule($starter) === ['where' => 'program', 'first_only' => true] && pack_rule($personal) === ['where' => 'program', 'first_only' => true]);
    pm_check('the 2-bottle Starter sold today: retail countries only; Standard and Premium everywhere', pack_rule($row('UPW-PACK-STARTER'))['where'] === 'retail' && pack_rule($row('UPW-PACK-STANDARD')) === ['where' => 'all', 'first_only' => false] && pack_rule($row('UPW-PACK-PREMIUM')) === ['where' => 'all', 'first_only' => false]);
    $oldIds = implode(',', [$ids['UPW-PACK-STARTER'], $ids['UPW-PACK-STANDARD'], $ids['UPW-PACK-PREMIUM']]);
    pm_check('the contents of the packs already sold do not change', pm_rows($db, "SELECT pack_product_id,product_id,qty FROM m_pack_items WHERE pack_product_id IN ({$oldIds}) ORDER BY pack_product_id,product_id") === $oldContents);
    pm_check('a partner percent that had been saved is 0; the customer Smartship percent is not touched', pricing_discount_percent('member_online') === 0.0 && setting('pricing.customer_smartship_discount_percent', null) == 10, (string)json_encode(setting('pricing.customer_smartship_discount_percent', null)));
    pm_check('each change is in the price history', (int)$db->query("SELECT COUNT(*) FROM m_settings_audit WHERE changed_by='reward-plan-2026-12-17'")->fetch_row()[0] >= 3 + 7 + 1 + 3);

    /* the owner changes things, then the migration runs again */
    pm_sql($db, "UPDATE m_settings SET value_json='{\"where\":\"all\",\"first_only\":false}' WHERE setting_key='pack.".(int)$personal['product_id']."'");
    pm_sql($db, "UPDATE m_product_country_prices SET retail_usd=40, member_usd=33 WHERE country_code='NG' AND product_id=".$ids['UPW-CELLIFEIQ-60']);
    $count = static fn(): array => [(int)$db->query('SELECT COUNT(*) FROM eshop_products')->fetch_row()[0], (int)$db->query('SELECT COUNT(*) FROM m_pack_items')->fetch_row()[0], (int)$db->query("SELECT COUNT(*) FROM m_settings_audit WHERE changed_by='reward-plan-2026-12-17'")->fetch_row()[0]];
    $before = $count();
    $migration['up']($db); settings_all(true);
    pm_check('a second run adds nothing, writes no history and keeps what the owner has changed since', $count() === $before && pack_rule($personal)['where'] === 'all' && $ng('UPW-CELLIFEIQ-60') === [40.0, 33.0], (string)json_encode([$before, $count()]));

    /* a catalogue without PressBalance: the Personal Pack takes the next launch bottle; with one bottle left it is not made, and says so */
    $fresh = static function () use ($db): void {
        pm_sql($db, "DELETE i FROM m_pack_items i JOIN eshop_products p ON p.product_id=i.pack_product_id WHERE p.sku IN ('UPW-PACK-STARTER-1','UPW-PACK-PERSONAL-2')");
        pm_sql($db, "DELETE FROM eshop_products WHERE sku IN ('UPW-PACK-STARTER-1','UPW-PACK-PERSONAL-2')"); pm_sql($db, "DELETE FROM m_settings WHERE setting_key LIKE 'pack.%'");
    };
    $fresh(); pm_sql($db, "UPDATE eshop_products SET sku='PMT-GONE-1' WHERE sku='UPW-PRESSBALANCE-60'");
    $migration['up']($db); settings_all(true); $personal = $row('UPW-PACK-PERSONAL-2');
    pm_check('without PressBalance the Personal Pack holds CardioFlow and the next launch bottle', $personal && (float)$personal['pack_pv'] === 50.0 && $holds($personal) === [$ids['UPW-CARDIOFLOW-60'].'x1', $ids['UPW-GLUCOSEMAX-60'].'x1'], implode(',', $holds($personal)));
    $fresh(); pm_sql($db, "UPDATE eshop_products SET sku=CONCAT('PMT-GONE-',product_id) WHERE sku IN ('UPW-CARDIOFLOW-60','UPW-GLUCOSEMAX-60','UPW-CELLIFEIQ-60','UPW-UROBALANCE-60')");
    ob_start(); $migration['up']($db); $said = (string)ob_get_clean(); settings_all(true);
    pm_check('with one launch bottle left only the Starter is made, the deploy log says why, and the 2-bottle Starter still leaves Nigeria', (bool)$row('UPW-PACK-STARTER-1') && !$row('UPW-PACK-PERSONAL-2') && str_contains($said, 'WARNING: the Personal Pack was not made') && pack_rule($row('UPW-PACK-STARTER'))['where'] === 'retail', $said);
} finally {
    $db->rollback();
    settings_all(true);
}
echo $failures === 0 ? "\nPLAN SHOP MIGRATION PASS\n" : "\nPLAN SHOP MIGRATION FAIL ({$failures})\n";
exit($failures === 0 ? 0 : 1);
