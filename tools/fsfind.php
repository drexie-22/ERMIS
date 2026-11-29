<?php
// Temporary helper: list files (and optionally grep) for requirement discovery.
$root = 'C:/xampp/htdocs/rmis';
$args = array_slice($argv, 1);
$mode = $args[0] ?? 'list';
$target = $args[1] ?? '';
$outFile = $args[2] ?? '';

function walk($dir, $skip = ['vendor', '.kilo', 'node_modules', 'uploads', 'user_manual_screenshots', 'libs', 'plugins']) {
    $out = [];
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS));
    foreach ($it as $f) {
        $p = $f->getPathname();
        $rel = str_replace('\\', '/', substr($p, strlen($dir) + 1));
        $parts = explode('/', $rel);
        if (in_array($parts[0], $skip, true)) { continue; }
        $out[] = $rel;
    }
    return $out;
}

$files = walk($root);
if ($mode === 'list') {
    $text = implode(PHP_EOL, $files);
    if ($outFile !== '') { file_put_contents($outFile, $text); echo 'wrote ' . $outFile . ' (' . count($files) . " files)\n"; }
    else { echo $text; }
    exit;
}
if ($mode === 'grep') {
    $pat = '/' . str_replace('/', '\/', $target) . '/i';
    $hits = [];
    foreach ($files as $rel) {
        $full = $root . '/' . $rel;
        if (!is_file($full)) { continue; }
        if (!preg_match('/\.(php|md|js|txt|sql|html)$/i', $rel)) { continue; }
        $lines = @file($full, FILE_IGNORE_NEW_LINES);
        if ($lines === false) { continue; }
        foreach ($lines as $i => $line) {
            if (preg_match($pat, $line)) {
                $hits[] = $rel . ':' . ($i + 1) . ': ' . trim($line);
            }
        }
    }
    $text = implode(PHP_EOL, $hits);
    if ($outFile !== '') { file_put_contents($outFile, $text); echo 'wrote ' . $outFile . ' (' . count($hits) . " hits)\n"; }
    else { echo $text; }
    exit;
}
