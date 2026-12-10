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

/* CardioFlow (approved 2026-12-08): 064's story with the approved first line as the pitch, the approved benefits and the
   four How it works tiles under their approved band ("One formula, four jobs, for a heart that never takes a day off."),
   then 064's core ingredients and why, the label's directions word for word, and the label caution word for word with
   the label's own closing line in Warnings (no "Stop use and consult...": the label does not print it). 095 did not
   change it. */
$text['UPW-CARDIOFLOW-60'] = <<<'TXT'
Nattokinase at 2,000 FU, garlic two ways, citrus bergamot and 100 mg of CoQ10, for warm hands, supple arteries and lasting stamina.*

Your heart and blood vessels never get a day off, and one ingredient can only do one job. Most nattokinase supplements are the enzyme alone. CardioFlow starts with nattokinase at 2,000 FU and builds around it, so its five ingredients cover four sides of heart and circulation health: blood flow, the vessels themselves, antioxidant defense and the energy heart cells run on.*

Nattokinase is an enzyme made when soybeans ferment into natto, a traditional Japanese food. Enzymes are judged by their activity, so nattokinase is measured in fibrinolytic units (FU) rather than milligrams. CardioFlow gives 2,000 FU, the daily amount the Japan Nattokinase Association recommends. In a double-blind crossover study of healthy young men, a single dose of nattokinase raised blood markers of the body's natural fibrinolytic activity within hours. Garlic comes two ways because garlic has two chemistries. The high-allicin-yield powder keeps alliin and the enzyme alliinase apart until water reaches them, so allicin forms after you swallow the capsule. Red blood cells then turn allicin's sulfur compounds into hydrogen sulfide, one of the signals blood vessels use to relax. In a study of healthy adults aged 50 to 80, people who had taken garlic powder every day for two years or more had more elastic aortas than matched adults who had not. The aged extract goes the other way. Long aging trades raw garlic's harsh, short-lived compounds for S-allyl cysteine (SAC), which is stable and readily absorbed. Aged garlic has been studied for nitric oxide, the other signal vessels use to relax.*

Bergamot and CoQ10 complete the formula. Bergamot is a citrus fruit grown mostly on the coast of Calabria, Italy. CardioFlow uses its polyphenol fraction, the part of the fruit that carries flavonoids such as brutieridin and melitidin, for antioxidant defense. Coenzyme Q10 is a working part of the energy chain inside the mitochondria of every heart cell, and the heart's own supply peaks around age 20. In a two-month randomized, double-blind trial in healthy men, 100 mg a day roughly doubled the CoQ10 in their blood. It dissolves in fat, so taking CardioFlow with a meal suits it. Five ingredients, each with its own job and its own published research, in two capsules a day.*

## What it supports
- Supports healthy circulation and normal blood flow, out to your fingers*
- Supports healthy, flexible blood vessels*
- Supports heart-cell energy and everyday stamina, with CoQ10*
- Supports healthy recovery after a hard workout*
- Supports antioxidant defense and healthy cholesterol levels*

## How the formula works
- **Blood Flow to Your Fingers:** Nattokinase at the daily amount the Japan Nattokinase Association recommends, counted in fibrinolytic units. It supports healthy circulation out to your fingers.*
- **Supple Vessels:** Garlic two ways, allicin-yield powder and SAC-standardized aged extract, supports healthy, flexible blood vessels.*
- **Energy for Heart Cells:** CoQ10 works inside the mitochondria, where heart cells make their energy. It dissolves in fat, so take it with a meal.*
- **Antioxidant Defense:** Bergamot's polyphenol fraction, with brutieridin and melitidin, supports antioxidant defense and healthy cholesterol levels.*

## Core ingredients
- **Nattokinase**, 2,000 FU: the enzyme from natto, measured by its activity; supports healthy circulation and normal blood flow.*
- **Citrus bergamot polyphenolic fraction**, 300 mg: the part of the fruit that carries its flavonoids; supports antioxidant defense.*
- **High-allicin-yield garlic powder**, 250 mg: makes allicin once water reaches it; supports healthy blood vessels.*
- **SAC-standardized aged garlic extract**, 200 mg: aged for S-allyl cysteine, garlic's stable compound; supports cardiovascular wellness.*
- **Coenzyme Q10**, 100 mg: supports cellular energy production and antioxidant protection.*

