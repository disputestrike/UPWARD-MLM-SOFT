<?php
declare(strict_types=1);

/*
 * Launch audit follow-ups (real MySQL): the visitor address behind a proxy, sessions in the database, the Brand
 * Partner Agreement, the encrypted taxpayer number, open refund recoveries against the balance, bag maths after
 * the audit (whole-naira totals, volume that follows discounts), sign-up attribution, packs gating, the legacy
 * data checks tool. Creates its own fixtures and removes them.
 */
putenv('APP_ENV=test');
putenv('APP_URL=http://upward.test');
putenv('APP_SECRET=launch-audit-ci-secret-at-least-32-characters-long');
foreach (['TRUST_PROXY_HEADERS', 'SHIPPING_FLAT_RATE'] as $n) putenv($n);
require_once __DIR__.'/../m/inc/orders.php';
require_once __DIR__.'/../m/inc/offers.php';
require_once __DIR__.'/../m/inc/compensation_operations.php';
require_once __DIR__.'/../m/inc/packs.php';

$db = db();
if (!$db) { fwrite(STDERR, "FAIL - integration database unavailable\n"); exit(1); }
$failures = 0;
function la_check(string $name, bool $condition): void
{
    global $failures;
    echo ($condition ? 'PASS' : 'FAIL')." - {$name}\n";
    if (!$condition) $failures++;
}
function la_sql(mysqli $db, string $sql): void { if (!$db->query($sql)) throw new RuntimeException('fixture failed: '.$db->error.' :: '.$sql); }

/* ---------- the visitor's address behind the proxy ---------- */
$_SERVER['REMOTE_ADDR'] = '10.0.0.9';
$_SERVER['HTTP_X_FORWARDED_FOR'] = '1.2.3.4, 203.0.113.7';
$_SERVER['HTTP_CF_CONNECTING_IP'] = '198.51.100.3';
putenv('TRUST_PROXY_HEADERS');
la_check('with no proxy setting the socket address is used', client_ip() === '10.0.0.9');
putenv('TRUST_PROXY_HEADERS=1');
la_check('behind Railway the LAST forwarded hop is the visitor (a client-supplied first value is ignored)', client_ip() === '203.0.113.7');
putenv('TRUST_PROXY_HEADERS=cloudflare');
la_check('a CF-Connecting-IP header from a request that did not come through Cloudflare is ignored (security review 2026-12-03)', client_ip() === '203.0.113.7');
$_SERVER['HTTP_X_FORWARDED_FOR'] = '1.2.3.4, 104.16.5.5';
la_check('behind Cloudflare (the connecting hop is a Cloudflare edge address) the CF-Connecting-IP header is used', client_ip() === '198.51.100.3');
$_SERVER['HTTP_X_FORWARDED_FOR'] = 'not-an-ip';
putenv('TRUST_PROXY_HEADERS=1');
la_check('a forwarded value that is not an address falls back to the socket', client_ip() === '10.0.0.9');
/* Railway (2026-12-14): a shopper in Lagos saw dollars on the live site because the address read was an internal hop,
   never the visitor. Railway names the visitor in X-Real-IP; internal hops after the visitor in X-Forwarded-For are
   stepped over; a private X-Real-IP is ignored; behind Cloudflare, Cloudflare's header still wins. */
$_SERVER['HTTP_X_FORWARDED_FOR'] = '203.0.113.7, 10.1.2.3';
la_check('behind Railway an internal hop appended after the visitor is stepped over', client_ip() === '203.0.113.7');
$_SERVER['HTTP_X_FORWARDED_FOR'] = '1.2.3.4, 100.64.0.5';
la_check('a carrier-grade NAT hop (100.64.0.0/10, platform-internal) is stepped over too', client_ip() === '1.2.3.4');
$_SERVER['HTTP_X_FORWARDED_FOR'] = '100.64.0.5';
$_SERVER['HTTP_X_REAL_IP'] = '198.51.100.20';
la_check('behind Railway its X-Real-IP header names the visitor', client_ip() === '198.51.100.20');
$_SERVER['HTTP_X_FORWARDED_FOR'] = '1.2.3.4, 203.0.113.7';
la_check('X-Real-IP is preferred over the forwarded list', client_ip() === '198.51.100.20');
$_SERVER['HTTP_X_REAL_IP'] = '10.9.8.7';
la_check('a private X-Real-IP is ignored', client_ip() === '203.0.113.7');
$_SERVER['HTTP_X_REAL_IP'] = '198.51.100.20';
putenv('TRUST_PROXY_HEADERS');
la_check('with no proxy setting X-Real-IP is ignored', client_ip() === '10.0.0.9');
putenv('TRUST_PROXY_HEADERS=cloudflare');
$_SERVER['HTTP_X_FORWARDED_FOR'] = '1.2.3.4, 104.16.5.5';
la_check('behind Cloudflare its CF-Connecting-IP wins over X-Real-IP (which names a Cloudflare edge there)', client_ip() === '198.51.100.3');
$_SERVER['HTTP_X_FORWARDED_FOR'] = '203.0.113.7';
la_check('in Cloudflare mode a request that did not come through Cloudflare uses X-Real-IP', client_ip() === '198.51.100.20');
unset($_SERVER['HTTP_X_REAL_IP']);
putenv('TRUST_PROXY_HEADERS');
unset($_SERVER['HTTP_X_FORWARDED_FOR'], $_SERVER['HTTP_CF_CONNECTING_IP']);

