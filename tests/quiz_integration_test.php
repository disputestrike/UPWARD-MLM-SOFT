<?php
declare(strict_types=1);

/*
 * The routine finder (real MySQL): seven questions with a branch per problem, a match for every problem from
 * the lineup and its printed doses, a plain answer to each objection, the answers kept, the owner's summary,
 * and the follow-up a day later only for people who opted in and have not bought.
 * Creates every fixture it needs and removes it afterwards.
 */
putenv('APP_ENV=test');
putenv('APP_URL=http://upward.test');
putenv('APP_SECRET=quiz-ci-secret-at-least-32-characters-long-yes');
foreach (['APPROVED_MARKETING_PROGRAMS', 'EMAIL_SENDING_ENABLED', 'LIFECYCLE_SCANS'] as $n) putenv($n);
require_once __DIR__.'/../m/inc/orders.php';
require_once __DIR__.'/../m/inc/mailer.php';
require_once __DIR__.'/../m/inc/quiz_engine.php';

$db = db();
if (!$db) { fwrite(STDERR, "FAIL - integration database unavailable\n"); exit(1); }
$failures = 0;
function qz_check(string $name, bool $condition): void
{
    global $failures;
    echo ($condition ? 'PASS' : 'FAIL')." - {$name}\n";
    if (!$condition) $failures++;
}
function qz_sql(mysqli $db, string $sql): void { if (!$db->query($sql)) throw new RuntimeException('fixture failed: '.$db->error.' :: '.$sql); }
function qz_scalar(mysqli $db, string $sql) { $r = $db->query($sql); $row = $r ? $r->fetch_row() : null; return $row ? $row[0] : null; }

/* ---------- the questions ---------- */
$questions = quiz_questions();
$keys = array_column($questions, 'key');
qz_check('seven questions, in the order the funnel needs', $keys === ['goal', 'detail', 'outcome', 'tried', 'objection', 'start', 'who']);
$goals = array_keys(quiz_problems());
$lineupGoals = array_column(product_lineup(), 'goal');
qz_check('every bottle in the lineup is a problem on question 1, and nothing else is', count($goals) === count($lineupGoals) && !array_diff($goals, $lineupGoals) && !array_diff($lineupGoals, $goals));
$branchOk = true; foreach ($goals as $g) if (count(quiz_details()[$g] ?? []) < 3) $branchOk = false;
qz_check('question 2 branches once per problem with at least three answers each', $branchOk);
$clean = quiz_clean(['goal' => 'sugar', 'detail' => 'afternoon', 'outcome' => 'steadier', 'tried' => 'store', 'objection' => 'price', 'start' => 'routine', 'who' => 'me']);
qz_check('answers are reduced to known option keys', $clean === ['goal' => 'sugar', 'detail' => 'afternoon', 'outcome' => 'steadier', 'tried' => 'store', 'objection' => 'price', 'start' => 'routine', 'who' => 'me']);
$dirty = quiz_clean(['goal' => 'sugar<script>', 'detail' => 'night', 'outcome' => 'x', 'objection' => "price'"]);
qz_check('an unknown or off-branch answer becomes blank, never stored raw', $dirty['goal'] === '' && $dirty['detail'] === '' && $dirty['outcome'] === '' && $dirty['objection'] === 'price');
$sameBranch = quiz_clean(['goal' => 'urinary', 'detail' => 'busy']);
qz_check('a branch answer counts only for its own problem', $sameBranch['detail'] === 'busy');
$urinary = json_encode([quiz_problems()['urinary'], quiz_details()['urinary']]);
qz_check('the urinary answers never pair UroBalance with night trips or urgency (owner, 2026-12-08)', !preg_match('/night|urgen/i', $urinary) && quiz_clean(['goal' => 'urinary', 'detail' => 'night'])['detail'] === '', $urinary);

