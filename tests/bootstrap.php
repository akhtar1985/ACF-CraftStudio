<?php
/**
 * PHPUnit bootstrap for ACF CraftStudio.
 *
 * Loads the Local WordPress install (same approach as docs/TESTING.md) so all
 * WP functions are available. The plugin is expected to be active on the site;
 * run scripts/sync-to-wp.ps1 first so tests exercise the deployed copy.
 *
 * PHP must be invoked with mbstring + mysqli enabled, e.g.:
 *   php -d extension_dir=<php>/ext -d extension=mysqli -d extension=mbstring \
 *       tools/phpunit.phar -c tests/phpunit.xml
 */

define( 'WP_USE_THEMES', false );

require 'E:/sitepath/app/public/wp-load.php';

if ( ! class_exists( 'ACFCS_Plugin' ) ) {
	require_once 'E:/sitepath/app/public/wp-content/plugins/acf-craftstudio/acf-craftstudio.php';
}
