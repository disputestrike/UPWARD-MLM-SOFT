<?php
declare(strict_types=1);

$root=dirname(__DIR__);
$home=(string)file_get_contents($root.'/m/index.php');
$header=(string)file_get_contents($root.'/m/inc/header.php');
$footer=(string)file_get_contents($root.'/m/inc/footer.php');
$bundles=(string)file_get_contents($root.'/m/bundles.php');
$product=(string)file_get_contents($root.'/m/product.php');
$css=(string)file_get_contents($root.'/m/inc/storefront-v3.css');
$lib=(string)file_get_contents($root.'/m/inc/lib.php');

$failures=0;
function brand_assert(string $name,bool $condition):void{
  global $failures;
  echo($condition?'PASS':'FAIL')." — {$name}\n";
  if(!$condition)$failures++;
}

$productsBeforeChallenge=strpos($home,'id="bestsellers"')!==false
  && strpos($home,'sd-bookend')!==false
  && strpos($home,'id="bestsellers"')<strpos($home,'sd-bookend')
  && strpos($home,'id="bestsellers"')<strpos($home,'free 30-day challenge');

brand_assert('homepage leads with a benefit and the line, in Seed\'s structure: a full-bleed hero, the dark card band, the bundle collage, the flagship panel, the statement, the numbers, the stories, two closing cards',strpos($home,'Feel the lift, every day.')!==false&&strpos($home,'The Upward line')!==false&&strpos($home,'class="sd-hero ')!==false&&strpos($home,'sd-collage')!==false&&strpos($home,'sd-panel')!==false&&strpos($home,'sd-bookend')!==false&&strpos($home,'uh-over')!==false&&strpos((string)file_get_contents($root.'/m/inc/line_cards.php'),'sd-feat-wide')!==false&&strpos((string)file_get_contents($root.'/m/inc/line_cards.php'),'sd-feat-photo')!==false);   /* the detailed cards moved to the shop (owner-approved 2026-10-21) */
brand_assert('homepage sells product discovery before the story and the challenge',$productsBeforeChallenge);
brand_assert('the goals come from one source and the Shop menu lists them',strpos($header,'/m/shop.php?goal=')!==false&&strpos($header,'$GLOBALS[\'GOAL_LABELS\']')!==false&&strpos($lib,"'pressure'=>'Healthy Blood Pressure'")!==false&&strpos($lib,"'sugar'=>'Healthy Blood Sugar'")!==false&&strpos($lib,"'heart'=>'Heart & Circulation'")!==false&&strpos($lib,"'cellular'=>'Antioxidant Support'")!==false&&strpos($lib,"'urinary'=>'Urinary Comfort'")!==false&&strpos($lib,"'men'=>\"Men's Vitality\"")!==false);
$quizPage=(string)file_get_contents($root.'/m/quiz.php');$challengePage=(string)file_get_contents($root.'/m/challenges.php');
brand_assert('no page offers a format or bundle the line does not sell',strpos($home,'>Gummies<')===false&&strpos($home,'>Powders<')===false&&strpos($home,'Targeted bundles')===false&&stripos($quizPage,'Gummies &amp; mixes')===false&&stripos($challengePage,'Review bundles')===false);
brand_assert('every page footer carries the full supplement disclaimer',strpos($footer,'not intended to diagnose, treat, cure, or prevent any disease')!==false);
brand_assert('prices follow the visitor: no currency picker anywhere on the page',strpos($footer,'name="shop_country"')===false&&strpos($footer,'Prices for')===false&&strpos($home,'shop_country')===false);
brand_assert('the copy speaks to the customer: outcome lines on the hero, the tiles and the goals, the trust strip in the header',strpos($home,'product_outcome(')!==false&&strpos($header,'goal_line(')!==false&&strpos($lib,'product_outcome(')!==false&&strpos($header,'mk-trust')!==false);
$product=(string)file_get_contents($root.'/m/product.php');$contact=(string)file_get_contents($root.'/m/contact.php');$legal=(string)file_get_contents($root.'/m/legal.php');
$placeHits=[];foreach(['m/story.php','m/press.php','m/llms.php','m/contact.php','m/legal.php','m/faq.php','m/inc/footer.php'] as $placePage){$placeSrc=(string)file_get_contents($root.'/'.$placePage);foreach(['Irving','Las Colinas','75039','Texas',"company_setting('address'",'__companyAddress'] as $placeWord)if(stripos($placeSrc,$placeWord)!==false)$placeHits[]=$placePage.': '.$placeWord;}
$contentSrc=(string)file_get_contents($root.'/m/inc/content.php');$builtinSrc=substr($contentSrc,(int)strpos($contentSrc,'function content_builtin_pages'));
brand_assert('the street address and the home town stay off every web page (owner, 2026-12-04: a contact form, email and phone, as Seed, IM8 and UMZU give)'.($placeHits?' ['.implode(' | ',$placeHits).']':''),!$placeHits&&strpos($contact,'<span>Address</span>')===false&&strpos($builtinSrc,'{{address}}')===false&&strpos($contentSrc,"'{{address}}' =>")===false&&strpos($contentSrc,'\{\{address\}\}~u')!==false);
brand_assert('the footer carries the legal lines and documents a premium store carries, with no "results will vary" hedge',strpos($footer,'Results are not guaranteed')===false&&strpos($footer,'as part of a diet and exercise program')!==false&&strpos($footer,'Consult your physician')!==false&&strpos($footer,'doc=prop65')!==false&&strpos($footer,'doc=privacy-choices')!==false&&strpos($footer,'doc=financial-incentive')!==false&&strpos($legal,"'prop65'")!==false);
brand_assert('every page has the chat widget, the phone nav and back to top',strpos($footer,'id="chatFab"')!==false&&strpos($footer,'mk-bottomnav')!==false&&strpos($footer,'id="toTop"')!==false&&strpos($footer,'/m/chat.php')!==false);
brand_assert('the product page says how to take it and answers the questions',strpos($product,'pd-howto')!==false&&strpos($product,'pd-faq')!==false&&strpos($product,'Individual results vary')===false);
brand_assert('the home can carry press logos and says why it is simple',strpos($home,'content_press_logos_active')!==false&&strpos($home,'Simple to trust')!==false&&strpos($header,'>Start here</a>')!==false);
$story=(string)file_get_contents($root.'/m/story.php');
brand_assert('Contact is out of the header; the blog is in it',strpos($header,'>Contact</a>')===false&&strpos($header,'/m/blog.php')!==false&&is_file($root.'/m/blog.php')&&is_file($root.'/m/feed.php')&&is_file($root.'/m/press.php'));
brand_assert('the story carries a mission, values and how a bottle is made',strpos($story,'Our mission')!==false&&strpos($story,'What we believe')!==false&&strpos($story,'How a bottle gets made')!==false&&strpos($story,'supplement aisle')===false);
brand_assert('a product tile reveals the promise, the claims and the button on hover',strpos($lib,'class="pov"')!==false&&strpos($lib,'pov-add')!==false);
$productPage=(string)file_get_contents($root.'/m/product.php');
brand_assert('a pack page says what is in it and never calls a pack a capsule format',strpos($productPage,"What is in the <?= \$isBundle ? 'bundle' : 'pack' ?>")!==false&&strpos($productPage,"\$isPack ? ((\$packC['bottles']")!==false);
brand_assert('a paid pack takes its bottles out of stock',strpos((string)file_get_contents($root.'/m/inc/payments.php'),'pack_expand_map')!==false&&strpos((string)file_get_contents($root.'/m/inc/operations_control.php'),'pack_expand_map')!==false);
brand_assert('the blog is a dated list of posts with a category filter and a post page',is_file($root.'/m/blog.php')&&strpos((string)file_get_contents($root.'/m/blog.php'),'blog-card')!==false&&strpos((string)file_get_contents($root.'/m/blog.php'),'BlogPosting')!==false&&is_file($root.'/database/seed/blog_posts.php'));
brand_assert('the home carries the line as cards with a price and a button each, the flagship marked, a bundle card and the flagship explained',strpos($home,'class="scard')!==false&&strpos($home,'Shop now')!==false&&strpos($home,'scard-badge">Flagship')!==false&&strpos($home,'band-duo')!==false&&strpos($home,'band-flag')!==false&&strpos($home,'Glutathione, two ways')!==false);
brand_assert('a product page says what to expect by week and how the bottle compares',strpos($productPage,'pd-expect')!==false&&strpos($productPage,'Days 1 to 7')!==false&&strpos($productPage,'pd-compare')!==false&&strpos($productPage,'Often a proprietary blend')===false&&strpos($productPage,'<tr><td>Every ingredient named</td>')!==false&&strpos($productPage,'Full formula disclosed')===false);
brand_assert('a phone sees the three claims on a card without a hover',strpos($lib,'class="ptouch"')!==false);
brand_assert('the design layer loads last: DM Sans and DM Mono, no serif on the storefront',strpos($header,'upward.css')!==false&&strpos($header,'DM+Sans')!==false&&strpos($header,'Fraunces')===false&&is_file($root.'/m/inc/upward.css'));
brand_assert('the header is Seed\'s frame: Shop with a menu, Science, Blog, Get started, the search behind an icon',strpos($header,'class="uh-nav"')!==false&&strpos($header,'>Science</a>')!==false&&strpos($header,'uh-mega')!==false&&strpos($header,'id="uhSearchBtn"')!==false);
brand_assert('gold marks and never fills: the design layer paints the gold band and the promise band on the canvas',strpos((string)file_get_contents($root.'/m/inc/upward.css'),'.band-gold,.band-promise{background:var(--canvas)')!==false);
brand_assert('the home keeps the approved copy: the rotating promise, the routine behind the orders, start here, the goals, the doses, the ingredients, simple to trust, the story and the promise',strpos($home,'id="heroRot"')!==false&&strpos($home,'id="heroCta"')!==false&&strpos($home,'Find your bottle in 60 seconds')!==false&&strpos($home,'<li>Clinically studied ingredients</li>')!==false&&strpos($home,"'The routine behind '")!==false&&strpos($home,'Start with the bottle built for you.')!==false&&strpos($home,'What do you want to support?')!==false&&strpos($home,'One job per bottle, and the dose behind it.')!==false&&strpos((string)file_get_contents($root.'/m/standard.php'),'The ingredients people are asking about.')!==false&&strpos($home,'Easy to understand')!==false&&strpos($home,'The more you take, the less each costs.')!==false&&strpos($home,'Third-party lab tested')!==false&&strpos($home,'Become a Brand Partner')!==false&&strpos($home,'Focused supplements for blood pressure, blood sugar, heart, cells and energy')===false);
brand_assert('nothing on the home page apologises for being a supplement brand',strpos($home,'supplement aisle sells you')===false&&strpos($home,'not buy more')===false);
brand_assert('the hero shows the line itself (the real bottles together, as Seed shows its jars) with the flagship copy (owner-approved 2026-10-21: one hero, not a rotation)',strpos($home,'$heroSlides = array_slice($heroSlides, 0, 1);')!==false&&strpos($home,'hero-slide')!==false&&strpos($home,'ingredient_amount_in(')!==false&&strpos($home,'hero-group.webp')!==false&&is_file($root.'/m/assets/products/hero-group.webp')&&strpos($home,'hero-sdots')!==false);
$lineupSkus=['UPW-PRESSBALANCE-60','UPW-GLUCOSEMAX-60','UPW-CARDIOFLOW-60','UPW-CELLIFEIQ-60','UPW-UROBALANCE-60','UPW-PRIMEMAX-60'];
$lineupOk=true;foreach($lineupSkus as $sku)$lineupOk=$lineupOk&&strpos($lib,"'sku'=>'{$sku}'")!==false;
brand_assert('the six launch products are merchandised by SKU',$lineupOk&&strpos($home,'product_lineup()')!==false);
brand_assert('homepage cards come from the shared builder (behaviour tested in catalog_publication_integration_test)',strpos($home,'storefront_cards($liveProducts)')!==false&&strpos($lib,'function storefront_cards(')!==false);
$shop=(string)file_get_contents($root.'/m/shop.php');
brand_assert('no health claim is written in code for unpublished products',stripos($lib.$home.$shop,'Supports healthy')===false&&stripos($lib,"'summary'=>")===false);
brand_assert('no product is shown with another product photo',strpos($lib.$home.$header.$footer,'thrive.jpg')===false&&strpos($lib.$home.$header.$footer,'acv.jpg')===false&&strpos($lib.$home.$header.$footer,'/m/assets/catalog/')===false&&strpos($lib,'product_label_svg(')!==false);
brand_assert('live approved products receive direct add-to-bag actions',preg_match("/pcard\\(\\\$product(, \\['sizes' => '[^']+'\\])?\\)/",$shop)===1&&strpos($home,'/m/product.php?id=')!==false&&preg_match('/function pcard\(.*?\/m\/add\.php\?id=.*?Add to bag/s',$lib)===1);
brand_assert('non-live products remain honest previews',strpos($home,'Coming soon')!==false&&strpos($home,'Check availability')!==false);
brand_assert('primary navigation is a store, not an MLM: Shop (with its menu), Science, Blog; Ingredients, Quality, FAQ, Packs, Our story in the menu; Brand Partners live in the footer',strpos($header,'>Shop</a>')!==false&&strpos($header,'/m/ingredients.php')!==false&&strpos($header,'/m/quality.php')!==false&&strpos($header,'/m/faq.php')!==false&&strpos($header,'Packs')!==false&&strpos($header,'Our story')!==false&&strpos($header,'Brand Partners')===false&&strpos($footer,'/m/brand-partners.php')!==false&&strpos($header,'name="q"')!==false);
brand_assert('future product lines no longer dilute primary navigation',strpos($header,'>Skincare<')===false&&strpos($header,'>SHYSH<')===false);
brand_assert('footer leads with shopping and treats challenge as a program',strpos($footer,'Shop the line')!==false&&strpos($footer,'Packs')!==false&&strpos($footer,'Programs &amp; brand')!==false);
brand_assert('pack page leads with supplement products',strpos($bundles,'<h1>Stock the shelf once.</h1>')!==false&&strpos($bundles,'The challenge keeps you on it.')!==false&&strpos($bundles,'Challenge first. Products optional.')===false);
brand_assert('the challenge stays an optional program, reachable from the home page and the footer',strpos($home,'free 30-day challenge')!==false&&strpos($footer,'Free accountability challenge')!==false);
brand_assert('product page sells first: one line of reassurance under the button, the description and the label in fold-outs, no repeated "good to know" or second cross-sell row',strpos($product,'class="pd-reassure"')!==false&&strpos($product,'Full description, directions and warnings')!==false&&strpos($product,'id="labelFold"')!==false&&strpos($product,'Good to know')===false&&strpos($product,'Three steps. Thirty days.')===false&&strpos($product,'render_cross_sell(')===false&&strpos($product,'What am I choosing?')===false);
brand_assert('V3 stylesheet contains desktop, mobile, and reduced-motion systems',strpos($css,'.v3-hero-grid')!==false&&strpos($css,'.v3-product-grid')!==false&&strpos($css,'@media(max-width:720px)')!==false&&strpos($css,'prefers-reduced-motion')!==false);
brand_assert('catalog and transactional gates remain intact',strpos($lib,'PUBLIC_PRODUCT_IDS')!==false&&strpos($lib,'STOREFRONT_ENABLED')!==false&&strpos($lib,'CHECKOUT_ENABLED')!==false&&strpos($lib,'catalog_product_allowed')!==false);
$landing=(string)file_get_contents($root.'/m/l.php');$offers=(string)file_get_contents($root.'/m/inc/offers.php');
brand_assert('no invented origin, testing or rating claims',stripos($landing.$offers.$home.$footer,'Made in the USA')===false&&stripos($landing.$offers.$home,'Third-party tested')===false&&stripos($landing,'Member-rated')===false&&stripos($footer,'just ordered')===false);
brand_assert('no place story on the home page, the landing page or in the header (owner, 2026-12-04: Seed, IM8 and UMZU show no address)',stripos($home.$header.$landing,'Irving')===false&&stripos($home.$header.$landing,'Texas')===false&&stripos($home.$header.$landing,'Las Colinas')===false);
brand_assert('no competitor brand or fabricated proof leaked into public templates',stripos($home.$header.$footer.$bundles.$product,'Zooki')===false&&strpos($home,'300,000')===false&&strpos($home,'31,696')===false);

