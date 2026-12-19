<?php
/**
 * Create the WP CoreKit hub page + announcement post (idempotent), and add
 * the hub page to the Primary menu after ACF CraftStudio. Companion to
 * create-homepage.php / create-plugin-pages.php for the second plugin
 * showcased on this site. Run with your Local PHP binary (see those scripts).
 */
define( 'WP_USE_THEMES', false );
$wp_load = 'E:/sitepath/app/public/wp-load.php';
if ( ! file_exists( $wp_load ) ) {
    fwrite( STDERR, "wp-load.php not found at $wp_load\n" );
    exit( 1 );
}
require $wp_load;

$cat = get_term_by( 'slug', 'wp-corekit', 'category' );
if ( ! $cat ) {
    $r = wp_insert_term( 'WP CoreKit', 'category', array(
        'slug'        => 'wp-corekit',
        'description' => 'Guides, releases and notes about the WP CoreKit WordPress plugin.',
    ) );
    if ( is_wp_error( $r ) ) { fwrite( STDERR, 'Category error: ' . $r->get_error_message() . "\n" ); exit( 1 ); }
    $cat_id = (int) $r['term_id'];
    echo "category created id=$cat_id\n";
} else {
    $cat_id = (int) $cat->term_id;
    echo "category exists id=$cat_id\n";
}

$settings_url = admin_url( 'options-general.php?page=wp-corekit' );
$page = get_page_by_path( 'wp-corekit' );
if ( ! $page ) {
    $content = "<!-- wp:heading --><h2>WP CoreKit</h2><!-- /wp:heading -->"
        . "<!-- wp:paragraph --><p>Optional, lightweight WordPress utilities — every feature is <strong>OFF by default</strong>, only enabled modules load, and there are no cron jobs, external requests, or tracking.</p><!-- /wp:paragraph -->"
        . "<!-- wp:heading --><h2>What it includes</h2><!-- /wp:heading -->"
        . "<!-- wp:list --><ul>"
        . "<li><strong>Content:</strong> disable comments, duplicate posts/pages, external links in new tabs, duplicate navigation menus, disable RSS/Atom feeds</li>"
        . "<li><strong>Performance:</strong> revision limits, Heartbeat control, emoji removal, frontend head cleanup, autosave interval, drag-and-drop ordering</li>"
        . "<li><strong>Admin experience:</strong> admin bar visibility, XML-RPC control, file editor lock, richer list-table columns, native ACF columns, publishing checklist, per-role menu/dashboard controls</li>"
        . "<li><strong>Security:</strong> custom login slug and login protection, REST API restriction, per-post-type editor control</li>"
        . "<li><strong>Tools:</strong> settings export/import, CSS/JS snippets with placement and per-page allowlist, activity log with retention</li>"
        . "</ul><!-- /wp:list -->"
        . "<!-- wp:heading --><h2>Getting started</h2><!-- /wp:heading -->"
        . '<!-- wp:paragraph --><p>Go to <a href="' . esc_url( $settings_url ) . '">Settings &gt; WP CoreKit</a> in wp-admin and enable only the modules you need — the settings screen uses module cards, group tabs, live search, and a sticky save bar.</p><!-- /wp:paragraph -->'
        . '<!-- wp:paragraph --><p>Releases and notes are filed under the <a href="' . esc_url( get_category_link( $cat_id ) ) . '">WP CoreKit category</a>.</p><!-- /wp:paragraph -->';
    $pid = wp_insert_post( array(
        'post_type'    => 'page',
        'post_status'  => 'publish',
        'post_title'   => 'WP CoreKit',
        'post_name'    => 'wp-corekit',
        'post_content' => $content,
    ) );
    if ( is_wp_error( $pid ) ) { fwrite( STDERR, 'Page error: ' . $pid->get_error_message() . "\n" ); exit( 1 ); }
    echo "page created id=$pid url=" . get_permalink( $pid ) . "\n";
} else {
    $pid = (int) $page->ID;
    echo "page exists id=$pid\n";
}

$existing = get_posts( array(
    'post_type'   => 'post',
    'name'        => 'wp-corekit-release-notes',
    'post_status' => 'any',
    'numberposts' => 1,
) );
if ( ! $existing ) {
    $post_content = '<p><strong>WP CoreKit</strong> is a small set of optional utilities built for shared hosting: every module is OFF until you turn it on, only enabled modules load, and settings live in a single option row.</p>'
        . '<p>Start with the <a href="' . esc_url( get_permalink( $pid ) ) . '">WP CoreKit page</a>, then open <a href="' . esc_url( $settings_url ) . '">Settings &gt; WP CoreKit</a> to enable the modules you need.</p>';
    $post_id = wp_insert_post( array(
        'post_type'    => 'post',
        'post_status'  => 'publish',
        'post_title'   => 'WP CoreKit — optional lightweight utilities for WordPress',
        'post_name'    => 'wp-corekit-release-notes',
        'post_content' => $post_content,
    ) );
    if ( is_wp_error( $post_id ) ) { fwrite( STDERR, 'Post error: ' . $post_id->get_error_message() . "\n" ); exit( 1 ); }
    wp_set_object_terms( $post_id, array( $cat_id ), 'category' );
    echo "post created id=$post_id url=" . get_permalink( $post_id ) . "\n";
} else {
    echo "post exists id=" . $existing[0]->ID . "\n";
}

// Add hub page to Primary menu (position 3) if not already present.
$menu = wp_get_nav_menu_object( 'primary' );
if ( $menu ) {
    $exists = false;
    foreach ( (array) wp_get_nav_menu_items( $menu->term_id ) as $item ) {
        if ( (int) $item->object_id === $pid && 'page' === $item->object ) { $exists = true; break; }
    }
    if ( ! $exists ) {
        wp_update_nav_menu_item( $menu->term_id, 0, array(
            'menu-item-title'     => 'WP CoreKit',
            'menu-item-object'    => 'page',
            'menu-item-object-id' => $pid,
            'menu-item-type'      => 'post_type',
            'menu-item-status'    => 'publish',
            'menu-item-position'  => 3,
        ) );
        echo "menu item added (position 3)\n";
    } else {
        echo "menu item already present\n";
    }
} else {
    echo "no primary menu found (skipped menu item)\n";
}

echo "done cat=$cat_id page=$pid\n";
