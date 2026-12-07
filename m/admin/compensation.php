<?php
declare(strict_types=1);
require_once __DIR__.'/inc.php';
require_once __DIR__.'/../inc/compensation_close.php';
require_once __DIR__.'/../inc/compensation_operations.php';
admin_guard();

$db = db();
$operator = admin_operator_id();
$canOperate = $operator !== '' && admin_role_allows(['finance','admin']);
/* A country-limited operator works on their countries' Brand Partners only: their awards, balances, payout requests and
   payout files. The weekly run and plan versions cover every country, so an operator without a limit does those. */
$limited = admin_country_limited();
$canRunWeek = $canOperate && !$limited;
$payoutScope = admin_payout_scope_sql('request.country_code', 'request.participant_id');
$message = '';
$error = '';

function compensation_admin_batch_rows(mysqli $db, string $batchRef): array {
    $stmt = $db->prepare("SELECT request.request_ref,request.status,request.provider_ref,request.participant_id,person.display_name,request.destination_email,request.amount,request.currency,request.country_code,request.commission_rate,request.local_amount,request.local_currency,request.bank_name,request.bank_code,request.account_name,request.account_number,request.approved_by,request.exported_at FROM m_compensation_payout_requests request LEFT JOIN m_people person ON person.legacy_distributor_id=request.participant_id WHERE request.batch_ref=? AND request.status IN ('approved','paid') AND ".admin_payout_scope_sql('request.country_code', 'request.participant_id')." ORDER BY request.participant_id,request.request_ref");
    $stmt->bind_param('s', $batchRef); $stmt->execute(); $rows=[];$result=$stmt->get_result();while($row=$result->fetch_assoc())$rows[]=$row;return $rows;
}
function compensation_admin_stream_csv(string $batchRef, array $rows): never {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="upward-payout-'.$batchRef.'.csv"');
    header('Cache-Control: no-store, private');
    $out=fopen('php://output','wb');
    fputcsv($out,['batch_ref','request_ref','member_id','member_name','country','points','commission_rate','local_amount','local_currency','bank_name','bank_code','account_name','account_number','destination_email','approved_by','exported_at','status','bank_reference']);
    foreach($rows as $row)fputcsv($out,csv_safe_row([$batchRef,$row['request_ref'],$row['participant_id'],$row['display_name'],$row['country_code'],number_format((float)$row['amount'],2,'.',''),(string)(float)$row['commission_rate'],number_format((float)$row['local_amount'],2,'.',''),$row['local_currency'],$row['bank_name'],$row['bank_code'],$row['account_name'],$row['account_number'],$row['destination_email'],$row['approved_by'],$row['exported_at'],$row['status'],$row['provider_ref']]));
    fclose($out);exit;
}
/* The same file as an Excel workbook: account numbers stay text (leading zeros kept), amounts are numbers, a total per currency at the end. */
function compensation_admin_stream_xlsx(string $batchRef, array $rows): never {
    require_once __DIR__.'/../inc/xlsx.php';
    $header=['Batch','Request','Member ID','Member name','Country','Points','Commission rate','Amount to pay','Currency','Bank','Bank code','Account name','Account number','Email','Approved by','Exported at','Status','Bank reference'];
    $lines=[];$totals=[];
    foreach($rows as $row){
        $lines[]=[$batchRef,(string)$row['request_ref'],(string)$row['participant_id'],(string)$row['display_name'],(string)$row['country_code'],round((float)$row['amount'],2),(float)$row['commission_rate'],round((float)$row['local_amount'],2),(string)$row['local_currency'],(string)$row['bank_name'],(string)$row['bank_code'],(string)$row['account_name'],(string)$row['account_number'],(string)$row['destination_email'],(string)$row['approved_by'],(string)$row['exported_at'],(string)$row['status'],(string)$row['provider_ref']];
        $cur=(string)$row['local_currency'];$totals[$cur]=round(($totals[$cur]??0)+(float)$row['local_amount'],2);
    }
    $bold=[];
    foreach($totals as $cur=>$sum){$bold[]=count($lines);$lines[]=['Total '.$cur,($n=count(array_filter($rows,static fn($r)=>(string)$r['local_currency']===$cur))).($n===1?' payment':' payments'),'','','','','',$sum,$cur,'','','','','','','','',''];}
    $bytes=xlsx_build($header,$lines,'Payouts '.$batchRef,$bold);
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="upward-payout-'.$batchRef.'.xlsx"');
    header('Content-Length: '.strlen($bytes));
    header('Cache-Control: no-store, private');
    echo $bytes;exit;
}

