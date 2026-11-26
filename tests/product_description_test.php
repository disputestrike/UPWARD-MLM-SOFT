<?php
declare(strict_types=1);

/* Product descriptions written in Admin > Products: headings, bullets, bold, escaping, card summary. */
$root = dirname(__DIR__);
if (!function_exists('esc')) { function esc($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); } }
/* Load only the two functions under test from lib.php (the file itself needs a request and a database). */
/* A Windows checkout (core.autocrlf) holds CRLF, which would put a carriage return inside the functions' own string literals. */
$src = str_replace("\r\n", "\n", (string)file_get_contents($root.'/m/inc/lib.php'));
foreach (['product_description_html', 'product_summary'] as $fn) {
    if (!preg_match('/^function '.$fn.'\(.*?^}/ms', $src, $m)) { echo "FAIL - could not find {$fn}\n"; exit(1); }
    eval($m[0]);
}

$failures = 0;
function pd_assert(string $name, bool $condition): void
{
    global $failures;
    echo ($condition ? 'PASS' : 'FAIL')." - {$name}\n";
    if (!$condition) $failures++;
}

$label = "PressBalance is a capsule.\nTake it with water.\n\n## Ingredients\n- Item **A**, 100 mg\n- Item B\n\n## Warnings\nKeep out of reach of children.";
$html = product_description_html($label);
pd_assert('a heading becomes a section title', strpos($html, '<h3>Ingredients</h3>') !== false && strpos($html, '<h3>Warnings</h3>') !== false);
pd_assert('bullets become one list', substr_count($html, '<ul>') === 1 && substr_count($html, '<li>') === 2 && strpos($html, '<li>Item <strong>A</strong>, 100 mg</li>') !== false);
pd_assert('lines of one paragraph stay together and a blank line starts a new one', strpos($html, '<p>PressBalance is a capsule.<br>Take it with water.</p>') !== false);
pd_assert('plain text with no markers is one paragraph', product_description_html('Just one sentence.') === '<p>Just one sentence.</p>');
pd_assert('nothing in gives nothing out', product_description_html('') === '' && product_description_html("  \n ") === '');

$hostile = product_description_html("## <script>alert(1)</script>\n- <img src=x onerror=alert(1)>\n**<b>x</b>** & \"quoted\"");
pd_assert('HTML typed into a description is shown as text, never run', strpos($hostile, '<script') === false && strpos($hostile, '<img') === false && strpos($hostile, 'onerror=') === false && strpos($hostile, '<b>') === false);
pd_assert('windows line endings work', product_description_html("A\r\n\r\n## H\r\n- x") === '<p>A</p><h3>H</h3><ul><li>x</li></ul>');

pd_assert('the card summary skips section titles and bullets', product_summary(['description' => "## Ingredients\n- Item A\nPressBalance is a daily capsule taken with water."]) === 'PressBalance is a daily capsule taken with water.');
pd_assert('the card summary of plain text is its first sentence', product_summary(['description' => 'A daily capsule taken with water each morning. Keep it dry.']) === 'A daily capsule taken with water each morning.');
pd_assert('a description of only headings and bullets gives no summary', product_summary(['description' => "## Ingredients\n- A\n- B"]) === '');

if ($failures) { echo "\n{$failures} PRODUCT DESCRIPTION TEST FAILURE(S)\n"; exit(1); }
echo "\nPRODUCT DESCRIPTION TESTS PASS\n";
