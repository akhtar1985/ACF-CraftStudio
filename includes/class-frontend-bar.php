<?php
/**
 * Admin-only frontend dev bar.
 *
 * @package ACF_CraftStudio
 */
if (!defined('ABSPATH')) { exit; }

class ACFCS_Frontend_Bar {
    private $plugin;
    private $settings;

    public function __construct($plugin){
        $this->plugin=$plugin;
        $this->settings=function_exists('get_option')?wp_parse_args((array)get_option('acfcs_settings',array()),ACFCS_Plugin::default_settings()):ACFCS_Plugin::default_settings();

        // NOTE: do NOT call current_user_can() here — plugin files load before
        // pluggable.php (wp_get_current_user), so capability checks must run
        // inside later hooks (enqueue/render/ajax).
        add_action('wp_enqueue_scripts',array($this,'enqueue'));
        add_action('wp_footer',array($this,'render'),100);
        add_action('wp_ajax_acfcs_devbar_state',array($this,'ajax_state'));
        add_filter('template_include',array($this,'capture_template'),1);
        // Real per-request template-part tracking: locate_template() (used by
        // get_template_part(), get_header(), get_footer(), …) passes every
        // resolved path through the located_template filter.
        add_filter('located_template',array($this,'capture_located'),10,1);
    }

    public function capture_located($located){
        if(!$located || !is_string($located)) return $located;
        if(is_admin() || empty($this->settings['enable_dev_bar'])) return $located;
        if(!current_user_can('manage_options')) return $located;

        $path = str_replace(trailingslashit(wp_normalize_path(ABSPATH)),'',wp_normalize_path($located));
        // Only theme/plugin template files are interesting for the dev bar.
        if($path === $located && false === strpos($located,'/themes/') && false === strpos($located,'/plugins/')) {
            return $located;
        }
        if(!in_array($path,$this->captured['parts'],true) && count($this->captured['parts']) < 50){
            $this->captured['parts'][] = $path;
        }
        return $located;
    }

    private function can_show(){
        if(is_admin()) return false;
        if(empty($this->settings['enable_dev_bar'])) return false;
        return current_user_can('manage_options');
    }

    private $captured=array('template'=>'','parts'=>array(),'time'=>0);

    public function enqueue(){
        if(!$this->can_show()) return;
        wp_enqueue_style('acfcs-dev-bar',ACFCS_URL.'public/assets/dev-bar.css',array(),ACFCS_VERSION);
        wp_enqueue_script('acfcs-dev-bar',ACFCS_URL.'public/assets/dev-bar.js',array(),ACFCS_VERSION,true);
        wp_localize_script('acfcs-dev-bar','acfcsDevBar',array(
            'ajaxUrl'=>admin_url('admin-ajax.php'),
            'nonce'=>wp_create_nonce('acfcs_devbar'),
            'open'=> (bool)get_user_meta(get_current_user_id(),'acfcs_dev_bar_open',true),
            'tab'=> get_user_meta(get_current_user_id(),'acfcs_dev_bar_tab',true) ?: 'template',
        ));
    }

    public function capture_template($template){
        $this->captured['template']=wp_normalize_path((string)$template);
        // best-effort: derive template hierarchy label
        return $template;
    }

    /**
     * Main-query details for the Query tab.
     *
     * @return array
     */
    private function main_query_meta(){
        global $wp_query, $wpdb;
        $qv=($wp_query&&isset($wp_query->query_vars))?(array)$wp_query->query_vars:array();
        $clean=array();
        foreach($qv as $k=>$val){
            if(''===$val||null===$val||false===$val||is_array($val)&&empty($val)) continue;
            if(is_array($val)||is_object($val)) $val=implode(',',array_map('strval',(array)$val));
            $clean[$k]=(string)$val;
        }
        $vars=array();
        foreach($clean as $k=>$val){ $vars[]=$k.'='.$val; }
        $db_elapsed = '—';
        if ( defined( 'SAVEQUERIES' ) && SAVEQUERIES && isset( $wpdb->queries ) && is_array( $wpdb->queries ) && ! empty( $wpdb->queries ) ) {
            $sum = 0.0;
            foreach ( $wpdb->queries as $q_entry ) {
                if ( is_array( $q_entry ) && isset( $q_entry[1] ) ) {
                    $sum += (float) $q_entry[1];
                }
            }
            $db_elapsed = number_format_i18n( $sum * 1000, 2 ) . ' ms';
        }
        return array(
            'vars'=>!empty($vars)?implode('&',$vars):'(default)',
            'found_posts'=>(int)($wp_query->found_posts??0),
            'max_num_pages'=>(int)($wp_query->max_num_pages??0),
            'post_count'=>(int)($wp_query->post_count??0),
            'per_page'=>(int)get_option('posts_per_page'),
            'elapsed'=>$db_elapsed,
            'rows'=>(int)($wp_query->post_count??0),
        );
    }

    private function hierarchy(){
        $out=array();
        if(is_front_page()) $out[]='front-page.php';
        if(is_home()) $out[]='home.php';
        if(is_singular()){ $t=get_post_type(); $out[]='single-'.$t.'.php'; $out[]='single.php'; $tt=get_page_template_slug(); if($tt) $out[]='page template: '.$tt; $out[]='page.php'; $out[]='singular.php'; }
        if(is_archive()){
            if(is_category()){ $qo=get_queried_object(); if($qo && isset($qo->slug)) $out[]='category-'.$qo->slug.'.php'; }
            if(is_tag()) $out[]='tag.php';
            if(is_post_type_archive()){ $ptv=get_query_var('post_type'); $pt_slug=is_array($ptv)?(string)reset($ptv):(string)$ptv; if(''!==$pt_slug) $out[]='archive-'.$pt_slug.'.php'; }
            $out[]='archive.php';
        }
        if(is_search()) $out[]='search.php';
        if(is_404()) $out[]='404.php';
        // conditional tags that fired
        foreach(array('is_front_page','is_home','is_singular','is_archive','is_search','is_404') as $f){ if(function_exists($f)&&$f()) $out[]='✓ '.$f.'()'; }
        return array_unique($out);
    }

