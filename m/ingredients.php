<?php
/* The ingredient guide, one card per ingredient: picture, name and form, what it does, the amount per serving in
   each bottle that carries it, and the longer story on demand. Filter by bottle, by what it is for, or by letter.
   Everything is read from the label transcriptions in database/seed; nothing here is typed by hand twice. */
$ACTIVE = 'ingredients';
$PTITLE = 'Ingredients';
$PDESC = 'Every ingredient in every Upward formula: what it is, how much is in a serving, and the science behind it.';
require_once __DIR__.'/inc/header.php';

$CATS = [
  'heart' => ['Heart & circulation', ['nattokinase','aged-garlic','garlic-powder','citrus-bergamot','coq10','hibiscus','olive-leaf','beetroot','l-theanine','pine-bark']],
  'sugar' => ['Blood sugar & metabolism', ['dihydroberberine','gymnema','alpha-lipoic-acid','benfotiamine','white-mulberry','chromium','inositol','garcinia','mct','l-carnitine','cla','gla','bladderwrack','l-phenylalanine']],
  'cells' => ['Cells & antioxidants', ['glutathione','nac','nmn','superoxide-dismutase','sulforaphane','resveratrol','quercetin','cordyceps','milk-thistle','moringa','grape-seed','pomegranate','blueberry','schisandra','aloe-vera','beta-glucan','astragalus','blue-green-algae','l-glutamine','black-pepper','nori','turmeric','selenium']],
  'men' => ["Men's vitality", ['tongkat-ali','ashwagandha','maca','korean-red-ginseng','saffron','boron','zinc']],
  'urinary' => ['Urinary & kidney', ['cranberry','cats-whiskers','dandelion','corn-silk','pumpkin-seed','nettle','horsetail','japanese-grape','pine-seed','yam','knotweed']],
  'cleanse' => ['Cleansing & digestion', ['cascara-sagrada','psyllium','fennel','ginger','black-walnut','buckthorn','licorice','rhubarb','acidophilus','citrus-pectin','flaxseed','cayenne','oat-fiber','prune']],
  'vitamins' => ['Vitamins & minerals', ['vitamin-a','vitamin-c','vitamin-d3','vitamin-e','vitamin-b6','methylcobalamin','folate','thiamin','riboflavin','niacin','biotin','pantothenic-acid','choline','calcium','magnesium','potassium','copper','manganese','phosphorus']],
  'greens' => ['Greens, enzymes & botanicals', ['enzymes-probiotic','spirulina','fruit-veg-blend','green-tea','echinacea','gotu-kola','kelp','lecithin','citrus-bioflavonoids','chlorophyll','wheat-grass','safflower','paba','oat','apple-pectin','octacosanol','peat']],
];
$catOf = []; foreach ($CATS as $ck => [$cl, $keys]) foreach ($keys as $k) $catOf[$k] = $ck;

