<?php
declare(strict_types=1);

/*
 * The nine product descriptions migration 20261203_063 writes, and the digests of the texts it may replace.
 * Frozen with that migration: a later change to a description goes in admin, or in a new migration with its own file.
 *
 * Format (the admin description format, read by product_copy_parts() and product_description_rest() in m/inc/facts.php):
 *   first line           the pitch under the outcome line, at most 200 characters
 *   second paragraph     the story, shown in the About section (long enough that it is never joined to the pitch)
 *   ## What it supports  the benefits list (the heading must contain "support")
 *   ## How the formula works   four cards, "- **Title:** sentence"
 *   then core ingredients, why this bottle, directions, warnings, the FDA statement.
 * A claim ends in "*", which the page shows as the dagger that points to the FDA statement.
 * Every amount here is printed on the bottle's label (database/seed/supplement_facts.php); tests/product_copy_test.php
 * holds that, and the words the owner ruled out.
 */

$fda = '*These statements have not been evaluated by the Food and Drug Administration. This product is not intended to diagnose, treat, cure, or prevent any disease.';
$sixUse = 'Adults take two capsules daily, preferably with a meal, or as directed by a qualified healthcare professional.';
$sixCaution = 'Do not exceed the recommended dose. Consult a qualified healthcare professional before use if you are pregnant or nursing, under 18 years of age, have a medical condition, or are taking prescription or over-the-counter medication, particularly medication affecting blood pressure. Discontinue use and seek medical advice if an adverse reaction occurs. Keep out of the reach of children.';
$vitaFacility = 'Made in a facility that may also process milk, soy, wheat, egg, peanuts, tree nuts, fish and crustacean shellfish.';

$text = [];

$text['UPW-CELLIFEIQ-60'] = <<<TXT
Two forms of glutathione, plus NAC and NMN, in a 31-ingredient formula: two capsules a day for antioxidant, immune and cellular health.*

Glutathione is the antioxidant every cell makes for itself, and the body makes less of it with age, stress and short sleep. CellifeIQ backs that system up three ways. It gives glutathione itself, as L-glutathione and as S-acetyl-glutathione, the form that holds up better in digestion. It gives NAC, the building block cells run short of when they make their own. And it adds sulforaphane from broccoli sprouts, which supports the body's own antioxidant enzymes, with resveratrol, quercetin, alpha lipoic acid and superoxide dismutase. A second blend brings NMN, the raw material for NAD+, the coenzyme every cell uses to turn food into energy, with beta glucan and astragalus for immune health. Two capsules, once a day, with or without food.*

## What it supports
- Powerful antioxidant support against everyday oxidative stress*
- Supports the body's own glutathione, from two forms plus NAC*
- Supports immune health, with vitamin D3, zinc, selenium and beta glucan*
- Supports cellular energy and healthy aging, with NMN*
- Supports cellular renewal*

## How the formula works
- **Glutathione, two ways:** L-glutathione and S-acetyl-glutathione give your cells the antioxidant they rely on most, in the plain form and the form that holds up better in digestion.*
- **The building block:** NAC supplies cysteine, the amino acid cells need most when they make glutathione of their own.*
- **The antioxidant team:** Sulforaphane supports the body's own antioxidant enzymes, alongside resveratrol, quercetin, alpha lipoic acid and superoxide dismutase.*
- **Energy and immune health:** The NAD+ StemGen Blend adds NMN, the raw material for NAD+, with yeast beta glucan and astragalus for immune health.*

## Core ingredients
- **Tri-Glutathione Antioxidant Blend**, 465 mg: L-glutathione, S-acetyl-glutathione and N-acetyl-L-cysteine (NAC), with superoxide dismutase, sulforaphane (broccoli sprout), resveratrol, quercetin, alpha lipoic acid, curcumin phospholipid, turmeric, moringa, cordyceps, milk thistle, grape seed, pomegranate, blueberry, schisandra, aloe vera, black pepper and nori. Twenty ingredients; the label prints the blend's total.
- **NAD+ StemGen Blend**, 455 mg: NMN (beta-nicotinamide mononucleotide), yeast beta glucan, astragalus root, blue-green algae, aloe polymannose and L-glutamine.
- **Vitamins and minerals:** vitamin D3 25 mcg (1,000 IU), zinc 10 mg, vitamin E 5 mg, selenium 13.8 mcg and vitamin C 20 mg from acerola.

