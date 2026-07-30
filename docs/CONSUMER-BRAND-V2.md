# Upward product-first consumer brand system V3

Decision date: 2026-07-29  
Status: approved for implementation

## Brand hierarchy

Upward is a full supplement brand. The public experience leads with the product
collection, not a challenge and not a single weight-loss outcome.

The homepage promise is:

> Daily wellness, made easier to choose.

The merchandise system covers multiple customer starting points:

- daily foundations;
- energy and hydration;
- focus;
- joints and mobility;
- weight and habit routines.

Capsules, gummies, powders, and targeted bundles are visible as product formats.
Weight management is one category within the brand, not the brand identity.

## Homepage journey

1. Meet the Upward supplement collection in a product-led hero.
2. Choose a fast path: bestsellers, wellness goal, format, or optional
   accountability.
3. Browse real Upward product and bundle photography.
4. Filter products by goal without reloading the page.
5. Compare formats and understand how to build a routine.
6. Add an approved live product directly to the bag in one click.
7. Review label, availability, price, and terms before checkout.
8. Discover the free challenge later as an optional engagement program.

This borrows useful ecommerce patterns found in leading supplement
storefronts—dense product merchandising, collection tiles, editorial campaigns,
and low-friction shopping—without copying competitor creative, claims, proof, or
customer counts.

## Challenge role

The 30-Day Weight & Habit Reset remains a valuable product-adjacent program for
members and non-members. It supports acquisition, accountability, retention,
community, customer insight, and repeat routine formation. It does not replace
the supplement brand and it never requires a product purchase.

## Product and proof policy

The public templates use real Upward bundle photography. Upward does not import
competitor reviews, awards, customer counts, stockists, testimonials, studies,
or claims. Public proof comes only from approved Upward records.

Product copy is intentionally descriptive. Current labels, directions,
ingredients, warnings, substantiated claims, price, inventory, fulfillment, and
purchase terms remain part of the buying decision.

## Commerce boundary

The presentation is live independently from financial activation. A product
receives a price and direct **Add to bag** action only when:

- the storefront gate is active;
- its ID is in `PUBLIC_PRODUCT_IDS`;
- its database record is active and priced.

Checkout still requires its independent shipping, fulfillment, pricing, and
payment approvals. The homepage and shop show an honest collection preview when
those controls are closed.

The authoritative controls remain:

- `STOREFRONT_ENABLED`
- `PUBLIC_PRODUCT_IDS`
- `CHECKOUT_ENABLED`
- `SUBSCRIPTIONS_ENABLED`
- `COMMISSIONS_ENABLED`
- `PARTNER_PROGRAM_ENABLED`
- `PAYOUTS_ENABLED`

Challenge participation creates no order, commission, or partner-ledger event.

## Verification

`tests/brand_v2_test.php` now verifies the V3 product-first hierarchy, six real
Upward product routines, product formats and wellness goals, direct add-to-bag
path, optional challenge position, responsive UI, retained commerce gates, and
absence of competitor or fabricated proof.

The production-image smoke test verifies the rendered product-first homepage
and the challenge walkthrough using the exact image built for deployment.