$downloadBatch = strtoupper(trim((string)($_GET['download_batch'] ?? '')));
if ($downloadBatch !== '') {
    if (!$canOperate || !preg_match('/^BATCH-[A-F0-9]{16}$/', $downloadBatch)) { http_response_code(403); exit('Payout batch access denied.'); }
    $rows = compensation_admin_batch_rows($db, $downloadBatch);
    if (!$rows) { http_response_code(404); exit('Payout batch not found.'); }
    if ((string)($_GET['format'] ?? 'xlsx') === 'csv') compensation_admin_stream_csv($downloadBatch, $rows);
    compensation_admin_stream_xlsx($downloadBatch, $rows);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$canOperate) $error = 'A named finance or admin operator is required.';
    elseif (!csrf_ok($_POST['csrf'] ?? '')) $error = 'Your session expired. Please retry.';
    else {
        $action = (string)($_POST['action'] ?? '');
        try {
            if ($limited && in_array($action, ['calculate','discard_period','approve_period','post_period','mature','approve_plan','reject_plan'], true)) {
                throw new RuntimeException('The weekly run and plan versions cover every country. An operator without a country limit does them.');
            }
            if ($action === 'calculate') {
                [$start, $end] = array_pad(explode('|', (string)($_POST['week'] ?? ''), 2), 2, '');
                if (!preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $start) || !preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $end)) throw new RuntimeException('Choose a week.');
                $result = compensation_close_calculate($db, $start, $end, $operator);
                $message = 'Calculated '.$result['period_ref'].' with '.number_format((int)$result['award_count']).' awards totaling '.money($result['gross_awards']).'.';
            } elseif ($action === 'discard_period') {
                [$ok,$result] = compensation_v2_discard($db,(string)($_POST['period_ref']??''),$operator,(string)($_POST['reason']??''));
                if(!$ok)throw new RuntimeException($result);$message=$result;
            } elseif ($action === 'approve_period') {
                $periodRef = trim((string)($_POST['period_ref'] ?? ''));
                [$verified,$why] = compensation_v2_verify($db,$periodRef); if(!$verified)throw new RuntimeException($why);
                $calculatedBy=(string)a_scalar("SELECT calculated_by FROM m_compensation_periods WHERE period_ref='".$db->real_escape_string($periodRef)."'",'');
                if ($calculatedBy!=='' && hash_equals($calculatedBy,$operator)) throw new RuntimeException('You calculated this week, so a different operator must approve it (two people check every week).');
                $message = compensation_close_approve($db, $periodRef, $operator) ? 'Week approved. Next, a different operator posts it.' : 'Approval blocked: the week is no longer waiting for approval.';
                if (!str_contains($message, 'approved')) { $error=$message;$message=''; }
            } elseif ($action === 'post_period') {
                if (!commissions_enabled()) throw new RuntimeException('Posting is disabled until COMMISSIONS_ENABLED=1.');
                $periodRef = trim((string)($_POST['period_ref'] ?? ''));
                [$verified,$why] = compensation_v2_verify($db,$periodRef); if(!$verified)throw new RuntimeException($why);
                $approvedBy=(string)a_scalar("SELECT approved_by FROM m_compensation_periods WHERE period_ref='".$db->real_escape_string($periodRef)."'",'');
                if ($approvedBy!=='' && hash_equals($approvedBy,$operator)) throw new RuntimeException('You approved this week, so a different operator must post it (two people check every week). Sign in as another finance or admin operator.');
                if (!compensation_close_post($db, $periodRef, $operator)) throw new RuntimeException('Posting failed: the week must be approved first.');
                $message = 'Week posted: the pay is in each partner\'s held balance and moves to available after the return hold (Mature).';
            } elseif ($action === 'mature') {
                if (!commissions_enabled()) throw new RuntimeException('Maturity is disabled until COMMISSIONS_ENABLED=1.');
                $message = number_format(compensation_mature_awards($db, $operator)).' awards moved from held to available.';
            } elseif ($action === 'approve_plan' || $action === 'reject_plan') {
                [$ok,$result] = comp_plan_decide($db,(int)($_POST['plan_id']??0),$operator,$action==='approve_plan'?'approve':'reject');
                if(!$ok)throw new RuntimeException($result);$message=$result;
            } elseif (in_array($action,['approve_payout','reject_payout','paid_payout'],true)) {
                if(!payouts_enabled())throw new RuntimeException('Payout actions are disabled until PAYOUTS_ENABLED=1.');
                $decision=['approve_payout'=>'approve','reject_payout'=>'reject','paid_payout'=>'paid'][$action];
                $payoutId=(int)($_POST['payout_id']??0);
                if($limited&&(int)a_scalar("SELECT COUNT(*) FROM m_compensation_payout_requests request WHERE request.id={$payoutId} AND {$payoutScope}",0)!==1)throw new RuntimeException('Payout not found.');
                [$ok,$result]=compensation_payout_decide($db,(int)($_POST['payout_id']??0),$operator,$decision,(string)($_POST['note']??''),(string)($_POST['provider_ref']??''));
                if(!$ok)throw new RuntimeException($result);$message='Payout '.$result.' is now '.$decision.'.';
            } elseif ($action === 'export_payouts') {
                if(!payouts_enabled())throw new RuntimeException('Payout export is disabled until PAYOUTS_ENABLED=1.');
                if(!$db->begin_transaction())throw new RuntimeException('Could not start payout export.');
                try{
                    $result=$db->query("SELECT request.id FROM m_compensation_payout_requests request WHERE request.status='approved' AND request.batch_ref='' AND {$payoutScope} ORDER BY request.id FOR UPDATE");
                    $ids=[];while($row=$result->fetch_assoc())$ids[]=(int)$row['id'];
                    if(!$ids)throw new RuntimeException('No approved, unexported payouts are ready.');
                    $batch='BATCH-'.strtoupper(bin2hex(random_bytes(8)));
                    $idList=implode(',',$ids);$safeOperator=$db->real_escape_string($operator);$safeBatch=$db->real_escape_string($batch);
                    if(!$db->query("UPDATE m_compensation_payout_requests SET batch_ref='{$safeBatch}',exported_by='{$safeOperator}',exported_at=NOW(),row_version=row_version+1 WHERE id IN ({$idList}) AND status='approved' AND batch_ref=''"))throw new RuntimeException('Payout batch update failed.');
                    $db->commit();
                }catch(Throwable $failure){$db->rollback();throw $failure;}
                header('Location: /m/admin/compensation.php?created='.rawurlencode($batch).'#payout-files');exit;
            } else throw new RuntimeException('Choose a valid compensation action.');
        } catch (Throwable $failure) { $error = $failure->getMessage(); }
    }
}

