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
        'UPW-CELLIFEIQ-60'    => ['promise' => 'Feel like yourself again.',                'outcome' => 'Antioxidant, immune & cellular support',               'lead' => 'Two forms of glutathione, the body\'s master antioxidant, with NAC, the building block your cells use to make their own, in a 465 mg antioxidant blend.'],
        'UPW-CARDIOFLOW-60'   => ['promise' => 'Keep the blood moving.',                   'outcome' => 'Support healthy circulation & blood flow',             'lead' => '2,000 FU of nattokinase a day, the amount the studies used, with aged garlic and citrus bergamot. Every amount printed on the label.'],
        'UPW-PRESSBALANCE-60' => ['promise' => 'Keep your numbers in the healthy range.',  'outcome' => 'Blood pressure support, in the healthy range',          'lead' => 'Aged garlic 400 mg, hibiscus 300 mg and beetroot: the three the research keeps coming back to, with the amounts printed.'],
        'UPW-GLUCOSEMAX-60'   => ['promise' => 'Steady sugar, steadier afternoons.',       'outcome' => 'Steady blood sugar, steadier afternoons',              'lead' => '200 mg of dihydroberberine, the form the body absorbs, with gymnema and benfotiamine. Two capsules a day. That\'s it.'],
        'UPW-UROBALANCE-60'   => ['promise' => 'Comfortable by day, settled by night.',    'outcome' => 'Urinary & prostate comfort',                           'lead' => 'High-PAC cranberry, 250 mg, with cat\'s whiskers and pumpkin seed. Printed on the label.'],
        'UPW-PRIMEMAX-60'     => ['promise' => 'Drive, stamina, energy. Back.',            'outcome' => 'Drive, stamina & daily energy',                        'lead' => 'Tongkat ali 200 mg, ashwagandha 200 mg, maca 300 mg: three roots men have used for centuries, with the amounts printed.'],
        'UPW-MAXDETOX-60'     => ['promise' => 'A seven-day reset for a sluggish gut.',    'outcome' => 'A seven-day cleanse for a sluggish gut',               'lead' => 'Cascara, psyllium and fennel for a short herbal cleanse. Up to seven days, then a break.'],
        'UPW-THRIVE-60'       => ['promise' => 'The daily basics, done.',                  'outcome' => 'Daily vitamins, minerals & 42 fruits and vegetables',  'lead' => 'Methylcobalamin B12, vitamin D3 and a 42-fruit and vegetable blend, in two tablets a day.'],
        'UPW-ONFIRE-60'       => ['promise' => 'Back the work you\'re putting in.',        'outcome' => 'Supports weight loss, metabolism & energy',            'lead' => 'Garcinia cambogia standardized to 50% HCA, chromium and inositol: one capsule before breakfast and one before dinner, as part of a diet and exercise program.'],
    ],
    /* Product page only (m/product.php), so the home page, tiles and emails keep the lines above:
         band    the "How <name> works" headline; empty = the promise
         expect  the first week and the rest of the first month of "What to expect", [title, sentence] each, from the
                 label's own directions; no result or timing is promised (no study of these bottles gives one).
       A short-program bottle (MaxDetox) shows its label's program instead of a timeline. */
    'pages' => [
        'UPW-CELLIFEIQ-60'    => ['band' => 'Back up the antioxidant your cells make themselves',
            'expect' => ['week' => ['Make it automatic.', 'Two capsules once a day, with or without food, at the same time each day.'],
                         'month' => ['Antioxidant support, every day', 'Two forms of glutathione, NAC and NMN, in the same two capsules each day. Each bottle is 15 days, so the month is two bottles.']]],
        'UPW-ONFIRE-60'       => ['band' => 'Built to work with your diet and exercise plan',
            /* the search and browser-tab title: the label's three claims, weight loss first (the bottle's front line reads "Metabolic & Energy Support") */
            'seo' => 'Weight Loss, Metabolism & Energy Support',
            'expect' => ['week' => ['Set the routine.', 'One capsule before breakfast and one before dinner, each with 8 ounces of water. Pair it with meals you can keep up and exercise you will repeat.'],
                         'month' => ['Weight-loss support, with your plan', 'OnFire supports weight loss as part of a diet and exercise program: the plan and the capsules go together, every day.']]],
        'UPW-CARDIOFLOW-60'   => ['expect' => ['week' => ['Make it part of a meal.', 'Two capsules a day, preferably with a meal. If you take a blood thinner, aspirin or an antiplatelet medicine, ask your doctor before you start.'],
                         'month' => ['Heart and circulation support, every day', 'Nattokinase, two kinds of garlic, bergamot and CoQ10, in the same two capsules each day.']]],
        'UPW-PRESSBALANCE-60' => ['expect' => ['week' => ['Make it part of a meal.', 'Two capsules a day, preferably with a meal. If you take medication for blood pressure, ask your doctor before you start.'],
                         'month' => ['Blood pressure support, every day', 'Aged garlic, hibiscus, olive leaf, beetroot, L-theanine and CoQ10, in the same two capsules each day.']]],
        'UPW-GLUCOSEMAX-60'   => ['expect' => ['week' => ['Take it with a meal.', 'Two capsules a day, preferably with a meal. If you take medication for blood sugar, ask your doctor before you start.'],
                         'month' => ['Blood sugar support, every day', 'Dihydroberberine, gymnema, alpha lipoic acid and benfotiamine, in the same two capsules each day.']]],
        'UPW-PRIMEMAX-60'     => ['expect' => ['week' => ['Make it part of a meal.', 'Two capsules a day, preferably with a meal. Pick the meal you never skip.'],
                         'month' => ['Vitality and stamina support, every day', 'Tongkat ali, ashwagandha, maca and red ginseng, in the same two capsules each day.']]],
        'UPW-UROBALANCE-60'   => ['expect' => ['week' => ['Make it part of a meal.', 'Two capsules a day, preferably with a meal, and water through the day.'],
                         'month' => ['Urinary comfort support, every day', 'Cranberry, cat\'s whiskers, pumpkin seed and eight more botanicals, in the same two capsules each day.']]],
        'UPW-THRIVE-60'       => ['expect' => ['week' => ['Take them with food.', 'Two tablets a day with a meal and a full glass of water, never on an empty stomach.'],
                         'month' => ['Daily nutrition, covered', '22 vitamins and minerals and 42 fruits and vegetables, in the same two tablets each day.']]],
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
        'metabolism' => 'Back the work you\'re putting in',
    ],
];
