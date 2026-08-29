<?php
declare(strict_types=1);

require_once __DIR__.'/legacy_preservation.php';

function network_enroll_distributor(mysqli $db, array $input, string $operator): array
{
    $memberId = strtoupper(trim((string)($input['member_id'] ?? '')));
    if ($memberId === '') $memberId = 'UPD-'.strtoupper(bin2hex(random_bytes(6)));
    if (!preg_match('/^[A-Z0-9_-]{5,40}$/', $memberId)) return [false, 'Member ID must be 5-40 letters, numbers, hyphens, or underscores.'];
    $email = strtolower(trim((string)($input['email'] ?? '')));
    $name = trim((string)($input['name'] ?? ''));
    $phone = trim((string)($input['phone'] ?? ''));
    $sponsor = trim((string)($input['sponsor_id'] ?? ''));
    $parent = trim((string)($input['parent_id'] ?? ''));
    $leg = strtoupper(trim((string)($input['leg'] ?? '')));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $name === '') return [false, 'A valid email and name are required.'];
    if ($sponsor === '' || $parent === '' || !in_array($leg, ['L','R'], true)) return [false, 'Sponsor, binary parent, and L/R leg are required.'];
    if (!$db->begin_transaction()) return [false, 'Could not start enrollment.'];
    try {
        $emailCheck = $db->prepare("SELECT 1 FROM m_people WHERE account_kind='distributor' AND canonical_email=? AND status='active' LIMIT 1 FOR UPDATE");
        $emailCheck->bind_param('s', $email);$emailCheck->execute();
        if ($emailCheck->get_result()->fetch_row()) throw new RuntimeException('That email already has an active distributor account.');
        foreach ([$sponsor, $parent] as $requiredId) {
            $check = $db->prepare("SELECT 1 FROM m_people WHERE legacy_distributor_id=? AND account_kind='distributor' AND status='active' LIMIT 1 FOR UPDATE");
            $check->bind_param('s', $requiredId);
            $check->execute();
            if (!$check->get_result()->fetch_row()) throw new RuntimeException('Sponsor and parent must be active distributors.');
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
        $ancestors = $db->prepare('SELECT ancestor_id,depth FROM m_sponsor_closure WHERE member_id=? ORDER BY depth');
        $ancestors->bind_param('s', $sponsor); $ancestors->execute(); $rows=$ancestors->get_result();
        while($row=$rows->fetch_assoc()){
            $ancestor=(string)$row['ancestor_id'];$depth=(int)$row['depth']+1;$ref='modern-sponsor:'.$memberId.':'.$depth.':'.substr(hash('sha256',$ancestor),0,10);
            $insert=$db->prepare("INSERT IGNORE INTO m_sponsor_closure (source_row_id,member_id,ancestor_id,depth,legacy_leg,source_record_sha256) VALUES (?,?,?,?,'',?)");
            $insert->bind_param('sssis',$ref,$memberId,$ancestor,$depth,$digest);if(!$insert->execute())throw new RuntimeException('Could not extend sponsor path.');
        }
        $directBinaryRef='modern-binary:'.$memberId.':1';
        $binary=$db->prepare('INSERT INTO m_binary_closure (source_row_id,member_id,ancestor_id,leg,depth,source_record_sha256) VALUES (?,?,?,?,1,?)');
        $binary->bind_param('sssss',$directBinaryRef,$memberId,$parent,$leg,$digest);if(!$binary->execute())throw new RuntimeException('Could not add binary path.');
        $binaryAncestors=$db->prepare('SELECT ancestor_id,leg,depth FROM m_binary_closure WHERE member_id=? ORDER BY depth');
        $binaryAncestors->bind_param('s',$parent);$binaryAncestors->execute();$rows=$binaryAncestors->get_result();
        while($row=$rows->fetch_assoc()){
            $ancestor=(string)$row['ancestor_id'];$ancestorLeg=(string)$row['leg'];$depth=(int)$row['depth']+1;$ref='modern-binary:'.$memberId.':'.$depth.':'.substr(hash('sha256',$ancestor),0,10);
            $insert=$db->prepare('INSERT IGNORE INTO m_binary_closure (source_row_id,member_id,ancestor_id,leg,depth,source_record_sha256) VALUES (?,?,?,?,?,?)');
            $insert->bind_param('ssssis',$ref,$memberId,$ancestor,$ancestorLeg,$depth,$digest);if(!$insert->execute())throw new RuntimeException('Could not extend binary path.');
        }
        if(!$db->commit())throw new RuntimeException('Enrollment commit failed.');
        return [true,$memberId];
    } catch (Throwable $error) {
        $db->rollback();
        return [false,$error->getMessage()];
    }
}
