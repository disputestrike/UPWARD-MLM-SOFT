<?php
declare(strict_types=1);

/*
 * Security review of 2026-12-03, one check (or more) per confirmed finding, against a real MySQL:
 *   1. data printed inside <script> blocks cannot end the block (landing page, blog, learn, product, breadcrumbs);
 *   2. the "program only" markers cannot be used to smuggle event handlers into a public page;
 *   3. only the admin role changes a Brand Partner's email, and the old address is told;
 *   4. the payment-proof page matches orders by email only once the account has verified that email;
 *   5. Google Analytics and the Meta Pixel never load on a page whose address carries a token;
 *   6. earnings spent on a whole order are checked against held-back amounts under the balance lock;
 *   7. the old-password cleanup reaches every old table, not only the people tables;
 *   8. an unpaid referral claim on an email lapses after the referral window.
 * (CF-Connecting-IP is checked in tests/launch_audit_integration_test.php.)
 */
putenv('APP_ENV=test');
putenv('APP_URL=http://upward.test');
putenv('APP_SECRET=security-review-ci-secret-at-least-32-characters');
require_once __DIR__.'/../m/inc/lib.php';
require_once __DIR__.'/../m/inc/content.php';
require_once __DIR__.'/../m/inc/facts.php';
require_once __DIR__.'/../m/inc/legacy_preservation.php';

$db = db();
if (!$db) { fwrite(STDERR, "FAIL - integration database unavailable\n"); exit(1); }
$failures = 0;
function sr_check(string $name, bool $condition, string $detail = ''): void { global $failures; echo ($condition ? 'PASS' : 'FAIL')." - {$name}".(!$condition && $detail !== '' ? " [{$detail}]" : '')."\n"; if (!$condition) $failures++; }
function sr_sql(mysqli $db, string $sql): void { if (!$db->query($sql)) throw new RuntimeException('fixture failed: '.$db->error.' :: '.$sql); }
$src = static fn(string $f): string => (string)file_get_contents(__DIR__.'/../'.$f);

/* ---------- 1. a value printed into a script block cannot close it ---------- */
$crumbs = breadcrumb_ld(['Home' => '/m/index.php', '</script><script>alert(1)</script>' => '/m/blog.php']);
sr_check('breadcrumb structured data escapes a title that tries to close the script block', substr_count($crumbs, '</script>') === 1 && strpos($crumbs, '<script>alert') === false, $crumbs);
foreach (['m/blog.php' => 'json_encode($ld, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG', 'm/learn.php' => 'json_encode($ldFaq, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG', 'm/product.php' => 'json_encode($__ld, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG', 'm/l.php' => 'JSON_UNESCAPED_SLASHES | JSON_HEX_TAG'] as $file => $needle) {
    sr_check($file.' escapes < and > in the data it prints into a script block', strpos($src($file), $needle) !== false);
}
$landing = $src('m/l.php');
sr_check('the landing page keeps only plain words from campaign tags', strpos($landing, "preg_replace('~[^\\w .,\\-/+|@:]~u', '', (string)(\$_GET[\$k] ?? ''))") !== false);
$unsafe = [];
foreach (glob(__DIR__.'/../m/{,inc/,admin/}*.php', GLOB_BRACE) ?: [] as $file) {
    foreach (file($file) as $n => $line) {
        if (strpos($line, 'json_encode(') !== false && strpos($line, 'JSON_UNESCAPED_SLASHES') !== false && strpos($line, 'JSON_HEX_TAG') === false
            && preg_match('~<script|\?>\s*\)|upwTrack|upwEvent~', $line)) $unsafe[] = basename($file).':'.($n + 1);
    }
}
sr_check('no page prints unescaped-slash JSON into a script block without escaping < and >', !$unsafe, implode(', ', $unsafe));

/* ---------- 2. program markers cannot smuggle markup ---------- */
$attack = '<p><a href="/a" title="{{program_only}}">t</a> {{/program_only}}</p><p><a href="/x/autofocus/onfocus=alert(document.domain)//">x</a></p>';
$stored = content_body_from_input($attack);
$_SERVER['SCRIPT_NAME'] = '/m/page.php';
$rendered = content_render($stored);
sr_check('a marker hidden in an attribute is dropped when the page is saved', strpos($stored, 'title="{{program_only}}"') === false);
sr_check('removing program-only text can never leave an event handler in a public page', !preg_match('~<a[^>]*\son\w+=~i', $rendered) && stripos($rendered, ' autofocus') === false, $rendered);
$plain = content_render(content_body_from_input("<p>Kept.</p>\n{{program_only}}\n<p>Program text.</p>\n{{/program_only}}\n<p>Also kept.</p>"));
sr_check('ordinary program-only text still renders as before', strpos($plain, 'Kept.') !== false && strpos($plain, 'Also kept.') !== false);

