<?php
/* The product feed for catalog ads: paste https://<site>/m/catalog.php into Meta Commerce Manager (a scheduled data
   feed) and Google Merchant Center (a scheduled fetch). US dollars by default; ?country=NG lists the naira prices of a
   country open for selling. Built by m/inc/catalog_feed.php from what the shop sells right now. Admin > Launch checklist
   shows the address. */
require_once __DIR__.'/inc/lib.php';
require_once __DIR__.'/inc/catalog_feed.php';
/* a feed reader is not a shopper: no session is kept for it, and nothing it receives sets a cookie or forbids caching */
if (session_status() === PHP_SESSION_ACTIVE) @session_abort();
foreach (['Set-Cookie', 'Pragma', 'Expires'] as $__h) header_remove($__h);
public_storefront_guard();
$country = catalog_feed_country(is_string($_GET['country'] ?? null) ? (string)$_GET['country'] : '');
if (!$country) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    header('Cache-Control: no-store');
    echo "There is no product feed for that country. Use ?country= with a country open for selling, or leave it off for US dollars.\n";
    exit;
}
$base = canonical_base_url();
$body = catalog_feed_xml(catalog_feed_items($country, $base), $country, $base);
$etag = '"'.substr(hash('sha256', $body), 0, 32).'"';
header('Content-Type: application/xml; charset=utf-8');
header('Cache-Control: public, max-age=3600');   /* the platforms fetch it daily or hourly; a bundle's end time travels in the feed itself */
header('ETag: '.$etag);
header('X-Robots-Tag: noindex');
if (trim((string)($_SERVER['HTTP_IF_NONE_MATCH'] ?? '')) === $etag) { http_response_code(304); exit; }
echo $body;
