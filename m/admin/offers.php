<?php
/* Admin offers — list and create promotional offers (m_offers).
   Toggle active on/off. Types: upsell, cross-sell, bundle, volume discount. */
require_once __DIR__.'/inc.php';
admin_guard();

$msg = ''; $msgClass = 'ok';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!csrf_ok($_POST['csrf'] ?? '')) {
    $msg = 'Session expired — please retry.'; $msgClass = 'bad';
  } else {
    $do = $_POST['do'] ?? '';
    $l  = db();
    if ($do === 'add') {
      $type = trim($_POST['type'] ?? '');
      $name = trim($_POST['name'] ?? '');
      $trig = (int)($_POST['trigger_product'] ?? 0);
      $targ = (int)($_POST['target_product'] ?? 0);
      $pct  = max(0, min(100, (int)($_POST['discount_pct'] ?? 0)));
      $minq = max(0, (int)($_POST['min_qty'] ?? 0));
      if ($name === '') { $msg = 'Give the offer a name.'; $msgClass = 'bad'; }
      else {
        $st = mysqli_prepare($l, "INSERT INTO m_offers (type,name,trigger_product,target_product,discount_pct,min_qty,active) VALUES (?,?,?,?,?,?,1)");
        mysqli_stmt_bind_param($st, 'ssiiii', $type, $name, $trig, $targ, $pct, $minq);
        if (mysqli_stmt_execute($st)) { $msg = 'Offer created (active).'; }
        else { $msg = 'Could not create offer.'; $msgClass = 'bad'; }
      }
    } elseif ($do === 'toggle') {
      $oid = (int)($_POST['id'] ?? 0);
      if ($oid > 0) { @mysqli_query($l, "UPDATE m_offers SET active = 1 - active WHERE id = ".$oid); }
    } elseif ($do === 'edit') {
      $oid = (int)($_POST['id'] ?? 0);
      $name = trim($_POST['name'] ?? ''); $pct = max(0, min(100, (int)($_POST['discount_pct'] ?? 0))); $minq = max(0, (int)($_POST['min_qty'] ?? 0));
      $trig = (int)($_POST['trigger_product'] ?? 0); $targ = (int)($_POST['target_product'] ?? 0);
      if ($oid > 0 && $name !== '') {
        $st = mysqli_prepare($l, "UPDATE m_offers SET name=?,trigger_product=?,target_product=?,discount_pct=?,min_qty=? WHERE id=?");
        mysqli_stmt_bind_param($st, 'siiiii', $name, $trig, $targ, $pct, $minq, $oid);
        if (mysqli_stmt_execute($st)) $msg = 'Offer updated.'; else { $msg = 'Could not update.'; $msgClass = 'bad'; }
      }
    } elseif ($do === 'delete') {
      $oid = (int)($_POST['id'] ?? 0);
      if ($oid > 0) { @mysqli_query($l, "DELETE FROM m_offers WHERE id = ".$oid); }
    }
  }
  if ($msg === '') { header('Location: /m/admin/offers.php'); exit; }
}

$offers = a_rows("SELECT * FROM m_offers ORDER BY id DESC LIMIT 300");
$prods = a_rows("SELECT product_id,product_name FROM eshop_products WHERE product_name<>'' AND product_name<>'aa' ORDER BY product_name ASC");
$pname = []; foreach ($prods as $p) $pname[(int)$p['product_id']] = $p['product_name'];
$csrf = csrf_token();

admin_head('Offers', 'offers');
admin_pagehead('Offers', count($offers).' configured. Upsells, cross-sells and volume discounts.');
if ($msg) echo '<div class="auth-alert '.($msgClass==='ok'?'adm-ok':'').'">'.esc($msg).'</div>';
?>

