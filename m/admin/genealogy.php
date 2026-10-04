<?php
declare(strict_types=1);
/* Admin genealogy viewer: the binary placement tree and the sponsor tree, from any Brand
   Partner, with drill-down, search, left/right team counts and per-node volume from
   m_volume_events. Read-only. */
require_once __DIR__.'/inc.php';
admin_guard();
require_once __DIR__.'/../inc/members.php';
members_page_guard();

$db = db();
if (!$db) { http_response_code(503); exit('Database unavailable.'); }
$scope = members_current_scope();
$view = (string)($_GET['view'] ?? 'binary') === 'sponsor' ? 'sponsor' : 'binary';
$levels = max(2, min(5, (int)($_GET['levels'] ?? 4)));
$days = in_array((int)($_GET['days'] ?? 28), [7, 28, 84], true) ? (int)$_GET['days'] : 28;
$q = trim((string)($_GET['q'] ?? ''));
$rootId = strtoupper(trim((string)($_GET['root'] ?? '')));
$found = $q !== '' ? array_values(array_filter(member_find($db, $q, 25), static fn($m) => member_visible($m, $scope))) : [];
if ($q !== '') $rootId = count($found) === 1 ? (string)$found[0]['member_id'] : '';
$roots = $rootId === '' && $q === '' ? array_values(array_filter(member_roots($db, 25), static fn($m) => !$scope || member_visible(member_get($db, (string)$m['member_id']) ?? [], $scope))) : [];
if ($rootId === '' && $q === '' && count($roots) === 1) $rootId = (string)$roots[0]['member_id'];
$root = $rootId !== '' ? member_get($db, $rootId) : null;
if ($root && !member_visible($root, $scope)) $root = null;

$link = static function (array $over) use ($view, $levels, $days): string {
    return '/m/admin/genealogy.php?'.http_build_query($over + ['view' => $view, 'levels' => $levels, 'days' => $days]);
};
$nodeHtml = static function (array $node, array $stat, bool $isRoot) use ($scope, $link, $view, $days): string {
    $visible = member_visible($node, $scope);
    $id = (string)$node['member_id'];
    $classes = 'mnode'.($isRoot ? ' root' : '').((string)($node['status'] ?? '') !== 'active' ? ' off' : '');
    if (!$visible) return '<div class="'.$classes.'"><b>'.esc($id).'</b><span class="adm-muted">Outside your countries</span></div>';
    $html = '<div class="'.$classes.'">';
    $html .= '<b>'.esc((string)($node['display_name'] ?? '') ?: $id).'</b>';
    $html .= '<a href="'.esc($link(['root' => $id])).'">'.esc($id).'</a> · <a href="/m/admin/member.php?id='.rawurlencode($id).'">open</a><br>';
    $html .= esc(member_rank_name((int)($node['current_rank'] ?? 0))).((string)($node['country_code'] ?? '') !== '' ? ' · '.esc((string)$node['country_code']) : '');
    if ((string)($node['status'] ?? '') !== 'active') $html .= ' · '.esc((string)($node['status'] ?? 'unknown'));
    $html .= '<div class="ms">';
    $html .= '<span>Left team</span><span>'.number_format($stat['left_count']).'</span>';
    $html .= '<span>Right team</span><span>'.number_format($stat['right_count']).'</span>';
    $html .= '<span>Own PV</span><span>'.number_format($stat['personal_pv'], 1).'</span>';
    $html .= '<span>Left PV</span><span>'.number_format($stat['left_pv'], 1).'</span>';
    $html .= '<span>Right PV</span><span>'.number_format($stat['right_pv'], 1).'</span>';
    $html .= '<span>Enrolled</span><span>'.number_format($stat['sponsored']).'</span>';
    $html .= '</div></div>';
    return $html;
};

$tree = null; $stats = []; $sponsored = []; $upline = []; $depthCounts = [];
if ($root) {
    $upline = member_upline($db, $view, (string)$root['member_id'], 12);
    $depthCounts = member_depth_counts($db, $view, (string)$root['member_id'], 30);
    if ($view === 'binary') {
        $tree = member_binary_tree($db, (string)$root['member_id'], $levels);
        $stats = member_node_stats($db, member_tree_ids($tree), $days);
    } else {
        $sponsored = member_sponsored($db, (string)$root['member_id'], 500);
        $stats = member_node_stats($db, array_merge([(string)$root['member_id']], array_column($sponsored, 'member_id')), $days);
    }
}
$emptyStat = ['left_count' => 0, 'right_count' => 0, 'sponsored' => 0, 'team' => 0, 'personal_pv' => 0.0, 'left_pv' => 0.0, 'right_pv' => 0.0];
/* Children were loaded for every level above the last one; only there can an empty leg be
   shown as an open slot. */
