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
 * Group 3 (section 11): the first touch keeps the ad click ids (fbclid, gclid, gbraid, wbraid, ttclid, msclkid) and,
 * only after consent, lives on in upw_attr, a signed 90-day cookie that is refused when changed and removed on decline
 * or GPC; the click ids reach the order, the lead and the payment intent; Meta's fbc is built from the fbclid when the
 * cookie is missing; a payment PayPal or Paystack confirms with no browser sends one server Purchase ('Purchase-<ref>',
 * the thank-you page's id) with the consent and match data saved at checkout, never twice and never without consent;
 * the dashboard and Finance show campaign and ad click beside the source.
 * Group 4 (section 12): the bag is saved once an address is known (sign-up, quiz, free guide, sign-in, checkout's email
 * with the box ticked), only with marketing consent and in the shopper's own currency; reminders go at 2, 24 and 72 hours,
 * stop on a purchase or an unsubscribe, at most one a day; a bundle keeps its bundle price and is left out once it ends;
 * the email button brings the bag back in any browser.
 * Group 5 (section 13): the product feed (m/catalog.php) is well-formed RSS with the g: namespace, lists only what is on
 * sale under the pixel's id, priced as the bag prices it (dollars, or naira on ?country=NG), in or out of stock, with the
 * approved copy as plain text and no disease sentence; a bundle only inside its dates, at its bundle price as the sale
 * price with its window; cacheable with an ETag and no cookie. The product page is og:type product with its price and SKU
 * (also in the structured data). The Launch checklist names the feed. Admin > Growth numbers shows sessions, steps,
 * orders, revenue, leads and rates by first-touch source, campaign and ad, from events that carry their visit.
 * It sets up every product, order and setting it needs and puts them back afterwards.
 */
putenv('APP_ENV=test');
if (strlen((string)getenv('APP_SECRET')) < 32) putenv('APP_SECRET=ads-funnel-test-secret-at-least-32-characters');   /* upw_attr is signed with it */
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
    /* group 3: the leads, payments and orders of section 11 (every address is ft3-...@example.test) */
    $ft3Refs = "SELECT ref FROM m_orders WHERE email LIKE 'ft3-%@example.test' OR ref IN ('UP-FA0000B1','UP-FA0000B2')";
    $db->query("DELETE FROM m_events WHERE event_id IN (SELECT CONCAT('Purchase-',ref) FROM ({$ft3Refs}) x) OR email LIKE 'ft3-%@example.test'");
    $db->query("DELETE FROM m_order_items WHERE order_id IN (SELECT id FROM (SELECT id FROM m_orders WHERE email LIKE 'ft3-%@example.test' OR ref IN ('UP-FA0000B1','UP-FA0000B2')) x)");
    $db->query("DELETE FROM m_order_state_events WHERE order_ref IN (SELECT ref FROM ({$ft3Refs}) x)");
    $db->query("DELETE FROM m_inventory_reservations WHERE payment_intent_id IN (SELECT id FROM (SELECT id FROM m_payment_intents WHERE JSON_UNQUOTE(JSON_EXTRACT(customer_snapshot,'$.email')) LIKE 'ft3-%@example.test' OR order_ref IN ('UP-FA0000B1','UP-FA0000B2')) x)");
    $db->query("DELETE FROM m_payment_events WHERE event_id LIKE 'WH-FT3-%' OR event_id LIKE 'browser:FTCAP%' OR provider_order_id LIKE 'FTPP%' OR event_id LIKE 'charge.success:73%'");
    $db->query("DELETE FROM m_payment_intents WHERE JSON_UNQUOTE(JSON_EXTRACT(customer_snapshot,'$.email')) LIKE 'ft3-%@example.test' OR order_ref IN ('UP-FA0000B1','UP-FA0000B2')");
    $db->query("DELETE FROM m_orders WHERE email LIKE 'ft3-%@example.test' OR ref IN ('UP-FA0000B1','UP-FA0000B2')");
    foreach (['m_leads', 'm_marketing_consent_events', 'm_crm_contacts', 'm_lifecycle_enrollments', 'm_quiz_answers'] as $t) $db->query("DELETE FROM {$t} WHERE email LIKE 'ft3-%@example.test'");
    $db->query("DELETE FROM m_email_queue WHERE to_email LIKE 'ft3-%@example.test'");
    $db->query("DELETE FROM m_rate WHERE rkey LIKE '%198.51.100.7%'");
    /* group 4: the saved bags, leads, orders and emails of section 12 (every address is ft4-...@example.test; a bag the
       earlier sections' sign-ups saved too), the bundle, the welcome code and the signed-in shopper */
    $db->query("DELETE FROM m_carts WHERE email LIKE 'ft4-%@example.test' OR email LIKE 'ft3-%@example.test' OR email LIKE 'funnel-%@example.test'");
    $db->query("DELETE FROM m_order_items WHERE order_id IN (SELECT id FROM (SELECT id FROM m_orders WHERE email LIKE 'ft4-%@example.test') x)");
    $db->query("DELETE FROM m_orders WHERE email LIKE 'ft4-%@example.test'");
    foreach (['m_leads', 'm_marketing_consent_events', 'm_crm_contacts', 'm_lifecycle_enrollments', 'm_lifecycle_events', 'm_quiz_answers', 'm_suppress'] as $t) $db->query("DELETE FROM {$t} WHERE email LIKE 'ft4-%@example.test'");
    $db->query("DELETE FROM m_email_queue WHERE to_email LIKE 'ft4-%@example.test'");
    $db->query("DELETE FROM m_rate WHERE rkey LIKE '%198.51.100.4_'");
    $db->query('DELETE FROM m_pack_items WHERE pack_product_id=900303');
    if ($db->query("SHOW TABLES LIKE 'm_catalog_publications'")->num_rows > 0) $db->query('DELETE FROM m_catalog_publications WHERE product_id=900303');
    $db->query('DELETE FROM eshop_products WHERE product_id=900303');
    $db->query("DELETE FROM m_settings WHERE setting_key='bundle.900303'");
    $db->query("DELETE FROM m_promos WHERE code='FT4WELCOME'");
    if ($db->query("SHOW TABLES LIKE 'guest_registration'")->num_rows > 0) $db->query("DELETE FROM guest_registration WHERE email LIKE 'ft4-%@example.test'");
    /* group 5: the feed's products and bundle, the funnel's events, orders and leads (every address is ft5-...@example.test) */
    $db->query("DELETE FROM m_events WHERE event_id LIKE 'FT5-%'");
    $db->query("DELETE FROM m_order_items WHERE order_id IN (SELECT id FROM (SELECT id FROM m_orders WHERE email LIKE 'ft5-%@example.test') x)");
    $db->query("DELETE FROM m_orders WHERE email LIKE 'ft5-%@example.test'");
    foreach (['m_leads', 'm_marketing_consent_events', 'm_crm_contacts', 'm_lifecycle_enrollments', 'm_lifecycle_events', 'm_carts'] as $t) $db->query("DELETE FROM {$t} WHERE email LIKE 'ft5-%@example.test'");
    $db->query("DELETE FROM m_email_queue WHERE to_email LIKE 'ft5-%@example.test'");
    $db->query("DELETE FROM m_rate WHERE rkey LIKE '%198.51.100.5_%'");
    $db->query('DELETE FROM m_pack_items WHERE pack_product_id=900505');
    if ($db->query("SHOW TABLES LIKE 'm_catalog_publications'")->num_rows > 0) $db->query('DELETE FROM m_catalog_publications WHERE product_id BETWEEN 900501 AND 900506');
    $db->query('DELETE FROM eshop_products WHERE product_id BETWEEN 900501 AND 900506');
    $db->query("DELETE FROM m_settings WHERE setting_key='bundle.900505'");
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

/* =====================================================================================================
 * 11. Group 3: attribution that survives the in-app browser, and a Purchase for every paid order
 * ===================================================================================================== */
require_once __DIR__.'/../m/inc/pay.php';
require_once __DIR__.'/../m/inc/payments.php';
require_once __DIR__.'/../m/inc/paystack.php';
putenv('COMMISSIONS_ENABLED=0');
$appSecret = (string)getenv('APP_SECRET');
$run3 = strtolower(bin2hex(random_bytes(3)));
unset($_SERVER['HTTP_SEC_GPC']);
$_COOKIE = ['upw_consent' => 'accepted'];

/* 11.1 the first touch keeps the click ids */
$touch = attribution_from_request(['utm_source' => 'facebook', 'utm_campaign' => 'xmas-trio', 'fbclid' => 'IwAR0Fun_nel-1', 'gclid' => 'Cj0KCQ.test~1', 'gbraid' => '0AAAAA-gb',
    'wbraid' => 'CjkKwb', 'ttclid' => 'E.C.P.tt_1', 'msclkid' => '3f2a1b0c4d5e6f70', 'other' => 'x'], ['REQUEST_URI' => '/m/l.php?slug=x&fbclid=IwAR0Fun_nel-1', 'HTTP_HOST' => 'upward.test']);
af_check('11.1 the first touch keeps the six ad click ids beside the UTM tags, with the landing page and the time',
    $touch['source'] === 'facebook' && $touch['campaign'] === 'xmas-trio' && $touch['fbclid'] === 'IwAR0Fun_nel-1' && $touch['gclid'] === 'Cj0KCQ.test~1' && $touch['gbraid'] === '0AAAAA-gb'
    && $touch['wbraid'] === 'CjkKwb' && $touch['ttclid'] === 'E.C.P.tt_1' && $touch['msclkid'] === '3f2a1b0c4d5e6f70' && !isset($touch['other'])
    && $touch['landing'] === '/m/l.php?slug=x&fbclid=IwAR0Fun_nel-1' && abs($touch['ts'] - time()) < 5, json_encode($touch));
$bare = attribution_from_request(['fbclid' => 'IwAR0OnlyClick'], ['REQUEST_URI' => '/m/index.php?fbclid=IwAR0OnlyClick']);
af_check('11.1 a click id alone is a first touch (an in-app browser sends no referrer, and an ad may carry no UTM tags)', ($bare['fbclid'] ?? '') === 'IwAR0OnlyClick' && ($bare['source'] ?? null) === '');
af_check('11.1 a click id keeps only the characters the platforms use, at most 255', attribution_clean_click_id('abc<script>"x') === 'abcscriptx' && attribution_clean_click_id(['a']) === ''
    && strlen(attribution_clean_click_id(str_repeat('a', 400))) === 255 && attribution_from_request(['gclid' => ['x']], []) === []);

/* 11.2 the cookie is signed, and refused when changed */
$signed = attribution_cookie_encode($touch);
$back = attribution_cookie_decode($signed);
af_check('11.2 upw_attr is signed with APP_SECRET and reads back the same first touch', $signed !== '' && is_array($back) && $back['source'] === 'facebook' && $back['campaign'] === 'xmas-trio'
    && $back['fbclid'] === 'IwAR0Fun_nel-1' && $back['msclkid'] === '3f2a1b0c4d5e6f70' && $back['landing'] === $touch['landing'] && $back['ts'] === $touch['ts'], $signed);
$forge = static function (string $cookie, array $change): string {
    [$body, $sig] = explode('.', $cookie, 2);
    return attribution_b64url((string)json_encode($change + (array)json_decode((string)base64_decode(strtr($body, '-_', '+/')), true), JSON_UNESCAPED_SLASHES)).'.'.$sig;
};
[$sBody, $sSig] = explode('.', $signed, 2);
af_check('11.2 a cookie whose contents were changed (another source, another click id) is refused', attribution_cookie_decode($forge($signed, ['source' => 'google'])) === null
    && attribution_cookie_decode($forge($signed, ['fbclid' => 'IwAR0Stolen'])) === null);
af_check('11.2 a changed signature, a missing one, or anything not in the signed form is refused', attribution_cookie_decode($sBody.'.'.(($sSig[0] === 'A' ? 'B' : 'A').substr($sSig, 1))) === null
    && attribution_cookie_decode($sBody) === null && attribution_cookie_decode('') === null && attribution_cookie_decode('abc.def') === null);
putenv('APP_SECRET=another-site-secret-entirely-at-least-32-characters'); $otherSite = attribution_cookie_encode($touch); putenv('APP_SECRET='.$appSecret);
af_check('11.2 a cookie signed with another secret is refused', $otherSite !== '' && attribution_cookie_decode($otherSite) === null);
af_check('11.2 a first touch older than 90 days is refused; one of 89 days is read', attribution_cookie_decode(attribution_cookie_encode(['source' => 'old', 'ts' => time() - 91 * 86400])) === null
    && is_array(attribution_cookie_decode(attribution_cookie_encode(['source' => 'recent', 'ts' => time() - 89 * 86400]))));
putenv('APP_SECRET=short'); $unsigned = attribution_cookie_encode($touch); putenv('APP_SECRET='.$appSecret);
af_check('11.2 without APP_SECRET no cookie is made at all (nothing unsigned is kept)', $unsigned === '');
$opt = attribution_cookie_options(time() + 90 * 86400);
$_SERVER['HTTP_X_FORWARDED_PROTO'] = 'https'; $secureOpt = attribution_cookie_options(0)['secure']; unset($_SERVER['HTTP_X_FORWARDED_PROTO']);
putenv('APP_ENV=production'); $prodOpt = attribution_cookie_options(0)['secure']; putenv('APP_ENV=test');
af_check('11.2 the cookie is HttpOnly, SameSite=Lax, for the whole site, 90 days; Secure on HTTPS and always in production', $opt['httponly'] === true && $opt['samesite'] === 'Lax'
    && $opt['path'] === '/' && abs($opt['expires'] - time() - 90 * 86400) < 5 && $secureOpt === true && $prodOpt === true);

/* 11.3 through a real web server: no cookie without consent, written after Accept, read back on a later visit */
$leadRow = static function (string $email) use ($db): ?array {
    $st = $db->prepare('SELECT utm_source,utm_campaign,fbclid,gclid,ttclid,msclkid FROM m_leads WHERE email=?'); $st->bind_param('s', $email); $st->execute();
    return $st->get_result()->fetch_assoc() ?: null;
};
if ($up) {
    $rawAttr = static function (string $path, array $cookies, array $headers, string $ip) use ($port): array {
        $h = array_merge(['Accept: text/html', 'X-Forwarded-For: '.$ip], $headers);
        if ($cookies) $h[] = 'Cookie: '.implode('; ', array_map(static fn($k, $v) => $k.'='.$v, array_keys($cookies), $cookies));
        @file_get_contents('http://127.0.0.1:'.$port.$path, false, stream_context_create(['http' => ['method' => 'GET', 'ignore_errors' => true, 'follow_location' => 0, 'timeout' => 60, 'header' => implode("\r\n", $h)."\r\n"]]));
        $lines = function_exists('http_get_last_response_headers') ? (http_get_last_response_headers() ?? []) : ($http_response_header ?? []);
        return array_values(array_filter($lines, static fn($l) => stripos($l, 'Set-Cookie: upw_attr=') === 0));
    };
    $vjar = [];
    af_http($port, 'GET', '/m/free.php?utm_source=fttest&utm_campaign=spring-sale&fbclid=IwAR0FTEST1&gclid=CjFTEST1', $vjar, null, [], '198.51.100.71');
    af_check('11.3 an ad click before any choice on the cookie notice: no upw_attr cookie, the first touch waits in the session', !isset($vjar['upw_attr']) && isset($vjar['upward_session']), json_encode($vjar));
    $vjar['upw_consent'] = 'accepted';
    af_http($port, 'GET', '/m/free.php', $vjar, null, [], '198.51.100.71');
    $kept = attribution_cookie_decode((string)($vjar['upw_attr'] ?? ''));
    af_check('11.3 after Accept the next page writes upw_attr, signed, holding that first touch with its click ids', is_array($kept) && $kept['source'] === 'fttest' && $kept['campaign'] === 'spring-sale'
        && ($kept['fbclid'] ?? '') === 'IwAR0FTEST1' && ($kept['gclid'] ?? '') === 'CjFTEST1', (string)($vjar['upw_attr'] ?? '').' '.$serverErrors());
    $hdr = $rawAttr('/m/free.php?utm_source=fthdr&fbclid=IwAR0HDR', ['upw_consent' => 'accepted'], [], '198.51.100.72');
    $hdrS = $rawAttr('/m/free.php?utm_source=fthdr&fbclid=IwAR0HDR', ['upw_consent' => 'accepted'], ['X-Forwarded-Proto: https'], '198.51.100.72');
    af_check('11.3 the header says HttpOnly, SameSite=Lax, path /, 90 days (Max-Age=7776000), and Secure over HTTPS', count($hdr) === 1 && stripos($hdr[0], '; HttpOnly') !== false
        && stripos($hdr[0], 'SameSite=Lax') !== false && stripos($hdr[0], 'Max-Age=7776000') !== false && stripos($hdr[0], 'path=/') !== false && stripos($hdr[0], '; secure') === false
        && count($hdrS) === 1 && stripos($hdrS[0], '; secure') !== false, implode(' | ', array_merge($hdr, $hdrS)));
    $noneH = $rawAttr('/m/free.php?utm_source=fthdr&fbclid=IwAR0HDR', [], [], '198.51.100.72');
    $declH = $rawAttr('/m/free.php?utm_source=fthdr&fbclid=IwAR0HDR', ['upw_consent' => 'declined'], [], '198.51.100.72');
    $gpcH = $rawAttr('/m/free.php?utm_source=fthdr&fbclid=IwAR0HDR', ['upw_consent' => 'accepted'], ['Sec-GPC: 1'], '198.51.100.72');
    af_check('11.3 no upw_attr without a choice, when declined, or with Global Privacy Control (even with the cookie accepted)', $noneH === [] && $declH === [] && $gpcH === [], implode(' | ', array_merge($noneH, $declH, $gpcH)));
    $goneG = $rawAttr('/m/free.php', ['upw_consent' => 'accepted', 'upw_attr' => $vjar['upw_attr'] ?? ''], ['Sec-GPC: 1'], '198.51.100.73');
    $goneD = $rawAttr('/m/free.php', ['upw_consent' => 'declined', 'upw_attr' => $vjar['upw_attr'] ?? ''], [], '198.51.100.73');
    af_check('11.3 a visitor who declines later, or sends Global Privacy Control, has the cookie removed', count($goneG) === 1 && strpos($goneG[0], 'upw_attr=deleted;') !== false
        && count($goneD) === 1 && strpos($goneD[0], 'upw_attr=deleted;') !== false, implode(' | ', array_merge($goneG, $goneD)));

    $leadVia = static function (array $jar, string $email, string $ip, array $headers = []) use ($port): array {
        $page = af_http($port, 'GET', '/m/free.php', $jar, null, $headers, $ip);
        $csrf = preg_match('/name="csrf" value="([a-f0-9]+)"/', $page['body'], $m) ? $m[1] : '';
        $r = af_http($port, 'POST', '/m/lead.php', $jar, ['__json' => ['email' => $email, 'marketing_consent' => true, 'csrf' => $csrf, 'source' => 'funnel_test']], $headers, $ip);
        return [$r, $jar];
    };
    $e1 = "ft3-back-{$run3}@example.test";
    [$r1] = $leadVia(['upw_consent' => 'accepted', 'upw_attr' => (string)($vjar['upw_attr'] ?? '')], $e1, '198.51.100.74');
    $row1 = $leadRow($e1);
    af_check('11.3 a later visit in a new session (as when an in-app browser hands over to another) reads the first touch back from the cookie: the lead is credited, click ids included',
        $r1['status'] === 200 && $row1 && $row1['utm_source'] === 'fttest' && $row1['utm_campaign'] === 'spring-sale' && $row1['fbclid'] === 'IwAR0FTEST1' && $row1['gclid'] === 'CjFTEST1',
        $r1['body'].' '.json_encode($row1).' '.$serverErrors());
    $e2 = "ft3-forged-{$run3}@example.test";
    [$r2, $j2] = $leadVia(['upw_consent' => 'accepted', 'upw_attr' => $forge((string)($vjar['upw_attr'] ?? ''), ['source' => 'google', 'fbclid' => 'IwAR0Stolen'])], $e2, '198.51.100.75');
    $row2 = $leadRow($e2);
    af_check('11.3 a changed cookie is removed and credits nothing', $r2['status'] === 200 && ($j2['upw_attr'] ?? '') === 'deleted' && $row2 && $row2['utm_source'] === '' && $row2['fbclid'] === null, json_encode([$row2, $j2]));
    $e3 = "ft3-gpc-{$run3}@example.test";
    [$r3, $j3] = $leadVia(['upw_consent' => 'accepted', 'upw_attr' => (string)($vjar['upw_attr'] ?? '')], $e3, '198.51.100.76', ['Sec-GPC: 1']);
    $row3 = $leadRow($e3);
    af_check('11.3 with Global Privacy Control the cookie is never read: removed, and the lead is not credited from it', $r3['status'] === 200 && ($j3['upw_attr'] ?? '') === 'deleted'
        && $row3 && $row3['utm_source'] === '' && $row3['fbclid'] === null, json_encode([$row3, $j3]));

    /* 11.4 the quiz stores the click id on a new lead; an address already on the list keeps its first touch */
    $quizLead = static function (string $query, string $email, string $ip) use ($port): ?array {
        $jar = ['upw_consent' => 'accepted'];
        $page = af_http($port, 'GET', '/m/quiz.php'.$query, $jar, null, [], $ip);
        $csrf = preg_match('/name="csrf" value="([a-f0-9]+)"/', $page['body'], $m) ? $m[1] : '';
        return json_decode(af_http($port, 'POST', '/m/quiz.php', $jar, ['csrf' => $csrf, 'goal' => 'sugar', 'email' => $email], [], $ip)['body'], true);
    };
    $qe = "ft3-quiz-{$run3}@example.test";
    $q1 = $quizLead('?utm_source=ftquiz&ttclid=E.C.P.FTQUIZ1', $qe, '198.51.100.77');
    $qrow = $leadRow($qe);
    af_check('11.4 the quiz stores the click id on a new lead, beside its UTM tags', ($q1['ok'] ?? false) === true && $qrow && $qrow['utm_source'] === 'ftquiz' && $qrow['ttclid'] === 'E.C.P.FTQUIZ1', json_encode([$q1, $qrow]));
    $q2 = $quizLead('?utm_source=ftother&msclkid=FTMSCLK2', $qe, '198.51.100.78');
    $qrow2 = $leadRow($qe);
    af_check('11.4 a later visit with another click id does not overwrite the first touch of an address already on the list', ($q2['ok'] ?? false) === true && $qrow2
        && $qrow2['utm_source'] === 'ftquiz' && $qrow2['ttclid'] === 'E.C.P.FTQUIZ1' && $qrow2['msclkid'] === null, json_encode($qrow2));
}

/* 11.5 Meta's fbc from the fbclid when the _fbc cookie is missing */
$_COOKIE = ['upw_consent' => 'accepted']; $_GET = [];
$_SESSION['m_attr'] = ['source' => 'facebook', 'ts' => 1764900000, 'fbclid' => 'IwAR0FBC1'];
$fbcEvent = capi_event('Lead', 'FunnelTest-fbc1', '', null, 'USD');
af_check('11.5 no _fbc cookie but an fbclid known: fbc is fb.1.<time of the click in ms>.<fbclid>', ($fbcEvent['user_data']['fbc'] ?? '') === 'fb.1.1764900000000.IwAR0FBC1', json_encode($fbcEvent['user_data']));
$_GET = ['fbclid' => 'IwAR0FROMLINK'];
$linkEvent = capi_event('Lead', 'FunnelTest-fbc2', '', null, 'USD');
af_check('11.5 a click id in this very link is the newest click', preg_match('/^fb\.1\.\d{13}\.IwAR0FROMLINK$/', (string)($linkEvent['user_data']['fbc'] ?? '')) === 1, json_encode($linkEvent['user_data']));
$_GET = []; $_COOKIE['_fbc'] = 'fb.1.1764000000000.IwAR0COOKIE'; $_COOKIE['_fbp'] = 'fb.1.1764000000000.987654321';
$cookieEvent = capi_event('Lead', 'FunnelTest-fbc3', '', null, 'USD');
af_check('11.5 the _fbc cookie, when the pixel wrote one, is used as it is', ($cookieEvent['user_data']['fbc'] ?? '') === 'fb.1.1764000000000.IwAR0COOKIE' && ($cookieEvent['user_data']['fbp'] ?? '') === 'fb.1.1764000000000.987654321');
$_COOKIE['_fbc'] = 'x"><script>'; unset($_SESSION['m_attr']['fbclid']);
af_check('11.5 a _fbc cookie not in Meta\'s form is not passed on', !isset(capi_event('Lead', 'FunnelTest-fbc4', '', null, 'USD')['user_data']['fbc']));
$_SESSION['m_attr'] = [];

/* 11.6 a payment confirmed by PayPal's webhook: one server Purchase, with what was saved at checkout */
putenv('PAYPAL_MERCHANT_ID=MERCHANT-FUNNEL'); putenv('META_CAPI_TOKEN=funnel-test-token');
$GLOBALS['af_capi'] = [];
$GLOBALS['upward_capi_transport'] = static function (string $url, string $json): array { $GLOBALS['af_capi'][] = ['url' => $url, 'body' => json_decode($json, true)]; return [200, '{"events_received":1}']; };
$checkoutAs = static function (array $cookies, array $attr, array $server = []): void {
    $_COOKIE = $cookies; $_GET = []; $_SESSION['m_attr'] = $attr;
    unset($_SESSION['m_open_intent'], $_SERVER['HTTP_SEC_GPC']);
    $_SERVER['REMOTE_ADDR'] = '203.0.113.77'; $_SERVER['HTTP_USER_AGENT'] = 'Mozilla/5.0 (iPhone) FunnelTest [FBAN/FBIOS]';
    foreach ($server as $k => $v) $_SERVER[$k] = $v;
};
$webhookAs = static function (): void {   /* what a provider's server-to-server call looks like: no cookies, no session of the shopper */
    $_COOKIE = []; $_GET = []; $_SESSION['m_attr'] = []; unset($_SESSION['m_open_intent'], $_SERVER['HTTP_SEC_GPC']);
    $_SERVER['REMOTE_ADDR'] = '173.0.82.126'; $_SERVER['HTTP_USER_AGENT'] = 'PayPal/AUHD-214.0-58443520';
};
$ft3Totals = ['items' => [['product_id' => 900301, 'name' => 'FUNNELTEST Bottle', 'qty' => 2, 'price' => 30.00, 'sub' => 0, 'line' => 60.00, 'unit_bv' => 25.0, 'line_bv' => 50.0, 'net_line_sales' => 60.00]],
    'subtotal' => 60.00, 'commissionable_subtotal' => 60.00, 'commissionable_bv' => 50.0, 'savings' => 0, 'qty_savings' => 0, 'discount' => 0, 'shipping' => 0, 'tax' => 0, 'tax_state' => '',
    'total' => 60.00, 'is_subscription' => 0, 'code' => ''];
$ft3Buyer = static fn(string $tag): array => ['email' => "ft3-{$tag}-{$run3}@example.test", 'name' => 'Funnel Buyer', 'phone' => '2145550100', 'address' => '1 Test Way, Irving TX 75038',
    'line1' => '1 Test Way', 'city' => 'Irving', 'state' => 'TX', 'zip' => '75038', 'user_id' => ''];
$intentRow = static function (string $intentRef) use ($db): array { $st = $db->prepare('SELECT * FROM m_payment_intents WHERE intent_ref=?'); $st->bind_param('s', $intentRef); $st->execute(); return $st->get_result()->fetch_assoc() ?: []; };
$orderRow = static function (string $ref) use ($db): array { $st = $db->prepare('SELECT * FROM m_orders WHERE ref=?'); $st->bind_param('s', $ref); $st->execute(); return $st->get_result()->fetch_assoc() ?: []; };
$serverRows = static function (string $ref) use ($db): int { $id = 'Purchase-'.$ref; $st = $db->prepare("SELECT COUNT(*) FROM m_events WHERE event_id=? AND source='server'"); $st->bind_param('s', $id); $st->execute(); return (int)$st->get_result()->fetch_row()[0]; };
$ppPayload = static fn(string $orderId, string $captureId): array => ['id' => $orderId, 'status' => 'COMPLETED', 'purchase_units' => [['payee' => ['merchant_id' => 'MERCHANT-FUNNEL'],
    'payments' => ['captures' => [['id' => $captureId, 'status' => 'COMPLETED', 'amount' => ['currency_code' => 'USD', 'value' => '60.00'], 'final_capture' => true]]]]]];

$ppTs = time() - 600;
$checkoutAs(['upw_consent' => 'accepted', '_fbp' => 'fb.1.1764900000000.1234567890'], ['source' => 'facebook', 'medium' => 'paid_social', 'campaign' => 'xmas-trio', 'content' => '', 'term' => '',
    'referrer' => '', 'landing' => '/m/l.php?slug=xmas&fbclid=IwAR0PAYPAL1', 'ts' => $ppTs, 'fbclid' => 'IwAR0PAYPAL1', 'gclid' => 'CjPAYPAL1']);
$ppIntent = payment_intent_create($ft3Totals, $ft3Buyer('paypal'));
$ppOrder = 'FTPP'.strtoupper($run3).'A1'; $ppCapture = 'FTCAP'.strtoupper($run3).'A1';
$ppReady = is_array($ppIntent) && payment_intent_attach_provider_order((string)$ppIntent['intent_ref'], $ppOrder);
$ir = $ppReady ? $intentRow((string)$ppIntent['intent_ref']) : [];
af_check('11.6 at checkout the intent keeps the choice (accepted), the _fbp cookie, the address and the browser, and the click ids beside the UTM snapshot',
    $ppReady && ($ir['ad_consent'] ?? '') === 'accepted' && $ir['ad_fbp'] === 'fb.1.1764900000000.1234567890' && $ir['ad_fbc'] === null && $ir['ad_client_ip'] === '203.0.113.77'
    && strpos((string)$ir['ad_user_agent'], 'FBAN/FBIOS') !== false && $ir['fbclid'] === 'IwAR0PAYPAL1' && $ir['gclid'] === 'CjPAYPAL1' && $ir['ttclid'] === null
    && (json_decode((string)$ir['attribution_snapshot'], true)['campaign'] ?? '') === 'xmas-trio', payment_intent_create_error().' '.json_encode($ir));
$webhookAs();
$ppRes = $ppReady ? payment_finalize_capture($ppOrder, $ppPayload($ppOrder, $ppCapture), 'WH-FT3-'.$run3.'-A', 'PAYMENT.CAPTURE.COMPLETED', hash('sha256', 'ft3-'.$ppOrder)) : [];
$ppRef = (string)($ppIntent['order_ref'] ?? '');
$calls = $GLOBALS['af_capi'];
$ev = $calls[0]['body']['data'][0] ?? [];
af_check('11.6 PayPal\'s webhook settles the order and one server Purchase goes, with the id the thank-you page uses', !empty($ppRes['ok']) && count($calls) === 1
    && ($ev['event_name'] ?? '') === 'Purchase' && ($ev['event_id'] ?? '') === 'Purchase-'.$ppRef, json_encode($ppRes).' calls='.count($calls));
af_check('11.6 it carries the address, browser and _fbp saved at checkout (not the webhook\'s own), and fbc built from the fbclid and the time of the click',
    ($ev['user_data']['client_ip_address'] ?? '') === '203.0.113.77' && strpos((string)($ev['user_data']['client_user_agent'] ?? ''), 'FBAN/FBIOS') !== false
    && ($ev['user_data']['fbp'] ?? '') === 'fb.1.1764900000000.1234567890' && ($ev['user_data']['fbc'] ?? '') === 'fb.1.'.($ppTs * 1000).'.IwAR0PAYPAL1'
    && ($ev['user_data']['em'][0] ?? '') === hash('sha256', "ft3-paypal-{$run3}@example.test"), json_encode($ev['user_data'] ?? []));
af_check('11.6 and the money and products: value, currency, order_id, content_ids, num_items; action_source website',
    (float)($ev['custom_data']['value'] ?? 0) === 60.0 && ($ev['custom_data']['currency'] ?? '') === 'USD' && ($ev['custom_data']['order_id'] ?? '') === $ppRef
    && ($ev['custom_data']['content_ids'] ?? null) === ['FUNNELTEST-A'] && ($ev['custom_data']['num_items'] ?? 0) === 2 && ($ev['action_source'] ?? '') === 'website', json_encode($ev['custom_data'] ?? []));
af_check('11.6 the token goes only in the address of the call, never in the event', strpos((string)($calls[0]['url'] ?? ''), '/1234567890123/events?access_token=funnel-test-token') !== false
    && strpos((string)json_encode($calls[0]['body'] ?? []), 'funnel-test-token') === false);
$po = $orderRow($ppRef);
af_check('11.6 the order carries the first touch: UTM source and campaign, fbclid and gclid in their own columns', ($po['utm_source'] ?? '') === 'facebook' && $po['utm_campaign'] === 'xmas-trio'
    && $po['fbclid'] === 'IwAR0PAYPAL1' && $po['gclid'] === 'CjPAYPAL1' && $po['gbraid'] === null && $po['msclkid'] === null, json_encode($po));
af_check('11.6 the order records that its Purchase went, and our own table has one Purchase row for it', $po['ad_purchase_at'] !== null && $po['ad_purchase_status'] === 'sent' && $serverRows($ppRef) === 1);
$again = payment_finalize_capture($ppOrder, $ppPayload($ppOrder, $ppCapture), 'WH-FT3-'.$run3.'-A2', 'PAYMENT.CAPTURE.COMPLETED', hash('sha256', 'ft3-'.$ppOrder.'-2'));
$late = payment_finalize_capture($ppOrder, $ppPayload($ppOrder, $ppCapture), 'browser:'.$ppCapture, 'BROWSER.CAPTURE.COMPLETED', hash('sha256', 'ft3b-'.$ppOrder));
af_check('11.6 PayPal sending it again, or the shopper\'s browser coming back after, sends nothing more', !empty($again['duplicate']) && !empty($late['duplicate']) && count($GLOBALS['af_capi']) === 1);
af_check('11.6 asked again directly, it answers that it was already sent', ad_purchase_signal($ppRef) === 'skip:claimed' && count($GLOBALS['af_capi']) === 1 && $serverRows($ppRef) === 1);
[$tyPp, $tyPpErr] = $renderThanks($ppRef);
$tyPu = $events($tyPp, 'Purchase');
af_check('11.6 the thank-you page then sends no second server copy, and its browser copy has the same event id, so Meta keeps one',
    count($tyPu) === 1 && ($tyPu[0]['event_id'] ?? '') === 'Purchase-'.$ppRef && $serverRows($ppRef) === 1 && ($orderRow($ppRef)['ad_purchase_status'] ?? '') === 'sent', substr($tyPpErr, 0, 300));

/* 11.7 declined at checkout: Paystack's webhook settles the order and nothing goes to Meta */
$checkoutAs(['upw_consent' => 'declined', '_fbp' => 'fb.1.1764900000000.555'], ['source' => 'tiktok', 'medium' => 'paid', 'campaign' => 'winter', 'content' => '', 'term' => '', 'referrer' => '',
    'landing' => '/m/index.php', 'ts' => time() - 60, 'ttclid' => 'E.C.P.PSDECLINED1']);
$psIntent = payment_intent_create($ft3Totals, $ft3Buyer('paystack'), 'paystack', 'USD');
$psRefIntent = (string)($psIntent['intent_ref'] ?? '');
$psReady = $psRefIntent !== '' && paystack_intent_attach($psRefIntent);
$ir2 = $psReady ? $intentRow($psRefIntent) : [];
af_check('11.7 declined at checkout: the intent says so and keeps no Meta cookie, address or browser; the click id is kept first-party, like the UTM tags',
    $psReady && ($ir2['ad_consent'] ?? '') === 'declined' && $ir2['ad_fbp'] === null && $ir2['ad_client_ip'] === null && $ir2['ad_user_agent'] === null && $ir2['ttclid'] === 'E.C.P.PSDECLINED1', json_encode($ir2));
$webhookAs();
$psData = ['id' => 7300000 + random_int(1, 99999), 'domain' => 'test', 'status' => 'success', 'reference' => $psRefIntent, 'amount' => 6000, 'currency' => 'USD', 'paid_at' => gmdate('Y-m-d\TH:i:s.000\Z'),
    'channel' => 'card', 'gateway_response' => 'Successful', 'customer' => ['email' => "ft3-paystack-{$run3}@example.test"], 'authorization' => ['reusable' => false]];
$psRes = $psReady ? payment_finalize_paystack($psRefIntent, $psData, 'charge.success:'.$psData['id'], 'PAYSTACK.CHARGE.SUCCESS', hash('sha256', (string)json_encode($psData))) : [];
$psRef = (string)($psIntent['order_ref'] ?? '');
af_check('11.7 Paystack\'s webhook settles the order; nothing goes to Meta and the order records why', !empty($psRes['ok']) && count($GLOBALS['af_capi']) === 1
    && ($orderRow($psRef)['ad_purchase_status'] ?? '') === 'skip:noconsent' && ($orderRow($psRef)['ttclid'] ?? '') === 'E.C.P.PSDECLINED1', json_encode($psRes));
$checkoutAs(['upw_consent' => 'accepted', '_fbp' => 'fb.1.1764900000000.555'], [], ['HTTP_SEC_GPC' => '1']);
$gpcCtx = payment_intent_ad_context();
af_check('11.7 Global Privacy Control at checkout counts as declined, whatever the cookie says, and nothing about the browser is kept', $gpcCtx['consent'] === 'declined' && $gpcCtx['ip'] === null && $gpcCtx['fbp'] === null && $gpcCtx['ua'] === null);
unset($_SERVER['HTTP_SEC_GPC']);

/* 11.7b a Smartship renewal charged in an operator's browser (Admin > Smartship > Retry) who once accepted cookies on the
   storefront and came from an ad: the renewal takes none of the operator's choice, browser or visit, and no Purchase goes */
$checkoutAs(['upw_consent' => 'accepted', '_fbp' => 'fb.1.1764900000000.999'], ['source' => 'facebook', 'medium' => 'paid_social', 'campaign' => 'operator-visit', 'content' => '', 'term' => '',
    'referrer' => '', 'landing' => '/m/l.php?fbclid=IwAR0OPERATOR1', 'ts' => time() - 120, 'fbclid' => 'IwAR0OPERATOR1', 'gclid' => 'CjOPERATOR1'], ['HTTP_USER_AGENT' => 'OperatorBrowser/1.0']);
$rnIntent = payment_intent_create($ft3Totals + ['smartship_renewal_of' => 987654], $ft3Buyer('renewal'), 'paypal', 'USD', ['no_hold_limit' => true]);
$rnOrder = 'FTPP'.strtoupper($run3).'R1'; $rnCapture = 'FTCAP'.strtoupper($run3).'R1';
$rnReady = is_array($rnIntent) && payment_intent_attach_provider_order((string)$rnIntent['intent_ref'], $rnOrder);
$irn = $rnReady ? $intentRow((string)$rnIntent['intent_ref']) : [];
af_check('11.7b a renewal intent made in an operator\'s browser saves "declined", no Meta cookie, address or browser, no click id and no visit attribution',
    $rnReady && ($irn['ad_consent'] ?? '') === 'declined' && $irn['ad_fbp'] === null && $irn['ad_fbc'] === null && $irn['ad_client_ip'] === null && $irn['ad_user_agent'] === null
    && $irn['fbclid'] === null && $irn['gclid'] === null && json_decode((string)$irn['attribution_snapshot'], true) === [], payment_intent_create_error().' '.json_encode($irn));
$capiBefore = count($GLOBALS['af_capi']);
$rnRes = $rnReady ? payment_finalize_capture($rnOrder, $ppPayload($rnOrder, $rnCapture), 'browser:'.$rnCapture, 'BROWSER.CAPTURE.COMPLETED', hash('sha256', 'ft3r-'.$rnOrder)) : [];
$rnRef = (string)($rnIntent['order_ref'] ?? '');
$rno = $orderRow($rnRef);
af_check('11.7b captured in that same request: nothing goes to Meta, and the renewal order is credited to no ad source or click',
    !empty($rnRes['ok']) && count($GLOBALS['af_capi']) === $capiBefore && ($rno['ad_purchase_status'] ?? '') === 'skip:noconsent' && ($rno['source'] ?? '') === 'smartship'
    && (string)($rno['utm_source'] ?? '') === '' && (string)($rno['utm_campaign'] ?? '') === '' && ($rno['fbclid'] ?? null) === null && ($rno['gclid'] ?? null) === null, json_encode($rnRes).' '.json_encode($rno));

/* 11.8 the shopper's own browser declined between checkout and payment: their latest choice wins */
$checkoutAs(['upw_consent' => 'accepted', '_fbp' => 'fb.1.1764900000000.777'], ['source' => 'google', 'medium' => 'cpc', 'campaign' => 'brand', 'content' => '', 'term' => '', 'referrer' => '',
    'landing' => '/m/index.php', 'ts' => time() - 30, 'gclid' => 'CjWITHDRAW1']);
$wIntent = payment_intent_create($ft3Totals, $ft3Buyer('withdrawn'));
$wOrder = 'FTPP'.strtoupper($run3).'B2'; $wCapture = 'FTCAP'.strtoupper($run3).'B2';
$wReady = is_array($wIntent) && payment_intent_attach_provider_order((string)$wIntent['intent_ref'], $wOrder);
$_SESSION['m_open_intent'] = (string)($wIntent['intent_ref'] ?? '');   /* this browser started the payment */
$_COOKIE = ['upw_consent' => 'declined'];                               /* and pressed Cookie preferences > Decline since */
$wRes = $wReady ? payment_finalize_capture($wOrder, $ppPayload($wOrder, $wCapture), 'browser:'.$wCapture, 'BROWSER.CAPTURE.COMPLETED', hash('sha256', 'ft3w-'.$wOrder)) : [];
$wRef = (string)($wIntent['order_ref'] ?? '');
af_check('11.8 the payment settles in the shopper\'s browser after they declined: nothing goes to Meta', !empty($wRes['ok']) && count($GLOBALS['af_capi']) === 1 && ($orderRow($wRef)['ad_purchase_status'] ?? '') === 'skip:noconsent', json_encode($wRes));
unset($_SESSION['m_open_intent']);

/* 11.9 a bank transfer applied in Admin: the customer's saved choice counts, never the operator's cookies; no saved choice leaves it to the thank-you page */
af_sql($db, "INSERT INTO m_orders (ref,email,name,status,payment_status,subtotal,total,currency,amount_expected,amount_captured,utm_source,utm_campaign,gclid) VALUES ('UP-FA0000B1','ft3-bank-{$run3}@example.test','Funnel Bank','paid','captured',45,45,'USD',45,45,'google','brand','CjBANK1')");
$bOid = (int)$db->insert_id;
af_sql($db, "INSERT INTO m_order_items (order_id,product_id,name,qty,price) VALUES ({$bOid},900301,'FUNNELTEST Bottle',1,45.00)");
$bKey = hash('sha256', 'ft3-bank-'.$run3); $bSnap = (string)json_encode(['source' => 'google', 'campaign' => 'brand', 'ts' => time() - 3600, 'gclid' => 'CjBANK1']);
$st = $db->prepare("INSERT INTO m_payment_intents (intent_ref,order_ref,provider,idempotency_key,expected_amount,currency,cart_snapshot,customer_snapshot,attribution_snapshot,status,expires_at,captured_at,ad_consent,ad_fbc,ad_client_ip,ad_user_agent,gclid)
    VALUES (?,'UP-FA0000B1','bank_transfer',?,45,'USD','{}',?,?,'captured',NOW(),NOW(),'accepted','fb.1.1764900000000.IwAR0BANK','198.51.100.99','FunnelTest Bank Browser','CjBANK1')");
$bIntentRef = 'PI-FT3BANK'.strtoupper($run3); $bCustomer = (string)json_encode(['email' => "ft3-bank-{$run3}@example.test"]);
$st->bind_param('ssss', $bIntentRef, $bKey, $bCustomer, $bSnap); $st->execute();
$_COOKIE = ['upw_consent' => 'declined']; $_SESSION['m_open_intent'] = 'PI-SOMEOTHERPAYMENT00000000';
$_SERVER['REMOTE_ADDR'] = '10.9.9.9'; $_SERVER['HTTP_USER_AGENT'] = 'Operator Browser';
payment_after_paid_signal('UP-FA0000B1');
$bEv = $GLOBALS['af_capi'][1]['body']['data'][0] ?? [];
af_check('11.9 an operator applying a bank transfer: the Purchase goes on the customer\'s saved choice, with their saved address, browser and fbc, not the operator\'s',
    count($GLOBALS['af_capi']) === 2 && ($bEv['event_id'] ?? '') === 'Purchase-UP-FA0000B1' && ($bEv['user_data']['client_ip_address'] ?? '') === '198.51.100.99'
    && ($bEv['user_data']['client_user_agent'] ?? '') === 'FunnelTest Bank Browser' && ($bEv['user_data']['fbc'] ?? '') === 'fb.1.1764900000000.IwAR0BANK'
    && ($orderRow('UP-FA0000B1')['ad_purchase_status'] ?? '') === 'sent', json_encode($bEv));
af_sql($db, "INSERT INTO m_orders (ref,email,name,status,payment_status,subtotal,total,currency,amount_expected,amount_captured) VALUES ('UP-FA0000B2','ft3-earnings-{$run3}@example.test','Funnel Earnings','paid','captured',30,30,'USD',30,30)");
$b2Signal = ad_purchase_signal('UP-FA0000B2'); $b2 = $orderRow('UP-FA0000B2');
af_check('11.9 an order with no saved choice (paid from earnings) is left to the thank-you page: not claimed, nothing sent', $b2Signal === 'skip:nochoice'
    && array_key_exists('ad_purchase_at', $b2) && $b2['ad_purchase_at'] === null && count($GLOBALS['af_capi']) === 2, $b2Signal);
unset($_SESSION['m_open_intent']);
$GLOBALS['upward_capi_transport'] = null; putenv('META_CAPI_TOKEN'); putenv('PAYPAL_MERCHANT_ID');

/* 11.10 the dashboard and Finance: campaign and ad click beside the source */
$mine = "amount_captured>0 AND ref IN ('".implode("','", array_map([$db, 'real_escape_string'], [$ppRef, $psRef, $wRef, 'UP-FA0000B1', $ref]))."')";
$bySource = [];
foreach (reports_sales_by_source($db, $mine, 'amount_captured/NULLIF(sales_rate,0)', 10) as $row) $bySource[$row['source'].'|'.$row['campaign'].'|'.$row['ad_click']] = [(int)$row['orders'], round((float)$row['revenue'], 2)];
af_check('11.10 sales by source come with the campaign and whether the visit was an ad click (Meta, Google, TikTok), and orders without one stay apart',
    ($bySource['facebook|xmas-trio|Meta click'] ?? null) === [1, 60.0] && ($bySource['tiktok|winter|TikTok click'] ?? null) === [1, 60.0]
    && ($bySource['google|brand|Google click'] ?? null) === [2, 105.0] && ($bySource['direct||'] ?? null) === [1, 60.0] && count($bySource) === 4, json_encode($bySource));
$adminSession = ['m_admin' => 1, 'm_admin_last_seen' => time(), 'm_admin_authenticated_at' => time(), 'm_admin_operator_id' => 'ft3-owner', 'm_admin_role' => 'admin',
    'm_admin_email' => 'ft3-owner@example.test', 'm_admin_session_version' => 1, 'm_csrf' => 'ft3csrf0123456789abcdef0123456789'];
$adminPage = static function (string $page) use ($root, $adminSession): string {
    $spec = ['root' => $root, 'page' => $page, 'session' => $adminSession, 'env' => ['APP_ENV' => 'test', 'APP_URL' => (string)getenv('APP_URL'), 'APP_SECRET' => (string)getenv('APP_SECRET'),
        'ADMIN_OPERATORS_JSON' => (string)json_encode([['id' => 'ft3-owner', 'email' => 'ft3-owner@example.test', 'password_hash' => password_hash('ft3-password', PASSWORD_BCRYPT, ['cost' => 4]), 'role' => 'admin']])]];
    $code = <<<'PHP'
$s = json_decode(base64_decode($argv[1]), true);
foreach ($s['env'] as $k => $v) putenv($k.'='.$v);
$_SERVER['REQUEST_METHOD'] = 'GET'; $_SERVER['SCRIPT_NAME'] = '/'.$s['page']; $_SERVER['PHP_SELF'] = '/'.$s['page']; $_SERVER['REQUEST_URI'] = '/'.$s['page'];
$_SERVER['REMOTE_ADDR'] = '127.0.0.1'; $_SERVER['HTTP_HOST'] = 'upward.test'; $_GET = []; $_POST = [];
require $s['root'].'/m/inc/lib.php';
foreach ($s['session'] as $k => $v) $_SESSION[$k] = $v;
chdir(dirname($s['root'].'/'.$s['page']));
require $s['root'].'/'.$s['page'];
PHP;
    $out = []; exec(escapeshellarg(PHP_BINARY).' -d display_errors=1 -d error_reporting=E_ALL -r '.escapeshellarg($code).' -- '.escapeshellarg(base64_encode((string)json_encode($spec))).' 2>&1', $out);
    return implode("\n", $out);
};
foreach (['m/admin/dashboard.php' => 'Sales after refunds', 'm/admin/finance.php' => 'Revenue'] as $pagePath => $moneyHead) {
    $html = $adminPage($pagePath);
    af_check("11.10 {$pagePath} shows Source, Campaign and Ad click columns, with no PHP error", strpos($html, '<th>Source</th><th>Campaign</th><th>Ad click</th>') !== false && strpos($html, $moneyHead) !== false
        && preg_match('/(Fatal error|Warning:|Notice:|Deprecated:|Uncaught)/', $html) === 0, substr((string)preg_replace('/\s+/', ' ', strip_tags($html)), 0, 400));
}

/* ---------- 12. abandoned bags and checkout that reach people (group 4) ----------
   A bag is saved for an address once it is known (add to bag, sign-up, quiz, free guide, sign-in, checkout's email with
   the box ticked), only with marketing consent, in the shopper's own currency. Up to three reminders follow: 2 hours,
   24 hours and 72 hours after the bag was saved, each only while the bag was not bought, the person did not unsubscribe
   and no other abandoned-bag email went in the last day. A bundle keeps its bundle price; once it ends, no email offers it. */
putenv('APPROVED_MARKETING_PROGRAMS=abandoned_cart_v1,brand_welcome_v1');
putenv('LIFECYCLE_SCANS=1');
putenv('PROMOTIONS_ENABLED=1');
putenv('WELCOME_OFFER_CODE=FT4WELCOME');
$chicago4 = new DateTimeZone('America/Chicago');
$GLOBALS['upward_bundle_now'] = new DateTimeImmutable('2026-12-10 12:00:00', $chicago4);
$keepCountries4 = []; $r = $db->query("SELECT country_code,sales_rate,commission_rate,enabled FROM m_countries WHERE country_code IN ('US','NG')");
while ($r && ($row = $r->fetch_assoc())) $keepCountries4[$row['country_code']] = $row;
af_sql($db, "UPDATE m_countries SET sales_rate=1,commission_rate=1,enabled=1 WHERE country_code='US'");
af_sql($db, "UPDATE m_countries SET sales_rate=1500,commission_rate=1000,enabled=1 WHERE country_code='NG'");
countries_all(false, true);
af_sql($db, "INSERT INTO m_promos (code,kind,value,label,min_subtotal,active,first_order_only) VALUES ('FT4WELCOME','percent',15,'',0,1,1)");
/* a retail bundle of the two test bottles at 25% off each until December 25 (60.00 loose, 45.00 bundled) */
af_sql($db, "INSERT INTO eshop_products (product_id,product_name,price,dp,points,bv,qty,image,description,category,status,sku,is_pack,pack_pv,product_type) VALUES (900303,'FUNNELTEST Duo',60.00,50.00,50,50,0,'','A bundle','Packs','1','FUNNELTEST-DUO',1,0,3)");
af_sql($db, 'INSERT INTO m_pack_items (pack_product_id,product_id,qty) VALUES (900303,900301,1),(900303,900302,1)');
if ($db->query("SHOW TABLES LIKE 'm_catalog_publications'")->num_rows > 0) {
    $row = $db->query('SELECT * FROM eshop_products WHERE product_id=900303')->fetch_assoc();
    $digest = catalog_product_digest($row); $pid = 900303; $price = 60.0; $points = 50.0; $bv = 50.0; $qty = 0;
    $st = $db->prepare("INSERT INTO m_catalog_publications (product_id,publication_status,approved_price,approved_points,approved_bv,approved_stock,product_sha256,published_by,published_at) VALUES (?,'published',?,?,?,?,?,'funnel:test',NOW())");
    $st->bind_param('idddis', $pid, $price, $points, $bv, $qty, $digest); $st->execute();
    catalog_publications(true);
}
setting_save($db, 'bundle.900303', ['percent' => 25, 'starts_at' => '2026-12-04 00:00:00', 'ends_at' => '2026-12-25 23:59:59', 'zone' => 'America/Chicago'], 'funnel-test', 'group 4 fixture');
settings_all(true); pack_items(900303, true);

$ft4Cart = static function (string $email) use ($db): ?array { $st = $db->prepare('SELECT * FROM m_carts WHERE email=?'); $st->bind_param('s', $email); $st->execute(); return $st->get_result()->fetch_assoc() ?: null; };
$ft4Mail = static function (string $email) use ($db): array { $st = $db->prepare("SELECT flow,step_key,subject,html FROM m_email_queue WHERE to_email=? AND program_key='abandoned_cart' ORDER BY id"); $st->bind_param('s', $email); $st->execute(); return $st->get_result()->fetch_all(MYSQLI_ASSOC); };
/* the bag was saved $saved hours ago; the last abandoned-bag email went $last hours ago (null: none) */
$ft4Age = static function (string $email, int $saved, ?int $last = null) use ($db): void {
    $st = $db->prepare('UPDATE m_carts SET saved_at=NOW()-INTERVAL ? HOUR, last_reminded_at=IF(?<0,NULL,NOW()-INTERVAL ? HOUR), updated_at=updated_at WHERE email=?');
    $l = $last ?? -1; $st->bind_param('iiis', $saved, $l, $l, $email); $st->execute();
};
$ft4Scan = static fn(): int => abandoned_carts_scan($db);
$ft4Bag = static function (array $cart, string $country = 'US'): void { $_SESSION = ['m_country' => $country, 'mcart' => $cart]; };
$ft4Count = static function (string $sql) use ($db): int { $r = $db->query($sql); return $r ? (int)$r->fetch_row()[0] : -1; };
$ft4Latest = static function (string $email) use ($db): array { $st = $db->prepare("SELECT action,source FROM m_marketing_consent_events WHERE email=? ORDER BY id DESC LIMIT 1"); $st->bind_param('s', $email); $st->execute(); return $st->get_result()->fetch_assoc() ?: []; };
$ft4Href = static function (string $html): string { return preg_match('~href="(https?://[^"]*/m/add\.php\?restore=[^"]+)"~', $html, $m) ? html_entity_decode($m[1], ENT_QUOTES) : ''; };

$mc = []; $r = $db->query('SHOW COLUMNS FROM m_carts'); while ($r && ($c = $r->fetch_assoc())) $mc[$c['Field']] = true;
af_check('12.0 migration 069 gives a saved bag its saved time, currency, country, price level and last reminder time', isset($mc['saved_at'], $mc['currency'], $mc['country_code'], $mc['price_channel'], $mc['last_reminded_at']));

/* 12.1 to 12.4 through the test web server */
if ($up) {
    /* a sign-up after an add to the bag */
    $lj = ['upw_consent' => 'accepted']; $ip = '198.51.100.41';
    af_http($port, 'GET', '/m/add.php?id=900301&qty=2', $lj, null, [], $ip);
    $fp = af_http($port, 'GET', '/m/free.php', $lj, null, [], $ip);
    $c4 = preg_match('/name="csrf" value="([a-f0-9]+)"/', $fp['body'], $cm) ? $cm[1] : '';
    $lr = json_decode(af_http($port, 'POST', '/m/lead.php', $lj, ['__json' => ['csrf' => $c4, 'email' => 'ft4-lead@example.test', 'marketing_consent' => true, 'source' => 'footer']], [], $ip)['body'], true);
    $cart = $ft4Cart('ft4-lead@example.test');
    $items = $cart ? (json_decode((string)$cart['items_json'], true) ?: []) : [];
    af_check('12.1 a sign-up after an add to the bag saves the bag for that address, priced as the bag priced it, in dollars',
        ($lr['ok'] ?? false) === true && $cart && $cart['status'] === 'active' && (int)$cart['reminded'] === 0 && $cart['currency'] === 'USD' && $cart['saved_at'] !== null
        && count($items) === 1 && (int)$items[0]['id'] === 900301 && (int)$items[0]['qty'] === 2 && abs((float)$items[0]['line'] - 60.0) < 0.005, json_encode([$lr, $cart]).' '.$serverErrors());
    $ft4Scan();
    af_check('12.1 nothing is sent before two hours', $ft4Mail('ft4-lead@example.test') === []);
    $ft4Age('ft4-lead@example.test', 3);
    $ft4Scan();
    $mail = $ft4Mail('ft4-lead@example.test'); $html = (string)($mail[0]['html'] ?? '');
    $after = $ft4Cart('ft4-lead@example.test');
    af_check('12.1 two hours after the bag was saved reminder 1 is queued: the bag with its prices and one button back to it',
        count($mail) === 1 && $mail[0]['flow'] === 'abandoned_cart' && $mail[0]['step_key'] === 'reminder_1' && $mail[0]['subject'] === 'You left something in your bag'
        && strpos($html, 'FUNNELTEST Bottle') !== false && strpos($html, '$60.00') !== false && substr_count($html, 'Back to my bag') === 1 && $ft4Href($html) !== '', substr(strip_tags($html), 0, 500));
    af_check('12.1 the bag records it: one reminder, when it went', $after && (int)$after['reminded'] === 1 && $after['status'] === 'emailed' && $after['last_reminded_at'] !== null);

    /* the button brings the bag back in another browser */
    $href = $ft4Href($html); $rpath = (string)parse_url($href, PHP_URL_PATH).'?'.(string)parse_url($href, PHP_URL_QUERY);
    $fresh = ['upw_consent' => 'accepted'];
    $rr = af_http($port, 'GET', $rpath, $fresh, null, [], '198.51.100.42');
    $rb = af_http($port, 'GET', '/m/cart.php', $fresh, null, [], '198.51.100.42');
    $rvc = $events($rb['body'], 'ViewCart');
    af_check('12.2 the email button brings the saved bag back in another browser, and sends no AddToCart', $rr['status'] === 302 && ($rvc[0]['content_ids'] ?? null) === ['FUNNELTEST-A'] && ($rvc[0]['num_items'] ?? 0) === 2
        && $events($rb['body'], 'AddToCart') === [], $rr['status'].' '.json_encode($rvc).' '.$serverErrors());
    $bad = ['upw_consent' => 'accepted'];
    af_http($port, 'GET', '/m/add.php?restore='.(int)$after['id'].'&t='.str_repeat('0', 32), $bad, null, [], '198.51.100.43');
    $bb = af_http($port, 'GET', '/m/cart.php', $bad, null, [], '198.51.100.43');
    $bvc = $events($bb['body'], 'ViewCart');
    $tok = preg_match('/[?&]t=([a-f0-9]{32})/', $href, $tm) ? $tm[1] : '';
    af_check('12.2 a changed link brings nothing back', !in_array('FUNNELTEST-A', (array)($bvc[0]['content_ids'] ?? []), true) && bag_restore_items((int)$after['id'], str_repeat('0', 32)) === []
        && bag_restore_items((int)$after['id'], $tok) === [900301 => 2]);

    /* checkout: the email field, with and without the box */
    $cj = ['upw_consent' => 'accepted']; $ip = '198.51.100.44';
    af_http($port, 'GET', '/m/add.php?id=900302', $cj, null, [], $ip);
    $cop = af_http($port, 'GET', '/m/checkout.php', $cj, null, [], $ip);
    $cc = preg_match('/name="csrf" value="([a-f0-9]+)"/', $cop['body'], $cm) ? $cm[1] : '';
    af_check('12.3 checkout posts the email when it is filled in and the box is ticked (leaving the field, or ticking), and takes it back when unticked',
        $cop['status'] === 200 && strpos($cop['body'], "fetch('/m/save-bag.php'") !== false && strpos($cop['body'], "em.addEventListener('blur',saveBag)") !== false
        && strpos($cop['body'], "mk.addEventListener('change',saveBag)") !== false && strpos($cop['body'], 'if(!mk.checked){if(last){post(last,false);') !== false, $cop['status'].' '.$serverErrors());
    $save = static function (string $email, string $consent, string $csrf) use ($port, &$cj, $ip): array {
        $res = af_http($port, 'POST', '/m/save-bag.php', $cj, ['csrf' => $csrf, 'email' => $email, 'marketing_consent' => $consent], [], $ip);
        return ['status' => $res['status'], 'json' => json_decode($res['body'], true)];
    };
    $no = $save('ft4-checkout@example.test', '0', $cc);
    af_check('12.3 without the box ticked nothing is saved: no bag, no lead, no consent', $no['status'] === 200 && ($no['json']['saved'] ?? null) === false && $ft4Cart('ft4-checkout@example.test') === null
        && $ft4Count("SELECT COUNT(*) FROM m_leads WHERE email='ft4-checkout@example.test'") === 0 && $ft4Count("SELECT COUNT(*) FROM m_marketing_consent_events WHERE email='ft4-checkout@example.test'") === 0, json_encode($no));
    $forged = $save('ft4-checkout@example.test', '1', 'not-the-token');
    af_check('12.3 without the session token it is refused and nothing is saved', $forged['status'] === 403 && $ft4Cart('ft4-checkout@example.test') === null);
    $yes = $save('ft4-checkout@example.test', '1', $cc);
    $cart = $ft4Cart('ft4-checkout@example.test');
    af_check('12.3 with the box ticked the bag is saved, the address is a lead and its consent is recorded',
        $yes['status'] === 200 && ($yes['json']['saved'] ?? null) === true && $cart && $cart['status'] === 'active' && strpos((string)$cart['items_json'], '900302') !== false
        && $ft4Count("SELECT COUNT(*) FROM m_leads WHERE email='ft4-checkout@example.test' AND source='checkout'") === 1 && $ft4Latest('ft4-checkout@example.test') === ['action' => 'granted', 'source' => 'checkout_email'], json_encode([$yes, $cart]).' '.$serverErrors());
    $off = $save('ft4-checkout@example.test', '0', $cc);
    af_check('12.3 unticking takes it back: that bag gets no reminders and the consent this page recorded is withdrawn',
        ($off['json']['saved'] ?? null) === false && ($ft4Cart('ft4-checkout@example.test')['status'] ?? '') === 'withdrawn' && ($ft4Latest('ft4-checkout@example.test')['action'] ?? '') === 'withdrawn' && !consent_ok('ft4-checkout@example.test'));
    $save('ft4-typo@example.test', '1', $cc); $save('ft4-fixed@example.test', '1', $cc);
    af_check('12.3 a corrected address: the mistyped one gets nothing, the corrected one is saved', ($ft4Cart('ft4-typo@example.test')['status'] ?? '') === 'withdrawn' && !consent_ok('ft4-typo@example.test')
        && ($ft4Cart('ft4-fixed@example.test')['status'] ?? '') === 'active' && consent_ok('ft4-fixed@example.test'));
    af_check('12.3 it is rate-limited and needs a POST', strpos($src('m/save-bag.php'), "rate_limit(rate_key('save_bag'), 30, 3600)") !== false && af_http($port, 'GET', '/m/save-bag.php', $cj, null, [], $ip)['status'] === 405);
    /* an untick is never refused: shoppers behind one network address can use up the saves, and an untick must still work */
    $rj = ['upw_consent' => 'accepted']; $rip = '198.51.100.47';
    af_http($port, 'GET', '/m/add.php?id=900302', $rj, null, [], $rip);
    $rcop = af_http($port, 'GET', '/m/checkout.php', $rj, null, [], $rip);
    $rc = preg_match('/name="csrf" value="([a-f0-9]+)"/', $rcop['body'], $rcm) ? $rcm[1] : '';
    $rsave = static function (string $consent) use ($port, &$rj, $rip, $rc): int {
        return af_http($port, 'POST', '/m/save-bag.php', $rj, ['csrf' => $rc, 'email' => 'ft4-ratecap@example.test', 'marketing_consent' => $consent], [], $rip)['status'];
    };
    $rcodes = []; for ($ri = 0; $ri < 31; $ri++) $rcodes[] = $rsave('1');
    $runtick = $rsave('0');
    af_check('12.3 once one network address has used up its saves, an untick still takes the bag and the consent back',
        $rcodes[0] === 200 && end($rcodes) === 429 && $runtick === 200 && ($ft4Cart('ft4-ratecap@example.test')['status'] ?? '') === 'withdrawn' && !consent_ok('ft4-ratecap@example.test'),
        json_encode([array_count_values($rcodes), $runtick]).' '.$serverErrors());

    /* the free guide, the quiz and sign-in save a bag already filled */
    $gj = ['upw_consent' => 'accepted']; $ip = '198.51.100.45';
    af_http($port, 'GET', '/m/add.php?id=900301', $gj, null, [], $ip);
    $gp = af_http($port, 'GET', '/m/free.php', $gj, null, [], $ip);
    $gc = preg_match('/name="csrf" value="([a-f0-9]+)"/', $gp['body'], $cm) ? $cm[1] : '';
    af_http($port, 'POST', '/m/free.php', $gj, ['csrf' => $gc, 'email' => 'ft4-guide@example.test', 'marketing_consent' => '1'], [], $ip);
    af_check('12.4 the free guide saves a bag already filled for the address it was given', ($ft4Cart('ft4-guide@example.test')['status'] ?? '') === 'active', $serverErrors());
    $qj = ['upw_consent' => 'accepted']; $ip = '198.51.100.46';
    af_http($port, 'GET', '/m/add.php?id=900302', $qj, null, [], $ip);
    $qp = af_http($port, 'GET', '/m/quiz.php', $qj, null, [], $ip);
    $qc = preg_match('/name="csrf" value="([a-f0-9]+)"/', $qp['body'], $cm) ? $cm[1] : '';
    af_http($port, 'POST', '/m/quiz.php', $qj, ['csrf' => $qc, 'goal' => 'sugar', 'email' => 'ft4-quiz@example.test'], [], $ip);
    af_check('12.4 so does the quiz', strpos((string)($ft4Cart('ft4-quiz@example.test')['items_json'] ?? ''), '900302') !== false, $serverErrors());
    $madeUsers = false;
    if ($db->query("SHOW TABLES LIKE 'guest_registration'")->num_rows === 0) {
        $madeUsers = true;
        af_sql($db, "CREATE TABLE guest_registration (id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, user_id VARCHAR(110) NOT NULL, ref_id VARCHAR(110) NOT NULL DEFAULT '', nom_id VARCHAR(110) NOT NULL DEFAULT '', username VARCHAR(190) NOT NULL DEFAULT '', password VARCHAR(255) NOT NULL, first_name VARCHAR(80) NOT NULL DEFAULT '', last_name VARCHAR(80) NOT NULL DEFAULT '', email VARCHAR(190) NOT NULL, telephone VARCHAR(60) NOT NULL DEFAULT '', admin_status VARCHAR(8) NOT NULL DEFAULT '0', user_status VARCHAR(8) NOT NULL DEFAULT '0', registration_date DATETIME NULL, reg_from VARCHAR(40) NOT NULL DEFAULT 'storefront', UNIQUE KEY uq_guest_user (user_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    }
    $pw = 'Ft4-'.bin2hex(random_bytes(6)); $hash = password_hash($pw, PASSWORD_DEFAULT); $mem = 'ft4-member@example.test';
    $iu = $db->prepare("INSERT INTO guest_registration (user_id,username,password,first_name,last_name,email,telephone,registration_date) VALUES ('FT4MEMBER',?,?,'Ada','Member',?,'',NOW())");
    $iu->bind_param('sss', $mem, $hash, $mem);
    if ($iu->execute()) {
        consent_record($mem, true, 'funnel-test');
        $mj = ['upw_consent' => 'accepted']; $ip = '198.51.100.47';
        af_http($port, 'GET', '/m/add.php?id=900301', $mj, null, [], $ip);
        $lp = af_http($port, 'GET', '/m/login.php', $mj, null, [], $ip);
        $lc = preg_match('/name="csrf" value="([a-f0-9]+)"/', $lp['body'], $cm) ? $cm[1] : '';
        $in = af_http($port, 'POST', '/m/login.php', $mj, ['csrf' => $lc, 'login' => $mem, 'password' => $pw], [], $ip);
        $mc4 = $ft4Cart($mem);
        af_check('12.4 signing in saves the bag filled before it for the account (with its first name)', $in['status'] === 302 && $mc4 && $mc4['status'] === 'active' && $mc4['name'] === 'Ada', $in['status'].' '.json_encode($mc4).' '.$serverErrors());
    } else {
        echo "SKIP - 12.4 sign-in: this database's guest_registration takes no test account\n";
    }
    if ($madeUsers) $db->query('DROP TABLE guest_registration');
    af_check('12.4 a new account with the email box ticked saves the bag too', strpos($src('m/register.php'), "if (\$marketing && function_exists('snapshot_cart_if_known')) @snapshot_cart_if_known(\$d['email']") !== false);
}

/* 12.5 the three reminders: timing, once a day at most, the same bag saved again */
$GLOBALS['upward_bundle_now'] = new DateTimeImmutable('2026-12-10 12:00:00', $chicago4);
$ft4Bag([900301 => 1]);
af_check('12.5 no marketing consent: no bag is saved at all', snapshot_cart_if_known('ft4-noconsent@example.test') === false && $ft4Cart('ft4-noconsent@example.test') === null);
consent_record('ft4-steps@example.test', true, 'funnel-test');
af_check('12.5 with consent the bag is saved', snapshot_cart_if_known('ft4-steps@example.test', 'Ada') === true && $ft4Cart('ft4-steps@example.test') !== null);
$e = 'ft4-steps@example.test';
$ft4Age($e, 1); $ft4Scan();
af_check('12.5 at one hour nothing is sent', $ft4Mail($e) === []);
$ft4Age($e, 3); $ft4Scan();
af_check('12.5 at two hours reminder 1', count($ft4Mail($e)) === 1 && (int)$ft4Cart($e)['reminded'] === 1);
$savedBefore = (string)$ft4Cart($e)['saved_at'];
snapshot_cart_if_known($e, 'Ada');
$again = $ft4Cart($e);
af_check('12.5 saving the same bag again leaves its reminders where they are', (int)$again['reminded'] === 1 && (string)$again['saved_at'] === $savedBefore && $again['status'] === 'emailed');
$ft4Scan();
af_check('12.5 a second run sends nothing more', count($ft4Mail($e)) === 1);
$ft4Age($e, 25, 23); $ft4Scan();
af_check('12.5 at 24 hours reminder 2 waits while the last abandoned-bag email is under a day old', count($ft4Mail($e)) === 1);
$ft4Age($e, 25, 25); $ft4Scan(); $m = $ft4Mail($e);
af_check('12.5 then reminder 2 goes, with its own step and words (docs/email-after-merge.md, AB2)', count($m) === 2 && $m[1]['flow'] === 'abandoned_cart2' && $m[1]['step_key'] === 'reminder_2' && $m[1]['subject'] === 'Still thinking it over?'
    && strpos($m[1]['html'], 'Questions before you order?') !== false && strpos($m[1]['html'], 'Hi Ada,') !== false && strpos($m[1]['html'], '$30.00') !== false);
$ft4Age($e, 50, 25); $ft4Scan();
af_check('12.5 reminder 3 is not due before 72 hours', count($ft4Mail($e)) === 2);
$ft4Age($e, 73, 25); $ft4Scan(); $m = $ft4Mail($e);
af_check('12.5 at 72 hours reminder 3, the last one, offers the welcome code to someone who has not ordered', count($m) === 3 && $m[2]['flow'] === 'abandoned_cart3' && $m[2]['step_key'] === 'reminder_3'
    && $m[2]['subject'] === 'Last reminder about your bag' && strpos($m[2]['html'], 'FT4WELCOME') !== false && strpos($m[2]['html'], '15% off your first order') !== false
    && strpos($m[2]['html'], 'This is the last email we will send about it.') !== false, substr(strip_tags((string)($m[2]['html'] ?? '')), 0, 600));
af_check('12.5 reminders 1 and 2 never mention a code', strpos($m[0]['html'], 'FT4WELCOME') === false && strpos($m[1]['html'], 'FT4WELCOME') === false);
$ft4Age($e, 100, 30); $ft4Scan();
af_check('12.5 after reminder 3 nothing more is sent', count($ft4Mail($e)) === 3);
$ft4Bag([900301 => 2]); snapshot_cart_if_known($e, 'Ada');
af_check('12.5 a changed bag starts the reminders again', (int)$ft4Cart($e)['reminded'] === 0 && $ft4Cart($e)['status'] === 'active');
$ft4Age($e, 3, 5); $ft4Scan();
af_check('12.5 and still at most one abandoned-bag email a day', count($ft4Mail($e)) === 3);

/* 12.6 what stops them */
$ft4Bag([900301 => 1]);
consent_record('ft4-unsub@example.test', true, 'funnel-test'); snapshot_cart_if_known('ft4-unsub@example.test');
suppress_email('ft4-unsub@example.test', 'recipient_request', 'funnel-test');
$ft4Age('ft4-unsub@example.test', 3); $ft4Scan();
af_check('12.6 unsubscribed: no reminder, and the bag is not looked at again', $ft4Mail('ft4-unsub@example.test') === [] && ($ft4Cart('ft4-unsub@example.test')['status'] ?? '') === 'no_consent');
consent_record('ft4-bought@example.test', true, 'funnel-test'); snapshot_cart_if_known('ft4-bought@example.test');
$ft4Age('ft4-bought@example.test', 3);
af_sql($db, "INSERT INTO m_orders (ref,email,name,status,payment_status,subtotal,total,currency,amount_expected,amount_captured) VALUES ('UP-FA0000C1','FT4-Bought@example.test','Ft Four','paid','captured',30,30,'USD',30,30)");
$ft4Scan();
af_check('12.6 bought since the bag was saved (any letter case): no reminder, and the bag counts as recovered', $ft4Mail('ft4-bought@example.test') === [] && ($ft4Cart('ft4-bought@example.test')['status'] ?? '') === 'recovered');
consent_record('ft4-repeat@example.test', true, 'funnel-test'); snapshot_cart_if_known('ft4-repeat@example.test');
af_sql($db, "INSERT INTO m_orders (ref,email,name,status,payment_status,subtotal,total,currency,amount_expected,amount_captured,created_at,paid_at) VALUES ('UP-FA0000C2','ft4-repeat@example.test','Ft Four','delivered','captured',30,30,'USD',30,30,NOW()-INTERVAL 30 DAY,NOW()-INTERVAL 30 DAY)");
$ft4Age('ft4-repeat@example.test', 3); $ft4Scan();
af_check('12.6 an order from before the bag was saved does not stop the reminders', count($ft4Mail('ft4-repeat@example.test')) === 1);
af_sql($db, "UPDATE m_carts SET reminded=2 WHERE email='ft4-repeat@example.test'");
$ft4Age('ft4-repeat@example.test', 73, 25); $ft4Scan(); $m = $ft4Mail('ft4-repeat@example.test');
af_check('12.6 reminder 3 offers no welcome code to someone who has ordered before', count($m) === 2 && $m[1]['step_key'] === 'reminder_3' && strpos($m[1]['html'], 'FT4WELCOME') === false);
consent_record('ft4-old@example.test', true, 'funnel-test'); snapshot_cart_if_known('ft4-old@example.test');
$ft4Age('ft4-old@example.test', 8 * 24); $ft4Scan();
af_check('12.6 a bag saved more than seven days ago gets none', $ft4Mail('ft4-old@example.test') === []);
putenv('APPROVED_MARKETING_PROGRAMS=brand_welcome_v1');
consent_record('ft4-unapproved@example.test', true, 'funnel-test'); snapshot_cart_if_known('ft4-unapproved@example.test');
$ft4Age('ft4-unapproved@example.test', 3);
af_check('12.6 with the program not approved in Admin nothing is sent', $ft4Scan() === 0 && $ft4Mail('ft4-unapproved@example.test') === []);
putenv('APPROVED_MARKETING_PROGRAMS=abandoned_cart_v1,brand_welcome_v1');
$log4 = []; lifecycle_generate($log4);
af_check('12.6 the scheduler runs it (lifecycle_generate)', preg_grep('/^abandoned-cart queued: [1-9]/', $log4) !== [] && count($ft4Mail('ft4-unapproved@example.test')) === 1, json_encode($log4));

/* 12.7 the shopper's own currency */
consent_record('ft4-naira@example.test', true, 'funnel-test');
$ft4Bag([900301 => 2], 'NG'); $t4 = cart_compute();
$want = round((float)$t4['subtotal'] - (float)$t4['qty_savings'], 0); $lineNg = (float)($t4['items'][0]['line'] ?? 0);
snapshot_cart_if_known('ft4-naira@example.test', 'Ngozi');
$c = $ft4Cart('ft4-naira@example.test');
af_check('12.7 a Nigerian bag is saved in naira, at the bag page\'s own subtotal, not the dollar price', $c && $c['currency'] === 'NGN' && $c['country_code'] === 'NG' && $want > 1000 && abs((float)$c['subtotal'] - $want) < 0.5, json_encode([$c, $want]));
$ft4Age('ft4-naira@example.test', 3); $ft4Scan(); $m = $ft4Mail('ft4-naira@example.test');
af_check('12.7 and its email shows naira', count($m) === 1 && strpos($m[0]['html'], esc(money_in($lineNg, 'NGN'))) !== false && strpos($m[0]['html'], esc(money_in($want, 'NGN'))) !== false
    && strpos($m[0]['html'], '$60.00') === false && strpos($m[0]['html'], '$30.00') === false, substr(strip_tags((string)($m[0]['html'] ?? '')), 0, 400));

/* 12.8 the Christmas bundle */
consent_record('ft4-bundle@example.test', true, 'funnel-test');
$ft4Bag([900303 => 1, 900302 => 1]); $t4 = cart_compute();
$bl = 0.0; foreach ($t4['items'] as $it) if ((int)$it['product_id'] === 900303) $bl = (float)$it['line'];
snapshot_cart_if_known('ft4-bundle@example.test');
$saved = []; foreach (json_decode((string)($ft4Cart('ft4-bundle@example.test')['items_json'] ?? '[]'), true) ?: [] as $it) $saved[(int)$it['id']] = $it;
af_check('12.8 a bundle line is saved at its bundle price (25% off each bottle: 45.00, not 60.00)', abs($bl - 45.0) < 0.005 && (int)($saved[900303]['bundle'] ?? 0) === 1 && abs((float)($saved[900303]['line'] ?? 0) - 45.0) < 0.005, json_encode($saved));
$ft4Age('ft4-bundle@example.test', 3); $ft4Scan(); $m = $ft4Mail('ft4-bundle@example.test');
af_check('12.8 its email shows the bundle price and when it ends', count($m) === 1 && strpos($m[0]['html'], 'FUNNELTEST Duo') !== false && strpos($m[0]['html'], '$45.00') !== false
    && strpos($m[0]['html'], 'Bundle price until December 25 at 11:59 PM CST') !== false, substr(strip_tags((string)($m[0]['html'] ?? '')), 0, 500));
$GLOBALS['upward_bundle_now'] = new DateTimeImmutable('2026-12-26 09:00:00', $chicago4);
$ft4Age('ft4-bundle@example.test', 25, 25); $ft4Scan(); $m = $ft4Mail('ft4-bundle@example.test');
$h2 = (string)($m[1]['html'] ?? '');
af_check('12.8 after the bundle ends the email offers no old price: the bundle is left out and said to have ended, the rest keeps its price',
    count($m) === 2 && strpos($h2, '$45.00') === false && strpos($h2, 'Bundle price until') === false && strpos($h2, 'The FUNNELTEST Duo offer has ended, so it is no longer in your bag.') !== false
    && strpos($h2, 'FUNNELTEST Second') !== false && strpos($h2, '<b>$30.00</b>') !== false, substr(strip_tags($h2), 0, 500));
af_check('12.8 the restore link leaves the ended bundle out (the bag adds only what is on sale)', product(900303) === null);
$GLOBALS['upward_bundle_now'] = new DateTimeImmutable('2026-12-10 12:00:00', $chicago4);
consent_record('ft4-bundleonly@example.test', true, 'funnel-test');
$ft4Bag([900303 => 1]); snapshot_cart_if_known('ft4-bundleonly@example.test');
af_sql($db, "UPDATE m_carts SET reminded=2 WHERE email='ft4-bundleonly@example.test'");
$ft4Age('ft4-bundleonly@example.test', 73, 25); $ft4Scan(); $m = $ft4Mail('ft4-bundleonly@example.test');
af_check('12.8 reminder 3 for a bag holding only a bundle names no code (a code never comes off a bundle)', count($m) === 1 && $m[0]['step_key'] === 'reminder_3' && strpos($m[0]['html'], 'FT4WELCOME') === false);

/* 12.9 the words */
$copy = '';
foreach ([1, 2, 3] as $s) { [$subj, $body] = tpl_abandoned('Ada', [['name' => 'FUNNELTEST Bottle', 'qty' => 1, 'line' => 30.0]], 30.0, 'USD', $s, ['url' => 'http://upward.test/m/cart.php', 'offer' => '']); $copy .= $subj."\n".$body; }
af_check('12.9 the three emails: no em dash, one button each (reminder 3: "Finish my order", docs/email-after-merge.md), no disease words', strpos($copy, "\u{2014}") === false && stripos($copy, '&mdash;') === false && substr_count($copy, 'Back to my bag') === 2 && substr_count($copy, 'Finish my order') === 1
    && preg_match('/\b(cure|treat|prevent|disease|diagnos)/i', strip_tags($copy)) === 0);
af_check('12.9 sign-in and the sign-up pages call the bag save', strpos($src('m/login.php'), 'snapshot_cart_for_user((string)$msg)') !== false && strpos($src('m/lead.php'), 'snapshot_cart_if_known($email)') !== false
    && strpos($src('m/free.php'), 'snapshot_cart_if_known($email)') !== false && strpos($src('m/quiz.php'), 'snapshot_cart_if_known($email)') !== false);

foreach ($keepCountries4 as $code => $row) {
    $st = $db->prepare('UPDATE m_countries SET sales_rate=?,commission_rate=?,enabled=? WHERE country_code=?');
    $sr = (float)$row['sales_rate']; $cr = (float)$row['commission_rate']; $en = (int)$row['enabled']; $st->bind_param('ddis', $sr, $cr, $en, $code); $st->execute();
}
countries_all(false, true);
unset($GLOBALS['upward_bundle_now']);
$_SESSION = [];
putenv('APPROVED_MARKETING_PROGRAMS'); putenv('LIFECYCLE_SCANS'); putenv('PROMOTIONS_ENABLED'); putenv('WELCOME_OFFER_CODE');

/* ---------- 13. the product feed, product share tags and the funnel by ad source (group 5) ----------
   m/catalog.php lists what the shop sells, priced as the bag prices it, under the id the pixel sends; a bundle only
   inside its dates, at its bundle price as the sale price with its window; the approved copy as plain text with no
   disease sentence. The product page is og:type product with its price and SKU. Admin > Growth numbers groups visits,
   steps, orders and leads by first-touch source, campaign and ad. */
require_once __DIR__.'/../m/inc/catalog_feed.php';
require_once __DIR__.'/../m/inc/growth.php';
$chicago5 = new DateTimeZone('America/Chicago');
$keepCountries5 = []; $r = $db->query("SELECT country_code,sales_rate,commission_rate,enabled FROM m_countries WHERE country_code IN ('US','NG')");
while ($r && ($row = $r->fetch_assoc())) $keepCountries5[$row['country_code']] = $row;
af_sql($db, "UPDATE m_countries SET sales_rate=1,commission_rate=1,enabled=1 WHERE country_code='US'");
af_sql($db, "UPDATE m_countries SET sales_rate=1500,commission_rate=1000,enabled=1 WHERE country_code='NG'");
countries_all(false, true);
$ft5Desc = "Steady daily energy from B vitamins and green tea.*\n\nThis formula cures the common cold.\n\nTwo capsules with breakfast.*\n\n## What it supports\n- Supports healthy energy*\n- **Supports focus**, with green tea*\n\n"
    ."## Core ingredients\n- **Vitamin B12**, 500 mcg: supports energy.*\n\n## Warnings\nDo not exceed the recommended dose.\n\n*These statements have not been evaluated by the Food and Drug Administration. This product is not intended to diagnose, treat, cure, or prevent any disease.";
$ins5 = $db->prepare("INSERT INTO eshop_products (product_id,product_name,price,dp,points,bv,qty,image,description,category,status,sku,is_pack,pack_pv,product_type) VALUES (?,?,?,?,?,?,?,'',?,?,?,?,?,0,?)");
foreach ([
    [900501, 'FT5 Energy', 30.00, 25.00, 12, $ft5Desc, 'Daily Nutrition', '1', 'FT5-ENERGY', 0, 0],
    [900502, 'FT5 Empty', 40.00, 30.00, 0, 'An empty shelf.', 'Daily Nutrition', '1', 'FT5-EMPTY', 0, 0],
    [900503, 'FT5 Hidden', 30.00, 25.00, 10, 'Taken off sale.', 'Daily Nutrition', '0', 'FT5-HIDDEN', 0, 0],
    [900504, 'FT5 Draft', 30.00, 25.00, 10, 'Not published.', 'Daily Nutrition', '1', 'FT5-DRAFT', 0, 0],
    [900505, 'FT5 Gift Set', 70.00, 55.00, 0, 'Two bottles for the season.', 'Packs', '1', 'FT5-GIFT', 1, 3],
    [900506, 'FT5 Second', 40.00, 30.00, 9, 'A second bottle.', 'Daily Nutrition', '1', 'FT5-SECOND', 0, 0],
] as [$pid, $name, $price, $dp, $qty, $desc, $cat, $status, $sku, $isPack, $type]) {
    $ins5->bind_param('isddddissssii', $pid, $name, $price, $dp, $dp, $dp, $qty, $desc, $cat, $status, $sku, $isPack, $type);
    $ins5->execute();
}
$hasPublications5 = $db->query("SHOW TABLES LIKE 'm_catalog_publications'")->num_rows > 0;
if ($hasPublications5) {
    foreach ([900501 => 'published', 900502 => 'published', 900503 => 'published', 900504 => 'draft', 900505 => 'published', 900506 => 'published'] as $pid => $state) {
        $row = $db->query("SELECT * FROM eshop_products WHERE product_id={$pid}")->fetch_assoc();
        $digest = catalog_product_digest($row); $price = (float)$row['price']; $points = (float)$row['points']; $bv = (float)$row['bv']; $qty = (int)$row['qty'];
        $st = $db->prepare("INSERT INTO m_catalog_publications (product_id,publication_status,approved_price,approved_points,approved_bv,approved_stock,product_sha256,published_by,published_at) VALUES (?,?,?,?,?,?,?,'funnel:test',NOW())");
        $st->bind_param('isdddis', $pid, $state, $price, $points, $bv, $qty, $digest); $st->execute();
    }
    catalog_publications(true);
}
af_sql($db, 'INSERT INTO m_pack_items (pack_product_id,product_id,qty) VALUES (900505,900501,1),(900505,900506,1)');
setting_save($db, 'bundle.900505', ['percent' => 25, 'starts_at' => '2026-12-04 00:00:00', 'ends_at' => '2026-12-25 23:59:59', 'zone' => 'America/Chicago'], 'funnel-test', 'group 5 fixture');
settings_all(true); pack_items(900505, true);

/* 13.1 the feed: well-formed, only what is on sale, the right prices, stock and copy */
$us5 = catalog_feed_country(''); $ng5 = catalog_feed_country('ng');
af_check('13.1 the feed is the US in dollars by default and Nigeria in naira on ?country=NG; a country not open for selling has none',
    ($us5['country_code'] ?? '') === 'US' && ($us5['currency'] ?? '') === 'USD' && ($ng5['currency'] ?? '') === 'NGN' && catalog_feed_country('ZZ') === null && catalog_feed_country('FR') === null && catalog_feed_country('U$') === null);
$ft5Feed = static function (array $country, string $when) use ($chicago5): array {
    $GLOBALS['upward_bundle_now'] = new DateTimeImmutable($when, $chicago5);
    $xml = catalog_feed_xml(catalog_feed_items($country, 'http://upward.test'), $country, 'http://upward.test');
    libxml_use_internal_errors(true); $doc = new DOMDocument(); $ok = $doc->loadXML($xml); $errors = libxml_get_errors(); libxml_clear_errors();
    $items = [];
    if ($ok) {
        $xp = new DOMXPath($doc);
        foreach ($xp->query('/rss/channel/item') as $node) {
            $f = [];
            foreach ($node->childNodes as $c) if ($c instanceof DOMElement) { $k = ((string)$c->prefix !== '' ? $c->prefix.':' : '').$c->localName; if ($k === 'g:additional_image_link') $f[$k][] = $c->textContent; else $f[$k] = $c->textContent; }
            $items[(string)($f['g:id'] ?? '')] = $f;
        }
    }
    return ['xml' => $xml, 'valid' => $ok && !$errors, 'items' => $items, 'doc' => $doc];
};
$f5 = $ft5Feed($us5, '2026-12-10 12:00:00');
af_check('13.1 the feed is well-formed XML: RSS 2.0 with the Google namespace', $f5['valid'] && $f5['doc']->documentElement->nodeName === 'rss' && $f5['doc']->documentElement->getAttribute('version') === '2.0'
    && $f5['doc']->documentElement->lookupNamespaceURI('g') === 'http://base.google.com/ns/1.0', substr($f5['xml'], 0, 300));
$e5 = $f5['items']['FT5-ENERGY'] ?? [];
af_check('13.1 a bottle on sale: its SKU as the id (what the pixel sends), the canonical page, 30.00 USD, in stock, Upward, new, the supplements category, no GTIN',
    ($e5['link'] ?? '') === 'http://upward.test/m/product.php?id=900501' && ($e5['g:price'] ?? '') === '30.00 USD' && ($e5['g:availability'] ?? '') === 'in stock'
    && ($e5['g:brand'] ?? '') === 'Upward' && ($e5['g:condition'] ?? '') === 'new' && ($e5['g:google_product_category'] ?? '') === 'Health & Beauty > Health Care > Fitness & Nutrition > Vitamins & Supplements'
    && ($e5['g:identifier_exists'] ?? '') === 'no' && !isset($e5['g:sale_price']) && ($e5['title'] ?? '') === 'FT5 Energy' && catalog_feed_id(product_row(900501)) === track_content_id(product_row(900501)), json_encode($e5));
$d5 = (string)($e5['description'] ?? '');
af_check('13.1 the description is the approved copy as plain text: the opening and what it supports, then the FDA statement once',
    strpos($d5, 'Steady daily energy from B vitamins and green tea.*') === 0 && strpos($d5, 'Supports healthy energy.*') !== false && strpos($d5, 'Supports focus, with green tea.*') !== false
    && substr($d5, -strlen('*These statements have not been evaluated by the Food and Drug Administration. This product is not intended to diagnose, treat, cure, or prevent any disease.')) === '*These statements have not been evaluated by the Food and Drug Administration. This product is not intended to diagnose, treat, cure, or prevent any disease.'
    && substr_count($d5, 'These statements have not been evaluated') === 1, $d5);
af_check('13.1 no disease sentence, no warnings or ingredient list, no markdown', strpos($d5, 'cures') === false && strpos($d5, 'common cold') === false && strpos($d5, 'Do not exceed') === false
    && strpos($d5, 'Vitamin B12') === false && strpos($d5, '**') === false && strpos($d5, '##') === false && catalog_feed_disease_sentence('This formula cures the common cold.') && !catalog_feed_disease_sentence('Supports healthy energy.*'), $d5);
af_check('13.1 a bottle with no stock is listed as out of stock; one taken off sale, and one not published, are not listed',
    ($f5['items']['FT5-EMPTY']['g:availability'] ?? '') === 'out of stock' && !isset($f5['items']['FT5-HIDDEN']) && (!$hasPublications5 || !isset($f5['items']['FT5-DRAFT'])));
$offSale5 = []; $relative5 = [];
foreach ($f5['items'] as $id => $it) {
    $st = $db->prepare('SELECT * FROM eshop_products WHERE sku=? OR product_id=? ORDER BY product_id LIMIT 1'); $pidGuess = ctype_digit((string)$id) ? (int)$id : 0; $sid = (string)$id;
    $st->bind_param('si', $sid, $pidGuess); $st->execute(); $row = $st->get_result()->fetch_assoc();
    if (!$row || !catalog_product_row_available($row)) $offSale5[] = $id;
    foreach (array_merge([(string)($it['g:image_link'] ?? 'http://')], $it['g:additional_image_link'] ?? []) as $u) if (strncmp($u, 'http://', 7) !== 0 && strncmp($u, 'https://', 8) !== 0) $relative5[] = $id;
}
af_check('13.1 every item in the feed is a product on sale, and every picture address is absolute (a drawn placeholder is never sent)', $offSale5 === [] && $relative5 === [] && count($f5['items']) >= 4, json_encode([$offSale5, $relative5]));

/* 13.2 the Christmas-style bundle: only inside its dates, at its bundle price, with its window */
$b5 = $f5['items']['FT5-GIFT'] ?? [];
$bRow5 = product_row(900505); $GLOBALS['upward_bundle_now'] = new DateTimeImmutable('2026-12-10 12:00:00', $chicago5);
$loose5 = pack_loose_price($bRow5, $us5); $deal5 = (float)price_unit($bRow5, 'retail', $us5)['local'];
af_check('13.2 inside its dates the bundle is listed at its bundle price as the sale price (25% off each bottle: 52.50), against the same bottles loose, with its window in US Central time',
    ($b5['g:sale_price'] ?? '') === '52.50 USD' && abs($deal5 - 52.50) < 0.001 && ($b5['g:price'] ?? '') === catalog_feed_price($loose5, 'USD') && $loose5 > 52.50
    && ($b5['g:sale_price_effective_date'] ?? '') === '2026-12-04T00:00-0600/2026-12-25T23:59-0600' && ($b5['g:availability'] ?? '') === 'in stock'
    && ($b5['title'] ?? '') === 'FT5 Gift Set: FT5 Energy, FT5 Second' && ($b5['g:product_type'] ?? '') === 'Supplements > Packs', json_encode($b5));
$last5 = $ft5Feed($us5, '2026-12-25 23:58:00'); $after5 = $ft5Feed($us5, '2026-12-26 00:00:01'); $before5 = $ft5Feed($us5, '2026-12-03 23:59:00');
af_check('13.2 the bundle is listed up to its last minute and not after its end or before its start; its bottles stay',
    isset($last5['items']['FT5-GIFT']) && !isset($after5['items']['FT5-GIFT']) && !isset($before5['items']['FT5-GIFT']) && isset($after5['items']['FT5-ENERGY']) && isset($before5['items']['FT5-SECOND']) && $after5['valid'] && $before5['valid']);

/* 13.3 the Nigerian feed */
$n5 = $ft5Feed($ng5, '2026-12-10 12:00:00');
af_check('13.3 ?country=NG: the bundle is a retail offer, so it is not listed while the offers are off there (Reward Plan, m/inc/plan_shop.php)', !isset($n5['items']['FT5-GIFT']) && $n5['valid']);
af_sql($db, "REPLACE INTO m_settings (setting_key,value_json,updated_by) VALUES ('plan.retail_offers','true','ft5')"); settings_all(true);
$n5 = $ft5Feed($ng5, '2026-12-10 12:00:00');
$giftNg5 = catalog_feed_price((float)price_unit($bRow5, 'retail', $ng5)['local'], 'NGN');
af_sql($db, "DELETE FROM m_settings WHERE setting_key='plan.retail_offers'"); settings_all(true);
af_check('13.3 ?country=NG: naira prices (30 dollars at 1,500 is 45000.00 NGN), with the offers on the bundle in naira and never under 45,000 a bottle, links that open the page in Nigeria',
    ($n5['items']['FT5-ENERGY']['g:price'] ?? '') === '45000.00 NGN' && ($n5['items']['FT5-ENERGY']['link'] ?? '') === 'http://upward.test/m/product.php?id=900501&shop_country=NG'
    && (($n5['items']['FT5-GIFT']['g:sale_price'] ?? '') ?: ($n5['items']['FT5-GIFT']['g:price'] ?? '')) === $giftNg5 && (float)$giftNg5 >= 90000.0 && $n5['valid'],
    json_encode($n5['items']['FT5-GIFT'] ?? []));
unset($GLOBALS['upward_bundle_now']);

/* 13.4 through the web server: the feed's headers, the product page's share tags, the Launch checklist row */
if ($up) {
    $ft5Get = static function (string $path, array $headers = []) use ($port): array {
        $ctx = stream_context_create(['http' => ['method' => 'GET', 'ignore_errors' => true, 'timeout' => 60, 'follow_location' => 0,
            'header' => implode("\r\n", array_merge(['X-Forwarded-For: 198.51.100.51'], $headers))."\r\n"]]);
        $body = @file_get_contents('http://127.0.0.1:'.$port.$path, false, $ctx);
        $lines = function_exists('http_get_last_response_headers') ? (http_get_last_response_headers() ?? []) : ($http_response_header ?? []);
        $status = 0; $h = [];
        foreach ($lines as $line) { if (preg_match('#^HTTP/\S+\s+(\d{3})#', $line, $m)) { $status = (int)$m[1]; $h = []; } elseif (strpos($line, ':') !== false) { [$k, $v] = explode(':', $line, 2); $h[strtolower(trim($k))][] = trim($v); } }
        return ['status' => $status, 'h' => $h, 'body' => (string)$body];
    };
    $feed5 = $ft5Get('/m/catalog.php');
    $etag5 = (string)($feed5['h']['etag'][0] ?? '');
    af_check('13.4 /m/catalog.php answers XML that lists the bottle and leaves out what is off sale, cacheable for an hour, with an ETag and no cookie',
        $feed5['status'] === 200 && strpos((string)($feed5['h']['content-type'][0] ?? ''), 'application/xml') === 0 && ($feed5['h']['cache-control'][0] ?? '') === 'public, max-age=3600'
        && preg_match('/^"[a-f0-9]{32}"$/', $etag5) === 1 && !isset($feed5['h']['set-cookie']) && !isset($feed5['h']['pragma']) && strpos($feed5['body'], '<g:id>FT5-ENERGY</g:id>') !== false
        && strpos($feed5['body'], '<g:price>30.00 USD</g:price>') !== false && strpos($feed5['body'], 'FT5-HIDDEN') === false && @simplexml_load_string($feed5['body']) !== false,
        $feed5['status'].' '.json_encode($feed5['h']).' '.$serverErrors());
    $again5 = $ft5Get('/m/catalog.php', ['If-None-Match: '.$etag5]);
    af_check('13.4 a fetch with the same ETag gets 304 and no body', $again5['status'] === 304 && $again5['body'] === '');
    $ngFeed5 = $ft5Get('/m/catalog.php?country=NG'); $zz5 = $ft5Get('/m/catalog.php?country=ZZ');
    af_check('13.4 ?country=NG gives naira; a country not open for selling is a 404', $ngFeed5['status'] === 200 && strpos($ngFeed5['body'], '<g:price>45000.00 NGN</g:price>') !== false && $zz5['status'] === 404);

    $j5 = [];
    $pp5 = af_http($port, 'GET', '/m/product.php?id=900501', $j5, null, [], '198.51.100.51');
    $meta5 = static function (string $html, string $prop): ?string { return preg_match('~<meta property="'.preg_quote($prop, '~').'" content="([^"]*)">~', $html, $m) ? html_entity_decode($m[1], ENT_QUOTES) : null; };
    $ld5 = null; preg_match_all('~<script type="application/ld\+json">(.*?)</script>~s', $pp5['body'], $lm);
    foreach ($lm[1] as $j) { $d = json_decode($j, true); if (($d['@type'] ?? '') === 'Product') $ld5 = $d; }
    af_check('13.4 the product page is og:type product with its price, currency, item id, stock, brand and condition',
        $pp5['status'] === 200 && $meta5($pp5['body'], 'og:type') === 'product' && $meta5($pp5['body'], 'product:price:amount') === '30.00' && $meta5($pp5['body'], 'product:price:currency') === 'USD'
        && $meta5($pp5['body'], 'product:retailer_item_id') === 'FT5-ENERGY' && $meta5($pp5['body'], 'product:availability') === 'in stock' && $meta5($pp5['body'], 'product:brand') === 'Upward'
        && $meta5($pp5['body'], 'product:condition') === 'new' && substr_count($pp5['body'], 'property="og:type"') === 1, $pp5['status'].' '.$serverErrors());
    af_check('13.4 the Product structured data carries the SKU and the brand', is_array($ld5) && ($ld5['sku'] ?? '') === 'FT5-ENERGY' && ($ld5['brand']['name'] ?? '') === 'Upward' && ($ld5['offers']['price'] ?? '') === '30.00', json_encode($ld5));
    $pe5 = af_http($port, 'GET', '/m/product.php?id=900502', $j5, null, [], '198.51.100.51');
    $home5 = af_http($port, 'GET', '/m/index.php', $j5, null, [], '198.51.100.51');
    af_check('13.4 a bottle with no stock says out of stock; other pages stay og:type website with no product tags',
        $meta5($pe5['body'], 'product:availability') === 'out of stock' && $meta5($home5['body'], 'og:type') === 'website' && $meta5($home5['body'], 'product:price:amount') === null);
}
$lr5 = launch_row_catalog_feed();
af_check('13.4 the Launch checklist row: the feed address as information, where to paste it, and the naira feed',
    $lr5[0] === 'Product feed: http://upward.test/m/catalog.php' && $lr5[1] === 'info' && strpos($lr5[2], 'Meta Commerce Manager') !== false && strpos($lr5[2], 'Google Merchant Center') !== false
    && strpos($lr5[2], 'http://upward.test/m/catalog.php?country=NG') !== false, json_encode($lr5));
$launch5 = $adminPage('m/admin/launch.php');
af_check('13.4 Admin > Launch checklist shows the row with an info pill, with no PHP error', strpos($launch5, 'Product feed: http://upward.test/m/catalog.php') !== false && strpos($launch5, '<span class="apill neu">info</span>') !== false
    && preg_match('/(Fatal error|Warning:|Notice:|Deprecated:|Uncaught)/', $launch5) === 0, substr((string)preg_replace('/\s+/', ' ', strip_tags($launch5)), 0, 400));

/* 13.5 the funnel by ad source, from seeded events, orders and leads in a past week only they occupy */
$ev5 = $db->prepare("INSERT INTO m_events (name,event_id,email,product_id,value,currency,props_json,source,visit_id,utm_source,utm_campaign,utm_content,created_at) VALUES (?,?,'',0,0,'USD','{}',?,?,?,?,?,?)");
$va = str_repeat('a', 32); $vb = str_repeat('b', 32); $vc = str_repeat('c', 32); $vd = str_repeat('d', 32);
foreach ([
    ['PageView', 'FT5-f1', 'web', $va, 'facebook', 'xmas', 'video-a', '2026-01-10 10:00:00'],
    ['PageView', 'FT5-f2', 'web', $va, 'facebook', 'xmas', 'video-a', '2026-01-10 10:05:00'],
    ['ViewContent', 'FT5-f3', 'web', $va, 'facebook', 'xmas', 'video-a', '2026-01-10 10:01:00'],
    ['ViewContent', 'FT5-f4', 'web', $va, 'facebook', 'xmas', 'video-a', '2026-01-10 10:06:00'],
    ['AddToCart', 'FT5-f5', 'web', $va, 'facebook', 'xmas', 'video-a', '2026-01-10 10:07:00'],
    ['InitiateCheckout', 'FT5-f6', 'web', $va, 'facebook', 'xmas', 'video-a', '2026-01-10 10:08:00'],
    ['PageView', 'FT5-f7', 'web', $vb, 'facebook', 'xmas', 'video-a', '2026-01-11 09:00:00'],
    ['PageView', 'FT5-f8', 'web', $vc, '', '', '', '2026-01-11 12:00:00'],
    ['PageView', 'FT5-f9', 'web', null, null, null, null, '2026-01-11 12:30:00'],                 /* recorded before the report: no visit */
    ['PageView', 'FT5-f10', 'web', $vd, 'facebook', 'xmas', 'video-a', '2026-01-14 09:00:00'],    /* after the dates */
    ['Purchase', 'FT5-f11', 'server', null, null, null, null, '2026-01-10 11:00:00'],
] as $ev) { $ev5->bind_param('ssssssss', ...$ev); $ev5->execute(); }
$oi5 = $db->prepare("INSERT INTO m_orders (ref,email,name,status,payment_status,total,amount_captured,amount_refunded,sales_rate,currency,paid_at,created_at,price_channel,utm_source,utm_campaign,utm_content) VALUES (?,?,'FT5 Buyer','paid',?,?,?,?,?,?,?,?,'retail',?,?,?)");
foreach ([
    ['UP-FA0005A1', 'ft5-o1@example.test', 'captured', 45000.0, 45000.0, 0.0, 1500.0, 'NGN', '2026-01-10 11:00:00', 'facebook', 'xmas', 'video-a'],
    ['UP-FA0005A2', 'ft5-o2@example.test', 'partially_refunded', 60.0, 60.0, 10.0, 1.0, 'USD', '2026-01-11 11:00:00', 'facebook', 'xmas', 'video-a'],
    ['UP-FA0005A3', 'ft5-o3@example.test', 'pending', 30.0, 0.0, 0.0, 1.0, 'USD', '2026-01-11 11:00:00', '', '', ''],
    ['UP-FA0005A4', 'ft5-o4@example.test', 'captured', 40.0, 40.0, 0.0, 1.0, 'USD', '2026-01-12 23:00:00', 'google', 'brand', ''],
    ['UP-FA0005A5', 'ft5-o5@example.test', 'captured', 99.0, 99.0, 0.0, 1.0, 'USD', '2026-01-13 00:00:01', 'facebook', 'xmas', 'video-a'],
] as [$oref, $oem, $ops, $otot, $ocap, $oref2, $orate, $ocur, $oat, $ous, $ouc, $ouco]) {
    $oi5->bind_param('sssddddssssss', $oref, $oem, $ops, $otot, $ocap, $oref2, $orate, $ocur, $oat, $oat, $ous, $ouc, $ouco);
    if (!$oi5->execute()) af_check('13.5 fixture order '.$oref, false, $oi5->error);
}
$db->query("UPDATE m_orders SET fbclid='FT5FBCLID' WHERE ref='UP-FA0005A1'");
$db->query("UPDATE m_orders SET gclid='FT5GCLID' WHERE ref='UP-FA0005A4'");
$li5 = $db->prepare("INSERT INTO m_leads (email,source,code,utm_source,utm_medium,utm_campaign,referrer,landing,created_at,updated_at) VALUES (?,'test','',?,'',?,'','',?,?)");
foreach ([['ft5-l1@example.test', 'facebook', 'xmas', '2026-01-11 08:00:00'], ['ft5-l2@example.test', 'Facebook', 'XMAS', '2026-01-11 08:30:00'],
          ['ft5-l3@example.test', 'tiktok', 'winter', '2026-01-12 08:00:00'], ['ft5-l4@example.test', 'facebook', 'xmas', '2026-01-20 08:00:00']] as [$lem, $lus, $luc, $lat]) {
    $li5->bind_param('sssss', $lem, $lus, $luc, $lat, $lat); $li5->execute();
}
$saved5 = attribution_save_lead_content($db, 'ft5-l1@example.test', ['content' => 'video-a']) && attribution_save_lead_content($db, 'ft5-l2@example.test', ['content' => 'Video-A'])
    && attribution_save_lead_content($db, 'ft5-l4@example.test', ['content' => 'video-a']) && !attribution_save_lead_content($db, 'ft5-l3@example.test', ['content' => '']);
af_check('13.5 a new lead keeps its utm_content (the ad), written apart from the other columns, and the sign-up pages call it',
    $saved5 && (string)$db->query("SELECT utm_content FROM m_leads WHERE email='ft5-l1@example.test'")->fetch_row()[0] === 'video-a'
    && strpos($src('m/lead.php'), 'attribution_save_lead_content($l, $email, $attr)') !== false && strpos($src('m/quiz.php'), 'attribution_save_lead_content($l, $email, $attr)') !== false
    && strpos($src('m/save-bag.php'), 'attribution_save_lead_content($l, $email, $attr)') !== false && strpos($src('m/free.php'), 'attribution_save_lead_content($l, $email, $attr)') !== false);
$g5 = growth_funnel($db, ['from' => '2026-01-10', 'to' => '2026-01-12']);
$byKey5 = []; foreach ($g5['rows'] as $gr) $byKey5[strtolower($gr['source'].'|'.$gr['campaign'].'|'.$gr['content'])] = $gr;
$fb5 = $byKey5['facebook|xmas|video-a'] ?? ['sessions' => -1, 'views' => -1, 'carts' => -1, 'checkouts' => -1, 'orders' => -1, 'revenue' => -1.0, 'leads' => -1, 'clicked' => -1, 'conversion' => null, 'per_session' => null, 'click_share' => null];
af_check('13.5 facebook / xmas / video-a: 2 sessions (3 page views in 2 visits), 2 product views, 1 add to bag, 1 checkout',
    $fb5['sessions'] === 2 && $fb5['views'] === 2 && $fb5['carts'] === 1 && $fb5['checkouts'] === 1, json_encode($fb5));
af_check('13.5 its 2 paid orders, revenue in dollars after refunds (45000 NGN at 1,500 is 30, plus 60 less 10 refunded: 80), 2 leads whatever the letter case, 1 order from an ad click',
    $fb5['orders'] === 2 && abs($fb5['revenue'] - 80.0) < 0.005 && $fb5['leads'] === 2 && $fb5['clicked'] === 1, json_encode($fb5));
af_check('13.5 its rates: conversion 100% (2 orders in 2 sessions), 40.00 revenue per session, 50% of orders from an ad click',
    $fb5['conversion'] !== null && abs($fb5['conversion'] - 100.0) < 0.001 && $fb5['per_session'] !== null && abs($fb5['per_session'] - 40.0) < 0.001 && $fb5['click_share'] !== null && abs($fb5['click_share'] - 50.0) < 0.001);
$direct5 = $byKey5['direct||'] ?? null; $google5 = $byKey5['google|brand|'] ?? null; $tiktok5 = $byKey5['tiktok|winter|'] ?? null;
af_check('13.5 a visit with no tags is direct; an order with no visit still counts, with no conversion rate; a lead alone has its own row',
    $direct5 && $direct5['sessions'] === 1 && $direct5['orders'] === 0 && $google5 && $google5['orders'] === 1 && abs($google5['revenue'] - 40.0) < 0.005 && $google5['conversion'] === null
    && $google5['click_share'] !== null && abs($google5['click_share'] - 100.0) < 0.001 && $tiktok5 && $tiktok5['leads'] === 1 && $tiktok5['sessions'] === 0, json_encode($g5['rows']));
af_check('13.5 the dates hold: the unpaid order, what came after the range and events with no visit are left out; four rows, sessions counted once in the total',
    count($g5['rows']) === 4 && $g5['total']['sessions'] === 3 && $g5['total']['orders'] === 3 && abs($g5['total']['revenue'] - 120.0) < 0.005 && $g5['total']['leads'] === 3
    && $g5['total']['views'] === 2 && $g5['from'] === '2026-01-10' && $g5['to'] === '2026-01-12' && $g5['has_visits'] && $g5['has_clicks'], json_encode($g5['total']));
$growthPage5 = static function (array $get) use ($root, $adminSession): string {
    $spec = ['root' => $root, 'get' => $get, 'session' => $adminSession, 'env' => ['APP_ENV' => 'test', 'APP_URL' => (string)getenv('APP_URL'), 'APP_SECRET' => (string)getenv('APP_SECRET'),
        'ADMIN_OPERATORS_JSON' => (string)json_encode([['id' => 'ft3-owner', 'email' => 'ft3-owner@example.test', 'password_hash' => password_hash('ft3-password', PASSWORD_BCRYPT, ['cost' => 4]), 'role' => 'admin']])]];
    $code = <<<'PHP'
$s = json_decode(base64_decode($argv[1]), true);
foreach ($s['env'] as $k => $v) putenv($k.'='.$v);
$_SERVER['REQUEST_METHOD'] = 'GET'; $_SERVER['SCRIPT_NAME'] = '/m/admin/growth.php'; $_SERVER['PHP_SELF'] = '/m/admin/growth.php'; $_SERVER['REQUEST_URI'] = '/m/admin/growth.php?'.http_build_query($s['get']);
$_SERVER['REMOTE_ADDR'] = '127.0.0.1'; $_SERVER['HTTP_HOST'] = 'upward.test'; $_GET = $s['get']; $_POST = [];
require $s['root'].'/m/inc/lib.php';
foreach ($s['session'] as $k => $v) $_SESSION[$k] = $v;
chdir($s['root'].'/m/admin');
require $s['root'].'/m/admin/growth.php';
PHP;
    $out = []; exec(escapeshellarg(PHP_BINARY).' -d display_errors=1 -d error_reporting=E_ALL -r '.escapeshellarg($code).' -- '.escapeshellarg(base64_encode((string)json_encode($spec))).' 2>&1', $out);
    return implode("\n", $out);
};
$gp5 = $growthPage5(['from' => '2026-01-10', 'to' => '2026-01-12']);
$fbRow5 = preg_match('~<tr><td>facebook</td><td>xmas</td><td>video-a</td>(.*?)</tr>~s', $gp5, $rm5) ? $rm5[1] : '';
$cells5 = preg_match_all('~<td class="r">(.*?)</td>~s', $fbRow5, $cm5) ? array_map('strip_tags', $cm5[1]) : [];
af_check('13.5 Admin > Growth numbers shows the table for the chosen dates: sessions, views, adds, checkouts, orders, revenue, leads, conversion, per session, ad click share',
    strpos($gp5, 'id="funnel-by-source"') !== false && strpos($gp5, 'value="2026-01-10"') !== false && strpos($gp5, 'value="2026-01-12"') !== false
    && $cells5 === ['2', '2', '1', '1', '2', '$80.00', '2', '100.0%', '$40.00', '50.0%'] && strpos($gp5, '<b>All sources</b>') !== false
    && preg_match('/(Fatal error|Warning:|Notice:|Deprecated:|Uncaught)/', $gp5) === 0, json_encode($cells5).' '.substr((string)preg_replace('/\s+/', ' ', strip_tags($gp5)), 0, 300));

/* 13.6 the events carry their visit and first touch */
if (session_status() !== PHP_SESSION_ACTIVE) @session_start();
$_SESSION = ['m_attr' => ['source' => 'ft5track', 'medium' => 'paid', 'campaign' => 'winter', 'content' => 'carousel-2', 'ts' => time()]];
track_insert($db, 'PageView', 'FT5-t1', '', null, null, 'USD', ['path' => '/'], 'web');
track_insert($db, 'ViewContent', 'FT5-t2', '', 900501, 30, 'USD', [], 'web');
$_SESSION['upw_visit']['at'] = time() - 1900;
track_insert($db, 'PageView', 'FT5-t3', '', null, null, 'USD', [], 'web');
track_insert($db, 'Purchase', 'FT5-t4', '', null, 30, 'USD', [], 'server');
$tr5 = []; $res5 = $db->query("SELECT event_id,visit_id,utm_source,utm_campaign,utm_content FROM m_events WHERE event_id IN ('FT5-t1','FT5-t2','FT5-t3','FT5-t4')");
while ($res5 && ($x = $res5->fetch_assoc())) $tr5[$x['event_id']] = $x;
af_check('13.6 an event the browser sends records its visit and where the visitor first came from (source, campaign, ad)', session_status() === PHP_SESSION_ACTIVE
    && preg_match('/^[a-f0-9]{32}$/', (string)($tr5['FT5-t1']['visit_id'] ?? '')) === 1 && ($tr5['FT5-t1']['utm_source'] ?? '') === 'ft5track' && ($tr5['FT5-t1']['utm_campaign'] ?? '') === 'winter'
    && ($tr5['FT5-t1']['utm_content'] ?? '') === 'carousel-2', json_encode($tr5));
af_check('13.6 one visit until 30 minutes pass without an event, then a new one', ($tr5['FT5-t2']['visit_id'] ?? '') === ($tr5['FT5-t1']['visit_id'] ?? 'x')
    && preg_match('/^[a-f0-9]{32}$/', (string)($tr5['FT5-t3']['visit_id'] ?? '')) === 1 && ($tr5['FT5-t3']['visit_id'] ?? '') !== ($tr5['FT5-t1']['visit_id'] ?? ''));
af_check('13.6 an event the server sends has no visit, and the visit is kept in the session, never in a cookie of its own',
    array_key_exists('FT5-t4', $tr5) && $tr5['FT5-t4']['visit_id'] === null && $tr5['FT5-t4']['utm_source'] === null && strpos($src('m/inc/track_php.php'), "setcookie('upw_visit'") === false && isset($_SESSION['upw_visit']['id']));
/* 13.6b a beacon leaves the session as it was unless the visit is new or its mark is over 5 minutes old, and m/track.php
   lets go of the session before the Meta call, so a late write cannot undo a checkout or a bag change (no session lock) */
$vid5 = (string)($_SESSION['upw_visit']['id'] ?? '');
$_SESSION['upw_visit']['at'] = time() - 100; $before5 = $_SESSION['upw_visit'];
$again5 = track_visit_id();
$same5 = $_SESSION['upw_visit'] === $before5;
$_SESSION['upw_visit']['at'] = time() - 400; $again5b = track_visit_id(); $moved5 = (int)$_SESSION['upw_visit']['at'] >= time() - 5;
$trackSrc5 = $src('m/track.php');
af_check('13.6 a beacon within 5 minutes of the last mark leaves the session untouched; after 5 minutes the mark moves and the visit stays the same',
    $again5 === $vid5 && $same5 && $again5b === $vid5 && $moved5, json_encode([$vid5, $again5, $again5b, $_SESSION['upw_visit']]));
af_check('13.6 m/track.php closes the session before the database work and the Meta call, and the visit id is still known after that',
    ($p1 = strpos($trackSrc5, 'session_write_close()')) !== false && ($p2 = strpos($trackSrc5, 'capi_forward($name')) !== false && $p1 < $p2
    && strpos($trackSrc5, 'track_visit_id();') !== false && strpos($trackSrc5, 'track_visit_id();') < $p1);
$_SESSION = [];
if ($up) {
    $w5 = ['upw_consent' => 'accepted'];
    af_http($port, 'GET', '/m/index.php?utm_source=ft5web&utm_campaign=launch&utm_content=reel-b', $w5, null, [], '198.51.100.52');
    af_http($port, 'POST', '/m/track.php', $w5, ['__json' => ['name' => 'PageView', 'event_id' => 'FT5-w1', 'props' => ['path' => '/m/index.php']]], [], '198.51.100.52');
    af_http($port, 'POST', '/m/track.php', $w5, ['__json' => ['name' => 'PageView', 'event_id' => 'FT5-w2']], ['Sec-GPC: 1'], '198.51.100.52');
    $none5 = [];
    af_http($port, 'GET', '/m/index.php?utm_source=ft5web&utm_campaign=launch&utm_content=reel-b', $none5, null, [], '198.51.100.52');
    af_http($port, 'POST', '/m/track.php', $none5, ['__json' => ['name' => 'PageView', 'event_id' => 'FT5-w3']], [], '198.51.100.52');
    $w1 = $db->query("SELECT visit_id,utm_source,utm_campaign,utm_content FROM m_events WHERE event_id='FT5-w1'")->fetch_assoc();
    af_check('13.6 through the site: a visitor who accepted cookies and landed from an ad has the page view recorded with its visit, source, campaign and ad',
        is_array($w1) && preg_match('/^[a-f0-9]{32}$/', (string)$w1['visit_id']) === 1 && $w1['utm_source'] === 'ft5web' && $w1['utm_campaign'] === 'launch' && $w1['utm_content'] === 'reel-b', json_encode($w1).' '.$serverErrors());
    af_check('13.6 with Global Privacy Control, or without consent, nothing is recorded', (int)$db->query("SELECT COUNT(*) FROM m_events WHERE event_id IN ('FT5-w2','FT5-w3')")->fetch_row()[0] === 0);

    /* 13.7 the free guide keeps the first touch now (it kept none before) */
    $fg5 = [];
    $fp5 = af_http($port, 'GET', '/m/free.php?utm_source=ft5free&utm_campaign=guide&utm_content=static-1&fbclid=FT5FBCLID1', $fg5, null, [], '198.51.100.53');
    $fcsrf5 = preg_match('/name="csrf" value="([a-f0-9]+)"/', $fp5['body'], $cm) ? $cm[1] : '';
    $fd5 = af_http($port, 'POST', '/m/free.php', $fg5, ['csrf' => $fcsrf5, 'email' => 'ft5-guide@example.test', 'marketing_consent' => '1'], [], '198.51.100.53');
    $gl5 = $db->query("SELECT utm_source,utm_campaign,utm_content,fbclid FROM m_leads WHERE email='ft5-guide@example.test'")->fetch_assoc();
    af_check('13.7 a free guide sign-up keeps its source, campaign, ad and click id, like every other sign-up',
        $fd5['status'] === 200 && is_array($gl5) && $gl5['utm_source'] === 'ft5free' && $gl5['utm_campaign'] === 'guide' && $gl5['utm_content'] === 'static-1' && $gl5['fbclid'] === 'FT5FBCLID1', json_encode($gl5).' '.$serverErrors());
}
af_check('13.8 robots.txt lets the image crawler fetch the product photos the feed names (uploaded photos come through /m/img.php)',
    preg_match('~User-agent: Googlebot-Image\s+Allow: /m/img.php~', $src('robots.txt')) === 1);

foreach ($keepCountries5 as $code => $row) {
    $st = $db->prepare('UPDATE m_countries SET sales_rate=?,commission_rate=?,enabled=? WHERE country_code=?');
    $sr = (float)$row['sales_rate']; $cr = (float)$row['commission_rate']; $en = (int)$row['enabled']; $st->bind_param('ddis', $sr, $cr, $en, $code); $st->execute();
}
countries_all(false, true);

/* ---------- clean up ---------- */
$cleanup();
unset($_COOKIE['upw_consent']);
echo $failures === 0 ? "\nADS FUNNEL PASS\n" : "\nADS FUNNEL FAIL ({$failures})\n";
exit($failures === 0 ? 0 : 1);
