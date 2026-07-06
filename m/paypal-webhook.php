<?php
/* PayPal webhook — server-side safety net so a captured payment NEVER goes untracked,
   even if the buyer's browser dies between capture and our redirect.
   Configure in PayPal developer dashboard: event PAYMENT.CAPTURE.COMPLETED -> this URL,
   then set PAYPAL_WEBHOOK_ID in the environment. Without that env this endpoint refuses
   everything (secure default). Every event is signature-verified against PayPal's API. */
require __DIR__.'/inc/lib.php';
require __DIR__.'/inc/pay.php';
require __DIR__.'/inc/orders.php';
header('Content-Type: application/json; charset=utf-8');
@ini_set('display_errors', 0);

$webhookId = getenv('PAYPAL_WEBHOOK_ID') ?: '';
if ($webhookId === '' || !paypal_ready()) { http_response_code(503); echo json_encode(['ok'=>false,'error'=>'webhook not configured']); exit; }

$raw = file_get_contents('php://input');
$event = json_decode((string)$raw, true);
if (!$event || empty($event['event_type'])) { http_response_code(400); echo json_encode(['ok'=>false]); exit; }

/* Verify the signature with PayPal (never trust the payload alone). */
function paypal_verify_webhook($webhookId, $raw, $event){
  $t = paypal_token(); if (!$t) return false;
  $h = function($k){ foreach ($_SERVER as $sk=>$sv){ if (strcasecmp($sk, 'HTTP_'.str_replace('-','_',$k)) === 0) return $sv; } return ''; };
  $payload = json_encode([
    'auth_algo'         => $h('PAYPAL-AUTH-ALGO'),
    'cert_url'          => $h('PAYPAL-CERT-URL'),
    'transmission_id'   => $h('PAYPAL-TRANSMISSION-ID'),
    'transmission_sig'  => $h('PAYPAL-TRANSMISSION-SIG'),
    'transmission_time' => $h('PAYPAL-TRANSMISSION-TIME'),
    'webhook_id'        => $webhookId,
    'webhook_event'     => $event,
  ]);
  $ch = curl_init(paypal_api_base().'/v1/notifications/verify-webhook-signature');
  curl_setopt_array($ch, [CURLOPT_POST=>true, CURLOPT_RETURNTRANSFER=>true, CURLOPT_TIMEOUT=>20,
    CURLOPT_HTTPHEADER=>['Content-Type: application/json','Authorization: Bearer '.$t], CURLOPT_POSTFIELDS=>$payload]);
  $r = curl_exec($ch); $code = curl_getinfo($ch, CURLINFO_HTTP_CODE); curl_close($ch);
  $j = json_decode((string)$r, true);
  return $code < 300 && (($j['verification_status'] ?? '') === 'SUCCESS');
}
if (!paypal_verify_webhook($webhookId, $raw, $event)) { http_response_code(401); echo json_encode(['ok'=>false,'error'=>'signature']); exit; }

if ($event['event_type'] === 'PAYMENT.CAPTURE.COMPLETED') {
  $res = $event['resource'] ?? [];
  $ppOid = (string)($res['supplementary_data']['related_ids']['order_id'] ?? '');
  $capId = (string)($res['id'] ?? '');
  $amt   = (float)($res['amount']['value'] ?? 0);
  $l = orders_db();
  if ($l && $ppOid !== '') {
    $st = mysqli_prepare($l, "SELECT ref, status FROM m_orders WHERE paypal_order_id=? LIMIT 1");
    mysqli_stmt_bind_param($st, 's', $ppOid); mysqli_stmt_execute($st);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($st));
    if ($row) {
      /* Order exists — make sure it's fully settled (all idempotent). */
      if (!in_array($row['status'], ['paid','processing','shipped','delivered'], true)) {
        $st2 = mysqli_prepare($l, "UPDATE m_orders SET status='paid' WHERE paypal_order_id=?");
        mysqli_stmt_bind_param($st2, 's', $ppOid); @mysqli_stmt_execute($st2);
      }
      @include_once __DIR__.'/inc/commission.php';
      if (function_exists('commission_capture')) @commission_capture($row['ref']);
      if (function_exists('inventory_apply'))   @inventory_apply($row['ref']);
      echo json_encode(['ok'=>true,'ref'=>$row['ref'],'action'=>'settled']); exit;
    }
    /* No order row — the browser died mid-capture. Record the money so it is NEVER untracked. */
    $ref = 'PPW-'.strtoupper(substr(md5($ppOid), 0, 8));
    $email = strtolower((string)($event['resource']['payee']['email_address'] ?? ''));  // payee, not payer — keep '' if absent
    $st3 = mysqli_prepare($l, "INSERT IGNORE INTO m_orders (ref,email,total,status,source,paypal_order_id,paypal_capture_id) VALUES (?,?,?,?,'paypal-webhook',?,?)");
    $status = 'paid';
    mysqli_stmt_bind_param($st3, 'ssdsss', $ref, $email, $amt, $status, $ppOid, $capId);
    @mysqli_stmt_execute($st3);
    echo json_encode(['ok'=>true,'ref'=>$ref,'action'=>'recovered']); exit;
  }
}
echo json_encode(['ok'=>true,'action'=>'ignored']);
