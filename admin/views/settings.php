<?php
if (!defined('ABSPATH')) { exit; }
// View template: variables below are include-scope locals passed by the renderer, not globals.
// phpcs:ignoreFile WordPress.NamingConventions.PrefixAllGlobals

$settings=$plugin->get_settings();
$sw='data-zidan="checkbox" data-zidan-variant="switch" data-zidan-switch-style="ios"';
?>
<div class="wrap acfcs-wrap tf-dev-wrap">
<?php include __DIR__ . '/partials/header.php'; ?>
<div class="acfcs-layout"><?php include __DIR__ . '/partials/sidenav.php'; ?><div class="acfcs-main">
<h1><?php esc_html_e('ACF CraftStudio Settings','acf-craftstudio'); ?> <span class="acfcs-ver"><?php echo esc_html(ACFCS_VERSION); ?></span></h1>
<p class="acfcs-lead"><?php esc_html_e('Tune the dev inspector, ACF JSON sync, and admin input styling. Changes apply to administrators only and take effect on save.','acf-craftstudio'); ?></p>
<?php
// phpcs:disable WordPress.Security.NonceVerification.Recommended -- display-only status flags set by verified admin-post redirects.
$acfcs_import_msg = isset($_GET['acfcs_import']) ? sanitize_key(wp_unslash($_GET['acfcs_import'])) : null;
$acfcs_reset_msg  = isset($_GET['acfcs_reset']) ? sanitize_key(wp_unslash($_GET['acfcs_reset'])) : null;
// phpcs:enable WordPress.Security.NonceVerification.Recommended
?>
<?php if (null !== $acfcs_import_msg) : ?>
  <?php if ('ok' === $acfcs_import_msg) : ?>
    <div class="notice notice-success is-dismissible"><p><?php esc_html_e('Settings imported successfully.','acf-craftstudio'); ?></p></div>
  <?php else : ?>
    <div class="notice notice-error is-dismissible"><p><?php esc_html_e('Import failed — upload a valid ACF CraftStudio settings JSON file (max 64 KB).','acf-craftstudio'); ?></p></div>
  <?php endif; ?>
<?php endif; ?>
<?php if (null !== $acfcs_reset_msg) : ?>
  <?php if ('ok' === $acfcs_reset_msg) : ?>
    <div class="notice notice-success is-dismissible"><p><?php esc_html_e('Settings reset to defaults.','acf-craftstudio'); ?></p></div>
  <?php else : ?>
    <div class="notice notice-error is-dismissible"><p><?php esc_html_e('Reset cancelled — tick the confirmation box first.','acf-craftstudio'); ?></p></div>
  <?php endif; ?>
<?php endif; ?>

<form method="post" action="options.php" class="acfcs-settings-form" id="acfcs-settings-form">
<?php settings_fields('acfcs_settings_group'); ?>

