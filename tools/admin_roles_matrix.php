<?php
declare(strict_types=1);
/* Prints which admin pages each role can open, as a Markdown table: php tools/admin_roles_matrix.php > docs/ADMIN-ROLES-table.md */
putenv('APP_ENV=test');
$root = dirname(__DIR__);
require $root.'/m/admin/inc.php';
$roles = ['admin', 'finance', 'fulfilment', 'marketing', 'support', 'stockist', 'viewer'];
$labels = [];
foreach (admin_modules() as $m) foreach (($m['items'] ?? []) as $it) $labels[basename((string)$it['href'])] = [$it['section'] ?? '', $it['label'] ?? ''];
$skip = ['inc.php', 'logout.php', 'index.php', 'activate.php', 'id-card.php', 'view-as.php', 'manual-proof.php'];
$rows = [];
foreach (glob($root.'/m/admin/*.php') as $f) {
    $b = basename($f);
    if (in_array($b, $skip, true)) continue;
    $rows[$b] = $labels[$b] ?? ['', ucfirst(str_replace(['-', '.php'], [' ', ''], $b))];
}
uasort($rows, static fn($a, $b) => [$a[0], $a[1]] <=> [$b[0], $b[1]]);
echo '| Page | '.implode(' | ', $roles)." |\n|---|".str_repeat('---|', count($roles))."\n";
foreach ($rows as $b => [$sec, $label]) {
    $cells = [];
    foreach ($roles as $r) $cells[] = admin_operator_route_allowed($b, $r) ? 'yes' : '';
    echo '| '.($label ?: $b)." (`$b`) | ".implode(' | ', $cells)." |\n";
}
