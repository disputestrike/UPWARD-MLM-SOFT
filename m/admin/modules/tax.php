<?php
/* TAX: the yearly 1099 report for US Brand Partners (finance or admin). */
return [
  'items' => [
    ['section' => 'Money', 'label' => '1099 report', 'href' => '/m/admin/tax-1099.php', 'key' => 'tax-1099'],
  ],
  'routes' => [
    'finance' => ['tax-1099.php'],
  ],
];
