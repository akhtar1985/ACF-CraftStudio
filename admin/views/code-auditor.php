<?php
if (!defined('ABSPATH')) { exit; }
// View template: variables below are include-scope locals passed by the renderer, not globals.
// phpcs:ignoreFile WordPress.NamingConventions.PrefixAllGlobals

$settings=$plugin->get_settings(); $limit=(int)($settings['scan_file_limit']??500);
$slug_result=null; $acfcs_baseline_notice='';
if (!empty($_POST['acfcs_action']) && sanitize_key(wp_unslash($_POST['acfcs_action']))==='validate_slug') {
    check_admin_referer('acfcs_auditor');
    if (!current_user_can('manage_options')) wp_die(esc_html__('Forbidden.','acf-craftstudio'));
    $slug_result=$plugin->auditor->validate_slug(sanitize_text_field(wp_unslash($_POST['slug']??'')), sanitize_key(wp_unslash($_POST['kind']??'post_type')), true);
}
if (!empty($_POST['acfcs_action']) && in_array(sanitize_key(wp_unslash($_POST['acfcs_action'])), array('set_baseline','clear_baseline'), true)) {
    check_admin_referer('acfcs_auditor');
    if (!current_user_can('manage_options')) wp_die(esc_html__('Forbidden.','acf-craftstudio'));
    if ('set_baseline'===sanitize_key(wp_unslash($_POST['acfcs_action']))) {
        $bscan=$plugin->auditor->scan_theme($limit); $bitems=array();
        foreach($bscan['issues'] as $bi){ $bitems[]=($bi['rule']??'').'|'.($bi['file']??'').'|'.($bi['line']??0); }
        update_option('acfcs_audit_baseline', array('time'=>gmdate('c'),'items'=>$bitems));
        $acfcs_baseline_notice=sprintf(/* translators: %d: number */ __('Baseline saved (%d findings).','acf-craftstudio'), count($bitems));
    } else {
        delete_option('acfcs_audit_baseline');
        $acfcs_baseline_notice=__('Baseline cleared.','acf-craftstudio');
    }
}
$scan=$plugin->auditor->scan_theme($limit);
$acfcs_unfiltered_issues=$scan['issues'];
$registered=$plugin->auditor->audit_registered();
// Scan toolbar (GET): scope subfolder + enabled checks.
$acfcs_scope = isset($_GET['acfcs_scope']) ? sanitize_key(wp_unslash($_GET['acfcs_scope'])) : 'theme';
$acfcs_sub = isset($_GET['acfcs_subfolder']) ? trim(sanitize_text_field(wp_unslash($_GET['acfcs_subfolder'])), '/') : '';
$acfcs_checks = isset($_GET['acfcs_checks']) ? array_map('sanitize_key', (array) wp_unslash($_GET['acfcs_checks'])) : array('query_posts','reset','unbounded','no_found','echo','deprecated','security','slug','other');
if('subfolder'===$acfcs_scope && ''!==$acfcs_sub){
    $needle = '/'.$acfcs_sub.'/';
    $scan['issues'] = array_values(array_filter($scan['issues'], function($i) use ($needle){ return false!==strpos('/'.$i['file'], $needle); }));
    $scan['count'] = count(array_filter($scan['files'], function($f) use ($needle){ return false!==strpos(str_replace('\\','/',$f), $needle); }));
}
$rule_map = $plugin->auditor->rule_map();
$enabled_rules = array();
foreach($acfcs_checks as $ck){ if(isset($rule_map[$ck])) $enabled_rules = array_merge($enabled_rules, $rule_map[$ck]); }
$acfcs_other = in_array('other', $acfcs_checks, true);
$acfcs_known_rules = array();
foreach($rule_map as $acfcs_rs){ $acfcs_known_rules = array_merge($acfcs_known_rules, $acfcs_rs); }
if(isset($_GET['acfcs_checks'])){
    $scan['issues'] = array_values(array_filter($scan['issues'], function($i) use ($enabled_rules,$acfcs_other,$acfcs_known_rules){
        if(in_array($i['rule'], $enabled_rules, true)) return true;
        return $acfcs_other && !in_array($i['rule'], $acfcs_known_rules, true);
    }));
}
$slug_enabled = in_array('slug', $acfcs_checks, true);
$acfcs_baseline=get_option('acfcs_audit_baseline', null);
$acfcs_diff=$plugin->auditor->baseline_diff($acfcs_unfiltered_issues);
$acfcs_new_count=$acfcs_diff['new_count']; $acfcs_resolved_count=$acfcs_diff['resolved_count'];
$acfcs_new_items=$acfcs_diff['new']; $acfcs_resolved_items=$acfcs_diff['resolved'];
?>
<div class="wrap acfcs-wrap tf-dev-wrap acfcs-page-auditor">
<?php include __DIR__ . '/partials/header.php'; ?>
<div class="acfcs-layout"><?php include __DIR__ . '/partials/sidenav.php'; ?><div class="acfcs-main">
<h1><?php esc_html_e('Code & Query Auditor','acf-craftstudio'); ?></h1>
<p class="acfcs-lead"><?php esc_html_e('Read-only scan of the active theme. Nothing is edited automatically — use Old vs Refined below, apply manually, then re-run verification.','acf-craftstudio'); ?></p>
<p class="acfcs-section-hint"><?php esc_html_e('Suppress a known/accepted finding with a comment: `// acfcs-ignore` (own line → next line, trailing → same line), optionally scoped: `// acfcs-ignore unbounded-query`. `// acfcs-ignore-file` silences the whole file.','acf-craftstudio'); ?></p>

