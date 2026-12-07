<?php
$ACTIVE = 'shop';
/* Query values are read only when they are plain strings (?q[]=x arrays are ignored). */
$queryText = static fn(string $key): string => is_string($_GET[$key] ?? null) ? $_GET[$key] : '';
$goal = preg_replace('/[^a-z]/','',strtolower($queryText('goal')));
$format = in_array($queryText('format'), ['capsules','packs'], true) ? $queryText('format') : '';
$q = trim(mb_substr((string)preg_replace('/\s+/u',' ',mb_scrub($queryText('q'), 'UTF-8')), 0, 80));
require_once __DIR__.'/inc/auth.php';
require_once __DIR__.'/inc/reviews.php';
if(!isset($GOAL_LABELS[$goal])) $goal='';
$PTITLE = $q!=='' ? 'Search: '.$q : ($goal!=='' ? $GOAL_LABELS[$goal].' Supplements' : 'Shop Upward Supplements');
$PDESC = "Shop Upward supplements by goal: blood pressure, blood sugar, heart, antioxidant, urinary, men's vitality, cleanse, daily nutrition and energy.".(money_back_line() === '' ? '' : ' '.ucfirst(money_back_line()).' on every product.');
$all = products(" where product_name<>'' and product_name<>'aa' and status<>'0' and price>0 order by price desc ");
/* The launch line first in its set order, then packs, then anything else (dearest first). */
$lineupOrder = array_flip(array_map(static fn($e) => strtolower($e['name']), product_lineup()));
usort($all, static function ($x, $y) use ($lineupOrder) {
  $rank = static function ($p) use ($lineupOrder) { $entry = product_lineup_entry($p); if ($entry) return $lineupOrder[strtolower($entry['name'])]; return (function_exists('product_is_pack') && product_is_pack($p)) ? 100 : 200; };
  return [$rank($x), -(float)$x['price']] <=> [$rank($y), -(float)$y['price']];
});
$isPack = static fn($p) => function_exists('product_is_pack') && product_is_pack($p);
/* Search: every word must appear in the product's name, goal, category or approved summary. */
$words = $q === '' ? [] : array_values(array_filter(explode(' ', mb_strtolower($q))));
$matches = static function (string $haystack) use ($words): bool {
  $haystack = mb_strtolower($haystack);
  foreach ($words as $word) if (mb_strpos($haystack, $word) === false) return false;
  return true;
};
$searchable = static fn($p) => product_search_text($p);   /* name, goal, category, summary and the label's ingredients (inc/lib.php), as the suggestions under the search box */
$inFormat = static fn($p) => $format === '' || ($format === 'packs') === $isPack($p);
$inSearch = static fn($p) => !$words || $matches($searchable($p));
$goalCounts = array_fill_keys(array_keys($GOAL_LABELS), 0); $allCount = 0;
foreach ($all as $product) {
  if (!$inFormat($product) || !$inSearch($product)) continue;
  $allCount++; $g = product_goal($product); if (isset($goalCounts[$g])) $goalCounts[$g]++;
}
$items = array_values(array_filter($all, static fn($p) => $inFormat($p) && $inSearch($p) && ($goal === '' || product_goal($p) === $goal)));
/* Launch products not yet on sale are shown as previews, so the line is always visible. */
$liveSkus=[];
foreach($all as $product){ $entry=product_lineup_entry($product); if($entry)$liveSkus[$entry['sku']]=true; }
$previewItems = $format === 'packs' ? [] : array_values(array_filter(product_lineup(), static function ($entry) use ($goal, $liveSkus, $words, $matches, $GOAL_LABELS) {
  return !isset($liveSkus[$entry['sku']]) && ($goal === '' || $entry['goal'] === $goal) && (!$words || $matches($entry['name'].' '.($GOAL_LABELS[$entry['goal']] ?? '')));
}));
/* "Men's Vitality, 1 result" beside a quiz card is a dead end: with one bottle for the goal, go to the bottle */
/* An email's or an ad's tracking tags (utm_*, gclid, fbclid, ttclid) go along to the bottle, so the analytics on the product
   page still see where the visit came from (mobile build, 2026-12-07: the redirect dropped them; the first-touch record
   the server keeps was already taken on this request). Plain string values only. */
if ($goal !== '' && $q === '' && $format === '' && count($items) === 1 && storefront_enabled()) {
  $__tags = array_filter(array_intersect_key($_GET, array_flip(['utm_source', 'utm_medium', 'utm_campaign', 'utm_content', 'utm_term', 'gclid', 'fbclid', 'ttclid'])), static fn($v) => is_string($v) && $v !== '');
  header('Location: /m/product.php?id='.(int)$items[0]['product_id'].($__tags ? '&'.http_build_query($__tags) : ''), true, 302); exit;
}
$heading = $q !== '' ? 'Results for "'.$q.'"' : ($goal !== '' ? $GOAL_LABELS[$goal] : ($format === 'packs' ? 'Packs' : 'All products'));
$resultCount = count($items) + count($previewItems);
$link = static function (array $set) use ($goal, $format, $q): string {
  $params = array_filter(array_merge(['goal' => $goal, 'format' => $format, 'q' => $q], $set), static fn($v) => $v !== '' && $v !== null);
  return '/m/shop.php'.($params ? '?'.http_build_query($params) : '');
};
require_once __DIR__.'/inc/header.php';
?>

