<?php
declare(strict_types=1);

/*
 * Every email Upward sends, built as the Admin preview and gallery build it (m/inc/email_samples.php), for a reader in
 * the United States and one in Nigeria, checked against the house rules: a subject of 78 characters or fewer, a
 * preheader, no long dash, no merge tag left in, none of the retired colors, every link absolute to this site, every
 * picture with alt text and a size, the FDA footnote exactly once wherever a dagger appears, the diet and exercise line
 * wherever OnFire or MaxDetox meets weight, the unsubscribe link and the postal address on every email that is not an
 * order or account email, link tags on marketing shop links and never on links that carry a token, a plain-text version
 * without the preview filler, Brand Partner words only in Brand Partner emails, and Brand Partner emails for Nigeria
 * only. Building them writes nothing. Then the Admin > Emails gallery tab and bin/email_gallery.php, and a lifecycle with
 * time travel that holds the marketing frequency cap (one a day, three a week; the exempt emails still go).
 * Nothing reaches the email service ($GLOBALS['upward_resend_transport']). Every address the test writes starts with
 * 'emg-test-'; the test removes its rows and puts back the settings and country it changes.
 */
putenv('APP_ENV=test');
putenv('APP_URL=http://upward.test');
putenv('APP_SECRET=emg-ci-secret-0123456789abcdefghijklmnop');   /* 40 characters */
putenv('EMAIL_SENDING_ENABLED=1');
putenv('RESEND_API_KEY=test');
putenv('RESEND_FROM=Upward <hello@upward.test>');
putenv('APPROVED_MARKETING_PROGRAMS=broadcast_v1,winback_v1,brand_welcome_v1,replenishment_v1');
putenv('BROADCASTS_ENABLED=1');
putenv('PROMOTIONS_ENABLED=1');
putenv('PARTNER_EMAIL_ENABLED=1');
putenv('LIFECYCLE_SCANS=1');
$_SERVER['REMOTE_ADDR'] = '203.0.113.95';
require_once __DIR__.'/../m/inc/lib.php';
require_once __DIR__.'/../m/inc/mailer.php';
require_once __DIR__.'/../m/inc/email_samples.php';

$db = db();
if (!$db) { fwrite(STDERR, "FAIL - integration database unavailable\n"); exit(1); }
$failures = 0;
function emg_check(string $name, bool $ok, string $detail = ''): void
{
    global $failures;
    echo ($ok ? 'PASS' : 'FAIL')." - {$name}".(!$ok && $detail !== '' ? ' ['.substr($detail, 0, 1500).']' : '')."\n";
    if (!$ok) $failures++;
}
function emg_scalar(mysqli $db, string $sql) { $r = $db->query($sql); $row = $r ? $r->fetch_row() : null; return $row ? $row[0] : null; }
function emg_rows(mysqli $db, string $sql): array { $r = $db->query($sql); return $r ? $r->fetch_all(MYSQLI_ASSOC) : []; }
function emg_q(mysqli $db, string $value): string { return "'".$db->real_escape_string($value)."'"; }

$sent = [];
$GLOBALS['upward_resend_transport'] = static function (string $to, string $subject, string $ref) use (&$sent): array {
    $sent[] = ['to' => $to, 'subject' => $subject, 'ref' => $ref];
    return [true, 'emg_'.bin2hex(random_bytes(6))];
};
$GLOBALS['upward_email_quiet_hours'] = [0, 0, 9];

