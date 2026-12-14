<?php
declare(strict_types=1);

/*
 * The customer, event and Brand Partner emails (feat/emails, group 3) against a real database: first purchase to habit,
 * the reorder reminders, the thank-you notes, the challenge emails, Brand Partner questions from the contact form,
 * partner onboarding, the partner birthday note, and every template of the group for a reader in the United States and
 * one in Nigeria. Nothing reaches the email service: sends go through the $GLOBALS['upward_resend_transport'] hook.
 * Every address the test writes starts with 'emc-test-', and the test removes its own rows (and puts back every setting
 * and country it changes) at the start and the end. Time moves by handing journey_advance() the moment a step is due,
 * or by writing the dates the scans read (paid, delivered, created) in the past.
 */
putenv('APP_ENV=test');
putenv('APP_URL=http://upward.test');
putenv('APP_SECRET=emc-ci-secret-0123456789abcdefghijklmnop');   /* 40 characters */
putenv('EMAIL_SENDING_ENABLED=1');
putenv('RESEND_API_KEY=test');
putenv('RESEND_FROM=Upward <hello@upward.test>');
const EMC_PROGRAMS = 'post_purchase_v1,replenishment_v1,replenishment2_v1,milestones_v1,partner_applicant_v1,partner_onboarding_v1,partner_birthday_v1,birthday_v1';
putenv('APPROVED_MARKETING_PROGRAMS='.EMC_PROGRAMS);
putenv('LIFECYCLE_SCANS=1');
putenv('PARTNER_EMAIL_ENABLED=1');
foreach (['CHALLENGES_ENABLED', 'CHALLENGE_ENROLLMENT_ENABLED', 'SUBSCRIPTIONS_ENABLED', 'PROMOTIONS_ENABLED', 'COMMISSIONS_ENABLED'] as $__name) putenv($__name.'=0');
foreach (['PUBLIC_PRODUCT_IDS', 'WELCOME_OFFER_CODE', 'PAYSTACK_SECRET_KEY', 'PAYSTACK_PUBLIC_KEY', 'PAYPAL_CLIENT_ID', 'PAYPAL_SECRET', 'PAYPAL_WEBHOOK_ID', 'PAYPAL_MERCHANT_ID'] as $__name) putenv($__name);
putenv('CHALLENGE_APPROVAL_REF=OWNER-APPROVED-2026-07-28');
putenv('CHALLENGE_PRIVACY_REF=challenge-privacy-2026-07-28');
putenv('CHALLENGE_COMMUNITY_APPROVAL_REF=community-2026-07-28');
$_SERVER['REMOTE_ADDR'] = '203.0.113.93';
require_once __DIR__.'/../m/inc/lib.php';
require_once __DIR__.'/../m/inc/mailer.php';
require_once __DIR__.'/../m/inc/offers.php';
require_once __DIR__.'/../m/inc/content.php';
require_once __DIR__.'/../m/inc/smartship.php';
require_once __DIR__.'/../m/inc/challenges.php';
require_once __DIR__.'/../m/inc/person_auth.php';

$db = db();
if (!$db) { fwrite(STDERR, "FAIL - integration database unavailable\n"); exit(1); }
$failures = 0;
function emc_check(string $name, bool $ok, string $detail = ''): void
{
    global $failures;
    echo ($ok ? 'PASS' : 'FAIL')." - {$name}".(!$ok && $detail !== '' ? " [{$detail}]" : '')."\n";
    if (!$ok) $failures++;
}
function emc_scalar(mysqli $db, string $sql) { $r = $db->query($sql); $row = $r ? $r->fetch_row() : null; return $row ? $row[0] : null; }
function emc_rows(mysqli $db, string $sql): array { $r = $db->query($sql); return $r ? $r->fetch_all(MYSQLI_ASSOC) : []; }
function emc_q(mysqli $db, string $value): string { return "'".$db->real_escape_string($value)."'"; }
function emc_addr(string $tag): string { return 'emc-test-'.$tag.'@example.test'; }
/* "2027-01-05 09:00": a database time in a zone */
function emc_local(?string $dbTime, string $zone = 'America/Chicago'): string
{
    $moment = $dbTime ? email_moment($dbTime) : null;
    return $moment ? $moment->setTimezone(new DateTimeZone($zone))->format('Y-m-d H:i') : '';
}
/* the morning send hour N days after a database time, in a zone */
function emc_day(string $dbTime, int $days, string $zone = 'America/Chicago'): string
{
    return email_moment($dbTime)->setTimezone(new DateTimeZone($zone))->setTime(0, 0)->modify('+'.$days.' days')->setTime(9, 0)->format('Y-m-d H:i');
}

/* every send is caught here */
$sent = [];
$GLOBALS['upward_resend_transport'] = static function (string $to, string $subject, string $ref) use (&$sent): array {
    $sent[] = ['to' => $to, 'subject' => $subject, 'ref' => $ref];
    return [true, 'emc_'.bin2hex(random_bytes(6))];
};
/* no quiet hours; the morning send hour is 9 */
$GLOBALS['upward_email_quiet_hours'] = [0, 0, 9];
$chicago = new DateTimeZone('America/Chicago');

