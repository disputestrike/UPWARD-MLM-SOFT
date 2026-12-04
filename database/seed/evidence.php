<?php
/*
 * The research behind each bottle, from the owner's evidence material. CardioFlow: "UPWARD CardioFlow Pharmaceutical
 * Evidence Deck v3". Every study was rechecked against its PubMed abstract on 2026-12-04 (PMIDs below). Each study has a
 * headline ('stat', 'stat_label', 'h'), its details (design, dose, finding) and its reference (cite, DOI, PMID).
 * 'key' is the ingredient's key in ingredients.php and 'page' holds the journal, year, participants and length the
 * Science page (m/standard.php) prints on the study card.
 *
 * A study with a 'chart' is drawn on the Science page: the big result ('big', 'say'), bars to scale where the figures
 * share one measure ('bars', each [label, value, shown]), or a second figure ('also', each [value, label]) where they
 * do not, then what was measured ('caption') and the study ('note'). Add a bottle when its evidence material is
 * supplied; never add a study that is not in the owner's material.
 *
 * Every study stays in this file as the record. Two keys decide the Science page:
 *   'patients' => true   the trial was run in people being treated for a condition (diabetes, mixed hyperlipidemia,
 *                        heart failure) or already showing one (FAITH enrolled firefighters with a coronary calcium
 *                        score above 20 and reports slowing atherosclerosis). It is kept here as the record and left
 *                        off the page.
 *   'trial' => 'NAME'    two reports of one trial carry the same name and are printed, and counted, as one study. The
 *                        first report in this file leads the card.
 * Studies at any dose are shown (owner, 2026-12-04).
 */
