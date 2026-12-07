<?php
declare(strict_types=1);

/*
 * Reviews ready for the first real review (gap plan, December 2026, group reviews_ready), against a real MySQL and the
 * real pages over HTTP (php -S). Fixture prefix gaprv-, products 931501-931505, orders UP-RV*.
 *
 *   migration   the new m_reviews columns and keys and m_orders.delivered_at exist; running the migration again fills
 *               delivered_at from the warehouse log and the status history, and a third run changes nothing;
 *   delivery    order_shipment_recorded('delivered') keeps the first delivery time; 'shipped' leaves it empty;
 *   helpers     no approved review gives no summary; Brand Partner reviews show but do not count; sorting and the star
 *               filter; the signed review link refuses a changed token, a refunded order and a product not on the
 *               order, and accepts a bottle inside a pack; when to ask (CardioFlow 20 days, CellifeIQ 10, MaxDetox 10);
 *   form        a link GET writes nothing and preselects its star; the POST saves one pending, verified row from the
 *               email; a second POST, a changed token and the hidden bot field save nothing; no id lists products;
 *   product     no stars and no AggregateRating at zero; customer 5 + 1 and a partner 5 give 3.0 from 2 under the title;
 *               the star filter; the partner mark; a rating-only review's words appear nowhere; a reply shows; cards
 *               on any page show stars;
 *   wall        noindex while empty; the rules; 10 a page;
 *   admin       a reject needs a listed reason and records who; delete only a rejected review; the page renders;
 *               one owner alert a day for reviews waiting over 48 hours;
 *   request     timing, audience (opt-in, or REVIEW_REQUEST_COUNTRIES without an unsubscribe), one reminder, nothing for
 *               a refunded or reviewed order or an arrival 70 days ago; the email's links, footer and the send;
 *   home        m/index.php unchanged and renders without a PHP warning.
 *
 * Email goes through $GLOBALS['upward_resend_transport'] (a stand-in); nothing reaches the network. Every server
 * variable and setting it changes is put back, and its rows are removed.
 */
putenv('APP_ENV=test');
if ((string)getenv('APP_URL') === '') putenv('APP_URL=http://upward.test');
if ((string)getenv('APP_SECRET') === '') putenv('APP_SECRET=reviews-ready-integration-secret-at-least-32-bytes');
putenv('COMMISSIONS_ENABLED=0');

require_once __DIR__.'/../m/admin/inc.php';
require_once __DIR__.'/../m/inc/reviews.php';
require_once __DIR__.'/../m/inc/mailer.php';
mysqli_report(MYSQLI_REPORT_OFF);

$db = db();
if (!$db) { fwrite(STDERR, "FAIL - integration database unavailable\n"); exit(1); }
$failures = 0;
function rv_check(string $name, bool $condition, string $detail = ''): void {
    global $failures;
    echo ($condition ? 'PASS' : 'FAIL').' - '.$name.($condition || $detail === '' ? '' : ' ['.$detail.']')."\n";
    if (!$condition) $failures++;
}
function rv_sql(mysqli $db, string $sql): void { if (!$db->query($sql)) throw new RuntimeException('fixture failed: '.$db->error.' :: '.$sql); }
function rv_scalar(mysqli $db, string $sql) { $r = $db->query($sql); if (!$r) throw new RuntimeException('query failed: '.$db->error.' :: '.$sql); $row = $r->fetch_row(); return $row[0] ?? null; }
function rv_q(mysqli $db, string $value): string { return "'".$db->real_escape_string($value)."'"; }
function rv_between(string $html, string $from, string $to): string { $a = strpos($html, $from); if ($a === false) return ''; $b = strpos($html, $to, $a + strlen($from)); return $b === false ? substr($html, $a) : substr($html, $a, $b - $a); }

$GLOBALS['rv_env_keep'] = [];
function rv_env(string $name, ?string $value): void {
    if (!array_key_exists($name, $GLOBALS['rv_env_keep'])) $GLOBALS['rv_env_keep'][$name] = getenv($name);
    putenv($value === null ? $name : $name.'='.$value);
}
function rv_restore_env(): void {
    foreach ($GLOBALS['rv_env_keep'] as $name => $value) putenv($value === false ? $name : $name.'='.$value);
    $GLOBALS['rv_env_keep'] = [];
}

/* a tiny browser: one cookie jar per visitor */
function rv_request(string $method, string $url, array $fields, array &$jar): array {
    $ch = curl_init($url);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_FOLLOWLOCATION => false, CURLOPT_TIMEOUT => 90, CURLOPT_HTTPHEADER => ['Expect:']]);
    if ($jar) curl_setopt($ch, CURLOPT_COOKIE, implode('; ', array_map(static fn($k, $v) => $k.'='.$v, array_keys($jar), $jar)));
    if ($method === 'POST') { curl_setopt($ch, CURLOPT_POST, true); curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($fields)); }
    $raw = (string)curl_exec($ch);
    $headerSize = (int)curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    foreach (preg_split('/\r?\n/', substr($raw, 0, $headerSize)) as $line) {
        if (preg_match('/^Set-Cookie:\s*([^=;\s]+)=([^;]*)/i', $line, $m)) { if ($m[2] === '' || $m[2] === 'deleted') unset($jar[$m[1]]); else $jar[$m[1]] = $m[2]; }
    }
    return ['status' => (int)curl_getinfo($ch, CURLINFO_HTTP_CODE), 'body' => (string)substr($raw, $headerSize)];
}
function rv_csrf(string $html): string { return preg_match('/name="csrf" value="([^"]*)"/', $html, $m) ? $m[1] : ''; }
/* the path and query of a link the site printed for APP_URL, to send to the test server */
function rv_path(string $url): string { $p = parse_url(html_entity_decode($url, ENT_QUOTES | ENT_HTML5)); return ($p['path'] ?? '').(isset($p['query']) ? '?'.$p['query'] : ''); }

const RV_CARDIO = 931501; const RV_CELL = 931502; const RV_DETOX = 931503; const RV_PACK = 931504; const RV_OTHER = 931505;
$rvIds = implode(',', [RV_CARDIO, RV_CELL, RV_DETOX, RV_PACK, RV_OTHER]);
$run = strtolower(bin2hex(random_bytes(3)));
$ownerEmail = 'gaprv-owner-'.$run.'@example.test';
$cleanup = static function () use ($db, $rvIds, $ownerEmail): void {
    $orders = "SELECT id FROM (SELECT id FROM m_orders WHERE email LIKE 'gaprv-%@example.test') o";
    foreach (["DELETE FROM m_reviews WHERE product_id IN ({$rvIds})", "DELETE FROM m_order_items WHERE order_id IN ({$orders})",
              "DELETE FROM m_fulfillment_actions WHERE order_ref LIKE 'UP-RV%'", "DELETE FROM m_order_state_events WHERE order_ref LIKE 'UP-RV%'",
              "DELETE FROM m_orders WHERE email LIKE 'gaprv-%@example.test'", "DELETE FROM m_email_queue WHERE to_email LIKE 'gaprv-%@example.test'",
              "DELETE FROM m_marketing_consent_events WHERE email LIKE 'gaprv-%@example.test'", "DELETE FROM m_suppress WHERE email LIKE 'gaprv-%@example.test'",
              "DELETE FROM m_crm_contacts WHERE email LIKE 'gaprv-%@example.test'", "DELETE FROM m_lifecycle_events WHERE email LIKE 'gaprv-%@example.test'",
              "DELETE FROM m_lifecycle_enrollments WHERE email LIKE 'gaprv-%@example.test'",
              "DELETE FROM m_pack_items WHERE pack_product_id IN ({$rvIds})", "DELETE FROM m_catalog_publications WHERE product_id IN ({$rvIds})",
              "DELETE FROM eshop_products WHERE product_id IN ({$rvIds})", "DELETE FROM m_rate WHERE rkey LIKE 'review:%'",
              "DELETE FROM m_member_audit WHERE subject_type='review' AND operator_id='OP-GAPRV'"] as $sql) @$db->query($sql);
};
$cleanup();
/* other tests' approved reviews are set aside while this runs (the empty states need none) and put back at the end */
$held = [];
$hr = $db->query("SELECT id FROM m_reviews WHERE status='approved' AND product_id NOT IN ({$rvIds})");
while ($hr && ($row = $hr->fetch_row())) $held[] = (int)$row[0];
if ($held) rv_sql($db, "UPDATE m_reviews SET status='gaprv_held' WHERE id IN (".implode(',', $held).')');
$putBack = static function () use ($db, $held): void { if ($held) @$db->query("UPDATE m_reviews SET status='approved' WHERE status='gaprv_held' AND id IN (".implode(',', $held).')'); };
register_shutdown_function(static function () use ($putBack): void { $putBack(); rv_restore_env(); });

