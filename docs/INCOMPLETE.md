# Incomplete / broken items — ACF CraftStudio 1.6.3

Audit date: 2026-12-15. Source: full read of `acf-craftstudio/` (PHP, JS, CSS, docs, release zip).
Severity: **BUG** = shipped behaviour is wrong · **INC** = feature is half-built / option does nothing · **GAP** = advertised or obviously expected, not present.

> **2026-12-17 update:** All A-level bugs (A1–A12), all B-level incomplete items (B1–B21), and C1–C3/C6/C8–C11 gaps are now fixed/implemented, along with additional runtime fixes (nested Settings `<form>`s, PHP 7.4 `str_contains` compat, mojibake em-dash, Repeater `the_row()`, `SAVEQUERIES` `$wpdb->queries`, and visible-only rule serialization).
> **2026-12-19 update:** C5 (AJAX tool actions) and C7 (KPI deep links) are now fixed.
> **2026-12-19 update:** C4 (PHPUnit suite) is now fixed — `tests/` contains a PHPUnit 11 suite (37 tests) covering settings sanitization, slug validation, asset snippet builders, scaffolder helpers, and generator options/HTML mapping. All documented gaps are now closed.

---

## A. Bugs in shipped behaviour (fix first)

| # | Sev | Where | Problem | Fix direction |
|---|---|---|---|---|
| A1 | FIXED | `admin/views/partials/header.php` quick-toggle form | Hidden inputs carry `dev_bar_queries`, `json_sync`, `enable_zidan`, `scan_file_limit` but **not `asset_size_budget_kb`**. Toggling the Dev Bar from the top bar silently resets the weight budget to 100 KB. | Added the hidden `asset_size_budget_kb` input (verified rendered). |
| A2 | FIXED | `class-asset-manager.php :: build_rules_file()` | Re-enqueues every script with `array()` deps and `null` ver, and styles without media/args. A script that depended on `jquery` loses it after Save Asset Rules; inline/localized data attached to the old handle is lost on `wp_deregister_script`. | Generated code now reads `$wp_scripts->registered[$handle]` / `$wp_styles->registered[$handle]` before deregistering and carries deps, version, args/media and `extra` (localized/inline data) through. Saves dependency fallbacks and guards the file with `ACFCS_ASSET_RULES_LOADED` against double-load fatal. Runtime-tested: jquery dep, version, footer, defer and localized data all preserved. |
| A3 | FIXED | `class-asset-manager.php :: build_enqueue_snippet()` "Flexible layout present" | The generated `while (have_rows()) … break;` check consumes the flexible rows and never calls `reset_rows()`, so the template's own loop renders the remaining layouts only. | Generated check now calls `reset_rows()` after the detection loop (guarded by `function_exists`) before the `return` decision. |
| A4 | FIXED | `class-frontend-bar.php :: render()` | `$queries = $cached['queries'] ?? get_num_queries()` prefers the **previous request's** count from the `acfcs_fb_<user>` transient. | Removed the transient write/read entirely (`capture_queries` + shutdown hook deleted); render uses `get_num_queries()` for the current request. |
| A5 | FIXED | `class-scaffolder.php :: child_theme_files()` | Always enqueues parent `style.css` under `<parent>-style`. Modern parent themes already enqueue their own stylesheet → double load. | Generated child now scans `wp_styles()->queue` for any queued style pointing at the parent `style.css` and only enqueues the parent fallback when none exists; child style no longer hard-depends on the parent handle and runs at priority 20. Runtime test: one parent hit + one child hit. |
| A6 | FIXED | `class-scaffolder.php :: style_header()` | `Theme URI: https://example.com/` and `Author URI: mailto:web.aliakhtar@gmail.com` are hard-coded even when the user types a different Author. | Dashboard now has Theme URI / Author URI inputs. Empty Theme URI is omitted; empty author defaults to “ACF Craft Studio” with the developer URI; custom authors without a URI omit that line. CLI fixtures verified custom and default headers. |
| A7 | FIXED | `admin/views/assets-enqueue.php` | Every notice renders as `notice-error`, including successful "Asset rules saved…" / "Asset rules file removed". | `$result` now tracks `true` / `WP_Error`; notices render `notice-success` on success and `notice-error` only on failure. Delete failure/missing-file are real errors. |
| A8 | FIXED | `admin/views/dashboard.php` "Append registration" | Marker block `ACFCS-BLOCK-REG:<name>:START/END` is appended to `functions.php` but there is **no removal path** (Generated Files → Remove deletes files only). Deleting the block leaves a dead `acf_register_block_type` + `require` that fatals on missing `render.php`. | New "Block Registrations in functions.php" card lists marker blocks with Remove; `remove_block_registration()` strips the exact marker+snippet (CRLF-safe). Deleting `block.json` or `render.php` via Generated Files also removes its registration. CLI-tested detection/removal/restoration and dashboard render. |
| A9 | FIXED | `class-acf-generator.php :: field_snippet()` default branch | ACF **`group`** (ACF 6.0+, Free+PRO), `page_link`, `date_picker/date_time_picker/time_picker`, `color_picker`, `range`, `button_group`, `icon_picker` fall to the text branch → `esc_html( array )` prints "Array" + notice. Layout-only fields (`message`, `tab`, `accordion`, `separator`) are rendered as content. | Added dedicated cases: group (array-backed nested getters), page_link (URL/title list), date/time (`time`), color (escaped swatch + code), range, button_group, icon_picker (escaped class), and layout-only fields are skipped. CLI-generated fixture covers every new type and confirms no "Array" output. |
| A10 | FIXED | `class-acf-generator.php :: front_form_snippet()` | Emits `acf_form()` only. ACF requires `acf_form_head()` before `get_header()` (and it enqueues the form assets); without it the form cannot submit. No `return`/`new_post` settings for the "New post" target. | Two-part snippet now emits `acf_form_head()` for the top of the template (before output) plus the `acf_form()` call; `new_post` target includes `post_type`/`post_status` args. Verified generated text for both targets. |
| A11 | FIXED | `uninstall.php` | Multisite block has broken indentation; `acfcs_health_v1` and `acfcs_fb_*` transients not cleaned. | Tidy per-site helper now clears settings, baseline, frontend/REST/health transients and every `acfcs_fb_*` row (SQL LIKE + cache flush for current users) on each site. Verified with temporary transients; options restored afterwards. |
| A12 | FIXED | `class-asset-manager.php :: scan_frontend()` | `sslverify => false` on every install (accepted limitation in BUILD-LOG). | SSL verification is now disabled only for local/test hosts or non-production environments; production keeps verification on. Live local scan with curl loaded: `ok=1` (1 script, 2 styles, 24 KB). |

