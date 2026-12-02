<?php
declare(strict_types=1);

/*
 * Prices follow the visitor (real MySQL): the IP-to-country list loads from a file, a visitor's address
 * resolves to a country, a CDN header wins over the list, the country sets the currency, the monthly
 * refresh records when it loaded and backs off for a day after a failed try, and no page offers a picker.
 * Creates every fixture it needs and removes it afterwards.
 */
putenv('APP_ENV=test');
putenv('APP_URL=http://upward.test');
putenv('APP_SECRET=geoip-ci-secret-at-least-32-characters-long-yes');
foreach (['TRUST_PROXY_HEADERS', 'GEOIP_SOURCE_URL'] as $n) putenv($n);
require_once __DIR__.'/../m/inc/geoip.php';

$db = db();
if (!$db) { fwrite(STDERR, "FAIL - integration database unavailable\n"); exit(1); }
$failures = 0;
function geo_check(string $name, bool $condition): void
{
    global $failures;
    echo ($condition ? 'PASS' : 'FAIL')." - {$name}\n";
    if (!$condition) $failures++;
}
function geo_reset(): void { unset($_SESSION['m_geo_country'], $_SESSION['m_country'], $_SERVER['HTTP_CF_IPCOUNTRY']); }
$cleanup = static function () use ($db): void {
    $db->query('TRUNCATE TABLE m_geo_ip_ranges');
    $db->query("DELETE FROM m_settings WHERE setting_key IN ('geoip.loaded_at','geoip.tried_at')");
    $db->query("DELETE FROM m_settings_audit WHERE setting_key IN ('geoip.loaded_at','geoip.tried_at')");
    settings_all(true);
};
$cleanup();

/* ---------- the list loads from a file ---------- */
$fixture = tempnam(sys_get_temp_dir(), 'geo').'.csv';
file_put_contents($fixture, "197.210.0.0,197.210.255.255,NG\n8.8.8.0,8.8.8.255,US\nnot,a,row,at,all\n1.2.3.4,1.2.3.9,ZZ\n2a02:26f0::,2a02:26f0:ffff:ffff:ffff:ffff:ffff:ffff,GB\n");
$r = geoip_import_file($db, $fixture);
geo_check('three ranges load, the broken row and the unknown country are skipped', $r['loaded'] === 3 && $r['skipped'] === 2);
geo_check('the live table holds exactly those ranges', (int)$db->query('SELECT COUNT(*) FROM m_geo_ip_ranges')->fetch_row()[0] === 3);

/* ---------- a visitor's address becomes a country ---------- */
geo_reset(); $_SERVER['REMOTE_ADDR'] = '197.210.5.5';
geo_check('a Nigerian address resolves to NG', country_visitor_location() === 'NG');
geo_reset(); $_SERVER['REMOTE_ADDR'] = '8.8.8.8';
geo_check('a US address resolves to US', country_visitor_location() === 'US');
geo_reset(); $_SERVER['REMOTE_ADDR'] = '2a02:26f0:1::1';
geo_check('an IPv6 address resolves too', country_visitor_location() === 'GB');
geo_reset(); $_SERVER['REMOTE_ADDR'] = '203.0.113.9';
geo_check('an address outside every range is unknown, never guessed', country_visitor_location() === '');
geo_reset(); $_SERVER['REMOTE_ADDR'] = '8.8.8.8'; $_SERVER['HTTP_CF_IPCOUNTRY'] = 'NG';
geo_check('a CDN header wins over the list', country_visitor_location() === 'NG');
geo_reset(); $_SERVER['REMOTE_ADDR'] = '197.210.5.5';
$c = country_current();
geo_check('the visitor from Nigeria sees naira without choosing anything', $c['country_code'] === 'NG' && strtoupper((string)$c['currency']) === 'NGN');
geo_reset(); $_SERVER['REMOTE_ADDR'] = '8.8.8.8';
$c = country_current();
geo_check('the visitor from the United States sees dollars', $c['country_code'] === 'US' && strtoupper((string)$c['currency']) === 'USD');
geo_reset(); $_SERVER['REMOTE_ADDR'] = '203.0.113.9';
geo_check('an unknown location falls back to the default country', country_current()['country_code'] === country_default()['country_code']);