/* the product line (a fresh test database has no products table) */
$db->query("CREATE TABLE IF NOT EXISTS eshop_products (product_id BIGINT NOT NULL PRIMARY KEY, product_name VARCHAR(190) NOT NULL DEFAULT '', price DECIMAL(10,2) NOT NULL DEFAULT 0, dp DECIMAL(10,2) NOT NULL DEFAULT 0, points DECIMAL(12,4) NOT NULL DEFAULT 0, bv DECIMAL(12,4) NOT NULL DEFAULT 0, qty INT NOT NULL DEFAULT 0, image VARCHAR(255) NOT NULL DEFAULT '', description TEXT NULL, category VARCHAR(80) NOT NULL DEFAULT '', status VARCHAR(4) NOT NULL DEFAULT '1', sku VARCHAR(80) NOT NULL DEFAULT '', is_pack TINYINT NOT NULL DEFAULT 0, pack_pv DECIMAL(12,4) NOT NULL DEFAULT 0, product_type TINYINT NOT NULL DEFAULT 0)");
$cleanup = static function () use ($db): void {
    foreach (['m_email_queue' => 'to_email', 'm_marketing_consent_events' => 'email', 'm_suppress' => 'email', 'm_crm_contacts' => 'email',
        'm_lifecycle_enrollments' => 'email', 'm_lifecycle_events' => 'email'] as $table => $column) {
        $db->query("DELETE FROM {$table} WHERE {$column} LIKE 'emg-test-%'");
    }
    $db->query('DELETE FROM eshop_products WHERE product_id BETWEEN 905701 AND 905709');
};
$cleanup();
$pid = 905701;
foreach (['PRESSBALANCE' => 'PressBalance', 'GLUCOSEMAX' => 'GlucoseMax', 'CARDIOFLOW' => 'CardioFlow', 'CELLIFEIQ' => 'CellifeIQ', 'UROBALANCE' => 'UroBalance',
    'PRIMEMAX' => 'PrimeMax', 'MAXDETOX' => 'MaxDetox', 'THRIVE' => 'Thrive', 'ONFIRE' => 'OnFire'] as $sku => $name) {
    if (!emg_scalar($db, "SELECT 1 FROM eshop_products WHERE sku='UPW-{$sku}-60' LIMIT 1")) {
        $db->query("INSERT INTO eshop_products (product_id,product_name,price,qty,status,sku) VALUES ({$pid},'{$name}',30,50,'1','UPW-{$sku}-60')");
    }
    $pid++;
}
$ngBefore = emg_rows($db, "SELECT enabled, brand_partner_program FROM m_countries WHERE country_code='NG'")[0] ?? null;
$db->query("UPDATE m_countries SET enabled=1, brand_partner_program=1 WHERE country_code='NG'");
countries_all(false, true);
$keptSettings = [];
foreach (['email.cap_day', 'email.cap_week'] as $key) $keptSettings[$key] = emg_scalar($db, 'SELECT value_json FROM m_settings WHERE setting_key='.emg_q($db, $key));

/* row counts of the tables a builder could write to: building every sample must leave them as they were */
$watched = ['m_email_queue', 'm_settings', 'm_settings_audit', 'm_rate', 'm_promos', 'm_crm_contacts', 'm_orders', 'm_email_verify', 'm_pw_resets',
    'm_marketing_consent_events', 'm_lifecycle_enrollments', 'm_email_campaign_log'];
$counts = static function () use ($db, $watched): array {
    $out = [];
    foreach ($watched as $table) $out[$table] = emg_scalar($db, 'SELECT COUNT(*) FROM '.$table);
    return $out;
};

