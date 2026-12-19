<?php
if (!defined('ABSPATH')) { exit; }
?>
<div class="wrap acfcs-wrap tf-dev-wrap">
<?php include __DIR__ . '/partials/header.php'; ?>
<div class="acfcs-layout"><?php include __DIR__ . '/partials/sidenav.php'; ?><div class="acfcs-main">
<h1><?php esc_html_e('Info & Developer Guide','acf-craftstudio'); ?> <span class="acfcs-ver"><?php echo esc_html(ACFCS_VERSION); ?></span></h1>
<p class="acfcs-lead"><?php esc_html_e('What every CraftStudio option does, with copy-ready examples. Start here if a screen or toggle is unfamiliar — the short version of each tool is below, with the setting that controls it.','acf-craftstudio'); ?></p>

<div class="acfcs-card acfcs-info-card">
<details class="acfcs-info-details">
<summary class="acfcs-card-head"><span class="acfcs-icon-badge"><span class="dashicons dashicons-flag"></span></span><div><h2><?php esc_html_e('Quick start (5 minutes)','acf-craftstudio'); ?></h2></div></summary>
<ol class="acfcs-info-steps">
<li><strong><?php esc_html_e('Dashboard','acf-craftstudio'); ?></strong> — <?php esc_html_e('generate a starter/child theme or an ACF block into your theme. Nothing is overwritten unless you tick “Overwrite”.','acf-craftstudio'); ?></li>
<li><strong><?php esc_html_e('Smart Enqueue','acf-craftstudio'); ?></strong> — <?php esc_html_e('check for duplicate libraries, run the live weight check, then generate conditional enqueue code and paste it into your theme.','acf-craftstudio'); ?></li>
<li><strong><?php esc_html_e('ACF Generator','acf-craftstudio'); ?></strong> — <?php esc_html_e('pick a field group to get an escaped template, or paste static HTML to get field suggestions.','acf-craftstudio'); ?></li>
<li><strong><?php esc_html_e('Code Auditor','acf-craftstudio'); ?></strong> — <?php esc_html_e('scan the active theme, review Old vs Refined suggestions, apply manually, re-scan.','acf-craftstudio'); ?></li>
<li><strong><?php esc_html_e('Frontend (logged in)','acf-craftstudio'); ?></strong> — <?php esc_html_e('open the Dev Bar (bottom-left) to inspect template, assets, and queries on any page.','acf-craftstudio'); ?></li>
</ol>
</details>
</div>

<div class="acfcs-grid">
<div class="acfcs-card acfcs-info-card">
<details class="acfcs-info-details">
<summary class="acfcs-card-head"><span class="acfcs-icon-badge"><span class="dashicons dashicons-admin-appearance"></span></span><div><h2><?php esc_html_e('Dashboard: Theme & Block Generator','acf-craftstudio'); ?></h2></div></summary>
<p><strong><?php esc_html_e('Starter theme','acf-craftstudio'); ?></strong> <?php esc_html_e('creates a complete classic theme: style.css, functions.php, header/footer, front-page/page/single/archive/404, template-parts/, inc/ (setup + enqueue), assets/css|js. Activate it afterwards in Appearance → Themes.','acf-craftstudio'); ?></p>
<p><strong><?php esc_html_e('Child theme','acf-craftstudio'); ?></strong> <?php esc_html_e('creates style.css (with Template: parent) + functions.php that enqueues parent then child styles. Pick the parent from the AJAX search dropdown.','acf-craftstudio'); ?></p>
<p><strong><?php esc_html_e('ACF Block Scaffolder','acf-craftstudio'); ?></strong> <?php esc_html_e('creates blocks/<slug>/block.json, render.php, style.css, fields.php in the ACTIVE theme. Field lines use name|type|Label — types: text, textarea, wysiwyg, image, url, link, number, select (4th segment: choices), boolean, email.','acf-craftstudio'); ?></p>
<pre class="acfcs-code-sm">heading|text|Heading
body|wysiwyg|Body
image|image|Image
button|link|Button</pre>
<p><?php esc_html_e('After scaffolding, add the registration snippet shown in the result to your theme functions.php, then the block appears in the editor. ACF JSON sync (Settings) keeps its fields in /acf-json/.','acf-craftstudio'); ?></p>
<p><strong><?php esc_html_e('Append registration (v3):','acf-craftstudio'); ?></strong> <?php esc_html_e('tick “Append registration to functions.php” and the snippet is written into the active theme between ACFCS-BLOCK-REG markers (re-scaffolding detects the marker and skips). The Dashboard card “Block Registrations in functions.php” lets you remove a marker block later; deleting the block’s block.json or render.php also removes its registration. Classic blocks are included with get_template_part() instead, so nothing is appended for them.','acf-craftstudio'); ?></p>
<p><strong><?php esc_html_e('Generated Files card:','acf-craftstudio'); ?></strong> <?php esc_html_e('lists everything CraftStudio has generated into the active theme — asset rules, PRO snippets, flexible partials, blocks, marked snippets — with size and modified date. Remove deletes a listed file only (allowlist-checked). Careful: functions.php/style.css appear too when the scaffolder created them; only remove those if you mean to discard the generated theme.','acf-craftstudio'); ?></p>
<p><img src="<?php echo esc_url(ACFCS_URL . 'screenshots/dashboard.png'); ?>" alt="<?php esc_attr_e('ACF CraftStudio Dashboard with KPI tiles, theme and block generators','acf-craftstudio'); ?>" style="max-width:100%;height:auto;border:1px solid #d8dde6;border-radius:6px"></p>
</details>
</div>

