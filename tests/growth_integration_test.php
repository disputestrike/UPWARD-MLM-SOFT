<?php
declare(strict_types=1);

/*
 * Growth numbers (real MySQL): the figures Admin > Growth numbers shows, the saved cost to win a customer,
 * who may open the page, and the next-order saving line on the thank-you page.
 * Creates every fixture it needs and removes it afterwards.
 */
putenv('APP_ENV=test');
putenv('APP_URL=http://upward.test');
putenv('APP_SECRET=growth-ci-secret-at-least-32-characters-long');
foreach (['GROWTH_CAC_USD', 'SUBSCRIPTIONS_ENABLED'] as $n) putenv($n);
require_once __DIR__.'/../m/inc/orders.php';
require_once __DIR__.'/../m/inc/offers.php';
require_once __DIR__.'/../m/admin/inc.php';
require_once __DIR__.'/../m/inc/growth.php';

$db = db();
if (!$db) { fwrite(STDERR, "FAIL - integration database unavailable\n"); exit(1); }
$failures = 0;
function gr_check(string $name, bool $condition): void
{
    global $failures;
    echo ($condition ? 'PASS' : 'FAIL')." - {$name}\n";
    if (!$condition) $failures++;
}
function gr_sql(mysqli $db, string $sql): void { if (!$db->query($sql)) throw new RuntimeException('fixture failed: '.$db->error.' :: '.$sql); }

/* ---------- the value and the page's door ---------- */
$seed = require __DIR__.'/../database/seed/ops.php';
$registered = false; foreach (ops_values() as $v) if ($v[0] === 'GROWTH_CAC_USD') $registered = true;
gr_check('the cost to win a customer is an owner value and starts blank', $registered && array_key_exists('GROWTH_CAC_USD', $seed['values']) && $seed['values']['GROWTH_CAC_USD'] === '');
$nav = a_nav_sections();
gr_check('Growth numbers sits under Marketing in the admin nav', isset($nav['Marketing']['Growth numbers']) && $nav['Marketing']['Growth numbers'][0] === '/m/admin/growth.php');
gr_check('marketing, finance and admin may open it; support may not',
    admin_operator_route_allowed('growth.php', 'marketing') && admin_operator_route_allowed('growth.php', 'finance') && admin_operator_route_allowed('growth.php', 'admin') && !admin_operator_route_allowed('growth.php', 'support'));

