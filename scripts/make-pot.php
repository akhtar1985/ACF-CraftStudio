<?php
/**
 * Generate languages/acf-craftstudio.pot from __() / _e() / esc_html__() etc.
 * strings with the 'acf-craftstudio' text domain. Intentionally simple:
 * handles literal first arguments only (all strings in this plugin are literal).
 *
 * Usage (CLI): php scripts/make-pot.php
 */
$root = str_replace('\\', '/', dirname(__DIR__));
$files = array();
$it = new RecursiveIteratorIterator(
    new RecursiveCallbackFilterIterator(
        new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS),
        static function ($cur) {
            if ($cur->isDir()) {
                return !in_array($cur->getFilename(), array('.git', '.freebuff', 'node_modules', 'scripts', 'docs'), true);
            }
            $name = $cur->getFilename();
            if (0 === strpos($name, '.tmp-')) {
                return false;
            }
            return 'php' === strtolower($cur->getExtension());
        }
    )
);
foreach ($it as $f) {
    $files[] = str_replace('\\', '/', $f->getPathname());
}
sort($files);

$pattern = "/(__|_e|esc_html__|esc_html_e|esc_attr__|esc_attr_e|_x|_n|_ex|_nx)\s*\(\s*('(?:\\\\.|[^'\\\\])*'|\"(?:\\\\.|[^\"\\\\])*\")/s";
$entries = array(); // string => [refs]
$total = 0;

foreach ($files as $file) {
    $code = file_get_contents($file);
    if (preg_match_all($pattern, $code, $m, PREG_OFFSET_CAPTURE)) {
        foreach ($m[2] as $mi => $hit) {
            $fn_name = strtolower($m[1][$mi][0]);
            $raw = $hit[0];
            $quote = $raw[0];
            $inner = substr($raw, 1, -1);
            if ("'" === $quote) {
                $str = str_replace(array("\\'", "\\\\"), array("'", "\\"), $inner);
            } else {
                $str = stripcslashes($inner);
            }
            // Plurals only for _n/_nx — for other calls the next quoted arg is
            // the text domain (or context for _x), not a plural string.
            $tail = substr($code, $hit[1] + strlen($raw), 200);
            $plural = null;
            if (in_array($fn_name, array('_n', '_nx'), true) && preg_match("/^\s*,\s*('(?:\\\\.|[^'\\\\])*'|\"(?:\\\\.|[^\"\\\\])*\")/s", $tail, $nm)) {
                $nraw = $nm[1];
                $ninner = substr($nraw, 1, -1);
                $plural = "'" === $nraw[0] ? str_replace(array("\\'", "\\\\"), array("'", "\\"), $ninner) : stripcslashes($ninner);
            }
            $total++;
            $line = substr_count(substr($code, 0, $hit[1]), "\n") + 1;
            $rel = substr($file, strlen($root) + 1);
            $key = $str . "\0" . (string) $plural;
            if (!isset($entries[$key])) {
                $entries[$key] = array('singular' => $str, 'plural' => $plural, 'refs' => array());
            }
            $entries[$key]['refs'][] = $rel . ':' . $line;
        }
    }
}

$out = array();
$out[] = '# ACF CraftStudio translation template.';
$out[] = '# Copyright (C) 2026 Akhtar Ali';
$out[] = '# This file is distributed under the GPLv2 or later.';
$out[] = 'msgid ""';
$out[] = 'msgstr ""';
$out[] = '"Project-Id-Version: ACF CraftStudio 1.6.3\\n"';
$out[] = '"Report-Msgid-Bugs-To: web.aliakhtar@gmail.com\\n"';
$out[] = '"Last-Translator: Akhtar Ali\\n"';
$out[] = '"Language-Team: English\\n"';
$out[] = '"MIME-Version: 1.0\\n"';
$out[] = '"Content-Type: text/plain; charset=UTF-8\\n"';
$out[] = '"Content-Transfer-Encoding: 8bit\\n"';
$out[] = '"POT-Creation-Date: ' . gmdate('Y-m-d H:iO') . '\\n"';
$out[] = '';

$esc = static function ($s) {
    return str_replace(array('\\', '"'), array('\\\\', '\\"'), $s);
};

foreach ($entries as $e) {
    $refs = array_values(array_unique($e['refs']));
    $out[] = '#: ' . implode(' ', $refs);
    $out[] = 'msgid "' . $esc($e['singular']) . '"';
    if (null !== $e['plural']) {
        $out[] = 'msgstr[0] ""';
        $out[] = 'msgstr[1] ""';
    } else {
        $out[] = 'msgstr ""';
    }
    $out[] = '';
}

$pot_path = $root . '/languages/acf-craftstudio.pot';
file_put_contents($pot_path, implode("\n", $out));
echo "wrote $pot_path (" . count($entries) . " unique strings from $total occurrences across " . count($files) . " files)\n";
