<?php
declare(strict_types=1);
/* Writes the label transcriptions (database/seed/supplement_facts.php) and the lineup slugs and colours as JSON,
   for the image renderer in tools/render_facts_images.py.      php tools/export_facts_json.php > facts.json */
$root = dirname(__DIR__);
require_once $root.'/m/inc/lib.php';
$facts = require $root.'/database/seed/supplement_facts.php';
$slugs = [];
foreach (product_lineup() as $e) $slugs[$e['sku']] = ['slug' => $e['slug'], 'color' => $e['color']];
echo json_encode(['facts' => $facts, 'slugs' => $slugs], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
