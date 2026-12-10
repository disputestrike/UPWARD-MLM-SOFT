<?php
declare(strict_types=1);

/*
 * The back of every bottle, transcribed from the signed label proofs (Vitalabs proofs for MaxDetox, Thrive and
 * OnFire; Xuyi Packaging proofs dated 2026-09-23 for the six others). This is the source for the Supplement Facts
 * panel, the ingredient highlights and the ingredient guide on the site. When a label is reprinted, change it here.
 *
 * rows: n = name as printed, a = amount per serving, dv = % Daily Value ('' = "Daily Value not established"),
 *       note = the standardisation line under the name, parts = what a blend consists of, hr = the thick rule
 *       that separates nutrients with a Daily Value from the rest. Keys in 'highlights' point into ingredients.php.
 *
 * program: set only on a bottle whose label gives a short program instead of a daily serving. max_days = the most
 *       days in a row the label allows, wait = how long the label says to wait before repeating, take = the label's
 *       dose for the program. The site reads it through product_program() (m/inc/facts.php): such a bottle is sold
 *       one-time only, with no per-day price, no days of supply and no Smartship.
 */

$SIX_USE = 'Adults take two capsules daily, preferably with a meal, or as directed by a qualified healthcare professional.';
$SIX_CAUTION = 'Do not exceed the recommended dose. Consult a qualified healthcare professional before use if you are pregnant or nursing, under 18 years of age, have a medical condition, or are taking prescription or over-the-counter medication, particularly medication affecting blood pressure. Discontinue use and seek medical advice if an adverse reaction occurs.';
$SIX_SEALS = ['cGMP-compliant facility', 'HACCP certified', 'ISO 22000:2018 certified', 'FDA-registered facility', 'Non-GMO', 'Formulated in the USA'];
$VITA_SEALS = ['Formulated in the USA', 'GMP', 'Without GMO'];
$VITA_FACILITY = 'This product is manufactured and packaged in a facility which may also process milk, soy, wheat, egg, peanuts, tree nuts, fish and crustacean shellfish.';
$FOR = 'Upward Biotechnology International';   /* the website prints the company name only (owner, 2026-12-04); the bottle keeps its own address */

