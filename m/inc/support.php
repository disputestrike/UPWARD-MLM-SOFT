<?php
declare(strict_types=1);

/*
 * SUPPORT package — shared library.
 *
 *   Settings          support_settings(), support_settings_save() — owner-editable values under support.* in m_settings
 *   Private files     support_store_upload(), support_file_get(), support_file_by_ref(), support_file_path(),
 *                     support_file_send(), support_file_discard(), support_file_member_can_view(), support_file_staff_can_view()
 *   Audit             support_audit(), support_audit_for(), support_audit_for_person()
 *   Tickets           support_ticket_open(), support_ticket_reply(), support_ticket_close(), support_ticket_reopen(),
 *                     support_ticket_assign(), support_ticket_auto_close(), support_ticket_queue(), support_ticket_counts(),
 *                     support_tickets_for_person()
 *   Announcements     announcement_save(), announcement_set_status(), announcements_for_member(), announcement_mark_read(),
 *                     announcement_read_receipts(), announcements_unread_count(), announcements_admin_list()
 *   Business Center   support_business_nav(), support_business_styles()
 *
 * KYC documents and payout profiles live in m/inc/kyc.php.
 * Uploaded files are stored outside the web root (SUPPORT_UPLOAD_DIR, else beside UPLOAD_DIR) and
 * streamed only to the partner who owns them or to an operator whose role may see them.
 */

const SUPPORT_TICKET_STATUSES = ['open', 'answered', 'closed'];
const SUPPORT_TICKET_PRIORITIES = ['normal', 'high', 'urgent'];
const SUPPORT_UPLOAD_PURPOSES = ['ticket', 'kyc', 'payout'];
const SUPPORT_DEFAULT_CATEGORIES = [
    'Orders and delivery', 'Payments and refunds', 'Commissions and payouts', 'Account and profile',
    'KYC and verification', 'Products', 'Technical problem', 'Other',
];

/* ---------- settings ---------- */

/*
 * Country-limited operators (Admin users › country scope) see only Brand Partners in their
 * countries, here as everywhere else in admin. The partner's country is the member profile
 * country, else the country of their verified payout account; a partner with no known
 * country is outside every limited scope.
 */
function support_person_visible(mysqli $db, string $personRef): bool
{
    $scope = function_exists('members_current_scope') ? members_current_scope() : [];
    if (!$scope) return true;
    $country = '';
    $st = $db->prepare("SELECT legacy_distributor_id FROM m_people WHERE person_ref=? LIMIT 1");
    if ($st) {
        $st->bind_param('s', $personRef); $st->execute();
        $member = (string)($st->get_result()->fetch_assoc()['legacy_distributor_id'] ?? '');
        $t = $db->query("SHOW TABLES LIKE 'm_member_profiles'");
        if ($member !== '' && $t && $t->num_rows > 0) {
            $q = $db->prepare('SELECT country_code FROM m_member_profiles WHERE member_id=? LIMIT 1');
            $q->bind_param('s', $member); $q->execute();
            $country = strtoupper((string)($q->get_result()->fetch_assoc()['country_code'] ?? ''));
        }
    }
    if ($country === '') {
        $q = $db->prepare("SELECT country_code FROM m_payout_profiles WHERE person_ref=? AND status='verified' ORDER BY id DESC LIMIT 1");
        if ($q) { $q->bind_param('s', $personRef); $q->execute(); $country = strtoupper((string)($q->get_result()->fetch_assoc()['country_code'] ?? '')); }
    }
    return $country !== '' && in_array($country, $scope, true);
}

function support_ticket_visible(mysqli $db, string $ref): bool
{
    $ticket = support_ticket_get($db, $ref);
    return !$ticket || support_person_visible($db, (string)$ticket['person_ref']);
}

function support_settings(): array
{
    $categories = function_exists('setting') ? setting('support.ticket_categories', SUPPORT_DEFAULT_CATEGORIES) : SUPPORT_DEFAULT_CATEGORIES;
    if (!is_array($categories)) $categories = SUPPORT_DEFAULT_CATEGORIES;
    $categories = array_values(array_unique(array_filter(array_map(static fn($c) => mb_substr(trim((string)$c), 0, 60), $categories), static fn($c) => $c !== '')));
    if (!$categories) $categories = SUPPORT_DEFAULT_CATEGORIES;
    $flag = static function (string $key, bool $default): bool {
        $value = function_exists('setting') ? setting($key, $default) : $default;
        return $value === true || $value === 1 || $value === '1';
    };
    $int = static function (string $key, int $default, int $min, int $max): int {
        return function_exists('setting_float') ? (int)round(setting_float($key, $default, $min, $max)) : $default;
    };
    return [
        'ticket_categories' => $categories,
        'attachment_max_mb' => $int('support.attachment_max_mb', 8, 1, 20),
        'ticket_reopen_days' => $int('support.ticket_reopen_days', 30, 0, 365),
        'ticket_auto_close_days' => $int('support.ticket_auto_close_days', 14, 0, 365),
        'kyc_require_address' => $flag('support.kyc_require_address', true),
        'payout_profile_two_person' => $flag('support.payout_profile_two_person', true),
        'payout_profile_requires_kyc' => $flag('support.payout_profile_requires_kyc', true),
    ];
}

/**
 * Validates and saves the support settings present in $input (keys as returned by support_settings()).
 * Every change goes through setting_save() and is audited with the operator and reason.
 */
function support_settings_save(mysqli $db, array $input, string $operatorId, string $reason): array
{
    if ($operatorId === '') return ['ok' => false, 'message' => 'Named operator sign-in is required.'];
    $reason = support_text($reason, 255);
    if (mb_strlen($reason) < 5) return ['ok' => false, 'message' => 'Give a reason for the change (at least 5 characters).'];
    $values = [];
    if (array_key_exists('ticket_categories', $input)) {
        $raw = is_array($input['ticket_categories']) ? $input['ticket_categories'] : preg_split('/\R/', (string)$input['ticket_categories']);
        $list = [];
        foreach ((array)$raw as $category) {
            $category = support_text((string)$category, 60);
            if ($category !== '' && !in_array($category, $list, true)) $list[] = $category;
        }
        if (count($list) < 1 || count($list) > 30) return ['ok' => false, 'message' => 'List between 1 and 30 ticket categories, one per line.'];
        $values['support.ticket_categories'] = $list;
    }
    $ranges = ['attachment_max_mb' => [1, 20], 'ticket_reopen_days' => [0, 365], 'ticket_auto_close_days' => [0, 365]];
    foreach ($ranges as $key => [$min, $max]) {
        if (!array_key_exists($key, $input)) continue;
        $raw = trim((string)$input[$key]);
        if (!preg_match('/^\d{1,3}$/', $raw) || (int)$raw < $min || (int)$raw > $max) return ['ok' => false, 'message' => 'Enter a whole number from '.$min.' to '.$max.' for '.str_replace('_', ' ', $key).'.'];
        $values['support.'.$key] = (int)$raw;
    }
    foreach (['kyc_require_address', 'payout_profile_two_person', 'payout_profile_requires_kyc'] as $key) {
        if (array_key_exists($key, $input)) $values['support.'.$key] = in_array($input[$key], [true, 1, '1', 'on', 'yes'], true);
    }
    if (!$values) return ['ok' => false, 'message' => 'Nothing to save.'];
    try {
        foreach ($values as $key => $value) setting_save($db, $key, $value, $operatorId, $reason);
    } catch (Throwable $error) {
        return ['ok' => false, 'message' => 'Could not save the settings.'];
    }
    return ['ok' => true, 'message' => 'Settings saved.'];
}