/* ---------- the match, for every problem ---------- */
$allMatch = true; $allDoses = true; $allLearn = true; $allClaims = true;
foreach ($goals as $g) {
    $rec = quiz_recommend(['goal' => $g, 'detail' => array_key_first(quiz_details()[$g])]);
    if (!$rec['entry'] || $rec['entry']['goal'] !== $g) $allMatch = false;
    if (count($rec['doses']) < 2 || $rec['why_primary'] === '' || strpos($rec['why_primary'], $rec['entry']['name']) === false) $allDoses = false;
    if (!$rec['learn']) $allLearn = false;
    if (!$rec['claims']) $allClaims = false;
}
qz_check('every problem matches its own lineup bottle', $allMatch);
qz_check('every match carries at least two printed doses and names the bottle in its reason', $allDoses);
qz_check('every match links the goal guide and the label claims', $allLearn && $allClaims);
qz_check('an unknown problem matches nothing rather than guessing', quiz_recommend(['goal' => 'nothing'])['entry'] === null);
$rec = quiz_recommend(['goal' => 'heart', 'detail' => 'stairs']);
qz_check('the reason repeats when the problem shows', strpos($rec['why_primary'], 'on stairs and walks') !== false);
$objOk = true;
foreach (['notsure', 'price', 'pills', 'forget', 'new'] as $o) { [$h, $p] = quiz_objection_answer($o, $rec); if ($h === '' || strlen($p) < 40) $objOk = false; }
qz_check('each of the five objections gets a heading and a real answer', $objOk);
[$h, $p] = quiz_objection_answer('notsure', $rec);
qz_check('"not sure it works" is answered with the printed amounts', strpos($p, 'Nattokinase') !== false && strpos($p, 'FU') !== false);
[$h, $p] = quiz_objection_answer('forget', $rec);
qz_check('"I forget" mentions Smartship only when it is switched on', subscriptions_enabled() ? strpos($p, 'Smartship') !== false : strpos($p, 'Smartship') === false);

/* ---------- the record and the owner's summary ---------- */
$db->query("DELETE FROM m_quiz_answers WHERE email LIKE 'quiz-test-%@example.test'");
$db->query("DELETE FROM m_orders WHERE ref LIKE 'QZ-TEST-%'");
$before = quiz_summary();
$id1 = quiz_store('quiz-test-one@example.test', ['goal' => 'sugar', 'detail' => 'afternoon', 'outcome' => 'steadier', 'tried' => 'store', 'objection' => 'price', 'start' => 'one', 'who' => 'me'], $rec, true);
$id2 = quiz_store('quiz-test-two@example.test', ['goal' => 'sugar', 'detail' => 'meals', 'outcome' => 'routine', 'tried' => 'nothing', 'objection' => 'notsure', 'start' => 'routine', 'who' => 'parent'], $rec, false);
$id3 = quiz_store('quiz-test-three@example.test', ['goal' => 'heart', 'detail' => 'cold', 'outcome' => 'myself', 'tried' => 'doctor', 'objection' => 'price', 'start' => 'decide', 'who' => 'me'], $rec, true);
qz_check('every set of answers is kept with its own id', $id1 > 0 && $id2 > 0 && $id3 > 0);
$after = quiz_summary();
$sugar = 0; foreach ($after['goal'] as $r) if ($r['key'] === 'sugar') $sugar = $r['n'];
$sugarBefore = 0; foreach ($before['goal'] as $r) if ($r['key'] === 'sugar') $sugarBefore = $r['n'];
$price = 0; foreach ($after['objection'] as $r) if ($r['key'] === 'price') $price = $r['n'];
$priceBefore = 0; foreach ($before['objection'] as $r) if ($r['key'] === 'price') $priceBefore = $r['n'];
qz_check('the owner sees three more takers, two naming sugar and two naming price', $after['takers'] === $before['takers'] + 3 && $sugar === $sugarBefore + 2 && $price === $priceBefore + 2);
$labelOk = false; foreach ($after['goal'] as $r) if ($r['key'] === 'sugar' && $r['label'] === 'Energy crashes and sugar cravings') $labelOk = true;
qz_check('the summary carries the answer in the customer\'s words', $labelOk);
qz_sql($db, "INSERT INTO m_orders (ref,email,name,status,payment_status,total,amount_captured,sales_rate,currency,paid_at,created_at,price_channel) VALUES ('QZ-TEST-1','quiz-test-three@example.test','Quiz Three','paid','captured',30,30,1,'USD',NOW(),NOW(),'retail')");
$withBuyer = quiz_summary();
qz_check('a taker who buys afterwards is counted as a buyer', $withBuyer['buyers'] === $before['buyers'] + 1);

