<?php
declare(strict_types=1);

/*
 * SUPPORT package — shared library.
 *
 *   Private files     support_store_upload(), support_file_get(), support_file_path()
 *   Audit             support_audit()
 *   Tickets           support_ticket_open(), support_ticket_reply(), support_ticket_close(),
 *                     support_ticket_reopen(), support_ticket_assign(), support_ticket_auto_close()
 *   Announcements     announcement_save(), announcement_set_status(), announcements_for_member(),
 *                     announcement_mark_read(), announcement_read_receipts(), announcements_unread_count()
 *   Settings          support_settings() — every owner-editable number, stored under support.* in m_settings.
 *
 * KYC and payout profiles live in m/inc/kyc.php.
 */

const SUPPORT_TICKET_STATUSES = ['open', 'answered', 'closed'];
const SUPPORT_TICKET_PRIORITIES = ['normal', 'high', 'urgent'];
const SUPPORT_DEFAULT_CATEGORIES = [
    'Orders and delivery', 'Payments and refunds', 'Commissions and payouts', 'Account and profile',
    'KYC and verification', 'Products', 'Technical problem', 'Other',
];

/* ---------- settings ---------- */

function support_settings(): array
{
    $categories = function_exists('setting') ? setting('support.ticket_categories', SUPPORT_DEFAULT_CATEGORIES) : SUPPORT_DEFAULT_CATEGORIES;
    if (!is_array($categories)) $categories = SUPPORT_DEFAULT_CATEGORIES;
    $categories = array_values(array_filter(array_map(static fn($c) => substr(trim((string)$c), 0, 60), $categories), static fn($c) => $c !== ''));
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

/* ---------- audit ---------- */

function support_audit(mysqli $db, string $entityType, int $entityId, string $personRef, string $action, string $actorType, string $actorId, string $detail = ''): void
{
    $detail = substr($detail, 0, 500);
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

/* ---------- private files ---------- */

function support_upload_dir(): string
{
    $configured = trim((string)(getenv('SUPPORT_UPLOAD_DIR') ?: ''));
    if ($configured !== '') return rtrim($configured, '/\\');
    $productDir = trim((string)(getenv('UPLOAD_DIR') ?: ''));
    return $productDir !== '' ? dirname($productDir).DIRECTORY_SEPARATOR.'support-files' : sys_get_temp_dir().DIRECTORY_SEPARATOR.'upward-support-files';
}

/**
 * Validate and store one uploaded file privately, then record it in m_support_files.
 * $fromHttp must stay true for every web request (the file must be a genuine PHP upload);
 * integration tests pass false to store a fixture file.
 * Returns [true, fileRow] or [false, message].
 */
function support_store_upload(mysqli $db, array $file, string $purpose, string $personRef, string $uploadedBy, bool $fromHttp = true): array
{
    if (!in_array($purpose, ['ticket', 'kyc', 'payout'], true)) return [false, 'Unknown upload purpose.'];
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || empty($file['tmp_name'])) return [false, 'Choose a file to upload.'];
    $tmp = (string)$file['tmp_name'];
    if ($fromHttp && !is_uploaded_file($tmp)) return [false, 'The upload was not received correctly.'];
    if (!is_file($tmp)) return [false, 'The upload was not received correctly.'];
    $size = (int)filesize($tmp);
    $maxBytes = support_settings()['attachment_max_mb'] * 1024 * 1024;
    if ($size < 1 || $size > $maxBytes) return [false, 'Files must be between 1 byte and '.support_settings()['attachment_max_mb'].' MB.'];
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
    $original = substr(preg_replace('/[^A-Za-z0-9 ._-]/', '', basename((string)($file['name'] ?? 'upload'))), 0, 190);
    $ref = 'SF-'.strtoupper(bin2hex(random_bytes(8)));
    $stmt = $db->prepare('INSERT INTO m_support_files (file_ref,purpose,person_ref,uploaded_by,stored_file,original_name,mime,size_bytes,sha256) VALUES (?,?,?,?,?,?,?,?,?)');
    $stmt->bind_param('sssssssis', $ref, $purpose, $personRef, $uploadedBy, $stored, $original, $mime, $size, $hash);
    if (!$stmt->execute()) {
        @unlink($path);
        return [false, 'Could not record the file.'];
    }
    return [true, ['id' => (int)$db->insert_id, 'file_ref' => $ref, 'purpose' => $purpose, 'person_ref' => $personRef,
        'stored_file' => $stored, 'original_name' => $original, 'mime' => $mime, 'size_bytes' => $size, 'sha256' => $hash]];
}

function support_file_get(mysqli $db, int $fileId): ?array
{
    $stmt = $db->prepare('SELECT * FROM m_support_files WHERE id=? LIMIT 1');
    $stmt->bind_param('i', $fileId);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc() ?: null;
}

function support_file_path(array $file): string
{
    return support_upload_dir().DIRECTORY_SEPARATOR.basename((string)$file['stored_file']);
}

/** Streams a stored file inline with safe headers. */
function support_file_send(array $file): void
{
    $path = support_file_path($file);
    if (!is_file($path)) {
        http_response_code(404);
        exit('File unavailable.');
    }
    $name = preg_replace('/[^A-Za-z0-9_.-]/', '', (string)$file['file_ref']);
    header('Content-Type: '.(string)$file['mime']);
    header('Content-Length: '.filesize($path));
    header('Content-Disposition: inline; filename="'.$name.'"');
    header('Cache-Control: private, no-store');
    header('X-Content-Type-Options: nosniff');
    header("Content-Security-Policy: default-src 'none'; img-src 'self'; style-src 'unsafe-inline'; sandbox");
    readfile($path);
    exit;
}

/** A member may see a file they uploaded, or a non-internal staff attachment on their own ticket. */
function support_file_member_can_view(mysqli $db, array $file, string $personRef): bool
{
    if ($personRef === '') return false;
    if (hash_equals((string)$file['person_ref'], $personRef) && (string)$file['purpose'] !== 'ticket') return true;
    if ((string)$file['purpose'] !== 'ticket') return false;
    $fileId = (int)$file['id'];
    $stmt = $db->prepare('SELECT 1 FROM m_support_messages message JOIN m_support_tickets ticket ON ticket.id=message.ticket_id
        WHERE message.file_id=? AND message.is_internal=0 AND ticket.person_ref=? LIMIT 1');
    $stmt->bind_param('is', $fileId, $personRef);
    $stmt->execute();
    return (bool)$stmt->get_result()->fetch_row();
}

/* ---------- tickets ---------- */

function support_text(string $value, int $max): string
{
    $value = str_replace("\r\n", "\n", trim($value));
    $value = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $value) ?? '';
    return mb_substr($value, 0, $max);
}

function support_person(mysqli $db, string $personRef): ?array
{
    $stmt = $db->prepare('SELECT person_ref,legacy_distributor_id,display_name,canonical_email,current_rank,status,account_kind FROM m_people WHERE person_ref=? LIMIT 1');
    $stmt->bind_param('s', $personRef);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc() ?: null;
}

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

/** Admin queue with filters: status, category, assigned (operator id, 'none' or ''), q (ref, member id, subject). */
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
    $assigned = (string)($filters['assigned'] ?? '');
    if ($assigned === 'none') $where[] = "ticket.assigned_to=''";
    elseif ($assigned !== '') { $where[] = 'ticket.assigned_to=?'; $types .= 's'; $params[] = $assigned; }
    $q = trim((string)($filters['q'] ?? ''));
    if ($q !== '') {
        $like = '%'.$q.'%';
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
        WHERE {$whereSql} ORDER BY FIELD(ticket.status,'open','answered','closed'),FIELD(ticket.priority,'urgent','high','normal'),ticket.last_reply_at ASC LIMIT {$limit} OFFSET {$offset}");
    if ($types !== '') $stmt->bind_param($types, ...$params);
    $stmt->execute();
    return ['total' => $total, 'rows' => $stmt->get_result()->fetch_all(MYSQLI_ASSOC)];
}

/** Opens a ticket for a Brand Partner. $file is an already-stored m_support_files row or null. */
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
    return ['ok' => true, 'message' => 'Ticket '.$ref.' is open. Our support team will reply here and by email.', 'ticket_ref' => $ref, 'ticket_id' => $ticketId];
}

