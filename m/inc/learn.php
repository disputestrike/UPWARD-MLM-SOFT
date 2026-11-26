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

/* The first sentences of an ingredient article's "What the research has looked at" section, for the Science page. */
function learn_research_excerpt(array $article, int $sentences = 2): string {
    foreach ((array)($article['sections'] ?? []) as $s) {
        if (stripos((string)($s['h'] ?? ''), 'research') === false) continue;
        $p = trim(preg_replace('/\s+/', ' ', (string)($s['p'] ?? '')));
        preg_match_all('/[^.!?]+[.!?]+(\s|$)/u', $p, $m);
        return trim(implode('', array_slice($m[0], 0, $sentences)));
    }
    return '';
}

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

/* When an article last changed: the newest of its seed file and the labels it quotes. */
function learn_updated(string $slug): int {
    $t = 0;
    foreach (glob(__DIR__.'/../../database/seed/learn/*.php') ?: [] as $f) { if (strpos((string)file_get_contents($f), "'".$slug."' =>") !== false) $t = max($t, (int)@filemtime($f)); }
    return $t ?: time();
}

/* Related reading: the same section first (same kicker), then the goal guide for the bottles that carry the
   ingredient, then the rest; never the article itself. */
function learn_related(array $art, int $max = 6): array {
    $all = []; foreach (learn_articles() as $slug => $a) if ($slug !== $art['slug']) $all[$slug] = $a + ['slug' => $slug];
    $out = [];
    if (($art['kind'] ?? '') === 'ingredient') foreach (learn_bottles_for((string)$art['ingredient']) as $b) { $g = learn_for_goal($b['entry']['goal']); if ($g && !isset($out[$g['slug']])) $out[$g['slug']] = $g; }
    if (($art['kind'] ?? '') === 'goal') { foreach (product_lineup() as $e) if ($e['goal'] === $art['goal']) foreach (product_highlights($e['sku'], 4) as $hl) { $la = learn_for_ingredient($hl['key']); if ($la && !isset($out[$la['slug']])) $out[$la['slug']] = $la; } }
    foreach ($all as $slug => $a) { if (count($out) >= $max) break; if (!isset($out[$slug]) && ($a['kicker'] ?? '') === ($art['kicker'] ?? '')) $out[$slug] = $a; }
    foreach ($all as $slug => $a) { if (count($out) >= $max) break; if (!isset($out[$slug])) $out[$slug] = $a; }
    return array_slice(array_values($out), 0, $max);
}

/* Internal links for a stored post: the first mention of each Upward product links to its page, the first mention of
   each ingredient that has a guide links to the guide, and "quiz" links to the quiz. Only plain text is touched (never
   text already inside a link or a heading), each target is linked once, and at most $max links are added. This is how
   a reader who lands on a post from a search reaches the bottle. */
function learn_autolink(string $html, int $max = 10): string {
    if ($html === '' || stripos($html, '<a ') !== false && substr_count(strtolower($html), '<a ') >= $max) return $html;
    $targets = [];
    if (function_exists('products')) {
        foreach (products(" where price>0 and status<>'0' and product_name<>'' ") as $p) {
            if (function_exists('catalog_product_row_available') && !catalog_product_row_available($p)) continue;
            if (function_exists('product_is_pack') && product_is_pack($p)) continue;
            $targets[(string)$p['product_name']] = ['/m/product.php?id='.(int)$p['product_id'], false];
        }
    }
    foreach (learn_articles() as $slug => $a) {
        if ((string)($a['kind'] ?? '') !== 'ingredient') continue;
        $name = trim((string)preg_replace('/\s*\(.*?\)/', '', (string)($a['title'] ?? '')));
        if (strlen($name) >= 4 && !isset($targets[$name])) $targets[$name] = [learn_url((string)$slug), true];
    }
    $targets['sixty-second quiz'] = ['/m/quiz.php', true];
    uksort($targets, static fn($a, $b) => strlen($b) <=> strlen($a));   /* longest first: "Aged garlic extract" before "garlic" */
    $parts = preg_split('/(<[^>]+>)/', $html, -1, PREG_SPLIT_DELIM_CAPTURE) ?: [$html];
    $skip = 0; $added = 0; $usedUrl = [];
    foreach ($parts as $i => $part) {
        if ($part === '') continue;
        if ($part[0] === '<') {
            if (preg_match('#^<(a|h[1-6])\b#i', $part)) $skip++;
            elseif (preg_match('#^</(a|h[1-6])>#i', $part)) $skip = max(0, $skip - 1);
            continue;
        }
        if ($skip > 0 || $added >= $max) continue;
        foreach ($targets as $term => [$url, $anyCase]) {
            if ($added >= $max) break;
            if (isset($usedUrl[$url])) continue;
            $re = '/(?<![\w\x{00C0}-\x{024F}>])('.preg_quote($term, '/').')(?![\w\x{00C0}-\x{024F}])(?![^<]*<\/a>)/u'.($anyCase ? 'i' : '');
            $done = 0;
            $new = preg_replace_callback($re, static function ($m) use ($url, &$done) {
                if ($done) return $m[0];
                $done = 1;
                return "\x01".$url."\x02".$m[1]."\x03";
            }, $parts[$i], 1);
            if ($new !== null && $done) { $parts[$i] = $new; $usedUrl[$url] = true; $added++; }
        }
    }
    $out = implode('', $parts);
    /* placeholders become anchors last, so a link's own text is never searched for a later, shorter term */
    return preg_replace_callback('/\x01([^\x02]*)\x02([^\x03]*)\x03/', static fn($m) => '<a href="'.htmlspecialchars($m[1], ENT_QUOTES, 'UTF-8').'">'.$m[2].'</a>', $out) ?? $html;
}
