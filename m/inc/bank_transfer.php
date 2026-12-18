<?php
declare(strict_types=1);

/*
 * Pay by bank transfer, end to end.
 *
 *   1. Admin keeps company bank accounts per country and currency (m_bank_accounts). A new
 *      account or a change only goes live after a second named operator approves it.
 *   2. Checkout "Pay by bank transfer" reserves the order: the order row (status reserved),
 *      a stock hold (payment intent, provider bank_transfer) and a unique payment reference,
 *      all in one transaction. Part of the order may be paid from earnings.
 *   3. The order page, thank-you page and email show the account, amount and reference, with
 *      a signed, expiring link so a guest can upload proof of payment without signing in.
 *   4. One operator verifies the transfer against the bank; a different operator applies it,
 *      which consumes the stock hold and runs the paid-order pipeline once.
 *   5. Reservations that are not paid within payments.bank_transfer_hold_hours (default 48)
 *      are released by the scheduled job m/cron.d/15-bank-transfer-expiry.php, and the customer is
 *      emailed. A reservation with a proof of payment waiting is never released by the job: it
 *      waits for staff.
 *
 * Loaded on every request from lib.php, so nothing here runs at include time. Functions that
 * write orders need m/inc/payments.php, which every caller in this package loads first.
 */

const BANK_TRANSFER_REFERENCE_ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

function bank_transfer_enabled(): bool {
  if (!function_exists('setting')) return false;
  $value = setting('payments.bank_transfer_enabled', false);
  return $value === true || $value === 1 || $value === '1';
}

function bank_transfer_hold_hours(): int {
  $hours = function_exists('setting') ? setting('payments.bank_transfer_hold_hours', 48) : 48;
  return is_numeric($hours) ? max(1, min(336, (int)$hours)) : 48;
}

/* How many unpaid bank-transfer reservations one shopper may have open at once. */
const BANK_TRANSFER_OPEN_LIMIT = 2;

/* A one-way key for the network address a reservation is placed from (never the address itself); '' when unknown. */
function bank_transfer_client_key(): string {
  $ip = function_exists('client_ip') ? trim((string)client_ip()) : '';
  /* Only a public address stands for a shopper's network. An unknown address (client_ip() gives 0.0.0.0) or a private
     one is the server's own proxy: counting it would put every shopper under one key and stop the whole store at two
     open orders. With no usable address the per-network limit is not applied; the email and phone limits still are. */
  $flags = FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE | (defined('FILTER_FLAG_GLOBAL_RANGE') ? FILTER_FLAG_GLOBAL_RANGE : 0);
  if ($ip === '' || filter_var($ip, FILTER_VALIDATE_IP, $flags) === false) return '';
  return substr(hash('sha256', 'bank-transfer-client|'.$ip), 0, 40);
}

/* A deadline as the customer should read it: the time in the order country's own zone, named ("14 Nov 2026, 19:50
   Lagos time"), or UTC when the country has no single zone here. The stored time is the server's (UTC). */
function bank_transfer_deadline_text(int $timestamp, string $countryCode=''): string {
  $zones = ['NG'=>['Africa/Lagos','Lagos time'], 'GH'=>['Africa/Accra','Accra time'], 'CI'=>['Africa/Abidjan','Abidjan time'], 'KE'=>['Africa/Nairobi','Nairobi time'], 'ZA'=>['Africa/Johannesburg','Johannesburg time'], 'GB'=>['Europe/London','UK time']];
  $zone = $zones[strtoupper(trim($countryCode))] ?? null;
  try {
    $when = (new DateTimeImmutable('@'.$timestamp))->setTimezone(new DateTimeZone($zone ? $zone[0] : 'UTC'));
    return $when->format('j M Y, H:i').' '.($zone ? $zone[1] : 'UTC');
  } catch (Throwable $error) {
    return gmdate('j M Y, H:i', $timestamp).' UTC';
  }
}

/* Every active account, optionally for one country and currency, in display order. */
function bank_accounts_active(string $countryCode='', string $currency=''): array {
  $db = function_exists('db') ? db() : null;
  if (!$db) return [];
  $countryCode = strtoupper(trim($countryCode));
  $currency = strtoupper(trim($currency));
  $sql = "SELECT * FROM m_bank_accounts WHERE status='active'";
  $types = ''; $params = [];
  if ($countryCode !== '') { $sql .= ' AND country_code=?'; $types .= 's'; $params[] = $countryCode; }
  if ($currency !== '') { $sql .= ' AND currency=?'; $types .= 's'; $params[] = $currency; }
  $sql .= ' ORDER BY country_code,currency,sort_order,id';
  $stmt = mysqli_prepare($db, $sql);
  if (!$stmt) return [];
  if ($types !== '') mysqli_stmt_bind_param($stmt, $types, ...$params);
  if (!mysqli_stmt_execute($stmt)) return [];
  $rows = [];
  $result = mysqli_stmt_get_result($stmt);
  while ($row = mysqli_fetch_assoc($result)) $rows[] = $row;
  return $rows;
}

function bank_account_for(string $countryCode, string $currency): ?array {
  if ($countryCode === '' || $currency === '') return null;
  $rows = bank_accounts_active($countryCode, $currency);
  return $rows[0] ?? null;
}

/* Clean and check the fields of an account proposal. Returns [true, fields] or [false, message]. */
function bank_account_fields_validate(array $input): array {
  $fields = [
    'country_code' => strtoupper(trim((string)($input['country_code'] ?? ''))),
    'currency' => strtoupper(trim((string)($input['currency'] ?? ''))),
    'bank_name' => trim((string)($input['bank_name'] ?? '')),
    'account_name' => trim((string)($input['account_name'] ?? '')),
    'account_number' => preg_replace('/\s+/', '', trim((string)($input['account_number'] ?? ''))),
    'bank_code' => trim((string)($input['bank_code'] ?? '')),
    'instructions' => trim(str_replace("\r", '', (string)($input['instructions'] ?? ''))),
    'sort_order' => (int)($input['sort_order'] ?? 100),
  ];
  if (!preg_match('/^[A-Z]{2}$/', $fields['country_code'])) return [false, 'Choose a country.'];
  $country = function_exists('country_get') ? country_get($fields['country_code']) : null;
  if (!$country) return [false, 'That country is not set up in Countries & rates.'];
  if (!preg_match('/^[A-Z]{3}$/', $fields['currency'])) return [false, 'Enter a three-letter currency code.'];
  if (strlen($fields['bank_name']) < 2 || strlen($fields['bank_name']) > 120) return [false, 'Enter the bank name.'];
  if (strlen($fields['account_name']) < 2 || strlen($fields['account_name']) > 190) return [false, 'Enter the account name exactly as the bank holds it.'];
  if (!preg_match('/^[A-Za-z0-9-]{4,64}$/', $fields['account_number'])) return [false, 'Enter the account number (letters, digits or dashes).'];
  if (strlen($fields['bank_code']) > 40) return [false, 'The bank code is too long.'];
  if (strlen($fields['instructions']) > 1000) return [false, 'Keep the instructions under 1,000 characters.'];
  $fields['sort_order'] = max(0, min(10000, $fields['sort_order']));
  return [true, $fields];
}

function bank_account_load(mysqli $db, int $id, bool $forUpdate=false): ?array {
  $stmt = mysqli_prepare($db, 'SELECT * FROM m_bank_accounts WHERE id=? LIMIT 1'.($forUpdate ? ' FOR UPDATE' : ''));
  if (!$stmt) return null;
  mysqli_stmt_bind_param($stmt, 'i', $id);
  if (!mysqli_stmt_execute($stmt)) return null;
  return mysqli_fetch_assoc(mysqli_stmt_get_result($stmt)) ?: null;
}

function bank_account_public_fields(array $account): array {
  return [
    'country_code' => (string)($account['country_code'] ?? ''),
    'currency' => (string)($account['currency'] ?? ''),
    'bank_name' => (string)($account['bank_name'] ?? ''),
    'account_name' => (string)($account['account_name'] ?? ''),
    'account_number' => (string)($account['account_number'] ?? ''),
    'bank_code' => (string)($account['bank_code'] ?? ''),
    'instructions' => (string)($account['instructions'] ?? ''),
    'sort_order' => (int)($account['sort_order'] ?? 100),
  ];
}

/* Propose a new account ('create'), a change ('update') or switching one off ('disable').
   Nothing customers see changes until a different operator approves the proposal. */
