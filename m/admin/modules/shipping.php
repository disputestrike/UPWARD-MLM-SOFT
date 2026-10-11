<?php
/* SHIPPING: delivery prices by ZIP code, state or city, for each approved country. */
return [
  'items' => [
    ['section' => 'Orders', 'label' => 'Shipping', 'href' => '/m/admin/shipping.php', 'key' => 'shipping'],
  ],
  'routes' => [
    'finance' => ['shipping.php'],
    'fulfilment' => ['shipping.php'],
  ],
];
