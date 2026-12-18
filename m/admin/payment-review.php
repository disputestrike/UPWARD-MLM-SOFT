<?php
declare(strict_types=1);
/*
 * Payments to review: checkout payments the system quarantined instead of settling (an amount or
 * currency mismatch, a payment that arrived after the checkout had expired, a reused provider
 * transaction, a provider event that contradicts what was recorded). Nothing here moves money.
 * Finance checks the payment with the provider, refunds it there if the customer was charged
 * and no order exists, then closes the item: closing releases any stock still held and any
 * earnings still reserved for that checkout, and is written to the audit log with the reason.
 */
require_once __DIR__.'/inc.php';
require_once __DIR__.'/../inc/payments.php';
admin_guard();
if (!admin_role_allows(['finance', 'admin'])) { http_response_code(403); exit('Finance or admin role required.'); }

$db = db();
$operator = admin_operator_id();
$message = ''; $error = '';
/* A checkout's country is the one in its cart (the order's country). A country-limited operator sees and closes their
   countries' checkouts only; provider events record no country, so only an operator without a limit sees them. */
$limited = admin_country_limited();
$intentCountry = "COALESCE(NULLIF(JSON_UNQUOTE(JSON_EXTRACT(cart_snapshot,'$.country_code')),''),(SELECT scope_io.country_code FROM m_orders scope_io WHERE scope_io.ref=m_payment_intents.order_ref LIMIT 1))";
$intentScope = admin_country_scope_sql($intentCountry);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $intentId = (int)($_POST['intent_id'] ?? 0);
    $reason = substr(trim((string)($_POST['reason'] ?? '')), 0, 255);
    if (!csrf_ok($_POST['csrf'] ?? '')) $error = 'Your session expired. Please retry.';
    elseif ($operator === '') $error = 'A named operator is required.';
    elseif (strlen($reason) < 10) $error = 'Say what you checked and did (at least 10 characters), for example "Refunded in Paystack dashboard, ref 12345".';
    elseif (!$db->begin_transaction()) $error = 'Could not start.';
    else {
        try {
            $st = $db->prepare("SELECT id,intent_ref,order_ref,status,failure_code FROM m_payment_intents WHERE id=? AND {$intentScope} LIMIT 1 FOR UPDATE");
            $st->bind_param('i', $intentId); $st->execute();
            $intent = $st->get_result()->fetch_assoc();
            if (!$intent || (string)$intent['status'] !== 'manual_review') throw new RuntimeException('Only a payment waiting for review can be closed.');
            inventory_release_intent($db, (int)$intent['id']);
            if (function_exists('earnings_release_tx')) earnings_release_tx($db, (string)$intent['order_ref'], 'manual_review_closed');
            $code = substr((string)$intent['failure_code'].'|closed', 0, 80);
            $up = $db->prepare("UPDATE m_payment_intents SET status='review_closed',failure_code=? WHERE id=? AND status='manual_review'");
            $up->bind_param('si', $code, $intentId);
            if (!$up->execute() || $up->affected_rows !== 1) throw new RuntimeException('The payment changed while you were closing it.');
            $key = 'payments.manual_review_closed';
            $old = json_encode(['intent_ref' => $intent['intent_ref'], 'order_ref' => $intent['order_ref'], 'failure_code' => $intent['failure_code']]);
            $new = json_encode(['status' => 'review_closed']);
            $audit = $db->prepare('INSERT INTO m_settings_audit (setting_key,old_value_json,new_value_json,changed_by,reason) VALUES (?,?,?,?,?)');
            $audit->bind_param('sssss', $key, $old, $new, $operator, $reason);
            if (!$audit->execute()) throw new RuntimeException('Could not write the audit record.');
            $db->commit();
            $message = 'Closed '.$intent['intent_ref'].'; held stock and reserved earnings were released.';
        } catch (Throwable $e) {
            $db->rollback();
            $error = $e->getMessage();
        }
    }
}

