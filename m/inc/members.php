<?php
declare(strict_types=1);

/*
 * Brand Partner administration (package ADMIN-MEMBERS).
 *
 *   member_find($db, $query, $limit)              quick lookup by ID, name, email or phone (section 4)
 *   member_search($db, $filters, $page, ...)      filtered, paginated member list
 *   member_get($db, $memberId)                    person + profile + sponsor + placement
 *   member_profile_save() / member_set_status()   audited edits; nothing is ever hard deleted
 *   member_change_request() / member_change_decide()
 *                                                 two-person changes: sponsor and placement moves
 *                                                 (closure tables rebuilt and verified in the
 *                                                 approving transaction) and terminations
 *   member_backoffice_snapshot()                  what the partner's own Business Center shows,
 *                                                 for the read-only "view as" page
 *   customer_admin_save()                         retail customer detail editing
 *   members_operator_*()                          admin users: invite, resend, cancel, re-invite,
 *                                                 change role, per-page permissions, country scope
 *   members_team_*()                              admin teams: a named group with a role, pages and
 *                                                 countries; its members take its access
 *
 * Every change writes m_member_audit (who, when, before/after, reason).
 */

require_once __DIR__.'/network.php';

const MEMBER_STATUSES = ['active', 'inactive', 'terminated'];
const MEMBER_CHANGE_TYPES = ['sponsor', 'placement', 'status'];
const MEMBERS_OPERATOR_ROLES = ['viewer', 'support', 'fulfilment', 'stockist', 'finance', 'marketing', 'admin'];

/* ---------------------------------------------------------------- basics */

function members_operator(): string
{
    $id = function_exists('admin_operator_id') ? (string)admin_operator_id() : '';
    return $id !== '' ? $id : 'legacy-admin';
}

/* Two-person rules need a real, named operator on both sides. */
function members_named_operator(string $operator): bool
{
    return $operator !== '' && $operator !== 'legacy-admin' && $operator !== 'legacy-bootstrap';
}

