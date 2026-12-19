<?php
/**
 * WP-CLI commands for ACF CraftStudio.
 *
 * Loaded only when WP_CLI is defined. Each command wraps the same classes the
 * admin UI uses, so results are identical to the browser tools.
 *
 * @package ACF_CraftStudio
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class ACFCS_WPCLI.
 */
class ACFCS_WPCLI {

	/**
	 * Register all acfcs commands. No-op outside WP-CLI.
	 *
	 * @return void
	 */
	public static function register() {
		if ( ! class_exists( 'WP_CLI' ) ) {
			return;
		}

		WP_CLI::add_command( 'acfcs status', array( __CLASS__, 'status' ) );
		WP_CLI::add_command( 'acfcs scan', array( __CLASS__, 'scan' ) );
		WP_CLI::add_command( 'acfcs audit-validate', array( __CLASS__, 'audit_validate' ) );
		WP_CLI::add_command( 'acfcs enqueue-inventory', array( __CLASS__, 'enqueue_inventory' ) );
		WP_CLI::add_command( 'acfcs gen-block', array( __CLASS__, 'gen_block' ) );
		WP_CLI::add_command( 'acfcs gen-pattern', array( __CLASS__, 'gen_pattern' ) );
		WP_CLI::add_command( 'acfcs doctor', array( __CLASS__, 'doctor' ) );
		WP_CLI::add_command( 'acfcs json-validate', array( __CLASS__, 'json_validate' ) );
		WP_CLI::add_command( 'acfcs groups-report', array( __CLASS__, 'groups_report' ) );
	}

	/**
	 * Whether the command was invoked with --format=json (WP-CLI rewrites --json).
	 *
	 * @param array $assoc_args Associative args.
	 * @return bool
	 */
	private static function wants_json( $assoc_args ) {
		return isset( $assoc_args['format'] ) && 'json' === $assoc_args['format'];
	}

	/**
	 * Show plugin status: version, ACF, theme, and key settings.
	 *
	 * ## OPTIONS
	 *
	 * [--format=<format>]
	 * : Output format: json (default: human-readable text).
	 *
	 * ## EXAMPLES
	 *
	 *     wp acfcs status
	 *     wp acfcs status --format=json
	 *
	 * @param array $args       Positional args.
	 * @param array $assoc_args Associative args.
	 * @return void
	 */
	public static function status( $args, $assoc_args ) {
		$plugin  = ACFCS_Plugin::instance();
		$theme   = wp_get_theme();
		$settings = $plugin->get_settings();

		$data = array(
			'version'        => ACFCS_VERSION,
			'php'            => PHP_VERSION,
			'wp'             => get_bloginfo( 'version' ),
			'acf_active'     => function_exists( 'acf_get_field_groups' ),
			'theme'          => $theme->get( 'Name' ),
			'theme_template' => $theme->get_template(),
			'settings'       => $settings,
		);

		if ( self::wants_json( $assoc_args ) ) {
			WP_CLI::line( wp_json_encode( $data ) );
			return;
		}

		WP_CLI::line( sprintf( 'ACF CraftStudio %s (PHP %s, WP %s)', $data['version'], $data['php'], $data['wp'] ) );
		WP_CLI::line( sprintf( 'ACF: %s', $data['acf_active'] ? 'active' : 'not detected' ) );
		WP_CLI::line( sprintf( 'Theme: %s (%s)', $data['theme'], $data['theme_template'] ) );
		WP_CLI::line( sprintf(
			'Settings: dev bar=%s queries=%s json sync=%s zidan=%s scan limit=%d budget=%dKB',
			$settings['enable_dev_bar'] ? 'on' : 'off',
			$settings['dev_bar_queries'] ? 'on' : 'off',
			$settings['json_sync'] ? 'on' : 'off',
			$settings['enable_zidan'] ? 'on' : 'off',
			$settings['scan_file_limit'],
			$settings['asset_size_budget_kb']
		) );
	}

