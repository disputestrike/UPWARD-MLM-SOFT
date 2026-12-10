<?php
declare(strict_types=1);

/*
 * The product descriptions of the outcome pages (the nine pages the owner approved on 2026-12-08, "all approved -
 * proceed"), frozen with migration 20261208_097. Each bottle's builder adds its own entry, one bottle at a time:
 *   'text' => [SKU => the full new description]: the pitch first, "## What it supports" bullets, "## How the formula
 *             works" with "- **Title:** text" cards, then core ingredients, why, the label's directions word for word,
 *             "## Warnings" with the label caution word for word and the label's own closing line, and the FDA sentence
 *             (the format product_copy_parts() in m/inc/facts.php reads).
 *   'was'  => [SKU => [sha256, ...]]: every digest that bottle's text may hold now (trimmed, LF line ends): 064's text
 *             and every digest 064 accepted for it (database/seed/product_copy_064.php 'was'), and, for a bottle the
 *             live fixes changed, 095's text and every digest 095 accepted (database/seed/product_copy_095.php). Never
 *             the new text's own digest, so a second run finds nothing to change.
 * An empty seed changes nothing. The migration runs once, when all nine texts are in; until then it is not applied
 * anywhere. tests/product_copy_097_integration_test.php checks each entry against the digests above.
 */

$text = [];
/* CellifeIQ (approved 2026-12-08): 064's text with the approved first line as the pitch, the benefits of the approved
   page, the StemGen blend in the label's order, and the label caution word for word in Warnings. 095 did not change it. */
$text['UPW-CELLIFEIQ-60'] = <<<'TXT'
Two forms of glutathione, including Opitac®, the only one with FDA GRAS-notified status, plus NMN and a stem cell support blend, for radiant skin, steady energy and cell renewal.*

Every cell that uses oxygen makes superoxide as it works, and your body clears it in a chain of its own enzymes. Superoxide dismutase (SOD) goes first and turns superoxide into hydrogen peroxide. Glutathione peroxidase, an enzyme built around selenium, then uses glutathione to turn that peroxide into water. Used glutathione is recharged by an enzyme that runs on NADPH, which cells make from NAD+. Vitamin E guards cell membranes, vitamin C restores used vitamin E, and glutathione restores used vitamin C. Most glutathione supplements stop at glutathione itself. CellifeIQ was formulated to support every link in that chain, and that synergy is the idea behind the whole formula.*

It starts with glutathione in two forms. Opitac® is reduced L-glutathione, the active form your cells use. Mitsubishi Corporation Life Sciences makes it in Japan by yeast fermentation. In a double-blind trial run with Opitac®'s maker, men who took the maker's yeast-fermented glutathione daily for two weeks felt less fatigue and more vigor after an hour of cycling than on placebo. In a six-month randomized trial, reduced glutathione taken daily raised glutathione levels in blood and cells. Emothion®, from Gnosis by Lesaffre, is the crystalline form of S-acetyl-L-glutathione. An acetyl group on its sulfur is designed to protect it through digestion. Inside the cell, enzymes remove that group to release glutathione. Then the formula helps your cells make their own. NAC supplies cysteine, the building block that sets how much glutathione a cell can make. In healthy men, eight days of NAC raised glutathione levels. Selenium, 13.8 mcg as an amino acid chelate, powers glutathione peroxidase. In a 20-week placebo-controlled trial in adults with low selenium levels, every daily amount tested raised this enzyme's activity in the blood.*

From there, CellifeIQ backs your body's own defenses. TetraSOD® is Tetraselmis chuii, a marine microalga rich in SOD that Fitoplancton Marino grows in Cádiz, Spain. In a 14-day randomized crossover trial run with its maker, the maker's SOD-rich Tetraselmis chuii raised healthy men's muscle gene expression of NRF2, the switch for the cell's antioxidant enzymes. Genes for the enzymes that use and recycle glutathione rose too, and so did peak oxygen uptake. Sulforaphane from broccoli sprouts works the same switch. In a three-day study in healthy adults, it raised the expression of antioxidant enzymes in airway cells. Resveratrol joins them: in a six-week randomized trial in healthy adults, a Japanese knotweed extract rich in resveratrol cut free radical production by white blood cells compared with placebo. Curcumin comes bound to phospholipid and paired with black pepper. In people, each of these raised how much curcumin reached the blood. To keep the chain recharged, the NAD+ StemGen Blend brings NMN. It feeds NAD+, the coenzyme cells use to turn food into energy and the source of the NADPH that restores used glutathione. In a 60-day randomized trial in healthy middle-aged adults, NMN raised blood NAD levels. Yeast beta glucan, which immune cells recognize through a receptor called Dectin-1, joins vitamin D3, zinc and L-glutamine for immune health. Two capsules a day, with or without food.*

