<?php
/**
 * Build the distributable plugin zip from this source folder.
 * Usage (CLI): php scripts/build-zip.php [version]
 * Output:      ../acf-craftstudio-<version>.zip (workspace root by default)
 */
$root    = str_replace('\\', '/', dirname(__DIR__));
$version = $argv[1] ?? null;
if (!$version) {
    $main = file_get_contents($root . '/acf-craftstudio.php');
    if (preg_match('/Version:\s*([0-9.]+)/', $main, $m)) {
        $version = $m[1];
    }
}
if (!$version) {
    fwrite(STDERR, "Could not determine version from plugin header.\n");
    exit(1);
}
$zip_path = dirname($root) . '/acf-craftstudio-' . $version . '.zip';
@unlink($zip_path);
$zip = new ZipArchive();
if ($zip->open($zip_path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
    fwrite(STDERR, "Cannot create $zip_path\n");
    exit(1);
}
$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS));
$count = 0;
foreach ($it as $file) {
    if ($file->isDir()) {
        continue;
    }
    $path = str_replace('\\', '/', $file->getPathname());
    $rel  = substr($path, strlen($root) + 1);
    $skip_prefixes = array('.git/', '.devin/', '.freebuff/', 'docs/', 'scripts/', 'tests/', 'tools/', 'node_modules/');
    $skip_exact    = array('AGENTS.md', '.gitignore', '.env', 'acf-craftstudio.zip', 'wp-config.php');
    $skip = in_array($rel, $skip_exact, true) || 0 === strpos(basename($rel), '.tmp-');
    // WordPress.org disallows hidden files/dirs anywhere in the package.
    foreach (explode('/', $rel) as $seg) {
        if ('' !== $seg && '.' === $seg[0]) { $skip = true; break; }
    }
    foreach ($skip_prefixes as $sp) {
        if (0 === strpos($rel, $sp)) {
            $skip = true;
            break;
        }
    }
    if ($skip) {
        continue;
    }
    $zip->addFile($file->getPathname(), 'acf-craftstudio/' . $rel);
    $count++;
}
$zip->close();
echo "built $zip_path ($count files, " . filesize($zip_path) . " bytes)\n";
$z = new ZipArchive();
$z->open($zip_path);
$main = $z->getFromName('acf-craftstudio/acf-craftstudio.php');
echo 'header: ', ($main && strpos($main, 'Plugin Name:') !== false) ? "OK\n" : "MISSING\n";
$z->close();
