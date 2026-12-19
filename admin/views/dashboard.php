<?php
if (!defined('ABSPATH')) { exit; }
// View template: variables below are include-scope locals passed by the renderer, not globals.
// phpcs:ignoreFile WordPress.NamingConventions.PrefixAllGlobals

$notice=''; $result=null;
if (!empty($_POST['acfcs_action'])) {
    check_admin_referer('acfcs_dashboard');
    if (!current_user_can('manage_options')) wp_die(esc_html__('Forbidden.','acf-craftstudio'));
    $action=sanitize_key(wp_unslash($_POST['acfcs_action']));
    if ($action==='create_theme') {
        $result=$plugin->scaffolder->create_theme(array(
            'name'=>sanitize_text_field(wp_unslash($_POST['theme_name']??'')),
            'slug'=>sanitize_text_field(wp_unslash($_POST['theme_slug']??'')),
            'type'=>sanitize_key(wp_unslash($_POST['theme_type']??'starter')),
            'parent'=>sanitize_text_field(wp_unslash($_POST['theme_parent']??'')),
            'description'=>sanitize_text_field(wp_unslash($_POST['theme_desc']??'')),
            'author'=>sanitize_text_field(wp_unslash($_POST['theme_author']??'')),
            'author_uri'=>esc_url_raw(wp_unslash($_POST['theme_author_uri']??'')),
            'theme_uri'=>esc_url_raw(wp_unslash($_POST['theme_uri']??'')),
            'force'=>!empty($_POST['force']),
        ));
        $notice = is_wp_error($result) ? $result->get_error_message() : __('Theme created.','acf-craftstudio');
    } elseif ($action==='create_block') {
        $result=$plugin->scaffolder->scaffold_block(array(
            'slug'=>sanitize_text_field(wp_unslash($_POST['block_slug']??'')),
            'title'=>sanitize_text_field(wp_unslash($_POST['block_title']??'')),
            'description'=>sanitize_text_field(wp_unslash($_POST['block_desc']??'')),
            'category'=>sanitize_key(wp_unslash($_POST['block_category']??'design')),
            'icon'=>sanitize_key(wp_unslash($_POST['block_icon']??'block-default')),
            'fields'=>isset($_POST['block_fields'])?sanitize_textarea_field(wp_unslash($_POST['block_fields'])):'',
            'version'=>sanitize_key(wp_unslash($_POST['block_version']??'v3')),
            'force'=>!empty($_POST['force']),
        ));
        $notice = is_wp_error($result) ? $result->get_error_message() : __('Block scaffolded. Add the registration snippet below to functions.php.','acf-craftstudio');
        if(!is_wp_error($result) && !empty($_POST['block_json_sync'])){
            $jdir=$plugin->get_acf_json_dir();
            if($jdir){ wp_mkdir_p($jdir); $notice.=' '.sprintf(/* translators: %s: text */ __(' /acf-json/ ready: %s','acf-craftstudio'), $jdir); }
        }
        if(!is_wp_error($result) && !empty($_POST['append_registration'])){
            $version=sanitize_key(wp_unslash($_POST['block_version']??'v3'));
            if('v3'===$version && !empty($result['registration'])){
                $bname=$result['block_name']??('acfcs/'.sanitize_title(wp_unslash($_POST['block_slug']??'')));
                $fns=get_stylesheet_directory().'/functions.php';
                $existing=is_file($fns)?(string)file_get_contents($fns):'';
                $marker='// ACFCS-BLOCK-REG:'.$bname.':START';
                if(false!==strpos($existing,$marker)){
                    $notice.=' '.sprintf(/* translators: %s: text */ __('Registration for %s is already in functions.php.','acf-craftstudio'), $bname);
                } elseif(false!==@file_put_contents($fns,"\n".$marker."\n".$result['registration']."\n// ACFCS-BLOCK-REG:".$bname.":END\n",FILE_APPEND)){
                    $notice.=' '.sprintf(/* translators: %s: text */ __('Registration appended to functions.php (%s).','acf-craftstudio'), $bname);
                } else {
                    $notice.=' '.__('Could not append to functions.php (not writable?).','acf-craftstudio');
                }
            } else {
                $notice.=' '.__('Classic blocks are included with get_template_part() — snippet shown below instead of appending.','acf-craftstudio');
            }
        }
    } elseif ($action==='scaffold_pattern') {
        $result=$plugin->scaffolder->scaffold_pattern(array(
            'slug'=>sanitize_text_field(wp_unslash($_POST['pattern_slug']??'')),
            'title'=>sanitize_text_field(wp_unslash($_POST['pattern_title']??'')),
            'description'=>sanitize_text_field(wp_unslash($_POST['pattern_desc']??'')),
            'category'=>sanitize_key(wp_unslash($_POST['pattern_category']??'acf-craftstudio')),
            'preset'=>sanitize_key(wp_unslash($_POST['pattern_preset']??'hero')),
            // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- pattern content is raw block markup by design; escaped on render.
            'content'=>isset($_POST['pattern_content'])?wp_unslash($_POST['pattern_content']):'',
            'force'=>!empty($_POST['force']),
        ));
        $notice = is_wp_error($result) ? $result->get_error_message() : sprintf(/* translators: %s: text */ __('Pattern written to %s — auto-registered from patterns/ (block themes) or add register_block_pattern() on classic themes.','acf-craftstudio'), $result['pattern']);
    } elseif ($action==='ensure_json') {
        $dir=$plugin->get_acf_json_dir();
        if($dir){ wp_mkdir_p($dir); $notice=sprintf(/* translators: %s: text */ __('ACF JSON folder ready: %s','acf-craftstudio'), esc_html($dir)); } else $notice=__('Active theme is not writable; ACF JSON sync unavailable.','acf-craftstudio');
    } elseif ($action==='delete_generated') {
        $rel=isset($_POST['gen_file']) ? trim(sanitize_text_field(wp_unslash($_POST['gen_file'])), '/') : '';
        $allowed=array_column($plugin->scaffolder->generated_files(), 'path');
        if(in_array($rel, $allowed, true)){
            $target=$plugin->scaffolder->safe_theme_path($rel);
            $del=(''!==$target && is_file($target)) ? $plugin->scaffolder->delete_file($target) : new WP_Error('acfcs_missing', __('Could not delete that file.','acf-craftstudio'));
            if(true === $del){
                $notice=sprintf(/* translators: %s: text */ __('Deleted generated file: %s','acf-craftstudio'), $rel);
                if(preg_match('#^blocks/([^/]+)/(?:block\.json|render\.php)$#', $rel, $bm)){
                    $reg_name='acfcs/'.$bm[1];
                    if(in_array($reg_name, array_column($plugin->scaffolder->block_registrations(), 'name'), true)){
                        $rm=$plugin->scaffolder->remove_block_registration($reg_name);
                        if(is_wp_error($rm)){ $notice.=' '.$rm->get_error_message(); }
                        else { $notice.=' '.__('Its functions.php registration was also removed.','acf-craftstudio'); }
                    }
                }
            }
            else { $notice=is_wp_error($del)?$del->get_error_message():__('Could not delete that file.','acf-craftstudio'); $result=is_wp_error($del)?$del:new WP_Error('acfcs_delete_failed',$notice); }
        } else { $notice=__('That file is not in the generated-files list.','acf-craftstudio'); $result=new WP_Error('acfcs_not_listed',$notice); }
    } elseif ($action==='remove_block_registration') {
        $reg_name=sanitize_text_field(wp_unslash($_POST['block_name']??''));
        $rm=$plugin->scaffolder->remove_block_registration($reg_name);
        if(is_wp_error($rm)){ $notice=$rm->get_error_message(); $result=$rm; }
        else { $notice=sprintf(/* translators: %s: text */ __('Removed block registration from functions.php: %s','acf-craftstudio'), $reg_name); $result=true; }
    }
}
$themes=wp_get_themes(); $json_dir=$plugin->get_acf_json_dir();
// Health scans are cached briefly — two 100-file theme scans on every load is wasteful.
$health_cached=get_transient('acfcs_health_v1');
if(!is_array($health_cached) || !isset($health_cached['enqueue_calls'], $health_cached['issues'])){
    $health_scan=$plugin->assets->scan_theme(100);
    $health_audit=$plugin->auditor->scan_theme(100);
    $health_cached=array(
        'enqueue_calls'=>count($health_scan['items']),
        'issues'=>(int)($health_audit['summary']['critical']??0)+(int)($health_audit['summary']['warning']??0),
    );
    set_transient('acfcs_health_v1', $health_cached, 60);
}
$health_issues=$health_cached['issues'];
$acfcs_trend=$plugin->get_audit_trend();
$acfcs_trend_note='';
if(is_array($acfcs_trend) && isset($acfcs_trend['current']['total'],$acfcs_trend['previous']['total'],$acfcs_trend['current']['time'],$acfcs_trend['previous']['time'])){
    $acfcs_prev_ts=strtotime((string)$acfcs_trend['previous']['time']);
    $acfcs_trend_note=' · '.sprintf(/* translators: 1: number, 2: number, 3: text */ esc_html__('%1$d → %2$d vs %3$s','acf-craftstudio'),(int)$acfcs_trend['previous']['total'],(int)$acfcs_trend['current']['total'],$acfcs_prev_ts?esc_html(gmdate('M j',$acfcs_prev_ts)):esc_html__('last snapshot','acf-craftstudio'));
    // Rule-level deltas when snapshots carry top_rules (G3).
    $acfcs_cur_rules=isset($acfcs_trend['current']['top_rules'])&&is_array($acfcs_trend['current']['top_rules'])?$acfcs_trend['current']['top_rules']:array();
    $acfcs_prev_rules=isset($acfcs_trend['previous']['top_rules'])&&is_array($acfcs_trend['previous']['top_rules'])?$acfcs_trend['previous']['top_rules']:array();
    if(!empty($acfcs_cur_rules) && !empty($acfcs_prev_rules)){
        $acfcs_deltas=array();
        foreach($acfcs_cur_rules as $acfcs_r=>$acfcs_n){
            $acfcs_pn=(int)($acfcs_prev_rules[$acfcs_r]??0); $acfcs_n=(int)$acfcs_n;
            if($acfcs_n!==$acfcs_pn) $acfcs_deltas[]=$acfcs_r.($acfcs_n>$acfcs_pn?'↑':'↓');
        }
        foreach($acfcs_prev_rules as $acfcs_r=>$acfcs_pn){
            if(!isset($acfcs_cur_rules[$acfcs_r])) $acfcs_deltas[]=$acfcs_r.'↓';
        }
        if(!empty($acfcs_deltas)) $acfcs_trend_note.=' · '.esc_html(implode(', ',array_slice($acfcs_deltas,0,3)));
    }
}
$gen_files=$plugin->scaffolder->generated_files();
$acfcs_is_block_theme=function_exists('wp_is_block_theme') && wp_is_block_theme();
$block_regs=$plugin->scaffolder->block_registrations();
$budget_kb=(int)($plugin->get_settings()['asset_size_budget_kb']??100);
$acfcs_json_count=$json_dir&&is_dir($json_dir)?count((array)glob(str_replace('\\','/',$json_dir).'/*.json')):0;
if (!function_exists('get_plugins') && is_readable(ABSPATH . 'wp-admin/includes/plugin.php')) { require_once ABSPATH . 'wp-admin/includes/plugin.php'; }
$acfcs_inactive_plugins=function_exists('get_plugins') ? max(0, count(get_plugins()) - count((array)get_option('active_plugins', array()))) : 0;
$acfcs_checks=$plugin->system_checks();
$acfcs_rules_path=get_stylesheet_directory().'/inc/acfcs-asset-rules.php';
$acfcs_rules_count=null;
if(is_file($acfcs_rules_path)){ $acfcs_rules_head=@file_get_contents($acfcs_rules_path,false,null,0,512); if(is_string($acfcs_rules_head) && preg_match('/Rules:\s*(\d+)/',$acfcs_rules_head,$acfcs_rm)){ $acfcs_rules_count=(int)$acfcs_rm[1]; } }
$acfcs_rules_status=is_file($acfcs_rules_path)?sprintf(/* translators: 1: number */ esc_html__('%1$d active · inc/acfcs-asset-rules.php','acf-craftstudio'), esc_html((string)($acfcs_rules_count??0))):esc_html__('none saved','acf-craftstudio');
if(!function_exists('acf_get_setting')){ $kpi_acf_label=__('Inactive','acf-craftstudio'); $kpi_acf_note=__('Advanced Custom Fields is not active.','acf-craftstudio'); }
elseif(function_exists('acf_add_options_page')){ $kpi_acf_label=__('ACF PRO','acf-craftstudio'); $kpi_acf_note='v'.acf_get_setting('version'); }
else { $kpi_acf_label=__('ACF Free','acf-craftstudio'); $kpi_acf_note='v'.acf_get_setting('version'); }
?>
<div class="wrap acfcs-wrap tf-dev-wrap acfcs-page-dashboard">
<?php include __DIR__ . '/partials/header.php'; ?>
<div class="acfcs-layout"><?php include __DIR__ . '/partials/sidenav.php'; ?><div class="acfcs-main">
<h1><?php esc_html_e('ACF CraftStudio','acf-craftstudio'); ?> <span class="acfcs-ver"><?php echo esc_html(ACFCS_VERSION); ?></span></h1>
<p class="acfcs-lead"><?php esc_html_e('Scaffold themes, generate ACF template code and blocks, load assets only where they are used, and audit theme queries before they hurt Core Web Vitals.','acf-craftstudio'); ?></p>
<div class="acfcs-kpi-grid">
  <a class="acfcs-kpi" href="<?php echo esc_url(admin_url('themes.php')); ?>"><span class="dashicons dashicons-admin-appearance"></span><span class="acfcs-kpi-label"><?php esc_html_e('Active Theme','acf-craftstudio'); ?></span><span class="acfcs-kpi-value"><?php echo esc_html(wp_get_theme()->get('Name')); ?></span><span class="acfcs-kpi-note"><code><?php echo esc_html(get_stylesheet()); ?></code> · <?php echo esc_html(wp_get_theme()->get('TextDomain') ?: get_stylesheet()); ?></span></a>
  <a class="acfcs-kpi" href="<?php echo esc_url(admin_url('admin.php?page=acfcs-info')); ?>"><span class="dashicons dashicons-editor-code"></span><span class="acfcs-kpi-label"><?php esc_html_e('ACF Status','acf-craftstudio'); ?></span><span class="acfcs-kpi-value"><?php echo esc_html($kpi_acf_label); ?></span><span class="acfcs-kpi-note"><?php echo esc_html($kpi_acf_note); ?></span></a>
  <a class="acfcs-kpi" href="<?php echo esc_url(admin_url('admin.php?page=acfcs-enqueue')); ?>"><span class="dashicons dashicons-performance"></span><span class="acfcs-kpi-label"><?php esc_html_e('Scripts Scanned','acf-craftstudio'); ?></span><span class="acfcs-kpi-value"><?php echo esc_html((string)$health_cached['enqueue_calls']); ?></span><span class="acfcs-kpi-note"><?php esc_html_e('enqueue calls in active theme','acf-craftstudio'); ?></span></a>
  <a class="acfcs-kpi" href="<?php echo esc_url(admin_url('admin.php?page=acfcs-auditor')); ?>"><span class="dashicons dashicons-search"></span><span class="acfcs-kpi-label"><?php esc_html_e('Audit Issues Found','acf-craftstudio'); ?></span><span class="acfcs-kpi-value"><?php echo esc_html((string)$health_issues); ?></span><span class="acfcs-kpi-note"><?php printf(/* translators: %s: text */ esc_html__('%s DB queries on this page','acf-craftstudio'), esc_html((string)(function_exists('get_num_queries') ? get_num_queries() : 0))); ?><?php echo esc_html($acfcs_trend_note); ?></span></a>
  <a class="acfcs-kpi" href="<?php echo esc_url(admin_url('admin.php?page=acf-craftstudio#acfcs-generated-files')); ?>"><span class="dashicons dashicons-media-document"></span><span class="acfcs-kpi-label"><?php esc_html_e('Generated Files','acf-craftstudio'); ?></span><span class="acfcs-kpi-value"><?php echo esc_html((string)count($gen_files)); ?></span><span class="acfcs-kpi-note"><?php esc_html_e('in active theme','acf-craftstudio'); ?></span></a>
  <a class="acfcs-kpi" href="<?php echo esc_url(admin_url('admin.php?page=acfcs-settings')); ?>"><span class="dashicons dashicons-dashboard"></span><span class="acfcs-kpi-label"><?php esc_html_e('Asset Budget','acf-craftstudio'); ?></span><span class="acfcs-kpi-value"><?php echo esc_html((string)$budget_kb); ?> KB</span><span class="acfcs-kpi-note"><?php esc_html_e('weight-check flag threshold','acf-craftstudio'); ?></span></a>
  </div>
