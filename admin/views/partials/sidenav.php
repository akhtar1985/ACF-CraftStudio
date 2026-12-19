<?php
if (!defined('ABSPATH')) { exit; }
// View template: variables below are include-scope locals passed by the renderer, not globals.
// phpcs:ignoreFile WordPress.NamingConventions.PrefixAllGlobals

$acfcs_page = isset($_GET['page']) ? sanitize_key(wp_unslash($_GET['page'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display-only menu state; no form processing.
$acfcs_tabs = array(
    array('acf-craftstudio', __('Overview & Scaffolder', 'acf-craftstudio'), 'dashicons-admin-appearance', array('acf-craftstudio')),
    array('acfcs-enqueue', __('Assets & JS Guard', 'acf-craftstudio'), 'dashicons-performance', array('acfcs-enqueue')),
    array('acfcs-generator', __('ACF Code Builder', 'acf-craftstudio'), 'dashicons-editor-code', array('acfcs-generator')),
    array('acfcs-auditor', __('Code & Query Auditor', 'acf-craftstudio'), 'dashicons-search', array('acfcs-auditor')),
);
?>
<aside class="acfcs-sidenav" aria-label="<?php esc_attr_e('ACF CraftStudio sections', 'acf-craftstudio'); ?>">
  <nav>
    <span class="acfcs-sidenav-label"><?php esc_html_e('Workspace', 'acf-craftstudio'); ?></span>
    <?php foreach ($acfcs_tabs as $tab) : ?>
      <a class="acfcs-sidenav-link<?php echo in_array($acfcs_page, $tab[3], true) ? ' is-active' : ''; ?>" href="<?php echo esc_url(admin_url('admin.php?page=' . $tab[0])); ?>">
        <span class="dashicons <?php echo esc_attr($tab[2]); ?>"></span><span><?php echo esc_html($tab[1]); ?></span>
      </a>
    <?php endforeach; ?>
  </nav>
  <nav class="acfcs-sidenav-secondary">
    <span class="acfcs-sidenav-label"><?php esc_html_e('System', 'acf-craftstudio'); ?></span>
    <a class="acfcs-sidenav-link<?php echo 'acfcs-info' === $acfcs_page ? ' is-active' : ''; ?>" href="<?php echo esc_url(admin_url('admin.php?page=acfcs-info')); ?>"><span class="dashicons dashicons-info"></span><span><?php esc_html_e('Info & Guide', 'acf-craftstudio'); ?></span></a>
    <a class="acfcs-sidenav-link<?php echo 'acfcs-settings' === $acfcs_page ? ' is-active' : ''; ?>" href="<?php echo esc_url(admin_url('admin.php?page=acfcs-settings')); ?>"><span class="dashicons dashicons-admin-settings"></span><span><?php esc_html_e('Settings', 'acf-craftstudio'); ?></span></a>
  </nav>
</aside>
