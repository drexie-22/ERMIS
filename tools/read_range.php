<?php
// Helper: print a line range of a text file to stdout.
// Usage: php tools/read_range.php <path> <startLine> <endLine>
$path = $argv[1] ?? '';
$start = isset($argv[2]) ? (int)$argv[2] : 1;
$end = isset($argv[3]) ? (int)$argv[3] : PHP_INT_MAX;
if (!is_file($path)) {
    fwrite(STDERR, "not found: {$path}\n");
    exit(1);
}
$lines = file($path);
$total = count($lines);
if ($end > $total) {
    $end = $total;
}
for ($i = $start; $i <= $end; $i++) {
    echo $i . ' | ' . rtrim($lines[$i - 1], "\r\n") . "\n";
}
echo "--- total lines: {$total} ---\n";
