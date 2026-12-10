<?php
/*
 * The product feed for catalog ads (m/catalog.php): Google Merchant Center and Meta Commerce Manager read it on a
 * schedule. RSS 2.0 with Google's g: namespace, which both accept.
 *
 * It lists what the shop sells, read the way the shop reads it (products(): published, on sale, a pack only while its
 * bottles are in stock, a dated bundle only inside its dates), priced the way the bag prices it (price_unit(), retail, in
 * the feed country's currency). The id is the one the pixel and the Conversions API send as content_ids
 * (track_content_id(): the SKU), so an ad's product and the events it brings are the same item. A bundle is listed at
 * its bundle price as the sale price, with the window it runs in, against the same bottles bought loose (the price the
 * product page strikes through). The description is the product's approved copy as plain text, with the FDA statement;
 * a sentence that names a disease is left out, whatever the copy says.
 */
require_once __DIR__.'/lib.php';
require_once __DIR__.'/track_php.php';   /* track_content_id() */

/* Google's category for dietary supplements, by its full name (Google and Meta take the name or the number). */
const CATALOG_FEED_CATEGORY = 'Health & Beauty > Health Care > Fitness & Nutrition > Vitamins & Supplements';

/* The country a feed is for: '' is the US feed (US dollars); otherwise a country open for selling, or null. */
function catalog_feed_country(string $code): ?array
{
    $code = strtoupper(trim($code));
    if ($code === '') $code = 'US';
    if (!preg_match('/^[A-Z]{2}$/', $code)) return null;
    $country = country_get($code);
    if ($country && (int)$country['enabled'] === 1) return $country;
    if ($code === 'US' && !countries_all()) return country_fallback();   /* no country table yet: dollars at par */
    return null;
}

/* The item id: the SKU, as the pixel sends it (content_ids), or the product number for a product without one. */
function catalog_feed_id(array $p): string
{
    return track_content_id($p);
}

/* In stock: a bottle while it has stock; a pack with contents while its bottles make at least one. */
function catalog_feed_in_stock(array $p): bool
{
    if (function_exists('product_is_pack') && product_is_pack($p) && function_exists('pack_items') && pack_items((int)($p['product_id'] ?? 0))) {
        return pack_available($p) && pack_stock($p) > 0;
    }
    return (int)($p['qty'] ?? 0) > 0;
}

/* Text an XML document may hold: control characters (other than tab and line breaks) are dropped. */
function catalog_feed_text(string $s): string
{
    return (string)preg_replace('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', '', $s);
}

/* The title the product page carries for search: "PressBalance: Blood Pressure & Circulation Support, 60 Capsules" for
   a bottle with a label on file; a pack names its bottles ("Christmas Trio: CellifeIQ, GlucoseMax, CardioFlow"). */
function catalog_feed_title(array $p): string
{
    $name = trim((string)($p['product_name'] ?? ''));
    if (product_is_pack($p)) {
        $names = function_exists('pack_contents') ? (pack_contents($p)['names'] ?? []) : [];
        return mb_substr($names ? $name.': '.implode(', ', $names) : $name, 0, 150);
    }
    $sku = function_exists('facts_sku') ? facts_sku($p) : '';
    $facts = $sku !== '' ? supplement_facts($sku) : null;
    if (!$facts) return mb_substr($name, 0, 150);
    $line = function_exists('product_outcome') ? trim((string)(product_outcome($sku)['seo'] ?? '')) : '';
    $own = $line !== '';   /* an approved title is printed as written, as on the page: the count joins only the label's line */
    if ($line === '') $line = trim((string)($facts['line'] ?? ''));
    $count = $own ? '' : trim((string)($facts['count'] ?? ''));
    if ($line === '') return mb_substr($name, 0, 150);
    /* a search title that already starts with the name is the whole title (the product page does the same) */
    return mb_substr((str_starts_with($line, $name.' ') ? '' : $name.': ').$line.($count !== '' && strlen($line) <= 42 ? ', '.ucwords($count) : ''), 0, 150);
}

/* A sentence that names a disease or promises to treat one: never in a feed, whatever the stored copy says. */
function catalog_feed_disease_sentence(string $sentence): bool
{
    return (bool)preg_match('/\b(cures?|cured|curing|treats?|treated|treating|treatment|diagnos\w*|prevents?|prevented|preventing|prevention|diseases?)\b/i', $sentence);
}

/* The description: the opening of the product's approved copy and what it supports, as plain text, then the FDA
   statement. Markdown is removed; the warnings, directions and ingredient lists stay on the product page. At most
   5,000 characters (Google's limit), cut between sentences. */
