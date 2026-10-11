<?php
declare(strict_types=1);

/* SUPPORT package: tickets, KYC, payout profiles, announcements, admin roles and every page,
   against a real MySQL. Self-contained: creates its own fixtures and cleans fixed refs first. */
putenv('APP_ENV=test');
if (!getenv('APP_URL')) putenv('APP_URL=http://upward.test');
if (!getenv('APP_SECRET')) putenv('APP_SECRET=support-integration-secret-at-least-32-chars');
$uploadDir = sys_get_temp_dir().DIRECTORY_SEPARATOR.'upward-support-test-'.getmypid();
putenv('SUPPORT_UPLOAD_DIR='.$uploadDir);
$opHash = password_hash('support-test-operator-password', PASSWORD_BCRYPT, ['cost' => 4]);
$operatorsJson = json_encode([
    ['id' => 'sup-op-a', 'email' => 'sup-op-a@example.test', 'password_hash' => $opHash, 'role' => 'support'],
    ['id' => 'sup-op-b', 'email' => 'sup-op-b@example.test', 'password_hash' => $opHash, 'role' => 'support'],
    ['id' => 'fin-op-a', 'email' => 'fin-op-a@example.test', 'password_hash' => $opHash, 'role' => 'finance'],
    ['id' => 'fin-op-b', 'email' => 'fin-op-b@example.test', 'password_hash' => $opHash, 'role' => 'finance'],
    ['id' => 'mkt-op-a', 'email' => 'mkt-op-a@example.test', 'password_hash' => $opHash, 'role' => 'marketing'],
    ['id' => 'adm-op-a', 'email' => 'adm-op-a@example.test', 'password_hash' => $opHash, 'role' => 'admin'],
], JSON_UNESCAPED_SLASHES);
putenv('ADMIN_OPERATORS_JSON='.$operatorsJson);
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

/**
 * Renders one page in a separate PHP process with a prepared session, GET and POST, the way a
 * web request would run it. Returns the page output (header() redirects produce no output).
 */