/* ---------- 1. every email, United States and Nigeria ---------- */
$app = rtrim(app_url(), '/');
$address = trim((string)company_setting('address'));
$partnerish = static fn(array $flow): bool => $flow['kind'] === 'partner' || $flow['countries'] === 'program';
$skipPages = '~/(reset|verify|business-claim|unsubscribe|unsub|receipt|credit-note|order-status|payment-proof|order|pay|business-pay|paypal|stay|birthday)\.php$~i';
$tokenKeys = ['t', 's', 'k', 'x', 'o', 'token', 'sig'];
/* the one link off this site: the shipping email's button opens the carrier's own tracking page for the parcel */
$carrierLink = function_exists('order_carrier_track_url') ? order_carrier_track_url('UPS', EMAIL_SAMPLE_TRACKING) : '';
$before = $counts();
$built = 0; $problems = []; $partnerOk = true; $partnerWhy = ''; $bagBuilt = [];
foreach (email_flows() as $key => $flow) {
    if (!empty($flow['retired'])) continue;
    foreach (['US', 'NG'] as $cc) {
        $s = email_sample((string)$key, $cc);
        $where = $key.'/'.$cc;
        if ($partnerish($flow) && $cc !== 'NG') {
            if ($s['error'] !== 'Brand Partner program countries only: choose Nigeria.' || $s['html'] !== '') { $partnerOk = false; $partnerWhy = $where; }
            continue;
        }
        if ($s['error'] !== '') {
            $problems[] = $where.': no sample ('.$s['error'].')';
            continue;
        }
        $built++;
        if (in_array($key, ['abandoned_cart2', 'abandoned_cart3'], true) && $s['subject'] !== '' && $s['html'] !== '') $bagBuilt[] = $where;
        $html = $s['html'];
        $subject = $s['subject'];
        if (trim($subject) === '' || mb_strlen($subject) > 78) $problems[] = $where.': subject "'.$subject.'" ('.mb_strlen($subject).' characters)';
        if (trim($s['preheader']) === '') $problems[] = $where.': no preheader';
        if (preg_match('/\x{2014}|\x{2013}|&mdash;|&ndash;|&#8212;|&#8211;/u', $subject.$s['preheader'].$html)) $problems[] = $where.': a long dash';
        if (strpos($html, '{{') !== false || strpos($s['text'].$subject.$s['preheader'], '{') !== false) $problems[] = $where.': a merge tag left in';
        foreach (['#1c1a16', '#15573e', '#6e776e', '#8c1d2b'] as $color) if (stripos($html, $color) !== false) $problems[] = $where.': retired color '.$color;
        preg_match_all('~<a\b[^>]*?\bhref=(["\'])(.*?)\1~i', $html, $links);
        foreach ($links[2] as $rawHref) {
            $href = html_entity_decode($rawHref, ENT_QUOTES | ENT_HTML5, 'UTF-8');
            if (strncasecmp($href, 'mailto:', 7) === 0 || ($key === 'shipping' && $href === $carrierLink)) continue;
            if (strpos($href, $app.'/') !== 0 && $href !== $app) { $problems[] = $where.': link not on this site '.$href; continue; }
            $parts = parse_url($href);
            parse_str((string)($parts['query'] ?? ''), $query);
            $tokenLink = preg_match($skipPages, (string)($parts['path'] ?? '')) === 1 || array_intersect($tokenKeys, array_keys($query));
            if ($tokenLink && strpos($href, 'utm_') !== false) $problems[] = $where.': a token link carries tags '.$href;
            if (!$tokenLink && $flow['kind'] === 'marketing' && strpos($href, 'utm_source=email') === false) $problems[] = $where.': a marketing link without tags '.$href;
        }
        preg_match_all('~<img\b[^>]*>~i', $html, $imgs);
        foreach ($imgs[0] as $img) {
            if (!preg_match('/\balt="/', $img) || !preg_match('/\bwidth="\d+"/', $img) || !preg_match('/\bheight="\d+"/', $img)) $problems[] = $where.': a picture without alt, width or height';
        }
        $fda = substr_count($html, 'These statements have not been evaluated by the Food and Drug Administration');
        $dagger = strpos($html, '&dagger;') !== false || strpos($html, "\u{2020}") !== false || strpos($html, '&#8224;') !== false;
        if ($fda > 1 || ($dagger && $fda !== 1)) $problems[] = $where.': the FDA footnote appears '.$fda.' times';
        $plain = strip_tags(str_replace('Weight-loss statements apply to use as part of a diet and exercise program.', '', $html));
        if (preg_match('/\b(OnFire|MaxDetox)\b/i', $plain) && stripos($plain, 'weight') !== false && strpos($html, 'Weight-loss statements apply to use as part of a diet and exercise program.') === false) {
            $problems[] = $where.': OnFire or MaxDetox with weight, without the diet and exercise line';
        }
        if ($flow['kind'] !== 'transactional') {
            if (strpos($html, 'href="'.$app.'/unsubscribe.php') === false) $problems[] = $where.': no unsubscribe link';
            if ($address === '' || strpos($html, esc($address)) === false) $problems[] = $where.': no postal address';
        }
        if (trim($s['text']) === '' || preg_match('/\x{034F}|\x{200C}|&#847;|&zwnj;/u', $s['text'])) $problems[] = $where.': the plain text is empty or carries the preview filler';
        if (!$partnerish($flow) && $flow['group'] !== 'partner' && preg_match('/\b(brand partners?|downline|compensation|sponsor\w*)\b/i', $s['text'], $bp)) $problems[] = $where.': Brand Partner words ('.$bp[1].')';
    }
}
$after = $counts();
emg_check('1: every email that is not retired builds for the US and Nigeria', $built >= 120 && !array_filter($problems, static fn($p) => strpos($p, 'no sample') !== false),
    $built.' built; '.implode('; ', array_filter($problems, static fn($p) => strpos($p, 'no sample') !== false)));
