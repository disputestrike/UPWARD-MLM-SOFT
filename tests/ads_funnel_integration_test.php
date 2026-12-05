<?php
declare(strict_types=1);

/*
 * The ads funnel against a real MySQL: every tracking event is sent once, under the right name for each platform,
 * with the products it is about, and only with consent.
 *   - one vocabulary: the site's names are Meta's standard events; Google gets its ecommerce names (inc/track_php.php);
 *   - Meta de-duplication: the event id is fbq's fourth argument ({eventID}), never a parameter; the pixel's own
 *     PageView and Google's automatic page view are off, events.js sends the one PageView;
 *   - AddToCart once per add, after the add succeeded, with what was added (add.php's reply, or the next page);
 *   - ViewContent, InitiateCheckout, AddPaymentInfo and Purchase carry content_ids/contents/num_items, and the server's
 *     Conversions API copy carries them too;
 *   - Lead only when an email was given (quiz, free guide), CompleteRegistration after a sign-up;
 *   - the Graph API version is a value in Admin > Switches, not a number in the code;
 *   - a browser sending Global Privacy Control counts as declined.
 * The browser side runs in Node (tests/fixtures/ads_funnel_events_harness.js) where node is installed.
 * It sets up every product, order and setting it needs and puts them back afterwards.
 */
putenv('APP_ENV=test');
if ((string)getenv('APP_URL') === '') putenv('APP_URL=http://upward.test');
require_once __DIR__.'/../m/admin/inc.php';
require_once __DIR__.'/../m/inc/track_php.php';

$db = db();
if (!$db) { fwrite(STDERR, "FAIL - integration database unavailable\n"); exit(1); }
$failures = 0;
function af_check(string $name, bool $condition, string $detail = ''): void { global $failures; echo ($condition ? 'PASS' : 'FAIL')." - {$name}".($condition || $detail === '' ? '' : ' :: '.substr($detail, 0, 600))."\n"; if (!$condition) $failures++; }
function af_sql(mysqli $db, string $sql): void { if (!$db->query($sql)) throw new RuntimeException('fixture failed: '.$db->error.' :: '.$sql); }
$root = dirname(__DIR__);
$src = static fn(string $p): string => (string)file_get_contents($root.'/'.$p);
$ref = 'UP-FA0000A1';

/* ---------- fixtures: two bottles on sale, one with a SKU and one without ---------- */
af_sql($db, "CREATE TABLE IF NOT EXISTS eshop_products (product_id BIGINT NOT NULL PRIMARY KEY, product_name VARCHAR(190) NOT NULL DEFAULT '', price DECIMAL(10,2) NOT NULL DEFAULT 0, dp DECIMAL(10,2) NOT NULL DEFAULT 0, points DECIMAL(12,4) NOT NULL DEFAULT 0, bv DECIMAL(12,4) NOT NULL DEFAULT 0, qty INT NOT NULL DEFAULT 0, image VARCHAR(255) NOT NULL DEFAULT '', description TEXT NULL, category VARCHAR(80) NOT NULL DEFAULT '', status VARCHAR(4) NOT NULL DEFAULT '1', sku VARCHAR(80) NOT NULL DEFAULT '', is_pack TINYINT NOT NULL DEFAULT 0, pack_pv DECIMAL(12,4) NOT NULL DEFAULT 0, product_type TINYINT NOT NULL DEFAULT 0)");
$cols = []; $r = $db->query('SHOW COLUMNS FROM eshop_products'); while ($r && ($c = $r->fetch_assoc())) $cols[$c['Field']] = true;
foreach (['dp' => 'DECIMAL(10,2) NOT NULL DEFAULT 0', 'is_pack' => 'TINYINT NOT NULL DEFAULT 0', 'pack_pv' => 'DECIMAL(12,4) NOT NULL DEFAULT 0', 'product_type' => 'TINYINT NOT NULL DEFAULT 0', 'sku' => "VARCHAR(80) NOT NULL DEFAULT ''"] as $col => $def) if (!isset($cols[$col])) af_sql($db, "ALTER TABLE eshop_products ADD COLUMN `{$col}` {$def}");
$cleanup = static function () use ($db, $ref): void {
    $db->query("DELETE FROM m_events WHERE event_id LIKE 'FunnelTest-%' OR event_id LIKE '%{$ref}%' OR props_json LIKE '%FUNNELTEST%'");
    $db->query("DELETE FROM m_order_items WHERE order_id IN (SELECT id FROM (SELECT id FROM m_orders WHERE ref='{$ref}') x)");
    $db->query("DELETE FROM m_orders WHERE ref='{$ref}'");
    if ($db->query("SHOW TABLES LIKE 'm_catalog_publications'")->num_rows > 0) $db->query('DELETE FROM m_catalog_publications WHERE product_id IN (900301,900302)');
    $db->query('DELETE FROM eshop_products WHERE product_id IN (900301,900302)');
    $db->query("DELETE FROM m_settings WHERE setting_key='ops.meta_graph_api_version'");
    $db->query("DELETE FROM m_settings_audit WHERE setting_key='ops.meta_graph_api_version' AND changed_by='funnel-test'");
    $db->query("DELETE FROM m_rate WHERE rkey LIKE '%198.51.100.23%'");
    settings_all(true);
};
$cleanup();
af_sql($db, "INSERT INTO eshop_products (product_id,product_name,price,dp,points,bv,qty,image,description,category,status,sku,is_pack,pack_pv,product_type) VALUES (900301,'FUNNELTEST Bottle',30.00,25.00,25,25,40,'','A bottle','Heart & Circulation','1','FUNNELTEST-A',0,0,0),(900302,'FUNNELTEST Second',30.00,25.00,25,25,40,'','A bottle','Healthy Blood Sugar','1','',0,0,0)");
if ($db->query("SHOW TABLES LIKE 'm_catalog_publications'")->num_rows > 0) {
    foreach ([900301, 900302] as $pid) {
        $row = $db->query("SELECT * FROM eshop_products WHERE product_id={$pid}")->fetch_assoc();
        $digest = catalog_product_digest($row); $price = (float)$row['price']; $points = (float)$row['points']; $bv = (float)$row['bv']; $qty = (int)$row['qty'];
        $st = $db->prepare("INSERT INTO m_catalog_publications (product_id,publication_status,approved_price,approved_points,approved_bv,approved_stock,product_sha256,published_by,published_at) VALUES (?,'published',?,?,?,?,?,'funnel:test',NOW())");
        $st->bind_param('idddis', $pid, $price, $points, $bv, $qty, $digest); $st->execute();
    }
    if (function_exists('catalog_publications')) catalog_publications(true);
}

