<?php
declare(strict_types=1);

/*
 * The Brand Partner trees (package ADMIN-MEMBERS owns this file).
 *
 *   Sponsor tree:  m_sponsor_relationships (member -> sponsor) and m_sponsor_closure (every
 *                  ancestor of a member with its depth).
 *   Binary tree:   m_binary_positions (member -> parent + leg L/R) and m_binary_closure (every
 *                  binary ancestor with depth and the leg of that ancestor the member sits in).
 *
 *   network_enroll_distributor()   add a Brand Partner with sponsor and placement (manual or auto)
 *   network_auto_place()           the original's Auto Placement (section 4 interface)
 *   network_move_sponsor() / network_move_placement()
 *                                  move a member and their whole team, rebuilding both closure
 *                                  tables; callers (two-person approval) live in members.php
 *   network_closure_expected() / network_closure_check()
 *                                  recompute closure rows from the parent pointers and compare
 *
 * Every write that changes tree shape holds the per-database tree lock so an enrollment and a
 * move can never interleave and leave stale closure rows.
 */

require_once __DIR__.'/legacy_preservation.php';

function network_enroll_distributor(mysqli $db, array $input, string $operator): array
{
    $memberId = strtoupper(trim((string)($input['member_id'] ?? '')));
    /* No ID given: one is made the original way (country code + 6 digits) once the tree is locked. */
    $generateId = ($memberId === '');
    if (!$generateId && !preg_match('/^[A-Z0-9_-]{5,40}$/', $memberId)) return [false, 'Member ID must be 5-40 letters, numbers, hyphens, or underscores.'];
    $email = strtolower(trim((string)($input['email'] ?? '')));
    $name = trim((string)($input['name'] ?? ''));
    $phone = trim((string)($input['phone'] ?? ''));
    $sponsor = trim((string)($input['sponsor_id'] ?? ''));
    $parent = trim((string)($input['parent_id'] ?? ''));
    $leg = strtoupper(trim((string)($input['leg'] ?? '')));
    /* placement: 'manual' (default: parent + leg given) or 'auto' / 'auto_L' / 'auto_R'
       (the original's Auto Placement: outermost open slot under the sponsor). */
    $placement = strtolower(trim((string)($input['placement'] ?? 'manual')));
    $autoPreference = ['auto' => 'auto', 'auto_l' => 'L', 'auto_r' => 'R'][$placement] ?? '';
    if ($placement !== 'manual' && $placement !== '' && $autoPreference === '') return [false, 'Unknown placement option.'];
    $country = strtoupper(trim((string)($input['country_code'] ?? '')));
    if ($country !== '' && !preg_match('/^[A-Z]{2}$/', $country)) return [false, 'Country must be a two-letter code.'];
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $name === '') return [false, 'A valid email and name are required.'];
    if ($autoPreference !== '') {
        if ($sponsor === '') return [false, 'A sponsor is required for automatic placement.'];
    } elseif ($sponsor === '' || $parent === '' || !in_array($leg, ['L','R'], true)) {
        return [false, 'Sponsor, binary parent, and L/R leg are required.'];
    }
    if (!network_tree_lock($db)) return [false, 'The team tree is busy with another change. Please try again.'];
    if ($generateId) {
        try { $memberId = member_id_new($db, $country !== '' ? $country : (function_exists('country_for_member') ? country_for_member(strtoupper($sponsor)) : '')); }
        catch (Throwable $error) { return [false, 'Could not create a member ID. Please try again.']; }
    }
    try {
        if (!$db->begin_transaction()) return [false, 'Could not start enrollment.'];
        try {
            if ($autoPreference !== '') {
                [$parent, $leg] = network_auto_place_walk($db, $sponsor, $autoPreference, true);
            }
            $emailCheck = $db->prepare("SELECT 1 FROM m_people WHERE account_kind='distributor' AND canonical_email=? AND status='active' LIMIT 1 FOR UPDATE");
            $emailCheck->bind_param('s', $email);$emailCheck->execute();
            if ($emailCheck->get_result()->fetch_row()) throw new RuntimeException('That email already has an active Brand Partner account.');
            foreach ([$sponsor, $parent] as $requiredId) {
                if (!network_is_active_partner($db, $requiredId, true)) throw new RuntimeException('Sponsor and parent must be active Brand Partners.');
            }
            $occupied = $db->prepare("SELECT member_id FROM m_binary_positions WHERE parent_id=? AND leg=? AND position_status='active' LIMIT 1 FOR UPDATE");
            $occupied->bind_param('ss', $parent, $leg);
            $occupied->execute();
            if ($occupied->get_result()->fetch_row()) throw new RuntimeException('That binary parent leg is already occupied.');

            $personRef = legacy_person_ref('distributor', $memberId);
            $digest = hash('sha256', json_encode([$memberId,$email,$name,$phone,$sponsor,$parent,$leg,$operator], JSON_UNESCAPED_SLASHES));
            $person = $db->prepare("INSERT INTO m_people
              (person_ref,account_kind,legacy_distributor_id,canonical_email,email_sha256,display_name,phone,current_rank,commission_eligible,status,source_record_sha256)
              VALUES (?,'distributor',?,?,?,?,?,0,1,'active',?)");
            $emailHash = hash('sha256', $email);
            $person->bind_param('sssssss', $personRef, $memberId, $email, $emailHash, $name, $phone, $digest);
            if (!$person->execute()) throw new RuntimeException('Member ID already exists.');
            $sourceRef = 'modern:'.$memberId;
            $relationship = $db->prepare("INSERT INTO m_sponsor_relationships
              (member_id,sponsor_id,source_row_id,source_record_sha256,relationship_status,effective_at)
              VALUES (?,?,?,?,'active',NOW())");
            $relationship->bind_param('ssss', $memberId, $sponsor, $sourceRef, $digest);
            if (!$relationship->execute()) throw new RuntimeException('Could not add sponsorship.');
            $position = $db->prepare("INSERT INTO m_binary_positions
              (member_id,parent_id,leg,source_row_id,source_record_sha256,position_status,effective_at)
              VALUES (?,?,?,?,?,'active',NOW())");
            $position->bind_param('sssss', $memberId, $parent, $leg, $sourceRef, $digest);
            if (!$position->execute()) throw new RuntimeException('Could not add binary position.');

            $directSponsorRef = 'modern-sponsor:'.$memberId.':1';
            $closure = $db->prepare("INSERT INTO m_sponsor_closure (source_row_id,member_id,ancestor_id,depth,legacy_leg,source_record_sha256) VALUES (?,?,?,1,'',?)");
            $closure->bind_param('ssss', $directSponsorRef, $memberId, $sponsor, $digest);
            if (!$closure->execute()) throw new RuntimeException('Could not add sponsor path.');
            $ancestors = $db->prepare('SELECT ancestor_id,MIN(depth) depth FROM m_sponsor_closure WHERE member_id=? GROUP BY ancestor_id ORDER BY depth');
            $ancestors->bind_param('s', $sponsor); $ancestors->execute(); $rows = $ancestors->get_result()->fetch_all(MYSQLI_ASSOC);
            $insert = $db->prepare("INSERT INTO m_sponsor_closure (source_row_id,member_id,ancestor_id,depth,legacy_leg,source_record_sha256) VALUES (?,?,?,?,'',?)");
            foreach ($rows as $row) {
                $ancestor = (string)$row['ancestor_id']; $depth = (int)$row['depth'] + 1;
                $ref = 'modern-sponsor:'.$memberId.':'.$depth.':'.substr(hash('sha256', $ancestor), 0, 10);
                $insert->bind_param('sssis', $ref, $memberId, $ancestor, $depth, $digest);
                if (!$insert->execute()) throw new RuntimeException('Could not extend sponsor path.');
            }
            $directBinaryRef = 'modern-binary:'.$memberId.':1';
            $binary = $db->prepare('INSERT INTO m_binary_closure (source_row_id,member_id,ancestor_id,leg,depth,source_record_sha256) VALUES (?,?,?,?,1,?)');
            $binary->bind_param('sssss', $directBinaryRef, $memberId, $parent, $leg, $digest);
            if (!$binary->execute()) throw new RuntimeException('Could not add binary path.');
            $binaryAncestors = $db->prepare('SELECT ancestor_id,MIN(leg) leg,MIN(depth) depth FROM m_binary_closure WHERE member_id=? GROUP BY ancestor_id ORDER BY depth');
            $binaryAncestors->bind_param('s', $parent); $binaryAncestors->execute(); $rows = $binaryAncestors->get_result()->fetch_all(MYSQLI_ASSOC);
            $insert = $db->prepare('INSERT INTO m_binary_closure (source_row_id,member_id,ancestor_id,leg,depth,source_record_sha256) VALUES (?,?,?,?,?,?)');
            foreach ($rows as $row) {
                $ancestor = (string)$row['ancestor_id']; $ancestorLeg = (string)$row['leg']; $depth = (int)$row['depth'] + 1;
                $ref = 'modern-binary:'.$memberId.':'.$depth.':'.substr(hash('sha256', $ancestor), 0, 10);
                $insert->bind_param('ssssis', $ref, $memberId, $ancestor, $ancestorLeg, $depth, $digest);
                if (!$insert->execute()) throw new RuntimeException('Could not extend binary path.');
            }
            if ($country !== '') {
                $profile = $db->prepare('INSERT INTO m_member_profiles (member_id,country_code,updated_by) VALUES (?,?,?) ON DUPLICATE KEY UPDATE country_code=VALUES(country_code),updated_by=VALUES(updated_by)');
                if (!$profile) throw new RuntimeException('Member profiles are not installed; run migrations.');
                $profile->bind_param('sss', $memberId, $country, $operator);
                if (!$profile->execute()) throw new RuntimeException('Could not save the member country.');
            }
            $auditDetail = json_encode(['sponsor_id'=>$sponsor,'parent_id'=>$parent,'leg'=>$leg,'placement'=>$autoPreference !== '' ? 'auto:'.$autoPreference : 'manual','country_code'=>$country], JSON_UNESCAPED_SLASHES);
            $audit = $db->prepare("INSERT INTO m_member_audit (subject_type,subject_id,action,detail_json,reason,operator_id) VALUES ('member',?,'enrolled',?,'Enrollment',?)");
            if ($audit) { $audit->bind_param('sss', $memberId, $auditDetail, $operator); if (!$audit->execute()) throw new RuntimeException('Could not write the enrollment audit.'); }
            if (!$db->commit()) throw new RuntimeException('Enrollment commit failed.');
            return [true, $memberId];
        } catch (Throwable $error) {
            $db->rollback();
            return [false, $error->getMessage()];
        }
    } finally {
        network_tree_unlock($db);
    }
}

/* ---------------------------------------------------------------- tree lock */

/* One named lock per database: every enrollment and every move takes it, so the closure rows
   read for a new path can never be changed underneath. MySQL named locks are re-entrant per
   connection and independent of transactions. */
function network_tree_lock_name(mysqli $db): string
{
    $row = $db->query('SELECT DATABASE()');
    $name = $row ? (string)($row->fetch_row()[0] ?? '') : '';
    return substr('upward-tree:'.$name, 0, 64);
}

function network_tree_lock(mysqli $db, int $timeoutSeconds = 15): bool
{
    $name = network_tree_lock_name($db);
    $stmt = $db->prepare('SELECT GET_LOCK(?, ?)');
    if (!$stmt) return false;
    $stmt->bind_param('si', $name, $timeoutSeconds);
    if (!$stmt->execute()) return false;
    return (int)($stmt->get_result()->fetch_row()[0] ?? 0) === 1;
}

function network_tree_unlock(mysqli $db): void
{
    $name = network_tree_lock_name($db);
    $stmt = $db->prepare('SELECT RELEASE_LOCK(?)');
    if (!$stmt) return;
    $stmt->bind_param('s', $name);
    $stmt->execute();
    $stmt->get_result();
}

/* ---------------------------------------------------------------- auto placement */

/*
 * Auto Placement (the original software's rule): the outermost open slot on the chosen leg
 * under the sponsor. With preference 'auto' the weaker leg is used: the leg with fewer
 * Brand Partners placed in it (ties go left). Walks straight down that leg until a member has
 * no child on that side. Returns [$parentId, 'L'|'R']. Section 4 interface.
 */
function network_auto_place(mysqli $db, string $sponsorId, string $preference = 'auto'): array
{
    return network_auto_place_walk($db, $sponsorId, $preference, false);
}

/* The walk behind network_auto_place(); $lock=true takes row locks on the path (call inside
   a transaction, as enrollment does). */
function network_auto_place_walk(mysqli $db, string $sponsorId, string $preference, bool $lock): array
{
    $sponsorId = trim($sponsorId);
    if ($sponsorId === '') throw new InvalidArgumentException('A sponsor is required for automatic placement.');
    if (!network_is_active_partner($db, $sponsorId)) throw new RuntimeException('Sponsor must be an active Brand Partner.');
    $preference = strtoupper(trim($preference));
    if ($preference === 'L' || $preference === 'R') {
        $side = $preference;
    } elseif ($preference === 'AUTO' || $preference === '') {
        $count = $db->prepare("SELECT
            COALESCE(SUM(CASE WHEN leg='L' THEN 1 ELSE 0 END),0) left_count,
            COALESCE(SUM(CASE WHEN leg='R' THEN 1 ELSE 0 END),0) right_count
          FROM (SELECT member_id,MIN(leg) leg FROM m_binary_closure WHERE ancestor_id=? GROUP BY member_id) team");
        $count->bind_param('s', $sponsorId);
        $count->execute();
        $counts = $count->get_result()->fetch_assoc() ?: ['left_count' => 0, 'right_count' => 0];
        $side = (int)$counts['right_count'] < (int)$counts['left_count'] ? 'R' : 'L';
    } else {
        throw new InvalidArgumentException('Placement preference must be auto, L or R.');
    }
    $sql = "SELECT member_id FROM m_binary_positions WHERE parent_id=? AND leg=? AND position_status='active' ORDER BY id LIMIT 1".($lock ? ' FOR UPDATE' : '');
    $child = $db->prepare($sql);
    $node = $sponsorId;
    $seen = [];
    for ($guard = 0; $guard < 200000; $guard++) {
        if (isset($seen[$node])) throw new RuntimeException('The binary tree contains a loop at '.$node.'.');
        $seen[$node] = true;
        $child->bind_param('ss', $node, $side);
        $child->execute();
        $row = $child->get_result()->fetch_assoc();
        if (!$row) return [$node, $side];
        $node = (string)$row['member_id'];
    }
    throw new RuntimeException('Automatic placement could not find an open slot.');
}

/* ---------------------------------------------------------------- tree helpers */

function network_is_active_partner(mysqli $db, string $memberId, bool $lock = false): bool
{
    if ($memberId === '') return false;
    $stmt = $db->prepare("SELECT 1 FROM m_people WHERE legacy_distributor_id=? AND account_kind='distributor' AND status='active' LIMIT 1".($lock ? ' FOR UPDATE' : ''));
    $stmt->bind_param('s', $memberId);
    $stmt->execute();
    return (bool)$stmt->get_result()->fetch_row();
}

function network_closure_table(string $tree): string
{
    if ($tree === 'binary') return 'm_binary_closure';
    if ($tree === 'sponsor') return 'm_sponsor_closure';
    throw new InvalidArgumentException('Tree must be sponsor or binary.');
}

/* Is $candidate inside $ancestor's team in that tree? */
function network_is_descendant(mysqli $db, string $tree, string $candidate, string $ancestor): bool
{
    $table = network_closure_table($tree);
    $stmt = $db->prepare("SELECT 1 FROM {$table} WHERE member_id=? AND ancestor_id=? LIMIT 1");
    $stmt->bind_param('ss', $candidate, $ancestor);
    $stmt->execute();
    return (bool)$stmt->get_result()->fetch_row();
}

/* The member and everyone below them in a closure table: [memberId => depth below the member]. */
function network_subtree(mysqli $db, string $tree, string $memberId, bool $lock = false): array
{
    $table = network_closure_table($tree);
    $nodes = [$memberId => 0];
    $stmt = $db->prepare("SELECT member_id,MIN(depth) depth FROM {$table} WHERE ancestor_id=? GROUP BY member_id".($lock ? ' FOR UPDATE' : ''));
    $stmt->bind_param('s', $memberId);
    $stmt->execute();
    foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $row) {
        $id = (string)$row['member_id'];
        if ($id === $memberId) continue;
        $nodes[$id] = (int)$row['depth'];
    }
    return $nodes;
}

function network_bind(mysqli_stmt $stmt, string $types, array $values): void
{
    if ($types === '') return;
    $refs = [];
    foreach ($values as $index => $value) $refs[$index] = &$values[$index];
    $stmt->bind_param($types, ...$refs);
}

/* Closure rows of these members whose ancestor is outside $inside: [[id, member_id, ancestor_id, depth, leg], ...]. */
function network_outside_paths(mysqli $db, string $tree, array $members, array $inside): array
{
    $table = network_closure_table($tree);
    $legColumn = $tree === 'binary' ? 'leg' : "'' leg";
    $out = [];
    foreach (array_chunk($members, 300) as $chunk) {
        $stmt = $db->prepare("SELECT id,member_id,ancestor_id,depth,{$legColumn} FROM {$table} WHERE member_id IN (".implode(',', array_fill(0, count($chunk), '?')).') FOR UPDATE');
        network_bind($stmt, str_repeat('s', count($chunk)), $chunk);
        $stmt->execute();
        foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $row) {
            if (!isset($inside[(string)$row['ancestor_id']])) $out[] = $row;
        }
    }
    return $out;
}

function network_delete_rows(mysqli $db, string $tree, array $ids): int
{
    $table = network_closure_table($tree);
    $deleted = 0;
    foreach (array_chunk($ids, 500) as $chunk) {
        $stmt = $db->prepare("DELETE FROM {$table} WHERE id IN (".implode(',', array_fill(0, count($chunk), '?')).')');
        network_bind($stmt, str_repeat('i', count($chunk)), array_map('intval', $chunk));
        if (!$stmt->execute()) throw new RuntimeException('Could not remove the old team paths.');
        $deleted += $stmt->affected_rows;
    }
    return $deleted;
}

/*
 * Move $memberId (and their whole sponsor team) under $newSponsor. Every member of the moved
 * team loses its paths to ancestors outside the team and gains a path to each new ancestor
 * at (depth inside the team + depth of that ancestor). Paths inside the team are untouched.
 * Call inside a transaction while holding the tree lock; the result is verified before return.
 */
function network_move_sponsor(mysqli $db, string $memberId, string $newSponsor, string $ref): array
{
    $subtree = network_subtree($db, 'sponsor', $memberId, true);
    if (isset($subtree[$newSponsor])) throw new RuntimeException('The new sponsor is inside this Brand Partner\'s own team; nothing was changed.');
    $newAncestors = [$newSponsor => ['depth' => 1, 'leg' => '']];
    $stmt = $db->prepare('SELECT ancestor_id,MIN(depth) depth FROM m_sponsor_closure WHERE member_id=? GROUP BY ancestor_id ORDER BY depth');
    $stmt->bind_param('s', $newSponsor);
    $stmt->execute();
    foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $row) {
        $ancestor = (string)$row['ancestor_id'];
        if (isset($subtree[$ancestor])) throw new RuntimeException('Sponsor loop detected; nothing was changed.');
        if (!isset($newAncestors[$ancestor])) $newAncestors[$ancestor] = ['depth' => (int)$row['depth'] + 1, 'leg' => ''];
    }
    $old = network_outside_paths($db, 'sponsor', array_keys($subtree), $subtree);
    $oldAncestors = array_values(array_unique(array_map(static fn($r) => (string)$r['ancestor_id'], array_filter($old, static fn($r) => (string)$r['member_id'] === $memberId))));
    $removed = network_delete_rows($db, 'sponsor', array_map(static fn($r) => (int)$r['id'], $old));

    $digest = hash('sha256', 'member-change:'.$ref);
    $insert = $db->prepare("INSERT INTO m_sponsor_closure (source_row_id,member_id,ancestor_id,depth,legacy_leg,source_record_sha256) VALUES (?,?,?,?,'',?)");
    $added = 0;
    foreach ($subtree as $node => $depth) {
        foreach ($newAncestors as $ancestor => $meta) {
            $total = $depth + $meta['depth'];
            $sourceRow = 'mcr:'.$ref.':s:'.substr(hash('sha256', $node."\0".$ancestor."\0".$total), 0, 32);
            $insert->bind_param('sssis', $sourceRow, $node, $ancestor, $total, $digest);
            if (!$insert->execute()) throw new RuntimeException('Could not add the new sponsor path for '.$node.'.');
            $added++;
        }
    }
    $rel = $db->prepare('SELECT id FROM m_sponsor_relationships WHERE member_id=? LIMIT 1 FOR UPDATE');
    $rel->bind_param('s', $memberId);
    $rel->execute();
    if ($rel->get_result()->fetch_row()) {
        $up = $db->prepare("UPDATE m_sponsor_relationships SET sponsor_id=?,relationship_status='active',effective_at=NOW() WHERE member_id=?");
        $up->bind_param('ss', $newSponsor, $memberId);
        if (!$up->execute()) throw new RuntimeException('Could not change the sponsor.');
    } else {
        $sourceRow = 'mcr:'.$ref.':relationship';
        $new = $db->prepare("INSERT INTO m_sponsor_relationships (member_id,sponsor_id,source_row_id,source_record_sha256,relationship_status,effective_at) VALUES (?,?,?,?,'active',NOW())");
        $new->bind_param('ssss', $memberId, $newSponsor, $sourceRow, $digest);
        if (!$new->execute()) throw new RuntimeException('Could not add the sponsor relationship.');
    }
    network_verify_moved_team($db, 'sponsor', $subtree, $newAncestors);
    return ['members_moved' => count($subtree), 'paths_removed' => $removed, 'paths_added' => $added,
        'old_ancestors' => $oldAncestors, 'new_sponsor' => $newSponsor];
}

