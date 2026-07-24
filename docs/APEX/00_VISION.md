# 00 — VISION (Apex Protocol, run 2026-07-06)
> **SUPERSEDED.** Current strategy: [`../PLAN-A-BRAND-GTM.md`](../PLAN-A-BRAND-GTM.md).


## The irreducible job (one sentence, no category jargon)

> **Never run out of the supplements that make you feel good — and get paid real cash for every friend you bring.**

Two fused jobs: (1) daily wellness on autopilot (Subscribe & Save + replenishment), (2) a working income stream for ordinary people (the MLM/ambassador engine paying real e-wallets).

## Continuous or episodic?

**Continuous by design.** Subscribe & Save (20% off, 30/45/60/90-day cadence, m/subscription.php), replenishment reminders at day 28–45 (m/inc/mailer.php `lifecycle_generate`), and commission that recurs on every referred order (m/inc/commission.php). Episodic buyers are converted by the PDP defaulting to subscription (m/product.php:23) and the replenishment email.

## The full cast

| Cast member | The fear the instant before acting | The proof they must SEE |
|---|---|---|
| **Buyer** | "Is this a scam supplement? Will I be charged for junk?" | Real prices, third-party-tested claims, 30-day money-back, honest checkout that says *reserved, not charged* when unpaid (m/thankyou.php:24) |
| **Owner (Benjamin)** | "Am I shipping product no one paid for? Is money leaking?" | Finance dashboard separating paid vs reserved revenue (m/admin/finance.php); commission reversal on refunds (m/inc/commission.php `commission_reverse`) |
| **Abandoner** | "I'm not sure yet; don't trap me" | Abandoned-cart email after 2h idle (mailer.php), no card wall, reserve-without-payment path |
| **Skeptic/Hater** | "MLM = pyramid scheme" | Storefront hides the $500 MLM training & enrollment SKUs (status=0, seed-products.php); commission is a flat 15% on real product sales, ledgered in real tables |
| **Non-Buyer** | "I just want free advice" | Quiz funnel + honest guide (m/quiz.php, m/free.php) deliver value without purchase |
| **Influencer/Ambassador** | "Will I actually get paid?" | Wallet balance on account (m/account.php), payout request page (m/payout.php), audited ledger rows (guest_credit_debit) |
| **Gatekeeper/Regulator** | "FTC/FDA/CAN-SPAM violations?" | FDA disclaimers on every claim surface; fabricated testimonials REMOVED (m/index.php, commit 63d7023); consent ledger m_consent; unsubscribe on every email; transactional/marketing suppression split (mailer.php:107) |

## The value exchange, quantified

- Buyer: gummies $24.95–$29.95, capsules $39.95 vs. $30–$60 market comparables; S&S saves 20% (~$72/yr on one SKU); replenishment removes the "did I run out?" decision entirely.
- Ambassador: 15% flat commission (COMMISSION_RATE) on every referred order — a $50 order pays $7.50 real cash, verified end-to-end this session (order UP-7EA1C6ED: pending → earned → wallet +$7.49 → reversal on refund).
- Business extraction: gross margin at seeded wholesale (60% of retail) minus 15% commission ≈ 25% of retail — inside the healthy 20–50% band.

## Structural gap filled

**Continuity** (subscription + replenishment autopilot) and **Democratization** (anyone can earn distribution income without inventory). The commission-ledger + attribution engine is the moat seed: every referred sale deepens a payout graph competitors can't copy.

## Press release (Working Backwards)

*"Upward launches the first honest wellness club where the products reorder themselves and your friends' orders pay your bills. Members put daily essentials on autopilot at 20% off; every member gets a personal link that pays 15% real cash — withdrawable to PayPal — on every order it brings, forever. No inventory, no signup fee, no pyramid: just products people already reorder, and a wallet that grows."*

**Hard FAQs (honest):**
1. *Is this an MLM?* One level only in the D2C flow: your link pays you 15% on orders it brings. No downline recruitment required to earn.
2. *When do I get paid?* When the referred order is **paid** (not just placed); refunds reverse the commission — that's why it's real.
3. *Why should I trust the reviews?* Only real approved reviews render; with zero reviews the site shows trust facts, never fake stars (m/inc/reviews.php:5).
4. *What if I want to stop?* Skip/pause/edit/cancel online, no call needed (m/subscription.php). Opt-out email honored instantly; receipts still arrive.
5. *Are the health claims real?* Structure/function claims only, FDA disclaimer on every surface; no disease claims.
6. *What happens to my data?* GDPR/CCPA page (m/legal.php), consent ledger, unsubscribe token per email.
7. *Sales tax?* Not yet collected — a known launch gap (Gap Ledger G-02). Owner accepts liability for soft launch.

## "This worked," kitchen-table words

> *"My vitamins just show up before I run out, and last month my share link paid for them."*

## DRIFT found during this run (all resolved or ledgered)

- DRIFT: "confirmed + receipt" emails for unpaid orders vs. no payment taken — **fixed** (m/inc/orders.php:92, commit 63d7023).
- DRIFT: "Loved by thousands" + invented testimonials vs. zero real reviews — **fixed** (m/index.php, commit 63d7023).
- DRIFT: "earn points toward credit" vs. no points engine — **fixed** by removing dead copy (login/register/cart/thankyou, commits 262ce9f/63d7023). Points program itself → Gap Ledger G-07.
- DRIFT: refer.php promises "PayPal cash" payout vs. no payout page — **fixed** (m/payout.php + m_payout_requests).
- DRIFT: Terms promise commission reversal on refunds vs. none in code — **fixed** (`commission_reverse`, commit 4cd4c1e).
- DRIFT: verify.php promises "we'll send a fresh one" vs. no resend — **fixed** (m/account.php resend, commit 5671f61).
- DRIFT (open): sales tax absent vs. US D2C obligations — **G-02, owner decision**.
