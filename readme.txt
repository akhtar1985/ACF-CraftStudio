=== ACF CraftStudio ===
Contributors: akhtarali
Tags: acf, advanced custom fields, theme generator, enqueue, code auditor, developer tools
Requires at least: 5.9
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.6.4
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A developer toolkit for Advanced Custom Fields: theme and block scaffolding, conditional asset loading, escaped ACF code generation, a theme code/query auditor, and an admin-only frontend dev bar.

== Description ==

ACF CraftStudio helps WordPress theme developers build faster and ship cleaner code:

* **Starter / Child Theme Generator** — complete classic theme files (header, footer, front-page, page, single, archive, 404, template-parts, inc/, assets) or a child theme with correct parent-style ordering.
* **ACF Block Scaffolder** — generates `blocks/<slug>/` with `block.json`, `render.php`, `style.css`, and a local field group (`fields.php`).
* **ACF PHP Generator** — escaped `get_field()` / `have_rows()` / `get_sub_field()` templates from your field groups, Flexible Content partials, and a static-HTML to ACF field mapper.
* **Smart Enqueue** — theme asset inventory, duplicate-library detection (jQuery, Swiper, Slick, GSAP, Bootstrap, AOS…), conditional (page / post type / template / block / flexible layout) `filemtime()`-versioned enqueue snippets with defer/async, a duplicate-safe guard using `wp_script_is()`, and a safe `jQuery(function($){…})` + `data-initialized` initializer. Core jQuery is never deregistered.
* **Live Weight Check** — flags render-blocking scripts/styles, assets over 100 KB, and images missing width/height that hurt Core Web Vitals.
* **Code & Query Auditor** — read-only theme scan for `query_posts()`, unbounded `posts_per_page => -1`, missing `wp_reset_postdata()` / `no_found_rows`, unescaped output, unsanitized superglobals, and unguarded `flush_rewrite_rules()`, with side-by-side Old vs Refined suggestions. Includes a CPT/taxonomy/rewrite slug validator.
* **Frontend Dev Bar** (admins only) — active template hierarchy, actually-loaded template parts, body classes, enqueued handles, query summary (with `SAVEQUERIES` recent SQL, slow-query & duplicate detection), matched ACF field groups (with editor deep-links for admins), REST routes, and diagnostics report. Configurable corner position & mobile visibility in Settings.
* **FSE Pattern Scaffolder** — generates block-theme patterns (`patterns/<slug>.php`) from presets (hero, CTA, cards, testimonial) or custom block markup, with WordPress pattern headers; registers immediately.
* **acf-json Health & Drift** — validates every synced group JSON (syntax, keys, duplicate fields, location rules), exports DB↔JSON drift status, and reports field-group health (empty location rules, unregistered post types/taxonomies/blocks).
* **Import Preview** — review a summary (title, key, field count/types, location rules, duplicates) before confirming a field-group JSON import.
* **Auditor Baselines & Scheduling** — save an audit baseline and see only new issues; optional weekly snapshots with an issue-count trend, `// acfcs-ignore` inline suppression, a PHP-version-aware rule, and JSON/CSV/Checkstyle exports.
* **WP-CLI Suite** — `wp acfcs` commands for status, scans (with `--baseline` / `--fail-on-critical` CI gating), JSON validation, group reports, doctor checks, enqueue inventory, and block/pattern scaffolding.
* **System & Ops** — dashboard system-doctor card (PHP/WP floors, filesystem, extensions, cron), wp-admin dashboard widget, admin-bar menu, Site Health section, and multisite network defaults with push-to-sites and auto-seed.
* **Zidan Select admin inputs (CDN)** — selects (including AJAX comboboxes for themes/field groups), iOS switches, radio pills, steppers, and styled text fields on CraftStudio pages only, via the pinned `zidan-select@2.6.2` build from jsDelivr. Can be turned off in Settings; native controls remain underneath.

All admin tools require the `manage_options` capability and use WordPress nonces. ACF is required for field-group, block, and flexible-content generation; scaffolding, enqueue tools, auditing, and the dev bar work without it.

== Screenshots ==

1. Dashboard — top header bar, side navigation, health cards, and theme/block generators.
2. Smart Enqueue — asset inventory with loading strategy and duplicate-library badges, plus the live weight check.
3. ACF Code Builder — field-group selector (AJAX search), generated escaped PHP, flexible partials, and Write-to-Theme.
4. Code Auditor — scan results with Old vs Refined suggestions and the slug validator.
5. Frontend Dev Bar — template, assets, and query inspector as seen by administrators on the live site.
6. Settings — grouped option cards with switches and the sticky save bar.

== Installation ==

1. Upload the plugin zip via Plugins → Add New → Upload Plugin, or copy the `acf-craftstudio` folder into `wp-content/plugins/`.
2. Activate ACF CraftStudio.
3. Open **ACF CraftStudio** in the admin menu. Start with **Info & Guide** for an option-by-option tour with examples.
4. Optional: ensure your active theme folder is writable for theme/block scaffolding and `/acf-json/` sync.

