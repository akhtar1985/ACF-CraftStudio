# ACF CraftStudio

**A developer toolkit for WordPress + Advanced Custom Fields.**

ACF CraftStudio is a wp-admin power tool that scaffolds theme code, generates
production-ready ACF PHP, audits your theme for common mistakes, and gives you
a live diagnostic bar on the front end — all without leaving WordPress.

![Plugin page](screenshots/dashboard.png)

---

## Features

### 🎨 Theme & Block Scaffolding
- **Starter theme files** — generates `functions.php`, `header.php`, `footer.php`,
  `index.php`, `single.php`, template parts and `style.css` skeletons into the
  active theme (with overwrite protection).
- **ACF block scaffolder** — one click creates a full block: `block.json`,
  `render.php`, editor script and `style.css` under `blocks/<slug>/`, registered
  with `block_categories` and `render_callback` already wired.
- **FSE pattern scaffolder** — generates block-theme patterns
  (`patterns/<slug>.php`) from presets (hero, CTA, cards, testimonial) or custom
  block markup, with WordPress pattern headers and category support.
- **PRO snippet writers** — ready-to-paste snippets for ACF PRO features
  (options pages, flexible content helpers, front-end forms).

### 🧬 ACF PHP Generator
- Converts any field group (UI, JSON or PHP-registered) into clean,
  production-safe PHP: `acf_add_local_field_group()` with proper escaping,
  `get_field()` helpers and repeater/flexible-content loops.
- **Flexible content → HTML mapper** — visually map layouts to HTML templates
  and export the generated markup.
- **JSON sync & drift detection** — exports groups as ACF-compatible JSON to
  `acf-json/`, validates every JSON file (syntax, keys, duplicate fields,
  location rules), and shows DB↔JSON drift status.
- **Import preview** — review a summary (title, key, field count/types,
  location rules, duplicates) before confirming a JSON import.
- **Group health check** — flags groups with no location rules or rules
  pointing at unregistered post types, taxonomies or blocks.

### 🔍 Code Auditor
- **28+ regex rules** scanning theme PHP for real-world bugs: unbounded
  queries, missing `wp_reset_postdata()`, unescaped output, unsanitized input,
  `eval`/`unserialize`/`extract`, dynamic includes/writes, missing nonces,
  `query_posts`, deprecated functions and more.
- **PHP-version-aware rule** — detects PHP 8-only syntax (`match`, `?->`,
  `str_contains`, enums…) and downgrades severity when the server runs older PHP.
- **Inline suppression** — `// acfcs-ignore` / `acfcs-ignore-file` comments,
  phpcs-style, optionally scoped to specific rules.
- **Baseline diffs** — save an audit baseline and see only *new* issues;
  optional weekly auto-baseline via WP-Cron with an issue-count trend on the
  dashboard.
- **CI-ready** — `wp acfcs scan --baseline --fail-on-critical` exits non-zero
  when new criticals appear. Exports findings as JSON, CSV or Checkstyle XML.
- **Slug validator** — checks rewrite slugs against reserved words, invalid
  characters and length.

### 📦 Smart Enqueue Manager
- Scans `wp_enqueue_script`/`wp_enqueue_style` calls across the theme and
  plugins, lists every handle with source file, line number and size.
- Detects duplicate enqueues and generates conditional-loading snippets
  (`is_page`, `is_singular`, post-type guards) plus safe jQuery wrappers.

### 🛠️ Front-End Dev Bar
- Floating diagnostic bar on the front end (admins only) with tabs for:
  matched ACF field groups (with deep links to the editor), current template,
  enqueued assets, main-query info and page weight.
- Configurable position, mobile visibility, query-meta display, and per-user
  open/tab state persistence.

### ⚙️ System & Ops
- **System doctor card** — PHP/WP version floors, filesystem method, writable
  paths, required extensions, ACF presence and cron health in one glance.