/* ---------- 3. a partner's email: admin only, old address told ---------- */
$memberPage = $src('m/admin/member.php');
sr_check('support cannot change a Brand Partner email (admin role only)', strpos($memberPage, "if (!members_can([]) && strtolower(trim(\$input['canonical_email'])) !== strtolower((string)\$member['canonical_email']))") !== false);
sr_check('the old address is told when a partner email changes', strpos($src('m/inc/members.php'), "'The email on your Upward account was changed'") !== false);

/* ---------- 4. payment proof by verified email only ---------- */
$proof = $src('m/payment-proof.php');
sr_check('the payment-proof page matches orders by email only when the email is verified', strpos($proof, "customer_email_verified(\$email)) ? \$email : ''") !== false && strpos($proof, "(user_id=? OR (?<>'' AND LOWER(email)=?))") !== false);

/* ---------- 5. no analytics on pages with tokens ---------- */
putenv('GA4_ID=G-TEST123'); putenv('META_PIXEL_ID=123456');
$_COOKIE['upw_consent'] = 'accepted';
$analytics = static function (string $script, array $get = []): string { $_SERVER['SCRIPT_NAME'] = $script; $_GET = $get; ob_start(); include __DIR__.'/../m/inc/analytics.php'; return (string)ob_get_clean(); };
sr_check('the reset page (token in the address) loads neither Google Analytics nor the Meta Pixel', strpos($analytics('/m/reset.php', ['t' => 'abc']), 'googletagmanager') === false && strpos($analytics('/m/reset.php', ['t' => 'abc']), "fbq('init'") === false);
sr_check('nor the account set-up, pay or proof pages', strpos($analytics('/m/business-claim.php', ['t' => 'abc']).$analytics('/m/business-pay.php').$analytics('/m/payment-proof.php').$analytics('/m/order.php'), 'googletagmanager') === false);
sr_check('ordinary pages and the thank-you page still load them after consent', strpos($analytics('/m/index.php'), 'googletagmanager') !== false && strpos($analytics('/m/thankyou.php', ['ref' => 'UP-12345678']), 'googletagmanager') !== false);
putenv('GA4_ID'); putenv('META_PIXEL_ID'); unset($_COOKIE['upw_consent']); $_GET = [];

/* ---------- 6. earnings: every spend checks held-back amounts under the lock ---------- */
$payments = $src('m/inc/payments.php');
$fullPay = substr($payments, (int)strpos($payments, 'function earnings_pay_order_in_full'), 6000);
sr_check('paying a whole order from earnings checks held-back amounts under the balance lock', strpos($payments, 'function earnings_assert_covered_tx') !== false && strpos($fullPay, 'earnings_assert_covered_tx($db, $participant, $points);') !== false);
sr_check('a stale balance shows the plain "balance changed" message at checkout', strpos($src('m/checkout.php'), "'earnings_quote_stale'=>'Your earnings balance changed.") !== false);

/* ---------- 7. old passwords in every old table ---------- */
sr_sql($db, 'DROP TABLE IF EXISTS sr_old_admin');
sr_sql($db, "CREATE TABLE sr_old_admin (id INT PRIMARY KEY, username VARCHAR(60) NOT NULL DEFAULT '', password VARCHAR(120) NOT NULL DEFAULT '', transaction_pwd VARCHAR(120) NOT NULL DEFAULT '', ts TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP)");
sr_sql($db, "INSERT INTO sr_old_admin (id,username,password,transaction_pwd,ts) VALUES (1,'old-admin','plain-old-password','plain-old-pin','2026-04-24 09:00:00')");
$blanked = legacy_blank_old_secrets($db);
$row = $db->query('SELECT password,transaction_pwd,ts FROM sr_old_admin WHERE id=1')->fetch_assoc();
sr_check('an old admin table (not one of the people tables) loses its plaintext password and PIN', $row['password'] === '' && $row['transaction_pwd'] === '' && ($blanked['sr_old_admin.password'] ?? 0) === 1, json_encode($blanked));
sr_check('and keeps its own timestamp', $row['ts'] === '2026-04-24 09:00:00');
sr_check('the new site\'s own tables are never touched', !array_filter(array_keys($blanked), static fn($k) => str_starts_with($k, 'm_')));
sr_sql($db, 'DROP TABLE IF EXISTS sr_old_admin');

