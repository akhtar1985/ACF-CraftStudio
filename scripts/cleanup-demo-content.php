<?php
/**
 * Remove imported demo content (pages/posts/categories) and build a clean
 * Primary menu for this plugin-showcase site. Everything goes to Trash
 * (recoverable) except empty categories, which are deleted.
 *
 * Keep: Home page, ACF CraftStudio hub page, Privacy Policy (WP system page),
 * the ACF CraftStudio announcement post, and the wp-corekit +
 * acf-craftstudio categories.
 *
 * Run with your Local PHP binary (see create-homepage.php for the pattern).
 */
define( 'WP_USE_THEMES', false );
$wp_load = 'E:/sitepath/app/public/wp-load.php';
if ( ! file_exists( $wp_load ) ) {
    fwrite( STDERR, "wp-load.php not found at $wp_load\n" );
    exit( 1 );
}
require $wp_load;

$keep_pages = array( 'home', 'acf-craftstudio', 'privacy-policy' );
$keep_posts = array( 'acf-craftstudio-release-notes' );
$keep_cats  = array( 'acf-craftstudio', 'wp-corekit', 'uncategorized' );

$trashed = 0;
foreach ( get_posts( array( 'post_type' => 'page', 'post_status' => 'any', 'numberposts' => -1 ) ) as $p ) {
    if ( in_array( $p->post_name, $keep_pages, true ) ) continue;
    if ( wp_trash_post( $p->ID ) ) { $trashed++; echo "trashed page: {$p->post_name}\n"; }
}
foreach ( get_posts( array( 'post_type' => 'post', 'post_status' => 'any', 'numberposts' => -1 ) ) as $p ) {
    if ( in_array( $p->post_name, $keep_posts, true ) ) continue;
    if ( wp_trash_post( $p->ID ) ) { $trashed++; echo "trashed post: {$p->post_name}\n"; }
}
echo "trashed total: $trashed\n";

foreach ( get_categories( array( 'hide_empty' => false ) ) as $cat ) {
    if ( in_array( $cat->slug, $keep_cats, true ) ) continue;
    $deleted = wp_delete_term( $cat->term_id, 'category' );
    echo 'category ', $cat->slug, ': ', ( is_wp_error( $deleted ) ? ('ERR ' . $deleted->get_error_message()) : 'deleted' ), "\n";
}

// Primary menu: Home, ACF CraftStudio page, plugin categories.
$menu = wp_get_nav_menu_object( 'primary' );
if ( ! $menu ) {
    $menu_id = wp_create_nav_menu( 'Primary' );
    if ( is_wp_error( $menu_id ) ) { fwrite( STDERR, 'Menu error: ' . $menu_id->get_error_message() . "\n" ); exit( 1 ); }
    $menu = get_term( $menu_id, 'nav_menu' );
    echo "menu created: Primary (id=$menu_id)\n";
} else {
    $menu_id = (int) $menu->term_id;
    foreach ( (array) wp_get_nav_menu_items( $menu_id ) as $item ) {
        wp_delete_post( $item->ID, true );
    }
    echo "menu cleared: Primary (id=$menu_id)\n";
}

$home = get_page_by_path( 'home' );
$hub  = get_page_by_path( 'acf-craftstudio' );
$cat_corekit = get_term_by( 'slug', 'wp-corekit', 'category' );
$cat_acfcs   = get_term_by( 'slug', 'acf-craftstudio', 'category' );

if ( $home ) wp_update_nav_menu_item( $menu_id, 0, array( 'menu-item-title' => 'Home', 'menu-item-object' => 'page', 'menu-item-object-id' => $home->ID, 'menu-item-type' => 'post_type', 'menu-item-status' => 'publish' ) );
if ( $hub ) wp_update_nav_menu_item( $menu_id, 0, array( 'menu-item-title' => 'ACF CraftStudio', 'menu-item-object' => 'page', 'menu-item-object-id' => $hub->ID, 'menu-item-type' => 'post_type', 'menu-item-status' => 'publish' ) );
if ( $cat_corekit ) wp_update_nav_menu_item( $menu_id, 0, array( 'menu-item-title' => 'WP CoreKit', 'menu-item-object' => 'category', 'menu-item-object-id' => $cat_corekit->term_id, 'menu-item-type' => 'taxonomy', 'menu-item-status' => 'publish' ) );
if ( $cat_acfcs ) wp_update_nav_menu_item( $menu_id, 0, array( 'menu-item-title' => 'ACF CraftStudio News', 'menu-item-object' => 'category', 'menu-item-object-id' => $cat_acfcs->term_id, 'menu-item-type' => 'taxonomy', 'menu-item-status' => 'publish' ) );

$locations = get_theme_mod( 'nav_menu_locations' );
if ( ! is_array( $locations ) ) $locations = array();
$locations['primary'] = $menu_id;
$locations['menu-1']  = $menu_id;
set_theme_mod( 'nav_menu_locations', $locations );

echo "menu rebuilt with Home / ACF CraftStudio / WP CoreKit / ACF CraftStudio News and assigned to primary locations\n";
echo "done\n";
