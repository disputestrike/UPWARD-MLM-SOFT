# UPWARD — Gap Analysis & Variance Report (honest, Six Sigma / DMAIC)
> **SUPERSEDED 2026-07-24.** Current gaps and external blockers are maintained
> in [`docs/CURRENT-SYSTEM.md`](docs/CURRENT-SYSTEM.md).


> Define → Measure → Analyze → Improve → Control. "Done" is redefined: a feature is done only when a **customer can complete the action end-to-end** (real payment, real email delivered, verified by sight) — NOT when the server returns HTTP 200.

## 0. The meta-defect (root cause of the whole frustration)
**Defect:** I repeatedly reported features as "verified/working" based on server responses (200 + DB writes) instead of a customer completing the action.
**Root cause:** acceptance criteria were technical (renders) not commercial (transacts). No customer-seat test; no visual confirmation (my screenshot tooling failed all session).
**Corrective action:** every line below is graded by *commercial* completion, and flagged ✅ verified / 🟡 built-but-inactive / 🟥 not built / ❓ unverified-by-sight.

## 1. Conformance scorecard (vs. the finalized 3-engine directive)
| Area | Conformance | Note |
|---|---|---|
| Commerce — storefront/UI/cart/checkout *render* | ~85% ✅ | gates pass server-side |
| Commerce — **money actually moves** | **0% 🟥** | no payment processor connected → **no one can buy** |
| Commerce — **email actually sends** | **0% 🟡** | engine built; queues only; **0 emails ever delivered** (no Resend key) |
| Commerce — analytics actually tracks | 0% 🟡 | scaffold only; no IDs; CAPI not built |
| Commerce — operator/admin CMS (modular, no-dev edits) | ~5% 🟥 | content is hard-coded in PHP — **direct miss of the directive's #2 requirement** |
| Commerce — AOV engine (upsell/cross-sell/qty breaks) | ~15% 🟥 | only "related products"; no real offers |
| Commerce — subscription *billing/management* | ~10% 🟥 | UI toggle + flag only; **no recurring charge, no skip/pause/cancel** |
| Distribution Engine (content ops/scheduling/omnichannel) | **0% 🟥** | not started |
| Creator Engine (creator CRM/TikTok Shop/affiliate) | **0% 🟥** | not started |
| Visual quality ("premium" look) | ❓ unverified | **I have never once seen the rendered page** |
| **Overall vs finalized directive** | **~30%** | the 30% built is the foundation; the revenue-producing + operating layers are largely absent |