$createdBatch=strtoupper(trim((string)($_GET['created']??'')));
if($message===''&&$error===''&&preg_match('/^BATCH-[A-F0-9]{16}$/',$createdBatch))$message='Payout file '.$createdBatch.' is ready. Download it from Payout files below (Excel or CSV).';
$periods=a_rows('SELECT * FROM m_compensation_periods ORDER BY starts_at DESC,id DESC LIMIT 30');
$awards=a_rows('SELECT award.period_ref,award.participant_id,person.display_name,award.bonus_type,award.bonus_level,award.base_amount,award.rate,award.gross_amount,award.status,award.available_at FROM m_compensation_awards award LEFT JOIN m_people person ON person.legacy_distributor_id=award.participant_id WHERE '.admin_member_scope_sql('award.participant_id').' ORDER BY award.id DESC LIMIT 250');
$balances=a_rows("SELECT balance.*,person.display_name,person.canonical_email FROM m_compensation_balances balance LEFT JOIN m_people person ON person.legacy_distributor_id=balance.participant_id WHERE (balance.held<>0 OR balance.available<>0 OR balance.reserved<>0) AND ".admin_member_scope_sql('balance.participant_id')." ORDER BY balance.available DESC,balance.held DESC LIMIT 250");
$payouts=a_rows("SELECT request.*,person.display_name FROM m_compensation_payout_requests request LEFT JOIN m_people person ON person.legacy_distributor_id=request.participant_id WHERE {$payoutScope} ORDER BY request.id DESC LIMIT 250");
$plans=a_rows('SELECT id,plan_version,effective_from,status,rules_sha256,rules_json,created_by,approved_by,created_at,approved_at FROM m_compensation_plan_versions ORDER BY effective_from DESC,id DESC LIMIT 30');
$batches=a_rows("SELECT request.batch_ref,COUNT(*) requests,COALESCE(SUM(request.amount),0) amount,MAX(request.exported_at) exported_at,MAX(request.exported_by) exported_by FROM m_compensation_payout_requests request WHERE request.batch_ref<>'' AND {$payoutScope} GROUP BY request.batch_ref ORDER BY exported_at DESC LIMIT 30");
$central=new DateTimeZone('America/Chicago');
$ct=static function(string $at,string $format='D j M Y')use($central):string{return $at===''?'':(new DateTimeImmutable($at))->setTimezone($central)->format($format);};
/* The last eight completed US Central weeks; the newest is the default. */
$weeks=[];$cursor=time();for($i=0;$i<8;$i++){[$ws,$we]=comp_last_completed_week($cursor);$weeks[]=[$ws,$we];$cursor=strtotime($ws);}
$liveRules=comp_rules_current($db);

