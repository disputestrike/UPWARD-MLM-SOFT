<?php
/*
 * Approved-partner commission ledger.
 *
 * New commerce never writes the inherited MLM wallet or genealogy ledgers.
 * Every earning and reversal is an immutable, uniquely referenced event in
 * m_partner_ledger. m_partner_balances is only a transactionally maintained
 * projection of those events.
 */
require_once __DIR__.'/lib.php';
require_once __DIR__.'/partners.php';

function commission_rate(){
  return partner_program_enabled() ? partner_commission_rate() : 0.0;
}

function commission_db(){
  return db();
}

function commission_user_type($id){
  return partner_user_type($id);
}

function commission_currency(){
  $currency = strtoupper(trim((string)(getenv('PAYMENT_CURRENCY') ?: 'USD')));
  return preg_match('/^[A-Z]{3}$/', $currency) ? $currency : 'USD';
}

function partner_payout_min(){
  $raw = trim((string)(getenv('PAYOUT_MIN') ?: ''));
  if ($raw === '' || !is_numeric($raw)) return 0.0;
  $amount = round((float)$raw, 2);
  return $amount > 0 ? $amount : 0.0;
}

function commission_entry_ref($eventType, $orderRef, $partnerRef){
  $kind = $eventType === 'commission_reversed' ? 'reverse' : 'earn';
  return 'pl_'.$kind.'_'.substr(hash('sha256', $orderRef.'|'.$partnerRef), 0, 48);
}

/* Resolve a currently approved partner. A legacy sponsor relationship grants
 * no entitlement and is never used as an identity or balance source. */
function commission_referrer($order){
  if (!partner_program_enabled()) return ['','','',0];
  $buyer = trim((string)($order['buyer_id'] ?? $order['user_id'] ?? ''));
  $candidate = trim((string)($order['referrer_id'] ?? ''));
  if ($candidate === '') $candidate = trim((string)($_SESSION['mref'] ?? ''));
  $profile = partner_profile_for_candidate($candidate);
  if (!$profile) return ['','','',0];
  if ($buyer !== '' && strcasecmp((string)$profile['user_id'], $buyer) === 0) return ['','','',0];
  return [
    (string)$profile['user_id'],
    trim((string)$profile['partner_type']) ?: 'affiliate',
    (string)$profile['partner_ref'],
    (int)$profile['id'],
  ];
}