<form method="get" class="acfcs-scanbar">
<input type="hidden" name="page" value="acfcs-auditor">
<div class="acfcs-field"><fieldset data-zidan="radio-group" data-zidan-variant="button"><legend><?php esc_html_e('Scope','acf-craftstudio'); ?></legend><label><input type="radio" name="acfcs_scope" value="theme"<?php checked($acfcs_scope,'theme'); ?>> <?php esc_html_e('Active Theme','acf-craftstudio'); ?></label> <label><input type="radio" name="acfcs_scope" value="subfolder"<?php checked($acfcs_scope,'subfolder'); ?>> <?php esc_html_e('Specific Subfolder','acf-craftstudio'); ?></label></fieldset></div>
<div class="acfcs-field" id="acfcs-subfolder-wrap"><label for="acfcs-subfolder"><?php esc_html_e('Subfolder path','acf-craftstudio'); ?></label><input type="text" class="regular-text code" id="acfcs-subfolder" name="acfcs_subfolder" value="<?php echo esc_attr($acfcs_sub); ?>" placeholder="inc/ or template-parts/blocks"></div>
<fieldset class="acfcs-scan-checks"><legend><?php esc_html_e('Checks','acf-craftstudio'); ?></legend><div class="acfcs-check-grid">
<label><input type="checkbox" name="acfcs_checks[]" value="query_posts" <?php checked(in_array('query_posts',$acfcs_checks,true)); ?> data-zidan="checkbox" data-zidan-variant="button" data-zidan-label="query_posts()"> query_posts()</label>
<label><input type="checkbox" name="acfcs_checks[]" value="reset" <?php checked(in_array('reset',$acfcs_checks,true)); ?> data-zidan="checkbox" data-zidan-variant="button" data-zidan-label="<?php esc_attr_e('Missing wp_reset_postdata()','acf-craftstudio'); ?>"> <?php esc_html_e('Missing wp_reset_postdata()','acf-craftstudio'); ?></label>
<label><input type="checkbox" name="acfcs_checks[]" value="unbounded" <?php checked(in_array('unbounded',$acfcs_checks,true)); ?> data-zidan="checkbox" data-zidan-variant="button" data-zidan-label="<?php esc_attr_e('Unbounded -1 Query','acf-craftstudio'); ?>"> <?php esc_html_e('Unbounded -1 Query','acf-craftstudio'); ?></label>
<label><input type="checkbox" name="acfcs_checks[]" value="no_found" <?php checked(in_array('no_found',$acfcs_checks,true)); ?> data-zidan="checkbox" data-zidan-variant="button" data-zidan-label="<?php esc_attr_e('Missing no_found_rows','acf-craftstudio'); ?>"> <?php esc_html_e('Missing no_found_rows','acf-craftstudio'); ?></label>
<label><input type="checkbox" name="acfcs_checks[]" value="echo" <?php checked(in_array('echo',$acfcs_checks,true)); ?> data-zidan="checkbox" data-zidan-variant="button" data-zidan-label="<?php esc_attr_e('Escaping & Input','acf-craftstudio'); ?>"> <?php esc_html_e('Escaping & Input','acf-craftstudio'); ?></label>
<label><input type="checkbox" name="acfcs_checks[]" value="deprecated" <?php checked(in_array('deprecated',$acfcs_checks,true)); ?> data-zidan="checkbox" data-zidan-variant="button" data-zidan-label="<?php esc_attr_e('Deprecated / Removed APIs','acf-craftstudio'); ?>"> <?php esc_html_e('Deprecated / Removed APIs','acf-craftstudio'); ?></label>
<label><input type="checkbox" name="acfcs_checks[]" value="security" <?php checked(in_array('security',$acfcs_checks,true)); ?> data-zidan="checkbox" data-zidan-variant="button" data-zidan-label="<?php esc_attr_e('Security Risks','acf-craftstudio'); ?>"> <?php esc_html_e('Security Risks','acf-craftstudio'); ?></label>
<label><input type="checkbox" name="acfcs_checks[]" value="other" <?php checked(in_array('other',$acfcs_checks,true)); ?> data-zidan="checkbox" data-zidan-variant="button" data-zidan-label="<?php esc_attr_e('All Other Rules','acf-craftstudio'); ?>"> <?php esc_html_e('All Other Rules','acf-craftstudio'); ?></label>
<label><input type="checkbox" name="acfcs_checks[]" value="slug" <?php checked($slug_enabled); ?> data-zidan="checkbox" data-zidan-variant="button" data-zidan-label="<?php esc_attr_e('Slug / Rewrite Risks','acf-craftstudio'); ?>"> <?php esc_html_e('Slug / Rewrite Risks','acf-craftstudio'); ?></label>
</div></fieldset>
<button class="button button-primary" type="submit"><?php esc_html_e('Run Theme & Query Audit','acf-craftstudio'); ?></button>
</form>

