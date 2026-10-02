<?php
/* SUPPORT package: tickets, KYC, payout-account verification, partner announcements.
   support-settings.php has no role route on purpose: only the admin role may change it. */
return [
  'items' => [
    ['section' => 'People', 'label' => 'Support tickets', 'href' => '/m/admin/tickets.php', 'key' => 'tickets'],
    ['section' => 'People', 'label' => 'KYC review', 'href' => '/m/admin/kyc.php', 'key' => 'kyc'],
    ['section' => 'Money', 'label' => 'Payout accounts', 'href' => '/m/admin/payout-profiles.php', 'key' => 'payout-profiles'],
    ['section' => 'Marketing', 'label' => 'Partner announcements', 'href' => '/m/admin/announcements.php', 'key' => 'announcements'],
    ['section' => 'Settings', 'label' => 'Support settings', 'href' => '/m/admin/support-settings.php', 'key' => 'support-settings'],
  ],
  'routes' => [
    'support' => ['tickets.php', 'kyc.php', 'support-file.php', 'announcements.php'],
    'finance' => ['payout-profiles.php', 'kyc.php', 'support-file.php'],
    'marketing' => ['announcements.php'],
  ],
];
