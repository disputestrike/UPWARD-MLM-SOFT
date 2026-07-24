# UPWARD — Forensic Build, Integration & Readiness Audit
> **HISTORICAL SNAPSHOT.** Retained for forensic context only. Current
> architecture and release state are in [`docs/README.md`](docs/README.md).

*Evidence-based. Inspected: 31 PHP files in `m/`, MySQL schema, runtime env, payment gate, e2e workflow. No values from memory; statuses per the strict definitions.*

## A. Executive Summary (blunt)
UPWARD is a **polished storefront with a working order-capture spine but no live revenue actions**. The front-end renders and the cart→order→email-queue→thank-you pipeline is proven *server-side*, but **nothing charges a card, sends an email, or records analytics**, because **no integration keys are set** (`paypal_ready=FALSE`, `stripe_ready=FALSE`, RESEND/GA4/META all UNSET). The operator/admin layer and the entire Distribution + Creator engines **do not exist as code**.

- **Overall completion: ~28%**
- **Launch-critical completion: ~40% built / ~12% PROVEN end-to-end**
- **Immediate-growth-layer: ~5%**
- **Scale-layer: 0%**
- Proven-working (end-to-end w/ evidence): **6** (storefront render, cart+discount math, auth+reset, order-capture pipeline [server-side], image proxy, abandoned-cart scan logic) — **none complete a paid sale**
- Built-but-not-proven / config-required: **3 majors** (PayPal, email delivery, analytics)
- UI-only / mocked: **5** (Subscribe&Save billing, star ratings "4.8", "1,204 reviews", verified-purchase badges, social-proof toasts)
- Broken/incomplete workflows: **5** (payment completion, email delivery, real subscriptions, analytics capture, order→account history)
- Configuration blockers: **5** (PayPal, Resend+domain, GA4/Meta+CAPI, APP_URL, Railway/domain)
- Unresolved business decisions: **~16**
- Compliance blockers: **1 systemic** (no claims registry/gate)
- External-platform approval blockers: **1** (TikTok Shop supplement eligibility — invite-only)

**Go/No-go:** Launch now? **No.** Paid ads? **No.** TikTok Shop? **No.** Creator recruitment? **No.** Subscription selling? **No.** Lifecycle email/SMS? **No (queues, never delivers).**

## B. Launch Recommendation: **DO NOT LAUNCH**
Reason: a customer cannot pay; no receipt/lifecycle email is delivered; no purchase is measured; and supplement claims have no compliance gate. Any one of these is a hard stop; all four are present.