/* ---------- the follow-up a day later ---------- */
qz_check('the follow-up is a registered marketing program, approved by default', mail_program('quiz_followup') === ['quiz_followup', 'v1', 'routine_1'] && marketing_program_approved('quiz_followup', 'v1') && !mail_is_transactional('quiz_followup'));
$seed = require __DIR__.'/../database/seed/ops.php';
qz_check('the seed approves it too', strpos($seed['values']['APPROVED_MARKETING_PROGRAMS'], 'quiz_followup_v1') !== false);
qz_check('nothing is due in the first 20 hours', !array_filter(quiz_followup_due($db, 100), static fn($r) => strpos($r['email'], 'quiz-test-') === 0));
qz_sql($db, "UPDATE m_quiz_answers SET created_at=NOW()-INTERVAL 1 DAY WHERE email LIKE 'quiz-test-%@example.test'");
$due = array_values(array_filter(quiz_followup_due($db, 100), static fn($r) => strpos($r['email'], 'quiz-test-') === 0));
qz_check('a day later only the opted-in taker who has not bought is due', count($due) === 1 && $due[0]['email'] === 'quiz-test-one@example.test');
consent_record('quiz-test-one@example.test', true, 'quiz-test');
$db->query("DELETE FROM m_email_queue WHERE to_email='quiz-test-one@example.test'");
/* group 2: the follow-up is the first step of the quiz follow-up series (m/inc/journeys.php); its day comes, then the tick queues it */
$db->query("DELETE FROM m_lifecycle_enrollments WHERE email LIKE 'quiz-test-%@example.test'");
$queued = queue_quiz_followup($due[0]);
qz_sql($db, "UPDATE m_lifecycle_enrollments SET enrolled_at=enrolled_at-INTERVAL 1 DAY, next_action_at=NOW()-INTERVAL 1 MINUTE WHERE email='quiz-test-one@example.test' AND program_key='quiz_followup'");
$tickLog = []; journey_tick($db, $tickLog);
$mail = $db->query("SELECT subject,html,flow,message_kind FROM m_email_queue WHERE to_email='quiz-test-one@example.test' ORDER BY id DESC LIMIT 1");
$mail = $mail ? $mail->fetch_assoc() : null;
qz_check('the follow-up is queued as marketing, says what they told us and names the bottle', $queued && $mail && $mail['flow'] === 'quiz_followup' && $mail['message_kind'] === 'marketing'
    && strpos($mail['subject'], 'Steady sugar') !== false && strpos($mail['subject'], 'GlucoseMax') !== false && strpos($mail['html'], 'energy crashes and sugar cravings') !== false && stripos($mail['html'], 'dihydroberberine') !== false && strpos($mail['html'], 'mid-afternoon') !== false);
quiz_mark_followed($db, (int)$due[0]['id']);
qz_check('once followed up it is not scanned again', !array_filter(quiz_followup_due($db, 100), static fn($r) => strpos($r['email'], 'quiz-test-') === 0));
$log = []; journeys_scan($db, $log);
qz_check('the email series job reports its run', (bool)array_filter($log, static fn($l) => strpos($l, 'journeys:') !== false));

/* ---------- clean up ---------- */
$db->query("DELETE FROM m_email_queue WHERE to_email LIKE 'quiz-test-%@example.test'");
$db->query("DELETE FROM m_lifecycle_enrollments WHERE email LIKE 'quiz-test-%@example.test'");
$db->query("DELETE FROM m_lifecycle_events WHERE email LIKE 'quiz-test-%@example.test'");
$db->query("DELETE FROM m_quiz_answers WHERE email LIKE 'quiz-test-%@example.test'");
$db->query("DELETE FROM m_orders WHERE ref LIKE 'QZ-TEST-%'");
$db->query("DELETE FROM m_crm_contacts WHERE email LIKE 'quiz-test-%@example.test'");
$db->query("DELETE FROM m_consent WHERE email LIKE 'quiz-test-%@example.test'");

echo $failures === 0 ? "\nQUIZ PASS\n" : "\n{$failures} QUIZ FAILURE(S)\n";
exit($failures === 0 ? 0 : 1);