/* ---------- audit ---------- */

function support_audit(mysqli $db, string $entityType, int $entityId, string $personRef, string $action, string $actorType, string $actorId, string $detail = ''): void
{
    $detail = mb_substr($detail, 0, 500);
    $stmt = $db->prepare('INSERT INTO m_support_audit (entity_type,entity_id,person_ref,action,actor_type,actor_id,detail) VALUES (?,?,?,?,?,?,?)');
    if (!$stmt) throw new RuntimeException('support_audit_prepare_failed');
    $stmt->bind_param('sisssss', $entityType, $entityId, $personRef, $action, $actorType, $actorId, $detail);
    if (!$stmt->execute()) throw new RuntimeException('support_audit_failed');
}

function support_audit_for(mysqli $db, string $entityType, int $entityId, int $limit = 50): array
{
    $limit = max(1, min(500, $limit));
    $stmt = $db->prepare("SELECT * FROM m_support_audit WHERE entity_type=? AND entity_id=? ORDER BY id DESC LIMIT {$limit}");
    $stmt->bind_param('si', $entityType, $entityId);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

function support_audit_for_person(mysqli $db, string $personRef, array $entityTypes, int $limit = 50): array
{
    $limit = max(1, min(500, $limit));
    $entityTypes = array_values(array_filter($entityTypes, static fn($t) => is_string($t) && $t !== ''));
    if (!$entityTypes) return [];
    $placeholders = implode(',', array_fill(0, count($entityTypes), '?'));
    $stmt = $db->prepare("SELECT * FROM m_support_audit WHERE person_ref=? AND entity_type IN ({$placeholders}) ORDER BY id DESC LIMIT {$limit}");
    $params = array_merge([$personRef], $entityTypes);
    $stmt->bind_param(str_repeat('s', count($params)), ...$params);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

/* ---------- private files ---------- */

function support_upload_dir(): string
{
    $configured = trim((string)(getenv('SUPPORT_UPLOAD_DIR') ?: ''));
    if ($configured !== '') return rtrim($configured, '/\\');
    $productDir = trim((string)(getenv('UPLOAD_DIR') ?: ''));
    return $productDir !== '' ? dirname($productDir).DIRECTORY_SEPARATOR.'support-files' : sys_get_temp_dir().DIRECTORY_SEPARATOR.'upward-support-files';
}

/** True when uploads would land in the system temp directory (lost on redeploy): admin shows a warning. */
function support_upload_dir_is_temporary(): bool
{
    return trim((string)(getenv('SUPPORT_UPLOAD_DIR') ?: '')) === '' && trim((string)(getenv('UPLOAD_DIR') ?: '')) === '';
}

/** True when the form posted a file (or tried to): pages only store an upload when one was chosen. */
function support_upload_present(?array $file): bool
{
    return is_array($file) && (int)($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
}

/**
 * Validate and store one uploaded file privately, then record it in m_support_files.
 * $fromHttp must stay true for every web request (the file must be a genuine PHP upload);
 * integration tests pass false to store a fixture file.
 * Returns [true, fileRow] or [false, message].
 */
function support_store_upload(mysqli $db, array $file, string $purpose, string $personRef, string $uploadedBy, bool $fromHttp = true): array
{
    if (!in_array($purpose, SUPPORT_UPLOAD_PURPOSES, true)) return [false, 'Unknown upload purpose.'];
    if ($personRef === '' || $uploadedBy === '') return [false, 'The upload needs an owner.'];
    $maxMb = support_settings()['attachment_max_mb'];
    $error = (int)($file['error'] ?? UPLOAD_ERR_NO_FILE);
    if (in_array($error, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) return [false, 'Files must be '.$maxMb.' MB or smaller.'];
    if ($error !== UPLOAD_ERR_OK || empty($file['tmp_name'])) return [false, 'Choose a file to upload.'];
    $tmp = (string)$file['tmp_name'];
    if ($fromHttp && !is_uploaded_file($tmp)) return [false, 'The upload was not received correctly.'];
    if (!is_file($tmp)) return [false, 'The upload was not received correctly.'];
    $size = (int)filesize($tmp);
    if ($size < 1 || $size > $maxMb * 1024 * 1024) return [false, 'Files must be between 1 byte and '.$maxMb.' MB.'];
    $mime = (string)(new finfo(FILEINFO_MIME_TYPE))->file($tmp);
    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'application/pdf' => 'pdf'];
    if (!isset($allowed[$mime])) return [false, 'Use a JPEG, PNG, WebP or PDF file.'];
    $hash = (string)hash_file('sha256', $tmp);
    if (!preg_match('/^[a-f0-9]{64}$/', $hash)) return [false, 'Could not fingerprint the file.'];
    $dir = support_upload_dir();
    if (!is_dir($dir) && !@mkdir($dir, 0700, true)) return [false, 'Private file storage is unavailable.'];
    @chmod($dir, 0700);
    $stored = bin2hex(random_bytes(20)).'.'.$allowed[$mime];
    $path = $dir.DIRECTORY_SEPARATOR.$stored;
    $ok = $fromHttp ? move_uploaded_file($tmp, $path) : copy($tmp, $path);
    if (!$ok) return [false, 'Could not store the file securely.'];
    @chmod($path, 0600);
    $original = mb_substr((string)preg_replace('/[^A-Za-z0-9 ._-]/', '', basename((string)($file['name'] ?? 'upload'))), 0, 190);
    $ref = 'SF-'.strtoupper(bin2hex(random_bytes(8)));
    $stmt = $db->prepare('INSERT INTO m_support_files (file_ref,purpose,person_ref,uploaded_by,stored_file,original_name,mime,size_bytes,sha256) VALUES (?,?,?,?,?,?,?,?,?)');
    $stmt->bind_param('sssssssis', $ref, $purpose, $personRef, $uploadedBy, $stored, $original, $mime, $size, $hash);
    if (!$stmt->execute()) {
        @unlink($path);
        return [false, 'Could not record the file.'];
    }
    return [true, ['id' => (int)$db->insert_id, 'file_ref' => $ref, 'purpose' => $purpose, 'person_ref' => $personRef,
        'uploaded_by' => $uploadedBy, 'stored_file' => $stored, 'original_name' => $original, 'mime' => $mime, 'size_bytes' => $size, 'sha256' => $hash]];
}

/** Removes a stored file that ended up unused (the action it was uploaded for was refused). */
function support_file_discard(mysqli $db, array $file): void
{
    $fileId = (int)($file['id'] ?? 0);
    if ($fileId <= 0) return;
    foreach (['SELECT 1 FROM m_support_messages WHERE file_id=? LIMIT 1', 'SELECT 1 FROM m_kyc_documents WHERE file_id=? LIMIT 1', 'SELECT 1 FROM m_payout_profiles WHERE proof_file_id=? LIMIT 1'] as $sql) {
        $stmt = $db->prepare($sql);
        $stmt->bind_param('i', $fileId);
        $stmt->execute();
        if ($stmt->get_result()->fetch_row()) return;
    }
    $delete = $db->prepare('DELETE FROM m_support_files WHERE id=?');
    $delete->bind_param('i', $fileId);
    $delete->execute();
    @unlink(support_file_path($file));
}

function support_file_get(mysqli $db, int $fileId): ?array
{
    $stmt = $db->prepare('SELECT * FROM m_support_files WHERE id=? LIMIT 1');
    $stmt->bind_param('i', $fileId);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc() ?: null;
}

function support_file_by_ref(mysqli $db, string $fileRef): ?array
{
    if (!preg_match('/^SF-[A-F0-9]{16}$/', $fileRef)) return null;
    $stmt = $db->prepare('SELECT * FROM m_support_files WHERE file_ref=? LIMIT 1');
    $stmt->bind_param('s', $fileRef);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc() ?: null;
}

function support_file_path(array $file): string
{
    return support_upload_dir().DIRECTORY_SEPARATOR.basename((string)$file['stored_file']);
}

/** Streams a stored file inline with safe headers, then ends the request. */
function support_file_send(array $file): void
{
    $path = support_file_path($file);
    if (!is_file($path)) {
        http_response_code(404);
        exit('File unavailable.');
    }
    $extension = pathinfo((string)$file['stored_file'], PATHINFO_EXTENSION);
    $name = preg_replace('/[^A-Za-z0-9_-]/', '', (string)$file['file_ref']).($extension !== '' ? '.'.preg_replace('/[^a-z]/', '', $extension) : '');
    header('Content-Type: '.(string)$file['mime']);
    header('Content-Length: '.filesize($path));
    header('Content-Disposition: inline; filename="'.$name.'"');
    header('Cache-Control: private, no-store');
    header('X-Content-Type-Options: nosniff');
    header("Content-Security-Policy: default-src 'none'; img-src 'self'; style-src 'unsafe-inline'; sandbox");
    readfile($path);
    exit;
}

/** A partner may see a KYC or payout file they uploaded, or a non-internal attachment on their own ticket. */
function support_file_member_can_view(mysqli $db, array $file, string $personRef): bool
{
    if ($personRef === '') return false;
    if ((string)$file['purpose'] !== 'ticket') return hash_equals((string)$file['person_ref'], $personRef);
    $fileId = (int)$file['id'];
    $stmt = $db->prepare('SELECT 1 FROM m_support_messages message JOIN m_support_tickets ticket ON ticket.id=message.ticket_id
        WHERE message.file_id=? AND message.is_internal=0 AND ticket.person_ref=? LIMIT 1');
    $stmt->bind_param('is', $fileId, $personRef);
    $stmt->execute();
    return (bool)$stmt->get_result()->fetch_row();
}

/** Operators see ticket files with the support role, KYC and payout files with the finance role; admin sees all. */
function support_file_staff_can_view(array $file, string $role): bool
{
    if ($role === 'admin') return true;
    $purpose = (string)$file['purpose'];
    if ($role === 'support') return $purpose === 'ticket';
    if ($role === 'finance') return in_array($purpose, ['kyc', 'payout'], true);
    return false;
}

/* ---------- people ---------- */

function support_text(string $value, int $max): string
{
    $value = str_replace("\r\n", "\n", trim($value));
    $value = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $value) ?? '';
    return mb_substr($value, 0, $max);
}

function support_person(mysqli $db, string $personRef): ?array
{
    $stmt = $db->prepare('SELECT person_ref,legacy_distributor_id,display_name,canonical_email,phone,current_rank,status,account_kind,created_at FROM m_people WHERE person_ref=? LIMIT 1');
    $stmt->bind_param('s', $personRef);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc() ?: null;
}

/* ---------- tickets ---------- */

function support_ticket_get(mysqli $db, string $ticketRef, ?string $personRef = null): ?array
{
    if ($personRef === null) {
        $stmt = $db->prepare('SELECT * FROM m_support_tickets WHERE ticket_ref=? LIMIT 1');
        $stmt->bind_param('s', $ticketRef);
    } else {
        $stmt = $db->prepare('SELECT * FROM m_support_tickets WHERE ticket_ref=? AND person_ref=? LIMIT 1');
        $stmt->bind_param('ss', $ticketRef, $personRef);
    }
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc() ?: null;
}

function support_ticket_messages(mysqli $db, int $ticketId, bool $includeInternal): array
{
    $sql = 'SELECT message.*,file.file_ref,file.original_name,file.mime FROM m_support_messages message
        LEFT JOIN m_support_files file ON file.id=message.file_id WHERE message.ticket_id=?'
        .($includeInternal ? '' : ' AND message.is_internal=0').' ORDER BY message.id';
    $stmt = $db->prepare($sql);
    $stmt->bind_param('i', $ticketId);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

function support_tickets_for_person(mysqli $db, string $personRef, int $limit = 100): array
{
    $limit = max(1, min(500, $limit));
    $stmt = $db->prepare("SELECT * FROM m_support_tickets WHERE person_ref=? ORDER BY FIELD(status,'answered','open','closed'),last_reply_at DESC LIMIT {$limit}");
    $stmt->bind_param('s', $personRef);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

/** Admin queue with filters: status (open|answered|closed|active), category, priority, assigned (operator id, 'none' or ''), q (ref, member id, subject, name). */
function support_ticket_queue(mysqli $db, array $filters, int $limit = 50, int $offset = 0): array
{
    $where = ['1=1'];
    $types = '';
    $params = [];
    $status = (string)($filters['status'] ?? '');
    if ($status === 'active') {
        $where[] = "ticket.status IN ('open','answered')";
    } elseif (in_array($status, SUPPORT_TICKET_STATUSES, true)) {
        $where[] = 'ticket.status=?'; $types .= 's'; $params[] = $status;
    }
    $category = (string)($filters['category'] ?? '');
    if ($category !== '') { $where[] = 'ticket.category=?'; $types .= 's'; $params[] = $category; }
    $priority = (string)($filters['priority'] ?? '');
    if (in_array($priority, SUPPORT_TICKET_PRIORITIES, true)) { $where[] = 'ticket.priority=?'; $types .= 's'; $params[] = $priority; }
    $assigned = (string)($filters['assigned'] ?? '');
    if ($assigned === 'none') $where[] = "ticket.assigned_to=''";
    elseif ($assigned !== '') { $where[] = 'ticket.assigned_to=?'; $types .= 's'; $params[] = $assigned; }
    $q = trim((string)($filters['q'] ?? ''));
    if ($q !== '') {
        $like = '%'.addcslashes($q, '%_\\').'%';
        $where[] = '(ticket.ticket_ref=? OR ticket.member_id=? OR ticket.subject LIKE ? OR person.display_name LIKE ?)';
        $types .= 'ssss'; array_push($params, $q, $q, $like, $like);
    }
    $limit = max(1, min(200, $limit));
    $offset = max(0, $offset);
    $whereSql = implode(' AND ', $where);
    $count = $db->prepare("SELECT COUNT(*) FROM m_support_tickets ticket LEFT JOIN m_people person ON person.person_ref=ticket.person_ref WHERE {$whereSql}");
    if ($types !== '') $count->bind_param($types, ...$params);
    $count->execute();
    $total = (int)$count->get_result()->fetch_row()[0];
    $stmt = $db->prepare("SELECT ticket.*,person.display_name FROM m_support_tickets ticket LEFT JOIN m_people person ON person.person_ref=ticket.person_ref
        WHERE {$whereSql} ORDER BY FIELD(ticket.status,'open','answered','closed'),FIELD(ticket.priority,'urgent','high','normal'),ticket.last_reply_at ASC,ticket.id ASC LIMIT {$limit} OFFSET {$offset}");
    if ($types !== '') $stmt->bind_param($types, ...$params);
    $stmt->execute();
    return ['total' => $total, 'rows' => $stmt->get_result()->fetch_all(MYSQLI_ASSOC)];
}

function support_message_insert(mysqli $db, int $ticketId, string $authorType, string $authorId, string $body, bool $internal, ?int $fileId): int
{
    $internalInt = $internal ? 1 : 0;
    $stmt = $db->prepare('INSERT INTO m_support_messages (ticket_id,author_type,author_id,body,is_internal,file_id) VALUES (?,?,?,?,?,?)');
    $stmt->bind_param('isssii', $ticketId, $authorType, $authorId, $body, $internalInt, $fileId);
    if (!$stmt->execute()) throw new RuntimeException('message_insert_failed');
    return (int)$db->insert_id;
}

/** Opens a ticket for a Brand Partner. $file is an already-stored m_support_files row (purpose 'ticket') or null. */
function support_ticket_open(mysqli $db, string $personRef, string $category, string $subject, string $body, ?array $file = null): array
{
    $person = support_person($db, $personRef);
    if (!$person || $person['account_kind'] !== 'distributor' || $person['status'] !== 'active') return ['ok' => false, 'message' => 'Only an active Brand Partner can open a ticket.'];
    $category = trim($category);
    if (!in_array($category, support_settings()['ticket_categories'], true)) return ['ok' => false, 'message' => 'Choose a category from the list.'];
    $subject = support_text($subject, 160);
    $body = support_text($body, 5000);
    if (mb_strlen($subject) < 3) return ['ok' => false, 'message' => 'Enter a subject of at least 3 characters.'];
    if (mb_strlen($body) < 5) return ['ok' => false, 'message' => 'Describe the problem in at least 5 characters.'];
    if ($file !== null && (!hash_equals((string)$file['person_ref'], $personRef) || $file['purpose'] !== 'ticket')) return ['ok' => false, 'message' => 'The attachment does not belong to this ticket.'];
    $memberId = (string)($person['legacy_distributor_id'] ?? '');
    if (!$db->begin_transaction()) return ['ok' => false, 'message' => 'Could not open the ticket right now.'];
    try {
        $ref = 'T-'.date('ymd').'-'.strtoupper(bin2hex(random_bytes(3)));
        $stmt = $db->prepare("INSERT INTO m_support_tickets (ticket_ref,person_ref,member_id,category,subject,status,last_reply_by,last_reply_at) VALUES (?,?,?,?,?,'open','member',NOW())");
        $stmt->bind_param('sssss', $ref, $personRef, $memberId, $category, $subject);
        if (!$stmt->execute()) throw new RuntimeException('ticket_insert_failed');
        $ticketId = (int)$db->insert_id;
        support_message_insert($db, $ticketId, 'member', $personRef, $body, false, $file ? (int)$file['id'] : null);
        support_audit($db, 'ticket', $ticketId, $personRef, 'opened', 'member', $personRef, $category);
        if (!$db->commit()) throw new RuntimeException('ticket_commit_failed');
    } catch (Throwable $error) {
        $db->rollback();
        return ['ok' => false, 'message' => 'Could not open the ticket right now.'];
    }
    $m = support_ticket_opened_message($ref, $subject);
    support_notify_member($db, $personRef, 'account_ticket_opened', $m['subject'], $m['body'], $m['cta'], 'ticket-opened:'.$ref, $m['opts']);
    return ['ok' => true, 'message' => 'Ticket '.$ref.' is open. Our support team will reply here and by email.', 'ticket_ref' => $ref, 'ticket_id' => $ticketId];
}

/* Returns the opened ticket email fields from its reference and subject. */
function support_ticket_opened_message(string $ref, string $subject): array
{
    return ['subject' => 'We got your message (ticket '.$ref.')', 'body' => '',
        'cta' => ['label' => 'Open your ticket', 'path' => '/m/business-support-ticket.php?ref='.rawurlencode($ref)],
        'opts' => ['heading' => 'We got your message', 'preheader' => 'A person on our team will reply by email.', 'blocks' => [
            eui_p('Your ticket <b>'.esc($ref).'</b> ('.esc($subject).') is open. A person on our team will reply by email and in your Business Center.'),
            eui_p('To add anything, reply to this email or open the ticket.'),
        ]]];
}

/**
 * Adds a reply. $actorType is 'member' (actorId = person_ref, must own the ticket) or 'staff'
 * (actorId = named operator). Staff may add an internal note that the partner never sees.
 */
function support_ticket_reply(mysqli $db, string $ticketRef, string $actorType, string $actorId, string $body, bool $internal = false, ?array $file = null): array
{
    if (!in_array($actorType, ['member', 'staff'], true) || $actorId === '') return ['ok' => false, 'message' => 'A named sender is required.'];
    if ($actorType === 'member') $internal = false;
    $body = support_text($body, 5000);
    if (mb_strlen($body) < 2) return ['ok' => false, 'message' => 'Write a reply first.'];
    if (!$db->begin_transaction()) return ['ok' => false, 'message' => 'Could not save the reply.'];
    try {
        $stmt = $db->prepare('SELECT * FROM m_support_tickets WHERE ticket_ref=? LIMIT 1 FOR UPDATE');
        $stmt->bind_param('s', $ticketRef);
        $stmt->execute();
        $ticket = $stmt->get_result()->fetch_assoc();
        if (!$ticket) throw new DomainException('Ticket not found.');
        if ($actorType === 'member' && !hash_equals((string)$ticket['person_ref'], $actorId)) throw new DomainException('Ticket not found.');
        if ($ticket['status'] === 'closed' && !$internal) throw new DomainException('This ticket is closed. Reopen it to reply.');
        if ($file !== null && ($file['purpose'] !== 'ticket' || !hash_equals((string)$file['person_ref'], (string)$ticket['person_ref']))) throw new DomainException('The attachment does not belong to this ticket.');
        $ticketId = (int)$ticket['id'];
        $messageId = support_message_insert($db, $ticketId, $actorType, $actorId, $body, $internal, $file ? (int)$file['id'] : null);
        if (!$internal) {
            $newStatus = $actorType === 'staff' ? 'answered' : 'open';
            $update = $db->prepare('UPDATE m_support_tickets SET status=?,last_reply_by=?,last_reply_at=NOW() WHERE id=?');
            $update->bind_param('ssi', $newStatus, $actorType, $ticketId);
            if (!$update->execute()) throw new RuntimeException('ticket_update_failed');
        }
        support_audit($db, 'ticket', $ticketId, (string)$ticket['person_ref'], $internal ? 'internal_note' : 'reply', $actorType, $actorId);
        if (!$db->commit()) throw new RuntimeException('reply_commit_failed');
    } catch (DomainException $error) {
        $db->rollback();
        return ['ok' => false, 'message' => $error->getMessage()];
    } catch (Throwable $error) {
        $db->rollback();
        return ['ok' => false, 'message' => 'Could not save the reply.'];
    }
    if ($actorType === 'staff' && !$internal) {
        $m = support_ticket_reply_message($ticketRef, (string)$ticket['subject'], $body);
        support_notify_member($db, (string)$ticket['person_ref'], 'account_ticket_reply', $m['subject'], $m['body'], $m['cta'],
            'ticket-reply:'.$ticketRef.':'.$messageId, $m['opts']);
    }
    return ['ok' => true, 'message' => $internal ? 'Internal note saved.' : 'Reply sent.', 'message_id' => $messageId];
}

/* Returns the staff reply email fields from the ticket and reply text. */
function support_ticket_reply_message(string $ticketRef, string $subject, string $body): array
{
    $plain = trim((string)preg_replace('/\s+/u', ' ', $body));
    return ['subject' => 'New reply on ticket '.$ticketRef, 'body' => '',
        'cta' => ['label' => 'Open your ticket', 'path' => '/m/business-support-ticket.php?ref='.rawurlencode($ticketRef)],
        'opts' => ['heading' => 'We replied to your ticket', 'preheader' => mb_substr($plain, 0, 90), 'blocks' => [
            eui_p('There is a new reply on ticket <b>'.esc($ticketRef).'</b> ('.esc($subject).'):'),
            eui_quote($body),
            eui_p('Reply to this email or open the ticket to answer.'),
        ]]];
}

/** $actorType: 'member' (must own the ticket), 'staff' (named operator) or 'system' (auto-close). */
function support_ticket_close(mysqli $db, string $ticketRef, string $actorType, string $actorId, string $note = ''): array
{
    if (!in_array($actorType, ['member', 'staff', 'system'], true) || $actorId === '') return ['ok' => false, 'message' => 'A named actor is required.'];
    $ticket = support_ticket_get($db, $ticketRef, $actorType === 'member' ? $actorId : null);
    if (!$ticket) return ['ok' => false, 'message' => 'Ticket not found.'];
    if ($ticket['status'] === 'closed') return ['ok' => false, 'message' => 'This ticket is already closed.'];
    $ticketId = (int)$ticket['id'];
    $note = support_text($note, 500);
    if (!$db->begin_transaction()) return ['ok' => false, 'message' => 'Could not close the ticket.'];
    try {
        $stmt = $db->prepare("UPDATE m_support_tickets SET status='closed',closed_at=NOW(),closed_by=? WHERE id=? AND status<>'closed'");
        $closedBy = mb_substr($actorType.':'.$actorId, 0, 110);
        $stmt->bind_param('si', $closedBy, $ticketId);
        $stmt->execute();
        if ($stmt->affected_rows !== 1) throw new RuntimeException('close_race');
        $message = $actorType === 'member' ? 'Closed by the Brand Partner.' : ($actorType === 'system' ? 'Closed automatically after no reply.' : 'Closed by support.');
        $messageId = support_message_insert($db, $ticketId, 'system', $actorId, $message.($note !== '' ? ' '.$note : ''), false, null);
        support_audit($db, 'ticket', $ticketId, (string)$ticket['person_ref'], 'closed', $actorType, $actorId, $note);
        if (!$db->commit()) throw new RuntimeException('close_commit_failed');
    } catch (Throwable $error) {
        $db->rollback();
        return ['ok' => false, 'message' => 'Could not close the ticket.'];
    }
    if ($actorType !== 'member') {
        $days = support_settings()['ticket_reopen_days'];
        $m = support_ticket_closed_message($ticketRef, (string)$ticket['subject'], $note, $days);
        support_notify_member($db, (string)$ticket['person_ref'], 'account_ticket_closed', $m['subject'], $m['body'], $m['cta'],
            'ticket-closed:'.$ticketRef.':'.$messageId, $m['opts']);
    }
    return ['ok' => true, 'message' => 'Ticket closed.'];
}

/* Returns the closed ticket email fields from its details and reopen period. */
function support_ticket_closed_message(string $ticketRef, string $subject, string $note, int $days): array
{
    $closedBlocks = [eui_p('We closed ticket <b>'.esc($ticketRef).'</b> ('.esc($subject).'). If you still need help, reply to this email and we will pick it up.'
        .($days > 0 ? ' You can also reopen it within '.$days.' days.' : ''))];
    if ($note !== '') $closedBlocks[] = eui_quote($note);
    return ['subject' => 'Ticket '.$ticketRef.' is closed', 'body' => '',
        'cta' => ['label' => 'Open your ticket', 'path' => '/m/business-support-ticket.php?ref='.rawurlencode($ticketRef)],
        'opts' => ['heading' => 'Your ticket is closed', 'preheader' => 'Still need help? Just reply.', 'blocks' => $closedBlocks]];
}

/** A partner may reopen within support.ticket_reopen_days of closing (with a reason); staff may always reopen. */
function support_ticket_reopen(mysqli $db, string $ticketRef, string $actorType, string $actorId, string $reason = ''): array
{
    if (!in_array($actorType, ['member', 'staff'], true) || $actorId === '') return ['ok' => false, 'message' => 'A named actor is required.'];
    $ticket = support_ticket_get($db, $ticketRef, $actorType === 'member' ? $actorId : null);
    if (!$ticket) return ['ok' => false, 'message' => 'Ticket not found.'];
    if ($ticket['status'] !== 'closed') return ['ok' => false, 'message' => 'Only a closed ticket can be reopened.'];
    $reason = support_text($reason, 2000);
    if ($actorType === 'member') {
        $days = support_settings()['ticket_reopen_days'];
        if (!support_ticket_reopen_allowed($db, (int)$ticket['id'], $days)) {
            return ['ok' => false, 'message' => $days === 0 ? 'Closed tickets cannot be reopened. Please open a new ticket.' : 'This ticket was closed more than '.$days.' days ago. Please open a new ticket.'];
        }
        if (mb_strlen($reason) < 5) return ['ok' => false, 'message' => 'Tell us why you are reopening the ticket.'];
    }
    $ticketId = (int)$ticket['id'];
    if (!$db->begin_transaction()) return ['ok' => false, 'message' => 'Could not reopen the ticket.'];
    try {
        $stmt = $db->prepare("UPDATE m_support_tickets SET status='open',closed_at=NULL,closed_by='',reopened_count=reopened_count+1,last_reply_by=?,last_reply_at=NOW() WHERE id=? AND status='closed'");
        $stmt->bind_param('si', $actorType, $ticketId);
        $stmt->execute();
        if ($stmt->affected_rows !== 1) throw new RuntimeException('reopen_race');
        support_message_insert($db, $ticketId, $actorType, $actorId, 'Reopened: '.($reason !== '' ? $reason : 'reopened by support.'), false, null);
        support_audit($db, 'ticket', $ticketId, (string)$ticket['person_ref'], 'reopened', $actorType, $actorId, $reason);
        if (!$db->commit()) throw new RuntimeException('reopen_commit_failed');
    } catch (Throwable $error) {
        $db->rollback();
        return ['ok' => false, 'message' => 'Could not reopen the ticket.'];
    }
    return ['ok' => true, 'message' => 'Ticket reopened.'];
}

/** Whether a partner may still reopen this closed ticket (closed within $days days, compared in the database clock). */
function support_ticket_reopen_allowed(mysqli $db, int $ticketId, ?int $days = null): bool
{
    $days ??= support_settings()['ticket_reopen_days'];
    if ($days <= 0) return false;
    $stmt = $db->prepare("SELECT 1 FROM m_support_tickets WHERE id=? AND status='closed' AND closed_at >= DATE_SUB(NOW(), INTERVAL ? DAY) LIMIT 1");
    $stmt->bind_param('ii', $ticketId, $days);
    $stmt->execute();
    return (bool)$stmt->get_result()->fetch_row();
}

/** Staff: assign (operator id, or '' to unassign) and set priority. */
function support_ticket_assign(mysqli $db, string $ticketRef, string $assignee, string $priority, string $operatorId): array
{
    if ($operatorId === '') return ['ok' => false, 'message' => 'Named operator sign-in is required.'];
    if (!in_array($priority, SUPPORT_TICKET_PRIORITIES, true)) return ['ok' => false, 'message' => 'Choose a valid priority.'];
    $assignee = substr((string)preg_replace('/[^A-Za-z0-9_.-]/', '', $assignee), 0, 110);
    $ticket = support_ticket_get($db, $ticketRef);
    if (!$ticket) return ['ok' => false, 'message' => 'Ticket not found.'];
    if ($ticket['assigned_to'] === $assignee && $ticket['priority'] === $priority) return ['ok' => true, 'message' => 'No change.'];
    $ticketId = (int)$ticket['id'];
    $stmt = $db->prepare('UPDATE m_support_tickets SET assigned_to=?,priority=? WHERE id=?');
    $stmt->bind_param('ssi', $assignee, $priority, $ticketId);
    if (!$stmt->execute()) return ['ok' => false, 'message' => 'Could not update the ticket.'];
    support_audit($db, 'ticket', $ticketId, (string)$ticket['person_ref'], 'assigned', 'staff', $operatorId, 'assignee='.($assignee ?: 'none').' priority='.$priority);
    return ['ok' => true, 'message' => $assignee === '' ? 'Ticket unassigned; priority '.$priority.'.' : 'Assigned to '.$assignee.'; priority '.$priority.'.'];
}

/** Closes answered tickets whose partner has not replied within support.ticket_auto_close_days. Idempotent. */
function support_ticket_auto_close(mysqli $db, int $limit = 200): int
{
    $days = support_settings()['ticket_auto_close_days'];
    if ($days <= 0) return 0;
    $limit = max(1, min(1000, $limit));
    $stmt = $db->prepare("SELECT ticket_ref FROM m_support_tickets WHERE status='answered' AND last_reply_by='staff' AND last_reply_at < DATE_SUB(NOW(), INTERVAL ? DAY) ORDER BY id LIMIT {$limit}");
    $stmt->bind_param('i', $days);
    $stmt->execute();
    $closed = 0;
    foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $row) {
        $result = support_ticket_close($db, (string)$row['ticket_ref'], 'system', 'auto-close', 'No reply for '.$days.' days.');
        if ($result['ok']) $closed++;
    }
    return $closed;
}

function support_ticket_counts(mysqli $db): array
{
    $counts = ['open' => 0, 'answered' => 0, 'closed' => 0, 'unassigned' => 0, 'urgent' => 0];
    $result = $db->query("SELECT status,COUNT(*) n,SUM(assigned_to='') unassigned,SUM(priority='urgent') urgent FROM m_support_tickets GROUP BY status");
    if ($result) while ($row = $result->fetch_assoc()) {
        $counts[(string)$row['status']] = (int)$row['n'];
        if ($row['status'] !== 'closed') {
            $counts['unassigned'] += (int)$row['unassigned'];
            $counts['urgent'] += (int)$row['urgent'];
        }
    }
    return $counts;
}

/* ---------- partner notifications ---------- */

/**
 * Queues an account_* (transactional) email to the partner in the shared layout, with "Hi {first}," and "The Upward
 * team". $bodyHtml is one trusted paragraph; $opts may give heading (default: the subject), preheader and blocks (used
 * as the body in place of $bodyHtml). Never throws; returns whether it was queued.
 */
function support_notify_member(mysqli $db, string $personRef, string $flow, string $subject, string $bodyHtml, ?array $cta, string $dedupe, array $opts = []): bool
{
    try {
        $person = support_person($db, $personRef);
        if (!$person || (string)$person['canonical_email'] === '') return false;
        if (!function_exists('mail_enqueue')) require_once __DIR__.'/mailer.php';
        if (!function_exists('mail_enqueue') || !function_exists('email_render') || !function_exists('app_url')) return false;
        $html = support_member_email_html((string)$person['display_name'], $subject, $bodyHtml, $cta, $opts);
        return (bool)mail_enqueue((string)$person['canonical_email'], (string)$person['display_name'], $flow, $subject, $html, $dedupe);
    } catch (Throwable $error) {
        return false;
    }
}

/* Returns the rendered member email HTML, including an absolute button URL. */
function support_member_email_html(string $displayName, string $subject, string $bodyHtml, ?array $cta, array $opts = []): string
{
    if (is_array($cta) && isset($cta['path'])) $cta = ['label' => (string)$cta['label'], 'url' => app_url().(string)$cta['path']];
    return email_render([
        'heading' => (string)($opts['heading'] ?? $subject),
        'preheader' => (string)($opts['preheader'] ?? ''),
        'greeting' => email_first_name($displayName),
        'blocks' => isset($opts['blocks']) ? (array)$opts['blocks'] : [eui_p($bodyHtml)],
        'cta' => $cta,
        'signoff' => true,
    ]);
}

/* ---------- announcements ---------- */

function announcement_get(mysqli $db, int $id): ?array
{
    $stmt = $db->prepare('SELECT * FROM m_announcements WHERE id=? LIMIT 1');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc() ?: null;
}

/** Parses an admin date/time ('YYYY-MM-DD HH:MM' or a datetime-local value). null = empty, '' = invalid. */
function announcement_datetime(string $value): ?string
{
    $value = trim($value);
    if ($value === '') return null;
    $value = str_replace('T', ' ', $value);
    foreach (['Y-m-d H:i:s', 'Y-m-d H:i', 'Y-m-d'] as $format) {
        $parsed = DateTime::createFromFormat('!'.$format, $value);
        if ($parsed && $parsed->format($format) === $value) return $parsed->format('Y-m-d H:i:s');
    }
    return '';
}

/** Words Upward never uses with Brand Partners (brand rules). */
function announcement_forbidden_words(string $text): array
{
    $found = [];
    foreach (['downline', 'recruit', 'passive income', 'get rich', 'distributor'] as $word) {
        if (stripos($text, $word) !== false) $found[] = $word;
    }
    return $found;
}

/** Create ($id = 0, saved as a draft) or update an announcement. Returns ['ok','message','id']. */
function announcement_save(mysqli $db, int $id, array $data, string $operatorId): array
{
    if ($operatorId === '') return ['ok' => false, 'message' => 'Named operator sign-in is required.'];
    $title = support_text((string)($data['title'] ?? ''), 160);
    $body = support_text((string)($data['body'] ?? ''), 10000);
    $minRank = max(0, min(20, (int)($data['min_rank'] ?? 0)));
    $pinned = !empty($data['pinned']) ? 1 : 0;
    $publishAt = announcement_datetime((string)($data['publish_at'] ?? ''));
    $expiresAt = announcement_datetime((string)($data['expires_at'] ?? ''));
    if (mb_strlen($title) < 3) return ['ok' => false, 'message' => 'Enter a title of at least 3 characters.'];
    if (mb_strlen($body) < 10) return ['ok' => false, 'message' => 'Write at least 10 characters.'];
    if ($publishAt === '' || $expiresAt === '') return ['ok' => false, 'message' => 'Enter dates as YYYY-MM-DD HH:MM.'];
    if ($publishAt !== null && $expiresAt !== null && strtotime($expiresAt) <= strtotime($publishAt)) return ['ok' => false, 'message' => 'The end date must be after the start date.'];
    $words = announcement_forbidden_words($title.' '.$body);
    if ($words) return ['ok' => false, 'message' => 'Replace these words, which Upward does not use with Brand Partners: '.implode(', ', $words).'.'];
    if ($id > 0) {
        $existing = announcement_get($db, $id);
        if (!$existing) return ['ok' => false, 'message' => 'Announcement not found.'];
        $stmt = $db->prepare('UPDATE m_announcements SET title=?,body=?,min_rank=?,pinned=?,publish_at=?,expires_at=?,updated_by=? WHERE id=?');
        $stmt->bind_param('ssiisssi', $title, $body, $minRank, $pinned, $publishAt, $expiresAt, $operatorId, $id);
        if (!$stmt->execute()) return ['ok' => false, 'message' => 'Could not save the announcement.'];
        support_audit($db, 'announcement', $id, '', 'edited', 'staff', $operatorId, $title);
        return ['ok' => true, 'message' => 'Announcement saved.', 'id' => $id];
    }
    $stmt = $db->prepare("INSERT INTO m_announcements (title,body,min_rank,status,pinned,publish_at,expires_at,created_by,updated_by) VALUES (?,?,?,'draft',?,?,?,?,?)");
    $stmt->bind_param('ssiissss', $title, $body, $minRank, $pinned, $publishAt, $expiresAt, $operatorId, $operatorId);
    if (!$stmt->execute()) return ['ok' => false, 'message' => 'Could not save the announcement.'];
    $newId = (int)$db->insert_id;
    support_audit($db, 'announcement', $newId, '', 'created', 'staff', $operatorId, $title);
    return ['ok' => true, 'message' => 'Draft saved. Publish it when it is ready.', 'id' => $newId];
}

function announcement_set_status(mysqli $db, int $id, string $status, string $operatorId): array
{
    if ($operatorId === '') return ['ok' => false, 'message' => 'Named operator sign-in is required.'];
    if (!in_array($status, ['draft', 'published', 'archived'], true)) return ['ok' => false, 'message' => 'Unknown status.'];
    $existing = announcement_get($db, $id);
    if (!$existing) return ['ok' => false, 'message' => 'Announcement not found.'];
    if ($existing['status'] === $status) return ['ok' => true, 'message' => 'No change.'];
    $stmt = $db->prepare("UPDATE m_announcements SET status=?,updated_by=?,publish_at=CASE WHEN ?='published' AND publish_at IS NULL THEN NOW() ELSE publish_at END WHERE id=?");
    $stmt->bind_param('sssi', $status, $operatorId, $status, $id);
    if (!$stmt->execute()) return ['ok' => false, 'message' => 'Could not change the status.'];
    support_audit($db, 'announcement', $id, '', 'status_'.$status, 'staff', $operatorId, (string)$existing['title']);
    return ['ok' => true, 'message' => $status === 'published' ? 'Announcement published.' : ($status === 'archived' ? 'Announcement archived.' : 'Announcement moved back to draft.')];
}

function announcements_admin_list(mysqli $db, string $status = ''): array
{
    $sql = "SELECT announcement.*,(SELECT COUNT(*) FROM m_announcement_reads receipt WHERE receipt.announcement_id=announcement.id) read_count
        FROM m_announcements announcement";
    if (in_array($status, ['draft', 'published', 'archived'], true)) {
        $stmt = $db->prepare($sql.' WHERE announcement.status=? ORDER BY announcement.id DESC LIMIT 300');
        $stmt->bind_param('s', $status);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }
    $result = $db->query($sql." ORDER BY FIELD(announcement.status,'published','draft','archived'),announcement.id DESC LIMIT 300");
    return $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
}

/** Published, in-window announcements this partner's rank can see, pinned first then newest, with read_at. */
function announcements_for_member(mysqli $db, array $person, int $limit = 50): array
{
    $limit = max(1, min(200, $limit));
    $personRef = (string)$person['person_ref'];
    $rank = (int)($person['current_rank'] ?? 0);
    $stmt = $db->prepare("SELECT announcement.id,announcement.title,announcement.body,announcement.pinned,announcement.publish_at,receipt.read_at
        FROM m_announcements announcement LEFT JOIN m_announcement_reads receipt ON receipt.announcement_id=announcement.id AND receipt.person_ref=?
        WHERE announcement.status='published' AND (announcement.publish_at IS NULL OR announcement.publish_at<=NOW())
          AND (announcement.expires_at IS NULL OR announcement.expires_at>NOW()) AND announcement.min_rank<=?
        ORDER BY announcement.pinned DESC,announcement.publish_at DESC,announcement.id DESC LIMIT {$limit}");
    $stmt->bind_param('si', $personRef, $rank);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

function announcements_unread_count(mysqli $db, array $person): int
{
    $count = 0;
    foreach (announcements_for_member($db, $person, 200) as $row) if ($row['read_at'] === null) $count++;
    return $count;
}

/** Records a read receipt once. Only announcements visible to this partner can be marked. */
function announcement_mark_read(mysqli $db, int $id, array $person): bool
{
    foreach (announcements_for_member($db, $person, 200) as $row) {
        if ((int)$row['id'] !== $id) continue;
        if ($row['read_at'] !== null) return true;
        $personRef = (string)$person['person_ref'];
        $stmt = $db->prepare('INSERT IGNORE INTO m_announcement_reads (announcement_id,person_ref) VALUES (?,?)');
        $stmt->bind_param('is', $id, $personRef);
        return $stmt->execute();
    }
    return false;
}

/** Marks every announcement this partner can currently see as read. Returns how many receipts were added. */
function announcements_mark_all_read(mysqli $db, array $person): int
{
    $added = 0;
    foreach (announcements_for_member($db, $person, 200) as $row) {
        if ($row['read_at'] !== null) continue;
        if (announcement_mark_read($db, (int)$row['id'], $person)) $added++;
    }
    return $added;
}

/** Read receipts plus the size of the audience (active Brand Partners at or above the minimum rank). */
function announcement_read_receipts(mysqli $db, int $id, int $limit = 500): array
{
    $announcement = announcement_get($db, $id);
    if (!$announcement) return ['audience' => 0, 'read' => 0, 'rows' => []];
    $minRank = (int)$announcement['min_rank'];
    $stmt = $db->prepare("SELECT COUNT(*) FROM m_people WHERE account_kind='distributor' AND status='active' AND current_rank>=?");
    $stmt->bind_param('i', $minRank);
    $stmt->execute();
    $audience = (int)$stmt->get_result()->fetch_row()[0];
    $limit = max(1, min(5000, $limit));
    $rows = $db->prepare("SELECT receipt.read_at,person.legacy_distributor_id,person.display_name FROM m_announcement_reads receipt
        LEFT JOIN m_people person ON person.person_ref=receipt.person_ref WHERE receipt.announcement_id=? ORDER BY receipt.read_at DESC LIMIT {$limit}");
    $rows->bind_param('i', $id);
    $rows->execute();
    $list = $rows->get_result()->fetch_all(MYSQLI_ASSOC);
    $count = $db->prepare('SELECT COUNT(*) FROM m_announcement_reads WHERE announcement_id=?');
    $count->bind_param('i', $id);
    $count->execute();
    return ['audience' => $audience, 'read' => (int)$count->get_result()->fetch_row()[0], 'rows' => $list];
}

/* ---------- Business Center chrome shared by the SUPPORT pages ---------- */

function support_business_nav(string $active, int $unreadAnnouncements = 0): string
{
    /* The shared Business Center navigation when the back office is installed. */
    if (function_exists('backoffice_nav') && function_exists('business_current_person') && ($navPerson = business_current_person())) {
        return (function_exists('backoffice_styles') ? backoffice_styles() : '').backoffice_nav($active, $navPerson);
    }
    $links = [
        'home' => ['/m/distributor.php', 'Business Center'],
        'announcements' => ['/m/business-announcements.php', 'Announcements'.($unreadAnnouncements > 0 ? ' ('.$unreadAnnouncements.' new)' : '')],
        'support' => ['/m/business-support.php', 'Support tickets'],
        'kyc' => ['/m/business-kyc.php', 'Verification (KYC)'],
        'profile' => ['/m/business-profile.php', 'Profile & payout account'],
    ];
    $html = '<nav class="sup-nav" aria-label="Business Center">';
    foreach ($links as $key => [$href, $label]) {
        $html .= '<a href="'.esc($href).'"'.($key === $active ? ' class="on" aria-current="page"' : '').'>'.esc($label).'</a>';
    }
    return $html.'</nav>';
}

/** Extra styles for the SUPPORT pages; the Business Center base (.biz, .biz-panel, .biz-table ...) comes from theme.css. */
function support_business_styles(): string
{
    return '<style>'
        .'.sup-nav{display:flex;flex-wrap:wrap;gap:6px;margin:0 0 20px}.sup-nav a{padding:.45rem .85rem;border:1px solid var(--line);border-radius:999px;font-size:.85rem;color:var(--ink);text-decoration:none;background:var(--paper)}'
        .'.sup-nav a.on{background:var(--forest);color:#fff;border-color:var(--forest)}'
        .'.sup-msg{border:1px solid var(--line);border-radius:12px;padding:12px 14px;margin-bottom:10px;background:var(--paper)}'
        .'.sup-msg.staff{border-left:4px solid var(--forest)}.sup-msg.system{background:transparent;color:var(--muted);font-size:.85rem}'
        .'.sup-msg header{font-size:.78rem;color:var(--muted);margin-bottom:6px}'
        .'.sup-grid{display:grid;grid-template-columns:1fr 1fr;gap:18px}@media(max-width:820px){.sup-grid{grid-template-columns:1fr}}'
        .'.sup-err{background:#fdece8;border:1px solid #f3c6ba;color:#9a3a22;border-radius:10px;padding:.7rem .9rem;font-size:.9rem;margin-bottom:14px}'
        .'.biz .field select,.biz .field textarea,.biz .field input{width:100%;border:1px solid var(--line);border-radius:11px;padding:.75rem .9rem;font:inherit;background:#fff;color:var(--ink)}'
        .'.biz .field input[type=checkbox]{width:auto;margin-right:.4rem}.biz .field.check{display:flex;align-items:flex-start;gap:.3rem;font-size:.9rem}'
        .'.biz .field small{display:block;color:var(--muted);font-size:.78rem;margin-top:.25rem}'
        .'.sup-unread{display:inline-block;background:var(--forest);color:#fff;border-radius:999px;font-size:.68rem;padding:.1rem .5rem;margin-left:.4rem;vertical-align:middle}'
        .'.sup-body{white-space:pre-wrap;overflow-wrap:anywhere;line-height:1.6}'
        .'</style>';
}