    private function parts(){
        // Captured live via the located_template filter during this request
        // (renamed to relative paths). Falls back to locate_template probes
        // for parts loaded after wp_footer, if nothing was captured.
        $parts = array_values((array)$this->captured['parts']);
        if(empty($parts)){
            $cands=array('header.php','footer.php','sidebar.php','template-parts/content.php','index.php');
            foreach($cands as $c){ $p=locate_template($c); if($p) $parts[]=str_replace(trailingslashit(wp_normalize_path(ABSPATH)),'',wp_normalize_path($p)); }
        }
        if($this->captured['template']) $parts[]='RESOLVED: '.str_replace(trailingslashit(wp_normalize_path(ABSPATH)),'',wp_normalize_path($this->captured['template']));
        return array_unique($parts);
    }

    private function local_size($src,$path_hint=''){
        if ('' !== (string)$path_hint && is_file((string)$path_hint)) return (int)filesize((string)$path_hint);
        if(''===(string)$src || !isset($this->plugin->assets) || !method_exists($this->plugin->assets,'url_to_path')) return 0;
        $path=$this->plugin->assets->url_to_path((string)$src);
        if (!$path || !is_file($path)) {
            // url_to_path() is theme-scoped; fall back to ABSPATH-relative (core/plugins).
            $url_path = wp_parse_url((string)$src, PHP_URL_PATH);
            if ($url_path) {
                $candidate = ABSPATH . ltrim($url_path, '/');
                if (is_file($candidate)) { $path = $candidate; }
            }
        }
        return ($path && is_file($path)) ? (int)filesize($path) : 0;
    }

    private function scripts(){
        $out=array();
        if(function_exists('wp_scripts')){ foreach(wp_scripts()->queue as $h){ $s=wp_scripts()->registered[$h]??null; $src=$s&&$s->src?$s->src:''; $spath=!empty($s->extra['path'])?$s->extra['path']:''; $out[]=array('handle'=>$h,'src'=>$src,'size'=>$this->local_size($src,$spath),'in_footer'=> isset($s->args) && is_array($s->args) && !empty($s->args['in_footer']),'strategy'=> (!empty($s->extra['strategy']) ? (string)$s->extra['strategy'] : ((isset($s->args) && is_array($s->args) && !empty($s->args['strategy'])) ? (string)$s->args['strategy'] : ''))); } }
        return $out;
    }
    private function styles(){
        $out=array();
        if(function_exists('wp_styles')){ foreach(wp_styles()->queue as $h){ $s=wp_styles()->registered[$h]??null; $src=$s&&$s->src?$s->src:''; $spath=!empty($s->extra['path'])?$s->extra['path']:''; $out[]=array('handle'=>$h,'src'=>$src,'size'=>$this->local_size($src,$spath)); } }
        return $out;
    }

    public function ajax_state(){
        check_ajax_referer('acfcs_devbar','nonce');
        if(!current_user_can('manage_options')) wp_send_json_error(array('m'=>'forbidden'),403);
        $uid=get_current_user_id();
        update_user_meta($uid,'acfcs_dev_bar_open', isset($_POST['open'])?(int)$_POST['open']:0);
        if(isset($_POST['tab'])) update_user_meta($uid,'acfcs_dev_bar_tab',sanitize_key(wp_unslash($_POST['tab'])));
        wp_send_json_success();
    }

