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
 * Group 2 (section 10): the public ad IDs are values in Admin > Switches (the server variable still wins), checked
 * against each platform's format when saved and when read; Google Ads counts the paid order as a conversion; the TikTok
 * pixel gets its standard events with the event id; the CSP lists both; Global Privacy Control visitors are offered no
 * Accept button and the campaign landing page logs nothing without consent; the Launch checklist reads the same IDs.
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
    /* group 2: the ad IDs saved in Admin, the extra thank-you orders, the landing page */
    $db->query("DELETE FROM m_settings WHERE setting_key IN ('ops.ga4_id','ops.meta_pixel_id','ops.google_ads_id','ops.google_ads_purchase_label','ops.tiktok_pixel_id')");
    $db->query("DELETE FROM m_settings_audit WHERE changed_by='funnel-test'");
    $db->query("DELETE FROM m_order_items WHERE order_id IN (SELECT id FROM (SELECT id FROM m_orders WHERE ref IN ('UP-FA0000A2','UP-FA0000A3')) x)");
    $db->query("DELETE FROM m_orders WHERE ref IN ('UP-FA0000A2','UP-FA0000A3')");
    $db->query("DELETE FROM m_events WHERE event_id LIKE '%UP-FA0000A2%' OR event_id LIKE '%UP-FA0000A3%' OR (name='LandingView' AND props_json LIKE '%funneltest-lp%')");
    if ($db->query("SHOW TABLES LIKE 'm_landing'")->num_rows > 0) $db->query("DELETE FROM m_landing WHERE slug='funneltest-lp'");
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
$renderThanks = static function (string $orderRef = '') use ($root, $ref): array {
    $orderRef = $orderRef !== '' ? $orderRef : $ref;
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
    $p = proc_open([PHP_BINARY, '-d', 'error_reporting=E_ALL', '-d', 'log_errors=1', '-d', 'html_errors=0', '-r', $code, '--', base64_encode((string)json_encode(['root' => $root, 'ref' => $orderRef]))],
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

/* =====================================================================================================
 * 10. Group 2: the ad IDs in Admin, Google Ads, TikTok, the CSP, Global Privacy Control, the Launch checklist
 * ===================================================================================================== */
$adIds = ['GA4_ID', 'META_PIXEL_ID', 'GOOGLE_ADS_ID', 'GOOGLE_ADS_PURCHASE_LABEL', 'TIKTOK_PIXEL_ID'];
foreach (array_merge($adIds, ['META_CAPI_TOKEN']) as $n) putenv($n);
unset($_SERVER['HTTP_SEC_GPC']);
$_COOKIE['upw_consent'] = 'accepted';

/* 10.1 listed in Admin > Switches > Values, with where to find each; the token is not */
$values = []; foreach (ops_values() as $v) $values[$v[0]] = $v;
$seedValues = (require __DIR__.'/../database/seed/ops.php')['values'];
af_check('the five public ad IDs are values in Admin > Switches, each with a label and help text, blank in the seed file',
    array_filter($adIds, static fn($n) => !isset($values[$n]) || trim((string)$values[$n][1]) === '' || strlen((string)$values[$n][2]) < 60 || ($seedValues[$n] ?? null) !== '') === []);
af_check('the help says where each one is found', strpos($values['GA4_ID'][2], 'Data streams') !== false && strpos($values['META_PIXEL_ID'][2], 'Events Manager') !== false
    && strpos($values['GOOGLE_ADS_ID'][2], 'Tag setup') !== false && strpos($values['GOOGLE_ADS_PURCHASE_LABEL'][2], 'send_to') !== false && strpos($values['TIKTOK_PIXEL_ID'][2], 'TikTok Ads Manager') !== false);
$tp = $src('m/inc/track_php.php');
af_check('the Conversions API token is not one of them: it stays a server variable, and the pixel is read like the page reads it',
    !isset($values['META_CAPI_TOKEN']) && strpos($tp, "getenv('META_CAPI_TOKEN')") !== false && strpos($tp, "\$pixel = tracking_id('META_PIXEL_ID')") !== false && strpos($tp, "getenv('META_PIXEL_ID')") === false
    && strpos($src('m/inc/analytics.php'), 'getenv(') === false);

/* 10.2 checked when saved */
$saved = static function (string $name, string $value) use ($db): string { ops_save($db, $name, $value, 'funnel-test', 'test'); return ops_value($name); };
af_check('saved IDs keep the platform\'s shape: G- and AW- in capitals, AW- added to a bare number, the label taken out of a pasted send_to',
    $saved('GA4_ID', ' g-funnel2ab ') === 'G-FUNNEL2AB' && $saved('META_PIXEL_ID', '1234567890123') === '1234567890123'
    && $saved('GOOGLE_ADS_ID', '987654321') === 'AW-987654321' && $saved('GOOGLE_ADS_PURCHASE_LABEL', 'AW-987654321/AbC-D_efG12') === 'AbC-D_efG12'
    && $saved('TIKTOK_PIXEL_ID', 'CFUNNELTEST1234567AB') === 'CFUNNELTEST1234567AB');
$notRefused = [];
foreach (['GA4_ID' => "G-ABC123');alert(1);//", 'META_PIXEL_ID' => '123456abc', 'GOOGLE_ADS_ID' => 'AW-98765x', 'GOOGLE_ADS_PURCHASE_LABEL' => 'AbC"><script>', 'TIKTOK_PIXEL_ID' => "C123'+alert(1)+'", 'GA4_ID ' => 'UA-12345-1'] as $n => $bad) {
    $n = trim($n); $before = ops_value($n); $refused = false;
    try { ops_save($db, $n, $bad, 'funnel-test', 'test'); } catch (InvalidArgumentException $e) { $refused = strpos($e->getMessage(), 'Nothing was saved') !== false; }
    if (!$refused || ops_value($n) !== $before) $notRefused[] = $n.'='.$bad;
}
af_check('an invalid ID is refused with a plain message and nothing is saved (a typo or a quote cannot add script)', $notRefused === [], implode(', ', $notRefused));
af_check('blank clears an ID', $saved('TIKTOK_PIXEL_ID', '') === '' && $saved('TIKTOK_PIXEL_ID', 'CFUNNELTEST1234567AB') === 'CFUNNELTEST1234567AB');

/* 10.3 read the same way everywhere: the server variable wins, a malformed one turns the tracker off */
af_check('the pages read the IDs saved in Admin', tracking_id('GA4_ID') === 'G-FUNNEL2AB' && tracking_id('META_PIXEL_ID') === '1234567890123' && tracking_id('GOOGLE_ADS_ID') === 'AW-987654321'
    && tracking_id('GOOGLE_ADS_PURCHASE_LABEL') === 'AbC-D_efG12' && tracking_id('TIKTOK_PIXEL_ID') === 'CFUNNELTEST1234567AB');
putenv('GA4_ID=G-SERVER99');
af_check('a server variable wins, as for every value', tracking_id('GA4_ID') === 'G-SERVER99');
putenv("GA4_ID=G-X');alert(1);//");
$injected = $renderHead();
af_check('a malformed server variable turns that tracker off: nothing of it reaches the page, the others still load',
    tracking_id('GA4_ID') === '' && strpos($injected, 'alert(1)') === false && strpos($injected, 'G-X') === false && strpos($injected, "fbq('init','1234567890123')") !== false);
putenv('GA4_ID');

/* 10.4 the head: all four with consent; nothing at all without it, with GPC, or on a page with a token */
$all = $renderHead();
af_check('with consent the saved IDs load all four: one Google tag (Analytics and Ads), the Meta pixel, the TikTok pixel',
    strpos($all, 'googletagmanager.com/gtag/js?id=G-FUNNEL2AB') !== false && substr_count($all, 'googletagmanager.com/gtag/js') === 1
    && strpos($all, "gtag('config','G-FUNNEL2AB',{send_page_view:false})") !== false && strpos($all, "gtag('config','AW-987654321');") !== false
    && strpos($all, "fbq('init','1234567890123')") !== false && strpos($all, "ttq.load('CFUNNELTEST1234567AB')") !== false && substr_count($all, 'ttq.page()') === 1 && strpos($all, "if(ev==='PageView'){ttq.page();}") !== false, substr($all, 0, 400));   /* the loader sends no page view of its own: events.js sends the one PageView */
af_check('upwTrack knows the purchase conversion (ID/label), the Analytics ID it addresses and the TikTok names',
    strpos($all, 'AWC="AW-987654321/AbC-D_efG12"') !== false && strpos($all, 'GAID="G-FUNNEL2AB"') !== false
    && strpos($all, 'TT='.json_encode(track_tiktok_names(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)) !== false);
af_check('TikTok gets its standard names: Purchase is CompletePayment, Lead is SubmitForm; our own events are not sent',
    track_tiktok_names()['Purchase'] === 'CompletePayment' && track_tiktok_names()['Lead'] === 'SubmitForm' && track_tiktok_names()['InitiateCheckout'] === 'InitiateCheckout'
    && track_tiktok_names()['AddPaymentInfo'] === 'AddPaymentInfo' && !isset(track_tiktok_names()['QuizStart']) && !isset(track_tiktok_names()['ViewCart']));
$trackerBits = ['googletagmanager', "gtag('config'", "fbq('init'", 'ttq.load(', 'analytics.tiktok.com', 'connect.facebook.net', 'G-FUNNEL2AB', 'AW-987654321', '1234567890123', 'CFUNNELTEST1234567AB'];
$leaks = static function (string $html) use ($trackerBits): array { return array_values(array_filter($trackerBits, static fn($b) => strpos($html, $b) !== false)); };
$noConsent = $renderHead([], false);
af_check('without consent: no tracker HTML at all, and no ID in the page', $leaks($noConsent) === [], implode(', ', $leaks($noConsent)));
$gpcAll = $renderHead(['HTTP_SEC_GPC' => '1']);
af_check('with Global Privacy Control (Sec-GPC: 1): none either, even with the cookie accepted', $leaks($gpcAll) === [], implode(', ', $leaks($gpcAll)));
$_SERVER['SCRIPT_NAME'] = '/m/reset.php'; $_GET = ['t' => 'abc'];
ob_start(); include __DIR__.'/../m/inc/analytics.php'; $secretHead = (string)ob_get_clean(); $_GET = [];
af_check('a page with a token in its address loads none of the four', $leaks($secretHead) === [], implode(', ', $leaks($secretHead)));
ops_save($db, 'GA4_ID', '', 'funnel-test', 'test');
$awOnly = $renderHead();
af_check('Google Ads alone: the Google tag under the Ads ID, no Analytics config, no Analytics events',
    strpos($awOnly, 'gtag/js?id=AW-987654321') !== false && strpos($awOnly, "gtag('config','G-") === false && strpos($awOnly, 'GAID=""') !== false && strpos($awOnly, "gtag('config','AW-987654321');") !== false);
ops_save($db, 'GOOGLE_ADS_PURCHASE_LABEL', '', 'funnel-test', 'test');
af_check('without the purchase label there is no conversion to send', strpos($renderHead(), 'AWC=""') !== false);
ops_save($db, 'GA4_ID', 'G-FUNNEL2AB', 'funnel-test', 'test'); ops_save($db, 'GOOGLE_ADS_PURCHASE_LABEL', 'AbC-D_efG12', 'funnel-test', 'test');
$all = $renderHead();

/* 10.5 the browser side with all four, run for real where node is installed */
if ($node !== '') {
    $tmp = tempnam(sys_get_temp_dir(), 'afall');
    file_put_contents($tmp, $all);
    $out = []; $code = 1;
    exec(escapeshellarg($node).' '.escapeshellarg(__DIR__.'/fixtures/ads_funnel_events_harness.js').' '.escapeshellarg($tmp).' '.escapeshellarg($root.'/m/inc/events.js').' 2>&1', $out, $code);
    @unlink($tmp);
    foreach ($out as $line) if (preg_match('/^(PASS|FAIL) - /', $line)) echo '  js(all four): '.$line."\n";
    af_check('Google Ads conversion and TikTok events behave in the browser (node harness)', $code === 0, implode(' | ', array_filter($out, static fn($l) => strpos($l, 'FAIL') === 0)));
} else {
    echo "SKIP - node is not installed here; the Google Ads and TikTok browser checks run with: node tests/fixtures/ads_funnel_events_harness.js <analytics output with all four IDs> m/inc/events.js\n";
}

/* 10.6 the Conversions API: a malformed pixel never reaches its address */
putenv('META_PIXEL_ID=12345x'); putenv('META_CAPI_TOKEN=not-a-real-token');
af_check('a malformed pixel ID is not used for the Conversions API (no call is made)', capi_forward('Purchase', 'FunnelTest-capi2', '', 10, 'USD') === 'skip:noenv');
putenv('META_PIXEL_ID'); putenv('META_CAPI_TOKEN');
af_check('without the server token nothing goes to the Conversions API, whatever Admin holds', tracking_id('META_PIXEL_ID') !== '' && capi_forward('Purchase', 'FunnelTest-capi3', '', 10, 'USD') === 'skip:noenv');

/* 10.7 the Launch checklist reads the same IDs */
require_once __DIR__.'/../m/inc/launch.php';
$trackRows = static function (): array { $o = []; foreach (launch_rows_tracking() as $r) $o[$r[0]] = $r; return $o; };
$an = 'Visitor analytics: Google Analytics 4 and/or Meta pixel'; $gads = 'Google Ads purchase conversions (optional)'; $tt = 'TikTok pixel (optional)';
$r = $trackRows();
af_check('Launch checklist: with the saved IDs all three tracking rows are ready and say where each ID comes from',
    ($r[$an][1] ?? null) === true && ($r[$gads][1] ?? null) === true && ($r[$tt][1] ?? null) === true
    && strpos($r[$an][2], 'Google Analytics G-FUNNEL2AB (Admin > Switches > Values)') !== false && strpos($r[$gads][2], 'AW-987654321/AbC-D_efG12') !== false, json_encode($r));
ops_save($db, 'GOOGLE_ADS_PURCHASE_LABEL', '', 'funnel-test', 'test');
$r = $trackRows();
af_check('Google Ads with the ID but no label is a warning that names the missing label, never a blocker', ($r[$gads][1] ?? null) === 'warn' && strpos($r[$gads][2], 'GOOGLE_ADS_PURCHASE_LABEL') !== false);
foreach ($adIds as $n) ops_save($db, $n, '', 'funnel-test', 'test');
$r = $trackRows();
af_check('nothing set: analytics blocks, Google Ads and TikTok are optional', ($r[$an][1] ?? null) === false && ($r[$gads][1] ?? null) === 'optional' && ($r[$tt][1] ?? null) === 'optional', json_encode($r));
putenv('TIKTOK_PIXEL_ID=not an id!');
$r = $trackRows();
af_check('a malformed server variable is named as such (set on the server) instead of passing as set', ($r[$tt][1] ?? null) === 'warn' && strpos($r[$tt][2], 'not in the form') !== false && strpos($r[$tt][2], 'set on the server') !== false);
putenv('TIKTOK_PIXEL_ID'); putenv('META_PIXEL_ID=1234567890123');
$r = $trackRows();
af_check('a server variable counts for the analytics row, as it does for the page', ($r[$an][1] ?? null) === true && strpos($r[$an][2], 'Meta pixel 1234567890123 (server variable)') !== false && strpos($r[$an][2], 'META_CAPI_TOKEN') !== false);
putenv('META_PIXEL_ID');
$launchSrc = $src('m/admin/launch.php');
af_check('the Launch page shows these rows (the old env-only GA4/pixel row is gone) and draws the optional state', strpos($launchSrc, 'launch_rows_tracking()') !== false
    && strpos($launchSrc, "\$set('GA4_ID')") === false && strpos($launchSrc, "\$ok === 'optional' ? '<span class=\"apill neu\">optional</span>'") !== false);
$saved('GA4_ID', 'G-FUNNEL2AB'); $saved('META_PIXEL_ID', '1234567890123'); $saved('GOOGLE_ADS_ID', 'AW-987654321'); $saved('GOOGLE_ADS_PURCHASE_LABEL', 'AbC-D_efG12'); $saved('TIKTOK_PIXEL_ID', 'CFUNNELTEST1234567AB');

/* 10.8 the CSP lists Google Ads and TikTok, and stays report-only */
$ht = $src('.htaccess');
$csp = preg_match('~Header always set Content-Security-Policy-Report-Only "([^"]+)"~', $ht, $cm) ? $cm[1] : '';
$cspDir = static function (string $name) use ($csp): string { return preg_match('~(?:^|;\s*)'.preg_quote($name, '~').'\s+([^;]+)~', $csp, $m) ? ' '.$m[1].' ' : ''; };
af_check('CSP script-src allows the Google Ads and TikTok scripts', strpos($cspDir('script-src'), ' https://www.googleadservices.com ') !== false && strpos($cspDir('script-src'), ' https://googleads.g.doubleclick.net ') !== false
    && strpos($cspDir('script-src'), ' https://analytics.tiktok.com ') !== false && strpos($cspDir('script-src'), ' https://www.googletagmanager.com ') !== false);
af_check('CSP connect-src allows what they send to', strpos($cspDir('connect-src'), ' https://www.google.com ') !== false && strpos($cspDir('connect-src'), ' https://www.googleadservices.com ') !== false
    && strpos($cspDir('connect-src'), ' https://googleads.g.doubleclick.net ') !== false && strpos($cspDir('connect-src'), ' https://analytics.tiktok.com ') !== false && strpos($cspDir('connect-src'), ' https://www.facebook.com ') !== false);
af_check('it is still report-only: no enforced Content-Security-Policy header', $csp !== '' && preg_match('~Header always set Content-Security-Policy "~', $ht) === 0 && substr_count($ht, 'Content-Security-Policy-Report-Only') === 1);

/* 10.9 real pages: the trackers from Admin, Global Privacy Control, the cookie notice, the landing page */
if ($up) {
    $wj = ['upw_consent' => 'accepted'];
    $pg = af_http($port, 'GET', '/m/product.php?id=900301', $wj);
    af_check('a real page with consent loads the four trackers from the IDs saved in Admin', $pg['status'] === 200 && strpos($pg['body'], 'gtag/js?id=G-FUNNEL2AB') !== false
        && strpos($pg['body'], "gtag('config','AW-987654321');") !== false && strpos($pg['body'], "fbq('init','1234567890123')") !== false && strpos($pg['body'], "ttq.load('CFUNNELTEST1234567AB')") !== false, $pg['status'].' '.$serverErrors());
    $gj = ['upw_consent' => 'accepted'];
    $gp = af_http($port, 'GET', '/m/product.php?id=900301', $gj, null, ['Sec-GPC: 1']);
    af_check('with Sec-GPC: 1 the same page has no tracker HTML and no ID, even with the cookie accepted', $gp['status'] === 200 && $leaks($gp['body']) === [], implode(', ', $leaks($gp['body'])));
    af_check('and its cookie notice offers no Accept: it says analytics and ads stay off, with one OK', strpos($gp['body'], 'id="ckAccept"') === false && strpos($gp['body'], 'id="ckDecline"') === false
        && strpos($gp['body'], 'id="ckGpcOk"') !== false && strpos($gp['body'], 'Global Privacy Control signal, so analytics and ads stay off here') !== false && strpos($gp['body'], 'data-gpc="1"') !== false);
    $nj = [];
    $np = af_http($port, 'GET', '/m/product.php?id=900301', $nj);
    af_check('without consent no tracker HTML either, and the notice offers Decline and Accept', $np['status'] === 200 && $leaks($np['body']) === [] && strpos($np['body'], 'id="ckAccept"') !== false
        && strpos($np['body'], 'id="ckDecline"') !== false && strpos($np['body'], 'data-gpc="0"') !== false, implode(', ', $leaks($np['body'])));
    af_check('the notice\'s script also honors navigator.globalPrivacyControl: Accept removed, an earlier Accept shown again as declined', strpos($np['body'], 'navigator.globalPrivacyControl===true') !== false
        && strpos($np['body'], 'a.parentNode.removeChild(a)') !== false && strpos($np['body'], "(gpc && choice==='accepted')") !== false);

    af_sql($db, "INSERT INTO m_landing (slug,title,headline,product_id,status) VALUES ('funneltest-lp','Funnel test','Feel the lift.',900301,'published')");
    $landingViews = static function () use ($db): array { $o = []; $q = $db->query("SELECT props_json FROM m_events WHERE name='LandingView' AND props_json LIKE '%funneltest-lp%'"); while ($q && ($row = $q->fetch_row())) $o[] = json_decode((string)$row[0], true); return $o; };
    $lj = [];
    $l1 = af_http($port, 'GET', '/m/l.php?slug=funneltest-lp&utm_source=funneltest', $lj);
    af_check('the campaign landing page logs no LandingView without consent (it used to)', $l1['status'] === 200 && $landingViews() === [], $l1['status'].' '.$serverErrors());
    $lg = ['upw_consent' => 'accepted'];
    $l2 = af_http($port, 'GET', '/m/l.php?slug=funneltest-lp&utm_source=funneltest', $lg, null, ['Sec-GPC: 1']);
    af_check('nor with Global Privacy Control, even with the cookie accepted', $l2['status'] === 200 && $landingViews() === []);
    $la = ['upw_consent' => 'accepted'];
    $l3 = af_http($port, 'GET', '/m/l.php?slug=funneltest-lp&utm_source=funneltest', $la);
    $lvs = $landingViews();
    af_check('with consent it logs one, with the slug and the campaign tag', $l3['status'] === 200 && count($lvs) === 1 && ($lvs[0]['slug'] ?? '') === 'funneltest-lp' && ($lvs[0]['utm_source'] ?? '') === 'funneltest', json_encode($lvs));
}

/* 10.10 thank-you: a paid order is a Google Ads conversion; an unpaid one is not */
foreach ([['UP-FA0000A2', 'paid', 'captured', 45], ['UP-FA0000A3', 'pending', 'pending', 0]] as [$tref, $tstatus, $tpay, $tcap]) {
    $st = $db->prepare("INSERT INTO m_orders (ref,email,name,status,payment_status,subtotal,total,currency,amount_expected,amount_captured) VALUES (?,'funnel-buyer@example.test','Funnel Buyer',?,?,45,45,'USD',45,?)");
    $st->bind_param('sssd', $tref, $tstatus, $tpay, $tcap); $st->execute(); $toid = (int)$db->insert_id;
    af_sql($db, "INSERT INTO m_order_items (order_id,product_id,name,qty,price) VALUES ({$toid},900301,'FUNNELTEST Bottle',1,45.00)");
}
[$tyAds, $tyAdsErr] = $renderThanks('UP-FA0000A2');
$puAds = $events($tyAds, 'Purchase');
af_check('thank-you for a paid order: the Google tag loads the Ads ID, upwTrack holds the conversion, Purchase carries the transaction_id, value and currency',
    strpos($tyAds, "gtag('config','AW-987654321');") !== false && strpos($tyAds, 'AWC="AW-987654321/AbC-D_efG12"') !== false && count($puAds) === 1
    && ($puAds[0]['transaction_id'] ?? '') === 'UP-FA0000A2' && (float)($puAds[0]['value'] ?? 0) === 45.0 && ($puAds[0]['currency'] ?? '') === 'USD', substr($tyAdsErr, 0, 300));
[$tyUnpaid, $tyUnpaidErr] = $renderThanks('UP-FA0000A3');
af_check('an unpaid order sends no Purchase, so Google Ads counts nothing', strpos($tyUnpaid, 'Order UP-FA0000A3') !== false && $events($tyUnpaid, 'Purchase') === [], substr($tyUnpaidErr, 0, 300));

/* ---------- clean up ---------- */
$cleanup();
unset($_COOKIE['upw_consent']);
echo $failures === 0 ? "\nADS FUNNEL PASS\n" : "\nADS FUNNEL FAIL ({$failures})\n";
exit($failures === 0 ? 0 : 1);
