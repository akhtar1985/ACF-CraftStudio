# Testing — ACF CraftStudio

## Lint (always)
```powershell
$PHP = "C:\Users\webal\AppData\Roaming\Local\lightning-services\php-8.3.37+4\bin\win64\php.exe"
Get-ChildItem -Recurse D:\Projects\gaps\acf-craftstudio -Filter *.php | ForEach-Object { & $PHP -l $_.FullName }
```

## CLI bootstrap (activate + smoke test)
```powershell
$PHP = "C:\Users\webal\AppData\Roaming\Local\lightning-services\php-8.3.37+4\bin\win64\php.exe"
$EXT = "C:\Users\webal\AppData\Roaming\Local\lightning-services\php-8.3.37+4\bin\win64\ext"
& $PHP -d extension_dir=$EXT -d extension=mysqli -d extension=pdo_mysql -d mysqli.default_port=10008 -r '
define("WP_USE_THEMES", false);
require "E:/sitepath/app/public/wp-load.php";
require_once ABSPATH . "wp-admin/includes/plugin.php";
activate_plugin("acf-craftstudio/acf-craftstudio.php");
echo is_plugin_active("acf-craftstudio/acf-craftstudio.php") ? "ACTIVE\n" : "INACTIVE\n";
$p = ACFCS_Plugin::instance();
echo "groups=", count($p->acf_generator->field_groups()), "\n";
echo "scan files=", $p->auditor->scan_theme(50)["count"], " issues=", count($p->auditor->scan_theme(50)["issues"]), "\n";
echo "front ok=", !empty($p->assets->scan_frontend(true)["ok"]) ? "1" : "0", "\n";
'
```

## PHPUnit suite (tests/)
Requires `tools/phpunit.phar` (PHPUnit 11, gitignored/dev-only — excluded from release zip) and the Local PHP binary with `mbstring` + `mysqli` + `mysqli.default_port=10008`. Run `scripts/sync-to-wp.ps1` first so tests cover the deployed copy.

```powershell
$PHP = "C:\Users\webal\AppData\Roaming\Local\lightning-services\php-8.3.37+4\bin\win64\php.exe"
$EXT = "C:\Users\webal\AppData\Roaming\Local\lightning-services\php-8.3.37+4\bin\win64\ext"
& $PHP -d extension_dir=$EXT -d extension=mysqli -d extension=mbstring -d mysqli.default_port=10008 `
    D:\Projects\gaps\acf-craftstudio\tools\phpunit.phar -c D:\Projects\gaps\acf-craftstudio\tests\phpunit.xml
```

Current coverage (37 tests): `SettingsTest` (sanitize/get_settings), `SlugValidationTest` (auditor `validate_slug`), `AssetManagerTest` (`extract_enqueues`, `build_enqueue_snippet`, `build_safe_js`, `human_size`), `ScaffolderHelpersTest` (`normalize_slug`, `php_slug`, `php_string`), `GeneratorTest` (`normalize_options`, `map_html`).

## Manual checklist
- [ ] wp-admin → ACF CraftStudio: Dashboard, Smart Enqueue, ACF Generator, Code Auditor, Settings load; no PHP warnings in `E:\sitepath\logs\php\error.log`
- [ ] Dashboard: generate a throwaway starter theme + block, confirm files appear, delete throwaways after
- [ ] Smart Enqueue: inventory + duplicates render; generate conditional/guarded snippets; JS snippet uses `jQuery(function($){})` + `data-initialized`
- [ ] Generator: pick a group (create one test group in ACF if none), snippet shows `esc_*`; HTML mapper returns fields
- [ ] Auditor: issues table shows Old vs Refined; slug validator flags `post`, `wp_x`, `BAD SLUG!`
- [ ] Settings: toggle dev bar / JSON sync, save, confirm persisted
- [ ] Frontend logged-in as admin: dev bar visible bottom-left, tabs switch, state survives reload; logged-out: absent
- [ ] Console: no JS errors on admin + frontend
