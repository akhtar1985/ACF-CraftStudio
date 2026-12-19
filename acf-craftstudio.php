<?php
/**
 * Plugin Name:       ACF CraftStudio
 * Plugin URI:        https://github.com/akhtar1985/ACF-CraftStudio
 * Description:       A developer toolkit for Advanced Custom Fields: theme scaffolding, conditional asset loading, ACF PHP/block generation, and a live code and query auditor.
 * Version:           1.6.4
 * Requires at least: 5.9
 * Requires PHP:      7.4
 * Author:            Akhtar Ali
 * Author URI:        https://profiles.wordpress.org/akhtarali/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       acf-craftstudio
 * Domain Path:       /languages
 *
 * @package ACF_CraftStudio
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'ACFCS_VERSION', '1.6.4' );
define( 'ACFCS_FILE', __FILE__ );
define( 'ACFCS_PATH', plugin_dir_path( __FILE__ ) );
define( 'ACFCS_URL', plugin_dir_url( __FILE__ ) );
define( 'ACFCS_OPTION', 'acfcs_settings' );

if ( version_compare( PHP_VERSION, '7.4', '<' ) ) {
	add_action(
		'admin_notices',
		static function () {
			printf(
				'<div class="notice notice-error"><p>%s</p></div>',
				esc_html__( 'ACF CraftStudio requires PHP 7.4 or newer. Please upgrade PHP to activate its tools.', 'acf-craftstudio' )
			);
		}
	);

	return;
}

require_once ACFCS_PATH . 'includes/class-plugin.php';

register_activation_hook( __FILE__, array( 'ACFCS_Plugin', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'ACFCS_Plugin', 'deactivate' ) );

ACFCS_Plugin::instance();