<div class="acfcs-card acfcs-info-card">
<details class="acfcs-info-details">
<summary class="acfcs-card-head"><span class="acfcs-icon-badge"><span class="dashicons dashicons-editor-code"></span></span><div><h2><?php esc_html_e('ACF Generator','acf-craftstudio'); ?></h2></div></summary>
<p><?php esc_html_e('Turns a field group into escaped template PHP. Every output is escaped by context — that is the point of the tool.','acf-craftstudio'); ?></p>
<pre class="acfcs-code-sm">&lt;?php $heading = get_field('heading'); ?&gt;
&lt;?php if ($heading) : ?&gt;
  &lt;h2&gt;&lt;?php echo esc_html($heading); ?&gt;&lt;/h2&gt;
&lt;?php endif; ?&gt;

&lt;?php if (have_rows('slides')) : while (have_rows('slides')) : the_row(); ?&gt;
  &lt;p&gt;&lt;?php echo esc_html(get_sub_field('caption')); ?&gt;&lt;/p&gt;
&lt;?php endwhile; endif; ?&gt;</pre>
<p><strong><?php esc_html_e('HTML → ACF mapper:','acf-craftstudio'); ?></strong> <?php esc_html_e('paste static HTML; headings become text fields, images an image field, links link fields, repeated blocks suggest a Repeater. You get a field table, a ready snippet, and a downloadable fields JSON (save it straight into acf-json/, or import it back via Import Group JSON above).','acf-craftstudio'); ?></p>
<p><strong><?php esc_html_e('Flexible partials:','acf-craftstudio'); ?></strong> <?php esc_html_e('writes template-parts/flexible/<layout>.php plus a dispatcher that loops the flexible field and includes the matching partial (partials use get_sub_field()).','acf-craftstudio'); ?></p>
<p><strong><?php esc_html_e('ACF PRO extras:','acf-craftstudio'); ?></strong> <?php esc_html_e('Repeater, Flexible Content, Clone, Gallery, and Options Pages are ACF PRO features. This plugin detects PRO in the top bar (green ACF PRO pill) and adds an Options Pages shortcut there when active; generation for repeater/flexible/clone/gallery fields works the same on Free (the generated code is plain PHP), you just cannot create those field types in the ACF admin without PRO. ACF Blocks (block.json) also require PRO — on Free, use the Classic template part + shortcode path instead. The PRO snippet generators on this page emit guarded acf_add_options_page() / acf_form() code you can copy, download, or write straight into the theme (inc/acfcs-options-page.php and template-parts/acfcs-front-form.php, overwrite-guarded). The front-form snippet includes the required acf_form_head() call for the top of the template.','acf-craftstudio'); ?></p>
<p><strong><?php esc_html_e('Group JSON export:','acf-craftstudio'); ?></strong> <?php esc_html_e('download any field group (including nested repeater/flexible sub-fields, post IDs stripped) as pretty JSON — drop it into your theme acf-json/ folder for local sync and version control, like ACF’s own JSON files. The companion Import form on the Generator page recreates a group from such a file via ACF’s importer, and the export result card can also save the JSON directly into the active theme’s acf-json/ folder (overwrite-guarded) for local sync. “Download all groups (.zip)” exports every group at once, and Import accepts a .zip of group JSON files to recreate them all in one upload.','acf-craftstudio'); ?></p>
<p><img src="<?php echo esc_url(ACFCS_URL . 'screenshots/acf-generator.png'); ?>" alt="<?php esc_attr_e('ACF Code Builder with HTML editor and generated escaped PHP','acf-craftstudio'); ?>" style="max-width:100%;height:auto;border:1px solid #d8dde6;border-radius:6px"></p>
<p><strong><?php esc_html_e('Generation options:','acf-craftstudio'); ?></strong> <?php esc_html_e('Image Return Type (Array/URL/ID), Template Partial Name, Escaping Strictness, Include Escaping / Empty Checks / wp_reset_postdata() toggles, and Loop Type (Single, Repeater, Flexible, or a Custom WP_Query loop — mismatched loop types warn in the output). Field types covered: text, textarea, WYSIWYG, image, gallery, file, link, URL/email, number, select/checkbox/radio, true/false, repeater, flexible, clone, relationship/post object, taxonomy, user, oEmbed, and Google Map.','acf-craftstudio'); ?></p>
</details>
</div>