/* ================================================= migration ================================================= */
echo "-- migration\n";
$columns = [];
$cr = $db->query("SELECT column_name FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name='m_reviews'");
while ($cr && ($row = $cr->fetch_row())) $columns[] = strtolower((string)$row[0]);
$wanted = ['order_ref', 'source', 'is_partner', 'incentivized', 'text_hidden', 'reject_reason', 'moderated_by', 'moderated_at', 'reply_body', 'reply_by', 'reply_at'];
$unique = (int)rv_scalar($db, "SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema=DATABASE() AND table_name='m_reviews' AND index_name='uq_m_reviews_order_product' AND non_unique=0");
rv_check('the review columns, the one-review-per-order-and-product key and m_orders.delivered_at exist', !array_diff($wanted, $columns) && $unique === 2
    && (int)rv_scalar($db, "SELECT COUNT(*) FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name='m_orders' AND column_name='delivered_at'") === 1
    && (int)rv_scalar($db, "SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema=DATABASE() AND table_name='m_reviews' AND index_name='k_m_reviews_rating'") === 4, implode(',', array_diff($wanted, $columns)).' unique '.$unique);

/* the runner's helpers, as bin/migrate.php defines them */
if (!function_exists('migration_exec')) { function migration_exec(mysqli $db, string $sql): void { if (!$db->query($sql)) throw new RuntimeException('Migration statement failed (MySQL errno '.$db->errno.').'); } }
if (!function_exists('migration_ident')) { function migration_ident(string $name): string { if (!preg_match('/^[A-Za-z0-9_]+$/', $name)) throw new InvalidArgumentException('Unsafe SQL identifier.'); return '`'.$name.'`'; } }
if (!function_exists('migration_table_exists')) { function migration_table_exists(mysqli $db, string $table): bool { $s = $db->prepare('SELECT 1 FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name=? LIMIT 1'); $s->bind_param('s', $table); $s->execute(); return (bool)$s->get_result()->fetch_row(); } }
if (!function_exists('migration_column_exists')) { function migration_column_exists(mysqli $db, string $table, string $column): bool { $s = $db->prepare('SELECT 1 FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name=? AND column_name=? LIMIT 1'); $s->bind_param('ss', $table, $column); $s->execute(); return (bool)$s->get_result()->fetch_row(); } }
if (!function_exists('migration_index_exists')) { function migration_index_exists(mysqli $db, string $table, string $index): bool { $s = $db->prepare('SELECT 1 FROM information_schema.statistics WHERE table_schema=DATABASE() AND table_name=? AND index_name=? LIMIT 1'); $s->bind_param('ss', $table, $index); $s->execute(); return (bool)$s->get_result()->fetch_row(); } }
if (!function_exists('migration_add_column')) { function migration_add_column(mysqli $db, string $table, string $column, string $definition): void { if (migration_column_exists($db, $table, $column)) return; migration_exec($db, 'ALTER TABLE '.migration_ident($table).' ADD COLUMN '.migration_ident($column).' '.$definition); } }
if (!function_exists('migration_add_index')) { function migration_add_index(mysqli $db, string $table, string $index, string $definition): void { if (migration_index_exists($db, $table, $index)) return; migration_exec($db, 'ALTER TABLE '.migration_ident($table).' ADD '.$definition); } }
$migration = require __DIR__.'/../database/migrations/20261205_077_reviews_ready.php';
$migRef = 'UP-RVMIG'.strtoupper(bin2hex(random_bytes(3)));
rv_sql($db, "INSERT INTO m_orders (ref,email,name,status,payment_status,total,currency,amount_expected,amount_captured) VALUES (".rv_q($db, $migRef).",'gaprv-mig-{$run}@example.test','Mig Order','delivered','captured',30,'USD',30,30)");
rv_sql($db, "INSERT INTO m_fulfillment_actions (action_ref,order_ref,action_type,from_stage,to_stage,actor_id,created_at) VALUES ('WH-GAPRV-{$run}-1',".rv_q($db, $migRef).",'deliver','shipped','delivered','OP-GAPRV','2026-11-20 10:00:00')");
rv_sql($db, "INSERT INTO m_order_state_events (order_ref,from_status,to_status,reason,created_at) VALUES (".rv_q($db, $migRef).",'shipped','delivered','gaprv test','2026-11-21 09:00:00')");
$migErr = '';
try { $migration['up']($db); } catch (Throwable $e) { $migErr = $e->getMessage(); }
$afterSecond = (string)rv_scalar($db, 'SELECT delivered_at FROM m_orders WHERE ref='.rv_q($db, $migRef));
rv_sql($db, "INSERT INTO m_fulfillment_actions (action_ref,order_ref,action_type,from_stage,to_stage,actor_id,created_at) VALUES ('WH-GAPRV-{$run}-2',".rv_q($db, $migRef).",'deliver','shipped','delivered','OP-GAPRV','2026-11-19 08:00:00')");
try { $migration['up']($db); } catch (Throwable $e) { $migErr .= ' | '.$e->getMessage(); }
$afterThird = (string)rv_scalar($db, 'SELECT delivered_at FROM m_orders WHERE ref='.rv_q($db, $migRef));
rv_check('running the migration again fills delivered_at with the first recorded delivery (warehouse log or status history)', $migErr === '' && $afterSecond === '2026-11-20 10:00:00', $migErr.' '.$afterSecond);
rv_check('a third run changes nothing: a delivery time already filled is kept', $migErr === '' && $afterThird === '2026-11-20 10:00:00', $afterThird);

