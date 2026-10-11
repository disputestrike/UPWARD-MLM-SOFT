# Admin modules

Each PHP file here returns an array registering admin menu items and role routes:

```php
return [
  'items'  => [[ 'section'=>'Money', 'label'=>'Countries & rates', 'href'=>'/m/admin/countries.php', 'key'=>'countries' ]],
  'routes' => [ 'finance' => ['countries.php'] ],
];
```

The admin role can open every page. Sections: Overview, Orders, Catalogue, Money, People, Marketing, Content, Reports, Stockists, Settings.