## Why CardioFlow
- Nattokinase at 2,000 FU, the daily amount the Japan Nattokinase Association recommends.
- Garlic in two forms, allicin-yield powder and aged extract, for two garlic chemistries in one serving.*
- Five ingredients covering four jobs: blood flow, blood vessels, antioxidant defense and heart-cell energy.*
- 30 days in a bottle, two capsules with a meal.

## Suggested use
Adults take two capsules daily, preferably with a meal, or as directed by a qualified healthcare professional.

## Warnings
Do not exceed the recommended dose. Consult a qualified healthcare professional before use if you are pregnant or nursing, under 18 years of age, have a medical condition, or are taking prescription or over-the-counter medication, especially anticoagulants, antiplatelet medicines, aspirin, or medication affecting blood pressure. Discontinue use and seek medical advice if an adverse reaction occurs. Keep out of the reach of children. Do not use if the safety seal is damaged or missing. Store in a cool, dry place.

60 capsules, 30 servings. Dietary supplement.

*These statements have not been evaluated by the Food and Drug Administration. This product is not intended to diagnose, treat, cure, or prevent any disease.
TXT;

/* PressBalance (approved 2026-12-08): the approved first line as the pitch, 064's story, the approved benefits, the live
   four How it works tiles with the fourth carrying restful sleep, then 064's core ingredients and why, the label's
   directions word for word, and the label caution word for word with the label's own closing line in Warnings (the lines
   label_text_html() prints). 095 did not change it. */
$text['UPW-PRESSBALANCE-60'] = <<<'TXT'
Four plants for relaxed, flexible vessels and 200 mg of L-theanine for calm days and restful nights: two-sided support for healthy blood pressure.*

Two things move your blood pressure through the day: how relaxed your blood vessels are, and how your body answers a tense moment. Most blood pressure formulas stop at the first. PressBalance is built for both. Four plant ingredients are chosen for vessel tone, L-theanine for the stress side and CoQ10 for cellular energy. Six ingredients, two capsules a day with a meal.*

On the vessel side, each plant brings a different compound. Aged garlic extract is garlic changed by long aging, which trades raw garlic's harsh compounds for S-allyl cysteine (SAC). SAC is stable, and the body absorbs it readily. PressBalance standardizes its 400 mg of aged garlic to 1% SAC, so each serving gives 4 mg. In a six-week placebo-controlled crossover trial in healthy adults, aged garlic extract helped arteries keep their normal ability to widen when a methionine drink put them under strain. Hibiscus, the deep red calyx behind hibiscus tea, carries anthocyanins. Olive leaf carries oleuropein and hydroxytyrosol. Nitrate-standardized beetroot adds nitrate. Bacteria on your tongue and then your body turn it into nitric oxide, the molecule that signals artery walls to relax.*

The stress side belongs to L-theanine, the amino acid that makes a cup of tea feel calm. In a four-week randomized, double-blind trial in healthy adults, 200 mg a day eased stress-related symptoms and improved sleep quality scores. In a separate crossover study, L-theanine held back the rise in blood pressure that stressful mental tasks caused in the people who reacted most. Microencapsulated CoQ10 supports the cellular energy heart muscle runs on. In a two-month randomized trial in healthy men, 100 mg of CoQ10 a day roughly doubled the CoQ10 in their blood.*

## What it supports
- Supports healthy blood pressure, all day*
- Supports flexible arteries and healthy circulation*
- Supports a calm response to everyday stress*
- Supports relaxation and restful sleep*
- Supports cellular energy, stamina and recovery after exercise, with CoQ10, aged garlic and beetroot*

## How the formula works
- **Standardized Aged Garlic:** Aged garlic extract, standardized to S-allyl cysteine, supports healthy blood pressure.*
- **Two Polyphenol Families:** Hibiscus anthocyanins and olive leaf polyphenols support healthy vascular tone and circulatory balance.*
- **A Nitric Oxide Route:** Nitrate-standardized beetroot supplies the nitrate your body turns into nitric oxide, to support healthy circulation.*
- **Calm Under Pressure:** L-theanine from tea supports relaxation, a calm response to everyday stress and restful sleep, with CoQ10 for cellular energy.*

