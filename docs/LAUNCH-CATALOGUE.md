# Launch catalogue

**Six products, all from Shandong Health, all 60 capsules, one price.**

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
| Customer, one-off (retail) | **$30.00** | ₦45,000 |
| Customer on Smartship, 10% off retail | $27.00 | ₦40,500 |
| Brand Partner, placed for them (member) | **$25.00** | ₦37,500 |
| Brand Partner, own order online, 5% off | $23.75 | ₦35,625 |
| Brand Partner on Smartship, 10% off | $22.50 | ₦33,750 |

Every bottle carries **25 PV / 25 BV**, however it is bought. Commission is paid at the
country commission rate (Nigeria ₦1,000 per $1), so one bottle is ₦25,000 of commission
volume in Nigeria.

In the database: `price` and `rp` = $30.00 retail, `dp` and `wholesale_price` = $25.00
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

## Product photography and label text (2026-10-10)

Pack photography supplied by the owner is in `m/assets/products/`: `<name>.jpg` (bottle and box, square) for all six,
`<name>-info.jpg` (the full information sheet, shown under "Product details") for CardioFlow, PressBalance,
CellifeIQ, UroBalance and PrimeMax, and `lineup.jpg` (the six bottles). A photo uploaded in Admin > Products still wins.

Label text for all six is in migration `20261010_028`, written from the information sheets, placed only on draft
products. It goes live only through Admin > Products > Publish. Printed on the packs: PressBalance 60 capsules (30
servings), CardioFlow 60 (30), UroBalance 60 (30), PrimeMax 60 (30), GlucoseMax **30 (15)**, CellifeIQ **30 (15)**.

**Open items for the owner before publishing**
1. **GlucoseMax vs GlucoBalance.** The information sheet supplied is headed "GlucoBalance" (navy, 60 capsules); the
   pack photo and six-bottle picture say "GlucoseMax" (green, 30 capsules). The GlucoseMax text uses that sheet's formula
   and the photo's 30 capsules. Confirm they are the same formula. The GlucoBalance sheet image is NOT used on the site.
2. **Claims that need sign-off** (all are on the sheets): CellifeIQ "stem cell vitality", "cellular regeneration" and
   "healthy aging"; PressBalance and GlucoseMax blood pressure / blood sugar wording; UroBalance and PrimeMax
   prostate and hormonal wording. Pack art also carries "GMP certified facility" and "third-party tested" icons: the
   certificates must exist before launch.
3. **Not supplied:** directions and warnings for five products (GlucoseMax has directions), supplement-facts panels, and
   the amount per serving for several ingredients.
4. **Not used:** MaxDetox, Thrive and OnFire (out of the line; the MaxDetox and Thrive art also says "Made in USA"),
   and the "Natural Wellness Study Interest Registry" flyer (it presents sales leads as a research study; do not use it).
5. SKUs still read "-60" for GlucoseMax and CellifeIQ although they are 30-capsule bottles; harmless, rename only
   with the catalogue approvals.
