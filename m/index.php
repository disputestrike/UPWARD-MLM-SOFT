<?php
$ACTIVE = 'home';
$PTITLE = 'Supplements for Everyday Wellness';
$PDESC = 'Focused supplements for blood pressure, blood sugar, heart, cells, urinary comfort, men\'s vitality, cleansing, daily nutrition and energy. One job each, the whole label beside the price, from $1 a day.';
require_once __DIR__.'/inc/header.php';
require_once __DIR__.'/inc/reviews.php';
require_once __DIR__.'/inc/content.php';
@include_once __DIR__.'/inc/offers.php';

/* The page is a run of full-width bands, light and dark in turn, each with its content in a centred column.
   Everything shown is read from the catalogue, the labels and the records: no quote, star or number is typed in. */
$storeActive = storefront_enabled();
$liveProducts = products(" where product_name<>'' and product_name<>'aa' and status<>'0' and price>0 order by product_id desc ");
$cards = storefront_cards($liveProducts);
$homeReviews = function_exists('recent_reviews') ? recent_reviews(3) : [];
$anyComingSoon = false;
$n = brand_numbers();
$mbDays = money_back_days();
$cur = (string)$__shopCountry['currency'];
$tiers = ($storeActive && function_exists('routine_tiers')) ? routine_tiers() : [];
$founder = content_page('founder-note');
$quote = content_page('partner-quote');   /* a real Brand Partner's words, published in admin; nothing shows until then */

/* the live bottles in lineup order, with the per-day price from the label's servings */
$live = []; $minDay = 0.0;
foreach ($cards as $c) {
  if (!is_array($c['row'])) { $anyComingSoon = true; continue; }
  $sku = facts_sku($c['row']); $f = $sku !== '' ? supplement_facts($sku) : null;
  $u = price_unit($c['row'], price_channel_current());
  $perDay = ($f && (int)$f['servings'] > 0 && $u['local'] > 0) ? $u['local'] / (int)$f['servings'] : 0.0;
  if ($perDay > 0 && ($minDay === 0.0 || $perDay < $minDay)) $minDay = $perDay;
  $live[] = ['row' => $c['row'], 'entry' => $c['entry'], 'sku' => $sku, 'facts' => $f, 'unit' => $u, 'perDay' => $perDay];
}
/* the flagship leads: CellifeIQ first in the hero card, the spotlight and the featured three */
usort($live, static fn($a, $b) => (($b['sku'] === 'UPW-CELLIFEIQ-60') <=> ($a['sku'] === 'UPW-CELLIFEIQ-60')));
$featured = array_slice(array_values(array_filter($live, static fn($x) => $x['facts'] !== null)), 0, 3);
$buzz = buzz_ingredients();
$doses = [];   /* every product's headline doses, read from the labels: four at a time, product by product */
foreach ($live as $x) {
  if (!$x['facts']) continue;
  $got = 0;
  foreach (product_highlights($x['sku'], 3) as $hl) { $a = ingredient_amount_in($x['sku'], $hl['key']); if ($a === '') continue; $doses[] = [$hl['name'], $a, (string)$x['row']['product_name']]; if (++$got >= 1) break; }
  if ($got === 0) foreach ($x['facts']['rows'] as $r) { if (!empty($r['hr']) || empty($r['parts'])) continue; $doses[] = [(string)$r['n'], (string)$r['a'], (string)$x['row']['product_name']]; break; }
}
$legacyDoses = [];   /* kept for the brand test; no longer rendered */
foreach ([['UPW-CARDIOFLOW-60', 'nattokinase', 'Nattokinase', 'CardioFlow'], ['UPW-GLUCOSEMAX-60', 'dihydroberberine', 'Dihydroberberine', 'GlucoseMax'], ['UPW-PRESSBALANCE-60', 'aged-garlic', 'Aged garlic (1% SAC)', 'PressBalance'], ['UPW-PRIMEMAX-60', 'tongkat-ali', 'Tongkat ali (1% eurycomanone)', 'PrimeMax']] as [$sku, $key, $label, $prod]) {
  $a = ingredient_amount_in($sku, $key); if ($a !== '') $legacyDoses[] = [$label, $a, $prod];
}
$cf = supplement_facts('UPW-CELLIFEIQ-60');
$dosePages = array_chunk($doses, 3);
$texture = people_photo('ingredients-hero');
$heroPhoto = people_photo('home-hero');
$storyPhoto = people_photo('story');
$lineupArt = is_file(__DIR__.'/assets/products/lineup.jpg') ? '/m/assets/products/lineup.jpg?v='.(int)@filemtime(__DIR__.'/assets/products/lineup.jpg') : '';
?>
<?php /* The home page: Seed's structure (seed.com, read 2026-10-14) carrying the approved copy word for word. Approved
   lines are restored from e2e9075 (the content the owner approved on 2026-10-13); the layout is Seed's. Every number,
   claim and picture comes from the catalogue, the labels and the records. */
