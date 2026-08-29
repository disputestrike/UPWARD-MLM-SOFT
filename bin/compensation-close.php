<?php
declare(strict_types=1);

$appRoot = is_dir(dirname(__DIR__).'/m') ? dirname(__DIR__) : '/var/www/html';
require_once $appRoot.'/m/inc/lib.php';
require_once $appRoot.'/m/inc/compensation_close.php';

if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$args = getopt('', ['start:', 'end:', 'calculate', 'approve:', 'post:', 'mature', 'operator:']);
$operator = substr(trim((string)($args['operator'] ?? getenv('COMPENSATION_OPERATOR') ?: '')), 0, 110);
$db = db();
if (!$db || $operator === '') { fwrite(STDERR, "Database and --operator are required.\n"); exit(2); }
try {
    if ((isset($args['post']) || isset($args['mature'])) && !commissions_enabled()) {
        throw new RuntimeException('COMMISSIONS_ENABLED=1 is required to post or mature compensation.');
    }
    if (isset($args['calculate'])) {
        $result = compensation_close_calculate($db, (string)($args['start'] ?? ''), (string)($args['end'] ?? ''), $operator);
        echo json_encode($result, JSON_UNESCAPED_SLASHES), "\n";
    } elseif (isset($args['approve'])) {
        if (!compensation_close_approve($db, (string)$args['approve'], $operator)) throw new RuntimeException('Approval failed.');
        echo json_encode(['period_ref' => $args['approve'], 'status' => 'approved']), "\n";
    } elseif (isset($args['post'])) {
        if (!compensation_close_post($db, (string)$args['post'], $operator)) throw new RuntimeException('Posting failed.');
        echo json_encode(['period_ref' => $args['post'], 'status' => 'posted']), "\n";
    } elseif (isset($args['mature'])) {
        echo json_encode(['matured' => compensation_mature_awards($db, $operator)]), "\n";
    } else {
        throw new InvalidArgumentException('Choose --calculate, --approve=REF, --post=REF, or --mature.');
    }
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage()."\n");
    exit(3);
}
