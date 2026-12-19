<?php
/**
 * Smart asset enqueue, duplicate-library guard, and frontend weight checks.
 *
 * @package ACF_CraftStudio
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// var_export() calls below serialize values into generated PHP code strings — not debug output.
// phpcs:ignoreFile WordPress.PHP.DevelopmentFunctions.error_log_var_export

/**
 * Asset manager.
 */
class ACFCS_Asset_Manager {

	/**
	 * Known frontend libraries to detect duplicate copies of.
	 *
	 * @return array
	 */
	public function library_patterns() {
		$patterns = array(
			'jquery'       => array(
				'label'   => 'jQuery',
				'pattern' => '/jquery(?:[.\-]?\d+(?:[.\-]\d+)*)?(?:\.min)?\.js/i',
			),
			'swiper'       => array(
				'label'   => 'Swiper',
				'pattern' => '/swiper/i',
			),
			'slick'        => array(
				'label'   => 'Slick',
				'pattern' => '/slick/i',
			),
			'gsap'         => array(
				'label'   => 'GSAP',
				'pattern' => '/gsap|tweenmax|timelinemax/i',
			),
			'bootstrap'    => array(
				'label'   => 'Bootstrap',
				'pattern' => '/bootstrap/i',
			),
			'aos'          => array(
				'label'   => 'AOS',
				'pattern' => '/\baos\b/i',
			),
			'owl'          => array(
				'label'   => 'Owl Carousel',
				'pattern' => '/owl[.\-]?carousel|owl\.js/i',
			),
			'fancybox'     => array(
				'label'   => 'Fancybox',
				'pattern' => '/fancybox/i',
			),
			'isotope'      => array(
				'label'   => 'Isotope',
				'pattern' => '/isotope/i',
			),
			'locomotive'   => array(
				'label'   => 'Locomotive Scroll',
				'pattern' => '/locomotive|lenis/i',
			),
			'three'        => array(
				'label'   => 'Three.js',
				'pattern' => '/three(?:\.min)?\.js/i',
			),
			'chart'        => array(
				'label'   => 'Chart.js',
				'pattern' => '/chart(?:\.min)?\.js/i',
			),
			'lightgallery' => array(
				'label'   => 'lightGallery',
				'pattern' => '/lightgallery/i',
			),
			'select2'      => array(
				'label'   => 'Select2',
				'pattern' => '/select2/i',
			),
			'moment'       => array(
				'label'   => 'Moment.js',
				'pattern' => '/moment(?:\.min)?\.js/i',
			),
			'lodash'       => array(
				'label'   => 'Lodash',
				'pattern' => '/lodash(?:\.min)?\.js/i',
			),
			'alpine'       => array(
				'label'   => 'Alpine.js',
				'pattern' => '/alpine(?:js)?(?:\.min)?\.js/i',
			),
			'htmx'         => array(
				'label'   => 'htmx',
				'pattern' => '/htmx(?:\.min)?\.js/i',
			),
			'splide'       => array(
				'label'   => 'Splide',
				'pattern' => '/splide/i',
			),
			'glide'        => array(
				'label'   => 'Glide.js',
				'pattern' => '/glide(?:\.min)?\.js/i',
			),
			'magnific'     => array(
				'label'   => 'Magnific Popup',
				'pattern' => '/magnific[.\-]?popup/i',
			),
			'waypoints'    => array(
				'label'   => 'Waypoints',
				'pattern' => '/waypoints/i',
			),
			'typed'        => array(
				'label'   => 'Typed.js',
				'pattern' => '/typed(?:\.min)?\.js/i',
			),
			'anime'        => array(
				'label'   => 'Anime.js',
				'pattern' => '/anime(?:\.min)?\.js/i',
			),
			'lottie'       => array(
				'label'   => 'Lottie',
				'pattern' => '/lottie/i',
			),
			'plyr'         => array(
				'label'   => 'Plyr',
				'pattern' => '/\bplyr\b/i',
			),
			'videojs'      => array(
				'label'   => 'Video.js',
				'pattern' => '/video(?:\.min)?\.js|video-js/i',
			),
			'lazysizes'    => array(
				'label'   => 'lazysizes',
				'pattern' => '/lazysizes/i',
			),
			'particles'    => array(
				'label'   => 'particles.js / tsParticles',
				'pattern' => '/particles(?:\.min)?\.js|tsparticles/i',
			),
			'tilt'         => array(
				'label'   => 'Tilt.js',
				'pattern' => '/(?:vanilla-)?tilt(?:\.min)?\.js/i',
			),
		);

		/**
		 * Filter the library patterns scanned by the duplicate-library guard.
		 *
		 * @param array<string,array{label:string,pattern:string}> $patterns Library patterns.
		 */
		return (array) apply_filters( 'acfcs_library_patterns', $patterns );
	}

	/**
	 * List PHP files from the active theme (and parent theme).
	 *
	 * @param int $limit Maximum files.
	 * @return array
	 */
	public function theme_php_files( $limit = 500 ) {
		$limit = max( 50, absint( $limit ) );
		$dirs  = array( get_stylesheet_directory() );

		if ( get_stylesheet_directory() !== get_template_directory() ) {
			$dirs[] = get_template_directory();
		}

		$files   = array();
		$limited = false;

		foreach ( array_unique( $dirs ) as $dir ) {
			if ( ! is_dir( $dir ) ) {
				continue;
			}

			try {
				$iterator = new RecursiveIteratorIterator(
					new RecursiveCallbackFilterIterator(
						new RecursiveDirectoryIterator( $dir, FilesystemIterator::SKIP_DOTS ),
						static function ( $current ) {
							if ( $current->isDir() ) {
								return ! in_array( $current->getFilename(), array( 'node_modules', 'vendor', '.git', 'acf-json' ), true );
							}

							return 'php' === strtolower( $current->getExtension() );
						}
					)
				);

				foreach ( $iterator as $file ) {
					if ( count( $files ) >= $limit ) {
						$limited = true;
						break 2;
					}

					$files[] = wp_normalize_path( $file->getPathname() );
				}
			} catch ( Exception $e ) {
				continue;
			}
		}

		return array(
			'files'   => $files,
			'limited' => $limited,
		);
	}