## C. Feature Evidence Matrix
| Feature | Status | Proof | Missing connection | Launch-critical | Action |
|---|---|---|---|---|---|
| Storefront pages render | PROVEN WORKING | access log + `</html>` + gate 2 | — | Yes | maintain |
| Cart + discount + free-ship + Sub&Save pricing | PROVEN WORKING | math test ($79.90→$78.86; e2e total $127.84) | — | Yes | — |
| Order capture (`m_orders`/`m_order_items`/`create_order`) | PROVEN WORKING (server) | order `UP-7F4901A3` persisted, items, sub flag | not customer-tested w/ payment | Yes | re-test after payment |
| Checkout **payment** (PayPal primary) | CONFIGURATION REQUIRED | `pay.php`/`paypal.php` exist; `paypal_ready=FALSE` | `PAYPAL_CLIENT_ID`/`PAYPAL_SECRET` | Yes | add sandbox keys → test purchase |
| Stripe | NOT APPLICABLE FOR LAUNCH | reserved stub in `pay.php` | by design | No | future switch |
| Order-confirmation + lifecycle email | CONFIGURATION REQUIRED | rows queued (`order_confirmation`,`welcome` → `queued`) | `RESEND_API_KEY`+domain | Yes | connect → flush → prove delivery |
| Email engine (welcome/abandoned/replenish/winback/reset) | BUILT BUT NOT PROVEN | `mailer.php`, `cron.php`, queue/dedupe tested | delivery never occurred | Yes | same as above |
| Analytics (GA4/Meta) | CONFIGURATION REQUIRED + PARTIALLY BUILT | `analytics.php`; only `AddToCart`,`Purchase` wired (2/~35) | IDs + ~33 events + CAPI | Yes | build events + IDs + server-side |
| Accounts (login/register/reset, bcrypt) | PROVEN WORKING | auth harness (bcrypt, SQLi-safe, legacy upgrade) | order history not shown in account | Yes | wire orders→account |
| Subscribe & Save | UI ONLY / MOCKED | toggle + line discount in cart | no recurring billing/scheduler | Yes | needs payment + billing |
| Reviews / "4.8 (1,204)" / verified badges | UI ONLY / MOCKED | hard-coded in templates | no review system | No | real reviews later |
| Bundles | PARTIALLY BUILT | `bundles.php` lists products | not configurable, no bundle pricing/margin | No | bundle engine |
| Upsell / cross-sell / qty-breaks (AOV) | NOT BUILT | only "related"/thank-you cross-sell | offer engine | No | Phase 2 |
| Category/line pages + Revive | PROVEN WORKING | gate 2 (4 lines + revive 200) | — | — | — |
| Image proxy | PROVEN WORKING | serves jpeg; traversal→403 | — | — | — |
| Admin / CMS | NOT BUILT | no admin file exists | entire layer | Yes (directive) | Phase 1 |
| Quiz / product finder | NOT BUILT | no quiz file | — | No | Phase 2 |
| Landing-page templates | NOT BUILT | no landing file | — | No | Phase 2 |
| Revenue dashboard | NOT BUILT | no dashboard file | — | No | Phase 2 |
| Claims registry + approval gate | NOT BUILT | no claims file | compliance control | **Yes** | Phase 0/1 |
| Distribution engine (content ops/publish) | NOT BUILT | no files | entire engine | No | Phase 3 |
| Creator engine / CRM | NOT BUILT | no files | entire engine | No | Phase 3 |
| TikTok Shop | NOT BUILT + BLOCKED | no integration | seller+supplement eligibility | No | Phase 3 |
| Real product catalog/pricing/COGS | BLOCKED BY BUSINESS DECISION | 33 legacy SKUs, no UPWARD SKUs/COGS | data from owner | Yes | provide SKUs+prices+COGS |
| Deploy to production (Railway) | CONFIGURATION REQUIRED | `Dockerfile`/`railway.json`/runbook | account+domain | Yes | deploy |
| Member/franchise password hashing | NOT BUILT | `user_registration` plaintext | bcrypt those tables | Med | Phase 1 |

## D. End-to-End Workflow Tests
| # | Workflow | Result | Evidence |
|---|---|---|---|
| 1 | View → add → checkout → **purchase** | **PARTIAL** | order persists + thank-you 200, but **PAYMENT NOT CHARGED** (status `reserved`); no real purchase |
| 2 | Bundle → checkout → purchase | **FAIL** | bundles not a real SKU/price; no bundle order path |
| 3 | Subscription → checkout → subscription created | **FAIL** | flag stored; **no subscription object, no recurring charge** |
| 4 | Cart abandonment → recovery trigger | **PARTIAL** | engine scans `m_carts`>2h→queues; never *delivered* (no Resend); only fires for known-email carts |
| 5 | Purchase → post-purchase flow | **PARTIAL** | confirmation + welcome **queued**, not sent |
| 6 | Purchase → replenishment flow | **BLOCKED** | gated behind `LIFECYCLE_SCANS`; per-SKU timing undefined |
| 7 | Content idea → draft → approve → schedule → publish | **FAIL (NOT BUILT)** | no distribution engine |
| 8 | Creator → brief → link → content → attributed sale | **FAIL (NOT BUILT)** | no creator engine |
| 9 | TikTok Shop pathway | **BLOCKED (NOT BUILT)** | no integration; supplement eligibility unverified |
| 10 | View → browser event → server event → de-duped purchase | **FAIL** | only 2 client events; **no server-side/CAPI, no de-dup, no IDs** |
| 11 | Admin edit → live-site update | **FAIL (NOT BUILT)** | no admin |
| 12 | Compliance review → approved publication | **FAIL (NOT BUILT)** | no claims gate |
| 13 | Dashboard metric → source → calc | **FAIL (NOT BUILT)** | no dashboard |

