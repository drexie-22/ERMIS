<?php
// Diagnostic helper: dump a file (with optional line range) to stdout.
$path = isset($argv[1]) ? $argv[1] : '';
$start = isset($argv[2]) ? (int)$argv[2] : 1;
$end = isset($argv[3]) ? (int)$argv[3] : PHP_INT_MAX;
if ($path === '' || !is_file($path)) {
    fwrite(STDERR, "usage: dump.php <file> [start] [end]\n");
    exit(1);
}
$lines = file($path);
if ($lines === false) {
    fwrite(STDERR, "cannot read\n");
    exit(1);
}
$total = count($lines);
$start = max(1, $start);
$end = min($total, $end);
for ($i = $start; $i <= $end; $i++) {
    echo $i . "\t" . rtrim($lines[$i - 1], "\r\n") . "\n";
}
fwrite(STDERR, "total_lines: $total\n");
