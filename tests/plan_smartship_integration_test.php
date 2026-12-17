<?php
declare(strict_types=1);
/*
 * Smartship under the Reward Plan (m/inc/plan_smartship.php), through the real create, renewal, retry and reminder code:
 * every 28 days where the program runs, charged Tuesday to Saturday with the last try in before the Monday close, nobody
 * charged more than their reminder said, the day a renewal was first due, the counter on the Business Center home page, and
 * a retail country left as it was.
 */
putenv('APP_ENV=test'); putenv('APP_SECRET=plan-smartship-test-secret-at-least-32-characters'); putenv('APP_URL=https://upward.test');
putenv('CHECKOUT_ENABLED=1'); putenv('SUBSCRIPTIONS_ENABLED=1'); putenv('PARTNER_PROGRAM_ENABLED=1'); putenv('CURRENCY=USD'); putenv('COMMISSION_RATE=1');
/* made-up values, as in smartship_integration_test.php; Paystack itself is replayed below */
putenv('SUBSCRIPTION_APPROVAL_REF=test-smartship-approval'); putenv('SUBSCRIPTION_PRICING_APPROVAL_REF=test-smartship-pricing');
putenv('PAYSTACK_SECRET_KEY=sk_test_smartship_integration_0001'); putenv('PAYSTACK_PUBLIC_KEY=pk_test_smartship_integration_0001');
$_SERVER['REMOTE_ADDR'] = '127.0.0.1'; $_SERVER['HTTP_HOST'] = 'upward.test'; $_SERVER['REQUEST_URI'] = '/';

foreach (['orders', 'payments', 'paystack', 'bank_transfer', 'smartship', 'person_auth', 'backoffice'] as $file) require_once __DIR__.'/../m/inc/'.$file.'.php';

$failures = 0; $passes = 0;
function ps_ok(string $label, bool $ok, string $detail = ''): void { global $failures, $passes; echo ($ok ? 'PASS - ' : 'FAIL - ').$label.($ok || $detail === '' ? '' : ' ['.$detail.']')."\n"; $ok ? $passes++ : $failures++; }
function ps_run(mysqli $db, string $sql): void { if (!$db->query($sql)) { fwrite(STDERR, 'FAIL - fixture: '.$db->error.' :: '.substr($sql, 0, 200)."\n"); exit(1); } }
function ps_one(mysqli $db, string $sql) { $r = $db->query($sql); $row = $r ? $r->fetch_row() : null; return $row ? $row[0] : null; }
$db = db();
if (!$db) { fwrite(STDERR, "FAIL - integration database unavailable\n"); exit(1); }

