<?php
declare(strict_types=1);

/*
 * The back of the bottle on the web: the Supplement Facts panel, the label text and the ingredient guide,
 * all read from database/seed/supplement_facts.php and database/seed/ingredients.php (transcribed from the
 * signed label proofs). Nothing here is editable in admin on purpose: what the site says must match the print.
 */

require_once __DIR__.'/ingredient_icons.php';

function facts_all(): array {
    static $all = null;
    if ($all === null) { $f = __DIR__.'/../../database/seed/supplement_facts.php'; $all = is_file($f) ? (array)require $f : []; }
    return $all;
}
function ingredients_all(): array {
    static $all = null;
    if ($all === null) { $f = __DIR__.'/../../database/seed/ingredients.php'; $all = is_file($f) ? (array)require $f : []; }
    return $all;
}
function supplement_facts(string $sku): ?array { return facts_all()[$sku] ?? null; }

/* The SKU of a product row; the lineup name is the fallback for rows entered without one. */
function facts_sku(array $p): string {
    foreach (['sku', 'product_code'] as $k) { $v = trim((string)($p[$k] ?? '')); if ($v !== '' && isset(facts_all()[$v])) return $v; }
    $name = strtolower(preg_replace('/[^a-z0-9]/i', '', (string)($p['product_name'] ?? '')));
    foreach (facts_all() as $sku => $f) if ($name !== '' && strtolower(preg_replace('/[^a-z0-9]/i', '', $f['name'])) === $name) return $sku;
    return '';
}
function ingredient_entry(string $key): ?array { $e = ingredients_all()[$key] ?? null; return $e ? $e + ['key' => $key] : null; }

/* The short program on a bottle's label, or null for a bottle taken daily. One field on the label record ('program' in
   database/seed/supplement_facts.php) marks a bottle whose label gives a few days of use and a wait before repeating
   instead of a daily serving; every page, card, email and the Smartship rules ask here, so none of them names a product.
   Takes a label record, a SKU or a catalogue row. Returns ['max_days' => 7, 'wait' => '6 to 8 weeks', 'take' => '...'].
   A short-program bottle is sold one-time only: no per-day price, no days of supply, no Smartship. */
function product_program(array|string|null $p): ?array {
    if ($p === null || $p === '' || $p === []) return null;
    if (is_string($p)) $f = supplement_facts($p);
    elseif (isset($p['rows'])) $f = $p;
    else { $sku = facts_sku($p); $f = $sku !== '' ? supplement_facts($sku) : null; }
    $g = $f['program'] ?? null;
    if (!is_array($g) || (int)($g['max_days'] ?? 0) <= 0) return null;
    return ['max_days' => (int)$g['max_days'], 'wait' => trim((string)($g['wait'] ?? '')), 'take' => trim((string)($g['take'] ?? ''))];
}
/* The label's schedule for a short-program bottle, in one plain sentence. */
function program_rule(array $g): string {
    return 'Take it for no more than '.(int)$g['max_days'].' days in a row'.((string)$g['wait'] !== '' ? ', then wait at least '.$g['wait'].' before repeating' : '').'.';
}
/* What a card shows for a short-program bottle where a daily bottle shows its days of supply. */
function program_supply(array $g): string { return 'program of up to '.(int)$g['max_days'].' days'; }

/* The guide entry for an ingredient as printed on the label, by its match words. Longer matches win. */
function ingredient_find(string $printed): ?array {
    $hay = ' '.strtolower($printed).' ';
    $best = null; $bestLen = 0;
    foreach (ingredients_all() as $key => $e) {
        foreach ((array)($e['match'] ?? []) as $m) {
            if ($m !== '' && strpos($hay, strtolower($m)) !== false && strlen($m) > $bestLen) { $best = $e + ['key' => $key]; $bestLen = strlen($m); }
        }
    }
    return $best;
}

/* The call-outs for a product: the curated highlight keys, in label order, capped. */
function product_highlights(string $sku, int $max = 4): array {
    $f = supplement_facts($sku); if (!$f) return [];
    $out = [];
    foreach ((array)($f['highlights'] ?? []) as $key) { $e = ingredient_entry($key); if ($e) $out[] = $e; if (count($out) >= $max) break; }
    return $out;
}

/* Every ingredient on the label with its amount and its guide entry (null when the guide has none). */
function product_ingredient_guide(string $sku): array {
    $f = supplement_facts($sku); if (!$f) return [];
    $seen = []; $out = [];
    $add = static function (string $printed, string $amount) use (&$seen, &$out): void {
        $e = ingredient_find($printed);
        $id = $e ? $e['key'] : strtolower($printed);
        if (isset($seen[$id])) return;
        $seen[$id] = true;
        $out[] = ['printed' => trim($printed), 'amount' => $amount, 'entry' => $e];
    };
    foreach ($f['rows'] as $r) {
        if (!empty($r['hr'])) continue;
        if (!empty($r['parts'])) { foreach (blend_parts($r) as $part) $add($part, ''); }
        else $add((string)$r['n'], (string)$r['a']);
    }
    return $out;
}

/* How many ingredient names the printed label carries, counted the way the guide splits a blend but without merging two
   printed forms of one ingredient (CellifeIQ prints 31 names; its guide shows 28 entries). The page says "all N" only
   when the guide shows every printed name. */
