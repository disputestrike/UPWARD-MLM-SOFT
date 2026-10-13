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

<main class="mk-home">

  <!-- 1. the hero: a person, and one bottle at a time with its headline ingredient and the printed amount -->
  <section class="band band-hero" aria-label="Upward">
    <div class="hero-grid">
      <?php /* the scenes: m/assets/people/hero-*.webp (people with the bottles) when they exist, else the people photos we have */
        $scenes = [];
        foreach (glob(__DIR__.'/assets/people/hero-*.webp') ?: [] as $f) $scenes[] = ['/m/assets/people/'.basename($f).'?v='.(int)@filemtime($f), 'Upward in daily life'];
        if (count($scenes) < 2) foreach (['home-hero' => 'A woman in her kitchen in the morning', 'story-hero' => 'Two friends talking over coffee at a kitchen table', 'challenge' => 'A group walking together in the morning', 'partners' => 'A woman on a call at a cafe table'] as $slug => $alt) { $u = people_photo($slug); if ($u !== '') $scenes[] = [$u, $alt]; }
        if (!$scenes && $lineupArt !== '') $scenes[] = [$lineupArt, 'The Upward line'];
        /* one slide per live bottle: its headline ingredient with the printed amount, what it is in one sentence, and the label claim */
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
        } ?>
      <div class="hero-photo hero-scenes" id="heroScenes">
        <?php foreach ($scenes as $i => [$u, $alt]): ?><img src="<?= esc($u) ?>" alt="<?= esc($alt) ?>" width="1536" height="1024"<?= $i === 0 ? ' class="on" fetchpriority="high"' : ' loading="lazy"' ?>><?php endforeach; ?>
      </div>
      <div class="hero-copy">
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
        <div class="mk-acts">
          <?php if ($heroSlides): ?><a class="btn" id="heroCta" href="/m/product.php?id=<?= (int)$heroSlides[0]['row']['product_id'] ?>">Get <?= esc($heroSlides[0]['row']['product_name']) ?> &middot; <?= esc(money_in($heroSlides[0]['x']['unit']['local'], $heroSlides[0]['x']['unit']['currency'])) ?></a><?php endif; ?>
          <?php if ($storeActive): ?><a class="btn btn-out" href="/m/quiz.php">Find your bottle in 60 seconds</a><?php endif; ?>
          <a class="hero-quiz" href="/m/shop.php">Shop the line<?= $minDay > 0 ? ' · from '.esc(money_in($minDay, $cur)).' a day' : '' ?> &rarr;</a>
        </div>
        <ul class="hero-ticks">
          <?php if ($mbDays > 0): ?><li><?= (int)$mbDays ?>-day money-back guarantee</li><?php endif; ?>
          <li>The full label up front</li>
          <?php if ($__freeShip): ?><li>Free shipping over <?= esc(money_in((float)$__freeShip, $cur)) ?></li><?php endif; ?>
        </ul>
      </div>
      <?php if ($heroSlides): ?>
      <div class="hero-product" id="heroProduct" aria-label="Featured product">
        <?php foreach ($heroSlides as $i => $s): $row = $s['row']; $x = $s['x']; ?>
        <a class="hero-card<?= $i === 0 ? ' on' : '' ?>" href="/m/product.php?id=<?= (int)$row['product_id'] ?>"<?= $i === 0 ? '' : ' hidden' ?>>
          <img src="<?= esc($s['art']) ?>" alt="<?= esc($row['product_name']) ?> bottle" width="600" height="600"<?= $i === 0 ? ' fetchpriority="high"' : ' loading="lazy"' ?>>
          <span class="hero-card-txt"><b><?= esc($row['product_name']) ?></b><small><?= esc($s['o']['outcome'] !== '' ? $s['o']['outcome'] : $x['facts']['line']) ?></small><span class="hero-card-ing"><?= esc($s['ing']) ?> <b><?= esc($s['amount']) ?></b></span><em><?= esc(money_in($x['unit']['local'], $x['unit']['currency'])) ?><?= $x['perDay'] > 0 ? ' · '.esc(money_in($x['perDay'], $cur)).' a day' : '' ?></em></span>
        </a>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </div>
    <script>(function(){var sl=document.querySelectorAll('#heroRot .hero-slide'),pc=document.querySelectorAll('#heroProduct .hero-card'),dots=document.querySelectorAll('.hero-sdots button'),cta=document.getElementById('heroCta'),w=document.getElementById('heroScenes'),im=w?w.querySelectorAll('img'):[],n=sl.length,i=0,t;if(n<2)return;function set(k,on){if(sl[k]){sl[k].hidden=!on;sl[k].classList.toggle('on',on);}if(pc[k]){pc[k].hidden=!on;pc[k].classList.toggle('on',on);}if(dots[k])dots[k].classList.toggle('on',on);if(im.length>1)im[k%im.length].classList.toggle('on',on);}function go(k){set(i,false);i=(k+n)%n;set(i,true);if(cta){cta.href=sl[i].getAttribute('data-url');cta.textContent='Get '+sl[i].getAttribute('data-name')+' \u00b7 '+sl[i].getAttribute('data-price');}}function arm(){clearInterval(t);if(!matchMedia('(prefers-reduced-motion: reduce)').matches)t=setInterval(function(){go(i+1);},6000);}dots.forEach(function(b,k){b.addEventListener('click',function(){go(k);arm();});});var sec=document.querySelector('.band-hero');sec.addEventListener('mouseenter',function(){clearInterval(t);});sec.addEventListener('mouseleave',arm);arm();})();</script>
  </section>

  <!-- 1b. as seen in: the logos the owner uploads in Admin > Press logos; nothing until there is one -->
  <?php $pressLogos = function_exists('content_press_logos_active') ? content_press_logos_active() : []; if ($pressLogos): ?>
  <section class="band band-white band-press" aria-label="As seen in">
    <div class="wrap"><p class="eyebrow centre">As seen in</p>
      <div class="press-logos"><?php foreach ($pressLogos as $pl): $img = '<img src="'.esc(content_image_url((string)$pl['image'])).'" alt="'.esc((string)$pl['name']).'" loading="lazy">'; echo $pl['url'] !== '' ? '<a href="'.esc((string)$pl['url']).'" target="_blank" rel="noopener">'.$img.'</a>' : '<span>'.$img.'</span>'; endforeach; ?></div>
    </div>
  </section>
  <?php endif; ?>

  <!-- 2. the dark strip: the people behind it, and the nine bottles -->
  <section class="band band-dark band-strip" aria-labelledby="strip-h">
    <div class="wrap">
      <h2 id="strip-h"><?= $n['orders'] >= 100 ? 'The routine behind '.number_format($n['orders']).'+ orders.' : 'The routine behind the people who take it.' ?></h2>
      <p class="band-sub"><?= $n['since'] > 0 && $n['orders'] >= 100 ? 'Shipping since '.(int)$n['since'].' &middot; ' : '' ?>one bottle, one job &middot; every amount printed on the label</p>
    </div>
    <div class="strip-wrap">
    <div class="strip-nav" aria-hidden="true"><button type="button" data-dir="-1" aria-label="Previous">&larr;</button><button type="button" data-dir="1" aria-label="Next">&rarr;</button></div>
    <div class="strip-scroll" id="bestsellers" aria-label="The line">
      <?php foreach ($live as $x): $row = $x['row']; $goal = product_goal($row); $ph = pphoto($row); ?>
      <a class="strip-card" href="/m/product.php?id=<?= (int)$row['product_id'] ?>">
        <img src="<?= esc($ph) ?>" alt="<?= esc($row['product_name']) ?>" width="400" height="400" loading="lazy">
        <b><?= esc($row['product_name']) ?></b>
        <?php $__so = product_outcome($x['sku']); ?><span><?= esc($__so['outcome'] !== '' ? $__so['outcome'] : ($GOAL_LABELS[$goal] ?? ($x['facts']['line'] ?? ''))) ?><?= $__so['outcome'] !== '' ? '<sup>&dagger;</sup>' : '' ?></span>
        <em><?= esc(money_in($x['unit']['local'], $x['unit']['currency'])) ?><?= $x['perDay'] > 0 ? ' · '.esc(money_in($x['perDay'], $cur)).' a day' : '' ?></em>
      </a>
      <?php endforeach; ?>
      <?php if ($anyComingSoon) foreach ($cards as $c): if (is_array($c['row'])) continue; $e = $c['entry']; ?>
      <a class="strip-card is-soon" href="#availability"><img src="<?= esc(product_lineup_art($e) ?: product_label_svg($e['name'], $e['color'], product_lineup_count($e))) ?>" alt="<?= esc($e['name']) ?>" width="400" height="400" loading="lazy"><b><?= esc($e['name']) ?></b><span><?= esc($GOAL_LABELS[$e['goal']] ?? '') ?></span><em>Coming soon</em></a>
      <?php endforeach; ?>
    </div>
    </div>
    <script>(function(){var s=document.getElementById('bestsellers');document.querySelectorAll('.strip-nav button').forEach(function(b){b.addEventListener('click',function(){var c=s.querySelector('.strip-card');var w=c?c.getBoundingClientRect().width+20:300;s.scrollBy({left:w*2*parseInt(b.getAttribute('data-dir'),10),behavior:'smooth'});});});})();</script>
  </section>

  <!-- 3. start here: three bottles, each with its label claims -->
  <?php if (count($featured) >= 3): ?>
  <section class="band band-sandgrad" aria-labelledby="start-h">
    <div class="wrap">
      <div class="band-head"><p class="eyebrow">Start here</p><h2 id="start-h">Start with the bottle built for you.</h2><p class="band-sub">One job per bottle, every amount printed on the label<?= $mbDays > 0 ? ', '.(int)$mbDays.' days to feel it or your money back' : '' ?>.</p></div>
      <div class="feat-grid">
        <?php foreach ($featured as $x): $row = $x['row']; $f = $x['facts']; ?>
        <article class="feat-card">
          <a class="feat-pic" href="/m/product.php?id=<?= (int)$row['product_id'] ?>"><img src="<?= esc(pphoto($row)) ?>" alt="<?= esc($row['product_name']) ?>" width="600" height="600" loading="lazy"></a>
          <?php $__fo = product_outcome($x['sku']); ?>
          <p class="eyebrow"><?= esc($__fo['outcome'] !== '' ? $__fo['outcome'] : $f['line']) ?><?= $__fo['outcome'] !== '' ? '<sup>&dagger;</sup>' : '' ?></p>
          <h3><a href="/m/product.php?id=<?= (int)$row['product_id'] ?>"><?= esc($row['product_name']) ?></a></h3>
          <p class="feat-price"><b><?= esc(money_in($x['unit']['local'], $x['unit']['currency'])) ?></b><?= $x['perDay'] > 0 ? ' <span>'.esc(money_in($x['perDay'], $cur)).' a day</span>' : '' ?></p>
          <ul class="feat-ticks">
            <?php foreach (array_slice($f['claims'], 0, 3) as $cl): ?><li><?= esc($cl) ?><sup>†</sup></li><?php endforeach; ?>
            <li><?= esc($f['count']) ?>, <?= (int)$f['servings'] ?> servings</li>
          </ul>
          <a class="btn" href="/m/add.php?id=<?= (int)$row['product_id'] ?>">Add to bag</a>
          <a class="feat-more" href="/m/product.php?id=<?= (int)$row['product_id'] ?>#facts">Every ingredient and the Supplement Facts <span aria-hidden="true">&rsaquo;</span></a>
        </article>
        <?php endforeach; ?>
      </div>
    </div>
  </section>
  <?php endif; ?>

  <!-- 3b. simple to trust, simple to take -->
  <section class="band band-white band-simple" aria-labelledby="simple-h">
    <div class="wrap">
      <div class="band-head"><p class="eyebrow">Why Upward</p><h2 id="simple-h">Simple to trust. Simple to take.</h2></div>
      <div class="simple-grid">
        <div class="simple-tile"><b>Easy to trust</b><p>Every amount printed on the label, and the Supplement Facts on every product page before you buy.</p></div>
        <div class="simple-tile"><b>Easy to take</b><p>One bottle, one job. A serving a day, no stack to manage.</p></div>
        <div class="simple-tile"><b>Easy to understand</b><p>An article for every ingredient: what it is, the amount the studies used, who should ask a doctor first.</p></div>
        <div class="simple-tile"><b>Easy to love</b><p><?= $mbDays > 0 ? (int)$mbDays.' days to feel it or your money back.' : 'Feel it, or tell us.' ?> Smartship you can pause or cancel any time.</p></div>
      </div>
    </div>
  </section>

  <!-- 4. the numbers -->
  <section class="band band-white band-nums" aria-label="Upward in numbers">
    <div class="wrap"><ul class="nums-row">
      <?php if ($n['orders'] >= 100): ?><li><b><?= number_format($n['orders']) ?>+</b><span>orders shipped<?= $n['since'] > 0 ? ' since '.(int)$n['since'] : '' ?></span></li><?php endif; ?>
      <?php if ($n['customers'] >= 100): ?><li><b><?= number_format($n['customers']) ?>+</b><span>customers</span></li><?php endif; ?>
      <?php if ($mbDays > 0): ?><li><b><?= (int)$mbDays ?></b><span>day money-back guarantee</span></li><?php endif; ?>
      <li><b><?= count(array_filter(ingredients_all(), static fn($e) => true)) ?></b><span>ingredients, every dose printed</span></li>
      <?php if ($minDay > 0): ?><li><b>from <?= esc(money_in($minDay, $cur)) ?></b><span>a day</span></li><?php endif; ?>
    </ul></div>
  </section>

  <!-- 5. one bottle at a time: the spotlight -->
  <?php $spot = array_values(array_filter($live, static fn($x) => $x['facts'] !== null)); if ($spot): ?>
  <section class="band band-spot" aria-labelledby="spot-h">
    <div class="spot" id="spot">
      <?php foreach ($spot as $i => $x): $row = $x['row']; $f = $x['facts']; $pic = product_lineup_art($x['entry'], 'pack') ?: pphoto($row); $hl = product_highlights($x['sku'], 1); $hlA = $hl ? ingredient_amount_in($x['sku'], $hl[0]['key']) : ''; ?>
      <article class="spot-slide<?= $i === 0 ? ' on' : '' ?>"<?= $i === 0 ? '' : ' hidden' ?>>
        <div class="spot-pic"><img src="<?= esc($pic) ?>" alt="<?= esc($row['product_name']) ?> bottle and box" width="900" height="900"<?= $i === 0 ? '' : ' loading="lazy"' ?>></div>
        <div class="spot-copy">
          <p class="eyebrow"><?= esc($f['line']) ?></p>
          <h2<?= $i === 0 ? ' id="spot-h"' : '' ?>><?= esc($row['product_name']) ?></h2>
          <p class="spot-with"><?= esc($f['with']) ?>.</p>
          <ul class="spot-claims"><?php foreach (array_slice($f['claims'], 0, 3) as $c): ?><li><?= esc($c) ?><sup>†</sup></li><?php endforeach; ?></ul>
          <?php if ($hl): ?><div class="spot-ing"><?= ingredient_icon_html($hl[0]['key'], $hl[0]['name'], 48) ?><div><b><?= esc($hl[0]['name']) ?><?= $hlA !== '' ? ' · '.esc($hlA).' per serving' : '' ?></b><span><?= esc($hl[0]['why']) ?></span></div></div><?php endif; ?>
          <p class="spot-price"><b><?= esc(money_in($x['unit']['local'], $x['unit']['currency'])) ?></b><?= $x['perDay'] > 0 ? '<span>'.esc(money_in($x['perDay'], $cur)).' a day &middot; '.esc($f['count']).', '.(int)$f['servings'].' servings</span>' : '' ?></p>
          <div class="mk-acts"><a class="btn btn-gold" href="/m/add.php?id=<?= (int)$row['product_id'] ?>">Add to bag</a><a class="btn btn-ghost" href="/m/product.php?id=<?= (int)$row['product_id'] ?>#facts">Every ingredient and the Supplement Facts</a></div>
        </div>
      </article>
      <?php endforeach; ?>
      <div class="spot-nav">
        <button type="button" class="spot-arrow" data-dir="-1" aria-label="Previous product">&larr;</button>
        <div class="spot-dots" aria-label="Products"><?php foreach ($spot as $i => $x): ?><button type="button"<?= $i === 0 ? ' class="on"' : '' ?>><?= esc($x['row']['product_name']) ?></button><?php endforeach; ?></div>
        <button type="button" class="spot-arrow" data-dir="1" aria-label="Next product">&rarr;</button>
      </div>
    </div>
    <script>(function(){var w=document.getElementById('spot');if(!w)return;var sl=w.querySelectorAll('.spot-slide'),d=w.querySelectorAll('.spot-dots button'),i=0,t;function go(n){sl[i].hidden=true;sl[i].classList.remove('on');d[i].classList.remove('on');i=(n+sl.length)%sl.length;sl[i].hidden=false;sl[i].classList.add('on');d[i].classList.add('on');var r=d[i].parentNode;r.scrollTo({left:d[i].offsetLeft-r.clientWidth/2+d[i].offsetWidth/2,behavior:'smooth'});}function arm(){clearInterval(t);if(!matchMedia('(prefers-reduced-motion: reduce)').matches)t=setInterval(function(){go(i+1);},7000);}w.querySelectorAll('.spot-arrow').forEach(function(b){b.addEventListener('click',function(){go(i+parseInt(b.getAttribute('data-dir'),10));arm();});});d.forEach(function(b,k){b.addEventListener('click',function(){go(k);arm();});});w.addEventListener('mouseenter',function(){clearInterval(t);});w.addEventListener('mouseleave',arm);w.addEventListener('focusin',function(){clearInterval(t);});arm();})();</script>
  </section>
  <?php endif; ?>

  <!-- 5b. the routine: what the tiers do to the price -->
  <?php if ($tiers && $live): $base = $live[0]['unit']['local']; ?>
  <section class="band band-cream band-tiers" aria-labelledby="routine-h">
    <div class="wrap tiers-row">
      <div class="tiers-head"><p class="eyebrow">Your routine, in one order</p><h2 id="routine-h">The more you take, the less each costs.</h2><p class="band-sub">Applied in your bag. Example at <?= esc(money_in($base, $cur)) ?> a bottle; no subscription required.</p></div>
      <ul class="tiers-list">
        <?php foreach ($tiers as $min => $disc): $example = $base * $min; ?>
        <li><b><?= (int)$disc ?>% off</b><span><?= (int)$min ?><?= $min === array_key_last($tiers) ? '+' : '' ?> bottles</span><em><s><?= esc(money_in($example, $cur)) ?></s> <?= esc(money_in($example * (100 - $disc) / 100, $cur)) ?></em></li>
        <?php endforeach; ?>
      </ul>
      <a class="btn" href="/m/shop.php">Build your routine</a>
    </div>
  </section>
  <?php endif; ?>

  <!-- 6. shop by goal, and the whole line -->
  <section class="band band-white" id="goals" aria-labelledby="goals-h">
    <div class="wrap">
      <div class="mk-sec-head"><h2 id="goals-h">Pick what's bothering you.</h2><a href="/m/quiz.php">Not sure? Sixty seconds <span aria-hidden="true">&rsaquo;</span></a></div>
      <div class="mk-goalchips mk-goalchips-lines">
        <?php foreach (product_lineup() as $entry): $__gl = goal_line($entry['goal']); ?><a href="/m/shop.php?goal=<?= esc($entry['goal']) ?>" style="--pc:<?= esc($entry['color']) ?>"><i aria-hidden="true"></i><span><b><?= esc($GOAL_LABELS[$entry['goal']] ?? $entry['name']) ?></b><?= $__gl !== '' ? '<small>'.esc($__gl).'<sup>&dagger;</sup></small>' : '' ?></span></a><?php endforeach; ?>
      </div>
      <div class="mk-sec-head" style="margin-top:40px"><h2 id="line-h">The Upward line</h2><a href="/m/shop.php">Shop all <span aria-hidden="true">&rsaquo;</span></a></div>
      <div class="mk-grid">
        <?php foreach ($cards as $card):
          $entry = $card['entry']; $liveProduct = $card['row'];
          $available = $storeActive && is_array($liveProduct);
          if ($available) { pcard($liveProduct); continue; }
          $productName = $liveProduct ? (string)$liveProduct['product_name'] : (string)$entry['name'];
          $goal = $liveProduct ? product_goal($liveProduct) : $entry['goal'];
          $image = $liveProduct ? pphoto($liveProduct) : (product_lineup_art($entry) ?: product_label_svg($entry['name'], $entry['color'], product_lineup_count($entry))); ?>
        <div class="pcard is-soon">
          <a class="pic cover" href="#availability"><img<?= strncmp($image, 'data:', 5) !== 0 ? ' class="ph"' : '' ?> src="<?= esc($image) ?>" alt="<?= esc($productName) ?>" width="800" height="800"><span class="pbadge soon">Coming soon</span></a>
          <div class="pb"><a class="pname" href="#availability"><h3><?= esc($productName.(isset($GOAL_LABELS[$goal]) ? ', '.$GOAL_LABELS[$goal] : '')) ?></h3></a>
            <div class="pmeta">The full label and price appear here when it goes on sale.</div>
            <a class="btn btn-out add" href="#availability">Check availability</a></div>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <!-- 7. the label is the proof: four doses, full-bleed over the macro -->
  <?php if ($doses): ?>
  <section class="band band-gold<?= $texture !== '' ? ' has-texture' : '' ?>"<?= $texture !== '' ? ' style="--tex:url(\''.esc($texture).'\')"' : '' ?> aria-labelledby="proof-h">
    <div class="wrap">
      <div class="band-head centre"><p class="eyebrow">The label is the proof</p><h2 id="proof-h">The doses are printed, bottle by bottle.</h2><p class="band-sub">Every active in the six newer formulas is listed with its own amount. Nothing is hidden in a blend where it matters.</p></div>
      <div class="dose-pages" id="dosePages">
        <?php foreach ($dosePages as $pi => $page): ?>
        <div class="dose-grid<?= $pi === 0 ? ' on' : '' ?>"<?= $pi === 0 ? '' : ' hidden' ?>>
          <?php foreach ($page as [$label, $amount, $prod]): ?>
          <div class="dose-card"><em><?= esc($prod) ?></em><b><?= esc($amount) ?></b><span><?= esc($label) ?></span><small>per serving</small></div>
          <?php endforeach; ?>
        </div>
        <?php endforeach; ?>
        <?php if (count($dosePages) > 1): ?><div class="dose-dots"><?php foreach ($dosePages as $pi => $page): ?><button type="button" aria-label="Doses, page <?= $pi + 1 ?>"<?= $pi === 0 ? ' class="on"' : '' ?>></button><?php endforeach; ?></div><?php endif; ?>
      </div>
      <script>(function(){var w=document.getElementById('dosePages');if(!w)return;var pg=w.querySelectorAll('.dose-grid'),d=w.querySelectorAll('.dose-dots button'),i=0,t;if(pg.length<2)return;function go(n){pg[i].hidden=true;pg[i].classList.remove('on');d[i].classList.remove('on');i=(n+pg.length)%pg.length;pg[i].hidden=false;pg[i].classList.add('on');d[i].classList.add('on');}function arm(){clearInterval(t);if(!matchMedia('(prefers-reduced-motion: reduce)').matches)t=setInterval(function(){go(i+1);},6000);}d.forEach(function(b,k){b.addEventListener('click',function(){go(k);arm();});});w.addEventListener('mouseenter',function(){clearInterval(t);});w.addEventListener('mouseleave',arm);arm();})();</script>
      <div class="band-cta"><a class="btn btn-wt" href="/m/ingredients.php">See every ingredient</a></div>
    </div>
  </section>
  <?php endif; ?>

  <!-- 8. the ingredients people are asking about -->
  <?php if ($buzz): ?>
  <section class="band band-creamgrad" aria-labelledby="buzz-h">
    <div class="wrap">
      <div class="band-head centre"><p class="eyebrow">On the label. On the record.</p><h2 id="buzz-h">The ingredients people are asking about.</h2><p class="band-sub">Nattokinase, NMN, glutathione, dihydroberberine: the names you keep hearing are in these bottles, with the amount of each on the panel.</p></div>
      <div class="ask-grid">
        <?php foreach (array_slice($buzz, 0, 6) as $b): ?>
        <?php $la = learn_for_ingredient($b['key']); ?>
        <a class="ask-card" href="<?= esc($la ? learn_url($la['slug']) : '/m/ingredients.php#ing-'.$b['key']) ?>">
          <?= ingredient_card_picture_html($b['key'], $b['name'], 'ask-pic') ?>
          <b><?= esc($b['name']) ?></b>
          <p><?= esc($b['why']) ?></p>
          <small>In <?= esc(implode(', ', array_map(static fn($x) => $x['name'], $b['in']))) ?></small>
        </a>
        <?php endforeach; ?>
      </div>
      <div class="band-cta"><a class="btn" href="/m/ingredients.php">The full ingredient guide</a></div>
    </div>
  </section>
  <?php endif; ?>

  <!-- 9. in their own words (only when there are words) -->
  <?php if (count($homeReviews) >= 3): ?>
  <section class="band band-white" aria-labelledby="rev-h">
    <div class="wrap">
      <div class="band-head centre"><p class="eyebrow">In their own words</p><h2 id="rev-h">What customers say</h2></div>
      <div class="rev3">
        <?php foreach ($homeReviews as $review): $stars=max(1,min(5,(int)round($review['rating']))); ?>
          <article class="rcard"><div class="s"><?= str_repeat('&#9733;',$stars).str_repeat('&#9734;',5-$stars) ?></div><?php if(!empty($review['pname'])):?><div class="pn"><?= esc($review['pname']) ?></div><?php endif; ?><?php if(!empty($review['title'])):?><h4>&ldquo;<?= esc($review['title']) ?>&rdquo;</h4><?php endif; ?><p><?= esc(mb_strimwidth((string)$review['body'],0,180,'&hellip;')) ?></p><div class="by"><b><?= esc($review['name'] ?: 'Verified customer') ?></b><?= !empty($review['verified']) ? 'Verified buyer' : 'Customer' ?></div></article>
        <?php endforeach; ?>
      </div>
      <div class="band-cta"><a class="btn btn-out" href="/m/reviews.php">All reviews</a></div>
    </div>
  </section>
  <?php endif; ?>

  <!-- 10. a note from the founder, or our story until it is written -->
  <section class="band band-dark band-story<?= $texture !== '' ? ' has-texture' : '' ?>"<?= $texture !== '' ? ' style="--tex:url(\''.esc($texture).'\')"' : '' ?> aria-labelledby="story-h">
    <div class="wrap"><div class="mk-story">
      <?php $storyImg = $storyPhoto !== '' ? $storyPhoto : ($lineupArt !== '' ? $lineupArt : '/m/assets/challenge-accountability-hero.webp'); ?>
      <img src="<?= esc($storyImg) ?>" alt="<?= $storyPhoto !== '' ? 'Friends together after a morning walk' : 'The Upward line' ?>" width="1200" height="800" loading="lazy">
      <div>
        <?php if ($founder): ?>
        <p class="eyebrow">A note from the founder</p>
        <h2 id="story-h"><?= esc($founder['title']) ?></h2>
        <div class="story-note"><?= $founder['body_html'] /* sanitised on save */ ?></div>
        <div class="mk-acts"><a class="btn btn-gold" href="/m/story.php">Our story</a></div>
        <?php else: ?>
        <p class="eyebrow">Our story</p>
        <h2 id="story-h">One bottle. One job. The whole label.</h2>
        <p>Pick the thing that's bothering you. Get the bottle built for it, with every amount printed where you can read it. No blends, no fillers, no stack you didn't ask for. Upward is an American wellness company in Irving, Texas.</p>
        <div class="mk-acts"><a class="btn btn-gold" href="/m/story.php">Read our story</a><a class="btn btn-ghost" href="/m/brand-partners.php">Become a Brand Partner</a></div>
        <?php endif; ?>
        <small>Want a routine, not a product? The <a href="/m/challenges.php">free 30-day challenge</a> is open to everyone.</small>
      </div>
    </div></div>
  </section>

  <!-- 11. the promise -->
  <section class="band band-cream band-promise" aria-labelledby="promise-h">
    <div class="wrap">
      <div class="band-head centre"><p class="eyebrow">The promise</p><h2 id="promise-h">Feel the lift, or get your money back.</h2></div>
      <?php if ($mbDays > 0): ?><div class="promise-card"><b><?= (int)$mbDays ?></b><span>days to decide. Not right for you? Tell us and we refund the product.</span></div><?php endif; ?>
      <ul class="promise-ticks">
        <?php if ($__freeShip): ?><li>Free shipping over <?= esc(money_in((float)$__freeShip, $cur)) ?></li><?php endif; ?>
        <li>No subscription required</li>
        <li>Cancel a subscription any time</li>
        <li>Every label on the site, before you buy</li>
        <?php if (lab_report_count() > 0): ?><li><a href="/m/quality.php">Lab reports published by batch</a></li><?php endif; ?>
      </ul>
      <div class="band-cta"><a class="btn" href="/m/shop.php">Shop the line</a> <a class="btn btn-out" href="/m/legal.php?doc=returns">The return terms</a></div>
    </div>
  </section>

  <section class="band band-white" id="availability" aria-label="Availability" style="padding-top:0">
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

<?php require_once __DIR__.'/inc/footer.php'; ?>
