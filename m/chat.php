<?php
/* The chat widget's message endpoint: the same checks and the same support inbox as the contact form,
   answered as JSON so the panel can stay open. */
require_once __DIR__.'/inc/auth.php';
public_storefront_guard();
require_once __DIR__.'/inc/content.php';
header('Content-Type: application/json; charset=utf-8');
@ini_set('display_errors', '0');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); echo json_encode(['ok' => false, 'message' => 'Send the form.']); exit; }
$post = $_POST;
$topics = content_contact_topics();
if (!isset($topics[(string)($post['topic'] ?? '')])) $post['topic'] = isset($topics['other']) ? 'other' : (string)array_key_first($topics);
$result = content_contact_submit($post);
echo json_encode(['ok' => (bool)$result['ok'], 'message' => (string)$result['message'], 'errors' => array_values((array)($result['errors'] ?? []))]);