emg_check('1: every email follows the house rules (subject, preheader, dashes, tags, colors, links, pictures, footnotes, unsubscribe and address, link tags, plain text, Brand Partner words)',
    !$problems, implode("\n", array_slice($problems, 0, 40)));
emg_check('1: Brand Partner emails are built for Nigeria only', $partnerOk, $partnerWhy);
/* feat/ads-funnel's bag reminders 2 and 3 are written in the house layout since the merge: both build in both countries */
emg_check('1: bag reminders 2 and 3 build for the US and Nigeria', count($bagBuilt) === 4, implode(', ', $bagBuilt));
emg_check('1: building every sample writes nothing to the database', $before === $after, json_encode(array_diff_assoc($after, $before)));

/* a sample shows the sample code only when no welcome code is live */
putenv('PROMOTIONS_ENABLED=0');
$welcomeSample = email_sample('welcome', 'US');
putenv('PROMOTIONS_ENABLED=1');
emg_check('1: with no welcome offer live the welcome sample shows the sample code WELCOME15 and says so', $welcomeSample['code_sample'] === true && strpos($welcomeSample['html'], 'WELCOME15') !== false);

/* main's emails in the house layout say only what is true, once: bag reminder 3 offers the welcome code as new (a shopper
   whose bag was saved at checkout never got a welcome email), the Smartship notice names the date it renews (the order is
   placed and charged that day; the bottles ship after), the review request and the paused email say each thing once */
$bag3 = email_sample('abandoned_cart3', 'US');
$code3 = $GLOBALS['upward_email_sample_code'] ?? email_sample_code();
emg_check('1: bag reminder 3 offers the welcome code as new ("Code ... gives you ..."), never as one the reader already has',
    (string)$code3['code'] !== '' && strpos($bag3['text'], 'Code '.$code3['code'].' gives you '.$code3['line'].'.') !== false && stripos($bag3['text'], 'still takes') === false && stripos($bag3['text'], 'your welcome code') === false, $bag3['text']);
$notice = email_sample('account_smartship_notice', 'US');
emg_check('1: the Smartship notice subject says the day it renews, not that it ships that day', preg_match('/^Your Smartship renews on [A-Z][a-z]{2} \d{1,2}, \d{4}$/', $notice['subject']) === 1, $notice['subject']);
$reviewAsk = email_sample('review_request', 'US');
$paused = email_sample('account_smartship_paused', 'US');
emg_check('1: the review request and the paused email say each thing once ("Share your own experience." alone; "Nothing was charged, and nothing will be until you resume it.")',
    strpos($reviewAsk['text'], 'Share your own experience. If you name a medical condition or medicine, we show your star rating only.') !== false && strpos($reviewAsk['text'], 'Write it in your own words.') === false
    && strpos($paused['text'], 'so your Smartship is paused. Nothing was charged, and nothing will be until you resume it.') !== false && stripos($paused['text'].$paused['preheader'], 'nothing more') === false,
    $reviewAsk['text']."\n".$paused['preheader']."\n".$paused['text']);