## What it supports
- Supports radiant, even-looking skin and collagen, with Emothion®, aloe vera and vitamin C*
- Supports steady cellular energy, with NMN for NAD+*
- Supports cell renewal, with NMN for NAD+ and AFA blue-green algae, the algae studied for stem cell release*
- Supports immune health, with vitamin D3, zinc, selenium and yeast beta glucan*
- Powerful antioxidant support, from Opitac®, Emothion® and TetraSOD®*

## How the formula works
- **Two Forms of Glutathione:** Opitac® reduced L-glutathione, the active form, plus Emothion® S-acetyl glutathione, built to protect glutathione on its way through digestion.*
- **Builds Your Own Supply:** NAC gives your cells cysteine, the building block they need to make glutathione, and selenium powers the enzyme that puts it to work.*
- **Supports Your Own Enzymes:** TetraSOD® and sulforaphane from broccoli sprouts support NRF2, the switch that turns on your body's own antioxidant enzymes.*
- **Energy + Immune Support:** NMN feeds NAD+, which cells use to turn food into energy. Vitamin D3, zinc and yeast beta glucan support a healthy immune response.*

## Core ingredients
- **Tri-Glutathione Antioxidant Blend**, 465 mg: the antioxidant chain. Opitac® reduced L-glutathione, Emothion® S-acetyl-L-glutathione, N-acetyl-L-cysteine (NAC) and TetraSOD® superoxide dismutase, with sulforaphane (broccoli sprout), resveratrol, quercetin, alpha lipoic acid, curcumin phospholipid, turmeric, moringa, cordyceps, milk thistle, grape seed, pomegranate, blueberry, schisandra, aloe vera, black pepper and nori.*
- **NAD+ StemGen Blend**, 455 mg: energy, renewal and immune health. Yeast beta glucan, astragalus root, NMN (beta-nicotinamide mononucleotide), AFA blue-green algae (Aphanizomenon flos-aquae), aloe polymannose and L-glutamine.*
- **Selenium (as amino acid chelate)**, 13.8 mcg (25% DV): the mineral at the core of glutathione peroxidase.*
- **Vitamin C (from acerola extract)**, 20 mg (22% DV), and **vitamin E (as d-alpha tocopherol)**, 5 mg (33% DV): vitamin C restores used vitamin E, and glutathione restores used vitamin C.*
- **Vitamin D3 (as cholecalciferol)**, 25 mcg (1,000 IU) (125% DV), and **zinc (as chelate)**, 10 mg (91% DV): immune health.*

## Why CellifeIQ
- Two forms of glutathione: Opitac®, the active reduced form, and Emothion®, an S-acetyl form designed to protect glutathione through digestion.*
- Every link of the antioxidant chain in one formula: TetraSOD®, NAC, selenium, vitamins C and E, alpha lipoic acid and NMN, each with its own job.*
- Ingredients studied in people, from glutathione and SOD-rich microalgae to NAC, NMN and selenium, each study linked to its PubMed record on this page.
- A 31-ingredient formula in two capsules a day, with every ingredient named on the label.

## Suggested use
Take 2 capsules once daily with or without food, or as directed by your healthcare provider. Each bottle holds 15 servings.

## Warnings
Not recommended for children under the age of 18 years. If you are pregnant, nursing or taking a prescription medication, or have a medical condition, consult a physician prior to using this product. Do not use if safety seal is broken or missing. Store in a cool, dry place. Not to exceed 30°C (86°F). Keep out of the reach of children.

30 capsules, 15 servings. Dietary supplement.

*These statements have not been evaluated by the Food and Drug Administration. This product is not intended to diagnose, treat, cure, or prevent any disease.
TXT;

/* OnFire (approved 2026-12-08): 064's story with the approved first line as the pitch, the approved benefits and the four
   How it works tiles under their approved band ("Four jobs. Two capsules. Zero caffeine."), then 064's core ingredients and
   why, the label's directions word for word, and the label caution word for word with the label's own closing line in
   Warnings (no "Stop use and consult...": the label does not print it). 095 did not change it. */