function product_label_ingredient_count(string $sku): int {
    $f = supplement_facts($sku); if (!$f) return 0;
    $n = 0;
    foreach ($f['rows'] as $r) {
        if (!empty($r['hr'])) continue;
        if (!empty($r['parts'])) $n += count(blend_parts($r));
        elseif (trim((string)$r['n']) !== '') $n++;
    }
    return $n;
}

/* Ingredients people search for, with the products that carry them: the strip at the top of the guide. */
function buzz_ingredients(): array {
    $out = [];
    foreach (ingredients_all() as $key => $e) {
        if (empty($e['buzz'])) continue;
        $in = [];
        foreach (facts_all() as $sku => $f) {
            $hit = in_array($key, (array)($f['highlights'] ?? []), true);
            if (!$hit) foreach ($f['rows'] as $r) { if (!empty($r['hr'])) continue; $t = (string)($r['n'] ?? '').' '.(string)($r['parts'] ?? ''); $m = ingredient_find($t); if ($m && $m['key'] === $key) { $hit = true; break; } }
            if ($hit) $in[] = ['sku' => $sku, 'name' => $f['name']];
        }
        if ($in) $out[] = $e + ['key' => $key, 'in' => $in];
    }
    /* the most searched first; the rest keep the guide's order */
    $first = ['nattokinase', 'nmn', 'glutathione', 'dihydroberberine', 'aged-garlic', 'citrus-bergamot', 'coq10', 'ashwagandha', 'tongkat-ali', 'benfotiamine', 'hibiscus', 'cranberry', 'nac', 'sulforaphane', 'methylcobalamin', 'mct'];
    $rank = array_flip($first);
    usort($out, static fn($a, $b) => ($rank[$a['key']] ?? 999) <=> ($rank[$b['key']] ?? 999));
    return $out;
}

/* The printed amount of one ingredient in one bottle ('' when it is not on that label, or only inside a blend). */
function ingredient_amount_in(string $sku, string $key): string {
    $f = supplement_facts($sku); if (!$f) return '';
    /* a blend's total is never an ingredient's own amount: "Tri-Glutathione Antioxidant Blend 465 mg" holds twenty
       ingredients, so it is not "465 mg of glutathione" (owner-approved accuracy fix, 2026-10-21) */
    foreach ($f['rows'] as $r) { if (!empty($r['hr']) || !empty($r['parts'])) continue; $m = ingredient_find((string)$r['n']); if ($m && $m['key'] === $key) return (string)$r['a']; }
    return '';
}

/* The ingredients one blend line consists of, one by one, as printed. A blend splits on its commas and on a last "and"
   before a capitalized name, never inside parentheses: "Prune Fruit Powder and Lactobacillus acidophilus" and
   "Papaya Fruit and Asian Pear" are two ingredients each. */
function blend_parts(array $row): array {
    $out = [];
    foreach (preg_split('/,\s*(?![^()]*\))|\s+and\s+(?=[A-Z])(?![^()]*\))/', rtrim((string)($row['parts'] ?? ''), '.')) ?: [] as $part) { $part = (string)preg_replace('/^and\s+/i', '', trim($part)); if ($part !== '') $out[] = $part; }
    return $out;
}
/* Whether a blend line lists an ingredient (by its guide key) among what it consists of. */
function blend_lists(array $row, string $key): bool {
    foreach (blend_parts($row) as $part) { $m = ingredient_find($part); if ($m && $m['key'] === $key) return true; }
    return false;
}
/* The blend an ingredient sits in on one label: that label row (n = the blend's printed name, a = the blend's total), or
   null when the ingredient is in no blend there. The total belongs to the blend, never to the ingredient. */
function ingredient_blend_in(string $sku, string $key): ?array {
    $f = supplement_facts($sku); if (!$f) return null;
    foreach ($f['rows'] as $r) { if (!empty($r['hr']) || empty($r['parts'])) continue; if (blend_lists($r, $key)) return $r; }
    return null;
}
/* How a call-out states an ingredient's amount on one bottle, in the label's own terms. Returns [amount, blend line]:
     ['35 mg', '']   the ingredient has its own printed line;
     ['', 'In the 465 mg Tri-Glutathione Antioxidant Blend']   it is listed inside a blend, so it is shown as part of that
                     blend by the blend's printed name and total, and never with the total as its own amount;
     ['210 mg', '']  the call-out is a blend in its own right (Thrive's 42-fruit blend), so the total is its own;
     ['', '']        it is not on this label. */
function highlight_amount(string $sku, string $key): array {
    $own = ingredient_amount_in($sku, $key);
    if ($own !== '') return [$own, ''];
    $blend = ingredient_blend_in($sku, $key);
    if ($blend) return ['', 'In the '.$blend['a'].' '.$blend['n']];
    foreach ((array)(supplement_facts($sku)['rows'] ?? []) as $r) { if (!empty($r['hr']) || empty($r['parts'])) continue; $m = ingredient_find((string)$r['n']); if ($m && $m['key'] === $key) return [(string)$r['a'], '']; }
    return ['', ''];
}
/* The headline doses a result lists for a bottle, as [[name, amount]], by the same rule as the call-out cards: an
   ingredient with its own printed line gives that amount ("35 mg"); one listed inside a blend gives the blend by its
   printed name and total ("in the 465 mg Tri-Glutathione Antioxidant Blend"), never a bare "in the blend" and never the
   total as its own; a call-out that is a blend in its own right gives its total. One not on the label is left out. */
