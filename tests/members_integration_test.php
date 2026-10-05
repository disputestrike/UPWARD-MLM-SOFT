<?php
declare(strict_types=1);

/*
 * ADMIN-MEMBERS integration test (real MySQL). Builds its own Brand Partner trees, operators
 * and customer fixtures under fixed IDs (MBRT-*, members-test-*), cleans them first and last.
 * Proves: auto placement, member_find, filtered search and pagination, audited profile and
 * status edits, two-person sponsor/placement moves and terminations, closure-table integrity
 * after every move (recomputed independently from parent pointers), genealogy numbers,
 * customer editing, and admin-user invitations, roles, page permissions and country scope.
 */

putenv('APP_ENV=test');
require_once __DIR__.'/../m/admin/inc.php';
require_once __DIR__.'/../m/inc/members.php';
ini_set('display_errors', '1');
error_reporting(E_ALL);

$db = db();
if (!$db) { fwrite(STDERR, "FAIL - integration database unavailable\n"); exit(1); }
$failures = 0;
$passes = 0;
function members_check(string $name, bool $condition, string $detail = ''): void
{
    global $failures, $passes;
    echo ($condition ? 'PASS' : 'FAIL')." - {$name}".(!$condition && $detail !== '' ? " ({$detail})" : '')."\n";
    if ($condition) $passes++; else $failures++;
}
function members_q(mysqli $db, string $sql, string $types = '', array $values = []): array
{
    $stmt = $db->prepare($sql);
    if (!$stmt) throw new RuntimeException('prepare failed: '.$db->error.' :: '.$sql);
    if ($types !== '') network_bind($stmt, $types, $values);
    if (!$stmt->execute()) throw new RuntimeException('execute failed: '.$stmt->error);
    $result = $stmt->get_result();
    return $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
}
function members_x(mysqli $db, string $sql): void
{
    if (!$db->query($sql)) throw new RuntimeException('query failed: '.$db->error.' :: '.$sql);
}

/* Render one admin page in a separate PHP process, as a signed-in operator, with the real
   admin_guard(), role routes, CSRF and page code. PHP warnings, notices and fatals are written
   into the output with a PHP-ERROR / PHP-FATAL marker so members_page_clean() can see them.
   Pages that redirect after a POST print nothing; their effect is checked in the database. */
