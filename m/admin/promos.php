<?php
/* Admin promos — create and manage sitewide discount codes (m_promos).
   percent (% off) or freeship; optional end date + minimum subtotal; one drives the banner. */
require_once __DIR__.'/inc.php';
require_once __DIR__.'/../inc/offers.php';
admin_guard();
promos_table_ready();

/* Every promo change is written to the audit trail with who, when, old and new (go-live audit 2026-11-12, #44):
   a create, a change, a switch on or off and a delete. The change and its record are saved together or not at all. */
function promo_audit_shape(?array $row): ?array {
  if (!$row) return null;
  return ['type' => (string)$row['kind'], 'percent' => (int)$row['value'], 'min_subtotal' => round((float)$row['min_subtotal'], 2), 'ends' => $row['ends_at'] ? substr((string)$row['ends_at'], 0, 10) : 'never',
    'active' => (int)$row['active'] === 1, 'banner' => (string)$row['label']];
}
function promo_row_by(mysqli $l, string $column, $value): ?array {
  $st = mysqli_prepare($l, 'SELECT * FROM m_promos WHERE '.($column === 'id' ? 'id' : 'code').'=? LIMIT 1');
  if (!$st) return null;
  if ($column === 'id') { $id = (int)$value; mysqli_stmt_bind_param($st, 'i', $id); } else { $code = (string)$value; mysqli_stmt_bind_param($st, 's', $code); }
  mysqli_stmt_execute($st);
  return mysqli_fetch_assoc(mysqli_stmt_get_result($st)) ?: null;
}
/* Run one promo write and its audit record in a single transaction. $write returns true when the row was changed. */
function promo_change(mysqli $l, string $code, ?array $before, callable $write, callable $after, string $what): bool {
  $operator = admin_operator_id() ?: 'legacy-admin';
  if (!mysqli_begin_transaction($l)) return false;
  $ok = (bool)$write();
  if ($ok) $ok = settings_audit_record($l, 'promo.'.strtolower($code), promo_audit_shape($before), $after(), $operator, $what);
  if ($ok) return (bool)mysqli_commit($l);
  mysqli_rollback($l);
  return false;
}

$msg = ''; $msgClass = 'ok';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!csrf_ok($_POST['csrf'] ?? '')) { $msg = 'Session expired — please retry.'; $msgClass = 'bad'; }
  else {
    $do = $_POST['do'] ?? ''; $l = db();
    if ($do === 'add') {
      $code = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $_POST['code'] ?? ''));
      $kind = ($_POST['kind'] ?? 'percent') === 'freeship' ? 'freeship' : 'percent';
      $value = max(0, min(100, (int)($_POST['value'] ?? 0)));
      $label = trim($_POST['label'] ?? '');
      $min   = max(0, (float)($_POST['min_subtotal'] ?? 0));
      $ends  = trim($_POST['ends_at'] ?? '');
      $endsSql = $ends !== '' ? date('Y-m-d H:i:s', strtotime($ends.' 23:59:59')) : null;
      if ($code === '') { $msg = 'Enter a code (letters/numbers).'; $msgClass = 'bad'; }
      elseif ($kind === 'percent' && $value <= 0) { $msg = 'Percent codes need a discount above 0.'; $msgClass = 'bad'; }
      else {
        $before = promo_row_by($l, 'code', $code);
        $saved = promo_change($l, $code, $before, static function () use ($l, $code, $kind, $value, $label, $min, $endsSql): bool {
          $st = mysqli_prepare($l, "INSERT INTO m_promos (code,kind,value,label,min_subtotal,active,ends_at) VALUES (?,?,?,?,?,1,?)
              ON DUPLICATE KEY UPDATE kind=VALUES(kind),value=VALUES(value),label=VALUES(label),min_subtotal=VALUES(min_subtotal),ends_at=VALUES(ends_at),active=1");
          if (!$st) return false;
          mysqli_stmt_bind_param($st, 'ssisds', $code, $kind, $value, $label, $min, $endsSql);
          return mysqli_stmt_execute($st);
        }, static fn() => promo_audit_shape(promo_row_by($l, 'code', $code)), $before ? 'Promo code changed' : 'Promo code created');
        if ($saved) { $msg = 'Promo "'.$code.'" is live.'; }
        else { $msg = 'Could not save that promo.'; $msgClass = 'bad'; }
      }
    } elseif ($do === 'toggle') {
      $id = (int)($_POST['id'] ?? 0); $before = $id > 0 ? promo_row_by($l, 'id', $id) : null;
      if ($before && !promo_change($l, (string)$before['code'], $before, static fn() => (bool)@mysqli_query($l, "UPDATE m_promos SET active = 1 - active WHERE id = ".$id),
          static fn() => promo_audit_shape(promo_row_by($l, 'id', $id)), (int)$before['active'] === 1 ? 'Promo code switched off' : 'Promo code switched on')) { $msg = 'Could not change that promo.'; $msgClass = 'bad'; }
    } elseif ($do === 'delete') {
      $id = (int)($_POST['id'] ?? 0); $before = $id > 0 ? promo_row_by($l, 'id', $id) : null;
      if ($before && !promo_change($l, (string)$before['code'], $before, static fn() => (bool)@mysqli_query($l, "DELETE FROM m_promos WHERE id = ".$id),
          static fn() => 'deleted', 'Promo code deleted')) { $msg = 'Could not delete that promo.'; $msgClass = 'bad'; }
    }
  }
  if ($msg === '') { header('Location: /m/admin/promos.php'); exit; }
}

