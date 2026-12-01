<?php
/* Press and media kit: the facts, the boilerplate, the pictures and the label pages, so a journalist, a partner or a
   creator can write about Upward and link to it without asking. Everything here is already public. */
require_once __DIR__.'/inc/content.php';
require_once __DIR__.'/inc/facts.php';
@include_once __DIR__.'/inc/trust.php';
$ACTIVE = '';
$PTITLE = 'Press & media';
$PDESC = 'Facts, boilerplate, product photos and label pages for anyone writing about Upward.';
$n = function_exists('brand_numbers') ? brand_numbers() : ['orders' => 0, 'customers' => 0, 'since' => 0];
$email = company_setting('support_email');
$legal = company_setting('legal_name');
require_once __DIR__.'/inc/header.php';
?>
<div class="pagehead"><div class="wrap"><div class="crumb"><a href="/m/index.php">Home</a> / Press &amp; media</div><h1>Writing about Upward? Here is everything.</h1>
  <p class="pagehead-lead">The facts, the boilerplate, the bottle photos and the label pages, ready to use. Link to the product page or the ingredient article you quote; the amounts there are the printed label.</p></div></div>
<section><div class="wrap" style="max-width:980px">
  <h2 class="h2">In one paragraph</h2>
  <p class="lead" id="boilerplate"><?= esc($legal) ?> is an American wellness company in Irving, Texas. It makes a small line of focused supplements, one job per bottle, with every ingredient named on the label and the Supplement Facts shown on every product page before purchase. Shipping since <?= (int)($n['since'] ?: 2023) ?><?= (int)$n['orders'] >= 100 ? ', with more than '.number_format((int)$n['orders']).' orders shipped' : '' ?>, Upward sells direct<?= (function_exists('mlm_shown') && mlm_shown()) ? ' and through its Brand Partners, who take the products themselves and earn when they share them' : '' ?>.</p>
  <p><button type="button" class="btn btn-out share-copy" data-copy-text="<?= esc(strip_tags($legal.' is an American wellness company in Irving, Texas. It makes a small line of focused supplements, one job per bottle, with every ingredient named on the label and the Supplement Facts shown on every product page before purchase.')) ?>">Copy the boilerplate</button></p>

  <h2 class="h2" style="margin-top:40px">Facts</h2>
  <table class="press-facts">
    <tr><th>Company</th><td><?= esc($legal) ?>, Irving, Texas</td></tr>
    <tr><th>Founded</th><td><?= (int)($n['since'] ?: 2023) ?></td></tr>
    <tr><th>What it sells</th><td>Focused dietary supplements, one job per bottle: <?= esc(implode(', ', array_map(static fn($e) => $e['name'], product_lineup()))) ?></td></tr>
    <tr><th>The standard</th><td>Every ingredient named on the label; the Supplement Facts on every product page; batch lab reports published on the <a href="/m/quality.php">Quality page</a> as they are released.</td></tr>
    <?php /* the site's own address, from APP_URL, so this line never names an old domain */ $__siteHost = (string)(parse_url((string)canonical_base_url(), PHP_URL_HOST) ?: ''); if ($__siteHost === '' || $__siteHost === 'localhost') $__siteHost = 'livingupward.com'; $__siteHost = (string)preg_replace('/^www\./i', '', $__siteHost); ?>
    <tr><th>How it is sold</th><td><?php if (function_exists('mlm_shown') && mlm_shown()): ?>Direct at <?= esc($__siteHost) ?> and through Brand Partners (<a href="/m/brand-partners.php">how the program works</a>, <a href="/m/income-disclosure.php">income disclosure</a>).<?php else: ?>Direct at <?= esc($__siteHost) ?>.<?php endif; ?></td></tr>
    <tr><th>Press contact</th><td><a href="mailto:<?= esc($email) ?>"><?= esc($email) ?></a>, subject line "Press". We reply within one business day.</td></tr>
  </table>

  <h2 class="h2" style="margin-top:40px">Pictures</h2>
  <p class="lead">Bottle and box photographs, free to use in coverage of Upward.</p>
  <div class="press-pics">
    <?php foreach (product_lineup() as $e): $bottle = product_lineup_art($e); $pack = product_lineup_art($e, 'pack'); if ($bottle === '') continue; ?>
    <div class="press-pic"><img src="<?= esc($bottle) ?>" alt="<?= esc($e['name']) ?> bottle" loading="lazy"><b><?= esc($e['name']) ?></b><span><a href="<?= esc($bottle) ?>" target="_blank" rel="noopener">Bottle</a><?= $pack !== '' && $pack !== $bottle ? ' &middot; <a href="'.esc($pack).'" target="_blank" rel="noopener">Bottle and box</a>' : '' ?> &middot; <a href="/m/ingredients.php">Label</a></span></div>
    <?php endforeach; ?>
  </div>
  <p class="lead" style="margin-top:14px">Logo: <a href="/m/assets/og-upward.png" target="_blank" rel="noopener">Upward wordmark (PNG)</a>.</p>

  <h2 class="h2" style="margin-top:40px">What to link to</h2>
  <ul class="press-links">
    <li><a href="/m/ingredients.php">Every ingredient, every bottle</a>: the label transcribed, with its amounts and the Daily Value where it applies.</li>
    <li><a href="/m/learn.php">The articles</a>: what each ingredient is, the amount the studies used, who should ask a doctor first, with PubMed and NIH links.</li>
    <li><a href="/m/quality.php">Quality &amp; lab reports</a>: independent batch reports as each is published.</li>
  </ul>
</div></section>
<style>
.press-facts{width:100%;border-collapse:collapse;font-size:.98rem}.press-facts th{text-align:left;width:160px;padding:10px 12px 10px 0;color:var(--muted);font-weight:700;vertical-align:top;border-bottom:1px solid var(--line)}.press-facts td{padding:10px 0;border-bottom:1px solid var(--line);line-height:1.5}
.press-pics{display:grid;grid-template-columns:repeat(auto-fill,minmax(150px,1fr));gap:14px;margin-top:14px}
.press-pic{background:var(--paper);border:1px solid var(--line);border-radius:14px;padding:12px;text-align:center;font-size:.86rem}.press-pic img{width:100%;aspect-ratio:1;object-fit:contain;background:#fff;border-radius:10px;max-width:100%}.press-pic b{display:block;margin:8px 0 2px;font-family:var(--font-display)}.press-pic a{color:var(--gold-d);font-weight:700}
.press-links{padding-left:1.2rem;line-height:1.6}.press-links a{color:var(--gold-d);font-weight:700}.press-note{margin-top:20px;color:var(--muted);font-size:.9rem}
</style>
<?php require_once __DIR__.'/inc/footer.php'; ?>
