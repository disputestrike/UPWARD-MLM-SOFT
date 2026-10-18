<?php
declare(strict_types=1);

/* Content Security Policy reports. The policy is report-only (.htaccess, audit 2026-10-18): it blocks nothing, and each
   report says what an enforced policy would have blocked. One line per report to the server log, rate-limited per
   address, never stored in the database. */
require_once __DIR__.'/inc/lib.php';
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') { http_response_code(405); exit; }
if (function_exists('rate_limit') && function_exists('rate_key') && !rate_limit(rate_key('csp-report'), 30, 3600)) { http_response_code(204); exit; }
$raw = substr((string)file_get_contents('php://input'), 0, 8192);
$json = json_decode($raw, true);
$report = is_array($json) ? (is_array($json['csp-report'] ?? null) ? $json['csp-report'] : (is_array($json[0]['body'] ?? null) ? $json[0]['body'] : $json)) : [];
$field = static fn(array $r, string $a, string $b): string => substr((string)($r[$a] ?? $r[$b] ?? ''), 0, 200);
error_log(preg_replace('/[\r\n]+/', ' ', 'csp-report-only: '.$field($report, 'violated-directive', 'effectiveDirective').' blocked '.$field($report, 'blocked-uri', 'blockedURL').' on '.$field($report, 'document-uri', 'documentURL')));
http_response_code(204);
