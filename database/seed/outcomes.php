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
        'UPW-CELLIFEIQ-60'    => ['promise' => 'Feel like yourself again.',                'outcome' => 'Antioxidant, immune & cellular support',               'lead' => 'Two forms of glutathione, the body\'s master antioxidant, with NAC, the building block your cells use to make their own, in a 465 mg antioxidant blend. Read the label. Then feel it.'],
        'UPW-CARDIOFLOW-60'   => ['promise' => 'Keep the blood moving.',                   'outcome' => 'Support healthy circulation & blood flow',             'lead' => '2,000 FU of nattokinase a day, the amount the studies used, with aged garlic and citrus bergamot. Every amount printed on the label.'],
        'UPW-PRESSBALANCE-60' => ['promise' => 'Keep your numbers in the healthy range.',  'outcome' => 'Blood pressure support, in the healthy range',          'lead' => 'Aged garlic 400 mg, hibiscus 300 mg and beetroot: the three the research keeps coming back to, with the amounts printed.'],
        'UPW-GLUCOSEMAX-60'   => ['promise' => 'Steady sugar, steadier afternoons.',       'outcome' => 'Steady blood sugar, steadier afternoons',              'lead' => '200 mg of dihydroberberine, the form the body absorbs, with gymnema and benfotiamine. Two capsules a day. That\'s it.'],
        'UPW-UROBALANCE-60'   => ['promise' => 'Comfortable by day, settled by night.',    'outcome' => 'Urinary & prostate comfort',                           'lead' => 'Cranberry standardised for PACs, 250 mg, with cat\'s whiskers and pumpkin seed. Printed on the label.'],
        'UPW-PRIMEMAX-60'     => ['promise' => 'Drive, stamina, energy. Back.',            'outcome' => 'Drive, stamina & daily energy',                        'lead' => 'Tongkat ali 200 mg, ashwagandha 200 mg, maca 300 mg: three roots men have used for centuries, with the amounts printed.'],
        'UPW-MAXDETOX-60'     => ['promise' => 'A seven-day reset for a sluggish gut.',    'outcome' => 'A seven-day cleanse for a sluggish gut',               'lead' => 'Cascara, psyllium and fennel for a short cleanse, as part of a diet and exercise program. Seven days, then done.'],
        'UPW-THRIVE-60'       => ['promise' => 'The daily basics, done.',                  'outcome' => 'Daily vitamins, minerals & 42 fruits and vegetables',  'lead' => 'Methylcobalamin B12, vitamin D3 and a 42-fruit and vegetable blend in one capsule. The amounts are printed.'],
        'UPW-ONFIRE-60'       => ['promise' => 'Energy for the work ahead.',               'outcome' => 'Metabolism & energy support',                          'lead' => 'MCT, L-carnitine and garcinia for metabolism and energy support, alongside the diet and exercise you\'re already doing.'],
    ],
    'goals' => [
        'pressure'   => 'Keep it in the healthy range',
        'sugar'      => 'Steady sugar, steadier afternoons',
        'heart'      => 'Keep the blood moving, warm hands and all',
        'cellular'   => 'Feel like yourself again',
        'urinary'    => 'Comfortable by day, settled by night',
        'men'        => 'Drive, stamina, daily energy',
        'cleanse'    => 'A seven-day reset for a sluggish gut',
        'daily'      => 'The basics, done',
        'metabolism' => 'Energy for the work ahead',
    ],
];
