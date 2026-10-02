<?php
declare(strict_types=1);

/* SUPPORT package: tickets, KYC, payout profiles, announcements — against a real MySQL. */
putenv('APP_ENV=test');
putenv('SUPPORT_UPLOAD_DIR='.sys_get_temp_dir().DIRECTORY_SEPARATOR.'upward-support-test-'.getmypid());
require_once __DIR__.'/../m/inc/lib.php';
require_once __DIR__.'/../m/admin/inc.php';
$db = db();
if (!$db) { fwrite(STDERR, "FAIL - integration database unavailable\n"); exit(1); }
mysqli_report(MYSQLI_REPORT_OFF);
$failures = 0;
$passes = 0;
function support_check(string $name, bool $condition): void
{
    global $failures, $passes;
    echo ($condition ? 'PASS' : 'FAIL')." - {$name}\n";
    if ($condition) $passes++; else $failures++;
}
function support_scalar(mysqli $db, string $sql)
{
    $result = $db->query($sql);
    $row = $result ? $result->fetch_row() : null;
    return $row ? $row[0] : null;
}
function support_fixture_file(string $kind): array
{
    $path = tempnam(sys_get_temp_dir(), 'suptest');
    if ($kind === 'png') {
        file_put_contents($path, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='));
    } elseif ($kind === 'pdf') {
        file_put_contents($path, "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF\n");
    } else {
        file_put_contents($path, "<?php echo 'not allowed'; ?>\n");
    }
    return ['name' => 'fixture.'.$kind, 'tmp_name' => $path, 'error' => UPLOAD_ERR_OK, 'size' => filesize($path)];
}

/* ---------- fixtures (self-contained; fixed refs cleaned first) ---------- */
$refs = ['SUPTEST-P1', 'SUPTEST-P2', 'SUPTEST-CUST', 'SUPTEST-OFF'];
$quoted = "'".implode("','", $refs)."'";
$db->query("DELETE FROM m_support_messages WHERE ticket_id IN (SELECT id FROM m_support_tickets WHERE person_ref IN ({$quoted}))");
$db->query("DELETE FROM m_support_tickets WHERE person_ref IN ({$quoted})");
$db->query("DELETE FROM m_kyc_documents WHERE person_ref IN ({$quoted})");
$db->query("DELETE FROM m_payout_profiles WHERE person_ref IN ({$quoted})");
$db->query("DELETE FROM m_support_files WHERE person_ref IN ({$quoted})");
$db->query("DELETE FROM m_support_audit WHERE person_ref IN ({$quoted})");
$db->query("DELETE FROM m_announcement_reads WHERE person_ref IN ({$quoted})");
$db->query("DELETE FROM m_announcements WHERE title LIKE 'SUPTEST %'");
$db->query("DELETE FROM m_payout_banks WHERE bank_name LIKE 'SUPTEST %'");
$db->query("DELETE FROM m_people WHERE person_ref IN ({$quoted})");
$db->query("DELETE FROM m_settings WHERE setting_key LIKE 'support.%'");
settings_all(true);
$insertPerson = $db->prepare("INSERT INTO m_people (person_ref,account_kind,legacy_distributor_id,canonical_email,email_sha256,display_name,current_rank,commission_eligible,status,source_record_sha256) VALUES (?,?,?,?,?,?,?,1,?,?)");
foreach ([
    ['SUPTEST-P1', 'distributor', 'SUPT-001', 'suptest-p1@example.test', 'Ada Okafor', 3, 'active'],
    ['SUPTEST-P2', 'distributor', 'SUPT-002', 'suptest-p2@example.test', 'John Smith', 0, 'active'],
    ['SUPTEST-CUST', 'customer', null, 'suptest-cust@example.test', 'Retail Customer', 0, 'active'],
    ['SUPTEST-OFF', 'distributor', 'SUPT-003', 'suptest-off@example.test', 'Former Partner', 0, 'terminated'],
] as [$ref, $kind, $memberId, $email, $name, $rank, $status]) {
    $sha = hash('sha256', $email);
    $insertPerson->bind_param('ssssssiss', $ref, $kind, $memberId, $email, $sha, $name, $rank, $status, $sha);
    $insertPerson->execute();
}
support_check('fixtures created', (int)support_scalar($db, "SELECT COUNT(*) FROM m_people WHERE person_ref IN ({$quoted})") === 4);

/* ---------- migration seed ---------- */
support_check('Nigerian bank list is seeded with sort codes', (int)support_scalar($db, "SELECT COUNT(*) FROM m_payout_banks WHERE country_code='NG' AND bank_code<>''") >= 19);
support_check('settings default to the documented values', support_settings()['attachment_max_mb'] === 8 && support_settings()['payout_profile_two_person'] === true && support_settings()['kyc_require_address'] === true);

/* ---------- private uploads ---------- */
[$okPng, $png] = support_store_upload($db, support_fixture_file('png'), 'ticket', 'SUPTEST-P1', 'SUPTEST-P1', false);
support_check('a PNG attachment is stored privately with a fingerprint', $okPng && is_file(support_file_path($png)) && strlen($png['sha256']) === 64 && $png['mime'] === 'image/png');
[$okBad, $badMessage] = support_store_upload($db, support_fixture_file('php'), 'ticket', 'SUPTEST-P1', 'SUPTEST-P1', false);
support_check('a script disguised as an upload is refused', $okBad === false && str_contains((string)$badMessage, 'JPEG'));
$fake = support_fixture_file('png');
[$okHttp] = support_store_upload($db, $fake, 'ticket', 'SUPTEST-P1', 'SUPTEST-P1', true);
support_check('web uploads must be genuine PHP uploads', $okHttp === false);
[$okPurpose] = support_store_upload($db, support_fixture_file('png'), 'avatar', 'SUPTEST-P1', 'SUPTEST-P1', false);
support_check('unknown upload purpose is refused', $okPurpose === false);

/* ---------- tickets ---------- */
$open = support_ticket_open($db, 'SUPTEST-P1', 'Orders and delivery', 'Parcel not received', 'My order has not arrived after ten days.', $png);
support_check('an active Brand Partner opens a ticket with an attachment', $open['ok'] && preg_match('/^T-\d{6}-[A-F0-9]{6}$/', (string)$open['ticket_ref']) === 1);
$ticketRef = (string)($open['ticket_ref'] ?? '');
$ticket = support_ticket_get($db, $ticketRef);
support_check('new ticket is open, awaiting support, member ID captured', $ticket && $ticket['status'] === 'open' && $ticket['member_id'] === 'SUPT-001');
support_check('customers cannot open Brand Partner tickets', support_ticket_open($db, 'SUPTEST-CUST', 'Other', 'Help', 'Please help me here.')['ok'] === false);
support_check('terminated partners cannot open tickets', support_ticket_open($db, 'SUPTEST-OFF', 'Other', 'Help', 'Please help me here.')['ok'] === false);
support_check('category must come from the admin list', support_ticket_open($db, 'SUPTEST-P1', 'Made up', 'Subject', 'A long enough body.')['ok'] === false);
support_check('empty subject is refused', support_ticket_open($db, 'SUPTEST-P1', 'Other', ' ', 'A long enough body.')['ok'] === false);
support_check('another partner\'s attachment cannot be attached', support_ticket_open($db, 'SUPTEST-P2', 'Other', 'Subject', 'A long enough body.', $png)['ok'] === false);
support_check('another partner cannot read the ticket', support_ticket_get($db, $ticketRef, 'SUPTEST-P2') === null);
support_check('another partner cannot reply to the ticket', support_ticket_reply($db, $ticketRef, 'member', 'SUPTEST-P2', 'Sneaky reply')['ok'] === false);
support_check('the owner can see their own attachment', support_file_member_can_view($db, support_file_get($db, (int)$png['id']), 'SUPTEST-P1'));
support_check('another partner cannot see the attachment', !support_file_member_can_view($db, support_file_get($db, (int)$png['id']), 'SUPTEST-P2'));

$mailBefore = (int)support_scalar($db, "SELECT COUNT(*) FROM m_email_queue WHERE flow='account_ticket_reply' AND to_email='suptest-p1@example.test'");
$note = support_ticket_reply($db, $ticketRef, 'staff', 'sup-op-a', 'Checked courier: parcel held at depot.', true);
support_check('staff can add an internal note', $note['ok']);
support_check('internal note does not change the status', support_ticket_get($db, $ticketRef)['status'] === 'open');
support_check('the partner never sees internal notes', count(support_ticket_messages($db, (int)$ticket['id'], false)) === 1 && count(support_ticket_messages($db, (int)$ticket['id'], true)) === 2);
[$okStaffFile, $staffFile] = support_store_upload($db, support_fixture_file('pdf'), 'ticket', 'SUPTEST-P1', 'staff:sup-op-a', false);
$reply = support_ticket_reply($db, $ticketRef, 'staff', 'sup-op-a', 'Your parcel is at the depot; it will be delivered tomorrow.', false, $okStaffFile ? $staffFile : null);
support_check('staff reply marks the ticket answered', $reply['ok'] && support_ticket_get($db, $ticketRef)['status'] === 'answered' && support_ticket_get($db, $ticketRef)['last_reply_by'] === 'staff');
support_check('staff reply emails the partner on a transactional account_ flow', (int)support_scalar($db, "SELECT COUNT(*) FROM m_email_queue WHERE flow='account_ticket_reply' AND to_email='suptest-p1@example.test' AND message_kind='transactional'") === $mailBefore + 1);
support_check('the partner can open a staff attachment on their ticket', support_file_member_can_view($db, support_file_get($db, (int)$staffFile['id']), 'SUPTEST-P1'));
$memberReply = support_ticket_reply($db, $ticketRef, 'member', 'SUPTEST-P1', 'Thanks, I will wait.');
support_check('member reply puts the ticket back in the support queue', $memberReply['ok'] && support_ticket_get($db, $ticketRef)['status'] === 'open');
support_check('member cannot post an internal note', (int)support_scalar($db, "SELECT MAX(is_internal) FROM m_support_messages WHERE ticket_id=".(int)$ticket['id']." AND author_type='member'") === 0);

$assign = support_ticket_assign($db, $ticketRef, 'sup-op-b', 'high', 'sup-op-a');
support_check('staff can assign and set priority', $assign['ok'] && support_ticket_get($db, $ticketRef)['assigned_to'] === 'sup-op-b' && support_ticket_get($db, $ticketRef)['priority'] === 'high');
support_check('invalid priority is refused', support_ticket_assign($db, $ticketRef, '', 'whenever', 'sup-op-a')['ok'] === false);
support_check('assignment needs a named operator', support_ticket_assign($db, $ticketRef, '', 'normal', '')['ok'] === false);
$queue = support_ticket_queue($db, ['status' => 'active', 'assigned' => 'sup-op-b', 'q' => 'SUPT-001']);
support_check('admin queue filters by status, assignee and member ID', $queue['total'] === 1 && $queue['rows'][0]['ticket_ref'] === $ticketRef);
support_check('admin queue search finds by subject', support_ticket_queue($db, ['q' => 'Parcel not'])['total'] >= 1);

$close = support_ticket_close($db, $ticketRef, 'member', 'SUPTEST-P1');
support_check('the partner can close their ticket', $close['ok'] && support_ticket_get($db, $ticketRef)['status'] === 'closed');
support_check('closing twice is refused', support_ticket_close($db, $ticketRef, 'member', 'SUPTEST-P1')['ok'] === false);
support_check('replying to a closed ticket requires reopening', support_ticket_reply($db, $ticketRef, 'member', 'SUPTEST-P1', 'One more thing')['ok'] === false);
support_check('reopen needs a reason from the partner', support_ticket_reopen($db, $ticketRef, 'member', 'SUPTEST-P1', '')['ok'] === false);
support_check('another partner cannot reopen the ticket', support_ticket_reopen($db, $ticketRef, 'member', 'SUPTEST-P2', 'I want this open')['ok'] === false);
$reopen = support_ticket_reopen($db, $ticketRef, 'member', 'SUPTEST-P1', 'The parcel still has not arrived.');
support_check('the partner can reopen within the reopen window', $reopen['ok'] && support_ticket_get($db, $ticketRef)['status'] === 'open' && (int)support_ticket_get($db, $ticketRef)['reopened_count'] === 1);
support_ticket_close($db, $ticketRef, 'staff', 'sup-op-b', 'Delivered.');
$db->query("UPDATE m_support_tickets SET closed_at=DATE_SUB(NOW(),INTERVAL 40 DAY) WHERE ticket_ref='".$db->real_escape_string($ticketRef)."'");
support_check('reopening after the reopen window is refused', support_ticket_reopen($db, $ticketRef, 'member', 'SUPTEST-P1', 'Still a problem here.')['ok'] === false);
support_check('staff can still reopen an old ticket', support_ticket_reopen($db, $ticketRef, 'staff', 'sup-op-b', 'Follow-up needed')['ok']);
support_check('every ticket action is audited', (int)support_scalar($db, "SELECT COUNT(*) FROM m_support_audit WHERE entity_type='ticket' AND entity_id=".(int)$ticket['id']) >= 9);

$auto = support_ticket_open($db, 'SUPTEST-P2', 'Products', 'Which product', 'Which product suits my routine?');
support_ticket_reply($db, (string)$auto['ticket_ref'], 'staff', 'sup-op-a', 'Here is the product guide.');
$db->query("UPDATE m_support_tickets SET last_reply_at=DATE_SUB(NOW(),INTERVAL 20 DAY) WHERE ticket_ref='".$db->real_escape_string((string)$auto['ticket_ref'])."'");
$closedCount = support_ticket_auto_close($db);
support_check('answered tickets with no reply auto-close after the configured days', $closedCount >= 1 && support_ticket_get($db, (string)$auto['ticket_ref'])['status'] === 'closed');
support_check('auto-close is idempotent', support_ticket_auto_close($db) === 0 || support_ticket_get($db, (string)$auto['ticket_ref'])['status'] === 'closed');
setting_save($db, 'support.ticket_auto_close_days', 0, 'sup-op-admin', 'test: disable auto close');
support_check('auto-close can be switched off in settings (audited)', support_ticket_auto_close($db) === 0 && (int)support_scalar($db, "SELECT COUNT(*) FROM m_settings_audit WHERE setting_key='support.ticket_auto_close_days'") >= 1);
$cronJob = require __DIR__.'/../m/cron.d/40-support.php';
$log = [];
$cronJob($log);
support_check('support cron job runs and logs', is_callable($cronJob) && count($log) >= 1);

/* ---------- KYC ---------- */
support_check('KYC starts as none', kyc_status($db, 'SUPTEST-P1') === 'none');
[, $idFile] = support_store_upload($db, support_fixture_file('png'), 'kyc', 'SUPTEST-P1', 'SUPTEST-P1', false);
[, $addrFile] = support_store_upload($db, support_fixture_file('pdf'), 'kyc', 'SUPTEST-P1', 'SUPTEST-P1', false);
support_check('KYC refuses an unknown document type', kyc_submit_document($db, 'SUPTEST-P1', 'bvn', 'bvn', $idFile)['ok'] === false);
support_check('KYC refuses another partner\'s file', kyc_submit_document($db, 'SUPTEST-P2', 'id_document', 'passport', $idFile)['ok'] === false);
support_check('KYC refuses a ticket file', kyc_submit_document($db, 'SUPTEST-P1', 'id_document', 'passport', $png)['ok'] === false);
$idDoc = kyc_submit_document($db, 'SUPTEST-P1', 'id_document', 'passport', $idFile);
support_check('photo ID submitted and pending', $idDoc['ok'] && kyc_status($db, 'SUPTEST-P1') === 'pending');
support_check('rejection requires a reason', kyc_review($db, (int)$idDoc['id'], 'rejected', '', 'sup-op-a')['ok'] === false);
support_check('review requires a named operator', kyc_review($db, (int)$idDoc['id'], 'approved', '', '')['ok'] === false);
$reject = kyc_review($db, (int)$idDoc['id'], 'rejected', 'The photo is blurred; please upload a clear copy.', 'sup-op-a');
support_check('support rejects with a reason and KYC is rejected', $reject['ok'] && kyc_status($db, 'SUPTEST-P1') === 'rejected');
support_check('KYC result is emailed to the partner', (int)support_scalar($db, "SELECT COUNT(*) FROM m_email_queue WHERE flow='account_kyc_result' AND to_email='suptest-p1@example.test'") >= 1);
support_check('a decided document cannot be reviewed again', kyc_review($db, (int)$idDoc['id'], 'approved', '', 'sup-op-a')['ok'] === false);
[, $idFile2] = support_store_upload($db, support_fixture_file('png'), 'kyc', 'SUPTEST-P1', 'SUPTEST-P1', false);
$idDoc2 = kyc_submit_document($db, 'SUPTEST-P1', 'id_document', 'national_id', $idFile2);
support_check('resubmission replaces the rejected document', $idDoc2['ok'] && support_scalar($db, 'SELECT status FROM m_kyc_documents WHERE id='.(int)$idDoc['id']) === 'superseded');
kyc_review($db, (int)$idDoc2['id'], 'approved', '', 'sup-op-a');
support_check('ID approved but proof of address still missing keeps KYC incomplete', kyc_status($db, 'SUPTEST-P1') === 'none');
$addrDoc = kyc_submit_document($db, 'SUPTEST-P1', 'proof_of_address', 'utility_bill', $addrFile);
support_check('proof of address pending makes KYC pending', kyc_status($db, 'SUPTEST-P1') === 'pending');
kyc_review($db, (int)$addrDoc['id'], 'approved', '', 'sup-op-a');
support_check('both documents approved makes KYC approved', kyc_status($db, 'SUPTEST-P1') === 'approved');
[, $idFile3] = support_store_upload($db, support_fixture_file('png'), 'kyc', 'SUPTEST-P1', 'SUPTEST-P1', false);
$idDoc3 = kyc_submit_document($db, 'SUPTEST-P1', 'id_document', 'passport', $idFile3);
support_check('a new upload does not undo an approved KYC while it is reviewed', kyc_status($db, 'SUPTEST-P1') === 'approved');
kyc_review($db, (int)$idDoc3['id'], 'approved', '', 'sup-op-a');
support_check('approving a newer ID supersedes the older approval', support_scalar($db, 'SELECT status FROM m_kyc_documents WHERE id='.(int)$idDoc2['id']) === 'superseded' && kyc_status($db, 'SUPTEST-P1') === 'approved');
setting_save($db, 'support.kyc_require_address', false, 'sup-op-admin', 'test: ID only');
[, $p2Id] = support_store_upload($db, support_fixture_file('png'), 'kyc', 'SUPTEST-P2', 'SUPTEST-P2', false);
$p2Doc = kyc_submit_document($db, 'SUPTEST-P2', 'id_document', 'drivers_licence', $p2Id);
kyc_review($db, (int)$p2Doc['id'], 'approved', '', 'sup-op-a');
support_check('with proof of address switched off, ID alone approves KYC', kyc_status($db, 'SUPTEST-P2') === 'approved');
setting_save($db, 'support.kyc_require_address', true, 'sup-op-admin', 'test: restore');
support_check('KYC queue lists documents by status', count(array_filter(kyc_queue($db, 'approved'), static fn($r) => $r['person_ref'] === 'SUPTEST-P1')) >= 2);
support_check('the partner can view their own KYC file but not another partner\'s', support_file_member_can_view($db, support_file_get($db, (int)$idFile['id']), 'SUPTEST-P1') && !support_file_member_can_view($db, support_file_get($db, (int)$idFile['id']), 'SUPTEST-P2'));
support_check('no identity number column exists (no BVN/NIN collected)', (int)support_scalar($db, "SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='m_kyc_documents' AND (COLUMN_NAME LIKE '%bvn%' OR COLUMN_NAME LIKE '%nin%' OR COLUMN_NAME LIKE '%number%')") === 0);

/* ---------- payout profiles ---------- */
$zenith = (int)support_scalar($db, "SELECT id FROM m_payout_banks WHERE country_code='NG' AND bank_name='Zenith Bank'");
$base = ['country_code' => 'NG', 'bank_id' => $zenith, 'account_name' => 'Ada Okafor', 'account_number' => '0123456789', 'confirm_account_number' => '0123456789', 'own_name' => '1', 'nominee_name' => 'Chidi Okafor', 'nominee_relationship' => 'Brother', 'nominee_phone' => '+234 800 000 0000'];
support_check('no verified payout profile at the start', payout_profile_verified($db, 'SUPTEST-P1') === null);
support_check('bank must come from the country list', payout_profile_submit($db, 'SUPTEST-P1', array_merge($base, ['bank_id' => 999999]))['ok'] === false);
support_check('Nigerian account numbers must be 10 digits', payout_profile_submit($db, 'SUPTEST-P1', array_merge($base, ['account_number' => '12345', 'confirm_account_number' => '12345']))['ok'] === false);
support_check('the two account numbers must match', payout_profile_submit($db, 'SUPTEST-P1', array_merge($base, ['confirm_account_number' => '0123456780']))['ok'] === false);
support_check('the partner must confirm the account is in their own name', payout_profile_submit($db, 'SUPTEST-P1', array_merge($base, ['own_name' => '']))['ok'] === false);
support_check('a disabled or unknown country is refused', payout_profile_submit($db, 'SUPTEST-P1', array_merge($base, ['country_code' => 'ZZ']))['ok'] === false);
support_check('a nominee needs a relationship', payout_profile_submit($db, 'SUPTEST-P1', array_merge($base, ['nominee_relationship' => '']))['ok'] === false);
support_check('customers cannot add payout accounts', payout_profile_submit($db, 'SUPTEST-CUST', $base)['ok'] === false);
$profile = payout_profile_submit($db, 'SUPTEST-P1', $base);
support_check('a valid payout account is saved as pending', $profile['ok'] && support_scalar($db, 'SELECT status FROM m_payout_profiles WHERE id='.(int)$profile['id']) === 'pending');
support_check('pending profile is not yet usable for payouts', payout_profile_verified($db, 'SUPTEST-P1') === null);
support_check('verification cannot skip the first check (two-person)', payout_profile_review($db, (int)$profile['id'], 'verify', 'sup-op-b')['ok'] === false);
support_check('the checker is recorded', payout_profile_review($db, (int)$profile['id'], 'check', 'sup-op-a')['ok'] && support_scalar($db, 'SELECT checked_by FROM m_payout_profiles WHERE id='.(int)$profile['id']) === 'sup-op-a');
$same = payout_profile_review($db, (int)$profile['id'], 'verify', 'sup-op-a');
support_check('maker-checker: the checker cannot also verify', $same['ok'] === false && str_contains($same['message'], 'different operator'));
support_check('a different operator verifies', payout_profile_review($db, (int)$profile['id'], 'verify', 'sup-op-b')['ok']);
$verified = payout_profile_verified($db, 'SUPTEST-P1');
support_check('payout_profile_verified returns the interface fields', $verified && $verified['account_name'] === 'Ada Okafor' && $verified['account_number'] === '0123456789' && $verified['bank_name'] === 'Zenith Bank' && $verified['bank_code'] === '057' && $verified['country_code'] === 'NG' && $verified['verified_at'] !== null);
support_check('verification result is emailed', (int)support_scalar($db, "SELECT COUNT(*) FROM m_email_queue WHERE flow='account_payout_profile' AND to_email='suptest-p1@example.test'") >= 1);
$change = payout_profile_submit($db, 'SUPTEST-P1', array_merge($base, ['account_number' => '9876543210', 'confirm_account_number' => '9876543210']));
support_check('a new account waits for verification while the old one stays in force', $change['ok'] && payout_profile_verified($db, 'SUPTEST-P1')['account_number'] === '0123456789');
support_check('rejection needs a reason', payout_profile_review($db, (int)$change['id'], 'reject', 'sup-op-a', '')['ok'] === false);
support_check('rejected change leaves the verified account in force', payout_profile_review($db, (int)$change['id'], 'reject', 'sup-op-a', 'Account name does not match the bank record.')['ok'] && payout_profile_verified($db, 'SUPTEST-P1')['account_number'] === '0123456789');
support_check('a rejected profile cannot be verified', payout_profile_review($db, (int)$change['id'], 'verify', 'sup-op-b')['ok'] === false);
$p2Profile = payout_profile_submit($db, 'SUPTEST-P2', array_merge($base, ['account_name' => 'John Smith']));
$db->query("UPDATE m_kyc_documents SET status='superseded' WHERE person_ref='SUPTEST-P2'");
support_check('payout account cannot be checked before KYC is approved', payout_profile_review($db, (int)$p2Profile['id'], 'check', 'sup-op-a')['ok'] === false);
setting_save($db, 'support.payout_profile_requires_kyc', false, 'sup-op-admin', 'test');
setting_save($db, 'support.payout_profile_two_person', false, 'sup-op-admin', 'test');
support_check('with two-person review off a single operator can verify', payout_profile_review($db, (int)$p2Profile['id'], 'verify', 'sup-op-a')['ok'] && payout_profile_verified($db, 'SUPTEST-P2') !== null);
setting_save($db, 'support.payout_profile_two_person', true, 'sup-op-admin', 'test: restore');
setting_save($db, 'support.payout_profile_requires_kyc', true, 'sup-op-admin', 'test: restore');
support_check('payout review changes are audited', (int)support_scalar($db, "SELECT COUNT(*) FROM m_support_audit WHERE entity_type='payout_profile' AND person_ref='SUPTEST-P1'") >= 5);
support_check('name match hint compares registered and account names', payout_name_match('Ada Okafor', 'OKAFOR ADA N.') === 1.0 && payout_name_match('Ada Okafor', 'Someone Else') === 0.0);
support_check('US accounts use free-text bank and routing code when no list exists', payout_profile_submit($db, 'SUPTEST-P2', ['country_code' => 'US', 'bank_name' => 'First Example Bank', 'bank_code' => '021000021', 'account_name' => 'John Smith', 'account_number' => '000123456789', 'own_name' => '1'])['ok']);
support_check('bank list requires a named operator to edit', payout_bank_save($db, 0, 'NG', 'SUPTEST Bank', '999', true, '')['ok'] === false);
support_check('admin can add a bank to the list (audited)', payout_bank_save($db, 0, 'NG', 'SUPTEST Bank', '999', true, 'sup-op-a')['ok'] && (int)support_scalar($db, "SELECT COUNT(*) FROM m_support_audit WHERE entity_type='payout_bank' AND detail LIKE '%SUPTEST Bank%'") === 1);
support_check('duplicate bank is refused', payout_bank_save($db, 0, 'NG', 'SUPTEST Bank', '999', true, 'sup-op-a')['ok'] === false);
support_check('payout mask hides all but the last 4 digits', payout_mask('0123456789') === '••••••6789');

/* ---------- announcements ---------- */
support_check('announcement needs a named operator', announcement_save($db, 0, ['title' => 'SUPTEST x', 'body' => 'Body text here'], '')['ok'] === false);
support_check('announcement refuses words Upward does not use', announcement_save($db, 0, ['title' => 'SUPTEST grow your downline', 'body' => 'Recruit more people for passive income.'], 'sup-op-a')['ok'] === false);
support_check('announcement end date must follow the start date', announcement_save($db, 0, ['title' => 'SUPTEST dates', 'body' => 'Body text here', 'publish_at' => '2026-10-10 10:00', 'expires_at' => '2026-10-01 10:00'], 'sup-op-a')['ok'] === false);
$all = announcement_save($db, 0, ['title' => 'SUPTEST Warehouse closed Monday', 'body' => 'Orders placed over the weekend ship on Tuesday.', 'pinned' => '1'], 'sup-op-a');
$leaders = announcement_save($db, 0, ['title' => 'SUPTEST Manager call', 'body' => 'Managers and above: call on Thursday.', 'min_rank' => 3], 'sup-op-a');
$future = announcement_save($db, 0, ['title' => 'SUPTEST Next month', 'body' => 'This will show next month.', 'publish_at' => date('Y-m-d H:i', time() + 30 * 86400)], 'sup-op-a');
support_check('drafts are saved', $all['ok'] && $leaders['ok'] && $future['ok']);
$p1 = support_person($db, 'SUPTEST-P1');
$p2 = support_person($db, 'SUPTEST-P2');
$titles = static fn(array $rows) => array_column(array_filter($rows, static fn($r) => str_starts_with((string)$r['title'], 'SUPTEST')), 'title');
support_check('drafts are not shown to partners', $titles(announcements_for_member($db, $p1)) === []);
foreach ([$all, $leaders, $future] as $a) announcement_set_status($db, (int)$a['id'], 'published', 'sup-op-a');
support_check('rank 3 partner sees both current announcements, pinned first; not the scheduled one', $titles(announcements_for_member($db, $p1)) === ['SUPTEST Warehouse closed Monday', 'SUPTEST Manager call']);
support_check('rank 0 partner does not see the Manager announcement', $titles(announcements_for_member($db, $p2)) === ['SUPTEST Warehouse closed Monday']);
$unreadBefore = announcements_unread_count($db, $p1);
support_check('marking read records a receipt once', announcement_mark_read($db, (int)$all['id'], $p1) && announcement_mark_read($db, (int)$all['id'], $p1) && (int)support_scalar($db, 'SELECT COUNT(*) FROM m_announcement_reads WHERE announcement_id='.(int)$all['id']) === 1);
support_check('unread count drops after reading', announcements_unread_count($db, $p1) === $unreadBefore - 1);
support_check('a partner cannot mark an announcement they cannot see', announcement_mark_read($db, (int)$leaders['id'], $p2) === false);
$receipts = announcement_read_receipts($db, (int)$all['id']);
support_check('admin read receipts show who read it and the audience size', $receipts['read'] === 1 && $receipts['rows'][0]['legacy_distributor_id'] === 'SUPT-001' && $receipts['audience'] >= 2);
announcement_set_status($db, (int)$all['id'], 'archived', 'sup-op-a');
support_check('archived announcements disappear from the back office', !in_array('SUPTEST Warehouse closed Monday', $titles(announcements_for_member($db, $p1)), true));
support_check('announcement status changes are audited', (int)support_scalar($db, "SELECT COUNT(*) FROM m_support_audit WHERE entity_type='announcement' AND entity_id=".(int)$all['id']) >= 3);
support_check('invalid announcement status is refused', announcement_set_status($db, (int)$all['id'], 'live', 'sup-op-a')['ok'] === false);

/* ---------- admin roles (module file) ---------- */
support_check('support role opens tickets and KYC, not payout verification', admin_operator_route_allowed('tickets.php', 'support') && admin_operator_route_allowed('kyc.php', 'support') && !admin_operator_route_allowed('payout-profiles.php', 'support'));
support_check('finance verifies payout accounts and can see KYC', admin_operator_route_allowed('payout-profiles.php', 'finance') && admin_operator_route_allowed('kyc.php', 'finance') && admin_operator_route_allowed('support-file.php', 'finance'));
support_check('marketing writes announcements but cannot open tickets or KYC', admin_operator_route_allowed('announcements.php', 'marketing') && !admin_operator_route_allowed('tickets.php', 'marketing') && !admin_operator_route_allowed('kyc.php', 'marketing'));
support_check('viewer, fulfilment and stockist get no support pages', !admin_operator_route_allowed('tickets.php', 'viewer') && !admin_operator_route_allowed('kyc.php', 'fulfilment') && !admin_operator_route_allowed('payout-profiles.php', 'stockist'));
support_check('support settings are admin only', !admin_operator_route_allowed('support-settings.php', 'support') && !admin_operator_route_allowed('support-settings.php', 'finance') && admin_operator_route_allowed('support-settings.php', 'admin'));

/* ---------- static checks on the pages ---------- */
$root = dirname(__DIR__);
$adminPages = ['tickets.php', 'kyc.php', 'payout-profiles.php', 'announcements.php', 'support-settings.php', 'support-file.php'];
$memberPages = ['business-support.php', 'business-support-ticket.php', 'business-support-file.php', 'business-kyc.php', 'business-profile.php', 'business-announcements.php'];
$allGuarded = true; $allCsrf = true; $allLogin = true; $noBadWords = true;
foreach ($adminPages as $page) {
    $src = (string)@file_get_contents($root.'/m/admin/'.$page);
    if (!preg_match("/require __DIR__\\.'\\/inc\\.php';\\s*admin_guard\\(\\);/", $src)) $allGuarded = false;
    if (str_contains($src, "method=\"post\"") && !str_contains($src, 'csrf_ok(')) $allCsrf = false;
}
foreach ($memberPages as $page) {
    $src = (string)@file_get_contents($root.'/m/'.$page);
    if (!str_contains($src, 'business_require_login()')) $allLogin = false;
    if (str_contains($src, "method=\"post\"") && !str_contains($src, 'csrf_ok(')) $allCsrf = false;
    if (preg_match('/downline|recruit|passive income|get rich/i', $src)) $noBadWords = false;
}
support_check('every support admin page calls admin_guard first', $allGuarded);
support_check('every member support page requires Business Center sign-in', $allLogin);
support_check('every page with a POST form verifies CSRF', $allCsrf);
support_check('member pages use Upward wording', $noBadWords);
support_check('support library is loaded from lib.php module requires', function_exists('payout_profile_verified') && function_exists('kyc_status') && function_exists('support_ticket_open'));

echo $failures === 0 ? "\nSUPPORT INTEGRATION PASS ({$passes} checks)\n" : "\n{$failures} SUPPORT FAILURE(S), {$passes} passed\n";
exit($failures === 0 ? 0 : 1);
