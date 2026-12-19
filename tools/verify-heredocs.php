<?php
/**
 * Verify heredoc->string conversion produced identical output.
 * For each original heredoc (git HEAD), reconstruct the converted expression,
 * confirm it exists verbatim in the working file, then eval() both sides with
 * dummy variables and compare.
 */

function acfcs_sq( $s ) {
	return "'" . str_replace( array( '\\', "'" ), array( '\\\\', "\\'" ), $s ) . "'";
}

function acfcs_heredoc_to_expr( $body, $nowdoc ) {
	if ( $nowdoc ) {
		return acfcs_sq( $body );
	}
	$n     = strlen( $body );
	$i     = 0;
	$lit   = '';
	$expr  = '';
	$flush = function () use ( &$lit, &$expr ) {
		if ( '' !== $lit ) {
			$expr .= ( '' === $expr ? '' : ' . ' ) . acfcs_sq( $lit );
			$lit   = '';
		}
	};
	while ( $i < $n ) {
		$c = $body[ $i ];
		if ( '\\' === $c && $i + 1 < $n && '$' === $body[ $i + 1 ] ) {
			$lit .= '$';
			$i   += 2;
			continue;
		}
		if ( '\\' === $c && $i + 1 < $n && '\\' === $body[ $i + 1 ] ) {
			$lit .= '\\';
			$i   += 2;
			continue;
		}
		if ( '{' === $c && $i + 1 < $n && '$' === $body[ $i + 1 ] ) {
			$j    = strpos( $body, '}', $i + 2 );
			$inner = substr( $body, $i + 1, $j - $i - 1 );
			$flush();
			$expr .= ( '' === $expr ? '' : ' . ' ) . $inner;
			$i     = $j + 1;
			continue;
		}
		if ( '$' === $c && $i + 1 < $n && ( ctype_alpha( $body[ $i + 1 ] ) || '_' === $body[ $i + 1 ] ) ) {
			preg_match( '/\G\$[A-Za-z_][A-Za-z0-9_]*/', $body, $mm, 0, $i );
			$token = $mm[0];
			$end   = $i + strlen( $token );
			if ( $end < $n && '[' === $body[ $end ] && preg_match( '/\G\[(?:[0-9]+)?\]/', $body, $im, 0, $end ) ) {
				$token .= $im[0];
				$end   += strlen( $im[0] );
			}
			$flush();
			$expr .= ( '' === $expr ? '' : ' . ' ) . $token;
			$i     = $end;
			continue;
		}
		$lit .= $c;
		$i++;
	}
	$flush();
	return '' === $expr ? acfcs_sq( '' ) : '(' . $expr . ')';
}

$files = array(
	'includes/class-scaffolder.php',
	'includes/class-asset-manager.php',
);
$hd_pattern = '/<<<\s*([\'"]?)([A-Za-z_][A-Za-z0-9_]*)\1[^\n]*\r?\n(.*?)\r?\n[ \t]*\2(?![A-Za-z0-9_])/s';

$all_vars  = array();
$ok = 0;
$bad = 0;

foreach ( $files as $file ) {
	$old_src = shell_exec( 'git show HEAD:' . escapeshellarg( $file ) );
	$new_src = file_get_contents( $file );
	// Working tree uses CRLF (core.autocrlf); git blob is LF. Normalize old
	// source to the working file's line endings so bodies match byte-for-byte.
	if ( false !== strpos( $new_src, "\r\n" ) && false === strpos( $old_src, "\r" ) ) {
		$old_src = str_replace( "\n", "\r\n", $old_src );
	}

	preg_match_all( $hd_pattern, $old_src, $old_m, PREG_SET_ORDER );
	echo "$file: " . count( $old_m ) . " heredocs\n";

	// gather var names
	foreach ( $old_m as $mm ) {
		if ( "'" === $mm[1] ) {
			continue;
		}
		preg_match_all( '/\$\{([^}]*)\}|(?<!\\\\)\$([A-Za-z_][A-Za-z0-9_]*)/', $mm[3], $vm, PREG_SET_ORDER );
		foreach ( $vm as $v ) {
			$name = ltrim( '' !== $v[1] ? $v[1] : $v[2], '$' );
			if ( preg_match( '/^[A-Za-z_][A-Za-z0-9_]*$/', $name ) ) {
				$all_vars[ $name ] = true;
			}
		}
	}

	$search_from = 0;
	foreach ( $old_m as $idx => $mm ) {
		$nowdoc = "'" === $mm[1];
		$expr   = acfcs_heredoc_to_expr( $mm[3], $nowdoc );

		// locate expr verbatim in new source, in order
		$pos = strpos( $new_src, $expr, $search_from );
		if ( false === $pos ) {
			echo "  #$idx MISSING expr in new file\n";
			$bad++;
			continue;
		}
		$search_from = $pos + strlen( $expr );

		// define vars
		foreach ( array_keys( $all_vars ) as $v ) {
			if ( ! isset( $GLOBALS[ 'HDV_' . $v ] ) ) {
				$GLOBALS[ 'HDV_' . $v ] = 'VAL_' . $v;
			}
		}
		// extract variable names and create local vars via eval-friendly approach:
		// build a function once per file is complex; instead eval in a scope where
		// we extract-assign all vars.
		$assign = '';
		foreach ( array_keys( $all_vars ) as $v ) {
			$assign .= '$' . $v . " = 'VAL_" . $v . "';\n";
		}

		$old_code = $assign . 'return ' . $mm[0] . ';';
		$new_code = $assign . 'return ' . $expr . ';';

		$out_old = eval( $old_code );
		$out_new = eval( $new_code );

		if ( $out_old === $out_new ) {
			$ok++;
		} else {
			$bad++;
			echo "  #$idx MISMATCH (old " . strlen( (string) $out_old ) . "b vs new " . strlen( (string) $out_new ) . "b)\n";
			for ( $k = 0; $k < max( strlen( (string) $out_old ), strlen( (string) $out_new ) ); $k++ ) {
				if ( ( $out_old[ $k ] ?? '' ) !== ( $out_new[ $k ] ?? '' ) ) {
					echo "    first diff at $k: old=" . bin2hex( substr( (string) $out_old, max( 0, $k - 10 ), 25 ) ) . " new=" . bin2hex( substr( (string) $out_new, max( 0, $k - 10 ), 25 ) ) . "\n";
					break;
				}
			}
		}
	}
}
echo "RESULT: ok=$ok bad=$bad vars=" . count( $all_vars ) . "\n";
