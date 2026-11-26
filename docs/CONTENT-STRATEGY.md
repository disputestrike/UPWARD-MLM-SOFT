# Upward content strategy (IM8-informed, our own world)

Drafted 2026-10-11 for review before anything on the site changes. Reference: im8health.com (David Beckham's IM8).

## What IM8 is actually doing

IM8 sells one ritual to performance-minded buyers. Every block on their page answers a buyer's unspoken question, in this order:

| IM8 block | The question it answers |
|---|---|
| Offer bar: "$80 of extras on us · 90-day money-back" | "Is there a reason to buy today, and can I get out?" |
| Hero: ambassador quote + 4.8★ (22,104 reviews) + 3 ticks | "Do people like me trust this?" |
| "Trusted by the world's best" (athletes, doctors) | "Who else takes it?" |
| Products priced per month and per serving, 3 bullets each | "What does it cost me a day, and what do I get?" |
| "As featured in" | "Is this a real company?" |
| Welcome kit with a struck-through value | "What arrives in the box?" |
| Verified reviews + trial percentages | "What will I feel?" |
| NSF / third-party tested / clinical trial | "Is it safe and real?" |
| Scientific advisory board | "Who stands behind the formula?" |
| Founder letter | "Why does this exist?" |
| Promise block: risk-free, cancel anytime | "What if it doesn't work?" |
| Footer "Learn": ingredients, quality, comparisons, ambassador program, refer a friend | "Where do I go deeper?" |

They can say "22,104 reviews", "NSF Certified for Sport" and "clinical trial" because they have them. We have none of those, and our tests already forbid inventing them. So the plan is: **answer the same twelve questions, with what is true for Upward.**

## Our world, stated plainly

- Who buys: adults 35–65 who already watch a number (blood pressure, blood sugar, cholesterol, energy, urinary comfort, men's vitality) and want one bottle for it, not a cabinet. Plus Brand Partners who use the products and share them.
- What we sell: nine focused formulas, $30 for most (60 capsules, 30 days = **$1.00 a day**), packs, routine savings (5 / 10 / 15 %), 30-day money-back, free shipping over $100.
- What is true today (from the carried-over data): **1,701 Brand Partners**, 84 customers, **1,685 orders from 402 buyers between Nov 2023 and Dec 2025**, all in USD. Zero approved reviews, zero lab reports, zero income-disclosure figures, zero testimonials on file.
- Voice: plain, specific, warm. Structure/function wording only ("supports healthy blood pressure already within the normal range"). Never "clinically proven", "doctor-formulated", "NSF", "third-party tested", "made in the USA". The label is the proof, so we show the whole label.

## The twelve blocks, Upward version

| # | Block | Upward version | Source of truth | Status |
|---|---|---|---|---|
| 0 | Header band | Lighter gold `#d2a74d` (ink text) instead of `#b8862b`, which reads brown | theme token | **Build on go** |
| 1 | Offer bar | "First order: free shipping + 10 % with code WELCOME10 · 30-day money-back" | Admin > Offers (code), Admin > Switches (guarantee) | Build; owner confirms the welcome offer |
| 2 | Hero | Benefit headline (done) + **one real Brand Partner quote with name, city, year joined** + 3 ticks: 30-day money-back · the full label up front · free shipping over $100. Star line appears automatically once 10+ approved reviews exist. | reviews table; quote supplied by owner | Build the slot; owner supplies 3 quotes (phone calls to 3 partners) |
| 3 | "Shared by people who take it" strip | Live numbers: **1,700+ Brand Partners · orders shipped since 2023 · 9 formulas · $1 a day**. No celebrities, no invented press. | counts from the database, cached daily | Build (no owner input) |
| 4 | Product cards | Price **per day** under the price ("$30 · $1.00 a day"), 3 bullets: what it supports, the 2–3 key ingredients, "60 capsules, 30 days". Routine saving line stays. | product description "Core ingredients" section, prices | Build |
| 5 | Starter Pack as our welcome kit | A value box: what is inside the Starter Pack, each bottle's single price struck through, the real saving. Nothing free that isn't. | packs table, prices | Build |
| 6 | Reviews wall | /m/reviews.php: every approved review, "Verified buyer" tag when linked to an order, filter by product. Empty state: "Reviews appear here as customers write them" + the review-request email 14 days after delivery. | m_reviews, order lifecycle flow | Build page + email; fills itself |
| 7 | Quality | Reframe /m/quality.php as **"The label is the proof"**: every ingredient and dose per capsule, warnings, who should ask a doctor first. Batch lab reports publish here when added. | product labels; COAs | Page exists; owner gets COAs/GMP certificate from the manufacturer |
| 8 | Instead of an advisory board | **Ingredient guide** (/m/ingredients.php): all nine labels on one page, each ingredient in one plain sentence with a public reference (NIH Office of Dietary Supplements fact sheets). Optional later: one paid reviewer (pharmacist or registered dietitian) → "Reviewed by …" line. | labels + NIH ODS | Build the page; reviewer is an owner decision (~$200–500) |
| 9 | Founder note | "A note from the founder" on Our Story: why nine bottles, Irving TX, who it's for, the guarantee in the founder's words. | 6 facts from the owner | I draft from the facts; owner approves |
| 10 | Promise block | "Feel the lift or get your money back" with the real terms. Suggest raising 30 → 60 days (IM8 does 90; it is a switch). | Admin > Switches `money_back_days` | Build the block; owner decides 30 or 60 |
| 11 | Footer "Learn" | Ingredients · Quality & lab reports · Reviews · How to choose (by goal) · Brand Partner program · Income disclosure · Refer a friend · Track my order · Returns · Contact · WhatsApp · social links | pages above; handles from owner | Build; owner supplies WhatsApp number and social handles if any |
| 12 | Brand Partner program page | Public /m/partners.php: how partners earn in plain words (retail margin, the binary in one paragraph, when payouts happen), the income disclosure link, the agreement, "Become a Brand Partner" → setup. The income disclosure says honestly that the new program has no earnings history yet. | comp plan, m_income_disclosure_statements | Build (FTC: no earnings claims without data) |

Not copied, on purpose: celebrity ambassadors, "As featured in", clinical percentages, NSF, "replaces 16 supplements", comparison pages against named brands. Each would be a claim we cannot back.

## Home page order after this

Offer bar → Hero (benefit + partner quote + ticks) → Numbers strip → Goal chips → The line ($1 a day cards) → Starter Pack value box → Routine savings → Reviews (3 latest, or the empty-state line) → The label is the proof (3 ticks + link) → Founder note teaser → Promise block → Availability notices → Footer.

## Two waves

**Wave A, no owner input (I can start on go):** lighter band, per-day pricing, numbers strip, Starter Pack value box, reviews wall + request email, ingredient guide, partner program page + honest income disclosure, footer Learn section, promise block, quote slot in the hero (hidden until a quote exists).

**Wave B, needs the owner:** 3 partner quotes (name, city, year), 6 founder facts, COAs/GMP certificate from the manufacturer, welcome offer yes/no, guarantee 30 or 60 days, WhatsApp number and social handles, optional medical reviewer, and the six remaining people photos (image key or $1 OpenRouter credit).

## Built on 2026-10-12 (Wave A, from the signed label proofs)

- `database/seed/supplement_facts.php`: the nine Supplement Facts panels, label text, claims and seals, transcribed from the Vitalabs and Xuyi proofs. `database/seed/ingredients.php`: the ingredient guide (what / why / buzz / public reference).
- `m/inc/facts.php`: `supplement_facts()`, `facts_panel_html()` (the back of the bottle), `highlights_html()` (ingredient call-outs with the "people are asking" tag), `ingredient_guide_html()`, `label_text_html()`, `claims_html()`, `buzz_ingredients()`, `price_per_day()`.
- Product page: label claims as pills, "$1.00 a day at 2 capsules a day", the highlights, the Supplement Facts panel, every ingredient explained, suggested use, caution, the seals as printed, manufactured-for line.
- `/m/ingredients.php`: the ingredients people are asking about, then bottle by bottle. `/m/reviews.php`: the reviews wall (verified-buyer tag, product filter, honest empty state; the review-request email already runs 5–21 days after shipping). `/m/brand-partners.php`: the public program page with the plain-words list and the income-disclosure link.
- Home: numbers strip from the database (1,701+ Brand Partners · 1,685+ orders since 2023 · 9 formulas · from $1.00 a day), the buzz-ingredient chips, per-day price on every card. Our Story rewritten around what is true, with a founder-note slot (content page `founder-note`).
- Migration `20261012_034`: product text now matches the labels (GlucoseMax ingredients, MaxDetox 7-day program and gelatin capsule, OnFire 2 capsules and gelatin capsule, Thrive 42-fruit blend without the organic/lichen/vegan claims, PressBalance beetroot 100 mg); published products stay published.
- Header band lightened to `#d2a74d`, then to `#e4c272`.
- Round two, from IM8's ingredients page: `/m/ingredients.php` rebuilt in their pattern (dark hero, "On the label. On the record.", filters by bottle / purpose / A–Z, one card per ingredient with a picture, name + printed form, the benefit line, amount per serving in every bottle that carries it with Daily Value, expandable "About", FAQ, the nine bottles, a dark checks-the-boxes band). Ingredient pictures: drawn gold marks from 19 motifs (`m/inc/ingredient_icons.php`); a photo at `m/assets/ingredients/<key>.webp` replaces the mark automatically. Brand Partners moved out of the top nav into the footer (the store reads as a store). Home gets a dark ingredient band for the light/dark rhythm.

Still open from Wave B: partner quotes, founder facts, COAs, welcome offer, guarantee length, WhatsApp/social, medical reviewer, people photos. One label read to confirm on the physical bottle: PressBalance beetroot extract, 100 mg (the proof scan is small; the earlier info sheet said 200 mg).

## Round three, approved 2026-10-12: the band system

The home page is now built the way IM8 builds theirs: full-bleed bands, each in its own colour, content in a centred 1280px column, dark and light in turn. Top to bottom: dark announcement strip → gold nav → split hero (person photo / sand copy, partner-quote slot) → charcoal strip with the nine bottles ("The routine behind 1,701 Brand Partners") → "Start here" three featured cards on a sand gradient → serif numbers row → routine split (lineup photo / charcoal tier maths from the real routine tiers) → goal chips and the line → gold textured "The label is the proof" band with four printed doses → "ingredients people are asking about" photo grid → dark story/founder band over the macro → cream promise ("Feel the lift, or get your money back") → charcoal footer with the giant UPWARD wordmark and the FDA line in a box. Verified at 1280 and 375 wide; no horizontal overflow.

Photo slots waiting on OpenAI credit (~$6): 109 frame-filling ingredient photos (`gen_batch2.py`), people-holding-the-bottle shots via a mask edit that locks the real label, the hero portrait with the bottle.


## Round four, 2026-10-12: use the real estate

- The hero is now changing scenes (5.5 s crossfade, dots, pauses on hover, no auto-play under reduced motion). It reads `m/assets/people/hero-*.webp` first (people holding the bottles, once generated) and falls back to the people photos we have.
- The nine-bottle picture is gone. In its place: the product spotlight, one bottle at a time (bottle-and-box photo, line, "with…", three label claims, the headline ingredient with its printed dose, price and per-day cost, Add to bag, every-ingredient link), with arrows, product chips and a 7 s auto-advance. The routine tiers moved to a slim cream band under it.
- Round four, second pass (user: "no display of our products in the hero", "the doses band is one ingredient area, make it for different products", "the page jumps up and down on its own"): a bottle-and-box product card sits low on the right of the hero and changes with the scenes; the gold doses band now shows one headline dose per bottle, three bottles a page, paging every 6 s; the jump was the spotlight's `scrollIntoView` on its product chips scrolling the window — the chips now scroll inside their own row.
- PHP pinned to 8.5 (see the Dockerfiles); the suite and crawl were run on 8.5 before switching.


## Round five, approved 2026-10-12: the Learn section

- `/m/learn.php` (index) and `/m/learn.php?topic=<slug>` (article): 38 ingredient articles, 9 goal guides and the CellifeIQ story, 48 pages, from `database/seed/learn/*.php` merged by `database/seed/learn.php`; helpers in `m/inc/learn.php`. Each ingredient article: what it is, how the body uses it, what the research has looked at (hedged, PubMed/NIH links only), the forms and the one we use, who should ask a doctor first, the bottles that carry it with the printed amount, "the dose in context" beside the studied range, FAQs; Article + FAQPage JSON-LD. Goal guides: the goal in plain words, the basics, where the bottle fits, when to see a doctor, every ingredient of that bottle with its role.
- Wired in: Learn in the nav and footer; "Read the full story" on product-page highlights and ingredient-guide cards; home "asking about" cards link to the articles; sitemap lists every article; CellifeIQ leads the hero card, spotlight and featured three.
- Editable without code: a published content page with slug `learn-<slug>` replaces the story on that article. A "Reviewed by" line appears once the switch `learn.reviewed_by` holds a name (Admin > Switches) after a pharmacist or dietitian signs off.
- The free tier (Cerebras/OpenRouter) was tried for first drafts and failed on 3 of 4 batches (empty reply, 403, truncated JSON); the one batch that returned had wrong product facts (softgels, wrong bottle, wrong serving), so every article was written by hand against the label seeds.


## Round six, 2026-10-12: SEO, AEO and the internal link graph

User: "I don't see you backlinking anything to anything", "don't say 1,000 Brand Partners, say orders or users", "stop emphasising nine". Done:
- Public copy counts orders (1,685+) and customers (402+), never partners; the partner count lives only on the Brand Partner page. No "nine" anywhere a customer reads.
- `/llms.txt` and `/llms-full.txt` (served by `m/llms.php`, rewritten in `.htaccess`): the brand in one paragraph, every product with price and headline doses, every article, the policies; the full file carries every Supplement Facts panel and every article's text. `robots.txt` names the AI search and user-retrieval bots as allowed.
- Structured data: BreadcrumbList on product and Learn pages (Organization, Product, Article and FAQPage were already there); Article now carries dateModified from the seed file and the page shows "By the Upward label team · Updated <month>".
- Internal links: product page → goal guide + an article for each headline ingredient + "Bottles that go with this one" (products sharing a headline ingredient, else the line); Learn article → the goal guides for its bottles and same-section articles; shop goal filter → the goal guide; footer Learn column lists every guide and the flagship story, so every article is within two clicks of any page; the crawler checks llms files too.
- What code cannot do: external backlinks. Those come from Brand Partners' own sites and social, directory listings (Google Business Profile, Crunchbase, LinkedIn with the same positioning), press, podcasts and reviews. The site is now the kind of thing those links can point to.

## Round seven, 2026-10-12: the growth engine (Chase Chappell's playbook)

User: "Chase Chappell. He's the guy you need to go look for his stuff and watch", then the SEED quiz-funnel transcript. Read his published material (TikTok Shop Mastery outline, the Ecomm Breakthrough interview, his creative-testing system and LinkedIn posts); mapped every tactic to have / build / owner in `docs/GROWTH-PLAYBOOK.md`; wrote the creator and ad brief in `docs/CREATIVE-PLAYBOOK.md`. Built:
- **Admin > Growth numbers** (`m/admin/growth.php`, figures in `m/inc/growth.php`): orders, customers, AOV, orders per customer, repeat rate, revenue per customer, Smartship share, partner vs customer split, by month; the owner enters the cost to win a customer and gets LTV:CAC, the ceiling at 3:1, payback in orders and a verdict. On the carried-over data: 1,685 orders, 402 buyers, AOV $43.82, 58 % repeat, $183.67 per buyer, ceiling $61.22; customers alone are 89 orders / 37 buyers / $109.79 each.
- **Thank-you page**: "Complete your routine" now states the routine saving and Smartship (when on) in one line above the three bottles.
- **The routine finder rebuilt as SEED's quiz** (`m/quiz.php`, `m/inc/quiz_engine.php`, migration 035): seven questions with a branch per problem, the result built from the label (doses, claims, per-day price), the objection answered, the pairing bottle, the guide link; answers kept with UTM; Lead pixel event carries problem and objection; `quiz_followup_v1` emails non-buyers a day later with what they told us; the answer counts sit on Growth numbers.
- Tests: `tests/growth_integration_test.php` (20 checks) and `tests/quiz_integration_test.php` (25 checks).

## Round eight, 2026-10-13: the hero highlights one ingredient at a time; prices follow the visitor

User: "there should be no dropdown for US dollars or naira, price is by location like Amazon" and "the hero should be changing, highlighting the different ingredients: CellifeIQ, glutathione, nattokinase". Done:
- The hero rotates one bottle every six seconds: product name and line, the headline ingredient with its printed amount as the big line ("Glutathione, 465 mg.", "Nattokinase, 2,000 FU."), one sentence on what it is and the label claim, the bottle card with the same ingredient and amount, the CTA "See <bottle>", dots to jump, pause on hover, no rotation under reduced motion, no scroll jump on load. "Feel the lift, every day." stays as the kicker (and the h1). Every figure is read from the labels (`product_highlights` + `ingredient_amount_in`).
- The currency picker is gone from the footer. The price country is the signed-in partner's country, else the visitor's location (a CDN header such as Cloudflare's CF-IPCountry, else the IP-to-country list), else the default. The list now loads itself: `m/cron.d/70-geoip.php` fetches the free DB-IP monthly file when the list is missing or older than 35 days (at most one try a day; `GEOIP_SOURCE_URL=off` for a site always behind a CDN); the import (`bin/geoip-lib.php`) stays outside the web tree; the footer credits DB-IP while a list is loaded (CC BY 4.0). `?shop_country=` still works for partner links and tests.
- Tests: `tests/geoip_integration_test.php` (21 checks: import, IPv4/IPv6 lookup, CDN header wins, naira for Nigeria and dollars for the US without choosing, unknown falls back, monthly refresh with back-off, no picker, no schema work in the web tree); brand test pins the rotating hero and the absence of a picker.

## Round nine, 2026-10-13: the customer is the subject of every sentence

User: "you have written our ad copy in a very negative, self-defeating, passive voice", then adipromin.com and umzu.com to read end to end, then "approved, get it right". What was learned (UMZU: verb first, you second, an outcome line under every product name, proof numbers under the logo on every page, a quantity ladder with subscription selected by default, a discount for the email, the no-list aimed at fillers and pharma; Adipromin: the clinical proof as the whole site) and what changed:
- `database/seed/outcomes.php` + `product_outcome()` / `goal_line()` in facts.php: one promise, one outcome and one lead per bottle, one line per goal, written from the printed claims (the test refuses disease and treatment words). The hero says "Feel like yourself again.†" with the 465 mg as the proof line; every tile, strip card, featured card and product page carries the outcome under the name; the goal chips carry a benefit line.
- A trust strip under the nav on every page (orders shipped when 100+, the guarantee, the routine tiers, free shipping), the welcome pill in the top strip, the guarantee shown once.
- The product page sells a supply ladder (1, 2, 3 bottles priced by the routine tiers) with Smartship selected first and four reasons under it, "Start my Smartship", and a guarantee box.
- The welcome offer: migration 036 adds first_order_only to promo codes and creates WELCOME15 (15%, first order only, refused once the email has a paid order, in the bag and at checkout). The switch value WELCOME_OFFER_CODE names the code; the footer, the exit popup and the quiz email step offer it; lead.php hands it back; the welcome email leads with it.
- The quiz: "Stop guessing. Get the one bottle built for you.", the email step with the offer and a skip link (no email, nothing stored about the person), sending is the opt-in. The objection answers no longer apologise.
- The bag says the next saving as an action; the upsell strip is "People pair it with"; the story block is "One bottle. One job. The whole label."; the welcome series and the quiz follow-up lead with the promise and name the bottle.
- Tests: `tests/welcome_offer_integration_test.php` (20 checks), brand test pins the voice. Owner decisions left open: a larger Smartship saving than 10% and free shipping on Smartship (UMZU does 20 to 30% and free US shipping); the percent on WELCOME15 is edited in Admin > Promos.

## Round ten, 2026-10-13: everything a premium store carries (UMZU, every page)

User: "check all their website, the things I have is not the exhaustive list". The whole of umzu.com (885 pages) was crawled and inventoried: header, footer, every policy and utility page, the product page, the cart drawer, the widgets. What we did not have, now built:
- **Legal and trust lines on every page**: the FDA box now also says results are not guaranteed and individual results vary, and carries the physician warning; the street address is off customer pages (it stays in the policies and in every email, as CAN-SPAM asks; the Supplement Facts panel keeps the distributor line because that is the printed label).
- **Policy pages** (built in, editable in Admin > Content): Proposition 65, Your privacy choices (CCPA), Notice of financial incentive (required once an email earns a discount), Promotional details (the welcome code's terms), Accessibility. Footer: a Legal column and the bottom row Refund policy · Shipping policy · Terms · Privacy · Prop 65 · Contact.
- **Chat widget** on every storefront page: quick answers (quiz, shipping, returns, track, FAQ), a message to the support inbox (`m/chat.php`, same checks as the contact form), WhatsApp when a number is set in Site settings.
- **Phone bottom nav** (Home · Shop · Find · Bag · Account), **back-to-top**, **search suggestions** (the bottles and the quiz) under the search box, **"Start here"** as the first nav item (their "Get Started").
- **As seen in** band: Admin > Press logos (upload, link, order, show/hide); the band appears only while a logo is on. **Simple to trust. Simple to take.** band (their "Easy to trust / use / understand / love", written for us). **Social icons** in the footer from Site settings.
- **Product page**: "How to take it" in three steps from the label, a per-bottle question list (label directions, medication caution, the goal guide's questions, the guarantee), "Verified buyers. Individual results vary." on reviews.
- **Bigger cards**: three per row with the name in the display face, the box photo on hover, the outcome line under the name. **Smartship** has its own page (`m/smartship.php`). **Checkout** names the card statement and links the three policies.
- Not copied, on purpose: the ten-minute cart countdown (not true for us), HSA/FSA via Truemed and a points program (owner decisions), the advertorial claim level.

## Round eleven, 2026-10-13: the tile tells you, the blog, the story, the rest of the pages

- **The tile reveal** (UMZU's pattern): hovering a product card slides the bottle aside and shows the promise line, the first three label claims as gold-dot bullets, and an Add to bag button. Touch screens get the plain card; the information is on the product page.
- **All nine bottles on sale**: MaxDetox, Thrive and OnFire are published with their real prices and 100 units each; the six Shandong bottles start at 500 (`bin/launch-prepare.php` per-SKU targets; `tools/dev_seed_lineup.php` for demo databases).
- **Contact leaves the header** (footer, chat widget and the contact page keep it). **Blog** takes the Learn slot: `m/blog.php` collects the latest posts, the goal guides, the flagship story and the ingredient articles; `m/feed.php` is the RSS feed; both are in the sitemap.
- **Press & media** (`m/press.php`): boilerplate, facts, bottle photos, the wordmark, and what to link to. This is the code side of backlinks. The rest is an owner job: send the press page to the people who write about supplements, answer HARO/Qwoted requests, get the Brand Partners to link their pages here, list the company in the Texas business directories, and publish a guest article a month. No software earns a backlink by itself.
- **Our Story** now carries the mission (easy to find, easy to trust, easy to keep taking), six things we will not bend on, how a bottle gets made in five steps, and how the team works.
- **The rest of the static pages**: the challenge pages wear the Upward palette (charcoal, gold, sand) instead of the old blue and orange, with headlines about the routine rather than "weight goals"; Packs, Quality, Contact and FAQ get headlines that say what the page does for the reader.

## Round twelve, 2026-10-13: a real blog, real packs, and what Seed does that we can copy

- **The blog is a blog now** (user: "do you know what a blog is?"): `m/blog.php` is a dated list of posts, newest first, one big card for the latest, a category row with counts, pagination, and a post page with the byline, the date, the reading time, the picture, the bottle the post is about (with Add to bag), related posts, older/newer links, BlogPosting data and the FDA line. Posts are written in Admin > Content > Blog posts (category, author line, picture, bottle). `m/news.php` sends old links to the blog. The feed carries the posts. The goal guides and ingredient articles stay under Learn and are linked from the bottom of the list.
- **Twelve posts are seeded** (`database/seed/blog_posts.php`, migration 039), one a week from July 27 to October 12, every amount from the printed label, structure/function language only, and the content test refuses disease words in any seeded post. The free-tier drafts came back at 230 words with drug claims ("reduces platelet aggregation", "modest reductions in systolic pressure"), so the posts were rewritten by hand. Two honest lines are in there on purpose: GlucoseMax and CellifeIQ hold fifteen servings, and MaxDetox, OnFire and Thrive carry a proprietary-blend line.
- **Packs are real objects** (user: "your packs are wrong quantities and prices"): a pack has contents (`m_pack_items`, Admin > Products on the pack: how many of each bottle), it is on sale only while every bottle in it is in stock, its stock is its bottles' stock, a paid pack takes the bottles out of stock (all three stock paths and the refund restock expand a pack), the order line names the bottles, and the product page lists what is in it with "bought one by one" struck through. The demo packs are priced from the routine tiers (two bottles 5% off, four or six 15% off); the owner sets the real packs in admin.
- **Built from Seed, 2026-10-13 (user: "I told you to look at Seed and implement most of what they have combined with what we already have")**: the home now runs hero → **the line as cards** (Seed's product cards: one white card per bottle on a cream band, the bottle on its own tint, the Flagship badge on CellifeIQ, the goal as eyebrow, the job line, "From $27.00 with Smartship", a Shop now button, arrows, then Shop the line / the quiz) → **Bundle + save** (Seed's duo card: the smallest pack on sale with its bottles and "$57.00 instead of $60.00 bought one by one"; nothing shows until a pack with contents is on sale) → Why Upward → the numbers → **the flagship explained** (Seed's capsule pattern: the CellifeIQ label photo, "A lot of labels say 'with glutathione'. Ours says how much: 465 mg", three callouts read from the label rows, the stats 31 ingredients / 465 mg / 2 capsules a day, Get CellifeIQ and Read every line) → the routine tiers → goals and the full grid → the proof band → the rest. The old dark strip, the three "Start here" cards and the nine-slide spotlight are gone; they repeated the same bottles three times. The product page gained Seed's **"What to expect" timeline** (days 1 to 7, weeks 2 to 4, day 30, with the money-back line) and **"How it compares"** (the bottle next to "a typical bottle on the shelf": amounts printed vs a proprietary blend, the headline ingredient's amount vs "with glutathione", the label on the page vs on the box, a guide per ingredient, the guarantee, Smartship), shown only for bottles with no blend line. Phones see the three label claims under each card because there is no hover.
- **What Seed (seed.com) does that we should copy, and what we should not.** Seed sells four products and spends every page proving one of them. Copy: the benefit timeline on the product page ("7 days: bloating, 2 weeks: regularity, 4 weeks: skin, 3 months: whole body"), which we can do honestly as "what to expect by week" from the label and the studies; the comparison table ("DS-01 vs other probiotics") as "Upward vs the shelf" (printed amounts vs blends, label on the page vs not, lab report vs none); the "tested for" strip (allergens, heavy metals, glyphosate, Prop 65) once our batch reports exist; the Science page as a five-step process with named advisors (we have the steps on Our Story; the advisors are an owner hire); the subscription-first product page ("30-day supply delivered monthly, pause or cancel anytime") which Smartship already is and should lead with; the welcome kit for the first order (a printed label card and a routine card, cheap); the review count and the topic chips. Do not copy: "clinically validated" and "relieves bloating" claims we have no trial for, the refillable glass jar system (packaging cost), or a quiz that gates the shop. Seed's trust comes from one source: they show their work. Ours is the printed label; every page should keep leading with it.

## Round thirteen, 2026-10-14: the redesign, steps one to three (approved plan: docs/REDESIGN-PLAN.md)

- **The design layer** `m/inc/upward.css` loads last and wins. DM Sans (300 to 600) and DM Mono replace Nunito Sans and Fraunces; the canvas is linen #fbf9f4, charcoal #1c1a16 is the only deep colour (bands, buttons), gold marks and never fills, pill buttons, 96px sections, headlines never bold, mono uppercase labels. The old sheets stay underneath and are overridden rule by rule; `:not(#_)` wins the specificity fights.
- **The header** is Seed's frame: a 36px strip (offer pill, the quiz link, free shipping), a 60px sticky bar (logo, Shop with a menu of the goals, the line and the rest, Science, Blog, search behind an icon, Sign in, Get started, bag), a hamburger panel on phones, the UMZU trust strip beneath. **The footer** is light, seven columns, mono headings, legal depth kept.
- **Home**: hero at 48px light, the rotating bottle line under it, one pill ("Get CellifeIQ · $30") and a text link (the quiz), the product card over the photo; the line as white cards on a charcoal band; the proof band as a statement on linen; shop by goal as tinted tiles with the bottle. **Product page**: Seed's frame (sticky gallery on sand) with UMZU's buy box (ladder with Save badges, Smartship box with ticks, one-time row, full-width pill, guarantee card), claims as tiles, ingredient accordions opening with the milligrams, a sticky bottom buy bar on phones.
- **The bag drawer** opens on Add to bag anywhere (`/m/add.php?ajax=1` returns the count and `cart_drawer_html()`, whose numbers are `cart_compute()`'s); the bag page stays. Its own test: `tests/drawer_integration_test.php`.
- **Science** = `m/standard.php` (five numbered steps, the reports as published, what to check before you pay, an advisors slot via content page `advisors`); the quiz, shop (quiz card at the end of the grid), blog and story take the tokens.
- Step four remains: the long tail of pages, emails, a speed pass, and the brand test rewrite that pins the rules. Photography in real settings is still the owner's errand.

## Round fourteen, 2026-10-14: the home page is Seed's structure (user: "this website does not feel like Seed at all... go do the Seed design")

- Styling the old layout was not enough. The home is now seed.com's section order at seed.com's sizes: bright gold strip → header over a full-bleed photograph, copy left, one bottle at a time in a card on the right (hero 820px) → dark band with the line as four sand cards (badge, goal pill, name, outcome, bottle, Shop now, "Starting at") → bundle or routine tiers beside a photo collage (pack.jpg big, three pack photos small) → the flagship in a dark panel over the ingredient macro (callouts, 31 / 465 mg) → the statement beside a picture with three printed amounts → the numbers (and reviews when they exist) → the latest posts as four tiles → two closing cards (the story photo, the promise). The goal grid, product grid, tiers band and spotlight left the home; the Shop menu carries the goals.
- "You're not using our gold": the deep bronze #3b2a0a now plays Seed's green (ink, buttons, dark bands), bright gold #ecd27a plays their bright green (strip, badges), gold-d marks the eyebrows. Linen canvas, sand tiles, bottles blended into the tint.
- **Every bottle has its own place** (user: "each individual product has to have a section... exactly like Seed"): after the flagship panel, the home carries seed.com/products' layout exactly: a dark band, one wide card (the flagship, with its lead line) beside a photo card that asks "Is CellifeIQ the right bottle for you? Take the quiz", then every other bottle as a horizontal card, two to a row, bottle left and copy right (goal pill, name, outcome, Smartship price with the one-time price struck, Learn more pill, Add to bag link). Bottle photos blend into the sand with mix-blend-mode: multiply; a brightness filter breaks the blend, so none is used.
- Product page below the fold follows Seed's order: the label line by line → what to expect and how it compares → how to take it and the questions → details → reviews.

## Verdict

IM8 sells trust in layers; we can build ten of their twelve layers from what is already true, and the two we can't (celebrities, clinical trial) are not what makes a $30 bottle sell. Confidence that Wave A lifts conversion versus today's page: high. Confidence it matches IM8's numbers: none, and it shouldn't claim to.
