<?php
declare(strict_types=1);

/*
 * Admin > Emails and Admin > Campaigns against a real database (feat/emails, group 4): who may open them; a campaign's
 * blocking problems, scheduling in US Central time and canceling; the campaigns job (500 people a run, picking up where
 * it stopped, finishing as sent) with its segments and countries, skipping people without consent, unsubscribed,
 * suppressed or past the yearly list check; a bundle campaign refused once the bundle has ended; Brand Partner words
 * blocking a campaign to customers; the program switches (saved with the settings audit, read-only when the server sets
 * them); the outbox (masked, an exact-address lookup recorded in the audit); test sends (20 an hour).
 * Nothing reaches the email service ($GLOBALS['upward_resend_transport'], and no queue run sends campaign mail). Every
 * address starts with 'ema-test-' and every campaign slug with 'ema_test_'; the test removes its rows and puts back
 * every setting it changes.
 */
putenv('APP_ENV=test');
putenv('APP_URL=http://upward.test');
putenv('APP_SECRET=ema-ci-secret-0123456789abcdefghijklmnop');   /* 40 characters */
putenv('EMAIL_SENDING_ENABLED=1');
putenv('RESEND_API_KEY=test');
putenv('RESEND_FROM=Upward <hello@upward.test>');
putenv('APPROVED_MARKETING_PROGRAMS=broadcast_v1');
putenv('BROADCASTS_ENABLED=1');
putenv('PARTNER_EMAIL_ENABLED=1');
putenv('PROMOTIONS_ENABLED=1');
putenv('LIFECYCLE_SCANS=0');
$_SERVER['REMOTE_ADDR'] = '203.0.113.96';
require_once __DIR__.'/../m/inc/lib.php';
require_once __DIR__.'/../m/inc/mailer.php';
require_once __DIR__.'/../m/inc/campaigns.php';

$db = db();
if (!$db) { fwrite(STDERR, "FAIL - integration database unavailable\n"); exit(1); }
$failures = 0;
function ema_check(string $name, bool $ok, string $detail = ''): void
{
    global $failures;
    echo ($ok ? 'PASS' : 'FAIL')." - {$name}".(!$ok && $detail !== '' ? ' ['.substr($detail, 0, 1200).']' : '')."\n";
    if (!$ok) $failures++;
}
function ema_scalar(mysqli $db, string $sql) { $r = $db->query($sql); $row = $r ? $r->fetch_row() : null; return $row ? $row[0] : null; }
function ema_rows(mysqli $db, string $sql): array { $r = $db->query($sql); return $r ? $r->fetch_all(MYSQLI_ASSOC) : []; }
function ema_q(mysqli $db, string $value): string { return "'".$db->real_escape_string($value)."'"; }

$sent = [];
$GLOBALS['upward_resend_transport'] = static function (string $to, string $subject, string $ref) use (&$sent): array {
    $sent[] = ['to' => $to, 'subject' => $subject, 'ref' => $ref];
    return [true, 'ema_'.bin2hex(random_bytes(6))];
};
$GLOBALS['upward_email_quiet_hours'] = [0, 0, 9];
$chicago = new DateTimeZone('America/Chicago');

$db->query("CREATE TABLE IF NOT EXISTS eshop_products (product_id BIGINT NOT NULL PRIMARY KEY, product_name VARCHAR(190) NOT NULL DEFAULT '', price DECIMAL(10,2) NOT NULL DEFAULT 0, dp DECIMAL(10,2) NOT NULL DEFAULT 0, points DECIMAL(12,4) NOT NULL DEFAULT 0, bv DECIMAL(12,4) NOT NULL DEFAULT 0, qty INT NOT NULL DEFAULT 0, image VARCHAR(255) NOT NULL DEFAULT '', description TEXT NULL, category VARCHAR(80) NOT NULL DEFAULT '', status VARCHAR(4) NOT NULL DEFAULT '1', sku VARCHAR(80) NOT NULL DEFAULT '', is_pack TINYINT NOT NULL DEFAULT 0, pack_pv DECIMAL(12,4) NOT NULL DEFAULT 0, product_type TINYINT NOT NULL DEFAULT 0)");
const EMA_PRODUCT = 905801; const EMA_BUNDLE = 905802;
$cleanup = static function () use ($db): void {
    $db->query("DELETE FROM m_email_campaign_log WHERE campaign_id IN (SELECT id FROM (SELECT id FROM m_email_campaigns WHERE slug LIKE 'ema\\_test\\_%') c)");
    $db->query("DELETE FROM m_email_campaigns WHERE slug LIKE 'ema\\_test\\_%'");
    foreach (['m_email_queue' => 'to_email', 'm_marketing_consent_events' => 'email', 'm_suppress' => 'email', 'm_crm_contacts' => 'email'] as $table => $column) {
        $db->query("DELETE FROM {$table} WHERE {$column} LIKE 'ema-test-%'");
    }
    $db->query("DELETE FROM m_email_queue WHERE flow='account_ops_alert' AND subject LIKE '%EMA test%'");
    $db->query("DELETE FROM m_order_items WHERE order_id IN (SELECT id FROM (SELECT id FROM m_orders WHERE ref LIKE 'UP-EMA%') o)");
    $db->query("DELETE FROM m_orders WHERE ref LIKE 'UP-EMA%'");
    $db->query('DELETE FROM eshop_products WHERE product_id IN ('.EMA_PRODUCT.','.EMA_BUNDLE.')');
    $db->query("DELETE FROM m_settings WHERE setting_key='bundle.".EMA_BUNDLE."'");
    $db->query("DELETE FROM m_rate WHERE rkey LIKE 'email-test:ema-%'");
    $db->query("DELETE FROM m_promos WHERE code='EMADAYS10'");
};
$cleanup();
$keptPrograms = ema_scalar($db, "SELECT value_json FROM m_settings WHERE setting_key='ops.approved_marketing_programs'");
$db->query("INSERT INTO eshop_products (product_id,product_name,price,qty,status,sku) VALUES (".EMA_PRODUCT.",'CardioFlow EMA',30,50,'1','UPW-EMA-TEST-1')");
$db->query("INSERT INTO eshop_products (product_id,product_name,price,qty,status,sku,is_pack,product_type) VALUES (".EMA_BUNDLE.",'EMA test Trio',75,50,'1','UPW-EMA-TEST-TRIO',1,3)");

