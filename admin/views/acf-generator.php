<?php
if (!defined('ABSPATH')) { exit; }
// View template: variables below are include-scope locals passed by the renderer, not globals.
// phpcs:ignoreFile WordPress.NamingConventions.PrefixAllGlobals

$notice=''; $snippet=''; $mapped=null; $flex_result=null; $pro_snippet=''; $pro_file='acf-pro-snippet.php'; $group_json=''; $group_json_file='group.json'; $group_json_key=''; $import_preview=null;
// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- raw HTML markup is this tool's input; it is parsed, never stored or output unsanitized.
$acfcs_html_input = isset($_POST['html']) ? wp_unslash($_POST['html']) : '';
if (!empty($_POST['acfcs_action'])) {
    check_admin_referer('acfcs_generator');
    if (!current_user_can('manage_options')) wp_die(esc_html__('Forbidden.','acf-craftstudio'));
    $a=sanitize_key(wp_unslash($_POST['acfcs_action']));
    if($a==='gen_group'){ $r=$plugin->acf_generator->generate_snippet(sanitize_text_field(wp_unslash($_POST['group_key']??'')), $plugin->acf_generator->normalize_options($_POST)); $snippet=is_wp_error($r)?$r->get_error_message():$r; }
    elseif($a==='map_html'){ $mapped=$plugin->acf_generator->map_html($acfcs_html_input, array('image_return'=>sanitize_key(wp_unslash($_POST['image_return']??'array')))); }
    elseif($a==='write_mapped'){
        $mapped=$plugin->acf_generator->map_html($acfcs_html_input, array('image_return'=>sanitize_key(wp_unslash($_POST['image_return']??'array'))));
        $rel=sanitize_text_field(wp_unslash($_POST['target_path']??'template-parts/html-map.php'));
        $target=$plugin->scaffolder->safe_theme_path($rel);
        if(''===$target){ $notice=__('Invalid target path.','acf-craftstudio'); $flex_result=new WP_Error('acfcs_bad_path',__('Invalid target path.','acf-craftstudio')); }
        else { $contents="<?php\n/** Mapped by ACF CraftStudio */\ndefined('ABSPATH')||exit;\n?>\n".$mapped['snippet']; $w=$plugin->scaffolder->put_file($target,$contents,!empty($_POST['force'])); $notice=is_wp_error($w)?$w->get_error_message():sprintf(/* translators: 1: text, 2: text */ __('Mapped snippet written to %1$s (%2$s).','acf-craftstudio'), $plugin->scaffolder->relative_theme_path($target), $w['status']); if(is_wp_error($w)) $flex_result=$w; }
    }
    elseif($a==='write_flex'){ $flex_result=$plugin->acf_generator->write_flexible_partials(sanitize_text_field(wp_unslash($_POST['group_key']??'')), !empty($_POST['force'])); $notice=is_wp_error($flex_result)?$flex_result->get_error_message():__('Flexible partials written to template-parts/flexible/.','acf-craftstudio'); }
    elseif($a==='gen_options_page' || $a==='write_options_page'){
        $op_args = array(
            'page_title'      => sanitize_text_field(wp_unslash($_POST['op_title']??'')),
            'menu_title'      => sanitize_text_field(wp_unslash($_POST['op_menu_title']??'')),
            'menu_slug'       => sanitize_title(wp_unslash($_POST['op_slug']??'')),
            'capability'      => sanitize_key(wp_unslash($_POST['op_cap']??'manage_options')),
            'parent_slug'     => sanitize_title(wp_unslash($_POST['op_parent_slug']??'')),
            'icon_url'        => sanitize_text_field(wp_unslash($_POST['op_icon_url']??'')),
            'position'        => sanitize_text_field(wp_unslash($_POST['op_position']??'')),
            'updated_message' => sanitize_text_field(wp_unslash($_POST['op_updated_message']??'')),
            'redirect'        => !empty($_POST['op_redirect']),
        );
        $pro_snippet=$plugin->acf_generator->options_page_snippet($op_args);
        $pro_file='options-page.php';
        if($a==='write_options_page'){
            $wr=$plugin->acf_generator->write_pro_snippet($pro_snippet,'inc/acfcs-options-page.php',!empty($_POST['force']));
            $notice=is_wp_error($wr)?$wr->get_error_message():sprintf(/* translators: %s: text */ __('Options page snippet written to %s. Require it from functions.php (e.g. require_once get_stylesheet_directory() . \'/inc/acfcs-options-page.php\';) — activates on ACF PRO sites.','acf-craftstudio'),'inc/acfcs-options-page.php');
        }
    }
    elseif($a==='gen_front_form'){ $pro_snippet=$plugin->acf_generator->front_form_snippet(array('target'=>sanitize_key(wp_unslash($_POST['ff_target']??'new_post')),'groups'=>sanitize_text_field(wp_unslash($_POST['ff_groups']??'all')),'submit'=>sanitize_text_field(wp_unslash($_POST['ff_submit']??'')))); $pro_file='acf-front-form.php'; }
    elseif($a==='write_front_form'){ $pro_snippet=$plugin->acf_generator->front_form_snippet(array('target'=>sanitize_key(wp_unslash($_POST['ff_target']??'new_post')),'groups'=>sanitize_text_field(wp_unslash($_POST['ff_groups']??'all')),'submit'=>sanitize_text_field(wp_unslash($_POST['ff_submit']??'')))); $pro_file='acf-front-form.php'; $wr=$plugin->acf_generator->write_pro_snippet($pro_snippet,'template-parts/acfcs-front-form.php',!empty($_POST['force'])); $notice=is_wp_error($wr)?$wr->get_error_message():sprintf(/* translators: %s: text */ __('Front-end form snippet written to %s. Include it with get_template_part(\'template-parts/acfcs-front-form\') — runs on ACF PRO sites.','acf-craftstudio'),'template-parts/acfcs-front-form.php'); }
    elseif($a==='gen_group_json'){ $group_json_key=sanitize_text_field(wp_unslash($_POST['group_json_key']??'')); $gj=$plugin->acf_generator->group_json($group_json_key); if(is_wp_error($gj)){ $notice=$gj->get_error_message(); } else { $group_json=$gj; $group_json_file=sanitize_file_name($group_json_key?:'group').'.json'; } }
    elseif($a==='save_group_json'){ $group_json_key=sanitize_text_field(wp_unslash($_POST['group_json_key']??'')); $gj=$plugin->acf_generator->group_json($group_json_key); if(is_wp_error($gj)){ $notice=$gj->get_error_message(); } else { $group_json=$gj; $group_json_file=sanitize_file_name($group_json_key?:'group').'.json'; $sv=$plugin->acf_generator->save_group_json($group_json_key,!empty($_POST['force'])); $notice=is_wp_error($sv)?$sv->get_error_message():(('skipped'===($sv['status']??''))?sprintf(/* translators: %s: text */ __('Already exists: %s — tick Overwrite to replace it.','acf-craftstudio'),'acf-json/'.$group_json_file):sprintf(/* translators: 1: text, 2: text */ __('Group JSON saved to %1$s (%2$s).','acf-craftstudio'),'acf-json/'.$group_json_file,$sv['status']??'')); if(is_wp_error($sv)) $flex_result=$sv; } }
    elseif($a==='import_group_json'){
        $preview_key='acfcs_import_preview_'.get_current_user_id();
        if(!empty($_POST['acfcs_confirm_import'])){
            $pv=get_user_meta(get_current_user_id(),$preview_key,true);
            if(is_array($pv)&&isset($pv['data'])&&is_array($pv['data'])&&(!isset($pv['ts'])||time()-$pv['ts']<600)){
                $imp=$plugin->acf_generator->import_group_json($pv['data']);
                delete_user_meta(get_current_user_id(),$preview_key);
                $notice=is_wp_error($imp)?$imp->get_error_message():sprintf(/* translators: 1: text, 2: text, 3: number */ __('Group imported: %1$s (%2$s) — ID %3$d.','acf-craftstudio'), $imp['title'], $imp['key'], $imp['id']);
                if(is_wp_error($imp)) $flex_result=$imp;
            } else { delete_user_meta(get_current_user_id(),$preview_key); $notice=__('Import preview expired — upload the file again.','acf-craftstudio'); }
        } else {
            $f=$_FILES['group_json_file']??null; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- upload validated via is_uploaded_file + size cap below.
            if(!$f || !isset($f['tmp_name']) || !is_uploaded_file($f['tmp_name']) || (int)$f['size']>262144){ $notice=__('Upload a valid group JSON file (max 256 KB).','acf-craftstudio'); }
            else {
                $data=json_decode((string)file_get_contents($f['tmp_name']),true);
                $sum=is_array($data)?$plugin->acf_generator->summarize_group_json($data):new WP_Error('acfcs_bad_json',__('JSON must decode to a group object.','acf-craftstudio'));
                if(is_wp_error($sum)){ $notice=$sum->get_error_message(); $flex_result=$sum; }
                else { update_user_meta(get_current_user_id(),$preview_key,array('data'=>$data,'ts'=>time())); $import_preview=$sum; $notice=__('Review the import summary below, then confirm to import.','acf-craftstudio'); }
            }
        }
    }
    elseif($a==='import_group_zip'){
        $f=$_FILES['group_zip_file']??null; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- upload validated via is_uploaded_file + size cap below.
        if(!$f || !isset($f['tmp_name']) || !is_uploaded_file($f['tmp_name']) || (int)$f['size']>1048576){ $notice=__('Upload a valid groups zip file (max 1 MB).','acf-craftstudio'); }
        elseif(!class_exists('ZipArchive')){ $notice=__('ZipArchive is not available on this server.','acf-craftstudio'); }
        else {
            $zip=new ZipArchive(); $ok=0; $fail=0; $names=array();
            if(true===$zip->open($f['tmp_name'])){
                for($zi=0;$zi<$zip->numFiles;$zi++){
                    $ename=$zip->getNameIndex($zi);
                    if('.json'!==strtolower(substr((string)$ename,-5))) continue;
                    $raw=$zip->getFromIndex($zi); if(false===$raw) continue;
                    $imp=$plugin->acf_generator->import_group_json(json_decode($raw,true));
                    if(is_wp_error($imp)){ $fail++; } else { $ok++; $names[]=$imp['key']; }
                }
                $zip->close();
            }
            $notice=sprintf(/* translators: 1: number, 2: number */ __('Zip import: %1$d imported, %2$d failed.','acf-craftstudio'),$ok,$fail).($names?' '.implode(', ',$names):'');
        }
    }
    elseif($a==='save_mapped_json'){
        $mapped=$plugin->acf_generator->map_html($acfcs_html_input, array('image_return'=>sanitize_key(wp_unslash($_POST['image_return']??'array'))));
        $skeleton=array('key'=>'group_html_map','title'=>__('HTML Map (CraftStudio)','acf-craftstudio'),'fields'=>$mapped['fields'],'location'=>array(array(array('param'=>'post_type','operator'=>'==','value'=>'page'))),'menu_order'=>0,'position'=>'normal','style'=>'default','label_placement'=>'top','instruction_placement'=>'label','active'=>true);
        $json=wp_json_encode($skeleton,JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES);
        $sv=$plugin->scaffolder->put_file(get_stylesheet_directory().'/acf-json/group_html_map.json',(string)$json,!empty($_POST['force']));
        $notice=is_wp_error($sv)?$sv->get_error_message():(('skipped'===($sv['status']??''))?sprintf(/* translators: %s: text */ __('Already exists: %s — tick Overwrite to replace it.','acf-craftstudio'),'acf-json/group_html_map.json'):sprintf(/* translators: 1: text, 2: text */ __('Mapped JSON saved to %1$s (%2$s).','acf-craftstudio'),'acf-json/group_html_map.json',$sv['status']??''));
        if(is_wp_error($sv)) $flex_result=$sv;
    }
    elseif($a==='write_snippet'){
        $gen=$plugin->acf_generator->generate_snippet(sanitize_text_field(wp_unslash($_POST['group_key']??'')), $plugin->acf_generator->normalize_options($_POST));
        if(is_wp_error($gen)){ $notice=$gen->get_error_message(); $flex_result=$gen; }
        else {
            $rel=sanitize_text_field(wp_unslash($_POST['target_path']??''));
            if(''===$rel) $rel=sanitize_text_field(wp_unslash($_POST['partial_name']??''));
            if(''===$rel) $rel='template-parts/acf-generated.php';
            $target=$plugin->scaffolder->safe_theme_path($rel);
            if(''===$target){ $notice=__('Invalid target path.','acf-craftstudio'); $flex_result=new WP_Error('acfcs_bad_path',__('Invalid target path.','acf-craftstudio')); }
            else {
                $w=$plugin->scaffolder->put_file($target,$gen,!empty($_POST['force']));
                if(is_wp_error($w)){ $notice=$w->get_error_message(); $flex_result=$w; }
                else { $notice=sprintf(/* translators: 1: text, 2: text */ __('Snippet written to %1$s (%2$s).','acf-craftstudio'), $plugin->scaffolder->relative_theme_path($target), $w['status']); $snippet=$gen; }
            }
        }
    }
}
$groups=$plugin->acf_generator->field_groups();
$acfcs_public_types=get_post_types(array('public'=>true),'objects');
$acfcs_json_sync=array();
if(!empty($groups)){
    foreach($groups as $g){
        $acfcs_json_sync[]=array('group'=>$g,'drift'=>$plugin->acf_generator->group_drift($g['key']));
    }
}
$acfcs_json_orphans=array();
$acfcs_json_dir=trailingslashit(get_stylesheet_directory()).'acf-json';
if(is_dir($acfcs_json_dir)){
    $acfcs_known_keys=wp_list_pluck($groups,'key');
    foreach((array)glob($acfcs_json_dir.'/*.json') as $acfcs_jf){
        $acfcs_jk=basename($acfcs_jf,'.json');
        if(!in_array($acfcs_jk,$acfcs_known_keys,true)) $acfcs_json_orphans[]=$acfcs_jk;
    }
}
$acfcs_drift_labels=array('in_sync'=>__('In sync','acf-craftstudio'),'drift'=>__('Drift — DB differs from JSON','acf-craftstudio'),'missing'=>__('No acf-json file','acf-craftstudio'),'unreadable'=>__('JSON unreadable','acf-craftstudio'));
$acfcs_json_health=$plugin->acf_generator->validate_json_dir();
$acfcs_group_health=array();
foreach($groups as $g){
    $acfcs_gh=$plugin->acf_generator->group_health($g);
    if(!empty($acfcs_gh)) $acfcs_group_health[]=array('group'=>$g,'issues'=>$acfcs_gh);
}
?>
<div class="wrap acfcs-wrap tf-dev-wrap acfcs-page-generator">
<?php include __DIR__ . '/partials/header.php'; ?>
<div class="acfcs-layout"><?php include __DIR__ . '/partials/sidenav.php'; ?><div class="acfcs-main">
<h1><?php esc_html_e('ACF Generator','acf-craftstudio'); ?></h1>
<p class="acfcs-lead"><?php esc_html_e('Escaped get_field()/have_rows()/get_sub_field() templates, Flexible Content partials, and static-HTML mapping.','acf-craftstudio'); ?></p>
<?php if($notice): ?><div class="notice <?php echo is_wp_error($flex_result)?'notice-error':'notice-success'; ?> is-dismissible"><p><?php echo esc_html($notice); ?></p></div><?php endif; ?>
<?php if(!$plugin->acf_generator->acf_active()): ?><div class="notice notice-warning"><p><?php esc_html_e('ACF is not active — install/activate Advanced Custom Fields to list field groups. HTML mapping and block scaffolding (Dashboard) still work.','acf-craftstudio'); ?></p></div><?php endif; ?>

