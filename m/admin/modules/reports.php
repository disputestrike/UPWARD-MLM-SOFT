<?php
return [
  'items' => [
    ['section'=>'Reports','label'=>'Reports','href'=>'/m/admin/reports.php','key'=>'reports'],
    ['section'=>'Orders','label'=>'Stock','href'=>'/m/admin/stock.php','key'=>'stock'],
  ],
  'routes' => [
    'viewer' => ['reports.php','report.php'],
    'support' => ['reports.php','report.php'],
    'fulfilment' => ['reports.php','report.php','stock.php'],
    'stockist' => ['reports.php','report.php','stock.php'],
    'finance' => ['reports.php','report.php','stock.php'],
  ],
];
