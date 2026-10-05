<?php
declare(strict_types=1);

/* Releases bank-transfer reservations whose hold (payments.bank_transfer_hold_hours, default
   72) has passed with no proof of payment under review: the order is cancelled, the held stock
   and any reserved earnings go back, and the customer is emailed. Safe to run every few
   minutes; a reservation is released once. */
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
};