/* contacts: [email, country, crm consent, paid orders, last paid days ago or null, sunset, latest consent event] */
$contacts = static function (array $list) use ($db): void {
    $crm = []; $events = [];
    foreach ($list as [$email, $cc, $consent, $paid, $lastPaid, $sunset, $event]) {
        $crm[] = '('.ema_q($db, $email).",'Ada','Tester','ema-test','{$consent}','{$cc}',".($cc === 'NG' ? "'NGN'" : "'USD'").','.(int)$paid.','
            .($lastPaid === null ? 'NULL' : 'NOW()-INTERVAL '.(int)$lastPaid.' DAY').','.ema_q($db, $sunset).')';
        foreach ((array)$event as $action) $events[] = '('.ema_q($db, $email).",'email',".ema_q($db, $action).",'ema-test','privacy-2026-07','".str_repeat('0', 64)."',NOW())";
    }
    foreach (array_chunk($crm, 200) as $chunk) $db->query('INSERT INTO m_crm_contacts (email,first_name,last_name,source,consent_status,country_code,currency,paid_order_count,last_paid_at,sunset_status) VALUES '.implode(',', $chunk));
    foreach (array_chunk($events, 200) as $chunk) $db->query('INSERT INTO m_marketing_consent_events (email,channel,action,source,legal_version,ip_hash,created_at) VALUES '.implode(',', $chunk));
};
/* a campaign row; $more overrides the plain draft */
$campaign = static function (string $slug, array $more = []) use ($db): int {
    $row = array_merge(['slug' => $slug, 'name' => 'EMA test '.$slug, 'status' => 'draft', 'subject' => 'A note for you, {first}', 'preheader' => 'Something new from Upward.',
        'eyebrow' => '', 'heading' => 'Hello from Upward', 'body_html' => "We wrote a short guide to building a daily routine.\n\nIt takes two minutes to read.",
        'hero_image' => '', 'cta_label' => 'Read the guide', 'cta_url' => '/m/shop.php', 'promo_code' => null, 'bundle_product_id' => null, 'promo_required' => 0,
        'segment_json' => '{"segment":"all","countries":[],"product_ids":[]}', 'send_at' => null, 'created_by' => 'ema-test', 'updated_by' => 'ema-test'], $more);
    $cols = array_keys($row);
    $vals = array_map(static fn($v) => $v === null ? 'NULL' : (is_int($v) ? (string)$v : ema_q($db, (string)$v)), array_values($row));
    $db->query('INSERT INTO m_email_campaigns ('.implode(',', $cols).') VALUES ('.implode(',', $vals).')');
    return (int)$db->insert_id;
};
$base = static fn(array $more = []): array => array_merge(['id' => 0, 'slug' => 'ema_test_check', 'name' => 'EMA test check', 'status' => 'draft', 'subject' => 'A note for you, {first}',
    'preheader' => 'Something new from Upward.', 'eyebrow' => '', 'heading' => 'Hello from Upward', 'body_html' => "We wrote a short guide.\n\nIt takes two minutes to read.",
    'hero_image' => '', 'cta_label' => 'Read the guide', 'cta_url' => '/m/shop.php', 'promo_code' => null, 'bundle_product_id' => null, 'promo_required' => 0,
    'segment_json' => '{"segment":"all","countries":[],"product_ids":[]}'], $more);
$has = static function (array $errors, string $needle): bool { foreach ($errors as $e) if (strpos($e, $needle) !== false) return true; return false; };