/* Move $memberId (and their whole binary team) to $newParent / $newLeg. Same rules as the
   sponsor move; every new path carries the leg of that ancestor the moved team now sits in. */
function network_move_placement(mysqli $db, string $memberId, string $newParent, string $newLeg, string $ref): array
{
    if (!in_array($newLeg, ['L', 'R'], true)) throw new InvalidArgumentException('Leg must be L or R.');
    $subtree = network_subtree($db, 'binary', $memberId, true);
    if (isset($subtree[$newParent])) throw new RuntimeException('The new parent is inside this Brand Partner\'s own binary team; nothing was changed.');
    $newAncestors = [$newParent => ['depth' => 1, 'leg' => $newLeg]];
    $stmt = $db->prepare('SELECT ancestor_id,MIN(leg) leg,MIN(depth) depth FROM m_binary_closure WHERE member_id=? GROUP BY ancestor_id ORDER BY depth');
    $stmt->bind_param('s', $newParent);
    $stmt->execute();
    foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $row) {
        $ancestor = (string)$row['ancestor_id'];
        if (isset($subtree[$ancestor])) throw new RuntimeException('Placement loop detected; nothing was changed.');
        if (!isset($newAncestors[$ancestor])) $newAncestors[$ancestor] = ['depth' => (int)$row['depth'] + 1, 'leg' => (string)$row['leg']];
    }
    $old = network_outside_paths($db, 'binary', array_keys($subtree), $subtree);
    $oldAncestors = array_values(array_unique(array_map(static fn($r) => (string)$r['ancestor_id'], array_filter($old, static fn($r) => (string)$r['member_id'] === $memberId))));
    $removed = network_delete_rows($db, 'binary', array_map(static fn($r) => (int)$r['id'], $old));

    $digest = hash('sha256', 'member-change:'.$ref);
    $insert = $db->prepare('INSERT INTO m_binary_closure (source_row_id,member_id,ancestor_id,leg,depth,source_record_sha256) VALUES (?,?,?,?,?,?)');
    $added = 0;
    foreach ($subtree as $node => $depth) {
        foreach ($newAncestors as $ancestor => $meta) {
            $total = $depth + $meta['depth'];
            $leg = $meta['leg'];
            $sourceRow = 'mcr:'.$ref.':b:'.substr(hash('sha256', $node."\0".$ancestor."\0".$total), 0, 32);
            $insert->bind_param('ssssis', $sourceRow, $node, $ancestor, $leg, $total, $digest);
            if (!$insert->execute()) throw new RuntimeException('Could not add the new placement path for '.$node.'.');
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
        $sourceRow = 'mcr:'.$ref.':position';
        $new = $db->prepare("INSERT INTO m_binary_positions (member_id,parent_id,leg,source_row_id,source_record_sha256,position_status,effective_at) VALUES (?,?,?,?,?,'active',NOW())");
        $new->bind_param('sssss', $memberId, $newParent, $newLeg, $sourceRow, $digest);
        if (!$new->execute()) throw new RuntimeException('Could not add the binary position.');
    }
    network_verify_moved_team($db, 'binary', $subtree, $newAncestors);
    return ['members_moved' => count($subtree), 'paths_removed' => $removed, 'paths_added' => $added,
        'old_ancestors' => $oldAncestors, 'new_parent' => $newParent, 'new_leg' => $newLeg];
}

