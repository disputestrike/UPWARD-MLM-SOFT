# Launch catalogue

**Six products, all from Shandong Health, all 60 capsules, one price.**

> **Prices changed on 2026-11-26** (migration `20261126_050`): retail is **$39.99** for the six launch bottles, MaxDetox $34.99, OnFire and Thrive $49.99 (member price $40.00 each). No product is above $49.99. Member price ($25.00) and PV/BV for the six are unchanged. Every US order ships free. The older figures further down this page are kept as the record of the launch plan.
>
> **Nigeria keeps its earlier prices** (migration `20261126_051`, table `m_product_country_prices`): retail $30.00 for the six launch bottles, MaxDetox $35.78, OnFire $69.90 / member $45.25, Thrive $79.90 / member $55.23, converted at the sales rate.
>
> **Nine bottles are on sale**, not six: MaxDetox, OnFire and Thrive were brought back by migration `20261010_028` and `bin/launch-prepare.php` publishes all nine on deploy. The line below that calls them retired is out of date. Packs are created in Admin > Products.

| Product | Owns one outcome | SKU |
|---|---|---|
| PressBalance | Healthy blood pressure and vascular tone | `UPW-PRESSBALANCE-60` |
| GlucoseMax | Healthy blood sugar (the pair to PressBalance) | `UPW-GLUCOSEMAX-60` |
| CardioFlow | Heart health and circulation | `UPW-CARDIOFLOW-60` |
| CellifeIQ | Antioxidant, cellular defense | `UPW-CELLIFEIQ-60` |
| UroBalance | Urinary tract and bladder comfort | `UPW-UROBALANCE-60` |
| PrimeMax | Men's vitality | `UPW-PRIMEMAX-60` |

Names: **RepairDaily** was the working name for CellifeIQ and is not a separate product.
**PrimeMax** is the product the supplier quotes call VitaMale. **GlucoseMax** replaces the
name GlucoBalance. The brand platform PDF still uses GlucoBalance and VitaMale and needs
updating.

Everything else is retired: Max Detox, Onfire, Thrive (60ct and 30ct), every bundle, the
devotional, the course and the old enrollment pack.

Migration: `database/migrations/20260925_012_launch_catalogue.php`.
Test: `tests/launch_catalogue_integration_test.php`.

---

## Price — US dollars, the plan's base currency

| How it is bought | Per bottle | Nigeria at ₦1,500 sales rate |
|---|---:|---:|
| Customer, one-off (retail) | **$39.99** | ₦59,985 |
| Customer on Smartship, 10% off retail | $35.99 | ₦53,987 |
| Brand Partner, placed for them (member) | **$25.00** | ₦37,500 |
| Brand Partner, own order online, 5% off | $23.75 | ₦35,625 |
| Brand Partner on Smartship, 10% off | $22.50 | ₦33,750 |

Every bottle carries **25 PV / 25 BV**, however it is bought. Commission is paid at the
country commission rate (Nigeria ₦1,000 per $1), so one bottle is ₦25,000 of commission
volume in Nigeria.

In the database: `price` and `rp` = $39.99 retail, `dp` and `wholesale_price` = $25.00
member, `points` = `bv` = 25.

**What the software does today:** the storefront sells everyone at `price` ($30) and prints
dollars. Member pricing, the online and Smartship discounts, and naira display are **not
built** — they need the Country Management layer (sales rate, commission rate per country)
and a price-by-channel rule in the cart.

## Supplier cost

Source: Shandong Health proforma invoice **H20260730-S** (2026-07-30, $6,500, FOB Qingdao,
500 bottles each) and quote H20260729-S.

| Product | FOB per bottle | Landed (×1.75) | In naira at ₦1,450 |
|---|---:|---:|---:|
| CardioFlow 60ct | $3.00 | $5.25 | ₦7,612 |
| CellifeIQ 60ct | $3.00 (quote) | $5.25 | ₦7,612 |
| PressBalance 60ct | $3.00 | $5.25 | ₦7,612 |
| PrimeMax 60ct | $3.00 | $5.25 | ₦7,612 |
| UroBalance 60ct | $2.00 | $3.50 | ₦5,075 |
| GlucoseMax 60ct | **no quote on file** | — | — |