<?php if($notice): ?><div class="notice <?php echo is_wp_error($result)?'notice-error':'notice-success'; ?> is-dismissible"><p><?php echo esc_html($notice); ?></p></div><?php endif; ?>
<div class="acfcs-grid">
  <div class="acfcs-card">
    <div class="acfcs-card-head"><span class="acfcs-icon-badge"><span class="dashicons dashicons-dashboard"></span></span><div><h2><?php esc_html_e('Environment','acf-craftstudio'); ?></h2></div></div>
    <details class="acfcs-env-details">
      <summary class="acfcs-env-summary"><?php esc_html_e('Environment details (click to expand)','acf-craftstudio'); ?></summary>
      <ul class="acfcs-list acfcs-env-list">
      <li class="acfcs-env-section"><?php esc_html_e('WordPress & Theme','acf-craftstudio'); ?></li>
      <li><strong><?php esc_html_e('WordPress','acf-craftstudio'); ?></strong> <?php echo esc_html(get_bloginfo('version')); ?></li>
      <li><strong><?php esc_html_e('Active theme','acf-craftstudio'); ?></strong> <?php echo esc_html(wp_get_theme()->get('Name')); ?> <code>(<?php echo esc_html(get_stylesheet()); ?>)</code></li>
      <li><strong><?php esc_html_e('Theme version','acf-craftstudio'); ?></strong> <?php echo esc_html(wp_get_theme()->get('Version') ?: '—'); ?></li>
      <li><strong><?php esc_html_e('Parent theme','acf-craftstudio'); ?></strong> <?php echo esc_html(get_template() === get_stylesheet() ? '—' : wp_get_theme(get_template())->get('Name') . ' (' . get_template() . ')'); ?></li>
      <li><strong><?php esc_html_e('Parent version','acf-craftstudio'); ?></strong> <?php echo esc_html(get_template() === get_stylesheet() ? '—' : (wp_get_theme(get_template())->get('Version') ?: '—')); ?></li>
      <li class="acfcs-env-section"><?php esc_html_e('Site','acf-craftstudio'); ?></li>
      <li><strong><?php esc_html_e('Site URL','acf-craftstudio'); ?></strong> <code><?php echo esc_html(home_url('/')); ?></code></li>
      <li><strong><?php esc_html_e('Admin URL','acf-craftstudio'); ?></strong> <code><?php echo esc_html(admin_url()); ?></code></li>
      <li><strong><?php esc_html_e('Site title','acf-craftstudio'); ?></strong> <?php echo esc_html(get_bloginfo('name')); ?></li>
      <li><strong><?php esc_html_e('Tagline','acf-craftstudio'); ?></strong> <?php echo esc_html(get_bloginfo('description') ?: '—'); ?></li>
      <li class="acfcs-env-section"><?php esc_html_e('Debug & Performance','acf-craftstudio'); ?></li>
      <li><strong>WP_DEBUG</strong> <?php echo (defined('WP_DEBUG') && WP_DEBUG) ? esc_html__('on','acf-craftstudio') : esc_html__('off','acf-craftstudio'); ?></li>
      <li><strong><?php esc_html_e('PHP max execution','acf-craftstudio'); ?></strong> <?php echo esc_html((string)ini_get('max_execution_time')); ?>s</li>
      <li><strong><?php esc_html_e('WP multisite','acf-craftstudio'); ?></strong> <?php echo is_multisite() ? esc_html__('on','acf-craftstudio') : esc_html__('off','acf-craftstudio'); ?></li>
      <li><strong><?php esc_html_e('Object cache','acf-craftstudio'); ?></strong> <?php echo wp_using_ext_object_cache() ? esc_html__('on','acf-craftstudio') : esc_html__('off','acf-craftstudio'); ?></li>
      <li><strong><?php esc_html_e('Page load','acf-craftstudio'); ?></strong> <?php echo esc_html(timer_stop()); ?>s</li>
      <li><strong><?php esc_html_e('Queries','acf-craftstudio'); ?></strong> <?php echo esc_html((string)get_num_queries()); ?></li>
      <li><strong><?php esc_html_e('Timezone','acf-craftstudio'); ?></strong> <?php echo esc_html(wp_timezone_string()); ?></li>
      <li><strong><?php esc_html_e('Date format','acf-craftstudio'); ?></strong> <?php echo esc_html((string)get_option('date_format')); ?></li>
      <li><strong><?php esc_html_e('Time format','acf-craftstudio'); ?></strong> <?php echo esc_html((string)get_option('time_format')); ?></li>
      <li><strong><?php esc_html_e('Current user','acf-craftstudio'); ?></strong> <?php echo esc_html(wp_get_current_user()->user_login . ' (' . implode(', ', (array) wp_get_current_user()->roles) . ')'); ?></li>
      <li><strong>SAVEQUERIES</strong> <?php echo (defined('SAVEQUERIES') && SAVEQUERIES) ? esc_html__('on','acf-craftstudio') : esc_html__('off','acf-craftstudio'); ?></li>
      <li><strong>WP_DEBUG_DISPLAY</strong> <?php echo (defined('WP_DEBUG_DISPLAY') && WP_DEBUG_DISPLAY) ? esc_html__('on','acf-craftstudio') : esc_html__('off','acf-craftstudio'); ?></li>
      <li><strong>WP_DEBUG_LOG</strong> <?php echo (!defined('WP_DEBUG_LOG') || !WP_DEBUG_LOG) ? esc_html__('off','acf-craftstudio') : esc_html(is_string(WP_DEBUG_LOG) ? WP_DEBUG_LOG : __('on','acf-craftstudio')); ?></li>
      <li><strong><?php esc_html_e('Posts per page','acf-craftstudio'); ?></strong> <?php echo esc_html((string)get_option('posts_per_page')); ?></li>
      <li><strong><?php esc_html_e('Default role','acf-craftstudio'); ?></strong> <?php echo esc_html((string)get_option('default_role')); ?></li>
      <li><strong><?php esc_html_e('WP environment','acf-craftstudio'); ?></strong> <?php echo esc_html(wp_get_environment_type()); ?></li>
      <li><strong><?php esc_html_e('Site language','acf-craftstudio'); ?></strong> <?php echo esc_html(get_bloginfo('language')); ?></li>
      <li class="acfcs-env-section"><?php esc_html_e('Content & Plugins','acf-craftstudio'); ?></li>
      <li><strong><?php esc_html_e('Active plugins','acf-craftstudio'); ?></strong> <?php echo esc_html((string)count((array)get_option('active_plugins', array()))); ?></li>
      <li><strong><?php esc_html_e('Published posts','acf-craftstudio'); ?></strong> <?php $acfcs_post_counts=wp_count_posts('post'); echo esc_html((string)($acfcs_post_counts->publish ?? 0)); ?></li>
      <li><strong><?php esc_html_e('Published pages','acf-craftstudio'); ?></strong> <?php $acfcs_page_counts=wp_count_posts('page'); echo esc_html((string)($acfcs_page_counts->publish ?? 0)); ?></li>
      <li><strong><?php esc_html_e('Media attachments','acf-craftstudio'); ?></strong> <?php $acfcs_attachment_counts=wp_count_posts('attachment'); echo esc_html((string)($acfcs_attachment_counts->inherit ?? 0)); ?></li>
      <li><strong><?php esc_html_e('Categories','acf-craftstudio'); ?></strong> <?php $acfcs_category_count=wp_count_terms('category'); echo esc_html((string)(is_numeric($acfcs_category_count) ? (int) $acfcs_category_count : 0)); ?></li>
      <li><strong><?php esc_html_e('Tags','acf-craftstudio'); ?></strong> <?php $acfcs_tag_count=wp_count_terms('post_tag'); echo esc_html((string)(is_numeric($acfcs_tag_count) ? (int) $acfcs_tag_count : 0)); ?></li>
      <li><strong><?php esc_html_e('Users','acf-craftstudio'); ?></strong> <?php echo esc_html((string)(function_exists('count_users') ? (int) (count_users()['total_users'] ?? 0) : 0)); ?></li>
      <li><strong><?php esc_html_e('Inactive plugins','acf-craftstudio'); ?></strong> <?php echo esc_html((string)$acfcs_inactive_plugins); ?></li>
      <li><strong><?php esc_html_e('Total plugins','acf-craftstudio'); ?></strong> <?php echo esc_html((string)(count((array)get_option('active_plugins', array())) + $acfcs_inactive_plugins)); ?></li>
      <li><strong><?php esc_html_e('Approved comments','acf-craftstudio'); ?></strong> <?php echo esc_html((string)(wp_count_comments()->approved ?? 0)); ?></li>
      <li><strong><?php esc_html_e('Pending comments','acf-craftstudio'); ?></strong> <?php echo esc_html((string)(wp_count_comments()->moderation ?? 0)); ?></li>
      <li><strong><?php esc_html_e('Spam comments','acf-craftstudio'); ?></strong> <?php echo esc_html((string)(wp_count_comments()->spam ?? 0)); ?></li>
      <li><strong><?php esc_html_e('Trashed comments','acf-craftstudio'); ?></strong> <?php echo esc_html((string)(wp_count_comments()->trash ?? 0)); ?></li>
      <li><strong><?php esc_html_e('Total comments','acf-craftstudio'); ?></strong> <?php echo esc_html((string)(wp_count_comments()->total_comments ?? 0)); ?></li>
      <li><strong><?php esc_html_e('Trashed posts','acf-craftstudio'); ?></strong> <?php $acfcs_trash_counts=wp_count_posts('post'); echo esc_html((string)($acfcs_trash_counts->trash ?? 0)); ?></li>
      <li><strong><?php esc_html_e('Draft posts','acf-craftstudio'); ?></strong> <?php echo esc_html((string)($acfcs_trash_counts->draft ?? 0)); ?></li>
      <li><strong><?php esc_html_e('Private posts','acf-craftstudio'); ?></strong> <?php echo esc_html((string)($acfcs_trash_counts->private ?? 0)); ?></li>
      <li><strong><?php esc_html_e('Pending posts','acf-craftstudio'); ?></strong> <?php echo esc_html((string)($acfcs_trash_counts->pending ?? 0)); ?></li>
      <li><strong><?php esc_html_e('Future posts','acf-craftstudio'); ?></strong> <?php echo esc_html((string)($acfcs_trash_counts->future ?? 0)); ?></li>
      <li><strong><?php esc_html_e('Auto-draft posts','acf-craftstudio'); ?></strong> <?php echo esc_html((string)($acfcs_trash_counts->{'auto-draft'} ?? 0)); ?></li>
      <li><strong><?php esc_html_e('Auto-draft pages','acf-craftstudio'); ?></strong> <?php echo esc_html((string)($acfcs_page_counts->{'auto-draft'} ?? 0)); ?></li>
      <li><strong><?php esc_html_e('Total posts','acf-craftstudio'); ?></strong> <?php echo esc_html((string)array_sum((array)$acfcs_trash_counts)); ?></li>
      <li><strong><?php esc_html_e('Total pages','acf-craftstudio'); ?></strong> <?php echo esc_html((string)array_sum((array)$acfcs_page_counts)); ?></li>
      <li><strong><?php esc_html_e('Draft pages','acf-craftstudio'); ?></strong> <?php echo esc_html((string)($acfcs_page_counts->draft ?? 0)); ?></li>
      <li><strong><?php esc_html_e('Pending pages','acf-craftstudio'); ?></strong> <?php echo esc_html((string)($acfcs_page_counts->pending ?? 0)); ?></li>
      <li><strong><?php esc_html_e('Private pages','acf-craftstudio'); ?></strong> <?php echo esc_html((string)($acfcs_page_counts->private ?? 0)); ?></li>
      <li><strong><?php esc_html_e('Trash pages','acf-craftstudio'); ?></strong> <?php echo esc_html((string)($acfcs_page_counts->trash ?? 0)); ?></li>
      <li><strong><?php esc_html_e('Future pages','acf-craftstudio'); ?></strong> <?php echo esc_html((string)($acfcs_page_counts->future ?? 0)); ?></li>
      <li class="acfcs-env-section"><?php esc_html_e('ACF','acf-craftstudio'); ?></li>
      <li><strong>ACF</strong> <?php echo function_exists('acf_get_setting') ? esc_html(acf_get_setting('version')) : esc_html__('Not active','acf-craftstudio'); ?></li>
      <li><strong><?php esc_html_e('ACF JSON dir','acf-craftstudio'); ?></strong> <code><?php echo esc_html($json_dir?:'—'); ?></code> <?php echo $json_dir&&is_dir($json_dir)?'✓':'·'; ?></li>
      <li><strong><?php esc_html_e('Asset rules','acf-craftstudio'); ?></strong> <?php echo esc_html($acfcs_rules_status); ?></li>
      <li><strong><?php esc_html_e('ACF JSON files','acf-craftstudio'); ?></strong> <?php echo esc_html((string)$acfcs_json_count); ?></li>
      <li class="acfcs-env-section"><?php esc_html_e('PHP','acf-craftstudio'); ?></li>
      <li><strong><?php esc_html_e('PHP','acf-craftstudio'); ?></strong> <?php echo esc_html(PHP_VERSION); ?></li>
      <li><strong><?php esc_html_e('PHP memory limit','acf-craftstudio'); ?></strong> <?php echo esc_html((string)ini_get('memory_limit')); ?></li>
      </ul>
    </details>
    <form method="post"><?php wp_nonce_field('acfcs_dashboard'); ?><input type="hidden" name="acfcs_action" value="ensure_json"><button class="button"><?php esc_html_e('Ensure /acf-json/ in active theme','acf-craftstudio'); ?></button></form>
  </div>
  <div class="acfcs-card">
    <div class="acfcs-card-head"><span class="acfcs-icon-badge"><span class="dashicons dashicons-yes-alt"></span></span><div><h2><?php esc_html_e('System Check','acf-craftstudio'); ?></h2><p class="acfcs-section-hint"><?php esc_html_e('Prerequisites CraftStudio needs: PHP/WordPress floors, filesystem access, writable theme and acf-json dirs, extensions, ACF, and the weekly-audit cron.','acf-craftstudio'); ?></p></div></div>
    <ul class="acfcs-list">
    <?php foreach($acfcs_checks as $acfcs_chk): ?>
      <li><strong><?php echo esc_html($acfcs_chk['label']); ?></strong> <?php if('ok'===$acfcs_chk['status']): ?><span class="acfcs-status acfcs-status--pro"><?php esc_html_e('ok','acf-craftstudio'); ?></span><?php else: ?><span class="acfcs-pill <?php echo 'fail'===$acfcs_chk['status']?'acfcs-pill-critical':'acfcs-pill-warning'; ?>"><?php echo esc_html($acfcs_chk['status']); ?></span><?php endif; ?><?php if(''!==$acfcs_chk['detail']): ?> <span class="description"><?php echo esc_html($acfcs_chk['detail']); ?></span><?php endif; ?></li>
    <?php endforeach; ?>
    </ul>
  </div>
  <div class="acfcs-card">
    <div class="acfcs-card-head"><span class="acfcs-icon-badge"><span class="dashicons dashicons-admin-tools"></span></span><div><h2><?php esc_html_e('Tools','acf-craftstudio'); ?></h2></div></div>
    <p><a class="button" href="<?php echo esc_url(admin_url('admin.php?page=acfcs-enqueue')); ?>"><?php esc_html_e('Smart Enqueue & Weight Check','acf-craftstudio'); ?></a>
    <a class="button" href="<?php echo esc_url(admin_url('admin.php?page=acfcs-generator')); ?>"><?php esc_html_e('ACF Generator','acf-craftstudio'); ?></a>
    <a class="button" href="<?php echo esc_url(admin_url('admin.php?page=acfcs-auditor')); ?>"><?php esc_html_e('Code Auditor','acf-craftstudio'); ?></a>
    <a class="button" href="<?php echo esc_url(admin_url('admin.php?page=acfcs-info')); ?>"><?php esc_html_e('Info & Guide','acf-craftstudio'); ?></a></p>
    <p class="description"><?php esc_html_e('Developer: Akhtar Ali · web.aliakhtar@gmail.com','acf-craftstudio'); ?></p>
  </div>
