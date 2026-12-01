<?php
declare(strict_types=1);

/*
 * Receipts, credit notes and account emails (m/inc/notify.php) against a real database:
 * signed links, the receipt document, and that each event is emailed exactly once.
 */
putenv('APP_ENV=test');
putenv('APP_URL=http://upward.test');
putenv('APP_SECRET=receipts-emails-ci-secret-at-least-32-characters');
putenv('EMAIL_SENDING_ENABLED=0');

require_once __DIR__.'/../m/inc/lib.php';

$failures = 0;
function re_check(string $name, bool $condition): void
{
    global $failures;
    echo ($condition ? 'PASS' : 'FAIL')." - {$name}\n";
    if (!$condition) $failures++;
}

$db = db();
if (!$db) { fwrite(STDERR, "FAIL - integration database unavailable\n"); exit(1); }
$db->query("DELETE FROM m_email_queue WHERE to_email LIKE '%@receipts.test'");

function re_queue(mysqli $db, string $flow, string $email): array
{
    $stmt = $db->prepare('SELECT subject,html,status FROM m_email_queue WHERE flow=? AND to_email=? ORDER BY id');
    $stmt->bind_param('ss', $flow, $email);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

/* ---------- pure: plain text part ---------- */
$text = mail_html_to_text('<h1>Order&nbsp;confirmed</h1><p>Hi Ada,</p><p>Total: <b>&#8358;45,000</b></p><table><tr><td>Item</td><td>1</td></tr></table><a href="https://upward.test/m/r?x=1&amp;y=2">Open receipt</a><script>alert(1)</script>');
re_check('plain text keeps the words, drops tags and scripts', strpos($text, 'Order confirmed') !== false && strpos($text, 'Hi Ada,') !== false && strpos($text, '<') === false && strpos($text, 'alert') === false);
re_check('plain text keeps links as label (url)', strpos($text, 'Open receipt (https://upward.test/m/r?x=1&y=2)') !== false);
re_check('plain text decodes entities', strpos($text, '₦45,000') !== false);

/* ---------- signed links ---------- */
$link = notify_doc_link('receipt', 'UP-AB12CD34');
parse_str((string)parse_url($link, PHP_URL_QUERY), $q);
re_check('a receipt link verifies', $link !== '' && notify_doc_valid('receipt', (string)$q['o'], (string)$q['x'], (string)$q['s']));
re_check('another order does not verify with that signature', !notify_doc_valid('receipt', 'UP-AB12CD35', (string)$q['x'], (string)$q['s']));
re_check('a changed expiry does not verify', !notify_doc_valid('receipt', (string)$q['o'], (string)((int)$q['x'] + 1), (string)$q['s']));
re_check('a receipt signature cannot open a credit note', !notify_doc_valid('credit-note', (string)$q['o'], (string)$q['x'], (string)$q['s']));
$past = time() - 10;
re_check('an expired link does not verify', !notify_doc_valid('receipt', 'UP-AB12CD34', (string)$past, notify_doc_signature('receipt', 'UP-AB12CD34', $past)));
re_check('garbage does not verify', !notify_doc_valid('receipt', 'x', 'y', 'z'));

/* ---------- a paid order and its receipt ---------- */
function re_order(mysqli $db, string $ref, string $email, array $fields = []): int
{
    $f = array_merge(['name' => 'Ada Okafor', 'subtotal' => 45000, 'total' => 45000, 'currency' => 'NGN', 'payment_status' => 'captured', 'status' => 'paid',
        'payment_provider' => 'paystack', 'payment_reference' => 'PSK-REF-77', 'country_code' => 'NG', 'tax' => 0, 'address' => '1 Test Road, Lagos'], $fields);
    $stmt = $db->prepare("INSERT INTO m_orders (ref,email,name,address,subtotal,total,currency,payment_status,status,payment_provider,payment_reference,country_code,tax,paid_at,commissionable_bv,purchaser_person_ref,compensation_sponsor_id,user_id)
        VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,NOW(),?,?,?,?)");
    $bv = (float)($f['bv'] ?? 0); $person = (string)($f['person'] ?? ''); $sponsor = (string)($f['sponsor'] ?? ''); $uid = (string)($f['user_id'] ?? '');
    $stmt->bind_param('ssssddssssssddsss', $ref, $email, $f['name'], $f['address'], $f['subtotal'], $f['total'], $f['currency'], $f['payment_status'], $f['status'], $f['payment_provider'], $f['payment_reference'], $f['country_code'], $f['tax'], $bv, $person, $sponsor, $uid);
    if (!$stmt->execute()) throw new RuntimeException('order insert: '.$stmt->error);
    $id = (int)$db->insert_id;
    $item = $db->prepare("INSERT INTO m_order_items (order_id,product_id,name,qty,price) VALUES (?,9101,'PressBalance',1,45000)");
    $item->bind_param('i', $id);
    $item->execute();
    return $id;
}
$db->query("DELETE FROM m_orders WHERE ref IN ('UP-00000A01','UP-00000A02','UP-00000A03')");
re_order($db, 'UP-00000A01', 'ada@receipts.test', ['tax' => 3375]);
$order = notify_order_load($db, 'UP-00000A01');
$doc = receipt_document_html($order, 'receipt');
re_check('the receipt shows the seller name and address', strpos($doc, company_setting('legal_name', 'Upward International LLC')) !== false && strpos($doc, 'Irving') !== false);
re_check('the receipt shows the order, line, total and currency symbol', strpos($doc, 'UP-00000A01') !== false && strpos($doc, 'PressBalance') !== false && strpos($doc, '₦45,000') !== false);
re_check('the receipt shows the payment method and reference', strpos($doc, 'Paystack') !== false && strpos($doc, 'PSK-REF-77') !== false);
re_check('a Nigerian order says VAT, not sales tax', strpos($doc, '>VAT<') !== false && strpos($doc, 'Sales tax') === false);
re_check('a customer order shows no PV', strpos($doc, 'PV earned') === false);
re_order($db, 'UP-00000A02', 'partner@receipts.test', ['bv' => 25, 'person' => 'PER-TEST', 'country_code' => 'US', 'currency' => 'USD', 'tax' => 2.5, 'subtotal' => 25, 'total' => 27.5]);
$partnerDoc = receipt_document_html(notify_order_load($db, 'UP-00000A02'), 'invoice');
re_check('a partner order shows PV earned', strpos($partnerDoc, 'PV earned') !== false && strpos($partnerDoc, '25') !== false);
re_check('a US order says Sales tax', strpos($partnerDoc, 'Sales tax') !== false);
re_check('hostile text in a name is escaped', strpos(receipt_document_html(['name' => '<script>x</script>'] + notify_order_load($db, 'UP-00000A01'), 'receipt'), '<script>x') === false);

/* ---------- delivered ---------- */
notify_order_delivered($db, 'UP-00000A01');
notify_order_delivered($db, 'UP-00000A01');
$delivered = re_queue($db, 'account_order_delivered', 'ada@receipts.test');
re_check('a delivered email is queued once however often it is triggered', count($delivered) === 1 && strpos($delivered[0]['subject'], 'UP-00000A01') !== false);
re_check('the delivered email carries a working receipt link', preg_match('~/m/receipt\.php\?o=UP-00000A01&amp;x=\d+&amp;s=[a-f0-9]{64}~', $delivered[0]['html']) === 1);
re_check('the delivered email greets by first name and has the company address', strpos($delivered[0]['html'], 'Hi Ada,') !== false && strpos($delivered[0]['html'], 'Irving') !== false);

/* ---------- refund ---------- */
$db->query("DELETE FROM m_payment_adjustments WHERE order_ref='UP-00000A01'");
$db->query("UPDATE m_orders SET amount_refunded=10000 WHERE ref='UP-00000A01'");
$db->query("INSERT INTO m_payment_adjustments (order_ref,provider,provider_event_id,provider_adjustment_id,kind,amount,currency,outcome) VALUES ('UP-00000A01','paystack','evt-receipts-1','adj-1','refund_partial',10000,'NGN','recorded')");
$first = notify_scan_refunds($db);
$second = notify_scan_refunds($db);
$refund = re_queue($db, 'account_refund_issued', 'ada@receipts.test');
re_check('a refund is emailed once across repeated scans', $first >= 1 && $second === 0 && count($refund) === 1);
re_check('the refund email states the amount in the order currency and links the credit note', strpos($refund[0]['html'], '₦10,000') !== false && strpos($refund[0]['html'], '/m/credit-note.php?o=UP-00000A01') !== false);
$credit = receipt_document_html(notify_order_load($db, 'UP-00000A01'), 'credit-note');
re_check('the credit note shows the refunded amount and the original total', strpos($credit, '₦10,000') !== false && strpos($credit, '₦45,000') !== false && strpos($credit, 'Credit note') !== false);

/* ---------- partner events ---------- */
/* program emails go only to a partner whose own country runs the Brand Partner program (go-live audit 2026-11-12, #128):
   the sponsor's country, Nigeria, runs it here whatever an earlier test left; it is put back at the end of this section */
$ngBefore = ($r = $db->query("SELECT enabled,brand_partner_program FROM m_countries WHERE country_code='NG'")) ? $r->fetch_assoc() : null;
$db->query("UPDATE m_countries SET enabled=1,brand_partner_program=1 WHERE country_code='NG'");
countries_all(false, true);
$db->query("DELETE FROM m_people WHERE legacy_distributor_id IN ('RT-SPONSOR','RT-NEW')");
$db->query("DELETE FROM m_sponsor_relationships WHERE member_id IN ('RT-SPONSOR','RT-NEW')");
$db->query("DELETE FROM m_member_profiles WHERE member_id IN ('RT-SPONSOR','RT-NEW')");
foreach ([['RT-SPONSOR', 'Sponsor Partner', 'sponsor@receipts.test'], ['RT-NEW', 'Newcomer Person', 'new@receipts.test']] as [$id, $name, $mail]) {
    $stmt = $db->prepare("INSERT INTO m_people (person_ref,account_kind,legacy_distributor_id,canonical_email,email_sha256,display_name,status,source_record_sha256) VALUES (?,'distributor',?,?,?,?,'active','x')");
    $ref = 'PER-'.$id; $hash = hash('sha256', $mail);
    $stmt->bind_param('sssss', $ref, $id, $mail, $hash, $name);
    $stmt->execute();
}
$db->query("INSERT INTO m_member_profiles (member_id,country_code) VALUES ('RT-SPONSOR','NG') ON DUPLICATE KEY UPDATE country_code='NG'");
$db->query("INSERT INTO m_sponsor_relationships (member_id,sponsor_id,source_row_id,source_record_sha256,relationship_status,effective_at) VALUES ('RT-NEW','RT-SPONSOR','rt-1','x','active',NOW())");
notify_scan_team_joins($db); notify_scan_team_joins($db);
$joined = re_queue($db, 'account_team_enrolled', 'sponsor@receipts.test');
re_check('a new team member is announced to the sponsor once, by first name and ID', count($joined) === 1 && strpos($joined[0]['html'], 'Newcomer') !== false && strpos($joined[0]['html'], 'RT-NEW') !== false && strpos($joined[0]['html'], 'new@receipts.test') === false);

re_order($db, 'UP-00000A03', 'buyer@receipts.test', ['name' => 'Buyer Person', 'bv' => 25, 'sponsor' => 'RT-SPONSOR', 'user_id' => 'RT-BUYER']);
notify_scan_team_orders($db); notify_scan_team_orders($db);
$teamOrder = re_queue($db, 'account_team_order', 'sponsor@receipts.test');
re_check('an order through a partner link is announced once, with the buyer first name but not their email', count($teamOrder) === 1 && strpos($teamOrder[0]['html'], 'Buyer') !== false && strpos($teamOrder[0]['html'], 'buyer@receipts.test') === false && strpos($teamOrder[0]['html'], '₦45,000') !== false);

$db->query("DELETE FROM m_comp_week_members WHERE period_ref='RT-PERIOD'");
$db->query("DELETE FROM m_compensation_periods WHERE period_ref='RT-PERIOD'");
$db->query("INSERT INTO m_compensation_periods (period_ref,starts_at,ends_at,plan_version,status,posted_at) VALUES ('RT-PERIOD',NOW()-INTERVAL 7 DAY,NOW(),'test','posted',NOW())");
$db->query("INSERT INTO m_comp_week_members (period_ref,participant_id,week_ends_at,gross_points) VALUES ('RT-PERIOD','RT-SPONSOR',NOW(),12.5),('RT-PERIOD','RT-NEW',NOW(),0)");
notify_scan_statements($db); notify_scan_statements($db);
$statement = re_queue($db, 'account_statement_posted', 'sponsor@receipts.test');
re_check('a posted statement is emailed once, in the partner own currency', count($statement) === 1 && strpos($statement[0]['html'], '12.5 points') !== false && strpos($statement[0]['html'], '₦') !== false);
re_check('a partner with zero points gets no statement email', re_queue($db, 'account_statement_posted', 'new@receipts.test') === []);

$db->query("DELETE FROM m_compensation_payout_requests WHERE request_ref='RT-PAYOUT'");
$db->query("INSERT INTO m_compensation_payout_requests (request_ref,participant_id,amount,requested_by,status,requested_at) VALUES ('RT-PAYOUT','RT-SPONSOR',20,'RT-SPONSOR','requested',NOW())");
notify_scan_payouts($db);
$db->query("UPDATE m_compensation_payout_requests SET status='paid',paid_at=NOW() WHERE request_ref='RT-PAYOUT'");
notify_scan_payouts($db); notify_scan_payouts($db);
$payout = re_queue($db, 'account_payout_status', 'sponsor@receipts.test');
re_check('each payout status is emailed once (received, then paid)', count($payout) === 2 && strpos($payout[0]['html'], 'received') !== false && strpos($payout[1]['html'], 'paid') !== false);

$db->query("DELETE FROM m_rank_events WHERE rank_event_ref='RT-RANK'");
$db->query("INSERT INTO m_rank_events (rank_event_ref,participant_id,previous_rank,achieved_rank,evidence_sha256,achieved_at) VALUES ('RT-RANK','RT-SPONSOR',0,2,'x',NOW())");
notify_scan_ranks($db); notify_scan_ranks($db);
$rank = re_queue($db, 'account_rank_achieved', 'sponsor@receipts.test');
re_check('a rank-up is emailed once with the rank name', count($rank) === 1 && strpos($rank[0]['html'], 'Star') !== false);

if ($ngBefore) { $db->query('UPDATE m_countries SET enabled='.(int)$ngBefore['enabled'].',brand_partner_program='.(int)$ngBefore['brand_partner_program']." WHERE country_code='NG'"); countries_all(false, true); }
re_check('all of these are transactional account emails', mail_is_transactional('account_refund_issued') && mail_is_transactional('account_statement_posted') && mail_is_transactional('account_payout_status') && mail_is_transactional('account_payment_link'));
re_check('no email body uses the old cream palette or a serif font', strpos(implode('', array_column(array_merge($delivered, $refund, $joined), 'html')), 'Georgia') === false);

if ($failures) { echo "\nRECEIPTS AND EMAILS INTEGRATION FAILURES: {$failures}\n"; exit(1); }
echo "\nRECEIPTS AND EMAILS INTEGRATION PASS\n";