## B. Options/features that exist in UI but do nothing (or only partly)

| # | Sev | Where | Problem |
|---|---|---|---|
| B1 | FIXED | Settings → "Show query summary in Dev Bar" (`dev_bar_queries`) | Never read by `class-frontend-bar.php`; the transient write happened on every admin frontend request regardless. | Setting now gates the whole query block: `render()` skips `main_query_meta()`, the toggle meta, the Query tab timing summary and the diagnostics report lines when off (replaced by a one-line hint). The Query tab also gained main-query details (`query_vars`, posts found, pages, per-page setting, elapsed, rows). Runtime test toggled on/off and rendered the bar both ways. |
| B2 | FIXED | Generator → "Escaping Strictness" (`strictness`) | Only appears in the header comment; `strict` vs `standard` produces identical code. | Strict now adds a `?? null` fallback to every `get_field()/get_sub_field()` getter (array-safe esc_* output on PHP 8), applied after loop/escaping transforms through one `apply_body_options()`; Standard keeps the previous output. Fixture: 6 fallbacks in strict, 0 in standard. |
| B3 | FIXED | Generator → "Template Partial Name" (`partial_name`) | Only used as a comment/default filename; it does not create a `get_template_part()` wrapper or a dispatcher. | A name now also appends a partial block: doc header with the matching `get_template_part( '<slug>' )` call and an `$args`-aware `acfcs_partial_field( $args, $name )` helper (post_id / sub support). Empty name keeps the plain template. |
| B4 | FIXED | Generator → Loop Type "Repeater / Flexible" | Only prints a warning when the group lacks that field; otherwise identical to Single. "Custom WP_Query" hard-codes `posts_per_page => 6`, no post type/order UI. | Repeater/Flexible now render the loop field inside `have_rows()` (other fields stay single-record); WP_Query gets posts-per-page / post type / order-by / order inputs (`normalize_options()` is shared by both Generate and Write buttons). |
| B5 | FIXED | Generator inline Flexible Content | Only the **first** layout is illustrated (documented limitation); other layouts produce no code in the inline snippet. | Every layout now gets its own `while ( have_rows() )` branch with its sub-fields (plus the template-part hint). |
| B6 | FIXED | Save Asset Rules → scope "ACF Flexible Layout" | `build_rules_file()` writes a **comment only** (`// ACF Layout scope … enqueue only when the layout is present`), no `have_rows()` condition. Same in the JS `buildRowSnippet()`. Scope "Page Template" without a value is also skipped silently. | Value is now `field` or `field:layout`: the rule is wrapped in `have_rows()` (field only) or in a `get_row_layout()` scan with `reset_rows()` + `$acfcs_has_layout` (field:layout). Empty value writes a "needs a value like sections:hero" comment instead of enqueueing globally. Same logic in `buildRowSnippet()`. |
| B7 | FIXED | Save Asset Rules scopes | No "Specific page (ID/slug)" and no "Post type archive" scope although the conditional generator supports `page`. | Added `Page` (`is_page( 15 / 'slug' )`) and `Post Type Archive` (`is_post_type_archive()`), plus the same `archive` condition in the one-off conditional snippet. Empty values write a skip comment; the "Load only when" select gained the archive option. |
| B8 | FIXED | Block Scaffolder `select` & `number` | `normalize_block_fields()` accepts `select` (with choices) and `number`; `fields.php` outputs choices/default and `render.php` formats numbers and maps select labels safely. |
| B9 | FIXED | ACF Block `block.json` vs PHP registration | `block_registration_snippet()` uses modern `register_block_type( $block_dir )` on `init` (so `block.json` `apiVersion: 3`, `style.css`, `editorStyle`, `supports`, `textdomain`, `example`, and `acf.renderTemplate` all load cleanly) plus `fields.php` on `acf/init`. |
| B10 | FIXED | Options Page snippet | Added `parent_slug` (`acf_add_options_sub_page`), `redirect`, `position`, `icon_url`, `updated_message` inputs & generation; topbar link resolves `acf_get_options_pages()` dynamically. |
| B11 | FIXED | HTML mapper | Supports named `{text:name}`/`{image:name}`/`{link:name}`/`{repeater:name}` placeholders, `<figcaption>`, inline `background-image: url(...)`, YouTube/Vimeo `oembed`, `<video>` URL, and distinct image field names from `alt`/index. |
| B12 | FIXED | Google Map field | `google_map` snippet includes an inline JS/enqueue initialization hint for `.google-map[data-lat][data-lng]` with `data-initialized="true"`. |
| B13 | FIXED | oEmbed field | `oembed` output now uses `wp_kses()` with an explicit iframe/blockquote/link allowlist — safe and consistent with the Code Auditor. |
| B14 | FIXED | Starter theme | Added `comments.php`, `searchform.php`, `sidebar.php` + `widgets_init`, `theme.json`, `languages/index.php`, `editor-styles` support, and footer menu output in `footer.php`. |
| B15 | FIXED | Live weight check | Added per-URL target input (`resolve_scan_url()`, same-host guarded), missing-`alt` image check (`images_missing_alt`), and font stylesheet / preload / `@font-face` reporting. |
| B16 | FIXED | Duplicate-library guard | Expanded `library_patterns()` to 30 libraries (added select2, moment, lodash, alpine, htmx, splide, glide, magnific, waypoints, typed, anime, lottie, plyr, videojs, lazysizes, particles, tilt) and wrapped with `acfcs_library_patterns` filter. |
| B17 | FIXED | Dev Bar tabs & options | Added **ACF** tab (matched field groups + `acf-json` count), body classes on Template tab, and Settings for `dev_bar_position` (`bottom-left`/`bottom-right`/`top-right`) + `dev_bar_hide_mobile` (preserved by header quick-toggle). |
| B18 | FIXED | Auditor `rule_map` | Centralized in `ACFCS_Code_Auditor::rule_map()`, reused by `code-auditor.php` and `export_audit()`, including `redirect-without-exit`, `missing-abspath-guard`, `unprepared-sql`, and `ajax-without-nonce`. |
| B19 | FIXED | Auditor `missing-reset-postdata` | Scoped per `new WP_Query` segment (up to next `new WP_Query` or EOF) and skips `'fields' => 'ids'` queries that do not call `the_post()`/`setup_postdata()`. |
| B20 | FIXED | Slug validator | `validate_slug(..., $check_collisions=true)` now checks collisions against published pages/posts (`get_page_by_path`), active `$wp_rewrite->rules`, and `register_post_type`/`register_taxonomy` declarations in theme files. |
| B21 | FIXED | Generated Files → Remove | Uses `WP_Filesystem` (`ACFCS_Scaffolder::delete_file()`), adds `confirm()` prompts on Remove buttons, and excludes core theme files (`style.css`, `functions.php`, `index.php`, etc.) from the removable list. |