</div>

<div class="acfcs-grid">
<form method="post" class="acfcs-card">
  <?php wp_nonce_field('acfcs_dashboard'); ?><input type="hidden" name="acfcs_action" value="create_theme">
  <div class="acfcs-card-head"><span class="acfcs-icon-badge"><span class="dashicons dashicons-admin-appearance"></span></span><div><h2><?php esc_html_e('Starter / Child Theme Generator','acf-craftstudio'); ?></h2><p class="acfcs-section-hint"><?php esc_html_e('Generate a complete starter theme or a child theme into the active themes folder.','acf-craftstudio'); ?></p></div></div>
  <?php if($acfcs_is_block_theme): ?><div class="notice notice-warning inline" style="margin:12px 0 0"><p><?php esc_html_e('The active theme is a block theme — classic PHP templates (header.php, page.php…) will not drive rendering there; block themes use templates/ and parts/. Generate a classic starter theme and switch to it, or scaffold blocks/patterns for the block theme instead. Block scaffolding below works on both theme types.','acf-craftstudio'); ?></p></div><?php endif; ?>
  <div class="acfcs-field-grid">
    <div class="acfcs-field"><label for="acfcs-theme-name"><?php esc_html_e('Theme name','acf-craftstudio'); ?></label><input type="text" class="regular-text" id="acfcs-theme-name" name="theme_name" required placeholder="My Theme"></div>
    <div class="acfcs-field"><label for="acfcs-theme-slug"><?php esc_html_e('Slug','acf-craftstudio'); ?></label><input type="text" id="acfcs-theme-slug" name="theme_slug" required placeholder="my-theme" pattern="[a-z0-9-]+" title="<?php esc_attr_e('Lowercase letters, numbers and hyphens only','acf-craftstudio'); ?>"><span class="acfcs-field-hint"><?php esc_html_e('Auto-filled from the theme name until you edit it.','acf-craftstudio'); ?></span></div>
    <div class="acfcs-field"><label for="acfcs-theme-author"><?php esc_html_e('Author','acf-craftstudio'); ?></label><input type="text" class="regular-text" id="acfcs-theme-author" name="theme_author" placeholder="Akhtar Ali"><span class="acfcs-field-hint"><?php esc_html_e('Shown as Author in style.css. Text domain uses the slug above.','acf-craftstudio'); ?></span></div>
    <div class="acfcs-field"><label for="acfcs-theme-uri"><?php esc_html_e('Theme URI','acf-craftstudio'); ?></label><input type="url" class="regular-text" id="acfcs-theme-uri" name="theme_uri" placeholder="https://example.com/my-theme"></div>
    <div class="acfcs-field"><label for="acfcs-theme-author-uri"><?php esc_html_e('Author URI','acf-craftstudio'); ?></label><input type="url" class="regular-text" id="acfcs-theme-author-uri" name="theme_author_uri" placeholder="https://example.com"><span class="acfcs-field-hint"><?php esc_html_e('Optional. Empty author with empty URI uses the developer link; a custom author omits the line.','acf-craftstudio'); ?></span></div>
    <div class="acfcs-field acfcs-field-full"><fieldset data-zidan="radio-group" data-zidan-variant="button"><legend><?php esc_html_e('Type','acf-craftstudio'); ?></legend><label><input type="radio" name="theme_type" value="starter" checked> <?php esc_html_e('Starter theme','acf-craftstudio'); ?></label> <label><input type="radio" name="theme_type" value="child"> <?php esc_html_e('Child theme','acf-craftstudio'); ?></label></fieldset></div>
    <div class="acfcs-field"><label id="acfcs-parent-label" for="acfcs-parent-select"><?php esc_html_e('Parent (child only, AJAX search)','acf-craftstudio'); ?></label><select id="acfcs-parent-select" name="theme_parent" data-zidan-remote="themes" disabled><option value="">—</option><?php foreach($themes as $slug=>$t){ echo '<option value="'.esc_attr($slug).'">'.esc_html($t->get('Name')).' ('.esc_html($slug).')</option>'; } ?></select></div>
    <div class="acfcs-field acfcs-field-full"><label for="acfcs-theme-desc"><?php esc_html_e('Description','acf-craftstudio'); ?></label><textarea class="large-text" id="acfcs-theme-desc" name="theme_desc" rows="2"></textarea></div>
  </div>
  <div class="acfcs-check-grid"><label><input type="checkbox" name="force" value="1" data-zidan="checkbox" data-zidan-label="<?php esc_attr_e('Overwrite existing files','acf-craftstudio'); ?>"> <?php esc_html_e('Overwrite existing files','acf-craftstudio'); ?></label></div>
  <div class="acfcs-card-actions"><button class="button button-primary acfcs-card-foot"><?php esc_html_e('Generate theme','acf-craftstudio'); ?></button></div>
  <p class="description"><?php esc_html_e('Starter creates style.css, functions.php, header/footer, front-page/page/single/archive/404, template-parts/, inc/, assets/css|js. Child creates style.css + functions.php.','acf-craftstudio'); ?></p>
  <?php if($result && !is_wp_error($result) && isset($result['files']) && ($result['type']??'')): ?><ul><?php foreach($result['files'] as $f) echo '<li><code>'.esc_html($f['file']).'</code> — '.esc_html($f['status']).'</li>'; ?></ul><p><a href="<?php echo esc_url(admin_url('themes.php')); ?>"><?php esc_html_e('Activate in Appearance → Themes','acf-craftstudio'); ?></a></p><?php endif; ?>