	/**
	 * Scan the active theme for code/query issues.
	 *
	 * ## OPTIONS
	 *
	 * [--limit=<n>]
	 * : Max PHP files to scan (50–2000, default 500).
	 *
	 * [--baseline]
	 * : Diff findings against the saved audit baseline (acfcs_audit_baseline).
	 *
	 * [--fail-on-critical]
	 * : With --baseline, exit 1 when NEW critical findings appear (CI gate).
	 *
	 * [--format=<format>]
	 * : Output format: json (default: human-readable text).
	 *
	 * ## EXAMPLES
	 *
	 *     wp acfcs scan
	 *     wp acfcs scan --limit=200 --format=json
	 *     wp acfcs scan --baseline --fail-on-critical
	 *
	 * @param array $args       Positional args.
	 * @param array $assoc_args Associative args.
	 * @return void
	 */
	public static function scan( $args, $assoc_args ) {
		$limit = isset( $assoc_args['limit'] ) ? (int) $assoc_args['limit'] : 500;
		$limit = min( 2000, max( 50, $limit ) );

		$auditor = ACFCS_Plugin::instance()->auditor;
		$scan    = $auditor->scan_theme( $limit );
		$diff    = ! empty( $assoc_args['baseline'] ) ? $auditor->baseline_diff( $scan['issues'] ) : null;

		if ( self::wants_json( $assoc_args ) ) {
			$out = $scan['issues'];
			if ( null !== $diff ) {
				$out = array(
					'issues'      => $scan['issues'],
					'has_baseline'=> $diff['has_baseline'],
					'new'         => $diff['new'],
					'resolved'    => $diff['resolved'],
					'summary'     => $scan['summary'],
				);
			}
			WP_CLI::line( wp_json_encode( $out ) );
			self::maybe_fail_baseline( $diff, $assoc_args, $scan['issues'] );
			return;
		}

		WP_CLI::line( sprintf(
			'Scanned %d files%s — critical: %d, warning: %d, notice: %d',
			$scan['count'],
			$scan['limited'] ? ' (limit reached)' : '',
			$scan['summary']['critical'],
			$scan['summary']['warning'],
			$scan['summary']['notice']
		) );

		if ( null !== $diff ) {
			if ( ! $diff['has_baseline'] ) {
				WP_CLI::warning( 'No audit baseline saved — run an audit in wp-admin and click "Save baseline" first.' );
			} else {
				WP_CLI::line( sprintf( 'Baseline diff: +%d new, -%d resolved', $diff['new_count'], $diff['resolved_count'] ) );
				$new_keys = array_flip( $diff['new'] );
				foreach ( $scan['issues'] as $issue ) {
					$key = $issue['rule'] . '|' . $issue['file'] . '|' . $issue['line'];
					if ( isset( $new_keys[ $key ] ) ) {
						WP_CLI::line( sprintf( '  NEW [%s] %s:%d — %s', strtoupper( $issue['severity'] ), $issue['file'], $issue['line'], $issue['message'] ) );
					}
				}
			}
		}

		foreach ( array_slice( $scan['issues'], 0, 50 ) as $issue ) {
			WP_CLI::line( sprintf(
				'[%s] %s:%d — %s',
				strtoupper( $issue['severity'] ),
				$issue['file'],
				$issue['line'],
				$issue['message']
			) );
		}

		if ( count( $scan['issues'] ) > 50 ) {
			WP_CLI::line( sprintf( '… and %d more (use --format=json for full output)', count( $scan['issues'] ) - 50 ) );
		}

		self::maybe_fail_baseline( $diff, $assoc_args, $scan['issues'] );

		if ( null === $diff && $scan['summary']['critical'] > 0 ) {
			WP_CLI::warning( 'Critical findings present — see wp acfcs scan --format=json' );
		}
	}

	/**
	 * Exit 1 when --baseline --fail-on-critical finds NEW critical issues.
	 *
	 * @param array|null $diff         baseline_diff() result or null.
	 * @param array      $assoc_args   Associative args.
	 * @param array      $issues       Scan issues.
	 * @return void
	 */
	private static function maybe_fail_baseline( $diff, $assoc_args, $issues ) {
		if ( null === $diff || empty( $assoc_args['fail-on-critical'] ) || ! $diff['has_baseline'] ) {
			return;
		}
		$new_keys = array_flip( $diff['new'] );
		foreach ( $issues as $issue ) {
			if ( 'critical' === $issue['severity'] && isset( $new_keys[ $issue['rule'] . '|' . $issue['file'] . '|' . $issue['line'] ] ) ) {
				WP_CLI::error( 'New critical audit finding(s) since baseline — failing.' );
			}
		}
	}

