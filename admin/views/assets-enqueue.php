<?php
if (!defined('ABSPATH')) { exit; }
// View template: variables below are include-scope locals passed by the renderer, not globals.
// phpcs:ignoreFile WordPress.NamingConventions.PrefixAllGlobals

$settings=$plugin->get_settings(); $limit=(int)($settings['scan_file_limit']??500);
$notice=''; $result=null; $snippet=''; $js_snippet=''; $front=null;
if (!empty($_POST['acfcs_action'])) {
    check_admin_referer('acfcs_enqueue');
    if (!current_user_can('manage_options')) wp_die(esc_html__('Forbidden.','acf-craftstudio'));
    $a=sanitize_key(wp_unslash($_POST['acfcs_action']));
    $common=array('type'=>sanitize_key(wp_unslash($_POST['type']??'script')),'handle'=>sanitize_text_field(wp_unslash($_POST['handle']??'')),'rel_path'=>sanitize_text_field(wp_unslash($_POST['rel_path']??'')),'deps'=>sanitize_text_field(wp_unslash($_POST['deps']??'')));
    if($a==='gen_enqueue'){ $snippet=$plugin->assets->build_enqueue_snippet(array_merge($common,array(
        'condition'=>sanitize_key(wp_unslash($_POST['condition']??'none')),'condition_value'=>sanitize_text_field(wp_unslash($_POST['condition_value']??'')),
        'layout_field'=>sanitize_key(wp_unslash($_POST['layout_field']??'')),'layout'=>sanitize_key(wp_unslash($_POST['layout']??'')),
        'strategy'=>sanitize_key(wp_unslash($_POST['strategy']??'defer')),'in_footer'=>!empty($_POST['in_footer']),'filemtime'=>!empty($_POST['filemtime'])))); }
    elseif($a==='gen_guard'){ $snippet=$plugin->assets->build_guard_snippet($common); }
    elseif($a==='gen_js'){ $js_snippet=$plugin->assets->build_safe_js(sanitize_text_field(wp_unslash($_POST['namespace']??'component')), isset($_POST['raw_js'])?sanitize_textarea_field(wp_unslash($_POST['raw_js'])):''); }
    elseif($a==='gen_dequeue'){
        $dt=$common['type'];
        $handles=array_unique(array_filter(array_map('sanitize_key', array_map('trim', explode(',', $common['handle'])))));
        $blocks=array();
        foreach($handles as $dh){
            if('script'===$dt && 'jquery'===$dh){ $blocks[]="// Never dequeue core jQuery — depend on it instead:\nwp_enqueue_script( 'my-script', \$src, array( 'jquery' ), null, true );"; }
            else { $fn=('style'===$dt)?'style':'script'; $blocks[]='wp_dequeue_'.$fn."( '".$dh."' );\n\twp_deregister_".$fn."( '".$dh."' );"; }
        }
        if(!empty($_POST['dq_block_library'])) $blocks[]="wp_dequeue_style( 'wp-block-library' );\n\twp_deregister_style( 'wp-block-library' );";
        if(!empty($_POST['dq_emojis'])) $blocks[]="remove_action( 'wp_head', 'print_emoji_detection_script', 7 );\n\tremove_action( 'admin_print_scripts', 'print_emoji_styles' );\n\tremove_action( 'wp_print_styles', 'print_emoji_styles' );";
        $snippet = empty($blocks) ? '<?php // Enter at least one handle.' : "<?php\nadd_action( 'wp_enqueue_scripts', function () {\n\t".implode("\n\t",$blocks)."\n}, 100 );";
    }
    elseif($a==='save_rules'){
        $raw_rules = isset($_POST['rules_json']) ? wp_unslash($_POST['rules_json']) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- JSON payload is decoded and each rule validated below; sanitize_text_field would corrupt rule values.
        $decoded = json_decode($raw_rules, true);
        $rules = array();
        if(is_array($decoded)){
            foreach(array_slice($decoded,0,100) as $r){
                if(!is_array($r)) continue;
                $rules[]=array(
                    'handle'=>sanitize_key($r['handle']??''),
                    'type'=>sanitize_key($r['type']??'script'),
                    'src'=>sanitize_text_field($r['src']??''),
                    'strategy'=>sanitize_key($r['strategy']??'header'),
                    'scope'=>(function($s){ $s=sanitize_text_field($s); return in_array($s,array('Global','Front Page','Page','Post Type','Post Type Archive','Page Template','ACF Layout'),true)?$s:'Global'; })($r['scope']??'Global'),
                    'scope_value'=>sanitize_text_field($r['scope_value']??''),
                );
            }
        }
        $code=$plugin->assets->build_rules_file($rules);
        $target=$plugin->scaffolder->safe_theme_path('inc/acfcs-asset-rules.php');
        $w=$plugin->scaffolder->put_file($target,$code,true);
        if(is_wp_error($w)){ $notice=$w->get_error_message(); $result=$w; }
        else { $notice=sprintf(/* translators: 1: text, 2: text */ __('Asset rules saved to %1$s (%2$s). They apply on the frontend via priority 100.','acf-craftstudio'), $plugin->scaffolder->relative_theme_path($target), $w['status']); $result=true; $snippet=$code; }
    }
    elseif($a==='delete_rules'){
        $target=$plugin->scaffolder->safe_theme_path('inc/acfcs-asset-rules.php');
        if(''!==$target && file_exists($target)){
            $del = $plugin->scaffolder->delete_file($target);
            if(true === $del){ $notice=__('Asset rules file removed.','acf-craftstudio'); $result=true; }
            else { $notice=is_wp_error($del) ? $del->get_error_message() : __('Could not remove the asset rules file. Check theme file permissions.','acf-craftstudio'); $result=is_wp_error($del) ? $del : new WP_Error('acfcs_rules_delete_failed',$notice); }
        }
        else { $notice=__('No asset rules file found in the active theme.','acf-craftstudio'); $result=new WP_Error('acfcs_rules_missing',$notice); }
    }
    elseif($a==='rescan_front'){
        $scan_url = isset($_POST['scan_url']) ? sanitize_text_field(wp_unslash($_POST['scan_url'])) : '';
        $front=$plugin->assets->scan_frontend(true, $scan_url);
        if(is_wp_error($front) || empty($front['ok'])){ $notice=$front['error'] ?? __('Frontend scan unavailable.','acf-craftstudio'); $result=new WP_Error('acfcs_scan_failed',$notice); }
        else { $result=true; }
    }
}
$scan=$plugin->assets->scan_theme($limit);
$dups=$plugin->assets->detect_duplicate_libraries($limit);
if(!$front) $front=$plugin->assets->scan_frontend(false, isset($_POST['scan_url']) ? sanitize_text_field(wp_unslash($_POST['scan_url'])) : '');
?>
<div class="wrap acfcs-wrap tf-dev-wrap acfcs-page-enqueue">
<?php include __DIR__ . '/partials/header.php'; ?>
<div class="acfcs-layout"><?php include __DIR__ . '/partials/sidenav.php'; ?><div class="acfcs-main">
<h1><?php esc_html_e('Smart Enqueue & Asset Weight','acf-craftstudio'); ?></h1>
<p class="acfcs-lead"><?php esc_html_e('Never deregister core jQuery. Check wp_script_is() / $wp_scripts URLs, version with filemtime(), and load with defer/async in the footer only where needed.','acf-craftstudio'); ?></p>
<?php if($notice): ?><div class="notice <?php echo is_wp_error($result)?'notice-error':'notice-success'; ?> is-dismissible"><p><?php echo esc_html($notice); ?></p></div><?php endif; ?>

