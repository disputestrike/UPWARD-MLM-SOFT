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
        if (!empty($r['parts'])) { foreach (preg_split('/,\s*(?![^()]*\))/', rtrim((string)$r['parts'], '.')) as $part) { $part = preg_replace('/^and\s+/i', '', trim($part)); if ($part !== '') $add($part, ''); } }
        else $add((string)$r['n'], (string)$r['a']);
    }
    return $out;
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

/* "$1.00 a day" from the price and the servings on the label; '' when either is unknown. */
function price_per_day(float $price, ?array $f, string $currency = ''): string {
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
    $f = supplement_facts($sku);
    $amount = static function (array $entry) use ($f): string {
        foreach ($f['rows'] as $r) { if (!empty($r['hr'])) continue; $m = ingredient_find((string)$r['n']); if ($m && $m['key'] === $entry['key']) return (string)$r['a']; }
        return '';
    };
    $h = '<div class="hl" aria-label="Ingredient highlights">';
    foreach ($list as $entry) {
        $a = $amount($entry);
        $h .= '<div class="hl-card'.(!empty($entry['buzz']) ? ' is-buzz' : '').'">'.ingredient_card_picture_html($entry['key'], $entry['name'], 'hl-photo').'<div class="hl-top"><b>'.$e($entry['name']).'</b>'.($a !== '' ? '<span class="hl-amt">'.$e($a).'</span>' : '').'</div>';
        if (!empty($entry['buzz'])) $h .= '<span class="hl-tag">People are asking about this</span>';
        $la = function_exists('learn_for_ingredient') ? learn_for_ingredient($entry['key']) : null;
        $h .= '<p class="hl-what">'.$e($entry['what']).'</p><p class="hl-why">'.$e($entry['why']).'</p>'.($la ? '<a class="hl-more" href="'.$e(learn_url($la['slug'])).'">Read the full story <span aria-hidden="true">&rsaquo;</span></a>' : '').'</div>';
    }
    return $h.'</div>';
}

function ingredient_guide_html(string $sku): string {
    $rows = product_ingredient_guide($sku); if (!$rows) return '';
    $e = static fn($s) => htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
    $h = '<div class="ig">';
    foreach ($rows as $r) {
        $entry = $r['entry'];
        $title = $entry ? $entry['name'] : $r['printed'];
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
    $h .= '<p class="lt-for">Manufactured for and distributed by '.$e($f['for']).'. '.$e($f['count']).'. Dietary supplement.</p>';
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
function related_products(string $sku, int $max = 3): array {
    $mine = array_map(static fn($h) => $h['key'], product_highlights($sku, 6));
    $live = []; foreach (products(" where product_name<>'' and status<>'0' and price>0 ") as $p) { $s = facts_sku($p); if ($s !== '' && $s !== $sku) $live[$s] = $p; }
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
    return '<script type="application/ld+json">'.json_encode(['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => $items], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE).'</script>';
}

/* The outcome lines (database/seed/outcomes.php): one promise, one outcome and one lead per bottle, one line per goal,
   written from the printed claims. The customer is the subject of the line; the label is the proof under it. */
function outcomes_all(): array {
    static $o = null;
    if ($o === null) { $f = __DIR__.'/../../database/seed/outcomes.php'; $o = is_file($f) ? (array)require $f : []; $o += ['products' => [], 'goals' => []]; }
    return $o;
}
function product_outcome(string $sku): array {
    $p = outcomes_all()['products'][$sku] ?? [];
    return $p + ['promise' => '', 'outcome' => '', 'lead' => '', 'sku' => $sku];
}
function goal_line(string $goal): string { return (string)(outcomes_all()['goals'][$goal] ?? ''); }
