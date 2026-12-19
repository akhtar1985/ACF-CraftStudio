# Roadmap — suggested features for ACF CraftStudio

Created: 2026-12-19. Status legend: `[ ]` pending · `[~]` in progress · `[x]` done.
Work top-to-bottom unless the owner reorders. Every item: lint PHP, run `tests/` suite, sync via `scripts/sync-to-wp.ps1`, verify live, log to BUILD-LOG.md + TASKS.md.

---

## R1. WP-CLI commands `[x]`

**Goal:** headless/CI access to the plugin's core tools.

**Commands:**
- `wp acfcs status` — plugin version, settings summary, ACF active?, active theme, last scan stats.
- `wp acfcs scan [--limit=N] [--json]` — run `ACFCS_Code_Auditor::scan_theme()`, print issue counts by severity; `--json` emits raw findings.
- `wp acfcs audit-validate <slug> [--kind=post_type|taxonomy|rewrite]` — run `validate_slug()`, print issues.
- `wp acfcs enqueue-inventory [--json]` — `ACFCS_Asset_Manager::scan_theme()` summary.
- `wp acfcs gen-block <slug> --title="..." [--write]` — scaffold a block via `ACFCS_Scaffolder::scaffold_block()` (dry-run prints paths unless `--write`).

**Files:** new `includes/class-wpcli.php` (class `ACFCS_WPCLI` with `add_command` registrations), loaded from `class-plugin.php` only when `defined('WP_CLI') && WP_CLI`.

**Steps:**
1. Create `includes/class-wpcli.php` — `public static function register()` hooking `cli_init`; each command wraps existing class methods, `WP_CLI::line()/success()/warning()/error()`.
2. In `class-plugin.php` constructor (or `instance()`), `if ( defined( 'WP_CLI' ) && WP_CLI ) { require_once ...; ACFCS_WPCLI::register(); }`.
3. `--json` flags use `WP_CLI::print_value( $data, array( 'format' => 'json' ) )`.
4. Tests: extend `tests/` with a smoke test that `class_exists('ACFCS_WPCLI')` under WP_CLI only (skip gracefully otherwise).
5. Verify: `wp acfcs status`, `wp acfcs scan --limit=50` against acf-advance.local.

**Acceptance:** all 5 commands run clean on the test site; `--json` output parses; no admin-side changes.

---

## R2. PHPCS standard / CI export `[x]`

**Goal:** reuse the Auditor's 28 rules outside wp-admin.

**Scope decision needed:** (a) emit findings as `--format=json` already partly exists (export findings JSON) — add `checkstyle`/`phpcs` XML format to the existing export; (b) full PHP_CodeSniffer standard is a large separate artifact — defer unless owner wants it.

**Files:** `admin/views/code-auditor.php` (export handler), `includes/class-plugin.php` (`export_audit` handler), maybe `includes/class-code-auditor.php` (formatter method `format_findings( $issues, $format )`).

**Steps:**
1. Add `format` param to audit export: `json` (current), `checkstyle` (XML), `csv`.
2. `checkstyle` maps each finding → `<file>/<error line= severity= message=/>` consumable by PHPCS-compatible CI reporters.
3. Document in Info & Guide + TESTING.md.

**Acceptance:** export downloads valid checkstyle XML; JSON export unchanged.

---

## R3. ACF JSON drift detection `[x]`

**Goal:** show DB-vs-`acf-json/` drift per field group.

**Files:** `includes/class-acf-generator.php` (new `group_drift( $group_key )` comparing `acf_get_field_group` + local JSON file hash/content), `admin/views/acf-generator.php` (drift badge/column in group list + "Sync to JSON" action using existing `save_group_json()`).

**Steps:**
1. `group_drift()`: load group from DB, load sibling `acf-json/group_<key>.json` if present; compare field structure (normalized) → `in_sync|db_newer|json_only|missing`.
2. View: badge per group row; "Save to acf-json" button reuses `save_group_json( $key, true )` (already overwrite-guarded).
3. Tests: `tests/GeneratorTest.php` — drift states on fixture groups (needs ACF active; skip if `acf_get_field_group` missing).

**Acceptance:** group list shows drift badges; sync button writes file; re-scan shows in-sync.

---

## R4. Scheduled audit + trend `[x]`

**Goal:** weekly WP-Cron theme scan + dashboard trend (e.g., "12 → 8 issues").

