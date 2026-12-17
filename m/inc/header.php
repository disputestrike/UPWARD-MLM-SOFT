<?php require_once __DIR__.'/auth.php';   /* pulls lib.php (db/esc/product helpers) + auth (current_user, csrf) */
/* When the database is configured but cannot be reached (a restart, an outage), say so plainly with a 503 instead of
   rendering the shop as if every bottle were "Coming soon": that read to the owner, rightly, as the stock running out. */
if (function_exists('db_config') && !empty(db_config()['configured']) && !db()) {
    http_response_code(503); header('Retry-After: 60'); header('Cache-Control: no-store');
    echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Back in a moment · Upward</title></head>'
       .'<body style="margin:0;min-height:100vh;display:grid;place-items:center;background:#faf6ee;color:#3b2a0a;font-family:system-ui,-apple-system,Segoe UI,sans-serif;padding:24px">'
       .'<main style="max-width:460px;text-align:center"><p style="letter-spacing:.12em;text-transform:uppercase;font-size:.75rem;color:#8a6420;margin:0 0 12px">Upward</p>'
       .'<h1 style="font-weight:400;font-size:2rem;margin:0 0 12px">Back in a moment.</h1>'
       .'<p style="margin:0 0 20px;line-height:1.55">The store is reconnecting. Your bag is safe. Please try again in a minute.</p>'
       .'<a href="" style="display:inline-block;background:#3b2a0a;color:#fbf6ea;padding:12px 22px;border-radius:999px;text-decoration:none">Try again</a></main></body></html>';
    exit;
}
require_once __DIR__.'/packs.php';
@include_once __DIR__.'/challenges.php';
/*
 * Public brand and catalog pages stay available even while transactional
 * commerce is paused. Mutation routes such as add-to-cart and checkout keep
 * their own storefront/payment guards.
 */
$cu = current_user();
@include_once __DIR__.'/person_auth.php';
$businessPerson = function_exists('business_current_person') ? business_current_person() : null;
$cartCount = array_sum(array_map('intval', $_SESSION['mcart'] ?? []));
$ACTIVE = $ACTIVE ?? '';
$PTITLE = $PTITLE ?? '';
/* Checkout mode (m/checkout.php sets it): the page keeps the logo, "Secure checkout" and the bag, and leaves out the
   offer bar, trust strip, menu, search, chat, bottom bar, popups and footer columns, as Seed's checkout does (mobile
   build, 2026-12-07). Only what is around the form changes; the form is the same. */