/* amounts: key -> sku -> [amount, dv, printed name] from every label */
$amounts = []; $printed = [];
foreach (facts_all() as $sku => $f) {
    foreach ($f['rows'] as $r) {
        if (!empty($r['hr'])) continue;
        $e = ingredient_find((string)$r['n']);
        if ($e && !empty($r['parts']) && blend_lists($r, $e['key'])) $e = null;   /* an ingredient listed inside a blend never takes the blend's total as its amount; it is shown below as "in the ... blend" */
        if ($e) { $amounts[$e['key']][$sku] = [(string)$r['a'], (string)($r['dv'] ?? '')]; $printed[$e['key']] = $printed[$e['key']] ?? (string)$r['n']; }
        if (!empty($r['parts'])) foreach (blend_parts($r) as $part) {
            $pe = ingredient_find($part);
            if ($pe && !isset($amounts[$pe['key']][$sku])) { $amounts[$pe['key']][$sku] = ['in the '.$r['a'].' '.$r['n'], '']; $printed[$pe['key']] = $printed[$pe['key']] ?? $part; }
        }
    }
}
$live = []; foreach (products(" where product_name<>'' and status<>'0' and price>0 ") as $row) { $sku = facts_sku($row); if ($sku !== '') $live[$sku] = $row; }
$skuOrder = []; foreach (product_lineup() as $entry) if (supplement_facts($entry['sku'])) $skuOrder[] = $entry['sku'];
$entries = [];
foreach (ingredients_all() as $key => $e) if (isset($amounts[$key])) $entries[$key] = $e + ['key' => $key];
uasort($entries, static fn($a, $b) => strcasecmp($a['name'], $b['name']));
$buzzFirst = array_filter($entries, static fn($e) => !empty($e['buzz']));
$count = count($entries);
$letters = array_values(array_unique(array_map(static fn($e) => strtoupper(substr(preg_replace('/[^A-Za-z]/', '', $e['name']), 0, 1)), $entries))); sort($letters);
$card = static function (array $e) use ($amounts, $catOf, $skuOrder, $live, $printed): string {
    $k = $e['key']; $skus = array_values(array_filter($skuOrder, static fn($s) => isset($amounts[$k][$s])));
    $letter = strtoupper(substr(preg_replace('/[^A-Za-z]/', '', $e['name']), 0, 1));
    $h = '<article class="ic-card'.(!empty($e['buzz']) ? ' is-buzz' : '').'" data-cat="'.esc($catOf[$k] ?? 'greens').'" data-skus="'.esc(implode(' ', $skus)).'" data-letter="'.esc($letter).'" id="ing-'.esc($k).'">';
    $h .= ingredient_card_picture_html($k, $e['name'], 'ic-photo', true);
    if (!empty($e['buzz'])) $h .= '<div class="ic-top"><span class="ic-tag">Popular</span></div>';
    $h .= '<h3>'.esc($e['name']).'</h3>';
    /* On a phone each ingredient is one row (picture, name, the amount in each bottle) that opens on a tap to what it
       does and the rest (upward.css section 36, the script below); the button is not drawn on a computer, and the fold
       is display:contents there, so the card is as it was. Without the script every row stays open. */
    $h .= '<button type="button" class="ic-open" aria-expanded="false" aria-controls="ingf-'.esc($k).'" aria-label="'.esc($e['name']).'"></button>';
    $h .= '<div class="ic-fold" id="ingf-'.esc($k).'">';
    if (isset($printed[$k]) && strcasecmp($printed[$k], $e['name']) !== 0) $h .= '<p class="ic-form">'.esc($printed[$k]).'</p>';
    if ((string)$e['why'] !== '') $h .= '<p class="ic-why">'.esc($e['why']).'</p>';   /* kelp and bladderwrack carry a 'what' line only */
    $h .= '<dl class="ic-amt">';
    foreach ($skus as $s) { [$a, $dv] = $amounts[$k][$s]; $f = supplement_facts($s); $p = $live[$s] ?? null;
        $h .= '<div><dt>'.($p ? '<a href="/m/product.php?id='.(int)$p['product_id'].'#facts">'.esc($f['name']).'</a>' : esc($f['name'])).'</dt><dd>'.esc($a).($dv !== '' ? ' <small>Daily Value '.esc($dv).'</small>' : '').'</dd></div>'; }
    $h .= '</dl>';
    $la = learn_for_ingredient($k);
    if ($la) $h .= '<a class="ic-learn" href="'.esc(learn_url($la['slug'])).'">Read the full story <span aria-hidden="true">&rsaquo;</span></a>';
    $h .= '<details class="ic-more"><summary>About '.esc($e['name']).'</summary><p>'.esc($e['what']).'</p>'.(!empty($e['ref']) ? '<p class="ig-ref">Read more: <a href="'.esc($e['ref'][1]).'" rel="noopener nofollow" target="_blank">'.esc($e['ref'][0]).'</a></p>' : '').'</details>';
    return $h.'</div></article>';
};
?>
<section class="ic-hero<?= people_photo('ingredients-hero') !== '' ? ' has-photo' : '' ?>"<?= people_photo('ingredients-hero') !== '' ? ' style="--ic-photo:url(\''.esc(people_photo('ingredients-hero')).'\')"' : '' ?>>
  <div class="wrap">
    <p class="ic-kicker">On the label. On the record.</p>
    <h1>Every ingredient, and the science behind it.</h1>
    <p class="ic-sub"><?= (int)$count ?> ingredients across the line. For each one: what it is, how much is in a serving, and why it earns its place in the formula.</p>
    <div class="ic-hero-nums"><div><b><?= (int)$count ?></b><span>ingredients</span></div><div><b>1</b><span>job per bottle</span></div><div><b><?= count($buzzFirst) ?></b><span>popular ingredients</span></div><div><b><?= count($skuOrder) ?></b><span>focused formulas</span></div></div>
  </div>
