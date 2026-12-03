<?php
declare(strict_types=1);

/*
 * Checkout against a real MySQL and the real pages over HTTP (go-live audit 2026-11-12, payments #1, #2, #6).
 *
 *  - The amount shown is the amount charged: the button, the total above it, the order summary and the total posted
 *    back with the form all come from one quote and change together when the address changes; the first load prices
 *    the best address known (a signed-in shopper's saved address); an estimate puts no amount on the button.
 *  - A posted total that no longer matches is refused: no order, no stock hold, the new total and the reason shown.
 *  - One order per Place order click: two identical POSTs at the same moment make one order, a later repeat of the
 *    same form lands on that order, and a new page places a new order. Reserve, bank-transfer and Paystack paths,
 *    all over HTTP.
 *  - PayPal over HTTP (m/paypal.php): create is refused when the total no longer matches and otherwise asks PayPal
 *    for exactly the total shown; a capture becomes a paid order on PayPal's full reply and on its minimal reply
 *    (payments #0), and is parked, never paid, when PayPal names another merchant.
 *  - The launch checklist's "Getting paid" rows agree with what checkout offers.
 *
 * PayPal and Paystack are stand-ins (tests/fixtures/checkout_gateway_stub.php). Nothing here reaches the network, so
 * a real PayPal sandbox payment is still needed before US checkout opens.
 */
putenv('APP_ENV=test');
putenv('APP_URL=http://upward.test');
putenv('APP_SECRET=checkout-guard-integration-secret-32-bytes');
putenv('COMMISSIONS_ENABLED=0');
foreach (['PAYSTACK_SECRET_KEY', 'PAYSTACK_PUBLIC_KEY', 'PAYPAL_CLIENT_ID', 'PAYPAL_SECRET', 'PAYPAL_WEBHOOK_ID', 'PAYPAL_MERCHANT_ID', 'PAYPAL_ENV'] as $__name) putenv($__name);

require_once __DIR__.'/../m/inc/pay.php';
require_once __DIR__.'/../m/inc/payments.php';
require_once __DIR__.'/../m/inc/paystack.php';
require_once __DIR__.'/../m/inc/bank_transfer.php';
require_once __DIR__.'/../m/inc/addresses.php';
mysqli_report(MYSQLI_REPORT_OFF);

$failures = 0;
function cg_check(string $name, bool $condition, string $detail = ''): void {
    global $failures;
    echo ($condition ? 'PASS' : 'FAIL').' - '.$name.($condition || $detail === '' ? '' : ' ['.$detail.']')."\n";
    if (!$condition) $failures++;
}
function cg_sql(mysqli $db, string $sql): void { if (!$db->query($sql)) throw new RuntimeException('fixture failed: '.$db->error.' :: '.$sql); }
function cg_scalar(mysqli $db, string $sql) { $r = $db->query($sql); if (!$r) throw new RuntimeException('query failed: '.$db->error.' :: '.$sql); $row = $r->fetch_row(); return $row[0] ?? null; }
function cg_q(mysqli $db, string $value): string { return "'".$db->real_escape_string($value)."'"; }

$db = orders_db();
if (!$db) { fwrite(STDERR, "FAIL - integration database unavailable\n"); exit(1); }
$newFunctions = ['checkout_quote', 'checkout_quote_is_estimate', 'checkout_total_changed', 'checkout_submission_key', 'checkout_submission_claim', 'checkout_submission_get', 'checkout_submission_finish', 'checkout_submission_release', 'checkout_submission_wait', 'launch_payment_rows', 'payment_paypal_unavailable_reason'];
$missing = array_values(array_filter($newFunctions, static fn($f) => !function_exists($f)));
cg_check('the checkout quote, total guard, one-time token and launch-row functions exist', !$missing, implode(', ', $missing));
if ($missing) { echo "\n1 CHECKOUT GUARD FAILURE(S)\n"; exit(1); }
cg_check('the token table is there (migration 20261112_045)', (int)cg_scalar($db, "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name='m_checkout_submissions'") === 1);

$run = strtolower(bin2hex(random_bytes(3)));

/* ================= the total guard, as a function ================= */
$us = ['items'=>[['product_id'=>1]], 'total'=>46.00, 'shipping'=>16.00, 'currency'=>'USD'];
cg_check('the same total passes', checkout_total_changed('46.00', '16.00', $us, 'Alaska') === '' && checkout_total_changed('46', '16', $us, 'Alaska') === '');
$changed = checkout_total_changed('41.50', '11.50', $us, 'Alaska');
cg_check('a different delivery price is refused, with both totals and the reason', str_contains($changed, 'from $41.50 to $46.00') && str_contains($changed, 'delivery to Alaska costs $16.00') && str_contains($changed, 'Nothing was ordered or charged'), $changed);
cg_check('one cent is enough to refuse', checkout_total_changed('45.99', '16.00', $us, 'Alaska') !== '');
$bag = checkout_total_changed('76.00', '16.00', $us, 'Alaska');
cg_check('a changed bag is named as the reason when delivery is the same', str_contains($bag, 'from $76.00 to $46.00') && str_contains($bag, 'items or prices in your bag changed'), $bag);
cg_check('a form that posts no total, or a doctored one, is refused', str_contains(checkout_total_changed(null, null, $us), 'out of date') && checkout_total_changed('', '', $us) !== '' && checkout_total_changed('46.00abc', '16.00', $us) !== '' && checkout_total_changed('-46.00', '16.00', $us) !== '' && checkout_total_changed(['46.00'], '16.00', $us) !== '');
$ngn = ['items'=>[['product_id'=>1]], 'total'=>51375.0, 'shipping'=>3000.0, 'currency'=>'NGN'];
$ngChanged = checkout_total_changed('54875.00', '6500.00', $ngn, 'Lagos');
cg_check('naira totals compare exactly and read as naira', checkout_total_changed('51375.00', '3000.00', $ngn, 'Lagos') === '' && str_contains($ngChanged, 'delivery to Lagos costs') && str_contains($ngChanged, '54,875') && str_contains($ngChanged, '51,375') && !str_contains($ngChanged, '$'), $ngChanged);
$pickupChanged = checkout_total_changed('54875.00', '6500.00', ['total'=>48375.0, 'shipping'=>0.0, 'currency'=>'NGN'], 'Lagos', true);
cg_check('a pickup order says there is no delivery charge', str_contains($pickupChanged, 'no delivery charge when you pick up'), $pickupChanged);
cg_check('free delivery is named as free', str_contains(checkout_total_changed('41.50', '11.50', ['total'=>30.0, 'shipping'=>0.0, 'currency'=>'USD'], 'Texas'), 'delivery to Texas is free'));
cg_check('delivery is an estimate only until the state is known', checkout_quote_is_estimate(['shipping_estimated'=>true], ['state'=>'', 'zip'=>'', 'city'=>'']) && checkout_quote_is_estimate(['shipping_estimated'=>true], ['state'=>'', 'zip'=>'', 'city'=>'Ikeja'])
    && !checkout_quote_is_estimate(['shipping_estimated'=>true], ['state'=>'Kano', 'zip'=>'', 'city'=>'']) && !checkout_quote_is_estimate(['shipping_estimated'=>false], ['state'=>'', 'zip'=>'', 'city'=>'']) && !checkout_quote_is_estimate(['shipping_estimated'=>true], ['state'=>'', 'zip'=>'', 'city'=>''], true));