<main class="mk-shop">
  <div class="wrap">
    <nav class="mk-crumb" aria-label="Breadcrumb"><a href="/m/index.php">Home</a><span aria-hidden="true">&rsaquo;</span><a href="/m/shop.php">Shop</a><?php if ($goal !== '' || $q !== '' || $format !== ''): ?><span aria-hidden="true">&rsaquo;</span><span><?= esc($heading) ?></span><?php endif; ?></nav>
    <div class="mk-shop-grid">
      <div class="mk-filterbar" aria-label="Filter products">
        <div class="mk-goalrow">
          <?php /* no count on the chips: every goal has one bottle, so each said "1" (mobile build, 2026-12-07); the heading says how many results */ ?>
          <a class="mk-gchip<?= $goal===''?' on':'' ?>" href="<?= esc($link(['goal' => ''])) ?>">All products</a>
          <?php foreach ($GOAL_LABELS as $key => $label): if ((int)$goalCounts[$key] === 0 && $goal !== $key) continue; ?>
          <a class="mk-gchip<?= $goal===$key?' on':'' ?>" href="<?= esc($link(['goal' => $key])) ?>"><?= esc($label) ?></a>
          <?php endforeach; ?>
        </div>
        <div class="mk-chips">
          <a class="mk-chip<?= $format==='capsules'?' on':'' ?>" href="<?= esc($link(['format' => $format==='capsules' ? '' : 'capsules'])) ?>">Capsules</a>
          <?php if (packs_on_sale()): ?><a class="mk-chip<?= $format==='packs'?' on':'' ?>" href="<?= esc($link(['format' => $format==='packs' ? '' : 'packs'])) ?>">Packs</a><?php endif; ?>
          <?php if ($q !== ''): ?><a class="mk-chip on" href="<?= esc($link(['q' => ''])) ?>" aria-label="Clear search <?= esc($q) ?>">&ldquo;<?= esc($q) ?>&rdquo; &times;</a><?php endif; ?>
          <?php if (storefront_enabled()): ?><a class="mk-chip mk-chip-quiz" href="/m/quiz.php">Not sure? The 60-second quiz <span aria-hidden="true">&rsaquo;</span></a><?php endif; ?>
        </div>
      </div>

      <section class="mk-results" aria-labelledby="mk-results-h">
        <div class="mk-results-head">
          <h1 id="mk-results-h"><?= esc($heading) ?></h1>
    <?php if ($goal !== '' && ($__gg = learn_for_goal($goal))): ?><p class="shop-guide">New to this? Read the guide: <a href="<?= esc(learn_url($__gg['slug'])) ?>"><?= esc($__gg['title']) ?> <span aria-hidden="true">&rsaquo;</span></a></p><?php endif; ?>
          <span><?= $resultCount === 1 ? '1 result' : (int)$resultCount.' results' ?></span>
        </div>
        <?php @include_once __DIR__.'/inc/offers.php'; if (storefront_enabled() && !pricing_partner_person() && function_exists('routine_line') && routine_line() !== ''): ?><p class="cart-save"><?= esc(routine_line()) ?></p><?php endif; ?>
        <?php if ($items || $previewItems): ?>
        <div class="mk-grid">
          <?php $PCARD_LCP = true;   /* the first card is the page's main picture on a computer: loaded first */ foreach ($items as $product) pcard($product, ['sizes' => '(min-width: 1100px) 200px, 25vw']);   /* the bottle is drawn about a quarter of the screen wide: two cards a row on a phone, three on a computer */ ?>
          <?php if (storefront_enabled() && $items): ?><a class="pcard pcard-quiz" href="/m/quiz.php"><span class="pcard-quiz-in"><span class="eyebrow">Not sure which?</span><b>Sixty seconds, one answer.</b><span>Tell us what is bothering you and the quiz names the bottle built for it, with the printed dose.</span><em>Take the quiz &rarr;</em></span></a><?php endif; ?>
          <?php foreach ($previewItems as $item): ?>
          <div class="pcard is-soon">
            <a class="pic cover" href="/m/index.php#availability"><?php $__art = product_lineup_art($item); ?><img<?= $__art !== '' ? ' class="ph"' : '' ?> src="<?= esc($__art !== '' ? $__art : product_label_svg($item['name'],$item['color'],product_lineup_count($item))) ?>" alt="<?= esc($item['name']) ?>" width="800" height="800"><span class="pbadge soon">Coming soon</span></a>
            <div class="pb"><a class="pname" href="/m/index.php#availability"><h3><?= esc($item['name'].', '.($GOAL_LABELS[$item['goal']] ?? 'Upward').', '.product_lineup_count($item, true)) ?></h3></a>
              <div class="pmeta">The full label and price appear here when it goes on sale.</div>
              <a class="btn btn-out add" href="/m/index.php#availability">Check availability</a></div>
          </div>
          <?php endforeach; ?>
        </div>
        <?php else: ?>
        <div class="mk-none"><h2><?= $q !== '' ? 'Nothing matches "'.esc($q).'".' : 'No products match this goal yet.' ?></h2><p>Try a goal on the left, or see everything Upward makes.</p><a class="btn" href="/m/shop.php">View all products</a></div>
        <?php endif; ?>
      </section>
    </div>
  </div>
  <?php /* the line, bottle by bottle: moved here from the home page (owner-approved 2026-10-21), on the all-products view */
  if ($goal === '' && $q === '' && $format === '' && $items && storefront_enabled()) {
    require_once __DIR__.'/inc/line_cards.php';
    [$__lineLive] = line_live_bottles(storefront_cards($items));
    echo line_feature_section_html($__lineLive, (string)$__shopCountry['currency'], money_back_days(), people_photo('quality') ?: (people_photo('story-hero') ?: ''));
  } ?>
</main>

<?php if ($q !== ''): ?><script>try{ if(window.upwEvent) upwEvent('Search',{search_string:<?= json_encode($q) ?>,results:<?= (int)count($items) ?>}); }catch(e){}</script><?php endif; ?>
<?php require_once __DIR__.'/inc/footer.php'; ?>
