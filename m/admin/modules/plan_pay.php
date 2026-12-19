<?php
/* REWARD PLAN PAY: the Friday pay batches of the Reward Plan, as a dry run (finance or admin). Nothing is sent. */
return [
  'items' => [
    ['section' => 'Money', 'label' => 'Reward Plan pay', 'href' => '/m/admin/plan-pay.php', 'key' => 'plan-pay'],
  ],
  'routes' => [
    'finance' => ['plan-pay.php'],
  ],
];