<form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" style="margin:0 0 12px">
<?php wp_nonce_field('acfcs_export_audit'); ?>
<input type="hidden" name="action" value="acfcs_export_audit">
<input type="hidden" name="acfcs_scope" value="<?php echo esc_attr($acfcs_scope); ?>">
<input type="hidden" name="acfcs_subfolder" value="<?php echo esc_attr($acfcs_sub); ?>">
<?php if(isset($_GET['acfcs_checks'])): ?><input type="hidden" name="acfcs_filtered" value="1"><?php endif; ?>
<?php foreach($acfcs_checks as $acfcs_ck): ?><input type="hidden" name="acfcs_checks[]" value="<?php echo esc_attr($acfcs_ck); ?>"><?php endforeach; ?>
<label for="acfcs-export-format" class="screen-reader-text"><?php esc_html_e('Export format','acf-craftstudio'); ?></label>
<select id="acfcs-export-format" name="acfcs_format">
<option value="json"><?php esc_html_e('JSON','acf-craftstudio'); ?></option>
<option value="checkstyle"><?php esc_html_e('Checkstyle XML (CI)','acf-craftstudio'); ?></option>
<option value="csv"><?php esc_html_e('CSV','acf-craftstudio'); ?></option>
</select>
<button class="button" type="submit"><span class="dashicons dashicons-download" style="vertical-align:text-top"></span> <?php esc_html_e('Export findings','acf-craftstudio'); ?></button>
<span class="description"><?php esc_html_e('Exports the findings above (current scope + checks). Checkstyle XML works with PHPCS-compatible CI reporters.','acf-craftstudio'); ?></span>
</form>