/* Birthday gift codes (one per person, made by the email series) stay out of the list unless asked for. */
$hasSource = (bool)a_rows("SHOW COLUMNS FROM m_promos LIKE 'source'");
$showBirthday = $hasSource && (string)($_GET['birthday'] ?? '') === '1';
$birthdayCodes = $hasSource ? (int)(a_rows("SELECT COUNT(*) n FROM m_promos WHERE source='birthday'")[0]['n'] ?? 0) : 0;
$promos = a_rows("SELECT * FROM m_promos ".($hasSource && !$showBirthday ? "WHERE source<>'birthday' " : '')."ORDER BY active DESC, id DESC LIMIT 300");
$promoHistory = settings_audit_recent(30, 'promo.');
$csrf = csrf_token();
admin_head('Promos', 'promos');
admin_pagehead('Promo codes', count($promos).' configured. The newest active code with a banner message shows site-wide.');
if ($msg) echo '<div class="auth-alert '.($msgClass==='ok'?'adm-ok':'').'">'.esc($msg).'</div>';
?>
<div class="adm-panel adm-form">
  <h2 class="adm-panel-h">Create / update a promo</h2>
  <form method="post" action="/m/admin/promos.php">
    <input type="hidden" name="csrf" value="<?= esc($csrf) ?>">
    <input type="hidden" name="do" value="add">
    <div class="field-row">
      <label class="field"><span>Code</span><input type="text" name="code" placeholder="SUMMER20" required style="text-transform:uppercase"></label>
      <label class="field"><span>Type</span><select name="kind"><option value="percent">Percent off</option><option value="freeship">Free shipping</option></select></label>
    </div>
    <div class="field-row">
      <label class="field"><span>Discount % <span class="adm-muted">(percent type)</span></span><input type="number" name="value" min="0" max="100" value="15"></label>
      <label class="field"><span>Min subtotal <span class="adm-muted">(0 = none)</span></span><input type="number" name="min_subtotal" min="0" step="1" value="0"></label>
    </div>
    <div class="field-row">
      <label class="field"><span>Banner message <span class="adm-muted">(shows site-wide; blank = no banner)</span></span><input type="text" name="label" placeholder="Approved offer message"></label>
      <label class="field"><span>Ends <span class="adm-muted">(optional)</span></span><input type="date" name="ends_at"></label>
    </div>
    <div class="adm-form-actions"><button class="btn" type="submit">Save promo</button></div>
  </form>
