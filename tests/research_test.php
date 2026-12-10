<?php
/* The published-research section on product pages: every study is a complete record of an ingredient the guide knows,
   says what it found without a disease claim, and the page leads with the science the way Seed does. Reads the source;
   needs no database. */
$root = dirname(__DIR__);
require_once $root.'/m/inc/facts.php';
$fail = 0;
$check = static function (string $name, bool $ok, string $detail = '') use (&$fail): void {
    echo ($ok ? 'PASS' : 'FAIL').' — '.$name.($ok || $detail === '' ? '' : ' ['.$detail.']')."\n";
    if (!$ok) $fail++;
};

$studies = ingredient_studies_all();
$check('there are studies on file', count($studies) >= 5);
$missing = []; $unknown = []; $worded = []; $claims = [];
/* words that would turn a description of a study (design, people, amount, length, measure) into a result or a disease claim
   ("reduced glutathione" and Reducose® are names, not results) */
$banned = '/\b(reduc(?!ed glutathione|ose)|lower|improv|increas|decreas|boost|treat|cure|prevent|heal(s|ed|ing)?\b|hypertens|diabet|disease|patients?|proven|effective)/i';
/* what a study found may describe its result, never a disease */
$disease = '/\b(treat|cure|prevent|heal(s|ed|ing)?\b|hypertens|diabet|disease|cancer|patients?|proven)/i';
foreach ($studies as $key => $s) {
    foreach (['pmid', 'journal', 'year', 'design', 'participants', 'dose', 'duration', 'measured'] as $field) if (trim((string)($s[$field] ?? '')) === '') $missing[] = $key.'.'.$field;
    /* a multivitamin or whole-formula trial is a 'formula' study (SPEC, 2026-12-08): labelled as the multivitamin it
       studied ('name'), never filed under one ingredient */
    if (($s['ingredient'] ?? '') === 'formula' ? trim((string)($s['name'] ?? '')) === '' : !ingredient_entry((string)($s['ingredient'] ?? $key))) $unknown[] = $key;
    foreach (['design', 'participants', 'dose', 'duration', 'measured'] as $field) if (preg_match($banned, (string)($s[$field] ?? ''))) $worded[] = $key.'.'.$field;
    if (preg_match($disease, (string)($s['found'] ?? ''))) $claims[] = $key;
}
$check('every study names its PubMed record, journal, year, design, people, amount, length and measure', !$missing, implode(', ', $missing));
$check('every study belongs to an ingredient in the guide', !$unknown, implode(', ', $unknown));
$check('no study record is worded as a result or a disease claim', !$worded, implode(', ', $worded));
$check('what a study found names no disease', !$claims, implode(', ', $claims));
/* skin wording (owner, 2026-12-08): the site sells radiant, even-looking skin and never skin color, so no study shown
   anywhere names melanin, skin tone, or lightening, whitening or brightening (the 2012 melanin study came off) */
$skinColor = array_keys(array_filter($studies, static fn($s) => study_shown($s) && preg_match('/melanin|skin tone|pigment|lighten|whiten|brighten|bleach/i', implode(' ', array_map('strval', array_intersect_key($s, array_flip(['name', 'design', 'participants', 'dose', 'duration', 'measured', 'found'])))))));
$check('no study shown names melanin, skin tone or skin color: radiant and even-looking skin only', !$skinColor && !isset($studies['glutathione-20524875']), implode(', ', $skinColor));
$nofound = array_keys(array_filter($studies, static fn($s) => empty($s['null']) && trim((string)($s['found'] ?? '')) === ''));
$check('every study shown says what it found', !$nofound, implode(', ', $nofound));

$html = research_html('UPW-PRIMEMAX-60', 'PrimeMax');
$check('a product with studied ingredients prints the section', strpos($html, 'pd-research') !== false && strpos($html, 'pubmed.ncbi.nlm.nih.gov/') !== false);
$check('each study card says what it found', strpos($html, 'pd-study-found') !== false);
$check('the section leads with the science and carries no hedge',
    strpos($html, 'The research behind PrimeMax') !== false
    && !preg_match('/single ingredients|not of PrimeMax|part of a blend|blend total|studied separately|results may vary/i', $html));
$check('studies at any dose are shown', strpos($html, 'Ashwagandha') !== false && strpos($html, 'Tongkat') !== false);
$nullKeys = array_keys(array_filter($studies, static fn($s) => !empty($s['null'])));
$shownNull = [];
foreach (['UPW-CELLIFEIQ-60', 'UPW-ONFIRE-60', 'UPW-CARDIOFLOW-60', 'UPW-PRESSBALANCE-60', 'UPW-GLUCOSEMAX-60', 'UPW-PRIMEMAX-60', 'UPW-UROBALANCE-60', 'UPW-MAXDETOX-60', 'UPW-THRIVE-60'] as $sku)
    foreach (product_research($sku, 6) as $r) if (!empty($r['study']['null'])) $shownNull[] = $sku;
$check('a study whose main result was null is never shown', !$shownNull, implode(', ', $shownNull));
/* a study run in patients (a diagnosis, or entry at a disease threshold) stays on file and is never shown: not on a
   product page, not on the science page */
$shownPatients = [];
foreach (['UPW-CELLIFEIQ-60', 'UPW-ONFIRE-60', 'UPW-CARDIOFLOW-60', 'UPW-PRESSBALANCE-60', 'UPW-GLUCOSEMAX-60', 'UPW-PRIMEMAX-60', 'UPW-UROBALANCE-60', 'UPW-MAXDETOX-60', 'UPW-THRIVE-60'] as $sku)
    foreach (product_research($sku, 8) as $r) if (!empty($r['study']['patients'])) $shownPatients[] = $sku.' '.$r['study']['pmid'];
$check('a study run in patients is never shown on a product page', !$shownPatients, implode(', ', $shownPatients));
$patientPmids = array_map(static fn($s) => (int)$s['pmid'], array_filter($studies, static fn($s) => is_array($s) && !empty($s['patients'])));
$check('the patient studies are on file', count($patientPmids) >= 7, (string)count($patientPmids));
$stdSrc = (string)file_get_contents(__DIR__.'/../m/standard.php');
$onStd = array_values(array_filter($patientPmids, static fn($id) => preg_match('/\b'.$id.'\b/', $stdSrc)));
$check('the science page cites no patient study by id', !$onStd, implode(', ', $onStd));
/* a record kept for context (an animal study, a study of no ingredient, a safety study: linked from a page's copy for one
   fact) is never a card on the science page, which shows human research of the ingredients */
$check('the science page skips every record kept for context', str_contains($stdSrc, "if (!empty(\$s['context'])) continue;") && array_filter($studies, static fn($s) => !empty($s['context'])) !== []);
/* a 'formula' study (a multivitamin trial) is filed on the Science page with the bottle whose page names it, so a
   product page's "Every <Name> study, on the Science page" holds (Thrive, 2026-12-10) */
$check('the science page files a multivitamin trial with the bottle whose page names it', str_contains($stdSrc, "if (\$ing === 'formula') \$in = \$formulaHome[\$sKey] ?? [];")
    && str_contains($stdSrc, "\$formulaHome[\$fKey] = [\$sku => 100];"));

echo $fail === 0 ? "RESEARCH PASS\n" : "RESEARCH FAIL\n";
exit($fail === 0 ? 0 : 1);
