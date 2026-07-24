# UPWARD — Feature/Function Crosswalk & Verification (North Star)
> **SUPERSEDED 2026-07-24.** This predates the containment rebuild. Current
> release truth is [`docs/CURRENT-SYSTEM.md`](docs/CURRENT-SYSTEM.md).


**Discipline:** every feature is engineered, located, specified, and **verified**. The operating loop is **Monitor → Correct → Measure → Adjust**. No feature is "done" because a page renders — it is done when it passes the gates below and has an owner of any blocked decision. New work gets a row here and must re-pass the gates.

**Status legend:** ✅ done & verified · 🟡 built, needs a key/decision/data to fully activate · 🟥 planned (not built yet)
**Last gate run:** Gate 1 (32 files lint) PASS · Gate 2 (19 routes) PASS · Gate 3 (chaos, 11 cases) PASS · 0×HTTP 500.

---

## A. Discovery & brand
| Feature | Where (file / route) | Intended behavior | Status | Verified by |
|---|---|---|---|---|
| Brand system (sunrise palette, sunburst, "Feel the Lift") | `m/inc/theme.css`, `m/inc/header.php` | Match real packaging across all pages | ✅ | served CSS `--forest:#c0392b`; logo render |
| Home: real-photo rotating hero + choreographed load | `m/index.php` | Rotates Thrive/ACV real photos; staggered reveal | ✅ | grep hero photos; 200 |
| "Shop by line" band (Capsules/Gummies/Skincare/SHYSH) | `m/index.php` | 4 line tiles → collection pages, per-line accent | ✅ | links present; 200 |
| Header nav = lines + Upward Revive (clickable) | `m/inc/header.php` | Categories in header, all resolve | ✅ | Gate 2 routes 200 |
| Footer matches lines + Revive | `m/inc/footer.php` | No dead links | ✅ | grep line links |
| Line collection pages (full-bleed, Goli-style) | `m/collection.php?line=` | Per-line hero band, products, benefits, Revive band; soon→capture | ✅ | Gate 2 (4 lines 200) |
| Shop-all catalog + filters | `m/shop.php` | All products, goal filters, real-photo cards | ✅ | 200 |

## B. Product & merchandising
| Feature | Where | Intended behavior | Status | Verified by |
|---|---|---|---|---|
| Product detail (real photo, Sub&Save, sticky cart, benefit + review bands) | `m/product.php` | Conversion page w/ depth | ✅ | 200; bands present |
| Real lifestyle photos as placeholders everywhere | `m/inc/lib.php` `pphoto()`, `m/img.php` | Every card uses thrive/acv; proxy fixes mangled extensions | ✅ | proxy 200 image/jpeg; traversal 403 |
| Bundles | `m/bundles.php` | Bundle grid | ✅ | 200 |
| Per-product images, multi-angle gallery, supplement facts, FAQ, who-it's-for | product modules | Full PDP module set | 🟥 | — (needs assets/content) |
| Quiz / product finder | `m/quiz.php` (planned) | Recommend product/bundle, capture email | 🟥 | — |

## C. Cart → Checkout → Payment
| Feature | Where | Intended behavior | Status | Verified by |
|---|---|---|---|---|
| Cart: session, discount codes, free-ship bar, per-item Sub&Save | `m/cart.php`, `m/add.php` | Live recompute | ✅ | $79.90→$78.86 etc. |
| Checkout: contact + shipping + order summary | `m/checkout.php` | Collect details, summarize | ✅ | renders; empty→302 |
| Order persistence + first-party data | `m/inc/orders.php` (`m_orders`,`m_order_items`,`create_order`,`cart_compute`) | Save order + items | ✅ | order `UP-…` saved w/ items |
| Order confirmation email | `m/inc/orders.php` `queue_order_confirmation` | Branded receipt via Resend | ✅ | queued in `m_email_queue` |
| Thank-you page + purchase event + referral + cross-sell | `m/thankyou.php` | Confirm + upsell + GA4/Meta purchase | ✅ | 200; event fires |
| **PayPal Smart Buttons (PRIMARY)** | `m/inc/pay.php`, `m/paypal.php`, `m/checkout.php` | SDK buttons → create/capture → order+email; card-no-account | 🟡 | lint pass; no-creds→JSON error. **Activates with `PAYPAL_CLIENT_ID`+`PAYPAL_SECRET`** |
| Reserve-order fallback (testable now) | `m/checkout.php` POST | Creates reserved order + confirmation w/o payment | ✅ | full loop verified |
| **Stripe (RESERVE, future)** | `m/inc/pay.php` (kept, inactive) | Parked for future provider switch | 🟡 | present, not deleted |
| Cart/post-purchase upsells, quantity breaks | planned | AOV engine | 🟥 | — |