<div class="acfcs-card acfcs-info-card">
<details class="acfcs-info-details">
<summary class="acfcs-card-head"><span class="acfcs-icon-badge"><span class="dashicons dashicons-performance"></span></span><div><h2><?php esc_html_e('Smart Enqueue & Weight Check','acf-craftstudio'); ?></h2></div></summary>
<p><strong><?php esc_html_e('Inventory','acf-craftstudio'); ?></strong> <?php esc_html_e('every wp_enqueue_*/wp_register_* call found in the active theme.','acf-craftstudio'); ?></p>
<p><strong><?php esc_html_e('Duplicate guard','acf-craftstudio'); ?></strong> <?php esc_html_e('flags two copies of swiper/slick/gsap/bootstrap/aos/jQuery… across theme + runtime. The guarded generator checks wp_script_is() and registered URLs before enqueueing — never deregister core jQuery.','acf-craftstudio'); ?></p>
<p><strong><?php esc_html_e('Conditional loading','acf-craftstudio'); ?></strong> <?php esc_html_e('load an asset only on a page, post type, template, when the post contains an ACF block, or when a Flexible layout is present — with filemtime() versioning and defer/async in the footer.','acf-craftstudio'); ?></p>
<pre class="acfcs-code-sm">wp_enqueue_script('hero', $uri, array(), filemtime($path),
  array('in_footer' => true, 'strategy' => 'defer'));</pre>
<p><strong><?php esc_html_e('Safe JS','acf-craftstudio'); ?></strong> <?php esc_html_e('generates the callback so it runs once:','acf-craftstudio'); ?></p>
<pre class="acfcs-code-sm">jQuery(function($){
  $('[data-component]').each(function(){
    if ($(this).attr('data-initialized')) return;
    $(this).attr('data-initialized','true'); /* init here */
  });
});</pre>
<p><strong><?php esc_html_e('Persistent asset rules','acf-craftstudio'); ?></strong> <?php esc_html_e('each inventory row has Load & Strategy and Conditional Scope selects (styles have no strategy). “Save Asset Rules” writes inc/acfcs-asset-rules.php into the active theme (dequeue + re-enqueue transformed at priority 100; core jQuery is never dequeued) and the plugin loads it automatically, so row choices apply on the frontend. Editing any row highlights the Save button until you save.','acf-craftstudio'); ?></p>
<p><strong><?php esc_html_e('Live weight check','acf-craftstudio'); ?></strong> <?php esc_html_e('fetches your homepage and flags render-blocking scripts/styles, files over your size budget (Settings → Asset Weight Check, default 100 KB — the budget tile in the card shows the active value), duplicate library URLs, and images missing width/height (layout shift). Cached 10 minutes; “Re-run” forces a fresh scan.','acf-craftstudio'); ?></p>
<p><img src="<?php echo esc_url(ACFCS_URL . 'screenshots/smart-enqueue.png'); ?>" alt="<?php esc_attr_e('Smart Enqueue inventory table with loading strategies and duplicate badges','acf-craftstudio'); ?>" style="max-width:100%;height:auto;border:1px solid #d8dde6;border-radius:6px"></p>
</details>
</div>

