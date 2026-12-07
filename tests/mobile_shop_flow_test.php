<?php
declare(strict_types=1);

/*
 * The shop, search, menu, bag and checkout on a phone (mobile build, 2026-12-07; measured at 375 x 667, 390 x 844 and
 * 430 x 932 before and after). Reads the source; needs no database or browser. It fails when:
 *   1. the shop goes back to one card a row, the goal chips wrap onto rows again or carry a "1" count again;
 *   2. a goal page that sends the shopper straight to its bottle drops an email's or an ad's tracking tags;
 *   3. the search stops listing the bottles and packs as the shopper types, or the tap that opens it closes it again;
 *   4. the phone menu stops being a fixed panel with the page held still, loses its bottle row, or shows a bundle tile
 *      that is not the live bundle;
 *   5. the bag's code field drops under 16 px (an iPhone zooms the page) or Checkout falls below "People pair it with";
 *   6. checkout gets the promo strip, trust strip, menu, bottom bar, chat, link columns or popup back, or its order lines
 *      lose their pictures; or the State box shares its phone row again;
 *   7. the 15%-off box loses its 44 px close, "No thanks" and consent targets, its image band or its scroll lock;
 *   8. the page-not-found page loses its search box or its bottles;
 *   9. any of the above reaches the home page through markup (home changes only with the owner).
 */

$root = dirname(__DIR__);
$fails = 0;
function sf(string $name, bool $ok, string $detail = ''): void { global $fails; echo ($ok ? 'PASS' : 'FAIL').' - '.$name.($ok || $detail === '' ? '' : ' ['.$detail.']')."\n"; if (!$ok) $fails++; }
function sf_read(string $root, string $path): string { $v = @file_get_contents($root.'/'.$path); return $v === false ? '' : str_replace("\r\n", "\n", $v); }

$css = sf_read($root, 'm/inc/upward.css');
$theme = sf_read($root, 'm/inc/theme.css');
$shop = sf_read($root, 'm/shop.php');
$header = sf_read($root, 'm/inc/header.php');
$footer = sf_read($root, 'm/inc/footer.php');
$packs = sf_read($root, 'm/inc/packs.php');
$lib = sf_read($root, 'm/inc/lib.php');
$cart = sf_read($root, 'm/cart.php');
$checkout = sf_read($root, 'm/checkout.php');
$nf = sf_read($root, 'm/404.php');
$at = strpos($css, '/* 35. ');
$s35 = $at === false ? '' : substr($css, $at);
sf('section 35 of upward.css is present', $s35 !== '');

/* 1. the shop on a phone */
sf('two cards a row on a phone', str_contains($s35, '.mk-shop .mk-grid:not(#_){grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}'));
sf('the chips are one row to swipe, not wrapped rows', preg_match('/\.mk-filterbar:not\(#_\)\{[^}]*flex-wrap:nowrap[^}]*overflow-x:auto/', $s35) === 1 && str_contains($s35, '.mk-filterbar>.mk-goalrow,.mk-filterbar>.mk-chips{display:contents}'));
sf('the first chip is not tucked under the row\'s edge when it snaps', preg_match('/\.mk-filterbar:not\(#_\)\{[^}]*scroll-padding:0 16px/', $s35) === 1);
sf('every chip is 44 px to tap', str_contains($s35, '.mk-filterbar .mk-gchip:not(#_),.mk-filterbar .mk-chip:not(#_){flex:none;display:inline-flex;align-items:center;min-height:44px;'));
$goalRow = preg_match('#<div class="mk-goalrow">(.*?)</div>#s', $shop, $gm) ? $gm[1] : '';
sf('no chip carries a count', $goalRow !== '' && !str_contains(preg_replace('#<\?php /\*.*?\*/ \?>#s', '', $goalRow), '<span') && !preg_match('/\$goalCounts\[\$key\]\s*\?>/', $goalRow));
sf('the compact card keeps one outcome line, price and Add to bag (the count and touch lines go)', str_contains($s35, '.mk-shop .mk-grid .pcard .pcount,.mk-shop .mk-grid .pcard .ptouch{display:none}') && str_contains($s35, '-webkit-line-clamp:2') && str_contains($s35, '.mk-shop .mk-grid .pcard .add:not(#_){margin-top:8px;min-height:44px;'));
sf('the bottle picture is asked for at its two-up width', str_contains($shop, "pcard(\$product, ['sizes' => '(min-width: 1100px) 200px, 25vw'])"));
sf('the line\'s detailed cards are one row to swipe on a phone', str_contains($s35, '.mk-shop .sd-feats:not(#_){display:flex;') && str_contains($s35, '.mk-shop .sd-feats>*:not(#_){flex:0 0 84%;'));

