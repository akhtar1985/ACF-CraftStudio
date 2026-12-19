<?php
/**
 * Starter/child theme and ACF block scaffolding.
 *
 * @package ACF_CraftStudio
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Writes theme scaffolding files safely.
 */
class ACFCS_Scaffolder {

	/**
	 * Theme author used in generated headers.
	 */
	const AUTHOR = 'Akhtar Ali';

	/**
	 * Active stylesheet directory.
	 *
	 * @return string
	 */
	public function active_theme_dir() {
		return wp_normalize_path( get_stylesheet_directory() );
	}

	/**
	 * Themes root.
	 *
	 * @return string
	 */
	public function theme_root() {
		return trailingslashit( wp_normalize_path( get_theme_root() ) );
	}

	/**
	 * Sanitize a theme/block slug and reject invalid input.
	 *
	 * @param string $slug Raw slug.
	 * @return string|WP_Error
	 */
	public function normalize_slug( $slug ) {
		$slug = sanitize_title( (string) $slug );
		$slug = preg_replace( '/[^a-z0-9\-]/', '', $slug );

		if ( '' === $slug || strlen( $slug ) > 40 ) {
			return new WP_Error( 'acfcs_bad_slug', __( 'Use a slug of 1–40 lowercase letters, numbers, or hyphens.', 'acf-craftstudio' ) );
		}

		return $slug;
	}

	/**
	 * Write a file through WP_Filesystem.
	 *
	 * @param string $path     Absolute path.
	 * @param string $contents File contents.
	 * @param bool   $force    Overwrite existing files.
	 * @return array|WP_Error
	 */
	public function put_file( $path, $contents, $force = false ) {
		$path = wp_normalize_path( $path );
		$dir  = dirname( $path );

		require_once ABSPATH . 'wp-admin/includes/file.php';

		global $wp_filesystem;

		if ( ! WP_Filesystem() ) {
			return new WP_Error( 'acfcs_fs', __( 'WordPress could not initialize the filesystem. Check directory permissions.', 'acf-craftstudio' ) );
		}

		if ( ! $wp_filesystem->is_dir( $dir ) ) {
			// WP_Filesystem::mkdir() is single-level; create parents recursively first.
			if ( ! is_dir( $dir ) ) {
				wp_mkdir_p( $dir );
			}

			if ( ! $wp_filesystem->is_dir( $dir ) && ! $wp_filesystem->mkdir( $dir, FS_CHMOD_DIR ) ) {
				return new WP_Error( 'acfcs_mkdir', sprintf( /* translators: %s: directory path */ __( 'Could not create directory: %s', 'acf-craftstudio' ), $dir ) );
			}
		}

		if ( ! $force && $wp_filesystem->exists( $path ) ) {
			return array(
				'status' => 'skipped',
				'path'   => $path,
			);
		}

		$written = $wp_filesystem->put_contents( $path, $contents, FS_CHMOD_FILE );

		if ( ! $written ) {
			return new WP_Error( 'acfcs_write', sprintf( /* translators: %s: file path */ __( 'Could not write file: %s', 'acf-craftstudio' ), $path ) );
		}

		return array(
			'status' => $force ? 'updated' : 'created',
			'path'   => $path,
		);
	}

	/**
	 * Delete a single file through WP_Filesystem.
	 *
	 * @param string $path Absolute path.
	 * @return true|WP_Error
	 */
	public function delete_file( $path ) {
		$path = wp_normalize_path( $path );

		require_once ABSPATH . 'wp-admin/includes/file.php';

		global $wp_filesystem;

		if ( ! WP_Filesystem() ) {
			return new WP_Error( 'acfcs_fs', __( 'WordPress could not initialize the filesystem. Check directory permissions.', 'acf-craftstudio' ) );
		}

		if ( ! $wp_filesystem->exists( $path ) ) {
			return new WP_Error( 'acfcs_missing_file', __( 'The target file does not exist.', 'acf-craftstudio' ) );
		}

		if ( ! $wp_filesystem->delete( $path, false, 'f' ) ) {
			return new WP_Error( 'acfcs_delete', sprintf( /* translators: %s: file path */ __( 'Could not delete file: %s', 'acf-craftstudio' ), $path ) );
		}

		return true;
	}

