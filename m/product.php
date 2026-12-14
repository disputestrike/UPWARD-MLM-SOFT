<?php $ACTIVE='shop'; require_once __DIR__.'/inc/auth.php';
$p = product((int)($_GET['id'] ?? 0));
if ($p && (($p['status'] ?? '1') === '0' || (float)$p['price'] <= 0 || strtolower(trim($p['product_name'])) === 'aa')) $p = null; // hidden/junk/unpriced -> treat as missing
/* The tab title and search description name the product. */
if ($p) {
  $PTITLE = (string)$p['product_name']; $__summary = product_summary($p); if ($__summary !== '') $PDESC = $__summary;
  /* A bottle with a label on file is titled and described from the label, which is what people search for: the name,
     what it is for, what is in it, how many, the price and the terms. "PressBalance: Blood Pressure & Circulation
     Support, 60 Capsules". Nothing here is a claim the label does not print. */
  $__seoSku = function_exists('facts_sku') ? facts_sku($p) : ''; $__seoFacts = $__seoSku !== '' ? supplement_facts($__seoSku) : null;
  if ($__seoFacts && !(function_exists('product_is_pack') && product_is_pack($p))) {
    $__seoLine = function_exists('product_outcome') ? trim((string)(product_outcome($__seoSku)['seo'] ?? '')) : '';   /* a bottle's own search title, where set (OnFire: weight loss first) */
    $__seoOwn = $__seoLine !== '';   /* an approved title is printed as written: the count joins only the label's short line (PressBalance's is 42 characters) */
    if ($__seoLine === '') $__seoLine = trim((string)($__seoFacts['line'] ?? '')); $__seoCount = trim((string)($__seoFacts['count'] ?? ''));
    if ($__seoLine !== '') {
      /* a search title that already starts with the name prints as it is (Thrive's approved "Thrive Multivitamin: ..."); an
         approved title takes no capsule count, which joins only the label's own short line */
      $PTITLE = (str_starts_with($__seoLine, $p['product_name'].' ') ? '' : $p['product_name'].': ').$__seoLine.(!$__seoOwn && $__seoCount !== '' && strlen($__seoLine) <= 42 ? ', '.ucwords($__seoCount) : '');
      $__seoUnit = function_exists('price_unit') ? price_unit($p, 'retail', country_current()) : null;
      $__seoBits = array_filter([$__seoCount, $__seoUnit ? money_in($__seoUnit['local'], $__seoUnit['currency']) : '',
        (function_exists('shipping_always_free') && shipping_always_free((string)(country_current()['country_code'] ?? ''))) ? 'free shipping' : '',
        (function_exists('money_back_days') && money_back_days() > 0) ? (int)money_back_days().'-day money-back guarantee' : '']);
      $PDESC = $p['product_name'].': '.$__seoLine.'. '.trim((string)($__seoFacts['with'] ?? '')).'. '.ucfirst(implode(', ', $__seoBits)).'.';
      $PDESC = trim((string)preg_replace('/\s+\.\s*/', '. ', str_replace('. .', '.', $PDESC)));
    }
    /* a bottle's own search description (database/seed/product_pages.php seo_desc), where set, is the description exactly */
    $__seoDesc = function_exists('product_outcome') ? trim((string)(product_outcome($__seoSku)['seo_desc'] ?? '')) : '';
    if ($__seoDesc !== '') $PDESC = $__seoDesc;
  }
  /* A shared link previews the product's own photo once one is uploaded (the drawn bottle is an inline
     image a chat app cannot fetch, so those links use the Upward brand card). */
  $__ogPhoto = pphoto($p); if ($__ogPhoto !== '' && strncmp($__ogPhoto, 'data:', 5) !== 0) $OG_IMAGE = $__ogPhoto;
  /* A shared link is a product (og:type product) with its retail price here, and the fields Meta's catalog reads from a
     page: the same item id the product feed (m/catalog.php) and the pixel's content_ids use, stock, brand, condition. */
  require_once __DIR__.'/inc/catalog_feed.php';
  $__ogUnit = price_unit($p, 'retail', country_current());
  $OG_TYPE = 'product';
  $OG_META = ['product:price:amount' => number_format((float)$__ogUnit['local'], 2, '.', ''), 'product:price:currency' => (string)$__ogUnit['currency'],
    'product:retailer_item_id' => catalog_feed_id($p), 'product:brand' => 'Upward', 'product:availability' => catalog_feed_in_stock($p) ? 'in stock' : 'out of stock',
    'product:condition' => 'new'];
}
if (!$p) http_response_code(404);
/* A product page states its offers once, next to the price: the welcome offer under the price and Mix & save under the
   supply ladder. The header leaves its welcome pill and the trust strip's Mix & save statement off here (home and shop
   never set this). */
if ($p) $PDP_OFFERS_INLINE = true;
require_once __DIR__.'/inc/header.php';
if (!$p) { echo '<section><div class="wrap empty"><h3>Product not found</h3><p style="margin:.6rem 0 1rem">It may have been removed or renamed.</p><a class="btn" href="/m/shop.php">Back to Shop</a></div></section>'; require_once __DIR__.'/inc/footer.php'; exit; }
require_once __DIR__.'/inc/reviews.php';
require_once __DIR__.'/inc/offers.php';
require_once __DIR__.'/inc/track_php.php';   /* track_product_payload(): ViewContent with the product's id, price and name */
require_once __DIR__.'/inc/product_sections.php';   /* the outcome blocks: chips, key ingredients, who it is for, what it does, the timeline, the bottle's own questions */
$img = pphoto($p); $pts = (int)ppoints($p);
/* Prices in the shopper's currency on their channel: retail, or the member price for a
   signed-in Brand Partner. Smartship is priced on the Smartship channel. */
$shopCountry = country_current();
$vatRate = (float)($shopCountry['vat_rate'] ?? 0);
$vatText = rtrim(rtrim(number_format($vatRate, 3), '0'), '.');
$unit = price_unit($p, price_channel_current(false), $shopCountry);
$subUnit = price_unit($p, price_channel_current(true), $shopCountry);
$retailUnit = price_unit($p, 'retail', $shopCountry);
$isPack = product_is_pack($p);
$isBundle = $isPack && function_exists('product_is_bundle') && product_is_bundle($p);   /* a retail bundle: a dated offer, sold like a pack */
$bundleOffer = $isBundle ? bundle_offer($p) : null;
$packC = ($isPack && function_exists('pack_contents')) ? pack_contents($p) : null;
if ($isPack && $packC && $packC['items']) $p['qty'] = pack_available($p) ? max(1, pack_stock($p)) : 0;   /* a pack with contents: its stock is its bottles' stock */
/* A bottle whose label sets a short program (product_program() in inc/facts.php) is presented as that program: sold
   one-time only, with no per-day price, no days of supply and no Smartship, and steps that are the label's directions. */
$program = $isPack ? null : product_program($p);
$memberPricing = pricing_is_member_channel($unit['channel']);
$priceText = money_in($unit['local'], $unit['currency']);
$subscriptionPercent = pricing_discount_percent($subUnit['channel']);
$subscriptionPriceText = money_in($subUnit['local'], $subUnit['currency']);
/* Up to four photos: image, image_2, image_3, image_4 (the drawn label when none is uploaded). */
$gallery = [$img];
foreach (['image_2','image_3','image_4'] as $photoColumn) { $photo = trim((string)($p[$photoColumn] ?? '')); if ($photo !== '' && strtoupper($photo) !== 'N/A') $gallery[] = '/m/img.php?f='.rawurlencode($photo); }
/* The supplied photography: the bottle is the main picture, the bottle with its box is the second. */
$__pack = product_lineup_art(product_lineup_entry($p), 'pack');
if ($__pack !== '' && count($gallery) === 1) $gallery[] = $__pack;
/* The back of the bottle (the Supplement Facts panel) is always shown beside the front, as the label rules expect. */
$__facts = product_lineup_art(product_lineup_entry($p), 'facts');
if ($__facts !== '' && !in_array($__facts, $gallery, true)) $gallery[] = $__facts;
/* Someone using it: the fourth picture. */
$__life = product_lineup_art(product_lineup_entry($p), 'life');
if ($__life !== '' && !in_array($__life, $gallery, true)) $gallery[] = $__life;
/* the printed product flyer, a tap away in the gallery (it used to fill the page between the buy box and the studies) */
$__info = product_lineup_art(product_lineup_entry($p), 'info');
if ($__info !== '' && !in_array($__info, $gallery, true)) $gallery[] = $__info;
$related = ($__rs = facts_sku($p)) !== '' ? related_products($__rs, 4) : products(" where product_id<>".(int)$p['product_id']." and price>0 and status<>'0' and product_name<>'' and product_name<>'aa' order by product_id limit 4 ");
if ($isPack) {   /* a pack or bundle suggests the bottles that are not already in it (Seed's bundle page suggests none of its own) */
  $__inPack = array_map(static fn($it) => (int)$it['product_id'], $packC['items'] ?? []);
  $related = array_values(array_filter(products(" where product_id<>".(int)$p['product_id']." and is_pack=0 and price>0 and status<>'0' and product_name<>'' and product_name<>'aa' order by product_id "),
    static fn($r) => !in_array((int)$r['product_id'], $__inPack, true) && catalog_product_row_available($r)));
  $related = array_slice($related, 0, 4);
}
$productNameLower = strtolower((string)$p['product_name']);
$productFormat = $isPack ? (($packC['bottles'] ?? 0) > 0 ? $packC['bottles'].' bottles' : 'Pack') : ((strpos($productNameLower,'gumm')!==false || strpos($productNameLower,'vinegar')!==false) ? 'Gummy format' : ((function_exists('facts_sku') && ($__ff = supplement_facts(facts_sku($p))) && stripos((string)($__ff['count'] ?? ''), 'tablet') !== false) ? 'Tablet format' : 'Capsule format'));
$productCategory = trim((string)($p['category'] ?? ''));