/* 2. tracking tags survive the goal page's jump to its bottle */
sf('the jump carries utm_*, gclid, fbclid and ttclid', str_contains($shop, "array_flip(['utm_source', 'utm_medium', 'utm_campaign', 'utm_content', 'utm_term', 'gclid', 'fbclid', 'ttclid'])") && str_contains($shop, "(\$__tags ? '&'.http_build_query(\$__tags) : '')"));
sf('only plain string tags are carried', str_contains($shop, 'static fn($v) => is_string($v) && $v !== \'\''));

/* 3. the search */
sf('one search text for the results page and the suggestions (name, goal, category, summary, label ingredients)', str_contains($lib, 'function product_search_text(array $p): string') && str_contains($shop, '$searchable = static fn($p) => product_search_text($p);') && str_contains($header, "data-k=\"'.esc(mb_strtolower(product_search_text(\$__sp)))"));
sf('every live bottle and pack is a suggestion row (picture, name, line, price)', str_contains($header, '<div class="mk-suggest is-rows" id="mkSuggest" hidden>') && str_contains($header, '<span class="mk-sg-pic">'.'\'.product_small_pic_html($__sp, \'40px\')'));
sf('the rows filter on every word typed, as the shopper types', str_contains($header, "ok=w.every(function(x){return k.indexOf(x)>-1;});r.hidden=!ok;") && str_contains($header, "q.addEventListener('input',run);q.addEventListener('focus',run);"));
sf('a phone shows the rows (the old phone rule hid every suggestion)', str_contains($theme, '.mk-suggest:not(.is-rows){display:none}') && !preg_match('/\n\s*\.mk-suggest\{display:none\}/', $theme) && str_contains($s35, '.mk-suggest.is-rows:not(#_){display:block;'));
sf('a hidden list stays hidden despite its display rule', str_contains($s35, '.mk-suggest.is-rows[hidden]:not(#_){display:none}') && str_contains($s35, '.mk-suggest.is-rows a.mk-sg[hidden]:not(#_){display:none}'));
sf('the tap on the search icon that opens the box does not close the list', str_contains($footer, "e.target.closest('.mk-search,#uhSearchBtn')"));

/* 4. the menu */
sf('the open menu is a fixed panel from the header to the bottom of the screen', str_contains($s35, '.uh-panel:not([hidden]){position:fixed;left:0;right:0;top:var(--uh-top,56px);bottom:0;') && str_contains($s35, 'overflow-y:auto;overscroll-behavior:contain;'));
sf('the page behind holds still and the header glass is off while it is open', str_contains($s35, 'html.uh-lock{overflow:hidden}') && str_contains($s35, 'html.uh-lock .uh:not(#_):not(#__){backdrop-filter:none;') && str_contains($header, "de.classList.toggle('uh-lock',on);"));
/* only the root is held: with body held too, body became the scroller and the sticky header (the menu's only close
   control) scrolled off with the page once it had been scrolled (VP-01) */
sf("the menu holds the root only, never body, and the panel starts at the header's lower edge as it stands", !str_contains($s35, 'html.uh-lock body') && !str_contains($s35, 'uh-lock body{')
    && str_contains($header, "if(on&&h)de.style.setProperty('--uh-top',Math.max(0,Math.round(h.getBoundingClientRect().bottom))+'px');de.classList.toggle('uh-lock',on);"));
sf('its last link ends above the bottom bar and the cookie notice', str_contains($s35, '@media(max-width:760px){.uh-panel:not([hidden]){padding-bottom:calc(var(--bn-h,58px) + var(--ck-h,0px) + 24px + env(safe-area-inset-bottom,0px))}}'));
sf('its rows are sized to their content (the bottle row folded to nothing)', str_contains($s35, '.uh-panel{grid-auto-rows:max-content}'));
sf('Escape, a tap outside and Chat with us close it and free the page', str_contains($header, 'window.upwMenuClose=shut;') && str_contains($footer, 'if(window.upwMenuClose) window.upwMenuClose();'));
sf('the menu opens with the line\'s bottles', str_contains($header, '<span class="uh-panel-h">The line</span><div class="uh-pb">') || str_contains($header, "'<span class=\"uh-panel-h\">The line</span><div class=\"uh-pb\">'"));
sf('the bundle tile is the live bundle only (live_featured_bundle), never a fixed name or price', str_contains($header, "featured_bundle_tile_html(function_exists('live_featured_bundle') ? live_featured_bundle() : null, 'uh-deal')") && str_contains($packs, "function featured_bundle_tile_html(?array \$fb, string \$class): string {\n  if (!\$fb) return '';"));

/* 5. the bag */
sf('the code field is 16 px and 44 px tall, its button 44 px', str_contains($s35, '.code-form input:not(#_){font-size:16px;min-height:44px}') && str_contains($s35, '.code-form button:not(#_){min-height:44px;'));
sf('on a phone the summary and Checkout come before "People pair it with"', str_contains($cart, '<div class="cart-side"><?= render_cart_upsell(') && str_contains($s35, '.cart-side>.csum:not(#_){order:-1;position:static;'));
sf('the bag\'s bottle pictures are 80 px on a phone', str_contains($s35, '.citem .ci:not(#_){padding:0}'));

