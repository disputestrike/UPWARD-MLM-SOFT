<?php
declare(strict_types=1);
/* Team list: left/right team size and volume, everyone in the placement team with filters
   and pages, and the personally enrolled Brand Partners with their activity. */
$PTITLE = 'Team list';
require_once __DIR__.'/inc/person_auth.php';
business_require_login();
$person = business_current_person();
$db = db();
$memberId = (string)$person['legacy_distributor_id'];
$filters = [
    'q' => substr(trim((string)($_GET['q'] ?? '')), 0, 110),
    'leg' => in_array((string)($_GET['leg'] ?? ''), ['L', 'R'], true) ? (string)$_GET['leg'] : '',
    'rank' => ctype_digit((string)($_GET['rank'] ?? '')) ? (string)$_GET['rank'] : '',
    'active' => in_array((string)($_GET['active'] ?? ''), ['yes', 'no'], true) ? (string)$_GET['active'] : '',
    'joined_from' => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($_GET['joined_from'] ?? '')) ? (string)$_GET['joined_from'] : '',
    'joined_to' => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($_GET['joined_to'] ?? '')) ? (string)$_GET['joined_to'] : '',
    'direct' => !empty($_GET['direct']) ? '1' : '',
];
$page = max(1, (int)($_GET['page'] ?? 1));
$error = '';
$list = ['rows' => [], 'total' => 0, 'page' => 1, 'pages' => 1, 'capped' => false, 'activity_available' => true];
try { $list = backoffice_team($db, $memberId, $filters, $page, 25); } catch (Throwable $e) { $error = 'Your team list cannot be loaded right now. Please try again shortly.'; }
$summary = backoffice_leg_summary($db, $memberId);
$enrolled = backoffice_enrolled($db, $memberId, 200);
$ladder = function_exists('rank_ladder') ? rank_ladder() : [];
$filtered = array_filter($filters, static fn($v) => $v !== '') !== [];
$activityLabel = static function (?array $activity): string {
    if ($activity === null) return '&mdash;';
    if (!empty($activity['active'])) return '<span class="bo-pill ok">Active</span><br><small>'.(int)$activity['days_left'].' days left</small>';
    return '<span class="bo-pill bad">Not active</span><br><small>'.esc(number_format((float)$activity['pv'], 0)).' PV this cycle</small>';
};
$ACTIVE = 'business';
require_once __DIR__.'/inc/header.php';
echo backoffice_styles();
?>
<main class="bo"><div class="wrap">
  <?= backoffice_top('Team list', 'Everyone placed below you, and the Brand Partners you enrolled yourself.') ?>
  <?= backoffice_nav('team', $person) ?>
  <?php if ($error): ?><div class="bo-err" role="alert"><?= esc($error) ?></div><?php endif; ?>

  <div class="bo-grid">
    <div class="bo-card"><div class="bo-muted">Left team</div><div class="bo-big"><?= number_format((int)$summary['left_count']) ?></div><div class="bo-muted"><?= esc(number_format((float)$summary['left_pv'], 0)) ?> PV in the last 28 days &middot; carry <?= esc(number_format((float)$summary['carry_left'], 0)) ?></div></div>
    <div class="bo-card"><div class="bo-muted">Right team</div><div class="bo-big"><?= number_format((int)$summary['right_count']) ?></div><div class="bo-muted"><?= esc(number_format((float)$summary['right_pv'], 0)) ?> PV in the last 28 days &middot; carry <?= esc(number_format((float)$summary['carry_right'], 0)) ?></div></div>
    <div class="bo-card"><div class="bo-muted">Personally enrolled</div><div class="bo-big"><?= number_format(count($enrolled)) ?></div><div class="bo-muted"><?= count(array_filter($enrolled, static fn($r) => !empty($r['activity']['active']))) ?> active now</div></div>
  </div>

  <section class="bo-card" aria-labelledby="list-h"><h2 id="list-h">Placement team<?= $list['total'] ? ' &middot; '.number_format((int)$list['total']) : '' ?></h2>
    <form method="get" action="/m/business-team.php" class="bo-filters bo-noprint">
      <div><label for="f-q">Member ID or name</label><input id="f-q" name="q" value="<?= esc($filters['q']) ?>"></div>
      <div><label for="f-leg">Leg</label><select id="f-leg" name="leg"><option value="">Both</option><option value="L"<?= $filters['leg'] === 'L' ? ' selected' : '' ?>>Left</option><option value="R"<?= $filters['leg'] === 'R' ? ' selected' : '' ?>>Right</option></select></div>
      <div><label for="f-rank">Rank</label><select id="f-rank" name="rank"><option value="">Any</option><?php foreach ($ladder as $row): ?><option value="<?= (int)$row['rank'] ?>"<?= $filters['rank'] === (string)$row['rank'] ? ' selected' : '' ?>><?= esc($row['name']) ?></option><?php endforeach; ?></select></div>
      <div><label for="f-act">Activity</label><select id="f-act" name="active"><option value="">Any</option><option value="yes"<?= $filters['active'] === 'yes' ? ' selected' : '' ?>>Active</option><option value="no"<?= $filters['active'] === 'no' ? ' selected' : '' ?>>Not active</option></select></div>
      <div><label for="f-from">Joined from</label><input id="f-from" type="date" name="joined_from" value="<?= esc($filters['joined_from']) ?>"></div>
      <div><label for="f-to">Joined to</label><input id="f-to" type="date" name="joined_to" value="<?= esc($filters['joined_to']) ?>"></div>
      <div><label><input type="checkbox" name="direct" value="1"<?= $filters['direct'] ? ' checked' : '' ?>> Enrolled by me</label></div>
      <div class="bo-btns"><button class="btn btn-teal bo-sm" type="submit">Filter</button><?php if ($filtered): ?><a class="btn btn-out bo-sm" href="/m/business-team.php">Clear</a><?php endif; ?></div>
    </form>
    <?php if ($list['capped']): ?><p class="bo-muted bo-small">The activity filter looked at the first 3,000 matches. Narrow the other filters to see everyone.</p><?php endif; ?>
    <?php if (!$list['rows']): ?><p class="bo-empty"><?= $filtered ? 'Nobody in your team matches these filters.' : 'Nobody is placed below you yet. Enroll your first Brand Partner to start your team.' ?></p>
    <?php else: ?>
      <table class="bo-table"><thead><tr><th>Brand Partner</th><th>Leg &middot; level</th><th>Rank</th><th>Joined</th><th>Activity</th></tr></thead><tbody>
      <?php foreach ($list['rows'] as $row): $id = (string)$row['member_id']; ?>
        <tr><td data-label="Brand Partner"><a href="/m/business-tree.php?view=binary&amp;root=<?= esc(rawurlencode($id)) ?>"><?= esc((string)$row['display_name'] !== '' ? (string)$row['display_name'] : $id) ?></a><br><small><?= esc($id) ?><?= hash_equals($memberId, (string)$row['sponsor_id']) ? ' &middot; enrolled by you' : '' ?></small></td>
          <td data-label="Leg &middot; level"><?= (string)$row['leg'] === 'L' ? 'Left' : 'Right' ?> &middot; <?= (int)$row['depth'] ?></td>
          <td data-label="Rank"><?= esc(backoffice_rank_name((int)$row['current_rank'])) ?><?= (string)$row['status'] !== 'active' ? '<br><small>'.esc(backoffice_status_label((string)$row['status'])).'</small>' : '' ?></td>
          <td data-label="Joined"><?= esc(backoffice_date((string)$row['joined_at'])) ?></td>
          <td data-label="Activity"><?= $activityLabel($row['activity'] ?? null) ?></td></tr>
      <?php endforeach; ?>
      </tbody></table>
      <?= backoffice_pager(array_filter($filters, static fn($v) => $v !== ''), (int)$list['page'], (int)$list['pages'], '/m/business-team.php') ?>
    <?php endif; ?>
  </section>

  <section class="bo-card" aria-labelledby="enr-h"><h2 id="enr-h">Personally enrolled</h2>
    <?php if (!$enrolled): ?><p class="bo-empty">You have not enrolled anyone yet. <a href="/m/business-enroll.php">Enroll a Brand Partner</a>.</p>
    <?php else: ?>
      <table class="bo-table"><thead><tr><th>Brand Partner</th><th>Leg</th><th>Rank</th><th>Joined</th><th>Activity</th></tr></thead><tbody>
      <?php foreach ($enrolled as $row): $id = (string)$row['member_id']; ?>
        <tr><td data-label="Brand Partner"><?= esc((string)$row['display_name'] !== '' ? (string)$row['display_name'] : $id) ?><br><small><?= esc($id) ?></small></td>
          <td data-label="Leg"><?= (string)$row['leg'] === 'L' ? 'Left' : ((string)$row['leg'] === 'R' ? 'Right' : '&mdash;') ?></td>
          <td data-label="Rank"><?= esc(backoffice_rank_name((int)$row['current_rank'])) ?></td>
          <td data-label="Joined"><?= esc(backoffice_date((string)$row['joined_at'])) ?></td>
          <td data-label="Activity"><?= $activityLabel($row['activity'] ?? null) ?></td></tr>
      <?php endforeach; ?>
      </tbody></table>
      <p class="bo-muted bo-small">Team Binary pays once you are active with one active personally enrolled Brand Partner on the left and one on the right.</p>
    <?php endif; ?>
  </section>
</div></main>
<?php require_once __DIR__.'/inc/footer.php'; ?>