/* ================= the one-time token, as functions ================= */
$tokenA = checkout_token_new(); $tokenB = checkout_token_new();
$keyA = checkout_submission_key($tokenA, 'session-secret-one');
cg_check('a token is 32 hex characters and never repeats', (bool)preg_match('/^[a-f0-9]{32}$/', $tokenA) && $tokenA !== $tokenB);
cg_check('the stored key depends on the session as well as the token', (bool)preg_match('/^[a-f0-9]{64}$/', $keyA) && $keyA !== checkout_submission_key($tokenA, 'session-secret-two') && $keyA !== checkout_submission_key($tokenB, 'session-secret-one') && !str_contains($keyA, $tokenA));
cg_check('a missing or malformed token has no key', checkout_submission_key('', 's') === '' && checkout_submission_key('not-a-token', 's') === '' && checkout_submission_key(strtoupper($tokenA), 's') === '' && checkout_submission_key($tokenA, '') === '');
cg_check('the first request claims the token', checkout_submission_claim($db, $keyA) === 'claimed');
cg_check('a second request with the same token is a duplicate', checkout_submission_claim($db, $keyA) === 'duplicate' && (checkout_submission_get($db, $keyA)['status'] ?? '') === 'started');
$waitStart = microtime(true);
$stillStarted = checkout_submission_wait($db, $keyA, 0.5);
cg_check('waiting on an unfinished order gives up after the time allowed', ($stillStarted['status'] ?? '') === 'started' && microtime(true) - $waitStart >= 0.45 && microtime(true) - $waitStart < 3.0);
cg_check('the order is recorded once it exists', checkout_submission_finish($db, $keyA, 'order', 'UP-0A1B2C3D') && !checkout_submission_finish($db, $keyA, 'order', 'UP-FFFFFFFF'));
$doneRow = checkout_submission_wait($db, $keyA, 5.0);
cg_check('a duplicate then finds that order, at once', ($doneRow['status'] ?? '') === 'done' && $doneRow['result_kind'] === 'order' && $doneRow['result_ref'] === 'UP-0A1B2C3D' && checkout_submission_claim($db, $keyA) === 'duplicate');
checkout_submission_release($db, $keyA);
cg_check('a finished order cannot be released', (checkout_submission_get($db, $keyA)['result_ref'] ?? '') === 'UP-0A1B2C3D');
$keyB = checkout_submission_key($tokenB, 'session-secret-one');
cg_check('a different token is a different order', checkout_submission_claim($db, $keyB) === 'claimed');
checkout_submission_release($db, $keyB);
cg_check('a failed attempt gives its token back', checkout_submission_get($db, $keyB) === null && checkout_submission_wait($db, $keyB, 1.0) === null && checkout_submission_claim($db, $keyB) === 'claimed');
cg_check('a Paystack payment page is recorded the same way', checkout_submission_finish($db, $keyB, 'paystack', 'PI-0123456789ABCDEF01234567', 'https://checkout.paystack.com/abc123') && (checkout_submission_get($db, $keyB)['result_url'] ?? '') === 'https://checkout.paystack.com/abc123');
cg_check('nothing is claimed without a key, and an unknown kind is not recorded', checkout_submission_claim($db, '') === 'unavailable' && checkout_submission_claim(null, $keyA) === 'unavailable' && !checkout_submission_finish($db, $keyB, 'something', 'x'));
cg_sql($db, 'DELETE FROM m_checkout_submissions WHERE token_key IN ('.cg_q($db, $keyA).','.cg_q($db, $keyB).')');

/* ================= the launch checklist rows ================= */
/* Checkout counts as open only while delivery can be priced (checkout_enabled() asks shipping_config_ready()). An
   earlier test in the suite switches the seeded delivery zones off, so this test switches them on for itself and puts
   every zone back the way it found it when it ends. */
$zonesBefore = []; $__z = $db->query('SELECT id,active FROM m_shipping_zones'); while ($__z && ($__row = $__z->fetch_assoc())) $zonesBefore[(int)$__row['id']] = (int)$__row['active'];
cg_sql($db, 'UPDATE m_shipping_zones SET active=1');
require_once __DIR__.'/support_us_zone_prices.php'; test_us_zone_prices($db);   /* this test compares zones that charge different amounts */
$usRow = country_get('US'); $ngRow = country_get('NG');
$settingBefore = [];
foreach (['payments.paystack_enabled', 'payments.bank_transfer_enabled', 'payments.paystack_currencies'] as $key) $settingBefore[$key] = setting($key, null);
$saveSetting = static function (string $key, $value) use ($db): void { setting_save($db, $key, $value, 'test-checkout-guard', 'checkout guard integration fixture'); };
$rowsFor = static function (array $countries): array { $rows = []; foreach (launch_payment_rows($countries) as $i => $row) $rows[['paystack', 'paypal', 'bank', 'cover'][$i]] = $row; return $rows; };
$offered = static fn(array $country): array => array_values(array_intersect(array_column(payment_methods_for($country, 1.0, false), 'method'), ['paystack', 'paypal', 'bank_transfer']));
$ghana = ['country_code'=>'ZZ', 'name'=>'Testland', 'currency'=>'ZZD', 'enabled'=>1];   /* a country with no way to pay */

$saveSetting('payments.paystack_enabled', false); $saveSetting('payments.bank_transfer_enabled', false); $saveSetting('payments.paystack_currencies', ['NGN']);
$rows = $rowsFor([$usRow, $ngRow]);
cg_check('with no keys and no switches every "Getting paid" row is red', !$rows['paystack'][1] && !$rows['paypal'][1] && !$rows['bank'][1] && !$rows['cover'][1] && $offered($usRow) === [] && $offered($ngRow) === []);
cg_check('the red rows say what is missing', str_contains($rows['paystack'][2], 'PAYSTACK_SECRET_KEY') && str_contains($rows['paypal'][2], 'PAYPAL_CLIENT_ID') && str_contains($rows['bank'][2], 'switched off') && str_contains($rows['cover'][2], 'United States') && str_contains($rows['cover'][2], 'Nigeria'));

putenv('PAYSTACK_SECRET_KEY=sk_test_checkout_guard_0001'); putenv('PAYSTACK_PUBLIC_KEY=pk_test_checkout_guard_0001');
$rows = $rowsFor([$ngRow]);
cg_check('Paystack keys alone are not enough: the "Offer Paystack" switch is off', !$rows['paystack'][1] && str_contains($rows['paystack'][2], 'switched off') && !in_array('paystack', $offered($ngRow), true) && !$rows['cover'][1]);
$saveSetting('payments.paystack_enabled', true);
$rows = $rowsFor([$ngRow]);
cg_check('with the switch on the Paystack row is green and Nigeria can pay', $rows['paystack'][1] && in_array('paystack', $offered($ngRow), true) && $rows['cover'][1] && str_contains($rows['cover'][2], 'Nigeria (Paystack'));
$saveSetting('payments.paystack_enabled', false);
putenv('PAYSTACK_SECRET_KEY'); putenv('PAYSTACK_PUBLIC_KEY');

putenv('PAYPAL_CLIENT_ID=test-client-id'); putenv('PAYPAL_SECRET=test-client-secret'); putenv('PAYPAL_WEBHOOK_ID=WH-TEST'); putenv('PAYPAL_ENV=live');
$rows = $rowsFor([$usRow]);
cg_check('PayPal keys without PAYPAL_MERCHANT_ID keep the PayPal row red, as checkout keeps PayPal hidden', !$rows['paypal'][1] && str_contains($rows['paypal'][2], 'PAYPAL_MERCHANT_ID') && !payment_release_ready() && $offered($usRow) === [] && !$rows['cover'][1]);
putenv('PAYPAL_MERCHANT_ID=MERCHANT-TEST');
$rows = $rowsFor([$usRow]);
cg_check('with the merchant ID the PayPal row is green and the United States can pay', $rows['paypal'][1] && payment_release_ready() && $offered($usRow) === ['paypal'] && $rows['cover'][1] && str_contains($rows['cover'][2], 'United States (PayPal)'));
putenv('PAYPAL_ENV=sandbox');
$rows = $rowsFor([$usRow]);
cg_check('sandbox keys keep the PayPal row red', !$rows['paypal'][1] && str_contains($rows['paypal'][2], 'PAYPAL_ENV'));
$rows = $rowsFor([$usRow, $ghana]);
cg_check('one country with no way to pay turns the last row red and is named', !$rows['cover'][1] && str_contains($rows['cover'][2], 'No way to pay in Testland') && str_contains($rows['cover'][2], 'United States (PayPal)'));
cg_check('no approved country at all is red too', !$rowsFor([])['cover'][1]);
foreach (['PAYPAL_CLIENT_ID', 'PAYPAL_SECRET', 'PAYPAL_WEBHOOK_ID', 'PAYPAL_MERCHANT_ID', 'PAYPAL_ENV'] as $__name) putenv($__name);

