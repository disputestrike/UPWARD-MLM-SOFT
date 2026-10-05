<?php
/* BACKOFFICE: bring pack orders reserved at enrollment up to date. When a pack was paid by
   card through Paystack, the bank-transfer reservation it replaced is cancelled now, so it
   cannot be paid a second time; a reservation released by 15-bank-transfer-expiry shows as
   released so the sponsor or partner can reserve it again. Idempotent. */
require_once __DIR__.'/../inc/lib.php';

return static function (array &$log): void {
    $db = db();
    if (!$db) { $log[] = 'Business Center pack orders: database unavailable'; return; }
    $counts = backoffice_pack_reconcile_open($db, 200);
    $log[] = 'Business Center pack orders: '.$counts['checked'].' waiting checked, '.$counts['paid'].' now paid, '.$counts['lapsed'].' released';
};
