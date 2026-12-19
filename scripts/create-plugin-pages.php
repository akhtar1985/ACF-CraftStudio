<?php
/**
 * One-click setup: "ACF CraftStudio" category + hub page + announcement post,
 * and wires the CraftStudio Test Hero group to Pages with example values.
 *
 * Run with your Local PHP binary (needs mysqli extensions + your site's
 * MySQL port), e.g. from PowerShell in the plugin folder:
 *   & "C:\...\php.exe" -d extension_dir=C:\...\ext -d extension=mysqli -d extension=pdo_mysql -d mysqli.default_port=10008 scripts\create-plugin-pages.php
 *
 * Idempotent: existing category/page/post are reused, not duplicated.
 */
define( 'WP_USE_THEMES', false );
$wp_load = 'E:/sitepath/app/public/wp-load.php';
if ( ! file_exists( $wp_load ) ) {
    fwrite( STDERR, "wp-load.php not found at $wp_load — edit \$wp_load in this script for your path.\n" );
    exit( 1 );
}
require $wp_load;

// 1. Category -----------------------------------------------------------------
$term = get_term_by( 'slug', 'acf-craftstudio', 'category' );
if ( ! $term ) {
    $r = wp_insert_term( 'ACF CraftStudio', 'category', array(
        'slug'        => 'acf-craftstudio',
        'description' => 'Guides, releases and notes about the ACF CraftStudio WordPress plugin.',
    ) );
    if ( is_wp_error( $r ) ) {
        fwrite( STDERR, 'Category error: ' . $r->get_error_message() . "\n" );
        exit( 1 );
    }
    $term_id = (int) $r['term_id'];
    echo "category created id=$term_id\n";
} else {
    $term_id = (int) $term->term_id;
    echo "category exists id=$term_id\n";
}

// 2. Hub page ------------------------------------------------------------------
$page = get_page_by_path( 'acf-craftstudio' );
if ( ! $page ) {
    $content = "<!-- wp:heading --><h2>ACF CraftStudio</h2><!-- /wp:heading -->"
        . "<!-- wp:paragraph --><p>A developer toolkit for Advanced Custom Fields: theme and block scaffolding, conditional asset loading, escaped ACF code generation, a theme code/query auditor, and an admin-only frontend dev bar.</p><!-- /wp:paragraph -->"
        . "<!-- wp:heading --><h2>What it does</h2><!-- /wp:heading -->"
        . "<!-- wp:list --><ul><li>Starter / child theme generator and ACF block scaffolder (v3 block.json or classic template part)</li><li>Escaped get_field()/have_rows() template generation plus a static-HTML to ACF mapper with a full-width code editor</li><li>Smart Enqueue: duplicate-library guard, conditional loading, persistent asset rules, and a live frontend weight check</li><li>Code &amp; Query Auditor with token-based checks and side-by-side refined suggestions</li><li>Frontend Dev Bar for administrators (template, block template + parts, assets with strategies, queries)</li></ul><!-- /wp:list -->"
        . "<!-- wp:heading --><h2>Getting started</h2><!-- /wp:heading -->"
        . "<!-- wp:paragraph --><p>Open <strong>ACF CraftStudio</strong> in the admin menu (Overview &amp; Scaffolder, Assets &amp; JS Guard, ACF Code Builder, Code &amp; Query Auditor). The in-plugin <strong>Info &amp; Guide</strong> page documents every option with examples, and Zidan Select styles the admin inputs (searchable AJAX comboboxes, switches, radio pills, steppers).</p><!-- /wp:paragraph -->"
        . '<!-- wp:paragraph --><p>Releases and notes are filed under the <a href="' . esc_url( get_category_link( $term_id ) ) . '">ACF CraftStudio category</a>.</p><!-- /wp:paragraph -->';
    $pid = wp_insert_post( array(
        'post_type'    => 'page',
        'post_status'  => 'publish',
        'post_title'   => 'ACF CraftStudio',
        'post_name'    => 'acf-craftstudio',
        'post_content' => $content,
    ) );
    if ( is_wp_error( $pid ) ) {
        fwrite( STDERR, 'Page error: ' . $pid->get_error_message() . "\n" );
        exit( 1 );
    }
    echo "page created id=$pid url=" . get_permalink( $pid ) . "\n";
} else {
    $pid = (int) $page->ID;
    echo "page exists id=$pid\n";
}

// 3. Announcement post in the category ----------------------------------------
$existing = get_posts( array(
    'post_type'   => 'post',
    'name'        => 'acf-craftstudio-release-notes',
    'post_status' => 'any',
    'numberposts' => 1,
) );
if ( ! $existing ) {
    $post_content = '<p><strong>ACF CraftStudio</strong> is a developer toolkit for Advanced Custom Fields: scaffold themes and blocks, generate escaped ACF template code, load JS/CSS only where needed, audit theme queries before they hurt performance, and inspect any frontend page with the admin Dev Bar.</p>'
        . '<p>Start with the <a href="' . esc_url( get_permalink( $pid ) ) . '">ACF CraftStudio page</a>, then open the plugin in wp-admin and check <strong>Info &amp; Guide</strong> for an option-by-option tour with examples.</p>';
    $post_id = wp_insert_post( array(
        'post_type'    => 'post',
        'post_status'  => 'publish',
        'post_title'   => 'ACF CraftStudio — developer toolkit for ACF themes',
        'post_name'    => 'acf-craftstudio-release-notes',
        'post_content' => $post_content,
    ) );
    if ( is_wp_error( $post_id ) ) {
        fwrite( STDERR, 'Post error: ' . $post_id->get_error_message() . "\n" );
        exit( 1 );
    }
    wp_set_object_terms( $post_id, array( $term_id ), 'category' );
    echo "post created id=$post_id url=" . get_permalink( $post_id ) . "\n";
} else {
    echo "post exists id=" . $existing[0]->ID . "\n";
}

// 4. Wire Hero group to Pages + seed example values on the hub page -----------
if ( function_exists( 'acf_get_field_group' ) && function_exists( 'acf_update_field_group' ) ) {
    $group = acf_get_field_group( 'group_acfcs_test_hero' );
    if ( $group ) {
        $group['location'] = array(
            array(
                array(
                    'param'    => 'post_type',
                    'operator' => '==',
                    'value'    => 'page',
                ),
            ),
        );
        $updated = acf_update_field_group( $group );
        echo 'hero group location->pages: ' . ( is_wp_error( $updated ) ? ('ERR ' . $updated->get_error_message()) : 'ok' ) . "\n";

        update_field( 'heading', 'Build ACF themes faster', $pid );
        update_field( 'intro', 'This hero content is stored by the CraftStudio Test Hero field group — edit it on this page\'s edit screen.', $pid );
        update_field( 'button_link', array( 'title' => 'Open Info & Guide', 'url' => admin_url( 'admin.php?page=acfcs-info' ), 'target' => '' ), $pid );
        echo "seeded hero field values on page $pid\n";
    } else {
        echo "hero group not found (skipped location + seeding)\n";
    }
}

echo "done cat=$term_id page=$pid\n";