<div class="acfcs-card acfcs-info-card">
<details class="acfcs-info-details">
<summary class="acfcs-card-head"><span class="acfcs-icon-badge"><span class="dashicons dashicons-search"></span></span><div><h2><?php esc_html_e('Code Auditor & Dev Bar','acf-craftstudio'); ?></h2></div></summary>
<p><?php esc_html_e('Read-only scan of the active theme. Nothing is edited for you — each issue shows Old code vs a Refined option to apply manually:','acf-craftstudio'); ?></p>
<div class="acfcs-table-scroll acfcs-table-scroll--sm"><table class="widefat striped">
<thead><tr><th><?php esc_html_e('Check','acf-craftstudio'); ?></th><th><?php esc_html_e('Why it matters','acf-craftstudio'); ?></th></tr></thead>
<tbody>
<tr><td><code>query_posts()</code></td><td><?php esc_html_e('Breaks the main query/pagination — use new WP_Query().','acf-craftstudio'); ?></td></tr>
<tr><td><code>posts_per_page =&gt; -1</code></td><td><?php esc_html_e('Loads every record — cap it or paginate.','acf-craftstudio'); ?></td></tr>
<tr><td><?php esc_html_e('Missing wp_reset_postdata()','acf-craftstudio'); ?></td><td><?php esc_html_e('Corrupts the global $post after secondary loops.','acf-craftstudio'); ?></td></tr>
<tr><td><code>no_found_rows</code></td><td><?php esc_html_e('Non-paginated lists skip an extra COUNT query.','acf-craftstudio'); ?></td></tr>
<tr><td><?php esc_html_e('Unescaped echo / unsanitized $_* / missing nonce','acf-craftstudio'); ?></td><td><?php esc_html_e('XSS and CSRF risks — escape by context, verify nonces.','acf-craftstudio'); ?></td></tr>
<tr><td><?php esc_html_e('Reserved slugs, unguarded flush_rewrite_rules()','acf-craftstudio'); ?></td><td><?php esc_html_e('Broken permalinks and slow requests.','acf-craftstudio'); ?></td></tr>
<tr><td><code>create_function() · each() · mysql_* · get_page_by_title() · showposts</code></td><td><?php esc_html_e('Removed in PHP 7/8 or deprecated in WP — fatal errors or dead code on modern stacks.','acf-craftstudio'); ?></td></tr>
<tr><td><code>extract() · include $var · unlink($var) · file_put_contents($var) · sleep()</code></td><td><?php esc_html_e('Variable-overwrite, path-traversal and worker-blocking risks — use fixed allowlisted paths and explicit variables.','acf-craftstudio'); ?></td></tr>
<tr><td><?php esc_html_e('Redirect without exit (wp_redirect / header Location)','acf-craftstudio'); ?></td><td><?php esc_html_e('Execution continues after the redirect, defeating it and leaking output.','acf-craftstudio'); ?></td></tr>
<tr><td><?php esc_html_e('Wrong escaper context (esc_html in attributes, <?= short echoes), POST forms without nonce, missing ABSPATH guard','acf-craftstudio'); ?></td><td><?php esc_html_e('Context-mismatched escaping, CSRF exposure, and directly-accessible files. Check toggles in the scan toolbar select which groups run.','acf-craftstudio'); ?></td></tr>
</tbody></table></div>
<p style="margin-top:12px"><strong><?php esc_html_e('Dev Bar (frontend, admins only):','acf-craftstudio'); ?></strong> <?php esc_html_e('Template tab = hierarchy + actually-loaded PHP template parts + body classes + the resolved block template and its parts (header/footer/…) on block themes; Assets tab = enqueued handles with defer/async and footer badges + duplicate warnings; Query tab = query count/time (enable SAVEQUERIES in wp-config.php for recent SQL, slow-query and duplicate highlights); ACF tab = matched field groups for the current post and acf-json count; REST tab = routes and namespaces. Quick-toggle it from the top bar on any CraftStudio page, or configure position/mobile visibility in Settings.','acf-craftstudio'); ?></p>
<p><img src="<?php echo esc_url(ACFCS_URL . 'screenshots/code-auditor.png'); ?>" alt="<?php esc_attr_e('Code and Query Auditor findings table','acf-craftstudio'); ?>" style="max-width:100%;height:auto;border:1px solid #d8dde6;border-radius:6px"></p>
<p><img src="<?php echo esc_url(ACFCS_URL . 'screenshots/dev-bar.png'); ?>" alt="<?php esc_attr_e('Frontend Dev Bar inspector on a page','acf-craftstudio'); ?>" style="max-width:100%;height:auto;border:1px solid #d8dde6;border-radius:6px"></p>
<p><strong><?php esc_html_e('Checks groups & export:','acf-craftstudio'); ?></strong> <?php esc_html_e('the scan toolbar groups all 28 rules into 9 checkbox groups (query, reset, unbounded, no-found-rows, escaping/input, deprecated/removed APIs, security risks, slug risks, and an “All Other Rules” catch-all) so newer rules stay reachable after Run. “Export findings JSON” downloads the exact findings shown (after a Run it mirrors your scope + checked groups) as acfcs-audit-*.json. Save a baseline to track +new / −resolved findings across runs (expandable lists in the banner). The copyable summary at the top includes per-rule and per-file counts, scope/checks, and baseline diff when saved, plus site/theme/PHP/user/memory/queries/object-cache/page-time/language/timezone/date-format/time-format/SAVEQUERIES/WP_DEBUG/WP_DEBUG_DISPLAY/posts-per-page/site-title/tagline/published-posts/media/categories/users/comments/spam/pending/trashed/total/post-trash/draft/pending/auto-draft/draft-pages/private-pages/future-pages/pending-pages/total-posts/total-pages/parent-theme/parent-version/active-plugins/inactive-plugins context lines.','acf-craftstudio'); ?></p>
<p><strong><?php esc_html_e('Dev Bar REST tab & diagnostics:','acf-craftstudio'); ?></strong> <?php esc_html_e('the REST tab shows registered route/namespace counts (cached hourly), the endpoint URL and prefix, and whether the current request is a REST request. “Copy diagnostics report” copies a plain-text summary (template, queries, assets, REST) for bug reports. The Assets tab shows per-item local sizes, the local total, the largest asset, and over-budget pills against the Settings budget; the Template tab names the current post (ID, title, type, status) and the request context (front page / singular / archive / search / 404) and the loaded template file.','acf-craftstudio'); ?></p>
</details>
</div>
</div>