## Core ingredients
- **Aged garlic extract (standardized to 1% S-allyl-L-cysteine, providing 4 mg SAC)**, 400 mg: supports healthy blood pressure.*
- **Hibiscus sabdariffa extract**, 300 mg: brings the calyx's anthocyanins; supports healthy blood pressure.*
- **Olive leaf extract**, 200 mg: brings oleuropein and hydroxytyrosol; supports vascular health and antioxidant defense.*
- **L-theanine**, 200 mg: supports relaxation and a calm response to stress.*
- **Nitrate-standardized beetroot extract**, 100 mg: supports healthy circulation and vascular tone.*
- **Microencapsulated coenzyme Q10**, 100 mg: supports cellular energy production and antioxidant protection.*

## Why PressBalance
- Built for both sides of healthy pressure: four plant ingredients for your vessels and L-theanine for your stress response.*
- Aged garlic standardized to 1% SAC, so every serving gives 4 mg.
- L-theanine at 200 mg.
- 30 days in a bottle.

## Suggested use
Adults take two capsules daily, preferably with a meal, or as directed by a qualified healthcare professional.

## Warnings
Do not exceed the recommended dose. Consult a qualified healthcare professional before use if you are pregnant or nursing, under 18 years of age, have a medical condition, or are taking prescription or over-the-counter medication, particularly medication affecting blood pressure. Discontinue use and seek medical advice if an adverse reaction occurs. Keep out of the reach of children. Do not use if the safety seal is damaged or missing. Store in a cool, dry place.

60 capsules, 30 servings. Dietary supplement.

*These statements have not been evaluated by the Food and Drug Administration. This product is not intended to diagnose, treat, cure, or prevent any disease.
TXT;
/* UroBalance (approved 2026-12-08): the approved first line as the pitch and the approved About (both as 095 already
   carries them), the approved five benefits and four How it works cards, the approved core ingredients and why, the
   label's directions word for word, and the label caution word for word with the label's own closing line in Warnings. */
$text['UPW-UROBALANCE-60'] = <<<'TXT'
Eleven botanicals for a comfortable urinary tract, healthy flow and kidney support. It starts with 250 mg of high-PAC cranberry and 150 mg of cat's whiskers, plus pumpkin seed for men.*

UroBalance is built for comfortable days, healthy flow and kidney support, for women and men. Eleven botanicals in two capsules a day share four jobs. High-PAC cranberry supports urinary tract health and bladder comfort. Cat's whiskers and four more botanicals keep water moving. Pumpkin seed adds prostate wellness for men, and three antioxidant botanicals back the rest of your body.*

High-PAC cranberry is cranberry concentrated for its proanthocyanidins, or PACs. Cranberry's PACs are built with A-type links. The PACs of grape, apple, green tea and dark chocolate carry B-type links instead. That is why UroBalance uses an extract concentrated for PACs, at 250 mg. Cranberry reaches you fast: in healthy men, its compounds rose in the blood within 2 hours and in the urine on day one.*

Cat's whiskers is the leaf brewed as java tea across Southeast Asia. Its European Union herbal monograph recognizes its traditional use in increasing the amount of urine. Dandelion leaf, horsetail and nettle leaf carry monographs for the same traditional use. In a randomized, double-blind trial in healthy men, horsetail extract shifted fluid balance toward urine against placebo. Corn silk joins them on the flow side. Pumpkin seed, a traditional men's botanical, supports prostate wellness. Japanese knotweed root, a natural source of resveratrol, joins Japanese grape and pine seed for antioxidant defense.*

## What it supports
- Supports urinary tract health and bladder comfort*
- Supports normal urinary flow and healthy fluid balance*
- Supports kidney and urinary-system wellness*
- Supports prostate wellness in men*
- Supports antioxidant defense*

## How the formula works
- **Concentrated for PACs:** High-PAC cranberry brings the A-type proanthocyanidins cranberry is known for, to support urinary tract health and bladder comfort.*
- **Keeps water moving:** Cat's whiskers, dandelion leaf, horsetail and nettle leaf keep water moving. Each has a European Union herbal monograph for its traditional use in increasing the amount of urine.*
- **Kidney support:** Cat's whiskers, dandelion leaf, corn silk, horsetail and nettle leaf support kidney and urinary-system wellness and healthy fluid balance.*
- **Prostate wellness:** Pumpkin seed, a traditional men's botanical, supports prostate wellness.*

