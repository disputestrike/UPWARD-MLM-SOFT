<?php
declare(strict_types=1);

/*
 * Smoke-crawl every page of a local or staging copy (after tools/dev_seed.php): signs in as
 * admin, Brand Partner, stockist and customer, loads each page, and reports any page that does
 * not answer 200 (or an expected redirect) or whose HTML shows an error. PHP warnings go to the
 * server log, so read that afterwards too.
 *
 *   php tools/dev_crawl.php http://localhost:8080
 */
if (getenv('APP_ENV') === 'production') { fwrite(STDERR, "Refused in production.\n"); exit(1); }
$base = rtrim($argv[1] ?? 'http://localhost:8080', '/');

/* The error log is the other half of the check: an error PHP logs without showing (a fatal after output started, a
   warning) is still a broken page. Count m_errors before and after the crawl; any new row fails it. */
$errorsDb = null;
if (is_file(__DIR__.'/../m/inc/lib.php')) { @require_once __DIR__.'/../m/inc/lib.php'; $errorsDb = function_exists('db') ? db() : null; }
$errorCount = static function () use ($errorsDb): ?int {
    if (!$errorsDb) return null;
    $q = @mysqli_query($errorsDb, 'SELECT COUNT(*) FROM m_errors');
    return $q ? (int)mysqli_fetch_row($q)[0] : null;
};
$errorsBefore = $errorCount();

function crawl_get(string $url, string $jar, ?array $post = null): array
{
    $ch = curl_init($url);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => false, CURLOPT_COOKIEJAR => $jar, CURLOPT_COOKIEFILE => $jar, CURLOPT_TIMEOUT => 60, CURLOPT_HEADER => true]);
    if ($post !== null) { curl_setopt($ch, CURLOPT_POST, true); curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($post)); }
    $raw = (string)curl_exec($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $headerSize = (int)curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    $headers = substr($raw, 0, $headerSize); $body = substr($raw, $headerSize);
    preg_match('/^Location:\s*(.+)$/mi', $headers, $m);
    return [$status, $body, trim($m[1] ?? '')];
}

function crawl_csrf(string $html): string
{
    return preg_match('/name="csrf" value="([^"]+)"/', $html, $m) ? html_entity_decode($m[1]) : '';
}

function crawl_login(string $base, string $jar, string $page, array $fields): bool
{
    [, $html] = crawl_get($base.$page, $jar);
    [$status, , $loc] = crawl_get($base.$page, $jar, $fields + ['csrf' => crawl_csrf($html)]);
    return $status === 302 || $status === 303;
}

$problems = []; $checked = 0;
$check = static function (string $who, string $jar, string $path, array $okStatus = [200]) use ($base, &$problems, &$checked): void {
    $checked++;
    [$status, $body, $loc] = crawl_get($base.$path, $jar);
    $bad = '';
    if (!in_array($status, $okStatus, true)) $bad = 'HTTP '.$status.($loc !== '' ? ' -> '.$loc : '');
    /* PHP's own error lines carry a file and a line number; a label that says "Notice:" does not */
    elseif (preg_match('/((?:Fatal error|Parse error|Warning|Notice|Deprecated): .{0,300}? in \/[^ ]+ on line \d+|Uncaught [A-Z][A-Za-z]*(?:Error|Exception)|Stack trace:)/', $body, $m)) $bad = 'page shows "'.substr($m[1], 0, 80).'"';
    elseif ($status === 200 && stripos($body, '</html>') === false && stripos($body, 'text/csv') === false && strlen($body) < 40) $bad = 'empty page';
    /* a full HTML page that stops before </html> died part-way: a fatal error after output started, which display_errors=Off hides */
    elseif ($status === 200 && preg_match('/<!doctype html|<html[\s>]/i', substr($body, 0, 600)) && stripos(substr(rtrim($body), -600), '</html>') === false) $bad = 'page cut short (no </html>)';
    if ($bad !== '') $problems[] = sprintf('%-9s %-48s %s', $who, $path, $bad);
};