/* ---------- the admin pages, run as a separate request ---------- */
$hash = password_hash('ema-admin-password', PASSWORD_BCRYPT, ['cost' => 4]);
$operators = (string)json_encode([
    ['id' => 'ema-marketing', 'email' => 'ema-marketing@example.test', 'password_hash' => $hash, 'role' => 'marketing'],
    ['id' => 'ema-support', 'email' => 'ema-support@example.test', 'password_hash' => $hash, 'role' => 'support'],
    ['id' => 'ema-admin', 'email' => 'ema-admin@example.test', 'password_hash' => $hash, 'role' => 'admin'],
], JSON_UNESCAPED_SLASHES);
$harness = sys_get_temp_dir().DIRECTORY_SEPARATOR.'email-admin-harness-'.getmypid().'.php';
file_put_contents($harness, <<<'PHP'
<?php
$spec = json_decode((string)file_get_contents($argv[1]), true);
foreach ($spec['env'] as $key => $value) putenv($value === null ? $key : $key.'='.$value);
$_SERVER['REQUEST_METHOD'] = $spec['post'] ? 'POST' : 'GET';
$_SERVER['SCRIPT_NAME'] = $_SERVER['PHP_SELF'] = $_SERVER['REQUEST_URI'] = '/'.$spec['page'];
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
$_SERVER['HTTP_HOST'] = 'upward.test';
$_GET = $spec['get']; $_POST = $spec['post']; $_REQUEST = $_GET + $_POST; $_FILES = [];
$GLOBALS['upward_resend_transport'] = static fn(): array => [true, 'harness'];
require $spec['root'].'/m/inc/lib.php';
foreach ($spec['session'] as $key => $value) $_SESSION[$key] = $value;
chdir(dirname($spec['root'].'/'.$spec['page']));
require $spec['root'].'/'.$spec['page'];
PHP);
register_shutdown_function(static function () use ($harness): void { @unlink($harness); });
$csrf = 'emacsrf0123456789abcdef0123456789';
/* $env: extra variables for the request; a null value unsets one */
$page = static function (string $page, string $role, array $get = [], array $post = [], array $env = []) use ($harness, $operators, $csrf): string {
    $id = 'ema-'.$role;
    $session = ['m_admin' => 1, 'm_admin_last_seen' => time(), 'm_admin_authenticated_at' => time(), 'm_admin_operator_id' => $id, 'm_admin_role' => $role,
        'm_admin_email' => $id.'@example.test', 'm_admin_session_version' => 1, 'm_csrf' => $csrf];
    if ($post) $post['csrf'] = $csrf;
    $spec = ['root' => dirname(__DIR__), 'page' => $page, 'session' => $session, 'get' => $get, 'post' => $post,
        'env' => array_merge(['APP_ENV' => 'test', 'APP_URL' => (string)getenv('APP_URL'), 'APP_SECRET' => (string)getenv('APP_SECRET'), 'ADMIN_OPERATORS_JSON' => $operators], $env)];
    $file = tempnam(sys_get_temp_dir(), 'emaspec');
    file_put_contents($file, json_encode($spec, JSON_UNESCAPED_SLASHES));
    $out = []; exec(escapeshellarg(PHP_BINARY).' -d display_errors=1 '.escapeshellarg($harness).' '.escapeshellarg($file).' 2>&1', $out);
    @unlink($file);
    return implode("\n", $out);
};
$phpError = static fn(string $html): bool => preg_match('/(Warning|Fatal error|Notice|Deprecated|Parse error): /', $html) === 1;

/* ---------- 1. who may open the pages ---------- */
$refusals = 0;
foreach (['m/admin/emails.php', 'm/admin/campaigns.php'] as $p) {
    $out = $page($p, 'support');
    if (strpos($out, 'Every email Upward sends') === false && strpos($out, 'Edit, preview') === false
        && (strpos($out, 'Your operator role does not permit this admin route.') !== false || strpos($out, 'Marketing or admin role required.') !== false)) $refusals++;
}
ema_check('1: a support operator is refused Admin > Emails and Admin > Campaigns', $refusals === 2);
$markers = ['overview' => 'Each email, last 7 and 30 days', 'flows' => 'What sends it', 'switches' => 'Last 20 changes', 'preview' => 'Plain-text version',
    'test' => 'Tests left this hour', 'outbox' => 'Look up one exact address', 'gallery' => 'id="email-welcome"', 'settings' => 'Save settings'];
$opened = []; $bad = [];
foreach ($markers as $tab => $marker) {
    $out = $page('m/admin/emails.php', 'marketing', ['tab' => $tab]);
    if (strpos($out, 'Every email Upward sends, who gets it, and whether it is on.') !== false && strpos($out, $marker) !== false && !$phpError($out)) $opened[] = $tab;
    else $bad[] = $tab.': '.substr(strip_tags($out), 0, 200);
}
ema_check('1: a marketing operator opens all eight tabs of Admin > Emails, with no PHP warning', count($opened) === 8, implode(' | ', $bad));
$adminOverview = $page('m/admin/emails.php', 'admin');
$adminCampaigns = $page('m/admin/campaigns.php', 'admin');
ema_check('1: an admin opens Admin > Emails (Overview first) and Admin > Campaigns', strpos($adminOverview, 'Each email, last 7 and 30 days') !== false && strpos($adminCampaigns, 'Drafts never send until you schedule them.') !== false
    && !$phpError($adminOverview.$adminCampaigns), substr(strip_tags($adminCampaigns), 0, 300));

/* the seeded Father's Day draft ("For Dad") shows men, not the free guide's photo of a woman reading a bottle */
$fathersHero = (string)ema_scalar($db, "SELECT hero_image FROM m_email_campaigns WHERE slug='fathers_day'");
ema_check("1: the seeded Father's Day draft has the group photo with two men as its hero, not a woman reading a bottle", $fathersHero === 'people-challenge.jpg', $fathersHero);