$text['UPW-ONFIRE-60'] = <<<'TXT'
Supports weight loss as part of a diet and exercise program, with fewer cravings and caffeine-free energy. Garcinia (50% HCA), niacin-bound chromium, gymnema, L-carnitine and MCT.*

OnFire supports weight loss as part of a diet and exercise program, and it follows the route your body already uses to turn food into fuel. Long-chain fats can only enter the mitochondria, the part of each cell that makes energy, on a carrier called carnitine. OnFire gives L-carnitine as L-carnitine tartrate, the form that raised muscle carnitine in healthy men in a 24-week randomized trial. Vitamin C, vitamin B6 and methionine come with it: the body uses all three to build carnitine of its own. MCT oil brings medium-chain fats that go into the mitochondria without the carrier, and choline helps the liver package fat and send it out.*

Carbohydrates get their own team. Chromium, as niacin-bound polynicotinate at 286% of the Daily Value, contributes to the normal metabolism of what you eat, with inositol, gymnema and cinnamon bark. Garcinia cambogia is standardized to 50% hydroxycitric acid (HCA), the acid that acts on citrate lyase, an enzyme in the pathway that turns extra carbohydrate into fat. CLA joins MCT oil on the fat side, and vitamin B6 supports energy metabolism.*

There is no caffeine in the formula. Take one capsule before breakfast and one before dinner, each with 8 ounces of water, alongside a sensible diet and exercise program. Two capsules a day bring 29 ingredients, and one bottle lasts 30 days.

## What it supports
- Supports weight loss as part of a diet and exercise program*
- Supports a satisfied appetite and fewer cravings, with chromium, gymnema and psyllium*
- Supports the body's use of fat for energy, with L-carnitine and MCT oil*
- Supports steady daily energy, with vitamin B6 and vitamin C, which contribute to the reduction of tiredness and fatigue*
- Supports normal macronutrient metabolism and healthy blood sugar levels, with chromium*

## How the formula works
- **Appetite:** Garcinia's HCA, chromium, gymnema and psyllium, for fewer cravings and fuller days between meals.*
- **Fat for fuel:** L-carnitine and MCT oil support your body's use of fat for energy, with CLA for body composition.*
- **Energy:** Vitamin B6 and vitamin C contribute to the reduction of tiredness and fatigue, with zero caffeine.*
- **Metabolism:** Niacin-bound chromium supports normal macronutrient metabolism and healthy blood sugar levels.*

## Core ingredients
- **Inositol**, 250 mg, **choline (as choline bitartrate)**, 100 mg, and **chromium (as chromium polynicotinate)**, 100 mcg (286% DV): support normal metabolism.*
- **Garcinia cambogia fruit extract (50% hydroxycitric acid)**, 100 mg: supports weight loss as part of a diet and exercise program.*
- **CLA**, 50 mg, **MCT oil**, 35 mg, and **L-carnitine (as L-carnitine tartrate)**, 12.5 mg: support the body's use of fat for energy.*
- **Vitamin C**, 30 mg, **bladderwrack**, 25 mg, **vitamin B6**, 12.5 mg, **turmeric (95% extract)**, 12.5 mg, **gymnema (25% extract)**, 12.5 mg, **coenzyme Q10**, 2.5 mg, and **GLA**, 2.5 mg.
- **Proprietary blend**, 315.5 mg: spirulina, L-phenylalanine, L-tyrosine, L-methionine, bromelain, psyllium husk, clove, allspice, kelp, juniper berry, buchu leaf, uva ursi, cinnamon bark, cranberry and grapefruit.

## Why OnFire
- Caffeine-free, and built on the body's own fuel pathways: L-carnitine and MCT for fat, chromium and inositol for carbohydrates.*
- L-carnitine as L-carnitine tartrate, with vitamin C, B6 and methionine, the nutrients the body uses to build carnitine of its own.*
- Garcinia standardized to 50% HCA, niacin-bound chromium at 286% of the Daily Value and 250 mg of inositol, in two capsules a day.
- Timed to two meals; 30 days in a bottle.

## Suggested use
2 capsules daily, preferably with meals, or as directed by a healthcare professional. For best results, take 1 capsule with 8 ounces of water before breakfast and again before dinner. This product should be used in conjunction with a sensible diet and exercise program.

Capsule: gelatin (bovine).