/* After a move: every member of the moved team must have exactly one path to each new
   ancestor, at the right depth (and leg for binary), and no path to anyone else outside the
   team. Throws so the caller's transaction rolls back. */
function network_verify_moved_team(mysqli $db, string $tree, array $subtree, array $newAncestors): void
{
    $rows = network_outside_paths($db, $tree, array_keys($subtree), $subtree);
    $seen = [];
    foreach ($rows as $row) {
        $node = (string)$row['member_id'];
        $ancestor = (string)$row['ancestor_id'];
        if (!isset($newAncestors[$ancestor])) throw new RuntimeException('Closure check failed: '.$node.' still has a path to '.$ancestor.'. Nothing was changed.');
        $expectedDepth = $subtree[$node] + $newAncestors[$ancestor]['depth'];
        if ((int)$row['depth'] !== $expectedDepth) throw new RuntimeException('Closure check failed: '.$node.' to '.$ancestor.' has depth '.$row['depth'].', expected '.$expectedDepth.'. Nothing was changed.');
        if ($tree === 'binary' && (string)$row['leg'] !== $newAncestors[$ancestor]['leg']) throw new RuntimeException('Closure check failed: wrong leg for '.$node.' under '.$ancestor.'. Nothing was changed.');
        $key = $node."\0".$ancestor;
        if (isset($seen[$key])) throw new RuntimeException('Closure check failed: duplicate path '.$node.' to '.$ancestor.'. Nothing was changed.');
        $seen[$key] = true;
    }
    if (count($seen) !== count($subtree) * count($newAncestors)) throw new RuntimeException('Closure check failed: missing paths after the move. Nothing was changed.');
}