	/**
	 * Validate a CPT/taxonomy/rewrite slug against WordPress reserved rules.
	 *
	 * ## OPTIONS
	 *
	 * <slug>
	 * : The slug to validate.
	 *
	 * [--kind=<kind>]
	 * : One of post_type (default), taxonomy, rewrite.
	 *
	 * ## EXAMPLES
	 *
	 *     wp acfcs audit-validate team-member
	 *     wp acfcs audit-validate category --kind=taxonomy
	 *
	 * @param array $args       Positional args.
	 * @param array $assoc_args Associative args.
	 * @return void
	 */
	public static function audit_validate( $args, $assoc_args ) {
		$slug = isset( $args[0] ) ? $args[0] : '';
		$kind = isset( $assoc_args['kind'] ) ? sanitize_key( $assoc_args['kind'] ) : 'post_type';

		if ( ! in_array( $kind, array( 'post_type', 'taxonomy', 'rewrite' ), true ) ) {
			WP_CLI::error( 'Invalid --kind. Use post_type, taxonomy, or rewrite.' );
		}

		$result = ACFCS_Plugin::instance()->auditor->validate_slug( $slug, $kind );

		foreach ( $result['issues'] as $issue ) {
			WP_CLI::line( sprintf( '[%s] %s', strtoupper( $issue['severity'] ), $issue['message'] ) );
		}

		if ( empty( $result['issues'] ) ) {
			WP_CLI::success( sprintf( '"%s" is a valid %s slug.', $slug, $kind ) );
			return;
		}

		if ( ! $result['valid'] ) {
			WP_CLI::error( sprintf( '"%s" has critical issues for %s.', $slug, $kind ) );
		}

		WP_CLI::warning( sprintf( '"%s" is valid but has %d warning(s)/notice(s).', $slug, count( $result['issues'] ) ) );
	}

	/**
	 * Inventory wp_enqueue_* calls in the active theme.
	 *
	 * ## OPTIONS
	 *
	 * [--limit=<n>]
	 * : Max PHP files to scan (50–2000, default 500).
	 *
	 * [--format=<format>]
	 * : Output format: json (default: human-readable text).
	 *
	 * ## EXAMPLES
	 *
	 *     wp acfcs enqueue-inventory
	 *     wp acfcs enqueue-inventory --limit=200 --format=json
	 *
	 * @param array $args       Positional args.
	 * @param array $assoc_args Associative args.
	 * @return void
	 */
	public static function enqueue_inventory( $args, $assoc_args ) {
		$limit = isset( $assoc_args['limit'] ) ? (int) $assoc_args['limit'] : 500;
		$limit = min( 2000, max( 50, $limit ) );

		$scan = ACFCS_Plugin::instance()->assets->scan_theme( $limit );

		if ( self::wants_json( $assoc_args ) ) {
			WP_CLI::line( wp_json_encode( $scan['items'] ) );
			return;
		}

		WP_CLI::line( sprintf(
			'Scanned %d files%s — %d enqueue/register calls found',
			$scan['count'],
			$scan['limited'] ? ' (limit reached)' : '',
			count( $scan['items'] )
		) );

		$by_file = array();
		foreach ( $scan['items'] as $item ) {
			$by_file[ $item['file'] ] = isset( $by_file[ $item['file'] ] ) ? $by_file[ $item['file'] ] + 1 : 1;
		}
		arsort( $by_file );

		foreach ( array_slice( $by_file, 0, 15, true ) as $file => $n ) {
			WP_CLI::line( sprintf( '  %3d  %s', $n, $file ) );
		}
	}

	/**
	 * Scaffold an ACF block into the active theme (dry-run unless --write).
	 *
	 * ## OPTIONS
	 *
	 * <slug>
	 * : Block slug (lowercase letters, numbers, hyphens).
	 *
	 * [--title=<title>]
	 * : Block title. Defaults to a humanized slug.
	 *
	 * [--description=<text>]
	 * : Block description shown in the inserter.
	 *
	 * [--category=<slug>]
	 * : Block category (default: design).
	 *
	 * [--write]
	 * : Actually write files. Without this flag the command only validates.
	 *
	 * [--force]
	 * : Overwrite existing files (requires --write).
	 *
	 * ## EXAMPLES
	 *
	 *     wp acfcs gen-block hero-slider --title="Hero Slider"
	 *     wp acfcs gen-block hero-slider --title="Hero Slider" --write
	 *
	 * @param array $args       Positional args.
	 * @param array $assoc_args Associative args.
	 * @return void
	 */
	public static function gen_block( $args, $assoc_args ) {
		$slug = isset( $args[0] ) ? $args[0] : '';

		$scaffolder = ACFCS_Plugin::instance()->scaffolder;
		$normalized = $scaffolder->normalize_slug( $slug );

		if ( is_wp_error( $normalized ) ) {
			WP_CLI::error( $normalized->get_error_message() );
		}

		if ( ! WP_CLI\Utils\get_flag_value( $assoc_args, 'write', false ) ) {
			WP_CLI::line( sprintf(
				'Dry run: block "%s" is valid. Re-run with --write to create blocks/%s/ in the active theme.',
				$normalized,
				$normalized
			) );
			return;
		}

		$result = $scaffolder->scaffold_block(
			array(
				'slug'        => $normalized,
				'title'       => isset( $assoc_args['title'] ) ? $assoc_args['title'] : '',
				'description' => isset( $assoc_args['description'] ) ? $assoc_args['description'] : '',
				'category'    => isset( $assoc_args['category'] ) ? $assoc_args['category'] : 'design',
				'force'       => WP_CLI\Utils\get_flag_value( $assoc_args, 'force', false ),
			)
		);

		if ( is_wp_error( $result ) ) {
			WP_CLI::error( $result->get_error_message() );
		}

		WP_CLI::success( sprintf( 'Block "%s" written to %s', $normalized, $result['block_dir'] ) );

		foreach ( (array) $result['files'] as $file ) {
			if ( is_array( $file ) && isset( $file['path'], $file['status'] ) ) {
				WP_CLI::line( sprintf( '  %s: %s', $file['status'], $file['path'] ) );
			}
		}
	}