## Warnings
Do not exceed recommended dose. Avoid taking this product in conjunction with other dietary supplements which contain high levels of elemental chromium. This product is not intended for pregnant or nursing mothers or children under the age of 18. If you are diabetic, or have a known medical condition, consult your physician prior to taking this or any dietary supplement. This product is manufactured and packaged in a facility which may also process milk, soy, wheat, egg, peanuts, tree nuts, fish and crustacean shellfish. Keep out of the reach of children. Do not use if the safety seal is damaged or missing. Store in a cool, dry place.

*These statements have not been evaluated by the Food and Drug Administration. This product is not intended to diagnose, treat, cure, or prevent any disease.
TXT;

/* GlucoseMax (approved 2026-12-08): the approved first line as the pitch, then 095's story (the live fixes: chromium in
   the EU register's words, gymnema for the sweet tooth), the approved benefits and the four How it works tiles under
   their approved band ("One formula, four jobs, taken with one meal."), 095's core ingredients and why, the label's
   directions word for word, and the label caution word for word with the label's own closing line in Warnings. The
   approved tiles read "**Steady After Meals.**"; here "**Steady After Meals:**", the format product_copy_parts() reads. */
$text['UPW-GLUCOSEMAX-60'] = <<<'TXT'
200 mg of dihydroberberine, the better-absorbed berberine, with mulberry leaf, gymnema and benfotiamine, for steady sugar after meals, fewer cravings and steadier afternoons.*

After a meal, sugar makes a trip: from your gut into your blood, then from your blood into your cells, where mitochondria turn it into energy. GlucoseMax is built to follow that whole trip, with an ingredient chosen for each stop and a form chosen for each ingredient. Seven ingredients in two capsules a day, taken with a meal.*

The headline is dihydroberberine. Berberine, the yellow compound in barberry and goldenseal, is hard for the body to absorb. Your gut bacteria help by turning some of it into dihydroberberine, a form that crosses the gut wall more easily and becomes berberine again inside the intestinal wall. GlucoseMax starts with that form, at 200 mg. In a randomized, double-blind crossover trial, dihydroberberine put more berberine into the blood than a plain berberine dose up to five times larger. Inside cells, berberine acts on the cell's own fuel sensor, AMPK.*

Each of the other stops has its own ingredients. In the gut, white mulberry leaf standardized to 1% DNJ slows the enzymes that turn starches into glucose. In a randomized, double-blind crossover trial in healthy adults, a white mulberry leaf extract supported a gentler rise in blood sugar and insulin after a carbohydrate drink. At the cell, alpha lipoic acid works on the pathway that brings glucose transporters to the cell surface, and chromium contributes to the maintenance of normal blood glucose levels. In the mitochondria, alpha lipoic acid and vitamin B1 are both working parts of the enzymes that turn glucose into energy. Benfotiamine is the form of B1 the body absorbs far better: in healthy volunteers it was about eleven times as bioavailable as thiamine hydrochloride. Gymnema, standardized to 25% gymnemic acids, is studied for the sweet tooth, and vitamin D3 adds 1,000 IU.*

## What it supports
- Supports a healthy blood sugar response after meals*
- Supports healthy blood sugar already within the normal range*
- Helps curb cravings and hunger*
- Supports steady daily energy and healthy carbohydrate metabolism*
- Supports healthy insulin function and antioxidant defense*

## How the formula works
- **Steady After Meals:** White mulberry leaf meets the starch in your meal, and dihydroberberine brings berberine in its better-absorbed form.*
- **Fewer Cravings:** Chromium picolinate and gymnema, two ingredients studied for hunger, cravings and the sweet tooth.*
- **Steadier Afternoons:** Benfotiamine, the better-absorbed vitamin B1, for the energy your cells make from food.*
- **Healthy Insulin Function:** Alpha lipoic acid works on the pathway that brings glucose transporters to the cell surface.*

## Core ingredients
- **Dihydroberberine**, 200 mg: the better-absorbed form of berberine; supports healthy blood sugar.*
- **Gymnema sylvestre extract (25% gymnemic acids)**, 400 mg: an Ayurvedic vine called gurmar, studied for the sweet tooth.*
- **Alpha lipoic acid**, 300 mg: supports healthy glucose metabolism and antioxidant defense.*
- **Benfotiamine**, 250 mg: the better-absorbed form of vitamin B1; supports healthy carbohydrate metabolism.*
- **White mulberry leaf extract (standardized to 1% DNJ)**, 200 mg: supports healthy blood sugar after meals.*
- **Chromium (as chromium picolinate)**, 200 mcg: contributes to the maintenance of normal blood glucose levels.*
- **Vitamin D3 (cholecalciferol)**, 25 mcg (1,000 IU): supports bone, muscle and immune health.*

