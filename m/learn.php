<?php
/* Learn: the index of articles, or one article (?topic=slug). Everything comes from database/seed/learn.php and the
   label seeds; a published content page with the slug learn-<slug> replaces the written story on an article. */
require_once __DIR__.'/inc/content.php';
require_once __DIR__.'/inc/learn.php';
$ACTIVE = 'learn';
$topic = trim((string)($_GET['topic'] ?? ''));
$art = $topic !== '' ? learn_article($topic) : null;
if ($topic !== '' && !$art) { http_response_code(404); $PTITLE = 'Not found'; require_once __DIR__.'/inc/header.php'; echo '<section><div class="wrap empty"><h3>That article is not here</h3><p style="margin:.6rem 0 1rem">It may have moved.</p><a class="btn" href="/m/learn.php">All articles</a></div></section>'; require_once __DIR__.'/inc/footer.php'; exit; }

if (!$art) {
  $PTITLE = 'Learn';
  $PDESC = 'Plain-language guides to the ingredients in Upward supplements and the wellness goals they are made for.';
  require_once __DIR__.'/inc/header.php';
  $ix = learn_index();
  ?>
  <div class="pagehead<?= people_photo('story') !== '' ? ' has-photo' : '' ?>"><div class="wrap"><div><div class="crumb"><a href="/m/index.php">Home</a> / Learn</div><h1>Learn</h1>
    <p class="pagehead-lead">What each ingredient is, how your body uses it and what the research found. The science behind every Upward bottle, in plain words.</p></div><?= people_photo_html('story', 'Three friends laughing on a porch after a walk') ?></div></div>
  <section><div class="wrap">
    <?php if ($ix['flagship']): ?>
    <div class="mk-sec-head"><h2>Start here</h2></div>
    <div class="learn-grid learn-grid-wide">
      <?php foreach ($ix['flagship'] as $a): ?><a class="learn-card is-flag" href="<?= esc(learn_url($a['slug'])) ?>"><p class="eyebrow"><?= esc($a['kicker'] ?? 'The flagship') ?></p><h3><?= esc($a['title']) ?></h3><p><?= esc($a['summary']) ?></p><span>Read <span aria-hidden="true">&rsaquo;</span></span></a><?php endforeach; ?>
    </div>
    <?php endif; ?>
    <div class="mk-sec-head" style="margin-top:40px"><h2>The ingredients people ask about</h2><a href="/m/ingredients.php">Every ingredient <span aria-hidden="true">&rsaquo;</span></a></div>
    <div class="learn-grid">
      <?php foreach ($ix['ingredient'] as $a): $key = $a['ingredient'] ?? ''; ?>
      <a class="learn-card" href="<?= esc(learn_url($a['slug'])) ?>"><?php if ($key !== ''): ?><?= ingredient_icon_html($key, $a['title'], 44) ?><?php endif; ?><h3><?= esc($a['title']) ?></h3><p><?= esc($a['summary']) ?></p></a>
      <?php endforeach; ?>
    </div>
    <div class="mk-sec-head" style="margin-top:40px"><h2>Guides by goal</h2></div>
    <div class="learn-grid">
      <?php foreach ($ix['goal'] as $a): ?><a class="learn-card" href="<?= esc(learn_url($a['slug'])) ?>"><h3><?= esc($a['title']) ?></h3><p><?= esc($a['summary']) ?></p></a><?php endforeach; ?>
    </div>
    <p class="pd-fda" style="margin-top:36px">†These statements have not been evaluated by the Food and Drug Administration. These products are not intended to diagnose, treat, cure, or prevent any disease.</p>
  </div></section>
  <?php require_once __DIR__.'/inc/footer.php'; exit;
}