<div class="acfcs-card">
<div class="acfcs-card-head"><span class="acfcs-icon-badge"><span class="dashicons dashicons-list-view"></span></span><div><h2><?php esc_html_e('Theme enqueue inventory','acf-craftstudio'); ?> (<?php echo esc_html((string)$scan['count']); ?> PHP files<?php echo $scan['limited']?', †':''; ?>)</h2><p class="acfcs-section-hint"><?php esc_html_e('Every wp_enqueue_* / wp_register_* call in the active theme, with detected loading strategy and duplicate status.','acf-craftstudio'); ?></p></div></div>
<form method="post" class="acfcs-filterbar" id="acfcs-rules-form">
<?php wp_nonce_field('acfcs_enqueue'); ?><input type="hidden" name="acfcs_action" value="save_rules">
<textarea name="rules_json" id="acfcs-rules-json" hidden></textarea>
<div class="acfcs-field acfcs-filter-label"><label for="acfcs-inventory-filter"><?php esc_html_e('Search','acf-craftstudio'); ?></label><input type="search" id="acfcs-inventory-filter" data-zidan="input" data-zidan-label="<?php esc_attr_e('Filter by handle, file or library…','acf-craftstudio'); ?>" data-zidan-icon="search" data-zidan-clear placeholder="<?php esc_attr_e('Filter by handle, file or library…','acf-craftstudio'); ?>"></div>
<label class="acfcs-filter-label"><?php esc_html_e('Type','acf-craftstudio'); ?> <select id="acfcs-inventory-type"><option value="all"><?php esc_html_e('All','acf-craftstudio'); ?></option><option value="script">JS</option><option value="style">CSS</option><option value="duplicate"><?php esc_html_e('Duplicate Flagged','acf-craftstudio'); ?></option><option value="over"><?php esc_html_e('Over Budget','acf-craftstudio'); ?></option></select></label>
<span class="acfcs-inventory-count" id="acfcs-inventory-count"></span>
<button type="submit" class="button button-primary" id="acfcs-save-rules" style="margin-left:auto"><?php esc_html_e('Save Asset Rules','acf-craftstudio'); ?></button>
</form>
<?php $acfcs_rules_file = get_stylesheet_directory() . '/inc/acfcs-asset-rules.php'; if (file_exists($acfcs_rules_file)) : ?>
<div class="notice notice-success" style="margin-top:12px"><p>
<?php printf(/* translators: %s: text */ esc_html__('Active asset rules file: %s','acf-craftstudio'), '<code>' . esc_html($plugin->assets->relative_theme_path($acfcs_rules_file)) . '</code>'); ?>
<form method="post" style="display:inline;margin-left:10px"><?php wp_nonce_field('acfcs_enqueue'); ?><input type="hidden" name="acfcs_action" value="delete_rules"><button class="button button-small"><?php esc_html_e('Remove rules file','acf-craftstudio'); ?></button></form>
</p></div>
<?php endif; ?>
<?php $acfcs_budget_kb=(int)($plugin->get_settings()['asset_size_budget_kb']??100); ?>
<?php if(empty($scan['items'])): ?><p><?php esc_html_e('No wp_enqueue_*/wp_register_* calls found in the active theme.','acf-craftstudio'); ?></p><?php else: ?>
<div class="acfcs-table-scroll acfcs-inventory-scroll"><table class="widefat striped"><thead><tr><th><?php esc_html_e('File / Handle','acf-craftstudio'); ?></th><th><?php esc_html_e('Type','acf-craftstudio'); ?></th><th><?php esc_html_e('Load & Strategy','acf-craftstudio'); ?></th><th><?php esc_html_e('Conditional Scope','acf-craftstudio'); ?></th><th><?php esc_html_e('Conflict Status','acf-craftstudio'); ?></th><th><?php esc_html_e('Actions','acf-craftstudio'); ?></th></tr></thead><tbody>
<?php foreach($scan['items'] as $it_idx=>$it): $lib=null; foreach($dups as $gk=>$gg){ foreach($gg['matches'] as $mm){ if(($mm['handle']??'')===$it['handle']){ $lib=$gg; break 2; } } } $is_dup=!empty($lib['duplicate']); $acfcs_sz_path=!empty($it['src'])?$plugin->assets->url_to_path($it['src']):''; $acfcs_over=$acfcs_sz_path && is_file($acfcs_sz_path) && (int)filesize($acfcs_sz_path) > $acfcs_budget_kb * KB_IN_BYTES; $deq=('style'===$it['type'])?"wp_dequeue_style( '".$it['handle']."' );\nwp_deregister_style( '".$it['handle']."' );":(("jquery"===$it['handle'])?"// Never dequeue core jQuery — depend on it instead.":"wp_dequeue_script( '".$it['handle']."' );\nwp_deregister_script( '".$it['handle']."' );"); $strat_sel=!empty($it['strategy'])?$it['strategy']:(!empty($it['in_footer'])?'footer':'header'); $scope_sel=$it['scope']??'Global'; ?><tr data-type="<?php echo esc_attr($it['type']); ?>" data-duplicate="<?php echo $is_dup?'1':'0'; ?>" data-over="<?php echo $acfcs_over?'1':'0'; ?>" data-handle="<?php echo esc_attr($it['handle']); ?>" data-src="<?php echo esc_attr($it['src']??''); ?>"><td data-label="<?php esc_attr_e('File / Handle','acf-craftstudio'); ?>"><code><?php echo esc_html($it['handle']); ?></code><br><small><?php echo esc_html($plugin->assets->relative_theme_path($it['file'])); ?>:<?php echo esc_html((string)$it['line']); ?></small><?php if($it['src']): ?><br><small><?php echo esc_html($it['src']); ?></small><?php endif; ?><?php if(!empty($it['src'])): $acfcs_sz_path=$plugin->assets->url_to_path($it['src']); if($acfcs_sz_path && is_file($acfcs_sz_path)): $acfcs_sz_bytes=(int)filesize($acfcs_sz_path); ?><br><small><?php echo esc_html($plugin->assets->human_size($acfcs_sz_bytes)); ?></small><?php if($acfcs_sz_bytes > $acfcs_budget_kb * KB_IN_BYTES): ?> <span class="acfcs-pill acfcs-pill-bad"><?php esc_html_e('Over budget','acf-craftstudio'); ?></span><?php endif; ?><?php endif; endif; ?></td><td data-label="<?php esc_attr_e('Type','acf-craftstudio'); ?>"><span class="acfcs-pill"><?php echo esc_html('script'===$it['type']?'JS':'CSS'); ?></span> <small><?php echo esc_html($it['action']); ?></small></td><td data-label="<?php esc_attr_e('Load & Strategy','acf-craftstudio'); ?>"><select class="acfcs-row-strategy" aria-label="<?php esc_attr_e('Load strategy','acf-craftstudio'); ?>"><option value="header"<?php selected($strat_sel,'header'); ?>><?php esc_html_e('Header','acf-craftstudio'); ?></option><option value="footer"<?php selected($strat_sel,'footer'); ?>><?php esc_html_e('Footer Normal','acf-craftstudio'); ?></option><option value="defer"<?php selected($strat_sel,'defer'); ?>><?php esc_html_e('Footer + Defer','acf-craftstudio'); ?></option><option value="async"<?php selected($strat_sel,'async'); ?>><?php esc_html_e('Footer + Async','acf-craftstudio'); ?></option></select></td><td class="acfcs-scope-cell" data-label="<?php esc_attr_e('Conditional Scope','acf-craftstudio'); ?>"><select class="acfcs-row-scope" aria-label="<?php esc_attr_e('Conditional scope','acf-craftstudio'); ?>"><option value="Global"<?php selected($scope_sel,'Global'); ?>><?php esc_html_e('Global','acf-craftstudio'); ?></option><option value="Front Page"<?php selected($scope_sel,'Front Page'); ?>><?php esc_html_e('Front Page','acf-craftstudio'); ?></option><option value="Page"<?php selected($scope_sel,'Page'); ?>><?php esc_html_e('Specific Page','acf-craftstudio'); ?></option><option value="Post Type"<?php selected($scope_sel,'Post Type'); ?>><?php esc_html_e('Single Post / CPT','acf-craftstudio'); ?></option><option value="Post Type Archive"<?php selected($scope_sel,'Post Type Archive'); ?>><?php esc_html_e('Post Type Archive','acf-craftstudio'); ?></option><option value="Page Template"<?php selected($scope_sel,'Page Template'); ?>><?php esc_html_e('Page Template','acf-craftstudio'); ?></option><option value="ACF Layout"<?php selected($scope_sel,'ACF Layout'); ?>><?php esc_html_e('ACF Flexible Layout','acf-craftstudio'); ?></option></select><input type="text" class="acfcs-row-scope-value" value="<?php echo esc_attr((string)($it['scope_value']??'')); ?>" placeholder="<?php esc_attr_e('ID / slug / template / field:layout','acf-craftstudio'); ?>"></td><td data-label="<?php esc_attr_e('Conflict Status','acf-craftstudio'); ?>"><?php if($is_dup): ?><span class="acfcs-pill acfcs-pill-bad"><?php esc_html_e('Duplicate Detected','acf-craftstudio'); ?></span><?php else: ?><span class="acfcs-pill">✓ <?php esc_html_e('Safe','acf-craftstudio'); ?></span><?php endif; ?><?php if($lib && !$is_dup): ?><br><small><?php echo esc_html($lib['label']); ?></small><?php endif; ?></td><td data-label="<?php esc_attr_e('Actions','acf-craftstudio'); ?>"><?php if(!empty($it['call'])): ?><template id="acfcs-snippet-<?php echo esc_attr((string)$it_idx); ?>"><?php echo esc_html($it['call']); ?></template><template id="acfcs-dequeue-<?php echo esc_attr((string)$it_idx); ?>"><?php echo esc_html($deq); ?></template><button type="button" class="button button-small acfcs-row-copy-enqueue"><?php esc_html_e('Copy Enqueue','acf-craftstudio'); ?></button> <button type="button" class="button button-small acfcs-row-copy" data-target="acfcs-dequeue-<?php echo esc_attr((string)$it_idx); ?>"><?php esc_html_e('Dequeue Snippet','acf-craftstudio'); ?></button><?php else: ?>—<?php endif; ?></td></tr><?php endforeach; ?>
</tbody></table></div><?php endif; ?>
<?php if($scan['limited']): ?><p class="description"><?php esc_html_e('File limit reached — raise scan_file_limit in Settings.','acf-craftstudio'); ?></p><?php endif; ?>
</div>