## 2. Crosswalk variance — what we AGREED vs ACTUAL
| # | Agreed (plan) | Actual status | Gap | Corrective action / unblock |
|---|---|---|---|---|
| 1 | Preserve + clean + Docker-run + private GitHub | ✅ done | — | — |
| 2 | Security hardening (uploads, admin bcrypt, errors) | ✅ done | member/franchise pwds still plaintext | hash those tables (task #7) |
| 3 | Premium multi-page storefront, real brand | ✅ renders ❓ look unseen | never visually confirmed | **get eyes on it** (your screenshot / fix preview) |
| 4 | Real product photography used | ✅ (2 lifestyle photos as placeholders) | only 2 images; Skincare/SHYSH none | you supply per-SKU + skincare/SHYSH photos |
| 5 | Real catalog (new SKUs, not legacy MLM) | 🟥 | still 33 legacy products; new SKUs never created | create real SKUs + prices + COGS |
| 6 | Cart, discounts, free-ship, Subscribe&Save | ✅ math verified | not a real recurring sub | needs payment + billing schedule |
| 7 | **Checkout that takes money** | 🟥 renders, can't charge | **no PayPal/Stripe connected** | **PayPal sandbox keys → I prove a real purchase** |
| 8 | Order capture + first-party data | ✅ server-side | unproven from customer seat | acceptance test w/ real payment |
| 9 | **Email lifecycle (welcome/abandoned/order/replenish/winback)** | 🟡 queues, 0 sent | **no delivery** | **Resend key + domain → flush + prove** |
| 10 | Accounts (login/register/reset, bcrypt) | ✅ verified | order history not wired into account UI | wire orders → account |
| 11 | Analytics (GA4 + Meta + events) | 🟡 scaffold | no IDs; **no CAPI/server-side** | IDs + build CAPI + de-dup |
| 12 | Categories in header + line pages | ✅ done | — | — |
| 13 | Upward Revive (give-back) | ✅ page built | impact data is placeholder copy | confirm real giving partners |
| 14 | PayPal primary, Stripe reserve | 🟡 built, inactive | untested (no creds) | sandbox keys |
| 15 | Admin/CMS to edit content/offers/claims | 🟥 | everything hard-coded | build admin layer (large) |
| 16 | Quiz / product finder | 🟥 | not built | build (needs catalog) |
| 17 | Angle-matched landing-page templates | 🟥 | not built | build template system |
| 18 | Revenue dashboard (CVR/AOV/LTV/**contribution margin**) | 🟥 | not built | build (needs pricing/COGS + analytics) |
| 19 | Claims registry + human approval gate | 🟥 | **not built — compliance exposure** | build before any aggressive copy |
| 20 | Distribution Engine | 🟥 | not built | scope after Commerce launch-complete |
| 21 | Creator Engine / TikTok Shop | 🟥 | not built | needs TikTok Shop approval (supplements = invite-only) |
| 22 | Go-live (Railway, domain) | 🟡 prepped | **never deployed** | your Railway acct + domain |
| 23 | Mobile experience | ❓ responsive CSS, unverified | no real-device test | mobile acceptance pass |

## 3. Six Sigma defect register (severity-ranked)
| Defect | Sev | Root cause | Corrective action |
|---|---|---|---|
| D1 — Cannot complete a purchase | Critical | no payment processor | PayPal sandbox → live test purchase, then production keys |
| D2 — Zero emails delivered | Critical | no Resend key/domain | connect Resend, flush queue, confirm delivery |
| D3 — Not operator-editable (no CMS) | High | built as coded pages, not modules | introduce an admin/content layer |
| D4 — No real catalog/pricing/COGS | High | business data never supplied | you provide SKUs/prices/COGS; I model offers |
| D5 — No measurement (analytics/CAPI) | High | no IDs; CAPI unbuilt | IDs + server-side events + de-dup |
| D6 — No claims-control (compliance) | High | gate not built | claims registry + approval before publish |
| D7 — Visual never verified | High | screenshot tooling failed all session | your screenshot, or repair preview path |
| D8 — Subscriptions are UI-only | Medium | no billing engine | PayPal Subscriptions + mgmt UI |
| D9 — AOV engine thin | Medium | upsell/qty-break not built | build offer engine |
| D10 — Distribution + Creator = 0% | Medium (later phase) | correctly deferred | scope post-launch |

## 4. What we did NOT achieve (plainly)
- A customer **cannot buy** (no payment). 
- **No email has ever been sent.** 
- **Nothing is measured** (no live analytics/CAPI). 
- The site is **not operator-editable** (no CMS) — a core directive requirement. 
- There is **no real product catalog/pricing/margins** — offers are placeholders. 
- **No claims-compliance gate.** 
- **Distribution + Creator engines: not started.** 
- **Never deployed** (local only). 
- **The look has never been visually verified** by me.

## 5. Corrective Action Plan (Improve/Control) — prioritized
1. **Unblock revenue (needs you):** PayPal sandbox keys → prove a real purchase end-to-end; Resend key+domain → prove email delivery; GA4/Meta IDs → prove tracking. *(These three convert D1/D2/D5 from claimed → proven.)*
2. **Unblock economics (needs you):** real SKU list + retail price + COGS → real catalog, margin-aware offers, dashboard.
3. **Compliance gate (I build now):** claims registry + human approval before any copy ships.
4. **Operator layer (I build):** admin CMS so offers/copy/claims are editable without code.
5. **Visual control (needs you, 30 sec):** one screenshot or incognito confirmation so "premium" is verified, not assumed.
6. **Then:** AOV offers, subscription billing+mgmt, PDP depth, dashboard, landing templates → deploy to Railway → architect Distribution + Creator.

**Control plan:** this file + `UPWARD-CROSSWALK.md` are re-run every change; "done" requires a customer-seat acceptance test, not a 200.