/* ---------- one article ---------- */
/* the tab and search title carry the words people search with; the page heading stays the plain name */
$PTITLE = ((string)($art['kind'] ?? '') === 'ingredient' && strpos((string)$art['title'], ':') === false) ? $art['title'].': Benefits, Dosage and Safety' : $art['title'];
$PDESC = $art['summary'];
$override = content_page('learn-'.$art['slug']);
$kind = $art['kind'];
$ing = $kind === 'ingredient' ? ingredient_entry((string)$art['ingredient']) : null;
$bottles = $kind === 'ingredient' ? learn_bottles_for((string)$art['ingredient']) : [];
$goalEntry = null; $goalFacts = null; $goalRow = null;
if ($kind === 'goal') { foreach (product_lineup() as $e) if ($e['goal'] === $art['goal']) { $goalEntry = $e; $goalFacts = supplement_facts($e['sku']); foreach (products(" where product_name<>'' and status<>'0' and price>0 ") as $p) if (facts_sku($p) === $e['sku']) { $goalRow = $p; break; } break; } }
if ($kind === 'flagship') { foreach (product_lineup() as $e) if ($e['sku'] === ($art['sku'] ?? '')) { $goalEntry = $e; $goalFacts = supplement_facts($e['sku']); foreach (products(" where product_name<>'' and status<>'0' and price>0 ") as $p) if (facts_sku($p) === $e['sku']) { $goalRow = $p; break; } break; } }
$sections = (array)($art['sections'] ?? []);
$faq = array_values(array_filter((array)($art['faq'] ?? []), static fn($q) => faq_shopper_ok((string)($q['q'] ?? ''), (string)($q['a'] ?? ''))));
$reviewed = trim((string)ops_value('learn.reviewed_by', ''));   /* "Jane Doe, PharmD" once a reviewer signs off; empty shows nothing */
require_once __DIR__.'/inc/header.php';
$updated = learn_updated($art['slug']);
$ld = ['@context' => 'https://schema.org', '@type' => 'Article', 'headline' => $art['title'], 'description' => $art['summary'], 'author' => ['@type' => 'Organization', 'name' => 'Upward'], 'publisher' => ['@type' => 'Organization', 'name' => 'Upward'], 'dateModified' => date('c', $updated), 'datePublished' => date('c', $updated), 'mainEntityOfPage' => canonical_base_url().learn_url($art['slug'])];
if ($faq) $ldFaq = ['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => array_map(static fn($q) => ['@type' => 'Question', 'name' => $q['q'], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $q['a']]], $faq)];
?>
<script type="application/ld+json"><?= json_encode($ld, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
<?php if (!empty($ldFaq)): ?><script type="application/ld+json"><?= json_encode($ldFaq, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script><?php endif; ?>
<?= breadcrumb_ld(['Home' => '/m/index.php', 'Learn' => '/m/learn.php', $art['title'] => learn_url($art['slug'])]) ?>

<div class="pagehead learn-head"><div class="wrap"><div>
  <div class="crumb"><a href="/m/index.php">Home</a> / <a href="/m/learn.php">Learn</a> / <?= esc($art['title']) ?></div>
  <?php if (!empty($art['kicker'])): ?><p class="eyebrow"><?= esc($art['kicker']) ?></p><?php endif; ?>
  <h1><?= esc($art['title']) ?></h1>
  <p class="pagehead-lead"><?= esc($art['summary']) ?></p>
  <p class="learn-meta">By the Upward team &middot; Updated <?= esc(date('F Y', $updated)) ?><?= $reviewed !== '' ? ' &middot; Reviewed by '.esc($reviewed) : '' ?></p>
</div><?php if ($ing): ?><div class="learn-mark"><?= ingredient_icon_html((string)$art['ingredient'], $art['title'], 120) ?></div><?php elseif ($goalEntry): ?><div class="learn-bottle"><?php $__lb = product_lineup_art($goalEntry, 'pack'); ?><?= img_html($__lb !== '' ? $__lb : product_lineup_art($goalEntry), ['kind' => $__lb !== '' ? 'full' : 'tight', 'alt' => $goalEntry['name'], 'priority' => true, 'sizes' => $__lb !== '' ? '220px' : '134px', 'width' => 600, 'height' => 600]) ?></div><?php endif; ?></div></div>

<section class="learn-body"><div class="wrap learn-cols">
  <article class="learn-main">
    <?php if ($override): ?>
      <div class="legal-body"><?= $override['body_html'] /* sanitised on save */ ?></div>
    <?php else: foreach ($sections as $sec): ?>
      <h2><?= esc($sec['h']) ?></h2>
      <?php foreach (preg_split('/\n\s*\n/', trim((string)$sec['p'])) as $para): if (trim($para) === '') continue; ?><p><?= nl2br(esc(trim($para))) ?></p><?php endforeach; ?>
    <?php endforeach; endif; ?>

    <?php if ($kind === 'ingredient' && $bottles): ?>
      <h2>In our bottles</h2>
      <div class="learn-bottles">
        <?php foreach ($bottles as $b): $f = $b['facts']; $row = $b['row']; ?>
        <div class="learn-bottle-card">
          <?= img_html(product_lineup_art($b['entry']) ?: '', ['kind' => 'tight', 'alt' => $f['name'], 'sizes' => '52px', 'width' => 300, 'height' => 300]) ?>
          <div><b><?= esc($f['name']) ?></b><span><?= esc($f['line']) ?></span><em><?= esc($b['amount']) ?> per serving</em>
            <?php if ($row): $__lu = function_exists('price_unit') ? price_unit($row, 'retail', country_current()) : null; ?><a class="btn" href="/m/product.php?id=<?= (int)$row['product_id'] ?>">Shop <?= esc($f['name']) ?><?= $__lu ? ' &middot; '.esc(money_in($__lu['local'], $__lu['currency'])) : '' ?></a><?php endif; ?></div>
        </div>
        <?php endforeach; ?>
      </div>
      <?php if (!empty($art['studied'])): ?><p class="learn-note"><b>What the research found.</b> <?= esc($art['studied']) ?></p><?php endif; ?>
    <?php endif; ?>

    <?php if (($kind === 'goal' || $kind === 'flagship') && $goalFacts): ?>
      <h2><?= $kind === 'flagship' ? 'Every ingredient and its job' : 'The bottle for this goal, ingredient by ingredient' ?></h2>
      <div class="learn-roles">
        <?php foreach (product_ingredient_guide($goalEntry['sku']) as $r): $e = $r['entry']; if (!$e) continue;   /* a row that only says "as printed on the label" adds nothing */ ?>
        <div class="learn-role"><?= $e ? ingredient_icon_html($e['key'], $e['name'], 40) : '' ?><div><b><?= esc($e ? $e['name'] : $r['printed']) ?><?= $r['amount'] !== '' ? ' <small>'.esc($r['amount']).'</small>' : '' ?></b><span><?= esc($e ? ((string)$e['why'] !== '' ? $e['why'] : $e['what']) : 'As printed on the label.') ?></span><?php if ($e && learn_for_ingredient($e['key'])): ?> <a href="<?= esc(learn_url(learn_for_ingredient($e['key'])['slug'])) ?>">Read more</a><?php endif; ?></div></div>
        <?php endforeach; ?>
      </div>
      <?php if ($goalRow): ?><p class="mk-acts"><a class="btn" href="/m/product.php?id=<?= (int)$goalRow['product_id'] ?>"><?= esc($goalFacts['name']) ?>: the whole label</a> <a class="btn btn-out" href="/m/add.php?id=<?= (int)$goalRow['product_id'] ?>">Add to bag</a></p><?php endif; ?>
    <?php endif; ?>

    <?php if ($faq): ?>
      <h2>Questions people ask</h2>
      <div class="ig">
        <?php foreach ($faq as $q): ?><details class="ig-item"><summary><span><?= esc($q['q']) ?></span></summary><div class="ig-body"><p><?= esc($q['a']) ?></p></div></details><?php endforeach; ?>
      </div>
    <?php endif; ?>

    <?php if ($ing && !empty($ing['ref'])): ?><p class="learn-ref">Further reading: <a href="<?= esc($ing['ref'][1]) ?>" rel="noopener nofollow" target="_blank"><?= esc($ing['ref'][0]) ?></a>.</p><?php endif; ?>
    <?php if (!empty($art['refs'])): ?><p class="learn-ref">Where to read the research: <?php $i = 0; foreach ($art['refs'] as [$label, $url]): ?><?= $i++ ? ' · ' : '' ?><a href="<?= esc($url) ?>" rel="noopener nofollow" target="_blank"><?= esc($label) ?></a><?php endforeach; ?></p><?php endif; ?>
    <p class="pd-fda">†These statements have not been evaluated by the Food and Drug Administration. This product is not intended to diagnose, treat, cure, or prevent any disease. Ask your doctor before starting any supplement if you take medication, are pregnant or nursing, or have a medical condition.</p>
  </article>
  <aside class="learn-side">
    <?php if ($kind === 'ingredient' && $bottles): $b = $bottles[0]; $row = $b['row']; ?>
    <div class="learn-side-card">
      <p class="eyebrow">Carried by</p>
      <?php foreach ($bottles as $bb): $rr = $bb['row']; ?><a class="learn-side-prod" href="<?= $rr ? '/m/product.php?id='.(int)$rr['product_id'] : '/m/shop.php' ?>"><?= img_html(product_lineup_art($bb['entry']), ['kind' => 'tight', 'sizes' => '36px', 'width' => 80, 'height' => 80]) ?><span><b><?= esc($bb['facts']['name']) ?></b><small><?= esc($bb['amount']) ?></small></span></a><?php endforeach; ?>
    </div>
    <?php endif; ?>
    <div class="learn-side-card">
      <p class="eyebrow">More to read</p>
      <ul class="learn-side-list">
        <?php foreach (learn_related($art, 6) as $x): ?><li><a href="<?= esc(learn_url($x['slug'])) ?>"><?= esc($x['title']) ?></a></li><?php endforeach; ?>
        <li><a href="/m/learn.php">All articles</a></li>
      </ul>
    </div>
  </aside>
</div></section>
<?php require_once __DIR__.'/inc/footer.php'; ?>
