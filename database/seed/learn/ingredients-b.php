<?php
declare(strict_types=1);
/* Learn articles, ingredients B: blood sugar, metabolism and the cell. */
$pm = static fn(string $term) => ['PubMed: '.$term, 'https://pubmed.ncbi.nlm.nih.gov/?term='.rawurlencode($term)];
$ods = static fn(string $slug, string $name) => ['NIH Office of Dietary Supplements: '.$name, 'https://ods.od.nih.gov/factsheets/'.$slug.'-Consumer/'];
return [

'dihydroberberine' => ['kind' => 'ingredient', 'ingredient' => 'dihydroberberine', 'title' => 'Dihydroberberine', 'kicker' => 'Blood sugar & metabolism',
  'summary' => 'A form of berberine the gut absorbs several times better, so 200 mg does the work of a much larger dose and sits easier on the stomach. In GlucoseMax.',
  'sections' => [
    ['h' => 'What it is', 'p' => "Berberine is the yellow alkaloid in barberry, goldenseal and several roots used in Chinese and Ayurvedic practice for thousands of years. It became one of the most searched supplements of the 2020s after trials on blood sugar handling, and it has one well-known drawback: poor absorption, so people take 500 mg three times a day and often get stomach upset.\n\nDihydroberberine is berberine with two hydrogen atoms added, the same form the gut bacteria make from berberine before it is absorbed. Taking it directly skips that step. The maker's human data suggests several times the absorption of plain berberine at a fraction of the dose."],
    ['h' => 'How the body uses it', 'p' => "Once absorbed, dihydroberberine converts back to berberine in the blood. Berberine supports healthy blood sugar already within the normal range and healthy carbohydrate metabolism, in part by switching on AMPK, an enzyme that tells cells to take up and use fuel.† A smaller dose that reaches the blood is the whole point."],
    ['h' => 'What the research has looked at', 'p' => "The berberine literature is large: trials in adults, often eight to twelve weeks, measuring fasting glucose, insulin response and lipids, with results that reviews describe as consistently favourable though the trials vary in quality. The dihydroberberine-specific studies are few and small, focused on how much reaches the blood and on tolerability. The reasonable reading: the active molecule is well studied; the delivery form is newer."],
    ['h' => 'The forms, and the one we use', 'p' => "Plain berberine HCl at 500 mg two or three times daily, liposomal berberine, and dihydroberberine at 100 to 200 mg. GlucoseMax uses 200 mg of dihydroberberine per serving, with gymnema, alpha lipoic acid, benfotiamine, white mulberry, vitamin D3 and chromium around it."],
    ['h' => 'Who should ask a doctor first', 'p' => "Anyone on a medicine for blood sugar, because the effects can add up; anyone on medicines processed by the liver's CYP enzymes (berberine affects them); and anyone pregnant or nursing, where berberine is not recommended."],
  ],
  'studied' => 'Berberine trials used 900 to 1,500 mg a day in divided doses. GlucoseMax gives 200 mg of dihydroberberine a serving, a form designed to reach the blood at a fraction of that amount.',
  'faq' => [
    ['q' => 'Why not plain berberine?', 'a' => 'Plain berberine works for many people and upsets many stomachs. Dihydroberberine was made to keep the first and lose the second, at a smaller dose.'],
    ['q' => 'Is it a stimulant?', 'a' => 'No. There is no caffeine-like effect; most people feel nothing acute.'],
    ['q' => 'Can I take it with metformin?', 'a' => 'Only with your doctor\'s knowledge. They act on overlapping pathways and your doctor will want to watch your numbers.'],
  ],
  'refs' => [$pm('dihydroberberine'), $pm('berberine glucose')],
],

'gymnema' => ['kind' => 'ingredient', 'ingredient' => 'gymnema', 'title' => 'Gymnema sylvestre', 'kicker' => 'Blood sugar & metabolism',
  'summary' => 'The Ayurvedic "sugar destroyer" vine, standardised to 25% gymnemic acids. GlucoseMax carries 400 mg per serving.',
  'sections' => [
    ['h' => 'What it is', 'p' => "Gymnema is a woody climber from the forests of central and southern India. Its Hindi name, gurmar, means sugar destroyer, for a party trick that is real: chew a leaf and for an hour sugar tastes of nothing. The compounds responsible, gymnemic acids, sit on the tongue's sweet receptors and block them."],
    ['h' => 'How the body uses it', 'p' => "Gymnemic acids are thought to act on sweet receptors in the gut as well as the tongue, and to support healthy sugar metabolism and the body's normal handling of carbohydrate.† The taste effect is also why people use it against sugar cravings: dessert simply loses its appeal for a while."],
    ['h' => 'What the research has looked at', 'p' => "Human trials, mostly in India and mostly small, have measured blood sugar handling over several months with extracts standardised to gymnemic acids. Results lean favourable; the studies are old and few are blinded. Research on the craving effect is newer and better controlled. Animal work supports both."],
    ['h' => 'The forms, and the one we use', 'p' => "Leaf powder, tea, and extracts standardised to 25% or 75% gymnemic acids. GlucoseMax uses 400 mg of 25% extract per serving, giving about 100 mg of gymnemic acids."],
    ['h' => 'Who should ask a doctor first', 'p' => "Anyone on blood sugar medicines, so the doctor can watch for additive effects. Not recommended in pregnancy or nursing."],
  ],
  'studied' => 'Trials used 200 to 400 mg a day of standardised extract. GlucoseMax gives 400 mg a serving.',
  'faq' => [
    ['q' => 'Will food stop tasting sweet?', 'a' => 'Only if the leaf touches your tongue. The capsule bypasses the mouth, so your morning coffee is safe.'],
    ['q' => 'How quickly does it work on cravings?', 'a' => 'The receptor effect is within the hour; the metabolic support is measured in weeks of daily use.'],
    ['q' => 'Is it safe long term?', 'a' => 'It has been taken for centuries and tolerated well in trials of several months. Check with your doctor if you take other blood sugar products.'],
  ],
  'refs' => [$pm('Gymnema sylvestre')],
],

'benfotiamine' => ['kind' => 'ingredient', 'ingredient' => 'benfotiamine', 'title' => 'Benfotiamine', 'kicker' => 'Blood sugar & metabolism',
  'summary' => 'A fat-soluble form of vitamin B1 that the body absorbs far better than ordinary thiamine. GlucoseMax carries 250 mg per serving.',
  'sections' => [
    ['h' => 'What it is', 'p' => "Thiamine, vitamin B1, is water-soluble and poorly absorbed in large amounts; swallow more and you simply pass it. In the 1950s Japanese researchers found that a garlic-derived form, allithiamine, slipped through the gut wall far more easily, and benfotiamine is the stable synthetic cousin they built from it. It has been used in Germany for decades."],
    ['h' => 'How the body uses it', 'p' => "Once absorbed it becomes ordinary thiamine inside cells, where B1 is a cofactor for turning sugar into energy. Benfotiamine supports healthy carbohydrate metabolism and the normal handling of sugars in the body; it is also studied for supporting nerves and blood vessels exposed to a lot of sugar.†"],
    ['h' => 'What the research has looked at', 'p' => "Trials, mostly European, have measured blood levels of thiamine and markers of sugar-related stress in adults taking 300 to 600 mg a day, with clear evidence that it raises thiamine far more than plain B1 and mixed, still-developing evidence on downstream effects. It is well tolerated."],
    ['h' => 'The forms, and the one we use', 'p' => "Plain thiamine, thiamine mononitrate (in Thrive, as a daily vitamin), and benfotiamine. GlucoseMax uses 250 mg of benfotiamine per serving where the goal is sugar metabolism rather than basic nutrition."],
    ['h' => 'Who should ask a doctor first', 'p' => "It is a vitamin with a long safety record. Anyone on blood sugar medicines should still tell their doctor, as with everything in GlucoseMax."],
  ],
  'studied' => 'Trials used 300 to 600 mg a day. GlucoseMax gives 250 mg a serving.',
  'faq' => [
    ['q' => 'Is this just vitamin B1?', 'a' => 'It becomes B1 inside you, but gets there in far larger amounts than ordinary thiamine can.'],
    ['q' => 'Does it have a smell?', 'a' => 'Benfotiamine itself has a faint sulfur note, lost inside the capsule.'],
    ['q' => 'Do I still need a multivitamin?', 'a' => 'GlucoseMax is not a multivitamin. Thrive is, and the two can be taken together.'],
  ],
  'refs' => [$ods('Thiamin', 'Thiamin'), $pm('benfotiamine')],
],

'alpha-lipoic-acid' => ['kind' => 'ingredient', 'ingredient' => 'alpha-lipoic-acid', 'title' => 'Alpha lipoic acid', 'kicker' => 'Blood sugar & metabolism',
  'summary' => 'An antioxidant the body makes in tiny amounts that works in both water and fat. GlucoseMax carries 300 mg; CellifeIQ includes it in its blend.',
  'sections' => [
    ['h' => 'What it is', 'p' => "Alpha lipoic acid is a small sulfur compound that every cell makes to help its mitochondria burn fuel. It is unusual among antioxidants in dissolving in both water and fat, so it reaches every part of a cell, and it helps recycle other antioxidants, including glutathione and vitamins C and E, after they have done their job."],
    ['h' => 'How the body uses it', 'p' => "Taken as a supplement it is absorbed quickly, best on an empty stomach. It supports healthy glucose metabolism, insulin sensitivity already within the normal range and the body's antioxidant defences.†"],
    ['h' => 'What the research has looked at', 'p' => "A large literature, much of it European, has studied 300 to 600 mg a day over months in adults, measuring glucose handling, nerve comfort and oxidative stress markers. The nerve-related findings are the most consistent; the metabolic findings are favourable but smaller. It is well tolerated at these doses."],
    ['h' => 'The forms, and the one we use', 'p' => "Racemic (R/S) alpha lipoic acid, the standard, and R-lipoic acid, the natural isomer, which costs more. GlucoseMax uses 300 mg of alpha lipoic acid per serving; CellifeIQ includes it in the Tri-Glutathione blend as a glutathione recycler."],
    ['h' => 'Who should ask a doctor first', 'p' => "Anyone on blood sugar medicines or thyroid medicines. Take it apart from mineral supplements, which it can bind."],
  ],
  'studied' => 'Trials used 300 to 600 mg a day. GlucoseMax gives 300 mg a serving.',
  'faq' => [
    ['q' => 'With or without food?', 'a' => 'It absorbs best on an empty stomach, but GlucoseMax is taken with a meal for the other ingredients. The difference is small; consistency matters more.'],
    ['q' => 'Why is it in CellifeIQ too?', 'a' => 'Because it recycles glutathione. In CellifeIQ it is there for the cell\'s antioxidant system rather than for sugar.'],
    ['q' => 'Any side effects?', 'a' => 'Mild stomach upset in a few people, and a harmless change in urine smell. Rare skin reactions have been reported.'],
  ],
  'refs' => [$pm('alpha lipoic acid supplementation')],
],

'white-mulberry' => ['kind' => 'ingredient', 'ingredient' => 'white-mulberry', 'title' => 'White mulberry leaf', 'kicker' => 'Blood sugar & metabolism',
  'summary' => 'The leaf silkworms eat, standardised to 1% DNJ, a compound that slows the enzymes that break starch into sugar. GlucoseMax carries 200 mg.',
  'sections' => [
    ['h' => 'What it is', 'p' => "White mulberry has been grown in China for five thousand years to feed silkworms, and its leaf tea has been drunk for nearly as long. The leaf contains 1-deoxynojirimycin, DNJ, a sugar-shaped molecule that fits into the enzymes in the gut that cut starch into glucose and slows them down."],
    ['h' => 'How the body uses it', 'p' => "Taken with a meal, DNJ acts in the gut rather than the blood: it supports healthy blood sugar after meals, already within the normal range, by letting starch digest more gradually.† This is why it belongs with food, and why it does little taken alone between meals."],
    ['h' => 'What the research has looked at', 'p' => "Trials in healthy adults have measured the rise in blood sugar after a starchy meal with and without mulberry extract, usually finding a smaller, slower rise. These are short, well-controlled studies; longer trials are fewer. It is well tolerated apart from occasional wind, which is what slower starch digestion does."],
    ['h' => 'The forms, and the one we use', 'p' => "Leaf tea, leaf powder and extracts standardised to DNJ. GlucoseMax uses 200 mg of leaf extract standardised to 1% DNJ, about 2 mg of DNJ, per serving taken with a meal."],
    ['h' => 'Who should ask a doctor first', 'p' => "Anyone on blood sugar medicines, including the ones that work the same way, so your doctor can watch for additive effects."],
  ],
  'studied' => 'Meal-test trials used 3 to 12 mg of DNJ with the meal. GlucoseMax gives about 2 mg in a serving taken with food.',
  'faq' => [
    ['q' => 'Does it matter when I take it?', 'a' => 'Yes. It works on the meal in your stomach. Take GlucoseMax with your largest starchy meal.'],
    ['q' => 'Is it the same as the mulberry fruit?', 'a' => 'No. The fruit is a nice berry; the leaf is where the DNJ is.'],
    ['q' => 'Will it cause gas?', 'a' => 'A little, in some people, at first. It settles as the gut adjusts.'],
  ],
  'refs' => [$pm('mulberry leaf DNJ postprandial')],
],

'chromium' => ['kind' => 'ingredient', 'ingredient' => 'chromium', 'title' => 'Chromium', 'kicker' => 'Blood sugar & metabolism',
  'summary' => 'A trace mineral tied to the normal action of insulin. GlucoseMax gives 200 mcg as picolinate; OnFire and Thrive carry it as polynicotinate.',
  'sections' => [
    ['h' => 'What it is', 'p' => "Chromium is a metal we need in microgram amounts, found in broccoli, grape juice, whole grains and meat. Because the body absorbs it poorly, supplements pair it with a carrier: picolinate and polynicotinate are the two forms the research mostly used."],
    ['h' => 'How the body uses it', 'p' => "Chromium is part of a small molecule that helps insulin do its job at the cell surface. It supports the normal action of insulin and healthy carbohydrate and fat metabolism.†"],
    ['h' => 'What the research has looked at', 'p' => "Many trials over thirty years, with doses from 200 to 1,000 mcg, have measured blood sugar handling and body composition. Results are genuinely mixed: people with low intake or poor handling tend to show benefit, well-nourished people often show little. The NIH summary is a fair read."],
    ['h' => 'The forms, and the one we use', 'p' => "Picolinate, polynicotinate, chloride and yeast-bound. GlucoseMax uses 200 mcg of chromium picolinate; OnFire gives 100 mcg and Thrive 33 mcg as polynicotinate. Taken together they stay well within the amounts studied."],
    ['h' => 'Who should ask a doctor first', 'p' => "Anyone on blood sugar medicines or with kidney or liver conditions. Avoid taking several chromium products at once; OnFire's label says so."],
  ],
  'studied' => 'Trials used 200 to 1,000 mcg a day. GlucoseMax gives 200 mcg a serving.',
  'faq' => [
    ['q' => 'Picolinate or polynicotinate?', 'a' => 'Both have research behind them and both are absorbed better than chromium chloride. The difference is small.'],
    ['q' => 'Can I take GlucoseMax and OnFire together?', 'a' => 'Yes; 300 mcg combined is within the studied range. Do not add a third chromium product.'],
    ['q' => 'Is it the chromium in chrome plating?', 'a' => 'Different form. Dietary chromium is trivalent and safe at these amounts; the industrial form is hexavalent and not in any food or supplement.'],
  ],
  'refs' => [$ods('Chromium', 'Chromium')],
],

'vitamin-d3' => ['kind' => 'ingredient', 'ingredient' => 'vitamin-d3', 'title' => 'Vitamin D3', 'kicker' => 'Daily nutrition',
  'summary' => 'The form of vitamin D the skin makes in sunlight. GlucoseMax and CellifeIQ each give 1,000 IU; Thrive adds a daily amount.',
  'sections' => [
    ['h' => 'What it is', 'p' => "Vitamin D is the one vitamin the body makes itself, from cholesterol in the skin under midday sun. Indoors, in winter, at higher latitudes, in darker skin, and past sixty, production drops, and surveys find a large share of American adults below the level the Institute of Medicine calls adequate. D3, cholecalciferol, is the form the skin makes; D2 is the plant form and is converted less efficiently."],
    ['h' => 'How the body uses it', 'p' => "The liver and kidneys convert D3 into a hormone that controls calcium absorption and reaches receptors in nearly every tissue. It supports bone and muscle health, normal immune function and healthy calcium levels.† It is fat-soluble, so take it with a meal."],
    ['h' => 'What the research has looked at', 'p' => "Vitamin D is among the most studied nutrients on earth: bone density, falls in older adults, immune function, mood and more, in trials of thousands. The firm findings are about bones, muscle and correcting low levels. Claims beyond that are where the evidence gets mixed. The NIH fact sheet is a clear, honest summary."],
    ['h' => 'The forms, and the one we use', 'p' => "D2 (ergocalciferol) and D3 (cholecalciferol), in drops, tablets and softgels. GlucoseMax and CellifeIQ each give 25 mcg (1,000 IU) of D3 per serving; Thrive gives 6.7 mcg as part of a daily multivitamin. Taken together they remain under the 4,000 IU daily upper limit for adults."],
    ['h' => 'Who should ask a doctor first', 'p' => "Anyone with a kidney condition, high calcium, sarcoidosis, or on digoxin or thiazide diuretics. If you already take a high-dose prescription D, count it in."],
  ],
  'studied' => 'The adult RDA is 600 to 800 IU and the upper limit 4,000 IU. One serving of GlucoseMax or CellifeIQ gives 1,000 IU.',
  'faq' => [
    ['q' => 'Should I get my level tested?', 'a' => 'It is a cheap blood test and the only way to know. Many doctors include it in a yearly panel on request.'],
    ['q' => 'Can I take GlucoseMax and CellifeIQ together?', 'a' => 'Yes. That is 2,000 IU, half the upper limit, and within what many doctors suggest for adults in winter.'],
    ['q' => 'Why is it in a blood sugar formula?', 'a' => 'Low vitamin D is common in the people GlucoseMax is made for, and adequate D is part of normal metabolic health.'],
  ],
  'refs' => [$ods('VitaminD', 'Vitamin D')],
],

'mct' => ['kind' => 'ingredient', 'ingredient' => 'mct', 'title' => 'MCT oil', 'kicker' => 'Metabolism & energy',
  'summary' => 'Medium-chain fats from coconut that the liver turns straight into energy. OnFire includes a modest 35 mg alongside L-carnitine, inositol and chromium.',
  'sections' => [
    ['h' => 'What it is', 'p' => "Most dietary fat is long-chain and has to be packaged and shipped through the lymph before the body can use it. Medium-chain triglycerides, found in coconut and palm kernel oil, are short enough to go straight to the liver, which burns them for energy or turns them into ketones. That shortcut is why MCT oil became a staple of keto coffee."],
    ['h' => 'How the body uses it', 'p' => "MCTs are absorbed quickly and used for fuel rather than stored, supporting quick energy and a sensible weight-management plan.† They are a food, not a stimulant."],
    ['h' => 'What the research has looked at', 'p' => "Trials replacing some long-chain fat with 15 to 30 g of MCT oil a day have measured energy expenditure, fullness and weight over weeks, with small favourable differences. Those are tablespoons of oil; a capsule cannot match that amount, which is why OnFire's 35 mg is a supporting ingredient, not the engine."],
    ['h' => 'The forms, and the one we use', 'p' => "Liquid oil, powders made for stirring into coffee, and powdered MCT in capsules. OnFire carries 35 mg of MCT oil per serving within a formula built on chromium, inositol, L-carnitine, garcinia and a botanical blend."],
    ['h' => 'Who should ask a doctor first', 'p' => "At this amount there is little to flag. Large doses of MCT oil can upset the stomach; this is not a large dose."],
  ],
  'studied' => 'Weight trials used 15 to 30 g of oil a day. OnFire includes 35 mg, a supporting amount.',
  'faq' => [
    ['q' => 'Is OnFire a keto product?', 'a' => 'No. It includes MCT as one of many ingredients; it will not put anyone into ketosis.'],
    ['q' => 'Should I add MCT oil to my coffee as well?', 'a' => 'If you enjoy it, yes; that is where the studied amounts come from. Start with a teaspoon.'],
    ['q' => 'Is coconut oil the same?', 'a' => 'Coconut oil is about half MCTs. MCT oil is the medium chains on their own.'],
  ],
  'refs' => [$pm('medium chain triglycerides weight')],
],

'turmeric' => ['kind' => 'ingredient', 'ingredient' => 'turmeric', 'title' => 'Turmeric (curcuminoids)', 'kicker' => 'Cells & antioxidants',
  'summary' => 'The golden curry root, extracted to 95% curcuminoids. In OnFire at 12.5 mg and in the CellifeIQ blend with black pepper and a phospholipid form.',
  'sections' => [
    ['h' => 'What it is', 'p' => "Turmeric has coloured curries and dyed cloth across South Asia for thousands of years. The compounds that give it both colour and activity are the curcuminoids, led by curcumin, and a good extract concentrates them to 95%. Curcumin's one famous weakness is absorption: on its own, very little gets into the blood, which is why serious formulas pair it with piperine from black pepper or bind it to a phospholipid."],
    ['h' => 'How the body uses it', 'p' => "Curcumin supports a healthy inflammatory response and the body's antioxidant defences; it is one of the most studied plant compounds for both.† CellifeIQ includes turmeric root extract and a curcumin phospholipid in its Tri-Glutathione blend together with black pepper extract, precisely because of the absorption problem."],
    ['h' => 'What the research has looked at', 'p' => "Thousands of papers and a few hundred human trials, on joints, mood, exercise recovery and inflammatory markers, usually at 500 to 2,000 mg of curcuminoids with an absorption aid. Results are often favourable and often modest, and the quality varies widely. The NIH page is a sober guide."],
    ['h' => 'The forms, and the one we use', 'p' => "Ground spice, 95% extract, extract with piperine, phospholipid complexes and newer dispersible forms. CellifeIQ carries turmeric root extract and curcumin phospholipid with black pepper inside a 465 mg blend; OnFire carries 12.5 mg of 95% extract."],
    ['h' => 'Who should ask a doctor first', 'p' => "People on blood thinners, people with gallstones, and anyone about to have surgery. Piperine can also change how some medicines are absorbed; ask your pharmacist if your list is long."],
  ],
  'studied' => 'Trials used 500 to 2,000 mg of curcuminoids a day with an absorption aid. In our formulas turmeric is a supporting ingredient inside a blend, not a standalone dose.',
  'faq' => [
    ['q' => 'Why the black pepper?', 'a' => 'Piperine slows the liver\'s clearing of curcumin, raising blood levels many-fold in the classic study. Without it, most curcumin never arrives.'],
    ['q' => 'Can I cook with turmeric instead?', 'a' => 'Please do; it is a lovely spice. The amounts in food are small compared with extracts, and the fat and pepper in a curry help.'],
    ['q' => 'Will it stain?', 'a' => 'The spice stains everything yellow. The capsule stains nothing.'],
  ],
  'refs' => [['NIH NCCIH: Turmeric', 'https://www.nccih.nih.gov/health/turmeric']],
],

'glutathione' => ['kind' => 'ingredient', 'ingredient' => 'glutathione', 'title' => 'Glutathione', 'kicker' => 'Cells & antioxidants',
  'summary' => 'The body\'s own master antioxidant, made in every cell and falling with age. CellifeIQ gives two forms, L-glutathione and S-acetyl-glutathione, in a 465 mg blend with NAC.',
  'sections' => [
    ['h' => 'What it is', 'p' => "Glutathione is three amino acids joined together, glutamate, cysteine and glycine, and every cell in the body makes it. It is the molecule cells spend to neutralise free radicals, to carry toxins out through the liver and to keep other antioxidants, including vitamins C and E, in working order. Levels are highest in young adults and decline with age, illness, poor sleep and heavy drinking.\n\nIt was isolated in 1888 and has been studied ever since; the supplement question was always whether swallowing it does any good, since the gut breaks it down. That question has driven the newer forms."],
    ['h' => 'How the body uses it', 'p' => "The liver holds the largest store and uses glutathione to bind unwanted compounds so they can leave in bile. In every other cell it is the first line against oxidative stress. Supplemental glutathione supports the body's antioxidant system, its normal detoxification pathways and immune resilience.† The S-acetyl form carries a small chemical cap that protects it through digestion and is removed inside the cell; NAC supplies the cysteine that is usually the limiting raw material for making more."],
    ['h' => 'What the research has looked at', 'p' => "For years the textbook view was that oral glutathione does not raise levels. Then a six-month trial in healthy adults found that 250 to 1,000 mg a day raised glutathione in blood cells and lowered markers of oxidative stress, with the effect building over months. Smaller studies on S-acetyl-glutathione and on liposomal forms point the same way. The research on NAC as a precursor is older and larger. Reviews are cautiously positive; this remains an area with more mechanism than long trials."],
    ['h' => 'The forms, and the one we use', 'p' => "Reduced L-glutathione, S-acetyl-L-glutathione, liposomal glutathione, and precursors like NAC and glycine. CellifeIQ takes the belt-and-braces route: L-glutathione and S-acetyl-glutathione together with N-acetyl-L-cysteine, alpha lipoic acid to recycle it, and selenium, which the glutathione enzymes need, inside a 465 mg Tri-Glutathione Antioxidant Blend."],
    ['h' => 'Who should ask a doctor first', 'p' => "Glutathione has a clean safety record. Anyone on chemotherapy should ask their oncologist before any antioxidant. People with asthma occasionally react to inhaled glutathione; that does not apply to capsules."],
  ],
  'studied' => 'The six-month trial used 250 to 1,000 mg a day. CellifeIQ\'s blend gives 465 mg of the glutathione system (two glutathione forms, NAC, lipoic acid and botanicals) per serving.',
  'faq' => [
    ['q' => 'Why two forms of glutathione?', 'a' => 'Plain L-glutathione has the longest research; S-acetyl-glutathione survives digestion better. Using both covers both routes into the cell.'],
    ['q' => 'What about the "skin whitening" claims online?', 'a' => 'They come from high-dose injections marketed abroad and have nothing to do with CellifeIQ. We make no such claim.'],
    ['q' => 'How long until it matters?', 'a' => 'The trial that measured levels saw them climb over three to six months. Think of it as a daily habit, not a quick fix.'],
  ],
  'refs' => [$pm('oral glutathione supplementation'), $pm('S-acetyl glutathione')],
],

];