admin_head('Compensation control','compensation');
admin_pagehead('Compensation control center','Weekly calculation, independent approval, immutable posting, future-effective plan versions, balances, and payout files.'.($limited ? ' '.admin_country_scope_label().' The weekly run and plan versions are done by an operator without a country limit.' : ''));
if($message)echo '<div class="auth-alert adm-ok" style="margin-bottom:1rem">'.esc($message).'</div>';if($error)echo '<div class="auth-alert" style="margin-bottom:1rem">'.esc($error).'</div>';
?>
<div class="dgrid">
 <div class="dstat"><div class="dlab">Commission posting</div><div class="dval"><?= commissions_enabled()?'Enabled':'Disabled' ?></div></div>
 <div class="dstat"><div class="dlab">Payout processing</div><div class="dval"><?= payouts_enabled()?'Enabled':'Disabled' ?></div></div>
 <div class="dstat"><div class="dlab">Held liability</div><div class="dval"><?= money(array_sum(array_column($balances,'held'))) ?></div></div>
 <div class="dstat"><div class="dlab">Available liability</div><div class="dval"><?= money(array_sum(array_column($balances,'available'))) ?></div></div>
</div>
<div class="dcols">
 <section class="dpanel"><h3>Calculate weekly period</h3><form method="post"><input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>"><input type="hidden" name="action" value="calculate"><label>Week (Monday to Sunday, US Central)</label><select name="week" required><?php foreach($weeks as [$ws,$we]):?><option value="<?= esc($ws.'|'.$we) ?>"><?= esc($ct($ws).' – '.$ct(date('Y-m-d H:i:s',strtotime($we)-1))) ?></option><?php endforeach;?></select><p class="adm-muted">The system also calculates each finished week automatically. Calculation writes reviewable awards only; it does not move money. Plan in force: <b><?= esc((string)$liveRules['version']) ?></b> (<a class="adm-link" href="/m/admin/plan-editor.php">plan editor</a>).</p><button class="btn btn-teal" type="submit" <?= $canRunWeek?'':'disabled' ?>>Calculate</button></form></section>
 <section class="dpanel"><h3>Release controls</h3><p>A calculator cannot approve the same period. Posting creates held liability only after approval. Maturity respects the return hold.</p><form method="post"><input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>"><input type="hidden" name="action" value="mature"><button class="btn btn-out" type="submit" <?= $canRunWeek&&commissions_enabled()?'':'disabled' ?>>Mature return-cleared awards</button></form></section>