$renderBinary = static function (?array $node, int $depth, string $parentId, string $leg) use (&$renderBinary, $nodeHtml, $stats, $levels, $emptyStat): string {
    if ($node === null) {
        return '<div class="mnode open">Open '.($leg === 'L' ? 'left' : 'right').' slot<br>under '.esc($parentId).'</div>';
    }
    $html = '<table><tr><td colspan="2">'.$nodeHtml($node, $stats[(string)$node['member_id']] ?? $emptyStat, $depth === 0).'</td></tr>';
    if ($depth < $levels - 1) {
        $html .= '<tr><td>'.$renderBinary($node['children']['L'], $depth + 1, (string)$node['member_id'], 'L').'</td><td>'.$renderBinary($node['children']['R'], $depth + 1, (string)$node['member_id'], 'R').'</td></tr>';
    }
    return $html.'</table>';
};

admin_head('Genealogy', 'genealogy');
echo members_admin_styles();
admin_pagehead('Genealogy', 'Binary placement and sponsor trees. Click a member ID to drill down; volume is the last '.$days.' days from recorded volume events.');
?>
<div class="adm-filters">
  <a class="<?= $view === 'binary' ? 'on' : '' ?>" href="<?= esc('/m/admin/genealogy.php?'.http_build_query(['view' => 'binary', 'root' => $root['member_id'] ?? '', 'levels' => $levels, 'days' => $days])) ?>">Binary tree</a>
  <a class="<?= $view === 'sponsor' ? 'on' : '' ?>" href="<?= esc('/m/admin/genealogy.php?'.http_build_query(['view' => 'sponsor', 'root' => $root['member_id'] ?? '', 'levels' => $levels, 'days' => $days])) ?>">Sponsor tree</a>
</div>
<form method="get" class="mf" action="/m/admin/genealogy.php">
  <input type="hidden" name="view" value="<?= esc($view) ?>">
  <label>Find a Brand Partner<input name="q" value="" placeholder="ID, name, email or phone"></label>
  <?php if ($view === 'binary'): ?><label>Levels shown<select name="levels"><?php foreach ([2, 3, 4, 5] as $n): ?><option<?= $levels === $n ? ' selected' : '' ?>><?= $n ?></option><?php endforeach; ?></select></label><?php endif; ?>
  <label>Volume window<select name="days"><?php foreach ([7 => 'Last 7 days', 28 => 'Last 28 days', 84 => 'Last 12 weeks'] as $n => $label): ?><option value="<?= $n ?>"<?= $days === $n ? ' selected' : '' ?>><?= esc($label) ?></option><?php endforeach; ?></select></label>
  <?php if ($root): ?><input type="hidden" name="root" value="<?= esc((string)$root['member_id']) ?>"><?php endif; ?>
  <div><button class="btn btn-teal" type="submit">Show</button></div>
</form>

<?php if ($q !== '' && !$root): ?>
<div class="adm-panel"><h2 class="adm-panel-h">Matches for “<?= esc($q) ?>”</h2>
  <?php if (!$found): ?><p class="adm-empty">No Brand Partner matches that search.</p><?php else: ?>
  <table class="adm-table"><tr><th>Member</th><th>Name</th><th>Country</th><th>Status</th></tr>
  <?php foreach ($found as $row): ?><tr><td><a class="adm-link" href="<?= esc($link(['root' => $row['member_id']])) ?>"><?= esc($row['member_id']) ?></a></td><td><?= esc($row['display_name']) ?></td><td><?= esc($row['country_code'] ?: '—') ?></td><td><?= a_pill($row['status']) ?></td></tr><?php endforeach; ?>
  </table><?php endif; ?>
