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
  && strpos($home,'class="v3-challenge"')!==false
  && strpos($home,'id="bestsellers"')<strpos($home,'class="v3-challenge"');

brand_assert('homepage leads with the full supplement collection',strpos($home,'The Upward supplement collection')!==false&&strpos($home,'Daily wellness,')!==false&&strpos($home,'made easier')!==false);
brand_assert('homepage sells product discovery before the challenge',$productsBeforeChallenge);
brand_assert('homepage presents multiple goals instead of a weight-loss-only identity',strpos($home,'Daily foundations')!==false&&strpos($home,'Energy &amp; hydration')!==false&&strpos($home,'Focus')!==false&&strpos($home,'Joints &amp; mobility')!==false&&strpos($home,'Weight &amp; habits')!==false);
brand_assert('homepage presents multiple supplement formats',strpos($home,'>Capsules<')!==false&&strpos($home,'>Gummies<')!==false&&strpos($home,'>Powders<')!==false&&strpos($home,'Targeted bundles')!==false);
brand_assert('six real Upward product routines are merchandised',strpos($lib,'Upward Master Bundle')!==false&&strpos($lib,'Reset & Recharge Bundle')!==false&&strpos($lib,'Focus Bundle')!==false&&strpos($lib,'30-Day Reset Bundle')!==false&&strpos($lib,'Joint Bundle')!==false&&strpos($lib,'Hydrate Bundle')!==false);
brand_assert('stable public product photography is mapped for the merchandise set',substr_count($lib,"'/m/assets/catalog/")>=6&&strpos($home,'/m/assets/catalog/master-bundle.png')!==false);
brand_assert('live approved products receive direct add-to-bag actions',strpos($home,'/m/add.php?id=')!==false&&strpos($home,'Add to bag')!==false&&strpos($home,'$available')!==false);
brand_assert('non-live products remain honest previews',strpos($home,'Product preview')!==false&&strpos($home,'Check availability')!==false);
brand_assert('primary navigation is product first',strpos($header,'Shop All')!==false&&strpos($header,'Bestsellers')!==false&&strpos($header,'Shop by Goal')!==false&&strpos($header,'Bundles')!==false&&strpos($header,'Challenge')!==false);
brand_assert('future product lines no longer dilute primary navigation',strpos($header,'>Skincare<')===false&&strpos($header,'>SHYSH<')===false);
brand_assert('footer leads with shopping and treats challenge as a program',strpos($footer,'Shop the product range')!==false&&strpos($footer,'Targeted bundles')!==false&&strpos($footer,'Programs &amp; brand')!==false);
brand_assert('bundle page leads with supplement products',strpos($bundles,'Targeted supplement bundles.')!==false&&strpos($bundles,'The challenge supports the routine.')!==false&&strpos($bundles,'Challenge first. Products optional.')===false);
brand_assert('challenge is explicitly an optional supporting program',strpos($home,'one optional program inside the larger supplement brand')!==false&&strpos($home,'without purchasing a product')!==false);
brand_assert('product page explains selection, label, verification, and post-purchase terms',strpos($product,'What am I choosing?')!==false&&strpos($product,'How do I use it?')!==false&&strpos($product,'What should I verify?')!==false&&strpos($product,'What happens after purchase?')!==false);
brand_assert('V3 stylesheet contains desktop, mobile, and reduced-motion systems',strpos($css,'.v3-hero-grid')!==false&&strpos($css,'.v3-product-grid')!==false&&strpos($css,'@media(max-width:720px)')!==false&&strpos($css,'prefers-reduced-motion')!==false);
brand_assert('catalog and transactional gates remain intact',strpos($lib,'PUBLIC_PRODUCT_IDS')!==false&&strpos($lib,'STOREFRONT_ENABLED')!==false&&strpos($lib,'CHECKOUT_ENABLED')!==false&&strpos($lib,'catalog_product_allowed')!==false);
brand_assert('no competitor brand or fabricated proof leaked into public templates',stripos($home.$header.$footer.$bundles.$product,'Zooki')===false&&strpos($home,'300,000')===false&&strpos($home,'31,696')===false);

echo $failures===0?"\nBRAND V3 TESTS PASS\n":"\n{$failures} BRAND V3 TEST FAILURE(S)\n";
exit($failures===0?0:1);