/* ---------- the monthly refresh ---------- */
geo_check('nothing recorded yet, so a refresh is due', !geoip_loaded() && geoip_refresh_due());
$log = [];
$fetch = static function (string $url, string $to) use ($fixture): bool { copy($fixture, $to); return true; };
$ok = geoip_refresh($db, $log, $fetch);
geo_check('the refresh loads the fetched file and records when', $ok && geoip_loaded() && !geoip_refresh_due() && (bool)array_filter($log, static fn($l) => strpos($l, 'loaded 3 ranges') !== false));
$log = [];
$ok2 = geoip_refresh($db, $log, $fetch);
geo_check('a second try within a day waits', !$ok2 && (bool)array_filter($log, static fn($l) => strpos($l, 'waiting') !== false));
$db->query("DELETE FROM m_settings WHERE setting_key='geoip.tried_at'"); settings_all(true);
$log = [];
$bad = static function (string $url, string $to): bool { return false; };
$ok3 = geoip_refresh($db, $log, $bad);
geo_check('a failed download is logged per address and the live list is untouched', !$ok3 && count(array_filter($log, static fn($l) => strpos($l, 'no file at') !== false)) === 2 && (int)$db->query('SELECT COUNT(*) FROM m_geo_ip_ranges')->fetch_row()[0] === 3);
putenv('GEOIP_SOURCE_URL=off'); $log = [];
geo_check('GEOIP_SOURCE_URL=off switches the refresh off', !geoip_refresh($db, $log, $fetch) && (bool)array_filter($log, static fn($l) => strpos($l, 'off') !== false));
putenv('GEOIP_SOURCE_URL');
geo_check('the two addresses tried are this month and last month on db-ip.com', count(geoip_source_urls()) === 2 && strpos(geoip_source_urls()[0], 'https://download.db-ip.com/free/dbip-country-lite-'.date('Y-m').'.csv.gz') === 0);
$job = require __DIR__.'/../m/cron.d/70-geoip.php';
$log = []; $job($log);
geo_check('the scheduled job reports the list as current once loaded', (bool)array_filter($log, static fn($l) => strpos($l, 'list is current') !== false));

/* ---------- no picker anywhere ---------- */
$footer = (string)file_get_contents(__DIR__.'/../m/inc/footer.php');
$header = (string)file_get_contents(__DIR__.'/../m/inc/header.php');
geo_check('no page offers a currency or country picker; prices follow the visitor', strpos($footer, 'shop_country') === false && strpos($footer, 'Prices for') === false && strpos($header, 'shop_country') === false);
$checkoutSrc = (string)file_get_contents(__DIR__.'/../m/checkout.php'); $cartSrc = (string)file_get_contents(__DIR__.'/../m/cart.php'); $subSrc = (string)file_get_contents(__DIR__.'/../m/subscription.php');
geo_check('checkout, the bag and the Smartship form offer no country or currency choice either (owner, 2026-12-02)', strpos($checkoutSrc, '<select name="country"') === false && strpos($checkoutSrc, 'country_set_current(') === false
    && strpos($cartSrc, "'Prices in'") === false && strpos($cartSrc, 'Prices in <?=') === false && strpos($subSrc, 'name="country_code"') === false && strpos($subSrc, "\$_POST['country_code']") === false);
$countriesSrc = (string)file_get_contents(__DIR__.'/../m/inc/countries.php');
geo_check('an unknown location is not remembered for the whole visit: the next page looks again', strpos($countriesSrc, "if (\$code !== '' && session_status() === PHP_SESSION_ACTIVE) \$_SESSION['m_geo_country'] = \$code;") !== false);
geo_check('the footer credits DB-IP only while its list is loaded', strpos($footer, 'IP geolocation by DB-IP') !== false && strpos($footer, 'geoip_loaded()') !== false);
$webTree = '';
foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator(__DIR__.'/../m', FilesystemIterator::SKIP_DOTS)) as $f) if ($f->isFile() && strtolower($f->getExtension()) === 'php') $webTree .= (string)file_get_contents($f->getPathname());
geo_check('the table swap lives outside the web tree', stripos($webTree, 'CREATE TABLE m_geo_ip_ranges_load') === false && function_exists('geoip_import_file'));

/* ---------- clean up ---------- */
@unlink($fixture);
$cleanup();
geo_reset();

echo $failures === 0 ? "\nGEOIP PASS\n" : "\n{$failures} GEOIP FAILURE(S)\n";
exit($failures === 0 ? 0 : 1);
