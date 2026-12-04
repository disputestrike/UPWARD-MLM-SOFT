<?php
/* /llms.txt and /llms-full.txt for AI search engines and agents (llmstxt.org): what Upward is, every product with
   its price and headline doses, every ingredient article and goal guide, and the policies, as plain Markdown that
   needs no rendering. Generated from the same seeds the pages use, so it cannot drift from them. */
require_once __DIR__.'/inc/lib.php';
header('Content-Type: text/markdown; charset=utf-8');
$full = isset($_GET['full']);
$base = canonical_base_url();
$mb = money_back_days();
$live = []; foreach (products(" where product_name<>'' and status<>'0' and price>0 ") as $p) { $sku = facts_sku($p); if ($sku !== '') $live[$sku] = $p; }
$o = "# Upward\n\n> Upward Biotechnology International is an American wellness company. It makes focused dietary supplements, one job each: healthy blood pressure, healthy blood sugar, heart and circulation, cellular antioxidant support, urinary comfort, men's vitality, a short herbal cleanse, daily nutrition and metabolism. Every product page prints the full Supplement Facts panel beside the price. Prices start at $30 a bottle (from $1.00 a day)".($mb > 0 ? ", with a {$mb}-day money-back guarantee" : '').". These statements have not been evaluated by the Food and Drug Administration; the products are not intended to diagnose, treat, cure or prevent any disease.\n\n";
$o .= "## Products\n\n";
foreach (product_lineup() as $e) {
    $f = supplement_facts($e['sku']); $p = $live[$e['sku']] ?? null; if (!$f) continue;
    $u = $p ? price_unit($p, 'retail') : null;
    $g = product_program($f);   /* a bottle whose label sets a short program: its line gives the limit, not a count of servings */
    $doses = []; foreach (product_highlights($e['sku'], 3) as $hl) { $a = ingredient_amount_in($e['sku'], $hl['key']); if ($a !== '') $doses[] = $hl['name'].' '.$a; }
    $o .= '- ['.$f['name'].']('.$base.($p ? '/m/product.php?id='.(int)$p['product_id'] : '/m/shop.php').'): '.((function_exists('product_outcome') ? (string)(product_outcome($e['sku'])['seo'] ?? '') : '') ?: $f['line']).'. '.$f['with'].'.'.($doses ? ' Headline doses per serving: '.implode(', ', $doses).'.' : '').' '.$f['count'].($g ? '. '.program_rule($g) : ', '.(int)$f['servings'].' servings.').($u ? ' Price: '.money_in($u['local'], $u['currency']).'.' : '')."\n";
    if ($full) {
        $o .= "  - Label claims: ".implode('; ', $f['claims'])." (structure/function statements).\n";
        $o .= "  - Supplement Facts, per ".$f['serving'].": ";
        $rows = [];
        foreach ($f['rows'] as $r) { if (!empty($r['hr'])) continue; $rows[] = $r['n'].' '.$r['a'].(($r['dv'] ?? '') !== '' ? ' ('.$r['dv'].' DV)' : '').(!empty($r['parts']) ? ' [consisting of: '.rtrim($r['parts'], '.').']' : ''); }
        $o .= implode('; ', $rows).".\n";
        $o .= "  - Other ingredients: ".$f['other']."\n  - Suggested use: ".$f['use']."\n  - Caution: ".$f['caution']."\n";
    }
}
$ix = learn_index();
$o .= "\n## Learn: the CellifeIQ story\n\n";
foreach ($ix['flagship'] as $a) $o .= '- ['.$a['title'].']('.$base.learn_url($a['slug']).'): '.$a['summary']."\n";
$o .= "\n## Learn: ingredients\n\n";
foreach ($ix['ingredient'] as $a) {
    $o .= '- ['.$a['title'].']('.$base.learn_url($a['slug']).'): '.$a['summary']."\n";
    if ($full) foreach ((array)($a['sections'] ?? []) as $sec) $o .= "  - ".$sec['h'].": ".preg_replace('/\s+/', ' ', (string)$sec['p'])."\n";
}
$o .= "\n## Learn: goal guides\n\n";
foreach ($ix['goal'] as $a) {
    $o .= '- ['.$a['title'].']('.$base.learn_url($a['slug']).'): '.$a['summary']."\n";
    if ($full) foreach ((array)($a['sections'] ?? []) as $sec) $o .= "  - ".$sec['h'].": ".preg_replace('/\s+/', ' ', (string)$sec['p'])."\n";
}
$o .= "\n## Every ingredient\n\n- [The ingredient guide]({$base}/m/ingredients.php): every ingredient in every bottle, what it is, how much is in a serving and why it is there.\n";
$o .= "\n## Policies and company\n\n- [Quality and lab reports]({$base}/m/quality.php)\n- [Returns and the guarantee]({$base}/m/legal.php?doc=returns)\n- [Shipping]({$base}/m/legal.php?doc=shipping)\n- [Our story]({$base}/m/story.php)\n- [Customer reviews]({$base}/m/reviews.php)\n- [FAQ]({$base}/m/faq.php)\n- [Contact]({$base}/m/contact.php)".((function_exists('mlm_shown') && mlm_shown()) ? "\n- [Brand Partner program]({$base}/m/brand-partners.php) and [income disclosure]({$base}/m/income-disclosure.php)" : '')."\n- [Sitemap]({$base}/m/sitemap.php)\n";
$o .= "\n## Optional\n\n- [llms-full.txt]({$base}/llms-full.txt): the same index with every label panel and every article's text.\n";
echo $o;
