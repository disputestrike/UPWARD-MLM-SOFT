<?php
declare(strict_types=1);

/*
 * Repairs to the carried-over network, run once after the preservation import (safe to run again):
 *   1. A member whose binary parent does not exist is placed under their sponsor's first open slot
 *      (under the root when the sponsor is unknown), so their volume reaches the people above them.
 *   2. Where more than one member sits in the same slot (same parent and leg), the earliest stays and the
 *      others are placed in the first open slot below that parent, so every slot holds one member.
 * Every move goes through the same move routine the admin uses (closure paths rebuilt and verified) and is
 * written to the member audit as 'legacy-repair'. Prints what it did; exits 0 even when nothing needed doing.
 *   php bin/legacy-repair.php [--dry-run]
 */

if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$root = is_file(__DIR__.'/../m/inc/lib.php') ? (string)realpath(__DIR__.'/..') : '/var/www/html';
require_once $root.'/m/inc/lib.php';
require_once $root.'/m/inc/network.php';
$dry = in_array('--dry-run', $argv ?? [], true);
$db = db();
if (!$db) { echo "legacy-repair: no database\n"; exit(0); }
$rootId = '123456';
$moved = []; $skipped = [];

$place = static function (string $memberId, string $under, string $why) use ($db, $dry, &$moved, &$skipped): void {
    try {
        if (!network_is_active_partner($db, $under)) { $skipped[] = "$memberId: $why, but $under is not an active partner"; return; }
        [$parent, $leg] = network_auto_place($db, $under);
        if ($dry) { $moved[] = "$memberId -> $parent:$leg ($why) [dry run]"; return; }
        $db->begin_transaction();
        try {
            network_move_placement($db, $memberId, $parent, $leg, 'legacy-repair:'.$memberId);
            if (function_exists('members_audit')) members_audit($db, 'member', $memberId, 'placement_repaired', ['parent' => $parent, 'leg' => $leg], $why, 'legacy-repair');
            $db->commit();
            $moved[] = "$memberId -> $parent:$leg ($why)";
        } catch (Throwable $e) { $db->rollback(); throw $e; }
    } catch (Throwable $e) { $skipped[] = "$memberId: ".$e->getMessage(); }
};

/* 1. orphans */
$q = $db->query("SELECT b.member_id, b.parent_id, COALESCE(s.sponsor_id,'') sponsor FROM m_binary_positions b
    LEFT JOIN m_people p ON p.legacy_distributor_id=b.parent_id
    LEFT JOIN m_sponsor_relationships s ON s.member_id=b.member_id AND s.relationship_status='active'
    WHERE b.position_status='active' AND b.parent_id<>'' AND p.person_ref IS NULL AND b.member_id<>'".$db->real_escape_string($rootId)."'");
while ($q && ($r = $q->fetch_assoc())) {
    $under = $r['sponsor'] !== '' && $r['sponsor'] !== $r['member_id'] ? (string)$r['sponsor'] : $rootId;
    $place((string)$r['member_id'], $under, 'binary parent '.$r['parent_id'].' does not exist');
}

/* 2. crowded slots: keep the earliest, re-place the rest below the same parent */
$q = $db->query("SELECT parent_id, leg FROM m_binary_positions WHERE position_status='active' AND parent_id<>'' GROUP BY parent_id, leg HAVING COUNT(*)>1");
$slots = $q ? $q->fetch_all(MYSQLI_ASSOC) : [];
foreach ($slots as $slot) {
    $st = $db->prepare("SELECT member_id FROM m_binary_positions WHERE parent_id=? AND leg=? AND position_status='active' ORDER BY COALESCE(effective_at,'9999-12-31'), id");
    $st->bind_param('ss', $slot['parent_id'], $slot['leg']); $st->execute();
    $members = array_column($st->get_result()->fetch_all(MYSQLI_ASSOC), 'member_id');
    foreach (array_slice($members, 1) as $memberId) {
        $place((string)$memberId, (string)$slot['parent_id'], 'slot '.$slot['parent_id'].':'.$slot['leg'].' held '.count($members).' members');
    }
}
echo "legacy-repair: ".count($moved)." moved, ".count($skipped)." skipped".($dry ? ' (dry run)' : '')."\n";
foreach ($moved as $m) echo "  moved   $m\n";
foreach ($skipped as $s) echo "  skipped $s\n";
exit(0);