Landed = FOB × 1.75 (freight, 20% duty, 7.5% VAT, clearing) — an estimate until the first
shipment clears. Supplier cost is not stored in the product table.

**Two things to fix with the supplier before paying the balance:**

1. **The proforma orders CellifeIQ in 30-capsule bottles at $2.00**, not 60. At two
   capsules a day that is a 15-day bottle sold at the same price and PV as a 30-day one.
   The 07-29 quote offers 60 capsules at $3.00 — changing the line adds $500 to the order.
2. **GlucoseMax is not on the proforma or any quote on file.** It is half of the launch
   wedge (PressBalance + GlucoseMax). It needs its own quote and order.

## Stock

From the last production dump (2026-04-24). The legacy catalogue has **two CellifeIQ rows**:

| Row | Product | Units on record | What the migration does |
|---|---|---:|---|
| 28 | CellifeIQ, $34.50 / 30 BV (the 60-capsule bottle) | 4,394 | Becomes the launch CellifeIQ. Keeps its stock and photo. |
| 31 | CellifeIQ, $18 / 15 BV (the 30-capsule bottle) | 5,005 | Retired, **stock count kept**. Re-publish it as "CellifeIQ 30ct" at half price and half PV if the 30-capsule Shandong order goes ahead. |
| 3, 29 | Max Detox 60ct / 30ct | 158 / 147 | Retired, stock count kept. |
| 7, 33 | Onfire 60ct / 30ct | 225 / 128 | Retired, stock count kept. |
| 10 | Thrive | 232 | Retired, stock count kept. |

Retiring hides a product (status off, publication "retired") but never zeroes its stock or
deletes the row, so inventory stays reconcilable until it is sold through or written off.
The CellifeIQ units on record are the **old formula**. The Shandong CellifeIQ is a revised
formula (the "CellifeIQ v2" RFQ), so decide whether old stock sells under the same name and
label. Verify all of it physically: where it is and its expiry dates.

The five new products start with **zero stock**; enter stock when the Shandong order lands.

## Getting a product onto the website

The migration leaves all six as **drafts**. Nothing is published by code. For each product,
in **Admin → Products** (`/m/admin/products.php`):

1. Open the product, upload its photo, write its label copy (ingredients, directions,
   warnings, NAFDAC number) and set **Category** to its goal (for example
   `Healthy Blood Pressure`). The card on the homepage and shop shows the first sentence of
   this description, so write it as approved label copy.
2. Enter stock.
3. Click **Publish**. In production this requires the environment references
   `PRODUCT_APPROVAL_REF`, `CLAIMS_APPROVAL_REF`, `PRICING_APPROVAL_REF` and
   `FULFILLMENT_APPROVAL_REF`, plus price, BV and stock above zero.

Until a product is published the homepage and shop show it as a **Coming soon** preview
with a labelled bottle drawing — never another product's photo — and no product claim. No
health claim is written in code: every claim comes from the product's own approved
description, which is published only with `CLAIMS_APPROVAL_REF` set.