$open = a_rows("SELECT id,intent_ref,order_ref,provider,provider_order_id,provider_capture_id,expected_amount,captured_amount,currency,failure_code,
    JSON_UNQUOTE(JSON_EXTRACT(customer_snapshot,'$.email')) email,created_at,updated_at FROM m_payment_intents WHERE status='manual_review' AND {$intentScope} ORDER BY updated_at");
$events = a_rows("SELECT provider,event_id,event_type,provider_order_id,provider_capture_id,amount,currency,detail_code,processed_at FROM m_payment_events
    WHERE outcome='manual_review' AND processed_at>=NOW()-INTERVAL 60 DAY".($limited ? ' AND 1=0' : '')." ORDER BY processed_at DESC LIMIT 100");
$closed = a_rows("SELECT setting_key,old_value_json,changed_by,reason,changed_at FROM m_settings_audit WHERE setting_key='payments.manual_review_closed' AND ".admin_order_scope_sql("JSON_UNQUOTE(JSON_EXTRACT(old_value_json,'$.order_ref'))")." ORDER BY id DESC LIMIT 20");
$explain = [
    'amount_mismatch' => 'The provider took a different amount or currency than the checkout expected.',
    'captured_after_expiry' => 'The customer paid after the checkout had expired and its stock was released.',
    'paid_after_intent_closed' => 'The customer paid after the checkout had been closed.',
    'paid_after_another_pack' => 'The payment is for a first pack (one per person, once) and this person already has a pack paid or waiting. Refund it.',
    'provider_capture_reused' => 'The provider transaction was already used for another order.',
    'provider_event_conflict' => 'The provider reported something that contradicts what was recorded.',
    'unexpected_capture_state' => 'The checkout was in a state that cannot be settled automatically.',
    /* smartship_pending_flag_review() in inc/smartship.php */
    'renewal_result_unknown' => 'A Smartship renewal sent to PayPal got no answer, and no payment was confirmed before it expired. It is not charged again until you close it. Check the customer\'s PayPal payments: if they were charged, refund it in PayPal. Closing it lets the Smartship renew on its next run.',
    'paystack:renewal_result_unknown' => 'A Smartship renewal charged to a saved card got no final answer from Paystack (still in progress, or Paystack could not be reached) before its checkout was closed. It is not charged again until you close it. Look up this reference in the Paystack dashboard: if the card was charged, refund it in Paystack. Closing it lets the Smartship renew on its next run.',
];

admin_head('Payments to review', 'payment-review');
admin_pagehead('Payments to review', 'Payments the system would not settle on its own. Check each one with the provider, refund it there if the customer was charged and there is no order, then close it here with what you did.');
if ($message) echo '<div class="auth-alert adm-ok" style="margin-bottom:1rem">'.esc($message).'</div>';
if ($error) echo '<div class="auth-alert" style="margin-bottom:1rem">'.esc($error).'</div>';
?>
<div class="dpanel"><h3>Waiting for review (<?= count($open) ?>)</h3>
<table class="dtable"><tr><th>Checkout</th><th>Customer</th><th class="r">Expected</th><th class="r">Taken</th><th>Why</th><th>Provider reference</th><th>Close</th></tr>
<?php if (!$open): ?><tr><td colspan="7">Nothing is waiting for review.</td></tr><?php else: foreach ($open as $row): $why = (string)$row['failure_code']; ?>
<tr><td><code><?= esc($row['intent_ref']) ?></code><br><span class="adm-muted">order <?= esc($row['order_ref']) ?> · <?= esc($row['updated_at']) ?></span></td>
<td><?= esc((string)$row['email']) ?></td>
<td class="r"><?= esc(money_in((float)$row['expected_amount'], (string)$row['currency'])) ?></td>
<td class="r"><?= (float)$row['captured_amount'] > 0 ? esc(money_in((float)$row['captured_amount'], (string)$row['currency'])) : '—' ?></td>
<td><?= esc($explain[(string)$row['provider'].':'.$why] ?? $explain[$why] ?? str_replace('_', ' ', $why)) ?></td>
<td><?= esc((string)$row['provider']) ?><br><span class="adm-muted"><?= esc((string)($row['provider_capture_id'] ?: $row['provider_order_id'] ?: '—')) ?></span></td>
<td><form method="post"><input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>"><input type="hidden" name="intent_id" value="<?= (int)$row['id'] ?>"><input name="reason" required minlength="10" maxlength="255" placeholder="What you checked and did"> <button class="abtn ok">Close</button></form></td></tr>
<?php endforeach; endif; ?></table></div>

<div class="dpanel" style="margin-top:18px"><h3>Provider events held for review (last 60 days)</h3>
<table class="dtable"><tr><th>When</th><th>Provider</th><th>Event</th><th class="r">Amount</th><th>Reason</th><th>Reference</th></tr>
<?php if (!$events): ?><tr><td colspan="6">None.</td></tr><?php else: foreach ($events as $row): ?>
<tr><td><?= esc((string)$row['processed_at']) ?></td><td><?= esc((string)$row['provider']) ?></td><td><?= esc((string)$row['event_type']) ?></td>
<td class="r"><?= $row['amount'] !== null ? esc(money_in((float)$row['amount'], (string)$row['currency'])) : '—' ?></td>
<td><?= esc(str_replace('_', ' ', (string)$row['detail_code'])) ?></td><td class="adm-muted"><?= esc((string)($row['provider_capture_id'] ?: $row['provider_order_id'] ?: $row['event_id'])) ?></td></tr>
<?php endforeach; endif; ?></table></div>

<div class="dpanel" style="margin-top:18px"><h3>Recently closed</h3>
<table class="dtable"><tr><th>When</th><th>Checkout</th><th>By</th><th>What was done</th></tr>
<?php if (!$closed): ?><tr><td colspan="4">None yet.</td></tr><?php else: foreach ($closed as $row): $d = json_decode((string)$row['old_value_json'], true) ?: []; ?>
<tr><td><?= esc((string)$row['changed_at']) ?></td><td><code><?= esc((string)($d['intent_ref'] ?? '')) ?></code></td><td><?= esc((string)$row['changed_by']) ?></td><td><?= esc((string)$row['reason']) ?></td></tr>
<?php endforeach; endif; ?></table></div>
<?php admin_foot(); ?>
