<?php
/* ADMIN-MEMBERS: Brand Partner list and detail, genealogy, ID cards, read-only "view as",
   two-person network changes and customer editing. Mutations inside the pages are further
   limited by role (see members_can() calls); the admin role can open every page. */
return [
  'items' => [
    ['section' => 'People', 'label' => 'Brand Partners', 'href' => '/m/admin/members.php', 'key' => 'members'],
    ['section' => 'People', 'label' => 'Genealogy', 'href' => '/m/admin/genealogy.php', 'key' => 'genealogy'],
    ['section' => 'People', 'label' => 'Network changes', 'href' => '/m/admin/member-changes.php', 'key' => 'member-changes'],
  ],
  'routes' => [
    'viewer'  => ['members.php', 'member.php', 'genealogy.php'],
    'support' => ['members.php', 'member.php', 'genealogy.php', 'view-as.php', 'id-card.php'],
    'finance' => ['members.php', 'member.php', 'genealogy.php', 'view-as.php'],
    'stockist' => ['members.php', 'member.php'],
  ],
];