	/**
	 * Extract enqueue/register calls from a PHP source string.
	 *
	 * @param string $file    File path.
	 * @param string $contents File contents.
	 * @return array
	 */
	public function extract_enqueues( $file, $contents ) {
		$items = array();

		$pattern = '/(wp_enqueue_script|wp_register_script|wp_enqueue_style|wp_register_style|wp_dequeue_script|wp_deregister_script|wp_dequeue_style|wp_deregister_style)\s*\(\s*([\'"])([^\'"]+)\2/is';

		if ( ! preg_match_all( $pattern, $contents, $matches, PREG_OFFSET_CAPTURE ) ) {
			return $items;
		}

		foreach ( $matches[0] as $index => $match ) {
			$offset = $match[1];
			$line   = substr_count( substr( $contents, 0, $offset ), "\n" ) + 1;
			$func   = strtolower( $matches[1][ $index ][0] );
			$handle = sanitize_key( $matches[3][ $index ][0] );

			$line_start = strrpos( substr( $contents, 0, $offset ), "\n" );
			$line_start = false === $line_start ? 0 : $line_start + 1;
			$line_text  = substr( $contents, $line_start, 300 );

			if ( preg_match( '/^\s*(?:\/\/|\*)/', $line_text ) ) {
				continue;
			}

			$tail = substr( $contents, $offset, 500 );
			$src  = '';

			// Anchor to THIS call's arguments: handle first, literal src second.
			// (An unanchored search picks up strings from later calls in the file.)
			if ( preg_match( '/^[^\(]*\(\s*([\'"])[^\'"]+\1\s*,\s*([\'"])([^\'"]+)\2/', $tail, $src_match ) ) {
				$src = $src_match[3];
			}

			// Full call text via balanced parentheses (strings/comments aware),
			// used for the per-row "Copy snippet" action and accurate arg checks.
			$open_pos = $offset + ( false === strpos( $match[0], '(' ) ? 0 : strpos( $match[0], '(' ) );
			$call_full = '';
			$call_args = '';
			$depth = 0; $in_s = false; $in_d = false; $in_line = false; $in_block = false; $clen = strlen( $contents );
			for ( $ci = $open_pos; $ci < $clen; $ci++ ) {
				$ch = $contents[ $ci ]; $next = ( $ci + 1 < $clen ) ? $contents[ $ci + 1 ] : '';
				if ( $in_line ) { if ( "\n" === $ch ) { $in_line = false; } continue; }
				if ( $in_block ) { if ( '*' === $ch && '/' === $next ) { $in_block = false; $ci++; } continue; }
				if ( $in_s ) { if ( '\\' === $ch ) { $ci++; } elseif ( "'" === $ch ) { $in_s = false; } continue; }
				if ( $in_d ) { if ( '\\' === $ch ) { $ci++; } elseif ( '"' === $ch ) { $in_d = false; } continue; }
				if ( '/' === $ch && '/' === $next ) { $in_line = true; $ci++; continue; }
				if ( '/' === $ch && '*' === $next ) { $in_block = true; $ci++; continue; }
				if ( "'" === $ch ) { $in_s = true; continue; }
				if ( '"' === $ch ) { $in_d = true; continue; }
				if ( '(' === $ch ) { $depth++; continue; }
				if ( ')' === $ch ) {
					$depth--;
					if ( 0 === $depth ) {
						$call_full = trim( substr( $contents, $offset, $ci - $offset + 1 ) );
						$call_args = substr( $contents, $open_pos + 1, $ci - $open_pos - 1 );
						break;
					}
				}
			}
			if ( '' === $call_args ) {
				$call_args = substr( $contents, $offset, 800 );
				$call_full = trim( $call_args );
			}

			// Loading strategy / footer placement detected in this call's args.
			$strategy  = '';
			if ( preg_match( "/'strategy'\s*=>\s*'(defer|async)'/", $call_args, $sm ) ) {
				$strategy = $sm[1];
			} elseif ( preg_match( '/\bdefer\b/', $call_args ) ) {
				$strategy = 'defer';
			} elseif ( preg_match( '/\basync\b/', $call_args ) ) {
				$strategy = 'async';
			}
			$in_footer = (bool) preg_match( "/'in_footer'\s*=>\s*true|,\s*true\s*\)/", $call_args );

			// Conditional scope inferred from conditions around this call in the file.
			// The wrapper (and its ACFCS-SCOPE tag) is emitted ABOVE the first
			// statement of the block, so anchor on the enclosing function opener.
			$anchor      = strrpos( substr( $contents, 0, $offset ), 'function' );
			$anchor      = false === $anchor ? max( 0, $offset - 1200 ) : $anchor;
			$scope_ctx   = substr( $contents, max( 0, $anchor - 200 ), ( $offset - $anchor ) + 1000 );
			$scope_info  = $this->scope_from_context( $scope_ctx );
			$scope     = $scope_info['scope'];
			$scope_val = $scope_info['value'];

			$items[] = array(
				'type'       => ( false !== strpos( $func, 'script' ) ) ? 'script' : 'style',
				'action'     => ( false !== strpos( $func, 'dequeue' ) || false !== strpos( $func, 'deregister' ) ) ? 'dequeue' : ( false !== strpos( $func, 'enqueue' ) ? 'enqueue' : 'register' ),
				'handle'     => $handle,
				'src'        => $src,
				'strategy'   => $strategy,
				'in_footer'  => $in_footer,
				'scope'      => $scope,
				'scope_value'=> $scope_val,
				'file'       => $file,
				'line'       => $line,
				'code'       => trim( wp_strip_all_tags( $match[0] ) ),
				'call'       => strlen( $call_full ) > 600 ? substr( $call_full, 0, 600 ) . '…' : $call_full,
			);
		}

		// Variant D: a generated rules block centres on its wrapper if(): the
		// enqueue call below is the real asset, the dequeue/deregister calls
		// above it only prepare the re-enqueue (same last word as "enqueue").
		return array_values(
			array_filter(
				$items,
				static function ( $it ) {
					return 'dequeue' !== $it['action'];
				}
			)
		);
	}

	/**
	 * Infer the conditional scope of an enqueue call from nearby source text.
	 *
	 * @param string $ctx Source window around the call.
	 * @return array{scope:string,value:string}
	 */
	public function scope_from_context( $ctx ) {
		$scope = 'Global';
		$value = '';

		if ( preg_match( '/ACFCS-SCOPE:\s*([A-Za-z ]+)(?::([^\r\n]*))?/', $ctx, $sm_tag ) ) {
			// Explicit tag written by build_rules_file(): exact round-trip.
			$scope = trim( $sm_tag[1] );
			$value = trim( (string) ( $sm_tag[2] ?? '' ) );
			if ( ! in_array( $scope, array( 'Global', 'Front Page', 'Page', 'Post Type', 'Post Type Archive', 'Page Template', 'ACF Layout' ), true ) ) {
				$scope = 'Global';
				$value = '';
			}
			return array( 'scope' => $scope, 'value' => $value );
		}

		if ( preg_match( '/have_rows|get_row_layout|has_block/', $ctx ) ) {
			$scope = 'ACF Layout';
			if ( preg_match( '/have_rows\s*\(\s*[\'"]([^\'"]+)[\'"]\s*\)/', $ctx, $sm_rows ) ) {
				$value = sanitize_key( $sm_rows[1] );
				if ( preg_match( '/[\'"]([a-z0-9_\-]+)[\'"]\s*===\s*get_row_layout\(\)/', $ctx, $sm_layout ) ) {
					$value .= ':' . sanitize_key( $sm_layout[1] );
				}
			}
		} elseif ( preg_match( '/is_page_template\s*\(\s*[\'"]([^\'"]+)[\'"]/', $ctx, $sm_tpl ) ) {
			$scope = 'Page Template';
			$value = $sm_tpl[1];
		} elseif ( preg_match( '/is_front_page|is_home\s*\(/', $ctx ) ) {
			$scope = 'Front Page';
		} elseif ( preg_match( '/is_post_type_archive\s*\(\s*[\'"]([^\'"]+)[\'"]/', $ctx, $sm_arc ) ) {
			$scope = 'Post Type Archive';
			$value = sanitize_key( $sm_arc[1] );
		} elseif ( preg_match( '/is_page\s*\(\s*[\'"]?([a-z0-9_\-]+)[\'"]?\s*\)/i', $ctx, $sm_page ) ) {
			$scope = 'Page';
			$value = $sm_page[1];
		} elseif ( preg_match( '/is_singular\s*\(\s*[\'"]([^\'"]+)[\'"]/', $ctx, $sm_sing ) ) {
			$scope = 'Post Type';
			$value = sanitize_key( $sm_sing[1] );
		} elseif ( preg_match( '/is_singular|is_post_type_archive/', $ctx ) ) {
			$scope = 'Post Type';
		}

		return array( 'scope' => $scope, 'value' => $value );
	}

