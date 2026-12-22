<?php
declare(strict_types=1);

/**
 * Runner: php tests/run_all.php
 * Executes every test_*.php file and reports pass/fail counts.
 */

$files = glob(__DIR__ . '/test_*.php') ?: [];
sort($files);

$passed = 0;
$failed = 0;
$failures = [];

foreach ($files as $file) {
    $name = basename($file);
    try {
        ob_start();
        require $file;
        ob_end_clean();
        $passed++;
        echo "[PASS] $name\n";
    } catch (\Throwable $e) {
        ob_end_clean();
        $failed++;
        $failures[] = "$name: " . $e->getMessage();
        echo "[FAIL] $name: " . $e->getMessage() . "\n";
    }
}

echo "\n----------------------------------------\n";
echo "Passed: $passed · Failed: $failed · Total: " . count($files) . "\n";
if ($failures) {
    echo "Failures:\n - " . implode("\n - ", $failures) . "\n";
    exit(1);
}
exit(0);
