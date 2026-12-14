<?php
declare(strict_types=1);

/*
 * The outcome-page template (lead's spec, 2026-12-08): one template for the nine product pages, drawn from the optional
 * keys of database/seed/product_pages.php by m/inc/product_sections.php and m/product.php. Needs no database.
 *   1. the template itself, on fixtures, before any bottle is converted: pd_rich() (escaping, bold, the dagger, PubMed
 *      links), grouped studies, the chips and their lab gate, the key band, who it is for, what the bottle does, the
 *      timeline and the question order;
 *   2. the page: the new blocks sit in the approved order in m/product.php, and a bottle without the keys prints none;
 *   3. every converted bottle (a SKU with any of the new keys), against the approved shape and the copy rules: three
 *      outcomes in the eyebrow, five bullets, four chips, the key band, three to five outcome sections, five timeline
 *      stages, every study it cites on file, its stated study count, the banned words, the label's amounts, and no
 *      conditional line from the proposals; and each one's blocks rendered with their PubMed links.
 */
$root = dirname(__DIR__);
/* the page asks trust.php whether a bottle's lab report is published (fix 11); here a stub answers for two fixture SKUs */
function lab_tested_claim_ok(?string $sku = null): bool { return in_array($sku, ['UPW-LABFIXTURE-YES'], true); }
require_once $root.'/m/inc/facts.php';
require_once $root.'/m/inc/product_sections.php';

$fails = 0;
function pp(string $name, bool $ok, string $detail = ''): void { global $fails; echo ($ok ? 'PASS' : 'FAIL').' - '.$name.($ok || $detail === '' ? '' : ' ['.$detail.']')."\n"; if (!$ok) $fails++; }
function pp_read(string $root, string $path): string { $v = @file_get_contents($root.'/'.$path); return $v === false ? '' : str_replace("\r\n", "\n", $v); }
/* The sentences of a study line that no PubMed marker cites. A marker inside a sentence ("... cycling (PMID 25685110).")
   cites that sentence; a marker standing on its own after a full stop ("... They felt just as full. (PMID 12037659)†")
   cites the two sentences before it at most (the approved copy's study lines run two), back to the previous marker. A
   sentence about the bottle itself (its name, "each capsule", "per serving", "two capsules", "this bottle") is never a
   study sentence, marker or not: it is held to the label. Only a cited sentence may carry a study's own amount
   (re-check, 2026-12-09: "OnFire gives 77 mg of CLA." ahead of a trailing marker passed). A study line may run one
   sentence more, three in all, only when that third sentence back names the study itself (placebo, double-blind,
   crossover, randomized, a trial or a study) and no sentence about the bottle comes between: CardioFlow's skiers, "Top
   Finnish cross-country skiers took CoQ10, 90 mg a day, and placebo ... in a double-blind crossover." Nothing reaches a
   fourth sentence (CardioFlow repair, 2026-12-09: an open-ended run let any chain of study-word sentences escape). */
function pp_uncited(string $text, string $bottle = ''): array {
    $pieces = preg_split('/(?<=[.!?])†?\s+/u', $text) ?: [$text];
    $aboutBottle = '/\b(?:each|per|every|one|two) (?:capsule|serving)s?\b|\b(?:this|the) bottle\b|\bthis formula\b'.($bottle !== '' ? '|\b'.preg_quote($bottle, '/').'\b' : '').'/iu';
    $studyWords = '/\b(?:placebo|double-blind|crossover|randomi[sz]ed|trials?|study)\b/i';
    $out = []; $covers = 0; $extra = 0;
    for ($i = count($pieces) - 1; $i >= 0; $i--) {
        $x = $pieces[$i];
        if (preg_match('/^\((?:[^()]*?,\s*)?PMIDs? \d[\d,;\s]*(?:,[^()]*)?\)[†.]*$/u', trim($x))) { $covers = 2; $extra = 1; continue; }   /* a marker on its own, "(PMID 1)" or "(J Nutr 2001, PMID 1)" */
        $inline = preg_match('/\((?:[^()]*?,\s*)?PMIDs? \d/', $x) === 1;
        $aboutIt = preg_match($aboutBottle, $x) === 1;
        $byExtra = !$inline && $covers === 0 && $extra > 0 && preg_match($studyWords, $x) === 1;
        $cited = $inline || $covers > 0 || $byExtra;
        if ($byExtra || $inline || !$cited || $aboutIt) $extra = 0;   /* one extra sentence at most, and never past the bottle */
        $covers = $inline ? 0 : max(0, $covers - 1);
        if (!$cited || $aboutIt) array_unshift($out, $x);
    }
    return $out;
}
$cite = static fn(int $id, string $label): string => '<a class="pd-cite" href="https://pubmed.ncbi.nlm.nih.gov/'.$id.'/" target="_blank" rel="noopener nofollow" title="PubMed '.$id.'">'.$label.'</a>';

/* ------------------------------------------------------------------ 1. the template on fixtures */
pp('pd_rich escapes everything first: tags, ampersands and quotes print as text', pd_rich('<script>alert("x")</script> & \'y\'') === '&lt;script&gt;alert(&quot;x&quot;)&lt;/script&gt; &amp; &#039;y&#039;');
pp('pd_rich: **bold** is the one markup, and what is inside it is escaped too', pd_rich('**Lead-in.** The rest') === '<b>Lead-in.</b> The rest' && pd_rich('**<img src=x onerror=1>**') === '<b>&lt;img src=x onerror=1&gt;</b>' && pd_rich('a ** b') === 'a ** b');
pp('pd_rich: the dagger becomes a superscript dagger, exactly where the copy puts it', pd_rich('Supports energy.†') === 'Supports energy.<sup>&dagger;</sup>' && pd_rich('No claim here.') === 'No claim here.');
pp('pd_rich: one PMID becomes "(see the study)", linked to its PubMed record',
    pd_rich('They ate less. (PMID 12037659)†') === 'They ate less. ('.$cite(12037659, 'see the study').')<sup>&dagger;</sup>', pd_rich('They ate less. (PMID 12037659)†'));
pp('pd_rich: several PMIDs become "(see study 1, study 2)", each its own link with a word to tap (a lone digit was a 5 px target)',
    pd_rich('Recovery trials (PMID 11788381, 34684429)') === 'Recovery trials (see '.$cite(11788381, 'study 1').', '.$cite(34684429, 'study 2').')');
/* final pass item 3: CardioFlow's "(J Nutr 2001, PMID 11238795)" printed as plain text; a marker that shares its
   parenthesis with a source links the same way and keeps the source */
pp('pd_rich: a PubMed id beside a source in one parenthesis links too, the source kept before or after it',
    pd_rich('Work capacity. (J Nutr 2001, PMID 11238795)') === 'Work capacity. (J Nutr 2001, '.$cite(11238795, 'see the study').')'
    && pd_rich('Potassium salts. (PMID 24723963, full text)') === 'Potassium salts. ('.$cite(24723963, 'see the study').', full text)'
    && pd_rich('(CDC, 2019 data, PMID 34990439)†') === '(CDC, 2019 data, '.$cite(34990439, 'see the study').')<sup>&dagger;</sup>'
    && pd_rich('(16 moderately stressed adults, PMID 34562208)') === '(16 moderately stressed adults, '.$cite(34562208, 'see the study').')'
    && pd_rich('(COSMOS, PMID 37244291, 38244989)') === '(COSMOS, see '.$cite(37244291, 'study 1').', '.$cite(38244989, 'study 2').')',
    pd_rich('Work capacity. (J Nutr 2001, PMID 11238795)'));
pp('a study line: a marker beside a source cites like a bare one, standing on its own or inside the sentence',
    pp_uncited('Ate 30% less at 900 mg. Felt full. (J Nutr 2001, PMID 12037659)') === [] && pp_uncited('Ate less at 900 mg (16 adults, PMID 12037659). Plain 40 mg.') === ['Plain 40 mg.']
    && pp_uncited('Ate less at 900 mg. (PMID 12037659, full text)') === []);
pp('pd_rich: any other reference stays plain text, and a marker that is not a PubMed id is left as written',
    pd_rich('(EU Register, Regulation (EU) 432/2012)†') === '(EU Register, Regulation (EU) 432/2012)<sup>&dagger;</sup>' && pd_rich('(PMID pending)') === '(PMID pending)');
pp('pd_rich: a number and its unit stay on one line (a span, so the text keeps its plain space); a word, a PubMed id or a bare number is left alone',
    pd_rich('CoQ10 2.5 mg, inositol 250 mg.') === 'CoQ10 <span class="pd-nw">2.5 mg</span>, inositol <span class="pd-nw">250 mg</span>.'
    && pd_rich('Chromium, 1,000 mcg; 286% DV; 1.46 cm; 3.2 g a day') === 'Chromium, <span class="pd-nw">1,000 mcg</span>; <span class="pd-nw">286% DV</span>; <span class="pd-nw">1.46 cm</span>; <span class="pd-nw">3.2 g</span> a day'
    && pd_rich('29 ingredients in 2 capsules, B6 at 4 pm (PMID 18272335)') === '29 ingredients in 2 capsules, B6 at 4 pm ('.$cite(18272335, 'see the study').')'
    && strip_tags(pd_rich('Gymnema, 25% leaf extract (12.5 mg)')) === 'Gymnema, 25% leaf extract (12.5 mg)');
pp('pd_rich: a pressure reading keeps its unit too ("22.41" broke from "mmHg" at 375 and 390 px, PressBalance)',
    pd_rich('sat 22.41 mmHg above resting; rose 5 mmHg') === 'sat <span class="pd-nw">22.41 mmHg</span> above resting; rose <span class="pd-nw">5 mmHg</span>');

pp('a study line: a marker inside a sentence cites that sentence; one standing after the full stop cites the two sentences before it, back to the last marker',
    pp_uncited('Story 500 mg. Study 3 g (PMID 1234). Plain 40 mg.') === ['Story 500 mg.', 'Plain 40 mg.'] && pp_uncited('Ate 30% less. Felt full. (PMID 12037659)†') === []
    && pp_uncited('Story 500 mg. Study (PMID 1234). Ate 30% less. (PMID 5678)') === ['Story 500 mg.'] && pp_uncited('No study at 500 mg.') === ['No study at 500 mg.']
    && pp_uncited('Story 500 mg. Ate 30% less. Felt full. (PMID 12037659)') === ['Story 500 mg.']);
