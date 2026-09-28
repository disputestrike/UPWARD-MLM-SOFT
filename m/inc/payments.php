<?php
declare(strict_types=1);

require_once __DIR__.'/orders.php';
require_once __DIR__.'/payment_integrity.php';
require_once __DIR__.'/compensation.php';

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

function inventory_hold_for_intent(mysqli $db, int $intentId, array $items): void {
  $combined = [];
  foreach ($items as $item) {
    $productId = (int)($item['product_id'] ?? 0);
    $qty = (int)($item['qty'] ?? 0);
    if ($productId <= 0 || $qty <= 0 || $qty > 100) {
      throw new RuntimeException('inventory_item_invalid');
    }
    $combined[$productId] = ($combined[$productId] ?? 0) + $qty;
    if ($combined[$productId] > 100) throw new RuntimeException('inventory_quantity_invalid');
  }
  if (!$combined) throw new RuntimeException('inventory_empty');
  ksort($combined, SORT_NUMERIC);

  foreach ($combined as $productId=>$qty) {
    $lock = mysqli_prepare($db, 'SELECT CAST(qty AS SIGNED) available FROM eshop_products WHERE product_id=? LIMIT 1 FOR UPDATE');
    if (!$lock) throw new RuntimeException('inventory_prepare_failed');
    mysqli_stmt_bind_param($lock, 'i', $productId);
    if (!mysqli_stmt_execute($lock)) throw new RuntimeException('inventory_lock_failed');
    $product = mysqli_fetch_assoc(mysqli_stmt_get_result($lock));
    if (!$product || (int)$product['available'] < $qty) {
      throw new RuntimeException('inventory_unavailable');
    }
    $decrement = mysqli_prepare($db, 'UPDATE eshop_products SET qty=CAST(qty AS SIGNED)-? WHERE product_id=? AND CAST(qty AS SIGNED)>=?');
    mysqli_stmt_bind_param($decrement, 'iii', $qty, $productId, $qty);
    if (!mysqli_stmt_execute($decrement) || mysqli_stmt_affected_rows($decrement) !== 1) {
      throw new RuntimeException('inventory_reserve_race');
    }
    $reserve = mysqli_prepare($db, "INSERT INTO m_inventory_reservations
      (payment_intent_id,product_id,qty,status,expires_at)
      SELECT ?,?,?,'held',expires_at FROM m_payment_intents WHERE id=?");
    mysqli_stmt_bind_param($reserve, 'iiii', $intentId, $productId, $qty, $intentId);
    if (!mysqli_stmt_execute($reserve)) throw new RuntimeException('inventory_reservation_insert_failed');
  }
}

function inventory_release_intent(mysqli $db, int $intentId): void {
  $select = mysqli_prepare($db, "SELECT id,product_id,qty FROM m_inventory_reservations
    WHERE payment_intent_id=? AND status='held' ORDER BY product_id FOR UPDATE");
  mysqli_stmt_bind_param($select, 'i', $intentId);
  if (!mysqli_stmt_execute($select)) throw new RuntimeException('inventory_release_lock_failed');
  $rows = mysqli_stmt_get_result($select);
  while ($row = mysqli_fetch_assoc($rows)) {
    $productId = (int)$row['product_id'];
    $qty = (int)$row['qty'];
    $restore = mysqli_prepare($db, 'UPDATE eshop_products SET qty=CAST(qty AS SIGNED)+? WHERE product_id=?');
    mysqli_stmt_bind_param($restore, 'ii', $qty, $productId);
    if (!mysqli_stmt_execute($restore) || mysqli_stmt_affected_rows($restore) !== 1) {
      throw new RuntimeException('inventory_release_failed');
    }
    $reservationId = (int)$row['id'];
    $released = mysqli_prepare($db, "UPDATE m_inventory_reservations
      SET status='released',released_at=NOW() WHERE id=? AND status='held'");
    mysqli_stmt_bind_param($released, 'i', $reservationId);
    if (!mysqli_stmt_execute($released) || mysqli_stmt_affected_rows($released) !== 1) {
      throw new RuntimeException('inventory_release_claim_failed');
    }
  }
}

function inventory_consume_intent(mysqli $db, int $intentId): void {
  $consume = mysqli_prepare($db, "UPDATE m_inventory_reservations
    SET status='consumed',consumed_at=NOW()
    WHERE payment_intent_id=? AND status='held'");
  mysqli_stmt_bind_param($consume, 'i', $intentId);
  if (!mysqli_stmt_execute($consume) || mysqli_stmt_affected_rows($consume) < 1) {
    throw new RuntimeException('inventory_reservation_missing');
  }
}

/* $provider is 'paypal' (default, USD) or 'paystack'; $currency overrides the PayPal
   currency for providers that charge the order's own currency. */
function payment_intent_create(array $totals, array $customer, string $provider='paypal', string $currency=''): ?array {
  $db = orders_db();
  if (!$db || empty($totals['items']) || !is_array($totals['items'])) return null;
  if (!in_array($provider, ['paypal','paystack'], true)) return null;

  $expectedMinor = payment_minor_units($totals['total'] ?? null);
  if ($expectedMinor === null || $expectedMinor <= 0) return null;
  $currency = strtoupper(trim($currency));
  if ($currency === '') $currency = payment_currency();
  if (!preg_match('/^[A-Z]{3}$/', $currency)) return null;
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

  $expected = $expectedMinor / 100;
  if (!mysqli_begin_transaction($db)) return null;
  try {
    $stmt = mysqli_prepare($db, "INSERT INTO m_payment_intents
      (intent_ref,order_ref,provider,idempotency_key,expected_amount,currency,cart_snapshot,customer_snapshot,attribution_snapshot,status,expires_at)
      VALUES (?,?,?,?,?,?,?,?,?,'initiating',DATE_ADD(NOW(),INTERVAL 3 HOUR))");
    if (!$stmt) throw new RuntimeException('intent_prepare_failed');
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
    if (!mysqli_stmt_execute($stmt)) throw new RuntimeException('intent_insert_failed');
    $intentId = (int)mysqli_insert_id($db);
    inventory_hold_for_intent($db, $intentId, $totals['items']);
    if (!mysqli_commit($db)) throw new RuntimeException('intent_commit_failed');
  } catch (Throwable $error) {
    @mysqli_rollback($db);
    return null;
  }

  return [
    'id' => $intentId,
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
  if (!$db || !mysqli_begin_transaction($db)) return;
  $failureCode = substr($failureCode, 0, 80);
  try {
    $lock = mysqli_prepare($db, 'SELECT id,status FROM m_payment_intents WHERE intent_ref=? LIMIT 1 FOR UPDATE');
    mysqli_stmt_bind_param($lock, 's', $intentRef);
    if (!mysqli_stmt_execute($lock)) throw new RuntimeException('intent_fail_lock');
    $intent = mysqli_fetch_assoc(mysqli_stmt_get_result($lock));
    if (!$intent || in_array($intent['status'], ['captured','manual_review'], true)) {
      mysqli_rollback($db);
      return;
    }
    $intentId = (int)$intent['id'];
    inventory_release_intent($db, $intentId);
    $stmt = mysqli_prepare($db, "UPDATE m_payment_intents SET status='failed',failure_code=? WHERE id=?");
    mysqli_stmt_bind_param($stmt, 'si', $failureCode, $intentId);
    if (!mysqli_stmt_execute($stmt)) throw new RuntimeException('intent_fail_update');
    mysqli_commit($db);
  } catch (Throwable $error) {
    @mysqli_rollback($db);
  }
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

function payment_release_expired_intents(int $limit=50): int {
  $db = orders_db();
  if (!$db) return 0;
  $limit = max(1, min(200, $limit));
  $result = mysqli_query($db, "SELECT id FROM m_payment_intents
    WHERE status IN ('initiating','awaiting_capture') AND expires_at<NOW()
    ORDER BY id LIMIT {$limit}");
  if (!$result) return 0;
  $ids = [];
  while ($row = mysqli_fetch_assoc($result)) $ids[] = (int)$row['id'];
  $releasedCount = 0;

  foreach ($ids as $intentId) {
    if (!mysqli_begin_transaction($db)) continue;
    try {
      $lock = mysqli_prepare($db, "SELECT status FROM m_payment_intents
        WHERE id=? AND status IN ('initiating','awaiting_capture') AND expires_at<NOW()
        LIMIT 1 FOR UPDATE");
      mysqli_stmt_bind_param($lock, 'i', $intentId);
      if (!mysqli_stmt_execute($lock)) throw new RuntimeException('expiry_lock_failed');
      if (!mysqli_fetch_assoc(mysqli_stmt_get_result($lock))) {
        mysqli_rollback($db);
        continue;
      }
      inventory_release_intent($db, $intentId);
      $expire = mysqli_prepare($db, "UPDATE m_payment_intents
        SET status='failed',failure_code='intent_expired' WHERE id=?");
      mysqli_stmt_bind_param($expire, 'i', $intentId);
      if (!mysqli_stmt_execute($expire)) throw new RuntimeException('expiry_update_failed');
      mysqli_commit($db);
      $releasedCount++;
    } catch (Throwable $error) {
      @mysqli_rollback($db);
    }
  }
  return $releasedCount;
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
    return ['id'=>0, 'inserted'=>false, 'conflict'=>true];
  }

  $stmt = mysqli_prepare($db, "INSERT IGNORE INTO m_payment_events
    (provider,event_id,event_type,provider_order_id,provider_capture_id,amount,currency,payload_sha256)
    VALUES ('paypal',?,?,?,?,?,?,?)");
  if (!$stmt) return ['id'=>0, 'inserted'=>false, 'conflict'=>true];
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
  if (!mysqli_stmt_execute($stmt)) return ['id'=>0, 'inserted'=>false, 'conflict'=>true];
  $inserted = mysqli_stmt_affected_rows($stmt) === 1;
  $id = $inserted ? (int)mysqli_insert_id($db) : 0;
  $conflict = false;
  if (!$inserted) {
    $lookup = mysqli_prepare($db, "SELECT id,event_type,payload_sha256 FROM m_payment_events WHERE provider='paypal' AND event_id=? LIMIT 1");
    if (!$lookup) return ['id'=>0, 'inserted'=>false, 'conflict'=>true];
    mysqli_stmt_bind_param($lookup, 's', $eventId);
    if (!mysqli_stmt_execute($lookup)) return ['id'=>0, 'inserted'=>false, 'conflict'=>true];
    $existing = mysqli_fetch_assoc(mysqli_stmt_get_result($lookup));
    $id = (int)($existing['id'] ?? 0);
    $conflict = !$existing
      || !hash_equals((string)$existing['event_type'], $eventType)
      || !hash_equals((string)$existing['payload_sha256'], $payloadHash);
  }
  return ['id'=>$id, 'inserted'=>$inserted, 'conflict'=>$conflict];
}

function payment_event_finish(mysqli $db, int $eventId, string $outcome, string $detailCode=''): void {
  if ($eventId <= 0) throw new RuntimeException('payment_event_id_invalid');
  $outcome = substr($outcome, 0, 40);
  $detailCode = substr($detailCode, 0, 80);
  $stmt = mysqli_prepare($db, 'UPDATE m_payment_events SET outcome=?,detail_code=?,processed_at=NOW() WHERE id=?');
  if (!$stmt) throw new RuntimeException('payment_event_finish_prepare');
  mysqli_stmt_bind_param($stmt, 'ssi', $outcome, $detailCode, $eventId);
  if (!mysqli_stmt_execute($stmt) || mysqli_stmt_affected_rows($stmt) !== 1) {
    throw new RuntimeException('payment_event_finish_failed');
  }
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
    if ($event['conflict']) {
      $conflicted = mysqli_prepare($db, "UPDATE m_payment_intents SET status='manual_review',failure_code='provider_event_conflict' WHERE id=?");
      if (!$conflicted) throw new RuntimeException('provider_event_conflict_prepare');
      $intentId = (int)$intent['id'];
      mysqli_stmt_bind_param($conflicted, 'i', $intentId);
      if (!mysqli_stmt_execute($conflicted)) throw new RuntimeException('provider_event_conflict_update');
      if (!mysqli_commit($db)) throw new RuntimeException('provider_event_conflict_commit');
      return ['ok'=>false,'code'=>'provider_event_conflict'];
    }
    if ($intent['status'] === 'captured') {
      if ($event['inserted']) {
        payment_event_finish($db, (int)$event['id'], 'duplicate', 'already_captured');
      }
      mysqli_commit($db);
      return ['ok'=>true,'ref'=>$intent['order_ref'],'duplicate'=>true];
    }
    if ($intent['status'] === 'manual_review') {
      if ($event['inserted']) {
        payment_event_finish($db, (int)$event['id'], 'manual_review', 'intent_already_quarantined');
      }
      mysqli_commit($db);
      return ['ok'=>false,'code'=>'intent_already_quarantined'];
    }
    if ($intent['status'] !== 'awaiting_capture') {
      $unexpected = mysqli_prepare($db, "UPDATE m_payment_intents SET status='manual_review',failure_code='unexpected_capture_state' WHERE id=?");
      if (!$unexpected) throw new RuntimeException('unexpected_capture_state_prepare');
      $intentId = (int)$intent['id'];
      mysqli_stmt_bind_param($unexpected, 'i', $intentId);
      if (!mysqli_stmt_execute($unexpected)) throw new RuntimeException('unexpected_capture_state_update');
      if ($event['inserted']) {
        payment_event_finish($db, (int)$event['id'], 'manual_review', 'unexpected_capture_state');
      }
      mysqli_commit($db);
      return ['ok'=>false,'code'=>'unexpected_capture_state'];
    }

    /* A provider capture is globally single-use. Check ownership before any
       order, inventory, or compensation writes. Without this preflight the
       unique-key failure occurred late and the transaction rollback also
       rolled back the second intent's manual-review status. */
    $captureId = (string)$details['capture_id'];
    $captureOwner = mysqli_prepare($db, "SELECT id,order_ref FROM m_payment_intents WHERE provider='paypal' AND provider_capture_id=? AND id<>? LIMIT 1 FOR UPDATE");
    if (!$captureOwner) throw new RuntimeException('capture_owner_prepare_failed');
    $intentId = (int)$intent['id'];
    mysqli_stmt_bind_param($captureOwner, 'si', $captureId, $intentId);
    if (!mysqli_stmt_execute($captureOwner)) throw new RuntimeException('capture_owner_lookup_failed');
    $existingCapture = mysqli_fetch_assoc(mysqli_stmt_get_result($captureOwner));
    if ($existingCapture) {
      $quarantine = mysqli_prepare($db, "UPDATE m_payment_intents SET status='manual_review',failure_code='provider_capture_reused' WHERE id=?");
      if (!$quarantine) throw new RuntimeException('capture_reuse_quarantine_prepare_failed');
      mysqli_stmt_bind_param($quarantine, 'i', $intentId);
      if (!mysqli_stmt_execute($quarantine)) throw new RuntimeException('capture_reuse_quarantine_failed');
      payment_event_finish($db, (int)$event['id'], 'manual_review', 'provider_capture_reused');
      if (!mysqli_commit($db)) throw new RuntimeException('capture_reuse_quarantine_commit_failed');
      return ['ok'=>false,'code'=>'provider_capture_reused'];
    }
    if (strtotime((string)$intent['expires_at']) < time()) {
      /* Provider money already moved. Preserve the inventory hold and quarantine
         the event; never release stock or pretend the charge did not happen. */
      $expired = mysqli_prepare($db, "UPDATE m_payment_intents SET status='manual_review',failure_code='captured_after_expiry' WHERE id=?");
      $intentId = (int)$intent['id'];
      mysqli_stmt_bind_param($expired, 'i', $intentId);
      mysqli_stmt_execute($expired);
      payment_event_finish($db, (int)$event['id'], 'manual_review', 'captured_after_expiry');
      mysqli_commit($db);
      return ['ok'=>false,'code'=>'captured_after_expiry'];
    }

    [$valid, $code] = payment_capture_validate(
      $details,
      (string)$intent['expected_amount'],
      (string)$intent['currency'],
      trim((string)(getenv('PAYPAL_MERCHANT_ID') ?: ''))
    );
    if (!$valid) {
      $failed = mysqli_prepare($db, "UPDATE m_payment_intents SET status='manual_review',failure_code=? WHERE id=?");
      $intentId = (int)$intent['id'];
      mysqli_stmt_bind_param($failed, 'si', $code, $intentId);
      mysqli_stmt_execute($failed);
      payment_event_finish($db, (int)$event['id'], 'manual_review', $code);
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
      'purchaser_person_ref'=>(string)($customer['purchaser_person_ref']??''),
      'ambassador_ref'=>(string)($customer['ambassador_ref']??''),
      'items'=>$cart['items']??[],
      'subtotal'=>(float)($cart['subtotal']??0),
      'commissionable_subtotal'=>(float)($cart['commissionable_subtotal']??0),
      'commissionable_bv'=>(float)($cart['commissionable_bv']??0),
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
    $intentId = (int)$intent['id'];
    inventory_consume_intent($db, $intentId);

    $capturedMinor = payment_minor_units($details['amount']);
    $captured = ($capturedMinor ?? 0) / 100;
    $currency = (string)$intent['currency'];
    $orderUpdate = mysqli_prepare($db, "UPDATE m_orders SET
      currency=?,amount_expected=?,amount_captured=?,payment_provider='paypal',
      payment_status='captured',paypal_order_id=?,paypal_capture_id=?,paid_at=NOW(),stock_applied=1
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
    payment_order_apply_checkout_fields_tx($db, $orderId, $customer);
    compensation_capture_order_tx($db, (string)$order['ref']);

    $intentUpdate = mysqli_prepare($db, "UPDATE m_payment_intents SET
      provider_capture_id=?,captured_amount=?,status='captured',failure_code='',captured_at=NOW()
      WHERE id=?");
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
    /* Defensive recovery for any future late unique-key conflict. This update
       intentionally runs after rollback so quarantine cannot disappear with
       the failed financial transaction. */
    if (isset($intent['id']) && in_array($error->getMessage(), ['order_payment_update_failed','intent_capture_update_failed'], true)) {
      $recover = mysqli_prepare($db, "UPDATE m_payment_intents SET status='manual_review',failure_code='provider_capture_conflict' WHERE id=? AND status='awaiting_capture'");
      if ($recover) {
        $recoverId = (int)$intent['id'];
        mysqli_stmt_bind_param($recover, 'i', $recoverId);
        @mysqli_stmt_execute($recover);
      }
    }
    return ['ok'=>false,'code'=>$error->getMessage()];
  }

  order_post_create($orderInput, $order);
  @include_once __DIR__.'/commission.php';
  if (function_exists('commission_capture')) @commission_capture($order['ref']);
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
    if ($event['conflict']) {
      mysqli_rollback($db);
      return false;
    }
    if (!$event['inserted']) {
      mysqli_commit($db);
      return true;
    }
    payment_event_finish($db, (int)$event['id'], 'manual_review', $detailCode);
    mysqli_commit($db);
    return true;
  } catch (Throwable $error) {
    @mysqli_rollback($db);
    return false;
  }
}

function payment_reconcile_refund(
  string $eventId,
  string $eventType,
  array $resource,
  string $payloadHash
): array {
  $db = orders_db();
  $captureId = substr((string)($resource['supplementary_data']['related_ids']['capture_id'] ?? ''), 0, 80);
  $orderId = substr((string)($resource['supplementary_data']['related_ids']['order_id'] ?? ''), 0, 80);
  $adjustmentId = substr((string)($resource['id'] ?? ''), 0, 80);
  $amount = (string)($resource['amount']['value'] ?? '');
  $currency = strtoupper((string)($resource['amount']['currency_code'] ?? ''));
  $details = [
    'order_id'=>$orderId,
    'capture_id'=>$captureId,
    'amount'=>$amount,
    'currency'=>$currency,
  ];
  if (!$db || $captureId === '' || $adjustmentId === '') {
    payment_record_unmatched_event($eventId, $eventType, $details, $payloadHash, 'refund_identifiers_missing');
    return ['ok'=>false,'action'=>'manual_review'];
  }
  if (!mysqli_begin_transaction($db)) return ['ok'=>false,'action'=>'retry'];

  try {
    $event = payment_event_insert_safe($db, $eventId, $eventType, $details, $payloadHash);
    if ($event['conflict']) {
      mysqli_commit($db);
      return ['ok'=>false,'action'=>'manual_review'];
    }
    if (!$event['inserted']) {
      mysqli_commit($db);
      return ['ok'=>true,'action'=>'duplicate'];
    }
    $orderStmt = mysqli_prepare($db, 'SELECT * FROM m_orders WHERE payment_provider=\'paypal\' AND paypal_capture_id=? LIMIT 1 FOR UPDATE');
    mysqli_stmt_bind_param($orderStmt, 's', $captureId);
    if (!mysqli_stmt_execute($orderStmt)) throw new RuntimeException('refund_order_lookup_failed');
    $order = mysqli_fetch_assoc(mysqli_stmt_get_result($orderStmt));
    if (!$order) {
      payment_event_finish($db, (int)$event['id'], 'manual_review', 'refund_order_not_found');
      mysqli_commit($db);
      return ['ok'=>false,'action'=>'manual_review'];
    }

    /* The synchronous refund response and the later signed webhook carry
       different event IDs but the same provider refund ID. Treat the provider
       adjustment as the immutable idempotency key so money is projected once. */
    $appliedStmt = mysqli_prepare($db, "SELECT id FROM m_payment_adjustments WHERE provider='paypal' AND provider_adjustment_id=? LIMIT 1 FOR UPDATE");
    mysqli_stmt_bind_param($appliedStmt, 's', $adjustmentId);
    if (!mysqli_stmt_execute($appliedStmt)) throw new RuntimeException('refund_adjustment_lookup_failed');
    if (mysqli_fetch_assoc(mysqli_stmt_get_result($appliedStmt))) {
      payment_event_finish($db, (int)$event['id'], 'duplicate', 'refund_adjustment_already_applied');
      mysqli_commit($db);
      return ['ok'=>true,'action'=>'duplicate','ref'=>(string)$order['ref']];
    }

    [$valid, $code, $isFull] = payment_refund_validate(
      (string)$order['amount_captured'],
      (string)$order['amount_refunded'],
      $amount,
      (string)$order['currency'],
      $currency
    );
    if (!$valid) {
      payment_event_finish($db, (int)$event['id'], 'manual_review', $code);
      mysqli_commit($db);
      return ['ok'=>false,'action'=>'manual_review'];
    }

    $refundMinor = payment_minor_units($amount);
    $refund = ($refundMinor ?? 0) / 100;
    $orderRef = (string)$order['ref'];
    $kind = $isFull ? 'refund_full' : 'refund_partial';
    $adjustment = mysqli_prepare($db, "INSERT INTO m_payment_adjustments
      (order_ref,provider,provider_event_id,provider_adjustment_id,kind,amount,currency,outcome)
      VALUES (?,'paypal',?,?,?,?,?,'recorded')");
    mysqli_stmt_bind_param(
      $adjustment,
      'ssssds',
      $orderRef,
      $eventId,
      $adjustmentId,
      $kind,
      $refund,
      $currency
    );
    if (!mysqli_stmt_execute($adjustment)) throw new RuntimeException('refund_adjustment_insert_failed');

    $paymentStatus = $isFull ? 'refunded' : 'partially_refunded';
    $orderStatus = $isFull ? 'refunded' : (string)$order['status'];
    $update = mysqli_prepare($db, 'UPDATE m_orders SET
      amount_refunded=amount_refunded+?,payment_status=?,status=?,row_version=row_version+1
      WHERE id=?');
    $rowId = (int)$order['id'];
    mysqli_stmt_bind_param($update, 'dssi', $refund, $paymentStatus, $orderStatus, $rowId);
    if (!mysqli_stmt_execute($update)) throw new RuntimeException('refund_order_update_failed');

    $state = mysqli_prepare($db, "INSERT INTO m_order_state_events
      (order_ref,from_status,to_status,reason,actor_type,payment_event_id)
      VALUES (?,?,?,'provider_refund','payment',?)");
    $fromStatus = (string)$order['status'];
    $paymentEventId = (int)$event['id'];
    mysqli_stmt_bind_param($state, 'sssi', $orderRef, $fromStatus, $orderStatus, $paymentEventId);
    if (!mysqli_stmt_execute($state)) throw new RuntimeException('refund_state_event_failed');
    if ($isFull) inventory_restock_tx($db, $order);
    compensation_reverse_order_tx($db, $order, $refund, $adjustmentId, $isFull);
    payment_event_finish($db, $paymentEventId, 'processed', $kind);
    if (!mysqli_commit($db)) throw new RuntimeException('refund_commit_failed');
  } catch (Throwable $error) {
    @mysqli_rollback($db);
    return ['ok'=>false,'action'=>'retry'];
  }

  return ['ok'=>true,'action'=>$kind,'ref'=>$orderRef];
}

function payment_reconcile_dispute(
  string $eventId,
  string $eventType,
  array $resource,
  string $payloadHash
): array {
  $db = orders_db();
  $captureId = substr((string)(
    $resource['disputed_transactions'][0]['seller_transaction_id']
    ?? $resource['supplementary_data']['related_ids']['capture_id']
    ?? ''
  ), 0, 80);
  $details = [
    'order_id'=>'',
    'capture_id'=>$captureId,
    'amount'=>(string)($resource['dispute_amount']['value'] ?? ''),
    'currency'=>(string)($resource['dispute_amount']['currency_code'] ?? ''),
  ];
  if (!$db || !mysqli_begin_transaction($db)) return ['ok'=>false,'action'=>'retry'];
  try {
    $event = payment_event_insert_safe($db, $eventId, $eventType, $details, $payloadHash);
    if ($event['conflict']) {
      mysqli_commit($db);
      return ['ok'=>false,'action'=>'manual_review'];
    }
    if (!$event['inserted']) {
      mysqli_commit($db);
      return ['ok'=>true,'action'=>'duplicate'];
    }
    if ($captureId === '') {
      payment_event_finish($db, (int)$event['id'], 'manual_review', 'dispute_capture_missing');
      mysqli_commit($db);
      return ['ok'=>true,'action'=>'manual_review'];
    }
    $orderStmt = mysqli_prepare($db, 'SELECT id,ref,payment_status FROM m_orders WHERE payment_provider=\'paypal\' AND paypal_capture_id=? LIMIT 1 FOR UPDATE');
    if (!$orderStmt) throw new RuntimeException('dispute_order_prepare_failed');
    mysqli_stmt_bind_param($orderStmt, 's', $captureId);
    if (!mysqli_stmt_execute($orderStmt)) throw new RuntimeException('dispute_order_lookup_failed');
    $order = mysqli_fetch_assoc(mysqli_stmt_get_result($orderStmt));
    if (!$order) {
      payment_event_finish($db, (int)$event['id'], 'manual_review', 'dispute_order_not_found');
      mysqli_commit($db);
      return ['ok'=>true,'action'=>'manual_review'];
    }
    $rowId = (int)$order['id'];
    $update = mysqli_prepare($db, "UPDATE m_orders SET payment_status='disputed',row_version=row_version+1 WHERE id=?");
    if (!$update) throw new RuntimeException('dispute_order_update_prepare_failed');
    mysqli_stmt_bind_param($update, 'i', $rowId);
    if (!mysqli_stmt_execute($update)) throw new RuntimeException('dispute_order_update_failed');
    $detailCode = $eventType === 'CUSTOMER.DISPUTE.RESOLVED'
      ? 'dispute_resolved_review'
      : 'dispute_open';
    payment_event_finish($db, (int)$event['id'], 'manual_review', $detailCode);
    mysqli_commit($db);
    return ['ok'=>true,'action'=>'manual_review','ref'=>$order['ref']];
  } catch (Throwable $error) {
    @mysqli_rollback($db);
    return ['ok'=>false,'action'=>'retry'];
  }
}