## Why CellifeIQ
- Glutathione in two forms, plus NAC: the antioxidant itself and the building block your cells use to make their own.*
- 31 ingredients in two capsules, each one named on the label.
- Two blends, each printed with its total on the Supplement Facts panel.

## Suggested use
Take 2 capsules once daily with or without food, or as directed by your healthcare provider. Each bottle holds 15 servings.

## Warnings
Not recommended for children under the age of 18. If you are pregnant, nursing or taking a prescription medication, or have a medical condition, consult a physician before using this product. Do not use if the safety seal is broken or missing. Keep out of the reach of children. Store in a cool, dry place, not above 30°C (86°F). Stop use and consult a healthcare professional if you have an adverse reaction.

30 capsules, 15 servings. Dietary supplement.

{$fda}
TXT;

$text['UPW-ONFIRE-60'] = <<<TXT
Supports weight loss as part of a diet and exercise program, with garcinia (50% HCA), chromium and inositol: one capsule before breakfast, one before dinner.*

OnFire is for people who have already changed how they eat and move, and want a formula working the same plan. It pairs garcinia cambogia, standardized to 50% hydroxycitric acid, with chromium, inositol and choline for metabolism, and with MCT oil, CLA and L-carnitine for energy. Vitamin B6, vitamin C, turmeric, gymnema and coenzyme Q10 join them, with a 315.5 mg blend of spirulina, amino acids, bromelain, cinnamon and other botanicals. There is no caffeine in the formula. One capsule before breakfast and one before dinner, each with a full glass of water, alongside a sensible diet and exercise program.*

## What it supports
- Supports weight loss as part of a diet and exercise program*
- Supports a healthy metabolism*
- Supports daily energy*
- Supports the body's use of fat for energy, with L-carnitine and MCT*

## How the formula works
- **Weight-loss support:** Garcinia cambogia, standardized to 50% hydroxycitric acid, supports weight loss and appetite management as part of a diet and exercise program.*
- **Metabolism:** Chromium at 286% of the Daily Value, with inositol and choline, supports the normal metabolism of the carbohydrates and fats you eat.*
- **Energy:** MCT oil, CLA and L-carnitine support the body's use of fat for energy, with vitamin B6 for energy metabolism.*
- **Timed to your meals:** One capsule before breakfast and one before dinner, each with 8 ounces of water, so OnFire works alongside the meals in your plan.*

## Core ingredients
- **Inositol**, 250 mg, **choline**, 100 mg, and **chromium (as chromium polynicotinate)**, 100 mcg: metabolism.*
- **Garcinia cambogia fruit extract (50% hydroxycitric acid)**, 100 mg: weight-loss support as part of a diet and exercise program.*
- **CLA**, 50 mg, **MCT oil**, 35 mg, **bladderwrack**, 25 mg, and **L-carnitine**, 12.5 mg: energy.*
- **Vitamin C**, 30 mg, **vitamin B6**, 12.5 mg, **turmeric (95% extract)**, 12.5 mg, **gymnema**, 12.5 mg, **coenzyme Q10**, 2.5 mg, and **GLA**, 2.5 mg.
- **Proprietary blend**, 315.5 mg: spirulina, L-phenylalanine, L-tyrosine, L-methionine, bromelain, psyllium husk, clove, allspice, kelp, juniper berry, buchu leaf, uva ursi, cinnamon bark, cranberry and grapefruit.

## Why OnFire
- Garcinia standardized to 50% HCA, chromium at 286% of the Daily Value and 250 mg of inositol, in two capsules a day.
- No caffeine in the formula.
- 30 days in a bottle, timed to two meals.

## Suggested use
2 capsules daily, preferably with meals, or as directed by a healthcare professional. For best results, take 1 capsule with 8 ounces of water before breakfast and again before dinner. Use with a sensible diet and exercise program.

Capsule: gelatin (bovine). {$vitaFacility}

## Warnings
Do not exceed the recommended dose. Keep out of the reach of children. Not intended for pregnant or nursing mothers or children under the age of 18. If you are diabetic, or have a medical condition or take medication, consult your physician before use. Do not take with other supplements high in chromium. Stop use and consult a healthcare professional if you have an adverse reaction.

