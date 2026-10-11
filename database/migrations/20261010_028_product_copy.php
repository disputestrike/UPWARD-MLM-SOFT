<?php
declare(strict_types=1);

/*
 * Label text for the nine Upward products, and the three older products back in the line.
 *
 * The six new products: text from the owner's information sheets. Directions are the ones already
 * approved on GlucoseMax (2 capsules daily with food); every product also carries the FDA statement
 * and the standard safety wording. MaxDetox, Thrive and OnFire: the owner brought them back into the
 * line. They keep their original approved text, their stock and their prices; this restores them from
 * retirement to DRAFT (never to published) under the names printed on their labels.
 *
 * Text is written in the admin description format (## heading, - bullet, **bold**) and placed only on
 * DRAFT products that have no description yet (or still carry an earlier machine-written or legacy
 * text). Nothing already published is touched, because a change to a published product takes it off
 * sale until it is published again. Products go live through Admin > Launch checklist or
 * Admin > Products > Publish.
 *
 * Open items for the owner are listed in docs/LAUNCH-CATALOGUE.md.
 */

return [
    'version' => '20261010_028',
    'description' => 'label text for the nine products; MaxDetox, Thrive and OnFire back in the line as drafts',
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

Non-GMO. Gluten free.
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
TXT;

        /* The three older products: original approved text, reformatted into sections. */
        $copy['UPW-MAXDETOX-60'] = <<<'TXT'
MaxDetox is an herbal cleansing supplement that supports intestinal cleansing and the removal of colonic waste.*

MaxDetox offers a gentle and natural approach to cleansing your body while relieving occasional constipation. It combines the power of Cascara Sagrada, a time-tested natural laxative, with Fennel Seed Powder and Psyllium Husk Powder, delivering a trifecta of digestive support. Say goodbye to harmful toxins and waste while promoting digestive health and colon function.*

MaxDetox is your vegan-friendly solution that does not require fasting, providing a holistic approach to a cleaner, healthier you.

## Benefits and what it supports
- Gentle and natural body cleansing*
- Relief from occasional constipation*
- Promotion of digestive health and colon function*
- Elimination of harmful toxins and waste*
- Vegan-friendly and fasting-free

## Suggested use
- **For occasional use:** Take 1 to 2 capsules at bedtime with 8 ounces of water, or as directed by a healthcare professional.
- **Short-term cleansing program:** Take 1 to 2 capsules at bedtime with 8 ounces of water for up to 15 days, or as directed by a healthcare professional. Do not repeat the cleansing program for at least 6 to 8 weeks.
TXT;

        $copy['UPW-THRIVE-60'] = <<<'TXT'
Thrive is a mineral complex with a food-based blend and vitamin D from lichen, for daily wellness and energy support.*

Thrive is a comprehensive and potent multivitamin designed to provide a full spectrum of vitamins, minerals, and antioxidants derived from real fruits and vegetables. This vegan and gluten-free supplement aims to support overall health by delivering essential nutrients that may be lacking in daily diets.*

## Key highlights
- **Nutrient-rich formula:** Packed with the highest and best nutraceutical ingredients, Thrive offers a comprehensive blend of essential nutrients.
- **All-inclusive support:** Thrive serves as an all-inclusive premium dietary supplement, providing a one-stop solution to balance your diet.
- **Vitamin and complex support:** Clinically shown to contain the most important vitamins and high-quality complexes, Thrive promotes overall health.
- **Maintains proper balance:** Thrive is formulated to help maintain your body's proper balance of vitamins and minerals, contributing to overall well-being.
- **Heart, brain, and nerve health:** Nurtures heart, brain, and nerve health with its targeted combination of nutrients.*
- **Antioxidant protection:** Delivers antioxidant protection to combat oxidative stress and support overall cellular health.*
- **Organic, non-GMO ingredients:** Formulated with organic, non-GMO ingredients extracted from 12 fruits and vegetables, ensuring a natural and wholesome foundation for health support.
- **Equivalent of five servings daily:** Offers the equivalent of five servings of produce daily, providing a convenient and concentrated source of vital nutrients.
- **Inflammation support:** Effectively combats inflammation, contributing to a healthy inflammatory response in the body.*
- **Immunity support:** Supports immunity through a combination of nutrients that may contribute to a robust immune system.*

## Benefits and what it supports
- Comprehensive nutritional support*
- Heart health*
- Eye health*
- Cardiovascular health*
- Brain health*
- Nerve health*
- Antioxidant protection*
- Immune system support*
- Inflammation support*
- Bioavailable vitamins and minerals*
- Cellular health*
- Overall well-being*
- Energy metabolism*
- Oxidative stress management*

With vitamin D, zinc and potassium.

## Suggested use
Take 2 capsules daily, preferably with meals, or as directed by a healthcare professional.
TXT;

        $copy['UPW-ONFIRE-60'] = <<<'TXT'
OnFire is a metabolic and energy support supplement with MCT, turmeric, coenzyme and L-carnitine.*

OnFire is your ultimate super fat burner dietary supplement, armed with medium-chain triglycerides (MCTs) and a proprietary blend of Spirulina Powder, L-Phenylalanine, L-Tyrosine, L-Methionine, Bromelain and more, ready to deliver easy energy creation and conversion.*

OnFire may help you burn more calories, reduce your appetite, and enhance your cognitive and physical performance.*

This vegan-friendly and gluten-free formula is encapsulated for your convenience, offering gradual ingredient release throughout the day. Incorporate OnFire into your daily routine once or twice, with meals, as you pursue your weight loss and fitness goals.*

## Benefits and what it supports
- Calorie burning and appetite suppression*
- Enhanced cognitive function and physical performance*
- Gradual release for all-day energy*
- Antioxidant and anti-inflammatory support*
- Vegan-friendly and gluten-free

## Suggested use
Take 4 capsules daily, preferably with meals. For best results, take 2 capsules with 8 ounces of water before breakfast and again before dinner.
TXT;

        /* What every product carries at the foot of its text. */
        $fda = '*These statements have not been evaluated by the Food and Drug Administration. This product is not intended to diagnose, treat, cure, or prevent any disease.';
        $warnings = "## Warnings\nKeep out of the reach of children. If you are pregnant, nursing, taking medication or have a medical condition, consult your healthcare professional before use. Stop use and consult a healthcare professional if you have an adverse reaction.";
        $directionsSix = "## Directions\nTake 2 capsules daily with food, or as directed by your healthcare professional.";
        $facts = [   /* what is printed on each pack */
            'UPW-PRESSBALANCE-60' => '60 capsules, 30 servings. Dietary supplement.', 'UPW-CARDIOFLOW-60' => '60 capsules, 30 servings. Dietary supplement.',
            'UPW-UROBALANCE-60' => '60 capsules, 30 servings. Dietary supplement.', 'UPW-PRIMEMAX-60' => '60 capsules, 30 servings. Dietary supplement.',
            'UPW-GLUCOSEMAX-60' => '30 capsules, 15 servings. Dietary supplement.', 'UPW-CELLIFEIQ-60' => '30 capsules, 15 servings. Dietary supplement.',
            'UPW-MAXDETOX-60' => '60 capsules. Dietary supplement.', 'UPW-THRIVE-60' => '60 capsules. Dietary supplement.', 'UPW-ONFIRE-60' => '60 capsules. Dietary supplement.',
        ];
        $legacyNames = ['UPW-MAXDETOX-60' => ['MaxDetox', 'Max Detox and Cleanse%'], 'UPW-THRIVE-60' => ['Thrive', 'Thrive Advance Multivitamin%'], 'UPW-ONFIRE-60' => ['OnFire', 'Onfire with MCT%']];

        /* ---- bring the three older products back from retirement, as drafts, under their label names ---- */
        migration_add_column($db, 'eshop_products', 'sku', 'VARCHAR(64) NULL');
        $hasCode = migration_column_exists($db, 'eshop_products', 'product_code');
        foreach ($legacyNames as $sku => [$label, $oldName]) {
            $exists = $db->prepare('SELECT 1 FROM eshop_products WHERE sku=?'.($hasCode ? ' OR product_code=?' : '').' LIMIT 1');
            if ($hasCode) $exists->bind_param('ss', $sku, $sku); else $exists->bind_param('s', $sku);
            $exists->execute();
            if ($exists->get_result()->fetch_row()) continue;   /* already adopted (or entered in admin): leave it */
            /* only a retired row is adopted: a product that is on sale under that old name is never taken off it */
            $find = $db->prepare("SELECT product_id FROM eshop_products WHERE product_name LIKE ? AND product_name NOT LIKE '%30 Count%' AND status='0' ORDER BY product_id LIMIT 1");
            $find->bind_param('s', $oldName);
            $find->execute();
            $row = $find->get_result()->fetch_assoc();
            if (!$row) continue;
            $pid = (int)$row['product_id'];
            $adopt = $db->prepare("UPDATE eshop_products SET product_name=?,product_brand='Upward',sku=?".($hasCode ? ',product_code=?' : '').",status='0' WHERE product_id=?");
            if ($hasCode) $adopt->bind_param('sssi', $label, $sku, $sku, $pid); else $adopt->bind_param('ssi', $label, $sku, $pid);
            $adopt->execute();
            if (migration_table_exists($db, 'm_catalog_publications')) {
                $draft = $db->prepare("INSERT INTO m_catalog_publications (product_id,publication_status,approved_price,approved_points,approved_bv,approved_stock,product_sha256)
                    SELECT product_id,'draft',price,points,bv,qty,SHA2(CONCAT('draft|',product_id,'|',price,'|',points),256) FROM eshop_products WHERE product_id=?
                    ON DUPLICATE KEY UPDATE publication_status='draft',approved_price=VALUES(approved_price),approved_points=VALUES(approved_points),approved_bv=VALUES(approved_bv),
                        approved_stock=VALUES(approved_stock),product_sha256=VALUES(product_sha256),retired_by='',retired_at=NULL");
                $draft->bind_param('i', $pid);
                $draft->execute();
            }
        }

        /* ---- the text, on drafts that have none (or still carry an earlier version of it) ---- */
        $set = $db->prepare("UPDATE eshop_products SET description=?
            WHERE sku=? AND status='0' AND (description IS NULL OR TRIM(description)='' OR description LIKE '%Introducing CellifeIQ%'
              OR description LIKE '% is a daily dietary supplement for%' OR description LIKE '%Max Detox offers a gentle%'
              OR description LIKE '%OnFire/MCT is your ultimate%' OR description LIKE '%Thrive is a comprehensive and potent%')");
        if (!$set) throw new RuntimeException('product copy prepare failed');
        foreach ($copy as $sku => $text) {
            $parts = [trim($text)];
            if (strpos($text, '## Suggested use') === false) $parts[] = $directionsSix;
            $parts[] = $warnings;
            $parts[] = $facts[$sku];
            $parts[] = $fda;
            $full = implode("\n\n", $parts);
            $set->bind_param('ss', $full, $sku);
            if (!$set->execute()) throw new RuntimeException('product copy failed for '.$sku);
        }
    },
];
