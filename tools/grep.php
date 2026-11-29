<?php
/**
 * Lightweight recursive grep helper for local inspection (development only).
 * Usage: php tools/grep.php <root> [patternFile] [maxResults]
 * Patterns are read from <patternFile> (one per line, case-insensitive substring).
 */
$root = $argv[1] ?? __DIR__ . '/..';
$patternFile = $argv[2] ?? (__DIR__ . '/../tmp_patterns.txt');
$max = isset($argv[3]) ? (int)$argv[3] : 300;
$patterns = array_values(array_filter(array_map('trim', @file($patternFile, FILE_IGNORE_NEW_LINES) ?: []), function ($p) { return $p !== ''; }));
if (!$patterns) { fwrite(STDERR, "no patterns\n"); exit(1); }
$skip = ['.kilo', 'vendor', 'node_modules', 'uploads', 'user_manual_screenshots', '.git', 'dist', 'plugins', 'libs', 'build', 'docs', '.vscode', '.kilo'];

$filter = function ($path) use ($skip) {
    $parts = preg_split('#[\\\\/]#', $path);
    foreach ($parts as $idx => $part) {
        if ($part === '') continue;
        if ($idx === 0 && ($part === '.' || $part === '..')) continue;
        if ($part[0] === '.') return false;
        if (in_array($part, $skip, true)) return false;
    }
    return true;
};

$it = new RecursiveIteratorIterator(
    new RecursiveCallbackFilterIterator(
        new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS),
        $filter
    ),
    RecursiveIteratorIterator::SELF_FIRST
);
$count = 0;
foreach ($it as $file) {
    if ($file->isDir()) continue;
    $ext = strtolower($file->getExtension());
    if (!in_array($ext, ['php', 'js', 'sql', 'json', 'html', 'txt', 'md'], true)) continue;
    $path = $file->getPathname();
    $lines = @file($path, FILE_IGNORE_NEW_LINES);
    if ($lines === false) continue;
    foreach ($lines as $i => $line) {
        foreach ($patterns as $pattern) {
            if (stripos($line, $pattern) !== false) {
                echo str_replace('\\', '/', $path) . ':' . ($i + 1) . ': ' . trim($line) . PHP_EOL;
                $count++;
                break;
            }
        }
        if ($count >= $max) { echo "-- truncated --\n"; exit(0); }
    }
}
echo "-- done ($count matches) --\n";
