<?php
/* Compensation engine admin pages (Upward 40 plan). */
return [
    'items' => [
        ['section' => 'Money', 'label' => 'Plan editor', 'href' => '/m/admin/plan-editor.php', 'key' => 'plan-editor'],
        ['section' => 'Money', 'label' => 'Ranks', 'href' => '/m/admin/ranks.php', 'key' => 'ranks'],
        ['section' => 'Money', 'label' => 'Point adjustments', 'href' => '/m/admin/adjustments.php', 'key' => 'adjustments'],
        ['section' => 'Reports', 'label' => 'Commission reports', 'href' => '/m/admin/commission-reports.php', 'key' => 'commission-reports'],
    ],
    'routes' => [
        'finance' => ['plan-editor.php', 'ranks.php', 'adjustments.php', 'commission-reports.php'],
        'viewer' => ['commission-reports.php'],
    ],
];