## E. Integration Matrix
| Integration | Connected? | Auth'd? | Tested? | Webhooks? | Missing setup | Proof |
|---|---|---|---|---|---|---|
| PayPal | No | No | No | No | `PAYPAL_CLIENT_ID/SECRET` | `paypal_ready=FALSE` |
| Stripe (reserve) | No | No | No | No | by design | stub only |
| Resend (email) | No | No | queue only | n/a | `RESEND_API_KEY`+domain | emails `queued`, 0 sent |
| GA4 | No | n/a | No | n/a | `GA4_ID` | UNSET |
| Meta Pixel / CAPI | No | No | No | No | `META_PIXEL_ID`+CAPI token | UNSET; CAPI unbuilt |
| TikTok Pixel/Events/Shop | No | No | No | No | entire | not built |
| SMS provider | No | — | — | — | provider+keys | not built |
| Social publishing | No | — | — | — | provider+keys | not built |
| MySQL | **Yes** | Yes | Yes | n/a | — | queries succeed |
| Cron worker | Built | n/a | Yes (CLI) | n/a | scheduler in prod | `cron.php` runs |

## F. Database / Backend Matrix
| Capability | Table/Service | Key fields | Route | Worker/Job | Test | Gap |
|---|---|---|---|---|---|---|
| Orders | `m_orders` | ref,email,total,is_subscription,status,source | `checkout.php`,`paypal.php` | — | PASS (server) | status never `paid` |
| Order items | `m_order_items` | order_id,product_id,qty,price,is_sub | same | — | PASS | — |
| Email outbox | `m_email_queue` | flow,status,dedupe_key | `mailer.php` | `cron.php`→`mail_process_queue` | queue PASS / send FAIL | no provider |
| Cart snapshots | `m_carts` | email,items_json,status,reminded | `add.php` | `cron`→`lifecycle_generate` | logic PASS | known-email only |
| Leads | `m_leads` | email,source,code | `lead.php`,`free.php` | — | PASS | 1 row |
| Suppression | `m_suppress` | email | `unsub.php` | — | PASS | — |
| Pw resets | `m_pw_resets` | token,expires,used | `forgot/reset` | — | built | not sent (email) |
| Catalog | `eshop_products` | 33 legacy rows | `lib.php products()` | — | reads | not real UPWARD SKUs; no COGS |
| Subscriptions | **none** | — | — | — | — | **no subscription table/engine** |
| Analytics events | **none (client only)** | — | `analytics.php` | — | 2 events | no server store, no CAPI |

## G. Dashboard Truth Audit
**There is no dashboard.** Every metric in §14 of the directive (CVR, AOV, contribution margin, LTV, cohort, creator GMV, etc.) is **MISSING** — not mocked, not hard-coded, **absent**. The only "stats" anywhere are **hard-coded marketing strings** in templates ("4.8 from 12,400+ members", "1,204 reviews", social-proof toasts) → these are **MOCKED** and must be replaced or removed before launch (compliance/honesty risk).

## H. Compliance Risk Register
| Risk | Location | Severity | Reason | Required fix | Launch blocker |
|---|---|---|---|---|---|
| No claims registry/approval gate | whole site | **Critical** | supplement structure/function vs disease claims (FDA); FTC truthful-claims | build registry + human gate | **Yes** |
| Fabricated review/rating counts | product/home templates | High | "1,204 reviews", "4.8 from 12,400+" with no review system = deceptive | remove or back with real data | **Yes** |
| Social-proof toasts ("X just ordered") | `footer.php` | High | invented orders/names | gate behind real orders or remove | **Yes** |
| "Third-party tested / Made in USA / GMP" | product/PDP trust row | High | claims need substantiation docs | verify + document or soften | **Yes** |
| Impact claims ("1 meal + 1 tree") | Revive | Med | giving partners not finalized | confirm partners or mark aspirational | Yes |
| No SMS/email consent records of provenance | capture forms | Med | consent text present, logging thin | log consent + source | Yes |