function product_doses(string $sku, int $max = 3): array {
    $out = [];
    foreach (product_highlights($sku, $max) as $h) {
        [$a, $in] = highlight_amount($sku, $h['key']);
        if ($a !== '' || $in !== '') $out[] = [(string)$h['name'], $a !== '' ? $a : lcfirst($in)];
    }
    return $out;
}

/* The owner-supplied ingredient-level evidence for a bottle (database/seed/evidence.php), or null. */
function evidence_for(string $sku): ?array {
    static $all = null;
    if ($all === null) { $f = __DIR__.'/../../database/seed/evidence.php'; $all = is_file($f) ? (array)require $f : []; }
    return $all[$sku] ?? null;
}

/* Whether the label carries any blend (a line whose ingredients share one total). */
function facts_has_blend(?array $f): bool {
    foreach ((array)($f['rows'] ?? []) as $r) if (empty($r['hr']) && !empty($r['parts'])) return true;
    return false;
}

/* The headline dose to show for a bottle, in the label's own words: the first highlighted ingredient with its own printed
   amount; otherwise the first blend, by its printed name and total (never credited to one ingredient). Null when neither. */
function product_lead_dose(string $sku, int $max = 3): ?array {
    $f = supplement_facts($sku); if (!$f) return null;
    $hls = product_highlights($sku, $max);
    foreach ($hls as $hl) { $a = ingredient_amount_in($sku, $hl['key']); if ($a !== '') return $hl + ['amount' => $a, 'blend' => false]; }
    foreach ($f['rows'] as $r) {
        if (!empty($r['hr']) || empty($r['parts'])) continue;
        $first = $hls[0] ?? ['key' => '', 'what' => '', 'why' => ''];
        return ['key' => (string)$first['key'], 'name' => (string)$r['n'], 'amount' => (string)$r['a'], 'what' => (string)($first['what'] ?? ''), 'why' => (string)($first['why'] ?? ''), 'blend' => true];
    }
    return null;
}

/* "$1.00 a day" from the price and the servings on the label; '' when either is unknown, and for a bottle whose label
   sets a short program (it is not taken daily, so it has no price per day). */
function price_per_day(float $price, ?array $f, string $currency = ''): string {
    if (product_program($f)) return '';
    $servings = (int)($f['servings'] ?? 0);
    if ($price <= 0 || $servings <= 0) return '';
    $perDay = $price / $servings;
    $txt = function_exists('money_in') && $currency !== '' ? money_in($perDay, $currency) : '$'.number_format($perDay, 2);
    return $txt.' a day';
}

/* ---------- rendering ---------- */

function facts_panel_html(array $f, string $id = ''): string {
    $e = static fn($s) => htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
    $h = '<div class="sf"'.($id !== '' ? ' id="'.$e($id).'"' : '').' role="table" aria-label="Supplement Facts for '.$e($f['name']).'">';
    $h .= '<div class="sf-h">Supplement Facts</div>';
    $h .= '<div class="sf-serv">Serving Size '.$e($f['serving']).'<br>Servings Per Container '.(int)$f['servings'].'</div>';
    $h .= '<div class="sf-thick"></div><div class="sf-row sf-head"><span>Amount Per Serving</span><span>%Daily Value</span></div>';
    foreach ($f['rows'] as $r) {
        if (!empty($r['hr'])) { $h .= '<div class="sf-thick sf-mid"></div>'; continue; }
        $dv = (string)($r['dv'] ?? '');
        $h .= '<div class="sf-row"><span class="sf-n">'.$e($r['n']).(!empty($r['note']) ? '<small>'.$e($r['note']).'</small>' : '').'</span><span class="sf-a">'.$e($r['a']).'</span><span class="sf-dv">'.($dv === '' ? '†' : $e($dv)).'</span></div>';
        if (!empty($r['parts'])) $h .= '<div class="sf-parts">Consisting of: '.$e($r['parts']).'</div>';
    }
    $h .= '<div class="sf-thick"></div><div class="sf-foot">† Daily Value not established.</div>';
    $h .= '<div class="sf-other"><b>Other ingredients:</b> '.$e($f['other']).'</div>';
    if (!empty($f['allergen'])) $h .= '<div class="sf-other"><b>Allergen warning:</b> '.$e($f['allergen']).'</div>';
    return $h.'</div>';
}