{$fda}
TXT;

$text['UPW-CARDIOFLOW-60'] = <<<TXT
Nattokinase at 2,000 FU, CoQ10 100 mg, citrus bergamot 300 mg and two kinds of garlic, for heart health, healthy circulation and antioxidant support.*

Your heart and blood vessels work every second of the day, and CardioFlow is built around that work. Nattokinase, the enzyme from natto, the fermented soybean dish eaten in Japan, comes at 2,000 fibrinolytic units, the amount used in most published studies. Aged garlic extract standardized for S-allyl-cysteine and high-allicin garlic powder bring the garlic research two ways. The polyphenol fraction of citrus bergamot, the fruit grown in Calabria, adds antioxidant support, and 100 mg of coenzyme Q10 supports the energy production heart muscle relies on. Five ingredients, each printed with its own amount, in two capsules a day.*

## What it supports
- Supports heart health*
- Supports healthy circulation and normal blood flow*
- Supports healthy blood vessels*
- Supports antioxidant defense for the cardiovascular system*
- Supports cellular energy for the heart, with CoQ10*

## How the formula works
- **Nattokinase:** The enzyme from fermented natto, at the amount used in most published studies, supports healthy circulation and normal blood flow.*
- **Garlic, two ways:** SAC-standardized aged garlic extract and high-allicin garlic powder support heart health and healthy blood vessels.*
- **Citrus bergamot:** The polyphenol fraction of Calabrian bergamot supports antioxidant defense for the heart and blood vessels.*
- **Coenzyme Q10:** Supports the cellular energy production heart muscle relies on.*

## Core ingredients
- **Nattokinase**, 2,000 FU: supports healthy circulation and normal blood flow.*
- **Citrus bergamot polyphenolic fraction**, 300 mg: supports antioxidant defense.*
- **High-allicin-yield garlic powder**, 250 mg: traditional support for heart and circulation.*
- **SAC-standardized aged garlic extract**, 200 mg: supports cardiovascular wellness.*
- **Coenzyme Q10**, 100 mg: supports cellular energy production and antioxidant protection.*

## Why CardioFlow
- Five ingredients, each printed with its own amount.
- Nattokinase at 2,000 FU, the amount used in most published studies.
- 30 days in a bottle.

## Suggested use
{$sixUse}

## Warnings
Do not exceed the recommended dose. Consult a qualified healthcare professional before use if you are pregnant or nursing, under 18 years of age, have a medical condition, or are taking prescription or over-the-counter medication, especially anticoagulants, antiplatelet medicines, aspirin, or medication affecting blood pressure. Discontinue use and seek medical advice if an adverse reaction occurs. Keep out of the reach of children.

60 capsules, 30 servings. Dietary supplement.

{$fda}
TXT;

$text['UPW-PRESSBALANCE-60'] = <<<TXT
Aged garlic 400 mg, hibiscus 300 mg, olive leaf, beetroot, CoQ10 and L-theanine, to support blood pressure already within the normal range and healthy circulation.*

PressBalance brings together the ingredients the blood pressure research keeps coming back to. Aged garlic extract, 400 mg, standardized to provide 4 mg of S-allyl-cysteine. Hibiscus, the deep red flower behind hibiscus tea, 300 mg. Olive leaf extract and nitrate-standardized beetroot for vascular tone and circulation; the body turns beetroot's nitrate into nitric oxide, which relaxes blood vessels. L-theanine, the calming amino acid from tea leaves, for a relaxed response to the day, and 100 mg of microencapsulated coenzyme Q10 for cellular energy. Six ingredients, each printed with its own amount, in two capsules a day.*

## What it supports
- Supports healthy blood pressure already within the normal range*
- Supports healthy circulation and vascular tone*
- Supports a calm, relaxed response to daily stress*
- Supports antioxidant defense*
- Supports cellular energy for the heart and blood vessels*

## How the formula works
- **Aged garlic and hibiscus:** SAC-standardized aged garlic and hibiscus support blood pressure already within the normal range.*
- **Olive leaf and beetroot:** Olive leaf and nitrate-standardized beetroot support vascular tone and healthy circulation.*
- **L-theanine:** The amino acid from tea leaves supports relaxation and a calm response to stress.*
- **Coenzyme Q10:** A microencapsulated form that supports cellular energy and antioxidant defense.*