$saveSetting('payments.bank_transfer_enabled', true);
$hadAccount = bank_account_for('NG', 'NGN') !== null;
$rows = $rowsFor([$ghana]);
cg_check('the bank-transfer switch alone is not enough: there is no approved account', !$rows['bank'][1] && str_contains($rows['bank'][2], 'No approved bank account') && !$rows['cover'][1]);
$createdAccountId = 0;
if (!$hadAccount) {
    [$proposed, $changeRef] = bank_account_propose($db, 'create', 0, ['country_code'=>'NG', 'currency'=>'NGN', 'bank_name'=>'Checkout Guard Bank', 'account_name'=>'Upward International LLC', 'account_number'=>'0123400'.random_int(100, 999), 'bank_code'=>'058', 'instructions'=>'Use the payment reference as the narration.', 'sort_order'=>10], 'Checkout guard fixture', 'test-co-maker');
    $changeId = (int)cg_scalar($db, 'SELECT id FROM m_bank_account_changes WHERE change_ref='.cg_q($db, (string)$changeRef));
    $rows = $rowsFor([$ngRow]);
    cg_check('a proposed account that nobody approved leaves the row red', $proposed && !$rows['bank'][1] && !in_array('bank_transfer', $offered($ngRow), true));
    bank_account_decide($db, $changeId, 'approve', 'Checked for the test', 'test-co-checker');
    $createdAccountId = (int)(bank_account_for('NG', 'NGN')['id'] ?? 0);
}
$rows = $rowsFor([$ngRow]);
cg_check('with an approved account the bank-transfer row is green and Nigeria can pay', $rows['bank'][1] && in_array('bank_transfer', $offered($ngRow), true) && $rows['cover'][1] && str_contains($rows['cover'][2], 'Nigeria (bank transfer)'));
$agree = true;
foreach ([[$usRow], [$ngRow], [$usRow, $ngRow], [$ghana]] as $set) {
    $everyCountryPays = true; foreach ($set as $c) if ($offered($c) === []) $everyCountryPays = false;
    if ($rowsFor($set)['cover'][1] !== $everyCountryPays) $agree = false;
}
cg_check('the last row is green exactly when checkout offers every country a method', $agree);
$launchSrc = (string)file_get_contents(__DIR__.'/../m/admin/launch.php');
cg_check('the launch page takes its "Getting paid" rows from those functions', str_contains($launchSrc, "'Getting paid' => \$paymentRows") && str_contains($launchSrc, 'launch_payment_rows(') && !str_contains($launchSrc, "\$set('PAYSTACK_SECRET_KEY')") && !str_contains($launchSrc, "\$set('PAYPAL_CLIENT_ID')"));

/* ================= the real pages over HTTP ================= */
/* fixtures: one bottle on sale, the shipping zones the migration seeds, bank transfer on for Nigeria */
cg_sql($db, "CREATE TABLE IF NOT EXISTS eshop_products (product_id BIGINT NOT NULL PRIMARY KEY, product_name VARCHAR(190) NOT NULL DEFAULT '', price DECIMAL(10,2) NOT NULL DEFAULT 0, dp DECIMAL(10,2) NOT NULL DEFAULT 0, points DECIMAL(12,4) NOT NULL DEFAULT 0, bv DECIMAL(12,4) NOT NULL DEFAULT 0, qty INT NOT NULL DEFAULT 0, image VARCHAR(255) NOT NULL DEFAULT '', description TEXT NULL, category VARCHAR(80) NOT NULL DEFAULT '', status VARCHAR(4) NOT NULL DEFAULT '1', sku VARCHAR(80) NOT NULL DEFAULT '', is_pack TINYINT NOT NULL DEFAULT 0, pack_pv DECIMAL(12,4) NOT NULL DEFAULT 0, product_type TINYINT NOT NULL DEFAULT 0)");
$cols = []; $r = $db->query('SHOW COLUMNS FROM eshop_products'); while ($r && ($c = $r->fetch_assoc())) $cols[$c['Field']] = true;
foreach (['dp' => 'DECIMAL(10,2) NOT NULL DEFAULT 0', 'is_pack' => 'TINYINT NOT NULL DEFAULT 0', 'pack_pv' => 'DECIMAL(12,4) NOT NULL DEFAULT 0', 'product_type' => 'TINYINT NOT NULL DEFAULT 0', 'sku' => "VARCHAR(80) NOT NULL DEFAULT ''"] as $col => $def) if (!isset($cols[$col])) cg_sql($db, "ALTER TABLE eshop_products ADD COLUMN `{$col}` {$def}");
cg_sql($db, 'DELETE FROM eshop_products WHERE product_id IN (900041,900042)');
cg_sql($db, "INSERT INTO eshop_products (product_id,product_name,price,dp,points,bv,qty,image,description,category,status,sku,is_pack,pack_pv,product_type) VALUES (900041,'CHECKOUTTEST Bottle',30.00,25.00,25,25,60,'','A bottle','Heart & Circulation','1','CHECKOUTTEST-A',0,0,0),(900042,'CHECKOUTTEST Second',30.00,25.00,25,25,60,'','A bottle','Healthy Blood Sugar','1','CHECKOUTTEST-B',0,0,0)");
$zoneRate = static fn(string $where): float => (float)cg_scalar($db, "SELECT rate_local FROM m_shipping_zones WHERE active=1 AND {$where} ORDER BY sort_order,id LIMIT 1");
$rateAk = $zoneRate("country_code='US' AND match_kind='state' AND FIND_IN_SET('AK',REPLACE(match_values,' ',''))");
$rateRestUs = $zoneRate("country_code='US' AND match_kind='rest'");
$rateDallas = $zoneRate("country_code='US' AND match_kind='zip'");
$rateLagos = $zoneRate("country_code='NG' AND match_kind='state' AND match_values='Lagos'");
$rateRestNg = $zoneRate("country_code='NG' AND match_kind='rest'");
cg_check('the seeded delivery zones give different prices to compare', $rateAk > 0 && $rateRestUs > 0 && $rateDallas > 0 && $rateAk !== $rateRestUs && $rateDallas !== $rateRestUs && $rateLagos > 0 && $rateRestNg > 0 && $rateLagos !== $rateRestNg, "AK {$rateAk}, rest US {$rateRestUs}, Dallas {$rateDallas}, Lagos {$rateLagos}, rest NG {$rateRestNg}");

$port = random_int(19100, 19900);
$env = array_merge(getenv(), ['PHP_CLI_SERVER_WORKERS'=>'6']);
$server = proc_open([PHP_BINARY, '-d', 'display_errors=0', '-S', '127.0.0.1:'.$port, '-t', dirname(__DIR__)], [0=>['pipe', 'r'], 1=>['file', '/dev/null', 'a'], 2=>['file', '/dev/null', 'a']], $pipes, null, $env);
$up = false;
for ($i = 0; $i < 60 && !$up; $i++) { $socket = @fsockopen('127.0.0.1', $port, $errno, $errstr, 0.2); if ($socket) { fclose($socket); $up = true; } else usleep(100000); }
cg_check('test web server is running', $up);
$base = 'http://127.0.0.1:'.$port;