/* ---------------------------------------------------------------- integrity check */

/* Ancestors of $memberId recomputed from the parent pointers (m_sponsor_relationships or
   m_binary_positions), nearest first: [ancestorId => ['depth'=>int,'leg'=>'L'|'R'|'']]. */
function network_closure_expected(mysqli $db, string $tree, string $memberId, int $maxDepth = 5000): array
{
    if ($tree === 'binary') {
        $stmt = $db->prepare("SELECT parent_id up,leg FROM m_binary_positions WHERE member_id=? AND position_status='active' LIMIT 1");
    } elseif ($tree === 'sponsor') {
        $stmt = $db->prepare("SELECT sponsor_id up,'' leg FROM m_sponsor_relationships WHERE member_id=? LIMIT 1");
    } else {
        throw new InvalidArgumentException('Tree must be sponsor or binary.');
    }
    $out = [];
    $node = $memberId;
    for ($depth = 1; $depth <= $maxDepth; $depth++) {
        $stmt->bind_param('s', $node);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        if (!$row) break;
        $up = (string)$row['up'];
        if ($up === '') break;
        if ($up === $memberId || isset($out[$up])) throw new RuntimeException('The '.$tree.' tree has a loop at '.$up.'.');
        /* A binary path records which leg of the ancestor the member sits in: the leg of
           the child of that ancestor on the way down, which is the row just read. */
        $leg = $tree === 'binary' ? (string)$row['leg'] : '';
        $out[$up] = ['depth' => $depth, 'leg' => $leg];
        $node = $up;
    }
    return $out;
}