</div>
<div class="dpanel" style="margin-top:18px"><h3>Weekly periods</h3><p class="adm-muted">The 40% rule: total pay for a week may not exceed 40% of that week's sales in points. Trimmed pay is cut; deferred rank awards are paid in later weeks from spare room. A week with no sales, volume or awards is closed by the scheduler and needs no approval; every other week needs one person to approve it and another to post it.</p><table class="dtable"><tr><th>Period / plan</th><th>Week (US Central)</th><th>Status</th><th class="r">Sales pts</th><th class="r">40% limit</th><th class="r">Paid</th><th class="r">Trimmed</th><th class="r">Deferred</th><th class="r">Clawback</th><th>Operators</th><th>Action</th></tr><?php if(!$periods):?><tr><td colspan="11">No periods yet.</td></tr><?php else:foreach($periods as $row):?><tr><td><code title="<?= esc($row['period_ref']) ?>"><?= esc(strlen((string)$row['period_ref']) > 18 ? substr((string)$row['period_ref'], 0, 14).'…' : (string)$row['period_ref']) ?></code><br><?= esc($row['plan_version']) ?></td><td><?= esc($ct((string)$row['starts_at'])) ?><br><span class="adm-muted">to <?= esc($ct(date('Y-m-d H:i:s',strtotime((string)$row['ends_at'])-1))) ?></span></td><td><?= a_pill($row['status']) ?></td><td class="r"><?= number_format((float)$row['sales_points'],2) ?></td><td class="r"><?= number_format((float)$row['cap_points'],2) ?></td><td class="r"><a class="adm-link" href="/m/admin/commission-reports.php?period=<?= urlencode((string)$row['period_ref']) ?>"><?= number_format((float)$row['gross_awards'],2) ?></a><br><span class="adm-muted"><?= number_format((int)$row['award_count']) ?> awards</span></td><td class="r"><?= number_format((float)$row['trimmed_points'],2) ?></td><td class="r"><?= number_format((float)$row['deferred_points'],2) ?></td><td class="r"><?= number_format((float)$row['clawback_points'],2) ?></td><td>Calc <?= esc($row['calculated_by']?:'—') ?><br>Approve <?= esc($row['approved_by']?:'—') ?><br>Post <?= esc($row['posted_by']?:'—') ?></td><td><?php if($limited):?>—<?php elseif($row['status']==='calculated'):?><form method="post"><input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>"><input type="hidden" name="action" value="approve_period"><input type="hidden" name="period_ref" value="<?= esc($row['period_ref']) ?>"><button class="abtn ok">Approve</button></form><?php if(str_starts_with((string)$row['period_ref'],'WEEK2-')):?><form method="post" style="margin-top:6px"><input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>"><input type="hidden" name="action" value="discard_period"><input type="hidden" name="period_ref" value="<?= esc($row['period_ref']) ?>"><input name="reason" required minlength="5" maxlength="255" placeholder="Reason to discard"><button class="abtn bad">Discard</button></form><?php endif;?><?php elseif($row['status']==='approved'):?><form method="post"><input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>"><input type="hidden" name="action" value="post_period"><input type="hidden" name="period_ref" value="<?= esc($row['period_ref']) ?>"><button class="abtn ok" <?= commissions_enabled()?'':'disabled' ?>>Post held awards</button></form><?php else:?>—<?php endif;?></td></tr><?php endforeach;endif;?></table></div>
<div class="dpanel" style="margin-top:18px"><h3>Recent award detail</h3><table class="dtable"><tr><th>Member</th><th>Bonus</th><th class="r">Base</th><th class="r">Rate</th><th class="r">Award</th><th>Status</th><th>Available</th></tr><?php if(!$awards):?><tr><td colspan="7">No awards calculated.</td></tr><?php else:foreach($awards as $row):?><tr><td><?= esc($row['display_name']?:$row['participant_id']) ?><br><span class="adm-muted"><?= esc($row['participant_id']) ?></span></td><td><?= esc(str_replace('_',' ',$row['bonus_type'])) ?><?= (int)$row['bonus_level']?' L'.(int)$row['bonus_level']:'' ?></td><td class="r"><?= number_format((float)$row['base_amount'],2) ?></td><td class="r"><?= number_format((float)$row['rate']*100,3) ?>%</td><td class="r"><?= money($row['gross_amount']) ?></td><td><?= a_pill($row['status']) ?></td><td><?= esc($row['available_at']?:'—') ?></td></tr><?php endforeach;endif;?></table></div>
<div class="dcols">
 <section class="dpanel"><h3>Balances</h3><table class="dtable"><tr><th>Member</th><th class="r">Held</th><th class="r">Available</th><th class="r">Reserved</th></tr><?php if(!$balances):?><tr><td colspan="4">No modern balances.</td></tr><?php else:foreach($balances as $row):?><tr><td><?= esc($row['display_name']?:$row['participant_id']) ?><br><span class="adm-muted"><?= esc($row['participant_id']) ?></span></td><td class="r"><?= money($row['held']) ?></td><td class="r"><?= money($row['available']) ?></td><td class="r"><?= money($row['reserved']) ?></td></tr><?php endforeach;endif;?></table></section>
 <section class="dpanel" id="payout-files"><h3>Payout files</h3><form method="post" style="margin-bottom:12px"><input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>"><input type="hidden" name="action" value="export_payouts"><button class="btn btn-teal" <?= $canOperate&&payouts_enabled()?'':'disabled' ?>>Create payout file from approved requests</button></form><table class="dtable"><tr><th>Batch</th><th class="r">Requests</th><th class="r">Amount</th><th>Exported</th></tr><?php if(!$batches):?><tr><td colspan="4">No payout files.</td></tr><?php else:foreach($batches as $row):?><tr><td><?= esc($row['batch_ref']) ?><br><a class="adm-link" href="?download_batch=<?= esc($row['batch_ref']) ?>&amp;format=xlsx">Excel</a> · <a class="adm-link" href="?download_batch=<?= esc($row['batch_ref']) ?>&amp;format=csv">CSV</a></td><td class="r"><?= (int)$row['requests'] ?></td><td class="r"><?= money($row['amount']) ?></td><td><?= esc($row['exported_at']) ?><br><?= esc($row['exported_by']) ?></td></tr><?php endforeach;endif;?></table></section>
