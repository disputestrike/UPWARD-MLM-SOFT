<?php
/* XML sitemap for the storefront — static pages + every shoppable product. */
require_once __DIR__.'/inc/lib.php';
header('Content-Type: application/xml; charset=utf-8');
$base = canonical_base_url();
$static = ['/m/index.php','/m/shop.php','/m/bundles.php','/m/story.php','/m/challenges.php','/m/challenge-preview.php','/m/challenge-preview.php?challenge=move-nourish-14','/m/challenge-results.php','/m/quality.php','/m/faq.php','/m/contact.php','/m/quiz.php','/m/news.php','/m/income-disclosure.php','/m/legal.php?doc=privacy','/m/legal.php?doc=terms','/m/legal.php?doc=challenge-privacy','/m/legal.php?doc=challenge-terms','/m/legal.php?doc=returns','/m/legal.php?doc=shipping'];
echo '<?xml version="1.0" encoding="UTF-8"?>'."\n".'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";
foreach (array_keys(learn_articles()) as $slug) $static[] = learn_url($slug);
$static[] = '/m/learn.php'; $static[] = '/m/ingredients.php'; $static[] = '/m/reviews.php'; $static[] = '/m/brand-partners.php';
foreach ($static as $u) echo '  <url><loc>'.htmlspecialchars($base.$u, ENT_XML1).'</loc><changefreq>weekly</changefreq></url>'."\n";
if (storefront_enabled()) {
  foreach (products(" where price>0 and status<>'0' and product_name<>'' and product_name<>'aa' order by product_id ") as $p)
    echo '  <url><loc>'.htmlspecialchars($base.'/m/product.php?id='.(int)$p['product_id'], ENT_XML1).'</loc><changefreq>weekly</changefreq></url>'."\n";
}
echo '</urlset>';
