<?php
/* RSS feed of the blog: the posts from Admin > Content and every Learn article, newest first. Feed readers and
   aggregators pick it up, which is one of the few things code can do about links from other sites. */
require_once __DIR__.'/inc/content.php';
require_once __DIR__.'/inc/learn.php';
header('Content-Type: application/rss+xml; charset=utf-8');
$base = function_exists('canonical_base_url') ? canonical_base_url() : rtrim((string)app_url(), '/');
$x = static fn(string $s): string => htmlspecialchars($s, ENT_XML1 | ENT_COMPAT, 'UTF-8');
$items = [];
foreach (content_news_published(50, 0) as $post) {
    $items[] = ['title' => (string)$post['title'], 'link' => $base.'/m/blog.php?post='.rawurlencode((string)$post['slug']), 'desc' => (string)$post['summary'], 'ts' => (int)strtotime((string)$post['published_at'])];
}
if (!$items) foreach (learn_articles() as $slug => $a) {
    $items[] = ['title' => (string)$a['title'], 'link' => $base.learn_url($slug), 'desc' => (string)($a['summary'] ?? ''), 'ts' => learn_updated($slug)];
}
usort($items, static fn($p, $q) => $q['ts'] <=> $p['ts']);
echo '<?xml version="1.0" encoding="UTF-8"?>'."\n";
echo '<rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom"><channel>'."\n";
echo '<title>The Upward blog</title><link>'.$x($base.'/m/blog.php').'</link><description>Guides for every goal, an article for every ingredient with the amount the studies used, and what is new at Upward.</description><language>en-us</language>'."\n";
echo '<atom:link href="'.$x($base.'/m/feed.php').'" rel="self" type="application/rss+xml"/>'."\n";
foreach (array_slice($items, 0, 100) as $it) {
    echo '<item><title>'.$x($it['title']).'</title><link>'.$x($it['link']).'</link><guid isPermaLink="true">'.$x($it['link']).'</guid>'
       .'<description>'.$x($it['desc']).'</description><pubDate>'.$x(gmdate('D, d M Y H:i:s', $it['ts'] ?: time())).' GMT</pubDate></item>'."\n";
}
echo '</channel></rss>';
