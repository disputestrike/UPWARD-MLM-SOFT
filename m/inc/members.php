<?php
declare(strict_types=1);

/*
 * Brand Partner administration (package ADMIN-MEMBERS).
 *
 *   member_find($db, $query)                      quick lookup by ID, name, email or phone
 *   member_search($db, $filters, $page, ...)      filtered, paginated member list
 *   member_get($db, $memberId)                    person + profile + sponsor + placement
 *   member_profile_save(...) / member_set_status(...)   audited edits, never a hard delete
 *   network_change_request(...) / network_change_decide(...)
 *                                                 two-person sponsor and placement changes that
 *                                                 rebuild the closure tables in one transaction
 *   members_operator_page_allowed(...) / members_operator_country_scope(...)
 *                                                 optional per-page permissions and country scope
 *
 * Every change writes m_member_audit (who, when, before/after, reason).
 */

require_once __DIR__.'/network.php';

const MEMBER_STATUSES = ['active', 'inactive', 'terminated'];

function members_operator(): string
{
    $id = function_exists('admin_operator_id') ? (string)admin_operator_id() : '';
    return $id !== '' ? $id : 'legacy-admin';
}

function members_audit(mysqli $db, string $type, string $subject, string $action, array $detail, string $reason, string $operator): void
{
    $json = json_encode($detail, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    if ($json === false) $json = '{}';
    $reason = substr(trim($reason), 0, 500);
    $stmt = $db->prepare('INSERT INTO m_member_audit (subject_type,subject_id,action,detail_json,reason,operator_id) VALUES (?,?,?,?,?,?)');
    $stmt->bind_param('ssssss', $type, $subject, $action, $json, $reason, $operator);
    if (!$stmt->execute()) throw new RuntimeException('member_audit_failed');
}

function members_audit_rows(mysqli $db, string $type, string $subject, int $limit = 50): array
{
    $limit = max(1, min(500, $limit));
    $stmt = $db->prepare("SELECT * FROM m_member_audit WHERE subject_type=? AND subject_id=? ORDER BY id DESC LIMIT {$limit}");
    $stmt->bind_param('ss', $type, $subject);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

/* Bind a dynamic parameter list to a prepared statement. */
function members_bind(mysqli_stmt $stmt, string $types, array $values): void
{
    if ($types === '') return;
    $refs = [];
    foreach ($values as $index => $value) $refs[$index] = &$values[$index];
    $stmt->bind_param($types, ...$refs);
}

function member_rank_name(int $rank): string
{
    if (function_exists('rank_ladder')) {
        try {
            foreach (rank_ladder() as $row) {
                if ((int)($row['rank'] ?? -1) === $rank && trim((string)($row['name'] ?? '')) !== '') return (string)$row['name'];
            }
        } catch (Throwable $e) {
            /* fall through to the numeric label */
        }
    }
    return $rank <= 0 ? 'Brand Partner' : 'Rank '.$rank;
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

/*
 * Quick lookup for search boxes: exact ID first, then ID prefix, name, email or phone.
 * Only Brand Partner (distributor) accounts are returned.
 */
function member_find(mysqli $db, string $query, int $limit = 50): array
{
    $query = trim($query);
    if ($query === '') return [];
    $limit = max(1, min(500, $limit));
    $prefix = $query.'%';
    $like = '%'.$query.'%';
    $email = strtolower($query);
    $stmt = $db->prepare(MEMBER_SELECT." WHERE p.account_kind='distributor' AND (
        p.legacy_distributor_id=? OR p.legacy_distributor_id LIKE ? OR p.display_name LIKE ? OR p.canonical_email LIKE ? OR p.phone LIKE ?)
      ORDER BY (p.legacy_distributor_id=?) DESC, (p.canonical_email=?) DESC, p.display_name, p.legacy_distributor_id LIMIT {$limit}");
    $stmt->bind_param('sssssss', $query, $prefix, $like, $like, $like, $query, $email);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

/*
 * Filtered member list. $filters: q, rank, status, country, joined_from, joined_to (Y-m-d),
 * active ('' | 'yes' | 'no'). $countryScope limits to those countries when not empty.
 * The active filter uses the compensation engine's activity_status(); it is evaluated over
 * at most $activityCap matches and the result says when that cap was reached.
 */
function member_search(mysqli $db, array $filters, int $page = 1, int $perPage = 50, array $countryScope = [], int $activityCap = 3000): array
{
    $where = ["p.account_kind='distributor'"];
    $types = '';
    $values = [];
    $q = trim((string)($filters['q'] ?? ''));
    if ($q !== '') {
        $where[] = '(p.legacy_distributor_id LIKE ? OR p.display_name LIKE ? OR p.canonical_email LIKE ? OR p.phone LIKE ?)';
        $like = '%'.$q.'%';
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
        if ($date === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) continue;
        if ($key === 'joined_to') $date = date('Y-m-d', strtotime($date.' +1 day'));
        $where[] = "COALESCE(rel.effective_at,p.created_at) {$operator} ?";
        $values[] = $date.' 00:00:00';
        $types .= 's';
    }
    $scope = array_values(array_filter(array_map('strtoupper', $countryScope), static fn($c) => (bool)preg_match('/^[A-Z]{2}$/', $c)));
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

    if ($active === 'yes' || $active === 'no') {
        if (!function_exists('activity_status')) {
            return ['rows' => [], 'total' => 0, 'page' => 1, 'pages' => 1, 'capped' => false, 'activity_available' => false];
        }
        $cap = max(1, $activityCap);
        $stmt = $db->prepare(MEMBER_SELECT.$whereSql.$order." LIMIT {$cap}");
        members_bind($stmt, $types, $values);
        $stmt->execute();
        $all = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $matched = [];
        foreach ($all as $row) {
            try { $status = activity_status($db, (string)$row['member_id']); } catch (Throwable $e) { continue; }
            $isActive = !empty($status['active']);
            if (($active === 'yes') === $isActive) { $row['activity'] = $status; $matched[] = $row; }
        }
        $total = count($matched);
        $pages = max(1, (int)ceil($total / $perPage));
        $page = min($page, $pages);
        return ['rows' => array_slice($matched, ($page - 1) * $perPage, $perPage), 'total' => $total, 'page' => $page,
            'pages' => $pages, 'capped' => count($all) >= $cap, 'activity_available' => true];
    }

    $count = $db->prepare('SELECT COUNT(*)'.$from.$whereSql);
    members_bind($count, $types, $values);
    $count->execute();
    $total = (int)$count->get_result()->fetch_row()[0];
    $pages = max(1, (int)ceil($total / $perPage));
    $page = min($page, $pages);
    $offset = ($page - 1) * $perPage;
    $stmt = $db->prepare(MEMBER_SELECT.$whereSql.$order." LIMIT {$perPage} OFFSET {$offset}");
    members_bind($stmt, $types, $values);
    $stmt->execute();
    return ['rows' => $stmt->get_result()->fetch_all(MYSQLI_ASSOC), 'total' => $total, 'page' => $page, 'pages' => $pages,
        'capped' => false, 'activity_available' => function_exists('activity_status')];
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
        sp.display_name sponsor_name,pp.display_name parent_name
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

/* Country scope: an empty scope sees everyone; a scoped operator sees members whose profile
   country is in scope. Members with no country recorded are visible only to unscoped operators. */
function member_visible(array $member, array $countryScope): bool
{
    if (!$countryScope) return true;
    $country = strtoupper((string)($member['country_code'] ?? ''));
    return $country !== '' && in_array($country, array_map('strtoupper', $countryScope), true);
}

function members_valid_country(mysqli $db, string $code): bool
{
    if ($code === '') return true;
    if (!preg_match('/^[A-Z]{2}$/', $code)) return false;
    $stmt = $db->prepare('SELECT 1 FROM m_countries WHERE country_code=? LIMIT 1');
    $stmt->bind_param('s', $code);
    $stmt->execute();
    return (bool)$stmt->get_result()->fetch_row();
}

/* Edit a Brand Partner's profile. Returns [ok, message]. */
function member_profile_save(mysqli $db, string $memberId, array $input, string $operator, string $reason): array
{
    $member = member_get($db, $memberId);
    if (!$member) return [false, 'Brand Partner not found.'];
    if (trim($reason) === '') return [false, 'A reason is required for every profile change.'];
    $name = trim((string)($input['display_name'] ?? $member['display_name']));
    $email = strtolower(trim((string)($input['canonical_email'] ?? $member['canonical_email'])));
    $phone = substr(trim((string)($input['phone'] ?? $member['phone'])), 0, 60);
    $dob = trim((string)($input['date_of_birth'] ?? (string)$member['date_of_birth']));
    $profile = [];
    foreach (['address_line1' => 190, 'address_line2' => 190, 'city' => 120, 'state' => 120, 'postal_code' => 32,
              'nominee_name' => 190, 'nominee_relationship' => 80] as $field => $max) {
        $profile[$field] = substr(trim((string)($input[$field] ?? $member[$field])), 0, $max);
    }
    $country = strtoupper(trim((string)($input['country_code'] ?? $member['country_code'])));
    if ($name === '') return [false, 'Name is required.'];
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) return [false, 'Enter a valid email address.'];
    if ($dob !== '') {
        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $dob);
        if (!$parsed || $parsed->format('Y-m-d') !== $dob || $parsed > new DateTimeImmutable('today')) return [false, 'Date of birth must be a past date (YYYY-MM-DD).'];
    }
    if (!members_valid_country($db, $country)) return [false, 'Choose a country from Countries & rates.'];
    if ($email !== strtolower((string)$member['canonical_email'])) {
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
    return [true, 'Profile saved ('.count($changes).' field'.(count($changes) === 1 ? '' : 's').' changed).'];
}

/*
 * Activate, deactivate or terminate. Never deletes anything: the person, their team placement,
 * orders and earnings history stay. Inactive and terminated accounts cannot sign in to the
 * Business Center and are not commission eligible.
 */
function member_set_status(mysqli $db, string $memberId, string $status, string $reason, string $operator): array
{
    if (!in_array($status, MEMBER_STATUSES, true)) return [false, 'Choose active, inactive or terminated.'];
    if (strlen(trim($reason)) < 5) return [false, 'Give a reason (at least 5 characters).'];
    $db->begin_transaction();
    try {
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
        ], $reason, $operator);
        $db->commit();
    } catch (Throwable $e) {
        $db->rollback();
        return [false, $e->getMessage()];
    }
    $label = ['active' => 'activated', 'inactive' => 'deactivated', 'terminated' => 'terminated'][$status];
    return [true, 'Brand Partner '.$memberId.' '.$label.'.'];
}

/* ---------------------------------------------------------------- network changes */

function network_is_active_partner(mysqli $db, string $memberId, bool $lock = false): bool
{
    $stmt = $db->prepare("SELECT 1 FROM m_people WHERE legacy_distributor_id=? AND account_kind='distributor' AND status='active' LIMIT 1".($lock ? ' FOR UPDATE' : ''));
    $stmt->bind_param('s', $memberId);
    $stmt->execute();
    return (bool)$stmt->get_result()->fetch_row();
}

function network_is_descendant(mysqli $db, string $table, string $candidate, string $ancestor): bool
{
    $table = $table === 'binary' ? 'm_binary_closure' : 'm_sponsor_closure';
    $stmt = $db->prepare("SELECT 1 FROM {$table} WHERE member_id=? AND ancestor_id=? LIMIT 1");
    $stmt->bind_param('ss', $candidate, $ancestor);
    $stmt->execute();
    return (bool)$stmt->get_result()->fetch_row();
}

/* Validates a sponsor or placement change against the tree as it is now. Returns the
   normalised target ['to_sponsor_id','to_parent_id','to_leg'] or throws. */
function network_change_validate(mysqli $db, string $memberId, string $type, array $to, bool $lock = false): array
{
    $member = member_get($db, $memberId);
    if (!$member) throw new RuntimeException('Brand Partner not found.');
    if ($type === 'sponsor') {
        $sponsor = trim((string)($to['to_sponsor_id'] ?? ''));
        if ($sponsor === '') throw new RuntimeException('Choose the new sponsor.');
        if ($sponsor === $memberId) throw new RuntimeException('A Brand Partner cannot sponsor themselves.');
        if ($sponsor === (string)$member['sponsor_id']) throw new RuntimeException('That is already the sponsor.');
        if (!network_is_active_partner($db, $sponsor, $lock)) throw new RuntimeException('The new sponsor must be an active Brand Partner.');
        if (network_is_descendant($db, 'sponsor', $sponsor, $memberId)) throw new RuntimeException('The new sponsor is in this Brand Partner\'s own sponsor team; that would create a loop.');
        return ['to_sponsor_id' => $sponsor, 'to_parent_id' => '', 'to_leg' => ''];
    }
    if ($type !== 'placement') throw new RuntimeException('Unknown change type.');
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
    return ['to_sponsor_id' => '', 'to_parent_id' => $parent, 'to_leg' => $leg];
}

/* Step one of two: record a change request. $to for placement may carry 'auto_under' (a
   Brand Partner) and 'auto_leg' ('auto'|'L'|'R') instead of parent and leg. */
function network_change_request(mysqli $db, string $memberId, string $type, array $to, string $reason, string $operator): array
{
    try {
        if (strlen(trim($reason)) < 5) throw new RuntimeException('Give a reason (at least 5 characters).');
        if ($type === 'placement' && trim((string)($to['auto_under'] ?? '')) !== '') {
            $under = trim((string)$to['auto_under']);
            if ($under === $memberId || network_is_descendant($db, 'binary', $under, $memberId)) throw new RuntimeException('Automatic placement must start outside this Brand Partner\'s own binary team.');
            [$to['to_parent_id'], $to['to_leg']] = network_auto_place($db, $under, (string)($to['auto_leg'] ?? 'auto'));
        }
        $target = network_change_validate($db, $memberId, $type, $to);
        $member = member_get($db, $memberId);
        $pending = $db->prepare("SELECT request_ref FROM m_network_change_requests WHERE member_id=? AND change_type=? AND status='pending' LIMIT 1");
        $pending->bind_param('ss', $memberId, $type);
        $pending->execute();
        if ($row = $pending->get_result()->fetch_row()) throw new RuntimeException('A '.$type.' change for this Brand Partner is already waiting for approval ('.$row[0].').');
        $ref = 'NCR-'.strtoupper(bin2hex(random_bytes(6)));
        $reasonText = substr(trim($reason), 0, 500);
        $fromSponsor = (string)$member['sponsor_id'];
        $fromParent = (string)$member['parent_id'];
        $fromLeg = (string)$member['leg'];
        $stmt = $db->prepare("INSERT INTO m_network_change_requests
            (request_ref,member_id,change_type,from_sponsor_id,from_parent_id,from_leg,to_sponsor_id,to_parent_id,to_leg,reason,status,requested_by)
          VALUES (?,?,?,?,?,?,?,?,?,?,'pending',?)");
        $stmt->bind_param('sssssssssss', $ref, $memberId, $type, $fromSponsor, $fromParent, $fromLeg,
            $target['to_sponsor_id'], $target['to_parent_id'], $target['to_leg'], $reasonText, $operator);
        if (!$stmt->execute()) throw new RuntimeException('Could not record the change request.');
        members_audit($db, 'member', $memberId, $type.'_change_requested', ['request_ref' => $ref, 'from' => [$fromSponsor, $fromParent, $fromLeg], 'to' => $target], $reason, $operator);
        return [true, $ref];
    } catch (Throwable $e) {
        return [false, $e->getMessage()];
    }
}

function network_change_get(mysqli $db, string $ref): ?array
{
    $stmt = $db->prepare('SELECT * FROM m_network_change_requests WHERE request_ref=? LIMIT 1');
    $stmt->bind_param('s', $ref);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc() ?: null;
}

function network_change_list(mysqli $db, string $status = 'pending', string $memberId = '', int $limit = 100): array
{
    $limit = max(1, min(500, $limit));
    $where = [];
    $types = '';
    $values = [];
    if ($status !== '') { $where[] = 'status=?'; $types .= 's'; $values[] = $status; }
    if ($memberId !== '') { $where[] = 'member_id=?'; $types .= 's'; $values[] = $memberId; }
    $sql = 'SELECT * FROM m_network_change_requests'.($where ? ' WHERE '.implode(' AND ', $where) : '')." ORDER BY id DESC LIMIT {$limit}";
    $stmt = $db->prepare($sql);
    members_bind($stmt, $types, $values);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

/* Step two: a DIFFERENT named operator approves (the change is applied and the closure tables
   rebuilt in the same transaction) or rejects. */
function network_change_decide(mysqli $db, string $ref, string $decision, string $operator, string $note = ''): array
{
    if (!in_array($decision, ['approve', 'reject'], true)) return [false, 'Unknown decision.'];
    $db->begin_transaction();
    try {
        $stmt = $db->prepare("SELECT * FROM m_network_change_requests WHERE request_ref=? LIMIT 1 FOR UPDATE");
        $stmt->bind_param('s', $ref);
        $stmt->execute();
        $request = $stmt->get_result()->fetch_assoc();
        if (!$request) throw new RuntimeException('Change request not found.');
        if ((string)$request['status'] !== 'pending') throw new RuntimeException('This request was already decided ('.$request['status'].').');
        if ($operator === '' || $operator === 'legacy-admin') throw new RuntimeException('Two-person rule: a named operator must decide network changes.');
        if (hash_equals((string)$request['requested_by'], $operator)) throw new RuntimeException('Two-person rule: a different operator must approve or reject this change.');
        $noteText = substr(trim($note), 0, 500);
        $memberId = (string)$request['member_id'];
        if ($decision === 'reject') {
            if (strlen($noteText) < 3) throw new RuntimeException('Say why the change is rejected.');
            $up = $db->prepare("UPDATE m_network_change_requests SET status='rejected',decided_by=?,decision_note=?,decided_at=NOW() WHERE id=?");
            $id = (int)$request['id'];
            $up->bind_param('ssi', $operator, $noteText, $id);
            $up->execute();
            members_audit($db, 'member', $memberId, $request['change_type'].'_change_rejected', ['request_ref' => $ref], $noteText, $operator);
            $db->commit();
            return [true, 'Change '.$ref.' rejected.'];
        }
        $lockMember = $db->prepare("SELECT 1 FROM m_people WHERE legacy_distributor_id=? FOR UPDATE");
        $lockMember->bind_param('s', $memberId);
        $lockMember->execute();
        $lockMember->get_result();
        $current = member_get($db, $memberId);
        if (!$current) throw new RuntimeException('Brand Partner not found.');
        $expectedFrom = $request['change_type'] === 'sponsor'
            ? [(string)$request['from_sponsor_id']] : [(string)$request['from_parent_id'], (string)$request['from_leg']];
        $actualFrom = $request['change_type'] === 'sponsor'
            ? [(string)$current['sponsor_id']] : [(string)$current['parent_id'], (string)$current['leg']];
        if ($expectedFrom !== $actualFrom) throw new RuntimeException('The tree changed since this request was made. Reject it and request again.');
        $target = network_change_validate($db, $memberId, (string)$request['change_type'], $request, true);
        if ($request['change_type'] === 'sponsor') {
            $result = network_rebuild_sponsor_paths($db, $memberId, $target['to_sponsor_id'], $ref);
        } else {
            $result = network_rebuild_binary_paths($db, $memberId, $target['to_parent_id'], $target['to_leg'], $ref);
        }
        $resultJson = json_encode($result, JSON_UNESCAPED_SLASHES);
        $id = (int)$request['id'];
        $up = $db->prepare("UPDATE m_network_change_requests SET status='applied',decided_by=?,decision_note=?,decided_at=NOW(),result_json=? WHERE id=?");
        $up->bind_param('sssi', $operator, $noteText, $resultJson, $id);
        if (!$up->execute()) throw new RuntimeException('Could not record the approval.');
        members_audit($db, 'member', $memberId, $request['change_type'].'_change_applied', ['request_ref' => $ref, 'requested_by' => $request['requested_by'], 'result' => $result], (string)$request['reason'], $operator);
        $db->commit();
        return [true, 'Change '.$ref.' approved and applied: '.$result['members_moved'].' Brand Partner(s) moved, '.$result['paths_removed'].' old paths replaced by '.$result['paths_added'].'.'];
    } catch (Throwable $e) {
        $db->rollback();
        return [false, $e->getMessage()];
    }
}

/* The member and everyone below them in a closure table, with depth relative to the member. */
function network_subtree(mysqli $db, string $table, string $memberId): array
{
    $table = $table === 'binary' ? 'm_binary_closure' : 'm_sponsor_closure';
    $nodes = [$memberId => 0];
    $stmt = $db->prepare("SELECT member_id,depth FROM {$table} WHERE ancestor_id=? FOR UPDATE");
    $stmt->bind_param('s', $memberId);
    $stmt->execute();
    foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $row) {
        $id = (string)$row['member_id'];
        if ($id === $memberId) continue;
        $nodes[$id] = isset($nodes[$id]) ? min($nodes[$id], (int)$row['depth']) : (int)$row['depth'];
    }
    return $nodes;
}

function network_delete_paths(mysqli $db, string $table, array $members, array $ancestors): int
{
    if (!$members || !$ancestors) return 0;
    $table = $table === 'binary' ? 'm_binary_closure' : 'm_sponsor_closure';
    $deleted = 0;
    $ancestorMarks = implode(',', array_fill(0, count($ancestors), '?'));
    foreach (array_chunk($members, 300) as $chunk) {
        $sql = "DELETE FROM {$table} WHERE member_id IN (".implode(',', array_fill(0, count($chunk), '?')).") AND ancestor_id IN ({$ancestorMarks})";
        $stmt = $db->prepare($sql);
        members_bind($stmt, str_repeat('s', count($chunk) + count($ancestors)), array_merge($chunk, $ancestors));
        if (!$stmt->execute()) throw new RuntimeException('Could not remove old paths.');
        $deleted += $stmt->affected_rows;
    }
    return $deleted;
}

function network_rebuild_sponsor_paths(mysqli $db, string $memberId, string $newSponsor, string $ref): array
{
    $subtree = network_subtree($db, 'sponsor', $memberId);
    $old = $db->prepare('SELECT ancestor_id FROM m_sponsor_closure WHERE member_id=?');
    $old->bind_param('s', $memberId);
    $old->execute();
    $oldAncestors = array_values(array_unique(array_map(static fn($r) => (string)$r[0], $old->get_result()->fetch_all(MYSQLI_NUM))));
    $oldAncestors = array_values(array_filter($oldAncestors, static fn($a) => !isset($subtree[$a])));
    $removed = network_delete_paths($db, 'sponsor', array_keys($subtree), $oldAncestors);

    $newAncestors = [[$newSponsor, 1]];
    $stmt = $db->prepare('SELECT ancestor_id,MIN(depth) depth FROM m_sponsor_closure WHERE member_id=? GROUP BY ancestor_id ORDER BY depth');
    $stmt->bind_param('s', $newSponsor);
    $stmt->execute();
    foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $row) {
        if ((string)$row['ancestor_id'] === $memberId || isset($subtree[(string)$row['ancestor_id']])) throw new RuntimeException('Sponsor loop detected; nothing was changed.');
        $newAncestors[] = [(string)$row['ancestor_id'], (int)$row['depth'] + 1];
    }
    $digest = hash('sha256', 'network-change:'.$ref);
    $insert = $db->prepare("INSERT INTO m_sponsor_closure (source_row_id,member_id,ancestor_id,depth,legacy_leg,source_record_sha256) VALUES (?,?,?,?,'',?)");
    $added = 0;
    foreach ($subtree as $node => $depth) {
        foreach ($newAncestors as [$ancestor, $ancestorDepth]) {
            $total = $depth + $ancestorDepth;
            $sourceRow = 'ncr:'.$ref.':s:'.substr(hash('sha256', $node."\0".$ancestor."\0".$total), 0, 32);
            $insert->bind_param('sssis', $sourceRow, $node, $ancestor, $total, $digest);
            if (!$insert->execute()) throw new RuntimeException('Could not add the new sponsor path.');
            $added++;
        }
    }
    $rel = $db->prepare("UPDATE m_sponsor_relationships SET sponsor_id=?,effective_at=NOW() WHERE member_id=?");
    $rel->bind_param('ss', $newSponsor, $memberId);
    $rel->execute();
    if ($rel->affected_rows === 0) {
        $check = $db->prepare('SELECT 1 FROM m_sponsor_relationships WHERE member_id=?');
        $check->bind_param('s', $memberId);
        $check->execute();
        if (!$check->get_result()->fetch_row()) {
            $sourceRow = 'ncr:'.$ref.':relationship';
            $new = $db->prepare("INSERT INTO m_sponsor_relationships (member_id,sponsor_id,source_row_id,source_record_sha256,relationship_status,effective_at) VALUES (?,?,?,?,'active',NOW())");
            $new->bind_param('ssss', $memberId, $newSponsor, $sourceRow, $digest);
            if (!$new->execute()) throw new RuntimeException('Could not add the sponsor relationship.');
        }
    }
    return ['members_moved' => count($subtree), 'paths_removed' => $removed, 'paths_added' => $added, 'old_ancestors' => $oldAncestors, 'new_sponsor' => $newSponsor];
}

function network_rebuild_binary_paths(mysqli $db, string $memberId, string $newParent, string $newLeg, string $ref): array
{
    $subtree = network_subtree($db, 'binary', $memberId);
    $old = $db->prepare('SELECT ancestor_id FROM m_binary_closure WHERE member_id=?');
    $old->bind_param('s', $memberId);
    $old->execute();
    $oldAncestors = array_values(array_unique(array_map(static fn($r) => (string)$r[0], $old->get_result()->fetch_all(MYSQLI_NUM))));
    $oldAncestors = array_values(array_filter($oldAncestors, static fn($a) => !isset($subtree[$a])));
    $removed = network_delete_paths($db, 'binary', array_keys($subtree), $oldAncestors);

    $newAncestors = [[$newParent, $newLeg, 1]];
    $stmt = $db->prepare('SELECT ancestor_id,leg,depth FROM m_binary_closure WHERE member_id=? ORDER BY depth');
    $stmt->bind_param('s', $newParent);
    $stmt->execute();
    foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $row) {
        if (isset($subtree[(string)$row['ancestor_id']])) throw new RuntimeException('Placement loop detected; nothing was changed.');
        $newAncestors[] = [(string)$row['ancestor_id'], (string)$row['leg'], (int)$row['depth'] + 1];
    }
    $digest = hash('sha256', 'network-change:'.$ref);
    $insert = $db->prepare('INSERT INTO m_binary_closure (source_row_id,member_id,ancestor_id,leg,depth,source_record_sha256) VALUES (?,?,?,?,?,?)');
    $added = 0;
    foreach ($subtree as $node => $depth) {
        foreach ($newAncestors as [$ancestor, $leg, $ancestorDepth]) {
            $total = $depth + $ancestorDepth;
            $sourceRow = 'ncr:'.$ref.':b:'.substr(hash('sha256', $node."\0".$ancestor."\0".$total), 0, 32);
            $insert->bind_param('ssssis', $sourceRow, $node, $ancestor, $leg, $total, $digest);
            if (!$insert->execute()) throw new RuntimeException('Could not add the new placement path.');
            $added++;
        }
    }
    $check = $db->prepare('SELECT id FROM m_binary_positions WHERE member_id=? LIMIT 1 FOR UPDATE');
    $check->bind_param('s', $memberId);
    $check->execute();
    if ($check->get_result()->fetch_row()) {
        $up = $db->prepare("UPDATE m_binary_positions SET parent_id=?,leg=?,position_status='active',effective_at=NOW() WHERE member_id=?");
        $up->bind_param('sss', $newParent, $newLeg, $memberId);
        if (!$up->execute()) throw new RuntimeException('Could not move the binary position.');
    } else {
        $sourceRow = 'ncr:'.$ref.':position';
        $new = $db->prepare("INSERT INTO m_binary_positions (member_id,parent_id,leg,source_row_id,source_record_sha256,position_status,effective_at) VALUES (?,?,?,?,?,'active',NOW())");
        $new->bind_param('sssss', $memberId, $newParent, $newLeg, $sourceRow, $digest);
        if (!$new->execute()) throw new RuntimeException('Could not add the binary position.');
    }
    return ['members_moved' => count($subtree), 'paths_removed' => $removed, 'paths_added' => $added, 'old_ancestors' => $oldAncestors, 'new_parent' => $newParent, 'new_leg' => $newLeg];
}

/* ---------------------------------------------------------------- genealogy */

function member_binary_children(mysqli $db, string $memberId): array
{
    $out = ['L' => null, 'R' => null];
    $stmt = $db->prepare("SELECT pos.member_id,pos.leg,p.display_name,p.current_rank,p.status,COALESCE(prof.country_code,'') country_code
      FROM m_binary_positions pos LEFT JOIN m_people p ON p.legacy_distributor_id=pos.member_id
      LEFT JOIN m_member_profiles prof ON prof.member_id=pos.member_id
      WHERE pos.parent_id=? AND pos.position_status='active' ORDER BY pos.id");
    $stmt->bind_param('s', $memberId);
    $stmt->execute();
    foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $row) {
        $leg = (string)$row['leg'];
        if (isset($out[$leg]) || !array_key_exists($leg, $out)) continue;
        $out[$leg] = $row;
    }
    return $out;
}

function member_sponsored(mysqli $db, string $memberId, int $limit = 500): array
{
    $limit = max(1, min(5000, $limit));
    $stmt = $db->prepare("SELECT rel.member_id,p.display_name,p.current_rank,p.status,COALESCE(prof.country_code,'') country_code,
        COALESCE(rel.effective_at,p.created_at) joined_at
      FROM m_sponsor_relationships rel LEFT JOIN m_people p ON p.legacy_distributor_id=rel.member_id
      LEFT JOIN m_member_profiles prof ON prof.member_id=rel.member_id
      WHERE rel.sponsor_id=? ORDER BY joined_at, rel.member_id LIMIT {$limit}");
    $stmt->bind_param('s', $memberId);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

/* Upline path (nearest first) in the sponsor or binary tree. */
function member_upline(mysqli $db, string $table, string $memberId, int $limit = 50): array
{
    $table = $table === 'binary' ? 'm_binary_closure' : 'm_sponsor_closure';
    $limit = max(1, min(500, $limit));
    $stmt = $db->prepare("SELECT c.ancestor_id member_id,MIN(c.depth) depth,p.display_name FROM {$table} c
      LEFT JOIN m_people p ON p.legacy_distributor_id=c.ancestor_id WHERE c.member_id=? GROUP BY c.ancestor_id,p.display_name ORDER BY depth LIMIT {$limit}");
    $stmt->bind_param('s', $memberId);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

/*
 * Per-node numbers for the genealogy viewer: team size per binary leg, personally sponsored
 * count, and volume recorded by the compensation engine (m_volume_events) over the last
 * $days days: personal, left-leg and right-leg points.
 */
function member_node_stats(mysqli $db, array $memberIds, int $days = 28): array
{
    $memberIds = array_values(array_unique(array_filter(array_map('strval', $memberIds), static fn($id) => $id !== '')));
    $out = [];
    foreach ($memberIds as $id) $out[$id] = ['left_count' => 0, 'right_count' => 0, 'sponsored' => 0, 'personal_pv' => 0.0, 'left_pv' => 0.0, 'right_pv' => 0.0];
    if (!$memberIds) return $out;
    $marks = implode(',', array_fill(0, count($memberIds), '?'));
    $types = str_repeat('s', count($memberIds));
    $stmt = $db->prepare("SELECT ancestor_id,SUM(leg='L') l,SUM(leg='R') r FROM m_binary_closure WHERE ancestor_id IN ({$marks}) GROUP BY ancestor_id");
    members_bind($stmt, $types, $memberIds);
    $stmt->execute();
    foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $row) { $out[$row['ancestor_id']]['left_count'] = (int)$row['l']; $out[$row['ancestor_id']]['right_count'] = (int)$row['r']; }
    $stmt = $db->prepare("SELECT sponsor_id,COUNT(*) n FROM m_sponsor_relationships WHERE sponsor_id IN ({$marks}) GROUP BY sponsor_id");
    members_bind($stmt, $types, $memberIds);
    $stmt->execute();
    foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $row) $out[$row['sponsor_id']]['sponsored'] = (int)$row['n'];
    $since = date('Y-m-d H:i:s', time() - max(1, $days) * 86400);
    $stmt = $db->prepare("SELECT participant_id,
        COALESCE(SUM(CASE WHEN volume_type='personal' THEN bv ELSE 0 END),0) personal_pv,
        COALESCE(SUM(CASE WHEN volume_type='binary' AND leg='L' THEN bv ELSE 0 END),0) left_pv,
        COALESCE(SUM(CASE WHEN volume_type='binary' AND leg='R' THEN bv ELSE 0 END),0) right_pv
      FROM m_volume_events WHERE participant_id IN ({$marks}) AND occurred_at>=? GROUP BY participant_id");
    members_bind($stmt, $types.'s', array_merge($memberIds, [$since]));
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
    $node = ['member_id' => $root, 'display_name' => $person['display_name'] ?? '', 'current_rank' => (int)($person['current_rank'] ?? 0),
        'status' => $person['status'] ?? '', 'country_code' => $person['country_code'] ?? '', 'children' => ['L' => null, 'R' => null]];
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

/* ---------------------------------------------------------------- detail panels */

function member_orders(mysqli $db, array $member, int $limit = 50): array
{
    $limit = max(1, min(500, $limit));
    $personRef = (string)$member['person_ref'];
    $memberId = (string)$member['member_id'];
    $stmt = $db->prepare("SELECT ref,total,currency,status,payment_status,price_channel,country_code,commissionable_bv,created_at,
        CASE WHEN purchaser_person_ref=? THEN 'own' ELSE 'customer' END relation
      FROM m_orders WHERE (purchaser_person_ref=? AND purchaser_person_ref<>'') OR (compensation_sponsor_id=? AND compensation_sponsor_id<>'')
      ORDER BY id DESC LIMIT {$limit}");
    $stmt->bind_param('sss', $personRef, $personRef, $memberId);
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
    return ['balance' => $balance, 'ledger' => $stmt->get_result()->fetch_all(MYSQLI_ASSOC)];
}

function member_rank_history(mysqli $db, string $memberId): array
{
    $stmt = $db->prepare('SELECT previous_rank,achieved_rank,status,achieved_at FROM m_rank_events WHERE participant_id=? ORDER BY achieved_at DESC, id DESC LIMIT 100');
    $stmt->bind_param('s', $memberId);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

/* ---------------------------------------------------------------- customers */

function customer_admin_get(mysqli $db, string $email): ?array
{
    $stmt = $db->prepare("SELECT c.*,COALESCE(a.phone,'') admin_phone,a.notes admin_notes FROM m_crm_contacts c
      LEFT JOIN m_customer_admin_profiles a ON a.email=c.email WHERE c.email=? LIMIT 1");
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

/* The storefront login account for a customer email, when the legacy customer table is present. */
function customer_login_account(mysqli $db, string $email): ?array
{
    if (!members_table_exists($db, 'guest_registration')) return null;
    $stmt = $db->prepare('SELECT user_id,first_name,last_name,telephone,user_status FROM guest_registration WHERE email=? ORDER BY id LIMIT 1');
    $stmt->bind_param('s', $email);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc() ?: null;
}

/* Edit a retail customer: name, phone, admin notes and (when they have a storefront login)
   whether that login is enabled. Returns [ok, message]. */
function customer_admin_save(mysqli $db, string $email, array $input, string $operator, string $reason): array
{
    $email = strtolower(trim($email));
    $customer = customer_admin_get($db, $email);
    if (!$customer) return [false, 'Customer not found.'];
    if (strlen(trim($reason)) < 3) return [false, 'A reason is required for every customer change.'];
    $first = substr(trim((string)($input['first_name'] ?? $customer['first_name'])), 0, 120);
    $last = substr(trim((string)($input['last_name'] ?? $customer['last_name'])), 0, 120);
    $phone = substr(trim((string)($input['phone'] ?? $customer['admin_phone'])), 0, 60);
    $notes = substr(trim((string)($input['notes'] ?? (string)$customer['admin_notes'])), 0, 4000);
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
        $up->execute();
        $profile = $db->prepare('INSERT INTO m_customer_admin_profiles (email,phone,notes,updated_by) VALUES (?,?,?,?)
            ON DUPLICATE KEY UPDATE phone=VALUES(phone),notes=VALUES(notes),updated_by=VALUES(updated_by)');
        $profile->bind_param('ssss', $email, $phone, $notes, $operator);
        $profile->execute();
        if ($account) {
            $status = ($loginWanted ?? $loginNow) ? '0' : '1';
            $userId = (string)$account['user_id'];
            $login = $db->prepare('UPDATE guest_registration SET first_name=?,last_name=?,telephone=?,user_status=? WHERE user_id=?');
            $login->bind_param('sssss', $first, $last, $phone, $status, $userId);
            $login->execute();
        }
        members_audit($db, 'customer', $email, 'customer_updated', $changes, $reason, $operator);
        $db->commit();
    } catch (Throwable $e) {
        $db->rollback();
        return [false, 'Could not save the customer: '.$e->getMessage()];
    }
    return [true, 'Customer saved.'];
}

/* ---------------------------------------------------------------- operator access */

function members_operator_row(mysqli $db, string $operatorId): ?array
{
    if ($operatorId === '') return null;
    try {
        $stmt = $db->prepare('SELECT operator_id,email,role,status,page_permissions,country_scope FROM m_admin_operators WHERE operator_id=? LIMIT 1');
        $stmt->bind_param('s', $operatorId);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc() ?: null;
    } catch (Throwable $e) {
        return null;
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
        if (preg_match('/^[a-z0-9_-]+\.php$/', $page)) $clean[] = $page;
    }
    return array_values(array_unique($clean));
}

/*
 * Optional per-page permissions (the original sub-admin screen). An operator with no page
 * list keeps every page their role allows; an operator with a list may open only those pages
 * (and never more than the role allows — the role check still runs first).
 * Operators configured in ADMIN_OPERATORS_JSON have no row and no page list.
 */
function members_operator_page_allowed(string $operatorId, string $script): bool
{
    $script = basename($script);
    if ($operatorId === '' || in_array($script, MEMBERS_ALWAYS_ALLOWED_PAGES, true)) return true;
    $db = function_exists('db') ? db() : null;
    if (!$db) return true;
    $pages = members_operator_pages(members_operator_row($db, $operatorId));
    return !$pages || in_array($script, $pages, true);
}

function members_operator_country_scope(string $operatorId): array
{
    if ($operatorId === '') return [];
    $db = function_exists('db') ? db() : null;
    if (!$db) return [];
    $row = members_operator_row($db, $operatorId);
    if (!$row) return [];
    $codes = [];
    foreach (explode(',', strtoupper((string)$row['country_scope'])) as $code) {
        $code = trim($code);
        if (preg_match('/^[A-Z]{2}$/', $code)) $codes[] = $code;
    }
    return array_values(array_unique($codes));
}

/* Page guard for the members pages: enforces the per-page list for this package's pages
   until the core admin_guard() calls members_operator_page_allowed() for every page. */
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

function members_current_scope(): array
{
    $operator = function_exists('admin_operator_id') ? (string)admin_operator_id() : '';
    return members_operator_country_scope($operator);
}

function members_can(array $roles): bool
{
    if (!function_exists('admin_operator_auth_requested') || !admin_operator_auth_requested()) return true; /* single legacy admin */
    $role = admin_operator_role();
    return $role === 'admin' || in_array($role, $roles, true);
}

function members_date(?string $value): string
{
    $value = (string)$value;
    return $value === '' ? '—' : substr($value, 0, 10);
}