/* ---------- the numbers, proven against fixtures ---------- */
$db->query("DELETE FROM m_order_items WHERE order_id IN (SELECT id FROM m_orders WHERE ref LIKE 'GRW-TEST-%')");
$db->query("DELETE FROM m_orders WHERE ref LIKE 'GRW-TEST-%'");
$before = growth_numbers('all');
gr_check('the numbers read without error', isset($before['orders'], $before['customers'], $before['revenue'], $before['repeat'], $before['ltv'], $before['ceiling'], $before['who'], $before['months']));
/* two buyers: one buys twice (captured), one once; a fourth order is unpaid and must not count */
gr_sql($db, "INSERT INTO m_orders (ref,email,name,status,payment_status,total,amount_captured,sales_rate,currency,paid_at,created_at,price_channel) VALUES
  ('GRW-TEST-1','grow-one@example.test','Grow One','paid','captured',30,30,1,'USD',NOW(),NOW(),'retail'),
  ('GRW-TEST-2','grow-one@example.test','Grow One','paid','captured',60,60,1,'USD',NOW(),NOW(),'retail'),
  ('GRW-TEST-3','grow-two@example.test','Grow Two','paid','captured',30,30,1,'USD',NOW(),NOW(),'customer_smartship'),
  ('GRW-TEST-4','grow-three@example.test','Grow Three','pending','pending',30,0,1,'USD',NULL,NOW(),'retail')");
$db->query("UPDATE m_orders SET is_subscription=1 WHERE ref='GRW-TEST-3'");
$after = growth_numbers('all');
gr_check('three captured orders are counted and the unpaid one is not', $after['orders'] === $before['orders'] + 3);
gr_check('two buyers are two customers', $after['customers'] === $before['customers'] + 2);
gr_check('the buyer who came back counts as a repeat buyer', $after['repeat'] === $before['repeat'] + 1);
gr_check('revenue is the money captured', abs($after['revenue'] - ($before['revenue'] + 120)) < 0.005);
gr_check('the Smartship order is counted', $after['sub_orders'] === $before['sub_orders'] + 1);
gr_check('average order value and revenue per customer follow from those', abs($after['aov'] - $after['revenue'] / $after['orders']) < 0.005 && abs($after['ltv'] - $after['revenue'] / $after['customers']) < 0.005 && abs($after['ceiling'] - $after['ltv'] / 3) < 0.005);
$custRow = null; foreach ($after['who'] as $w) if ($w['who'] === 'customer') $custRow = $w;
gr_check('the fixture orders are customer orders, not partner orders', $custRow !== null && (int)$custRow['n'] >= 3);
$ninety = growth_numbers('90d');
gr_check('the last-90-days view includes orders placed today', $ninety['orders'] >= 3);

/* ---------- the ratio and the verdict ---------- */
$sample = ['ltv' => 180.0, 'aov' => 45.0];
$blank = growth_verdict($sample, 0.0);
$good = growth_verdict($sample, 50.0);
$watch = growth_verdict($sample, 75.0);
$bad = growth_verdict($sample, 100.0);
gr_check('no cost means no ratio and a prompt to enter one', $blank['ratio'] === null && $blank['payback'] === null && str_starts_with($blank['verdict'][0], 'Enter'));
gr_check('3:1 and above is healthy, 2 to 3 is watch, under 2 is stop', abs($good['ratio'] - 3.6) < 0.01 && str_starts_with($good['verdict'][0], 'Healthy') && str_starts_with($watch['verdict'][0], 'Watch') && str_starts_with($bad['verdict'][0], 'Stop'));
gr_check('payback is the orders needed to earn the cost back', $good['payback'] === 2 && $bad['payback'] === 3);
ops_save($db, 'GROWTH_CAC_USD', '24.50', 'growth-test', 'rehearsal');
gr_check('the saved cost is read back as a number', abs(growth_cac() - 24.5) < 0.001 && ops_value('GROWTH_CAC_USD') === '24.50');
ops_save($db, 'GROWTH_CAC_USD', '', 'growth-test', 'rehearsal');
gr_check('clearing it leaves the ratio blank again', growth_cac() === 0.0);

/* ---------- the thank-you page: the next-order saving under "Complete your routine" ---------- */
$hasCatalogue = (bool)$db->query("SHOW TABLES LIKE 'eshop_products'")->num_rows;
if ($hasCatalogue) {
$db->query('DELETE FROM eshop_products WHERE product_id IN (900601,900602,900603)');
gr_sql($db, "INSERT INTO eshop_products (product_id,product_name,price,dp,points,bv,qty,image,description,category,status,sku,is_pack,pack_pv,product_type) VALUES
  (900601,'Growth Bottle One',30,25,25,25,50,'','Growth test bottle','capsules','1','GRW-900601',0,0,0),
  (900602,'Growth Bottle Two',30,25,25,25,50,'','Growth test bottle','capsules','1','GRW-900602',0,0,0),
  (900603,'Growth Bottle Three',30,25,25,25,50,'','Growth test bottle','capsules','1','GRW-900603',0,0,0)");
if (function_exists('catalog_publications')) catalog_publications(true);
}
$oid = (int)a_scalar("SELECT id FROM m_orders WHERE ref='GRW-TEST-1'");
$pid = 900601;
if ($oid && $pid && $hasCatalogue) gr_sql($db, "INSERT INTO m_order_items (order_id,product_id,name,qty,price,is_sub,is_pack) VALUES ({$oid},{$pid},'Fixture bottle',1,30,0,0)");
$html = $oid ? render_post_purchase(['id' => $oid]) : '';
$line = routine_line();
if ($hasCatalogue) {
gr_check('the block renders for a real order with a bottle in it', $oid > 0 && str_contains($html, 'Complete your routine') && str_contains($html, 'pcard'));
gr_check('it states the routine saving when tiers are on', $line !== '' && str_contains($html, 'offer-save') && str_contains($html, esc($line)));
gr_check('Smartship is only mentioned when it is switched on', subscriptions_enabled() || !str_contains($html, 'Smartship'));
} else {
gr_check('the saving line is built even without a catalogue table (the block itself is checked by the crawl on the demo database)', $line !== '' && $html === '' && str_contains((string)file_get_contents(__DIR__.'/../m/inc/offers.php'), 'offer-save'));
}

/* ---------- clean up ---------- */
$db->query("DELETE FROM m_order_items WHERE order_id IN (SELECT id FROM m_orders WHERE ref LIKE 'GRW-TEST-%')");
$db->query("DELETE FROM m_orders WHERE ref LIKE 'GRW-TEST-%'");
$db->query("DELETE FROM m_settings_audit WHERE setting_key='ops.growth_cac_usd' AND changed_by='growth-test'");
if ($hasCatalogue) { $db->query('DELETE FROM eshop_products WHERE product_id IN (900601,900602,900603)'); if (function_exists('catalog_publications')) catalog_publications(true); }

echo $failures === 0 ? "\nGROWTH PASS\n" : "\n{$failures} GROWTH FAILURE(S)\n";
exit($failures === 0 ? 0 : 1);