pp('a study line of three sentences: an earlier sentence that names the study itself stays cited; one that does not, and every sentence before it, is held to the label',
    pp_uncited('Skiers took 90 mg a day and placebo, in a double-blind crossover. 94% felt it helped. All three improved. (PMID 9266538)') === []
    && pp_uncited('Story 500 mg. Skiers took 90 mg and placebo. 94% felt it helped. All three improved. (PMID 9266538)') === ['Story 500 mg.']
    && pp_uncited('A study at 500 mg. Story 40 mg. Ate less. Felt full. (PMID 12037659)') === ['A study at 500 mg.', 'Story 40 mg.']
    && pp_uncited('CardioFlow gives 90 mg in a double-blind trial. Ate less. Felt full. (PMID 12037659)', 'CardioFlow') === ['CardioFlow gives 90 mg in a double-blind trial.']
    && pp_uncited('A placebo study at 500 mg.') === ['A placebo study at 500 mg.']);
pp('a study line never reaches a fourth sentence back, and a sentence about the bottle ends the run',
    pp_uncited('Took 500 mg in a placebo trial. A second study gave 900 mg. A randomized arm took 3 g. Ate less. Felt full. (PMID 1)') === ['Took 500 mg in a placebo trial.', 'A second study gave 900 mg.']
    && pp_uncited('A double-blind study gave 900 mg. Skiers took 90 mg and placebo. 94% felt it helped. All three improved. (PMID 9266538)') === ['A double-blind study gave 900 mg.']
    && pp_uncited('A placebo study at 500 mg. CardioFlow gives 2,000 FU. Ate less. (PMID 1)', 'CardioFlow') === ['A placebo study at 500 mg.', 'CardioFlow gives 2,000 FU.']
    && pp_uncited('A placebo study at 500 mg. Ate less (PMID 2). Felt full. Slept well. (PMID 1)') === ['A placebo study at 500 mg.']);
pp('a study line: a sentence about the bottle is held to the label even ahead of a marker ("OnFire gives 77 mg of CLA.", "Each capsule has 88 mg")',
    pp_uncited('OnFire gives 77 mg of CLA. CLA, 1 year: 1.8% more lean mass than placebo. (PMID 15159244)', 'OnFire') === ['OnFire gives 77 mg of CLA.']
    && pp_uncited('Each capsule has 88 mg of CLA, with no study. CLA, 18 double-blind trials: 0.09 kg more fat lost each week. (PMID 17490954)', 'OnFire') === ['Each capsule has 88 mg of CLA, with no study.']
    && pp_uncited('OnFire gives 77 mg of CLA (PMID 15159244).', 'OnFire') === ['OnFire gives 77 mg of CLA (PMID 15159244).']
    && pp_uncited('Two capsules hold 90 mg. CoQ10 at 300 mg a day: less tired. (PMID 18272335)') === ['Two capsules hold 90 mg.']
    && pp_uncited('People taking 3 g of spirulina (also in OnFire) felt less tired (PMID 26888417).', 'OnFire') !== []
    && pp_uncited('CoQ10 at 300 mg a day: less tired. They kept their speed. (PMID 18272335)', 'OnFire') === []);

/* grouped studies: product_research_rows() reads a flat list or a map of group => keys, adds 'group', caps at eighteen */
$studies = require $root.'/database/seed/ingredient_studies.php';
$shownKeys = array_keys(array_filter($studies, 'study_shown'));
$hiddenKey = (string)(array_keys(array_filter($studies, static fn($s) => !study_shown($s)))[0] ?? '');
$rows = product_research_rows('UPW-CELLIFEIQ-60', ['Antioxidant defense' => ['nac', $hiddenKey, 'selenium'], 'Cellular energy' => ['nmn']]);
pp('grouped studies: each row carries its group, in order, and a study that is not shown (a null result or a patient study) is skipped',
    $hiddenKey !== '' && array_column($rows, 'group') === ['Antioxidant defense', 'Antioxidant defense', 'Cellular energy'] && array_map(static fn($r) => (string)$r['study']['pmid'], $rows) === [(string)$studies['nac']['pmid'], (string)$studies['selenium']['pmid'], (string)$studies['nmn']['pmid']],
    json_encode(array_column($rows, 'group')));
pp('a flat list still works, with no group', array_column(product_research_rows('UPW-CELLIFEIQ-60', ['nac', 'nmn']), 'group') === ['', '']);
pp('a page shows at most eighteen studies', count($shownKeys) > 18 && count(product_research_rows('UPW-CELLIFEIQ-60', ['All' => $shownKeys])) === 18);
$gr = product_research_rows('UPW-CELLIFEIQ-60', ['Antioxidant defense' => ['nac', 'selenium'], 'Cellular energy' => ['nmn', 'glutathione'], 'Immune health' => ['beta-glucan-22575076']]);
$html = research_html('UPW-CELLIFEIQ-60', 'CellifeIQ', $gr);
$at = static fn(string $needle) => strpos($html, $needle);
pp('research_html prints each group\'s name as a heading before its cards',
    substr_count($html, 'class="pd-research-group') === 3 && $at('<div class="pd-research-group"><h3>Antioxidant defense</h3></div>') !== false
    && $at('<div class="pd-research-group"><h3>Antioxidant defense</h3></div>') < $at('<article class="pd-study')
    && $at('<h3>Cellular energy</h3>') > $at('<article class="pd-study"') && $at('<h3>Immune health</h3>') > $at('<h3>Cellular energy</h3>'));
pp('on a phone the first two cards show and the rest fold behind "See all N studies", group headings with them',
    substr_count($html, '<article class="pd-study"') === 2 && substr_count($html, '<article class="pd-study pd-study-more"') === 3 && str_contains($html, '<div class="pd-research-group pd-study-more"><h3>Cellular energy</h3></div>')
    && str_contains($html, '>See all 5 studies</button>'));
pp('grouped cards are h4 under their group\'s h3, in a grid marked for two columns on a computer',
    substr_count($html, '<article class="pd-study') === substr_count($html, '<h4>') && !preg_match('/<article class="pd-study[^"]*"><h3>/', $html) && str_contains($html, '<div class="pd-research-grid is-grouped" id="researchGrid">'));
$flatHtml = research_html('UPW-GLUCOSEMAX-60', 'GlucoseMax', product_research_rows('UPW-GLUCOSEMAX-60', array_slice($shownKeys, 0, 3)));   /* a flat list (every bottle now groups its own; PrimeMax, then GlucoseMax, were the example until their pages grouped theirs) */
pp('a bottle\'s own flat list prints as before, with no group heading, its cards h3', !str_contains($flatHtml, 'pd-research-group') && !str_contains($flatHtml, '<h4>') && str_contains($flatHtml, '<div class="pd-research-grid" id="researchGrid">'));
/* one study count on a page (re-check, 2026-12-09): OnFire's buy-box link said 11 (its cards), two screens above its key
   band's "19 published human studies" (the studies its page links). The link gives the number the copy states; where that
   is more than the cards, the fold opens "N more", never "all" */
$ofCards = count(product_research('UPW-ONFIRE-60', 6)); $ofHtml = research_html('UPW-ONFIRE-60', 'OnFire');
$ciCards = count(product_research('UPW-CELLIFEIQ-60', 6)); $ciHtml = research_html('UPW-CELLIFEIQ-60', 'CellifeIQ');
pp('the stated study count: the number a bottle\'s own key band gives, 0 where it gives none (a bottle not converted, a pack, an unknown SKU)',
    pd_studies_stated('UPW-ONFIRE-60') === 19 && pd_studies_stated('UPW-CELLIFEIQ-60') === 18 && pd_studies_stated('UPW-PRIMEMAX-60') === 18 && pd_studies_stated('UPW-GLUCOSEMAX-60') === 12 && pd_studies_stated('UPW-NOT-A-BOTTLE') === 0,
    pd_studies_stated('UPW-ONFIRE-60').' / '.pd_studies_stated('UPW-CELLIFEIQ-60').' / '.pd_studies_stated('UPW-PRIMEMAX-60').' / '.pd_studies_stated('UPW-GLUCOSEMAX-60'));
pp('OnFire: 11 cards under 19 stated studies, so its fold says "See 9 more studies"; CellifeIQ\'s 18 cards are its 18, so its fold still says "See all 18 studies"',
    $ofCards === 11 && str_contains($ofHtml, '>See 9 more studies</button>') && !str_contains($ofHtml, 'See all ') && $ciCards === 18 && str_contains($ciHtml, '>See all 18 studies</button>'), $ofCards.' / '.$ciCards);
pp('the buy box\'s link to the studies takes the stated number when it is more than the cards, and only where there are cards',
    str_contains(pp_read($root, 'm/product.php'), "if (\$__nStudies > 0 && function_exists('pd_studies_stated')) \$__nStudies = max(\$__nStudies, pd_studies_stated(\$__sku));"));
/* related bottles never pair two labels that warn against each other (re-check, 2026-12-09): OnFire's caution says to avoid
   "other dietary supplements which contain high levels of elemental chromium", and GlucoseMax carries 200 mcg of it */
pp('related bottles: OnFire and GlucoseMax clash on their printed labels (chromium), both ways; OnFire and PressBalance or CellifeIQ do not',
    label_caution_clash('UPW-ONFIRE-60', 'UPW-GLUCOSEMAX-60') && label_caution_clash('UPW-GLUCOSEMAX-60', 'UPW-ONFIRE-60') && label_caution_clash('UPW-ONFIRE-60', 'UPW-THRIVE-60')
    && !label_caution_clash('UPW-ONFIRE-60', 'UPW-PRESSBALANCE-60') && !label_caution_clash('UPW-ONFIRE-60', 'UPW-CELLIFEIQ-60') && !label_caution_clash('UPW-GLUCOSEMAX-60', 'UPW-THRIVE-60') && !label_caution_clash('UPW-NOT-A-BOTTLE', 'UPW-GLUCOSEMAX-60'));
pp('related bottles: related_products() (the page\'s "Bottles that go with this one" and the quiz\'s pairing) leaves out a clashing bottle before it scores',
    (bool)preg_match('/function related_products\(.*?if \(\$s !== \'\' && \$s !== \$sku && !label_caution_clash\(\$sku, \$s\)\) \$live\[\$s\] = \$p;/s', pp_read($root, 'm/inc/facts.php')));