function members_audit(mysqli $db, string $type, string $subject, string $action, array $detail, string $reason, string $operator): void
{
    $json = json_encode($detail, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    if ($json === false) $json = '{}';
    $reason = substr(trim($reason), 0, 500);
    $stmt = $db->prepare('INSERT INTO m_member_audit (subject_type,subject_id,action,detail_json,reason,operator_id) VALUES (?,?,?,?,?,?)');
    if (!$stmt) throw new RuntimeException('Member audit is not installed; run migrations.');
    $stmt->bind_param('ssssss', $type, $subject, $action, $json, $reason, $operator);
    if (!$stmt->execute()) throw new RuntimeException('Could not write the audit record.');
}

function members_audit_rows(mysqli $db, string $type, string $subject, int $limit = 50): array
{
    $limit = max(1, min(500, $limit));
    $stmt = $db->prepare("SELECT * FROM m_member_audit WHERE subject_type=? AND subject_id=? ORDER BY id DESC LIMIT {$limit}");
    $stmt->bind_param('ss', $type, $subject);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

/* A LIKE pattern that matches $text literally anywhere. */
function members_like(string $text): string
{
    return '%'.addcslashes($text, '\\%_').'%';
}

function member_rank_name(int $rank): string
{
    if (function_exists('rank_ladder')) {
        try {
            foreach (rank_ladder() as $row) {
                if ((int)($row['rank'] ?? -1) === $rank && trim((string)($row['name'] ?? '')) !== '') return (string)$row['name'];
            }
        } catch (Throwable $e) {
            /* the engine's plan could not be read; fall back to the number */
        }
    }
    return $rank <= 0 ? 'Brand Partner' : 'Rank '.$rank;
}

/* Rank choices for filters: the engine's ladder when present, plus any rank in use. */
function member_rank_options(mysqli $db): array
{
    $ranks = [];
    if (function_exists('rank_ladder')) {
        try { foreach (rank_ladder() as $row) $ranks[(int)$row['rank']] = true; } catch (Throwable $e) { /* engine unavailable */ }
    }
    $result = $db->query("SELECT DISTINCT current_rank FROM m_people WHERE account_kind='distributor' ORDER BY current_rank");
    if ($result) foreach ($result->fetch_all(MYSQLI_NUM) as $row) $ranks[(int)$row[0]] = true;
    $ranks[0] = true;
    ksort($ranks);
    $out = [];
    foreach (array_keys($ranks) as $rank) $out[$rank] = member_rank_name($rank);
    return $out;
}

const MEMBER_SELECT = "SELECT p.person_ref,p.legacy_distributor_id member_id,p.display_name,p.canonical_email,p.phone,p.current_rank,
    p.commission_eligible,p.status,p.created_at,
    COALESCE(rel.effective_at,p.created_at) joined_at,
    COALESCE(rel.sponsor_id,'') sponsor_id,COALESCE(pos.parent_id,'') parent_id,COALESCE(pos.leg,'') leg,
    COALESCE(prof.country_code,'') country_code
  FROM m_people p
  LEFT JOIN m_sponsor_relationships rel ON rel.member_id=p.legacy_distributor_id
  LEFT JOIN m_binary_positions pos ON pos.member_id=p.legacy_distributor_id
  LEFT JOIN m_member_profiles prof ON prof.member_id=p.legacy_distributor_id";

/* ---------------------------------------------------------------- find and list */

/*
 * Quick lookup for search boxes (section 4 interface): exact member ID first, then exact
 * email, then ID prefix, name, email or phone. Only Brand Partner accounts are returned.
 */
function member_find(mysqli $db, string $query, int $limit = 50): array
{
    $query = trim($query);
    if ($query === '') return [];
    $limit = max(1, min(500, $limit));
    $prefix = addcslashes($query, '\\%_').'%';
    $like = members_like($query);
    $email = strtolower($query);
    $stmt = $db->prepare(MEMBER_SELECT." WHERE p.account_kind='distributor' AND (
        p.legacy_distributor_id=? OR p.legacy_distributor_id LIKE ? OR p.display_name LIKE ? OR p.canonical_email LIKE ? OR p.phone LIKE ?)
      ORDER BY (p.legacy_distributor_id=?) DESC, (p.canonical_email=?) DESC, p.display_name, p.legacy_distributor_id LIMIT {$limit}");
    $stmt->bind_param('sssssss', $query, $prefix, $like, $like, $like, $query, $email);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

/*
 * Filtered member list. $filters: q, rank, status, country (ISO code or NONE), joined_from,
 * joined_to (Y-m-d, inclusive), active ('' | 'yes' | 'no'). $countryScope limits to those
 * countries when not empty. The active filter uses the compensation engine's activity_status();
 * it is evaluated over at most $activityCap matches and the result says when the cap was hit.
 * Without the engine the active filter is not applied and 'activity_available' is false.
 */
function member_search(mysqli $db, array $filters, int $page = 1, int $perPage = 50, array $countryScope = [], int $activityCap = 3000): array
{
    $where = ["p.account_kind='distributor'"];
    $types = '';
    $values = [];
    $q = trim((string)($filters['q'] ?? ''));
    if ($q !== '') {
        $where[] = '(p.legacy_distributor_id LIKE ? OR p.display_name LIKE ? OR p.canonical_email LIKE ? OR p.phone LIKE ?)';
        $like = members_like($q);
        array_push($values, $like, $like, $like, $like);
        $types .= 'ssss';
    }
    $rank = trim((string)($filters['rank'] ?? ''));
    if ($rank !== '' && ctype_digit($rank)) { $where[] = 'p.current_rank=?'; $values[] = (int)$rank; $types .= 'i'; }
    $status = trim((string)($filters['status'] ?? ''));
    if (in_array($status, MEMBER_STATUSES, true)) { $where[] = 'p.status=?'; $values[] = $status; $types .= 's'; }
    $country = strtoupper(trim((string)($filters['country'] ?? '')));
    if (preg_match('/^[A-Z]{2}$/', $country)) { $where[] = 'prof.country_code=?'; $values[] = $country; $types .= 's'; }
    elseif ($country === 'NONE') { $where[] = "COALESCE(prof.country_code,'')=''"; }
    foreach (['joined_from' => '>=', 'joined_to' => '<'] as $key => $operator) {
        $date = trim((string)($filters[$key] ?? ''));
        $parsed = $date === '' ? false : DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        if (!$parsed || $parsed->format('Y-m-d') !== $date) continue;
        if ($key === 'joined_to') $parsed = $parsed->modify('+1 day');
        $where[] = "COALESCE(rel.effective_at,p.created_at) {$operator} ?";
        $values[] = $parsed->format('Y-m-d 00:00:00');
        $types .= 's';
    }
    $scope = members_clean_countries($countryScope);
    if ($scope) {
        $where[] = 'prof.country_code IN ('.implode(',', array_fill(0, count($scope), '?')).')';
        foreach ($scope as $code) { $values[] = $code; $types .= 's'; }
    }
    $whereSql = ' WHERE '.implode(' AND ', $where);
    $from = " FROM m_people p
      LEFT JOIN m_sponsor_relationships rel ON rel.member_id=p.legacy_distributor_id
      LEFT JOIN m_member_profiles prof ON prof.member_id=p.legacy_distributor_id";
    $perPage = max(10, min(200, $perPage));
    $page = max(1, $page);
    $active = (string)($filters['active'] ?? '');
    $order = ' ORDER BY joined_at DESC, p.legacy_distributor_id';
    $activityAvailable = function_exists('activity_status');

    if (($active === 'yes' || $active === 'no') && $activityAvailable) {
        $cap = max(1, $activityCap);
        $stmt = $db->prepare(MEMBER_SELECT.$whereSql.$order." LIMIT {$cap}");
        network_bind($stmt, $types, $values);
        $stmt->execute();
        $all = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $matched = [];
        foreach ($all as $row) {
            try { $activity = activity_status($db, (string)$row['member_id']); } catch (Throwable $e) { continue; }
            $isActive = !empty($activity['active']);
            if (($active === 'yes') === $isActive) { $row['activity'] = $activity; $matched[] = $row; }
        }
        $total = count($matched);
        $pages = max(1, (int)ceil($total / $perPage));
        $page = min($page, $pages);
        return ['rows' => array_slice($matched, ($page - 1) * $perPage, $perPage), 'total' => $total, 'page' => $page,
            'pages' => $pages, 'per_page' => $perPage, 'capped' => count($all) >= $cap, 'activity_available' => true, 'activity_applied' => true];
    }

    $count = $db->prepare('SELECT COUNT(*)'.$from.$whereSql);
    network_bind($count, $types, $values);
    $count->execute();
    $total = (int)$count->get_result()->fetch_row()[0];
    $pages = max(1, (int)ceil($total / $perPage));
    $page = min($page, $pages);
    $offset = ($page - 1) * $perPage;
    $stmt = $db->prepare(MEMBER_SELECT.$whereSql.$order." LIMIT {$perPage} OFFSET {$offset}");
    network_bind($stmt, $types, $values);
    $stmt->execute();
    return ['rows' => $stmt->get_result()->fetch_all(MYSQLI_ASSOC), 'total' => $total, 'page' => $page, 'pages' => $pages,
        'per_page' => $perPage, 'capped' => false, 'activity_available' => $activityAvailable, 'activity_applied' => false];
}

function member_get(mysqli $db, string $memberId): ?array
{
    $memberId = trim($memberId);
    if ($memberId === '') return null;
    $stmt = $db->prepare("SELECT p.*,p.legacy_distributor_id member_id,
        COALESCE(rel.effective_at,p.created_at) joined_at,COALESCE(rel.sponsor_id,'') sponsor_id,
        COALESCE(pos.parent_id,'') parent_id,COALESCE(pos.leg,'') leg,
        prof.date_of_birth,COALESCE(prof.address_line1,'') address_line1,COALESCE(prof.address_line2,'') address_line2,
        COALESCE(prof.city,'') city,COALESCE(prof.state,'') state,COALESCE(prof.postal_code,'') postal_code,
        COALESCE(prof.country_code,'') country_code,COALESCE(prof.nominee_name,'') nominee_name,
        COALESCE(prof.nominee_relationship,'') nominee_relationship,COALESCE(prof.status_reason,'') status_reason,
        COALESCE(prof.status_changed_by,'') status_changed_by,prof.status_changed_at,
        COALESCE(sp.display_name,'') sponsor_name,COALESCE(pp.display_name,'') parent_name
      FROM m_people p
      LEFT JOIN m_sponsor_relationships rel ON rel.member_id=p.legacy_distributor_id
      LEFT JOIN m_binary_positions pos ON pos.member_id=p.legacy_distributor_id
      LEFT JOIN m_member_profiles prof ON prof.member_id=p.legacy_distributor_id
      LEFT JOIN m_people sp ON sp.legacy_distributor_id=rel.sponsor_id
      LEFT JOIN m_people pp ON pp.legacy_distributor_id=pos.parent_id
      WHERE p.legacy_distributor_id=? AND p.account_kind='distributor' LIMIT 1");
    $stmt->bind_param('s', $memberId);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc() ?: null;
}

function members_clean_countries(array $codes): array
{
    $out = [];
    foreach ($codes as $code) {
        $code = strtoupper(trim((string)$code));
        if (preg_match('/^[A-Z]{2}$/', $code)) $out[$code] = $code;
    }
    return array_values($out);
}

/* Country scope: an empty scope sees everyone; a scoped operator sees members whose profile
   country is in scope. Members with no country recorded are visible only to unscoped operators. */
function member_visible(array $member, array $countryScope): bool
{
    $scope = members_clean_countries($countryScope);
    if (!$scope) return true;
    $country = strtoupper((string)($member['country_code'] ?? ''));
    return $country !== '' && in_array($country, $scope, true);
}

function members_valid_country(mysqli $db, string $code): bool
{
    if ($code === '') return true;
    if (!preg_match('/^[A-Z]{2}$/', $code)) return false;
    $stmt = $db->prepare('SELECT 1 FROM m_countries WHERE country_code=? LIMIT 1');
    if (!$stmt) return false;
    $stmt->bind_param('s', $code);
    $stmt->execute();
    return (bool)$stmt->get_result()->fetch_row();
}

/* ---------------------------------------------------------------- profile and status */

/* Edit a Brand Partner's profile. Returns [ok, message]. */
function member_profile_save(mysqli $db, string $memberId, array $input, string $operator, string $reason): array
{
    $member = member_get($db, $memberId);
    if (!$member) return [false, 'Brand Partner not found.'];
    if (strlen(trim($reason)) < 3) return [false, 'A reason is required for every profile change.'];
    $name = substr(trim((string)($input['display_name'] ?? $member['display_name'])), 0, 190);
    $email = strtolower(trim((string)($input['canonical_email'] ?? $member['canonical_email'])));
    $phone = trim((string)($input['phone'] ?? $member['phone']));
    $dob = trim((string)($input['date_of_birth'] ?? (string)$member['date_of_birth']));
    $profile = [];
    foreach (['address_line1' => 190, 'address_line2' => 190, 'city' => 120, 'state' => 120, 'postal_code' => 32,
              'nominee_name' => 190, 'nominee_relationship' => 80] as $field => $max) {
        $profile[$field] = substr(trim((string)($input[$field] ?? $member[$field])), 0, $max);
    }
    $country = strtoupper(trim((string)($input['country_code'] ?? $member['country_code'])));
    if ($name === '') return [false, 'Name is required.'];
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) return [false, 'Enter a valid email address.'];
    if ($phone !== '' && !preg_match('/^[0-9 +().-]{5,60}$/', $phone)) return [false, 'Phone may contain digits, spaces and + ( ) . - only.'];
    if ($dob !== '') {
        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $dob);
        if (!$parsed || $parsed->format('Y-m-d') !== $dob || $parsed > new DateTimeImmutable('today')) return [false, 'Date of birth must be a past date (YYYY-MM-DD).'];
    }
    if (!members_valid_country($db, $country)) return [false, 'Choose a country from Countries & rates.'];
    if ($email !== strtolower((string)$member['canonical_email']) && (string)$member['status'] === 'active') {
        $dup = $db->prepare("SELECT 1 FROM m_people WHERE account_kind='distributor' AND canonical_email=? AND status='active' AND legacy_distributor_id<>? LIMIT 1");
        $dup->bind_param('ss', $email, $memberId);
        $dup->execute();
        if ($dup->get_result()->fetch_row()) return [false, 'Another active Brand Partner already uses that email.'];
    }
    $before = ['display_name' => $member['display_name'], 'canonical_email' => $member['canonical_email'], 'phone' => $member['phone'],
        'date_of_birth' => (string)$member['date_of_birth'], 'country_code' => $member['country_code']];
    foreach ($profile as $field => $_) $before[$field] = (string)$member[$field];
    $after = ['display_name' => $name, 'canonical_email' => $email, 'phone' => $phone, 'date_of_birth' => $dob, 'country_code' => $country] + $profile;
    $changes = [];
    foreach ($after as $field => $value) {
        if ((string)$before[$field] !== (string)$value) $changes[$field] = ['from' => (string)$before[$field], 'to' => (string)$value];
    }
    if (!$changes) return [true, 'No changes to save.'];
    $db->begin_transaction();
    try {
        $emailHash = hash('sha256', $email);
        $person = $db->prepare("UPDATE m_people SET display_name=?,canonical_email=?,email_sha256=?,phone=? WHERE legacy_distributor_id=? AND account_kind='distributor'");
        $person->bind_param('sssss', $name, $email, $emailHash, $phone, $memberId);
        if (!$person->execute()) throw new RuntimeException('Could not update the Brand Partner.');
        $dobValue = $dob === '' ? null : $dob;
        $save = $db->prepare('INSERT INTO m_member_profiles
            (member_id,date_of_birth,address_line1,address_line2,city,state,postal_code,country_code,nominee_name,nominee_relationship,updated_by)
          VALUES (?,?,?,?,?,?,?,?,?,?,?)
          ON DUPLICATE KEY UPDATE date_of_birth=VALUES(date_of_birth),address_line1=VALUES(address_line1),address_line2=VALUES(address_line2),
            city=VALUES(city),state=VALUES(state),postal_code=VALUES(postal_code),country_code=VALUES(country_code),
            nominee_name=VALUES(nominee_name),nominee_relationship=VALUES(nominee_relationship),updated_by=VALUES(updated_by)');
        $save->bind_param('sssssssssss', $memberId, $dobValue, $profile['address_line1'], $profile['address_line2'], $profile['city'],
            $profile['state'], $profile['postal_code'], $country, $profile['nominee_name'], $profile['nominee_relationship'], $operator);
        if (!$save->execute()) throw new RuntimeException('Could not save the profile.');
        members_audit($db, 'member', $memberId, 'profile_updated', $changes, $reason, $operator);
        $db->commit();
    } catch (Throwable $e) {
        $db->rollback();
        return [false, $e->getMessage()];
    }
    /* the old address is told its account email changed, so a change the partner did not ask for is noticed at once */
    $oldEmail = strtolower(trim((string)$member['canonical_email']));
    if (isset($changes['canonical_email']) && filter_var($oldEmail, FILTER_VALIDATE_EMAIL) && function_exists('mail_enqueue') && function_exists('email_render')) {
        $masked = function_exists('email_mask') ? email_mask((string)$email) : 'a new address';
        [$subject, $html] = member_email_changed_email((string)$member['display_name'], $memberId, $masked, time());
        @mail_enqueue($oldEmail, (string)$member['display_name'], 'business_claim', $subject, $html, 'member-email-changed:'.$memberId.':'.hash('sha256', $oldEmail.'>'.$email));
    }
    return [true, 'Profile saved ('.count($changes).' field'.(count($changes) === 1 ? '' : 's').' changed).'];
}

/* Returns the account email change subject and HTML from member details. */
function member_email_changed_email(string $displayName, string $memberId, string $masked, int $changedAt): array
{
    $html = email_render([
        'heading' => 'Your account email was changed',
        'preheader' => 'If this was not you, reply right away.',
        'greeting' => email_first_name($displayName),
        'blocks' => [
            eui_p('Our team changed the email address on your Upward account (member '.email_mono($memberId, false).') to '.esc($masked).' on '.esc(email_date($changedAt)).'. Sign-in links now go to the new address.'),
            eui_p('If you asked for this change, there is nothing to do. If you did not, reply to this email right away and our team will help you secure the account.'),
        ],
        'signoff' => true,
    ]);
    return ['The email on your Upward account was changed', $html];
}

/* Change the status inside the caller's transaction. Never deletes anything: the person, their
   team placement, orders and earnings history stay. Inactive and terminated accounts cannot
   sign in to the Business Center and are not commission eligible. */
function member_status_apply(mysqli $db, string $memberId, string $status, string $reason, string $operator, array $extraAudit = []): array
{
    $stmt = $db->prepare("SELECT status,commission_eligible,canonical_email FROM m_people WHERE legacy_distributor_id=? AND account_kind='distributor' LIMIT 1 FOR UPDATE");
    $stmt->bind_param('s', $memberId);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    if (!$row) throw new RuntimeException('Brand Partner not found.');
    if ((string)$row['status'] === $status) throw new RuntimeException('The account is already '.$status.'.');
    if ($status === 'active') {
        $dup = $db->prepare("SELECT legacy_distributor_id FROM m_people WHERE account_kind='distributor' AND canonical_email=? AND status='active' AND legacy_distributor_id<>? LIMIT 1");
        $email = (string)$row['canonical_email'];
        $dup->bind_param('ss', $email, $memberId);
        $dup->execute();
        $other = $dup->get_result()->fetch_row();
        if ($other) throw new RuntimeException('Another active Brand Partner ('.$other[0].') uses this email; change one of the emails first.');
    }
    $eligible = $status === 'active' ? 1 : 0;
    $up = $db->prepare("UPDATE m_people SET status=?,commission_eligible=? WHERE legacy_distributor_id=? AND account_kind='distributor'");
    $up->bind_param('sis', $status, $eligible, $memberId);
    if (!$up->execute()) throw new RuntimeException('Could not change the status.');
    $reasonText = substr(trim($reason), 0, 255);
    $profile = $db->prepare('INSERT INTO m_member_profiles (member_id,status_reason,status_changed_by,status_changed_at,updated_by) VALUES (?,?,?,NOW(),?)
        ON DUPLICATE KEY UPDATE status_reason=VALUES(status_reason),status_changed_by=VALUES(status_changed_by),status_changed_at=NOW(),updated_by=VALUES(updated_by)');
    $profile->bind_param('ssss', $memberId, $reasonText, $operator, $operator);
    if (!$profile->execute()) throw new RuntimeException('Could not record the status reason.');
    members_audit($db, 'member', $memberId, 'status_'.$status, [
        'status' => ['from' => (string)$row['status'], 'to' => $status],
        'commission_eligible' => ['from' => (int)$row['commission_eligible'], 'to' => $eligible],
    ] + $extraAudit, $reason, $operator);
    return ['from' => (string)$row['status'], 'to' => $status];
}

/* Activate or deactivate directly (one operator, reason required). Terminating, or bringing
   back a terminated account, needs two people: use member_change_request($db,$id,'status',...). */
function member_set_status(mysqli $db, string $memberId, string $status, string $reason, string $operator): array
{
    if (!in_array($status, MEMBER_STATUSES, true)) return [false, 'Choose active, inactive or terminated.'];
    if (strlen(trim($reason)) < 5) return [false, 'Give a reason (at least 5 characters).'];
    $member = member_get($db, $memberId);
    if (!$member) return [false, 'Brand Partner not found.'];
    if ($status === 'terminated' || (string)$member['status'] === 'terminated') {
        return [false, 'Terminating an account, or reinstating a terminated one, needs approval by a second operator. Request it instead.'];
    }
    $db->begin_transaction();
    try {
        member_status_apply($db, $memberId, $status, $reason, $operator);
        $db->commit();
    } catch (Throwable $e) {
        $db->rollback();
        return [false, $e->getMessage()];
    }
    $label = ['active' => 'activated', 'inactive' => 'deactivated'][$status];
    return [true, 'Brand Partner '.$memberId.' '.$label.'.'];
}

/* ---------------------------------------------------------------- two-person changes */

/* Validates a change against the member as they are now. Returns the normalised target
   ['to_sponsor_id','to_parent_id','to_leg','to_status'] or throws. */
function member_change_validate(mysqli $db, array $member, string $type, array $to, bool $lock = false): array
{
    $memberId = (string)$member['member_id'];
    $target = ['to_sponsor_id' => '', 'to_parent_id' => '', 'to_leg' => '', 'to_status' => ''];
    if ($type === 'sponsor') {
        $sponsor = trim((string)($to['to_sponsor_id'] ?? ''));
        if ($sponsor === '') throw new RuntimeException('Choose the new sponsor.');
        if ($sponsor === $memberId) throw new RuntimeException('A Brand Partner cannot sponsor themselves.');
        if ($sponsor === (string)$member['sponsor_id']) throw new RuntimeException('That is already the sponsor.');
        if (!network_is_active_partner($db, $sponsor, $lock)) throw new RuntimeException('The new sponsor must be an active Brand Partner.');
        if (network_is_descendant($db, 'sponsor', $sponsor, $memberId)) throw new RuntimeException('The new sponsor is in this Brand Partner\'s own team; that would create a loop.');
        $target['to_sponsor_id'] = $sponsor;
        return $target;
    }
    if ($type === 'placement') {
        $parent = trim((string)($to['to_parent_id'] ?? ''));
        $leg = strtoupper(trim((string)($to['to_leg'] ?? '')));
        if ($parent === '' || !in_array($leg, ['L', 'R'], true)) throw new RuntimeException('Choose the new placement parent and leg.');
        if ($parent === $memberId) throw new RuntimeException('A Brand Partner cannot be placed under themselves.');
        if ($parent === (string)$member['parent_id'] && $leg === (string)$member['leg']) throw new RuntimeException('That is already the placement.');
        if (!network_is_active_partner($db, $parent, $lock)) throw new RuntimeException('The new placement parent must be an active Brand Partner.');
        if (network_is_descendant($db, 'binary', $parent, $memberId)) throw new RuntimeException('The new parent is inside this Brand Partner\'s own binary team; that would create a loop.');
        $slot = $db->prepare("SELECT member_id FROM m_binary_positions WHERE parent_id=? AND leg=? AND position_status='active' AND member_id<>? LIMIT 1".($lock ? ' FOR UPDATE' : ''));
        $slot->bind_param('sss', $parent, $leg, $memberId);
        $slot->execute();
        $occupant = $slot->get_result()->fetch_row();
        if ($occupant) throw new RuntimeException('That leg is already taken by '.$occupant[0].'. Use automatic placement to find the outermost open slot.');
        $target['to_parent_id'] = $parent;
        $target['to_leg'] = $leg;
        return $target;
    }
    if ($type === 'status') {
        $status = trim((string)($to['to_status'] ?? ''));
        if (!in_array($status, MEMBER_STATUSES, true)) throw new RuntimeException('Choose active, inactive or terminated.');
        if ($status === (string)$member['status']) throw new RuntimeException('The account is already '.$status.'.');
        if ($status !== 'terminated' && (string)$member['status'] !== 'terminated') throw new RuntimeException('Activate or deactivate directly; two-person approval is for terminations and reinstatements.');
        $target['to_status'] = $status;
        return $target;
    }
    throw new RuntimeException('Unknown change type.');
}

/* Step one of two: a named operator records a change. For a placement, $to may carry
   'auto_under' (a Brand Partner) and 'auto_leg' ('auto'|'L'|'R') instead of parent and leg:
   the outermost open slot is found now and shown to the approver. Returns [ok, ref|message]. */
function member_change_request(mysqli $db, string $memberId, string $type, array $to, string $reason, string $operator): array
{
    try {
        if (!members_named_operator($operator)) throw new RuntimeException('Two-person changes need named operators. Set up Admin users first.');
        if (!in_array($type, MEMBER_CHANGE_TYPES, true)) throw new RuntimeException('Unknown change type.');
        if (strlen(trim($reason)) < 5) throw new RuntimeException('Give a reason (at least 5 characters).');
        $member = member_get($db, $memberId);
        if (!$member) throw new RuntimeException('Brand Partner not found.');
        if ($type === 'placement' && trim((string)($to['auto_under'] ?? '')) !== '') {
            $under = trim((string)$to['auto_under']);
            if ($under === $memberId || network_is_descendant($db, 'binary', $under, $memberId)) throw new RuntimeException('Automatic placement must start outside this Brand Partner\'s own binary team.');
            [$to['to_parent_id'], $to['to_leg']] = network_auto_place($db, $under, (string)($to['auto_leg'] ?? 'auto'));
        }
        $target = member_change_validate($db, $member, $type, $to);
        $ref = 'MCR-'.strtoupper(bin2hex(random_bytes(6)));
        $reasonText = substr(trim($reason), 0, 500);
        $fromSponsor = (string)$member['sponsor_id'];
        $fromParent = (string)$member['parent_id'];
        $fromLeg = (string)$member['leg'];
        $fromStatus = (string)$member['status'];
        $db->begin_transaction();
        try {
            $stmt = $db->prepare("INSERT INTO m_member_change_requests
                (request_ref,member_id,change_type,from_sponsor_id,from_parent_id,from_leg,from_status,to_sponsor_id,to_parent_id,to_leg,to_status,reason,status,requested_by)
              VALUES (?,?,?,?,?,?,?,?,?,?,?,?,'pending',?)");
            $stmt->bind_param('sssssssssssss', $ref, $memberId, $type, $fromSponsor, $fromParent, $fromLeg, $fromStatus,
                $target['to_sponsor_id'], $target['to_parent_id'], $target['to_leg'], $target['to_status'], $reasonText, $operator);
            if (!$stmt->execute()) {
                if ($db->errno === 1062) throw new RuntimeException('A '.$type.' change for this Brand Partner is already waiting for approval.');
                throw new RuntimeException('Could not record the change request.');
            }
            members_audit($db, 'member', $memberId, $type.'_change_requested', ['request_ref' => $ref,
                'from' => ['sponsor_id' => $fromSponsor, 'parent_id' => $fromParent, 'leg' => $fromLeg, 'status' => $fromStatus], 'to' => $target], $reason, $operator);
            $db->commit();
        } catch (Throwable $e) {
            $db->rollback();
            throw $e;
        }
        return [true, $ref];
    } catch (Throwable $e) {
        return [false, $e->getMessage()];
    }
}

function member_change_get(mysqli $db, string $ref): ?array
{
    $stmt = $db->prepare('SELECT * FROM m_member_change_requests WHERE request_ref=? LIMIT 1');
    $stmt->bind_param('s', $ref);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc() ?: null;
}

function member_change_list(mysqli $db, string $status = 'pending', string $memberId = '', int $limit = 100): array
{
    $limit = max(1, min(500, $limit));
    $where = [];
    $types = '';
    $values = [];
    if ($status !== '') { $where[] = 'status=?'; $types .= 's'; $values[] = $status; }
    if ($memberId !== '') { $where[] = 'member_id=?'; $types .= 's'; $values[] = $memberId; }
    $sql = 'SELECT * FROM m_member_change_requests'.($where ? ' WHERE '.implode(' AND ', $where) : '')." ORDER BY id DESC LIMIT {$limit}";
    $stmt = $db->prepare($sql);
    network_bind($stmt, $types, $values);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

function member_change_summary(array $request): string
{
    switch ((string)$request['change_type']) {
        case 'sponsor':
            return 'Sponsor '.($request['from_sponsor_id'] ?: 'none').' → '.$request['to_sponsor_id'];
        case 'placement':
            return 'Placement '.($request['from_parent_id'] ? $request['from_parent_id'].' ('.$request['from_leg'].')' : 'none')
                .' → '.$request['to_parent_id'].' ('.$request['to_leg'].')';
        default:
            return 'Status '.$request['from_status'].' → '.$request['to_status'];
    }
}

/*
 * Step two. $decision: 'approve' or 'reject' by a DIFFERENT named operator, or 'cancel' by the
 * operator who asked. Approving applies the change in one transaction: tree moves hold the tree
 * lock, rebuild both closure tables for the whole moved team and verify them before commit.
 */
function member_change_decide(mysqli $db, string $ref, string $decision, string $operator, string $note = ''): array
{
    if (!in_array($decision, ['approve', 'reject', 'cancel'], true)) return [false, 'Unknown decision.'];
    if (!members_named_operator($operator)) return [false, 'Two-person rule: a named operator must decide member changes.'];
    $request = member_change_get($db, $ref);
    if (!$request) return [false, 'Change request not found.'];
    $tree = in_array($request['change_type'], ['sponsor', 'placement'], true) && $decision === 'approve';
    if ($tree && !network_tree_lock($db)) return [false, 'The team tree is busy with another change. Please try again.'];
    try {
        $db->begin_transaction();
        try {
            $stmt = $db->prepare('SELECT * FROM m_member_change_requests WHERE request_ref=? LIMIT 1 FOR UPDATE');
            $stmt->bind_param('s', $ref);
            $stmt->execute();
            $request = $stmt->get_result()->fetch_assoc();
            if (!$request) throw new RuntimeException('Change request not found.');
            if ((string)$request['status'] !== 'pending') throw new RuntimeException('This request was already decided ('.us_label((string)$request['status']).').');
            $isRequester = hash_equals((string)$request['requested_by'], $operator);
            if ($decision === 'cancel' && !$isRequester) throw new RuntimeException('Only the operator who asked can withdraw a request; reject it instead.');
            if ($decision !== 'cancel' && $isRequester) throw new RuntimeException('Two-person rule: a different operator must approve or reject this change.');
            $noteText = substr(trim($note), 0, 500);
            $memberId = (string)$request['member_id'];
            $id = (int)$request['id'];
            $type = (string)$request['change_type'];
            if ($decision !== 'approve') {
                if ($decision === 'reject' && strlen($noteText) < 3) throw new RuntimeException('Say why the change is rejected.');
                $final = $decision === 'reject' ? 'rejected' : 'cancelled';
                $up = $db->prepare('UPDATE m_member_change_requests SET status=?,decided_by=?,decision_note=?,decided_at=NOW() WHERE id=?');
                $up->bind_param('sssi', $final, $operator, $noteText, $id);
                if (!$up->execute()) throw new RuntimeException('Could not record the decision.');
                members_audit($db, 'member', $memberId, $type.'_change_'.$final, ['request_ref' => $ref], $noteText, $operator);
                $db->commit();
                return [true, 'Change '.$ref.' '.us_label($final).'.'];
            }
            $lockMember = $db->prepare('SELECT 1 FROM m_people WHERE legacy_distributor_id=? FOR UPDATE');
            $lockMember->bind_param('s', $memberId);
            $lockMember->execute();
            $lockMember->get_result();
            $current = member_get($db, $memberId);
            if (!$current) throw new RuntimeException('Brand Partner not found.');
            $expectedFrom = ['sponsor' => [(string)$request['from_sponsor_id']], 'placement' => [(string)$request['from_parent_id'], (string)$request['from_leg']],
                'status' => [(string)$request['from_status']]][$type] ?? null;
            $actualFrom = ['sponsor' => [(string)$current['sponsor_id']], 'placement' => [(string)$current['parent_id'], (string)$current['leg']],
                'status' => [(string)$current['status']]][$type] ?? null;
            if ($expectedFrom === null || $expectedFrom !== $actualFrom) throw new RuntimeException('The Brand Partner changed since this request was made. Reject it and request again.');
            $target = member_change_validate($db, $current, $type, $request, true);
            if ($type === 'sponsor') {
                $result = network_move_sponsor($db, $memberId, $target['to_sponsor_id'], $ref);
                $message = $result['members_moved'].' Brand Partner(s) moved; '.$result['paths_removed'].' old sponsor paths replaced by '.$result['paths_added'].'.';
            } elseif ($type === 'placement') {
                $result = network_move_placement($db, $memberId, $target['to_parent_id'], $target['to_leg'], $ref);
                $message = $result['members_moved'].' Brand Partner(s) moved; '.$result['paths_removed'].' old placement paths replaced by '.$result['paths_added'].'.';
            } else {
                $result = member_status_apply($db, $memberId, $target['to_status'], (string)$request['reason'], $operator,
                    ['request_ref' => $ref, 'requested_by' => (string)$request['requested_by']]);
                $message = 'Status changed from '.$result['from'].' to '.$result['to'].'.';
            }
            $resultJson = json_encode($result, JSON_UNESCAPED_SLASHES);
            $up = $db->prepare("UPDATE m_member_change_requests SET status='applied',decided_by=?,decision_note=?,decided_at=NOW(),result_json=? WHERE id=?");
            $up->bind_param('sssi', $operator, $noteText, $resultJson, $id);
            if (!$up->execute()) throw new RuntimeException('Could not record the approval.');
            members_audit($db, 'member', $memberId, $type.'_change_applied', ['request_ref' => $ref, 'requested_by' => $request['requested_by'],
                'summary' => member_change_summary($request), 'result' => $result], (string)$request['reason'], $operator);
            $db->commit();
            return [true, 'Change '.$ref.' approved and applied. '.$message];
        } catch (Throwable $e) {
            $db->rollback();
            return [false, $e->getMessage()];
        }
    } finally {
        if ($tree) network_tree_unlock($db);
    }
}

/* ---------------------------------------------------------------- genealogy */

function member_binary_children(mysqli $db, string $memberId): array
{
    $out = ['L' => null, 'R' => null];
    $stmt = $db->prepare("SELECT pos.member_id,pos.leg,COALESCE(p.display_name,'') display_name,COALESCE(p.current_rank,0) current_rank,
        COALESCE(p.status,'') status,COALESCE(prof.country_code,'') country_code
      FROM m_binary_positions pos LEFT JOIN m_people p ON p.legacy_distributor_id=pos.member_id
      LEFT JOIN m_member_profiles prof ON prof.member_id=pos.member_id
      WHERE pos.parent_id=? AND pos.position_status='active' ORDER BY pos.id");
    $stmt->bind_param('s', $memberId);
    $stmt->execute();
    foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $row) {
        $leg = (string)$row['leg'];
        if (!array_key_exists($leg, $out) || $out[$leg] !== null) continue;
        $out[$leg] = $row;
    }
    return $out;
}

function member_sponsored(mysqli $db, string $memberId, int $limit = 500): array
{
    $limit = max(1, min(5000, $limit));
    $stmt = $db->prepare("SELECT rel.member_id,COALESCE(p.display_name,'') display_name,COALESCE(p.current_rank,0) current_rank,
        COALESCE(p.status,'') status,COALESCE(prof.country_code,'') country_code,COALESCE(rel.effective_at,p.created_at) joined_at
      FROM m_sponsor_relationships rel LEFT JOIN m_people p ON p.legacy_distributor_id=rel.member_id
      LEFT JOIN m_member_profiles prof ON prof.member_id=rel.member_id
      WHERE rel.sponsor_id=? ORDER BY joined_at, rel.member_id LIMIT {$limit}");
    $stmt->bind_param('s', $memberId);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

/* Upline path (nearest first) in the sponsor or binary tree. */
function member_upline(mysqli $db, string $tree, string $memberId, int $limit = 50): array
{
    $table = network_closure_table($tree);
    $limit = max(1, min(500, $limit));
    $stmt = $db->prepare("SELECT c.ancestor_id member_id,MIN(c.depth) depth,COALESCE(MAX(p.display_name),'') display_name FROM {$table} c
      LEFT JOIN m_people p ON p.legacy_distributor_id=c.ancestor_id WHERE c.member_id=? GROUP BY c.ancestor_id ORDER BY depth LIMIT {$limit}");
    $stmt->bind_param('s', $memberId);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

/* Team size by depth below a member in one tree: [depth => count]. */
function member_depth_counts(mysqli $db, string $tree, string $memberId, int $maxDepth = 20): array
{
    $table = network_closure_table($tree);
    $stmt = $db->prepare("SELECT depth,COUNT(DISTINCT member_id) n FROM {$table} WHERE ancestor_id=? AND depth<=? GROUP BY depth ORDER BY depth");
    $stmt->bind_param('si', $memberId, $maxDepth);
    $stmt->execute();
    $out = [];
    foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $row) $out[(int)$row['depth']] = (int)$row['n'];
    return $out;
}

/*
 * Per-node numbers for the genealogy viewer: team size on each binary leg, personally
 * sponsored count, sponsor team size, and volume recorded by the compensation engine
 * (m_volume_events, reversals included) over the last $days days: personal, left and right points.
 */
function member_node_stats(mysqli $db, array $memberIds, int $days = 28): array
{
    $memberIds = array_values(array_unique(array_filter(array_map('strval', $memberIds), static fn($id) => $id !== '')));
    $out = [];
    foreach ($memberIds as $id) $out[$id] = ['left_count' => 0, 'right_count' => 0, 'sponsored' => 0, 'team' => 0, 'personal_pv' => 0.0, 'left_pv' => 0.0, 'right_pv' => 0.0];
    if (!$memberIds) return $out;
    $marks = implode(',', array_fill(0, count($memberIds), '?'));
    $types = str_repeat('s', count($memberIds));
    $stmt = $db->prepare("SELECT ancestor_id,COUNT(DISTINCT CASE WHEN leg='L' THEN member_id END) l,COUNT(DISTINCT CASE WHEN leg='R' THEN member_id END) r
      FROM m_binary_closure WHERE ancestor_id IN ({$marks}) GROUP BY ancestor_id");
    network_bind($stmt, $types, $memberIds);
    $stmt->execute();
    foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $row) { $out[$row['ancestor_id']]['left_count'] = (int)$row['l']; $out[$row['ancestor_id']]['right_count'] = (int)$row['r']; }
    $stmt = $db->prepare("SELECT sponsor_id,COUNT(*) n FROM m_sponsor_relationships WHERE sponsor_id IN ({$marks}) GROUP BY sponsor_id");
    network_bind($stmt, $types, $memberIds);
    $stmt->execute();
    foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $row) $out[$row['sponsor_id']]['sponsored'] = (int)$row['n'];
    $stmt = $db->prepare("SELECT ancestor_id,COUNT(DISTINCT member_id) n FROM m_sponsor_closure WHERE ancestor_id IN ({$marks}) GROUP BY ancestor_id");
    network_bind($stmt, $types, $memberIds);
    $stmt->execute();
    foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $row) $out[$row['ancestor_id']]['team'] = (int)$row['n'];
    $since = date('Y-m-d H:i:s', time() - max(1, $days) * 86400);
    $stmt = $db->prepare("SELECT participant_id,
        COALESCE(SUM(CASE WHEN volume_type='personal' THEN bv ELSE 0 END),0) personal_pv,
        COALESCE(SUM(CASE WHEN volume_type='binary' AND leg='L' THEN bv ELSE 0 END),0) left_pv,
        COALESCE(SUM(CASE WHEN volume_type='binary' AND leg='R' THEN bv ELSE 0 END),0) right_pv
      FROM m_volume_events WHERE participant_id IN ({$marks}) AND occurred_at>=? GROUP BY participant_id");
    network_bind($stmt, $types.'s', array_merge($memberIds, [$since]));
    $stmt->execute();
    foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $row) {
        $out[$row['participant_id']]['personal_pv'] = (float)$row['personal_pv'];
        $out[$row['participant_id']]['left_pv'] = (float)$row['left_pv'];
        $out[$row['participant_id']]['right_pv'] = (float)$row['right_pv'];
    }
    return $out;
}

/* Binary tree rooted at $root, $levels deep, as nested arrays for the viewer. */
function member_binary_tree(mysqli $db, string $root, int $levels = 3): array
{
    $levels = max(1, min(5, $levels));
    $person = member_get($db, $root);
    $node = ['member_id' => $root, 'display_name' => (string)($person['display_name'] ?? ''), 'current_rank' => (int)($person['current_rank'] ?? 0),
        'status' => (string)($person['status'] ?? ''), 'country_code' => (string)($person['country_code'] ?? ''), 'children' => ['L' => null, 'R' => null]];
    if ($levels > 1) {
        foreach (member_binary_children($db, $root) as $leg => $child) {
            if ($child) $node['children'][$leg] = member_binary_tree($db, (string)$child['member_id'], $levels - 1);
        }
    }
    return $node;
}

function member_tree_ids(array $node): array
{
    $ids = [(string)$node['member_id']];
    foreach ($node['children'] as $child) if ($child) $ids = array_merge($ids, member_tree_ids($child));
    return $ids;
}

/* Brand Partners with no sponsor: the starting points of the sponsor tree. */
function member_roots(mysqli $db, int $limit = 50): array
{
    $limit = max(1, min(500, $limit));
    $result = $db->query("SELECT p.legacy_distributor_id member_id,p.display_name,p.status FROM m_people p
      LEFT JOIN m_sponsor_relationships rel ON rel.member_id=p.legacy_distributor_id
      WHERE p.account_kind='distributor' AND COALESCE(rel.sponsor_id,'')='' ORDER BY p.id LIMIT {$limit}");
    return $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
}

/* ---------------------------------------------------------------- detail panels */

function member_orders(mysqli $db, array $member, int $limit = 50): array
{
    $limit = max(1, min(500, $limit));
    $personRef = (string)$member['person_ref'];
    $memberId = (string)$member['member_id'];
    $stmt = $db->prepare("SELECT ref,total,currency,status,payment_status,price_channel,country_code,commissionable_bv,created_at,
        CASE WHEN user_id=? OR (purchaser_person_ref=? AND purchaser_person_ref<>'') THEN 'own' ELSE 'customer' END relation
      FROM m_orders WHERE (user_id=? AND user_id<>'') OR (purchaser_person_ref=? AND purchaser_person_ref<>'') OR (compensation_sponsor_id=? AND compensation_sponsor_id<>'')
      ORDER BY id DESC LIMIT {$limit}");
    $stmt->bind_param('sssss', $memberId, $personRef, $memberId, $personRef, $memberId);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

function member_earnings(mysqli $db, string $memberId, int $limit = 25): array
{
    $limit = max(1, min(500, $limit));
    $stmt = $db->prepare('SELECT * FROM m_compensation_balances WHERE participant_id=? LIMIT 1');
    $stmt->bind_param('s', $memberId);
    $stmt->execute();
    $balance = $stmt->get_result()->fetch_assoc() ?: null;
    $stmt = $db->prepare("SELECT entry_ref,period_ref,event_type,amount,available_delta,held_delta,occurred_at FROM m_compensation_ledger WHERE participant_id=? ORDER BY id DESC LIMIT {$limit}");
    $stmt->bind_param('s', $memberId);
    $stmt->execute();
    $ledger = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $statement = null;
    if (function_exists('compensation_member_statement')) {
        try { $statement = compensation_member_statement($db, $memberId, 12); } catch (Throwable $e) { $statement = null; }
    }
    return ['balance' => $balance, 'ledger' => $ledger, 'statement' => $statement];
}

function member_rank_history(mysqli $db, string $memberId): array
{
    $stmt = $db->prepare('SELECT rank_event_ref,previous_rank,achieved_rank,status,achieved_at FROM m_rank_events WHERE participant_id=? ORDER BY achieved_at DESC, id DESC LIMIT 100');
    $stmt->bind_param('s', $memberId);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

/* KYC, tickets, activity and rank come from other packages; each returns null when that
   package is not installed so the page can say so. */
function member_kyc(mysqli $db, array $member): ?string
{
    if (!function_exists('kyc_status')) return null;
    try { return (string)kyc_status($db, (string)$member['person_ref']); } catch (Throwable $e) { return null; }
}

function member_tickets(mysqli $db, array $member, int $limit = 20): ?array
{
    if (!function_exists('support_tickets_for_person')) return null;
    try { return support_tickets_for_person($db, (string)$member['person_ref'], $limit); } catch (Throwable $e) { return null; }
}

function member_activity(mysqli $db, string $memberId): ?array
{
    if (!function_exists('activity_status')) return null;
    try { return activity_status($db, $memberId); } catch (Throwable $e) { return null; }
}

function member_rank_status(mysqli $db, string $memberId): ?array
{
    if (!function_exists('rank_status')) return null;
    try { return rank_status($db, $memberId); } catch (Throwable $e) { return null; }
}

/* Everything the partner's own Business Center dashboard shows, read-only, for "view as". */
function member_backoffice_snapshot(mysqli $db, array $member): array
{
    $memberId = (string)$member['member_id'];
    $one = static function (string $sql) use ($db, $memberId): ?array {
        $stmt = $db->prepare($sql);
        if (!$stmt) return null;
        $stmt->bind_param('s', $memberId);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc() ?: null;
    };
    $rows = static function (string $sql) use ($db, $memberId): array {
        $stmt = $db->prepare($sql);
        if (!$stmt) return [];
        $stmt->bind_param('s', $memberId);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    };
    return [
        'balance' => $one('SELECT held,available,reserved,lifetime_earned,lifetime_reversed,lifetime_paid FROM m_compensation_balances WHERE participant_id=? LIMIT 1')
            ?: ['held' => 0, 'available' => 0, 'reserved' => 0, 'lifetime_earned' => 0, 'lifetime_reversed' => 0, 'lifetime_paid' => 0],
        'legacy_balance' => $one("SELECT amount,legacy_status FROM m_legacy_balances WHERE participant_id=? AND balance_type='payout' ORDER BY id DESC LIMIT 1")
            ?: ['amount' => 0, 'legacy_status' => ''],
        'week_volume' => $one("SELECT COALESCE(SUM(CASE WHEN volume_type='personal' THEN bv ELSE 0 END),0) personal_bv,
              COALESCE(SUM(CASE WHEN volume_type='binary' AND leg='L' THEN bv ELSE 0 END),0) left_bv,
              COALESCE(SUM(CASE WHEN volume_type='binary' AND leg='R' THEN bv ELSE 0 END),0) right_bv
            FROM m_volume_events WHERE participant_id=? AND occurred_at>=DATE_SUB(NOW(),INTERVAL 7 DAY)")
            ?: ['personal_bv' => 0, 'left_bv' => 0, 'right_bv' => 0],
        'carry' => $one("SELECT carry.closing_left_bv,carry.closing_right_bv,period.ends_at FROM m_binary_carry carry
              JOIN m_compensation_periods period ON period.period_ref=carry.period_ref
            WHERE carry.participant_id=? AND period.status IN ('posted','closed') ORDER BY period.ends_at DESC LIMIT 1")
            ?: ['closing_left_bv' => 0, 'closing_right_bv' => 0, 'ends_at' => null],
        'awards' => $rows('SELECT bonus_type,bonus_level,gross_amount,status,created_at,period_ref FROM m_compensation_awards WHERE participant_id=? ORDER BY id DESC LIMIT 25'),
        'directs' => member_sponsored($db, $memberId, 100),
        'binary' => member_binary_children($db, $memberId),
        'modern_orders' => $rows('SELECT ref,total,currency,commissionable_bv,payment_status,status,tracking_number,created_at FROM m_orders WHERE user_id=? ORDER BY id DESC LIMIT 15'),
        'legacy_orders' => $rows('SELECT order_ref,legacy_invoice_no,total_amount,total_bv,payment_status,fulfillment_status,tracking_number,purchased_at FROM m_legacy_orders WHERE purchaser_id=? ORDER BY purchased_at DESC,id DESC LIMIT 15'),
        'sponsor_team' => (int)(($one('SELECT COUNT(DISTINCT member_id) n FROM m_sponsor_closure WHERE ancestor_id=?') ?? [])['n'] ?? 0),
        'binary_team' => (int)(($one('SELECT COUNT(DISTINCT member_id) n FROM m_binary_closure WHERE ancestor_id=?') ?? [])['n'] ?? 0),
        'activity' => member_activity($db, $memberId),
        'rank' => member_rank_status($db, $memberId),
    ];
}

/* ---------------------------------------------------------------- customers */

function customer_admin_get(mysqli $db, string $email): ?array
{
    $stmt = $db->prepare("SELECT c.*,COALESCE(a.phone,'') admin_phone,a.notes admin_notes,COALESCE(a.updated_by,'') admin_updated_by,a.updated_at admin_updated_at
      FROM m_crm_contacts c LEFT JOIN m_customer_admin_profiles a ON a.email=c.email WHERE c.email=? LIMIT 1");
    if (!$stmt) return null;
    $stmt->bind_param('s', $email);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc() ?: null;
}

function members_table_exists(mysqli $db, string $table): bool
{
    $stmt = $db->prepare('SELECT 1 FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name=? LIMIT 1');
    $stmt->bind_param('s', $table);
    $stmt->execute();
    return (bool)$stmt->get_result()->fetch_row();
}

/* The storefront login account for a customer email (the customer table behind m/inc/auth.php). */
function customer_login_account(mysqli $db, string $email): ?array
{
    if (!members_table_exists($db, 'guest_registration')) return null;
    $stmt = $db->prepare('SELECT user_id,first_name,last_name,telephone,user_status FROM guest_registration WHERE email=? ORDER BY id LIMIT 1');
    if (!$stmt) return null;
    $stmt->bind_param('s', $email);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc() ?: null;
}

/* Edit a retail customer: name, phone, admin notes and (when they have a storefront login)
   whether that login is enabled. Consent, orders and money are not editable here.
   Returns [ok, message]. */
function customer_admin_save(mysqli $db, string $email, array $input, string $operator, string $reason): array
{
    $email = strtolower(trim($email));
    $customer = customer_admin_get($db, $email);
    if (!$customer) return [false, 'Customer not found.'];
    if (strlen(trim($reason)) < 3) return [false, 'A reason is required for every customer change.'];
    $first = trim((string)($input['first_name'] ?? $customer['first_name']));
    $last = trim((string)($input['last_name'] ?? $customer['last_name']));
    $phone = trim((string)($input['phone'] ?? $customer['admin_phone']));
    $notes = trim((string)($input['notes'] ?? (string)$customer['admin_notes']));
    if (strlen($first) > 120 || strlen($last) > 120) return [false, 'Names may be at most 120 characters.'];
    if (strlen($notes) > 4000) return [false, 'Notes may be at most 4,000 characters.'];
    if ($phone !== '' && !preg_match('/^[0-9 +().-]{5,60}$/', $phone)) return [false, 'Phone may contain digits, spaces and + ( ) . - only.'];
    $account = customer_login_account($db, $email);
    $loginWanted = array_key_exists('login_enabled', $input) ? ((string)$input['login_enabled'] === '1') : null;
    $changes = [];
    foreach (['first_name' => [$customer['first_name'], $first], 'last_name' => [$customer['last_name'], $last],
              'phone' => [$customer['admin_phone'], $phone], 'notes' => [(string)$customer['admin_notes'], $notes]] as $field => [$from, $to]) {
        if ((string)$from !== (string)$to) $changes[$field] = ['from' => (string)$from, 'to' => (string)$to];
    }
    $loginNow = $account ? ((string)$account['user_status'] === '0') : null;
    if ($account && $loginWanted !== null && $loginWanted !== $loginNow) $changes['login_enabled'] = ['from' => $loginNow ? '1' : '0', 'to' => $loginWanted ? '1' : '0'];
    if (!$changes) return [true, 'No changes to save.'];
    $db->begin_transaction();
    try {
        $up = $db->prepare('UPDATE m_crm_contacts SET first_name=?,last_name=? WHERE email=?');
        $up->bind_param('sss', $first, $last, $email);
        if (!$up->execute()) throw new RuntimeException('could not update the contact');
        $profile = $db->prepare('INSERT INTO m_customer_admin_profiles (email,phone,notes,updated_by) VALUES (?,?,?,?)
            ON DUPLICATE KEY UPDATE phone=VALUES(phone),notes=VALUES(notes),updated_by=VALUES(updated_by)');
        $profile->bind_param('ssss', $email, $phone, $notes, $operator);
        if (!$profile->execute()) throw new RuntimeException('could not save the notes');
        if ($account) {
            $status = ($loginWanted ?? $loginNow) ? '0' : '1';
            $userId = (string)$account['user_id'];
            $login = $db->prepare('UPDATE guest_registration SET first_name=?,last_name=?,telephone=?,user_status=? WHERE user_id=?');
            $login->bind_param('sssss', $first, $last, $phone, $status, $userId);
            if (!$login->execute()) throw new RuntimeException('could not update the storefront login');
        }
        members_audit($db, 'customer', $email, 'customer_updated', $changes, $reason, $operator);
        $db->commit();
    } catch (Throwable $e) {
        $db->rollback();
        return [false, 'Could not save the customer: '.$e->getMessage()];
    }
    return [true, 'Customer saved.'];
}

/* The customers page form handler: runs only on a POST with a valid CSRF token from an
   operator allowed to edit customers. Returns [ok, message] or null when nothing was posted. */
function customer_admin_handle_post(mysqli $db): ?array
{
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') return null;
    if (!function_exists('csrf_ok') || !csrf_ok($_POST['csrf'] ?? '')) return [false, 'Your session expired. Please retry.'];
    if (!members_can([])) return [false, 'Your role cannot edit customers.'];
    $email = strtolower(trim((string)($_POST['email'] ?? '')));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) return [false, 'Customer not found.'];
    $input = [
        'first_name' => (string)($_POST['first_name'] ?? ''),
        'last_name' => (string)($_POST['last_name'] ?? ''),
        'phone' => (string)($_POST['phone'] ?? ''),
        'notes' => (string)($_POST['notes'] ?? ''),
    ];
    if (isset($_POST['login_present'])) $input['login_enabled'] = isset($_POST['login_enabled']) ? '1' : '0';
    return customer_admin_save($db, $email, $input, members_operator(), (string)($_POST['reason'] ?? ''));
}

/* ---------------------------------------------------------------- operator access */

function members_operator_row(mysqli $db, string $operatorId, bool $refresh = false): ?array
{
    static $cache = [];
    if ($operatorId === '') return null;
    if ($refresh) $cache = [];
    if (array_key_exists($operatorId, $cache)) return $cache[$operatorId];
    try {
        $stmt = $db->prepare('SELECT operator_id,email,role,warehouse_scope,status,page_permissions,country_scope,session_version'.(members_team_ready($db) ? ',team_id' : '').' FROM m_admin_operators WHERE operator_id=? LIMIT 1');
        if (!$stmt) return $cache[$operatorId] = null;
        $stmt->bind_param('s', $operatorId);
        $stmt->execute();
        return $cache[$operatorId] = ($stmt->get_result()->fetch_assoc() ?: null);
    } catch (Throwable $e) {
        return $cache[$operatorId] = null;
    }
}

/* Pages every signed-in operator keeps, whatever their page list says. */
const MEMBERS_ALWAYS_ALLOWED_PAGES = ['dashboard.php', 'index.php', 'logout.php'];

function members_operator_pages(?array $row): array
{
    if (!$row) return [];
    $pages = json_decode((string)($row['page_permissions'] ?? ''), true);
    if (!is_array($pages)) return [];
    $clean = [];
    foreach ($pages as $page) {
        $page = basename((string)$page);
        if (preg_match('/^[a-z0-9_-]+\.php$/', $page)) $clean[$page] = $page;
    }
    return array_values($clean);
}

/*
 * Optional per-page permissions (the original sub-admin screen). An operator with no page
 * list keeps every page their role allows; an operator with a list may open only those pages
 * (and never more than the role allows; the role check still applies). The admin role is
 * never narrowed. Operators configured in ADMIN_OPERATORS_JSON have no row and no page list.
 */
function members_operator_page_allowed(string $operatorId, string $script): bool
{
    $script = basename($script);
    if ($operatorId === '' || in_array($script, MEMBERS_ALWAYS_ALLOWED_PAGES, true)) return true;
    $db = function_exists('db') ? db() : null;
    if (!$db) return true;
    $row = members_operator_row($db, $operatorId);
    if (!$row || (string)$row['role'] === 'admin') return true;
    $pages = members_operator_pages($row);
    return !$pages || in_array($script, $pages, true);
}

function members_operator_country_scope(string $operatorId): array
{
    if ($operatorId === '') return [];
    $db = function_exists('db') ? db() : null;
    if (!$db) return [];
    $row = members_operator_row($db, $operatorId);
    if (!$row) return [];
    return members_clean_countries(explode(',', (string)$row['country_scope']));
}

/* Save an operator's page list and country scope. $selectable is the list of admin pages
   the screen offered; anything else is dropped. Returns [ok, message]. */
function members_operator_access_save(mysqli $db, string $operatorId, array $pages, array $countries, array $selectable, string $actor): array
{
    $row = members_operator_row($db, $operatorId, true);
    if (!$row) return [false, 'Operator not found.'];
    if ($team = members_operator_team($db, $row)) return [false, "This person's pages and countries come from the team ".$team['name'].'. Edit the team, or take them off it first.'];
    $selectable = array_map('basename', $selectable);
    $cleanPages = [];
    foreach ($pages as $page) {
        $page = basename((string)$page);
        if (preg_match('/^[a-z0-9_-]+\.php$/', $page) && in_array($page, $selectable, true)) $cleanPages[$page] = $page;
    }
    $cleanPages = array_values($cleanPages);
    sort($cleanPages);
    $cleanCountries = [];
    foreach (members_clean_countries($countries) as $code) {
        if (!members_valid_country($db, $code)) return [false, 'Unknown country '.$code.'. Add it in Countries & rates first.'];
        $cleanCountries[] = $code;
    }
    sort($cleanCountries);
    $pagesJson = $cleanPages ? json_encode($cleanPages, JSON_UNESCAPED_SLASHES) : null;
    $scope = implode(',', $cleanCountries);
    $before = ['pages' => members_operator_pages($row), 'countries' => members_clean_countries(explode(',', (string)$row['country_scope']))];
    $after = ['pages' => $cleanPages, 'countries' => $cleanCountries];
    if ($before == $after) return [true, 'No changes to save.'];
    $db->begin_transaction();
    try {
        $stmt = $db->prepare('UPDATE m_admin_operators SET page_permissions=?,country_scope=? WHERE operator_id=?');
        $stmt->bind_param('sss', $pagesJson, $scope, $operatorId);
        if (!$stmt->execute()) throw new RuntimeException('Could not save the access settings.');
        members_audit($db, 'operator', $operatorId, 'access_updated', ['from' => $before, 'to' => $after], 'Page permissions and country scope', $actor);
        $db->commit();
    } catch (Throwable $e) {
        $db->rollback();
        return [false, $e->getMessage()];
    }
    members_operator_row($db, $operatorId, true);
    return [true, 'Access saved: '.($cleanPages ? count($cleanPages).' page(s)' : 'every page the role allows').', '.($cleanCountries ? implode(', ', $cleanCountries) : 'all countries').'.'];
}

function members_active_admin_count(mysqli $db): int
{
    $result = $db->query("SELECT COUNT(*) FROM m_admin_operators WHERE status='active' AND role='admin'");
    return $result ? (int)$result->fetch_row()[0] : 0;
}

/* Change an operator's role. Their sessions end (they sign in again with the new role).
   You cannot change your own role, and the last active admin keeps the admin role. */
function members_operator_set_role(mysqli $db, string $operatorId, string $role, string $warehouseScope, string $actor): array
{
    $role = strtolower(trim($role));
    $warehouseScope = substr(trim($warehouseScope), 0, 80);
    if (!in_array($role, MEMBERS_OPERATOR_ROLES, true)) return [false, 'Select a valid role.'];
    if ($role === 'stockist' && $warehouseScope === '') return [false, 'Stockists require a warehouse scope.'];
    if ($operatorId === '' || hash_equals($operatorId, $actor)) return [false, 'You cannot change your own role.'];
    $row = members_operator_row($db, $operatorId, true);
    if (!$row) return [false, 'Operator not found.'];
    if (!in_array((string)$row['status'], ['active', 'invited'], true)) return [false, 'Re-invite this operator to give them a role.'];
    if ($team = members_operator_team($db, $row)) return [false, "This person's role comes from the team ".$team['name'].'. Edit the team, or take them off it first.'];
    if ((string)$row['role'] === $role && (string)$row['warehouse_scope'] === $warehouseScope) return [true, 'No changes to save.'];
    if ((string)$row['role'] === 'admin' && $role !== 'admin' && (string)$row['status'] === 'active' && members_active_admin_count($db) <= 1) {
        return [false, 'This is the last active admin; make someone else admin first.'];
    }
    $db->begin_transaction();
    try {
        $stmt = $db->prepare('UPDATE m_admin_operators SET role=?,warehouse_scope=?,session_version=session_version+1 WHERE operator_id=?');
        $stmt->bind_param('sss', $role, $warehouseScope, $operatorId);
        if (!$stmt->execute()) throw new RuntimeException('Could not change the role.');
        members_audit($db, 'operator', $operatorId, 'role_changed', ['role' => ['from' => (string)$row['role'], 'to' => $role],
            'warehouse_scope' => ['from' => (string)$row['warehouse_scope'], 'to' => $warehouseScope]], 'Role change', $actor);
        $db->commit();
    } catch (Throwable $e) {
        $db->rollback();
        return [false, $e->getMessage()];
    }
    members_operator_row($db, $operatorId, true);
    return [true, 'Role changed to '.$role.'. Their sessions were ended so the new role applies at next sign-in.'];
}

/* Issue a fresh one-time activation link (48 hours) and a fresh authenticator secret for an
   operator row that is in the 'invited' state. Any earlier links stop working. */
function members_operator_issue_invite(mysqli $db, string $operatorId): string
{
    if (!function_exists('totp_generate_secret') || !function_exists('totp_secret_encrypt')) throw new RuntimeException('MFA support is not loaded.');
    $secret = totp_generate_secret();
    $encrypted = totp_secret_encrypt($secret);
    if ($encrypted === '') throw new RuntimeException('APP_SECRET must be at least 32 bytes before inviting operators.');
    $cancel = $db->prepare('UPDATE m_admin_operator_invites SET cancelled_at=NOW() WHERE operator_id=? AND used_at IS NULL AND cancelled_at IS NULL');
    $cancel->bind_param('s', $operatorId);
    if (!$cancel->execute()) throw new RuntimeException('Could not withdraw earlier invitations.');
    $secretUp = $db->prepare("UPDATE m_admin_operators SET mfa_secret_encrypted=? WHERE operator_id=? AND status='invited'");
    $secretUp->bind_param('ss', $encrypted, $operatorId);
    if (!$secretUp->execute() || $secretUp->affected_rows !== 1) throw new RuntimeException('Operator is not waiting for an invitation.');
    $token = bin2hex(random_bytes(32));
    $tokenHash = hash('sha256', $token);
    $invite = $db->prepare('INSERT INTO m_admin_operator_invites (operator_id,token_sha256,expires_at) VALUES (?,?,DATE_ADD(NOW(),INTERVAL 48 HOUR))');
    $invite->bind_param('ss', $operatorId, $tokenHash);
    if (!$invite->execute()) throw new RuntimeException('Could not create the invitation.');
    $base = function_exists('canonical_base_url') ? canonical_base_url() : '';
    return $base.'/m/admin/activate.php?token='.rawurlencode($token);
}

/*
 * Invite an operator by email. A new email gets a new operator; an email whose operator was
 * disabled or whose invitation was cancelled is re-invited on the same record (emails are
 * unique), starting again with no password, a new authenticator secret, default page access
 * and all earlier sessions ended. Returns [ok, message, activationUrl].
 */
function members_operator_invite(mysqli $db, string $email, string $role, string $warehouseScope, string $actor): array
{
    $email = strtolower(trim($email));
    $role = strtolower(trim($role));
    $warehouseScope = substr(trim($warehouseScope), 0, 80);
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) return [false, 'Enter a valid operator email.', ''];
    if (!in_array($role, MEMBERS_OPERATOR_ROLES, true)) return [false, 'Select a valid role.', ''];
    if ($role === 'stockist' && $warehouseScope === '') return [false, 'Stockists require a warehouse scope.', ''];
    $db->begin_transaction();
    try {
        $find = $db->prepare('SELECT operator_id,status,role FROM m_admin_operators WHERE email=? LIMIT 1 FOR UPDATE');
        $find->bind_param('s', $email);
        $find->execute();
        $existing = $find->get_result()->fetch_assoc();
        if ($existing) {
            $status = (string)$existing['status'];
            if ($status === 'active') throw new RuntimeException('That email already has an active operator account.');
            if ($status === 'invited') throw new RuntimeException('That email already has an open invitation; use Resend invite.');
            $operatorId = (string)$existing['operator_id'];
            $up = $db->prepare("UPDATE m_admin_operators SET role=?,warehouse_scope=?,status='invited',password_hash='',page_permissions=NULL,country_scope='',".(members_team_ready($db) ? 'team_id=NULL,' : '')."
                disabled_at=NULL,activated_at=NULL,invited_by=?,session_version=session_version+1 WHERE operator_id=?");
            $up->bind_param('ssss', $role, $warehouseScope, $actor, $operatorId);
            if (!$up->execute()) throw new RuntimeException('Could not re-invite the operator.');
            $action = 'reinvited';
            $detail = ['previous_status' => $status, 'previous_role' => (string)$existing['role'], 'role' => $role, 'warehouse_scope' => $warehouseScope];
        } else {
            $operatorId = 'OP-'.strtoupper(bin2hex(random_bytes(8)));
            $stmt = $db->prepare("INSERT INTO m_admin_operators (operator_id,email,role,warehouse_scope,status,mfa_secret_encrypted,invited_by) VALUES (?,?,?,?,'invited','',?)");
            $stmt->bind_param('sssss', $operatorId, $email, $role, $warehouseScope, $actor);
            if (!$stmt->execute()) throw new RuntimeException('Could not create the operator.');
            $action = 'invited';
            $detail = ['role' => $role, 'warehouse_scope' => $warehouseScope];
        }
        $url = members_operator_issue_invite($db, $operatorId);
        members_audit($db, 'operator', $operatorId, $action, $detail + ['email' => $email], 'Operator invitation', $actor);
        $db->commit();
    } catch (Throwable $e) {
        $db->rollback();
        return [false, $e->getMessage() === '' ? 'Could not create the invitation.' : $e->getMessage(), ''];
    }
    members_operator_row($db, $operatorId, true);
    return [true, $action === 'reinvited' ? 'Operator re-invited. Copy the new one-time link now; it expires in 48 hours.' : 'Invitation created. Copy the one-time link now; it expires in 48 hours.', $url];
}

/* A new link (and authenticator secret) for an operator who has not activated yet. */
function members_operator_resend_invite(mysqli $db, string $operatorId, string $actor): array
{
    $db->begin_transaction();
    try {
        $row = $db->prepare('SELECT status FROM m_admin_operators WHERE operator_id=? LIMIT 1 FOR UPDATE');
        $row->bind_param('s', $operatorId);
        $row->execute();
        $status = (string)(($row->get_result()->fetch_row() ?: [''])[0]);
        if ($status !== 'invited') throw new RuntimeException('Only operators who have not activated yet can be sent a new invitation.');
        $url = members_operator_issue_invite($db, $operatorId);
        members_audit($db, 'operator', $operatorId, 'invite_resent', [], 'New activation link', $actor);
        $db->commit();
    } catch (Throwable $e) {
        $db->rollback();
        return [false, $e->getMessage(), ''];
    }
    return [true, 'New one-time link created; the earlier link no longer works. It expires in 48 hours.', $url];
}

/* Withdraw an open invitation: the link stops working and the operator is marked cancelled.
   The email can be invited again later. */
function members_operator_cancel_invite(mysqli $db, string $operatorId, string $actor): array
{
    $db->begin_transaction();
    try {
        $up = $db->prepare("UPDATE m_admin_operators SET status='cancelled',session_version=session_version+1 WHERE operator_id=? AND status='invited'");
        $up->bind_param('s', $operatorId);
        $up->execute();
        if ($up->affected_rows !== 1) throw new RuntimeException('Only an open invitation can be canceled.');
        $cancel = $db->prepare('UPDATE m_admin_operator_invites SET cancelled_at=NOW() WHERE operator_id=? AND used_at IS NULL AND cancelled_at IS NULL');
        $cancel->bind_param('s', $operatorId);
        if (!$cancel->execute()) throw new RuntimeException('Could not withdraw the invitation.');
        members_audit($db, 'operator', $operatorId, 'invite_cancelled', [], 'Invitation withdrawn', $actor);
        $db->commit();
    } catch (Throwable $e) {
        $db->rollback();
        return [false, $e->getMessage()];
    }
    members_operator_row($db, $operatorId, true);
    return [true, 'Invitation canceled. The link no longer works.'];
}

/* Checks before disabling an operator or ending their sessions (the writes themselves live in
   m/admin/admin-users.php): never yourself, and never the last active admin.
   Returns [ok, message, operatorRow]. */
function members_operator_disable_check(mysqli $db, string $operatorId, bool $disable, string $actor): array
{
    if ($operatorId === '' || hash_equals($operatorId, $actor)) return [false, 'You cannot modify your own active session here.', null];
    $row = members_operator_row($db, $operatorId, true);
    if (!$row) return [false, 'Operator not found.', null];
    if ($disable && !in_array((string)$row['status'], ['active', 'invited'], true)) return [false, 'Operator is already '.us_label((string)$row['status']).'.', $row];
    if (!$disable && (string)$row['status'] !== 'active') return [false, 'Only active operators have sessions to revoke.', $row];
    if ($disable && (string)$row['role'] === 'admin' && (string)$row['status'] === 'active' && members_active_admin_count($db) <= 1) {
        return [false, 'This is the last active admin and cannot be disabled.', $row];
    }
    return [true, '', $row];
}

/* Admin pages an operator's page list can name, grouped like the sidebar, plus the members
   sub-pages reached from the list. Pages every operator keeps are left out. */
function members_operator_selectable_pages(array $navSections): array
{
    $out = [];
    foreach ($navSections as $section => $items) {
        foreach ($items as $label => $meta) {
            $script = basename((string)($meta[0] ?? ''));
            if (!preg_match('/^[a-z0-9_-]+\.php$/', $script) || in_array($script, MEMBERS_ALWAYS_ALLOWED_PAGES, true)) continue;
            $out[(string)$section][$script] = (string)$label;
        }
    }
    foreach (['member.php' => 'Brand Partner detail', 'view-as.php' => 'View as (read-only)', 'id-card.php' => 'Member ID card'] as $script => $label) {
        $out['People'][$script] = $label;
    }
    return $out;
}

/* ---------------------------------------------------------------- admin teams */

/* Roles a team can carry. The admin role is given person by person, never through a team, so the money switches and
   Admin users stay with the admin role. */
const MEMBERS_TEAM_ROLES = ['viewer', 'support', 'fulfilment', 'stockist', 'finance', 'marketing'];

/* True once migration 075 has run (the m_admin_teams table and m_admin_operators.team_id). */
function members_team_ready(mysqli $db): bool
{
    static $ready = null;
    if ($ready !== null) return $ready;
    try {
        $q = $db->query("SELECT COUNT(*) FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name='m_admin_operators' AND column_name='team_id'");
        $t = $db->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name='m_admin_teams'");
        return $ready = ($q && (int)$q->fetch_row()[0] === 1 && $t && (int)$t->fetch_row()[0] === 1);
    } catch (Throwable $e) {
        return $ready = false;
    }
}

function members_team_get(mysqli $db, int $teamId): ?array
{
    if ($teamId <= 0 || !members_team_ready($db)) return null;
    $stmt = $db->prepare('SELECT * FROM m_admin_teams WHERE id=? LIMIT 1');
    $stmt->bind_param('i', $teamId);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc() ?: null;
}

/* The active team an operator row belongs to, or null. */
function members_operator_team(mysqli $db, ?array $row): ?array
{
    $teamId = (int)($row['team_id'] ?? 0);
    if ($teamId <= 0) return null;
    $team = members_team_get($db, $teamId);
    return $team && (string)$team['status'] === 'active' ? $team : null;
}

/* Active teams with how many active or invited people are on each. */
function members_teams(mysqli $db): array
{
    if (!members_team_ready($db)) return [];
    $result = $db->query("SELECT t.*,(SELECT COUNT(*) FROM m_admin_operators o WHERE o.team_id=t.id AND o.status IN ('active','invited')) members
        FROM m_admin_teams t WHERE t.status='active' ORDER BY t.name,t.id");
    return $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
}

/* A team's form, checked: a name, a team role, a warehouse for a stockist team, pages the role allows (others are
   dropped, so a team is never wider than its role) and countries from Countries & rates. Returns [ok, message, clean]. */
function members_team_clean(mysqli $db, int $teamId, array $input, array $selectable): array
{
    $name = trim(preg_replace('/\s+/', ' ', (string)($input['name'] ?? '')) ?? '');
    $role = strtolower(trim((string)($input['role'] ?? '')));
    $warehouse = substr(trim((string)($input['warehouse_scope'] ?? '')), 0, 80);
    if (strlen($name) < 2 || strlen($name) > 120) return [false, 'Give the team a name (2 to 120 characters).', []];
    if (!in_array($role, MEMBERS_TEAM_ROLES, true)) return [false, 'Choose the team\'s role. The admin role is given person by person, not through a team.', []];
    if ($role === 'stockist' && $warehouse === '') return [false, 'A stockist team needs a warehouse scope.', []];
    if ($role !== 'stockist') $warehouse = '';
    $dup = $db->prepare("SELECT id FROM m_admin_teams WHERE name=? AND status='active' AND id<>? LIMIT 1");
    $dup->bind_param('si', $name, $teamId);
    $dup->execute();
    if ($dup->get_result()->fetch_row()) return [false, 'Another team already has that name.', []];
    $selectable = array_map('basename', $selectable);
    $pages = [];
    foreach ((array)($input['pages'] ?? []) as $page) {
        $page = basename((string)$page);
        if (!preg_match('/^[a-z0-9_-]+\.php$/', $page) || !in_array($page, $selectable, true)) continue;
        if (function_exists('admin_operator_route_allowed') && !admin_operator_route_allowed($page, $role)) continue;
        $pages[$page] = $page;
    }
    $pages = array_values($pages);
    sort($pages);
    $countries = [];
    foreach (members_clean_countries((array)($input['countries'] ?? [])) as $code) {
        if (!members_valid_country($db, $code)) return [false, 'Unknown country '.$code.'. Add it in Countries & rates first.', []];
        $countries[] = $code;
    }
    sort($countries);
    return [true, '', ['name' => $name, 'role' => $role, 'warehouse_scope' => $warehouse, 'pages' => $pages, 'countries' => $countries]];
}

/* Copy a team's role, warehouse, pages and countries onto one of its members. A role change ends their sessions (they
   sign in again with the new role, as a person-by-person role change does); pages and countries apply at once. */
function members_team_apply(mysqli $db, array $team, string $operatorId, string $actor, string $action): void
{
    $row = members_operator_row($db, $operatorId, true);
    if (!$row) throw new RuntimeException('Operator not found.');
    $pages = members_operator_pages(['page_permissions' => (string)$team['page_permissions']]);
    $pagesJson = $pages ? json_encode($pages, JSON_UNESCAPED_SLASHES) : null;
    $scope = implode(',', members_clean_countries(explode(',', (string)$team['country_scope'])));
    $role = (string)$team['role'];
    $warehouse = (string)$team['warehouse_scope'];
    $teamId = (int)$team['id'];
    $roleChanged = (string)$row['role'] !== $role || (string)$row['warehouse_scope'] !== $warehouse;
    $stmt = $db->prepare('UPDATE m_admin_operators SET team_id=?,role=?,warehouse_scope=?,page_permissions=?,country_scope=?'.($roleChanged ? ',session_version=session_version+1' : '').' WHERE operator_id=?');
    $stmt->bind_param('isssss', $teamId, $role, $warehouse, $pagesJson, $scope, $operatorId);
    if (!$stmt->execute()) throw new RuntimeException('Could not apply the team to '.$row['email'].'.');
    members_audit($db, 'operator', $operatorId, $action, ['team' => ['id' => $teamId, 'name' => (string)$team['name']],
        'from' => ['team_id' => (int)($row['team_id'] ?? 0), 'role' => (string)$row['role'], 'warehouse_scope' => (string)$row['warehouse_scope'], 'pages' => members_operator_pages($row), 'countries' => members_clean_countries(explode(',', (string)$row['country_scope']))],
        'to' => ['team_id' => $teamId, 'role' => $role, 'warehouse_scope' => $warehouse, 'pages' => $pages, 'countries' => members_clean_countries(explode(',', $scope))],
        'sessions_ended' => $roleChanged], 'Access from team '.$team['name'], $actor);
}

/* Create ($teamId 0) or edit a team. Editing changes the access of everyone on it, in the same transaction, and each
   change is written to the audit trail. Returns [ok, message, teamId]. */
function members_team_save(mysqli $db, int $teamId, array $input, array $selectable, string $actor): array
{
    if (!members_team_ready($db)) return [false, 'Teams are not installed yet; run the migrations.', 0];
    $before = null;
    if ($teamId > 0) {
        $before = members_team_get($db, $teamId);
        if (!$before || (string)$before['status'] !== 'active') return [false, 'Team not found.', 0];
    }
    [$ok, $message, $clean] = members_team_clean($db, $teamId, $input, $selectable);
    if (!$ok) return [false, $message, $teamId];
    $pagesJson = $clean['pages'] ? json_encode($clean['pages'], JSON_UNESCAPED_SLASHES) : null;
    $scope = implode(',', $clean['countries']);
    $old = $before ? ['name' => (string)$before['name'], 'role' => (string)$before['role'], 'warehouse_scope' => (string)$before['warehouse_scope'],
        'pages' => members_operator_pages(['page_permissions' => (string)$before['page_permissions']]), 'countries' => members_clean_countries(explode(',', (string)$before['country_scope']))] : null;
    if ($old !== null && $old == $clean) return [true, 'No changes to save.', $teamId];
    $members = 0;
    $db->begin_transaction();
    try {
        if ($teamId > 0) {
            $stmt = $db->prepare('UPDATE m_admin_teams SET name=?,role=?,warehouse_scope=?,page_permissions=?,country_scope=?,updated_by=? WHERE id=? AND status=\'active\'');
            $stmt->bind_param('ssssssi', $clean['name'], $clean['role'], $clean['warehouse_scope'], $pagesJson, $scope, $actor, $teamId);
            if (!$stmt->execute()) throw new RuntimeException('Could not save the team.');
        } else {
            $stmt = $db->prepare('INSERT INTO m_admin_teams (name,role,warehouse_scope,page_permissions,country_scope,status,created_by,updated_by) VALUES (?,?,?,?,?,\'active\',?,?)');
            $stmt->bind_param('sssssss', $clean['name'], $clean['role'], $clean['warehouse_scope'], $pagesJson, $scope, $actor, $actor);
            if (!$stmt->execute()) throw new RuntimeException('Could not create the team.');
            $teamId = (int)$db->insert_id;
        }
        members_audit($db, 'team', (string)$teamId, $old === null ? 'team_created' : 'team_updated', ['from' => $old, 'to' => $clean], $old === null ? 'Team created' : 'Team edited', $actor);
        $team = members_team_get($db, $teamId);
        $list = $db->prepare("SELECT operator_id FROM m_admin_operators WHERE team_id=? AND status IN ('active','invited') ORDER BY id");
        $list->bind_param('i', $teamId);
        $list->execute();
        foreach ($list->get_result()->fetch_all(MYSQLI_ASSOC) as $member) {
            members_team_apply($db, $team, (string)$member['operator_id'], $actor, 'team_access_applied');
            $members++;
        }
        $db->commit();
    } catch (Throwable $e) {
        $db->rollback();
        return [false, $e->getMessage(), $teamId];
    }
    return [true, ($old === null ? 'Team '.$clean['name'].' created.' : 'Team '.$clean['name'].' saved.').($members ? ' '.$members.' '.($members === 1 ? 'person on it now has' : 'people on it now have').' its access.' : ''), $teamId];
}

/* Put a person on a team ($teamId > 0) or take them off ($teamId 0). On a team they take its role, pages and
   countries. Taken off, they keep that access as their own until it is changed person by person, so nobody gains pages
   by leaving a team. Never yourself, and never the last active admin. Returns [ok, message]. */
function members_team_assign(mysqli $db, string $operatorId, int $teamId, string $actor): array
{
    if (!members_team_ready($db)) return [false, 'Teams are not installed yet; run the migrations.'];
    if ($operatorId === '' || hash_equals($operatorId, $actor)) return [false, 'You cannot change your own team.'];
    $row = members_operator_row($db, $operatorId, true);
    if (!$row) return [false, 'Operator not found.'];
    if (!in_array((string)$row['status'], ['active', 'invited'], true)) return [false, 'Re-invite this operator before putting them on a team.'];
    $current = (int)($row['team_id'] ?? 0);
    if ($teamId === $current) return [true, 'No changes to save.'];
    $db->begin_transaction();
    try {
        if ($teamId > 0) {
            $team = members_team_get($db, $teamId);
            if (!$team || (string)$team['status'] !== 'active') throw new RuntimeException('Team not found.');
            if ((string)$row['role'] === 'admin' && (string)$row['status'] === 'active' && members_active_admin_count($db) <= 1) {
                throw new RuntimeException('This is the last active admin; make someone else admin first.');
            }
            members_team_apply($db, $team, $operatorId, $actor, 'team_assigned');
            $message = $row['email'].' is now on '.$team['name'].' ('.$team['role'].').';
        } else {
            $old = members_team_get($db, $current);
            $stmt = $db->prepare('UPDATE m_admin_operators SET team_id=NULL WHERE operator_id=?');
            $stmt->bind_param('s', $operatorId);
            if (!$stmt->execute()) throw new RuntimeException('Could not take them off the team.');
            members_audit($db, 'operator', $operatorId, 'team_removed', ['team' => ['id' => $current, 'name' => (string)($old['name'] ?? '')]], 'Taken off team '.($old['name'] ?? ''), $actor);
            $message = $row['email'].' is off the team and keeps the same access until you change it.';
        }
        $db->commit();
    } catch (Throwable $e) {
        $db->rollback();
        return [false, $e->getMessage()];
    }
    members_operator_row($db, $operatorId, true);
    return [true, $message];
}

/* Archive a team nobody is on any more. Its history stays in the audit trail. */
function members_team_archive(mysqli $db, int $teamId, string $actor): array
{
    $team = members_team_get($db, $teamId);
    if (!$team || (string)$team['status'] !== 'active') return [false, 'Team not found.'];
    $count = $db->prepare("SELECT COUNT(*) FROM m_admin_operators WHERE team_id=? AND status IN ('active','invited')");
    $count->bind_param('i', $teamId);
    $count->execute();
    if ((int)$count->get_result()->fetch_row()[0] > 0) return [false, 'Take everyone off the team before archiving it.'];
    $db->begin_transaction();
    try {
        $stmt = $db->prepare("UPDATE m_admin_teams SET status='archived',updated_by=? WHERE id=? AND status='active'");
        $stmt->bind_param('si', $actor, $teamId);
        if (!$stmt->execute() || $stmt->affected_rows !== 1) throw new RuntimeException('The team was not changed.');
        members_audit($db, 'team', (string)$teamId, 'team_archived', ['name' => (string)$team['name']], 'Team archived', $actor);
        $db->commit();
    } catch (Throwable $e) {
        $db->rollback();
        return [false, $e->getMessage()];
    }
    return [true, 'Team '.$team['name'].' archived.'];
}

/* ---------------------------------------------------------------- page helpers */

/* Page guard for the members pages: enforces the per-page list for this package's pages
   until the core admin_guard() consults members_operator_page_allowed() for every page. */
function members_page_guard(): void
{
    $script = basename((string)($_SERVER['SCRIPT_NAME'] ?? $_SERVER['PHP_SELF'] ?? ''));
    $operator = function_exists('admin_operator_id') ? (string)admin_operator_id() : '';
    if ($operator !== '' && !members_operator_page_allowed($operator, $script)) {
        http_response_code(403);
        header('Content-Type: text/plain; charset=utf-8');
        echo 'Your operator page permissions do not include this page.';
        exit;
    }
}

/* The signed-in operator's country limit; the admin role always sees every country (admin_country_scope() in
   m/admin/inc.php, which every other admin page uses too). */
function members_current_scope(): array
{
    if (function_exists('admin_country_scope')) return admin_country_scope();
    $operator = function_exists('admin_operator_id') ? (string)admin_operator_id() : '';
    return members_operator_country_scope($operator);
}

/* Role check for actions inside the members pages. The admin role can do everything; a single
   legacy admin (no named operators configured) can too, except two-person approvals, which
   need named operators. */
function members_can(array $roles): bool
{
    if (!function_exists('admin_operator_auth_requested') || !admin_operator_auth_requested()) return true;
    $role = function_exists('admin_operator_role') ? (string)admin_operator_role() : '';
    if (!function_exists('admin_operator_id') || (string)admin_operator_id() === '') return false;
    return $role === 'admin' || in_array($role, $roles, true);
}

function members_date(?string $value): string
{
    $value = (string)$value;
    return $value === '' ? '—' : substr($value, 0, 10);
}

/* Flash messages across the post-redirect-get of the members pages. */
function members_flash(?array $message = null): ?array
{
    if ($message !== null) { $_SESSION['m_members_flash'] = $message; return null; }
    $out = $_SESSION['m_members_flash'] ?? null;
    unset($_SESSION['m_members_flash']);
    return is_array($out) ? $out : null;
}

/* Shared look for the members pages (filter grid, tree nodes, small pills). */
function members_admin_styles(): string
{
    return '<style>'
        .'.mf{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:.6rem;align-items:end;margin-bottom:1rem}'
        .'.mf label{display:flex;flex-direction:column;font-size:.72rem;font-weight:600;color:var(--muted);text-transform:uppercase;letter-spacing:.04em;gap:.3rem}'
        .'.mf input,.mf select,.mform input,.mform select,.mform textarea{border:1px solid var(--line);border-radius:8px;padding:.55rem .65rem;font-family:inherit;font-size:.9rem;background:#fff;color:var(--ink);text-transform:none;letter-spacing:0;font-weight:400}'
        .'.mform{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:.7rem;align-items:end}'
        .'.mform label{display:flex;flex-direction:column;gap:.3rem;font-size:.78rem;font-weight:600;color:var(--ink)}'
        .'.mform .wide{grid-column:1/-1}'
        .'.mpager{display:flex;gap:.4rem;align-items:center;flex-wrap:wrap;margin-top:1rem;font-size:.85rem}'
        .'.mpager a,.mpager span{padding:.35rem .7rem;border:1px solid var(--line);border-radius:8px;color:var(--ink)}'
        .'.mpager span.on{background:var(--forest);color:#fff;border-color:var(--forest)}'
        .'.mkv{display:grid;grid-template-columns:150px 1fr;gap:.35rem .8rem;font-size:.88rem}.mkv dt{color:var(--muted)}.mkv dd{margin:0;color:var(--ink)}'
        .'.mnote{font-size:.8rem;color:var(--muted);margin:.4rem 0 0}'
        .'.mtree{overflow-x:auto;padding-bottom:1rem}.mtree table{border-collapse:separate;border-spacing:10px 0;margin:0 auto}'
        .'.mtree td{vertical-align:top;text-align:center}'
        .'.mnode{display:inline-block;min-width:150px;max-width:190px;background:var(--paper);border:1px solid var(--line);border-radius:12px;padding:.55rem .6rem;font-size:.76rem;line-height:1.35;margin-bottom:.8rem}'
        .'.mnode b{display:block;font-size:.84rem;color:var(--ink)}.mnode a{color:var(--forest);font-weight:600}'
        .'.mnode.root{border-color:var(--forest);box-shadow:0 0 0 2px rgba(10,90,60,.12)}'
        .'.mnode.off{opacity:.65}.mnode.open{border-style:dashed;color:var(--muted);background:transparent}'
        .'.mnode .ms{display:grid;grid-template-columns:1fr 1fr;gap:.1rem .4rem;margin-top:.3rem;text-align:left;color:var(--muted)}'
        .'.mcard{width:86mm;height:54mm;border:1px solid #1d3b2f;border-radius:4mm;padding:5mm;box-sizing:border-box;font-family:var(--font);color:#13261e;background:#fff;display:flex;flex-direction:column;justify-content:space-between;position:relative;overflow:hidden}'
        .'@media print{.adm-side,.adm-head,.mnoprint{display:none!important}.adm-main{padding:0!important;margin:0!important}body{background:#fff}}'
        .'</style>';
}

/* Page links for a paginated list; $query is the current GET filters. */
function members_pager(array $query, int $page, int $pages, string $path): string
{
    if ($pages <= 1) return '';
    $html = '<nav class="mpager" aria-label="Pages">';
    $link = static function (int $p) use ($query, $path): string {
        $query['page'] = $p;
        return esc($path.'?'.http_build_query($query));
    };
    if ($page > 1) $html .= '<a href="'.$link($page - 1).'">&larr; Previous</a>';
    $start = max(1, $page - 3);
    $end = min($pages, $page + 3);
    if ($start > 1) $html .= '<a href="'.$link(1).'">1</a>'.($start > 2 ? '<span>…</span>' : '');
    for ($p = $start; $p <= $end; $p++) $html .= $p === $page ? '<span class="on">'.$p.'</span>' : '<a href="'.$link($p).'">'.$p.'</a>';
    if ($end < $pages) $html .= ($end < $pages - 1 ? '<span>…</span>' : '').'<a href="'.$link($pages).'">'.$pages.'</a>';
    if ($page < $pages) $html .= '<a href="'.$link($page + 1).'">Next &rarr;</a>';
    return $html.'</nav>';
}

/* Scoped operators may only open Brand Partners in their countries. */
function members_require_visible(?array $member): array
{
    if (!$member) {
        http_response_code(404);
        admin_head('Brand Partner not found', 'members');
        admin_pagehead('Brand Partner not found');
        echo '<p><a href="/m/admin/members.php">&larr; Back to Brand Partners</a></p>';
        admin_foot();
        exit;
    }
    if (!member_visible($member, members_current_scope())) {
        http_response_code(403);
        header('Content-Type: text/plain; charset=utf-8');
        echo 'This Brand Partner is outside the countries your operator account may see.';
        exit;
    }
    return $member;
}