return [
  'UPW-CARDIOFLOW-60' => [
    'title' => 'The research behind CardioFlow',
    'lead' => 'Five clinically studied ingredients, each chosen for healthy blood flow, vascular health and heart energy.',
    'studies' => [
      ['ingredient' => 'Nattokinase', 'stat' => '+44.5%', 'stat_label' => 'D-dimer, six hours after one 2,000 FU dose',
       'h' => 'One 2,000 FU dose raised markers of the body\'s natural fibrinolytic activity within hours.',
       'design' => 'Double-blind, placebo-controlled crossover study',
       'dose' => 'One 2,000 FU dose',
       /* 44.5% and 21.2% from the PMC full text (PMC4479826); the abstract confirms the rise at 6 and 8 hours, within normal range */
       'finding' => 'One 2,000 FU dose raised D-dimer 44.5% at six hours and fibrin degradation products 21.2% at four hours, markers of the body\'s natural fibrinolytic activity, all within normal ranges.',
       'cite' => 'Kurosawa Y, et al. Sci Rep. 2015;5:11601.', 'doi' => '10.1038/srep11601', 'pmid' => 26109079,
       'key' => 'nattokinase',
       'page' => ['journal' => 'Scientific Reports', 'year' => 2015, 'participants' => '12 healthy young men', 'duration' => 'One dose, blood drawn over 8 hours',
         'unit' => 'FU means fibrinolytic units, the standard measure of nattokinase activity.'],
       'chart' => ['big' => '+44.5%', 'say' => 'in D-dimer, a marker of natural fibrinolytic activity, six hours after one 2,000 FU dose of nattokinase.',
         'bars' => [['D-dimer, 6 hours', 44.5, '+44.5%'], ['Fibrin degradation products, 4 hours', 21.2, '+21.2%']],
         'caption' => 'Change from before the dose in two markers of the body\'s natural fibrinolytic activity. Both stayed within normal ranges.',
         'note' => 'Double-blind, placebo-controlled crossover study, 12 healthy young men. Scientific Reports, 2015.']],
      ['ingredient' => 'Aged garlic extract + CoQ10', 'stat' => '1.21 m/s', 'stat_label' => 'better pulse-wave velocity than placebo, 12 months',
       'h' => 'Aged garlic extract with CoQ10 improved arterial flexibility and the function of the vessel lining over 12 months.',
       'design' => 'Double-blind, placebo-controlled randomized trial, the FAITH trial',
       'dose' => 'Aged garlic extract 1,200 mg + CoQ10 120 mg a day (four tablets)',
       /* PMID 22858191: PWV -1.21 m/s vs placebo (P=0.005), DTM endothelial index +31.3 vs placebo (P=0.01) */
       'finding' => 'Over 12 months, aged garlic extract with CoQ10 improved arterial flexibility (pulse-wave velocity 1.21 m/s better than placebo) and the function of the vessel lining (+31.3 on the temperature index) compared with placebo.',
       'cite' => 'Larijani VN, et al. Nutrition. 2013;29(1):71–75.', 'doi' => '10.1016/j.nut.2012.03.016', 'pmid' => 22858191, 'trial' => 'FAITH', 'patients' => true,
       'key' => 'aged-garlic',
       'page' => ['journal' => 'Nutrition', 'year' => 2013, 'participants' => '65 firefighters', 'duration' => '12 months'],
       'chart' => ['big' => '1.21 m/s', 'say' => 'better arterial flexibility than placebo over 12 months with aged garlic extract and CoQ10.',
         'also' => [['+31.3', 'points on the index of vessel-lining function, against placebo']],
         'caption' => 'Pulse-wave velocity is the speed of the pulse along the arteries. Lower means more flexible arteries.',
         'note' => 'Double-blind randomized FAITH trial, 65 firefighters, aged garlic extract 1,200 mg with CoQ10 120 mg a day. Nutrition, 2013.']],
      ['ingredient' => 'Aged garlic extract + CoQ10', 'stat' => '12 months', 'stat_label' => 'randomized, placebo-controlled trial',
       'h' => 'C-reactive protein, a marker of inflammation, fell with aged garlic extract and CoQ10 and rose on placebo.',
       'design' => 'Placebo-controlled, double-blind randomized trial, the FAITH trial',
       'dose' => 'Aged garlic extract 1,200 mg + CoQ10 120 mg a day',
       /* PMID 22923934: CRP -0.12 vs +0.91 mg/L (P<0.05) */
       'finding' => 'C-reactive protein, a marker of inflammation, fell with aged garlic extract and CoQ10 (−0.12 mg/L) and rose on placebo (+0.91 mg/L).',
       'cite' => 'Zeb I, et al. J Cardiovasc Dis Res. 2012;3(3):185–190.', 'doi' => '10.4103/0975-3583.98883', 'pmid' => 22923934, 'trial' => 'FAITH', 'patients' => true,
       'key' => 'aged-garlic',
       'page' => ['journal' => 'Journal of Cardiovascular Disease Research', 'year' => 2012, 'participants' => '65 firefighters, average age 55', 'duration' => '12 months']],
      ['ingredient' => 'Aged garlic extract', 'stat' => '−0.2 vs +2.5', 'stat_label' => 'low-attenuation plaque, aged garlic vs placebo, 12 months',
       'h' => 'Aged garlic extract supported healthier arteries in a 12-month double-blind trial.',
       'design' => 'Randomized, double-blind, placebo-controlled trial in adults with diabetes: 80 enrolled, 66 completed, 12 months.',
       'dose' => 'Aged garlic extract 2,400 mg a day.',
       'finding' => 'Normalized low-attenuation coronary plaque changed −0.2 with aged garlic vs +2.5 with placebo (P = 0.0415).',
       'cite' => 'Shaikh K, et al. Exp Ther Med. 2020;19(2):1457–1461.', 'doi' => '10.3892/etm.2019.8371', 'pmid' => 32010322, 'patients' => true],
      ['ingredient' => 'Citrus bergamot polyphenolic fraction', 'stat' => '191 → 113', 'stat_label' => 'LDL cholesterol, mg/dL, in 30 days',
       'h' => 'Bergamot polyphenols supported healthy cholesterol in 30 days.',
       'design' => 'Prospective, parallel-group, placebo-controlled study in 77 adults with mixed hyperlipidemia, 30 days.',
       'dose' => 'Bergamot polyphenolic fraction 1,000 mg a day.',
       'finding' => 'Total cholesterol 278 → 191 mg/dL, LDL 191 → 113 mg/dL and triglycerides 238 → 165 mg/dL; values in the placebo arm changed little (278 → 275, 191 → 190, 238 → 235).',
       'cite' => 'Gliozzi M, et al. Int J Cardiol. 2013;170(2):140–145.', 'doi' => '10.1016/j.ijcard.2013.08.125', 'pmid' => 24239156, 'patients' => true],
      ['ingredient' => 'Coenzyme Q10', 'stat' => '2 years', 'stat_label' => 'randomized trial, Q-SYMBIO',
       'h' => 'CoQ10, the fuel of heart-cell energy, studied over two years.',
       'design' => 'Q-SYMBIO: randomized trial in 420 adults with chronic heart failure on standard care, 2 years.',
       'dose' => 'CoQ10 300 mg a day.',
       'finding' => 'Major adverse cardiovascular events were 15% with CoQ10 vs 26% with placebo, underlining CoQ10\'s role in the heart\'s energy.',
       'cite' => 'Mortensen SA, et al. JACC Heart Fail. 2014;2(6):641–649.', 'doi' => '10.1016/j.jchf.2014.06.008', 'pmid' => 25282031, 'patients' => true],
    ],
    'caution' => 'If you take an anticoagulant, an antiplatelet medicine, aspirin or blood-pressure medicine, or have surgery planned, ask your doctor before taking CardioFlow.',
  ],
];