/* ---------- 1. one vocabulary for the site, Meta and Google ---------- */
af_check('the site names are the nine Meta standard events', track_meta_standard_events() === ['PageView','ViewContent','AddToCart','InitiateCheckout','AddPaymentInfo','Purchase','Lead','CompleteRegistration','Search']);
$ga = track_ga4_names();
af_check('each maps to its Google Analytics 4 ecommerce name', $ga['PageView'] === 'page_view' && $ga['ViewContent'] === 'view_item' && $ga['AddToCart'] === 'add_to_cart' && $ga['InitiateCheckout'] === 'begin_checkout'
    && $ga['AddPaymentInfo'] === 'add_payment_info' && $ga['Purchase'] === 'purchase' && $ga['Lead'] === 'generate_lead' && $ga['CompleteRegistration'] === 'sign_up' && $ga['Search'] === 'search');
af_check('the old BeginCheckout is read as InitiateCheckout', track_event_name('BeginCheckout') === 'InitiateCheckout');
$sent = ['ViewCart', 'AddPaymentInfo', 'CompleteRegistration', 'QuizStart', 'QuizStep', 'QuizComplete', 'Review', 'Search', 'Lead'];
af_check('every event a page sends is accepted (ViewCart used to be dropped)', array_filter($sent, static fn($n) => track_event_name($n) !== $n) === []);
af_check('anything else is dropped', track_event_name('Bogus') === '' && track_event_name('') === '' && track_event_name('pageview') === '');
af_check('checkout no longer sends BeginCheckout; it sends InitiateCheckout', strpos($src('m/checkout.php'), "'BeginCheckout'") === false && strpos($src('m/checkout.php'), "upwEvent('InitiateCheckout',base)") !== false);

