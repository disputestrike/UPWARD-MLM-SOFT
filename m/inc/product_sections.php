<?php
declare(strict_types=1);

/*
 * The product page's outcome blocks, one template for all nine bottles (lead's spec, 2026-12-08). Each reads one optional
 * key of database/seed/product_pages.php (through product_outcome()) and returns '' when the bottle has none, so a pack,
 * a product added in Admin and a bottle not yet converted render exactly as before. Every text goes through pd_rich()
 * (m/inc/facts.php): escaped, with its daggers, **bold** lead-ins and PubMed links.
 *   chips     the four credentials under the guarantee card
 *   key       "The key ingredients" band: headline, lead, two to four cards, a row of stats
 *   who       Who it is for: personas and a "Best for you if" list
 *   does      What <Name> does for you: three to five outcome sections, each with its big numbers and more proof
 *   timeline  What to expect over time: the five stages (m/product.php adds the guarantee line under them)
 *   faq       the bottle's own questions, after "When will I feel something?" and before the generic ones
 */

require_once __DIR__.'/facts.php';

/* The non-empty strings of a list, trimmed. */
function pd_strings($list): array {
    $out = [];
    foreach (is_array($list) ? $list : [] as $x) if (is_string($x) && trim($x) !== '') $out[] = trim($x);
    return $out;
}

/* A [title, text] pair (or ['t' => ..., 'p' => ...]) as two trimmed strings; ['', ''] when it is not one. */
function pd_pair($x): array {
    if (!is_array($x)) return ['', ''];
    return [trim((string)($x[0] ?? $x['t'] ?? '')), trim((string)($x[1] ?? $x['p'] ?? ''))];
}

/* The chips under the guarantee card: up to four credentials, no dagger (they are not claims). A chip that says it was
   tested shows only when this bottle's lab report is published: lab_tested_claim_ok($labSku), the gate of fix 11, asked
   with the same SKU the page reads its reports with ($__labSku: the row's own, never another bottle's). */
function pd_chips_html($chips, string $labSku): string {
    $li = '';
    $n = 0;
    $labOk = null;
    foreach (pd_strings($chips) as $c) {
        if (preg_match('/\btested\b/i', $c)) {
            $labOk ??= trim($labSku) !== '' && function_exists('lab_tested_claim_ok') && lab_tested_claim_ok($labSku);
            if (!$labOk) continue;
        }
        $li .= '<li>'.pd_rich($c).'</li>';
        if (++$n >= 4) break;
    }
    return $li !== '' ? '<ul class="pd-chips">'.$li.'</ul>' : '';
}

/* One stat of the key band ("29 ingredients", "0 caffeine"): a leading figure, up to the first space, is bold. A stat
   that opens with words ("the only FDA GRAS-notified glutathione") marks its own bold lead-in with **, or has none. */
function pd_stat_html(string $s): string {
    if (str_contains($s, '**')) return pd_rich($s);
    if (preg_match('/^([+~<>$]?\d\S*)(\s.*)?$/su', $s, $m)) return '<b>'.pd_rich($m[1]).'</b>'.pd_rich((string)($m[2] ?? ''));
    return pd_rich($s);
}

/* "The key ingredients" band (or the bottle's own name for it: "The premium ingredients", "The forms that matter"). */
function pd_key_html($key): string {
    $key = is_array($key) ? $key : [];
    $cards = [];
    foreach ((array)($key['cards'] ?? []) as $c) {
        if (!is_array($c)) continue;
        $t = trim((string)($c['t'] ?? '')); $lines = pd_strings($c['lines'] ?? []);
        if ($t !== '' || $lines) $cards[] = [$t, $lines];
    }
    $head = trim((string)($key['h'] ?? '')); $lead = trim((string)($key['p'] ?? '')); $stats = pd_strings($key['stats'] ?? []);
    if (!$cards && $head === '' && !$stats) return '';
    $eyebrow = trim((string)($key['eyebrow'] ?? '')); if ($eyebrow === '') $eyebrow = 'The key ingredients';
    $h = '<section class="pd-key" aria-labelledby="key-h"><div class="wrap">'
       . '<div class="pd-key-head">'.($head !== '' ? '<p class="eyebrow">'.pd_rich($eyebrow).'</p><h2 id="key-h">'.pd_rich($head).'</h2>' : '<h2 id="key-h">'.pd_rich($eyebrow).'</h2>')
       . ($lead !== '' ? '<p class="pd-key-lead">'.pd_rich($lead).'</p>' : '').'</div>';
    if ($cards) {
        $h .= '<div class="pd-key-cards pd-key-n'.min(4, count($cards)).'">';
        foreach ($cards as [$t, $lines]) {
            $h .= '<article class="pd-key-card">'.($t !== '' ? '<h3>'.pd_rich($t).'</h3>' : '');
            if ($lines) { $h .= '<ul>'; foreach ($lines as $l) $h .= '<li>'.pd_rich($l).'</li>'; $h .= '</ul>'; }
            $h .= '</article>';
        }
        $h .= '</div>';
    }
    if ($stats) { $h .= '<ul class="pd-key-stats">'; foreach ($stats as $s) $h .= '<li>'.pd_stat_html($s).'</li>'; $h .= '</ul>'; }
    return $h.'</div></section>';
}