<div class="acfcs-settings-grid">
<div class="acfcs-card acfcs-settings-card">
  <div class="acfcs-card-head"><span class="acfcs-icon-badge"><span class="dashicons dashicons-layout"></span></span><div><h2 class="acfcs-section-title"><?php esc_html_e('Frontend Dev Bar','acf-craftstudio'); ?></h2><p class="acfcs-section-hint"><?php esc_html_e('An inspector docked on the frontend, visible only to administrators (manage_options).','acf-craftstudio'); ?></p></div></div>

  <div class="acfcs-setting-row">
    <div class="acfcs-setting-text">
      <strong><?php esc_html_e('Enable Dev Bar','acf-craftstudio'); ?></strong>
      <p><?php esc_html_e('Shows the active template, loaded template parts, enqueued assets, and query summary. Open/closed state and active tab are remembered per user.','acf-craftstudio'); ?></p>
    </div>
    <label class="acfcs-setting-control"><input type="checkbox" name="acfcs_settings[enable_dev_bar]" value="1" <?php echo esc_attr( $sw ); ?> aria-label="<?php esc_attr_e('Enable Dev Bar','acf-craftstudio'); ?>" <?php checked($settings['enable_dev_bar']); ?>></label>
  </div>

  <div class="acfcs-setting-row acfcs-setting-row--sub">
    <div class="acfcs-setting-text">
      <strong><?php esc_html_e('Show query summary in Dev Bar','acf-craftstudio'); ?></strong>
      <p><?php esc_html_e('Shows the database query count and main-query details on the Dev Bar Query tab (current request only). Turn off to hide them; enable SAVEQUERIES in wp-config.php for a full query log.','acf-craftstudio'); ?></p>
    </div>
    <label class="acfcs-setting-control"><input type="checkbox" name="acfcs_settings[dev_bar_queries]" value="1" <?php echo esc_attr( $sw ); ?> aria-label="<?php esc_attr_e('Show query summary in Dev Bar','acf-craftstudio'); ?>" <?php checked($settings['dev_bar_queries']); ?>></label>
  </div>

  <div class="acfcs-setting-row acfcs-setting-row--sub">
    <div class="acfcs-setting-text">
      <strong><label for="acfcs-devbar-position"><?php esc_html_e('Dev Bar position','acf-craftstudio'); ?></label></strong>
      <p><?php esc_html_e('Corner where the floating Dev Bar badge docks on the frontend.','acf-craftstudio'); ?></p>
    </div>
    <div class="acfcs-setting-control">
      <select id="acfcs-devbar-position" name="acfcs_settings[dev_bar_position]">
        <option value="bottom-left" <?php selected($settings['dev_bar_position'] ?? 'bottom-left', 'bottom-left'); ?>><?php esc_html_e('Bottom Left','acf-craftstudio'); ?></option>
        <option value="bottom-right" <?php selected($settings['dev_bar_position'] ?? 'bottom-left', 'bottom-right'); ?>><?php esc_html_e('Bottom Right','acf-craftstudio'); ?></option>
        <option value="top-right" <?php selected($settings['dev_bar_position'] ?? 'bottom-left', 'top-right'); ?>><?php esc_html_e('Top Right','acf-craftstudio'); ?></option>
      </select>
    </div>
  </div>

  <div class="acfcs-setting-row acfcs-setting-row--sub">
    <div class="acfcs-setting-text">
      <strong><?php esc_html_e('Hide Dev Bar on small screens','acf-craftstudio'); ?></strong>
      <p><?php esc_html_e('Hides the Dev Bar below 640px viewport width so it does not cover mobile layouts during responsive checks.','acf-craftstudio'); ?></p>
    </div>
    <label class="acfcs-setting-control"><input type="checkbox" name="acfcs_settings[dev_bar_hide_mobile]" value="1" <?php echo esc_attr( $sw ); ?> aria-label="<?php esc_attr_e('Hide Dev Bar on small screens','acf-craftstudio'); ?>" <?php checked(!empty($settings['dev_bar_hide_mobile'])); ?>></label>
  </div>
</div>

<div class="acfcs-card acfcs-settings-card">
  <div class="acfcs-card-head"><span class="acfcs-icon-badge"><span class="dashicons dashicons-database"></span></span><div><h2 class="acfcs-section-title"><?php esc_html_e('ACF Local JSON','acf-craftstudio'); ?></h2><p class="acfcs-section-hint"><?php esc_html_e('Keep field groups in version control as JSON files inside the active theme.','acf-craftstudio'); ?></p></div></div>

  <div class="acfcs-setting-row">
    <div class="acfcs-setting-text">
      <strong><?php esc_html_e('Sync to active theme /acf-json/','acf-craftstudio'); ?></strong>
      <p><?php esc_html_e('Adds the theme acf-json folder as an ACF save/load point when the theme directory is writable.','acf-craftstudio'); ?></p>
    </div>
    <label class="acfcs-setting-control"><input type="checkbox" name="acfcs_settings[json_sync]" value="1" <?php echo esc_attr( $sw ); ?> aria-label="<?php esc_attr_e('Sync to active theme acf-json','acf-craftstudio'); ?>" <?php checked($settings['json_sync']); ?>></label>
  </div>
</div>

<div class="acfcs-card acfcs-settings-card">
  <div class="acfcs-card-head"><span class="acfcs-icon-badge"><span class="dashicons dashicons-admin-settings"></span></span><div><h2 class="acfcs-section-title"><?php esc_html_e('Admin Inputs','acf-craftstudio'); ?></h2><p class="acfcs-section-hint"><?php esc_html_e('How form controls on CraftStudio admin pages are presented.','acf-craftstudio'); ?></p></div></div>

  <div class="acfcs-setting-row">
    <div class="acfcs-setting-text">
      <strong><?php esc_html_e('Zidan Select styling','acf-craftstudio'); ?></strong>
      <p><?php esc_html_e('Loads the bundled zidan-select@2.6.2 build (github.com/akhtar1985/zidan-select) for selects, switches, radio pills, steppers, and text fields on CraftStudio pages only. Native values stay untouched.','acf-craftstudio'); ?></p>
    </div>
    <label class="acfcs-setting-control"><input type="checkbox" name="acfcs_settings[enable_zidan]" value="1" <?php echo esc_attr( $sw ); ?> aria-label="<?php esc_attr_e('Zidan Select styling','acf-craftstudio'); ?>" <?php checked($settings['enable_zidan'] ?? 1); ?>></label>
  </div>