function support_message_insert(mysqli $db, int $ticketId, string $authorType, string $authorId, string $body, bool $internal, ?int $fileId): int
{
    $internalInt = $internal ? 1 : 0;
    $stmt = $db->prepare('INSERT INTO m_support_messages (ticket_id,author_type,author_id,body,is_internal,file_id) VALUES (?,?,?,?,?,?)');
    $stmt->bind_param('isssii', $ticketId, $authorType, $authorId, $body, $internalInt, $fileId);
    if (!$stmt->execute()) throw new RuntimeException('message_insert_failed');
    return (int)$db->insert_id;
}

/**
 * Adds a reply. $actorType is 'member' (actorId = person_ref, must own the ticket) or 'staff'
 * (actorId = named operator). Staff may add an internal note that the member never sees.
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
        if ($file !== null && ($file['purpose'] !== 'ticket' || ($actorType === 'member' && !hash_equals((string)$file['person_ref'], $actorId)))) throw new DomainException('The attachment does not belong to this ticket.');
        $ticketId = (int)$ticket['id'];
        support_message_insert($db, $ticketId, $actorType, $actorId, $body, $internal, $file ? (int)$file['id'] : null);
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
        support_notify_member($db, (string)$ticket['person_ref'], 'account_ticket_reply', 'Reply on support ticket '.$ticketRef,
            'Our support team replied to your ticket <b>'.esc($ticketRef).'</b> ('.esc((string)$ticket['subject']).').',
            ['label' => 'Read the reply', 'path' => '/m/business-support-ticket.php?ref='.rawurlencode($ticketRef)],
            'ticket-reply:'.$ticketRef.':'.$db->insert_id.':'.bin2hex(random_bytes(4)));
    }
    return ['ok' => true, 'message' => $internal ? 'Internal note saved.' : 'Reply sent.'];
}

function support_ticket_close(mysqli $db, string $ticketRef, string $actorType, string $actorId, string $note = ''): array
{
    if (!in_array($actorType, ['member', 'staff', 'system'], true) || $actorId === '') return ['ok' => false, 'message' => 'A named actor is required.'];
    $ticket = support_ticket_get($db, $ticketRef, $actorType === 'member' ? $actorId : null);
    if (!$ticket) return ['ok' => false, 'message' => 'Ticket not found.'];
    if ($ticket['status'] === 'closed') return ['ok' => false, 'message' => 'This ticket is already closed.'];
    $ticketId = (int)$ticket['id'];
    if (!$db->begin_transaction()) return ['ok' => false, 'message' => 'Could not close the ticket.'];
    try {
        $stmt = $db->prepare("UPDATE m_support_tickets SET status='closed',closed_at=NOW(),closed_by=? WHERE id=? AND status<>'closed'");
        $closedBy = $actorType.':'.$actorId;
        $stmt->bind_param('si', $closedBy, $ticketId);
        $stmt->execute();
        if ($stmt->affected_rows !== 1) throw new RuntimeException('close_race');
        $note = support_text($note, 500);
        $message = $actorType === 'member' ? 'Closed by the Brand Partner.' : ($actorType === 'system' ? 'Closed automatically after no reply.' : 'Closed by support.');
        support_message_insert($db, $ticketId, 'system', $actorId, $message.($note !== '' ? ' '.$note : ''), false, null);
        support_audit($db, 'ticket', $ticketId, (string)$ticket['person_ref'], 'closed', $actorType, $actorId, $note);
        if (!$db->commit()) throw new RuntimeException('close_commit_failed');
    } catch (Throwable $error) {
        $db->rollback();
        return ['ok' => false, 'message' => 'Could not close the ticket.'];
    }
    return ['ok' => true, 'message' => 'Ticket closed.'];
}

function support_ticket_reopen(mysqli $db, string $ticketRef, string $actorType, string $actorId, string $reason = ''): array
{
    if (!in_array($actorType, ['member', 'staff'], true) || $actorId === '') return ['ok' => false, 'message' => 'A named actor is required.'];
    $ticket = support_ticket_get($db, $ticketRef, $actorType === 'member' ? $actorId : null);
    if (!$ticket) return ['ok' => false, 'message' => 'Ticket not found.'];
    if ($ticket['status'] !== 'closed') return ['ok' => false, 'message' => 'Only a closed ticket can be reopened.'];
    $days = support_settings()['ticket_reopen_days'];
    if ($actorType === 'member' && ($days === 0 || strtotime((string)$ticket['closed_at']) < time() - $days * 86400)) {
        return ['ok' => false, 'message' => 'This ticket was closed more than '.$days.' days ago. Please open a new ticket.'];
    }
    $reason = support_text($reason, 2000);
    if ($actorType === 'member' && mb_strlen($reason) < 5) return ['ok' => false, 'message' => 'Tell us why you are reopening the ticket.'];
    $ticketId = (int)$ticket['id'];
    if (!$db->begin_transaction()) return ['ok' => false, 'message' => 'Could not reopen the ticket.'];
    try {
        $stmt = $db->prepare("UPDATE m_support_tickets SET status='open',closed_at=NULL,closed_by='',reopened_count=reopened_count+1,last_reply_by=?,last_reply_at=NOW() WHERE id=? AND status='closed'");
        $stmt->bind_param('si', $actorType, $ticketId);
        $stmt->execute();
        if ($stmt->affected_rows !== 1) throw new RuntimeException('reopen_race');
        support_message_insert($db, $ticketId, $actorType === 'member' ? 'member' : 'staff', $actorId, 'Reopened: '.($reason !== '' ? $reason : 'reopened by support.'), false, null);
        support_audit($db, 'ticket', $ticketId, (string)$ticket['person_ref'], 'reopened', $actorType, $actorId, $reason);
        if (!$db->commit()) throw new RuntimeException('reopen_commit_failed');
    } catch (Throwable $error) {
        $db->rollback();
        return ['ok' => false, 'message' => 'Could not reopen the ticket.'];
    }
    return ['ok' => true, 'message' => 'Ticket reopened.'];
}

/** Staff: assign (operator id or '' to unassign) and set priority. */
function support_ticket_assign(mysqli $db, string $ticketRef, string $assignee, string $priority, string $operatorId): array
{
    if ($operatorId === '') return ['ok' => false, 'message' => 'Named operator sign-in is required.'];
    if (!in_array($priority, SUPPORT_TICKET_PRIORITIES, true)) return ['ok' => false, 'message' => 'Choose a valid priority.'];
    $assignee = substr(preg_replace('/[^A-Za-z0-9_.-]/', '', $assignee), 0, 110);
    $ticket = support_ticket_get($db, $ticketRef);
    if (!$ticket) return ['ok' => false, 'message' => 'Ticket not found.'];
    $ticketId = (int)$ticket['id'];
    $stmt = $db->prepare('UPDATE m_support_tickets SET assigned_to=?,priority=? WHERE id=?');
    $stmt->bind_param('ssi', $assignee, $priority, $ticketId);
    if (!$stmt->execute()) return ['ok' => false, 'message' => 'Could not update the ticket.'];
    support_audit($db, 'ticket', $ticketId, (string)$ticket['person_ref'], 'assigned', 'staff', $operatorId, 'assignee='.($assignee ?: 'none').' priority='.$priority);
    return ['ok' => true, 'message' => $assignee === '' ? 'Ticket unassigned; priority '.$priority.'.' : 'Assigned to '.$assignee.'; priority '.$priority.'.'];
}

