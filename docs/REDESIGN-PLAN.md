# Redesign plan: the Seed method, with UMZU's machinery, on Upward's label

*14 October 2026. For the owner's approval before any build. Read live: seed.com (home, science, DS-01 page, computed styles), umzu.com (home, Testro-X page, computed styles).*

## 1. What the "Accelerated Growth Model" ad is really selling

A conversion-rate-optimisation retainer. The three steps are standard CRO practice:

1. **"Data intelligence through our proprietary CRO platform"**: analytics + heatmaps + session recordings + funnel reports (usually a white label over GA4, Hotjar or Clarity and a BI layer). Finds where people leave: product page to bag, bag to checkout, checkout to paid, one-time vs subscription, AOV.
2. **"Five to ten high-leverage split tests a month"**: A/B tests on the money pages. Each needs roughly 350 to 1,000 conversions per variant to read in two to four weeks, which is why they say "eight-figure brands only". Under ~500 orders a month five tests a month cannot be read.
3. **"Scale what works"**: roll winners site-wide and into ad landing pages; report CVR, AOV, profit per user. Six-person team = strategist, analyst, designer, developer, copywriter, PM. $10k to $30k a month or a share of the lift.

What they test: PDP above the fold (quantity ladder with save badges, subscription default, price anchoring, benefit bullets, review-count placement, trust icons), the offer (bundles, free-shipping threshold, gift), the bag (upsell, progress bar), checkout (express pay, trust), ad-matched landing pages, the quiz funnel, post-purchase upsell, the email-capture offer.

**For Upward:** ship the known winners as defaults (they are visible on Seed and UMZU), instrument (GA4 + Microsoft Clarity + our events + Admin > Growth numbers), keep a test backlog, measure before/after weekly, switch to real split tests (in our own code) past ~500 orders a month. No agency at this stage.

## 2. Seed, decoded (the primary)

- Canvas #fcfcf7 snow white; ink and buttons #1c3a13 seed green; tints #eff1e4, #f6f7ef; lemongrass #e9f0ca, bright green #d3fa99. No black.
- "Seed Sans" at weight 350; headlines 48/53; body 16/22; a mono face for product codes and labels (small, uppercase).
- Pill buttons (radius 1000px, 16×24 padding); second action is a text link with an arrow; 56px sticky transparent header: Shop · Science · Learn · Sign in · Get Started.
- Home: top strip (quiz) → full-bleed photo hero, copy left, two actions → dark green product-card band (Bestseller badge, code + name, "Starting at", Shop Now, Shop all) → duo bundle card → capsule explainer (mono labels, one big number) → statement band → reviews carousel → social row → closing band.
- PDP: gallery left, sticky 312px buy box right (name 24 light, review count, one-sentence benefit, price, "30-day supply delivered monthly. Pause or cancel anytime.", pill CTA, guarantee line) → benefit tiles → bundle → capsule → week-by-week timeline → how to use → ingredients panel → "tested for" strip → comparison table → FAQ → reviews with topic chips.

## 3. UMZU, decoded (the secondary)

Montserrat 900 headlines, black/white with an orange button: not our voice. The machinery: trust strip under the header (reviews · orders · subscribe & save · guarantee); buy box = quantity ladder 1/2/3 bottles with 30/60/90-day supply and Save badges, Subscribe & Save box with six ticks, one-time row, one black full-width button, 60-day guarantee card; below: statement band, three benefit icons, video beside ingredient accordions that open with the milligrams, marquee, lifestyle photos, reviews with faces, chat bubble; home: press logos, shop-by-benefit tiles on colour, seven trust icons, social feed.

## 4. The hybrid

Seed sets canvas, type, spacing, page structure and photography direction. UMZU supplies the buying mechanics and the trust furniture. Upward keeps the whole label on the page, the printed amounts, the outcome lines, the blog, the packs and Smartship. About 70 Seed / 20 UMZU / 10 ours.

