<?php
/* STOCKIST package: admin menu entries and role routes (see README.md in this folder). */
return [
    'items' => [
        ['section' => 'Stockists', 'label' => 'Stockists', 'href' => '/m/admin/stockists.php', 'key' => 'stockists'],
        ['section' => 'Stockists', 'label' => 'Stock purchases', 'href' => '/m/admin/stockist-purchases.php', 'key' => 'stockist-purchases'],
        ['section' => 'Stockists', 'label' => 'Stock transfers', 'href' => '/m/admin/stockist-transfers.php', 'key' => 'stockist-transfers'],
    ],
    'routes' => [
        'fulfilment' => ['stockists.php', 'stockist-view.php', 'stockist-purchases.php', 'stockist-transfers.php'],
        'finance' => ['stockists.php', 'stockist-view.php', 'stockist-purchases.php'],
    ],
];
