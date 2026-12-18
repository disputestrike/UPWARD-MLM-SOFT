<?php
declare(strict_types=1);

/*
 * The email series (feat/emails, group 2) against a real database: the welcome series and its three branches, the free
 * guide, the quiz follow-up pair, the end of a series on purchase, who never gets a welcome, the old welcome emails giving
 * way, win-back, birthday notes and their personal codes, the birthday page, the monthly journal, the yearly list check
 * and the keep-me page, and every template of the group for a reader in the United States and one in Nigeria.
 * Nothing reaches the email service: sends go through the $GLOBALS['upward_resend_transport'] hook. Every address the
 * test writes starts with 'emj-test-', and the test removes its own rows (and puts back every setting it changes) at the
 * start and the end. Time moves by changing enrolled_at and next_action_at, or by handing journey_advance() the moment a
 * step is due.
 */
putenv('APP_ENV=test');
putenv('APP_URL=http://upward.test');
putenv('APP_SECRET=emj-ci-secret-0123456789abcdefghijklmnop');   /* 40 characters */
putenv('EMAIL_SENDING_ENABLED=1');
putenv('RESEND_API_KEY=test');
putenv('RESEND_FROM=Upward <hello@upward.test>');
const EMJ_PROGRAMS = 'brand_welcome_v1,quiz_followup_v1,winback_v1,birthday_v1,nurture_v1,journal_v1,sunset_v1,broadcast_v1';
putenv('APPROVED_MARKETING_PROGRAMS='.EMJ_PROGRAMS);
putenv('LIFECYCLE_SCANS=1');
putenv('BROADCASTS_ENABLED=1');
foreach (['PARTNER_EMAIL_ENABLED', 'PUBLIC_PRODUCT_IDS', 'COMMISSIONS_ENABLED', 'WELCOME_OFFER_CODE', 'PROMOTIONS_ENABLED'] as $__name) putenv($__name);
$_SERVER['REMOTE_ADDR'] = '203.0.113.92';
require_once __DIR__.'/../m/inc/lib.php';
require_once __DIR__.'/../m/inc/mailer.php';
require_once __DIR__.'/../m/inc/orders.php';
require_once __DIR__.'/../m/inc/offers.php';
require_once __DIR__.'/../m/inc/content.php';
require_once __DIR__.'/../m/inc/quiz_engine.php';

$db = db();
if (!$db) { fwrite(STDERR, "FAIL - integration database unavailable\n"); exit(1); }
$failures = 0;
function emj_check(string $name, bool $ok, string $detail = ''): void
{
    global $failures;
    echo ($ok ? 'PASS' : 'FAIL')." - {$name}".(!$ok && $detail !== '' ? " [{$detail}]" : '')."\n";
    if (!$ok) $failures++;
}
function emj_scalar(mysqli $db, string $sql) { $r = $db->query($sql); $row = $r ? $r->fetch_row() : null; return $row ? $row[0] : null; }
function emj_rows(mysqli $db, string $sql): array { $r = $db->query($sql); return $r ? $r->fetch_all(MYSQLI_ASSOC) : []; }
function emj_q(mysqli $db, string $value): string { return "'".$db->real_escape_string($value)."'"; }
function emj_addr(string $tag): string { return 'emj-test-'.$tag.'@example.test'; }
/* "2027-01-05 10:00": a database time in a zone */
function emj_local(?string $dbTime, string $zone = 'America/Chicago'): string
{
    $moment = $dbTime ? email_moment($dbTime) : null;
    return $moment ? $moment->setTimezone(new DateTimeZone($zone))->format('Y-m-d H:i') : '';
}

/* every send is caught here */
$sent = [];
$GLOBALS['upward_resend_transport'] = static function (string $to, string $subject, string $ref) use (&$sent): array {
    $sent[] = ['to' => $to, 'subject' => $subject, 'ref' => $ref];
    return [true, 'emj_'.bin2hex(random_bytes(6))];
};
/* no quiet hours; the morning send hour is 9 */
$GLOBALS['upward_email_quiet_hours'] = [0, 0, 9];
$chicago = new DateTimeZone('America/Chicago');
/* dates that stay in the future whenever the test runs: the next two first Tuesdays, a birthday 30 days ahead, and the
   next Feb 28 of a common year and of a leap year */
$nowLocal = new DateTimeImmutable('now', $chicago);
$firstTuesday = static function (DateTimeImmutable $day) use ($chicago): DateTimeImmutable {
    $d = new DateTimeImmutable($day->format('Y-m-01').' 08:00', $chicago);
    while ((int)$d->format('N') !== 2) $d = $d->modify('+1 day');
    return $d;
};
$issue1 = $firstTuesday($nowLocal->modify('first day of next month'));
$issue2 = $firstTuesday($nowLocal->modify('first day of +2 months'));
$birthdayOn = new DateTimeImmutable($nowLocal->modify('+30 days')->format('Y-m-d').' 06:00', $chicago);
$commonYear = (int)$nowLocal->format('Y') + 1;
while (checkdate(2, 29, $commonYear)) $commonYear++;
$leapYear = (int)$nowLocal->format('Y') + 1;
while (!checkdate(2, 29, $leapYear)) $leapYear++;

/* products table as the other tests make it (a fresh test database has none) */
$db->query("CREATE TABLE IF NOT EXISTS eshop_products (product_id BIGINT NOT NULL PRIMARY KEY, product_name VARCHAR(190) NOT NULL DEFAULT '', price DECIMAL(10,2) NOT NULL DEFAULT 0, dp DECIMAL(10,2) NOT NULL DEFAULT 0, points DECIMAL(12,4) NOT NULL DEFAULT 0, bv DECIMAL(12,4) NOT NULL DEFAULT 0, qty INT NOT NULL DEFAULT 0, image VARCHAR(255) NOT NULL DEFAULT '', description TEXT NULL, category VARCHAR(80) NOT NULL DEFAULT '', status VARCHAR(4) NOT NULL DEFAULT '1', sku VARCHAR(80) NOT NULL DEFAULT '', is_pack TINYINT NOT NULL DEFAULT 0, pack_pv DECIMAL(12,4) NOT NULL DEFAULT 0, product_type TINYINT NOT NULL DEFAULT 0)");