</form>

<form method="post" class="acfcs-card">
  <?php wp_nonce_field('acfcs_dashboard'); ?><input type="hidden" name="acfcs_action" value="create_block">
  <div class="acfcs-card-head"><span class="acfcs-icon-badge"><span class="dashicons dashicons-block-default"></span></span><div><h2><?php esc_html_e('ACF Block Scaffolder','acf-craftstudio'); ?></h2><p class="acfcs-section-hint"><?php esc_html_e('Create a block.json (v3) or classic template-part block in the active theme.','acf-craftstudio'); ?></p></div></div>
  <div class="acfcs-field-grid">
    <div class="acfcs-field"><label for="acfcs-block-title"><?php esc_html_e('Title','acf-craftstudio'); ?></label><input type="text" class="regular-text" id="acfcs-block-title" name="block_title" placeholder="Hero Banner"></div>
    <div class="acfcs-field"><label for="acfcs-block-slug"><?php esc_html_e('Block slug','acf-craftstudio'); ?></label><input type="text" id="acfcs-block-slug" name="block_slug" required placeholder="hero-banner" pattern="[a-z0-9-]+" title="<?php esc_attr_e('Lowercase letters, numbers and hyphens only','acf-craftstudio'); ?>"><span class="acfcs-field-hint"><?php esc_html_e('Auto-filled from the block title until you edit it.','acf-craftstudio'); ?></span></div>
    <div class="acfcs-field"><label for="acfcs-block-category"><?php esc_html_e('Category','acf-craftstudio'); ?></label><select id="acfcs-block-category" name="block_category"><option value="text">text</option><option value="media">media</option><option value="design" selected>design</option><option value="widgets">widgets</option><option value="embed">embed</option></select></div>
    <div class="acfcs-field"><label for="acfcs-block-icon"><?php esc_html_e('Dashicon','acf-craftstudio'); ?></label><select id="acfcs-block-icon" name="block_icon"><option value="block-default">block-default</option><option value="heading">heading</option><option value="editor-aligncenter">editor-aligncenter</option><option value="format-image">format-image</option><option value="format-gallery">format-gallery</option><option value="list-view">list-view</option><option value="button">button</option><option value="format-quote">format-quote</option><option value="editor-table">editor-table</option><option value="media-video">media-video</option><option value="admin-generic">admin-generic</option></select></div>
    <div class="acfcs-field acfcs-field-full"><label for="acfcs-block-desc"><?php esc_html_e('Description','acf-craftstudio'); ?></label><textarea class="large-text" id="acfcs-block-desc" name="block_desc" rows="2"></textarea></div>
    <div class="acfcs-field acfcs-field-full"><label for="acfcs-block-fields"><?php esc_html_e('Fields (one per line: name|type|Label)','acf-craftstudio'); ?></label><textarea class="large-text code" id="acfcs-block-fields" name="block_fields" rows="6">heading|text|Heading