/* ---------- the stage, put back at the end ---------- */
$ng0 = $db->query("SELECT sales_rate,commission_rate,shipping_flat_local,free_shipping_threshold_local,vat_rate,enabled,brand_partner_program FROM m_countries WHERE country_code='NG'")->fetch_assoc();
$mine = "setting_key LIKE 'smartship.%' OR setting_key LIKE 'pricing.%' OR setting_key LIKE 'plan.%' OR setting_key LIKE 'payments.%'";
$settings0 = $db->query("SELECT setting_key,value_json,updated_by FROM m_settings WHERE {$mine}")->fetch_all(MYSQLI_ASSOC);
$zones0 = $db->query('SELECT id,active FROM m_shipping_zones')->fetch_all(MYSQLI_ASSOC);
$tidy = static function () use ($db): void {
    $subs = "(SELECT id FROM m_subscriptions WHERE email LIKE '%@planship.test')";
    foreach (["DELETE FROM m_subscription_items WHERE subscription_id IN {$subs}", "DELETE FROM m_smartship_runs WHERE subscription_id IN {$subs}",
        "DELETE FROM m_smartship_notices WHERE email LIKE '%@planship.test'", "DELETE FROM m_smartship_audit WHERE subscription_id IN {$subs}",
        "DELETE FROM m_subscriptions WHERE email LIKE '%@planship.test'", "DELETE i FROM m_order_items i JOIN m_orders o ON o.id=i.order_id WHERE o.email LIKE '%@planship.test'",
        "DELETE FROM m_payment_intents WHERE order_ref IN (SELECT ref FROM m_orders WHERE email LIKE '%@planship.test')", "DELETE FROM m_bank_transfer_orders WHERE email LIKE '%@planship.test'",
        'DELETE FROM m_inventory_reservations WHERE product_id IN (926001,926002)', "DELETE FROM m_orders WHERE email LIKE '%@planship.test'", "DELETE FROM m_payment_authorizations WHERE email LIKE '%@planship.test'",
        "DELETE FROM m_email_queue WHERE to_email LIKE '%@planship.test'", "DELETE FROM m_member_profiles WHERE member_id LIKE 'PSH-%'",
        "DELETE FROM m_people WHERE person_ref LIKE 'PSHREF-%'", "DELETE FROM m_bank_accounts WHERE created_by='planship'",
        'DELETE FROM m_catalog_publications WHERE product_id IN (926001,926002)', 'DELETE FROM eshop_products WHERE product_id IN (926001,926002)'] as $sql) @$db->query($sql);
};
register_shutdown_function(static function () use ($db, $tidy, $ng0, $settings0, $zones0, $mine): void {
    $tidy();
    $set = []; foreach ($ng0 as $k => $v) $set[] = $k.'='.($v === null ? 'NULL' : (float)$v);
    $db->query('UPDATE m_countries SET '.implode(',', $set)." WHERE country_code='NG'");
    $db->query("DELETE FROM m_settings WHERE {$mine}");
    foreach ($settings0 as $r) $db->query("INSERT INTO m_settings (setting_key,value_json,updated_by) VALUES ('".$db->real_escape_string($r['setting_key'])."','".$db->real_escape_string($r['value_json'])."','".$db->real_escape_string((string)$r['updated_by'])."')");
    foreach ($zones0 as $z) $db->query('UPDATE m_shipping_zones SET active='.(int)$z['active'].' WHERE id='.(int)$z['id']);
});
$tidy();
$ngSet = static function (string $set) use ($db): void { ps_run($db, "UPDATE m_countries SET {$set} WHERE country_code='NG'"); countries_all(false, true); };
ps_run($db, 'UPDATE m_shipping_zones SET active=0');
$ngSet('sales_rate=1500,commission_rate=1000,shipping_flat_local=3000,free_shipping_threshold_local=0,vat_rate=7.5,enabled=1,brand_partner_program=1');
ps_run($db, "CREATE TABLE IF NOT EXISTS eshop_products (product_id INT NOT NULL PRIMARY KEY,product_name VARCHAR(190) NOT NULL DEFAULT '',price DECIMAL(14,2) NOT NULL DEFAULT 0,dp DECIMAL(14,2) NOT NULL DEFAULT 0,points DECIMAL(14,4) NOT NULL DEFAULT 0,bv DECIMAL(14,4) NOT NULL DEFAULT 0,qty INT NOT NULL DEFAULT 0,status VARCHAR(20) NOT NULL DEFAULT '1',sku VARCHAR(80) NOT NULL DEFAULT '',category VARCHAR(80) NOT NULL DEFAULT '',description TEXT NULL,image VARCHAR(255) NOT NULL DEFAULT '',is_pack TINYINT NOT NULL DEFAULT 0,pack_pv DECIMAL(14,4) NOT NULL DEFAULT 0)");
$cols = []; $r = $db->query('SHOW COLUMNS FROM eshop_products'); while ($c = $r->fetch_assoc()) $cols[$c['Field']] = true;
foreach ([926001 => 'Ship One', 926002 => 'Ship Two'] as $id => $name) {
    $row = array_intersect_key(['product_id' => $id, 'product_name' => $name, 'price' => 36, 'dp' => 30, 'points' => 25, 'bv' => 25, 'qty' => 500, 'status' => '1', 'sku' => 'PSH-'.$id, 'category' => 'capsules', 'description' => 'Smartship fixture', 'image' => '', 'is_pack' => 0, 'pack_pv' => 0], $cols);
    ps_run($db, 'INSERT INTO eshop_products (`'.implode('`,`', array_keys($row)).'`) VALUES ('.implode(',', array_map(static fn($v) => "'".$db->real_escape_string((string)$v)."'", $row)).')');
    $row = $db->query("SELECT * FROM eshop_products WHERE product_id={$id}")->fetch_assoc();
    ps_run($db, "INSERT INTO m_catalog_publications (product_id,publication_status,approved_price,approved_points,approved_bv,approved_stock,product_sha256,published_by,published_at) VALUES ({$id},'published',36,25,25,500,'".catalog_product_digest($row)."','planship',NOW())");
}
ps_run($db, "DELETE FROM m_settings WHERE {$mine}");
foreach (['pricing.customer_smartship_discount_percent' => 10, 'payments.paystack_enabled' => true, 'payments.paystack_currencies' => ['NGN'], 'payments.bank_transfer_enabled' => true] as $k => $v) setting_save($db, $k, $v, 'planship', 'plan smartship fixture');
ps_run($db, "INSERT INTO m_bank_accounts (country_code,currency,bank_name,account_name,account_number,bank_code,instructions,status,sort_order,created_by,approved_by,approved_at) VALUES ('NG','NGN','Ship Bank','Upward International LLC','0123456789','058','','active',1,'planship','planship-2',NOW())");
foreach (['CARD', 'FAIL', 'HOLD', 'OLD', 'BANK', 'CUST', 'SKIP'] as $tag) {
    $email = strtolower($tag).'@planship.test';
    if ($tag !== 'CUST') {
        ps_run($db, "INSERT INTO m_people (person_ref,account_kind,legacy_distributor_id,canonical_email,email_sha256,display_name,status,source_record_sha256) VALUES ('PSHREF-{$tag}','distributor','PSH-{$tag}','{$email}','".hash('sha256', $email)."','Ship {$tag}','active','".hash('sha256', 'psh'.$tag)."')");
        ps_run($db, "INSERT INTO m_member_profiles (member_id,country_code) VALUES ('PSH-{$tag}','NG')");
    }
    ps_run($db, "INSERT INTO m_payment_authorizations (provider,email,user_id,authorization_code,signature,last4,exp_month,exp_year,currency,reusable,status,last_used_at) VALUES ('paystack','{$email}','PSH-{$tag}','AUTH_planship','SIG_planship','4081','12','2030','NGN',1,'active',NOW())");
}
settings_all(true); countries_all(false, true); catalog_publications(true);