<?php if($acfcs_baseline_notice): ?><div class="notice notice-success is-dismissible"><p><?php echo esc_html($acfcs_baseline_notice); ?></p></div><?php endif; ?>
<?php if(is_array($acfcs_baseline)): ?>
<div class="notice notice-info"><p><strong><?php esc_html_e('Baseline:','acf-craftstudio'); ?></strong> <?php printf(/* translators: 1: text, 2: number, 3: number */ esc_html__('saved %1$s · +%2$d new · −%3$d resolved since baseline.','acf-craftstudio'), esc_html($acfcs_baseline['time']??''), (int)$acfcs_new_count, (int)$acfcs_resolved_count); ?> <form method="post" style="display:inline"><?php wp_nonce_field('acfcs_auditor'); ?><input type="hidden" name="acfcs_action" value="clear_baseline"><button class="button button-small" type="submit"><?php esc_html_e('Clear baseline','acf-craftstudio'); ?></button></form></p>
<?php if($acfcs_new_items): ?><details style="margin-top:6px"><summary><?php printf(/* translators: %d: number */ esc_html__('%d new finding(s)','acf-craftstudio'), count($acfcs_new_items)); ?></summary><ul><?php foreach($acfcs_new_items as $acfcs_nit) echo '<li><code>'.esc_html($acfcs_nit).'</code></li>'; ?></ul></details><?php endif; ?>
<?php if($acfcs_resolved_items): ?><details style="margin-top:6px"><summary><?php printf(/* translators: %d: number */ esc_html__('%d resolved since baseline','acf-craftstudio'), count($acfcs_resolved_items)); ?></summary><ul><?php foreach($acfcs_resolved_items as $acfcs_rit) echo '<li><code>'.esc_html($acfcs_rit).'</code></li>'; ?></ul></details><?php endif; ?>
</div>
<?php else: ?>
<form method="post" style="margin:0 0 12px"><?php wp_nonce_field('acfcs_auditor'); ?><input type="hidden" name="acfcs_action" value="set_baseline"><button class="button" type="submit"><span class="dashicons dashicons-flag" style="vertical-align:text-top"></span> <?php esc_html_e('Save current findings as baseline','acf-craftstudio'); ?></button> <span class="description"><?php esc_html_e('Later runs show +new / −resolved counts against this snapshot.','acf-craftstudio'); ?></span></form>
<?php endif; ?>

