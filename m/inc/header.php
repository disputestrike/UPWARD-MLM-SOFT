<?php require_once __DIR__.'/auth.php';   /* pulls lib.php (db/esc/product helpers) + auth (current_user, csrf) */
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
<title><?= $PTITLE ? esc($PTITLE).' · ' : '' ?><?= esc($__legalName) ?></title>
<?php
$__base = rtrim(trim((string)(getenv('APP_URL') ?: '')), '/');
if ($__base === '' && !app_is_production()) $__base = 'http://localhost:8080';
$__parts = $__base === '' ? [] : (@parse_url($__base) ?: []);
$__scheme = (string)($__parts['scheme'] ?? 'https');
$__host = (string)($__parts['host'] ?? 'upward.invalid');
$__path = (string)(parse_url((string)($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?: '/');
$__url = $__base !== '' ? $__base.$__path : 'https://upward.invalid'.$__path;
$__desc = isset($PDESC) ? $PDESC : 'Upward makes six focused supplements, one outcome each, to one standard in every country.';
?>
<meta name="description" content="<?= esc($__desc) ?>">
<link rel="icon" href="/favicon.svg" type="image/svg+xml">
<link rel="canonical" href="<?= esc(strtok($__url,'?')) ?>">
<meta name="robots" content="index,follow">
<meta property="og:type" content="website"><meta property="og:site_name" content="Upward"><meta property="og:title" content="<?= esc($PTITLE ? $PTITLE.' · Upward' : 'Upward — Feel the Lift') ?>"><meta property="og:description" content="<?= esc($__desc) ?>"><meta property="og:url" content="<?= esc($__url) ?>"><meta property="og:image" content="<?= esc($__scheme.'://'.$__host.'/m/assets/challenge-accountability-hero.webp') ?>">
<meta name="twitter:card" content="summary_large_image">
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Fraunces:ital,opsz,wght@0,9..144,400;0,9..144,500;0,9..144,600;1,9..144,500&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/m/inc/theme.css?v=<?= @filemtime(__DIR__.'/theme.css') ?>">
<link rel="stylesheet" href="/m/inc/storefront-v2.css?v=<?= @filemtime(__DIR__.'/storefront-v2.css') ?>">
<link rel="stylesheet" href="/m/inc/storefront-v3.css?v=<?= @filemtime(__DIR__.'/storefront-v3.css') ?>">
<?php if (!empty($EXTRA_CSS)): ?><link rel="stylesheet" href="<?= esc($EXTRA_CSS) ?>"><?php endif; ?>
<script defer src="/m/inc/events.js?v=1"></script>
<script type="application/ld+json">{"@context":"https://schema.org","@type":"Organization","name":<?= json_encode($__legalName, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?>,"alternateName":"Upward","url":"<?= esc($__scheme.'://'.$__host.'/') ?>","logo":"<?= esc($__scheme.'://'.$__host.'/favicon.svg') ?>","slogan":"Feel the Lift"}</script>
<?php @include __DIR__.'/analytics.php'; /* GA4 + Meta Pixel (gated on consent + env) */ ?>
</head>
<body>
<?php @include_once __DIR__.'/offers.php'; $__promo = function_exists('active_promo') ? active_promo() : null; ?>
<?php if ($__promo && storefront_enabled()): ?>
<div class="promo">&#10024; <?= esc($__promo['label']) ?> &nbsp;&#8226;&nbsp; USE CODE <b><?= esc(strtoupper($__promo['code'])) ?></b> AT CHECKOUT</div>
<?php else: ?>
<div class="promo">SUPPLEMENTS FOR REAL LIFE &nbsp;&#8226;&nbsp; SHOP BY GOAL &nbsp;&#8226;&nbsp; FREE CHALLENGE OPTIONAL</div>
<?php endif; ?>
<?php @include_once __DIR__.'/partners.php'; $__amb = function_exists('partner_friend_discount_percent') ? partner_friend_discount_percent() : 0;
if (storefront_enabled() && !empty($_SESSION['mref']) && $__amb > 0 && partner_profile_for_candidate($_SESSION['mref'])): ?>
<div class="promo" style="background:var(--forest);color:#fff">&#127873; A friend sent you &mdash; your <b><?= $__amb ?>% welcome discount</b> applies automatically at checkout.</div>
<?php endif; ?>
<header>
  <div class="wrap bar">
    <a href="/m/index.php" class="logo">
      <svg class="sunburst" viewBox="0 0 40 40" aria-hidden="true">
        <g stroke="currentColor" stroke-width="1.5" stroke-linecap="round">
          <line x1="20" y1="3.5" x2="20" y2="9"/><line x1="20" y1="3.5" x2="20" y2="9" transform="rotate(30 20 20)"/>
          <line x1="20" y1="3.5" x2="20" y2="9" transform="rotate(60 20 20)"/><line x1="20" y1="3.5" x2="20" y2="9" transform="rotate(90 20 20)"/>
          <line x1="20" y1="3.5" x2="20" y2="9" transform="rotate(120 20 20)"/><line x1="20" y1="3.5" x2="20" y2="9" transform="rotate(150 20 20)"/>
          <line x1="20" y1="3.5" x2="20" y2="9" transform="rotate(180 20 20)"/><line x1="20" y1="3.5" x2="20" y2="9" transform="rotate(210 20 20)"/>
          <line x1="20" y1="3.5" x2="20" y2="9" transform="rotate(240 20 20)"/><line x1="20" y1="3.5" x2="20" y2="9" transform="rotate(270 20 20)"/>
          <line x1="20" y1="3.5" x2="20" y2="9" transform="rotate(300 20 20)"/><line x1="20" y1="3.5" x2="20" y2="9" transform="rotate(330 20 20)"/>
        </g>
        <circle cx="20" cy="20" r="5.4" fill="currentColor"/>
      </svg>
      <span class="wordmark">UPWARD<small>FEEL THE LIFT</small></span>
    </a>
    <nav class="nav">
      <a href="/m/shop.php" class="<?= $ACTIVE==='shop'?'on':'' ?>">Shop All</a>
      <a href="/m/index.php#bestsellers">The Line</a>
      <a href="/m/index.php#goals">Shop by Goal</a>
      <a href="/m/bundles.php" class="<?= $ACTIVE==='bundles'?'on':'' ?>">Packs</a>
      <a href="/m/challenges.php" class="<?= $ACTIVE==='challenges'?'on':'' ?>">Challenge</a>
      <a href="/m/story.php" class="<?= $ACTIVE==='story'?'on':'' ?>">Our Story</a>
    </nav>
    <div class="hicons">
      <a href="/m/shop.php" title="Search"><svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2"><circle cx="9" cy="9" r="6"/><path d="M20 20l-5-5"/></svg></a>
      <?php if (storefront_enabled() || function_exists('challenges_enabled')): ?>
        <a href="<?= $businessPerson?'/m/distributor.php':($ACTIVE==='business'?'/m/business-login.php':($cu ? (storefront_enabled()?'/m/account.php':'/m/challenge.php') : (storefront_enabled()?'/m/login.php':'/m/challenge-access.php'))) ?>" title="<?= ($cu||$businessPerson) ? 'My account' : 'Sign in' ?>"><svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2"><circle cx="10" cy="6" r="4"/><path d="M3 19c0-4 3.5-6 7-6s7 2 7 6"/></svg></a>
      <?php endif; ?>
      <?php if (storefront_enabled()): ?>
        <a href="/m/cart.php" class="cart" title="Cart"><svg width="22" height="22" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 4h2l2 12h10l2-8H6"/><circle cx="9" cy="20" r="1.3"/><circle cx="17" cy="20" r="1.3"/></svg><b id="cartCount"><?= (int)$cartCount ?></b></a>
      <?php endif; ?>
      <button class="hamb" type="button" aria-label="Open navigation" aria-expanded="false"><svg width="26" height="26" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 7h18M4 13h18M4 19h18"/></svg></button>
    </div>
  </div>
  <div class="subbar"><div class="wrap">
    <span><a href="/m/index.php#bestsellers">PressBalance &middot; GlucoseMax &middot; CardioFlow &middot; CellifeIQ &middot; UroBalance &middot; PrimeMax</a></span>
    <?php $__countries = countries_all(true); $__shopCountry = country_current();
    if (count($__countries) > 1): /* Shopper's country: prices and the bag show in its currency. */ ?>
      <form class="country-pick" method="get" action="<?= esc($__path) ?>" style="display:inline-flex;align-items:center;gap:.35rem;margin:0">
        <?php foreach ($_GET as $__k => $__v) { if (!is_string($__k) || !is_string($__v) || in_array($__k, ['shop_country','ref'], true)) continue; ?><input type="hidden" name="<?= esc($__k) ?>" value="<?= esc($__v) ?>"><?php } ?>
        <label for="shopCountry" style="font-size:.78rem">Prices in</label>
        <select id="shopCountry" name="shop_country" onchange="this.form.submit()" style="font:inherit;font-size:.78rem;padding:.1rem .3rem;border-radius:6px">
          <?php foreach ($__countries as $__c): ?><option value="<?= esc($__c['country_code']) ?>"<?= $__c['country_code'] === $__shopCountry['country_code'] ? ' selected' : '' ?>><?= esc($__c['name'].' ('.$__c['currency'].')') ?></option><?php endforeach; ?>
        </select>
        <noscript><button type="submit" style="font-size:.75rem">Go</button></noscript>
      </form>
    <?php endif; ?>
    <?php if (pricing_partner_person()): ?><span class="subbar-note" style="font-size:.78rem">Brand Partner prices shown</span><?php endif; ?>
    <?php if ($businessPerson): ?>
      <span>Business Center &nbsp;&#183;&nbsp; <a href="/m/distributor.php"><?= esc($businessPerson['legacy_distributor_id']) ?></a> &nbsp;|&nbsp; <a href="/m/logout.php">Sign out</a></span>
    <?php elseif ($cu): ?>
      <span>Hi, <?= esc($cu['first_name'] ?: $cu['username']) ?> &nbsp;&#183;&nbsp; <a href="<?= storefront_enabled()?'/m/account.php':'/m/challenge.php' ?>">My account</a> &nbsp;|&nbsp; <a href="/m/logout.php">Sign out</a></span>
    <?php elseif (function_exists('challenges_enabled') && challenges_enabled()): ?>
      <span><a href="/m/challenge-preview.php">Free accountability challenge available &rarr;</a></span>
    <?php elseif (storefront_enabled()): ?>
      <span><a href="/m/login.php">Sign in</a> &nbsp;|&nbsp; <a href="/m/register.php">Create account</a></span>
    <?php else: ?>
      <span><a href="/m/index.php#bestsellers">Explore the Upward range &rarr;</a></span>
    <?php endif; ?>
  </div></div>
</header>
<?php if (($ACTIVE ?? '') === 'home' && function_exists('content_site_banner_html')) echo content_site_banner_html(); ?>
