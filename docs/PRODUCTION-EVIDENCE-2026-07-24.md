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

Release 11 adds the immutable partner ledger, atomic balance projection,
two-person payout completion, current operating specification, and read-only
admin readiness matrix. Its production evidence must be appended only after
its own CI, merge, migration, deployment, database, route, and browser checks
pass.
