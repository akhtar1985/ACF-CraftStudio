<?php
/**
 * Uninstall routine.
 *
 * Removes plugin options, cached scans and per-user dev bar state. Generated
 * theme files are intentionally left untouched: they are user-owned theme
 * assets.
 *
 * @package ACF_CraftStudio
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

// Direct $wpdb cleanup is required: uninstall must remove options/transients
// even when the object cache is unavailable, so caching does not apply.
// phpcs:ignoreFile WordPress.DB.DirectDatabaseQuery

/**
 * Remove CraftStudio data for the current site.
 *
 * @return void
 */
function acfcs_uninstall_site() {
	global $wpdb;

	// Capture before the option is deleted: opt-in cleanup of generated theme files.
	$settings = get_option( 'acfcs_settings', array() );
	$remove_generated = is_array( $settings ) && ! empty( $settings['remove_generated_on_uninstall'] );

	delete_option( 'acfcs_settings' );
	delete_option( 'acfcs_audit_baseline' );
	delete_option( 'acfcs_audit_history' );
	wp_clear_scheduled_hook( 'acfcs_weekly_audit' );

	if ( $remove_generated ) {
		acfcs_uninstall_generated_files();
	}

	foreach ( array( 'acfcs_frontend_scan', 'acfcs_rest_ns', 'acfcs_health_v1' ) as $transient ) {
		delete_transient( $transient );
	}

	// Frontend weight scans are cached per target URL as acfcs_frontend_scan_<md5>;
	// remove every variant (and its timeout row) in case the object cache is external.
	$wpdb->query(
		$wpdb->prepare(
			"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
			$wpdb->esc_like( '_transient_acfcs_frontend_scan' ) . '%',
			$wpdb->esc_like( '_transient_timeout_acfcs_frontend_scan' ) . '%'
		)
	);

	// Remove every per-user dev bar transient, including stale user IDs.
	$wpdb->query(
		$wpdb->prepare(
			"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
			$wpdb->esc_like( '_transient_acfcs_fb_' ) . '%',
			$wpdb->esc_like( '_transient_timeout_acfcs_fb_' ) . '%'
		)
	);

	$user_ids = get_users(
		array(
			'fields' => 'ID',
			'number' => -1,
		)
	);

	foreach ( $user_ids as $user_id ) {
		// Flush the object cache for current users; the SQL above also catches stale IDs.
		delete_transient( 'acfcs_fb_' . (int) $user_id );
		delete_user_meta( $user_id, 'acfcs_dev_bar_open' );
		delete_user_meta( $user_id, 'acfcs_dev_bar_tab' );
		delete_user_meta( $user_id, 'acfcs_import_preview_' . (int) $user_id );
	}
}

/**
 * Delete files CraftStudio generated into the active theme — only when the
 * owner opted in via Settings. Uses the scaffolder's allowlist so core theme
 * files (functions.php, style.css, templates) and acf-json/ sync data are
 * never touched.
 *
 * @return void
 */
function acfcs_uninstall_generated_files() {
	$scaffolder_file = plugin_dir_path( __FILE__ ) . 'includes/class-scaffolder.php';

	if ( ! file_exists( $scaffolder_file ) ) {
		return;
	}

	require_once $scaffolder_file;

	if ( ! class_exists( 'ACFCS_Scaffolder' ) ) {
		return;
	}

	$scaffolder = new ACFCS_Scaffolder();
	$base       = wp_normalize_path( get_stylesheet_directory() );
	$keep       = array( 'style.css', 'functions.php', 'index.php', 'header.php', 'footer.php', 'front-page.php', 'page.php', 'single.php', 'archive.php', '404.php', 'comments.php', 'searchform.php', 'sidebar.php', 'theme.json' );

	foreach ( (array) $scaffolder->generated_files() as $file ) {
		$rel = isset( $file['path'] ) ? str_replace( '\\', '/', (string) $file['path'] ) : '';

		if ( '' === $rel || 0 === strpos( $rel, 'acf-json/' ) || in_array( $rel, $keep, true ) ) {
			continue;
		}

		$abs = wp_normalize_path( $base . '/' . $rel );

		// Path safety: only delete files that resolve inside the theme directory.
		if ( 0 !== strpos( $abs, $base . '/' ) || ! is_file( $abs ) ) {
			continue;
		}

		wp_delete_file( $abs );
	}
}

acfcs_uninstall_site();

if ( is_multisite() ) {
	$site_ids = get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	);

	foreach ( $site_ids as $site_id ) {
		switch_to_blog( (int) $site_id );
		acfcs_uninstall_site();
		restore_current_blog();
	}
}