<details style="margin:0 0 12px">
<summary><?php esc_html_e('Copyable summary (counts by rule)','acf-craftstudio'); ?></summary>
<?php $acfcs_rule_counts=array(); $acfcs_sev_counts=array('critical'=>0,'warning'=>0,'notice'=>0); foreach($scan['issues'] as $acfcs_i){ $acfcs_r=$acfcs_i['rule']??'unknown'; $acfcs_rule_counts[$acfcs_r]=($acfcs_rule_counts[$acfcs_r]??0)+1; if(isset($acfcs_sev_counts[$acfcs_i['severity']])) $acfcs_sev_counts[$acfcs_i['severity']]++; } arsort($acfcs_rule_counts);
$acfcs_file_counts=array(); foreach($scan['issues'] as $acfcs_i){ $acfcs_f=$acfcs_i['file']??''; if(''!==$acfcs_f) $acfcs_file_counts[$acfcs_f]=($acfcs_file_counts[$acfcs_f]??0)+1; } arsort($acfcs_file_counts);
$acfcs_users_total = function_exists('count_users') ? (int) (count_users()['total_users'] ?? 0) : 0;
if (!function_exists('get_plugins') && is_readable(ABSPATH . 'wp-admin/includes/plugin.php')) { require_once ABSPATH . 'wp-admin/includes/plugin.php'; }
$acfcs_inactive_plugins = function_exists('get_plugins') ? max(0, count(get_plugins()) - count((array)get_option('active_plugins', array()))) : 0;
$acfcs_summary_lines=array('ACF CraftStudio Auditor summary — '.get_stylesheet().' · v'.ACFCS_VERSION,'Site: '.home_url('/'),'Admin: '.admin_url(),'Site title: '.get_bloginfo('name'),'Tagline: '.(get_bloginfo('description') ?: '—'),'Language: '.get_bloginfo('language'),'Timezone: '.wp_timezone_string(),'Date format: '.get_option('date_format'),'Time format: '.get_option('time_format'),'Theme: '.wp_get_theme()->get('Name').' ('.get_stylesheet().')','Theme version: '.wp_get_theme()->get('Version'),'Generated: '.gmdate('c'),'WordPress: '.get_bloginfo('version'),'PHP: '.PHP_VERSION,'User: '.wp_get_current_user()->user_login,'Roles: '.implode(', ', (array)wp_get_current_user()->roles),'PHP memory limit: '.ini_get('memory_limit'),'Memory peak: '.size_format(function_exists('memory_get_peak_usage') ? memory_get_peak_usage() : 0),'Queries (this page): '.get_num_queries(),'Object cache: '.(wp_using_ext_object_cache() ? 'on' : 'off'),'Multisite: '.(is_multisite() ? 'on' : 'off'),'WP_DEBUG_DISPLAY: '.((defined('WP_DEBUG_DISPLAY') && WP_DEBUG_DISPLAY) ? 'on' : 'off'),'WP_DEBUG_LOG: '.((defined('WP_DEBUG_LOG') && WP_DEBUG_LOG) ? (is_string(WP_DEBUG_LOG) ? WP_DEBUG_LOG : 'on') : 'off'),'Posts per page: '.get_option('posts_per_page'),'Published posts/pages: '.(wp_count_posts('post')->publish ?? 0).'/'.(wp_count_posts('page')->publish ?? 0),'Media attachments: '.(wp_count_posts('attachment')->inherit ?? 0),'Categories: '.(int) wp_count_terms('category'),'Tags: '.(int) wp_count_terms('post_tag'),'Users: '.$acfcs_users_total,'Approved comments: '.(wp_count_comments()->approved ?? 0),'Pending comments: '.(wp_count_comments()->moderation ?? 0),'Spam comments: '.(wp_count_comments()->spam ?? 0),'Trashed comments: '.(wp_count_comments()->trash ?? 0),'Total comments: '.(wp_count_comments()->total_comments ?? 0),'Trashed posts: '.(wp_count_posts('post')->trash ?? 0),'Draft posts: '.(wp_count_posts('post')->draft ?? 0),'Private posts: '.(wp_count_posts('post')->private ?? 0),'Pending posts: '.(wp_count_posts('post')->pending ?? 0),'Future posts: '.(wp_count_posts('post')->future ?? 0),'Auto-draft posts: '.(wp_count_posts('post')->{'auto-draft'} ?? 0),'Draft pages: '.(wp_count_posts('page')->draft ?? 0),'Pending pages: '.(wp_count_posts('page')->pending ?? 0),'Private pages: '.(wp_count_posts('page')->private ?? 0),'Trash pages: '.(wp_count_posts('page')->trash ?? 0),'Future pages: '.(wp_count_posts('page')->future ?? 0),'Auto-draft pages: '.(wp_count_posts('page')->{'auto-draft'} ?? 0),'Total posts: '.array_sum((array) wp_count_posts('post')),'Total pages: '.array_sum((array) wp_count_posts('page')),'Default role: '.get_option('default_role'),'SAVEQUERIES: '.((defined('SAVEQUERIES') && SAVEQUERIES) ? 'on' : 'off'),'WP_DEBUG: '.((defined('WP_DEBUG') && WP_DEBUG) ? 'on' : 'off'),'Page time: '.timer_stop().'s','Parent theme: '.get_template(),'Parent version: '.(wp_get_theme(get_template())->get('Version') ?: '—'),'Active plugins: '.count((array)get_option('active_plugins', array())),'Inactive plugins: '.$acfcs_inactive_plugins,'Total plugins: '.(count((array)get_option('active_plugins', array())) + $acfcs_inactive_plugins),'Scope: '.$acfcs_scope.(''!==$acfcs_sub?' ('.$acfcs_sub.')':''),'Checks: '.implode(', ',$acfcs_checks),'Files scanned: '.$scan['count'],'Scan limit: '.$limit,'Findings: '.count($scan['issues']).' (critical '.$acfcs_sev_counts['critical'].', warning '.$acfcs_sev_counts['warning'].', notice '.$acfcs_sev_counts['notice'].')','Files with findings: '.count($acfcs_file_counts),'');
foreach($acfcs_rule_counts as $acfcs_r=>$acfcs_c){ $acfcs_summary_lines[]=$acfcs_r.': '.$acfcs_c; }
if(is_array($acfcs_baseline)){ $acfcs_summary_lines[]=''; $acfcs_summary_lines[]='Baseline ('.($acfcs_baseline['time']??'').'): +'.$acfcs_new_count.' new, −'.$acfcs_resolved_count.' resolved'; }
if($acfcs_file_counts){ $acfcs_summary_lines[]=''; $acfcs_summary_lines[]='Top files:'; foreach(array_slice($acfcs_file_counts,0,5,true) as $acfcs_f=>$acfcs_c){ $acfcs_summary_lines[]=$acfcs_f.': '.$acfcs_c; } }
$acfcs_summary_lines[]=''; $acfcs_summary_lines[]='— ACF CraftStudio Code Auditor v'.ACFCS_VERSION; ?>
<pre class="acfcs-code" data-acfcs-copy><?php echo esc_html(implode("\n",$acfcs_summary_lines)); ?></pre>
</details>

