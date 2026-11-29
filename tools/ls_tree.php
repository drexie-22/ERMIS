<?php
// Diagnostic helper: dump a directory tree or search for files matching a pattern.
chdir(dirname(__DIR__));
$mode = $argv[1] ?? 'tree';
$target = $argv[2] ?? '.';
$out = [];
if ($mode === 'tree') {
    if (!is_dir($target)) {
        $out[] = "NOT A DIR: $target";
    } else {
        $it = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($target, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::SELF_FIRST
        );
        foreach ($it as $f) {
            $out[] = ($f->isDir() ? '[D] ' : '    ') . $f->getPathname() . ($f->isFile() ? ' | ' . $f->getSize() : '');
        }
    }
} else {
    // find: list files whose name matches a substring (case-insensitive), skipping vendor/.git
    $needle = strtolower($target);
    $skip = ['.git', 'vendor', 'node_modules', '.kilo'];
    $it = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator('.', FilesystemIterator::SKIP_DOTS)
    );
    foreach ($it as $f) {
        if (!$f->isFile()) continue;
        $path = str_replace('\\', '/', $f->getPathname());
        foreach ($skip as $s) {
            if (strpos($path, $s . '/') === 0 || strpos($path, '/' . $s . '/') !== false) continue 2;
        }
        if (strpos(strtolower($f->getFilename()), $needle) !== false) {
            $out[] = $path . ' | ' . $f->getSize();
        }
    }
}
echo implode(PHP_EOL, $out);
