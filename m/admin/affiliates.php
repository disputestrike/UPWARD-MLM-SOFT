<?php
/* Approval-only partner operations. Legacy distributor status is not listed. */
require_once __DIR__.'/inc.php';
require_once __DIR__.'/../inc/partners.php';
admin_guard();

$operatorId = admin_operator_id();
if ($operatorId === '' || !admin_role_allows('admin')) {
  http_response_code(403);
  admin_head('Partners','affiliates');
  admin_pagehead('Approved partners','A named admin operator is required.');
  echo '<div class="adm-panel"><p class="adm-empty">Shared or lower-privilege sessions cannot decide partner applications.</p></div>';
  admin_foot();
  exit;
}

$msg = '';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!csrf_ok($_POST['csrf'] ?? '')) {
    $error = 'Session expired. Please retry.';
  } else {
    $profileId = (int)($_POST['profile_id'] ?? 0);
    $decision = strtolower(trim((string)($_POST['decision'] ?? '')));
    $result = partner_admin_decide($profileId, $operatorId, $decision);
    if (!$result) {
      $error = 'Decision blocked. Confirm the profile state, current legal versions, and PARTNER_APPROVAL_REF.';
    } else {
      $msg = 'Partner '.$result['partner_ref'].' is now '.$result['status'].'.';
    }
  }
}

$query = trim((string)($_GET['q'] ?? ''));
$db = db();
$rows = [];
if ($db) {
  $sql = "SELECT p.id,p.partner_ref,p.user_id,p.partner_type,p.status,p.terms_version,p.disclosure_version,
      p.terms_accepted_at,p.disclosure_accepted_at,p.approved_by,p.approved_at,p.suspended_at,p.created_at,
      TRIM(CONCAT(COALESCE(g.first_name,''),' ',COALESCE(g.last_name,''))) name,
      COALESCE(g.email,'') email,
      COALESCE(b.available,0) available,COALESCE(b.reserved,0) reserved,
      (SELECT COUNT(*) FROM m_commissions c WHERE c.partner_profile_id=p.id AND c.status='earned') earned_orders
    FROM m_partner_profiles p
    LEFT JOIN guest_registration g ON g.user_id=p.user_id
    LEFT JOIN m_partner_balances b ON b.partner_profile_id=p.id";
  if ($query !== '') {
    $sql .= " WHERE p.partner_ref LIKE ? OR p.user_id LIKE ? OR g.email LIKE ? OR g.first_name LIKE ? OR g.last_name LIKE ?";
    $stmt = mysqli_prepare($db, $sql." ORDER BY FIELD(p.status,'applied','approved','suspended','rejected'),p.id DESC LIMIT 300");
    $like = '%'.$query.'%';
    mysqli_stmt_bind_param($stmt, 'sssss', $like, $like, $like, $like, $like);
  } else {
    $stmt = mysqli_prepare($db, $sql." ORDER BY FIELD(p.status,'applied','approved','suspended','rejected'),p.id DESC LIMIT 300");
  }
  if ($stmt && mysqli_stmt_execute($stmt)) {
    $result = mysqli_stmt_get_result($stmt);
    while ($row = mysqli_fetch_assoc($result)) $rows[] = $row;
  }
}

admin_head('Partners','affiliates');
admin_pagehead('Approved partners','Application, acceptance, approval, suspension, earnings, and reserve state.');
if ($msg) echo '<div class="auth-alert adm-ok" style="margin-bottom:1rem">'.esc($msg).'</div>';
if ($error) echo '<div class="auth-alert" style="margin-bottom:1rem">'.esc($error).'</div>';
?>
<form class="asearch" method="get"><input name="q" value="<?= esc($query) ?>" placeholder="Search partner, account, or email"><button class="btn btn-teal" type="submit">Search</button><?php if($query): ?><a class="btn btn-out" href="/m/admin/affiliates.php">Clear</a><?php endif; ?></form>
<div class="dpanel">
  <table class="dtable"><tr><th>Partner</th><th>Account</th><th>Acceptance</th><th>Status</th><th>Balance</th><th>Decision</th></tr>
    <?php if ($rows): foreach ($rows as $row): ?><tr>
      <td><b><?= esc($row['partner_ref']) ?></b><br><span class="adm-muted"><?= esc($row['partner_type']) ?></span></td>
      <td><?= esc($row['name'] ?: $row['user_id']) ?><br><span class="adm-muted"><?= esc($row['email']) ?></span></td>
      <td><span class="adm-muted">terms <?= esc($row['terms_version']) ?></span><br><span class="adm-muted">disclosure <?= esc($row['disclosure_version']) ?></span></td>
      <td><?= a_pill($row['status']) ?>
        <?php if ($row['approved_by'] !== ''): ?><br><span class="adm-muted">by <?= esc($row['approved_by']) ?></span><?php endif; ?>
      </td>
      <td><?= money($row['available']) ?> available<br><span class="adm-muted"><?= money($row['reserved']) ?> reserved · <?= (int)$row['earned_orders'] ?> earned orders</span></td>
      <td>
        <?php if ($row['status'] === 'applied'): ?>
          <form method="post" action="/m/admin/affiliates.php" style="display:flex;gap:.35rem">
            <input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>"><input type="hidden" name="profile_id" value="<?= (int)$row['id'] ?>">
            <button class="abtn ok" name="decision" value="approve" type="submit">Approve</button>
            <button class="abtn bad" name="decision" value="reject" type="submit">Reject</button>
          </form>
        <?php elseif ($row['status'] === 'approved'): ?>
          <form method="post" action="/m/admin/affiliates.php" onsubmit="return confirm('Suspend this partner and stop new attribution?')">
            <input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>"><input type="hidden" name="profile_id" value="<?= (int)$row['id'] ?>">
            <button class="abtn bad" name="decision" value="suspend" type="submit">Suspend</button>
          </form>
        <?php else: ?><span class="adm-muted">No action</span><?php endif; ?>
      </td>
    </tr><?php endforeach; else: ?><tr><td colspan="6">No partner profiles.</td></tr><?php endif; ?>
  </table>
</div>
<?php admin_foot(); ?>
