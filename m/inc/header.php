<?php require_once __DIR__.'/auth.php';   /* pulls lib.php (db/esc/product helpers) + auth (current_user, csrf) */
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
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<?php $__legalName = function_exists('company_setting') ? company_setting('legal_name', 'Upward International LLC') : 'Upward International LLC'; ?>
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
$__desc = isset($PDESC) ? $PDESC : 'Focused supplements, one job each, with the whole label beside the price. From $1 a day.';
?>
<meta name="description" content="<?= esc($__desc) ?>">
<link rel="icon" href="/favicon.svg" type="image/svg+xml">
<link rel="canonical" href="<?= esc($__canonical) ?>">
<meta name="robots" content="index,follow">
<meta property="og:type" content="website"><meta property="og:site_name" content="Upward"><meta property="og:title" content="<?= esc($PTITLE ? $PTITLE.' · Upward' : 'Upward — Feel the Lift') ?>"><meta property="og:description" content="<?= esc($__desc) ?>"><meta property="og:url" content="<?= esc($__canonical) ?>"><?php /* Link previews (WhatsApp, Facebook, X): a page can set $OG_IMAGE (a product photo); the challenge pages
   keep their own photo; everything else shows the Upward brand card. */
$__ogPath = !empty($OG_IMAGE) ? (string)$OG_IMAGE : ((($ACTIVE ?? '') === 'challenges' || strncmp(basename((string)parse_url($__path, PHP_URL_PATH)), 'challenge', 9) === 0) ? '/m/assets/challenge-accountability-hero.webp' : '/m/assets/og-upward.png');
$__ogUrl = preg_match('~^https?://~i', $__ogPath) ? $__ogPath : $__scheme.'://'.$__host.$__ogPath; ?>
<meta property="og:image" content="<?= esc($__ogUrl) ?>"><meta property="og:image:alt" content="<?= esc($PTITLE ? $PTITLE.' · Upward' : 'Upward: focused supplements, one job each') ?>">
<meta name="twitter:card" content="summary_large_image">
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Nunito+Sans:ital,wght@0,400;0,600;0,700;0,800;1,700&family=Fraunces:opsz,wght@9..144,500;9..144,600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/m/inc/theme.css?v=<?= @filemtime(__DIR__.'/theme.css') ?>">
<link rel="stylesheet" href="/m/inc/storefront-v2.css?v=<?= @filemtime(__DIR__.'/storefront-v2.css') ?>">
<link rel="stylesheet" href="/m/inc/storefront-v3.css?v=<?= @filemtime(__DIR__.'/storefront-v3.css') ?>">
<link rel="stylesheet" href="/m/inc/market.css?v=<?= @filemtime(__DIR__.'/market.css') ?>">
<?php if (!empty($EXTRA_CSS)): ?><link rel="stylesheet" href="<?= esc($EXTRA_CSS) ?>"><?php endif; ?>
<script defer src="/m/inc/events.js?v=1"></script>
<script type="application/ld+json">{"@context":"https://schema.org","@type":"Organization","name":<?= json_encode($__legalName, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?>,"alternateName":"Upward","url":"<?= esc($__scheme.'://'.$__host.'/') ?>","logo":"<?= esc($__scheme.'://'.$__host.'/m/assets/og-upward.png') ?>","slogan":"Feel the Lift"}</script>
<?php @include __DIR__.'/analytics.php'; /* GA4 + Meta Pixel (gated on consent + env) */ ?>
</head>
<body>
<?php @include_once __DIR__.'/offers.php'; $__promo = function_exists('active_promo') ? active_promo() : null;
@include_once __DIR__.'/partners.php'; $__amb = function_exists('partner_friend_discount_percent') ? partner_friend_discount_percent() : 0;
$__countries = countries_all(true); $__shopCountry = country_current();
$__freeShip = (storefront_enabled() && function_exists('pricing_free_shipping_threshold')) ? pricing_free_shipping_threshold($__shopCountry) : null;
$__acctHref = $businessPerson ? '/m/distributor.php' : ($ACTIVE==='business' ? '/m/business-login.php' : ($cu ? (storefront_enabled()?'/m/account.php':'/m/challenge.php') : (storefront_enabled()?'/m/login.php':'/m/challenge-access.php')));
$__acctLabel = $businessPerson ? 'Business Center' : ($cu ? 'Hi, '.($cu['first_name'] ?: $cu['username']) : 'Sign in');
$__packsOnSale = packs_on_sale();
$__onShop = ($__path === '/m/shop.php');
$__curGoal = ($__onShop && is_string($_GET['goal'] ?? null)) ? preg_replace('/[^a-z]/', '', strtolower($_GET['goal'])) : '';
$__tag = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20.6 13.4 13.4 20.6a2 2 0 0 1-2.8 0L3 13V3h10l7.6 7.6a2 2 0 0 1 0 2.8Z"/><circle cx="7.5" cy="7.5" r="1.5"/></svg>';
$__globe = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c2.5 2.7 2.5 15.3 0 18M12 3c-2.5 2.7-2.5 15.3 0 18"/></svg>'; ?>
<?php @include_once __DIR__.'/offers.php'; $__wo = function_exists('welcome_offer') ? welcome_offer() : null; ?>
<div class="mk-strip"><div class="wrap mk-strip-in">
  <?php if ($__promo && storefront_enabled()): ?>
    <a class="mk-pill" href="/m/shop.php"><?= $__tag ?><span><?= esc($__promo['label']) ?> &middot; code <b><?= esc(strtoupper($__promo['code'])) ?></b></span><span aria-hidden="true">&rsaquo;</span></a>
  <?php else: ?>
    <?php $__tiers = function_exists('routine_tiers') ? routine_tiers() : []; ?>
    <?php if ($__wo): ?>
    <a class="mk-pill" href="#join" id="joinPill"><?= $__tag ?><span>Get <?= (int)$__wo['value'] ?>% off your first bottle</span><span aria-hidden="true">&rsaquo;</span></a>
    <?php else: ?>
    <a class="mk-pill" href="/m/shop.php"><?= $__tag ?><span><?= $__tiers ? 'Mix any products, save up to '.(int)max($__tiers).'%' : 'Feel the Lift' ?></span><span aria-hidden="true">&rsaquo;</span></a>
    <?php endif; ?>
  <?php endif; ?>
  <?php $__mb = money_back_line(); if ($__mb !== '' && !$__wo): /* with the welcome pill up, the guarantee sits in the trust strip below instead */ ?>
  <a class="mk-strip-link" href="/m/legal.php?doc=returns"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3 5 6v5c0 4.5 2.9 8.2 7 10 4.1-1.8 7-5.5 7-10V6z"/><path d="m9 12 2 2 4-4"/></svg><span><?= esc($__mb) ?></span><span aria-hidden="true">&rsaquo;</span></a>
  <?php elseif ($__packsOnSale): ?>
  <a class="mk-strip-link" href="/m/bundles.php"><?= $__tag ?><span>Packs: the line together</span><span aria-hidden="true">&rsaquo;</span></a>
  <?php endif; ?>
  <span class="mk-strip-mobile"><?= esc($__mb) ?><?php if ($__freeShip): ?> &middot; Free shipping over <?= esc(money_in((float)$__freeShip, (string)$__shopCountry['currency'])) ?><?php endif; ?></span>
  <?php if (storefront_enabled() && !empty($_SESSION['mref']) && $__amb > 0 && partner_profile_for_candidate($_SESSION['mref'])): ?>
    <span class="mk-gift">A friend sent you: your <b><?= $__amb ?>% welcome discount</b> applies at checkout</span>
  <?php endif; ?>
  <span class="mk-strip-end">
    <?php if (pricing_partner_person()): ?><span class="mk-tag">Brand Partner prices</span><?php endif; ?>
    <?php if ($__freeShip): ?><span class="mk-ship"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h11v9H3zM14 9h4l3 3v3h-7"/><circle cx="7" cy="17.5" r="1.6"/><circle cx="17" cy="17.5" r="1.6"/></svg>Free shipping over <?= esc(money_in((float)$__freeShip, (string)$__shopCountry['currency'])) ?></span><?php endif; ?>
    <?php if ($businessPerson): ?><span class="mk-who"><a href="/m/distributor.php"><?= esc($businessPerson['legacy_distributor_id']) ?></a> &middot; <a href="/m/logout.php">Sign out</a></span>
    <?php elseif ($cu): ?><span class="mk-who"><a href="/m/logout.php">Sign out</a></span><?php endif; ?>
  </span>
</div></div>
<header class="mk-head">
  <div class="mk-band"><div class="wrap mk-bar">
    <a href="/m/index.php" class="logo mk-logo" aria-label="Upward home">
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
    <form class="mk-search" action="/m/shop.php" method="get" role="search">
      <label class="mk-sr" for="mkq">Search Upward</label>
      <input id="mkq" name="q" type="search" placeholder="Search Upward" value="<?= esc($__onShop && is_string($_GET['q'] ?? null) ? mb_substr(mb_scrub($_GET['q'], 'UTF-8'), 0, 80) : '') ?>" autocomplete="off">
      <div class="mk-suggest" id="mkSuggest" hidden><span>Popular</span><?php foreach (product_lineup() as $__se): ?><a href="/m/shop.php?q=<?= rawurlencode($__se['name']) ?>"><?= esc($__se['name']) ?></a><?php endforeach; ?><a class="mk-suggest-quiz" href="/m/quiz.php">Not sure? Find your bottle &rarr;</a></div>
      <button type="submit" aria-label="Search"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/></svg></button>
    </form>
    <?php /* No country badge up here: the site reads as one global brand. Prices follow the visitor's
       location (or a partner's own country once signed in); the picker lives in the footer. */ ?>
    <?php if (storefront_enabled() || function_exists('challenges_enabled')): ?>
      <a class="mk-acct" href="<?= esc($__acctHref) ?>" aria-label="<?= esc($cu || $businessPerson ? 'Account' : 'Sign in') ?>"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4.4 3.6-7 8-7s8 2.6 8 7"/></svg><span><?= esc($__acctLabel) ?></span></a>
    <?php endif; ?>
    <?php if (storefront_enabled()): ?>
      <a href="/m/cart.php" class="mk-cart cart" aria-label="Bag, <?= (int)$cartCount ?> items"><svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 3h3l2.4 11.2a1 1 0 0 0 1 .8h9.3a1 1 0 0 0 1-.8L21 7H6"/><circle cx="9" cy="20" r="1.4"/><circle cx="18" cy="20" r="1.4"/></svg><b id="cartCount"><?= (int)$cartCount ?></b></a>
    <?php endif; ?>
  </div></div>
  <nav class="mk-cats" aria-label="Shop by goal"><div class="wrap mk-cats-in">
    <?php if (storefront_enabled()): ?><a href="/m/quiz.php" class="mk-start<?= ($ACTIVE ?? '') === 'quiz' ? ' on' : '' ?>">Start here</a><?php endif; ?>
    <a href="/m/shop.php" class="<?= $__onShop ? 'on' : '' ?>">Shop</a>
    <a href="/m/ingredients.php" class="<?= ($ACTIVE ?? '') === 'ingredients' ? 'on' : '' ?>">Ingredients</a>
    <a href="/m/learn.php" class="<?= ($ACTIVE ?? '') === 'learn' ? 'on' : '' ?>">Learn</a>
    <a href="/m/quality.php" class="<?= ($ACTIVE ?? '') === 'quality' ? 'on' : '' ?>">Quality &amp; lab reports</a>
    <a href="/m/faq.php" class="<?= ($ACTIVE ?? '') === 'faq' ? 'on' : '' ?>">FAQ</a>
    <a href="/m/contact.php" class="<?= ($ACTIVE ?? '') === 'contact' ? 'on' : '' ?>">Contact</a>
    <span class="mk-cats-sep" aria-hidden="true"></span>
    <?php if ($__packsOnSale): ?><a href="/m/bundles.php" class="mk-hot<?= $ACTIVE==='bundles'?' on':'' ?>">Packs</a><?php endif; ?>
    <a href="/m/story.php" class="mk-green<?= $ACTIVE==='story'?' on':'' ?>">Our story</a>
  </div></nav>
</header>
<?php /* the trust strip: the four facts a shopper reads before the pitch, on every page. Only what is true shows. */
if (storefront_enabled()) { $__tn = function_exists('brand_numbers') ? brand_numbers() : ['orders' => 0]; $__tt = function_exists('routine_tiers') ? routine_tiers() : [];
  $__ti = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12 4 4L19 6"/></svg>';
  $__parts = [];
  if ((int)($__tn['orders'] ?? 0) >= 100) $__parts[] = '<b>'.number_format((int)$__tn['orders']).'+</b> orders shipped';
  if ($__mb !== '') $__parts[] = esc(ucfirst($__mb));
  if ($__tt) { $__f = array_key_first($__tt); $__l = array_key_last($__tt); $__parts[] = 'Mix any '.(int)$__f.', save '.(int)$__tt[$__f].'%'.($__l !== $__f ? ' &middot; '.(int)$__l.'+, save '.(int)$__tt[$__l].'%' : ''); }
  if ($__freeShip) $__parts[] = 'Free shipping over '.esc(money_in((float)$__freeShip, (string)$__shopCountry['currency']));
  if ($__parts) { echo '<div class="mk-trust" aria-label="Why people buy here"><div class="wrap mk-trust-in">'; foreach ($__parts as $__pt) echo '<span>'.$__ti.'<span>'.$__pt.'</span></span>'; echo '</div></div>'; } } ?>
<?php if (($ACTIVE ?? '') === 'home' && function_exists('content_site_banner_html')) echo content_site_banner_html(); ?>