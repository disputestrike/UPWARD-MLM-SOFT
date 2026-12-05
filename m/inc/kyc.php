<?php
declare(strict_types=1);

/*
 * SUPPORT package — KYC documents and payout profiles.
 *
 * KYC: a Brand Partner uploads a photo ID and (when support.kyc_require_address is on) a
 * proof of address. Support approves or rejects each document with a reason. No BVN, NIN or
 * other identity number is collected.
 *
 *   kyc_status($db, $personRef)            none|pending|approved|rejected   (interface §4)
 *   kyc_submit_document(), kyc_review(), kyc_documents_for(), kyc_queue(), kyc_counts(), kyc_type_statuses()
 *
 * Payout profile: the bank account commission is paid into. It must be in the partner's own
 * name, the bank is chosen from the admin-managed list for the country (free text only where no
 * list exists), and a nominee/beneficiary can be named. A profile is verified by admin before it
 * is used; with support.payout_profile_two_person on (default) one operator checks it and a
 * different operator verifies it. A verified profile stays in force until a newer one is verified.
 *
 *   payout_profile_verified($db, $personRef)  verified bank account or null  (interface §4)
 *   payout_profile_submit(), payout_profile_review(), payout_profile_revoke(), payout_profile_history(),
 *   payout_profile_queue(), payout_profile_counts(), payout_banks_for(), payout_banks_all(), payout_bank_save()
 */

const KYC_DOC_TYPES = [
    'id_document' => ['label' => 'Photo ID', 'inline' => 'photo ID', 'subtypes' => ['passport' => 'International passport', 'national_id' => 'National ID card', 'drivers_licence' => "Driver's license", 'voters_card' => "Voter's card", 'residence_permit' => 'Residence permit']],
    'proof_of_address' => ['label' => 'Proof of address', 'inline' => 'proof of address', 'subtypes' => ['utility_bill' => 'Utility bill (last 3 months)', 'bank_statement' => 'Bank statement (last 3 months)', 'tenancy' => 'Tenancy agreement', 'government_letter' => 'Government letter']],
];

/* ---------- KYC ---------- */

function kyc_required_types(): array
{
    return support_settings()['kyc_require_address'] ? ['id_document', 'proof_of_address'] : ['id_document'];
}

/** Per document type: approved|pending|rejected|none. */
function kyc_type_statuses(mysqli $db, string $personRef): array
{
    $out = [];
    foreach (array_keys(KYC_DOC_TYPES) as $type) $out[$type] = 'none';
    $stmt = $db->prepare("SELECT doc_type,status FROM m_kyc_documents WHERE person_ref=? AND status<>'superseded' ORDER BY id DESC");
    $stmt->bind_param('s', $personRef);
    $stmt->execute();
    $seen = [];
    foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $row) {
        $type = (string)$row['doc_type'];
        if (!isset($out[$type])) continue;
        $status = (string)$row['status'];
        if ($status === 'approved') { $out[$type] = 'approved'; $seen[$type] = true; continue; }
        if (isset($seen[$type]) || $out[$type] === 'approved') continue;
        if ($status === 'pending') $out[$type] = 'pending';
        elseif ($status === 'rejected' && $out[$type] === 'none') $out[$type] = 'rejected';
    }
    return $out;
}

function kyc_status(mysqli $db, string $personRef): string
{
    if ($personRef === '') return 'none';
    $types = kyc_type_statuses($db, $personRef);
    $required = array_map(static fn($t) => $types[$t], kyc_required_types());
    if (count(array_filter($required, static fn($s) => $s === 'approved')) === count($required)) return 'approved';
    if (in_array('pending', $required, true)) return 'pending';
    if (in_array('rejected', $required, true)) return 'rejected';
    return 'none';
}