/* ---------- 2. a campaign's blocking problems, scheduling in Central time, canceling ---------- */
$later = email_now()->modify('+3 days');
ema_check('2: a complete campaign has no blocking problem', campaign_validate($db, $base(), $later) === [], json_encode(campaign_validate($db, $base(), $later)));
$cases = [
    'no subject' => [['subject' => ''], 'Add a subject.'],
    'a long dash' => [['subject' => "Our guide \u{2014} out now"], 'Take the long dash out of the subject.'],
    'a disease word' => [['body_html' => 'This formula cures everything.'], 'never say a formula cures'],
    'an unknown merge tag' => [['body_html' => 'Use {coupon} today.'], 'which is not a merge tag'],
    'a button without a link' => [['cta_url' => ''], 'A button needs both a label and a link.'],
    'a button off the site' => [['cta_url' => 'https://example.com/deal'], 'The button link must be a page on this site'],
    'buyers with no product' => [['segment_json' => '{"segment":"bought","countries":[],"product_ids":[]}'], 'Pick at least one product'],
    'a code not in Admin > Promos' => [['promo_code' => 'EMANOPE99'], 'is not in Admin > Promos'],
    'an offer campaign with no offer' => [['promo_required' => 1], 'built around an offer'],
    'Brand Partner words to customers' => [['body_html' => 'Become a Brand Partner and grow with us.'], 'Brand Partner words belong only in emails to Brand Partners'],
    'a hero picture that is not there' => [['hero_image' => 'not-a-picture.jpg'], 'is not in m/assets/email'],
];
$missed = [];
foreach ($cases as $label => [$change, $needle]) {
    $errors = campaign_validate($db, $base($change), $later);
    if (!$has($errors, $needle)) $missed[] = $label.' => '.json_encode($errors);
}
$past = campaign_validate($db, $base(), email_now()->modify('-1 hour'));
if (!$has($past, 'Pick a send time in the future.')) $missed[] = 'a past time => '.json_encode($past);
ema_check('2: each blocking problem stops scheduling with its own message', !$missed, implode(' | ', $missed));
$partnerWords = campaign_validate($db, $base(['body_html' => 'Thank you for being a Brand Partner.', 'segment_json' => '{"segment":"partners","countries":["NG"],"product_ids":[]}']), $later);
ema_check('2: Brand Partner words are allowed in a campaign to Brand Partners', !$has($partnerWords, 'Brand Partner words'), json_encode($partnerWords));

$schedId = $campaign('ema_test_sched');
$badTime = campaign_schedule($db, $schedId, '2027-01-05 25:00', 'America/Chicago', 'ema-test');
$scheduled = campaign_schedule($db, $schedId, '2027-01-05 10:00', 'America/Chicago', 'ema-test');
$expected = (new DateTimeImmutable('2027-01-05 16:00:00', new DateTimeZone('UTC')))->setTimezone(email_db_zone())->format('Y-m-d H:i:s');
$row = campaign_get($db, $schedId);
ema_check('2: a date that does not exist is refused', !$badTime['ok'] && $has($badTime['errors'], 'Enter the send date and time.'), json_encode($badTime));
ema_check('2: 10:00 AM Central on Jan 5, 2027 is saved as 16:00 UTC in the database clock and the campaign is scheduled',
    $scheduled['ok'] && $scheduled['send_at'] === $expected && ($row['send_at'] ?? '') === $expected && ($row['status'] ?? '') === 'scheduled', json_encode([$scheduled, $expected, $row['send_at'] ?? null]));
ema_check('2: scheduling is written to the campaign history and the settings audit', (int)ema_scalar($db, "SELECT COUNT(*) FROM m_email_campaign_log WHERE campaign_id={$schedId} AND action='scheduled'") === 1
    && (int)ema_scalar($db, "SELECT COUNT(*) FROM m_settings_audit WHERE setting_key='email.campaign.ema_test_sched' AND changed_by='ema-test'") >= 1);
$again = campaign_schedule($db, $schedId, '2027-01-06 10:00', 'America/Chicago', 'ema-test');
ema_check('2: a campaign that is already scheduled cannot be scheduled again', !$again['ok'] && $has($again['errors'], 'Only a draft can be scheduled'));
$cancel = campaign_cancel($db, $schedId, 'ema-test');
$row = campaign_get($db, $schedId);
ema_check('2: canceling before it starts makes it a draft again with no send time', $cancel['ok'] && ($row['status'] ?? '') === 'draft' && $row['send_at'] === null, json_encode([$cancel, $row['status'] ?? null]));

