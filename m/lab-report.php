<?php
declare(strict_types=1);
/* A published laboratory report, shown in the browser. Hidden reports are never served here (admins open them from Admin > Lab reports). */
require_once __DIR__.'/inc/lib.php';
$id = (int)($_GET['id'] ?? 0);
$db = db();
if ($id > 0 && $db && lab_reports_table_ready()) {
    $st = $db->prepare("SELECT * FROM m_lab_reports WHERE id=? AND status='published' LIMIT 1");
    $st->bind_param('i', $id); $st->execute();
    $row = $st->get_result()->fetch_assoc();
    if ($row && lab_report_send($row)) exit;
}
http_response_code(404);
header('Content-Type: text/plain; charset=utf-8');
echo 'That report is not available.';
