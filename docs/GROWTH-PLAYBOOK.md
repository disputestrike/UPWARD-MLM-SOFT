# Upward growth playbook (the Chappell method, applied to us)

Written 2026-10-12 from Chase Chappell's published material: the Ecomm Breakthrough interview (April 2026), his TikTok Shop Mastery outline, his creative-funnel testing system, and his LinkedIn posts on the Q4 stack. Every rule below is his; every number in the "us" column is ours, from the carried-over records. Where a step needs money or a person, it says so.

## What our own records say (the numbers he would ask for first)

| Metric | Upward, Nov 2023 to Dec 2025 (1,685 orders) | His rule |
|---|---|---|
| Average order value | **$43.82** ($73,834 / 1,685) | Raise it before discounting: bundles, buy-more-save-more, upsells |
| Orders per customer | **4.2** (1,685 orders / 402 buyers) | Subscriptions turn the dearest acquisition into the cheapest |
| Repeat rate | **58%** (235 of 402 bought more than once) | A product people re-buy is the whole game |
| Revenue per customer (LTV proxy) | **$183.67** | LTV ÷ CAC must be ≥ 3. At $183 LTV, CAC must stay under **$61**; under $37 to be comfortable |
| Routine tiers | 5 / 10 / 15 % at 2 / 3 / 4+ bottles | "Bundle before you discount" — done |
| Subscribe & save | 10 % Smartship, pause or cancel any time | "Use the discount to push subscribe and save" — done |

Admin > Growth numbers (`m/admin/growth.php`, figures from `m/inc/growth.php`) computes these live from the orders in the database, splits them into Brand Partner orders and customer orders, and lets the owner enter the cost to win a customer to get LTV:CAC, the ceiling at 3:1 and the payback in orders.

One honesty note on the table above: 1,596 of the 1,685 carried-over orders came through the distributor channel, so the 58 % repeat rate is mostly partners re-ordering, not cold customers. The customer rows on the Growth page are the ones to read once ads run; the partner rows show what the sales force already does.

## 1. The creator engine (what he builds for every brand)

He does not run ads first. He builds a creator army and then puts spend behind the videos that work.

- **Recruiting rubric** (his sample filter): a creator must show GMV in the last 30 days, spread across several videos, 2K–10K views per shoppable video, GMV per 1,000 views at or above the product price, and a good post rate after samples. Strict filters cut 1,000 requests to ~20 approvals, so invites must be in the thousands: he quotes 5,000 invites a day at a 5–10 % acceptance.
- **The message** that works: lead with traction (revenue, ad budget you will put behind their videos, proof the product sells). "I love your content" converts at ~0.1 %; the traction message at ~5 %.
- **Commission** starts high and tiers down as GMV grows (his example 25 % → 15 % → 7–8 %); one-off payments of $500–$1,500 only when the metrics justify them; live-streamers on a monthly salary (~$3K for 6–8 hours a day).
- **Keep the ones you have**: more videos from people who already hold the product beats new recruits. Target 3:1, 5:1, even 7:1 videos per sample. Contests of $50–$100 per post on top of commission, one sale to qualify.
- **Private community** off-platform; share every winner's views, sales and ROAS with the whole group so they copy the format.
- **Paid usage**: 5–10 % commission when a creator only supplies video for ads; ~20 % when they post it themselves.
- **Patience**: ~20 days from sample to first momentum; most brands quit inside that window.

**Upward's version.** We already have the decentralised sales force he spends months building: 1,701 Brand Partners who take the product and earn when they share it. What they lack is the creator playbook. Owner decisions, in order:
1. A **Creator track inside the Brand Partner program**: same commission plan, plus a free bottle per 3 posted videos, a monthly $50 post contest, and a private group (WhatsApp or Skool). Needs: sample budget (~$12 landed cost per bottle), one person to run the group two hours a week.
2. **Outreach copy** (in `docs/CREATIVE-PLAYBOOK.md`): the traction-first message, A/B tested two ways.
3. **TikTok Shop** only after Shopify-equivalent (this site) and any Amazon listing are stable; he is explicit about sequence. Not before launch.

## 2. The creative funnel (how he tests ads)