/* Compare closure rows with the parent pointers for these members. Returns a list of
   human-readable problems; an empty list means the closure is exact. */
function network_closure_check(mysqli $db, string $tree, array $memberIds): array
{
    $table = network_closure_table($tree);
    $legColumn = $tree === 'binary' ? 'leg' : "'' leg";
    $problems = [];
    $stmt = $db->prepare("SELECT ancestor_id,depth,{$legColumn} FROM {$table} WHERE member_id=?");
    foreach (array_values(array_unique(array_map('strval', $memberIds))) as $memberId) {
        try {
            $expected = network_closure_expected($db, $tree, $memberId);
        } catch (Throwable $e) {
            $problems[] = $e->getMessage();
            continue;
        }
        $stmt->bind_param('s', $memberId);
        $stmt->execute();
        $actual = [];
        foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $row) {
            $ancestor = (string)$row['ancestor_id'];
            if (isset($actual[$ancestor])) { $problems[] = "{$memberId}: more than one {$tree} path to {$ancestor}"; continue; }
            $actual[$ancestor] = ['depth' => (int)$row['depth'], 'leg' => (string)$row['leg']];
        }
        foreach ($expected as $ancestor => $meta) {
            if (!isset($actual[$ancestor])) { $problems[] = "{$memberId}: missing {$tree} path to {$ancestor} (depth {$meta['depth']})"; continue; }
            if ($actual[$ancestor]['depth'] !== $meta['depth']) $problems[] = "{$memberId}: {$tree} path to {$ancestor} has depth {$actual[$ancestor]['depth']}, expected {$meta['depth']}";
            if ($tree === 'binary' && $actual[$ancestor]['leg'] !== $meta['leg']) $problems[] = "{$memberId}: binary path to {$ancestor} has leg {$actual[$ancestor]['leg']}, expected {$meta['leg']}";
        }
        foreach ($actual as $ancestor => $meta) {
            if (!isset($expected[$ancestor])) $problems[] = "{$memberId}: extra {$tree} path to {$ancestor} (depth {$meta['depth']})";
        }
    }
    return $problems;
}
