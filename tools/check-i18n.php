<?php
$files = array_merge( glob( 'includes/*.php' ), glob( 'admin/views/*.php' ), glob( 'admin/*.php' ), array( 'acf-craftstudio.php', 'uninstall.php' ) );
$funcs  = 'esc_html__|esc_attr__|esc_html_x|esc_attr_x|__|_x|_e|esc_html_e|esc_attr_e|_ex|esc_html_ex|esc_attr_ex';
$call_re = '/(?<![A-Za-z0-9_$])(' . $funcs . ')\(\s*(\'(?:[^\'\\\\]|\\\\.)*\'|"(?:[^"\\\\]|\\\\.)*")/s';
$ph_re   = '/%(?:\d+\$)?[bcdeEfFgGosuxX]|%\.\d*[bcdeEfFgGosuxX]/';
$miss    = 0;
foreach ( $files as $f ) {
	if ( ! is_file( $f ) ) {
		continue;
	}
	$src = file_get_contents( $f );
	if ( ! preg_match_all( $call_re, $src, $m, PREG_SET_ORDER | PREG_OFFSET_CAPTURE ) ) {
		continue;
	}
	foreach ( $m as $mm ) {
		$inner = substr( $mm[2][0], 1, -1 );
		if ( ! preg_match( $ph_re, $inner ) ) {
			continue;
		}
		$pos    = $mm[0][1];
		$window = substr( $src, max( 0, $pos - 600 ), min( 600, $pos ) );
		$covered = false;
		if ( false !== strpos( $window, 'translators:' ) ) {
			$tail = substr( $window, strrpos( $window, 'translators:' ) );
			if ( ! preg_match( '/[;{}?]/', $tail ) ) {
				$covered = true;
			}
		}
		if ( ! $covered ) {
			$miss++;
			echo $f . ':' . substr_count( substr( $src, 0, $pos ), "\n" ) . ' ' . substr( $mm[0][0], 0, 100 ) . "\n";
		}
	}
}
echo "MISSING=$miss\n";
