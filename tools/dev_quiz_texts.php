<?php
declare(strict_types=1);

/*
 * Every sentence the routine finder can say, for reading in one go: the echo line, the reason on each card,
 * the pairing line and the five objection answers, for every problem x detail x outcome. Flags the glue
 * mistakes a human spots at once (a lowercase "i", a clause that does not read as a sentence, doubled daggers,
 * a card missing its doses or claims). Run inside the app container:
 *
 *   php tools/dev_quiz_texts.php            # flags only
 *   php tools/dev_quiz_texts.php --all      # every sentence
 */
$appRoot = is_dir(dirname(__DIR__).'/m') ? dirname(__DIR__) : '/var/www/html';
require_once $appRoot.'/m/inc/lib.php';
require_once $appRoot.'/m/inc/quiz_engine.php';
@include_once $appRoot.'/m/inc/offers.php';

$showAll = in_array('--all', $argv, true);
$smells = [
    '/\bi am\b|\bi\'m\b|\bi (?:just|want|skip|do|crash)\b/' => 'lowercase i',
    '/††|† †|&dagger;/' => 'doubled dagger or raw entity',
    '/\.\.(?!\.)|\s,|\s\.(?!\.)|,\s*,/' => 'stray punctuation',
    '/shows up i\b|shows up [A-Z]|want (?:a|an) [a-z]+ I\b/' => 'glued clause',
    '/\b(the the|a a|an an|and and|of of|to to)\b/' => 'doubled word',
];
$flags = 0; $lines = 0;
foreach (quiz_problems() as $goal => $pr) {
    foreach (array_keys(quiz_details()[$goal] ?? []) as $detail) {
        foreach (['steadier', 'routine', 'myself', 'covered'] as $i => $outcome) {
            $answers = ['goal' => $goal, 'detail' => $detail, 'outcome' => $outcome, 'tried' => 'store', 'objection' => 'price', 'start' => 'routine', 'who' => 'me'];
            $rec = quiz_recommend($answers);
            $want = quiz_outcome_phrase($outcome);
            $echo = 'You told us '.$pr['echo'].quiz_detail_clause($goal, $detail).'.'.($want !== '' ? ' In 30 days you want '.$want.'.' : '').' One bottle is built for exactly that.';
            $texts = ['echo' => $echo, 'why' => $rec['why_primary'], 'pair' => $rec['why_pair']];
            if ($i === 0) foreach (['notsure', 'price', 'pills', 'forget', 'new'] as $ob) { [$h, $p] = quiz_objection_answer($ob, $rec); $texts['objection '.$ob] = $h.' '.$p; }
            foreach ($texts as $k => $t) {
                $lines++;
                $hit = '';
                foreach ($smells as $rx => $label) if (preg_match($rx, $t)) { $hit = $label; break; }
                if ($hit !== '' || $showAll) { echo ($hit !== '' ? 'FLAG ['.$hit.'] ' : '      ').$goal.'/'.$detail.'/'.$outcome.' '.$k.': '.$t."\n"; }
                if ($hit !== '') $flags++;
            }
            if ($i === 0) {
                if (count($rec['doses']) < 2 || !$rec['claims']) { echo "FLAG [card incomplete] $goal: doses=".count($rec['doses']).' claims='.count($rec['claims'])."\n"; $flags++; }
                if ($rec['primary'] && !$rec['pair']) { echo "FLAG [no pairing bottle] $goal\n"; $flags++; }
            }
        }
    }
}
echo "\n$lines sentences, $flags flagged\n";
exit($flags === 0 ? 0 : 1);
