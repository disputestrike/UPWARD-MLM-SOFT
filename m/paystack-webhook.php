<?php
declare(strict_types=1);

/* Paystack webhook. Every request must carry x-paystack-signature, the HMAC-SHA512 of the raw
   body with the secret key. Successful charges settle through the same paid-order pipeline as
   the browser return, exactly once; refund events confirm or flag refunds; anything else is
   recorded and ignored. Responds 200 only for work that was done or recorded. When the database
   cannot be reached, a lookup cannot run or the event cannot be written, it answers 500 so
   Paystack sends the event again (go-live audit 2026-11-12, #85). Not authentic: 401. */
require_once __DIR__.'/inc/lib.php';
require_once __DIR__.'/inc/payments.php';
require_once __DIR__.'/inc/paystack.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
@ini_set('display_errors', '0');

function paystack_webhook_json(array $payload, int $status = 200): void
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_SLASHES);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') paystack_webhook_json(['ok'=>false], 405);
if (paystack_secret_key() === '') paystack_webhook_json(['ok'=>false, 'error'=>'webhook not configured'], 503);
$length = (int)($_SERVER['CONTENT_LENGTH'] ?? 0);
if ($length <= 0 || $length > 262144) paystack_webhook_json(['ok'=>false, 'error'=>'invalid body'], 413);

$raw = (string)file_get_contents('php://input');
$signature = substr((string)($_SERVER['HTTP_X_PAYSTACK_SIGNATURE'] ?? ''), 0, 256);
if (!paystack_webhook_signature_valid($raw, $signature)) paystack_webhook_json(['ok'=>false, 'error'=>'signature'], 401);

$payload = json_decode($raw, true);
$event = is_array($payload) ? substr((string)($payload['event'] ?? ''), 0, 60) : '';
$data = is_array($payload['data'] ?? null) ? $payload['data'] : [];
if ($event === '' || !$data) paystack_webhook_json(['ok'=>false, 'error'=>'invalid event'], 400);
$payloadHash = hash('sha256', $raw);

if ($event === 'charge.success') {
    $reference = substr((string)($data['reference'] ?? ''), 0, 100);
    $transactionId = substr((string)($data['id'] ?? ''), 0, 40);
    $result = payment_finalize_paystack(
        $reference,
        $data,
        substr('charge.success:'.$transactionId.':'.substr($payloadHash, 0, 16), 0, 127),
        'PAYSTACK.CHARGE.SUCCESS',
        $payloadHash
    );
    if (!empty($result['ok'])) paystack_webhook_json(['ok'=>true, 'action'=>!empty($result['duplicate']) ? 'duplicate' : 'settled', 'ref'=>$result['ref']]);
    if (!empty($result['retry'])) paystack_webhook_json(['ok'=>false, 'action'=>'retry'], 500);
    paystack_webhook_json(['ok'=>true, 'action'=>'manual_review']);
}

if (in_array($event, ['refund.pending','refund.processing','refund.processed','refund.failed'], true)) {
    $result = paystack_reconcile_refund_event($event, $data, $payloadHash);
    if (($result['action'] ?? '') === 'retry') paystack_webhook_json(['ok'=>false, 'action'=>'retry'], 500);
    paystack_webhook_json(['ok'=>true, 'action'=>$result['action'] ?? 'noted']);
}

$details = [
    'order_id' => (string)($data['reference'] ?? ($data['transaction_reference'] ?? '')),
    'capture_id' => (string)($data['id'] ?? ''),
    'amount' => is_numeric($data['amount'] ?? null) ? number_format((int)$data['amount'] / 100, 2, '.', '') : '',
    'currency' => (string)($data['currency'] ?? ''),
];
$review = in_array($event, ['charge.dispute.create','charge.dispute.remind','charge.dispute.resolve'], true);
$recorded = payment_record_unmatched_event(
    substr($event.':'.substr($payloadHash, 0, 32), 0, 127),
    strtoupper('PAYSTACK.'.$event),
    $details,
    $payloadHash,
    $review ? 'financial_review_required' : 'event_not_actionable',
    'paystack'
);
/* a dispute that could not be written down must come again; an event nobody acts on may be dropped */
if (!$recorded && $review) paystack_webhook_json(['ok'=>false, 'action'=>'retry'], 500);
if ($review && function_exists('owner_alert')) {
    @owner_alert('paystack-dispute:'.substr($payloadHash, 0, 32), 'Paystack dispute to answer',
        'Paystack reports a dispute ('.$event.') on a payment'.($details['order_id'] !== '' ? ' with reference '.$details['order_id'] : '').'. Disputes have a deadline: open the Paystack dashboard and answer it. It is also recorded in Admin > Payments to review.',
        '/m/admin/payment-review.php');
}
paystack_webhook_json(['ok'=>true, 'action'=>$review ? 'manual_review' : 'ignored']);
