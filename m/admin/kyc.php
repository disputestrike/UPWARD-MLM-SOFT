<?php
require_once __DIR__.'/inc.php'; admin_guard();
/* KYC review (photo ID, proof of address; approve / reject with a reason) and payout-account
   verification (bank account in the Brand Partner's own name; checked by one operator and
   verified by a different one while two-person review is on). Finance and admin roles.
   Bank lists per country and the KYC/payout settings (admin role) are on their own tabs. */
if (!admin_role_allows(['finance', 'admin'])) { http_response_code(403); exit('Finance or admin role required.'); }
$db = db();
$operator = admin_operator_id();
$role = admin_operator_role();
$isAdmin = $role === 'admin';

/* Private document viewer: KYC and payout files only; every view is audited. */
if (isset($_GET['file'])) {
    $file = support_file_by_ref($db, (string)$_GET['file']);
    if (!$file || !support_file_staff_can_view($file, $role) || $file['purpose'] === 'ticket' || !support_person_visible($db, (string)$file['person_ref'])) { http_response_code(404); exit('File not found.'); }
    support_audit($db, 'file', (int)$file['id'], (string)$file['person_ref'], 'viewed', 'staff', $operator, (string)$file['purpose']);
    support_file_send($file);
}

$msg = '';
$error = '';
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $act = (string)($_POST['act'] ?? '');
    $id = (int)($_POST['id'] ?? 0);
    $reason = (string)($_POST['reason'] ?? '');
    $result = null;
    $targetPerson = '';
    if (in_array($act, ['kyc_approve', 'kyc_reject'], true) || str_starts_with($act, 'payout_')) {
        $table = str_starts_with($act, 'kyc_') ? 'm_kyc_documents' : 'm_payout_profiles';
        $tp = $db->prepare("SELECT person_ref FROM {$table} WHERE id=? LIMIT 1");
        $tp->bind_param('i', $id); $tp->execute();
        $targetPerson = (string)($tp->get_result()->fetch_assoc()['person_ref'] ?? '');
    }
    if (!csrf_ok($_POST['csrf'] ?? '')) {
        $error = 'Session expired. Please retry.';
    } elseif ($targetPerson !== '' && !support_person_visible($db, $targetPerson)) {
        $error = 'Record not found.';
    } elseif ($act === 'kyc_approve') {
        $result = kyc_review($db, $id, 'approved', $reason, $operator);
    } elseif ($act === 'kyc_reject') {
        $result = kyc_review($db, $id, 'rejected', $reason, $operator);
    } elseif (in_array($act, ['payout_check', 'payout_verify', 'payout_reject'], true)) {
        $result = payout_profile_review($db, $id, substr($act, 7), $operator, $reason);
    } elseif ($act === 'payout_revoke') {
        $result = payout_profile_revoke($db, $id, $operator, $reason);
    } elseif ($act === 'bank_save') {
        $result = payout_bank_save($db, $id, (string)($_POST['country_code'] ?? ''), (string)($_POST['bank_name'] ?? ''), (string)($_POST['bank_code'] ?? ''), !empty($_POST['enabled']), $operator);
    } elseif ($act === 'settings') {
        $result = $isAdmin
            ? support_settings_save($db, [
                'kyc_require_address' => (string)($_POST['kyc_require_address'] ?? '0'),
                'payout_profile_requires_kyc' => (string)($_POST['payout_profile_requires_kyc'] ?? '0'),
                'payout_profile_two_person' => (string)($_POST['payout_profile_two_person'] ?? '0'),
            ], $operator, $reason)
            : ['ok' => false, 'message' => 'Only the admin role can change these settings.'];
    } else {
        $error = 'Unknown action.';
    }
    if (is_array($result)) { if ($result['ok']) $msg = $result['message']; else $error = $result['message']; }
}