function catalog_feed_description(array $p): string
{
    $fdaText = 'These statements have not been evaluated by the Food and Drug Administration. This product is not intended to diagnose, treat, cure, or prevent any disease.';
    $lead = []; $supports = []; $section = 'lead';
    foreach (preg_split('/\R/u', html_entity_decode(strip_tags((string)($p['description'] ?? '')), ENT_QUOTES, 'UTF-8')) ?: [] as $line) {
        $line = trim($line);
        if ($line === '') continue;
        if (preg_match('/^[*\x{2020}]?\s*These statements have not been evaluated by the Food and Drug Administration/u', $line)) continue;
        if (preg_match('/^#{1,3}\s*(.+)$/u', $line, $m)) { $section = stripos($m[1], 'support') !== false ? 'supports' : 'other'; continue; }
        if ($section === 'lead') { if (!preg_match('/^[-*]\s/u', $line)) $lead[] = str_replace('**', '', $line); continue; }
        if ($section === 'supports' && preg_match('/^[-*]\s+(.+)$/u', $line, $m)) $supports[] = trim(str_replace('**', '', $m[1]));
    }
    $text = trim((string)preg_replace('/\s+/u', ' ', implode(' ', $lead)));
    /* each "What it supports" line becomes a sentence of its own, with the claim's asterisk */
    foreach ($supports as $s) {
        $s = rtrim($s, " .*\u{2020}");
        if ($s !== '') $text .= ($text !== '' ? ' ' : '').$s.'.*';
    }
    if ($text === '' && product_is_pack($p)) {
        $names = pack_contents($p)['names'] ?? [];
        if ($names) $text = trim((string)$p['product_name']).': '.implode(', ', $names).' in one order, at one price. Each bottle is the same one sold on its own, with its own label.';
    }
    if ($text === '') $text = trim((string)$p['product_name']).' dietary supplement from Upward.';
    $sentences = preg_split('/(?<=[.!?]|[.!?][*\x{2020}])\s+/u', $text) ?: [$text];
    $kept = array_values(array_filter(array_map('trim', $sentences), static fn(string $s): bool => $s !== '' && !catalog_feed_disease_sentence($s)));
    $marker = (strpos($text, '*') === false && strpos($text, "\u{2020}") !== false) ? "\u{2020}" : '*';
    $fda = (strpos($text, '*') !== false || strpos($text, "\u{2020}") !== false) ? $marker.$fdaText : '';
    $out = '';
    foreach ($kept as $s) {
        if (mb_strlen($out.' '.$s) + mb_strlen($fda) + 1 > 5000) break;
        $out .= ($out !== '' ? ' ' : '').$s;
    }
    if ($out === '') $out = trim((string)$p['product_name']).' dietary supplement from Upward.';
    return catalog_feed_text($out.($fda !== '' ? ' '.$fda : ''));
}

/* An absolute address for a page or picture path; '' for a drawn placeholder (an inline data: picture). */
function catalog_feed_url(string $path, string $base): string
{
    $path = trim($path);
    if ($path === '' || strncmp($path, 'data:', 5) === 0) return '';
    if (preg_match('~^https?://~i', $path)) return $path;
    return $base.($path[0] === '/' ? '' : '/').$path;
}

/* "39.99 USD": an amount in the feed's price format. */
function catalog_feed_price(float $amount, string $currency): string
{
    return number_format($amount, 2, '.', '').' '.strtoupper($currency);
}

/* The feed's items for one country, each a list of fields: id, title, description, link, image_link,
   additional_image_link (a list), availability, price, sale_price, sale_price_effective_date, product_type, gtin. */