/* ---------- 2. Admin > Emails: Preview and Gallery ---------- */
$hash = password_hash('emg-admin-password', PASSWORD_BCRYPT, ['cost' => 4]);
$operators = (string)json_encode([['id' => 'emg-marketing', 'email' => 'emg-marketing@example.test', 'password_hash' => $hash, 'role' => 'marketing']], JSON_UNESCAPED_SLASHES);
$harness = sys_get_temp_dir().DIRECTORY_SEPARATOR.'email-gallery-harness-'.getmypid().'.php';
file_put_contents($harness, <<<'PHP'
<?php
$spec = json_decode((string)file_get_contents($argv[1]), true);
foreach ($spec['env'] as $key => $value) putenv($value === null ? $key : $key.'='.$value);
$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['SCRIPT_NAME'] = $_SERVER['PHP_SELF'] = $_SERVER['REQUEST_URI'] = '/'.$spec['page'];
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
$_SERVER['HTTP_HOST'] = 'upward.test';
$_GET = $spec['get']; $_POST = []; $_REQUEST = $_GET; $_FILES = [];
$GLOBALS['upward_resend_transport'] = static fn(): array => [true, 'harness'];
require $spec['root'].'/m/inc/lib.php';
foreach ($spec['session'] as $key => $value) $_SESSION[$key] = $value;
chdir(dirname($spec['root'].'/'.$spec['page']));
require $spec['root'].'/'.$spec['page'];
PHP);
register_shutdown_function(static function () use ($harness): void { @unlink($harness); });
$page = static function (string $page, array $get) use ($harness, $operators): string {
    $session = ['m_admin' => 1, 'm_admin_last_seen' => time(), 'm_admin_authenticated_at' => time(), 'm_admin_operator_id' => 'emg-marketing', 'm_admin_role' => 'marketing',
        'm_admin_email' => 'emg-marketing@example.test', 'm_admin_session_version' => 1, 'm_csrf' => 'emgcsrf0123456789abcdef0123456789'];
    $spec = ['root' => dirname(__DIR__), 'page' => $page, 'session' => $session, 'get' => $get,
        'env' => ['APP_ENV' => 'test', 'APP_URL' => (string)getenv('APP_URL'), 'APP_SECRET' => (string)getenv('APP_SECRET'), 'ADMIN_OPERATORS_JSON' => $operators]];
    $file = tempnam(sys_get_temp_dir(), 'emgspec');
    file_put_contents($file, json_encode($spec, JSON_UNESCAPED_SLASHES));
    $out = []; exec(escapeshellarg(PHP_BINARY).' -d display_errors=1 '.escapeshellarg($harness).' '.escapeshellarg($file).' 2>&1', $out);
    @unlink($file);
    return implode("\n", $out);
};
$before = $counts();
$preview = $page('m/admin/emails.php', ['tab' => 'preview', 'flow' => 'winback', 'cc' => 'NG']);
$galleryNg = $page('m/admin/emails.php', ['tab' => 'gallery', 'cc' => 'NG']);
$galleryUs = $page('m/admin/emails.php', ['tab' => 'gallery', 'cc' => 'US']);
$after = $counts();
$winback = email_sample('winback', 'NG');
emg_check('2: the Preview tab shows the email at 600 and 375 px with its subject, preheader and plain text',
    strpos($preview, 'Desktop, 600 px') !== false && strpos($preview, 'width:375px') !== false && strpos($preview, esc($winback['subject'])) !== false
    && strpos($preview, 'Plain-text version') !== false && strpos($preview, 'sandbox=""') !== false && preg_match('/(Warning|Fatal error|Notice|Deprecated): /', $preview) !== 1, substr(strip_tags($preview), 0, 400));
$missingCards = [];
foreach (email_flows() as $key => $flow) {
    if (!empty($flow['retired'])) continue;
    if (strpos($galleryNg, 'id="email-'.esc((string)$key).'"') === false) $missingCards[] = $key;
}
$ngSamples = 0;
foreach (email_flows() as $key => $flow) if (empty($flow['retired'])) $ngSamples++;
emg_check('2: the Gallery tab has a card for every email that is not retired, phone and desktop', !$missingCards && substr_count($galleryNg, '<iframe ') === 2 * $ngSamples
    && preg_match('/(Warning|Fatal error|Notice|Deprecated): /', $galleryNg.$galleryUs) !== 1, implode(', ', $missingCards).' '.substr(strip_tags($galleryNg), 0, 300));
emg_check('2: in the US gallery the Brand Partner emails say Nigeria only', strpos($galleryUs, 'Brand Partner program countries only: choose Nigeria.') !== false
    && strpos($galleryUs, 'id="email-po_day1"') !== false);
emg_check('2: opening the Preview and Gallery writes nothing to the database', $before === $after, json_encode(array_diff_assoc($after, $before)));

