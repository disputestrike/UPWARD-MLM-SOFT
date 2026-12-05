<?php
declare(strict_types=1);
/*
 * Admin > Emails. Flows: every email in the registry (m/inc/email_flows.php), who gets it, what sends it, when, in which
 * countries, and whether it is on right now with the exact reason when it is not. Settings: the send settings in
 * email_settings_schema() (m/inc/email_data.php), each change saved to m_settings under "email.<key>" with the settings
 * audit trail. Marketing and admin roles only.
 */
require_once __DIR__.'/inc.php';
require_once __DIR__.'/../inc/mailer.php';
admin_guard();
if (!admin_role_allows(['marketing', 'admin'])) { http_response_code(403); exit('Marketing or admin role required.'); }
$db = db();
$operator = admin_operator_id();
$schema = email_settings_schema();
$tab = (string)($_GET['tab'] ?? 'flows');
if (!in_array($tab, ['flows', 'settings'], true)) $tab = 'flows';
$msg = ''; $error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tab = 'settings';
    if (!csrf_ok($_POST['csrf'] ?? '')) {
        $error = 'Your session expired. Please try again.';
    } elseif (!$db) {
        $error = 'The database is not reachable, so nothing was saved.';
    } else {
        /* check every field first; save only when all of them are valid */
        $changes = []; $bad = [];
        foreach ($schema as $key => $field) {
            if ($field['type'] === 'readonly' || !array_key_exists($key, $_POST)) continue;
            $raw = trim((string)$_POST[$key]);
            if ($field['type'] === 'code') {
                /* blank, or a live code from Admin > Promos that anyone may use (not a first-order or personal code) */
                $value = strtoupper((string)preg_replace('/[^A-Za-z0-9]/', '', $raw));
                if ($value !== '') {
                    $promo = null;
                    $find = $db->prepare('SELECT first_order_only, assigned_email, single_use FROM m_promos WHERE code=? LIMIT 1');
                    if ($find) { $find->bind_param('s', $value); if ($find->execute()) $promo = $find->get_result()->fetch_assoc(); }
                    if (!$promo || !empty($promo['first_order_only']) || trim((string)($promo['assigned_email'] ?? '')) !== '' || !empty($promo['single_use'])) {
                        $bad[] = $field['label'].' (blank, or a code from Admin > Promos that is not a first-order or personal code)';
                        continue;
                    }
                }
            } elseif ($field['type'] === 'select') {
                if (!isset($field['options'][$raw])) { $bad[] = $field['label']; continue; }
                $value = $raw;
            } else {
                if (!preg_match('/^\d{1,2}$/', $raw) || (int)$raw < $field['min'] || (int)$raw > $field['max']) { $bad[] = $field['label'].' ('.$field['min'].' to '.$field['max'].')'; continue; }
                $value = (int)$raw;
            }
            if ($value !== email_setting_value($key)) $changes[$key] = $value;
        }
        if ($bad) {
            $error = 'Check these and save again: '.implode(', ', $bad).'. Nothing was saved.';
        } elseif (!$changes) {
            $msg = 'Nothing changed.';
        } else {
            try {
                foreach ($changes as $key => $value) setting_save($db, 'email.'.$key, $value, $operator, 'Admin > Emails');
                $msg = 'Saved: '.implode(', ', array_map(static fn($k) => $schema[$k]['label'], array_keys($changes))).'.';
            } catch (Throwable $e) {
                $error = 'The settings could not be saved. Try again in a minute.';
            }
        }
    }
}

$countries = static function ($value): string {
    if (is_array($value)) return implode(', ', array_map('strval', $value));
    return ['all' => 'All countries', 'program' => 'Brand Partner program countries'][(string)$value] ?? (string)$value;
};
$groups = ['order' => 'Orders', 'account' => 'Account', 'support' => 'Support', 'partner' => 'Brand Partners', 'owner' => 'Owner alerts',
    'lead' => 'New leads', 'nurture' => 'Nurture', 'customer' => 'Customers', 'winback' => 'Win-back', 'birthday' => 'Birthday', 'campaign' => 'Campaigns'];

