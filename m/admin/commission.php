<?php
/* Read-only approved-partner earnings and immutable ledger reconciliation. */
require_once __DIR__.'/inc.php';
require_once __DIR__.'/../inc/commission.php';
admin_guard();

$earned = (float)a_scalar("SELECT COALESCE(SUM(amount),0) FROM m_commissions WHERE status='earned'");
$pending = (float)a_scalar("SELECT COALESCE(SUM(amount),0) FROM m_commissions WHERE status='pending'");
$reversed = (float)a_scalar("SELECT COALESCE(SUM(amount),0) FROM m_commissions WHERE status='reversed'");
$available = (float)a_scalar("SELECT COALESCE(SUM(available),0) FROM m_partner_balances");
$reserved = (float)a_scalar("SELECT COALESCE(SUM(reserved),0) FROM m_partner_balances");
$ledgerLiability = (float)a_scalar("SELECT COALESCE(SUM(liability_delta),0) FROM m_partner_ledger");
$projectionLiability = round($available + $reserved, 2);
$reconciled = abs($projectionLiability - $ledgerLiability) < 0.005;
$rows = a_rows("SELECT c.order_ref,c.partner_ref,c.base,c.rate,c.amount,c.currency,c.status,
    c.ledger_entry_ref,c.reversal_entry_ref,c.created_at
  FROM m_commissions c ORDER BY c.id DESC LIMIT 200");
$events = a_rows("SELECT event_type,COUNT(*) events,COALESCE(SUM(amount),0) amount,
    COALESCE(SUM(liability_delta),0) liability_delta,MAX(occurred_at) latest
  FROM m_partner_ledger GROUP BY event_type ORDER BY event_type");

admin_head('Partner earnings', 'commission');
admin_pagehead('Partner earnings', 'Approved profiles only. Payment capture creates immutable earnings; refunds create immutable reversals.');
?>
<div class="dgrid">
  <div class="dstat"><div class="dlab">Earned commissions</div><div class="dval"><?= money($earned) ?></div></div>
  <div class="dstat"><div class="dlab">Pending capture</div><div class="dval"><?= money($pending) ?></div></div>
  <div class="dstat"><div class="dlab">Reversed</div><div class="dval"><?= money($reversed) ?></div></div>
  <div class="dstat"><div class="dlab">Available liability</div><div class="dval"><?= money($available) ?></div></div>
  <div class="dstat"><div class="dlab">Reserved payouts</div><div class="dval"><?= money($reserved) ?></div></div>
  <div class="dstat"><div class="dlab">Ledger reconciliation</div><div class="dval"><?= $reconciled ? 'PASS' : 'FAIL' ?></div><div class="dsub">ledger <?= money($ledgerLiability) ?> · projection <?= money($projectionLiability) ?></div></div>
</div>

<div class="dcols">
  <div class="dpanel">
    <h3>Immutable event summary</h3>
    <table class="dtable"><tr><th>Event</th><th>Count</th><th>Amount</th><th>Liability Δ</th><th>Latest</th></tr>
      <?php if ($events): foreach ($events as $event): ?><tr>
        <td><?= esc($event['event_type']) ?></td><td><?= number_format((int)$event['events']) ?></td>
        <td><?= money($event['amount']) ?></td><td><?= money($event['liability_delta']) ?></td><td><?= esc($event['latest']) ?></td>
      </tr><?php endforeach; else: ?><tr><td colspan="5">No partner ledger events.</td></tr><?php endif; ?>
    </table>
  </div>
  <div class="dpanel">
    <h3>Release state</h3>
    <table class="dtable"><tr><th>Control</th><th>Status</th></tr>
      <tr><td>Partner program</td><td><?= a_pill(partner_program_enabled() ? 'enabled' : 'disabled') ?></td></tr>
      <tr><td>Commission rate</td><td><?= commission_rate() > 0 ? esc(number_format(commission_rate()*100, 2).'%') : 'not configured' ?></td></tr>
      <tr><td>Payout processing</td><td><?= a_pill(payouts_enabled() ? 'enabled' : 'disabled') ?></td></tr>
      <tr><td>Projection matches ledger</td><td><?= a_pill($reconciled ? 'approved' : 'failed') ?></td></tr>
    </table>
  </div>
</div>

<div class="dpanel" style="margin-top:1.4rem">
  <h3>Commission calculations</h3>
  <table class="dtable">
    <tr><th>Order</th><th>Partner</th><th>Base</th><th>Rate</th><th>Amount</th><th>Status</th><th>Ledger reference</th></tr>
    <?php if ($rows): foreach ($rows as $row): ?><tr>
      <td><?= esc($row['order_ref']) ?><br><span class="adm-muted"><?= esc($row['created_at']) ?></span></td>
      <td><?= esc($row['partner_ref'] ?: 'none') ?></td>
      <td><?= money($row['base']) ?></td><td><?= number_format((float)$row['rate']*100, 2) ?>%</td>
      <td><?= esc($row['currency']).' '.number_format((float)$row['amount'], 2) ?></td>
      <td><?= a_pill($row['status']==='none' ? '—' : $row['status']) ?></td>
      <td class="adm-muted"><?= esc($row['reversal_entry_ref'] ?: $row['ledger_entry_ref'] ?: 'pending') ?></td>
    </tr><?php endforeach; else: ?><tr><td colspan="7">No commission calculations.</td></tr><?php endif; ?>
  </table>
</div>
<?php admin_foot(); ?>