/* Paystack, replayed (no network) */
$GLOBALS['psh_mode'] = 'ok'; $GLOBALS['psh_charged'] = []; $GLOBALS['psh_tx'] = 9260000 + random_int(1, 9000) * 10;
paystack_http_set(static function (string $method, string $url, array $headers, ?string $body): array {
    $in = $body === null ? [] : (json_decode($body, true) ?: []);
    $GLOBALS['psh_charged'][] = (int)($in['amount'] ?? 0);
    $ok = $GLOBALS['psh_mode'] !== 'fail';
    $data = ['id' => ++$GLOBALS['psh_tx'], 'domain' => 'test', 'status' => $ok ? 'success' : 'failed', 'reference' => (string)($in['reference'] ?? ''), 'amount' => (int)($in['amount'] ?? 0), 'currency' => 'NGN',
        'paid_at' => gmdate('Y-m-d\TH:i:s.000\Z'), 'channel' => 'card', 'gateway_response' => $ok ? 'Approved' : 'Insufficient funds', 'customer' => ['email' => (string)($in['email'] ?? '')]];
    if ($ok) $data['authorization'] = ['authorization_code' => 'AUTH_planship', 'last4' => '4081', 'exp_month' => '12', 'exp_year' => '2030', 'channel' => 'card', 'card_type' => 'visa', 'bank' => 'TEST BANK', 'reusable' => true, 'signature' => 'SIG_planship'];
    return ['status' => 200, 'body' => json_encode(['status' => true, 'message' => 'Charge attempted', 'data' => $data])];
});

