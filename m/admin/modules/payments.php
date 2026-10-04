<?php
/* PAYMENTS package: payment settings (methods, bank accounts, hold time, Paystack status) and
   the finance routes it extends. Bank account changes and money movements stay two-person. */
return [
  'items' => [
    ['section'=>'Money', 'label'=>'Payment settings', 'href'=>'/m/admin/payment-settings.php', 'key'=>'payment-settings'],
  ],
  'routes' => [
    'finance' => ['payment-settings.php', 'manual-payments.php', 'manual-proof.php', 'financial-actions.php'],
  ],
];
