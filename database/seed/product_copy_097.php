<?php
declare(strict_types=1);

/*
 * The product descriptions of the outcome pages (the nine pages the owner approved on 2026-12-08, "all approved -
 * proceed"), frozen with migration 20261208_097. Each bottle's builder adds its own entry, one bottle at a time:
 *   'text' => [SKU => the full new description]: the pitch first, "## What it supports" bullets, "## How the formula
 *             works" with "- **Title:** text" cards, then core ingredients, why, the label's directions word for word,
 *             "## Warnings" with the label caution word for word and the label's own closing line, and the FDA sentence
 *             (the format product_copy_parts() in m/inc/facts.php reads).
 *   'was'  => [SKU => [sha256, ...]]: every digest that bottle's text may hold now (trimmed, LF line ends): 064's text
 *             and every digest 064 accepted for it (database/seed/product_copy_064.php 'was'), and, for a bottle the
 *             live fixes changed, 095's text and every digest 095 accepted (database/seed/product_copy_095.php). Never
 *             the new text's own digest, so a second run finds nothing to change.
 * An empty seed changes nothing. The migration runs once, when all nine texts are in; until then it is not applied
 * anywhere. tests/product_copy_097_integration_test.php checks each entry against the digests above.
 */

$text = [];

return [
    'text' => $text,
    'was' => [],
];
