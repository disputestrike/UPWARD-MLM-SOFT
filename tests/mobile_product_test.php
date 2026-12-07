<?php
declare(strict_types=1);

/*
 * The product page on a phone (mobile build, 2026-12-07; measured on PressBalance at 390 x 844 before and after).
 * Reads the source; needs no database or browser. It fails when:
 *   1. a buy bar comes up before the buy box has been passed (it opened at once over the gallery);
 *   2. the phone's buy bar stops sitting on the bottom bar, wraps to two lines, or stops naming the bottle count;
 *   3. the floating chat or back-to-top button comes back on a phone page other than home, or leaves the home page;
 *   4. the comparison table loses its phone layout, so a column runs off screen again;
 *   5. the studies, What's inside and footer lose their short phone forms, or the footer's folding reaches home;
 *   6. the price leaves the first screen's title row.
 */

$root = dirname(__DIR__);
$fails = 0;
function mp(string $name, bool $ok, string $detail = ''): void { global $fails; echo ($ok ? 'PASS' : 'FAIL').' - '.$name.($ok || $detail === '' ? '' : ' ['.$detail.']')."\n"; if (!$ok) $fails++; }
function mp_read(string $root, string $path): string { $v = @file_get_contents($root.'/'.$path); return $v === false ? '' : str_replace("\r\n", "\n", $v); }

$product = mp_read($root, 'm/product.php');
$css = mp_read($root, 'm/inc/upward.css');
$header = mp_read($root, 'm/inc/header.php');
$footer = mp_read($root, 'm/inc/footer.php');

/* 1. both buy bars wait until the buy box is above the screen, read from its place on every scroll frame (an observer
   misses a jump from below the box to above it, or back, and left the bar up over the first screen) */
mp('the computer buy bar shows only once the buy box is above the screen', str_contains($product, "bar.classList.toggle('show',f.getBoundingClientRect().bottom<0);"));
mp('the phone buy bar shows only once the buy box is above the screen', str_contains($product, 'var on=box.getBoundingClientRect().bottom<0;'));
mp('both bars are read again on every scroll frame and at load', substr_count($product, "window.addEventListener('scroll',function(){if(!") === 2 && substr_count($product, 'requestAnimationFrame(') >= 2 && str_contains($product, 'sbU(); }') && str_contains($product, "upd();})();</script>"));
mp('neither bar opens while the buy box is still below the screen', !str_contains($product, "toggle('show',!e.isIntersecting)") && !str_contains($product, 'var on=!e.isIntersecting;'));

/* 2. the phone bar: flush on the bottom bar, one line, the bottle count with the price */
mp('the bottom bar has one fixed height the buy bar sits on', str_contains($css, ':root{--bn-h:58px}') && preg_match('/\.pd-sticky\{[^}]*bottom:calc\(var\(--bn-h,58px\) \+ env\(safe-area-inset-bottom,0px\)\)/', $css) === 1);
mp('the buy bar price is one line', preg_match('/\.pd-sticky small\{[^}]*white-space:nowrap[^}]*text-overflow:ellipsis/', $css) === 1);
mp('the bars name the bottle count with the price when the supply is more than one bottle', str_contains($product, "if(n>1)v=n+' bottles, '+v;") && str_contains($product, "\$__stickyN.' bottles, '"));
mp('the bars are first drawn with the supply the page preselects', str_contains($product, "\$__r['n'] === (\$__first ?? 1)"));
mp('the bottle count takes the daily serving\'s place on the phone bar', str_contains($css, '.pd-sticky.has-count .pd-sticky-dose{display:none}') && str_contains($product, 'class="pd-sticky-dose"'));
mp('a short program\'s bar still carries no daily serving', str_contains($product, "(\$isPack || \$program) ? '' : '<span class=\"pd-sticky-dose\">"));
mp('the page ends above the bars', preg_match('/@media\(max-width:768px\)\{body:has\(#pdSticky\) footer[^{]*\{padding-bottom:calc\(28px \+ 59px\)\}\}/', $css) === 1);