/** Closes answered tickets whose member has not replied within support.ticket_auto_close_days. Idempotent. */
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
        $result = support_ticket_close($db, (string)$row['ticket_ref'], 'system', 'auto-close', 'No reply for '.$days.' days; reopen it if you still need help.');
        if ($result['ok']) $closed++;
    }
    return $closed;
}

function support_ticket_counts(mysqli $db): array
{
    $counts = ['open' => 0, 'answered' => 0, 'closed' => 0, 'unassigned' => 0];
    $result = $db->query("SELECT status,COUNT(*) n,SUM(assigned_to='') unassigned FROM m_support_tickets GROUP BY status");
    if ($result) while ($row = $result->fetch_assoc()) {
        $counts[(string)$row['status']] = (int)$row['n'];
        if ($row['status'] !== 'closed') $counts['unassigned'] += (int)$row['unassigned'];
    }
    return $counts;
}

/* ---------- member notifications ---------- */

function support_notify_member(mysqli $db, string $personRef, string $flow, string $subject, string $bodyHtml, ?array $cta, string $dedupe): bool
{
    $person = support_person($db, $personRef);
    if (!$person || (string)$person['canonical_email'] === '') return false;
    if (!function_exists('mail_enqueue')) require_once __DIR__.'/mailer.php';
    if (!function_exists('mail_enqueue') || !function_exists('email_layout') || !function_exists('app_url')) return false;
    if (is_array($cta) && isset($cta['path'])) $cta = ['label' => (string)$cta['label'], 'url' => app_url().(string)$cta['path']];
    $html = email_layout($subject, '<p>Hello '.esc((string)($person['display_name'] ?: 'Brand Partner')).',</p><p>'.$bodyHtml.'</p>', $cta);
    return (bool)mail_enqueue((string)$person['canonical_email'], (string)$person['display_name'], $flow, $subject, $html, $dedupe);
}

