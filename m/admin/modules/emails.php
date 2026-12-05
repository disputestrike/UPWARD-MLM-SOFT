<?php
/* EMAILS: every email Upward sends, who gets it, and whether it is on (Flows), and the send settings: heading font,
   time zone, morning send hour, quiet hours and the marketing frequency cap (Settings). Marketing and admin roles. */
return [
  'items' => [
    ['section' => 'Marketing', 'label' => 'Emails', 'href' => '/m/admin/emails.php', 'key' => 'emails'],
  ],
  'routes' => [
    'marketing' => ['emails.php'],
  ],
];
