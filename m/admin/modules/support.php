<?php
/* SUPPORT package: Brand Partner support tickets, KYC review + payout-account verification,
   partner announcements. The admin role opens every page; settings sections inside
   tickets.php and kyc.php are shown and saved for the admin role only. */
return [
  'items' => [
    ['section' => 'People', 'label' => 'Support tickets', 'href' => '/m/admin/tickets.php', 'key' => 'tickets'],
    ['section' => 'People', 'label' => 'KYC & payout accounts', 'href' => '/m/admin/kyc.php', 'key' => 'kyc'],
    ['section' => 'Marketing', 'label' => 'Partner announcements', 'href' => '/m/admin/announcements.php', 'key' => 'announcements'],
  ],
  'routes' => [
    'support' => ['tickets.php'],
    'finance' => ['kyc.php'],
    'marketing' => ['announcements.php'],
  ],
];
