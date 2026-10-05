<?php
/* Admin claims — the COMPLIANCE CLAIMS REGISTRY.
   Every marketing/health-adjacent claim is logged here and must be human-approved
   before it may appear on the storefront. Approve/reject records reviewer + timestamp.
   Wellness language only — no disease/medical claims; FDA disclaimer stays intact. */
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
      $claim = trim($_POST['claim'] ?? '');
      $pid   = (int)($_POST['product_id'] ?? 0);
      $cat   = trim($_POST['category'] ?? '');
      $evi   = trim($_POST['evidence'] ?? '');
      $plc   = trim($_POST['placement'] ?? '');
      if ($claim === '') { $msg = 'Enter the claim text.'; $msgClass = 'bad'; }
      else {
        $st = mysqli_prepare($l, "INSERT INTO m_claims (claim, product_id, category, evidence, placement, status) VALUES (?,?,?,?,?, 'pending')");
        mysqli_stmt_bind_param($st, 'sisss', $claim, $pid, $cat, $evi, $plc);
        if (mysqli_stmt_execute($st)) { $msg = 'Claim added to the registry (pending review).'; }
        else { $msg = 'Could not add claim — please try again.'; $msgClass = 'bad'; }
      }
    } elseif ($do === 'approve' || $do === 'reject') {
      $cid = (int)($_POST['id'] ?? 0);
      $new = $do === 'approve' ? 'approved' : 'rejected';
      if ($cid > 0) {
        $reviewer = function_exists('admin_operator_id') ? (admin_operator_id() ?: 'legacy-admin') : 'legacy-admin';
        $st = mysqli_prepare($l, "UPDATE m_claims SET status=?, reviewer=?, reviewed_at=NOW() WHERE id=?");
        mysqli_stmt_bind_param($st, 'ssi', $new, $reviewer, $cid); @mysqli_stmt_execute($st);
      }
    }
  }
  if ($msg === '') { header('Location: /m/admin/claims.php'); exit; }
}

$claims = a_rows("SELECT * FROM m_claims ORDER BY (status='pending') DESC, id DESC LIMIT 300");
$counts = [];
foreach (a_rows("SELECT status, COUNT(*) c FROM m_claims GROUP BY status") as $r) $counts[$r['status']] = (int)$r['c'];
$pending = $counts['pending'] ?? 0;
$prods = a_rows("SELECT product_id,product_name FROM eshop_products WHERE product_name<>'' AND product_name<>'aa' ORDER BY product_name ASC");
$csrf = csrf_token();

admin_head('Claims', 'claims');
admin_pagehead('Compliance claims registry', $pending.' pending. This is the human approval gate — a claim may only appear on the storefront once approved here.');
if ($msg) echo '<div class="auth-alert '.($msgClass==='ok'?'adm-ok':'').'">'.esc($msg).'</div>';
?>

<div class="adm-panel adm-form">
  <h2 class="adm-panel-h">Add a claim for review</h2>
  <form method="post" action="/m/admin/claims.php">
    <input type="hidden" name="csrf" value="<?= esc($csrf) ?>">
    <input type="hidden" name="do" value="add">
    <label class="field"><span>Claim (exact wording)</span>
      <textarea name="claim" rows="2" placeholder="e.g. Supports healthy energy levels*" required></textarea></label>
    <div class="field-row">
      <label class="field"><span>Product</span>
        <select name="product_id">
          <option value="0">— None / general —</option>
          <?php foreach ($prods as $p): ?>
            <option value="<?= (int)$p['product_id'] ?>">#<?= (int)$p['product_id'] ?> · <?= esc($p['product_name']) ?></option>
          <?php endforeach; ?>
        </select></label>
      <label class="field"><span>Category</span>
        <input type="text" name="category" placeholder="e.g. energy, gut, structure-function"></label>
    </div>
    <div class="field-row">
      <label class="field"><span>Placement (where it will appear)</span>
        <input type="text" name="placement" placeholder="e.g. PDP hero, email, ad"></label>
      <label class="field"><span>Evidence / substantiation</span>
        <input type="text" name="evidence" placeholder="study, citation, or internal note"></label>
    </div>
    <div class="adm-form-actions"><button class="btn" type="submit">Add to registry</button></div>
    <p class="adm-note">Keep to wellness, structure/function language. No disease, cure, or treatment claims. The “*These statements have not been evaluated by the FDA…” disclaimer must remain on every page that uses an approved claim.</p>
  </form>
</div>

<div class="adm-panel">
  <div class="adm-panel-bar"><h2 class="adm-panel-h">Registry</h2><span class="adm-muted"><?= (int)($counts['approved']??0) ?> approved · <?= (int)($counts['rejected']??0) ?> rejected · <?= (int)$pending ?> pending</span></div>
  <table class="adm-table">
    <thead><tr><th>Claim</th><th>Product</th><th>Category</th><th>Evidence</th><th>Status</th><th>Reviewer</th><th class="r">Actions</th></tr></thead>
    <tbody>
    <?php if (!$claims): ?>
      <tr><td colspan="7" class="adm-empty">No claims logged yet.</td></tr>
    <?php else: foreach ($claims as $c): ?>
      <tr>
        <td style="max-width:280px"><?= esc($c['claim']) ?><?php if (!empty($c['placement'])): ?><br><span class="adm-muted"><?= esc($c['placement']) ?></span><?php endif; ?></td>
        <td class="adm-muted"><?= ((int)$c['product_id'])? '#'.(int)$c['product_id'] : '—' ?></td>
        <td><?= esc($c['category'] ?: '—') ?></td>
        <td style="max-width:200px"><span class="adm-muted"><?= esc($c['evidence'] ?: '—') ?></span></td>
        <td><?= a_pill($c['status']) ?></td>
        <td class="adm-muted"><?= $c['reviewer']? esc($c['reviewer']).'<br>'.esc($c['reviewed_at']) : '—' ?></td>
        <td class="r adm-actions">
          <?php if ($c['status'] !== 'approved'): ?>
          <form method="post" action="/m/admin/claims.php"><input type="hidden" name="csrf" value="<?= esc($csrf) ?>"><input type="hidden" name="do" value="approve"><input type="hidden" name="id" value="<?= (int)$c['id'] ?>"><button class="abtn ok" type="submit">Approve</button></form>
          <?php endif; ?>
          <?php if ($c['status'] !== 'rejected'): ?>
          <form method="post" action="/m/admin/claims.php"><input type="hidden" name="csrf" value="<?= esc($csrf) ?>"><input type="hidden" name="do" value="reject"><input type="hidden" name="id" value="<?= (int)$c['id'] ?>"><button class="abtn bad" type="submit">Reject</button></form>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; endif; ?>
    </tbody>
  </table>
</div>
<?php admin_foot(); ?>