function highlights_html(string $sku, int $max = 4): string {
    $list = product_highlights($sku, $max); if (!$list) return '';
    $e = static fn($s) => htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
    /* a bottle's own "why" line for a card, where its approved page words one ingredient its own way (product_pages.php
       hl_why: CardioFlow's aged garlic and CoQ10, PressBalance's aged garlic, MaxDetox's psyllium). The guide entry is
       shared by every bottle that carries the ingredient and by its Learn page, so the bottle's wording lives with the
       bottle and prints on its own page only (final pass item 2) */
    $ownWhy = (array)(product_outcome($sku)['hl_why'] ?? []);
    $h = '<div class="hl" aria-label="Ingredient highlights">';
    foreach ($list as $entry) {
        /* the amount beside the name is the ingredient's own printed amount; an ingredient listed inside a blend is shown
           as part of that blend instead (the label gives the blend one total, not each ingredient an amount) */
        [$a, $in] = highlight_amount($sku, $entry['key']);
        $h .= '<div class="hl-card'.(!empty($entry['buzz']) ? ' is-buzz' : '').'">'.ingredient_card_picture_html($entry['key'], $entry['name'], 'hl-photo').'<div class="hl-top"><b>'.$e($entry['name']).'</b>'.($a !== '' ? '<span class="hl-amt">'.$e($a).'</span>' : '').'</div>';
        if ($in !== '') $h .= '<span class="hl-amt hl-in" style="white-space:normal">'.$e($in).'</span>';
        if (!empty($entry['buzz'])) $h .= '<span class="hl-tag">Popular</span>';
        $la = function_exists('learn_for_ingredient') ? learn_for_ingredient($entry['key']) : null;
        $__pn = (string)(supplement_facts($sku)['name'] ?? ''); $__why = is_string($ownWhy[$entry['key']] ?? null) && trim($ownWhy[$entry['key']]) !== '' ? trim($ownWhy[$entry['key']]) : ingredient_text_for((string)$entry['why'], $__pn);
        $h .= '<p class="hl-what">'.$e(ingredient_text_for((string)$entry['what'], $__pn)).'</p><p class="hl-why">'.$e($__why).'</p>'.($la ? '<a class="hl-more" href="'.$e(learn_url($la['slug'])).'">Read the full story <span aria-hidden="true">&rsaquo;</span></a>' : '').'</div>';
    }
    return $h.'</div>';
}

/* An ingredient's text as it reads on one product's page: the guide is shared by the whole line, so a sentence that
   names a different Upward product ("PressBalance is standardised to...") is left out on every other product's page. */
function ingredient_text_for(string $text, string $productName): string {
    if ($text === '' || $productName === '') return $text;
    $others = [];
    foreach (facts_all() as $f) { $n = (string)($f['name'] ?? ''); if ($n !== '' && strcasecmp($n, $productName) !== 0) $others[] = preg_quote($n, '/'); }
    if (!$others) return $text;
    $keep = [];
    foreach (preg_split('/(?<=[.!?]|[.!?]†)\s+/u', $text) ?: [$text] as $sentence) if (!preg_match('/\b('.implode('|', $others).')\b/i', $sentence)) $keep[] = $sentence;
    return $keep ? implode(' ', $keep) : $text;
}

/* Does this text name an Upward bottle other than $productName? A product page talks about its own bottle only, so a
   guide question that brings in another bottle ("with Thrive and PrimeMax") stays on the guide, off the product page. */
function names_other_bottle(string $text, string $productName): bool {
    foreach (facts_all() as $f) {
        $n = (string)($f['name'] ?? '');
        if ($n !== '' && strcasecmp($n, $productName) !== 0 && preg_match('/\b'.preg_quote($n, '/').'\b/i', $text)) return true;
    }
    return false;
}

/* Is this guide question one a shopper-facing page should print? A question that names a medicine or a condition, or
   that raises a use only to answer "we make no claim", reads as the very claim it denies, and it feeds the FAQ data
   search engines read. The label's own caution is printed separately as "Can I take it with my medication?". */
function faq_shopper_ok(string $q, string $a = ''): bool {
    if (preg_match('/\b(metformin|statins?|warfarin|blood thinners?|insulin|prescri\w*|medicines?|medications?|drugs?)\b|\b(treat|treats|cure|cures|infections?|disease|diagnos\w*|heart failure|diabet\w*|hypertens\w*)\b|which monitor|hangover|whitening|hay.?fever/i', $q)) return false;
    if (preg_match('/we make no (such )?claim/i', $a)) return false;
    return true;
}

function ingredient_guide_html(string $sku): string {
    $rows = product_ingredient_guide($sku); if (!$rows) return '';
    $productName = (string)(supplement_facts($sku)['name'] ?? '');
    $e = static fn($s) => htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
    $h = '<div class="ig">';
    foreach ($rows as $r) {
        $entry = $r['entry'];
        if (!$entry) continue;   /* an ingredient with no guide entry is on the Supplement Facts panel beside this; a row that only says so adds nothing */
        $entry['what'] = ingredient_text_for((string)$entry['what'], $productName); $entry['why'] = ingredient_text_for((string)$entry['why'], $productName);
        $title = $entry['name'];
        $h .= '<details class="ig-item"><summary><span>'.$e($title).'</span>'.($r['amount'] !== '' ? '<em>'.$e($r['amount']).'</em>' : '').'</summary><div class="ig-body">';
        if ($entry) {
            if (strcasecmp($entry['name'], $r['printed']) !== 0) $h .= '<p class="ig-printed">On the label: '.$e($r['printed']).'</p>';
            $h .= '<p>'.$e($entry['what']).'</p>'.($entry['why'] !== '' ? '<p class="ig-why">'.$e($entry['why']).'</p>' : '');
            if (!empty($entry['ref'])) $h .= '<p class="ig-ref">Read more: <a href="'.$e($entry['ref'][1]).'" rel="noopener nofollow" target="_blank">'.$e($entry['ref'][0]).'</a></p>';
        } else {
            $h .= '<p>As printed on the label.</p>';
        }
        $h .= '</div></details>';
    }
    return $h.'</div>';
}