/* a tiny browser: one cookie jar per shopper */
function cg_handle(string $method, string $url, array $fields, array $jar) {
    $ch = curl_init($url);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER=>true, CURLOPT_HEADER=>true, CURLOPT_FOLLOWLOCATION=>false, CURLOPT_TIMEOUT=>90, CURLOPT_HTTPHEADER=>['Expect:']]);
    if ($jar) curl_setopt($ch, CURLOPT_COOKIE, implode('; ', array_map(static fn($k, $v) => $k.'='.$v, array_keys($jar), $jar)));
    if ($method === 'POST') { curl_setopt($ch, CURLOPT_POST, true); curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($fields)); }
    return $ch;
}
function cg_response($ch, string $raw, array &$jar): array {
    $headerSize = (int)curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    $head = substr($raw, 0, $headerSize); $location = '';
    foreach (preg_split('/\r?\n/', $head) as $line) {
        if (preg_match('/^Set-Cookie:\s*([^=;\s]+)=([^;]*)/i', $line, $m)) { if ($m[2] === '' || $m[2] === 'deleted') unset($jar[$m[1]]); else $jar[$m[1]] = $m[2]; }
        if (preg_match('/^Location:\s*(\S+)/i', $line, $m)) $location = $m[1];
    }
    return ['status'=>(int)curl_getinfo($ch, CURLINFO_HTTP_CODE), 'location'=>$location, 'body'=>(string)substr($raw, $headerSize)];
}
function cg_request(string $method, string $url, array $fields, array &$jar): array {
    $ch = cg_handle($method, $url, $fields, $jar);
    return cg_response($ch, (string)curl_exec($ch), $jar);
}
/* the same request sent twice at the same moment, as a double click does */
function cg_twice(string $url, array $fields, array $jar): array {
    $multi = curl_multi_init(); $handles = [cg_handle('POST', $url, $fields, $jar), cg_handle('POST', $url, $fields, $jar)];
    foreach ($handles as $h) curl_multi_add_handle($multi, $h);
    do { $status = curl_multi_exec($multi, $running); if ($running) curl_multi_select($multi, 0.2); } while ($running && $status === CURLM_OK);
    $out = [];
    foreach ($handles as $h) { $scratch = []; $out[] = cg_response($h, (string)curl_multi_getcontent($h), $scratch); curl_multi_remove_handle($multi, $h); }
    curl_multi_close($multi);
    return $out;
}
/* what a checkout page shows */
function cg_page(string $html): array {
    $text = static fn(string $s): string => trim((string)preg_replace('/\s+/', ' ', html_entity_decode((string)preg_replace('/<[^>]+>/', ' ', $s), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
    $field = static function (string $name) use ($html): string { return preg_match('/<input[^>]*\sname="'.preg_quote($name, '/').'"[^>]*?\svalue="([^"]*)"/', $html, $m) ? html_entity_decode($m[1], ENT_QUOTES | ENT_HTML5, 'UTF-8') : ''; };
    $button = '';
    foreach (['place-label', 'reserve-label', 'earnings-label'] as $key) if (preg_match('/<span data-q="'.$key.'">(.*?)<\/span>/s', $html, $m)) { $button = $text($m[1]); break; }
    $line = preg_match('/<p class="co-total-line" data-q="total-line">(.*?)<\/p>/s', $html, $m) ? $text($m[1]) : '';
    $summaryTotal = preg_match('/<div class="tot"><span>(.*?)<\/span><span>(.*?)<\/span><\/div>/s', $html, $m) ? [$text($m[1]), $text($m[2])] : ['', ''];
    $alerts = [];
    if (preg_match_all('/<div class="auth-alert[^"]*"[^>]*>(.*?)<\/div>/s', $html, $all)) foreach ($all[1] as $a) if ($text($a) !== '') $alerts[] = $text($a);
    $state = preg_match('/<select name="state".*?<\/select>/s', $html, $sel) && preg_match('/<option value="([^"]*)" selected/', $sel[0], $opt) ? $opt[1] : '';
    return ['csrf'=>$field('csrf'), 'token'=>$field('checkout_token'), 'shown_total'=>$field('shown_total'), 'shown_shipping'=>$field('shown_shipping'), 'button'=>$button, 'line'=>$line,
        'summary_label'=>$summaryTotal[0], 'summary_total'=>$summaryTotal[1], 'alert'=>implode(' | ', $alerts), 'state'=>$state, 'zip'=>$field('zip'), 'city'=>$field('city'), 'phone'=>$field('phone'),
        'summary_position'=>strpos($html, 'data-q="summary"'), 'line_position'=>strpos($html, 'data-q="total-line"'), 'button_position'=>strpos($html, 'co-submit')];
}
/* button, line above it, summary and posted total all name the same firm amount */
function cg_agree(array $p, float $total, string $currency): bool {
    $money = money_in($total, $currency);
    return str_ends_with($p['button'], $money) && str_contains($p['line'], 'Total '.$money) && $p['summary_label'] === 'Total' && $p['summary_total'] === $money && abs((float)$p['shown_total'] - $total) < 0.005;
}

/* ---- a US guest ---- */
$guest = [];
cg_request('GET', $base.'/m/add.php?id=900041', [], $guest);
$first = cg_request('GET', $base.'/m/checkout.php', [], $guest);
$p = cg_page($first['body']);
$estimateTotal = 30.00 + $rateRestUs;
cg_check('checkout opens for a guest with one bottle', $first['status'] === 200 && $p['csrf'] !== '' && (bool)preg_match('/^[a-f0-9]{32}$/', $p['token']), 'status '.$first['status']);
cg_check('first load with no address: an estimate, and no amount on the button', $p['summary_label'] === 'Estimated total' && $p['summary_total'] === money_in($estimateTotal, 'USD') && !preg_match('/\d/', $p['button']) && str_contains($p['line'], 'Estimated total '.money_in($estimateTotal, 'USD')), $p['button'].' / '.$p['line'].' / '.$p['summary_label'].' '.$p['summary_total']);
cg_check('the total sits above the button in the page, ahead of the order summary', $p['line_position'] !== false && $p['button_position'] !== false && $p['line_position'] < $p['button_position'] && $p['button_position'] < $p['summary_position']);
$csrf = $p['csrf'];
$requote = static function (array $fields) use ($base, &$guest, &$csrf): array { $r = cg_request('POST', $base.'/m/checkout.php', $fields + ['csrf'=>$csrf, 'act'=>'country', 'country'=>'US'], $guest); return cg_page($r['body']); };
$ak = $requote(['state'=>'AK', 'zip'=>'99501', 'city'=>'Anchorage']);
cg_check('choosing Alaska: button, total line, summary and posted total all change to the same amount', cg_agree($ak, 30.00 + $rateAk, 'USD') && abs((float)$ak['shown_shipping'] - $rateAk) < 0.005, $ak['button'].' / '.$ak['line'].' / '.$ak['summary_total'].' / '.$ak['shown_total']);
$tx = $requote(['state'=>'Texas', 'zip'=>'75038', 'city'=>'Irving']);
cg_check('back to Texas (typed as a name): all four change again, together', cg_agree($tx, 30.00 + $rateDallas, 'USD') && $tx['state'] === 'TX', $tx['button'].' / '.$tx['summary_total'].' / '.$tx['shown_total']);
$again = cg_page(cg_request('GET', $base.'/m/checkout.php', [], $guest)['body']);
cg_check('a reload prices the address typed earlier and shows it in the fields', cg_agree($again, 30.00 + $rateDallas, 'USD') && $again['state'] === 'TX' && $again['zip'] === '75038' && $again['city'] === 'Irving');
cg_check('nothing was ordered by any of that', (int)cg_scalar($db, 'SELECT COUNT(*) FROM m_checkout_submissions') === 0);

/* a stale total is refused */
$staleEmail = 'co-stale-'.$run.'@example.test';
$order = static fn(string $email, array $page, array $extra): array => $extra + ['csrf'=>$page['csrf'], 'checkout_token'=>$page['token'], 'country'=>'US', 'email'=>$email, 'fname'=>'Guard', 'lname'=>'Test', 'address'=>'1 Test Way', 'city'=>'Anchorage', 'state'=>'AK', 'zip'=>'99501', 'phone'=>'2145550100', 'reserve'=>'1', 'shown_total'=>$page['shown_total'], 'shown_shipping'=>$page['shown_shipping']];
$qtyBefore = (int)cg_scalar($db, 'SELECT qty FROM eshop_products WHERE product_id=900041');
$stale = cg_request('POST', $base.'/m/checkout.php', $order($staleEmail, $again, []), $guest);   /* the page showed Texas; the form now says Alaska */
$sp = cg_page($stale['body']);
cg_check('a posted total that no longer matches places no order', $stale['status'] === 200 && $stale['location'] === '' && (int)cg_scalar($db, 'SELECT COUNT(*) FROM m_orders WHERE email='.cg_q($db, $staleEmail)) === 0 && (int)cg_scalar($db, 'SELECT COUNT(*) FROM m_payment_intents WHERE customer_snapshot LIKE '.cg_q($db, '%'.$staleEmail.'%')) === 0 && (int)cg_scalar($db, 'SELECT qty FROM eshop_products WHERE product_id=900041') === $qtyBefore);
cg_check('the page says the total changed and why', str_contains($sp['alert'], 'Your total changed from '.money_in(30.00 + $rateDallas, 'USD').' to '.money_in(30.00 + $rateAk, 'USD')) && str_contains($sp['alert'], 'delivery to Alaska costs '.money_in($rateAk, 'USD')), $sp['alert']);
cg_check('and comes back with the new total everywhere, with what was typed kept', cg_agree($sp, 30.00 + $rateAk, 'USD') && $sp['state'] === 'AK' && $sp['phone'] === '2145550100' && $sp['token'] !== $again['token']);
$noTotal = $order($staleEmail, $sp, []); unset($noTotal['shown_total'], $noTotal['shown_shipping']);
$np = cg_page(cg_request('POST', $base.'/m/checkout.php', $noTotal, $guest)['body']);
cg_check('a form that posts no total at all places no order either', str_contains($np['alert'], 'out of date') && (int)cg_scalar($db, 'SELECT COUNT(*) FROM m_orders WHERE email='.cg_q($db, $staleEmail)) === 0);
$noToken = $order($staleEmail, $np, []); unset($noToken['checkout_token']);
$tp = cg_page(cg_request('POST', $base.'/m/checkout.php', $noToken, $guest)['body']);
cg_check('nor does a form without its one-time token', str_contains($tp['alert'], 'out of date') && (int)cg_scalar($db, 'SELECT COUNT(*) FROM m_orders WHERE email='.cg_q($db, $staleEmail)) === 0);

/* a double click: the reserve path */
$dblEmail = 'co-double-'.$run.'@example.test';
[$a, $b] = cg_twice($base.'/m/checkout.php', $order($dblEmail, $tp, []), $guest);
$placedRefs = array_column($db->query('SELECT ref FROM m_orders WHERE email='.cg_q($db, $dblEmail))->fetch_all(MYSQLI_ASSOC), 'ref');
cg_check('two identical POSTs at the same moment make one order', count($placedRefs) === 1, count($placedRefs).' orders');
cg_check('both are sent to that order', $a['status'] === 303 && $b['status'] === 303 && $a['location'] === $b['location'] && str_ends_with($a['location'], '/m/thankyou.php?ref='.($placedRefs[0] ?? 'none')), $a['status'].' '.$a['location'].' | '.$b['status'].' '.$b['location']);
cg_check('one confirmation email, at the total the page showed', (int)cg_scalar($db, 'SELECT COUNT(*) FROM m_email_queue WHERE to_email='.cg_q($db, $dblEmail)) === 1 && abs((float)cg_scalar($db, 'SELECT total FROM m_orders WHERE email='.cg_q($db, $dblEmail)) - (30.00 + $rateAk)) < 0.005);
$thanks = cg_request('GET', $base.'/m/thankyou.php?ref='.($placedRefs[0] ?? ''), [], $guest);
cg_check('the thank-you page opens for that shopper and the bag is empty', $thanks['status'] === 200 && str_contains($thanks['body'], (string)($placedRefs[0] ?? 'none')) && cg_request('GET', $base.'/m/checkout.php', [], $guest)['location'] !== '');
$third = cg_request('POST', $base.'/m/checkout.php', $order($dblEmail, $tp, []), $guest);
cg_check('the same form sent again later lands on the same order, not a new one', $third['status'] === 303 && $third['location'] === $a['location'] && (int)cg_scalar($db, 'SELECT COUNT(*) FROM m_orders WHERE email='.cg_q($db, $dblEmail)) === 1);
$stranger = [];
cg_request('GET', $base.'/m/add.php?id=900041', [], $stranger);
$strangerPage = cg_page(cg_request('GET', $base.'/m/checkout.php', [], $stranger)['body']);
$replay = $order('co-stranger-'.$run.'@example.test', $strangerPage, ['checkout_token'=>$tp['token'], 'state'=>'', 'city'=>'', 'zip'=>'']);
$replayed = cg_request('POST', $base.'/m/checkout.php', $replay, $stranger);
cg_check('that token in someone else\'s session finds nothing', $replayed['status'] === 200 && $replayed['location'] === '');

/* a second, different order from the same shopper */
cg_request('GET', $base.'/m/add.php?id=900042', [], $guest);
$next = cg_page(cg_request('GET', $base.'/m/checkout.php', [], $guest)['body']);
$second = cg_request('POST', $base.'/m/checkout.php', $order($dblEmail, $next, []), $guest);
cg_check('a new page carries a new token and places a new order', $next['token'] !== $tp['token'] && $second['status'] === 303 && $second['location'] !== $a['location'] && (int)cg_scalar($db, 'SELECT COUNT(*) FROM m_orders WHERE email='.cg_q($db, $dblEmail)) === 2);

/* ---- Nigeria: bank transfer ---- */
/* The country is never chosen at checkout (owner, 2026-12-02): it is where the visitor is. A posted country changes
   nothing, the page shows the country as words, and the United States and Nigeria never share a payment route. */
$usOnly = [];
cg_request('GET', $base.'/m/add.php?id=900041', [], $usOnly);
$usFirstBody = cg_request('GET', $base.'/m/checkout.php', [], $usOnly)['body'];
$usFirst = cg_page($usFirstBody);
$usPosted = cg_page(cg_request('POST', $base.'/m/checkout.php', ['csrf'=>$usFirst['csrf'], 'act'=>'country', 'country'=>'NG'], $usOnly)['body']);
cg_check('checkout has no country or currency list: the country is shown as words', strpos($usFirstBody, '<select name="country"') === false && strpos($usFirstBody, '(USD)') === false && strpos($usFirstBody, '(NGN)') === false && strpos($usFirstBody, 'id="co-country" data-country="US"') !== false);
cg_check('a country posted to checkout from a United States visit changes nothing: the order stays in dollars', $usPosted['summary_total'] !== '' && strpos($usPosted['summary_total'], '$') !== false && $usPosted['summary_total'] === $usFirst['summary_total'], $usPosted['summary_total'].' / '.$usFirst['summary_total']);
cg_check('one payment route per launch country: the United States pays by PayPal only, Nigeria never by PayPal',
    payment_method_allowed_in('paypal', 'US') && !payment_method_allowed_in('paystack', 'US') && !payment_method_allowed_in('bank_transfer', 'US') && !payment_method_allowed_in('earnings', 'US')
    && !payment_method_allowed_in('paypal', 'NG') && payment_method_allowed_in('paystack', 'NG') && payment_method_allowed_in('bank_transfer', 'NG') && payment_method_allowed_in('earnings', 'NG')
    && payment_method_allowed_in('paypal', 'GH'));
$usMethods = array_column(payment_methods_for($usRow, 50.0, true), 'method'); $ngMethods = array_column(payment_methods_for($ngRow, 50000.0, true), 'method');
cg_check('the methods offered follow that rule whatever is ticked in Payment settings', !array_diff($usMethods, ['paypal']) && !in_array('paypal', $ngMethods, true), implode(',', $usMethods).' / '.implode(',', $ngMethods));
cg_check('a bank transfer is refused for a United States order at the point it starts', (bank_transfer_reserve(['total'=>10, 'items'=>[['id'=>900041,'qty'=>1]]], ['email'=>'x@example.test'], $usRow, 'USD')['code'] ?? '') === 'bank_transfer_country_unsupported' || !bank_transfer_enabled());

$ng = [];   /* a visitor in Nigeria (the test reaches Nigeria through the staff address ?shop_country=NG) */
cg_request('GET', $base.'/m/add.php?id=900041&shop_country=NG', [], $ng);
$ngFirst = cg_page(cg_request('GET', $base.'/m/checkout.php', [], $ng)['body']);
$ngCountry = cg_page(cg_request('POST', $base.'/m/checkout.php', ['csrf'=>$ngFirst['csrf'], 'act'=>'country', 'country'=>'NG'], $ng)['body']);
$ngUnit = (float)price_unit(product(900041), 'retail', $ngRow)['local'];
$ngTotal = static function (float $shipping) use ($ngUnit, $ngRow): float { $vat = pricing_vat_rate($ngRow); return round($ngUnit + $shipping + ($vat > 0 ? round($ngUnit * $vat / 100, 0) : 0), 0); };
cg_check('Nigeria with no state: an estimate in naira, no amount on the button', $ngCountry['summary_label'] === 'Estimated total' && $ngCountry['summary_total'] === money_in($ngTotal($rateRestNg), 'NGN') && $ngCountry['button'] === 'Place order', $ngCountry['button'].' / '.$ngCountry['summary_total']);
$ngQuote = static function (array $fields) use ($base, &$ng, $ngFirst): array { return cg_page(cg_request('POST', $base.'/m/checkout.php', $fields + ['csrf'=>$ngFirst['csrf'], 'act'=>'country', 'country'=>'NG'], $ng)['body']); };
$lagos = $ngQuote(['state'=>'Lagos', 'city'=>'Ikeja', 'zip'=>'']);
cg_check('Lagos: button, total line, summary and posted total agree', cg_agree($lagos, $ngTotal($rateLagos), 'NGN'), $lagos['button'].' / '.$lagos['summary_total'].' / '.$lagos['shown_total']);
$kano = $ngQuote(['state'=>'Kano', 'city'=>'Kano', 'zip'=>'']);
cg_check('a state priced by the rest-of-country zone is a firm price once chosen, not an estimate', cg_agree($kano, $ngTotal($rateRestNg), 'NGN'), $kano['button'].' / '.$kano['summary_label']);
$lagos = $ngQuote(['state'=>'Lagos', 'city'=>'Ikeja', 'zip'=>'']);
$ngEmail = 'co-ng-'.$run.'@example.test';
$ngOrder = static fn(array $page, array $extra = []): array => $extra + ['csrf'=>$page['csrf'], 'checkout_token'=>$page['token'], 'country'=>'NG', 'email'=>$ngEmail, 'fname'=>'Ada', 'lname'=>'Guard', 'address'=>'1 Marina', 'city'=>'Ikeja', 'state'=>'Lagos', 'zip'=>'', 'phone'=>'0803'.random_int(1000000, 9999999), 'method'=>'bank_transfer', 'shown_total'=>$page['shown_total'], 'shown_shipping'=>$page['shown_shipping']];
$ngStale = cg_request('POST', $base.'/m/checkout.php', $ngOrder($lagos, ['shown_total'=>$kano['shown_total'], 'shown_shipping'=>$kano['shown_shipping']]), $ng);
$ngStalePage = cg_page($ngStale['body']);
cg_check('Nigeria: a stale total reserves nothing and holds no stock', $ngStale['location'] === '' && str_contains($ngStalePage['alert'], 'delivery to Lagos costs') && (int)cg_scalar($db, 'SELECT COUNT(*) FROM m_orders WHERE email='.cg_q($db, $ngEmail)) === 0 && (int)cg_scalar($db, 'SELECT COUNT(*) FROM m_bank_transfer_orders WHERE email='.cg_q($db, $ngEmail)) === 0, $ngStalePage['alert']);
$ngFields = $ngOrder($ngStalePage);
$qtyNg = (int)cg_scalar($db, 'SELECT qty FROM eshop_products WHERE product_id=900041');
[$na, $nb] = cg_twice($base.'/m/checkout.php', $ngFields, $ng);
cg_check('bank transfer: a double click reserves one order with one payment reference', (int)cg_scalar($db, 'SELECT COUNT(*) FROM m_orders WHERE email='.cg_q($db, $ngEmail)) === 1 && (int)cg_scalar($db, 'SELECT COUNT(*) FROM m_bank_transfer_orders WHERE email='.cg_q($db, $ngEmail)) === 1 && $na['status'] === 303 && $na['location'] === $nb['location'] && str_contains($na['location'], '/m/thankyou.php?ref=UP-'), $na['status'].' '.$na['location'].' | '.$nb['status'].' '.$nb['location']);
cg_check('stock is held once and one email goes out', (int)cg_scalar($db, 'SELECT qty FROM eshop_products WHERE product_id=900041') === $qtyNg - 1 && (int)cg_scalar($db, 'SELECT COUNT(*) FROM m_email_queue WHERE to_email='.cg_q($db, $ngEmail)) === 1);
cg_check('the order is at the total the page showed', abs((float)cg_scalar($db, 'SELECT total FROM m_orders WHERE email='.cg_q($db, $ngEmail)) - $ngTotal($rateLagos)) < 0.005);

/* ---- a signed-in shopper with a saved address ---- */
$createdUsers = false;
if ((int)cg_scalar($db, "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name='guest_registration'") === 0) {
    $createdUsers = true;
    cg_sql($db, "CREATE TABLE guest_registration (id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, user_id VARCHAR(110) NOT NULL, ref_id VARCHAR(110) NOT NULL DEFAULT '', nom_id VARCHAR(110) NOT NULL DEFAULT '', username VARCHAR(190) NOT NULL DEFAULT '', password VARCHAR(255) NOT NULL, first_name VARCHAR(80) NOT NULL DEFAULT '', last_name VARCHAR(80) NOT NULL DEFAULT '', email VARCHAR(190) NOT NULL, telephone VARCHAR(60) NOT NULL DEFAULT '', admin_status VARCHAR(8) NOT NULL DEFAULT '0', user_status VARCHAR(8) NOT NULL DEFAULT '0', registration_date DATETIME NULL, reg_from VARCHAR(40) NOT NULL DEFAULT 'storefront', UNIQUE KEY uq_guest_user (user_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}
$userId = 'COGUARD'.strtoupper($run); $userEmail = 'co-saved-'.$run.'@example.test'; $password = 'Guard-'.bin2hex(random_bytes(6));
$hash = password_hash($password, PASSWORD_DEFAULT);
$insertUser = $db->prepare("INSERT INTO guest_registration (user_id,username,password,first_name,last_name,email,telephone,registration_date) VALUES (?,?,?,'Saved','Address',?,'',NOW())");
$insertUser->bind_param('ssss', $userId, $userEmail, $hash, $userEmail);
$signedInReady = $insertUser->execute();
if ($signedInReady) {
    address_save($userId, $userEmail, ['name'=>'Saved Address', 'line1'=>'1 Test Way', 'city'=>'Irving', 'state'=>'TX', 'zip'=>'75038', 'phone'=>'2145550199', 'is_default'=>1]);
    $member = [];
    $loginPage = cg_request('GET', $base.'/m/login.php', [], $member);
    $loginCsrf = preg_match('/name="csrf" value="([^"]*)"/', $loginPage['body'], $m) ? $m[1] : '';
    $login = cg_request('POST', $base.'/m/login.php', ['csrf'=>$loginCsrf, 'login'=>$userEmail, 'password'=>$password], $member);
    cg_request('GET', $base.'/m/add.php?id=900041', [], $member);
    $saved = cg_page(cg_request('GET', $base.'/m/checkout.php', [], $member)['body']);
    cg_check('a signed-in shopper is priced from the saved address on the first load: a firm total, on the button too', $login['status'] === 302 && cg_agree($saved, 30.00 + $rateDallas, 'USD') && $saved['state'] === 'TX' && $saved['zip'] === '75038', 'login '.$login['status'].' / '.$saved['button'].' / '.$saved['summary_label'].' '.$saved['summary_total']);
    cg_check('and the phone saved with that address is filled in', $saved['phone'] === '2145550199', $saved['phone']);
} else {
    cg_check('a signed-in shopper could be set up for the saved-address check', false, $db->error);
}

/* ---- emptying the address ---- */
$blank = [];
cg_request('GET', $base.'/m/add.php?id=900041', [], $blank);
$blankFirst = cg_page(cg_request('GET', $base.'/m/checkout.php', [], $blank)['body']);
$blankQuote = static fn(array $fields): array => cg_page(cg_request('POST', $base.'/m/checkout.php', $fields + ['csrf'=>$blankFirst['csrf'], 'act'=>'country', 'country'=>'US'], $blank)['body']);
$blankAk = $blankQuote(['state'=>'AK', 'zip'=>'99501', 'city'=>'Anchorage']);
$blankNone = $blankQuote(['state'=>'', 'zip'=>'', 'city'=>'']);
cg_check('emptying the state, ZIP and city goes back to an estimate with no amount on the button, not the price of the address typed before', cg_agree($blankAk, 30.00 + $rateAk, 'USD') && $blankNone['summary_label'] === 'Estimated total' && $blankNone['summary_total'] === money_in($estimateTotal, 'USD') && !preg_match('/\d/', $blankNone['button']) && $blankNone['state'] === '', $blankNone['button'].' / '.$blankNone['summary_label'].' '.$blankNone['summary_total']);

/* ================= PayPal and Paystack over HTTP, against stand-ins for the two providers =================
   A second web server with keys set. Its calls to PayPal and Paystack go to tests/fixtures/checkout_gateway_stub.php,
   which answers the way each provider documents and logs every call. No test reaches the network. */
$stubDir = sys_get_temp_dir().'/checkout-stub-'.$run;
@mkdir($stubDir, 0700, true);
$stubCalls = static function (string $provider, string $call = '') use ($stubDir): array {
    $out = [];
    foreach ((array)@file($stubDir.'/calls.log', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $entry = json_decode((string)$line, true);
        if (is_array($entry) && $entry['provider'] === $provider && ($call === '' || $entry['call'] === $call)) $out[] = $entry;
    }
    return $out;
};
$gatewayPort = $port + 1;
$gatewayEnv = array_merge(getenv(), ['PHP_CLI_SERVER_WORKERS'=>'6', 'CHECKOUT_STUB_DIR'=>$stubDir,
    'PAYPAL_CLIENT_ID'=>'test-client-id', 'PAYPAL_SECRET'=>'test-client-secret', 'PAYPAL_WEBHOOK_ID'=>'WH-TEST', 'PAYPAL_MERCHANT_ID'=>'MERCHANT-TEST', 'PAYPAL_ENV'=>'sandbox',
    'PAYSTACK_SECRET_KEY'=>'sk_test_checkout_guard_0002', 'PAYSTACK_PUBLIC_KEY'=>'pk_test_checkout_guard_0002']);
$gateway = proc_open([PHP_BINARY, '-d', 'display_errors=0', '-d', 'auto_prepend_file='.__DIR__.'/fixtures/checkout_gateway_stub.php', '-S', '127.0.0.1:'.$gatewayPort, '-t', dirname(__DIR__)], [0=>['pipe', 'r'], 1=>['file', '/dev/null', 'a'], 2=>['file', '/dev/null', 'a']], $gatewayPipes, null, $gatewayEnv);
$gatewayUp = false;
for ($i = 0; $i < 60 && !$gatewayUp; $i++) { $socket = @fsockopen('127.0.0.1', $gatewayPort, $errno, $errstr, 0.2); if ($socket) { fclose($socket); $gatewayUp = true; } else usleep(100000); }
cg_check('the web server with PayPal and Paystack keys is running', $gatewayUp);
$gw = 'http://127.0.0.1:'.$gatewayPort;
$json = static fn(array $response): array => (array)json_decode($response['body'], true);

/* ---- PayPal: the United States ---- */
$pp = [];
$ppEmail = 'co-paypal-'.$run.'@example.test';
cg_request('GET', $gw.'/m/add.php?id=900041', [], $pp);
$ppFirst = cg_request('GET', $gw.'/m/checkout.php', [], $pp);
$ppPage = cg_page($ppFirst['body']);
cg_check('with PayPal ready the US page offers the PayPal buttons and no "reserve" button', str_contains($ppFirst['body'], 'id="paypal-buttons"') && str_contains($ppFirst['body'], 'id="pp-err"') && !str_contains($ppFirst['body'], 'name="reserve"') && str_contains($ppPage['line'], 'Estimated total'));
$ppQuote = static fn(array $fields): array => cg_page(cg_request('POST', $gw.'/m/checkout.php', $fields + ['csrf'=>$ppPage['csrf'], 'act'=>'country', 'country'=>'US'], $pp)['body']);
$ppForm = static fn(array $page, array $extra = []): array => $extra + ['csrf'=>$ppPage['csrf'], 'checkout_token'=>$page['token'], 'country'=>'US', 'email'=>$ppEmail, 'fname'=>'Pay', 'lname'=>'Pal', 'address'=>'1 Test Way', 'city'=>'Anchorage', 'state'=>'AK', 'zip'=>'99501', 'phone'=>'2145550100', 'shown_total'=>$page['shown_total'], 'shown_shipping'=>$page['shown_shipping']];
$ppIntents = static fn(): int => (int)cg_scalar($db, "SELECT COUNT(*) FROM m_payment_intents WHERE provider='paypal' AND customer_snapshot LIKE ".cg_q($db, '%'.$ppEmail.'%'));
$ppTx = $ppQuote(['state'=>'TX', 'zip'=>'75038', 'city'=>'Irving']);
$noPhone = cg_request('POST', $gw.'/m/paypal.php?action=create', $ppForm($ppTx, ['phone'=>'']), $pp);
$noState = cg_request('POST', $gw.'/m/paypal.php?action=create', $ppForm($ppTx, ['state'=>'']), $pp);
$badEmail = cg_request('POST', $gw.'/m/paypal.php?action=create', $ppForm($ppTx, ['email'=>'not-an-email']), $pp);
cg_check('PayPal create answers with the reason for the page to show: a missing phone, a missing state, a bad email', $noPhone['status'] === 422 && ($json($noPhone)['error'] ?? '') === 'Enter a phone number we can reach you on for delivery.' && $noState['status'] === 422 && ($json($noState)['error'] ?? '') === 'Complete the shipping address before paying.' && $badEmail['status'] === 422 && ($json($badEmail)['error'] ?? '') === 'Enter a valid email address.', $noPhone['body'].' | '.$noState['body'].' | '.$badEmail['body']);
$ppStale = cg_request('POST', $gw.'/m/paypal.php?action=create', $ppForm($ppTx), $pp);   /* the page showed Texas; the form now says Alaska */
$ppStaleJson = $json($ppStale);
cg_check('PayPal create with a total that no longer matches is refused with both totals and the reason', $ppStale['status'] === 409 && ($ppStaleJson['total_changed'] ?? false) === true && str_contains((string)($ppStaleJson['error'] ?? ''), 'Your total changed from '.money_in(30.00 + $rateDallas, 'USD').' to '.money_in(30.00 + $rateAk, 'USD')) && str_contains((string)$ppStaleJson['error'], 'delivery to Alaska costs '.money_in($rateAk, 'USD')) && str_contains((string)$ppStaleJson['error'], 'press the PayPal button again'), $ppStale['status'].' '.$ppStale['body']);
cg_check('and it starts nothing: no intent, no stock hold, no order at PayPal', $ppIntents() === 0 && $stubCalls('paypal') === []);
$ppAk = $ppQuote(['state'=>'AK', 'zip'=>'99501', 'city'=>'Anchorage']);
$ppQty = (int)cg_scalar($db, 'SELECT qty FROM eshop_products WHERE product_id=900041');
$ppCreate = cg_request('POST', $gw.'/m/paypal.php?action=create', $ppForm($ppAk), $pp);
$ppOrderId = (string)($json($ppCreate)['id'] ?? '');
$ppCreated = $stubCalls('paypal', 'create');
cg_check('with the total the page shows, PayPal is asked for exactly that amount', $ppCreate['status'] === 200 && $ppOrderId !== '' && count($ppCreated) === 1 && $ppCreated[0]['id'] === $ppOrderId && $ppCreated[0]['amount'] === $ppAk['shown_total'] && $ppCreated[0]['amount'] === number_format(30.00 + $rateAk, 2, '.', '') && $ppCreated[0]['currency'] === 'USD', $ppCreate['status'].' '.$ppCreate['body']);
cg_check('nothing is an order yet: only PayPal\'s confirmation makes one', $ppIntents() === 1 && (int)cg_scalar($db, 'SELECT COUNT(*) FROM m_orders WHERE email='.cg_q($db, $ppEmail)) === 0);
$ppCapture = cg_request('POST', $gw.'/m/paypal.php?action=capture', ['csrf'=>$ppPage['csrf'], 'order'=>$ppOrderId], $pp);
$ppRef = (string)($json($ppCapture)['ref'] ?? '');
$ppCaptured = $stubCalls('paypal', 'capture');
cg_check('the capture asks PayPal for the full reply and the payment becomes a paid order (the audit blocker: it used to be parked with no order)', $ppCapture['status'] === 200 && ($json($ppCapture)['ok'] ?? false) === true && (bool)preg_match('/^UP-[A-F0-9]{8}$/', $ppRef) && count($ppCaptured) === 1 && $ppCaptured[0]['full'] === true && $stubCalls('paypal', 'get') === [], $ppCapture['status'].' '.$ppCapture['body']);
cg_check('the paid order is at the total the page showed, with the capture on it', cg_scalar($db, "SELECT CONCAT(status,':',payment_status,':',total,':',amount_captured,':',paypal_capture_id) FROM m_orders WHERE ref=".cg_q($db, $ppRef)) === 'paid:captured:'.$ppAk['shown_total'].':'.$ppAk['shown_total'].':'.($ppCaptured[0]['capture_id'] ?? 'none') && (int)cg_scalar($db, 'SELECT qty FROM eshop_products WHERE product_id=900041') === $ppQty - 1);
$ppAgain = cg_request('POST', $gw.'/m/paypal.php?action=capture', ['csrf'=>$ppPage['csrf'], 'order'=>$ppOrderId], $pp);
cg_check('capturing the same PayPal order again returns that order and charges nothing more', ($json($ppAgain)['ref'] ?? '') === $ppRef && ($json($ppAgain)['duplicate'] ?? false) === true && count($stubCalls('paypal', 'capture')) === 1 && (int)cg_scalar($db, 'SELECT COUNT(*) FROM m_orders WHERE email='.cg_q($db, $ppEmail)) === 1);
/* a payment through PayPal: bag, checkout page, create, capture */
$ppPay = static function () use ($gw, &$pp, $ppQuote, $ppForm, $json): array {
    cg_request('GET', $gw.'/m/add.php?id=900041', [], $pp);
    cg_request('GET', $gw.'/m/checkout.php', [], $pp);
    $page = $ppQuote(['state'=>'AK', 'zip'=>'99501', 'city'=>'Anchorage']);
    $create = cg_request('POST', $gw.'/m/paypal.php?action=create', $ppForm($page), $pp);
    $id = (string)($json($create)['id'] ?? '');
    $capture = cg_request('POST', $gw.'/m/paypal.php?action=capture', ['csrf'=>$ppForm($page)['csrf'], 'order'=>$id], $pp);
    return ['id'=>$id, 'status'=>$capture['status'], 'json'=>$json($capture)];
};
file_put_contents($stubDir.'/paypal-minimal-only', '1');
$ppMinimal = $ppPay();
@unlink($stubDir.'/paypal-minimal-only');
$minimalCapture = array_values(array_filter($stubCalls('paypal', 'capture'), static fn($c) => $c['id'] === $ppMinimal['id']));
cg_check('when PayPal answers with its minimal reply anyway, the order is looked up at PayPal and the payment still becomes a paid order', $ppMinimal['status'] === 200 && ($ppMinimal['json']['ok'] ?? false) === true && count($minimalCapture) === 1 && $minimalCapture[0]['full'] === false && array_column($stubCalls('paypal', 'get'), 'id') === [$ppMinimal['id']]
    && cg_scalar($db, "SELECT CONCAT(status,':',payment_status) FROM m_orders WHERE ref=".cg_q($db, (string)($ppMinimal['json']['ref'] ?? ''))) === 'paid:captured', $ppMinimal['status'].' '.json_encode($ppMinimal['json']));
file_put_contents($stubDir.'/paypal-payee', 'SOMEONE-ELSE');
$ppWrong = $ppPay();
@unlink($stubDir.'/paypal-payee');
$wrongIntent = $db->query("SELECT status,failure_code,order_ref FROM m_payment_intents WHERE provider='paypal' AND provider_order_id=".cg_q($db, $ppWrong['id']))->fetch_assoc() ?: [];
cg_check('a payment PayPal says went to another merchant is never marked paid: it is parked for review with no order', $ppWrong['status'] === 202 && ($ppWrong['json']['ok'] ?? true) === false && ($ppWrong['json']['pending'] ?? false) === true && ($wrongIntent['status'] ?? '') === 'manual_review' && ($wrongIntent['failure_code'] ?? '') === 'merchant_mismatch'
    && (int)cg_scalar($db, 'SELECT COUNT(*) FROM m_orders WHERE ref='.cg_q($db, (string)($wrongIntent['order_ref'] ?? 'none'))) === 0 && (int)cg_scalar($db, 'SELECT COUNT(*) FROM m_orders WHERE email='.cg_q($db, $ppEmail)) === 2, $ppWrong['status'].' '.json_encode($ppWrong['json']).' '.json_encode($wrongIntent));

/* ---- Paystack: Nigeria ---- */
$saveSetting('payments.paystack_enabled', true);
$ps = [];
$psEmail = 'co-paystack-'.$run.'@example.test';
cg_request('GET', $gw.'/m/add.php?id=900041&shop_country=NG', [], $ps);
$psFirst = cg_page(cg_request('GET', $gw.'/m/checkout.php', [], $ps)['body']);
$psCountry = cg_request('POST', $gw.'/m/checkout.php', ['csrf'=>$psFirst['csrf'], 'act'=>'country', 'country'=>'NG'], $ps);
$psQuote = static fn(array $fields): array => cg_page(cg_request('POST', $gw.'/m/checkout.php', $fields + ['csrf'=>$psFirst['csrf'], 'act'=>'country', 'country'=>'NG'], $ps)['body']);
$psKano = $psQuote(['state'=>'Kano', 'city'=>'Kano', 'zip'=>'']);
$psLagos = $psQuote(['state'=>'Lagos', 'city'=>'Ikeja', 'zip'=>'']);
cg_check('with Paystack ready the Nigeria page offers it', str_contains($psCountry['body'], 'name="method" value="paystack"') && cg_agree($psLagos, $ngTotal($rateLagos), 'NGN'));
$psOrder = static fn(array $page, array $extra = []): array => $extra + ['csrf'=>$page['csrf'], 'checkout_token'=>$page['token'], 'country'=>'NG', 'email'=>$psEmail, 'fname'=>'Ada', 'lname'=>'Stack', 'address'=>'1 Marina', 'city'=>'Ikeja', 'state'=>'Lagos', 'zip'=>'', 'phone'=>'08031234567', 'method'=>'paystack', 'shown_total'=>$page['shown_total'], 'shown_shipping'=>$page['shown_shipping']];
$psIntents = static fn(): int => (int)cg_scalar($db, "SELECT COUNT(*) FROM m_payment_intents WHERE provider='paystack' AND customer_snapshot LIKE ".cg_q($db, '%'.$psEmail.'%'));
$psStale = cg_request('POST', $gw.'/m/checkout.php', $psOrder($psLagos, ['shown_total'=>$psKano['shown_total'], 'shown_shipping'=>$psKano['shown_shipping']]), $ps);
$psStalePage = cg_page($psStale['body']);
cg_check('Paystack: a stale total starts no payment and holds no stock', $psStale['status'] === 200 && $psStale['location'] === '' && str_contains($psStalePage['alert'], 'delivery to Lagos costs') && $psIntents() === 0 && $stubCalls('paystack') === [], $psStalePage['alert']);
$psQty = (int)cg_scalar($db, 'SELECT qty FROM eshop_products WHERE product_id=900041');
$psFields = $psOrder($psStalePage);
[$pa, $pb] = cg_twice($gw.'/m/checkout.php', $psFields, $ps);
$psStarted = $stubCalls('paystack', 'initialize');
cg_check('Paystack: a double click starts one payment and both clicks go to the same Paystack page', $psIntents() === 1 && count($psStarted) === 1 && $pa['status'] === 303 && $pb['status'] === 303 && $pa['location'] === $pb['location'] && str_starts_with($pa['location'], 'https://checkout.paystack.com/stub'), $pa['status'].' '.$pa['location'].' | '.$pb['status'].' '.$pb['location'].' | '.count($psStarted).' started');
cg_check('Paystack is asked for the total the page showed, and stock is held once', (int)($psStarted[0]['amount'] ?? 0) === (int)round($ngTotal($rateLagos) * 100) && ($psStarted[0]['currency'] ?? '') === 'NGN' && (int)cg_scalar($db, 'SELECT qty FROM eshop_products WHERE product_id=900041') === $psQty - 1);
$pc = cg_request('POST', $gw.'/m/checkout.php', $psFields, $ps);
cg_check('the same form sent again later goes to that Paystack page, not a new payment', $pc['status'] === 303 && $pc['location'] === $pa['location'] && $psIntents() === 1 && count($stubCalls('paystack', 'initialize')) === 1);
cg_check('no Paystack order exists until Paystack confirms the charge', (int)cg_scalar($db, 'SELECT COUNT(*) FROM m_orders WHERE email='.cg_q($db, $psEmail)) === 0);
$saveSetting('payments.paystack_enabled', false);
if (is_resource($gateway)) { proc_terminate($gateway); proc_close($gateway); }
foreach ((array)glob($stubDir.'/*') as $__file) @unlink((string)$__file);
@rmdir($stubDir);

/* ---- the page itself ---- */
$src = (string)file_get_contents(__DIR__.'/../m/checkout.php');
cg_check('the re-quote replaces every marked figure from one reply, not only the summary', str_contains($src, "d.querySelectorAll('[data-q]')") && !str_contains($src, "d.querySelector('aside')"));
cg_check('the button shows "Placing your order" and later clicks do nothing', str_contains($src, 'Placing your order') && str_contains($src, 'if(sent){e.preventDefault();return;}'));
cg_check('the PayPal buttons check the form first, show the server\'s own message, and say so when PayPal does not load', str_contains($src, 'onClick:function(data,actions)') && str_contains($src, 'actions.reject()') && str_contains($src, 'say(d.error||') && str_contains($src, 'if(!window.paypal){say(notLoaded);return;}') && !str_contains($src, "e.textContent='Payment error"));
cg_check('PayPal is asked for the total the page showed, or nothing', str_contains((string)file_get_contents(__DIR__.'/../m/paypal.php'), "checkout_total_changed(\$_POST['shown_total'] ?? null") && str_contains((string)file_get_contents(__DIR__.'/../m/paypal.php'), "'total_changed'=>true], 409"));
cg_check('required fields are marked, and the phone no longer reads as optional', substr_count($first['body'], 'class="co-req"') >= 8 && str_contains($first['body'], 'Phone number') && !str_contains($first['body'], '(for delivery updates)'));
cg_check('the stylesheet shows the total line at phone widths only', (bool)preg_match('/\.co-total-line\{display:none\}\s*@media\(max-width:880px\)\{\.co-total-line\{display:flex/', (string)file_get_contents(__DIR__.'/../m/inc/theme.css')));

/* ---- clean up ---- */
if (is_resource($server)) { proc_terminate($server); proc_close($server); }
$emails = [$staleEmail, $dblEmail, $ngEmail, $userEmail, 'co-stranger-'.$run.'@example.test'];
$in = implode(',', array_map(static fn($e) => cg_q($db, $e), $emails));
$db->query('DELETE FROM m_checkout_submissions');
if ($createdUsers) $db->query('DROP TABLE guest_registration'); else $db->query('DELETE FROM guest_registration WHERE user_id='.cg_q($db, $userId));
$db->query('DELETE FROM m_addresses WHERE email='.cg_q($db, $userEmail));
if ($createdAccountId > 0) { $db->query("DELETE FROM m_bank_account_changes WHERE requested_by='test-co-maker'"); $db->query('DELETE FROM m_bank_accounts WHERE id='.$createdAccountId); }
foreach ($zonesBefore as $__id => $__active) $db->query('UPDATE m_shipping_zones SET active='.(int)$__active.' WHERE id='.(int)$__id);
foreach ($settingBefore as $key => $value) { try { setting_save($db, $key, $value ?? false, 'test-checkout-guard', 'checkout guard integration restore'); } catch (Throwable $e) { /* left as set */ } }

echo $failures === 0 ? "\nCHECKOUT GUARD INTEGRATION PASS\n" : "\n{$failures} CHECKOUT GUARD FAILURE(S)\n";
exit($failures === 0 ? 0 : 1);
