<?php
declare(strict_types=1);

/*
 * MLM only where the owner switches it on (owner, 2026-10-19: "only in Nigeria we're going to use MLM... on the website
 * there is no MLM"). The United States and every other country buy retail:
 *  - a sale in a country without the Brand Partner program earns no PV and no commission, whoever's link it came through;
 *  - the public site shows the program (join links, income disclosure, Business Center sign-in) only to visitors in a
 *    program country, or a signed-in partner from one;
 *  - nobody enrolls into, or from, a country without the program.
 */
putenv('APP_ENV=test');
require_once __DIR__.'/../m/inc/lib.php';
require_once __DIR__.'/../m/inc/compensation.php';
mysqli_report(MYSQLI_REPORT_OFF);
$db = db();
if (!$db) { fwrite(STDERR, "FAIL - integration database unavailable\n"); exit(1); }
$failures = 0;
function cp(string $name, bool $ok, string $detail = ''): void { global $failures; echo ($ok ? 'PASS' : 'FAIL').' - '.$name.($ok || $detail === '' ? '' : ' ['.$detail.']')."\n"; if (!$ok) $failures++; }

/* the switch: Nigeria on, the US open for retail only (restored at the end) */
$saved = [];
foreach (['NG', 'US'] as $code) { $r = $db->query("SELECT enabled,brand_partner_program FROM m_countries WHERE country_code='{$code}'"); $saved[$code] = $r ? $r->fetch_assoc() : null; }
cp('the migration added the per-country Brand Partner switch', $saved['NG'] !== null && array_key_exists('brand_partner_program', $saved['NG']));
$db->query("UPDATE m_countries SET enabled=1,brand_partner_program=1 WHERE country_code='NG'");
$db->query("UPDATE m_countries SET enabled=1,brand_partner_program=0 WHERE country_code='US'");
countries_all(false, true);
cp('Nigeria runs the program; the US is retail only', country_mlm('NG') && !country_mlm('US'));
cp('an unknown country does not run it', !country_mlm('ZZ') && !country_mlm(''));

/* the money rule */
$refs = ['NG' => 'UP-CP-NG-'.bin2hex(random_bytes(3)), 'US' => 'UP-CP-US-'.bin2hex(random_bytes(3))];
foreach ($refs as $cc => $ref) {
    $db->query("INSERT INTO m_orders (ref,email,status,payment_status,payment_provider,currency,country_code,commissionable_subtotal,commissionable_bv,paid_at,user_id,compensation_sponsor_id)
        VALUES ('{$ref}','cp-{$cc}@example.test','paid','captured','bank_transfer','".($cc === 'NG' ? 'NGN' : 'USD')."','{$cc}',75,75,NOW(),'CP-BUYER-{$cc}','CP-SPONSOR')");
    $db->begin_transaction(); compensation_capture_order_tx($db, $ref); $db->commit();
}
$event = static function (string $ref) use ($db): array { return $db->query("SELECT commissionable_sales,commissionable_bv FROM m_compensation_events WHERE order_ref='{$ref}' AND event_type='product_sale'")->fetch_assoc() ?: []; };
$ng = $event($refs['NG']); $us = $event($refs['US']);
cp('a paid order in Nigeria carries its PV into the commission engine', (float)($ng['commissionable_bv'] ?? 0) === 75.0, json_encode($ng));
cp('a paid order in the US carries no PV and no sales for commission, even through a partner\'s link', $us !== [] && (float)$us['commissionable_bv'] === 0.0 && (float)$us['commissionable_sales'] === 0.0, json_encode($us));
$order = $db->query("SELECT commissionable_bv FROM m_orders WHERE ref='{$refs['US']}'")->fetch_assoc();
cp('the order itself keeps its own record unchanged', (float)$order['commissionable_bv'] === 75.0);
foreach ($refs as $ref) { $db->query("DELETE FROM m_compensation_events WHERE order_ref='{$ref}'"); $db->query("DELETE FROM m_orders WHERE ref='{$ref}'"); }

/* what the public site shows */
$_SESSION = [];
$_SESSION['m_country'] = 'US';
cp('a US visitor sees no Brand Partner program', !mlm_shown());
$_SESSION['m_country'] = 'NG';
cp('a visitor in Nigeria does', mlm_shown());
$_SESSION = ['m_geo_country' => ''];
cp('a visitor whose country is unknown sees the default (retail) site', mlm_shown() === country_mlm((string)country_default()['country_code']));
$_SESSION = [];
$footer = (string)file_get_contents(__DIR__.'/../m/inc/footer.php');
$home = (string)file_get_contents(__DIR__.'/../m/index.php');
$page = (string)file_get_contents(__DIR__.'/../m/brand-partners.php');
cp('the footer, home page and Brand Partner page follow the switch', substr_count($footer, 'mlm_shown()') >= 2 && str_contains($home, "mlm_shown()): ?><a class=\"sd-link\" href=\"/m/brand-partners.php\"")
    && str_contains($page, "if (!mlm_shown()) {") && !str_contains((string)file_get_contents(__DIR__.'/../m/sitemap.php'), "\$static[] = '/m/brand-partners.php'"));

/* enrolment */
$bo = (string)file_get_contents(__DIR__.'/../m/inc/backoffice.php');
cp('a partner cannot enroll someone into, or from, a country without the program', str_contains($bo, "if (\$home !== '' && !country_mlm(\$home))") && str_contains($bo, "if (!country_mlm((string)\$clean['country_code']))"));
cp('the office cannot add a Brand Partner in a retail-only country', str_contains((string)file_get_contents(__DIR__.'/../m/admin/distributor-entry.php'), '!country_mlm($form[\'country_code\'])'));
cp('the switch is saved from Admin > Countries', str_contains((string)file_get_contents(__DIR__.'/../m/inc/pricing.php'), "\$values['brand_partner_program'] = !empty(\$input['brand_partner_program']) ? 1 : 0;")
    && str_contains((string)file_get_contents(__DIR__.'/../m/admin/countries.php'), 'name="brand_partner_program"'));

foreach ($saved as $code => $row) if ($row) $db->query("UPDATE m_countries SET enabled=".(int)$row['enabled'].",brand_partner_program=".(int)$row['brand_partner_program']." WHERE country_code='{$code}'");
countries_all(false, true);
echo $failures === 0 ? "\nCOUNTRY PROGRAM PASS\n" : "\n{$failures} COUNTRY PROGRAM FAILURE(S)\n";
exit($failures === 0 ? 0 : 1);
