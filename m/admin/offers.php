<?php
/* Admin offers: create, edit, enable/disable, and delete promotional offers. */
require_once __DIR__.'/inc.php';
require_once __DIR__.'/../inc/offers.php';
admin_guard();

$msg = '';
$msgClass = 'ok';

function admin_offer_type(string $type): string {
  return function_exists('offer_type_normalize') ? offer_type_normalize($type) : '';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!csrf_ok($_POST['csrf'] ?? '')) {
    $msg = 'Session expired - please retry.'; $msgClass = 'bad';
  } else {
    $do = $_POST['do'] ?? '';
    $l  = db();
    if ($l && ($do === 'add' || $do === 'edit')) {
      $oid  = (int)($_POST['id'] ?? 0);
      $type = admin_offer_type($_POST['type'] ?? '');
      $name = trim((string)($_POST['name'] ?? ''));
      $trig = max(0, (int)($_POST['trigger_product'] ?? 0));
      $targ = max(0, (int)($_POST['target_product'] ?? 0));
      $pct  = max(0, min(100, (int)($_POST['discount_pct'] ?? 0)));
      $minq = max(0, (int)($_POST['min_qty'] ?? 0));
      if ($name === '') { $msg = 'Give the offer a name.'; $msgClass = 'bad'; }
      elseif ($type === '') { $msg = 'Choose a valid offer type.'; $msgClass = 'bad'; }
      elseif ($type === 'qty_break' && ($minq < 1 || $pct < 1)) { $msg = 'Quantity breaks need a minimum quantity and discount.'; $msgClass = 'bad'; }
      elseif ($type === 'routine' && ($minq < 2 || $pct < 1 || $pct > 50)) { $msg = 'Routine savings need a minimum of 2 units and a discount between 1 and 50%.'; $msgClass = 'bad'; }
      elseif ($type === 'cross_sell' && $targ < 1) { $msg = 'Cross-sell offers need a target product.'; $msgClass = 'bad'; }
      elseif ($do === 'add') {
        $st = mysqli_prepare($l, "INSERT INTO m_offers (type,name,trigger_product,target_product,discount_pct,min_qty,active) VALUES (?,?,?,?,?,?,1)");
        mysqli_stmt_bind_param($st, 'ssiiii', $type, $name, $trig, $targ, $pct, $minq);
        if (mysqli_stmt_execute($st)) { header('Location: /m/admin/offers.php?saved=1'); exit; }
        $msg = 'Could not create offer.'; $msgClass = 'bad';
      } elseif ($oid > 0) {
        $st = mysqli_prepare($l, "UPDATE m_offers SET type=?,name=?,trigger_product=?,target_product=?,discount_pct=?,min_qty=? WHERE id=?");
        mysqli_stmt_bind_param($st, 'ssiiiii', $type, $name, $trig, $targ, $pct, $minq, $oid);
        if (mysqli_stmt_execute($st)) { header('Location: /m/admin/offers.php?saved=1'); exit; }
        $msg = 'Could not update offer.'; $msgClass = 'bad';
      }
    } elseif ($l && $do === 'toggle') {
      $oid = (int)($_POST['id'] ?? 0);
      if ($oid > 0) {
        $st = mysqli_prepare($l, 'UPDATE m_offers SET active=1-active WHERE id=?');
        mysqli_stmt_bind_param($st, 'i', $oid); mysqli_stmt_execute($st);
      }
      header('Location: /m/admin/offers.php'); exit;
    } elseif ($l && $do === 'delete') {
      $oid = (int)($_POST['id'] ?? 0);
      if ($oid > 0) {
        $st = mysqli_prepare($l, 'DELETE FROM m_offers WHERE id=?');
        mysqli_stmt_bind_param($st, 'i', $oid); mysqli_stmt_execute($st);
      }
      header('Location: /m/admin/offers.php'); exit;
    }
  }
}
if (isset($_GET['saved'])) $msg = 'Offer saved.';

$offers = a_rows("SELECT * FROM m_offers ORDER BY id DESC LIMIT 300");
$prods = a_rows("SELECT product_id,product_name FROM eshop_products WHERE product_name<>'' AND product_name<>'aa' ORDER BY product_name ASC");
$pname = []; foreach ($prods as $p) $pname[(int)$p['product_id']] = $p['product_name'];
$csrf = csrf_token();
$types = ['upsell'=>'Upsell','cross_sell'=>'Cross-sell','bundle'=>'Bundle','qty_break'=>'Quantity break (one product)','routine'=>'Routine saving (mix any products)'];