**Files:** `includes/class-plugin.php` (cron schedule `acfcs_weekly_audit`, `wp_schedule_event` on activation / `cron_schedules` filter optional), `includes/class-code-auditor.php` (`store_snapshot()`, `get_trend()`), `admin/views/dashboard.php` (trend tile), `uninstall.php` (clear scheduled event + snapshots option).

**Steps:**
1. Store snapshots in option `acfcs_audit_history` (ring buffer, last ~12 weeks: timestamp + severity counts).
2. Dashboard card shows current vs previous snapshot delta.
3. Settings toggle `audit_schedule` (default off — opt-in to avoid surprise cron).

**Acceptance:** enabling setting schedules event; dashboard shows delta after two runs; uninstall clears everything.

---

## R5. Site Health integration `[x]`

**Goal:** CraftStudio section in WP Site Health info tab.

**Files:** `includes/class-plugin.php` (`add_filter('debug_information')`), maybe new partial for fields.

**Steps:**
1. Add `debug_information` filter returning fields: version, settings snapshot (sanitized), ACF status, active theme, dev bar enabled, last frontend scan cached?, audit baseline age.
2. No secrets, no paths beyond theme dir name.

**Acceptance:** Tools → Site Health → Info shows "ACF CraftStudio" section.

---

## R6. Plugins-page action links `[x]`

**Goal:** "Settings" / "Smart Enqueue" links on the plugin row.

**Files:** `includes/class-plugin.php` (`plugin_action_links` filter).

**Steps:** prepend links array → `admin.php?page=acfcs-settings`, `acfcs-enqueue`. i18n strings.

**Acceptance:** links appear on Plugins screen, caps already enforced by page callbacks.

---

## R7. Block-theme (FSE) awareness `[~]`

**Goal:** detect block themes (`wp_is_block_theme()`) and adapt scaffolder: offer pattern/part generation instead of classic `header.php` files.

**Files:** `includes/class-scaffolder.php` (branch in `create_theme`/`scaffold_block`), `admin/views/dashboard.php` (notice/badge when block theme active), docs.

**Steps:**
1. Detect block theme; if active, theme generator shows notice "block themes use patterns — classic starter not applicable" OR generates a block-theme child with `patterns/` + `parts/`.
2. Minimal viable: detection + clear admin notice + docs note; full FSE scaffolding is a larger follow-up.

**Acceptance:** no broken scaffolds on TT4/block themes; notice explains path forward.

---

## R8. Multisite network defaults `[ ]`

**Goal:** network-admin page setting plugin defaults for new sites.

**Files:** new `includes/class-network.php`, `class-plugin.php` (hook `network_admin_menu` when `is_multisite()`).

**Steps:**
1. `acfcs_network_settings` site option (network-wide defaults); new sites get them via `wpmu_new_blog` or lazy-merge in `get_settings()` when option absent.
2. Only build if owner confirms multisite use — otherwise mark wontfix.

**Acceptance:** network admin page saves defaults; new site inherits.

---

## R9. Admin dashboard widget `[x]`

**Goal:** wp-admin home widget: audit issue count, dev bar status, quick links.

**Files:** `includes/class-plugin.php` (`wp_dashboard_setup` + `wp_add_dashboard_widget`).

**Steps:** widget renders counts from last audit transient/option + links to plugin pages.

**Acceptance:** widget appears for `manage_options` users; dismissible via Screen Options.

---

## R10. Uninstall cleanup option `[x]`

**Goal:** optional checkbox on Settings → "Delete generated files on uninstall" — writes `acfcs_remove_generated_on_uninstall` option; `uninstall.php` deletes listed generated files (allowlist via `generated_files()`) only when set.

**Files:** `admin/views/settings.php` (danger-zone field), `includes/class-plugin.php` (sanitize key), `uninstall.php`.

**Steps:**
1. Add setting + sanitize.
2. uninstall.php: if option set, iterate `generated_files()` allowlist and `wp_delete_file` each; heavy confirm text in UI.
3. Default OFF — files are user's property.

**Acceptance:** default uninstall still deletes nothing; opt-in removes only allowlisted generated files.

---

## Order & notes

- R1 first (independent, high value). R5+R6 are tiny and can be bundled with any session. R2 needs the format decision. R8 only if multisite matters.
- All items must keep: `manage_options` + nonces on admin paths, escaping by context, PHP 7.4 compat (`str_contains` banned — see HANDOFF), no jQuery deregistration.