/* chips */
$chips = pd_chips_html(['Caffeine-free', 'Third-party lab tested', 'Niacin-bound chromium, 286% DV', '29 ingredients in 2 capsules', 'A fifth chip'], 'UPW-LABFIXTURE-NO');
pp('chips: a row of up to four, escaped, with no dagger; one that says tested waits for the bottle\'s published lab report',
    $chips === '<ul class="pd-chips"><li>Caffeine-free</li><li>Niacin-bound chromium, <span class="pd-nw">286% DV</span></li><li>29 ingredients in 2 capsules</li><li>A fifth chip</li></ul>', $chips);
$chipsLab = pd_chips_html(['Caffeine-free', 'Third-party lab tested'], 'UPW-LABFIXTURE-YES');
pp('chips: with the bottle\'s report published, the tested chip shows', str_contains($chipsLab, '<li>Third-party lab tested</li>') && pd_chips_html(['Third-party lab tested'], '') === '' && pd_chips_html([], 'UPW-LABFIXTURE-YES') === '');

/* the key band */
$key = pd_key_html(['h' => 'The four ingredients doing the heavy lifting.', 'p' => 'Four of them lead the work.†',
    'cards' => [['t' => 'Garcinia, 50% HCA (100 mg)', 'lines' => ['From the rind of Malabar tamarind.', 'Ate 15 to 30% fewer calories. (PMID 12037659)†']], ['t' => 'Chromium, 100 mcg', 'lines' => ['A trace mineral.']]],
    'stats' => ['29 ingredients', '0 caffeine', '**The only** GRAS-notified form', 'plain words']]);
pp('the key band: a section with its eyebrow, h2, lead, cards as h3 with real lists, and the stats row',
    str_starts_with($key, '<section class="pd-key" aria-labelledby="key-h">') && str_contains($key, '<p class="eyebrow">The key ingredients</p><h2 id="key-h">The four ingredients doing the heavy lifting.</h2>')
    && str_contains($key, '<p class="pd-key-lead">Four of them lead the work.<sup>&dagger;</sup></p>') && str_contains($key, '<div class="pd-key-cards pd-key-n2">')
    && substr_count($key, '<article class="pd-key-card"><h3>') === 2 && str_contains($key, '(<a class="pd-cite"') && str_contains($key, '<li><b>29</b> ingredients</li>') && str_contains($key, '<li><b>0</b> caffeine</li>')
    && str_contains($key, '<li><b>The only</b> GRAS-notified form</li>') && str_contains($key, '<li>plain words</li>'), $key);
pp('the key band takes the bottle\'s own name for itself, and prints nothing with nothing to show',
    str_contains(pd_key_html(['eyebrow' => 'The forms that matter', 'h' => 'H', 'cards' => [['t' => 'T', 'lines' => ['L']]]]), '<p class="eyebrow">The forms that matter</p>') && pd_key_html([]) === '' && pd_key_html('x') === '');
/* one line under the cards (PrimeMax's approved page): a plain paragraph after the cards and before the stats, never a card */
$keyNote = pd_key_html(['h' => 'H', 'cards' => [['t' => 'T', 'lines' => ['L']]], 'note' => 'Pine bark extract, 80 mg. (PMID 18037769, 9619120)†', 'stats' => ['9 ingredients']]);
pp('the key band\'s note prints as one paragraph between the cards and the stats, with its study links; none without one',
    str_contains($keyNote, '</article></div><p class="pd-key-note">Pine bark extract, <span class="pd-nw">80 mg</span>. (see <a class="pd-cite"') && str_contains($keyNote, '<sup>&dagger;</sup></p><ul class="pd-key-stats">')
    && substr_count($keyNote, '<article class="pd-key-card">') === 1 && !str_contains($key, 'pd-key-note') && !str_contains(pd_key_html(['h' => 'H', 'note' => ['x']]), 'pd-key-note'), $keyNote);
/* one line under the stat row (PressBalance, CardioFlow, UroBalance, MaxDetox: "One line under the stat row", final pass
   item 10): a paragraph after the stats, never a stat of its own, with its dagger; none without one */
$keyFoot = pd_key_html(['h' => 'H', 'cards' => [['t' => 'T', 'lines' => ['L']]], 'note' => 'Under the cards.', 'stats' => ['6 ingredients', '11 human studies'], 'stats_note' => 'Both sides, in two capsules a day.†']);
pp('the key band\'s line under the stat row prints as one paragraph after the stats, with its dagger, and the note stays above them',
    str_contains($keyFoot, '<li><b>11</b> human studies</li></ul><p class="pd-key-note pd-key-foot">Both sides, in two capsules a day.<sup>&dagger;</sup></p></div></section>')
    && substr_count($keyFoot, '<li>') === 3 && strpos($keyFoot, '<p class="pd-key-note">Under the cards.</p>') < strpos($keyFoot, '<ul class="pd-key-stats">')
    && !str_contains($key, 'pd-key-foot') && !str_contains(pd_key_html(['h' => 'H', 'stats' => ['1 a'], 'stats_note' => ['x']]), 'pd-key-foot'), $keyFoot);

/* who it is for */
$who = pd_who_html(['personas' => [['The busy professional.', 'Steady energy through a long workday.†']], 'fit' => ['You eat on the run.', 'You train hard.']]);
pp('who it is for: h2, personas as h3 cards, then "Best for you if" as a list',
    str_starts_with($who, '<section class="pd-who" aria-labelledby="who-h"><div class="wrap"><h2 class="h2" id="who-h">Who it is for</h2>') && str_contains($who, '<li><h3>The busy professional.</h3><p>Steady energy through a long workday.<sup>&dagger;</sup></p></li>')
    && str_contains($who, '<div class="pd-who-fit"><h3>Best for you if</h3><ul><li>You eat on the run.</li><li>You train hard.</li></ul></div>'), $who);
pp('who it is for: any part may be empty, a list may have no heading, and nothing prints with nothing to show',
    str_contains(pd_who_html(['fit_h' => '', 'fit' => ['Men who train.']]), '<div class="pd-who-fit"><ul><li>Men who train.</li></ul></div>') && !str_contains(pd_who_html(['fit' => ['x']]), 'pd-who-personas') && pd_who_html(['h' => 'Who it is for']) === '');

/* what the bottle does */
$does = pd_does_html([
    ['label' => 'Weight loss, with your plan', 'h' => 'Supports weight loss as part of a diet and exercise program.†', 'p' => 'You bring the meals.†', 'with' => 'garcinia (50% HCA), MCT oil.',
     'big' => [['n' => 'Up to 8.7% less body fat.', 't' => 'In a 1-year trial. (PMID 15159244)'], ['n' => '1.67 kg lighter.', 't' => 'On a 16-week program. (PMID 18326600)']], 'more' => ['CLA, 18 trials. (PMID 17490954)']],
    ['label' => 'Antioxidant chain', 'h' => 'The chain, link by link.†', 'p' => 'Story.', 'with' => 'NAC.', 'big' => [['n' => '31% more glutathione.', 't' => 'In eight days.']],
     'parts_h' => 'All four links:', 'parts' => [['Defend: TetraSOD®', 'Two sentences.'], ['Supply', 'More.']], 'diagram' => 'relay', 'tm' => 'Opitac® is a registered trademark of Mitsubishi Corporation Life Sciences Limited.'],
    ['label' => 'Energy', 'h' => 'Steady energy.†', 'p' => 'P.', 'with' => 'B6.', 'big' => [['n' => 'Within 4 hours.', 't' => 'T.']], 'diagram' => 'no-such-figure'],
    ['label' => 'No headline', 'h' => ''],
], 'On<Fire>');
pp('what it does: an eyebrow and an h2 with the (escaped) name, one article per outcome with a headline, numbered 01 to 03',
    str_starts_with($does, '<section class="pd-does" aria-labelledby="does-h">') && str_contains($does, '<div class="sec-head"><p class="sub">The benefits</p><h2 class="h2" id="does-h">What On&lt;Fire&gt; does for you</h2></div>') && substr_count($does, '<article class="pd-does-item"') === 3
    && str_contains($does, '<span class="pd-does-n" aria-hidden="true">01</span><span>Weight loss, with your plan</span>') && str_contains($does, '<h3 id="does-03-h">Steady energy.<sup>&dagger;</sup></h3>') && !str_contains($does, 'does-04-h'));
pp('what it does: the story, "Ingredients behind it", big numbers and "More proof" as a fold after them',
    str_contains($does, '<p class="pd-does-with"><span>Ingredients behind it</span> garcinia (50% HCA), MCT oil.</p>') && str_contains($does, '<p class="pd-big-n">Up to 8.7% less body fat.</p><p class="pd-big-t">In a 1-year trial. ('.$cite(15159244, 'see the study').')</p>')
    && strpos($does, '<p class="pd-big-n"><span class="pd-nw">1.67 kg</span> lighter.</p>') !== false
    && strpos($does, '<details class="pd-does-more"><summary>More proof</summary><ul><li>CLA, 18 trials.') > strpos($does, '<span class="pd-nw">1.67 kg</span> lighter.') && substr_count($does, '<details class="pd-does-more">') === 1);
$chain = (string)substr($does, (int)strpos($does, 'id="does-02-h"'), (int)strpos($does, 'id="does-03-h"') - (int)strpos($does, 'id="does-02-h"'));
pp('what it does: the approved order inside a section with steps: the story, the steps under their lead-in, the figure and the trademark line, then the big numbers',
    $chain !== '' && strpos($chain, 'pd-does-story') < strpos($chain, '<div class="pd-does-steps"><p class="pd-does-steps-h">All four links:</p><ol')
    && strpos($chain, 'pd-does-steps') < strpos($chain, 'pd-does-fig') && strpos($chain, 'pd-does-fig') < strpos($chain, 'pd-story-tm') && strpos($chain, 'pd-story-tm') < strpos($chain, 'pd-does-proof')
    && !str_contains(pd_does_html([['h' => 'H.', 'parts' => [['A', 'a']]]], 'X'), 'pd-does-steps-h'));
pp('what it does: one section may carry numbered parts, the relay figure and its trademark line; an unknown figure draws nothing',
    str_contains($does, '<ol class="pd-story-parts pd-does-parts"><li><span class="pd-story-n" aria-hidden="true">01</span><div><b>Defend: TetraSOD®</b><p>Two sentences.</p></div></li>') && substr_count($does, '<div class="pd-does-fig"><figure class="relay"') === 1
    && str_contains($does, '<p class="pd-story-tm">Opitac® is a registered trademark of Mitsubishi Corporation Life Sciences Limited.</p>') && pd_diagram_html('no-such-figure') === '' && pd_diagram_html('') === '' && isset(pd_diagrams()['relay']));
