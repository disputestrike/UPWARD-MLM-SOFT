# UPWARD — Revenue System (build directive, internalized)
> **SUPERSEDED 2026-07-24.** This broad multi-engine directive is not the
> current strategy or a go-live authorization. Use
> [`docs/PLAN-A-BRAND-GTM.md`](docs/PLAN-A-BRAND-GTM.md).


**The lesson, restated:** UPWARD is not a website. It is an *adaptive e-commerce revenue system* — three engines wired into one compounding loop:

> Creative → Landing → Education → Offer → **Checkout** → Upsell → Subscription → Post-Purchase → Replenishment → Cross-Sell → Review → Referral → Repeat → Better Data → Better Creative

| Engine | Job | Status |
|---|---|---|
| **Commerce** | Convert traffic → profitable orders, AOV, subscriptions, repeat | 🟡 core built, deepening |
| **Distribution** | Produce → approve → schedule → publish → measure content omnichannel | 🔴 not started (needs tools/keys) |
| **Creator Commerce** | Multiply reach via creators, affiliate economics, organic→paid | 🔴 not started |

Optimize the whole equation, never one number:
`traffic quality × CVR × AOV × repeat rate × LTV × contribution margin`.

---

## What is BUILT (Commerce Engine foundation)

- Multi-line storefront (Capsules, Gummies, Skincare, SHYSH) + Upward Revive, in the real brand (sunrise red/orange/gold, sunburst, "Feel the Lift"), real product photography.
- Full-bleed Goli-style line pages, product pages (Subscribe & Save + one-time, sticky add-to-cart, benefits + reviews bands), bundles, cart (discount codes + free-ship bar + per-item subscription pricing).
- **Checkout → order → confirmation email → thank-you (+ purchase event) → cart-recovery** — first-party data captured (`m_orders`, `m_order_items`).
- Accounts (bcrypt + prepared statements + reset flow), email lifecycle engine (Resend: welcome, abandoned-cart, replenishment/win-back scaffold, suppression, cron worker), lead capture + squeeze page, GA4 + Meta Pixel scaffold (`upwTrack` events), no-store cache, auto-versioned CSS, Railway deploy prep.

## What is PENDING (by phase, from the directive)

**Launch-critical (next):** live **payment (Stripe)**; quantity-break + cart/post-purchase **upsells**; **subscription management** in account (skip/pause/cancel); product pages → full module set (ingredients, supplement facts, FAQ, who-it's-for, how-to-use); **claims registry + human approval gate**; **Meta CAPI** (server-side, event de-dup); UTM attribution capture; admin CMS for content/offers.

**Growth layer:** goal/campaign **landing-page templates**; **quiz / product finder**; cross-sell & review-request flows live; **revenue dashboard** (CVR, AOV, sub adoption, LTV, contribution margin); experiment registry.

**Scale layer (architect now, activate later):** loyalty/referral program; **Distribution Engine** (omnichannel content ops, atomization, scheduling via Blotato-style API, human approval); **Creator Commerce Engine** (creator CRM, briefs, compliance gate, TikTok Shop path A/B, organic→paid amplification, social-listening).

## Five things the directive surfaced that I had under-weighted

1. **Contribution margin, not revenue theater** — the dashboard must report Revenue → Net → Gross margin → **Contribution margin** → repeat revenue → cohort LTV. (Blocked on COGS/margins — see register.)
2. **Server-side tracking + event hygiene** — Meta CAPI with event IDs to prevent double-counting; GA4 full funnel. Pixel-only data is dirty data the ad algorithm learns from.
3. **Landing pages tied to creative angles** — never send all paid traffic to the homepage; one angle = one page = coherent message to checkout.
4. **A claims-control system** — supplement compliance is not optional: a claims registry + human approval gate so no unapproved disease/treatment claim is ever published (FDA structure/function rules; FTC truthful-claims + endorser disclosure).
5. **A question-discovery engine** — don't guess silently; maintain this Decision Register.

---

## DECISION REGISTER

Statuses: **✅ Confirmed** · **🟨 Recommended default (proceeding unless you say otherwise)** · **🟥 BLOCKED (need your decision/keys)**

### Brand & product
- ✅ Master brand UPWARD; lines = Capsules, Gummies, Skincare, SHYSH (bodywear); tagline "Feel the Lift"; sunrise palette.
- 🟥 Final SKU list, product **counts/serving sizes**, and **days-of-use** per SKU (drives replenishment cadence).
- 🟥 Real photography for Skincare + SHYSH (and per-product capsule/gummy shots). I'm using thrive/acv as placeholders.

### Pricing & economics  🟥 (all blocked — I can't compute profitable offers without these)
- 🟥 Retail price + **COGS** per SKU → gross & contribution margin targets.
- 🟥 Max acceptable **discount %**, free-ship threshold (currently $99 default 🟨), subscribe-&-save % (currently 20% 🟨), max CAC / payback period.

### Payment, fulfillment, platform
- 🟥 **Stripe** account/keys (live card payment — the one thing blocking real revenue; I built the order flow Stripe-ready).
- 🟥 Where products ship from, markets served, shipping options/rates, return policy.
- 🟨 Staying on this PHP/MySQL stack on Railway (recommended; no Shopify migration unless you want it).

### Retention & data
- 🟥 **Resend** API key + verified sending domain (unlocks all queued email). SMS provider (Twilio/Klaviyo?) for SMS flows.
- 🟥 Replenishment timing per SKU; review-request + win-back timing (🟨 sensible defaults ready).
- 🟥 GA4 Measurement ID + Meta Pixel ID + **CAPI** access token.

### Compliance  🟥
- 🟥 Who is the **human approver** for claims? Which structure/function claims are substantiated? This gates aggressive copy, testimonials, creator scripts.

### Distribution & creator (Scale)  🟥
- 🟥 Which social platforms first; publishing tool (Blotato?); creator program go/no-go + commission %; **TikTok Shop** supplement approval (invite-only, restricted — build both Path A approved / Path B pending).

---

## External keys/services to go live (hand me these and I wire them)
`STRIPE_SECRET_KEY` · `RESEND_API_KEY` + verified domain · `GA4_ID` · `META_PIXEL_ID` (+ CAPI token) · domain DNS → Railway · (later) SMS provider, Blotato/publishing, TikTok Shop seller.

**Operating principle:** keep building everything that does *not* require your input; surface here everything that does — and never publish a claim without a human gate.