$settings = support_settings();
$tab = (string)($_GET['tab'] ?? 'kyc');
if (!in_array($tab, ['kyc', 'payout', 'banks', 'partner', 'settings'], true) || ($tab === 'settings' && !$isAdmin)) $tab = 'kyc';
$q = trim((string)($_GET['q'] ?? ''));
$when = static fn($value) => $value ? esc(date('M j, Y H:i', strtotime((string)$value))) : '&mdash;';
$fileLink = static fn($ref, $label) => $ref ? '<a class="adm-link" href="/m/admin/kyc.php?file='.esc(rawurlencode((string)$ref)).'" target="_blank" rel="noopener">'.esc($label).'</a>' : '<span class="adm-muted">No file</span>';
$partnerLink = static fn($row) => '<a class="adm-link" href="/m/admin/kyc.php?tab=partner&amp;person='.esc(rawurlencode((string)$row['person_ref'])).'">'.esc(($row['display_name'] ?? '') ?: 'Brand Partner').'</a><br><span class="adm-muted">'.esc(($row['legacy_distributor_id'] ?? '') ?: $row['person_ref']).'</span>';
$docLabel = static function (array $row): string {
    $type = KYC_DOC_TYPES[(string)$row['doc_type']] ?? null;
    return $type ? $type['label'].' · '.($type['subtypes'][(string)$row['doc_subtype']] ?? $row['doc_subtype']) : (string)$row['doc_type'];
};
$hidden = static fn(string $act, int $id) => '<input type="hidden" name="csrf" value="'.esc(csrf_token()).'"><input type="hidden" name="act" value="'.esc($act).'"><input type="hidden" name="id" value="'.$id.'">';
$kycCounts = kyc_counts($db);
$payoutCounts = payout_profile_counts($db);

admin_head('KYC & payout accounts', 'kyc');
admin_pagehead('KYC & payout accounts', 'Check Brand Partner identity documents and the bank account each partner is paid into. No BVN, NIN or other identity number is collected.');
if ($msg) echo '<div class="auth-alert adm-ok">'.esc($msg).'</div>';
if ($error) echo '<div class="auth-alert">'.esc($error).'</div>';
?>
<div class="adm-filters">
  <a href="/m/admin/kyc.php"<?= $tab === 'kyc' ? ' class="on"' : '' ?>>KYC documents <span class="adm-count"><?= (int)$kycCounts['pending'] ?></span></a>
  <a href="/m/admin/kyc.php?tab=payout"<?= $tab === 'payout' ? ' class="on"' : '' ?>>Payout accounts <span class="adm-count"><?= (int)($payoutCounts['pending'] + $payoutCounts['checked']) ?></span></a>
  <a href="/m/admin/kyc.php?tab=banks"<?= $tab === 'banks' ? ' class="on"' : '' ?>>Bank lists</a>
  <?php if ($isAdmin): ?><a href="/m/admin/kyc.php?tab=settings"<?= $tab === 'settings' ? ' class="on"' : '' ?>>Settings</a><?php endif; ?>
</div>
<form method="get" class="asearch"><input type="hidden" name="tab" value="<?= esc($tab === 'payout' ? 'payout' : 'kyc') ?>"><input name="q" value="<?= esc($q) ?>" placeholder="Member ID or name"><?php if ($tab === 'payout' || $tab === 'kyc'): ?><input type="hidden" name="status" value="<?= esc((string)($_GET['status'] ?? '')) ?>"><?php endif; ?><button class="btn btn-out">Find</button></form>
<?php

