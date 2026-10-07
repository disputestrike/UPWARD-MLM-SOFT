<?php
require_once __DIR__.'/inc/mailer.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  http_response_code(405);
  header('Allow: POST');
  exit;
}

$body = (string)file_get_contents('php://input');
$svixId = trim((string)($_SERVER['HTTP_SVIX_ID'] ?? ''));
$svixTimestamp = trim((string)($_SERVER['HTTP_SVIX_TIMESTAMP'] ?? ''));
$svixSignature = trim((string)($_SERVER['HTTP_SVIX_SIGNATURE'] ?? ''));

if (!resend_webhook_signature_valid($body, $svixId, $svixTimestamp, $svixSignature)) {
  http_response_code(401);
  header('Content-Type: application/json; charset=utf-8');
  echo '{"ok":false}';
  exit;
}

list($ok, $outcome) = resend_webhook_process($body, $svixId);
http_response_code($ok ? 200 : 422);
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
echo json_encode(['ok'=>$ok,'outcome'=>$outcome], JSON_UNESCAPED_SLASHES);