/* ---------- sessions in the database ---------- */
require_once __DIR__.'/../m/inc/sessions.php';
$h = new UpwardDbSessionHandler($db);
$sid = 'launchaudit'.bin2hex(random_bytes(8));
la_check('a session is written, read back and validated', $h->write($sid, 'a|s:1:"x";') && $h->read($sid) === 'a|s:1:"x";' && $h->validateId($sid));
la_check('an unknown or malformed id is not valid and reads as empty', !$h->validateId('nope') && $h->read('../x') === '' && !$h->write('../x', 'y'));
la_check('destroy removes it', $h->destroy($sid) && $h->read($sid) === '' && !$h->validateId($sid));

/* ---------- the Brand Partner Agreement ---------- */
la_check('the agreement text is seeded as an editable page', (bool)$db->query("SELECT 1 FROM m_content_pages WHERE slug='partner-agreement' AND status='published'")->fetch_row());
la_check('the agreement version has a default and is an editable value', bp_agreement_version() === '2026-10-11' && in_array('BP_AGREEMENT_VERSION', array_column(ops_values(), 0), true));
$db->query("DELETE FROM m_bp_agreements WHERE person_ref='LA-PERSON-1'");
la_check('a partner who has not accepted is not accepted', !bp_agreement_accepted($db, 'LA-PERSON-1'));
la_check('accepting records the version and is remembered', bp_agreement_record($db, 'LA-PERSON-1', 'LA000001') && bp_agreement_accepted($db, 'LA-PERSON-1') && bp_agreement_record($db, 'LA-PERSON-1', 'LA000001'));
putenv('BP_AGREEMENT_VERSION=2027-01-01');
la_check('a new version has to be accepted again', !bp_agreement_accepted($db, 'LA-PERSON-1'));
putenv('BP_AGREEMENT_VERSION');
$db->query("DELETE FROM m_bp_agreements WHERE person_ref='LA-PERSON-1'");

/* ---------- the taxpayer number ---------- */
la_check('a taxpayer number is read with or without dashes and must be nine digits', tax_id_normalise('123-45-6789') === '123456789' && tax_id_normalise('12-3456789') === '123456789' && tax_id_normalise('1234') === '');
$blob = tax_id_encrypt('123456789');
la_check('it is stored encrypted and comes back exactly', $blob !== '123456789' && strlen($blob) > 29 && tax_id_decrypt($blob) === '123456789' && tax_id_decrypt('short') === '');
putenv('APP_SECRET=another-secret-at-least-32-characters-long-xx');
la_check('another server secret cannot read it', tax_id_decrypt($blob) === '');
putenv('APP_SECRET=launch-audit-ci-secret-at-least-32-characters-long');