</div>

<div class="acfcs-card acfcs-settings-card">
  <div class="acfcs-card-head"><span class="acfcs-icon-badge"><span class="dashicons dashicons-search"></span></span><div><h2 class="acfcs-section-title"><?php esc_html_e('Limits & Thresholds','acf-craftstudio'); ?></h2><p class="acfcs-section-hint"><?php esc_html_e('Scanner and weight-check limits.','acf-craftstudio'); ?></p></div></div>

  <div class="acfcs-setting-row">
    <div class="acfcs-setting-text">
      <strong><label for="acfcs-scan-limit"><?php esc_html_e('Theme scan file limit','acf-craftstudio'); ?></label></strong>
      <p><?php esc_html_e('Maximum number of PHP files scanned in the active theme. Higher is more thorough but slower on large themes (50–2000).','acf-craftstudio'); ?></p>
    </div>
    <div class="acfcs-setting-control acfcs-setting-control--number">
      <input type="number" id="acfcs-scan-limit" min="50" max="2000" step="50" data-zidan-stepper="stacked" name="acfcs_settings[scan_file_limit]" value="<?php echo esc_attr($settings['scan_file_limit']); ?>">
    </div>
  </div>


  <div class="acfcs-setting-row">
    <div class="acfcs-setting-text">
      <strong><label for="acfcs-asset-budget"><?php esc_html_e('Large-file budget (KB)','acf-craftstudio'); ?></label></strong>
      <p><?php esc_html_e('Scripts and styles larger than this are flagged in the weight check. Applies on the next scan — use “Re-run live frontend weight check” to bypass the 10-minute cache (10–2000).','acf-craftstudio'); ?></p>
    </div>
    <div class="acfcs-setting-control acfcs-setting-control--number">
      <input type="number" id="acfcs-asset-budget" min="10" max="2000" step="10" data-zidan-stepper="stacked" name="acfcs_settings[asset_size_budget_kb]" value="<?php echo esc_attr($settings['asset_size_budget_kb'] ?? 100); ?>">
    </div>
  </div>

  <div class="acfcs-setting-row">
    <div class="acfcs-setting-text">
      <strong><label for="acfcs-audit-schedule"><?php esc_html_e('Weekly audit snapshot','acf-craftstudio'); ?></label></strong>
      <p><?php esc_html_e('Runs the Code Auditor scan automatically once a week (WP-Cron) and keeps the last 12 snapshots. The Dashboard then shows the issue trend (e.g. 12 → 8) instead of a single count. Off by default.','acf-craftstudio'); ?></p>
    </div>
    <div class="acfcs-setting-control">
      <label class="acfcs-setting-control"><input type="checkbox" id="acfcs-audit-schedule" name="acfcs_settings[audit_schedule]" value="1" <?php echo esc_attr( $sw ); ?> aria-label="<?php esc_attr_e('Weekly audit snapshot','acf-craftstudio'); ?>" <?php checked(!empty($settings['audit_schedule'])); ?>></label>
    </div>
  </div>

  <div class="acfcs-setting-row">
    <div class="acfcs-setting-text">
      <strong><label for="acfcs-audit-baseline-auto"><?php esc_html_e('Auto-refresh audit baseline','acf-craftstudio'); ?></label></strong>
      <p><?php esc_html_e('When the weekly audit snapshot runs, also overwrite the audit baseline with the latest findings — so the Auditor’s “new vs resolved” diff and `wp acfcs scan --baseline` always compare against last week instead of a stale manual save. Requires the weekly snapshot above to be enabled. Off by default.','acf-craftstudio'); ?></p>
    </div>
    <div class="acfcs-setting-control">
      <label class="acfcs-setting-control"><input type="checkbox" id="acfcs-audit-baseline-auto" name="acfcs_settings[audit_baseline_auto]" value="1" <?php echo esc_attr( $sw ); ?> aria-label="<?php esc_attr_e('Auto-refresh audit baseline','acf-craftstudio'); ?>" <?php checked(!empty($settings['audit_baseline_auto'])); ?>></label>
    </div>
  </div>
</div>

