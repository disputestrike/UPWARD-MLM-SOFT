<?php
declare(strict_types=1);

/*
 * The house rules for email copy, checked in the files that hold it: the flow registry (m/inc/email_flows.php), the
 * layout and its building blocks (m/inc/email_ui.php), the data helpers (m/inc/email_data.php) and any template file
 * m/inc/email_tpl_*.php. None of them may carry an em or en dash (character or entity), the filler words the owner
 * banned, or a disease word. Two sentences are allowed to name diseases because they say the opposite: the FDA
 * statement and the partner rule "never say a product treats, cures or prevents a disease". eu_no_dashes() names the
 * dashes it removes, so it is left out of the dash scan. Static: no database needed.
 */
$fails = 0;
function ec(string $name, bool $ok, string $detail = ''): void { global $fails; echo ($ok ? 'PASS' : 'FAIL').' - '.$name.($ok || $detail === '' ? '' : ' ['.$detail.']')."\n"; if (!$ok) $fails++; }

$root = dirname(__DIR__);
$files = array_merge(['m/inc/email_flows.php', 'm/inc/email_ui.php', 'm/inc/email_data.php'],
    array_map(static fn($p) => 'm/inc/'.basename($p), glob($root.'/m/inc/email_tpl_*.php') ?: []));
$fda = 'These statements have not been evaluated by the Food and Drug Administration. These products are not intended to diagnose, treat, cure, or prevent any disease.';
$partnerRule = 'never say a product treats, cures or prevents a disease';

$dashPattern = '/\x{2014}|\x{2013}|&mdash;|&ndash;|&#8212;|&#8211;|&#x2014;|&#x2013;/iu';
$fillerPattern = '/\b(thrilled|elevate[sd]?|unlock(s|ed|ing)?|journey|game-changer|dive in|supercharge[sd]?)\b/i';
$diseasePattern = '/\b(cure|cures|treat|treats|treatment|prevent|prevents|diagnose|heal)\b/i';

foreach ($files as $file) {
    $source = is_file($root.'/'.$file) ? (string)file_get_contents($root.'/'.$file) : '';
    ec($file.' is there to check', $source !== '');
    /* the dash remover names every dash it removes: leave its body out of the dash scan only */
    $forDashes = (string)preg_replace('/function eu_no_dashes\(.*?\n\}\n/s', '', $source);
    $dashes = [];
    foreach (explode("\n", $forDashes) as $n => $line) if (preg_match($dashPattern, $line)) $dashes[] = $n + 1;
    ec($file.': no em or en dash, as a character or an entity', !$dashes, 'lines '.implode(',', $dashes));
    $filler = [];
    foreach (explode("\n", $source) as $n => $line) if (preg_match($fillerPattern, $line, $m)) $filler[] = ($n + 1).':'.$m[1];
    ec($file.': none of the banned filler words', !$filler, implode(', ', $filler));
    $plain = str_ireplace([$fda, $partnerRule], '', $source);
    $disease = [];
    foreach (explode("\n", $plain) as $n => $line) if (preg_match($diseasePattern, $line, $m)) $disease[] = ($n + 1).':'.$m[1];
    ec($file.': no disease word outside the FDA statement and the partner rule', !$disease, implode(', ', $disease));
}

/* the scan itself: it would catch each kind of slip */
ec('the scan catches a dash, a filler word and a disease word', preg_match($dashPattern, 'a &mdash; b') === 1 && preg_match($dashPattern, "a \u{2013} b") === 1
    && preg_match($fillerPattern, 'Unlock your best') === 1 && preg_match($diseasePattern, 'It treats colds') === 1 && preg_match($diseasePattern, 'for your health') === 0);

echo $fails === 0 ? "\nEMAIL COPY PASS\n" : "\n{$fails} EMAIL COPY FAILURE(S)\n";
exit($fails === 0 ? 0 : 1);