## Core ingredients
- **Aged garlic extract (1% S-allyl-L-cysteine)**, 400 mg: supports healthy blood pressure already within the normal range.*
- **Hibiscus sabdariffa extract**, 300 mg: supports healthy blood pressure already within the normal range.*
- **Olive leaf extract**, 200 mg: supports vascular health and antioxidant defense.*
- **L-theanine**, 200 mg: supports relaxation and a calm response to stress.*
- **Nitrate-standardized beetroot extract**, 100 mg: supports healthy circulation and vascular tone.*
- **Microencapsulated coenzyme Q10**, 100 mg: supports cellular energy production and antioxidant protection.*

## Why PressBalance
- Six ingredients, each printed with its own amount.
- Aged garlic at 400 mg, standardized to provide 4 mg of S-allyl-cysteine.
- 30 days in a bottle.

## Suggested use
{$sixUse}

## Warnings
{$sixCaution}

60 capsules, 30 servings. Dietary supplement.

{$fda}
TXT;

$text['UPW-GLUCOSEMAX-60'] = <<<TXT
Dihydroberberine 200 mg, gymnema 400 mg, alpha lipoic acid 300 mg and benfotiamine 250 mg, for blood sugar already within the normal range and healthy insulin function.*

GlucoseMax is built for the hours after a meal. Dihydroberberine is the form of berberine the gut absorbs several times better than plain berberine, at 200 mg. Gymnema, standardized to 25% gymnemic acids, at 400 mg, and white mulberry leaf support healthy sugar metabolism after meals. Alpha lipoic acid, 300 mg, and chromium picolinate, 200 mcg, support the normal action of insulin. Benfotiamine, the fat-soluble form of vitamin B1, supports the body's normal handling of carbohydrates, and vitamin D3 adds 1,000 IU. Seven ingredients, each printed with its own amount, in two capsules a day.*

## What it supports
- Supports healthy blood sugar already within the normal range*
- Supports healthy insulin function and sensitivity*
- Supports healthy carbohydrate metabolism*
- Supports metabolic wellness and daily energy*
- Supports antioxidant defense, with alpha lipoic acid*

## How the formula works
- **Dihydroberberine:** The better-absorbed form of berberine supports healthy blood sugar already within the normal range.*
- **Gymnema and white mulberry:** Gymnema (25% gymnemic acids) and white mulberry leaf (1% DNJ) support healthy sugar metabolism after meals.*
- **Insulin function:** Alpha lipoic acid and chromium picolinate support the normal action of insulin.*
- **Benfotiamine:** The fat-soluble form of vitamin B1 supports the body's normal handling of carbohydrates.*

## Core ingredients
- **Dihydroberberine**, 200 mg: supports healthy blood sugar already within the normal range.*
- **Gymnema sylvestre extract (25% gymnemic acids)**, 400 mg: supports healthy sugar metabolism.*
- **Alpha lipoic acid**, 300 mg: supports healthy glucose metabolism and antioxidant defense.*
- **Benfotiamine**, 250 mg: supports healthy carbohydrate metabolism.*
- **White mulberry leaf extract (1% DNJ)**, 200 mg: supports healthy blood sugar after meals.*
- **Chromium (as chromium picolinate)**, 200 mcg: supports the normal action of insulin.*
- **Vitamin D3**, 25 mcg (1,000 IU): supports bone, muscle and immune health.*

## Why GlucoseMax
- Seven ingredients, each printed with its own amount.
- The better-absorbed forms: dihydroberberine, benfotiamine and chromium picolinate.
- 15 days in a bottle; two bottles cover a month.

## Suggested use
{$sixUse}

## Warnings
{$sixCaution}

30 capsules, 15 servings. Dietary supplement.

{$fda}
TXT;

$text['UPW-PRIMEMAX-60'] = <<<TXT
Tongkat ali, ashwagandha, maca and Korean red ginseng, standardized and printed by the milligram, to support male vitality, stamina, energy and performance.*