admin_head('Emails', 'emails');
admin_pagehead('Emails', 'Every email Upward sends, who gets it, and whether it is on. New marketing programs stay off until you switch them on.');
if ($msg !== '') echo '<div class="auth-alert adm-ok">'.esc($msg).'</div>';
if ($error !== '') echo '<div class="auth-alert">'.esc($error).'</div>';
?>
<div class="adm-filters">
  <a href="/m/admin/emails.php"<?= $tab === 'flows' ? ' class="on"' : '' ?>>Flows</a>
  <a href="/m/admin/emails.php?tab=settings"<?= $tab === 'settings' ? ' class="on"' : '' ?>>Settings</a>
</div>
<?php if ($tab === 'flows'): ?>
<div class="adm-panel">
  <table class="adm-table">
    <thead><tr><th>Email</th><th>Group</th><th>Kind</th><th>Who gets it</th><th>What sends it</th><th>When</th><th>Countries</th><th>On or off</th></tr></thead>
    <tbody>
    <?php foreach (email_flows() as $key => $flow):
        if (!empty($flow['retired'])) continue;
        $status = email_flow_status((string)$key); ?>
      <tr>
        <td><b><?= esc((string)$flow['label']) ?></b><br><span class="adm-muted"><?= esc((string)$key) ?></span></td>
        <td><?= esc($groups[(string)$flow['group']] ?? ucfirst((string)$flow['group'])) ?></td>
        <td><?= esc(email_kind_words((string)$flow['kind'])) ?></td>
        <td><?= esc((string)$flow['audience']) ?></td>
        <td><?= esc((string)$flow['trigger']) ?></td>
        <td><?= esc((string)$flow['timing']) ?></td>
        <td><?= esc($countries($flow['countries'])) ?></td>
        <td><b><?= $status['on'] ? 'On' : 'Off' ?></b><?php if (!$status['on']): ?><br><span class="adm-muted"><?= esc((string)$status['reason']) ?></span><?php endif; ?>
          <?php if ((string)$status['note'] !== ''): ?><br><span class="adm-muted"><?= esc((string)$status['note']) ?></span><?php endif; ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php else: ?>
<div class="adm-panel adm-form">
  <form method="post" action="/m/admin/emails.php?tab=settings">
    <input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>">
    <?php foreach ($schema as $key => $field): $current = email_setting_value($key); ?>
      <label class="field"><span><?= esc($field['label']) ?></span>
        <?php if ($field['type'] === 'readonly'): ?>
          <b><?= (string)$current !== '' ? esc(email_date((string)$current) ?: (string)$current) : 'None yet' ?></b>
        <?php elseif ($field['type'] === 'code'): ?>
          <input type="text" name="<?= esc($key) ?>" value="<?= esc((string)$current) ?>" maxlength="40" style="text-transform:uppercase" autocomplete="off">
        <?php elseif ($field['type'] === 'select'): ?>
          <select name="<?= esc($key) ?>">
            <?php foreach ($field['options'] as $value => $label): ?><option value="<?= esc((string)$value) ?>"<?= (string)$current === (string)$value ? ' selected' : '' ?>><?= esc($label) ?></option><?php endforeach; ?>
          </select>
        <?php else: ?>
          <input type="number" name="<?= esc($key) ?>" value="<?= (int)$current ?>" min="<?= (int)$field['min'] ?>" max="<?= (int)$field['max'] ?>" step="1" required>
        <?php endif; ?>
        <small class="adm-muted"><?= esc($field['help']) ?></small>
      </label>
    <?php endforeach; ?>
    <div class="adm-form-actions"><button class="btn btn-teal">Save settings</button></div>
  </form>
  <p class="adm-muted" style="margin-top:14px;font-size:.85rem">Every change is kept in the settings audit with your name.</p>
</div>
<?php endif; ?>
<?php admin_foot(); ?>
