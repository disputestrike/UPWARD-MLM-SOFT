<?php
/* /m/news.php moved to /m/blog.php (2026-10-13). Old links keep working: a post address and a page number carry over. */
$slug = (string)($_GET['post'] ?? ''); $page = (int)($_GET['page'] ?? 0);
$to = '/m/blog.php'.($slug !== '' ? '?post='.rawurlencode($slug) : ($page > 1 ? '?page='.$page : ''));
header('Location: '.$to, true, 301);
exit;
