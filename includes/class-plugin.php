<?php
/**
 * Core plugin controller: bootstrap, menus, settings, security gate.
 *
 * @package ACF_CraftStudio
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Main plugin class.
 */
final class ACFCS_Plugin {

	/**
	 * Singleton instance.
	 *
	 * @var ACFCS_Plugin|null
	 */
	private static $instance = null;

	/**
	 * Theme scaffolder.
	 *
	 * @var ACFCS_Scaffolder
	 */
	public $scaffolder;

	/**
	 * Asset manager.
	 *
	 * @var ACFCS_Asset_Manager
	 */
	public $assets;

	/**
	 * ACF generator.
	 *
	 * @var ACFCS_ACF_Generator
	 */
	public $acf_generator;

	/**
	 * Code auditor.
	 *
	 * @var ACFCS_Code_Auditor
	 */
	public $auditor;

	/**
	 * Frontend dev bar.
	 *
	 * @var ACFCS_Frontend_Bar
	 */
	public $frontend_bar;

	/**
	 * Cached settings.
	 *
	 * @var array
	 */
	private $settings = array();

	/**
	 * Admin page hook suffixes.
	 *
	 * @var string[]
	 */
	private $page_hooks = array();

	/**
	 * Get the singleton.
	 *
	 * @return ACFCS_Plugin
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Constructor.
	 */
	private function __construct() {
		$this->load_includes();
		$this->settings = $this->get_settings();

		$this->scaffolder    = new ACFCS_Scaffolder();
		$this->assets        = new ACFCS_Asset_Manager();
		$this->acf_generator = new ACFCS_ACF_Generator( $this->scaffolder );
		$this->auditor       = new ACFCS_Code_Auditor();
		$this->frontend_bar  = new ACFCS_Frontend_Bar( $this );

		add_action( 'init', array( $this, 'load_textdomain' ) );
		add_action( 'init', array( $this, 'setup_json_sync' ), 5 );
		add_action( 'admin_menu', array( $this, 'register_menu' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
		add_action( 'admin_notices', array( $this, 'maybe_render_acf_notice' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( ACFCS_FILE ), array( $this, 'plugin_action_links' ) );
		add_action( 'wp_ajax_acfcs_zidan_options', array( $this, 'ajax_zidan_options' ) );
		add_action( 'wp_ajax_acfcs_tool_action', array( $this, 'ajax_tool_action' ) );
		add_action( 'init', array( $this, 'load_theme_asset_rules' ), 20 );
		add_action( 'admin_post_acfcs_export_settings', array( $this, 'export_settings' ) );
		add_action( 'admin_post_acfcs_import_settings', array( $this, 'import_settings' ) );
		add_action( 'wp_ajax_acfcs_import_settings_ajax', array( $this, 'import_settings_ajax' ) );
		add_action( 'admin_post_acfcs_export_audit', array( $this, 'export_audit' ) );
		add_action( 'admin_post_acfcs_export_all_groups', array( $this, 'export_all_groups' ) );
		add_action( 'admin_post_acfcs_reset_settings', array( $this, 'reset_settings' ) );
		add_action( 'admin_head', array( $this, 'hide_duplicate_submenus' ) );

		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			require_once ACFCS_PATH . 'includes/class-wpcli.php';
			ACFCS_WPCLI::register();
		}

		add_filter( 'debug_information', array( $this, 'site_health_information' ) );
		add_action( 'wp_dashboard_setup', array( $this, 'register_dashboard_widget' ) );
		add_action( 'acfcs_weekly_audit', array( $this, 'run_scheduled_audit' ) );
		add_action( 'init', array( $this, 'sync_audit_schedule' ), 30 );
		add_action( 'admin_bar_menu', array( $this, 'add_admin_bar_menu' ), 100 );

		// Multisite network defaults — all hooks gated on is_multisite().
		if ( is_multisite() ) {
			add_action( 'network_admin_menu', array( $this, 'register_network_menu' ) );
			add_action( 'admin_post_acfcs_network_save', array( $this, 'network_save_defaults' ) );
			add_action( 'admin_post_acfcs_network_push', array( $this, 'network_push_defaults' ) );
			add_action( 'wp_initialize_site', array( $this, 'seed_new_site_defaults' ) );
		}
	}

	/**
	 * Network option name for shared CraftStudio defaults.
	 *
	 * @return string
	 */
	public static function network_option_name() {
		return 'acfcs_network_defaults';
	}

	/**
	 * Read network defaults merged over plugin defaults.
	 *
	 * @return array
	 */
	public function get_network_defaults() {
		$stored = get_site_option( self::network_option_name(), array() );
		return wp_parse_args( is_array( $stored ) ? $stored : array(), self::default_settings() );
	}

	/**
	 * Register the network-admin settings page under Settings.
	 *
	 * @return void
	 */
	public function register_network_menu() {
		add_submenu_page(
			'settings.php',
			__( 'CraftStudio Defaults', 'acf-craftstudio' ),
			__( 'CraftStudio', 'acf-craftstudio' ),
			'manage_network_options',
			'acfcs-network',
			array( $this, 'render_network_settings' )
		);
	}

	/**
	 * Render the network defaults page.
	 *
	 * @return void
	 */
	public function render_network_settings() {
		if ( ! current_user_can( 'manage_network_options' ) ) {
			wp_die( esc_html__( 'Forbidden.', 'acf-craftstudio' ), 403 );
		}
		$settings = $this->get_network_defaults();
		$sites    = get_sites( array( 'number' => 100, 'fields' => 'ids' ) );
		include ACFCS_PATH . 'admin/views/network-settings.php';
	}

	/**
	 * Save network defaults (admin-post, manage_network_options + nonce).
	 *
	 * @return void
	 */
	public function network_save_defaults() {
		if ( ! current_user_can( 'manage_network_options' ) || ! isset( $_REQUEST['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['_wpnonce'] ) ), 'acfcs_network_save' ) ) {
			wp_die( esc_html__( 'Forbidden.', 'acf-craftstudio' ), 403 );
		}
		$raw = isset( $_POST['acfcs_settings'] ) && is_array( $_POST['acfcs_settings'] ) ? wp_unslash( $_POST['acfcs_settings'] ) : array();
		update_site_option( self::network_option_name(), $this->sanitize_settings( $raw ) );
		wp_safe_redirect( add_query_arg( 'acfcs_network', 'saved', network_admin_url( 'settings.php?page=acfcs-network' ) ) );
		exit;
	}

	/**
	 * Push network defaults to every site (up to 100 per run).
	 * Overwrites each site's CraftStudio settings with the sanitized network
	 * defaults — documented destructive-by-design admin action.
	 *
	 * @return void
	 */
	public function network_push_defaults() {
		if ( ! current_user_can( 'manage_network_options' ) || ! isset( $_REQUEST['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['_wpnonce'] ) ), 'acfcs_network_push' ) ) {
			wp_die( esc_html__( 'Forbidden.', 'acf-craftstudio' ), 403 );
		}
		$clean  = $this->sanitize_settings( $this->get_network_defaults() );
		$sites  = get_sites( array( 'number' => 100, 'fields' => 'ids' ) );
		$done   = 0;
		foreach ( (array) $sites as $site_id ) {
			switch_to_blog( (int) $site_id );
			update_option( ACFCS_OPTION, $clean );
			restore_current_blog();
			$done++;
		}
		wp_safe_redirect( add_query_arg( array( 'acfcs_network' => 'pushed', 'n' => $done ), network_admin_url( 'settings.php?page=acfcs-network' ) ) );
		exit;
	}

	/**
	 * Seed a newly created site's settings from network defaults.
	 *
	 * @param WP_Site $site New site object.
	 * @return void
	 */
	public function seed_new_site_defaults( $site ) {
		$stored = get_site_option( self::network_option_name(), null );
		if ( null === $stored || ! is_array( $stored ) ) {
			return;
		}
		switch_to_blog( (int) $site->blog_id );
		if ( false === get_option( ACFCS_OPTION, false ) ) {
			add_option( ACFCS_OPTION, $this->sanitize_settings( $stored ) );
		}
		restore_current_blog();
	}

	/**
	 * Remote options endpoint for Zidan comboboxes (admin-ajax).
	 *
	 * Powers large selects (themes, ACF field groups, post types) with
	 * search + paging via the Zidan fetchOptions contract. Native,
	 * server-rendered <option>s remain the no-JS fallback.
	 *
	 * @return void
	 */
	public function ajax_zidan_options() {
		check_ajax_referer( 'acfcs_zidan', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Forbidden.', 'acf-craftstudio' ) ), 403 );
		}

		$source = isset( $_GET['source'] ) ? sanitize_key( wp_unslash( $_GET['source'] ) ) : 'themes'; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized above.
		$query  = isset( $_GET['q'] ) ? sanitize_text_field( wp_unslash( $_GET['q'] ) ) : '';
		$page   = isset( $_GET['page'] ) ? max( 1, absint( wp_unslash( $_GET['page'] ) ) ) : 1;
		$per    = 20;

		$all = array();

		switch ( $source ) {
			case 'field_groups':
				if ( function_exists( 'acf_get_field_groups' ) ) {
					foreach ( (array) acf_get_field_groups() as $group ) {
						if ( ! empty( $group['key'] ) ) {
							$all[] = array(
								'value' => $group['key'],
								'label' => ( $group['title'] ?? $group['key'] ) . ' (' . $group['key'] . ')',
							);
						}
					}
				}
				break;

			case 'post_types':
				foreach ( get_post_types( array( 'public' => true ), 'objects' ) as $slug => $pt ) {
					$all[] = array(
						'value' => $slug,
						'label' => $pt->label . ' (' . $slug . ')',
					);
				}
				break;

			case 'themes':
			default:
				foreach ( wp_get_themes() as $slug => $theme ) {
					$all[] = array(
						'value' => $slug,
						'label' => $theme->get( 'Name' ) . ' (' . $slug . ')',
					);
				}
				break;
		}

		if ( '' !== $query ) {
			$all = array_values(
				array_filter(
					$all,
					static function ( $item ) use ( $query ) {
						return false !== stripos( $item['label'], $query ) || false !== stripos( $item['value'], $query );
					}
				)
			);
		}

		$total = count( $all );
		$items = array_slice( $all, ( $page - 1 ) * $per, $per );

		wp_send_json(
			array(
				'items' => $items,
				'total' => $total,
				'page'  => $page,
				'pages' => max( 1, (int) ceil( $total / $per ) ),
			)
		);
	}

	/**
	 * AJAX endpoint for CraftStudio tool pages (Dashboard, Generator,
	 * Auditor, Smart Enqueue). Re-renders the page view inside admin-ajax
	 * so actions return JSON + HTML instead of a full-page reload. The
	 * views' existing POST/GET handling runs unchanged; JS swaps the
	 * .acfcs-main contents with the returned markup.
	 *
	 * @return void
	 */
	public function ajax_tool_action() {
		$page = isset( $_REQUEST['acfcs_page'] ) ? sanitize_key( wp_unslash( $_REQUEST['acfcs_page'] ) ) : '';

		$map = array(
			'dashboard' => array( 'acfcs_dashboard', 'dashboard' ),
			'generator' => array( 'acfcs_generator', 'acf-generator' ),
			'auditor'   => array( 'acfcs_auditor', 'code-auditor' ),
			'enqueue'   => array( 'acfcs_enqueue', 'assets-enqueue' ),
		);

		if ( ! isset( $map[ $page ] ) ) {
			wp_send_json_error( array( 'message' => __( 'Unknown tool page.', 'acf-craftstudio' ) ), 400 );
		}

		list( $nonce_action, $view ) = $map[ $page ];

		check_ajax_referer( $nonce_action, 'acfcs_nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Forbidden.', 'acf-craftstudio' ) ), 403 );
		}

		// GET-style scan forms (Audit toolbar) post their fields instead;
		// move acfcs_* params into $_GET so the view reads them unchanged.
		if ( ! empty( $_POST['acfcs_via_get'] ) ) {
			unset( $_POST['acfcs_via_get'], $_POST['acfcs_page'], $_POST['acfcs_nonce'] );

			foreach ( $_POST as $key => $value ) {
				if ( 0 === strpos( $key, 'acfcs_' ) ) {
					$_GET[ $key ] = $value;
					unset( $_POST[ $key ] );
				}
			}
		}

		ob_start();
		$this->render_view( $view );
		$html = (string) ob_get_clean();

		wp_send_json_success( array( 'html' => $html ) );
	}

	/**
	 * Hide duplicate WP submenus — the in-page sidenav is the navigation.
	 * CSS-only (page hooks stay registered, so admin.php?page=… still works).
	 * The top-level menu item remains visible in the WP sidebar.
	 *
	 * @return void
	 */
	public function hide_duplicate_submenus() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		?>
		<style id="acfcs-hide-submenus">
			#adminmenu ul.wp-submenu li a[href*="page=acfcs-"],
			#adminmenu ul.wp-submenu li a[href$="page=acf-craftstudio"] { display: none !important; }
		</style>
		<?php
	}

	/**
	 * Download current settings as JSON (admin-post, nonce + capability gated).
	 *
	 * @return void
	 */
	public function export_settings() {
		if ( ! current_user_can( 'manage_options' ) || ! isset( $_REQUEST['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['_wpnonce'] ) ), 'acfcs_export' ) ) {
			wp_die( esc_html__( 'Forbidden.', 'acf-craftstudio' ), 403 );
		}

		$data = wp_json_encode( $this->get_settings(), JSON_PRETTY_PRINT );

		header( 'Content-Type: application/json; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="acf-craftstudio-settings.json"' );
		header( 'Content-Length: ' . strlen( (string) $data ) );
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON download of own settings.
		echo $data;
		exit;
	}

	/**
	 * Import settings from an uploaded JSON file (same sanitizer as the form).
	 *
	 * @return void
	 */
	public function import_settings() {
		if ( ! current_user_can( 'manage_options' ) || ! isset( $_REQUEST['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['_wpnonce'] ) ), 'acfcs_import' ) ) {
			wp_die( esc_html__( 'Forbidden.', 'acf-craftstudio' ), 403 );
		}

		$redirect = admin_url( 'admin.php?page=acfcs-settings' );
		$file = $_FILES['settings_file'] ?? null; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- validated below.

		if ( ! $file || ! isset( $file['tmp_name'] ) || ! is_uploaded_file( $file['tmp_name'] ) || (int) $file['size'] > 65536 ) {
			wp_safe_redirect( add_query_arg( 'acfcs_import', 'error', $redirect ) );
			exit;
		}

		$raw = file_get_contents( $file['tmp_name'] ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- uploaded JSON import.
		$data = json_decode( (string) $raw, true );

		if ( ! is_array( $data ) ) {
			wp_safe_redirect( add_query_arg( 'acfcs_import', 'error', $redirect ) );
			exit;
		}

		update_option( ACFCS_OPTION, $this->sanitize_settings( $data ) );
		wp_safe_redirect( add_query_arg( 'acfcs_import', 'ok', $redirect ) );
		exit;
	}

	/**
	 * AJAX settings import for the Zidan compact file field.
	 * Same validation + sanitizer as the classic form post; JSON responses.
	 *
	 * @return void
	 */
	public function import_settings_ajax() {
		if ( ! current_user_can( 'manage_options' ) || ! isset( $_REQUEST['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['_wpnonce'] ) ), 'acfcs_import' ) ) {
			wp_send_json_error( array( 'message' => __( 'Forbidden.', 'acf-craftstudio' ) ), 403 );
		}

		$file = $_FILES['settings_file'] ?? null; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- validated below.

		if ( ! $file || ! isset( $file['tmp_name'] ) || ! is_uploaded_file( $file['tmp_name'] ) || (int) $file['size'] > 65536 ) {
			wp_send_json_error( array( 'message' => __( 'Upload a valid settings JSON file (max 64 KB).', 'acf-craftstudio' ) ), 400 );
		}

		$data = json_decode( (string) file_get_contents( $file['tmp_name'] ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- uploaded JSON import.

		if ( ! is_array( $data ) ) {
			wp_send_json_error( array( 'message' => __( 'Invalid JSON file.', 'acf-craftstudio' ) ), 400 );
		}

		update_option( ACFCS_OPTION, $this->sanitize_settings( $data ) );
		wp_send_json_success( array( 'message' => __( 'Settings imported successfully.', 'acf-craftstudio' ) ) );
	}

	/**
	 * Download Code Auditor findings as JSON (admin-post, nonce + capability gated).
	 * Re-runs the scan with the posted scope/checks so the file matches the page.
	 *
	 * @return void
	 */
	public function export_audit() {
		if ( ! current_user_can( 'manage_options' ) || ! isset( $_REQUEST['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['_wpnonce'] ) ), 'acfcs_export_audit' ) ) {
			wp_die( esc_html__( 'Forbidden.', 'acf-craftstudio' ), 403 );
		}

		$settings = $this->get_settings();
		$limit    = (int) ( $settings['scan_file_limit'] ?? 500 );
		$scope    = isset( $_POST['acfcs_scope'] ) ? sanitize_key( wp_unslash( $_POST['acfcs_scope'] ) ) : 'theme'; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified above.
		$sub      = isset( $_POST['acfcs_subfolder'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['acfcs_subfolder'] ) ), '/' ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified above.
		$checks   = isset( $_POST['acfcs_checks'] ) ? array_map( 'sanitize_key', (array) wp_unslash( $_POST['acfcs_checks'] ) ) : array( 'query_posts', 'reset', 'unbounded', 'no_found', 'echo', 'deprecated', 'security', 'slug', 'other' ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified above.

		$scan = $this->auditor->scan_theme( $limit );

		if ( 'subfolder' === $scope && '' !== $sub ) {
			$needle = '/' . $sub . '/';
			$scan['issues'] = array_values( array_filter( $scan['issues'], function( $i ) use ( $needle ) { return false !== strpos( '/' . $i['file'], $needle ); } ) );
			$scan['count']  = count( array_filter( $scan['files'], function( $f ) use ( $needle ) { return false !== strpos( str_replace( '\\', '/', $f ), $needle ); } ) );
		}

		$rule_map = $this->auditor->rule_map();
		$enabled_rules = array();
		foreach ( $checks as $ck ) {
			if ( isset( $rule_map[ $ck ] ) ) {
				$enabled_rules = array_merge( $enabled_rules, $rule_map[ $ck ] );
			}
		}
		$acfcs_other       = in_array( 'other', $checks, true );
		$acfcs_known_rules = array();
		foreach ( $rule_map as $acfcs_rs ) {
			$acfcs_known_rules = array_merge( $acfcs_known_rules, $acfcs_rs );
		}
		// Mirror the page: filtering applies only after a Run (acfcs_filtered flag).
		$acfcs_filtered = ! empty( $_POST['acfcs_filtered'] ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified above.
		if ( $acfcs_filtered ) {
			$scan['issues'] = array_values( array_filter( $scan['issues'], function( $i ) use ( $enabled_rules, $acfcs_other, $acfcs_known_rules ) {
				if ( in_array( $i['rule'] ?? '', $enabled_rules, true ) ) {
					return true;
				}
				return $acfcs_other && ! in_array( $i['rule'] ?? '', $acfcs_known_rules, true );
			} ) );
		}

		$findings = array();
		$summary  = array( 'critical' => 0, 'warning' => 0, 'notice' => 0 );
		foreach ( $scan['issues'] as $issue ) {
			$sev = (string) ( $issue['severity'] ?? 'notice' );
			if ( isset( $summary[ $sev ] ) ) {
				$summary[ $sev ]++;
			}
			$findings[] = array(
				'severity'         => $sev,
				'rule'             => (string) ( $issue['rule'] ?? '' ),
				'file'             => (string) ( $issue['file'] ?? '' ),
				'line'             => (int) ( $issue['line'] ?? 0 ),
				'why_it_matters'   => (string) ( $issue['message'] ?? '' ),
				'current_code'     => (string) ( $issue['code'] ?? '' ),
				'recommended_fix'  => (string) ( $issue['fix'] ?? '' ),
			);
		}

		$format = isset( $_POST['acfcs_format'] ) ? sanitize_key( wp_unslash( $_POST['acfcs_format'] ) ) : 'json'; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified above.
		if ( ! in_array( $format, array( 'json', 'checkstyle', 'csv' ), true ) ) {
			$format = 'json';
		}

		$payload = array(
			'tool'           => 'ACF CraftStudio Code Auditor',
			'generated'      => gmdate( 'c' ),
			'plugin_version' => defined( 'ACFCS_VERSION' ) ? ACFCS_VERSION : '',
			'theme'          => get_stylesheet(),
			'parent_theme'   => get_template(),
			'scope'          => array( 'type' => $scope, 'subfolder' => $sub, 'checks_filtered' => $acfcs_filtered ),
			'checks'         => array_values( $checks ),
			'files_scanned'  => (int) $scan['count'],
			'file_limit_hit' => ! empty( $scan['limited'] ),
			'summary'        => $summary,
			'findings_count' => count( $findings ),
			'findings'       => $findings,
		);

		if ( 'json' === $format ) {
			$data = wp_json_encode( $payload, JSON_PRETTY_PRINT );
			$mime = 'application/json; charset=utf-8';
			$ext  = 'json';
		} elseif ( 'checkstyle' === $format ) {
			$data = $this->audit_findings_checkstyle( $findings );
			$mime = 'application/xml; charset=utf-8';
			$ext  = 'xml';
		} else {
			$data = $this->audit_findings_csv( $findings );
			$mime = 'text/csv; charset=utf-8';
			$ext  = 'csv';
		}

		header( 'Content-Type: ' . $mime );
		header( 'Content-Disposition: attachment; filename="acfcs-audit-' . gmdate( 'Ymd-His' ) . '.' . $ext . '"' );
		header( 'Content-Length: ' . strlen( (string) $data ) );
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- file download of own scan results.
		echo $data;
		exit;
	}

	/**
	 * Render audit findings as Checkstyle XML (CI/PHPCS-compatible reporters).
	 *
	 * @param array $findings Normalized findings rows.
	 * @return string
	 */
	private function audit_findings_checkstyle( $findings ) {
		$by_file = array();
		foreach ( $findings as $f ) {
			$by_file[ $f['file'] ][] = $f;
		}

		$xml = "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n<checkstyle version=\"8\">\n";
		foreach ( $by_file as $file => $items ) {
			$xml .= "\t<file name=\"" . esc_attr( $file ) . "\">\n";
			foreach ( $items as $f ) {
				$sev = 'critical' === $f['severity'] ? 'error' : ( 'warning' === $f['severity'] ? 'warning' : 'info' );
				$xml .= "\t\t<error line=\"" . (int) $f['line'] . "\" severity=\"" . $sev . "\" message=\""
					. esc_attr( $f['rule'] . ': ' . $f['why_it_matters'] ) . "\"/>\n";
			}
			$xml .= "\t</file>\n";
		}
		$xml .= "</checkstyle>\n";

		return $xml;
	}

	/**
	 * Render audit findings as CSV.
	 *
	 * @param array $findings Normalized findings rows.
	 * @return string
	 */
	private function audit_findings_csv( $findings ) {
		$fh = fopen( 'php://temp', 'r+' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- memory stream, no disk I/O.
		if ( false === $fh ) {
			return '';
		}

		fputcsv( $fh, array( 'severity', 'rule', 'file', 'line', 'message', 'current_code', 'recommended_fix' ) );
		foreach ( $findings as $f ) {
			fputcsv(
				$fh,
				array(
					$f['severity'],
					$f['rule'],
					$f['file'],
					$f['line'],
					$f['why_it_matters'],
					$f['current_code'],
					$f['recommended_fix'],
				)
			);
		}
		rewind( $fh );
		$csv = stream_get_contents( $fh );
		fclose( $fh );

		return false === $csv ? '' : $csv;
	}

	/**
	 * Download every field group as a zip of JSON files (admin-post).
	 *
	 * @return void
	 */
	public function export_all_groups() {
		if ( ! current_user_can( 'manage_options' ) || ! isset( $_REQUEST['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['_wpnonce'] ) ), 'acfcs_export_all_groups' ) ) {
			wp_die( esc_html__( 'Forbidden.', 'acf-craftstudio' ), 403 );
		}
		if ( ! class_exists( 'ZipArchive' ) ) {
			wp_die( esc_html__( 'ZipArchive is not available on this server. Use the single-group Download .json instead.', 'acf-craftstudio' ) );
		}
		$groups = $this->acf_generator->field_groups();
		if ( ! $groups ) {
			wp_die( esc_html__( 'No field groups found.', 'acf-craftstudio' ) );
		}
		$tmp = tempnam( sys_get_temp_dir(), 'acfcs-groups-' );
		if ( ! $tmp ) {
			wp_die( esc_html__( 'Could not create a temporary file.', 'acf-craftstudio' ) );
		}
		$zip = new ZipArchive();
		if ( true !== $zip->open( $tmp, ZipArchive::CREATE | ZipArchive::OVERWRITE ) ) {
			@unlink( $tmp ); // phpcs:ignore WordPress.WP.AlternativeFunctions.unlink_unlink -- temp cleanup.
			wp_die( esc_html__( 'Could not create the zip archive.', 'acf-craftstudio' ) );
		}
		$count = 0;
		foreach ( $groups as $g ) {
			$json = $this->acf_generator->group_json( $g['key'] ?? '' );
			if ( is_wp_error( $json ) ) {
				continue;
			}
			$zip->addFromString( sanitize_file_name( $g['key'] ?? ( 'group-' . $count ) ) . '.json', $json );
			$count++;
		}
		$zip->close();
		if ( ! $count ) {
			@unlink( $tmp ); // phpcs:ignore WordPress.WP.AlternativeFunctions.unlink_unlink -- temp cleanup.
			wp_die( esc_html__( 'No groups could be exported.', 'acf-craftstudio' ) );
		}
		$fname = 'acfcs-groups-' . gmdate( 'Ymd-His' ) . '.zip';
		header( 'Content-Type: application/zip' );
		header( 'Content-Disposition: attachment; filename="' . $fname . '"' );
		header( 'Content-Length: ' . filesize( $tmp ) );
		readfile( $tmp ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- streaming temp zip.
		@unlink( $tmp ); // phpcs:ignore WordPress.WP.AlternativeFunctions.unlink_unlink -- temp cleanup.
		exit;
	}

	/**
	 * Reset all settings to defaults (admin-post, nonce + capability gated,
	 * requires the confirmation checkbox). Generated theme files untouched.
	 *
	 * @return void
	 */
	public function reset_settings() {
		if ( ! current_user_can( 'manage_options' ) || ! isset( $_REQUEST['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['_wpnonce'] ) ), 'acfcs_reset_settings' ) ) {
			wp_die( esc_html__( 'Forbidden.', 'acf-craftstudio' ), 403 );
		}

		$redirect = admin_url( 'admin.php?page=acfcs-settings' );

		if ( empty( $_POST['acfcs_confirm_reset'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified above.
			wp_safe_redirect( add_query_arg( 'acfcs_reset', 'error', $redirect ) );
			exit;
		}

		update_option( ACFCS_OPTION, $this->sanitize_settings( self::default_settings() ) );
		wp_safe_redirect( add_query_arg( 'acfcs_reset', 'ok', $redirect ) );
		exit;
	}

	/**
	 * Load the theme's generated asset-rules file, if present.
	 * Written by Smart Enqueue → "Save Asset Rules" (inc/acfcs-asset-rules.php).
	 *
	 * @return void
	 */
	public function load_theme_asset_rules() {
		$file = get_stylesheet_directory() . '/inc/acfcs-asset-rules.php';

		if ( file_exists( $file ) ) {
			require_once $file;
		}
	}

	/**
	 * Load class files.
	 *
	 * @return void
	 */
	private function load_includes() {
		require_once ACFCS_PATH . 'includes/class-scaffolder.php';
		require_once ACFCS_PATH . 'includes/class-asset-manager.php';
		require_once ACFCS_PATH . 'includes/class-acf-generator.php';
		require_once ACFCS_PATH . 'includes/class-code-auditor.php';
		require_once ACFCS_PATH . 'includes/class-frontend-bar.php';
	}

	/**
	 * Default settings.
	 *
	 * @return array
	 */
	public static function default_settings() {
		return array(
			'enable_dev_bar'       => 1,
			'dev_bar_queries'      => 1,
			'dev_bar_position'     => 'bottom-left',
			'dev_bar_hide_mobile'  => 0,
			'json_sync'            => 1,
			'enable_zidan'         => 1,
			'scan_file_limit'      => 500,
			'asset_size_budget_kb' => 100,
			'remove_generated_on_uninstall' => 0,
			'audit_schedule'       => 0,
			'audit_baseline_auto'   => 0,
		);
	}

	/**
	 * Read merged settings.
	 *
	 * @return array
	 */
	public function get_settings() {
		$stored = get_option( ACFCS_OPTION, array() );

		if ( ! is_array( $stored ) ) {
			$stored = array();
		}

		return wp_parse_args( $stored, self::default_settings() );
	}

	/**
	 * Register the settings option with a strict sanitizer.
	 *
	 * @return void
	 */
	public function register_settings() {
		register_setting(
			'acfcs_settings_group',
			ACFCS_OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize_settings' ),
				'default'           => self::default_settings(),
				'show_in_rest'      => false,
			)
		);
	}

	/**
	 * Sanitize the settings payload.
	 *
	 * @param mixed $input Raw input.
	 * @return array
	 */
	public function sanitize_settings( $input ) {
		$input = is_array( $input ) ? $input : array();
		$pos   = isset( $input['dev_bar_position'] ) ? sanitize_key( $input['dev_bar_position'] ) : 'bottom-left';
		if ( ! in_array( $pos, array( 'bottom-left', 'bottom-right', 'top-right' ), true ) ) {
			$pos = 'bottom-left';
		}

		return array(
			'enable_dev_bar'       => empty( $input['enable_dev_bar'] ) ? 0 : 1,
			'dev_bar_queries'      => empty( $input['dev_bar_queries'] ) ? 0 : 1,
			'dev_bar_position'     => $pos,
			'dev_bar_hide_mobile'  => empty( $input['dev_bar_hide_mobile'] ) ? 0 : 1,
			'json_sync'            => empty( $input['json_sync'] ) ? 0 : 1,
			'enable_zidan'         => empty( $input['enable_zidan'] ) ? 0 : 1,
			'scan_file_limit'      => isset( $input['scan_file_limit'] ) ? min( 2000, max( 50, absint( $input['scan_file_limit'] ) ) ) : 500,
			'asset_size_budget_kb' => isset( $input['asset_size_budget_kb'] ) ? min( 2000, max( 10, absint( $input['asset_size_budget_kb'] ) ) ) : 100,
			'remove_generated_on_uninstall' => empty( $input['remove_generated_on_uninstall'] ) ? 0 : 1,
			'audit_schedule'       => empty( $input['audit_schedule'] ) ? 0 : 1,
			'audit_baseline_auto'   => empty( $input['audit_baseline_auto'] ) ? 0 : 1,
		);
	}

	/**
	 * Load translations.
	 *
	 * @return void
	 */
	public function load_textdomain() {
		load_plugin_textdomain( 'acf-craftstudio', false, dirname( plugin_basename( ACFCS_FILE ) ) . '/languages' );
	}

	/**
	 * Register the admin menu and sub-pages.
	 *
	 * @return void
	 */
	public function register_menu() {
		$this->page_hooks[] = add_menu_page(
			__( 'ACF CraftStudio', 'acf-craftstudio' ),
			__( 'ACF CraftStudio', 'acf-craftstudio' ),
			'manage_options',
			'acf-craftstudio',
			array( $this, 'render_dashboard' ),
			'dashicons-editor-code',
			58
		);

		$this->page_hooks[] = add_submenu_page(
			'acf-craftstudio',
			__( 'Dashboard', 'acf-craftstudio' ),
			__( 'Dashboard', 'acf-craftstudio' ),
			'manage_options',
			'acf-craftstudio',
			array( $this, 'render_dashboard' )
		);

		$this->page_hooks[] = add_submenu_page(
			'acf-craftstudio',
			__( 'Smart Enqueue', 'acf-craftstudio' ),
			__( 'Smart Enqueue', 'acf-craftstudio' ),
			'manage_options',
			'acfcs-enqueue',
			array( $this, 'render_enqueue' )
		);

		$this->page_hooks[] = add_submenu_page(
			'acf-craftstudio',
			__( 'ACF Generator', 'acf-craftstudio' ),
			__( 'ACF Generator', 'acf-craftstudio' ),
			'manage_options',
			'acfcs-generator',
			array( $this, 'render_generator' )
		);

		$this->page_hooks[] = add_submenu_page(
			'acf-craftstudio',
			__( 'Code Auditor', 'acf-craftstudio' ),
			__( 'Code Auditor', 'acf-craftstudio' ),
			'manage_options',
			'acfcs-auditor',
			array( $this, 'render_auditor' )
		);

		$this->page_hooks[] = add_submenu_page(
			'acf-craftstudio',
			__( 'Info & Guide', 'acf-craftstudio' ),
			__( 'Info & Guide', 'acf-craftstudio' ),
			'manage_options',
			'acfcs-info',
			array( $this, 'render_info' )
		);

		$this->page_hooks[] = add_submenu_page(
			'acf-craftstudio',
			__( 'Settings', 'acf-craftstudio' ),
			__( 'Settings', 'acf-craftstudio' ),
			'manage_options',
			'acfcs-settings',
			array( $this, 'render_settings' )
		);
	}

	/**
	 * Capability gate and view loader.
	 *
	 * @param string $view View file name without extension.
	 * @param array  $args Extra locals.
	 * @return void
	 */
	public function render_view( $view, $args = array() ) {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'acf-craftstudio' ), 403 );
		}

		$view = preg_replace( '/[^a-z0-9\-]/i', '', $view );
		$file = ACFCS_PATH . 'admin/views/' . $view . '.php';

		if ( ! file_exists( $file ) ) {
			wp_die( esc_html__( 'The requested view does not exist.', 'acf-craftstudio' ) );
		}

		$plugin   = $this;
		$settings = $this->get_settings();
		$args     = is_array( $args ) ? $args : array();

		// phpcs:ignore WordPress.PHP.DontExtract.extract_extract -- view locals are explicit.
		extract( $args, EXTR_SKIP );

		include $file;
	}

	/**
	 * Dashboard callback.
	 *
	 * @return void
	 */
	public function render_dashboard() {
		$this->render_view( 'dashboard' );
	}

	/**
	 * Smart enqueue callback.
	 *
	 * @return void
	 */
	public function render_enqueue() {
		$this->render_view( 'assets-enqueue' );
	}

	/**
	 * ACF generator callback.
	 *
	 * @return void
	 */
	public function render_generator() {
		$this->render_view( 'acf-generator' );
	}

	/**
	 * Auditor callback.
	 *
	 * @return void
	 */
	public function render_auditor() {
		$this->render_view( 'code-auditor' );
	}

	/**
	 * Info & guide callback.
	 *
	 * @return void
	 */
	public function render_info() {
		$this->render_view( 'info' );
	}

	/**
	 * Settings callback.
	 *
	 * @return void
	 */
	public function render_settings() {
		$this->render_view( 'settings' );
	}

	/**
	 * Load admin CSS/JS only on plugin screens.
	 *
	 * @param string $hook Current admin page hook.
	 * @return void
	 */
	public function enqueue_admin_assets( $hook ) {
		if ( ! in_array( $hook, $this->page_hooks, true ) ) {
			return;
		}

		// Zidan Select (full build) from pinned jsDelivr CDN — admin inputs only.
		// Repo: https://github.com/akhtar1985/zidan-select (npm: zidan-select@2.6.2)
		$zidan_deps   = array();
		$use_zidan    = ! empty( $this->settings['enable_zidan'] );
		$zidan_base   = rtrim(
			(string) apply_filters( 'acfcs_zidan_cdn_base', 'https://cdn.jsdelivr.net/npm/zidan-select@2.6.2' ),
			'/'
		);
		$zidan_ver    = '2.6.2';

		if ( $use_zidan ) {
			$default_base = 'https://cdn.jsdelivr.net/npm/zidan-select@2.6.2';
			$sri_map      = ( $zidan_base === $default_base )
				? array(
					'acfcs-zidan-core'  => 'sha384-Eu9K2jj2DHo6uKxWsl9J01IFJOqOaCgUbtox7lXbZ5fCI+aDgB3ZPwCk9YANPtkY',
					'acfcs-zidan-theme' => 'sha384-9jcjDRmUcoUypCbeubbGeluq4qfOD4sLK4YyMKR09I5bm0aFZr9d11qFeIx3pQJi',
					'acfcs-zidan'       => 'sha384-QBVGL9Os4oYkYbIKAA2EIpqfcqO8mdC+xUGrAP6OByy3oWjBmR2lnZLRbZZKUC4q',
				)
				: array();
			/**
			 * Filter Subresource Integrity (SRI) hashes for Zidan CDN assets.
			 *
			 * @param array<string,string> $sri_map    Handle => integrity attribute value.
			 * @param string               $zidan_base CDN base URL.
			 */
			$sri_map = (array) apply_filters( 'acfcs_zidan_sri', $sri_map, $zidan_base );

			wp_enqueue_style( 'acfcs-zidan-core', $zidan_base . '/plugin-core.min.css', array(), $zidan_ver );
			wp_enqueue_style( 'acfcs-zidan-theme', $zidan_base . '/plugin-theme.min.css', array( 'acfcs-zidan-core' ), $zidan_ver );

			wp_enqueue_script(
				'acfcs-zidan',
				$zidan_base . '/zidan-form.min.js',
				array(),
				$zidan_ver,
				array(
					'in_footer' => true,
					'strategy'  => 'defer',
				)
			);

			if ( ! empty( $sri_map ) ) {
				add_filter(
					'style_loader_tag',
					static function ( $html, $handle ) use ( $sri_map ) {
						if ( isset( $sri_map[ $handle ] ) && '' !== $sri_map[ $handle ] && false === strpos( $html, 'integrity=' ) ) {
							$attr = ' integrity="' . esc_attr( $sri_map[ $handle ] ) . '" crossorigin="anonymous"';
							$html = str_replace( ' />', $attr . ' />', $html );
							if ( false === strpos( $html, 'integrity=' ) ) {
								$html = str_replace( '>', $attr . '>', $html );
							}
						}
						return $html;
					},
					10,
					2
				);
				add_filter(
					'script_loader_tag',
					static function ( $tag, $handle ) use ( $sri_map ) {
						if ( isset( $sri_map[ $handle ] ) && '' !== $sri_map[ $handle ] && false === strpos( $tag, 'integrity=' ) ) {
							$attr = ' integrity="' . esc_attr( $sri_map[ $handle ] ) . '" crossorigin="anonymous"';
							$tag  = preg_replace( '/<script\b/', '<script' . $attr, $tag, 1 );
						}
						return $tag;
					},
					10,
					2
				);
			}

			$zidan_deps[] = 'acfcs-zidan';
		}

		wp_enqueue_style(
			'acfcs-admin',
			ACFCS_URL . 'admin/assets/admin.css',
			$use_zidan ? array( 'acfcs-zidan-theme' ) : array(),
			ACFCS_VERSION
		);

		wp_enqueue_script(
			'acfcs-admin',
			ACFCS_URL . 'admin/assets/admin.js',
			$zidan_deps,
			ACFCS_VERSION,
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);

		wp_localize_script(
			'acfcs-admin',
			'acfcsAdmin',
			array(
				'copied' => __( 'Copied!', 'acf-craftstudio' ),
				'copy'   => __( 'Copy code', 'acf-craftstudio' ),
				'error'  => __( 'Copy failed. Select the code manually.', 'acf-craftstudio' ),
				'zidan'  => $use_zidan ? 1 : 0,
				'zidanAjaxUrl' => admin_url( 'admin-ajax.php' ),
				'zidanNonce'   => $use_zidan ? wp_create_nonce( 'acfcs_zidan' ) : '',
				'importNonce'  => wp_create_nonce( 'acfcs_import' ),
				'nonces' => array(
					'dashboard' => wp_create_nonce( 'acfcs_dashboard' ),
					'generator' => wp_create_nonce( 'acfcs_generator' ),
					'auditor'   => wp_create_nonce( 'acfcs_auditor' ),
					'enqueue'   => wp_create_nonce( 'acfcs_enqueue' ),
				),
			)
		);
	}

	/**
	 * Add a JSON save point in the active theme when enabled.
	 *
	 * @return void
	 */
	public function setup_json_sync() {
		if ( empty( $this->settings['json_sync'] ) ) {
			return;
		}

		$dir = $this->get_acf_json_dir();

		if ( '' === $dir ) {
			return;
		}

		if ( ! is_dir( $dir ) ) {
			wp_mkdir_p( $dir );
		}

		add_filter( 'acf/settings/save_json', array( $this, 'filter_json_save_point' ) );
		add_filter( 'acf/settings/load_json', array( $this, 'filter_json_load_point' ) );
	}

	/**
	 * Resolve the theme acf-json folder, if the theme directory is writable.
	 *
	 * @return string Absolute path or empty string.
	 */
	public function get_acf_json_dir() {
		$theme_dir = get_stylesheet_directory();

		if ( ! $theme_dir || ! is_dir( $theme_dir ) ) {
			return '';
		}

		$dir = trailingslashit( $theme_dir ) . 'acf-json';

		if ( is_dir( $dir ) ) {
			return apply_filters( 'acfcs_json_dir', $dir );
		}

		$parent = dirname( $dir );

		if ( ! is_writable( $parent ) ) {
			return '';
		}

		return apply_filters( 'acfcs_json_dir', $dir );
	}

	/**
	 * ACF save_json filter.
	 *
	 * @param string $path Default path.
	 * @return string
	 */
	public function filter_json_save_point( $path ) {
		$dir = $this->get_acf_json_dir();

		return $dir ? $dir : $path;
	}

	/**
	 * ACF load_json filter.
	 *
	 * @param array $paths Default paths.
	 * @return array
	 */
	public function filter_json_load_point( $paths ) {
		$dir = $this->get_acf_json_dir();

		if ( $dir ) {
			$paths[] = $dir;
		}

		return $paths;
	}

	/**
	 * Warn when ACF is not active.
	 *
	 * @return void
	 */
	public function maybe_render_acf_notice() {
		if ( function_exists( 'acf_get_field_groups' ) ) {
			return;
		}

		if ( ! current_user_can( 'activate_plugins' ) ) {
			return;
		}

		printf(
			'<div class="notice notice-warning is-dismissible"><p><strong>%1$s</strong> %2$s</p></div>',
			esc_html__( 'ACF CraftStudio:', 'acf-craftstudio' ),
			esc_html__( 'Advanced Custom Fields is not active. Theme scaffolding, enqueue tools, and auditing still work, but field, block, and flexible-content generation require ACF.', 'acf-craftstudio' )
		);
	}

	/**
	 * Plugin row action links.
	 *
	 * @param array $links Existing links.
	 * @return array
	 */
	public function plugin_action_links( $links ) {
		$links[] = sprintf(
			'<a href="%s">%s</a>',
			esc_url( admin_url( 'admin.php?page=acfcs-enqueue' ) ),
			esc_html__( 'Smart Enqueue', 'acf-craftstudio' )
		);
		$links[] = sprintf(
			'<a href="%s">%s</a>',
			esc_url( admin_url( 'admin.php?page=acfcs-auditor' ) ),
			esc_html__( 'Code Auditor', 'acf-craftstudio' )
		);
		$links[] = sprintf(
			'<a href="%s">%s</a>',
			esc_url( admin_url( 'admin.php?page=acfcs-settings' ) ),
			esc_html__( 'Settings', 'acf-craftstudio' )
		);

		return $links;
	}

	/**
	 * Add a CraftStudio section to Tools → Site Health → Info.
	 *
	 * @param array $info Debug information sections.
	 * @return array
	 */
	public function site_health_information( $info ) {
		$settings = $this->get_settings();
		$baseline = get_option( 'acfcs_audit_baseline', null );

		$info['acf-craftstudio'] = array(
			'label'  => __( 'ACF CraftStudio', 'acf-craftstudio' ),
			'fields' => array(
				'version'          => array(
					'label' => __( 'Plugin version', 'acf-craftstudio' ),
					'value' => ACFCS_VERSION,
				),
				'acf'              => array(
					'label' => __( 'ACF active', 'acf-craftstudio' ),
					'value' => function_exists( 'acf_get_field_groups' ) ? __( 'Yes', 'acf-craftstudio' ) : __( 'No', 'acf-craftstudio' ),
				),
				'dev_bar'          => array(
					'label' => __( 'Dev Bar', 'acf-craftstudio' ),
					'value' => ! empty( $settings['enable_dev_bar'] ) ? __( 'Enabled', 'acf-craftstudio' ) : __( 'Disabled', 'acf-craftstudio' ),
				),
				'json_sync'        => array(
					'label' => __( 'ACF JSON sync', 'acf-craftstudio' ),
					'value' => ! empty( $settings['json_sync'] ) ? __( 'Enabled', 'acf-craftstudio' ) : __( 'Disabled', 'acf-craftstudio' ),
				),
				'zidan'            => array(
					'label' => __( 'Zidan admin inputs', 'acf-craftstudio' ),
					'value' => ! empty( $settings['enable_zidan'] ) ? __( 'Enabled', 'acf-craftstudio' ) : __( 'Disabled', 'acf-craftstudio' ),
				),
				'audit_baseline'   => array(
					'label' => __( 'Audit baseline', 'acf-craftstudio' ),
					'value' => is_array( $baseline ) && ! empty( $baseline['time'] )
						? sprintf( /* translators: %s: ISO date */ __( 'Saved %s', 'acf-craftstudio' ), $baseline['time'] )
						: __( 'None', 'acf-craftstudio' ),
				),
				'scan_file_limit'  => array(
					'label' => __( 'Scan file limit', 'acf-craftstudio' ),
					'value' => (string) (int) $settings['scan_file_limit'],
				),
				'asset_size_budget' => array(
					'label' => __( 'Asset weight budget', 'acf-craftstudio' ),
					'value' => sprintf( /* translators: %d: kilobytes */ __( '%d KB', 'acf-craftstudio' ), (int) $settings['asset_size_budget_kb'] ),
				),
			),
		);

		return $info;
	}

	/**
	 * Register the wp-admin dashboard widget (manage_options only).
	 *
	 * @return void
	 */
	public function register_dashboard_widget() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		wp_add_dashboard_widget(
			'acfcs_dashboard_widget',
			__( 'ACF CraftStudio', 'acf-craftstudio' ),
			array( $this, 'render_dashboard_widget' )
		);
	}

	/**
	 * Keep the weekly audit cron event in sync with the audit_schedule setting.
	 *
	 * @return void
	 */
	public function sync_audit_schedule() {
		$enabled = ! empty( $this->settings['audit_schedule'] );
		$next    = wp_next_scheduled( 'acfcs_weekly_audit' );

		if ( $enabled && ! $next ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'weekly', 'acfcs_weekly_audit' );
		} elseif ( ! $enabled && $next ) {
			wp_clear_scheduled_hook( 'acfcs_weekly_audit' );
		}
	}

	/**
	 * Cron callback: scan the theme and append a snapshot to the audit history.
	 *
	 * @return void
	 */
	public function run_scheduled_audit() {
		$limit = (int) ( $this->settings['scan_file_limit'] ?? 500 );
		$scan  = $this->auditor->scan_theme( $limit );
		$sum   = isset( $scan['summary'] ) && is_array( $scan['summary'] ) ? $scan['summary'] : array();

		// Top rules by finding count — makes the trend actionable ("which
		// rules grew/shrank") rather than just a total.
		$rule_counts = array();
		foreach ( (array) ( $scan['issues'] ?? array() ) as $issue ) {
			$r = (string) ( $issue['rule'] ?? 'unknown' );
			$rule_counts[ $r ] = ( $rule_counts[ $r ] ?? 0 ) + 1;
		}
		arsort( $rule_counts );

		$snapshot = array(
			'time'      => gmdate( 'c' ),
			'files'     => (int) ( $scan['count'] ?? 0 ),
			'critical'  => (int) ( $sum['critical'] ?? 0 ),
			'warning'   => (int) ( $sum['warning'] ?? 0 ),
			'notice'    => (int) ( $sum['notice'] ?? 0 ),
			'total'     => (int) ( $sum['critical'] ?? 0 ) + (int) ( $sum['warning'] ?? 0 ) + (int) ( $sum['notice'] ?? 0 ),
			'top_rules' => array_slice( $rule_counts, 0, 5, true ),
		);

		$history   = get_option( 'acfcs_audit_history', array() );
		$history   = is_array( $history ) ? $history : array();
		$history   = array_merge( array( $snapshot ), $history );
		$history   = array_slice( $history, 0, 12 );

		update_option( 'acfcs_audit_history', $history, false );

		// Auto-refresh the audit baseline from this scan when enabled, so the
		// Auditor diff and `wp acfcs scan --baseline` compare against last week.
		if ( ! empty( $this->settings['audit_baseline_auto'] ) ) {
			$items = array();
			foreach ( (array) ( $scan['issues'] ?? array() ) as $issue ) {
				$items[] = (string) ( $issue['rule'] ?? '' ) . '|' . (string) ( $issue['file'] ?? '' ) . '|' . (int) ( $issue['line'] ?? 0 );
			}
			update_option( 'acfcs_audit_baseline', array( 'time' => gmdate( 'c' ), 'items' => $items ), false );
		}
	}

	/**
	 * Latest two audit-history snapshots for trend display.
	 *
	 * @return array|null Array with 'current' and 'previous' keys, or null.
	 */
	public function get_audit_trend() {
		$history = get_option( 'acfcs_audit_history', array() );

		if ( ! is_array( $history ) || count( $history ) < 2 ) {
			return null;
		}

		return array(
			'current'  => $history[0],
			'previous' => $history[1],
		);
	}

	/**
	 * System prerequisite checks for the dashboard "System Check" card and
	 * the `acfcs doctor` WP-CLI command.
	 *
	 * @return array<int,array{label:string,status:string,detail:string}>
	 *         status is one of ok|warn|fail.
	 */
	public function system_checks() {
		$rows = array();
		$add  = static function ( $label, $status, $detail = '' ) use ( &$rows ) {
			$rows[] = array( 'label' => $label, 'status' => $status, 'detail' => $detail );
		};

		// PHP floor (plugin requires 7.4).
		$add(
			__( 'PHP version', 'acf-craftstudio' ),
			PHP_VERSION_ID >= 70400 ? 'ok' : 'fail',
			PHP_VERSION . ( PHP_VERSION_ID < 70400 ? ' — plugin requires 7.4+' : '' )
		);

		// WordPress floor (plugin requires 5.9).
		global $wp_version;
		$add(
			__( 'WordPress version', 'acf-craftstudio' ),
			version_compare( (string) $wp_version, '5.9', '>=' ) ? 'ok' : 'fail',
			(string) $wp_version . ' — plugin requires 5.9+'
		);

		// PHP extensions the plugin relies on.
		foreach ( array( 'mbstring', 'json', 'zip' ) as $ext ) {
			$add(
				'PHP extension: ' . $ext,
				extension_loaded( $ext ) ? 'ok' : 'warn',
				extension_loaded( $ext ) ? '' : __( 'not loaded — some features may degrade', 'acf-craftstudio' )
			);
		}

		// WP_Filesystem — required for all theme writes. Only probe it when the
		// method is 'direct'; on FTP/SSH hosts WP_Filesystem() would attempt a
		// real network connect (up to FS_CONNECT_TIMEOUT) on every Dashboard
		// load just to render this card.
		$fs_method   = function_exists( 'get_filesystem_method' ) ? get_filesystem_method() : 'direct';
		$fs_ok       = 'direct' === $fs_method && function_exists( 'WP_Filesystem' ) && WP_Filesystem();
		$fs_status   = 'direct' === $fs_method ? ( $fs_ok ? 'ok' : 'fail' ) : 'warn';
		$fs_detail   = 'direct' === $fs_method
			? ( $fs_ok ? '' : __( 'cannot get filesystem credentials — theme writes will fail', 'acf-craftstudio' ) )
			: sprintf( __( 'method is %s — writes will prompt for credentials when needed', 'acf-craftstudio' ), $fs_method );
		$add(
			__( 'WP_Filesystem access', 'acf-craftstudio' ),
			$fs_status,
			$fs_detail
		);

		// Active theme directory writable.
		$theme_dir = get_stylesheet_directory();
		$add(
			__( 'Theme directory writable', 'acf-craftstudio' ),
			is_dir( $theme_dir ) && wp_is_writable( $theme_dir ) ? 'ok' : 'fail',
			$theme_dir
		);

		// acf-json dir: exists+writable, or creatable via theme dir.
		$json_dir = trailingslashit( $theme_dir ) . 'acf-json';
		if ( is_dir( $json_dir ) ) {
			$add(
				__( 'acf-json directory', 'acf-craftstudio' ),
				wp_is_writable( $json_dir ) ? 'ok' : 'warn',
				wp_is_writable( $json_dir ) ? $json_dir : $json_dir . ' — not writable'
			);
		} else {
			$add(
				__( 'acf-json directory', 'acf-craftstudio' ),
				wp_is_writable( $theme_dir ) ? 'ok' : 'warn',
				__( 'missing — will be created on demand', 'acf-craftstudio' )
			);
		}

		// ACF presence (info-level — plugin degrades gracefully without it).
		$acf_active = function_exists( 'acf_get_field_groups' ) || function_exists( 'get_field' );
		$add(
			__( 'ACF active', 'acf-craftstudio' ),
			$acf_active ? 'ok' : 'warn',
			$acf_active ? ( function_exists( 'acf_get_setting' ) ? (string) acf_get_setting( 'version' ) : '' ) : __( 'not detected — generator features unavailable', 'acf-craftstudio' )
		);

		// Weekly audit cron when the schedule option is enabled.
		$settings = $this->get_settings();
		if ( ! empty( $settings['audit_schedule'] ) ) {
			$next = wp_next_scheduled( 'acfcs_weekly_audit' );
			$add(
				__( 'Weekly audit cron', 'acf-craftstudio' ),
				$next ? 'ok' : 'warn',
				$next ? __( 'scheduled', 'acf-craftstudio' ) . ' — ' . wp_date( 'Y-m-d H:i', $next ) : __( 'enabled but not scheduled', 'acf-craftstudio' )
			);
		}

		return $rows;
	}

	/**
	 * Render the dashboard widget: last audit counts + quick links.
	 *
	 * @return void
	 */
	public function render_dashboard_widget() {
		$settings = $this->get_settings();
		$baseline = get_option( 'acfcs_audit_baseline', null );
		$theme    = wp_get_theme();

		echo '<div class="acfcs-dash-widget">';

		echo '<p><strong>' . esc_html( sprintf( /* translators: %s: theme name */ __( 'Theme: %s', 'acf-craftstudio' ), $theme->get( 'Name' ) ) ) . '</strong><br>';
		echo '<span class="description">' . esc_html( sprintf( /* translators: %s: ACF status */ __( 'ACF: %s', 'acf-craftstudio' ), function_exists( 'acf_get_field_groups' ) ? __( 'active', 'acf-craftstudio' ) : __( 'not detected', 'acf-craftstudio' ) ) ) . '</span></p>';

		if ( is_array( $baseline ) && isset( $baseline['items'] ) && is_array( $baseline['items'] ) ) {
			echo '<p>' . esc_html( sprintf( /* translators: 1: number of findings, 2: date */ __( 'Audit baseline: %1$d findings saved %2$s', 'acf-craftstudio' ), count( $baseline['items'] ), (string) ( $baseline['time'] ?? '' ) ) ) . '</p>';
		} else {
			echo '<p><span class="description">' . esc_html__( 'No audit baseline saved yet.', 'acf-craftstudio' ) . '</span></p>';
		}

		echo '<p>';
		printf(
			'<a class="button button-small" href="%s">%s</a> ',
			esc_url( admin_url( 'admin.php?page=acfcs-auditor' ) ),
			esc_html__( 'Run Audit', 'acf-craftstudio' )
		);
		printf(
			'<a class="button button-small" href="%s">%s</a> ',
			esc_url( admin_url( 'admin.php?page=acfcs-enqueue' ) ),
			esc_html__( 'Smart Enqueue', 'acf-craftstudio' )
		);
		printf(
			'<a class="button button-small" href="%s">%s</a>',
			esc_url( admin_url( 'admin.php?page=acf-craftstudio' ) ),
			esc_html__( 'Dashboard', 'acf-craftstudio' )
		);
		echo '</p>';

		echo '<p class="description">' . esc_html( sprintf( /* translators: %d: dev bar position */ __( 'Dev bar: %s', 'acf-craftstudio' ), ! empty( $settings['enable_dev_bar'] ) ? __( 'on', 'acf-craftstudio' ) . ' (' . $settings['dev_bar_position'] . ')' : __( 'off', 'acf-craftstudio' ) ) ) . '</p>';

		echo '</div>';
	}

	/**
	 * Frontend admin-bar menu for admins: quick links to plugin pages plus a
	 * dev-bar status shortcut. Only renders when the admin bar is shown.
	 *
	 * @param WP_Admin_Bar $bar Admin bar instance.
	 * @return void
	 */
	public function add_admin_bar_menu( $bar ) {
		if ( ! is_admin_bar_showing() || ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$bar->add_node(
			array(
				'id'    => 'acfcs',
				'title' => 'CraftStudio',
				'href'  => admin_url( 'admin.php?page=acf-craftstudio' ),
			)
		);

		$items = array(
			'acfcs-bar-dashboard' => array( 'acf-craftstudio', __( 'Dashboard', 'acf-craftstudio' ) ),
			'acfcs-bar-enqueue'   => array( 'acfcs-enqueue', __( 'Smart Enqueue', 'acf-craftstudio' ) ),
			'acfcs-bar-generator' => array( 'acfcs-generator', __( 'ACF Generator', 'acf-craftstudio' ) ),
			'acfcs-bar-auditor'   => array( 'acfcs-auditor', __( 'Auditor', 'acf-craftstudio' ) ),
			'acfcs-bar-settings'  => array( 'acfcs-settings', __( 'Settings', 'acf-craftstudio' ) ),
		);
		foreach ( $items as $id => $it ) {
			$bar->add_node(
				array(
					'id'     => $id,
					'parent' => 'acfcs',
					'title'  => $it[1],
					'href'   => admin_url( 'admin.php?page=' . $it[0] ),
				)
			);
		}

		$settings = $this->get_settings();
		if ( ! empty( $settings['enable_dev_bar'] ) ) {
			$bar->add_node(
				array(
					'id'     => 'acfcs-bar-devbar',
					'parent' => 'acfcs',
					'title'  => sprintf(
						/* translators: %s: dev bar position */
						__( 'Dev bar (%s)', 'acf-craftstudio' ),
						(string) $settings['dev_bar_position']
					),
					'href'   => home_url( '/' ),
				)
			);
		}
	}

	/**
	 * Activation routine.
	 *
	 * @return void
	 */
	public static function activate() {
		$existing = get_option( ACFCS_OPTION, null );

		if ( null === $existing ) {
			add_option( ACFCS_OPTION, self::default_settings() );
		}

		$theme_dir = get_stylesheet_directory();
		$json_dir  = trailingslashit( $theme_dir ) . 'acf-json';

		if ( is_dir( $theme_dir ) && is_writable( $theme_dir ) && ! is_dir( $json_dir ) ) {
			wp_mkdir_p( $json_dir );
		}
	}

	/**
	 * Deactivation routine.
	 *
	 * @return void
	 */
	public static function deactivate() {
		// Nothing destructive: generated theme files belong to the user.
	}
}