PrimeMax is for men who want their drive and stamina where they used to be. Tongkat ali root, 200 mg, standardized to 1% eurycomanone (the marker compound researchers measure), supports male vitality and healthy testosterone levels already within the normal range. Ashwagandha, 200 mg, supports a healthy response to stress. Gelatinized maca root (20:1), 300 mg, stands for 6 g of the root, and with Korean red ginseng standardized to 12% ginsenosides it supports energy and stamina. Pine bark (95% OPC) supports circulation, saffron supports a positive mood, and zinc and boron round out the formula. Nine ingredients, each printed with its own amount, in two capsules a day.*

## What it supports
- Supports male vitality and drive*
- Supports stamina, energy and endurance*
- Supports physical performance*
- Supports a healthy response to stress*
- Supports healthy testosterone levels already within the normal range*

## How the formula works
- **Tongkat ali:** Standardized to 1% eurycomanone, it supports male vitality and healthy testosterone levels already within the normal range.*
- **Ashwagandha:** The most-studied adaptogen supports a healthy stress response and resilience.*
- **Maca and red ginseng:** Gelatinized maca and Korean red ginseng, standardized to 12% ginsenosides, support energy and stamina.*
- **Zinc, boron and saffron:** Zinc at 136% of the Daily Value, boron and saffron extract support everyday male wellness and a positive mood.*

## Core ingredients
- **Gelatinized maca root extract (20:1)**, 300 mg: supports energy, stamina and healthy drive.*
- **Tongkat ali root extract (1% eurycomanone)**, 200 mg: supports male vitality.*
- **Ashwagandha extract**, 200 mg: supports a healthy stress response.*
- **Korean red ginseng root extract (12% ginsenosides)**, 100 mg: supports energy and endurance.*
- **Pine bark extract (95% OPC)**, 80 mg: supports healthy circulation and antioxidant defense.*
- **Saffron extract**, 28 mg, **zinc (as zinc bisglycinate)**, 15 mg, **black pepper extract (95% piperine)**, 5 mg, and **boron**, 3 mg.*

## Why PrimeMax
- Nine ingredients, each printed with its own amount.
- Standardized extracts: tongkat ali to 1% eurycomanone, red ginseng to 12% ginsenosides, pine bark to 95% OPC.
- 30 days in a bottle.

## Suggested use
{$sixUse}

## Warnings
{$sixCaution}

60 capsules, 30 servings. Dietary supplement.

{$fda}
TXT;

$text['UPW-UROBALANCE-60'] = <<<TXT
High-PAC cranberry 250 mg, cat's whiskers, pumpkin seed and eight more botanicals, to support urinary comfort, normal flow, prostate wellness and the kidneys.*

UroBalance is for comfortable days and settled nights. High-PAC cranberry, 250 mg, is cranberry concentrated for its A-type proanthocyanidins, the compounds urinary health research measures. Cat's whiskers (Orthosiphon), the South-East Asian herb known as java tea and used traditionally for the kidneys and bladder, 150 mg, supports normal urinary flow and fluid balance. Pumpkin seed and nettle leaf support prostate wellness, and dandelion, corn silk, Japanese grape, pine seed, horsetail, yam and knotweed complete the formula. Eleven botanicals, each printed with its own amount, in two capsules a day.*

## What it supports
- Supports urinary tract health and comfort*
- Supports normal urinary flow and fluid balance*
- Supports prostate wellness*
- Supports kidney health*
- Supports bladder comfort*

## How the formula works
- **High-PAC cranberry:** Cranberry concentrated for its proanthocyanidins supports urinary tract health and comfort.*
- **Cat's whiskers:** Orthosiphon supports normal urinary flow and healthy fluid balance.*
- **Pumpkin seed and nettle:** Pumpkin seed and nettle leaf support prostate wellness and bladder comfort.*
- **Seven more botanicals:** Dandelion, corn silk, Japanese grape, pine seed, horsetail, yam and knotweed support kidney health and daily comfort.*

