<?php
declare(strict_types=1);

/*
 * Label text for the six launch products, taken from the owner's product information sheets.
 *
 * Written in the admin description format (## heading, - bullet, **bold**). It is placed only on
 * products that are still DRAFTS and have no description (or, for CellifeIQ, still carry the old
 * 30-ingredient text of the previous formula). Nothing already published is touched, because a
 * change to a published product would take it off sale until it is published again. Every claim
 * here still goes live only through Admin > Products > Publish with the claims approval in place.
 *
 * Open items for the owner are listed in docs/LAUNCH-CATALOGUE.md.
 */

return [
    'version' => '20261010_028',
    'description' => 'label text for the six launch products (drafts only)',
    'up' => static function (mysqli $db): void {
        if (!migration_table_exists($db, 'eshop_products')) return;   /* a fresh install has no catalogue yet */
        $copy = [];

        $copy['UPW-PRESSBALANCE-60'] = <<<'TXT'
PressBalance is a daily dietary supplement for blood pressure and circulation support.*

## What it supports
- Supports healthy blood pressure already within the normal range*
- Supports healthy circulation and vascular tone*
- Supports a calm cardiovascular response*
- Supports antioxidant protection*
- Supports cellular energy for heart and vascular wellness*

## How the formula works
- **Targeted blood pressure support:** SAC-standardized aged garlic extract and hibiscus help support healthy blood pressure already within the normal range.*
- **Vascular function support:** Olive leaf and nitrate-standardized beetroot help support circulation, vascular tone, and nitric-oxide-related blood flow.*
- **Relaxation and calm support:** L-theanine helps support relaxation and a calm stress response, making the formula more rounded for daily wellness.*
- **Cellular energy support:** Microencapsulated CoQ10 helps support heart-focused cellular energy production and antioxidant defense.*

## Core ingredients
- **Aged garlic extract**, 400 mg: SAC-standardized support for cardiovascular wellness and healthy blood pressure.*
- **Hibiscus sabdariffa extract**, 300 mg: botanical support for blood pressure and vascular health.*
- **Olive leaf extract**, 200 mg: antioxidant and vascular-support ingredient.*
- **Nitrate-standardized beetroot extract**, 200 mg: supports nitric-oxide-related circulation and vascular function.*
- **L-theanine**, 200 mg: promotes relaxation and calm support.*
- **Microencapsulated coenzyme Q10**, 100 mg: supports cellular energy production and antioxidant protection.*

## Why PressBalance
- Combines blood-pressure, circulation, calm-support, and cellular-energy ingredients in one daily formula.*
- Built for broad cardiovascular wellness support rather than a single-ingredient approach.*

60 capsules, 30 servings. Dietary supplement.
TXT;

        $copy['UPW-CARDIOFLOW-60'] = <<<'TXT'
CardioFlow is a daily dietary supplement for cardiovascular support.*

## What it supports
- Supports heart health*
- Supports healthy circulation*
- Supports vascular wellness*
- Supports antioxidant defense*
- Supports cellular energy production*

## How the formula works
- **Garlic and aged garlic support:** Combines high-allicin garlic powder with SAC-standardized aged garlic extract to support cardiovascular wellness and circulation.*
- **Circulation and flow support:** Nattokinase and citrus bergamot help support healthy circulation and vascular function.*
- **Heart energy support:** Coenzyme Q10 helps support cellular energy production for cardiovascular health.*
- **Daily cardiovascular wellness:** A targeted blend designed to support heart health, healthy circulation, and antioxidant defense in one daily formula.*

## Core ingredients
- **Garlic complex:** high-allicin-yield garlic powder and SAC-standardized aged-garlic extract
- **Circulation support:** nattokinase (2,000 FU) and citrus bergamot polyphenolic fraction
- **Heart energy nutrient:** coenzyme Q10
- **Antioxidant and vascular support:** garlic, bergamot, CoQ10

## Why CardioFlow
- Combines cardiovascular botanicals and targeted actives for broad daily heart and circulation support.*
- Pairs circulation-support ingredients with CoQ10 to support vascular health and heart-focused cellular energy.*

60 capsules, 30 servings. Dietary supplement.
TXT;

        $copy['UPW-CELLIFEIQ-60'] = <<<'TXT'
CellifeIQ is a daily dietary supplement for cellular renewal and antioxidant support.*

## What it supports
- Helps protect cells from oxidative stress*
- Supports glutathione activity and antioxidant recycling*
- Supports immune resilience and recovery*
- Supports energy-producing cellular processes*
- Supports stem cell vitality and healthy aging*
- Supports cellular renewal and whole-body wellness*

## How the formula works
- **Dual glutathione system:** Features L-glutathione and S-acetyl-L-glutathione, supported by N-acetyl-L-cysteine to help nourish the body's glutathione network.*
- **Bioavailability focus:** Combines multiple glutathione forms with supportive nutrients and antioxidant cofactors for enhanced daily cellular support.*
- **Immune defense support:** With beta glucan, astragalus, vitamins C, D3 and E, selenium and zinc to help support healthy immune function.*
- **Longevity, stem cell and cellular renewal support:** NMN, blue-green algae, aloe polymannose and L-glutamine help support healthy aging, stem cell vitality, and cellular regeneration pathways.*

## Core ingredients
- **Dual glutathione blend:** L-glutathione, S-acetyl-L-glutathione, N-acetyl-L-cysteine
- **Antioxidant nutrients:** vitamin C, vitamin D3, vitamin E, selenium, zinc
- **Advanced botanical antioxidants:** alpha lipoic acid, resveratrol, quercetin, sulforaphane, turmeric, moringa, grape seed, pomegranate, blueberry, schisandra
- **Immune support blend:** yeast beta glucan, astragalus
- **Longevity and stem cell support blend:** NMN, blue-green algae, aloe polymannose, L-glutamine

## Why dual glutathione matters
- Two glutathione forms provide broader daily support.*
- Paired with NAC and cofactors to support the body's natural glutathione pathways.*

30 capsules, 15 servings. Dietary supplement.
TXT;

        $copy['UPW-GLUCOSEMAX-60'] = <<<'TXT'
GlucoseMax is a daily dietary supplement for blood sugar and metabolic support.*

## What it supports
- Supports healthy blood sugar levels already within the normal range*
- Supports healthy insulin sensitivity and glucose utilization*
- Supports healthy carbohydrate metabolism and weight management efforts*
- Supports healthy energy and reduces occasional fatigue*
- Supports overall metabolic balance and wellness*
- Provides antioxidant protection against oxidative stress*

## How the formula works
- **Healthy blood sugar balance:** Bitter melon, gymnema, and cinnamon help support healthy glucose levels already within the normal range.*
- **Insulin sensitivity support:** Alpha-lipoic acid, chromium, and banaba leaf support healthy insulin function and glucose uptake by cells.*
- **Carbohydrate metabolism support:** Chromium and biotin support the body's normal metabolism of carbohydrates, fats, and proteins.*
- **Energy and vitality support:** B vitamins and magnesium help support healthy energy production and reduce occasional fatigue related to metabolic stress.*

## Core ingredients
- **Bitter melon extract**, 500 mg: traditionally used to support healthy glucose metabolism and blood sugar balance.*
- **Gymnema sylvestre extract**, 400 mg: supports healthy sugar metabolism and helps reduce sugar cravings.*
- **Cinnamon bark extract**, 300 mg: supports healthy blood sugar already within the normal range and carbohydrate metabolism.*
- **Banaba leaf extract**, 200 mg: supports glucose metabolism and healthy blood sugar levels already within normal range.*
- **Alpha-lipoic acid**, 150 mg: antioxidant that supports insulin sensitivity and glucose uptake by cells.*
- **Chromium (as chromium picolinate)**, 200 mcg: essential mineral that supports healthy insulin function and carbohydrate metabolism.*
- **B-vitamin complex:** supports energy production and healthy metabolic function.*
- **Magnesium (as magnesium glycinate)**, 100 mg: supports glucose metabolism, energy production, and muscle function.*
- **BioPerine black pepper extract**, 5 mg: enhances nutrient absorption and bioavailability.*

## Why GlucoseMax
- Combines traditional herbal wisdom with modern science.*
- Supports healthy blood sugar and insulin function.*
- Promotes metabolic balance and healthy energy.*

## Directions
Take 2 capsules daily with food, or as directed by your healthcare professional.

Non-GMO. Gluten free. 30 capsules, 15 servings. Dietary supplement.
TXT;

        $copy['UPW-UROBALANCE-60'] = <<<'TXT'
UroBalance is a daily dietary supplement for urinary and prostate support.*

## What it supports
- Supports urinary tract health and comfort*
- Supports normal urinary flow and fluid balance*
- Supports prostate health and male urinary wellness*
- Supports antioxidant defense*
- Supports healthy elimination and daily comfort*

## How the formula works
- **Urinary tract support:** High-PAC cranberry and cat's whiskers provide targeted botanical support for urinary tract wellness and comfort.*
- **Urinary flow support:** Pumpkin seed, corn silk, dandelion and nettle support normal urinary flow and healthy fluid balance.*
- **Prostate wellness support:** Pumpkin seed, nettle, yam and pine seed support male urinary and prostate wellness.*
- **Broad botanical formula:** Eleven complementary extracts support urinary, antioxidant and everyday wellness in one daily formula.*

## Core ingredients
- **High-PAC cranberry extract**, 250 mg: supports urinary tract health and comfort.*
- **Orthosiphon stamineus (cat's whiskers) extract**, 150 mg: supports urinary flow and healthy fluid balance.*
- **Pumpkin-seed extract**, 100 mg: supports prostate and urinary wellness.*
- **Dandelion leaf**, 75 mg, **and corn-silk extract**, 75 mg: support natural fluid balance and urinary comfort.*
- **Japanese grape extract**, 50 mg, **and pine-seed extract**, 40 mg: provide complementary antioxidant botanical support.*
- **Horsetail, yam, nettle leaf and knotweed root**, 35 mg each: complete the urinary and prostate-support botanical system.*

## Why UroBalance
- Eleven complementary botanical extracts selected for urinary tract, flow and prostate support.*
- Combines targeted urinary botanicals with antioxidant and fluid-balance support.*
- A complete 60-capsule, 30-serving supply for consistent daily use.*

60 capsules, 30 servings. Dietary supplement.
TXT;

        $copy['UPW-PRIMEMAX-60'] = <<<'TXT'
PrimeMax is a daily dietary supplement for male vitality and performance support.*

## What it supports
- Supports male vitality and physical performance*
- Supports stamina, energy and endurance*
- Supports healthy hormonal function already within the normal range*
- Supports stress resilience and recovery*
- Supports antioxidant and circulatory wellness*

## How the formula works
- **Male vitality support:** Tongkat ali, maca, Korean red ginseng, zinc and boron support daily male vitality and physical performance.*
- **Stress and adaptation support:** Ashwagandha helps support a balanced stress response, resilience and sustained daily wellness.*
- **Energy and stamina support:** Maca, red ginseng and pine bark support energy, endurance and an active lifestyle.*
- **Comprehensive daily formula:** Nine targeted botanicals and minerals work together in one convenient two-capsule serving.*

## Core ingredients
- **Gelatinized maca root extract (20:1)**, 300 mg: supports energy, stamina and vitality.*
- **Tongkat ali root extract (1% eurycomanone)**, 200 mg: supports male vitality and healthy hormonal function.*
- **Ashwagandha extract**, 200 mg: supports stress resilience and daily performance.*
- **Korean red ginseng root extract (10% ginsenosides)**, 100 mg: supports energy and endurance.*
- **Pine bark extract (95% OPC)**, 80 mg: provides antioxidant and circulation support.*
- **Saffron** 28 mg, **zinc** 15 mg, **boron** 3 mg, **black pepper** 5 mg: complete the formula with mood, mineral and bioavailability support.*

## Why PrimeMax
- Nine targeted ingredients for male vitality, stamina, performance and daily resilience.*
- Combines adaptogens, performance botanicals and essential minerals in one formula.*
- A complete 60-capsule, 30-serving supply for consistent daily use.*

60 capsules, 30 servings. Dietary supplement.
TXT;

        $set = $db->prepare("UPDATE eshop_products SET description=?
            WHERE sku=? AND status='0' AND (description IS NULL OR TRIM(description)='' OR description LIKE '%Introducing CellifeIQ%')");
        if (!$set) throw new RuntimeException('product copy prepare failed');
        foreach ($copy as $sku => $text) {
            $set->bind_param('ss', $text, $sku);
            if (!$set->execute()) throw new RuntimeException('product copy failed for '.$sku);
        }
    },
];