/* Who it is for: the personas, then "Best for you if". Any part may be empty; a fit_h of '' prints the list with no heading. */
function pd_who_html($who): string {
    $who = is_array($who) ? $who : [];
    $personas = [];
    foreach ((array)($who['personas'] ?? []) as $x) { [$t, $p] = pd_pair($x); if ($t !== '' || $p !== '') $personas[] = [$t, $p]; }
    $fit = pd_strings($who['fit'] ?? []);
    if (!$personas && !$fit) return '';
    $head = trim((string)($who['h'] ?? '')); if ($head === '') $head = 'Who it is for';
    $fitHead = array_key_exists('fit_h', $who) ? trim((string)$who['fit_h']) : 'Best for you if';
    $h = '<section class="pd-who" aria-labelledby="who-h"><div class="wrap"><h2 class="h2" id="who-h">'.pd_rich($head).'</h2>';
    if ($personas) {
        $h .= '<ul class="pd-who-personas">';
        foreach ($personas as [$t, $p]) $h .= '<li>'.($t !== '' ? '<h3>'.pd_rich($t).'</h3>' : '').($p !== '' ? '<p>'.pd_rich($p).'</p>' : '').'</li>';
        $h .= '</ul>';
    }
    if ($fit) {
        $h .= '<div class="pd-who-fit">'.($fitHead !== '' ? '<h3>'.pd_rich($fitHead).'</h3>' : '').'<ul>';
        foreach ($fit as $f) $h .= '<li>'.pd_rich($f).'</li>';
        $h .= '</ul></div>';
    }
    return $h.'</div></section>';
}

/* The figures an outcome section may draw, by their name in the seed ('diagram' => 'relay'): [file in m/inc, function
   that returns the figure's HTML]. A new figure (CellifeIQ's 'renewal') is one more line here and its file; a name that
   is not listed draws nothing. */
function pd_diagrams(): array {
    return [
        'relay' => ['relay_figure.php', 'relay_figure_html'],       /* Fig. 1, the antioxidant relay */
        'renewal' => ['renewal_figure.php', 'renewal_figure_html'], /* Fig. 2, renewal from your own stem cells */
    ];
}
function pd_diagram_html(string $name): string {
    $figures = pd_diagrams();
    if ($name === '' || !isset($figures[$name])) return '';
    [$file, $fn] = $figures[$name];
    if (!function_exists($fn)) { if (!is_file(__DIR__.'/'.$file)) return ''; require_once __DIR__.'/'.$file; }
    return function_exists($fn) ? (string)$fn() : '';
}

/* What <Name> does for you: one article per outcome, numbered 01 to 05. Each: a short label, the headline, the story,
   "Ingredients behind it", the big numbers, and "More proof" (a fold on a phone, open on a computer); a section may add
   numbered steps (parts) and a figure (diagram), and one a trademark line (tm): CellifeIQ draws Fig. 2 under its stem
   cell section and Fig. 1 under its antioxidant chain. */