/* products and guest accounts as the other tests make them (a fresh test database has neither table) */
$db->query("CREATE TABLE IF NOT EXISTS eshop_products (product_id BIGINT NOT NULL PRIMARY KEY, product_name VARCHAR(190) NOT NULL DEFAULT '', price DECIMAL(10,2) NOT NULL DEFAULT 0, dp DECIMAL(10,2) NOT NULL DEFAULT 0, points DECIMAL(12,4) NOT NULL DEFAULT 0, bv DECIMAL(12,4) NOT NULL DEFAULT 0, qty INT NOT NULL DEFAULT 0, image VARCHAR(255) NOT NULL DEFAULT '', description TEXT NULL, category VARCHAR(80) NOT NULL DEFAULT '', status VARCHAR(4) NOT NULL DEFAULT '1', sku VARCHAR(80) NOT NULL DEFAULT '', is_pack TINYINT NOT NULL DEFAULT 0, pack_pv DECIMAL(12,4) NOT NULL DEFAULT 0, product_type TINYINT NOT NULL DEFAULT 0)");
$db->query("CREATE TABLE IF NOT EXISTS guest_registration (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, user_id VARCHAR(110) NOT NULL, ref_id VARCHAR(110) NOT NULL DEFAULT '', nom_id VARCHAR(110) NOT NULL DEFAULT '',
  username VARCHAR(190) NOT NULL, password VARCHAR(255) NOT NULL, first_name VARCHAR(100) NOT NULL DEFAULT '', last_name VARCHAR(100) NOT NULL DEFAULT '',
  email VARCHAR(190) NOT NULL, telephone VARCHAR(60) NOT NULL DEFAULT '', dob DATE NULL, admin_status VARCHAR(10) NOT NULL DEFAULT '0', user_status VARCHAR(10) NOT NULL DEFAULT '0',
  registration_date DATETIME NOT NULL, reg_from VARCHAR(40) NOT NULL DEFAULT '', UNIQUE KEY uq_guest_user_id(user_id), UNIQUE KEY uq_guest_email(email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

const EMC_GLUCOSE = 905501; const EMC_CARDIO = 905502; const EMC_DETOX = 905503; const EMC_ONFIRE = 905504; const EMC_PACK = 905505;
$cleanup = static function () use ($db): void {
    $db->query("DELETE FROM m_subscription_items WHERE subscription_id IN (SELECT id FROM (SELECT id FROM m_subscriptions WHERE email LIKE 'emc-test-%') s)");
    foreach (['m_email_queue' => 'to_email', 'm_marketing_consent_events' => 'email', 'm_suppress' => 'email', 'm_crm_contacts' => 'email',
        'm_lifecycle_enrollments' => 'email', 'm_lifecycle_events' => 'email', 'm_subscriptions' => 'email', 'm_partner_interest' => 'email',
        'm_challenge_enrollments' => 'email', 'guest_registration' => 'email'] as $table => $column) {
        $db->query("DELETE FROM {$table} WHERE {$column} LIKE 'emc-test-%'");
    }
    $db->query("DELETE FROM m_email_queue WHERE flow='account_contact_message' AND reply_to LIKE 'emc-test-%'");
    $db->query("DELETE FROM m_order_items WHERE order_id IN (SELECT id FROM (SELECT id FROM m_orders WHERE ref LIKE 'UP-EMC%' OR email LIKE 'emc-test-%') o)");
    $db->query("DELETE FROM m_orders WHERE ref LIKE 'UP-EMC%' OR email LIKE 'emc-test-%'");
    $db->query("DELETE FROM m_fulfillment_actions WHERE order_ref LIKE 'UP-EMC%'");
    $db->query("DELETE FROM m_member_profiles WHERE member_id LIKE 'EMC-%'");
    $db->query("DELETE FROM m_people WHERE person_ref LIKE 'PER-EMC-%'");
    $db->query("DELETE FROM m_rate WHERE rkey='contact-form:203.0.113.93' OR rkey LIKE 'contact-email:%'");
    $db->query('DELETE FROM eshop_products WHERE product_id IN ('.EMC_GLUCOSE.','.EMC_CARDIO.','.EMC_DETOX.','.EMC_ONFIRE.','.EMC_PACK.')');
};
$cleanup();
$db->query("INSERT INTO eshop_products (product_id,product_name,price,qty,status,sku) VALUES
    (".EMC_GLUCOSE.",'GlucoseMax',30,50,'1','UPW-GLUCOSEMAX-60'),(".EMC_CARDIO.",'CardioFlow',30,50,'1','UPW-CARDIOFLOW-60'),
    (".EMC_DETOX.",'MaxDetox',30,50,'1','UPW-MAXDETOX-60'),(".EMC_ONFIRE.",'OnFire',30,50,'1','UPW-ONFIRE-60')");
$db->query("INSERT INTO eshop_products (product_id,product_name,price,qty,status,sku,is_pack,pack_pv) VALUES (".EMC_PACK.",'EMC Starter Pack',150,50,'1','UPW-EMC-PACK',1,100)");

/* ---------- 7 (first part, before anything reads the signed-in user): joining a challenge ---------- */
$challengeEmail = 'emc-test-challenge@example.test';
putenv('CHALLENGES_ENABLED=1'); putenv('CHALLENGE_ENROLLMENT_ENABLED=1');
[$registered] = auth_register(['first_name' => 'Taylor', 'last_name' => 'Test', 'email' => $challengeEmail, 'password' => 'ChallengePass!2345', 'source' => 'challenge']);
[$joined, $joinMessage, $joinedRow] = $registered ? challenge_enroll('move-nourish-14', 'Taylor T.', true, true) : [false, 'not registered', null];
$challengeId = (int)($joinedRow['id'] ?? 0);
$customerSession = array_filter($_SESSION ?? [], 'is_scalar');   /* the signed-in customer, for the account page below */
putenv('CHALLENGES_ENABLED=0'); putenv('CHALLENGE_ENROLLMENT_ENABLED=0');

/* the settings and countries this test changes, put back at the end */
$keptSettings = [];
foreach (['email.cap_day', 'email.cap_week', 'email.partner_onboarding_from', 'payments.paypal_vault_verified', 'pricing.customer_smartship_discount_percent'] as $key) {
    $keptSettings[$key] = emc_scalar($db, 'SELECT value_json FROM m_settings WHERE setting_key='.emc_q($db, $key));
}
setting_save($db, 'email.cap_day', 0, 'emc-test', 'email customers test');
setting_save($db, 'email.cap_week', 0, 'emc-test', 'email customers test');
settings_all(true);
$ngBefore = emc_rows($db, "SELECT enabled, brand_partner_program FROM m_countries WHERE country_code='NG'")[0] ?? null;
$db->query("UPDATE m_countries SET enabled=1, brand_partner_program=1 WHERE country_code='NG'");
countries_all(false, true);

$consent = static function (string $email): void { consent_record($email, true, 'emc-test'); };
$setCountry = static function (string $email, string $cc) use ($db): void {
    $currency = $cc === 'NG' ? 'NGN' : 'USD';
    $db->query("UPDATE m_crm_contacts SET country_code='{$cc}', currency='{$currency}' WHERE email=".emc_q($db, $email));
};
$queueRows = static fn(string $email, string $flow = ''): array => emc_rows($db, 'SELECT * FROM m_email_queue WHERE to_email='.emc_q($db, $email).($flow !== '' ? ' AND flow='.emc_q($db, $flow) : '').' ORDER BY id');
$flowsOf = static fn(string $email): array => array_column($queueRows($email), 'flow');
$enrollment = static fn(string $email, string $journey, ?string $anchor = null): ?array => emc_rows($db, 'SELECT * FROM m_lifecycle_enrollments WHERE email='.emc_q($db, $email)
    .' AND program_key='.emc_q($db, $journey).($anchor !== null ? ' AND anchor_ref='.emc_q($db, $anchor) : '').' ORDER BY id DESC LIMIT 1')[0] ?? null;
$skipped = static fn(string $email, string $flow): string => (string)emc_scalar($db, 'SELECT detail_code FROM m_lifecycle_events WHERE email='.emc_q($db, $email).' AND step_key='.emc_q($db, $flow)." AND event_type='skipped' ORDER BY id DESC LIMIT 1");
/* moves an active series one step on, at the moment its next step is due */
$advance = static function (string $email, string $journey, ?string $anchor = null) use ($db, $enrollment): array {
    $row = $enrollment($email, $journey, $anchor);
    if (!$row || $row['status'] !== 'active' || empty($row['next_action_at'])) return [0, 0, 0];
    return journey_advance($db, $row, email_moment((string)$row['next_action_at']));
};
$advanceAll = static function (string $email, string $journey, ?string $anchor = null) use ($advance, $enrollment): void {
    for ($i = 0; $i < 12; $i++) {
        $row = $enrollment($email, $journey, $anchor);
        if (!$row || $row['status'] !== 'active') return;
        $advance($email, $journey, $anchor);
    }
};
/* a paid order: $lines are [pid, name, qty]; $ago is a MySQL interval ('9 DAY') */
$order = static function (string $ref, string $email, string $ago, array $lines, string $cc = 'US') use ($db): int {
    $currency = $cc === 'NG' ? 'NGN' : 'USD';
    $db->query("INSERT INTO m_orders (ref,email,name,status,payment_status,total,amount_captured,sales_rate,currency,paid_at,created_at,price_channel,country_code,is_subscription)
        VALUES (".emc_q($db, $ref).",".emc_q($db, $email).",'Ada Okafor','paid','captured',30,30,1,'{$currency}',NOW()-INTERVAL {$ago},NOW()-INTERVAL {$ago},'retail','{$cc}',0)");
    $oid = (int)$db->insert_id;
    foreach ($lines as [$pid, $name, $qty]) $db->query("INSERT INTO m_order_items (order_id,product_id,name,qty,price) VALUES ({$oid},{$pid},".emc_q($db, $name).",{$qty},30)");
    return $oid;
};
/* the Orders page marking an order delivered $ago ago */
$deliver = static function (string $ref, string $ago) use ($db): void {
    $db->query("INSERT INTO m_fulfillment_actions (action_ref,order_ref,action_type,from_stage,to_stage,actor_id,created_at)
        VALUES ('FA-EMC-".bin2hex(random_bytes(8))."',".emc_q($db, $ref).",'stage','shipped','delivered','emc-test',NOW()-INTERVAL {$ago})");
};
/* a Brand Partner record: member EMC-<id>, created $ago ago, profile country $cc ('' for none) */
$partner = static function (string $id, string $email, string $ago, string $cc, string $dob = '') use ($db): string {
    $member = 'EMC-'.$id;
    $db->query("INSERT INTO m_people (person_ref,account_kind,legacy_distributor_id,canonical_email,email_sha256,display_name,status,source_record_sha256,created_at)
        VALUES ('PER-EMC-{$id}','distributor','{$member}',".emc_q($db, $email).",'".hash('sha256', $email)."','Chidi Okafor','active','".hash('sha256', $member)."',NOW()-INTERVAL {$ago})");
    if ($cc !== '') $db->query("INSERT INTO m_member_profiles (member_id,country_code,date_of_birth,updated_by) VALUES ('{$member}','{$cc}',".($dob !== '' ? emc_q($db, $dob) : 'NULL').",'emc-test')");
    return $member;
};
$productRow = static fn(int $pid): array => emc_rows($db, 'SELECT * FROM eshop_products WHERE product_id='.$pid)[0] ?? [];
$line = static function (int $pid, int $qty = 1) use ($productRow): array {
    $row = $productRow($pid);
    return ['pid' => $pid, 'name' => (string)$row['product_name'], 'qty' => $qty, 'row' => $row, 'sku' => facts_sku($row), 'program' => product_program($row)];
};

/* the pages, run in their own PHP process: GET or POST, with a session */
$page = static function (string $page, array $session = [], array $get = []): string {
    $root = dirname(__DIR__);
    $spec = ['root' => $root, 'page' => $page, 'session' => $session, 'get' => $get, 'method' => 'GET',
        'env' => ['APP_ENV' => 'test', 'APP_URL' => (string)getenv('APP_URL'), 'APP_SECRET' => (string)getenv('APP_SECRET'), 'APPROVED_MARKETING_PROGRAMS' => EMC_PROGRAMS]];
    $specFile = tempnam(sys_get_temp_dir(), 'emcspec');
    file_put_contents($specFile, json_encode($spec, JSON_UNESCAPED_SLASHES));
    $harness = sys_get_temp_dir().DIRECTORY_SEPARATOR.'email-customers-harness-'.getmypid().'.php';
    if (!is_file($harness)) {
        file_put_contents($harness, <<<'PHP'
<?php
$spec = json_decode((string)file_get_contents($argv[1]), true);
foreach ($spec['env'] as $key => $value) putenv($key.'='.$value);
$_SERVER['REQUEST_METHOD'] = $spec['method'];
$_SERVER['SCRIPT_NAME'] = '/'.$spec['page'];
$_SERVER['PHP_SELF'] = '/'.$spec['page'];
$_SERVER['REQUEST_URI'] = '/'.$spec['page'];
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
$_SERVER['HTTP_HOST'] = 'upward.test';
$_GET = $spec['get'];
$_POST = [];
$_REQUEST = $_GET;
$_FILES = [];
require $spec['root'].'/m/inc/lib.php';
foreach ($spec['session'] as $key => $value) $_SESSION[$key] = $value;
chdir(dirname($spec['root'].'/'.$spec['page']));
require $spec['root'].'/'.$spec['page'];
PHP);
    }
    $out = []; exec(escapeshellarg(PHP_BINARY).' -d display_errors=1 '.escapeshellarg($harness).' '.escapeshellarg($specFile).' 2>&1', $out);
    @unlink($specFile);
    return implode("\n", $out);
};
register_shutdown_function(static function (): void { @unlink(sys_get_temp_dir().DIRECTORY_SEPARATOR.'email-customers-harness-'.getmypid().'.php'); });

/* ---------- the orders the first-purchase and reorder checks read ---------- */
$e1 = emc_addr('habit'); $e2 = emc_addr('detox'); $e3 = emc_addr('off'); $e4 = emc_addr('onfire');
foreach ([$e1, $e2, $e3, $e4] as $who) $consent($who);
$order('UP-EMC1A', $e1, '9 DAY', [[EMC_GLUCOSE, 'GlucoseMax', 1]]);   $deliver('UP-EMC1A', '1 DAY');
$order('UP-EMC1B', $e1, '2 DAY', [[EMC_GLUCOSE, 'GlucoseMax', 1]]);   $deliver('UP-EMC1B', '1 DAY');
$order('UP-EMC2', $e2, '6 DAY', [[EMC_DETOX, 'MaxDetox', 1]]);        $deliver('UP-EMC2', '2 DAY');
$order('UP-EMC3', $e3, '6 DAY', [[EMC_CARDIO, 'CardioFlow', 1]]);     $deliver('UP-EMC3', '1 DAY');
$order('UP-EMC4', $e4, '6 DAY', [[EMC_ONFIRE, 'OnFire', 1]]);         $deliver('UP-EMC4', '1 DAY');
$log = [];
journey_scan_post_purchase($db, $log);
$started = array_map(static fn($who) => (int)emc_scalar($db, "SELECT COUNT(*) FROM m_lifecycle_enrollments WHERE program_key='post_purchase' AND email=".emc_q($db, $who)), [$e1, $e2, $e3, $e4]);

/* ---------- 1. week one ---------- */
$advance($e1, 'post_purchase', 'UP-EMC1A');
$en1 = $enrollment($e1, 'post_purchase', 'UP-EMC1A');
$week1 = $queueRows($e1, 'pp_week1')[0] ?? null;
$glucose = $productRow(EMC_GLUCOSE);
$use1 = email_label_use($glucose);
[, $weekText] = email_cust_expect('UPW-GLUCOSEMAX-60', 'week');
$advance($e1, 'post_purchase', 'UP-EMC1B');
emc_check('1: week one goes at 09:00 local seven days after delivery for a first-time GlucoseMax, with the label directions once (not the product page\'s first-week text, which repeats them with "before you start"); a later order of the same bottle gets none',
    $started === [2, 1, 1, 1] && $week1 && $en1 && emc_local((string)$week1['scheduled_at']) === emc_day((string)$en1['enrolled_at'], 7)
    && (string)$week1['subject'] === 'Week one with GlucoseMax' && $use1 !== '' && strpos((string)$week1['html'], eu_text($use1)) !== false
    && $weekText !== '' && strpos((string)$week1['html'], eu_text($weekText)) === false && stripos((string)$week1['html'], 'before you start') === false
    && strpos((string)$week1['html'], 'Give it time') === false && strpos((string)$week1['check_ref'], 'order:UP-EMC1A') !== false
    && count($queueRows($e1, 'pp_week1')) === 1 && $skipped($e1, 'pp_week1') === 'condition',
    json_encode([$started, $week1['subject'] ?? null, emc_local($week1['scheduled_at'] ?? null), $en1 ? emc_day((string)$en1['enrolled_at'], 7) : null, $skipped($e1, 'pp_week1'), implode(' / ', $log)]));

/* ---------- 2. the first month, and a MaxDetox order ---------- */
$advance($e1, 'post_purchase', 'UP-EMC1A');   /* day 8: the short-program step does not apply */
$advance($e1, 'post_purchase', 'UP-EMC1A');   /* day 21 */
$month1 = $queueRows($e1, 'pp_month1')[0] ?? null;
[, $monthText] = email_cust_expect('UPW-GLUCOSEMAX-60', 'month');
$advanceAll($e2, 'post_purchase', 'UP-EMC2');
$en2 = $enrollment($e2, 'post_purchase', 'UP-EMC2');
$done2 = $queueRows($e2, 'pp_detox_done')[0] ?? null;
$next2 = $queueRows($e2, 'detox_next_window')[0] ?? null;
$rule = program_rule(product_program($productRow(EMC_DETOX)));
emc_check('2: the first month on day 21 carries the first month from the product page and a pairing card priced in dollars; a MaxDetox order gets the end of its program on day 8 with the label rule, no first month, and the next window on day 49',
    $month1 && emc_local((string)$month1['scheduled_at']) === emc_day((string)$en1['enrolled_at'], 21) && strpos((string)$month1['html'], 'Pairs well with') !== false
    && strpos((string)$month1['html'], '$') !== false && $monthText !== '' && strpos((string)$month1['html'], eu_text(rtrim($monthText, '.'))) !== false
    && strpos((string)$month1['html'], 'ran out around') !== false
    && $done2 && strpos((string)$done2['html'], eu_text($rule)) !== false && (string)$done2['subject'] === 'You finished your 7 days of MaxDetox'
    && emc_local((string)$done2['scheduled_at']) === emc_day((string)$en2['enrolled_at'], 8)
    && $queueRows($e2, 'pp_month1') === [] && $queueRows($e2, 'pp_week1') === []
    && $next2 && emc_local((string)$next2['scheduled_at']) === emc_day((string)$en2['enrolled_at'], 49)
    && strpos((string)$next2['check_ref'], 'stock:'.EMC_DETOX) !== false && strpos((string)$next2['check_ref'], 'reorder:'.EMC_DETOX.':UP-EMC2') !== false
    && ($en2['status'] ?? '') === 'completed',
    json_encode([$month1['subject'] ?? null, $done2['subject'] ?? null, $next2['check_ref'] ?? null, $flowsOf($e2), $en2['status'] ?? null]));

/* ---------- 3. the program switched off ---------- */
putenv('APPROVED_MARKETING_PROGRAMS='.str_replace('post_purchase_v1,', '', EMC_PROGRAMS));
$advanceAll($e3, 'post_purchase', 'UP-EMC3');
putenv('APPROVED_MARKETING_PROGRAMS='.EMC_PROGRAMS);
$en3 = $enrollment($e3, 'post_purchase', 'UP-EMC3');
emc_check('3: with post_purchase_v1 off nothing is queued and the series still runs to its end',
    $queueRows($e3) === [] && ($en3['status'] ?? '') === 'completed' && $skipped($e3, 'pp_week1') === 'program off' && $skipped($e3, 'pp_month1') === 'program off',
    json_encode([$flowsOf($e3), $en3['status'] ?? null, $skipped($e3, 'pp_week1')]));

/* ---------- 4. OnFire ---------- */
$advance($e4, 'post_purchase', 'UP-EMC4');
$week4 = (string)($queueRows($e4, 'pp_week1')[0]['html'] ?? '');
emc_check('4: an email naming OnFire says "as part of a diet and exercise program" and carries the weight-loss footer line',
    $week4 !== '' && strpos($week4, 'as part of a diet and exercise program') !== false
    && strpos($week4, 'Weight-loss statements apply to use as part of a diet and exercise program.') !== false
    && strpos($week4, 'These statements have not been evaluated by the Food and Drug Administration') !== false, substr(strip_tags($week4), 0, 300));

/* the directions are the label's, said once: OnFire's label already ends with its diet and exercise sentence, and
   MaxDetox's label already states its 7-day limit and the 6 to 8 week wait */
$onfireUse = email_label_use($productRow(EMC_ONFIRE));
$detoxUse = email_label_use($productRow(EMC_DETOX));
emc_check('4: the label directions carry the diet and exercise sentence once for OnFire, and MaxDetox\'s day limit once (the label\'s own words)',
    substr_count(strtolower($onfireUse), 'diet and exercise program') === 1 && $detoxUse === (string)(supplement_facts('UPW-MAXDETOX-60')['use'] ?? 'x')
    && strpos($detoxUse, 'days in a row') === false, json_encode([$onfireUse, $detoxUse]));

/* ---------- 5. reorder reminders ---------- */
$e5 = emc_addr('reorder'); $e5s = emc_addr('reorder-smartship'); $e5c = emc_addr('reorder-again'); $e5d = emc_addr('reorder-detox');
$e5n = emc_addr('reorder-ng'); $e5h = emc_addr('reorder-old'); $e5p = emc_addr('reorder-pack');
foreach ([$e5, $e5s, $e5c, $e5d, $e5n, $e5h, $e5p] as $who) $consent($who);
$setCountry($e5n, 'NG');
foreach ([[$e5, 'UP-EMC5', EMC_CARDIO, 'CardioFlow', 'US'], [$e5s, 'UP-EMC5S', EMC_CARDIO, 'CardioFlow', 'US'], [$e5c, 'UP-EMC5C', EMC_CARDIO, 'CardioFlow', 'US'],
    [$e5d, 'UP-EMC5D', EMC_DETOX, 'MaxDetox', 'US'], [$e5n, 'UP-EMC5N', EMC_CARDIO, 'CardioFlow', 'NG'], [$e5h, 'UP-EMC5H', EMC_CARDIO, 'CardioFlow', 'US'],
    [$e5p, 'UP-EMC5P', EMC_PACK, 'EMC Starter Pack', 'US']] as [$who, $ref, $pid, $name, $cc]) {
    $order($ref, $who, '27 DAY', [[$pid, $name, 1]], $cc);
    $deliver($ref, '25 DAY');
}
$db->query("INSERT INTO m_subscriptions (email,product_id,status,created_by) VALUES (".emc_q($db, $e5s).",".EMC_CARDIO.",'active','emc-test')");
$oldQueued = queue_replenishment($e5h, 'Ada', 'CardioFlow', 'UP-EMC5H');
$db->query("UPDATE m_email_queue SET status='sent', sent_at=NOW() WHERE dedupe_key='replenishment-v1:UP-EMC5H'");
$log = [];
journey_scan_replenishment($db, $log);
$enrolled5 = static fn(string $who, string $ref, int $pid) => $enrollment($who, 'replenishment', $ref.':'.$pid) !== null;
$advance($e5, 'replenishment', 'UP-EMC5:'.EMC_CARDIO);
$advance($e5c, 'replenishment', 'UP-EMC5C:'.EMC_CARDIO);
$advance($e5n, 'replenishment', 'UP-EMC5N:'.EMC_CARDIO);
$r1 = $queueRows($e5, 'replenishment')[0] ?? null;
$r1c = $queueRows($e5c, 'replenishment')[0] ?? null;
$r1n = $queueRows($e5n, 'replenishment')[0] ?? null;
$order('UP-EMC5C2', $e5c, '0 DAY', [[EMC_CARDIO, 'CardioFlow', 1]]);   /* a newer order with the bottle, after R1 was queued */
$heldC = $r1c ? email_send_checks($r1c) : ['ok' => true, 'reason' => 'no R1'];
$advance($e5, 'replenishment', 'UP-EMC5:'.EMC_CARDIO);   /* R2, switched on */
putenv('APPROVED_MARKETING_PROGRAMS='.str_replace('replenishment2_v1,', '', EMC_PROGRAMS));
$advance($e5c, 'replenishment', 'UP-EMC5C:'.EMC_CARDIO);   /* R2, switched off */
putenv('APPROVED_MARKETING_PROGRAMS='.EMC_PROGRAMS);
$r2 = $queueRows($e5, 'replenishment2')[0] ?? null;
$smartshipUs = smartship_offered(country_get('US'));
/* the Smartship sentence where Smartship is offered. Since main's PR 65 the United States renews only through PayPal saved
   payments (smartship_renewal_method()), so, as tests/short_program_integration_test.php does, this run gets PayPal keys,
   a passed "Check PayPal saved payments" for them and every delivery zone on (PayPal takes payments only while checkout
   is open), all put back below. Nothing here calls PayPal. */
foreach (['SUBSCRIPTIONS_ENABLED=1', 'SUBSCRIPTION_DISCOUNT_PERCENT=10', 'SUBSCRIPTION_APPROVAL_REF=emc-test-approval', 'SUBSCRIPTION_PRICING_APPROVAL_REF=emc-test-pricing',
    'PAYPAL_CLIENT_ID=emc-test-client', 'PAYPAL_SECRET=emc-test-secret', 'PAYPAL_WEBHOOK_ID=WH-EMC-TEST', 'PAYPAL_MERCHANT_ID=MERCHANT-EMC-TEST', 'PAYPAL_ENV=sandbox'] as $pair) putenv($pair);
setting_save($db, 'payments.paypal_vault_verified', ['at' => gmdate('c'), 'env' => 'sandbox', 'client' => substr(hash('sha256', 'emc-test-client'), 0, 16)], 'emc-test', 'fixture');
/* and the Smartship saving checkout charges, saved in Admin > Pricing (since main's PR 65 the one figure Smartship uses) */
setting_save($db, 'pricing.customer_smartship_discount_percent', 12, 'emc-test', 'fixture');
$zones5 = [];
$zoneRows5 = $db->query('SELECT id,active FROM m_shipping_zones');
while ($zoneRows5 && ($zone5 = $zoneRows5->fetch_assoc())) $zones5[(int)$zone5['id']] = (int)$zone5['active'];
$db->query('UPDATE m_shipping_zones SET active=1');
settings_all(true);
$smartshipOn = smartship_offered(country_get('US'));
$withSmartship = (string)(email_tpl_replenishment('Ada', 'US', $line(EMC_CARDIO), email_now()->modify('-27 days'), email_now()->modify('+5 days'))[1] ?? '');
/* the welcome how-to states the Smartship saving checkout charges (Admin > Pricing), not the SUBSCRIPTION_DISCOUNT_PERCENT
   value, even when the two differ */
putenv('SUBSCRIPTION_DISCOUNT_PERCENT=17');
$chargedPct = rtrim(rtrim(number_format((float)smartship_display_percent(country_get('US')), 1), '0'), '.');   /* the US reader's saving (the customer Smartship saving applies in the United States) */
$howtoHtml = (string)(email_tpl_welcome_howto('Ada', '', 'US')[1] ?? '');
putenv('SUBSCRIPTION_DISCOUNT_PERCENT=10');
$howtoPctOk = $chargedPct !== '17' && (float)$chargedPct > 0 && strpos($howtoHtml, $chargedPct.'% off every delivery') !== false && strpos($howtoHtml, '17% off every delivery') === false;
foreach (['SUBSCRIPTIONS_ENABLED=0', 'SUBSCRIPTION_DISCOUNT_PERCENT', 'SUBSCRIPTION_APPROVAL_REF', 'SUBSCRIPTION_PRICING_APPROVAL_REF', 'PAYPAL_CLIENT_ID', 'PAYPAL_SECRET', 'PAYPAL_WEBHOOK_ID', 'PAYPAL_MERCHANT_ID', 'PAYPAL_ENV'] as $pair) putenv($pair);
foreach ($zones5 as $zoneId => $active) $db->query('UPDATE m_shipping_zones SET active='.(int)$active.' WHERE id='.(int)$zoneId);
foreach (['payments.paypal_vault_verified', 'pricing.customer_smartship_discount_percent'] as $key) {
    if ($keptSettings[$key] === null) $db->query('DELETE FROM m_settings WHERE setting_key='.emc_q($db, $key));
    else $db->query('UPDATE m_settings SET value_json='.emc_q($db, (string)$keptSettings[$key]).' WHERE setting_key='.emc_q($db, $key));
}
settings_all(true);
$parts5 = [
    'r1 subject' => $r1 && strpos((string)$r1['subject'], 'Your CardioFlow runs out around ') === 0,
    'r1 heading' => $r1 && strpos((string)$r1['html'], 'Running low on CardioFlow?') !== false,
    'r1 days left' => $r1 && preg_match('/By our count you have about \d+ days left\./', (string)$r1['html']) === 1,
    'r1 checks' => $r1 && (string)$r1['check_ref'] === 'order:UP-EMC5|reorder:'.EMC_CARDIO.':UP-EMC5|smartship:'.EMC_CARDIO.'|stock:'.EMC_CARDIO,
    'pack skips' => !$enrolled5($e5p, 'UP-EMC5P', EMC_PACK) && $queueRows($e5p) === [],
    'smartship skips' => !$enrolled5($e5s, 'UP-EMC5S', EMC_CARDIO),
    'detox skips' => !$enrolled5($e5d, 'UP-EMC5D', EMC_DETOX),
    'old reminder skips' => $oldQueued && !$enrolled5($e5h, 'UP-EMC5H', EMC_CARDIO),
    'newer order holds' => $r1c && !$heldC['ok'] && strpos((string)$heldC['reason'], 'reordered') !== false,
    'r2 on' => $r2 && (string)$r2['subject'] === 'Did you run out of CardioFlow?',
    'r2 off' => $queueRows($e5c, 'replenishment2') === [] && $skipped($e5c, 'replenishment2') === 'program off',
    'naira' => $r1n && strpos((string)$r1n['html'], '₦') !== false && strpos((string)$r1n['html'], '$') === false,
    'smartship line follows the offer' => $r1 && (strpos((string)$r1['html'], 'Never run out: Smartship') !== false) === $smartshipUs,
    'smartship line when offered' => $smartshipOn && strpos($withSmartship, 'Never run out: Smartship sends it every ') !== false,
    'welcome how-to states the charged Smartship percent' => $smartshipOn && $howtoPctOk,
];
emc_check('5: reorder: a 30-serving bottle delivered 25 days ago gets reminder 1 ("runs out around"), never with an active Smartship for it, a MaxDetox-only order, a pack or an order whose old reminder was sent; a newer order holds a queued reminder at send; reminder 2 only when switched on; naira for Nigeria; the Smartship line only where Smartship is offered',
    !in_array(false, $parts5, true), implode(', ', array_keys(array_filter($parts5, static fn($ok) => !$ok))).' '.json_encode([$r1['subject'] ?? null, $heldC['reason'] ?? null, $smartshipUs, $smartshipOn, implode(' / ', $log)]));
/* the order is refunded after reminder 1 was queued (a money-back claim around run-out): the reminder is held at send */
$db->query("UPDATE m_orders SET status='refunded', payment_status='refunded' WHERE ref='UP-EMC5'");
$heldRefund = $r1 ? email_send_checks($r1) : ['ok' => true, 'reason' => 'no R1'];
emc_check('5: a reorder reminder whose order was refunded after it was queued is held at send', !$heldRefund['ok'] && strpos((string)$heldRefund['reason'], 'refunded') !== false, json_encode($heldRefund));

/* ---------- 6. thank-you notes ---------- */
$e6 = emc_addr('second'); $e6y = emc_addr('year');
$consent($e6); $consent($e6y);
$order('UP-EMC6A', $e6, '40 DAY', [[EMC_CARDIO, 'CardioFlow', 1]]);
$order('UP-EMC6B', $e6, '1 DAY', [[EMC_CARDIO, 'CardioFlow', 1]]);
$order('UP-EMC6Y', $e6y, '365 DAY', [[EMC_CARDIO, 'CardioFlow', 1]]);
$log = [];
journey_scan_milestone($db, $log);
$advance($e6, 'milestone', 'second');
$advance($e6y, 'milestone', 'year1');
$second = $queueRows($e6, 'milestone_second')[0] ?? null;
$year = $queueRows($e6y, 'milestone_year')[0] ?? null;
$en6 = $enrollment($e6, 'milestone', 'second');
emc_check('6: a second paid order queues the second-order note two days later, and a first order 365 days ago queues the one-year note that day',
    $second && (string)$second['subject'] === 'Thanks for coming back, Ada' && strpos((string)$second['html'], 'Thank you for your second order') !== false
    && emc_local((string)$second['scheduled_at']) === emc_day((string)$en6['enrolled_at'], 2) && strpos((string)$second['check_ref'], 'order:UP-EMC6B') !== false
    && $year && (string)$year['subject'] === 'One year with Upward' && strpos((string)$year['html'], 'It has been one year since your first Upward order on') !== false
    && strpos((string)$year['html'], '1 order so far.') !== false,
    json_encode([$second['subject'] ?? null, $year['subject'] ?? null, implode(' / ', $log)]));

/* ---------- 7. challenges ---------- */
$enrolledMail = $queueRows($challengeEmail, 'challenge_enrolled')[0] ?? null;
$ctitle = (string)emc_scalar($db, "SELECT title FROM m_challenge_templates WHERE slug='move-nourish-14'");
$today = (new DateTimeImmutable('now', $chicago))->format('Y-m-d');
$db->query('UPDATE m_challenge_enrollments SET start_date='.emc_q($db, (new DateTimeImmutable('now', $chicago))->modify('-7 days')->format('Y-m-d')).' WHERE id='.$challengeId);
$log = [];
journey_scan_challenge($db, $log);   /* switched off: nothing */
$offCheckins = count($queueRows($challengeEmail, 'challenge_checkin'));
$offQueue = queue_challenge_email($challengeId, 'finished');
putenv('CHALLENGES_ENABLED=1');
journey_scan_challenge($db, $log);
$checkin = $queueRows($challengeEmail, 'challenge_checkin')[0] ?? null;
$db->query("UPDATE m_challenge_enrollments SET status='completed', completed_at=NOW() WHERE id=".$challengeId);
journey_scan_challenge($db, $log);
journey_scan_challenge($db, $log);   /* a second run sends nothing twice */
putenv('CHALLENGES_ENABLED=0');
$finished = $queueRows($challengeEmail, 'challenge_finished');
emc_check('7: with CHALLENGES_ENABLED on, joining queues "you are in", day 7 the week 1 check-in and completion "you finished", each once; with it off, nothing',
    $joined && $challengeId > 0 && $enrolledMail && $ctitle !== '' && (string)$enrolledMail['subject'] === 'You are in: '.$ctitle
    && strpos((string)$enrolledMail['html'], 'You are getting this because you joined an Upward challenge.') !== false
    && $offCheckins === 0 && !$offQueue
    && $checkin && (string)$checkin['subject'] === 'Week 1 of the '.$ctitle && strpos((string)$checkin['html'], 'with 7 days to go') !== false
    && count($finished) === 1 && (string)$finished[0]['subject'] === 'You finished the '.$ctitle
    && strpos((string)$finished[0]['html'], 'You finished the '.esc($ctitle).'. Well done.') !== false,
    json_encode([$joined, $joinMessage, $challengeId, $enrolledMail['subject'] ?? null, $checkin['subject'] ?? null, count($finished), $offCheckins, $offQueue, implode(' / ', $log)]));
$challengeRef = (string)emc_scalar($db, 'SELECT enrollment_ref FROM m_challenge_enrollments WHERE id='.$challengeId);
$finishedHtml = (string)($finished[0]['html'] ?? '');
emc_check('7: "you finished" opens the participant\'s own progress page for this enrollment, where the result is added, never the public leaderboard',
    $challengeRef !== '' && strpos($finishedHtml, '/m/challenge-progress.php?e='.rawurlencode($challengeRef)) !== false && strpos($finishedHtml, 'challenge-results.php') === false
    && strpos($finishedHtml, 'Add my result') !== false && strpos($finishedHtml, 'Your results are ready') === false, substr(strip_tags($finishedHtml), 0, 300));

/* ---------- 8. Brand Partner questions from the contact form ---------- */
$_SESSION['m_csrf'] = 'emc-test-csrf';
$contactPost = static fn(string $email, string $name, bool $box): array => ['csrf' => 'emc-test-csrf', 'name' => $name, 'email' => $email, 'topic' => 'partner', 'order_ref' => '',
    'message' => 'How do I become a Brand Partner where I live?'] + ($box ? ['partner_info' => '1'] : []);
$e8 = emc_addr('partner-ng'); $e8u = emc_addr('partner-us'); $e8x = emc_addr('partner-joins');
$_SESSION['m_country'] = 'NG';
$sentNg = content_contact_submit($contactPost($e8, 'Ngozi Eze', true));
$sentX = content_contact_submit($contactPost($e8x, 'Emeka Obi', true));
$_SESSION['m_country'] = 'US';
$sentUs = content_contact_submit($contactPost($e8u, 'Ada Lovelace', true));
unset($_SESSION['m_country']);
$interest = emc_rows($db, 'SELECT * FROM m_partner_interest WHERE email='.emc_q($db, $e8))[0] ?? null;
$receiptNg = (string)($queueRows($e8, 'account_contact_received')[0]['html'] ?? '');
$receiptUs = (string)($queueRows($e8u, 'account_contact_received')[0]['html'] ?? '');
$advance($e8, 'partner_applicant');
$advance($e8, 'partner_applicant');
$pa1 = $queueRows($e8, 'partner_applicant1')[0] ?? null;
$pa2 = $queueRows($e8, 'partner_applicant2')[0] ?? null;
$partner('X8', $e8x, '1 HOUR', 'NG');   /* the applicant joins */
$advance($e8x, 'partner_applicant');
$enX = $enrollment($e8x, 'partner_applicant');
$pageNg = $page('m/contact.php', ['m_country' => 'NG']);
$pageUs = $page('m/contact.php', ['m_country' => 'US']);
$parts8 = [
    'ng sent' => (bool)$sentNg['ok'],
    'interest kept' => $interest && (int)$interest['consent'] === 1 && (string)$interest['country_code'] === 'NG' && (string)$interest['status'] === 'new' && strlen((string)$interest['message_sha256']) === 64,
    'ng receipt line' => strpos($receiptNg, 'You asked about becoming a Brand Partner. We will reply with the next steps for Nigeria.') !== false,
    'pa1' => $pa1 && (string)$pa1['subject'] === 'How the Upward Brand Partner program works' && strpos((string)$pa1['html'], 'Here is how it works in Nigeria:') !== false,
    'pa1 check and notice' => $pa1 && (string)$pa1['check_ref'] === 'interest:'.$e8 && strpos((string)$pa1['html'], 'You are getting this because you asked about the Upward Brand Partner program.') !== false,
    'pa2' => $pa2 && (string)$pa2['subject'] === 'Any questions about becoming a Brand Partner?',
    'no marketing consent made' => (int)emc_scalar($db, "SELECT COUNT(*) FROM m_marketing_consent_events WHERE email=".emc_q($db, $e8)) === 0,
    'us sent' => (bool)$sentUs['ok'],
    'us receipt plain' => $receiptUs !== '' && strpos($receiptUs, 'You asked about becoming a Brand Partner') === false && strpos($receiptUs, 'next steps for') === false,
    'us not kept' => (int)emc_scalar($db, 'SELECT COUNT(*) FROM m_partner_interest WHERE email='.emc_q($db, $e8u)) === 0 && $enrollment($e8u, 'partner_applicant') === null,
    'joiner exits' => $sentX['ok'] && $enX && (string)$enX['status'] === 'exited' && (string)$enX['exit_reason'] === 'joined' && $queueRows($e8x, 'partner_applicant1') === [],
    'joiner marked' => (string)emc_scalar($db, 'SELECT status FROM m_partner_interest WHERE email='.emc_q($db, $e8x)) === 'joined',
    'ng page box' => strpos($pageNg, 'name="partner_info"') !== false && strpos($pageNg, 'Send me information about the Brand Partner program by email.') !== false,
    'us page no box' => strpos($pageUs, 'name="partner_info"') === false && strpos($pageUs, 'Contact') !== false,
];
emc_check('8: a Nigerian visitor who ticks the box: the question is kept with consent, the acknowledgment says the next steps, and the two applicant emails follow; a US visitor sees no box and gets no partner line or emails; joining ends the series',
    !in_array(false, $parts8, true), implode(', ', array_keys(array_filter($parts8, static fn($ok) => !$ok))).' '.json_encode([$enX['status'] ?? null, $enX['exit_reason'] ?? null,
        $flowsOf($e8), $flowsOf($e8u)]));

/* the password-changed email: date and time both in the partner's own zone (a Lagos partner at 3:30 AM WAT on Dec 6 is
   02:30 UTC, 8:30 PM CT on Dec 5) */
$mPw = $partner('PW', emc_addr('password-ng'), '1 DAY', 'NG');
[, $pwHtml] = business_password_changed_email('Chidi Okafor', $mPw, gmmktime(2, 30, 0, 12, 6, 2026));
emc_check('8: the password-changed email gives the date and time together in the partner\'s own zone (Lagos)',
    strpos($pwHtml, 'was changed on Dec 6, 2026 at 3:30 AM WAT.') !== false && strpos($pwHtml, ' CT.') === false, substr(strip_tags($pwHtml), 0, 400));

/* the account page promises a birthday note only to someone who will get one: the birthday note on and their yes to
   marketing email */
$accountNoConsent = $page('m/account.php', $customerSession);
consent_record($challengeEmail, true, 'emc-test');
$accountConsent = $page('m/account.php', $customerSession);
emc_check('8: the account page promises a birthday note only to a customer who said yes to marketing email (and while the note is on)',
    strpos($accountNoConsent, 'Add your birthday.') !== false && strpos($accountNoConsent, 'we will send you a note on the day') === false
    && strpos($accountConsent, 'Add your birthday and we will send you a note on the day.') !== false,
    substr(strip_tags($accountNoConsent), 0, 300));

/* ---------- 9. a new Brand Partner's first month ---------- */
setting_save($db, 'email.partner_onboarding_from', journey_db_time(email_now()->modify('-2 days')), 'emc-test', 'email customers test');
settings_all(true);
$e9 = emc_addr('onboard'); $e9old = emc_addr('onboard-old'); $e9us = emc_addr('onboard-us'); $e9off = emc_addr('onboard-off');
$m9 = $partner('P9', $e9, '1 HOUR', 'NG');
$partner('P9OLD', $e9old, '3 DAY', 'NG');
$partner('P9US', $e9us, '1 HOUR', 'US');
$partner('P9OFF', $e9off, '1 HOUR', 'NG');
$log = [];
journey_scan_partner_onboarding($db, $log);
$advanceAll($e9, 'partner_onboarding');
putenv('PARTNER_EMAIL_ENABLED=0');
$advanceAll($e9off, 'partner_onboarding');
putenv('PARTNER_EMAIL_ENABLED=1');
$en9 = $enrollment($e9, 'partner_onboarding');
$rows9 = $queueRows($e9);
$schedule9 = array_map(static fn($r) => $r['flow'].' '.emc_local((string)$r['scheduled_at'], 'Africa/Lagos'), $rows9);
$expect9 = $en9 ? array_map(static fn($s) => $s[0].' '.emc_day((string)$en9['enrolled_at'], $s[1], 'Africa/Lagos'), [['po_day1', 1], ['po_day2', 2], ['po_day7', 7], ['po_day14', 14], ['po_day30', 30]]) : [];
emc_check('9: a Nigerian partner who joined after the onboarding date gets days 1, 2, 7, 14 and 30 at 09:00 Lagos; one who joined before, a US member and anyone while PARTNER_EMAIL_ENABLED is off get none',
    $schedule9 === $expect9 && count($rows9) === 5 && strpos((string)$rows9[0]['check_ref'], 'partner:'.$m9) !== false && (string)$rows9[0]['subject'] === 'Your first week as a Brand Partner'
    && strpos((string)$rows9[1]['html'], 'never say a product treats, cures or prevents a disease') !== false
    && strpos((string)$rows9[0]['html'], 'You are getting this because you are an Upward Brand Partner.') !== false
    && $enrollment($e9old, 'partner_onboarding') === null && $enrollment($e9us, 'partner_onboarding') === null
    && $queueRows($e9off) === [] && $skipped($e9off, 'po_day1') === 'switch off',
    json_encode([$schedule9, $expect9, $skipped($e9off, 'po_day1'), implode(' / ', $log)]));

/* ---------- 10. a partner who is also a subscriber: one birthday note ---------- */
$nowLocal = new DateTimeImmutable('now', $chicago);
$e10 = emc_addr('birthday-both'); $e10p = emc_addr('birthday-partner');
$partner('P10', $e10, '400 DAY', 'NG', '1990-'.$nowLocal->format('m-d'));
$partner('P10P', $e10p, '400 DAY', 'NG', '1988-'.$nowLocal->format('m-d'));
$consent($e10);
journey_save_birthday($e10, (int)$nowLocal->format('n'), (int)$nowLocal->format('j'));
$log = [];
journey_scan_birthday($db, $log);
journey_scan_partner_birthday($db, $log);
$both = emc_rows($db, "SELECT flow, dedupe_key FROM m_email_queue WHERE to_email=".emc_q($db, $e10)." AND dedupe_key LIKE 'birthday-v1:%'");
$partnerOnly = $queueRows($e10p, 'partner_birthday')[0] ?? null;
emc_check('10: a partner and subscriber with a birthday today gets one note (the subscriber note, by its shared key); a partner who is not a subscriber gets the partner note',
    count($both) === 1 && (string)$both[0]['flow'] === 'birthday' && (string)$both[0]['dedupe_key'] === 'birthday-v1:'.$e10.':'.$nowLocal->format('Y')
    && $partnerOnly && (string)$partnerOnly['subject'] === 'Happy birthday, Chidi' && (string)$partnerOnly['dedupe_key'] === 'birthday-v1:'.$e10p.':'.$nowLocal->format('Y'),
    json_encode([$both, $partnerOnly['subject'] ?? null, implode(' / ', $log)]));

/* ---------- 11. every template, for a reader in the US and one in Nigeria ---------- */
putenv('CHALLENGES_ENABLED=1');
$address = function_exists('company_setting') ? trim((string)company_setting('address')) : '';
$problems = [];
$rendered = 0;
$challenge = ['title' => 'Upward 14-Day Move & Nourish Kickstart', 'duration_days' => 14, 'start_date' => $today];
foreach (['US' => [emc_addr('render-us'), 'Ada Okafor', 'America/Chicago'], 'NG' => [emc_addr('render-ng'), 'Ngozi Eze', 'Africa/Lagos']] as $cc => [$who, $name, $zone]) {
    $consent($who);
    crm_sync_contact($who, $name);
    $setCountry($who, $cc);
    /* the applicant emails go to someone who asked from a program country */
    $db->query("INSERT INTO m_partner_interest (email,name,country_code,consent,status) VALUES (".emc_q($db, $who).",".emc_q($db, $name).",'NG',1,'new')");
    $delivered = email_now()->modify('-21 days');
    $templates = [
        'pp_week1' => email_tpl_pp_week1($name, $cc, [$line(EMC_GLUCOSE), $line(EMC_ONFIRE)]),
        'pp_detox_done' => email_tpl_pp_detox_done($name, $cc, $line(EMC_DETOX), email_now()->modify('-8 days'), $zone),
        'pp_month1' => email_tpl_pp_month1($name, $cc, $line(EMC_CARDIO), $delivered, $zone),
        'detox_next_window' => email_tpl_detox_next_window($name, $cc, $line(EMC_DETOX)),
        'replenishment' => email_tpl_replenishment($name, $cc, $line(EMC_CARDIO, 2), email_now()->modify('-55 days'), email_now()->modify('+7 days'), $zone),
        'replenishment2' => email_tpl_replenishment2($name, $cc, $line(EMC_CARDIO)),
        'milestone_second' => email_tpl_milestone_second($name, $cc),
        'milestone_third' => email_tpl_milestone_third($name),
        'milestone_year' => email_tpl_milestone_year($name, email_now()->modify('-365 days'), 4, $zone),
        'challenge_enrolled' => email_tpl_challenge_enrolled($name, $challenge),
        'challenge_checkin' => email_tpl_challenge_checkin($name, $challenge, 1),
        'challenge_finished' => email_tpl_challenge_finished($name, $challenge),
        'partner_applicant1' => email_tpl_partner_applicant1($name, 'NG'),
        'partner_applicant2' => email_tpl_partner_applicant2($name),
        'po_day1' => email_tpl_po_day1($name),
        'po_day2' => email_tpl_po_day2($name),
        'po_day7' => email_tpl_po_day7($name),
        'po_day14' => email_tpl_po_day14($name),
        'po_day30' => email_tpl_po_day30($name),
        'partner_birthday' => email_tpl_partner_birthday($name),
    ];
    foreach ($templates as $flow => $tpl) {
        if (!is_array($tpl)) { $problems[] = "{$cc} {$flow}: no template"; continue; }
        [$subject, $html, $check] = array_pad($tpl, 3, '');
        if (!mail_enqueue($who, $name, $flow, (string)$subject, (string)$html, 'emc-render:'.$flow.':'.$who, 0, ['check_ref' => (string)$check, 'country' => $cc])) { $problems[] = "{$cc} {$flow}: not queued"; continue; }
        $out = (string)emc_scalar($db, 'SELECT html FROM m_email_queue WHERE dedupe_key='.emc_q($db, 'emc-render:'.$flow.':'.$who));
        $rendered++;
        if (preg_match('/[\x{2012}-\x{2015}]|&(?:mdash|ndash|#821[12]|#x201[34]);/iu', $subject.$out)) $problems[] = "{$cc} {$flow}: a dash";
        if ($cc === 'NG' && strpos($out, '$') !== false) $problems[] = "NG {$flow}: a dollar sign";
        if ($cc === 'US' && strpos($out, '₦') !== false) $problems[] = "US {$flow}: a naira sign";
        if (in_array($flow, ['pp_detox_done', 'pp_month1', 'detox_next_window', 'replenishment', 'replenishment2'], true) && strpos($out, $cc === 'NG' ? '₦' : '$') === false) $problems[] = "{$cc} {$flow}: no price in the local currency";
        if ((strpos($out, '&dagger;') !== false || strpos($out, '†') !== false) && strpos($out, 'These statements have not been evaluated by the Food and Drug Administration') === false) $problems[] = "{$cc} {$flow}: a dagger without the footnote";
        if (strpos($out, '/unsubscribe.php?e=') === false) $problems[] = "{$cc} {$flow}: no unsubscribe link";
        if ($address === '' || strpos($out, esc($address)) === false) $problems[] = "{$cc} {$flow}: no postal address";
        if (preg_match('/\b(cure|cures|treat|treats|treatment|prevent|prevents|diagnose|heal)\b/i', str_replace(['never say a product treats, cures or prevents a disease', 'not intended to diagnose, treat, cure, or prevent any disease'], '', strip_tags($out)))) $problems[] = "{$cc} {$flow}: a disease word";
        if (preg_match('/\b(earn|income|money|rich)\b/i', strip_tags($subject.' '.preg_replace('~<!--eu:footer-->.*$~s', '', $out))) && !in_array($flow, ['partner_applicant1', 'po_day1', 'po_day2'], true)) $problems[] = "{$cc} {$flow}: an earnings word";
    }
}
putenv('CHALLENGES_ENABLED=0');
emc_check('11: every template of the group, for a US and a Nigerian reader: no dash, local currency, the footnote with any dagger, unsubscribe and postal address, no disease or earnings words',
    $problems === [] && $rendered === 40, implode('; ', array_slice($problems, 0, 12)).' (rendered '.$rendered.')');

/* ---------- clean up ---------- */
$cleanup();
if ($ngBefore) { $db->query('UPDATE m_countries SET enabled='.(int)$ngBefore['enabled'].', brand_partner_program='.(int)$ngBefore['brand_partner_program']." WHERE country_code='NG'"); countries_all(false, true); }
foreach ($keptSettings as $key => $json) {
    if ($json === null) $db->query('DELETE FROM m_settings WHERE setting_key='.emc_q($db, $key));
    else $db->query('UPDATE m_settings SET value_json='.emc_q($db, (string)$json).' WHERE setting_key='.emc_q($db, $key));
}
settings_all(true);
echo $failures === 0 ? "\nEMAIL CUSTOMERS PASS\n" : "\nEMAIL CUSTOMERS FAIL ({$failures})\n";
exit($failures === 0 ? 0 : 1);