$jars = [];
foreach (['anon', 'admin', 'partner', 'stockist', 'customer'] as $who) $jars[$who] = tempnam(sys_get_temp_dir(), 'crawl-'.$who);
$logins = [
    /* named operators from ADMIN_OPERATORS_JSON (email + password); the single shared password otherwise */
    'admin' => crawl_login($base, $jars['admin'], '/m/admin/index.php', ['email' => getenv('CRAWL_ADMIN_EMAIL') ?: '', 'pass' => getenv('CRAWL_ADMIN_PASSWORD') ?: 'demo-admin-2026', 'mfa_code' => '']),
    'partner' => crawl_login($base, $jars['partner'], '/m/business-login.php', ['login' => 'UP1001', 'password' => 'demo-partner-2026']),
    'stockist' => crawl_login($base, $jars['stockist'], '/m/business-login.php', ['login' => 'UP1002', 'password' => 'demo-partner-2026']),
    'customer' => crawl_login($base, $jars['customer'], '/m/login.php', ['login' => 'customer@demo.test', 'password' => 'demo-customer-2026']),
];
foreach ($logins as $who => $ok) echo ($ok ? 'signed in' : 'SIGN-IN FAILED').": {$who}\n";
/* A Brand Partner accepts the Brand Partner Agreement once before the Business Center opens; the crawler does the same. */
foreach (['partner', 'stockist'] as $who) {
    [, $html] = crawl_get($base.'/m/business-agreement.php', $jars[$who]);
    crawl_get($base.'/m/business-agreement.php', $jars[$who], ['csrf' => crawl_csrf($html), 'accept' => '1', 'next' => '/m/distributor.php']);
}

/* public pages */
foreach (['/', '/m/index.php', '/m/shop.php', '/m/product.php?id=9101', '/m/product.php?id=9201', '/m/bundles.php', '/m/story.php', '/m/faq.php', '/m/contact.php',
    '/m/blog.php', '/m/blog.php?post=how-much-nattokinase-per-day', '/m/blog.php?category=heart', '/m/blog.php?page=2', '/m/income-disclosure.php', '/m/legal.php?doc=privacy', '/m/legal.php?doc=terms', '/m/legal.php?doc=returns', '/m/legal.php?doc=shipping',
    '/m/login.php', '/m/register.php', '/m/business-login.php', '/m/business-claim.php', '/m/quiz.php', '/m/challenges.php', '/m/cart.php', '/m/smartship.php', '/m/standard.php', '/m/blog.php', '/m/press.php', '/m/feed.php', '/m/legal.php?doc=prop65', '/m/legal.php?doc=privacy-choices', '/m/legal.php?doc=financial-incentive', '/m/legal.php?doc=promotions', '/m/legal.php?doc=accessibility',
    '/m/shop.php?goal=pressure', '/m/shop.php?format=packs', '/m/shop.php?q=blood+pressure', '/m/shop.php?q=nothing-matches-this'] as $path) $check('public', $jars['anon'], $path);
/* the storefront pages added in October 2026, and every Learn article the seed defines */
foreach (['/m/ingredients.php', '/m/reviews.php', '/m/quality.php', '/m/learn.php'] as $path) $check('public', $jars['anon'], $path);
/* the Brand Partner page exists only where the program runs (Nigeria at launch): a visitor in a retail country is sent to the shop */
$check('public', $jars['anon'], '/m/brand-partners.php', [302]);
$learnSeed = __DIR__.'/../database/seed/learn.php';
if (is_file($learnSeed)) { foreach (array_keys((array)require $learnSeed) as $slug) $check('public', $jars['anon'], '/m/learn.php?topic='.rawurlencode($slug)); }
$check('public', $jars['anon'], '/m/learn.php?topic=no-such-article', [404]);
$check('public', $jars['anon'], '/m/blog.php?post=no-such-post', [404]);
$check('public', $jars['anon'], '/m/news.php?post=thirty-day-routine', [301]);
$check('public', $jars['anon'], '/m/r.php?u=UP1001', [302, 303]);
$check('public', $jars['anon'], '/m/sitemap.php');
$check('public', $jars['anon'], '/llms.txt');
$check('public', $jars['anon'], '/llms-full.txt');
/* a bag for checkout */
crawl_get($base.'/m/add.php?id=9101&qty=2', $jars['anon']);
$check('public', $jars['anon'], '/m/cart.php');
$check('public', $jars['anon'], '/m/checkout.php');