$ucss=(string)file_get_contents($root.'/m/inc/upward.css');
brand_assert('Seed signatures: the header dissolves into two floating pills on scroll (left group + is-scrolled on every page)',strpos($header,'<div class="uh-l">')!==false&&strpos($header,"toggle('is-scrolled'")!==false&&strpos($ucss,'.uh.is-scrolled .uh-l,.uh.is-scrolled .uh-right{')!==false);
brand_assert('Seed signatures: the home hero is rounded at the foot over the dark band, and the footer is the dark band',strpos($ucss,'.sd-hero:not(#_){border-radius:0 0 36px 36px')!==false&&strpos($ucss,'footer:not(#_){background:var(--brand)')!==false);
brand_assert('approved copy stays visible: the promise card keeps its dark fill despite the band-promise class, and the packs challenge heading reads on its dark panel',strpos($home,'sd-big sd-big-dark band-promise')!==false&&strpos($ucss,'.sd-big-dark.band-promise:not(#_):not(#__){background:var(--brand)!important}')!==false&&strpos($ucss,'.v2-reset-intro h2:not(#_):not(#__){color:#fbf6ea}')!==false);
brand_assert('every detailed bottle card (now on the shop) carries its printed label line and the key dose in the label wording',strpos((string)file_get_contents($root.'/m/inc/line_cards.php'),'sd-feat-label')!==false&&strpos((string)file_get_contents($root.'/m/inc/line_cards.php'),"' &middot; <b>'.esc((string)\$lead['amount']).'</b> per serving")!==false);
brand_assert('spacing system: one section padding, same-colour neighbours collapse, button rows always flex with a gap',strpos($ucss,':root{--sp:88px;')!==false&&strpos($ucss,'.mk-home section.sd-light + section.sd-light:not(#_)')!==false&&strpos($ucss,'.mk-acts:not(#_){display:flex;')!==false);

