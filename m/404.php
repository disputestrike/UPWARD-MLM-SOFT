<?php
http_response_code(404);
$PTITLE = 'Page not found';
require_once __DIR__.'/inc/header.php';
/* A wrong address still gets somewhere (mobile build, 2026-12-07): the search box, three bottles of the line in the shop's
   order (there are no sales figures behind a "best sellers" claim, so the row says what it is), and the season's bundle
   while it is on sale. */
$__nfBottles = [];
if (storefront_enabled()) {
  $__nfLive = [];
  foreach (products(" where product_name<>'' and product_name<>'aa' and status<>'0' and price>0 ") as $__p) {
    if (function_exists('catalog_product_row_available') && !catalog_product_row_available($__p)) continue;
    if (function_exists('product_sold_out') && product_sold_out($__p)) continue;
    $__nfLive[strtolower((string)$__p['product_name'])] = $__p;
  }
  foreach (product_lineup() as $__e) { $__p = $__nfLive[strtolower((string)$__e['name'])] ?? null; if ($__p) $__nfBottles[] = $__p; if (count($__nfBottles) === 3) break; }
}
?>
<section><div class="wrap empty nf">
  <h1>Page not found</h1>
  <p style="margin:.6rem 0 1rem">That page is not here. It may have moved.</p>
  <form class="mk-search nf-search" action="/m/shop.php" method="get" role="search">
    <label class="mk-sr" for="nfq">Search Upward</label>
    <input id="nfq" name="q" type="search" placeholder="Search bottles, ingredients, goals" autocomplete="off">
    <button type="submit" aria-label="Search"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/></svg></button>
  </form>
  <?php if ($__nfBottles): ?>
  <h2 class="nf-h">Shop the line</h2>
  <div class="nf-best">
    <?php foreach ($__nfBottles as $__p): $__u = price_unit($__p, price_channel_current()); $__o = function_exists('product_outcome') ? (string)(product_outcome(facts_sku($__p))['outcome'] ?? '') : ''; ?>
    <a class="nf-b" href="/m/product.php?id=<?= (int)$__p['product_id'] ?>"><span class="nf-b-pic"><?= img_html(pphoto($__p), ['kind' => 'tight', 'alt' => (string)$__p['product_name'], 'sizes' => '(max-width: 600px) 22vw, 120px', 'width' => 160, 'height' => 264]) ?></span><b><?= esc((string)$__p['product_name']) ?></b><?php if ($__o !== ''): ?><small><?= esc($__o) ?><sup>&dagger;</sup></small><?php endif; ?><span><?= esc(money_in((float)$__u['local'], (string)$__u['currency'])) ?></span></a>
    <?php endforeach; ?>
  </div>
  <?= featured_bundle_tile_html(function_exists('live_featured_bundle') ? live_featured_bundle() : null, 'nf-deal') ?>
  <?php endif; ?>
  <p class="mk-acts"><a class="btn" href="/m/shop.php">Shop Upward</a><a class="btn btn-out" href="/m/index.php">Go home</a></p>
</div></section>
<?php require_once __DIR__.'/inc/footer.php'; ?>
