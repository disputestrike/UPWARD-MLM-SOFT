<?php
/* Maker-checker refund queue. One operator requests, a different one approves, and the
   execution (not by the requester) refunds through PayPal or Paystack, records a bank refund
   for bank-transfer and manually verified orders, and returns the earnings part of an order
   paid from a Brand Partner's balance. Every path reconciles order, stock and compensation. */
require_once __DIR__.'/inc.php';
admin_guard();
require_once __DIR__.'/../inc/payment_integrity.php';
require_once __DIR__.'/../inc/pay.php';
require_once __DIR__.'/../inc/payments.php';
require_once __DIR__.'/../inc/paystack.php';

$operatorId = admin_operator_id();
$canDecide = admin_role_allows(['finance','admin']);
if ($operatorId === '' || !$canDecide) {
  http_response_code(403);
  admin_head('Financial actions', 'financial-actions');
  admin_pagehead('Financial actions', 'Named finance or admin operator access is required.');
  echo '<div class="adm-panel"><p class="adm-empty">Shared or lower-privilege admin sessions cannot request or approve refunds.</p></div>';
  admin_foot();
  exit;
}

$db = db();
$msg = '';
$error = '';

function financial_action_ref(): string {
  return 'FA-'.strtoupper(bin2hex(random_bytes(10)));
}

function financial_action_order(mysqli $db, string $orderRef, bool $forUpdate=false): ?array {
  $sql = "SELECT id,ref,email,total,currency,amount_captured,amount_refunded,payment_status,payment_provider
          FROM m_orders WHERE ref=? LIMIT 1".($forUpdate ? ' FOR UPDATE' : '');
  $stmt = mysqli_prepare($db, $sql);
  if (!$stmt) return null;
  mysqli_stmt_bind_param($stmt, 's', $orderRef);
  if (!mysqli_stmt_execute($stmt)) return null;
  return mysqli_fetch_assoc(mysqli_stmt_get_result($stmt)) ?: null;
}

function financial_action_open_minor(mysqli $db, string $orderRef, int $excludeId=0): int {
  $sql = "SELECT COALESCE(SUM(requested_amount),0) amount
          FROM m_financial_actions
          WHERE order_ref=? AND action_type='refund_request'
            AND status IN ('requested','approved','executing','manual_review')";
  if ($excludeId > 0) $sql .= ' AND id<>?';
  $stmt = mysqli_prepare($db, $sql);
  if (!$stmt) return PHP_INT_MAX;
  if ($excludeId > 0) {
    mysqli_stmt_bind_param($stmt, 'si', $orderRef, $excludeId);
  } else {
    mysqli_stmt_bind_param($stmt, 's', $orderRef);
  }
  if (!mysqli_stmt_execute($stmt)) return PHP_INT_MAX;
  $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
  return payment_minor_units((string)($row['amount'] ?? '0')) ?? 0;
}

