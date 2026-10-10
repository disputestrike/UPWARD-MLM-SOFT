<?php
require_once __DIR__.'/inc/auth.php';
require_once __DIR__.'/inc/person_auth.php';
require_once __DIR__.'/admin/inc.php';

$ref = trim((string)($_GET['ref'] ?? ''));
$db = db(); $order = null; $items = [];
if ($ref !== '' && $db) {
  $stmt = $db->prepare('SELECT * FROM m_orders WHERE ref=? LIMIT 1');
  $stmt->bind_param('s', $ref); $stmt->execute();
  $order = $stmt->get_result()->fetch_assoc() ?: null;
}
if (!$order || !invoice_order_allowed($order)) {
  http_response_code(404);
  echo 'Not found.';
  exit;
}
$order = notify_order_load($db, (string)$order['ref']) ?: $order;
echo receipt_document_html($order, 'invoice');