$ng = country_get('NG'); $us = country_get('US');
$sub = static fn(int $id): array => $db->query("SELECT * FROM m_subscriptions WHERE id={$id}")->fetch_assoc() ?: [];
$owner = static fn(string $tag): array => $tag === 'CUST' ? ['owner_kind' => 'customer', 'user_id' => 'PSH-CUST', 'email' => 'cust@planship.test', 'name' => 'Ship CUST']
    : ['owner_kind' => 'partner', 'person_ref' => 'PSHREF-'.$tag, 'member_id' => 'PSH-'.$tag, 'user_id' => 'PSH-'.$tag, 'email' => strtolower($tag).'@planship.test', 'name' => 'Ship '.$tag];
$start = static function (string $tag, string $date, string $pay = 'paystack', int $qty = 1) use ($db, $owner): int {
    $made = smartship_create($db, $owner($tag), [['product_id' => 926001, 'qty' => $qty]], $pay, $date, ['name' => 'Ship '.$tag, 'phone' => '08030000000', 'address' => '1 Marina', 'country_code' => 'NG']);
    if (empty($made['ok'])) ps_ok('a Smartship starts for '.$tag, false, (string)($made['message'] ?? ''));
    return (int)($made['id'] ?? 0);
};
$next = static fn(int $id): string => substr((string)$sub($id)['next_run_at'], 0, 10);
$plus = static fn(string $date, int $days): string => date('Y-m-d', strtotime($date.' '.($days < 0 ? '-' : '+').abs($days).' days'));
$weekday = static fn(string $date): string => date('D', strtotime($date));
$on = static function (int $weekday, int $weeks = 1): string {   /* 1 = Monday ... 7 = Sunday, at least that many weeks ahead */
    $ts = strtotime('today +'.$weeks.' weeks'); while ((int)date('N', $ts) !== $weekday) $ts = strtotime('+1 day', $ts);
    return date('Y-m-d', $ts);
};
$lastMail = static fn(string $tag): string => (string)ps_one($db, "SELECT html FROM m_email_queue WHERE flow='account_smartship_notice' AND to_email='".strtolower($tag)."@planship.test' ORDER BY id DESC LIMIT 1");

/* ---------- 1. the rhythm ---------- */
ps_ok('28 days where the program runs, 30 in a retail country', smartship_interval_days($ng) === 28 && smartship_interval_days($us) === 30);
ps_ok('tries on day 0, 1 and 2 where the program runs; day 0, 2 and 4 elsewhere', smartship_retry_days($ng) === [0, 1, 2] && smartship_retry_days($us) === [0, 2, 4] && smartship_retry_days() === [0, 2, 4]);
$kind = static fn(string $cc, bool $partner): array => ['country_code' => $cc, 'owner_kind' => $partner ? 'partner' : 'customer', 'person_ref' => $partner ? 'PSHREF-CARD' : '', 'member_id' => $partner ? 'PSH-CARD' : '', 'user_id' => $partner ? 'PSH-CARD' : 'PSH-CUST', 'interval_days' => 0];
ps_ok('a partner has one rhythm, a Nigerian customer 28, 56 or 84 days, a US customer 30, 60 or 90', smartship_interval_choices($kind('NG', true)) === [28] && smartship_interval_choices($kind('NG', false)) === [28, 56, 84] && smartship_interval_choices($kind('US', false)) === [30, 60, 90]);
ps_ok('a rhythm from before the plan becomes the nearest one', array_map('plan_smartship_rhythm', [30, 60, 90, 28, 56, 7]) === [28, 56, 84, 28, 56, 28]);
/* A year for every start weekday and every day the payment can land on: some order is always inside the 28 days before each
   Monday close, so a partner's points never lapse. */