<form method="post" class="acfcs-card">
<?php wp_nonce_field('acfcs_generator'); ?><input type="hidden" name="acfcs_action" value="gen_group">
<div class="acfcs-card-head"><span class="acfcs-icon-badge"><span class="dashicons dashicons-editor-code"></span></span><div><h2><?php esc_html_e('Field group → template PHP','acf-craftstudio'); ?></h2><p class="acfcs-section-hint"><?php esc_html_e('Escaped get_field()/have_rows() output for a whole group, ready to paste into a template.','acf-craftstudio'); ?></p></div></div>
<?php if(empty($groups)): ?><p><?php esc_html_e('No published field groups found.','acf-craftstudio'); ?></p><?php else: ?>
<div class="acfcs-grid">
<div class="acfcs-subcard">
<h3><?php esc_html_e('Field Group','acf-craftstudio'); ?></h3>
<div class="acfcs-field-grid" style="grid-template-columns:1fr">
<div class="acfcs-field"><label for="acfcs-gen-group"><?php esc_html_e('Group (AJAX search)','acf-craftstudio'); ?></label><select id="acfcs-gen-group" name="group_key" class="regular-text" data-zidan-remote="field_groups"><?php foreach($groups as $g) echo '<option value="'.esc_attr($g['key']).'">'.esc_html($g['title']).' ('.esc_html($g['key']).') — '.esc_html((string)count($g['fields']??[])).' fields</option>'; ?></select></div>
<div class="acfcs-field"><fieldset data-zidan="radio-group" data-zidan-variant="button"><legend><?php esc_html_e('Image Return Type','acf-craftstudio'); ?></legend><label><input type="radio" name="image_return" value="array" checked> Array</label> <label><input type="radio" name="image_return" value="url"> URL</label> <label><input type="radio" name="image_return" value="id"> ID</label></fieldset></div>
</div>
<div class="acfcs-check-grid acfcs-check-grid--stack" style="margin-top:12px">
<label><input type="checkbox" name="include_escaping" value="1" checked data-zidan="checkbox" data-zidan-label="<?php esc_attr_e('Include Escaping','acf-craftstudio'); ?>"> <?php esc_html_e('Include Escaping','acf-craftstudio'); ?></label>
<label><input type="checkbox" name="include_empty" value="1" checked data-zidan="checkbox" data-zidan-label="<?php esc_attr_e('Include Empty Checks','acf-craftstudio'); ?>"> <?php esc_html_e('Include Empty Checks','acf-craftstudio'); ?></label>
<label><input type="checkbox" name="include_reset" value="1" data-zidan="checkbox" data-zidan-label="<?php esc_attr_e('Include wp_reset_postdata()','acf-craftstudio'); ?>"> <?php esc_html_e('Include wp_reset_postdata()','acf-craftstudio'); ?></label>
</div>
</div>
<div class="acfcs-subcard">
<h3><?php esc_html_e('Output Options','acf-craftstudio'); ?></h3>
<div class="acfcs-field-grid" style="grid-template-columns:1fr">
<div class="acfcs-field"><label for="acfcs-partial-name"><?php esc_html_e('Template Partial Name','acf-craftstudio'); ?></label><input type="text" class="regular-text code" id="acfcs-partial-name" name="partial_name" placeholder="template-parts/hero.php"></div>
<div class="acfcs-field"><fieldset data-zidan="radio-group" data-zidan-variant="button"><legend><?php esc_html_e('Escaping Strictness','acf-craftstudio'); ?></legend><label><input type="radio" name="strictness" value="standard" checked> Standard</label> <label><input type="radio" name="strictness" value="strict"> Strict</label></fieldset></div>
<div class="acfcs-field"><label for="acfcs-loop-type"><?php esc_html_e('Loop Type','acf-craftstudio'); ?></label><select id="acfcs-loop-type" name="loop_type"><option value="single"><?php esc_html_e('Single Group','acf-craftstudio'); ?></option><option value="repeater"><?php esc_html_e('Repeater (have_rows)','acf-craftstudio'); ?></option><option value="flexible"><?php esc_html_e('Flexible Content','acf-craftstudio'); ?></option><option value="wp_query"><?php esc_html_e('Custom WP_Query','acf-craftstudio'); ?></option></select></div>
<p class="description acfcs-field-full acfcs-wpquery-hint" style="margin:0"><?php esc_html_e('Repeater/Flexible render the loop field inside have_rows() (all layouts for Flexible); every other group field stays single-record. WP_Query options below apply only to the Custom WP_Query loop.','acf-craftstudio'); ?></p>
<div class="acfcs-field acfcs-wpquery-field"><label for="acfcs-posts-per-page"><?php esc_html_e('WP_Query: posts per page','acf-craftstudio'); ?></label><input type="number" id="acfcs-posts-per-page" min="1" max="100" step="1" name="posts_per_page" value="6" data-zidan="input" data-zidan-stepper="stacked"></div>
<div class="acfcs-field acfcs-wpquery-field"><label for="acfcs-post-type"><?php esc_html_e('Post type','acf-craftstudio'); ?></label><select id="acfcs-post-type" name="post_type"><?php foreach($acfcs_public_types as $acfcs_pt_slug=>$acfcs_pt){ echo '<option value="'.esc_attr($acfcs_pt_slug).'"'.selected('post',$acfcs_pt_slug,false).'>'.esc_html($acfcs_pt->label).' ('.esc_html($acfcs_pt_slug).')</option>'; } ?></select></div>
<div class="acfcs-field acfcs-wpquery-field"><label for="acfcs-q-orderby"><?php esc_html_e('Order by','acf-craftstudio'); ?></label><select id="acfcs-q-orderby" name="q_orderby"><option value="date">date</option><option value="modified">modified</option><option value="title">title</option><option value="menu_order">menu_order</option><option value="rand">rand</option></select></div>
<div class="acfcs-field acfcs-wpquery-field"><label for="acfcs-q-order"><?php esc_html_e('Order','acf-craftstudio'); ?></label><select id="acfcs-q-order" name="q_order"><option value="DESC">DESC</option><option value="ASC">ASC</option></select></div>
</div>
</div>
</div>
<div class="acfcs-card-actions"><button class="button button-primary acfcs-card-foot"><?php esc_html_e('Generate escaped template','acf-craftstudio'); ?></button>
<button class="button acfcs-card-foot" name="acfcs_action" value="write_snippet"><?php esc_html_e('Write PHP File to Theme','acf-craftstudio'); ?></button></div>
<?php endif; ?>
</form>