== Frequently Asked Questions ==

= Does it modify my theme automatically? =
Only when you explicitly use a generator: theme creation writes a new theme folder, block scaffolding writes into the active theme's `blocks/` folder, flexible partials write to `template-parts/flexible/`, and Write-to-Theme writes the path you choose. Existing files are never overwritten unless you tick the overwrite option. The auditor is read-only.

= Will the Zidan CDN break my admin if it's unreachable? =
No. Enhancement is progressive: native WordPress controls stay in the DOM and remain fully functional if the CDN cannot load. You can also turn Zidan styling off in Settings.

= Does it work without ACF? =
Theme scaffolding, enqueue tools, weight check, auditor, and dev bar work. Field-group templates, block field groups, flexible partials, and AJAX group search require Advanced Custom Fields.

= What does uninstall remove? =
Plugin options, audit baselines/snapshots, per-user dev-bar state, and pending import previews. Files generated into your theme are yours — they are only removed if you explicitly enable "Remove generated files on uninstall" in Settings.

== Changelog ==

= 1.6.4 =
* WP-CLI suite: `wp acfcs status|scan|audit-validate|enqueue-inventory|gen-block|gen-pattern|doctor|json-validate|groups-report`; `scan --baseline` diffs against a saved baseline and `--fail-on-critical` exits non-zero for CI gates.
* Code Auditor: PHP-version-aware `php8-feature` rule, `// acfcs-ignore` / `acfcs-ignore-file` suppression comments, baseline diff view, JSON/CSV/Checkstyle exports, scheduled weekly snapshots with dashboard trend.
* ACF Generator: acf-json directory validator, DB↔JSON drift status, field-group health report (empty rules, unregistered post types/taxonomies/blocks), two-step import preview, PRO snippet write-to-theme.
* Scaffolder: FSE block-pattern generator (`patterns/<slug>.php`) with presets and a dashboard card.
* Dev Bar: ACF group titles link to the field-group editor for admins.
* Admin: system-doctor card, wp-admin dashboard widget, admin-bar CraftStudio menu, Site Health section, AJAX tool actions (no full-page reloads), dashboard KPI deep links.
* Settings: weekly audit schedule toggle, auto-baseline refresh, opt-in generated-file cleanup on uninstall; settings import/export extended to all options.
* Multisite: network-admin defaults page with push-to-sites and auto-seed for new sites.
* WordPress.org review compliance: bundled Zidan assets locally (no CDN offload), heredoc templates converted to strings, translators comments + ordered placeholders, wp_parse_url/wp_count_terms/wp_is_writable fixes, escaping fixes, packaging excludes dotfiles.

= 1.6.3 =
* ACF Generator: PRO snippet generators can now write directly to the active theme — Options Page to `inc/acfcs-options-page.php`, Front-end Form to `template-parts/acfcs-front-form.php` (overwrite-guarded).

= 1.6.2 =
* Code Auditor: Export findings JSON — download the current scan (scope + checks mirrored from the page) as a structured JSON file.

= 1.6.1 =
* Frontend Dev Bar: Copy diagnostics report button — one-click plain-text summary (template, queries, assets, REST) for bug reports.

= 1.6.0 =
* Frontend Dev Bar: new REST tab — registered route/namespace counts (hourly cached), endpoint URL, prefix, and current-request detection.

= 1.5.3 =
* ACF Generator: new ACF PRO snippet generators — Options Page registration (`acf_add_options_page()`) and Front-end Form (`acf_form()` for new/current post or options page), both guarded and downloadable. Topbar gains an Options Pages shortcut on PRO sites.

= 1.5.2 =
* Auditor: warn on `unserialize()` of variables (object-injection risk if attacker-controlled) and on the removed `caller_get_posts` query arg (joining `showposts`).

= 1.5.1 =
* Fix enqueue src extraction borrowing later calls' strings for non-literal sources (e.g. `get_stylesheet_uri()`); such rows now correctly report no literal src and are skipped by Save Asset Rules.

= 1.5.0 =
* Settings import now uses Zidan's compact file field with a custom AJAX upload handler (progress, nonce, JSON responses), backed by a new `acfcs_import_settings_ajax` endpoint running the same sanitizer. The classic form submit remains as fallback.

= 1.4.16 =
* Scaffolder: block registration snippet now uses `acf_register_block_type()` with the render template (plain `register_block_type()` rendered ACF blocks empty), and notes that ACF Blocks require ACF PRO (Classic template part + shortcode is the Free-compatible path).

= 1.4.15 =
* Enqueue inventory: asset/findings counts initialize on page load; stylesheet rows disable the strategy select (no defer/async for CSS); changing any row select/input highlights Save Asset Rules as dirty until saved.

= 1.4.14 =
* Generator: proper output for Relationship/Post Object (linked titles loop), Taxonomy (term links), User (author archive link), oEmbed (provider HTML), and Google Map (data-lat/lng + escaped address) fields instead of plain-text fallback.