$missed = []; $badDay = [];
foreach (range(0, 6) as $startDay) foreach ([0, 1, 2] as $landsOn) {
    $first = $plus('2027-01-04', $startDay);   /* 4 January 2027 is a Monday */
    $paid = [$first]; $due = plan_smartship_day($plus($first, 28), $ng);
    while ($due < '2028-02-15') {
        if (!in_array($weekday($due), ['Tue', 'Wed', 'Thu', 'Fri', 'Sat'], true)) $badDay[] = $due;
        $paid[] = $plus($due, $landsOn);
        $due = plan_smartship_day($plus($due, 28), $ng);   /* from the day it was due, as smartship_advance() does */
    }
    $close = $plus($first, (8 - (int)date('N', strtotime($first))) % 7);
    for ($week = 0; $week < 52; $week++, $close = $plus($close, 7)) {
        $from = $plus($close, -27);   /* the close day and the 27 before it */
        if (!array_filter($paid, static fn($day) => $day >= $from && $day <= $close)) $missed[] = $weekday($first).'+'.$landsOn.' '.$close;
    }
}
ps_ok('over a year, from any start day and on any try, no Monday close is missed', $missed === [], count($missed).': '.implode(', ', array_slice($missed, 0, 6)));
ps_ok('and no renewal is set for a Sunday or a Monday', $badDay === [], implode(', ', array_slice($badDay, 0, 5)));
ps_ok('a retail country keeps any weekday', plan_smartship_day('2027-01-04', $us) === '2027-01-04' && plan_smartship_day('2027-01-10', $us) === '2027-01-10' && plan_smartship_day('2027-01-04', $ng) === '2027-01-02' && plan_smartship_day('2027-01-10', $ng) === '2027-01-09');

/* ---------- 2. start, renew, skip, change the date ---------- */
$wed = $on(3); $card = $start('CARD', $wed);
ps_ok('a partner starts on a Wednesday: every 28 days, 45,000 naira a bottle', $next($card) === $wed && (int)$sub($card)['interval_days'] === 28 && (float)smartship_build_totals($db, $sub($card))['items'][0]['price'] === 45000.0);
$run = smartship_run_one($db, $card, $wed.' 08:00:00');
ps_ok('it renews, and the next one is 28 days on', ($run['code'] ?? '') === 'renewed' && $next($card) === $plus($wed, 28), json_encode($run).' '.$next($card));
ps_ok('the run keeps the day it was due', (string)ps_one($db, "SELECT due_date FROM m_smartship_runs WHERE subscription_id={$card} ORDER BY id DESC LIMIT 1") === $wed);
$mon = $on(1, 2); $said = smartship_change_date($db, $card, $owner('CARD'), $mon);
ps_ok('a partner who picks a Monday gets the Saturday before, and is told', $next($card) === $plus($mon, -2) && str_contains((string)$said['message'], 'charged on the Saturday before'), $said['message'].' '.$next($card));
smartship_change_date($db, $card, $owner('CARD'), date('Y-m-d'));
ps_ok('today stays today, whatever the weekday', $next($card) === date('Y-m-d'));
smartship_change_date($db, $card, $owner('CARD'), $wed); $skipped = smartship_skip_next($db, $card, $owner('CARD'));
ps_ok('a skip moves one delivery, 28 days, and tells a partner that points count for 28 days', $next($card) === $plus($wed, 28) && str_contains((string)$skipped['message'], 'Your points count for 28 days'), (string)$skipped['message']);
$said = smartship_change_interval($db, $card, $owner('CARD'), 56);
ps_ok('a partner cannot stretch it to 56 days', empty($said['ok']) && (int)$sub($card)['interval_days'] === 28);
$cust = $start('CUST', $wed); $said = smartship_change_interval($db, $cust, $owner('CUST'), 56); $skipped = smartship_skip_next($db, $cust, $owner('CUST'));
ps_ok('a customer can, and a skip says nothing to them about points', !empty($said['ok']) && (int)$sub($cust)['interval_days'] === 56 && $next($cust) === $plus($wed, 56) && !str_contains((string)$skipped['message'], 'points'), json_encode($said).' '.$next($cust));
ps_ok('the customer pays 54,000 naira a bottle: no Smartship discount in Nigeria', (float)smartship_build_totals($db, $sub($cust))['items'][0]['price'] === 54000.0);

