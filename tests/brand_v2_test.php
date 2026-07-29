<?php
declare(strict_types=1);

$root=dirname(__DIR__);
$home=(string)file_get_contents($root.'/m/index.php');
$header=(string)file_get_contents($root.'/m/inc/header.php');
$footer=(string)file_get_contents($root.'/m/inc/footer.php');
$bundles=(string)file_get_contents($root.'/m/bundles.php');
$product=(string)file_get_contents($root.'/m/product.php');
$css=(string)file_get_contents($root.'/m/inc/storefront-v2.css');
$lib=(string)file_get_contents($root.'/m/inc/lib.php');

$failures=0;
function brand_assert(string $name,bool $condition):void{
  global $failures;
  echo($condition?'PASS':'FAIL')." — {$name}\n";
  if(!$condition)$failures++;
}

brand_assert('homepage leads with the approved concrete outcome',strpos($home,'Build better habits.')!==false&&strpos($home,'Track real progress.')!==false);
brand_assert('homepage makes the free challenge and no-purchase route explicit',strpos($home,'0</b> required purchases')!==false&&strpos($home,'/m/challenge-preview.php')!==false);
brand_assert('homepage leads with photorealistic accountability media',strpos($home,'challenge-accountability-hero.webp')!==false);
brand_assert('primary navigation is goal and outcome led',strpos($header,'30-Day Reset')!==false&&strpos($header,'Shop by Goal')!==false);
brand_assert('future product lines no longer dilute primary navigation',strpos($header,'>Skincare<')===false&&strpos($header,'>SHYSH<')===false);
brand_assert('footer supports challenge, goals, results, and account journeys',strpos($footer,'30-Day Weight &amp; Habit Reset')!==false&&strpos($footer,'Shop by goal')!==false&&strpos($footer,'Results leaderboard')!==false);
brand_assert('bundle presentation does not invent savings or require purchase',stripos($bundles,'save up to')===false&&strpos($bundles,'Challenge first. Products optional.')!==false);
brand_assert('product page explains selection, label, verification, and post-purchase terms',strpos($product,'What am I choosing?')!==false&&strpos($product,'How do I use it?')!==false&&strpos($product,'What should I verify?')!==false&&strpos($product,'What happens after purchase?')!==false);
brand_assert('brand stylesheet contains desktop and mobile systems',strpos($css,'.v2-hero-grid')!==false&&strpos($css,'@media(max-width:720px)')!==false);
brand_assert('catalog and transactional gates remain intact',strpos($lib,'PUBLIC_PRODUCT_IDS')!==false&&strpos($lib,'STOREFRONT_ENABLED')!==false&&strpos($lib,'CHECKOUT_ENABLED')!==false);
brand_assert('no competitor brand or fabricated proof leaked into public templates',stripos($home.$header.$footer.$bundles.$product,'Zooki')===false&&strpos($home,'300,000')===false&&strpos($home,'31,696')===false);

echo $failures===0?"\nBRAND V2 TESTS PASS\n":"\n{$failures} BRAND V2 TEST FAILURE(S)\n";
exit($failures===0?0:1);