body|wysiwyg|Body
image|image|Image
button|link|Button
size|select|Size|s:Small, m:Medium, l:Large</textarea><span class="acfcs-field-hint"><?php esc_html_e('Types: text, textarea, wysiwyg, image, url, link, number, select, boolean, email. Select takes a 4th segment with choices: "size|select|Size|s:Small, m:Medium, l:Large".','acf-craftstudio'); ?></span></div>
    <div class="acfcs-field acfcs-field-full"><fieldset data-zidan="radio-group" data-zidan-variant="button"><legend><?php esc_html_e('ACF Block Version','acf-craftstudio'); ?></legend><label><input type="radio" name="block_version" value="v3" checked> v3 (block.json)</label> <label><input type="radio" name="block_version" value="classic"> <?php esc_html_e('Classic Template Part','acf-craftstudio'); ?></label></fieldset></div>
  </div>
  <div class="acfcs-check-grid acfcs-check-grid--stack">
    <label><input type="checkbox" name="block_json_sync" value="1" checked data-zidan="checkbox" data-zidan-label="<?php esc_attr_e('Auto-create /acf-json/ sync','acf-craftstudio'); ?>"> <?php esc_html_e('Auto-create /acf-json/ sync','acf-craftstudio'); ?></label>
    <label><input type="checkbox" name="append_registration" value="1" data-zidan="checkbox" data-zidan-label="<?php esc_attr_e('Append registration to functions.php (v3 blocks)','acf-craftstudio'); ?>"> <?php esc_html_e('Append registration to functions.php (v3 blocks)','acf-craftstudio'); ?></label>
    <label><input type="checkbox" name="force" value="1" data-zidan="checkbox" data-zidan-label="<?php esc_attr_e('Overwrite existing block files','acf-craftstudio'); ?>"> <?php esc_html_e('Overwrite existing block files','acf-craftstudio'); ?></label>
  </div>
  <p class="acfcs-json-status"><span class="dashicons dashicons-database"></span> <strong>/acf-json/:</strong> <?php echo $json_dir && is_dir($json_dir) ? esc_html__('synced folder exists','acf-craftstudio') . ' — <code>' . esc_html($json_dir) . '</code>' : esc_html__('not created yet','acf-craftstudio'); ?></p>
  <div class="acfcs-card-actions"><button class="button button-primary acfcs-card-foot"><?php esc_html_e('Scaffold block in active theme','acf-craftstudio'); ?></button></div>
  <?php if($result && !is_wp_error($result) && isset($result['registration'])): ?><h3><?php esc_html_e('Registration snippet (add to functions.php)','acf-craftstudio'); ?></h3><pre class="acfcs-code" data-acfcs-copy><?php echo esc_html($result['registration']); ?></pre><ul><?php foreach($result['files'] as $f) echo '<li><code>'.esc_html($f['file']).'</code> — '.esc_html($f['status']).'</li>'; ?></ul><?php endif; ?>
