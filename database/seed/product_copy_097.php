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

return [
    'text' => $text,
    'was' => [
        /* 064's own text, and the two 064 accepted (063's text and the live text 063 replaced) */
        'UPW-CELLIFEIQ-60' => ['20106cd63b0bd0f77a139670b645eb656cd8f12ce5a32925d3d3538c11df25bf', '44925fe4c42633c22c21700966e9048d060997750ea7bc6724a23b28781149f7', 'a02aa5e69eff5cd395c33866ffacd6e4ca25ff37bce211a976d0d62e17a7ec1d'],
    ],
];
