<?php
/* PAYMENTS package: payment settings (methods, bank accounts, hold time, Paystack status) and
   the finance routes it extends. Bank account changes and money movements stay two-person. */
return [
  'items' => [
    ['section'=>'Money', 'label'=>'Payment settings', 'href'=>'/m/admin/payment-settings.php', 'key'=>'payment-settings'],
    ['section'=>'Money', 'label'=>'Payments to review', 'href'=>'/m/admin/payment-review.php', 'key'=>'payment-review'],
  ],
  'routes' => [
    'finance' => ['payment-settings.php', 'manual-payments.php', 'manual-proof.php', 'financial-actions.php', 'payment-review.php'],
  ],
];