| Decision | Seed gives | UMZU gives | Upward keeps |
|---|---|---|---|
| Canvas | Off-white canvas, one deep colour, no black → linen #fbf9f4, charcoal #1c1a16 as ink and dark bands | | Gold #b8862b as the single accent; sand #f3ebdc as tint; no green |
| Type | One light grotesk → DM Sans 300–600, headlines at 400, 48/52; DM Mono for labels | | Serif retired on the storefront; wordmark unchanged |
| Controls | Pill buttons; text-link second action; 56px sticky header | One black full-width button in the buy box | Quiz as "Get started"; trust strip under the header |
| Cards | One card per product: code, name, "Starting at", Shop now, badge | Rating pill once reviews exist; coloured shop-by-benefit tiles | Hover reveal, per-bottle tint, outcome line |
| PDP | Gallery + sticky buy box; benefit tiles; capsule explainer; timeline; comparison; FAQ; reviews with chips | Ladder with Save badges, Subscribe box with ticks, one-time row, guarantee card, ingredient accordions with mg, statement band, benefit icons | Supplement Facts transcribed, printed vs studied amounts, How to take it, Smartship first |
| Bag | Side drawer on Add to bag | Free-shipping bar, pair-it-with upsell, routine saving | Bag page stays |
| Trust | "Tested for" strip once reports exist; welcome card in the first box | Trust strip, guarantee card, chat, legal depth | FDA box, policies, no street address |
| Photography | Products in real places (the biggest dependency; we lack the pictures) | Faces in review cards | Cut-outs on tinted panels until photos arrive (~70% Seed without, 100% with) |

## 5. Tokens

linen #fbf9f4 (canvas) · white surface · charcoal #1c1a16 (ink, bands, buttons) · muted #5f584d · line #e6dfd1 · sand #f3ebdc (tint) · soft gold #f0dfb6 · gold #b8862b (accent only) · burgundy #8c1d2b (offers only).

Type: display 48/52 @400; H2 36/40; H3 24/28 @500; body 17/26; small 14; labels 12 mono uppercase .08em. Headlines never bold. Space: sections 96/64; column 1200; radii 16 (cards) / 999 (buttons) / 12 (images); 1px rules. Bands alternate linen/charcoal, never two dark in a row; gold marks, never fills. Motion 200ms; hero rotation slows to 8s.

## 6. Page by page

1. **Home**: quiz strip → photo hero, copy left, "Feel the lift, every day." 48 light, rotating bottle line as one sentence, pill quiz + "Shop the line →" → trust strip → charcoal cards band (built) → duo pack card (built) → "The label is the proof" as a statement band → flagship explained (built, mono labels) → shop by goal as tinted tiles → reviews/press when they exist → closing band.
2. **Shop**: linen, goal chips in one row, Seed cards three across, hover reveal kept, "Starting at" with Smartship price, quiz card at the end.
3. **Product page**: Seed frame, UMZU buy box (ladder with Save badges = our routine tiers, Smartship box with six ticks, one-time row, charcoal pill, guarantee card); benefit tiles; "The label, line by line" (Facts panel beside ingredient accordions with mg); timeline + comparison (built); How to take it; FAQ; reviews; related; FDA line; sticky bottom bar on phones.
4. **Bag**: drawer on Add to bag (line, saving, free-shipping bar, one upsell, Checkout); bag page stays.
5. **Quiz**: one question per screen, light type, pill options, thin progress line; result as a product card; engine unchanged.
6. **Blog**: editorial grid, one large featured post, three across, mono category labels; post at 720px with the bottle card.
7. **Science**: Quality + "How a bottle gets made" → "Our standard": 01 Formula, 02 Making, 03 Label, 04 Approvals, 05 Reports; advisor slots hidden until named.
8. **Story, Ingredients, Packs, Contact, FAQ, policies**: content stays; tokens, type, spacing applied.
9. **Header and footer**: 56px sticky linen header, six items; light seven-column footer with newsletter and socials; UMZU's legal depth kept.

## 7. Build order and proof

1. **Tokens and chrome**: new `m/inc/upward.css` loads last and wins; serif font link out, DM Sans + DM Mono in; header, footer, buttons; storefront-v2/v3 retired page by page; admin untouched.
2. **Home and product page**: each ends with a 1280 full-length render + a 375 phone check sent as before/after, the suite and the 211-page crawl.
3. **Shop, bag drawer, quiz, blog, standard page**: same proof; the drawer gets its own test (money).
4. **The rest and the sweep**: story, ingredients, packs, contact, FAQ, policies, email colours; a phone pass, a speed pass; the brand test rewritten to pin the rules (sans only, no black, gold as accent only, no two dark bands in a row).

Step 2 is not held for photos; the layout takes them without change.

## 8. Not copied

Seed's green; "clinically validated", "relieves bloating", "feel it in 7 days"; the glass jar and sustainability page; UMZU's 900-weight headlines, HSA/FSA banner, sale countdown.

## 9. Needed from the owner

A yes or changes to three decisions (sans-only type, linen canvas with charcoal bands, gold as the only accent); product photographs in real settings (one per bottle) or a budget for generated ones; the real pack contents and prices.

**Verdict:** take the agency's winners and instrumentation, skip the retainer; build Seed's restraint on our label with UMZU's buy box inside, four steps, a picture and a passing suite after each. Confidence high on structure, medium on the final look until photography exists.
