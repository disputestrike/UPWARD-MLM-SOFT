<?php
declare(strict_types=1);
require_once __DIR__.'/inc.php';
require_once __DIR__.'/../inc/compensation_close.php';
require_once __DIR__.'/../inc/compensation_operations.php';
admin_guard();

$db = db();
$operator = admin_operator_id();
$canOperate = $operator !== '' && admin_role_allows(['finance','admin']);
$message = '';
$error = '';

function compensation_admin_batch_rows(mysqli $db, string $batchRef): array {
    $stmt = $db->prepare("SELECT request.request_ref,request.participant_id,person.display_name,request.destination_email,request.amount,request.currency,request.approved_by,request.exported_at FROM m_compensation_payout_requests request LEFT JOIN m_people person ON person.legacy_distributor_id=request.participant_id WHERE request.batch_ref=? AND request.status='approved' ORDER BY request.participant_id,request.request_ref");
    $stmt->bind_param('s', $batchRef); $stmt->execute(); $rows=[];$result=$stmt->get_result();while($row=$result->fetch_assoc())$rows[]=$row;return $rows;
}
function compensation_admin_stream_csv(string $batchRef, array $rows): never {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="upward-payout-'.$batchRef.'.csv"');
    header('Cache-Control: no-store, private');
    $out=fopen('php://output','wb');
    fputcsv($out,['batch_ref','request_ref','member_id','member_name','destination_email','amount','currency','approved_by','exported_at']);
    foreach($rows as $row)fputcsv($out,[$batchRef,$row['request_ref'],$row['participant_id'],$row['display_name'],$row['destination_email'],number_format((float)$row['amount'],2,'.',''),$row['currency'],$row['approved_by'],$row['exported_at']]);
    fclose($out);exit;
}

$downloadBatch = strtoupper(trim((string)($_GET['download_batch'] ?? '')));
if ($downloadBatch !== '') {
    if (!$canOperate || !preg_match('/^BATCH-[A-F0-9]{16}$/', $downloadBatch)) { http_response_code(403); exit('Payout batch access denied.'); }
    $rows = compensation_admin_batch_rows($db, $downloadBatch);
    if (!$rows) { http_response_code(404); exit('Payout batch not found.'); }
    compensation_admin_stream_csv($downloadBatch, $rows);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$canOperate) $error = 'A named finance or admin operator is required.';
    elseif (!csrf_ok($_POST['csrf'] ?? '')) $error = 'Your session expired. Please retry.';
    else {
        $action = (string)($_POST['action'] ?? '');
        try {
            if ($action === 'calculate') {
                $start = trim((string)($_POST['starts_at'] ?? ''));
                $end = trim((string)($_POST['ends_at'] ?? ''));
                $result = compensation_close_calculate($db, $start, $end, $operator);
                $message = 'Calculated '.$result['period_ref'].' with '.number_format((int)$result['award_count']).' awards totaling '.money($result['gross_awards']).'.';
            } elseif ($action === 'approve_period') {
                $periodRef = trim((string)($_POST['period_ref'] ?? ''));
                $message = compensation_close_approve($db, $periodRef, $operator) ? 'Weekly period approved.' : 'Approval blocked: use a different named operator and verify the period state.';
                if (!str_contains($message, 'approved')) { $error=$message;$message=''; }
            } elseif ($action === 'post_period') {
                if (!commissions_enabled()) throw new RuntimeException('Posting is disabled until COMMISSIONS_ENABLED=1.');
                $periodRef = trim((string)($_POST['period_ref'] ?? ''));
                if (!compensation_close_post($db, $periodRef, $operator)) throw new RuntimeException('Posting failed or the period is not approved.');
                $message = 'Weekly awards posted to held balances.';
            } elseif ($action === 'mature') {
                if (!commissions_enabled()) throw new RuntimeException('Maturity is disabled until COMMISSIONS_ENABLED=1.');
                $message = number_format(compensation_mature_awards($db, $operator)).' awards moved from held to available.';
            } elseif ($action === 'create_plan') {
                [$ok,$result] = compensation_plan_create_draft($db,(string)($_POST['plan_version']??''),(string)($_POST['effective_from']??''),(string)($_POST['rules_json']??''),$operator);
                if(!$ok)throw new RuntimeException($result);$message='Plan draft '.$result.' saved for independent approval.';
            } elseif ($action === 'approve_plan') {
                if(!compensation_plan_approve($db,(int)($_POST['plan_id']??0),$operator))throw new RuntimeException('Plan approval blocked. Use a different operator and a future effective time.');
                $message='Plan version activated for its future effective date.';
            } elseif (in_array($action,['approve_payout','reject_payout','paid_payout'],true)) {
                if(!payouts_enabled())throw new RuntimeException('Payout actions are disabled until PAYOUTS_ENABLED=1.');
                $decision=['approve_payout'=>'approve','reject_payout'=>'reject','paid_payout'=>'paid'][$action];
                [$ok,$result]=compensation_payout_decide($db,(int)($_POST['payout_id']??0),$operator,$decision,(string)($_POST['note']??''),(string)($_POST['provider_ref']??''));
                if(!$ok)throw new RuntimeException($result);$message='Payout '.$result.' is now '.$decision.'.';
            } elseif ($action === 'export_payouts') {
                if(!payouts_enabled())throw new RuntimeException('Payout export is disabled until PAYOUTS_ENABLED=1.');
                if(!$db->begin_transaction())throw new RuntimeException('Could not start payout export.');
                try{
                    $result=$db->query("SELECT id FROM m_compensation_payout_requests WHERE status='approved' AND batch_ref='' ORDER BY id FOR UPDATE");
                    $ids=[];while($row=$result->fetch_assoc())$ids[]=(int)$row['id'];
                    if(!$ids)throw new RuntimeException('No approved, unexported payouts are ready.');
                    $batch='BATCH-'.strtoupper(bin2hex(random_bytes(8)));
                    $idList=implode(',',$ids);$safeOperator=$db->real_escape_string($operator);$safeBatch=$db->real_escape_string($batch);
                    if(!$db->query("UPDATE m_compensation_payout_requests SET batch_ref='{$safeBatch}',exported_by='{$safeOperator}',exported_at=NOW(),row_version=row_version+1 WHERE id IN ({$idList}) AND status='approved' AND batch_ref=''"))throw new RuntimeException('Payout batch update failed.');
                    $db->commit();
                }catch(Throwable $failure){$db->rollback();throw $failure;}
                compensation_admin_stream_csv($batch,compensation_admin_batch_rows($db,$batch));
            } else throw new RuntimeException('Choose a valid compensation action.');
        } catch (Throwable $failure) { $error = $failure->getMessage(); }
    }
}