function kyc_documents_for(mysqli $db, string $personRef): array
{
    $stmt = $db->prepare('SELECT document.*,file.file_ref,file.original_name,file.mime FROM m_kyc_documents document
        LEFT JOIN m_support_files file ON file.id=document.file_id WHERE document.person_ref=? ORDER BY document.id DESC LIMIT 100');
    $stmt->bind_param('s', $personRef);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

/** $file is an m_support_files row stored with purpose 'kyc' by this partner. */
function kyc_submit_document(mysqli $db, string $personRef, string $docType, string $subtype, array $file): array
{
    if (!isset(KYC_DOC_TYPES[$docType])) return ['ok' => false, 'message' => 'Choose a document type.'];
    if (!isset(KYC_DOC_TYPES[$docType]['subtypes'][$subtype])) return ['ok' => false, 'message' => 'Choose which document you are uploading.'];
    if ($file['purpose'] !== 'kyc' || !hash_equals((string)$file['person_ref'], $personRef)) return ['ok' => false, 'message' => 'The file does not belong to this account.'];
    $person = support_person($db, $personRef);
    if (!$person || $person['account_kind'] !== 'distributor' || $person['status'] !== 'active') return ['ok' => false, 'message' => 'Only an active Brand Partner can submit verification documents.'];
    if (!$db->begin_transaction()) return ['ok' => false, 'message' => 'Could not submit the document.'];
    try {
        /* A new upload replaces earlier pending or rejected uploads of the same type; an approved one stays until this is decided. */
        $supersede = $db->prepare("UPDATE m_kyc_documents SET status='superseded' WHERE person_ref=? AND doc_type=? AND status IN ('pending','rejected')");
        $supersede->bind_param('ss', $personRef, $docType);
        $supersede->execute();
        $fileId = (int)$file['id'];
        $stmt = $db->prepare("INSERT INTO m_kyc_documents (person_ref,doc_type,doc_subtype,file_id,status) VALUES (?,?,?,?,'pending')");
        $stmt->bind_param('sssi', $personRef, $docType, $subtype, $fileId);
        if (!$stmt->execute()) throw new RuntimeException('kyc_insert_failed');
        $id = (int)$db->insert_id;
        support_audit($db, 'kyc', $id, $personRef, 'submitted', 'member', $personRef, $docType.':'.$subtype);
        if (!$db->commit()) throw new RuntimeException('kyc_commit_failed');
    } catch (Throwable $error) {
        $db->rollback();
        return ['ok' => false, 'message' => 'Could not submit the document.'];
    }
    return ['ok' => true, 'message' => KYC_DOC_TYPES[$docType]['label'].' received. Our team will review it and email you the result.', 'id' => $id];
}

/** Approve or reject one pending document. Rejection needs a reason the partner will read. */
function kyc_review(mysqli $db, int $documentId, string $decision, string $reason, string $operatorId): array
{
    if ($operatorId === '') return ['ok' => false, 'message' => 'Named operator sign-in is required.'];
    if (!in_array($decision, ['approved', 'rejected'], true)) return ['ok' => false, 'message' => 'Choose approve or reject.'];
    $reason = support_text($reason, 255);
    if ($decision === 'rejected' && mb_strlen($reason) < 5) return ['ok' => false, 'message' => 'Give the partner a reason for the rejection (at least 5 characters).'];
    if (!$db->begin_transaction()) return ['ok' => false, 'message' => 'Could not record the decision.'];
    try {
        $stmt = $db->prepare('SELECT * FROM m_kyc_documents WHERE id=? LIMIT 1 FOR UPDATE');
        $stmt->bind_param('i', $documentId);
        $stmt->execute();
        $document = $stmt->get_result()->fetch_assoc();
        if (!$document) throw new DomainException('Document not found.');
        if ($document['status'] !== 'pending') throw new DomainException('Only a pending document can be reviewed.');
        $update = $db->prepare("UPDATE m_kyc_documents SET status=?,reason=?,reviewed_by=?,reviewed_at=NOW() WHERE id=? AND status='pending'");
        $update->bind_param('sssi', $decision, $reason, $operatorId, $documentId);
        $update->execute();
        if ($update->affected_rows !== 1) throw new RuntimeException('kyc_review_race');
        if ($decision === 'approved') {
            $old = $db->prepare("UPDATE m_kyc_documents SET status='superseded' WHERE person_ref=? AND doc_type=? AND status='approved' AND id<>?");
            $personRef = (string)$document['person_ref'];
            $docType = (string)$document['doc_type'];
            $old->bind_param('ssi', $personRef, $docType, $documentId);
            $old->execute();
        }
        support_audit($db, 'kyc', $documentId, (string)$document['person_ref'], $decision, 'staff', $operatorId, $reason);
        if (!$db->commit()) throw new RuntimeException('kyc_review_commit_failed');
    } catch (DomainException $error) {
        $db->rollback();
        return ['ok' => false, 'message' => $error->getMessage()];
    } catch (Throwable $error) {
        $db->rollback();
        return ['ok' => false, 'message' => 'Could not record the decision.'];
    }
    $label = KYC_DOC_TYPES[(string)$document['doc_type']]['label'] ?? 'Document';
    $inline = KYC_DOC_TYPES[(string)$document['doc_type']]['inline'] ?? 'document';
    $complete = $decision === 'approved' && kyc_status($db, (string)$document['person_ref']) === 'approved';
    $m = kyc_status_message($label, $inline, $decision, $reason, $complete);
    support_notify_member($db, (string)$document['person_ref'], 'account_kyc_status', $m['subject'], $m['body'], $m['cta'],
        'kyc-result:'.$documentId.':'.$decision, $m['opts']);
    return ['ok' => true, 'message' => $label.' '.$decision.'.'];
}

/* Returns the verification decision email fields from reviewed values. */
function kyc_status_message(string $label, string $inline, string $decision, string $reason, bool $complete): array
{
    $body = $decision === 'approved'
        ? 'Your '.esc($inline).' has been approved.'.($complete ? ' Your verification is complete.' : '')
        : 'Your '.esc($inline).' could not be approved: '.esc($reason).' Please upload a new copy in your Business Center.';
    return ['subject' => 'Verification update: '.$label.' '.$decision, 'body' => $body,
        'cta' => ['label' => 'Open verification', 'path' => '/m/business-kyc.php'], 'opts' => []];
}

/** Admin KYC queue. $status: pending|approved|rejected|superseded; $q matches member ID, name or person ref. */
function kyc_queue(mysqli $db, string $status = 'pending', int $limit = 100, string $q = ''): array
{
    $limit = max(1, min(500, $limit));
    if (!in_array($status, ['pending', 'approved', 'rejected', 'superseded'], true)) $status = 'pending';
    $order = $status === 'pending' ? 'document.submitted_at ASC,document.id ASC' : 'document.reviewed_at DESC,document.id DESC';
    $where = 'document.status=?';
    $types = 's';
    $params = [$status];
    $q = trim($q);
    if ($q !== '') {
        $like = '%'.addcslashes($q, '%_\\').'%';
        $where .= ' AND (person.legacy_distributor_id=? OR document.person_ref=? OR person.display_name LIKE ?)';
        $types .= 'sss';
        array_push($params, $q, $q, $like);
    }
    $stmt = $db->prepare("SELECT document.*,person.legacy_distributor_id,person.display_name,file.file_ref,file.mime FROM m_kyc_documents document
        LEFT JOIN m_people person ON person.person_ref=document.person_ref LEFT JOIN m_support_files file ON file.id=document.file_id
        WHERE {$where} ORDER BY {$order} LIMIT {$limit}");
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

function kyc_counts(mysqli $db): array
{
    $counts = ['pending' => 0, 'approved' => 0, 'rejected' => 0];
    $result = $db->query("SELECT status,COUNT(*) n FROM m_kyc_documents WHERE status IN ('pending','approved','rejected') GROUP BY status");
    if ($result) while ($row = $result->fetch_assoc()) $counts[(string)$row['status']] = (int)$row['n'];
    return $counts;
}

/* ---------- payout banks ---------- */

/** Every bank on every country list, for the admin editor. */
function payout_banks_all(mysqli $db): array
{
    $result = $db->query('SELECT * FROM m_payout_banks ORDER BY country_code,bank_name');
    return $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
}

function payout_banks_for(mysqli $db, string $countryCode, bool $enabledOnly = true): array
{
    $sql = 'SELECT * FROM m_payout_banks WHERE country_code=?'.($enabledOnly ? ' AND enabled=1' : '').' ORDER BY bank_name';
    $stmt = $db->prepare($sql);
    $stmt->bind_param('s', $countryCode);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

function payout_bank_save(mysqli $db, int $id, string $countryCode, string $name, string $code, bool $enabled, string $operatorId): array
{
    if ($operatorId === '') return ['ok' => false, 'message' => 'Named operator sign-in is required.'];
    $countryCode = strtoupper(trim($countryCode));
    $name = support_text($name, 120);
    $code = preg_replace('/[^A-Za-z0-9-]/', '', $code) ?? '';
    if (!preg_match('/^[A-Z]{2}$/', $countryCode) || mb_strlen($name) < 2) return ['ok' => false, 'message' => 'Enter a country code and bank name.'];
    $enabledInt = $enabled ? 1 : 0;
    try {
        if ($id > 0) {
            $stmt = $db->prepare('UPDATE m_payout_banks SET country_code=?,bank_name=?,bank_code=?,enabled=?,updated_by=? WHERE id=?');
            $stmt->bind_param('sssisi', $countryCode, $name, $code, $enabledInt, $operatorId, $id);
        } else {
            $stmt = $db->prepare('INSERT INTO m_payout_banks (country_code,bank_name,bank_code,enabled,updated_by) VALUES (?,?,?,?,?)');
            $stmt->bind_param('sssis', $countryCode, $name, $code, $enabledInt, $operatorId);
        }
        if (!$stmt->execute()) return ['ok' => false, 'message' => 'That bank is already listed for this country.'];
    } catch (mysqli_sql_exception $error) {
        return ['ok' => false, 'message' => 'That bank is already listed for this country.'];
    }
    $bankId = $id > 0 ? $id : (int)$db->insert_id;
    support_audit($db, 'payout_bank', $bankId, '', $id > 0 ? 'edited' : 'added', 'staff', $operatorId, $countryCode.' '.$name.' '.$code.($enabled ? '' : ' (disabled)'));
    return ['ok' => true, 'message' => 'Bank list updated.'];
}

/* ---------- payout profiles ---------- */

function payout_name_tokens(string $name): array
{
    $name = strtolower(preg_replace('/[^A-Za-z ]/', ' ', $name) ?? '');
    return array_values(array_unique(array_filter(explode(' ', $name), static fn($t) => strlen($t) >= 2)));
}

/** Share of the partner's registered name words present in the account name (0..1): a hint for the reviewer. */
function payout_name_match(string $registeredName, string $accountName): float
{
    $registered = payout_name_tokens($registeredName);
    if (!$registered) return 0.0;
    $account = payout_name_tokens($accountName);
    return count(array_intersect($registered, $account)) / count($registered);
}

function payout_profile_submit(mysqli $db, string $personRef, array $data, ?array $proofFile = null): array
{
    $person = support_person($db, $personRef);
    if (!$person || $person['account_kind'] !== 'distributor' || $person['status'] !== 'active') return ['ok' => false, 'message' => 'Only an active Brand Partner can add a payout account.'];
    $countryCode = strtoupper(trim((string)($data['country_code'] ?? '')));
    $stmt = $db->prepare('SELECT country_code,name FROM m_countries WHERE country_code=? AND enabled=1 LIMIT 1');
    $stmt->bind_param('s', $countryCode);
    $stmt->execute();
    if (!$stmt->get_result()->fetch_assoc()) return ['ok' => false, 'message' => 'Choose the country your bank account is in.'];
    $banks = payout_banks_for($db, $countryCode);
    if ($banks) {
        $bankId = (int)($data['bank_id'] ?? 0);
        $bank = null;
        foreach ($banks as $row) if ((int)$row['id'] === $bankId) $bank = $row;
        if (!$bank) return ['ok' => false, 'message' => 'Choose your bank from the list.'];
        $bankName = (string)$bank['bank_name'];
        $bankCode = (string)$bank['bank_code'];
    } else {
        $bankName = support_text((string)($data['bank_name'] ?? ''), 120);
        $bankCode = substr(preg_replace('/[^A-Za-z0-9-]/', '', (string)($data['bank_code'] ?? '')) ?? '', 0, 40);
        if (mb_strlen($bankName) < 2) return ['ok' => false, 'message' => 'Enter your bank name.'];
        if (strlen($bankCode) < 3) return ['ok' => false, 'message' => 'Enter the bank routing, sort or SWIFT code.'];
    }
    $accountName = support_text((string)($data['account_name'] ?? ''), 190);
    $accountNumber = preg_replace('/[\s-]/', '', (string)($data['account_number'] ?? '')) ?? '';
    if (mb_strlen($accountName) < 3) return ['ok' => false, 'message' => 'Enter the account name exactly as the bank shows it.'];
    if ($countryCode === 'NG' && !preg_match('/^\d{10}$/', $accountNumber)) return ['ok' => false, 'message' => 'A Nigerian account number (NUBAN) has 10 digits.'];
    if (!preg_match('/^[A-Za-z0-9]{4,34}$/', $accountNumber)) return ['ok' => false, 'message' => 'Enter a valid account number.'];
    if (($data['confirm_account_number'] ?? null) !== null && (preg_replace('/[\s-]/', '', (string)$data['confirm_account_number']) ?? '') !== $accountNumber) {
        return ['ok' => false, 'message' => 'The two account numbers do not match.'];
    }
    if (empty($data['own_name'])) return ['ok' => false, 'message' => 'Confirm the account is in your own name. Commission is only paid to your own account.'];
    $nomineeName = support_text((string)($data['nominee_name'] ?? ''), 190);
    $nomineeRelationship = support_text((string)($data['nominee_relationship'] ?? ''), 60);
    $nomineePhone = substr(preg_replace('/[^0-9+ ]/', '', (string)($data['nominee_phone'] ?? '')) ?? '', 0, 40);
    if ($nomineeName !== '' && $nomineeRelationship === '') return ['ok' => false, 'message' => 'Enter how your nominee is related to you.'];
    /* United States: the taxpayer number for the yearly information return (SSN or EIN), stored encrypted, shown as last four */
    $taxIdEnc = null; $taxIdLast4 = ''; $taxIdKind = '';
    $taxRaw = (string)($data['tax_id'] ?? '');
    if ($countryCode === 'US' && trim($taxRaw) !== '') {
        $digits = function_exists('tax_id_normalise') ? tax_id_normalise($taxRaw) : '';
        if ($digits === '') return ['ok' => false, 'message' => 'A US taxpayer number has nine digits (SSN 123-45-6789 or EIN 12-3456789).'];
        $taxIdKind = (string)($data['tax_id_kind'] ?? '') === 'EIN' ? 'EIN' : 'SSN';
        $taxIdEnc = tax_id_encrypt($digits); $taxIdLast4 = substr($digits, -4);
    }
    if ($proofFile !== null && ($proofFile['purpose'] !== 'payout' || !hash_equals((string)$proofFile['person_ref'], $personRef))) return ['ok' => false, 'message' => 'The file does not belong to this account.'];
    $proofId = $proofFile ? (int)$proofFile['id'] : null;
    if (!$db->begin_transaction()) return ['ok' => false, 'message' => 'Could not save the payout account.'];
    try {
        $supersede = $db->prepare("UPDATE m_payout_profiles SET status='superseded' WHERE person_ref=? AND status IN ('pending','checked')");
        $supersede->bind_param('s', $personRef);
        $supersede->execute();
        $ref = 'PP-'.strtoupper(bin2hex(random_bytes(6)));
        $insert = $db->prepare("INSERT INTO m_payout_profiles (profile_ref,person_ref,country_code,bank_name,bank_code,account_name,account_number,nominee_name,nominee_relationship,nominee_phone,proof_file_id,status)
            VALUES (?,?,?,?,?,?,?,?,?,?,?,'pending')");
        $insert->bind_param('ssssssssssi', $ref, $personRef, $countryCode, $bankName, $bankCode, $accountName, $accountNumber, $nomineeName, $nomineeRelationship, $nomineePhone, $proofId);
        if (!$insert->execute()) throw new RuntimeException('payout_profile_insert_failed');
        $id = (int)$db->insert_id;
        if ($taxIdEnc !== null) {
            $tax = $db->prepare('UPDATE m_payout_profiles SET tax_id_enc=?,tax_id_last4=?,tax_id_kind=? WHERE id=?');
            $tax->bind_param('sssi', $taxIdEnc, $taxIdLast4, $taxIdKind, $id);
            if (!$tax->execute()) throw new RuntimeException('payout_profile_tax_failed');
        }
        support_audit($db, 'payout_profile', $id, $personRef, 'submitted', 'member', $personRef, $countryCode.' '.$bankName.' ****'.substr($accountNumber, -4));
        if (!$db->commit()) throw new RuntimeException('payout_profile_commit_failed');
    } catch (Throwable $error) {
        $db->rollback();
        return ['ok' => false, 'message' => 'Could not save the payout account.'];
    }
    return ['ok' => true, 'message' => 'Payout account saved and sent for verification. Until it is verified, payouts go to your last verified account (if any).', 'id' => $id, 'profile_ref' => $ref];
}

/**
 * $action: 'check' (first operator), 'verify' (second operator, different from the checker
 * when two-person review is on) or 'reject' (needs a reason).
 */
function payout_profile_review(mysqli $db, int $profileId, string $action, string $operatorId, string $reason = ''): array
{
    if ($operatorId === '') return ['ok' => false, 'message' => 'Named operator sign-in is required.'];
    if (!in_array($action, ['check', 'verify', 'reject'], true)) return ['ok' => false, 'message' => 'Unknown action.'];
    $settings = support_settings();
    $reason = support_text($reason, 255);
    if ($action === 'reject' && mb_strlen($reason) < 5) return ['ok' => false, 'message' => 'Give the partner a reason for the rejection (at least 5 characters).'];
    if (!$db->begin_transaction()) return ['ok' => false, 'message' => 'Could not record the decision.'];
    try {
        $stmt = $db->prepare('SELECT * FROM m_payout_profiles WHERE id=? LIMIT 1 FOR UPDATE');
        $stmt->bind_param('i', $profileId);
        $stmt->execute();
        $profile = $stmt->get_result()->fetch_assoc();
        if (!$profile) throw new DomainException('Payout account not found.');
        $personRef = (string)$profile['person_ref'];
        $status = (string)$profile['status'];
        /* Two-person review cannot be switched off in production. */
        $twoPerson = $settings['payout_profile_two_person'] || (function_exists('app_is_production') && app_is_production());
        if ($action === 'verify') {
            /* Commission goes only to the partner's own account: the account name must contain at
               least half of the registered name, or the reviewer records why it differs (audited). */
            $nameQ = $db->prepare('SELECT display_name FROM m_people WHERE person_ref=? LIMIT 1');
            $nameQ->bind_param('s', $personRef); $nameQ->execute();
            $registered = (string)($nameQ->get_result()->fetch_assoc()['display_name'] ?? '');
            if (payout_name_match($registered, (string)$profile['account_name']) < 0.5 && mb_strlen($reason) < 15) {
                throw new DomainException('The account name does not match the partner\'s registered name. Verify only with a written reason (at least 15 characters), for example a married name shown on the KYC document.');
            }
            /* The same bank account cannot be verified for two partners. */
            $acct = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string)$profile['account_number']) ?? '');
            $dupe = $db->prepare("SELECT person_ref,account_number,bank_code,bank_name FROM m_payout_profiles WHERE status='verified' AND person_ref<>? AND country_code=?");
            $cc = (string)$profile['country_code'];
            $dupe->bind_param('ss', $personRef, $cc); $dupe->execute();
            $res = $dupe->get_result();
            while ($other = $res->fetch_assoc()) {
                $sameBank = ((string)$other['bank_code'] !== '' && strcasecmp((string)$other['bank_code'], (string)$profile['bank_code']) === 0)
                    || strcasecmp(trim((string)$other['bank_name']), trim((string)$profile['bank_name'])) === 0;
                if ($sameBank && strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string)$other['account_number']) ?? '') === $acct) {
                    throw new DomainException('This bank account is already verified for another Brand Partner. Each partner is paid only to their own account.');
                }
            }
        }
        if ($action === 'check') {
            if (!$twoPerson) throw new DomainException('Two-person review is switched off; verify directly.');
            if ($status !== 'pending') throw new DomainException('Only a pending payout account can be checked.');
            if ($settings['payout_profile_requires_kyc'] && kyc_status($db, $personRef) !== 'approved') throw new DomainException('Approve the partner\'s KYC documents first.');
            $update = $db->prepare("UPDATE m_payout_profiles SET status='checked',checked_by=?,checked_at=NOW() WHERE id=? AND status='pending'");
            $update->bind_param('si', $operatorId, $profileId);
        } elseif ($action === 'verify') {
            if ($twoPerson) {
                if ($status !== 'checked') throw new DomainException('A first operator must check this payout account before it can be verified.');
                if (hash_equals((string)$profile['checked_by'], $operatorId)) throw new DomainException('Maker-checker: a different operator must verify the account you checked.');
            } elseif (!in_array($status, ['pending', 'checked'], true)) {
                throw new DomainException('Only a pending payout account can be verified.');
            }
            if ($settings['payout_profile_requires_kyc'] && kyc_status($db, $personRef) !== 'approved') throw new DomainException('Approve the partner\'s KYC documents first.');
            $update = $db->prepare("UPDATE m_payout_profiles SET status='verified',verified_by=?,verified_at=NOW() WHERE id=? AND status IN ('pending','checked')");
            $update->bind_param('si', $operatorId, $profileId);
        } else {
            if (!in_array($status, ['pending', 'checked'], true)) throw new DomainException('Only a pending payout account can be rejected.');
            $update = $db->prepare("UPDATE m_payout_profiles SET status='rejected',rejected_by=?,rejected_at=NOW(),reason=? WHERE id=? AND status IN ('pending','checked')");
            $update->bind_param('ssi', $operatorId, $reason, $profileId);
        }
        $update->execute();
        if ($update->affected_rows !== 1) throw new RuntimeException('payout_profile_race');
        if ($action === 'verify') {
            $old = $db->prepare("UPDATE m_payout_profiles SET status='superseded' WHERE person_ref=? AND status='verified' AND id<>?");
            $old->bind_param('si', $personRef, $profileId);
            $old->execute();
        }
        support_audit($db, 'payout_profile', $profileId, $personRef, $action === 'check' ? 'checked' : ($action === 'verify' ? 'verified' : 'rejected'), 'staff', $operatorId, $reason);
        if (!$db->commit()) throw new RuntimeException('payout_profile_commit_failed');
    } catch (DomainException $error) {
        $db->rollback();
        return ['ok' => false, 'message' => $error->getMessage()];
    } catch (Throwable $error) {
        $db->rollback();
        return ['ok' => false, 'message' => 'Could not record the decision.'];
    }
    if ($action !== 'check') {
        $m = payout_profile_message($action, (string)$profile['bank_name'], (string)$profile['account_number'], $reason);
        support_notify_member($db, $personRef, 'account_payout_profile', $m['subject'], $m['body'], $m['cta'],
            'payout-profile:'.$profileId.':'.$action, $m['opts']);
    }
    return ['ok' => true, 'message' => $action === 'check' ? 'Checked. A second operator must now verify it.' : ($action === 'verify' ? 'Payout account verified.' : 'Payout account rejected.')];
}