<div class="acfcs-card acfcs-info-card">
<details class="acfcs-info-details">
<summary class="acfcs-card-head"><span class="acfcs-icon-badge"><span class="dashicons dashicons-admin-settings"></span></span><div><h2><?php esc_html_e('Settings reference','acf-craftstudio'); ?></h2></div></summary>
<div class="acfcs-table-scroll acfcs-table-scroll--sm"><table class="widefat striped">
<thead><tr><th><?php esc_html_e('Option','acf-craftstudio'); ?></th><th><?php esc_html_e('Default','acf-craftstudio'); ?></th><th><?php esc_html_e('What it does','acf-craftstudio'); ?></th></tr></thead>
<tbody>
<tr><td><strong><?php esc_html_e('Enable Dev Bar','acf-craftstudio'); ?></strong></td><td>On</td><td><?php esc_html_e('Shows the frontend inspector to administrators.','acf-craftstudio'); ?></td></tr>
<tr><td><strong><?php esc_html_e('Show query summary in Dev Bar','acf-craftstudio'); ?></strong></td><td>On</td><td><?php esc_html_e('Shows current-request query count and main-query details on the Dev Bar Query tab. Enable SAVEQUERIES in wp-config.php for recent SQL, slow-query (>5 ms) flags, and duplicate detection.','acf-craftstudio'); ?></td></tr>
<tr><td><strong><?php esc_html_e('Dev Bar position / Hide on small screens','acf-craftstudio'); ?></strong></td><td>Bottom Left / Off</td><td><?php esc_html_e('Docks the Dev Bar at bottom-left, bottom-right, or top-right, and optionally hides it below 640px viewport width.','acf-craftstudio'); ?></td></tr>
<tr><td><strong><?php esc_html_e('Sync to /acf-json/','acf-craftstudio'); ?></strong></td><td>On</td><td><?php esc_html_e('Uses the active theme acf-json folder as ACF local-JSON save/load point (when writable).','acf-craftstudio'); ?></td></tr>
<tr><td><strong><?php esc_html_e('Zidan Select styling (CDN)','acf-craftstudio'); ?></strong></td><td>On</td><td><?php esc_html_e('Loads zidan-select@2.6.2 from jsDelivr to style selects (incl. AJAX comboboxes), switches, radio pills, steppers and text fields on CraftStudio pages only. Turn off if your host blocks CDNs — native WP controls remain.','acf-craftstudio'); ?></td></tr>
<tr><td><strong><?php esc_html_e('Theme scan file limit','acf-craftstudio'); ?></strong></td><td>500</td><td><?php esc_html_e('Max PHP files the Auditor/Enqueue scanners read (50–2000). Raise for very large themes.','acf-craftstudio'); ?></td></tr>
<tr><td><strong><?php esc_html_e('Large-file budget (KB)','acf-craftstudio'); ?></strong></td><td>100</td><td><?php esc_html_e('Frontend weight check flags scripts/styles over this size (10–2000). Shown as the size-budget tile on Smart Enqueue. Included in settings export/import.','acf-craftstudio'); ?></td></tr>
</tbody></table></div>
<p><strong><?php esc_html_e('Zidan feature map:','acf-craftstudio'); ?></strong> <?php esc_html_e('select modes by list size, remote AJAX options (themes/field groups), iOS switches, radio button groups, number stepper, text icons/clear. The Zidan file field (compact variant + custom AJAX upload) powers Settings import; phone, range, date pickers and tags mode are intentionally not used — this plugin has no matching fields (see docs/ZIDAN.md in the plugin folder).','acf-craftstudio'); ?></p>
<p><img src="<?php echo esc_url(ACFCS_URL . 'screenshots/settings.png'); ?>" alt="<?php esc_attr_e('CraftStudio Settings cards','acf-craftstudio'); ?>" style="max-width:100%;height:auto;border:1px solid #d8dde6;border-radius:6px"></p>
</details>
</div>

