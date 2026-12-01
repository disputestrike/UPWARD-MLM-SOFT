<?php
declare(strict_types=1);
/*
 * Admin > Errors: the page errors the site has recorded, newest first (go-live audit 2026-11-12, #42).
 * Any page that fails with a fatal error is written to the error record by m/inc/lib.php; until now the dashboard only
 * counted them. One row here is one error on one page, with how often it happened and when it was last seen.
 * Admin role only: an error message can name a file or carry part of a web address.
 */
require_once __DIR__.'/inc.php';
admin_guard();
if (admin_operator_auth_requested() && admin_operator_role() !== 'admin') { http_response_code(403); header('Content-Type: text/plain; charset=utf-8'); exit('Admin role required.'); }

/* One row per page and message, the most recent first. */
function admin_error_rows(int $limit = 200): array
{
    $limit = max(1, min(500, $limit));
    return a_rows("SELECT url,message,COUNT(*) times,MAX(created_at) last_seen,MIN(created_at) first_seen,
        SUBSTRING_INDEX(GROUP_CONCAT(CONCAT(COALESCE(file,''),':',COALESCE(line,0)) ORDER BY id DESC SEPARATOR '\n'),'\n',1) place
      FROM m_errors GROUP BY url,message ORDER BY last_seen DESC,MAX(id) DESC LIMIT {$limit}");
}

$rows = admin_error_rows();
$day = (int)a_scalar('SELECT COUNT(*) FROM m_errors WHERE created_at>=NOW()-INTERVAL 24 HOUR');
$week = (int)a_scalar('SELECT COUNT(*) FROM m_errors WHERE created_at>=NOW()-INTERVAL 7 DAY');

admin_head('Errors', 'errors');
admin_pagehead('Errors', 'Pages that failed, newest first. '.number_format($day).' in the last 24 hours, '.number_format($week).' in the last 7 days.');
?>
<div class="adm-panel">
  <p class="adm-muted" style="margin:0 0 12px">One row is one error on one page. Count is how many times it happened. Send a row to your developer as it is: the message and the place are what they need. The alert address gets one email for each failing page, at most once an hour.</p>
  <table class="adm-table">
    <thead><tr><th>Last seen (UTC)</th><th>Page</th><th>Message</th><th class="r">Count</th></tr></thead>
    <tbody>
    <?php if (!$rows): ?><tr><td colspan="4" class="adm-empty">No errors recorded.</td></tr>
    <?php else: foreach ($rows as $row): ?>
      <tr>
        <td style="white-space:nowrap"><?= esc((string)$row['last_seen']) ?><?php if ((int)$row['times'] > 1): ?><br><span class="adm-muted">first <?= esc((string)$row['first_seen']) ?></span><?php endif; ?></td>
        <td style="word-break:break-all"><?= esc((string)($row['url'] ?? '')) ?></td>
        <td style="word-break:break-word"><?= esc((string)($row['message'] ?? '')) ?><?php if (trim((string)$row['place'], ':0') !== ''): ?><br><span class="adm-muted"><?= esc((string)$row['place']) ?></span><?php endif; ?></td>
        <td class="r"><?= number_format((int)$row['times']) ?></td>
      </tr>
    <?php endforeach; endif; ?>
    </tbody>
  </table>
</div>
<?php admin_foot(); ?>