/* ---------- announcements ---------- */

function announcement_get(mysqli $db, int $id): ?array
{
    $stmt = $db->prepare('SELECT * FROM m_announcements WHERE id=? LIMIT 1');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc() ?: null;
}

function announcement_datetime(string $value): ?string
{
    $value = trim($value);
    if ($value === '') return null;
    $time = strtotime($value);
    return $time === false ? '' : date('Y-m-d H:i:s', $time);
}

/** Create ($id = 0) or update an announcement. Returns ['ok','message','id']. */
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
    if ($words) return ['ok' => false, 'message' => 'Replace these words, which Upward does not use in partner communication: '.implode(', ', $words).'.'];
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

/** Words Upward never uses with Brand Partners (brand rules). */
function announcement_forbidden_words(string $text): array
{
    $found = [];
    foreach (['downline', 'recruit', 'passive income', 'get rich', 'distributor'] as $word) {
        if (stripos($text, $word) !== false) $found[] = $word;
    }
    return $found;
}

function announcement_set_status(mysqli $db, int $id, string $status, string $operatorId): array
{
    if ($operatorId === '') return ['ok' => false, 'message' => 'Named operator sign-in is required.'];
    if (!in_array($status, ['draft', 'published', 'archived'], true)) return ['ok' => false, 'message' => 'Unknown status.'];
    $existing = announcement_get($db, $id);
    if (!$existing) return ['ok' => false, 'message' => 'Announcement not found.'];
    if ($existing['status'] === $status) return ['ok' => true, 'message' => 'No change.'];
    $stmt = $db->prepare('UPDATE m_announcements SET status=?,updated_by=?,publish_at=CASE WHEN ?=\'published\' AND publish_at IS NULL THEN NOW() ELSE publish_at END WHERE id=?');
    $stmt->bind_param('sssi', $status, $operatorId, $status, $id);
    if (!$stmt->execute()) return ['ok' => false, 'message' => 'Could not change the status.'];
    support_audit($db, 'announcement', $id, '', 'status_'.$status, 'staff', $operatorId, (string)$existing['title']);
    return ['ok' => true, 'message' => 'Announcement '.$status.'.'];
}

