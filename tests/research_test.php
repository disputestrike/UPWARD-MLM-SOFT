<?php
/* The published-research section on product pages: every study is a complete record of an ingredient the guide knows,
   and the page states what a study was without printing a result or a claim. Reads the source; needs no database. */
$root = dirname(__DIR__);
require_once $root.'/m/inc/facts.php';
$fail = 0;
$check = static function (string $name, bool $ok, string $detail = '') use (&$fail): void {
    echo ($ok ? 'PASS' : 'FAIL').' — '.$name.($ok || $detail === '' ? '' : ' ['.$detail.']')."\n";
    if (!$ok) $fail++;
};

$studies = ingredient_studies_all();
$check('there are studies on file', count($studies) >= 5);
$missing = []; $unknown = []; $worded = [];
/* words that would turn a description of a study into a result or a disease claim */
$banned = '/\b(reduc|lower|improv|increas|decreas|boost|treat|cure|prevent|heal(s|ed|ing)?b|hypertens|diabet|disease|patients?|proven|effective)/i';
foreach ($studies as $key => $s) {
    foreach (['pmid', 'journal', 'year', 'design', 'participants', 'dose', 'duration', 'measured'] as $field) if (trim((string)($s[$field] ?? '')) === '') $missing[] = $key.'.'.$field;
    if (!ingredient_entry((string)$key)) $unknown[] = $key;
    foreach (['design', 'participants', 'dose', 'duration', 'measured'] as $field) if (preg_match($banned, (string)($s[$field] ?? ''))) $worded[] = $key.'.'.$field;
}
$check('every study names its PubMed record, journal, year, design, people, amount, length and measure', !$missing, implode(', ', $missing));
$check('every study belongs to an ingredient in the guide', !$unknown, implode(', ', $unknown));
$check('no study is worded as a result or a disease claim', !$worded, implode(', ', $worded));

$html = research_html('UPW-PRIMEMAX-60', 'PrimeMax');
$check('a product with studied ingredients prints the section', strpos($html, 'pd-research') !== false && strpos($html, 'pubmed.ncbi.nlm.nih.gov/') !== false);
$check('the amount studied sits next to the amount in the bottle', strpos($html, 'Amount studied') !== false && strpos($html, 'In this bottle') !== false);
$check('the section says the studies are of ingredients, not the product, and promise nothing',
    strpos($html, 'Studies of single ingredients, not of PrimeMax itself') !== false);
$check('only a study run at about the bottle amount is printed', strpos($html, 'Ashwagandha') !== false && strpos($html, 'Tongkat') === false && research_html('UPW-GLUCOSEMAX-60', 'GlucoseMax') === '');
$check('a product with no study on file prints no section', research_html('UPW-MAXDETOX-60', 'MaxDetox') === '');

echo $fail === 0 ? "RESEARCH PASS\n" : "RESEARCH FAIL\n";
exit($fail === 0 ? 0 : 1);
