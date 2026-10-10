<?php
/* PARTNER-EMAIL: email Brand Partners (all, or by country / whether they have set up their Business Center)
   and download the list as a spreadsheet. Marketing and admin roles. */
return [
  'items' => [
    ['section' => 'Marketing', 'label' => 'Email partners', 'href' => '/m/admin/partner-email.php', 'key' => 'partner-email'],
  ],
  'routes' => [
    'marketing' => ['partner-email.php'],
  ],
];