function announcements_admin_list(mysqli $db): array
{
    $result = $db->query("SELECT announcement.*,(SELECT COUNT(*) FROM m_announcement_reads r WHERE r.announcement_id=announcement.id) read_count
        FROM m_announcements announcement ORDER BY FIELD(announcement.status,'published','draft','archived'),announcement.id DESC LIMIT 300");
    return $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
}

/** Published, in-window announcements this partner's rank can see, newest first, with read_at. */
function announcements_for_member(mysqli $db, array $person, int $limit = 50): array
{
    $limit = max(1, min(200, $limit));
    $personRef = (string)$person['person_ref'];
    $rank = (int)($person['current_rank'] ?? 0);
    $stmt = $db->prepare("SELECT announcement.id,announcement.title,announcement.body,announcement.pinned,announcement.publish_at,reads.read_at
        FROM m_announcements announcement LEFT JOIN m_announcement_reads reads ON reads.announcement_id=announcement.id AND reads.person_ref=?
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

/** Read receipts plus the size of the audience (active Brand Partners at or above the rank). */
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
    $rows = $db->prepare("SELECT reads.read_at,person.legacy_distributor_id,person.display_name FROM m_announcement_reads reads
        LEFT JOIN m_people person ON person.person_ref=reads.person_ref WHERE reads.announcement_id=? ORDER BY reads.read_at DESC LIMIT {$limit}");
    $rows->bind_param('i', $id);
    $rows->execute();
    $list = $rows->get_result()->fetch_all(MYSQLI_ASSOC);
    $count = $db->prepare('SELECT COUNT(*) FROM m_announcement_reads WHERE announcement_id=?');
    $count->bind_param('i', $id);
    $count->execute();
    return ['audience' => $audience, 'read' => (int)$count->get_result()->fetch_row()[0], 'rows' => $list];
}

/* ---------- Business Center shared chrome for SUPPORT pages ---------- */

function support_business_nav(string $active): string
{
    $links = [
        'home' => ['/m/distributor.php', 'Business Center'],
        'announcements' => ['/m/business-announcements.php', 'Announcements'],
        'support' => ['/m/business-support.php', 'Support'],
        'kyc' => ['/m/business-kyc.php', 'Verification (KYC)'],
        'profile' => ['/m/business-profile.php', 'Profile & payout account'],
    ];
    $html = '<nav class="sup-nav" aria-label="Business Center">';
    foreach ($links as $key => [$href, $label]) {
        $html .= '<a href="'.esc($href).'"'.($key === $active ? ' class="on" aria-current="page"' : '').'>'.esc($label).'</a>';
    }
    return $html.'</nav>';
}

function support_business_styles(): string
{
    return '<style>.biz{padding:34px 0 70px}.biz h1{font-family:Fraunces,serif;font-size:clamp(1.9rem,4vw,2.8rem);margin:.2rem 0 .6rem}'
        .'.biz-id{font-size:.78rem;letter-spacing:.08em;text-transform:uppercase;color:var(--muted)}'
        .'.biz-panel{background:var(--paper);border:1px solid var(--line);border-radius:16px;padding:18px;margin-bottom:18px}.biz-panel h2{font-family:Fraunces,serif;font-size:1.25rem;margin:0 0 .8rem}'
        .'.biz-table{width:100%;border-collapse:collapse;font-size:.9rem}.biz-table th{text-align:left;color:var(--muted);font-size:.72rem;text-transform:uppercase;letter-spacing:.04em;padding:.4rem;border-bottom:1px solid var(--line)}'
        .'.biz-table td{padding:.55rem .4rem;border-bottom:1px solid var(--line);vertical-align:top}.biz-pill{display:inline-block;border-radius:999px;padding:.12rem .55rem;font-size:.74rem;background:var(--cream,#f4eee2);border:1px solid var(--line)}'
        .'.biz-empty{color:var(--muted)}.sup-nav{display:flex;flex-wrap:wrap;gap:6px;margin:0 0 20px}.sup-nav a{padding:.45rem .8rem;border:1px solid var(--line);border-radius:999px;font-size:.85rem;color:var(--ink);text-decoration:none}'
        .'.sup-nav a.on{background:var(--forest,#175c43);color:#fff;border-color:transparent}.sup-msg{border:1px solid var(--line);border-radius:12px;padding:12px 14px;margin-bottom:10px;background:var(--paper)}'
        .'.sup-msg.staff{border-left:4px solid var(--forest,#175c43)}.sup-msg.system{background:transparent;color:var(--muted);font-size:.85rem}.sup-msg header{font-size:.78rem;color:var(--muted);margin-bottom:6px}'
        .'.sup-grid{display:grid;grid-template-columns:1fr 1fr;gap:18px}@media(max-width:820px){.sup-grid{grid-template-columns:1fr}.biz-table{font-size:.82rem}}'
        .'.sup-ok{background:#e7f4ec;border:1px solid #b9dcc6;border-radius:10px;padding:10px 14px;margin-bottom:14px}.sup-err{background:#fbeaea;border:1px solid #efc2c2;border-radius:10px;padding:10px 14px;margin-bottom:14px}'
        .'.biz .field{display:block;margin-bottom:12px}.biz .field span{display:block;font-size:.8rem;color:var(--muted);margin-bottom:4px}.biz .field input,.biz .field select,.biz .field textarea{width:100%;border:1px solid var(--line);border-radius:8px;padding:.6rem .7rem;font:inherit;background:#fff}'
        .'</style>';
}