<div class="acfcs-card acfcs-settings-card acfcs-settings-card--wide">
  <div class="acfcs-card-head"><span class="acfcs-icon-badge"><span class="dashicons dashicons-download"></span></span><div><h2 class="acfcs-section-title"><?php esc_html_e('Export / Import','acf-craftstudio'); ?></h2><p class="acfcs-section-hint"><?php esc_html_e('Move these settings between sites as one JSON file. Imports run through the same sanitizer as this form.','acf-craftstudio'); ?></p></div></div>
  <div class="acfcs-setting-row acfcs-setting-row--stack">
    <div class="acfcs-setting-text"><strong><?php esc_html_e('Export settings','acf-craftstudio'); ?></strong><p><?php esc_html_e('Download the current CraftStudio options as acf-craftstudio-settings.json.','acf-craftstudio'); ?></p></div>
    <div class="acfcs-setting-control">
      <button class="button" type="submit" form="acfcs-export-form"><?php esc_html_e('Download JSON','acf-craftstudio'); ?></button>
    </div>
  </div>
  <div class="acfcs-setting-row acfcs-setting-row--stack">
    <div class="acfcs-setting-text"><strong><?php esc_html_e('Import settings','acf-craftstudio'); ?></strong><p><?php esc_html_e('Upload a previously exported JSON file. Unknown keys are discarded; values are clamped by the sanitizer.','acf-craftstudio'); ?></p></div>
    <div class="acfcs-setting-control acfcs-setting-control--row">
      <input type="file" id="acfcs-settings-file" name="settings_file" form="acfcs-import-form" accept=".json,application/json" data-no-zidan required>
      <button class="button" type="submit" form="acfcs-import-form"><?php esc_html_e('Import','acf-craftstudio'); ?></button>
    </div>
  </div>
  <div class="acfcs-setting-row acfcs-setting-row--stack">
    <div class="acfcs-setting-text"><strong><?php esc_html_e('Reset to defaults','acf-craftstudio'); ?></strong><p><?php esc_html_e('Restores every CraftStudio option to its default. Generated theme files (asset rules, blocks, snippets) are NOT deleted.','acf-craftstudio'); ?></p></div>
    <div class="acfcs-setting-control">
      <label><input type="checkbox" name="acfcs_confirm_reset" value="1" form="acfcs-reset-form" data-zidan="checkbox" aria-label="<?php esc_attr_e('Yes, reset','acf-craftstudio'); ?>"> <?php esc_html_e('Yes, reset','acf-craftstudio'); ?></label>
      <button class="button" type="submit" form="acfcs-reset-form"><?php esc_html_e('Reset settings','acf-craftstudio'); ?></button>
    </div>
  </div>
  <div class="acfcs-setting-row acfcs-setting-row--stack">
    <div class="acfcs-setting-text"><strong style="color:#b32d2e"><?php esc_html_e('Delete generated files on uninstall','acf-craftstudio'); ?></strong><p><?php esc_html_e('OFF by default: uninstalling removes only plugin options and dev-bar state — files CraftStudio generated into your theme stay yours. If you enable this, uninstall will also delete generated files listed on the Dashboard (asset rules, blocks, PRO snippets, flexible partials). acf-json/ sync files and functions.php/style.css are always kept.','acf-craftstudio'); ?></p></div>
    <div class="acfcs-setting-control">
      <label><input type="checkbox" name="acfcs_settings[remove_generated_on_uninstall]" value="1" <?php checked(!empty($settings['remove_generated_on_uninstall'])); ?> data-zidan="checkbox" aria-label="<?php esc_attr_e('Delete generated files on uninstall','acf-craftstudio'); ?>"> <?php esc_html_e('Yes, delete on uninstall','acf-craftstudio'); ?></label>
    </div>
  </div>
</div>
</div><!-- /.acfcs-settings-grid -->

<div class="acfcs-savebar">
  <span class="acfcs-savebar-note"><?php esc_html_e('All admin tools require manage_options and use WordPress nonces. Uninstall removes options and dev-bar user meta; generated theme files are never deleted.','acf-craftstudio'); ?></span>
  <?php submit_button(__('Save Settings','acf-craftstudio'), 'primary acfcs-save-btn', 'submit', false); ?>
</div>

</form>

<form id="acfcs-export-form" method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" hidden>
  <input type="hidden" name="action" value="acfcs_export_settings">
  <?php wp_nonce_field('acfcs_export'); ?>
</form>
<form id="acfcs-import-form" method="post" enctype="multipart/form-data" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" hidden>
  <input type="hidden" name="action" value="acfcs_import_settings">
  <?php wp_nonce_field('acfcs_import'); ?>
</form>
<form id="acfcs-reset-form" method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" hidden>
  <input type="hidden" name="action" value="acfcs_reset_settings">
  <?php wp_nonce_field('acfcs_reset_settings'); ?>
</form>
</div></div>
</div>
