<?php
$files  = array_merge( glob( 'includes/*.php' ), glob( 'admin/views/*.php' ), glob( 'admin/*.php' ), array( 'acf-craftstudio.php', 'uninstall.php' ) );
$funcs  = 'esc_html__|esc_attr__|esc_html_x|esc_attr_x|__|_x|_e|esc_html_e|esc_attr_e|_ex|esc_html_ex|esc_attr_ex';
$call_re = '/(?<![A-Za-z0-9_$])(' . $funcs . ')\(\s*(\'(?:[^\'\\\\]|\\\\.)*\'|"(?:[^"\\\\]|\\\\.)*")/s';
foreach ( $files as $f ) {
	if ( ! is_file( $f ) ) {
		continue;
	}
	$src = file_get_contents( $f );
	if ( ! preg_match_all( $call_re, $src, $m, PREG_SET_ORDER ) ) {
		continue;
	}
	foreach ( $m as $mm ) {
		$inner = substr( $mm[2], 1, -1 );
		preg_match_all( '/%(?:\d+\$)?[bcdeEfFgGosuxX]/', $inner, $pm );
		if ( count( $pm[0] ) > 1 && ! preg_match( '/%\d+\$/', $inner ) ) {
			echo $f . ': ' . substr( $inner, 0, 90 ) . "\n";
		}
	}
}
echo "done\n";