<?php if(is_array($front)&&!empty($front['ok'])): $s=$front['summary']; ?>
<div class="acfcs-card">
<div class="acfcs-card-head"><span class="acfcs-icon-badge"><span class="dashicons dashicons-performance"></span></span><div><h2><?php esc_html_e('Live frontend weight check','acf-craftstudio'); ?> — <code><?php echo esc_html($front['url']); ?></code></h2><p class="acfcs-section-hint"><?php esc_html_e('Render-blocking assets, oversized files, and images missing dimensions that affect Core Web Vitals.','acf-craftstudio'); ?><?php if(!empty($front['scanned'])): ?> <?php printf(/* translators: %s: text */ esc_html__('Scanned %s.','acf-craftstudio'), esc_html($front['scanned'])); ?><?php endif; ?></p></div></div>
<ul class="acfcs-stats">
<li><span class="dashicons dashicons-editor-code"></span><strong><?php echo esc_html((string)$s['scripts']); ?></strong><span><?php esc_html_e('scripts','acf-craftstudio'); ?></span></li>
<li><span class="dashicons dashicons-warning"></span><strong><?php echo esc_html((string)$s['blocking_scripts']); ?></strong><span><?php esc_html_e('blocking scripts','acf-craftstudio'); ?></span></li>
<li><span class="dashicons dashicons-admin-appearance"></span><strong><?php echo esc_html((string)$s['styles']); ?></strong><span><?php esc_html_e('stylesheets','acf-craftstudio'); ?></span></li>
<li><span class="dashicons dashicons-warning"></span><strong><?php echo esc_html((string)$s['blocking_styles']); ?></strong><span><?php esc_html_e('blocking styles','acf-craftstudio'); ?></span></li>
<li><span class="dashicons dashicons-format-image"></span><strong><?php echo esc_html((string)$s['images_missing_dims']); ?></strong><span><?php esc_html_e('images w/o dims','acf-craftstudio'); ?></span></li>
<li><span class="dashicons dashicons-format-image"></span><strong><?php echo esc_html((string)($s['images_missing_alt']??0)); ?></strong><span><?php esc_html_e('images w/o alt','acf-craftstudio'); ?></span></li>
<li><span class="dashicons dashicons-editor-textcolor"></span><strong><?php echo esc_html((string)(($s['font_preloads']??0)+($s['font_links']??0)+($s['font_faces']??0))); ?></strong><span><?php esc_html_e('font hints','acf-craftstudio'); ?></span></li>
<li><span class="dashicons dashicons-database"></span><strong><?php echo esc_html($s['bytes_h']); ?></strong><span><?php esc_html_e('local assets','acf-craftstudio'); ?></span></li>
<li><span class="dashicons dashicons-dashboard"></span><strong><?php echo esc_html((string)($s['budget_kb']??100)); ?> KB</strong><span><?php esc_html_e('size budget','acf-craftstudio'); ?></span></li>
<li><span class="dashicons dashicons-warning"></span><strong><?php echo esc_html((string)count(array_filter((array)($front['large']??array()), function($acfcs_li){ return 0===strpos((string)($acfcs_li['reason']??''),'Large'); }))); ?></strong><span><?php esc_html_e('over budget','acf-craftstudio'); ?></span></li>
<li><span class="dashicons dashicons-flag"></span><strong><?php echo esc_html((string)count((array)($front['large']??array()))); ?></strong><span><?php esc_html_e('flagged','acf-craftstudio'); ?></span></li>
</ul>
<?php if(!empty($front['large'])): ?><h3><?php esc_html_e('Flagged','acf-craftstudio'); ?></h3><div class="acfcs-table-scroll acfcs-table-scroll--sm"><table class="widefat striped"><tbody><?php foreach($front['large'] as $f): ?><tr><td><code><?php echo esc_html($f['handle']); ?></code></td><td><?php echo esc_html($f['kind']); ?> · <?php echo esc_html($f['size_h']); ?></td><td><?php echo esc_html($f['reason']??''); ?></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?>
<?php if(!empty($front['images'])): ?><h3><?php esc_html_e('Images missing width/height (CLS risk)','acf-craftstudio'); ?></h3><ul><?php foreach(array_slice($front['images'],0,15) as $im) echo '<li><code>'.esc_html(basename((string)wp_parse_url($im['src'],PHP_URL_PATH))).'</code></li>'; ?></ul><?php endif; ?>
<?php if(!empty($front['images_no_alt'])): ?><h3><?php esc_html_e('Images missing alt attribute (a11y)','acf-craftstudio'); ?></h3><ul><?php foreach(array_slice($front['images_no_alt'],0,15) as $im) echo '<li><code>'.esc_html(basename((string)wp_parse_url($im['src'],PHP_URL_PATH))).'</code></li>'; ?></ul><?php endif; ?>
<?php if(!empty($front['fonts']) && (!empty($front['fonts']['links']) || !empty($front['fonts']['preloads']) || !empty($front['fonts']['font_faces']))): ?>
<h3><?php esc_html_e('Fonts & Preloads','acf-craftstudio'); ?></h3>
<p><small><?php printf(/* translators: 1: number, 2: number, 3: number */ esc_html__('Font stylesheets: %1$d · Font preloads: %2$d · Inline @font-face: %3$d','acf-craftstudio'), count((array)$front['fonts']['links']), count((array)$front['fonts']['preloads']), (int)$front['fonts']['font_faces']); ?></small></p>
<?php endif; ?>
<?php if(!empty($front['duplicates'])): ?><h3><?php esc_html_e('Duplicate URLs on page','acf-craftstudio'); ?></h3><ul><?php foreach($front['duplicates'] as $d) echo '<li><strong>'.esc_html($d['label']).'</strong>: '.esc_html(implode(', ',$d['matches'])).'</li>'; ?></ul><?php endif; ?>
</div>
<?php elseif(is_array($front)): ?><div class="notice notice-warning"><p><?php echo esc_html($front['error']??__('Frontend scan unavailable.','acf-craftstudio')); ?></p></div><?php endif; ?>