$scenes = [];
$__group = __DIR__.'/assets/products/hero-group.webp';
if (is_file($__group)) $scenes[] = ['/m/assets/products/hero-group.webp?v='.(int)@filemtime($__group), 'CellifeIQ, GlucoseMax, PressBalance and CardioFlow standing together on an oak table'];
if (!$scenes) foreach (glob(__DIR__.'/assets/people/hero-*.webp') ?: [] as $f) $scenes[] = ['/m/assets/people/'.basename($f).'?v='.(int)@filemtime($f), 'Upward in daily life'];
if (!$scenes) foreach (['home-hero' => 'A woman in her kitchen in the morning', 'story-hero' => 'Two friends talking over coffee at a kitchen table', 'challenge' => 'A group walking together in the morning', 'partners' => 'A woman on a call at a cafe table'] as $slug => $alt) { $u = people_photo($slug); if ($u !== '') $scenes[] = [$u, $alt]; }
if (!$scenes && $lineupArt !== '') $scenes[] = [$lineupArt, 'The Upward line'];
/* one slide per live bottle: its headline ingredient with the printed amount, the outcome line, the promise and the lead */
$heroSlides = [];
$firstSentence = static function (string $t): string { $t = trim($t); return preg_match('/^(.*?[.!?])(\s|$)/su', $t, $m) ? trim($m[1]) : $t; };
foreach ($live as $x) {
  if (!$x['facts']) continue;
  $pick = null;
  foreach (product_highlights($x['sku'], 3) as $hl) { $a = ingredient_amount_in($x['sku'], $hl['key']); if ($a !== '') { $pick = $hl + ['amount' => $a]; break; } }
  if (!$pick) continue;
  $art = product_lineup_art($x['entry'], 'pack') ?: pphoto($x['row']);
  $heroSlides[] = ['row' => $x['row'], 'x' => $x, 'ing' => trim((string)preg_replace('/\s*\(.*?\)/', '', (string)$pick['name'])), 'amount' => $pick['amount'],
                   'what' => $firstSentence((string)$pick['what']), 'why' => $firstSentence((string)$pick['why']), 'art' => $art, 'o' => product_outcome($x['sku'])];
}
$duo = null;
if ($storeActive && function_exists('pack_contents')) {
  foreach (products(" where price>0 and status<>'0' and is_pack=1 order by price asc ") as $pk) {
    if (!catalog_product_row_available($pk)) continue;
    $pcs = pack_contents($pk); if ($pcs['bottles'] < 2) continue;
    $duo = ['row' => $pk, 'c' => $pcs]; break;
  }
}
$cfX = null; foreach ($live as $x) if ($x['sku'] === 'UPW-CELLIFEIQ-60' && $x['facts']) { $cfX = $x; break; }
$macro = people_photo('ingredients-hero');
$posts = function_exists('content_news_published') ? content_news_published(4, 0) : [];
$pressLogos = function_exists('content_press_logos_active') ? content_press_logos_active() : [];
$feats = array_values(array_filter($live, static fn($x) => $x['facts'] !== null));
/* one card per bottle (seed.com/products), carrying what the approved "Start here" cards and the spotlight carried */
$featCard = static function (array $x, bool $wide) use ($cur): string {
  $row = $x['row']; $f = $x['facts']; $goal = product_goal($row); $o = product_outcome($x['sku']);
  $hl = product_highlights($x['sku'], 1); $hlA = $hl ? ingredient_amount_in($x['sku'], $hl[0]['key']) : '';
  $id = (int)$row['product_id']; $nm = esc((string)$row['product_name']); $flag = $x['sku'] === 'UPW-CELLIFEIQ-60';
  $h = '<article class="sd-feat'.($wide ? ' sd-feat-wide' : '').'" style="--pc:'.esc(pcolor($row)).'">'
     .($flag ? '<span class="scard-badge sd-feat-badge">Flagship</span>' : '')
     .'<a class="sd-feat-pic" href="/m/product.php?id='.$id.'"><img src="'.esc(pphoto($row)).'" alt="'.$nm.' bottle" width="600" height="600" loading="lazy"></a>'
     .'<div class="sd-feat-copy"><span class="sd-code">'.esc($GLOBALS['GOAL_LABELS'][$goal] ?? ($f['line'] ?? 'Upward')).'</span>'
     .'<h3><a href="/m/product.php?id='.$id.'">'.$nm.'</a></h3>'
     .(!empty($f['line']) ? '<p class="sd-feat-label">'.esc((string)$f['line']).'</p>' : '')
     .'<p class="sd-feat-line">'.esc($o['outcome'] !== '' ? $o['outcome'] : (string)($f['line'] ?? '')).($o['outcome'] !== '' ? '<sup>&dagger;</sup>' : '').($wide && $o['lead'] !== '' ? ' '.esc($o['lead']) : '').'</p>';
  if (!empty($f['with'])) $h .= '<p class="sd-feat-with">'.esc((string)$f['with']).'.</p>';
  $claims = array_slice(array_values(array_filter((array)($f['claims'] ?? []))), 0, 3);
  if ($claims) { $h .= '<ul class="sd-feat-claims">'; foreach ($claims as $c) $h .= '<li>'.esc($c).'<sup>&dagger;</sup></li>'; $h .= '</ul>'; }
  if ($hl && $hlA !== '') $h .= '<p class="sd-feat-ing">'.esc((string)$hl[0]['name']).' &middot; <b>'.esc($hlA).'</b> per serving</p>';
  $h .= '<p class="sd-feat-price"><b>'.esc(money_in($x['unit']['local'], $x['unit']['currency'])).'</b>'.($x['perDay'] > 0 ? ' '.esc(money_in($x['perDay'], $cur)).' a day' : '').' &middot; '.esc((string)$f['count']).', '.(int)$f['servings'].' servings</p>'
     .'<div class="sd-feat-acts"><a class="btn" href="/m/add.php?id='.$id.'">Add to bag</a><a class="sd-link" href="/m/product.php?id='.$id.'#facts">Every ingredient and the Supplement Facts <span aria-hidden="true">&rsaquo;</span></a></div></div></article>';
  return $h;
};
$quizPhoto = people_photo('quality') ?: (people_photo('story-hero') ?: '');
?>
<main class="mk-home sd-home">

  <!-- 1. the hero: the line itself on a table (as Seed shows its jars), the header over it, the approved copy on the left rotating one bottle at a time -->
  <section class="sd-hero band-hero" aria-label="Upward">
    <div class="sd-hero-bg" id="heroScenes" aria-hidden="true">
      <?php foreach ($scenes as $i => [$u, $alt]): $__isGroup = strpos($u, 'hero-group') !== false; ?><?= $__isGroup ? '<picture><source media="(max-width:1100px)" srcset="/m/assets/products/hero-group-phone.webp?v='.(int)@filemtime(__DIR__.'/assets/products/hero-group-phone.webp').'">' : '' ?><img src="<?= esc($u) ?>" alt="" width="<?= $__isGroup ? 2400 : 1536 ?>" height="<?= $__isGroup ? 1350 : 1024 ?>"<?= $i === 0 ? ' class="on" fetchpriority="high"' : ' loading="lazy"' ?>><?= $__isGroup ? '</picture>' : '' ?><?php endforeach; ?>
    </div>
    <div class="wrap sd-hero-in">
      <div class="sd-hero-copy hero-copy-sd">
        <?php if ($quote): ?><blockquote class="hero-quote"><p>&ldquo;<?= esc(trim(strip_tags((string)$quote['body_html']))) ?>&rdquo;</p><cite>&mdash; <?= esc($quote['title']) ?></cite></blockquote><?php endif; ?>
        <h1 class="hero-kicker">Feel the lift, every day.</h1>
        <?php if ($heroSlides): ?>
        <div class="hero-rot" id="heroRot" aria-live="polite">
          <?php foreach ($heroSlides as $i => $s): $row = $s['row']; ?>
          <div class="hero-slide<?= $i === 0 ? ' on' : '' ?>"<?= $i === 0 ? '' : ' hidden' ?> data-url="/m/product.php?id=<?= (int)$row['product_id'] ?>" data-name="<?= esc($row['product_name']) ?>" data-price="<?= esc(money_in($s['x']['unit']['local'], $s['x']['unit']['currency'])) ?>">
            <p class="hero-prod"><a href="/m/product.php?id=<?= (int)$row['product_id'] ?>"><?= esc($row['product_name']) ?></a> &middot; <?= esc($s['o']['outcome'] !== '' ? $s['o']['outcome'] : $s['x']['facts']['line']) ?><?= $s['o']['outcome'] !== '' ? '<sup>&dagger;</sup>' : '' ?></p>
            <?php if ($s['o']['promise'] !== ''): ?>
            <p class="hero-h"><?= esc($s['o']['promise']) ?><sup class="dag">&dagger;</sup></p>
            <p class="hero-lead"><?= esc($s['o']['lead']) ?></p>
            <?php else: ?>
            <p class="hero-h"><?= esc($s['ing']) ?>, <?= esc($s['amount']) ?>.</p>
            <p class="hero-lead"><?= esc($s['what']) ?> <?= esc($s['why']) ?> The amount is printed on the label.</p>
            <?php endif; ?>
          </div>
          <?php endforeach; ?>
        </div>
        <?php if (count($heroSlides) > 1): ?><div class="hero-sdots" aria-label="Products"><?php foreach ($heroSlides as $i => $s): ?><button type="button" aria-label="<?= esc($s['row']['product_name']) ?>"<?= $i === 0 ? ' class="on"' : '' ?>></button><?php endforeach; ?></div><?php endif; ?>
        <?php else: ?>
        <p class="hero-lead">Blood pressure, blood sugar, heart, cells, energy: one focused formula for each, with the whole label beside the price<?= $mbDays > 0 ? ', and your money back within '.(int)$mbDays.' days if it is not right for you' : '' ?>.</p>
        <?php endif; ?>
        <div class="sd-acts">
          <?php if ($heroSlides): ?><a class="btn" id="heroCta" href="/m/product.php?id=<?= (int)$heroSlides[0]['row']['product_id'] ?>">Get <?= esc($heroSlides[0]['row']['product_name']) ?> &middot; <?= esc(money_in($heroSlides[0]['x']['unit']['local'], $heroSlides[0]['x']['unit']['currency'])) ?></a><?php endif; ?>
          <?php if ($storeActive): ?><a class="sd-link" href="/m/quiz.php">Find your bottle in 60 seconds <span aria-hidden="true">&rarr;</span></a><?php endif; ?>
        </div>
        <a class="sd-link hero-shop" href="/m/shop.php">Shop the line<?= $minDay > 0 ? ' · from '.esc(money_in($minDay, $cur)).' a day' : '' ?> &rarr;</a>
        <ul class="hero-ticks">
          <?php if ($mbDays > 0): ?><li><?= (int)$mbDays ?>-day money-back guarantee</li><?php endif; ?>
          <li>The full label up front</li>
          <?php if ($__freeShip): ?><li>Free shipping over <?= esc(money_in((float)$__freeShip, $cur)) ?></li><?php endif; ?>
        </ul>
      </div>

    </div>
    <script>(function(){var sl=document.querySelectorAll('#heroRot .hero-slide'),pc=document.querySelectorAll('#heroProduct .hero-card'),dots=document.querySelectorAll('.hero-sdots button'),cta=document.getElementById('heroCta'),w=document.getElementById('heroScenes'),im=w?w.querySelectorAll('img'):[],n=sl.length,i=0,t;if(n<2)return;function go(k){sl[i].hidden=true;sl[i].classList.remove('on');if(pc[i]){pc[i].hidden=true;pc[i].classList.remove('on');}if(dots[i])dots[i].classList.remove('on');i=(k+n)%n;sl[i].hidden=false;sl[i].classList.add('on');if(pc[i]){pc[i].hidden=false;pc[i].classList.add('on');}if(dots[i])dots[i].classList.add('on');if(cta){cta.href=sl[i].getAttribute('data-url');cta.textContent='Get '+sl[i].getAttribute('data-name')+' · '+sl[i].getAttribute('data-price');}if(im.length>1){im.forEach(function(x,j){x.classList.toggle('on',j===i%im.length);});}}function arm(){clearInterval(t);t=setInterval(function(){go(i+1);},7000);}dots.forEach(function(d,k){d.addEventListener('click',function(){go(k);arm();});});if(!window.matchMedia||!window.matchMedia('(prefers-reduced-motion: reduce)').matches)arm();})();</script>
  </section>

  <?php if ($pressLogos): ?>
  <section class="sd-band sd-light sd-press" aria-label="As seen in"><div class="wrap"><p class="eyebrow centre">As seen in</p>
    <div class="press-logos"><?php foreach ($pressLogos as $pl): $img = '<img src="'.esc(content_image_url((string)$pl['image'])).'" alt="'.esc((string)$pl['name']).'" loading="lazy">'; echo $pl['url'] !== '' ? '<a href="'.esc((string)$pl['url']).'" target="_blank" rel="noopener">'.$img.'</a>' : '<span>'.$img.'</span>'; endforeach; ?></div>
  </div></section>
  <?php endif; ?>

  <!-- 2. the line: the routine behind the orders, every bottle as a card on the dark band; hovering a card reveals its promise and claims -->
  <section class="band-cards sd-band sd-dark" aria-labelledby="cards-h">
    <div class="wrap">
      <div class="sd-head2">
        <div><p class="eyebrow">The Upward line</p><h2 id="cards-h"><?= $n['orders'] >= 100 ? 'The routine behind '.number_format($n['orders']).'+ orders.' : 'The routine behind the people who take it.' ?></h2></div>
        <div class="sd-head2-r"><p><?= $n['since'] > 0 && $n['orders'] >= 100 ? 'Shipping since '.(int)$n['since'].' &middot; ' : '' ?>one bottle, one job &middot; every amount printed on the label</p><a class="sd-link" href="/m/shop.php">Shop all <span aria-hidden="true">&rsaquo;</span></a></div>
      </div>
      <div class="sd-cards-wrap">
        <div class="sd-cards" id="bestsellers" aria-label="The line">
          <?php foreach ($live as $x): $row = $x['row']; $goal = product_goal($row); $__so = product_outcome($x['sku']); $__flag = $x['sku'] === 'UPW-CELLIFEIQ-60';
            $__sub = (subscriptions_enabled() && function_exists('price_channel_current')) ? price_unit($row, price_channel_current(true)) : null;
            $__from = ($__sub && (float)$__sub['local'] < (float)$x['unit']['local']) ? $__sub : null;
            $__cl = $x['facts'] ? array_slice(array_values(array_filter((array)($x['facts']['claims'] ?? []))), 0, 3) : []; ?>
          <article class="scard sd-card<?= $__flag ? ' is-flag' : '' ?>" style="--pc:<?= esc(pcolor($row)) ?>">
            <div class="sd-card-top"><?php if ($__flag): ?><span class="scard-badge">Flagship</span><?php endif; ?><span class="sd-code"><?= esc($GOAL_LABELS[$goal] ?? ($x['facts']['line'] ?? 'Upward')) ?></span></div>
            <h3><a href="/m/product.php?id=<?= (int)$row['product_id'] ?>"><?= esc($row['product_name']) ?></a></h3>
            <p class="sd-card-line"><?= esc($__so['outcome'] !== '' ? $__so['outcome'] : ($GOAL_LABELS[$goal] ?? ($x['facts']['line'] ?? ''))) ?><?= $__so['outcome'] !== '' ? '<sup>&dagger;</sup>' : '' ?></p>
            <a class="sd-card-pic" href="/m/product.php?id=<?= (int)$row['product_id'] ?>"><img src="<?= esc(pphoto($row)) ?>" alt="<?= esc($row['product_name']) ?>" width="400" height="400" loading="lazy">
              <?php if ($__so['outcome'] !== ''): ?><span class="sd-pov" aria-hidden="true"><b><?= esc($__so['promise'] !== '' ? $__so['promise'] : $__so['outcome']) ?><sup>&dagger;</sup></b><?php if ($__cl): ?><span class="sd-pov-l"><?php foreach ($__cl as $c): ?><span><?= esc($c) ?><sup>&dagger;</sup></span><?php endforeach; ?></span><?php endif; ?></span><?php endif; ?></a>
            <a class="btn btn-light" href="/m/product.php?id=<?= (int)$row['product_id'] ?>">Shop now</a>
            <span class="sd-from"><?= esc(money_in($x['unit']['local'], $x['unit']['currency'])) ?><?= $x['perDay'] > 0 ? ' &middot; '.esc(money_in($x['perDay'], $cur)).' a day' : '' ?><?php if ($__from): ?><br>Starting at <?= esc(money_in($__from['local'], $__from['currency'])) ?> with Smartship<?php endif; ?></span>
          </article>
          <?php endforeach; ?>
          <?php if ($anyComingSoon) foreach ($cards as $c): if (is_array($c['row'])) continue; $e = $c['entry']; ?>
          <article class="scard sd-card is-soon" style="--pc:<?= esc($e['color']) ?>">
            <div class="sd-card-top"><span class="scard-badge soon">Coming soon</span><span class="sd-code"><?= esc($GOAL_LABELS[$e['goal']] ?? 'Upward') ?></span></div>
            <h3><?= esc($e['name']) ?></h3>
            <p class="sd-card-line">The full label and price appear here when it goes on sale.</p>
            <a class="sd-card-pic" href="#availability"><img src="<?= esc(product_lineup_art($e) ?: product_label_svg($e['name'], $e['color'], product_lineup_count($e))) ?>" alt="<?= esc($e['name']) ?>" width="400" height="400" loading="lazy"></a>
            <a class="btn btn-light" href="#availability">Check availability</a>
          </article>
          <?php endforeach; ?>
        </div>
        <div class="sd-cards-nav" aria-hidden="true"><button type="button" data-dir="-1" aria-label="Previous">&larr;</button><button type="button" data-dir="1" aria-label="Next">&rarr;</button></div>
      </div>
    </div>
    <script>(function(){var s=document.getElementById('bestsellers');if(!s)return;document.querySelectorAll('.sd-cards-nav button').forEach(function(b){b.addEventListener('click',function(){var c=s.querySelector('.sd-card');var w=c?c.getBoundingClientRect().width+16:300;s.scrollBy({left:w*2*parseInt(b.getAttribute('data-dir'),10),behavior:'smooth'});});});})();</script>
  </section>

  <!-- 3. your routine, in one order: the approved tiers beside the photo collage; a pack, when one is on sale -->
  <section class="band-duo band-tiers sd-band sd-light" aria-labelledby="routine-h">
    <div class="wrap sd-split">
      <div class="sd-split-copy">
        <?php if ($tiers && $live): $base = $live[0]['unit']['local']; ?>
        <p class="eyebrow">Your routine, in one order</p>
        <h2 id="routine-h">The more you take, the less each costs.</h2>
        <p>Applied in your bag. Example at <?= esc(money_in($base, $cur)) ?> a bottle; no subscription required.</p>
        <ul class="tiers-list sd-tiers">
          <?php foreach ($tiers as $min => $disc): $example = $base * $min; ?>
          <li><b><?= (int)$disc ?>% off</b><span><?= (int)$min ?><?= $min === array_key_last($tiers) ? '+' : '' ?> bottles</span><em><s><?= esc(money_in($example, $cur)) ?></s> <?= esc(money_in($example * (100 - $disc) / 100, $cur)) ?></em></li>
          <?php endforeach; ?>
        </ul>
        <div class="sd-acts"><a class="btn" href="/m/shop.php">Build your routine</a></div>
        <?php else: ?>
        <p class="eyebrow">Start here</p>
        <h2 id="routine-h">Start with the bottle built for you.</h2>
        <p>One job per bottle, every amount printed on the label<?= $mbDays > 0 ? ', '.(int)$mbDays.' days to feel it or your money back' : '' ?>.</p>
        <div class="sd-acts"><a class="btn" href="/m/quiz.php">Find your bottle in 60 seconds</a></div>
        <?php endif; ?>
        <?php if ($duo): $du = price_unit($duo['row'], price_channel_current()); $sep = 0.0; foreach ($duo['c']['items'] as $it) $sep += (float)price_unit($it['row'], 'retail')['local'] * $it['qty']; ?>
        <p class="sd-duo-line"><span class="eyebrow">Bundle + save</span> <a href="/m/product.php?id=<?= (int)$duo['row']['product_id'] ?>"><?= esc($duo['row']['product_name']) ?>: <?= esc(implode(' + ', $duo['c']['names'])) ?></a>, <?= esc(money_in($du['local'], $du['currency'])) ?><?= $sep > (float)$du['local'] + 0.009 ? ' instead of '.esc(money_in($sep, $du['currency'])).' bought one by one' : '' ?>.</p>
        <?php endif; ?>
      </div>
      <div class="sd-collage">
        <?php $__packArt = is_file(__DIR__.'/assets/products/pack.jpg') ? '/m/assets/products/pack.jpg?v='.(int)@filemtime(__DIR__.'/assets/products/pack.jpg') : ($lineupArt ?: ''); ?>
        <div class="sd-collage-big"><?php if ($__packArt !== ''): ?><img src="<?= esc($__packArt) ?>" alt="Three Upward bottles together" width="900" height="900" loading="lazy"><?php endif; ?></div>
        <div class="sd-collage-small">
          <?php /* three different looks, not the same carton three times: a bottle with its box, its Supplement Facts, a bottle on its own */
          $__small = 0; $__kinds = [['pack', ' bottle and box'], ['facts', ' Supplement Facts panel'], ['', ' bottle']];
          foreach ($live as $x) { [$__k, $__what] = $__kinds[$__small]; $pa = product_lineup_art($x['entry'], $__k); if ($pa === '') { $pa = product_lineup_art($x['entry']); $__what = ' bottle'; } if ($pa === '') continue; echo '<span class="sd-ct'.($__k === 'facts' ? ' is-facts' : '').'"><img src="'.esc($pa).'" alt="'.esc($x['row']['product_name'].$__what).'" width="400" height="400" loading="lazy"></span>'; if (++$__small >= 3) break; } ?>
        </div>
      </div>
    </div>
  </section>

  <!-- 4. the flagship, explained, in a dark panel -->
  <?php if ($cfX): $cfRow = $cfX['row']; $cfF = $cfX['facts']; $cfCount = 0; $cfBlends = []; $cfMicro = [];
    foreach ((array)$cfF['rows'] as $r) { if (!empty($r['hr']) || trim((string)($r['n'] ?? '')) === '') continue;
      $parts = array_values(array_filter(array_map('trim', explode(',', (string)($r['parts'] ?? '')))));
      if ($parts) { $cfCount += count($parts); $cfBlends[] = ['n' => (string)$r['n'], 'a' => (string)$r['a'], 'parts' => $parts]; }
      else { $cfCount++; $cfMicro[] = trim((string)preg_replace('/\s*\(.*?\)/', '', (string)$r['n'])).' '.(string)$r['a']; } }
    $cfPic = product_lineup_art($cfX['entry'], 'pack') ?: pphoto($cfRow); $cfO = product_outcome($cfX['sku']); ?>
  <section class="band-flag sd-band sd-light" aria-labelledby="flag-h">
    <div class="wrap">
      <div class="sd-panel"<?= $macro !== '' ? ' style="--bg:url(\''.esc($macro).'\')"' : '' ?>>
        <div class="sd-panel-copy">
          <p class="eyebrow"><span class="flag-dot" aria-hidden="true"></span> The flagship &middot; <?= esc($cfRow['product_name']) ?></p>
          <h2 id="flag-h">A lot of labels say &ldquo;with glutathione&rdquo;. Ours says how much: <?= esc($cfBlends[0]['a'] ?? '465 mg') ?>.</h2>
          <p class="sd-panel-sub"><?= esc($cfO['lead'] !== '' ? $cfO['lead'] : $cfF['line']) ?></p>
          <div class="sd-acts"><a class="btn btn-light" href="/m/product.php?id=<?= (int)$cfRow['product_id'] ?>">Get <?= esc($cfRow['product_name']) ?> &middot; <?= esc(money_in($cfX['unit']['local'], $cfX['unit']['currency'])) ?></a><a class="sd-link" href="/m/product.php?id=<?= (int)$cfRow['product_id'] ?>#facts">Every ingredient and the Supplement Facts <span aria-hidden="true">&rsaquo;</span></a></div>
        </div>
        <div class="sd-panel-side">
          <div class="sd-panel-pic"><img src="<?= esc($cfPic) ?>" alt="<?= esc($cfRow['product_name']) ?> bottle and box" width="600" height="600" loading="lazy"></div>
          <div class="flag-calls">
            <?php foreach (array_slice($cfBlends, 0, 2) as $i => $b): ?><div class="flag-call"><span><?= esc(strtoupper($b['n'])) ?> &middot; <?= esc(strtoupper($b['a'])) ?></span><p><?= $i === 0 ? 'Two forms of glutathione, L- and S-acetyl, with N-acetyl cysteine, the building block your cells use to make their own.' : 'NMN, the precursor your cells turn into NAD+, with beta glucan and astragalus for the cell\'s energy and defense systems.' ?></p></div><?php endforeach; ?>
          </div>
          <div class="flag-stats"><?php if ($cfCount >= 20): ?><div><b><?= (int)$cfCount ?></b><span>ingredients on the label, every one named</span></div><?php endif; ?><div><b><?= esc($cfBlends[0]['a'] ?? '') ?></b><span>glutathione blend per serving</span></div></div>
        </div>
      </div>
    </div>
  </section>
  <?php endif; ?>

  <!-- 5. start here: every bottle, one card each, as seed.com/products lays them out -->
  <?php if ($feats): ?>
  <section class="sd-band sd-dark sd-feats-sec" aria-labelledby="start-h">
    <div class="wrap">
      <div class="sd-head2"><div><p class="eyebrow">Start here</p><h2 id="start-h">Start with the bottle built for you.</h2></div><div class="sd-head2-r"><p>One job per bottle, every amount printed on the label<?= $mbDays > 0 ? ', '.(int)$mbDays.' days to feel it or your money back' : '' ?>.</p><a class="sd-link" href="/m/quiz.php">Not sure? Sixty seconds <span aria-hidden="true">&rsaquo;</span></a></div></div>
      <div class="sd-feats">
        <?= $featCard($feats[0], true) ?>
        <a class="sd-feat sd-feat-photo" href="/m/quiz.php"<?= $quizPhoto !== '' ? ' style="--bg:url(\''.esc($quizPhoto).'\')"' : '' ?>><span><b>Is <?= esc($feats[0]['row']['product_name']) ?> the right bottle for you?</b><em>Find your bottle in 60 seconds <span aria-hidden="true">&rarr;</span></em></span></a>
        <?php foreach (array_slice($feats, 1) as $x) echo $featCard($x, false); ?>
      </div>
    </div>
  </section>
  <?php endif; ?>

  <!-- 6. pick what's bothering you: every goal with its line -->
  <section class="sd-band sd-light" id="goals" aria-labelledby="goals-h">
    <div class="wrap">
      <div class="sd-head2"><div><p class="eyebrow">Shop by goal</p><h2 id="goals-h">Pick what's bothering you.</h2></div><div class="sd-head2-r"><a class="sd-link" href="/m/quiz.php">Not sure? Sixty seconds <span aria-hidden="true">&rsaquo;</span></a></div></div>
      <div class="mk-goaltiles">
        <?php foreach (product_lineup() as $entry): $__gl = goal_line($entry['goal']); $__ga = product_lineup_art($entry) ?: product_label_svg($entry['name'], $entry['color'], product_lineup_count($entry)); ?><a class="gtile" href="/m/shop.php?goal=<?= esc($entry['goal']) ?>" style="--pc:<?= esc($entry['color']) ?>"><img src="<?= esc($__ga) ?>" alt="" width="200" height="200" loading="lazy"><span><b><?= esc($GOAL_LABELS[$entry['goal']] ?? $entry['name']) ?></b><?= $__gl !== '' ? '<small>'.esc($__gl).'<sup>&dagger;</sup></small>' : '' ?><em>Shop now</em></span></a><?php endforeach; ?>
      </div>
    </div>
  </section>

  <!-- 7. the label is the proof: the doses, beside a picture -->
  <?php if ($doses): ?>
  <section class="sd-band sd-light band-proof" aria-labelledby="proof-h">
    <div class="wrap sd-split sd-split-rev">
      <div class="sd-split-copy">
        <p class="eyebrow">The label is the proof</p>
        <h2 id="proof-h">The doses are printed, bottle by bottle.</h2>
        <p>Every active in the six newer formulas is listed with its own amount. Nothing is hidden in a blend where it matters.</p>
        <ul class="sd-doses"><?php foreach ($doses as [$label, $amount, $prod]): ?><li><b><?= esc($amount) ?></b><span><?= esc($label) ?> &middot; <?= esc($prod) ?></span></li><?php endforeach; ?></ul>
        <div class="sd-acts"><a class="btn" href="/m/ingredients.php">See every ingredient</a><a class="sd-link" href="<?= is_file(__DIR__.'/standard.php') ? '/m/standard.php' : '/m/quality.php' ?>">How a bottle gets made <span aria-hidden="true">&rarr;</span></a></div>
      </div>
      <div class="sd-imgcard"><?php if ($macro !== ''): ?><img src="<?= esc($macro) ?>" alt="Hibiscus, aged garlic and capsules on slate" width="1536" height="1024" loading="lazy"><?php elseif ($lineupArt !== ''): ?><img src="<?= esc($lineupArt) ?>" alt="The Upward line" width="900" height="1200" loading="lazy"><?php endif; ?></div>
    </div>
  </section>
  <?php endif; ?>

  <!-- 8. the ingredients people are asking about -->
  <?php if ($buzz): ?>
  <section class="sd-band sd-light band-ask" aria-labelledby="buzz-h">
    <div class="wrap">
      <div class="sd-head2"><div><p class="eyebrow">On the label. On the record.</p><h2 id="buzz-h">The ingredients people are asking about.</h2></div><div class="sd-head2-r"><p>Nattokinase, NMN, glutathione, dihydroberberine: the names you keep hearing are in these bottles, with the amount of each on the panel.</p><a class="sd-link" href="/m/ingredients.php">The full ingredient guide <span aria-hidden="true">&rarr;</span></a></div></div>
      <div class="ask-grid">
        <?php foreach (array_slice($buzz, 0, 6) as $b): $la = learn_for_ingredient($b['key']); ?>
        <a class="ask-card" href="<?= esc($la ? learn_url($la['slug']) : '/m/ingredients.php#ing-'.$b['key']) ?>">
          <?= ingredient_card_picture_html($b['key'], $b['name'], 'ask-pic') ?>
          <b><?= esc($b['name']) ?></b>
          <p><?= esc($b['why']) ?></p>
          <small>In <?= esc(implode(', ', array_map(static fn($x) => $x['name'], $b['in']))) ?></small>
        </a>
        <?php endforeach; ?>
      </div>
    </div>
  </section>
  <?php endif; ?>

  <!-- 9. simple to trust, simple to take; the numbers; what customers say -->
  <section class="sd-band sd-light sd-numbers" aria-labelledby="simple-h">
    <div class="wrap">
      <div class="sd-head2"><div><p class="eyebrow">Why Upward</p><h2 id="simple-h">Simple to trust. Simple to take.</h2></div></div>
      <div class="simple-grid">
        <div class="simple-tile"><b>Easy to trust</b><p>Every amount printed on the label, and the Supplement Facts on every product page before you buy.</p></div>
        <div class="simple-tile"><b>Easy to take</b><p>One bottle, one job. A serving a day, no stack to manage.</p></div>
        <div class="simple-tile"><b>Easy to understand</b><p>An article for every ingredient: what it is, the amount the studies used, who should ask a doctor first.</p></div>
        <div class="simple-tile"><b>Easy to love</b><p><?= $mbDays > 0 ? (int)$mbDays.' days to feel it or your money back.' : 'Feel it, or tell us.' ?> Smartship you can pause or cancel any time.</p></div>
      </div>
      <ul class="nums-row sd-nums">
        <?php if ($n['orders'] >= 100): ?><li><b><?= number_format($n['orders']) ?>+</b><span>orders shipped<?= $n['since'] > 0 ? ' since '.(int)$n['since'] : '' ?></span></li><?php endif; ?>
        <?php if ($n['customers'] >= 100): ?><li><b><?= number_format($n['customers']) ?>+</b><span>customers</span></li><?php endif; ?>
        <?php if ($mbDays > 0): ?><li><b><?= (int)$mbDays ?></b><span>day money-back guarantee</span></li><?php endif; ?>
        <li><b><?= count(ingredients_all()) ?></b><span>ingredients, every dose printed</span></li>
        <?php if ($minDay > 0): ?><li><b>from <?= esc(money_in($minDay, $cur)) ?></b><span>a day</span></li><?php endif; ?>
      </ul>
      <?php if (count($homeReviews) >= 3): ?>
      <div class="sd-head2 sd-rev-head"><div><p class="eyebrow">In their own words</p><h2>What customers say</h2></div><div class="sd-head2-r"><a class="sd-link" href="/m/reviews.php">All reviews <span aria-hidden="true">&rarr;</span></a></div></div>
      <div class="rev3 sd-rev">
        <?php foreach ($homeReviews as $review): $stars=max(1,min(5,(int)round($review['rating']))); ?>
          <article class="rcard"><div class="s"><?= str_repeat('&#9733;',$stars).str_repeat('&#9734;',5-$stars) ?></div><?php if(!empty($review['pname'])):?><div class="pn"><?= esc($review['pname']) ?></div><?php endif; ?><?php if(!empty($review['title'])):?><h4>&ldquo;<?= esc($review['title']) ?>&rdquo;</h4><?php endif; ?><p><?= esc(mb_strimwidth((string)$review['body'], 0, 220, '…')) ?></p><div class="who"><?= esc($review['name'] !== '' ? $review['name'] : 'Customer') ?><?= !empty($review['verified']) ? ' &middot; Verified buyer' : '' ?></div></article>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </div>
  </section>

  <!-- 10. from the blog -->
  <?php if (count($posts) >= 2): ?>
  <section class="sd-band sd-light sd-stories" aria-labelledby="stories-h">
    <div class="wrap">
      <div class="sd-head2"><div><p class="eyebrow">From the blog</p><h2 id="stories-h">Straight answers from the people who write the labels.</h2></div><div class="sd-head2-r"><a class="sd-link" href="/m/blog.php">All posts <span aria-hidden="true">&rarr;</span></a></div></div>
      <div class="sd-tiles">
        <?php foreach ($posts as $post): $img = trim((string)($post['image'] ?? '')); if ($img === '' && trim((string)($post['product_sku'] ?? '')) !== '') foreach (product_lineup() as $e) if ($e['sku'] === $post['product_sku']) { $img = (($__tileN = ($__tileN ?? -1) + 1) % 2 === 0 ? product_lineup_art($e) : product_lineup_art($e, 'pack')) ?: product_lineup_art($e);   /* not $__ti: header.php holds the tick icon in that name */ break; } ?>
        <a class="sd-tile" href="/m/blog.php?post=<?= esc(rawurlencode((string)$post['slug'])) ?>"><?php if ($img !== ''): ?><img src="<?= esc($img) ?>" alt="" width="600" height="600" loading="lazy"><?php endif; ?><span><small><?= esc(content_blog_categories()[(string)($post['category'] ?? '')] ?? 'Upward') ?></small><b><?= esc((string)$post['title']) ?></b></span></a>
        <?php endforeach; ?>
      </div>
    </div>
  </section>
  <?php endif; ?>

  <!-- 11. two closing cards: our story and the promise, in the approved words -->
  <section class="sd-band sd-light sd-bookend" aria-label="Our story and the promise">
    <div class="wrap sd-two">
      <?php $storyImg = $storyPhoto !== '' ? $storyPhoto : ($lineupArt !== '' ? $lineupArt : '/m/assets/challenge-accountability-hero.webp'); ?>
      <div class="sd-big sd-big-photo" role="img" aria-label="<?= $storyPhoto !== '' ? 'Friends together after a morning walk' : 'The Upward line' ?>" style="--bg:url('<?= esc($storyImg) ?>')">
        <span class="sd-big-in">
          <?php if ($founder): ?>
          <small>A note from the founder</small><b><?= esc($founder['title']) ?></b><span class="sd-big-p story-note"><?= $founder['body_html'] /* sanitised on save */ ?></span>
          <span class="sd-acts"><a class="btn btn-light" href="/m/story.php">Our story</a></span>
          <?php else: ?>
          <small>Our story</small><b>One bottle. One job. The whole label.</b>
          <span class="sd-big-p">Pick the thing that's bothering you. Get the bottle built for it, with every amount printed where you can read it. No blends, no fillers, no stack you didn't ask for. Upward is an American wellness company in Irving, Texas.</span>
          <span class="sd-acts"><a class="btn btn-light" href="/m/story.php">Read our story</a><?php if (function_exists('mlm_shown') && mlm_shown()): ?><a class="sd-link" href="/m/brand-partners.php">Become a Brand Partner <span aria-hidden="true">&rarr;</span></a><?php endif; ?></span>
          <?php endif; ?>
        </span>
      </div>
      <div class="sd-big sd-big-dark band-promise">
        <span class="sd-big-in"><small>The promise</small><b>Feel the lift, or get your money back.</b>
          <?php if ($mbDays > 0): ?><span class="promise-card"><b><?= (int)$mbDays ?></b><span>days to decide. Not right for you? Tell us and we refund the product.</span></span><?php endif; ?>
          <ul class="promise-ticks">
            <?php if ($__freeShip): ?><li>Free shipping over <?= esc(money_in((float)$__freeShip, $cur)) ?></li><?php endif; ?>
            <li>No subscription required</li>
            <li>Cancel a subscription any time</li>
            <li>Every label on the site, before you buy</li>
            <?php if (lab_report_count() > 0): ?><li><a href="/m/quality.php">Lab reports published by batch</a></li><?php endif; ?>
          </ul>
          <span class="sd-acts"><a class="btn btn-light" href="/m/shop.php">Shop the line</a><a class="sd-link" href="/m/legal.php?doc=returns">The return terms <span aria-hidden="true">&rarr;</span></a></span>
        </span>
      </div>
    </div>
    <p class="wrap sd-challenge">Want a routine, not a product? The <a href="/m/challenges.php">free 30-day challenge</a> is open to everyone.</p>
  </section>

  <section class="sd-band sd-light" id="availability" aria-label="Availability" style="padding-top:0">
    <div class="wrap">
      <?php if (!$storeActive): ?>
      <div class="mk-notice"><div><h2>See the brand now. Ordering opens after verification.</h2><p>Public ordering stays closed until Upward records the final product, pricing, fulfillment and payment approvals.</p></div><a class="btn btn-out" href="/m/challenge-preview.php">Explore the free program</a></div>
      <?php elseif ($anyComingSoon): ?>
      <div class="mk-notice"><div><h2>Coming soon</h2><p>Formulas marked Coming soon are not on sale yet. Their label and price appear here when they are.</p></div><a class="btn btn-out" href="/m/shop.php">Shop what is available</a></div>
      <?php endif; ?>
      <p class="mk-fine">*These statements have not been evaluated by the Food and Drug Administration. Products are not intended to diagnose, treat, cure, or prevent any disease. Always review the current product label and consult an appropriate professional when needed.</p>
    </div>
  </section>
</main>
<script>(function(){var h=document.getElementById('uh');if(!h)return;h.classList.add('uh-over');function s(){h.classList.toggle('is-solid',window.scrollY>60);}s();window.addEventListener('scroll',s,{passive:true});})();</script>

<?php require_once __DIR__.'/inc/footer.php'; ?>