<div class="adm-panel adm-form">
  <h2 class="adm-panel-h">Create an offer</h2>
  <form method="post" action="/m/admin/offers.php">
    <input type="hidden" name="csrf" value="<?= esc($csrf) ?>">
    <input type="hidden" name="do" value="add">
    <div class="field-row">
      <label class="field"><span>Name</span>
        <input type="text" name="name" placeholder="e.g. Add probiotics & save 15%" required></label>
      <label class="field"><span>Type</span>
        <select name="type">
          <option value="upsell">Upsell</option>
          <option value="cross-sell">Cross-sell</option>
          <option value="bundle">Bundle</option>
          <option value="volume">Volume discount</option>
        </select></label>
    </div>
    <div class="field-row">
      <label class="field"><span>Trigger product</span>
        <select name="trigger_product">
          <option value="0">— Any —</option>
          <?php foreach ($prods as $p): ?><option value="<?= (int)$p['product_id'] ?>">#<?= (int)$p['product_id'] ?> · <?= esc($p['product_name']) ?></option><?php endforeach; ?>
        </select></label>
      <label class="field"><span>Target / offered product</span>
        <select name="target_product">
          <option value="0">— None —</option>
          <?php foreach ($prods as $p): ?><option value="<?= (int)$p['product_id'] ?>">#<?= (int)$p['product_id'] ?> · <?= esc($p['product_name']) ?></option><?php endforeach; ?>
        </select></label>
    </div>
    <div class="field-row">
      <label class="field"><span>Discount %</span>
        <input type="number" name="discount_pct" min="0" max="100" value="0"></label>
      <label class="field"><span>Min qty (volume)</span>
        <input type="number" name="min_qty" min="0" value="0"></label>
    </div>
    <div class="adm-form-actions"><button class="btn" type="submit">Create offer</button></div>
  </form>
</div>

<div class="adm-panel">
  <table class="adm-table">
    <thead><tr><th>Name</th><th>Type</th><th>Trigger</th><th>Target</th><th class="r">Disc.</th><th class="r">Min qty</th><th>Status</th><th class="r">Actions</th></tr></thead>
    <tbody>
    <?php if (!$offers): ?>
      <tr><td colspan="8" class="adm-empty">No offers yet.</td></tr>
    <?php else: foreach ($offers as $o): ?>
      <tr>
        <td><b><?= esc($o['name']) ?></b></td>
        <td><?= esc($o['type'] ?: '—') ?></td>
        <td class="adm-muted"><?= (int)$o['trigger_product'] ? esc($pname[(int)$o['trigger_product']] ?? ('#'.$o['trigger_product'])) : 'Any' ?></td>
        <td class="adm-muted"><?= (int)$o['target_product'] ? esc($pname[(int)$o['target_product']] ?? ('#'.$o['target_product'])) : '—' ?></td>
        <td class="r"><?= (int)$o['discount_pct'] ?>%</td>
        <td class="r"><?= (int)$o['min_qty'] ?: '—' ?></td>
        <td><?= ((int)$o['active']) ? '<span class="apill ok">active</span>' : '<span class="apill neu">off</span>' ?></td>
        <td class="r adm-actions">
          <form method="post" action="/m/admin/offers.php" style="display:inline"><input type="hidden" name="csrf" value="<?= esc($csrf) ?>"><input type="hidden" name="do" value="toggle"><input type="hidden" name="id" value="<?= (int)$o['id'] ?>"><button class="abtn" type="submit"><?= ((int)$o['active'])?'Disable':'Enable' ?></button></form>
          <form method="post" action="/m/admin/offers.php" style="display:inline" onsubmit="return confirm('Delete this offer permanently?')"><input type="hidden" name="csrf" value="<?= esc($csrf) ?>"><input type="hidden" name="do" value="delete"><input type="hidden" name="id" value="<?= (int)$o['id'] ?>"><button class="abtn" type="submit">Delete</button></form>
        </td>
      </tr>
    <?php endforeach; endif; ?>
    </tbody>
  </table>
</div>
<?php admin_foot(); ?>