function commission_lock_approved_profile($db, $commission){
  $profileId = (int)($commission['partner_profile_id'] ?? 0);
  $partnerRef = trim((string)($commission['partner_ref'] ?? ''));
  if ($profileId <= 0 || $partnerRef === '') return null;
  $terms = partner_terms_version();
  $disclosure = partner_disclosure_version();
  $stmt = mysqli_prepare($db, "SELECT id,partner_ref,user_id,partner_type
    FROM m_partner_profiles
    WHERE id=? AND partner_ref=?
      AND status='approved'
      AND terms_version=? AND disclosure_version=?
      AND terms_accepted_at IS NOT NULL
      AND disclosure_accepted_at IS NOT NULL
      AND approved_at IS NOT NULL
      AND suspended_at IS NULL
    LIMIT 1 FOR UPDATE");
  if (!$stmt) return null;
  mysqli_stmt_bind_param($stmt, 'isss', $profileId, $partnerRef, $terms, $disclosure);
  if (!mysqli_stmt_execute($stmt)) return null;
  return mysqli_fetch_assoc(mysqli_stmt_get_result($stmt)) ?: null;
}

function commission_balance_row($profileId){
  $db = commission_db();
  $profileId = (int)$profileId;
  if (!$db || $profileId <= 0) return null;
  $stmt = mysqli_prepare($db, "SELECT partner_profile_id,partner_ref,available,reserved,lifetime_earned,lifetime_reversed,lifetime_paid
    FROM m_partner_balances WHERE partner_profile_id=? LIMIT 1");
  if (!$stmt) return null;
  mysqli_stmt_bind_param($stmt, 'i', $profileId);
  if (!mysqli_stmt_execute($stmt)) return null;
  return mysqli_fetch_assoc(mysqli_stmt_get_result($stmt)) ?: null;
}

/* Record the commission calculation for an order. Payment capture performs the
 * separate, atomic transition from pending to earned. */
function commission_record($order, $paid=false){
  if (!partner_program_enabled() || commission_rate() <= 0) return null;
  $db = commission_db();
  if (!$db) return null;
  try {
    $orderRef = trim((string)($order['ref'] ?? $order['order_ref'] ?? ''));
    if ($orderRef === '') return null;

    $stmt = mysqli_prepare($db, "SELECT * FROM m_commissions WHERE order_ref=? LIMIT 1");
    mysqli_stmt_bind_param($stmt, 's', $orderRef);
    if (!mysqli_stmt_execute($stmt)) return null;
    $existing = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    if ($existing) {
      if ($paid && $existing['status'] === 'pending') return commission_capture($orderRef);
      return $existing;
    }

    $buyer = trim((string)($order['buyer_id'] ?? $order['user_id'] ?? ''));
    $email = strtolower(trim((string)($order['buyer_email'] ?? $order['email'] ?? '')));
    $base = round((float)($order['base'] ?? $order['subtotal'] ?? $order['total'] ?? 0), 2);
    [$referrerId, $referrerType, $partnerRef, $profileId] = commission_referrer($order);
    $rate = commission_rate();
    $amount = $referrerId !== '' ? round($base * $rate, 2) : 0.0;
    $status = $referrerId === '' ? 'none' : 'pending';
    $terms = partner_terms_version();
    $currency = commission_currency();

    $stmt = mysqli_prepare($db, "INSERT INTO m_commissions
      (partner_profile_id,order_ref,buyer_id,buyer_email,referrer_id,referrer_type,
       partner_ref,terms_version,base,rate,amount,currency,status)
      VALUES (NULLIF(?,0),?,?,?,?,?,?,?,?,?,?,?,?)");
    if (!$stmt) return null;
    mysqli_stmt_bind_param(
      $stmt,
      'isssssssdddss',
      $profileId,
      $orderRef,
      $buyer,
      $email,
      $referrerId,
      $referrerType,
      $partnerRef,
      $terms,
      $base,
      $rate,
      $amount,
      $currency,
      $status
    );
    if (!mysqli_stmt_execute($stmt)) {
      $retry = mysqli_prepare($db, "SELECT * FROM m_commissions WHERE order_ref=? LIMIT 1");
      mysqli_stmt_bind_param($retry, 's', $orderRef);
      if (!mysqli_stmt_execute($retry)) return null;
      $row = mysqli_fetch_assoc(mysqli_stmt_get_result($retry));
      if ($paid && $row && $row['status'] === 'pending') return commission_capture($orderRef);
      return $row ?: null;
    }

    if ($paid && $status === 'pending') return commission_capture($orderRef);
    $stmt = mysqli_prepare($db, "SELECT * FROM m_commissions WHERE order_ref=? LIMIT 1");
    mysqli_stmt_bind_param($stmt, 's', $orderRef);
    mysqli_stmt_execute($stmt);
    return mysqli_fetch_assoc(mysqli_stmt_get_result($stmt)) ?: null;
  } catch (Throwable $error) {
    return null;
  }
}

/* Atomically earn a pending commission. The immutable ledger insert, balance
 * projection, and commission state transition commit or roll back together. */
function commission_capture($orderRef){
  if (!partner_program_enabled()) return null;
  $db = commission_db();
  $orderRef = trim((string)$orderRef);
  if (!$db || $orderRef === '' || !mysqli_begin_transaction($db)) return null;
  try {
    $stmt = mysqli_prepare($db, "SELECT * FROM m_commissions WHERE order_ref=? LIMIT 1 FOR UPDATE");
    mysqli_stmt_bind_param($stmt, 's', $orderRef);
    if (!mysqli_stmt_execute($stmt)) throw new RuntimeException('commission_lock_failed');
    $commission = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    if (!$commission || $commission['status'] !== 'pending') {
      mysqli_commit($db);
      return $commission ?: null;
    }
    $profile = commission_lock_approved_profile($db, $commission);
    if (!$profile || !hash_equals((string)$commission['terms_version'], partner_terms_version())) {
      mysqli_commit($db);
      return $commission;
    }
    if ((string)$commission['buyer_id'] !== '' &&
        strcasecmp((string)$commission['buyer_id'], (string)$profile['user_id']) === 0) {
      throw new RuntimeException('self_referral_blocked');
    }
    $amount = round((float)$commission['amount'], 2);
    if ($amount <= 0) throw new RuntimeException('invalid_commission_amount');
    $profileId = (int)$profile['id'];
    $partnerRef = (string)$profile['partner_ref'];
    $currency = strtoupper((string)$commission['currency']);
    $entryRef = commission_entry_ref('commission_earned', $orderRef, $partnerRef);

    $ledger = mysqli_prepare($db, "INSERT INTO m_partner_ledger
      (entry_ref,partner_profile_id,partner_ref,order_ref,event_type,amount,
       available_delta,reserved_delta,liability_delta,currency,occurred_at)
      VALUES (?,?,?,?,'commission_earned',?,?,0,?,?,NOW())");
    if (!$ledger) throw new RuntimeException('ledger_prepare_failed');
    mysqli_stmt_bind_param($ledger, 'sissddds', $entryRef, $profileId, $partnerRef, $orderRef, $amount, $amount, $amount, $currency);
    if (!mysqli_stmt_execute($ledger)) throw new RuntimeException('ledger_insert_failed');

    $balance = mysqli_prepare($db, "INSERT INTO m_partner_balances
      (partner_profile_id,partner_ref,available,reserved,lifetime_earned,lifetime_reversed)
      VALUES (?,?,?,0,?,0)
      ON DUPLICATE KEY UPDATE
        partner_ref=VALUES(partner_ref),
        available=available+VALUES(available),
        lifetime_earned=lifetime_earned+VALUES(lifetime_earned)");
    if (!$balance) throw new RuntimeException('balance_prepare_failed');
    mysqli_stmt_bind_param($balance, 'isdd', $profileId, $partnerRef, $amount, $amount);
    if (!mysqli_stmt_execute($balance)) throw new RuntimeException('balance_update_failed');

    $update = mysqli_prepare($db, "UPDATE m_commissions
      SET status='earned',ledger_entry_ref=?,paid_at=NOW()
      WHERE id=? AND status='pending'");
    if (!$update) throw new RuntimeException('commission_update_prepare_failed');
    $commissionId = (int)$commission['id'];
    mysqli_stmt_bind_param($update, 'si', $entryRef, $commissionId);
    if (!mysqli_stmt_execute($update) || mysqli_stmt_affected_rows($update) !== 1) {
      throw new RuntimeException('commission_update_failed');
    }
    if (!mysqli_commit($db)) throw new RuntimeException('commission_commit_failed');
    $commission['status'] = 'earned';
    $commission['ledger_entry_ref'] = $entryRef;
    return $commission;
  } catch (Throwable $error) {
    @mysqli_rollback($db);
    return null;
  }
}

/* Reverse a pending or earned commission. Reversals remain available after the
 * acquisition program is paused because refunds must always unwind liability. */
function commission_reverse($orderRef){
  $db = commission_db();
  $orderRef = trim((string)$orderRef);
  if (!$db || $orderRef === '' || !mysqli_begin_transaction($db)) return null;
  try {
    $stmt = mysqli_prepare($db, "SELECT * FROM m_commissions WHERE order_ref=? LIMIT 1 FOR UPDATE");
    mysqli_stmt_bind_param($stmt, 's', $orderRef);
    if (!mysqli_stmt_execute($stmt)) throw new RuntimeException('commission_lock_failed');
    $commission = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    if (!$commission) {
      mysqli_commit($db);
      return null;
    }
    if ($commission['status'] === 'pending') {
      $update = mysqli_prepare($db, "UPDATE m_commissions
        SET status='reversed',reversed_at=NOW() WHERE id=? AND status='pending'");
      $commissionId = (int)$commission['id'];
      mysqli_stmt_bind_param($update, 'i', $commissionId);
      if (!mysqli_stmt_execute($update) || mysqli_stmt_affected_rows($update) !== 1) {
        throw new RuntimeException('pending_reverse_failed');
      }
      if (!mysqli_commit($db)) throw new RuntimeException('reverse_commit_failed');
      $commission['status'] = 'reversed';
      return $commission;
    }
    if ($commission['status'] !== 'earned') {
      mysqli_commit($db);
      return $commission;
    }

    $profileId = (int)($commission['partner_profile_id'] ?? 0);
    $partnerRef = trim((string)($commission['partner_ref'] ?? ''));
    $amount = round((float)$commission['amount'], 2);
    if ($profileId <= 0 || $partnerRef === '' || $amount <= 0) {
      throw new RuntimeException('invalid_reverse_source');
    }
    $currency = strtoupper((string)$commission['currency']);
    $entryRef = commission_entry_ref('commission_reversed', $orderRef, $partnerRef);
    $related = (string)$commission['ledger_entry_ref'];
    $ledger = mysqli_prepare($db, "INSERT INTO m_partner_ledger
      (entry_ref,partner_profile_id,partner_ref,order_ref,event_type,amount,
       available_delta,reserved_delta,liability_delta,currency,related_entry_ref,occurred_at)
      VALUES (?,?,?,?,'commission_reversed',?,?,0,?,?,?,NOW())");
    if (!$ledger) throw new RuntimeException('reverse_ledger_prepare_failed');
    $negative = -$amount;
    mysqli_stmt_bind_param($ledger, 'sissdddss', $entryRef, $profileId, $partnerRef, $orderRef, $amount, $negative, $negative, $currency, $related);
    if (!mysqli_stmt_execute($ledger)) throw new RuntimeException('reverse_ledger_insert_failed');

    $balance = mysqli_prepare($db, "INSERT INTO m_partner_balances
      (partner_profile_id,partner_ref,available,reserved,lifetime_earned,lifetime_reversed)
      VALUES (?,?,?,0,0,?)
      ON DUPLICATE KEY UPDATE
        partner_ref=VALUES(partner_ref),
        available=available+VALUES(available),
        lifetime_reversed=lifetime_reversed+VALUES(lifetime_reversed)");
    if (!$balance) throw new RuntimeException('reverse_balance_prepare_failed');
    mysqli_stmt_bind_param($balance, 'isdd', $profileId, $partnerRef, $negative, $amount);
    if (!mysqli_stmt_execute($balance)) throw new RuntimeException('reverse_balance_update_failed');

    $update = mysqli_prepare($db, "UPDATE m_commissions
      SET status='reversed',reversal_entry_ref=?,reversed_at=NOW()
      WHERE id=? AND status='earned'");
    if (!$update) throw new RuntimeException('reverse_update_prepare_failed');
    $commissionId = (int)$commission['id'];
    mysqli_stmt_bind_param($update, 'si', $entryRef, $commissionId);
    if (!mysqli_stmt_execute($update) || mysqli_stmt_affected_rows($update) !== 1) {
      throw new RuntimeException('reverse_update_failed');
    }
    if (!mysqli_commit($db)) throw new RuntimeException('reverse_commit_failed');
    $commission['status'] = 'reversed';
    $commission['reversal_entry_ref'] = $entryRef;
    return $commission;
  } catch (Throwable $error) {
    @mysqli_rollback($db);
    return null;
  }
}

/* Where referral cash may be sent (security review 2026-12-03): the account's own email, or another PayPal address only
   once its owner has opened our verification link for it (customer_email_verified() in inc/auth.php). An address that
   was only typed into the form is refused, so a session someone else is using cannot send the balance to a stranger.
   An address that is the sign-in email of another account is refused even when verified: anyone can open an account,
   verify its email and then name it here, so only addresses that belong to no account can be added this way. */
function partner_payout_destination_ok($accountEmail, $paypalEmail): bool {
  $accountEmail = strtolower(trim((string)$accountEmail));
  $paypalEmail = strtolower(trim((string)$paypalEmail));
  if (!filter_var($paypalEmail, FILTER_VALIDATE_EMAIL)) return false;
  if ($accountEmail !== '' && hash_equals($accountEmail, $paypalEmail)) return true;
  $db = commission_db();
  if (!$db) return false;
  /* a database without the accounts table has no other account to collide with; any other lookup failure refuses */
  $hasAccounts = mysqli_query($db, "SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='guest_registration' LIMIT 1");
  if (!$hasAccounts) return false;
  if (mysqli_fetch_row($hasAccounts)) {
    $other = mysqli_prepare($db, 'SELECT 1 FROM guest_registration WHERE email=? LIMIT 1');
    if (!$other) return false;
    mysqli_stmt_bind_param($other, 's', $paypalEmail);
    if (!mysqli_stmt_execute($other)) return false;
    if (mysqli_fetch_row(mysqli_stmt_get_result($other))) return false;
  }
  require_once __DIR__.'/auth.php';
  return customer_email_verified($paypalEmail);
}

/* Every cash-out request is told to the account's own email, whatever PayPal address it names, so its owner hears about
   a request they did not make while two operators still have to approve it. Queued after the request is saved; a mail
   problem never undoes the request. */
function partner_payout_request_notice($accountEmail, $requestRef, $amount, $currency, $paypalEmail): bool {
  try {
    require_once __DIR__.'/mailer.php';
    $to = email_normalize($accountEmail);
    if ($to === '' || (string)$requestRef === '') return false;
    $shown = function_exists('money_in') ? money_in((float)$amount, (string)$currency) : ($currency === 'USD' ? money($amount) : $currency.' '.number_format((float)$amount, 2));
    $support = function_exists('company_setting') ? trim((string)company_setting('support_email')) : '';
    /* a referral cash-out (m/payout.php): it has no status emails of its own, so the email points to the cash-outs page
       instead of promising updates */
    $html = email_render([
      'heading' => 'Cash-out request received',
      'preheader' => 'Reference '.$requestRef.'. Two people on our team check it before it is sent.',
      'greeting' => '',
      'blocks' => [
        eui_p('We received your request to cash out <b>'.esc($shown).'</b> from your Upward referral balance to the PayPal account <b>'.esc((string)$paypalEmail).'</b>. Your reference is '.email_mono((string)$requestRef, false).'.'),
        eui_p('If you made this request, there is nothing to do. Two people on our team check every cash-out before it is sent, and you can follow it on your cash-outs page.'),
        eui_p('If you did not make it, change your password now and '.($support !== '' ? 'write to '.esc($support) : 'reply to this email').' before it is paid.'),
      ],
      'cta' => ['label' => 'Open your cash-outs', 'url' => app_url().'/m/payout.php'],
      'signoff' => true,
    ]);
    return (bool)mail_enqueue($to, '', 'payout', 'We received your cash-out request', $html, 'payout-request:'.$requestRef);
  } catch (Throwable $error) {
    error_log('payout request notice failed: '.$error->getMessage());
    return false;
  }
}

function partner_payout_request($userId, $email, $paypalEmail, $amount){
  $profile = partner_profile_for_user($userId);
  $db = commission_db();
  $amount = round((float)$amount, 2);
  $paypalEmail = strtolower(trim((string)$paypalEmail));
  if (!$profile || !$db || $amount <= 0 || !filter_var($paypalEmail, FILTER_VALIDATE_EMAIL)) return null;
  if (!partner_payout_destination_ok((string)$email, $paypalEmail)) return null;
  if (!mysqli_begin_transaction($db)) return null;
  try {
    $profileId = (int)$profile['id'];
    $partnerRef = (string)$profile['partner_ref'];
    $balanceStmt = mysqli_prepare($db, "SELECT available,reserved FROM m_partner_balances
      WHERE partner_profile_id=? LIMIT 1 FOR UPDATE");
    mysqli_stmt_bind_param($balanceStmt, 'i', $profileId);
    if (!mysqli_stmt_execute($balanceStmt)) throw new RuntimeException('payout_balance_lock_failed');
    $balance = mysqli_fetch_assoc(mysqli_stmt_get_result($balanceStmt));
    if (!$balance || (float)$balance['available'] + 0.001 < $amount) {
      throw new RuntimeException('payout_balance_insufficient');
    }
    $requestRef = 'po_'.bin2hex(random_bytes(20));
    $requester = 'partner:'.$profileId;
    $currency = commission_currency();
    $request = mysqli_prepare($db, "INSERT INTO m_payout_requests
      (partner_profile_id,request_ref,user_id,email,paypal_email,amount,currency,status,requested_by,created_at)
      VALUES (?,?,?,?,?,?,?,'requested',?,NOW())");
    if (!$request) throw new RuntimeException('payout_request_prepare_failed');
    $userId = (string)$userId;
    $email = strtolower(trim((string)$email));
    mysqli_stmt_bind_param($request, 'issssdss', $profileId, $requestRef, $userId, $email, $paypalEmail, $amount, $currency, $requester);
    if (!mysqli_stmt_execute($request)) throw new RuntimeException('payout_request_insert_failed');
    $requestId = (int)mysqli_insert_id($db);

    $entryRef = 'pl_reserve_'.substr(hash('sha256', $requestRef), 0, 48);
    $availableDelta = -$amount;
    $reservedDelta = $amount;
    $ledger = mysqli_prepare($db, "INSERT INTO m_partner_ledger
      (entry_ref,partner_profile_id,partner_ref,event_type,amount,available_delta,
       reserved_delta,liability_delta,currency,related_entry_ref,occurred_at)
      VALUES (?,?,?,'payout_reserved',?,?,?,0,?,?,NOW())");
    if (!$ledger) throw new RuntimeException('payout_ledger_prepare_failed');
    mysqli_stmt_bind_param($ledger, 'sisdddss', $entryRef, $profileId, $partnerRef, $amount, $availableDelta, $reservedDelta, $currency, $requestRef);
    if (!mysqli_stmt_execute($ledger)) throw new RuntimeException('payout_ledger_insert_failed');

    $update = mysqli_prepare($db, "UPDATE m_partner_balances
      SET available=available-?,reserved=reserved+?
      WHERE partner_profile_id=? AND available>=?");
    if (!$update) throw new RuntimeException('payout_balance_prepare_failed');
    mysqli_stmt_bind_param($update, 'ddid', $amount, $amount, $profileId, $amount);
    if (!mysqli_stmt_execute($update) || mysqli_stmt_affected_rows($update) !== 1) {
      throw new RuntimeException('payout_balance_update_failed');
    }
    if (!mysqli_commit($db)) throw new RuntimeException('payout_request_commit_failed');
    partner_payout_request_notice($email, $requestRef, $amount, $currency, $paypalEmail);
    return [
      'id'=>$requestId,
      'request_ref'=>$requestRef,
      'partner_profile_id'=>$profileId,
      'amount'=>$amount,
      'currency'=>$currency,
      'status'=>'requested',
    ];
  } catch (Throwable $error) {
    @mysqli_rollback($db);
    return null;
  }
}

/* Customer requests reserve funds atomically. A named finance/admin operator
 * approves; a different named finance/admin operator records provider payment.
 * Rejecting at either open stage releases the reservation. */
function partner_payout_decide($requestId, $operatorId, $decision, $note='', $providerRef=''){
  $db = commission_db();
  $requestId = (int)$requestId;
  $operatorId = trim((string)$operatorId);
  $decision = strtolower(trim((string)$decision));
  $note = trim((string)$note);
  $providerRef = trim((string)$providerRef);
  if (!$db || $requestId <= 0 || $operatorId === '' || !in_array($decision, ['approve','reject','paid'], true)) return null;
  if (!mysqli_begin_transaction($db)) return null;
  try {
    $stmt = mysqli_prepare($db, "SELECT * FROM m_payout_requests WHERE id=? LIMIT 1 FOR UPDATE");
    mysqli_stmt_bind_param($stmt, 'i', $requestId);
    if (!mysqli_stmt_execute($stmt)) throw new RuntimeException('payout_lock_failed');
    $request = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    if (!$request) throw new RuntimeException('payout_missing');
    if (!in_array($request['status'], ['requested','approved'], true)) {
      mysqli_commit($db);
      return $request;
    }
    $profileId = (int)$request['partner_profile_id'];
    $amount = round((float)$request['amount'], 2);
    $currency = strtoupper((string)$request['currency']);
    $profileStmt = mysqli_prepare($db, "SELECT partner_ref FROM m_partner_profiles WHERE id=? LIMIT 1 FOR UPDATE");
    mysqli_stmt_bind_param($profileStmt, 'i', $profileId);
    if (!mysqli_stmt_execute($profileStmt)) throw new RuntimeException('payout_profile_lock_failed');
    $profile = mysqli_fetch_assoc(mysqli_stmt_get_result($profileStmt));
    if (!$profile || $amount <= 0) throw new RuntimeException('payout_profile_invalid');
    $partnerRef = (string)$profile['partner_ref'];

    if ($decision === 'approve') {
      if ($request['status'] !== 'requested') throw new RuntimeException('payout_not_requestable');
      $update = mysqli_prepare($db, "UPDATE m_payout_requests
        SET status='approved',approved_by=?,decision_note=?,approved_at=NOW()
        WHERE id=? AND status='requested'");
      mysqli_stmt_bind_param($update, 'ssi', $operatorId, $note, $requestId);
      if (!mysqli_stmt_execute($update) || mysqli_stmt_affected_rows($update) !== 1) {
        throw new RuntimeException('payout_approval_failed');
      }
      if (!mysqli_commit($db)) throw new RuntimeException('payout_approval_commit_failed');
      $request['status'] = 'approved';
      $request['approved_by'] = $operatorId;
      return $request;
    }

    if ($decision === 'paid') {
      if ($request['status'] !== 'approved') throw new RuntimeException('payout_not_approved');
      if ((string)$request['approved_by'] === '' || hash_equals((string)$request['approved_by'], $operatorId)) {
        throw new RuntimeException('payout_maker_checker_blocked');
      }
      if (strlen($providerRef) < 6 || strlen($providerRef) > 120) {
        throw new RuntimeException('payout_provider_reference_required');
      }
      $entryRef = 'pl_paid_'.substr(hash('sha256', (string)$request['request_ref']), 0, 48);
      $reservedDelta = -$amount;
      $liabilityDelta = -$amount;
      $ledger = mysqli_prepare($db, "INSERT INTO m_partner_ledger
        (entry_ref,partner_profile_id,partner_ref,event_type,amount,available_delta,
         reserved_delta,liability_delta,currency,related_entry_ref,operator_id,occurred_at)
        VALUES (?,?,?,'payout_paid',?,0,?,?,?,?,?,NOW())");
      mysqli_stmt_bind_param($ledger, 'sisdddsss', $entryRef, $profileId, $partnerRef, $amount, $reservedDelta, $liabilityDelta, $currency, $request['request_ref'], $operatorId);
      if (!mysqli_stmt_execute($ledger)) throw new RuntimeException('payout_paid_ledger_failed');
      $balance = mysqli_prepare($db, "UPDATE m_partner_balances
        SET reserved=reserved-?,lifetime_paid=lifetime_paid+?
        WHERE partner_profile_id=? AND reserved>=?");
      mysqli_stmt_bind_param($balance, 'ddid', $amount, $amount, $profileId, $amount);
      if (!mysqli_stmt_execute($balance) || mysqli_stmt_affected_rows($balance) !== 1) {
        throw new RuntimeException('payout_paid_balance_failed');
      }
      $update = mysqli_prepare($db, "UPDATE m_payout_requests
        SET status='paid',paid_by=?,provider_ref=?,decision_note=?,paid_at=NOW()
        WHERE id=? AND status='approved'");
      mysqli_stmt_bind_param($update, 'sssi', $operatorId, $providerRef, $note, $requestId);
      if (!mysqli_stmt_execute($update) || mysqli_stmt_affected_rows($update) !== 1) {
        throw new RuntimeException('payout_paid_update_failed');
      }
      if (!mysqli_commit($db)) throw new RuntimeException('payout_paid_commit_failed');
      $request['status'] = 'paid';
      $request['provider_ref'] = $providerRef;
      return $request;
    }

    if ($note === '' || strlen($note) > 500) throw new RuntimeException('payout_rejection_note_required');
    $entryRef = 'pl_release_'.substr(hash('sha256', (string)$request['request_ref']), 0, 48);
    $availableDelta = $amount;
    $reservedDelta = -$amount;
    $ledger = mysqli_prepare($db, "INSERT INTO m_partner_ledger
      (entry_ref,partner_profile_id,partner_ref,event_type,amount,available_delta,
       reserved_delta,liability_delta,currency,related_entry_ref,operator_id,occurred_at)
      VALUES (?,?,?,'payout_released',?,?,?,0,?,?,?,NOW())");
    mysqli_stmt_bind_param($ledger, 'sisdddsss', $entryRef, $profileId, $partnerRef, $amount, $availableDelta, $reservedDelta, $currency, $request['request_ref'], $operatorId);
    if (!mysqli_stmt_execute($ledger)) throw new RuntimeException('payout_release_ledger_failed');
    $balance = mysqli_prepare($db, "UPDATE m_partner_balances
      SET available=available+?,reserved=reserved-?
      WHERE partner_profile_id=? AND reserved>=?");
    mysqli_stmt_bind_param($balance, 'ddid', $amount, $amount, $profileId, $amount);
    if (!mysqli_stmt_execute($balance) || mysqli_stmt_affected_rows($balance) !== 1) {
      throw new RuntimeException('payout_release_balance_failed');
    }
    $update = mysqli_prepare($db, "UPDATE m_payout_requests
      SET status='rejected',rejected_by=?,decision_note=?,rejected_at=NOW()
      WHERE id=? AND status IN ('requested','approved')");
    mysqli_stmt_bind_param($update, 'ssi', $operatorId, $note, $requestId);
    if (!mysqli_stmt_execute($update) || mysqli_stmt_affected_rows($update) !== 1) {
      throw new RuntimeException('payout_reject_update_failed');
    }
    if (!mysqli_commit($db)) throw new RuntimeException('payout_reject_commit_failed');
    $request['status'] = 'rejected';
    return $request;
  } catch (Throwable $error) {
    @mysqli_rollback($db);
    return null;
  }
}

function commission_customer_stats($userId, $email=''){
  $out = [
    'referred'=>0,
    'earned'=>0.0,
    'pending'=>0.0,
    'wallet'=>0.0,
    'available'=>0.0,
    'reserved'=>0.0,
    'lifetime_earned'=>0.0,
    'lifetime_reversed'=>0.0,
    'lifetime_paid'=>0.0,
  ];
  $profile = partner_profile_for_user($userId);
  if (!$profile) return $out;
  $db = commission_db();
  if (!$db) return $out;
  $profileId = (int)$profile['id'];
  $stmt = mysqli_prepare($db, "SELECT status,COUNT(*) entries,COALESCE(SUM(amount),0) amount
    FROM m_commissions WHERE partner_profile_id=? GROUP BY status");
  if ($stmt) {
    mysqli_stmt_bind_param($stmt, 'i', $profileId);
    if (mysqli_stmt_execute($stmt)) {
      $result = mysqli_stmt_get_result($stmt);
      while ($row = mysqli_fetch_assoc($result)) {
        if ($row['status'] === 'earned') {
          $out['earned'] = (float)$row['amount'];
          $out['referred'] = (int)$row['entries'];
        } elseif ($row['status'] === 'pending') {
          $out['pending'] = (float)$row['amount'];
        }
      }
    }
  }
  $balance = commission_balance_row($profileId);
  if ($balance) {
    $out['available'] = (float)$balance['available'];
    $out['reserved'] = (float)$balance['reserved'];
    $out['lifetime_earned'] = (float)$balance['lifetime_earned'];
    $out['lifetime_reversed'] = (float)$balance['lifetime_reversed'];
    $out['lifetime_paid'] = (float)($balance['lifetime_paid'] ?? 0);
    $out['wallet'] = $out['available'];
  }
  return $out;
}
