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
$levels = max(3, min(5, (int)($_GET['levels'] ?? 4)));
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
$treeIds = [];
if ($binary) foreach ($binary['rows'] as $levelNodes) foreach ($levelNodes as $n) if (($n['member_id'] ?? '') !== '') $treeIds[] = (string)$n['member_id'];
$activity = $treeIds ? backoffice_activity_map($db, $treeIds) : [];
$meta = $treeIds ? backoffice_tree_meta($db, $treeIds) : [];
$initials = static function (string $name, string $id): string {
    $parts = preg_split('/\s+/', trim($name)) ?: [];
    $out = '';
    foreach ($parts as $part) if ($part !== '' && strlen($out) < 2) $out .= mb_strtoupper(mb_substr($part, 0, 1));
    return $out !== '' ? $out : mb_strtoupper(mb_substr($id, -2));
};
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
      <?php
        $rootId = (string)$binary['root'];
        $node = static function (?array $n, string $parent, string $leg, int $depth) use (&$node, $binary, $activity, $meta, $memberId, $levels, $label, $initials): string {
            if ($depth >= $levels) return '';
            if ($n === null) {
                if ($parent === '') return '';
                return '<li><a class="gt-open" href="/m/business-enroll.php?slot='.esc(rawurlencode($parent.':'.$leg)).'" title="Enroll a Brand Partner here">'
                    .'<span class="gt-plus" aria-hidden="true">+</span><span class="gt-open-t">Open '.($leg === 'L' ? 'left' : 'right').'</span></a></li>';
            }
            $id = (string)$n['member_id'];
            $name = hash_equals($memberId, $id) ? 'You' : $label($id, (string)$n['display_name']);
            $st = $binary['stats'][$id] ?? ['left_count' => 0, 'right_count' => 0, 'left_pv' => 0, 'right_pv' => 0, 'personal_pv' => 0];
            $act = $activity[$id] ?? null;
            $active = $act ? !empty($act['active']) : ((string)$n['status'] === 'active');
            $m = $meta[$id] ?? [];
            $detail = ['id' => $id, 'name' => $label($id, (string)$n['display_name']), 'you' => hash_equals($memberId, $id), 'rank' => backoffice_rank_name((int)$n['current_rank']),
                'title' => backoffice_rank_name((int)$n['title_rank']), 'active' => $active, 'daysLeft' => (int)($act['days_left'] ?? 0), 'pv' => (float)($act['pv'] ?? 0),
                'pvNeed' => (float)($act['pv_required'] ?? 50), 'left' => (int)$st['left_count'], 'right' => (int)$st['right_count'],
                'leftPv' => (float)$st['left_pv'], 'rightPv' => (float)$st['right_pv'], 'joined' => backoffice_date((string)($m['joined_at'] ?? '')),
                'sponsor' => (string)($m['sponsor_id'] ?? '') !== '' && !in_array(strtoupper((string)$m['sponsor_id']), ['COMPANY', '0', 'ROOT'], true) ? $label((string)$m['sponsor_id'], (string)($m['sponsor_name'] ?? '')) : 'Upward',
                'tree' => '/m/business-tree.php?view=binary&root='.rawurlencode($id).'&levels='.$levels, 'enroll' => '/m/business-tree.php?view=sponsor&root='.rawurlencode($id)];
            $compact = $depth >= 3;
            $html = '<li><button type="button" class="gt-node'.($depth === 0 ? ' is-root' : '').($active ? ' is-active' : ' is-idle').($compact ? ' is-compact' : '').'" data-detail="'.esc(json_encode($detail, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)).'" aria-label="'.esc($name.', '.($active ? 'active' : 'not active')).'">'
                .'<span class="gt-av">'.esc($initials((string)$n['display_name'], $id)).'</span>'
                .'<span class="gt-name">'.esc($name).'</span>'
                .($compact ? '' : '<span class="gt-rank">'.esc(backoffice_rank_name((int)$n['current_rank'])).'</span><span class="gt-legs"><span>L '.(int)$st['left_count'].'</span><span>R '.(int)$st['right_count'].'</span></span>')
                .'</button>';
            if ($depth + 1 < $levels) {
                $kids = $node($n['children']['L'] ?? null, $id, 'L', $depth + 1).$node($n['children']['R'] ?? null, $id, 'R', $depth + 1);
                if ($kids !== '') $html .= '<ul>'.$kids.'</ul>';
            }
            return $html.'</li>';
        };
      ?>
      <div class="gt-bar">
        <div class="gt-legend" aria-label="Legend"><span><i class="gt-dot on"></i>Active this cycle</span><span><i class="gt-dot off"></i>Not active</span><span><i class="gt-dot open"></i>Open spot: tap to enroll</span></div>
        <div class="gt-depth" role="group" aria-label="Levels shown">
          <?php foreach ([3, 4, 5] as $lv): ?><a class="<?= $lv === $levels ? 'on' : '' ?>" href="/m/business-tree.php?view=binary&amp;root=<?= esc(rawurlencode($rootId)) ?>&amp;levels=<?= $lv ?>"><?= $lv ?> levels</a><?php endforeach; ?>
          <?php if (!hash_equals($memberId, $rootId)): ?><a class="gt-home" href="/m/business-tree.php?view=binary&amp;levels=<?= $levels ?>">Back to you</a><?php endif; ?>
        </div>
      </div>
      <div class="gt-scroll" id="gt-scroll"><ul class="gt-tree"><?= $node($binary['tree'], '', '', 0) ?></ul></div>
      <aside class="gt-card" id="gt-card" hidden aria-live="polite">
        <button type="button" class="gt-x" id="gt-x" aria-label="Close">&times;</button>
        <div class="gt-card-head"><span class="gt-av big" id="gt-c-av"></span><div><b id="gt-c-name"></b><small id="gt-c-id"></small></div></div>
        <dl class="gt-dl">
          <div><dt>Paid as</dt><dd id="gt-c-rank"></dd></div><div><dt>Title</dt><dd id="gt-c-title"></dd></div>
          <div><dt>Activity</dt><dd id="gt-c-act"></dd></div><div><dt>PV this cycle</dt><dd id="gt-c-pv"></dd></div>
          <div><dt>Left team</dt><dd id="gt-c-left"></dd></div><div><dt>Right team</dt><dd id="gt-c-right"></dd></div>
          <div><dt>Sponsor</dt><dd id="gt-c-sponsor"></dd></div><div><dt>Joined</dt><dd id="gt-c-joined"></dd></div>
        </dl>
        <div class="bo-btns"><a class="btn btn-teal bo-sm" id="gt-c-tree" href="#">Show their tree</a><a class="btn btn-out bo-sm" id="gt-c-enroll" href="#">People they enrolled</a></div>
      </aside>
      <p class="bo-muted bo-small" style="margin-top:10px">Team sizes count everyone below on each side. Volume is the last 28 days. Scroll sideways to see the whole tree; tap anyone for details.</p>
    </section>
  <?php elseif ($view === 'sponsor' && $sponsor): $rootId = (string)$sponsor['root']['member_id']; $rootStats = $sponsor['stats'][$rootId] ?? null; ?>
    <section class="bo-card" aria-labelledby="spo-h"><h2 id="spo-h">Enrollment tree</h2>
      <?= $crumbs($sponsor['path'], hash_equals($memberId, $rootId) ? 'You' : $rootId, 'sponsor') ?>
      <div class="bo-kv"><span><?= esc(hash_equals($memberId, $rootId) ? 'You' : $label($rootId, (string)$sponsor['root']['display_name'])) ?></span><b><?= esc(backoffice_rank_name((int)$sponsor['root']['current_rank'])) ?></b></div>
      <?php if ($rootStats): ?><div class="bo-kv"><span>Personally enrolled / whole enrollment team</span><b><?= (int)$rootStats['sponsored'] ?> / <?= (int)$rootStats['team'] ?></b></div><?php endif; ?>
      <?php if (!$sponsor['children']): ?><p class="bo-empty"><?= hash_equals($memberId, $rootId) ? 'You have not enrolled anyone yet.' : 'This Brand Partner has not enrolled anyone yet.' ?></p>
      <?php else:
        $sponsorLabel = hash_equals($memberId, $rootId) ? 'You' : $label($rootId, (string)$sponsor['root']['display_name']);
        $sNode = static function (array $p, bool $isRoot, ?array $act, ?array $stt) use ($memberId, $label, $initials, $sponsorLabel): string {
            $id = (string)$p['member_id']; $active = $act ? !empty($act['active']) : ((string)($p['status'] ?? '') === 'active');
            $name = hash_equals($memberId, $id) ? 'You' : $label($id, (string)($p['display_name'] ?? ''));
            $detail = ['id' => $id, 'name' => $label($id, (string)($p['display_name'] ?? '')), 'you' => hash_equals($memberId, $id), 'rank' => backoffice_rank_name((int)($p['current_rank'] ?? 0)),
                'title' => backoffice_rank_name((int)($p['current_rank'] ?? 0)), 'active' => $active, 'daysLeft' => (int)($act['days_left'] ?? 0), 'pv' => (float)($act['pv'] ?? 0), 'pvNeed' => (float)($act['pv_required'] ?? 50),
                'left' => (int)($stt['left_count'] ?? 0), 'right' => (int)($stt['right_count'] ?? 0), 'leftPv' => (float)($stt['left_pv'] ?? 0), 'rightPv' => (float)($stt['right_pv'] ?? 0),
                'joined' => backoffice_date((string)($p['joined_at'] ?? '')), 'sponsor' => $isRoot ? '' : $sponsorLabel, 'tree' => '/m/business-tree.php?view=binary&root='.rawurlencode($id), 'enroll' => '/m/business-tree.php?view=sponsor&root='.rawurlencode($id)];
            return '<button type="button" class="gt-node'.($isRoot ? ' is-root' : '').($active ? ' is-active' : ' is-idle').'" data-detail="'.esc(json_encode($detail, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)).'" aria-label="'.esc($name.', '.($active ? 'active' : 'not active')).'">'
                .'<span class="gt-av">'.esc($initials((string)($p['display_name'] ?? ''), $id)).'</span><span class="gt-name">'.esc($name).'</span>'
                .'<span class="gt-rank">'.esc(backoffice_rank_name((int)($p['current_rank'] ?? 0))).'</span>'
                .'<span class="gt-legs"><span>Team '.(int)($stt['team'] ?? 0).'</span></span></button>';
        };
        $rootAct = backoffice_activity_map($db, [$rootId])[$rootId] ?? null; ?>
        <div class="gt-bar"><div class="gt-legend"><span><i class="gt-dot on"></i>Active this cycle</span><span><i class="gt-dot off"></i>Not active</span></div>
          <?php if (!hash_equals($memberId, $rootId)): ?><div class="gt-depth"><a class="gt-home" href="/m/business-tree.php?view=sponsor">Back to you</a></div><?php endif; ?></div>
        <div class="gt-scroll" id="gt-scroll"><ul class="gt-tree"><li><?= $sNode($sponsor['root'], true, $rootAct, $rootStats) ?><ul class="gt-wrap">
          <?php foreach ($sponsor['children'] as $child): ?><li><?= $sNode($child, false, $child['activity'], $sponsor['stats'][(string)$child['member_id']] ?? null) ?></li><?php endforeach; ?>
        </ul></li></ul></div>
        <aside class="gt-card" id="gt-card" hidden aria-live="polite">
          <button type="button" class="gt-x" id="gt-x" aria-label="Close">&times;</button>
          <div class="gt-card-head"><span class="gt-av big" id="gt-c-av"></span><div><b id="gt-c-name"></b><small id="gt-c-id"></small></div></div>
          <dl class="gt-dl">
            <div><dt>Paid as</dt><dd id="gt-c-rank"></dd></div><div><dt>Title</dt><dd id="gt-c-title"></dd></div>
            <div><dt>Activity</dt><dd id="gt-c-act"></dd></div><div><dt>PV this cycle</dt><dd id="gt-c-pv"></dd></div>
            <div><dt>Left team</dt><dd id="gt-c-left"></dd></div><div><dt>Right team</dt><dd id="gt-c-right"></dd></div>
            <div><dt>Sponsor</dt><dd id="gt-c-sponsor"></dd></div><div><dt>Joined</dt><dd id="gt-c-joined"></dd></div>
          </dl>
          <div class="bo-btns"><a class="btn btn-teal bo-sm" id="gt-c-tree" href="#">Their placement tree</a><a class="btn btn-out bo-sm" id="gt-c-enroll" href="#">People they enrolled</a></div>
        </aside>
        <h3 style="margin:18px 0 8px;font-size:1rem">As a list</h3>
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
<style>
.gt-bar{display:flex;flex-wrap:wrap;gap:10px 18px;align-items:center;justify-content:space-between;margin:4px 0 12px}
.gt-legend{display:flex;flex-wrap:wrap;gap:6px 16px;font-size:.82rem;color:var(--muted)}
.gt-legend span{display:inline-flex;align-items:center;gap:6px}
.gt-dot{width:12px;height:12px;border-radius:50%;display:inline-block;border:2px solid transparent}
.gt-dot.on{background:#1f8a4c}.gt-dot.off{background:#a7aaa4}.gt-dot.open{border:2px dashed #8b8f88;background:transparent}
.gt-depth{display:flex;gap:6px;flex-wrap:wrap}
.gt-depth a{font-size:.8rem;padding:5px 11px;border:1px solid var(--line);border-radius:999px;text-decoration:none;color:var(--ink);background:var(--paper)}
.gt-depth a.on{background:var(--ink);color:var(--paper);border-color:var(--ink)}
.gt-depth a.gt-home{border-color:var(--ink)}
.gt-scroll{overflow-x:auto;overflow-y:hidden;-webkit-overflow-scrolling:touch;padding:6px 0 18px;margin:0 -4px;cursor:grab}
.gt-tree,.gt-tree ul{list-style:none;margin:0;padding:0;display:flex;justify-content:center}
.gt-tree ul.gt-wrap{flex-wrap:wrap;row-gap:4px;max-width:1100px}
.gt-tree{min-width:max-content;padding:0 12px}
.gt-tree li{position:relative;display:flex;flex-direction:column;align-items:center;padding:22px 6px 0}
.gt-tree>li{padding-top:0}
/* connectors: a line up from each child, a bar across siblings, a line down from the parent */
.gt-tree li::before,.gt-tree li::after{content:"";position:absolute;top:0;width:50%;height:22px;border-top:2px solid #c9c2b4}
.gt-tree li::before{right:50%}
.gt-tree li::after{left:50%;border-left:2px solid #c9c2b4}
.gt-tree li:first-child::before,.gt-tree li:last-child::after{border-top:0}
.gt-tree li:only-child::before,.gt-tree li:only-child::after{display:none}
.gt-tree li:first-child::after{border-radius:8px 0 0 0}
.gt-tree li:last-child::before{border-right:2px solid #c9c2b4;border-radius:0 8px 0 0}
.gt-tree>li::before,.gt-tree>li::after{display:none}
.gt-tree ul{position:relative;padding-top:0}
.gt-tree ul::before{content:"";position:absolute;top:-22px;left:50%;height:22px;border-left:2px solid #c9c2b4}
.gt-tree li>ul{margin-top:22px}
.gt-node{all:unset;box-sizing:border-box;cursor:pointer;display:flex;flex-direction:column;align-items:center;gap:3px;width:128px;padding:10px 8px 9px;
  background:var(--paper);border:1px solid var(--line);border-radius:14px;text-align:center;transition:transform .12s ease,box-shadow .12s ease}
.gt-node:hover{transform:translateY(-2px);box-shadow:0 6px 18px rgba(30,25,20,.08)}
.gt-node:focus-visible{outline:2px solid #1f8a4c;outline-offset:2px}
.gt-node.is-root{width:150px;border-color:var(--ink)}
.gt-node.is-compact{width:78px;padding:8px 4px}
.gt-av{width:42px;height:42px;border-radius:50%;display:grid;place-items:center;font-weight:700;font-size:.9rem;letter-spacing:.02em;color:#fff;background:#1f8a4c;box-shadow:0 0 0 3px var(--paper),0 0 0 5px #b9dfc8}
.gt-node.is-idle .gt-av{background:#a7aaa4;box-shadow:0 0 0 3px var(--paper),0 0 0 5px #e1e2de}
.gt-node.is-root .gt-av{width:52px;height:52px;font-size:1.05rem}
.gt-node.is-compact .gt-av{width:32px;height:32px;font-size:.75rem}
.gt-name{font-weight:650;font-size:.86rem;line-height:1.2;max-width:100%;margin-top:4px;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;overflow-wrap:anywhere}
.gt-node.is-compact .gt-name{font-size:.72rem}
.gt-rank{font-size:.72rem;line-height:1.2;color:var(--muted);max-width:100%;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden}
.gt-legs{display:flex;gap:6px;font-size:.7rem;color:var(--ink)}
.gt-legs span{background:var(--bone);border-radius:6px;padding:1px 6px;font-variant-numeric:tabular-nums}
.gt-open{display:flex;flex-direction:column;align-items:center;gap:4px;width:92px;padding:8px 4px;border:2px dashed #b9b5aa;border-radius:14px;color:var(--muted);text-decoration:none;font-size:.74rem}
.gt-open:hover{border-color:#1f8a4c;color:#1f8a4c}
.gt-plus{width:30px;height:30px;border-radius:50%;display:grid;place-items:center;font-size:1.2rem;font-weight:600;border:2px dashed currentColor}
.gt-card{position:fixed;right:16px;bottom:16px;z-index:40;width:min(360px,calc(100vw - 32px));background:var(--paper);border:1px solid var(--line);border-radius:16px;padding:16px;box-shadow:0 18px 50px rgba(30,25,20,.18)}
.gt-x{all:unset;cursor:pointer;position:absolute;right:12px;top:8px;font-size:1.5rem;line-height:1;color:var(--muted)}
.gt-card-head{display:flex;gap:12px;align-items:center;margin-bottom:10px}
.gt-card-head b{display:block;font-size:1.05rem}.gt-card-head small{color:var(--muted)}
.gt-av.big{width:48px;height:48px;box-shadow:none}
.gt-dl{display:grid;grid-template-columns:1fr 1fr;gap:8px 14px;margin:0 0 12px}
.gt-dl div{min-width:0}.gt-dl dt{font-size:.7rem;text-transform:uppercase;letter-spacing:.06em;color:var(--muted)}.gt-dl dd{margin:0;font-weight:600;font-size:.9rem;overflow-wrap:anywhere}
@media (max-width:560px){.gt-node{width:104px}.gt-node.is-root{width:128px}.gt-card{left:16px;right:16px;width:auto}}
@media (prefers-reduced-motion:reduce){.gt-node{transition:none}}
</style>
<script>
(function(){
  var sc=document.getElementById('gt-scroll'); if(!sc) return;
  /* start centred on the person at the top */
  var root=sc.querySelector('.gt-node.is-root'); if(root){ sc.scrollLeft=Math.max(0,root.offsetLeft+root.offsetWidth/2-sc.clientWidth/2); }
  /* drag to scroll with a mouse */
  var down=false,x0=0,s0=0,moved=false;
  sc.addEventListener('mousedown',function(e){down=true;moved=false;x0=e.pageX;s0=sc.scrollLeft;});
  window.addEventListener('mouseup',function(){down=false;sc.style.cursor='grab';});
  sc.addEventListener('mousemove',function(e){if(!down)return;var d=e.pageX-x0;if(Math.abs(d)>4){moved=true;sc.style.cursor='grabbing';}sc.scrollLeft=s0-d;});
  var card=document.getElementById('gt-card'); var $=function(id){return document.getElementById(id);};
  var fmt=function(n){return Number(n).toLocaleString(undefined,{maximumFractionDigits:0});};
  sc.addEventListener('click',function(e){
    var b=e.target.closest('.gt-node'); if(!b) return; if(moved){e.preventDefault();return;}
    var d; try{d=JSON.parse(b.getAttribute('data-detail'));}catch(err){return;}
    $('gt-c-av').textContent=b.querySelector('.gt-av').textContent; $('gt-c-av').style.background=d.active?'#1f8a4c':'#a7aaa4';
    $('gt-c-name').textContent=d.you?'You':d.name; $('gt-c-id').textContent=d.id;
    $('gt-c-rank').textContent=d.rank; $('gt-c-title').textContent=d.title;
    $('gt-c-act').textContent=d.active?('Active, '+d.daysLeft+' days left'):'Not active';
    $('gt-c-pv').textContent=fmt(d.pv)+' of '+fmt(d.pvNeed);
    $('gt-c-left').textContent=d.left+' people, '+fmt(d.leftPv)+' PV'; $('gt-c-right').textContent=d.right+' people, '+fmt(d.rightPv)+' PV';
    $('gt-c-sponsor').textContent=d.sponsor||'—'; $('gt-c-joined').textContent=d.joined||'—';
    $('gt-c-tree').href=d.tree; $('gt-c-enroll').href=d.enroll; card.hidden=false;
  });
  $('gt-x').addEventListener('click',function(){card.hidden=true;});
  document.addEventListener('keydown',function(e){if(e.key==='Escape')card.hidden=true;});
})();
</script>
<?php require_once __DIR__.'/inc/footer.php'; ?>