/* 3. the floating buttons: off on phone pages other than home, the chat reachable from the menu and the questions */
mp('on a phone the chat and back-to-top buttons are off every page but home', str_contains($css, 'body:not(:has(.mk-home)) .chat-fab,body:not(:has(.mk-home)) .totop{display:none !important}'));
$cssRest = str_replace('body:not(:has(.mk-home)) .chat-fab,body:not(:has(.mk-home)) .totop{display:none !important}', '', $css);
mp('the home page keeps both buttons (no other rule hides them)', preg_match('/\.(totop|chat-fab)[^{}]*\{[^}]*display:none/', $cssRest) !== 1);
mp('on home, where both buttons stay, the page ends above them', str_contains($css, 'body:has(.mk-home) footer:not(#_):not(#__){padding-bottom:calc(28px + 44px)}'));
mp('the menu carries "Chat with us" on every page but home', str_contains($header, "storefront_enabled() && \$ACTIVE !== 'home'") && str_contains($header, 'class="uh-panel-chat js-chat">Chat with us</button>'));
mp('the questions end with "Ask us", which opens the chat', str_contains($product, '<button type="button" class="linklike js-chat">Ask us</button>') && str_contains($footer, "closest('.js-chat')"));
mp('with the menu open the buy bar is off and the chat button is behind the menu', str_contains($css, 'body:has(#uhPanel:not([hidden])) #pdSticky{display:none !important}') && str_contains($css, 'body:has(#uhPanel:not([hidden])) .chat-fab{z-index:59}'));

/* 4. the comparison table on a phone: the label row, then both answers side by side, no fixed width */
mp('the comparison table fits a phone with both columns on screen', str_contains($css, '.pd-compare:not(#_){min-width:0;display:block}') && str_contains($css, '.pd-compare tr{display:grid;grid-template-columns:1fr 1fr}') && str_contains($css, '.pd-compare td:first-child{grid-column:1 / -1;'));

/* 5. the shorter phone page */
require_once $root.'/m/inc/facts.php';
$research = research_html('UPW-PRIMEMAX-60', 'PrimeMax');
$all = substr_count($research, '<article class="pd-study');
$more = substr_count($research, '<article class="pd-study pd-study-more"');
mp('the studies: the first two, then the rest behind "See all N studies"', $all > 2 && $more === $all - 2 && str_contains($research, '>See all '.$all.' studies</button>') && str_contains($research, 'aria-controls="researchGrid"'), $all.' studies, '.$more.' folded');
mp('a computer still shows every study; a phone folds the rest until the tap', str_contains($css, '.pd-research-all{display:none}') && str_contains($css, '.pd-research-grid:not(.is-all) .pd-study-more{display:none}') && str_contains($product, "g.classList.add('is-all')"));
mp('What\'s inside is one row to swipe on a phone', preg_match('/\.pd-facts \.hl\{display:flex;[^}]*overflow-x:auto;scroll-snap-type:x mandatory/', $css) === 1);
mp('the footer columns fold on a phone, every page but home', str_contains($footer, "<?php if ((\$ACTIVE ?? '') !== 'home'):") && str_contains($footer, "matchMedia('(max-width:600px)')") && str_contains($css, 'footer .fg.fg-acc .fg-col:not(.is-open)>ul{display:none}'));

/* 6. the first screen */
mp('the price sits beside the name on a phone or tablet, read out once', str_contains($product, '<div class="pd-title"><h1><?= esc($p[\'product_name\']) ?></h1><p class="pd-hprice" aria-hidden="true">') && str_contains($css, '.pd-hprice{display:none}'));
mp('the trust strip fades at the right edge', str_contains($css, 'mask-image:linear-gradient(90deg,#000 calc(100% - 28px),transparent)'));

echo $fails ? "\n{$fails} FAILED\n" : "\nAll mobile product page checks passed.\n";
exit($fails ? 1 : 0);