/* ---------- 2. the head snippet: one PageView, the event id as fbq's fourth argument ---------- */
putenv('GA4_ID=G-TEST123'); putenv('META_PIXEL_ID=123456');
$renderHead = static function (array $server = [], bool $consent = true): string {
    $_SERVER['SCRIPT_NAME'] = '/m/index.php'; $_GET = [];
    if ($consent) $_COOKIE['upw_consent'] = 'accepted'; else unset($_COOKIE['upw_consent']);
    foreach ($server as $k => $v) $_SERVER[$k] = $v;
    ob_start(); include __DIR__.'/../m/inc/analytics.php'; $out = (string)ob_get_clean();
    foreach ($server as $k => $v) unset($_SERVER[$k]);
    return $out;
};
$head = $renderHead();
af_check('the pixel is initialised without a PageView of its own', strpos($head, "fbq('init','123456')") !== false && strpos($head, "fbq('track','PageView')") === false);
af_check("Google's automatic page view is off (events.js sends page_view once)", strpos($head, "gtag('config','G-TEST123',{send_page_view:false})") !== false);
af_check('upwTrack passes the event id as the fourth fbq argument and strips it from the parameters', strpos($head, 'fbq(how,ev,m,{eventID:String(id)})') !== false && strpos($head, 'noM={eventID:1,event_id:1') !== false);
af_check('the browser reads the same name lists as the server', strpos($head, 'META='.json_encode(track_meta_standard_events())) !== false && strpos($head, 'GA='.json_encode(track_ga4_names(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)) !== false);
af_check('inline page events made before events.js loads are queued, not lost', strpos($head, 'window.upwEvent=window.upwEvent||function(n,p){(window.upwQ=window.upwQ||[]).push([n,p]);}') !== false && strpos($src('m/inc/events.js'), 'window.upwQ.slice()') !== false);
$gpcHead = $renderHead(['HTTP_SEC_GPC' => '1']);
af_check('a browser sending Global Privacy Control loads neither Google nor the pixel, even with the cookie accepted', strpos($gpcHead, 'googletagmanager') === false && strpos($gpcHead, "fbq('init'") === false);
$noHead = $renderHead([], false);
af_check('without consent neither loads', strpos($noHead, 'googletagmanager') === false && strpos($noHead, "fbq('init'") === false);
af_check('events.js treats Global Privacy Control as declined too', strpos($src('m/inc/events.js'), 'navigator.globalPrivacyControl === true') !== false);

/* the browser side, run for real where node is installed */
$node = trim((string)@shell_exec('command -v node 2>/dev/null'));
if ($node !== '') {
    $tmp = tempnam(sys_get_temp_dir(), 'afhead');
    file_put_contents($tmp, $head);
    $out = []; $code = 1;
    exec(escapeshellarg($node).' '.escapeshellarg(__DIR__.'/fixtures/ads_funnel_events_harness.js').' '.escapeshellarg($tmp).' '.escapeshellarg($root.'/m/inc/events.js').' 2>&1', $out, $code);
    @unlink($tmp);
    foreach ($out as $line) if (preg_match('/^(PASS|FAIL) - /', $line)) echo '  js: '.$line."\n";
    af_check('the browser event layer behaves (node harness)', $code === 0, implode(' | ', array_filter($out, static fn($l) => strpos($l, 'FAIL') === 0)));
} else {
    echo "SKIP - node is not installed here; run: node tests/fixtures/ads_funnel_events_harness.js <analytics output> m/inc/events.js\n";
}
putenv('GA4_ID'); putenv('META_PIXEL_ID');

/* ---------- 3. consent on the server, Global Privacy Control included ---------- */
$_COOKIE['upw_consent'] = 'accepted';
af_check('the cookie alone grants consent', analytics_consent_granted());
$_SERVER['HTTP_SEC_GPC'] = '1';
af_check('Sec-GPC: 1 overrides the accepted cookie', !analytics_consent_granted() && capi_forward('Purchase', 'FunnelTest-gpc', '', 10, 'USD') === 'skip:noconsent' && !track_queue_browser_event('AddToCart', ['value' => 1]));
unset($_SERVER['HTTP_SEC_GPC']);
unset($_COOKIE['upw_consent']);
af_check('no consent: nothing goes to Meta and nothing is queued for the next page', capi_forward('Purchase', 'FunnelTest-nc', '', 10, 'USD') === 'skip:noconsent' && !track_queue_browser_event('AddToCart', ['value' => 1]));
$_COOKIE['upw_consent'] = 'accepted';
af_check('a quiz answer stays in the browser and our table: no Conversions API call', capi_forward('QuizStep', 'FunnelTest-qs', '', null, 'USD') === 'skip:browseronly');

/* ---------- 4. the Graph API version is a value, not code ---------- */
putenv('META_GRAPH_API_VERSION');
af_check('the hard-coded v18.0 is gone', strpos($src('m/inc/track_php.php'), 'v18.0') === false);
af_check('blank uses v24.0', meta_graph_api_version() === 'v24.0' && capi_endpoint('123456') === 'https://graph.facebook.com/v24.0/123456/events');
af_check('it is listed in Admin > Switches and in the seed file, blank to start', in_array('META_GRAPH_API_VERSION', array_column(ops_values(), 0), true)
    && ((require __DIR__.'/../database/seed/ops.php')['values']['META_GRAPH_API_VERSION'] ?? null) === '');
ops_save($db, 'META_GRAPH_API_VERSION', 'v25.0', 'funnel-test', 'test');
af_check('a version saved in Admin is the one the Conversions API is called on', meta_graph_api_version() === 'v25.0' && strpos(capi_endpoint('123456'), '/v25.0/123456/events') !== false);
ops_save($db, 'META_GRAPH_API_VERSION', '26.0', 'funnel-test', 'test');
af_check('a version typed without the v gets one', meta_graph_api_version() === 'v26.0');
$refused = false; try { ops_save($db, 'META_GRAPH_API_VERSION', 'v24.0/../me', 'funnel-test', 'test'); } catch (InvalidArgumentException $e) { $refused = true; }
af_check('anything but a version number is refused (it becomes part of the address)', $refused && meta_graph_api_version() === 'v26.0');
putenv('META_GRAPH_API_VERSION=v23.0');
af_check('a server variable wins, as for every value', meta_graph_api_version() === 'v23.0');
putenv('META_GRAPH_API_VERSION=v23.0/x');
af_check('a malformed server variable falls back to the default', meta_graph_api_version() === 'v24.0');
putenv('META_GRAPH_API_VERSION');
ops_save($db, 'META_GRAPH_API_VERSION', '', 'funnel-test', 'test');
af_check('cleared, it is v24.0 again', meta_graph_api_version() === 'v24.0');

/* ---------- 5. the Conversions API copy carries the products ---------- */
$event = capi_event('Purchase', 'Purchase-'.$ref, 'Buyer@Example.test ', 60, 'usd', '', [
    'transaction_id' => $ref, 'content_ids' => ['FUNNELTEST-A'], 'content_type' => 'product', 'num_items' => 2,
    'contents' => [['id' => 'FUNNELTEST-A', 'quantity' => 2, 'item_price' => 30, 'name' => 'FUNNELTEST Bottle']], 'email' => 'leak@example.test']);
$cd = $event['custom_data'] ?? [];
af_check('Purchase custom_data: value, currency, content_ids, contents, content_type, num_items, order_id',
    $event['event_name'] === 'Purchase' && $event['event_id'] === 'Purchase-'.$ref && $cd['value'] === 60.0 && $cd['currency'] === 'USD'
    && $cd['content_ids'] === ['FUNNELTEST-A'] && $cd['contents'] === [['id' => 'FUNNELTEST-A', 'quantity' => 2, 'item_price' => 30.0]]
    && $cd['content_type'] === 'product' && $cd['num_items'] === 2 && $cd['order_id'] === $ref, json_encode($cd));
af_check('only the fields Meta reads: no product name inside contents, no email in custom_data, the email hashed in user_data',
    !isset($cd['email']) && strpos((string)json_encode($cd), 'leak@') === false && ($event['user_data']['em'][0] ?? '') === hash('sha256', 'buyer@example.test'));
$junk = capi_custom_data(['content_ids' => array_map(static fn($i) => 'ID'.$i, range(1, 80)), 'contents' => ['x', ['quantity' => 3], ['id' => 'OK', 'quantity' => 99999, 'item_price' => -5]],
    'content_type' => 'evil', 'num_items' => 'lots', 'order_id' => 'UP-1<script>', 'search_string' => str_repeat('a', 300)], null, 'USD');
af_check('what a browser posts is bounded: 50 ids, bad contents dropped, quantities capped, unknown content_type and non-numbers dropped',
    count($junk['content_ids']) === 50 && $junk['contents'] === [['id' => 'OK', 'quantity' => 1000, 'item_price' => 0.0]] && !isset($junk['content_type'])
    && !isset($junk['num_items']) && $junk['order_id'] === 'UP-1script' && strlen($junk['search_string']) === 100 && !isset($junk['value']), json_encode($junk));

/* ---------- 6. the products an event names ---------- */
$p1 = product(900301); $p2 = product(900302);
af_check('fixtures are on sale', (bool)$p1 && (bool)$p2);
$view = track_product_payload($p1, 30.0, 'usd');
af_check('ViewContent: product_id, value, currency, content_ids [SKU], contents, content_type, num_items, name',
    $view['product_id'] === 900301 && $view['value'] === 30.0 && $view['currency'] === 'USD' && $view['content_ids'] === ['FUNNELTEST-A'] && $view['content_type'] === 'product'
    && $view['num_items'] === 1 && $view['contents'][0]['id'] === 'FUNNELTEST-A' && $view['contents'][0]['item_price'] === 30.0 && $view['content_name'] === 'FUNNELTEST Bottle', json_encode($view));
$lines = track_contents([['product_id' => 900301, 'qty' => 2, 'price' => 30, 'name' => 'FUNNELTEST Bottle'], ['product_id' => 900302, 'qty' => 1, 'price' => 30]]);
af_check('order lines: a product without a SKU is known by its number, num_items counts bottles', $lines['content_ids'] === ['FUNNELTEST-A', '900302'] && $lines['num_items'] === 3 && $lines['contents'][1]['name'] === 'FUNNELTEST Second', json_encode($lines));
af_check('nothing added, no AddToCart', track_cart_add_payload([]) === null && track_cart_add_payload([900301 => 0]) === null);

/* ---------- 7. events a redirect leaves for the next page ---------- */
unset($_SESSION['upw_track_pending']);
af_check('with consent an event is kept for the next page', track_queue_browser_event('CompleteRegistration', ['method' => 'email', 'status' => true, 'note' => '</script><b>'], 'CompleteRegistration-abc'));
af_check('an unknown event is not kept', !track_queue_browser_event('Bogus', []));
$script = track_pending_events_script();
af_check('the next page sends it once, with its id, and nothing in it can close the script', substr_count($script, 'upwEvent("CompleteRegistration"') === 1 && strpos($script, '"event_id":"CompleteRegistration-abc"') !== false
    && substr_count($script, '</script>') === 1, $script);
af_check('and then it is gone', track_pending_events_script() === '' && !isset($_SESSION['upw_track_pending']));
track_queue_browser_event('Lead', ['source' => 'x']); unset($_COOKIE['upw_consent']);
af_check('consent withdrawn before the next page: nothing is sent and the list is emptied', track_pending_events_script() === '' && !isset($_SESSION['upw_track_pending']));
$_COOKIE['upw_consent'] = 'accepted';
af_check('the footer sends what waits; register queues CompleteRegistration; free.php sends Lead on success',
    strpos($src('m/inc/footer.php'), 'echo track_pending_events_script();') !== false
    && strpos($src('m/register.php'), "track_queue_browser_event('CompleteRegistration'") !== false
    && preg_match("~<\?php if \(\\\$done\): \?>.*?upwEvent\('Lead',\{source:'free_guide'\}\).*?<\?php else: \?>~s", $src('m/free.php')) === 1);

/* ---------- 8. the pages, through a real web server ---------- */
$servers = [];
register_shutdown_function(static function () use (&$servers): void { foreach ($servers as $s) { if (is_resource($s['process'])) { proc_terminate($s['process']); proc_close($s['process']); } @unlink($s['log']); } });
$port = random_int(19100, 19900);
$log = tempnam(sys_get_temp_dir(), 'afsv');
$base = getenv(); foreach (['ADMIN_OPERATORS_JSON', 'ADMIN_PASSWORD_HASH', 'META_PIXEL_ID', 'META_CAPI_TOKEN', 'GA4_ID'] as $drop) unset($base[$drop]);
$proc = proc_open([PHP_BINARY, '-d', 'error_reporting=E_ALL', '-d', 'log_errors=1', '-d', 'html_errors=0', '-S', '127.0.0.1:'.$port, '-t', $root],
    [0 => ['pipe', 'r'], 1 => ['file', '/dev/null', 'a'], 2 => ['file', $log, 'a']], $pipes, $root, array_merge($base, ['TRUST_PROXY_HEADERS' => '1']));
$servers[] = ['process' => $proc, 'log' => $log];
$up = false; for ($i = 0; $i < 60 && !$up; $i++) { $s = @fsockopen('127.0.0.1', $port, $errno, $errstr, 0.2); if ($s) { fclose($s); $up = true; } else usleep(100000); }
af_check('a test web server started', $up);
function af_http(int $port, string $method, string $path, array &$jar, $body = null, array $headers = [], string $ip = '198.51.100.23'): array
{
    $h = array_merge(['Accept: text/html,application/json', 'X-Forwarded-For: '.$ip], $headers);
    if ($jar) $h[] = 'Cookie: '.implode('; ', array_map(static fn($k, $v) => $k.'='.$v, array_keys($jar), $jar));
    $opt = ['method' => $method, 'ignore_errors' => true, 'follow_location' => 0, 'max_redirects' => 0, 'timeout' => 60];
    if (is_array($body) && isset($body['__json'])) { $h[] = 'Content-Type: application/json'; $opt['content'] = (string)json_encode($body['__json']); }
    elseif (is_array($body)) { $h[] = 'Content-Type: application/x-www-form-urlencoded'; $opt['content'] = http_build_query($body); }
    $opt['header'] = implode("\r\n", $h)."\r\n";
    $out = @file_get_contents('http://127.0.0.1:'.$port.$path, false, stream_context_create(['http' => $opt]));
    $lines = function_exists('http_get_last_response_headers') ? (http_get_last_response_headers() ?? []) : ($http_response_header ?? []);
    $status = 0; $location = '';
    foreach ($lines as $line) {
        if (preg_match('#^HTTP/\S+\s+(\d{3})#', $line, $m)) $status = (int)$m[1];
        elseif (stripos($line, 'Location:') === 0) $location = trim(substr($line, 9));
        elseif (stripos($line, 'Set-Cookie:') === 0 && preg_match('/^\s*([^=;\s]+)=([^;]*)/', substr($line, 11), $c)) $jar[$c[1]] = $c[2];
    }
    return ['status' => $status, 'location' => $location, 'body' => (string)$out];
}
$serverErrors = static function () use ($log): string { return implode(' | ', array_slice(array_filter(array_map('trim', @file($log) ?: []), static fn($l) => stripos($l, 'fatal') !== false || stripos($l, 'warning') !== false || stripos($l, 'error') !== false), -3)); };
$events = static function (string $html, string $name): array {
    preg_match_all('~upwEvent\(\s*[\'"]'.preg_quote($name, '~').'[\'"]\s*,\s*(\{.*?\})\s*\)~s', $html, $m);
    return array_map(static fn($j) => json_decode($j, true), $m[1]);
};

if ($up) {
    /* product page: ViewContent with the SKU */
    $jar = ['upw_consent' => 'accepted'];
    $page = af_http($port, 'GET', '/m/product.php?id=900301', $jar);
    $vc = $events($page['body'], 'ViewContent');
    af_check('the product page sends ViewContent with content_ids, contents and num_items', $page['status'] === 200 && count($vc) === 1 && ($vc[0]['content_ids'] ?? null) === ['FUNNELTEST-A']
        && ($vc[0]['num_items'] ?? 0) === 1 && ($vc[0]['contents'][0]['id'] ?? '') === 'FUNNELTEST-A' && ($vc[0]['value'] ?? 0) > 0, $page['status'].' '.$serverErrors());

    /* the drawer: add.php?ajax=1 answers with what was added */
    $add = af_http($port, 'GET', '/m/add.php?id=900301&qty=2&ajax=1', $jar);
    $j = json_decode($add['body'], true);
    $a = is_array($j) ? ($j['added'] ?? null) : null;
    $unit = $a ? (float)($a['contents'][0]['item_price'] ?? 0) : 0.0;
    af_check('an add answers with one AddToCart payload: product_id, content_ids [SKU], content_type, value, currency, quantity',
        is_array($a) && $a['product_id'] === 900301 && $a['content_ids'] === ['FUNNELTEST-A'] && $a['content_type'] === 'product' && $a['quantity'] === 2
        && $unit > 0 && abs((float)$a['value'] - 2 * $unit) < 0.005 && preg_match('/^[A-Z]{3}$/', (string)$a['currency']) === 1 && $a['contents'][0]['quantity'] === 2, $add['body'].' '.$serverErrors());
    $set = af_http($port, 'GET', '/m/add.php?set=900301&qty=3&ajax=1', $jar);
    $js = json_decode($set['body'], true);
    af_check('a quantity change or a remove sends no AddToCart', is_array($js) && array_key_exists('added', $js) && $js['added'] === null);
    $again = json_decode(af_http($port, 'GET', '/m/add.php?id=900301&qty=1&ajax=1', $jar)['body'], true);
    af_check('a second add of the same bottle reports only the one added', ($again['added']['quantity'] ?? 0) === 1 && ($again['added']['contents'][0]['quantity'] ?? 0) === 1);
    $footer = $src('m/inc/footer.php');
    af_check('the footer sends AddToCart in one place only, from the reply, never on the click', substr_count($footer, "upwEvent('AddToCart'") === 1 && strpos($footer, "upwEvent('AddToCart',j.added)") !== false && strpos($footer, "upwEvent('AddToCart',{})") === false);

    /* a plain add (no drawer): the bag page sends the AddToCart, once */
    $plain = af_http($port, 'GET', '/m/add.php?id=900302', $jar);
    $bag = af_http($port, 'GET', '/m/cart.php', $jar);
    $atc = $events($bag['body'], 'AddToCart');
    af_check('a plain add redirects to the bag, which sends one AddToCart for the bottle added', $plain['status'] === 302 && count($atc) === 1 && ($atc[0]['content_ids'] ?? null) === ['900302'] && ($atc[0]['quantity'] ?? 0) === 1, $bag['status'].' '.$serverErrors());
    $vcart = $events($bag['body'], 'ViewCart');
    af_check('the bag sends ViewCart with its products', count($vcart) === 1 && ($vcart[0]['content_ids'] ?? null) === ['FUNNELTEST-A', '900302'] && ($vcart[0]['num_items'] ?? 0) === 4);
    $bag2 = af_http($port, 'GET', '/m/cart.php', $jar);
    af_check('reloading the bag sends no second AddToCart', $events($bag2['body'], 'AddToCart') === [] && $bag2['status'] === 200);
    $nojar = [];
    af_http($port, 'GET', '/m/add.php?id=900302', $nojar);
    $bag3 = af_http($port, 'GET', '/m/cart.php', $nojar);
    af_check('without consent a plain add leaves nothing for the bag page to send', $events($bag3['body'], 'AddToCart') === [] && $events($bag3['body'], 'ViewCart') !== []);

    /* checkout: InitiateCheckout with the products; AddPaymentInfo ready for the payment choice */
    $co = af_http($port, 'GET', '/m/checkout.php', $jar);
    af_check('checkout sends InitiateCheckout once with content_ids, contents and num_items', $co['status'] === 200 && substr_count($co['body'], "upwEvent('InitiateCheckout'") === 1 && strpos($co['body'], "upwEvent('InitiateCheckout',base)") !== false
        && preg_match('~var base=(\{.*?\}),picked=false~s', $co['body'], $bm) === 1 && (json_decode($bm[1], true)['content_ids'] ?? null) === ['FUNNELTEST-A', '900302']
        && (json_decode($bm[1], true)['num_items'] ?? 0) === 4, $co['status'].' '.$serverErrors());
    af_check('AddPaymentInfo fires once, on a payment choice, the PayPal button or placing the order', strpos($co['body'], "p.payment_type=String(method);upwEvent('AddPaymentInfo',p)") !== false
        && strpos($co['body'], "t.name==='method'") !== false && strpos($src('m/checkout.php'), "window.upwAddPaymentInfo('paypal')") !== false && strpos($co['body'], 'if(picked||!method') !== false);

    /* quiz: Lead only with an email */
    $qjar = ['upw_consent' => 'accepted'];
    $qpage = af_http($port, 'GET', '/m/quiz.php', $qjar, null, [], '198.51.100.23');
    $csrf = preg_match('/name="csrf" value="([a-f0-9]+)"/', $qpage['body'], $cm) ? $cm[1] : '';
    $skipped = json_decode(af_http($port, 'POST', '/m/quiz.php', $qjar, ['csrf' => $csrf, 'goal' => 'sugar', 'skip' => '1'])['body'], true);
    $given = json_decode(af_http($port, 'POST', '/m/quiz.php', $qjar, ['csrf' => $csrf, 'goal' => 'sugar', 'email' => 'funnel-quiz@example.test'])['body'], true);
    af_check('the quiz reply says lead only when an email was given', ($skipped['ok'] ?? false) === true && ($skipped['lead'] ?? null) === false && ($given['ok'] ?? false) === true && ($given['lead'] ?? null) === true, json_encode([$skipped, $given]));
    $quiz = $src('m/quiz.php');
    af_check('the quiz sends Lead only on that, and each answer once (no second upwTrack call)', strpos($quiz, "if(d.lead===true) track('Lead'") !== false && strpos($quiz, 'window.upwTrack(ev') === false);

    /* free guide: Lead in the success state */
    $fjar = ['upw_consent' => 'accepted'];
    $fpage = af_http($port, 'GET', '/m/free.php', $fjar);
    $fcsrf = preg_match('/name="csrf" value="([a-f0-9]+)"/', $fpage['body'], $cm) ? $cm[1] : '';
    af_check('the free guide form sends no Lead before it is sent', $fpage['status'] === 200 && strpos($fpage['body'], "upwEvent('Lead',{source:'free_guide'})") === false);
    $fdone = af_http($port, 'POST', '/m/free.php', $fjar, ['csrf' => $fcsrf, 'email' => 'funnel-guide@example.test', 'marketing_consent' => '1']);
    af_check('the free guide success page sends Lead', $fdone['status'] === 200 && strpos($fdone['body'], "upwEvent('Lead',{source:'free_guide'})") !== false, $serverErrors());

    /* /m/track.php: the allowlist, the old name, de-duplication, consent */
    $tjar = ['upw_consent' => 'accepted'];
    $post = static function (array $payload, array &$jar, array $headers = []) use ($port): array { return af_http($port, 'POST', '/m/track.php', $jar, ['__json' => $payload], $headers); };
    $count = static function (string $id) use ($db): int { $st = $db->prepare('SELECT COUNT(*) FROM m_events WHERE event_id=?'); $st->bind_param('s', $id); $st->execute(); return (int)$st->get_result()->fetch_row()[0]; };
    $nameOf = static function (string $id) use ($db): string { $st = $db->prepare('SELECT name FROM m_events WHERE event_id=? LIMIT 1'); $st->bind_param('s', $id); $st->execute(); $r = $st->get_result()->fetch_row(); return $r ? (string)$r[0] : ''; };
    $post(['name' => 'ViewCart', 'event_id' => 'FunnelTest-vc1', 'value' => 60, 'currency' => 'USD', 'props' => ['content_ids' => ['FUNNELTEST-A']]], $tjar);
    af_check('ViewCart is kept now (it used to be dropped)', $count('FunnelTest-vc1') === 1 && $nameOf('FunnelTest-vc1') === 'ViewCart');
    foreach (['AddPaymentInfo' => 'FunnelTest-api1', 'CompleteRegistration' => 'FunnelTest-cr1', 'QuizStep' => 'FunnelTest-qs1'] as $n => $id) $post(['name' => $n, 'event_id' => $id], $tjar);
    af_check('AddPaymentInfo, CompleteRegistration and QuizStep are kept', $nameOf('FunnelTest-api1') === 'AddPaymentInfo' && $nameOf('FunnelTest-cr1') === 'CompleteRegistration' && $nameOf('FunnelTest-qs1') === 'QuizStep');
    $post(['name' => 'BeginCheckout', 'event_id' => 'FunnelTest-bc1', 'value' => 60], $tjar);
    af_check('BeginCheckout from a cached page is stored as InitiateCheckout', $nameOf('FunnelTest-bc1') === 'InitiateCheckout');
    $post(['name' => 'Bogus', 'event_id' => 'FunnelTest-bogus'], $tjar);
    af_check('an unknown event is dropped', $count('FunnelTest-bogus') === 0);
    $post(['name' => 'Purchase', 'event_id' => 'FunnelTest-dup', 'value' => 60], $tjar); $post(['name' => 'Purchase', 'event_id' => 'FunnelTest-dup', 'value' => 60], $tjar);
    af_check('the same event id twice is one row', $count('FunnelTest-dup') === 1);
    $g = $post(['name' => 'ViewCart', 'event_id' => 'FunnelTest-gpc1'], $tjar, ['Sec-GPC: 1']);
    af_check('a browser sending Global Privacy Control is refused (204) and nothing is stored', $g['status'] === 204 && $count('FunnelTest-gpc1') === 0);
    $none = [];
    $n = $post(['name' => 'ViewCart', 'event_id' => 'FunnelTest-nc1'], $none);
    af_check('no consent: refused and nothing stored', $n['status'] === 204 && $count('FunnelTest-nc1') === 0);
}

/* ---------- 9. thank-you page: one Purchase, with the products, server and browser ---------- */
$st = $db->prepare("INSERT INTO m_orders (ref,email,name,status,payment_status,subtotal,total,currency,amount_expected,amount_captured) VALUES (?,'funnel-buyer@example.test','Funnel Buyer','paid','captured',60,60,'USD',60,60)");
$st->bind_param('s', $ref); $st->execute(); $oid = (int)$db->insert_id;
af_sql($db, "INSERT INTO m_order_items (order_id,product_id,name,qty,price) VALUES ({$oid},900301,'FUNNELTEST Bottle',2,30.00)");
$renderThanks = static function () use ($root, $ref): array {
    $code = <<<'PHP'
$s = json_decode(base64_decode($argv[1]), true);
$_SERVER['REQUEST_METHOD'] = 'GET'; $_SERVER['SCRIPT_NAME'] = '/m/thankyou.php'; $_SERVER['PHP_SELF'] = '/m/thankyou.php'; $_SERVER['REQUEST_URI'] = '/m/thankyou.php?ref='.$s['ref'];
$_SERVER['REMOTE_ADDR'] = '127.0.0.1'; $_SERVER['HTTP_HOST'] = 'upward.test'; $_GET = ['ref' => $s['ref']]; $_COOKIE['upw_consent'] = 'accepted';
require $s['root'].'/m/inc/lib.php';
$_SESSION['mlast_ref'] = $s['ref'];
chdir($s['root'].'/m');
require $s['root'].'/m/thankyou.php';
PHP;
    $err = tempnam(sys_get_temp_dir(), 'afty');
    $env = getenv(); unset($env['META_PIXEL_ID'], $env['META_CAPI_TOKEN']);
    $p = proc_open([PHP_BINARY, '-d', 'error_reporting=E_ALL', '-d', 'log_errors=1', '-d', 'html_errors=0', '-r', $code, '--', base64_encode((string)json_encode(['root' => $root, 'ref' => $ref]))],
        [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['file', $err, 'w']], $pipes, $root, $env);
    fclose($pipes[0]); $out = (string)stream_get_contents($pipes[1]); fclose($pipes[1]); proc_close($p);
    $e = (string)file_get_contents($err); @unlink($err);
    return [$out, $e];
};
[$ty, $tyErr] = $renderThanks();
$pu = $events($ty, 'Purchase');
af_check('the thank-you page sends Purchase with the fixed id, transaction_id, content_ids, contents and num_items (bottles, not lines)',
    count($pu) === 1 && ($pu[0]['event_id'] ?? '') === 'Purchase-'.$ref && ($pu[0]['transaction_id'] ?? '') === $ref && ($pu[0]['content_ids'] ?? null) === ['FUNNELTEST-A']
    && ($pu[0]['num_items'] ?? 0) === 2 && ($pu[0]['contents'][0]['quantity'] ?? 0) === 2 && (float)($pu[0]['value'] ?? 0) === 60.0, substr($tyErr, 0, 300));
$srv = $db->query("SELECT props_json FROM m_events WHERE event_id='Purchase-{$ref}' AND source='server'");
$rows = []; while ($srv && ($row = $srv->fetch_row())) $rows[] = json_decode((string)$row[0], true);
af_check('the server copy (the one the Conversions API gets) carries the same products, and no email in its props',
    count($rows) === 1 && ($rows[0]['content_ids'] ?? null) === ['FUNNELTEST-A'] && ($rows[0]['num_items'] ?? 0) === 2 && !isset($rows[0]['email'])
    && capi_custom_data($rows[0], 60, 'USD')['contents'] === [['id' => 'FUNNELTEST-A', 'quantity' => 2, 'item_price' => 30.0]]);
track_insert($db, 'Purchase', 'Purchase-'.$ref, '', null, 60, 'USD', [], 'web');
[$ty2] = $renderThanks();
af_check('after the browser copy arrived, a refresh sends no second Purchase and the server sends none either',
    $events($ty2, 'Purchase') === [] && strpos($ty2, 'Thank you') !== false && (int)$db->query("SELECT COUNT(*) FROM m_events WHERE event_id='Purchase-{$ref}' AND source='server'")->fetch_row()[0] === 1);

/* ---------- clean up ---------- */
$cleanup();
unset($_COOKIE['upw_consent']);
echo $failures === 0 ? "\nADS FUNNEL PASS\n" : "\nADS FUNNEL FAIL ({$failures})\n";
exit($failures === 0 ? 0 : 1);
