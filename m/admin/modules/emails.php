<?php
/* EMAILS: every email Upward sends (Admin > Emails: health, flows, the owner switches for each marketing program,
   previews, test sends, the outbox, the gallery and the send settings) and the seasonal and one-off campaigns (Admin >
   Campaigns: write, preview, test and schedule). Marketing and admin roles. */
return [
  'items' => [
    ['section' => 'Marketing', 'label' => 'Emails', 'href' => '/m/admin/emails.php', 'key' => 'emails'],
    ['section' => 'Marketing', 'label' => 'Campaigns', 'href' => '/m/admin/campaigns.php', 'key' => 'campaigns'],
  ],
  'routes' => [
    'marketing' => ['emails.php', 'campaigns.php'],
  ],
];