<div class="acfcs-grid">
<div class="acfcs-card">
<div class="acfcs-card-head"><span class="acfcs-icon-badge"><span class="dashicons dashicons-shield"></span></span><div><h2><?php esc_html_e('Duplicate library guard','acf-craftstudio'); ?></h2><p class="acfcs-section-hint"><?php esc_html_e('Same library loaded twice (theme + runtime) wastes bytes and can double-initialise.','acf-craftstudio'); ?></p></div></div>
<details class="acfcs-dup-details">
<summary class="acfcs-dup-summary"><?php esc_html_e('Show details','acf-craftstudio'); ?></summary>
<?php if(empty($dups)): ?><p>✓ <?php esc_html_e('No duplicate library matches detected.','acf-craftstudio'); ?></p><?php else: ?>
<table class="widefat striped"><thead><tr><th><?php esc_html_e('Library','acf-craftstudio'); ?></th><th><?php esc_html_e('Matches','acf-craftstudio'); ?></th><th><?php esc_html_e('Status','acf-craftstudio'); ?></th></tr></thead><tbody>
<?php foreach($dups as $k=>$g): ?><tr><td><strong><?php echo esc_html($g['label']); ?></strong></td><td><?php $acfcs_m=[]; foreach($g['matches'] as $mm) $acfcs_m[]=esc_html($mm['handle']).' <small>('.esc_html($mm['source']).')</small>'; echo wp_kses_post( implode(', ',$acfcs_m) ); ?></td><td><?php echo $g['duplicate']?'<span class="acfcs-pill acfcs-pill-bad">'.esc_html__('Duplicate','acf-craftstudio').'</span>':'<span class="acfcs-pill">single</span>'; ?></td></tr><?php endforeach; ?>
</tbody></table><?php endif; ?>
<form method="post"><?php wp_nonce_field('acfcs_enqueue'); ?><input type="hidden" name="acfcs_action" value="rescan_front"><div class="acfcs-field" style="max-width:420px"><label for="acfcs-scan-url"><?php esc_html_e('Page path or URL (blank = homepage)','acf-craftstudio'); ?></label><input type="text" class="regular-text" id="acfcs-scan-url" name="scan_url" value="<?php echo esc_attr(isset($_POST['scan_url']) ? sanitize_text_field(wp_unslash($_POST['scan_url'])) : ''); ?>" placeholder="/ or /sample-page/"></div><div class="acfcs-card-actions"><button class="button"><?php esc_html_e('Re-run live frontend weight check','acf-craftstudio'); ?></button> <small class="description"><?php esc_html_e('Cached 10 minutes per URL.','acf-craftstudio'); ?></small></div></form>
</details>
</div>