<form method="post" class="acfcs-card">
<?php wp_nonce_field('acfcs_generator'); ?><input type="hidden" name="acfcs_action" value="write_flex">
<div class="acfcs-card-head"><span class="acfcs-icon-badge"><span class="dashicons dashicons-layout"></span></span><div><h2><?php esc_html_e('Flexible Content partials','acf-craftstudio'); ?></h2><p class="acfcs-section-hint"><?php esc_html_e('Writes one template partial per layout plus a dispatcher into template-parts/flexible/.','acf-craftstudio'); ?></p></div></div>
<?php if(empty($groups)): ?><p>—</p><?php else: ?>
<div class="acfcs-field"><label for="acfcs-flex-group"><?php esc_html_e('Group (AJAX search)','acf-craftstudio'); ?></label><select id="acfcs-flex-group" name="group_key" class="regular-text" data-zidan-remote="field_groups"><?php foreach($groups as $g) echo '<option value="'.esc_attr($g['key']).'">'.esc_html($g['title']).'</option>'; ?></select></div>
<div class="acfcs-check-grid"><label><input type="checkbox" name="force" value="1" data-zidan="checkbox" data-zidan-label="<?php esc_attr_e('Overwrite existing partials','acf-craftstudio'); ?>"> <?php esc_html_e('Overwrite existing partials','acf-craftstudio'); ?></label></div>
<div class="acfcs-card-actions"><button class="button"><?php esc_html_e('Write template-parts/flexible/*.php','acf-craftstudio'); ?></button></div>
<?php endif; ?>
<?php if($flex_result && !is_wp_error($flex_result)): ?><ul><?php foreach($flex_result['files'] as $f) echo '<li><code>'.esc_html($f['file']).'</code> — '.esc_html($f['status']).'</li>'; ?></ul><?php endif; ?>
</form>