$periods=a_rows('SELECT * FROM m_compensation_periods ORDER BY starts_at DESC,id DESC LIMIT 30');
$awards=a_rows('SELECT award.period_ref,award.participant_id,person.display_name,award.bonus_type,award.bonus_level,award.base_amount,award.rate,award.gross_amount,award.status,award.available_at FROM m_compensation_awards award LEFT JOIN m_people person ON person.legacy_distributor_id=award.participant_id ORDER BY award.id DESC LIMIT 250');
$balances=a_rows("SELECT balance.*,person.display_name,person.canonical_email FROM m_compensation_balances balance LEFT JOIN m_people person ON person.legacy_distributor_id=balance.participant_id WHERE balance.held<>0 OR balance.available<>0 OR balance.reserved<>0 ORDER BY balance.available DESC,balance.held DESC LIMIT 250");
$payouts=a_rows('SELECT request.*,person.display_name FROM m_compensation_payout_requests request LEFT JOIN m_people person ON person.legacy_distributor_id=request.participant_id ORDER BY request.id DESC LIMIT 250');
$plans=a_rows('SELECT id,plan_version,effective_from,status,rules_sha256,created_by,approved_by,created_at,approved_at FROM m_compensation_plan_versions ORDER BY effective_from DESC,id DESC LIMIT 30');
$batches=a_rows("SELECT batch_ref,COUNT(*) requests,COALESCE(SUM(amount),0) amount,MAX(exported_at) exported_at,MAX(exported_by) exported_by FROM m_compensation_payout_requests WHERE batch_ref<>'' GROUP BY batch_ref ORDER BY exported_at DESC LIMIT 30");
$defaultRules=json_encode(compensation_plan_rules(),JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES);
$nextMonday=(new DateTimeImmutable('next monday 00:00:00'))->format('Y-m-d\TH:i');
$lastMonday=(new DateTimeImmutable('monday last week 00:00:00'))->format('Y-m-d\TH:i');
$thisMonday=(new DateTimeImmutable('monday this week 00:00:00'))->format('Y-m-d\TH:i');

admin_head('Compensation control','compensation');
admin_pagehead('Compensation control center','Weekly calculation, independent approval, immutable posting, future-effective plan versions, balances, and payout files.');
if($message)echo '<div class="auth-alert adm-ok" style="margin-bottom:1rem">'.esc($message).'</div>';if($error)echo '<div class="auth-alert" style="margin-bottom:1rem">'.esc($error).'</div>';
?>
<div class="dgrid">
 <div class="dstat"><div class="dlab">Commission posting</div><div class="dval"><?= commissions_enabled()?'Enabled':'Disabled' ?></div></div>
 <div class="dstat"><div class="dlab">Payout processing</div><div class="dval"><?= payouts_enabled()?'Enabled':'Disabled' ?></div></div>
 <div class="dstat"><div class="dlab">Held liability</div><div class="dval"><?= money(array_sum(array_column($balances,'held'))) ?></div></div>
 <div class="dstat"><div class="dlab">Available liability</div><div class="dval"><?= money(array_sum(array_column($balances,'available'))) ?></div></div>
