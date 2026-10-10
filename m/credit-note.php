<?php
declare(strict_types=1);
/* Opens one order's credit note from the signed link in an email. No sign-in; the link names the
   order and cannot be used for anything else (see notify_doc_link()). */
require_once __DIR__.'/inc/lib.php';
$ref = (string)($_GET['o'] ?? ''); $expires = (string)($_GET['x'] ?? ''); $signature = (string)($_GET['s'] ?? '');
$db = db();
$order = ($db && notify_doc_valid('credit-note', $ref, $expires, $signature)) ? notify_order_load($db, $ref) : null;
if (!$order || (float)$order['amount_refunded'] <= 0) {
  http_response_code(404);
  header('Cache-Control: no-store');
  echo 'This link has expired or is not valid. Sign in to your account to open your orders.';
  exit;
}
header('Cache-Control: private, no-store');
header('X-Robots-Tag: noindex, nofollow');
echo receipt_document_html($order, 'credit-note');