<form method="post" class="acfcs-card">
<?php wp_nonce_field('acfcs_generator'); ?><input type="hidden" name="acfcs_action" value="map_html">
<div class="acfcs-card-head"><span class="acfcs-icon-badge"><span class="dashicons dashicons-html"></span></span><div><h2><?php esc_html_e('Static HTML → ACF field suggestions','acf-craftstudio'); ?></h2><p class="acfcs-section-hint"><?php esc_html_e('Paste static markup; headings, images, links and repeated blocks map to suggested ACF fields.','acf-craftstudio'); ?></p></div></div>
<div class="acfcs-editor-toolbar">
<details class="acfcs-chip-details">
<summary class="acfcs-chip-summary"><?php esc_html_e('Insert markup snippets','acf-craftstudio'); ?></summary>
<div class="acfcs-chips">
<button type="button" class="acfcs-chip" data-insert="&lt;h2&gt;Heading&lt;/h2&gt;">+ H2</button>
<button type="button" class="acfcs-chip" data-insert="&lt;h3&gt;Subheading&lt;/h3&gt;">+ H3</button>
<button type="button" class="acfcs-chip" data-insert="&lt;p&gt;Paragraph text&lt;/p&gt;">+ P</button>
<button type="button" class="acfcs-chip" data-insert="&lt;img src=&quot;image.jpg&quot; alt=&quot;&quot;&gt;">+ IMG</button>
<button type="button" class="acfcs-chip" data-insert="&lt;figure&gt;&lt;img src=&quot;image.jpg&quot; alt=&quot;&quot;&gt;&lt;figcaption&gt;Caption&lt;/figcaption&gt;&lt;/figure&gt;">+ Figure</button>
<button type="button" class="acfcs-chip" data-insert="&lt;a href=&quot;/about&quot;&gt;Read more&lt;/a&gt;">+ A link</button>
<button type="button" class="acfcs-chip" data-insert="&lt;button&gt;Click me&lt;/button&gt;">+ Button</button>
<button type="button" class="acfcs-chip" data-insert="&lt;ul&gt;&lt;li&gt;First item&lt;/li&gt;&lt;li&gt;Second item&lt;/li&gt;&lt;/ul&gt;">+ UL list</button>
<button type="button" class="acfcs-chip" data-insert="&lt;blockquote&gt;&lt;p&gt;Quote text&lt;/p&gt;&lt;cite&gt;Author&lt;/cite&gt;&lt;/blockquote&gt;">+ Blockquote</button>
<button type="button" class="acfcs-chip" data-insert="&lt;video controls src=&quot;movie.mp4&quot;&gt;&lt;/video&gt;">+ Video</button>
<button type="button" class="acfcs-chip" data-insert="&lt;div class=&quot;repeat-block&quot;&gt;&lt;h3&gt;Title&lt;/h3&gt;&lt;p&gt;Text&lt;/p&gt;&lt;/div&gt;">+ Repeat block</button>
<button type="button" class="acfcs-chip" data-insert="{text}">+ {'{text}'}</button>
<button type="button" class="acfcs-chip" data-insert="{image}">+ {'{image}'}</button>
<button type="button" class="acfcs-chip" data-insert="{link}">+ {'{link}'}</button>
<button type="button" class="acfcs-chip" data-insert="{repeater}">+ {'{repeater}'}</button>
</div>
</details>
<button type="button" class="button button-small" id="acfcs-html-sample" style="margin-left:auto"><?php esc_html_e('Load sample section','acf-craftstudio'); ?></button>
</div>
<div class="acfcs-editor-shell">
<textarea class="large-text code" id="acfcs-html-input" name="html" rows="9" spellcheck="false" data-no-zidan placeholder="<section class=&quot;hero&quot;>…</section>"><?php echo esc_textarea($acfcs_html_input); ?></textarea>
<div class="acfcs-editor-status" aria-live="polite"><span id="acfcs-html-counts"><?php esc_html_e('Paste or insert markup — tag counts appear here.','acf-craftstudio'); ?></span></div>
</div>
<div class="acfcs-editor-actions">
<button class="button button-primary"><?php esc_html_e('Map HTML','acf-craftstudio'); ?></button>
<button type="button" class="button" id="acfcs-html-clear"><?php esc_html_e('Clear editor','acf-craftstudio'); ?></button>
<fieldset data-zidan="radio-group" data-zidan-variant="button"><legend><?php esc_html_e('Image Return','acf-craftstudio'); ?></legend><label><input type="radio" name="image_return" value="array"<?php checked(sanitize_key(wp_unslash($_POST['image_return']??'array')),'array'); ?>> Array</label> <label><input type="radio" name="image_return" value="url"<?php checked(sanitize_key(wp_unslash($_POST['image_return']??'')),'url'); ?>> URL</label> <label><input type="radio" name="image_return" value="id"<?php checked(sanitize_key(wp_unslash($_POST['image_return']??'')),'id'); ?>> ID</label></fieldset>
</div>
</form>