</div>
<div class="dcols">
 <section class="dpanel"><h3>Calculate weekly period</h3><form method="post"><input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>"><input type="hidden" name="action" value="calculate"><div class="adm-cols"><div><label>Start</label><input type="datetime-local" name="starts_at" value="<?= esc($lastMonday) ?>" required></div><div><label>End</label><input type="datetime-local" name="ends_at" value="<?= esc($thisMonday) ?>" required></div></div><p class="adm-muted">Calculation writes reviewable awards only. It does not move money.</p><button class="btn btn-teal" type="submit" <?= $canOperate?'':'disabled' ?>>Calculate</button></form></section>
 <section class="dpanel"><h3>Release controls</h3><p>A calculator cannot approve the same period. Posting creates held liability only after approval. Maturity respects the return hold.</p><form method="post"><input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>"><input type="hidden" name="action" value="mature"><button class="btn btn-out" type="submit" <?= $canOperate&&commissions_enabled()?'':'disabled' ?>>Mature return-cleared awards</button></form></section>
</div>
<div class="dpanel" style="margin-top:18px"><h3>Weekly periods</h3><table class="dtable"><tr><th>Period / plan</th><th>Window</th><th>Status</th><th class="r">Awards</th><th class="r">Gross</th><th>Operators</th><th>Action</th></tr><?php if(!$periods):?><tr><td colspan="7">No periods yet.</td></tr><?php else:foreach($periods as $row):?><tr><td><code><?= esc($row['period_ref']) ?></code><br><?= esc($row['plan_version']) ?></td><td><?= esc($row['starts_at']) ?><br><?= esc($row['ends_at']) ?></td><td><?= a_pill($row['status']) ?></td><td class="r"><?= number_format((int)$row['award_count']) ?></td><td class="r"><?= money($row['gross_awards']) ?></td><td>Calc <?= esc($row['calculated_by']?:'—') ?><br>Approve <?= esc($row['approved_by']?:'—') ?><br>Post <?= esc($row['posted_by']?:'—') ?></td><td><?php if($row['status']==='calculated'):?><form method="post"><input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>"><input type="hidden" name="action" value="approve_period"><input type="hidden" name="period_ref" value="<?= esc($row['period_ref']) ?>"><button class="abtn ok">Approve</button></form><?php elseif($row['status']==='approved'):?><form method="post"><input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>"><input type="hidden" name="action" value="post_period"><input type="hidden" name="period_ref" value="<?= esc($row['period_ref']) ?>"><button class="abtn ok" <?= commissions_enabled()?'':'disabled' ?>>Post held awards</button></form><?php else:?>—<?php endif;?></td></tr><?php endforeach;endif;?></table></div>
<div class="dpanel" style="margin-top:18px"><h3>Recent award detail</h3><table class="dtable"><tr><th>Member</th><th>Bonus</th><th class="r">Base</th><th class="r">Rate</th><th class="r">Award</th><th>Status</th><th>Available</th></tr><?php if(!$awards):?><tr><td colspan="7">No awards calculated.</td></tr><?php else:foreach($awards as $row):?><tr><td><?= esc($row['display_name']?:$row['participant_id']) ?><br><span class="adm-muted"><?= esc($row['participant_id']) ?></span></td><td><?= esc(str_replace('_',' ',$row['bonus_type'])) ?><?= (int)$row['bonus_level']?' L'.(int)$row['bonus_level']:'' ?></td><td class="r"><?= number_format((float)$row['base_amount'],2) ?></td><td class="r"><?= number_format((float)$row['rate']*100,3) ?>%</td><td class="r"><?= money($row['gross_amount']) ?></td><td><?= a_pill($row['status']) ?></td><td><?= esc($row['available_at']?:'—') ?></td></tr><?php endforeach;endif;?></table></div>
<div class="dcols">
 <section class="dpanel"><h3>Balances</h3><table class="dtable"><tr><th>Member</th><th class="r">Held</th><th class="r">Available</th><th class="r">Reserved</th></tr><?php if(!$balances):?><tr><td colspan="4">No modern balances.</td></tr><?php else:foreach($balances as $row):?><tr><td><?= esc($row['display_name']?:$row['participant_id']) ?><br><span class="adm-muted"><?= esc($row['participant_id']) ?></span></td><td class="r"><?= money($row['held']) ?></td><td class="r"><?= money($row['available']) ?></td><td class="r"><?= money($row['reserved']) ?></td></tr><?php endforeach;endif;?></table></section>
 <section class="dpanel"><h3>Payout files</h3><form method="post" style="margin-bottom:12px"><input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>"><input type="hidden" name="action" value="export_payouts"><button class="btn btn-teal" <?= $canOperate&&payouts_enabled()?'':'disabled' ?>>Create approved payout CSV</button></form><table class="dtable"><tr><th>Batch</th><th class="r">Requests</th><th class="r">Amount</th><th>Exported</th></tr><?php if(!$batches):?><tr><td colspan="4">No payout files.</td></tr><?php else:foreach($batches as $row):?><tr><td><a href="?download_batch=<?= esc($row['batch_ref']) ?>"><?= esc($row['batch_ref']) ?></a></td><td class="r"><?= (int)$row['requests'] ?></td><td class="r"><?= money($row['amount']) ?></td><td><?= esc($row['exported_at']) ?><br><?= esc($row['exported_by']) ?></td></tr><?php endforeach;endif;?></table></section>