## Why GlucoseMax
- Dihydroberberine at 200 mg, the form your gut bacteria make before berberine is absorbed.
- Benfotiamine, the form of vitamin B1 the body absorbs far better than ordinary thiamine.
- Built around a meal's path through the gut, the cell and the mitochondria, with an ingredient for each stop.*
- 15 days in a bottle; two bottles cover a month.

## Suggested use
Adults take two capsules daily, preferably with a meal, or as directed by a qualified healthcare professional.

## Warnings
Do not exceed the recommended dose. Consult a qualified healthcare professional before use if you are pregnant or nursing, under 18 years of age, have a medical condition, or are taking prescription or over-the-counter medication, particularly medication affecting blood pressure. Discontinue use and seek medical advice if an adverse reaction occurs. Keep out of the reach of children. Do not use if the safety seal is damaged or missing. Store in a cool, dry place.

30 capsules, 15 servings. Dietary supplement.

*These statements have not been evaluated by the Food and Drug Administration. This product is not intended to diagnose, treat, cure, or prevent any disease.
TXT;

/* MaxDetox (approved 2026-12-08): the approved first line as the pitch, then 095's story (the live fixes), the approved
   benefits and the four How it works tiles under their approved band ("Three working groups. Seven nights. Easier
   mornings."), 095's core ingredients and why, the label's directions, and the label caution word for word with the
   label's own closing line in Warnings. The approved fourth tile ("A Clean Break") has no dagger, so it has no "*" here;
   the page puts one on every tile. */
$text['UPW-MAXDETOX-60'] = <<<'TXT'
A 7-day bedtime herbal cleanse for regular mornings and a lighter, more comfortable feel: four cleansing herbs, psyllium fiber and 380 mg of fennel. Then 6 to 8 weeks off.*

MaxDetox is a short herbal cleansing program for occasional use, built in three working groups. The cleansing herbs come first: cascara sagrada, buckthorn bark, rhubarb root and senna leaf. They carry anthranoid glycosides, plant compounds that pass through the stomach and small intestine untouched. In the large intestine, resident bacteria turn them into their active form, which supports intestinal cleansing and the removal of colonic waste. That takes hours, which is why you take MaxDetox at bedtime, with a full glass of water.*

Fiber travels with them. Psyllium husk forms a gel that holds on to water, and in a controlled-diet study part of that gel passed through the colon unfermented, leaving stool heavier and moister. Flaxseed, citrus pectin, oat fiber and prune add more. Comfort comes built in. Fennel seed, the largest ingredient on the label at 380 mg, has a long traditional use for occasional bloating and gas, and ginger root sped the emptying of the stomach against placebo in healthy volunteers. Licorice root, black walnut hull, cayenne, aloe vera and Lactobacillus acidophilus complete the formula.*

The program has a clear end. Take 1 to 2 capsules at bedtime for up to 7 days, then wait at least 6 to 8 weeks before the next round. MaxDetox supports weight loss as part of a diet and exercise program.*

## What it supports
- Supports regularity and intestinal cleansing, overnight*
- Supports the removal of colonic waste*
- Supports digestive comfort with ginger, and eases occasional bloating with fennel*
- Supports healthy intestinal flora, with Lactobacillus acidophilus*
- Supports weight loss as part of a diet and exercise program*

## How the formula works
- **Overnight Regularity:** Cascara sagrada, buckthorn, rhubarb and senna work in the large intestine while you sleep.*
- **Soft and Easy:** Psyllium husk, flaxseed, citrus pectin, oat fiber and prune hold water and add gentle bulk.*
- **Comfort Built In:** Fennel seed, ginger root and licorice support digestive comfort while the herbs work.*
- **A Clean Break:** Up to 7 nights, then 6 to 8 weeks off, as the label directs.

## Core ingredients
- **Fennel seed powder**, 380 mg: supports digestive comfort.*
- **Psyllium husk powder**, 200 mg: gel-forming fiber that supports regularity.*
- **Buckthorn bark powder (Frangula alnus)**, 120 mg, **rhubarb root powder (Rheum palmatum)**, 100 mg, and **cascara sagrada bark (10:1 extract)**, 35 mg: the cleansing herbs.*
- **Ginger root powder**, 120 mg, and **licorice root powder**, 120 mg: support digestive comfort.*
- **Black walnut hull powder**, 100 mg: a traditional cleansing herb (a tree nut).*
- **Proprietary blend**, 100.2 mg: citrus pectin, flaxseed, aloe vera leaf, cayenne, senna leaf, oat fiber, prune and Lactobacillus acidophilus.*