    public function render(){
        if(!$this->can_show()) return;
        // "Show query summary in Dev Bar" — when off, query/page-time hints are
        // hidden and never measured (get_num_queries() is still never deferred).
        $query_meta = ! empty( $this->settings['dev_bar_queries'] ) ? $this->main_query_meta() : null;
        $queries = $query_meta ? (int) get_num_queries() : 0;
        $time = function_exists('timer_stop') ? timer_stop() : '';
        $hier=$this->hierarchy(); $parts=$this->parts(); $scripts=$this->scripts(); $styles=$this->styles();
        $rest_info=array('count'=>0,'namespaces'=>array(),'url'=>'','prefix'=>'wp-json','is_request'=>false);
        try {
            if(function_exists('rest_get_url_prefix')) $rest_info['prefix']=rest_get_url_prefix();
            if(function_exists('get_rest_url')) $rest_info['url']=get_rest_url();
            $rest_info['is_request']=defined('REST_REQUEST')&&REST_REQUEST;
            $acfcs_rest_ns=get_transient('acfcs_rest_ns');
            if(false===$acfcs_rest_ns){
                $acfcs_rest_ns=array('count'=>0,'namespaces'=>array());
                if(function_exists('rest_get_server')){
                    $acfcs_routes=rest_get_server()->get_routes();
                    $acfcs_rest_ns['count']=is_array($acfcs_routes)?count($acfcs_routes):0;
                    $acfcs_ns_set=array();
                    if(is_array($acfcs_routes)){ foreach(array_keys($acfcs_routes) as $acfcs_rk){ $acfcs_segs=explode('/',trim((string)$acfcs_rk,'/')); if(!empty($acfcs_segs[0])) $acfcs_ns_set[$acfcs_segs[0]]=true; } }
                    $acfcs_ns_list=array_keys($acfcs_ns_set); sort($acfcs_ns_list);
                    $acfcs_rest_ns['namespaces']=$acfcs_ns_list;
                }
                set_transient('acfcs_rest_ns',$acfcs_rest_ns,HOUR_IN_SECONDS);
            }
            if(is_array($acfcs_rest_ns)){ $rest_info['count']=(int)($acfcs_rest_ns['count']??0); $rest_info['namespaces']=(array)($acfcs_rest_ns['namespaces']??array()); }
        } catch(Throwable $acfcs_rest_e) { /* REST info is best-effort */ }
        $post=get_post(); $pt=$post?get_post_type($post):'';
        $tpl=get_page_template_slug();
        $block_tpl=''; $block_parts=array();
        try {
            if(function_exists('wp_is_block_theme') && wp_is_block_theme() && function_exists('get_block_template')){
                $acfcs_candidates = array('index');
                if(is_front_page()) $acfcs_candidates = array('front-page', 'index');
                elseif(is_singular()){
                    $acfcs_page_tpl = get_page_template_slug();
                    $acfcs_candidates = ('page' === get_post_type())
                        ? array_filter(array($acfcs_page_tpl, 'page', 'index'))
                        : array_filter(array($acfcs_page_tpl, 'single-' . get_post_type(), 'single', 'index'));
                }
                elseif(is_archive()) $acfcs_candidates = array('archive', 'index');
                elseif(is_search()) $acfcs_candidates = array('search', 'index');
                elseif(is_404()) $acfcs_candidates = array('404', 'index');
                // Theme templates are registry-keyed as "theme-slug//slug" on
                // modern WP, so search the resolved list by suffix.
                $acfcs_bt = null;
                $acfcs_all = (array) get_block_templates();
                foreach ($acfcs_candidates as $acfcs_slug) {
                    foreach ($acfcs_all as $acfcs_cand) {
                        if ($acfcs_cand->slug === $acfcs_slug || substr($acfcs_cand->slug, -strlen('//' . $acfcs_slug)) === '//' . $acfcs_slug) { $acfcs_bt = $acfcs_cand; break 2; }
                    }
                }
                $block_tpl = $acfcs_bt ? ($acfcs_bt->slug . ' (' . $acfcs_bt->title . ')') : '';
                if($acfcs_bt && !empty($acfcs_bt->content) && function_exists('parse_blocks')){
                    $stack = parse_blocks($acfcs_bt->content);
                    while(!empty($stack)){
                        $blk = array_shift($stack); // queue: preserve document order
                        if(isset($blk['blockName']) && 'core/template-part' === $blk['blockName'] && !empty($blk['attrs']['slug'])){
                            $block_parts[] = (string) $blk['attrs']['slug'];
                        }
                        if(!empty($blk['innerBlocks']) && is_array($blk['innerBlocks'])){
                            foreach($blk['innerBlocks'] as $inner) $stack[] = $inner;
                        }
                    }
                    $block_parts = array_values(array_unique($block_parts));
                }
            }
        } catch (Throwable $acfcs_e) {
            $block_tpl = '';
        }
        // asset scan cached quickly (runtime duplicates only, no HTTP)
        $dups = method_exists($this->plugin->assets,'runtime_library_duplicates') ? $this->plugin->assets->runtime_library_duplicates() : array();
        $acfcs_local_bytes = 0;
        $acfcs_budget_bytes = (int) ($this->plugin->get_settings()['asset_size_budget_kb'] ?? 100) * KB_IN_BYTES;
        $acfcs_context_parts = array();
        if (is_front_page()) { $acfcs_context_parts[] = __('Front page','acf-craftstudio'); }
        if (is_singular()) { $acfcs_context_parts[] = __('Singular','acf-craftstudio'); }
        if (is_archive()) { $acfcs_context_parts[] = __('Archive','acf-craftstudio'); }
        if (is_search()) { $acfcs_context_parts[] = __('Search','acf-craftstudio'); }
        if (is_404()) { $acfcs_context_parts[] = __('404','acf-craftstudio'); }
        if (!is_front_page() && is_home()) { $acfcs_context_parts[] = __('Posts page','acf-craftstudio'); }
        $acfcs_context_line = $acfcs_context_parts ? implode(' · ', $acfcs_context_parts) : __('Index','acf-craftstudio');
        $acfcs_users_total = function_exists('count_users') ? (int) (count_users()['total_users'] ?? 0) : 0;
        if (!function_exists('get_plugins') && is_readable(ABSPATH . 'wp-admin/includes/plugin.php')) { require_once ABSPATH . 'wp-admin/includes/plugin.php'; }
        $acfcs_inactive_plugins = function_exists('get_plugins') ? max(0, count(get_plugins()) - count((array) get_option('active_plugins', array()))) : 0;
        $acfcs_qo = function_exists('get_queried_object') ? get_queried_object() : null;
        $acfcs_qo_line = '';
        if ($acfcs_qo instanceof WP_Post) { $acfcs_qo_line = 'post #' . $acfcs_qo->ID; }
        elseif ($acfcs_qo instanceof WP_Term) { $acfcs_qo_line = $acfcs_qo->taxonomy . ': ' . $acfcs_qo->name . ' (#' . $acfcs_qo->term_id . ')'; }
        elseif ($acfcs_qo instanceof WP_Post_Type) { $acfcs_qo_line = 'post type: ' . $acfcs_qo->label; }
        elseif ($acfcs_qo instanceof WP_User) { $acfcs_qo_line = 'author: ' . $acfcs_qo->display_name . ' (#' . $acfcs_qo->ID . ')'; }
        $acfcs_over_count = 0; $acfcs_largest_size = 0; $acfcs_largest_handle = '—';
        foreach (array_merge((array)$scripts,(array)$styles) as $acfcs_it) { $acfcs_sz_it = (int)($acfcs_it['size'] ?? 0); $acfcs_local_bytes += $acfcs_sz_it; if ($acfcs_sz_it > $acfcs_budget_bytes) { $acfcs_over_count++; } if ($acfcs_sz_it > $acfcs_largest_size) { $acfcs_largest_size = $acfcs_sz_it; $acfcs_largest_handle = (string)($acfcs_it['handle'] ?? ''); } }
        $acfcs_report_scripts = array();
        foreach (array_slice((array) $scripts, 0, 50) as $acfcs_s) {
            $acfcs_bits = array((string) ($acfcs_s['handle'] ?? ''));
            $acfcs_file = basename((string) wp_parse_url((string) ($acfcs_s['src'] ?? ''), PHP_URL_PATH));
            if ('' !== $acfcs_file) { $acfcs_bits[] = $acfcs_file; }
            if (!empty($acfcs_s['strategy'])) { $acfcs_bits[] = 'strategy:' . $acfcs_s['strategy']; }
            if (!empty($acfcs_s['in_footer'])) { $acfcs_bits[] = 'footer'; }
            $acfcs_report_scripts[] = implode(' ', $acfcs_bits);
        }
        $acfcs_report_styles = array();
        foreach (array_slice((array) $styles, 0, 50) as $acfcs_s) { $acfcs_report_styles[] = (string) ($acfcs_s['handle'] ?? ''); }
        $acfcs_report_dups = array();
        if (!empty($dups)) {
            foreach ($dups as $acfcs_d) { $acfcs_report_dups[] = ($acfcs_d['label'] ?? 'Duplicate') . ': ' . implode(', ', array_map('strval', (array) ($acfcs_d['matches'] ?? array()))); }
        }
        $acfcs_report_lines = array(
            'ACF CraftStudio Dev Bar diagnostics',
            'Generated: ' . gmdate('c'),
            'Plugin version: ' . (defined('ACFCS_VERSION') ? ACFCS_VERSION : ''),
            'WordPress: ' . get_bloginfo('version'),
            'Language: ' . get_bloginfo('language'),
            'Site title: ' . get_bloginfo('name'),
            'Tagline: ' . (get_bloginfo('description') ?: '—'),
            'Timezone: ' . wp_timezone_string(),
            'Date format: ' . get_option('date_format'),
            'Time format: ' . get_option('time_format'),
            'PHP: ' . PHP_VERSION,
            'User: ' . wp_get_current_user()->user_login,
            'Roles: ' . implode(', ', (array) wp_get_current_user()->roles),
            'PHP memory limit: ' . ini_get('memory_limit'),
            'Object cache: ' . (wp_using_ext_object_cache() ? 'on' : 'off'),
            'URL: ' . home_url(esc_url_raw(wp_unslash($_SERVER['REQUEST_URI'] ?? '/'))),
            'Theme: ' . get_stylesheet() . ' (parent: ' . get_template() . ') v' . wp_get_theme()->get('Version'),
            'Parent version: ' . (get_template() === get_stylesheet() ? '—' : (wp_get_theme(get_template())->get('Version') ?: '—')),
            'Active plugins: ' . count((array) get_option('active_plugins', array())),
            'Inactive plugins: ' . $acfcs_inactive_plugins,
            'Resolved template: ' . ($this->captured['template'] ? basename($this->captured['template']) : '—'),
            'Template file: ' . ($this->captured['template'] ? $this->plugin->assets->relative_theme_path($this->captured['template']) : '—'),
            'Post type: ' . ($pt ?: '—'),
            'Post: ' . ($post ? '#' . (int) $post->ID . ' ' . $post->post_title . ' (' . $pt . ', ' . $post->post_status . ')' : '—'),
            'Context: ' . $acfcs_context_line,
            'Queried: ' . ($acfcs_qo_line ?: '—'),
            'Page template: ' . ($tpl ?: '—'),
            'Block template: ' . ($block_tpl ?: '—'),
            'Template hierarchy: ' . (!empty($hier) ? implode(' > ', $hier) : '—'),
            'Template parts: ' . (!empty($parts) ? implode(', ', $parts) : '—'),
            'Block template parts: ' . (!empty($block_parts) ? implode(', ', $block_parts) : '—'),
            'Query summary: ' . ( $query_meta ? (int) $queries . ' queries' : 'off' ),
            'SAVEQUERIES: ' . ((defined('SAVEQUERIES') && SAVEQUERIES) ? 'on' : 'off'),
            'WP_DEBUG: ' . ((defined('WP_DEBUG') && WP_DEBUG) ? 'on' : 'off'),
            'Multisite: ' . (is_multisite() ? 'on' : 'off'),
            'WP_DEBUG_DISPLAY: ' . ((defined('WP_DEBUG_DISPLAY') && WP_DEBUG_DISPLAY) ? 'on' : 'off'),
            'WP_DEBUG_LOG: ' . ((defined('WP_DEBUG_LOG') && WP_DEBUG_LOG) ? (is_string(WP_DEBUG_LOG) ? WP_DEBUG_LOG : 'on') : 'off'),
            'Posts per page: ' . get_option('posts_per_page'),
            'Published posts: ' . (wp_count_posts('post')->publish ?? 0),
            'Published pages: ' . (wp_count_posts('page')->publish ?? 0),
            'Media attachments: ' . (wp_count_posts('attachment')->inherit ?? 0),
            'Categories: ' . (int) wp_count_terms('category'),
            'Tags: ' . (int) wp_count_terms('post_tag'),
            'Users: ' . $acfcs_users_total,
            'Approved comments: ' . (wp_count_comments()->approved ?? 0),
            'Pending comments: ' . (wp_count_comments()->moderation ?? 0),
            'Spam comments: ' . (wp_count_comments()->spam ?? 0),
            'Trashed comments: ' . (wp_count_comments()->trash ?? 0),
            'Total comments: ' . (wp_count_comments()->total_comments ?? 0),
            'Trashed posts: ' . (wp_count_posts('post')->trash ?? 0),
            'Draft posts: ' . (wp_count_posts('post')->draft ?? 0),
            'Private posts: ' . (wp_count_posts('post')->private ?? 0),
            'Pending posts: ' . (wp_count_posts('post')->pending ?? 0),
            'Future posts: ' . (wp_count_posts('post')->future ?? 0),
            'Auto-draft posts: ' . (wp_count_posts('post')->{'auto-draft'} ?? 0),
            'Draft pages: ' . (wp_count_posts('page')->draft ?? 0),
            'Private pages: ' . (wp_count_posts('page')->private ?? 0),
            'Trash pages: ' . (wp_count_posts('page')->trash ?? 0),
            'Future pages: ' . (wp_count_posts('page')->future ?? 0),
            'Auto-draft pages: ' . (wp_count_posts('page')->{'auto-draft'} ?? 0),
            'Pending pages: ' . (wp_count_posts('page')->pending ?? 0),
            'Total posts: ' . array_sum((array) wp_count_posts('post')),
            'Total pages: ' . array_sum((array) wp_count_posts('page')),
            'Page load: ' . (string) $time . ' s',
            'Memory peak: ' . size_format(function_exists('memory_get_peak_usage') ? memory_get_peak_usage() : 0),
            'Scripts (' . count($scripts) . '): ' . (!empty($acfcs_report_scripts) ? implode('; ', $acfcs_report_scripts) : '—'),
            'Styles (' . count($styles) . '): ' . (!empty($acfcs_report_styles) ? implode(', ', $acfcs_report_styles) : '—'),
            'Possible duplicate libraries: ' . (!empty($acfcs_report_dups) ? implode('; ', $acfcs_report_dups) : 'none'),
            'Asset budget: ' . (int) ($this->plugin->get_settings()['asset_size_budget_kb'] ?? 100) . ' KB per file',
            'Over-budget assets: ' . $acfcs_over_count,
            'Largest local asset: ' . $acfcs_largest_handle . ' (' . $this->plugin->assets->human_size($acfcs_largest_size) . ')',
            'Local enqueued bytes: ' . $acfcs_local_bytes . ' (' . $this->plugin->assets->human_size($acfcs_local_bytes) . ')',
            'REST routes: ' . (int) $rest_info['count'],
            'REST namespaces: ' . (!empty($rest_info['namespaces']) ? implode(', ', $rest_info['namespaces']) : '—'),
            'REST endpoint: ' . $rest_info['url'],
            'REST prefix: ' . $rest_info['prefix'],
            'REST request: ' . ($rest_info['is_request'] ? 'yes' : 'no'),
        );

        $acfcs_settings_now = $this->plugin->get_settings();
        $acfcs_pos          = isset( $acfcs_settings_now['dev_bar_position'] ) ? (string) $acfcs_settings_now['dev_bar_position'] : 'bottom-left';
        $acfcs_hide_mobile  = ! empty( $acfcs_settings_now['dev_bar_hide_mobile'] );
        $acfcs_body_classes = function_exists( 'get_body_class' ) ? get_body_class() : array();
        $acfcs_acf_groups   = array();
        $acfcs_acf_active   = function_exists( 'acf_get_field_groups' );
        if ( $acfcs_acf_active ) {
            $acfcs_filter_args = $post ? array( 'post_id' => (int) $post->ID ) : array();
            $acfcs_matched_groups = acf_get_field_groups( $acfcs_filter_args );
            foreach ( (array) $acfcs_matched_groups as $acfcs_mg ) {
                $acfcs_mfields = ( ! empty( $acfcs_mg['fields'] ) && is_array( $acfcs_mg['fields'] ) )
                    ? $acfcs_mg['fields']
                    : ( function_exists( 'acf_get_fields' ) ? (array) acf_get_fields( $acfcs_mg ) : array() );
                $acfcs_gid   = (int) ( $acfcs_mg['ID'] ?? 0 );
                $acfcs_acf_groups[] = array(
                    'key'      => (string) ( $acfcs_mg['key'] ?? '' ),
                    'title'    => (string) ( $acfcs_mg['title'] ?? '' ),
                    'count'    => is_array( $acfcs_mfields ) ? count( $acfcs_mfields ) : 0,
                    'local'    => ! empty( $acfcs_mg['local'] ) ? (string) $acfcs_mg['local'] : 'db',
                    'edit_url' => ( $acfcs_gid && current_user_can( 'manage_options' ) )
                        ? admin_url( 'post.php?post=' . $acfcs_gid . '&action=edit' )
                        : '',
                );
            }
        }
        $acfcs_json_dir_path = method_exists( $this->plugin, 'get_acf_json_dir' ) ? $this->plugin->get_acf_json_dir() : '';
        $acfcs_json_files    = ( $acfcs_json_dir_path && is_dir( $acfcs_json_dir_path ) ) ? count( (array) glob( str_replace( '\\', '/', $acfcs_json_dir_path ) . '/*.json' ) ) : 0;

        if ( $query_meta ) {
            $acfcs_report_lines = array_merge(
                $acfcs_report_lines,
                array(
                    'Main query: ' . $query_meta['vars'],
                    'Main query posts: ' . $query_meta['post_count'] . ' of ' . $query_meta['found_posts'],
                    'Main query pages: ' . $query_meta['max_num_pages'],
                )
            );
        }
        $acfcs_report_lines[] = 'Body classes: ' . ( ! empty( $acfcs_body_classes ) ? implode( ' ', $acfcs_body_classes ) : '—' );
        $acfcs_report_lines[] = 'ACF groups matched: ' . count( $acfcs_acf_groups ) . ' (acf-json files: ' . $acfcs_json_files . ')';
        ?>
<div id="acfcs-devbar" class="acfcs-devbar acfcs-devbar--<?php echo esc_attr( $acfcs_pos ); ?><?php echo $acfcs_hide_mobile ? ' acfcs-devbar--hide-mobile' : ''; ?>" data-open="<?php echo esc_attr(get_user_meta(get_current_user_id(),'acfcs_dev_bar_open',true)?'1':'0'); ?>">
  <button type="button" class="acfcs-devbar-toggle" aria-expanded="false">
    <span class="acfcs-devbar-badge">ACF CraftStudio</span>
    <span><?php echo esc_html($this->captured['template'] ? basename($this->captured['template']) : __('Dev Bar','acf-craftstudio')); ?></span>
    <span class="acfcs-devbar-meta"><?php echo $query_meta ? esc_html(sprintf(/* translators: 1: number, 2: text */ __('%1$d queries · %2$s s','acf-craftstudio'), (int)$queries, (string)$time)) : esc_html($this->captured['template'] ? __('Template inspector','acf-craftstudio') : __('Dev Bar','acf-craftstudio')); ?></span>
  </button>
  <div class="acfcs-devbar-panel" hidden>
    <div class="acfcs-devbar-tabs" role="tablist" aria-label="<?php esc_attr_e('Dev Bar sections','acf-craftstudio'); ?>">
      <button type="button" id="acfcs-tab-btn-template" data-tab="template" role="tab" aria-controls="acfcs-panel-template" aria-selected="true"><?php esc_html_e('Template','acf-craftstudio'); ?></button>
      <button type="button" id="acfcs-tab-btn-assets" data-tab="assets" role="tab" aria-controls="acfcs-panel-assets" aria-selected="false" tabindex="-1"><?php esc_html_e('Assets','acf-craftstudio'); ?></button>
      <button type="button" id="acfcs-tab-btn-query" data-tab="query" role="tab" aria-controls="acfcs-panel-query" aria-selected="false" tabindex="-1"><?php esc_html_e('Query','acf-craftstudio'); ?></button>
      <button type="button" id="acfcs-tab-btn-acf" data-tab="acf" role="tab" aria-controls="acfcs-panel-acf" aria-selected="false" tabindex="-1"><?php esc_html_e('ACF','acf-craftstudio'); ?></button>
      <button type="button" id="acfcs-tab-btn-rest" data-tab="rest" role="tab" aria-controls="acfcs-panel-rest" aria-selected="false" tabindex="-1"><?php esc_html_e('REST','acf-craftstudio'); ?></button>
    </div>
    <div class="acfcs-devbar-actions">
      <button type="button" class="acfcs-devbar-copy" data-acfcs-copy-report><?php esc_html_e('Copy diagnostics report','acf-craftstudio'); ?></button>
      <span class="acfcs-devbar-copy-status" aria-live="polite"></span>
    </div>
    <textarea id="acfcs-devbar-report" class="acfcs-devbar-report-source" readonly aria-hidden="true"><?php echo esc_textarea(implode("\n", $acfcs_report_lines)); ?></textarea>
    <section id="acfcs-panel-template" data-panel="template" role="tabpanel" aria-labelledby="acfcs-tab-btn-template">
      <h3><?php esc_html_e('Template hierarchy','acf-craftstudio'); ?></h3>
      <ul><?php foreach($hier as $h) echo '<li><code>'.esc_html($h).'</code></li>'; ?></ul>
      <h3><?php esc_html_e('Resolved / template parts','acf-craftstudio'); ?></h3>
      <ul><?php foreach($parts as $p) echo '<li><code>'.esc_html($p).'</code></li>'; if(empty($parts)) echo '<li>'.esc_html__('None detected.','acf-craftstudio').'</li>'; ?></ul>
      <?php if(!empty($block_parts)): ?><h3><?php esc_html_e('Block template parts (this template)','acf-craftstudio'); ?></h3><ul><?php foreach($block_parts as $bp) echo '<li><code>'.esc_html($bp).'</code></li>'; ?></ul><?php endif; ?>
      <?php if(!empty($acfcs_body_classes)): ?><h3><?php esc_html_e('Body classes','acf-craftstudio'); ?></h3><p><code><?php echo esc_html(implode(' ', $acfcs_body_classes)); ?></code></p><?php endif; ?>
      <p><small><?php printf(/* translators: 1: text, 2: text */ esc_html__('Post type: %1$s · Page template: %2$s','acf-craftstudio'), esc_html($pt?:'—'), esc_html($tpl?:'—')); ?><?php if(''!==$block_tpl): ?><br><?php printf(/* translators: %s: text */ esc_html__('Block template: %s','acf-craftstudio'), esc_html($block_tpl)); ?><?php endif; ?><?php if($post): ?><br><?php printf(/* translators: 1: number, 2: text, 3: text, 4: text */ esc_html__('Post: #%1$d %2$s (%3$s, %4$s)','acf-craftstudio'), (int)$post->ID, esc_html($post->post_title), esc_html($pt), esc_html($post->post_status)); ?><?php endif; ?><br><?php $acfcs_theme=wp_get_theme(); printf(/* translators: 1: text, 2: text, 3: text */ esc_html__('Theme: %1$s (%2$s) v%3$s','acf-craftstudio'), esc_html($acfcs_theme->get('Name')), esc_html(get_stylesheet()), esc_html($acfcs_theme->get('Version') ?: '—')); ?><?php if(get_template() !== get_stylesheet()): $acfcs_parent_theme=wp_get_theme(get_template()); ?><br><?php printf(/* translators: 1: text, 2: text, 3: text */ esc_html__('Parent theme: %1$s (%2$s) v%3$s','acf-craftstudio'), esc_html($acfcs_parent_theme->get('Name')), esc_html(get_template()), esc_html($acfcs_parent_theme->get('Version') ?: '—')); ?><?php endif; ?><br><?php printf(/* translators: %s: text */ esc_html__('Active plugins: %s','acf-craftstudio'), esc_html((string)count((array)get_option('active_plugins', array())))); ?><br><?php printf(/* translators: %s: text */ esc_html__('Language: %s','acf-craftstudio'), esc_html(get_bloginfo('language'))); ?><?php if(!empty($this->captured['template'])): ?><br><?php printf(/* translators: %s: text */ esc_html__('Template file: %s','acf-craftstudio'), esc_html($this->plugin->assets->relative_theme_path($this->captured['template']))); ?><?php endif; ?><br><?php printf(/* translators: %s: text */ esc_html__('Context: %s','acf-craftstudio'), esc_html($acfcs_context_line)); ?><?php if(''!==$acfcs_qo_line): ?><br><?php printf(/* translators: %s: text */ esc_html__('Queried: %s','acf-craftstudio'), esc_html($acfcs_qo_line)); ?><?php endif; ?><br><?php printf(/* translators: %s: text */ esc_html__('Timezone: %s','acf-craftstudio'), esc_html(wp_timezone_string())); ?><br><?php printf(/* translators: %s: text */ esc_html__('Date format: %s','acf-craftstudio'), esc_html((string)get_option('date_format'))); ?><br><?php printf(/* translators: %s: text */ esc_html__('Time format: %s','acf-craftstudio'), esc_html((string)get_option('time_format'))); ?><br><?php printf(/* translators: %s: text */ esc_html__('Site title: %s','acf-craftstudio'), esc_html(get_bloginfo('name'))); ?><br><?php printf(/* translators: %s: text */ esc_html__('Tagline: %s','acf-craftstudio'), esc_html(get_bloginfo('description') ?: '—')); ?></small></p>
    </section>
    <section id="acfcs-panel-assets" data-panel="assets" role="tabpanel" aria-labelledby="acfcs-tab-btn-assets" hidden>
      <h3><?php esc_html_e('Enqueued scripts','acf-craftstudio'); ?> (<?php echo esc_html((string)count($scripts)); ?>)</h3>
      <ul><?php foreach(array_slice($scripts,0,30) as $s) echo '<li><code>'.esc_html($s['handle']).'</code> '.esc_html(basename((string)wp_parse_url($s['src'],PHP_URL_PATH))).(!empty($s['strategy'])?' <em>'.esc_html($s['strategy']).'</em>':'').($s['in_footer']?' <em>footer</em>':'').(!empty($s['size'])?' <em>'.esc_html($this->plugin->assets->human_size($s['size'])).'</em>':'').(!empty($s['size']) && $s['size'] > $acfcs_budget_bytes ? ' <span class="acfcs-devbar-over">'.esc_html__('over budget','acf-craftstudio').'</span>' : '').'</li>'; ?></ul>
      <h3><?php esc_html_e('Enqueued styles','acf-craftstudio'); ?> (<?php echo esc_html((string)count($styles)); ?>)</h3>
      <ul><?php foreach(array_slice($styles,0,30) as $s) echo '<li><code>'.esc_html($s['handle']).'</code>'.(!empty($s['src'])?' '.esc_html(basename((string)wp_parse_url($s['src'],PHP_URL_PATH))):'').(!empty($s['size'])?' <em>'.esc_html($this->plugin->assets->human_size($s['size'])).'</em>':'').(!empty($s['size']) && $s['size'] > $acfcs_budget_bytes ? ' <span class="acfcs-devbar-over">'.esc_html__('over budget','acf-craftstudio').'</span>' : '').'</li>'; ?></ul>
      <p><small><?php printf(/* translators: 1: text */ esc_html__('Local enqueued total: %1$s (scripts+styles on disk).','acf-craftstudio'), esc_html($this->plugin->assets->human_size($acfcs_local_bytes))); ?></small></p>
      <p><small><?php printf(/* translators: 1: text, 2: text */ esc_html__('Largest local asset: %1$s (%2$s).','acf-craftstudio'), esc_html($acfcs_largest_handle), esc_html($this->plugin->assets->human_size($acfcs_largest_size))); ?></small></p>
      <p><small><?php printf(/* translators: 1: text */ esc_html__('Size budget: %1$s KB per file (Settings → Asset Weight Check).','acf-craftstudio'), esc_html((string)($this->plugin->get_settings()['asset_size_budget_kb'] ?? 100))); ?></small></p>
      <?php if(!empty($dups)): ?><h3><?php esc_html_e('Possible duplicate libraries','acf-craftstudio'); ?></h3><ul><?php foreach($dups as $k=>$d) echo '<li><strong>'.esc_html($d['label']).':</strong> '.esc_html(implode(', ',$d['matches'])).'</li>'; ?></ul><?php endif; ?>
    </section>
    <section id="acfcs-panel-query" data-panel="query" role="tabpanel" aria-labelledby="acfcs-tab-btn-query" hidden>
      <?php if ( $query_meta ) : ?>
      <h3><?php esc_html_e( 'Timing', 'acf-craftstudio' ); ?></h3>
      <p><?php printf( /* translators: 1: number, 2: text, 3: text */ esc_html__( 'Queries: %1$d · Page load: %2$s s · Memory: %3$s', 'acf-craftstudio' ), (int) $queries, esc_html( (string) $time ), esc_html( size_format( function_exists( 'memory_get_peak_usage' ) ? memory_get_peak_usage() : 0 ) ) ); ?></p>
      <h3><?php esc_html_e( 'Main query', 'acf-craftstudio' ); ?></h3>
      <ul>
        <li><code><?php echo esc_html( $query_meta['vars'] ); ?></code></li>
        <li><?php printf( /* translators: 1: text, 2: text, 3: text, 4: text */ esc_html__( 'Posts: %1$s of %2$s found · %3$s page(s) · %4$s post(s) per page', 'acf-craftstudio' ), esc_html( (string) $query_meta['post_count'] ), esc_html( (string) $query_meta['found_posts'] ), esc_html( (string) $query_meta['max_num_pages'] ), esc_html( (string) $query_meta['per_page'] ) ); ?></li>
        <li><?php printf( /* translators: 1: text, 2: text */ esc_html__( 'DB query time (SAVEQUERIES): %1$s · Posts in query: %2$s', 'acf-craftstudio' ), esc_html( (string) $query_meta['elapsed'] ), esc_html( (string) $query_meta['rows'] ) ); ?></li>
      </ul>
      <?php else : ?>
      <p class="description"><?php esc_html_e( 'Query summary is turned off (Settings → Show query summary in Dev Bar).', 'acf-craftstudio' ); ?></p>
      <?php endif; ?>
      <p><small><?php printf(/* translators: %s: text */ esc_html__('PHP memory limit: %s','acf-craftstudio'), esc_html((string)ini_get('memory_limit'))); ?> · WP_DEBUG: <?php echo (defined('WP_DEBUG') && WP_DEBUG) ? esc_html__('on','acf-craftstudio') : esc_html__('off','acf-craftstudio'); ?></small></p>
      <p><small><?php printf(/* translators: %s: text */ esc_html__('SAVEQUERIES: %s','acf-craftstudio'), (defined('SAVEQUERIES') && SAVEQUERIES) ? esc_html__('on','acf-craftstudio') : esc_html__('off','acf-craftstudio')); ?></small></p>
      <p><small><?php esc_html_e('Enable SAVEQUERIES in wp-config.php for a full query log. Old vs refined for audit issues is in ACF CraftStudio → Code Auditor.','acf-craftstudio'); ?></small></p>
      <?php
      if ( $query_meta && defined( 'SAVEQUERIES' ) && SAVEQUERIES && isset( $GLOBALS['wpdb']->queries ) && is_array( $GLOBALS['wpdb']->queries ) && ! empty( $GLOBALS['wpdb']->queries ) ) :
          $all_qs    = $GLOBALS['wpdb']->queries;
          $sql_counts = array();
          foreach ( $all_qs as $q_row ) {
              if ( is_array( $q_row ) && isset( $q_row[0] ) ) {
                  $norm_sql = preg_replace( '/\s+/', ' ', trim( (string) $q_row[0] ) );
                  $sql_counts[ $norm_sql ] = ( $sql_counts[ $norm_sql ] ?? 0 ) + 1;
              }
          }
          $dup_queries = array_filter( $sql_counts, static function ( $cnt ) { return $cnt > 1; } );
          $qs = array_slice( $all_qs, -25 );
          ?>
          <?php if ( ! empty( $dup_queries ) ) : ?>
              <p><small class="acfcs-devbar-over"><?php printf( /* translators: %d: number */ esc_html__( 'Duplicate SQL queries detected: %d pattern(s)', 'acf-craftstudio' ), count( $dup_queries ) ); ?></small></p>
          <?php endif; ?>
          <h3><?php esc_html_e( 'Recent SQL queries (last 25)', 'acf-craftstudio' ); ?></h3>
          <ol class="acfcs-devbar-queries">
          <?php
          foreach ( $qs as $q_row ) :
              $sql_str  = is_array( $q_row ) ? (string) ( $q_row[0] ?? '' ) : (string) $q_row;
              $norm_sql = preg_replace( '/\s+/', ' ', trim( $sql_str ) );
              $ms       = ( is_array( $q_row ) && isset( $q_row[1] ) ) ? ( (float) $q_row[1] * 1000 ) : 0.0;
              $is_slow  = $ms >= 5.0;
              $is_dup_q = ( $sql_counts[ $norm_sql ] ?? 0 ) > 1;
              ?>
              <li<?php echo $is_slow ? ' class="acfcs-devbar-query-slow"' : ''; ?>>
                  <code><?php echo esc_html( mb_substr( $norm_sql, 0, 220 ) ); ?><?php echo strlen( $norm_sql ) > 220 ? '…' : ''; ?></code>
                  <em><?php echo esc_html( number_format_i18n( $ms, 2 ) ); ?> ms</em>
                  <?php if ( $is_slow ) : ?><span class="acfcs-devbar-over"><?php esc_html_e( 'slow', 'acf-craftstudio' ); ?></span><?php endif; ?>
                  <?php if ( $is_dup_q ) : ?><span class="acfcs-devbar-dup"><?php printf( /* translators: %d: number */ esc_html__( '×%d', 'acf-craftstudio' ), (int) $sql_counts[ $norm_sql ] ); ?></span><?php endif; ?>
              </li>
          <?php endforeach; ?>
          </ol>
      <?php endif; ?>
    </section>
    <section id="acfcs-panel-acf" data-panel="acf" role="tabpanel" aria-labelledby="acfcs-tab-btn-acf" hidden>
      <?php if ( ! $acfcs_acf_active ) : ?>
        <p class="description"><?php esc_html_e( 'Advanced Custom Fields is not active.', 'acf-craftstudio' ); ?></p>
      <?php else : ?>
        <p><?php printf( /* translators: 1: number, 2: number */ esc_html__( 'Matched field groups: %1$d · Theme acf-json files: %2$d', 'acf-craftstudio' ), count( $acfcs_acf_groups ), (int) $acfcs_json_files ); ?></p>
        <?php if ( empty( $acfcs_acf_groups ) ) : ?>
          <p class="description"><?php esc_html_e( 'No ACF field groups match the current post/screen.', 'acf-craftstudio' ); ?></p>
        <?php else : ?>
          <ul>
            <?php foreach ( $acfcs_acf_groups as $ag ) : ?>
              <li><strong><?php if ( ! empty( $ag['edit_url'] ) ) : ?><a href="<?php echo esc_url( $ag['edit_url'] ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $ag['title'] ); ?></a><?php else : ?><?php echo esc_html( $ag['title'] ); ?><?php endif; ?></strong> <code><?php echo esc_html( $ag['key'] ); ?></code> · <?php printf( /* translators: %d: number */ esc_html__( '%d fields', 'acf-craftstudio' ), (int) $ag['count'] ); ?> <em>(<?php echo esc_html( $ag['local'] ); ?>)</em></li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>
        <?php if ( $acfcs_json_dir_path ) : ?>
          <p><small><?php esc_html_e( 'Local JSON dir:', 'acf-craftstudio' ); ?> <code><?php echo esc_html( $this->plugin->assets->relative_theme_path( $acfcs_json_dir_path ) ); ?></code></small></p>
        <?php endif; ?>
      <?php endif; ?>
    </section>
    <section id="acfcs-panel-rest" data-panel="rest" role="tabpanel" aria-labelledby="acfcs-tab-btn-rest" hidden>
      <p><?php printf(/* translators: 1: number, 2: number, 3: text */ esc_html__('REST routes: %1$d · Namespaces: %2$d · Prefix: %3$s','acf-craftstudio'),(int)$rest_info['count'],count($rest_info['namespaces']),esc_html($rest_info['prefix'])); ?></p>
      <p><small><?php esc_html_e('Endpoint:','acf-craftstudio'); ?> <code><?php echo esc_html($rest_info['url']); ?></code><br>
      <?php echo $rest_info['is_request'] ? esc_html__('This is a REST API request.','acf-craftstudio') : esc_html__('This page is a normal request (not REST).','acf-craftstudio'); ?></small></p>
      <?php if(!empty($rest_info['namespaces'])): ?><h3><?php esc_html_e('Registered namespaces','acf-craftstudio'); ?></h3><ul><?php foreach(array_slice($rest_info['namespaces'],0,40) as $acfcs_ns) echo '<li><code>'.esc_html($acfcs_ns).'</code></li>'; ?></ul><?php endif; ?>
    </section>
  </div>
</div>
<?php
    }
}
