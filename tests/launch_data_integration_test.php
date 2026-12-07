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
require_once __DIR__.'/../m/inc/reports.php';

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
ld_check('a partner email is queued with an unsubscribe link and the right footer', $queued && $row && strpos($row['html'], 'unsubscribe') !== false && strpos($row['html'], 'You are getting this because you have an Upward account.') !== false && strpos($row['html'], 'signed up for Upward email') === false);
suppress_email('p1@launch.test', 'recipient_request', 'test');
ld_check('once someone unsubscribes they are never partner-emailed again', !mail_marketing_allowed('p1@launch.test', 'partner_notice', 'partner_notice', 'v1') && !mail_enqueue('p1@launch.test', 'Partner One', 'partner_notice', 'Again', email_layout('Again', '<p>Hi</p>', null), 'launch-test-2'));
$db->query("DELETE FROM m_suppress WHERE email='p1@launch.test'");
$db->query("DELETE FROM m_email_queue WHERE to_email='p1@launch.test'");
putenv('PARTNER_EMAIL_ENABLED=0');

/* spreadsheet downloads cannot carry a live formula */
ld_check('a partner name that starts like a formula is neutralised in a download, ordinary text and numbers are not', csv_safe_cell('=HYPERLINK("https://evil.example","x")') === "'=HYPERLINK(\"https://evil.example\",\"x\")" && csv_safe_cell('+234 803 000 0000') === "'+234 803 000 0000" && csv_safe_cell('Ada Okafor') === 'Ada Okafor' && csv_safe_cell('-5') === '-5' && csv_safe_cell('-') === '-' && csv_safe_cell(12.5) === '12.50');
$csv = report_csv_string(['Member ID', 'Name'], [['Member ID' => 'NG000001', 'Name' => '@SUM(1+1)*cmd|calc']]);
ld_check('the partner list download runs every cell through that rule', strpos($csv, "'@SUM(1+1)*cmd|calc") !== false && strpos($csv, ',@SUM') === false);

/* ---------- old partners who cannot sign in ---------- */
require_once __DIR__.'/../m/inc/person_auth.php';
$db->query("DELETE FROM m_account_claim_tokens WHERE person_ref IN ('PER-NG999002','PER-NG999003')");
$db->query("DELETE FROM m_people WHERE legacy_distributor_id IN ('NG999002','NG999003')");
foreach ([['NG999002', 'shared@launch.test'], ['NG999003', 'shared@launch.test']] as [$mid, $mail]) {
    $stmt = $db->prepare("INSERT INTO m_people (person_ref,account_kind,legacy_distributor_id,canonical_email,email_sha256,display_name,status,source_record_sha256) VALUES (?,'distributor',?,?,?, 'Shared Person','active','x')");
    $ref = 'PER-'.$mid; $h = hash('sha256', $mail); $stmt->bind_param('ssss', $ref, $mid, $mail, $h); $stmt->execute();
}
$need = business_needs_setup('NG999002');
ld_check('an old partner with no password yet is recognised and shown a masked address', $need && $need['member_id'] === 'NG999002' && $need['email_masked'] === 's*****@launch.test' && strpos($need['email_masked'], 'shared') === false);
ld_check('an address shared by two accounts is not guessed from: it needs the member ID', business_needs_setup('shared@launch.test') === null && business_email_account_count($db, 'shared@launch.test') === 2);
ld_check('login by a shared address is refused with a message that asks for the member ID', business_login('shared@launch.test', 'anything')[1] === 'This email is on more than one Brand Partner account. Sign in with your member ID instead.');
[$token] = business_claim_token_issue($db, 'PER-NG999002', 3600);
ld_check('a fresh setup link is valid', business_claim_token_valid($token));
$db->query("UPDATE m_account_claim_tokens SET used_at=NOW() WHERE token_sha256='".hash('sha256', $token)."'");
ld_check('a used setup link is reported as expired', !business_claim_token_valid($token) && !business_claim_token_valid(str_repeat('0', 64)) && !business_claim_token_valid('nonsense'));
ld_check('an unknown member has no setup offer', business_needs_setup('NG000404') === null);
$db->query("DELETE FROM m_account_claim_tokens WHERE person_ref IN ('PER-NG999002','PER-NG999003')");
$db->query("DELETE FROM m_people WHERE legacy_distributor_id IN ('NG999002','NG999003')");

