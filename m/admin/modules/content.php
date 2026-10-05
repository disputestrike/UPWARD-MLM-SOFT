<?php
/* CONTENT package: website content (marketing), income disclosure figures (finance) and
   company details / footer links (admin only — the admin role opens every page). */
return [
  'items' => [
    ['section'=>'Content', 'label'=>'Pages & policies', 'href'=>'/m/admin/content-pages.php', 'key'=>'content-pages'],
    ['section'=>'Content', 'label'=>'FAQ', 'href'=>'/m/admin/content-faq.php', 'key'=>'content-faq'],
    ['section'=>'Content', 'label'=>'News', 'href'=>'/m/admin/content-news.php', 'key'=>'content-news'],
    ['section'=>'Content', 'label'=>'Homepage banners', 'href'=>'/m/admin/content-banners.php', 'key'=>'content-banners'],
    ['section'=>'Content', 'label'=>'Income disclosure', 'href'=>'/m/admin/content-income.php', 'key'=>'content-income'],
    ['section'=>'Settings', 'label'=>'Site settings', 'href'=>'/m/admin/site-settings.php', 'key'=>'site-settings'],
  ],
  'routes' => [
    'marketing' => ['content-pages.php', 'content-faq.php', 'content-news.php', 'content-banners.php'],
    'finance' => ['content-income.php'],
  ],
];