## C. Gaps — status

| # | Sev | Area | Status / Notes |
|---|---|---|---|
| C1 | FIXED | Security | Zidan assets are now bundled locally in `admin/assets/zidan/` (no CDN offload — WP.org review requirement). `acfcs_zidan_cdn_base` filter can still point at a mirror if needed. |
| C2 | FIXED | i18n | Wrapped remaining UI literals, excluded `scripts/`/`docs/`/`.tmp-*` from `scripts/make-pot.php`, and regenerated `languages/acf-craftstudio.pot`. 2026-12-19: added translators comments for all placeholder strings + ordered placeholders for WP.org scan. |
| C3 | FIXED | Packaging | `scripts/build-zip.php` excludes `AGENTS.md`, `docs/`, `scripts/`, `tests/`, `tools/`, dotfiles/dirs, `node_modules/`, and stray artifacts — WP.org "hidden files" compliant. |
| C4 | FIXED | Tests | `tests/` holds a PHPUnit 11 suite (bootstrap loads the Local WP install via `wp-load.php`): SettingsTest, SlugValidationTest, AssetManagerTest, ScaffolderHelpersTest, GeneratorTest — 37 tests / 110 assertions, all passing. Run per `docs/TESTING.md`. |
| C5 | FIXED | REST/AJAX | All tool-page actions (Dashboard, Generator, Auditor, Enqueue) now submit via `wp_ajax_acfcs_tool_action` and swap `.acfcs-main` without a reload; native POST/GET remains the no-JS/failure fallback. |
| C6 | FIXED | Dev Bar a11y | Tabs now include `id`, `aria-controls`, `role="tabpanel"`, `aria-labelledby`, `tabindex`, and Left/Right arrow navigation. |
| C7 | FIXED | Dashboard | KPI tiles are now deep links (Themes, Info, Enqueue, Auditor, generated-files anchor, Settings) with hover/focus styles. |
| C8 | FIXED | Block Scaffolder | `block.json` now includes `textdomain`, `icon` input on Dashboard, and populated `example.attributes.data`. |
| C9 | FIXED | Auditor | Added `unprepared-sql` (`$wpdb` variable interpolation without `prepare()`) and `ajax-without-nonce` (`wp_ajax_*`/`admin_post_*` without nonce verification). |
| C10 | FIXED | Docs drift | Updated `HANDOFF.md`, `ZIDAN.md`, `ACF-PRO.md`, `readme.txt`, `info.php`, and `INCOMPLETE.md`. |
| C11 | FIXED | Dev Bar Query tab | Fixed broken `$GLOBALS['wp_queries']` → `$wpdb->queries` array parsing, added slow-query (`>= 5 ms`) highlighting and duplicate SQL detection. |

## D. Owner-pending (from TASKS/BUILD-LOG)

- UI polish CSS copy into `E:\…` (dev-bar.css) — closed as non-blocking, still unverified on disk.
- QA leftovers on the test site: `acfcs-test-starter` theme, `twentytwentyfive/blocks/acfcs-test-block`, `qa-append-test` block + its marker block in `functions.php`, `group_html_map.json`, imported QA group in ACF.

---

### Suggested order of attack
1. A1, A2, A7, A11 (tiny, user-visible regressions).
2. A3, A4, A8, A9, A10 (generated code correctness).
3. B1, B2, B6, B8, B9 (finish half-built options).
4. A5, A6, B14, B15 (scaffolder + weight check completeness).
5. C3, C2, C1, C10 (release hygiene), then C4 tests.