/* ---------- 3. bin/email_gallery.php ---------- */
$dir = sys_get_temp_dir().DIRECTORY_SEPARATOR.'emg-gallery-'.bin2hex(random_bytes(4));
$out = []; exec(escapeshellarg(PHP_BINARY).' '.escapeshellarg(dirname(__DIR__).'/bin/email_gallery.php').' '.escapeshellarg($dir).' 2>&1', $out, $code);
$index = is_file($dir.'/index.html') ? (string)file_get_contents($dir.'/index.html') : '';
$filesOk = true; $filesWhy = '';
foreach (email_flows() as $key => $flow) {
    if (!empty($flow['retired'])) continue;
    if (strpos($index, '>'.$key.' &middot;') === false && strpos($index, '>'.$key.' ') === false) { $filesOk = false; $filesWhy = 'index misses '.$key; break; }
    $us = is_file($dir.'/'.$key.'-us.html'); $ng = is_file($dir.'/'.$key.'-ng.html');
    if (!$ng || $us === $partnerish($flow)) { $filesOk = false; $filesWhy = $key.' us='.(int)$us.' ng='.(int)$ng; break; }
}
emg_check('3: bin/email_gallery.php writes index.html and one file per email and country (Brand Partner emails Nigeria only)', $code === 0 && $index !== '' && $filesOk,
    $code.' '.$filesWhy.' '.implode(' ', $out));
$usHtml = is_file($dir.'/winback-us.html') ? (string)file_get_contents($dir.'/winback-us.html') : '';
emg_check('3: a gallery file is the email itself, and its plain text sits beside it', stripos($usHtml, '<!doctype html') === 0 && is_file($dir.'/winback-us.txt'));
foreach (glob($dir.'/*') ?: [] as $f) @unlink($f);
@rmdir($dir);
$out = []; exec('cd '.escapeshellarg(dirname(__DIR__)).' && '.escapeshellarg(PHP_BINARY).' bin/email_gallery.php m/emg-gallery-test 2>&1', $out, $code);
emg_check('3: a folder inside m/ (the public web root) is refused and not created', $code === 2 && !is_dir(dirname(__DIR__).'/m/emg-gallery-test') && strpos(implode(' ', $out), 'Refused') !== false, $code.' '.implode(' ', $out));

/* ---------- 4. a lifecycle with time travel: the frequency cap ---------- */
setting_save($db, 'email.cap_day', 1, 'emg-test', 'email gallery test');
setting_save($db, 'email.cap_week', 3, 'emg-test', 'email gallery test');
settings_all(true);
$who = 'emg-test-cap@example.test';
consent_record($who, true, 'emg-test');
$layout = email_render(['heading' => 'A note from Upward', 'blocks' => [eui_p('Hello from Upward.')]]);
$rows = static fn(): array => emg_rows($db, 'SELECT id, flow, subject, status, error, sent_at, scheduled_at FROM m_email_queue WHERE to_email='.emg_q($db, $who).' ORDER BY id');
$byFlowSubject = static function (string $subject) use ($rows): ?array { foreach ($rows() as $r) if ($r['subject'] === $subject) return $r; return null; };
$process = static function (): void { $log = []; mail_process_queue(100, $log, ['broadcast', 'winback', 'replenishment', 'welcome']); };
/* time moves on $hours: every email of this reader, sent or waiting, that much further in the past */
$travel = static function (int $hours) use ($db, $who): void {
    $db->query('UPDATE m_email_queue SET sent_at=sent_at-INTERVAL '.$hours.' HOUR, created_at=created_at-INTERVAL '.$hours.' HOUR WHERE to_email='.emg_q($db, $who)." AND status='sent'");
    $db->query('UPDATE m_email_queue SET scheduled_at=scheduled_at-INTERVAL '.$hours.' HOUR, created_at=created_at-INTERVAL '.$hours.' HOUR WHERE to_email='.emg_q($db, $who)." AND status='queued'");
};
mail_enqueue($who, 'Ada', 'broadcast', 'Day 0 broadcast', $layout, 'emg-cap-a:'.$who);
mail_enqueue($who, 'Ada', 'winback', 'Day 0 win-back', $layout, 'emg-cap-b:'.$who);
$process();
$day0 = [$byFlowSubject('Day 0 broadcast'), $byFlowSubject('Day 0 win-back')];
$day0Sent = array_values(array_filter($day0, static fn($r) => ($r['status'] ?? '') === 'sent'));
$day0Held = array_values(array_filter($day0, static fn($r) => ($r['status'] ?? '') === 'queued' && ($r['error'] ?? '') === 'capped: deferred'));
emg_check('4: day 0, two marketing emails: one goes, the other waits as capped: deferred', count($day0Sent) === 1 && count($day0Held) === 1, json_encode($day0));
$travel(25);
$process();
$held = $day0Held ? $byFlowSubject((string)$day0Held[0]['subject']) : null;
emg_check('4: a day later the waiting email goes', ($held['status'] ?? '') === 'sent', json_encode($held));
$travel(25);
mail_enqueue($who, 'Ada', 'replenishment', 'Day 2 reminder', $layout, 'emg-cap-c:'.$who);
$process();
$c = $byFlowSubject('Day 2 reminder');
emg_check('4: day 2, the third marketing email of the week goes', ($c['status'] ?? '') === 'sent', json_encode($c));
$travel(25);
mail_enqueue($who, 'Ada', 'broadcast', 'Day 3 broadcast', $layout, 'emg-cap-d:'.$who, 0, ['expires_at' => email_now()->modify('+10 days')]);
mail_enqueue($who, 'Ada', 'broadcast', 'Day 3 short broadcast', $layout, 'emg-cap-e:'.$who);
$process();
$d = $byFlowSubject('Day 3 broadcast');
$e = $byFlowSubject('Day 3 short broadcast');
$first = $day0Sent ? email_moment((string)($byFlowSubject((string)$day0Sent[0]['subject'])['sent_at'] ?? '')) : null;
$dDue = email_moment((string)($d['scheduled_at'] ?? ''));
emg_check('4: day 3, a fourth marketing email in 7 days waits until a week after the first', ($d['status'] ?? '') === 'queued' && ($d['error'] ?? '') === 'capped: deferred'
    && $first && $dDue && abs($dDue->getTimestamp() - $first->modify('+7 days')->getTimestamp()) <= 120, json_encode([$d, $first ? $first->format('c') : null]));