return [

'UPW-CARDIOFLOW-60' => [
  'name' => 'CardioFlow', 'line' => 'Cardiovascular Support', 'serving' => '2 Capsules', 'servings' => 30, 'count' => '60 capsules',
  'rows' => [
    ['n' => 'High-Allicin-Yield Garlic Powder', 'a' => '250 mg', 'dv' => ''],
    ['n' => 'SAC-Standardized Aged Garlic Extract', 'a' => '200 mg', 'dv' => ''],
    ['n' => 'Citrus Bergamot Polyphenolic Fraction', 'a' => '300 mg', 'dv' => ''],
    ['n' => 'Nattokinase', 'a' => '2,000 FU', 'dv' => ''],
    ['n' => 'Coenzyme Q10', 'a' => '100 mg', 'dv' => ''],
  ],
  'other' => 'Hypromellose vegetable capsule, microcrystalline cellulose, magnesium stearate, silicon dioxide.',
  'claims' => ['Heart health', 'Healthy circulation', 'Antioxidant support'],
  'with' => 'With garlic, citrus bergamot, nattokinase and CoQ10',
  'benefits' => ['Healthy heart function', 'Healthy circulation and vascular wellness', 'Antioxidant defense for cardiovascular health', 'Cellular energy support for heart wellness'],
  'use' => $SIX_USE,
  'caution' => 'Do not exceed the recommended dose. Consult a qualified healthcare professional before use if you are pregnant or nursing, under 18 years of age, have a medical condition, or are taking prescription or over-the-counter medication, especially anticoagulants, antiplatelet medicines, aspirin, or medication affecting blood pressure. Discontinue use and seek medical advice if an adverse reaction occurs.',
  'seals' => $SIX_SEALS, 'for' => $FOR,
  'highlights' => ['nattokinase', 'aged-garlic', 'citrus-bergamot', 'coq10'],
],

'UPW-PRESSBALANCE-60' => [
  'name' => 'PressBalance', 'line' => 'Blood Pressure & Circulation Support', 'serving' => '2 Capsules', 'servings' => 30, 'count' => '60 capsules',
  'rows' => [
    ['n' => 'Aged Garlic Extract (Allium sativum)', 'note' => 'Standardized to 1% S-Allyl-L-Cysteine (SAC), providing 4 mg SAC', 'a' => '400 mg', 'dv' => ''],
    ['n' => 'Hibiscus sabdariffa Extract', 'a' => '300 mg', 'dv' => ''],
    ['n' => 'Olive-Leaf Extract', 'a' => '200 mg', 'dv' => ''],
    ['n' => 'Nitrate-Standardized Beetroot Extract', 'a' => '100 mg', 'dv' => ''],
    ['n' => 'L-Theanine', 'a' => '200 mg', 'dv' => ''],
    ['n' => 'Microencapsulated Coenzyme Q10', 'a' => '100 mg', 'dv' => ''],
  ],
  'other' => 'Hypromellose vegetable capsule, silicon dioxide.',
  'claims' => ['Blood pressure support', 'Vascular tone', 'Circulatory balance'],
  'with' => 'With aged garlic, hibiscus, olive leaf, beetroot, L-theanine and CoQ10',
  'benefits' => ['Healthy blood pressure support', 'Vascular tone and circulatory balance', 'Relaxation and a calm cardiovascular response', 'Antioxidant and heart-focused cellular support'],
  'use' => $SIX_USE, 'caution' => $SIX_CAUTION, 'seals' => $SIX_SEALS, 'for' => $FOR,
  'highlights' => ['aged-garlic', 'olive-leaf', 'l-theanine', 'beetroot', 'hibiscus', 'coq10'],   /* the outcome page's four cards first (2026-12-08); hibiscus and CoQ10 in the fold */
],

'UPW-GLUCOSEMAX-60' => [
  'name' => 'GlucoseMax', 'line' => 'Blood Sugar & Metabolic Support', 'serving' => '2 Capsules', 'servings' => 15, 'count' => '30 capsules',
  'rows' => [
    ['n' => 'Vitamin D3 (Cholecalciferol)', 'a' => '25 mcg (1,000 IU)', 'dv' => '125%'],
    ['n' => 'Chromium (as Chromium Picolinate)', 'a' => '200 mcg', 'dv' => '571%'],
    ['hr' => true],
    ['n' => 'Dihydroberberine', 'a' => '200 mg', 'dv' => ''],
    ['n' => 'Gymnema Sylvestre Extract', 'note' => '(25% Gymnemic Acids)', 'a' => '400 mg', 'dv' => ''],
    ['n' => 'Alpha Lipoic Acid', 'a' => '300 mg', 'dv' => ''],
    ['n' => 'Benfotiamine', 'a' => '250 mg', 'dv' => ''],
    ['n' => 'White Mulberry Leaf Extract', 'note' => '(standardized to 1% DNJ)', 'a' => '200 mg', 'dv' => ''],
  ],
  'other' => 'Hypromellose vegetable capsule, silicon dioxide.',
  'claims' => ['Healthy blood sugar', 'Insulin function', 'Metabolic support'],
  'with' => 'With dihydroberberine, gymnema, alpha lipoic acid, benfotiamine and white mulberry',
  'benefits' => ['Healthy blood sugar already within the normal range', 'Healthy insulin function and sensitivity', 'Healthy carbohydrate metabolism', 'Metabolic wellness, daily energy and antioxidant support'],
  'use' => $SIX_USE, 'caution' => $SIX_CAUTION, 'seals' => $SIX_SEALS, 'for' => $FOR,
  'highlights' => ['dihydroberberine', 'white-mulberry', 'gymnema', 'benfotiamine', 'alpha-lipoic-acid', 'chromium'],
],

'UPW-CELLIFEIQ-60' => [
  'name' => 'CellifeIQ', 'line' => 'Cellular Renewal & Antioxidant Support', 'serving' => '2 Capsules', 'servings' => 15, 'count' => '30 capsules',
  'rows' => [
    ['n' => 'Vitamin C (from Acerola Extract)', 'a' => '20 mg', 'dv' => '22%'],
    ['n' => 'Vitamin D3 (as Cholecalciferol)', 'a' => '25 mcg (1,000 IU)', 'dv' => '125%'],
    ['n' => 'Vitamin E (as d-alpha Tocopherol)', 'a' => '5 mg', 'dv' => '33%'],
    ['n' => 'Selenium (as Amino Acid Chelate)', 'a' => '13.8 mcg', 'dv' => '25%'],
    ['n' => 'Zinc (as Chelate)', 'a' => '10 mg', 'dv' => '91%'],
    ['hr' => true],
    ['n' => 'Tri-Glutathione Antioxidant Blend', 'a' => '465 mg', 'dv' => '', 'parts' => 'L-Glutathione, S-Acetyl-Glutathione, N-Acetyl-L-Cysteine, Aloe Vera Extract, Superoxide Dismutase, Turmeric Root Extract, Moringa Leaf Extract, Alpha Lipoic Acid, Curcumin Phospholipid, Resveratrol, Quercetin Dihydrate, Sulforaphane (Broccoli Sprout Extract), Cordyceps sinensis, Milk Thistle Seed Powder, Grape Seed Extract, Pomegranate Extract, Blueberry Extract, Schisandra Berry Extract, Black Pepper Extract, Nori.'],
    ['n' => 'NAD+ StemGen Blend', 'a' => '455 mg', 'dv' => '', 'parts' => 'Yeast Beta Glucan, Astragalus Root Extract, NMN (β-Nicotinamide Mononucleotide), Blue-Green Algae Powder (Aphanizomenon flos-aquae), Aloe Polymannose Extract, L-Glutamine.'],
  ],
  'other' => 'Hypromellose vegetable capsule, magnesium stearate, silicon dioxide.',
  'claims' => ['Powerful antioxidant', 'Glutathione support', 'Immune and cellular health'],
  'with' => 'With Opitac® and Emothion® glutathione, TetraSOD®, NAC, NMN and sulforaphane',
  'benefits' => ['Antioxidant support against free radicals', 'Glutathione and superoxide dismutase support', 'Immune and cellular health', 'Cellular energy and renewal'],
  'use' => 'Take 2 capsules once daily with or without food, or as directed by your healthcare provider.',
  'caution' => 'Not recommended for children under the age of 18 years. If you are pregnant, nursing or taking a prescription medication, or have a medical condition, consult a physician prior to using this product. Do not use if safety seal is broken or missing. Store in a cool, dry place. Not to exceed 30°C (86°F).',
  'seals' => $SIX_SEALS, 'for' => $FOR,
  'highlights' => ['glutathione', 'nmn', 'blue-green-algae', 'nac'],
],

'UPW-PRIMEMAX-60' => [
  'name' => 'PrimeMax', 'line' => 'Male Vitality & Performance Support', 'serving' => '2 Capsules', 'servings' => 30, 'count' => '60 capsules',
  'rows' => [
    ['n' => 'Zinc (as Zinc Bisglycinate; 15 mg elemental)', 'a' => '15 mg', 'dv' => '136%'],
    ['hr' => true],
    ['n' => 'Tongkat Ali Root Extract', 'note' => '(Standardized to 1% Eurycomanone)', 'a' => '200 mg', 'dv' => ''],
    ['n' => 'Ashwagandha Extract', 'a' => '200 mg', 'dv' => ''],
    ['n' => 'Gelatinized Maca Root Extract (20:1)', 'a' => '300 mg', 'dv' => ''],
    ['n' => 'Korean Red Ginseng Root Extract', 'note' => '(Standardized to 12% Ginsenosides)', 'a' => '100 mg', 'dv' => ''],
    ['n' => 'Pine Bark Extract (95% OPC)', 'a' => '80 mg', 'dv' => ''],
    ['n' => 'Saffron Extract', 'a' => '28 mg', 'dv' => ''],
    ['n' => 'Boron (as Boron Glycinate; 3 mg elemental)', 'a' => '3 mg', 'dv' => ''],
    ['n' => 'Black Pepper Extract (95% Piperine)', 'a' => '5 mg', 'dv' => ''],
  ],
  'other' => 'Hypromellose vegetable capsule, magnesium stearate, silicon dioxide.',
  'claims' => ['Male vitality', 'Stamina and energy', 'Performance support'],
  'with' => 'With tongkat ali, ashwagandha, maca, Korean red ginseng and zinc',
  'benefits' => ['Male vitality, stamina and energy', 'Healthy performance and drive', 'Healthy stress response and resilience', 'Overall male wellness and vitality support'],
  'use' => $SIX_USE, 'caution' => $SIX_CAUTION, 'seals' => $SIX_SEALS, 'for' => $FOR,
  'highlights' => ['tongkat-ali', 'ashwagandha', 'maca', 'korean-red-ginseng', 'pine-bark', 'zinc'],
],

'UPW-UROBALANCE-60' => [
  'name' => 'UroBalance', 'line' => 'Urinary & Kidney Support', 'serving' => '2 Capsules', 'servings' => 30, 'count' => '60 capsules',
  'rows' => [
    ['n' => 'High-PAC Cranberry Extract', 'a' => '250 mg', 'dv' => ''],
    ['n' => 'Orthosiphon stamineus / Cat\'s Whiskers Extract', 'a' => '150 mg', 'dv' => ''],
    ['n' => 'Dandelion Leaf Extract', 'a' => '75 mg', 'dv' => ''],
    ['n' => 'Japanese Grape Extract', 'a' => '50 mg', 'dv' => ''],
    ['n' => 'Corn Silk Extract', 'a' => '75 mg', 'dv' => ''],
    ['n' => 'Pumpkin-Seed Extract', 'a' => '100 mg', 'dv' => ''],
    ['n' => 'Pine-Seed Extract', 'a' => '40 mg', 'dv' => ''],
    ['n' => 'Horsetail Extract', 'a' => '35 mg', 'dv' => ''],
    ['n' => 'Yam Extract', 'a' => '35 mg', 'dv' => ''],
    ['n' => 'Nettle Leaf Extract', 'a' => '35 mg', 'dv' => ''],
    ['n' => 'Knotweed Root Extract', 'a' => '35 mg', 'dv' => ''],
  ],
  'other' => 'Hypromellose vegetable capsule, microcrystalline cellulose, magnesium stearate, silicon dioxide.',
  'claims' => ['Urinary comfort', 'Prostate wellness', 'Kidney support'],
  'with' => 'With high-PAC cranberry, cat\'s whiskers, pumpkin seed and nettle',
  'benefits' => ['Kidney and urinary-system wellness', 'Normal urinary flow and fluid balance', 'Urinary tract defense and bladder comfort', 'Prostate wellness support'],
  'use' => $SIX_USE, 'caution' => $SIX_CAUTION, 'seals' => $SIX_SEALS, 'for' => $FOR,
  'highlights' => ['cranberry', 'cats-whiskers', 'horsetail', 'pumpkin-seed', 'nettle', 'dandelion'],   /* the outcome page's four cards first (2026-12-08): horsetail carries its strongest flow trial; nettle and dandelion in the fold */
],

'UPW-MAXDETOX-60' => [
  'name' => 'MaxDetox', 'line' => 'Herbal Cleansing & Supports Removal of Colonic Waste', 'serving' => '2 Capsules', 'servings' => 30, 'count' => '60 capsules',
  'rows' => [
    ['n' => 'Fennel Seed Powder', 'a' => '380 mg', 'dv' => ''],
    ['n' => 'Cascara Sagrada Bark (10:1 Extract)', 'a' => '35 mg', 'dv' => ''],
    ['n' => 'Ginger Root Powder', 'a' => '120 mg', 'dv' => ''],
    ['n' => 'Black Walnut Hull Powder', 'a' => '100 mg', 'dv' => ''],
    ['n' => 'Psyllium Husk Powder', 'a' => '200 mg', 'dv' => ''],
    ['n' => 'Buckthorn Bark Powder (Frangula alnus)', 'a' => '120 mg', 'dv' => ''],
    ['n' => 'Licorice Root Powder', 'a' => '120 mg', 'dv' => ''],
    ['n' => 'Rhubarb Root Powder (Rheum palmatum)', 'a' => '100 mg', 'dv' => ''],
    ['n' => 'Proprietary Blend', 'a' => '100.2 mg', 'dv' => '', 'parts' => 'Citrus Pectin (fruit & peel), Flaxseed Powder, Aloe Vera Leaf (200:1 Extract), Cayenne Pepper Fruit Powder, Senna Leaf Powder, Oat Fiber, Prune Fruit Powder and Lactobacillus acidophilus.'],
  ],
  'other' => 'Gelatin (bovine), microcrystalline cellulose, vegetable magnesium stearate, and silicon dioxide.',
  'allergen' => 'Contains tree nuts (black walnut).',
  'claims' => ['Herbal cleansing program', 'Supports weight loss as part of a diet and exercise program', 'Supports intestinal cleansing'],
  'with' => 'With cascara sagrada, flaxseed and aloe vera',
  'benefits' => ['Herbal cleansing program', 'Supports intestinal cleansing', 'Supports weight loss as part of a diet and exercise program'],
  'use' => 'For occasional use only: 1 to 2 capsules taken at bedtime with 8 ounces of water, or as directed by a healthcare professional. Take for no more than 7 days continuously. Short-term cleansing program: 1 to 2 capsules taken at bedtime with 8 ounces of water for up to 7 days, or as directed by a healthcare professional. Do not repeat the cleansing program for at least 6 to 8 weeks.',
  'program' => ['max_days' => 7, 'wait' => '6 to 8 weeks', 'take' => '1 to 2 capsules at bedtime with 8 ounces of water'],
  'caution' => 'Do not exceed recommended dose. This product contains cascara sagrada, rhubarb, buckthorn bark, and senna leaves. This product should be consumed with at least a full glass of liquid. Consuming this product without enough liquid may cause choking. Do not consume this product if you have difficulty in swallowing. This product is not intended for pregnant or nursing mothers or children under the age of 18. Do not use this product if you have abdominal pain, diarrhea or loose stools. Rectal bleeding, abdominal cramping, and/or failure to have a bowel movement after the use of a laxative formula may be an indication of a more serious condition. Should this occur, or if you have a known medical condition and are taking medication, consult your physician prior to taking this or any dietary supplement. '.$VITA_FACILITY,
  'seals' => $VITA_SEALS, 'for' => $FOR,
  'highlights' => ['rhubarb', 'psyllium', 'fennel', 'cascara-sagrada', 'ginger', 'acidophilus'],
],

'UPW-ONFIRE-60' => [
  'name' => 'OnFire', 'line' => 'Metabolic & Energy Support', 'serving' => '2 Capsules', 'servings' => 30, 'count' => '60 capsules',
  'rows' => [
    ['n' => 'Vitamin C (as ascorbic acid)', 'a' => '30 mg', 'dv' => '33%'],
    ['n' => 'Vitamin B-6 (as pyridoxine HCl)', 'a' => '12.5 mg', 'dv' => '735%'],
    ['n' => 'Choline (as choline bitartrate)', 'a' => '100 mg', 'dv' => '18%'],
    ['n' => 'Chromium (as chromium polynicotinate)', 'a' => '100 mcg', 'dv' => '286%'],
    ['hr' => true],
    ['n' => 'Medium Chain Triglycerides Oil', 'a' => '35 mg', 'dv' => ''],
    ['n' => 'CLA (Conjugated Linoleic Acid)', 'a' => '50 mg', 'dv' => ''],
    ['n' => 'GLA (Gamma-Linolenic Acid)', 'a' => '2.5 mg', 'dv' => ''],
    ['n' => 'Bladderwrack Thallus Powder', 'a' => '25 mg', 'dv' => ''],
    ['n' => 'Inositol', 'a' => '250 mg', 'dv' => ''],
    ['n' => 'Gymnema sylvestre Leaf (25% Extract)', 'a' => '12.5 mg', 'dv' => ''],
    ['n' => 'Garcinia cambogia Fruit Extract', 'note' => '(50% hydroxycitric acid)', 'a' => '100 mg', 'dv' => ''],
    ['n' => 'L-Carnitine (as L-Carnitine Tartrate)', 'a' => '12.5 mg', 'dv' => ''],
    ['n' => 'Turmeric Root (95% extract)', 'a' => '12.5 mg', 'dv' => ''],
    ['n' => 'Coenzyme Q10', 'a' => '2.5 mg', 'dv' => ''],
    ['n' => 'Proprietary Blend', 'a' => '315.5 mg', 'dv' => '', 'parts' => 'Spirulina Powder, L-Phenylalanine, L-Tyrosine, L-Methionine, Bromelain, Psyllium Husk Powder, Clove Bud Powder, Allspice, Kelp 10:1 Extract, Juniper Berry 4:1 Extract, Buchu Leaf 4:1 Extract, Uva Ursi Leaf (20% extract), Cinnamon Bark 10:1 Extract (Cinnamomum cassia), Cranberry Fruit Concentrate, and Grapefruit Fruit 4:1 Extract.'],
  ],
  'other' => 'Gelatin (bovine), rice flour, vegetable magnesium stearate, silicon dioxide, and chlorophyll.',
  'claims' => ['Supports metabolism', 'Supports energy', 'Supports weight loss as part of a diet and exercise program'],
  'with' => 'With garcinia cambogia (50% HCA), chromium, inositol and L-carnitine',
  'benefits' => ['Supports metabolism', 'Supports energy', 'Supports weight loss as part of a diet and exercise program'],
  'use' => '2 capsules daily, preferably with meals, or as directed by a healthcare professional. For best results, take 1 capsule with 8 ounces of water before breakfast and again before dinner. This product should be used in conjunction with a sensible diet and exercise program.',
  'caution' => 'Do not exceed recommended dose. Avoid taking this product in conjunction with other dietary supplements which contain high levels of elemental chromium. This product is not intended for pregnant or nursing mothers or children under the age of 18. If you are diabetic, or have a known medical condition, consult your physician prior to taking this or any dietary supplement. '.$VITA_FACILITY,
  'seals' => $VITA_SEALS, 'for' => $FOR,
  /* OnFire's outcome page (approved 2026-12-08): the first four show. The approved order ends "..., mct, psyllium"; psyllium
     is left off because related_products() scores the first six highlights, and psyllium (MaxDetox's first) put OnFire
     first in MaxDetox's "Bottles that go with this one" (CellifeIQ dropped out) and made OnFire MaxDetox's quiz pairing.
     Another bottle's page must not change for this one (lead, 2026-12-09); the lead adds it back if that is accepted. */
  'highlights' => ['garcinia', 'chromium', 'gymnema', 'l-carnitine', 'mct'],
],

'UPW-THRIVE-60' => [
  'name' => 'Thrive', 'line' => 'Daily Multivitamin & Mineral Complex with 42-Fruit & Vegetable Blend', 'serving' => '2 Tablets', 'servings' => 30, 'count' => '60 tablets',
  'rows' => [
    ['n' => 'Vitamin A (as 67% beta-carotene / 33% palmitate)', 'a' => '3,000 mcg', 'dv' => '333%'],
    ['n' => 'Vitamin C (as ascorbic acid)', 'a' => '333 mg', 'dv' => '370%'],
    ['n' => 'Vitamin D (as cholecalciferol)', 'a' => '6.7 mcg', 'dv' => '33%'],
    ['n' => 'Vitamin E (as d-Alpha tocopheryl succinate)', 'a' => '44 mg', 'dv' => '296%'],
    ['n' => 'Thiamin (as thiamine mononitrate)', 'a' => '33 mg', 'dv' => '2,775%'],
    ['n' => 'Riboflavin', 'a' => '33 mg', 'dv' => '2,562%'],
    ['n' => 'Niacin', 'a' => '6.7 mg', 'dv' => '42%'],
    ['n' => 'Vitamin B-6 (as pyridoxine HCl)', 'a' => '33 mg', 'dv' => '1,959%'],
    ['n' => 'Folate', 'a' => '453 mcg DFE (267 mcg folic acid)', 'dv' => '113%'],
    ['n' => 'Vitamin B-12 (as methylcobalamin)', 'a' => '67 mcg', 'dv' => '2,778%'],
    ['n' => 'Biotin', 'a' => '67 mcg', 'dv' => '222%'],
    ['n' => 'Pantothenic Acid (as calcium d-pantothenate)', 'a' => '13 mg', 'dv' => '222%'],
    ['n' => 'Choline (as choline bitartrate)', 'a' => '20 mg', 'dv' => '4%'],
    ['n' => 'Calcium (as dicalcium phosphate / calcium citrate)', 'a' => '117 mg', 'dv' => '9%'],
    ['n' => 'Phosphorus (as dicalcium phosphate)', 'a' => '48 mg', 'dv' => '4%'],
    ['n' => 'Magnesium (as magnesium amino acid chelate)', 'a' => '67 mg', 'dv' => '16%'],
    ['n' => 'Zinc (as zinc amino acid chelate)', 'a' => '10 mg', 'dv' => '91%'],
    ['n' => 'Selenium (as selenium amino acid chelate)', 'a' => '33 mcg', 'dv' => '61%'],
    ['n' => 'Copper (as cupric oxide)', 'a' => '0.13 mg', 'dv' => '15%'],
    ['n' => 'Manganese (as manganese sulfate)', 'a' => '1.3 mg', 'dv' => '58%'],
    ['n' => 'Chromium (as chromium polynicotinate)', 'a' => '33 mcg', 'dv' => '95%'],
    ['n' => 'Potassium (as potassium citrate)', 'a' => '33 mg', 'dv' => '<1%'],
    ['hr' => true],
    ['n' => 'Enzyme Complex (from plants)', 'a' => '52.7 mg', 'dv' => '', 'parts' => 'Bromelain, Papain, Amylase, Lipase, and LactoSpore® (Bacillus coagulans).'],
    ['n' => 'Spirulina', 'a' => '333 mg', 'dv' => ''],
    ['n' => 'Wheat Grass Powder (aerial plant)', 'a' => '133 mg', 'dv' => ''],
    ['n' => 'Safflower Powder (flower)', 'a' => '67 mg', 'dv' => ''],
    ['n' => 'Lecithin', 'a' => '50 mg', 'dv' => ''],
    ['n' => 'Inositol', 'a' => '50 mg', 'dv' => ''],
    ['n' => 'Citrus Bioflavonoids 50% Complex', 'a' => '33 mg', 'dv' => ''],
    ['n' => 'Gotu Kola Powder (aerial parts)', 'a' => '33 mg', 'dv' => ''],
    ['n' => 'Echinacea purpurea Root Powder', 'a' => '17 mg', 'dv' => ''],
    ['n' => 'Green Tea Leaf 98% Extract', 'a' => '17 mg', 'dv' => ''],
    ['n' => 'PABA (para-Aminobenzoic Acid)', 'a' => '10 mg', 'dv' => ''],
    ['n' => 'Psyllium Husk Powder (hulls)', 'a' => '10 mg', 'dv' => ''],
    ['n' => 'Oat 10:1 Extract (aerial parts)', 'a' => '10 mg', 'dv' => ''],
    ['n' => 'Apple (fruit) Pectin', 'a' => '10 mg', 'dv' => ''],
    ['n' => 'Chlorophyll (as sodium copper chlorophyllin)', 'a' => '10 mg', 'dv' => ''],
    ['n' => 'Octacosanol', 'a' => '10 mcg', 'dv' => ''],
    ['n' => 'Peat Extract', 'a' => '2 mg', 'dv' => ''],
    ['n' => 'Kelp (thallus)', 'a' => '140 mcg', 'dv' => ''],
    ['n' => 'Boron (as boron amino acid chelate)', 'a' => '18 mcg', 'dv' => ''],
    ['n' => '42 Fruit & Vegetable Proprietary Blend', 'a' => '210 mg', 'dv' => '', 'parts' => 'Blueberry Fruit, Cranberry Fruit, Grape Seed, Strawberry Fruit, Raspberry Fruit, Pomegranate Fruit, Bilberry Fruit, Alfalfa Leaf, Carrot Root, Beet Root, Broccoli (floret & stalk), Acai Fruit (Euterpe oleracea), Chokeberry Fruit, Apple (fruit), Apple (fruit) Pectin, Maqui Berry (Aristotelia chilensis), Grape Skin, Black Cherry Fruit, Tomato Fruit, Barley (aerial part), Celery Seed, Chlorella, Black Currant Fruit, Artichoke Leaf, Mango Fruit, Pineapple Fruit, Spirulina, Dandelion Root, Wheat Grass Leaf, Green Tea Leaf, Milk Thistle Seed, Eleutherococcus senticosus Root, Ashitaba Leaf (Angelica keiskei), Bing Cherry Fruit, Elderberry Fruit (Sambucus nigra), Goji Berry (Lycium barbarum), Grapefruit (fruit), Mangosteen Fruit, Spinach Leaf, Tart Cherry Skin, Papaya Fruit and Asian Pear (Pyrus pyrifolia).'],
  ],
  'other' => 'Vegetable stearic acid, aqueous film coating (purified water, hydroxypropyl methylcellulose, vegetable glycerin, chlorophyll, and calcium carbonate), croscarmellose sodium, vegetable magnesium stearate, and microcrystalline cellulose. LactoSpore® is a registered trademark of Sabinsa Corporation.',
  'claims' => ['Essential minerals', 'Supports daily wellness', 'Supports energy'],
  'with' => 'With vitamin D, zinc and potassium',
  'benefits' => ['Essential vitamins and minerals in one daily serving', 'Supports daily wellness', 'Supports energy', 'A 42-fruit and vegetable blend, plant enzymes and a probiotic'],
  'use' => '2 tablets taken daily, preferably with meals, or as directed by a healthcare professional.',
  'caution' => 'Do not exceed recommended dose. This product should be consumed with at least a full glass of liquid. Consuming this product without enough liquid may cause choking. Do not consume this product if you have difficulty in swallowing. Pregnant or nursing mothers, children under 18, and individuals with a known medical condition should consult a physician before using this or any dietary supplement. '.$VITA_FACILITY.' Notice: most people should not experience "niacin skin flush" when using this product; however, a few sensitive individuals may experience some flushing. Do not take on an empty stomach.',
  'seals' => $VITA_SEALS, 'for' => $FOR,
  'highlights' => ['methylcobalamin', 'vitamin-d3', 'fruit-veg-blend', 'enzymes-probiotic', 'spirulina', 'zinc'],
],

];