$CHECKOUT_MODE = !empty($CHECKOUT_MODE);
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<?php $__legalName = function_exists('company_setting') ? company_setting('legal_name', 'Upward Biotechnology International') : 'Upward Biotechnology International'; ?>
<title><?= $PTITLE ? esc($PTITLE).' &middot; ' : '' ?>Upward</title>
<?php
$__base = rtrim(trim((string)(getenv('APP_URL') ?: '')), '/');
if ($__base === '' && !app_is_production()) $__base = 'http://localhost:8080';
$__parts = $__base === '' ? [] : (@parse_url($__base) ?: []);
$__scheme = (string)($__parts['scheme'] ?? 'https');
$__host = (string)($__parts['host'] ?? 'upward.invalid');
$__path = (string)(parse_url((string)($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?: '/');
$__url = $__base !== '' ? $__base.$__path : 'https://upward.invalid'.$__path;
$__canonPath = in_array($__path, ['/', '/m/', '/m/index.php'], true) ? '/m/index.php' : $__path;
$__canonKeys = ['product.php'=>'id', 'legal.php'=>'doc', 'shop.php'=>'goal', 'l.php'=>'slug', 'collection.php'=>'line'];
$__canonQuery = '';
$__canonKey = $__canonKeys[basename($__canonPath)] ?? '';
if ($__canonKey !== '' && is_string($_GET[$__canonKey] ?? null) && $_GET[$__canonKey] !== '') $__canonQuery = '?'.http_build_query([$__canonKey => $_GET[$__canonKey]]);
$__canonical = ($__base !== '' ? $__base : 'https://upward.invalid').$__canonPath.$__canonQuery;
$__mbDays = function_exists('money_back_days') ? money_back_days() : 30;
$__desc = isset($PDESC) ? $PDESC : 'Daily supplements built on clinically studied ingredients, for heart, circulation, blood sugar, energy, drive and more.'.(function_exists('lab_tested_claim_ok') && lab_tested_claim_ok() ? ' Third-party lab tested'.($__mbDays > 0 ? ', with a '.$__mbDays.'-day money-back guarantee.' : '.') : ($__mbDays > 0 ? ' '.$__mbDays.'-day money-back guarantee.' : ''));   /* the lab line only with a published report (owner, 2026-12-08) */
?>
<meta name="description" content="<?= esc($__desc) ?>">
<link rel="icon" href="/favicon.svg" type="image/svg+xml">
<link rel="canonical" href="<?= esc($__canonical) ?>">
<meta name="robots" content="<?= esc($PROBOTS ?? 'index,follow') ?>">
<meta property="og:type" content="<?= esc((string)($OG_TYPE ?? 'website')) ?>"><meta property="og:site_name" content="Upward"><meta property="og:title" content="<?= esc($PTITLE ? $PTITLE.' · Upward' : 'Upward: Feel the Lift') ?>"><meta property="og:description" content="<?= esc($__desc) ?>"><meta property="og:url" content="<?= esc($__canonical) ?>"><?php /* Link previews (WhatsApp, Facebook, X): a page can set $OG_IMAGE (a product photo); the challenge pages
   keep their own photo; everything else shows the Upward brand card. */
$__ogDefault = '/m/assets/og-upward.png';
$__ogPath = !empty($OG_IMAGE) ? (string)$OG_IMAGE : ((($ACTIVE ?? '') === 'challenges' || strncmp(basename((string)parse_url($__path, PHP_URL_PATH)), 'challenge', 9) === 0) ? '/m/assets/challenge-accountability-hero.webp' : $__ogDefault);
$__ogIsDefault = ($__ogPath === $__ogDefault);
/* WhatsApp and Facebook keep a card by its image URL: a local image carries its file time, so a redrawn card is fetched
   fresh (a URL that already has a query, such as a versioned product photo, is left as it is) */
$__ogFile = dirname(__DIR__, 2).$__ogPath;
if ($__ogPath !== '' && $__ogPath[0] === '/' && strpos($__ogPath, '?') === false && strpos($__ogPath, '..') === false && is_file($__ogFile)) $__ogPath .= '?v='.(int)@filemtime($__ogFile);
$__origin = $__scheme.'://'.$__host.(isset($__parts['port']) ? ':'.(int)$__parts['port'] : '');
$__ogUrl = preg_match('~^https?://~i', $__ogPath) ? $__ogPath : $__origin.$__ogPath; ?>
<meta property="og:image" content="<?= esc($__ogUrl) ?>"><?php if ($__ogIsDefault): ?><meta property="og:image:width" content="1200"><meta property="og:image:height" content="630"><meta property="og:image:type" content="image/png"><?php endif; ?><meta property="og:image:alt" content="<?= esc($PTITLE ? $PTITLE.' · Upward' : 'Upward: Feel the Lift. Daily supplements built on clinically studied ingredients.') ?>">
<?php /* a page can add its own Open Graph properties (the product page: product:price:amount and the rest Meta's catalog reads) */
foreach ((is_array($OG_META ?? null) ? $OG_META : []) as $__ogProp => $__ogValue): ?><meta property="<?= esc((string)$__ogProp) ?>" content="<?= esc((string)$__ogValue) ?>"><?php endforeach; ?>
<meta name="twitter:card" content="summary_large_image">
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:opsz,wght@9..40,300;9..40,400;9..40,500;9..40,600&family=DM+Mono:wght@400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/m/inc/theme.css?v=<?= @filemtime(__DIR__.'/theme.css') ?>">
<link rel="stylesheet" href="/m/inc/storefront-v2.css?v=<?= @filemtime(__DIR__.'/storefront-v2.css') ?>">
<link rel="stylesheet" href="/m/inc/storefront-v3.css?v=<?= @filemtime(__DIR__.'/storefront-v3.css') ?>">
<link rel="stylesheet" href="/m/inc/market.css?v=<?= @filemtime(__DIR__.'/market.css') ?>">
<link rel="stylesheet" href="/m/inc/upward.css?v=<?= @filemtime(__DIR__.'/upward.css') ?>">
<?php if (!empty($EXTRA_CSS)): ?><link rel="stylesheet" href="<?= esc($EXTRA_CSS) ?>"><?php endif; ?>
<script defer src="/m/inc/events.js?v=<?= @filemtime(__DIR__.'/events.js') ?>"></script>
<?php
  /* Who we are, for search: name, logo, how to reach us (the support inbox, and the phone once it is set) and our social
     profiles where set. No street address, the same as the rest of the site. */
  $__org = ['@context' => 'https://schema.org', '@type' => 'Organization', 'name' => $__legalName, 'alternateName' => 'Upward',
            'url' => $__origin.'/', 'logo' => $__origin.'/m/assets/og-upward.png', 'slogan' => 'Feel the Lift'];
  if (function_exists('company_setting')) {
    $__cp = ['@type' => 'ContactPoint', 'contactType' => 'customer support', 'email' => company_setting('support_email'), 'url' => $__origin.'/m/contact.php'];
    if (company_setting('phone') !== '') $__cp['telephone'] = company_setting('phone');
    $__org['contactPoint'] = [$__cp];
    $__same = [];
    foreach (['instagram', 'facebook', 'tiktok', 'youtube', 'x', 'pinterest', 'linkedin'] as $__s) {
      $__u = company_setting($__s);
      if (preg_match('~^https://~i', $__u)) $__same[] = $__u;
    }
    if ($__same) $__org['sameAs'] = $__same;
  }
?>
<script type="application/ld+json"><?= json_encode($__org, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?></script>
<?php @include __DIR__.'/analytics.php'; /* GA4 + Meta Pixel (gated on consent + env) */ ?>
</head>
<body<?= $CHECKOUT_MODE ? ' class="is-checkout"' : '' ?>>
<?php @include_once __DIR__.'/offers.php'; $__promo = function_exists('active_promo') ? active_promo() : null;
@include_once __DIR__.'/partners.php'; $__amb = function_exists('partner_friend_discount_percent') ? partner_friend_discount_percent() : 0;
$__countries = countries_all(true); $__shopCountry = country_current();
$__freeShip = (storefront_enabled() && function_exists('pricing_free_shipping_threshold')) ? pricing_free_shipping_threshold($__shopCountry) : null;
/* a country whose every zone delivers free has no threshold, and still gets the free-shipping line */
if (storefront_enabled() && function_exists('shipping_always_free') && shipping_always_free((string)($__shopCountry['country_code'] ?? ''))) $__freeShip = true;
$__acctHref = $businessPerson ? '/m/distributor.php' : ($ACTIVE==='business' ? '/m/business-login.php' : ($cu ? (storefront_enabled()?'/m/account.php':'/m/challenge.php') : (storefront_enabled()?'/m/login.php':'/m/challenge-access.php')));
$__acctLabel = $businessPerson ? 'Business Center' : ($cu ? 'Hi, '.($cu['first_name'] ?: $cu['username']) : 'Sign in');
$__packsOnSale = packs_on_sale();
$__onShop = ($__path === '/m/shop.php');
$__curGoal = ($__onShop && is_string($_GET['goal'] ?? null)) ? preg_replace('/[^a-z]/', '', strtolower($_GET['goal'])) : '';
$__tag = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20.6 13.4 13.4 20.6a2 2 0 0 1-2.8 0L3 13V3h10l7.6 7.6a2 2 0 0 1 0 2.8Z"/><circle cx="7.5" cy="7.5" r="1.5"/></svg>';
$__globe = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c2.5 2.7 2.5 15.3 0 18M12 3c-2.5 2.7-2.5 15.3 0 18"/></svg>'; ?>
<?php @include_once __DIR__.'/offers.php'; $__wo = function_exists('welcome_offer') ? welcome_offer() : null; ?>
<?php /* one small notice for a visitor in a country the store does not deliver to, naming the countries it does (audit 2026-11-12, #101). No country links: prices follow the visitor (tests/geoip_integration_test.php). */
$__deliverTo = (storefront_enabled() && function_exists('country_delivery_notice')) ? country_delivery_notice() : null;
if ($__deliverTo): ?>
<div class="mk-deliver" role="note" style="background:var(--bone);border-bottom:1px solid var(--line);font-size:.86rem;line-height:1.4;padding:.4rem 0;text-align:center"><div class="wrap">We deliver to <?= esc(countries_phrase($__deliverTo)) ?>.</div></div>
<?php endif; ?>
<?php $__mb = money_back_line(); if (!$CHECKOUT_MODE): ?>
<div class="mk-strip"><div class="wrap mk-strip-in">
  <?php if ($__promo && storefront_enabled()): ?>
    <a class="mk-pill" href="/m/shop.php"><?= $__tag ?><span><?= esc($__promo['label']) ?> &middot; code <b><?= esc(strtoupper($__promo['code'])) ?></b></span><span aria-hidden="true">&rsaquo;</span></a>
  <?php else: ?>
    <?php $__tiers = function_exists('routine_tiers') ? routine_tiers() : [];
      /* the season's offer leads the bar while it is on sale, as Seed's does; after its end date the bar is as before */
      $__fb = (storefront_enabled() && function_exists('live_featured_bundle')) ? live_featured_bundle() : null; ?>
    <?php if ($__fb): $__fbCur = (string)$__fb['unit']['currency']; ?>
    <a class="mk-pill mk-pill-deal" href="/m/product.php?id=<?= (int)$__fb['row']['product_id'] ?>"><?= $__tag ?><span><?= esc($__fb['row']['product_name']) ?><?= $__fb['save'] > 0 ? ' &middot; Save '.esc(money_short($__fb['save'], $__fbCur)) : '' ?><span class="mk-pill-when"> until <?= esc($__fb['offer']['ends']->format('F j')) ?></span></span><span aria-hidden="true">&rsaquo;</span></a>
    <?php endif; ?>
    <?php if (!empty($PDP_OFFERS_INLINE)): /* a product page states the welcome offer and Mix & save next to its price instead (m/product.php); every other page prints this line exactly as before */ elseif ($__wo): ?>
    <a class="mk-pill" href="#footLead" id="joinPill"><?= $__tag ?><span>Get <?= esc(welcome_offer_line($__wo)) ?></span><span aria-hidden="true">&rsaquo;</span></a>
    <?php else: ?>
    <a class="mk-pill" href="/m/shop.php"><?= $__tag ?><span><?= $__tiers ? 'Mix &amp; save: up to '.(int)max($__tiers).'% off' : 'Feel the Lift' ?></span><span aria-hidden="true">&rsaquo;</span></a>
    <?php endif; ?>
  <?php endif; ?>
  <?php if (storefront_enabled()): ?><a class="mk-strip-quiz" href="/m/quiz.php">Find your bottle in 60 seconds <span aria-hidden="true">&rarr;</span></a><?php endif; ?>
  <?php if ($__mb !== '' && !$__wo && empty($PDP_OFFERS_INLINE)): /* with the welcome pill up, the guarantee sits in the trust strip below instead; a product page has its guarantee card under the button */ ?>
  <a class="mk-strip-link" href="/m/legal.php?doc=returns"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3 5 6v5c0 4.5 2.9 8.2 7 10 4.1-1.8 7-5.5 7-10V6z"/><path d="m9 12 2 2 4-4"/></svg><span><?= esc($__mb) ?></span><span aria-hidden="true">&rsaquo;</span></a>
  <?php elseif ($__packsOnSale): ?>
  <a class="mk-strip-link" href="/m/bundles.php"><?= $__tag ?><span>Packs: the line together</span><span aria-hidden="true">&rsaquo;</span></a>
  <?php endif; ?>
  <?php if (storefront_enabled() && !empty($_SESSION['mref']) && $__amb > 0 && partner_profile_for_candidate($_SESSION['mref'])): ?>
    <span class="mk-gift">A friend sent you: your <b><?= $__amb ?>% welcome discount</b> applies at checkout</span>
  <?php endif; ?>
  <span class="mk-strip-end">
    <?php if (pricing_member_prices()): ?><span class="mk-tag">Brand Partner prices</span><?php endif; ?>
    <?php if ($businessPerson): ?><span class="mk-who"><a href="/m/distributor.php"><?= esc($businessPerson['legacy_distributor_id']) ?></a> &middot; <a href="/m/logout.php?t=<?= esc(csrf_token()) ?>">Sign out</a></span>
    <?php elseif ($cu): ?><span class="mk-who"><a href="/m/logout.php?t=<?= esc(csrf_token()) ?>">Sign out</a></span><?php endif; ?>
  </span>
</div></div>
<?php endif; /* checkout mode */ ?>
<?php /* the header (Seed's frame): 56px, sticky, logo, Shop with a menu, Science, Blog, then search, account, Start here, bag */
$__liveNav = []; $__liveRows = []; foreach (products(" where product_name<>'' and product_name<>'aa' and status<>'0' and price>0 ") as $__lp) { if (function_exists('catalog_product_row_available') && !catalog_product_row_available($__lp)) continue; $__liveNav[strtolower((string)$__lp['product_name'])] = (int)$__lp['product_id']; $__liveRows[] = $__lp; }
$__sci = is_file(__DIR__.'/../standard.php') ? '/m/standard.php' : '/m/quality.php';
/* Search suggestions and the menu's bottles (mobile build, 2026-12-07). Not on home, whose header stays as the owner
   approved it until he decides (the same parts there are an owner decision), and not at checkout.
   - The suggestions: every bottle and pack on sale as a row with its photo, name, outcome and price, in the shop's order,
     filtered in the browser as the shopper types (the script under the search form). Photos load only when shown.
   - The menu: the season's bundle while it is on sale (live_featured_bundle(), the same offer the top bar names) and a
     row of the bottles. */
$__sgHtml = ''; $__menuTop = '';
if ($ACTIVE !== 'home' && !$CHECKOUT_MODE && storefront_enabled() && $__liveRows) {
  $__lineOrder = array_flip(array_map(static fn($e) => strtolower((string)$e['name']), product_lineup()));
  $__rank = static fn($p) => $__lineOrder[strtolower((string)$p['product_name'])] ?? ((function_exists('product_is_pack') && product_is_pack($p)) ? 100 : 200);
  usort($__liveRows, static fn($x, $y) => [$__rank($x), -(float)$x['price']] <=> [$__rank($y), -(float)$y['price']]);
  $__bottleRow = '';
  foreach ($__liveRows as $__sp) {
    $__isPack = function_exists('product_is_pack') && product_is_pack($__sp);
    $__su = price_unit($__sp, price_channel_current());
    $__so = (!$__isPack && function_exists('product_outcome') && function_exists('facts_sku')) ? (string)(product_outcome(facts_sku($__sp))['outcome'] ?? '') : '';
    if ($__isPack && function_exists('pack_contents') && ($__pb = (int)pack_contents($__sp)['bottles']) > 0) $__so = bottles_text($__pb).', one order';
    $__href = '/m/product.php?id='.(int)$__sp['product_id'];
    $__sgHtml .= '<a class="mk-sg" href="'.$__href.'" data-k="'.esc(mb_strtolower(product_search_text($__sp))).'"><span class="mk-sg-pic">'.product_small_pic_html($__sp, '40px').'</span>'
      .'<span class="mk-sg-t"><b>'.esc((string)$__sp['product_name']).'</b>'.($__so !== '' ? '<small>'.esc($__so).'</small>' : '').'</span><span class="mk-sg-p">'.esc(money_in((float)$__su['local'], (string)$__su['currency'])).'</span></a>';
    if (!$__isPack && isset($__lineOrder[strtolower((string)$__sp['product_name'])])) $__bottleRow .= '<a href="'.$__href.'"><span class="uh-pb-pic">'.product_small_pic_html($__sp, '48px').'</span><span>'.esc((string)$__sp['product_name']).'</span></a>';
  }
  $__menuTop = featured_bundle_tile_html(function_exists('live_featured_bundle') ? live_featured_bundle() : null, 'uh-deal')
    .($__bottleRow !== '' ? '<span class="uh-panel-h">The line</span><div class="uh-pb">'.$__bottleRow.'</div><span class="uh-panel-h">Explore</span>' : '');
} ?>
<header class="uh<?= $CHECKOUT_MODE ? ' uh-co' : '' ?>" id="uh">
  <div class="wrap uh-bar">
    <?php if (!$CHECKOUT_MODE): ?><button type="button" class="uh-menu" id="uhMenu" aria-label="Menu" aria-expanded="false" aria-controls="uhPanel"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg></button><?php endif; ?>
    <div class="uh-l">
    <a href="/m/index.php" class="logo mk-logo uh-logo" aria-label="Upward home">
      <svg class="sunburst" viewBox="0 0 40 40" aria-hidden="true">
        <g stroke="currentColor" stroke-width="1.8" stroke-linecap="round">
          <line x1="20" y1="3.5" x2="20" y2="9"/><line x1="20" y1="3.5" x2="20" y2="9" transform="rotate(30 20 20)"/>
          <line x1="20" y1="3.5" x2="20" y2="9" transform="rotate(60 20 20)"/><line x1="20" y1="3.5" x2="20" y2="9" transform="rotate(90 20 20)"/>
          <line x1="20" y1="3.5" x2="20" y2="9" transform="rotate(120 20 20)"/><line x1="20" y1="3.5" x2="20" y2="9" transform="rotate(150 20 20)"/>
          <line x1="20" y1="3.5" x2="20" y2="9" transform="rotate(180 20 20)"/><line x1="20" y1="3.5" x2="20" y2="9" transform="rotate(210 20 20)"/>
          <line x1="20" y1="3.5" x2="20" y2="9" transform="rotate(240 20 20)"/><line x1="20" y1="3.5" x2="20" y2="9" transform="rotate(270 20 20)"/>
          <line x1="20" y1="3.5" x2="20" y2="9" transform="rotate(300 20 20)"/><line x1="20" y1="3.5" x2="20" y2="9" transform="rotate(330 20 20)"/>
        </g>
        <circle cx="20" cy="20" r="5.6" fill="currentColor"/>
      </svg>
      <span class="wordmark">Upward<small>Feel the Lift</small></span>
    </a>
    <?php if (!$CHECKOUT_MODE): ?><nav class="uh-nav" aria-label="Primary">
      <div class="uh-item">
        <a href="/m/shop.php" class="<?= $__onShop || $ACTIVE === 'bundles' || $ACTIVE === 'ingredients' ? 'on' : '' ?>">Shop</a>
        <div class="uh-mega" aria-label="Shop">
          <div class="uh-mega-col"><span class="uh-mega-h">By goal</span>
            <?php foreach ($GLOBALS['GOAL_LABELS'] ?? [] as $__gk => $__gl): ?><a href="/m/shop.php?goal=<?= esc($__gk) ?>"><?= esc($__gl) ?><?php if (function_exists('goal_line') && goal_line($__gk) !== ''): ?><small><?= esc(goal_line($__gk)) ?></small><?php endif; ?></a><?php endforeach; ?>
          </div>
          <div class="uh-mega-col"><span class="uh-mega-h">The line</span>
            <?php foreach (product_lineup() as $__le): $__lid = $__liveNav[strtolower($__le['name'])] ?? 0; ?><a href="<?= $__lid > 0 ? '/m/product.php?id='.$__lid : '/m/shop.php?q='.rawurlencode($__le['name']) ?>"><?= esc($__le['name']) ?></a><?php endforeach; ?>
            <a href="/m/shop.php"><b>Shop all</b></a>
          </div>
          <div class="uh-mega-col"><span class="uh-mega-h">More</span>
            <?php if ($__packsOnSale): ?><a href="/m/bundles.php">Packs</a><?php endif; ?>
            <a href="/m/ingredients.php">Ingredients</a>
            <a href="/m/quality.php">Quality &amp; lab reports</a>
            <a href="/m/faq.php">FAQ</a>
            <a href="/m/story.php">Our story</a>
            <a href="/m/quiz.php">Find your bottle</a>
          </div>
        </div>
      </div>
      <a href="<?= esc($__sci) ?>" class="<?= in_array($ACTIVE, ['quality', 'standard'], true) ? 'on' : '' ?>">Science</a>
      <a href="/m/blog.php" class="<?= in_array($ACTIVE, ['learn', 'blog', 'news'], true) ? 'on' : '' ?>">Blog</a>
    </nav><?php endif; ?>
    </div>
    <div class="uh-right">
      <?php if ($CHECKOUT_MODE): ?><span class="uh-secure"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/></svg>Secure checkout</span><?php else: ?>
      <button type="button" class="uh-ic" id="uhSearchBtn" aria-label="Search" aria-expanded="false" aria-controls="uhSearch"><svg width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/></svg></button>
      <?php if (storefront_enabled() || function_exists('challenges_enabled')): ?><a class="uh-acct" href="<?= esc($__acctHref) ?>"><?= esc($__acctLabel) ?></a><?php endif; ?>
      <?php endif; /* checkout mode */ ?>
      <?php if (storefront_enabled()): ?><?php if (!$CHECKOUT_MODE): ?><a class="btn uh-start" href="/m/quiz.php">Start here</a><?php endif; ?>
      <a href="/m/cart.php" class="uh-cart cart" aria-label="Bag, <?= (int)$cartCount ?> items"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 7h12l1 13H5z"/><path d="M9 7a3 3 0 0 1 6 0"/></svg><b id="cartCount"<?= $cartCount > 0 ? '' : ' data-zero' ?>><?= (int)$cartCount ?></b></a><?php endif; ?>
    </div>
  </div>
  <?php if (!$CHECKOUT_MODE): ?>
  <div class="uh-search" id="uhSearch" hidden>
    <form class="mk-search" action="/m/shop.php" method="get" role="search">
      <label class="mk-sr" for="mkq">Search Upward</label>
      <input id="mkq" name="q" type="search" placeholder="Search bottles, ingredients, goals" value="<?= esc($__onShop && is_string($_GET['q'] ?? null) ? mb_substr(mb_scrub($_GET['q'], 'UTF-8'), 0, 80) : '') ?>" autocomplete="off">
      <?php if ($__sgHtml !== ''): ?><div class="mk-suggest is-rows" id="mkSuggest" hidden><span class="mk-sg-h">Popular</span><?= $__sgHtml ?><p class="mk-sg-none" hidden>No bottle matches &ldquo;<b></b>&rdquo;.</p><button type="submit" class="mk-sg-all" hidden>See all results for &ldquo;<b></b>&rdquo;</button><a class="mk-suggest-quiz" href="/m/quiz.php">Not sure? Find your bottle &rarr;</a></div>
      <?php else: ?><div class="mk-suggest" id="mkSuggest" hidden><span>Popular</span><?php foreach (product_lineup() as $__se): ?><a href="/m/shop.php?q=<?= rawurlencode($__se['name']) ?>"><?= esc($__se['name']) ?></a><?php endforeach; ?><a class="mk-suggest-quiz" href="/m/quiz.php">Not sure? Find your bottle &rarr;</a></div><?php endif; ?>
      <button type="submit" aria-label="Search"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/></svg></button>
    </form>
  </div>
  <div class="uh-panel" id="uhPanel" hidden>
    <?= $__menuTop ?>
    <a href="/m/shop.php">Shop</a><a href="<?= esc($__sci) ?>">Science</a><a href="/m/blog.php">Blog</a><a href="/m/quiz.php">Find your bottle</a>
    <span class="uh-panel-h">More</span>
    <?php if ($__packsOnSale): ?><a href="/m/bundles.php">Packs</a><?php endif; ?><a href="/m/ingredients.php">Ingredients</a><a href="/m/quality.php">Quality &amp; lab reports</a><a href="/m/faq.php">FAQ</a><a href="/m/story.php">Our story</a><?php if (storefront_enabled() && $ACTIVE !== 'home'): /* on a phone the chat's floating button is off every page but home (it sat on buttons and totals), so it is here (mobile build, 2026-12-07) */ ?><button type="button" class="uh-panel-chat js-chat">Chat with us</button><?php endif; ?>
    <?php if (storefront_enabled() || function_exists('challenges_enabled')): ?><span class="uh-panel-h">Account</span><a href="<?= esc($__acctHref) ?>"><?= esc($__acctLabel) ?></a><?php endif; ?>
  </div>
  <script>(function(){var b=document.getElementById('uhSearchBtn'),s=document.getElementById('uhSearch'),m=document.getElementById('uhMenu'),p=document.getElementById('uhPanel'),h=document.getElementById('uh'),de=document.documentElement;
  /* the menu on a phone or tablet is a panel from under the header to the bottom of the screen, scrolled on its own while
     the page behind stays put (upward.css section 35); --uh-top is where the header ends when it opens, read before the
     page is held still */
  function lock(on){if(on&&h)de.style.setProperty('--uh-top',Math.max(0,Math.round(h.getBoundingClientRect().bottom))+'px');de.classList.toggle('uh-lock',on);}
  function tog(btn,el,focus){var open=el.hidden;el.hidden=!open;btn.setAttribute('aria-expanded',open?'true':'false');if(el===p)lock(open);if(open&&focus){var i=el.querySelector('input');if(i)i.focus();}}
  function shut(){if(p&&!p.hidden){p.hidden=true;m&&m.setAttribute('aria-expanded','false');lock(false);}}
  window.upwMenuClose=shut;
  if(b&&s)b.addEventListener('click',function(){shut();tog(b,s,true);});if(m&&p)m.addEventListener('click',function(){if(s&&!s.hidden){s.hidden=true;b&&b.setAttribute('aria-expanded','false');}tog(m,p,false);});
  document.addEventListener('keydown',function(e){if(e.key==='Escape'){if(s&&!s.hidden){s.hidden=true;b&&b.setAttribute('aria-expanded','false');}shut();}});
  /* a tap on the dimmed page beside the panel (a tablet) closes it */
  document.addEventListener('click',function(e){if(p&&!p.hidden&&!p.contains(e.target)&&!(m&&m.contains(e.target)))shut();});
  window.addEventListener('pageshow',function(){if(p&&p.hidden)lock(false);});})();</script>
  <?php if ($__sgHtml !== ''): /* the suggestions follow the typing: a row stays when every word typed is in its search words (the same words the results page searches, product_search_text()) */ ?>
  <script>(function(){var q=document.getElementById('mkq'),g=document.getElementById('mkSuggest');if(!q||!g)return;var rows=[].slice.call(g.querySelectorAll('.mk-sg')),hd=g.querySelector('.mk-sg-h'),no=g.querySelector('.mk-sg-none'),all=g.querySelector('.mk-sg-all');
  function run(){var v=q.value.toLowerCase().replace(/\s+/g,' ').trim(),w=v?v.split(' '):[],n=0;rows.forEach(function(r){var k=r.getAttribute('data-k')||'',ok=w.every(function(x){return k.indexOf(x)>-1;});r.hidden=!ok;if(ok)n++;});
  if(hd)hd.hidden=!!v;if(no){no.hidden=!v||n>0;no.querySelector('b').textContent=v;}if(all){all.hidden=!v||n===0;all.querySelector('b').textContent=v;}g.hidden=false;}
  q.addEventListener('input',run);q.addEventListener('focus',run);})();</script>
  <?php endif; ?>
  <?php endif; /* checkout mode */ ?>
</header>
<script>(function(){var h=document.getElementById('uh');if(!h)return;function s(){h.classList.toggle('is-scrolled',window.scrollY>60);}s();window.addEventListener('scroll',s,{passive:true});})();</script>
<?php /* the trust strip: the four facts a shopper reads before the pitch, on every page. Only what is true shows. */
if (storefront_enabled() && !$CHECKOUT_MODE) { $__tn = function_exists('brand_numbers') ? brand_numbers() : ['orders' => 0]; $__tt = function_exists('routine_tiers') ? routine_tiers() : [];
  $__ti = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12 4 4L19 6"/></svg>';
  $__parts = [];
  if ((int)($__tn['orders'] ?? 0) >= 100) $__parts[] = '<b>'.number_format((int)$__tn['orders']).'+</b> orders shipped';
  if ($__mb !== '') $__parts[] = esc(ucfirst($__mb)).' on every product';
  if ($__tt && !pricing_member_prices() && empty($PDP_OFFERS_INLINE)) $__parts[] = esc(routine_statement());   /* every tier, from the tier settings; a Brand Partner pays member prices instead; a product page states it under its supply ladder */
  if ($__freeShip) $__parts[] = esc(free_shipping_line($__shopCountry));
  if ($__parts) { echo '<div class="mk-trust" aria-label="Why people buy here"><div class="wrap mk-trust-in">'; foreach ($__parts as $__pt) echo '<span>'.$__ti.'<span>'.$__pt.'</span></span>'; echo '</div></div>'; } } ?>
<?php if (($ACTIVE ?? '') === 'home' && function_exists('content_site_banner_html')) echo content_site_banner_html(); ?>