<?php
declare(strict_types=1);

/*
 * The outcome lines: what each bottle does for the person, in the person's words, written from the printed
 * label claims (database/seed/supplement_facts.php). Three per bottle:
 *   promise  the big line (hero, follow-up email): a feeling, second person, present tense
 *   outcome  the line under the name on every tile and product page: the label claim as a benefit
 *   lead     one sentence of proof under the promise: the printed amounts, the form, the directions
 * and one line per goal for the goal chips. Every line carries the dagger where it is shown. Nothing here may
 * name a disease or a measurement; the brand test checks the words.
 */
return [
    'products' => [
        'UPW-CELLIFEIQ-60'    => ['promise' => 'Feel like yourself again.',                'outcome' => 'Antioxidant, immune & cellular support',               'lead' => 'Two blends with two jobs. Opitac® and Emothion® glutathione lead the 465 mg antioxidant blend, for skin and defense. The 455 mg NAD+ StemGen Blend brings together yeast beta glucan, astragalus, NMN and AFA blue-green algae, for energy and renewal.'],
        'UPW-CARDIOFLOW-60'   => ['promise' => 'Keep the blood moving.',                   'outcome' => 'Support healthy circulation & blood flow',             'lead' => '2,000 FU of nattokinase, garlic two ways, 300 mg of citrus bergamot polyphenolic fraction and 100 mg of CoQ10. Five ingredients, four jobs, two capsules a day.'],
        'UPW-PRESSBALANCE-60' => ['promise' => 'Keep your numbers in the healthy range.',  'outcome' => 'Blood pressure support, in the healthy range',          'lead' => 'Aged garlic 400 mg (4 mg SAC), hibiscus 300 mg, olive leaf 200 mg and beetroot for your vessels. L-theanine 200 mg for calm, and CoQ10 100 mg for energy.'],
        'UPW-GLUCOSEMAX-60'   => ['promise' => 'Steady sugar, steadier afternoons.',       'outcome' => 'Steady blood sugar, steadier afternoons',              'lead' => 'Seven ingredients, two capsules, one meal. Dihydroberberine 200 mg, white mulberry leaf 200 mg and gymnema 400 mg. Then benfotiamine 250 mg, alpha lipoic acid 300 mg, chromium and vitamin D3.'],
        'UPW-UROBALANCE-60'   => ['promise' => 'Comfortable days, healthy flow.',           'outcome' => 'Urinary comfort & prostate wellness',                  'lead' => 'Eleven botanicals in two capsules. High-PAC cranberry 250 mg leads, for the urinary tract. Cat\'s whiskers 150 mg and four more keep water moving. Pumpkin seed 100 mg is for men, and three antioxidant botanicals back the rest of you.'],
        'UPW-PRIMEMAX-60'     => ['promise' => 'Drive, stamina, energy. Back.',            'outcome' => 'Drive, stamina & daily energy',                        'lead' => "Nine ingredients, each with its own amount on the label. Three botanicals carry the load: tongkat ali 200\u{00A0}mg, ashwagandha 200\u{00A0}mg and gelatinized maca 300\u{00A0}mg. Korean red ginseng, pine bark, saffron, zinc, boron and black pepper complete it."],
        'UPW-MAXDETOX-60'     => ['promise' => 'A seven-day reset for a sluggish gut.',    'outcome' => 'A seven-day cleanse for a sluggish gut',               'lead' => 'Four cleansing herbs, psyllium with four more fiber sources, and fennel, ginger and licorice for comfort: 16 ingredients, seven nights, one fresh start.'],
        'UPW-THRIVE-60'       => ['promise' => 'The daily basics, done.',                  'outcome' => 'Daily vitamins, minerals & 42 fruits and vegetables',  'lead' => '22 essential nutrients, a 42-fruit and vegetable blend, four plant enzymes and the LactoSpore® probiotic, in two tablets a day.'],
        'UPW-ONFIRE-60'       => ['promise' => 'Back the work you\'re putting in.',        'outcome' => 'Supports weight loss, metabolism & energy as part of a diet and exercise program',            'lead' => 'Four jobs in two capsules, as part of a diet and exercise program. Garcinia (50% HCA) and gymnema for appetite, L-carnitine and MCT for fat as fuel, vitamin B6 for energy, niacin-bound chromium for metabolism.'],
    ],
    /* Product page only (m/product.php), so the home page, tiles and emails keep the lines above: each bottle's band,
       first week and month, story, comparison rows and the studies behind its story (database/seed/product_pages.php). */
    'pages' => (require __DIR__.'/product_pages.php'),
    'goals' => [
        'pressure'   => 'Keep it in the healthy range',
        'sugar'      => 'Steady sugar, steadier afternoons',
        'heart'      => 'Keep the blood moving, warm hands and all',
        'cellular'   => 'Feel like yourself again',
        'urinary'    => 'Comfortable days, healthy flow',
        'men'        => 'Drive, stamina, daily energy',
        'cleanse'    => 'A seven-day reset for a sluggish gut',
        'daily'      => 'The basics, done',
        'metabolism' => 'Back the work you\'re putting in',
    ],
];