/* 6. checkout */
sf('checkout sets the stripped frame', str_contains($checkout, '$CHECKOUT_MODE = true;') && strpos($checkout, '$CHECKOUT_MODE = true;') < strpos($checkout, "require_once __DIR__.'/inc/header.php'"));
sf('the frame keeps the logo, "Secure checkout" and the bag', str_contains($header, '<header class="uh<?= $CHECKOUT_MODE ? \' uh-co\' : \'\' ?>" id="uh">') && str_contains($header, '<?php if ($CHECKOUT_MODE): ?><span class="uh-secure">') && str_contains($header, 'Secure checkout</span>'));
sf('no promo strip, menu, search or Start here at checkout', str_contains($header, '<?php $__mb = money_back_line(); if (!$CHECKOUT_MODE): ?>') && str_contains($header, '<?php if (!$CHECKOUT_MODE): ?><button type="button" class="uh-menu"') && str_contains($header, '<?php if (!$CHECKOUT_MODE): ?><a class="btn uh-start"'));
sf('no trust strip at checkout', str_contains($header, 'if (storefront_enabled() && !$CHECKOUT_MODE) {'));
sf('no sign-up box, link columns, chat, bottom bar or popup at checkout', str_contains($footer, '$__co = !empty($CHECKOUT_MODE);') && substr_count($footer, '!$__co') >= 5 && str_contains($footer, 'promotions_enabled() && !$__co'));
sf('the disclaimers and policy links stay at checkout', preg_match('/<div class="fbot">/', $footer) === 1 && !preg_match('/if \(!\$__co\): \?>\s*<div class="fbot">/', $footer));
sf('every order line shows its picture', str_contains($checkout, '<span class="co-li-pic"><?= product_small_pic_html($__ip, \'44px\') ?></span>') && str_contains($s35, '.co-li .co-li-pic{flex:none;display:flex;align-items:center;justify-content:center;width:48px;height:48px;'));
sf('the State box has its own row on a phone', str_contains($s35, '@media(max-width:600px){.co-grid .field-row:has(select[name=state]){grid-template-columns:1fr}}'));
sf('the checkout form itself is not restyled away (field names stay)', str_contains($checkout, 'name="state"') && str_contains($checkout, 'name="email"'));

/* 7. the 15%-off box */
sf('close, "No thanks" and the consent box are 44 px targets', str_contains($s35, '.modal-x:not(#_){width:44px;height:44px;') && str_contains($s35, '.modal-no:not(#_){padding:12px 16px;min-height:44px;') && str_contains($s35, '#leadForm label:has(#leadConsent){min-height:44px;'));
sf('the page behind holds still while it is open', str_contains($footer, "function lockPage(on){ document.documentElement.classList.toggle('modal-lock',on); }") && substr_count($footer, 'lockPage(') >= 4 && str_contains($s35, 'html.modal-lock{overflow:hidden}') && !str_contains($s35, 'html.modal-lock body'));
sf('the band is the line\'s own photo, built locally', str_contains($footer, '<div class="modal-band">') && is_file($root.'/m/assets/d/products/hero-group-band-720.webp') && is_file($root.'/m/assets/d/products/hero-group-band.jpg'));

/* 8. page not found */
sf('the page-not-found page has the search box and three bottles', str_contains($nf, '<form class="mk-search nf-search" action="/m/shop.php" method="get" role="search">') && str_contains($nf, 'count($__nfBottles) === 3') && str_contains($nf, 'class="nf-b"'));
sf('the row is not called best sellers (there are no sales figures behind it)', !preg_match('/best ?sell/i', strip_tags(preg_replace('#/\*.*?\*/#s', '', $nf))));

/* 9. home: markup unchanged */
sf('the suggestion rows, bottle row and bundle tile are built away from home only', str_contains($header, "if (\$ACTIVE !== 'home' && !\$CHECKOUT_MODE && storefront_enabled() && \$__liveRows) {"));
sf('the 15%-off band is away from home only', (bool)preg_match('/\$__band\s*=\s*\(\(\$ACTIVE \?\? \'\'\) !== \'home\'/', $footer) || str_contains($footer, "(\$ACTIVE ?? '') !== 'home' ? img_html("));
sf('home keeps its two-row offer strip (the one-row strip is away from home)', substr_count($s35, 'body:not(:has(.mk-home)) .mk-strip-in') >= 1 && !str_contains($s35, 'body:has(.mk-home) .mk-strip'));

/* copy */
sf('no em dash in the new copy', !preg_match('/\x{2014}/u', $s35.$nf) && !str_contains($nf, '&mdash;'));

echo $fails === 0 ? "mobile shop flow: all checks passed\n" : "mobile shop flow: {$fails} check(s) failed\n";
exit($fails === 0 ? 0 : 1);