<?php if($mapped): ?>
<div class="acfcs-card" id="acfcs-map-output">
<h3><?php esc_html_e('Suggested fields','acf-craftstudio'); ?></h3>
<div class="acfcs-table-scroll acfcs-table-scroll--sm"><table class="widefat striped"><thead><tr><th><?php esc_html_e('Name / ACF name','acf-craftstudio'); ?></th><th><?php esc_html_e('Type','acf-craftstudio'); ?></th></tr></thead><tbody>
<?php foreach($mapped['fields'] as $f): ?><tr><td><code><?php echo esc_html($f['name']); ?></code> — <?php echo esc_html($f['label']); ?></td><td><?php echo esc_html($f['type']); ?></td></tr><?php endforeach; ?>
</tbody></table></div>
<?php if($mapped['suggestions']): ?><h3><?php esc_html_e('Notes','acf-craftstudio'); ?></h3><ul><?php foreach($mapped['suggestions'] as $s) echo '<li>'.esc_html($s).'</li>'; ?></ul><?php endif; ?>
<?php $mapped_group_json=wp_json_encode(array('key'=>'group_html_map','title'=>__('HTML Map (CraftStudio)','acf-craftstudio'),'fields'=>$mapped['fields'],'location'=>array(array(array('param'=>'post_type','operator'=>'==','value'=>'page'))),'menu_order'=>0,'position'=>'normal','style'=>'default','label_placement'=>'top','instruction_placement'=>'label','active'=>true),JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES); ?>
<h3><?php esc_html_e('Field group JSON','acf-craftstudio'); ?></h3><pre class="acfcs-code" data-acfcs-copy id="acfcs-mapped-json"><?php echo esc_html($mapped_group_json); ?></pre><p><button type="button" class="button acfcs-download-btn" data-target="acfcs-mapped-json" data-filename="group_html_map.json" data-mime="application/json"><?php esc_html_e('Download fields .json','acf-craftstudio'); ?></button> <form method="post" style="display:inline-block;margin-left:8px"><?php wp_nonce_field('acfcs_generator'); ?><input type="hidden" name="acfcs_action" value="save_mapped_json"><textarea name="html" hidden><?php echo esc_textarea($acfcs_html_input); ?></textarea><input type="hidden" name="image_return" value="<?php echo esc_attr(sanitize_key(wp_unslash($_POST['image_return'] ?? 'array'))); ?>"><label><input type="checkbox" name="force" value="1"> <?php esc_html_e('Overwrite','acf-craftstudio'); ?></label> <button class="button"><?php esc_html_e('Save fields to acf-json/','acf-craftstudio'); ?></button></form></p>
<h3><?php esc_html_e('Template snippet','acf-craftstudio'); ?></h3><pre class="acfcs-code" data-acfcs-copy id="acfcs-mapped-snippet"><?php echo esc_html($mapped['snippet']); ?></pre><p><button type="button" class="button acfcs-download-btn" data-target="acfcs-mapped-snippet" data-filename="html-map.php"><?php esc_html_e('Download .php','acf-craftstudio'); ?></button></p>
<form method="post" style="margin-top:14px">
<?php wp_nonce_field('acfcs_generator'); ?><input type="hidden" name="acfcs_action" value="write_mapped">
<input type="hidden" name="html" value="<?php echo esc_attr($acfcs_html_input); ?>">
<input type="hidden" name="image_return" value="<?php echo esc_attr(sanitize_key(wp_unslash($_POST['image_return']??'array'))); ?>">
<div class="acfcs-field"><label for="acfcs-mapped-target"><?php esc_html_e('Save to theme path','acf-craftstudio'); ?></label><input type="text" class="regular-text code" id="acfcs-mapped-target" name="target_path" value="template-parts/html-map.php"></div>
<div class="acfcs-check-grid" style="margin-bottom:8px"><label><input type="checkbox" name="force" value="1" data-zidan="checkbox" data-zidan-label="<?php esc_attr_e('Overwrite','acf-craftstudio'); ?>"> <?php esc_html_e('Overwrite','acf-craftstudio'); ?></label></div>
<button class="button button-primary"><?php esc_html_e('Save to Theme','acf-craftstudio'); ?></button>
</form>
</div>
<?php endif; ?>
<?php if($snippet): ?><div class="acfcs-card"><h3><?php esc_html_e('Generated template','acf-craftstudio'); ?></h3><pre class="acfcs-code" data-acfcs-copy id="acfcs-group-snippet"><?php echo esc_html($snippet); ?></pre><p><button type="button" class="button acfcs-download-btn" data-target="acfcs-group-snippet" data-filename="acf-template.php"><?php esc_html_e('Download .php','acf-craftstudio'); ?></button></p></div><?php endif; ?>