$launch=(string)file_get_contents($root.'/bin/launch-prepare.php');
brand_assert('every bottle opens at 500 units (owner, 2026-10-17: "500 bottles of each"); no smaller launch target can come back',strpos($launch,'$stockTargets = [];')!==false&&strpos($launch,"=> 100")===false&&strpos($launch,"'launch.stock.all500.'")!==false&&strpos((string)file_get_contents($root.'/tools/dev_seed_lineup.php'),'fn(string $sku): int => 500;')!==false);
brand_assert('a database outage shows a plain 503 page, never the shop as if every bottle were coming soon',strpos($header,"http_response_code(503)")!==false&&strpos($header,'Back in a moment.')!==false);


/* people across the site (owner, 2026-12-04): the product timeline, Learn, FAQ and the blog carry a people photo; the
   photos are generated, so none is captioned, named or placed beside reviews as if it were a customer */
$pp=fn(string $f):string=>(string)file_get_contents($root.'/'.$f);
brand_assert('people photos sit on the product timeline, Learn, FAQ and the blog',strpos($pp('m/product.php'),"people_photo_html('home-hero'")!==false&&strpos($pp('m/learn.php'),"people_photo_html('story'")!==false&&strpos($pp('m/faq.php'),"people_photo_html('contact'")!==false&&strpos($pp('m/blog.php'),"people_photo_html('story-hero'")!==false);
brand_assert('no people photo is placed on the reviews page, where it would read as a customer',strpos($pp('m/reviews.php'),'people_photo')===false);

