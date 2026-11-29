<?php
// Diagnostic helper: list files modified most recently, newest first.
chdir(dirname(__DIR__));
$skip = ['.git', 'vendor', 'node_modules', '.kilo', 'user_manual_screenshots', 'user_manual_package', 'tmp', 'dist', 'build'];
$rows = [];
$it = new RecursiveIteratorIterator(
    new RecursiveDirectoryIterator('.', FilesystemIterator::SKIP_DOTS)
);
foreach ($it as $f) {
    if (!$f->isFile()) continue;
    $path = str_replace('\\', '/', $f->getPathname());
    $skipit = false;
    foreach ($skip as $s) {
        if (strpos($path, './' . $s . '/') === 0) { $skipit = true; break; }
    }
    if ($skipit) continue;
    $rows[] = [$f->getMTime(), $path];
}
usort($rows, function ($a, $b) { return $b[0] <=> $a[0]; });
$limit = (int) ($argv[1] ?? 120);
$out = [];
foreach (array_slice($rows, 0, $limit) as $r) {
    $out[] = date('Y-m-d H:i:s', $r[0]) . ' | ' . $r[1];
}
echo implode(PHP_EOL, $out);