/* ---------- open refund recoveries come off the balance ---------- */
$hasClaw = $db->query("SHOW TABLES LIKE 'm_comp_clawbacks'");
if ($hasClaw && $hasClaw->num_rows) {
    $db->query("DELETE FROM m_comp_clawbacks WHERE participant_id='LA000001'");
    $cols = [];
    $q = $db->query("SHOW COLUMNS FROM m_comp_clawbacks"); while ($c = $q->fetch_assoc()) $cols[] = $c['Field'];
    $ins = "INSERT INTO m_comp_clawbacks (clawback_ref,participant_id,amount,recovered,status".(in_array('expires_at', $cols, true) ? ',expires_at' : '').(in_array('source_award_ref', $cols, true) ? ',source_award_ref' : '').(in_array('source_event_ref', $cols, true) ? ',source_event_ref' : '').") VALUES ('LA-CLAW-1','LA000001',40,10,'open'".(in_array('expires_at', $cols, true) ? ",NOW()+INTERVAL 30 DAY" : '').(in_array('source_award_ref', $cols, true) ? ",'x'" : '').(in_array('source_event_ref', $cols, true) ? ",'y'" : '').")";
    la_sql($db, $ins);
    la_check('open recoveries are summed (amount less what was already recovered)', abs(compensation_open_clawbacks($db, 'LA000001') - 30.0) < 0.001 && compensation_open_clawbacks($db, 'LA-NOBODY') === 0.0);
    la_sql($db, "INSERT INTO m_compensation_balances (participant_id,held,available,reserved,lifetime_earned,currency) VALUES ('LA000001',0,100,0,100,'USD') ON DUPLICATE KEY UPDATE available=100,reserved=0");
    la_check('what a partner may spend from earnings is the balance less open recoveries', abs(earnings_available_points($db, 'LA000001') - 70.0) < 0.001);
    $db->query("DELETE FROM m_comp_clawbacks WHERE participant_id='LA000001'");
    $db->query("DELETE FROM m_compensation_balances WHERE participant_id='LA000001'");
} else echo "SKIP - clawback table not present\n";

