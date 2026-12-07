<?php
/*
 * The line, bottle by bottle: one detailed card per bottle (its goal, outcome, key ingredients, claims, headline dose,
 * price, per-day cost and supply). It was the home page's "Start here" section; on 2026-10-21 the owner approved one
 * product section on the home page, so these cards moved to the shop's all-products view, unchanged in content.
 */

/* The live bottles in lineup order, flagship first, with the per-day price from the label's servings (none for a bottle
   whose label sets a short program: product_program()). Returns [$live, $minDay, $anyComingSoon]. */
function line_live_bottles(array $cards): array
{
    $live = []; $minDay = 0.0; $anyComingSoon = false;
    foreach ($cards as $c) {
        if (!is_array($c['row'])) { $anyComingSoon = true; continue; }
        $sku = facts_sku($c['row']); $f = $sku !== '' ? supplement_facts($sku) : null;
        $u = price_unit($c['row'], price_channel_current());
        $perDay = ($f && !product_program($f) && (int)$f['servings'] > 0 && $u['local'] > 0) ? $u['local'] / (int)$f['servings'] : 0.0;
        if ($perDay > 0 && ($minDay === 0.0 || $perDay < $minDay)) $minDay = $perDay;
        $live[] = ['row' => $c['row'], 'entry' => $c['entry'], 'sku' => $sku, 'facts' => $f, 'unit' => $u, 'perDay' => $perDay];
    }
    usort($live, static fn($a, $b) => (($b['sku'] === 'UPW-CELLIFEIQ-60') <=> ($a['sku'] === 'UPW-CELLIFEIQ-60')));
    return [$live, $minDay, $anyComingSoon];
}

/* "15-day supply" from the label's servings (one serving a day); '' when unknown. A bottle whose label sets a short
   program is not a supply of days: it shows the program instead ("program of up to 7 days"). */
function line_supply_days(?array $f): string
{
    $g = product_program($f);
    if ($g) return program_supply($g);
    $s = (int)($f['servings'] ?? 0);
    return $s > 0 ? $s.'-day supply' : '';
}

function line_feature_card_html(array $x, bool $wide, string $cur): string
{
    $row = $x['row']; $f = $x['facts']; $goal = product_goal($row); $o = product_outcome($x['sku']);
    $lead = product_lead_dose($x['sku']);
    $id = (int)$row['product_id']; $nm = esc((string)$row['product_name']); $flag = $x['sku'] === 'UPW-CELLIFEIQ-60';
    $h = '<article class="sd-feat'.($wide ? ' sd-feat-wide' : '').'" style="--pc:'.esc(pcolor($row)).'">'
       .($flag ? '<span class="scard-badge sd-feat-badge">Flagship</span>' : '')
       .'<a class="sd-feat-pic" href="/m/product.php?id='.$id.'">'.img_html(pphoto($row), ['alt' => (string)$row['product_name'].' bottle', 'sizes' => '320px', 'width' => 600, 'height' => 600]).'</a>'   /* drawn at most 320 px square (upward.css .sd-feat-pic): the 400 or 800 px WebP (m/inc/images.php) */
       .'<div class="sd-feat-copy"><span class="sd-code">'.esc($GLOBALS['GOAL_LABELS'][$goal] ?? ($f['line'] ?? 'Upward')).'</span>'
       .'<h3><a href="/m/product.php?id='.$id.'">'.$nm.'</a></h3>'
       .(!empty($f['line']) ? '<p class="sd-feat-label">'.esc((string)$f['line']).'</p>' : '')
       .'<p class="sd-feat-line">'.esc($o['outcome'] !== '' ? $o['outcome'] : (string)($f['line'] ?? '')).($o['outcome'] !== '' ? '<sup>&dagger;</sup>' : '').($wide && $o['lead'] !== '' ? ' '.esc($o['lead']) : '').'</p>';
    if (!empty($f['with'])) $h .= '<p class="sd-feat-with">'.esc((string)$f['with']).'.</p>';
    $claims = array_slice(array_values(array_filter((array)($f['claims'] ?? []))), 0, 3);
    if ($claims) { $h .= '<ul class="sd-feat-claims">'; foreach ($claims as $c) $h .= '<li>'.esc($c).'<sup>&dagger;</sup></li>'; $h .= '</ul>'; }
    /* the label's own words: an ingredient with its own printed amount, or the blend it sits in with the blend's total */
    if ($lead) $h .= '<p class="sd-feat-ing">'.esc((string)$lead['name']).' &middot; <b>'.esc((string)$lead['amount']).'</b> per serving</p>';
    $supply = line_supply_days($f);
    $h .= '<p class="sd-feat-price"><b>'.esc(money_in($x['unit']['local'], $x['unit']['currency'])).'</b>'.($x['perDay'] > 0 ? ' '.esc(money_in($x['perDay'], $cur)).' a day' : '').' &middot; '.esc((string)$f['count']).', '.(int)$f['servings'].' servings'.($supply !== '' ? ' &middot; '.esc($supply) : '').'</p>'
       .'<div class="sd-feat-acts">'.((function_exists('product_sold_out') && product_sold_out($row)) ? sold_out_button('btn') : '<a class="btn" href="/m/add.php?id='.$id.'">Add to bag</a>').'<a class="sd-link" href="/m/product.php?id='.$id.'#facts">Every ingredient and the Supplement Facts <span aria-hidden="true">&rsaquo;</span></a></div></div></article>';
    return $h;
}

/* The whole section: the flagship wide, a quiz tile, then every other bottle. */
function line_feature_section_html(array $live, string $cur, int $mbDays, string $quizPhoto): string
{
    $feats = array_values(array_filter($live, static fn($x) => $x['facts'] !== null));
    if (!$feats) return '';
    $h = '<section class="sd-band sd-dark sd-feats-sec" aria-labelledby="start-h"><div class="wrap">'
       .'<div class="sd-head2"><div><p class="eyebrow">Start here</p><h2 id="start-h">Start with the bottle built for you.</h2></div><div class="sd-head2-r"><p>One job per bottle, every ingredient named on the label'.($mbDays > 0 ? ', '.$mbDays.' days to feel it or your money back' : '').'.</p><a class="sd-link" href="/m/quiz.php">Not sure? Sixty seconds <span aria-hidden="true">&rsaquo;</span></a></div></div>'
       .'<div class="sd-feats">'.line_feature_card_html($feats[0], true, $cur)
       .'<a class="sd-feat sd-feat-photo" href="/m/quiz.php"'.($quizPhoto !== '' ? ' style="--bg:url(\''.esc($quizPhoto).'\')"' : '').'><span><b>Is '.esc((string)$feats[0]['row']['product_name']).' the right bottle for you?</b><em>Find your bottle in 60 seconds <span aria-hidden="true">&rarr;</span></em></span></a>';
    foreach (array_slice($feats, 1) as $x) $h .= line_feature_card_html($x, false, $cur);
    return $h.'</div></div></section>';
}
