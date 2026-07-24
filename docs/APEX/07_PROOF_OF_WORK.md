# 07 — PROOF OF WORK (Phase 5; all evidence gathered live this run)
> **HISTORICAL SNAPSHOT.** This evidence predates containment and cannot
> authorize a release.


## 0. Apex-100 wave (post-docs push toward GO — all proven live)
| Proof | Result |
|---|---|
| Unit suite (`php tests/unit_test.php`) | **11/11 PASS** (tax dormancy/matching/math contract, commission rate default+override) |
| Smoke suite (`sh tests/smoke.sh`) | **17/17 PASS** (public 200s, gated 302s, seeder 403, content truth, healthcheck) |
| Tax E2E | CA order tax $0; TX order tax **$3.91 = 8.25% of the DISCOUNTED $47.40** (bulk 5% applied first — correct base); stored on order (tax=3.91, state=TX, total=58.26); email shows "Sales tax (TX): $3.91"; env cleared → $0 (dormant) |
| Payout fulfilment E2E (admin HTTP) | wallet $50 → mark-paid $30 → wallet $20, status=paid + paid_at, ledger "Payout debit=30"; **double-pay blocked ("Already paid"), wallet unchanged** |
| Password-reset K2 (was PARTIAL) | **PASS** — register → forgot → token → reset → login with NEW password (account 200); old password rejected; used token rejected |
| Load sanity (ab, in-container, Windows VM) | homepage 300req c=10: **0 errors, p95 1.97s, 9 rps**; PDP: p95 0.91s, 14 rps ("failures"=Length variance from rand(), Connect/Receive/Exceptions all 0) |
| Fatal-error tracker | shutdown handler → m_errors + finance tile (code-verified; no fatals to capture — every page clean) |
| health.php?deep=1 | env-presence ✓/✗ report + launch warnings + app/db ping (no values printed) |

## 1. Static
- `php -l` across ALL 70+ storefront files (single-exec sweep, re-run after Apex-100 wave): **0 failures** (exit 0).
- display_errors off in prod path (m/inc/lib.php:8); page-source error grep on index/product/cart = **0 leaked warnings**.

## 2. Unit + integration
- No automated suite exists (G-05 OPEN — honest). Equivalent assurance this run came from **live integration proofs against the real DB** below; each cleaned up after itself (verified zero residual rows, including a stray $7.49 wallet credit found and removed).
- Third-party-offline behavior: with NO PayPal/Resend/GA4 keys the entire site runs (proofs below ran keyless) — features hold in queue/dormant instead of erroring. **Nothing "passes" only because a mock exists.**

## 3. K2 — end-to-end summit runs
| # | Journey | Verdict + evidence |
|---|---|---|
| 1 | First visit → value < 5 min | **PASS** — home 200 → shop 200 → PDP (real $24.95, subscribe-default, JSON-LD) → add → cart with correct math ($23.15 w/ qty-break) → reserved order UP-E5F6FC9D, all via HTTP |
| 2 | Signup → verify → onboard → first outcome | **PASS** — register (302, auto-login, user UP041AA89E39) → verify email queued → account renders → subscription edited 3×/60d |
| 3 | Login / password reset / session | **PASS** login+session (admin + customer flows exercised); reset flow **PARTIAL** — forgot.php queues tokened email (rate-limit proof exists) but reset click-through UNTESTED end-to-end |
| 4 | THE core job #1 (paid order → commission → wallet) | **PASS** — UP-7EA1C6ED: referred sale → pending $7.49 → mark-paid → wallet +$7.49 → ledger row; double-capture no-op |
| 5 | Pay / upgrade / downgrade / cancel | Reserve **PASS** (honest unpaid); subscription pause/resume/skip/edit/cancel **PASS**; live PayPal charge **BLOCKED — needs owner keys** (unblock: G-00a, then one $1 live order); failed-payment path returns JSON error, no order created (code-verified paypal.php:24) |
| 6 | Failure paths | **PASS** — keyless providers = dormant not fatal; bad product id → honest 404; out-of-stock → disabled buy; hidden id 22 → "Product not found"; DB-down = graceful nulls (lib db() guards) |
| 7 | After-"no" paths | **PASS** — abandoned-cart queues after 2h (proven earlier run); cancel → reactivate link; unsubscribe honored while receipts still deliver (suppression-split proof e7a98dd) |
| 8 | Opt-out honored instantly | **PASS** — m_suppress blocks marketing enqueue immediately; transactional continues (flow-level proof) |
| 9 | Admin-critical ops | **PASS** — login; product add/edit/delete (id 57, $33.33→$44.44, sku TST-1→TST-2); order status→paid credits commission + decrements stock; refund reverses; wallet adjust ±12.50 audited; broadcast audiences (77) + test-send; leads CSV streams; landing create/delete |
| 10 | Refund/reversal money truth | **PASS** — reversal ledger row "Commission Reversal debit 7.49"; wallet exactly restored |

## 4. Defensive hardening pass (our own repo)
- AuthZ: all 17 admin pages behind admin_guard(); every customer object read ownership-checked (order/thankyou/addresses/subscription/payout) — object-level checks **verified by stranger-session test (0 PII leaked)**.
- Input validation: CSRF on every POST; emails filter_var'd; ints cast; promo/status whitelists.
- Rate limits: login 12/15m · register 8/h · forgot 5/h · lead 15/h · checkout 25/h · payout 6/h · resend-verify 3/h — 16th lead POST **blocked (proof)**.
- Secrets: none printed anywhere; history finding = presence-only (G-01 rotation OWNER).
- Uploads: finfo mime + 6MB cap + randomized name + non-executable dir (products), earlier upload-dir script-execution block (task #1).
- Headers/CORS: same-origin app, no CORS surface; security headers → G-10 nice-to-have.
- Dependency audit: no composer/npm deps in the storefront (vanilla PHP) — attack surface is the code itself.

## 5. Load sanity
**UNTESTED — G-06.** Plan: k6 50 rps browse / 5 rps checkout against staging; watch MySQL slow log; likely first fix = product() result cache. Not gating a controlled beta.
