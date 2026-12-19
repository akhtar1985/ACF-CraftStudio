<?php
/**
 * Convert heredoc/nowdoc expressions to concatenated single-quoted strings
 * (WordPress.org PluginCheck bans <<< syntax).
 * Usage: php tools/convert-heredocs.php <file> [<file>...]
 */

function acfcs_sq( $s ) {
	return "'" . str_replace( array( '\\', "'" ), array( '\\\\', "\\'" ), $s ) . "'";
}

/**
 * Convert one heredoc/nowdoc body to a PHP expression string (concatenation).
 * Returns null on unsupported construct.
 */
function acfcs_heredoc_to_expr( $body, $nowdoc ) {
	if ( $nowdoc ) {
		return acfcs_sq( $body );
	}
	$n    = strlen( $body );
	$i    = 0;
	$lit  = '';
	$expr = '';
	$flush = function () use ( &$lit, &$expr ) {
		if ( '' !== $lit ) {
			$expr .= ( '' === $expr ? '' : ' . ' ) . acfcs_sq( $lit );
			$lit  = '';
		}
	};
	while ( $i < $n ) {
		$c = $body[ $i ];
		// Escaped dollar -> literal $
		if ( '\\' === $c && $i + 1 < $n && '$' === $body[ $i + 1 ] ) {
			$lit .= '$';
			$i   += 2;
			continue;
		}
		// Escaped backslash -> literal backslash
		if ( '\\' === $c && $i + 1 < $n && '\\' === $body[ $i + 1 ] ) {
			$lit .= '\\';
			$i   += 2;
			continue;
		}
		// {$expr} complex interpolation
		if ( '{' === $c && $i + 1 < $n && '$' === $body[ $i + 1 ] ) {
			$j = strpos( $body, '}', $i + 2 );
			if ( false === $j ) {
				fwrite( STDERR, "no-close-brace at $i: " . substr( $body, $i, 80 ) . "\n" );
				return null;
			}
			$inner = substr( $body, $i + 1, $j - $i - 1 );
			if ( ! preg_match( '/^\$[A-Za-z_][A-Za-z0-9_]*(\[[^\]]*\]|->[A-Za-z_][A-Za-z0-9_]*)?$/', $inner ) ) {
				fwrite( STDERR, "bad-inner [$inner] at $i\n" );
				return null; // unsupported expression
			}
			$flush();
			$expr .= ( '' === $expr ? '' : ' . ' ) . $inner;
			$i     = $j + 1;
			continue;
		}
		// Bare $var (and $var[0] / $var[] simple-index form)
		if ( '$' === $c && $i + 1 < $n && ( ctype_alpha( $body[ $i + 1 ] ) || '_' === $body[ $i + 1 ] ) ) {
			if ( ! preg_match( '/\G\$[A-Za-z_][A-Za-z0-9_]*/', $body, $mm, 0, $i ) ) {
				fwrite( STDERR, "bare-var-fail at $i: " . substr( $body, $i, 60 ) . "\n" );
				return null;
			}
			$token = $mm[0];
			$end   = $i + strlen( $token );
			// simple index: $a[0] or $a[]  (quoted keys do NOT interpolate bare)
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

$ok = true;
foreach ( array_slice( $argv, 1 ) as $file ) {
	$src = file_get_contents( $file );
	$pattern = '/<<<\s*([\'"]?)([A-Za-z_][A-Za-z0-9_]*)\1[^\n]*\r?\n(.*?)\r?\n[ \t]*\2(?![A-Za-z0-9_])/s';
	if ( ! preg_match_all( $pattern, $src, $m, PREG_SET_ORDER | PREG_OFFSET_CAPTURE ) ) {
		echo "no heredocs in $file\n";
		continue;
	}
	// Replace from last to first so offsets stay valid.
	$matches = array_reverse( $m );
	$count   = 0;
	foreach ( $matches as $mm ) {
		$nowdoc = "'" === $mm[1][0];
		$expr   = acfcs_heredoc_to_expr( $mm[3][0], $nowdoc );
		if ( null === $expr ) {
			echo "UNSUPPORTED construct in $file near offset {$mm[0][1]}\n";
			$ok    = false;
			continue;
		}
		// Full match spans <<<TAG ... \nTAG  (closing marker, no trailing ;)
		$replacement = $expr;
		$src         = substr( $src, 0, $mm[0][1] ) . $replacement . substr( $src, $mm[0][1] + strlen( $mm[0][0] ) );
		$count++;
	}
	file_put_contents( $file, $src );
	echo "$file: converted $count heredoc(s)\n";
}
exit( $ok ? 0 : 1 );