<div class="acfcs-grid">
<div class="acfcs-card acfcs-info-card">
<details class="acfcs-info-details">
<summary class="acfcs-card-head"><span class="acfcs-icon-badge"><span class="dashicons dashicons-sos"></span></span><div><h2><?php esc_html_e('Troubleshooting','acf-craftstudio'); ?></h2></div></summary>
<ul class="acfcs-list">
<li><strong><?php esc_html_e('No field groups listed:','acf-craftstudio'); ?></strong> <?php esc_html_e('ACF is inactive, or groups are drafts. Publish a group in ACF → Field Groups.','acf-craftstudio'); ?></li>
<li><strong><?php esc_html_e('“Theme not writable”:','acf-craftstudio'); ?></strong> <?php esc_html_e('your host/filesystem is read-only — generation and acf-json need a writable theme folder (or FTP credentials configured in wp-config.php).','acf-craftstudio'); ?></li>
<li><strong><?php esc_html_e('Inputs look native again:','acf-craftstudio'); ?></strong> <?php esc_html_e('CDN blocked or Zidan toggle off. Check Settings → Admin Inputs, or hard-refresh (Ctrl+F5).','acf-craftstudio'); ?></li>
<li><strong><?php esc_html_e('Weight check stale:','acf-craftstudio'); ?></strong> <?php esc_html_e('results cache for 10 minutes — use “Re-run live frontend weight check”.','acf-craftstudio'); ?></li>
<li><strong><?php esc_html_e('Dev Bar missing on frontend:','acf-craftstudio'); ?></strong> <?php esc_html_e('you must be logged in as an administrator and the Dev Bar toggle must be on.','acf-craftstudio'); ?></li>
</ul>
</details>
</div>

<div class="acfcs-card acfcs-info-card">
<details class="acfcs-info-details">
<summary class="acfcs-card-head"><span class="acfcs-icon-badge"><span class="dashicons dashicons-info"></span></span><div><h2><?php esc_html_e('Developer notes & rules','acf-craftstudio'); ?></h2></div></summary>
<ul class="acfcs-list">
<li><?php esc_html_e('Never deregister core jQuery; wrap callbacks in jQuery(function($){…}) with a data-initialized guard.','acf-craftstudio'); ?></li>
<li><?php esc_html_e('Check wp_script_is() / registered URLs before enqueueing shared libraries.','acf-craftstudio'); ?></li>
<li><?php esc_html_e('Version assets with filemtime(); use defer/async + footer placement.','acf-craftstudio'); ?></li>
<li><?php esc_html_e('Prefer new WP_Query() + wp_reset_postdata() + no_found_rows for lists.','acf-craftstudio'); ?></li>
<li><?php esc_html_e('Escape output by context; gate admin tools with manage_options + nonces.','acf-craftstudio'); ?></li>
</ul>
<p><strong><?php esc_html_e('Developer:','acf-craftstudio'); ?></strong> Akhtar Ali · <a href="mailto:web.aliakhtar@gmail.com">web.aliakhtar@gmail.com</a></p>
<p><strong><?php esc_html_e('Zidan Select:','acf-craftstudio'); ?></strong> <a href="https://github.com/akhtar1985/zidan-select" target="_blank" rel="noopener">github.com/akhtar1985/zidan-select</a> (MIT)</p>
</details>
</div>
</div>
</div></div>
</div>