/* ---------- 3. a payment that fails ---------- */
$sat = $on(6); $fail = $start('FAIL', $sat); $GLOBALS['psh_mode'] = 'fail';
$tries = [smartship_run_one($db, $fail, $sat.' 08:00:00')]; $days = [$next($fail)];
$tries[] = smartship_run_one($db, $fail, $days[0].' 08:00:00'); $days[] = $next($fail);
ps_ok('a Saturday payment that fails is tried on Sunday and Monday, before the close', $days === [$plus($sat, 1), $plus($sat, 2)] && $weekday($days[1]) === 'Mon', implode(',', $days).' '.json_encode($tries));
$GLOBALS['psh_mode'] = 'ok'; $run = smartship_run_one($db, $fail, $days[1].' 08:00:00');
ps_ok('paid on the last try, the next one is 28 days from the Saturday it was due', ($run['code'] ?? '') === 'renewed' && $next($fail) === $plus($sat, 28), json_encode($run).' '.$next($fail));
ps_ok('all three tries keep the Saturday as the day it was due', array_column($db->query("SELECT due_date FROM m_smartship_runs WHERE subscription_id={$fail}")->fetch_all(MYSQLI_ASSOC), 'due_date') === [$sat, $sat, $sat]);

/* ---------- 4. the reminder and its price ---------- */
$hold = $start('HOLD', $wed); $remind = $plus($wed, -7).' 09:00:00';
$sent = smartship_send_notices($db, $remind);
$quoted = static fn(int $id): float => (float)ps_one($db, "SELECT quoted_total FROM m_smartship_notices WHERE subscription_id={$id} ORDER BY id DESC LIMIT 1");
$total = (float)smartship_build_totals($db, $sub($hold))['total'];
ps_ok('the reminder goes out 7 days ahead and keeps the total it named', $sent >= 1 && abs($quoted($hold) - $total) < 0.005 && $total === 51375.0, $sent.' '.$quoted($hold).' '.$total);
$ngSet('sales_rate=1600');
$charges = count($GLOBALS['psh_charged']); $run = smartship_run_one($db, $hold, $wed.' 08:00:00'); $week = $plus($wed, 7);
ps_ok('the naira price went up since: nothing is charged, a new reminder names the old and the new price, and it waits 7 days', ($run['code'] ?? '') === 'held_for_notice' && count($GLOBALS['psh_charged']) === $charges && $next($hold) === $week && str_contains($lastMail('HOLD'), 'changes from') && $quoted($hold) > $total, json_encode($run).' '.$next($hold).' '.$quoted($hold));
smartship_send_notices($db, $wed.' 10:00:00');
$run = smartship_run_one($db, $hold, $week.' 08:00:00');
ps_ok('then it is charged the total of the second reminder, and there is no third', ($run['code'] ?? '') === 'renewed' && end($GLOBALS['psh_charged']) === (int)round($quoted($hold) * 100) && (int)ps_one($db, "SELECT COUNT(*) FROM m_smartship_notices WHERE subscription_id={$hold}") === 2, json_encode($run));
ps_ok('its due day is still the first one: the plan\'s 7 days for a late payment count from there', (string)ps_one($db, "SELECT due_date FROM m_smartship_runs WHERE subscription_id={$hold} ORDER BY id DESC LIMIT 1") === $wed && $next($hold) === $plus($week, 28));
$ngSet('sales_rate=1500');
$cheaper = $start('HOLD', $wed); smartship_send_notices($db, $remind); $ngSet('vat_rate=5');
$run = smartship_run_one($db, $cheaper, $wed.' 08:00:00');
ps_ok('a lower total is charged at once', ($run['code'] ?? '') === 'renewed' && (int)end($GLOBALS['psh_charged']) === 5025000, json_encode($run).' '.end($GLOBALS['psh_charged']));
$ngSet('vat_rate=7.5');
$more = $start('HOLD', $wed); smartship_send_notices($db, $remind); smartship_change_items($db, $more, $owner('HOLD'), [['product_id' => 926001, 'qty' => 2]]);
$run = smartship_run_one($db, $more, $wed.' 08:00:00');
ps_ok('a bottle the partner adds after the reminder does not hold the renewal', ($run['code'] ?? '') === 'renewed', json_encode($run));