## Why MaxDetox
- A program with a beginning and an end: up to 7 days at bedtime, then a 6 to 8 week break.
- Cleansing herbs, gel-forming fiber and comfort herbs, together in every serving.*
- Fennel seed is the largest single ingredient, at 380 mg.
- Sixteen ingredients, taken at bedtime.

## Suggested use
- **For occasional use only:** Take 1 to 2 capsules at bedtime with 8 ounces of water, or as directed by a healthcare professional. Take for no more than 7 days continuously.
- **Short-term cleansing program:** Take 1 to 2 capsules at bedtime with 8 ounces of water for up to 7 days, or as directed by a healthcare professional. Do not repeat the cleansing program for at least 6 to 8 weeks.

Capsule: gelatin (bovine). Contains tree nuts (black walnut).

## Warnings
Do not exceed recommended dose. This product contains cascara sagrada, rhubarb, buckthorn bark, and senna leaves. This product should be consumed with at least a full glass of liquid. Consuming this product without enough liquid may cause choking. Do not consume this product if you have difficulty in swallowing. This product is not intended for pregnant or nursing mothers or children under the age of 18. Do not use this product if you have abdominal pain, diarrhea or loose stools. Rectal bleeding, abdominal cramping, and/or failure to have a bowel movement after the use of a laxative formula may be an indication of a more serious condition. Should this occur, or if you have a known medical condition and are taking medication, consult your physician prior to taking this or any dietary supplement. This product is manufactured and packaged in a facility which may also process milk, soy, wheat, egg, peanuts, tree nuts, fish and crustacean shellfish. Keep out of the reach of children. Do not use if the safety seal is damaged or missing. Store in a cool, dry place.

*These statements have not been evaluated by the Food and Drug Administration. This product is not intended to diagnose, treat, cure, or prevent any disease.
TXT;

return [
    'text' => $text,
    'was' => [
        /* 064's own text, and the two 064 accepted (063's text and the live text 063 replaced) */
        'UPW-CELLIFEIQ-60' => ['20106cd63b0bd0f77a139670b645eb656cd8f12ce5a32925d3d3538c11df25bf', '44925fe4c42633c22c21700966e9048d060997750ea7bc6724a23b28781149f7', 'a02aa5e69eff5cd395c33866ffacd6e4ca25ff37bce211a976d0d62e17a7ec1d'],
        /* 064's own text, and the two 064 accepted (063's text and the live text 063 replaced); 095 did not touch OnFire */
        'UPW-ONFIRE-60' => ['36d8497b915b13caa00d2481e5a732a34ae8a3ca6446abb2771bd59ffc624e17', '367f9a633dea7e9707729d1badeb643134dae982c2d9dfbec442c96c9fba5558', '71d541a4f11f13c7495c6db056a20f6a1cbe212dfef94b615e571eeb5a499900'],
        /* 064's own text and the two 064 accepted (063's text and the live text 063 replaced), which are also every digest
           095 accepted, and 095's own text (the live fixes, 2026-12-08) */
        'UPW-GLUCOSEMAX-60' => ['819ece99f99dce4110dc8218b68f320917013c359373ac3569b510638ace598e', '0b9882baa6e43b064ee5a936aa3c16aef61855d9de3e7ca654fbc5dfcc797c0c', 'b34f0bdfd8ade8af5a2b63d066817f2a0c9b70562137c411c00f4a5df4cdf05c', 'a9557e5f177152422d654a9400bfbd7885907f3bd5c8f8feec8f96ee66923c2c'],
        /* 064's own text and the two 064 accepted (063's text and the live text 063 replaced), which are also every digest
           095 accepted, and 095's own text (the live fixes, 2026-12-08) */
        'UPW-MAXDETOX-60' => ['e8b7542070d27fd98b4aa65a55fdd8e7c89698e08942fbd89d55b1681a48cfeb', '4871c2738f02c8cb1624bba054f7c35979a8595138b5368b63d61ba6753171b4', 'd047ca3c6c59937f4b4ca67aa77c67748631d305b00f6323645413c66e18f406', '88a234544d834933bf6c18244618740d6d53e0171ed955800622e6b55b6e00f3'],
    ],
];