</section>

<section class="ic-wrap"><div class="wrap">
  <div class="ic-filters" id="icFilters">
    <div class="ic-row" aria-label="Filter by bottle">
      <button type="button" class="ic-pill on" data-f="sku" data-v="">All bottles</button>
      <?php foreach ($skuOrder as $s): $f = supplement_facts($s); ?><button type="button" class="ic-pill" data-f="sku" data-v="<?= esc($s) ?>"><?= esc($f['name']) ?></button><?php endforeach; ?>
    </div>
    <div class="ic-row" aria-label="Filter by what it is for">
      <button type="button" class="ic-pill on" data-f="cat" data-v="">Everything</button>
      <button type="button" class="ic-pill" data-f="cat" data-v="buzz">Popular</button>
      <?php foreach ($CATS as $ck => [$cl, $keys]): ?><button type="button" class="ic-pill" data-f="cat" data-v="<?= esc($ck) ?>"><?= esc($cl) ?></button><?php endforeach; ?>
    </div>
    <div class="ic-row ic-az" aria-label="Filter by letter">
      <button type="button" class="ic-az-b on" data-f="letter" data-v="">All</button>
      <?php foreach ($letters as $L): ?><button type="button" class="ic-az-b" data-f="letter" data-v="<?= esc($L) ?>"><?= esc($L) ?></button><?php endforeach; ?>
    </div>
  </div>
  <p class="ic-count" id="icCount" aria-live="polite"></p>
  <div class="ic-grid" id="icGrid">
    <?php foreach ($entries as $e) echo $card($e); ?>
  </div>
  <p class="ic-none" id="icNone" hidden>No ingredient matches those filters.</p>
  <p class="pd-fda">†These statements have not been evaluated by the Food and Drug Administration. These products are not intended to diagnose, treat, cure, or prevent any disease. Ask your doctor before starting any supplement if you take medication, are pregnant or nursing, or have a medical condition.</p>
</div></section>

<section class="ic-faq"><div class="wrap story-wrap">
  <p class="eyebrow">Questions people ask about ingredients</p>
  <h2 class="h2">Straight answers</h2>
  <div class="ig" style="margin-top:16px">
    <details class="ig-item"><summary><span>Is every ingredient on the label?</span></summary><div class="ig-body"><p>Yes. Every ingredient in every Upward formula is named on its Supplement Facts panel, and every panel is on this site before you buy.</p></div></details>
    <details class="ig-item"><summary><span>What does 2,000 FU of nattokinase mean?</span></summary><div class="ig-body"><p>FU stands for fibrinolytic units, the measure of nattokinase activity. CardioFlow delivers 2,000 FU in every two-capsule serving to support healthy circulation and normal blood flow.<sup>&dagger;</sup> If you take a blood thinner, aspirin or an antiplatelet medicine, ask your doctor before you start.</p></div></details>
    <details class="ig-item"><summary><span>Are the capsules vegetarian?</span></summary><div class="ig-body"><p>PressBalance, CardioFlow, GlucoseMax, CellifeIQ, PrimeMax and UroBalance use hypromellose (plant) capsules. MaxDetox and OnFire use gelatin (bovine) capsules. Thrive is a tablet with a vegetable coating.</p></div></details>
    <details class="ig-item"><summary><span>Can I take two Upward products together?</span></summary><div class="ig-body"><p>Yes. Upward bottles are built to work together as a routine. MaxDetox is a seven-day program, taken on its own schedule. If you take a prescription medication, show your doctor the Supplement Facts of each product first; every panel is on this site.</p></div></details>
    <details class="ig-item"><summary><span>Where are the lab reports?</span></summary><div class="ig-body"><p>On the <a href="/m/quality.php">Quality page</a>, published batch by batch as each is released.<?= lab_tested_claim_ok() ? ' Every Upward bottle is third-party lab tested.' : '' ?></p></div></details>
    <?= function_exists('ingredient_photo_credits_html') ? ingredient_photo_credits_html() : '' ?>
  </div>