function label_text_html(array $f): string {
    $e = static fn($s) => htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
    $h = '<div class="lt">';
    $h .= '<h3>Suggested use</h3><p>'.$e($f['use']).'</p>';
    $h .= '<h3>Caution</h3><p>'.$e($f['caution']).'</p>';
    $h .= '<p class="lt-keep">Keep out of the reach of children. Do not use if the safety seal is damaged or missing. Store in a cool, dry place.</p>';
    if (!empty($f['seals'])) { $h .= '<h3>On the label</h3><ul class="lt-seals">'; foreach ($f['seals'] as $s) $h .= '<li>'.$e($s).'</li>'; $h .= '</ul>'; }
    /* the company name only: the website shows no street address (owner, 2026-12-04); the printed bottle keeps its own */
    $h .= '<p class="lt-for">Manufactured for and distributed by '.$e(trim(strtok((string)$f['for'], ','))).'. '.$e($f['count']).'. Dietary supplement.</p>';
    return $h.'</div>';
}

function claims_html(array $f): string {
    $e = static fn($s) => htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
    if (empty($f['claims'])) return '';
    $h = '<ul class="pd-claims" aria-label="What it supports">';
    foreach ($f['claims'] as $c) $h .= '<li>'.$e($c).'<sup>†</sup></li>';
    return $h.'</ul>';
}

/* Products that share a headline ingredient with this one (CoQ10 ties PressBalance to CardioFlow, zinc ties
   PrimeMax to CellifeIQ); when nothing is shared, the next bottles in the line. Live rows only. */
/* Two bottles whose printed labels say not to take them together: one label's caution warns against other supplements
   "which contain high levels of" an ingredient, and the other label carries it. OnFire's caution names elemental
   chromium, and GlucoseMax carries 200 mcg of it (OnFire's re-check, 2026-12-09: GlucoseMax led OnFire's "Bottles that
   go with this one", with Add to bag, and each was the other's quiz pairing). Any amount counts. */
function label_caution_clash(string $a, string $b): bool {
    foreach ([[$a, $b], [$b, $a]] as [$warns, $carries]) {
        if (!preg_match_all('/\bhigh (?:levels|amounts|doses) of (?:elemental )?([a-z]+)/i', (string)(supplement_facts($warns)['caution'] ?? ''), $m)) continue;
        foreach ((array)(supplement_facts($carries)['rows'] ?? []) as $r)
            foreach ($m[1] as $ing) if (is_array($r) && preg_match('/\b'.preg_quote($ing, '/').'\b/i', (string)($r['n'] ?? ''))) return true;
    }
    return false;
}

function related_products(string $sku, int $max = 3): array {
    $mine = array_map(static fn($h) => $h['key'], product_highlights($sku, 6));
    /* never a bottle either printed label warns against taking with this one (label_caution_clash() above) */
    $live = []; foreach (products(" where product_name<>'' and status<>'0' and price>0 ") as $p) { $s = facts_sku($p); if ($s !== '' && $s !== $sku && !label_caution_clash($sku, $s)) $live[$s] = $p; }
    $scored = [];
    foreach ($live as $s => $p) {
        $theirs = array_map(static fn($h) => $h['key'], product_highlights($s, 6));
        $scored[$s] = count(array_intersect($mine, $theirs));
    }
    arsort($scored);
    $out = [];
    foreach ($scored as $s => $score) { if ($score > 0) $out[] = $live[$s]; if (count($out) >= $max) break; }
    if (count($out) < $max) foreach (product_lineup() as $e) { if (count($out) >= $max) break; if (isset($live[$e['sku']]) && !in_array($live[$e['sku']], $out, true)) $out[] = $live[$e['sku']]; }
    return $out;
}

