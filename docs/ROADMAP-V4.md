# Roadmap V4 — deferred items: FSE + multisite

Created: 2026-12-19. Built on ROADMAP.md / V2 / V3 (all complete).
Status: `[ ]` pending · `[~]` in progress · `[x]` done.
Same rules: lint PHP, run `tests/`, sync via `scripts/sync-to-wp.ps1`, verify live, log BUILD-LOG + TASKS.

Owner decision 2026-12-19: build both, R7-full first.

---

## H1. R7-full: Block pattern scaffolder (FSE) `[x]`

**Gap:** block themes get only a dashboard warning; there's no way to scaffold patterns/parts that FSE themes actually use.

**Scope (v1):**
- `ACFCS_Scaffolder::scaffold_pattern($args)` — writes `patterns/<slug>.php` into the active theme with a proper pattern header (`Title`, `Slug`, `Categories`, `Block Types`, `Description`) + inner block markup. WP auto-registers `/patterns/*.php` files (WP 6.0+).
- Preset pattern bodies: `hero` (heading+paragraph+buttons), `cta` (callout + button), `cards-3` (3-column card group), `testimonial` (quote+cite), `custom` (raw inner blocks textarea).
- Category whitelist: `banner`, `cta`, `gallery`, `media`, `posts`, `query`, `text`, `buttons` (core slugs) + `acf-craftstudio` custom.
- UI: "Block Pattern Scaffolder" card on Dashboard next to the block scaffolder — visible always, hint notes block themes auto-register; on classic themes the file still lands in `patterns/` (registerable via snippet).
- WP-CLI: `acfcs gen-pattern <slug> --preset=hero --title="..." [--write]`.
- Existing-file overwrite guard via `put_file($force)`.

**Files:** `includes/class-scaffolder.php` (scaffold_pattern + pattern templates), `includes/class-plugin.php` (dashboard action `acfcs_action=scaffold_pattern`), `admin/views/dashboard.php` (card), `includes/class-wpcli.php` (gen-pattern), `docs/INFO`/readme mention.

**Acceptance:** scaffold `hero` pattern → file exists with valid header → `wp eval` confirms pattern registered (WP_Block_Patterns_Registry or `_register_theme_block_patterns` picks it up); slug validation reuses normalize_slug; overwrite guard works.

---

## H2. R8: Multisite network defaults `[x]`

**Gap:** settings are per-site; agencies on multisite reconfigure every site by hand.

**Scope (v1):**
- Only when `is_multisite()`: register a "CraftStudio Defaults" submenu under Settings → Network Admin (`network_admin_menu`), capability `manage_network_options`.
- Network page (`admin/views/network-settings.php`): editable defaults form (same fields as site settings, sanitized by the same `sanitize_settings`), stored in network option `acfcs_network_defaults` via `register_setting` on a network settings group (or manual update in admin-post handler).
- "Push to sites" action: loops `get_sites()` (limit 100, `fields=>ids`), updates each site's `ACFCS_OPTION` through `sanitize_settings()` merged over that site's existing values? Decision: **push replaces** the whitelisted network-managed keys only (dev-bar/zidan/json_sync/limits — NOT per-site choices?). Simpler v1: push applies the full sanitized network defaults to every site (documented as overwrite). Per-site opt-out too complex for v1 — document.
- New-site hook: `wp_initialize_site` action → seed new sites with network defaults if option absent.
- Nonce + `manage_network_options` on all handlers. Site settings page shows a notice "managed by network defaults" when multisite network defaults exist? v1: skip notice, document in network page.

**Files:** `includes/class-plugin.php` (hooks + handlers), `admin/views/network-settings.php` (new), `admin/assets/admin.css` if needed, `docs/` update.

**Acceptance:** on multisite: network menu appears for super admin only; save defaults → network option set; push → sample sites' options updated through sanitizer; new site seeded. On single site: zero behavior change (all hooks gated by is_multisite()).

---

## Order

H1 → H2.
