<?php
if (!defined('ABSPATH')) { exit; }
// View template: variables below are include-scope locals passed by the renderer, not globals.
// phpcs:ignoreFile WordPress.NamingConventions.PrefixAllGlobals

// Rendered by ACFCS_Plugin::render_network_settings() — $settings and $sites provided.
$acfcs_net_msg = isset($_GET['acfcs_network']) ? sanitize_key(wp_unslash($_GET['acfcs_network'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display-only status flag set by the verified admin-post redirect.
?>
<div class="wrap">
<h1><?php esc_html_e('CraftStudio Network Defaults','acf-craftstudio'); ?> <span class="acfcs-ver"><?php echo esc_html(ACFCS_VERSION); ?></span></h1>
<p><?php esc_html_e('Defaults applied to every site on this network. Saving stores them as the network default; “Push to sites” overwrites each site’s CraftStudio settings with these values (up to 100 sites per push). New sites are seeded automatically.','acf-craftstudio'); ?></p>

<?php if('saved'===$acfcs_net_msg): ?><div class="notice notice-success is-dismissible"><p><?php esc_html_e('Network defaults saved.','acf-craftstudio'); ?></p></div><?php endif; ?>
<?php
// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display-only site count set by the verified admin-post redirect.
$acfcs_push_count = isset($_GET['n']) ? absint(wp_unslash($_GET['n'])) : 0;
?>
<?php if('pushed'===$acfcs_net_msg): ?><div class="notice notice-success is-dismissible"><p><?php printf(/* translators: %d: number */ esc_html__('Pushed defaults to %d site(s).','acf-craftstudio'), $acfcs_push_count); ?></p></div><?php endif; ?>

<form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
<?php wp_nonce_field('acfcs_network_save'); ?>
<input type="hidden" name="action" value="acfcs_network_save">
<table class="form-table" role="presentation">
<tbody>
<tr><th scope="row"><?php esc_html_e('Enable Dev Bar','acf-craftstudio'); ?></th><td><label><input type="checkbox" name="acfcs_settings[enable_dev_bar]" value="1" <?php checked(!empty($settings['enable_dev_bar'])); ?>> <?php esc_html_e('Frontend dev inspector for admins','acf-craftstudio'); ?></label></td></tr>
<tr><th scope="row"><?php esc_html_e('Show query summary','acf-craftstudio'); ?></th><td><label><input type="checkbox" name="acfcs_settings[dev_bar_queries]" value="1" <?php checked(!empty($settings['dev_bar_queries'])); ?>></label></td></tr>
<tr><th scope="row"><?php esc_html_e('Dev Bar position','acf-craftstudio'); ?></th><td><select name="acfcs_settings[dev_bar_position]">
<option value="bottom-left" <?php selected($settings['dev_bar_position']??'bottom-left','bottom-left'); ?>>Bottom Left</option>
<option value="bottom-right" <?php selected($settings['dev_bar_position']??'bottom-left','bottom-right'); ?>>Bottom Right</option>
<option value="top-right" <?php selected($settings['dev_bar_position']??'bottom-left','top-right'); ?>>Top Right</option>
</select></td></tr>
<tr><th scope="row"><?php esc_html_e('Hide Dev Bar on mobile','acf-craftstudio'); ?></th><td><label><input type="checkbox" name="acfcs_settings[dev_bar_hide_mobile]" value="1" <?php checked(!empty($settings['dev_bar_hide_mobile'])); ?>></label></td></tr>
<tr><th scope="row"><?php esc_html_e('ACF JSON sync','acf-craftstudio'); ?></th><td><label><input type="checkbox" name="acfcs_settings[json_sync]" value="1" <?php checked(!empty($settings['json_sync'])); ?>> <?php esc_html_e('Sync field groups to theme acf-json/','acf-craftstudio'); ?></label></td></tr>
<tr><th scope="row"><?php esc_html_e('Zidan Select styling','acf-craftstudio'); ?></th><td><label><input type="checkbox" name="acfcs_settings[enable_zidan]" value="1" <?php checked(!empty($settings['enable_zidan'])); ?>> <?php esc_html_e('Bundled admin input styling on CraftStudio pages','acf-craftstudio'); ?></label></td></tr>
<tr><th scope="row"><?php esc_html_e('Scan file limit','acf-craftstudio'); ?></th><td><input type="number" min="50" max="2000" step="50" name="acfcs_settings[scan_file_limit]" value="<?php echo esc_attr($settings['scan_file_limit']); ?>"></td></tr>
<tr><th scope="row"><?php esc_html_e('Asset budget (KB)','acf-craftstudio'); ?></th><td><input type="number" min="10" max="2000" step="10" name="acfcs_settings[asset_size_budget_kb]" value="<?php echo esc_attr($settings['asset_size_budget_kb']); ?>"></td></tr>
<tr><th scope="row"><?php esc_html_e('Remove generated on uninstall','acf-craftstudio'); ?></th><td><label><input type="checkbox" name="acfcs_settings[remove_generated_on_uninstall]" value="1" <?php checked(!empty($settings['remove_generated_on_uninstall'])); ?>> <?php esc_html_e('Delete plugin-generated theme files when the plugin is removed','acf-craftstudio'); ?></label></td></tr>
<tr><th scope="row"><?php esc_html_e('Weekly audit snapshot','acf-craftstudio'); ?></th><td><label><input type="checkbox" name="acfcs_settings[audit_schedule]" value="1" <?php checked(!empty($settings['audit_schedule'])); ?>></label></td></tr>
<tr><th scope="row"><?php esc_html_e('Auto-refresh baseline','acf-craftstudio'); ?></th><td><label><input type="checkbox" name="acfcs_settings[audit_baseline_auto]" value="1" <?php checked(!empty($settings['audit_baseline_auto'])); ?>></label></td></tr>
</tbody>
</table>
<?php submit_button(__('Save network defaults','acf-craftstudio')); ?>
</form>

<hr>
<h2><?php esc_html_e('Push to sites','acf-craftstudio'); ?></h2>
<p><?php printf(/* translators: %d: number */ esc_html__('%d site(s) on this network (max 100 per push). This overwrites each site’s CraftStudio settings with the saved network defaults.','acf-craftstudio'), count((array)$sites)); ?></p>
<form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" onsubmit="return confirm('<?php echo esc_js(__('Overwrite CraftStudio settings on ALL sites with the network defaults?', 'acf-craftstudio')); ?>');">
<?php wp_nonce_field('acfcs_network_push'); ?>
<input type="hidden" name="action" value="acfcs_network_push">
<?php submit_button(__('Push defaults to all sites','acf-craftstudio'), 'secondary', 'submit', false); ?>
</form>
</div>
