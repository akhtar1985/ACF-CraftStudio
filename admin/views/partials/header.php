<?php
if (!defined('ABSPATH')) { exit; }
// View template: variables below are include-scope locals passed by the renderer, not globals.
// phpcs:ignoreFile WordPress.NamingConventions.PrefixAllGlobals

/* Shared plugin top header: badge, theme, ACF status, Dev Bar toggle, Save. */
$acfcs_theme = wp_get_theme();
$acfcs_textdomain = $acfcs_theme->get('TextDomain') ?: get_stylesheet();
if (!function_exists('acf_get_setting')) {
    $acfcs_acf_label = __('ACF Inactive', 'acf-craftstudio');
    $acfcs_acf_class = 'acfcs-status--inactive';
    $acfcs_acf_ver = '';
} elseif (function_exists('acf_add_options_page')) {
    $acfcs_acf_label = __('ACF PRO', 'acf-craftstudio');
    $acfcs_acf_class = 'acfcs-status--pro';
    $acfcs_acf_ver = acf_get_setting('version');
} else {
    $acfcs_acf_label = __('ACF Free', 'acf-craftstudio');
    $acfcs_acf_class = 'acfcs-status--free';
    $acfcs_acf_ver = acf_get_setting('version');
}
$acfcs_current = isset($_GET['page']) ? sanitize_key(wp_unslash($_GET['page'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display-only menu state; no form processing.
$acfcs_opts = $plugin->get_settings();
?>
<div class="acfcs-topbar">
  <div class="acfcs-topbar-brand">
    <span class="acfcs-logo-badge"><span class="dashicons dashicons-editor-code"></span></span>
    <span class="acfcs-brand-name"><?php esc_html_e('ACF CraftStudio', 'acf-craftstudio'); ?><small><?php esc_html_e('Developer Toolkit', 'acf-craftstudio'); ?></small></span>
    <span class="acfcs-ver"><?php echo esc_html(ACFCS_VERSION); ?></span>
  </div>

  <div class="acfcs-topbar-meta">
    <span class="acfcs-meta-item"><span class="dashicons dashicons-admin-appearance"></span> <?php echo esc_html($acfcs_theme->get('Name')); ?> <code><?php echo esc_html($acfcs_textdomain); ?></code></span>
    <span class="acfcs-status <?php echo esc_attr($acfcs_acf_class); ?>"><?php echo esc_html($acfcs_acf_label); ?><?php if ($acfcs_acf_ver) : ?> <small><?php echo esc_html($acfcs_acf_ver); ?></small><?php endif; ?></span>
    <?php if (function_exists('acf_add_options_page')) :
      $acfcs_op_pages = function_exists('acf_get_options_pages') ? (array) acf_get_options_pages() : array();
      $acfcs_op_first = ! empty($acfcs_op_pages) ? reset($acfcs_op_pages) : null;
      $acfcs_op_slug  = (is_array($acfcs_op_first) && ! empty($acfcs_op_first['menu_slug'])) ? $acfcs_op_first['menu_slug'] : '';
      $acfcs_op_url   = $acfcs_op_slug ? admin_url('admin.php?page=' . rawurlencode($acfcs_op_slug)) : admin_url('admin.php?page=acfcs-generator#acfcs-pro-options');
    ?>
      <a class="acfcs-meta-item" href="<?php echo esc_url($acfcs_op_url); ?>"><span class="dashicons dashicons-admin-settings"></span> <?php esc_html_e('Options Pages (PRO)','acf-craftstudio'); ?></a>
    <?php endif; ?>
  </div>

  <div class="acfcs-topbar-actions">
    <form method="post" action="options.php" class="acfcs-quick-toggle">
      <?php settings_fields('acfcs_settings_group'); ?>
      <input type="hidden" name="acfcs_settings[dev_bar_queries]" value="<?php echo esc_attr($acfcs_opts['dev_bar_queries'] ?? 1); ?>">
      <input type="hidden" name="acfcs_settings[dev_bar_position]" value="<?php echo esc_attr($acfcs_opts['dev_bar_position'] ?? 'bottom-left'); ?>">
      <input type="hidden" name="acfcs_settings[dev_bar_hide_mobile]" value="<?php echo esc_attr($acfcs_opts['dev_bar_hide_mobile'] ?? 0); ?>">
      <input type="hidden" name="acfcs_settings[json_sync]" value="<?php echo esc_attr($acfcs_opts['json_sync'] ?? 1); ?>">
      <input type="hidden" name="acfcs_settings[enable_zidan]" value="<?php echo esc_attr($acfcs_opts['enable_zidan'] ?? 1); ?>">
      <input type="hidden" name="acfcs_settings[scan_file_limit]" value="<?php echo esc_attr($acfcs_opts['scan_file_limit'] ?? 500); ?>">
      <input type="hidden" name="acfcs_settings[asset_size_budget_kb]" value="<?php echo esc_attr($acfcs_opts['asset_size_budget_kb'] ?? 100); ?>">
      <label class="acfcs-quick-toggle-label">
        <input type="checkbox" name="acfcs_settings[enable_dev_bar]" value="1" data-zidan="checkbox" data-zidan-variant="switch" data-zidan-switch-style="ios" data-zidan-label="<?php esc_attr_e('Dev Bar','acf-craftstudio'); ?>" <?php checked($acfcs_opts['enable_dev_bar'] ?? 1); ?> onchange="this.form.submit()">
        <?php esc_html_e('Dev Bar', 'acf-craftstudio'); ?>
      </label>
    </form>
    <?php if ('acfcs-settings' === $acfcs_current) : ?>
      <button type="submit" form="acfcs-settings-form" class="button button-primary acfcs-topbar-save"><?php esc_html_e('Save Changes', 'acf-craftstudio'); ?></button>
    <?php else : ?>
      <a class="button button-primary acfcs-topbar-save" href="<?php echo esc_url(admin_url('admin.php?page=acfcs-settings')); ?>"><?php esc_html_e('Save Changes', 'acf-craftstudio'); ?></a>
    <?php endif; ?>
  </div>
</div>
