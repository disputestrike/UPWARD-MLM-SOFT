<?php
declare(strict_types=1);
/* Learn: the nine goal guides and the CellifeIQ story. Plain words; structure/function only; the bottle's own
   ingredients are listed by the page from the label, so this file carries only the prose. Study findings are
   PubMed-checked results; amounts are the printed ones (database/seed/supplement_facts.php). */
return [

'cellifeiq-story' => ['kind' => 'flagship', 'sku' => 'UPW-CELLIFEIQ-60', 'title' => 'The CellifeIQ story', 'kicker' => 'Our flagship',
  'summary' => 'Why we built a synergistic cell formula around glutathione, two ways, and an NAD+ blend, and what each of its thirty-one ingredients is doing there.',
  'sections' => [
    ['h' => 'Start with the cell', 'p' => "Every feeling of being well or run down begins in cells, and two things happen to cells as the years pass. They take more oxidative damage: the free radicals that come from breathing, exercise, sunlight, stress and the odd bad night pile up faster than the cell can clear them. And they make less energy: NAD+, the coenzyme that turns food into usable power and runs the cell's repair crews, declines steadily from the forties.\n\nMost supplements pick one of those and address it with one ingredient. CellifeIQ was built to address both the way the cell does, with whole systems working together."],
    ['h' => 'The Tri-Glutathione Antioxidant Blend, 465 mg', 'p' => "Glutathione is the antioxidant the cell makes for itself, and the one it runs short of first. We put it in two ways: as Opitac® reduced L-glutathione, the active form your cells use, made by fermentation, and as Emothion® S-acetyl-L-glutathione, whose acetyl group protects it through digestion. With them sit TetraSOD® superoxide dismutase from marine microalgae and NAC, the building block your cells use to make more, plus alpha lipoic acid to recycle glutathione after use.\n\nAround that core sit the plant compounds that switch on the cell's own defenses: sulforaphane from broccoli sprout, resveratrol, quercetin, turmeric with black pepper and a curcumin phospholipid, grape seed, pomegranate, blueberry, schisandra, milk thistle, moringa, cordyceps, aloe and nori. Every one is named on the label."],
    ['h' => 'The NAD+ StemGen Blend, 455 mg', 'p' => "NMN is the headline: one step from NAD+ in the body's own production line. In a 60-day randomized trial of 80 healthy middle-aged adults, daily NMN raised blood NAD at every dose tested. We paired it with yeast beta glucan and astragalus for immune resilience, blue-green algae and aloe polymannose for cellular nutrition, and L-glutamine, the fuel of the fast-dividing cells that line the gut."],
    ['h' => 'The vitamins and minerals', 'p' => "Vitamin C from acerola cherry, vitamin D3 at 1,000 IU, natural vitamin E, and selenium and zinc as chelates, each printed on its own line outside the blends. Each has a job: C and E are antioxidants that glutathione recycles, D3 is the vitamin adults most often run short of, and selenium and zinc are the minerals the cell's antioxidant enzymes cannot work without."],
    ['h' => 'Who it is for', 'p' => "Adults who feel the years in their energy and recovery and want one formula that supports the cell itself. In a six-month randomized trial, daily reduced glutathione raised glutathione levels in the blood at one, three and six months. Two capsules once a day, with or without food, from a 30-capsule bottle: a fifteen-day supply."],
    ['h' => 'What CellifeIQ supports', 'p' => "Antioxidant, immune and cellular support, from a synergistic formula built on clinically studied ingredients.†"],
  ],
  'faq' => [
    ['q' => 'Why glutathione, two ways?', 'a' => 'Opitac® is reduced L-glutathione, the active form your cells use. Emothion® is S-acetyl-L-glutathione, and its acetyl group protects it through digestion. Together they bring glutathione in two ways, and NAC supplies the building block to make more.'],
    ['q' => 'What does the NAD+ StemGen Blend do?', 'a' => 'It pairs NMN, the direct precursor of NAD+, with yeast beta glucan, astragalus and blue-green algae, so cellular energy and immune support come in the same two capsules.†'],
    ['q' => 'Can I take it with the other Upward bottles?', 'a' => 'Yes. Zinc from the three labels totals 35 mg a day, and the 40 mg adult upper limit counts zinc from food as well, so ask your doctor before taking all three together.'],
    ['q' => 'When will I notice something?', 'a' => 'Cellular support builds with every daily serving. Take two capsules a day for the first month (two bottles) and let it build.'],
  ],
],

'healthy-blood-pressure' => ['kind' => 'goal', 'goal' => 'pressure', 'title' => 'Healthy blood pressure', 'kicker' => 'Guide',
  'summary' => 'What the two numbers mean, the habits that move them most, and how PressBalance supports them.',
  'sections' => [
    ['h' => 'The goal, in plain words', 'p' => "Blood pressure is how hard your blood pushes on the walls of your arteries: the top number when the heart beats, the bottom number between beats. Both drift upward with age because arteries stiffen, and most adults over fifty keep one eye on them. Watch the trend across many readings, since the trend is what habits change."],
    ['h' => 'The basics that matter most', 'p' => "Salt is the big one: most of it comes from bread, sauces, cheese and restaurant food rather than the shaker. Potassium from vegetables, beans and fruit balances it. A brisk walk most days helps. Weight around the middle, alcohol beyond a drink or two, poor sleep and unmanaged stress all push the numbers up, and each is worth working on.\n\nMeasure at home, same time of day, seated, after five quiet minutes, and write it down. A week of your own readings tells you more than a single one at the doctor's office."],
    ['h' => 'Where a supplement fits', 'p' => "PressBalance brings aged garlic, hibiscus, olive leaf, beetroot, L-theanine and CoQ10 together to support blood pressure already in the healthy range and healthy vascular tone.† If you take blood-pressure medication, talk to your doctor before you start."],
  ],
  /* the first two ask in the words of PressBalance's approved page questions (2026-12-08), so its product page, which
     answers them in its own words, drops these as repeats (pd_faq_order()); this guide keeps its own answers. The third
     asks in the words of the page's own "How do I take PressBalance?" (the label's directions), so the page does not
     print the same answer twice in a row (re-verify, 2026-12-09) */
  'faq' => [
    ['q' => 'Do my habits still matter?', 'a' => 'Yes. Salt and walking can move readings within two to four weeks, and weight takes longer. Take PressBalance every day alongside those habits.'],
    ['q' => 'Why L-theanine in a blood pressure formula?', 'a' => 'L-theanine, the calming amino acid in green tea, supports relaxation and a calm cardiovascular response.†'],
    ['q' => 'How do I take PressBalance?', 'a' => 'Two capsules a day, preferably with a meal, as the label says.'],
  ],
],

'healthy-blood-sugar' => ['kind' => 'goal', 'goal' => 'sugar', 'title' => 'Healthy blood sugar', 'kicker' => 'Guide',
  'summary' => 'What blood sugar does across a day, the habits that steady it, and how GlucoseMax supports them.',
  'sections' => [
    ['h' => 'The goal, in plain words', 'p' => "Every meal with starch or sugar raises blood glucose, and insulin brings it back down by moving the glucose into cells. Over years of large meals, little movement and weight around the middle, cells answer insulin more slowly, the rises get higher and last longer, and the fasting number creeps up. Keeping those rises smaller and shorter is what healthy blood sugar means in practice."],
    ['h' => 'The basics that matter most', 'p' => "Order on the plate: vegetables and protein first, starch last, and the rise is smaller. A ten-minute walk after a meal is one of the best-supported habits in nutrition. Sweet drinks are the single worst offender, so swap them first. Sleep short for a few nights and the next day's numbers are worse. Fiber, from beans, oats and vegetables, slows everything down in a good way."],
    ['h' => 'Where a supplement fits', 'p' => "GlucoseMax gathers dihydroberberine, gymnema, alpha lipoic acid, benfotiamine, white mulberry leaf, vitamin D3 and chromium. In a randomized crossover trial, 100 mg of dihydroberberine put far more berberine into the blood than 500 mg of regular berberine. Taken with your largest starchy meal, GlucoseMax works alongside the plate-and-walk habits to support healthy blood sugar already within the normal range.† If you take medication for blood sugar, talk to your doctor before you start."],
  ],
  'faq' => [
    ['q' => 'Why take it with a meal, and which one?', 'a' => 'White mulberry leaf works on the starch and sugar in your meal, so the meal is when it does its job. Take it with your largest starchy meal of the day.'],
    ['q' => 'Is fruit a problem?', 'a' => 'Whole fruit, no. Fruit juice, yes; it is sugar without the fiber.'],
  ],
],

'heart-and-circulation' => ['kind' => 'goal', 'goal' => 'heart', 'title' => 'Heart & circulation', 'kicker' => 'Guide',
  'summary' => 'What keeps a heart and its vessels in good working order, and how CardioFlow supports it.',
  'sections' => [
    ['h' => 'The goal, in plain words', 'p' => "A healthy heart is a strong muscle with clear, supple pipes. Healthy arteries stretch a little with every heartbeat, then spring back. That give keeps blood moving smoothly. The three things people watch are blood pressure, blood lipids and how easily blood flows, and the habits that help one usually help all three."],
    ['h' => 'The basics that matter most', 'p' => "Movement, most days, at a pace where you can talk but not sing. Fish twice a week, olive oil over butter, nuts over chips, and fewer processed meats. Not smoking. Enough sleep. Knowing your numbers: a cholesterol panel and a blood pressure reading, once a year, written down."],
    ['h' => 'Where a supplement fits', 'p' => "CardioFlow brings five ingredients together: 2,000 FU of nattokinase, 250 mg of high-allicin-yield garlic powder, 200 mg of SAC-standardized aged garlic extract, 300 mg of citrus bergamot polyphenolic fraction and 100 mg of CoQ10, to support healthy circulation and blood flow.† If you take a blood thinner, aspirin or an antiplatelet medicine, ask your doctor before you start."],
  ],
  'faq' => [
    /* the approved CardioFlow answers (cardioflow.md, 2026-12-08), word for word as on the product page */
    ['q' => 'Can I take CardioFlow with aspirin?', 'a' => 'Ask your doctor first. Nattokinase and garlic both support normal blood flow, and CoQ10 can interact with warfarin. Your doctor will want to know you take them together.'],
    ['q' => 'Why two kinds of garlic?', 'a' => 'Garlic has two chemistries. The powder makes allicin, the compound fresh garlic is known for, after you swallow it. The aged extract brings S-allyl cysteine (SAC), the stable compound behind the aged garlic research. Each has its own human studies, so CardioFlow carries both.'],
  ],
],

'antioxidant-support' => ['kind' => 'goal', 'goal' => 'cellular', 'title' => 'Cells & antioxidants', 'kicker' => 'Guide',
  'summary' => 'What oxidative stress is, why it accumulates, and how CellifeIQ supports the cell\'s own defenses.',
  'sections' => [
    ['h' => 'The goal, in plain words', 'p' => "Breathing, exercising, digesting and simply being alive produce free radicals, unstable molecules that nick DNA, proteins and cell membranes. Cells carry their own repair and defense systems, glutathione chief among them, and in youth they keep up. With age, stress, sun, poor sleep and alcohol, damage outpaces repair; that imbalance is oxidative stress, and it is a large part of why fifty feels different from thirty."],
    ['h' => 'The basics that matter most', 'p' => "Colorful plants at every meal; the pigments are the antioxidants. Sleep, which is when repair runs. Sun in moderation. Alcohol within limits, since the liver spends glutathione clearing it. Exercise, which raises the cell's own defenses even though it produces radicals in the moment. Not smoking."],
    ['h' => 'Where a supplement fits', 'p' => "CellifeIQ is built for this goal: glutathione two ways, as Opitac® and Emothion®, with TetraSOD® superoxide dismutase and NAC to make more, lipoic acid and selenium to keep the system running, NMN for the NAD+ the cell needs to repair itself, and a wide set of plant compounds that switch the cell's own defenses on. Its story is on its own page. CellifeIQ backs those habits with the whole antioxidant network, every day."],
  ],
  'faq' => [
    ['q' => 'Why a synergistic formula instead of one big antioxidant?', 'a' => 'Antioxidants work as a network: glutathione, vitamins C and E, selenium and SOD hand off to one another. CellifeIQ supplies that network in one formula, with Opitac® and Emothion® glutathione, TetraSOD® and NAC at its center.†'],
    ['q' => 'Can I take CellifeIQ with other Upward bottles?', 'a' => 'Yes. Zinc and vitamin D3 stay within the adult upper limits alongside Thrive and PrimeMax.'],
    ['q' => 'How is it different from a multivitamin?', 'a' => 'Thrive covers daily nutrition. CellifeIQ is a targeted formula for the cell\'s antioxidant and energy systems, and the two work well together.'],
  ],
],

'urinary-comfort' => ['kind' => 'goal', 'goal' => 'urinary', 'title' => 'Urinary comfort', 'kicker' => 'Guide',
  'summary' => 'Why urinary comfort changes with age for both men and women, the habits that help, and how UroBalance supports them.',
  'sections' => [
    ['h' => 'The goal, in plain words', 'p' => "For women, urinary comfort means a urinary tract that stays comfortable through the day. For men past fifty, it also means looking after the prostate. Both are common, both are worth talking about, and both respond to good habits."],
    ['h' => 'The basics that matter most', 'p' => "Water through the day, less in the last two hours before bed. Caffeine and alcohol irritate the bladder; cut back and notice. Do not hold it for hours. Pelvic floor exercises help women and men alike."],
    ['h' => 'Where a supplement fits', 'p' => "UroBalance combines high-PAC cranberry with cat's whiskers, dandelion, corn silk, pumpkin seed, nettle and five more botanicals, for urinary tract health, healthy flow and prostate wellness.†"],
  ],
  'faq' => [
    ['q' => 'Is it for men or women?', 'a' => 'Both. Cranberry, corn silk and the five flow botanicals support the urinary tract and kidneys in everyone. Pumpkin seed adds prostate wellness for men.†'],
    /* the approved answer (urobalance.md, 2026-12-08); its PubMed markers stay on the product page, where they link: this
       guide prints its answers as plain text */
    ['q' => 'How fast will I feel it?', 'a' => 'Flow comes first. In studies, dandelion leaf raised how often people went within 5 hours, and horsetail shifted fluid balance within 4 days. Cranberry\'s whole-body support builds over weeks: blood vessels within a month, memory by week 12. Give it 90 days.†'],
    ['q' => 'Will it make me go more often?', 'a' => 'It can, earlier in the day. Four of its botanicals are traditionally used to increase the amount of urine. Take your two capsules with breakfast or lunch, so that happens while you are up. Keep drinking water through the day.†'],
  ],
],

'mens-vitality' => ['kind' => 'goal', 'goal' => 'men', 'title' => "Men's vitality", 'kicker' => 'Guide',
  'summary' => 'What changes in men after forty, the habits that hold the line, and how PrimeMax supports them.',
  'sections' => [
    ['h' => 'The goal, in plain words', 'p' => "Testosterone eases down about one percent a year from the thirties, and with it drive, muscle, recovery and the appetite for the gym. Stress hormones push the other way. Most of what men call losing their edge is that pair of trends, and habits plus the right formula support both.†"],
    ['h' => 'The basics that matter most', 'p' => "Lift something heavy twice a week; resistance training is the strongest natural signal for male hormones. Sleep seven hours; testosterone is made at night. Keep weight off the middle, because fat converts testosterone to estrogen. Drink less. Get zinc and vitamin D from food or a supplement, since both are common shortfalls in men."],
    ['h' => 'Where a supplement fits', 'p' => "PrimeMax brings together tongkat ali, ashwagandha, maca, Korean red ginseng, pine bark, saffron, zinc and boron to support healthy testosterone already within the normal range, stress resilience, stamina and drive.† It backs the habits above with standardized botanicals: tongkat ali to 1% eurycomanone, Korean red ginseng to 12% ginsenosides and pine bark to 95% OPC.† In a two-week double-blind, placebo-controlled trial in 32 healthy young men, tongkat ali raised testosterone and free testosterone more than placebo."],
  ],
  'faq' => [
    ['q' => 'Is PrimeMax a testosterone booster?', 'a' => 'It supports the body\'s own normal testosterone levels with standardized plant extracts and minerals.†'],
    ['q' => 'Can I take it with CellifeIQ?', 'a' => 'Yes. Zinc totals 25 mg across the two, within the 40 mg adult limit.'],
    ['q' => 'When will I feel something?', 'a' => 'In the published studies, the early movers showed up in two weeks: tongkat ali lifted testosterone against placebo, and maca lifted energy and desire. Korean red ginseng eased fatigue in 3 weeks. Mood and sleep quality rose in 4 to 6 weeks. Strength gains came at 8 to 12 weeks, alongside training. Give it three months, every day.†'],
  ],
],

'cleanse-and-digestion' => ['kind' => 'goal', 'goal' => 'cleanse', 'title' => 'Cleanse & digestive support', 'kicker' => 'Guide',
  'summary' => 'What a short herbal cleanse does, who it suits and how MaxDetox\'s seven-day program works.',
  'sections' => [
    ['h' => 'The goal, in plain words', 'p' => "A cleanse is a few days of helping the bowel clear out and reset: after travel, after a heavy stretch of eating, or whenever things have gone sluggish. MaxDetox is a seven-day herbal cleansing program. Cascara, psyllium, fennel and ginger support intestinal cleansing.† Take it at bedtime with 8 ounces of water. It also supports weight loss as part of a diet and exercise program.†"],
    ['h' => 'The basics that matter most', 'p' => "Fiber, 25 to 30 grams a day from beans, oats, vegetables and fruit, which most adults get half of. Water with it. Walking, which moves the bowel as it moves the legs. A regular morning routine; the bowel likes habit. Fermented foods for the flora."],
    ['h' => 'Where a supplement fits', 'p' => "MaxDetox is a short cleanse: cascara sagrada with fennel, ginger, psyllium, licorice, buckthorn and a probiotic, taken at bedtime for up to seven days and then not again for six to eight weeks. That seven-day rhythm is the design: a focused reset, then a rest. As its label says, it is for adults, and not for use in pregnancy, while nursing, or with abdominal pain, diarrhea or loose stools."],
  ],
  'faq' => [
    ['q' => 'Why only 7 days, and why the break?', 'a' => 'Cleansing herbs are made for short, focused use. The label sets 7 days in a row, then at least 6 to 8 weeks before the next round. The break lets your gut settle back into its own rhythm.'],
    ['q' => 'Will it help me lose weight?', 'a' => 'MaxDetox supports weight loss as part of a diet and exercise program, as its label states. Seven nights make a clean starting line for a new eating plan.†'],
    ['q' => 'Is it vegan?', 'a' => 'No. The capsule is bovine gelatin, as the label states.'],
  ],
],

'daily-nutrition' => ['kind' => 'goal', 'goal' => 'daily', 'title' => 'Daily nutrition', 'kicker' => 'Guide',
  'summary' => 'What a multivitamin is for, who gains from one, and what Thrive carries beyond the vitamins.',
  'sections' => [
    ['h' => 'The goal, in plain words', 'p' => "A multivitamin is insurance against the gaps: the days without vegetables, the years when the stomach absorbs less, the diets that leave out whole food groups. Thrive is the daily foundation: 22 vitamins and minerals, 42 fruits and vegetables, digestive enzymes and LactoSpore® in two tablets. For adults over fifty, people on restricted diets, and anyone who knows their plate is not what it should be, a daily multivitamin is a sensible floor."],
    ['h' => 'The basics that matter most', 'p' => "Half the plate vegetables and fruit, a quarter protein, a quarter whole grains, most days. Oily fish twice a week. Water. Fewer ultra-processed foods, which are most of what the supermarket sells. Sunlight, or vitamin D, in winter. Those habits and Thrive work together: the plate and the tablets, every day."],
    ['h' => 'Where a supplement fits', 'p' => "Thrive is a complete multivitamin and mineral complex, with B12 as methylcobalamin, folate, D3, zinc, selenium and the rest, plus a 42-plant blend, four plant enzymes and the spore-form probiotic LactoSpore® Bacillus coagulans. Two tablets with a meal. It is the one bottle meant for everyone; the other eight are each for a goal."],
  ],
  'faq' => [
    ['q' => 'Why is the B-vitamin percentage so high?', 'a' => 'B vitamins dissolve in water, and the body uses them every day to turn food into energy. Thrive gives generous amounts. Vitamin B6, at 33 mg, sits well under the US adult upper limit of 100 mg a day.'],
    ['q' => 'Can I take Thrive with the other Upward bottles?', 'a' => 'Yes. Thrive shares some nutrients with other Upward bottles, including zinc, vitamin D3, vitamin B6, vitamin C and chromium. Thrive with any one other bottle stays within the adult upper limit for every nutrient that has one.'],
    ['q' => 'Why tablets, not capsules?', 'a' => 'Thrive carries more material than a capsule can hold. The tablets have a smooth coating to make them easy to swallow.'],
  ],
],

'metabolism-and-energy' => ['kind' => 'goal', 'goal' => 'metabolism', 'title' => 'Metabolism & energy', 'kicker' => 'Guide',
  'summary' => 'What metabolism means, the habits that raise it, and how OnFire supports a diet and exercise plan.',
  'sections' => [
    ['h' => 'The goal, in plain words', 'p' => "Metabolism is the rate at which the body burns fuel, and most of it is set by how much muscle you carry and how much you move. It slows with age mainly because people lose muscle and sit more. Energy, the feeling, is sleep, blood sugar steadiness and fitness, in that order. OnFire is built to work with a plan that respects those three."],
    ['h' => 'The basics that matter most', 'p' => "Muscle: lift twice a week and eat enough protein, about a palm-sized portion at each meal. Steps: add a few thousand to what you take now. Sleep seven hours; short sleep raises hunger hormones the next day. Protein and fiber at breakfast, so the morning does not crash. Water, since thirst reads as hunger."],
    ['h' => 'Where a supplement fits', 'p' => "OnFire pairs garcinia (50% HCA), chromium, inositol, L-carnitine and MCT to support metabolism and energy, and it supports weight loss as part of a diet and exercise program.† The label's routine is one capsule with 8 ounces of water before breakfast and one before dinner. It is for adults, and not for use in pregnancy or while nursing."],
  ],
  /* the first two ask in the words of OnFire's approved page questions (2026-12-08), so its product page, which answers
     them in its own words, drops these as repeats (pd_faq_order()); this guide keeps its own answers */
  'faq' => [
    ['q' => 'Will OnFire help me lose weight?', 'a' => 'Garcinia (50% HCA), chromium, inositol, L-carnitine and MCT support metabolism, energy and the body\'s use of fat for fuel, so OnFire supports weight loss as part of a diet and exercise program.†'],
    ['q' => 'Does it have caffeine? Will it keep me up?', 'a' => 'No. OnFire is caffeine-free.'],
    ['q' => 'Can I take it with GlucoseMax?', 'a' => 'Both carry chromium, and OnFire\'s label asks you not to combine it with other supplements high in chromium. Ask your doctor before taking the two together.'],
  ],
],

];