- Test new ideas in **separate campaigns** so proven campaigns are never reset into learning; graduate a creative to the main campaigns when it shows consistent ROAS and purchases.
- **Top of funnel angles**: founder story, viral UGC, problem–solution, value-based education, stats-and-logic hooks.
- **Middle**: reviews, testimonials, before/after, competitor comparisons, product demos.
- **Bottom**: offers and discounts, cross-sell drops, "still interested" retargeting, urgency.
- Scale with Advantage+ holding 10–15 proven creatives to hold off fatigue.

**Upward's version**: five angle scripts per product in `docs/CREATIVE-PLAYBOOK.md`, each built from a printed dose (the stats-and-logic angle writes itself: "2,000 FU of nattokinase, the amount the studies used"). The quiz funnel is live at /m/quiz.php (ad → quiz → match → email → retarget), which is the structure he credits SEED's $17M/month with. Ads need an ad account and a budget: owner.

## 2b. The quiz funnel (SEED's play, built)

His SEED example: ad to quiz, quiz finds the problem, result page recommends a routine for that problem, email captured, every answer becomes customer data for the ads and the follow-up. Ours, live at `/m/quiz.php`:

- **Seven questions, one branch.** The problem in the customer's words (one per bottle), when it shows (a different set per problem), what they want in 30 days, what they tried, what stopped them before, how they want to start, who it is for. Progress bar, one tap per answer, back button, email before the result.
- **The result is the bottle for that problem**, with its printed doses, its label claims, price per day, the "why" that repeats what they said, the bottle that pairs with it (unless they chose one bottle), the guide to read, the routine saving and the money-back line. The objection they picked is answered in its own box: "not sure it works" gets the printed amounts, "the price" gets the per-day cost and the tiers, "too many pills" gets one bottle one job, "I forget" gets Smartship or a reminder, "new to this" gets start with one.
- **Every answer is kept** (`m_quiz_answers`, with the first-touch UTM) and the pixel gets a Lead event carrying the problem and the objection, so ad sets can be built per problem.
- **The follow-up** (`quiz_followup_v1`, a marketing program, needs the person's opt-in): a day later, to anyone who has not bought, "You told us energy crashes and sugar cravings. Here is the routine for it." with the bottle, its doses and the guide. Approved by default on a fresh install and on an untouched list; otherwise add it in Admin > Switches.
- **The owner reads it** on Admin > Growth numbers: takers, how many bought, and counts by problem, objection, outcome and who it is for. The problem column is the ad angle; the objection column is the creative's second line.

What the quiz does not do: diagnose. Every option is a wellness goal or a daily friction, never a condition, and the result page says to ask a doctor before adding anything to prescription medicine.

## 3. The offer stack (his Q4 list, where we stand)

| His stack | Upward today | Gap |
|---|---|---|
| Cart upsells and post-purchase offers | Bag shows the next tier and free-shipping bar; thank-you page now shows "complete your routine" with the tier saving | One-click post-purchase add needs stored payment (PayPal/Paystack vaulting) — later |
| Bundles, buy-more-save-more | Packs + 5/10/15 % routine tiers, applied in the bag | — |
| Subscribe & save | Smartship 10 %, pause/cancel any time | Push it harder in email after the second order (lifecycle flow exists) |
| AI on the ad account, reviews, offers, conversion leaks | Admin > Growth numbers + review-request flow | Ads not running yet |
| Swipe file of competitor ads (Foreplay) | — | Tool, $49/mo, owner |
| Conversational SMS recovery (TxtCart) | Abandoned-cart email exists | SMS needs a provider and consent copy; owner |
| Creator acquisition tool (Euka) | Brand Partner program + Business Center | Creator track above |
| ChatGPT Ads / Shopify catalog sync | llms.txt + Product schema make the catalogue machine-readable | Not on Shopify; revisit when OpenAI opens it beyond Shopify |

## 4. What we will not copy

Fabricated urgency, "clinically proven," before/after transformations for a supplement, and any creator script that names a disease. The Learn pages give creators true things to say; the comp plan pays them when it sells.

## Verdict

His engine is creators first, ads second, offers underneath. We have the offer layer and the sales force; we lack the creator track and the ad budget, and both are owner decisions with dollar figures attached above. Confidence that this is a faithful reading of his public material: high. Confidence that it transfers to a $30 supplement sold through partners: medium-high, because his own examples are supplements and CPG.