/* Returns the payout profile review email fields from account details. */
function payout_profile_message(string $action, string $bankName, string $accountNumber, string $reason): array
{
    $masked = esc($bankName).' account ending '.esc(substr($accountNumber, -4));
    $body = $action === 'verify'
        ? 'Your payout account ('.$masked.') is verified. Future payouts will be paid into it.'
        : 'Your payout account ('.$masked.') could not be verified: '.esc($reason).' Please update it in your Business Center.';
    return ['subject' => $action === 'verify' ? 'Payout account verified' : 'Payout account needs attention', 'body' => $body,
        'cta' => ['label' => 'Open payout account', 'path' => '/m/business-profile.php'], 'opts' => []];
}

/**
 * Withdraws a verified payout account (for example the partner reports it closed or compromised).
 * Payouts stop until a new account is verified. Needs a reason; audited and emailed.
 */
function payout_profile_revoke(mysqli $db, int $profileId, string $operatorId, string $reason): array
{
    if ($operatorId === '') return ['ok' => false, 'message' => 'Named operator sign-in is required.'];
    $reason = support_text($reason, 255);
    if (mb_strlen($reason) < 5) return ['ok' => false, 'message' => 'Give a reason for withdrawing the account (at least 5 characters).'];
    if (!$db->begin_transaction()) return ['ok' => false, 'message' => 'Could not withdraw the payout account.'];
    try {
        $stmt = $db->prepare('SELECT * FROM m_payout_profiles WHERE id=? LIMIT 1 FOR UPDATE');
        $stmt->bind_param('i', $profileId);
        $stmt->execute();
        $profile = $stmt->get_result()->fetch_assoc();
        if (!$profile) throw new DomainException('Payout account not found.');
        if ($profile['status'] !== 'verified') throw new DomainException('Only a verified payout account can be withdrawn.');
        $update = $db->prepare("UPDATE m_payout_profiles SET status='revoked',rejected_by=?,rejected_at=NOW(),reason=? WHERE id=? AND status='verified'");
        $update->bind_param('ssi', $operatorId, $reason, $profileId);
        $update->execute();
        if ($update->affected_rows !== 1) throw new RuntimeException('payout_profile_race');
        support_audit($db, 'payout_profile', $profileId, (string)$profile['person_ref'], 'revoked', 'staff', $operatorId, $reason);
        if (!$db->commit()) throw new RuntimeException('payout_profile_commit_failed');
    } catch (DomainException $error) {
        $db->rollback();
        return ['ok' => false, 'message' => $error->getMessage()];
    } catch (Throwable $error) {
        $db->rollback();
        return ['ok' => false, 'message' => 'Could not withdraw the payout account.'];
    }
    $m = payout_profile_withdrawn_message((string)$profile['bank_name'], (string)$profile['account_number'], $reason);
    support_notify_member($db, (string)$profile['person_ref'], 'account_payout_profile', $m['subject'], $m['body'], $m['cta'],
        'payout-profile:'.$profileId.':revoke', $m['opts']);
    return ['ok' => true, 'message' => 'Payout account withdrawn. Payouts stop until a new account is verified.'];
}

