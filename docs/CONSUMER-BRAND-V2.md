# Upward consumer brand system V2

Decision date: 2026-07-29  
Status: approved for implementation

## Positioning

Upward leads with a concrete experience instead of a broad supplement promise:

> Build better habits. Track real progress. Feel the lift.

The primary acquisition offer is the free **30-Day Weight & Habit Reset**.
Participation does not require a product purchase. The system combines meal
awareness, movement, private progress tracking, reflection, cohort community,
an accountability buddy, and optional moderated public results.

## Consumer journey

1. See the result area and 30-day structure on the homepage.
2. Preview every challenge screen without signing in.
3. Create a free Challenge Pass and enroll when enrollment gates are active.
4. Track food, water, movement, reflection, gratitude, and optional product
   routines.
5. Use cohort and buddy accountability.
6. Decide whether to submit an eligible result for moderation and public
   display.
7. Review optional approved products by goal.
8. Purchase only when catalog, pricing, inventory, fulfillment, checkout, and
   claims gates are independently active.

## Information architecture

Primary navigation is now outcome-led:

- 30-Day Reset
- Shop by Goal
- Products
- Results
- Our Story

Capsules and gummies remain available as secondary collection paths. Future
skincare and bodywear concepts no longer occupy the launch navigation.

## Proof policy

Upward does not import competitor reviews, customer counts, awards, studies,
stockists, testimonials, or claims. Public proof comes only from:

- approved catalog and claim records;
- real verified-purchaser reviews;
- opted-in, moderated, participant-reported challenge results;
- exact current program controls and disclosures.

An empty proof state remains visibly honest instead of being replaced with
illustrative transactions or fabricated counters.

## Commerce boundary

This presentation release does not bypass or activate financial capabilities.
The existing independent release controls remain authoritative:

- `STOREFRONT_ENABLED`
- `PUBLIC_PRODUCT_IDS`
- `CHECKOUT_ENABLED`
- `SUBSCRIPTIONS_ENABLED`
- `COMMISSIONS_ENABLED`
- `PARTNER_PROGRAM_ENABLED`
- `PAYOUTS_ENABLED`

Challenge participation creates no order, commission, or partner-ledger event.

## Verification

`tests/brand_v2_test.php` statically verifies the outcome-led homepage,
challenge/no-purchase messaging, goal-led navigation, removal of future lines
from primary navigation, product decision guidance, retained commerce gates,
responsive stylesheet, and absence of competitor/fabricated proof.

The production-image smoke test verifies the rendered public homepage and
challenge walkthrough on the same image built for deployment.
