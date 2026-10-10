<?php
declare(strict_types=1);

/* Share links and buttons (m/inc/share.php): pure functions, no database. */
$root = dirname(__DIR__);
if (!function_exists('esc')) { function esc($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); } }
if (!function_exists('canonical_base_url')) { function canonical_base_url() { return 'https://shop.example.test/'; } }
require_once $root.'/m/inc/share.php';

$failures = 0;
function sh_assert(string $name, bool $condition): void
{
    global $failures;
    echo ($condition ? 'PASS' : 'FAIL')." - {$name}\n";
    if (!$condition) $failures++;
}

sh_assert('a plain link has no referral', share_url('/m/product.php?id=3') === 'https://shop.example.test/m/product.php?id=3');
sh_assert('a partner link carries their member ID after ?', share_url('/m/index.php', 'UP1001') === 'https://shop.example.test/m/index.php?ref=UP1001');
sh_assert('a partner link carries it after & when there is already a query', share_url('/m/product.php?id=3', 'NG750486') === 'https://shop.example.test/m/product.php?id=3&ref=NG750486');
sh_assert('an unsafe member ID is dropped, not passed on', share_url('/m/index.php', 'bad id&x=1') === 'https://shop.example.test/m/index.php'
    && share_url('/m/index.php', '<script>') === 'https://shop.example.test/m/index.php' && share_url('/m/index.php', '') === 'https://shop.example.test/m/index.php');

$url = 'https://shop.example.test/m/product.php?id=3&ref=UP1001';
$html = share_buttons($url, share_message('Have a look at PressBalance from Upward:', $url), 'PressBalance');
sh_assert('WhatsApp link carries the whole message, encoded', strpos($html, 'https://wa.me/?text=Have%20a%20look%20at%20PressBalance%20from%20Upward%3A%20https%3A%2F%2Fshop.example.test%2Fm%2Fproduct.php%3Fid%3D3%26ref%3DUP1001') !== false);
sh_assert('external links open safely', strpos($html, 'rel="noopener noreferrer"') !== false && strpos($html, 'target="_blank"') !== false);
sh_assert('the phone share button starts hidden and the copy button holds the link', strpos($html, 'share-native" data-share-url') !== false && strpos($html, ' hidden>') !== false && strpos($html, 'data-copy-text="https://shop.example.test/m/product.php?id=3&amp;ref=UP1001"') !== false);

$evil = share_buttons('https://x.test/?a="><script>alert(1)</script>', 'say "hi" <b>', '"><img src=x>');
sh_assert('hostile text cannot break out of an attribute', strpos($evil, '<script>') === false && strpos($evil, '<img') === false && strpos($evil, '<b>') === false);

$messages = share_message('Have a look at Upward:', 'https://x.test');
sh_assert('the message makes no health or earnings claim', !preg_match('/\b(cure|treat|prevent|lower|income|earn|money|guarantee|results)\b/i', $messages));

if ($failures) { echo "\n{$failures} SHARE TEST FAILURE(S)\n"; exit(1); }
echo "\nSHARE TESTS PASS\n";
