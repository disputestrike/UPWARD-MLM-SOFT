<?php
/* XML sitemap for the storefront — static pages + every shoppable product. */
require __DIR__.'/inc/lib.php';
header('Content-Type: application/xml; charset=utf-8');
$host = ($_SERVER['HTTP_HOST'] ?? 'upwardint.com');
$scheme = ((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http');
$base = $scheme.'://'.$host;
$static = ['/m/index.php','/m/shop.php','/m/collection.php?line=capsules','/m/collection.php?line=gummies','/m/collection.php?line=skincare','/m/collection.php?line=shysh','/m/bundles.php','/m/revive.php','/m/refer.php','/m/quiz.php','/m/story.php','/m/legal.php?doc=privacy','/m/legal.php?doc=terms','/m/legal.php?doc=returns','/m/legal.php?doc=shipping'];
echo '<?xml version="1.0" encoding="UTF-8"?>'."\n".'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";
foreach ($static as $u) echo '  <url><loc>'.htmlspecialchars($base.$u, ENT_XML1).'</loc><changefreq>weekly</changefreq></url>'."\n";
foreach (products(" where price>0 and status<>'0' and product_name<>'' and product_name<>'aa' order by product_id ") as $p)
  echo '  <url><loc>'.htmlspecialchars($base.'/m/product.php?id='.(int)$p['product_id'], ENT_XML1).'</loc><changefreq>weekly</changefreq></url>'."\n";
echo '</urlset>';