/* customer */
foreach (['/m/account.php', '/m/subscription.php', '/m/cart.php'] as $path) $check('customer', $jars['customer'], $path);
$db = function_exists('db') ? null : null;

/* Brand Partner */
foreach (['/m/distributor.php', '/m/business-statements.php', '/m/business-team.php', '/m/business-tree.php', '/m/business-tree.php?view=sponsor', '/m/business-enroll.php',
    '/m/business-customers.php', '/m/business-orders.php', '/m/business-account.php', '/m/business-ranks.php', '/m/business-plan.php', '/m/business-calendar.php',
    '/m/business-card.php', '/m/business-certificate.php', '/m/business-payout.php', '/m/business-support.php', '/m/business-kyc.php', '/m/business-profile.php',
    '/m/business-announcements.php', '/m/subscription.php', '/m/shop.php', '/m/cart.php'] as $path) $check('partner', $jars['partner'], $path);
$check('partner', $jars['partner'], '/m/stockist/', [200, 302, 303, 403]);
$check('partner', $jars['partner'], '/m/brand-partners.php');   /* a Nigerian partner sees the program */

/* stockist panel */
foreach (['/m/stockist/', '/m/stockist/stock.php', '/m/stockist/orders.php', '/m/stockist/purchase.php', '/m/stockist/sales.php', '/m/stockist/transfers.php', '/m/stockist/reports.php'] as $path) $check('stockist', $jars['stockist'], $path);

/* admin: every page */
foreach (glob(__DIR__.'/../m/admin/*.php') as $file) {
    $name = basename($file);
    /* These need a record ID (checked below with one); manual-proof.php streams an uploaded payment proof file, not a page. */
    if (in_array($name, ['inc.php', 'logout.php', 'member.php', 'view-as.php', 'id-card.php', 'stockist-view.php', 'manual-proof.php'], true)) continue;
    $check('admin', $jars['admin'], '/m/admin/'.$name, $name === 'index.php' ? [200, 302, 303] : [200]);
}
foreach (['/m/admin/report.php?type=sales-day', '/m/admin/report.php?type=commission-stream', '/m/admin/report.php?type=stock-movements', '/m/admin/report.php?type=partner-sales&csv=1',
    '/m/admin/member.php?id=UP1001', '/m/admin/genealogy.php?root=UP1001', '/m/admin/commission-reports.php?member=UP1001', '/m/admin/id-card.php?id=UP1001',
    '/m/admin/view-as.php?id=UP1001', '/m/admin/orders.php?id=UP-DEMO0001', '/m/admin/compensation.php', '/m/admin/plan-editor.php', '/m/admin/stockists.php'] as $path) $check('admin', $jars['admin'], $path);

/* a stockist record page, using the first stockist listed */
[, $stockistList] = crawl_get($base.'/m/admin/stockists.php', $jars['admin']);
if (preg_match('/stockist-view\.php\?id=([A-Za-z0-9_-]+)/', $stockistList, $sm)) $check('admin', $jars['admin'], '/m/admin/stockist-view.php?id='.$sm[1]);

echo "\nchecked {$checked} pages\n";
$errorsAfter = $errorCount();
if ($errorsBefore !== null && $errorsAfter !== null && $errorsAfter > $errorsBefore) {
    $newErrors = $errorsAfter - $errorsBefore;
    $q = @mysqli_query($errorsDb, 'SELECT url, LEFT(message, 160) AS message FROM m_errors ORDER BY id DESC LIMIT '.min($newErrors, 10));
    while ($q && ($row = mysqli_fetch_assoc($q))) $problems[] = sprintf('%-9s %-48s %s', 'logged', (string)$row['url'], 'error log: '.str_replace(["\r", "\n"], ' ', (string)$row['message']));
    $problems[] = sprintf('%-9s %-48s %s', 'logged', '', $newErrors.' new error(s) written to m_errors during the crawl');
}
if ($errorsBefore === null) echo "(error log not checked: no database reachable from this shell)\n";
if ($problems) { echo count($problems)." problem(s):\n".implode("\n", $problems)."\n"; exit(1); }
echo "no problems found\n";