<form method="post" class="acfcs-card" id="acfcs-pro-options">
<?php wp_nonce_field('acfcs_generator'); ?>
<div class="acfcs-card-head"><span class="acfcs-icon-badge"><span class="dashicons dashicons-admin-generic"></span></span><div><h2><?php esc_html_e('ACF PRO: Options Page snippet','acf-craftstudio'); ?></h2><p class="acfcs-section-hint"><?php esc_html_e('Generates an acf_add_options_page() or acf_add_options_sub_page() registration to paste into your theme. Activates on ACF PRO sites only.','acf-craftstudio'); ?></p></div></div>
<div class="acfcs-field-grid">
<div class="acfcs-field"><label for="acfcs-op-title"><?php esc_html_e('Page title','acf-craftstudio'); ?></label><input type="text" id="acfcs-op-title" name="op_title" value="Site Options"></div>
<div class="acfcs-field"><label for="acfcs-op-menu-title"><?php esc_html_e('Menu title','acf-craftstudio'); ?></label><input type="text" id="acfcs-op-menu-title" name="op_menu_title" placeholder="<?php esc_attr_e('Same as page title','acf-craftstudio'); ?>"></div>
<div class="acfcs-field"><label for="acfcs-op-slug"><?php esc_html_e('Menu slug','acf-craftstudio'); ?></label><input type="text" id="acfcs-op-slug" name="op_slug" placeholder="site-options"></div>
<div class="acfcs-field"><label for="acfcs-op-cap"><?php esc_html_e('Capability','acf-craftstudio'); ?></label><select id="acfcs-op-cap" name="op_cap"><option value="manage_options">manage_options</option><option value="edit_posts">edit_posts</option><option value="edit_pages">edit_pages</option><option value="read">read</option></select></div>
<div class="acfcs-field"><label for="acfcs-op-parent"><?php esc_html_e('Parent slug (optional — makes a sub-page)','acf-craftstudio'); ?></label><input type="text" id="acfcs-op-parent" name="op_parent_slug" placeholder="site-options"></div>
<div class="acfcs-field"><label for="acfcs-op-icon"><?php esc_html_e('Icon URL / dashicon','acf-craftstudio'); ?></label><input type="text" id="acfcs-op-icon" name="op_icon_url" placeholder="dashicons-admin-generic"></div>
<div class="acfcs-field"><label for="acfcs-op-position"><?php esc_html_e('Menu position','acf-craftstudio'); ?></label><input type="number" id="acfcs-op-position" name="op_position" min="1" max="200" placeholder="59" data-zidan="input" data-zidan-stepper="stacked"></div>
<div class="acfcs-field"><label for="acfcs-op-updated"><?php esc_html_e('Updated message','acf-craftstudio'); ?></label><input type="text" id="acfcs-op-updated" name="op_updated_message" placeholder="<?php esc_attr_e('Options Updated','acf-craftstudio'); ?>"></div>
</div>
<div class="acfcs-check-grid acfcs-check-grid--stack"><label><input type="checkbox" name="op_redirect" value="1" data-zidan="checkbox" data-zidan-label="<?php esc_attr_e('Redirect parent to first sub-page','acf-craftstudio'); ?>"> <?php esc_html_e('Redirect parent to first sub-page','acf-craftstudio'); ?></label>
<label><input type="checkbox" name="force" value="1" data-zidan="checkbox" data-zidan-label="<?php esc_attr_e('Overwrite existing file','acf-craftstudio'); ?>"> <?php esc_html_e('Overwrite existing file','acf-craftstudio'); ?></label></div>
<div class="acfcs-card-actions"><button class="button button-primary" name="acfcs_action" value="gen_options_page"><?php esc_html_e('Generate options page code','acf-craftstudio'); ?></button>
<button class="button" name="acfcs_action" value="write_options_page"><?php esc_html_e('Write to Theme (inc/)','acf-craftstudio'); ?></button></div>
</form>

<form method="post" class="acfcs-card">
<?php wp_nonce_field('acfcs_generator'); ?>
<div class="acfcs-card-head"><span class="acfcs-icon-badge"><span class="dashicons dashicons-welcome-write-blog"></span></span><div><h2><?php esc_html_e('ACF PRO: Front-end form snippet','acf-craftstudio'); ?></h2><p class="acfcs-section-hint"><?php esc_html_e('Generates an acf_form() call for your template. Runs on ACF PRO sites only.','acf-craftstudio'); ?></p></div></div>
<div class="acfcs-field-grid">
<div class="acfcs-field"><label for="acfcs-ff-target"><?php esc_html_e('Form target','acf-craftstudio'); ?></label><select id="acfcs-ff-target" name="ff_target"><option value="new_post">New post</option><option value="post">Current post</option><option value="options">Options page</option></select></div>
<div class="acfcs-field"><label for="acfcs-ff-submit"><?php esc_html_e('Submit button','acf-craftstudio'); ?></label><input type="text" id="acfcs-ff-submit" name="ff_submit" value="Save"></div>
<div class="acfcs-field acfcs-field-full"><label for="acfcs-ff-groups"><?php esc_html_e('Field groups (keys, comma-separated, or all)','acf-craftstudio'); ?></label><input type="text" id="acfcs-ff-groups" name="ff_groups" value="all"></div>
</div>
<div class="acfcs-check-grid"><label><input type="checkbox" name="force" value="1" data-zidan="checkbox" data-zidan-label="<?php esc_attr_e('Overwrite existing file','acf-craftstudio'); ?>"> <?php esc_html_e('Overwrite existing file','acf-craftstudio'); ?></label></div>
<div class="acfcs-card-actions"><button class="button button-primary" name="acfcs_action" value="gen_front_form"><?php esc_html_e('Generate front-end form code','acf-craftstudio'); ?></button>
<button class="button" name="acfcs_action" value="write_front_form"><?php esc_html_e('Write to Theme (template-parts/)','acf-craftstudio'); ?></button></div>
</form>

<?php if($pro_snippet): ?><div class="acfcs-card"><h3><?php esc_html_e('Generated PRO snippet','acf-craftstudio'); ?></h3><pre class="acfcs-code" data-acfcs-copy id="acfcs-pro-snippet"><?php echo esc_html($pro_snippet); ?></pre><p><button type="button" class="button acfcs-download-btn" data-target="acfcs-pro-snippet" data-filename="<?php echo esc_attr($pro_file); ?>"><?php esc_html_e('Download .php','acf-craftstudio'); ?></button></p></div><?php endif; ?>

<div class="acfcs-card">
<form method="post">
<?php wp_nonce_field('acfcs_generator'); ?><input type="hidden" name="acfcs_action" value="gen_group_json">
<div class="acfcs-card-head"><span class="acfcs-icon-badge"><span class="dashicons dashicons-media-document"></span></span><div><h2><?php esc_html_e('Field Group JSON Export','acf-craftstudio'); ?></h2><p class="acfcs-section-hint"><?php esc_html_e('Downloads the selected group (incl. nested fields) as pretty JSON — drop it into your theme acf-json/ folder for local sync and version control.','acf-craftstudio'); ?></p></div></div>
<?php if(empty($groups)): ?><p><?php esc_html_e('No published field groups found.','acf-craftstudio'); ?></p><?php else: ?>
<div class="acfcs-field"><label for="acfcs-group-json-key"><?php esc_html_e('Field group','acf-craftstudio'); ?></label><select id="acfcs-group-json-key" name="group_json_key" class="regular-text" data-zidan-remote="field_groups"><?php foreach($groups as $g) echo '<option value="'.esc_attr($g['key']).'">'.esc_html($g['title']).' ('.esc_html($g['key']).')</option>'; ?></select></div>
<div class="acfcs-card-actions"><button class="button button-primary"><?php esc_html_e('Generate group JSON','acf-craftstudio'); ?></button></div>
<?php endif; ?>
</form>
<form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" class="acfcs-card-actions">
<input type="hidden" name="action" value="acfcs_export_all_groups">
<?php wp_nonce_field('acfcs_export_all_groups'); ?>
<button class="button"><span class="dashicons dashicons-download" style="vertical-align:text-top"></span> <?php esc_html_e('Download all groups (.zip)','acf-craftstudio'); ?></button>
<span class="description"><?php printf(/* translators: %s: text */ esc_html__('%s groups, one JSON file each.','acf-craftstudio'), esc_html((string)count($groups))); ?></span>
</form>
</div>

