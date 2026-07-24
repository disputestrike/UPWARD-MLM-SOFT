<?php
declare(strict_types=1);

require_once __DIR__.'/orders.php';
require_once __DIR__.'/payment_integrity.php';

function payment_currency(): string {
  return function_exists('paypal_currency') ? paypal_currency() : 'USD';
}

function payment_release_ready(): bool {
  if (!checkout_enabled() || !paypal_ready()) return false;
  if (trim((string)(getenv('PAYPAL_WEBHOOK_ID') ?: '')) === '') return false;
  if (trim((string)(getenv('PAYPAL_MERCHANT_ID') ?: '')) === '') return false;
  if (app_is_production() && paypal_env() !== 'live') return false;
  return true;
}

function payment_intent_create(array $totals, array $customer): ?array {
  $db = orders_db();
  if (!$db || empty($totals['items']) || !is_array($totals['items'])) return null;

  $expectedMinor = payment_minor_units($totals['total'] ?? null);
  if ($expectedMinor === null || $expectedMinor <= 0) return null;
  $currency = payment_currency();
  $email = strtolower(trim((string)($customer['email'] ?? '')));
  if (!filter_var($email, FILTER_VALIDATE_EMAIL)) return null;

  $intentRef = 'PI-'.strtoupper(bin2hex(random_bytes(12)));
  $orderRef = order_ref();
  $idempotencyKey = hash('sha256', $intentRef.'|'.$orderRef.'|'.bin2hex(random_bytes(16)));
  $customer['email'] = $email;
  $customer['ambassador_ref'] = substr((string)($_SESSION['mref'] ?? ''), 0, 40);

  $cartJson = json_encode($totals, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
  $customerJson = json_encode($customer, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
  $attributionJson = json_encode(
    function_exists('attribution') ? attribution() : [],
    JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
  );
  if ($cartJson === false || $customerJson === false || $attributionJson === false) return null;

  $provider = 'paypal';
  $expected = $expectedMinor / 100;
  $stmt = mysqli_prepare($db, "INSERT INTO m_payment_intents
    (intent_ref,order_ref,provider,idempotency_key,expected_amount,currency,cart_snapshot,customer_snapshot,attribution_snapshot,status,expires_at)
    VALUES (?,?,?,?,?,?,?,?,?,'initiating',DATE_ADD(NOW(),INTERVAL 30 MINUTE))");
  if (!$stmt) return null;
  mysqli_stmt_bind_param(
    $stmt,
    'ssssdssss',
    $intentRef,
    $orderRef,
    $provider,
    $idempotencyKey,
    $expected,
    $currency,
    $cartJson,
    $customerJson,
    $attributionJson
  );
  if (!mysqli_stmt_execute($stmt)) return null;

  return [
    'id' => (int)mysqli_insert_id($db),
    'intent_ref' => $intentRef,
    'order_ref' => $orderRef,
    'provider' => $provider,
    'idempotency_key' => $idempotencyKey,
    'expected_amount' => $expected,
    'currency' => $currency,
  ];
}

function payment_intent_attach_provider_order(string $intentRef, string $providerOrderId): bool {
  $db = orders_db();
  $providerOrderId = trim($providerOrderId);
  if (!$db || !preg_match('/^[A-Za-z0-9_-]{8,80}$/', $providerOrderId)) return false;
  $stmt = mysqli_prepare($db, "UPDATE m_payment_intents
    SET provider_order_id=?,status='awaiting_capture'
    WHERE intent_ref=? AND provider='paypal' AND status='initiating' AND provider_order_id IS NULL");
  if (!$stmt) return false;
  mysqli_stmt_bind_param($stmt, 'ss', $providerOrderId, $intentRef);
  return mysqli_stmt_execute($stmt) && mysqli_stmt_affected_rows($stmt) === 1;
}

function payment_intent_fail(string $intentRef, string $failureCode): void {
  $db = orders_db();
  if (!$db) return;
  $failureCode = substr($failureCode, 0, 80);
  $stmt = mysqli_prepare($db, "UPDATE m_payment_intents
    SET status='failed',failure_code=? WHERE intent_ref=? AND status<>'captured'");
  if (!$stmt) return;
  mysqli_stmt_bind_param($stmt, 'ss', $failureCode, $intentRef);
  @mysqli_stmt_execute($stmt);
}

function payment_intent_load(mysqli $db, string $providerOrderId, bool $forUpdate=false): ?array {
  $sql = "SELECT * FROM m_payment_intents WHERE provider='paypal' AND provider_order_id=? LIMIT 1";
  if ($forUpdate) $sql .= ' FOR UPDATE';
  $stmt = mysqli_prepare($db, $sql);
  if (!$stmt) return null;
  mysqli_stmt_bind_param($stmt, 's', $providerOrderId);
  if (!mysqli_stmt_execute($stmt)) return null;
  $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
  return $row ?: null;
}

function payment_event_insert_safe(
  mysqli $db,
  string $eventId,
  string $eventType,
  array $details,
  string $payloadHash
): array {
  $eventId = substr(trim($eventId), 0, 127);
  $eventType = substr(trim($eventType), 0, 80);
  $providerOrderId = substr((string)($details['order_id'] ?? ''), 0, 80);
  $captureId = substr((string)($details['capture_id'] ?? ''), 0, 80);
  $amountMinor = payment_minor_units($details['amount'] ?? '');
  $amount = ($amountMinor ?? 0) / 100;
  $currency = substr(strtoupper((string)($details['currency'] ?? '')), 0, 3);
  if ($eventId === '' || $eventType === '' || !preg_match('/^[a-f0-9]{64}$/', $payloadHash)) {
    return ['id'=>0, 'inserted'=>false];
  }

  $stmt = mysqli_prepare($db, "INSERT IGNORE INTO m_payment_events
    (provider,event_id,event_type,provider_order_id,provider_capture_id,amount,currency,payload_sha256)
    VALUES ('paypal',?,?,?,?,?,?,?)");
  if (!$stmt) return ['id'=>0, 'inserted'=>false];
  mysqli_stmt_bind_param(
    $stmt,
    'ssssdss',
    $eventId,
    $eventType,
    $providerOrderId,
    $captureId,
    $amount,
    $currency,
    $payloadHash
  );
  if (!mysqli_stmt_execute($stmt)) return ['id'=>0, 'inserted'=>false];
  $inserted = mysqli_stmt_affected_rows($stmt) === 1;
  $id = $inserted ? (int)mysqli_insert_id($db) : 0;
  if (!$inserted) {
    $lookup = mysqli_prepare($db, "SELECT id FROM m_payment_events WHERE provider='paypal' AND event_id=? LIMIT 1");
    mysqli_stmt_bind_param($lookup, 's', $eventId);
    mysqli_stmt_execute($lookup);
    $existing = mysqli_fetch_row(mysqli_stmt_get_result($lookup));
    $id = (int)($existing[0] ?? 0);
  }
  return ['id'=>$id, 'inserted'=>$inserted];
}

function payment_event_finish(mysqli $db, int $eventId, string $outcome, string $detailCode=''): void {
  if ($eventId <= 0) return;
  $outcome = substr($outcome, 0, 40);
  $detailCode = substr($detailCode, 0, 80);
  $stmt = mysqli_prepare($db, 'UPDATE m_payment_events SET outcome=?,detail_code=?,processed_at=NOW() WHERE id=?');
  if (!$stmt) return;
  mysqli_stmt_bind_param($stmt, 'ssi', $outcome, $detailCode, $eventId);
  mysqli_stmt_execute($stmt);
}

function payment_finalize_capture(
  string $providerOrderId,
  array $capturePayload,
  string $eventId,
  string $eventType,
  string $payloadHash
): array {
  $db = orders_db();
  if (!$db || !preg_match('/^[A-Za-z0-9_-]{8,80}$/', $providerOrderId)) {
    return ['ok'=>false,'code'=>'invalid_provider_order'];
  }
  $details = paypal_capture_details($capturePayload);
  if (!hash_equals($providerOrderId, (string)$details['order_id'])) {
    return ['ok'=>false,'code'=>'provider_order_mismatch'];
  }

  if (!mysqli_begin_transaction($db)) return ['ok'=>false,'code'=>'transaction_start_failed'];
  try {
    $intent = payment_intent_load($db, $providerOrderId, true);
    if (!$intent) throw new RuntimeException('intent_not_found');

    $event = payment_event_insert_safe($db, $eventId, $eventType, $details, $payloadHash);
    if ($intent['status'] === 'captured') {
      payment_event_finish($db, (int)$event['id'], 'duplicate', 'already_captured');
      mysqli_commit($db);
      return ['ok'=>true,'ref'=>$intent['order_ref'],'duplicate'=>true];
    }
    if (strtotime((string)$intent['expires_at']) < time()) {
      $expired = mysqli_prepare($db, "UPDATE m_payment_intents SET status='failed',failure_code='intent_expired' WHERE id=?");
      $intentId = (int)$intent['id'];
      mysqli_stmt_bind_param($expired, 'i', $intentId);
      mysqli_stmt_execute($expired);
      payment_event_finish($db, (int)$event['id'], 'rejected', 'intent_expired');
      mysqli_commit($db);
      return ['ok'=>false,'code'=>'intent_expired'];
    }

    [$valid, $code] = payment_capture_validate(
      $details,
      (string)$intent['expected_amount'],
      (string)$intent['currency'],
      trim((string)(getenv('PAYPAL_MERCHANT_ID') ?: ''))
    );
    if (!$valid) {
      $failed = mysqli_prepare($db, 'UPDATE m_payment_intents SET status=\'failed\',failure_code=? WHERE id=?');
      $intentId = (int)$intent['id'];
      mysqli_stmt_bind_param($failed, 'si', $code, $intentId);
      mysqli_stmt_execute($failed);
      payment_event_finish($db, (int)$event['id'], 'rejected', $code);
      mysqli_commit($db);
      return ['ok'=>false,'code'=>$code];
    }

    $cart = json_decode((string)$intent['cart_snapshot'], true);
    $customer = json_decode((string)$intent['customer_snapshot'], true);
    $attribution = json_decode((string)$intent['attribution_snapshot'], true);
    if (!is_array($cart) || !is_array($customer) || !is_array($attribution)) {
      throw new RuntimeException('snapshot_invalid');
    }
    $orderInput = [
      'ref'=>(string)$intent['order_ref'],
      'email'=>(string)($customer['email']??''),
      'name'=>(string)($customer['name']??''),
      'phone'=>(string)($customer['phone']??''),
      'address'=>(string)($customer['address']??''),
      'user_id'=>(string)($customer['user_id']??''),
      'ambassador_ref'=>(string)($customer['ambassador_ref']??''),
      'items'=>$cart['items']??[],
      'subtotal'=>(float)($cart['subtotal']??0),
      'discount'=>(float)($cart['discount']??0)+(float)($cart['savings']??0)+(float)($cart['qty_savings']??0),
      'shipping'=>(float)($cart['shipping']??0),
      'tax'=>(float)($cart['tax']??0),
      'tax_state'=>(string)($cart['tax_state']??''),
      'total'=>(float)$intent['expected_amount'],
      'code'=>(string)($cart['code']??''),
      'is_subscription'=>(int)($cart['is_subscription']??0),
      'source'=>'paypal',
      'status'=>'paid',
      'attribution'=>$attribution,
    ];
    $order = order_insert($db, $orderInput, (string)$intent['order_ref']);
    if (!$order) throw new RuntimeException('order_insert_failed');

    $capturedMinor = payment_minor_units($details['amount']);
    $captured = ($capturedMinor ?? 0) / 100;
    $captureId = (string)$details['capture_id'];
    $currency = (string)$intent['currency'];
    $orderUpdate = mysqli_prepare($db, "UPDATE m_orders SET
      currency=?,amount_expected=?,amount_captured=?,payment_provider='paypal',
      payment_status='captured',paypal_order_id=?,paypal_capture_id=?,paid_at=NOW()
      WHERE id=?");
    $expected = (float)$intent['expected_amount'];
    $orderId = (int)$order['id'];
    mysqli_stmt_bind_param(
      $orderUpdate,
      'sddssi',
      $currency,
      $expected,
      $captured,
      $providerOrderId,
      $captureId,
      $orderId
    );
    if (!mysqli_stmt_execute($orderUpdate)) throw new RuntimeException('order_payment_update_failed');

    $intentUpdate = mysqli_prepare($db, "UPDATE m_payment_intents SET
      provider_capture_id=?,captured_amount=?,status='captured',failure_code='',captured_at=NOW()
      WHERE id=?");
    $intentId = (int)$intent['id'];
    mysqli_stmt_bind_param($intentUpdate, 'sdi', $captureId, $captured, $intentId);
    if (!mysqli_stmt_execute($intentUpdate)) throw new RuntimeException('intent_capture_update_failed');

    $state = mysqli_prepare($db, "INSERT INTO m_order_state_events
      (order_ref,from_status,to_status,reason,actor_type,payment_event_id)
      VALUES (?,'','paid','verified_capture','payment',?)");
    $paymentEventId = (int)$event['id'];
    mysqli_stmt_bind_param($state, 'si', $orderInput['ref'], $paymentEventId);
    if (!mysqli_stmt_execute($state)) throw new RuntimeException('state_event_insert_failed');
    payment_event_finish($db, $paymentEventId, 'processed', 'verified_capture');

    if (!mysqli_commit($db)) throw new RuntimeException('capture_commit_failed');
  } catch (Throwable $error) {
    @mysqli_rollback($db);
    return ['ok'=>false,'code'=>$error->getMessage()];
  }

  order_post_create($orderInput, $order);
  @include_once __DIR__.'/commission.php';
  if (function_exists('commission_capture')) @commission_capture($order['ref']);
  if (function_exists('inventory_apply')) @inventory_apply($order['ref']);
  if (filter_var($orderInput['email'], FILTER_VALIDATE_EMAIL)) {
    @queue_order_confirmation($orderInput['email'], $orderInput['name'], $order['ref'], $cart['items'], $cart, true);
    $mailer = mailer_db();
    if ($mailer) {
      $recovered = mysqli_prepare($mailer, "UPDATE m_carts SET status='recovered' WHERE email=?");
      mysqli_stmt_bind_param($recovered, 's', $orderInput['email']);
      @mysqli_stmt_execute($recovered);
    }
  }
  return ['ok'=>true,'ref'=>$order['ref'],'duplicate'=>false];
}

function payment_record_unmatched_event(
  string $eventId,
  string $eventType,
  array $details,
  string $payloadHash,
  string $detailCode
): bool {
  $db = orders_db();
  if (!$db || !mysqli_begin_transaction($db)) return false;
  try {
    $event = payment_event_insert_safe($db, $eventId, $eventType, $details, $payloadHash);
    payment_event_finish($db, (int)$event['id'], 'manual_review', $detailCode);
    mysqli_commit($db);
    return true;
  } catch (Throwable $error) {
    @mysqli_rollback($db);
    return false;
  }
}