pp('what it does: nothing prints with no section', pd_does_html([], 'X') === '' && pd_does_html([['h' => '']], 'X') === '');
/* a value typed as a list where the template reads text prints nothing: no PHP warning, no "Array" on the page */
$warned = [];
set_error_handler(static function (int $no, string $msg) use (&$warned): bool { $warned[] = $msg; return true; });
$bad = pd_key_html(['h' => ['x'], 'p' => ['x'], 'eyebrow' => ['x'], 'cards' => [['t' => ['x'], 'lines' => ['L']]], 'stats' => ['1 a']])
    .pd_who_html(['h' => ['x'], 'personas' => [[['x'], 'text']], 'fit' => ['F']])
    .pd_does_html([['h' => 'H.', 'label' => ['x'], 'p' => ['x'], 'with' => ['x'], 'big' => [['n' => ['x'], 't' => 'T.']], 'parts_h' => ['x'], 'parts' => [['A', ['x']]], 'diagram' => ['x'], 'tm' => ['x']], ['h' => ['x']]], 'X')
    .pd_timeline_html([['when' => ['x'], 'h' => 'H.', 'p' => 'P.']]).implode('', array_map(static fn($q) => pd_rich($q[0]).pd_rich($q[1]), pd_faq_items([[['x'], 'A.']])));
restore_error_handler();
pp('a value typed as a list where text belongs prints nothing, with no PHP warning and no "Array"', !$warned && !str_contains($bad, 'Array') && str_contains($bad, 'pd-does-item'), implode(' | ', $warned));

/* the timeline */
$tl = pd_timeline_html([['when' => 'Day 1', 'h' => 'Set the routine.', 'p' => 'One capsule before breakfast.'], ['when' => 'Days 1 to 14', 'h' => 'Appetite settles.†', 'p' => 'Within three days (PMID 27166077).†'],
    ['when' => 'Weeks 3 to 5', 'h' => 'H3.', 'p' => 'P3.'], ['when' => 'Weeks 8 to 16', 'h' => 'H4.', 'p' => 'P4.'], ['when' => 'Months 6 to 12', 'h' => 'H5.', 'p' => 'P5.']], ' The bottle holds 30 servings.');
pp('the timeline: five stages on the existing step list, the page\'s bottle sentence after stage 1 only, daggers and links in place',
    str_starts_with($tl, '<ol class="expect-steps pd-timeline">') && substr_count($tl, '<li>') === 5 && str_contains($tl, '<li><em>Day 1</em><b>Set the routine.</b><span>One capsule before breakfast. The bottle holds 30 servings.</span></li>')
    && substr_count($tl, 'The bottle holds') === 1 && str_contains($tl, '<b>Appetite settles.<sup>&dagger;</sup></b><span>Within three days ('.$cite(27166077, 'see the study').').<sup>&dagger;</sup></span>') && pd_timeline_html([]) === '', $tl);

/* the questions */
$feel = [['When will I feel something?', 'A.', true, '']];
$own = pd_faq_items([['Will OnFire help me lose weight?', 'That is the job. (PMID 15159244)†'], ['How do I take OnFire?', 'One before breakfast.'], ['When will I feel something?', 'Repeat.'], ['', 'no question']]);
$generic = [['How do I take OnFire?', 'Label.'], ['Can I take it with my medication?', 'Ask.'], ['What if it is not for me?', 'Refund.']];
$order = array_column(pd_faq_order($feel, $own, $generic), 0);
pp('questions: "When will I feel something?" first, then the bottle\'s own, then the generic ones; a generic question with the same words is dropped',
    $order === ['When will I feel something?', 'Will OnFire help me lose weight?', 'How do I take OnFire?', 'Can I take it with my medication?', 'What if it is not for me?']
    && pd_faq_order($feel, $own, $generic)[2][1] === 'One before breakfast.' && count($own) === 3 && $own[0][4] === true, json_encode($order));
pp('questions: words are matched however they are cased or punctuated', pd_faq_key('How do I take OnFire?') === pd_faq_key('how do i take onfire') && pd_faq_key('Can I take it with my medication?') !== pd_faq_key('How do I take OnFire?'));
/* a bottle's own list is the whole list (final pass item 4: "How do I take CardioFlow?" was appended to its approved
   questions): a question listed alone keeps the page's own answer in that place, any other generic question is left off */
$ownList = pd_faq_list($feel, [['Will OnFire help me lose weight?', 'That is the job.†'], ['Can I take it with my medication?'], ['Why before breakfast?', 'The label\'s routine.'], ['What if it is not for me?'], ['A question the page never answers'], ['', 'no question'], ['When will I feel something?', 'Repeat.']],
    [['How do I take OnFire?', 'Label.'], ['Can I take it with my medication?', 'Ask.'], ['Is it vegan?', 'Yes.'], ['What if it is not for me?', 'Refund.']]);
pp('questions: a bottle\'s own list is the whole list, in its order; a question listed alone takes the page\'s own answer there, and no other generic question is appended',
    array_column($ownList, 0) === ['When will I feel something?', 'Will OnFire help me lose weight?', 'Can I take it with my medication?', 'Why before breakfast?', 'What if it is not for me?']
    && $ownList[2][1] === 'Ask.' && empty($ownList[2][4]) && $ownList[1][4] === true && $ownList[4][1] === 'Refund.' && pd_faq_list([], 'x', [['Q?', 'A.']]) === [], json_encode(array_column($ownList, 0)));
$blank = product_outcome('UPW-NOT-A-BOTTLE');
pp('a bottle with none of the new keys reads empty values for every one of them',
    $blank['eyebrow'] === '' && $blank['chips'] === [] && $blank['key'] === [] && $blank['who'] === [] && $blank['does'] === [] && $blank['timeline'] === [] && $blank['faq'] === [] && $blank['seo_desc'] === '' && $blank['pd_points'] === []);

/* ------------------------------------------------------------------ 2. the page */
$page = pp_read($root, 'm/product.php');
$order = ['the buy section' => '<section class="v2-product-detail">', 'the guarantee card' => 'class="pd-guar"', 'the chips' => 'pd_chips_html(', 'the line under them' => 'class="pd-reassure"',
    'the key band, who it is for and what it does' => 'echo pd_key_html($__po[\'key\'] ?? []), pd_who_html($__po[\'who\'] ?? []), pd_does_html(', 'How it works' => '<section class="pd-banner', 'the story' => '<section class="pd-story"',
    'What to expect' => '<section class="pd-expect"', 'How it compares' => 'class="pd-compare"', 'What\'s inside' => '<section class="pd-facts"', 'the science' => 'echo research_html(', 'About' => '<section class="pd-about"',
    'the questions' => '<section class="pd-howto"', 'reviews' => 'id="reviews"', 'related bottles' => 'class="stars-band"'];
$pos = []; foreach ($order as $k => $needle) $pos[$k] = strpos($page, $needle);
$ok = !in_array(false, $pos, true); $prev = -1; foreach ($pos as $at) { if ($at === false || $at <= $prev) { $ok = false; break; } $prev = $at; }
pp('the product page draws its blocks in the approved order: buy box, guarantee, chips, key band, who, does, How it works, story, timeline, compare, What\'s inside, science, About, questions, reviews', $ok, json_encode($pos));
pp('the first screen: the eyebrow falls back to the goal, up to five bullets, and the bottle\'s own search description is used as written',
    str_contains($page, "\$__eyebrow !== '' ? pd_rich(\$__eyebrow) : esc(\$GOAL_LABELS[\$__goal] ?? 'Upward')") && str_contains($page, "(array)(\$__po['pd_points'] ?? [])), 'strlen')), 0, 5);")
    && str_contains($page, "if (\$__seoDesc !== '') \$PDESC = \$__seoDesc;") && str_contains($page, "product_outcome(\$__seoSku)['seo_desc']"));
pp('the chips ask the lab gate with the page\'s own SKU, and the line under them does not repeat a tested chip',
    str_contains($page, "pd_chips_html(\$__po['chips'] ?? [], \$__labSku)") && str_contains($page, "(\$__labs && !\$__chipLab) ? 'Third-party lab tested' : ''"));
/* a bottle's own line under the chips (MaxDetox's approved safety line): only where its copy has one, right after the chips, through pd_rich, opening the label fold */
$__cnAt = strpos($page, "\$__chipNote = pd_str(\$__po['chips_note'] ?? '');");
pp('the line a bottle\'s copy puts under its chips prints right after them, through pd_rich, links to the label fold, and prints nothing where unset',
    $__cnAt !== false && strpos($page, 'echo $__chips;') < $__cnAt && $__cnAt < strpos($page, 'class="pd-reassure"')
    && str_contains($page, "if (\$__chipNote !== '') echo '<p class=\"pd-seelabel pd-chipnote\">', \$__facts ? '<a href=\"#facts\" data-open-label><span>'.pd_rich(\$__chipNote).' <span aria-hidden=\"true\">&rsaquo;</span></span></a>' : pd_rich(\$__chipNote), '</p>'; ?>"));
pp('the timeline replaces the thirty-day steps when set, for a short program too, with the bottle sentence after stage 1 and the guarantee as its own line',
    str_contains($page, '$__steps = !$program || $__tl;') && str_contains($page, '<h2 class="h2" id="expect-h">What to expect over time</h2>') && str_contains($page, 'pd_timeline_html($__tl, $__exNote)')
    && str_contains($page, '<p class="pd-expect-guar"><b>Day 30: Love it, or your money back.</b>') && str_contains($page, 'Your first thirty days, step by step.'));
pp('the questions: a bottle with its own list shows that list only (the feel question, then its approved order, nothing appended), its own printed through pd_rich',
    str_contains($page, '$__qs = pd_faq_list(array_slice($__qs, 0, $__nFirst), $__ownFaq, array_slice($__qs, $__nFirst));') && str_contains($page, "!empty(\$__qa[4]) ? pd_rich(\$__q) : esc(\$__q)")
    && !str_contains($page, 'pd_faq_order(array_slice($__qs, 0, $__nFirst), $__own, array_slice($__qs, $__nFirst))'));
/* the compare rows and the What's inside lead keep a number with its unit on a phone, as the new blocks do: "Benfotiamine,
   250 / mg" and "alpha lipoic acid 300 / mg" split at 375 and 390 px (GlucoseMax's re-verify, 2026-12-09) */