A product added later follows the same path: **Add product** → draft → photo, copy,
Category, stock → **Publish**. It appears in the shop and on the homepage automatically.
Setting Category to one of the six goals (Healthy Blood Pressure, Healthy Blood Sugar,
Heart & Circulation, Antioxidant Support, Urinary Comfort, Men's Vitality) puts it under
that goal's filter; a new goal needs one line in `$GOAL_LABELS` in `m/inc/lib.php`.

## Still open

- **NAFDAC registration per product** — the real critical path for Nigeria.
- **Claims review** for PressBalance and GlucoseMax (blood pressure and blood sugar are the
  highest-risk claims in the range). Site copy is structure/function only, with the FDA
  disclaimer; it still needs sign-off.
- **"Made in USA" must never be used** for these products. It has been removed from the
  campaign landing template.
- **Packs** (Starter / Standard / Premium) are not products yet. Add each as a product in
  admin once its contents and price are final; the Packs page lists them automatically.

## The nine products (updated 2026-10-10)

On 2026-10-10 the owner brought MaxDetox, Thrive and OnFire back into the line next to the six newer formulas, and
confirmed that all claims are approved. This replaces the earlier "six only" rule.

| Product | Goal | Pack | Price (retail / member) | Stock on record |
|---|---|---|---|---|
| PressBalance | Blood pressure | 60 capsules, 30 servings | $30 / $25, 25 PV | none yet |
| GlucoseMax | Blood sugar | 30 capsules, 15 servings | $30 / $25, 25 PV | none yet |
| CardioFlow | Heart | 60 capsules, 30 servings | $30 / $25, 25 PV | none yet |
| CellifeIQ | Antioxidant | 30 capsules, 15 servings | $30 / $25, 25 PV | 4,394 of the **old formula** |
| UroBalance | Urinary | 60 capsules, 30 servings | $30 / $25, 25 PV | none yet |
| PrimeMax | Men's vitality | 60 capsules, 30 servings | $30 / $25, 25 PV | none yet |
| MaxDetox | Cleanse | 60 capsules | $35.78 / $25.19, 15 PV | 158 |
| Thrive | Daily nutrition | 60 capsules | $79.90 / $55.23, 40 PV | 232 |
| OnFire | Metabolism and energy | 60 capsules | $69.90 / $45.25, 30 PV | 225 |

MaxDetox, Thrive and OnFire keep the prices, PV and stock they had in the old catalogue (their 30-count variants stay
retired). The six newer formulas share the flat $30 / $25 / 25 PV. Confirm whether the three should move to the same price.

**Pictures** (`m/assets/products/`): `<name>.jpg` is the bottle alone, cut out on pure white (800 x 800), and is the main picture
everywhere; the page lets the white disappear into whatever it sits on, so there is no panel behind the bottle. `<name>-pack.jpg`
is the bottle with its box, also cut out on white (second picture, six products), `<name>-info.jpg` the full information sheet (shown under "Product
details", five products), `lineup.jpg` the nine bottles together, `pack.jpg` the group picture shown for any pack that has no
photo of its own. A photo uploaded in Admin > Products always wins; a photo carried over from the old system never beats these
for the nine products. New photos: replace the files, keep the names, and keep the bottle on pure white (a test checks the corners).
Picture URLs carry `?v=<file change time>`, so a replaced file is fetched again by visitors who saw the old one.

**Text** is in migration `20261010_028`, as drafts: GlucoseMax's approved directions (2 capsules daily with food) for the
six newer formulas, each older product's own "Suggested use", the standard safety wording and the FDA statement on every
product. MaxDetox, Thrive and OnFire keep their original approved text. Text only lands on drafts, never on a published product.

**Going on sale:** Admin > Launch checklist. Enter the stock you hold, then "Publish all ready products". Publishing in
production needs the four approval references set on the server (PRODUCT, CLAIMS, PRICING, FULFILLMENT).

**Still to confirm**
1. CellifeIQ: the 4,394 units on record are the previous formula. Set the stock of the new formula before publishing.
2. GlucoseMax's text is from the sheet headed "GlucoBalance"; its pack and the line say GlucoseMax, 30 capsules.
3. The MaxDetox and OnFire labels list different ingredients (cascara, flaxseed, aloe; MCT, turmeric, coenzyme, L-carnitine)
   from their original approved text (fennel, psyllium; spirulina, amino acids). The original text is what is published.
4. Not supplied: supplement-facts panels and some amounts per serving. Add them in Admin > Products if wanted.
5. Not used: the "Natural Wellness Study Interest Registry" flyer (it presents sales leads as a research study).
6. SKUs read "-60" for GlucoseMax and CellifeIQ although they are 30-capsule bottles; harmless.
