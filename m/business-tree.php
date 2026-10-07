<?php
declare(strict_types=1);
/* Team tree: the placement (binary) tree a few levels at a time with drill-down, and the
   enrollment (sponsor) tree. Only the partner's own team can be opened; any other member
   ID is refused before anything about it is read. */
$PTITLE = 'Team tree';
require_once __DIR__.'/inc/person_auth.php';
business_require_login();
$person = business_current_person();
$db = db();
$memberId = (string)$person['legacy_distributor_id'];
$view = (string)($_GET['view'] ?? 'binary') === 'sponsor' ? 'sponsor' : 'binary';
$root = trim((string)($_GET['root'] ?? ''));
$levels = (int)($_GET['levels'] ?? 3) === 4 ? 4 : 3;
$q = trim((string)($_GET['q'] ?? ''));
$results = $q !== '' ? backoffice_org_search($db, $memberId, $q, 20) : [];
$error = '';
$binary = null;
$sponsor = null;
if ($view === 'binary') {
    $binary = backoffice_binary_view($db, $memberId, $root, $levels);
    if (!$binary) { $error = 'That member is not in your team.'; $binary = backoffice_binary_view($db, $memberId, '', $levels); }
} else {
    $sponsor = backoffice_sponsor_view($db, $memberId, $root);
    if (!$sponsor) { $error = 'That member is not in your team.'; $sponsor = backoffice_sponsor_view($db, $memberId, ''); }
}
$label = static fn(string $id, string $name): string => $name !== '' ? $name : $id;
$crumbs = static function (array $path, string $current, string $view) use ($memberId): string {
    if (!$path) return '';
    $html = '<p class="bo-muted bo-small">';
    foreach ($path as $step) {
        $id = (string)$step['member_id'];
        $html .= '<a href="/m/business-tree.php?view='.esc($view).'&amp;root='.esc(rawurlencode($id)).'">'.esc(hash_equals($memberId, $id) ? 'You' : ((string)$step['display_name'] !== '' ? (string)$step['display_name'] : $id)).'</a> &rsaquo; ';
    }
    return $html.esc($current).'</p>';
};
$ACTIVE = 'business';
require_once __DIR__.'/inc/header.php';
echo backoffice_styles();
?>
<main class="bo"><div class="wrap">
  <?= backoffice_top('Team tree', 'Your placement tree and the people you enrolled. Tap a Brand Partner to see their part of your team.') ?>
  <?= backoffice_nav('tree', $person) ?>
  <?php if ($error): ?><div class="bo-err" role="alert"><?= esc($error) ?></div><?php endif; ?>

  <div class="bo-card bo-noprint">
    <div class="bo-btns" style="margin-bottom:10px">
      <a class="btn <?= $view === 'binary' ? 'btn-teal' : 'btn-out' ?> bo-sm" href="/m/business-tree.php?view=binary">Placement tree</a>
      <a class="btn <?= $view === 'sponsor' ? 'btn-teal' : 'btn-out' ?> bo-sm" href="/m/business-tree.php?view=sponsor">Enrollment tree</a>
      <?php if ($view === 'binary'): ?><a class="btn btn-out bo-sm" href="/m/business-tree.php?view=binary&amp;root=<?= esc(rawurlencode((string)$binary['root'])) ?>&amp;levels=<?= $levels === 3 ? 4 : 3 ?>"><?= $levels === 3 ? 'Show 4 levels' : 'Show 3 levels' ?></a><?php endif; ?>
    </div>
    <form method="get" class="bo-filters" action="/m/business-tree.php"><input type="hidden" name="view" value="<?= esc($view) ?>">
      <div><label for="tree-q">Find in your team (member ID or name)</label><input id="tree-q" name="q" value="<?= esc($q) ?>" maxlength="110"></div>
      <div><button class="btn btn-out bo-sm" type="submit">Search</button></div>
    </form>
    <?php if ($q !== ''): ?>
      <?php if (!$results): ?><p class="bo-empty">Nobody in your team matches &ldquo;<?= esc($q) ?>&rdquo;.</p>
      <?php else: ?><table class="bo-table"><thead><tr><th>Brand Partner</th><th>Rank</th><th>Leg</th><th></th></tr></thead><tbody>
        <?php foreach ($results as $row): ?><tr><td data-label="Brand Partner"><?= esc($label((string)$row['member_id'], (string)$row['display_name'])) ?><br><small><?= esc((string)$row['member_id']) ?></small></td>
          <td data-label="Rank"><?= esc(backoffice_rank_name((int)$row['current_rank'])) ?></td><td data-label="Leg"><?= esc((string)$row['leg'] === 'L' ? 'Left' : ((string)$row['leg'] === 'R' ? 'Right' : '—')) ?></td>
          <td data-label=""><a href="/m/business-tree.php?view=binary&amp;root=<?= esc(rawurlencode((string)$row['member_id'])) ?>">Placement</a> &middot; <a href="/m/business-tree.php?view=sponsor&amp;root=<?= esc(rawurlencode((string)$row['member_id'])) ?>">Enrollment</a></td></tr><?php endforeach; ?>
      </tbody></table><?php endif; ?>
    <?php endif; ?>
  </div>

  <?php if ($view === 'binary' && $binary): ?>
    <section class="bo-card" aria-labelledby="bin-h"><h2 id="bin-h">Placement tree</h2>
      <?= $crumbs($binary['path'], hash_equals($memberId, (string)$binary['root']) ? 'You' : (string)$binary['root'], 'binary') ?>
      <div class="bo-tree">
        <?php foreach ($binary['rows'] as $depth => $nodes): ?>
          <div class="bo-level" style="grid-template-columns:repeat(<?= count($nodes) ?>,minmax(0,1fr))">
            <?php foreach ($nodes as $node):
              if (!empty($node['empty'])):
                if ((string)$node['parent'] !== ''): ?>
                  <a class="bo-node empty" href="/m/business-enroll.php?slot=<?= esc(rawurlencode((string)$node['parent'].':'.(string)$node['leg'])) ?>"><b>Open</b><span><?= (string)$node['leg'] === 'L' ? 'Left' : 'Right' ?> &middot; enroll</span></a>
                <?php else: ?><div class="bo-node empty" aria-hidden="true">&nbsp;</div><?php endif;
              else:
                $id = (string)$node['member_id']; $st = $binary['stats'][$id] ?? null; ?>
                <a class="bo-node<?= $depth === 0 ? ' root' : '' ?>" href="/m/business-tree.php?view=binary&amp;root=<?= esc(rawurlencode($id)) ?>&amp;levels=<?= $levels ?>" title="<?= esc($label($id, (string)$node['display_name'])) ?>">
                  <b><?= esc(hash_equals($memberId, $id) ? 'You' : $label($id, (string)$node['display_name'])) ?></b>
                  <span><?= esc($id) ?></span>
                  <span><?= esc(backoffice_rank_name((int)$node['current_rank'])) ?><?= (string)$node['status'] !== 'active' ? ' &middot; '.esc(backoffice_status_label((string)$node['status'])) : '' ?></span>
                  <?php if ($st): ?><span>L <?= (int)$st['left_count'] ?> &middot; R <?= (int)$st['right_count'] ?></span><span><?= esc(number_format((float)$st['left_pv'], 0)) ?> / <?= esc(number_format((float)$st['right_pv'], 0)) ?> PV</span><?php endif; ?>
                </a>
              <?php endif; endforeach; ?>
          </div>
        <?php endforeach; ?>
      </div>
      <p class="bo-muted bo-small" style="margin-top:10px">Each box shows team size on the left and right and placed volume over the last 28 days. Open positions link to enrollment.</p>
    </section>
  <?php elseif ($view === 'sponsor' && $sponsor): $rootId = (string)$sponsor['root']['member_id']; $rootStats = $sponsor['stats'][$rootId] ?? null; ?>
    <section class="bo-card" aria-labelledby="spo-h"><h2 id="spo-h">Enrollment tree</h2>
      <?= $crumbs($sponsor['path'], hash_equals($memberId, $rootId) ? 'You' : $rootId, 'sponsor') ?>
      <div class="bo-kv"><span><?= esc(hash_equals($memberId, $rootId) ? 'You' : $label($rootId, (string)$sponsor['root']['display_name'])) ?></span><b><?= esc(backoffice_rank_name((int)$sponsor['root']['current_rank'])) ?></b></div>
      <?php if ($rootStats): ?><div class="bo-kv"><span>Personally enrolled / whole enrollment team</span><b><?= (int)$rootStats['sponsored'] ?> / <?= (int)$rootStats['team'] ?></b></div><?php endif; ?>
      <?php if (!$sponsor['children']): ?><p class="bo-empty"><?= hash_equals($memberId, $rootId) ? 'You have not enrolled anyone yet.' : 'This Brand Partner has not enrolled anyone yet.' ?></p>
      <?php else: ?>
        <table class="bo-table"><thead><tr><th>Brand Partner</th><th>Rank</th><th>Joined</th><th>Activity</th><th class="bo-r">Team</th></tr></thead><tbody>
        <?php foreach ($sponsor['children'] as $child): $cid = (string)$child['member_id']; $cs = $sponsor['stats'][$cid] ?? null; $ca = $child['activity']; ?>
          <tr><td data-label="Brand Partner"><a href="/m/business-tree.php?view=sponsor&amp;root=<?= esc(rawurlencode($cid)) ?>"><?= esc($label($cid, (string)$child['display_name'])) ?></a><br><small><?= esc($cid) ?></small></td>
            <td data-label="Rank"><?= esc(backoffice_rank_name((int)$child['current_rank'])) ?></td><td data-label="Joined"><?= esc(backoffice_date((string)$child['joined_at'])) ?></td>
            <td data-label="Activity"><?php if ($ca === null): ?>&mdash;<?php else: ?><span class="bo-pill <?= !empty($ca['active']) ? 'ok' : 'bad' ?>"><?= !empty($ca['active']) ? 'Active' : 'Not active' ?></span><?php endif; ?></td>
            <td data-label="Team" class="bo-r"><?= (int)($cs['team'] ?? 0) ?></td></tr>
        <?php endforeach; ?>
        </tbody></table>
      <?php endif; ?>
    </section>
  <?php endif; ?>
</div></main>
<?php require_once __DIR__.'/inc/footer.php'; ?>