	/**
	 * Scaffold a block pattern file into the active theme's patterns/ dir.
	 *
	 * ## OPTIONS
	 *
	 * <slug>
	 * : Pattern slug (lowercase letters, numbers, hyphens).
	 *
	 * [--title=<title>]
	 * : Pattern title. Defaults to a humanized slug.
	 *
	 * [--preset=<preset>]
	 * : hero (default), cta, cards-3, testimonial, or custom.
	 *
	 * [--content=<markup>]
	 * : Inner block markup — required when --preset=custom. PHP tags rejected.
	 *
	 * [--category=<slug>]
	 * : Pattern category (default: acf-craftstudio).
	 *
	 * [--write]
	 * : Actually write the file. Without this flag the command only validates.
	 *
	 * [--force]
	 * : Overwrite an existing pattern file (requires --write).
	 *
	 * ## EXAMPLES
	 *
	 *     wp acfcs gen-pattern hero-banner --preset=hero --title="Hero Banner"
	 *     wp acfcs gen-pattern my-cta --preset=cta --write
	 *
	 * @param array $args       Positional args.
	 * @param array $assoc_args Associative args.
	 * @return void
	 */
	public static function gen_pattern( $args, $assoc_args ) {
		$slug = isset( $args[0] ) ? $args[0] : '';

		$scaffolder  = ACFCS_Plugin::instance()->scaffolder;
		$normalized  = $scaffolder->normalize_slug( $slug );

		if ( is_wp_error( $normalized ) ) {
			WP_CLI::error( $normalized->get_error_message() );
		}

		$params = array(
			'slug'        => $normalized,
			'title'       => isset( $assoc_args['title'] ) ? $assoc_args['title'] : '',
			'category'    => isset( $assoc_args['category'] ) ? $assoc_args['category'] : 'acf-craftstudio',
			'preset'      => isset( $assoc_args['preset'] ) ? $assoc_args['preset'] : 'hero',
			'content'     => isset( $assoc_args['content'] ) ? $assoc_args['content'] : '',
			'description' => isset( $assoc_args['description'] ) ? $assoc_args['description'] : '',
			'force'       => WP_CLI\Utils\get_flag_value( $assoc_args, 'force', false ),
		);

		if ( ! WP_CLI\Utils\get_flag_value( $assoc_args, 'write', false ) ) {
			WP_CLI::line( sprintf(
				'Dry run: pattern "%s" (preset %s) is valid. Re-run with --write to create patterns/%s.php in the active theme.',
				$normalized,
				$params['preset'],
				$normalized
			) );
			return;
		}

		$result = $scaffolder->scaffold_pattern( $params );

		if ( is_wp_error( $result ) ) {
			WP_CLI::error( $result->get_error_message() );
		}

		WP_CLI::success( sprintf( 'Pattern "%s" written to %s (id: %s)', $normalized, $result['pattern'], $result['pattern_id'] ) );
		foreach ( (array) $result['files'] as $file ) {
			if ( is_array( $file ) && isset( $file['file'], $file['status'] ) ) {
				WP_CLI::line( sprintf( '  %s: %s', $file['status'], $file['file'] ) );
			}
		}
	}