	/**
	 * Convert a user-supplied relative theme path to an absolute path.
	 *
	 * @param string $relative Relative path.
	 * @return string Empty string when unsafe.
	 */
	/**
	 * List files CraftStudio generated into the active theme (known paths +
	 * "ACF CraftStudio" header markers). Best-effort, capped scan.
	 *
	 * @return array[] Each: path (theme-relative), type, size, modified.
	 */
	public function generated_files() {
		$base = get_stylesheet_directory();
		$out  = array();
		if ( ! is_dir( $base ) ) {
			return $out;
		}
		$seen = array();
		$add  = function( $rel, $type ) use ( &$out, &$seen, $base ) {
			$rel = str_replace( '\\', '/', $rel );
			if ( isset( $seen[ $rel ] ) ) {
				return;
			}
			$seen[ $rel ] = true;
			$path         = $base . '/' . $rel;
			$out[]        = array(
				'path'     => $rel,
				'type'     => $type,
				'size'     => is_file( $path ) ? (int) filesize( $path ) : 0,
				'modified' => is_file( $path ) ? (int) filemtime( $path ) : 0,
			);
		};
		foreach ( array(
			'inc/acfcs-asset-rules.php'          => 'Asset rules',
			'inc/acfcs-options-page.php'         => 'PRO options page',
			'template-parts/acfcs-front-form.php' => 'PRO front-end form',
		) as $rel => $type ) {
			if ( is_file( $base . '/' . $rel ) ) {
				$add( $rel, $type );
			}
		}
		$json_dir = str_replace( '\\', '/', $base ) . '/acf-json';
		if ( is_dir( $json_dir ) ) {
			foreach ( (array) glob( $json_dir . '/*.json' ) as $jf ) {
				$add( 'acf-json/' . basename( $jf ), 'ACF JSON sync' );
			}
		}
		$checked = 0;
		try {
			$it = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $base, FilesystemIterator::SKIP_DOTS ), RecursiveIteratorIterator::SELF_FIRST );
			foreach ( $it as $file ) {
				if ( $checked >= 600 ) {
					break;
				}
				$path = $file->getPathname();
				$norm = str_replace( '\\', '/', $path );
				if ( false !== strpos( $norm, '/node_modules/' ) || false !== strpos( $norm, '/vendor/' ) || false !== strpos( $norm, '/.git/' ) ) {
					continue;
				}
				if ( ! $file->isFile() ) {
					continue;
				}
				$ext = strtolower( pathinfo( $path, PATHINFO_EXTENSION ) );
				if ( ! in_array( $ext, array( 'php', 'css', 'js', 'json' ), true ) ) {
					continue;
				}
				$checked++;
				$rel = str_replace( '\\', '/', substr( $path, strlen( $base ) + 1 ) );
				if ( 0 === strpos( $rel, 'acf-json/' ) ) {
					continue;
				}
				if ( preg_match( '#^blocks/([^/]+)/block\.json$#', $rel, $m ) ) {
					$add( $rel, 'ACF block (' . $m[1] . ')' );
					continue;
				}
				if ( 0 === strpos( $rel, 'template-parts/flexible/' ) ) {
					$add( $rel, 'Flexible partial' );
					continue;
				}
				if ( 0 === strpos( $rel, 'template-parts/blocks/' ) ) {
					$add( $rel, 'Classic block part' );
					continue;
				}
				$head = @file_get_contents( $path, false, null, 0, 2048 ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- marker scan.
				$core_theme_files = array( 'style.css', 'functions.php', 'index.php', 'header.php', 'footer.php', 'front-page.php', 'page.php', 'single.php', 'archive.php', '404.php', 'comments.php', 'searchform.php', 'sidebar.php', 'theme.json' );
				if ( in_array( $rel, $core_theme_files, true ) ) {
					continue;
				}
				if ( is_string( $head ) && false !== strpos( $head, 'ACF CraftStudio' ) ) {
					$add( $rel, 'Generated file' );
				}
			}
		} catch ( Throwable $e ) { /* best effort listing */ }
		usort( $out, function( $a, $b ) { return strnatcmp( $a['path'], $b['path'] ); } );
		return $out;
	}

	/**
	 * Find CraftStudio block registration blocks in the active functions.php.
	 *
	 * @return array[] Each: name, line.
	 */
	public function block_registrations() {
		$file = get_stylesheet_directory() . '/functions.php';

		if ( ! is_file( $file ) ) {
			return array();
		}

		$content = (string) @file_get_contents( $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Marker scan.

		if ( '' === $content || ! preg_match_all( '#// ACFCS-BLOCK-REG:([^:\r\n]+):START#', $content, $matches, PREG_OFFSET_CAPTURE ) ) {
			return array();
		}

		$out = array();

		foreach ( $matches[1] as $index => $match ) {
			$name        = $match[0];
			$offset      = (int) $matches[0][ $index ][1];
			$end_marker  = '// ACFCS-BLOCK-REG:' . $name . ':END';

			if ( false === strpos( $content, $end_marker, $offset ) ) {
				continue;
			}

			$out[] = array(
				'name' => $name,
				'line' => substr_count( substr( $content, 0, $offset ), "\n" ) + 1,
			);
		}

		return $out;
	}

	/**
	 * Remove one marker-delimited block registration from functions.php.
	 *
	 * @param string $name Block name, e.g. acfcs/hero-banner.
	 * @return true|WP_Error
	 */
	public function remove_block_registration( $name ) {
		$name = trim( (string) $name );

		if ( '' === $name || false !== strpos( $name, "\n" ) || false !== strpos( $name, "\r" ) ) {
			return new WP_Error( 'acfcs_reg_bad_name', __( 'Invalid block registration name.', 'acf-craftstudio' ) );
		}

		$file = get_stylesheet_directory() . '/functions.php';

		if ( ! is_file( $file ) ) {
			return new WP_Error( 'acfcs_reg_no_functions', __( 'functions.php was not found in the active theme.', 'acf-craftstudio' ) );
		}

		$content = (string) @file_get_contents( $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Registration removal.
		$start_marker = '// ACFCS-BLOCK-REG:' . $name . ':START';
		$end_marker   = '// ACFCS-BLOCK-REG:' . $name . ':END';
		$start        = strpos( $content, $start_marker );

		if ( false === $start ) {
			return new WP_Error( 'acfcs_reg_not_found', __( 'That block registration was not found in functions.php.', 'acf-craftstudio' ) );
		}

		$end = strpos( $content, $end_marker, $start );

		if ( false === $end ) {
			return new WP_Error( 'acfcs_reg_incomplete', __( 'The registration start marker has no matching end marker.', 'acf-craftstudio' ) );
		}

		$end += strlen( $end_marker );

		// Consume the surrounding newline so removal does not leave a blank gap.
		if ( $start > 0 && "\n" === $content[ $start - 1 ] ) {
			$start--;
			if ( $start > 0 && "\r" === $content[ $start - 1 ] ) {
				$start--;
			}
		}

		if ( isset( $content[ $end ] ) && "\r" === $content[ $end ] ) {
			$end++;
		}

		if ( isset( $content[ $end ] ) && "\n" === $content[ $end ] ) {
			$end++;
		}

		$updated = substr( $content, 0, $start ) . substr( $content, $end );

		if ( false === @file_put_contents( $file, $updated ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- Existing append flow uses direct writes.
			return new WP_Error( 'acfcs_reg_write_failed', __( 'Could not update functions.php (not writable?).', 'acf-craftstudio' ) );
		}

		return true;
	}

	public function safe_theme_path( $relative ) {
		$relative = str_replace( '\\', '/', (string) $relative );
		$relative = ltrim( $relative, '/' );

		if ( '' === $relative || false !== strpos( $relative, '..' ) ) {
			return '';
		}

		$relative = preg_replace( '/[^A-Za-z0-9_\-\.\/]/', '', $relative );

		if ( '' === $relative || false === strpos( $relative, '.' ) ) {
			$relative .= '.php';
		}

		return trailingslashit( $this->active_theme_dir() ) . $relative;
	}

	/**
	 * Build a theme relative path for display.
	 *
	 * @param string $absolute Absolute path.
	 * @return string
	 */
	public function relative_theme_path( $absolute ) {
		$absolute = wp_normalize_path( $absolute );
		$root     = trailingslashit( wp_normalize_path( get_theme_root() ) );

		if ( 0 === strpos( $absolute, $root ) ) {
			return substr( $absolute, strlen( $root ) );
		}

		return $absolute;
	}

	/**
	 * Create a starter or child theme.
	 *
	 * @param array $args name, slug, type, parent, description.
	 * @return array|WP_Error
	 */
	public function create_theme( $args ) {
		$args = wp_parse_args(
			$args,
			array(
				'name'        => '',
				'slug'        => '',
				'type'        => 'starter',
				'parent'      => '',
				'description' => '',
				'author'      => '',
				'author_uri'  => '',
				'theme_uri'   => '',
			)
		);

		$name = $this->clean_text( $args['name'] );
		$slug = $this->normalize_slug( $args['slug'] );

		if ( is_wp_error( $slug ) ) {
			return $slug;
		}

		if ( '' === $name ) {
			return new WP_Error( 'acfcs_name', __( 'Theme name is required.', 'acf-craftstudio' ) );
		}

		$type         = 'child' === $args['type'] ? 'child' : 'starter';
		$target       = trailingslashit( $this->theme_root() ) . $slug;
		$target       = wp_normalize_path( $target );
		$description  = $this->clean_text( $args['description'] );
		$theme_root_w = wp_is_writable( $this->theme_root() );

		if ( ! $theme_root_w ) {
			return new WP_Error( 'acfcs_perm', __( 'The themes directory is not writable by PHP.', 'acf-craftstudio' ) );
		}

		$parent      = '';
		$parent_name = '';

		if ( 'child' === $type ) {
			$parent = $this->normalize_slug( $args['parent'] );

			if ( is_wp_error( $parent ) ) {
				return new WP_Error( 'acfcs_parent', __( 'Choose a valid parent theme.', 'acf-craftstudio' ) );
			}

			$parent_theme = wp_get_theme( $parent );

			if ( ! $parent_theme->exists() ) {
				return new WP_Error( 'acfcs_parent_missing', __( 'The selected parent theme does not exist.', 'acf-craftstudio' ) );
			}

			$parent_name = $parent_theme->get( 'Name' );
		}

		if ( ! is_dir( $target ) && ! wp_mkdir_p( $target ) ) {
			return new WP_Error( 'acfcs_mkdir', __( 'Could not create the theme directory.', 'acf-craftstudio' ) );
		}

		$force  = ! empty( $args['force'] );
		$author = $this->clean_text( $args['author'] ?? '' );
		$theme_uri  = esc_url_raw( (string) ( $args['theme_uri'] ?? '' ) );
		$author_uri = esc_url_raw( (string) ( $args['author_uri'] ?? '' ) );

		if ( '' === $author ) {
			$author = 'ACF Craft Studio';
			if ( '' === $author_uri ) {
				$author_uri = 'mailto:web.aliakhtar@gmail.com';
			}
		}

		$files  = 'child' === $type
			? $this->child_theme_files( $name, $slug, $description, $parent, $parent_name, $author, $author_uri, $theme_uri )
			: $this->starter_theme_files( $name, $slug, $description, $author, $author_uri, $theme_uri );

		$results = array();

		foreach ( $files as $relative => $contents ) {
			$result = $this->put_file( trailingslashit( $target ) . $relative, $contents, $force );

			if ( is_wp_error( $result ) ) {
				return $result;
			}

			$results[] = array(
				'file'   => $relative,
				'status' => $result['status'],
			);
		}

		return array(
			'type'      => $type,
			'name'      => $name,
			'slug'      => $slug,
			'dir'       => $target,
			'files'     => $results,
			'activate'  => admin_url( 'themes.php?activated=true' ),
			'preview'   => admin_url( 'themes.php' ),
			'parent'    => $parent,
		);
	}

	/**
	 * Starter theme file map.
	 *
	 * @param string $name        Theme name.
	 * @param string $slug        Theme slug.
	 * @param string $description Description.
	 * @return array
	 */
	private function starter_theme_files( $name, $slug, $description, $author = '', $author_uri = '', $theme_uri = '' ) {
		$header = $this->style_header( $name, $slug, $description, '', $author, $author_uri, $theme_uri );

		$files = array(
			'style.css'                       => $header,
			'functions.php'                   => $this->tpl_functions( $name, $slug ),
			'index.php'                       => $this->tpl_index( $slug ),
			'header.php'                      => $this->tpl_header( $name, $slug ),
			'footer.php'                      => $this->tpl_footer( $slug ),
			'front-page.php'                  => $this->tpl_front_page( $slug ),
			'page.php'                        => $this->tpl_page( $slug ),
			'single.php'                      => $this->tpl_single( $slug ),
			'archive.php'                     => $this->tpl_archive( $slug ),
			'404.php'                         => $this->tpl_404( $slug ),
			'comments.php'                    => $this->tpl_comments( $slug ),
			'searchform.php'                  => $this->tpl_searchform( $slug ),
			'sidebar.php'                     => $this->tpl_sidebar( $slug ),
			'theme.json'                      => $this->tpl_theme_json(),
			'languages/index.php'             => "<?php\n// Silence is golden.\n",
			'template-parts/content.php'      => $this->tpl_content(),
			'template-parts/content-none.php' => $this->tpl_content_none( $slug ),
			'inc/theme-setup.php'             => $this->tpl_theme_setup( $slug ),
			'inc/enqueue.php'                 => $this->tpl_enqueue( $slug ),
			'assets/css/main.css'             => $this->tpl_main_css(),
			'assets/js/main.js'               => $this->tpl_main_js(),
		);

		return $files;
	}

	/**
	 * Child theme file map.
	 *
	 * @param string $name        Child name.
	 * @param string $slug        Child slug.
	 * @param string $description Description.
	 * @param string $parent      Parent slug.
	 * @param string $parent_name Parent name.
	 * @return array
	 */
	private function child_theme_files( $name, $slug, $description, $parent, $parent_name, $author = '', $author_uri = '', $theme_uri = '' ) {
		$style = $this->style_header( $name, $slug, $description, $parent, $author, $author_uri, $theme_uri );
		$fn    = $this->php_slug( $slug );

		$functions = ('<?php
/**
 * ' . $name . ' functions.
 *
 * @package ' . $slug . '
 */

defined( \'ABSPATH\' ) || exit;

/**
 * Enqueue the child stylesheet.
 *
 * Parent themes normally enqueue their own style.css. Only add the parent
 * stylesheet as a fallback when no queued style already points at it, so a
 * modern parent theme is not loaded twice.
 *
 * @return void
 */
function ' . $fn . '_enqueue_styles() {
	$parent_loaded = false;

	if ( function_exists( \'wp_styles\' ) ) {
		foreach ( (array) wp_styles()->queue as $handle ) {
			$registered = wp_styles()->registered[ $handle ] ?? null;

			if ( $registered && ! empty( $registered->src ) && false !== strpos( $registered->src, get_template_directory_uri() . \'/style.css\' ) ) {
				$parent_loaded = true;
				break;
			}
		}
	}

	if ( ! $parent_loaded ) {
		wp_enqueue_style(
			\'' . $parent . '-style\',
			get_template_directory_uri() . \'/style.css\',
			array(),
			wp_get_theme( \'' . $parent . '\' )->get( \'Version\' )
		);
	}

	wp_enqueue_style(
		\'' . $slug . '-style\',
		get_stylesheet_uri(),
		array(),
		wp_get_theme()->get( \'Version\' )
	);
}
add_action( \'wp_enqueue_scripts\', \'' . $fn . '_enqueue_styles\', 20 );');

		return array(
			'style.css'     => $style,
			'functions.php' => $functions,
		);
	}

	/**
	 * Build a style.css header.
	 *
	 * @param string $name        Theme name.
	 * @param string $slug        Theme slug.
	 * @param string $description Description.
	 * @param string $parent      Parent slug or empty.
	 * @return string
	 */
	private function style_header( $name, $slug, $description, $parent, $author = '', $author_uri = '', $theme_uri = '' ) {
		$description = '' !== $description ? $description : 'A custom WordPress theme generated with ACF CraftStudio.';
		$author      = '' !== $author ? $author : 'ACF Craft Studio';
		$template    = '' !== $parent ? "\nTemplate: {$parent}" : '';
		$theme_uri_line  = '' !== $theme_uri ? "\nTheme URI: {$theme_uri}" : '';
		$author_uri_line = '' !== $author_uri ? "\nAuthor URI: {$author_uri}" : '';

		return ('/*
Theme Name: ' . $name . $theme_uri_line . '
Author: ' . $author . $author_uri_line . '
Description: ' . $description . '
Version: 1.0.0
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
License: GNU General Public License v2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html
Text Domain: ' . $slug . $template . '
Tags: custom, block-styles, wide-blocks
*/

/* Theme styles live in assets/css/main.css. */');
	}

	/**
	 * Theme functions.php template.
	 *
	 * @param string $name Theme name.
	 * @param string $slug Theme slug.
	 * @return string
	 */
	private function tpl_functions( $name, $slug ) {
		$const = strtoupper( $this->php_slug( $slug ) ) . '_VERSION';

		return ('<?php
/**
 * ' . $name . ' functions.
 *
 * @package ' . $slug . '
 */

defined( \'ABSPATH\' ) || exit;

define( \'' . $const . '\', \'1.0.0\' );

require_once get_stylesheet_directory() . \'/inc/theme-setup.php\';
require_once get_stylesheet_directory() . \'/inc/enqueue.php\';');
	}

	/**
	 * index.php template.
	 *
	 * @param string $slug Theme slug.
	 * @return string
	 */
	private function tpl_index( $slug ) {
		return ('<?php
/**
 * Main fallback template.
 *
 * @package ' . $slug . '
 */

get_header();
?>
<div class="site-container">
	<?php if ( have_posts() ) : ?>
		<?php while ( have_posts() ) : ?>
			<?php the_post(); ?>
			<?php get_template_part( \'template-parts/content\' ); ?>
		<?php endwhile; ?>
		<?php the_posts_pagination(); ?>
	<?php else : ?>
		<?php get_template_part( \'template-parts/content\', \'none\' ); ?>
	<?php endif; ?>
</div>
<?php
get_footer();');
	}

	/**
	 * header.php template.
	 *
	 * @param string $name Theme name.
	 * @param string $slug Theme slug.
	 * @return string
	 */
	private function tpl_header( $name, $slug ) {
		return ('<?php
/**
 * Header template for ' . $name . '.
 *
 * @package ' . $slug . '
 */
?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( \'charset\' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip-link screen-reader-text" href="#primary"><?php esc_html_e( \'Skip to content\', \'' . $slug . '\' ); ?></a>

<header id="masthead" class="site-header">
	<div class="site-container site-header__inner">
		<div class="site-branding">
			<?php if ( has_custom_logo() ) : ?>
				<?php the_custom_logo(); ?>
			<?php else : ?>
				<a class="site-title" href="<?php echo esc_url( home_url( \'/\' ) ); ?>" rel="home"><?php bloginfo( \'name\' ); ?></a>
			<?php endif; ?>
		</div>

		<?php if ( has_nav_menu( \'primary\' ) ) : ?>
			<nav class="site-navigation" aria-label="<?php esc_attr_e( \'Primary menu\', \'' . $slug . '\' ); ?>">
				<?php
				wp_nav_menu(
					array(
						\'theme_location\' => \'primary\',
						\'menu_class\'     => \'menu\',
						\'container\'      => false,
						\'depth\'          => 2,
					)
				);
				?>
			</nav>
		<?php endif; ?>
	</div>
</header>

<main id="primary" class="site-main">');
	}

	/**
	 * footer.php template.
	 *
	 * @param string $slug Theme slug.
	 * @return string
	 */
	private function tpl_footer( $slug ) {
		return ('<?php
/**
 * Footer template.
 *
 * @package ' . $slug . '
 */
?>
</main>

<footer id="colophon" class="site-footer">
	<div class="site-container">
		<?php if ( has_nav_menu( \'footer\' ) ) : ?>
			<nav class="footer-navigation" aria-label="<?php esc_attr_e( \'Footer menu\', \'' . $slug . '\' ); ?>">
				<?php
				wp_nav_menu(
					array(
						\'theme_location\' => \'footer\',
						\'menu_class\'     => \'menu\',
						\'container\'      => false,
						\'depth\'          => 1,
					)
				);
				?>
			</nav>
		<?php endif; ?>
		<p>&copy; <?php echo esc_html( gmdate( \'Y\' ) ); ?> <?php bloginfo( \'name\' ); ?>. <?php esc_html_e( \'All rights reserved.\', \'' . $slug . '\' ); ?></p>
	</div>
</footer>

<?php wp_footer(); ?>
</body>
</html>');
	}

	/**
	 * comments.php template.
	 *
	 * @param string $slug Theme slug.
	 * @return string
	 */
	private function tpl_comments( $slug ) {
		return ('<?php
/**
 * Comments template.
 *
 * @package ' . $slug . '
 */

if ( post_password_required() ) {
	return;
}
?>
<section id="comments" class="comments-area">
	<?php if ( have_comments() ) : ?>
		<h2 class="comments-title">
			<?php
			printf(
				esc_html( _n( \'%s Comment\', \'%s Comments\', get_comments_number(), \'' . $slug . '\' ) ),
				esc_html( number_format_i18n( get_comments_number() ) )
			);
			?>
		</h2>
		<ol class="comment-list">
			<?php wp_list_comments( array( \'style\' => \'ol\', \'short_ping\' => true ) ); ?>
		</ol>
		<?php the_comments_navigation(); ?>
	<?php endif; ?>

	<?php if ( ! comments_open() && get_comments_number() && post_type_supports( get_post_type(), \'comments\' ) ) : ?>
		<p class="no-comments"><?php esc_html_e( \'Comments are closed.\', \'' . $slug . '\' ); ?></p>
	<?php endif; ?>

	<?php comment_form(); ?>
</section>');
	}

	/**
	 * searchform.php template.
	 *
	 * @param string $slug Theme slug.
	 * @return string
	 */
	private function tpl_searchform( $slug ) {
		return ('<?php
/**
 * Accessible search form.
 *
 * @package ' . $slug . '
 */
?>
<form role="search" method="get" class="search-form" action="<?php echo esc_url( home_url( \'/\' ) ); ?>">
	<label>
		<span class="screen-reader-text"><?php esc_html_e( \'Search for:\', \'' . $slug . '\' ); ?></span>
		<input type="search" class="search-field" placeholder="<?php esc_attr_e( \'Search…\', \'' . $slug . '\' ); ?>" value="<?php echo esc_attr( get_search_query() ); ?>" name="s">
	</label>
	<button type="submit" class="search-submit"><?php esc_html_e( \'Search\', \'' . $slug . '\' ); ?></button>
</form>');
	}

	/**
	 * sidebar.php template.
	 *
	 * @param string $slug Theme slug.
	 * @return string
	 */
	private function tpl_sidebar( $slug ) {
		return ('<?php
/**
 * Primary sidebar template.
 *
 * @package ' . $slug . '
 */

if ( ! is_active_sidebar( \'sidebar-1\' ) ) {
	return;
}
?>
<aside id="secondary" class="widget-area" aria-label="<?php esc_attr_e( \'Sidebar\', \'' . $slug . '\' ); ?>">
	<?php dynamic_sidebar( \'sidebar-1\' ); ?>
</aside>');
	}

	/**
	 * theme.json starter config.
	 *
	 * @return string
	 */
	private function tpl_theme_json() {
		$config = array(
			'$schema'  => 'https://schemas.wp.org/trunk/theme.json',
			'version'  => 2,
			'settings' => array(
				'appearanceTools' => true,
				'layout'          => array(
					'contentSize' => '1200px',
					'wideSize'    => '1360px',
				),
				'color'           => array(
					'palette' => array(
						array( 'slug' => 'ink', 'color' => '#16181d', 'name' => 'Ink' ),
						array( 'slug' => 'muted', 'color' => '#5b6270', 'name' => 'Muted' ),
						array( 'slug' => 'surface', 'color' => '#f5f6f8', 'name' => 'Surface' ),
						array( 'slug' => 'accent', 'color' => '#4f46e5', 'name' => 'Accent' ),
					),
				),
			),
		);

		return (string) wp_json_encode( $config, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES ) . "\n";
	}

	/**
	 * front-page.php template.
	 *
	 * @param string $slug Theme slug.
	 * @return string
	 */
	private function tpl_front_page( $slug ) {
		return ('<?php
/**
 * Front page template.
 *
 * @package ' . $slug . '
 */

get_header();
?>
<div class="site-container">
	<?php if ( have_posts() ) : ?>
		<?php while ( have_posts() ) : ?>
			<?php the_post(); ?>
			<article id="post-<?php the_ID(); ?>" <?php post_class(); ?>>
				<h1 class="entry-title"><?php the_title(); ?></h1>
				<div class="entry-content"><?php the_content(); ?></div>
			</article>
		<?php endwhile; ?>
	<?php else : ?>
		<?php get_template_part( \'template-parts/content\', \'none\' ); ?>
	<?php endif; ?>
</div>
<?php
get_footer();');
	}

	/**
	 * page.php template.
	 *
	 * @param string $slug Theme slug.
	 * @return string
	 */
	private function tpl_page( $slug ) {
		return ('<?php
/**
 * Page template.
 *
 * @package ' . $slug . '
 */

get_header();
?>
<div class="site-container">
	<?php while ( have_posts() ) : ?>
		<?php the_post(); ?>
		<article id="post-<?php the_ID(); ?>" <?php post_class(); ?>>
			<h1 class="entry-title"><?php the_title(); ?></h1>
			<div class="entry-content"><?php the_content(); ?></div>
			<?php
			wp_link_pages(
				array(
					\'before\' => \'<nav class="page-links">\' . esc_html__( \'Pages:\', \'' . $slug . '\' ),
					\'after\'  => \'</nav>\',
				)
			);
			?>
		</article>
	<?php endwhile; ?>
</div>
<?php
get_footer();');
	}

	/**
	 * single.php template.
	 *
	 * @param string $slug Theme slug.
	 * @return string
	 */
	private function tpl_single( $slug ) {
		return ('<?php
/**
 * Single post template.
 *
 * @package ' . $slug . '
 */

get_header();
?>
<div class="site-container">
	<?php while ( have_posts() ) : ?>
		<?php the_post(); ?>
		<article id="post-<?php the_ID(); ?>" <?php post_class(); ?>>
			<header class="entry-header">
				<h1 class="entry-title"><?php the_title(); ?></h1>
				<div class="entry-meta">
					<time datetime="<?php echo esc_attr( get_the_date( DATE_W3C ) ); ?>"><?php echo esc_html( get_the_date() ); ?></time>
					<span class="byline"><?php echo esc_html( get_the_author() ); ?></span>
				</div>
			</header>

			<?php if ( has_post_thumbnail() ) : ?>
				<figure class="entry-thumbnail"><?php the_post_thumbnail( \'large\' ); ?></figure>
			<?php endif; ?>

			<div class="entry-content"><?php the_content(); ?></div>

			<?php
			the_post_navigation(
				array(
					\'prev_text\' => esc_html__( \'Previous:\', \'' . $slug . '\' ) . \' %title\',
					\'next_text\' => esc_html__( \'Next:\', \'' . $slug . '\' ) . \' %title\',
				)
			);
			?>
		</article>

		<?php if ( comments_open() || get_comments_number() ) : ?>
			<?php comments_template(); ?>
		<?php endif; ?>
	<?php endwhile; ?>
</div>
<?php
get_footer();');
	}

	/**
	 * archive.php template.
	 *
	 * @param string $slug Theme slug.
	 * @return string
	 */
	private function tpl_archive( $slug ) {
		return ('<?php
/**
 * Archive template.
 *
 * @package ' . $slug . '
 */

get_header();
?>
<div class="site-container">
	<header class="page-header">
		<?php the_archive_title( \'<h1 class="page-title">\', \'</h1>\' ); ?>
		<?php the_archive_description( \'<div class="archive-description">\', \'</div>\' ); ?>
	</header>

	<?php if ( have_posts() ) : ?>
		<div class="post-list">
			<?php while ( have_posts() ) : ?>
				<?php the_post(); ?>
				<?php get_template_part( \'template-parts/content\' ); ?>
			<?php endwhile; ?>
		</div>
		<?php the_posts_pagination(); ?>
	<?php else : ?>
		<?php get_template_part( \'template-parts/content\', \'none\' ); ?>
	<?php endif; ?>
</div>
<?php
get_footer();');
	}

	/**
	 * 404.php template.
	 *
	 * @param string $slug Theme slug.
	 * @return string
	 */
	private function tpl_404( $slug ) {
		return ('<?php
/**
 * 404 template.
 *
 * @package ' . $slug . '
 */

get_header();
?>
<div class="site-container">
	<section class="error-404 not-found">
		<header class="page-header">
			<h1 class="page-title"><?php esc_html_e( \'Page not found\', \'' . $slug . '\' ); ?></h1>
		</header>
		<div class="page-content">
			<p><?php esc_html_e( \'The page you are looking for does not exist. Try a search instead.\', \'' . $slug . '\' ); ?></p>
			<?php get_search_form(); ?>
		</div>
	</section>
</div>
<?php
get_footer();');
	}

	/**
	 * template-parts/content.php.
	 *
	 * @return string
	 */
	private function tpl_content() {
		return '<?php
/**
 * Default content card.
 *
 * @package ACF_CraftStudio
 */
?>
<article id="post-<?php the_ID(); ?>" <?php post_class( \'post-card\' ); ?>>
	<?php if ( has_post_thumbnail() ) : ?>
		<a class="post-card__media" href="<?php the_permalink(); ?>" aria-hidden="true" tabindex="-1">
			<?php the_post_thumbnail( \'medium_large\', array( \'loading\' => \'lazy\' ) ); ?>
		</a>
	<?php endif; ?>

	<div class="post-card__body">
		<h2 class="post-card__title">
			<a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
		</h2>
		<div class="post-card__excerpt"><?php the_excerpt(); ?></div>
	</div>
</article>';
	}

	/**
	 * template-parts/content-none.php.
	 *
	 * @param string $slug Theme slug.
	 * @return string
	 */
	private function tpl_content_none( $slug ) {
		return ('<?php
/**
 * Empty state.
 *
 * @package ' . $slug . '
 */
?>
<section class="no-results not-found">
	<h2><?php esc_html_e( \'Nothing found\', \'' . $slug . '\' ); ?></h2>
	<?php if ( is_search() ) : ?>
		<p><?php esc_html_e( \'No results matched your search. Try different keywords.\', \'' . $slug . '\' ); ?></p>
	<?php else : ?>
		<p><?php esc_html_e( \'No content has been published yet.\', \'' . $slug . '\' ); ?></p>
	<?php endif; ?>
</section>');
	}

	/**
	 * inc/theme-setup.php.
	 *
	 * @param string $slug Theme slug.
	 * @return string
	 */
	private function tpl_theme_setup( $slug ) {
		$fn = $this->php_slug( $slug );

		return ('<?php
/**
 * Theme supports, menus, and editor styles.
 *
 * @package ' . $slug . '
 */

defined( \'ABSPATH\' ) || exit;

/**
 * Register theme features.
 *
 * @return void
 */
function ' . $fn . '_setup() {
	load_theme_textdomain( \'' . $slug . '\', get_template_directory() . \'/languages\' );

	add_theme_support( \'automatic-feed-links\' );
	add_theme_support( \'title-tag\' );
	add_theme_support( \'post-thumbnails\' );
	add_theme_support( \'custom-logo\', array( \'height\' => 96, \'width\' => 240, \'flex-height\' => true, \'flex-width\' => true ) );
	add_theme_support( \'html5\', array( \'search-form\', \'comment-form\', \'comment-list\', \'gallery\', \'caption\', \'style\', \'script\' ) );
	add_theme_support( \'responsive-embeds\' );
	add_theme_support( \'align-wide\' );
	add_theme_support( \'editor-styles\' );
	add_editor_style( \'assets/css/main.css\' );

	register_nav_menus(
		array(
			\'primary\' => __( \'Primary menu\', \'' . $slug . '\' ),
			\'footer\'  => __( \'Footer menu\', \'' . $slug . '\' ),
		)
	);
}
add_action( \'after_setup_theme\', \'' . $fn . '_setup\' );

/**
 * Register widget area.
 *
 * @return void
 */
function ' . $fn . '_widgets_init() {
	register_sidebar(
		array(
			\'name\'          => __( \'Sidebar\', \'' . $slug . '\' ),
			\'id\'            => \'sidebar-1\',
			\'before_widget\' => \'<section id="%1$s" class="widget %2$s">\',
			\'after_widget\'  => \'</section>\',
			\'before_title\'  => \'<h2 class="widget-title">\',
			\'after_title\'   => \'</h2>\',
		)
	);
}
add_action( \'widgets_init\', \'' . $fn . '_widgets_init\' );

/**
 * Content width.
 *
 * @return void
 */
function ' . $fn . '_content_width() {
	if ( ! isset( $GLOBALS[\'content_width\'] ) ) {
		$GLOBALS[\'content_width\'] = 1280;
	}
}
add_action( \'after_setup_theme\', \'' . $fn . '_content_width\', 0 );

/**
 * Add a pingback header on singular pages.
 *
 * @return void
 */
function ' . $fn . '_pingback_header() {
	if ( is_singular() && pings_open() ) {
		printf( \'<link rel="pingback" href="%s">\', esc_url( get_bloginfo( \'pingback_url\' ) ) );
	}
}
add_action( \'wp_head\', \'' . $fn . '_pingback_header\' );');
	}

	/**
	 * inc/enqueue.php.
	 *
	 * @param string $slug Theme slug.
	 * @return string
	 */
	private function tpl_enqueue( $slug ) {
		$fn = $this->php_slug( $slug );

		return ('<?php
/**
 * Frontend assets.
 *
 * @package ' . $slug . '
 */

defined( \'ABSPATH\' ) || exit;

/**
 * Enqueue the theme stylesheet and script with cache busting.
 *
 * @return void
 */
function ' . $fn . '_enqueue_assets() {
	$theme = wp_get_theme();
	$css   = get_stylesheet_directory() . \'/assets/css/main.css\';
	$js    = get_stylesheet_directory() . \'/assets/js/main.js\';

	wp_enqueue_style(
		\'' . $slug . '-main\',
		get_stylesheet_directory_uri() . \'/assets/css/main.css\',
		array(),
		file_exists( $css ) ? filemtime( $css ) : $theme->get( \'Version\' )
	);

	wp_enqueue_script(
		\'' . $slug . '-main\',
		get_stylesheet_directory_uri() . \'/assets/js/main.js\',
		array(),
		file_exists( $js ) ? filemtime( $js ) : $theme->get( \'Version\' ),
		array(
			\'in_footer\' => true,
			\'strategy\'  => \'defer\',
		)
	);
}
add_action( \'wp_enqueue_scripts\', \'' . $fn . '_enqueue_assets\' );');
	}

	/**
	 * assets/css/main.css.
	 *
	 * @return string
	 */
	private function tpl_main_css() {
		return '/* Base styles generated by ACF CraftStudio. */
:root {
	--color-text: #16181d;
	--color-muted: #5b6270;
	--color-bg: #ffffff;
	--color-surface: #f5f6f8;
	--color-accent: #4f46e5;
	--radius: 12px;
	--content-width: 1200px;
}

*,
*::before,
*::after {
	box-sizing: border-box;
}

body {
	margin: 0;
	color: var(--color-text);
	background: var(--color-bg);
	font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
	line-height: 1.65;
}

a {
	color: var(--color-accent);
}

img {
	max-width: 100%;
	height: auto;
}

.site-container {
	width: min(100% - 2.5rem, var(--content-width));
	margin-inline: auto;
}

.site-header {
	border-bottom: 1px solid var(--color-surface);
	padding-block: 1rem;
}

.site-header__inner {
	display: flex;
	align-items: center;
	justify-content: space-between;
	gap: 2rem;
}

.site-title {
	color: inherit;
	font-size: 1.25rem;
	font-weight: 700;
	text-decoration: none;
}

.menu {
	display: flex;
	gap: 1.25rem;
	list-style: none;
	margin: 0;
	padding: 0;
}

.site-main {
	padding-block: 3rem;
}

.entry-title {
	line-height: 1.15;
}

.site-footer {
	border-top: 1px solid var(--color-surface);
	color: var(--color-muted);
	padding-block: 2rem;
	font-size: 0.9rem;
}

.screen-reader-text {
	position: absolute;
	width: 1px;
	height: 1px;
	overflow: hidden;
	clip: rect(0 0 0 0);
	white-space: nowrap;
}

.post-list {
	display: grid;
	gap: 1.5rem;
	grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
}

.post-card {
	border: 1px solid var(--color-surface);
	border-radius: var(--radius);
	overflow: hidden;
}

.post-card__body {
	padding: 1.25rem;
}';
	}

	/**
	 * assets/js/main.js.
	 *
	 * @return string
	 */
	private function tpl_main_js() {
		return '/**
 * Theme scripts generated by ACF CraftStudio.
 */
(function () {
	\'use strict\';

	document.documentElement.classList.add(\'js\');

	document.addEventListener(\'DOMContentLoaded\', function () {
		// Component initialisation goes here.
	});
}());';
	}

	/**
	 * Generate an ACF block inside the active theme.
	 *
	 * @param array $args slug, title, description, category, fields.
	 * @return array|WP_Error
	 */
	public function scaffold_block( $args ) {
		$args = wp_parse_args(
			$args,
			array(
				'slug'        => '',
				'title'       => '',
				'description' => '',
				'category'    => 'design',
				'fields'      => array(),
				'force'       => false,
			)
		);

		$slug = $this->normalize_slug( $args['slug'] );

		if ( is_wp_error( $slug ) ) {
			return $slug;
		}

		$title       = $this->clean_text( $args['title'] );
		$title       = '' !== $title ? $title : ucwords( str_replace( '-', ' ', $slug ) );
		$description = $this->clean_text( $args['description'] );
		$category    = sanitize_key( $args['category'] );
		$category    = '' !== $category ? $category : 'design';
		$force       = ! empty( $args['force'] );
		$version     = ( isset( $args['version'] ) && 'classic' === sanitize_key( $args['version'] ) ) ? 'classic' : 'v3';

		$fields = $this->normalize_block_fields( $args['fields'], $slug );

		$theme_dir = $this->active_theme_dir();

		if ( ! wp_is_writable( $theme_dir ) ) {
			return new WP_Error( 'acfcs_theme_perm', __( 'The active theme directory is not writable.', 'acf-craftstudio' ) );
		}

		if ( 'classic' === $version ) {
			$classic_dir = trailingslashit( $theme_dir ) . 'template-parts/blocks/' . $slug;
			$classic_files = array(
				$slug . '.php'        => $this->block_render_template( $slug, $title, $fields ),
				$slug . '-fields.php' => $this->block_fields_template( $slug, $title, $fields, true ),
			);
			$results = array();
			foreach ( $classic_files as $file => $contents ) {
				$result = $this->put_file( trailingslashit( $classic_dir ) . $file, $contents, $force );
				if ( is_wp_error( $result ) ) {
					return $result;
				}
				$results[] = array(
					'file'   => 'template-parts/blocks/' . $slug . '/' . $file,
					'status' => $result['status'],
				);
			}
			return array(
				'slug'         => $slug,
				'title'        => $title,
				'block_dir'    => $classic_dir,
				'block_name'   => 'classic-' . $slug,
				'version'      => 'classic',
				'files'        => $results,
				'registration' => "<?php\n// Classic template part (no block.json):\nget_template_part( 'template-parts/blocks/" . $slug . "', null, array() );\n\n// Load its field group once:\nrequire_once get_stylesheet_directory() . '/template-parts/blocks/" . $slug . "/" . $slug . "-fields.php';",
			);
		}

		$block_dir = trailingslashit( $theme_dir ) . 'blocks/' . $slug;

		$icon        = isset( $args['icon'] ) && '' !== trim( (string) $args['icon'] ) ? sanitize_key( $args['icon'] ) : 'block-default';
		$example_data = array();
		foreach ( $fields as $ef ) {
			if ( 'image' === $ef['type'] || 'boolean' === $ef['type'] || 'link' === $ef['type'] ) {
				continue;
			}
			$example_data[ $ef['name'] ] = 'number' === $ef['type']
				? 42
				: ( 'select' === $ef['type'] && ! empty( $ef['choices'] ) ? (string) key( $ef['choices'] ) : $ef['label'] );
		}

		$block_json = array(
			'$schema'     => 'https://schemas.wp.org/trunk/block.json',
			'apiVersion'  => 3,
			'name'        => 'acfcs/' . $slug,
			'title'       => $title,
			'category'    => $category,
			'icon'        => $icon,
			'description' => '' !== $description ? $description : sprintf( /* translators: %s: block title */ __( 'A custom %s block built with ACF.', 'acf-craftstudio' ), $title ),
			'keywords'    => array( $slug, 'acf', 'acf craftstudio' ),
			'textdomain'  => wp_get_theme()->get_stylesheet(),
			'acf'         => array(
				'mode'           => 'preview',
				'renderTemplate' => 'render.php',
			),
			'supports'    => array(
				'align'  => true,
				'anchor' => true,
				'html'   => false,
			),
			'example'     => array(
				'attributes' => array(
					'mode' => 'preview',
					'data' => $example_data,
				),
			),
			'style'       => 'file:./style.css',
			'editorStyle' => 'file:./style.css',
		);

		$encoded = wp_json_encode( $block_json, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES );

		$files = array(
			'block.json' => $encoded . "\n",
			'render.php' => $this->block_render_template( $slug, $title, $fields ),
			'style.css'  => $this->block_style_template( $slug ),
			'fields.php' => $this->block_fields_template( $slug, $title, $fields ),
		);

		$results = array();

		foreach ( $files as $file => $contents ) {
			$result = $this->put_file( trailingslashit( $block_dir ) . $file, $contents, $force );

			if ( is_wp_error( $result ) ) {
				return $result;
			}

			$results[] = array(
				'file'   => 'blocks/' . $slug . '/' . $file,
				'status' => $result['status'],
			);
		}

		return array(
			'slug'          => $slug,
			'title'         => $title,
			'block_dir'     => $block_dir,
			'block_name'    => 'acfcs/' . $slug,
			'files'         => $results,
			'registration'  => $this->block_registration_snippet( $slug, $title, $category ),
		);
	}

	/**
	 * Scaffold a block pattern file into the active theme's patterns/ dir.
	 * WP auto-registers patterns/*.php (WP 6.0+) — works for block themes
	 * out of the box and is registerable on classic themes via snippet.
	 *
	 * @param array $args slug,title,description,category,preset,content,force.
	 * @return array|WP_Error
	 */
	public function scaffold_pattern( $args ) {
		$args = wp_parse_args(
			$args,
			array(
				'slug'        => '',
				'title'       => '',
				'description' => '',
				'category'    => 'acf-craftstudio',
				'preset'      => 'hero',
				'content'     => '',
				'force'       => false,
			)
		);

		$slug = $this->normalize_slug( $args['slug'] );
		if ( is_wp_error( $slug ) ) {
			return $slug;
		}

		$title       = $this->clean_text( $args['title'] );
		$title       = '' !== $title ? $title : ucwords( str_replace( '-', ' ', $slug ) );
		$description = $this->clean_text( $args['description'] );
		$preset      = sanitize_key( $args['preset'] );
		$force       = ! empty( $args['force'] );

		$allowed_cats = array( 'acf-craftstudio', 'banner', 'buttons', 'call-to-action', 'columns', 'cover', 'cta', 'featured', 'gallery', 'headers', 'media', 'posts', 'query', 'text', 'videos' );
		$category     = in_array( sanitize_key( $args['category'] ), $allowed_cats, true ) ? sanitize_key( $args['category'] ) : 'acf-craftstudio';

		$inner = $this->pattern_inner_blocks( $preset, (string) $args['content'] );
		if ( is_wp_error( $inner ) ) {
			return $inner;
		}

		$theme_slug = get_stylesheet();
		$pattern_slug = $theme_slug . '/' . $slug;

		$header = "<?php\n/**\n";
		$header .= ' * Title: ' . $title . "\n";
		$header .= ' * Slug: ' . $pattern_slug . "\n";
		if ( '' !== $description ) {
			$header .= ' * Description: ' . $description . "\n";
		}
		$header .= ' * Categories: ' . $category . "\n";
		$header .= " */\n?>\n";

		$contents = $header . $inner . "\n";

		$theme_dir  = $this->active_theme_dir();
		$pattern_dir = trailingslashit( $theme_dir ) . 'patterns';

		if ( ! is_dir( $theme_dir ) || ! wp_is_writable( $theme_dir ) ) {
			return new WP_Error( 'acfcs_theme_perm', __( 'The active theme directory is not writable.', 'acf-craftstudio' ) );
		}
		if ( ! is_dir( $pattern_dir ) ) {
			wp_mkdir_p( $pattern_dir );
		}

		$result = $this->put_file( trailingslashit( $pattern_dir ) . $slug . '.php', $contents, $force );
		if ( is_wp_error( $result ) ) {
			return $result;
		}

		// WP caches theme pattern scans in a transient — clear it so the new
		// pattern registers on the next request instead of after cache expiry.
		$theme_obj = wp_get_theme();
		if ( $theme_obj instanceof WP_Theme && method_exists( $theme_obj, 'delete_pattern_cache' ) ) {
			$theme_obj->delete_pattern_cache();
		}

		return array(
			'slug'       => $slug,
			'title'      => $title,
			'pattern'    => 'patterns/' . $slug . '.php',
			'pattern_id' => $pattern_slug,
			'files'      => array( array( 'file' => 'patterns/' . $slug . '.php', 'status' => $result['status'] ) ),
		);
	}

	/**
	 * Inner block markup for a pattern preset (or raw custom content).
	 *
	 * @param string $preset  Preset slug.
	 * @param string $content Raw inner blocks for preset=custom.
	 * @return string|WP_Error
	 */
	private function pattern_inner_blocks( $preset, $content ) {
		$presets = array(
			'hero' => '<!-- wp:group {"align":"wide","style":{"spacing":{"padding":{"top":"4rem","bottom":"4rem"}}}} -->' . "\n"
				. '<div class="wp-block-group alignwide" style="padding-top:4rem;padding-bottom:4rem">'
				. '<!-- wp:heading {"textAlign":"center","level":1} --><h1 class="wp-block-heading has-text-align-center">Your headline here</h1><!-- /wp:heading -->' . "\n"
				. '<!-- wp:paragraph {"align":"center"} --><p class="has-text-align-center">A short supporting paragraph for this section.</p><!-- /wp:paragraph -->' . "\n"
				. '<!-- wp:buttons {"layout":{"type":"flex","justifyContent":"center"}} --><div class="wp-block-buttons"><!-- wp:button --><div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="#">Get started</a></div><!-- /wp:button --></div><!-- /wp:buttons -->'
				. '</div>' . "\n"
				. '<!-- /wp:group -->',
			'cta' => '<!-- wp:group {"align":"wide","style":{"spacing":{"padding":{"top":"3rem","bottom":"3rem"}},"border":{"radius":"12px"}},"color":{"background":"#f0f4ff"}}} -->' . "\n"
				. '<div class="wp-block-group alignwide has-background" style="border-radius:12px;background-color:#f0f4ff;padding-top:3rem;padding-bottom:3rem">'
				. '<!-- wp:heading {"textAlign":"center"} --><h2 class="wp-block-heading has-text-align-center">Ready to get started?</h2><!-- /wp:heading -->' . "\n"
				. '<!-- wp:paragraph {"align":"center"} --><p class="has-text-align-center">Tell visitors what happens next.</p><!-- /wp:paragraph -->' . "\n"
				. '<!-- wp:buttons {"layout":{"type":"flex","justifyContent":"center"}} --><div class="wp-block-buttons"><!-- wp:button {"backgroundColor":"primary"} --><div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="#">Contact us</a></div><!-- /wp:button --></div><!-- /wp:buttons -->'
				. '</div>' . "\n"
				. '<!-- /wp:group -->',
			'cards-3' => '<!-- wp:group {"align":"wide","layout":{"type":"constrained"}} -->' . "\n"
				. '<div class="wp-block-group alignwide">'
				. '<!-- wp:columns -->' . "\n<div class=\"wp-block-columns\">\n"
				. '<!-- wp:column -->' . "\n<div class=\"wp-block-column\">\n"
				. '<!-- wp:heading {"level":3} --><h3 class="wp-block-heading">Card one</h3><!-- /wp:heading -->' . "\n"
				. '<!-- wp:paragraph --><p>Short description of the first offering.</p><!-- /wp:paragraph -->' . "\n"
				. '</div>' . "\n<!-- /wp:column -->\n"
				. '<!-- wp:column -->' . "\n<div class=\"wp-block-column\">\n"
				. '<!-- wp:heading {"level":3} --><h3 class="wp-block-heading">Card two</h3><!-- /wp:heading -->' . "\n"
				. '<!-- wp:paragraph --><p>Short description of the second offering.</p><!-- /wp:paragraph -->' . "\n"
				. '</div>' . "\n<!-- /wp:column -->\n"
				. '<!-- wp:column -->' . "\n<div class=\"wp-block-column\">\n"
				. '<!-- wp:heading {"level":3} --><h3 class="wp-block-heading">Card three</h3><!-- /wp:heading -->' . "\n"
				. '<!-- wp:paragraph --><p>Short description of the third offering.</p><!-- /wp:paragraph -->' . "\n"
				. '</div>' . "\n<!-- /wp:column -->\n"
				. '</div>' . "\n<!-- /wp:columns -->"
				. '</div>' . "\n"
				. '<!-- /wp:group -->',
			'testimonial' => '<!-- wp:group {"align":"wide","layout":{"type":"constrained"}} -->' . "\n"
				. '<div class="wp-block-group alignwide">'
				. '<!-- wp:pullquote {"align":"center"} --><figure class="wp-block-pullquote aligncenter"><blockquote><p>“This product changed how our team works — highly recommend.”</p><cite>Jane Doe, Acme Inc.</cite></blockquote></figure><!-- /wp:pullquote -->'
				. '</div>' . "\n"
				. '<!-- /wp:group -->',
		);

		if ( 'custom' === $preset ) {
			$custom = trim( $content );
			if ( '' === $custom ) {
				return new WP_Error( 'acfcs_empty_pattern', __( 'Custom preset needs inner block markup in the Content field.', 'acf-craftstudio' ) );
			}
			// Only allow block comments / HTML — reject PHP tags so a pattern
			// file can never smuggle executable code.
			if ( false !== strpos( $custom, '<?php' ) || false !== strpos( $custom, '<?=' ) || false !== strpos( $custom, '<%' ) ) {
				return new WP_Error( 'acfcs_bad_pattern', __( 'Pattern content must be block markup only — PHP tags are not allowed.', 'acf-craftstudio' ) );
			}
			return $custom;
		}

		if ( ! isset( $presets[ $preset ] ) ) {
			return new WP_Error( 'acfcs_bad_preset', __( 'Unknown pattern preset.', 'acf-craftstudio' ) );
		}

		return $presets[ $preset ];
	}

	/**
	 * Parse a newline separated field list into definitions.
	 *
	 * Format: "name|Type|Label" or "name|select|Label|value:Label, value:Label".
	 * Accepted types: text, textarea, wysiwyg, image, url, link, number,
	 * select, boolean, email.
	 *
	 * @param string|array $raw    Raw field lines.
	 * @param string       $slug   Block slug.
	 * @return array
	 */
	private function normalize_block_fields( $raw, $slug ) {
		$allowed = array( 'text', 'textarea', 'wysiwyg', 'image', 'url', 'link', 'number', 'select', 'boolean', 'email' );
		$lines   = is_array( $raw ) ? $raw : preg_split( '/\r\n|\r|\n/', (string) $raw );
		$fields  = array();

		foreach ( $lines as $line ) {
			$line = trim( (string) $line );

			if ( '' === $line ) {
				continue;
			}

			$parts = array_map( 'trim', explode( '|', $line ) );
			$name  = sanitize_key( $parts[0] );

			if ( '' === $name ) {
				continue;
			}

			$type  = isset( $parts[1] ) ? sanitize_key( $parts[1] ) : 'text';
			$type  = in_array( $type, $allowed, true ) ? $type : 'text';
			$label = isset( $parts[2] ) && '' !== $parts[2] ? $this->clean_text( $parts[2] ) : ucwords( str_replace( array( '-', '_' ), ' ', $name ) );

			$field = array(
				'name'  => $name,
				'type'  => $type,
				'label' => $label,
			);

			if ( 'select' === $type ) {
				// 4th segment: "value:Label, value2:Label2" (label optional → value).
				$choices = array();

				foreach ( array_slice( $parts, 3 ) as $segment ) {
					foreach ( explode( ',', $segment ) as $pair ) {
						$pair = trim( (string) $pair );

						if ( '' === $pair ) {
							continue;
						}

						$bits     = explode( ':', $pair, 2 );
						$value    = sanitize_key( $bits[0] );
						$opt_text = isset( $bits[1] ) && '' !== trim( $bits[1] ) ? $this->clean_text( $bits[1] ) : ucwords( str_replace( array( '-', '_' ), ' ', $value ) );

						if ( '' === $value ) {
							continue;
						}

						$choices[ $value ] = $opt_text;
					}
				}

				if ( empty( $choices ) ) {
					$choices = array( 'small' => 'Small', 'medium' => 'Medium', 'large' => 'Large' );
				}

				$field['choices'] = array_slice( $choices, 0, 30, true );
			}

			$fields[] = $field;

			if ( count( $fields ) >= 20 ) {
				break;
			}
		}

		if ( empty( $fields ) ) {
			$fields[] = array(
				'name'  => 'heading',
				'type'  => 'text',
				'label' => 'Heading',
			);
			$fields[] = array(
				'name'  => 'body',
				'type'  => 'wysiwyg',
				'label' => 'Body',
			);
		}

		/**
		 * Filter block field definitions before scaffolding.
		 *
		 * @param array  $fields Parsed fields.
		 * @param string $slug   Block slug.
		 */
		return apply_filters( 'acfcs_block_fields', $fields, $slug );
	}

	/**
	 * ACF local field group file for a generated block.
	 *
	 * @param string $slug   Block slug.
	 * @param string $title  Block title.
	 * @param array  $fields Fields.
	 * @return string
	 */
	private function block_fields_template( $slug, $title, $fields, $classic = false ) {
		$php_fields = '';

		foreach ( $fields as $field ) {
			$key = 'field_acfcs_' . $slug . '_' . $field['name'];

			$php_fields .= "\t\t\tarray(\n";
			$php_fields .= "\t\t\t\t'key'   => '" . $this->php_string( $key ) . "',\n";
			$php_fields .= "\t\t\t\t'label' => '" . $this->php_string( $field['label'] ) . "',\n";
			$php_fields .= "\t\t\t\t'name'  => '" . $this->php_string( $field['name'] ) . "',\n";
			$php_fields .= "\t\t\t\t'type'  => '" . $this->php_string( $field['type'] ) . "',\n";

			if ( 'select' === $field['type'] && ! empty( $field['choices'] ) ) {
				$php_fields .= "\t\t\t\t'choices' => array(\n";

				foreach ( (array) $field['choices'] as $value => $opt_label ) {
					$php_fields .= "\t\t\t\t\t'" . $this->php_string( (string) $value ) . "' => '" . $this->php_string( (string) $opt_label ) . "',\n";
				}

				$php_fields .= "\t\t\t\t),\n";
				$php_fields .= "\t\t\t\t'default_value' => '" . $this->php_string( (string) key( $field['choices'] ) ) . "',\n";
				$php_fields .= "\t\t\t\t'allow_null'    => 0,\n";
				$php_fields .= "\t\t\t\t'ui'            => 0,\n";
			}

			$php_fields .= "\t\t\t),\n";
		}

		$group_key  = 'group_acfcs_' . $slug;
		$safe_title = $this->php_string( $title );
		$loc_param  = $classic ? 'post_type' : 'block';
		$loc_value  = $classic ? 'page' : 'acfcs/' . $slug;

		return ('<?php
/**
 * ACF field group for the ' . $title . ' block.
 *
 * @package ACF_CraftStudio
 */

defined( \'ABSPATH\' ) || exit;

add_action(
	\'acf/init\',
	function () {
		if ( ! function_exists( \'acf_add_local_field_group\' ) ) {
			return;
		}

		acf_add_local_field_group(
			array(
				\'key\'      => \'' . $group_key . '\',
				\'title\'    => \'' . $safe_title . ' (CraftStudio Block)\',
				\'fields\'   => array(
' . $php_fields . '				),
				\'location\' => array(
					array(
						array(
							\'param\'    => \'' . $loc_param . '\',
							\'operator\' => \'==\',
							\'value\'    => \'' . $loc_value . '\',
						),
					),
				),
			)
		);
	}
);');
	}

	/**
	 * Render template for a generated block.
	 *
	 * @param string $slug   Block slug.
	 * @param string $title  Block title.
	 * @param array  $fields Fields.
	 * @return string
	 */
	private function block_render_template( $slug, $title, $fields ) {
		$body = '';

		foreach ( $fields as $field ) {
			$var = preg_replace( '/[^a-z0-9_]/', '_', $field['name'] );
			$var = preg_replace( '/^([0-9])/', 'field_$1', $var );

			switch ( $field['type'] ) {
				case 'image':
					$body .= "\t<?php if ( \${$var} ) : ?>\n";
					$body .= "\t\t<figure class=\"acf-block__media\">\n";
					$body .= "\t\t\t<?php echo wp_get_attachment_image( is_array( \${$var} ) ? \${$var}['ID'] : \${$var}, 'large', false, array( 'loading' => 'lazy' ) ); ?>\n";
					$body .= "\t\t</figure>\n";
					$body .= "\t<?php endif; ?>\n\n";
					break;

				case 'wysiwyg':
					$body .= "\t<?php if ( \${$var} ) : ?>\n";
					$body .= "\t\t<div class=\"acf-block__body\"><?php echo wp_kses_post( \${$var} ); ?></div>\n";
					$body .= "\t<?php endif; ?>\n\n";
					break;

				case 'link':
					$body .= "\t<?php if ( ! empty( \${$var}['url'] ) ) : ?>\n";
					$body .= "\t\t<a class=\"acf-block__link\" href=\"<?php echo esc_url( \${$var}['url'] ); ?>\"<?php echo ! empty( \${$var}['target'] ) ? ' target=\"' . esc_attr( \${$var}['target'] ) . '\"' : ''; ?>>\n";
					$body .= "\t\t\t<?php echo esc_html( ! empty( \${$var}['title'] ) ? \${$var}['title'] : __( 'Learn more', '{$slug}' ) ); ?>\n";
					$body .= "\t\t</a>\n";
					$body .= "\t<?php endif; ?>\n\n";
					break;

				case 'url':
					$body .= "\t<?php if ( \${$var} ) : ?>\n";
					$body .= "\t\t<a class=\"acf-block__link\" href=\"<?php echo esc_url( \${$var} ); ?>\"><?php esc_html_e( 'Learn more', '{$slug}' ); ?></a>\n";
					$body .= "\t<?php endif; ?>\n\n";
					break;

				case 'boolean':
					$body .= "\t<?php if ( \${$var} ) : ?>\n";
					$body .= "\t\t<span class=\"acf-block__flag\"><?php esc_html_e( '" . $this->php_string( $field['label'] ) . "', '{$slug}' ); ?></span>\n";
					$body .= "\t<?php endif; ?>\n\n";
					break;

				case 'email':
					$body .= "\t<?php if ( \${$var} ) : ?>\n";
					$body .= "\t\t<a href=\"<?php echo esc_url( 'mailto:' . antispambot( \${$var} ) ); ?>\"><?php echo esc_html( antispambot( \${$var} ) ); ?></a>\n";
					$body .= "\t<?php endif; ?>\n\n";
					break;

				case 'textarea':
					$body .= "\t<?php if ( \${$var} ) : ?>\n";
					$body .= "\t\t<p class=\"acf-block__" . esc_attr( $field['name'] ) . "\"><?php echo nl2br( esc_html( \${$var} ) ); ?></p>\n";
					$body .= "\t<?php endif; ?>\n\n";
					break;

				case 'number':
					$body .= "\t<?php if ( '' !== \${$var} && null !== \${$var} ) : ?>\n";
					$body .= "\t\t<p class=\"acf-block__" . esc_attr( $field['name'] ) . "\"><?php echo esc_html( number_format_i18n( (float) \${$var} ) ); ?></p>\n";
					$body .= "\t<?php endif; ?>\n\n";
					break;

				case 'select':
					$choices = isset( $field['choices'] ) ? (array) $field['choices'] : array();
					$label   = $this->php_string( $field['label'] );
					$body .= "\t<?php if ( \${$var} ) : ?>\n";
					$body .= "\t\t<p class=\"acf-block__" . esc_attr( $field['name'] ) . "\"><span class=\"acf-block__label\"><?php esc_html_e( '{$label}', '{$slug}' ); ?>:</span> ";

					if ( empty( $choices ) ) {
						$body .= "<?php echo esc_html( \${$var} ); ?>";
					} else {
						// Only known values are printed: a stale value never leaks as raw text.
						$body .= "<?php \$acfcs_choices = array( ";
						$pairs = array();

						foreach ( $choices as $value => $opt_label ) {
							$pairs[] = "'" . $this->php_string( (string) $value ) . "' => esc_html__( '" . $this->php_string( (string) $opt_label ) . "', '{$slug}' )";
						}

						$body .= implode( ', ', $pairs ) . " ); echo isset( \$acfcs_choices[ \${$var} ] ) ? \$acfcs_choices[ \${$var} ] : esc_html( \${$var} ); ?>";
					}

					$body .= "</p>\n";
					$body .= "\t<?php endif; ?>\n\n";
					break;

				case 'text':
				default:
					$tag  = ( 'heading' === $field['name'] ) ? 'h2' : 'p';
					$body .= "\t<?php if ( \${$var} ) : ?>\n";
					$body .= "\t\t<{$tag} class=\"acf-block__" . esc_attr( $field['name'] ) . "\"><?php echo esc_html( \${$var} ); ?></{$tag}>\n";
					$body .= "\t<?php endif; ?>\n\n";
					break;
			}
		}

		$assignments = '';

		foreach ( $fields as $field ) {
			$var          = preg_replace( '/[^a-z0-9_]/', '_', $field['name'] );
			$var          = preg_replace( '/^([0-9])/', 'field_$1', $var );
			$safe_field   = $this->php_string( $field['name'] );
			$assignments .= "\${$var} = get_field( '{$safe_field}' );\n";
		}

		return ('<?php
/**
 * Render template for the ' . $title . ' block.
 *
 * Generated by ACF CraftStudio. Edit freely — regeneration requires overwrite.
 *
 * @package ACF_CraftStudio
 */

defined( \'ABSPATH\' ) || exit;

if ( ! function_exists( \'get_field\' ) ) {
	return;
}

$acfcs_block_name = isset( $block[\'name\'] ) ? $block[\'name\'] : \'acfcs/' . $slug . '\';
$acfcs_align      = ! empty( $block[\'align\'] ) ? \' align\' . $block[\'align\'] : \'\';
' . $assignments . '
?>
<section class="acf-block acf-block--' . $slug . '<?php echo esc_attr( $acfcs_align ); ?>" data-block="<?php echo esc_attr( $acfcs_block_name ); ?>">
' . $body . '</section>');
	}

	/**
	 * Block stylesheet.
	 *
	 * @param string $slug Block slug.
	 * @return string
	 */
	private function block_style_template( $slug ) {
		return ('/* ' . $slug . ' block styles generated by ACF CraftStudio. */
.wp-block-acfcs-' . $slug . ' {
	--acf-block-gap: 1rem;
	padding-block: clamp(1.5rem, 4vw, 3rem);
}

.wp-block-acfcs-' . $slug . ' .acf-block__body > * + * {
	margin-top: var(--acf-block-gap);
}

.wp-block-acfcs-' . $slug . ' .acf-block__media img {
	display: block;
	width: 100%;
	height: auto;
	border-radius: 12px;
}

.wp-block-acfcs-' . $slug . ' .acf-block__link {
	display: inline-flex;
	padding: 0.7rem 1.2rem;
	border-radius: 999px;
	background: #4f46e5;
	color: #fff;
	text-decoration: none;
	font-weight: 600;
}');
	}

	/**
	 * Code snippet that registers the generated block.
	 *
	 * @param string $slug Block slug.
	 * @return string
	 */
	private function block_registration_snippet( $slug, $title = '', $category = 'design' ) {
		return ('/**
 * Register the ' . $slug . ' ACF block via block.json (add to functions.php).
 *
 * Uses WordPress\'s block.json registration so apiVersion 3, style.css,
 * editorStyle, supports, and acf.renderTemplate load from one source.
 * NOTE: ACF Blocks (acf.renderTemplate) require ACF PRO 6.0+. On ACF Free,
 * use the Classic Template Part option instead (works without PRO).
 */
add_action(
	\'init\',
	function () {
		if ( ! function_exists( \'register_block_type\' ) || ! function_exists( \'acf_register_block_type\' ) ) {
			return;
		}

		$block_dir = get_stylesheet_directory() . \'/blocks/' . $slug . '\';

		if ( file_exists( $block_dir . \'/block.json\' ) ) {
			register_block_type( $block_dir );
		}
	}
);

add_action(
	\'acf/init\',
	function () {
		$fields = get_stylesheet_directory() . \'/blocks/' . $slug . '/fields.php\';

		if ( file_exists( $fields ) ) {
			require_once $fields;
		}
	}
);');
	}

	/**
	 * Basic PHP identifier from a slug.
	 *
	 * @param string $slug Slug.
	 * @return string
	 */
	public function php_slug( $slug ) {
		$slug = preg_replace( '/[^a-z0-9_]/', '_', strtolower( (string) $slug ) );

		return 'acfcs_' . trim( $slug, '_' );
	}

	/**
	 * Escape a value for use inside a single-quoted PHP string.
	 *
	 * @param string $value Value.
	 * @return string
	 */
	public function php_string( $value ) {
		return str_replace( array( '\\', "'" ), array( '\\\\', "\\'" ), (string) $value );
	}

	/**
	 * Strip unsafe characters from header/UI text.
	 *
	 * @param string $text Raw text.
	 * @return string
	 */
	private function clean_text( $text ) {
		$text = sanitize_text_field( (string) $text );

		return trim( str_replace( array( '*/', '<?php', '<?=' ), '', $text ) );
	}
}
