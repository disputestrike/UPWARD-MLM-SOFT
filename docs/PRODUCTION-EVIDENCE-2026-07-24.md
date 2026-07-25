# Production evidence — 2026-07-24

This record distinguishes observed production evidence from planned work.

## Release 10: lifecycle CRM and approved-partner foundation

| Item | Evidence |
|---|---|
| Pull request | `#10` — merged |
| Merge commit | `d8fef4fea8e53bd48f6f607f7f96c6e3af80a5c7` |
| GitHub Actions | run `30135189475`; lint/unit and production-image jobs passed |
| Railway deployment | `c36e0ad8-cb8d-46c9-b649-32f2605cbdd7` — SUCCESS |
| Runtime | root `Dockerfile`, PHP 8.4/Apache |
| Pre-deploy | `php /opt/upward/bin/migrate.php` |
| Health check | `/health.php`; passed on first check |
| Running instance | `9598bc51-f533-4ec1-9820-f2c8f3318535` |

The pre-deploy log recorded migrations 004 and 005 as applied and ended with
`MIGRATIONS OK`. A read-only production query confirmed migrations 001–005 and
the CRM, lifecycle, provider-event, partner-profile, partner-terms, and
attribution tables. Their initial row counts were zero.

## Live HTTP proof

Canonical origin:
`https://upward-mlm-soft-production.up.railway.app`

| Route | Observed status | Expected result |
|---|---:|---|
| `/` | 200 | full brand homepage |
| `/health.php` | 200 | healthy JSON |
| `/m/shop.php` | 200 | browseable storefront |
| `/m/collection.php` | 302 | canonical redirect to shop |
| `/m/story.php` | 200 | brand story |
| `/m/resend-webhook.php` via GET | 405 | POST-only webhook |
| `/unsubscribe.php?token=invalid` | 400 | invalid token rejected |
| `/m/revive.php` | 404 | removed recovery surface |
| `/m/setup-db.php` | 404 | no web database setup |
| `/cmsadmin/export-databse.php` | 404 | legacy export excluded |
| `/m/add.php?id=31` | 503 | commerce gate closed |
| `/m/checkout.php` | 503 | checkout gate closed |

The live homepage title was `Daily Wellness, Made Clear · Upward Biotechnology
International`; its H1 was `A clearer way to feel your best.` The page contained
no pilot/founding/not-for-sale positioning and no Apache forbidden response.

## Browser proof

Desktop (1440 px) and mobile (390 px) Playwright runs both returned HTTP 200,
reported zero console errors, and had `scrollWidth === clientWidth` (no
horizontal overflow).

Local evidence artifacts:

- `output/playwright/release-10-live-desktop.png`
- `output/playwright/release-10-live-mobile.png`

The `output/` directory is intentionally ignored by Git because screenshots
are run artifacts, not production source.

## Release state

The full public brand is live. Commerce, subscriptions, promotions, impact,
commissions, partner acquisition, payouts, concierge, lifecycle scans,
external email, and broadcasts remain disabled. No product, price, message,
partner rate, commission, or payout was activated by this release.

## Release 11: Plan A launch operating system and partner ledger

| Item | Evidence |
|---|---|
| Pull request | `#11` — merged |
| Source commit | `07fc79b7e2bab54c1b5445e01fd47ead7047ea96` |
| Merge commit | `b3b085a48a68620b853efb8e57b0d4cafd3953c1` |
| GitHub Actions | run `30136908450`; lint/unit and production-image jobs passed |
| Railway deployment | `14886cbb-5b64-4416-85c5-eade112196d8` — SUCCESS |
| Runtime | root `Dockerfile`, PHP 8.4/Apache |
| Pre-deploy | `php /opt/upward/bin/migrate.php` |
| Health check | `/health.php`; HTTP 200 |
| Image digest | `sha256:fc41fc70ff84bfe53665704c1dc2f61758c43167f512838ed49c57cbf59000e1` |

The deployment metadata identified the exact merge commit, Dockerfile builder,
health-check path, and pre-deploy command. The pre-deploy log skipped migrations
001–005, applied migration 006, and ended with `MIGRATIONS OK`. The replacement
container then returned HTTP 200 to Railway's health check.

CI linted 89 PHP files and passed unit, security-invariant, admin-access,
reconciliation, lifecycle/partner, MySQL migration-replay, and production-image
checks. The integration suite proved application-without-entitlement, named
approval, idempotent earn/reversal events, atomic payout reserve, two-person
payout completion with provider evidence, and immutable-liability
reconciliation.

### Release 11 production database proof

A read-only query from the deployed container confirmed:

- schema migrations `20260724_001` through `20260724_006`;
- the immutable `m_partner_ledger` and atomic `m_partner_balances` projection;
- zero rows in partner ledger, balance, profile, terms, attribution, commission,
  and payout tables;
- zero rows in CRM contact, lifecycle enrollment/event, email queue, and email
  provider-event tables.

All activation flags remained off: storefront catalog, checkout, subscriptions,
commissions, payouts, concierge, lifecycle scans, promotions, email sends,
broadcasts, partner applications, partner program, and impact program. The
production catalog allowlist, PayPal credentials, Resend credentials, and
pricing, fulfillment, partner, and payout approval references remained absent.
The public brand does not depend on those revenue and messaging gates.

### Release 11 live and browser proof

The same route matrix above was re-run after deployment with the same expected
results: homepage, health, shop, and story returned 200; collection redirected
to shop; removed legacy surfaces returned 404; and add-to-cart and checkout
remained fail-closed with 503.

The live title remained `Daily Wellness, Made Clear · Upward Biotechnology
International`; the page contained no pilot/founding/not-for-sale or Apache
Forbidden text. Fresh Playwright runs produced:

| Viewport | Document width | Console | Pilot/Forbidden | Result |
|---|---:|---|---|---|
| Desktop 1440 px | 1440 px | 0 errors, 0 warnings | absent | PASS |
| Mobile 393 px | 393 px | 0 errors, 0 warnings | absent | PASS |

Local visual evidence artifacts:

- `output/playwright/release-11-live-desktop.png`
- `output/playwright/release-11-live-mobile.png`

Visual inspection confirmed the complete branded homepage, responsive
navigation, collection imagery, standards section, story, legal disclaimer,
footer, and consent banner on both layouts.