</form>

<form method="post" class="acfcs-card">
  <?php wp_nonce_field('acfcs_dashboard'); ?><input type="hidden" name="acfcs_action" value="scaffold_pattern">
  <div class="acfcs-card-head"><span class="acfcs-icon-badge"><span class="dashicons dashicons-layout"></span></span><div><h2><?php esc_html_e('Block Pattern Scaffolder','acf-craftstudio'); ?></h2><p class="acfcs-section-hint"><?php esc_html_e('Write a patterns/<slug>.php file into the active theme — auto-registered by block themes (FSE) on WP 6.0+. Works alongside the block scaffolder for full-site block builds.','acf-craftstudio'); ?></p></div></div>
  <?php if($acfcs_is_block_theme): ?><p class="acfcs-json-status"><span class="dashicons dashicons-yes-alt"></span> <strong><?php esc_html_e('Block theme detected','acf-craftstudio'); ?></strong> — patterns/ files are auto-registered.</p><?php endif; ?>
  <div class="acfcs-field-grid">
    <div class="acfcs-field"><label for="acfcs-pattern-title"><?php esc_html_e('Pattern title','acf-craftstudio'); ?></label><input type="text" class="regular-text" id="acfcs-pattern-title" name="pattern_title" placeholder="Hero Banner"></div>
    <div class="acfcs-field"><label for="acfcs-pattern-slug"><?php esc_html_e('Pattern slug','acf-craftstudio'); ?></label><input type="text" id="acfcs-pattern-slug" name="pattern_slug" required placeholder="hero-banner" pattern="[a-z0-9-]+" title="<?php esc_attr_e('Lowercase letters, numbers and hyphens only','acf-craftstudio'); ?>"><span class="acfcs-field-hint"><?php esc_html_e('Registered as <theme>/<slug>.','acf-craftstudio'); ?></span></div>
    <div class="acfcs-field"><label for="acfcs-pattern-category"><?php esc_html_e('Category','acf-craftstudio'); ?></label><select id="acfcs-pattern-category" name="pattern_category"><option value="acf-craftstudio" selected>acf-craftstudio</option><option value="banner">banner</option><option value="cta">cta</option><option value="call-to-action">call-to-action</option><option value="columns">columns</option><option value="featured">featured</option><option value="gallery">gallery</option><option value="headers">headers</option><option value="media">media</option><option value="posts">posts</option><option value="query">query</option><option value="text">text</option><option value="videos">videos</option></select></div>
    <div class="acfcs-field"><label for="acfcs-pattern-preset"><?php esc_html_e('Preset','acf-craftstudio'); ?></label><select id="acfcs-pattern-preset" name="pattern_preset"><option value="hero" selected>hero</option><option value="cta">cta</option><option value="cards-3">cards-3</option><option value="testimonial">testimonial</option><option value="custom">custom (own markup)</option></select></div>
    <div class="acfcs-field acfcs-field-full"><label for="acfcs-pattern-desc"><?php esc_html_e('Description','acf-craftstudio'); ?></label><textarea class="large-text" id="acfcs-pattern-desc" name="pattern_desc" rows="2"></textarea></div>
    <div class="acfcs-field acfcs-field-full"><label for="acfcs-pattern-content"><?php esc_html_e('Custom inner blocks (preset=custom only)','acf-craftstudio'); ?></label><textarea class="large-text code" id="acfcs-pattern-content" name="pattern_content" rows="5" placeholder="<!-- wp:heading -->&#10;<h2 class=&#34;wp-block-heading&#34;>Title</h2>&#10;<!-- /wp:heading -->"></textarea><span class="acfcs-field-hint"><?php esc_html_e('Block markup only — PHP tags are rejected. Leave empty for presets.','acf-craftstudio'); ?></span></div>
  </div>
  <div class="acfcs-check-grid"><label><input type="checkbox" name="force" value="1" data-zidan="checkbox" data-zidan-label="<?php esc_attr_e('Overwrite existing pattern file','acf-craftstudio'); ?>"> <?php esc_html_e('Overwrite existing pattern file','acf-craftstudio'); ?></label></div>
  <div class="acfcs-card-actions"><button class="button button-primary acfcs-card-foot"><?php esc_html_e('Scaffold pattern','acf-craftstudio'); ?></button></div>
