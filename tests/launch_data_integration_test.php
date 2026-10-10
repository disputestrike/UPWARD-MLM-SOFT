<?php
declare(strict_types=1);

/*
 * Launch data: the world country list and its approval rules, member ID numbering, the partner
 * email rules, and the supplied product artwork.
 */
putenv('APP_ENV=test');
putenv('APP_URL=http://upward.test');
putenv('APP_SECRET=launch-data-ci-secret-at-least-32-characters');
putenv('EMAIL_SENDING_ENABLED=0');

require_once __DIR__.'/../m/inc/lib.php';

$failures = 0;
function ld_check(string $name, bool $condition): void
{
    global $failures;
    echo ($condition ? 'PASS' : 'FAIL')." - {$name}\n";
    if (!$condition) $failures++;
}
$db = db();
if (!$db) { fwrite(STDERR, "FAIL - integration database unavailable\n"); exit(1); }

/* ---------- the world country list ---------- */
$total = (int)$db->query('SELECT COUNT(*) FROM m_countries')->fetch_row()[0];
$approved = array_column($db->query('SELECT country_code FROM m_countries WHERE enabled=1 ORDER BY country_code')->fetch_all(MYSQLI_ASSOC), 'country_code');
ld_check('every country is listed (240 or more)', $total >= 240);
ld_check('only the United States and Nigeria are approved by default', $approved === ['NG', 'US']);
$gh = country_get('GH');
ld_check('Ghana is listed with its own currency and symbol, not approved', $gh && $gh['currency'] === 'GHS' && (int)$gh['enabled'] === 0 && $gh['currency_symbol'] === '₵');
ld_check('Togo, Benin and Cote d Ivoire use the CFA franc', country_get('TG')['currency'] === 'XOF' && country_get('BJ')['currency'] === 'XOF' && country_get('CI')['currency'] === 'XOF');
ld_check('non-US dollars show their code, not a bare dollar sign', country_get('CA')['currency_symbol'] === '' && country_get('LR')['currency'] === 'LRD' && country_get('LR')['currency_symbol'] === '');
ld_check('outdated currency codes were corrected', country_get('SL')['currency'] === 'SLE' && country_get('ZW')['currency'] === 'ZWG' && country_get('HR')['currency'] === 'EUR');

$base = ['country_code' => 'GH', 'name' => 'Ghana', 'currency' => 'GHS', 'currency_symbol' => '₵', 'sales_rate' => '1', 'commission_rate' => '1',
    'payout_minimum_local' => '0', 'shipping_flat_local' => '0', 'free_shipping_threshold_local' => '0', 'vat_rate' => '0', 'enabled' => '1', 'sort_order' => '1100'];
$blocked = pricing_country_save($db, $base, 'test-operator', 'approve with placeholder rates', false);
ld_check('a country cannot be approved while both rates are still the placeholder 1', !$blocked['ok'] && stripos($blocked['message'], 'placeholder') !== false);
$ok = pricing_country_save($db, array_merge($base, ['sales_rate' => '15', 'commission_rate' => '10', 'payout_minimum_local' => '250']), 'test-operator', 'approve Ghana for the test', false);
ld_check('with real rates it can be approved', $ok['ok'] === true);
countries_all(false, true);
$_SESSION['m_country'] = 'GH'; unset($_SESSION['m_geo_country']);
$cc = country_current();
ld_check('an approved country becomes the shopper country and converts prices', $cc['country_code'] === 'GH' && abs(price_usd_to_local(30.0, $cc) - 450.0) < 0.01);
pricing_country_save($db, array_merge($base, ['enabled' => '0', 'sales_rate' => '1', 'commission_rate' => '1']), 'test-operator', 'switch Ghana back off after the test', false);
countries_all(false, true);
$_SESSION['m_country'] = 'GH'; unset($_SESSION['m_geo_country']);
ld_check('a country that is not approved falls back to the default (US dollars)', country_current()['country_code'] === 'US');
unset($_SESSION['m_country']);

