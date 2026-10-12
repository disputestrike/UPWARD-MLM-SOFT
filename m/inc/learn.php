<?php
declare(strict_types=1);

/*
 * Learn: the educational pages. Three kinds, all read from database/seed/learn.php and the label seeds:
 *   ingredient  - one page per ingredient people ask about (what it is, how the body uses it, what research
 *                 looked at, the forms, our dose beside the studied range, who should ask a doctor, FAQs,
 *                 the bottles that carry it);
 *   goal        - one guide per wellness goal (the goal in plain words, the lifestyle basics, when to see a
 *                 doctor, the bottle for it and what each ingredient does);
 *   flagship    - the CellifeIQ story.
 * A published content page with the slug learn-<slug> (Admin > Content) replaces the written story on that
 * page, so every article is editable without touching code. Structure/function wording only; every page
 * carries the FDA statement.
 */

function learn_articles(): array {
    static $all = null;
    if ($all === null) { $f = __DIR__.'/../../database/seed/learn.php'; $all = is_file($f) ? (array)require $f : []; }
    return $all;
}
function learn_article(string $slug): ?array {
    $a = learn_articles()[$slug] ?? null;
    return $a ? $a + ['slug' => $slug] : null;
}
function learn_url(string $slug): string { return '/m/learn.php?topic='.rawurlencode($slug); }

/* The article for an ingredient key, or null when none is written. */
function learn_for_ingredient(string $key): ?array {
    foreach (learn_articles() as $slug => $a) if (($a['kind'] ?? '') === 'ingredient' && ($a['ingredient'] ?? '') === $key) return $a + ['slug' => $slug];
    return null;
}
function learn_for_goal(string $goal): ?array {
    foreach (learn_articles() as $slug => $a) if (($a['kind'] ?? '') === 'goal' && ($a['goal'] ?? '') === $goal) return $a + ['slug' => $slug];
    return null;
}

/* Every live bottle that carries an ingredient, with the printed amount. */
function learn_bottles_for(string $key): array {
    $out = [];
    foreach (product_lineup() as $entry) {
        $f = supplement_facts($entry['sku']); if (!$f) continue;
        $amount = ingredient_amount_in($entry['sku'], $key);
        $inBlend = '';
        if ($amount === '') foreach ($f['rows'] as $r) { if (empty($r['parts'])) continue; foreach (preg_split('/,\s*(?![^()]*\))/', rtrim((string)$r['parts'], '.')) as $part) { $m = ingredient_find(preg_replace('/^and\s+/i', '', trim($part))); if ($m && $m['key'] === $key) { $inBlend = 'in the '.$r['a'].' '.$r['n']; break 2; } } }
        if ($amount === '' && $inBlend === '') continue;
        $row = null;
        foreach (products(" where product_name<>'' and status<>'0' and price>0 ") as $p) if (facts_sku($p) === $entry['sku']) { $row = $p; break; }
        $out[] = ['entry' => $entry, 'facts' => $f, 'row' => $row, 'amount' => $amount !== '' ? $amount : $inBlend];
    }
    return $out;
}

/* The lists on the Learn index and in the footer. */
function learn_index(): array {
    $g = ['ingredient' => [], 'goal' => [], 'flagship' => []];
    foreach (learn_articles() as $slug => $a) $g[$a['kind'] ?? 'ingredient'][] = $a + ['slug' => $slug];
    usort($g['ingredient'], static fn($x, $y) => strcasecmp($x['title'], $y['title']));
    return $g;
}