/* BreadcrumbList structured data from [label => url] pairs. */
function breadcrumb_ld(array $trail): string {
    $base = canonical_base_url(); $items = []; $i = 1;
    foreach ($trail as $label => $url) $items[] = ['@type' => 'ListItem', 'position' => $i++, 'name' => $label, 'item' => $base.$url];
    return '<script type="application/ld+json">'.json_encode(['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => $items], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP).'</script>';
}

/* The outcome lines (database/seed/outcomes.php): one promise, one outcome and one lead per bottle, one line per goal,
   written from the printed claims. The customer is the subject of the line; the label is the proof under it. */
function outcomes_all(): array {
    static $o = null;
    if ($o === null) { $f = __DIR__.'/../../database/seed/outcomes.php'; $o = is_file($f) ? (array)require $f : []; $o += ['products' => [], 'pages' => [], 'goals' => []]; }
    return $o;
}
function product_outcome(string $sku): array {
    $p = (outcomes_all()['products'][$sku] ?? []) + (outcomes_all()['pages'][$sku] ?? []);
    return $p + ['promise' => '', 'outcome' => '', 'lead' => '', 'band' => '', 'expect' => [], 'feel' => [], 'seo' => '', 'story' => [], 'compare' => [], 'science' => [], 'sku' => $sku,
        /* the outcome-page blocks (database/seed/product_pages.php header; SPEC 2026-12-08): empty on a bottle not yet converted */
        'eyebrow' => '', 'pd_head' => '', 'pd_points' => [], 'chips' => [], 'key' => [], 'who' => [], 'does' => [], 'timeline' => [], 'faq' => [], 'seo_desc' => '', 'hl_why' => []];
}

/* Approved product-page copy as HTML, for every field of the outcome-page blocks (key, who, does, timeline, faq, chips,
   eyebrow). Everything is escaped first; then "**words**" becomes bold, the dagger † becomes <sup>&dagger;</sup>, and each
   "(PMID n)" or "(PMID n, m)" marker becomes small PubMed links: "(see the study)" for one study, "(see study 1, study 2)"
   for several (each link a word and its number, wide enough to tap: a lone digit was a 5 px target). A marker that shares
   its parenthesis with a source, set off by a comma, links the same way and keeps the rest: "(J Nutr 2001, PMID 11238795)"
   prints "(J Nutr 2001, see the study)", "(PMID 24723963, full text)" prints "(see the study, full text)" (final pass
   item 3). Any other reference, such as "(EU Register, Regulation (EU) 432/2012)", stays plain text. Nothing else is
   markup, so new copy is never echoed unescaped. */
function pd_rich(string $text): string {
    $h = htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
    /* a number and its unit stay on one line ("CoQ10 2.5 mg", "286% DV", "22.41 mmHg"): a phone broke "2.5" from "mg". A
       span, so the text itself keeps its plain space (OnFire's re-check, 2026-12-09; mmHg, PressBalance's re-check) */
    $h = (string)preg_replace('/(?<![\w.,])(\d[\d,]*(?:\.\d+)?%?) (mg|mcg|g|kg|cm|ml|mmHg|IU|FU|CFU|DV)\b/u', '<span class="pd-nw">$1 $2</span>', $h);
    $h = (string)preg_replace('/\*\*(?=\S)(.+?)(?<=\S)\*\*/u', '<b>$1</b>', $h);
    $h = str_replace("\u{2020}", '<sup>&dagger;</sup>', $h);
    /* the parenthesis: a source before the marker ending in a comma ($m[1]), the ids ($m[2]), a comma and words after them ($m[3]) */
    return (string)preg_replace_callback('/\(((?:[^()]*?,\s*)?)PMIDs? (\d{4,9}(?:\s*(?:,|;|and)\s*\d{4,9})*)((?:\s*,[^()]*)?)\)/u', static function (array $m): string {
        $ids = array_values(array_filter(preg_split('/\s*(?:,|;|and)\s*/', $m[2]) ?: [], 'strlen'));
        $link = static fn(string $id, string $label): string => '<a class="pd-cite" href="https://pubmed.ncbi.nlm.nih.gov/'.(int)$id.'/" target="_blank" rel="noopener nofollow" title="PubMed '.(int)$id.'">'.$label.'</a>';
        if (count($ids) === 1) return '('.$m[1].$link($ids[0], 'see the study').$m[3].')';
        $links = []; foreach ($ids as $i => $id) $links[] = $link($id, 'study '.($i + 1));
        return '('.$m[1].'see '.implode(', ', $links).$m[3].')';
    }, $h);
}
function goal_line(string $goal): string { return (string)(outcomes_all()['goals'][$goal] ?? ''); }

/* ---------- published research on the ingredients (database/seed/ingredient_studies.php) ----------
   Published human studies of the ingredients, each checked against its PubMed record. The page shows, the way Seed shows
   its trials, what each study found, who took part, the amount studied, how long, what was measured, and the PubMed link. */
function ingredient_studies_all(): array {
    static $all = null;
    if ($all === null) { $f = __DIR__.'/../../database/seed/ingredient_studies.php'; $all = is_file($f) ? (array)require $f : []; }
    return $all;
}
function ingredient_study(string $key): ?array { $s = ingredient_studies_all()[$key] ?? null; return is_array($s) && !empty($s['pmid']) ? $s : null; }

/* A study a page may show: on file with its PubMed id, a main result that held for the form (not 'null'), and run in
   people without a diagnosis (not 'patients': citing a patient study on a supplement page reads as a disease claim). */
/* A journal whose name carries a condition ("Journal of Hypertension", "Diabetes, Obesity and Metabolism") or a heart
   procedure ("Cardiovascular Revascularization Medicine", where the AFA stem cell trial ran) is cited by its year alone;
   the PubMed link carries the rest. '' when the name should not print. */
function journal_shown(string $journal): string {
    return preg_match('/hypertens|diabet|obes|cancer|oncolog|tumou?r|heart fail|infect|disease|\bdis\b|revasc/i', $journal) ? '' : $journal;
}

function study_shown($study): bool {
    return is_array($study) && !empty($study['pmid']) && empty($study['null']) && empty($study['patients']);
}

/* The studies for a product's highlighted ingredients, in label order: [['entry'=>guide entry,'amount'=>in the bottle,'study'=>record,'group'=>''], ...] */
function product_research(string $sku, int $max = 6): array {
    /* a bottle that names the studies behind its page (database/seed/product_pages.php 'science') shows those, in that
       order; a card shows the amount studied, never the bottle's amount beside it (no dose-match: owner, 2026-12-04) */
    $science = function_exists('product_outcome') ? (array)(product_outcome($sku)['science'] ?? []) : [];
    if ($science) return product_research_rows($sku, $science);
    $out = [];
    foreach (product_highlights($sku, 6) as $entry) {
        $study = ingredient_study((string)$entry['key']);
        if (!study_shown($study)) continue;   /* any dose (owner, 2026-12-04); never a null result or a patient study */
        $out[] = ['entry' => $entry, 'amount' => ingredient_amount_in($sku, (string)$entry['key']), 'study' => $study, 'group' => ''];
        if (count($out) >= $max) break;
    }
    return $out;
}

/* The rows for a bottle's own 'science': a flat list of study keys, or a map of group label => list of keys (the outcome
   pages group their studies: "Skin" => [...], "Energy" => [...]). Each row carries its 'group' ('' in a flat list). A study
   that is not shown (a null result, a patient study, no PubMed id) is skipped; the list runs to eighteen cards. */
function product_research_rows(string $sku, array $science): array {
    $out = [];
    foreach (array_is_list($science) ? ['' => $science] : $science as $group => $keys) {
        foreach (is_array($keys) ? $keys : [$keys] as $key) {
            if (!is_string($key)) continue;
            $study = ingredient_study($key); if (!study_shown($study)) continue;
            $ing = (string)($study['ingredient'] ?? $key);   /* a branded ingredient's study names the guide entry it belongs to (Opitac®: glutathione) */
            $entry = ['key' => $key] + (ingredients_all()[$ing] ?? []) + ['name' => $ing];
            if (!empty($study['name'])) $entry['name'] = (string)$study['name'];
            $amount = isset(ingredients_all()[$ing]) ? ingredient_amount_in($sku, $ing) : '';
            $out[] = ['entry' => $entry, 'amount' => $amount, 'study' => $study, 'group' => is_string($group) ? trim($group) : ''];
            if (count($out) >= 18) return $out;   /* a page's science list runs to eighteen studies */
        }
    }
    return $out;
}

/* The longest-running study among a product's highlighted ingredients, as "12 weeks"; '' when there is none. */
function product_research_window(string $sku): string {
    $best = ''; $bestDays = 0;
    foreach (product_research($sku, 6) as $r) {
        $days = (int)($r['study']['days'] ?? 0);
        if ($days > $bestDays && (string)($r['study']['duration'] ?? '') !== '') { $bestDays = $days; $best = (string)$r['study']['duration']; }
    }
    return $best;
}

/* The number of published studies a bottle's own copy says are behind it (its key band: "19 published human studies
   behind its ingredients"), 0 when it says none. The buy box's link to the studies gives that number, and where it is more
   than the bottle's study cards (the others are linked line by line in its copy) the cards' fold says "See N more studies"
   rather than "See all": OnFire's link said 11, two screens above the key band's 19 (re-check, 2026-12-09). */
function pd_studies_stated(string $sku): int {
    $key = function_exists('product_outcome') ? product_outcome($sku)['key'] : [];
    $text = '';
    if (is_array($key)) array_walk_recursive($key, static function ($v) use (&$text): void { if (is_string($v)) $text .= "\n".$v; });
    return preg_match_all('/\b(\d+) published (?:human )?studies\b/i', $text, $m) ? max(array_map('intval', $m[1])) : 0;
}

/* $rows: the rows to print (product_research_rows()), for a test; null reads the bottle's own. */
function research_html(string $sku, string $productName, ?array $rows = null): string {
    $rows = $rows ?? product_research($sku, 6);
    if (!$rows) return '';
    $e = static fn($s) => htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
    /* grouped studies (an outcome page's 'science' map): each group's name is an h3 and its cards' titles h4, so the
       outline says which group a card belongs to; the grid runs two wide on a computer (upward.css section 34) */
    $grouped = (bool)array_filter($rows, static fn($r) => trim((string)($r['group'] ?? '')) !== '');
    $ct = $grouped ? 'h4' : 'h3';
    /* the science behind the formula, the way Seed shows its trials: the ingredient, the study, what it found, and the
       PubMed record (owner, 2026-12-04: lead with the science, any dose, no hedging) */
    $h = '<section class="pd-research" id="research" aria-labelledby="research-h"><div class="wrap">'
       . '<div class="sec-head"><p class="sub">The science</p><h2 class="h2" id="research-h">The research behind '.$e($productName).'</h2></div>'
       . '<p class="pd-research-lead">Clinically studied ingredients, in published human studies. Every study links to its PubMed record.</p>'
       . '<div class="pd-research-grid'.($grouped ? ' is-grouped' : '').'" id="researchGrid">';
    /* a phone shows the first two studies and "See all N studies" for the rest (mobile build, 2026-12-07: the section ran
       to 2,600-5,000 px there); a computer or tablet shows every one, as before (upward.css section 34) */
    $group = '';
    foreach ($rows as $ri => $r) {
        /* grouped studies: the group's name over its cards, across the grid; a group that starts after the first two
           cards folds with them on a phone */
        $g = trim((string)($r['group'] ?? ''));
        if ($g !== '' && $g !== $group) $h .= '<div class="pd-research-group'.($ri >= 2 ? ' pd-study-more' : '').'"><h3>'.pd_rich($g).'</h3></div>';
        $group = $g;
        $s = $r['study']; $name = trim((string)preg_replace('/\s*\(.*?\)/', '', (string)$r['entry']['name']));
        $h .= '<article class="pd-study'.($ri >= 2 ? ' pd-study-more' : '').'"><'.$ct.'>'.$e($name).'</'.$ct.'>'
            . (trim((string)($s['found'] ?? '')) !== '' ? '<p class="pd-study-found">'.$e($s['found']).'<sup>&dagger;</sup></p>' : '')
            . '<dl>'
            . '<div><dt>Kind of study</dt><dd>'.$e($s['design']).'</dd></div>'
            . '<div><dt>Who took part</dt><dd>'.$e($s['participants']).'</dd></div>'
            . '<div><dt>Amount studied</dt><dd>'.$e($s['dose']).'</dd></div>'
            . '<div><dt>How long</dt><dd>'.$e($s['duration']).'</dd></div>'
            . '<div><dt>What was measured</dt><dd>'.$e($s['measured']).'</dd></div>'
            . '</dl><p class="pd-study-ref">'.(journal_shown((string)$s['journal']) !== '' ? $e($s['journal']).', ' : '').(int)$s['year'].'. <a href="https://pubmed.ncbi.nlm.nih.gov/'.(int)$s['pmid'].'/" rel="noopener nofollow" target="_blank">Read the study on PubMed</a></p></article>';
    }
    $h .= '</div>';
    if (count($rows) > 2) {
        /* a bottle whose copy states more studies than its cards links the rest in its copy: the fold shows how many more
           cards it opens, never "all" (pd_studies_stated() above) */
        $more = count($rows) - 2;
        $label = pd_studies_stated($sku) > count(product_research($sku, 6)) ? 'See '.$more.' more stud'.($more === 1 ? 'y' : 'ies') : 'See all '.count($rows).' studies';
        $h .= '<button type="button" class="btn btn-out pd-research-all" aria-expanded="false" aria-controls="researchGrid">'.$label.'</button>';
    }
    /* the page shows the lead studies; the Science page carries every one, so the counts never read as a contradiction */
    if (is_file(__DIR__.'/../standard.php')) {
        $slug = strtolower((string)preg_replace('/[^a-z0-9]/i', '', (string)(supplement_facts($sku)['name'] ?? $productName)));   /* the Science page's anchor, from the label name */
        $h .= '<p class="pd-research-more"><a href="/m/standard.php#studies-'.$e($slug).'">Every '.$e($productName).' study, on the Science page <span aria-hidden="true">&rsaquo;</span></a></p>';
    }
    $h .= '</div></section>';
    return $h;
}

/* The parts of a product's stored description the page shows on its own: the opening sentence(s) ('pitch'), the bullets
   under "What it supports" ('supports'), and up to four titled points from "How the formula works", or from "Core
   ingredients" when the description has no such section ('cards' => [[title, text], ...]). The description is the text
   written in Admin > Products (and by the product-copy migrations); this only reads it. */
function product_copy_parts(string $description): array {
    $out = ['pitch' => '', 'supports' => [], 'cards' => []];
    $clean = static fn(string $t): string => trim(str_replace('**', '', rtrim(trim($t), '*')));
    $section = 'lead'; $lead = []; $works = []; $core = [];
    foreach (preg_split('/\R/u', html_entity_decode(strip_tags($description), ENT_QUOTES, 'UTF-8')) ?: [] as $line) {
        $line = trim($line);
        if ($line === '') continue;
        if (preg_match('/^#{1,3}\s*(.+)$/u', $line, $m)) {
            $h = strtolower($m[1]);
            $section = strpos($h, 'support') !== false ? 'supports' : (strpos($h, 'how the formula') !== false ? 'works' : (strpos($h, 'core ingredient') !== false ? 'core' : 'other'));
            continue;
        }
        if ($section === 'lead') { if ($line[0] !== '-') $lead[] = $clean($line); continue; }
        if (!preg_match('/^[-*]\s+(.*)$/u', $line, $m)) continue;
        if ($section === 'supports') { $out['supports'][] = $clean($m[1]); continue; }
        if (($section === 'works' || $section === 'core') && preg_match('/^\*\*(.+?)\*\*[:,]?\s*(.*)$/u', $m[1], $mm)) {
            $card = [trim($mm[1], " :,"), $clean($mm[2])];
            if ($card[0] === '' || $card[1] === '') continue;
            if ($section === 'works') $works[] = $card; else $core[] = $card;
        }
    }
    $out['pitch'] = (string)($lead[0] ?? '');
    if (isset($lead[1]) && strlen($out['pitch']) + strlen($lead[1]) <= 200) $out['pitch'] .= ' '.$lead[1];
    $out['cards'] = array_slice(count($works) >= 2 ? $works : $core, 0, 4);
    return $out;
}

/* A stored description without its "What it supports" and "How the formula works" sections, for the About section of
   the product page: those two are already printed above it, as the benefits list and the banner cards. Everything else
   (the opening, the core ingredients, why the product, directions, warnings) is kept, in order. */
function product_description_rest(string $description): string {
    $out = []; $skip = false;
    foreach (preg_split('/\R/u', $description) ?: [] as $line) {
        if (preg_match('/^\s*#{1,3}\s*(.+)$/u', $line, $m)) {
            $h = strtolower($m[1]);
            $skip = strpos($h, 'support') !== false || strpos($h, 'how the formula') !== false;
            if ($skip) continue;
        }
        /* the stored text ends with the FDA statement (feeds and emails need it); the page prints it once, under the
           facts, keyed with the dagger, so a claim's closing asterisk becomes that dagger here ('**bold**' is left alone) */
        if (preg_match('/^\s*[*\x{2020}]?\s*These statements have not been evaluated by the Food and Drug Administration/u', $line)) continue;
        if (!$skip) $out[] = (string)preg_replace('/(?<=[^\s*])\*(?=\s|$)/u', "\u{2020}", $line);
    }
    return implode("\n", $out);
}
