<?php
/* LAB REPORTS: upload, check and publish independent laboratory reports (shown on the public Quality page). */
return [
  'items' => [
    ['section' => 'Content', 'label' => 'Lab reports', 'href' => '/m/admin/lab-reports.php', 'key' => 'lab-reports'],
  ],
  'routes' => [
    'marketing' => ['lab-reports.php'],
  ],
];
