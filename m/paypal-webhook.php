<?php
declare(strict_types=1);

/* Signature-verified, idempotent PayPal reconciliation endpoint. Captures are
   finalized only against an immutable internal intent. Unmatched money is
   recorded for manual review; it never creates an incomplete paid order. */
require_once __DIR__.'/inc/lib.php';
require_once __DIR__.'/inc/pay.php';
require_once __DIR__.'/inc/orders.php';
require_once __DIR__.'/inc/payments.php';
require_once __DIR__.'/inc/paypal_vault.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
@ini_set('display_errors', '0');

function webhook_json(array $payload, int $status=200): void {
  http_response_code($status);
  echo json_encode($payload, JSON_UNESCAPED_SLASHES);
  exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') webhook_json(['ok'=>false], 405);
if (paypal_webhook_id() === '' || !paypal_ready()) {
  webhook_json(['ok'=>false,'error'=>'webhook not configured'], 503);
}
$length = (int)($_SERVER['CONTENT_LENGTH'] ?? 0);
if ($length <= 0 || $length > 262144) webhook_json(['ok'=>false,'error'=>'invalid body'], 413);

$raw = (string)file_get_contents('php://input');
$event = json_decode($raw, true);
if (!is_array($event) || empty($event['id']) || empty($event['event_type'])) {
  webhook_json(['ok'=>false,'error'=>'invalid event'], 400);
}

function paypal_verify_webhook(string $webhookId, array $event): bool {
  $token = paypal_token();
  if ($token === '') return false;
  $header = static function (string $name): string {
    $serverKey = 'HTTP_'.str_replace('-', '_', strtoupper($name));
    return substr(trim((string)($_SERVER[$serverKey] ?? '')), 0, 2048);
  };
  $payload = json_encode([
    'auth_algo'=>$header('PAYPAL-AUTH-ALGO'),
    'cert_url'=>$header('PAYPAL-CERT-URL'),
    'transmission_id'=>$header('PAYPAL-TRANSMISSION-ID'),
    'transmission_sig'=>$header('PAYPAL-TRANSMISSION-SIG'),
    'transmission_time'=>$header('PAYPAL-TRANSMISSION-TIME'),
    'webhook_id'=>$webhookId,
    'webhook_event'=>$event,
  ], JSON_UNESCAPED_SLASHES);
  if ($payload === false) return false;

  /* through paypal_http() like every other PayPal call (m/inc/pay.php), so tests replay PayPal's answer; the check is
     unchanged: PayPal itself must answer verification_status SUCCESS for this webhook id and these headers */
  $reply = paypal_http('POST', paypal_api_base().'/v1/notifications/verify-webhook-signature', ['Content-Type: application/json','Authorization: Bearer '.$token], $payload, 20);
  $status = (int)$reply['status'];
  $body = json_decode($reply['body'], true);
  return $status >= 200 && $status < 300 && is_array($body) && (($body['verification_status'] ?? '') === 'SUCCESS');
}

if (!paypal_verify_webhook(paypal_webhook_id(), $event)) {
  webhook_json(['ok'=>false,'error'=>'signature'], 401);
}

$eventId = substr((string)$event['id'], 0, 127);
$eventType = substr((string)$event['event_type'], 0, 80);
$payloadHash = hash('sha256', $raw);

if ($eventType === 'PAYMENT.CAPTURE.COMPLETED') {
  $details = paypal_webhook_capture_details($event);
  $providerOrderId = (string)$details['order_id'];
  $db = orders_db();
  /* no database is a passing failure, never "unknown order": answer 503 so PayPal delivers the event again */
  if (!$db || !@mysqli_query($db, 'SELECT 1')) webhook_json(['ok'=>false,'action'=>'retry'], 503);
  $lookup = $providerOrderId !== '' ? payment_intent_lookup($db, $providerOrderId) : ['ok'=>true, 'row'=>null];
  /* a lookup that could not run is a passing failure, never "no such order" */
  if (empty($lookup['ok'])) webhook_json(['ok'=>false,'action'=>'retry'], 503);
  $intent = $lookup['row'];
  /* a Smartship renewal whose create call timed out before PayPal's order id came back names itself in custom_id */
  if (!$intent && paypal_vault_claim_capture($db, (array)($event['resource'] ?? []), $providerOrderId)) {
    $lookup = payment_intent_lookup($db, $providerOrderId);
    if (empty($lookup['ok'])) webhook_json(['ok'=>false,'action'=>'retry'], 503);
    $intent = $lookup['row'];
  }
  if (!$intent) {
    $recorded = payment_record_unmatched_event(
      $eventId,
      $eventType,
      $details,
      $payloadHash,
      'intent_not_found'
    );
    /* acknowledge only once the unmatched capture is on record for a person to review */
    webhook_json($recorded ? ['ok'=>true,'action'=>'manual_review'] : ['ok'=>false,'action'=>'retry'], $recorded ? 202 : 503);
  }

  /* Normalize the webhook capture into the same structure used by browser
     capture finalization, keeping one validation and transaction path. */
  $resource = $event['resource'] ?? [];
  $normalized = [
    'id'=>$providerOrderId,
    'status'=>'COMPLETED',
    'purchase_units'=>[[
      'payee'=>['merchant_id'=>(string)($resource['payee']['merchant_id'] ?? '')],
      'payments'=>['captures'=>[$resource]],
    ]],
  ];
  $result = payment_finalize_capture(
    $providerOrderId,
    $normalized,
    $eventId,
    $eventType,
    $payloadHash
  );
  if (empty($result['ok'])) {
    /* parked for a person, or never settleable: acknowledge. A passing failure rolled everything back: answer 503 so
       PayPal delivers the event again (it retries for up to three days) instead of the capture being lost. */
    if (payment_finalize_is_terminal((string)($result['code'] ?? ''))) webhook_json(['ok'=>true,'action'=>'manual_review'], 202);
    webhook_json(['ok'=>false,'action'=>'retry'], 503);
  }
  webhook_json([
    'ok'=>true,
    'action'=>!empty($result['duplicate']) ? 'duplicate' : 'settled',
    'ref'=>$result['ref'],
  ]);
}

$resource = $event['resource'] ?? [];
/* Saved PayPal for Smartship renewals: a token created during a Smartship purchase is kept for that buyer; a deleted one
   is never charged again. No money moves here. */
if ($eventType === 'VAULT.PAYMENT-TOKEN.CREATED' || $eventType === 'VAULT.PAYMENT-TOKEN.DELETED') {
  $db = orders_db();
  if (!$db || !@mysqli_query($db, 'SELECT 1')) webhook_json(['ok'=>false,'action'=>'retry'], 503);
  $action = paypal_vault_webhook($db, $eventType, is_array($resource) ? $resource : []);
  webhook_json(['ok'=>$action !== 'retry','action'=>$action], $action === 'retry' ? 503 : 200);
}
if ($eventType === 'PAYMENT.CAPTURE.REFUNDED') {
  $result = payment_reconcile_refund($eventId, $eventType, $resource, $payloadHash);
  if (!empty($result['ok']) && in_array((string)($result['action']??''), ['refund_full','refund_partial','duplicate'], true)) {
    $refundId = substr((string)($resource['id']??''), 0, 127);
    $refundDb = orders_db();
    if ($refundDb && $refundId !== '') {
      $complete = mysqli_prepare($refundDb, "UPDATE m_financial_actions SET status='executed',executed_at=COALESCE(executed_at,NOW()),execution_error='',row_version=row_version+1 WHERE provider_ref=? AND status='executing'");
      if ($complete) { mysqli_stmt_bind_param($complete, 's', $refundId); @mysqli_stmt_execute($complete); }
    }
  }
  webhook_json(
    ['ok'=>!empty($result['ok']),'action'=>$result['action']??'retry','ref'=>$result['ref']??null],
    ($result['action']??'') === 'retry' ? 500 : (($result['action']??'') === 'manual_review' ? 202 : 200)
  );
}

$disputeTypes = [
  'CUSTOMER.DISPUTE.CREATED',
  'CUSTOMER.DISPUTE.UPDATED',
  'CUSTOMER.DISPUTE.RESOLVED',
];
if (in_array($eventType, $disputeTypes, true)) {
  $result = payment_reconcile_dispute($eventId, $eventType, $resource, $payloadHash);
  webhook_json(
    ['ok'=>!empty($result['ok']),'action'=>$result['action']??'retry','ref'=>$result['ref']??null],
    ($result['action']??'') === 'retry' ? 500 : 202
  );
}

/* Other financial events are durably recorded for operator review and do not
   mutate orders, inventory, commissions, or payouts automatically. */
$details = [
  'order_id'=>(string)($resource['supplementary_data']['related_ids']['order_id'] ?? ''),
  'capture_id'=>(string)($resource['supplementary_data']['related_ids']['capture_id'] ?? $resource['id'] ?? ''),
  'amount'=>(string)($resource['amount']['value'] ?? ''),
  'currency'=>(string)($resource['amount']['currency_code'] ?? ''),
];
$reviewTypes = [
  'PAYMENT.CAPTURE.REVERSED',
];
$manual = in_array($eventType, $reviewTypes, true);
payment_record_unmatched_event(
  $eventId,
  $eventType,
  $details,
  $payloadHash,
  $manual ? 'financial_review_required' : 'event_not_actionable'
);
webhook_json(['ok'=>true,'action'=>$manual ? 'manual_review' : 'ignored'], $manual ? 202 : 200);
