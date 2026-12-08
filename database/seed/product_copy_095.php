<?php
declare(strict_types=1);

/*
 * The three product descriptions the live-copy fixes of 2026-12-08 correct, frozen with migration 20261208_095. Each is
 * 064's text (database/seed/product_copy_064.php) with only the approved corrections:
 *   - GlucoseMax: chromium in the EU register's words, gymnema credited with the sweet tooth, no "sensitivity";
 *   - UroBalance: no bladder "lining", no "flush", no "settled nights" (the approved pitch, About and why line), and
 *     pumpkin seed credited with prostate wellness only (the approved card and core-ingredient line);
 *   - MaxDetox: the label caution word for word under Warnings, then the label's own closing lines.
 * Directions and the other bottles' text are unchanged. 'was' holds the sha256 of each text this may replace
 * (trimmed, LF line ends): 064's text for that bottle and every digest 064 accepted for it.
 */

$text = [];
$text['UPW-GLUCOSEMAX-60'] = <<<'TXT'
Built on 200 mg of dihydroberberine, the better-absorbed form of berberine, with gymnema, alpha lipoic acid and benfotiamine to support healthy blood sugar.*

After a meal, sugar makes a trip: from your gut into your blood, then from your blood into your cells, where mitochondria turn it into energy. GlucoseMax is built to follow that whole trip, with an ingredient chosen for each stop and a form chosen for each ingredient. Seven ingredients in two capsules a day, taken with a meal.*

The headline is dihydroberberine. Berberine, the yellow compound in barberry and goldenseal, is hard for the body to absorb. Your gut bacteria help by turning some of it into dihydroberberine, a form that crosses the gut wall more easily and becomes berberine again inside the intestinal wall. GlucoseMax starts with that form, at 200 mg. In a randomized, double-blind crossover trial, dihydroberberine put more berberine into the blood than a plain berberine dose up to five times larger. Inside cells, berberine acts on the cell's own fuel sensor, AMPK.*

Each of the other stops has its own ingredients. In the gut, white mulberry leaf standardized to 1% DNJ slows the enzymes that turn starches into glucose. In a randomized, double-blind crossover trial in healthy adults, a white mulberry leaf extract supported a gentler rise in blood sugar and insulin after a carbohydrate drink. At the cell, alpha lipoic acid works on the pathway that brings glucose transporters to the cell surface, and chromium contributes to the maintenance of normal blood glucose levels. In the mitochondria, alpha lipoic acid and vitamin B1 are both working parts of the enzymes that turn glucose into energy. Benfotiamine is the form of B1 the body absorbs far better: in healthy volunteers it was about eleven times as bioavailable as thiamine hydrochloride. Gymnema, standardized to 25% gymnemic acids, is studied for the sweet tooth, and vitamin D3 adds 1,000 IU.*

## What it supports
- Supports healthy blood sugar already within the normal range*
- Supports healthy insulin function and antioxidant defense*
- Supports healthy carbohydrate metabolism*
- Supports metabolic wellness and daily energy*

## How the formula works
- **Berberine, Better Absorbed:** Dihydroberberine, the form gut bacteria make before berberine is absorbed, supports healthy blood sugar.*
- **Support After Meals:** White mulberry leaf (1% DNJ) supports healthy sugar metabolism after meals.*
- **Healthy Insulin Function:** Alpha lipoic acid works on the pathway that brings glucose transporters to the cell surface.*
- **Fuel for the Energy Cycle:** Benfotiamine, the form of vitamin B1 the body absorbs far better than ordinary thiamine, supports healthy carbohydrate metabolism.*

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
Do not exceed the recommended dose. Consult a qualified healthcare professional before use if you are pregnant or nursing, under 18 years of age, have a medical condition, or are taking prescription or over-the-counter medication, particularly medication affecting blood pressure. Discontinue use and seek medical advice if an adverse reaction occurs. Keep out of the reach of children.

30 capsules, 15 servings. Dietary supplement.

*These statements have not been evaluated by the Food and Drug Administration. This product is not intended to diagnose, treat, cure, or prevent any disease.
TXT;
$text['UPW-UROBALANCE-60'] = <<<'TXT'
Eleven botanicals for a comfortable urinary tract, healthy flow and kidney support. It starts with 250 mg of high-PAC cranberry and 150 mg of cat's whiskers, plus pumpkin seed for men.*

UroBalance is built for comfortable days, healthy flow and kidney support, for women and men. Eleven botanicals in two capsules a day share four jobs. High-PAC cranberry supports urinary tract health and bladder comfort. Cat's whiskers and four more botanicals keep water moving. Pumpkin seed adds prostate wellness for men, and three antioxidant botanicals back the rest of your body.*

High-PAC cranberry is cranberry concentrated for its proanthocyanidins, or PACs. Cranberry's PACs are built with A-type links. The PACs of grape, apple, green tea and dark chocolate carry B-type links instead. That is why UroBalance uses an extract concentrated for PACs, at 250 mg. Cranberry reaches you fast: in healthy men, its compounds rose in the blood within 2 hours and in the urine on day one.*

Cat's whiskers is the leaf brewed as java tea across Southeast Asia. Its European Union herbal monograph recognizes its traditional use in increasing the amount of urine. Dandelion leaf, horsetail and nettle leaf carry monographs for the same traditional use. In a randomized, double-blind trial in healthy men, horsetail extract shifted fluid balance toward urine against placebo. Corn silk joins them on the flow side. Pumpkin seed, a traditional men's botanical, supports prostate wellness. Japanese knotweed root, a natural source of resveratrol, joins Japanese grape and pine seed for antioxidant defense.*

## What it supports
- Supports kidney and urinary-system wellness*
- Supports normal urinary flow and fluid balance*
- Supports urinary tract health and bladder comfort*
- Supports prostate wellness*