</div>

<div class="adm-panel">
  <?php if ($birthdayCodes > 0): ?>
    <p class="adm-muted" style="margin:0 0 10px"><?php if ($showBirthday): ?><a href="/m/admin/promos.php">Hide birthday codes</a><?php else: ?><a href="/m/admin/promos.php?birthday=1">Show birthday codes (<?= (int)$birthdayCodes ?>)</a><?php endif; ?></p>
  <?php endif; ?>
  <table class="adm-table">
    <thead><tr><th>Code</th><th>Type</th><th class="r">Value</th><th class="r">Min</th><th>Banner</th><th>Ends</th><th>Status</th><th class="r">Actions</th></tr></thead>
    <tbody>
    <?php if (!$promos): ?>
      <tr><td colspan="8" class="adm-empty">No promo codes yet. Create one above.</td></tr>
    <?php else: foreach ($promos as $p): ?>
      <tr>
        <td><b><?= esc($p['code']) ?></b></td>
        <td><?= $p['kind']==='freeship' ? 'Free ship' : 'Percent' ?></td>
        <td class="r"><?= $p['kind']==='freeship' ? '—' : ((int)$p['value'].'%') ?></td>
        <td class="r"><?= (float)$p['min_subtotal'] > 0 ? money($p['min_subtotal']) : '—' ?></td>
        <td class="adm-muted"><?= $p['label'] !== '' ? esc($p['label']) : '—' ?></td>
        <td class="adm-muted"><?= $p['ends_at'] ? esc(date('M j, Y', strtotime($p['ends_at']))) : '—' ?></td>
        <td><?= ((int)$p['active']) ? '<span class="apill ok">active</span>' : '<span class="apill neu">off</span>' ?></td>
        <td class="r adm-actions">
          <form method="post" action="/m/admin/promos.php" style="display:inline"><input type="hidden" name="csrf" value="<?= esc($csrf) ?>"><input type="hidden" name="do" value="toggle"><input type="hidden" name="id" value="<?= (int)$p['id'] ?>"><button class="abtn" type="submit"><?= ((int)$p['active'])?'Disable':'Enable' ?></button></form>
          <form method="post" action="/m/admin/promos.php" style="display:inline" onsubmit="return confirm('Delete this promo?')"><input type="hidden" name="csrf" value="<?= esc($csrf) ?>"><input type="hidden" name="do" value="delete"><input type="hidden" name="id" value="<?= (int)$p['id'] ?>"><button class="abtn" type="submit">Delete</button></form>
        </td>
      </tr>
    <?php endforeach; endif; ?>
    </tbody>
  </table>
</div>
<div class="adm-panel">
  <h2 class="adm-panel-h">Recent changes</h2>
  <table class="adm-table"><thead><tr><th>When</th><th>Code</th><th>What</th><th>From</th><th>To</th><th>By</th></tr></thead><tbody>
  <?php if (!$promoHistory): ?><tr><td colspan="6" class="adm-empty">No change recorded yet. Every new code, change, switch and delete is listed here with who made it.</td></tr>
  <?php else: foreach ($promoHistory as $h): ?>
    <tr><td><?= esc((string)$h['changed_at']) ?></td><td><b><?= esc(strtoupper(substr((string)$h['setting_key'], 6))) ?></b></td><td><?= esc((string)$h['reason']) ?></td>
      <td class="adm-muted"><?= esc(settings_audit_text($h['old_value_json']) ?: '—') ?></td><td><?= esc(settings_audit_text($h['new_value_json'])) ?></td><td><?= esc((string)$h['changed_by']) ?></td></tr>
  <?php endforeach; endif; ?>
  </tbody></table>
</div>
<?php admin_foot(); ?>