<div class="acfcs-stats">
<li><span class="dashicons dashicons-media-document"></span><strong><?php echo esc_html((string)$scan['count']); ?></strong><span><?php esc_html_e('PHP files scanned','acf-craftstudio'); ?><?php echo $scan['limited']?' †':''; ?></span></li>
<li><span class="dashicons dashicons-warning"></span><strong><?php echo esc_html((string)$scan['summary']['critical']); ?></strong><span><?php esc_html_e('critical','acf-craftstudio'); ?></span></li>
<li><span class="dashicons dashicons-flag"></span><strong><?php echo esc_html((string)$scan['summary']['warning']); ?></strong><span><?php esc_html_e('warnings','acf-craftstudio'); ?></span></li>
<li><span class="dashicons dashicons-info"></span><strong><?php echo esc_html((string)$scan['summary']['notice']); ?></strong><span><?php esc_html_e('notices','acf-craftstudio'); ?></span></li>
</div>

<?php if(empty($scan['issues'])): ?><div class="notice notice-success"><p>✓ <?php esc_html_e('No issues found by the current rules.','acf-craftstudio'); ?></p></div><?php else: ?>
<div class="acfcs-inventory-toolbar"><div class="acfcs-segmented" role="group" aria-label="<?php esc_attr_e('Severity filter','acf-craftstudio'); ?>"><button type="button" class="button button-small acfcs-sev-filter" data-sev="all" aria-pressed="true"><?php esc_html_e('All','acf-craftstudio'); ?></button> <button type="button" class="button button-small acfcs-sev-filter" data-sev="critical" aria-pressed="false"><?php esc_html_e('Critical','acf-craftstudio'); ?></button> <button type="button" class="button button-small acfcs-sev-filter" data-sev="warning" aria-pressed="false"><?php esc_html_e('Warning','acf-craftstudio'); ?></button> <button type="button" class="button button-small acfcs-sev-filter" data-sev="notice" aria-pressed="false"><?php esc_html_e('Notice','acf-craftstudio'); ?></button></div> <div class="acfcs-field acfcs-filter-label"><label for="acfcs-audit-filter"><?php esc_html_e('Filter results','acf-craftstudio'); ?></label><input type="search" id="acfcs-audit-filter" class="acfcs-row-filter" data-target="acfcs-audit-tbody" data-count="acfcs-audit-count" data-zidan="input" data-zidan-label="<?php esc_attr_e('Filter by rule, file or code…','acf-craftstudio'); ?>" data-zidan-icon="search" data-zidan-clear placeholder="<?php esc_attr_e('Filter by rule, file or code…','acf-craftstudio'); ?>"></div><span class="acfcs-inventory-count" id="acfcs-audit-count"></span></div>
<div class="acfcs-table-scroll"><table class="widefat striped acfcs-audit">
<thead><tr><th><?php esc_html_e('Issue Type','acf-craftstudio'); ?></th><th><?php esc_html_e('File & Line','acf-craftstudio'); ?></th><th><?php esc_html_e('Why It Matters','acf-craftstudio'); ?></th><th><?php esc_html_e('Recommended Fix','acf-craftstudio'); ?></th><th><?php esc_html_e('Inspect','acf-craftstudio'); ?></th></tr></thead><tbody id="acfcs-audit-tbody">
<?php foreach($scan['issues'] as $i_idx=>$i): ?>
<tr class="acfcs-sev-<?php echo esc_attr($i['severity']); ?>">
<td><span class="acfcs-pill acfcs-pill-<?php echo esc_attr($i['severity']); ?>"><?php echo esc_html($i['severity']); ?></span><br><code><?php echo esc_html($i['rule']); ?></code></td>
<td><code><?php echo esc_html($i['file']); ?>:<?php echo esc_html((string)$i['line']); ?></code></td>
<td><?php echo esc_html($i['message']); ?></td>
<td><pre class="acfcs-code-sm" data-acfcs-copy><?php echo esc_html($i['fix']); ?></pre></td>
<td><template id="acfcs-issue-old-<?php echo esc_attr((string)$i_idx); ?>"><?php echo esc_html($i['code']); ?></template><template id="acfcs-issue-new-<?php echo esc_attr((string)$i_idx); ?>"><?php echo esc_html($i['fix']); ?></template><button type="button" class="button button-small acfcs-inspect-btn" data-idx="<?php echo esc_attr((string)$i_idx); ?>"><?php esc_html_e('Inspect','acf-craftstudio'); ?></button></td>
</tr>
<?php endforeach; ?>
</tbody></table></div>