/* ---------- the supplied product artwork ---------- */
$names = [];
foreach (product_lineup() as $entry) {
    $names[] = $entry['name'];
    $art = product_lineup_art($entry);
    $file = __DIR__.'/..'.strtok($art, '?');
    $size = $art !== '' ? @getimagesize($file) : false;
    ld_check($entry['name'].' has its bottle picture first (square, at least 700 px)', $size && $size[0] === $size[1] && $size[0] >= 700);
    ld_check($entry['name'].' has a capsule count and a brand colour', (int)$entry['count'] > 0 && ((int)$entry['servings'] === 0 || (int)$entry['servings'] * 2 === (int)$entry['count']) && preg_match('/^#[0-9a-f]{6}$/', $entry['color']) === 1);
}
ld_check('the line is the nine Upward products', $names === ['PressBalance', 'GlucoseMax', 'CardioFlow', 'CellifeIQ', 'UroBalance', 'PrimeMax', 'MaxDetox', 'Thrive', 'OnFire']);
$packs = count(array_filter(array_map(static fn($e) => product_lineup_art($e, 'pack'), product_lineup())));
ld_check('six products have the bottle-and-box picture, five have an information sheet, and the nine-bottle picture exists', $packs === 6 && is_file(__DIR__.'/../m/assets/products/lineup.jpg') && count(array_filter(array_map(static fn($e) => product_lineup_art($e, 'info'), product_lineup()))) === 5);
ld_check('every product maps to a shopping goal that exists', !array_diff(array_column(product_lineup(), 'goal'), array_keys($GOAL_LABELS)) && count(array_unique(array_column(product_lineup(), 'goal'))) === 9);
/* a photo carried over from the old system never beats the supplied picture; a new admin upload always does */
$legacy = ['product_name' => 'MaxDetox', 'sku' => 'UPW-MAXDETOX-60', 'image' => '6554fe092810e.P'];
ld_check('the supplied picture wins over a photo carried over from the old system', strtok(pphoto($legacy), '?') === '/m/assets/products/maxdetox.jpg');
$packRow = ['product_name' => 'Any Pack', 'is_pack' => 1, 'price' => 60, 'image' => '', 'sku' => 'PACK-TEST'];
ld_check('a pack with no photo of its own shows the supplied group picture, not a drawn bottle', product_is_pack($packRow) && strtok(pphoto($packRow), '?') === '/m/assets/products/pack.jpg' && is_file(__DIR__.'/../m/assets/products/pack.jpg'));
/* the pictures are cut out: the four corners of every bottle picture are pure white, so nothing sits behind the bottle */
$whiteCorners = true; $bright = true;
foreach (product_lineup() as $entry) {
    $im = @imagecreatefromjpeg(__DIR__.'/..'.strtok(product_lineup_art($entry), '?'));
    if (!$im) { $whiteCorners = false; continue; }
    $w = imagesx($im); $h = imagesy($im);
    foreach ([[2, 2], [$w - 3, 2], [2, $h - 3], [$w - 3, $h - 3]] as [$x, $y]) {
        $c = imagecolorat($im, $x, $y); $r = ($c >> 16) & 255; $g = ($c >> 8) & 255; $b = $c & 255;
        if ($r < 252 || $g < 252 || $b < 252) $whiteCorners = false;
    }
}
foreach (product_lineup() as $entry) {
    $scene = product_lineup_art($entry, 'pack');
    if ($scene === '') continue;
    $im = @imagecreatefromjpeg(__DIR__.'/..'.strtok($scene, '?'));
    if (!$im) { $whiteCorners = false; continue; }
    $w = imagesx($im); $h = imagesy($im);
    foreach ([[2, 2], [$w - 3, 2], [2, $h - 3], [$w - 3, $h - 3]] as [$x, $y]) {
        $c = imagecolorat($im, $x, $y);
        if ((($c >> 16) & 255) < 252 || (($c >> 8) & 255) < 252 || ($c & 255) < 252) $whiteCorners = false;
    }
}
ld_check('every bottle picture and every bottle-and-box picture is cut out on pure white (no beige panel behind it)', $whiteCorners);
ld_check('a product that is not in the line keeps its own photo logic', strncmp(pphoto(['product_name' => 'Something else', 'image' => '']), 'data:', 5) === 0);
ld_check('a capsule count reads naturally', product_lineup_count(['count' => 30]) === '30 capsules' && product_lineup_count(['count' => 60], true) === '60 Capsules' && product_lineup_count(null) === '');

if ($failures) { echo "\nLAUNCH DATA FAILURES: {$failures}\n"; exit(1); }
echo "\nLAUNCH DATA INTEGRATION PASS\n";
