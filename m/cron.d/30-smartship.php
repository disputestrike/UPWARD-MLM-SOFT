<?php
declare(strict_types=1);

/* SMARTSHIP: send renewal notices and run due automatic reorders. Idempotent on every run. */
return static function (array &$log): void {
    require_once __DIR__.'/../inc/smartship.php';
    $db = db();
    if (!$db) {
        $log[] = 'Smartship: database unavailable';
        return;
    }
    /* The legal/pricing approval gate: no notices and no charges while Smartship is not offered. */
    if (!subscriptions_enabled()) {
        $log[] = 'Smartship: not offered (subscriptions not enabled); nothing run';
        return;
    }
    $notices = smartship_send_notices($db);
    $annual = smartship_send_annual_reminders($db);   /* once a year, on the day each Smartship started */
    $runs = smartship_run_due($db);
    $log[] = 'Smartship: notices='.$notices.' annual='.$annual.' due='.(int)$runs['due'].' renewed='.(int)$runs['renewed'].' failed='.(int)$runs['failed'].' duplicate='.(int)$runs['duplicate'].' held='.(int)$runs['held'];
};