pp('the compare rows and the What\'s inside lead print through pd_rich, so "250 mg" never breaks after the 250',
    str_contains($page, '<tr><td><?= pd_rich((string)$__cr[0]) ?></td><td class="y"><?= pd_rich((string)$__cr[1]) ?></td><td><?= pd_rich((string)$__cr[2]) ?></td></tr>')
    && str_contains($page, '<?= pd_rich($__inLead) ?><sup>&dagger;</sup>') && !str_contains($page, 'esc((string)$__cr[') && !str_contains($page, 'esc($__inLead)'));
pp('the outcome blocks are never drawn for a pack (its outcome holds no blocks)', str_contains($page, "\$__po = (!\$isPack && function_exists('product_outcome')) ? product_outcome(facts_sku(\$p)) : ['outcome' => ''];")
    && str_contains($page, "\$__eyebrow = (!\$isPack && function_exists('product_outcome'))"));
$css = pp_read($root, 'm/inc/upward.css');
pp('the new blocks have their styles, phone first: one card a column, More proof a 44 px fold, no new colours',
    str_contains($css, '.pd-key-cards{display:grid;grid-template-columns:minmax(0,1fr)') && str_contains($css, '.pd-does-more summary{') && preg_match('/\.pd-does-more summary\{[^}]*min-height:44px/', $css) === 1
    && str_contains($css, '.pd-chips{') && str_contains($css, '.pd-cite{') && str_contains($css, '.pd-research-group{') && str_contains($css, '.expect-steps.pd-timeline'));
$tplCss = (string)preg_replace('/^.*?(\/\* 34, continued\. The outcome blocks.*?)\n\/\* 35\..*$/s', '$1', $css);
pp('the template\'s styles use the site\'s colour variables only (no new hex colour but white)', $tplCss !== $css && !preg_match('/#(?!fff\b)[0-9a-f]{3,6}\b/i', $tplCss), (string)(preg_match('/#(?!fff\b)[0-9a-f]{3,6}\b/i', $tplCss, $hx) ? $hx[0] : ''));

/* ------------------------------------------------------------------ 3. every converted bottle */
$pages = require $root.'/database/seed/product_pages.php';
$newKeys = ['eyebrow', 'chips', 'key', 'who', 'does', 'timeline', 'faq', 'seo_desc'];
$converted = array_keys(array_filter($pages, static fn($b) => is_array($b) && array_intersect($newKeys, array_keys($b))));
echo '(converted bottles: '.($converted ? implode(', ', $converted) : 'none yet').")\n";
$studyPmids = []; foreach ($studies as $k => $s) if (!empty($s['pmid'])) $studyPmids[(string)$s['pmid']] = true;
/* the words that never ship (CONTEXT.md, copy rules) */
$banned = '/\b(treat|treats|treated|treating|treatment|cures?|cured|prevent|prevents|prevented|prevention|heal|heals|healed|healing)\b|clinically proven|fda[- ]approved|\bdetox\b|lighten|whiten|brighten|zero side effects|mg of glutathione|every amount printed|every dose printed'
    .'|\bUTIs?\b|infection|diabet|hypertens|prostate enlargement|enlarged prostate|\bBPH\b|cancer|depression|\bobes(e|ity)\b|disease|may help|trials were small|not tested|fall short|\bunlock|\belevate|game[- ]changer|it\'s not|made in the usa|\x{2014}|\x{2013}/iu';
$conditional = '/\[With your yes|If you confirm|If confirmed|\(If you confirm|Checked and left out|owner question|chair note|build note/i';
/* the label checks below read an amount with its unit. A unit per volume ("1.36 mg/L", a blood level) is a concentration a
   study measured, never an amount in the bottle; and a food set beside the bottle ("more activity than a 50 g serving of
   natto, which averages 1,500 FU") gives the food's own amount (CardioFlow, 2026-12-09). Nothing else is exempt. */
$amountRe = '/(\d[\d,]*(?:\.\d+)?)\s?(mg|mcg|iu|fu|cfu)\b(?!\/(?:l|dl|ml)\b)/i';
$foodAmount = '/\b\d+ ?g serving of [a-z]+, which averages \d[\d,]*(?:\.\d+)? ?(?:mg|mcg|iu|fu|cfu)\b/i';
$amountsIn = static fn(string $t): array => preg_match_all($amountRe, (string)preg_replace($foodAmount, '', $t), $mx) ? $mx[0] : [];
pp('the label check skips a blood level ("1.36 mg/L") and a food\'s own average beside the bottle, and reads every other amount',
    $amountsIn('raised blood CoQ10 by a median 1.36 mg/L.') === [] && $amountsIn('More activity than a 50 g serving of natto, which averages 1,500 FU.') === []
    && $amountsIn('CardioFlow gives 1,500 FU, more than natto.') === ['1,500 FU'] && $amountsIn('A 50 g serving of natto, which averages 1,500 FU, and 90 mg of CoQ10.') === ['90 mg']
    && $amountsIn('Take 1.36 mg / L') === ['1.36 mg'] && $amountsIn('90 mg/day') === ['90 mg'] && $amountsIn('5 mg/dL and 2 mcg/mL') === []);
