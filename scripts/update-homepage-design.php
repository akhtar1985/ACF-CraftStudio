<?php
/**
 * Redesign the static front page ("Home") with plugin imagery.
 * Run with your Local PHP binary (see create-homepage.php for the pattern).
 * Idempotent: rewrites the Home page content and keeps it as the front page.
 */
define( 'WP_USE_THEMES', false );
$wp_load = 'E:/sitepath/app/public/wp-load.php';
if ( ! file_exists( $wp_load ) ) {
    fwrite( STDERR, "wp-load.php not found at $wp_load\n" );
    exit( 1 );
}
require $wp_load;

$home = get_page_by_path( 'home' );
if ( ! $home ) {
    fwrite( STDERR, "Home page not found — run create-homepage.php first.\n" );
    exit( 1 );
}

$plugin_file = dirname( __DIR__ ) . '/acf-craftstudio.php';
$shots       = plugins_url( 'screenshots/', $plugin_file );
$img_dash    = $shots . 'dashboard.png';
$img_enq     = $shots . 'smart-enqueue.png';
$img_gen     = $shots . 'acf-generator.png';

$cat_corekit = get_term_by( 'slug', 'wp-corekit', 'category' );
$cat_acfcs   = get_term_by( 'slug', 'acf-craftstudio', 'category' );
$hub         = get_page_by_path( 'acf-craftstudio' );
$corekit_url = $cat_corekit ? get_category_link( $cat_corekit->term_id ) : home_url( '/category/wp-corekit/' );
$acfcs_url   = $cat_acfcs ? get_category_link( $cat_acfcs->term_id ) : home_url( '/category/acf-craftstudio/' );
$hub_url     = $hub ? get_permalink( $hub ) : home_url( '/acf-craftstudio/' );