/* ---------- 5. a Smartship from before the plan ---------- */
$old = $start('OLD', $wed); ps_run($db, "UPDATE m_subscriptions SET interval_days=30 WHERE id={$old}");
smartship_send_notices($db, $remind);
ps_ok('a 30-day Smartship moves to 28 days with its next reminder, which says so; that renewal keeps its date', (int)$sub($old)['interval_days'] === 28 && $next($old) === $wed && str_contains($lastMail('OLD'), 'every 28 days instead of every 30'), $sub($old)['interval_days'].' '.$next($old));
ps_ok('the reminder for one already on 28 days does not say that', $lastMail('HOLD') !== '' && !str_contains($lastMail('HOLD'), 'instead of every'));

/* ---------- 6. the counter on the Business Center home page ---------- */
$person = static fn(string $tag): array => ['person_ref' => 'PSHREF-'.$tag, 'legacy_distributor_id' => 'PSH-'.$tag, 'canonical_email' => strtolower($tag).'@planship.test'];
$now = $plus($wed, -5).' 12:00:00';
$state = static fn(string $tag): string => plan_smartship_counter($db, $person($tag), $now)['state'];
$cardOf = static fn(string $tag): string => plan_smartship_card($db, $person($tag));
$c = plan_smartship_counter($db, $person('OLD'), $now);
ps_ok('active: days to the next one, the bottles, points, total and card', $c['state'] === 'active' && $c['days'] === 5 && $c['lines'] === ['Ship One x 1'] && $c['points'] === 25.0 && str_contains($c['total'], '51,375') && str_contains($c['payment'], '4081'), json_encode($c));
ps_ok('its card says the days and where to manage it', str_contains($cardOf('OLD'), 'to your next Smartship') && str_contains($cardOf('OLD'), '#sub-'.$old));
ps_ok('none: what one and two bottles bring', $state('SKIP') === 'none' && str_contains($cardOf('SKIP'), 'Set up Smartship'));
$bank = $start('BANK', $wed, 'bank_transfer'); $run = smartship_run_one($db, $bank, $wed.' 08:00:00'); $ref = (string)($run['order_ref'] ?? '');
$c = plan_smartship_counter($db, $person('BANK'), $now);
ps_ok('a transfer that is only reserved reads as waiting, never as paid', ($run['code'] ?? '') === 'renewed' && $c['state'] === 'unpaid' && $c['order_ref'] === $ref && str_contains($cardOf('BANK'), 'Waiting for your transfer'), json_encode($run).json_encode($c));
ps_run($db, "UPDATE m_orders SET status='cancelled' WHERE ref='{$ref}'");
ps_ok('when it runs out unpaid, the partner is told and can order', $state('BANK') === 'missed' && str_contains($cardOf('BANK'), 'Last delivery not paid'));
ps_run($db, "INSERT INTO m_orders (ref,email,user_id,status,payment_status,total,created_at) VALUES ('PSH-AFTER-1','bank@planship.test','PSH-BANK','paid','captured',30,NOW() + INTERVAL 1 MINUTE)");
ps_ok('a paid order since then clears it', $state('BANK') === 'active');
ps_run($db, "DELETE FROM m_orders WHERE ref='PSH-AFTER-1'"); ps_run($db, "UPDATE m_orders SET status='paid',payment_status='captured' WHERE ref='{$ref}'");
ps_ok('so does the transfer once it is confirmed', $state('BANK') === 'active');
ps_run($db, "UPDATE m_subscriptions SET failure_count=1 WHERE id={$old}");
ps_ok('a failed payment says when it is tried again', $state('OLD') === 'retry' && str_contains($cardOf('OLD'), 'We try again on'));
smartship_pause($db, $old, $owner('OLD'), 'test');
ps_ok('paused is paused', $state('OLD') === 'paused' && str_contains($cardOf('OLD'), 'Resume Smartship'));
ps_ok('the cards have no em dash', !str_contains($cardOf('OLD').$cardOf('BANK').$cardOf('SKIP').$cardOf('HOLD'), "\u{2014}"));
ps_run($db, "UPDATE m_member_profiles SET country_code='US' WHERE member_id='PSH-SKIP'");
ps_ok('a partner in a retail country has no Smartship card and no Smartship link in the menu', $cardOf('SKIP') === '' && !str_contains(backoffice_nav('home', $person('SKIP')), '/m/subscription.php') && str_contains(backoffice_nav('home', $person('OLD')), '/m/subscription.php'));