</form>
</div>

<div class="acfcs-card acfcs-output-strip">
<div class="acfcs-card-head"><span class="acfcs-icon-badge"><span class="dashicons dashicons-media-code"></span></span><div><h2><?php esc_html_e('Output Snippets','acf-craftstudio'); ?></h2><p class="acfcs-section-hint"><?php esc_html_e('Copy-ready registration and ACF JSON sync code for your theme functions.php.','acf-craftstudio'); ?></p></div></div>
<?php if($result && !is_wp_error($result) && isset($result['files'])): ?>
<p><strong><?php esc_html_e('Last scaffold output:','acf-craftstudio'); ?></strong></p>
<ul><?php foreach($result['files'] as $f) echo '<li><code>'.esc_html($f['file']).'</code> — '.esc_html($f['status']).'</li>'; ?></ul>
<?php else: ?>
<p class="description"><?php esc_html_e('Generate a theme or block above and its file summary will appear here.','acf-craftstudio'); ?></p>
<?php endif; ?>
<h3><?php esc_html_e('ACF JSON sync (save_json / load_json)','acf-craftstudio'); ?></h3>
<pre class="acfcs-code" data-acfcs-copy>&lt;?php
add_filter( 'acf/settings/save_json', function () {
    return get_stylesheet_directory() . '/acf-json';
} );
add_filter( 'acf/settings/load_json', function ( $paths ) {
    $paths[] = get_stylesheet_directory() . '/acf-json';
    return $paths;
} );</pre>
</div>

