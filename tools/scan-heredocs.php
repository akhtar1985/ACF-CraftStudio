<?php
$files = array( 'includes/class-scaffolder.php', 'includes/class-asset-manager.php' );
foreach ( $files as $f ) {
	$src  = file_get_contents( $f );
	$offs = 0;
	// Match <<<TAG or <<<'TAG' ... TAG; (closing marker may be indented, PHP 7.3+)
	if ( ! preg_match_all( '/<<<\s*([\'"]?)([A-Za-z_][A-Za-z0-9_]*)\1[^\n]*\n(.*?)\n[ \t]*\2[ \t]*;/s', $src, $m, PREG_SET_ORDER | PREG_OFFSET_CAPTURE ) ) {
		echo "NO MATCHES in $f\n";
		continue;
	}
	foreach ( $m as $mm ) {
		$body    = $mm[3][0];
		$nowdoc  = "'" === $mm[1][0];
		$line    = substr_count( substr( $src, 0, $mm[0][1] ), "\n" ) + 1;
		$tag     = $mm[2][0];
		echo "=== $f:$line tag=$tag nowdoc=" . ( $nowdoc ? 'Y' : 'N' ) . ' len=' . strlen( $body ) . "\n";
		preg_match_all( '/\$\{[^}]*\}|(?<!\\\\)\$[A-Za-z_][A-Za-z0-9_]*/', $body, $b );
		$interp = array_unique( $b[0] );
		echo '  interp: ' . implode( ' | ', array_slice( $interp, 0, 40 ) ) . ( count( $interp ) > 40 ? ' ...(' . count( $interp ) . ')' : '' ) . "\n";
		preg_match_all( '/\\\\\$/', $body, $e );
		echo '  escaped-$ count: ' . count( $e[0] ) . "\n";
		// other backslash escapes present?
		preg_match_all( '/\\\\./', $body, $x );
		echo '  backslash-seq sample: ' . implode( ' | ', array_slice( array_unique( $x[0] ), 0, 20 ) ) . "\n";
	}
}