function bank_account_propose(mysqli $db, string $action, int $accountId, array $input, string $reason, string $operator): array {
  $operator = substr(trim($operator), 0, 110);
  $reason = substr(trim($reason), 0, 255);
  if ($operator === '') return [false, 'A named operator is required.'];
  if (!in_array($action, ['create','update','disable'], true)) return [false, 'Unknown change.'];
  if (strlen($reason) < 5) return [false, 'Give a reason of at least 5 characters.'];
  $fields = [];
  if ($action !== 'disable') {
    [$valid, $result] = bank_account_fields_validate($input);
    if (!$valid) return [false, (string)$result];
    $fields = $result;
  }
  if (!mysqli_begin_transaction($db)) return [false, 'Could not start the change.'];
  try {
    $before = null;
    if ($action === 'create') {
      $insert = mysqli_prepare($db, "INSERT INTO m_bank_accounts (country_code,currency,bank_name,account_name,account_number,bank_code,instructions,status,sort_order,created_by) VALUES (?,?,?,?,?,?,?,'pending_approval',?,?)");
      mysqli_stmt_bind_param($insert, 'sssssssis', $fields['country_code'], $fields['currency'], $fields['bank_name'], $fields['account_name'], $fields['account_number'], $fields['bank_code'], $fields['instructions'], $fields['sort_order'], $operator);
      if (!mysqli_stmt_execute($insert)) throw new RuntimeException('Could not record the new account.');
      $accountId = (int)mysqli_insert_id($db);
    } else {
      $account = bank_account_load($db, $accountId, true);
      if (!$account) throw new RuntimeException('Bank account not found.');
      if ($account['status'] !== 'active') throw new RuntimeException('Only an active account can be changed or switched off.');
      $before = bank_account_public_fields($account);
      if ($action === 'update' && ($fields['country_code'] !== $account['country_code'] || $fields['currency'] !== $account['currency'])) {
        throw new RuntimeException('Country and currency cannot change; add a new account instead.');
      }
    }
    $pending = mysqli_prepare($db, "SELECT COUNT(*) n FROM m_bank_account_changes WHERE bank_account_id=? AND status='pending'");
    mysqli_stmt_bind_param($pending, 'i', $accountId);
    if (!mysqli_stmt_execute($pending)) throw new RuntimeException('Could not check pending changes.');
    $pendingCount = (int)(mysqli_fetch_assoc(mysqli_stmt_get_result($pending))['n'] ?? 0);
    if ($action !== 'create' && $pendingCount > 0) {
      throw new RuntimeException('This account already has a change waiting for approval.');
    }
    $changeRef = 'BAC-'.strtoupper(bin2hex(random_bytes(8)));
    $beforeJson = $before === null ? null : json_encode($before, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    $proposedJson = $action === 'disable' ? null : json_encode($fields, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    $change = mysqli_prepare($db, "INSERT INTO m_bank_account_changes (change_ref,bank_account_id,action,status,before_json,proposed_json,reason,requested_by) VALUES (?,?,?,'pending',?,?,?,?)");
    mysqli_stmt_bind_param($change, 'sisssss', $changeRef, $accountId, $action, $beforeJson, $proposedJson, $reason, $operator);
    if (!mysqli_stmt_execute($change)) throw new RuntimeException('Could not record the change.');
    if (!mysqli_commit($db)) throw new RuntimeException('Could not save the change.');
    return [true, $changeRef];
  } catch (Throwable $error) {
    @mysqli_rollback($db);
    return [false, $error->getMessage()];
  }
}

/* Approve or reject a proposal. The approver must be a different named operator. */
function bank_account_decide(mysqli $db, int $changeId, string $decision, string $note, string $operator): array {
  $operator = substr(trim($operator), 0, 110);
  $note = substr(trim($note), 0, 255);
  if ($operator === '' || $changeId <= 0 || !in_array($decision, ['approve','reject'], true)) return [false, 'Invalid decision.'];
  if ($decision === 'reject' && strlen($note) < 5) return [false, 'A rejection note of at least 5 characters is required.'];
  if (!mysqli_begin_transaction($db)) return [false, 'Could not start the decision.'];
  try {
    $stmt = mysqli_prepare($db, "SELECT * FROM m_bank_account_changes WHERE id=? AND status='pending' LIMIT 1 FOR UPDATE");
    mysqli_stmt_bind_param($stmt, 'i', $changeId);
    mysqli_stmt_execute($stmt);
    $change = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    if (!$change) throw new RuntimeException('Only a pending change can be decided.');
    if (hash_equals((string)$change['requested_by'], $operator)) throw new RuntimeException('Maker-checker blocked: a different operator must approve or reject this change.');
    $accountId = (int)$change['bank_account_id'];
    $account = bank_account_load($db, $accountId, true);
    if (!$account) throw new RuntimeException('Bank account not found.');
    if ($decision === 'approve') {
      $action = (string)$change['action'];
      if ($action === 'create') {
        if ($account['status'] !== 'pending_approval') throw new RuntimeException('The account is no longer waiting for approval.');
        $update = mysqli_prepare($db, "UPDATE m_bank_accounts SET status='active',approved_by=?,approved_at=NOW() WHERE id=? AND status='pending_approval'");
        mysqli_stmt_bind_param($update, 'si', $operator, $accountId);
      } elseif ($action === 'update') {
        $fields = json_decode((string)$change['proposed_json'], true);
        $current = json_encode(bank_account_public_fields($account), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        if (!is_array($fields) || $account['status'] !== 'active' || !hash_equals((string)$current, (string)$change['before_json'])) {
          throw new RuntimeException('The account changed after this proposal; propose the change again.');
        }
        $update = mysqli_prepare($db, "UPDATE m_bank_accounts SET bank_name=?,account_name=?,account_number=?,bank_code=?,instructions=?,sort_order=?,approved_by=?,approved_at=NOW() WHERE id=? AND status='active'");
        $sort = (int)$fields['sort_order'];
        mysqli_stmt_bind_param($update, 'sssssisi', $fields['bank_name'], $fields['account_name'], $fields['account_number'], $fields['bank_code'], $fields['instructions'], $sort, $operator, $accountId);
      } else {
        $update = mysqli_prepare($db, "UPDATE m_bank_accounts SET status='disabled',approved_by=?,approved_at=NOW() WHERE id=? AND status='active'");
        mysqli_stmt_bind_param($update, 'si', $operator, $accountId);
      }
      if (!mysqli_stmt_execute($update) || mysqli_stmt_affected_rows($update) !== 1) throw new RuntimeException('The account could not be updated.');
      $status = 'approved';
    } else {
      if ($change['action'] === 'create') {
        $update = mysqli_prepare($db, "UPDATE m_bank_accounts SET status='rejected' WHERE id=? AND status='pending_approval'");
        mysqli_stmt_bind_param($update, 'i', $accountId);
        mysqli_stmt_execute($update);
      }
      $status = 'rejected';
    }
    $decide = mysqli_prepare($db, "UPDATE m_bank_account_changes SET status=?,decided_by=?,decision_note=?,decided_at=NOW() WHERE id=? AND status='pending'");
    mysqli_stmt_bind_param($decide, 'sssi', $status, $operator, $note, $changeId);
    if (!mysqli_stmt_execute($decide) || mysqli_stmt_affected_rows($decide) !== 1) throw new RuntimeException('The decision was not recorded.');
    if (!mysqli_commit($db)) throw new RuntimeException('Could not save the decision.');
    return [true, $status === 'approved' ? 'Change approved and live for customers.' : 'Change rejected. Nothing customers see has changed.'];
  } catch (Throwable $error) {
    @mysqli_rollback($db);
    return [false, $error->getMessage()];
  }
}

function bank_transfer_order(mysqli $db, string $orderRef, bool $forUpdate=false): ?array {
  $stmt = mysqli_prepare($db, 'SELECT *,UNIX_TIMESTAMP(hold_expires_at) hold_expires_ts,(hold_expires_at<NOW()) hold_passed FROM m_bank_transfer_orders WHERE order_ref=? LIMIT 1'.($forUpdate ? ' FOR UPDATE' : ''));
  if (!$stmt) return null;
  mysqli_stmt_bind_param($stmt, 's', $orderRef);
  if (!mysqli_stmt_execute($stmt)) return null;
  return mysqli_fetch_assoc(mysqli_stmt_get_result($stmt)) ?: null;
}

function bank_transfer_event_tx(mysqli $db, string $orderRef, string $type, string $detail, string $actor): void {
  $type = substr($type, 0, 40); $detail = substr($detail, 0, 500); $actor = substr($actor !== '' ? $actor : 'system', 0, 110);
  $stmt = mysqli_prepare($db, 'INSERT INTO m_bank_transfer_events (order_ref,event_type,detail,actor_id) VALUES (?,?,?,?)');
  if (!$stmt) throw new RuntimeException('bank_transfer_event_prepare_failed');
  mysqli_stmt_bind_param($stmt, 'ssss', $orderRef, $type, $detail, $actor);
  if (!mysqli_stmt_execute($stmt)) throw new RuntimeException('bank_transfer_event_failed');
}

/* A unique reference the customer writes in the transfer narration. No 0/O or 1/I. */
function bank_transfer_reference_new(mysqli $db): string {
  $alphabet = BANK_TRANSFER_REFERENCE_ALPHABET;
  for ($attempt = 0; $attempt < 8; $attempt++) {
    $reference = 'UPW';
    for ($i = 0; $i < 8; $i++) $reference .= $alphabet[random_int(0, strlen($alphabet) - 1)];
    $stmt = mysqli_prepare($db, 'SELECT 1 FROM m_bank_transfer_orders WHERE payment_reference=? LIMIT 1');
    mysqli_stmt_bind_param($stmt, 's', $reference);
    mysqli_stmt_execute($stmt);
    if (!mysqli_fetch_row(mysqli_stmt_get_result($stmt))) return $reference;
  }
  throw new RuntimeException('bank_transfer_reference_exhausted');
}

/* Reserve an order for bank transfer. $country is the order country, $currency the order
   currency; $earnings is an optional earnings quote covering part (not all) of the total.
   Returns ['ok'=>true,'ref'=>..,'payment_reference'=>..] or ['ok'=>false,'code'=>..]. */
function bank_transfer_reserve(array $totals, array $customer, array $country, string $currency, ?array $earnings=null): array {
  $db = orders_db();
  if (!$db) return ['ok'=>false,'code'=>'database_unavailable'];
  if (!bank_transfer_enabled()) return ['ok'=>false,'code'=>'bank_transfer_disabled'];
  $currency = strtoupper(trim($currency));
  $countryCode = strtoupper((string)($country['country_code'] ?? ''));
  /* one payment route per launch country (payment_method_allowed_in): a US order is never held for a bank transfer */
  if (function_exists('payment_method_allowed_in') && !payment_method_allowed_in('bank_transfer', $countryCode)) return ['ok'=>false,'code'=>'bank_transfer_country_unsupported'];
  $account = bank_account_for($countryCode, $currency);
  if (!$account) return ['ok'=>false,'code'=>'bank_account_missing'];
  $totalMinor = payment_minor_units($totals['total'] ?? null);
  if ($totalMinor === null || $totalMinor <= 0 || empty($totals['items'])) return ['ok'=>false,'code'=>'order_total_invalid'];
  $email = strtolower(trim((string)($customer['email'] ?? '')));
  if (!filter_var($email, FILTER_VALIDATE_EMAIL)) return ['ok'=>false,'code'=>'email_invalid'];
  $customer['email'] = $email;
  /* Unpaid holds take real stock: at most two open bank-transfer reservations per email, per phone and per network
     address, and at most payment_hold_max_per_product() of one product in a reservation. The code says which limit
     was reached, so the page can tell the shopper what they can do about it. */
  if (function_exists('payment_hold_limit_item') && payment_hold_limit_item($totals) !== null) return ['ok'=>false,'code'=>'hold_quantity_limit'];
  $phoneTail = substr((string)preg_replace('/\D/', '', (string)($customer['phone'] ?? '')), -10);
  $clientKey = bank_transfer_client_key();
  $openHolds = mysqli_prepare($db, "SELECT COALESCE(SUM(b.email=?),0) by_email,
      COALESCE(SUM(?<>'' AND REPLACE(REPLACE(REPLACE(o.phone,' ',''),'-',''),'+','') LIKE CONCAT('%',?)),0) by_phone,
      COALESCE(SUM(?<>'' AND b.client_key=?),0) by_client
    FROM m_bank_transfer_orders b LEFT JOIN m_orders o ON o.ref=b.order_ref
    WHERE b.status IN ('awaiting_payment','proof_submitted')");
  if ($openHolds) {
    mysqli_stmt_bind_param($openHolds, 'sssss', $email, $phoneTail, $phoneTail, $clientKey, $clientKey);
    if (mysqli_stmt_execute($openHolds)) {
      $open = mysqli_fetch_assoc(mysqli_stmt_get_result($openHolds)) ?: [];
      if ((int)($open['by_email'] ?? 0) >= BANK_TRANSFER_OPEN_LIMIT) return ['ok'=>false,'code'=>'too_many_open_reservations'];
      if ((int)($open['by_phone'] ?? 0) >= BANK_TRANSFER_OPEN_LIMIT) return ['ok'=>false,'code'=>'too_many_open_reservations_phone'];
      if ((int)($open['by_client'] ?? 0) >= BANK_TRANSFER_OPEN_LIMIT) return ['ok'=>false,'code'=>'too_many_open_reservations_network'];
    }
  }
  if (!isset($customer['ambassador_ref'])) $customer['ambassador_ref'] = substr((string)($_SESSION['mref'] ?? ''), 0, 40);
  $earningsMinor = $earnings ? (payment_minor_units($earnings['apply_local'] ?? null) ?? -1) : 0;
  if ($earningsMinor < 0 || $earningsMinor >= $totalMinor) return ['ok'=>false,'code'=>'earnings_amount_invalid'];
  $dueMinor = $totalMinor - $earningsMinor;
  $hours = bank_transfer_hold_hours();
  $orderRef = order_ref();
  $total = $totalMinor / 100;
  $due = $dueMinor / 100;
  $attribution = function_exists('attribution') ? attribution() : [];
  $orderInput = payment_order_input_from_snapshot($orderRef, $totals, $customer, is_array($attribution) ? $attribution : [], 'bank_transfer', $total, 'reserved');
  $reference = '';
  if (!mysqli_begin_transaction($db)) return ['ok'=>false,'code'=>'transaction_start_failed'];
  try {
    $order = order_insert($db, $orderInput, $orderRef);
    if (!$order) throw new RuntimeException('order_insert_failed');
    $orderId = (int)$order['id'];
    $intent = payment_intent_insert_tx($db, $totals, $customer, 'bank_transfer', $currency, [
      'order_ref'=>$orderRef,
      'status'=>'awaiting_transfer',
      'expires_hours'=>$hours,
      'earnings'=>$earnings,
    ]);
    $reference = bank_transfer_reference_new($db);
    $update = mysqli_prepare($db, 'UPDATE m_orders SET currency=?,amount_expected=?,payment_reference=? WHERE id=?');
    mysqli_stmt_bind_param($update, 'sdsi', $currency, $total, $reference, $orderId);
    if (!mysqli_stmt_execute($update)) throw new RuntimeException('order_currency_update_failed');
    payment_order_apply_checkout_fields_tx($db, $orderId, $customer);
    $snapshot = json_encode(bank_account_public_fields($account), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    $accountId = (int)$account['id'];
    $intentId = (int)$intent['id'];
    $insert = mysqli_prepare($db, "INSERT INTO m_bank_transfer_orders
      (order_ref,payment_reference,payment_intent_id,bank_account_id,bank_snapshot_json,country_code,amount,currency,email,client_key,status,hold_expires_at)
      SELECT ?,?,?,?,?,?,?,?,?,?,'awaiting_payment',expires_at FROM m_payment_intents WHERE id=?");
    if (!$insert) throw new RuntimeException('bank_transfer_insert_failed');
    mysqli_stmt_bind_param($insert, 'ssiissdsssi', $orderRef, $reference, $intentId, $accountId, $snapshot, $countryCode, $due, $currency, $email, $clientKey, $intentId);
    if (!mysqli_stmt_execute($insert) || mysqli_stmt_affected_rows($insert) !== 1) throw new RuntimeException('bank_transfer_insert_failed');
    bank_transfer_event_tx($db, $orderRef, 'reserved', 'Reference '.$reference.'; '.number_format($due, 2, '.', '').' '.$currency.' due within '.$hours.' hours'.($earningsMinor > 0 ? '; '.number_format($earningsMinor / 100, 2, '.', '').' paid from earnings' : ''), 'customer:'.$email);
    $state = mysqli_prepare($db, "INSERT INTO m_order_state_events (order_ref,from_status,to_status,reason,actor_type,actor_id) VALUES (?,'','reserved','bank_transfer_reserved','customer',?)");
    $actor = substr($email, 0, 110);
    mysqli_stmt_bind_param($state, 'ss', $orderRef, $actor);
    if (!mysqli_stmt_execute($state)) throw new RuntimeException('state_event_insert_failed');
    if (!mysqli_commit($db)) throw new RuntimeException('bank_transfer_commit_failed');
  } catch (Throwable $error) {
    @mysqli_rollback($db);
    $code = $error->getMessage();
    return ['ok'=>false,'code'=>in_array($code, ['inventory_unavailable','inventory_reserve_race'], true) ? 'inventory_unavailable' : $code];
  }
  order_post_create($orderInput, $order);
  bank_transfer_queue_reserved_email($db, $orderRef);
  return ['ok'=>true,'ref'=>$orderRef,'payment_reference'=>$reference,'amount'=>$due,'currency'=>$currency];
}

/* ---- Signed proof-upload links -------------------------------------------------------------
   /m/payment-proof.php?o=<order ref>&x=<expiry unix time>&s=<HMAC-SHA256>. The link works
   without signing in until the reservation's hold expires. Without APP_SECRET (32+ chars)
   no link is issued and customers must sign in. */
function bank_transfer_secret(): string {
  $secret = (string)(getenv('APP_SECRET') ?: '');
  return strlen($secret) >= 32 ? $secret : '';
}

function bank_transfer_proof_signature(string $orderRef, int $expires): string {
  $secret = bank_transfer_secret();
  return $secret === '' ? '' : hash_hmac('sha256', 'bank-transfer-proof|'.strtoupper($orderRef).'|'.$expires, $secret);
}

function bank_transfer_proof_link(string $orderRef, int $expires): string {
  $signature = bank_transfer_proof_signature($orderRef, $expires);
  $base = function_exists('canonical_base_url') ? canonical_base_url() : '';
  if ($signature === '' || $base === '' || $expires <= time()) return '';
  return $base.'/m/payment-proof.php?o='.rawurlencode(strtoupper($orderRef)).'&x='.$expires.'&s='.$signature;
}

function bank_transfer_proof_link_valid(string $orderRef, string $expires, string $signature): bool {
  if (!preg_match('/^UP-[A-F0-9]{8}$/', strtoupper($orderRef)) || !preg_match('/^[0-9]{9,11}$/', $expires) || !preg_match('/^[a-f0-9]{64}$/', $signature)) return false;
  if ((int)$expires < time()) return false;
  $expected = bank_transfer_proof_signature($orderRef, (int)$expires);
  return $expected !== '' && hash_equals($expected, $signature);
}

/* What a customer needs to pay a reserved order by transfer. $order is an m_orders row (at
   least 'ref'). 'available' is false when the order is not a bank-transfer order. */
function bank_transfer_instructions(array $order): array {
  $db = function_exists('db') ? db() : null;
  $ref = strtoupper(trim((string)($order['ref'] ?? '')));
  $bt = ($db && $ref !== '') ? bank_transfer_order($db, $ref) : null;
  if (!$bt) return ['available'=>false, 'order_ref'=>$ref];
  $snapshot = json_decode((string)$bt['bank_snapshot_json'], true);
  if (!is_array($snapshot)) $snapshot = [];
  $expires = (int)$bt['hold_expires_ts'];
  $open = in_array($bt['status'], ['awaiting_payment','proof_submitted'], true);
  $earningsApplied = 0.0;
  if ($db) {
    $stmt = mysqli_prepare($db, "SELECT local_amount FROM m_earnings_payments WHERE order_ref=? AND status IN ('reserved','applied','partially_returned','returned') LIMIT 1");
    if ($stmt) { mysqli_stmt_bind_param($stmt, 's', $ref); mysqli_stmt_execute($stmt); $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt)); $earningsApplied = (float)($row['local_amount'] ?? 0); }
  }
  $amount = (float)$bt['amount'];
  $currency = (string)$bt['currency'];
  return [
    'available' => true,
    'order_ref' => $ref,
    'status' => (string)$bt['status'],
    'open' => $open,
    'payment_reference' => (string)$bt['payment_reference'],
    'bank_name' => (string)($snapshot['bank_name'] ?? ''),
    'account_name' => (string)($snapshot['account_name'] ?? ''),
    'account_number' => (string)($snapshot['account_number'] ?? ''),
    'bank_code' => (string)($snapshot['bank_code'] ?? ''),
    'instructions' => (string)($snapshot['instructions'] ?? ''),
    'amount' => $amount,
    'currency' => $currency,
    'amount_display' => function_exists('money_in') ? money_in($amount, $currency) : number_format($amount, 2).' '.$currency,
    'earnings_applied' => $earningsApplied,
    'hold_expires_at' => (string)$bt['hold_expires_at'],
    'hold_expires_ts' => $expires,
    'country_code' => (string)$bt['country_code'],
    'deadline' => bank_transfer_deadline_text($expires, (string)$bt['country_code']),
    /* a proof can be sent while the reservation is open; the link also works a little past the pay-by time, because
       a reservation with a proof waiting is never released by the clock */
    'proof_url' => $open ? bank_transfer_proof_link($ref, max($expires, time() + 3600)) : '',
  ];
}

/* ---- Proof of payment --------------------------------------------------------------------
   $proof is ['file','sha256','mime','size'] from manual_payment_store_upload(). For a
   bank-transfer order the amount must equal the amount due by transfer; for an older reserved
   order it must equal the order total. */
function payment_proof_record(mysqli $db, string $orderRef, string $submitter, string $provider, string $transactionRef, string $amountRaw, string $payerName, array $proof): array {
  if (function_exists('backoffice_pack_card_in_flight') && backoffice_pack_card_in_flight($db, strtoupper(trim($orderRef)))) return [false, 'A card payment for this order is already in progress or complete. Do not pay again by bank transfer.'];
  $orderRef = strtoupper(trim($orderRef));
  $provider = strtolower(trim($provider));
  $transactionRef = substr(trim($transactionRef), 0, 190);
  $normalized = manual_reference_normalize($transactionRef);
  $payerName = substr(trim($payerName), 0, 190);
  $submitter = substr(trim($submitter), 0, 110);
  $minor = payment_minor_units(trim($amountRaw));
  if ($submitter === '') return [false, 'Could not identify who submitted the proof.'];
  if (strlen($normalized) < 6) return [false, 'Enter the complete transaction reference from your bank.'];
  if ($payerName === '') return [false, 'Enter the name on the payment.'];
  if (!preg_match('/^[a-f0-9]{64}$/', (string)($proof['sha256'] ?? '')) || (string)($proof['file'] ?? '') === '') return [false, 'Choose a receipt or payment proof file.'];
  if (!mysqli_begin_transaction($db)) return [false, 'Could not submit proof.'];
  try {
    $stmt = mysqli_prepare($db, "SELECT ref,total,currency FROM m_orders WHERE ref=? AND status='reserved' AND payment_status='unpaid' LIMIT 1 FOR UPDATE");
    mysqli_stmt_bind_param($stmt, 's', $orderRef);
    mysqli_stmt_execute($stmt);
    $order = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    if (!$order) throw new RuntimeException('This order is no longer waiting for payment.');
    $bt = bank_transfer_order($db, $orderRef, true);
    if ($bt) {
      if (!in_array($bt['status'], ['awaiting_payment','proof_submitted'], true)) throw new RuntimeException('This reservation is closed.');
      if ($provider !== 'bank_transfer') throw new RuntimeException('This order is paid by bank transfer.');
      $dueMinor = payment_minor_units((string)$bt['amount']);
      $currency = (string)$bt['currency'];
    } else {
      if (!in_array($provider, ['bank_transfer','mobile_money','cash_deposit'], true)) throw new RuntimeException('Choose a supported payment method.');
      $dueMinor = payment_minor_units((string)$order['total']);
      $currency = (string)$order['currency'];
    }
    if ($minor === null || $minor !== $dueMinor) throw new RuntimeException('The amount must exactly match the amount due.');
    $submissionRef = 'MP-'.strtoupper(bin2hex(random_bytes(8)));
    $amount = $minor / 100;
    $file = (string)$proof['file']; $sha = (string)$proof['sha256']; $mime = (string)($proof['mime'] ?? ''); $size = (int)($proof['size'] ?? 0);
    $insert = mysqli_prepare($db, "INSERT INTO m_manual_payment_submissions (submission_ref,order_ref,submitted_by,provider,transaction_ref,transaction_ref_normalized,amount,currency,payer_name,proof_file,proof_sha256,proof_mime,proof_size) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)");
    mysqli_stmt_bind_param($insert, 'ssssssdsssssi', $submissionRef, $orderRef, $submitter, $provider, $transactionRef, $normalized, $amount, $currency, $payerName, $file, $sha, $mime, $size);
    if (!mysqli_stmt_execute($insert)) throw new RuntimeException('duplicate_payment_evidence');
    if ($bt) {
      $btId = (int)$bt['id'];
      $mark = mysqli_prepare($db, "UPDATE m_bank_transfer_orders SET status='proof_submitted' WHERE id=? AND status IN ('awaiting_payment','proof_submitted')");
      mysqli_stmt_bind_param($mark, 'i', $btId);
      if (!mysqli_stmt_execute($mark)) throw new RuntimeException('Could not submit proof.');
      bank_transfer_event_tx($db, $orderRef, 'proof_submitted', 'Submission '.$submissionRef.', bank reference '.$transactionRef, $submitter);
    }
    if (!mysqli_commit($db)) throw new RuntimeException('Could not submit proof.');
  } catch (Throwable $error) {
    @mysqli_rollback($db);
    $message = $error->getMessage();
    return [false, $message === 'duplicate_payment_evidence' ? 'That transaction reference or proof file is already with us and is being checked. If it is for this order, you do not need to send it again.' : $message];
  }
  /* Someone has to look at it: tell the owner (order number and amount only). */
  if (function_exists('owner_alert_proof_submitted')) @owner_alert_proof_submitted($orderRef, (float)$amount, (string)$currency, $submissionRef);
  return [true, $submissionRef];
}

/* First person: the transfer was found in the bank (method + reference recorded). */
function payment_proof_verify(mysqli $db, int $submissionId, string $operator, string $method, string $reference, string $note): array {
  $operator = substr(trim($operator), 0, 110);
  $reference = substr(trim($reference), 0, 190);
  $note = substr(trim($note), 0, 500);
  if ($operator === '' || $submissionId <= 0) return [false, 'Invalid submission or operator.'];
  if (!in_array($method, ['bank_portal','provider_api','bank_statement'], true) || strlen($reference) < 6) {
    return [false, 'Record the bank/provider verification method and reference; the image alone is not enough.'];
  }
  $stmt = mysqli_prepare($db, "UPDATE m_manual_payment_submissions SET status='verified',verification_method=?,verification_reference=?,verification_note=?,verified_by=?,verified_at=NOW(),row_version=row_version+1 WHERE id=? AND status='submitted'");
  mysqli_stmt_bind_param($stmt, 'ssssi', $method, $reference, $note, $operator, $submissionId);
  mysqli_stmt_execute($stmt);
  return mysqli_stmt_affected_rows($stmt) === 1
    ? [true, 'Payment independently verified. A different operator must apply it.']
    : [false, 'Submission was already decided.'];
}

/* Hours a customer gets, at least, to send a corrected proof after one is rejected. */
const BANK_TRANSFER_REJECT_GRACE_HOURS = 24;

/* Reject a proof. A bank-transfer reservation with no other proof under review goes back to
   waiting for payment with at least BANK_TRANSFER_REJECT_GRACE_HOURS on the clock, and the same
   receipt or bank reference can be sent again (rejected rows are outside the uniqueness keys). */
function payment_proof_reject(mysqli $db, int $submissionId, string $operator, string $note): array {
  $operator = substr(trim($operator), 0, 110);
  $note = substr(trim($note), 0, 500);
  if (strlen($note) < 5) return [false, 'A rejection note is required.'];
  if ($operator === '' || !mysqli_begin_transaction($db)) return [false, 'Could not reject the submission.'];
  try {
    $stmt = mysqli_prepare($db, "SELECT id,order_ref FROM m_manual_payment_submissions WHERE id=? AND status IN ('submitted','verified') LIMIT 1 FOR UPDATE");
    mysqli_stmt_bind_param($stmt, 'i', $submissionId);
    mysqli_stmt_execute($stmt);
    $submission = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    if (!$submission) throw new RuntimeException('Submission was already finalized.');
    $update = mysqli_prepare($db, "UPDATE m_manual_payment_submissions SET status='rejected',verification_note=?,rejected_by=?,rejected_at=NOW(),row_version=row_version+1 WHERE id=? AND status IN ('submitted','verified')");
    mysqli_stmt_bind_param($update, 'ssi', $note, $operator, $submissionId);
    if (!mysqli_stmt_execute($update) || mysqli_stmt_affected_rows($update) !== 1) throw new RuntimeException('Submission was already finalized.');
    $orderRef = (string)$submission['order_ref'];
    $bt = bank_transfer_order($db, $orderRef, true);
    if ($bt && $bt['status'] === 'proof_submitted') {
      $open = mysqli_prepare($db, "SELECT COUNT(*) n FROM m_manual_payment_submissions WHERE order_ref=? AND status IN ('submitted','verified')");
      mysqli_stmt_bind_param($open, 's', $orderRef);
      mysqli_stmt_execute($open);
      if ((int)(mysqli_fetch_assoc(mysqli_stmt_get_result($open))['n'] ?? 0) === 0) {
        $btId = (int)$bt['id'];
        /* Back to waiting for payment, with at least a day to send a corrected proof: without this a rejection after
           the pay-by time released the order on the next scheduled run (go-live audit 2026-11-12, #86). The stock
           hold and the hold on the reservation move together, as in bank_transfer_extend_hold(). */
        $intentId = (int)$bt['payment_intent_id'];
        $back = mysqli_prepare($db, "UPDATE m_bank_transfer_orders SET status='awaiting_payment',hold_expires_at=GREATEST(hold_expires_at,DATE_ADD(NOW(),INTERVAL ".BANK_TRANSFER_REJECT_GRACE_HOURS." HOUR)) WHERE id=? AND status='proof_submitted'");
        mysqli_stmt_bind_param($back, 'i', $btId);
        if (!mysqli_stmt_execute($back)) throw new RuntimeException('Could not reopen the reservation.');
        $intent = mysqli_prepare($db, "UPDATE m_payment_intents SET expires_at=(SELECT hold_expires_at FROM m_bank_transfer_orders WHERE id=?) WHERE id=? AND status='awaiting_transfer'");
        mysqli_stmt_bind_param($intent, 'ii', $btId, $intentId);
        if (!mysqli_stmt_execute($intent)) throw new RuntimeException('Could not extend the stock hold.');
        $holds = mysqli_prepare($db, "UPDATE m_inventory_reservations SET expires_at=(SELECT hold_expires_at FROM m_bank_transfer_orders WHERE id=?) WHERE payment_intent_id=? AND status='held'");
        mysqli_stmt_bind_param($holds, 'ii', $btId, $intentId);
        if (!mysqli_stmt_execute($holds)) throw new RuntimeException('Could not extend the stock hold.');
      }
      bank_transfer_event_tx($db, $orderRef, 'proof_rejected', $note, $operator);
    }
    if (!mysqli_commit($db)) throw new RuntimeException('Could not reject the submission.');
    /* The operator's note is internal, so the customer gets the standard wording. */
    if (function_exists('notify_proof_rejected')) @notify_proof_rejected($db, $orderRef, '', (string)$submissionId);
    return [true, 'Submission rejected. No financial state changed.'];
  } catch (Throwable $error) {
    @mysqli_rollback($db);
    return [false, $error->getMessage()];
  }
}

/* Second person: apply a verified transfer to its bank-transfer order. Consumes the stock
   held at reservation (never takes stock a second time), spends any reserved earnings and
   runs the paid-order pipeline once. */
function bank_transfer_apply_verified_payment(mysqli $db, int $submissionId, string $operatorId): array {
  $operatorId = substr(trim($operatorId), 0, 110);
  if ($submissionId <= 0 || $operatorId === '') return ['ok'=>false,'message'=>'Invalid payment submission or operator.'];
  if (!mysqli_begin_transaction($db)) return ['ok'=>false,'message'=>'Could not start payment finalization.'];
  $orderRef = '';
  try {
    $stmt = mysqli_prepare($db, 'SELECT * FROM m_manual_payment_submissions WHERE id=? LIMIT 1 FOR UPDATE');
    mysqli_stmt_bind_param($stmt, 'i', $submissionId);
    mysqli_stmt_execute($stmt);
    $submission = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    if (!$submission || $submission['status'] !== 'verified') throw new RuntimeException('Only a verified submission can be applied.');
    if (hash_equals((string)$submission['verified_by'], $operatorId)) throw new RuntimeException('Maker-checker blocked: the verifier cannot apply the same payment.');
    $orderRef = (string)$submission['order_ref'];
    if (function_exists('backoffice_pack_card_in_flight') && backoffice_pack_card_in_flight($db, $orderRef)) throw new RuntimeException('A card payment for this pack is in progress or complete; this bank transfer must be refunded, not applied.');
    $orderStmt = mysqli_prepare($db, 'SELECT * FROM m_orders WHERE ref=? LIMIT 1 FOR UPDATE');
    mysqli_stmt_bind_param($orderStmt, 's', $orderRef);
    mysqli_stmt_execute($orderStmt);
    $order = mysqli_fetch_assoc(mysqli_stmt_get_result($orderStmt));
    if (!$order || $order['status'] !== 'reserved' || $order['payment_status'] !== 'unpaid') throw new RuntimeException('Order is no longer reserved and unpaid.');
    $bt = bank_transfer_order($db, $orderRef, true);
    if (!$bt || !in_array($bt['status'], ['awaiting_payment','proof_submitted'], true)) throw new RuntimeException('The bank-transfer reservation is closed.');
    $intentStmt = mysqli_prepare($db, "SELECT * FROM m_payment_intents WHERE id=? AND provider='bank_transfer' LIMIT 1 FOR UPDATE");
    $intentId = (int)$bt['payment_intent_id'];
    mysqli_stmt_bind_param($intentStmt, 'i', $intentId);
    mysqli_stmt_execute($intentStmt);
    $intent = mysqli_fetch_assoc(mysqli_stmt_get_result($intentStmt));
    if (!$intent || $intent['status'] !== 'awaiting_transfer') throw new RuntimeException('The stock hold for this order is no longer in place; payment requires manual review.');
    if (pack_payment_not_first($intent)) throw new RuntimeException('This order is for a first pack, which a person buys once, and they have paid for a pack since. Refund this transfer; do not apply it.');
    $dueMinor = payment_minor_units((string)$bt['amount']);
    $receivedMinor = payment_minor_units((string)$submission['amount']);
    if ($dueMinor === null || $receivedMinor === null || $dueMinor !== $receivedMinor || !hash_equals((string)$bt['currency'], (string)$submission['currency'])) {
      throw new RuntimeException('Verified payment does not exactly match the amount due and currency.');
    }
    inventory_consume_intent($db, $intentId);
    $earnings = earnings_payment_for($db, $orderRef, true);
    $earningsMinor = 0;
    if ($earnings) {
      if ($earnings['status'] !== 'reserved') throw new RuntimeException('The earnings part of this order is no longer reserved.');
      $earningsMinor = payment_minor_units((string)$earnings['local_amount']) ?? 0;
      earnings_consume_tx($db, $orderRef, $operatorId);
    }
    $totalMinor = payment_minor_units((string)$order['total']);
    if ($totalMinor === null || $receivedMinor + $earningsMinor !== $totalMinor) throw new RuntimeException('Payment and earnings do not add up to the order total.');
    $captured = $totalMinor / 100;
    $reference = (string)$submission['transaction_ref'];
    $orderId = (int)$order['id'];
    $update = mysqli_prepare($db, "UPDATE m_orders SET status='paid',payment_provider='bank_transfer',payment_status='captured',payment_reference=?,amount_expected=total,amount_captured=?,paid_at=NOW(),stock_applied=1,row_version=row_version+1 WHERE id=? AND status='reserved' AND payment_status='unpaid'");
    mysqli_stmt_bind_param($update, 'sdi', $reference, $captured, $orderId);
    mysqli_stmt_execute($update);
    if (mysqli_stmt_affected_rows($update) !== 1) throw new RuntimeException('Order payment state changed during finalization.');
    $received = $receivedMinor / 100;
    $currency = (string)$submission['currency'];
    $eventId = 'bank:'.(string)$submission['submission_ref'];
    $details = ['order_id'=>$orderRef, 'capture_id'=>(string)$submission['submission_ref'], 'amount'=>number_format($received, 2, '.', ''), 'currency'=>$currency];
    $event = payment_event_insert_safe($db, $eventId, 'BANK_TRANSFER.PAYMENT.VERIFIED', $details, hash('sha256', (string)$submission['submission_ref'].'|'.$reference.'|'.number_format($received, 2, '.', '')), 'bank_transfer');
    if (!$event['inserted']) throw new RuntimeException('This payment was already recorded.');
    $paymentEventId = (int)$event['id'];
    $state = mysqli_prepare($db, "INSERT INTO m_order_state_events (order_ref,from_status,to_status,reason,actor_type,actor_id,payment_event_id) VALUES (?,'reserved','paid','verified_bank_transfer','admin',?,?)");
    mysqli_stmt_bind_param($state, 'ssi', $orderRef, $operatorId, $paymentEventId);
    if (!mysqli_stmt_execute($state)) throw new RuntimeException('Could not record the order event.');
    $submissionRef = (string)$submission['submission_ref'];
    $intentUpdate = mysqli_prepare($db, "UPDATE m_payment_intents SET provider_capture_id=?,captured_amount=?,status='captured',failure_code='',captured_at=NOW() WHERE id=? AND status='awaiting_transfer'");
    mysqli_stmt_bind_param($intentUpdate, 'sdi', $submissionRef, $received, $intentId);
    if (!mysqli_stmt_execute($intentUpdate) || mysqli_stmt_affected_rows($intentUpdate) !== 1) throw new RuntimeException('Could not close the stock hold.');
    $btId = (int)$bt['id'];
    $close = mysqli_prepare($db, "UPDATE m_bank_transfer_orders SET status='paid',closed_reason='payment_applied',closed_by=?,closed_at=NOW() WHERE id=?");
    mysqli_stmt_bind_param($close, 'si', $operatorId, $btId);
    if (!mysqli_stmt_execute($close)) throw new RuntimeException('Could not close the reservation.');
    bank_transfer_event_tx($db, $orderRef, 'paid', 'Submission '.$submissionRef.' verified by '.(string)$submission['verified_by'].', applied', $operatorId);
    compensation_capture_order_tx($db, $orderRef);
    payment_event_finish($db, $paymentEventId, 'processed', 'bank_verified');
    $applied = mysqli_prepare($db, "UPDATE m_manual_payment_submissions SET status='applied',applied_by=?,applied_at=NOW(),row_version=row_version+1 WHERE id=? AND status='verified'");
    mysqli_stmt_bind_param($applied, 'si', $operatorId, $submissionId);
    mysqli_stmt_execute($applied);
    if (mysqli_stmt_affected_rows($applied) !== 1) throw new RuntimeException('Payment submission state changed.');
    if (!mysqli_commit($db)) throw new RuntimeException('Could not commit payment finalization.');
  } catch (Throwable $error) {
    @mysqli_rollback($db);
    return ['ok'=>false,'message'=>$error->getMessage()];
  }
  if (function_exists('smartship_start_from_order')) { try { smartship_start_from_order($db, $orderRef); } catch (Throwable $e) { if (function_exists('log_error')) @log_error('smartship_start_failed', $e->getMessage()); } }
  @include_once __DIR__.'/commission.php';
  if (function_exists('commission_capture')) @commission_capture($orderRef);
  bank_transfer_queue_paid_email($db, $orderRef);
  /* the order's server Purchase, with the choice the customer made when they reserved it (never this operator's cookies) */
  if (function_exists('payment_after_paid_signal')) payment_after_paid_signal($orderRef);
  return ['ok'=>true,'message'=>'Payment applied. Order is paid; the held stock and compensation were updated once.','order_ref'=>$orderRef];
}

/* Release reservations whose hold has passed and that have no proof under review: the order
   is cancelled, held stock and reserved earnings go back, the customer is told. Idempotent. */
function bank_transfer_release_expired(mysqli $db, int $limit=100): int {
  $limit = max(1, min(500, $limit));
  /* Expired holds, and reservations whose order an operator cancelled (with or without a proof waiting). */
  $result = mysqli_query($db, "SELECT b.order_ref FROM m_bank_transfer_orders b LEFT JOIN m_orders o ON o.ref=b.order_ref
    WHERE (b.status='awaiting_payment' AND b.hold_expires_at<NOW()) OR (b.status IN ('awaiting_payment','proof_submitted') AND o.status='cancelled')
    ORDER BY b.hold_expires_at,b.id LIMIT {$limit}");
  if (!$result) return 0;
  $refs = [];
  while ($row = mysqli_fetch_assoc($result)) $refs[] = (string)$row['order_ref'];
  $released = 0;
  foreach ($refs as $orderRef) {
    if (!mysqli_begin_transaction($db)) continue;
    $notify = false; $operatorCancelled = false;
    try {
      $bt = bank_transfer_order($db, $orderRef, true);
      if (!$bt || !in_array((string)$bt['status'], ['awaiting_payment','proof_submitted'], true)) { mysqli_rollback($db); continue; }
      $orderStmt = mysqli_prepare($db, 'SELECT id,ref,status,payment_status FROM m_orders WHERE ref=? LIMIT 1 FOR UPDATE');
      mysqli_stmt_bind_param($orderStmt, 's', $orderRef);
      mysqli_stmt_execute($orderStmt);
      $order = mysqli_fetch_assoc(mysqli_stmt_get_result($orderStmt));
      $operatorCancelled = $order && $order['status'] === 'cancelled' && $order['payment_status'] !== 'captured';
      if (!$operatorCancelled) {
        if ($bt['status'] !== 'awaiting_payment' || (int)$bt['hold_passed'] !== 1) { mysqli_rollback($db); continue; }
        $open = mysqli_prepare($db, "SELECT COUNT(*) n FROM m_manual_payment_submissions WHERE order_ref=? AND status IN ('submitted','verified')");
        mysqli_stmt_bind_param($open, 's', $orderRef);
        mysqli_stmt_execute($open);
        if ((int)(mysqli_fetch_assoc(mysqli_stmt_get_result($open))['n'] ?? 0) > 0) { mysqli_rollback($db); continue; }
      }
      $intentId = (int)$bt['payment_intent_id'];
      $intentStmt = mysqli_prepare($db, 'SELECT id,status FROM m_payment_intents WHERE id=? LIMIT 1 FOR UPDATE');
      mysqli_stmt_bind_param($intentStmt, 'i', $intentId);
      mysqli_stmt_execute($intentStmt);
      $intent = mysqli_fetch_assoc(mysqli_stmt_get_result($intentStmt));
      $btId = (int)$bt['id'];
      if ($order && $order['status'] === 'reserved' && $order['payment_status'] === 'unpaid') {
        if ($intent && $intent['status'] === 'awaiting_transfer') {
          inventory_release_intent($db, $intentId);
          $fail = mysqli_prepare($db, "UPDATE m_payment_intents SET status='failed',failure_code='bank_transfer_expired' WHERE id=? AND status='awaiting_transfer'");
          mysqli_stmt_bind_param($fail, 'i', $intentId);
          if (!mysqli_stmt_execute($fail)) throw new RuntimeException('intent_expire_failed');
        }
        earnings_release_tx($db, $orderRef, 'bank_transfer_expired');
        $orderId = (int)$order['id'];
        $cancel = mysqli_prepare($db, "UPDATE m_orders SET status='cancelled',row_version=row_version+1 WHERE id=? AND status='reserved' AND payment_status='unpaid'");
        mysqli_stmt_bind_param($cancel, 'i', $orderId);
        if (!mysqli_stmt_execute($cancel) || mysqli_stmt_affected_rows($cancel) !== 1) throw new RuntimeException('order_cancel_failed');
        $state = mysqli_prepare($db, "INSERT INTO m_order_state_events (order_ref,from_status,to_status,reason,actor_type,actor_id) VALUES (?,'reserved','cancelled','bank_transfer_hold_expired','system','cron:bank-transfer-expiry')");
        mysqli_stmt_bind_param($state, 's', $orderRef);
        if (!mysqli_stmt_execute($state)) throw new RuntimeException('state_event_insert_failed');
        $status = 'expired'; $reason = 'hold_expired'; $notify = true;
      } else {
        /* The order left the reserved state some other way; close the reservation to match. */
        $status = ($order && $order['payment_status'] === 'captured') ? 'paid' : 'cancelled';
        $reason = 'order_'.(string)($order['status'] ?? 'missing');
        /* Paid or cancelled some other way while the hold was still in place: whatever settled
           the order took its own stock, so the hold and any reserved earnings go back. */
        if ($intent && $intent['status'] === 'awaiting_transfer') {
          inventory_release_intent($db, $intentId);
          $code = $status === 'paid' ? 'paid_outside_bank_transfer' : 'bank_transfer_closed';
          $fail = mysqli_prepare($db, "UPDATE m_payment_intents SET status='failed',failure_code=? WHERE id=? AND status='awaiting_transfer'");
          mysqli_stmt_bind_param($fail, 'si', $code, $intentId);
          if (!mysqli_stmt_execute($fail)) throw new RuntimeException('intent_close_failed');
          earnings_release_tx($db, $orderRef, $code);
        }
      }
      $close = mysqli_prepare($db, "UPDATE m_bank_transfer_orders SET status=?,closed_reason=?,closed_by='cron:bank-transfer-expiry',closed_at=NOW() WHERE id=? AND status IN ('awaiting_payment','proof_submitted')");
      mysqli_stmt_bind_param($close, 'ssi', $status, $reason, $btId);
      if (!mysqli_stmt_execute($close) || mysqli_stmt_affected_rows($close) !== 1) throw new RuntimeException('reservation_close_failed');
      bank_transfer_event_tx($db, $orderRef, $status, 'Hold of '.(string)$bt['hold_expires_at'].' passed; '.$reason, 'cron:bank-transfer-expiry');
      if (!mysqli_commit($db)) throw new RuntimeException('release_commit_failed');
      $released++;
    } catch (Throwable $error) {
      @mysqli_rollback($db);
      continue;
    }
    if ($notify) bank_transfer_queue_expired_email($db, $orderRef);
    /* cancelled by staff: the same "your order was cancelled" email the Orders page queues, once per order */
    elseif ($operatorCancelled && function_exists('order_cancelled_email')) @order_cancelled_email($db, $orderRef, 'staff');
  }
  return $released;
}

/* Give a customer more time (support use). Moves the hold, the stock hold and the link expiry. */
function bank_transfer_extend_hold(mysqli $db, string $orderRef, int $hours, string $operator): array {
  $operator = substr(trim($operator), 0, 110);
  $hours = max(1, min(168, $hours));
  if ($operator === '' || !mysqli_begin_transaction($db)) return [false, 'Could not extend the hold.'];
  try {
    $bt = bank_transfer_order($db, $orderRef, true);
    if (!$bt || !in_array($bt['status'], ['awaiting_payment','proof_submitted'], true)) throw new RuntimeException('Only an open reservation can be extended.');
    $orderStmt = mysqli_prepare($db, "SELECT id FROM m_orders WHERE ref=? AND status='reserved' AND payment_status='unpaid' LIMIT 1 FOR UPDATE");
    mysqli_stmt_bind_param($orderStmt, 's', $orderRef);
    mysqli_stmt_execute($orderStmt);
    if (!mysqli_fetch_assoc(mysqli_stmt_get_result($orderStmt))) throw new RuntimeException('The order is no longer reserved.');
    $btId = (int)$bt['id'];
    $intentId = (int)$bt['payment_intent_id'];
    $base = "GREATEST(%s,NOW())";
    $update = mysqli_prepare($db, 'UPDATE m_bank_transfer_orders SET hold_expires_at=DATE_ADD('.sprintf($base, 'hold_expires_at').',INTERVAL ? HOUR),extended_count=extended_count+1 WHERE id=?');
    mysqli_stmt_bind_param($update, 'ii', $hours, $btId);
    if (!mysqli_stmt_execute($update)) throw new RuntimeException('Could not extend the hold.');
    $intent = mysqli_prepare($db, "UPDATE m_payment_intents SET expires_at=(SELECT hold_expires_at FROM m_bank_transfer_orders WHERE id=?) WHERE id=? AND status='awaiting_transfer'");
    mysqli_stmt_bind_param($intent, 'ii', $btId, $intentId);
    if (!mysqli_stmt_execute($intent)) throw new RuntimeException('Could not extend the stock hold.');
    $holds = mysqli_prepare($db, "UPDATE m_inventory_reservations SET expires_at=(SELECT hold_expires_at FROM m_bank_transfer_orders WHERE id=?) WHERE payment_intent_id=? AND status='held'");
    mysqli_stmt_bind_param($holds, 'ii', $btId, $intentId);
    if (!mysqli_stmt_execute($holds)) throw new RuntimeException('Could not extend the stock hold.');
    bank_transfer_event_tx($db, $orderRef, 'extended', 'Hold extended by '.$hours.' hours', $operator);
    if (!mysqli_commit($db)) throw new RuntimeException('Could not extend the hold.');
    return [true, 'Hold extended by '.$hours.' hours.'];
  } catch (Throwable $error) {
    @mysqli_rollback($db);
    return [false, $error->getMessage()];
  }
}

/* ---- Customer emails (transactional) ------------------------------------------------------ */

/* The order lines of a bank-transfer order as email rows (eui_lines()). */
function bank_transfer_email_items(mysqli $db, array $order): string {
  $stmt = mysqli_prepare($db, 'SELECT name,qty,price FROM m_order_items WHERE order_id=? ORDER BY id');
  $orderId = (int)$order['id'];
  mysqli_stmt_bind_param($stmt, 'i', $orderId);
  mysqli_stmt_execute($stmt);
  $result = mysqli_stmt_get_result($stmt);
  $currency = (string)$order['currency'];
  $lines = [];
  while ($item = mysqli_fetch_assoc($result)) {
    $lines[] = ['name' => (string)$item['name'], 'qty' => (int)$item['qty'], 'amount' => (float)$item['price'] * (int)$item['qty']];
  }
  return eui_lines($lines, $currency);
}

function bank_transfer_order_row(mysqli $db, string $orderRef): ?array {
  $stmt = mysqli_prepare($db, 'SELECT * FROM m_orders WHERE ref=? LIMIT 1');
  if (!$stmt) return null;
  mysqli_stmt_bind_param($stmt, 's', $orderRef);
  if (!mysqli_stmt_execute($stmt)) return null;
  return mysqli_fetch_assoc(mysqli_stmt_get_result($stmt)) ?: null;
}

function bank_transfer_queue_reserved_email(mysqli $db, string $orderRef): bool {
  if (!function_exists('mail_enqueue') || !function_exists('email_render')) return false;
  $order = bank_transfer_order_row($db, $orderRef);
  if (!$order) return false;
  $info = bank_transfer_instructions($order);
  if (empty($info['available'])) return false;
  $name = (string)$order['name'];
  $currency = (string)$order['currency'];
  $deadline = (string)$info['deadline'];
  $mono = static fn(string $v): string => '<span style="font-family:'.EU_MONO.';font-weight:600">'.esc($v).'</span>';
  $rows = [
    ['label' => 'Bank', 'value' => $info['bank_name']],
    ['label' => 'Account name', 'value' => $info['account_name']],
    ['label' => 'Account number', 'value_html' => $mono((string)$info['account_number'])],
  ];
  if ($info['bank_code'] !== '') $rows[] = ['label' => 'Bank code', 'value' => $info['bank_code']];
  $rows[] = ['label' => 'Amount to transfer', 'value' => $info['amount_display']];
  $rows[] = ['label' => 'Payment reference', 'value_html' => '<span style="font-family:'.EU_MONO.';font-weight:700;letter-spacing:.06em">'.esc((string)$info['payment_reference']).'</span>', 'total' => true];
  $totals = [['label' => 'Order total', 'value' => money_in((float)$order['total'], $currency)]];
  if ($info['earnings_applied'] > 0) $totals[] = ['label' => 'Paid from your earnings', 'value' => money_in((float)$info['earnings_applied'], $currency)];
  $blocks = [
    eui_p('Your order <b>'.esc($orderRef).'</b> is reserved until <b>'.esc($deadline).'</b>. Nothing has been charged. To complete it, transfer <b>'.esc((string)$info['amount_display']).'</b> to the account below and use the payment reference exactly as shown.'),
    eui_rows($rows),
    bank_transfer_email_items($db, $order),
    eui_rows($totals),
  ];
  if ($info['instructions'] !== '') $blocks[] = eui_note(nl2br(esc($info['instructions']), false));
  $blocks[] = eui_p('After you pay, upload your bank receipt with the button below. We email you as soon as the payment is confirmed.');
  $blocks[] = eui_p('If the order is not paid by '.esc($deadline).', it is released and nothing is owed.');
  if (function_exists('order_status_email_line')) $blocks[] = order_status_email_line((string)$order['ref']);   /* guests have no account: the signed order-status page */
  $cta = $info['proof_url'] !== '' ? ['label'=>'Upload your receipt', 'url'=>$info['proof_url']] : ['label'=>'View your order', 'url'=>function_exists('order_status_url') ? order_status_url((string)$order['ref']) : app_url().'/m/account.php'];
  $html = email_render([
    'heading' => 'Pay by bank transfer',
    'preheader' => 'Your order is reserved. Use the payment reference below so we can match your transfer.',
    'eyebrow' => 'Order '.$orderRef,
    'greeting' => email_first_name($name),
    'blocks' => $blocks,
    'cta' => $cta,
    'signoff' => true,
  ]);
  return (bool)mail_enqueue((string)$order['email'], $name, 'order_reserved', 'Pay by bank transfer for your Upward order '.$orderRef, $html, 'bt:'.$orderRef);
}

function bank_transfer_queue_paid_email(mysqli $db, string $orderRef): bool {
  if (!function_exists('mail_enqueue') || !function_exists('email_render')) return false;
  $order = bank_transfer_order_row($db, $orderRef);
  if (!$order) return false;
  $name = (string)$order['name'];
  $html = email_render([
    'heading' => 'Payment received',
    'preheader' => 'We matched your transfer. Your order is in line to be packed.',
    'eyebrow' => 'Order '.$orderRef,
    'greeting' => email_first_name($name),
    'blocks' => [
      eui_p('We matched your bank transfer to order <b>'.esc($orderRef).'</b>. It is paid and in line to be packed. We pack orders within 2 business days and email tracking when it ships.'),
      bank_transfer_email_items($db, $order),
      eui_rows([['label' => 'Total', 'value' => money_in((float)$order['total'], (string)$order['currency']), 'total' => true]]),
    ],
    'cta' => ['label'=>'View your order', 'url'=>function_exists('order_status_url') ? order_status_url((string)$order['ref']) : app_url().'/m/account.php'],
    'signoff' => true,
  ]);
  return (bool)mail_enqueue((string)$order['email'], $name, 'order_confirmation', 'Your Upward order '.$orderRef.' is paid', $html, 'oc:'.$orderRef);
}

function bank_transfer_queue_expired_email(mysqli $db, string $orderRef): bool {
  if (!function_exists('mail_enqueue') || !function_exists('email_render')) return false;
  $order = bank_transfer_order_row($db, $orderRef);
  if (!$order) return false;
  $name = (string)$order['name'];
  $info = bank_transfer_instructions($order);
  $deadline = trim((string)($info['deadline'] ?? ''));
  $html = email_render([
    'heading' => 'Your reservation ended',
    'preheader' => 'The pay-by time passed, so the reservation ended. Nothing is owed.',
    'eyebrow' => 'Order '.$orderRef,
    'greeting' => email_first_name($name),
    'blocks' => [
      eui_p('We did not receive a transfer for order <b>'.esc($orderRef).'</b>'.($deadline !== '' ? ' by '.esc($deadline) : ' in time').', so the reservation ended. Nothing is owed.'),
      eui_p('If you already sent the money, reply to this email with your bank receipt and we will sort it out.'),
      eui_p('To order again, add the products to your bag and check out.'),
    ],
    'cta' => ['label'=>'Shop again', 'url'=>app_url().'/m/shop.php'],
    'signoff' => true,
  ]);
  return (bool)mail_enqueue((string)$order['email'], $name, 'order_reserved', 'Your reserved Upward order '.$orderRef.' was released', $html, 'bt-expired:'.$orderRef);
}

/* The account, amount and reference block shown on the thank-you, order and proof pages.
   $info is bank_transfer_instructions(). $showProofLink adds the upload button. */
function bank_transfer_instructions_html(array $info, bool $showProofLink = true): string {
  if (empty($info['available'])) return '';
  if (!$info['open']) {
    $closed = ['paid'=>'Your bank transfer was received and the order is paid.', 'expired'=>'This reservation was released because no transfer arrived in time. Nothing was charged.', 'cancelled'=>'This reservation was canceled. Nothing was charged.'];
    return '<div class="ord-panel bt-panel"><p style="margin:0">'.esc($closed[$info['status']] ?? 'This reservation is closed.').'</p></div>';
  }
  $rows = [['Bank', $info['bank_name']], ['Account name', $info['account_name']], ['Account number', $info['account_number']]];
  if ($info['bank_code'] !== '') $rows[] = ['Bank code', $info['bank_code']];
  $rows[] = ['Amount to transfer', $info['amount_display']];
  $rows[] = ['Payment reference', $info['payment_reference']];
  $html = '<div class="ord-panel bt-panel" style="border:2px solid var(--forest);border-radius:16px;padding:22px;margin:0 0 18px;background:var(--paper)">'
    .'<h3 style="font-family:var(--font);margin:0 0 .4rem">Pay by bank transfer</h3>';
  if ($info['status'] === 'proof_submitted') {
    $html .= '<p style="margin:0 0 .8rem;color:var(--forest)"><b>We have your proof of payment.</b> We are checking it with the bank and will email you when the order is confirmed.</p>';
  } else {
    $html .= '<p style="margin:0 0 .8rem;color:var(--muted)">Transfer the exact amount to the account below and write the payment reference in the transfer narration. Pay by <b>'.esc((string)($info['deadline'] ?? bank_transfer_deadline_text((int)$info['hold_expires_ts']))).'</b>; after that the reservation is released.</p>';
  }
  $html .= '<table style="width:100%;border-collapse:collapse;margin:0 0 .8rem">';
  foreach ($rows as [$label, $value]) {
    $html .= '<tr><td style="padding:.45rem 0;border-bottom:1px solid var(--line);color:var(--muted)">'.esc($label).'</td><td style="padding:.45rem 0;border-bottom:1px solid var(--line);text-align:right;font-weight:700;color:var(--ink)">'.esc($value).'</td></tr>';
  }
  $html .= '</table>';
  if ((float)$info['earnings_applied'] > 0) $html .= '<p style="margin:0 0 .6rem;font-size:.9rem;color:var(--forest)">'.esc(money_in((float)$info['earnings_applied'], (string)$info['currency'])).' of this order is paid from your earnings balance.</p>';
  if ($info['instructions'] !== '') $html .= '<p style="margin:0 0 .8rem;font-size:.9rem">'.nl2br(esc($info['instructions'])).'</p>';
  if ($showProofLink && $info['status'] === 'awaiting_payment') {
    $url = $info['proof_url'] !== '' ? $info['proof_url'] : '/m/payment-proof.php';
    $html .= '<a class="btn btn-teal" href="'.esc($url).'">I have paid &mdash; upload proof</a>';
  }
  return $html.'</div>';
}
