<?php
declare(strict_types=1);

/*
 * Canonical public entry point.
 *
 * The complete modern brand experience lives in /m so every public route can
 * share one header, footer, catalog policy, and analytics-consent boundary.
 * Revenue actions remain independently gated by STOREFRONT_ENABLED and
 * CHECKOUT_ENABLED; publishing the site must never silently enable payments.
 */
require __DIR__.'/m/index.php';
