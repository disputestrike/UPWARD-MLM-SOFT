<?php
declare(strict_types=1);
/* Learn articles, ingredients A: heart and circulation. Structure/function wording only; every support
   statement carries †. Doses quoted are the printed ones (database/seed/supplement_facts.php). */
$pm = static fn(string $term) => ['PubMed: '.$term, 'https://pubmed.ncbi.nlm.nih.gov/?term='.rawurlencode($term)];
return [

'nattokinase' => ['kind' => 'ingredient', 'ingredient' => 'nattokinase', 'title' => 'Nattokinase', 'kicker' => 'Heart & circulation',
  'summary' => 'An enzyme from fermented soybeans, measured in fibrinolytic units. CardioFlow gives 2,000 FU a serving, the amount most studies used.',
  'sections' => [
    ['h' => 'What it is', 'p' => "Natto is a breakfast food in Japan: soybeans fermented with a bacterium called Bacillus subtilis until they turn sticky and pungent. In the 1980s a researcher noticed that the fermentation produces an enzyme that breaks down fibrin, the protein mesh that holds a blood clot together. He named it nattokinase.\n\nSupplement makers now grow the same bacterium on soy, purify the enzyme and measure its activity in fibrinolytic units, or FU. The number of milligrams tells you little; the FU count tells you how active the enzyme is."],
    ['h' => 'How the body uses it', 'p' => "Your blood has its own fibrin-clearing system, which keeps circulation flowing while still letting a cut clot. Nattokinase is thought to lend that system a hand. Taken in a capsule, some of the enzyme survives digestion and is absorbed; the rest acts in the gut. Either way the goal is the same: support normal blood flow and the healthy circulation an active day depends on.†"],
    ['h' => 'What the research has looked at', 'p' => "Most of the human studies are small, a few dozen adults each, and most used 2,000 FU a day for one to eight weeks. They measured markers of fibrin breakdown, blood flow and blood-vessel function. The direction of the results is encouraging and consistent; the trials are not large or long enough to call anything settled. Laboratory and animal work explains the mechanism well. Serious side effects have not been a feature of these studies."],
    ['h' => 'The forms, and the one we use', 'p' => "Nattokinase is sold as capsules and tablets, nearly always labelled in FU. 2,000 FU a day is the figure that comes up again and again in the research, and it is what two CardioFlow capsules deliver. Some products use 100 mg as a shorthand; that can mean anywhere from 1,000 to 2,000 FU, so the FU line on the label is the one to compare."],
    ['h' => 'Who should ask a doctor first', 'p' => "Anyone taking a blood thinner, daily aspirin or an antiplatelet medicine, anyone with a bleeding disorder, and anyone with surgery coming up. Stop two weeks before a planned operation unless your surgeon says otherwise. Not for pregnancy or nursing without medical advice."],
  ],
  'studied' => 'The studies that reported benefit mostly used 2,000 FU a day, taken once. CardioFlow gives 2,000 FU in its two-capsule serving.',
  'faq' => [
    ['q' => 'Do I need to take it on an empty stomach?', 'a' => 'The label says with a meal, and the trials mostly did not control for food. Taking it with breakfast keeps the habit simple and is easier on the stomach.'],
    ['q' => 'Is it the same as eating natto?', 'a' => 'Natto contains the enzyme, but the amount varies from batch to batch and the taste is a hurdle for many people. The capsule gives a measured 2,000 FU with no flavour.'],
    ['q' => 'Can it replace a prescribed blood thinner?', 'a' => 'No. It is a dietary supplement that supports normal circulation; it is not a medicine and does not replace one. If you take a blood thinner, ask your doctor before adding it.'],
  ],
  'refs' => [$pm('nattokinase')],
],

'aged-garlic' => ['kind' => 'ingredient', 'ingredient' => 'aged-garlic', 'title' => 'Aged garlic extract', 'kicker' => 'Heart & circulation',
  'summary' => 'Garlic aged for months until its harsh sulfur turns into S-allyl-cysteine. PressBalance is standardised to 1% SAC: 400 mg of extract, 4 mg of SAC, per serving.',
  'sections' => [
    ['h' => 'What it is', 'p' => "Fresh garlic gets its bite from allicin, a compound that is unstable, hard on the stomach and gone within hours. Age garlic for many months in a controlled room and something else happens: the sulfur compounds settle into S-allyl-cysteine, or SAC, which is stable, water-soluble and odourless.\n\nSAC is what most of the modern garlic research measures, because it survives processing and can be counted. A standardised extract tells you how much SAC is in each serving instead of hoping the garlic was fresh."],
    ['h' => 'How the body uses it', 'p' => "SAC is absorbed well and stays in the blood for hours. It is thought to help the lining of blood vessels relax and to support the body's own antioxidant defences, both of which feed into healthy blood pressure already within the normal range and overall cardiovascular wellness.† Unlike raw garlic, it does not leave the smell on your breath."],
    ['h' => 'What the research has looked at', 'p' => "Aged garlic extract is one of the better-studied garlic preparations. Trials in adults, typically eight to twelve weeks long, have measured blood pressure, arterial stiffness and markers of arterial health. Several reported favourable changes; a few did not. Reviews describe the evidence as promising but call for larger trials. This is support language, not a promise: the extract is a food-derived supplement, not a treatment."],
    ['h' => 'The forms, and the one we use', 'p' => "Garlic supplements come as raw powder, oil, 'odourless' tablets and aged extract. They are not interchangeable: raw powder is judged by allicin yield, aged extract by SAC. PressBalance uses 400 mg of aged extract standardised to 1% SAC, so each two-capsule serving carries about 4 mg of SAC. CardioFlow pairs 200 mg of SAC-standardised aged extract with 250 mg of high-allicin garlic powder, covering both chemistries."],
    ['h' => 'Who should ask a doctor first', 'p' => "People on blood thinners or antiplatelet medicines, anyone with surgery scheduled, and anyone taking blood pressure medication, because the effects can add up. Garlic allergy is rare but real."],
  ],
  'studied' => 'Trials of aged garlic extract have used a range of doses; the SAC content is the figure worth comparing. PressBalance delivers about 4 mg of SAC per serving.',
  'faq' => [
    ['q' => 'Why not just eat garlic?', 'a' => 'You can, and we would not talk you out of it. Fresh garlic gives you allicin for an hour or two; the aged extract gives a measured dose of SAC every day without the breath.'],
    ['q' => 'Will it smell?', 'a' => 'No. Aging removes the volatile sulfur compounds that cause garlic breath, and the capsule contains none of them.'],
    ['q' => 'How long before I notice anything?', 'a' => 'The trials ran for weeks, not days. Give it the full bottle, taken daily, before judging it.'],
  ],
  'refs' => [['NIH NCCIH: Garlic', 'https://www.nccih.nih.gov/health/garlic'], $pm('aged garlic extract')],
],

'citrus-bergamot' => ['kind' => 'ingredient', 'ingredient' => 'citrus-bergamot', 'title' => 'Citrus bergamot', 'kicker' => 'Heart & circulation',
  'summary' => 'The polyphenol fraction of a citrus fruit grown almost only in Calabria, Italy. CardioFlow carries 300 mg per serving.',
  'sections' => [
    ['h' => 'What it is', 'p' => "Bergamot is the fruit whose peel oil scents Earl Grey tea. It grows in a narrow strip of the Calabrian coast and almost nowhere else. The juice and peel are rich in flavonoids with long names, naringin, neohesperidin, brutieridin and melitidin, and the last two are found in few other foods.\n\nA 'polyphenolic fraction' is the juice concentrated and standardised for those flavonoids, so each capsule delivers a known amount instead of a glass of very bitter juice."],
    ['h' => 'How the body uses it', 'p' => "Brutieridin and melitidin have a structure that resembles the body's own signals for fat handling, which is why researchers took interest. The fraction is taken as supporting healthy cholesterol levels already within the normal range and as an antioxidant for the blood vessels.†"],
    ['h' => 'What the research has looked at', 'p' => "Human studies, mostly from Italian groups and mostly of one to six months, have measured blood lipids in adults with values at the upper end of normal. The reported changes were favourable in several trials; the trials were small and often not blinded, and reviews ask for independent replication. Animal and cell studies describe the mechanism. It is one of the more promising citrus extracts, with the usual caveat that the evidence is still young."],
    ['h' => 'The forms, and the one we use', 'p' => "Bergamot is sold as juice powder, peel extract and standardised polyphenolic fraction; the last is the form the studies used. CardioFlow carries 300 mg of the polyphenolic fraction per serving, beside garlic, nattokinase and CoQ10."],
    ['h' => 'Who should ask a doctor first', 'p' => "Anyone taking a cholesterol medicine, so the two are not working on the same thing without your doctor knowing. Grapefruit-type interactions have not been a feature of bergamot fraction studies, but if you have been told to avoid grapefruit, ask."],
  ],
  'studied' => 'Trials used 500 to 1,000 mg a day of the polyphenolic fraction, often for a month or more. CardioFlow gives 300 mg a serving as part of a four-ingredient formula.',
  'faq' => [
    ['q' => 'Is this the same as bergamot essential oil?', 'a' => 'No. The oil is pressed from the peel for perfume and tea; the supplement is the juice and peel flavonoids, with no oil.'],
    ['q' => 'Does it taste of citrus?', 'a' => 'The capsule has no taste. The fraction itself is intensely bitter, which is why nobody drinks it.'],
    ['q' => 'Can I take it with my statin?', 'a' => 'Tell your doctor first. The two act on related pathways and your doctor will want to know what you are taking.'],
  ],
  'refs' => [$pm('bergamot polyphenolic fraction')],
],

'coq10' => ['kind' => 'ingredient', 'ingredient' => 'coq10', 'title' => 'Coenzyme Q10', 'kicker' => 'Heart & circulation',
  'summary' => 'The molecule every cell uses to turn food into energy. The body makes less with age. PressBalance and CardioFlow each carry 100 mg per serving.',
  'sections' => [
    ['h' => 'What it is', 'p' => "Coenzyme Q10 sits in the inner membrane of the mitochondria, the parts of a cell that make its energy, and shuttles electrons along the chain that produces ATP. Every cell has it; the heart, which never rests, has the most.\n\nThe body makes its own CoQ10, but production falls from the forties onward, and some cholesterol medicines lower it further because they block the same pathway. That is why it became one of the most common supplements for adults past fifty."],
    ['h' => 'How the body uses it', 'p' => "Taken as a supplement, CoQ10 is absorbed with fat, which is why the label says take it with a meal. In the body it supports cellular energy production and acts as a fat-soluble antioxidant, protecting the membranes it lives in.† The heart muscle, with its heavy energy demand, is where people most often think of it."],
    ['h' => 'What the research has looked at', 'p' => "CoQ10 has decades of research behind it, including trials in adults on statins, in older adults, and in people with heavy physical demands. The strongest findings concern energy markers and the muscle discomfort some statin users report; the picture on blood pressure and heart measures is mixed and still being studied. It is well tolerated in trials at doses far above ours."],
    ['h' => 'The forms, and the one we use', 'p' => "CoQ10 comes as ubiquinone, the oxidised form, and ubiquinol, the reduced form, in powders, oil softgels and microencapsulated powders made to disperse in water. PressBalance uses 100 mg of microencapsulated CoQ10 in a plant capsule; CardioFlow carries 100 mg; OnFire includes a small 2.5 mg. Taking any form with food is what matters most for absorption."],
    ['h' => 'Who should ask a doctor first', 'p' => "People on warfarin, because CoQ10 is chemically related to vitamin K and may interfere; people on blood pressure or diabetes medicines, so the doctor can watch for additive effects; and anyone pregnant or nursing."],
  ],
  'studied' => 'Trials typically used 100 to 200 mg a day, sometimes more. PressBalance and CardioFlow each give 100 mg per serving.',
  'faq' => [
    ['q' => 'Ubiquinone or ubiquinol: does it matter?', 'a' => 'The body converts between the two constantly. Ubiquinol is sometimes absorbed a little better; a good microencapsulated ubiquinone taken with food closes most of that gap.'],
    ['q' => 'Why do statin users take it?', 'a' => 'Statins block the pathway that makes both cholesterol and CoQ10, so levels can fall. Many doctors are comfortable with supplementation; ask yours.'],
    ['q' => 'Will I feel it?', 'a' => 'Most people do not feel CoQ10 the way they feel caffeine. It works in the background. Give it weeks, not days.'],
  ],
  'refs' => [['NIH NCCIH: Coenzyme Q10', 'https://www.nccih.nih.gov/health/coenzyme-q10'], $pm('coenzyme Q10 supplementation')],
],

'hibiscus' => ['kind' => 'ingredient', 'ingredient' => 'hibiscus', 'title' => 'Hibiscus', 'kicker' => 'Heart & circulation',
  'summary' => 'The deep red calyx of the roselle flower, the plant behind zobo and agua de jamaica. PressBalance carries 300 mg of extract per serving.',
  'sections' => [
    ['h' => 'What it is', 'p' => "Hibiscus sabdariffa, roselle, is grown across West Africa, Mexico, Egypt and Southeast Asia, and nearly every one of those places drinks it: zobo in Nigeria, bissap in Senegal, agua de jamaica in Mexico, karkade in Egypt. The part used is the calyx, the fleshy red cup around the seed pod, dried and steeped.\n\nIts colour comes from anthocyanins, the same family of pigments as in blueberries, alongside organic acids that give the sour taste."],
    ['h' => 'How the body uses it', 'p' => "The anthocyanins and acids are absorbed within a couple of hours. Hibiscus is taken to support healthy blood pressure already within the normal range and to add to the body's antioxidant defences.† It is also a mild diuretic, which is part of why the tea is so refreshing and part of why it should not be overdone."],
    ['h' => 'What the research has looked at', 'p' => "Hibiscus has an unusually large number of human trials for a traditional drink, mostly using two to three cups of tea or an equivalent extract daily for four to six weeks and measuring blood pressure in adults. Systematic reviews have found a consistent favourable direction and have also pointed out that many trials are small and of uneven quality. It remains a food, and our wording stays with support."],
    ['h' => 'The forms, and the one we use', 'p' => "Loose calyces, tea bags, powders and standardised extracts. A cup of tea is hard to compare with a capsule because steeping time changes the dose. PressBalance uses 300 mg of hibiscus extract per serving so the amount is the same every day, with no sugar and no sourness."],
    ['h' => 'Who should ask a doctor first', 'p' => "Anyone on blood pressure medication (the effects may add up), anyone with low blood pressure, and anyone pregnant. Hibiscus may also affect how some medicines are processed; if you take a long list, show it to your pharmacist."],
  ],
  'studied' => 'Trials mostly used the equivalent of two to three cups of tea a day. PressBalance gives 300 mg of extract a serving, in a formula with five other ingredients.',
  'faq' => [
    ['q' => 'Is this the same hibiscus as in the garden?', 'a' => 'Different species. Garden hibiscus is ornamental; roselle is the food plant with the edible red calyx.'],
    ['q' => 'Can I just drink zobo?', 'a' => 'Yes, unsweetened. The capsule exists for a measured daily amount without the sugar most recipes add.'],
    ['q' => 'Does it stain?', 'a' => 'The tea stains everything. The capsule stains nothing.'],
  ],
  'refs' => [$pm('Hibiscus sabdariffa')],
],

'beetroot' => ['kind' => 'ingredient', 'ingredient' => 'beetroot', 'title' => 'Beetroot (nitrate)', 'kicker' => 'Heart & circulation',
  'summary' => 'Beets concentrated for their natural nitrate, which the body turns into nitric oxide. PressBalance carries 100 mg of nitrate-standardised extract.',
  'sections' => [
    ['h' => 'What it is', 'p' => "Beetroot stores nitrate from the soil in its root, more than almost any other common vegetable. Nitrate is the reason endurance athletes started drinking beet juice before events in the 2010s, and the reason sports scientists wrote a great many papers about it.\n\nA nitrate-standardised extract is beetroot dried and concentrated so the nitrate content is known, rather than depending on the soil the beet grew in."],
    ['h' => 'How the body uses it', 'p' => "Bacteria on the tongue reduce dietary nitrate to nitrite; the body then turns nitrite into nitric oxide, a gas that signals blood vessels to relax. That is the whole story in one sentence, and it is why beetroot is taken to support healthy circulation and vascular tone.† Mouthwash that kills those tongue bacteria blunts the effect, which tells you how real the pathway is."],
    ['h' => 'What the research has looked at', 'p' => "Dozens of trials, many in athletes, measured exercise efficiency and blood pressure after beet juice containing roughly 300 to 500 mg of nitrate. Effects on exercise and on blood pressure within the normal range are among the better-replicated findings in sports nutrition. Those doses come from a large glass of juice; a capsule carries far less, which is why beetroot sits in PressBalance as one of six ingredients rather than alone."],
    ['h' => 'The forms, and the one we use', 'p' => "Juice, juice shots, powders and extracts, with nitrate content ranging from unknown to standardised. PressBalance uses 100 mg of nitrate-standardised beetroot extract per serving: a supporting amount in a formula built around aged garlic and hibiscus, not a sports dose."],
    ['h' => 'Who should ask a doctor first', 'p' => "Anyone on blood pressure medicines or nitrate medicines for the heart, and anyone prone to kidney stones, because beets are high in oxalate. Pink urine after beets is harmless and common."],
  ],
  'studied' => 'Sports trials used 300 to 500 mg of nitrate from juice. PressBalance gives 100 mg of nitrate-standardised extract as a supporting ingredient.',
  'faq' => [
    ['q' => 'Will I get the athlete effect from a capsule?', 'a' => 'Not at this amount. The capsule supports the formula; the juice shots used in sport contain several times more nitrate.'],
    ['q' => 'Why does mouthwash matter?', 'a' => 'The first step happens on the tongue. Antibacterial mouthwash straight after taking beetroot removes the bacteria that do it.'],
    ['q' => 'Is pink urine a problem?', 'a' => 'No. It is the beet pigment passing through, and it happens to about one person in ten.'],
  ],
  'refs' => [$pm('dietary nitrate beetroot')],
],

'olive-leaf' => ['kind' => 'ingredient', 'ingredient' => 'olive-leaf', 'title' => 'Olive leaf', 'kicker' => 'Heart & circulation',
  'summary' => 'The leaf of the olive tree, standardised for oleuropein, the polyphenol that gives good olive oil its bite. PressBalance carries 200 mg of extract.',
  'sections' => [
    ['h' => 'What it is', 'p' => "The Mediterranean has used olive leaves as a tea for centuries, long before anyone isolated oleuropein, the bitter compound that protects the tree from insects and gives peppery olive oil its throat catch. The leaf contains far more of it than the oil."],
    ['h' => 'How the body uses it', 'p' => "Oleuropein and its breakdown product hydroxytyrosol are absorbed and act as antioxidants in the blood. Olive leaf is taken to support vascular health and healthy blood pressure already within the normal range.†"],
    ['h' => 'What the research has looked at', 'p' => "A handful of human trials, typically eight weeks, measured blood pressure and blood lipids in adults taking olive leaf extract, with some favourable results and small sample sizes. The larger body of evidence is for the Mediterranean diet as a whole, of which olive polyphenols are one part."],
    ['h' => 'The forms, and the one we use', 'p' => "Teas, tinctures and extracts standardised to a percentage of oleuropein. PressBalance uses 200 mg of olive leaf extract per serving alongside aged garlic, hibiscus, beetroot, L-theanine and CoQ10."],
    ['h' => 'Who should ask a doctor first', 'p' => "People on blood pressure or diabetes medicines, where effects may add up, and anyone pregnant or nursing."],
  ],
  'studied' => 'Trials used 500 to 1,000 mg of extract a day. PressBalance gives 200 mg a serving as one of six ingredients.',
  'faq' => [
    ['q' => 'Is olive oil enough?', 'a' => 'Extra-virgin olive oil is a wonderful daily habit, and the leaf simply contains much more oleuropein by weight. They complement each other.'],
    ['q' => 'Does it taste bitter?', 'a' => 'The leaf tea is bitter; the capsule has no taste.'],
    ['q' => 'Is it a stimulant?', 'a' => 'No. There is no caffeine or anything like it in olive leaf.'],
  ],
  'refs' => [$pm('olive leaf extract oleuropein')],
],

'l-theanine' => ['kind' => 'ingredient', 'ingredient' => 'l-theanine', 'title' => 'L-Theanine', 'kicker' => 'Heart & circulation',
  'summary' => 'The amino acid that makes a cup of green tea feel calm rather than jittery. PressBalance carries 200 mg per serving.',
  'sections' => [
    ['h' => 'What it is', 'p' => "Theanine is found almost nowhere except tea leaves and one mushroom. It is the reason tea and coffee feel different despite both containing caffeine: tea comes with a compound that smooths the edges. It was identified in Japan in 1949 and has been used in drinks there for decades."],
    ['h' => 'How the body uses it', 'p' => "L-theanine crosses into the brain within about an hour and nudges the brain's activity toward the relaxed, alert pattern seen in people at rest with their eyes closed. It supports relaxation and a calm response to everyday stress without drowsiness.† It is in PressBalance because a calmer response to stress is part of a healthy cardiovascular picture."],
    ['h' => 'What the research has looked at', 'p' => "Trials in healthy adults, usually with 200 mg, have measured stress responses, attention and sleep quality, often finding calmer self-ratings and a steadier heart rate under pressure. The studies are short and the effects modest; it is a gentle ingredient with a clean safety record."],
    ['h' => 'The forms, and the one we use', 'p' => "Capsules, powders and functional drinks, usually 100 to 200 mg. PressBalance gives 200 mg per serving, which is the amount most studies used."],
    ['h' => 'Who should ask a doctor first', 'p' => "People on blood pressure or sedative medicines, so the doctor can account for a mild additive effect, and anyone pregnant or nursing."],
  ],
  'studied' => 'Most trials used 200 mg, which is exactly the amount in a PressBalance serving.',
  'faq' => [
    ['q' => 'Will it make me sleepy?', 'a' => 'No. Theanine relaxes without sedating; people take it during the workday.'],
    ['q' => 'Does it cancel caffeine?', 'a' => 'It softens the jitters rather than cancelling the alertness, which is why the two are so often combined.'],
    ['q' => 'How much is in a cup of tea?', 'a' => 'Roughly 20 to 40 mg. A serving of PressBalance has about the theanine of five to ten cups.'],
  ],
  'refs' => [$pm('L-theanine stress')],
],

'garlic-powder' => ['kind' => 'ingredient', 'ingredient' => 'garlic-powder', 'title' => 'High-allicin garlic powder', 'kicker' => 'Heart & circulation',
  'summary' => 'Garlic dried in a way that preserves its allicin potential. CardioFlow carries 250 mg beside 200 mg of aged garlic extract.',
  'sections' => [
    ['h' => 'What it is', 'p' => "Crush a clove and an enzyme turns alliin into allicin, the sharp compound that makes garlic garlic. Allicin is short-lived, so a powder is judged by its 'allicin yield': how much it can produce when the capsule dissolves. High-yield powder is dried gently to keep the enzyme alive."],
    ['h' => 'How the body uses it', 'p' => "Allicin and its sulfur relatives are absorbed and converted quickly. Garlic has been taken for the heart and circulation across every culture that grows it, and the powder is included to support cardiovascular wellness alongside the aged extract's SAC.†"],
    ['h' => 'What the research has looked at', 'p' => "Garlic powder trials, many using 600 to 900 mg a day, have measured blood lipids and blood pressure in adults over months. Results lean favourable with real inconsistency between products, which is exactly why standardised powders exist."],
    ['h' => 'The forms, and the one we use', 'p' => "Raw cloves, oil macerates, enteric-coated tablets and powders. CardioFlow combines 250 mg of high-allicin-yield powder with 200 mg of SAC-standardised aged extract so the two garlic chemistries are both present."],
    ['h' => 'Who should ask a doctor first', 'p' => "Anyone on blood thinners or antiplatelet medicines, or with surgery planned; garlic is one of the best-known supplements to pause beforehand."],
  ],
  'studied' => 'Trials used 600 to 900 mg of powder a day. CardioFlow gives 250 mg of powder plus 200 mg of aged extract a serving.',
  'faq' => [
    ['q' => 'Will this one smell?', 'a' => 'Mildly, for some people, because allicin is the smell. The aged extract in the same capsule does not.'],
    ['q' => 'Why both kinds of garlic?', 'a' => 'They are chemically different: allicin from fresh garlic, SAC from aged. Research exists on each, so CardioFlow carries both.'],
    ['q' => 'Can I take it with CardioFlow\'s nattokinase?', 'a' => 'They are in the same capsule by design. The question to ask your doctor is about prescription blood thinners, not the two ingredients together.'],
  ],
  'refs' => [['NIH NCCIH: Garlic', 'https://www.nccih.nih.gov/health/garlic']],
],

];