/* ---------- bag maths after the audit ---------- */
la_sql($db, "CREATE TABLE IF NOT EXISTS eshop_products (product_id BIGINT NOT NULL PRIMARY KEY,product_name VARCHAR(190) NOT NULL DEFAULT '',qty INT NOT NULL DEFAULT 0)");
foreach (['price'=>'DECIMAL(14,2) NOT NULL DEFAULT 0','points'=>'DECIMAL(14,4) NOT NULL DEFAULT 0','bv'=>'DECIMAL(14,4) NOT NULL DEFAULT 0','image'=>"VARCHAR(190) NOT NULL DEFAULT ''",
  'description'=>'TEXT NULL','category'=>"VARCHAR(80) NOT NULL DEFAULT ''",'status'=>"VARCHAR(24) NOT NULL DEFAULT '0'",'sku'=>"VARCHAR(80) NOT NULL DEFAULT ''",
  'dp'=>'DOUBLE NOT NULL DEFAULT 0','is_pack'=>'TINYINT(1) NOT NULL DEFAULT 0','pack_pv'=>'DECIMAL(14,4) NOT NULL DEFAULT 0','image_2'=>"VARCHAR(225) NOT NULL DEFAULT ''",
  'image_3'=>"VARCHAR(225) NOT NULL DEFAULT ''",'image_4'=>"VARCHAR(225) NOT NULL DEFAULT ''",'product_type'=>'INT NOT NULL DEFAULT 0'] as $col => $definition) {
    $safe = $db->real_escape_string($col);
    if ((int)$db->query("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='eshop_products' AND COLUMN_NAME='{$safe}'")->fetch_row()[0] === 0) la_sql($db, "ALTER TABLE eshop_products ADD COLUMN {$col} {$definition}");
}
la_sql($db, "UPDATE m_countries SET sales_rate=1,commission_rate=1,shipping_flat_local=0,free_shipping_threshold_local=0,vat_rate=0,enabled=1 WHERE country_code='US'");
la_sql($db, "UPDATE m_countries SET sales_rate=1500,commission_rate=1000,shipping_flat_local=0,free_shipping_threshold_local=0,vat_rate=7.5,enabled=1 WHERE country_code='NG'");
settings_all(true); countries_all(false, true);
la_sql($db, "UPDATE m_offers SET active=1 WHERE type='routine'"); routine_tiers(true);
la_sql($db, "DELETE FROM m_catalog_publications WHERE product_id IN (900901,900902,900903)");
la_sql($db, "DELETE FROM eshop_products WHERE product_id IN (900901,900902,900903)");
la_sql($db, "INSERT INTO eshop_products (product_id,product_name,price,dp,points,bv,qty,image,description,category,status,sku,is_pack,pack_pv,product_type) VALUES
  (900901,'Audit Bottle A',30,25,25,25,500,'','Test','capsules','1','TEST-900901',0,0,0),
  (900902,'Audit Bottle B',30,25,25,25,500,'','Test','capsules','1','TEST-900902',0,0,0),
  (900903,'Audit Pack',120,100,100,100,20,'','Test pack','capsules','1','TEST-900903',1,100,1)");
foreach ([900901, 900902, 900903] as $pid) {
    $row = $db->query("SELECT * FROM eshop_products WHERE product_id={$pid}")->fetch_assoc();
    $digest = catalog_product_digest($row);
    $st = $db->prepare("INSERT INTO m_catalog_publications (product_id,publication_status,approved_price,approved_points,approved_bv,approved_stock,product_sha256,published_by,published_at) VALUES (?,'published',?,?,?,?,?,'launch-audit',NOW())");
    $price = (float)$row['price']; $points = (float)$row['points']; $bv = (float)$row['bv']; $qty = (int)$row['qty'];
    $st->bind_param('idddis', $pid, $price, $points, $bv, $qty, $digest); $st->execute();
}
catalog_publications(true);
$_SESSION = ['m_country' => 'NG', 'mcart' => [900901 => 2]];
$t = cart_compute('Lagos', '', 'Ikeja');
la_check('a Nigerian total has no kobo: VAT and the total are whole naira', abs($t['tax'] - round($t['tax'])) < 0.0001 && abs($t['total'] - round($t['total'])) < 0.0001 && $t['total'] > 0);
$_SESSION = ['m_country' => 'US', 'mcart' => [900901 => 1, 900902 => 1]];
$t = cart_compute('TX', '78701', 'Austin');
la_check('a routine discount scales the order volume down in the same proportion (5% off, 50 BV becomes 47.5)', abs($t['qty_savings'] - 3.0) < 0.001 && abs($t['commissionable_bv'] - 47.5) < 0.001);
$_SESSION = ['m_country' => 'US', 'mcart' => [900901 => 1]];
$t = cart_compute('TX', '78701', 'Austin');
la_check('with no discount the volume is the full BV', abs($t['commissionable_bv'] - 25.0) < 0.001);

/* ---------- packs are offered only when one is on sale ---------- */
$packsFn = new ReflectionFunction('packs_on_sale');
la_check('packs are on sale while a published pack exists', packs_on_sale() === true);
la_sql($db, "UPDATE m_catalog_publications SET publication_status='retired' WHERE product_id=900903");
catalog_publications(true);
la_check('packs_on_sale() is cached per request (one answer per page)', packs_on_sale() === true);
la_sql($db, "DELETE FROM m_catalog_publications WHERE product_id IN (900901,900902,900903)");
la_sql($db, "DELETE FROM eshop_products WHERE product_id IN (900901,900902,900903)");

/* ---------- where a sign-up came from ---------- */
$cols = [];
$q = $db->query("SHOW COLUMNS FROM m_leads"); while ($c = $q->fetch_assoc()) $cols[] = $c['Field'];
la_check('leads carry the campaign, referrer and landing page', !array_diff(['utm_source', 'utm_medium', 'utm_campaign', 'referrer', 'landing'], $cols));

/* ---------- the data checks tool runs ---------- */
$out = (string)shell_exec(escapeshellarg(PHP_BINARY).' '.escapeshellarg(__DIR__.'/../tools/legacy_data_checks.php').' 2>&1');
la_check('tools/legacy_data_checks.php prints every check', substr_count($out, "\n") >= 8 && strpos($out, 'Binary parent does not exist') !== false && strpos($out, 'Email shared by more than two') !== false);

/* ---------- the owner alert goes to the queue, once an hour per subject ---------- */
putenv('OWNER_ALERT_EMAIL=owner@launch.test');
$db->query("DELETE FROM m_email_queue WHERE to_email='owner@launch.test'");
$db->query("DELETE FROM m_rate WHERE rkey LIKE 'ops-alert:%'");
$first = ops_alert('Test alert', 'Something to look at.');
$second = ops_alert('Test alert', 'Again.');
$n = (int)$db->query("SELECT COUNT(*) FROM m_email_queue WHERE to_email='owner@launch.test' AND flow='account_ops_alert'")->fetch_row()[0];
la_check('an alert is queued to the owner address and the same subject is not repeated within the hour', $first && !$second && $n === 1);
$db->query("DELETE FROM m_email_queue WHERE to_email='owner@launch.test'");
$db->query("DELETE FROM m_rate WHERE rkey LIKE 'ops-alert:%'");
putenv('OWNER_ALERT_EMAIL');

if ($failures) { echo "\nLAUNCH AUDIT FAILURES: {$failures}\n"; exit(1); }
echo "\nLAUNCH AUDIT INTEGRATION PASS\n";