## Core ingredients
- **High-PAC cranberry extract**, 250 mg: supports urinary tract health and comfort.*
- **Orthosiphon stamineus (cat's whiskers) extract**, 150 mg: supports normal urinary flow and fluid balance.*
- **Pumpkin-seed extract**, 100 mg: supports prostate wellness and bladder comfort.*
- **Dandelion leaf**, 75 mg, and **corn-silk extract**, 75 mg: support healthy fluid balance.*
- **Japanese grape extract**, 50 mg, and **pine-seed extract**, 40 mg: antioxidant botanicals.*
- **Horsetail, yam, nettle leaf and knotweed root**, 35 mg each: support urinary flow and prostate wellness.*

## Why UroBalance
- Eleven botanicals, each printed with its own amount.
- High-PAC cranberry, the concentrated form, at 250 mg.
- 30 days in a bottle.

## Suggested use
{$sixUse}

## Warnings
{$sixCaution}

60 capsules, 30 servings. Dietary supplement.

{$fda}
TXT;

$text['UPW-MAXDETOX-60'] = <<<TXT
A 7-day herbal cleanse: cascara, buckthorn, rhubarb, psyllium and fennel at bedtime, to support intestinal cleansing. Then 6 to 8 weeks off.*

MaxDetox is a short herbal cleansing program for occasional use. It pairs cascara sagrada, buckthorn and rhubarb, the traditional cleansing herbs, with fennel seed, ginger root, licorice root and psyllium husk, plus a blend with flaxseed, aloe vera, prune, senna and Lactobacillus acidophilus. Take it at bedtime with a full glass of water for up to 7 days, then give your body 6 to 8 weeks before the next round. It supports intestinal cleansing and the removal of colonic waste, and supports weight loss as part of a diet and exercise program.*

## What it supports
- Herbal cleansing program*
- Supports intestinal cleansing and the removal of colonic waste*
- Supports weight loss as part of a diet and exercise program*
- Supports digestive comfort, with fennel and ginger*

## How the formula works
- **Cleansing herbs:** Cascara sagrada, buckthorn and rhubarb support intestinal cleansing, taken at bedtime for no more than 7 days.*
- **Fiber:** Psyllium husk, flaxseed, citrus pectin and oat fiber support regularity.*
- **Comfort:** Fennel seed, ginger root and licorice root support digestive comfort during the program.*
- **A short program:** Up to 7 days at bedtime, then 6 to 8 weeks before repeating, as the label directs.*

## Core ingredients
- **Fennel seed powder**, 380 mg: supports digestive comfort.*
- **Psyllium husk powder**, 200 mg: soluble fiber that supports regularity.*
- **Ginger root**, 120 mg, **licorice root**, 120 mg, and **buckthorn bark**, 120 mg: settle and move the digestive tract.*
- **Black walnut hull**, 100 mg, and **rhubarb root**, 100 mg: traditional cleansing herbs.*
- **Cascara sagrada bark (10:1 extract)**, 35 mg: the herbal laxative.*
- **Proprietary blend**, 100.2 mg: citrus pectin, flaxseed, aloe vera, cayenne, senna leaf, oat fiber, prune and Lactobacillus acidophilus.*

## Why MaxDetox
- A program with a beginning and an end: up to 7 days, then a 6 to 8 week break.
- Sixteen ingredients, taken at bedtime.

## Suggested use
- **For occasional use only:** Take 1 to 2 capsules at bedtime with 8 ounces of water, or as directed by a healthcare professional. Take for no more than 7 days continuously.
- **Short-term cleansing program:** Take 1 to 2 capsules at bedtime with 8 ounces of water for up to 7 days, or as directed by a healthcare professional. Do not repeat the cleansing program for at least 6 to 8 weeks.

Capsule: gelatin (bovine). Contains tree nuts (black walnut). {$vitaFacility}

## Warnings
Do not exceed the recommended dose. Keep out of the reach of children. Not intended for pregnant or nursing mothers or children under the age of 18. If you have a medical condition or take medication, consult your physician before use. Stop use and consult a healthcare professional if you have an adverse reaction. Take with at least a full glass of liquid: without enough liquid it may cause choking. Do not use if you have difficulty swallowing, or if you have abdominal pain, diarrhea or loose stools.

{$fda}
TXT;

$text['UPW-THRIVE-60'] = <<<TXT
22 vitamins and minerals, a 42-fruit-and-vegetable blend, spirulina, plant enzymes and a probiotic, in two tablets a day, for daily wellness and energy.*

Thrive covers the basics, so the rest of your routine has something to stand on. Two tablets give 22 vitamins and minerals, with B12 as methylcobalamin, folate at 453 mcg DFE, and magnesium, zinc and selenium as amino acid chelates. Behind them sit 333 mg of spirulina with wheat grass, gotu kola and green tea extract, a 42-fruit-and-vegetable blend that runs from blueberry and pomegranate to broccoli and spinach, and plant enzymes with the LactoSpore® probiotic. One bottle, 30 days.*

## What it supports
- Essential vitamins and minerals in one daily serving*
- Supports daily wellness and energy*
- Supports immune health, with vitamins A, C, D and zinc*
- Antioxidant support from the 42-fruit-and-vegetable blend*
- Supports digestion, with plant enzymes and a probiotic*

## How the formula works
- **The essentials:** 22 vitamins and minerals, with B12 as methylcobalamin and vitamin C at 370% of the Daily Value.*
- **42 fruits and vegetables:** Blueberry, pomegranate, acai, broccoli, spinach, goji and 36 more, for antioxidant support.*
- **Greens:** Spirulina with wheat grass, gotu kola and green tea extract.*
- **Digestion:** Bromelain, papain, amylase and lipase, with the LactoSpore® probiotic (Bacillus coagulans).*

## Core ingredients
- **Vitamins A, C, D, E and the B complex**, with B12 as methylcobalamin and folate at 453 mcg DFE.*
- **Minerals:** calcium, magnesium, zinc, selenium, copper, manganese, chromium and potassium, with magnesium, zinc and selenium as amino acid chelates.*
- **42 fruit and vegetable blend**, 210 mg: blueberry, cranberry, pomegranate, broccoli, beet, spinach, goji and more.*
- **Spirulina**, 333 mg, and greens: wheat grass, gotu kola, green tea extract.*
- **Enzyme complex**, 52.7 mg: bromelain, papain, amylase, lipase and LactoSpore® (Bacillus coagulans).*

## Why Thrive
- 22 vitamins and minerals and 42 fruits and vegetables in two tablets a day.
- B12 in its active form, methylcobalamin.
- 30 days in a bottle.

## Suggested use
2 tablets taken daily, preferably with meals, or as directed by a healthcare professional. Do not take on an empty stomach. Take with at least a full glass of liquid. A few sensitive people may notice a brief niacin flush.

Tablets with a vegetable coating. {$vitaFacility}

## Warnings
Do not exceed the recommended dose. Keep out of the reach of children. Consuming this product without enough liquid may cause choking; do not use if you have difficulty swallowing. Pregnant or nursing mothers, children under 18 and anyone with a medical condition should consult a physician before use. Stop use and consult a healthcare professional if you have an adverse reaction.

{$fda}
TXT;

return [
    'text' => $text,
    /* sha256 of each text this may replace (trimmed, LF line ends): the text migrations 028 to 061 left on the live site, read on 2026-12-03.
       A fresh install has no product rows (products come from the legacy catalogue or from admin), so there is nothing else to match. */
    'was' => [
        'UPW-CELLIFEIQ-60'    => ['a02aa5e69eff5cd395c33866ffacd6e4ca25ff37bce211a976d0d62e17a7ec1d'],
        'UPW-ONFIRE-60'       => ['71d541a4f11f13c7495c6db056a20f6a1cbe212dfef94b615e571eeb5a499900'],
        'UPW-CARDIOFLOW-60'   => ['a5bc9144b80ee43ffae75c81752de9a4174fc2393b098e2134a79fa9f685cb25'],
        'UPW-PRESSBALANCE-60' => ['a348e47a80df3ba66a2fac226601fc186c089f3dd8bd17696640ab90be8a455b'],
        'UPW-GLUCOSEMAX-60'   => ['b34f0bdfd8ade8af5a2b63d066817f2a0c9b70562137c411c00f4a5df4cdf05c'],
        'UPW-PRIMEMAX-60'     => ['f7b551f5ac77224b95229aabbc22d6d3910c26354bd36c1517973ca4f6b7ebc8'],
        'UPW-UROBALANCE-60'   => ['3efa3c009d1a451376db3da20ff910d0e031500d4e32a16d53476abcd6789f72'],
        'UPW-MAXDETOX-60'     => ['d047ca3c6c59937f4b4ca67aa77c67748631d305b00f6323645413c66e18f406'],
        'UPW-THRIVE-60'       => ['dc2916afe70a12c8564d210b73dc7f084ba13b2ff0a7767bef0900a6fb7c70e9'],
    ],
];