$cleanup = static function () use ($db, $issue1, $issue2): void {
    foreach (['m_email_queue' => 'to_email', 'm_marketing_consent_events' => 'email', 'm_suppress' => 'email', 'm_crm_contacts' => 'email',
        'm_lifecycle_enrollments' => 'email', 'm_lifecycle_events' => 'email', 'm_quiz_answers' => 'email', 'm_subscriptions' => 'email'] as $table => $column) {
        $db->query("DELETE FROM {$table} WHERE {$column} LIKE 'emj-test-%'");
    }
    $db->query("DELETE FROM m_email_queue WHERE dedupe_key LIKE 'journal:".$issue1->format('Y-m').":%' OR dedupe_key LIKE 'journal:".$issue2->format('Y-m').":%'");
    $db->query("DELETE FROM m_order_items WHERE order_id IN (SELECT id FROM m_orders WHERE ref LIKE 'UP-EMJ%')");
    $db->query("DELETE FROM m_orders WHERE ref LIKE 'UP-EMJ%' OR email LIKE 'emj-test-%'");
    $db->query("DELETE FROM m_promos WHERE assigned_email LIKE 'emj-test-%' OR code='EMJBACK10'");
    $db->query("DELETE FROM m_people WHERE person_ref='PER-EMJ-T1'");
    $db->query("DELETE FROM m_content_news WHERE slug LIKE 'emj-test-%'");
    $db->query('DELETE FROM eshop_products WHERE product_id IN (905401,905402)');
};
$cleanup();
$db->query("INSERT INTO eshop_products (product_id,product_name,price,qty,status,sku) VALUES (905401,'GlucoseMax',30,50,'1','UPW-GLUCOSEMAX-60'),(905402,'CardioFlow',30,50,'1','UPW-CARDIOFLOW-60')");

/* the settings this test changes, put back at the end */
$keptSettings = [];
foreach (['email.cap_day', 'email.cap_week', 'email.birthday_gift_kind', 'email.birthday_gift_value', 'email.birthday_gift_days', 'email.winback_offer_code',
    'email.journal_last_issue', 'email.journal_issue_posts'] as $key) {
    $keptSettings[$key] = emj_scalar($db, 'SELECT value_json FROM m_settings WHERE setting_key='.emj_q($db, $key));
}
setting_save($db, 'email.cap_day', 0, 'emj-test', 'email journeys test');
setting_save($db, 'email.cap_week', 0, 'emj-test', 'email journeys test');
settings_all(true);
$welcomeEnds = emj_scalar($db, "SELECT ends_at FROM m_promos WHERE code='WELCOME15'");
$ngBefore = emj_rows($db, "SELECT enabled FROM m_countries WHERE country_code='NG'")[0] ?? null;

$consent = static function (string $email): void { consent_record($email, true, 'emj-test'); };
$queueRows = static fn(string $email): array => emj_rows($db, 'SELECT * FROM m_email_queue WHERE to_email='.emj_q($db, $email).' ORDER BY id');
$flowsOf = static fn(string $email): array => array_column($queueRows($email), 'flow');
$enrollment = static fn(string $email, string $journey): ?array => emj_rows($db, 'SELECT * FROM m_lifecycle_enrollments WHERE email='.emj_q($db, $email).' AND program_key='.emj_q($db, $journey).' ORDER BY id DESC LIMIT 1')[0] ?? null;
$skipped = static fn(string $email, string $flow): string => (string)emj_scalar($db, "SELECT detail_code FROM m_lifecycle_events WHERE email=".emj_q($db, $email)." AND step_key=".emj_q($db, $flow)." AND event_type='skipped' ORDER BY id DESC LIMIT 1");
/* moves an active series one step on, at the moment its next step is due */
$advance = static function (string $email, string $journey) use ($db, $enrollment): array {
    $row = $enrollment($email, $journey);
    if (!$row || $row['status'] !== 'active' || empty($row['next_action_at'])) return [0, 0, 0];
    return journey_advance($db, $row, email_moment((string)$row['next_action_at']));
};
$advanceAll = static function (string $email, string $journey) use ($advance, $enrollment): void {
    for ($i = 0; $i < 10; $i++) {
        $row = $enrollment($email, $journey);
        if (!$row || $row['status'] !== 'active') return;
        $advance($email, $journey);
    }
};
/* puts a series $days days back in the reader's calendar (a day more before the 9:00 send hour, so the step is due now
   and not late), with its next step due now */