</div>
<div class="dpanel" style="margin-top:18px"><h3>Payout requests</h3><table class="dtable"><tr><th>Request</th><th>Member / destination</th><th class="r">Amount</th><th>Status</th><th>Control</th></tr><?php if(!$payouts):?><tr><td colspan="5">No modern payout requests.</td></tr><?php else:foreach($payouts as $row):?><tr><td><?= esc($row['request_ref']) ?><br><?= esc($row['requested_at']) ?></td><td><?= esc($row['display_name']?:$row['participant_id']) ?><br><span class="adm-muted"><?= $row['account_number']!==''?esc($row['account_name'].' · '.$row['bank_name'].' ****'.substr((string)$row['account_number'],-4).' · '.$row['country_code']):esc($row['destination_email']) ?></span></td><td class="r"><?= (float)$row['local_amount']>0?esc(money_in((float)$row['local_amount'],(string)$row['local_currency'])):money($row['amount']) ?><br><span class="adm-muted"><?= esc(number_format((float)$row['amount'],2)) ?> points</span></td><td><?= a_pill($row['status']) ?><?= $row['batch_ref']?'<br><span class="adm-muted">'.esc($row['batch_ref']).'</span>':'' ?></td><td><?php if($row['status']==='requested'):?><form method="post"><input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>"><input type="hidden" name="payout_id" value="<?= (int)$row['id'] ?>"><input name="note" maxlength="500" placeholder="Review note"><button class="abtn ok" name="action" value="approve_payout" <?= payouts_enabled()?'':'disabled' ?>>Approve</button> <button class="abtn bad" name="action" value="reject_payout" <?= payouts_enabled()?'':'disabled' ?>>Reject</button></form><?php elseif($row['status']==='approved'):?><form method="post"><input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>"><input type="hidden" name="payout_id" value="<?= (int)$row['id'] ?>"><input name="provider_ref" required minlength="6" placeholder="Provider reference"><input name="note" maxlength="500" placeholder="Payment note"><button class="abtn ok" name="action" value="paid_payout" <?= payouts_enabled()?'':'disabled' ?>>Record paid</button> <button class="abtn bad" name="action" value="reject_payout" <?= payouts_enabled()?'':'disabled' ?>><?= $row['batch_ref']!==''?'Bank returned it: release':'Release' ?></button></form><?php else:?><?= esc($row['decision_note']?:'Complete') ?><?php endif;?></td></tr><?php endforeach;endif;?></table></div>
<div class="dcols">
 <section class="dpanel"><h3>Plan versions</h3><p class="adm-muted">Plan rules never change an already-calculated or posted week. A different admin approves each future version. Older-format versions cannot run the weekly engine and are ignored.</p><table class="dtable"><tr><th>Version</th><th>Effective</th><th>Status</th><th>Control</th></tr><?php if(!$plans):?><tr><td colspan="4">The built-in Upward 40 defaults are in force.</td></tr><?php else:foreach($plans as $row):$rj=json_decode((string)$row['rules_json'],true);$isV2=is_array($rj)&&($rj['plan_family']??'')===COMP_RULES_FAMILY;?><tr><td><?= esc($row['plan_version']) ?><?= $isV2?'':' <span class="adm-muted">(older format)</span>' ?><br><code><?= esc(substr($row['rules_sha256'],0,12)) ?>…</code></td><td><?= esc($row['effective_from']) ?></td><td><?= a_pill($row['status']) ?></td><td><?= esc($row['created_by']) ?><?php if($row['status']==='draft'&&!$limited):?><form method="post"><input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>"><input type="hidden" name="plan_id" value="<?= (int)$row['id'] ?>"><?php if($isV2):?><button class="abtn ok" name="action" value="approve_plan">Approve</button> <?php endif;?><button class="abtn bad" name="action" value="reject_plan">Reject</button></form><?php else:?><br><?= esc($row['approved_by']) ?><?php endif;?></td></tr><?php endforeach;endif;?></table></section>
 <section class="dpanel"><h3>Change the plan</h3><p>Every percentage, cap, rank requirement and bonus amount is edited in the <a class="adm-link" href="/m/admin/plan-editor.php">plan editor</a>. Changes start on a future Monday and need a second admin's approval.</p><p class="adm-muted">Current: Fast Start <?= esc(rtrim(rtrim(number_format((float)$liveRules['fast_start_rate']*100,2),'0'),'.')) ?>%, customer commission <?= esc(rtrim(rtrim(number_format((float)$liveRules['customer_rate']*100,2),'0'),'.')) ?>%, 40% rule limit <?= esc(rtrim(rtrim(number_format((float)$liveRules['aggregate_cap']*100,2),'0'),'.')) ?>%.</p><p><a class="btn btn-teal" href="/m/admin/plan-editor.php">Open plan editor</a> <a class="btn btn-out" href="/m/admin/commission-reports.php">Commission reports</a></p></section>
</div>
<?php admin_foot(); ?>
