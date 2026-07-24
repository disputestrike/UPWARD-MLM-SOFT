<?php
/* Aggregate-only CRM and lifecycle health. No contact-level PII is rendered. */
require_once __DIR__.'/inc.php';
require_once __DIR__.'/../inc/mailer.php';
admin_guard();

$contacts = [
  'total' => (int)a_scalar("SELECT COUNT(*) FROM m_crm_contacts"),
  'consented' => (int)a_scalar("SELECT COUNT(*) FROM m_crm_contacts WHERE consent_status='granted' AND suppressed=0"),
  'suppressed' => (int)a_scalar("SELECT COUNT(*) FROM m_crm_contacts WHERE suppressed=1"),
  'customers' => (int)a_scalar("SELECT COUNT(*) FROM m_crm_contacts WHERE paid_order_count>0"),
  'repeat_customers' => (int)a_scalar("SELECT COUNT(*) FROM m_crm_contacts WHERE paid_order_count>1"),
  'ltv' => (float)a_scalar("SELECT COALESCE(SUM(lifetime_value),0) FROM m_crm_contacts"),
];
$repeatRate = $contacts['customers'] > 0 ? 100 * $contacts['repeat_customers'] / $contacts['customers'] : 0;
$programs = a_rows("SELECT program_key,program_version,status,COUNT(*) contacts,MAX(updated_at) last_activity
  FROM m_lifecycle_enrollments GROUP BY program_key,program_version,status ORDER BY program_key,program_version,status");
$queue = a_rows("SELECT status,delivery_status,COUNT(*) messages,MAX(created_at) latest
  FROM m_email_queue GROUP BY status,delivery_status ORDER BY status,delivery_status");
$events = a_rows("SELECT event_type,outcome,COUNT(*) events,MAX(received_at) latest
  FROM m_email_provider_events GROUP BY event_type,outcome ORDER BY event_type,outcome");
$gates = [
  'External sending' => email_sending_enabled(),
  'Lifecycle scans' => getenv('LIFECYCLE_SCANS') === '1',
  'Broadcasts' => getenv('BROADCASTS_ENABLED') === '1',
  'Resend credentials' => trim((string)(getenv('RESEND_API_KEY') ?: '')) !== '' && trim((string)(getenv('RESEND_FROM') ?: '')) !== '',
  'Webhook verification' => trim((string)(getenv('RESEND_WEBHOOK_SECRET') ?: '')) !== '',
];

admin_head('CRM & lifecycle', 'crm');
admin_pagehead('CRM & lifecycle', 'Aggregate launch controls and delivery health. Contact-level PII is intentionally excluded.');
?>
<section class="adm-stats">
  <div class="adm-stat"><span class="adm-stat-k">CRM contacts</span><b><?= number_format($contacts['total']) ?></b><span class="adm-stat-s">canonical records</span></div>
  <div class="adm-stat"><span class="adm-stat-k">Marketable</span><b><?= number_format($contacts['consented']) ?></b><span class="adm-stat-s">consented and not suppressed</span></div>
  <div class="adm-stat"><span class="adm-stat-k">Customers</span><b><?= number_format($contacts['customers']) ?></b><span class="adm-stat-s">captured DTC order</span></div>
  <div class="adm-stat"><span class="adm-stat-k">Repeat proxy</span><b><?= number_format($repeatRate, 1) ?>%</b><span class="adm-stat-s">2+ captured orders</span></div>
  <div class="adm-stat"><span class="adm-stat-k">Suppressed</span><b><?= number_format($contacts['suppressed']) ?></b><span class="adm-stat-s">never marketable</span></div>
  <div class="adm-stat"><span class="adm-stat-k">Captured LTV</span><b><?= money($contacts['ltv']) ?></b><span class="adm-stat-s">CRM aggregate</span></div>
</section>

<div class="dcols">
  <div class="dpanel">
    <h3>Release gates</h3>
    <table class="dtable"><tr><th>Gate</th><th>Status</th></tr>
      <?php foreach ($gates as $label=>$enabled): ?><tr><td><?= esc($label) ?></td><td><?= a_pill($enabled ? 'enabled' : 'disabled') ?></td></tr><?php endforeach; ?>
    </table>
    <p class="adm-muted" style="margin-top:1rem;font-size:.82rem">Approved programs: <?= esc(trim((string)(getenv('APPROVED_MARKETING_PROGRAMS') ?: 'none')) ?: 'none') ?></p>
  </div>
  <div class="dpanel">
    <h3>Lifecycle enrollments</h3>
    <table class="dtable"><tr><th>Program</th><th>Status</th><th>Contacts</th><th>Last activity</th></tr>
      <?php if ($programs): foreach ($programs as $row): ?><tr>
        <td><?= esc($row['program_key'].'_'.$row['program_version']) ?></td><td><?= a_pill($row['status']) ?></td>
        <td><?= number_format((int)$row['contacts']) ?></td><td><?= esc($row['last_activity']) ?></td>
      </tr><?php endforeach; else: ?><tr><td colspan="4">No enrollments.</td></tr><?php endif; ?>
    </table>
  </div>
</div>

<div class="dcols">
  <div class="dpanel">
    <h3>Email outbox</h3>
    <table class="dtable"><tr><th>Queue</th><th>Delivery</th><th>Messages</th><th>Latest</th></tr>
      <?php if ($queue): foreach ($queue as $row): ?><tr>
        <td><?= a_pill($row['status']) ?></td><td><?= a_pill($row['delivery_status']) ?></td>
        <td><?= number_format((int)$row['messages']) ?></td><td><?= esc($row['latest']) ?></td>
      </tr><?php endforeach; else: ?><tr><td colspan="4">No queued messages.</td></tr><?php endif; ?>
    </table>
  </div>
  <div class="dpanel">
    <h3>Provider events</h3>
    <table class="dtable"><tr><th>Event</th><th>Outcome</th><th>Count</th><th>Latest</th></tr>
      <?php if ($events): foreach ($events as $row): ?><tr>
        <td><?= esc($row['event_type']) ?></td><td><?= a_pill($row['outcome']) ?></td>
        <td><?= number_format((int)$row['events']) ?></td><td><?= esc($row['latest']) ?></td>
      </tr><?php endforeach; else: ?><tr><td colspan="4">No provider events.</td></tr><?php endif; ?>
    </table>
  </div>
</div>
<?php admin_foot(); ?>
