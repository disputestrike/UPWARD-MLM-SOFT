<?php
declare(strict_types=1);

/*
 * The scheduled jobs, run every ~15 minutes by m/cron.php (in-container scheduler, Railway cron or an authenticated
 * POST), or at once from Admin > Scheduled jobs. One run at a time across every container and trigger for THIS
 * database: the lock carries the database name, so a second copy of the site on the same MySQL server (staging next
 * to production) runs its own jobs instead of taking turns with this one. Each run is written to m_cron_runs so the
 * office can see the jobs are running and what each one did; a run skipped because another was in progress is
 * recorded too, as 'skipped' (go-live audit 2026-11-12, #120). health.php and the Launch checklist read the last
 * finished run from there (scheduler_status in m/inc/notify.php).
 */
require_once __DIR__.'/mailer.php';
require_once __DIR__.'/pay.php';
require_once __DIR__.'/orders.php';
require_once __DIR__.'/payments.php';
require_once __DIR__.'/reconciliation.php';

/* ['status' => ok|failed|skipped, 'log' => string[], 'failures' => string[]] */
/* The scheduler lock for this database. MySQL lock names are server-wide and at most 64 characters. */
function cron_lock_name(mysqli $db): string
{
    $res = $db->query('SELECT DATABASE()');
    $name = $res ? (string)($res->fetch_row()[0] ?? '') : '';
    return substr('upward_cron_run:'.$name, 0, 64);
}

function cron_run_all(string $trigger = 'scheduler'): array
{
    $GLOBALS['upward_catalog_everything'] = true;   /* a job has no visitor: it sees every country's packs (inc/plan_shop.php) */
    $db = function_exists('db') ? db() : null;
    /* The jobs need the schema the migrations build. On a database the migrations have not reached (production on
       2026-12-03: connected, no tables), every run used to stop on "Call to a member function bind_param() on false".
       Say what is wrong instead, and touch nothing. */
    if ($db && function_exists('schema_status')) {
        $schema = schema_status($db);
        if (empty($schema['installed'])) {
            $line = 'Run stopped: the database schema is not installed ('.(int)$schema['pending'].' of '.(int)$schema['total']
                  .' migrations not applied). Run php /opt/upward/bin/migrate.php (DEPLOY-RAILWAY.md).';
            return ['status' => 'failed', 'log' => ['Upward lifecycle cron @ '.date('c'), $line], 'failures' => [$line]];
        }
    }
    $lockName = $db ? cron_lock_name($db) : '';
    $lockSql = $db ? "'".$db->real_escape_string($lockName)."'" : "''";
    $lock = $db ? $db->query("SELECT GET_LOCK({$lockSql}, 0) AS got") : false;
    if (!$lock || (int)($lock->fetch_assoc()['got'] ?? 0) !== 1) {
        $skipped = ['Upward cron: another run is in progress; skipped.'];
        if ($db) cron_record_run($db, $trigger, date('Y-m-d H:i:s'), 'skipped', $skipped, []);
        return ['status' => 'skipped', 'log' => $skipped, 'failures' => []];
    }
    $startedAt = date('Y-m-d H:i:s');
    $log = ['Upward lifecycle cron @ '.date('c')];
    $failures = [];
    try {
        $log[] = 'Expired payment intents released: '.payment_release_expired_intents(100, $log);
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
        /* failing now (four tries or more, still being retried) or given up on, in the last three days */
        $stuck = $db->query("SELECT COUNT(*) FROM m_email_queue WHERE delivery_status='failed' AND status IN ('queued','failed') AND attempts>=4 AND created_at < NOW() - INTERVAL 1 HOUR AND created_at > NOW() - INTERVAL 3 DAY");
        $stuckCount = $stuck ? (int)$stuck->fetch_row()[0] : 0;
        if ($failures) @ops_alert('Scheduled job failed', "These scheduled jobs failed on the last run:\n\n".implode("\n", $failures)."\n\nThey run again every 15 minutes; if this repeats, check Admin > Scheduled jobs and the server log.");
        if ($stuckCount > 0) @ops_alert('Email is not going out', "{$stuckCount} email(s) have been failing for over an hour. Check the email keys on the server (RESEND_API_KEY, RESEND_FROM) and Admin > Dashboard.");
    }
    $status = $failures ? 'failed' : 'ok';
    cron_record_run($db, $trigger, $startedAt, $status, $log, $failures);
    $db->query("DO RELEASE_LOCK({$lockSql})");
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
        if (preg_match('/could not calculate|database unavailable|lookup failed|module not loaded|^Daily reconciliation: failed|^Partner facts: not updated|^Reward Plan weeks: not worked out|^Reward Plan pay: (not built|comp\.engine is live)/i', $line)) $out[] = $line;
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
        '15-bank-transfer-expiry.php' => 'Cancels bank-transfer orders nobody paid within the hold time, puts the stock back and emails the customer. An order with a proof of payment waiting is left for staff.',
        '17-refund-commissions.php' => 'Takes back the affiliate commission on any fully refunded order that still has one.',
        '20-compensation.php' => 'Calculates each finished commission week (Monday to Sunday, US Central), moves cleared pay to available, sends activity reminders. One person approves the week and another posts it; a week with no sales closes by itself.',
        '30-smartship.php' => 'Sends Smartship reminders and places the reorders that are due.',
        '40-support.php' => 'Closes answered support tickets after 14 days without a reply.',
        '45-backoffice.php' => 'Keeps pack orders reserved at sign-up in step with their payment.',
        '47-partner-facts.php' => 'Keeps the Reward Plan\'s facts about each Brand Partner current: when they joined, whether and when they bought their first pack, and each customer\'s first order. Nothing pays from them yet.',
        '49-plan-weeks.php' => 'Works out each week of the Reward Plan with the new pay engine, beside the current one, and works a week out again after a refund, a late Smartship or a payment recorded late. Paid to nobody; only while comp.engine is shadow and plan.first_close is set.',
        '49.5-plan-pay.php' => 'Builds the Reward Plan\'s Friday pay for each stored week as a dry run: who would be paid, who waits (under $5, no verified bank account) and what is owed. Nothing is paid or sent; finance checks and approves each batch and can download the bank file to review.',
        '50-notifications.php' => 'Queues account emails: refunds, weekly statements, payouts, rank-ups, new team members.',
        '55-back-in-stock.php' => 'Emails shoppers who asked to hear when a sold-out product came back, once it can be bought again.',
        '60-reserved-orders.php' => 'Reminds, then cancels and emails, reserved orders left unpaid for 7 days. Bank-transfer orders and orders with a proof waiting are left alone.',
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