<form method="post" class="acfcs-card">
<?php wp_nonce_field('acfcs_enqueue'); ?><input type="hidden" name="acfcs_action" value="gen_enqueue">
<div class="acfcs-card-head"><span class="acfcs-icon-badge"><span class="dashicons dashicons-editor-code"></span></span><div><h2><?php esc_html_e('Conditional enqueue generator','acf-craftstudio'); ?></h2><p class="acfcs-section-hint"><?php esc_html_e('Build a guarded wp_enqueue_* call with filemtime versioning and a conditional scope.','acf-craftstudio'); ?></p></div></div>
<div class="acfcs-field-grid">
<div class="acfcs-field acfcs-field-full"><fieldset data-zidan="radio-group" data-zidan-variant="button"><legend><?php esc_html_e('Type','acf-craftstudio'); ?></legend><label><input type="radio" name="type" value="script" checked> script</label> <label><input type="radio" name="type" value="style"> style</label></fieldset></div>
<div class="acfcs-field"><label for="acfcs-ce-handle"><?php esc_html_e('Handle','acf-craftstudio'); ?></label><input type="text" id="acfcs-ce-handle" name="handle" placeholder="hero-slider" required></div>
<div class="acfcs-field"><label for="acfcs-ce-path"><?php esc_html_e('Theme-relative path','acf-craftstudio'); ?></label><input type="text" class="regular-text" id="acfcs-ce-path" name="rel_path" placeholder="/assets/js/hero.js" required></div>
<div class="acfcs-field"><label for="acfcs-ce-deps"><?php esc_html_e('Dependencies (comma)','acf-craftstudio'); ?></label><input type="text" id="acfcs-ce-deps" name="deps" placeholder="jquery"></div>
<div class="acfcs-field"><label for="acfcs-ce-strategy"><?php esc_html_e('Strategy','acf-craftstudio'); ?></label><select id="acfcs-ce-strategy" name="strategy"><option value="defer">defer</option><option value="async">async</option><option value="none">none</option></select></div>
<div class="acfcs-field acfcs-field-full"><div class="acfcs-check-grid"><label><input type="checkbox" name="in_footer" value="1" checked data-zidan="checkbox" data-zidan-label="<?php esc_attr_e('Footer','acf-craftstudio'); ?>"> <?php esc_html_e('Footer','acf-craftstudio'); ?></label> <label><input type="checkbox" name="filemtime" value="1" checked data-zidan="checkbox" data-zidan-label="filemtime() version"> <?php esc_html_e('filemtime() version','acf-craftstudio'); ?></label></div></div>
<div class="acfcs-field"><label for="acfcs-ce-condition"><?php esc_html_e('Load only when','acf-craftstudio'); ?></label><select id="acfcs-ce-condition" name="condition"><option value="none"><?php esc_html_e('Every page','acf-craftstudio'); ?></option><option value="page"><?php esc_html_e('Specific page (ID/slug)','acf-craftstudio'); ?></option><option value="post_type"><?php esc_html_e('Singular post type','acf-craftstudio'); ?></option><option value="archive"><?php esc_html_e('Post type archive','acf-craftstudio'); ?></option><option value="template"><?php esc_html_e('Page template','acf-craftstudio'); ?></option><option value="block"><?php esc_html_e('Post contains ACF block','acf-craftstudio'); ?></option><option value="layout"><?php esc_html_e('Flexible layout present','acf-craftstudio'); ?></option></select></div>
<div class="acfcs-field"><label for="acfcs-ce-value"><?php esc_html_e('Value','acf-craftstudio'); ?></label><input type="text" id="acfcs-ce-value" name="condition_value" placeholder="15 / page / block name"></div>
<div class="acfcs-field"><label for="acfcs-ce-field"><?php esc_html_e('Flexible field','acf-craftstudio'); ?></label><input type="text" id="acfcs-ce-field" name="layout_field" placeholder="sections"></div>
<div class="acfcs-field"><label for="acfcs-ce-layout"><?php esc_html_e('Layout','acf-craftstudio'); ?></label><input type="text" id="acfcs-ce-layout" name="layout" placeholder="hero"></div>
</div>
<div class="acfcs-card-actions"><button class="button button-primary"><?php esc_html_e('Generate','acf-craftstudio'); ?></button></div>
</form>

