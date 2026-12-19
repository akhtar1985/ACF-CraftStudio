<?php
/**
 * Dev-only smoke test: render every admin view and report PHP errors.
 * Not part of the release zip (tools/ is excluded by build-zip.php).
 *
 * Usage: php -d extension=mysqli -d mysqli.default_port=10008 tools/smoke-views.php
 */

define( 'WP_USE_THEMES', false );
require 'E:/sitepath/app/public/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/admin.php';
require_once ABSPATH . 'wp-admin/includes/plugin.php';

$errors = array();
set_error_handler(
	function ( $no, $str, $file, $line ) use ( &$errors ) {
		$errors[] = $str . ' @' . basename( $file ) . ':' . $line;
		return true;
	}
);

wp_set_current_user( 1 );
$p = ACFCS_Plugin::instance();

$fail = 0;

// 1. Plain render of every view (partials header/sidenav included automatically).
$views = array( 'dashboard', 'assets-enqueue', 'acf-generator', 'code-auditor', 'info', 'settings' );
foreach ( $views as $v ) {
	$errors = array();
	ob_start();
	try {
		$p->render_view( $v );
		$exc = '';
	} catch ( Throwable $e ) {
		$exc = get_class( $e ) . ': ' . $e->getMessage();
	}
	$out = ob_get_clean();
	$ok  = ( '' === $exc && 0 === count( $errors ) && strlen( $out ) > 200 );
	if ( ! $ok ) {
		$fail++;
	}
	printf(
		"%-18s %s bytes=%-7d err=%d %s%s\n",
		$v,
		$ok ? 'PASS' : 'FAIL',
		strlen( $out ),
		count( $errors ),
		$exc,
		$errors ? ' | ' . implode( ' | ', array_slice( $errors, 0, 3 ) ) : ''
	);
}

// 2. GET-flag branches changed in this pass (settings notices, network count, menu state).
$cases = array(
	'settings import ok'   => array( 'acfcs_import' => 'ok' ),
	'settings import fail' => array( 'acfcs_import' => 'bad' ),
	'settings reset ok'    => array( 'acfcs_reset' => 'ok' ),
	'settings reset fail'  => array( 'acfcs_reset' => 'no' ),
	'page param'           => array( 'page' => 'acfcs-enqueue' ),
);
foreach ( $cases as $label => $get ) {
	$errors     = array();
	$old_get    = $_GET;
	$_GET       = $get + $old_get;
	ob_start();
	try {
		$p->render_view( 'settings' );
		$exc = '';
	} catch ( Throwable $e ) {
		$exc = get_class( $e ) . ': ' . $e->getMessage();
	}
	$out       = ob_get_clean();
	$_GET      = $old_get;
	$ok        = ( '' === $exc && 0 === count( $errors ) );
	if ( ! $ok ) {
		$fail++;
	}
	printf(
		"%-22s %s err=%d %s%s\n",
		$label,
		$ok ? 'PASS' : 'FAIL',
		count( $errors ),
		$exc,
		$errors ? ' | ' . implode( ' | ', array_slice( $errors, 0, 3 ) ) : ''
	);
}

// 3. acf-generator with repopulated html input (exercises $acfcs_html_input path).
$errors        = array();
$old_post      = $_POST;
$_POST         = array(
	'acfcs_action' => 'map_html',
	'html'         => '<section class="x"><h2>Hi</h2><img src="a.jpg"></section>',
	'image_return' => 'array',
) + $old_post;
// Bypass nonce check by simulating the referer fields check_admin_referer needs.
$_REQUEST['_wpnonce'] = wp_create_nonce( 'acfcs_generator' );
$_POST['_wpnonce']    = $_REQUEST['_wpnonce'];
ob_start();
try {
	$p->render_view( 'acf-generator' );
	$exc = '';
} catch ( Throwable $e ) {
	$exc = get_class( $e ) . ': ' . $e->getMessage();
}
$out   = ob_get_clean();
$_POST = $old_post;
$ok    = ( '' === $exc && 0 === count( $errors ) && false !== strpos( $out, 'acfcs-map-output' ) );
if ( ! $ok ) {
	$fail++;
}
printf( "%-22s %s err=%d %s%s\n", 'generator map_html', $ok ? 'PASS' : 'FAIL', count( $errors ), $exc, $errors ? ' | ' . implode( ' | ', array_slice( $errors, 0, 3 ) ) : '' );

// 4. Network settings view (single site -> manage_network_options fails -> wp_die expected).
$errors = array();
ob_start();
try {
	$p->render_network_settings();
	$exc = '';
} catch ( Throwable $e ) {
	$exc = get_class( $e ) . ': ' . $e->getMessage();
}
$out = ob_get_clean();
printf( "%-22s info: %s\n", 'network-settings', '' !== $exc ? 'wp_die (expected on single site): ' . $exc : 'rendered ' . strlen( $out ) . ' bytes' );

echo $fail ? "SMOKE FAIL ($fail)\n" : "SMOKE PASS\n";
exit( $fail ? 1 : 0 );