function catalog_feed_items(array $country, string $base): array
{
    $code = strtoupper((string)($country['country_code'] ?? 'US'));
    $items = [];
    foreach (products(" where price>0 and status<>'0' and product_name<>'' and product_name<>'aa' order by product_id ") as $p) {
        $isPack = product_is_pack($p);
        $isBundle = $isPack && product_is_bundle($p);
        $offer = $isBundle ? bundle_offer($p) : null;
        if ($offer !== null && !$offer['live']) continue;   /* products() leaves it out already; a bundle outside its dates is never listed */
        $unit = price_unit($p, 'retail', $country);
        if ((float)$unit['local'] <= 0) continue;
        $currency = (string)$unit['currency'];
        $price = catalog_feed_price((float)$unit['local'], $currency); $sale = ''; $window = '';
        if ($offer !== null) {
            $loose = pack_loose_price($p, $country);
            if ($loose > (float)$unit['local'] + 0.009) {
                $price = catalog_feed_price($loose, $currency);
                $sale = catalog_feed_price((float)$unit['local'], $currency);
                $starts = $offer['starts'] instanceof DateTimeImmutable ? $offer['starts'] : bundle_now()->setTimezone(new DateTimeZone((string)$offer['zone']));
                $window = $starts->format('Y-m-d\TH:iO').'/'.$offer['ends']->format('Y-m-d\TH:iO');
            }
        }
        $image = catalog_feed_url(pphoto($p), $base);
        $more = [];
        $entry = $isPack ? null : product_lineup_entry($p);
        if ($entry) foreach (['pack', 'facts', 'life'] as $kind) {
            $u = catalog_feed_url(product_lineup_art($entry, $kind), $base);
            if ($u !== '' && $u !== $image && !in_array($u, $more, true)) $more[] = $u;
        }
        $goal = product_goal($p); $labels = $GLOBALS['GOAL_LABELS'] ?? [];
        $gtin = preg_replace('/\D/', '', (string)($p['gtin'] ?? ''));
        $items[] = [
            'id' => catalog_feed_id($p),
            'title' => catalog_feed_text(catalog_feed_title($p)),
            'description' => catalog_feed_description($p),
            /* the product page; another country's feed opens it in that country, so the page shows the feed's price */
            'link' => $base.'/m/product.php?id='.(int)$p['product_id'].($code !== 'US' ? '&shop_country='.$code : ''),
            'image_link' => $image,
            'additional_image_link' => $more,
            'availability' => catalog_feed_in_stock($p) ? 'in stock' : 'out of stock',
            'price' => $price,
            'sale_price' => $sale,
            'sale_price_effective_date' => $window,
            'product_type' => $isPack ? 'Supplements > Packs' : 'Supplements'.(isset($labels[$goal]) ? ' > '.$labels[$goal] : ''),
            'gtin' => is_string($gtin) && in_array(strlen($gtin), [8, 12, 13, 14], true) ? $gtin : '',
        ];
    }
    return $items;
}

/* The whole feed as XML. */
function catalog_feed_xml(array $items, array $country, string $base): string
{
    $x = static fn(string $s): string => htmlspecialchars(catalog_feed_text($s), ENT_XML1 | ENT_QUOTES, 'UTF-8');
    $code = strtoupper((string)($country['country_code'] ?? 'US'));
    $o = '<?xml version="1.0" encoding="UTF-8"?>'."\n";
    $o .= '<rss version="2.0" xmlns:g="http://base.google.com/ns/1.0"><channel>'."\n";
    $o .= '<title>'.$x('Upward products, '.(string)($country['name'] ?? $code).' ('.strtoupper((string)($country['currency'] ?? 'USD')).')').'</title>'
        .'<link>'.$x($base.'/m/shop.php').'</link><description>'.$x('Every Upward product on sale, with its price, stock and photo.').'</description>'."\n";
    foreach ($items as $it) {
        $o .= '<item><g:id>'.$x($it['id']).'</g:id><title>'.$x($it['title']).'</title><description>'.$x($it['description']).'</description>'
            .'<link>'.$x($it['link']).'</link>';
        if ($it['image_link'] !== '') $o .= '<g:image_link>'.$x($it['image_link']).'</g:image_link>';
        foreach ($it['additional_image_link'] as $u) $o .= '<g:additional_image_link>'.$x($u).'</g:additional_image_link>';
        $o .= '<g:availability>'.$x($it['availability']).'</g:availability><g:price>'.$x($it['price']).'</g:price>';
        if ($it['sale_price'] !== '') $o .= '<g:sale_price>'.$x($it['sale_price']).'</g:sale_price><g:sale_price_effective_date>'.$x($it['sale_price_effective_date']).'</g:sale_price_effective_date>';
        $o .= '<g:brand>Upward</g:brand><g:condition>new</g:condition><g:google_product_category>'.$x(CATALOG_FEED_CATEGORY).'</g:google_product_category>'
            .'<g:product_type>'.$x($it['product_type']).'</g:product_type>';
        $o .= $it['gtin'] !== '' ? '<g:gtin>'.$x($it['gtin']).'</g:gtin>' : '<g:identifier_exists>no</g:identifier_exists>';
        $o .= '</item>'."\n";
    }
    return $o.'</channel></rss>'."\n";
}