/* The payment provider of the order an action refunds ('' when unknown). */
/* The order a refund form is about: the order reference typed in for a new request, else the order of the action. */
function financial_action_scope_ref(mysqli $db): string {
  if ((string)($_POST['act'] ?? '') === 'request') return strtoupper(trim((string)($_POST['order_ref'] ?? '')));
  $actionId = (int)($_POST['action_id'] ?? 0);
  $stmt = mysqli_prepare($db, 'SELECT order_ref FROM m_financial_actions WHERE id=? LIMIT 1');
  if (!$stmt || $actionId <= 0) return '';
  mysqli_stmt_bind_param($stmt, 'i', $actionId);
  mysqli_stmt_execute($stmt);
  return (string)((mysqli_fetch_row(mysqli_stmt_get_result($stmt)) ?: [''])[0]);
}
function financial_action_provider(mysqli $db, int $actionId): string {
  if ($actionId <= 0) return '';
  $stmt = mysqli_prepare($db, 'SELECT o.payment_provider FROM m_financial_actions f JOIN m_orders o ON o.ref=f.order_ref WHERE f.id=? LIMIT 1');
  if (!$stmt) return '';
  mysqli_stmt_bind_param($stmt, 'i', $actionId);
  if (!mysqli_stmt_execute($stmt)) return '';
  return (string)(mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['payment_provider'] ?? '');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!csrf_ok($_POST['csrf'] ?? '')) {
    $error = 'Session expired. Please retry.';
  } elseif (!$db) {
    $error = 'Database unavailable.';
  } elseif (admin_country_limited() && !admin_order_in_scope($db, financial_action_scope_ref($db))) {
    /* a refund for an order outside this operator's countries is refused on the server, whatever the form sent */
    http_response_code(404);
    $error = 'Order not found.';
  } else {
    $action = (string)($_POST['act'] ?? '');
    if ($action === 'request') {
      $orderRef = strtoupper(trim((string)($_POST['order_ref'] ?? '')));
      $amountRaw = trim((string)($_POST['amount'] ?? ''));
      $reason = trim((string)($_POST['reason'] ?? ''));
      $amountMinor = payment_minor_units($amountRaw);
      if (!preg_match('/^[A-Z0-9-]{4,24}$/', $orderRef)) {
        $error = 'Enter a valid order reference.';
      } elseif ($amountMinor === null || $amountMinor <= 0) {
        $error = 'Refund amount must be greater than zero with no more than two decimals.';
      } elseif (strlen($reason) < 10 || strlen($reason) > 500) {
        $error = 'Reason must be between 10 and 500 characters.';
      } elseif (!mysqli_begin_transaction($db)) {
        $error = 'Could not start the request transaction.';
      } else {
        try {
          $order = financial_action_order($db, $orderRef, true);
          if (!$order) throw new RuntimeException('Order not found.');
          if (!in_array($order['payment_status'], ['captured','partially_refunded','disputed'], true)) {
            throw new RuntimeException('Only captured, partially refunded, or disputed orders are eligible.');
          }
          $capturedMinor = payment_minor_units((string)$order['amount_captured']);
          $refundedMinor = payment_minor_units((string)$order['amount_refunded']);
          if ($capturedMinor === null || $refundedMinor === null) {
            throw new RuntimeException('Order financial totals are invalid.');
          }
          [$financialValid] = financial_refund_request_validate(
            (string)$order['amount_captured'],
            (string)$order['amount_refunded'],
            number_format(financial_action_open_minor($db, $orderRef) / 100, 2, '.', ''),
            $amountRaw
          );
          if (!$financialValid) {
            throw new RuntimeException('Requested amount exceeds the unrefunded, unreserved capture balance.');
          }
          $amount = $amountMinor / 100;
          $currency = strtoupper((string)$order['currency']);
          $actionRef = financial_action_ref();
          $stmt = mysqli_prepare($db, "INSERT INTO m_financial_actions
            (action_ref,order_ref,action_type,requested_amount,currency,reason,status,requested_by)
            VALUES (?,?,'refund_request',?,?,?,'requested',?)");
          mysqli_stmt_bind_param($stmt, 'ssdsss', $actionRef, $orderRef, $amount, $currency, $reason, $operatorId);
          if (!mysqli_stmt_execute($stmt)) throw new RuntimeException('Could not record the request.');
          if (!mysqli_commit($db)) throw new RuntimeException('Could not commit the request.');
          $split = payment_refund_split($db, $order, number_format($amount, 2, '.', ''));
          $how = '';
          if ($split && $split['earnings_minor'] > 0) $how = ' '.money_in((float)$split['earnings'], $currency).' of it goes back to the Brand Partner earnings balance.';
          $msg = 'Refund request '.$actionRef.' recorded. A different finance/admin operator must approve it.'.$how;
        } catch (Throwable $e) {
          @mysqli_rollback($db);
          $error = $e->getMessage();
        }
      }
    } elseif (in_array($action, ['approve','reject'], true)) {
      $actionId = (int)($_POST['action_id'] ?? 0);
      $decisionNote = trim((string)($_POST['decision_note'] ?? ''));
      if ($actionId <= 0) {
        $error = 'Financial action not found.';
      } elseif ($action === 'reject' && (strlen($decisionNote) < 5 || strlen($decisionNote) > 500)) {
        $error = 'A rejection note between 5 and 500 characters is required.';
      } elseif (!mysqli_begin_transaction($db)) {
        $error = 'Could not start the decision transaction.';
      } else {
        try {
          $stmt = mysqli_prepare($db, 'SELECT * FROM m_financial_actions WHERE id=? LIMIT 1 FOR UPDATE');
          mysqli_stmt_bind_param($stmt, 'i', $actionId);
          if (!mysqli_stmt_execute($stmt)) throw new RuntimeException('Could not lock the action.');
          $financialAction = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
          if (!$financialAction || $financialAction['status'] !== 'requested') {
            throw new RuntimeException('Only a requested action can be decided.');
          }
          [$makerCheckerValid] = financial_maker_checker_validate(
            (string)$financialAction['requested_by'],
            $operatorId
          );
          if (!$makerCheckerValid) {
            throw new RuntimeException('Maker-checker blocked: the requester cannot decide the same action.');
          }

          if ($action === 'approve') {
            $order = financial_action_order($db, (string)$financialAction['order_ref'], true);
            if (!$order) throw new RuntimeException('Order not found.');
            if (!in_array($order['payment_status'], ['captured','partially_refunded','disputed'], true)) {
              throw new RuntimeException('The order is no longer eligible for a refund.');
            }
            $capturedMinor = payment_minor_units((string)$order['amount_captured']);
            $refundedMinor = payment_minor_units((string)$order['amount_refunded']);
            $requestedMinor = payment_minor_units((string)$financialAction['requested_amount']);
            $otherOpenMinor = financial_action_open_minor($db, (string)$order['ref'], $actionId);
            [$approvalValid] = financial_refund_request_validate(
              (string)$order['amount_captured'],
              (string)$order['amount_refunded'],
              number_format($otherOpenMinor / 100, 2, '.', ''),
              (string)$financialAction['requested_amount']
            );
            if ($capturedMinor === null || $refundedMinor === null || $requestedMinor === null || !$approvalValid) {
              throw new RuntimeException('Approval blocked because the available capture balance changed.');
            }
            $update = mysqli_prepare($db, "UPDATE m_financial_actions
              SET status='approved',approved_by=?,decision_note=?,approved_at=NOW()
              WHERE id=? AND status='requested'");
            mysqli_stmt_bind_param($update, 'ssi', $operatorId, $decisionNote, $actionId);
            if (!mysqli_stmt_execute($update) || mysqli_stmt_affected_rows($update) !== 1) {
              throw new RuntimeException('The approval was not recorded.');
            }
            $msg = 'Action approved. A finance/admin operator may now execute the idempotent provider refund.';
          } else {
            $update = mysqli_prepare($db, "UPDATE m_financial_actions
              SET status='rejected',rejected_by=?,decision_note=?,rejected_at=NOW()
              WHERE id=? AND status='requested'");
            mysqli_stmt_bind_param($update, 'ssi', $operatorId, $decisionNote, $actionId);
            if (!mysqli_stmt_execute($update) || mysqli_stmt_affected_rows($update) !== 1) {
              throw new RuntimeException('The rejection was not recorded.');
            }
            $msg = 'Action rejected. No money moved.';
          }
          if (!mysqli_commit($db)) throw new RuntimeException('Could not commit the decision.');
        } catch (Throwable $e) {
          @mysqli_rollback($db);
          $error = $e->getMessage();
        }
      }
    } elseif ($action === 'execute' && financial_action_provider($db, (int)($_POST['action_id'] ?? 0)) !== 'paypal') {
      /* Paystack, bank transfer, manually verified and earnings orders. */
      $result = payment_refund_execute_action($db, (int)($_POST['action_id'] ?? 0), $operatorId, (string)($_POST['manual_reference'] ?? ''));
      if (!empty($result['ok'])) $msg = (string)$result['message']; else $error = (string)$result['message'];
    } elseif ($action === 'execute') {
      $actionId = (int)($_POST['action_id'] ?? 0);
      $financialAction = null; $order = null;
      if ($actionId <= 0 || !paypal_ready()) {
        $error = 'PayPal credentials are required before execution.';
      } elseif (!mysqli_begin_transaction($db)) {
        $error = 'Could not start refund execution.';
      } else {
        try {
          $stmt = mysqli_prepare($db, "SELECT * FROM m_financial_actions WHERE id=? AND status='approved' LIMIT 1 FOR UPDATE");
          mysqli_stmt_bind_param($stmt, 'i', $actionId); mysqli_stmt_execute($stmt); $financialAction=mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
          if(!$financialAction) throw new RuntimeException('Only an approved action can be executed.');
          if(hash_equals((string)$financialAction['requested_by'],$operatorId)) throw new RuntimeException('Maker-checker blocked: the requester cannot execute the refund.');
          $order = financial_action_order($db,(string)$financialAction['order_ref'],true);
          if(!$order) throw new RuntimeException('Order not found.');
          $captureStmt=mysqli_prepare($db,'SELECT paypal_order_id,paypal_capture_id FROM m_orders WHERE ref=? LIMIT 1 FOR UPDATE');$captureStmt->bind_param('s',$financialAction['order_ref']);$captureStmt->execute();$capture=mysqli_fetch_assoc($captureStmt->get_result());
          if(!preg_match('/^[A-Za-z0-9_-]{8,80}$/',(string)($capture['paypal_capture_id']??''))) throw new RuntimeException('Order has no executable PayPal capture.');
          $financialAction['paypal_order_id']=$capture['paypal_order_id'];$financialAction['paypal_capture_id']=$capture['paypal_capture_id'];
          $claim=mysqli_prepare($db,"UPDATE m_financial_actions SET status='executing',executed_by=?,execution_attempts=execution_attempts+1,execution_error='',row_version=row_version+1 WHERE id=? AND status='approved'");$claim->bind_param('si',$operatorId,$actionId);$claim->execute();if($claim->affected_rows!==1)throw new RuntimeException('Refund execution was already claimed.');
          $db->commit();
        } catch(Throwable $e){@$db->rollback();$error=$e->getMessage();}
      }
      if($error===''&&$financialAction&&$order){
        [$providerOk,$providerResult]=paypal_refund_capture((string)$financialAction['paypal_capture_id'],(string)$financialAction['requested_amount'],(string)$financialAction['currency'],(string)$financialAction['action_ref']);
        if(!$providerOk){$detail=substr(is_string($providerResult)?$providerResult:'provider_refund_failed',0,500);$restore=mysqli_prepare($db,"UPDATE m_financial_actions SET status='approved',execution_error=?,row_version=row_version+1 WHERE id=? AND status='executing'");$restore->bind_param('si',$detail,$actionId);$restore->execute();$error='Provider refund failed safely: '.$detail;}
        elseif((string)($providerResult['status']??'')==='PENDING'){$providerRef=(string)$providerResult['id'];$pending=mysqli_prepare($db,"UPDATE m_financial_actions SET provider_ref=?,execution_error='provider_pending',row_version=row_version+1 WHERE id=? AND status='executing'");$pending->bind_param('si',$providerRef,$actionId);$pending->execute();$msg='PayPal accepted the refund and reports PENDING. The signed webhook will reconcile settlement.';}
        else{
          $providerRef=(string)$providerResult['id'];$resource=['id'=>$providerRef,'amount'=>['value'=>(string)$financialAction['requested_amount'],'currency_code'=>(string)$financialAction['currency']],'supplementary_data'=>['related_ids'=>['order_id'=>(string)$financialAction['paypal_order_id'],'capture_id'=>(string)$financialAction['paypal_capture_id']]]];
          $payloadHash=hash('sha256',(string)json_encode($providerResult,JSON_UNESCAPED_SLASHES));$result=payment_reconcile_refund('execute:'.(string)$financialAction['action_ref'],'PAYMENT.CAPTURE.REFUNDED',$resource,$payloadHash);
          if(in_array((string)($result['action']??''),['refund_full','refund_partial','duplicate'],true)){$done=mysqli_prepare($db,"UPDATE m_financial_actions SET status='executed',provider_ref=?,executed_at=NOW(),execution_error='',row_version=row_version+1 WHERE id=? AND status='executing'");$done->bind_param('si',$providerRef,$actionId);$done->execute();$msg='PayPal refund executed and reconciled into order, inventory, and compensation records.';}else{$review=mysqli_prepare($db,"UPDATE m_financial_actions SET status='manual_review',provider_ref=?,execution_error='provider_succeeded_reconciliation_failed',row_version=row_version+1 WHERE id=? AND status='executing'");$review->bind_param('si',$providerRef,$actionId);$review->execute();$error='PayPal moved money, but local reconciliation requires manual review. Do not retry.';}
        }
      }
    }
  }
}

$actions = [];
if ($db) {
  $query = mysqli_query($db, "SELECT f.*,o.email,o.amount_captured,o.amount_refunded,o.payment_status,o.payment_provider,o.provider_transaction_id
    FROM m_financial_actions f
    LEFT JOIN m_orders o ON o.ref=f.order_ref
    WHERE ".admin_order_scope_sql('f.order_ref')."
    ORDER BY FIELD(f.status,'requested','approved','executing','manual_review','rejected','executed'),f.id DESC
    LIMIT 250");
  if ($query) while ($row = mysqli_fetch_assoc($query)) $actions[] = $row;
}

admin_head('Financial actions', 'financial-actions');
admin_pagehead('Financial actions', 'Two-person refund control for every payment method: PayPal and Paystack refunds through the provider, bank refunds recorded with their reference, earnings returned to the Brand Partner balance. Every refund reconciles order, stock and compensation.');
if ($msg) echo '<div class="auth-alert adm-ok" style="margin-bottom:1rem">'.esc($msg).'</div>';
if ($error) echo '<div class="auth-alert" style="margin-bottom:1rem">'.esc($error).'</div>';
?>
<div class="adm-panel">
  <h2 class="adm-panel-h">Request a refund</h2>
  <form method="post" action="/m/admin/financial-actions.php" style="display:grid;grid-template-columns:1fr 160px 2fr auto;gap:.7rem;align-items:end">
    <input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>">
    <input type="hidden" name="act" value="request">
    <label class="field"><span>Order reference</span><input name="order_ref" maxlength="24" required></label>
    <label class="field"><span>Amount</span><input name="amount" inputmode="decimal" placeholder="0.00" required></label>
    <label class="field"><span>Reason</span><input name="reason" minlength="10" maxlength="500" required></label>
    <button class="btn btn-teal" type="submit">Request</button>
  </form>
</div>

<div class="adm-panel">
  <h2 class="adm-panel-h">Decision queue</h2>
  <table class="adm-table">
    <thead><tr><th>Action</th><th>Order</th><th>Status</th><th>Amount</th><th>Maker</th><th>Reason / decision</th><th>Checker action</th></tr></thead>
    <tbody>
    <?php if (!$actions): ?>
      <tr><td colspan="7" class="adm-empty">No financial actions recorded.</td></tr>
    <?php else: foreach ($actions as $item): ?>
      <tr>
        <td><?= esc($item['action_ref']) ?><br><span class="adm-muted"><?= esc($item['requested_at']) ?></span></td>
        <td><a class="adm-link" href="/m/admin/orders.php?id=<?= rawurlencode($item['order_ref']) ?>"><?= esc($item['order_ref']) ?></a><br><span class="adm-muted"><?= esc($item['payment_status'] ?? 'missing') ?></span></td>
        <td><?= a_pill($item['status']) ?></td>
        <td><?= esc($item['currency']).' '.number_format((float)$item['requested_amount'], 2) ?></td>
        <td><?= esc($item['requested_by']) ?></td>
        <td><?= esc($item['reason']) ?><?php if($item['decision_note']!==''): ?><br><span class="adm-muted">Decision: <?= esc($item['decision_note']) ?></span><?php endif; ?></td>
        <td>
          <?php if ($item['status']==='requested' && !hash_equals((string)$item['requested_by'], $operatorId)): ?>
          <form method="post" action="/m/admin/financial-actions.php" style="display:grid;gap:.4rem;min-width:190px">
            <input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>">
            <input type="hidden" name="action_id" value="<?= (int)$item['id'] ?>">
            <input name="decision_note" maxlength="500" placeholder="Decision note">
            <div style="display:flex;gap:.35rem">
              <button class="btn btn-teal" name="act" value="approve" type="submit">Approve</button>
              <button class="btn btn-out" name="act" value="reject" type="submit">Reject</button>
            </div>
          </form>
          <?php elseif ($item['status']==='requested'): ?>
            <span class="adm-muted">Different operator required</span>
          <?php elseif ($item['status']==='approved' && !hash_equals((string)$item['requested_by'], $operatorId)): ?>
            <?php $provider = (string)($item['payment_provider'] ?? ''); $split = $provider !== 'paypal' && $db ? payment_refund_split($db, $item + ['ref'=>$item['order_ref']], (string)$item['requested_amount']) : null; ?>
            <form method="post" action="/m/admin/financial-actions.php" style="display:grid;gap:.35rem;min-width:200px">
              <input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>">
              <input type="hidden" name="action_id" value="<?= (int)$item['id'] ?>">
              <?php if ($provider === 'paypal'): ?>
                <button class="btn btn-teal" name="act" value="execute" type="submit"<?= paypal_ready() ? '' : ' disabled' ?>>Execute PayPal refund</button>
              <?php elseif (!$split): ?>
                <span class="adm-muted">The amount exceeds what is left to refund on this order. Reject this request.</span>
              <?php else: ?>
                <?php if ($split['earnings_minor'] > 0): ?><span class="adm-muted"><?= esc(money_in((float)$split['earnings'], (string)$item['currency'])) ?> returns to the earnings balance.</span><?php endif; ?>
                <?php if ($split['provider_minor'] > 0 && $provider === 'paystack'): ?>
                  <button class="btn btn-teal" name="act" value="execute" type="submit"<?= paystack_secret_key() !== '' ? '' : ' disabled' ?>>Execute Paystack refund of <?= esc(money_in((float)$split['provider'], (string)$item['currency'])) ?></button>
                  <?php if (paystack_secret_key() === ''): ?><span class="adm-muted">PAYSTACK_SECRET_KEY is not set.</span><?php endif; ?>
                <?php elseif ($split['provider_minor'] > 0): ?>
                  <span class="adm-muted">Send <?= esc(money_in((float)$split['provider'], (string)$item['currency'])) ?> back to the customer's bank first, then record its reference.</span>
                  <input name="manual_reference" maxlength="190" placeholder="Bank refund reference" required>
                  <button class="btn btn-teal" name="act" value="execute" type="submit">Record bank refund</button>
                <?php else: ?>
                  <button class="btn btn-teal" name="act" value="execute" type="submit">Return to earnings balance</button>
                <?php endif; ?>
              <?php endif; ?>
            </form>
          <?php else: ?>
            <span class="adm-muted"><?= esc($item['executed_by'] ?: ($item['approved_by'] ?: $item['rejected_by'])) ?></span>
            <?php if(($item['execution_error']??'')!==''): ?><br><span class="adm-muted"><?= esc($item['execution_error']) ?></span><?php endif; ?>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; endif; ?>
    </tbody>
  </table>
</div>
<?php admin_foot(); ?>