emg_check('4: one whose last day comes before the week is up is dropped as capped, never sent', ($e['status'] ?? '') === 'capped' && ($e['error'] ?? '') === 'frequency cap: expired', json_encode($e));
queue_welcome($who, 'Ada', 'footer');
$process();
$welcome = array_values(array_filter($rows(), static fn($r) => $r['flow'] === 'welcome'));
emg_check('4: a cap-exempt email (the welcome) still goes the same day', count($welcome) === 1 && $welcome[0]['status'] === 'sent', json_encode($welcome));
$capped = [];
foreach ($rows() as $r) {
    if ($r['status'] !== 'sent' || !empty(email_flow((string)$r['flow'])['cap_exempt']) || email_flow_kind((string)$r['flow']) !== 'marketing') continue;
    $capped[] = email_moment((string)$r['sent_at'])->getTimestamp();
}
sort($capped);
$dayOk = true; $weekOk = true;
foreach ($capped as $i => $t) {
    $inDay = count(array_filter($capped, static fn($u) => $u > $t - 86400 && $u <= $t));
    $inWeek = count(array_filter($capped, static fn($u) => $u > $t - 7 * 86400 && $u <= $t));
    if ($inDay > 1) $dayOk = false;
    if ($inWeek > 3) $weekOk = false;
}
emg_check('4: across the whole run, never more than 1 capped marketing email in 24 hours or 3 in 7 days', $dayOk && $weekOk && count($capped) === 3, json_encode($capped));

/* ---------- clean up ---------- */
$cleanup();
foreach ($keptSettings as $key => $json) {
    if ($json === null) $db->query('DELETE FROM m_settings WHERE setting_key='.emg_q($db, $key));
    else $db->query('UPDATE m_settings SET value_json='.emg_q($db, (string)$json).' WHERE setting_key='.emg_q($db, $key));
}
settings_all(true);
if ($ngBefore) $db->query('UPDATE m_countries SET enabled='.(int)$ngBefore['enabled'].', brand_partner_program='.(int)$ngBefore['brand_partner_program']." WHERE country_code='NG'");
countries_all(false, true);
emg_check('the test leaves no emg-test rows behind', (int)emg_scalar($db, "SELECT COUNT(*) FROM m_email_queue WHERE to_email LIKE 'emg-test-%'") === 0);

echo $failures === 0 ? "\nEMAIL GALLERY INTEGRATION PASS\n" : "\n{$failures} EMAIL GALLERY INTEGRATION FAILURE(S)\n";
exit($failures === 0 ? 0 : 1);
