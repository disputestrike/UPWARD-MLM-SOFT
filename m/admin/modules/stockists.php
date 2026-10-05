<?php
return [
  'items'=>[
    ['section'=>'Stockists','label'=>'Stockists','href'=>'/m/admin/stockists.php','key'=>'stockists'],
    ['section'=>'Stockists','label'=>'Stockist purchases','href'=>'/m/admin/stockist-purchases.php','key'=>'stockist-purchases'],
    ['section'=>'Stockists','label'=>'Stockist transfers','href'=>'/m/admin/stockist-transfers.php','key'=>'stockist-transfers'],
  ],
  'routes'=>[
    'fulfilment'=>['stockists.php','stockist-view.php','stockist-purchases.php','stockist-transfers.php'],
    'finance'=>['stockist-purchases.php'],
    'stockist'=>['stockists.php','stockist-view.php','stockist-purchases.php','stockist-transfers.php'],
  ],
];
