<?php
/**
 * One-off: add /* translators: * / comments before i18n calls whose format
 * string contains placeholders, and renumber unordered placeholder sequences.
 * Usage: php tools/fix-i18n.php <file> [<file>...]
 */

$files = array_slice( $argv, 1 );
if ( ! $files ) {
	$it = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( __DIR__ . '/../includes' ) );
	foreach ( $it as $f ) {
		if ( $f->isFile() && 'php' === $f->getExtension() ) {
			$files[] = $f->getPathname();
		}
	}
	$it = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( __DIR__ . '/../admin' ) );
	foreach ( $it as $f ) {
		if ( $f->isFile() && 'php' === $f->getExtension() ) {
			$files[] = $f->getPathname();
		}
	}
	$files[] = __DIR__ . '/../acf-craftstudio.php';
	$files[] = __DIR__ . '/../uninstall.php';
}

// i18n functions taking ( 'format', 'textdomain' [, ...] )
$funcs = 'esc_html__|esc_attr__|esc_html_x|esc_attr_x|__|_x|_e|esc_html_e|esc_attr_e|_ex|esc_html_ex|esc_attr_ex';
$call_re = '/(?<![A-Za-z0-9_$])(' . $funcs . ')\(\s*(\'(?:[^\'\\\\]|\\\\.)*\'|"(?:[^"\\\\]|\\\\.)*")/s';
$ph_re   = '/%(?:\d+\$)?[bcdeEfFgGosuxX]/';

$total_comments = 0;
$total_renumber = 0;

foreach ( $files as $file ) {
	$src = file_get_contents( $file );
	if ( false === $src ) {
		continue;
	}

	// Collect edits as [pos, remove_len, insert_text] applied right-to-left.
	$edits = array();
	$offset = 0;

	if ( ! preg_match_all( $call_re, $src, $m, PREG_SET_ORDER | PREG_OFFSET_CAPTURE ) ) {
		continue;
	}

	foreach ( $m as $mm ) {
		$pos   = $mm[0][1];
		$func  = $mm[1][0];
		$lit   = $mm[2][0]; // quoted literal incl. quotes
		$inner = substr( $lit, 1, -1 );

		// Find placeholders.
		preg_match_all( $ph_re, $inner, $pm );
		if ( ! $pm[0] ) {
			continue;
		}
		$phs = $pm[0];

		// Does a translators comment already cover this call?
		$window = substr( $src, max( 0, $pos - 600 ), min( 600, $pos ) );
		$covered = false;
		if ( false !== strpos( $window, 'translators:' ) ) {
			$tail = substr( $window, strrpos( $window, 'translators:' ) );
			// covered if no statement boundary between comment and call
			if ( ! preg_match( '/[;{}?]/', $tail ) ) {
				$covered = true;
			}
		}

		// Build new literal (renumber unordered placeholders).
		$new_inner = $inner;
		$renumbered = false;
		$has_numbered = (bool) preg_match( '/%\d+\$/', $inner );
		if ( ! $has_numbered && count( $phs ) > 1 ) {
			$renumbered = true;
			$i = 0;
			$new_inner = preg_replace_callback(
				'/%([bcdeEfFgGosuxX])/',
				static function ( $r ) use ( &$i ) {
					$i++;
					return '%' . $i . '$' . $r[1];
				},
				$inner
			);
		}

		// Recompute placeholders for the translators comment.
		preg_match_all( '/%(\d+)\$([bcdeEfFgGosuxX])|%([bcdeEfFgGosuxX])/', $new_inner, $fm, PREG_SET_ORDER );
		$desc = array();
		foreach ( $fm as $f ) {
			if ( isset( $f[3] ) && '' !== $f[3] ) {
				$type = $f[3];
				$desc[] = ( 's' === $type || 'u' === $type || 'x' === $type || 'X' === $type || 'o' === $type || 'b' === $type || 'c' === $type || 'e' === $type || 'E' === $type || 'G' === $type || 'g' === $type ) ? '%s: text' : '%d: number';
			} else {
				$num = $f[1];
				$type = $f[2];
				$desc[] = $num . ': ' . ( in_array( $type, array( 'd', 'i', 'f', 'F' ), true ) ? 'number' : 'text' );
			}
		}
		// de-dup consecutive identical desc entries keep order
		$desc = array_values( array_unique( $desc ) );
		$comment = '/* translators: ' . implode( ', ', $desc ) . ' */ ';

		// Apply: optionally swap literal, then insert comment before func name.
		// Group 2 (the literal) offset within the whole match.
		$lit_pos = $pos + strpos( $mm[0][0], $lit );
		if ( $renumbered ) {
			$edits[] = array( $lit_pos, strlen( $lit ), $lit[0] . $new_inner . $lit[0] );
		}
		if ( ! $covered ) {
			$edits[] = array( $pos, 0, $comment );
			$total_comments++;
		}
		if ( $renumbered ) {
			$total_renumber++;
		}
	}

	if ( ! $edits ) {
		continue;
	}
	// apply right-to-left
	usort( $edits, function ( $a, $b ) { return $b[0] - $a[0]; } );
	foreach ( $edits as $e ) {
		$src = substr( $src, 0, $e[0] ) . $e[2] . substr( $src, $e[0] + $e[1] );
	}
	file_put_contents( $file, $src );
}
echo "TOTAL comments=$total_comments renumbered=$total_renumber\n";