</div>
<div class="dpanel" style="margin-top:18px"><h3>Payout requests</h3><table class="dtable"><tr><th>Request</th><th>Member / destination</th><th class="r">Amount</th><th>Status</th><th>Control</th></tr><?php if(!$payouts):?><tr><td colspan="5">No modern payout requests.</td></tr><?php else:foreach($payouts as $row):?><tr><td><?= esc($row['request_ref']) ?><br><?= esc($row['requested_at']) ?></td><td><?= esc($row['display_name']?:$row['participant_id']) ?><br><span class="adm-muted"><?= esc($row['destination_email']) ?></span></td><td class="r"><?= money($row['amount']) ?></td><td><?= a_pill($row['status']) ?><?= $row['batch_ref']?'<br><span class="adm-muted">'.esc($row['batch_ref']).'</span>':'' ?></td><td><?php if($row['status']==='requested'):?><form method="post"><input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>"><input type="hidden" name="payout_id" value="<?= (int)$row['id'] ?>"><input name="note" maxlength="500" placeholder="Review note"><button class="abtn ok" name="action" value="approve_payout" <?= payouts_enabled()?'':'disabled' ?>>Approve</button> <button class="abtn bad" name="action" value="reject_payout" <?= payouts_enabled()?'':'disabled' ?>>Reject</button></form><?php elseif($row['status']==='approved'):?><form method="post"><input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>"><input type="hidden" name="payout_id" value="<?= (int)$row['id'] ?>"><input name="provider_ref" required minlength="6" placeholder="Provider reference"><input name="note" maxlength="500" placeholder="Payment note"><button class="abtn ok" name="action" value="paid_payout" <?= payouts_enabled()?'':'disabled' ?>>Record paid</button> <button class="abtn bad" name="action" value="reject_payout" <?= payouts_enabled()?'':'disabled' ?>>Release</button></form><?php else:?><?= esc($row['decision_note']?:'Complete') ?><?php endif;?></td></tr><?php endforeach;endif;?></table></div>
<div class="dcols">
 <section class="dpanel"><h3>Plan versions</h3><p class="adm-muted">Plan rules never edit an already-calculated or posted period. A different operator approves each future version.</p><table class="dtable"><tr><th>Version</th><th>Effective</th><th>Status</th><th>Control</th></tr><?php if(!$plans):?><tr><td colspan="4">Built-in original plan is active.</td></tr><?php else:foreach($plans as $row):?><tr><td><?= esc($row['plan_version']) ?><br><code><?= esc(substr($row['rules_sha256'],0,12)) ?>…</code></td><td><?= esc($row['effective_from']) ?></td><td><?= a_pill($row['status']) ?></td><td><?= esc($row['created_by']) ?><?php if($row['status']==='draft'):?><form method="post"><input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>"><input type="hidden" name="action" value="approve_plan"><input type="hidden" name="plan_id" value="<?= (int)$row['id'] ?>"><button class="abtn ok">Approve future plan</button></form><?php else:?><br><?= esc($row['approved_by']) ?><?php endif;?></td></tr><?php endforeach;endif;?></table></section>
 <section class="dpanel"><h3>Create future plan version</h3><form method="post"><input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>"><input type="hidden" name="action" value="create_plan"><label>Version</label><input name="plan_version" placeholder="original-plan-v2" required><label>Effective from</label><input type="datetime-local" name="effective_from" value="<?= esc($nextMonday) ?>" required><label>Complete rules JSON</label><textarea name="rules_json" rows="18" style="width:100%;font-family:monospace;font-size:.75rem" required><?= esc($defaultRules) ?></textarea><button class="btn btn-teal" <?= $canOperate?'':'disabled' ?>>Save draft</button></form></section>
</div>
<?php admin_foot(); ?>