<div class="acfcs-card" id="acfcs-diff-panel">
<div class="acfcs-card-head"><span class="acfcs-icon-badge"><span class="dashicons dashicons-columns"></span></span><div><h2><?php esc_html_e('Side-by-Side Comparison','acf-craftstudio'); ?></h2><p class="acfcs-section-hint"><?php esc_html_e('Click Inspect on any finding to compare existing theme code with the refined WordPress code.','acf-craftstudio'); ?></p></div></div>
<div class="acfcs-grid acfcs-diff-grid">
<div class="acfcs-diff-box"><h3><?php esc_html_e('Current Code','acf-craftstudio'); ?></h3><pre class="acfcs-code" id="acfcs-diff-old"><?php echo esc_html($scan['issues'][0]['code'] ?? '—'); ?></pre></div>
<div class="acfcs-diff-box"><h3><?php esc_html_e('Refined Modern Code','acf-craftstudio'); ?></h3><pre class="acfcs-code" data-acfcs-copy id="acfcs-diff-new"><?php echo esc_html($scan['issues'][0]['fix'] ?? '—'); ?></pre></div>
</div>
</div>
<?php endif; ?>
<p class="description"><?php esc_html_e('WP_Query and echo/superglobal checks are statement/token based; other checks are patterns. A flagged line is a prompt to verify. Prefer new WP_Query() + wp_reset_postdata() + no_found_rows for non-paginated lists.','acf-craftstudio'); ?></p>