function members_page(string $page, array $get, array $post, array $session, bool $validCsrf = true): string
{
    $config = base64_encode(json_encode(['page' => realpath(__DIR__.'/../m/admin/'.$page), 'script' => '/m/admin/'.$page, 'get' => $get, 'post' => $post,
        'session' => $session, 'csrf' => $validCsrf], JSON_UNESCAPED_SLASHES));
    $code = <<<'PHP'
putenv('APP_ENV=test');
error_reporting(E_ALL);
set_error_handler(static function (int $no, string $message, string $file, int $line): bool { echo PHP_EOL.'PHP-ERROR: '.$message.' @ '.basename($file).':'.$line.PHP_EOL; return true; });
register_shutdown_function(static function (): void { $e = error_get_last(); if ($e && in_array($e['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR], true)) echo PHP_EOL.'PHP-FATAL: '.$e['message'].' @ '.basename($e['file']).':'.$e['line'].PHP_EOL; });
$c = json_decode(base64_decode($argv[1]), true);
$_GET = $c['get']; $_POST = $c['post']; $_REQUEST = $_GET + $_POST;
$_SERVER['REQUEST_METHOD'] = $c['post'] ? 'POST' : 'GET';
$_SERVER['SCRIPT_NAME'] = $c['script']; $_SERVER['PHP_SELF'] = $c['script']; $_SERVER['REQUEST_URI'] = $c['script'];
require dirname($c['page']).'/../inc/auth.php';
foreach ($c['session'] as $k => $v) $_SESSION[$k] = $v;
if ($c['post']) $_POST['csrf'] = $c['csrf'] ? csrf_token() : 'not-the-token';
chdir(dirname($c['page']));
try { require $c['page']; } catch (Throwable $e) { echo PHP_EOL.'PHP-FATAL: '.get_class($e).': '.$e->getMessage().' @ '.basename($e->getFile()).':'.$e->getLine().PHP_EOL; }
PHP;
    $out = [];
    exec(escapeshellarg(PHP_BINARY).' -d display_errors=0 -r '.escapeshellarg($code).' '.escapeshellarg($config).' 2>&1', $out);
    return implode(PHP_EOL, $out);
}
function members_page_clean(string $html): bool
{
    return $html !== '' && preg_match('/PHP-(ERROR|FATAL)|Fatal error|Warning:|Notice:|Deprecated:/', $html) !== 1;
}
function members_page_snippet(string $html): string
{
    if (preg_match('/PHP-(ERROR|FATAL)[^\r\n]*/', $html, $m)) return $m[0];
    $text = trim((string)preg_replace('/\s+/', ' ', strip_tags($html)));
    return $text === '' ? '(no output: redirect or exit)' : substr($text, 0, 300);
}

const T_EMAIL_DOMAIN = '@members-test.example';
$opEmails = ['members-test-op1'.T_EMAIL_DOMAIN, 'members-test-op2'.T_EMAIL_DOMAIN, 'members-test-op3'.T_EMAIL_DOMAIN, 'members-test-adm'.T_EMAIL_DOMAIN];
$customerEmail = 'members-test-customer'.T_EMAIL_DOMAIN;

function members_cleanup(mysqli $db, array $opEmails, string $customerEmail): void
{
    members_x($db, "DELETE FROM m_sponsor_closure WHERE member_id LIKE 'MBRT-%' OR ancestor_id LIKE 'MBRT-%'");
    members_x($db, "DELETE FROM m_binary_closure WHERE member_id LIKE 'MBRT-%' OR ancestor_id LIKE 'MBRT-%'");
    members_x($db, "DELETE FROM m_sponsor_relationships WHERE member_id LIKE 'MBRT-%'");
    members_x($db, "DELETE FROM m_binary_positions WHERE member_id LIKE 'MBRT-%'");
    members_x($db, "DELETE FROM m_member_profiles WHERE member_id LIKE 'MBRT-%'");
    members_x($db, "DELETE FROM m_member_change_requests WHERE member_id LIKE 'MBRT-%'");
    members_x($db, "DELETE FROM m_member_audit WHERE subject_id LIKE 'MBRT-%' OR subject_id LIKE 'members-test-%'");
    members_x($db, "DELETE FROM m_volume_events WHERE participant_id LIKE 'MBRT-%'");
    members_x($db, "DELETE FROM m_rank_events WHERE participant_id LIKE 'MBRT-%'");
    members_x($db, "DELETE FROM m_orders WHERE ref LIKE 'MBRTO%'");
    members_x($db, "DELETE FROM m_people WHERE legacy_distributor_id LIKE 'MBRT-%'");
    $marks = "'".implode("','", array_map([$db, 'real_escape_string'], $opEmails))."'";
    $ids = array_column(members_q($db, "SELECT operator_id FROM m_admin_operators WHERE email IN ({$marks})"), 'operator_id');
    foreach ($ids as $id) {
        members_q($db, 'DELETE FROM m_admin_operator_invites WHERE operator_id=?', 's', [$id]);
        members_q($db, "DELETE FROM m_member_audit WHERE subject_type='operator' AND subject_id=?", 's', [$id]);
    }
    members_x($db, "DELETE FROM m_admin_operators WHERE email IN ({$marks})");
    members_q($db, 'DELETE FROM m_customer_admin_profiles WHERE email=?', 's', [$customerEmail]);
    members_q($db, 'DELETE FROM m_crm_contacts WHERE email=?', 's', [$customerEmail]);
    if (members_table_exists($db, 'guest_registration')) members_q($db, 'DELETE FROM guest_registration WHERE email=?', 's', [$customerEmail]);
}

/* Every fixture member's closure rows must equal what the parent pointers say. */
function members_closure_problems(mysqli $db): array
{
    $ids = array_column(members_q($db, "SELECT legacy_distributor_id id FROM m_people WHERE legacy_distributor_id LIKE 'MBRT-%'"), 'id');
    return array_merge(network_closure_check($db, 'sponsor', $ids), network_closure_check($db, 'binary', $ids));
}
function members_paths(mysqli $db, string $tree, string $memberId): array
{
    $table = network_closure_table($tree);
    $leg = $tree === 'binary' ? 'leg' : "''";
    $out = [];
    foreach (members_q($db, "SELECT ancestor_id,depth,{$leg} leg FROM {$table} WHERE member_id=? ORDER BY depth", 's', [$memberId]) as $row) {
        $out[] = $row['ancestor_id'].'@'.$row['depth'].($row['leg'] !== '' ? $row['leg'] : '');
    }
    return $out;
}

members_cleanup($db, $opEmails, $customerEmail);

try {
    /* ------------------------------------------------------------ fixture tree */
    $rootRef = legacy_person_ref('distributor', 'MBRT-R');
    $digest = hash('sha256', 'members-test-root');
    members_q($db, "INSERT INTO m_people (person_ref,account_kind,legacy_distributor_id,canonical_email,email_sha256,display_name,phone,current_rank,commission_eligible,status,source_record_sha256)
      VALUES (?,'distributor','MBRT-R',?,?,'Root Partner','+1 555 0100',0,1,'active',?)", 'ssss',
      [$rootRef, 'mbrt-r'.T_EMAIL_DOMAIN, hash('sha256', 'mbrt-r'.T_EMAIL_DOMAIN), $digest]);

    $enroll = static function (string $id, string $sponsor, string $placement, string $parent = '', string $leg = '', string $country = '') use ($db): array {
        return network_enroll_distributor($db, ['member_id' => $id, 'email' => strtolower($id).T_EMAIL_DOMAIN, 'name' => 'Partner '.substr($id, 5),
            'phone' => '+234 800 000 '.substr(md5($id), 0, 4), 'sponsor_id' => $sponsor, 'parent_id' => $parent, 'leg' => $leg,
            'placement' => $placement, 'country_code' => $country], 'members-test');
    };
    [$okA, $resA] = $enroll('MBRT-A', 'MBRT-R', 'manual', 'MBRT-R', 'L', 'NG');
    [$okB, $resB] = $enroll('MBRT-B', 'MBRT-R', 'manual', 'MBRT-R', 'R', 'US');
    members_check('manual enrollment places a Brand Partner with sponsor and leg', $okA && $okB, $resA.' / '.$resB);
    [$okC] = $enroll('MBRT-C', 'MBRT-A', 'auto', '', '', 'NG');
    $posC = members_q($db, "SELECT parent_id,leg FROM m_binary_positions WHERE member_id='MBRT-C'")[0] ?? [];
    members_check('auto placement with an empty team uses the left leg under the sponsor', $okC && ($posC['parent_id'] ?? '') === 'MBRT-A' && ($posC['leg'] ?? '') === 'L');
    [$okD] = $enroll('MBRT-D', 'MBRT-A', 'auto');
    $posD = members_q($db, "SELECT parent_id,leg FROM m_binary_positions WHERE member_id='MBRT-D'")[0] ?? [];
    members_check('auto placement picks the weaker leg (fewer Brand Partners)', $okD && ($posD['parent_id'] ?? '') === 'MBRT-A' && ($posD['leg'] ?? '') === 'R');
    [$okE] = $enroll('MBRT-E', 'MBRT-A', 'auto_L');
    $posE = members_q($db, "SELECT parent_id,leg FROM m_binary_positions WHERE member_id='MBRT-E'")[0] ?? [];
    members_check('auto_L places at the outermost open slot of the left leg', $okE && ($posE['parent_id'] ?? '') === 'MBRT-C' && ($posE['leg'] ?? '') === 'L');
    [$okF] = $enroll('MBRT-F', 'MBRT-C', 'manual', 'MBRT-C', 'R');
    [$okG] = $enroll('MBRT-G', 'MBRT-B', 'auto_R');
    $posG = members_q($db, "SELECT parent_id,leg FROM m_binary_positions WHERE member_id='MBRT-G'")[0] ?? [];
    members_check('auto_R places on the right leg under the sponsor', $okF && $okG && ($posG['parent_id'] ?? '') === 'MBRT-B' && ($posG['leg'] ?? '') === 'R');
    [$okDup, $dupMsg] = $enroll('MBRT-H', 'MBRT-A', 'manual', 'MBRT-A', 'L');
    members_check('manual enrollment into an occupied leg is refused', !$okDup && str_contains($dupMsg, 'occupied'), $dupMsg);
    [$okBadPlacement] = $enroll('MBRT-H', 'MBRT-A', 'sideways');
    members_check('unknown placement option is refused', !$okBadPlacement);
    members_check('closure tables are exact after enrollment', members_closure_problems($db) === [], implode('; ', members_closure_problems($db)));

    members_check('network_auto_place(auto) walks the weaker (right) leg to its outermost slot', network_auto_place($db, 'MBRT-R') === ['MBRT-G', 'R']);
    members_check('network_auto_place(L) walks the left leg to its outermost slot', network_auto_place($db, 'MBRT-R', 'L') === ['MBRT-E', 'L']);
    $threw = false;
    try { network_auto_place($db, 'MBRT-NOPE'); } catch (Throwable $e) { $threw = true; }
    members_check('network_auto_place refuses an unknown sponsor', $threw);
    $enrollAudit = members_q($db, "SELECT detail_json FROM m_member_audit WHERE subject_type='member' AND subject_id='MBRT-E' AND action='enrolled'");
    members_check('enrollment is audited with its placement method', count($enrollAudit) === 1 && str_contains($enrollAudit[0]['detail_json'], 'auto:L'));

    /* extra people for pagination */
    for ($i = 1; $i <= 12; $i++) {
        $id = sprintf('MBRT-P%02d', $i);
        members_q($db, "INSERT INTO m_people (person_ref,account_kind,legacy_distributor_id,canonical_email,email_sha256,display_name,status,source_record_sha256)
          VALUES (?,'distributor',?,?,?,?,'active',?)", 'ssssss', [legacy_person_ref('distributor', $id), $id, strtolower($id).T_EMAIL_DOMAIN,
          hash('sha256', $id), 'Paging Partner '.$i, hash('sha256', 'p'.$id)]);
    }

    /* ------------------------------------------------------------ find and search */
    $found = member_find($db, 'MBRT-A');
    members_check('member_find returns the exact member ID first', ($found[0]['member_id'] ?? '') === 'MBRT-A');
    $byEmail = member_find($db, 'mbrt-g'.T_EMAIL_DOMAIN);
    members_check('member_find matches by email', count($byEmail) === 1 && $byEmail[0]['member_id'] === 'MBRT-G');
    members_check('member_find matches by name and honours the limit', count(member_find($db, 'Paging Partner', 5)) === 5);
    members_check('member_find treats LIKE wildcards literally', member_find($db, 'MBRT_%') === []);
    members_check('member_find with an empty query returns nothing', member_find($db, '  ') === []);

    members_x($db, "UPDATE m_people SET current_rank=3 WHERE legacy_distributor_id='MBRT-A'");
    members_x($db, "UPDATE m_sponsor_relationships SET effective_at='2026-01-15 10:00:00' WHERE member_id='MBRT-B'");
    $all = member_search($db, ['q' => 'MBRT-'], 1, 50);
    members_check('member_search finds every fixture Brand Partner', $all['total'] === 20, (string)$all['total']);
    $rank = member_search($db, ['q' => 'MBRT-', 'rank' => '3']);
    members_check('member_search filters by rank', $rank['total'] === 1 && $rank['rows'][0]['member_id'] === 'MBRT-A');
    $country = member_search($db, ['q' => 'MBRT-', 'country' => 'NG']);
    members_check('member_search filters by country', $country['total'] === 2 && count(array_intersect(array_column($country['rows'], 'member_id'), ['MBRT-A', 'MBRT-C'])) === 2);
    $joined = member_search($db, ['q' => 'MBRT-', 'joined_from' => '2026-01-15', 'joined_to' => '2026-01-15']);
    members_check('member_search filters by joined date (inclusive range)', $joined['total'] === 1 && $joined['rows'][0]['member_id'] === 'MBRT-B');
    $badDate = member_search($db, ['q' => 'MBRT-', 'joined_from' => '2026-02-31']);
    members_check('an invalid joined date is ignored, not misread', $badDate['total'] === 20);
    $paged = member_search($db, ['q' => 'MBRT-P'], 2, 10);
    members_check('member_search paginates (page 2 of 2 holds the last 2 rows)', $paged['total'] === 12 && $paged['pages'] === 2 && $paged['page'] === 2 && count($paged['rows']) === 2);
    $beyond = member_search($db, ['q' => 'MBRT-P'], 9, 10);
    members_check('a page past the end shows the last page', $beyond['page'] === 2);
    $scoped = member_search($db, ['q' => 'MBRT-'], 1, 50, ['US']);
    members_check('country scope limits the list to in-scope Brand Partners', $scoped['total'] === 1 && $scoped['rows'][0]['member_id'] === 'MBRT-B');
    if (!function_exists('activity_status')) {
        $act = member_search($db, ['q' => 'MBRT-', 'active' => 'yes']);
        members_check('without the engine the active filter says it was not applied', $act['activity_available'] === false && $act['activity_applied'] === false && $act['total'] === 20);
    } else {
        $act = member_search($db, ['q' => 'MBRT-', 'active' => 'no']);
        members_check('with the engine the active filter is applied', $act['activity_applied'] === true);
    }
    $memberB = member_get($db, 'MBRT-B');
    members_check('member_visible respects country scope', member_visible($memberB, ['US']) && !member_visible($memberB, ['NG']) && member_visible($memberB, []));

    /* ------------------------------------------------------------ profile */
    [$okProfile, $msgProfile] = member_profile_save($db, 'MBRT-A', ['display_name' => 'Ada Partner', 'canonical_email' => 'ada'.T_EMAIL_DOMAIN,
        'phone' => '+234 801 234 5678', 'date_of_birth' => '1990-04-02', 'city' => 'Lagos', 'country_code' => 'NG', 'nominee_name' => 'Tunde'], 'members-test-op', 'Customer called to update details');
    $memberA = member_get($db, 'MBRT-A');
    members_check('profile edit saves person and profile fields', $okProfile && $memberA['display_name'] === 'Ada Partner' && $memberA['canonical_email'] === 'ada'.T_EMAIL_DOMAIN
        && $memberA['city'] === 'Lagos' && $memberA['date_of_birth'] === '1990-04-02' && $memberA['nominee_name'] === 'Tunde', $msgProfile);
    $profileAudit = members_q($db, "SELECT detail_json,reason,operator_id FROM m_member_audit WHERE subject_id='MBRT-A' AND action='profile_updated'");
    members_check('profile edit is audited with before/after, reason and operator', count($profileAudit) === 1 && str_contains($profileAudit[0]['detail_json'], '"display_name"')
        && $profileAudit[0]['reason'] === 'Customer called to update details' && $profileAudit[0]['operator_id'] === 'members-test-op');
    members_check('profile edit needs a reason', member_profile_save($db, 'MBRT-A', ['city' => 'Abuja'], 'members-test-op', '')[0] === false);
    members_check('profile edit refuses a bad email', member_profile_save($db, 'MBRT-A', ['canonical_email' => 'not-an-email'], 'members-test-op', 'fix')[0] === false);
    members_check('profile edit refuses a future date of birth', member_profile_save($db, 'MBRT-A', ['date_of_birth' => date('Y-m-d', strtotime('+2 days'))], 'members-test-op', 'fix')[0] === false);
    members_check('profile edit refuses a country not in Countries & rates', member_profile_save($db, 'MBRT-A', ['country_code' => 'ZZ'], 'members-test-op', 'fix')[0] === false);
    members_check('profile edit refuses an email another active Brand Partner uses', member_profile_save($db, 'MBRT-A', ['canonical_email' => 'mbrt-b'.T_EMAIL_DOMAIN], 'members-test-op', 'fix')[0] === false);

    /* ------------------------------------------------------------ operators for two-person rules */
    [$okInv1, $msgInv1, $url1] = members_operator_invite($db, $opEmails[0], 'support', '', 'members-test-actor');
    members_check('operator invitation creates a one-time activation link', $okInv1 && str_contains($url1, '/m/admin/activate.php?token='), $msgInv1);
    [$okInv1b, $msgInv1b] = members_operator_invite($db, $opEmails[0], 'support', '', 'members-test-actor');
    members_check('inviting an email with an open invitation is refused', !$okInv1b && str_contains($msgInv1b, 'Resend'), $msgInv1b);
    $op1 = (string)(members_q($db, 'SELECT operator_id FROM m_admin_operators WHERE email=?', 's', [$opEmails[0]])[0]['operator_id'] ?? '');
    [$okResend, , $url1b] = members_operator_resend_invite($db, $op1, 'members-test-actor');
    $openInvites = members_q($db, 'SELECT COUNT(*) n FROM m_admin_operator_invites WHERE operator_id=? AND used_at IS NULL AND cancelled_at IS NULL', 's', [$op1])[0]['n'] ?? 0;
    members_check('resend issues a new link and withdraws the old one', $okResend && $url1b !== $url1 && (int)$openInvites === 1);
    $oldToken = hash('sha256', (string)substr($url1, strpos($url1, 'token=') + 6));
    $oldUsable = members_q($db, "SELECT COUNT(*) n FROM m_admin_operator_invites i JOIN m_admin_operators o ON o.operator_id=i.operator_id
        WHERE i.token_sha256=? AND i.used_at IS NULL AND i.cancelled_at IS NULL AND i.expires_at>NOW() AND o.status='invited'", 's', [$oldToken])[0]['n'] ?? 1;
    members_check('the withdrawn link no longer passes the activation query', (int)$oldUsable === 0);
    [$okCancel] = members_operator_cancel_invite($db, $op1, 'members-test-actor');
    $op1Row = members_operator_row($db, $op1, true);
    members_check('cancel invite marks the operator cancelled', $okCancel && $op1Row['status'] === 'cancelled');
    members_check('a cancelled invitation cannot be resent', members_operator_resend_invite($db, $op1, 'members-test-actor')[0] === false);
    [$okReinvite, $msgReinvite] = members_operator_invite($db, $opEmails[0], 'support', '', 'members-test-actor');
    members_check('a cancelled email can be invited again on the same record', $okReinvite && members_operator_row($db, $op1, true)['status'] === 'invited', $msgReinvite);
    members_x($db, "UPDATE m_admin_operators SET status='active',password_hash='x' WHERE email='".$db->real_escape_string($opEmails[0])."'");
    [$okInv2] = members_operator_invite($db, $opEmails[1], 'admin', '', 'members-test-actor');
    $op2 = (string)(members_q($db, 'SELECT operator_id FROM m_admin_operators WHERE email=?', 's', [$opEmails[1]])[0]['operator_id'] ?? '');
    members_x($db, "UPDATE m_admin_operators SET status='active',password_hash='x' WHERE email='".$db->real_escape_string($opEmails[1])."'");
    members_check('second operator invited and activated for two-person tests', $okInv2 && $op2 !== '' && $op1 !== '');

    /* ------------------------------------------------------------ status */
    [$okDeact, $msgDeact] = member_set_status($db, 'MBRT-D', 'inactive', 'Asked to pause the account', $op1);
    $memberD = member_get($db, 'MBRT-D');
    members_check('deactivate keeps the record and stops commission eligibility', $okDeact && $memberD['status'] === 'inactive' && (int)$memberD['commission_eligible'] === 0
        && $memberD['status_reason'] === 'Asked to pause the account', $msgDeact);
    members_check('status change needs a reason', member_set_status($db, 'MBRT-D', 'active', 'no', $op1)[0] === false);
    [$okReact] = member_set_status($db, 'MBRT-D', 'active', 'Back after the pause', $op1);
    members_check('reactivate restores status and commission eligibility', $okReact && (int)member_get($db, 'MBRT-D')['commission_eligible'] === 1);
    [$okTermDirect, $msgTermDirect] = member_set_status($db, 'MBRT-G', 'terminated', 'Policy breach confirmed', $op1);
    members_check('terminating directly is refused (needs a second operator)', !$okTermDirect && str_contains($msgTermDirect, 'second operator'), $msgTermDirect);

    [$okTermReq, $termRef] = member_change_request($db, 'MBRT-G', 'status', ['to_status' => 'terminated'], 'Policy breach confirmed by compliance', $op1);
    members_check('termination request is recorded', $okTermReq && str_starts_with($termRef, 'MCR-'), $termRef);
    [$okSelf, $msgSelf] = member_change_decide($db, $termRef, 'approve', $op1);
    members_check('the requester cannot approve their own termination', !$okSelf && str_contains($msgSelf, 'different operator'), $msgSelf);
    members_check('an unnamed legacy admin cannot approve', member_change_decide($db, $termRef, 'approve', 'legacy-admin')[0] === false);
    [$okTerm, $msgTerm] = member_change_decide($db, $termRef, 'approve', $op2, 'Checked the file');
    $memberG = member_get($db, 'MBRT-G');
    members_check('a second operator approves and the account is terminated, never deleted', $okTerm && $memberG && $memberG['status'] === 'terminated'
        && (int)$memberG['commission_eligible'] === 0 && $memberG['parent_id'] === 'MBRT-B', $msgTerm);
    members_check('terminated account keeps its team paths', in_array('MBRT-B@1R', members_paths($db, 'binary', 'MBRT-G'), true));
    members_check('a terminated account cannot be reactivated directly', member_set_status($db, 'MBRT-G', 'active', 'Appeal upheld', $op1)[0] === false);
    [$okReinReq, $reinRef] = member_change_request($db, 'MBRT-G', 'status', ['to_status' => 'active'], 'Appeal upheld by compliance', $op2);
    [$okRein] = member_change_decide($db, $reinRef, 'approve', $op1, 'Appeal letter on file');
    members_check('reinstatement also goes through two people', $okReinReq && $okRein && member_get($db, 'MBRT-G')['status'] === 'active');
    members_check('deactivation is not a two-person request', member_change_request($db, 'MBRT-G', 'status', ['to_status' => 'inactive'], 'Pause requested', $op1)[0] === false);
    $termAudit = members_q($db, "SELECT action,operator_id FROM m_member_audit WHERE subject_id='MBRT-G' AND action IN ('status_change_requested','status_terminated','status_change_applied') ORDER BY id");
    members_check('termination is audited: request, status change and approval', count($termAudit) >= 3);

    [$okStaleReq, $staleRef] = member_change_request($db, 'MBRT-F', 'status', ['to_status' => 'terminated'], 'Duplicate account found', $op1);
    member_set_status($db, 'MBRT-F', 'inactive', 'Paused while checking duplicate', $op2);
    [$okStale, $msgStale] = member_change_decide($db, $staleRef, 'approve', $op2);
    members_check('a request is refused when the member changed since it was made', $okStaleReq && !$okStale && str_contains($msgStale, 'changed since'), $msgStale);
    members_check('rejecting needs a reason', member_change_decide($db, $staleRef, 'reject', $op2, '')[0] === false);
    [$okReject] = member_change_decide($db, $staleRef, 'reject', $op2, 'Stale, will re-request');
    members_check('a second operator can reject with a reason', $okReject && member_change_get($db, $staleRef)['status'] === 'rejected');
    member_set_status($db, 'MBRT-F', 'active', 'Duplicate check cleared', $op2);

    /* ------------------------------------------------------------ sponsor move */
    [$okLoop, $msgLoop] = member_change_request($db, 'MBRT-B', 'sponsor', ['to_sponsor_id' => 'MBRT-G'], 'Move under own team member', $op1);
    members_check('a sponsor move into the member\'s own team is refused', !$okLoop && str_contains($msgLoop, 'loop'), $msgLoop);
    members_check('a member cannot sponsor themselves', member_change_request($db, 'MBRT-C', 'sponsor', ['to_sponsor_id' => 'MBRT-C'], 'Self sponsor', $op1)[0] === false);
    [$okSp, $spRef] = member_change_request($db, 'MBRT-C', 'sponsor', ['to_sponsor_id' => 'MBRT-B'], 'Enrolled under the wrong sponsor at signup', $op1);
    members_check('sponsor change request recorded with the current sponsor', $okSp && member_change_get($db, $spRef)['from_sponsor_id'] === 'MBRT-A', $spRef);
    [$okSpDup, $msgSpDup] = member_change_request($db, 'MBRT-C', 'sponsor', ['to_sponsor_id' => 'MBRT-R'], 'Second request', $op2);
    members_check('only one pending sponsor change per member', !$okSpDup && str_contains($msgSpDup, 'already waiting'), $msgSpDup);
    members_check('a different operator cannot withdraw someone else\'s request', member_change_decide($db, $spRef, 'cancel', $op2)[0] === false);
    members_check('the requester cannot approve their own sponsor change', member_change_decide($db, $spRef, 'approve', $op1)[0] === false);
    members_check('nothing moved before approval', member_get($db, 'MBRT-C')['sponsor_id'] === 'MBRT-A');
    [$okSpApply, $msgSpApply] = member_change_decide($db, $spRef, 'approve', $op2, 'Signup form shows MBRT-B');
    members_check('sponsor change approved by a second operator', $okSpApply && member_get($db, 'MBRT-C')['sponsor_id'] === 'MBRT-B', $msgSpApply);
    members_check('the moved member\'s team moves with them (F under C under B under R)', members_paths($db, 'sponsor', 'MBRT-F') === ['MBRT-C@1', 'MBRT-B@2', 'MBRT-R@3'], implode(',', members_paths($db, 'sponsor', 'MBRT-F')));
    members_check('the old sponsor no longer counts the moved team', !network_is_descendant($db, 'sponsor', 'MBRT-F', 'MBRT-A') && !network_is_descendant($db, 'sponsor', 'MBRT-C', 'MBRT-A'));
    members_check('closure tables are exact after the sponsor move', members_closure_problems($db) === [], implode('; ', members_closure_problems($db)));
    members_check('the binary tree is untouched by a sponsor move', members_paths($db, 'binary', 'MBRT-F') === ['MBRT-C@1R', 'MBRT-A@2L', 'MBRT-R@3L'], implode(',', members_paths($db, 'binary', 'MBRT-F')));

    /* ------------------------------------------------------------ placement move */
    members_check('placement into an occupied leg is refused', member_change_request($db, 'MBRT-D', 'placement', ['to_parent_id' => 'MBRT-C', 'to_leg' => 'L'], 'Swap legs', $op1)[0] === false);
    members_check('placement inside the member\'s own binary team is refused', member_change_request($db, 'MBRT-A', 'placement', ['to_parent_id' => 'MBRT-E', 'to_leg' => 'R'], 'Loop', $op1)[0] === false);
    [$okPl, $plRef] = member_change_request($db, 'MBRT-C', 'placement', ['to_parent_id' => 'MBRT-G', 'to_leg' => 'L'], 'Place with new sponsor\'s team', $op2);
    [$okPlApply, $msgPlApply] = member_change_decide($db, $plRef, 'approve', $op1, 'Agreed with both sponsors');
    $posC2 = members_q($db, "SELECT parent_id,leg FROM m_binary_positions WHERE member_id='MBRT-C'")[0] ?? [];
    members_check('placement change approved by a second operator moves the position', $okPl && $okPlApply && ($posC2['parent_id'] ?? '') === 'MBRT-G' && ($posC2['leg'] ?? '') === 'L', $msgPlApply);
    members_check('the moved binary team keeps internal paths and gains new legs (E: C L, G L, B R, R R)',
        members_paths($db, 'binary', 'MBRT-E') === ['MBRT-C@1L', 'MBRT-G@2L', 'MBRT-B@3R', 'MBRT-R@4R'], implode(',', members_paths($db, 'binary', 'MBRT-E')));
    members_check('the old binary upline no longer holds the moved team', !network_is_descendant($db, 'binary', 'MBRT-F', 'MBRT-A') && network_is_descendant($db, 'binary', 'MBRT-F', 'MBRT-B'));
    members_check('closure tables are exact after the placement move', members_closure_problems($db) === [], implode('; ', members_closure_problems($db)));
    members_check('the freed slot is open again', network_auto_place($db, 'MBRT-A', 'L') === ['MBRT-A', 'L']);

    [$okAuto, $autoRef] = member_change_request($db, 'MBRT-D', 'placement', ['auto_under' => 'MBRT-R', 'auto_leg' => 'L'], 'Use the open left slot', $op1);
    $autoReq = $okAuto ? member_change_get($db, $autoRef) : [];
    members_check('auto placement inside a change request resolves the outermost open slot', $okAuto && ($autoReq['to_parent_id'] ?? '') === 'MBRT-A' && ($autoReq['to_leg'] ?? '') === 'L', (string)$autoRef);
    [$okAutoApply, $msgAutoApply] = member_change_decide($db, $autoRef, 'approve', $op2, 'ok');
    members_check('moving to the other leg of the same parent works', $okAutoApply && members_paths($db, 'binary', 'MBRT-D') === ['MBRT-A@1L', 'MBRT-R@2L'], $msgAutoApply);
    members_check('closure tables are exact after the second placement move', members_closure_problems($db) === [], implode('; ', members_closure_problems($db)));

    [$okCancelReq, $cancelRef] = member_change_request($db, 'MBRT-E', 'sponsor', ['to_sponsor_id' => 'MBRT-R'], 'Typo, will withdraw', $op1);
    [$okWithdraw] = member_change_decide($db, $cancelRef, 'cancel', $op1);
    members_check('the requester can withdraw a pending request', $okCancelReq && $okWithdraw && member_change_get($db, $cancelRef)['status'] === 'cancelled');
    members_check('member_change_list shows a member\'s history', count(member_change_list($db, '', 'MBRT-C')) === 2);

    /* Corrupt a closure row on purpose: the integrity check must notice it. */
    members_x($db, "UPDATE m_binary_closure SET depth=depth+5 WHERE member_id='MBRT-E' AND ancestor_id='MBRT-R'");
    $problems = network_closure_check($db, 'binary', ['MBRT-E']);
    members_check('the closure integrity check detects a wrong depth', count($problems) === 1 && str_contains($problems[0], 'depth'), implode('; ', $problems));
    members_x($db, "UPDATE m_binary_closure SET depth=depth-5 WHERE member_id='MBRT-E' AND ancestor_id='MBRT-R'");

    /* ------------------------------------------------------------ genealogy numbers */
    $now = date('Y-m-d H:i:s');
    $old = date('Y-m-d H:i:s', time() - 60 * 86400);
    $vol = static function (string $ref, string $participant, string $type, string $leg, float $bv, string $at) use ($db): void {
        members_q($db, "INSERT INTO m_volume_events (volume_ref,source_event_ref,participant_id,volume_type,leg,depth,bv,status,occurred_at)
          VALUES (?,?,?,?,?,0,?,?,?)", 'sssssdss', [$ref, 'MBRT-EV-'.$ref, $participant, $type, $leg, $bv, $bv < 0 ? 'reversed' : 'captured', $at]);
    };
    $vol('MBRT-V1', 'MBRT-R', 'personal', '', 50, $now);
    $vol('MBRT-V2', 'MBRT-R', 'binary', 'L', 30, $now);
    $vol('MBRT-V3', 'MBRT-R', 'binary', 'L', -10, $now);
    $vol('MBRT-V4', 'MBRT-R', 'binary', 'R', 20, $now);
    $vol('MBRT-V5', 'MBRT-R', 'binary', 'R', 400, $old);
    $stats = member_node_stats($db, ['MBRT-R', 'MBRT-B'])['MBRT-R'];
    members_check('node stats: personal and per-leg volume over 28 days, net of reversals', abs($stats['personal_pv'] - 50) < 0.001 && abs($stats['left_pv'] - 20) < 0.001 && abs($stats['right_pv'] - 20) < 0.001, json_encode($stats));
    members_check('node stats: left and right team counts follow the binary tree (A, D left; B, G, C, E, F right)', $stats['left_count'] === 2 && $stats['right_count'] === 5, json_encode($stats));
    members_check('node stats: personally sponsored and whole sponsor team', $stats['sponsored'] === 2 && $stats['team'] === 7, json_encode($stats));
    $tree = member_binary_tree($db, 'MBRT-R', 3);
    members_check('binary tree viewer data drills three levels', ($tree['children']['R']['children']['R']['member_id'] ?? '') === 'MBRT-G' && ($tree['children']['L']['children']['L']['member_id'] ?? '') === 'MBRT-D');
    members_check('sponsored list for the sponsor view', array_column(member_sponsored($db, 'MBRT-B'), 'member_id') === ['MBRT-G', 'MBRT-C'] || array_column(member_sponsored($db, 'MBRT-B'), 'member_id') === ['MBRT-C', 'MBRT-G']);
    members_check('upline path nearest first', array_column(member_upline($db, 'sponsor', 'MBRT-F'), 'member_id') === ['MBRT-C', 'MBRT-B', 'MBRT-R']);
    members_check('team size by depth', member_depth_counts($db, 'sponsor', 'MBRT-R') === [1 => 2, 2 => 4, 3 => 1], json_encode(member_depth_counts($db, 'sponsor', 'MBRT-R')));

    /* ------------------------------------------------------------ detail panels */
    members_q($db, "INSERT INTO m_rank_events (rank_event_ref,participant_id,previous_rank,achieved_rank,status,evidence_sha256,achieved_at) VALUES ('MBRT-RE1','MBRT-A',2,3,'verified',?,NOW())", 's', [hash('sha256', 're1')]);
    members_check('rank history comes from m_rank_events', (int)(member_rank_history($db, 'MBRT-A')[0]['achieved_rank'] ?? 0) === 3);
    $personA = member_get($db, 'MBRT-A');
    members_q($db, "INSERT INTO m_orders (ref,user_id,email,total,status) VALUES ('MBRTO1','MBRT-A',?,50,'paid')", 's', ['ada'.T_EMAIL_DOMAIN]);
    members_q($db, "INSERT INTO m_orders (ref,email,compensation_sponsor_id,total,status) VALUES ('MBRTO2','shopper".T_EMAIL_DOMAIN."','MBRT-A',30,'paid')");
    $orders = member_orders($db, $personA);
    $relations = array_column($orders, 'relation', 'ref');
    members_check('member orders list own and customer orders', ($relations['MBRTO1'] ?? '') === 'own' && ($relations['MBRTO2'] ?? '') === 'customer');
    members_check('KYC panel degrades clearly when the KYC package is absent', function_exists('kyc_status') ? is_string(member_kyc($db, $personA)) : member_kyc($db, $personA) === null);
    $snapshot = member_backoffice_snapshot($db, $personA);
    members_check('view-as snapshot carries the partner\'s Business Center data', $snapshot['sponsor_team'] === 2 && count($snapshot['modern_orders']) === 1 && isset($snapshot['balance']['available']));

    /* ------------------------------------------------------------ customers */
    members_q($db, "INSERT INTO m_crm_contacts (email,first_name,last_name,source,stage) VALUES (?,'Kemi','Ade','storefront','customer')", 's', [$customerEmail]);
    $db->query("CREATE TABLE IF NOT EXISTS guest_registration (id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,user_id VARCHAR(110) NOT NULL,
      first_name VARCHAR(100) NOT NULL DEFAULT '',last_name VARCHAR(100) NOT NULL DEFAULT '',email VARCHAR(190) NOT NULL,telephone VARCHAR(60) NOT NULL DEFAULT '',
      user_status VARCHAR(10) NOT NULL DEFAULT '0') ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $guestCols = array_column(members_q($db, "SELECT COLUMN_NAME c,EXTRA e,IS_NULLABLE n,COLUMN_DEFAULT d FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='guest_registration'"), null, 'c');
    $guest = ['user_id' => 'MBRTU1', 'username' => $customerEmail, 'password' => '', 'first_name' => 'Kemi', 'last_name' => 'Ade', 'email' => $customerEmail,
        'telephone' => '', 'user_status' => '0', 'admin_status' => '0', 'ref_id' => '', 'nom_id' => ''];
    if (isset($guestCols['id']) && !str_contains((string)$guestCols['id']['e'], 'auto_increment')) $guest['id'] = 990001 + random_int(0, 9000);
    $guest = array_intersect_key($guest, $guestCols);
    members_q($db, 'INSERT INTO guest_registration (`'.implode('`,`', array_keys($guest)).'`) VALUES ('.implode(',', array_fill(0, count($guest), '?')).')',
        str_repeat('s', count($guest)), array_map('strval', array_values($guest)));
    [$okCust, $msgCust] = customer_admin_save($db, $customerEmail, ['first_name' => 'Kemi', 'last_name' => 'Adeyemi', 'phone' => '+234 802 000 1111',
        'notes' => 'Prefers SMS', 'login_enabled' => '0'], 'members-test-op', 'Customer asked by phone');
    $cust = customer_admin_get($db, $customerEmail);
    $login = customer_login_account($db, $customerEmail);
    members_check('customer edit saves name, phone and notes', $okCust && $cust['last_name'] === 'Adeyemi' && $cust['admin_phone'] === '+234 802 000 1111' && $cust['admin_notes'] === 'Prefers SMS', $msgCust);
    members_check('customer edit can disable the storefront login', $login && $login['user_status'] === '1' && $login['last_name'] === 'Adeyemi');
    members_check('customer edit is audited', count(members_q($db, "SELECT 1 FROM m_member_audit WHERE subject_type='customer' AND subject_id=? AND action='customer_updated'", 's', [$customerEmail])) === 1);
    members_check('customer edit refuses a malformed phone', customer_admin_save($db, $customerEmail, ['phone' => 'call me'], 'members-test-op', 'fix')[0] === false);
    members_check('customer edit needs a reason', customer_admin_save($db, $customerEmail, ['notes' => 'x'], 'members-test-op', '')[0] === false);
    members_check('customer edit refuses an unknown customer', customer_admin_save($db, 'nobody'.T_EMAIL_DOMAIN, ['notes' => 'x'], 'members-test-op', 'fix')[0] === false);

    /* ------------------------------------------------------------ roles and page access */
    members_check('module routes: viewer may open the member list and detail but not view-as or ID cards',
        admin_operator_route_allowed('members.php', 'viewer') && admin_operator_route_allowed('member.php', 'viewer')
        && !admin_operator_route_allowed('view-as.php', 'viewer') && !admin_operator_route_allowed('id-card.php', 'viewer'));
    members_check('module routes: support may use view-as and ID cards; finance may use genealogy',
        admin_operator_route_allowed('view-as.php', 'support') && admin_operator_route_allowed('id-card.php', 'support') && admin_operator_route_allowed('genealogy.php', 'finance'));
    members_check('module routes: customers and enrollment stay admin-only',
        !admin_operator_route_allowed('customers.php', 'support') && !admin_operator_route_allowed('distributor-entry.php', 'support') && admin_operator_route_allowed('customers.php', 'admin'));
    $_SESSION['m_admin_operator_id'] = $op1;
    $_SESSION['m_admin_role'] = 'viewer';
    members_check('a viewer cannot edit members', !members_can(['support']));
    $_SESSION['m_admin_role'] = 'support';
    members_check('support can edit members but cannot approve two-person changes', members_can(['support']) && !members_can([]));
    $_SESSION['m_admin_role'] = 'admin';
    members_check('admin can approve two-person changes', members_can([]));

    $_SERVER['REQUEST_METHOD'] = 'POST';
    $_SESSION['m_admin_role'] = 'support';
    $_POST = ['csrf' => csrf_token(), 'email' => $customerEmail, 'first_name' => 'Kemi', 'last_name' => 'Hacked', 'phone' => '', 'notes' => '', 'reason' => 'role test'];
    $denied = customer_admin_handle_post($db);
    members_check('customer form handler refuses a non-admin role', is_array($denied) && $denied[0] === false && customer_admin_get($db, $customerEmail)['last_name'] === 'Adeyemi');
    $_POST['csrf'] = 'wrong';
    $_SESSION['m_admin_role'] = 'admin';
    $badCsrf = customer_admin_handle_post($db);
    members_check('customer form handler refuses a bad CSRF token', is_array($badCsrf) && $badCsrf[0] === false);
    $_POST['csrf'] = csrf_token();
    $_POST['last_name'] = 'Adeyemi-Cole';
    $_POST['login_present'] = '1';
    $_POST['login_enabled'] = '1';
    $allowed = customer_admin_handle_post($db);
    members_check('customer form handler saves for an admin and can re-enable the login', is_array($allowed) && $allowed[0] === true
        && customer_admin_get($db, $customerEmail)['last_name'] === 'Adeyemi-Cole' && customer_login_account($db, $customerEmail)['user_status'] === '0');
    $_SERVER['REQUEST_METHOD'] = 'GET';
    $_POST = [];
    members_check('customer form handler does nothing on GET', customer_admin_handle_post($db) === null);

    /* Admin users: role, page permissions, country scope, disable, re-invite */
    members_check('you cannot change your own role', members_operator_set_role($db, $op1, 'admin', '', $op1)[0] === false);
    members_check('an invalid role is refused', members_operator_set_role($db, $op1, 'owner', '', $op2)[0] === false);
    members_check('stockist role needs a warehouse scope', members_operator_set_role($db, $op1, 'stockist', '', $op2)[0] === false);
    $versionBefore = (int)members_operator_row($db, $op1, true)['session_version'];
    [$okRole] = members_operator_set_role($db, $op1, 'finance', '', $op2);
    $op1Row = members_operator_row($db, $op1, true);
    members_check('role change applies and ends the operator\'s sessions', $okRole && $op1Row['role'] === 'finance' && (int)$op1Row['session_version'] === $versionBefore + 1);
    members_check('role change is audited', count(members_q($db, "SELECT 1 FROM m_member_audit WHERE subject_type='operator' AND subject_id=? AND action='role_changed'", 's', [$op1])) === 1);
    if (members_active_admin_count($db) === 1) {
        members_check('the last active admin keeps the admin role', members_operator_set_role($db, $op2, 'viewer', '', $op1)[0] === false);
    } else {
        [$okDemote] = members_operator_set_role($db, $op2, 'viewer', '', $op1);
        members_operator_set_role($db, $op2, 'admin', '', $op1);
        members_check('an admin can be demoted while other admins remain', $okDemote);
    }
    $selectable = ['members.php', 'member.php', 'genealogy.php', 'orders.php'];
    members_check('page access refuses a country outside Countries & rates', members_operator_access_save($db, $op1, ['members.php'], ['ZZ'], $selectable, $op2)[0] === false);
    [$okAccess] = members_operator_access_save($db, $op1, ['members.php', 'member.php', 'bogus.php', 'finance.php'], ['NG', 'ng'], $selectable, $op2);
    $op1Row = members_operator_row($db, $op1, true);
    members_check('page list keeps only offered pages; country scope is normalised', $okAccess && members_operator_pages($op1Row) === ['member.php', 'members.php'] && $op1Row['country_scope'] === 'NG');
    members_check('per-page permission allows listed pages only', members_operator_page_allowed($op1, 'members.php') && !members_operator_page_allowed($op1, 'genealogy.php')
        && !members_operator_page_allowed($op1, 'finance.php') && members_operator_page_allowed($op1, 'dashboard.php'));
    members_check('country scope reads back for the operator', members_operator_country_scope($op1) === ['NG']);
    members_check('an operator without a page list keeps every page the role allows', members_operator_page_allowed($op2, 'genealogy.php'));
    members_operator_access_save($db, $op2, ['members.php'], [], $selectable, $op1);
    members_check('the admin role is never narrowed by a page list', members_operator_page_allowed($op2, 'genealogy.php'));
    members_check('env-configured or unknown operators are not narrowed', members_operator_page_allowed('', 'genealogy.php') && members_operator_page_allowed('OP-NOT-IN-DB', 'genealogy.php'));

    [$okInv3] = members_operator_invite($db, $opEmails[2], 'viewer', '', $op2);
    $op3 = (string)(members_q($db, 'SELECT operator_id FROM m_admin_operators WHERE email=?', 's', [$opEmails[2]])[0]['operator_id'] ?? '');
    members_x($db, "UPDATE m_admin_operators SET status='active',password_hash='set' WHERE operator_id='".$db->real_escape_string($op3)."'");
    members_operator_access_save($db, $op3, ['members.php'], ['US'], $selectable, $op2);
    members_check('you cannot disable yourself', members_operator_disable_check($db, $op2, true, $op2)[0] === false);
    members_check('the last active admin cannot be disabled', members_active_admin_count($db) > 1 || members_operator_disable_check($db, $op2, true, $op3)[0] === false);
    members_check('only active operators have sessions to revoke', members_operator_disable_check($db, $op1, false, $op2)[0] === true);
    [$okCheck3] = members_operator_disable_check($db, $op3, true, $op2);
    /* the same write m/admin/admin-users.php performs after the check */
    members_q($db, "UPDATE m_admin_operators SET status='disabled',disabled_at=NOW(),session_version=session_version+1 WHERE operator_id=? AND status IN ('active','invited')", 's', [$op3]);
    members_check('disable ends access', $okInv3 && $okCheck3 && members_operator_row($db, $op3, true)['status'] === 'disabled');
    members_check('a disabled operator cannot be disabled again', members_operator_disable_check($db, $op3, true, $op2)[0] === false);
    $versionDisabled = (int)members_operator_row($db, $op3, true)['session_version'];
    [$okRe3, $msgRe3, $urlRe3] = members_operator_invite($db, $opEmails[2], 'support', '', $op2);
    $op3Row = members_operator_row($db, $op3, true);
    members_check('a disabled email can be re-invited on the same record with a fresh start', $okRe3 && $urlRe3 !== '' && $op3Row['status'] === 'invited' && $op3Row['role'] === 'support'
        && $op3Row['country_scope'] === '' && members_operator_pages($op3Row) === [] && (int)$op3Row['session_version'] === $versionDisabled + 1, $msgRe3);
    members_check('a re-invited operator has no password until activation', (string)(members_q($db, 'SELECT password_hash FROM m_admin_operators WHERE operator_id=?', 's', [$op3])[0]['password_hash'] ?? 'x') === '');
    members_check('an active email cannot be invited again', members_operator_invite($db, $opEmails[1], 'viewer', '', $op1)[0] === false);

    /* ------------------------------------------------------------ admin pages, rendered for real */
    [$okInv4] = members_operator_invite($db, $opEmails[3], 'viewer', '', $op2);
    $op4 = (string)(members_q($db, 'SELECT operator_id FROM m_admin_operators WHERE email=?', 's', [$opEmails[3]])[0]['operator_id'] ?? '');
    members_x($db, "UPDATE m_admin_operators SET status='active',password_hash='set' WHERE operator_id='".$db->real_escape_string($op4)."'");
    members_check('viewer operator ready for page tests', $okInv4 && $op4 !== '');
    $sessionFor = static function (string $operatorId) use ($db): array {
        $row = members_q($db, 'SELECT operator_id,email,role,session_version FROM m_admin_operators WHERE operator_id=?', 's', [$operatorId])[0];
        return ['m_admin' => 1, 'm_admin_last_seen' => time(), 'm_admin_authenticated_at' => time(), 'm_admin_operator_id' => $row['operator_id'],
            'm_admin_role' => $row['role'], 'm_admin_email' => $row['email'], 'm_admin_session_version' => (int)$row['session_version']];
    };
    $asAdmin = $sessionFor($op2);
    $asViewer = $sessionFor($op4);
    $asScoped = $sessionFor($op1); /* finance, pages members.php + member.php, country NG */

    $o = members_page('members.php', ['q' => 'MBRT-P', 'per' => '10', 'page' => '2'], [], $asAdmin);
    members_check('page: Brand Partner list renders with filters and pagination', members_page_clean($o) && str_contains($o, '12 Brand Partners') && str_contains($o, 'Page 2 of 2'), members_page_snippet($o));
    $o = members_page('members.php', ['q' => 'MBRT-', 'country' => 'NG'], [], $asAdmin);
    members_check('page: list country filter', members_page_clean($o) && str_contains($o, '<span class="adm-muted">MBRT-A</span>') && !str_contains($o, '<span class="adm-muted">MBRT-B</span>'), members_page_snippet($o));
    $o = members_page('member.php', ['id' => 'MBRT-A'], [], $asAdmin);
    members_check('page: Brand Partner detail renders profile, placement, rank history, orders and audit', members_page_clean($o) && str_contains($o, 'Ada Partner')
        && str_contains($o, 'MBRTO1') && str_contains($o, 'Rank history') && str_contains($o, 'profile updated') && str_contains($o, 'Edit profile'), members_page_snippet($o));
    $o = members_page('member.php', ['id' => 'MBRT-NOPE'], [], $asAdmin);
    members_check('page: unknown Brand Partner shows not found', str_contains($o, 'Brand Partner not found'), members_page_snippet($o));
    $o = members_page('genealogy.php', ['view' => 'binary', 'root' => 'MBRT-R', 'levels' => '3'], [], $asAdmin);
    members_check('page: binary genealogy renders nodes, counts, volume and open slots', members_page_clean($o) && str_contains($o, 'MBRT-G') && str_contains($o, 'Left team')
        && str_contains($o, 'Open ') && str_contains($o, '20.0'), members_page_snippet($o));
    $o = members_page('genealogy.php', ['view' => 'sponsor', 'root' => 'MBRT-B'], [], $asAdmin);
    members_check('page: sponsor genealogy lists the personally enrolled team with drill-down links', members_page_clean($o) && str_contains($o, 'Personally enrolled (2)') && str_contains($o, 'root=MBRT-C'), members_page_snippet($o));
    $o = members_page('genealogy.php', ['q' => 'Paging Partner'], [], $asAdmin);
    members_check('page: genealogy search lists matches', members_page_clean($o) && str_contains($o, 'MBRT-P01'), members_page_snippet($o));
    $auditBefore = count(members_q($db, "SELECT 1 FROM m_member_audit WHERE subject_id='MBRT-A' AND action='viewed_as'"));
    $o = members_page('view-as.php', ['id' => 'MBRT-A'], [], $asAdmin);
    members_check('page: view-as renders the Business Center read-only with no forms', members_page_clean($o) && str_contains($o, 'Read-only view of MBRT-A')
        && str_contains($o, 'Personally enrolled team') && substr_count($o, '<form') === 1, members_page_snippet($o));
    members_check('page: every view-as opening is audited', count(members_q($db, "SELECT 1 FROM m_member_audit WHERE subject_id='MBRT-A' AND action='viewed_as'")) === $auditBefore + 1);
    $o = members_page('id-card.php', ['id' => 'MBRT-C'], [], $asAdmin);
    members_check('page: printable ID card shows name, member ID and sponsor', members_page_clean($o) && str_contains($o, 'MBRT-C') && str_contains($o, 'Sponsor ID') && str_contains($o, 'window.print()') && !str_contains($o, 'NOT ACTIVE</div>'), members_page_snippet($o));
    $o = members_page('customers.php', [], [], $asAdmin);
    members_check('page: customer list renders', members_page_clean($o) && str_contains($o, 'DTC customers'), members_page_snippet($o));
    $o = members_page('customers.php', ['email' => $customerEmail], [], $asAdmin);
    members_check('page: customer detail shows the edit form and change history', members_page_clean($o) && str_contains($o, 'Edit customer') && str_contains($o, 'Change history') && str_contains($o, 'Adeyemi-Cole'), members_page_snippet($o));
    $o = members_page('admin-users.php', ['access' => $op1], [], $asAdmin);
    members_check('page: admin users renders roles, invite controls and the access editor', members_page_clean($o) && str_contains($o, 'Page permissions and countries for')
        && str_contains($o, 'Edit access') && str_contains($o, 'Change role'), members_page_snippet($o));
    $o = members_page('distributor-entry.php', [], [], $asAdmin);
    members_check('page: Add Brand Partner renders with automatic placement', members_page_clean($o) && str_contains($o, 'Automatic: weaker leg under the sponsor'), members_page_snippet($o));

    /* POSTs through the real pages */
    $o = members_page('member.php', ['id' => 'MBRT-F'], ['act' => 'profile', 'id' => 'MBRT-F', 'display_name' => 'Femi Partner', 'canonical_email' => 'mbrt-f'.T_EMAIL_DOMAIN,
        'phone' => '', 'date_of_birth' => '', 'address_line1' => '', 'address_line2' => '', 'city' => 'Ibadan', 'state' => '', 'postal_code' => '', 'country_code' => 'NG',
        'nominee_name' => '', 'nominee_relationship' => '', 'reason' => 'Page edit test'], $asAdmin);
    members_check('page POST: profile edit saves through member.php', member_get($db, 'MBRT-F')['city'] === 'Ibadan' && member_get($db, 'MBRT-F')['display_name'] === 'Femi Partner', members_page_snippet($o));
    $o = members_page('member.php', ['id' => 'MBRT-F'], ['act' => 'profile', 'id' => 'MBRT-F', 'display_name' => 'Wrong', 'canonical_email' => 'mbrt-f'.T_EMAIL_DOMAIN, 'reason' => 'bad token'], $asAdmin, false);
    members_check('page POST: a bad CSRF token changes nothing', member_get($db, 'MBRT-F')['display_name'] === 'Femi Partner');
    $o = members_page('member.php', ['id' => 'MBRT-F'], ['act' => 'profile', 'id' => 'MBRT-F', 'display_name' => 'Viewer Edit', 'canonical_email' => 'mbrt-f'.T_EMAIL_DOMAIN, 'reason' => 'viewer try'], $asViewer);
    members_check('page POST: a viewer cannot edit a Brand Partner', member_get($db, 'MBRT-F')['display_name'] === 'Femi Partner');
    [$okPageReq, $pageRef] = member_change_request($db, 'MBRT-E', 'sponsor', ['to_sponsor_id' => 'MBRT-C'], 'Page approval test', $op1);
    $o = members_page('members.php', ['tab' => 'changes'], ['ref' => $pageRef, 'decision' => 'approve', 'note' => 'ok'], $asViewer);
    members_check('page POST: a viewer cannot approve a member change', $okPageReq && member_change_get($db, $pageRef)['status'] === 'pending', (string)$pageRef);
    $o = members_page('members.php', ['tab' => 'changes'], [], $asAdmin);
    members_check('page: approval queue lists the pending request', members_page_clean($o) && str_contains($o, (string)$pageRef) && str_contains($o, 'Approve'), members_page_snippet($o));
    $o = members_page('members.php', ['tab' => 'changes'], ['ref' => $pageRef, 'decision' => 'approve', 'note' => 'Approved on the page'], $asAdmin);
    members_check('page POST: an admin approves from the queue and the tree moves', member_change_get($db, $pageRef)['status'] === 'applied' && member_get($db, 'MBRT-E')['sponsor_id'] === 'MBRT-C', members_page_snippet($o));
    members_check('closure tables are exact after the page-approved move', members_closure_problems($db) === [], implode('; ', members_closure_problems($db)));
    $o = members_page('distributor-entry.php', [], ['member_id' => 'MBRT-N', 'email' => 'mbrt-n'.T_EMAIL_DOMAIN, 'name' => 'New Partner', 'phone' => '', 'sponsor_id' => 'MBRT-D',
        'placement' => 'auto_R', 'parent_id' => '', 'leg' => 'L', 'country_code' => 'NG', 'send_activation' => ''], $asAdmin);
    $posN = members_q($db, "SELECT parent_id,leg FROM m_binary_positions WHERE member_id='MBRT-N'")[0] ?? [];
    members_check('page POST: Add Brand Partner with automatic placement', ($posN['parent_id'] ?? '') === 'MBRT-D' && ($posN['leg'] ?? '') === 'R' && str_contains($o, 'Brand Partner MBRT-N created'), members_page_snippet($o));
    members_check('closure tables are exact after the page enrollment', members_closure_problems($db) === [], implode('; ', members_closure_problems($db)));
    $o = members_page('customers.php', ['email' => $customerEmail], ['email' => $customerEmail, 'first_name' => 'Kemi', 'last_name' => 'Page', 'phone' => '', 'notes' => '', 'reason' => 'page test'], $asAdmin);
    members_check('page POST: customer edit saves through customers.php', customer_admin_get($db, $customerEmail)['last_name'] === 'Page', members_page_snippet($o));
    $o = members_page('admin-users.php', [], ['act' => 'role', 'operator_id' => $op4, 'role' => 'support', 'warehouse_scope' => ''], $asAdmin);
    members_check('page POST: role change through admin users', members_operator_row($db, $op4, true)['role'] === 'support', members_page_snippet($o));
    $o = members_page('admin-users.php', [], ['act' => 'revoke', 'operator_id' => $op4], $asAdmin);
    members_check('page POST: revoke sessions through admin users', str_contains($o, 'All operator sessions revoked.'), members_page_snippet($o));
    $o = members_page('member.php', ['id' => 'MBRT-A'], [], $asViewer);
    members_check('page: a revoked session is signed out', !str_contains($o, 'Ada Partner'), members_page_snippet($o));
    $asViewer = $sessionFor($op4);

    /* role routes, page permissions and country scope enforced on the pages */
    members_x($db, "UPDATE m_admin_operators SET role='viewer' WHERE operator_id='".$db->real_escape_string($op4)."'");
    $asViewer = $sessionFor($op4);
    $o = members_page('view-as.php', ['id' => 'MBRT-A'], [], $asViewer);
    members_check('page: a viewer is refused view-as by role', str_contains($o, 'does not permit') && !str_contains($o, 'Read-only view of'), members_page_snippet($o));
    $o = members_page('genealogy.php', ['view' => 'binary', 'root' => 'MBRT-A'], [], $asScoped);
    /* Refused by the admin route check (admin/inc.php) or by the page itself, whichever runs first. */
    members_check('page: an operator whose page list omits genealogy is refused it', (str_contains($o, 'page permissions do not include this page') || str_contains($o, 'does not permit this admin route')) && !str_contains($o, 'Genealogy'), members_page_snippet($o));
    $o = members_page('member.php', ['id' => 'MBRT-B'], [], $asScoped);
    members_check('page: a country-scoped operator cannot open a Brand Partner outside scope', str_contains($o, 'outside the countries'), members_page_snippet($o));
    $o = members_page('member.php', ['id' => 'MBRT-A'], [], $asScoped);
    members_check('page: a country-scoped finance operator opens an in-scope Brand Partner without edit forms', members_page_clean($o) && str_contains($o, 'Ada Partner') && !str_contains($o, 'Edit profile'), members_page_snippet($o));
    $o = members_page('members.php', ['q' => 'MBRT-'], [], $asScoped);
    members_check('page: the list shows only in-scope Brand Partners', members_page_clean($o) && str_contains($o, '<span class="adm-muted">MBRT-A</span>') && !str_contains($o, '<span class="adm-muted">MBRT-B</span>') && str_contains($o, 'sees Brand Partners in: NG'), members_page_snippet($o));
} catch (Throwable $e) {
    members_check('test run completed without an exception', false, get_class($e).': '.$e->getMessage().' @ '.basename($e->getFile()).':'.$e->getLine());
}

unset($_SESSION['m_admin_operator_id'], $_SESSION['m_admin_role']);
members_cleanup($db, $opEmails, $customerEmail);
members_check('fixtures cleaned up', (int)(members_q($db, "SELECT COUNT(*) n FROM m_people WHERE legacy_distributor_id LIKE 'MBRT-%'")[0]['n'] ?? 1) === 0);

echo $failures === 0 ? "\nMEMBERS INTEGRATION PASS ({$passes} checks)\n" : "\n{$failures} MEMBERS INTEGRATION FAILURE(S) ({$passes} passed)\n";
exit($failures === 0 ? 0 : 1);
