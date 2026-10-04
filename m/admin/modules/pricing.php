<?php
/* PRICING: country rates and the channel discount percentages. Finance runs both pages;
   the admin role opens every page, including Products. */
return [
  'items' => [
    ['section' => 'Money', 'label' => 'Countries & rates', 'href' => '/m/admin/countries.php', 'key' => 'countries'],
    ['section' => 'Money', 'label' => 'Pricing', 'href' => '/m/admin/pricing.php', 'key' => 'pricing'],
  ],
  'routes' => [
    'finance' => ['countries.php', 'pricing.php'],
  ],
];
