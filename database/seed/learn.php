<?php
declare(strict_types=1);
/* The Learn articles: one array per file in database/seed/learn/, merged here, keyed by URL slug.
   Ingredient articles point at a key in database/seed/ingredients.php; goal guides at a goal in product_lineup(). */
$all = [];
foreach (['ingredients-a', 'ingredients-b', 'ingredients-c', 'goals'] as $part) {
    $f = __DIR__.'/learn/'.$part.'.php';
    if (is_file($f)) $all += (array)require $f;
}
return $all;