/* ---------- 3. segments and countries ---------- */
$contacts([
    ['ema-test-seg-lead@example.test', 'ZY', 'granted', 0, null, '', 'granted'],
    ['ema-test-seg-cust@example.test', 'ZY', 'granted', 1, 10, '', 'granted'],
    ['ema-test-seg-lapsed@example.test', 'ZY', 'granted', 2, 120, '', 'granted'],
    ['ema-test-seg-buyer@example.test', 'ZY', 'granted', 1, 20, '', 'granted'],
]);
$db->query("INSERT INTO m_orders (ref,email,name,status,payment_status,total,amount_captured,sales_rate,currency,paid_at,created_at,price_channel,country_code,is_subscription)
    VALUES ('UP-EMA0001','ema-test-seg-buyer@example.test','Ada Tester','paid','captured',30,30,1,'USD',NOW()-INTERVAL 20 DAY,NOW()-INTERVAL 20 DAY,'retail','US',0)");
$db->query('INSERT INTO m_order_items (order_id,product_id,name,qty,price) VALUES ('.(int)$db->insert_id.','.EMA_PRODUCT.",'CardioFlow EMA',1,30)");
$count = static fn(string $segment, array $countries, array $ids = []): int => campaign_count($db, ['segment_json' => campaign_segment_json($segment, $countries, $ids)]);
$segments = ['all' => $count('all', ['ZY']), 'leads' => $count('leads', ['ZY']), 'customers' => $count('customers', ['ZY']), 'lapsed' => $count('lapsed', ['ZY']),
    'bought' => $count('bought', ['ZY'], [EMA_PRODUCT]), 'other country' => $count('all', ['ZX'])];
ema_check('3: segments and countries count the right people (all 4, leads 1, customers 3, lapsed 1, bought 1, another country 0)',
    $segments === ['all' => 4, 'leads' => 1, 'customers' => 3, 'lapsed' => 1, 'bought' => 1, 'other country' => 0], json_encode($segments));

/* ---------- 4. the campaigns job: 500 a run, picking up where it stopped, finishing as sent ---------- */
$people = [];
for ($i = 1; $i <= 520; $i++) $people[] = [sprintf('ema-test-c%04d@example.test', $i), 'ZZ', 'granted', 0, null, '', 'granted'];
$people[] = ['ema-test-x-withdrawn@example.test', 'ZZ', 'granted', 0, null, '', ['granted', 'withdrawn']];
$people[] = ['ema-test-x-noconsent@example.test', 'ZZ', 'withdrawn', 0, null, '', 'withdrawn'];
$people[] = ['ema-test-x-sunset@example.test', 'ZZ', 'granted', 0, null, 'sunset', 'granted'];
$people[] = ['ema-test-x-suppressed@example.test', 'ZZ', 'granted', 0, null, '', 'granted'];
$contacts($people);
$db->query("INSERT INTO m_suppress (email,reason,source) VALUES ('ema-test-x-suppressed@example.test','recipient_request','ema-test')");
ema_check('4: the audience counts 520: no consent, unsubscribed, suppressed and past the list check are left out', $count('all', ['ZZ']) === 520, (string)$count('all', ['ZZ']));
$jobId = $campaign('ema_test_job', ['status' => 'scheduled', 'segment_json' => campaign_segment_json('all', ['ZZ'], [])]);
$db->query("UPDATE m_email_campaigns SET send_at=NOW()-INTERVAL 1 MINUTE WHERE id={$jobId}");
$queued = static fn(): int => (int)ema_scalar($db, "SELECT COUNT(*) FROM m_email_queue WHERE dedupe_key LIKE 'campaign:{$jobId}:%'");
$log = [];
campaigns_job($db, $log);
$row = campaign_get($db, $jobId);
ema_check('4: the first run queues 500 and remembers where it stopped', $queued() === 500 && ($row['status'] ?? '') === 'sending' && (int)$row['queued_count'] === 500
    && $row['last_email'] === 'ema-test-c0500@example.test', json_encode([$queued(), $row['status'] ?? null, $row['queued_count'] ?? null, $row['last_email'] ?? null, $log]));
$log = [];
campaigns_job($db, $log);
$row = campaign_get($db, $jobId);
ema_check('4: the second run picks up after the 500th and finishes as sent with 520 queued', $queued() === 520 && ($row['status'] ?? '') === 'sent' && (int)$row['queued_count'] === 520,
    json_encode([$queued(), $row['status'] ?? null, $row['queued_count'] ?? null, $log]));
$skippedQueued = (int)ema_scalar($db, "SELECT COUNT(*) FROM m_email_queue WHERE to_email LIKE 'ema-test-x-%'");
ema_check('4: nobody without consent, unsubscribed, suppressed or past the list check gets it', $skippedQueued === 0, (string)$skippedQueued);
$one = ema_rows($db, "SELECT * FROM m_email_queue WHERE dedupe_key='campaign:{$jobId}:ema-test-c0001@example.test'")[0] ?? [];
$sendAt = email_moment((string)$row['send_at']);
ema_check('4: each email goes as the broadcast flow, priority 6, checked against the campaign at send time, expiring 2 days after the send time, its links tagged with the campaign',
    ($one['flow'] ?? '') === 'broadcast' && (int)($one['priority'] ?? 0) === 6 && ($one['check_ref'] ?? '') === 'campaign:'.$jobId
    && $sendAt && ($one['expires_at'] ?? '') === $sendAt->modify('+2 days')->format('Y-m-d H:i:s')
    && strpos((string)($one['html'] ?? ''), 'utm_campaign=ema_test_job') !== false && strpos((string)($one['subject'] ?? ''), 'A note for you, Ada') === 0,
    json_encode(array_intersect_key($one, array_flip(['flow', 'priority', 'check_ref', 'expires_at', 'subject']))));
$log = [];
campaigns_job($db, $log);
ema_check('4: a sent campaign is not picked up again', $queued() === 520 && in_array('Campaigns: none due', $log, true), json_encode($log));

/* a campaign canceled while sending takes its unsent emails off the queue, and the send-time check stops any left */
$stopId = $campaign('ema_test_stop', ['status' => 'scheduled', 'segment_json' => campaign_segment_json('all', ['ZY'], [])]);
$db->query("UPDATE m_email_campaigns SET send_at=NOW()-INTERVAL 1 MINUTE WHERE id={$stopId}");
$log = [];
campaigns_job($db, $log);
$db->query("UPDATE m_email_campaigns SET status='sending' WHERE id={$stopId}");
$stop = campaign_cancel($db, $stopId, 'ema-test');
$pulled = (int)ema_scalar($db, "SELECT COUNT(*) FROM m_email_queue WHERE dedupe_key LIKE 'campaign:{$stopId}:%' AND status='cancelled'");
$check = email_send_checks(['check_ref' => 'campaign:'.$stopId, 'flow' => 'broadcast', 'html' => 'x']);
ema_check('4: canceling a sending campaign takes its unsent emails off the queue and the send-time check refuses the rest', $stop['ok'] && $pulled === 4 && !$check['ok']
    && strpos($check['reason'], 'is cancelled') !== false, json_encode([$stop, $pulled, $check]));

/* a cancel that lands while a run is building its batch: the run (holding the row it read before the cancel) must not
   write 'sending' or 'sent' back over 'cancelled', so the emails it queued after the cancel are refused at send time */
$raceId = $campaign('ema_test_race', ['status' => 'sending', 'segment_json' => campaign_segment_json('all', ['ZY'], [])]);
$db->query("UPDATE m_email_campaigns SET send_at=NOW()-INTERVAL 1 MINUTE WHERE id={$raceId}");
$raceRow = campaign_get($db, $raceId);
$db->query("UPDATE m_email_campaigns SET status='cancelled' WHERE id={$raceId}");
$log = [];
campaign_run($db, $raceRow, $log);
$raceAfter = campaign_get($db, $raceId);
$raceCheck = email_send_checks(['check_ref' => 'campaign:'.$raceId, 'flow' => 'broadcast', 'html' => 'x']);
ema_check('4: a campaign canceled during a run stays cancelled, records no "sent", and the send-time check refuses what that run queued',
    ($raceAfter['status'] ?? '') === 'cancelled' && (int)ema_scalar($db, "SELECT COUNT(*) FROM m_email_campaign_log WHERE campaign_id={$raceId} AND action='sent'") === 0
    && !$raceCheck['ok'] && strpos($raceCheck['reason'], 'is cancelled') !== false, json_encode([$raceAfter['status'] ?? null, $raceCheck, $log]));

/* {days_left} is fixed at the send time: an email the frequency cap holds is dropped at the end of the send day (Central)
   instead of going a day or two later with a stale count */
$db->query("INSERT INTO m_promos (code,kind,value,label,active,ends_at) VALUES ('EMADAYS10','percent',10,'',1,NOW()+INTERVAL 6 DAY)");
$daysId = $campaign('ema_test_days', ['status' => 'scheduled', 'promo_code' => 'EMADAYS10', 'promo_required' => 1, 'subject' => '{days_left} days left, {first}',
    'body_html' => "Use code {code} for {promo_line}.\n\nOnly {days_left} days left.", 'segment_json' => campaign_segment_json('all', ['ZY'], [])]);
$db->query("UPDATE m_email_campaigns SET send_at=NOW()-INTERVAL 1 MINUTE WHERE id={$daysId}");
$log = [];
campaigns_job($db, $log);
$daysRow = campaign_get($db, $daysId);
$daysSend = email_moment((string)($daysRow['send_at'] ?? ''));
$dayEnd = $daysSend ? (new DateTimeImmutable($daysSend->setTimezone($chicago)->format('Y-m-d').' 23:59:59', $chicago))->setTimezone(email_db_zone())->format('Y-m-d H:i:s') : '';
$daysExpiry = array_values(array_unique(array_column(ema_rows($db, "SELECT expires_at FROM m_email_queue WHERE dedupe_key LIKE 'campaign:{$daysId}:%'"), 'expires_at')));
ema_check('4: a campaign using {days_left} expires at the end of its send day in Central time, not 2 days later',
    $dayEnd !== '' && $daysExpiry === [$dayEnd], json_encode([$daysExpiry, $dayEnd, $daysRow['status'] ?? null, $log]));

/* ---------- 5. a bundle campaign after the bundle has ended ---------- */
$bundleSetting = static function (string $ends) use ($db): void {
    setting_save($db, 'bundle.'.EMA_BUNDLE, ['percent' => 15, 'starts_at' => (new DateTimeImmutable('-10 days', new DateTimeZone('America/Chicago')))->format('Y-m-d H:i'), 'ends_at' => $ends, 'zone' => 'America/Chicago'], 'ema-test', 'email admin test');
    settings_all(true);
};
$bundleSetting((new DateTimeImmutable('+5 days', $chicago))->format('Y-m-d H:i'));
$liveErrors = campaign_validate($db, $base(['bundle_product_id' => EMA_BUNDLE, 'promo_required' => 1, 'cta_url' => '{bundle_url}']), email_now()->modify('+1 day'));
ema_check('5: a bundle campaign during the bundle has no bundle problem', !$has($liveErrors, 'bundle'), json_encode($liveErrors));
$bundleSetting((new DateTimeImmutable('-1 hour', $chicago))->format('Y-m-d H:i'));
$bundleId = $campaign('ema_test_bundle', ['bundle_product_id' => EMA_BUNDLE, 'promo_required' => 1, 'cta_url' => '{bundle_url}', 'segment_json' => campaign_segment_json('all', ['ZY'], [])]);
$refused = campaign_schedule($db, $bundleId, email_now()->modify('+1 day')->setTimezone($chicago)->format('Y-m-d H:i'), 'America/Chicago', 'ema-test');
ema_check('5: once the bundle has ended a bundle campaign cannot be scheduled', !$refused['ok'] && $has($refused['errors'], 'is not on sale at the send time'), json_encode($refused));
$db->query("UPDATE m_email_campaigns SET status='scheduled', send_at=NOW()-INTERVAL 1 MINUTE WHERE id={$bundleId}");
$log = [];
campaigns_job($db, $log);
$row = campaign_get($db, $bundleId);
$bundleQueued = (int)ema_scalar($db, "SELECT COUNT(*) FROM m_email_queue WHERE dedupe_key LIKE 'campaign:{$bundleId}:%'");
ema_check('5: a scheduled bundle campaign whose bundle ended goes back to a draft at send time and queues nothing', ($row['status'] ?? '') === 'draft' && $bundleQueued === 0
    && (int)ema_scalar($db, "SELECT COUNT(*) FROM m_email_campaign_log WHERE campaign_id={$bundleId} AND action='returned'") === 1, json_encode([$row['status'] ?? null, $bundleQueued, $log]));
$bundleCheck = email_send_checks(['check_ref' => 'bundle:'.EMA_BUNDLE, 'flow' => 'broadcast', 'html' => 'x']);
ema_check('5: an email already queued for the bundle is stopped at send time once the bundle has ended', !$bundleCheck['ok'] && strpos($bundleCheck['reason'], 'offer has ended') !== false, json_encode($bundleCheck));

/* ---------- 6. the program switches ---------- */
setting_save($db, 'ops.approved_marketing_programs', 'winback_v1,partner_notice_v1,legacy_x_v1', 'ema-test', 'email admin test');
$unset = ['APPROVED_MARKETING_PROGRAMS' => null];
$saved = $page('m/admin/emails.php', 'marketing', ['tab' => 'switches'], ['action' => 'switches', 'programs' => ['broadcast_v1', 'nurture_v1', 'birthday_v1']], $unset);
$value = json_decode((string)ema_scalar($db, "SELECT value_json FROM m_settings WHERE setting_key='ops.approved_marketing_programs'"), true);
$audit = ema_rows($db, "SELECT changed_by, reason FROM m_settings_audit WHERE setting_key='ops.approved_marketing_programs' ORDER BY id DESC LIMIT 1")[0] ?? [];
ema_check('6: saving the switches rebuilds the list from the boxes ticked, keeping names no email uses', $value === 'nurture_v1,birthday_v1,broadcast_v1,partner_notice_v1,legacy_x_v1'
    && strpos($saved, 'Switched on: nurture_v1, birthday_v1, broadcast_v1. Switched off: winback_v1.') !== false, json_encode($value).' '.substr(strip_tags($saved), 0, 300));
ema_check('6: the change is in the settings audit with the operator', ($audit['changed_by'] ?? '') === 'ema-marketing' && ($audit['reason'] ?? '') === 'Admin > Emails > Switches', json_encode($audit));
$shown = $page('m/admin/emails.php', 'marketing', ['tab' => 'switches'], [], $unset);
ema_check('6: the last changes list who switched what on and off', strpos($shown, 'ema-marketing') !== false && strpos($shown, 'nurture_v1, birthday_v1, broadcast_v1') !== false);
$server = ['APPROVED_MARKETING_PROGRAMS' => 'broadcast_v1'];
$readOnly = $page('m/admin/emails.php', 'marketing', ['tab' => 'switches'], [], $server);
$refusedSave = $page('m/admin/emails.php', 'marketing', ['tab' => 'switches'], ['action' => 'switches', 'programs' => ['winback_v1']], $server);
$after = json_decode((string)ema_scalar($db, "SELECT value_json FROM m_settings WHERE setting_key='ops.approved_marketing_programs'"), true);
ema_check('6: when the server sets APPROVED_MARKETING_PROGRAMS the switches are read-only with the server note, and a save is refused',
    strpos($readOnly, 'Set on the server. Change APPROVED_MARKETING_PROGRAMS in Railway to change this.') !== false && strpos($readOnly, ' disabled aria-label="broadcast_v1"') !== false
    && strpos($readOnly, 'Save switches') === false && strpos($refusedSave, 'Nothing was saved.') !== false && $after === $value, substr(strip_tags($refusedSave), 0, 300));
$supportSave = $page('m/admin/emails.php', 'support', ['tab' => 'switches'], ['action' => 'switches', 'programs' => ['winback_v1']], $unset);
$after = json_decode((string)ema_scalar($db, "SELECT value_json FROM m_settings WHERE setting_key='ops.approved_marketing_programs'"), true);
ema_check('6: a support operator cannot change the switches', $after === $value && strpos($supportSave, 'Switched on') === false);

/* ---------- 7. the outbox ---------- */
$outbox = $page('m/admin/emails.php', 'marketing', ['tab' => 'outbox', 'flow_filter' => 'broadcast']);
ema_check('7: the outbox lists the latest emails with every address masked', strpos($outbox, 'e***@e***.test') !== false && strpos($outbox, 'ema-test-c') === false && !$phpError($outbox),
    substr(strip_tags($outbox), 0, 300));
$auditBefore = (int)ema_scalar($db, "SELECT COUNT(*) FROM m_settings_audit WHERE setting_key='email.outbox_lookup'");
$lookup = $page('m/admin/emails.php', 'marketing', ['tab' => 'outbox'], ['action' => 'lookup', 'address' => 'ema-test-c0001@example.test']);
$lookupAudit = ema_rows($db, "SELECT new_value_json, changed_by, reason FROM m_settings_audit WHERE setting_key='email.outbox_lookup' ORDER BY id DESC LIMIT 1")[0] ?? [];
ema_check('7: looking up one exact address shows its emails, masked, and is recorded in the settings audit', strpos($lookup, 'Emails to e***@e***.test') !== false
    && strpos($lookup, 'A note for you, Ada') !== false && strpos($lookup, 'ema-test-c0001') === false
    && (int)ema_scalar($db, "SELECT COUNT(*) FROM m_settings_audit WHERE setting_key='email.outbox_lookup'") === $auditBefore + 1
    && ($lookupAudit['new_value_json'] ?? '') === '"e***@e***.test"' && ($lookupAudit['changed_by'] ?? '') === 'ema-marketing' && ($lookupAudit['reason'] ?? '') === 'outbox lookup',
    json_encode($lookupAudit).' '.substr(strip_tags($lookup), 0, 300));
$badLookup = $page('m/admin/emails.php', 'marketing', ['tab' => 'outbox'], ['action' => 'lookup', 'address' => 'ema-test-c0001']);
ema_check('7: a lookup of something that is not one complete address is refused and not recorded', strpos($badLookup, 'Enter one complete email address to look up.') !== false
    && (int)ema_scalar($db, "SELECT COUNT(*) FROM m_settings_audit WHERE setting_key='email.outbox_lookup'") === $auditBefore + 1);

/* ---------- 8. test sends ---------- */
$testTab = $page('m/admin/emails.php', 'marketing', ['tab' => 'test']);
$first = $page('m/admin/emails.php', 'marketing', ['tab' => 'test'], ['action' => 'test', 'flow' => 'winback', 'cc' => 'US', 'to' => 'ema-test-owner@example.test']);
$testRow = ema_rows($db, "SELECT flow, subject, step_key FROM m_email_queue WHERE to_email='ema-test-owner@example.test' ORDER BY id DESC LIMIT 1")[0] ?? [];
ema_check('8: a test send goes to the typed address as account_email_test with [TEST] in the subject, and the tests left go down by one',
    strpos($testTab, 'Tests left this hour: <b>20</b>') !== false && (strpos($first, 'Test queued to ema-test-owner@example.test') !== false || strpos($first, 'Test sent to ema-test-owner@example.test') !== false)
    && ($testRow['flow'] ?? '') === 'account_email_test' && strpos((string)($testRow['subject'] ?? ''), '[TEST] ') === 0 && ($testRow['step_key'] ?? '') === 'winback'
    && strpos($first, 'Tests left this hour: <b>19</b>') !== false, json_encode($testRow).' '.substr(strip_tags($first), 0, 300));
$partnerTest = $page('m/admin/emails.php', 'marketing', ['tab' => 'test'], ['action' => 'test', 'flow' => 'po_day1', 'cc' => 'US', 'to' => 'ema-test-owner@example.test']);
ema_check('8: a Brand Partner email cannot be tested for a US reader', strpos($partnerTest, 'No test was sent: Brand Partner program countries only') !== false);
$db->query("UPDATE m_rate SET hits=20 WHERE rkey='email-test:ema-marketing'");
$limited = $page('m/admin/emails.php', 'marketing', ['tab' => 'test'], ['action' => 'test', 'flow' => 'winback', 'cc' => 'US', 'to' => 'ema-test-owner@example.test']);
$testCount = (int)ema_scalar($db, "SELECT COUNT(*) FROM m_email_queue WHERE to_email='ema-test-owner@example.test'");
ema_check('8: after 20 tests in an hour the next is refused and the button is off', strpos($limited, 'You have sent 20 tests in the last hour. Try again later.') !== false
    && strpos($limited, 'Tests left this hour: <b>0</b>') !== false && strpos($limited, 'Send test</button>') !== false && strpos($limited, ' disabled>Send test') !== false && $testCount === 1,
    $testCount.' '.substr(strip_tags($limited), 0, 300));

/* ---------- clean up ---------- */
$cleanup();
if ($keptPrograms === null) $db->query("DELETE FROM m_settings WHERE setting_key='ops.approved_marketing_programs'");
else $db->query('UPDATE m_settings SET value_json='.ema_q($db, (string)$keptPrograms)." WHERE setting_key='ops.approved_marketing_programs'");
settings_all(true);
ema_check('the test leaves no ema-test rows behind', (int)ema_scalar($db, "SELECT COUNT(*) FROM m_email_queue WHERE to_email LIKE 'ema-test-%'") === 0
    && (int)ema_scalar($db, "SELECT COUNT(*) FROM m_email_campaigns WHERE slug LIKE 'ema\\_test\\_%'") === 0);

echo $failures === 0 ? "\nEMAIL ADMIN INTEGRATION PASS\n" : "\n{$failures} EMAIL ADMIN INTEGRATION FAILURE(S)\n";
exit($failures === 0 ? 0 : 1);