</div>
<?php elseif (!$root): ?>
<div class="adm-panel"><h2 class="adm-panel-h">Start from</h2>
  <?php if ($rootId !== ''): ?><p class="auth-alert">That Brand Partner was not found or is outside your countries.</p><?php endif; ?>
  <?php if (!$roots): ?><p class="adm-empty">Search for a Brand Partner above to open their tree.</p><?php else: ?>
  <p class="adm-muted" style="margin-bottom:.6rem">Brand Partners at the top of the sponsor tree:</p>
  <table class="adm-table"><tr><th>Member</th><th>Name</th><th>Status</th></tr>
  <?php foreach ($roots as $row): ?><tr><td><a class="adm-link" href="<?= esc($link(['root' => $row['member_id']])) ?>"><?= esc($row['member_id']) ?></a></td><td><?= esc($row['display_name']) ?></td><td><?= a_pill($row['status']) ?></td></tr><?php endforeach; ?>
  </table><?php endif; ?>
</div>
<?php else: ?>
<div class="adm-panel">
  <div class="adm-panel-bar"><h2 class="adm-panel-h"><?= $view === 'binary' ? 'Binary tree' : 'Sponsor tree' ?> from <?= esc($root['display_name'] ?: $root['member_id']) ?> (<?= esc($root['member_id']) ?>)</h2>
    <?php if ($upline): ?><a class="btn btn-out" href="<?= esc($link(['root' => $upline[0]['member_id']])) ?>">&uarr; Up one level (<?= esc($upline[0]['member_id']) ?>)</a><?php endif; ?></div>
  <p class="adm-muted">Upline: <?= $upline ? implode(' → ', array_map(static fn($u) => '<a class="adm-link" href="'.esc($link(['root' => $u['member_id']])).'">'.esc($u['member_id']).'</a>', array_reverse($upline))).' → ' : '' ?><b><?= esc($root['member_id']) ?></b></p>
  <p class="adm-muted">Team by level: <?= $depthCounts ? esc(implode(' · ', array_map(static fn($d, $n) => 'L'.$d.' '.number_format($n), array_keys($depthCounts), $depthCounts))) : 'no one below yet' ?></p>
</div>
<?php if ($view === 'binary'): ?>
  <div class="adm-panel mtree"><?= $renderBinary($tree, 0, '', '') ?></div>
  <p class="adm-note">Open slots shown are directly under the members on screen. Automatic placement fills the outermost open slot of a leg.</p>
<?php else: ?>
  <div class="adm-cols">
    <div><?= $nodeHtml($root, $stats[(string)$root['member_id']], true) ?></div>
  </div>
  <div class="adm-panel"><h2 class="adm-panel-h">Personally enrolled (<?= count($sponsored) ?>)</h2>
    <table class="adm-table"><tr><th>Member</th><th>Rank</th><th>Country</th><th>Joined</th><th>Left / right team</th><th>Own PV</th><th>Left / right PV</th><th>Enrolled</th><th>Status</th></tr>
    <?php if (!$sponsored): ?><tr><td colspan="9" class="adm-empty">No one enrolled by this Brand Partner.</td></tr><?php endif; ?>
    <?php foreach ($sponsored as $row): $s = $stats[(string)$row['member_id']]; $vis = member_visible($row, $scope); ?>
      <tr><td><a class="adm-link" href="<?= esc($link(['root' => $row['member_id']])) ?>"><?= esc($row['member_id']) ?></a><?php if ($vis): ?><br><span class="adm-muted"><?= esc($row['display_name']) ?></span><?php endif; ?></td>
      <?php if ($vis): ?><td><?= esc(member_rank_name((int)$row['current_rank'])) ?></td><td><?= esc($row['country_code'] ?: '—') ?></td><td><?= esc(members_date($row['joined_at'])) ?></td>
        <td><?= number_format($s['left_count']) ?> / <?= number_format($s['right_count']) ?></td><td><?= number_format($s['personal_pv'], 1) ?></td><td><?= number_format($s['left_pv'], 1) ?> / <?= number_format($s['right_pv'], 1) ?></td><td><?= number_format($s['sponsored']) ?></td><td><?= a_pill($row['status']) ?></td>
      <?php else: ?><td colspan="8" class="adm-muted">Outside your countries</td><?php endif; ?></tr>
    <?php endforeach; ?></table>
  </div>
<?php endif; ?>
<?php endif; ?>
<?php admin_foot();