/* the Seed match, round two (2026-12-04): what Seed's DS-01 page does that ours did not */
$pg=require $root.'/database/seed/product_pages.php';
$cf=$pg['UPW-CELLIFEIQ-60']??[];
brand_assert('CellifeIQ answers "When will I feel something?" first, from its studies, and the timeline gives their time points',($cf['feel'][0]??'')==='When will I feel something?'&&strpos((string)($cf['feel'][1]??''),'within eight days')!==false&&strpos((string)($cf['timeline'][1]['p']??''),'31% within eight days')!==false&&strpos($pp('m/product.php'),'array_unshift($__qs')!==false);
brand_assert('the studies section has an anchor and the buy box links to it under Benefits',strpos($pp('m/inc/facts.php'),'class="pd-research" id="research"')!==false&&strpos($pp('m/product.php'),'<a href="#research">See the <?= $__nStudies ?> published stud')!==false);
brand_assert('a bottle that lasts fewer than 30 days opens on a 30-day supply, and every option shows its price a day',strpos($pp('m/product.php'),'(int)ceil(30 / max(1, $__days))')!==false&&strpos($pp('m/product.php'),'class="rday"')!==false);
brand_assert('the 28-row ingredient list sits behind "View all ingredients"; the flyer is a gallery picture, not a full-width block',strpos($pp('m/product.php'),'class="pd-guide pd-guide-fold"><summary>View <?= $__nIng === $__nAll')!==false&&strpos($pp('m/product.php'),'mk-infosheet')===false&&strpos($pp('m/product.php'),"product_lineup_art(product_lineup_entry(\$p), 'info')")!==false);
/* the outcome page (approved 2026-12-08): Fig. 1 under the antioxidant chain, its fifth outcome section, and Fig. 2 (renewal) under its stem cell section */
$cfFigs=array_values(array_filter(array_map(static fn($d)=>is_array($d)?(string)($d['diagram']??''):'',(array)($cf['does']??[])),'strlen'));
brand_assert('Fig. 1, the antioxidant relay, is drawn on the Science page and under the CellifeIQ antioxidant chain, and Fig. 2 under its stem cell section',strpos($pp('m/standard.php'),'relay_figure_html($studyHref)')!==false&&$cfFigs===['renewal','relay']&&strpos($pp('m/inc/relay_figure.php'),'Fig. 1.')!==false&&strpos($pp('m/inc/renewal_figure.php'),'Fig. 2.')!==false);
/* the product page states its offers next to the price (gap plan, pdp_first_screen); the home page never sets that switch,
   so its welcome pill and trust strip stay as they are */