/* Product structured data (Google rich results): price + availability, and an aggregateRating
   ONLY when real approved reviews exist (never fabricated). */
$__base = canonical_base_url();
$__ld = [
  '@context'=>'https://schema.org','@type'=>'Product',
  'name'=>$p['product_name'],
  'sku'=>catalog_feed_id($p),   /* the id the product feed and the pixel use */
  'description'=>trim(mb_strimwidth(product_summary($p), 0, 300, '…')) ?: ($p['product_name'].' product information from Upward.'),
  'brand'=>['@type'=>'Brand','name'=>'Upward'],
  'offers'=>['@type'=>'Offer','priceCurrency'=>$retailUnit['currency'],'price'=>number_format((float)$retailUnit['local'],2,'.',''),
    'availability'=>((int)($p['qty'] ?? 0) > 0 ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock'),'url'=>$__base.'/m/product.php?id='.(int)$p['product_id']],
];
if (money_back_days() > 0) $__ld['offers']['hasMerchantReturnPolicy'] = ['@type'=>'MerchantReturnPolicy','applicableCountry'=>strtoupper((string)country_current()['country_code']),
  'returnPolicyCategory'=>'https://schema.org/MerchantReturnFiniteReturnWindow','merchantReturnDays'=>money_back_days(),'returnMethod'=>'https://schema.org/ReturnByMail','returnFees'=>'https://schema.org/FreeReturn'];
/* Only a real, crawlable photo goes into structured data; the drawn label used before a
   photo is uploaded is an inline data: URI and is left out. */
if (strpos($img, 'data:') !== 0) $__ld['image'] = (strpos($img, 'http') === 0 ? '' : $__base).$img;
$__sum = function_exists('reviews_summary') ? reviews_summary($p['product_id']) : null;   /* approved customer reviews only: Brand Partner and staff reviews are not counted */
if ($__sum) {
  $__ld['aggregateRating'] = ['@type'=>'AggregateRating','ratingValue'=>number_format((float)$__sum['avg'], 1, '.', ''),'ratingCount'=>(string)$__sum['count'],'bestRating'=>'5','worstRating'=>'1'];
  if ((int)$__sum['texts'] > 0) $__ld['aggregateRating']['reviewCount'] = (string)$__sum['texts'];   /* reviews whose words show; a rating-only review is a rating */
  $__ldReviews = reviews_schema_items((int)$p['product_id'], 5);
  if ($__ldReviews) $__ld['review'] = $__ldReviews;
}
?>
<script type="application/ld+json"><?= json_encode($__ld, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
<?= breadcrumb_ld(['Home' => '/m/index.php', 'Shop' => '/m/shop.php'] + (isset($GOAL_LABELS[product_goal($p)]) ? [$GOAL_LABELS[product_goal($p)] => '/m/shop.php?goal='.product_goal($p)] : []) + [(string)$p['product_name'] => '/m/product.php?id='.(int)$p['product_id']]) ?>
<section class="v2-product-detail"><div class="wrap">
  <?php $__goal = product_goal($p);
  /* the small label over the name: the bottle's three outcomes (product_pages.php eyebrow, "Skin · Energy · Cell renewal"), else its goal */
  $__eyebrow = (!$isPack && function_exists('product_outcome')) ? trim((string)(product_outcome(facts_sku($p))['eyebrow'] ?? '')) : ''; ?>
  <nav class="mk-crumb" aria-label="Breadcrumb"><a href="/m/index.php">Home</a><span aria-hidden="true">&rsaquo;</span><a href="/m/shop.php">Shop</a><?php if (isset($GOAL_LABELS[$__goal])): ?><span aria-hidden="true">&rsaquo;</span><a href="/m/shop.php?goal=<?= esc($__goal) ?>"><?= esc($GOAL_LABELS[$__goal]) ?></a><?php endif; ?><span aria-hidden="true">&rsaquo;</span><span><?= esc($p['product_name']) ?></span></nav>
  <div class="pd">
    <?php /* The gallery, as Seed and IM8 lay out a product on a phone (mobile build, 2026-12-06): one large picture and one
       row of square thumbnails of the product's own photos, the first thumbnail being the picture shown at first, so a
       shopper can always come back to it. The ingredient photos that used to fill half the thumbnails (they did not
       change the picture) are in "What's inside". A bottle photo is shown cropped to the bottle so the bottle fills
       its box; the flyer and the Supplement Facts are shown whole and open large in the enlarged view. Every picture
       comes at the size it is drawn (m/inc/images.php). */
    $__slideOf = static function (string $u, string $alt): array {
      $k = img_key($u);
      $kind = preg_match('~^products/[a-z0-9]+\.jpg$~', $k) ? 'tight' : ($k === 'products/xmas-trio.webp' ? 'square' : 'full');
      $v = img_variant($u, $kind);
      return ['u' => $u, 'alt' => $alt, 'v' => $v, 'kind' => $kind,
        'scene' => (bool)preg_match('~-(info|facts)\.jpg$|^products/xmas-trio\.webp$~', $k),   /* shown edge to edge, not blended into the sand */
        'detail' => preg_match('~-(info|facts)\.jpg$~', $k, $__dm) ? $__dm[1] : '',             /* small print: the enlarged view opens it large (footer.php) */
        'sizes' => $kind === 'tight' ? '(min-width: 981px) 270px, (min-width: 600px) 45vw, calc((100vw - 32px) * .6)' : '(min-width: 981px) 528px, calc(100vw - 32px)',   /* the bottle's drawn width, rounded up so a 2x phone takes the 464 px copy */
        'photo' => $v && !empty($v['jpg']) ? img_copy_url($v['jpg']) : $u, 'zoom' => $v ? img_largest($v) : $u];
    };
    $__pn = (string)$p['product_name'];
    $__altOf = static function (string $u) use ($__pn): string {
      if (preg_match('~-pack\.jpg~', $u)) return $__pn.' bottle and box';
      if (preg_match('~-facts\.jpg~', $u)) return $__pn.' Supplement Facts';
      if (preg_match('~-info\.jpg~', $u)) return $__pn.' product flyer';
      return $__pn;
    };
    $__slides = [];
    if ($isPack && $packC && $packC['items']) {   /* a pack: the bundle's photo of the real bottles first (the hero's picture), the pack picture, then each bottle */
      $__scene = ['UPW-BUNDLE-CHRISTMAS' => 'xmas-trio'][(string)($p['sku'] ?? '')] ?? '';
      $__packAlt = $__pn.': '.implode(', ', $packC['names'] ?? []);
      if ($__scene !== '' && is_file(__DIR__.'/assets/products/'.$__scene.'.webp')) $__slides[] = $__slideOf('/m/assets/products/'.$__scene.'.webp?v='.(int)@filemtime(__DIR__.'/assets/products/'.$__scene.'.webp'), $__packAlt);
      foreach ($gallery as $__gu) $__slides[] = $__slideOf($__gu, $__packAlt);
      foreach ($packC['items'] as $__it) $__slides[] = $__slideOf(pphoto($__it['row']), (string)$__it['row']['product_name']);
    } else {
      foreach ($gallery as $__gu) $__slides[] = $__slideOf($__gu, $__altOf($__gu));
    }
    $__slides = array_slice($__slides, 0, 7);
    $__m0 = $__slides[0]; ?>
    <div class="pd-galcol"><div class="gal cover" style="--gal:<?= esc(ptint_hex(pcolor($p), 0.12)) ?>"><?= img_html($__m0['u'], ['kind' => $__m0['kind'], 'id' => 'galMain', 'alt' => $__m0['alt'], 'priority' => true, 'sizes' => $__m0['sizes'], 'width' => 800, 'height' => 800,
      'class' => trim((strncmp($__m0['u'], 'data:', 5) !== 0 ? 'ph' : '').($__m0['scene'] ? ' scene' : '')), 'attrs' => ['data-zoom' => $__m0['zoom'], 'data-detail' => $__m0['detail'] !== '' ? $__m0['detail'] : null]]) ?>
    </div>
      <?php if (count($__slides) > 1): ?><div class="pd-tiles" role="group" aria-label="<?= esc($__pn) ?> photos"><?php foreach ($__slides as $__si => $__s): ?><button type="button" class="pd-tile<?= $__s['scene'] ? ' is-scene' : '' ?>" aria-pressed="<?= $__si === 0 ? 'true' : 'false' ?>" aria-label="<?= esc($__s['alt']) ?>" data-photo="<?= esc($__s['photo']) ?>" data-srcset="<?= esc($__s['v'] ? img_srcset($__s['v']) : '') ?>" data-sizes="<?= esc($__s['sizes']) ?>" data-zoom="<?= esc($__s['zoom']) ?>" data-scene="<?= $__s['scene'] ? '1' : '' ?>" data-detail="<?= esc($__s['detail']) ?>" data-w="<?= (int)($__s['v']['w'] ?? 800) ?>" data-h="<?= (int)($__s['v']['h'] ?? 800) ?>"><?= img_html($__s['u'], ['kind' => 'thumb', 'alt' => '', 'sizes' => '80px', 'width' => 160, 'height' => 160]) ?></button><?php endforeach; ?></div><?php endif; ?>
    </div>
    <div class="v2-product-copy">
      <div class="clab"><?= $__eyebrow !== '' ? pd_rich($__eyebrow) : esc($GOAL_LABELS[$__goal] ?? 'Upward') ?></div>
      <?php /* a phone or tablet shows the price beside the name, so both are on the first screen under the gallery (mobile
         build, 2026-12-07); the price itself, read out once, stays under the benefits (upward.css section 34) */ ?>
      <div class="pd-title"><h1><?= esc($p['product_name']) ?></h1><p class="pd-hprice" aria-hidden="true"><?= esc($priceText) ?></p></div>
      <?php $__rvSum = render_summary($p['product_id']); if ($__rvSum !== ''): /* stars under the title, approved customer reviews only; nothing at zero */ ?><a href="#reviews" class="rv-jump"><?= $__rvSum ?></a><?php endif; ?>
      <?php $__po = (!$isPack && function_exists('product_outcome')) ? product_outcome(facts_sku($p)) : ['outcome' => ''];
      /* the first screen, as Seed, IM8 and Bloom open theirs: an outcome headline and three to five benefits above the
         price (database/seed/product_pages.php pd_head and pd_points, from the printed label). A product with none set
         (one added in Admin) keeps its outcome line. */
      $__head = trim((string)($__po['pd_head'] ?? '')); if ($__head === '') $__head = (string)$__po['outcome'];
      $__pts = array_slice(array_values(array_filter(array_map(static fn($x) => trim((string)$x), (array)($__po['pd_points'] ?? [])), 'strlen')), 0, 5);
      if ($__head !== ''): ?><p class="pd-outcome"><?= esc($__head) ?><sup>&dagger;</sup></p><?php endif; ?>
      <?php if ($__pts): ?><ul class="pd-points"><?php foreach ($__pts as $__pt): ?><li><?= esc($__pt) ?><sup>&dagger;</sup></li><?php endforeach; ?></ul><?php endif; ?>
      <?php $__copy = (!$isPack && function_exists('product_copy_parts')) ? product_copy_parts((string)($p['description'] ?? '')) : ['pitch' => '', 'supports' => [], 'cards' => []];
      /* the buy box carries the pitch only; the doses (the stored lead sentence) open "What's inside" further down. With the
         three benefits up top, the pitch opens the Benefits block under the button instead (nothing is dropped). */
      $__pitch = ($__copy['pitch'] !== '' && strcasecmp($__copy['pitch'], $p['product_name'].' dietary supplement.') !== 0) ? $__copy['pitch'] : '';
      $__pitchBelow = $__pitch !== '' && $__pts && !empty($__copy['supports']);
      if ($__pitch !== '' && !$__pitchBelow): ?><p class="pd-pitch"><?= esc($__pitch) ?><sup>&dagger;</sup></p><?php endif; ?>
      <?php if ($isPack && $packC && !empty($packC['names'])): /* a pack says what is in it, under its name */ ?><p class="pd-pitch"><?= esc($p['product_name'].': '.implode(', ', $packC['names']).' in one order, at one price. Each bottle is the same one sold on its own, with its own label.') ?></p><?php endif; ?>
      <?php if ($isPack): ?><div class="v2-product-tags"><span><?= esc($productFormat) ?></span><?php $__cnt = product_lineup_count(product_lineup_entry($p)); if ($__cnt !== ''): ?><span><?= esc($__cnt) ?></span><?php endif; ?></div><?php endif; ?>
      <?php $__sepTop = ($isPack && !$memberPricing && function_exists('pack_loose_price')) ? pack_loose_price($p, $shopCountry) : 0.0; ?>
      <div class="price"><?= esc($priceText) ?><?php if ($__sepTop > (float)$unit['local'] + 0.009): ?> <s class="pd-was"><?= esc(money_in($__sepTop, (string)$unit['currency'])) ?></s> <span class="pd-badge"><?= $isBundle ? 'Bundle' : 'Pack' ?> + save <?= esc(money_short($__sepTop - (float)$unit['local'], (string)$unit['currency'])) ?></span><?php endif; ?><?php if ($memberPricing && (float)$retailUnit['local'] > (float)$unit['local'] + 0.009): ?> <small style="font-size:.8rem;font-weight:600;color:var(--forest)">Brand Partner price</small> <small style="font-size:.78rem;color:var(--gray);text-decoration:line-through"><?= esc(money_in($retailUnit['local'], $retailUnit['currency'])) ?></small><?php endif; ?></div>
      <?php /* a pack's price already has Mix & save taken off (pack_mix_included()): it says so, with no struck price */
      $__packMix = ($isPack && function_exists('pack_mix_included')) ? pack_mix_included($p, $unit) : null;
      if ($__packMix): ?><p class="pd-perday"><b>Mix &amp; save <?= (int)$__packMix['pct'] ?>% is already in this price</b><?= $__packMix['each'] !== '' ? ' &middot; '.(int)$__packMix['bottles'].' bottles at '.esc($__packMix['each']).' each' : '' ?></p><?php endif; ?>
      <?php /* next to the price: free delivery where every zone is free; "Third-party lab tested" shows only with a published report for this bottle (owner, 2026-12-08) */
      $__shipFree = function_exists('shipping_always_free') && shipping_always_free((string)($shopCountry['country_code'] ?? '')); ?>
      <?php $__sku0 = facts_sku($p); $__ppd = (!$isPack && $__sku0 !== '') ? price_per_day((float)$unit['local'], supplement_facts($__sku0), (string)$unit['currency']) : '';
      if ($__ppd !== ''): ?><p class="pd-perday"><b><?= esc($__ppd) ?></b><?php $__c0 = (string)(supplement_facts($__sku0)['count'] ?? ''); ?><?= $__c0 !== '' ? ' &middot; '.esc($__c0) : '' ?>, <?= esc(strtolower((string)supplement_facts($__sku0)['serving'])) ?> a day</p><?php endif; ?>
      <?php if ($program): ?><p class="pd-perday"><b>A program of up to <?= (int)$program['max_days'] ?> days</b><?= $program['wait'] !== '' ? ', then at least '.esc($program['wait']).' before repeating' : '' ?></p><?php endif; ?>
      <?php if ($vatRate > 0): ?><p style="margin:-.5rem 0 .8rem;font-size:.82rem;color:var(--gray)">plus <?= esc($vatText) ?>% VAT at checkout</p><?php endif; ?>
      <?php /* the one offer, next to the price (the header leaves its pill off on this page: $PDP_OFFERS_INLINE). The percent
         is the welcome promo's own (Admin > Promos); never on a pack (a first-order code never comes off one), at Brand
         Partner prices, or for someone who has bought before. */
      $__pdWo = (!$isPack && !$memberPricing && function_exists('welcome_offer')) ? welcome_offer() : null;
      if ($__pdWo && promo_first_order_blocked($__pdWo, (string)(current_user()['email'] ?? ''))) $__pdWo = null;
      $__pdWoLine = $__pdWo ? welcome_offer_line($__pdWo) : '';
      if ($__pdWoLine !== ''): ?><p class="pd-offer">New here? Take <b><?= esc($__pdWoLine) ?></b>. <a href="#footLead" class="js-join">Get the code</a></p><?php endif; ?>
      <?php if ($isPack && $memberPricing && product_pack_pv($p) > 0): /* points and the one-per-partner rule are a Brand Partner's business, not a shopper's */ ?><p style="margin:-.3rem 0 .8rem;font-size:.86rem;color:var(--gray)">Pack &middot; <?= esc(rtrim(rtrim(number_format(product_pack_pv($p),2),'0'),'.')) ?> PV &middot; one pack per Brand Partner</p><?php endif; ?>
      <?php if ($isPack && $packC && $packC['items']): $__sep = pack_loose_price($p, $shopCountry);   /* the same bottles loose in one bag, after Mix & save: what the bag would charge */ ?>
      <div class="pd-pack"><p class="eyebrow">What is in the <?= $isBundle ? 'bundle' : 'pack' ?></p><ul>
        <?php foreach ($packC['items'] as $__it): $__o = function_exists('product_outcome') ? product_outcome(facts_sku($__it['row'])) : ['outcome' => '']; ?>
        <li><a href="/m/product.php?id=<?= (int)$__it['product_id'] ?>"><?= img_html(pphoto($__it['row']), ['kind' => 'tight', 'sizes' => '36px', 'width' => 56, 'height' => 56]) ?><span><b><?= $__it['qty'] > 1 ? (int)$__it['qty'].' &times; ' : '' ?><?= esc($__it['row']['product_name']) ?></b><?= $__o['outcome'] !== '' ? '<small>'.esc($__o['outcome']).'<sup>&dagger;</sup></small>' : '' ?></span></a></li>
        <?php endforeach; ?>
      </ul><?php if (!$memberPricing && $__sep > (float)$unit['local'] + 0.009): ?><p class="pd-pack-save">The same bottles bought one by one in one bag: <s><?= esc(money_in($__sep, (string)$unit['currency'])) ?></s>. In the <?= $isBundle ? 'bundle' : 'pack' ?>: <b><?= esc($priceText) ?></b>, so you keep <?= esc(money_in($__sep - (float)$unit['local'], (string)$unit['currency'])) ?>.</p><?php endif; ?>
      <?php if ($bundleOffer && $bundleOffer['live'] && !$memberPricing): ?><p class="pd-pack-note"><b>Bundle price until <?= esc(bundle_ends_text($bundleOffer)) ?>.</b> Promo codes do not apply to a bundle.</p><?php endif; ?>
      <p class="pd-pack-note">Every bottle ships with its own label; the Supplement Facts, directions and warnings are on each bottle's page.</p></div>
      <?php endif; ?>
      <?php /* what the label claims, from the printed label; the description's key ingredients only for products without a transcribed label */
      $__sku = facts_sku($p); $__facts = $__sku !== '' ? supplement_facts($__sku) : null;
      if ($__facts) { if (empty($__copy['supports']) && !$__pts) echo claims_html($__facts); }   /* the benefits are listed under the button when the description has them, and the three up top already carry the label's claims; the ingredients are in "What's inside" */
      else { $__ing = array_values(array_filter(product_key_ingredients((string)($p['description'] ?? ''), 8), static fn($x) => $x[1] !== ''));
      if (count($__ing) >= 2): ?><ul class="pd-ing" aria-label="Key ingredients"><?php foreach (array_slice($__ing, 0, 4) as [$__in, $__id]): ?><li><b><?= esc($__in) ?></b><span><?= esc($__id) ?></span></li><?php endforeach; ?></ul><?php endif; } ?>
      <?php $__lead = '';   /* the description is in the fold-out under the button, whole */ ?>
      <?php /* a Smartship add that add.php refused for this bottle (its label sets a short program) says why, once */
      $__refused = (array)($_SESSION['msub_refused'] ?? []);
      if ((int)($__refused['id'] ?? 0) === (int)$p['product_id']) { unset($_SESSION['msub_refused']);
        if (!smartship_eligible($p) && time() - (int)($__refused['at'] ?? 0) < 600): ?><p class="cart-save" role="status"><?= esc(smartship_refusal_text($p)) ?> Nothing was added to your bag. Add it below as a one-time purchase.</p><?php endif; } ?>
      <form action="/m/add.php" method="get" class="buybox" id="buyForm"><input type="hidden" name="t" value="<?= esc(csrf_token()) ?>">
        <input type="hidden" name="id" value="<?= (int)$p['product_id'] ?>">
        <?php $stk=(int)($p['qty'] ?? 0); $__sub = smartship_offered($shopCountry) && !$isPack && smartship_eligible($p);   /* only where a renewal can be charged (smartship_offered()); a short-program bottle is one-time only */
        $__every = (int)smartship_interval_days();
        /* a bottle with fewer servings than the days between deliveries starts Smartship at enough bottles to last (2 for a 15-serving bottle) */
        $__subQty = $__sub ? min(max(1, $stk), smartship_default_qty($p)) : 1;
        /* the supply ladder: one, two or three bottles. The routine tiers price the one-time rungs (two or more units in the
           bag save together); Smartship carries its own saving on every rung. A short-program bottle has no ladder: it is
           not a supply to stock up on, so it gets the plain quantity field with no "Best value" rung. */
        $__rungs = [];
        if (!$isPack && !$program && !$memberPricing && $stk > 0 && function_exists('routine_pct') && routine_tiers()) foreach ([1, 2, 3] as $__n) { if ($__n > $stk) break; $__pct = routine_pct($__n);
          $__rungs[] = ['n' => $__n, 'pct' => $__pct, 'one' => money_in(pricing_round($unit['local'] * $__n * (1 - $__pct / 100)), (string)$unit['currency']), 'sub' => $__sub ? money_in(pricing_round($subUnit['local'] * $__n), (string)$unit['currency']) : '',
            /* the price a day at this rung, from the label's servings (Seed and IM8 sell a supply; the day price shows what it costs) */
            'dayOne' => price_per_day(pricing_round($unit['local'] * $__n * (1 - $__pct / 100)) / $__n, $__facts, (string)$unit['currency']),
            'daySub' => $__sub ? price_per_day(pricing_round($subUnit['local'] * $__n) / $__n, $__facts, (string)$unit['currency']) : '']; }
        $__days = (int)(($__facts['servings'] ?? 0) ?: 30); ?>
        <?php if ($__rungs): ?>
        <p class="pd-pick">Choose your supply</p>
        <div class="ladder" id="ladder" data-subqty="<?= (int)$__subQty ?>">
          <?php $__want = $__sub ? $__subQty : (int)ceil(30 / max(1, $__days));   /* a thirty-day supply first, as Seed sells one: the guarantee and the timeline both run 30 days */
          $__first = in_array($__want, array_column($__rungs, 'n'), true) ? $__want : 1; foreach ($__rungs as $__i => $__r): ?>
          <label class="rung<?= $__r['n'] === $__first ? ' on' : '' ?>"><input type="radio" name="qty" value="<?= (int)$__r['n'] ?>"<?= $__r['n'] === $__first ? ' checked' : '' ?>>
            <?php if ($__r['n'] === 3): ?><span class="tag">Best value</span><?php endif; ?>
            <b><?= (int)$__r['n'] ?> bottle<?= $__r['n'] > 1 ? 's' : '' ?></b><span class="days"><?= $__days * (int)$__r['n'] ?> days</span>
            <span class="rp" data-one="<?= esc($__r['one']) ?>" data-sub="<?= esc($__r['sub']) ?>"><?= esc($__sub ? $__r['sub'] : $__r['one']) ?></span>
            <span class="save" data-one="<?= $__r['pct'] > 0 ? 'save '.(int)$__r['pct'].'%' : '' ?>" data-sub="<?= $__sub ? 'save '.(int)$subscriptionPercent.'%' : '' ?>"></span>
            <?php if ($__r['dayOne'] !== ''): ?><span class="rday" data-one="<?= esc($__r['dayOne']) ?>" data-sub="<?= esc($__r['daySub']) ?>"><?= esc($__sub ? $__r['daySub'] : $__r['dayOne']) ?></span><?php endif; ?>
          </label>
          <?php endforeach; ?>
        </div>
        <?php endif; ?>
        <?php /* Mix & save, stated once on this page, under the supply it prices (the trust strip leaves it out here): a single
           bottle in stock at the retail price, one-time (hidden while Smartship, which has its own saving, is chosen) */
        $__mixLine = (!$isPack && !$memberPricing && $stk > 0 && function_exists('routine_line')) ? routine_line() : '';
        if ($__mixLine !== ''): ?><p class="pd-mix"<?= $__sub ? ' hidden' : '' ?>><?= esc($__mixLine) ?></p><?php endif; ?>
        <div class="popt">
          <?php if ($__sub): ?>
          <?php /* Subscribe & save, chosen first as Seed, Bloom and IM8 do; the binding agreement is the unticked terms box at
             checkout. The saving is the one Smartship percent (Admin > Pricing). */
          $__subDay = price_per_day((float)$subUnit['local'], $__facts, (string)$unit['currency']);
          $__subShip = (function_exists('shipping_always_free') && shipping_always_free((string)($shopCountry['country_code'] ?? ''))) ? 'Free shipping' : free_shipping_line($shopCountry); ?>
          <label class="popt-row popt-best">
            <input type="radio" name="sub" value="1" checked>
            <span class="popt-main"><b>Subscribe &amp; save <?= esc(number_format($subscriptionPercent, 0)) ?>%</b><span class="popt-note" style="display:block">Smartship, delivered every <?= $__every ?> days</span><ul class="popt-why"><li>Save <?= esc(number_format($subscriptionPercent, 0)) ?>% on every delivery</li><?php if ($__subShip !== ''): ?><li><?= esc($__subShip) ?></li><?php endif; ?><li>Swap bottles, skip, pause or cancel online</li><li>A reminder before each delivery</li><?php $__mbl0 = money_back_line(); if ($__mbl0 !== ''): ?><li><?= esc(ucfirst($__mbl0)) ?></li><?php endif; ?><?php if ($__subQty > 1): ?><li>This bottle holds <?= (int)$__days ?> servings, so Smartship sends <?= (int)$__subQty ?> bottles per delivery to last the <?= $__every ?> days.</li><?php endif; ?></ul><span class="popt-note popt-renew" style="display:block;margin-top:.35rem">Renews every <?= $__every ?> days until you cancel. Cancel online any time.</span></span>
            <span class="popt-price"><span class="was"><?= $subUnit['local'] < $unit['local'] ? esc($priceText) : '' ?></span><?= esc($subscriptionPriceText) ?><?php if ($__subDay !== ''): ?><small class="popt-day" style="display:block;font-size:.78rem;color:var(--muted);font-weight:500"><?= esc($__subDay) ?></small><?php endif; ?></span>
          </label>
          <label class="popt-row">
            <input type="radio" name="sub" value="0">
            <span class="popt-main"><b>One-time purchase</b><span class="popt-note">Ships once.</span></span>
            <span class="popt-price"><?= esc($priceText) ?></span>
          </label>
          <?php else: ?>
          <input type="hidden" name="sub" value="0">
          <?php endif; ?>
        </div>
        <?php if ($isPack && function_exists('qty_break_next')) { $qn=qty_break_next($p['product_id']); if($qn) echo '<p class="cart-save">Buy '.(int)$qn['min_qty'].'+ and save '.(int)$qn['discount_pct'].'%. Applied in your bag.</p>'; } ?>
        <?php if($stk<=0): ?>
        <p style="margin:.1rem 0 .7rem;font-size:.9rem;color:var(--clay-d);font-weight:700">Out of stock. Back soon.</p>
        <?php /* sold out: instead of a dead button, one field. Its inputs belong to #notifyForm (below the buy form: a
                 form cannot sit inside a form), which posts to m/notify-me.php. One email when it is back, nothing else. */
        $__nf = (string)($_GET['notify'] ?? ''); ?>
        <div class="notify-box" id="notifyBox">
          <?php if ($__nf === 'ok'): ?>
          <p class="notify-done" role="status"><b>Done.</b> We will email you once when it is back. Nothing else.</p>
          <?php else: ?>
          <label for="notifyEmail"><b>Tell me when it is back</b></label>
          <div class="notify-row"><input form="notifyForm" id="notifyEmail" type="email" name="email" required autocomplete="email" inputmode="email" placeholder="you@example.com"><button form="notifyForm" class="btn btn-teal" type="submit">Notify me</button></div>
          <?php if ($__nf === 'email'): ?><p class="notify-err" role="alert">Please enter a valid, permanent email address.</p>
          <?php elseif ($__nf === 'busy'): ?><p class="notify-err" role="alert">That is a lot of requests from one connection. Please try again in an hour.</p>
          <?php elseif ($__nf === 'retry'): ?><p class="notify-err" role="alert">That did not go through. Please try again.</p><?php endif; ?>
          <small>One email when it returns. You are not added to any list.</small>
          <?php endif; ?>
        </div>
        <?php else: ?>
        <?php if($stk<10): ?><p style="margin:.1rem 0 .5rem;font-size:.84rem;color:var(--clay-d);font-weight:600">Only <?= $stk ?> left in stock</p><?php endif; ?>
        <div class="qty<?= $__rungs ? ' qty-one' : '' ?>"><?php if (!$__rungs): ?><label for="qty" style="font-weight:700">Qty</label><input id="qty" type="number" name="qty" value="<?= (int)$__subQty ?>" min="1" max="<?= min(20,$stk) ?>"><?php endif; ?><button class="btn btn-teal" type="submit" id="addBtn" data-one="Add to bag"<?= $__sub ? ' data-sub="Start my Smartship"' : '' ?>><?= $__sub ? 'Start my Smartship' : 'Add to bag' ?></button></div>
        <?php endif; ?>
      </form>
      <?php if ($stk <= 0): ?><form id="notifyForm" action="/m/notify-me.php" method="post"><input type="hidden" name="id" value="<?= (int)$p['product_id'] ?>"><input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>"></form><?php endif; ?>
      <?php $__mbl = money_back_line(); $__labSku = trim((string)($p['sku'] ?? '')); if ($__labSku === '') $__labSku = (string)$__sku; $__labs = $__labSku !== '' ? lab_reports_published($__labSku) : [];   /* a row with no SKU never borrows another bottle's report */ $__ck = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12 4 4 10-10"/></svg>'; ?>
      <?php /* The guarantee, as a card right under the button (owner, 1 December 2026; it was a card until 27 November). It is
         the site's one guarantee sentence for every product, never "try it for 30 days": one bottle of a 15-serving
         product lasts 15 days, and a short-program bottle is taken for 7. */
      $__guarCard = !$isPack && $__mbl !== '' && function_exists('money_back_days') && (int)money_back_days() > 0;
      if ($__guarCard): ?><div class="pd-guar"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3 5 6v5c0 4.5 2.9 8.2 7 10 4.1-1.8 7-5.5 7-10V6z"/><path d="m9 12 2 2 4-4"/></svg><span><b><?= esc(ucfirst($__mbl)) ?>.</b> Not right for you? Email us and we refund the product. <a href="/m/legal.php?doc=returns">Details</a></span></div><?php endif;
      /* the bottle's four credentials under the card (product_pages.php chips); one that says tested waits for this bottle's
         published report (pd_chips_html asks lab_tested_claim_ok with the same SKU as $__labs), and the line under them
         then leaves the lab out rather than say it twice */
      $__chips = pd_chips_html($__po['chips'] ?? [], $__labSku); $__chipLab = $__chips !== '' && preg_match('/\btested\b/i', strip_tags($__chips)) === 1; echo $__chips;
      /* the bottle's own line under the chips, only where its approved copy has one (product_pages.php chips_note: the
         short program's safety line, who it is for, with the label cautions one tap away in the label fold, where they print
         word for word). In PHP, so a page without one prints exactly the bytes it printed before */
      $__chipNote = pd_str($__po['chips_note'] ?? '');
      if ($__chipNote !== '') echo '<p class="pd-seelabel pd-chipnote">', $__facts ? '<a href="#facts" data-open-label><span>'.pd_rich($__chipNote).' <span aria-hidden="true">&rsaquo;</span></span></a>' : pd_rich($__chipNote), '</p>'; ?>
      <?php $__re = array_filter([(!$__guarCard && $__mbl !== '') ? ucfirst($__mbl) : '', !empty($__shipFree) ? 'Free shipping' : (free_shipping_line($__shopCountry) ?: ''), ($__labs && !$__chipLab) ? 'Third-party lab tested' : '']);
      if ($__re): ?><p class="pd-reassure"><?= esc(implode(' · ', $__re)) ?><?php if (!$__guarCard && $__mbl !== ''): ?> <a href="/m/legal.php?doc=returns">Details</a><?php endif; ?></p><?php endif; ?>
      <?php if ($__facts): ?><p class="pd-seelabel"><a href="#facts" data-open-label>Full Supplement Facts and every ingredient <span aria-hidden="true">&rsaquo;</span></a><?php if ($__labs): ?> &middot; <a href="/m/quality.php">Lab report<?= count($__labs) > 1 ? 's' : '' ?></a><?php endif; ?></p><?php endif; ?>
      <?php if (!empty($__copy['supports'])): ?><div class="pd-benefits"><?php if ($__pitchBelow): ?><p class="pd-pitch"><?= esc($__pitch) ?><sup>&dagger;</sup></p><?php endif; ?><h2>Benefits</h2><ul><?php foreach (array_slice($__copy['supports'], 0, 5) as $__b): ?><li><?= esc($__b) ?><sup>&dagger;</sup></li><?php endforeach; ?></ul><?php $__nStudies = ($__sku !== '' && function_exists('product_research')) ? count(product_research($__sku, 6)) : 0;
        /* the number the bottle's own copy states, where it states one (OnFire's key band: 19 studies, 11 of them as cards) */
        if ($__nStudies > 0 && function_exists('pd_studies_stated')) $__nStudies = max($__nStudies, pd_studies_stated($__sku));
        /* Seed puts "View Clinical Trials" right under its benefits: the studies further down, one tap away */
        if ($__nStudies > 0): ?><p class="pd-seelabel pd-trials"><a href="#research">See the <?= $__nStudies ?> published stud<?= $__nStudies === 1 ? 'y' : 'ies' ?> behind it <span aria-hidden="true">&rsaquo;</span></a></p><?php endif; ?></div><?php endif; ?>
      <?php $__shareUrl = share_url('/m/product.php?id='.(int)$p['product_id'], share_member_id());
      echo share_buttons($__shareUrl, share_message('Have a look at '.$p['product_name'].' from Upward:', $__shareUrl), (string)$p['product_name']); ?>
      <?php $d = product_description_html((!$isPack && function_exists('product_description_rest')) ? product_description_rest((string)($p['description'] ?? '')) : ($p['description'] ?? ''));
        /* the first paragraph is already shown as the lead above the buy box */
        if ($d !== '' && $__lead !== '' && preg_match('#^\s*<p>(.*?)</p>\s*#s', $d, $__m1) && strncmp(trim(html_entity_decode(strip_tags($__m1[1]), ENT_QUOTES, 'UTF-8')), mb_substr($__lead, 0, 40), strlen(mb_substr($__lead, 0, 40))) === 0) $d = substr($d, strlen($__m1[0]));
        /* a bottle with nothing to add after the lead prints no filler line: its label, directions and warnings are below */
        $__dHas = $d !== '' || $isPack; ?>
    </div>
  </div>
</div></section>

<?php /* The outcome blocks right under the buy box, in the approved order (lead's spec, 2026-12-08): the key ingredients,
   who it is for, then what the bottle does for you, outcome by outcome. Each comes from database/seed/product_pages.php
   (key, who, does) and prints nothing for a bottle without it, a pack, or a product added in Admin. */
echo pd_key_html($__po['key'] ?? []), pd_who_html($__po['who'] ?? []), pd_does_html($__po['does'] ?? [], (string)$p['product_name']); ?>
<?php if (!$isPack && !empty($__copy['cards']) && count($__copy['cards']) >= 2):
  /* the banner photo: the first highlighted ingredient that is a plant or a fruit (a vitamin is pictured by a food, which says less about the bottle), else the first one */
  $__bphoto = ''; $__bfirst = '';
  foreach (product_highlights((string)$__sku, 6) as $__be) { $__bp = function_exists('ingredient_photo') ? ingredient_photo((string)$__be['key']) : ''; if ($__bp === '') continue; if ($__bfirst === '') $__bfirst = $__bp; if (!in_array(ingredient_motif((string)$__be['key']), ['capsule', 'molecule', 'mineral', 'sun', 'drop'], true)) { $__bphoto = $__bp; break; } }
  if ($__bphoto === '') $__bphoto = $__bfirst;
  /* the banner line: the product page's own headline for the formula; else the bottle's promise; else its outcome line; else the label's own line */
  $__bline = trim((string)($__po['band'] ?? '')); if ($__bline === '') $__bline = trim((string)($__po['promise'] ?? '')); if ($__bline === '') $__bline = (string)($__po['outcome'] ?? ''); if ($__bline === '' && $__facts) $__bline = (string)$__facts['line']; ?>
<section class="pd-banner<?= $__bphoto !== '' ? ' has-photo' : '' ?>"<?= $__bphoto !== '' ? ' style="--pd-banner:url(\''.esc($__bphoto).'\')"' : '' ?> aria-labelledby="banner-h"><div class="wrap">
  <p class="eyebrow">How <?= esc($p['product_name']) ?> works</p>
  <h2 id="banner-h"><?= esc(rtrim($__bline, '.')) ?>.<sup>&dagger;</sup></h2>
  <div class="pd-banner-cards"><?php foreach ($__copy['cards'] as [$__ct, $__cx]): ?><div class="pd-banner-card"><b><?= esc($__ct) ?></b><p><?= esc($__cx) ?><sup>&dagger;</sup></p></div><?php endforeach; ?></div>
</div></section>
<?php endif; ?>

<?php /* The bottle's story, the way Seed tells DS-01's: a claim of difference, why it holds, and the forms that make it,
   named one by one (database/seed/outcomes.php 'pages' story). Visible, right after the four tiles: the owner,
   2026-12-04, "tell the story", never folded away at the bottom of the page. */
$__st = (!$isPack && function_exists('product_outcome') && $__sku !== '') ? (array)(product_outcome((string)$__sku)['story'] ?? []) : [];
if (trim((string)($__st['h'] ?? '')) !== ''): ?>
<section class="pd-story" aria-labelledby="story-h"><div class="wrap">
  <div class="pd-story-grid">
    <div class="pd-story-copy">
      <p class="eyebrow"><?= esc(trim((string)($__st['eyebrow'] ?? '')) !== '' ? (string)$__st['eyebrow'] : 'The '.$p['product_name'].' difference') ?></p>
      <?php $__sh = rtrim((string)$__st['h']); $__shClaim = str_ends_with($__sh, '†'); if ($__shClaim) $__sh = rtrim(substr($__sh, 0, -strlen('†')));   /* a headline that makes a claim ends in † in the seed and carries the dagger */ ?>
      <h2 id="story-h"><?= esc($__sh) ?><?php if ($__shClaim): ?><sup>&dagger;</sup><?php endif; ?></h2>
      <?php if (trim((string)($__st['p'] ?? '')) !== ''): ?><p class="pd-story-lead"><?= esc((string)$__st['p']) ?><sup>&dagger;</sup></p><?php endif; ?>
    </div>
    <?php $__parts = array_values(array_filter((array)($__st['parts'] ?? []), static fn($x) => is_array($x) && count($x) >= 2));
    if ($__parts): ?><ol class="pd-story-parts"><?php foreach ($__parts as $__i => $__part): ?><li><span class="pd-story-n" aria-hidden="true"><?= sprintf('%02d', $__i + 1) ?></span><div><b><?= esc((string)$__part[0]) ?></b><p><?= esc((string)$__part[1]) ?><sup>&dagger;</sup></p></div></li><?php endforeach; ?></ol><?php endif; ?>
  </div>
  <?php if ((string)($__st['diagram'] ?? '') === 'relay') { require_once __DIR__.'/inc/relay_figure.php'; echo relay_figure_html(); }   /* the story drawn as one figure, as Seed draws its science */ ?>
  <?php if (trim((string)($__st['tm'] ?? '')) !== ''): ?><p class="pd-story-tm"><?= esc((string)$__st['tm']) ?></p><?php endif; ?>
</div></section>
<?php endif; ?>

<?php
/* the thirty-day timeline is for a bottle taken daily; a short-program bottle has its label's steps under "How to take it".
   A bottle with its own five-stage timeline (database/seed/product_pages.php 'timeline') shows that instead, a
   short-program bottle included, under "What to expect over time". */
if (!$isPack && $__facts): $__po2 = function_exists('product_outcome') ? product_outcome($__sku) : ['outcome' => ''];
  $__mbl2 = money_back_line(); $__tl = (array)($__po2['timeline'] ?? []); if (pd_timeline_html($__tl) === '') $__tl = []; $__steps = !$program || $__tl;
  /* a bottle that does not last thirty days says so in its first step, and what Smartship sends: never "the next one before it runs out" unless the delivery covers the days between deliveries (a short program has no days of supply) */
  $__srv = (int)($__facts['servings'] ?? 30); $__need = (int)ceil(30 / max(1, $__srv)); $__ssOn = smartship_offered($shopCountry) && smartship_eligible($p);
  $__exNote = $program ? '' : ($__need > 1 ? ' The bottle holds '.$__srv.' servings, so 30 days takes '.$__need.' bottles.' : '')
    .($__ssOn ? ' Smartship sends '.(smartship_default_qty($p) > 1 ? (int)smartship_default_qty($p).' bottles' : 'the next one').' every '.(int)smartship_interval_days().' days'.($__srv * smartship_default_qty($p) >= smartship_interval_days() ? ', so you do not run out.' : '.') : ''); ?>
<section class="pd-expect" aria-labelledby="expect-h"><div class="wrap">
  <?php if ($__steps): $__lifePic = people_photo_html('home-hero', 'A woman holding a glass of water in her kitchen', 'pd-expect-photo'); ?>
  <div class="pd-expect-grid<?= $__lifePic !== '' ? ' has-photo' : '' ?>"><div>
<?php if ($__tl): /* the five stages, then the guarantee as its own line under them */ ?>
  <div class="sec-head"><p class="sub">The timeline</p><h2 class="h2" id="expect-h">What to expect over time</h2></div>
  <?= pd_timeline_html($__tl, $__exNote) ?>
  <?php if ($__mbl2 !== ''): ?><p class="pd-expect-guar"><b>Day 30: Love it, or your money back.</b> Not feeling it? Email us inside the <?= esc($__mbl2) ?> window and we refund the bottle.</p><?php endif; ?>
<?php else: ?>
  <div class="sec-head"><p class="sub">What to expect</p><h2 class="h2" id="expect-h">Your first thirty days, step by step.</h2></div>
  <ol class="expect-steps">
    <?php /* the bottle's own first week and first month (database/seed/outcomes.php 'expect'), else the routine every daily bottle shares */
    $__ex = (array)($__po2['expect'] ?? []); $__ex1 = (array)($__ex['week'] ?? []); $__ex2 = (array)($__ex['month'] ?? []); ?>
    <li><em>Days 1 to 7</em><b><?= esc((string)($__ex1[0] ?? 'Build the habit.')) ?></b><span><?= isset($__ex1[1]) ? esc((string)$__ex1[1]) : 'Take '.esc(strtolower((string)$__facts['serving'])).' with the same meal each day.' ?><?= $__exNote ?></span></li>
    <li><em>Weeks 2 to 4</em><b><?= esc(isset($__ex2[0]) ? (string)$__ex2[0] : ($__po2['outcome'] !== '' ? $__po2['outcome'] : (string)$__facts['line'])) ?><sup>&dagger;</sup></b><span><?= isset($__ex2[1]) ? esc((string)$__ex2[1]).'<sup>&dagger;</sup>' : 'Stay consistent: the same serving, every day. Most people judge a routine at 30 days.' ?></span></li>
    <li><em>Day 30</em><b>Love it, or your money back.</b><span><?= $__mbl2 !== '' ? 'Not feeling it? Email us inside the '.esc($__mbl2).' window and we refund the bottle.' : 'Then decide for yourself.' ?></span></li>
  </ol>
<?php endif; ?>
  </div><?= $__lifePic ?></div>
  <?php endif; ?>
  <div class="sec-head"<?= $__steps ? ' style="margin-top:44px"' : '' ?>><p class="sub">How it compares</p><h2 class="h2"<?= $__steps ? '' : ' id="expect-h"' ?>><?= esc($p['product_name']) ?> next to a typical bottle on the shelf</h2></div>
  <div class="pd-compare-wrap"><table class="pd-compare">
    <thead><tr><th></th><th><?= esc($p['product_name']) ?></th><th>A typical bottle</th></tr></thead>
    <tbody>
      <?php /* the bottle's own rows (database/seed/outcomes.php 'pages' compare): what its formula carries, next to a typical bottle.
         Printed through pd_rich() so a number keeps its unit on a phone ("Benfotiamine, 250 / mg" split at 375 px, GlucoseMax's re-verify, 2026-12-09) */
      foreach ((array)($__po2['compare'] ?? []) as $__cr): if (!is_array($__cr) || count($__cr) < 3) continue; ?><tr><td><?= pd_rich((string)$__cr[0]) ?></td><td class="y"><?= pd_rich((string)$__cr[1]) ?></td><td><?= pd_rich((string)$__cr[2]) ?></td></tr><?php endforeach; ?>
      <?php if (facts_has_blend($__facts)): ?>
      <tr><td>Every ingredient named</td><td class="y">Printed on the label, each blend with its total</td><td>Varies</td></tr>
      <?php else: ?>
      <tr><td>Every ingredient with its amount</td><td class="y">Printed, line by line</td><td>Varies</td></tr>
      <?php endif; ?>
      <?php if ($__labs): ?><tr><td>Third-party lab tested</td><td class="y">Yes</td><td>Varies</td></tr><?php endif; ?>
      <?php if (!empty($__shipFree)): ?><tr><td>Delivery</td><td class="y">Free on every order</td><td>Often added at checkout</td></tr><?php endif; ?>
      <?php if (money_back_days() > 0): ?><tr><td>Money-back guarantee</td><td class="y"><?= (int)money_back_days() ?> days, no return needed unless we ask</td><td>Varies</td></tr><?php endif; ?>
      <?php if (smartship_offered($shopCountry) && smartship_eligible($p)): ?><tr><td>Subscription</td><td class="y">Smartship: skip, pause or cancel in one tap</td><td>Varies</td></tr><?php endif; ?>
    </tbody>
  </table></div>
</div></section>
<?php endif; ?>

<?php if ($__facts): /* the back of the bottle: highlights, the Supplement Facts panel, the ingredient guide and the label text */ ?>
<section class="pd-facts" id="facts" aria-labelledby="facts-h"><div class="wrap">
  <?php $__inLead = trim((string)($__po['lead'] ?? ''));   /* the bottle's lead sentence: the key doses, the form, the directions (pd_rich: "300 mg" stays on one line) */ ?>
  <div class="pd-facts-head"><p class="eyebrow">What&rsquo;s inside</p><h2 id="facts-h">What is in <?= esc($p['product_name']) ?>, and why</h2><p><?php if ($__inLead !== ''): ?><?= pd_rich($__inLead) ?><sup>&dagger;</sup><?php else: ?><?= esc($__facts['with']) ?>. <?= esc($__facts['serving']) ?> a serving, <?= (int)$__facts['servings'] ?> servings a bottle.<?php endif; ?></p></div>
  <?= highlights_html($__sku, 4) ?>
  <?php $__guide = ingredient_guide_html($__sku); if ($__guide !== ''): /* every ingredient and what it does, one tap away: Seed shows its blends and puts the full list behind "View Strains + Ingredients" */
    $__nIng = substr_count($__guide, 'class="ig-item"'); $__nAll = product_label_ingredient_count($__sku);   /* a count only when the guide shows every name printed on the label */ ?>
  <details class="pd-guide pd-guide-fold"><summary>View <?= $__nIng === $__nAll ? 'all '.$__nIng.' ingredients' : 'the ingredients' ?>, and what each one does</summary><?= $__guide ?></details>
  <?php endif; ?>
  <details class="pd-label" id="labelFold"><summary>Supplement Facts, directions and cautions</summary>
  <div class="pd-facts-grid">
    <div><h3 class="pd-facts-sub">The back of the bottle</h3><?= facts_panel_html($__facts, 'supplement-facts') ?></div>
    <div><?= label_text_html($__facts) ?></div>
  </div>
  </details>
  <?php $__goalGuide = learn_for_goal(product_goal($p)); $__learnLinks = []; foreach (product_highlights($__sku, 6) as $__hl) { $__la = learn_for_ingredient($__hl['key']); if ($__la) $__learnLinks[] = $__la; } ?>
  <?php if ($__goalGuide || $__learnLinks): ?>
  <div class="pd-learn">
    <?php if ($__goalGuide): ?><a class="pd-learn-guide" href="<?= esc(learn_url($__goalGuide['slug'])) ?>"><span class="eyebrow">Guide</span><b><?= esc($__goalGuide['title']) ?></b><small><?= esc($__goalGuide['summary']) ?></small></a><?php endif; ?>
    <?php if ($__learnLinks): ?><div class="pd-learn-ings"><span class="eyebrow">Read about the ingredients</span><?php foreach ($__learnLinks as $__la): ?><a href="<?= esc(learn_url($__la['slug'])) ?>"><?= esc($__la['title']) ?> <span aria-hidden="true">&rsaquo;</span></a><?php endforeach; ?><?php if (function_exists('evidence_for') && evidence_for($__sku)): ?><a href="/m/standard.php#<?= esc(strtolower((string)preg_replace('/[^a-z]/i', '', (string)($__facts['name'] ?? '')))) ?>"><b>The ingredient studies, with their numbers</b> <span aria-hidden="true">&rsaquo;</span></a><?php elseif ($__sku === 'UPW-CELLIFEIQ-60'): ?><a href="/m/standard.php#cellifeiq"><b>The glutathione science</b> <span aria-hidden="true">&rsaquo;</span></a><?php endif; ?></div><?php endif; ?>
  </div>
  <?php endif; ?>
  <p class="pd-fda">†These statements have not been evaluated by the Food and Drug Administration. This product is not intended to diagnose, treat, cure, or prevent any disease.</p>
</div></section>
<?php endif; ?>

<?php if ($__facts && !$isPack) echo research_html($__sku, (string)$p['product_name']);   /* published human studies on the highlighted ingredients */ ?>


<?php if ($__dHas): /* the description, one click away: what is in it, why, how to take it, the warnings. Closed. */ ?>
<section class="pd-about" aria-labelledby="about-h"><div class="wrap">
  <div class="sec-head"><p class="sub">About</p><h2 class="h2" id="about-h">About <?= esc($p['product_name']) ?></h2></div>
  <details class="pd-more"<?= $__dHas ? '' : ' hidden' ?>><summary>Full description, directions and warnings</summary>
      <div class="desc" id="details"<?= $__dHas ? ' style="margin-top:1.6rem;padding-top:1.4rem;border-top:1px solid var(--line)"' : ' hidden' ?>><?php
        echo $d !== '' ? $d : ($isPack ? '<p>'.esc(($packC && $packC['bottles'] > 0) ? 'This pack ships as '.$packC['bottles'].' bottles: '.implode(', ', $packC['names']).'. Each bottle is the same bottle sold on its own, with the same label.' : 'This pack is sold as one order.').'</p>' : ''); ?></div>
      </details>
</div></section>
<?php endif; ?>


<?php if ($__facts && !$isPack): $__use = (string)($__facts['use'] ?? ''); $__serving = (string)($__facts['serving'] ?? ''); $__caution = (string)($__facts['caution'] ?? '');
  $__guide = function_exists('learn_for_goal') ? learn_for_goal(product_goal($p)) : null; $__qs = [];
  if ($__use !== '') $__qs[] = ['How do I take '.$p['product_name'].'?', $__use];
  if ($__caution !== '') $__qs[] = ['Can I take it with my medication?', 'Ask your doctor first. The label says: '.$__caution];
  foreach ((array)($__guide['faq'] ?? []) as $__fq) if (!empty($__fq['q']) && !empty($__fq['a']) && faq_shopper_ok((string)$__fq['q'], (string)$__fq['a']) && !names_other_bottle($__fq['q'].' '.$__fq['a'], (string)$p['product_name'])) $__qs[] = [(string)$__fq['q'], (string)$__fq['a']];
  /* Seed opens DS-01's questions with "When will I feel something?": a bottle whose page answers it from its studies puts it first */
  $__feel = (array)(function_exists('product_outcome') && $__sku !== '' ? (product_outcome($__sku)['feel'] ?? []) : []);
  if (!$isPack && isset($__feel[0], $__feel[1]) && $__feel[0] !== '' && $__feel[1] !== '') array_unshift($__qs, [(string)$__feel[0], (string)$__feel[1], true, money_back_line() !== '' ? ' Not right for you? The '.money_back_line().' covers you.' : '']);
  if (money_back_line() !== '') $__qs[] = ['What if it is not for me?', 'Email us within the '.money_back_line().' window and we refund the product. You do not need to send it back unless we ask.'];
  /* a bottle with its own questions (database/seed/product_pages.php faq, approved copy with its own daggers and study
     links) shows its approved list and nothing else (final pass item 4): "When will I feel something?", then its
     questions in the approved order, where a question listed alone keeps the page's own answer above in that place;
     a generic question it does not list is left off. Its own answers are not filtered like the guide's questions:
     tests/product_pages_test.php checks their words. */
  $__ownFaq = $__sku !== '' && function_exists('product_outcome') ? (product_outcome($__sku)['faq'] ?? []) : [];
  if (pd_faq_items($__ownFaq)) { $__nFirst = !empty($__qs[0][2]) ? 1 : 0; $__qs = pd_faq_list(array_slice($__qs, 0, $__nFirst), $__ownFaq, array_slice($__qs, $__nFirst)); } ?>
<section class="pd-howto" aria-labelledby="howto-h"><div class="wrap">
  <?php if ($program): /* the label's own schedule: the dose, the most days in a row, the wait before repeating */ ?>
  <div class="sec-head"><p class="sub">How to take it</p><h2 class="h2" id="howto-h">A short program: no more than <?= (int)$program['max_days'] ?> days at a time.</h2></div>
  <ol class="howto-steps">
    <li><b>1. <?= $program['take'] !== '' ? 'Take '.esc($program['take']) : 'Take it as the label directs' ?></b><span><?= esc($__use) ?></span></li>
    <li><b>2. Stop after <?= (int)$program['max_days'] ?> days</b><span>The label sets the limit at <?= (int)$program['max_days'] ?> days in a row. Do not take it for longer.</span></li>
    <?php if ($program['wait'] !== ''): ?><li><b>3. Wait <?= esc($program['wait']) ?> before repeating</b><span>The label says not to repeat the program for at least <?= esc($program['wait']) ?>.</span></li><?php endif; ?>
  </ol>
  <?php endif; ?>
  <?php if ($__qs): ?>
  <div class="sec-head pd-qhead"><p class="sub">Questions</p><h2 class="h2">Before you buy <?= esc($p['product_name']) ?></h2></div>
  <div class="pd-faq"><?php foreach ($__qs as $__qa): [$__q, $__a] = $__qa; ?><details class="faq-item"><summary><?= !empty($__qa[4]) ? pd_rich($__q) : esc($__q) ?></summary><div class="faq-answer"><p><?= !empty($__qa[2]) || !empty($__qa[4]) ? pd_rich($__a) : esc($__a) ?><?= !empty($__qa[2]) ? (str_contains($__a, '†') ? '' : '<sup>&dagger;</sup>').esc((string)($__qa[3] ?? '')) : '' ?></p></div></details><?php endforeach; ?></div>
  <?php if (storefront_enabled()): /* the chat, from the questions (on a phone its floating button is off this page: it sat on the buttons) */ ?><p class="pd-ask">Another question? <button type="button" class="linklike js-chat">Ask us</button>. We reply within one business day.</p><?php endif; ?>
  <?php endif; ?>
</div></section>
<?php endif; ?>

<?php $__rvShown = reviews_shown_count((int)$p['product_id']);   /* every approved review, Brand Partner and staff reviews included */ ?>
<section class="reveal" id="reviews"<?= $__rvShown > 0 ? '' : ' hidden' /* shown once the first approved review exists */ ?>><div class="wrap">
  <div class="sec-head"><h2 class="h2">In their own words.</h2></div>
  <?php if ($__rvShown < 1): ?><p><a class="btn btn-out" href="/m/review.php?id=<?= (int)$p['product_id'] ?>">Write a review</a></p><?php else: ?><?= render_reviews($p['product_id'], $_GET) ?><?php endif; ?>
</div></section>

<?php if ($related) { ?>
<section class="stars-band"><div class="wrap">
  <div class="sec-head"><?php if ($program): /* nothing is taken with a short program, or built into a routine around it */ ?><p class="sub">The Upward line</p><h2 class="h2">Other bottles in the line</h2><?php else: ?><p class="sub">Build a routine</p><h2 class="h2">Bottles that go with this one</h2><?php endif; ?></div>
  <div class="row"><?php foreach ($related as $rp) pcard($rp, ['sizes' => '(min-width: 1100px) 150px, (min-width: 700px) 28vw, calc((100vw - 44px) * .3)']); ?></div>
</div></section>
<?php } ?>
<script>(function(){function open(){var d=document.getElementById('labelFold');if(d)d.open=true;}if(location.hash==='#facts')open();document.querySelectorAll('a[href="#facts"]').forEach(function(a){a.addEventListener('click',open);});})();</script>
<?php /* the buy bars, first drawn as the script below sets them: the supply chosen at first, with its bottle count when it
   is more than one bottle */
$__stickyPrice = !empty($__sub) ? $subscriptionPriceText : $priceText; $__stickyN = 1;
if (!empty($__rungs)) foreach ($__rungs as $__r) if ($__r['n'] === ($__first ?? 1)) { $__stickyN = (int)$__r['n']; $__stickyPrice = ($__stickyN > 1 ? $__stickyN.' bottles, ' : '').(!empty($__sub) ? $__r['sub'] : $__r['one']); } ?>
<div class="stickybar" id="stickyBar"><div class="wrap">
  <div class="sb-info"><b><?= esc($p['product_name']) ?></b><span id="sbPrice"><?= esc($__stickyPrice) ?></span></div>
  <button class="btn btn-teal" type="button" id="sbAdd"><?= !empty($__sub) && (int)($p['qty'] ?? 0) > 0 ? 'Start my Smartship' : 'Add to bag' ?></button>
</div></div>
<script>
(function(){
  var f=document.getElementById('buyForm'); if(!f) return;
  var bar=document.getElementById('stickyBar'), sbP=document.getElementById('sbPrice'), sbA=document.getElementById('sbAdd');
  var pOne=<?= json_encode($priceText) ?>, pSub=<?= json_encode(!empty($__sub) ? $subscriptionPriceText : $priceText) ?>;
  <?php /* a thumbnail shows its photo in the large box: the WebP sizes (or none, for an upload), the JPEG for a browser
     without WebP, and what the enlarged view opens */ ?>
  document.querySelectorAll('.pd-tile[data-photo]').forEach(function(b){b.addEventListener('click',function(){
    var m=document.getElementById('galMain'); if(!m) return;
    var pic=m.parentNode&&m.parentNode.tagName==='PICTURE'?m.parentNode:null, ss=b.getAttribute('data-srcset')||'';
    if(ss&&!pic){pic=document.createElement('picture');pic.className='upw-pic';m.parentNode.insertBefore(pic,m);pic.appendChild(m);}
    var so=pic?pic.querySelector('source'):null;
    if(ss){if(!so){so=document.createElement('source');pic.insertBefore(so,m);}so.type='image/webp';so.setAttribute('sizes',b.getAttribute('data-sizes')||'100vw');so.setAttribute('srcset',ss);}else if(so){so.parentNode.removeChild(so);}
    m.setAttribute('width',b.getAttribute('data-w')||'800');m.setAttribute('height',b.getAttribute('data-h')||'800');
    m.src=b.getAttribute('data-photo');m.alt=b.getAttribute('aria-label')||m.alt;
    m.setAttribute('data-zoom',b.getAttribute('data-zoom')||'');if(b.getAttribute('data-detail'))m.setAttribute('data-detail',b.getAttribute('data-detail'));else m.removeAttribute('data-detail');
    m.classList.toggle('scene',b.getAttribute('data-scene')==='1');
    document.querySelectorAll('.pd-tile[aria-pressed]').forEach(function(t){t.setAttribute('aria-pressed',t===b?'true':'false');});
  });});
  function isSub(){var r=f.querySelector('input[name=sub]:checked');return r&&r.value==='1';}
  <?php /* the bars say what one tap adds: "2 bottles, $75.98" when the supply chosen is more than one bottle (a 15-serving
     bottle starts at two), the bottle's price alone for one; on the phone bar the bottle count takes the place of the
     daily serving, which no longer fits beside it (upward.css section 34) */ ?>
  function sync(){ var c=f.querySelector('#ladder input[name=qty]:checked'),rp=c?c.parentNode.querySelector('.rp'):null,v=rp?rp.getAttribute('data-'+(isSub()?'sub':'one')):'';v=v||(isSub()?pSub:pOne);var n=c?(parseInt(c.value,10)||1):1;if(n>1)v=n+' bottles, '+v;if(sbP)sbP.textContent=v;var sp=document.getElementById('pdStickyPrice');if(sp)sp.textContent=v;var pb=document.getElementById('pdSticky');if(pb)pb.classList.toggle('has-count',n>1); }
  function mode(){return isSub()?'sub':'one';}
  <?php /* a rung with no saving keeps an empty place for the chip, so the three prices and day prices line up (upward.css section 34) */ ?>
  function paint(){var m=mode();document.querySelectorAll('#ladder .rp').forEach(function(e){var v=e.getAttribute('data-'+m);if(v)e.textContent=v;});var sv=document.querySelectorAll('#ladder .save'),any=[].some.call(sv,function(e){return !!e.getAttribute('data-'+m);});sv.forEach(function(e){var v=e.getAttribute('data-'+m)||'';e.textContent=v;e.hidden=!v&&!any;e.classList.toggle('is-off',!v);});document.querySelectorAll('#ladder .rday').forEach(function(e){var v=e.getAttribute('data-'+m);if(v)e.textContent=v;});var b=document.getElementById('addBtn');if(b&&b.getAttribute('data-'+m))b.textContent=b.getAttribute('data-'+m);var mx=f.querySelector('.pd-mix');if(mx)mx.hidden=(m==='sub');rungs();document.querySelectorAll('#ladder .rung').forEach(function(r){r.classList.toggle('on',!!r.querySelector('input:checked'));});}
  <?php /* Subscribe & save sends one supply per delivery: only the rung that lasts until the next delivery shows, and it is
     selected (2 for a 15-serving bottle), so a Smartship never ships three bottles a delivery by accident. One-time
     brings back the 1, 2, 3 ladder. */ ?>
  function rungs(){var l=document.getElementById('ladder');if(!l)return;var n=parseInt(l.getAttribute('data-subqty'),10)||1,s=isSub();
    l.querySelectorAll('.rung').forEach(function(r){var i=r.querySelector('input[name=qty]');if(!i)return;var keep=!s||parseInt(i.value,10)===n;r.hidden=!keep;if(s&&keep)i.checked=true;});}

  f.addEventListener('change',function(){paint();sync();}); paint(); sync(); document.addEventListener('DOMContentLoaded',sync);   /* the bottom bar comes after this script */
  if(sbA) sbA.addEventListener('click',function(){ f.submit(); });
  <?php /* the bar comes up once the buy box has been passed (it is above the screen), as Seed and IM8 do, never before the
     shopper has reached it: on a phone it opened at once and covered the gallery */ ?>
  <?php /* read from the box's place on every scroll frame, so a jump from below the box to above it (or back) is never missed */ ?>
  if(bar){ var sbT=false,sbU=function(){sbT=false;bar.classList.toggle('show',f.getBoundingClientRect().bottom<0);}; window.addEventListener('scroll',function(){if(!sbT){sbT=true;requestAnimationFrame(sbU);}},{passive:true}); window.addEventListener('resize',sbU); sbU(); }
  <?php /* "See all N studies" on a phone shows the studies after the first two (m/inc/facts.php research_html) */ ?>
  document.querySelectorAll('.pd-research-all').forEach(function(b){b.addEventListener('click',function(){var g=document.getElementById(b.getAttribute('aria-controls'));if(!g)return;g.classList.add('is-all');b.setAttribute('aria-expanded','true');b.hidden=true;var h=g.querySelector('.pd-study-more h3,.pd-study-more h4');if(h){h.setAttribute('tabindex','-1');h.focus({preventScroll:true});}});});
  if(window.upwEvent) window.upwEvent('ViewContent',<?= json_encode(track_product_payload($p, (float)$unit['local'], (string)$unit['currency']), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>);
})();
</script>
<div class="pd-sticky<?= $__stickyN > 1 ? ' has-count' : '' ?>" id="pdSticky" aria-hidden="true"><span><b><?= esc($p['product_name']) ?></b><small><span id="pdStickyPrice"><?= esc($__stickyPrice) ?></span><?= ($isPack || $program) ? '' : '<span class="pd-sticky-dose"> &middot; '.esc(strtolower((string)($__facts['serving'] ?? 'one serving'))).' a day</span>' ?></small></span><button type="button" class="btn" id="pdStickyBtn"><?= (int)($p['qty'] ?? 0) <= 0 ? 'Notify me' : (!empty($__sub) ? 'Start my Smartship' : 'Add to bag') ?></button></div>
<?php /* the bar comes up once the buy box has scrolled above the screen (it used to open at once, before the box was ever
   seen, over the gallery), read from the box's place on every scroll frame so a jump past it is never missed, and its
   button says what the main button says (Smartship or Add to bag) */ ?>
<script>(function(){var bar=document.getElementById('pdSticky'),box=document.getElementById('buyForm'),btn=document.getElementById('pdStickyBtn');if(!bar||!box)return;if(btn)btn.addEventListener('click',function(){var n=document.getElementById('notifyEmail')||document.getElementById('notifyBox');if(n){n.scrollIntoView({block:'center'});if(n.focus)n.focus();return;}var b=box.querySelector('button[type=submit],#addBtn');if(b)b.click();else box.submit();});
var add=document.getElementById('addBtn'),sb=document.getElementById('sbAdd');function label(){if(!add)return;var t=add.textContent;if(btn&&t)btn.textContent=t;if(sb&&t)sb.textContent=t;}box.addEventListener('change',label);label();
var tk=false;function upd(){tk=false;var on=box.getBoundingClientRect().bottom<0;if(on===bar.classList.contains('is-on'))return;bar.classList.toggle('is-on',on);bar.setAttribute('aria-hidden',on?'false':'true');}window.addEventListener('scroll',function(){if(!tk){tk=true;requestAnimationFrame(upd);}},{passive:true});window.addEventListener('resize',upd);upd();})();</script>
<?php require_once __DIR__.'/inc/footer.php'; ?>