<?php
$files = array( 'includes/class-scaffolder.php', 'includes/class-asset-manager.php' );
foreach ( $files as $f ) {
	$src = file_get_contents( $f );
	preg_match_all( '/<<<\s*([\'"]?)([A-Za-z_][A-Za-z0-9_]*)\1[^\n]*\n(.*?)\n[ \t]*\2[ \t]*;/s', $src, $m, PREG_SET_ORDER );
	foreach ( $m as $mm ) {
		if ( "'" === $mm[1] ) {
			continue; // nowdoc: literal
		}
		$body = $mm[3];
		// Find every $ not preceded by backslash, show 30 chars of context.
		if ( preg_match_all( '/(?<!\\\\)\$(.)/s', $body, $t, PREG_OFFSET_CAPTURE ) ) {
			foreach ( $t[0] as $hit ) {
				$pos  = $hit[1];
				$frag = substr( $body, max( 0, $pos - 5 ), 40 );
				$frag = str_replace( array( "\n", "\t" ), array( '\n', '\t' ), $frag );
				// only report interesting: $ followed by non-letter, or letter-var followed by [ or ->
				if ( preg_match( '/^\$[A-Za-z_]/', substr( $body, $pos ) ) ) {
					$after = substr( $body, $pos );
					if ( preg_match( '/^\$[A-Za-z_][A-Za-z0-9_]*(\[|->)/', $after ) ) {
						echo "COMPLEX $f :: ...$frag...\n";
					}
				} else {
					echo "ODD $f :: ...$frag...\n";
				}
			}
		}
	}
}
echo "done\n";
