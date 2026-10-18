<?php
declare(strict_types=1);

/*
 * The scheduled jobs, run every ~15 minutes by m/cron.php (in-container scheduler, Railway cron or an authenticated
 * POST), or at once from Admin > Scheduled jobs. One run at a time across every container and trigger. Each run is
 * written to m_cron_runs so the office can see the jobs are running and what each one did.
 */
require_once __DIR__.'/mailer.php';
require_once __DIR__.'/pay.php';
require_once __DIR__.'/orders.php';
require_once __DIR__.'/payments.php';
require_once __DIR__.'/reconciliation.php';

/* ['status' => ok|failed|skipped, 'log' => string[], 'failures' => string[]] */
function cron_run_all(string $trigger = 'scheduler'): array
{
    $db = function_exists('db') ? db() : null;
    $lock = $db ? $db->query("SELECT GET_LOCK('upward_cron_run', 0) AS got") : false;
    if (!$lock || (int)($lock->fetch_assoc()['got'] ?? 0) !== 1) {
        return ['status' => 'skipped', 'log' => ['Upward cron: another run is in progress; skipped.'], 'failures' => []];
    }
    $startedAt = date('Y-m-d H:i:s');
    $log = ['Upward lifecycle cron @ '.date('c')];
    $failures = [];
    try {
        $log[] = 'Expired payment intents released: '.payment_release_expired_intents(100);
        $reconciliation = reconciliation_run();
        $log[] = 'Daily reconciliation: '.($reconciliation['status'] ?? 'failed').' (critical '.(int)($reconciliation['critical_count'] ?? 0).')';
        lifecycle_generate($log);
        /* every m/cron.d/*.php returns a callable(array &$log): void; each job is isolated, so one failing job never stops
           the others or the email queue */
        $jobs = glob(__DIR__.'/../cron.d/*.php') ?: [];
        sort($jobs, SORT_STRING);
        foreach ($jobs as $file) {
            try {
                $job = require $file;
                if (is_callable($job)) $job($log);
            } catch (Throwable $error) {
                $log[] = 'Job '.basename($file).' failed: '.$error->getMessage();
                $failures[] = basename($file).': '.$error->getMessage();
            }
        }
        mail_process_queue(100, $log);
    } catch (Throwable $error) {
        $log[] = 'Run stopped: '.$error->getMessage();
        $failures[] = 'run: '.$error->getMessage();
    }
    /* some jobs catch their own errors and only log them (the weekly close that could not calculate, a job with no
       database): those count as failures too, so the run is not recorded as ok and the owner is told */
    foreach (cron_failure_lines($log) as $line) $failures[] = $line;
    $failures = array_values(array_unique($failures));
    /* the owner hears about it: failed jobs, and email that has been failing for more than an hour */
    if (function_exists('ops_alert')) {
        $stuck = $db->query("SELECT COUNT(*) FROM m_email_queue WHERE status='failed' AND COALESCE(claimed_at,created_at) < NOW() - INTERVAL 1 HOUR");
        $stuckCount = $stuck ? (int)$stuck->fetch_row()[0] : 0;
        if ($failures) @ops_alert('Scheduled job failed', "These scheduled jobs failed on the last run:\n\n".implode("\n", $failures)."\n\nThey run again every 15 minutes; if this repeats, check Admin > Scheduled jobs and the server log.");
        if ($stuckCount > 0) @ops_alert('Email is not going out', "{$stuckCount} email(s) have been failing for over an hour. Check the email keys on the server (RESEND_API_KEY, RESEND_FROM) and Admin > Dashboard.");
    }
    $status = $failures ? 'failed' : 'ok';
    cron_record_run($db, $trigger, $startedAt, $status, $log, $failures);
    $db->query("DO RELEASE_LOCK('upward_cron_run')");
    return ['status' => $status, 'log' => $log, 'failures' => $failures];
}

/* Log lines that report a failure in words: a calculation that could not run, a job without its database or lookup,
   a failed reconciliation. Lines already counted as a thrown job failure ("Job x failed:") are left to that path. */
function cron_failure_lines(array $log): array
{
    $out = [];
    foreach ($log as $line) {
        $line = (string)$line;
        if (str_starts_with($line, 'Job ')) continue;
        if (preg_match('/could not calculate|database unavailable|lookup failed|module not loaded|^Daily reconciliation: failed/i', $line)) $out[] = $line;
    }
    return $out;
}

function cron_record_run(mysqli $db, string $trigger, string $startedAt, string $status, array $log, array $failures): void
{
    $text = implode("\n", $log);
    $failed = implode("\n", $failures);
    $trigger = substr($trigger, 0, 120);
    $st = $db->prepare('INSERT INTO m_cron_runs (trigger_source,started_at,finished_at,status,log_text,failures) VALUES (?,?,NOW(),?,?,?)');
    if (!$st) return; /* before the migration has run: the run still happened */
    $st->bind_param('sssss', $trigger, $startedAt, $status, $text, $failed);
    $st->execute();
    $db->query('DELETE FROM m_cron_runs WHERE started_at < NOW() - INTERVAL 30 DAY');
}

/* What each job does in one line; a job without a line here shows the first sentence of its own header comment. */
function cron_job_list(): array
{
    $plain = [
        '15-bank-transfer-expiry.php' => 'Cancels bank-transfer orders nobody paid within the hold time and puts the stock back.',
        '17-refund-commissions.php' => 'Takes back the affiliate commission on any fully refunded order that still has one.',
        '20-compensation.php' => 'Calculates each finished commission week (Monday to Sunday, US Central), moves cleared pay to available, sends activity reminders. A person approves and posts the week.',
        '30-smartship.php' => 'Sends Smartship reminders and places the reorders that are due.',
        '40-support.php' => 'Closes answered support tickets after 14 days without a reply.',
        '45-backoffice.php' => 'Keeps pack orders reserved at sign-up in step with their payment.',
        '50-notifications.php' => 'Queues account emails: refunds, weekly statements, payouts, rank-ups, new team members.',
        '60-reserved-orders.php' => 'Reminds, then cancels, orders left unpaid for 7 days.',
        '70-geoip.php' => 'Keeps the visitor-country list up to date so prices show in the right currency.',
    ];
    $out = [];
    $files = glob(__DIR__.'/../cron.d/*.php') ?: [];
    sort($files, SORT_STRING);
    foreach ($files as $file) {
        $name = basename($file);
        if (isset($plain[$name])) { $out[] = ['file' => $name, 'about' => $plain[$name]]; continue; }
        $src = (string)file_get_contents($file);
        $about = preg_match('~/\*+\s*(.+?)\*/~s', $src, $m) ? trim((string)preg_replace('/\s+/', ' ', str_replace('*', '', $m[1]))) : '';
        $out[] = ['file' => $name, 'about' => preg_match('/^(.+?[.!?])(\s|$)/', $about, $s) ? $s[1] : $about];
    }
    return $out;
}