<?php if($slug_enabled): ?>
<div class="acfcs-card">
<div class="acfcs-card-head"><span class="acfcs-icon-badge"><span class="dashicons dashicons-list-view"></span></span><div><h2><?php esc_html_e('Registered CPT / Taxonomy slugs','acf-craftstudio'); ?></h2></div></div>
<div class="acfcs-table-scroll acfcs-table-scroll--sm"><table class="widefat striped"><thead><tr><th><?php esc_html_e('Slug','acf-craftstudio'); ?></th><th><?php esc_html_e('Label','acf-craftstudio'); ?></th><th><?php esc_html_e('Rewrite','acf-craftstudio'); ?></th><th><?php esc_html_e('Status','acf-craftstudio'); ?></th></tr></thead><tbody>
<?php foreach(array_merge($registered['post_types'],$registered['taxonomies']) as $r): ?>
<tr><td><code><?php echo esc_html($r['slug']); ?></code></td><td><?php echo esc_html($r['label']); ?></td><td><code><?php echo esc_html($r['rewrite']??'—'); ?></code></td><td><?php echo $r['valid']?'✓':'<span class="acfcs-pill acfcs-pill-warning">'.esc_html__('check','acf-craftstudio').'</span>'; ?><?php foreach($r['issues'] as $iss) echo '<br><small>'.esc_html($iss['message']).'</small>'; ?></td></tr>
<?php endforeach; ?>
</tbody></table></div>
</div>
<?php endif; ?>

<div class="acfcs-grid">
<form method="post" class="acfcs-card">
<?php wp_nonce_field('acfcs_auditor'); ?><input type="hidden" name="acfcs_action" value="validate_slug">
<div class="acfcs-card-head"><span class="acfcs-icon-badge"><span class="dashicons dashicons-yes-alt"></span></span><div><h2><?php esc_html_e('Slug & rewrite validator','acf-craftstudio'); ?></h2></div></div>
<p><label><?php esc_html_e('Slug','acf-craftstudio'); ?> <input type="text" name="slug" required placeholder="my-content"></label>
<label><?php esc_html_e('Kind','acf-craftstudio'); ?> <select name="kind"><option value="post_type">post_type</option><option value="taxonomy">taxonomy</option><option value="rewrite">rewrite</option></select></label></p>
<button class="button button-primary"><?php esc_html_e('Validate','acf-craftstudio'); ?></button>
<?php if($slug_result): ?><div class="acfcs-slug-result"><p><?php echo $slug_result['valid']?'✓':'⚠'; ?> <code><?php echo esc_html($slug_result['slug']); ?></code> (<?php echo esc_html($slug_result['kind']); ?>)</p><ul><?php foreach($slug_result['issues'] as $iss) echo '<li><strong>'.esc_html($iss['severity']).'</strong> — '.esc_html($iss['message']).'</li>'; if(empty($slug_result['issues'])) echo '<li>'.esc_html__('No issues.','acf-craftstudio').'</li>'; ?></ul></div><?php endif; ?>
<p class="description"><?php esc_html_e('Also audit flush_rewrite_rules() calls in the scan above — keep them behind activation or an explicit admin action.','acf-craftstudio'); ?></p>
</form>

<div class="acfcs-card">
<div class="acfcs-card-head"><span class="acfcs-icon-badge"><span class="dashicons dashicons-lightbulb"></span></span><div><h2><?php esc_html_e('Slug examples','acf-craftstudio'); ?></h2></div></div>
<ul class="acfcs-list">
<li>✓ <code>hero-banner</code>, <code>case-studies</code>, <code>product_cat</code></li>
<li>✗ <code>post</code> <small>— reserved</small></li>
<li>✗ <code>wp_shop</code> <small>— wp_ prefix is reserved</small></li>
<li>✗ <code>BAD SLUG!</code> <small>— uppercase/punctuation</small></li>
<li>✗ <code>123</code> <small>— must start with a letter</small></li>
</ul>
<p><?php esc_html_e('Post types: max 20 characters (WordPress truncates longer slugs). Taxonomies: max 32. Rewrite slugs over ~100 characters deserve a conflict check. Registered slugs above are audited live on every load.','acf-craftstudio'); ?></p>
</div>
</div>
</div></div>
</div>