require_once $root.'/m/inc/learn.php';
preg_match_all("/'sku'=>'(UPW-[A-Z0-9-]+)'[^\n]*?'goal'=>'([a-z]+)'/", pp_read($root, 'm/inc/lib.php'), $lineupGoals, PREG_SET_ORDER);
$goalOf = []; foreach ($lineupGoals as $g) $goalOf[$g[1]] = $g[2];
$guideQ = []; foreach ($goalOf as $gs => $goal) foreach ((array)(learn_for_goal($goal)['faq'] ?? []) as $fq) $guideQ[$gs][] = (string)($fq['q'] ?? '');
foreach ($converted as $sku) {
    $b = $pages[$sku]; $o = product_outcome($sku); $f = supplement_facts($sku); $name = (string)($f['name'] ?? $sku);
    /* every string the page prints from the new keys, and its first-screen lines */
    $strings = static function ($v) use (&$strings): array { if (is_string($v)) return [$v]; $out = []; if (is_array($v)) foreach ($v as $x) $out = array_merge($out, $strings($x)); return $out; };
    $fields = []; foreach (array_merge($newKeys, ['pd_head', 'pd_points', 'chips_note', 'hl_why']) as $k) $fields[$k] = $strings($b[$k] ?? []);
    $all = implode("\n", array_merge(...array_values($fields)));
    $eyebrow = array_map('trim', explode('·', (string)($b['eyebrow'] ?? '')));
    pp("{$name}: the eyebrow names three outcomes (\"A · B · C\")", count($eyebrow) === 3 && !in_array('', $eyebrow, true), (string)($b['eyebrow'] ?? ''));
    pp("{$name}: five bullets under the headline", count((array)($b['pd_points'] ?? [])) === 5);
    pp("{$name}: four chips, with no dagger", count((array)($b['chips'] ?? [])) === 4 && !str_contains(implode(' ', (array)($b['chips'] ?? [])), '†'));
    $key = (array)($b['key'] ?? []); $cards = (array)($key['cards'] ?? []);
    /* two to four cards, each with a title. One explicit exception per bottle, where its approved copy has more: PrimeMax's
       (primemax.md, 2026-12-08) has six ingredient cards; its "one line under the cards" is the band's note, not a card */
    $keyCards = [
        'UPW-PRIMEMAX-60' => 6,
        /* thrive.md (2026-12-08), "The forms that matter": five cards, LactoSpore®, the B group, vitamins C and E, the
           chelated minerals, and the blend with spirulina */
        'UPW-THRIVE-60' => 5,
    ];
    pp("{$name}: the key band has a headline, a lead, ".(isset($keyCards[$sku]) ? "{$keyCards[$sku]} cards" : 'two to four cards').' with a title and lines, and a stats row'.(isset($key['note']) ? ', and its note is text' : ''),
        trim((string)($key['h'] ?? '')) !== '' && trim((string)($key['p'] ?? '')) !== ''
        && (isset($keyCards[$sku]) ? count($cards) === $keyCards[$sku] : count($cards) >= 2 && count($cards) <= 4)
        && !array_filter($cards, static fn($c) => !is_array($c) || trim((string)($c['t'] ?? '')) === '' || !pd_strings($c['lines'] ?? [])) && count(pd_strings($key['stats'] ?? [])) >= 2
        && (!isset($key['note']) || pd_str($key['note']) !== ''));
    /* a stat is a short item; a sentence (one that ends with a full stop or a dagger) is the line under the row,
       'stats_note' (final pass item 10: four approved lines had been drawn as the row's last stat) */
    $statSentences = array_values(array_filter(pd_strings($key['stats'] ?? []), static fn($s) => (bool)preg_match('/[.†]$/u', $s)));
    pp("{$name}: every stat is a short item, and a line under the row is its own paragraph ('stats_note')", !$statSentences && (!isset($key['stats_note']) || pd_str($key['stats_note']) !== ''), implode(' | ', $statSentences));
    $does = (array)($b['does'] ?? []);
    /* one section a bottle's approved copy prints with no big number, by its label: urobalance.md, 2026-12-08, "For men:
       prostate wellness", "No big number here" (every human pumpkin seed trial ran in men with a diagnosed condition) */
    $noBig = ['UPW-UROBALANCE-60' => 'For men: prostate wellness'];
    pp("{$name}: three to five outcome sections, each with a label, headline, story, ingredients and at least one big number",
        count($does) >= 3 && count($does) <= 5 && !array_filter($does, static fn($d) => !is_array($d) || trim((string)($d['label'] ?? '')) === '' || trim((string)($d['h'] ?? '')) === '' || trim((string)($d['p'] ?? '')) === '' || trim((string)($d['with'] ?? '')) === ''
            || (!array_filter((array)($d['big'] ?? []), static fn($x) => is_array($x) && trim((string)($x['n'] ?? '')) !== '') && ($noBig[$sku] ?? null) !== trim((string)($d['label'] ?? '')))));
    $diagrams = array_filter(array_map(static fn($d) => (string)($d['diagram'] ?? ''), $does), 'strlen');
    /* the approved CellifeIQ page (2026-12-08) draws two figures, Fig. 2 under its stem cell section and Fig. 1 under its
       antioxidant chain, each with its numbered parts: so at most two sections carry parts or a figure, a figure is drawn
       once, and one section at most carries the trademark line */
    pp("{$name}: any figure it names is registered and drawn once, at most two sections carry parts or a figure, and at most one a trademark line",
        !array_diff($diagrams, array_keys(pd_diagrams())) && count(array_unique($diagrams)) === count($diagrams)
        && count(array_filter($does, static fn($d) => !empty($d['parts']) || !empty($d['diagram']))) <= 2 && count(array_filter($does, static fn($d) => !empty($d['tm']))) <= 1);
    $tl = (array)($b['timeline'] ?? []);
    pp("{$name}: five timeline stages, each with its time, headline and text", count($tl) === 5 && !array_filter($tl, static fn($s) => !is_array($s) || trim((string)($s['when'] ?? '')) === '' || trim((string)($s['h'] ?? '')) === '' || trim((string)($s['p'] ?? '')) === ''));
    $tlText = implode(' ', $strings($tl));
    pp("{$name}: the timeline promises no result: no \"notice\", \"results\", \"you'll feel\", \"guarantee\", \"treat\" or \"clinically\"", !preg_match('/\b(notice|results?|you\'ll feel|you will feel|guarantee|treat|clinically)\b/i', $tlText), (string)(preg_match('/.{0,30}\b(notice|results?|you\'ll feel|you will feel|guarantee|treat|clinically)\b.{0,30}/i', $tlText, $mm) ? $mm[0] : ''));
    /* the studies */
    $sci = (array)($b['science'] ?? []);
    $sciKeys = array_is_list($sci) ? $sci : array_merge(...array_values(array_map(static fn($x) => (array)$x, $sci)));
    pp("{$name}: its studies are grouped by outcome, two to eighteen, each shown once", !array_is_list($sci) && count($sciKeys) >= 2 && count($sciKeys) <= 18 && count(array_unique($sciKeys)) === count($sciKeys)
        && !array_filter($sciKeys, static fn($k) => !study_shown($studies[$k] ?? null)) && !array_filter(array_keys($sci), static fn($g) => !is_string($g) || trim($g) === ''));
    /* a 'context' record (an animal study, a study of no ingredient, a safety study) is linked from the copy, never a card */
    $ctx = array_values(array_filter($sciKeys, static fn($k) => !empty($studies[$k]['context'])));
    pp("{$name}: no study card is a record kept for context only", !$ctx, implode(', ', $ctx));
    /* its own "Can I take it with my medication?" replaces the page's, so it ends with the label caution word for word */
    foreach (pd_faq_items($b['faq'] ?? []) as $qa) if (pd_faq_key($qa[0]) === pd_faq_key('Can I take it with my medication?'))
        pp("{$name}: its own medication answer gives the label caution word for word", (string)($f['caution'] ?? '') !== '' && str_ends_with($qa[1], 'The label says: '.(string)$f['caution']), $qa[1]);
    /* a marker, alone in its parenthesis or beside a source ("(J Nutr 2001, PMID 11238795)", "(PMID 24723963, full text)"):
       pd_rich() links both, so both are held to the rules below (final pass item 3) */
    preg_match_all('/\((?:[^()]*?,\s*)?PMIDs? (\d{4,9}(?:\s*(?:,|;|and)\s*\d{4,9})*)(?:\s*,[^()]*)?\)/', $all, $pm);
    $cited = []; foreach ($pm[1] as $list) foreach (preg_split('/\s*(?:,|;|and)\s*/', $list) ?: [] as $id) $cited[$id] = true;
    /* a study the copy cites for background, not a study of an ingredient, has no record there (every record belongs to a
       guide ingredient: tests/research_test.php). One explicit list: PrimeMax's testosterone section cites the
       Massachusetts Male Aging Study, a population cohort of 1,156 men (primemax.md, 2026-12-08) */
    $background = ['UPW-PRIMEMAX-60' => ['11836290'],
        /* thrive.md (2026-12-08), "Cited inline in the copy (no card)": the CDC's fruit and vegetable intake (34990439), the
           NHANES shortfalls and intakes (32531972) and multivitamin users (28792457), population data, not studies of an
           ingredient. 32823974 is NOT population data: it is a multivitamin trial (healthy adults 55 to 75, 12 weeks) whose
           main immune outcome was null. thrive.md:355 approves it "inline only" for its blood vitamin C (+126%) and zinc (+43%),
           with no record and no card. That is an approved exception to the SPEC carry-over "every PMID linked inline has a
           record that passes study_shown() (no 'patients', no 'null')", reported to the lead (Thrive last repair, 2026-12-10).
           If the lead holds the rule, the "Fills the gaps" More proof line and the Month 3 timeline numbers come off */
        'UPW-THRIVE-60' => ['34990439', '32531972', '28792457', '32823974'],
        /* cardioflow.md (2026-12-08), Stamina > More proof: "History: garlic was given to the original Olympic athletes ...
           (J Nutr 2001, PMID 11238795)". Rivlin's historical review of garlic, not a study of people taking it, so it has no
           record and is no study card; pd_rich() links it now that a source may share the parenthesis (final pass item 3) */
        'UPW-CARDIOFLOW-60' => ['11238795']];
    $bg = array_fill_keys($background[$sku] ?? [], true);
    $unknown = array_keys(array_diff_key($cited, $studyPmids, $bg));
    pp("{$name}: every PubMed id the page cites has its record in ingredient_studies.php".($bg ? ' (background: '.implode(', ', array_keys($bg)).')' : ''), !$unknown && !array_intersect_key($bg, $studyPmids) && !array_diff_key($bg, $cited), implode(', ', $unknown));
    /* and a record the page may show: no study in patients and no null result, in the copy as on the cards */
    $notShown = array_values(array_filter(array_keys(array_diff_key($cited, $bg)), static fn($id) => !array_filter($studies, static fn($s) => (string)($s['pmid'] ?? '') === (string)$id && study_shown($s))));
    pp("{$name}: every study the copy links is one a page may show (not a patient study, not a null result)", !$notShown, implode(', ', $notShown));
    $onPage = $cited; foreach ($sciKeys as $k) if (!empty($studies[$k]['pmid'])) $onPage[(string)$studies[$k]['pmid']] = true;
    $counts = preg_match_all('/\b(\d+) (?:published |human )+studies\b/i', $all, $cm) ? array_unique(array_map('intval', $cm[1])) : [];
    /* the stated count is the number of distinct studies the page links (SPEC). One explicit exception per bottle, where its
       approved copy defines the count as its study cards instead */
    $countsCards = [
        /* pressbalance.md, 2026-12-08: "Eleven cards on the page, in five groups by outcome"; the stat and chip "11 human
           studies" count the eleven cards under The science, and three more studies (26051429, 30764582, 16930802) are
           linked line by line in the copy */
        'UPW-PRESSBALANCE-60' => true,
        /* APPROVED.md, 2026-12-08: "Ten new study cards take the page from 8 to 18"; the stat "18 published studies" counts
           the eighteen cards under The science, and five more studies are linked line by line in the copy */
        'UPW-CELLIFEIQ-60' => true,
        /* cardioflow.md, 2026-12-08: "Eleven cards in four groups"; the stat "11 published human studies" counts the eleven
           cards under The science, and three more studies (8457236, 35342994, 2779364) are linked line by line in the copy */
        'UPW-CARDIOFLOW-60' => true,
        /* allprod/build/md/glucosemax.md, 2026-12-08: the approved doc defines its stat "12 published human studies" as the
           twelve numbered study cards of its "The studies we add" table. The nine studies it cites line by line ("Cited in
           the copy, no card needed") are left out of that count by design: six human studies of its ingredients (28501729,
           30142838, 1776825, 33727798, 21870106, 36558446), two human studies that test no ingredient (33846643, 30951762)
           and one animal study (26174047). The page links 21 distinct PMIDs in all. */
        'UPW-GLUCOSEMAX-60' => true,
        /* primemax.md, 2026-12-08: "We add 10, for 18 in all, shown in five groups by outcome plus the zinc form card"; the
           stat "18 published studies" counts the eighteen cards, and four more studies are linked line by line in the copy */
        'UPW-PRIMEMAX-60' => true,
    ];
    $cardCount = count(array_unique(array_filter(array_map(static fn($k) => (string)($studies[$k]['pmid'] ?? ''), $sciKeys), 'strlen')));
    $expected = isset($countsCards[$sku]) ? $cardCount : count($onPage);
    pp("{$name}: a stated \"N published studies\" is ".(isset($countsCards[$sku]) ? 'its number of study cards' : 'the number of studies the page links')." ({$expected})",
        !array_filter($counts, static fn($n) => $n !== $expected), implode(', ', $counts));
    /* the words */
    pp("{$name}: none of the words the copy rules rule out, and no em or en dash, in any field", !preg_match($banned, $all), (string)(preg_match('/.{0,30}(?:'.trim(substr($banned, 1, strrpos($banned, '/') - 1)).').{0,30}/iu', $all, $mm) ? $mm[0] : ''));
    pp("{$name}: no conditional line, owner question or note from the proposals", !preg_match($conditional, $all));
    $faqQ = array_map(static fn($x) => pd_faq_key(pd_pair($x)[0]), (array)($b['faq'] ?? []));
    /* an entry is a whole pair, or a question alone that the page answers itself (final pass item 4: its approved list
       keeps the page's own answer there): how to take it, the label caution, the guarantee or its goal guide's question */
    $pageQ = array_map('pd_faq_key', array_merge(['How do I take '.$name.'?', 'Can I take it with my medication?', 'What if it is not for me?'], $guideQ[$sku] ?? []));
    $faqBad = array_values(array_filter((array)($b['faq'] ?? []), static fn($x) => !is_array($x) || count($x) > 2 || (pd_pair($x)[1] === '' && (count($x) !== 1 || !in_array(pd_faq_key(pd_pair($x)[0]), $pageQ, true)))));
    pp("{$name}: its own questions are whole pairs or questions the page answers itself, and never repeat \"When will I feel something?\"", pd_faq_items($b['faq'] ?? []) && !$faqBad && !in_array(pd_faq_key((string)($o['feel'][0] ?? 'When will I feel something?')), $faqQ, true), json_encode($faqBad));
    /* a bottle that answers "Can I take it with my medication?" among its own questions (its approved list places it there)
       replaces the page's generic answer, so it still opens "Ask your doctor first" and ends with "The label says: " and the
       label's caution word for word. What comes between is the approved copy's own (PressBalance adds two sentences, so an
       exact match to the generic answer cannot hold for every bottle; re-verify, 2026-12-09) */
    $medOwn = array_values(array_filter(pd_faq_items($b['faq'] ?? []), static fn($qa) => pd_faq_key($qa[0]) === pd_faq_key('Can I take it with my medication?')));
    if ($medOwn) pp("{$name}: its own \"Can I take it with my medication?\" asks for the doctor first and ends with the label caution word for word", count($medOwn) === 1 && trim((string)($f['caution'] ?? '')) !== ''
        && str_starts_with((string)$medOwn[0][1], 'Ask your doctor first') && str_ends_with((string)$medOwn[0][1], ' The label says: '.(string)$f['caution']), (string)$medOwn[0][1]);
    if (!in_array($sku, ['UPW-ONFIRE-60', 'UPW-MAXDETOX-60'], true)) {
        $claimText = implode("\n", array_merge($fields['eyebrow'], $fields['chips'], $fields['key'], $fields['does'], $fields['timeline'], $fields['pd_head'], $fields['pd_points']));
        pp("{$name}: no weight-loss line in its claims (its label prints none)", !preg_match('/weight[- ]loss|lose weight|weight management/i', $claimText));
    }
    /* every amount with a unit in the bullets, chips and key cards is the label's (a study sentence, the one carrying its PMID, may give the amount studied;
       a marker standing on its own after the full stop, "... They felt just as full. (PMID 12037659)", cites the sentences before it back to the last marker) */
    $label = strtolower(implode(' | ', array_map(static fn($r) => ($r['n'] ?? '').' '.($r['a'] ?? '').' '.($r['note'] ?? '').' '.($r['dv'] ?? ''), (array)($f['rows'] ?? []))));
    $amountLines = array_merge($fields['pd_points'], $fields['chips'], array_map(static fn($c) => (string)($c['t'] ?? ''), $cards));
    foreach ($cards as $c) foreach (pd_strings($c['lines'] ?? []) as $l) foreach (pp_uncited($l, $name) as $sentence) $amountLines[] = $sentence;
    foreach (pp_uncited(pd_str($key['note'] ?? ''), $name) as $sentence) $amountLines[] = $sentence;   /* the line under the cards */
    foreach (pp_uncited(pd_str($key['stats_note'] ?? ''), $name) as $sentence) $amountLines[] = $sentence;   /* and the line under the stats */
    $amounts = (string)preg_replace($foodAmount, '', str_replace("\u{00A0}", ' ', implode("\n", $amountLines)));   /* a no-break space between an amount and its unit reads as a space */
    preg_match_all($amountRe, $amounts, $m);
    $off = []; foreach ($m[0] as $i => $whole) if (!str_contains($label, strtolower($m[1][$i].' '.$m[2][$i]))) $off[] = $whole;
    preg_match_all('/(\d+(?:\.\d+)?%)/', $amounts, $m);
    foreach (array_unique($m[1]) as $pct) if (!str_contains($label, $pct)) $off[] = $pct;
    pp("{$name}: every amount and percentage in the bullets, chips and key cards is one its label prints", !$off, implode(', ', array_unique($off)));
    /* and in the outcome sections (carry-over, 2026-12-09): the label, headline, story, "Ingredients behind it", the big
       figure, the steps and the trademark line are held to the label in full; a big number's sentence and a "More proof"
       line may give a study's own amount only in a sentence its PubMed marker cites. Amounts with a unit only: a big
       figure ("15 to 30% fewer calories.") is a study result, not the bottle's percentage. */
    $doesLines = [];
    foreach ($does as $d) {
        if (!is_array($d)) continue;
        foreach ((array)($d['big'] ?? []) as $x) if (is_array($x)) { $doesLines[] = (string)($x['n'] ?? ''); foreach (pp_uncited((string)($x['t'] ?? ''), $name) as $sentence) $doesLines[] = $sentence; }
        foreach (pd_strings($d['more'] ?? []) as $t) foreach (pp_uncited($t, $name) as $sentence) $doesLines[] = $sentence;
        $rest = $d; unset($rest['big'], $rest['more'], $rest['diagram']);
        $doesLines = array_merge($doesLines, $strings($rest));
    }
    preg_match_all($amountRe, (string)preg_replace($foodAmount, '', implode("\n", $doesLines)), $m);
    $off = []; foreach ($m[0] as $i => $whole) if (!str_contains($label, strtolower($m[1][$i].' '.$m[2][$i]))) $off[] = $whole;
    pp("{$name}: every amount in its outcome sections is one its label prints (a study's own amount only in the sentence its PubMed marker cites)", !$off, implode(', ', array_unique($off)));
    /* the blocks as the page draws them, with their study links */
    $drawn = pd_key_html($b['key'] ?? []).pd_who_html($b['who'] ?? []).pd_does_html($b['does'] ?? [], $name).pd_timeline_html($b['timeline'] ?? []).pd_chips_html($b['chips'] ?? [], '');
    foreach (pd_faq_items($b['faq'] ?? []) as $qa) $drawn .= pd_rich($qa[0]).pd_rich($qa[1]);
    $markers = preg_match_all('/PMIDs? \d/', implode("\n", array_merge($fields['key'], $fields['who'], $fields['does'], $fields['timeline'], $fields['faq'], $fields['chips'])));
    pp("{$name}: its blocks render with a PubMed link for every study marker and leave no raw marker, ** or † behind",
        substr_count($drawn, 'class="pd-cite"') >= $markers && !preg_match('/PMIDs? \d|\*\*|†/u', strip_tags($drawn))
        /* the key band and the outcome sections always draw; Who it is for only where the copy has one (CellifeIQ's has none) */
        && str_contains($drawn, '<section class="pd-key"') && str_contains($drawn, '<section class="pd-does"') && (empty($b['who']) || str_contains($drawn, '<section class="pd-who"')));
    if (isset($b['pd_head'])) pp("{$name}: its headline is stored without the dagger the page adds", !str_contains((string)$b['pd_head'], '†'));
    /* the line under the chips is a safety or credential line, not a claim: one line, no dagger, no study marker, no › (the page adds it), and any number in it is the label's */
    if (isset($b['chips_note'])) {
        $note = $b['chips_note']; preg_match_all('/\d+/', is_string($note) ? $note : '', $nm);
        $noteOff = array_values(array_filter($nm[0], static fn($n) => !preg_match('/\b'.$n.'\b/', (string)($f['caution'] ?? '').' '.$label)));
        pp("{$name}: the line under its chips is one plain line, with no dagger, study marker or ›, and only the label's numbers", is_string($note) && trim($note) !== '' && !preg_match('/†|\(PMID|›|\n/u', $note) && !$noteOff, implode(', ', $noteOff));
    }
    /* its own "why" lines for its highlight cards (final pass item 2): each for one of the four cards the page draws, a
       claim with its dagger, printed on its own card in place of the shared guide line, and on no other page */
    if (isset($b['hl_why'])) {
        $hlKeys = array_map(static fn($h) => (string)$h['key'], product_highlights($sku, 4));
        $hlHtml = html_entity_decode(highlights_html($sku, 4), ENT_QUOTES, 'UTF-8');
        $hlBad = [];
        foreach ((array)$b['hl_why'] as $ing => $line) {
            if (!in_array($ing, $hlKeys, true) || !is_string($line) || !str_ends_with(trim($line), '†') || !str_contains($hlHtml, '<p class="hl-why">'.trim($line).'</p>')) { $hlBad[] = (string)$ing; continue; }
            foreach (facts_all() as $other => $of) if ($other !== $sku && str_contains(html_entity_decode(highlights_html($other, 6), ENT_QUOTES, 'UTF-8'), trim($line))) $hlBad[] = $ing.' on '.$of['name'];
            if (str_contains(json_encode(ingredients_all(), JSON_UNESCAPED_UNICODE), json_encode(trim($line), JSON_UNESCAPED_UNICODE))) $hlBad[] = $ing.' in the shared guide';
        }
        pp("{$name}: its own highlight lines are for cards it draws, end with the dagger, print on its own cards only and never in the shared guide", (bool)$b['hl_why'] && !$hlBad, implode(', ', $hlBad));
    }
}

