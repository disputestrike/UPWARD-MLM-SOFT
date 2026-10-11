<?php
function packs_on_sale(): bool {
  static $onSale = null;
  if ($onSale !== null) return $onSale;
  $onSale = false;
  foreach (products(" where price>0 and status<>'0' and is_pack=1 ") as $product) {
    if (function_exists('catalog_product_row_available') && !catalog_product_row_available($product)) continue;
    $onSale = true;
    break;
  }
  return $onSale;
}
