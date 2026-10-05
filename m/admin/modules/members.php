<?php
/* ADMIN-MEMBERS: Brand Partner list and detail, genealogy, ID cards, read-only "view as" and
   two-person member changes. Actions inside the pages are further limited by role through
   members_can(): support edits profiles, changes active/inactive and requests two-person
   changes; only the admin role approves them. Customers, enrollment and Admin users stay
   admin-only (core routes). */
return [
  'items' => [
    ['section' => 'People', 'label' => 'Brand Partners', 'href' => '/m/admin/members.php', 'key' => 'members'],
    ['section' => 'People', 'label' => 'Genealogy', 'href' => '/m/admin/genealogy.php', 'key' => 'genealogy'],
  ],
  'routes' => [
    'viewer'  => ['members.php', 'member.php', 'genealogy.php'],
    'support' => ['members.php', 'member.php', 'genealogy.php', 'view-as.php', 'id-card.php'],
    'finance' => ['members.php', 'member.php', 'genealogy.php', 'view-as.php'],
  ],
];
