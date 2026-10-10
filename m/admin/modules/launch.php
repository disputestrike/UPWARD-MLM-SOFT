<?php
/* LAUNCH: one page showing what stands between "built" and "selling": products (stock, text, prices),
   publish-all, the server settings only the owner can supply, and shipping per approved country. */
return [
  'items' => [
    ['section' => 'Overview', 'label' => 'Launch checklist', 'href' => '/m/admin/launch.php', 'key' => 'launch'],
  ],
  'routes' => [
    'finance' => ['launch.php'],
    'fulfilment' => ['launch.php'],
  ],
];