/* ---------- 7. the terms ---------- */
$text = smartship_terms_text(45000, 'NGN', 28, 'paystack', $wed, plan_smartship_day_text($ng));
ps_ok('the terms name 28 days and the Saturday rule in Nigeria; a retail country\'s have no such line', str_contains($text, '28 days') && str_contains($text, 'charged on the Saturday before') && plan_smartship_day_text($us) === '' && !str_contains(smartship_terms_text(30, 'USD', 30, 'paypal', $wed), 'Saturday'), $text);
$firstNg = smartship_first_renewal($ng);
ps_ok('the first renewal of a Smartship that starts today is 26 to 28 days on, Tuesday to Saturday; 30 in a retail country', $firstNg <= $plus(date('Y-m-d'), 28) && $firstNg >= $plus(date('Y-m-d'), 26) && in_array($weekday($firstNg), ['Tue', 'Wed', 'Thu', 'Fri', 'Sat'], true) && smartship_first_renewal($us) === $plus(date('Y-m-d'), 30));
paystack_http_set(null);

/* ---------- 8. the migration, the job and a counter that cannot load ---------- */
if (!function_exists('migration_table_exists')) {
    function migration_table_exists(mysqli $db, string $table): bool { $q = $db->query("SHOW TABLES LIKE '".$db->real_escape_string($table)."'"); return $q && $q->num_rows > 0; }
}
if (!function_exists('migration_column_exists')) {
    function migration_column_exists(mysqli $db, string $table, string $column): bool { $q = $db->query("SHOW COLUMNS FROM `".$db->real_escape_string($table)."` LIKE '".$db->real_escape_string($column)."'"); return $q && $q->num_rows > 0; }
}
if (!function_exists('migration_exec')) {
    function migration_exec(mysqli $db, string $sql): void { if (!$db->query($sql)) throw new RuntimeException('Migration statement failed: '.$db->error); }
}
$migration = require __DIR__.'/../database/migrations/20261217_099_smartship_plan.php';
$shape = static fn(): string => json_encode([$db->query('SHOW COLUMNS FROM m_smartship_runs')->fetch_all(), $db->query('SHOW COLUMNS FROM m_smartship_notices')->fetch_all()]);
$before = $shape(); $again = ''; try { $migration['up']($db); } catch (Throwable $error) { $again = $error->getMessage(); }
ps_ok('migration 099 is safe to run again', $again === '' && $shape() === $before && str_contains($before, 'due_date') && str_contains($before, 'quoted_total'), $again);
ps_run($db, "UPDATE m_subscriptions SET status='cancelled' WHERE email LIKE '%@planship.test'");
$held = $start('HOLD', $wed); smartship_send_notices($db, $remind); $ngSet('sales_rate=1600');
$ran = smartship_run_due($db, $wed.' 08:00:00'); $ngSet('sales_rate=1500');   /* other tests may leave due Smartships of their own */
ps_ok('the job counts a renewal that waits for a new reminder as held, not as failed', $ran['held'] === 1 && $next($held) === $week && (string)ps_one($db, "SELECT outcome FROM m_smartship_runs WHERE subscription_id={$held} ORDER BY id DESC LIMIT 1") === 'held', json_encode($ran).' '.$next($held).' '.json_encode(ps_one($db, "SELECT outcome FROM m_smartship_runs WHERE subscription_id={$held} ORDER BY id DESC LIMIT 1")));
ps_run($db, 'ALTER TABLE m_subscriptions RENAME TO m_subscriptions_psh');
$broken = $cardOf('HOLD'); ps_run($db, 'ALTER TABLE m_subscriptions_psh RENAME TO m_subscriptions');
ps_ok('a counter that cannot load says so and the home page stands', str_contains($broken, 'cannot be shown right now'), substr($broken, 0, 200));

echo $failures === 0 ? "\nPLAN SMARTSHIP PASS ({$passes})\n" : "\nPLAN SMARTSHIP FAIL ({$failures})\n";
exit($failures === 0 ? 0 : 1);
