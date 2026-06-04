<?php
/* Affiliates / Distributors — the MLM members (user_registration) who earn commission. */
require __DIR__.'/inc.php'; admin_guard();
function sqa($s){ return mysqli_real_escape_string(db(), (string)$s); }
$q = trim($_GET['q'] ?? ''); $p = max(1,(int)($_GET['p'] ?? 1)); $per=60; $off=($p-1)*$per;
$where = $q!=='' ? "WHERE user_id LIKE '%".sqa($q)."%' OR email LIKE '%".sqa($q)."%' OR first_name LIKE '%".sqa($q)."%' OR last_name LIKE '%".sqa($q)."%'" : '';
$total = (int)a_scalar("SELECT COUNT(*) FROM user_registration $where");
$rows  = a_rows("SELECT user_id,first_name,last_name,email,ref_id,user_rank_name,designation,registration_date FROM user_registration $where ORDER BY id DESC LIMIT $per OFFSET $off");
$pages = max(1,(int)ceil($total/$per));
admin_head('Affiliates','affiliates');
admin_pagehead('Affiliates / Distributors', $total.' distributors — your commission-earning network.');
?>
<form class="asearch" method="get"><input name="q" value="<?= esc($q) ?>" placeholder="Search name, email, ID…"><button class="btn btn-teal" type="submit">Search</button><?php if($q): ?> <a class="btn btn-out" href="/m/admin/affiliates.php">Clear</a><?php endif; ?></form>
<div class="dpanel">
  <table class="dtable"><tr><th>ID</th><th>Name</th><th>Email</th><th>Sponsor</th><th>Rank</th><th>Joined</th></tr>
  <?php if($rows): foreach($rows as $r): ?>
    <tr><td><?= esc($r['user_id']) ?></td><td><?= esc(trim($r['first_name'].' '.$r['last_name'])) ?></td><td><?= esc($r['email']) ?></td><td><?= esc($r['ref_id'] ?: '—') ?></td><td><?= esc($r['user_rank_name'] ?: $r['designation'] ?: '—') ?></td><td><?= esc($r['registration_date']) ?></td></tr>
  <?php endforeach; else: ?><tr><td colspan="6">No affiliates match.</td></tr><?php endif; ?>
  </table>
  <?php if($pages>1): ?>
  <div style="margin-top:1rem;display:flex;gap:.4rem;flex-wrap:wrap">
    <?php for($i=max(1,$p-3);$i<=min($pages,$p+3);$i++): ?>
      <a class="btn <?= $i===$p?'btn-teal':'btn-out' ?>" style="padding:.3rem .7rem;font-size:.8rem" href="?<?= $q?'q='.urlencode($q).'&':'' ?>p=<?= $i ?>"><?= $i ?></a>
    <?php endfor; ?>
  </div>
  <?php endif; ?>
</div>
<?php admin_foot(); ?>