admin_head('Offers', 'offers');
admin_pagehead('Offers', count($offers).' configured. Upsells, cross-sells, quantity breaks and routine savings.');
if ($msg) echo '<div class="auth-alert '.($msgClass==='ok'?'adm-ok':'').'">'.esc($msg).'</div>';

function offer_product_select(array $prods, string $name, int $selected, string $none): void { ?>
  <select name="<?= esc($name) ?>">
    <option value="0"><?= esc($none) ?></option>
    <?php foreach ($prods as $p): ?><option value="<?= (int)$p['product_id'] ?>" <?= $selected===(int)$p['product_id']?'selected':'' ?>>#<?= (int)$p['product_id'] ?> - <?= esc($p['product_name']) ?></option><?php endforeach; ?>
  </select>
<?php } ?>

<div class="adm-panel adm-form">
  <h2 class="adm-panel-h">Create an offer</h2>
  <form method="post" action="/m/admin/offers.php">
    <input type="hidden" name="csrf" value="<?= esc($csrf) ?>">
    <input type="hidden" name="do" value="add">
    <div class="field-row">
      <label class="field"><span>Name</span><input type="text" name="name" required></label>
      <label class="field"><span>Type</span><select name="type"><?php foreach ($types as $k=>$v): ?><option value="<?= esc($k) ?>"><?= esc($v) ?></option><?php endforeach; ?></select></label>
    </div>
    <div class="field-row">
      <label class="field"><span>Trigger product</span><?php offer_product_select($prods, 'trigger_product', 0, '- Any -'); ?></label>
      <label class="field"><span>Target / offered product</span><?php offer_product_select($prods, 'target_product', 0, '- None -'); ?></label>
    </div>
    <div class="field-row">
      <label class="field"><span>Discount %</span><input type="number" name="discount_pct" min="0" max="100" value="0"></label>
      <label class="field"><span>Min qty</span><input type="number" name="min_qty" min="0" value="0"></label>
    </div>
    <div class="adm-form-actions"><button class="btn" type="submit">Create offer</button></div>
  </form>
</div>

<div class="adm-panel">
  <table class="adm-table">
    <thead><tr><th>Name / Edit</th><th>Status</th><th class="r">Actions</th></tr></thead>
    <tbody>
    <?php if (!$offers): ?>
      <tr><td colspan="3" class="adm-empty">No offers yet.</td></tr>
    <?php else: foreach ($offers as $o): $type = admin_offer_type((string)$o['type']); ?>
      <tr>
        <td>
          <form method="post" action="/m/admin/offers.php" class="adm-form" style="margin:0">
            <input type="hidden" name="csrf" value="<?= esc($csrf) ?>">
            <input type="hidden" name="do" value="edit">
            <input type="hidden" name="id" value="<?= (int)$o['id'] ?>">
            <div class="field-row">
              <label class="field"><span>Name</span><input name="name" value="<?= esc($o['name']) ?>" required></label>
              <label class="field"><span>Type</span><select name="type"><?php foreach ($types as $k=>$v): ?><option value="<?= esc($k) ?>" <?= $type===$k?'selected':'' ?>><?= esc($v) ?></option><?php endforeach; ?></select></label>
            </div>
            <div class="field-row">
              <label class="field"><span>Trigger</span><?php offer_product_select($prods, 'trigger_product', (int)$o['trigger_product'], '- Any -'); ?></label>
              <label class="field"><span>Target</span><?php offer_product_select($prods, 'target_product', (int)$o['target_product'], '- None -'); ?></label>
            </div>
            <div class="field-row">
              <label class="field"><span>Discount %</span><input type="number" name="discount_pct" min="0" max="100" value="<?= (int)$o['discount_pct'] ?>"></label>
              <label class="field"><span>Min qty</span><input type="number" name="min_qty" min="0" value="<?= (int)$o['min_qty'] ?>"></label>
            </div>
            <button class="abtn ok" type="submit">Save</button>
            <span class="adm-muted">Trigger: <?= (int)$o['trigger_product'] ? esc($pname[(int)$o['trigger_product']] ?? ('#'.$o['trigger_product'])) : 'Any' ?>; Target: <?= (int)$o['target_product'] ? esc($pname[(int)$o['target_product']] ?? ('#'.$o['target_product'])) : '-' ?></span>
          </form>
        </td>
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