= 1.4.13 =
* Generator: proper Gallery field output (loop of lazy attachment images) and File field output (download link with escaped URL/title) instead of falling back to plain text.

= 1.4.12 =
* Dev Bar: Pages now resolve to the `page` block template (previously fell through to `single`); singular candidate chain is page-template → page → index for pages, single-{type} → single → index for posts.

= 1.4.11 =
* Dev Bar: singular pages now resolve the correct block template (single-{type} → single → index fallback chain).
* Generator: Flexible partials now correctly use `get_sub_field()` (they are included inside the dispatcher's loop).
* Auditor: warn on variable-path `file_put_contents()` and `readfile()` calls.

= 1.4.10 =
* Auditor: `$_FILES` now included in the unsanitized-superglobal check (raw upload references flagged; `sanitize_file_name()` usage clean).

= 1.4.9 =
* Auditor: warn on POST forms without a nonce field (`wp_nonce_field()` / verification calls) — CSRF risk. GET/search forms and string/comment mentions are ignored.

= 1.4.8 =
* Auditor: warn on dynamic `unlink($var)` paths, deprecated `showposts` query arg, and `sleep()`/`usleep()` in web requests.

= 1.4.7 =
* Auditor: warn on leftover debug output (`var_dump()`, `print_r()`, `dd()`) in theme files.

= 1.4.6 =
* Auditor: flag `esc_html()` used inside HTML attributes (wrong escaper for context — use `esc_attr()`/`esc_url()`); attribute context is tracked across inline HTML in the token scan.

= 1.4.5 =
* Auditor: unescaped-output check now also covers short-echo `<?= $var ?>` tags (fixture-verified alongside `echo`).

= 1.4.4 =
* Dev Bar Template tab also lists the block template parts (header/footer/etc.) used by the resolved block template, in document order.

= 1.4.3 =
* Generator Loop Type now warns in the output when Repeater/Flexible is selected but the group has no matching field (WP_Query mode already wraps a query loop).

= 1.4.2 =
* Auditor: warn on dynamic includes (`include $var`) and include `$_SERVER` in the unsanitized-superglobal check.

= 1.4.1 =
* Auditor: also flag native `header( 'Location: …' )` redirects without a following `exit`/`die` (same next-statement rule as `wp_redirect()`).

= 1.4.0 =
* Persistent Asset Rules: per-row Load/Strategy and Conditional Scope selects in the inventory now transform the copied snippet, and **Save Asset Rules** writes them to `inc/acfcs-asset-rules.php` in the active theme (dequeue + re-enqueue transformed at priority 100; core jQuery never dequeued), auto-loaded by the plugin so choices apply site-wide.

= 1.3.4 =
* Auditor: warn on `extract()` usage (variable-overwrite/injection risk); string/comment mentions ignored.

= 1.3.3 =
* Dev Bar shows the resolved block template (slug + title) on block themes, with a defensive fallback so it can never break the frontend.
* Tables: inner vertical+horizontal scrolling with readable columns — large (640px) for inventory/findings, small (260px) for guard/secondary tables; no page-level horizontal scroll.
* HTML mapper: full-width dark code-editor shell with insert-markup chips, load-sample action, live tag counts, and extended detection (buttons, blockquotes, video, lists as repeater, H1–H4, {text}/{image}/{link}/{repeater} placeholders).

= 1.3.2 =
* Auditor: flag missing `defined( 'ABSPATH' )` direct-access guards in non-template files (`inc/`, `functions.php`).
* Dashboard health cards are now cached for 60 seconds instead of rescanning the theme on every load.
* Added translation template (`languages/acf-craftstudio.pot`, 308 strings) with a `scripts/make-pot.php` generator.

= 1.3.1 =
* Auditor: flag `wp_redirect()` calls not immediately followed by `exit`/`die`/`wp_die` (next-statement check; string/comment mentions ignored).

= 1.3.0 =
* Auditor: detect removed/deprecated functions — `create_function()`, `each()`, and `mysql_*` as critical (PHP 8/7 fatals), `get_page_by_title()` as deprecated warning. String/comment mentions are ignored.

= 1.2.0 =
* Assets inventory: per-row **Copy snippet** button with the full enqueue call (balanced-parenthesis capture), plus detected strategy/footer used from the exact call arguments.

= 1.1.0 =
* Token-based auditor checks for unescaped echo and unsanitized superglobals (statement-accurate, no more line false positives/negatives).
* Balanced-argument WP_Query parsing (no_found_rows / pagination judged on the call's own args only).
* Assets inventory now shows detected loading strategy (defer/async), footer placement, and per-library duplicate badges.
* Admin layout refinement: dark sidebar, top header bar with ACF status + Dev Bar quick toggle, Dashboard health cards, Write-snippet-to-theme, Info & Guide page, 2-column Settings.

= 1.0.0 =
* Initial release: theme/block scaffolding, conditional enqueue + duplicate guard, live weight check, ACF code generator + HTML mapper, flexible partials, code/query auditor with slug validator, frontend dev bar, Zidan Select CDN admin inputs with WP AJAX remote options, Info & Guide page.