/* Returns the withdrawn payout account email fields from account details. */
function payout_profile_withdrawn_message(string $bankName, string $accountNumber, string $reason): array
{
    $masked = esc($bankName).' account ending '.esc(substr($accountNumber, -4));
    return ['subject' => 'Payout account withdrawn',
        'body' => 'Your payout account ('.$masked.') can no longer be used for payouts: '.esc($reason).' Please add a new payout account in your Business Center.',
        'cta' => ['label' => 'Open payout account', 'path' => '/m/business-profile.php'], 'opts' => []];
}

/** Interface §4: the verified bank account in the partner's own name, or null. */
function payout_profile_verified(mysqli $db, string $personRef): ?array
{
    if ($personRef === '') return null;
    $stmt = $db->prepare("SELECT account_name,account_number,bank_name,bank_code,country_code,verified_at
        FROM m_payout_profiles WHERE person_ref=? AND status='verified' ORDER BY verified_at DESC,id DESC LIMIT 1");
    $stmt->bind_param('s', $personRef);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc() ?: null;
}

function payout_profile_history(mysqli $db, string $personRef, int $limit = 20): array
{
    $limit = max(1, min(200, $limit));
    $stmt = $db->prepare("SELECT * FROM m_payout_profiles WHERE person_ref=? ORDER BY id DESC LIMIT {$limit}");
    $stmt->bind_param('s', $personRef);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

/** Admin payout-account queue. $status: open (pending + checked) or one status; $q matches member ID, name or person ref. */
function payout_profile_queue(mysqli $db, string $status = 'open', int $limit = 100, string $q = ''): array
{
    $limit = max(1, min(500, $limit));
    $statuses = $status === 'open' ? ['pending', 'checked'] : [in_array($status, ['pending', 'checked', 'verified', 'rejected', 'superseded', 'revoked'], true) ? $status : 'pending'];
    $placeholders = implode(',', array_fill(0, count($statuses), '?'));
    $where = "profile.status IN ({$placeholders})";
    $params = $statuses;
    $q = trim($q);
    if ($q !== '') {
        $like = '%'.addcslashes($q, '%_\\').'%';
        $where .= ' AND (person.legacy_distributor_id=? OR profile.person_ref=? OR person.display_name LIKE ?)';
        array_push($params, $q, $q, $like);
    }
    $stmt = $db->prepare("SELECT profile.*,person.legacy_distributor_id,person.display_name FROM m_payout_profiles profile
        LEFT JOIN m_people person ON person.person_ref=profile.person_ref WHERE {$where}
        ORDER BY profile.submitted_at ".($status === 'open' ? 'ASC' : 'DESC').",profile.id LIMIT {$limit}");
    $stmt->bind_param(str_repeat('s', count($params)), ...$params);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

function payout_profile_counts(mysqli $db): array
{
    $counts = ['pending' => 0, 'checked' => 0, 'verified' => 0];
    $result = $db->query("SELECT status,COUNT(*) n FROM m_payout_profiles WHERE status IN ('pending','checked','verified') GROUP BY status");
    if ($result) while ($row = $result->fetch_assoc()) $counts[(string)$row['status']] = (int)$row['n'];
    return $counts;
}

function payout_mask(string $accountNumber): string
{
    return strlen($accountNumber) <= 4 ? $accountNumber : str_repeat('•', strlen($accountNumber) - 4).substr($accountNumber, -4);
}