<div class="acfcs-card" id="acfcs-generated-files">
<div class="acfcs-card-head"><span class="acfcs-icon-badge"><span class="dashicons dashicons-media-document"></span></span><div><h2><?php esc_html_e('Generated Files in Active Theme','acf-craftstudio'); ?></h2><p class="acfcs-section-hint"><?php printf(/* translators: %s: text */ esc_html__('Files CraftStudio generated into %s. Remove only works for files in this list.','acf-craftstudio'), '<code>'.esc_html(get_stylesheet()).'/</code>'); ?></p></div></div>
<?php if(empty($gen_files)): ?>
<p class="description"><?php esc_html_e('No CraftStudio-generated files found in the active theme yet. Generate a theme, block, asset rules, or snippet and it will appear here.','acf-craftstudio'); ?></p>
<?php else: ?>
<div class="acfcs-table-scroll"><table class="widefat striped"><thead><tr><th><?php esc_html_e('File','acf-craftstudio'); ?></th><th><?php esc_html_e('Type','acf-craftstudio'); ?></th><th><?php esc_html_e('Size','acf-craftstudio'); ?></th><th><?php esc_html_e('Modified','acf-craftstudio'); ?></th><th><?php esc_html_e('Action','acf-craftstudio'); ?></th></tr></thead><tbody>
<?php foreach($gen_files as $gf): ?>
<tr><td><code><?php echo esc_html($gf['path']); ?></code></td><td><?php echo esc_html($gf['type']); ?></td><td><?php echo esc_html(size_format($gf['size'])); ?></td><td><?php echo $gf['modified'] ? esc_html(date_i18n('Y-m-d H:i', $gf['modified'])) : '—'; ?></td>
<td><?php if('/'!==substr($gf['path'],-1)): ?><form method="post" onsubmit="return confirm('<?php echo esc_js(sprintf(/* translators: %s: text */ __('Delete %s from the active theme?', 'acf-craftstudio'), $gf['path'])); ?>');"><?php wp_nonce_field('acfcs_dashboard'); ?><input type="hidden" name="acfcs_action" value="delete_generated"><input type="hidden" name="gen_file" value="<?php echo esc_attr($gf['path']); ?>"><button class="button button-small"><?php esc_html_e('Remove','acf-craftstudio'); ?></button></form><?php else: ?>—<?php endif; ?></td></tr>
<?php endforeach; ?>
</tbody></table></div>
<?php endif; ?>
</div>

<?php if(!empty($block_regs)): ?>
<div class="acfcs-card">
<div class="acfcs-card-head"><span class="acfcs-icon-badge"><span class="dashicons dashicons-block-default"></span></span><div><h2><?php esc_html_e('Block Registrations in functions.php','acf-craftstudio'); ?></h2><p class="acfcs-section-hint"><?php esc_html_e('Marker-managed registration snippets appended by the Block Scaffolder. Remove one here when you delete the block files.','acf-craftstudio'); ?></p></div></div>
<div class="acfcs-table-scroll"><table class="widefat striped"><thead><tr><th><?php esc_html_e('Block','acf-craftstudio'); ?></th><th><?php esc_html_e('Line','acf-craftstudio'); ?></th><th><?php esc_html_e('Action','acf-craftstudio'); ?></th></tr></thead><tbody>
<?php foreach($block_regs as $reg): ?>
<tr><td><code><?php echo esc_html($reg['name']); ?></code></td><td><?php echo esc_html((string)$reg['line']); ?></td><td><form method="post" onsubmit="return confirm('<?php echo esc_js(sprintf(/* translators: %s: text */ __('Remove %s registration from functions.php?', 'acf-craftstudio'), $reg['name'])); ?>');"><?php wp_nonce_field('acfcs_dashboard'); ?><input type="hidden" name="acfcs_action" value="remove_block_registration"><input type="hidden" name="block_name" value="<?php echo esc_attr($reg['name']); ?>"><button class="button button-small"><?php esc_html_e('Remove registration','acf-craftstudio'); ?></button></form></td></tr>
<?php endforeach; ?>
</tbody></table></div>
</div>
<?php endif; ?>
</div></div>
</div>
