<?php
declare(strict_types=1);

/*
 * One published human study per ingredient, keyed like database/seed/ingredients.php. Printed on the product page by
 * research_html() in m/inc/facts.php, which states what the study was and links its PubMed record, and prints no
 * result. Every record here was checked against PubMed on 2026-11-26 (title, journal, year, design, people, amount,
 * length).
 *
 * What is deliberately NOT here, so nobody adds it back without thinking:
 *   - a study whose main result was null for the form in the bottle (garcinia, pumpkin seed extract, cranberry PAC);
 *     listing it as "the research" while printing no result would mislead;
 *   - a study at many times the amount in the bottle, or of a different form (psyllium, L-carnitine, MCT, benfotiamine,
 *     beetroot juice, vitamin D3, vitamin B12, Orthosiphon tea, fennel);
 *   - a study run in patients being treated for a condition (aged garlic, gymnema): a supplement page does not cite
 *     treatment research;
 *   - an ingredient with no human trial on PubMed (cascara sagrada).
 * 'match' => true marks a study run at about the amount in the bottle. Only those are printed on a product page: a card
 * that reads "600 mg studied, 200 mg in this bottle" argues against the bottle at the moment of buying. The others stay
 * here as the record of what was checked. 'days' is the study length in days.
 */

return [
  'nattokinase' => ['pmid' => 18971533, 'journal' => 'Hypertension Research', 'year' => 2008,
    'design' => 'Randomized, double-blind, placebo-controlled trial', 'participants' => '86 adults aged 20 to 80 with blood pressure above the ideal range, not on medication',
    'dose' => '2,000 FU a day', 'duration' => '8 weeks', 'days' => 56, 'measured' => 'Blood pressure', 'match' => true],
  'hibiscus' => ['pmid' => 20018807, 'journal' => 'The Journal of Nutrition', 'year' => 2010,
    'design' => 'Randomized, double-blind, placebo-controlled trial', 'participants' => '65 adults aged 30 to 70 with blood pressure above the ideal range, not on medication',
    'dose' => 'Three cups of brewed hibiscus tea a day (a tea, not an extract)', 'duration' => '6 weeks', 'days' => 42, 'measured' => 'Blood pressure'],
  'citrus-bergamot' => ['pmid' => 36251526, 'journal' => 'Phytotherapy Research', 'year' => 2022,
    'design' => 'Systematic review and meta-analysis of 14 trials', 'participants' => 'Adults across 14 trials of bergamot taken by mouth',
    'dose' => 'Varied from trial to trial', 'duration' => 'Varied from trial to trial', 'days' => 0, 'measured' => 'Blood lipids (total, LDL and HDL cholesterol, triglycerides)'],
  'dihydroberberine' => ['pmid' => 35010998, 'journal' => 'Nutrients', 'year' => 2021,
    'design' => 'Randomized, double-blind, placebo-controlled crossover pilot trial', 'participants' => '5 healthy men (a small pilot)',
    'dose' => '100 mg or 200 mg per dose, four doses', 'duration' => 'About 24 hours', 'days' => 1, 'measured' => 'How much berberine reached the blood; glucose and insulin after a meal'],
  'glutathione' => ['pmid' => 24791752, 'journal' => 'European Journal of Nutrition', 'year' => 2015,
    'design' => 'Randomized, double-blind, placebo-controlled trial', 'participants' => '54 healthy non-smoking adults',
    'dose' => '250 mg or 1,000 mg a day', 'duration' => '6 months', 'days' => 180, 'measured' => 'Glutathione levels in blood and cells'],
  'nmn' => ['pmid' => 36482258, 'journal' => 'GeroScience', 'year' => 2023,
    'design' => 'Randomized, multicenter, double-blind, placebo-controlled trial', 'participants' => '80 healthy middle-aged adults',
    'dose' => '300, 600 or 900 mg a day', 'duration' => '60 days', 'days' => 60, 'measured' => 'NAD levels in blood; walking distance; general health questionnaire'],
  'nac' => ['pmid' => 20354834, 'journal' => 'Journal of Physiology and Biochemistry', 'year' => 2010,
    'design' => 'Randomized controlled trial', 'participants' => '15 healthy men',
    'dose' => '1,200 mg a day', 'duration' => '8 days', 'days' => 8, 'measured' => 'Glutathione level and markers of oxidative stress'],
  'tongkat-ali' => ['pmid' => 33559971, 'journal' => 'Andrologia', 'year' => 2021,
    'design' => 'Randomized, double-blind, placebo-controlled trial', 'participants' => '32 healthy young men',
    'dose' => '600 mg a day', 'duration' => '2 weeks', 'days' => 14, 'measured' => 'Testosterone and other reproductive hormones in blood'],
  'ashwagandha' => ['pmid' => 31517876, 'journal' => 'Medicine (Baltimore)', 'year' => 2019,
    'design' => 'Randomized, double-blind, placebo-controlled trial', 'participants' => '60 stressed but otherwise healthy adults',
    'dose' => '240 mg of a standardized extract a day', 'duration' => '60 days', 'days' => 60, 'measured' => 'Self-rated stress scores and morning cortisol', 'match' => true],
  'maca' => ['pmid' => 12472620, 'journal' => 'Andrologia', 'year' => 2002,
    'design' => 'Randomized, double-blind, placebo-controlled trial', 'participants' => 'Healthy men aged 21 to 56',
    'dose' => '1,500 mg or 3,000 mg of gelatinized maca a day', 'duration' => '12 weeks', 'days' => 84, 'measured' => 'Self-reported sexual desire; testosterone in blood'],
];