## Core ingredients
- **High-PAC cranberry extract**, 250 mg: concentrated for A-type proanthocyanidins; supports urinary tract health and bladder comfort.*
- **Orthosiphon stamineus (cat's whiskers) extract**, 150 mg: traditionally used to increase the amount of urine; supports normal urinary flow and fluid balance.*
- **Pumpkin-seed extract**, 100 mg: supports prostate wellness.*
- **Dandelion leaf extract**, 75 mg, and **corn silk extract**, 75 mg: support healthy fluid balance.*
- **Japanese grape extract**, 50 mg, and **pine-seed extract**, 40 mg: antioxidant botanicals.*
- **Horsetail extract** and **nettle leaf extract**, 35 mg each: traditionally used to increase the amount of urine.*
- **Knotweed root extract**, 35 mg: Japanese knotweed, a natural source of resveratrol, for antioxidant defense.*
- **Yam extract**, 35 mg: traditional support for comfort and balance.*

## Why UroBalance
- Four jobs in one serving: urinary comfort, healthy flow, kidney support and prostate wellness for men.*
- Cranberry concentrated for its A-type PACs, at 250 mg.
- Four botanicals with their own European Union herbal monographs.
- Eleven botanicals in two capsules a day.
- 30 days in a bottle.

## Suggested use
Adults take two capsules daily, preferably with a meal, or as directed by a qualified healthcare professional.

## Warnings
Do not exceed the recommended dose. Consult a qualified healthcare professional before use if you are pregnant or nursing, under 18 years of age, have a medical condition, or are taking prescription or over-the-counter medication, particularly medication affecting blood pressure. Discontinue use and seek medical advice if an adverse reaction occurs. Keep out of the reach of children. Do not use if the safety seal is damaged or missing. Store in a cool, dry place.

60 capsules, 30 servings. Dietary supplement.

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

/* PrimeMax (approved 2026-12-08): 064's story with the approved first line as the pitch, the approved benefits and the
   four How it works tiles under their approved band ("One formula, five jobs, two capsules a day."), then 064's core
   ingredients and why, the label's directions word for word, and the label caution word for word with the label's own
   closing line in Warnings (no "Stop use and consult...": the label does not print it). 095 did not change it. */
$text['UPW-PRIMEMAX-60'] = <<<'TXT'
Healthy testosterone, drive, strength, energy and calm, from tongkat ali, ashwagandha, gelatinized maca, Korean red ginseng, saffron, zinc and boron.*

Drive depends on more than testosterone. Testosterone sets the tone, the cortisol a hard week leaves behind pulls against it, and desire runs on a path of its own. PrimeMax is formulated to work on all three. Its tongkat ali root extract is standardized to 1% eurycomanone, the marker compound researchers measure. In a randomized trial, 200 mg a day of a standardized tongkat ali extract lowered cortisol and raised testosterone against placebo in moderately stressed adults. Ashwagandha works the same stress side: a standardized root extract lowered morning cortisol against placebo in stressed adults, and in men aged 40 to 70 an ashwagandha extract raised DHEA-S and testosterone against placebo.*

The forms carry the rest. Zinc comes as bisglycinate, zinc bound to glycine, which was absorbed better than zinc gluconate in a head-to-head study. Zinc helps maintain normal testosterone levels. Gelatinized maca is the form used in a 12-week randomized trial on desire, where it supported desire in healthy men while their testosterone stayed level. Korean red ginseng is standardized to 12% ginsenosides, its active compounds, and in a three-week randomized trial in healthy middle-aged adults, Korean red ginseng extract eased self-rated fatigue against placebo. Pine bark extract brings 95% OPC; a French maritime pine bark extract supported nitric oxide-dependent blood flow in healthy young men. Saffron covers mood: in a placebo-controlled trial in healthy adults with low mood, a standardized saffron extract lifted mood scores.*

Nine ingredients, each printed with its own amount. Two capsules a day, with a meal.

## What it supports
- Supports healthy testosterone levels*
- Supports drive and desire*
- Supports strength, stamina and recovery in training*
- Supports steady daily energy and healthy circulation*
- Supports calm under pressure, a positive mood and restful sleep*

## How the formula works
- **Healthy Testosterone:** Tongkat ali, standardized to 1% eurycomanone, with ashwagandha, zinc bisglycinate and boron.*
- **Drive and Desire:** Gelatinized maca, studied for desire in healthy men, on a path of its own beside testosterone.*
- **Strength and Energy:** Ashwagandha for strength and stamina in training, Korean red ginseng at 12% ginsenosides for energy, pine bark for circulation.*
- **Calm and Sleep:** Ashwagandha, tongkat ali and saffron extract for stress, mood and restful sleep.*

## Core ingredients
- **Gelatinized maca root extract (20:1)**, 300 mg: supports healthy drive and desire.*
- **Tongkat ali root extract (1% eurycomanone)**, 200 mg: supports male vitality and healthy testosterone levels.*
- **Ashwagandha extract**, 200 mg: supports a healthy response to stress.*
- **Korean red ginseng root extract (12% ginsenosides)**, 100 mg: supports energy and stamina.*
- **Pine bark extract (95% OPC)**, 80 mg: supports healthy circulation and antioxidant defense.*
- **Saffron extract**, 28 mg: supports a positive mood.*
- **Zinc (as zinc bisglycinate)**, 15 mg (136% DV): helps maintain normal testosterone levels.*
- **Black pepper extract (95% piperine)**, 5 mg, and **boron (as boron glycinate)**, 3 mg.

## Why PrimeMax
- Three sides of drive in one formula: hormones, stress and desire.*
- Tongkat ali at 200 mg, standardized to 1% eurycomanone. In a randomized trial, a standardized tongkat ali root extract lowered cortisol and raised testosterone against placebo.*
- Saffron extract at 28 mg for a positive mood, and zinc as bisglycinate, absorbed better than zinc gluconate in a head-to-head study.*
- Nine ingredients, each printed with its own amount; 30 days in a bottle.

## Suggested use
Adults take two capsules daily, preferably with a meal, or as directed by a qualified healthcare professional.

## Warnings
Do not exceed the recommended dose. Consult a qualified healthcare professional before use if you are pregnant or nursing, under 18 years of age, have a medical condition, or are taking prescription or over-the-counter medication, particularly medication affecting blood pressure. Discontinue use and seek medical advice if an adverse reaction occurs. Keep out of the reach of children. Do not use if the safety seal is damaged or missing. Store in a cool, dry place.

60 capsules, 30 servings. Dietary supplement.

*These statements have not been evaluated by the Food and Drug Administration. This product is not intended to diagnose, treat, cure, or prevent any disease.
TXT;
/* Thrive (approved 2026-12-08): 064's story with the approved first line as the pitch, the approved benefits and the four
   How it works tiles under their approved band ("One formula. Five jobs. Two tablets a day."), then 064's core
   ingredients and why, the label's directions word for word, and the label caution word for word with the label's own
   closing line in Warnings (no "Stop use and consult...": the label does not print it). 095 did not change it. */
$text['UPW-THRIVE-60'] = <<<'TXT'
22 essential nutrients in the forms that matter, 42 fruits and vegetables and LactoSpore®, for energy, immune support and the gaps in a busy diet.*

Thrive covers the daily basics, and it starts with the forms. Vitamin E comes as d-alpha tocopheryl succinate, the natural form; in a study that tagged natural and synthetic vitamin E side by side, the body held on to the natural form about twice as well. B12 comes as methylcobalamin, a form found in food and in your body, in place of the synthetic cyanocobalamin many supplements use. Vitamin D comes as D3, the form your skin makes in sunlight, with magnesium, zinc and selenium as amino acid chelates; in a 60-day randomized trial, chelated magnesium was absorbed better than magnesium oxide.*

Then come the pairs. The enzymes that activate vitamin D rely on magnesium, and Thrive carries both. The B vitamins work as a relay in the steps that turn food into energy, so Thrive gives the whole group, from thiamin to biotin. Vitamin C, at 370% of the Daily Value, helps recycle vitamin E, the antioxidant that protects cell membranes.*

And it goes past the basics. Spirulina, 333 mg, is a blue-green microalga rich in protein and phycocyanin, its blue pigment; in a four-week placebo-controlled study in trained men, spirulina raised blood glutathione and extended running time. A 42-fruit-and-vegetable blend runs from blueberry and pomegranate to broccoli and spinach. Bromelain, papain, amylase and lipase come with LactoSpore®, a spore-forming probiotic whose spores held up to heat and simulated stomach acid in lab tests, which suits a pressed tablet. Two tablets a day, with a meal.*

## What it supports
- Supports steady daily energy and less tiredness*
- Supports a healthy immune system*
- Helps fill the nutrient gaps in a busy diet*
- Supports a calm, focused mind and a sharp memory*
- Supports healthy digestion and a balanced gut*

## How the formula works
- **Energy and Focus:** The full B group with B12 as methylcobalamin, vitamin C and chelated magnesium, plus spirulina.*
- **Immune Support:** Vitamins A, C and D3, with zinc and selenium bound to amino acids, and echinacea root.*
- **Fills the Gaps:** 22 essential nutrients and a blend of 42 fruits and vegetables, from blueberry to spinach.*
- **Healthy Digestion:** LactoSpore®, a spore-forming probiotic, with bromelain, papain, amylase and lipase.*

## Core ingredients
- **Vitamins A, C, D, E and the full B group:** vitamin A 3,000 mcg (67% beta-carotene), vitamin C 333 mg, vitamin D3 6.7 mcg, vitamin E (as d-alpha tocopheryl succinate) 44 mg, B12 (as methylcobalamin) 67 mcg and folate 453 mcg DFE (267 mcg folic acid), with thiamin, riboflavin, niacin, B6, biotin and pantothenic acid.*
- **Minerals:** calcium 117 mg, magnesium 67 mg, zinc 10 mg and selenium 33 mcg, with magnesium, zinc and selenium as amino acid chelates, plus copper, manganese, chromium (as chromium polynicotinate) and potassium.*
- **Spirulina**, 333 mg, with **wheat grass**, 133 mg, **safflower**, 67 mg, gotu kola, green tea leaf extract and echinacea.*
- **42 Fruit & Vegetable Proprietary Blend**, 210 mg: blueberry, cranberry, pomegranate, acai, broccoli, beet, spinach, goji and 34 more.*
- **Enzyme Complex (from plants)**, 52.7 mg: bromelain, papain, amylase, lipase and LactoSpore® (Bacillus coagulans).*

## Why Thrive
- Natural-form vitamin E, B12 as methylcobalamin, and magnesium, zinc and selenium as amino acid chelates.
- Nutrients that work in pairs: vitamin D3 with magnesium, vitamin C with vitamin E, and the full B group.*
- 22 essential nutrients and 42 fruits and vegetables, with spirulina, plant enzymes and a spore-forming probiotic, in two tablets a day.
- 30 days in a bottle.

## Suggested use
2 tablets taken daily, preferably with meals, or as directed by a healthcare professional.

Tablets with a vegetable coating.

## Warnings
Do not exceed recommended dose. This product should be consumed with at least a full glass of liquid. Consuming this product without enough liquid may cause choking. Do not consume this product if you have difficulty in swallowing. Pregnant or nursing mothers, children under 18, and individuals with a known medical condition should consult a physician before using this or any dietary supplement. This product is manufactured and packaged in a facility which may also process milk, soy, wheat, egg, peanuts, tree nuts, fish and crustacean shellfish. Notice: most people should not experience "niacin skin flush" when using this product; however, a few sensitive individuals may experience some flushing. Do not take on an empty stomach. Keep out of the reach of children. Do not use if the safety seal is damaged or missing. Store in a cool, dry place.

*These statements have not been evaluated by the Food and Drug Administration. This product is not intended to diagnose, treat, cure, or prevent any disease.
TXT;

return [
    'text' => $text,
    'was' => [
        /* 064's own text, and the two 064 accepted (063's text and the live text 063 replaced) */
        'UPW-CELLIFEIQ-60' => ['20106cd63b0bd0f77a139670b645eb656cd8f12ce5a32925d3d3538c11df25bf', '44925fe4c42633c22c21700966e9048d060997750ea7bc6724a23b28781149f7', 'a02aa5e69eff5cd395c33866ffacd6e4ca25ff37bce211a976d0d62e17a7ec1d'],
        /* 064's own text, and the two 064 accepted (063's text and the live text 063 replaced); 095 did not touch OnFire */
        'UPW-ONFIRE-60' => ['36d8497b915b13caa00d2481e5a732a34ae8a3ca6446abb2771bd59ffc624e17', '367f9a633dea7e9707729d1badeb643134dae982c2d9dfbec442c96c9fba5558', '71d541a4f11f13c7495c6db056a20f6a1cbe212dfef94b615e571eeb5a499900'],
        /* 064's own text, and the two 064 accepted (063's text and the live text 063 replaced); 095 did not touch CardioFlow */
        'UPW-CARDIOFLOW-60' => ['da8fba0beb419319c9224bae2c7be07aef70b7a70f675ba6d0ce33ede3c99b29', '6f0633182040dd180fecbf2b0262ae3c562c0a058832146df97373509f065c6c', 'a5bc9144b80ee43ffae75c81752de9a4174fc2393b098e2134a79fa9f685cb25'],
        /* 064's own text, and the two 064 accepted (063's text and the live text 063 replaced); 095 did not touch PressBalance */
        'UPW-PRESSBALANCE-60' => ['b394ffd9faed70d43d517a726024cb34221a0a46a3953939ba308fa64203b811', '6dce13a4a38e072d8152b1ebbc71dd5f2e354974f6c5a03d2953561a65c5087a', 'a348e47a80df3ba66a2fac226601fc186c089f3dd8bd17696640ab90be8a455b'],
        /* 095's text (the live fixes changed UroBalance), 064's own text, and the two both accepted (063's text and the live
           text 063 replaced) */
        'UPW-UROBALANCE-60' => ['8245135be5a04f2bee4c496c90d2ec2c40d7240453b910dcf24d036f5c3327e9', 'aef7d149d6633bfb1646d905940235e82e1f175e697e0b64f22b0b2821777f5a', 'b87562a02519d384efb3bec59b8f7d11bd00348c7afc7d467365b3f0d53b3719', '3efa3c009d1a451376db3da20ff910d0e031500d4e32a16d53476abcd6789f72'],
        /* 064's own text and the two 064 accepted (063's text and the live text 063 replaced), which are also every digest
           095 accepted, and 095's own text (the live fixes, 2026-12-08) */
        'UPW-GLUCOSEMAX-60' => ['819ece99f99dce4110dc8218b68f320917013c359373ac3569b510638ace598e', '0b9882baa6e43b064ee5a936aa3c16aef61855d9de3e7ca654fbc5dfcc797c0c', 'b34f0bdfd8ade8af5a2b63d066817f2a0c9b70562137c411c00f4a5df4cdf05c', 'a9557e5f177152422d654a9400bfbd7885907f3bd5c8f8feec8f96ee66923c2c'],
        /* 064's own text and the two 064 accepted (063's text and the live text 063 replaced), which are also every digest
           095 accepted, and 095's own text (the live fixes, 2026-12-08) */
        'UPW-MAXDETOX-60' => ['e8b7542070d27fd98b4aa65a55fdd8e7c89698e08942fbd89d55b1681a48cfeb', '4871c2738f02c8cb1624bba054f7c35979a8595138b5368b63d61ba6753171b4', 'd047ca3c6c59937f4b4ca67aa77c67748631d305b00f6323645413c66e18f406', '88a234544d834933bf6c18244618740d6d53e0171ed955800622e6b55b6e00f3'],
        /* 064's own text, and the two 064 accepted (063's text and the live text 063 replaced); 095 did not touch PrimeMax */
        'UPW-PRIMEMAX-60' => ['c76834e6e1820942dd976b25f1bbe74269885c7e46165c8f7e6fb1da2ce0f050', 'c81374fd381036ad3784024c591fb548465d92e96959b7f4d939ce20e2d3e601', 'f7b551f5ac77224b95229aabbc22d6d3910c26354bd36c1517973ca4f6b7ebc8'],
        /* 064's own text, and the two 064 accepted (063's text and the live text 063 replaced); 095 did not touch Thrive */
        'UPW-THRIVE-60' => ['844ddcc5de85293bfce056a555ff92c54668e8906b267d7b4a24bbc3252cbf42', '7735047a25c68e0224368f315a7f1865392dd0add4d0e10b362d1c944dee46eb', 'dc2916afe70a12c8564d210b73dc7f084ba13b2ff0a7767bef0900a6fb7c70e9'],
    ],
];