## D. Accounts, retention, data
| Feature | Where | Intended behavior | Status | Verified by |
|---|---|---|---|---|
| Login/Register/Logout/Account | `m/login.php` `register.php` `logout.php` `account.php` `m/inc/auth.php` | bcrypt + prepared stmts + legacy plaintext upgrade | ✅ | auth test suite; SQLi→safe |
| Password reset | `m/forgot.php` `m/reset.php` | Tokenized, single-use, 1h | ✅ | 200; flow built |
| Email lifecycle engine (welcome, abandoned-cart, replenishment, win-back, reset, order) | `m/inc/mailer.php`, `m/cron.php` | Queue + cron worker; Resend; holds w/o key | 🟡 | queue/dedupe/cron verified. **Sends with `RESEND_API_KEY`** |
| Lead capture + squeeze + popup | `m/lead.php` `m/free.php` `m/inc/footer.php` | Capture→list→welcome | ✅ | capture verified |
| Subscription management (skip/pause/cancel) in account | planned | Self-serve subs | 🟥 | — |
| Analytics (GA4 + Meta Pixel + events) | `m/inc/analytics.php` `upwTrack` | Page/AddToCart/Purchase events | 🟡 | scaffold live. **Needs IDs; CAPI server-side 🟥** |

## E. Purpose, security, infra
| Feature | Where | Intended behavior | Status | Verified by |
|---|---|---|---|---|
| Upward Revive (give-back) page + bands | `m/revive.php`, home/collection bands | Meal + tree per order; movement | ✅ | 200 |
| Security: upload exec block, admin bcrypt, prod error config | repo docker/.htaccess, cmsadmin | Hardened | ✅ | prior tasks #1–3 |
| Image proxy path-safety | `m/img.php` | basename(), no traversal | ✅ | traversal→403 |
| No-store cache + auto-versioned CSS | `m/inc/lib.php`, header | Never serve stale | ✅ | Cache-Control header |
| Root → /m/ front door | `index.php` | Redirect to store | ✅ | / → 302 |
| Railway deploy (Dockerfile, cron, env) | `Dockerfile`, `railway.json`, `DEPLOY-RAILWAY.md` | Always-on hosting | 🟡 | config valid. **Needs account+domain** |

## F. Distribution & Creator engines (architect now, build later)
| Feature | Status |
|---|---|
| Omnichannel content ops, atomization, scheduling (Blotato-style), human approval | 🟥 |
| Creator CRM, briefs, compliance gate, TikTok Shop Path A/B, organic→paid | 🟥 |
| Claims registry + human approval gate (gates all marketing copy) | 🟥 (highest-priority pending) |
| Revenue dashboard (CVR, AOV, sub adoption, LTV, contribution margin) | 🟥 |
| Campaign landing-page templates (angle-matched) | 🟥 |

---

## Prerelease gate results (this run)
- **Gate 1 — Syntax:** 32/32 PHP files lint-clean ✅
- **Gate 2 — Click-through:** 19 routes, all 200/302 as designed ✅
- **Gate 3 — Chaos:** nonexistent/non-numeric IDs → 200; bad line → 302; **path traversal → 403**; bogus order → 200; negative/huge qty → 302; invalid email → JSON error; PayPal no-creds → JSON error; **SQLi login → blocked, no 500**. Zero crashes ✅

## Blocked decisions (must be resolved before "launch-complete") — full register in `UPWARD-REVENUE-SYSTEM.md`
PayPal client-id + secret · Resend key + domain · pricing + COGS per SKU · GA4/Meta IDs + CAPI token · claims approver · shipping/returns policy · per-SKU replenishment timing.

**This file is the contract.** Anything we build gets a row, a location, a behavior, a status, and a gate result — Monitor, Correct, Measure, Adjust.