	/**
	 * Scan the active theme for enqueue calls.
	 *
	 * @param int $limit File limit.
	 * @return array
	 */
	public function scan_theme( $limit = 500 ) {
		$listing = $this->theme_php_files( $limit );
		$items   = array();

		foreach ( $listing['files'] as $file ) {
			$contents = @file_get_contents( $file ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- unreadable files are skipped.

			if ( false === $contents ) {
				continue;
			}

			$items = array_merge( $items, $this->extract_enqueues( $file, $contents ) );
		}

		return array(
			'files'   => $listing['files'],
			'count'   => count( $listing['files'] ),
			'limited' => $listing['limited'],
			'items'   => $items,
		);
	}

	/**
	 * Collect registered runtime scripts/styles from WP.
	 *
	 * @return array
	 */
	public function runtime_assets() {
		$out = array(
			'scripts' => array(),
			'styles'  => array(),
		);

		if ( function_exists( 'wp_scripts' ) ) {
			foreach ( wp_scripts()->registered as $handle => $script ) {
				$out['scripts'][] = array(
					'handle' => $handle,
					'src'    => isset( $script->src ) ? (string) $script->src : '',
				);
			}
		}

		if ( function_exists( 'wp_styles' ) ) {
			foreach ( wp_styles()->registered as $handle => $style ) {
				$out['styles'][] = array(
					'handle' => $handle,
					'src'    => isset( $style->src ) ? (string) $style->src : '',
				);
			}
		}

		return $out;
	}

	/**
	 * Match enqueued handles/URLs against known libraries and flag duplicates.
	 *
	 * @param int $limit File scan limit.
	 * @return array
	 */
	public function detect_duplicate_libraries( $limit = 500 ) {
		$scan     = $this->scan_theme( $limit );
		$runtime  = $this->runtime_assets();
		$patterns = $this->library_patterns();
		$groups   = array();

		foreach ( $patterns as $key => $library ) {
			$groups[ $key ] = array(
				'key'       => $key,
				'label'     => $library['label'],
				'matches'   => array(),
				'duplicate' => false,
			);
		}

		foreach ( $scan['items'] as $item ) {
			$haystack = $item['handle'] . ' ' . $item['src'];

			foreach ( $patterns as $key => $library ) {
				if ( preg_match( $library['pattern'], $haystack ) ) {
					$groups[ $key ]['matches'][] = array(
						'source' => 'theme',
						'handle' => $item['handle'],
						'src'    => $item['src'],
						'file'   => $this->relative_theme_path( $item['file'] ),
						'line'   => $item['line'],
					);
				}
			}
		}

		foreach ( array( 'scripts', 'styles' ) as $type ) {
			foreach ( $runtime[ $type ] as $asset ) {
				$haystack = $asset['handle'] . ' ' . $asset['src'];

				foreach ( $patterns as $key => $library ) {
					if ( preg_match( $library['pattern'], $haystack ) ) {
						$groups[ $key ]['matches'][] = array(
							'source' => 'runtime',
							'handle' => $asset['handle'],
							'src'    => $asset['src'],
							'file'   => '',
							'line'   => 0,
						);
					}
				}
			}
		}

		$out = array();

		foreach ( $groups as $group ) {
			$unique = array();

			foreach ( $group['matches'] as $match ) {
				$identity = '' !== $match['handle'] ? $match['handle'] : basename( (string) $match['src'] );
				$url      = $this->strip_query( (string) $match['src'] );
				$unique[ $identity . '|' . $url ] = true;
			}

			$sources = wp_list_pluck( $group['matches'], 'source' );
			$has_theme   = in_array( 'theme', $sources, true );
			$has_runtime = in_array( 'runtime', $sources, true );

			$group['duplicate'] = count( $unique ) > 1 || ( $has_theme && $has_runtime );
			$group['count']     = count( $unique );

			if ( ! empty( $group['matches'] ) ) {
				$out[ $group['key'] ] = $group;
			}
		}

		return $out;
	}

	/**
	 * Strip query string/fragment from a URL.
	 *
	 * @param string $url URL.
	 * @return string
	 */
	private function strip_query( $url ) {
		$url = strtok( $url, '?#' );

		return false === $url ? '' : $url;
	}

	/**
	 * Convert an absolute path to a theme-relative path.
	 *
	 * @param string $path Absolute path.
	 * @return string
	 */
	public function relative_theme_path( $path ) {
		$path     = wp_normalize_path( $path );
		$root     = trailingslashit( wp_normalize_path( get_theme_root() ) );
		$relative = 0 === strpos( $path, $root ) ? substr( $path, strlen( $root ) ) : $path;

		return $relative;
	}

	/**
	 * Escape a value for single-quoted PHP strings.
	 *
	 * @param string $value Value.
	 * @return string
	 */
	private function php_string( $value ) {
		return str_replace( array( '\\', "'" ), array( '\\\\', "\\'" ), (string) $value );
	}

	/**
	 * Build a conditional defer/async enqueue snippet.
	 *
	 * @param array $args Form arguments.
	 * @return string
	 */
	public function build_enqueue_snippet( $args ) {
		$args = wp_parse_args(
			$args,
			array(
				'type'           => 'script',
				'handle'         => '',
				'rel_path'       => '',
				'deps'           => '',
				'condition'      => 'none',
				'condition_value' => '',
				'layout_field'   => '',
				'layout'         => '',
				'strategy'       => 'defer',
				'in_footer'      => 1,
				'filemtime'      => 1,
			)
		);

		$type     = 'style' === $args['type'] ? 'style' : 'script';
		$handle   = sanitize_key( $args['handle'] );
		$handle   = '' !== $handle ? $handle : ( 'style' === $type ? 'craftstudio-style' : 'craftstudio-script' );
		$rel_path = preg_replace( '/[^A-Za-z0-9_\-\.\/]/', '', (string) $args['rel_path'] );
		$rel_path = '/' . ltrim( $rel_path, '/' );

		if ( '.' === $rel_path || '/' === $rel_path || false !== strpos( $rel_path, '..' ) ) {
			$rel_path = 'style' === $type ? '/assets/css/main.css' : '/assets/js/main.js';
		}

		$deps = array_filter( array_map( 'sanitize_key', array_map( 'trim', explode( ',', (string) $args['deps'] ) ) ) );
		$deps = array_values( array_unique( $deps ) );

		$condition       = in_array( $args['condition'], array( 'none', 'page', 'post_type', 'archive', 'template', 'block', 'layout' ), true ) ? $args['condition'] : 'none';
		$condition_value = sanitize_text_field( (string) $args['condition_value'] );
		$layout_field    = sanitize_key( $args['layout_field'] );
		$layout          = sanitize_key( $args['layout'] );
		$strategy        = in_array( $args['strategy'], array( 'defer', 'async', 'none' ), true ) ? $args['strategy'] : 'none';
		$in_footer       = ! empty( $args['in_footer'] );
		$use_filemtime   = ! empty( $args['filemtime'] );

		$conditions = array();

		switch ( $condition ) {
			case 'page':
				if ( '' !== $condition_value ) {
					$target = ctype_digit( $condition_value ) ? $condition_value : "'" . $this->php_string( $condition_value ) . "'";
					$conditions[] = "if ( ! is_page( {$target} ) ) {\n\t\t\treturn;\n\t\t}";
				}
				break;

			case 'post_type':
				$target = '' !== $condition_value ? $condition_value : 'post';
				$conditions[] = "if ( ! is_singular( '" . $this->php_string( $target ) . "' ) ) {\n\t\t\treturn;\n\t\t}";
				break;

			case 'archive':
				if ( '' !== $condition_value ) {
					$conditions[] = "if ( ! is_post_type_archive( '" . $this->php_string( $condition_value ) . "' ) ) {\n\t\t\treturn;\n\t\t}";
				}
				break;

			case 'template':
				$target = '' !== $condition_value ? $condition_value : 'page-templates/default.php';
				$conditions[] = "if ( ! is_page_template( '" . $this->php_string( $target ) . "' ) ) {\n\t\t\treturn;\n\t\t}";
				break;

			case 'block':
				if ( '' !== $condition_value ) {
					$conditions[] = "\$acfcs_post = get_post();\n\n\t\tif ( ! \$acfcs_post || ! has_block( '" . $this->php_string( $condition_value ) . "', \$acfcs_post ) ) {\n\t\t\treturn;\n\t\t}";
				}
				break;

			case 'layout':
				if ( '' !== $layout_field && '' !== $layout ) {
					$conditions[] = "\$acfcs_has_layout = false;\n\n\t\tif ( function_exists( 'have_rows' ) && have_rows( '" . $this->php_string( $layout_field ) . "' ) ) {\n\t\t\twhile ( have_rows( '" . $this->php_string( $layout_field ) . "' ) ) {\n\t\t\t\tthe_row();\n\n\t\t\t\tif ( '" . $this->php_string( $layout ) . "' === get_row_layout() ) {\n\t\t\t\t\t\$acfcs_has_layout = true;\n\t\t\t\t\tbreak;\n\t\t\t\t}\n\t\t\t}\n\t\t\tif ( function_exists( 'reset_rows' ) ) {\n\t\t\t\treset_rows();\n\t\t\t}\n\t\t}\n\n\t\tif ( ! \$acfcs_has_layout ) {\n\t\t\treturn;\n\t\t}";
				}
				break;
		}

		$condition_block = empty( $conditions ) ? '' : implode( "\n\n\t\t", $conditions ) . "\n\n\t\t";

		$deps_code = empty( $deps )
			? 'array()'
			: "array( '" . implode( "', '", $deps ) . "' )";

		$version_code = $use_filemtime ? 'filemtime( $asset_path )' : "'1.0.0'";

		if ( 'script' === $type ) {
			$script_args = "\t\t\tarray(\n\t\t\t\t'in_footer' => " . ( $in_footer ? 'true' : 'false' ) . ",\n";

			if ( 'none' !== $strategy ) {
				$script_args .= "\t\t\t\t'strategy'  => '" . $strategy . "',\n";
			}

			$script_args .= "\t\t\t)";

			$call = "wp_enqueue_script(\n\t\t\t'" . $this->php_string( $handle ) . "',\n\t\t\tget_stylesheet_directory_uri() . \$asset_rel,\n\t\t\t{$deps_code},\n\t\t\t{$version_code},\n{$script_args}\n\t\t);";
		} else {
			$call = "wp_enqueue_style(\n\t\t\t'" . $this->php_string( $handle ) . "',\n\t\t\tget_stylesheet_directory_uri() . \$asset_rel,\n\t\t\t{$deps_code},\n\t\t\t{$version_code}\n\t\t);";
		}

		$condition_label = 'none' === $condition ? 'Every page' : $condition . ( '' !== $condition_value ? ': ' . $condition_value : '' );
		$safe_rel        = $this->php_string( $rel_path );

		return ('/**
 * Conditional asset loading generated by ACF CraftStudio.
 *
 * Asset: ' . $rel_path . '
 * Condition: ' . $condition_label . '
 */
add_action(
	\'wp_enqueue_scripts\',
	function () {
		' . $condition_block . '$asset_rel  = \'' . $safe_rel . '\';
		$asset_path = get_stylesheet_directory() . $asset_rel;

		if ( ! file_exists( $asset_path ) ) {
			return;
		}

		' . $call . '
	}
);');
	}

	/**
	 * Build a duplicate-safe library enqueue snippet.
	 *
	 * @param array $args type, handle, rel_path, deps.
	 * @return string
	 */
	public function build_guard_snippet( $args ) {
		$args = wp_parse_args(
			$args,
			array(
				'type'     => 'script',
				'handle'   => '',
				'rel_path' => '',
				'deps'     => '',
			)
		);

		$type     = 'style' === $args['type'] ? 'style' : 'script';
		$handle   = sanitize_key( $args['handle'] );
		$handle   = '' !== $handle ? $handle : ( 'style' === $type ? 'vendor-style' : 'vendor-library' );
		$rel_path = preg_replace( '/[^A-Za-z0-9_\-\.\/]/', '', (string) $args['rel_path'] );
		$rel_path = '/' . ltrim( $rel_path, '/' );
		if ( false !== strpos( $rel_path, '..' ) ) {
			$rel_path = '/';
		}
		$rel_path = '/' === $rel_path ? ( 'style' === $type ? '/assets/css/library.css' : '/assets/js/library.js' ) : $rel_path;

		$deps        = array_filter( array_map( 'sanitize_key', array_map( 'trim', explode( ',', (string) $args['deps'] ) ) ) );
		$deps_code   = empty( $deps ) ? 'array()' : "array( '" . implode( "', '", array_unique( $deps ) ) . "' )";
		$safe_rel    = $this->php_string( $rel_path );
		$safe_handle = $this->php_string( $handle );

		if ( 'style' === $type ) {
			$is_check   = 'wp_style_is';
			$collection = 'wp_styles()';
			$enqueue    = "wp_enqueue_style(\n\t\t\t'" . $this->php_string( $handle ) . "',\n\t\t\tget_stylesheet_directory_uri() . \$asset_rel,\n\t\t\t{$deps_code},\n\t\t\tfilemtime( \$asset_path )\n\t\t);";
			$guard_msg  = 'stylesheet';
		} else {
			$is_check   = 'wp_script_is';
			$collection = 'wp_scripts()';
			$enqueue    = "wp_enqueue_script(\n\t\t\t'" . $this->php_string( $handle ) . "',\n\t\t\tget_stylesheet_directory_uri() . \$asset_rel,\n\t\t\t{$deps_code},\n\t\t\tfilemtime( \$asset_path ),\n\t\t\tarray(\n\t\t\t\t'in_footer' => true,\n\t\t\t\t'strategy'  => 'defer',\n\t\t\t)\n\t\t);";
			$guard_msg  = 'script';
		}

		return ('/**
 * Duplicate-safe ' . $guard_msg . ' enqueue generated by ACF CraftStudio.
 *
 * 1. Checks the WordPress handle registry and queue.
 * 2. Compares registered source URLs to catch the same ' . $guard_msg . ' under another handle.
 */
add_action(
	\'wp_enqueue_scripts\',
	function () {
		$asset_rel  = \'' . $safe_rel . '\';
		$asset_path = get_stylesheet_directory() . $asset_rel;

		if ( ! file_exists( $asset_path ) ) {
			return;
		}

		$handle = \'' . $safe_handle . '\';

		if ( ' . $is_check . '( $handle, \'registered\' ) || ' . $is_check . '( $handle, \'enqueued\' ) ) {
			return;
		}

		$src      = get_stylesheet_directory_uri() . $asset_rel;
		$existing = wp_list_pluck( ' . $collection . '->registered, \'src\' );

		if ( in_array( $src, $existing, true ) ) {
			return;
		}

		' . $enqueue . '
	}
);');
	}

	/**
	 * Build the persistent asset-rules file content from saved row rules.
	 * Each rule dequeues the original handle and re-enqueues it transformed
	 * (strategy/footer/scope) at priority 100. Core jQuery is never dequeued.
	 *
	 * @param array $rules Sanitized rules: handle,type,src,strategy,scope,scope_value.
	 * @return string PHP file contents.
	 */
	public function build_rules_file( $rules ) {
		// Everything runs inside THIS function's closure only: the generated file
		// becomes part of the theme, so no global helper names may leak into it.
		$lines = array();
		$count = 0;

		foreach ( (array) $rules as $rule ) {
			if ( ! is_array( $rule ) || empty( $rule['handle'] ) || empty( $rule['src'] ) ) {
				continue;
			}
			$handle = sanitize_key( $rule['handle'] );
			$type   = ( isset( $rule['type'] ) && 'style' === $rule['type'] ) ? 'style' : 'script';
			$src    = (string) $rule['src'];
			$strat  = in_array( $rule['strategy'] ?? '', array( 'header', 'footer', 'defer', 'async' ), true ) ? $rule['strategy'] : 'header';
			$scope  = in_array( $rule['scope'] ?? '', array( 'Global', 'Front Page', 'Page', 'Post Type', 'Post Type Archive', 'Page Template', 'ACF Layout' ), true ) ? $rule['scope'] : 'Global';
			$sval   = sanitize_text_field( $rule['scope_value'] ?? '' );

			if ( 'script' === $type && 'jquery' === $handle ) {
				$lines[] = "\t// Skipped core jQuery (never dequeue core). Handle: " . $handle;
				continue;
			}

			// Read the live dependency object first: deps (jquery etc.), version,
			// media/args and extra data (localize/conditional/after/before) must
			// survive the dequeue + re-enqueue.
			$reg   = ( 'style' === $type ) ? wp_styles() : wp_scripts();
			$deps  = array();
			$ver   = null;
			$args  = ( 'style' === $type ) ? 'all' : array( 'in_footer' => false );
			$extra = array();

			if ( ! empty( $reg->registered[ $handle ] ) ) {
				$deps  = (array) $reg->registered[ $handle ]->deps;
				$ver   = $reg->registered[ $handle ]->ver;
				$args  = $reg->registered[ $handle ]->args;
				$extra = (array) $reg->registered[ $handle ]->extra;
			}

			$in_footer = ( 'footer' === $strat || 'defer' === $strat || 'async' === $strat );

			if ( 'style' === $type ) {
				$statements = array(
					"\$acfcs_style = wp_styles();",
					"\$acfcs_registered = isset( \$acfcs_style->registered[ " . var_export( $handle, true ) . " ] ) ? \$acfcs_style->registered[ " . var_export( $handle, true ) . " ] : null;",
					"\$acfcs_deps  = \$acfcs_registered ? (array) \$acfcs_registered->deps : " . $this->export_array( $deps ) . ";",
					"\$acfcs_ver   = \$acfcs_registered ? \$acfcs_registered->ver : " . var_export( $ver, true ) . ";",
					"\$acfcs_media = ( \$acfcs_registered && ! empty( \$acfcs_registered->args ) ) ? \$acfcs_registered->args : " . var_export( $args, true ) . ";",
					"\$acfcs_extra = \$acfcs_registered ? (array) \$acfcs_registered->extra : " . $this->export_array( $extra ) . ";",
					"wp_dequeue_style( " . var_export( $handle, true ) . " );",
					"wp_deregister_style( " . var_export( $handle, true ) . " );",
					"wp_enqueue_style( " . var_export( $handle, true ) . ", " . var_export( $src, true ) . ", \$acfcs_deps, \$acfcs_ver, \$acfcs_media );",
					"foreach ( (array) \$acfcs_extra as \$acfcs_key => \$acfcs_value ) {",
					"\twp_style_add_data( " . var_export( $handle, true ) . ", \$acfcs_key, \$acfcs_value );",
					"}",
				);
			} else {
				$args_default = is_array( $args ) ? $args : array( 'in_footer' => (bool) $args );
				$args_default['in_footer'] = $in_footer;
				if ( ! $in_footer ) {
					unset( $args_default['strategy'] );
				} elseif ( 'defer' === $strat || 'async' === $strat ) {
					$args_default['strategy'] = $strat;
				}
				$statements = array(
					"\$acfcs_scripts = wp_scripts();",
					"\$acfcs_registered = isset( \$acfcs_scripts->registered[ " . var_export( $handle, true ) . " ] ) ? \$acfcs_scripts->registered[ " . var_export( $handle, true ) . " ] : null;",
					"\$acfcs_deps  = \$acfcs_registered ? (array) \$acfcs_registered->deps : " . $this->export_array( $deps ) . ";",
					"\$acfcs_ver   = \$acfcs_registered ? \$acfcs_registered->ver : " . var_export( $ver, true ) . ";",
					"\$acfcs_args  = \$acfcs_registered ? \$acfcs_registered->args : " . $this->export_array( $args_default ) . ";",
					"if ( ! is_array( \$acfcs_args ) ) { \$acfcs_args = array( 'in_footer' => (bool) \$acfcs_args ); }",
					"\$acfcs_extra = \$acfcs_registered ? (array) \$acfcs_registered->extra : " . $this->export_array( $extra ) . ";",
					"\$acfcs_args['in_footer'] = " . ( $in_footer ? 'true' : 'false' ) . ";",
				);
				if ( 'defer' === $strat || 'async' === $strat ) {
					$statements[] = "\$acfcs_args['strategy'] = '" . $strat . "';";
				} else {
					$statements[] = "unset( \$acfcs_args['strategy'] );";
				}
				$statements[] = "wp_dequeue_script( " . var_export( $handle, true ) . " );";
				$statements[] = "wp_deregister_script( " . var_export( $handle, true ) . " );";
				$statements[] = "wp_enqueue_script( " . var_export( $handle, true ) . ", " . var_export( $src, true ) . ", \$acfcs_deps, \$acfcs_ver, \$acfcs_args );";
				$statements[] = "foreach ( (array) \$acfcs_extra as \$acfcs_key => \$acfcs_value ) {";
				$statements[] = "\twp_script_add_data( " . var_export( $handle, true ) . ", \$acfcs_key, \$acfcs_value );";
				$statements[] = "}";
			}

			// Indentation is applied once, after scoping, by export_block().
			$both = implode( "\n", $statements );

			// Round-trip hint: the theme scanner infers a scope from comment tags
			// that sit inside the 800-byte window it reads before each call.
			$tag = "\t// ACFCS-SCOPE: " . $scope . ( '' !== $sval ? ':' . str_replace( '*/', '', $sval ) : '' );

			switch ( $scope ) {
				case 'Front Page':
					$lines[] = $this->export_block( "if ( is_front_page() ) {", $tag . "\n" . $both );
					break;
				case 'Page':
					$lines[] = '' !== $sval
						? $this->export_block( "if ( is_page( " . ( ctype_digit( $sval ) ? (int) $sval : var_export( $sval, true ) ) . " ) ) {", $tag . "\n" . $both )
						: "// Scope 'Page' needs an ID or slug — skipped: " . $handle;
					break;
				case 'Post Type':
					$lines[] = $this->export_block( "if ( is_singular( " . var_export( '' !== $sval ? $sval : 'post', true ) . " ) ) {", $tag . "\n" . $both );
					break;
				case 'Post Type Archive':
					$lines[] = '' !== $sval
						? $this->export_block( "if ( is_post_type_archive( " . var_export( $sval, true ) . " ) ) {", $tag . "\n" . $both )
						: "// Scope 'Post Type Archive' needs a post type slug — skipped: " . $handle;
					break;
				case 'Page Template':
					$lines[] = '' !== $sval
						? $this->export_block( "if ( is_page_template( " . var_export( $sval, true ) . " ) ) {", $tag . "\n" . $both )
						: "// Scope 'Page Template' needs a template path value — skipped: " . $handle;
					break;
				case 'ACF Layout':
					$layout_bits = array_map( 'sanitize_key', explode( ':', $sval, 2 ) );
					$field       = $layout_bits[0] ?? '';
					$layout      = $layout_bits[1] ?? '';
					if ( '' === $field ) {
						$lines[] = "// Scope 'ACF Layout' needs a value like sections:hero — skipped: " . $handle;
					} elseif ( '' === $layout ) {
						$lines[] = $this->export_block( "if ( function_exists( 'have_rows' ) && have_rows( " . var_export( $field, true ) . " ) ) {", $tag . "\n" . $both );
					} else {
						$inner = preg_replace( '/^/m', "\t\t", $tag . "\n" . $both );
						$lines[] = "if ( function_exists( 'have_rows' ) && have_rows( " . var_export( $field, true ) . " ) ) {\n"
							. "\t\$acfcs_has_layout = false;\n"
							. "\twhile ( have_rows( " . var_export( $field, true ) . " ) ) {\n"
							. "\t\tthe_row();\n"
							. "\t\tif ( " . var_export( $layout, true ) . " === get_row_layout() ) {\n"
							. "\t\t\t\$acfcs_has_layout = true;\n"
							. "\t\t\tbreak;\n"
							. "\t\t}\n"
							. "\t}\n"
							. "\tif ( function_exists( 'reset_rows' ) ) {\n"
							. "\t\treset_rows();\n"
							. "\t}\n"
							. "\tif ( \$acfcs_has_layout ) {\n"
							. $inner . "\n"
							. "\t}\n"
							. "}";
					}
					break;
				default:
					$lines[] = $this->export_block( '', $both );
			}
			$count++;
		}

		$body = empty( $lines ) ? '// No valid rules saved yet.' : implode( "\n\n", $lines );
		$hook = array( "add_action( 'wp_enqueue_scripts', function () {" );

		foreach ( explode( "\n", $body ) as $line ) {
			$hook[] = "\t" . $line;
		}

		$hook[] = '}, 100 );';
		$hook   = implode( "\n", $hook );
		$hook   = implode( "\n", array_map( static function ( $l ) { return "\t" . $l; }, explode( "\n", $hook ) ) );

		return "<?php\n"
			. "/**\n"
			. " * Asset rules generated by ACF CraftStudio — do not edit by hand (re-save from Smart Enqueue).\n"
			. " * Rules: " . $count . " | Generated: " . gmdate( 'Y-m-d H:i:s' ) . " UTC\n"
			. " */\n\n"
			. "defined( 'ABSPATH' ) || exit;\n\n"
			. "if ( ! defined( 'ACFCS_ASSET_RULES_LOADED' ) ) {\n"
			. "\tdefine( 'ACFCS_ASSET_RULES_LOADED', true );\n\n"
			. $hook . "\n"
			. "}\n";
	}

	/**
	 * Render an optionally scoped PHP block with consistent tab indentation.
	 *
	 * @param string $opening Opening statement (e.g. "if ( … ) {"), empty for none.
	 * @param string $body    Statements, one per line; nested lines may carry tabs.
	 * @return string
	 */
	private function export_block( $opening, $body ) {
		$lines = explode( "\n", $body );

		if ( '' === $opening ) {
			return implode( "\n", $lines );
		}

		$out = array( $opening );

		foreach ( $lines as $line ) {
			$out[] = "\t" . $line;
		}

		$out[] = '}';

		return implode( "\n", $out );
	}

	/**
	 * Render a PHP array (or scalar) for a generated snippet.
	 *
	 * @param mixed $value Value to print.
	 * @return string
	 */
	private function export_array( $value ) {
		if ( ! is_array( $value ) ) {
			return var_export( $value, true );
		}

		if ( empty( $value ) ) {
			return 'array()';
		}

		$items = array();

		foreach ( $value as $key => $item ) {
			$items[] = var_export( $key, true ) . ' => ' . $this->export_array( $item );
		}

		return 'array( ' . implode( ', ', $items ) . ' )';
	}

	public function build_safe_js( $namespace, $raw_js = '' ) {
		$namespace = sanitize_key( $namespace );
		$namespace = '' !== $namespace ? $namespace : 'component';
		$body_js   = trim( (string) $raw_js );
		if ( '' === $body_js ) {
			$body_js = '// Initialise the component here.';
		} else {
			// Indent every line of the pasted snippet inside init().
			$body_js = implode( "\n", array_map( static function ( $l ) { return "\t\t" . $l; }, explode( "\n", $body_js ) ) );
		}

		return ('/**
 * Safe initialiser generated by ACF CraftStudio.
 *
 * Add data-acfcs-component="' . $namespace . '" to the component\'s root element.
 * The data-initialized guard prevents double execution after AJAX or re-renders.
 */
(function ($) {
	\'use strict\';

	function init(root) {
		var $root = $(root);

		if (!$root.length || $root.attr(\'data-initialized\') === \'true\') {
			return;
		}

		$root.attr(\'data-initialized\', \'true\');

' . $body_js . '
	}

	$(function () {
		$(\'[data-acfcs-component="' . $namespace . '"]\').each(function () {
			init(this);
		});
	});
}(jQuery));');
	}

	/**
	 * Find registered scripts whose URL matches a known library.
	 *
	 * @return array
	 */
	public function runtime_library_duplicates() {
		$runtime  = $this->runtime_assets();
		$patterns = $this->library_patterns();
		$out      = array();

		foreach ( $patterns as $key => $library ) {
			$matches = array();

			foreach ( array( 'scripts', 'styles' ) as $type ) {
				foreach ( $runtime[ $type ] as $asset ) {
					if ( preg_match( $library['pattern'], $asset['handle'] . ' ' . $asset['src'] ) ) {
						$matches[] = $asset['handle'] . ( $asset['src'] ? ' — ' . basename( $this->strip_query( $asset['src'] ) ) : '' );
					}
				}
			}

			if ( count( $matches ) > 1 ) {
				$out[ $key ] = array(
					'label'   => $library['label'],
					'matches' => array_values( array_unique( $matches ) ),
				);
			}
		}

		return $out;
	}

	/**
	 * Resolve a target page URL on the current site for frontend weight checks.
	 *
	 * @param string $target Relative path or same-host URL (empty = home_url('/')).
	 * @return string|WP_Error
	 */
	public function resolve_scan_url( $target = '' ) {
		$target = trim( (string) $target );
		$home   = home_url( '/' );

		if ( '' === $target || '/' === $target ) {
			return $home;
		}

		if ( 0 !== stripos( $target, 'http://' ) && 0 !== stripos( $target, 'https://' ) ) {
			return home_url( '/' . ltrim( $target, '/' ) );
		}

		$home_host   = strtolower( (string) wp_parse_url( $home, PHP_URL_HOST ) );
		$target_host = strtolower( (string) wp_parse_url( $target, PHP_URL_HOST ) );

		if ( '' === $target_host || $target_host !== $home_host ) {
			return new WP_Error( 'acfcs_scan_foreign_host', __( 'Frontend weight check only scans URLs on this site.', 'acf-craftstudio' ) );
		}

		return esc_url_raw( $target );
	}

	/**
	 * Fetch and inspect a site page for render-blocking/heavy assets, missing image dims/alt, and fonts.
	 *
	 * @param bool   $force      Ignore cached result.
	 * @param string $target_url Optional relative path or same-host URL.
	 * @return array
	 */
	public function scan_frontend( $force = false, $target_url = '' ) {
		$url = $this->resolve_scan_url( $target_url );

		if ( is_wp_error( $url ) ) {
			return array(
				'ok'    => false,
				'error' => $url->get_error_message(),
				'url'   => (string) $target_url,
			);
		}

		$is_home   = untrailingslashit( $url ) === untrailingslashit( home_url( '/' ) );
		$cache_key = $is_home ? 'acfcs_frontend_scan' : 'acfcs_frontend_scan_' . md5( $url );

		if ( ! $force ) {
			$cached = get_transient( $cache_key );

			if ( is_array( $cached ) ) {
				$cached['cached'] = true;

				return $cached;
			}
		}

		$acfcs_opts = get_option( ACFCS_OPTION, array() );
		$budget_kb  = isset( $acfcs_opts['asset_size_budget_kb'] ) ? min( 2000, max( 10, absint( $acfcs_opts['asset_size_budget_kb'] ) ) ) : 100;

		$host     = strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) );
		$env      = function_exists( 'wp_get_environment_type' ) ? wp_get_environment_type() : 'production';
		$local    = in_array( $host, array( 'localhost', '127.0.0.1', '::1' ), true ) || preg_match( '/\.(local|test|localhost)$/', $host );
		$response = wp_remote_get(
			$url,
			array(
				'timeout'     => 20,
				'redirection' => 3,
				'sslverify'   => ! ( $local || 'production' !== $env ),
				'user-agent'  => 'ACF-CraftStudio/' . ACFCS_VERSION . '; ' . home_url( '/' ),
			)
		);

		if ( is_wp_error( $response ) ) {
			return array(
				'ok'    => false,
				'error' => $response->get_error_message(),
				'url'   => $url,
			);
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		$html = (string) wp_remote_retrieve_body( $response );

		if ( $code < 200 || $code >= 400 || '' === $html ) {
			return array(
				'ok'    => false,
				'error' => sprintf( /* translators: %d: HTTP status code */ __( 'The scanned page returned HTTP %d or an empty body.', 'acf-craftstudio' ), $code ),
				'url'   => $url,
			);
		}

		$head_end = stripos( $html, '</head>' );
		$head_end = false === $head_end ? strlen( $html ) : $head_end;

		$scripts        = array();
		$styles         = array();
		$images         = array();
		$images_no_alt  = array();
		$large          = array();
		$font_preloads  = array();
		$font_links     = array();
		$bytes          = 0;
		// Budget for remote HEAD probes (CDN assets) so a scan stays fast.
		$remote_probes = 0;

		if ( preg_match_all( '/<script\b([^>]*)>(.*?)<\/script>/is', $html, $script_matches, PREG_OFFSET_CAPTURE | PREG_SET_ORDER ) ) {
			foreach ( $script_matches as $match ) {
				$attrs  = $match[1][0];
				$offset = $match[0][1];
				$src    = '';

				if ( preg_match( '/\bsrc\s*=\s*([\'"])(.*?)\1/i', $attrs, $src_match ) ) {
					$src = $src_match[2];
				}

				if ( '' === $src || 0 === stripos( $src, 'data:' ) ) {
					continue;
				}

				$in_head  = $offset < $head_end;
				$defer    = (bool) preg_match( '/\bdefer\b/i', $attrs );
				$async    = (bool) preg_match( '/\basync\b/i', $attrs );
				$module   = (bool) preg_match( '/\btype\s*=\s*([\'"])module\1/i', $attrs );
				$blocking = $in_head && ! $defer && ! $async && ! $module;
				$path     = $this->url_to_path( $src );
				$size     = ( $path && file_exists( $path ) ) ? (int) filesize( $path ) : 0;

				if ( 0 === $size && $remote_probes < 20 ) {
					$remote_probes++;
					$size = $this->remote_size( $src );
				}

				$bytes += $size;

				$item = array(
					'src'      => $src,
					'handle'   => basename( $this->strip_query( $src ) ),
					'in_head'  => $in_head,
					'defer'    => $defer,
					'async'    => $async,
					'module'   => $module,
					'blocking' => $blocking,
					'size'     => $size,
					'size_h'   => $this->human_size( $size ),
				);

				$scripts[] = $item;

				if ( $blocking ) {
					$item['kind'] = 'script';
					$item['reason'] = __( 'Render-blocking script in <head> (no defer/async).', 'acf-craftstudio' );
					$large[] = $item;
				}

				if ( $size > $budget_kb * KB_IN_BYTES ) {
					$item['kind'] = 'script';
					$item['reason'] = sprintf( /* translators: %d: number */ __( 'Large script file (over %d KB).', 'acf-craftstudio' ), $budget_kb );
					$large[] = $item;
				}
			}
		}

		if ( preg_match_all( '/<link\b([^>]*)>/i', $html, $link_matches, PREG_OFFSET_CAPTURE | PREG_SET_ORDER ) ) {
			foreach ( $link_matches as $match ) {
				$attrs  = $match[1][0];
				$offset = $match[0][1];
				$href   = '';

				if ( preg_match( '/\bhref\s*=\s*([\'"])(.*?)\1/i', $attrs, $href_match ) ) {
					$href = $href_match[2];
				}

				if ( preg_match( '/\brel\s*=\s*([\'"])[^\'"]*preload[^\'"]*\1/i', $attrs ) && preg_match( '/\bas\s*=\s*([\'"])font\1/i', $attrs ) && '' !== $href ) {
					$font_preloads[] = $href;
				}

				if ( ! preg_match( '/\brel\s*=\s*([\'"])[^\'"]*stylesheet[^\'"]*\1/i', $attrs ) ) {
					continue;
				}

				if ( '' === $href || 0 === stripos( $href, 'data:' ) ) {
					continue;
				}

				if ( preg_match( '/fonts\.(?:googleapis|bunny)\.com|use\.typekit\.net/i', $href ) ) {
					$font_links[] = $href;
				}

				$media_raw = '';
				if ( preg_match( '/\bmedia\s*=\s*([\'"])(.*?)\1/i', $attrs, $media_match ) ) {
					$media_raw = strtolower( $media_match[2] );
				}

				$in_head  = $offset < $head_end;
				$blocking = $in_head && ( '' === $media_raw || 'all' === $media_raw || 'screen' === $media_raw );
				$path     = $this->url_to_path( $href );
				$size     = ( $path && file_exists( $path ) ) ? (int) filesize( $path ) : 0;

				if ( 0 === $size && $remote_probes < 20 ) {
					$remote_probes++;
					$size = $this->remote_size( $href );
				}

				$bytes += $size;

				$item = array(
					'src'      => $href,
					'handle'   => basename( $this->strip_query( $href ) ),
					'in_head'  => $in_head,
					'media'    => $media_raw,
					'blocking' => $blocking,
					'size'     => $size,
					'size_h'   => $this->human_size( $size ),
				);

				$styles[] = $item;

				if ( $blocking ) {
					$item['kind']   = 'style';
					$item['reason'] = __( 'Render-blocking stylesheet in <head>.', 'acf-craftstudio' );
					$large[] = $item;
				}

				if ( $size > $budget_kb * KB_IN_BYTES ) {
					$item['kind']   = 'style';
					$item['reason'] = sprintf( /* translators: %d: number */ __( 'Large stylesheet (over %d KB).', 'acf-craftstudio' ), $budget_kb );
					$large[] = $item;
				}
			}
		}

		if ( preg_match_all( '/<img\b([^>]*)>/i', $html, $img_matches, PREG_SET_ORDER ) ) {
			foreach ( $img_matches as $match ) {
				$attrs = $match[1];
				$src   = '';

				if ( preg_match( '/\bsrc\s*=\s*([\'"])(.*?)\1/i', $attrs, $src_match ) ) {
					$src = $src_match[2];
				}

				if ( '' === $src || 0 === stripos( $src, 'data:' ) ) {
					continue;
				}

				$has_w   = (bool) preg_match( '/\bwidth\s*=\s*([\'"])?\d+/i', $attrs );
				$has_h   = (bool) preg_match( '/\bheight\s*=\s*([\'"])?\d+/i', $attrs );
				$has_alt = (bool) preg_match( '/\balt\s*=/i', $attrs );

				if ( ( ! $has_w || ! $has_h ) && count( $images ) < 100 ) {
					$images[] = array(
						'src' => $src,
						'alt' => preg_match( '/\balt\s*=\s*([\'"])(.*?)\1/i', $attrs, $alt_match ) ? $alt_match[2] : '',
					);
				}

				if ( ! $has_alt && count( $images_no_alt ) < 100 ) {
					$images_no_alt[] = array( 'src' => $src );
				}
			}
		}

		$font_faces = 0;
		if ( preg_match_all( '/@font-face\b/i', $html, $ff_matches ) ) {
			$font_faces = count( $ff_matches[0] );
		}

		$duplicates = array();

		foreach ( $this->library_patterns() as $key => $library ) {
			$matches = array();

			foreach ( array_merge( $scripts, $styles ) as $asset ) {
				$src = isset( $asset['src'] ) ? $asset['src'] : '';
				if ( '' !== $src && preg_match( $library['pattern'], $src ) ) {
					$matches[] = basename( $this->strip_query( $src ) );
				}
			}

			$matches = array_values( array_unique( $matches ) );

			if ( count( $matches ) > 1 ) {
				$duplicates[ $key ] = array(
					'label'   => $library['label'],
					'matches' => $matches,
				);
			}
		}

		$result = array(
			'ok'      => true,
			'cached'  => false,
			'url'     => $url,
			'scanned' => current_time( 'mysql' ),
			'summary' => array(
				'scripts'             => count( $scripts ),
				'blocking_scripts'    => count( array_filter( wp_list_pluck( $scripts, 'blocking' ) ) ),
				'styles'              => count( $styles ),
				'blocking_styles'     => count( array_filter( wp_list_pluck( $styles, 'blocking' ) ) ),
				'images_missing_dims' => count( $images ),
				'images_missing_alt'  => count( $images_no_alt ),
				'font_preloads'       => count( $font_preloads ),
				'font_links'          => count( $font_links ),
				'font_faces'          => $font_faces,
				'duplicates'          => count( $duplicates ),
				'bytes'               => $bytes,
				'bytes_h'             => $this->human_size( $bytes ),
				'budget_kb'           => $budget_kb,
			),
			'scripts'       => array_slice( $scripts, 0, 60 ),
			'styles'        => array_slice( $styles, 0, 60 ),
			'images'        => $images,
			'images_no_alt' => $images_no_alt,
			'fonts'         => array(
				'preloads'   => array_values( array_unique( $font_preloads ) ),
				'links'      => array_values( array_unique( $font_links ) ),
				'font_faces' => $font_faces,
			),
			'large'         => array_slice( $large, 0, 60 ),
			'duplicates'    => $duplicates,
		);

		set_transient( $cache_key, $result, 10 * MINUTE_IN_SECONDS );

		return $result;
	}

	/**
	 * Resolve a frontend asset URL to a local filesystem path.
	 *
	 * @param string $url Asset URL.
	 * @return string Empty when outside this installation.
	 */
	public function url_to_path( $url ) {
		$url = html_entity_decode( (string) $url, ENT_QUOTES, 'UTF-8' );
		$url = $this->strip_query( $url );

		if ( '' === $url ) {
			return '';
		}

		if ( 0 === strpos( $url, '//' ) ) {
			$url = ( is_ssl() ? 'https:' : 'http:' ) . $url;
		} elseif ( '/' === $url[0] ) {
			$home = wp_parse_url( home_url( '/' ) );
			$url  = ( isset( $home['scheme'] ) ? $home['scheme'] : 'http' ) . '://' . ( isset( $home['host'] ) ? $home['host'] : '' ) . $url;
		}

		if ( 0 !== stripos( $url, 'http' ) ) {
			return '';
		}

		$maps = array(
			content_url()                    => WP_CONTENT_DIR,
			get_stylesheet_directory_uri()   => get_stylesheet_directory(),
			get_template_directory_uri()     => get_template_directory(),
			includes_url()                   => ABSPATH . WPINC,
			plugins_url()                    => WP_PLUGIN_DIR,
			site_url()                       => ABSPATH,
		);

		uksort(
			$maps,
			static function ( $a, $b ) {
				return strlen( $b ) - strlen( $a );
			}
		);

		foreach ( $maps as $prefix => $base ) {
			$prefix = untrailingslashit( $prefix );

			if ( 0 === stripos( $url, $prefix ) ) {
				$relative = substr( $url, strlen( $prefix ) );
				$relative = ltrim( $relative, '/' );

				if ( '' === $relative || false !== strpos( $relative, '..' ) ) {
					return '';
				}

				return trailingslashit( wp_normalize_path( $base ) ) . $relative;
			}
		}

		return '';
	}

	/**
	 * Probe a remote asset's size with a HEAD request (CDN/external files
	 * that cannot be mapped to a local path). Returns 0 when unknown.
	 *
	 * @param string $url Asset URL.
	 * @return int Bytes, or 0.
	 */
	public function remote_size( $url ) {
		$url = html_entity_decode( (string) $url, ENT_QUOTES, 'UTF-8' );

		if ( 0 !== stripos( $url, 'http' ) ) {
			return 0;
		}

		// Protocol-relative URLs inherit the site scheme.
		if ( 0 === strpos( $url, '//' ) ) {
			$url = ( is_ssl() ? 'https:' : 'http:' ) . $url;
		}

		$response = wp_remote_head(
			$url,
			array(
				'timeout'     => 4,
				'redirection' => 3,
				'user-agent'  => 'ACF-CraftStudio/' . ACFCS_VERSION,
			)
		);

		if ( is_wp_error( $response ) ) {
			return 0;
		}

		$length = wp_remote_retrieve_header( $response, 'content-length' );

		if ( $length ) {
			return (int) $length;
		}

		// Some CDNs (jsDelivr included) answer HEAD without Content-Length
		// (chunked/gzip), and a streamed GET measures the compressed transfer
		// size because WP's transport overrides Accept-Encoding. A normal GET
		// returns the decompressed body, so strlen() is the true file size.
		// Assets probed here are only scripts/stylesheets, and the scan
		// result is transient-cached for 10 minutes.
		$get = wp_remote_get(
			$url,
			array(
				'timeout'     => 8,
				'redirection' => 3,
				'user-agent'  => 'ACF-CraftStudio/' . ACFCS_VERSION,
			)
		);

		if ( is_wp_error( $get ) ) {
			return 0;
		}

		return strlen( (string) wp_remote_retrieve_body( $get ) );
	}

	/**
	 * Format bytes for display.
	 *
	 * @param int $bytes Bytes.
	 * @return string
	 */
	public function human_size( $bytes ) {
		$bytes = (int) $bytes;

		if ( $bytes <= 0 ) {
			return '—';
		}

		$units = array( 'B', 'KB', 'MB', 'GB' );
		$power = min( (int) floor( log( $bytes, 1024 ) ), count( $units ) - 1 );
		$value = $bytes / pow( 1024, $power );

		return number_format_i18n( $value, $value >= 10 || 0 === $power ? 0 : 1 ) . ' ' . $units[ $power ];
	}
}