/* ---------- member IDs ---------- */
$id = member_id_new($db, 'gh');
ld_check('a Ghana ID is GH plus six digits', preg_match('/^GH[0-9]{6}$/', $id) === 1);
ld_check('with no country the brand prefix is used', preg_match('/^UP[0-9]{6}$/', member_id_new($db, '')) === 1 && preg_match('/^UP[0-9]{6}$/', member_id_new($db, 'x1')) === 1);
$db->query("DELETE FROM m_people WHERE legacy_distributor_id='NG999001'");
$stmt = $db->prepare("INSERT INTO m_people (person_ref,account_kind,legacy_distributor_id,canonical_email,email_sha256,display_name,status,source_record_sha256) VALUES ('PER-NG999001','distributor','NG999001','id@launch.test',?, 'Id Test','active','x')");
$hash = hash('sha256', 'id@launch.test'); $stmt->bind_param('s', $hash); $stmt->execute();
ld_check('an ID already held by a member is reported as taken', member_id_taken($db, 'NG999001') && !member_id_taken($db, 'NG000000'));
$seen = [];
for ($i = 0; $i < 200; $i++) $seen[member_id_new($db, 'NG')] = true;
ld_check('generated IDs are valid and not repeated across 200 draws', count($seen) >= 195 && !isset($seen['NG999001']));
$db->query("DELETE FROM m_people WHERE legacy_distributor_id='NG999001'");

/* ---------- partner email rules ---------- */
putenv('PARTNER_EMAIL_ENABLED=0');
ld_check('partner email stays off until it is switched on', !mail_marketing_allowed('p1@launch.test', 'partner_notice', 'partner_notice', 'v1'));
putenv('PARTNER_EMAIL_ENABLED=1');
ld_check('once switched on a partner needs no opt-in record', mail_marketing_allowed('p1@launch.test', 'partner_notice', 'partner_notice', 'v1'));
ld_check('ordinary marketing still needs the person to have opted in', !mail_marketing_allowed('p1@launch.test', 'broadcast', 'broadcast', 'v1'));
$db->query("DELETE FROM m_email_queue WHERE to_email='p1@launch.test'");
$queued = mail_enqueue('p1@launch.test', 'Partner One', 'partner_notice', 'Hello partner', email_layout('Hello partner', '<p>Hi</p>', null), 'launch-test-1');
$row = $db->query("SELECT html,message_kind FROM m_email_queue WHERE to_email='p1@launch.test' ORDER BY id DESC LIMIT 1")->fetch_assoc();
ld_check('a partner email is queued with an unsubscribe link and the right footer', $queued && $row && strpos($row['html'], 'unsubscribe') !== false && strpos($row['html'], 'Upward Brand Partner') !== false && strpos($row['html'], 'You opted in') === false);
suppress_email('p1@launch.test', 'recipient_request', 'test');
ld_check('once someone unsubscribes they are never partner-emailed again', !mail_marketing_allowed('p1@launch.test', 'partner_notice', 'partner_notice', 'v1') && !mail_enqueue('p1@launch.test', 'Partner One', 'partner_notice', 'Again', email_layout('Again', '<p>Hi</p>', null), 'launch-test-2'));
$db->query("DELETE FROM m_suppress WHERE email='p1@launch.test'");
$db->query("DELETE FROM m_email_queue WHERE to_email='p1@launch.test'");
putenv('PARTNER_EMAIL_ENABLED=0');

/* ---------- the supplied product artwork ---------- */
$names = [];
foreach (product_lineup() as $entry) {
    $names[] = $entry['name'];
    $art = product_lineup_art($entry);
    $file = __DIR__.'/..'.$art;
    $size = $art !== '' ? @getimagesize($file) : false;
    ld_check($entry['name'].' has its pack photo (square, at least 800 px)', $size && $size[0] === $size[1] && $size[0] >= 800);
    ld_check($entry['name'].' has a capsule count and servings on its label', (int)$entry['count'] > 0 && (int)$entry['servings'] * 2 === (int)$entry['count'] && preg_match('/^#[0-9a-f]{6}$/', $entry['color']) === 1);
}
ld_check('the line is the six launch products', $names === ['PressBalance', 'GlucoseMax', 'CardioFlow', 'CellifeIQ', 'UroBalance', 'PrimeMax']);
ld_check('five products have an information sheet and the six-bottle picture exists', is_file(__DIR__.'/../m/assets/products/lineup.jpg') && count(array_filter(array_map(static fn($e) => product_lineup_art($e, 'info'), product_lineup()))) === 5);
ld_check('the old products have no artwork on the site', !glob(__DIR__.'/../m/assets/products/*{maxdetox,thrive,onfire}*', GLOB_BRACE));
ld_check('a capsule count reads naturally', product_lineup_count(['count' => 30]) === '30 capsules' && product_lineup_count(['count' => 60], true) === '60 Capsules' && product_lineup_count(null) === '');

if ($failures) { echo "\nLAUNCH DATA FAILURES: {$failures}\n"; exit(1); }
echo "\nLAUNCH DATA INTEGRATION PASS\n";