	/**
	 * Run the system prerequisite checks (same data as the dashboard card).
	 *
	 * ## OPTIONS
	 *
	 * [--format=<format>]
	 * : Output format: json (default: human-readable table).
	 *
	 * ## EXAMPLES
	 *
	 *     wp acfcs doctor
	 *     wp acfcs doctor --format=json
	 *
	 * @param array $args       Positional args.
	 * @param array $assoc_args Associative args.
	 * @return void
	 */
	public static function doctor( $args, $assoc_args ) {
		$rows = ACFCS_Plugin::instance()->system_checks();

		if ( self::wants_json( $assoc_args ) ) {
			WP_CLI::line( wp_json_encode( $rows ) );
			return;
		}

		$fail = 0;
		$warn = 0;
		foreach ( $rows as $row ) {
			if ( 'fail' === $row['status'] ) {
				$fail++;
			} elseif ( 'warn' === $row['status'] ) {
				$warn++;
			}
			WP_CLI::line( sprintf(
				'%-4s %-32s %s',
				strtoupper( $row['status'] ),
				$row['label'],
				$row['detail']
			) );
		}

		if ( $fail > 0 ) {
			WP_CLI::warning( sprintf( '%d check(s) failing.', $fail ) );
		} elseif ( $warn > 0 ) {
			WP_CLI::success( sprintf( 'Checks passed with %d warning(s).', $warn ) );
		} else {
			WP_CLI::success( 'All prerequisite checks passed.' );
		}
	}

	/**
	 * Validate every acf-json/*.json file in the active theme.
	 *
	 * ## OPTIONS
	 *
	 * [--format=<format>]
	 * : Output format: json (default: human-readable text).
	 *
	 * ## EXAMPLES
	 *
	 *     wp acfcs json-validate
	 *     wp acfcs json-validate --format=json
	 *
	 * @param array $args       Positional args.
	 * @param array $assoc_args Associative args.
	 * @return void
	 */
	public static function json_validate( $args, $assoc_args ) {
		$health = ACFCS_Plugin::instance()->acf_generator->validate_json_dir();

		if ( self::wants_json( $assoc_args ) ) {
			WP_CLI::line( wp_json_encode( $health ) );
			return;
		}

		if ( ! $health['exists'] ) {
			WP_CLI::line( sprintf( 'No acf-json directory at %s', $health['dir'] ) );
			return;
		}

		$bad = 0;
		foreach ( $health['files'] as $file ) {
			if ( $file['ok'] ) {
				WP_CLI::line( sprintf( 'OK    %s', $file['file'] ) );
				continue;
			}
			$bad++;
			WP_CLI::line( sprintf( 'FAIL  %s', $file['file'] ) );
			foreach ( $file['issues'] as $issue ) {
				WP_CLI::line( sprintf( '      [%s] %s', strtoupper( $issue['severity'] ), $issue['message'] ) );
			}
		}

		if ( 0 === $bad ) {
			WP_CLI::success( sprintf( 'All %d acf-json file(s) valid.', count( $health['files'] ) ) );
		} else {
			WP_CLI::warning( sprintf( '%d file(s) with issues.', $bad ) );
		}
	}

	/**
	 * Report field groups whose location rules are empty or reference
	 * unregistered post types, taxonomies, or blocks.
	 *
	 * ## OPTIONS
	 *
	 * [--format=<format>]
	 * : Output format: json (default: human-readable text).
	 *
	 * ## EXAMPLES
	 *
	 *     wp acfcs groups-report
	 *     wp acfcs groups-report --format=json
	 *
	 * @param array $args       Positional args.
	 * @param array $assoc_args Associative args.
	 * @return void
	 */
	public static function groups_report( $args, $assoc_args ) {
		$generator = ACFCS_Plugin::instance()->acf_generator;
		$report    = array();

		foreach ( $generator->field_groups() as $group ) {
			$issues = $generator->group_health( $group );
			if ( ! empty( $issues ) ) {
				$report[] = array(
					'key'    => $group['key'] ?? '',
					'title'  => $group['title'] ?? ( $group['key'] ?? '' ),
					'issues' => $issues,
				);
			}
		}

		if ( self::wants_json( $assoc_args ) ) {
			WP_CLI::line( wp_json_encode( $report ) );
			return;
		}

		if ( empty( $report ) ) {
			WP_CLI::success( 'All field groups have valid location rules.' );
			return;
		}

		foreach ( $report as $row ) {
			WP_CLI::line( sprintf( '%s (%s)', $row['title'], $row['key'] ) );
			foreach ( $row['issues'] as $issue ) {
				WP_CLI::line( sprintf( '  [%s] %s', strtoupper( $issue['severity'] ), $issue['message'] ) );
			}
		}
		WP_CLI::warning( sprintf( '%d group(s) with location issues.', count( $report ) ) );
	}
}
