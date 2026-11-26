<?php
declare(strict_types=1);

/* Releases bank-transfer reservations whose hold (payments.bank_transfer_hold_hours, default
   48) has passed with no proof of payment under review: the order is cancelled, the held stock
   and any reserved earnings go back, and the customer is emailed. A reservation with a proof
   waiting is never released here; it waits for staff, and the owner is reminded once a day
   while a proof has waited more than 24 hours. Safe to run every few minutes; a reservation
   is released once. */
return static function (array &$log): void {
    require_once __DIR__.'/../inc/payments.php';
    require_once __DIR__.'/../inc/bank_transfer.php';
    $db = db();
    if (!$db) {
        $log[] = 'Bank-transfer expiry: database unavailable';
        return;
    }
    $released = bank_transfer_release_expired($db, 200);
    $log[] = 'Bank-transfer reservations released: '.$released;
    /* proofs nobody has checked for a day: the owner is reminded once a day while any are waiting */
    if (function_exists('owner_alert_proofs_waiting')) {
        $waiting = owner_alert_proofs_waiting($db);
        if ($waiting > 0) $log[] = 'Payment proofs waiting more than 24 hours: '.$waiting.' (owner reminded)';
    }
};