## I. Missing Business Decisions (Decision Register excerpt — full set in `UPWARD-REVENUE-SYSTEM.md`)
| Question | Why it matters | Recommended default | Urgency | Owner | Status |
|---|---|---|---|---|---|
| Final launch SKUs + counts/serving sizes | drives catalog, replenishment | Thrive caps + ACV gummies | High | Owner | OPEN |
| Retail price + **COGS** per SKU | margin, offers, dashboard truth | — | **Critical** | Owner | OPEN |
| Free-ship threshold / Sub&Save % | margin | $99 / 20% (current) | High | Owner | DEFAULTED |
| Max CAC / payback | spend discipline | — | High | Owner | OPEN |
| Claims approver + evidence repo | compliance | — | **Critical** | Owner | OPEN |
| Shipping origin/regions/returns | fulfillment | — | High | Owner | OPEN |
| Per-SKU replenishment timing | retention | 30/60d | Med | Owner | OPEN |
| Email/SMS platform (Resend confirmed; SMS?) | retention | Resend + (Twilio?) | High | Owner | PARTIAL |
| Giving partners (Revive) | compliance/claims | — | Med | Owner | OPEN |
| TikTok Shop pathway | distribution | Path B until approved | Med | Owner | OPEN |

## J. Prioritized Remediation Plan
**Phase 0 — Stop-the-line (unsafe/misleading) [S–M]**
1. Remove/grace fabricated review counts, "12,400+ members", and "just ordered" toasts until backed by real data — *acceptance: no unverifiable claim renders.* (Compliance)
2. Build **claims registry + approval gate**; route all product/marketing copy through it — *acceptance: an unapproved disease-claim string cannot publish.* (L)

**Phase 1 — Launch-critical [M–L]**
3. PayPal: add sandbox keys → **complete a real test purchase**, set order `paid` — *acceptance: a sandbox order shows `status=paid` + captured id.* (M)
4. Resend: connect + verify domain → **deliver** confirmation + welcome → *acceptance: provider message id logged.* (M)
5. Analytics: GA4/Meta IDs + wire the ~33 events + **Meta CAPI w/ event de-dup** — *acceptance: a test purchase shows browser+server purchase, de-duped.* (L)
6. Real catalog: create UPWARD SKUs + price + **COGS** — *acceptance: orders reference real SKUs.* (M, needs owner data)
7. Admin/CMS layer (products, copy, offers, claims, reviews) — *acceptance: a non-dev edits a product + it persists + shows live.* (XL)
8. Wire order history into account; subscription **billing + skip/pause/cancel** — *acceptance: a subscriber manages their plan.* (L)
9. Deploy to Railway + domain + SSL — *acceptance: production URL serves over HTTPS.* (M)

**Phase 2 — Immediate revenue [M–L]**
10. AOV engine (cart + post-purchase upsell, qty breaks, configurable bundles); 11. quiz/product-finder; 12. angle-matched landing-page templates; 13. revenue dashboard (CVR/AOV/**contribution margin**/LTV) from real data; 14. experiment registry.

**Phase 3 — Distribution + Creator [XL]**
15. Content ops (calendar, atomization, approval, scheduling API, attribution); 16. creator CRM + briefs + compliance gate + attribution + organic→paid; 17. TikTok Shop Path A/B; 18. social listening → intelligence.

**Phase 4 — Scale [XL]**
19. cohort LTV, predictive replenishment, AI recommendations, automated experiment backlog.

## K. Final Questions (only what code can't answer)
1. PayPal: send **sandbox** Client ID + Secret (and later live) — and confirm PayPal **Subscriptions** for recurring, or a different sub biller?
2. **COGS + retail price per SKU**, and target gross/contribution margin?
3. Final launch SKUs, counts, serving sizes, and per-SKU replenishment cadence?
4. **Who is the claims approver**, and where is the substantiation evidence (for "third-party tested", "GMP", structure/function claims)?
5. Resend sending domain to verify? SMS provider (Twilio/Klaviyo) yes/no for launch?
6. Shipping origin, regions, rates, and return policy?
7. Real reviews source (import existing? collect post-purchase?) — can we show *any* real review at launch?
8. Revive giving partners — named/contracted, or label "aspirational"?
9. GA4 Measurement ID, Meta Pixel ID + CAPI token, (TikTok pixel)?
10. Railway account + domain to deploy?