<?php if(!empty($acfcs_json_sync)): ?>
<div class="acfcs-card">
<div class="acfcs-card-head"><span class="acfcs-icon-badge"><span class="dashicons dashicons-database-import"></span></span><div><h2><?php esc_html_e('acf-json Sync Status','acf-craftstudio'); ?></h2><p class="acfcs-section-hint"><?php esc_html_e('Compares each published group in the database with its file in the active theme’s acf-json/ folder (volatile keys like IDs and timestamps ignored). “Sync DB → JSON” rewrites the file from the database.','acf-craftstudio'); ?></p></div></div>
<table class="widefat striped" style="max-width:900px">
<thead><tr><th><?php esc_html_e('Group','acf-craftstudio'); ?></th><th><?php esc_html_e('Status','acf-craftstudio'); ?></th><th><?php esc_html_e('Action','acf-craftstudio'); ?></th></tr></thead>
<tbody>
<?php foreach($acfcs_json_sync as $acfcs_js): $acfcs_drift=is_array($acfcs_js['drift'])?$acfcs_js['drift']['status']:'error'; $acfcs_st=$acfcs_drift_labels[$acfcs_drift]??$acfcs_drift; ?>
<tr>
<td><strong><?php echo esc_html($acfcs_js['group']['title']??$acfcs_js['group']['key']); ?></strong><br><code><?php echo esc_html($acfcs_js['group']['key']); ?></code></td>
<td><?php echo esc_html($acfcs_st); ?><?php if('drift'===$acfcs_drift||'missing'===$acfcs_drift): ?><br><span class="description"><?php echo esc_html($acfcs_js['drift']['file']??''); ?></span><?php endif; ?></td>
<td><?php if('in_sync'!==$acfcs_drift && 'unreadable'!==$acfcs_drift): ?><form method="post" style="display:inline"><?php wp_nonce_field('acfcs_generator'); ?><input type="hidden" name="acfcs_action" value="save_group_json"><input type="hidden" name="group_json_key" value="<?php echo esc_attr($acfcs_js['group']['key']); ?>"><input type="hidden" name="force" value="1"><button class="button button-small"><?php esc_html_e('Sync DB → JSON','acf-craftstudio'); ?></button></form><?php else: ?><span class="description">—</span><?php endif; ?></td>
</tr>
<?php endforeach; ?>
</tbody></table>
<?php if(!empty($acfcs_json_orphans)): ?><p class="description"><?php printf(/* translators: %s: text */ esc_html__('JSON files with no matching DB group: %s','acf-craftstudio'), esc_html(implode(', ',$acfcs_json_orphans))); ?></p><?php endif; ?>
</div>
<?php endif; ?>

<?php if($acfcs_json_health['exists'] || !empty($acfcs_group_health)): ?>
<div class="acfcs-card">
<div class="acfcs-card-head"><span class="acfcs-icon-badge"><span class="dashicons dashicons-yes-alt"></span></span><div><h2><?php esc_html_e('acf-json Health & Group Locations','acf-craftstudio'); ?></h2><p class="acfcs-section-hint"><?php esc_html_e('Validates each acf-json/*.json file (decodable JSON, required keys, filename↔key match, unique field keys/names) and flags field groups whose location rules are empty or point at unregistered post types, taxonomies, or blocks.','acf-craftstudio'); ?></p></div></div>
<?php if($acfcs_json_health['exists']): ?>
<table class="widefat striped" style="max-width:900px">
<thead><tr><th><?php esc_html_e('JSON file','acf-craftstudio'); ?></th><th><?php esc_html_e('Result','acf-craftstudio'); ?></th></tr></thead>
<tbody>
<?php foreach($acfcs_json_health['files'] as $acfcs_hf): ?>
<tr><td><code><?php echo esc_html($acfcs_hf['file']); ?></code></td><td><?php if($acfcs_hf['ok']): ?><span class="acfcs-status acfcs-status--pro"><?php esc_html_e('OK','acf-craftstudio'); ?></span><?php else: foreach($acfcs_hf['issues'] as $acfcs_hi): ?><div><span class="acfcs-pill <?php echo 'error'===$acfcs_hi['severity']?'acfcs-pill-critical':'acfcs-pill-warning'; ?>"><?php echo esc_html($acfcs_hi['severity']); ?></span> <?php echo esc_html($acfcs_hi['message']); ?></div><?php endforeach; endif; ?></td></tr>
<?php endforeach; ?>
<?php if(empty($acfcs_json_health['files'])): ?><tr><td colspan="2"><span class="description"><?php esc_html_e('No .json files in acf-json/.','acf-craftstudio'); ?></span></td></tr><?php endif; ?>
</tbody></table>
<?php endif; ?>
<?php if(!empty($acfcs_group_health)): ?>
<h3 style="margin-top:16px"><?php esc_html_e('Field group location issues','acf-craftstudio'); ?></h3>
<table class="widefat striped" style="max-width:900px">
<thead><tr><th><?php esc_html_e('Group','acf-craftstudio'); ?></th><th><?php esc_html_e('Issue','acf-craftstudio'); ?></th></tr></thead>
<tbody>
<?php foreach($acfcs_group_health as $acfcs_gh): ?>
<tr><td><strong><?php echo esc_html($acfcs_gh['group']['title']??$acfcs_gh['group']['key']); ?></strong><br><code><?php echo esc_html($acfcs_gh['group']['key']); ?></code></td><td><?php foreach($acfcs_gh['issues'] as $acfcs_gi): ?><div><span class="acfcs-pill <?php echo 'warning'===$acfcs_gi['severity']?'acfcs-pill-warning':'acfcs-pill-notice'; ?>"><?php echo esc_html($acfcs_gi['severity']); ?></span> <?php echo esc_html($acfcs_gi['message']); ?></div><?php endforeach; ?></td></tr>
<?php endforeach; ?>
</tbody></table>
<?php endif; ?>
</div>
<?php endif; ?>

<form method="post" enctype="multipart/form-data" class="acfcs-card">
<?php wp_nonce_field('acfcs_generator'); ?><input type="hidden" name="acfcs_action" value="import_group_zip">
<div class="acfcs-card-head"><span class="acfcs-icon-badge"><span class="dashicons dashicons-upload"></span></span><div><h2><?php esc_html_e('Import Groups Zip','acf-craftstudio'); ?></h2><p class="acfcs-section-hint"><?php esc_html_e('Upload a .zip containing one JSON file per field group (e.g. a “Download all groups” archive). Each .json entry is imported via ACF’s importer. Max 1 MB.','acf-craftstudio'); ?></p></div></div>
<div class="acfcs-field"><label for="acfcs-group-zip-file"><?php esc_html_e('Groups zip file','acf-craftstudio'); ?></label><input type="file" id="acfcs-group-zip-file" name="group_zip_file" accept=".zip,application/zip" data-zidan="file" data-zidan-file-variant="dropzone" data-zidan-label="<?php esc_attr_e('Drop a groups .zip here','acf-craftstudio'); ?>" data-zidan-title="<?php esc_attr_e('Drop a groups .zip here','acf-craftstudio'); ?>" required></div>
<button class="button button-primary"><?php esc_html_e('Import zip','acf-craftstudio'); ?></button>
</form>

