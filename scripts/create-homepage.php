<?php
/**
 * One-click setup: plugin categories (WP CoreKit + ACF CraftStudio) and a
 * proper static front page presenting both plugins. Idempotent.
 *
 * Run with your Local PHP binary (mysqli + your site's MySQL port), e.g.:
 *   & "C:\...\php.exe" -d extension_dir=C:\...\ext -d extension=mysqli -d extension=pdo_mysql -d mysqli.default_port=10008 scripts\create-homepage.php
 */
define( 'WP_USE_THEMES', false );
$wp_load = 'E:/sitepath/app/public/wp-load.php';
if ( ! file_exists( $wp_load ) ) {
    fwrite( STDERR, "wp-load.php not found at $wp_load\n" );
    exit( 1 );
}
require $wp_load;

function acfcs_ensure_category( $name, $slug, $desc ) {
    $term = get_term_by( 'slug', $slug, 'category' );
    if ( ! $term ) {
        $r = wp_insert_term( $name, 'category', array( 'slug' => $slug, 'description' => $desc ) );
        if ( is_wp_error( $r ) ) return $r;
        echo "category created: $name (id={$r['term_id']})\n";
        return (int) $r['term_id'];
    }
    echo "category exists: $name (id={$term->term_id})\n";
    return (int) $term->term_id;
}

$corekit_id = acfcs_ensure_category( 'WP CoreKit', 'wp-corekit', 'Guides, releases and notes about the WP CoreKit WordPress plugin.' );
if ( is_wp_error( $corekit_id ) ) { fwrite( STDERR, 'CoreKit cat: ' . $corekit_id->get_error_message() . "\n" ); exit( 1 ); }
$acfcs_id = acfcs_ensure_category( 'ACF CraftStudio', 'acf-craftstudio', 'Guides, releases and notes about the ACF CraftStudio WordPress plugin.' );
if ( is_wp_error( $acfcs_id ) ) { fwrite( STDERR, 'ACF cat: ' . $acfcs_id->get_error_message() . "\n" ); exit( 1 ); }

$corekit_url = get_category_link( $corekit_id );
$acfcs_url   = get_category_link( $acfcs_id );

$content =
    '<!-- wp:heading {"textAlign":"center"} --><h2 class="wp-block-heading has-text-align-center">Developer Tools for WordPress</h2><!-- /wp:heading -->'
    . '<!-- wp:paragraph {"align":"center"} --><p class="has-text-align-center">Two focused plugins, built and tested on this site. Each has its own category, guide pages, demos, and release notes — start with the plugin you need, then jump into wp-admin to see it work.</p><!-- /wp:paragraph -->'
    . '<!-- wp:columns -->'
    . '<div class="wp-block-columns">'
    // WP CoreKit column
    . '<!-- wp:column --><div class="wp-block-column">'
    . '<!-- wp:heading --><h2 class="wp-block-heading">WP CoreKit</h2><!-- /wp:heading -->'
    . '<!-- wp:paragraph --><p>Performance and security tooling for WordPress sites — asset controls, hardening options, and diagnostics, all managed from wp-admin.</p><!-- /wp:paragraph -->'
    . '<!-- wp:list --><ul><li>Browse CoreKit guides and release notes in its category</li><li>Open the plugin settings from the admin menu to configure it live</li></ul><!-- /wp:list -->'
    . '<!-- wp:buttons --><div class="wp-block-buttons"><!-- wp:button --><div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="' . esc_url( $corekit_url ) . '">Explore WP CoreKit</a></div><!-- /wp:button --></div><!-- /wp:buttons -->'
    . '</div><!-- /wp:column -->'
    // ACF CraftStudio column
    . '<!-- wp:column --><div class="wp-block-column">'
    . '<!-- wp:heading --><h2 class="wp-block-heading">ACF CraftStudio</h2><!-- /wp:heading -->'
    . '<!-- wp:paragraph --><p>A developer toolkit for Advanced Custom Fields: scaffold themes and blocks, generate escaped ACF template code, load JS/CSS only where needed, audit queries, and inspect any page with the frontend Dev Bar.</p><!-- /wp:paragraph -->'
    . '<!-- wp:list --><ul><li>Read the ACF CraftStudio hub page and release notes</li><li>Open Info &amp; Guide inside the plugin for an option-by-option tour with examples</li></ul><!-- /wp:list -->'
    . '<!-- wp:buttons --><div class="wp-block-buttons"><!-- wp:button --><div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="' . esc_url( $acfcs_url ) . '">Explore ACF CraftStudio</a></div><!-- /wp:button --></div><!-- /wp:buttons -->'
    . '</div><!-- /wp:column -->'
    . '</div><!-- /wp:columns -->'
    . '<!-- wp:heading --><h2 class="wp-block-heading">How this site is organized</h2><!-- /wp:heading -->'
    . '<!-- wp:paragraph --><p>Each plugin has its own <strong>category</strong> (WP CoreKit and ACF CraftStudio) holding its guides, demos, and release notes, plus a hub page that links everything together. Blog posts appear under their plugin category; start from the buttons above or the menus.</p><!-- /wp:paragraph -->';

$home = get_page_by_path( 'home' );
if ( ! $home ) {
    $home_id = wp_insert_post( array(
        'post_type'    => 'page',
        'post_status'  => 'publish',
        'post_title'   => 'Home',
        'post_name'    => 'home',
        'post_content' => $content,
    ) );
    if ( is_wp_error( $home_id ) ) {
        fwrite( STDERR, 'Home page error: ' . $home_id->get_error_message() . "\n" );
        exit( 1 );
    }
    echo "home page created id=$home_id\n";
} else {
    $home_id = (int) $home->ID;
    wp_update_post( array( 'ID' => $home_id, 'post_content' => $content, 'post_status' => 'publish' ) );
    echo "home page updated id=$home_id\n";
}

update_option( 'show_on_front', 'page' );
update_option( 'page_on_front', $home_id );
echo "front page set to Home (id=$home_id): " . get_permalink( $home_id ) . "\n";
echo "categories: wp-corekit=$corekit_url acf-craftstudio=$acfcs_url\n";
echo "done\n";