/* PressBalance (approved 2026-12-08). Its stat row and chip say "11 human studies": the approved page counts its eleven
   study cards ("Eleven cards on the page, in five groups by outcome"), and three more studies are linked line by line in
   its copy, so the count is held to the cards, as CellifeIQ's is. Its own medication answer is the approved one word for
   word: the generic opening, two added sentences, then the label caution (pressbalance.md, "two sentences added"). */
if (isset($pages['UPW-PRESSBALANCE-60'])) {
    $pb = $pages['UPW-PRESSBALANCE-60'];
    $pbFlat = static function ($v) use (&$pbFlat): array { if (is_string($v)) return [$v]; $out = []; if (is_array($v)) foreach ($v as $x) $out = array_merge($out, $pbFlat($x)); return $out; };
    $pbSci = (array)($pb['science'] ?? []); $pbKeys = array_is_list($pbSci) ? $pbSci : array_merge(...array_values(array_map(static fn($x) => (array)$x, $pbSci)));
    $pbCards = count(array_unique(array_filter(array_map(static fn($k) => study_shown($studies[$k] ?? null) ? (string)$studies[$k]['pmid'] : '', $pbKeys), 'strlen')));
    $pbStated = preg_match_all('/\b(\d+) human studies\b/i', implode("\n", array_merge($pbFlat($pb['key'] ?? []), $pbFlat($pb['chips'] ?? []))), $pbm) ? array_unique(array_map('intval', $pbm[1])) : [];
    pp('PressBalance: its "11 human studies" (stat row and chip) is its eleven study cards', $pbCards === 11 && count(product_research('UPW-PRESSBALANCE-60', 6)) === 11 && $pbStated === [11], $pbCards.' cards, stated '.implode(', ', $pbStated));
    $pbMed = ''; foreach (pd_faq_items($pb['faq'] ?? []) as $qa) if (pd_faq_key($qa[0]) === pd_faq_key('Can I take it with my medication?')) $pbMed = $qa[1];
    pp('PressBalance: its medication answer is the approved one, ending with the label caution word for word', $pbMed === 'Ask your doctor first, and never change a prescription on your own. Tell your doctor if you take a blood thinner or aspirin, or have surgery coming up. Garlic supplements can raise bleeding risk, and CoQ10 can interact with warfarin. The label says: '.(string)(supplement_facts('UPW-PRESSBALANCE-60')['caution'] ?? '-'), $pbMed);
}

/* UroBalance (approved 2026-12-08). "8 published human studies" is the eight study cards, which are every study the page
   links; the prostate section is the one with no proof (above); its questions are the approved ten in the approved
   order, "How fast will I feel it?" second, with no "When will I feel something?" before them; and flow stays for women
   and men, never the night (urobalance.md, the lead's notes). */