$content =
    // Hero (dark)
    '<!-- wp:group {"align":"full","style":{"color":{"background":"#141c26","text":"#ffffff"},"spacing":{"padding":{"top":"48px","bottom":"48px","left":"24px","right":"24px"}}}} -->'
    . '<div class="wp-block-group has-text-color has-background" style="background-color:#141c26;color:#ffffff;padding-top:48px;padding-bottom:48px;padding-left:24px;padding-right:24px">'
    . '<!-- wp:heading {"textAlign":"center"} --><h2 class="wp-block-heading has-text-align-center">Developer Tools for WordPress</h2><!-- /wp:heading -->'
    . '<!-- wp:paragraph {"align":"center"} --><p class="has-text-align-center">Two focused plugins, built and tested on this site. Each has its own category, guide pages, demos, and release notes — start with the plugin you need, then jump into wp-admin to see it work.</p><!-- /wp:paragraph -->'
    . '<!-- wp:buttons {"align":"center"} --><div class="wp-block-buttons has-text-align-center">'
    . '<!-- wp:button --><div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="' . esc_url( $corekit_url ) . '">Explore WP CoreKit</a></div><!-- /wp:button -->'
    . '<!-- wp:button --><div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="' . esc_url( $hub_url ) . '">Explore ACF CraftStudio</a></div><!-- /wp:button -->'
    . '</div><!-- /wp:buttons -->'
    . '</div><!-- /wp:group -->'
    // Plugin columns
    . '<!-- wp:columns -->'
    . '<div class="wp-block-columns"><!-- wp:column --><div class="wp-block-column">'
    . '<!-- wp:heading --><h2 class="wp-block-heading">WP CoreKit</h2><!-- /wp:heading -->'
    . '<!-- wp:paragraph --><p>Performance and security tooling for WordPress sites — asset controls, hardening options, and diagnostics, all managed from wp-admin.</p><!-- /wp:paragraph -->'
    . '<!-- wp:list --><ul><li>Guides and release notes live in the WP CoreKit category</li><li>Open its settings from the admin menu to configure it live</li><li>Demo posts and screenshots are filed there as they are published</li></ul><!-- /wp:list -->'
    . '<!-- wp:buttons --><div class="wp-block-buttons"><!-- wp:button --><div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="' . esc_url( $corekit_url ) . '">WP CoreKit category</a></div><!-- /wp:button --></div><!-- /wp:buttons -->'
    . '</div><!-- /wp:column -->'
    . '<!-- wp:column --><div class="wp-block-column">'
    . '<!-- wp:image {"sizeSlug":"large"} --><figure class="wp-block-image size-large"><img src="' . esc_url( $img_dash ) . '" alt="ACF CraftStudio Dashboard with health cards and theme/block generators"/></figure><!-- /wp:image -->'
    . '<!-- wp:heading --><h2 class="wp-block-heading">ACF CraftStudio</h2><!-- /wp:heading -->'
    . '<!-- wp:paragraph --><p>A developer toolkit for Advanced Custom Fields: scaffold themes and blocks, generate escaped ACF template code, load JS/CSS only where needed, audit queries, and inspect any page with the frontend Dev Bar.</p><!-- /wp:paragraph -->'
    . '<!-- wp:list --><ul><li>Starter/child theme and ACF block scaffolding</li><li>Smart Enqueue with duplicate guard and live weight check</li><li>Code &amp; Query Auditor with side-by-side refined code</li></ul><!-- /wp:list -->'
    . '<!-- wp:buttons --><div class="wp-block-buttons"><!-- wp:button --><div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="' . esc_url( $hub_url ) . '">ACF CraftStudio hub page</a></div><!-- /wp:button --><!-- wp:button {"className":"is-style-outline"} --><div class="wp-block-button is-style-outline"><a class="wp-block-button__link wp-element-button" href="' . esc_url( $acfcs_url ) . '">Release notes</a></div><!-- /wp:button --></div><!-- /wp:buttons -->'
    . '</div><!-- /wp:column -->'
    . '</div><!-- /wp:columns -->'
    // Gallery strip
    . '<!-- wp:heading --><h2 class="wp-block-heading">Inside ACF CraftStudio</h2><!-- /wp:heading -->'
    . '<!-- wp:columns -->'
    . '<div class="wp-block-columns">'
    . '<!-- wp:column --><div class="wp-block-column">'
    . '<!-- wp:image {"sizeSlug":"large"} --><figure class="wp-block-image size-large"><img src="' . esc_url( $img_enq ) . '" alt="Smart Enqueue inventory table with loading strategies and duplicate badges"/></figure><!-- /wp:image -->'
    . '<!-- wp:paragraph {"align":"center"} --><p class="has-text-align-center">Smart Enqueue — inventory, duplicate guard, live weight check</p><!-- /wp:paragraph -->'
    . '</div><!-- /wp:column -->'
    . '<!-- wp:column --><div class="wp-block-column">'
    . '<!-- wp:image {"sizeSlug":"large"} --><figure class="wp-block-image size-large"><img src="' . esc_url( $img_gen ) . '" alt="ACF Code Builder with HTML editor and generated escaped PHP"/></figure><!-- /wp:image -->'
    . '<!-- wp:paragraph {"align":"center"} --><p class="has-text-align-center">ACF Code Builder — field groups to escaped templates, HTML mapper</p><!-- /wp:paragraph -->'
    . '</div><!-- /wp:column -->'
    . '</div><!-- /wp:columns -->'
    // Organization note
    . '<!-- wp:heading --><h2 class="wp-block-heading">How this site is organized</h2><!-- /wp:heading -->'
    . '<!-- wp:paragraph --><p>Each plugin has its own <strong>category</strong> and hub page holding its guides, demos, and release notes. The header menu links the homepage, the ACF CraftStudio hub, and both plugin categories.</p><!-- /wp:paragraph -->';

$result = wp_update_post( array(
    'ID'           => $home->ID,
    'post_content' => $content,
    'post_status'  => 'publish',
) );
if ( is_wp_error( $result ) ) {
    fwrite( STDERR, 'Update error: ' . $result->get_error_message() . "\n" );
    exit( 1 );
}
update_option( 'show_on_front', 'page' );
update_option( 'page_on_front', $home->ID );
echo "homepage redesigned (id={$home->ID}) and set as front page: " . get_permalink( $home->ID ) . "\n";
echo "done\n";