/* ================================================= fixtures ================================================= */
rv_sql($db, "CREATE TABLE IF NOT EXISTS eshop_products (product_id BIGINT NOT NULL PRIMARY KEY, product_name VARCHAR(190) NOT NULL DEFAULT '', price DECIMAL(10,2) NOT NULL DEFAULT 0, dp DECIMAL(10,2) NOT NULL DEFAULT 0, points DECIMAL(12,4) NOT NULL DEFAULT 0, bv DECIMAL(12,4) NOT NULL DEFAULT 0, qty INT NOT NULL DEFAULT 0, image VARCHAR(255) NOT NULL DEFAULT '', description TEXT NULL, category VARCHAR(80) NOT NULL DEFAULT '', status VARCHAR(4) NOT NULL DEFAULT '1', sku VARCHAR(80) NOT NULL DEFAULT '', is_pack TINYINT NOT NULL DEFAULT 0, pack_pv DECIMAL(12,4) NOT NULL DEFAULT 0, product_type TINYINT NOT NULL DEFAULT 0)");
$cols = []; $r = $db->query('SHOW COLUMNS FROM eshop_products'); while ($r && ($c = $r->fetch_assoc())) $cols[$c['Field']] = true;
foreach (['dp' => 'DECIMAL(10,2) NOT NULL DEFAULT 0', 'is_pack' => 'TINYINT NOT NULL DEFAULT 0', 'pack_pv' => 'DECIMAL(12,4) NOT NULL DEFAULT 0', 'product_type' => 'TINYINT NOT NULL DEFAULT 0', 'sku' => "VARCHAR(80) NOT NULL DEFAULT ''"] as $col => $def) if (!isset($cols[$col])) rv_sql($db, "ALTER TABLE eshop_products ADD COLUMN `{$col}` {$def}");
rv_sql($db, "INSERT INTO eshop_products (product_id,product_name,price,dp,points,bv,qty,image,description,category,status,sku,is_pack,pack_pv,product_type) VALUES
 (".RV_CARDIO.",'GAPRV Cardio',30.00,25.00,25,25,60,'','A daily bottle.','Heart & Circulation','1','UPW-CARDIOFLOW-60',0,0,0),
 (".RV_CELL.",'GAPRV Cellife',30.00,25.00,25,25,60,'','The flagship.','Antioxidant Support','1','UPW-CELLIFEIQ-60',0,0,0),
 (".RV_DETOX.",'GAPRV Detox',35.78,30.00,25,25,60,'','A short cleanse.','Cleanse & Digestive Support','1','UPW-MAXDETOX-60',0,0,0),
 (".RV_PACK.",'GAPRV Pack',55.00,50.00,50,50,60,'','Two bottles.','Packs','1','UPW-GAPRV-PACK',1,50,0),
 (".RV_OTHER.",'GAPRV Other',30.00,25.00,25,25,60,'','Another bottle.','Urinary Comfort','1','UPW-UROBALANCE-60',0,0,0)");
rv_sql($db, 'INSERT INTO m_pack_items (pack_product_id,product_id,qty) VALUES ('.RV_PACK.','.RV_CELL.',1),('.RV_PACK.','.RV_CARDIO.',1)');
if (function_exists('catalog_publications')) catalog_publications(true);
if (function_exists('pack_items')) pack_items(RV_PACK, true);

/* one order: lines [[product id, price], ...]; days are counted back from now by MySQL */
$order = static function (string $tag, array $lines, array $set = []) use ($db, $run): array {
    $ref = 'UP-RV'.strtoupper(bin2hex(random_bytes(4)));
    $email = 'gaprv-'.$tag.'-'.$run.'@example.test';
    $o = $set + ['status' => 'delivered', 'payment_status' => 'captured', 'name' => 'Ada Lovelace', 'country' => 'US', 'channel' => 'retail', 'refunded' => 0, 'delivered' => null, 'shipped' => null];
    $total = 0.0; foreach ($lines as $line) $total += (float)$line[1];
    rv_sql($db, 'INSERT INTO m_orders (ref,email,name,status,payment_status,total,currency,amount_expected,amount_captured,amount_refunded,country_code,ship_country,price_channel,created_at,shipped_at,delivered_at) VALUES ('
        .rv_q($db, $ref).','.rv_q($db, $email).','.rv_q($db, $o['name']).','.rv_q($db, $o['status']).','.rv_q($db, $o['payment_status']).','.$total.",'USD',".$total.','.$total.','.(float)$o['refunded'].','
        .rv_q($db, $o['country']).','.rv_q($db, $o['country']).','.rv_q($db, $o['channel']).',NOW()-INTERVAL 80 DAY,'
        .($o['shipped'] === null ? 'NULL' : 'NOW()-INTERVAL '.(int)$o['shipped'].' DAY').','.($o['delivered'] === null ? 'NULL' : 'NOW()-INTERVAL '.(int)$o['delivered'].' DAY').')');
    $id = (int)$db->insert_id;
    foreach ($lines as $line) rv_sql($db, 'INSERT INTO m_order_items (order_id,product_id,name,qty,price) VALUES ('.$id.','.(int)$line[0].','.rv_q($db, (string)(product_row((int)$line[0])['product_name'] ?? '')).',1,'.(float)$line[1].')');
    return ['id' => $id, 'ref' => $ref, 'email' => $email];
};
$review = static function (int $pid, int $rating, string $body, array $set = []) use ($db): int {
    $r = $set + ['status' => 'approved', 'is_partner' => 0, 'incentivized' => 0, 'text_hidden' => 0, 'verified' => 0, 'name' => 'Pat R.', 'title' => '', 'order_ref' => null, 'created' => 'NOW()'];
    rv_sql($db, 'INSERT INTO m_reviews (product_id,name,email,rating,title,body,status,verified,is_partner,incentivized,text_hidden,order_ref,created_at) VALUES ('
        .$pid.','.rv_q($db, $r['name']).",'gaprv-reviewer@example.test',".$rating.','.rv_q($db, $r['title']).','.rv_q($db, $body).','.rv_q($db, $r['status']).','.(int)$r['verified'].','.(int)$r['is_partner'].','.(int)$r['incentivized'].','.(int)$r['text_hidden'].','
        .($r['order_ref'] === null ? 'NULL' : rv_q($db, $r['order_ref'])).','.$r['created'].')');
    return (int)$db->insert_id;
};

/* ================================================= delivery ================================================= */
echo "-- delivery\n";
$del = $order('del', [[RV_CARDIO, 30]], ['status' => 'delivered']);
$shp = $order('shp', [[RV_CARDIO, 30]], ['status' => 'shipped']);
order_shipment_recorded($db, $del['ref'], 'delivered', 'OP-GAPRV');
$first = (string)rv_scalar($db, 'SELECT delivered_at FROM m_orders WHERE id='.$del['id']);
rv_sql($db, "UPDATE m_orders SET delivered_at='2026-11-01 08:00:00' WHERE id=".$del['id']);
order_shipment_recorded($db, $del['ref'], 'delivered', 'OP-GAPRV');
order_shipment_recorded($db, $shp['ref'], 'shipped', 'OP-GAPRV');
rv_check('marking an order delivered records the moment; a second report keeps the first time; shipping leaves it empty', $first !== '' && (string)rv_scalar($db, 'SELECT delivered_at FROM m_orders WHERE id='.$del['id']) === '2026-11-01 08:00:00'
    && rv_scalar($db, 'SELECT delivered_at FROM m_orders WHERE id='.$shp['id']) === null, $first);
$deliveredMail = (string)rv_scalar($db, "SELECT html FROM m_email_queue WHERE flow='account_order_delivered' AND to_email=".rv_q($db, $del['email']).' ORDER BY id DESC LIMIT 1');
rv_check('the delivered email links the signed review form for that order and bottle, with the new wording', str_contains($deliveredMail, '/m/review.php?id='.RV_CARDIO.'&amp;o='.$del['ref'].'&amp;t=')
    && str_contains($deliveredMail, 'After a couple of weeks with it, tell others what you think: <a href="') && !str_contains($deliveredMail, '/m/product.php?id='.RV_CARDIO), substr(strip_tags($deliveredMail), 0, 300));

/* ================================================= helpers ================================================= */
echo "-- helpers\n";
reviews_summary_all(true);
rv_check('no approved review: no summary, no shown count (never a made-up rating)', reviews_summary(RV_CARDIO) === null && reviews_shown_count(RV_CARDIO) === 0 && render_summary(RV_CARDIO) === '');
$five = $review(RV_CARDIO, 5, 'GAPRV five star words', ['name' => 'Fay F.', 'title' => 'GAPRV great', 'created' => 'NOW()-INTERVAL 3 DAY']);
$one = $review(RV_CARDIO, 1, 'GAPRV one star words', ['name' => 'Oli O.', 'created' => 'NOW()-INTERVAL 2 DAY']);
$partnerRv = $review(RV_CARDIO, 5, 'GAPRV partner words', ['name' => 'Pam P.', 'is_partner' => 1, 'created' => 'NOW()-INTERVAL 1 DAY']);
$review(RV_CARDIO, 3, 'GAPRV pending words', ['status' => 'pending']);
reviews_summary_all(true);
$s = reviews_summary(RV_CARDIO);
rv_check('customer 5 and 1 plus a Brand Partner 5: average 3.0 from 2, one five and one one; all 3 approved are shown', $s !== null && $s['avg'] === 3.0 && $s['count'] === 2 && $s['dist'][5] === 1 && $s['dist'][1] === 1 && reviews_shown_count(RV_CARDIO) === 3, json_encode($s));
$low = reviews_list(RV_CARDIO, ['rs' => 'low']); $oneOnly = reviews_list(RV_CARDIO, ['rf' => 1]); $newest = reviews_list(RV_CARDIO, []);
rv_check('sorting by lowest puts the 1-star first; the 1-star filter returns only it; newest is the default', (int)($low['rows'][0]['rating'] ?? 0) === 1 && $oneOnly['total'] === 1 && (int)$oneOnly['rows'][0]['rating'] === 1
    && (string)($newest['rows'][0]['body'] ?? '') === 'GAPRV partner words' && $newest['total'] === 3);

$tokOrder = $order('tok', [[RV_CARDIO, 30]]);
$refunded = $order('ref', [[RV_CARDIO, 30]], ['refunded' => 30]);
$packOrder = $order('pack', [[RV_PACK, 55]]);
$good = review_order_for_token($tokOrder['ref'], RV_CARDIO, review_token($tokOrder['ref'], RV_CARDIO));
$changed = review_token($tokOrder['ref'], RV_CARDIO); $changed = substr($changed, 0, -1).($changed[31] === 'a' ? 'b' : 'a');
rv_check('the signed link opens for its own order and bottle; a changed token, a refunded order and a product not on the order are refused', $good !== null && (string)$good['ref'] === $tokOrder['ref']
    && review_order_for_token($tokOrder['ref'], RV_CARDIO, $changed) === null && review_order_for_token($refunded['ref'], RV_CARDIO, review_token($refunded['ref'], RV_CARDIO)) === null
    && review_order_for_token($tokOrder['ref'], RV_OTHER, review_token($tokOrder['ref'], RV_OTHER)) === null && review_order_for_token($tokOrder['ref'], RV_CARDIO, review_token($tokOrder['ref'], RV_CELL)) === null);
rv_check('a bottle inside a pack line is on the order', review_order_for_token($packOrder['ref'], RV_CELL, review_token($packOrder['ref'], RV_CELL)) !== null && review_order_for_token($packOrder['ref'], RV_DETOX, review_token($packOrder['ref'], RV_DETOX)) === null);
$own = review_order_for_customer($tokOrder['email'], '', RV_CARDIO);
rv_check('a signed-in buyer is a verified buyer of a bottle on their own paid order only', $own !== null && (string)$own['ref'] === $tokOrder['ref'] && review_order_for_customer($tokOrder['email'], '', RV_OTHER) === null && review_order_for_customer($refunded['email'], '', RV_CARDIO) === null);
rv_check('when to ask: CardioFlow (30 servings) 20 days, CellifeIQ (15) 10, MaxDetox (7-day program) 10, a pack by its first bottle', review_delay_days(product(RV_CARDIO)) === 20 && review_delay_days(product(RV_CELL)) === 10 && review_delay_days(product(RV_DETOX)) === 10 && review_delay_days(product_row(RV_PACK)) === 10,
    review_delay_days(product(RV_CARDIO)).'/'.review_delay_days(product(RV_CELL)).'/'.review_delay_days(product(RV_DETOX)));
$partnerOrder = $order('bp', [[RV_CARDIO, 25]], ['channel' => 'member_online']);
rv_check('an order at a Brand Partner price marks its reviewer a Brand Partner; a retail order does not', review_is_partner(['price_channel' => 'member_online'], $partnerOrder['email']) && !review_is_partner(['price_channel' => 'retail'], $tokOrder['email']));

/* ================================================= web server ================================================= */
$logDir = sys_get_temp_dir().'/reviews_ready_'.getmypid(); @mkdir($logDir, 0700, true);
$port = random_int(21000, 21900);
$serverEnv = array_merge(getenv(), ['PHP_CLI_SERVER_WORKERS' => '4']);
$server = proc_open([PHP_BINARY, '-d', 'display_errors=0', '-d', 'log_errors=1', '-d', 'error_reporting=E_ALL', '-S', '127.0.0.1:'.$port, '-t', dirname(__DIR__)], [0 => ['pipe', 'r'], 1 => ['file', '/dev/null', 'a'], 2 => ['file', $logDir.'/server.log', 'a']], $pipes, null, $serverEnv);
$up = false;
for ($i = 0; $i < 60 && !$up; $i++) { $socket = @fsockopen('127.0.0.1', $port, $errno, $errstr, 0.2); if ($socket) { fclose($socket); $up = true; } else usleep(100000); }
rv_check('(fixture) the test web server is running', $up);
$base = 'http://127.0.0.1:'.$port;
$rows = static fn(int $pid): int => (int)rv_scalar($db, 'SELECT COUNT(*) FROM m_reviews WHERE product_id='.$pid);

/* ================================================= wall (empty) ================================================= */
echo "-- wall\n";
$v = [];
$otherPage = rv_request('GET', $base.'/m/product.php?id='.RV_OTHER, [], $v);
rv_check('a product with no approved review: no stars, no AggregateRating, the reviews section hidden', $otherPage['status'] === 200 && !str_contains($otherPage['body'], 'aggregateRating') && !str_contains($otherPage['body'], 'rv-jump')
    && str_contains($otherPage['body'], '<section class="reveal" id="reviews" hidden>'), (string)$otherPage['status']);
rv_sql($db, "UPDATE m_reviews SET status='gaprv_wait' WHERE product_id IN ({$rvIds}) AND status='approved'");
$emptyWall = rv_request('GET', $base.'/m/reviews.php', [], $v);
rv_check('the wall with no approved review: noindex, the honest empty state with a review link per product, and the rules', $emptyWall['status'] === 200 && str_contains($emptyWall['body'], '<meta name="robots" content="noindex,follow">')
    && str_contains($emptyWall['body'], 'We ask customers for a review a few weeks after their order arrives') && str_contains($emptyWall['body'], '<a href="/m/review.php?id='.RV_CARDIO.'">Review GAPRV Cardio</a>')
    && str_contains($emptyWall['body'], 'id="rules"') && !str_contains($emptyWall['body'], 'a week or two after their order ships'), (string)$emptyWall['status']);
rv_sql($db, "UPDATE m_reviews SET status='approved' WHERE product_id IN ({$rvIds}) AND status='gaprv_wait'");
$wall = rv_request('GET', $base.'/m/reviews.php', [], $v);
rv_check('with an approved review the wall is indexed and states the rules', !str_contains($wall['body'], 'noindex') && str_contains($wall['body'], 'never hide one for its rating') && str_contains($wall['body'], 'Nobody is paid or rewarded for writing a review.')
    && str_contains($wall['body'], 'GAPRV five star words'));
for ($i = 1; $i <= 25; $i++) $review(RV_OTHER, 1 + $i % 5, 'GAPRV wall review '.$i, ['created' => 'NOW()-INTERVAL '.$i.' HOUR']);
$wall1 = rv_request('GET', $base.'/m/reviews.php?product='.RV_OTHER, [], $v);
$wall3 = rv_request('GET', $base.'/m/reviews.php?product='.RV_OTHER.'&rp=3', [], $v);
rv_check('25 reviews show 10 a page, page 3 shows the last 5, with Show more on the first page', substr_count($wall1['body'], 'class="rev-item"') === 10 && substr_count($wall3['body'], 'class="rev-item"') === 5
    && str_contains($wall1['body'], 'href="/m/reviews.php?product='.RV_OTHER.'&amp;rp=2#reviews">Show more</a>'), substr_count($wall1['body'], 'class="rev-item"').' / '.substr_count($wall3['body'], 'class="rev-item"'));

/* ================================================= form ================================================= */
echo "-- form\n";
@$db->query("DELETE FROM m_rate WHERE rkey LIKE 'review:%'");
$formOrder = $order('form', [[RV_CELL, 30], [RV_DETOX, 35.78]]);
$link4 = review_link($formOrder['ref'], RV_CELL, 4);
$jar = [];
$before = $rows(RV_CELL);
$get = rv_request('GET', $base.rv_path($link4), [], $jar);
$getForm = rv_between($get['body'], 'id="revForm"', '</form>');
$getCard = rv_between($get['body'], 'class="auth-card"', '</section>');
rv_check('opening the email link (r=4) shows the form with 4 stars chosen and the name as first name and initial, asks no email, and saves nothing', $get['status'] === 200 && str_contains($get['body'], 'id="star4" name="rating" value="4" checked')
    && str_contains($getForm, 'value="Ada L."') && !str_contains($getForm, 'name="email"') && str_contains($getForm, 'name="website"') && $rows(RV_CELL) === $before, (string)$get['status']);
$fields = ['csrf' => rv_csrf($get['body']), 'rating' => '4', 'name' => 'Ada L.', 'title' => 'GAPRV steady', 'body' => 'GAPRV form review words', 'connection' => 'none', 'website' => ''];
$action = rv_path(review_link($formOrder['ref'], RV_CELL));
$post = rv_request('POST', $base.$action, $fields, $jar);
$saved = $db->query('SELECT * FROM m_reviews WHERE product_id='.RV_CELL.' ORDER BY id DESC LIMIT 1')->fetch_assoc() ?: [];
rv_check('posting it saves one pending review: verified, the order, from the email, the email address from the order', $post['status'] === 200 && str_contains($post['body'], 'Your review is pending approval.') && $rows(RV_CELL) === $before + 1
    && ($saved['status'] ?? '') === 'pending' && (int)($saved['verified'] ?? 0) === 1 && ($saved['order_ref'] ?? '') === $formOrder['ref'] && ($saved['source'] ?? '') === 'email' && ($saved['email'] ?? '') === $formOrder['email']
    && (int)($saved['is_partner'] ?? 9) === 0 && (int)$saved['rating'] === 4, $post['status'].' '.json_encode($saved));
$again = rv_request('GET', $base.$action, [], $jar);
$second = rv_request('POST', $base.$action, ['csrf' => rv_csrf($again['body'])] + $fields, $jar);
rv_check('a second review of the same order and bottle saves nothing and says so', str_contains($second['body'], 'You already reviewed this one. Thank you.') && $rows(RV_CELL) === $before + 1);
$badJar = [];
$tampered = str_replace('&t='.review_token($formOrder['ref'], RV_DETOX), '&t='.str_repeat('0', 32), rv_path(review_link($formOrder['ref'], RV_DETOX)));
$badGet = rv_request('GET', $base.$tampered, [], $badJar);
rv_request('POST', $base.$tampered, ['csrf' => rv_csrf($badGet['body'])] + $fields, $badJar);
rv_check('a changed token: the page says the link is not valid, asks for an email, and no verified review is saved', str_contains($badGet['body'], 'This review link has expired or is not valid.') && str_contains(rv_between($badGet['body'], 'id="revForm"', '</form>'), 'name="email"')
    && (int)rv_scalar($db, 'SELECT COUNT(*) FROM m_reviews WHERE product_id='.RV_DETOX.' AND verified=1') === 0 && $rows(RV_DETOX) === 0);
$botJar = [];
$detoxLink = rv_path(review_link($formOrder['ref'], RV_DETOX));
$botGet = rv_request('GET', $base.$detoxLink, [], $botJar);
$bot = rv_request('POST', $base.$detoxLink, ['csrf' => rv_csrf($botGet['body']), 'website' => 'http://spam.example'] + $fields, $botJar);
rv_check('the hidden bot field filled: thanked, nothing saved', str_contains($bot['body'], 'Thank you!') && $rows(RV_DETOX) === 0);
$partnerJar = [];
$detoxGet = rv_request('GET', $base.$detoxLink, [], $partnerJar);
rv_request('POST', $base.$detoxLink, ['csrf' => rv_csrf($detoxGet['body']), 'connection' => 'free'] + $fields, $partnerJar);
rv_check('"I got this product free" marks the review', (int)rv_scalar($db, 'SELECT incentivized FROM m_reviews WHERE product_id='.RV_DETOX.' ORDER BY id DESC LIMIT 1') === 1);
$noId = rv_request('GET', $base.'/m/review.php', [], $v);
rv_check('the form with no product lists products to review instead of "Product not found"', $noId['status'] === 200 && str_contains($noId['body'], '<a href="/m/review.php?id='.RV_CARDIO.'">Review GAPRV Cardio</a>') && !str_contains($noId['body'], 'Product not found'));
rv_check('the form says reviews are published good or bad and that a medical mention shows the rating only', str_contains($getCard, 'We publish every review that follows our <a href="/m/reviews.php#rules">review rules</a>, good or bad.') && !str_contains($getCard, '&mdash;') && !str_contains($getCard, 'other members'));

/* ================================================= product page ================================================= */
echo "-- product page\n";
$page = rv_request('GET', $base.'/m/product.php?id='.RV_CARDIO, [], $v)['body'];
$ld = [];
preg_match_all('~<script type="application/ld\+json">(.*?)</script>~s', $page, $ldm);
foreach ($ldm[1] as $json) { $ldOne = json_decode((string)$json, true); if (is_array($ldOne) && ($ldOne['@type'] ?? '') === 'Product') $ld = $ldOne; }
$agg = $ld['aggregateRating'] ?? [];
rv_check('AggregateRating counts customers only: 3.0 from 2 reviews, best 5', ($agg['ratingValue'] ?? '') === '3.0' && ($agg['reviewCount'] ?? '') === '2' && ($agg['ratingCount'] ?? '') === '2' && ($agg['bestRating'] ?? '') === '5', json_encode($agg));
$ldReviews = $ld['review'] ?? [];
rv_check('the search data lists the customer reviews with author, date, rating and words, and not the Brand Partner one', count($ldReviews) === 2 && ($ldReviews[0]['author']['name'] ?? '') === 'Oli O.' && ($ldReviews[0]['reviewRating']['ratingValue'] ?? '') === '1'
    && !str_contains(json_encode($ldReviews), 'GAPRV partner words') && ($ldReviews[1]['reviewBody'] ?? '') === 'GAPRV five star words', json_encode($ldReviews));
$top = rv_between($page, '<h1>GAPRV Cardio</h1>', '<div class="price">');
rv_check('the stars sit under the title, before the price, and jump to the reviews', str_contains($top, '<a href="#reviews" class="rv-jump"><span class="rev-summary"') && str_contains($top, '(2 reviews)'), substr(strip_tags($top), 0, 200));
$section = rv_between($page, 'id="reviews"', '</section>');
rv_check('the section: "In their own words.", the 3.0 summary with a bar per star, the not-counted line, the chips, every review and the Brand Partner mark', str_contains($section, 'In their own words.') && str_contains($section, '<b>3.0</b>')
    && substr_count($section, 'class="rv-bar"') === 5 && str_contains($section, 'href="/m/product.php?id='.RV_CARDIO.'&amp;rf=1#reviews"')
    && str_contains($section, 'Average of 2 customer reviews. Reviews from Brand Partners and Upward staff are shown and marked, but not counted.')
    && str_contains($section, '>Lowest</a>') && str_contains($section, 'GAPRV one star words') && str_contains($section, 'GAPRV partner words')
    && str_contains($section, 'Upward Brand Partner, earns commission on sales') && !str_contains($section, 'Verified buyers, in their own words'), substr(strip_tags($section), 0, 400));
$filtered = rv_between(rv_request('GET', $base.'/m/product.php?id='.RV_CARDIO.'&rf=1', [], $v)['body'], 'id="reviews"', '</section>');
rv_check('?rf=1 shows only the 1-star review', str_contains($filtered, 'GAPRV one star words') && !str_contains($filtered, 'GAPRV five star words') && !str_contains($filtered, 'GAPRV partner words') && str_contains($filtered, 'Showing 1-star reviews'));

/* ================================================= admin ================================================= */
echo "-- admin\n";
$target = $review(RV_CARDIO, 2, 'GAPRV abusive words', ['status' => 'pending']);
$noReason = review_moderate($db, $target, 'reject', '', 'OP-GAPRV');
rv_check('a reject without a listed reason is refused and changes nothing', empty($noReason['ok']) && (string)rv_scalar($db, 'SELECT status FROM m_reviews WHERE id='.$target) === 'pending'
    && empty(review_moderate($db, $target, 'reject', 'too_negative', 'OP-GAPRV')['ok']));
$rejected = review_moderate($db, $target, 'reject', 'abusive', 'OP-GAPRV');
$row = $db->query('SELECT status,reject_reason,moderated_by,moderated_at FROM m_reviews WHERE id='.$target)->fetch_assoc();
rv_check('reject "abusive" records the reason, who and when', !empty($rejected['ok']) && $row['status'] === 'rejected' && $row['reject_reason'] === 'abusive' && $row['moderated_by'] === 'OP-GAPRV' && $row['moderated_at'] !== null);
rv_check('an approved review cannot be deleted; a rejected one can, and the deletion is in the audit trail', empty(review_moderate($db, $five, 'delete', '', 'OP-GAPRV')['ok']) && $rows(RV_CARDIO) >= 3
    && !empty(review_moderate($db, $target, 'delete', '', 'OP-GAPRV')['ok']) && (int)rv_scalar($db, 'SELECT COUNT(*) FROM m_reviews WHERE id='.$target) === 0
    && (int)rv_scalar($db, "SELECT COUNT(*) FROM m_member_audit WHERE subject_type='review' AND subject_id='".$target."' AND action='review_deleted' AND operator_id='OP-GAPRV'") === 1);
$hidden = $review(RV_CARDIO, 4, 'GAPRV hidden medical words', ['status' => 'pending', 'title' => 'GAPRV hidden title']);
$ratingOnly = review_moderate($db, $hidden, 'approve_rating', '', 'OP-GAPRV');
$reply = review_reply_save($db, $one, 'GAPRV sorry to hear it, write to us', 'OP-GAPRV');
$after = rv_request('GET', $base.'/m/product.php?id='.RV_CARDIO, [], $v)['body'];
rv_check('"Approve rating only": the stars count and show, the words and title appear nowhere on the page or in its search data', !empty($ratingOnly['ok']) && !str_contains($after, 'GAPRV hidden medical words') && !str_contains($after, 'GAPRV hidden title')
    && str_contains($after, 'This review mentioned a medical condition or medicine, so we show the rating only.') && str_contains($after, '"ratingCount":"3"') && str_contains($after, '"reviewCount":"2"'));
rv_check('a saved reply shows under the review as "Reply from Upward"; clearing it removes it', !empty($reply['ok']) && str_contains($after, '<div class="rv-reply"><b>Reply from Upward</b><p>GAPRV sorry to hear it, write to us</p></div>')
    && !empty(review_reply_save($db, $one, '', 'OP-GAPRV')['ok']) && rv_scalar($db, 'SELECT reply_body FROM m_reviews WHERE id='.$one) === null);
review_reply_save($db, $one, 'GAPRV sorry to hear it, write to us', 'OP-GAPRV');

/* Admin > Reviews, rendered as a signed-in admin operator in its own PHP process */
$operators = (string)json_encode([['id' => 'OP-GAPRV', 'email' => 'op-gaprv@example.test', 'password_hash' => password_hash('gaprv-operator', PASSWORD_BCRYPT, ['cost' => 4]), 'role' => 'admin']], JSON_UNESCAPED_SLASHES);
$adminPage = static function (array $get, array $post = []) use ($operators): array {
    $root = dirname(__DIR__);
    $payload = base64_encode((string)json_encode(['root' => $root, 'get' => $get, 'post' => $post, 'method' => $post ? 'POST' : 'GET',
        'session' => ['m_admin' => 1, 'm_admin_last_seen' => time(), 'm_admin_authenticated_at' => time(), 'm_admin_operator_id' => 'OP-GAPRV', 'm_admin_role' => 'admin',
            'm_admin_email' => 'op-gaprv@example.test', 'm_admin_session_version' => 1, 'm_csrf' => 'gaprv-admin-csrf']]));
    $code = <<<'PHP'
$s = json_decode(base64_decode($argv[1]), true);
$_SERVER['REQUEST_METHOD'] = $s['method']; $_SERVER['SCRIPT_NAME'] = '/m/admin/reviews.php'; $_SERVER['PHP_SELF'] = '/m/admin/reviews.php'; $_SERVER['REQUEST_URI'] = '/m/admin/reviews.php';
$_SERVER['REMOTE_ADDR'] = '127.0.0.1'; $_SERVER['HTTP_HOST'] = 'upward.test';
$_GET = $s['get']; $_POST = $s['post'];
require $s['root'].'/m/inc/lib.php';
foreach ($s['session'] as $key => $value) $_SESSION[$key] = $value;
chdir($s['root'].'/m/admin');
require $s['root'].'/m/admin/reviews.php';
PHP;
    $errorFile = (string)tempnam(sys_get_temp_dir(), 'gaprv');
    $process = proc_open([PHP_BINARY, '-d', 'error_reporting=E_ALL', '-d', 'log_errors=1', '-d', 'display_errors=0', '-d', 'html_errors=0', '-r', $code, '--', $payload], [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['file', $errorFile, 'w']], $pipes, $root, array_merge(getenv(), ['APP_ENV' => 'test', 'ADMIN_OPERATORS_JSON' => $operators]));
    if (!is_resource($process)) return ['', 'could not start php'];
    fclose($pipes[0]); $out = (string)stream_get_contents($pipes[1]); fclose($pipes[1]); proc_close($process);
    $err = (string)file_get_contents($errorFile); @unlink($errorFile);
    return [$out, $err];
};
$pendingAdmin = $review(RV_CARDIO, 2, 'GAPRV waiting words', ['status' => 'pending', 'order_ref' => $tokOrder['ref'], 'verified' => 1, 'is_partner' => 1, 'incentivized' => 1]);
rv_sql($db, "UPDATE m_reviews SET source='email' WHERE id=".$pendingAdmin);
[$list, $listErr] = $adminPage(['f' => 'pending']);
$adminRow = rv_between($list, 'id="review-'.$pendingAdmin.'"', '</tr>');
rv_check('Admin > Reviews shows the product name, the order, the source and the verified, Brand Partner and free marks, the reasons and the 90-day strip', str_contains($adminRow, 'GAPRV Cardio') && str_contains($adminRow, 'Order '.$tokOrder['ref']) && str_contains($adminRow, 'from the review email')
    && str_contains($adminRow, 'verified buyer') && str_contains($adminRow, 'Brand Partner') && str_contains($adminRow, 'got it free') && str_contains($adminRow, 'Approve rating only') && str_contains($adminRow, '<option value="abusive">Abusive, obscene or discriminatory</option>')
    && !str_contains($adminRow, 'value="delete"') && str_contains($list, 'Last 90 days, by star') && str_contains($list, 'Plain words. No medical claims. Signed as Upward.') && !preg_match('/PHP (Fatal|Parse)|reviews\.php/', $listErr), substr(trim($listErr), 0, 300));
[$refused] = $adminPage(['f' => 'pending'], ['csrf' => 'gaprv-admin-csrf', 'id' => (string)$pendingAdmin, 'action' => 'reject', 'reason' => '']);
[$approved] = $adminPage(['f' => 'pending'], ['csrf' => 'gaprv-admin-csrf', 'id' => (string)$pendingAdmin, 'action' => 'approve']);
rv_check('the page refuses a reject without a reason and approves with the operator recorded', str_contains($refused, 'Choose why the review is rejected. A review is never rejected for its rating.') && str_contains($approved, 'Approved.')
    && (string)rv_scalar($db, 'SELECT moderated_by FROM m_reviews WHERE id='.$pendingAdmin) === 'OP-GAPRV' && (string)rv_scalar($db, 'SELECT status FROM m_reviews WHERE id='.$pendingAdmin) === 'approved');
rv_sql($db, "UPDATE m_reviews SET status='rejected', reject_reason='duplicate' WHERE id=".$pendingAdmin);

rv_env('OWNER_ALERT_EMAIL', $ownerEmail);
$waiting = $review(RV_CARDIO, 3, 'GAPRV slow words', ['status' => 'pending', 'created' => 'NOW()-INTERVAL 3 DAY']);
$scan1 = notify_scan_reviews_waiting($db); $scan2 = notify_scan_reviews_waiting($db);
rv_check('reviews waiting over 48 hours: one owner alert a day however often the scan runs, linking Admin > Reviews', $scan1 === 1 && $scan2 === 0
    && (int)rv_scalar($db, "SELECT COUNT(*) FROM m_email_queue WHERE to_email=".rv_q($db, $ownerEmail)." AND subject LIKE '[Upward] Reviews waiting more than 48 hours%'") === 1
    && str_contains((string)rv_scalar($db, 'SELECT html FROM m_email_queue WHERE to_email='.rv_q($db, $ownerEmail).' ORDER BY id DESC LIMIT 1'), '/m/admin/reviews.php')
    && str_contains((string)file_get_contents(__DIR__.'/../m/inc/notify.php'), "'new_orders', 'reviews_waiting'] as"));
rv_sql($db, 'DELETE FROM m_reviews WHERE id='.$waiting);

/* cards on any page show stars: a fresh process that has not loaded inc/reviews.php renders a card */
$cardCode = 'require '.var_export(dirname(__DIR__).'/m/inc/lib.php', true).'; $_SERVER["REQUEST_METHOD"]="GET"; echo function_exists("reviews_summary") ? "LOADED-EARLY" : ""; ob_start(); pcard(product('.RV_CARDIO.')); echo ob_get_clean();';
$card = (string)shell_exec(escapeshellarg(PHP_BINARY).' -r '.escapeshellarg($cardCode).' 2>&1');
rv_check('a product card on a page that never loaded the reviews code (collection, bundles, offers) shows the customer stars', !str_contains($card, 'LOADED-EARLY') && str_contains($card, '<div class="prev" title="3.3 out of 5">') && str_contains($card, ' 3 reviews</div>'), substr(strip_tags($card), 0, 200));

/* ================================================= request ================================================= */
echo "-- request\n";
rv_env('LIFECYCLE_SCANS', '1');
rv_env('APPROVED_MARKETING_PROGRAMS', 'review_request_v1');
rv_env('REVIEW_REQUEST_COUNTRIES', '');
rv_env('EMAIL_SENDING_ENABLED', '1');
rv_env('RESEND_API_KEY', 're_test_gaprv_not_real');
rv_env('RESEND_FROM', 'Upward <orders@example.test>');
$GLOBALS['upward_resend_transport'] = static fn(string $to, string $subject, string $ref): array => [true, 'gaprv-'.substr($ref, 3, 12)];
/* marketing email waits for the reader's daytime (quiet hours, m/inc/email_data.php): no quiet hours here, so the send in
   (h) does not depend on the hour the test runs */
$GLOBALS['upward_email_quiet_hours'] = [0, 0, 9];
$scan = static function (): array { $log = []; lifecycle_generate($log); return $log; };
$queued = static fn(array $o, string $key = 'review-v1:'): int => (int)rv_scalar($db, 'SELECT COUNT(*) FROM m_email_queue WHERE flow=\'review_request\' AND dedupe_key='.rv_q($db, $key.$o['ref']));
$at = static function (array $o, ?int $delivered, ?int $shipped = null) use ($db): void {
    rv_sql($db, 'UPDATE m_orders SET delivered_at='.($delivered === null ? 'NULL' : 'NOW()-INTERVAL '.$delivered.' DAY').', shipped_at='.($shipped === null ? ($delivered === null ? 'NULL' : 'NOW()-INTERVAL '.($delivered + 3).' DAY') : 'NOW()-INTERVAL '.$shipped.' DAY').' WHERE id='.$o['id']);
};

/* (a) a US CardioFlow buyer who did not tick the box */
$a = $order('a', [[RV_CARDIO, 30]]);
consent_record($a['email'], false, 'checkout');
$at($a, 21); $scan();
rv_check('(a) no opt-in and no country listed: nothing at 21 days', $queued($a) === 0);
consent_record($a['email'], true, 'account');
$at($a, 19); $scan();
rv_check('(a) opted in: nothing at 19 days (CardioFlow waits 20)', $queued($a) === 0);
$at($a, 21); $log = $scan();
$mail = $db->query("SELECT * FROM m_email_queue WHERE flow='review_request' AND dedupe_key=".rv_q($db, 'review-v1:'.$a['ref']))->fetch_assoc() ?: [];
preg_match_all('~href="([^"]*/m/review\.php\?[^"]*)"~', (string)($mail['html'] ?? ''), $hrefs);
$linkOk = count($hrefs[1]) === 6; $stars = [];
foreach ($hrefs[1] as $href) { parse_str((string)parse_url(html_entity_decode($href), PHP_URL_QUERY), $qs); if (review_order_for_token((string)($qs['o'] ?? ''), (int)($qs['id'] ?? 0), (string)($qs['t'] ?? '')) === null) $linkOk = false; if (isset($qs['r'])) $stars[] = (int)$qs['r']; }
rv_check('(a) at 21 days one request, five star links and the button, every link signed for this order', $queued($a) === 1 && $linkOk && $stars === [1, 2, 3, 4, 5] && in_array('review-request queued: 1, reminders: 0', $log, true), implode(' | ', $log).' links '.count($hrefs[1]));
$scan();
rv_check('(a) a second scan adds nothing', $queued($a) === 1);
$html = (string)($mail['html'] ?? '');
rv_check('(i) the email: "How is ... going?" (docs/email-after-merge.md), "N stars" labels, the medical-mention line, the footer and an unsubscribe link, no dash entity, no discount', ($mail['subject'] ?? '') === 'How is GAPRV Cardio going?'
    && str_contains($html, 'aria-label="1 star"') && str_contains($html, 'aria-label="5 stars"') && str_contains($html, 'Share your own experience. If you name a medical condition or medicine, we show your star rating only.')
    && str_contains($html, 'You are receiving this because you ordered from Upward. We ask once per order, with one reminder.') && str_contains($html, '/unsubscribe.php?e=') && !str_contains($html, '&mdash;') && !preg_match('/discount|promo code|% off/i', $html)
    && ($mail['message_kind'] ?? '') === 'marketing', (string)($mail['subject'] ?? ''));

/* (b) REVIEW_REQUEST_COUNTRIES */
rv_env('REVIEW_REQUEST_COUNTRIES', 'US');
$b = $order('b', [[RV_CARDIO, 30]]); consent_record($b['email'], false, 'checkout'); $at($b, 21);
$b2 = $order('b2', [[RV_CARDIO, 30]]); consent_record($b2['email'], false, 'checkout'); consent_record($b2['email'], false, 'unsubscribe_link'); $at($b2, 21);
$ng = $order('ng', [[RV_CARDIO, 30]], ['country' => 'NG']); consent_record($ng['email'], false, 'checkout'); $at($ng, 21);
$scan();
rv_check('(b) with US listed, a US buyer who only left the checkout box unticked gets the request; one who unsubscribed does not; a Nigerian buyer without opt-in does not', $queued($b) === 1 && $queued($b2) === 0 && $queued($ng) === 0);
consent_record($b['email'], false, 'unsubscribe_link');
rv_check('(b) after unsubscribing, the waiting request is withdrawn and nothing more is allowed', (string)rv_scalar($db, 'SELECT status FROM m_email_queue WHERE dedupe_key='.rv_q($db, 'review-v1:'.$b['ref'])) === 'suppressed'
    && !mail_marketing_allowed($b['email'], 'review_request', 'review_request', 'v1'));
/* a complaint or a bounce on file is never replaced by a later unticked checkout box (suppress_email() keeps the stronger
   reason), so the country rule cannot let a review request through to that address */
$suppressRow = static fn(string $email): array => $db->query('SELECT reason,source FROM m_suppress WHERE email='.rv_q($db, $email))->fetch_assoc() ?: [];
/* since feat/emails G1.9 an unticked checkout box records nothing, so each address also gets the withdrawal a checkout
   still writes: the box ticked and unticked again (save-bag.php's 'checkout_untick'), which must not replace the stronger reason */
$bc = $order('bc', [[RV_CARDIO, 30]]); consent_record($bc['email'], true, 'account'); suppress_email($bc['email'], 'complained', 'resend_webhook'); consent_record($bc['email'], false, 'checkout'); consent_record($bc['email'], false, 'checkout_untick'); $at($bc, 21);
$bb = $order('bb', [[RV_CARDIO, 30]]); suppress_email($bb['email'], 'bounced', 'resend_webhook'); consent_record($bb['email'], false, 'checkout'); consent_record($bb['email'], false, 'checkout_untick'); $at($bb, 21);
$scan();
rv_check('(b) a complaint or a bounce stays on file when the checkout box is later left unticked, and no review request goes to either', $suppressRow($bc['email']) === ['reason' => 'complained', 'source' => 'resend_webhook']
    && $suppressRow($bb['email']) === ['reason' => 'bounced', 'source' => 'resend_webhook'] && !review_request_open($bc['email']) && !review_request_open($bb['email']) && $queued($bc) === 0 && $queued($bb) === 0,
    json_encode([$suppressRow($bc['email']), $suppressRow($bb['email'])]));
$bw = 'gaprv-bw-'.$run.'@example.test';
/* an unticked box at sign-up or checkout writes no suppression since feat/emails G1.9, so the two withdrawals are
   written as consent_record() wrote them before: suppress_email() with the reason 'withdrawn' */
suppress_email($bw, 'withdrawn', 'register'); suppress_email($bw, 'withdrawn', 'checkout');
$withdrawnTwice = $suppressRow($bw);
suppress_email($bw, 'bounced', 'resend_webhook');
rv_check('(b) a later withdrawal still updates an earlier one, and a bounce still replaces a withdrawal', $withdrawnTwice === ['reason' => 'withdrawn', 'source' => 'checkout'] && $suppressRow($bw) === ['reason' => 'bounced', 'source' => 'resend_webhook'],
    json_encode([$withdrawnTwice, $suppressRow($bw)]));
/* ticking "Email me offers" at checkout and unticking it before paying (save-bag.php grants, then takes it back as
   'checkout_untick') is the same "no" as never ticking it: the country rule treats both alike */
$bu = $order('bu', [[RV_CARDIO, 30]]); consent_record($bu['email'], true, 'checkout_email'); consent_record($bu['email'], false, 'checkout_untick'); consent_record($bu['email'], false, 'checkout'); $at($bu, 21);
$bu2 = $order('bu2', [[RV_CARDIO, 30]]); consent_record($bu2['email'], true, 'checkout_email'); consent_record($bu2['email'], false, 'checkout_untick'); $at($bu2, 21);
$bn = $order('bn', [[RV_CARDIO, 30]]); consent_record($bn['email'], false, 'checkout'); $at($bn, 21);
$scan();
rv_check('(b) a buyer who ticked and then unticked the checkout box gets the request just like one who never ticked it', review_request_open($bu['email']) && review_request_open($bu2['email']) && review_request_open($bn['email'])
    && mail_marketing_allowed($bu['email'], 'review_request', 'review_request', 'v1') && $queued($bu) === 1 && $queued($bu2) === 1 && $queued($bn) === 1,
    json_encode([$suppressRow($bu['email']), $suppressRow($bu2['email']), $queued($bu), $queued($bu2), $queued($bn)]));
consent_record($bu['email'], false, 'unsubscribe_link');
rv_check('(b) and unsubscribing afterwards still stops it', !review_request_open($bu['email']) && !mail_marketing_allowed($bu['email'], 'review_request', 'review_request', 'v1'));
/* main's sign-up box: an account made with "Email me offers" unticked is a "no" the country rule never sets aside (a
   withdrawal from 'register'), so that buyer gets no review request; since feat/emails G1.9 the untick unsubscribes
   nobody: it writes no suppression, and someone who had already said yes keeps getting the request by their own opt-in */
$br = $order('br', [[RV_CARDIO, 30]]); consent_record($br['email'], false, 'register'); consent_record($br['email'], false, 'checkout'); $at($br, 21);
$bs = $order('bs', [[RV_CARDIO, 30]]); consent_record($bs['email'], true, 'account'); consent_record($bs['email'], false, 'register'); $at($bs, 21);
$scan();
rv_check('(b) a US buyer who signed up with the box unticked gets no review request, as on main, and is not suppressed; a subscriber who signs up with it unticked stays subscribed and gets it',
    !review_request_open($br['email']) && !mail_marketing_allowed($br['email'], 'review_request', 'review_request', 'v1') && $queued($br) === 0 && !is_suppressed($br['email'])
    && consent_ok($bs['email']) && $queued($bs) === 1,
    json_encode([$suppressRow($br['email']), $queued($br), consent_ok($bs['email']), $queued($bs)]));
rv_env('REVIEW_REQUEST_COUNTRIES', '');

/* (c) the short bottles at 10 days; (d) refunded or already reviewed; (e) shipped without a delivery date; (g) old */
$c1 = $order('c1', [[RV_CELL, 30]]); $c2 = $order('c2', [[RV_DETOX, 35.78]]); $c3 = $order('c3', [[RV_CARDIO, 30]]);
$d1 = $order('d1', [[RV_CARDIO, 30]], ['refunded' => 30]); $d2 = $order('d2', [[RV_CARDIO, 30]]);
$e1 = $order('e1', [[RV_CARDIO, 30]], ['status' => 'shipped']); $e2 = $order('e2', [[RV_CARDIO, 30]], ['status' => 'shipped']);
$g = $order('g', [[RV_CARDIO, 30]]);
foreach ([$c1, $c2, $c3, $d1, $d2, $e1, $e2, $g] as $o) consent_record($o['email'], true, 'account');
$at($c1, 10); $at($c2, 10); $at($c3, 10); $at($d1, 25); $at($d2, 25); $at($e1, null, 27); $at($e2, null, 26); $at($g, 70);
$review(RV_CARDIO, 5, 'GAPRV order review', ['status' => 'pending', 'order_ref' => $d2['ref']]);
$scan();
rv_check('(c) CellifeIQ and MaxDetox are asked about at 10 days; CardioFlow is not yet', $queued($c1) === 1 && $queued($c2) === 1 && $queued($c3) === 0);
rv_check('(d) a refunded order and an order already reviewed get nothing', $queued($d1) === 0 && $queued($d2) === 0);
rv_check('(e) no delivery date: arrival is 7 days after shipping, so 27 days after shipping asks and 26 does not', $queued($e1) === 1 && $queued($e2) === 0);
rv_check('(g) an arrival 70 days ago is never asked (switching this on does not email old buyers)', $queued($g) === 0);
$packBuyer = $order('pk', [[RV_PACK, 55], [RV_OTHER, 30]]); consent_record($packBuyer['email'], true, 'account'); $at($packBuyer, 12);
$scan();
$packMail = (string)rv_scalar($db, "SELECT html FROM m_email_queue WHERE dedupe_key=".rv_q($db, 'review-v1:'.$packBuyer['ref']));
rv_check('a pack opens into its bottles: the email asks about each bottle once, dearest line first, timed by the first bottle', $packMail !== '' && strpos($packMail, '<b>GAPRV Cellife</b>') !== false && strpos($packMail, '<b>GAPRV Cardio</b>') > strpos($packMail, '<b>GAPRV Cellife</b>')
    && strpos($packMail, '<b>GAPRV Other</b>') > strpos($packMail, '<b>GAPRV Cardio</b>') && !str_contains($packMail, 'GAPRV Pack'), substr(strip_tags($packMail), 0, 200));

/* (h) the send */
$sentLog = [];
[$sentCount] = mail_process_queue(50, $sentLog, ['review_request']);
rv_check('(h) the queue sends the requests through the email service (stand-in): status sent', (string)rv_scalar($db, 'SELECT status FROM m_email_queue WHERE dedupe_key='.rv_q($db, 'review-v1:'.$a['ref'])) === 'sent' && $sentCount >= 4, (string)$sentCount);

/* (f) one reminder */
rv_sql($db, "UPDATE m_email_queue SET sent_at=NOW()-INTERVAL 6 DAY WHERE dedupe_key IN (".rv_q($db, 'review-v1:'.$a['ref']).','.rv_q($db, 'review-v1:'.$c2['ref']).')');
$scan();
rv_check('(f) no reminder 6 days after the request', $queued($a, 'review-v1:r2:') === 0);
rv_sql($db, "UPDATE m_email_queue SET sent_at=NOW()-INTERVAL 8 DAY WHERE dedupe_key IN (".rv_q($db, 'review-v1:'.$a['ref']).','.rv_q($db, 'review-v1:'.$c2['ref']).')');
$review(RV_DETOX, 4, 'GAPRV reviewed before the reminder', ['status' => 'pending', 'order_ref' => $c2['ref']]);
$log1 = $scan(); $scan(); $scan();
rv_check('(f) one reminder 7 or more days after the request, never a third email; none once the order has a review', $queued($a, 'review-v1:r2:') === 1 && $queued($c2, 'review-v1:r2:') === 0
    && (int)rv_scalar($db, "SELECT COUNT(*) FROM m_email_queue WHERE flow='review_request' AND to_email=".rv_q($db, $a['email'])) === 2 && in_array('review-request queued: 0, reminders: 1', $log1, true), implode(' | ', $log1));
unset($GLOBALS['upward_resend_transport']);

/* ================================================= home ================================================= */
echo "-- home\n";
$git = trim((string)@shell_exec('git -C '.escapeshellarg(dirname(__DIR__)).' rev-parse --is-inside-work-tree 2>/dev/null'));
if ($git === 'true') {
    exec('git -C '.escapeshellarg(dirname(__DIR__)).' diff --quiet HEAD -- m/index.php', $o0, $diffStatus);
    rv_check('m/index.php has no uncommitted change', $diffStatus === 0);
} else echo "SKIP - git is not available here; the home page's own file is checked in the commit (git diff origin/main -- m/index.php)\n";
/* the home page's "What customers say" (recent_reviews() in inc/reviews.php) prints each review's words with no label:
   customer reviews whose words show, only, never a rating-only review's words, a Brand Partner's review or a review of a
   product the reviewer got free (marked "Got this product free" elsewhere, unmarked there); m/index.php itself is not
   changed */
$homeShown = [];
foreach ([1, 2, 3] as $n) $homeShown[] = $review(RV_CELL, 5, 'GAPRV home words shown '.$n, ['created' => 'NOW()+INTERVAL 30 MINUTE', 'name' => 'Home Buyer '.$n]);
$homeOut = [$review(RV_CELL, 4, 'GAPRV home hidden words about my medicine', ['text_hidden' => 1, 'created' => 'NOW()+INTERVAL 1 HOUR']),
    $review(RV_CELL, 5, 'GAPRV home partner words', ['is_partner' => 1, 'created' => 'NOW()+INTERVAL 1 HOUR', 'name' => 'Partner P.']),
    $review(RV_CELL, 5, '   ', ['created' => 'NOW()+INTERVAL 1 HOUR', 'name' => 'Blank Stars']),
    $review(RV_CELL, 5, 'GAPRV home free bottle words', ['incentivized' => 1, 'created' => 'NOW()+INTERVAL 2 HOUR', 'name' => 'Free F.'])];
$recentBodies = array_column(recent_reviews(3), 'body'); sort($recentBodies);
rv_check('recent reviews for the home page are the newest customer reviews with words shown: no rating-only words, no Brand Partner review, no blank one, no free-product review', $recentBodies === ['GAPRV home words shown 1', 'GAPRV home words shown 2', 'GAPRV home words shown 3'], json_encode($recentBodies));
$home = rv_request('GET', $base.'/m/index.php', [], $v);
rv_check('the home page renders', $home['status'] === 200 && !str_contains($home['body'], 'Fatal error') && !str_contains($home['body'], 'Warning:'), (string)$home['status']);
rv_check('the home page shows those three customer reviews and never the rating-only words, the free-product review or the Brand Partner\'s words', str_contains($home['body'], 'GAPRV home words shown 1') && str_contains($home['body'], 'GAPRV home words shown 3')
    && !str_contains($home['body'], 'GAPRV home hidden words') && !str_contains($home['body'], 'GAPRV home partner words') && !str_contains($home['body'], 'GAPRV home free bottle words'), (string)$home['status']);
rv_sql($db, 'DELETE FROM m_reviews WHERE id IN ('.implode(',', array_merge($homeShown, $homeOut)).')');

/* ================================================= clean up ================================================= */
if (is_resource($server)) { proc_terminate($server); proc_close($server); }
$serverErrors = [];
foreach (@file($logDir.'/server.log', FILE_IGNORE_NEW_LINES) ?: [] as $line) if (preg_match('/PHP (Warning|Notice|Deprecated|Fatal error|Parse error)/', $line)) $serverErrors[] = $line;
rv_check('the pages logged no PHP warning, notice or error along the way', $serverErrors === [], implode(' | ', array_slice(array_unique($serverErrors), 0, 5)));
@unlink($logDir.'/server.log'); @rmdir($logDir);
$cleanup();
$putBack();
rv_restore_env();
rv_check('(cleanup) the fixture rows are gone and other reviews are back', (int)rv_scalar($db, "SELECT COUNT(*) FROM m_orders WHERE email LIKE 'gaprv-%@example.test'") === 0 && (int)rv_scalar($db, "SELECT COUNT(*) FROM m_reviews WHERE product_id IN ({$rvIds})") === 0
    && (int)rv_scalar($db, "SELECT COUNT(*) FROM m_reviews WHERE status='gaprv_held'") === 0);

echo $failures === 0 ? "\nREVIEWS READY INTEGRATION PASS\n" : "\n{$failures} REVIEWS READY INTEGRATION FAILURE(S)\n";
exit($failures === 0 ? 0 : 1);