if (isset($pages['UPW-UROBALANCE-60'])) {
    $ub = $pages['UPW-UROBALANCE-60'];
    $ubSci = (array)($ub['science'] ?? []); $ubKeys = array_is_list($ubSci) ? $ubSci : array_merge(...array_values(array_map(static fn($x) => (array)$x, $ubSci)));
    $ubCards = count(array_unique(array_filter(array_map(static fn($k) => study_shown($studies[$k] ?? null) ? (string)$studies[$k]['pmid'] : '', $ubKeys), 'strlen')));
    pp('UroBalance: its "8 published human studies" is its eight study cards, in four groups', $ubCards === 8 && count($ubSci) === 4 && count(product_research('UPW-UROBALANCE-60', 6)) === 8
        && in_array('8 published human studies', (array)($ub['key']['stats'] ?? []), true), $ubCards.' cards');
    $ubMen = array_values(array_filter((array)($ub['does'] ?? []), static fn($d) => ($d['label'] ?? '') === 'For men: prostate wellness'));
    pp('UroBalance: the men\'s section carries no big number and no More proof, and pumpkin seed is credited with prostate wellness only',
        count($ubMen) === 1 && empty($ubMen[0]['big']) && empty($ubMen[0]['more']) && str_contains((string)$ubMen[0]['p'], 'for prostate wellness'));
    $ubAll = json_encode($ub, JSON_UNESCAPED_UNICODE);
    $ubQ = array_map(static fn($qa) => $qa[0], pd_faq_items($ub['faq'] ?? []));
    pp('UroBalance: its ten questions in the approved order, "How fast will I feel it?" second, and no line speaks of the night, a settled night or a diuretic',
        empty($ub['feel']) && count($ubQ) === 10 && array_slice($ubQ, 0, 3) === ['Is it for men or women?', 'How fast will I feel it?', 'Will it make me go more often?']
        && !preg_match('/settled|night trips|trips at night|diuretic|\bnighttime\b/i', $ubAll)
        && count((array)($ub['story']['parts'] ?? [])) === 5);
}

/* the approved card lines the shared guide cannot carry (final pass item 2): CardioFlow's aged garlic and CoQ10 (both also
   PressBalance's), PressBalance's aged garlic, MaxDetox's psyllium (shared with OnFire). Each shows on its own bottle's
   card; the other bottle keeps the guide's line, and so does the Learn page that prints it */
$hlWhy = static fn(string $sku): array => (preg_match_all('~<p class="hl-why">([^<]*)</p>~', highlights_html($sku, 4), $hm) ? array_map(static fn($x) => html_entity_decode($x, ENT_QUOTES, 'UTF-8'), $hm[1]) : []);
$cfWhy = $hlWhy('UPW-CARDIOFLOW-60'); $pbWhy = $hlWhy('UPW-PRESSBALANCE-60'); $mdWhy = $hlWhy('UPW-MAXDETOX-60');
$garlicGuide = (string)(ingredients_all()['aged-garlic']['why'] ?? '');
pp('highlight cards: CardioFlow, PressBalance and MaxDetox print their approved card lines, and the shared guide entry keeps its own',
    in_array('For supple blood vessels and a faster bounce-back. Supports healthy blood vessels and cardiovascular wellness.†', $cfWhy, true)
    && in_array('For heart-cell energy and everyday stamina. Supports cellular energy production and antioxidant protection.†', $cfWhy, true)
    && in_array('Supports healthy blood pressure, flexible arteries and recovery from exercise.†', $pbWhy, true)
    && in_array('Supports regularity and soft, easy stools.†', $mdWhy, true)
    && !array_intersect($cfWhy, $pbWhy) && $garlicGuide !== '' && !in_array($garlicGuide, $cfWhy, true) && str_starts_with($garlicGuide, 'Supports healthy blood vessels and overall cardiovascular wellness.'),
    json_encode([$cfWhy, $pbWhy, $mdWhy], JSON_UNESCAPED_UNICODE));
pp('highlight cards: a bottle with no own line keeps the guide\'s, filtered as before', product_outcome('UPW-ONFIRE-60')['hl_why'] === [] && product_outcome('UPW-NOT-A-BOTTLE')['hl_why'] === []
    && in_array(ingredient_text_for((string)(ingredients_all()['garcinia']['why'] ?? ''), 'OnFire'), $hlWhy('UPW-ONFIRE-60'), true));

/* each converted bottle's questions as its page lists them: its approved FAQ (allprod/build/md/<slug>.md "FAQ",
   cellifeiq/APPROVED.md), in that order, with "When will I feel something?" first where the bottle has one (SPEC; OnFire's
   doc lists it second, after "Will OnFire help me lose weight?"). The questions its doc keeps as the page has them ("keep",
   "keep as now", "built in, unchanged") are the page's own rows; nothing else is appended (final pass item 4). The page's
   generic rows are built here as m/product.php builds them. */
$approvedFaq = [
    'UPW-PRESSBALANCE-60' => ['When will I feel something?', 'Why L-theanine in a blood pressure formula?', 'Will it help me sleep?', 'I exercise. Will it help?', 'Will I taste garlic?', 'Can I take it with my medication?', 'Do my habits still matter?', 'Should I check my readings at home?', 'What if it is not for me?'],
    'UPW-GLUCOSEMAX-60' => ['When will I feel something?', 'Will it help me lose weight?', 'Can I take it with my medication?', 'Why dihydroberberine and not plain berberine?', 'Why take it with a meal, and which one?', 'Will it upset my stomach?', 'Is fruit a problem?', 'What if it is not for me?'],
    'UPW-CARDIOFLOW-60' => ['When will I feel something?', 'Will it help my hands warm up?', 'Who is CardioFlow for?', 'CardioFlow or PressBalance?', 'Can I take CardioFlow with aspirin?', 'Can I take it with my medication?', 'I have surgery coming up. Should I stop?', 'Why is nattokinase counted in FU, not milligrams?', 'Why two kinds of garlic?', 'Why take it with a meal?', 'What if it is not for me?'],
    /* APPROVED.md gives its new and rewritten questions only; the page's others stay */
    'UPW-CELLIFEIQ-60' => ['When will I feel something?', 'Will CellifeIQ help my skin?', 'What is the NAD+ StemGen Blend?', 'What makes Opitac® different?', 'Why glutathione and NMN together?', 'How do I take CellifeIQ?', 'Can I take it with my medication?', 'Why a synergistic formula instead of one big antioxidant?', 'What if it is not for me?'],
    'UPW-UROBALANCE-60' => ['Is it for men or women?', 'How fast will I feel it?', 'Will it make me go more often?', 'Do I still need to drink water?', 'How is it different from a cranberry pill?', 'What does high-PAC mean?', 'What is cat\'s whiskers?', 'Can I take it if I have been told to limit fluids?', 'Will it help me lose weight?', 'Can I take it every day?', 'Can I take it with my medication?', 'What if it is not for me?'],
    'UPW-PRIMEMAX-60' => ['When will I feel something?', 'Is PrimeMax a testosterone booster?', 'Will it help me in the gym?', 'Will it help my drive and desire?', 'Will it help me sleep?', 'Does PrimeMax contain hormones or caffeine?', 'If I stop taking it, will my body still make its own testosterone?', 'Is PrimeMax for women?', 'Can I take it with my medication?', 'How do I take PrimeMax?', 'What if it is not for me?'],
    'UPW-MAXDETOX-60' => ['When will it work?', 'Will it help with bloating?', 'Will it help me lose weight?', 'Will it cause cramps?', 'Is it for occasional constipation?', 'Why only 7 days, and why the break?', 'What do I do between programs?', 'Can I take it with my medication?', 'Does it contain nuts?', 'How do I take MaxDetox?', 'Is it vegan?', 'What if it is not for me?'],
    'UPW-THRIVE-60' => ['When will I feel something?', 'Who is Thrive for?', 'Will Thrive give me more energy?', 'Does Thrive support my immune system?', 'I eat well. Do I still need it?', 'Does Thrive replace fruits and vegetables?', 'Will it help my hair, skin and nails?', 'Will it help my memory and focus?', 'What is LactoSpore®, and why a spore?', 'Can I take Thrive with the other Upward bottles?', 'Why is the B-vitamin percentage so high?', 'How do I take Thrive?', 'Can I take it with my medication?', 'Why tablets, not capsules?', 'What if it is not for me?'],
    'UPW-ONFIRE-60' => ['When will I feel something?', 'Will OnFire help me lose weight?', 'Will it help with cravings and snacking?', 'Does it have caffeine? Will it keep me up?', 'Do I still need to diet and exercise?', 'Can I take it with my medication?', 'Why before breakfast and dinner?', 'How long should I take it?', 'What does "standardized to 50% HCA" mean?', 'What is the capsule made of?'],
];
$faqOff = [];
foreach ($approvedFaq as $sku => $want) {
    $f = supplement_facts($sku); $name = (string)($f['name'] ?? $sku); $o = product_outcome($sku);
    $gen = [['How do I take '.$name.'?', (string)$f['use']], ['Can I take it with my medication?', 'Ask your doctor first. The label says: '.(string)$f['caution']]];
    foreach ((array)(learn_for_goal($goalOf[$sku] ?? '')['faq'] ?? []) as $fq) if (!empty($fq['q']) && !empty($fq['a']) && faq_shopper_ok((string)$fq['q'], (string)$fq['a']) && !names_other_bottle($fq['q'].' '.$fq['a'], $name)) $gen[] = [(string)$fq['q'], (string)$fq['a']];
    $gen[] = ['What if it is not for me?', 'Refund.'];
    $first = isset($o['feel'][0], $o['feel'][1]) && $o['feel'][0] !== '' ? [[(string)$o['feel'][0], (string)$o['feel'][1], true, '']] : [];
    $got = array_column(pd_faq_list($first, $o['faq'], $gen), 0);
    if ($got !== $want) $faqOff[] = $name.': '.json_encode($got, JSON_UNESCAPED_UNICODE);
}
pp('every converted bottle lists exactly its approved questions, in the approved order, with nothing appended', count($approvedFaq) === 9 && !$faqOff, implode(' | ', $faqOff));

echo $fails === 0 ? "\nPRODUCT PAGES PASS\n" : "\n{$fails} PRODUCT PAGES FAILURE(S)\n";
exit($fails === 0 ? 0 : 1);