<?php if($group_json): ?><div class="acfcs-card"><h3><?php esc_html_e('Group JSON','acf-craftstudio'); ?></h3><pre class="acfcs-code" data-acfcs-copy id="acfcs-group-json"><?php echo esc_html($group_json); ?></pre><p><button type="button" class="button acfcs-download-btn" data-target="acfcs-group-json" data-filename="<?php echo esc_attr($group_json_file); ?>" data-mime="application/json"><?php esc_html_e('Download .json','acf-craftstudio'); ?></button> <form method="post" style="display:inline-block;margin-left:8px"><?php wp_nonce_field('acfcs_generator'); ?><input type="hidden" name="acfcs_action" value="save_group_json"><input type="hidden" name="group_json_key" value="<?php echo esc_attr($group_json_key); ?>"><label><input type="checkbox" name="force" value="1" data-zidan="checkbox" data-zidan-label="<?php esc_attr_e('Overwrite','acf-craftstudio'); ?>"> <?php esc_html_e('Overwrite','acf-craftstudio'); ?></label> <button class="button"><?php esc_html_e('Save to acf-json/','acf-craftstudio'); ?></button></form></p></div><?php endif; ?>

<form method="post" enctype="multipart/form-data" class="acfcs-card">
<?php wp_nonce_field('acfcs_generator'); ?><input type="hidden" name="acfcs_action" value="import_group_json">
<div class="acfcs-card-head"><span class="acfcs-icon-badge"><span class="dashicons dashicons-upload"></span></span><div><h2><?php esc_html_e('Import Group JSON','acf-craftstudio'); ?></h2><p class="acfcs-section-hint"><?php esc_html_e('Upload a group JSON file (e.g. downloaded above, or from a theme acf-json/ folder) to create the field group via ACF’s importer. Max 256 KB.','acf-craftstudio'); ?></p></div></div>
<div class="acfcs-field"><label for="acfcs-group-json-file"><?php esc_html_e('Group JSON file','acf-craftstudio'); ?></label><input type="file" id="acfcs-group-json-file" name="group_json_file" accept=".json,application/json" data-zidan="file" data-zidan-file-variant="dropzone" data-zidan-label="<?php esc_attr_e('Drop a group .json here','acf-craftstudio'); ?>" data-zidan-title="<?php esc_attr_e('Drop a group .json here','acf-craftstudio'); ?>" required></div>
<button class="button button-primary"><?php esc_html_e('Import group','acf-craftstudio'); ?></button>
<p class="description"><?php esc_html_e('The file is previewed before anything is imported — nothing is created until you confirm.','acf-craftstudio'); ?></p>
</form>

<?php if($import_preview): ?>
<div class="acfcs-card acfcs-import-preview">
<div class="acfcs-card-head"><span class="acfcs-icon-badge"><span class="dashicons dashicons-visibility"></span></span><div><h2><?php esc_html_e('Import Preview','acf-craftstudio'); ?></h2><p class="acfcs-section-hint"><?php esc_html_e('Review what this JSON will create before confirming.','acf-craftstudio'); ?></p></div></div>
<ul class="acfcs-list">
<li><strong><?php esc_html_e('Title','acf-craftstudio'); ?></strong> <?php echo esc_html($import_preview['title']); ?></li>
<li><strong><?php esc_html_e('Key','acf-craftstudio'); ?></strong> <code><?php echo esc_html($import_preview['key']); ?></code></li>
<li><strong><?php esc_html_e('Fields','acf-craftstudio'); ?></strong> <?php echo esc_html((string)$import_preview['fields']); ?><?php if(!empty($import_preview['types'])): ?> (<?php echo esc_html(implode(', ', array_map(function($t,$n){return $t.'×'.$n;},array_keys($import_preview['types']),$import_preview['types']))); ?>)<?php endif; ?></li>
<li><strong><?php esc_html_e('Location rules','acf-craftstudio'); ?></strong> <?php echo esc_html((string)$import_preview['locations']); ?></li>
<?php if($import_preview['exists']): ?><li><span class="acfcs-pill acfcs-pill-warning"><?php esc_html_e('exists','acf-craftstudio'); ?></span> <?php printf(/* translators: %s: text */ esc_html__('A group titled "%s" already uses this key — importing may create a duplicate.','acf-craftstudio'), esc_html($import_preview['exists'])); ?></li><?php endif; ?>
</ul>
<form method="post"><?php wp_nonce_field('acfcs_generator'); ?><input type="hidden" name="acfcs_action" value="import_group_json"><input type="hidden" name="acfcs_confirm_import" value="1"><button class="button button-primary"><?php esc_html_e('Confirm import','acf-craftstudio'); ?></button> <a class="button" href="<?php echo esc_url(admin_url('admin.php?page=acfcs-generator')); ?>"><?php esc_html_e('Cancel','acf-craftstudio'); ?></a></form>
<p class="description"><?php esc_html_e('Cancel by navigating away or reloading — the preview expires after 10 minutes.','acf-craftstudio'); ?></p>
</div>
<?php endif; ?>

<form method="post" class="acfcs-card">
<?php wp_nonce_field('acfcs_generator'); ?><input type="hidden" name="acfcs_action" value="write_snippet">
<div class="acfcs-card-head"><span class="acfcs-icon-badge"><span class="dashicons dashicons-download"></span></span><div><h2><?php esc_html_e('Write Snippet to Theme','acf-craftstudio'); ?></h2></div></div>
<?php if(empty($groups)): ?><p><?php esc_html_e('No published field groups found.','acf-craftstudio'); ?></p><?php else: ?>
<div class="acfcs-field"><label for="acfcs-write-group"><?php esc_html_e('Group','acf-craftstudio'); ?></label><select id="acfcs-write-group" name="group_key" class="regular-text" data-zidan-remote="field_groups"><?php foreach($groups as $g) echo '<option value="'.esc_attr($g['key']).'">'.esc_html($g['title']).' ('.esc_html($g['key']).')</option>'; ?></select></div>
<div class="acfcs-field-grid" style="grid-template-columns:1fr"><div class="acfcs-field"><label for="acfcs-target-path"><?php esc_html_e('Theme-relative target path','acf-craftstudio'); ?></label><input type="text" class="regular-text code" id="acfcs-target-path" name="target_path" value="template-parts/acf-generated.php"></div></div>
<div class="acfcs-check-grid"><label><input type="checkbox" name="force" value="1" data-zidan="checkbox" data-zidan-label="<?php esc_attr_e('Overwrite existing file','acf-craftstudio'); ?>"> <?php esc_html_e('Overwrite existing file','acf-craftstudio'); ?></label></div>
<div class="acfcs-card-actions"><button class="button button-primary"><?php esc_html_e('Generate & Write to Theme','acf-craftstudio'); ?></button></div>
<?php endif; ?>
</form>
</div></div>
</div>