- **Dashboard widget** — audit issue count and quick toggles on wp-admin home.
- **Admin bar menu** — quick links to every CraftStudio screen.
- **Site Health integration** — CraftStudio section in Tools → Site Health.
- **WP-CLI suite** — 9 commands for scanning, validation, generation and
  diagnostics (see below).
- **Multisite network defaults** — set network-wide defaults and push them to
  all sites, or auto-seed new sites.
- **Settings portability** — one-click export/import (JSON or ZIP), optional
  reset, and opt-in cleanup of generated files on uninstall.
- **Zidan UI kit** — modern admin controls (switches, selects, buttons) via
  the bundled Zidan library, scoped to CraftStudio screens only.

---

## Requirements

- WordPress 5.9+
- PHP 7.4+ (8.x recommended)
- Advanced Custom Fields (free or PRO) — the plugin detects and adapts
- WP-CLI optional (enables the `wp acfcs` commands)

## Installation

1. Upload the `acf-craftstudio` folder to `/wp-content/plugins/`, or install the
   ZIP via **Plugins → Add New → Upload Plugin**.
2. Activate the plugin.
3. Open **CraftStudio** in the admin sidebar — the dashboard walks you through
   scaffolding, auditing and settings.

## Usage

### Admin screens

| Screen | What it does |
|---|---|
| **Dashboard** | KPI tiles, system checks, block-theme notice, pattern scaffolder |
| **Generator** | Field-group → PHP, JSON export/import, PRO snippets, HTML mapper |
| **Auditor** | Theme scan, findings table, baseline diff, exports |
| **Smart Enqueue** | Asset inventory, duplicate detection, conditional snippets |
| **Settings** | All plugin options, import/export, danger zone |

### WP-CLI

```bash
wp acfcs status                  # plugin + environment overview
wp acfcs scan [--baseline] [--fail-on-critical] [--format=json]
wp acfcs audit-validate          # validate acf-json directory
wp acfcs json-validate           # alias-style JSON validation
wp acfcs groups-report           # field-group health report
wp acfcs doctor                  # system checks from the CLI
wp acfcs enqueue-inventory       # asset inventory as JSON/CSV
wp acfcs gen-block <slug>        # scaffold an ACF block
wp acfcs gen-pattern <slug>      # scaffold an FSE pattern
```

`scan --fail-on-critical` exits `1` when new critical findings appear —
drop it into CI to gate deploys.

## Options

All settings live under **CraftStudio → Settings** (and are network-pushable
on multisite):

| Option | Default | Description |
|---|---|---|
| `enable_dev_bar` | on | Show the front-end diagnostic bar |
| `dev_bar_queries` | on | Include main-query meta in the dev bar |
| `dev_bar_position` | `bottom-left` | Bar corner: bottom-left/right, top-left/right |
| `dev_bar_hide_mobile` | off | Hide the bar on small screens |
| `json_sync` | on | Sync field groups to `acf-json/` |
| `enable_zidan` | on | Load the Zidan UI kit on CraftStudio screens |
| `scan_file_limit` | `500` | Max PHP files scanned per audit (50–2000) |
| `asset_size_budget_kb` | `100` | Front-end weight budget in KB |
| `audit_schedule` | off | Weekly scheduled audit snapshots |
| `audit_baseline_auto` | off | Auto-refresh audit baseline each week |
| `remove_generated_on_uninstall` | off | Delete generated theme files on uninstall |

Settings export/import covers all of the above in one JSON/ZIP file.

## Screenshots

![Dashboard](screenshots/dashboard.png)
![Code auditor](screenshots/code-auditor.png)
![ACF generator](screenshots/acf-generator.png)

## Development

The plugin is plain PHP — no build step. Coding standards follow WordPress
VIP-style escaping (`esc_html`/`esc_attr`/`esc_url` by context), `manage_options`
+ nonces on every endpoint, and all writes go through `WP_Filesystem` with
path-allowlisting.

## License

GPL-2.0-or-later — see [LICENSE](LICENSE).