<form method="post" class="acfcs-card">
<?php wp_nonce_field('acfcs_enqueue'); ?><input type="hidden" name="acfcs_action" value="gen_guard">
<div class="acfcs-card-head"><span class="acfcs-icon-badge"><span class="dashicons dashicons-lock"></span></span><div><h2><?php esc_html_e('Duplicate-safe library enqueue','acf-craftstudio'); ?></h2><p class="acfcs-section-hint"><?php esc_html_e('Checks wp_script_is() and registered URLs before loading a shared library.','acf-craftstudio'); ?></p></div></div>
<div class="acfcs-field-grid">
<div class="acfcs-field acfcs-field-full"><fieldset data-zidan="radio-group" data-zidan-variant="button"><legend><?php esc_html_e('Type','acf-craftstudio'); ?></legend><label><input type="radio" name="type" value="script" checked> script</label> <label><input type="radio" name="type" value="style"> style</label></fieldset></div>
<div class="acfcs-field"><label for="acfcs-cg-handle"><?php esc_html_e('Handle','acf-craftstudio'); ?></label><input type="text" id="acfcs-cg-handle" name="handle" placeholder="swiper" required></div>
<div class="acfcs-field"><label for="acfcs-cg-path"><?php esc_html_e('Path','acf-craftstudio'); ?></label><input type="text" class="regular-text" id="acfcs-cg-path" name="rel_path" placeholder="/assets/js/vendor/swiper.js" required></div>
<div class="acfcs-field"><label for="acfcs-cg-deps"><?php esc_html_e('Deps','acf-craftstudio'); ?></label><input type="text" id="acfcs-cg-deps" name="deps"></div>
</div>
<div class="acfcs-card-actions"><button class="button"><?php esc_html_e('Generate guarded snippet','acf-craftstudio'); ?></button></div>
</form>
<form method="post" class="acfcs-card">
<?php wp_nonce_field('acfcs_enqueue'); ?><input type="hidden" name="acfcs_action" value="gen_dequeue">
<div class="acfcs-card-head"><span class="acfcs-icon-badge"><span class="dashicons dashicons-no"></span></span><div><h2><?php esc_html_e('Core Asset Dequeue Toggles','acf-craftstudio'); ?></h2><p class="acfcs-section-hint"><?php esc_html_e('Choose an asset type and the handles to remove. Core jQuery is never dequeued.','acf-craftstudio'); ?></p></div></div>
<div class="acfcs-field-grid">
<div class="acfcs-field acfcs-field-full"><fieldset data-zidan="radio-group" data-zidan-variant="button"><legend><?php esc_html_e('Type','acf-craftstudio'); ?></legend><label><input type="radio" name="type" value="script" checked> script</label> <label><input type="radio" name="type" value="style"> style</label></fieldset></div>
<div class="acfcs-field acfcs-field-full"><label for="acfcs-dq-handle"><?php esc_html_e('Handle(s) to dequeue, comma-separated','acf-craftstudio'); ?></label><input type="text" id="acfcs-dq-handle" name="handle" placeholder="swiper, aos" required></div>
</div>
<div class="acfcs-check-grid acfcs-check-grid--stack" style="margin-bottom:6px"><label><input type="checkbox" name="dq_block_library" value="1" data-zidan="checkbox" data-zidan-label="<?php esc_attr_e('Dequeue wp-block-library','acf-craftstudio'); ?>"> <?php esc_html_e('Dequeue wp-block-library','acf-craftstudio'); ?></label><label><input type="checkbox" name="dq_emojis" value="1" data-zidan="checkbox" data-zidan-label="<?php esc_attr_e('Disable WP Emojis','acf-craftstudio'); ?>"> <?php esc_html_e('Disable WP Emojis','acf-craftstudio'); ?></label></div>
<p class="description"><?php esc_html_e('Generates dequeue/deregister code at priority 100. Core jQuery is never dequeued — the generator refuses it with an explanatory comment.','acf-craftstudio'); ?></p>
<div class="acfcs-card-actions"><button class="button acfcs-card-foot"><?php esc_html_e('Generate dequeue snippet','acf-craftstudio'); ?></button></div>
</form>
<form method="post" class="acfcs-card">
<?php wp_nonce_field('acfcs_enqueue'); ?><input type="hidden" name="acfcs_action" value="gen_js">
<div class="acfcs-card-head"><span class="acfcs-icon-badge"><span class="dashicons dashicons-code-standards"></span></span><div><h2><?php esc_html_e('Safe jQuery & Double-Init Helper','acf-craftstudio'); ?></h2><p class="acfcs-section-hint"><?php esc_html_e('Wrap a jQuery snippet in a document-ready callback with a data-initialized guard.','acf-craftstudio'); ?></p></div></div>
<div class="acfcs-field-grid">
<div class="acfcs-field acfcs-field-full"><label for="acfcs-js-namespace"><?php esc_html_e('Component namespace','acf-craftstudio'); ?></label><input type="text" id="acfcs-js-namespace" name="namespace" placeholder="hero-slider" required></div>
<div class="acfcs-field acfcs-field-full"><label for="acfcs-raw-js"><?php esc_html_e('Paste raw jQuery / JS snippet (optional)','acf-craftstudio'); ?></label><textarea class="large-text code" id="acfcs-raw-js" name="raw_js" rows="6" data-no-zidan placeholder="$('.hero').slick({ dots: true });"></textarea></div>
</div>
<div class="acfcs-card-actions"><button class="button"><?php esc_html_e('Wrap Safely with data-initialized','acf-craftstudio'); ?></button></div>
</form>
</div>

<?php if($snippet): ?><div class="acfcs-card"><h3><?php esc_html_e('Generated PHP','acf-craftstudio'); ?></h3><pre class="acfcs-code" data-acfcs-copy><?php echo esc_html($snippet); ?></pre></div><?php endif; ?>
<?php if($js_snippet): ?><div class="acfcs-card"><h3><?php esc_html_e('Generated JS','acf-craftstudio'); ?></h3><pre class="acfcs-code" data-acfcs-copy><?php echo esc_html($js_snippet); ?></pre></div><?php endif; ?>
</div></div>
</div>