function support_page(string $page, array $session, array $get = [], array $post = []): string
{
    global $operatorsJson, $uploadDir;
    $root = dirname(__DIR__);
    $spec = [
        'root' => $root, 'page' => $page, 'session' => $session, 'get' => $get, 'post' => $post,
        'env' => ['APP_ENV' => 'test', 'APP_URL' => (string)getenv('APP_URL'), 'APP_SECRET' => (string)getenv('APP_SECRET'),
            'SUPPORT_UPLOAD_DIR' => $uploadDir, 'ADMIN_OPERATORS_JSON' => $operatorsJson],
    ];
    $specFile = tempnam(sys_get_temp_dir(), 'supspec');
    file_put_contents($specFile, json_encode($spec, JSON_UNESCAPED_SLASHES));
    $harness = sys_get_temp_dir().DIRECTORY_SEPARATOR.'support-page-harness-'.getmypid().'.php';
    if (!is_file($harness)) {
        file_put_contents($harness, <<<'PHP'
<?php
$spec = json_decode((string)file_get_contents($argv[1]), true);
foreach ($spec['env'] as $key => $value) putenv($key.'='.$value);
$_SERVER['REQUEST_METHOD'] = $spec['post'] ? 'POST' : 'GET';
$_SERVER['SCRIPT_NAME'] = '/'.$spec['page'];
$_SERVER['PHP_SELF'] = '/'.$spec['page'];
$_SERVER['REQUEST_URI'] = '/'.$spec['page'];
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
$_SERVER['HTTP_HOST'] = 'upward.test';
$_GET = $spec['get'];
$_POST = $spec['post'];
$_REQUEST = array_merge($_GET, $_POST);
$_FILES = [];
require $spec['root'].'/m/inc/lib.php';
foreach ($spec['session'] as $key => $value) $_SESSION[$key] = $value;
chdir(dirname($spec['root'].'/'.$spec['page']));
require $spec['root'].'/'.$spec['page'];
PHP);
    }
    $process = proc_open([PHP_BINARY, $harness, $specFile], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
    if (!is_resource($process)) return '';
    $out = (string)stream_get_contents($pipes[1]);
    $err = (string)stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    proc_close($process);
    @unlink($specFile);
    if (preg_match('/(Fatal error|Uncaught|Warning:|Notice:|Deprecated:)/', $out.$err)) return 'PAGE-ERROR '.$out.$err;
    return $out;
}
function support_member_session(string $personRef, string $csrf = 'support-test-csrf'): array
{
    return ['m_person_ref' => $personRef, 'm_business_login_at' => time(), 'm_last_seen' => time(), 'm_csrf' => $csrf];
}
function support_admin_session(string $operatorId, string $role, string $csrf = 'support-test-csrf'): array
{
    return ['m_admin' => 1, 'm_admin_last_seen' => time(), 'm_admin_authenticated_at' => time(), 'm_admin_operator_id' => $operatorId,
        'm_admin_role' => $role, 'm_admin_email' => $operatorId.'@example.test', 'm_admin_session_version' => 1, 'm_csrf' => $csrf];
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
$db->query("DELETE FROM m_account_credentials WHERE person_ref IN ({$quoted})");
$db->query("DELETE FROM m_people WHERE person_ref IN ({$quoted})");
$db->query("DELETE FROM m_rate WHERE rkey LIKE 'support-%:SUPTEST-%'");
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
$credentialHash = password_hash('support-test-partner-password', PASSWORD_BCRYPT, ['cost' => 4]);
foreach (['SUPTEST-P1', 'SUPTEST-P2'] as $ref) {
    $credential = $db->prepare("INSERT INTO m_account_credentials (person_ref,password_hash,status,email_verified_at) VALUES (?,?,'active',NOW())");
    $credential->bind_param('ss', $ref, $credentialHash);
    $credential->execute();
}
support_check('fixtures created', (int)support_scalar($db, "SELECT COUNT(*) FROM m_people WHERE person_ref IN ({$quoted})") === 4
    && (int)support_scalar($db, "SELECT COUNT(*) FROM m_account_credentials WHERE person_ref IN ({$quoted})") === 2);

/* ---------- migration seed and settings ---------- */
support_check('Nigerian bank list is seeded with sort codes', (int)support_scalar($db, "SELECT COUNT(*) FROM m_payout_banks WHERE country_code='NG' AND bank_code<>''") >= 19);
support_check('settings default to the documented values', support_settings()['attachment_max_mb'] === 8 && support_settings()['payout_profile_two_person'] === true
    && support_settings()['kyc_require_address'] === true && support_settings()['ticket_reopen_days'] === 30 && support_settings()['ticket_auto_close_days'] === 14);
support_check('settings changes need a named operator', support_settings_save($db, ['attachment_max_mb' => '5'], '', 'test change')['ok'] === false);
support_check('settings changes need a reason', support_settings_save($db, ['attachment_max_mb' => '5'], 'adm-op-a', '')['ok'] === false);
support_check('out-of-range settings are refused', support_settings_save($db, ['attachment_max_mb' => '50'], 'adm-op-a', 'test change')['ok'] === false
    && support_settings_save($db, ['ticket_reopen_days' => 'ten'], 'adm-op-a', 'test change')['ok'] === false);
support_check('an empty category list is refused', support_settings_save($db, ['ticket_categories' => "  \n "], 'adm-op-a', 'test change')['ok'] === false);
$savedCategories = support_settings_save($db, ['ticket_categories' => "Orders and delivery\nProducts\nOther\nProducts", 'attachment_max_mb' => '6'], 'adm-op-a', 'test: shorter list');
support_check('admin saves categories and limits (deduplicated, audited)', $savedCategories['ok'] && support_settings()['ticket_categories'] === ['Orders and delivery', 'Products', 'Other']
    && support_settings()['attachment_max_mb'] === 6 && (int)support_scalar($db, "SELECT COUNT(*) FROM m_settings_audit WHERE setting_key='support.ticket_categories' AND changed_by='adm-op-a'") >= 1);
support_settings_save($db, ['ticket_categories' => implode("\n", SUPPORT_DEFAULT_CATEGORIES), 'attachment_max_mb' => '8'], 'adm-op-a', 'test: restore defaults');

/* ---------- private uploads ---------- */
[$okPng, $png] = support_store_upload($db, support_fixture_file('png'), 'ticket', 'SUPTEST-P1', 'SUPTEST-P1', false);
support_check('a PNG attachment is stored privately with a fingerprint', $okPng && is_file(support_file_path($png)) && strlen($png['sha256']) === 64 && $png['mime'] === 'image/png'
    && str_starts_with(support_file_path($png), $uploadDir));
[$okBad, $badMessage] = support_store_upload($db, support_fixture_file('php'), 'ticket', 'SUPTEST-P1', 'SUPTEST-P1', false);
support_check('a script disguised as an upload is refused', $okBad === false && str_contains((string)$badMessage, 'JPEG'));
[$okHttp] = support_store_upload($db, support_fixture_file('png'), 'ticket', 'SUPTEST-P1', 'SUPTEST-P1', true);
support_check('web uploads must be genuine PHP uploads', $okHttp === false);
[$okPurpose] = support_store_upload($db, support_fixture_file('png'), 'avatar', 'SUPTEST-P1', 'SUPTEST-P1', false);
support_check('unknown upload purpose is refused', $okPurpose === false);
[$okTooBig] = support_store_upload($db, ['name' => 'big.png', 'tmp_name' => '', 'error' => UPLOAD_ERR_INI_SIZE], 'ticket', 'SUPTEST-P1', 'SUPTEST-P1', false);
support_check('an upload over the size limit is refused with the limit', $okTooBig === false);
[, $orphan] = support_store_upload($db, support_fixture_file('png'), 'ticket', 'SUPTEST-P1', 'SUPTEST-P1', false);
$orphanPath = support_file_path($orphan);
support_file_discard($db, $orphan);
support_check('an unused upload is discarded (row and file)', support_file_get($db, (int)$orphan['id']) === null && !is_file($orphanPath));
support_check('file references are validated before lookup', support_file_by_ref($db, "SF-1' OR '1'='1") === null && support_file_by_ref($db, (string)$png['file_ref'])['id'] == $png['id']);

/* ---------- tickets ---------- */
$mailOpened = (int)support_scalar($db, "SELECT COUNT(*) FROM m_email_queue WHERE flow='account_ticket_opened' AND to_email='suptest-p1@example.test'");
$open = support_ticket_open($db, 'SUPTEST-P1', 'Orders and delivery', 'Parcel not received', 'My order has not arrived after ten days.', $png);
support_check('an active Brand Partner opens a ticket with an attachment', $open['ok'] && preg_match('/^T-\d{6}-[A-F0-9]{6}$/', (string)$open['ticket_ref']) === 1);
$ticketRef = (string)($open['ticket_ref'] ?? '');
$ticket = support_ticket_get($db, $ticketRef);
support_check('new ticket is open, awaiting support, member ID captured', $ticket && $ticket['status'] === 'open' && $ticket['member_id'] === 'SUPT-001');
support_check('the partner gets an account_ticket_opened confirmation', (int)support_scalar($db, "SELECT COUNT(*) FROM m_email_queue WHERE flow='account_ticket_opened' AND to_email='suptest-p1@example.test' AND message_kind='transactional'") === $mailOpened + 1);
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
support_check('internal note does not change the status or email the partner', support_ticket_get($db, $ticketRef)['status'] === 'open'
    && (int)support_scalar($db, "SELECT COUNT(*) FROM m_email_queue WHERE flow='account_ticket_reply' AND to_email='suptest-p1@example.test'") === $mailBefore);
support_check('the partner never sees internal notes', count(support_ticket_messages($db, (int)$ticket['id'], false)) === 1 && count(support_ticket_messages($db, (int)$ticket['id'], true)) === 2);
[, $p2File] = support_store_upload($db, support_fixture_file('pdf'), 'ticket', 'SUPTEST-P2', 'staff:sup-op-a', false);
support_check('staff cannot attach a file stored for another partner', support_ticket_reply($db, $ticketRef, 'staff', 'sup-op-a', 'Wrong file here.', false, $p2File)['ok'] === false);
[$okStaffFile, $staffFile] = support_store_upload($db, support_fixture_file('pdf'), 'ticket', 'SUPTEST-P1', 'staff:sup-op-a', false);
$reply = support_ticket_reply($db, $ticketRef, 'staff', 'sup-op-a', 'Your parcel is at the depot; it will be delivered tomorrow.', false, $okStaffFile ? $staffFile : null);
support_check('staff reply marks the ticket answered', $reply['ok'] && support_ticket_get($db, $ticketRef)['status'] === 'answered' && support_ticket_get($db, $ticketRef)['last_reply_by'] === 'staff');
support_check('staff reply emails the partner on a transactional account_ flow', (int)support_scalar($db, "SELECT COUNT(*) FROM m_email_queue WHERE flow='account_ticket_reply' AND to_email='suptest-p1@example.test' AND message_kind='transactional'") === $mailBefore + 1);
support_check('the partner can open a staff attachment on their ticket', support_file_member_can_view($db, support_file_get($db, (int)$staffFile['id']), 'SUPTEST-P1'));
$memberReply = support_ticket_reply($db, $ticketRef, 'member', 'SUPTEST-P1', 'Thanks, I will wait.');
support_check('member reply puts the ticket back in the support queue', $memberReply['ok'] && support_ticket_get($db, $ticketRef)['status'] === 'open');
support_check('member cannot post an internal note', support_ticket_reply($db, $ticketRef, 'member', 'SUPTEST-P1', 'Trying to hide this', true)['ok']
    && (int)support_scalar($db, "SELECT MAX(is_internal) FROM m_support_messages WHERE ticket_id=".(int)$ticket['id']." AND author_type='member'") === 0);

$assign = support_ticket_assign($db, $ticketRef, 'sup-op-b', 'high', 'sup-op-a');
support_check('staff can assign and set priority', $assign['ok'] && support_ticket_get($db, $ticketRef)['assigned_to'] === 'sup-op-b' && support_ticket_get($db, $ticketRef)['priority'] === 'high');
support_check('invalid priority is refused', support_ticket_assign($db, $ticketRef, '', 'whenever', 'sup-op-a')['ok'] === false);
support_check('assignment needs a named operator', support_ticket_assign($db, $ticketRef, '', 'normal', '')['ok'] === false);
$queue = support_ticket_queue($db, ['status' => 'active', 'assigned' => 'sup-op-b', 'q' => 'SUPT-001']);
support_check('admin queue filters by status, assignee and member ID', $queue['total'] === 1 && $queue['rows'][0]['ticket_ref'] === $ticketRef);
support_check('admin queue filters by priority and category', support_ticket_queue($db, ['priority' => 'high', 'category' => 'Orders and delivery', 'q' => 'SUPT-001'])['total'] === 1
    && support_ticket_queue($db, ['priority' => 'urgent', 'q' => 'SUPT-001'])['total'] === 0);
support_check('admin queue search finds by subject and treats wildcards literally', support_ticket_queue($db, ['q' => 'Parcel not'])['total'] >= 1 && support_ticket_queue($db, ['q' => '%%%'])['total'] === 0);
support_check('queue counts include unassigned work', support_ticket_counts($db)['open'] >= 1);

$close = support_ticket_close($db, $ticketRef, 'member', 'SUPTEST-P1');
support_check('the partner can close their ticket', $close['ok'] && support_ticket_get($db, $ticketRef)['status'] === 'closed');
support_check('closing twice is refused', support_ticket_close($db, $ticketRef, 'member', 'SUPTEST-P1')['ok'] === false);
support_check('replying to a closed ticket requires reopening', support_ticket_reply($db, $ticketRef, 'member', 'SUPTEST-P1', 'One more thing')['ok'] === false);
support_check('staff may still add an internal note to a closed ticket', support_ticket_reply($db, $ticketRef, 'staff', 'sup-op-a', 'Closed by partner; nothing to do.', true)['ok']);
support_check('reopen needs a reason from the partner', support_ticket_reopen($db, $ticketRef, 'member', 'SUPTEST-P1', '')['ok'] === false);
support_check('another partner cannot reopen the ticket', support_ticket_reopen($db, $ticketRef, 'member', 'SUPTEST-P2', 'I want this open')['ok'] === false);
$reopen = support_ticket_reopen($db, $ticketRef, 'member', 'SUPTEST-P1', 'The parcel still has not arrived.');
support_check('the partner can reopen within the reopen window', $reopen['ok'] && support_ticket_get($db, $ticketRef)['status'] === 'open' && (int)support_ticket_get($db, $ticketRef)['reopened_count'] === 1);
$mailClosed = (int)support_scalar($db, "SELECT COUNT(*) FROM m_email_queue WHERE flow='account_ticket_closed' AND to_email='suptest-p1@example.test'");
support_ticket_close($db, $ticketRef, 'staff', 'sup-op-b', 'Delivered.');
support_check('closing by support emails the partner (account_ticket_closed)', (int)support_scalar($db, "SELECT COUNT(*) FROM m_email_queue WHERE flow='account_ticket_closed' AND to_email='suptest-p1@example.test'") === $mailClosed + 1);
$db->query("UPDATE m_support_tickets SET closed_at=DATE_SUB(NOW(),INTERVAL 40 DAY) WHERE ticket_ref='".$db->real_escape_string($ticketRef)."'");
support_check('reopening after the reopen window is refused', support_ticket_reopen($db, $ticketRef, 'member', 'SUPTEST-P1', 'Still a problem here.')['ok'] === false && !support_ticket_reopen_allowed($db, (int)$ticket['id']));
support_check('staff can still reopen an old ticket', support_ticket_reopen($db, $ticketRef, 'staff', 'sup-op-b', 'Follow-up needed')['ok']);
support_check('every ticket action is audited', (int)support_scalar($db, "SELECT COUNT(*) FROM m_support_audit WHERE entity_type='ticket' AND entity_id=".(int)$ticket['id']) >= 10);

$auto = support_ticket_open($db, 'SUPTEST-P2', 'Products', 'Which product', 'Which product suits my routine?');
support_ticket_reply($db, (string)$auto['ticket_ref'], 'staff', 'sup-op-a', 'Here is the product guide.');
$db->query("UPDATE m_support_tickets SET last_reply_at=DATE_SUB(NOW(),INTERVAL 20 DAY) WHERE ticket_ref='".$db->real_escape_string((string)$auto['ticket_ref'])."'");
$closedCount = support_ticket_auto_close($db);
support_check('answered tickets with no reply auto-close after the configured days', $closedCount >= 1 && support_ticket_get($db, (string)$auto['ticket_ref'])['status'] === 'closed'
    && str_starts_with((string)support_ticket_get($db, (string)$auto['ticket_ref'])['closed_by'], 'system:'));
support_check('auto-close is idempotent', support_ticket_auto_close($db) === 0);
support_settings_save($db, ['ticket_auto_close_days' => '0'], 'adm-op-a', 'test: disable auto close');
support_check('auto-close can be switched off in settings (audited)', support_ticket_auto_close($db) === 0 && (int)support_scalar($db, "SELECT COUNT(*) FROM m_settings_audit WHERE setting_key='support.ticket_auto_close_days'") >= 1);
$cronJob = require __DIR__.'/../m/cron.d/40-support.php';
$log = [];
$cronJob($log);
support_check('support cron job runs and logs', is_callable($cronJob) && count($log) === 1 && str_contains($log[0], 'switched off'));
support_settings_save($db, ['ticket_auto_close_days' => '14'], 'adm-op-a', 'test: restore auto close');

/* ---------- KYC ---------- */
support_check('KYC starts as none', kyc_status($db, 'SUPTEST-P1') === 'none' && kyc_status($db, '') === 'none');
[, $idFile] = support_store_upload($db, support_fixture_file('png'), 'kyc', 'SUPTEST-P1', 'SUPTEST-P1', false);
[, $addrFile] = support_store_upload($db, support_fixture_file('pdf'), 'kyc', 'SUPTEST-P1', 'SUPTEST-P1', false);
support_check('KYC refuses an identity-number document type', kyc_submit_document($db, 'SUPTEST-P1', 'bvn', 'bvn', $idFile)['ok'] === false);
support_check('KYC refuses another partner\'s file', kyc_submit_document($db, 'SUPTEST-P2', 'id_document', 'passport', $idFile)['ok'] === false);
support_check('KYC refuses a ticket file', kyc_submit_document($db, 'SUPTEST-P1', 'id_document', 'passport', $png)['ok'] === false);
$idDoc = kyc_submit_document($db, 'SUPTEST-P1', 'id_document', 'passport', $idFile);
support_check('photo ID submitted and pending', $idDoc['ok'] && kyc_status($db, 'SUPTEST-P1') === 'pending');
support_check('rejection requires a reason', kyc_review($db, (int)$idDoc['id'], 'rejected', '', 'fin-op-a')['ok'] === false);
support_check('review requires a named operator', kyc_review($db, (int)$idDoc['id'], 'approved', '', '')['ok'] === false);
$reject = kyc_review($db, (int)$idDoc['id'], 'rejected', 'The photo is blurred; please upload a clear copy.', 'fin-op-a');
support_check('finance rejects with a reason and KYC is rejected', $reject['ok'] && kyc_status($db, 'SUPTEST-P1') === 'rejected');
support_check('KYC result is emailed on the account_kyc_status flow', (int)support_scalar($db, "SELECT COUNT(*) FROM m_email_queue WHERE flow='account_kyc_status' AND to_email='suptest-p1@example.test' AND message_kind='transactional'") >= 1);
support_check('a decided document cannot be reviewed again', kyc_review($db, (int)$idDoc['id'], 'approved', '', 'fin-op-a')['ok'] === false);
[, $idFile2] = support_store_upload($db, support_fixture_file('png'), 'kyc', 'SUPTEST-P1', 'SUPTEST-P1', false);
$idDoc2 = kyc_submit_document($db, 'SUPTEST-P1', 'id_document', 'national_id', $idFile2);
support_check('resubmission replaces the rejected document', $idDoc2['ok'] && support_scalar($db, 'SELECT status FROM m_kyc_documents WHERE id='.(int)$idDoc['id']) === 'superseded');
kyc_review($db, (int)$idDoc2['id'], 'approved', '', 'fin-op-a');
support_check('ID approved but proof of address still missing keeps KYC incomplete', kyc_status($db, 'SUPTEST-P1') === 'none' && kyc_type_statuses($db, 'SUPTEST-P1')['id_document'] === 'approved');
$addrDoc = kyc_submit_document($db, 'SUPTEST-P1', 'proof_of_address', 'utility_bill', $addrFile);
support_check('proof of address pending makes KYC pending', kyc_status($db, 'SUPTEST-P1') === 'pending');
support_check('KYC queue finds pending documents by member ID', count(kyc_queue($db, 'pending', 50, 'SUPT-001')) === 1 && count(kyc_queue($db, 'pending', 50, 'SUPT-002')) === 0);
kyc_review($db, (int)$addrDoc['id'], 'approved', '', 'fin-op-a');
support_check('both documents approved makes KYC approved', kyc_status($db, 'SUPTEST-P1') === 'approved');
[, $idFile3] = support_store_upload($db, support_fixture_file('png'), 'kyc', 'SUPTEST-P1', 'SUPTEST-P1', false);
$idDoc3 = kyc_submit_document($db, 'SUPTEST-P1', 'id_document', 'passport', $idFile3);
support_check('a new upload does not undo an approved KYC while it is reviewed', kyc_status($db, 'SUPTEST-P1') === 'approved');
kyc_review($db, (int)$idDoc3['id'], 'approved', '', 'fin-op-a');
support_check('approving a newer ID supersedes the older approval', support_scalar($db, 'SELECT status FROM m_kyc_documents WHERE id='.(int)$idDoc2['id']) === 'superseded' && kyc_status($db, 'SUPTEST-P1') === 'approved');
support_settings_save($db, ['kyc_require_address' => '0'], 'adm-op-a', 'test: ID only');
[, $p2Id] = support_store_upload($db, support_fixture_file('png'), 'kyc', 'SUPTEST-P2', 'SUPTEST-P2', false);
$p2Doc = kyc_submit_document($db, 'SUPTEST-P2', 'id_document', 'drivers_licence', $p2Id);
kyc_review($db, (int)$p2Doc['id'], 'approved', '', 'fin-op-a');
support_check('with proof of address switched off, ID alone approves KYC', kyc_status($db, 'SUPTEST-P2') === 'approved');
support_settings_save($db, ['kyc_require_address' => '1'], 'adm-op-a', 'test: restore');
support_check('KYC queue lists documents by status', count(array_filter(kyc_queue($db, 'approved'), static fn($r) => $r['person_ref'] === 'SUPTEST-P1')) >= 2);
support_check('the partner can view their own KYC file but not another partner\'s', support_file_member_can_view($db, support_file_get($db, (int)$idFile['id']), 'SUPTEST-P1') && !support_file_member_can_view($db, support_file_get($db, (int)$idFile['id']), 'SUPTEST-P2'));
support_check('no identity number column exists (no BVN/NIN collected)', (int)support_scalar($db, "SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='m_kyc_documents' AND (COLUMN_NAME LIKE '%bvn%' OR COLUMN_NAME LIKE '%nin%' OR COLUMN_NAME LIKE '%number%')") === 0);
support_check('operators see only the files their role covers', support_file_staff_can_view(support_file_get($db, (int)$idFile['id']), 'finance') && !support_file_staff_can_view(support_file_get($db, (int)$idFile['id']), 'support')
    && support_file_staff_can_view($png, 'support') && !support_file_staff_can_view($png, 'finance') && support_file_staff_can_view($png, 'admin') && !support_file_staff_can_view($png, 'marketing'));

/* ---------- payout profiles ---------- */
$zenith = (int)support_scalar($db, "SELECT id FROM m_payout_banks WHERE country_code='NG' AND bank_name='Zenith Bank'");
$base = ['country_code' => 'NG', 'bank_id' => $zenith, 'account_name' => 'Ada Okafor', 'account_number' => '0123456789', 'confirm_account_number' => '0123456789', 'own_name' => '1', 'nominee_name' => 'Chidi Okafor', 'nominee_relationship' => 'Brother', 'nominee_phone' => '+234 800 000 0000'];
support_check('no verified payout profile at the start', payout_profile_verified($db, 'SUPTEST-P1') === null && payout_profile_verified($db, '') === null);
support_check('bank must come from the country list', payout_profile_submit($db, 'SUPTEST-P1', array_merge($base, ['bank_id' => 999999]))['ok'] === false);
support_check('Nigerian account numbers must be 10 digits', payout_profile_submit($db, 'SUPTEST-P1', array_merge($base, ['account_number' => '12345', 'confirm_account_number' => '12345']))['ok'] === false);
support_check('the two account numbers must match', payout_profile_submit($db, 'SUPTEST-P1', array_merge($base, ['confirm_account_number' => '0123456780']))['ok'] === false);
support_check('the partner must confirm the account is in their own name', payout_profile_submit($db, 'SUPTEST-P1', array_merge($base, ['own_name' => '']))['ok'] === false);
support_check('a disabled or unknown country is refused', payout_profile_submit($db, 'SUPTEST-P1', array_merge($base, ['country_code' => 'ZZ']))['ok'] === false);
support_check('a nominee needs a relationship', payout_profile_submit($db, 'SUPTEST-P1', array_merge($base, ['nominee_relationship' => '']))['ok'] === false);
support_check('customers cannot add payout accounts', payout_profile_submit($db, 'SUPTEST-CUST', $base)['ok'] === false);
support_check('terminated partners cannot add payout accounts', payout_profile_submit($db, 'SUPTEST-OFF', $base)['ok'] === false);
$profile = payout_profile_submit($db, 'SUPTEST-P1', $base);
support_check('a valid payout account is saved as pending', $profile['ok'] && support_scalar($db, 'SELECT status FROM m_payout_profiles WHERE id='.(int)$profile['id']) === 'pending');
support_check('pending profile is not yet usable for payouts', payout_profile_verified($db, 'SUPTEST-P1') === null);
support_check('verification cannot skip the first check (two-person)', payout_profile_review($db, (int)$profile['id'], 'verify', 'fin-op-b')['ok'] === false);
support_check('the checker is recorded', payout_profile_review($db, (int)$profile['id'], 'check', 'fin-op-a')['ok'] && support_scalar($db, 'SELECT checked_by FROM m_payout_profiles WHERE id='.(int)$profile['id']) === 'fin-op-a');
$same = payout_profile_review($db, (int)$profile['id'], 'verify', 'fin-op-a');
support_check('maker-checker: the checker cannot also verify', $same['ok'] === false && str_contains($same['message'], 'different operator'));
support_check('a different operator verifies', payout_profile_review($db, (int)$profile['id'], 'verify', 'fin-op-b')['ok']);
$verified = payout_profile_verified($db, 'SUPTEST-P1');
support_check('payout_profile_verified returns exactly the interface fields', $verified && array_keys($verified) === ['account_name', 'account_number', 'bank_name', 'bank_code', 'country_code', 'verified_at']
    && $verified['account_name'] === 'Ada Okafor' && $verified['account_number'] === '0123456789' && $verified['bank_name'] === 'Zenith Bank' && $verified['bank_code'] === '057' && $verified['country_code'] === 'NG' && $verified['verified_at'] !== null);
support_check('verification result is emailed', (int)support_scalar($db, "SELECT COUNT(*) FROM m_email_queue WHERE flow='account_payout_profile' AND to_email='suptest-p1@example.test'") >= 1);
$change = payout_profile_submit($db, 'SUPTEST-P1', array_merge($base, ['account_number' => '9876543210', 'confirm_account_number' => '9876543210']));
support_check('a new account waits for verification while the old one stays in force', $change['ok'] && payout_profile_verified($db, 'SUPTEST-P1')['account_number'] === '0123456789');
support_check('rejection needs a reason', payout_profile_review($db, (int)$change['id'], 'reject', 'fin-op-a', '')['ok'] === false);
support_check('rejected change leaves the verified account in force', payout_profile_review($db, (int)$change['id'], 'reject', 'fin-op-a', 'Account name does not match the bank record.')['ok'] && payout_profile_verified($db, 'SUPTEST-P1')['account_number'] === '0123456789');
support_check('a rejected profile cannot be verified', payout_profile_review($db, (int)$change['id'], 'verify', 'fin-op-b')['ok'] === false);
support_check('withdrawing a verified account needs a reason', payout_profile_revoke($db, (int)$profile['id'], 'fin-op-a', '')['ok'] === false && payout_profile_revoke($db, (int)$profile['id'], '', 'Closed by bank')['ok'] === false);
support_check('only a verified account can be withdrawn', payout_profile_revoke($db, (int)$change['id'], 'fin-op-a', 'Not applicable here')['ok'] === false);
$revoke = payout_profile_revoke($db, (int)$profile['id'], 'fin-op-a', 'Partner reports the account is closed.');
support_check('a withdrawn account stops payouts until a new one is verified', $revoke['ok'] && payout_profile_verified($db, 'SUPTEST-P1') === null
    && (int)support_scalar($db, "SELECT COUNT(*) FROM m_email_queue WHERE flow='account_payout_profile' AND to_email='suptest-p1@example.test' AND subject='Payout account withdrawn'") === 1);
$p2Profile = payout_profile_submit($db, 'SUPTEST-P2', array_merge($base, ['account_name' => 'John Smith']));
$db->query("UPDATE m_kyc_documents SET status='superseded' WHERE person_ref='SUPTEST-P2'");
support_check('payout account cannot be checked before KYC is approved', payout_profile_review($db, (int)$p2Profile['id'], 'check', 'fin-op-a')['ok'] === false);
support_settings_save($db, ['payout_profile_requires_kyc' => '0', 'payout_profile_two_person' => '0'], 'adm-op-a', 'test: single operator');
support_check('with two-person review off a single operator can verify', payout_profile_review($db, (int)$p2Profile['id'], 'verify', 'fin-op-a')['ok'] && payout_profile_verified($db, 'SUPTEST-P2') !== null);
support_settings_save($db, ['payout_profile_requires_kyc' => '1', 'payout_profile_two_person' => '1'], 'adm-op-a', 'test: restore');
support_check('payout review changes are audited', (int)support_scalar($db, "SELECT COUNT(*) FROM m_support_audit WHERE entity_type='payout_profile' AND person_ref='SUPTEST-P1'") >= 6);
support_check('payout queue searches by member ID and status', count(payout_profile_queue($db, 'revoked', 50, 'SUPT-001')) === 1 && count(payout_profile_queue($db, 'open', 50, 'SUPT-001')) === 0);
support_check('name match hint compares registered and account names', payout_name_match('Ada Okafor', 'OKAFOR ADA N.') === 1.0 && payout_name_match('Ada Okafor', 'Someone Else') === 0.0);
support_check('US accounts use free-text bank and routing code when no list exists', payout_profile_submit($db, 'SUPTEST-P2', ['country_code' => 'US', 'bank_name' => 'First Example Bank', 'bank_code' => '021000021', 'account_name' => 'John Smith', 'account_number' => '000123456789', 'own_name' => '1'])['ok']);
support_check('bank list requires a named operator to edit', payout_bank_save($db, 0, 'NG', 'SUPTEST Bank', '999', true, '')['ok'] === false);
support_check('admin can add a bank to the list (audited)', payout_bank_save($db, 0, 'NG', 'SUPTEST Bank', '999', true, 'fin-op-a')['ok'] && (int)support_scalar($db, "SELECT COUNT(*) FROM m_support_audit WHERE entity_type='payout_bank' AND detail LIKE '%SUPTEST Bank%'") === 1);
support_check('duplicate bank is refused', payout_bank_save($db, 0, 'NG', 'SUPTEST Bank', '999', true, 'fin-op-a')['ok'] === false);
$suptestBank = (int)support_scalar($db, "SELECT id FROM m_payout_banks WHERE bank_name='SUPTEST Bank'");
support_check('a disabled bank disappears from the partner list', payout_bank_save($db, $suptestBank, 'NG', 'SUPTEST Bank', '999', false, 'fin-op-a')['ok']
    && !in_array('SUPTEST Bank', array_column(payout_banks_for($db, 'NG'), 'bank_name'), true) && in_array('SUPTEST Bank', array_column(payout_banks_all($db), 'bank_name'), true));
support_check('payout mask hides all but the last 4 digits', payout_mask('0123456789') === '••••••6789');

/* ---------- announcements ---------- */
support_check('announcement needs a named operator', announcement_save($db, 0, ['title' => 'SUPTEST x', 'body' => 'Body text here'], '')['ok'] === false);
support_check('announcement refuses words Upward does not use', announcement_save($db, 0, ['title' => 'SUPTEST grow your downline', 'body' => 'Recruit more people for passive income.'], 'mkt-op-a')['ok'] === false);
support_check('announcement end date must follow the start date', announcement_save($db, 0, ['title' => 'SUPTEST dates', 'body' => 'Body text here', 'publish_at' => '2026-10-10 10:00', 'expires_at' => '2026-10-01 10:00'], 'mkt-op-a')['ok'] === false);
support_check('announcement refuses an unreadable date', announcement_save($db, 0, ['title' => 'SUPTEST dates', 'body' => 'Body text here', 'publish_at' => 'next tuesday'], 'mkt-op-a')['ok'] === false);
$all = announcement_save($db, 0, ['title' => 'SUPTEST Warehouse closed Monday', 'body' => 'Orders placed over the weekend ship on Tuesday.', 'pinned' => '1'], 'mkt-op-a');
$leaders = announcement_save($db, 0, ['title' => 'SUPTEST Manager call', 'body' => 'Managers and above: call on Thursday.', 'min_rank' => 3], 'mkt-op-a');
$future = announcement_save($db, 0, ['title' => 'SUPTEST Next month', 'body' => 'This will show next month.', 'publish_at' => date('Y-m-d\TH:i', time() + 30 * 86400)], 'mkt-op-a');
support_check('drafts are saved (datetime-local input accepted)', $all['ok'] && $leaders['ok'] && $future['ok']);
$p1 = support_person($db, 'SUPTEST-P1');
$p2 = support_person($db, 'SUPTEST-P2');
$titles = static fn(array $rows) => array_values(array_column(array_filter($rows, static fn($r) => str_starts_with((string)$r['title'], 'SUPTEST')), 'title'));
support_check('drafts are not shown to partners', $titles(announcements_for_member($db, $p1)) === []);
foreach ([$all, $leaders, $future] as $a) announcement_set_status($db, (int)$a['id'], 'published', 'mkt-op-a');
support_check('rank 3 partner sees both current announcements, pinned first; not the scheduled one', $titles(announcements_for_member($db, $p1)) === ['SUPTEST Warehouse closed Monday', 'SUPTEST Manager call']);
support_check('rank 0 partner does not see the Manager announcement', $titles(announcements_for_member($db, $p2)) === ['SUPTEST Warehouse closed Monday']);
$unreadBefore = announcements_unread_count($db, $p1);
support_check('marking read records a receipt once', announcement_mark_read($db, (int)$all['id'], $p1) && announcement_mark_read($db, (int)$all['id'], $p1) && (int)support_scalar($db, 'SELECT COUNT(*) FROM m_announcement_reads WHERE announcement_id='.(int)$all['id']) === 1);
support_check('unread count drops after reading', announcements_unread_count($db, $p1) === $unreadBefore - 1);
support_check('a partner cannot mark an announcement they cannot see', announcement_mark_read($db, (int)$leaders['id'], $p2) === false && announcement_mark_read($db, (int)$future['id'], $p1) === false);
$receipts = announcement_read_receipts($db, (int)$all['id']);
support_check('admin read receipts show who read it and the audience size', $receipts['read'] === 1 && $receipts['rows'][0]['legacy_distributor_id'] === 'SUPT-001' && $receipts['audience'] >= 2);
support_check('admin list counts reads per announcement', (int)(array_values(array_filter(announcements_admin_list($db, 'published'), static fn($r) => (int)$r['id'] === (int)$all['id']))[0]['read_count'] ?? -1) === 1);
announcement_set_status($db, (int)$all['id'], 'archived', 'mkt-op-a');
support_check('archived announcements disappear from the back office', !in_array('SUPTEST Warehouse closed Monday', $titles(announcements_for_member($db, $p1)), true));
support_check('announcement status changes are audited', (int)support_scalar($db, "SELECT COUNT(*) FROM m_support_audit WHERE entity_type='announcement' AND entity_id=".(int)$all['id']) >= 3);
support_check('invalid announcement status is refused', announcement_set_status($db, (int)$all['id'], 'live', 'mkt-op-a')['ok'] === false);

/* ---------- admin roles (module file) ---------- */
support_check('support role opens tickets only', admin_operator_route_allowed('tickets.php', 'support') && !admin_operator_route_allowed('kyc.php', 'support') && !admin_operator_route_allowed('announcements.php', 'support'));
support_check('finance reviews KYC and payout accounts, not tickets', admin_operator_route_allowed('kyc.php', 'finance') && !admin_operator_route_allowed('tickets.php', 'finance'));
support_check('marketing writes announcements but cannot open tickets or KYC', admin_operator_route_allowed('announcements.php', 'marketing') && !admin_operator_route_allowed('tickets.php', 'marketing') && !admin_operator_route_allowed('kyc.php', 'marketing'));
support_check('viewer, fulfilment and stockist get no support pages', !admin_operator_route_allowed('tickets.php', 'viewer') && !admin_operator_route_allowed('kyc.php', 'fulfilment') && !admin_operator_route_allowed('announcements.php', 'stockist'));
support_check('admin opens every support page', admin_operator_route_allowed('tickets.php', 'admin') && admin_operator_route_allowed('kyc.php', 'admin') && admin_operator_route_allowed('announcements.php', 'admin'));
$menu = array_column(array_merge(...array_values(array_map(static fn($m) => $m['items'] ?? [], admin_modules()))), 'href');
support_check('the support menu items are registered', in_array('/m/admin/tickets.php', $menu, true) && in_array('/m/admin/kyc.php', $menu, true) && in_array('/m/admin/announcements.php', $menu, true));

/* ---------- pages, rendered as real requests ---------- */
$csrf = 'support-test-csrf';
$member1 = support_member_session('SUPTEST-P1');
$member2 = support_member_session('SUPTEST-P2');
$out = support_page('m/business-support.php', []);
support_check('member support page sends a signed-out visitor away', trim($out) === '');
$out = support_page('m/business-support.php', $member1);
support_check('member support page lists the partner\'s tickets and the open form', str_contains($out, 'Parcel not received') && str_contains($out, 'Open a ticket') && !str_contains($out, 'Which product'));
$out = support_page('m/business-support.php', $member1, [], ['csrf' => 'wrong', 'category' => 'Products', 'subject' => 'SUPTEST page ticket', 'body' => 'Opened through the page.']);
support_check('member ticket form rejects a bad CSRF token', str_contains($out, 'session expired') && (int)support_scalar($db, "SELECT COUNT(*) FROM m_support_tickets WHERE subject='SUPTEST page ticket'") === 0);
$out = support_page('m/business-support.php', $member1, [], ['csrf' => $csrf, 'category' => 'Products', 'subject' => 'SUPTEST page ticket', 'body' => 'Opened through the page.']);
$pageTicket = (string)support_scalar($db, "SELECT ticket_ref FROM m_support_tickets WHERE subject='SUPTEST page ticket' AND person_ref='SUPTEST-P1'");
support_check('member opens a ticket through the page', $pageTicket !== '' && !str_starts_with($out, 'PAGE-ERROR'));
$out = support_page('m/business-support.php', $member1, [], ['csrf' => $csrf, 'category' => 'Invented', 'subject' => 'SUPTEST bad category', 'body' => 'Opened through the page.']);
support_check('member ticket form shows validation errors', str_contains($out, 'Choose a category from the list'));
$out = support_page('m/business-support-ticket.php', $member1, ['ref' => $pageTicket]);
support_check('member ticket page shows the conversation', str_contains($out, 'Opened through the page.') && str_contains($out, 'Close ticket'));
$out = support_page('m/business-support-ticket.php', $member2, ['ref' => $pageTicket]);
support_check('another partner gets "not found" for the ticket page', str_contains($out, 'Ticket not found') && !str_contains($out, 'Opened through the page.'));
support_page('m/business-support-ticket.php', $member1, ['ref' => $pageTicket], ['csrf' => $csrf, 'act' => 'reply', 'ref' => $pageTicket, 'body' => 'Adding detail from the page.']);
support_check('member replies through the ticket page', (int)support_scalar($db, "SELECT COUNT(*) FROM m_support_messages message JOIN m_support_tickets ticket ON ticket.id=message.ticket_id WHERE ticket.ticket_ref='".$db->real_escape_string($pageTicket)."' AND message.body='Adding detail from the page.'") === 1);
$out = support_page('m/business-support-ticket.php', $member1, ['ref' => $ticketRef]);
support_check('member never sees internal notes on the page', str_contains($out, 'Your parcel is at the depot') && !str_contains($out, 'parcel held at depot'));
$out = support_page('m/business-support-file.php', $member1, ['ref' => (string)$png['file_ref']]);
support_check('member file page streams the partner\'s own file', str_starts_with($out, "\x89PNG"));
$out = support_page('m/business-support-file.php', $member2, ['ref' => (string)$png['file_ref']]);
support_check('member file page refuses another partner\'s file', trim($out) === 'File not found.');
$out = support_page('m/business-kyc.php', $member1);
support_check('member KYC page shows status and states no identity number is asked for', str_contains($out, 'Verification (KYC)') && str_contains($out, 'do not ask for a BVN, NIN') && str_contains($out, 'Approved'));
$out = support_page('m/business-kyc.php', $member1, [], ['csrf' => $csrf, 'doc_type' => 'bvn', 'doc_subtype' => 'bvn']);
support_check('member KYC page refuses an unknown document type', str_contains($out, 'Choose a document type'));
$out = support_page('m/business-profile.php', $member1);
support_check('member profile page shows the profile and the bank list for the partner\'s country', str_contains($out, 'SUPT-001') && str_contains($out, 'Zenith Bank') && str_contains($out, 'own name'));
support_page('m/business-profile.php', $member1, [], ['csrf' => $csrf, 'country_code' => 'NG', 'bank_id' => (string)$zenith, 'account_name' => 'Ada Okafor', 'account_number' => '1112223334', 'confirm_account_number' => '1112223334', 'own_name' => '1']);
support_check('member submits a payout account through the page', (int)support_scalar($db, "SELECT COUNT(*) FROM m_payout_profiles WHERE person_ref='SUPTEST-P1' AND account_number='1112223334' AND status='pending'") === 1);
$out = support_page('m/business-profile.php', $member1, [], ['csrf' => $csrf, 'country_code' => 'NG', 'bank_id' => (string)$zenith, 'account_name' => 'Ada Okafor', 'account_number' => '1112223334', 'confirm_account_number' => '1112223334']);
support_check('payout page insists the account is in the partner\'s own name', str_contains($out, 'Confirm the account is in your own name'));
$out = support_page('m/business-announcements.php', $member1, ['id' => (string)$leaders['id']]);
support_check('opening an announcement shows it and records the read receipt', str_contains($out, 'call on Thursday') && (int)support_scalar($db, 'SELECT COUNT(*) FROM m_announcement_reads WHERE person_ref=\'SUPTEST-P1\' AND announcement_id='.(int)$leaders['id']) === 1);
$out = support_page('m/business-announcements.php', $member2, ['id' => (string)$leaders['id']]);
support_check('a partner below the rank cannot open the announcement', str_contains($out, 'no longer available') && (int)support_scalar($db, 'SELECT COUNT(*) FROM m_announcement_reads WHERE person_ref=\'SUPTEST-P2\' AND announcement_id='.(int)$leaders['id']) === 0);

$supportA = support_admin_session('sup-op-a', 'support');
$financeA = support_admin_session('fin-op-a', 'finance');
$marketing = support_admin_session('mkt-op-a', 'marketing');
$adminA = support_admin_session('adm-op-a', 'admin');
$out = support_page('m/admin/tickets.php', $supportA);
support_check('support operator sees the ticket queue', str_contains($out, 'Support tickets') && str_contains($out, $pageTicket));
$out = support_page('m/admin/tickets.php', $supportA, ['ref' => $ticketRef]);
support_check('ticket detail shows internal notes to staff', str_contains($out, 'parcel held at depot') && str_contains($out, 'Internal note'));
support_page('m/admin/tickets.php', $supportA, [], ['csrf' => $csrf, 'act' => 'reply', 'ref' => $pageTicket, 'body' => 'Answer from the admin page.']);
support_check('support replies through the admin page', support_ticket_get($db, $pageTicket)['status'] === 'answered');
support_page('m/admin/tickets.php', $supportA, [], ['csrf' => $csrf, 'act' => 'assign', 'ref' => $pageTicket, 'assignee' => 'sup-op-b', 'priority' => 'urgent']);
support_check('support assigns through the admin page', support_ticket_get($db, $pageTicket)['assigned_to'] === 'sup-op-b' && support_ticket_get($db, $pageTicket)['priority'] === 'urgent');
$out = support_page('m/admin/tickets.php', $supportA, [], ['csrf' => 'wrong', 'act' => 'close', 'ref' => $pageTicket]);
support_check('admin ticket actions need a valid CSRF token', str_contains($out, 'Session expired') && support_ticket_get($db, $pageTicket)['status'] === 'answered');
$out = support_page('m/admin/tickets.php', $supportA, [], ['csrf' => $csrf, 'act' => 'settings', 'reason' => 'trying', 'attachment_max_mb' => '2', 'ticket_categories' => 'Other', 'ticket_reopen_days' => '1', 'ticket_auto_close_days' => '1']);
settings_all(true);
support_check('support role cannot change support settings', str_contains($out, 'Only the admin role') && support_settings()['attachment_max_mb'] === 8);
$out = support_page('m/admin/tickets.php', $supportA, ['file' => (string)$idFile['file_ref']]);
support_check('support role cannot open KYC documents through the ticket page', trim($out) === 'File not found.');
$out = support_page('m/admin/tickets.php', $supportA, ['file' => (string)$png['file_ref']]);
support_check('support role opens ticket attachments', str_starts_with($out, "\x89PNG"));
$out = support_page('m/admin/tickets.php', $financeA);
support_check('finance is refused the ticket queue', str_contains($out, 'does not permit') && !str_contains($out, $pageTicket));
$out = support_page('m/admin/kyc.php', $supportA);
support_check('support is refused KYC review', str_contains($out, 'does not permit'));
$out = support_page('m/admin/kyc.php', $financeA, ['tab' => 'payout']);
support_check('finance sees the payout accounts waiting for review', str_contains($out, '1112223334') && str_contains($out, 'Mark checked'));
support_page('m/admin/kyc.php', $financeA, [], ['csrf' => $csrf, 'act' => 'payout_check', 'id' => (string)support_scalar($db, "SELECT id FROM m_payout_profiles WHERE account_number='1112223334' AND status='pending'")]);
$out = support_page('m/admin/kyc.php', $financeA, ['tab' => 'payout']);
support_check('after checking, the same operator is told a different operator must verify', str_contains($out, 'A different operator must verify'));
$beforeViews = (int)support_scalar($db, "SELECT COUNT(*) FROM m_support_audit WHERE entity_type='file' AND action='viewed' AND entity_id=".(int)$idFile['id']);
$out = support_page('m/admin/kyc.php', $financeA, ['file' => (string)$idFile['file_ref']]);
support_check('finance opens a KYC document and the view is audited', str_starts_with($out, "\x89PNG") && (int)support_scalar($db, "SELECT COUNT(*) FROM m_support_audit WHERE entity_type='file' AND action='viewed' AND entity_id=".(int)$idFile['id']) === $beforeViews + 1);
$out = support_page('m/admin/kyc.php', $financeA, ['tab' => 'partner', 'person' => 'SUPTEST-P1']);
support_check('finance sees one partner\'s documents and payout history', str_contains($out, 'Ada Okafor') && str_contains($out, 'Proof of address') && str_contains($out, '9876543210'));
$out = support_page('m/admin/kyc.php', $financeA, ['tab' => 'settings']);
support_check('finance does not see the settings tab', !str_contains($out, 'KYC and payout-account settings'));
$out = support_page('m/admin/kyc.php', $adminA, ['tab' => 'banks']);
support_check('admin sees the bank lists', str_contains($out, 'Zenith Bank') && str_contains($out, 'Add a bank'));
$out = support_page('m/admin/kyc.php', $financeA, [], ['csrf' => $csrf, 'act' => 'settings', 'reason' => 'test: finance tries', 'kyc_require_address' => '0', 'payout_profile_requires_kyc' => '1', 'payout_profile_two_person' => '1']);
support_check('finance cannot change KYC settings', str_contains($out, 'Only the admin role') && (int)support_scalar($db, "SELECT COUNT(*) FROM m_settings_audit WHERE reason='test: finance tries'") === 0);
support_page('m/admin/kyc.php', $adminA, [], ['csrf' => $csrf, 'act' => 'settings', 'reason' => 'test: page settings', 'kyc_require_address' => '0', 'payout_profile_requires_kyc' => '1', 'payout_profile_two_person' => '1']);
settings_all(true);
support_check('admin saves KYC settings through the page (audited)', support_settings()['kyc_require_address'] === false
    && (int)support_scalar($db, "SELECT COUNT(*) FROM m_settings_audit WHERE reason='test: page settings' AND setting_key='support.kyc_require_address' AND changed_by='adm-op-a'") === 1);
support_settings_save($db, ['kyc_require_address' => '1'], 'adm-op-a', 'test: restore');
$out = support_page('m/admin/announcements.php', $marketing);
support_check('marketing sees the announcements page', str_contains($out, 'Partner announcements') && str_contains($out, 'SUPTEST Manager call'));
support_page('m/admin/announcements.php', $marketing, [], ['csrf' => $csrf, 'act' => 'save', 'id' => '0', 'title' => 'SUPTEST Page draft', 'body' => 'Written through the admin page.', 'min_rank' => '0']);
support_check('marketing saves a draft through the page', support_scalar($db, "SELECT status FROM m_announcements WHERE title='SUPTEST Page draft'") === 'draft');
$out = support_page('m/admin/announcements.php', $marketing, ['receipts' => (string)$leaders['id']]);
support_check('read receipts page lists who read it', str_contains($out, 'Read receipts') && str_contains($out, 'SUPT-001'));
$out = support_page('m/admin/announcements.php', $financeA);
support_check('finance is refused the announcements page', str_contains($out, 'does not permit'));

/* ---------- static checks on the pages ---------- */
$root = dirname(__DIR__);
$adminPages = ['tickets.php', 'kyc.php', 'announcements.php'];
$memberPages = ['business-support.php', 'business-support-ticket.php', 'business-support-file.php', 'business-kyc.php', 'business-profile.php', 'business-announcements.php'];
$allGuarded = true; $allCsrf = true; $allLogin = true; $noBadWords = true; $allEscaped = true;
foreach ($adminPages as $page) {
    $src = (string)@file_get_contents($root.'/m/admin/'.$page);
    if (!preg_match("/^<\\?php\\s+require(?:_once)? __DIR__\\.'\\/inc\\.php'; admin_guard\\(\\);/", $src)) $allGuarded = false;
    if (str_contains($src, 'method="post"') && !str_contains($src, 'csrf_ok(')) $allCsrf = false;
    if (preg_match('/<\?=\s*\$(?!when|fileLink|partnerLink|hidden|link)[a-zA-Z_]+\[[^\]]+\]\s*\?>/', $src)) $allEscaped = false;
}
foreach ($memberPages as $page) {
    $src = (string)@file_get_contents($root.'/m/'.$page);
    if (!str_contains($src, 'business_require_login()')) $allLogin = false;
    if (str_contains($src, 'method="post"') && !str_contains($src, 'csrf_ok(')) $allCsrf = false;
    if (preg_match('/downline|recruit|passive income|get rich|distributor\b(?!\.php)/i', preg_replace('#/m/distributor\.php#', '', $src) ?? $src)) $noBadWords = false;
    if (preg_match('/<\?=\s*\$[a-zA-Z_]+\[[^\]]+\]\s*\?>/', $src)) $allEscaped = false;
}
support_check('every support admin page calls admin_guard first', $allGuarded);
support_check('every member support page requires Business Center sign-in', $allLogin);
support_check('every page with a POST form verifies CSRF', $allCsrf);
support_check('member pages use Upward wording', $noBadWords);
support_check('page output is escaped (no raw array values echoed)', $allEscaped);
support_check('support library is loaded from lib.php module requires', function_exists('payout_profile_verified') && function_exists('kyc_status') && function_exists('support_ticket_open'));

@array_map('unlink', glob($uploadDir.DIRECTORY_SEPARATOR.'*') ?: []);
@rmdir($uploadDir);
@unlink(sys_get_temp_dir().DIRECTORY_SEPARATOR.'support-page-harness-'.getmypid().'.php');
echo $failures === 0 ? "\nSUPPORT INTEGRATION PASS ({$passes} checks)\n" : "\n{$failures} SUPPORT FAILURE(S), {$passes} passed\n";
exit($failures === 0 ? 0 : 1);