$travel = static function (string $email, string $journey, int $days) use ($db, $chicago): void {
    $now = new DateTimeImmutable('now', $chicago);
    $back = $days + ((int)$now->format('G') < 9 ? 1 : 0);
    $start = journey_db_time($now->modify('-'.$back.' days'));
    $db->query('UPDATE m_lifecycle_enrollments SET enrolled_at='.emj_q($db, $start).', next_action_at=NOW()-INTERVAL 1 MINUTE WHERE email='.emj_q($db, $email).' AND program_key='.emj_q($db, $journey)." AND status='active'");
};
$paidOrder = static function (string $ref, string $email, int $daysAgo = 0, int $pid = 0, string $name = '', string $code = '') use ($db): void {
    $db->query("INSERT INTO m_orders (ref,email,name,status,payment_status,total,amount_captured,sales_rate,currency,paid_at,created_at,price_channel,country_code,code)
        VALUES (".emj_q($db, $ref).",".emj_q($db, $email).",'EMJ Buyer','paid','captured',30,30,1,'USD',NOW()-INTERVAL {$daysAgo} DAY,NOW()-INTERVAL {$daysAgo} DAY,'retail','US',".emj_q($db, $code).")");
    if ($pid > 0) {
        $oid = (int)$db->insert_id;
        $db->query("INSERT INTO m_order_items (order_id,product_id,name,qty,price) VALUES ({$oid},{$pid},".emj_q($db, $name).",1,30)");
    }
};

/* the pages, run in their own PHP process: GET or POST, with a session */
$pageSession = ['m_csrf' => 'emjcsrf0123456789abcdef0123456789'];
$page = static function (string $page, array $get = [], array $post = []) use ($pageSession): string {
    $root = dirname(__DIR__);
    $spec = ['root' => $root, 'page' => $page, 'session' => $pageSession, 'get' => $get, 'post' => $post, 'method' => $post ? 'POST' : 'GET',
        'env' => ['APP_ENV' => 'test', 'APP_URL' => (string)getenv('APP_URL'), 'APP_SECRET' => (string)getenv('APP_SECRET'), 'APPROVED_MARKETING_PROGRAMS' => EMJ_PROGRAMS]];
    $specFile = tempnam(sys_get_temp_dir(), 'emjspec');
    file_put_contents($specFile, json_encode($spec, JSON_UNESCAPED_SLASHES));
    $harness = sys_get_temp_dir().DIRECTORY_SEPARATOR.'email-journeys-harness-'.getmypid().'.php';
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
$_POST = $spec['post'];
$_REQUEST = $_GET + $_POST;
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
register_shutdown_function(static function (): void { @unlink(sys_get_temp_dir().DIRECTORY_SEPARATOR.'email-journeys-harness-'.getmypid().'.php'); });
/* [k, s] of a signed link */
$signed = static function (string $url): array {
    parse_str((string)parse_url(html_entity_decode($url), PHP_URL_QUERY), $query);
    return [(string)($query['k'] ?? ''), (string)($query['s'] ?? '')];
};

/* ---------- 1. a footer sign-up ---------- */
$e1 = emj_addr('footer');
$consent($e1);
$ok1 = queue_welcome($e1, 'Ada Okafor', 'footer');
$row1 = array_values(array_filter($queueRows($e1), static fn($r) => $r['flow'] === 'welcome'))[0] ?? null;
$en1 = $enrollment($e1, 'brand_welcome');
$day2 = $en1 ? email_moment((string)$en1['enrolled_at'])->setTimezone($chicago)->setTime(0, 0)->modify('+2 days')->setTime(9, 0)->format('Y-m-d H:i') : '';
emj_check('1: a footer sign-up gets the welcome at once with the code, and the generic series waits for day 2 at 09:00 Chicago',
    $ok1 && $row1 && strpos((string)$row1['html'], 'WELCOME15') !== false && strpos((string)$row1['check_ref'], 'promo:WELCOME15') !== false
    && (int)emj_scalar($db, 'SELECT scheduled_at<=NOW()+INTERVAL 1 MINUTE FROM m_email_queue WHERE id='.(int)$row1['id']) === 1
    && $en1 && $en1['branch'] === 'generic' && $en1['current_step'] === 'welcome' && $en1['status'] === 'active' && emj_local($en1['next_action_at']) === $day2,
    json_encode([$ok1, $row1['check_ref'] ?? null, $en1['branch'] ?? null, emj_local($en1['next_action_at'] ?? null), $day2]));

/* ---------- 2. the welcome series, day by day ---------- */
for ($i = 0; $i < 4; $i++) $advance($e1, 'brand_welcome');
$rows2 = array_values(array_filter($queueRows($e1), static fn($r) => $r['flow'] !== 'welcome'));
$start1 = email_moment((string)$en1['enrolled_at'])->setTimezone($chicago)->setTime(0, 0);
$expect2 = ['welcome_find' => 2, 'welcome_science' => 5, 'welcome_howto' => 9, 'welcome_proof' => 14];
$times2 = true;
foreach ($rows2 as $r) if (!isset($expect2[$r['flow']]) || emj_local($r['scheduled_at']) !== $start1->modify('+'.$expect2[$r['flow']].' days')->setTime(9, 0)->format('Y-m-d H:i')) $times2 = false;
emj_check('2: days 2, 5, 9 and 14 queue find your formula, the science, how to take it and the proof, in order, each at 09:00 local',
    array_column($rows2, 'flow') === array_keys($expect2) && $times2 && strpos((string)($rows2[0]['check_ref'] ?? ''), 'nobuy') !== false,
    json_encode(array_map(static fn($r) => [$r['flow'], emj_local($r['scheduled_at'])], $rows2)));
$advance($e1, 'brand_welcome');
$en1 = $enrollment($e1, 'brand_welcome');
emj_check('2: day 18, the last call is skipped while WELCOME15 has no end date, and the series completes',
    !in_array('welcome_lastcall', $flowsOf($e1), true) && $skipped($e1, 'welcome_lastcall') === 'condition' && $en1['status'] === 'completed');
$e2 = emj_addr('lastcall');
$consent($e2);
queue_welcome($e2, 'Bola', 'footer');
$db->query("UPDATE m_promos SET ends_at=NOW()+INTERVAL 3 DAY WHERE code='WELCOME15'");
$en2 = $enrollment($e2, 'brand_welcome');
$due18 = journey_db_time(journey_due_at(['email' => $e2, 'enrolled_at' => $en2['enrolled_at'], 'context' => []], 18));
$db->query("UPDATE m_lifecycle_enrollments SET current_step='welcome_proof', next_action_at=".emj_q($db, $due18).' WHERE id='.(int)$en2['id']);
$advance($e2, 'brand_welcome');
$last2 = array_values(array_filter($queueRows($e2), static fn($r) => $r['flow'] === 'welcome_lastcall'))[0] ?? null;
$endsLocal = email_moment((string)emj_scalar($db, "SELECT ends_at FROM m_promos WHERE code='WELCOME15'"))->setTimezone($chicago);
emj_check('2: with an end date 3 days away, the day-18 last call is queued with that date',
    $last2 && $last2['subject'] === 'Your welcome code ends '.$endsLocal->format('M j') && strpos((string)$last2['html'], $endsLocal->format('M j, Y')) !== false && strpos((string)$last2['check_ref'], 'promo:WELCOME15') !== false,
    (string)($last2['subject'] ?? 'none'));
$db->query('UPDATE m_promos SET ends_at='.($welcomeEnds === null ? 'NULL' : emj_q($db, (string)$welcomeEnds))." WHERE code='WELCOME15'");

/* ---------- 3. nurture switched off ---------- */
putenv('APPROVED_MARKETING_PROGRAMS='.str_replace('nurture_v1,', '', EMJ_PROGRAMS));
$e3 = emj_addr('nonurture');
$consent($e3);
queue_welcome($e3, '', 'footer');
$advanceAll($e3, 'brand_welcome');
putenv('APPROVED_MARKETING_PROGRAMS='.EMJ_PROGRAMS);
emj_check('3: with nurture_v1 off, the science, the proof and the last call are skipped and the series still reaches how to take it and completes',
    $flowsOf($e3) === ['welcome', 'welcome_find', 'welcome_howto'] && $skipped($e3, 'welcome_science') === 'program off' && $skipped($e3, 'welcome_proof') === 'program off'
    && $skipped($e3, 'welcome_lastcall') === 'program off' && ($enrollment($e3, 'brand_welcome')['status'] ?? '') === 'completed', json_encode($flowsOf($e3)));

/* ---------- 4. the free guide (squeeze page) ---------- */
putenv('APPROVED_MARKETING_PROGRAMS='.str_replace('brand_welcome_v1,', '', EMJ_PROGRAMS));
$e4 = emj_addr('guide-off');
$consent($e4);
$ok4 = queue_welcome($e4, '', 'squeeze');
putenv('APPROVED_MARKETING_PROGRAMS='.EMJ_PROGRAMS);
$rows4 = $queueRows($e4);
emj_check('4: the free guide goes even with brand_welcome off, then without a code, and starts no series',
    $ok4 && array_column($rows4, 'flow') === ['free_guide'] && strpos((string)$rows4[0]['html'], 'WELCOME15') === false && $enrollment($e4, 'brand_welcome') === null);
$e5 = emj_addr('guide');
$consent($e5);
queue_welcome($e5, '', 'squeeze');
$en5 = $enrollment($e5, 'brand_welcome');
$advanceAll($e5, 'brand_welcome');
emj_check('4: with the series on, the guide carries the code and the squeeze branch never sends the science email',
    $en5 && $en5['branch'] === 'squeeze' && $en5['current_step'] === 'free_guide' && strpos((string)($queueRows($e5)[0]['html'] ?? ''), 'WELCOME15') !== false
    && $flowsOf($e5) === ['free_guide', 'welcome_find', 'welcome_howto', 'welcome_proof'], json_encode($flowsOf($e5)));

/* ---------- 5. the quiz ---------- */
$e6 = emj_addr('quiz');
$consent($e6);
queue_welcome($e6, '', 'quiz');
$advanceAll($e6, 'brand_welcome');
emj_check('5: a quiz sign-up gets the quiz branch: never find your formula', ($enrollment($e6, 'brand_welcome')['branch'] ?? '') === 'quiz'
    && $flowsOf($e6) === ['welcome', 'welcome_science', 'welcome_howto', 'welcome_proof'], json_encode($flowsOf($e6)));
$rec5 = quiz_recommend(['goal' => 'sugar', 'detail' => 'afternoon']);
$rec5['primary'] = product_row(905401);
$quizRow = static function (string $email, string $objection) use ($db, $rec5): array {
    $id = quiz_store($email, ['goal' => 'sugar', 'detail' => 'afternoon', 'outcome' => 'steadier', 'tried' => 'store', 'objection' => $objection, 'start' => 'one', 'who' => 'me'], $rec5, true);
    $db->query('UPDATE m_quiz_answers SET created_at=NOW()-INTERVAL 1 DAY WHERE id='.(int)$id);
    return emj_rows($db, 'SELECT * FROM m_quiz_answers WHERE id='.(int)$id)[0] ?? [];
};
$e6q = $quizRow($e6, 'price');
$in6 = queue_quiz_followup($e6q);
$advance($e6, 'quiz_followup');
$advance($e6, 'quiz_followup');
$quiz6 = array_values(array_filter($queueRows($e6), static fn($r) => in_array($r['flow'], ['quiz_followup', 'quiz_objection'], true)));
$e7 = emj_addr('quiz-noobjection');
$consent($e7);
$in7 = queue_quiz_followup($quizRow($e7, ''));
$advance($e7, 'quiz_followup');
$advance($e7, 'quiz_followup');
emj_check('5: the quiz follow-up on day 1 and the straight answer on day 4 when they named what held them back; none when they did not',
    $in6 && $in7 && array_column($quiz6, 'flow') === ['quiz_followup', 'quiz_objection'] && strpos((string)$quiz6[0]['subject'], 'GlucoseMax') !== false
    && emj_local($quiz6[0]['scheduled_at']) === email_moment((string)$e6q['created_at'])->setTimezone($chicago)->setTime(0, 0)->modify('+1 day')->setTime(9, 0)->format('Y-m-d H:i')
    && $flowsOf($e7) === ['quiz_followup'] && $skipped($e7, 'quiz_objection') === 'condition',
    json_encode([array_column($quiz6, 'flow'), $flowsOf($e7)]));

/* ---------- 6. a purchase ends the series ---------- */
$e8 = emj_addr('buys');
$consent($e8);
queue_welcome($e8, '', 'footer');
$advance($e8, 'brand_welcome');
$paidOrder('UP-EMJ-BUY1', $e8);
$db->query('UPDATE m_lifecycle_enrollments SET next_action_at=NOW()-INTERVAL 1 MINUTE WHERE email='.emj_q($db, $e8));
$log = []; journey_tick($db, $log);
$en8 = $enrollment($e8, 'brand_welcome');
$db->query("UPDATE m_email_queue SET status='superseded' WHERE to_email=".emj_q($db, $e8)." AND flow='welcome'");
$db->query("UPDATE m_email_queue SET scheduled_at=NOW()-INTERVAL 1 MINUTE WHERE to_email=".emj_q($db, $e8)." AND flow='welcome_find'");
mail_process_queue(200, $log);
$find8 = array_values(array_filter($queueRows($e8), static fn($r) => $r['flow'] === 'welcome_find'))[0] ?? [];
emj_check('6: a paid order after enrolment ends the series (purchased) and the waiting nobuy email is skipped at send',
    ($en8['status'] ?? '') === 'exited' && ($en8['exit_reason'] ?? '') === 'purchased' && ($find8['status'] ?? '') === 'skipped' && strpos((string)($find8['error'] ?? ''), 'bought since it was queued') !== false,
    json_encode([$en8['status'] ?? null, $en8['exit_reason'] ?? null, $find8['status'] ?? null, $find8['error'] ?? null]));

/* ---------- 7. no welcome at checkout or for a past buyer ---------- */
$e9 = emj_addr('checkout'); $e10 = emj_addr('pastbuyer');
$consent($e9); $consent($e10);
$paidOrder('UP-EMJ-PAST1', $e10, 40);
$no9 = queue_welcome($e9, '', 'checkout');
$no10 = queue_welcome($e10, '', 'footer');
emj_check('7: a checkout sign-up and a past buyer get nothing and start no series', !$no9 && !$no10 && $queueRows($e9) === [] && $queueRows($e10) === []
    && $enrollment($e9, 'brand_welcome') === null && $enrollment($e10, 'brand_welcome') === null);

/* ---------- 8. a Brand Partner ---------- */
$e11 = emj_addr('partner');
$stmt = $db->prepare("INSERT INTO m_people (person_ref,account_kind,legacy_distributor_id,canonical_email,email_sha256,display_name,status,source_record_sha256) VALUES ('PER-EMJ-T1','distributor','EMJ-T1',?,?,'EMJ PARTNER','active','x')");
$hash11 = hash('sha256', $e11);
$stmt->bind_param('ss', $e11, $hash11);
$stmt->execute();
$consent($e11);
queue_welcome($e11, 'Ngozi', 'footer');
$row11 = $queueRows($e11)[0] ?? [];
emj_check('8: a Brand Partner gets the welcome without a code', ($row11['flow'] ?? '') === 'welcome' && strpos((string)$row11['html'], 'WELCOME15') === false
    && strpos((string)$row11['check_ref'], 'promo:') === false && (string)$row11['subject'] === 'Welcome to Upward', (string)($row11['subject'] ?? 'none'));

/* ---------- 9. the old welcome emails 2 and 3 give way ---------- */
$e12 = emj_addr('legacywelcome');
foreach (['welcome2', 'welcome3'] as $legacyFlow) {
    $db->query("INSERT INTO m_email_queue (to_email,flow,program_key,program_version,step_key,message_kind,subject,html,status,dedupe_key,created_at,scheduled_at)
        VALUES (".emj_q($db, $e12).",'{$legacyFlow}','brand_welcome','v1','{$legacyFlow}','marketing','Old','<p>old</p>','queued',".emj_q($db, 'emj-legacy:'.$legacyFlow.':'.$e12).",NOW()-INTERVAL 1 DAY,NOW()+INTERVAL 2 DAY)");
}
/* the old code queued welcome 2 and 3 for checkout sign-ups too: a customer who paid before the row was queued */
$e12b = emj_addr('legacywelcome-buyer');
$consent($e12b);
$paidOrder('UP-EMJ-LWB1', $e12b, 2);
foreach (['welcome2', 'welcome3'] as $legacyFlow) {
    $db->query("INSERT INTO m_email_queue (to_email,flow,program_key,program_version,step_key,message_kind,subject,html,status,dedupe_key,created_at,scheduled_at)
        VALUES (".emj_q($db, $e12b).",'{$legacyFlow}','brand_welcome','v1','{$legacyFlow}','marketing','Old','<p>old</p>','queued',".emj_q($db, 'emj-legacy:'.$legacyFlow.':'.$e12b).",NOW()-INTERVAL 1 DAY,NOW()+INTERVAL 2 DAY)");
}
$replaced = journeys_supersede_legacy_welcome($db);
$advance($e12b, 'brand_welcome');
$en12b = $enrollment($e12b, 'brand_welcome');
emj_check('9: a customer who paid before their old welcome rows were queued leaves the welcome series at its first step (purchased) and gets none of its emails',
    ($en12b['status'] ?? '') === 'exited' && ($en12b['exit_reason'] ?? '') === 'purchased' && array_column($queueRows($e12b), 'status') === ['superseded', 'superseded'],
    json_encode([$en12b['status'] ?? null, $en12b['exit_reason'] ?? null, array_column($queueRows($e12b), 'flow')]));
$status12 = array_column($queueRows($e12), 'status');
$count12 = (int)emj_scalar($db, "SELECT COUNT(*) FROM m_lifecycle_enrollments WHERE email=".emj_q($db, $e12)." AND program_key='brand_welcome' AND status='active'");
$again = journeys_supersede_legacy_welcome($db);
emj_check('9: waiting welcome 2 and 3 rows become superseded and the address gets one active series; a second run changes nothing',
    $replaced >= 2 && $status12 === ['superseded', 'superseded'] && $count12 === 1 && $again === 0
    && (int)emj_scalar($db, "SELECT COUNT(*) FROM m_lifecycle_enrollments WHERE email=".emj_q($db, $e12)." AND program_key='brand_welcome'") === 1,
    json_encode([$replaced, $status12, $count12, $again]));

/* ---------- 10. win-back ---------- */
$winbackContact = static function (string $email, int $daysAgo, string $ref) use ($db, $consent, $paidOrder): void {
    $consent($email);
    crm_sync_contact($email, 'Ada Okafor');
    $db->query("UPDATE m_crm_contacts SET country_code='US' WHERE email=".emj_q($db, $email));
    $paidOrder($ref, $email, $daysAgo, 905402, 'CardioFlow');
};
$e13 = emj_addr('winback'); $e14 = emj_addr('winback-buys'); $e15 = emj_addr('winback-old'); $e16 = emj_addr('winback-smartship'); $e17 = emj_addr('winback-legacy');
$winbackContact($e13, 95, 'UP-EMJ-WB13');
$winbackContact($e14, 95, 'UP-EMJ-WB14');
$winbackContact($e15, 400, 'UP-EMJ-WB15');
$winbackContact($e16, 95, 'UP-EMJ-WB16');
$winbackContact($e17, 95, 'UP-EMJ-WB17');
$db->query("INSERT INTO m_subscriptions (email,product_id,status,created_by) VALUES (".emj_q($db, $e16).",905402,'active','emj-test')");
$db->query("INSERT INTO m_email_queue (to_email,flow,program_key,program_version,step_key,message_kind,subject,html,status,dedupe_key,created_at,scheduled_at,sent_at)
    VALUES (".emj_q($db, $e17).",'winback','winback','v1','return_1','marketing','Old win-back','<p>old</p>','sent',".emj_q($db, 'winback-v1:'.$e17.':'.date('Ym', strtotime('-10 days'))).",NOW()-INTERVAL 10 DAY,NOW()-INTERVAL 10 DAY,NOW()-INTERVAL 10 DAY)");
$log = []; journey_scan_winback($db, $log);
$log = []; journey_tick($db, $log);
$wb13 = $queueRows($e13)[0] ?? [];
emj_check('10: a 30-serving bottle last ordered 95 days ago starts win-back and the first email names it',
    ($enrollment($e13, 'winback')['anchor_ref'] ?? '') === 'UP-EMJ-WB13' && ($wb13['flow'] ?? '') === 'winback' && ($wb13['step_key'] ?? '') === 'wb1'
    && strpos((string)$wb13['html'], 'Reorder CardioFlow') !== false && strpos((string)$wb13['check_ref'], 'nobuy') !== false, json_encode($flowsOf($e13)));
$travel($e13, 'winback', 30);
$log = []; journey_tick($db, $log);
$log = []; journey_tick($db, $log);
$travel($e13, 'winback', 60);
$log = []; journey_tick($db, $log);
emj_check('10: the second email 30 days later, and never a third', $flowsOf($e13) === ['winback', 'winback2'] && ($enrollment($e13, 'winback')['status'] ?? '') === 'completed', json_encode($flowsOf($e13)));
$paidOrder('UP-EMJ-WB14B', $e14);
$travel($e14, 'winback', 30);
$log = []; journey_tick($db, $log);
$en14 = $enrollment($e14, 'winback');
emj_check('10: a purchase ends win-back before the second email', ($en14['status'] ?? '') === 'exited' && ($en14['exit_reason'] ?? '') === 'purchased' && $flowsOf($e14) === ['winback'], json_encode([$en14['status'] ?? null, $flowsOf($e14)]));
emj_check('10: lapsed 400 days or on an active Smartship: no win-back', $enrollment($e15, 'winback') === null && $enrollment($e16, 'winback') === null && $queueRows($e15) === [] && $queueRows($e16) === []);
$en17 = $enrollment($e17, 'winback');
emj_check('10: an old win-back already sent since the last order (the live code keyed it by month, winback-v1:EMAIL:YYYYMM) starts the series at the second email', $en17 && $en17['current_step'] === 'winback' && $en17['status'] === 'active'
    && $flowsOf($e17) === ['winback'] && emj_local($en17['next_action_at']) !== '' && email_moment((string)$en17['next_action_at']) > email_now(), json_encode($en17));

/* ---------- 11. birthdays ---------- */
setting_save($db, 'email.birthday_gift_kind', 'percent', 'emj-test', 'email journeys test');
setting_save($db, 'email.birthday_gift_value', 10, 'emj-test', 'email journeys test');
settings_all(true);
$e18 = emj_addr('birthday');
$consent($e18);
crm_sync_contact($e18, 'Ada Okafor');
journey_save_birthday($e18, (int)$birthdayOn->format('n'), (int)$birthdayOn->format('j'));
$log = []; journey_scan_birthday($db, $log, $birthdayOn);
$log2 = []; journey_scan_birthday($db, $log2, $birthdayOn);
$bday = $queueRows($e18);
$promo18 = emj_rows($db, 'SELECT * FROM m_promos WHERE assigned_email='.emj_q($db, $e18))[0] ?? [];
emj_check('11: on the birthday one note is queued for 09:00 local, once a year', count($bday) === 1 && $bday[0]['flow'] === 'birthday' && $bday[0]['dedupe_key'] === 'birthday-v1:'.$e18.':'.$birthdayOn->format('Y')
    && emj_local($bday[0]['scheduled_at']) === $birthdayOn->format('Y-m-d').' 09:00' && $bday[0]['subject'] === 'Happy birthday, Ada. A gift inside', json_encode([count($bday), $bday[0]['scheduled_at'] ?? null, $bday[0]['subject'] ?? null]));
$code18 = (string)($promo18['code'] ?? '');
emj_check('11: the gift is a personal BDAY code: no banner label, this address only, one use, 10%',
    preg_match('/^BDAY[A-Z2-9]{8}$/', $code18) === 1 && (string)$promo18['label'] === '' && (int)$promo18['single_use'] === 1 && (string)$promo18['source'] === 'birthday'
    && (int)$promo18['value'] === 10 && (string)$promo18['kind'] === 'percent' && strpos((string)$bday[0]['html'], $code18) !== false && $bday[0]['check_ref'] === 'promo:'.$code18, $code18);
$livePromo = promo_lookup($code18);
$blockedOther = promo_first_order_blocked($livePromo, 'someone-else@example.test', '');
$blockedSelf = promo_first_order_blocked($livePromo, $e18, '');
$paidOrder('UP-EMJ-BDAY1', $e18, 0, 0, '', $code18);
emj_check('11: the code is refused for another email, works for its owner, and is refused once an order is paid with it; it never shows in the banner',
    $blockedOther && !$blockedSelf && promo_first_order_blocked($livePromo, $e18, '') && promo_personal_block_reason($livePromo, $e18) === 'used'
    && promo_personal_block_reason($livePromo, 'someone-else@example.test') === 'other_email' && (string)(active_promo()['code'] ?? '') !== $code18);
$e19 = emj_addr('leapday');
$consent($e19);
journey_save_birthday($e19, 2, 29);
$log = []; journey_scan_birthday($db, $log, new DateTimeImmutable($commonYear.'-02-28 06:00', $chicago));
$log = []; journey_scan_birthday($db, $log, new DateTimeImmutable($leapYear.'-02-28 06:00', $chicago));
emj_check('11: a Feb 29 birthday is kept on Feb 28 in a common year ('.$commonYear.'), and not on Feb 28 in a leap year', array_column($queueRows($e19), 'dedupe_key') === ['birthday-v1:'.$e19.':'.$commonYear], json_encode(array_column($queueRows($e19), 'dedupe_key')));

/* ---------- 12. the birthday page ---------- */
$e20 = emj_addr('birthdaypage');
$consent($e20);
[$k20, $s20] = $signed(email_signed_url('birthday', $e20, 'birthday.php'));
$form20 = $page('m/birthday.php', ['k' => $k20, 's' => $s20]);
$saved20 = $page('m/birthday.php', [], ['k' => $k20, 's' => $s20, 'csrf' => $pageSession['m_csrf'], 'month' => '3', 'day' => '14']);
$contact20 = journey_contact($e20);
$bad20 = $page('m/birthday.php', [], ['k' => $k20, 's' => strrev($s20), 'csrf' => $pageSession['m_csrf'], 'month' => '5', 'day' => '5']);
$nodate20 = $page('m/birthday.php', [], ['k' => $k20, 's' => $s20, 'csrf' => $pageSession['m_csrf'], 'month' => '2', 'day' => '30']);
$after20 = journey_contact($e20);
emj_check('12: the birthday page with a valid link saves the month and day', strpos($form20, 'Save my birthday') !== false && strpos($form20, 'We only ask for the month and day.') !== false
    && strpos($saved20, 'Saved. Watch your inbox on March 14.') !== false && (int)$contact20['birth_month'] === 3 && (int)$contact20['birth_day'] === 14, substr(strip_tags($saved20), 0, 300));
emj_check('12: a bad signature or a date that does not exist saves nothing', strpos($bad20, 'That link did not work') !== false && strpos($nodate20, 'Choose a month and a day that go together') !== false
    && (int)$after20['birth_month'] === 3 && (int)$after20['birth_day'] === 14);

/* ---------- 13. the journal ---------- */
$e21 = emj_addr('journal-us'); $e22 = emj_addr('journal-ng'); $e23 = emj_addr('journal-noconsent');
$consent($e21); $consent($e22);
crm_sync_contact($e23, 'No Consent');
$db->query("UPDATE m_crm_contacts SET country_code='US' WHERE email=".emj_q($db, $e21));
$db->query("UPDATE m_crm_contacts SET country_code='NG' WHERE email=".emj_q($db, $e22));
$db->query("INSERT INTO m_content_news (slug,title,summary,body_html,status,published_at,updated_by,created_at) VALUES
    ('emj-test-post-1','EMJ Test Post One','The first test post for the journal.','<p>One.</p>','published',NOW()-INTERVAL 2 MINUTE,'emj-test',NOW()),
    ('emj-test-post-2','EMJ Test Post Two','The second test post for the journal.','<p>Two.</p>','published',NOW()-INTERVAL 1 MINUTE,'emj-test',NOW())");
setting_save($db, 'email.journal_last_issue', email_now()->modify('-1 day')->format('Y-m-d'), 'emj-test', 'email journeys test');
$db->query("DELETE FROM m_settings WHERE setting_key='email.journal_issue_posts'");
settings_all(true);
$log = []; journey_scan_journal($db, $log, $issue1);
$journal = static fn(string $email): array => emj_rows($db, "SELECT * FROM m_email_queue WHERE to_email=".emj_q($db, $email)." AND flow='journal'");
$j21 = $journal($e21); $j22 = $journal($e22);
emj_check('13: on the first Tuesday with new posts, one issue per subscriber at 10:00 in their own time',
    count($j21) === 1 && count($j22) === 1 && $journal($e23) === [] && $j21[0]['subject'] === 'EMJ Test Post Two' && $j21[0]['dedupe_key'] === 'journal:'.$issue1->format('Y-m').':'.$e21
    && emj_local($j21[0]['scheduled_at']) === $issue1->format('Y-m-d').' 10:00' && emj_local($j22[0]['scheduled_at'], 'Africa/Lagos') === $issue1->format('Y-m-d').' 10:00', json_encode([$log, $j21[0]['scheduled_at'] ?? null, $j22[0]['scheduled_at'] ?? null]));
$log13a = []; journey_scan_journal($db, $log13a, $issue1->modify('+1 hour'));
$log13b = []; journey_scan_journal($db, $log13b, $issue2);
emj_check('13: the same day again queues nobody twice, and a first Tuesday with nothing new sends nothing',
    count($journal($e21)) === 1 && in_array('journal: no new posts', $log13b, true) && (int)emj_scalar($db, "SELECT COUNT(*) FROM m_email_queue WHERE dedupe_key LIKE 'journal:".$issue2->format('Y-m').":%'") === 0,
    json_encode([$log13a, $log13b]));

/* ---------- 14. the yearly list check ---------- */
$e24 = emj_addr('sunset'); $e25 = emj_addr('sunset-active');
$consent($e24); $consent($e25);
$db->query("UPDATE m_crm_contacts SET consent_updated_at=NOW()-INTERVAL 200 DAY, last_engaged_at=NULL, last_paid_at=NULL WHERE email=".emj_q($db, $e24));
foreach ([$e24, $e25] as $who) for ($i = 0; $i < 4; $i++) {
    $db->query("INSERT INTO m_email_queue (to_email,flow,program_key,program_version,step_key,message_kind,subject,html,status,dedupe_key,created_at,scheduled_at,sent_at)
        VALUES (".emj_q($db, $who).",'broadcast','broadcast','v1','one_off','marketing','Old news','<p>old</p>','sent',".emj_q($db, 'emj-old'.$i.':'.$who).",NOW()-INTERVAL ".(30 + $i)." DAY,NOW()-INTERVAL ".(30 + $i)." DAY,NOW()-INTERVAL ".(30 + $i)." DAY)");
}
$log = []; journey_scan_sunset($db, $log);
$log = []; journey_tick($db, $log);
$ask24 = array_values(array_filter($queueRows($e24), static fn($r) => $r['flow'] === 'sunset_ask'))[0] ?? [];
emj_check('14: a subscriber with no open, click or order in 180 days is asked; a recent one is not',
    ($ask24['subject'] ?? '') === 'Do you still want our emails?' && strpos((string)$ask24['html'], '/m/stay.php?k=') !== false && strpos((string)$ask24['html'], 'Unsubscribe now') !== false
    && (journey_contact($e24)['sunset_status'] ?? '') === 'asked' && $enrollment($e25, 'sunset') === null, json_encode([$log, $ask24['subject'] ?? null]));
$db->query("UPDATE m_email_queue SET status='sent', sent_at=NOW()-INTERVAL 1 MINUTE WHERE id=".(int)($ask24['id'] ?? 0));
$travel($e24, 'sunset', 14);
$log = []; journey_tick($db, $log);
$refused = mail_enqueue($e24, '', 'broadcast', 'EMJ news', broadcast_html('EMJ news', eui_p('Hello.')), 'emj-broadcast:'.$e24);
$accepted = mail_enqueue($e25, '', 'broadcast', 'EMJ news', broadcast_html('EMJ news', eui_p('Hello.')), 'emj-broadcast:'.$e25);
emj_check('14: 14 days later with no answer marketing email stops: status sunset, a broadcast is refused at enqueue and the audience leaves them out',
    (journey_contact($e24)['sunset_status'] ?? '') === 'sunset' && !$refused && $accepted && !isset(broadcast_audience('all')[$e24]) && isset(broadcast_audience('all')[$e25]),
    json_encode([journey_contact($e24)['sunset_status'] ?? null, $refused, $accepted]));
preg_match('~/m/stay\.php\?k=([a-f0-9]+)&(?:amp;)?s=([a-f0-9]+)~', (string)($ask24['html'] ?? ''), $stay24);
$badStay = $page('m/stay.php', ['k' => (string)($stay24[1] ?? ''), 's' => strrev((string)($stay24[2] ?? ''))]);
$sunsetAfterBad = (string)(journey_contact($e24)['sunset_status'] ?? '');
$goodStay = $page('m/stay.php', ['k' => (string)($stay24[1] ?? ''), 's' => (string)($stay24[2] ?? '')]);
emj_check('14: the keep-me link sets kept (a bad signature changes nothing)', strpos($badStay, 'That link did not work') !== false && $sunsetAfterBad === 'sunset'
    && strpos($goodStay, 'You are still on the list') !== false && (journey_contact($e24)['sunset_status'] ?? '') === 'kept'
    && mail_marketing_allowed($e24, 'broadcast', 'broadcast', 'v1'), substr(strip_tags($goodStay), 0, 200));

/* ---------- 15. every template, for a reader in the US and one in Nigeria ---------- */
$db->query("UPDATE m_countries SET enabled=1 WHERE country_code='NG'");
countries_all(false, true);
$db->query("UPDATE m_promos SET ends_at=NOW()+INTERVAL 3 DAY WHERE code='WELCOME15'");
$db->query("INSERT INTO m_promos (code,kind,value,label,active,ends_at) VALUES ('EMJBACK10','percent',10,'',1,NOW()+INTERVAL 20 DAY)");
setting_save($db, 'email.winback_offer_code', 'EMJBACK10', 'emj-test', 'email journeys test');
settings_all(true);
$posts15 = emj_rows($db, "SELECT id,slug,title,summary,published_at FROM m_content_news WHERE slug LIKE 'emj-test-post-%' ORDER BY published_at DESC");
$address = function_exists('company_setting') ? trim((string)company_setting('address')) : '';
$problems = [];
$rendered = 0;
foreach (['US' => [emj_addr('render-us'), 'Ada Okafor', 'America/Chicago'], 'NG' => [emj_addr('render-ng'), 'Ngozi Eze', 'Africa/Lagos']] as $cc => [$who, $name, $zone]) {
    $consent($who);
    crm_sync_contact($who, $name);
    $currency = $cc === 'NG' ? 'NGN' : 'USD';
    $db->query("UPDATE m_crm_contacts SET country_code='{$cc}', currency='{$currency}' WHERE email=".emj_q($db, $who));
    $quiz = ['goal' => 'sugar', 'detail' => 'afternoon', 'objection' => 'price', 'email' => $who, 'id' => 1, 'created_at' => journey_db_time(email_now()->modify('-1 day'))];
    $order = ['ref' => 'UP-EMJ-R'.$cc, 'paid_at' => journey_db_time(email_now()->modify('-95 days')), 'product' => 'CardioFlow', 'pid' => 905402, 'program_only' => false,
        'lines' => 1, 'supply_end' => journey_db_time(email_now()->modify('-60 days'))];
    $gift = journey_birthday_code($db, $who, ['kind' => 'percent', 'value' => 10, 'days' => 14], new DateTimeImmutable('now', new DateTimeZone($zone)), $zone);
    $templates = [
        'welcome' => email_tpl_welcome($name, $who, $cc),
        'free_guide' => email_tpl_free_guide($name, $who, $cc),
        'welcome_find' => email_tpl_welcome_find($name, $who, $cc),
        'welcome_science' => email_tpl_welcome_science($name, $who, $cc),
        'welcome_howto' => email_tpl_welcome_howto($name, $who, $cc, email_signed_url('birthday', $who, 'birthday.php'), true),
        'welcome_proof' => email_tpl_welcome_proof($name, $who, $cc, ['text' => 'I take it with breakfast and my afternoons feel steady now.', 'who' => 'Ada on GlucoseMax']),
        'welcome_lastcall' => email_tpl_welcome_lastcall($name, $who, $cc),
        'quiz_followup' => email_tpl_quiz_followup($quiz, $rec5, $cc, $name),
        'quiz_objection' => email_tpl_quiz_objection($quiz, $rec5, $cc, $currency, $name),
        'winback' => email_tpl_winback($name, $who, $cc, $order, $zone),
        'winback2' => email_tpl_winback2($name, $who, $cc, $order),
        'birthday' => tpl_birthday($name, $gift, $zone),
        'birthday:nogift' => tpl_birthday($name, '', $zone),
        'journal' => email_tpl_journal($posts15, $name, $issue1),
        'sunset_ask' => email_tpl_sunset_ask($name, email_signed_url('stay', $who, 'stay.php'), unsub_url($who)),
    ];
    foreach ($templates as $key => $tpl) {
        $flow = explode(':', $key)[0];
        /* the last call for the welcome code is not written for a reader in Nigeria, where percent-off codes do not run (Reward Plan) */
        if ($cc === 'NG' && $key === 'welcome_lastcall') { if ($tpl !== null) $problems[] = 'NG welcome_lastcall: written for a code that does not work there'; continue; }
        if (!is_array($tpl)) { $problems[] = "{$cc} {$key}: no template"; continue; }
        [$subject, $html, $check] = array_pad($tpl, 3, '');
        if (!mail_enqueue($who, $name, $flow, (string)$subject, (string)$html, 'emj-render:'.$key.':'.$who, 0, ['check_ref' => (string)$check, 'country' => $cc])) { $problems[] = "{$cc} {$key}: not queued"; continue; }
        $out = (string)emj_scalar($db, 'SELECT html FROM m_email_queue WHERE dedupe_key='.emj_q($db, 'emj-render:'.$key.':'.$who));
        $rendered++;
        if (preg_match('/[\x{2012}-\x{2015}]|&(?:mdash|ndash|#821[12]|#x201[34]);/iu', $subject.$out)) $problems[] = "{$cc} {$key}: a dash";
        if ($cc === 'NG' && strpos($out, '$') !== false) $problems[] = "NG {$key}: a dollar sign";
        if ($cc === 'US' && strpos($out, '₦') !== false) $problems[] = "US {$key}: a naira sign";
        if (in_array($key, ['quiz_followup', 'winback'], true) && strpos($out, $cc === 'NG' ? '₦' : '$') === false) $problems[] = "{$cc} {$key}: no price in the local currency";
        if ((strpos($out, '&dagger;') !== false || strpos($out, '†') !== false) && strpos($out, 'These statements have not been evaluated by the Food and Drug Administration') === false) $problems[] = "{$cc} {$key}: a dagger without the footnote";
        if (strpos($out, '/unsubscribe.php?e=') === false) $problems[] = "{$cc} {$key}: no unsubscribe link";
        if ($address === '' || strpos($out, esc($address)) === false) $problems[] = "{$cc} {$key}: no postal address";
        preg_match_all('~href="([^"]*/m/shop\.php[^"]*)"~', $out, $shop);
        foreach ($shop[1] as $href) if (strpos($href, 'utm_source=email') === false) $problems[] = "{$cc} {$key}: a shop link without utm";
    }
}
emj_check('15: every template of the group, for a US and a Nigerian reader: no dash, local currency, the footnote with any dagger, unsubscribe and postal address, utm on shop links',
    $problems === [] && $rendered === 29, implode('; ', array_slice($problems, 0, 12)).' (rendered '.$rendered.')');

/* ---------- 16. copy that must say what is true ---------- */
/* the free guide page signs the reader up for the welcome series: it must not promise one email */
$freePage = $page('m/free.php');
emj_check('16: the free guide page does not promise "one email" (it starts the welcome series)', strpos($freePage, 'The Honest Supplement Guide') !== false
    && stripos($freePage, 'One email') === false, substr(strip_tags($freePage), 0, 300));
/* a free-shipping welcome code: never "comes off single bottles" (free shipping covers the whole order), and it
   "gets you" free shipping, not "takes" it */
$GLOBALS['upward_email_sample_code'] = ['code' => 'SHIPFREE', 'line' => 'free shipping on your first order',
    'promo' => ['code' => 'SHIPFREE', 'kind' => 'freeship', 'value' => 0, 'ends_at' => journey_db_time(email_now()->modify('+3 days'))]];
$fsWelcome = email_tpl_welcome('Ada', '', 'US');
$fsReminder = email_lead_code_reminder(email_lead_code(''));
$fsLast = email_tpl_welcome_lastcall('Ada', '', 'US');
$GLOBALS['upward_email_sample_code'] = ['code' => 'WELCOME15', 'line' => '15% off your first order',
    'promo' => ['code' => 'WELCOME15', 'kind' => 'percent', 'value' => 15, 'ends_at' => journey_db_time(email_now()->modify('+3 days'))]];
$pctWelcome = email_tpl_welcome('Ada', '', 'US');
$pctReminder = email_lead_code_reminder(email_lead_code(''));
unset($GLOBALS['upward_email_sample_code']);
emj_check('16: a free-shipping welcome code reads "gets you free shipping" and never "comes off single bottles"; a percent code still "takes 15% off" and comes off single bottles',
    $fsWelcome[0] === 'Your free shipping code is inside' && strpos($fsWelcome[1], 'comes off single bottles') === false
    && strpos($fsReminder, 'gets you free shipping on your first order') !== false && strpos($fsReminder, 'takes free shipping') === false
    && is_array($fsLast) && strpos($fsLast[1], 'gets you free shipping on your first order') !== false && strpos($fsLast[1], 'takes free shipping') === false
    && strpos($pctWelcome[1], 'It comes off single bottles; packs already carry their own price.') !== false && strpos($pctReminder, 'takes 15% off your first order') !== false,
    json_encode([$fsWelcome[0], strip_tags($fsReminder), strip_tags($pctReminder)]));
/* the quiz follow-up's heading is the formula's promise, a structure/function claim: it carries its dagger */
$quizMail = email_tpl_quiz_followup(['goal' => 'sugar', 'detail' => 'afternoon', 'email' => '', 'created_at' => journey_db_time(email_now()->modify('-1 day'))], $rec5, 'US', 'Ada');
$quizPromise = trim((string)(product_outcome('UPW-GLUCOSEMAX-60')['promise'] ?? ''));
emj_check('16: the quiz follow-up heading (the product promise) carries its dagger, and the FDA statement is in the footer',
    $quizPromise !== '' && preg_match('~<h1[^>]*>'.preg_quote(esc(rtrim($quizPromise)), '~')."\u{2020}</h1>~u", $quizMail[1]) === 1
    && strpos($quizMail[1], 'These statements have not been evaluated by the Food and Drug Administration') !== false, $quizPromise);

/* ---------- clean up ---------- */
$cleanup();
$db->query('UPDATE m_promos SET ends_at='.($welcomeEnds === null ? 'NULL' : emj_q($db, (string)$welcomeEnds))." WHERE code='WELCOME15'");
if ($ngBefore) { $db->query('UPDATE m_countries SET enabled='.(int)$ngBefore['enabled']." WHERE country_code='NG'"); countries_all(false, true); }
foreach ($keptSettings as $key => $json) {
    if ($json === null) $db->query('DELETE FROM m_settings WHERE setting_key='.emj_q($db, $key));
    else $db->query('UPDATE m_settings SET value_json='.emj_q($db, (string)$json).' WHERE setting_key='.emj_q($db, $key));
}
settings_all(true);

echo $failures === 0 ? "\nEMAIL JOURNEYS PASS\n" : "\n{$failures} EMAIL JOURNEYS FAILURE(S)\n";
exit($failures === 0 ? 0 : 1);