if ($tab === 'kyc') {
    $status = (string)($_GET['status'] ?? 'pending');
    if (!in_array($status, ['pending', 'approved', 'rejected', 'superseded'], true)) $status = 'pending';
    $rows = array_values(array_filter(kyc_queue($db, $status, 200, $q), static fn($r) => support_person_visible($db, (string)$r['person_ref'])));
    ?>
    <div class="adm-filters">
      <?php foreach (['pending' => 'Waiting for review', 'approved' => 'Approved', 'rejected' => 'Rejected', 'superseded' => 'Replaced'] as $key => $label): ?>
        <a href="/m/admin/kyc.php?status=<?= esc($key) ?><?= $q !== '' ? '&amp;q='.esc(rawurlencode($q)) : '' ?>"<?= $status === $key ? ' class="on"' : '' ?>><?= esc($label) ?></a>
      <?php endforeach; ?>
    </div>
    <div class="adm-panel"><table class="adm-table">
      <tr><th>Brand Partner</th><th>Document</th><th>Submitted</th><th>Status</th><th>Decision</th></tr>
      <?php if (!$rows): ?><tr><td colspan="5" class="adm-empty">No documents here.</td></tr>
      <?php else: foreach ($rows as $row): ?>
        <tr>
          <td><?= $partnerLink($row) ?></td>
          <td><?= esc($docLabel($row)) ?><br><?= $fileLink($row['file_ref'], 'View document') ?></td>
          <td><?= $when($row['submitted_at']) ?></td>
          <td><?= a_pill($row['status']) ?><?php if ($row['reviewed_by'] !== ''): ?><br><span class="adm-muted"><?= esc($row['reviewed_by']) ?> &middot; <?= $when($row['reviewed_at']) ?></span><?php endif; ?></td>
          <td>
            <?php if ($row['status'] === 'pending'): ?>
              <form method="post" style="display:grid;gap:.35rem;min-width:240px"><?= $hidden('kyc_approve', (int)$row['id']) ?><button class="btn btn-teal">Approve</button></form>
              <form method="post" style="display:grid;gap:.35rem;min-width:240px;margin-top:.4rem"><?= $hidden('kyc_reject', (int)$row['id']) ?><input name="reason" maxlength="255" placeholder="Reason the partner will read" required minlength="5"><button class="btn btn-out">Reject</button></form>
            <?php else: ?><span class="adm-muted"><?= esc($row['reason'] ?: '—') ?></span><?php endif; ?>
          </td>
        </tr>
      <?php endforeach; endif; ?>
    </table></div>
    <div class="adm-note">KYC is complete when <?= $settings['kyc_require_address'] ? 'both a photo ID and a proof of address are' : 'a photo ID is' ?> approved. A rejected document needs a reason; the partner is emailed the decision and can upload a new copy.</div>
    <?php
} elseif ($tab === 'payout') {
    $status = (string)($_GET['status'] ?? 'open');
    if (!in_array($status, ['open', 'verified', 'rejected', 'revoked', 'superseded'], true)) $status = 'open';
    $rows = array_values(array_filter(payout_profile_queue($db, $status, 200, $q), static fn($r) => support_person_visible($db, (string)$r['person_ref'])));
    ?>
    <div class="adm-filters">
      <?php foreach (['open' => 'Waiting for review', 'verified' => 'Verified', 'rejected' => 'Rejected', 'revoked' => 'Withdrawn', 'superseded' => 'Replaced'] as $key => $label): ?>
        <a href="/m/admin/kyc.php?tab=payout&amp;status=<?= esc($key) ?><?= $q !== '' ? '&amp;q='.esc(rawurlencode($q)) : '' ?>"<?= $status === $key ? ' class="on"' : '' ?>><?= esc($label) ?></a>
      <?php endforeach; ?>
    </div>
    <div class="adm-panel"><table class="adm-table">
      <tr><th>Brand Partner</th><th>Bank account</th><th>Name check</th><th>Nominee</th><th>Status</th><th>Decision</th></tr>
      <?php if (!$rows): ?><tr><td colspan="6" class="adm-empty">No payout accounts here.</td></tr>
      <?php else: foreach ($rows as $row):
          $match = payout_name_match((string)($row['display_name'] ?? ''), (string)$row['account_name']);
          $kyc = kyc_status($db, (string)$row['person_ref']); ?>
        <tr>
          <td><?= $partnerLink($row) ?><br><span class="adm-muted">KYC: <?= esc($kyc) ?></span></td>
          <td><b><?= esc($row['account_name']) ?></b><br><?= esc($row['account_number']) ?><br><span class="adm-muted"><?= esc($row['bank_name'].($row['bank_code'] !== '' ? ' ('.$row['bank_code'].')' : '').' · '.$row['country_code']) ?></span><?php if ($row['proof_file_id']): $proof = support_file_get($db, (int)$row['proof_file_id']); ?><br><?= $fileLink($proof['file_ref'] ?? '', 'View bank proof') ?><?php endif; ?></td>
          <td><?= (int)round($match * 100) ?>% of the registered name<br><span class="adm-muted"><?= esc((string)($row['display_name'] ?? '')) ?></span></td>
          <td><?= $row['nominee_name'] !== '' ? esc($row['nominee_name']).'<br><span class="adm-muted">'.esc($row['nominee_relationship'].($row['nominee_phone'] !== '' ? ' · '.$row['nominee_phone'] : '')).'</span>' : '<span class="adm-muted">None named</span>' ?></td>
          <td><?= a_pill($row['status']) ?><br><span class="adm-muted"><?= esc($row['profile_ref']) ?> &middot; <?= $when($row['submitted_at']) ?></span>
            <?php if ($row['checked_by'] !== ''): ?><br><span class="adm-muted">Checked by <?= esc($row['checked_by']) ?></span><?php endif; ?>
            <?php if ($row['verified_by'] !== ''): ?><br><span class="adm-muted">Verified by <?= esc($row['verified_by']) ?> &middot; <?= $when($row['verified_at']) ?></span><?php endif; ?>
            <?php if ($row['reason'] !== ''): ?><br><span class="adm-muted"><?= esc($row['reason']) ?></span><?php endif; ?></td>
          <td style="min-width:240px">
            <?php if ($row['status'] === 'pending' && $settings['payout_profile_two_person']): ?>
              <form method="post" style="display:grid;gap:.35rem"><?= $hidden('payout_check', (int)$row['id']) ?><button class="btn btn-teal">Mark checked</button></form>
            <?php elseif (($row['status'] === 'checked' || ($row['status'] === 'pending' && !$settings['payout_profile_two_person']))): ?>
              <?php if ($row['status'] === 'checked' && hash_equals((string)$row['checked_by'], $operator)): ?><span class="adm-muted">A different operator must verify the account you checked.</span>
              <?php else: ?><form method="post" style="display:grid;gap:.35rem"><?= $hidden('payout_verify', (int)$row['id']) ?><button class="btn btn-teal">Verify account</button></form><?php endif; ?>
            <?php endif; ?>
            <?php if (in_array($row['status'], ['pending', 'checked'], true)): ?>
              <form method="post" style="display:grid;gap:.35rem;margin-top:.4rem"><?= $hidden('payout_reject', (int)$row['id']) ?><input name="reason" maxlength="255" placeholder="Reason the partner will read" required minlength="5"><button class="btn btn-out">Reject</button></form>
            <?php elseif ($row['status'] === 'verified'): ?>
              <form method="post" style="display:grid;gap:.35rem"><?= $hidden('payout_revoke', (int)$row['id']) ?><input name="reason" maxlength="255" placeholder="Why it can no longer be used" required minlength="5"><button class="btn btn-out">Withdraw account</button></form>
            <?php else: ?><span class="adm-muted">&mdash;</span><?php endif; ?>
          </td>
        </tr>
      <?php endforeach; endif; ?>
    </table></div>
    <div class="adm-note">Commission is only paid into an account in the Brand Partner's own name. Compare the account name with the registered name and the bank proof before checking it.
      <?= $settings['payout_profile_two_person'] ? 'Two-person review is on: one operator marks the account checked and a different operator verifies it.' : 'Two-person review is off: one operator verifies.' ?>
      <?= $settings['payout_profile_requires_kyc'] ? 'KYC must be approved first.' : '' ?>
      A verified account stays in force until a newer one is verified or it is withdrawn.</div>
    <?php
} elseif ($tab === 'banks') {
    $banks = payout_banks_all($db);
    $countries = countries_all();
    ?>
    <div class="adm-panel" style="margin-bottom:18px">
      <div class="adm-panel-h">Add a bank</div>
      <form method="post" class="adm-form" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:.6rem;align-items:end">
        <?= $hidden('bank_save', 0) ?>
        <label class="field"><span>Country</span><select name="country_code"><?php foreach ($countries as $country): ?><option value="<?= esc($country['country_code']) ?>"><?= esc($country['name'].' ('.$country['country_code'].')') ?></option><?php endforeach; ?></select></label>
        <label class="field"><span>Bank name</span><input name="bank_name" maxlength="120" required></label>
        <label class="field"><span>Bank or sort code</span><input name="bank_code" maxlength="40"></label>
        <label class="field" style="display:flex;gap:.4rem;align-items:center"><input type="checkbox" name="enabled" value="1" checked style="width:auto"> Shown to partners</label>
        <div class="adm-form-actions"><button class="btn btn-teal">Add bank</button></div>
      </form>
      <p class="adm-muted" style="margin-top:.6rem">Partners in a country with a bank list must pick from it. In a country with no list they type the bank name and routing/sort/SWIFT code.</p>
    </div>
    <div class="adm-panel"><table class="adm-table">
      <tr><th>Country</th><th>Bank</th><th>Code</th><th>Shown</th><th></th></tr>
      <?php if (!$banks): ?><tr><td colspan="5" class="adm-empty">No banks listed.</td></tr>
      <?php else: foreach ($banks as $bank): $formId = 'bank-'.(int)$bank['id']; ?>
        <tr>
          <td><select name="country_code" form="<?= $formId ?>"><?php foreach ($countries as $country): ?><option value="<?= esc($country['country_code']) ?>"<?= $country['country_code'] === $bank['country_code'] ? ' selected' : '' ?>><?= esc($country['country_code']) ?></option><?php endforeach; ?></select></td>
          <td><input name="bank_name" form="<?= $formId ?>" value="<?= esc($bank['bank_name']) ?>" maxlength="120" required></td>
          <td><input name="bank_code" form="<?= $formId ?>" value="<?= esc($bank['bank_code']) ?>" maxlength="40" style="max-width:110px"></td>
          <td><input type="checkbox" name="enabled" value="1" form="<?= $formId ?>"<?= (int)$bank['enabled'] === 1 ? ' checked' : '' ?>></td>
          <td><form method="post" id="<?= $formId ?>"><?= $hidden('bank_save', (int)$bank['id']) ?><button class="btn btn-out">Save</button></form><span class="adm-muted"><?= esc($bank['updated_by']) ?></span></td>
        </tr>
      <?php endforeach; endif; ?>
    </table></div>
    <?php
} elseif ($tab === 'settings') {
    ?>
    <div class="adm-panel">
      <div class="adm-panel-h">KYC and payout-account settings</div>
      <form method="post" class="adm-form">
        <?= $hidden('settings', 0) ?>
        <label class="field" style="display:flex;gap:.5rem;align-items:center"><input type="hidden" name="kyc_require_address" value="0"><input type="checkbox" name="kyc_require_address" value="1" style="width:auto"<?= $settings['kyc_require_address'] ? ' checked' : '' ?>> KYC needs a proof of address as well as a photo ID</label>
        <label class="field" style="display:flex;gap:.5rem;align-items:center"><input type="hidden" name="payout_profile_requires_kyc" value="0"><input type="checkbox" name="payout_profile_requires_kyc" value="1" style="width:auto"<?= $settings['payout_profile_requires_kyc'] ? ' checked' : '' ?>> A payout account can only be verified after KYC is approved</label>
        <label class="field" style="display:flex;gap:.5rem;align-items:center"><input type="hidden" name="payout_profile_two_person" value="0"><input type="checkbox" name="payout_profile_two_person" value="1" style="width:auto"<?= $settings['payout_profile_two_person'] ? ' checked' : '' ?>> Two-person review: a different operator verifies the account another operator checked</label>
        <label class="field"><span>Reason for the change (kept in the settings audit)</span><input name="reason" maxlength="255" required minlength="5"></label>
        <div class="adm-form-actions"><button class="btn btn-teal">Save settings</button></div>
      </form>
      <?php $recent = settings_audit_recent(15, 'support.'); if ($recent): ?>
        <table class="adm-table" style="margin-top:14px"><tr><th>When</th><th>Setting</th><th>Change</th><th>By</th></tr>
        <?php foreach ($recent as $entry): ?><tr><td><?= $when($entry['changed_at']) ?></td><td><?= esc($entry['setting_key']) ?></td><td><span class="adm-muted"><?= esc((string)$entry['old_value_json']) ?> &rarr;</span> <?= esc((string)$entry['new_value_json']) ?></td><td><?= esc($entry['changed_by']) ?><br><span class="adm-muted"><?= esc($entry['reason']) ?></span></td></tr><?php endforeach; ?>
        </table>
      <?php endif; ?>
    </div>
    <?php if (support_upload_dir_is_temporary()): ?><div class="adm-note">Documents are being stored in the server's temporary folder and can be lost on redeploy. Set <code class="adm-code">SUPPORT_UPLOAD_DIR</code> (or <code class="adm-code">UPLOAD_DIR</code>) to a persistent private volume.</div><?php endif; ?>
    <?php
} else {
    $personRef = (string)($_GET['person'] ?? '');
    if ($personRef !== '' && !support_person_visible($db, $personRef)) $personRef = '';
    $person = $personRef !== '' ? support_person($db, $personRef) : null;
    if (!$person) {
        echo '<div class="adm-panel"><p class="adm-empty">Brand Partner not found.</p></div>';
    } else {
        $types = kyc_type_statuses($db, $personRef);
        $documents = kyc_documents_for($db, $personRef);
        $profiles = payout_profile_history($db, $personRef, 20);
        $verified = payout_profile_verified($db, $personRef);
        $audit = support_audit_for_person($db, $personRef, ['kyc', 'payout_profile', 'file'], 40);
        ?>
        <div class="adm-stats">
          <div class="adm-stat"><span class="adm-stat-k">Brand Partner</span><b style="font-size:1.2rem"><?= esc($person['display_name'] ?: 'Brand Partner') ?></b><span class="adm-stat-s"><?= esc(($person['legacy_distributor_id'] ?? '') ?: $personRef) ?> &middot; <?= esc($person['canonical_email']) ?></span></div>
          <div class="adm-stat"><span class="adm-stat-k">KYC</span><b style="font-size:1.2rem"><?= esc(kyc_status($db, $personRef)) ?></b><span class="adm-stat-s"><?php foreach ($types as $type => $state) echo esc(KYC_DOC_TYPES[$type]['label'].': '.$state).'<br>'; ?></span></div>
          <div class="adm-stat"><span class="adm-stat-k">Payout account in force</span><b style="font-size:1.2rem"><?= $verified ? esc($verified['bank_name']) : 'None' ?></b><span class="adm-stat-s"><?= $verified ? esc($verified['account_name'].' · '.payout_mask((string)$verified['account_number'])) : 'Payouts wait for a verified account.' ?></span></div>
        </div>
        <div class="adm-cols">
          <div class="adm-panel"><div class="adm-panel-h">Documents</div><table class="adm-table">
            <tr><th>Document</th><th>Status</th><th>Decision</th></tr>
            <?php if (!$documents): ?><tr><td colspan="3" class="adm-empty">No documents submitted.</td></tr>
            <?php else: foreach ($documents as $document): ?>
              <tr><td><?= esc($docLabel($document)) ?><br><?= $fileLink($document['file_ref'], 'View') ?> <span class="adm-muted"><?= $when($document['submitted_at']) ?></span></td><td><?= a_pill($document['status']) ?></td>
                <td><?php if ($document['status'] === 'pending'): ?>
                  <form method="post" style="display:inline"><?= $hidden('kyc_approve', (int)$document['id']) ?><button class="btn btn-teal">Approve</button></form>
                  <form method="post" style="display:grid;gap:.3rem;margin-top:.4rem"><?= $hidden('kyc_reject', (int)$document['id']) ?><input name="reason" maxlength="255" placeholder="Reason" required minlength="5"><button class="btn btn-out">Reject</button></form>
                <?php else: ?><span class="adm-muted"><?= esc(trim($document['reviewed_by'].' '.$document['reason'])) ?: '—' ?></span><?php endif; ?></td></tr>
            <?php endforeach; endif; ?>
          </table></div>
          <div class="adm-panel"><div class="adm-panel-h">Payout accounts</div><table class="adm-table">
            <tr><th>Account</th><th>Status</th></tr>
            <?php if (!$profiles): ?><tr><td colspan="2" class="adm-empty">No payout account submitted.</td></tr>
            <?php else: foreach ($profiles as $profile): ?>
              <tr><td><?= esc($profile['account_name']) ?> &middot; <?= esc($profile['account_number']) ?><br><span class="adm-muted"><?= esc($profile['bank_name'].' · '.$profile['country_code'].' · '.$profile['profile_ref']) ?></span></td><td><?= a_pill($profile['status']) ?><br><span class="adm-muted"><?= esc($profile['reason']) ?></span></td></tr>
            <?php endforeach; endif; ?>
          </table><p style="margin-top:.6rem"><a class="adm-link" href="/m/admin/kyc.php?tab=payout&amp;status=open&amp;q=<?= esc(rawurlencode((string)(($person['legacy_distributor_id'] ?? '') ?: $personRef))) ?>">Review open payout accounts</a></p></div>
        </div>
        <div class="adm-panel"><div class="adm-panel-h">History</div><table class="adm-table">
          <?php if (!$audit): ?><tr><td class="adm-empty">No history yet.</td></tr><?php endif; ?>
          <?php foreach ($audit as $entry): ?><tr><td><?= $when($entry['created_at']) ?></td><td><?= esc($entry['entity_type'].' '.$entry['action']) ?></td><td><span class="adm-muted"><?= esc($entry['actor_type'].' '.$entry['actor_id'].($entry['detail'] !== '' ? ' · '.$entry['detail'] : '')) ?></span></td></tr><?php endforeach; ?>
        </table></div>
        <?php
    }
}
admin_foot();