</div></section>

<section class="ic-bottles"><div class="wrap">
  <div class="mk-sec-head"><h2>The bottles</h2><a href="/m/shop.php">Shop all <span aria-hidden="true">&rsaquo;</span></a></div>
  <div class="mk-grid">
    <?php foreach ($skuOrder as $s): $p = $live[$s] ?? null; if ($p) pcard($p); ?><?php endforeach; ?>
  </div>
</div></section>

<section class="ic-checks"><div class="wrap">
  <h2 class="h2" style="text-align:center">Upward checks the boxes</h2>
  <ul class="ic-check-list">
    <li><b>The research, shown</b><span>Published human studies on our ingredients, each one linked.</span></li>
    <li><b>The full label up front</b><span>Every ingredient, dose and warning beside the price.</span></li>
    <?php if (money_back_days() > 0): ?><li><b><?= (int)money_back_days() ?>-day money-back</b><span>Not right for you? We refund the product.</span></li><?php elseif (lab_tested_claim_ok()): ?><li><b>Third-party lab tested</b><span>Every Upward bottle, tested by an independent laboratory.</span></li><?php endif; ?>
    <li><b>Built for your goal</b><span>A focused formula for each goal, with CellifeIQ as the synergistic flagship.</span></li>
  </ul>
</div></section>

<script>
(function(){
  var f={sku:'',cat:'',letter:''};var cards=[].slice.call(document.querySelectorAll('.ic-card'));var count=document.getElementById('icCount');var none=document.getElementById('icNone');
  function apply(){var n=0;cards.forEach(function(c){var ok=true;if(f.sku&&(' '+c.getAttribute('data-skus')+' ').indexOf(' '+f.sku+' ')<0)ok=false;if(f.cat==='buzz'){if(!c.classList.contains('is-buzz'))ok=false;}else if(f.cat&&c.getAttribute('data-cat')!==f.cat)ok=false;if(f.letter&&c.getAttribute('data-letter')!==f.letter)ok=false;c.hidden=!ok;if(ok)n++;});count.textContent=n+' of '+cards.length+' ingredients';none.hidden=n>0;}
  document.getElementById('icFilters').addEventListener('click',function(e){var b=e.target.closest('[data-f]');if(!b)return;var k=b.getAttribute('data-f');f[k]=b.getAttribute('data-v')||'';[].forEach.call(b.parentNode.querySelectorAll('[data-f]'),function(x){x.classList.toggle('on',x===b);});apply();});
  /* a row per ingredient on a phone: its button opens the rest (upward.css section 36) */
  var grid=document.getElementById('icGrid');grid.classList.add('is-fold');
  function openCard(c,on){c.classList.toggle('is-open',on);var b=c.querySelector('.ic-open');if(b)b.setAttribute('aria-expanded',on?'true':'false');}
  grid.addEventListener('click',function(e){var b=e.target.closest('.ic-open');if(!b)return;var c=b.closest('.ic-card');openCard(c,!c.classList.contains('is-open'));});
  var h=location.hash.replace('#','');if(h){var el=document.getElementById(h);if(el){el.classList.add('is-hit');if(el.classList.contains('ic-card'))openCard(el,true);setTimeout(function(){el.scrollIntoView({block:'center'});},50);}}
  apply();
})();
</script>
<?php require_once __DIR__.'/inc/footer.php'; ?>
