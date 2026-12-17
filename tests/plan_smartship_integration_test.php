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
    $orders = "(SELECT ref FROM m_orders WHERE email LIKE '%@planship.test')";
    $intents = "(SELECT id FROM (SELECT id FROM m_payment_intents WHERE order_ref IN {$orders} OR customer_snapshot LIKE '%@planship.test%') x)";
    $intentRefs = "(SELECT intent_ref FROM (SELECT intent_ref FROM m_payment_intents WHERE order_ref IN {$orders} OR customer_snapshot LIKE '%@planship.test%') x)";
    $events = "(SELECT event_ref FROM (SELECT event_ref FROM m_compensation_events WHERE order_ref IN {$orders} OR purchaser_id LIKE 'PSH-%') x)";
    /* everything a renewal writes, children before parents (a reservation holds its payment intent by a foreign key) */
    foreach (["DELETE FROM m_volume_events WHERE participant_id LIKE 'PSH-%' OR source_participant_id LIKE 'PSH-%' OR source_event_ref IN {$events}",
        "DELETE FROM m_compensation_events WHERE order_ref IN {$orders} OR purchaser_id LIKE 'PSH-%'", "DELETE FROM m_payment_events WHERE provider_order_id IN {$intentRefs}",
        "DELETE FROM m_order_state_events WHERE order_ref IN {$orders}", "DELETE q FROM m_email_queue q JOIN m_orders o ON q.flow='account_ops_alert' AND q.subject LIKE CONCAT('%', o.ref, ':%') WHERE o.email LIKE '%@planship.test'", "DELETE FROM m_events WHERE email LIKE '%@planship.test'", 'DELETE FROM m_stock_movements WHERE product_id IN (926001,926002)',
        "DELETE FROM m_inventory_reservations WHERE product_id IN (926001,926002) OR payment_intent_id IN {$intents}", "DELETE FROM m_payment_intents WHERE id IN {$intents}",
        "DELETE FROM m_subscription_items WHERE subscription_id IN {$subs}", "DELETE FROM m_smartship_runs WHERE subscription_id IN {$subs}",
        "DELETE FROM m_smartship_notices WHERE email LIKE '%@planship.test' OR subscription_id IN {$subs}", "DELETE FROM m_smartship_audit WHERE subscription_id IN {$subs}",
        "DELETE FROM m_subscriptions WHERE email LIKE '%@planship.test'", "DELETE i FROM m_order_items i JOIN m_orders o ON o.id=i.order_id WHERE o.email LIKE '%@planship.test'",
        "DELETE FROM m_bank_transfer_orders WHERE email LIKE '%@planship.test'", "DELETE FROM m_orders WHERE email LIKE '%@planship.test'", "DELETE FROM m_payment_authorizations WHERE email LIKE '%@planship.test'",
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
foreach (['CARD', 'FAIL', 'HOLD', 'OLD', 'BANK', 'CUST', 'SKIP', 'TWIN', 'COPY'] as $tag) {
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
$remindOne = static fn(int $id, string $date = ''): bool => smartship_notify($db, $sub($id), $date !== '' ? $date : $next($id));   /* this test's own Smartship only */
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
$wed2 = $plus($wed, 7);   /* not $wed: that day was charged, and a renewal is never moved back onto a day it was paid */
smartship_change_date($db, $card, $owner('CARD'), $wed2); $skipped = smartship_skip_next($db, $card, $owner('CARD'));
ps_ok('a skip moves one delivery, 28 days, and tells a partner that points count for 28 days', $next($card) === $plus($wed2, 28) && str_contains((string)$skipped['message'], 'Your points count for 28 days'), (string)$skipped['message']);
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
/* the daily job picks the Smartships due 7 days on: checked on a day long gone that no other test's Smartship has */
$pick = $start('HOLD', $wed); ps_run($db, "UPDATE m_subscriptions SET next_run_at='2000-01-05 00:00:00',next_ship='2000-01-05' WHERE id={$pick}");
$sent = smartship_send_notices($db, '1999-12-29 09:00:00');
$picked = (int)ps_one($db, "SELECT COUNT(*) FROM m_smartship_notices WHERE subscription_id={$pick} AND scheduled_date='2000-01-05'");
ps_run($db, "UPDATE m_subscriptions SET status='cancelled' WHERE id={$pick}");
$hold = $start('HOLD', $wed); $remindOne($hold);
$quoted = static fn(int $id): float => (float)ps_one($db, "SELECT quoted_total FROM m_smartship_notices WHERE subscription_id={$id} ORDER BY id DESC LIMIT 1");
$total = (float)smartship_build_totals($db, $sub($hold))['total'];
ps_ok('the reminder goes out 7 days ahead and keeps the total it named', $sent === 1 && $picked === 1 && abs($quoted($hold) - $total) < 0.005 && $total === 51375.0, $sent.' '.$picked.' '.$quoted($hold).' '.$total);
$ngSet('sales_rate=1600');
$charges = count($GLOBALS['psh_charged']); $run = smartship_run_one($db, $hold, $wed.' 08:00:00'); $week = $plus($wed, 7);
ps_ok('the naira price went up since: nothing is charged, a new reminder names the old and the new price, and it waits 7 days', ($run['code'] ?? '') === 'held_for_notice' && count($GLOBALS['psh_charged']) === $charges && $next($hold) === $week && str_contains($lastMail('HOLD'), 'changes from') && $quoted($hold) > $total, json_encode($run).' '.$next($hold).' '.$quoted($hold));
$third = $remindOne($hold, $week);
$run = smartship_run_one($db, $hold, $week.' 08:00:00');
ps_ok('then it is charged the total of the second reminder, and there is no third', ($run['code'] ?? '') === 'renewed' && end($GLOBALS['psh_charged']) === (int)round($quoted($hold) * 100) && !$third && (int)ps_one($db, "SELECT COUNT(*) FROM m_smartship_notices WHERE subscription_id={$hold}") === 2, json_encode($run));
ps_ok('its due day is still the first one: the plan\'s 7 days for a late payment count from there', (string)ps_one($db, "SELECT due_date FROM m_smartship_runs WHERE subscription_id={$hold} ORDER BY id DESC LIMIT 1") === $wed && $next($hold) === $plus($week, 28));
$ngSet('sales_rate=1500');
$cheaper = $start('HOLD', $wed); $remindOne($cheaper); $ngSet('vat_rate=5');
$run = smartship_run_one($db, $cheaper, $wed.' 08:00:00');
ps_ok('a lower total is charged at once', ($run['code'] ?? '') === 'renewed' && (int)end($GLOBALS['psh_charged']) === 5025000, json_encode($run).' '.end($GLOBALS['psh_charged']));
$ngSet('vat_rate=7.5');
$more = $start('HOLD', $wed); $remindOne($more); smartship_change_items($db, $more, $owner('HOLD'), [['product_id' => 926001, 'qty' => 2]]);
$run = smartship_run_one($db, $more, $wed.' 08:00:00');
ps_ok('a bottle the partner adds after the reminder does not hold the renewal', ($run['code'] ?? '') === 'renewed', json_encode($run));

/* ---------- 5. a Smartship from before the plan ---------- */
$old = $start('OLD', $wed); ps_run($db, "UPDATE m_subscriptions SET interval_days=30 WHERE id={$old}");
$remindOne($old);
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
putenv('SUBSCRIPTIONS_ENABLED=0'); $offUnpaid = $cardOf('BANK'); putenv('SUBSCRIPTIONS_ENABLED=1');
ps_ok('with renewals switched off, an order still to pay keeps its own words and its pay button', str_contains($offUnpaid, 'Waiting for your transfer') && str_contains($offUnpaid, 'See how to pay') && !str_contains($offUnpaid, 'renewals are on hold'), strip_tags($offUnpaid));
ps_run($db, "UPDATE m_orders SET status='cancelled' WHERE ref='{$ref}'");
ps_ok('when it runs out unpaid, the partner is told and can order', $state('BANK') === 'missed' && str_contains($cardOf('BANK'), 'Last delivery not paid'));
putenv('SUBSCRIPTIONS_ENABLED=0'); $offMissed = $cardOf('BANK'); putenv('SUBSCRIPTIONS_ENABLED=1');
ps_ok('with renewals switched off, a missed delivery still says so, and promises no next date', str_contains($offMissed, 'Last delivery not paid') && str_contains($offMissed, 'Order bottles') && str_contains($offMissed, 'renewals are on hold') && !str_contains($offMissed, 'the next Smartship is on'), strip_tags($offMissed));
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
/* ---------- 9. what the audit of 17 December found, each case once ---------- */
ps_run($db, "UPDATE m_subscriptions SET status='cancelled' WHERE email LIKE '%@planship.test'");
$today = date('Y-m-d');
$dueOf = static fn(int $id): string => (string)ps_one($db, "SELECT due_date FROM m_smartship_runs WHERE subscription_id={$id} ORDER BY id DESC LIMIT 1");
$setNext = static function (int $id, string $date) use ($db): void { ps_run($db, "UPDATE m_subscriptions SET next_run_at='{$date} 00:00:00',next_ship='{$date}',failure_count=0 WHERE id={$id}"); };
$notices = static fn(int $id): int => (int)ps_one($db, "SELECT COUNT(*) FROM m_smartship_notices WHERE subscription_id={$id}");
$cancel = static function (int $id) use ($db): void { ps_run($db, "UPDATE m_subscriptions SET status='cancelled' WHERE id={$id}"); };

/* a renewal set back onto a day whose try failed */
$back = $start('FAIL', $wed); $setNext($back, $today);
$GLOBALS['psh_mode'] = 'fail'; $r1 = smartship_run_one($db, $back, $today.' 01:05:00');
$GLOBALS['psh_mode'] = 'ok'; $moved = smartship_change_date($db, $back, $owner('FAIL'), $today);
$charges = count($GLOBALS['psh_charged']); $r2 = smartship_run_one($db, $back, $today.' 09:00:00');
ps_ok('a renewal moved back onto a day whose try failed is charged that day, not left due for ever', ($r1['code'] ?? '') === 'retry_scheduled' && !empty($moved['ok']) && ($r2['code'] ?? '') === 'renewed' && count($GLOBALS['psh_charged']) === $charges + 1, json_encode([$r1, $moved, $r2]));
$again = smartship_change_date($db, $back, $owner('FAIL'), $today);
ps_ok('moving it onto the day it was charged is refused', empty($again['ok']) && str_contains((string)$again['message'], 'already charged') && $next($back) !== $today, json_encode($again));
$setNext($back, $today); $r3 = smartship_run_one($db, $back, $today.' 10:00:00');
ps_ok('and a run on a day that was paid charges nothing', ($r3['code'] ?? '') === 'duplicate_run' && count($GLOBALS['psh_charged']) === $charges + 1, json_encode($r3));
$cancel($back);

/* a retry after the price went up */
$rh = $start('HOLD', $wed); $remindOne($rh);
$GLOBALS['psh_mode'] = 'fail'; $r1 = smartship_run_one($db, $rh, $wed.' 08:00:00'); $GLOBALS['psh_mode'] = 'ok';
$ngSet('sales_rate=1600'); $charges = count($GLOBALS['psh_charged']);
$r2 = smartship_run_one($db, $rh, $plus($wed, 1).' 08:00:00'); $ngSet('sales_rate=1500');
ps_ok('a retry that would cost more than the reminder said waits for a new one too, and starts its tries again', ($r1['code'] ?? '') === 'retry_scheduled' && ($r2['code'] ?? '') === 'held_for_notice' && count($GLOBALS['psh_charged']) === $charges
    && (int)$sub($rh)['failure_count'] === 0 && $next($rh) === plan_smartship_day_after($plus($wed, 1), 7) && $notices($rh) === 2, json_encode([$r1, $r2]).' '.$next($rh));
$cancel($rh);

/* a renewal no reminder reached */
$nr = $start('HOLD', $wed); $remindOne($nr); $quotedBefore = $sub($nr)['quoted_total'] !== null; $r1 = smartship_run_one($db, $nr, $wed.' 08:00:00'); $cleared = $quotedBefore && $sub($nr)['quoted_total'] === null;
$ngSet('sales_rate=1600'); $charges = count($GLOBALS['psh_charged']);
$r2 = smartship_run_one($db, $nr, $plus($wed, 28).' 08:00:00'); $ngSet('sales_rate=1500');
ps_ok('a renewal no reminder reached is held when it costs more than the last delivery, and the missing reminder goes out', ($r1['code'] ?? '') === 'renewed' && $cleared && ($r2['code'] ?? '') === 'held_for_notice' && count($GLOBALS['psh_charged']) === $charges && $notices($nr) === 2, json_encode([$r1, $r2]));
$cancel($nr);

/* the date moved after the reminder, inside its 7 days */
/* the reminder named less than the last delivery cost (the naira rate fell), so only the reminder's own total can hold it */
$mv = $start('HOLD', $wed); $ngSet('sales_rate=1400'); $remindOne($mv); $ngSet('sales_rate=1500'); $moved = smartship_change_date($db, $mv, $owner('HOLD'), $plus($wed, 1));
$ngSet('sales_rate=1450'); $charges = count($GLOBALS['psh_charged']);
$r = smartship_run_one($db, $mv, $plus($wed, 1).' 08:00:00'); $ngSet('sales_rate=1500');
ps_ok('a date moved after the reminder keeps what the reminder said: a higher total waits for a new reminder', !empty($moved['ok']) && ($r['code'] ?? '') === 'held_for_notice' && count($GLOBALS['psh_charged']) === $charges, json_encode([$moved, $r]));

/* held four weeks running: charged 28 days after it was first due, which is a whole rhythm late, not on time */
$h3 = $start('HOLD', $wed); $remindOne($h3); $at = $wed; $codes = [];
foreach ([1600, 1700, 1800, 1900] as $rate) { $ngSet('sales_rate='.$rate); $r = smartship_run_one($db, $h3, $at.' 08:00:00'); $codes[] = (string)($r['code'] ?? ''); $at = $next($h3); }
$r = smartship_run_one($db, $h3, $at.' 08:00:00'); $codes[] = (string)($r['code'] ?? ''); $ngSet('sales_rate=1500');
ps_ok('held four weeks running, the renewal finally charged still records the day it was first due', $codes === ['held_for_notice', 'held_for_notice', 'held_for_notice', 'held_for_notice', 'renewed'] && $at === $plus($wed, 28) && $dueOf($h3) === $wed, implode(',', $codes).' '.$at.' '.$dueOf($h3));
$cancel($h3);

/* the job was down over the weekend */
$dn = $start('FAIL', $sat); $tue = $plus($sat, 3); $GLOBALS['psh_mode'] = 'fail';
$r = smartship_run_one($db, $dn, $tue.' 00:00:00'); $GLOBALS['psh_mode'] = 'ok';
$retryMail = (string)ps_one($db, "SELECT html FROM m_email_queue WHERE flow='account_smartship_retry' AND to_email='fail@planship.test' ORDER BY id DESC LIMIT 1");
ps_ok('after the job was down, the next try is the next day and its email names it, not a day already gone', ($r['code'] ?? '') === 'retry_scheduled' && $next($dn) === $plus($tue, 1) && str_contains($retryMail, email_date($plus($tue, 1))), $next($dn).' '.json_encode($r));
$cancel($dn);

/* the program switch turned off between two tries */
$sw = $start('FAIL', $sat); $GLOBALS['psh_mode'] = 'fail'; smartship_run_one($db, $sw, $sat.' 08:00:00'); $GLOBALS['psh_mode'] = 'ok';
$ngSet('brand_partner_program=0'); $r = smartship_run_one($db, $sw, $plus($sat, 1).' 08:00:00'); $ngSet('brand_partner_program=1');
ps_ok('the program switched off during a retry moves neither the day it was due nor the next renewal', ($r['code'] ?? '') === 'renewed' && $dueOf($sw) === $sat && $next($sw) === $plus($sat, 28), json_encode($r).' '.$dueOf($sw).' '.$next($sw));
$cancel($sw);

/* a renewal that waited weeks for a payment's result: the runs it left, as the daily job writes them */
$runRow = static function (int $id, string $date, int $attempt, string $outcome, string $due, string $orderRef = '') use ($db): void {
    ps_run($db, "INSERT INTO m_smartship_runs (subscription_id,run_date,due_date,run_key,attempt_no,outcome,order_ref,error) VALUES ({$id},'{$date}','{$due}','psh-{$id}-{$date}-{$attempt}-{$outcome}',{$attempt},'{$outcome}','{$orderRef}','')");
};
$waited = static function (int $id, string $from, int $days, string $pendingRef = '') use ($db, $runRow, $plus): void {
    $runRow($id, $from, 1, 'failed', $from);
    $runRow($id, $plus($from, 1), 2, $pendingRef !== '' ? 'pending' : 'failed', $from, $pendingRef);
    for ($i = 2; $i < $days; $i++) $runRow($id, $plus($from, $i), 2, 'waiting', $from);
    $at = $plus($from, $days);
    ps_run($db, "UPDATE m_subscriptions SET failure_count=1,next_run_at='{$at} 00:00:00',next_ship='{$at}' WHERE id={$id}");
};
foreach ([30, 27] as $wait) {
    $lp = $start('FAIL', $wed); $waited($lp, $wed, $wait); $paidOn = $plus($wed, $wait);
    $r = smartship_run_one($db, $lp, $paidOn.' 08:00:00'); $after = $next($lp); $r2 = smartship_run_one($db, $lp, $plus($paidOn, 1).' 08:00:00');
    ps_ok('closed unpaid after '.$wait.' days and paid again: the next renewal stays on its own day, the first one more than 7 days after the payment (not a day gone, not days later with no reminder), and the payment is recorded as late',
        ($r['code'] ?? '') === 'renewed' && $after === $plus($wed, 56) && $after > $plus($paidOn, 7) && ($r2['code'] ?? '') === 'not_due' && $dueOf($lp) === $wed,
        json_encode([$r, $r2]).' next '.$after.' due '.$dueOf($lp));
    $cancel($lp);
}
/* the same where the program does not run (the retail rule): exactly as before the plan */
$lr = $start('FAIL', $wed); $ngSet('brand_partner_program=0'); $waited($lr, $wed, 30);
$r = smartship_run_one($db, $lr, $plus($wed, 30).' 08:00:00'); $ngSet('brand_partner_program=1');
ps_ok('where the program does not run, a renewal paid after a long wait is set as it always was: its date less the retry\'s days, plus the rhythm', ($r['code'] ?? '') === 'renewed' && $next($lr) === $plus($wed, 30 - 2 + 28), json_encode($r).' '.$next($lr));
$cancel($lr);
$lr = $start('FAIL', $wed); $ngSet('brand_partner_program=0'); $waited($lr, $wed, 3);
$r = smartship_run_one($db, $lr, $plus($wed, 3).' 08:00:00'); $ngSet('brand_partner_program=1');
ps_ok('... and after a wait of 3 days too (the US keeps the dates it had before the plan)', ($r['code'] ?? '') === 'renewed' && $next($lr) === $plus($wed, 3 - 2 + 28), json_encode($r).' '.$next($lr));
$cancel($lr);

/* the job was down for days: the first try ran late and failed, the retry the next day was paid */
foreach ([4, 8] as $down) {
    $jd = $start('FAIL', $wed); $GLOBALS['psh_mode'] = 'fail';
    $r1 = smartship_run_one($db, $jd, $plus($wed, $down).' 08:00:00'); $GLOBALS['psh_mode'] = 'ok'; $retryOn = $next($jd);
    $r2 = smartship_run_one($db, $jd, $retryOn.' 08:00:00');
    ps_ok('the job down '.$down.' days, then a failed try and a paid retry: the next renewal keeps its day, 28 days after the day it was due',
        ($r1['code'] ?? '') === 'retry_scheduled' && $retryOn > $plus($wed, $down) && ($r2['code'] ?? '') === 'renewed' && $next($jd) === $plus($wed, 28) && $dueOf($jd) === $wed,
        json_encode([$r1, $r2]).' retry '.$retryOn.' next '.$next($jd).' due '.$dueOf($jd));
    $cancel($jd);
}
/* the job was down for weeks: the renewal charged when it came back is followed by the next one only after a reminder */
foreach ([20 => 28, 25 => 56, 27 => 56] as $down => $want) {
    $jw = $start('FAIL', $wed); $r = smartship_run_one($db, $jw, $plus($wed, $down).' 08:00:00');
    ps_ok('the job down '.$down.' days: the renewal is charged when it comes back and the next is '.$want.' days after the day it was due, more than 7 days on, so its reminder goes out first',
        ($r['code'] ?? '') === 'renewed' && $next($jw) === $plus($wed, $want) && $next($jw) > $plus($wed, $down + 7), json_encode($r).' next '.$next($jw));
    $cancel($jw);
}

/* a renewal that failed, then the Smartship was paused and resumed: a resume is a new date like any other */
$pastDay = static function (int $daysAgo): string {   /* the nearest Tuesday to Saturday at least that many days ago */
    $ts = strtotime('today -'.$daysAgo.' days'); while (in_array((int)date('N', $ts), [7, 1], true)) $ts = strtotime('-1 day', $ts);
    return date('Y-m-d', $ts);
};
foreach (['partner' => 40, 'admin' => 40, 'partner soon after' => 3] as $who => $ago) {
    $due = $pastDay($ago); $pr = $start('FAIL', $wed);
    ps_run($db, "UPDATE m_subscriptions SET next_run_at='{$due} 00:00:00',next_ship='{$due}',created_at='".$plus($due, -28)." 10:00:00' WHERE id={$pr}");
    $GLOBALS['psh_mode'] = 'fail'; $r1 = smartship_run_one($db, $pr, $due.' 08:00:00'); $GLOBALS['psh_mode'] = 'ok';
    if ($who === 'admin') { smartship_admin_status($db, $pr, 'pause', 'asked by phone', 'planship'); $res = smartship_admin_status($db, $pr, 'resume', 'asked by phone', 'planship'); }
    else { smartship_pause($db, $pr, $owner('FAIL')); $res = smartship_resume($db, $pr, $owner('FAIL')); }
    $resumedOn = $next($pr); $r2 = smartship_run_one($db, $pr, $resumedOn.' 08:00:00');
    $wantDue = $due <= $plus($resumedOn, -28) ? $resumedOn : $due;
    ps_ok('a failed renewal, paused and resumed by the '.$who.' ('.$ago.' days later): paid on the resumed day, it is recorded as due '.($wantDue === $due ? 'on its first day (under a rhythm, the 7 days still count from it)' : 'that day, not weeks late'),
        ($r1['code'] ?? '') === 'retry_scheduled' && !empty($res['ok']) && ($r2['code'] ?? '') === 'renewed' && $dueOf($pr) === $wantDue && ($ago < 28 ? $wantDue === $due : $wantDue === $resumedOn),
        json_encode([$r1, $res, $r2]).' resumed '.$resumedOn.' due '.$dueOf($pr));
    $cancel($pr);
}
/* a payment confirmed weeks after it was taken */
$pl = $start('FAIL', $wed); $lateRef = 'PSH-LATEPAID-'.$pl;
ps_run($db, "INSERT INTO m_orders (ref,email,user_id,status,payment_status,total,created_at) VALUES ('{$lateRef}','fail@planship.test','PSH-FAIL','paid','captured',51375,NOW())");
$waited($pl, $wed, 40, $lateRef); $charges = count($GLOBALS['psh_charged']);
$r = smartship_run_one($db, $pl, $plus($wed, 40).' 08:00:00');
ps_ok('a payment confirmed weeks after it was taken charges nothing more, and the next renewal is ahead, not on a day gone',
    ($r['code'] ?? '') === 'renewed' && count($GLOBALS['psh_charged']) === $charges && $next($pl) > $plus($wed, 40) && $next($pl) <= $plus($wed, 1 + 56), json_encode($r).' '.$next($pl));
$cancel($pl);

/* a hold on a Sunday retry waits for the Tuesday */
$hs = $start('HOLD', $sat); $remindOne($hs); $GLOBALS['psh_mode'] = 'fail'; smartship_run_one($db, $hs, $sat.' 08:00:00'); $GLOBALS['psh_mode'] = 'ok';
$ngSet('sales_rate=1600'); $r = smartship_run_one($db, $hs, $plus($sat, 1).' 08:00:00'); $ngSet('sales_rate=1500');
ps_ok('a renewal held on its Sunday retry moves to the Tuesday after the 7 days, never to a Sunday or Monday', ($r['code'] ?? '') === 'held_for_notice' && $next($hs) === $plus($sat, 10) && $weekday($next($hs)) === 'Tue', json_encode($r).' '.$next($hs));
$cancel($hs);

/* a held renewal moved back onto its day */
$hv = $start('HOLD', $wed); $setNext($hv, $today); $remindOne($hv, $today); $ngSet('sales_rate=1600');
$r1 = smartship_run_one($db, $hv, $today.' 01:05:00'); $moved = smartship_change_date($db, $hv, $owner('HOLD'), $today);
$charges = count($GLOBALS['psh_charged']); $r2 = smartship_run_one($db, $hv, $today.' 09:00:00'); $ngSet('sales_rate=1500');
ps_ok('a held renewal moved back onto its day, after the new reminder, is charged that day, not left due for ever', ($r1['code'] ?? '') === 'held_for_notice' && !empty($moved['ok']) && ($r2['code'] ?? '') === 'renewed' && count($GLOBALS['psh_charged']) === $charges + 1, json_encode([$r1, $moved, $r2]));
$cancel($hv);

/* a hold whose new reminder could not be sent */
$hf = $start('HOLD', $wed); $remindOne($hf); $allowed = (float)$sub($hf)['quoted_total'];
ps_run($db, "UPDATE m_subscriptions SET email='not-an-address' WHERE id={$hf}"); $ngSet('sales_rate=1600');
$r1 = smartship_run_one($db, $hf, $wed.' 08:00:00'); $keptQuote = (float)$sub($hf)['quoted_total'];
ps_run($db, "UPDATE m_subscriptions SET email='hold@planship.test' WHERE id={$hf}"); $charges = count($GLOBALS['psh_charged']);
$r2 = smartship_run_one($db, $hf, $next($hf).' 08:00:00'); $ngSet('sales_rate=1500');
ps_ok('a hold whose new reminder could not be sent keeps the old allowed amount, so the next run holds again instead of charging more',
    ($r1['code'] ?? '') === 'held_for_notice' && abs($keptQuote - $allowed) < 0.005 && ($r2['code'] ?? '') === 'held_for_notice' && count($GLOBALS['psh_charged']) === $charges, json_encode([$r1, $r2, $allowed, $keptQuote]));
$cancel($hf);

/* a price check that could not be written: no card was tried, so nobody is told a payment failed */
$hw = $start('HOLD', $wed); $remindOne($hw);
register_shutdown_function(static function () use ($db): void { @$db->query('DROP TRIGGER IF EXISTS psh_hold_fail'); });
if (@$db->query("CREATE TRIGGER psh_hold_fail BEFORE UPDATE ON m_subscriptions FOR EACH ROW BEGIN IF NEW.id={$hw} AND NOT (NEW.next_run_at <=> OLD.next_run_at) THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='psh hold write refused'; END IF; END")) {
    $ngSet('sales_rate=1600'); $charges = count($GLOBALS['psh_charged']);
    $retryMails = static fn(): int => (int)ps_one($db, "SELECT COUNT(*) FROM m_email_queue WHERE flow='account_smartship_retry' AND to_email='hold@planship.test'"); $mails = $retryMails();
    $r = smartship_run_one($db, $hw, $wed.' 08:00:00'); ps_run($db, 'DROP TRIGGER psh_hold_fail'); $ngSet('sales_rate=1500');
    ps_ok('a price check that could not be written is not a declined payment: nothing charged, no tries used, no "did not go through" email',
        ($r['code'] ?? '') === 'hold_check_failed' && count($GLOBALS['psh_charged']) === $charges && (int)$sub($hw)['failure_count'] === 0 && $retryMails() === $mails
        && str_starts_with((string)ps_one($db, "SELECT error FROM m_smartship_runs WHERE subscription_id={$hw} ORDER BY id DESC LIMIT 1"), 'price check failed'), json_encode($r));
} else {
    echo "SKIP - this database user cannot make a trigger, so the failed price check is not tried here\n";
}
$cancel($hw);

/* where the due-day chain ends: the customer's own move a whole rhythm on starts the next renewal; a shorter move keeps it */
$mw = $start('FAIL', $wed); $GLOBALS['psh_mode'] = 'fail'; smartship_run_one($db, $mw, $wed.' 08:00:00'); $GLOBALS['psh_mode'] = 'ok';
$moved = smartship_change_date($db, $mw, $owner('FAIL'), $plus($wed, 3)); $r = smartship_run_one($db, $mw, $plus($wed, 3).' 08:00:00');
ps_ok('moved by the customer a few days after a failed try and paid there: the payment still counts from the first due day', !empty($moved['ok']) && ($r['code'] ?? '') === 'renewed' && $dueOf($mw) === $wed, json_encode([$moved, $r]).' '.$dueOf($mw));
$cancel($mw);
$mf = $start('FAIL', $wed); $GLOBALS['psh_mode'] = 'fail'; smartship_run_one($db, $mf, $wed.' 08:00:00'); $GLOBALS['psh_mode'] = 'ok';
$moved = smartship_change_date($db, $mf, $owner('FAIL'), $plus($wed, 28)); $r = smartship_run_one($db, $mf, $plus($wed, 28).' 08:00:00');
ps_ok('moved by the customer a whole rhythm on after a failed try: that is the next renewal, due on its own day', !empty($moved['ok']) && ($r['code'] ?? '') === 'renewed' && $dueOf($mf) === $plus($wed, 28), json_encode([$moved, $r]).' '.$dueOf($mf));
$cancel($mf);

/* a reminder that could not be sent */
$bad = $start('OLD', $wed); ps_run($db, "UPDATE m_subscriptions SET interval_days=30,email='not-an-address',quoted_total=NULL WHERE id={$bad}");
$sentOk = smartship_notify($db, $sub($bad), $wed);
ps_ok('a reminder that could not be sent records no price and moves no rhythm', $sentOk === false && $sub($bad)['quoted_total'] === null && (int)$sub($bad)['interval_days'] === 30);
ps_run($db, "UPDATE m_subscriptions SET email='old@planship.test',status='cancelled' WHERE id={$bad}");

/* the counter: a customer Smartship on the partner's email, the switch, and what each state says */
ps_run($db, "INSERT INTO m_payment_authorizations (provider,email,user_id,authorization_code,signature,last4,exp_month,exp_year,currency,reusable,status,last_used_at) VALUES ('paystack','twin@planship.test','PSH-TWINCUST','AUTH_planship_twin','SIG_planship_twin','4082','12','2030','NGN',1,'active',NOW())");
$made = smartship_create($db, ['owner_kind' => 'customer', 'user_id' => 'PSH-TWINCUST', 'email' => 'twin@planship.test', 'name' => 'Ship TWIN'], [['product_id' => 926001, 'qty' => 1]], 'paystack', $wed,
    ['name' => 'Ship TWIN', 'phone' => '08030000000', 'address' => '1 Marina', 'country_code' => 'NG']);
$twin = (int)($made['id'] ?? 0);
ps_ok('a customer Smartship on the partner\'s email is not the partner\'s: the counter shows none', $twin > 0 && $state('TWIN') === 'none' && str_contains($cardOf('TWIN'), 'Set up Smartship'), json_encode($made).' '.$state('TWIN'));
$cancel($mv); $dueToday = $start('HOLD', $wed); $setNext($dueToday, $today); $onHas = $cardOf('HOLD');
putenv('SUBSCRIPTIONS_ENABLED=0');
$offNone = $cardOf('TWIN'); $offNav = backoffice_nav('home', $person('TWIN')); $offHas = $cardOf('HOLD'); $offHasNav = backoffice_nav('home', $person('HOLD'));
putenv('SUBSCRIPTIONS_ENABLED=1');
ps_ok('Smartship switched off: no set-up card or menu link for a partner without one; one whose renewal is due today keeps the link and is told renewals are on hold, not that it is charged today',
    $offNone === '' && !str_contains($offNav, '/m/subscription.php') && str_contains($offHasNav, '/m/subscription.php') && str_contains($onHas, 'charged today') && str_contains($offHas, 'renewals are on hold') && !str_contains($offHas, 'charged today'), substr(strip_tags($onHas.' | '.$offHas), 0, 300));
$cancel($dueToday);
$copy = $start('COPY', $wed);
ps_run($db, "UPDATE m_subscriptions SET failure_count=1 WHERE id={$copy}");
ps_run($db, "INSERT INTO m_smartship_runs (subscription_id,run_date,due_date,run_key,attempt_no,outcome,error) VALUES ({$copy},'{$wed}','{$wed}','psh-copy-stock',1,'failed','inventory_unavailable')");
ps_ok('a renewal held for a bottle out of stock says so, not that a card failed', str_contains($cardOf('COPY'), 'out of stock') && !str_contains($cardOf('COPY'), 'Check that your card'), strip_tags($cardOf('COPY')));
ps_run($db, "UPDATE m_smartship_runs SET outcome='pending',error='' WHERE run_key='psh-copy-stock'"); ps_run($db, "UPDATE m_subscriptions SET failure_count=0 WHERE id={$copy}");
ps_ok('a payment still being confirmed promises no new date', $state('COPY') === 'confirming' && str_contains($cardOf('COPY'), 'Confirming your payment') && !str_contains($cardOf('COPY'), 'We try again'), strip_tags($cardOf('COPY')));
$cancel($copy);
$copyBank = $start('COPY', $wed, 'bank_transfer'); ps_run($db, "UPDATE m_subscriptions SET failure_count=1 WHERE id={$copyBank}");
ps_ok('a bank-transfer renewal that could not be set up says so, not that a card failed', str_contains($cardOf('COPY'), 'could not set up') && !str_contains($cardOf('COPY'), 'card has'), strip_tags($cardOf('COPY')));
$setNext($copyBank, $today);
ps_ok('and on its day it is set up for a transfer, not charged', str_contains($cardOf('COPY'), 'pay by bank transfer') && !str_contains($cardOf('COPY'), 'is charged today'), strip_tags($cardOf('COPY')));
$cancel($copyBank);

/* the emails and the quiz in Nigeria */
require_once __DIR__.'/../m/inc/mailer.php'; require_once __DIR__.'/../m/inc/email_samples.php';
$started = email_sample('account_smartship_started', 'NG'); $retrySample = email_sample('account_smartship_retry', 'NG');
$tomorrow = email_date(email_now()->modify('+1 day')->format('Y-m-d')); $dayAfter = email_date(email_now()->modify('+2 days')->format('Y-m-d'));
ps_ok('the Nigerian email previews say 28 days, the Saturday rule and a next-day retry', str_contains($started['html'], 'every 28 days') && !str_contains($started['html'], 'every 30 days') && str_contains($started['html'], 'Saturday before')
    && str_contains($retrySample['html'], $tomorrow) && !str_contains($retrySample['html'], $dayAfter), $started['error'].$retrySample['error']);
$termsSub = $sub($start('CUST', $wed));
ps_ok('the started and yearly emails repeat the Saturday rule the buyer agreed to', str_contains(smartship_subscription_terms($db, $termsSub), 'charged on the Saturday before') && str_contains(smartship_terms_text(1, 'USD', 30, 'paypal', $wed, plan_smartship_day_text($us)), 'every 30 days'));
if (function_exists('quiz_objection_answer') || is_file(__DIR__.'/../m/inc/quiz_engine.php')) {
    require_once __DIR__.'/../m/inc/quiz_engine.php';
    $rec = ['entry' => ['name' => 'Ship One'], 'primary' => null, 'facts' => [], 'doses' => [], 'money_back' => '', 'saving' => ''];
    require_once __DIR__.'/../m/inc/email_tpl_leads.php';
    $quizMail = email_tpl_quiz_objection(['objection' => 'forget'], $rec, 'NG', 'NGN');
    ps_ok('the quiz email built by the scheduler tells a Nigerian reader 28 days', is_array($quizMail) && str_contains((string)($quizMail[1] ?? ''), 'every 28 days') && !str_contains((string)($quizMail[1] ?? ''), 'every 30 days'), substr(strip_tags((string)($quizMail[1] ?? 'no email')), 0, 300));
}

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
/* the job, on a day long gone that no other test's Smartship has, so it runs this Smartship and nothing else */
$held = $start('HOLD', $wed); $remindOne($held); $ngSet('sales_rate=1600');
ps_run($db, "UPDATE m_subscriptions SET next_run_at='2000-01-04 00:00:00',next_ship='2000-01-04' WHERE id={$held}");
$ran = smartship_run_due($db, '2000-01-04 08:00:00'); $ngSet('sales_rate=1500');
ps_ok('the job counts a renewal that waits for a new reminder as held, not as failed', $ran['due'] === 1 && $ran['held'] === 1 && $ran['failed'] === 0 && $next($held) === plan_smartship_day_after('2000-01-04', 7) && (string)ps_one($db, "SELECT outcome FROM m_smartship_runs WHERE subscription_id={$held} ORDER BY id DESC LIMIT 1") === 'held', json_encode($ran).' '.$next($held).' '.json_encode(ps_one($db, "SELECT outcome FROM m_smartship_runs WHERE subscription_id={$held} ORDER BY id DESC LIMIT 1")));
ps_run($db, 'ALTER TABLE m_subscriptions RENAME TO m_subscriptions_psh');
$broken = $cardOf('HOLD'); ps_run($db, 'ALTER TABLE m_subscriptions_psh RENAME TO m_subscriptions');
ps_ok('a counter that cannot load says so and the home page stands', str_contains($broken, 'cannot be shown right now'), substr($broken, 0, 200));

paystack_http_set(null);
echo $failures === 0 ? "\nPLAN SMARTSHIP PASS ({$passes})\n" : "\nPLAN SMARTSHIP FAIL ({$failures})\n";
exit($failures === 0 ? 0 : 1);
