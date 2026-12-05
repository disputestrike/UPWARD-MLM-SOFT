<?php
/* EMAIL CAMPAIGNS: queues the campaigns the owner scheduled in Admin > Campaigns once their send time comes. Each due
   campaign is checked again first (its code or bundle still live at the send time, every merge tag filled, no Brand
   Partner words outside the partner segment); one that fails goes back to a draft and the owner gets an alert. One that
   passes queues the next 500 people in address order, after the address it stopped at last run, until none are left
   (status sent). A campaign whose email is switched off waits, and goes back to a draft 2 days after its send time.
   Idempotent: each person's email carries the campaign and their address as its dedupe key. */
require_once __DIR__.'/../inc/lib.php';
require_once __DIR__.'/../inc/mailer.php';
require_once __DIR__.'/../inc/campaigns.php';

return static function (array &$log): void {
    $db = db();
    if (!$db) { $log[] = 'Campaigns: database unavailable'; return; }
    campaigns_job($db, $log);
};