/* ---------- 8. an unpaid referral claim lapses ---------- */
sr_sql($db, "DELETE FROM m_customer_sponsors WHERE email IN ('lapsed@security.test','fresh@security.test')");
sr_sql($db, "INSERT INTO m_customer_sponsors (email,user_id,sponsor_member_id,source,first_touch_at) VALUES ('lapsed@security.test','','SR-OLD','referral_link',NOW() - INTERVAL 45 DAY),('fresh@security.test','','SR-NEW','referral_link',NOW() - INTERVAL 2 DAY)");
sr_check('a claim that never led to a paid order is no owner after the referral window', customer_sponsor_record('lapsed@security.test') === null);
sr_check('a recent claim still is', (string)(customer_sponsor_record('fresh@security.test')['sponsor_member_id'] ?? '') === 'SR-NEW');
sr_sql($db, "UPDATE m_customer_sponsors SET locked_at=NOW() - INTERVAL 40 DAY, locked_order_ref='UP-SRLOCK01' WHERE email='lapsed@security.test'");
sr_check('a claim locked by a paid order never lapses', (string)(customer_sponsor_record('lapsed@security.test')['sponsor_member_id'] ?? '') === 'SR-OLD');
sr_sql($db, "DELETE FROM m_customer_sponsors WHERE email IN ('lapsed@security.test','fresh@security.test')");

/* ---------- 9. a commission rate change where the program runs needs a second person ---------- */
sr_sql($db, "DELETE FROM m_countries WHERE country_code='XQ'");
sr_sql($db, "DELETE FROM m_settings WHERE setting_key='pricing.pending_commission.xq'");
countries_all(false, true); settings_all(true);
$xq = ['country_code' => 'XQ', 'name' => 'Rateland', 'currency' => 'XQD', 'currency_symbol' => 'Q', 'sales_rate' => '10', 'commission_rate' => '8', 'payout_minimum_local' => '0',
    'shipping_flat_local' => '0', 'free_shipping_threshold_local' => '0', 'vat_rate' => '0', 'brand_partner_program' => '1', 'sort_order' => '9000'];
$made = pricing_country_save($db, $xq, 'sr-maker', 'security test country', true);
$asked = pricing_country_save($db, array_merge($xq, ['commission_rate' => '8000']), 'sr-maker', 'raise the rate', false);
sr_check('a new commission rate in a program country waits instead of applying', $made['ok'] && $asked['ok'] && abs((float)(countries_all(false, true)['XQ']['commission_rate'] ?? 0) - 8) < 0.001 && (float)(pricing_commission_rate_pending('XQ')['rate'] ?? 0) === 8000.0, json_encode([$made, $asked]));
$self = pricing_commission_rate_decide($db, 'XQ', 'sr-maker', true);
sr_check('the person who asked cannot approve it', !$self['ok'] && abs((float)countries_all(false, true)['XQ']['commission_rate'] - 8) < 0.001);
$other = pricing_commission_rate_decide($db, 'XQ', 'sr-checker', true);
sr_check('a second person approves it and only then it applies', $other['ok'] && abs((float)countries_all(false, true)['XQ']['commission_rate'] - 8000) < 0.001 && pricing_commission_rate_pending('XQ') === null, json_encode($other));
pricing_country_save($db, array_merge($xq, ['commission_rate' => '5']), 'sr-maker', 'lower it', false);
$rejected = pricing_commission_rate_decide($db, 'XQ', 'sr-checker', false);
sr_check('a rejected change leaves the rate as it was', $rejected['ok'] && abs((float)countries_all(false, true)['XQ']['commission_rate'] - 8000) < 0.001 && pricing_commission_rate_pending('XQ') === null);
$other2 = pricing_country_save($db, array_merge($xq, ['commission_rate' => '8000', 'vat_rate' => '7.5']), 'sr-maker', 'VAT only', false);
sr_check('other fields still save at once', $other2['ok'] && abs((float)countries_all(false, true)['XQ']['vat_rate'] - 7.5) < 0.001);
sr_sql($db, "DELETE FROM m_countries WHERE country_code='XQ'");
sr_sql($db, "DELETE FROM m_country_rate_history WHERE country_code='XQ'");
sr_sql($db, "DELETE FROM m_settings WHERE setting_key='pricing.pending_commission.xq'");
countries_all(false, true); settings_all(true);

echo $failures === 0 ? "\nSECURITY REVIEW PASS\n" : "\nSECURITY REVIEW FAIL ({$failures})\n";
exit($failures === 0 ? 0 : 1);