function pd_does_html($does, string $productName): string {
    $items = [];
    foreach (is_array($does) ? $does : [] as $d) if (is_array($d) && trim((string)($d['h'] ?? '')) !== '') $items[] = $d;
    if (!$items) return '';
    $h = '<section class="pd-does" aria-labelledby="does-h"><div class="wrap">'
       . '<div class="sec-head"><h2 class="h2" id="does-h">What '.htmlspecialchars($productName, ENT_QUOTES, 'UTF-8').' does for you</h2></div><div class="pd-does-list">';
    foreach (array_slice($items, 0, 5) as $i => $d) {
        $n = sprintf('%02d', $i + 1);
        $label = trim((string)($d['label'] ?? '')); $story = trim((string)($d['p'] ?? '')); $with = trim((string)($d['with'] ?? ''));
        $h .= '<article class="pd-does-item" aria-labelledby="does-'.$n.'-h"><div class="pd-does-copy">'
            . '<p class="pd-does-label"><span class="pd-does-n" aria-hidden="true">'.$n.'</span>'.($label !== '' ? '<span>'.pd_rich($label).'</span>' : '').'</p>'
            . '<h3 id="does-'.$n.'-h">'.pd_rich(trim((string)$d['h'])).'</h3>'
            . ($story !== '' ? '<p class="pd-does-story">'.pd_rich($story).'</p>' : '')
            . ($with !== '' ? '<p class="pd-does-with"><span>Ingredients behind it</span> '.pd_rich($with).'</p>' : '')
            . '</div>';
        $big = '';
        foreach ((array)($d['big'] ?? []) as $b) {
            if (!is_array($b)) continue;
            $bn = trim((string)($b['n'] ?? '')); $bt = trim((string)($b['t'] ?? ''));
            if ($bn === '' && $bt === '') continue;
            $big .= '<li>'.($bn !== '' ? '<p class="pd-big-n">'.pd_rich($bn).'</p>' : '').($bt !== '' ? '<p class="pd-big-t">'.pd_rich($bt).'</p>' : '').'</li>';
        }
        $more = pd_strings($d['more'] ?? []);
        if ($big !== '' || $more) {
            $h .= '<div class="pd-does-proof">'.($big !== '' ? '<ul class="pd-does-big">'.$big.'</ul>' : '');
            if ($more) { $h .= '<details class="pd-does-more"><summary>More proof</summary><ul>'; foreach ($more as $m) $h .= '<li>'.pd_rich($m).'</li>'; $h .= '</ul></details>'; }
            $h .= '</div>';
        }
        $parts = [];
        foreach ((array)($d['parts'] ?? []) as $x) { [$pt, $px] = pd_pair($x); if ($pt !== '' || $px !== '') $parts[] = [$pt, $px]; }
        if ($parts) {
            $h .= '<ol class="pd-story-parts pd-does-parts">';
            foreach ($parts as $pi => [$pt, $px]) $h .= '<li><span class="pd-story-n" aria-hidden="true">'.sprintf('%02d', $pi + 1).'</span><div>'.($pt !== '' ? '<b>'.pd_rich($pt).'</b>' : '').($px !== '' ? '<p>'.pd_rich($px).'</p>' : '').'</div></li>';
            $h .= '</ol>';
        }
        $fig = pd_diagram_html(trim((string)($d['diagram'] ?? '')));
        if ($fig !== '') $h .= '<div class="pd-does-fig">'.$fig.'</div>';
        $tm = trim((string)($d['tm'] ?? ''));
        if ($tm !== '') $h .= '<p class="pd-story-tm">'.pd_rich($tm).'</p>';
        $h .= '</article>';
    }
    /* "More proof" is folded on a phone and open from a tablet up; with no script it stays a plain fold that opens on a tap */
    $h .= '</div></div></section>'
        . '<script>(function(){if(window.matchMedia&&window.matchMedia(\'(min-width:601px)\').matches)document.querySelectorAll(\'.pd-does-more\').forEach(function(d){d.open=true;});})();</script>';
    return $h;
}

/* The five stages of "What to expect over time" ([when, headline, text] each), drawn as the existing step list.
   $stageOneNote is already HTML (the page's own sentence about bottles and Smartship), printed after the first stage's text. */
function pd_timeline_html($timeline, string $stageOneNote = ''): string {
    $li = '';
    $i = 0;
    foreach (is_array($timeline) ? $timeline : [] as $s) {
        if (!is_array($s)) continue;
        $when = trim((string)($s['when'] ?? '')); $head = trim((string)($s['h'] ?? '')); $text = trim((string)($s['p'] ?? ''));
        if ($head === '' && $text === '') continue;
        $li .= '<li>'.($when !== '' ? '<em>'.pd_rich($when).'</em>' : '').($head !== '' ? '<b>'.pd_rich($head).'</b>' : '').'<span>'.pd_rich($text).($i === 0 ? $stageOneNote : '').'</span></li>';
        $i++;
    }
    return $li !== '' ? '<ol class="expect-steps pd-timeline">'.$li.'</ol>' : '';
}

/* The bottle's own questions as the page's question rows: [question, answer, false, '', true] (the last field: the
   answer is approved copy, printed through pd_rich() with its own daggers and links). */
function pd_faq_items($faq): array {
    $out = [];
    foreach (is_array($faq) ? $faq : [] as $x) { [$q, $a] = pd_pair($x); if ($q !== '' && $a !== '') $out[] = [$q, $a, false, '', true]; }
    return $out;
}

/* A question's words, for matching one question against another ("How do I take OnFire?" = "how do i take onfire"). */
function pd_faq_key(string $q): string {
    return trim((string)preg_replace('/[^a-z0-9]+/', ' ', strtolower(html_entity_decode($q, ENT_QUOTES, 'UTF-8'))));
}

/* The page's questions in order: "When will I feel something?" ($first), the bottle's own ($own), then the generic ones;
   a generic question with the same words as one before it is dropped, and so is the bottle's own copy of the first
   (tests/product_pages_test.php keeps the seed from repeating it). */
function pd_faq_order(array $first, array $own, array $generic): array {
    $seen = []; $out = [];
    foreach ([$first, $own, $generic] as $list) foreach ($list as $qa) {
        $k = pd_faq_key((string)($qa[0] ?? ''));
        if ($k === '' || isset($seen[$k])) continue;
        $seen[$k] = true; $out[] = $qa;
    }
    return $out;
}
