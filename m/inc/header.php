<?php require_once __DIR__.'/auth.php';   /* pulls lib.php (db/esc/product helpers) + auth (current_user, csrf) */
@include_once __DIR__.'/challenges.php';
/*
 * Public brand and catalog pages stay available even while transactional
 * commerce is paused. Mutation routes such as add-to-cart and checkout keep
 * their own storefront/payment guards.
 */
$cu = current_user();
$cartCount = array_sum(array_map('intval', $_SESSION['mcart'] ?? []));
$ACTIVE = $ACTIVE ?? '';
$PTITLE = $PTITLE ?? '';
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= $PTITLE ? esc($PTITLE).' · ' : '' ?>Upward Biotechnology International</title>
<?php
$__base = rtrim(trim((string)(getenv('APP_URL') ?: '')), '/');
if ($__base === '' && !app_is_production()) $__base = 'http://localhost:8080';
$__parts = $__base === '' ? [] : (@parse_url($__base) ?: []);
$__scheme = (string)($__parts['scheme'] ?? 'https');
$__host = (string)($__parts['host'] ?? 'upward.invalid');
$__path = (string)(parse_url((string)($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?: '/');
$__url = $__base !== '' ? $__base.$__path : 'https://upward.invalid'.$__path;
$__desc = isset($PDESC) ? $PDESC : 'Straightforward daily wellness routines with clear ingredients, practical guidance, and customer support.';
?>
<meta name="description" content="<?= esc($__desc) ?>">
<link rel="icon" href="/favicon.svg" type="image/svg+xml">
<link rel="canonical" href="<?= esc(strtok($__url,'?')) ?>">
<meta name="robots" content="index,follow">
<meta property="og:type" content="website"><meta property="og:site_name" content="Upward"><meta property="og:title" content="<?= esc($PTITLE ? $PTITLE.' · Upward' : 'Upward — Feel the Lift') ?>"><meta property="og:description" content="<?= esc($__desc) ?>"><meta property="og:url" content="<?= esc($__url) ?>"><meta property="og:image" content="<?= esc($__scheme.'://'.$__host.'/m/assets/thrive.jpg') ?>">
<meta name="twitter:card" content="summary_large_image">
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Fraunces:ital,opsz,wght@0,9..144,400;0,9..144,500;0,9..144,600;1,9..144,500&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/m/inc/theme.css?v=<?= @filemtime(__DIR__.'/theme.css') ?>">
<?php if (!empty($EXTRA_CSS)): ?><link rel="stylesheet" href="<?= esc($EXTRA_CSS) ?>"><?php endif; ?>
<script defer src="/m/inc/events.js?v=1"></script>
<script type="application/ld+json">{"@context":"https://schema.org","@type":"Organization","name":"Upward Biotechnology International","alternateName":"Upward","url":"<?= esc($__scheme.'://'.$__host.'/') ?>","logo":"<?= esc($__scheme.'://'.$__host.'/m/assets/thrive.jpg') ?>","slogan":"Feel the Lift"}</script>
<?php @include __DIR__.'/analytics.php'; /* GA4 + Meta Pixel (gated on consent + env) */ ?>
</head>
<body>
<?php @include_once __DIR__.'/offers.php'; $__promo = function_exists('active_promo') ? active_promo() : null; ?>
<?php if ($__promo && storefront_enabled()): ?>
<div class="promo">&#10024; <?= esc($__promo['label']) ?> &nbsp;&#8226;&nbsp; USE CODE <b><?= esc(strtoupper($__promo['code'])) ?></b> AT CHECKOUT</div>
<?php else: ?>
<div class="promo">CLEARER ROUTINES &nbsp;&#8226;&nbsp; PLAIN-LANGUAGE PRODUCT INFORMATION &nbsp;&#8226;&nbsp; NO SURPRISE RENEWALS</div>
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
      <a href="/m/collection.php?line=capsules" class="<?= $ACTIVE==='capsules'?'on':'' ?>">Capsules</a>
      <a href="/m/collection.php?line=gummies" class="<?= $ACTIVE==='gummies'?'on':'' ?>">Gummies</a>
      <a href="/m/collection.php?line=skincare" class="<?= $ACTIVE==='skincare'?'on':'' ?>">Skincare</a>
      <a href="/m/collection.php?line=shysh" class="<?= $ACTIVE==='shysh'?'on':'' ?>">SHYSH</a>
      <a href="/m/bundles.php" class="<?= $ACTIVE==='bundles'?'on':'' ?>">Bundles</a>
      <a href="/m/challenges.php" class="<?= $ACTIVE==='challenges'?'on':'' ?>">Challenges</a>
      <a href="/m/story.php" class="<?= $ACTIVE==='story'?'on':'' ?>">Our Story</a>
    </nav>
    <div class="hicons">
      <a href="/m/shop.php" title="Search"><svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2"><circle cx="9" cy="9" r="6"/><path d="M20 20l-5-5"/></svg></a>
      <?php if (storefront_enabled() || function_exists('challenges_enabled')): ?>
        <a href="<?= $cu ? (storefront_enabled()?'/m/account.php':'/m/challenge.php') : (storefront_enabled()?'/m/login.php':'/m/challenge-access.php') ?>" title="<?= $cu ? 'My account' : 'Sign in' ?>"><svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2"><circle cx="10" cy="6" r="4"/><path d="M3 19c0-4 3.5-6 7-6s7 2 7 6"/></svg></a>
      <?php endif; ?>
      <?php if (storefront_enabled()): ?>
        <a href="/m/cart.php" class="cart" title="Cart"><svg width="22" height="22" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 4h2l2 12h10l2-8H6"/><circle cx="9" cy="20" r="1.3"/><circle cx="17" cy="20" r="1.3"/></svg><b id="cartCount"><?= (int)$cartCount ?></b></a>
      <?php endif; ?>
      <button class="hamb"><svg width="26" height="26" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 7h18M4 13h18M4 19h18"/></svg></button>
    </div>
  </div>
  <div class="subbar"><div class="wrap">
    <?php if (storefront_enabled() && $cu): ?>
      <span>Hi, <?= esc($cu['first_name'] ?: $cu['username']) ?> &nbsp;&#183;&nbsp; <a href="/m/account.php">My Account</a> &nbsp;|&nbsp; <a href="/m/logout.php">Sign out</a></span>
    <?php elseif (storefront_enabled()): ?>
      <span><a href="/m/login.php">Sign In</a> &nbsp;|&nbsp; <a href="/m/register.php">Register</a></span>
    <?php elseif (function_exists('challenges_enabled') && challenges_enabled() && $cu): ?>
      <span>Hi, <?= esc($cu['first_name'] ?: $cu['username']) ?> &nbsp;&#183;&nbsp; <a href="/m/challenge.php">My Challenge</a> &nbsp;|&nbsp; <a href="/m/logout.php">Sign out</a></span>
    <?php elseif (function_exists('challenges_enabled') && challenges_enabled()): ?>
      <span><a href="/m/challenge-access.php">Free Challenge Pass</a> &nbsp;|&nbsp; <a href="/m/challenge-results.php">Results leaderboard</a></span>
    <?php else: ?>
      <span>Explore the complete Upward wellness collection</span>
    <?php endif; ?>
    <?php if (subscriptions_enabled()): ?><span><a href="/m/register.php">Subscription access<?= (subscription_discount_percent() ?? 0) > 0 ? ' · save <span class="amber">'.esc(number_format(subscription_discount_percent(), 0)).'%</span>' : '' ?> &rarr;</a></span><?php endif; ?>
  </div></div>
</header>