brand_assert('the home page never sets PDP_OFFERS_INLINE; only the product page does',strpos($home,'PDP_OFFERS_INLINE')===false&&strpos($pp('m/shop.php'),'PDP_OFFERS_INLINE')===false&&strpos($pp('m/product.php'),'$PDP_OFFERS_INLINE = true;')!==false);
require_once $root.'/m/inc/facts.php';
brand_assert('"View all N ingredients" counts every name printed on the label: CellifeIQ prints 31 names in 28 guide entries, so it says "the ingredients"; a bottle whose guide shows every name keeps "all N"',product_label_ingredient_count('UPW-CELLIFEIQ-60')===31&&count(product_ingredient_guide('UPW-CELLIFEIQ-60'))===28&&product_label_ingredient_count('UPW-PRIMEMAX-60')===count(product_ingredient_guide('UPW-PRIMEMAX-60'))&&strpos($pp('m/product.php'),'$__nAll = product_label_ingredient_count($__sku)')!==false);
brand_assert("a product page's studies end with a link to every study for that bottle on the Science page",strpos(research_html('UPW-CELLIFEIQ-60','CellifeIQ'),'href="/m/standard.php#studies-cellifeiq"')!==false&&strpos($pp('m/standard.php'),"id=\"studies-<?= esc(\$b['slug']) ?>\"")!==false);
echo $failures===0?"\nBRAND V3 TESTS PASS\n":"\n{$failures} BRAND V3 TEST FAILURE(S)\n";
exit($failures===0?0:1);
