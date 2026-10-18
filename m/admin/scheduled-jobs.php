<?php
/* Scheduled jobs: proof that the weekly commission close, maturity, payment expiry, Smartship renewals and the email queue
   are running (every run is logged), and a button to run them all now. */
require_once __DIR__.'/inc.php';
require_once __DIR__.'/../inc/cron_runner.php';
admin_guard();

$db = db();
$canRun = admin_role_allows(['admin', 'finance']) || admin_operator_role() === 'legacy';
$message = ''; $error = ''; $justRan = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$canRun) $error = 'An admin or finance operator is required.';
    elseif (!csrf_ok($_POST['csrf'] ?? '')) $error = 'Your session expired. Please retry.';
    else {
        @set_time_limit(300);
        $justRan = cron_run_all('admin:'.(admin_operator_id() !== '' ? admin_operator_id() : 'legacy'));
        if ($justRan['status'] === 'skipped') $error = 'The jobs are running right now from the scheduler; refresh in a minute.';
        elseif ($justRan['status'] === 'failed') $error = 'The jobs ran, and '.count($justRan['failures']).' failed. The log is below.';
        else $message = 'All scheduled jobs ran.';
    }
}

$runs = a_rows('SELECT id,trigger_source,started_at,finished_at,status,log_text,failures FROM m_cron_runs ORDER BY id DESC LIMIT 25');
$lastScheduled = (string)a_scalar("SELECT MAX(started_at) FROM m_cron_runs WHERE trigger_source='scheduler'", '');
$minutesAgo = $lastScheduled !== '' ? (int)floor((time() - strtotime($lastScheduled)) / 60) : null;
$healthy = $minutesAgo !== null && $minutesAgo <= 35;

admin_head('Scheduled jobs', 'scheduled-jobs');
admin_pagehead('Scheduled jobs', 'They run on their own every 15 minutes. Each run is listed here with what every job did.');
if ($message) echo '<div class="auth-alert adm-ok" style="margin-bottom:1rem">'.esc($message).'</div>';
if ($error) echo '<div class="auth-alert" style="margin-bottom:1rem">'.esc($error).'</div>';
?>
<div class="dgrid">
 <div class="dstat"><div class="dlab">Scheduler</div><div class="dval"><?= $healthy ? 'Running' : ($minutesAgo === null ? 'No runs yet' : 'Stopped') ?></div></div>
 <div class="dstat"><div class="dlab">Last automatic run</div><div class="dval"><?= $minutesAgo === null ? '—' : esc($minutesAgo < 1 ? 'just now' : $minutesAgo.' min ago') ?></div></div>
 <div class="dstat"><div class="dlab">Runs in the last day</div><div class="dval"><?= (int)a_scalar("SELECT COUNT(*) FROM m_cron_runs WHERE started_at >= NOW() - INTERVAL 1 DAY", 0) ?></div></div>
 <div class="dstat"><div class="dlab">Failed in the last day</div><div class="dval"><?= (int)a_scalar("SELECT COUNT(*) FROM m_cron_runs WHERE status='failed' AND started_at >= NOW() - INTERVAL 1 DAY", 0) ?></div></div>
</div>
<?php if (!$healthy): ?><div class="dpanel" style="margin-top:18px"><p><b>No automatic run in the last 35 minutes.</b> On the server the scheduler starts with the app (<code>CRON_IN_CONTAINER</code>, on unless set to 0). Until it runs, use the button below; the weekly close, payment expiry and email only happen when the jobs run.</p></div><?php endif; ?>
<div class="dcols">
 <section class="dpanel"><h3>Run them now</h3><p class="adm-muted">Runs every job once, the same as the scheduler. The weekly close only calculates a week that has ended; approving and posting stay with people.</p>
  <form method="post"><input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>"><button class="btn btn-teal" type="submit" <?= $canRun ? '' : 'disabled' ?>>Run all jobs now</button></form></section>
 <section class="dpanel"><h3>The jobs</h3><table class="dtable"><tr><th>Job</th><th>What it does</th></tr>
  <tr><td>Payments</td><td>Releases expired payment holds; runs the daily reconciliation.</td></tr>
  <?php foreach (cron_job_list() as $job): ?><tr><td><code><?= esc($job['file']) ?></code></td><td><?= esc($job['about']) ?></td></tr><?php endforeach; ?>
  <tr><td>Email</td><td>Sends everything queued (needs the email keys on the server).</td></tr>
 </table></section>
</div>
<div class="dpanel" style="margin-top:18px"><h3>Recent runs</h3><table class="dtable"><tr><th>Started</th><th>By</th><th>Status</th><th>What happened</th></tr>
<?php if (!$runs): ?><tr><td colspan="4">No runs recorded yet.</td></tr><?php else: foreach ($runs as $i => $run): ?>
 <tr><td><?= esc((string)$run['started_at']) ?></td><td><?= esc((string)$run['trigger_source']) ?></td><td><?= a_pill((string)$run['status'] === 'ok' ? 'pass' : (string)$run['status']) ?></td>
  <td><details<?= $i === 0 ? ' open' : '' ?>><summary><?= esc((string)$run['failures'] !== '' ? strtok((string)$run['failures'], "\n") : (count(explode("\n", (string)$run['log_text'])).' lines')) ?></summary><pre style="white-space:pre-wrap;font-size:.82rem;margin:.5rem 0 0"><?= esc((string)$run['log_text']) ?></pre></details></td></tr>
<?php endforeach; endif; ?></table></div>
<?php admin_foot(); ?>