## How the formula works
- **Concentrated for PACs:** High-PAC cranberry brings the A-type proanthocyanidins cranberry is known for, to support urinary tract health and bladder comfort.*
- **Keeps Water Moving:** Cat's whiskers, the java tea of Southeast Asia, is traditionally used to support normal urinary flow and fluid balance.*
- **Supports Kidney Wellness:** Dandelion leaf, corn silk, horsetail and nettle leaf support kidney and urinary-system wellness.*
- **Prostate Wellness:** Pumpkin seed, a traditional men's botanical, supports prostate wellness.*

## Core ingredients
- **High-PAC cranberry extract**, 250 mg: concentrated for A-type proanthocyanidins; supports urinary tract health and bladder comfort.*
- **Orthosiphon stamineus (cat's whiskers) extract**, 150 mg: traditionally used to support normal urinary flow and fluid balance.*
- **Pumpkin-seed extract**, 100 mg: supports prostate wellness.*
- **Dandelion leaf extract**, 75 mg, and **corn silk extract**, 75 mg: support healthy fluid balance.*
- **Japanese grape extract**, 50 mg, and **pine-seed extract**, 40 mg: supporting botanicals for antioxidant defense.*
- **Horsetail, yam, nettle leaf and knotweed root extracts**, 35 mg each: support kidney and urinary-system wellness.*

## Why UroBalance
- Four jobs in one serving: urinary comfort, healthy flow, kidney support and prostate wellness for men.*
- Cranberry concentrated for its A-type PACs, at 250 mg.
- Eleven botanicals in two capsules a day.
- 30 days in a bottle.

## Suggested use
Adults take two capsules daily, preferably with a meal, or as directed by a qualified healthcare professional.

## Warnings
Do not exceed the recommended dose. Consult a qualified healthcare professional before use if you are pregnant or nursing, under 18 years of age, have a medical condition, or are taking prescription or over-the-counter medication, particularly medication affecting blood pressure. Discontinue use and seek medical advice if an adverse reaction occurs. Keep out of the reach of children.

60 capsules, 30 servings. Dietary supplement.

*These statements have not been evaluated by the Food and Drug Administration. This product is not intended to diagnose, treat, cure, or prevent any disease.
TXT;
$text['UPW-MAXDETOX-60'] = <<<'TXT'
A 7-day herbal cleanse taken at bedtime: cascara, buckthorn and rhubarb, with psyllium fiber and fennel seed, to support intestinal cleansing. Then 6 to 8 weeks off.*

MaxDetox is a short herbal cleansing program for occasional use, built in three working groups. The cleansing herbs come first: cascara sagrada, buckthorn bark, rhubarb root and senna leaf. They carry anthranoid glycosides, plant compounds that pass through the stomach and small intestine untouched. In the large intestine, resident bacteria turn them into their active form, which supports intestinal cleansing and the removal of colonic waste. That takes hours, which is why you take MaxDetox at bedtime, with a full glass of water.*

Fiber travels with them. Psyllium husk forms a gel that holds on to water, and in a controlled-diet study part of that gel passed through the colon unfermented, leaving stool heavier and moister. Flaxseed, citrus pectin, oat fiber and prune add more. Comfort comes built in. Fennel seed, the largest ingredient on the label at 380 mg, has a long traditional use for occasional bloating and gas, and ginger root sped the emptying of the stomach against placebo in healthy volunteers. Licorice root, black walnut hull, cayenne, aloe vera and Lactobacillus acidophilus complete the formula.*

The program has a clear end. Take 1 to 2 capsules at bedtime for up to 7 days, then wait at least 6 to 8 weeks before the next round. MaxDetox supports weight loss as part of a diet and exercise program.*

## What it supports
- Herbal cleansing program*
- Supports intestinal cleansing and the removal of colonic waste*
- Supports weight loss as part of a diet and exercise program*
- Supports digestive comfort, with fennel and ginger*
- Supports regularity, with psyllium fiber*

## How the formula works
- **Cleansing Herbs:** Cascara sagrada, buckthorn and rhubarb support intestinal cleansing and the removal of colonic waste, taken at bedtime.*
- **Gel-Forming Fiber:** Psyllium husk, flaxseed, citrus pectin and oat fiber hold water and add bulk, to support regularity during the program.*
- **Comfort Built In:** Fennel seed and ginger root support digestive comfort while the cleansing herbs do their work.*
- **A Clear End Date:** Up to 7 days at bedtime, then 6 to 8 weeks before repeating, as the label directs.*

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
        'UPW-GLUCOSEMAX-60'     => ['819ece99f99dce4110dc8218b68f320917013c359373ac3569b510638ace598e', '0b9882baa6e43b064ee5a936aa3c16aef61855d9de3e7ca654fbc5dfcc797c0c', 'b34f0bdfd8ade8af5a2b63d066817f2a0c9b70562137c411c00f4a5df4cdf05c'],
        'UPW-UROBALANCE-60'     => ['aef7d149d6633bfb1646d905940235e82e1f175e697e0b64f22b0b2821777f5a', 'b87562a02519d384efb3bec59b8f7d11bd00348c7afc7d467365b3f0d53b3719', '3efa3c009d1a451376db3da20ff910d0e031500d4e32a16d53476abcd6789f72'],
        'UPW-MAXDETOX-60'       => ['e8b7542070d27fd98b4aa65a55fdd8e7c89698e08942fbd89d55b1681a48cfeb', '4871c2738f02c8cb1624bba054f7c35979a8595138b5368b63d61ba6753171b4', 'd047ca3c6c59937f4b4ca67aa77c67748631d305b00f6323645413c66e18f406'],
    ],
];
