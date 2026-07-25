<?php
declare(strict_types=1);

$root = dirname(__DIR__);
$files = [$root.'/health.php', $root.'/index.php', $root.'/unsubscribe.php'];

foreach (['m', 'bin', 'database/migrations'] as $directory) {
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($root.'/'.$directory, FilesystemIterator::SKIP_DOTS)
    );
    foreach ($iterator as $file) {
        if ($file->isFile() && strtolower($file->getExtension()) === 'php') {
            $files[] = $file->getPathname();
        }
    }
}

sort($files, SORT_STRING);
$failures = 0;
foreach ($files as $file) {
    $output = [];
    $status = 0;
    exec(escapeshellarg(PHP_BINARY).' -l '.escapeshellarg($file).' 2>&1', $output, $status);
    if ($status !== 0) {
        echo 'FAIL — '.str_replace('\\', '/', substr($file, strlen($root) + 1))."\n";
        echo implode("\n", $output)."\n";
        $failures++;
    }
}

if ($failures > 0) {
    echo "\n{$failures} PHP LINT FAILURE(S)\n";
    exit(1);
}

echo 'PHP LINT PASS — '.count($files)." files\n";
