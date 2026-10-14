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
<?php /* The home page, in Seed's structure (seed.com, read 2026-10-14): a full-bleed hero with the copy on the left and the
   header over it; a dark band with the line as four cards; a light bundle section with a photo collage; a dark panel that
   explains the flagship; a light statement beside a picture; the numbers and the reviews; the stories row; two closing
   cards. Our gold plays the part their green plays. Every number, claim and picture comes from the catalogue, the labels
   and the records. */
$scenes = [];
foreach (glob(__DIR__.'/assets/people/hero-*.webp') ?: [] as $f) $scenes[] = ['/m/assets/people/'.basename($f).'?v='.(int)@filemtime($f), 'Upward in daily life'];
if (count($scenes) < 2) foreach (['home-hero' => 'A woman in her kitchen in the morning', 'story-hero' => 'Two friends talking over coffee at a kitchen table', 'challenge' => 'A group walking together in the morning', 'partners' => 'A woman on a call at a cafe table'] as $slug => $alt) { $u = people_photo($slug); if ($u !== '') $scenes[] = [$u, $alt]; }
if (!$scenes && $lineupArt !== '') $scenes[] = [$lineupArt, 'The Upward line'];
/* one slide per live bottle: its headline ingredient with the printed amount, the outcome line and the price */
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
$seedSub = 'Focused supplements for blood pressure, blood sugar, heart, cells and energy. One job per bottle, with the amount of every ingredient printed on the label.';
?>
<main class="mk-home sd-home">

  <!-- 1. the hero: a full-bleed photograph, the copy on the left, the header over it, one bottle at a time in the card -->
  <section class="sd-hero" aria-label="Upward">
    <div class="sd-hero-bg" id="heroScenes" aria-hidden="true">
      <?php foreach ($scenes as $i => [$u, $alt]): ?><img src="<?= esc($u) ?>" alt="" width="1536" height="1024"<?= $i === 0 ? ' class="on" fetchpriority="high"' : ' loading="lazy"' ?>><?php endforeach; ?>
    </div>
    <div class="wrap sd-hero-in">
      <div class="sd-hero-copy">
        <?php if ($quote): ?><blockquote class="hero-quote"><p>&ldquo;<?= esc(trim(strip_tags((string)$quote['body_html']))) ?>&rdquo;</p><cite>&mdash; <?= esc($quote['title']) ?></cite></blockquote><?php endif; ?>
        <h1>Feel the lift, every day.</h1>
        <p class="sd-hero-sub"><?= esc($seedSub) ?></p>
        <div class="sd-acts">
          <?php if ($storeActive): ?><a class="btn" href="/m/quiz.php">Find your bottle</a><?php endif; ?>
          <a class="sd-link" href="/m/shop.php">Shop now <span aria-hidden="true">&rarr;</span></a>
        </div>
      </div>
      <?php if ($heroSlides): ?>
      <div class="sd-hero-card" id="heroProduct" aria-label="One bottle at a time">
        <?php foreach ($heroSlides as $i => $s): $row = $s['row']; $x = $s['x']; ?>
        <a class="hero-slide hero-card<?= $i === 0 ? ' on' : '' ?>" href="/m/product.php?id=<?= (int)$row['product_id'] ?>"<?= $i === 0 ? '' : ' hidden' ?> data-name="<?= esc($row['product_name']) ?>" data-price="<?= esc(money_in($x['unit']['local'], $x['unit']['currency'])) ?>">
          <img src="<?= esc($s['art']) ?>" alt="<?= esc($row['product_name']) ?> bottle" width="600" height="600"<?= $i === 0 ? ' fetchpriority="high"' : ' loading="lazy"' ?>>
          <span class="hero-card-txt"><b><?= esc($row['product_name']) ?></b><small><?= esc($s['o']['outcome'] !== '' ? $s['o']['outcome'] : $x['facts']['line']) ?><?= $s['o']['outcome'] !== '' ? '<sup>&dagger;</sup>' : '' ?></small><span class="hero-card-ing"><?= esc($s['ing']) ?> <b><?= esc($s['amount']) ?></b></span><em><?= esc(money_in($x['unit']['local'], $x['unit']['currency'])) ?><?= $x['perDay'] > 0 ? ' &middot; '.esc(money_in($x['perDay'], $cur)).' a day' : '' ?></em><span class="hero-card-go">Get <?= esc($row['product_name']) ?> <span aria-hidden="true">&rarr;</span></span></span>
        </a>
        <?php endforeach; ?>
        <?php if (count($heroSlides) > 1): ?><div class="hero-sdots" aria-label="Products"><?php foreach ($heroSlides as $i => $s): ?><button type="button" aria-label="<?= esc($s['row']['product_name']) ?>"<?= $i === 0 ? ' class="on"' : '' ?>></button><?php endforeach; ?></div><?php endif; ?>
      </div>
      <?php endif; ?>
    </div>
    <script>(function(){var pc=document.querySelectorAll('#heroProduct .hero-card'),dots=document.querySelectorAll('.hero-sdots button'),w=document.getElementById('heroScenes'),im=w?w.querySelectorAll('img'):[],n=pc.length,i=0,t;if(n<2)return;function go(k){pc[i].hidden=true;pc[i].classList.remove('on');dots[i]&&dots[i].classList.remove('on');i=(k+n)%n;pc[i].hidden=false;pc[i].classList.add('on');dots[i]&&dots[i].classList.add('on');if(im.length>1){im.forEach(function(x,j){x.classList.toggle('on',j===i%im.length);});}}function arm(){clearInterval(t);t=setInterval(function(){go(i+1);},8000);}dots.forEach(function(d,k){d.addEventListener('click',function(){go(k);arm();});});if(!window.matchMedia||!window.matchMedia('(prefers-reduced-motion: reduce)').matches)arm();})();</script>
  </section>

  <?php if ($pressLogos): ?>
  <section class="sd-band sd-light sd-press" aria-label="As seen in"><div class="wrap"><p class="eyebrow centre">As seen in</p>
    <div class="press-logos"><?php foreach ($pressLogos as $pl): $img = '<img src="'.esc(content_image_url((string)$pl['image'])).'" alt="'.esc((string)$pl['name']).'" loading="lazy">'; echo $pl['url'] !== '' ? '<a href="'.esc((string)$pl['url']).'" target="_blank" rel="noopener">'.$img.'</a>' : '<span>'.$img.'</span>'; endforeach; ?></div>
  </div></section>
  <?php endif; ?>

  <!-- 2. the line: four cards on the dark band (Seed's product section) -->
  <section class="band-cards sd-band sd-dark" aria-labelledby="cards-h">
    <div class="wrap">
      <div class="sd-head2">
        <div><p class="eyebrow">The Upward line</p><h2 id="cards-h">One bottle for the thing<br>on your mind.</h2></div>
        <div class="sd-head2-r"><p>Formulas that do one job each, with the amount of every ingredient printed on the label<?= $n['orders'] >= 100 ? '. The routine behind '.number_format($n['orders']).'+ orders' : '' ?>.</p><a class="sd-link" href="/m/shop.php">Shop all <span aria-hidden="true">&rarr;</span></a></div>
      </div>
      <div class="sd-cards-wrap">
        <div class="sd-cards" id="bestsellers" aria-label="The line">
          <?php foreach ($live as $x): $row = $x['row']; $goal = product_goal($row); $__so = product_outcome($x['sku']);
            $__sub = (subscriptions_enabled() && function_exists('price_channel_current')) ? price_unit($row, price_channel_current(true)) : null;
            $__from = ($__sub && (float)$__sub['local'] < (float)$x['unit']['local']) ? $__sub : null; $__flag = $x['sku'] === 'UPW-CELLIFEIQ-60'; ?>
          <article class="scard sd-card<?= $__flag ? ' is-flag' : '' ?>" style="--pc:<?= esc(pcolor($row)) ?>">
            <div class="sd-card-top"><?php if ($__flag): ?><span class="scard-badge">Flagship</span><?php endif; ?><span class="sd-code"><?= esc($GOAL_LABELS[$goal] ?? ($x['facts']['line'] ?? 'Upward')) ?></span></div>
            <h3><a href="/m/product.php?id=<?= (int)$row['product_id'] ?>"><?= esc($row['product_name']) ?></a></h3>
            <p class="sd-card-line"><?= esc($__so['outcome'] !== '' ? $__so['outcome'] : ($x['facts']['line'] ?? '')) ?><?= $__so['outcome'] !== '' ? '<sup>&dagger;</sup>' : '' ?></p>
            <a class="sd-card-pic" href="/m/product.php?id=<?= (int)$row['product_id'] ?>"><img src="<?= esc(pphoto($row)) ?>" alt="<?= esc($row['product_name']) ?>" width="400" height="400" loading="lazy"></a>
            <a class="btn btn-light" href="/m/product.php?id=<?= (int)$row['product_id'] ?>">Shop now</a>
            <span class="sd-from"><?php if ($__from): ?>Starting at <?= esc(money_in($__from['local'], $__from['currency'])) ?> with Smartship<?php else: ?><?= esc(money_in($x['unit']['local'], $x['unit']['currency'])) ?><?= $x['perDay'] > 0 ? ' &middot; '.esc(money_in($x['perDay'], $cur)).' a day' : '' ?><?php endif; ?></span>
          </article>
          <?php endforeach; ?>
          <?php if ($anyComingSoon) foreach ($cards as $c): if (is_array($c['row'])) continue; $e = $c['entry']; ?>
          <article class="scard sd-card is-soon" style="--pc:<?= esc($e['color']) ?>">
            <div class="sd-card-top"><span class="scard-badge soon">Coming soon</span><span class="sd-code"><?= esc($GOAL_LABELS[$e['goal']] ?? 'Upward') ?></span></div>
            <h3><?= esc($e['name']) ?></h3>
            <p class="sd-card-line">The label and the price appear here when it goes on sale.</p>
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

  <!-- 3. bundle and save, beside a photo collage (Seed's highlight section) -->
  <section class="band-duo sd-band sd-light" aria-labelledby="duo-h">
    <div class="wrap sd-split">
      <div class="sd-split-copy">
        <?php if ($duo): $du = price_unit($duo['row'], price_channel_current()); $sep = 0.0; foreach ($duo['c']['items'] as $it) $sep += (float)price_unit($it['row'], 'retail')['local'] * $it['qty']; ?>
        <p class="eyebrow">Bundle + save</p>
        <h2 id="duo-h"><?= esc($duo['row']['product_name']) ?>: <?= esc(implode(' + ', $duo['c']['names'])) ?>.</h2>
        <p><?= (int)$duo['c']['bottles'] ?> bottles in one order<?= $sep > (float)$du['local'] + 0.009 ? ', '.esc(money_in($du['local'], $du['currency'])).' instead of '.esc(money_in($sep, $du['currency'])).' bought one by one' : '' ?>. Each bottle's label is on its own page.</p>
        <div class="sd-acts"><a class="btn" href="/m/product.php?id=<?= (int)$duo['row']['product_id'] ?>">Shop the <?= esc($duo['row']['product_name']) ?></a><a class="sd-link" href="/m/bundles.php">All packs <span aria-hidden="true">&rarr;</span></a></div>
        <?php elseif ($tiers && $live): $base = $live[0]['unit']['local']; $lastMin = array_key_last($tiers); ?>
        <p class="eyebrow">Your routine, in one order</p>
        <h2 id="duo-h">The more you take, the less each costs.</h2>
        <p><?php $__parts = []; foreach ($tiers as $min => $disc) $__parts[] = (int)$min.($min === $lastMin ? '+' : '').' bottles save '.(int)$disc.'%'; echo esc(implode(', ', $__parts)); ?>. Applied in your bag, no subscription required.</p>
        <div class="sd-acts"><a class="btn" href="/m/shop.php">Build your routine</a><a class="sd-link" href="/m/smartship.php">Or let Smartship send it <span aria-hidden="true">&rarr;</span></a></div>
        <?php else: ?>
        <p class="eyebrow">Start here</p>
        <h2 id="duo-h">Not sure which bottle? Sixty seconds, one answer.</h2>
        <p>Tell us what is bothering you and the quiz names the bottle built for it, with the printed dose.</p>
        <div class="sd-acts"><a class="btn" href="/m/quiz.php">Take the quiz</a></div>
        <?php endif; ?>
      </div>
      <div class="sd-collage">
        <?php $__packArt = is_file(__DIR__.'/assets/products/pack.jpg') ? '/m/assets/products/pack.jpg?v='.(int)@filemtime(__DIR__.'/assets/products/pack.jpg') : ($lineupArt ?: ''); ?>
        <div class="sd-collage-big"><?php if ($__packArt !== ''): ?><img src="<?= esc($__packArt) ?>" alt="Three Upward bottles together" width="900" height="900" loading="lazy"><?php endif; ?></div>
        <div class="sd-collage-small">
          <?php $__small = 0; foreach ($live as $x) { $pa = product_lineup_art($x['entry'], 'pack'); if ($pa === '') continue; echo '<span class="sd-ct"><img src="'.esc($pa).'" alt="'.esc($x['row']['product_name']).' bottle and box" width="400" height="400" loading="lazy"></span>'; if (++$__small >= 3) break; } ?>
        </div>
      </div>
    </div>
  </section>

  <!-- 4. the flagship, explained, in a dark panel (Seed's capsule section) -->
  <?php if ($cfX): $cfRow = $cfX['row']; $cfF = $cfX['facts']; $cfCount = 0; $cfBlends = []; $cfMicro = [];
    foreach ((array)$cfF['rows'] as $r) { if (!empty($r['hr']) || trim((string)($r['n'] ?? '')) === '') continue;
      $parts = array_values(array_filter(array_map('trim', explode(',', (string)($r['parts'] ?? '')))));
      if ($parts) { $cfCount += count($parts); $cfBlends[] = ['n' => (string)$r['n'], 'a' => (string)$r['a'], 'parts' => $parts]; }
      else { $cfCount++; $cfMicro[] = trim((string)preg_replace('/\s*\(.*?\)/', '', (string)$r['n'])).' '.(string)$r['a']; } }
    $cfPic = product_lineup_art($cfX['entry'], 'pack') ?: pphoto($cfRow); $cfO = product_outcome($cfX['sku']); ?>
  <section class="band-flag sd-band sd-dark" aria-labelledby="flag-h">
    <div class="wrap">
      <div class="sd-panel"<?= $macro !== '' ? ' style="--bg:url(\''.esc($macro).'\')"' : '' ?>>
        <div class="sd-panel-copy">
          <p class="eyebrow"><span class="flag-dot" aria-hidden="true"></span> The flagship &middot; <?= esc($cfRow['product_name']) ?></p>
          <h2 id="flag-h">A lot of labels say &ldquo;with glutathione&rdquo;. Ours says how much: <?= esc($cfBlends[0]['a'] ?? '465 mg') ?>.</h2>
          <p class="sd-panel-sub"><?= esc($cfO['lead'] !== '' ? $cfO['lead'] : $cfF['line']) ?></p>
          <div class="sd-acts"><a class="btn btn-light" href="/m/product.php?id=<?= (int)$cfRow['product_id'] ?>">Get <?= esc($cfRow['product_name']) ?> &middot; <?= esc(money_in($cfX['unit']['local'], $cfX['unit']['currency'])) ?></a><a class="sd-link" href="/m/product.php?id=<?= (int)$cfRow['product_id'] ?>#facts">Read every line of the label <span aria-hidden="true">&rarr;</span></a></div>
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

  <!-- 4b. every bottle, one place each, exactly as seed.com/products lays them out: horizontal cards, bottle left and
       copy right, two to a row on the dark background; the first row is one wide card beside a photo card for the quiz -->
  <?php $feats = array_values(array_filter($live, static fn($x) => $x['facts'] !== null));
  $featCard = static function (array $x, bool $wide) use ($cur): string {
    $row = $x['row']; $f = $x['facts']; $goal = product_goal($row); $o = product_outcome($x['sku']);
    $sub = (subscriptions_enabled() && function_exists('price_channel_current')) ? price_unit($row, price_channel_current(true)) : null;
    $from = ($sub && (float)$sub['local'] < (float)$x['unit']['local']) ? $sub : null;
    $id = (int)$row['product_id']; $nm = esc((string)$row['product_name']); $flag = $x['sku'] === 'UPW-CELLIFEIQ-60';
    $h = '<article class="sd-feat'.($wide ? ' sd-feat-wide' : '').'" style="--pc:'.esc(pcolor($row)).'">'
       .($flag ? '<span class="scard-badge sd-feat-badge">Flagship</span>' : '')
       .'<a class="sd-feat-pic" href="/m/product.php?id='.$id.'"><img src="'.esc(pphoto($row)).'" alt="'.$nm.' bottle" width="600" height="600" loading="lazy"></a>'
       .'<div class="sd-feat-copy"><span class="sd-code">'.esc($GLOBALS['GOAL_LABELS'][$goal] ?? ($f['line'] ?? 'Upward')).'</span>'
       .'<h3><a href="/m/product.php?id='.$id.'">'.$nm.'</a></h3>'
       .'<p class="sd-feat-line">'.esc($o['outcome'] !== '' ? $o['outcome'] : (string)($f['line'] ?? '')).($o['outcome'] !== '' ? '<sup>&dagger;</sup>' : '').($wide && $o['lead'] !== '' ? ' '.esc($o['lead']) : '').'</p>'
       .'<p class="sd-feat-price">'.($from ? '<b>'.esc(money_in($from['local'], $from['currency'])).'</b> <s>'.esc(money_in($x['unit']['local'], $x['unit']['currency'])).'</s> with Smartship' : '<b>'.esc(money_in($x['unit']['local'], $x['unit']['currency'])).'</b>').'</p>'
       .'<div class="sd-feat-acts"><a class="btn" href="/m/product.php?id='.$id.'">Learn more</a><a class="sd-link" href="/m/add.php?id='.$id.'">Add to bag</a></div></div></article>';
    return $h;
  };
  $quizPhoto = people_photo('quality') ?: (people_photo('story-hero') ?: ''); ?>
  <?php if ($feats): ?>
  <section class="sd-band sd-dark sd-feats-sec" aria-labelledby="feats-h">
    <div class="wrap">
      <div class="sd-head2"><div><p class="eyebrow">Every bottle</p><h2 id="feats-h">One job each.<br>Pick yours.</h2></div><div class="sd-head2-r"><p>Every bottle is built for one thing, with its headline ingredient at the amount the studies used and the whole label on its page.</p><a class="sd-link" href="/m/shop.php">Shop all <span aria-hidden="true">&rarr;</span></a></div></div>
      <div class="sd-feats">
        <?= $featCard($feats[0], true) ?>
        <a class="sd-feat sd-feat-photo" href="/m/quiz.php"<?= $quizPhoto !== '' ? ' style="--bg:url(\''.esc($quizPhoto).'\')"' : '' ?>><span><b>Is <?= esc($feats[0]['row']['product_name']) ?> the right bottle for you?</b><em>Take the quiz <span aria-hidden="true">&rarr;</span></em></span></a>
        <?php foreach (array_slice($feats, 1) as $x) echo $featCard($x, false); ?>
        <?php if ($anyComingSoon) foreach ($cards as $c): if (is_array($c['row'])) continue; $e = $c['entry']; ?>
        <article class="sd-feat is-soon" style="--pc:<?= esc($e['color']) ?>"><span class="scard-badge sd-feat-badge soon">Coming soon</span><a class="sd-feat-pic" href="#availability"><img src="<?= esc(product_lineup_art($e) ?: product_label_svg($e['name'], $e['color'], product_lineup_count($e))) ?>" alt="<?= esc($e['name']) ?>" width="600" height="600" loading="lazy"></a><div class="sd-feat-copy"><span class="sd-code"><?= esc($GOAL_LABELS[$e['goal']] ?? 'Upward') ?></span><h3><?= esc($e['name']) ?></h3><p class="sd-feat-line">The label and the price appear here when it goes on sale.</p><div class="sd-feat-acts"><a class="btn" href="#availability">Check availability</a></div></div></article>
        <?php endforeach; ?>
      </div>
    </div>
  </section>
  <?php endif; ?>

  <!-- 5. the label is the proof: a statement beside a picture (Seed's "You are more than human") -->
  <section class="sd-band sd-light" aria-labelledby="proof-h">
    <div class="wrap sd-split sd-split-rev">
      <div class="sd-split-copy">
        <p class="eyebrow">The label is the proof</p>
        <h2 id="proof-h">Every amount printed. Every bottle on the record.</h2>
        <p>The Supplement Facts panel is on every product page before you pay, transcribed line by line. The ingredient pages put the amount in the capsule beside the amount the studies used, so you can do the comparison yourself.</p>
        <?php if ($doses): ?><ul class="sd-doses"><?php foreach (array_slice($doses, 0, 3) as [$label, $amount, $prod]): ?><li><b><?= esc($amount) ?></b><span><?= esc($label) ?> &middot; <?= esc($prod) ?></span></li><?php endforeach; ?></ul><?php endif; ?>
        <div class="sd-acts"><a class="btn" href="/m/ingredients.php">Read every label</a><a class="sd-link" href="<?= is_file(__DIR__.'/standard.php') ? '/m/standard.php' : '/m/quality.php' ?>">How a bottle gets made <span aria-hidden="true">&rarr;</span></a></div>
      </div>
      <div class="sd-imgcard"><?php if ($macro !== ''): ?><img src="<?= esc($macro) ?>" alt="Hibiscus, aged garlic and capsules on slate" width="1536" height="1024" loading="lazy"><?php elseif ($lineupArt !== ''): ?><img src="<?= esc($lineupArt) ?>" alt="The Upward line" width="900" height="1200" loading="lazy"><?php endif; ?></div>
    </div>
  </section>

  <!-- 6. the numbers, why it is simple, and the reviews when there are reviews (Seed's "Over 1 million transformations") -->
  <section class="sd-band sd-light sd-numbers" aria-labelledby="num-h">
    <div class="wrap">
      <div class="sd-head2"><div><p class="eyebrow">Simple to trust. Simple to take.</p><h2 id="num-h"><?= $n['orders'] >= 100 ? 'The routine behind '.number_format($n['orders']).'+ orders.' : 'The routine behind the people who take it.' ?></h2></div>
        <div class="sd-head2-r"><p>One bottle, one job, a serving a day, and <?= $mbDays > 0 ? (int)$mbDays.' days' : 'time' ?> to feel it or your money back. Smartship you can pause or cancel any time.</p><a class="sd-link" href="/m/reviews.php">Customer reviews <span aria-hidden="true">&rarr;</span></a></div></div>
      <ul class="nums-row sd-nums">
        <?php if ($n['orders'] >= 100): ?><li><b><?= number_format($n['orders']) ?>+</b><span>orders shipped<?= $n['since'] > 0 ? ' since '.(int)$n['since'] : '' ?></span></li><?php endif; ?>
        <?php if ($n['customers'] >= 100): ?><li><b><?= number_format($n['customers']) ?>+</b><span>customers</span></li><?php endif; ?>
        <?php if ($mbDays > 0): ?><li><b><?= (int)$mbDays ?></b><span>day money-back guarantee</span></li><?php endif; ?>
        <li><b><?= count(ingredients_all()) ?></b><span>ingredients, every dose printed</span></li>
        <?php if ($minDay > 0): ?><li><b>from <?= esc(money_in($minDay, $cur)) ?></b><span>a day</span></li><?php endif; ?>
      </ul>
      <?php if (count($homeReviews) >= 3): ?>
      <div class="rev3 sd-rev">
        <?php foreach ($homeReviews as $review): $stars=max(1,min(5,(int)round($review['rating']))); ?>
          <article class="rcard"><div class="s"><?= str_repeat('&#9733;',$stars).str_repeat('&#9734;',5-$stars) ?></div><?php if(!empty($review['pname'])):?><div class="pn"><?= esc($review['pname']) ?></div><?php endif; ?><?php if(!empty($review['title'])):?><h4>&ldquo;<?= esc($review['title']) ?>&rdquo;</h4><?php endif; ?><p><?= esc(mb_strimwidth((string)$review['body'], 0, 220, '…')) ?></p><div class="who"><?= esc($review['name'] !== '' ? $review['name'] : 'Customer') ?><?= !empty($review['verified']) ? ' &middot; Verified buyer' : '' ?></div></article>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </div>
  </section>

  <!-- 7. stories: the latest posts (Seed's stories row) -->
  <?php if (count($posts) >= 2): ?>
  <section class="sd-band sd-light sd-stories" aria-labelledby="stories-h">
    <div class="wrap">
      <div class="sd-head2"><div><p class="eyebrow">From the blog</p><h2 id="stories-h">Straight answers from the people who write the labels.</h2></div><div class="sd-head2-r"><a class="sd-link" href="/m/blog.php">All posts <span aria-hidden="true">&rarr;</span></a></div></div>
      <div class="sd-tiles">
        <?php foreach ($posts as $post): $img = trim((string)($post['image'] ?? '')); if ($img === '' && trim((string)($post['product_sku'] ?? '')) !== '') foreach (product_lineup() as $e) if ($e['sku'] === $post['product_sku']) { $img = product_lineup_art($e, 'pack') ?: product_lineup_art($e); break; } ?>
        <a class="sd-tile" href="/m/blog.php?post=<?= esc(rawurlencode((string)$post['slug'])) ?>"><?php if ($img !== ''): ?><img src="<?= esc($img) ?>" alt="" width="600" height="600" loading="lazy"><?php endif; ?><span><small><?= esc(content_blog_categories()[(string)($post['category'] ?? '')] ?? 'Upward') ?></small><b><?= esc((string)$post['title']) ?></b></span></a>
        <?php endforeach; ?>
      </div>
    </div>
  </section>
  <?php endif; ?>

  <!-- 8. two closing cards: the story and the promise (Seed's bookend) -->
  <section class="sd-band sd-light sd-bookend" aria-label="Our story and the promise">
    <div class="wrap sd-two">
      <a class="sd-big sd-big-photo" href="/m/story.php" style="--bg:url('<?= esc($storyPhoto !== '' ? $storyPhoto : ($lineupArt !== '' ? $lineupArt : '/m/assets/challenge-accountability-hero.webp')) ?>')">
        <span class="sd-big-in"><small><?= $founder ? 'A note from the founder' : 'Our story' ?></small><b><?= $founder ? esc($founder['title']) : 'One bottle. One job. The whole label.' ?></b><em>Read our story <span aria-hidden="true">&rarr;</span></em></span>
      </a>
      <div class="sd-big sd-big-dark">
        <span class="sd-big-in"><small>The promise</small><b>Feel the lift, or get your money back.</b><span class="sd-big-p"><?= $mbDays > 0 ? (int)$mbDays.' days to decide. Not right for you? Tell us and we refund the product.' : 'Not right for you? Tell us.' ?><?= $__freeShip ? ' Free shipping over '.esc(money_in((float)$__freeShip, $cur)).'.' : '' ?></span><span class="sd-acts"><a class="btn btn-light" href="/m/shop.php">Shop now</a><a class="sd-link" href="/m/legal.php?doc=returns">The return terms <span aria-hidden="true">&rarr;</span></a></span></span>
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
