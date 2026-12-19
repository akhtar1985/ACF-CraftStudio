# ACF CraftStudio — Agent Handoff (read first)

Plugin: **ACF CraftStudio** v1.6.3 · Developer: Akhtar Ali <web.aliakhtar@gmail.com>
Purpose: ACF/theme developer toolkit — scaffolding, conditional enqueue, ACF
code/block generation, code/query audit, frontend dev bar.

## Golden rules (never break)
1. Never deregister/replace core `jquery`. Wrap as `jQuery(function($){...})`,
   guard with `data-initialized`.
2. Check `wp_script_is()` + `$wp_scripts/$wp_styles` URLs before enqueueing
   shared libraries (swiper/slick/gsap/bootstrap/aos/jQuery…).
3. `filemtime()` versioning; WP loading strategies `defer`/`async` + footer.
4. Prefer `new WP_Query()` + `wp_reset_postdata()` + `no_found_rows=>true`
   (non-paginated) over `query_posts()` / `posts_per_page=>-1`.
5. Escape by context: `esc_html/esc_attr/esc_url/wp_kses_post`.
   Gate admin/debug tools with `current_user_can('manage_options')` + nonces.
6. Audit first, minimal copy-ready snippets with file paths, verify after every change.

## Local environment (proven 2026-12-13)
- WordPress: `E:\sitepath\app\public` — site http://acf-advance.local (Local by Flywheel, site `acf-advance`)
- WP 7.2 · ACF 6.8.13 (`advanced-custom-fields`) · active theme Twenty Twenty-Five · PHP 8.3.37 (Local)
- PHP binary: `C:\Users\webal\AppData\Roaming\Local\lightning-services\php-8.3.37+4\bin\win64\php.exe`
  CLI bootstrap needs mysqli + Local MySQL's non-default port (see TESTING.md for the exact command;
  DB credentials live only in `wp-config.php` / Local's own config — never copy them into docs or this repo).
  Lint only (no DB needed): `php -l <file>`
- Admin: http://acf-advance.local/wp-admin/ (credentials provided by owner out-of-band; never commit them)

## Where code lives
- Source (edit here): `D:\Projects\gaps\acf-craftstudio\`
- Installed copy: `E:\sitepath\app\public\wp-content\plugins\acf-craftstudio\`
  → after edits, copy changed files over, then lint + activate/test.
- Docs: `docs/HANDOFF.md` (this) · `docs/TASKS.md` · `docs/TESTING.md` · `docs/BUILD-LOG.md`

## Structure
```
acf-craftstudio.php            bootstrap, activation hooks
uninstall.php                  deletes options/user-meta only (never theme files)
includes/class-plugin.php      menus, settings (register_setting+sanitizer), ACF JSON sync, view loader (capability gate)
includes/class-scaffolder.php  starter/child theme + ACF block files (WP_Filesystem, no overwrite unless forced)
includes/class-asset-manager.php theme enqueue scan, dup-library detection, snippet builders, frontend weight scan (cached 10m transient)
includes/class-acf-generator.php field-group templates, flexible partials, HTML→ACF mapping
includes/class-code-auditor.php static scanner + slug validator
includes/class-frontend-bar.php admin-only dev bar (template/assets/query tabs, AJAX state per user)
admin/views/{dashboard,assets-enqueue,acf-generator,code-auditor,settings}.php  each view handles its own nonce POST
admin/assets/{admin.css,admin.js}   public/assets/{dev-bar.css,dev-bar.js}
```

## Build / test loop (use every time)
1. Edit in `D:\Projects\gaps\acf-craftstudio\`.
2. Lint every touched PHP file (`php -l`, binary above).
3. Sync plugin folder to `E:\...\wp-content\plugins\acf-craftstudio\` — easiest: in a **real** PowerShell window opened in this folder (Explorer address bar → `powershell`), run `.\scripts\sync-to-wp.ps1` (`-DryRun` previews). Agent-side copies to E: are often classifier-denied in-session; the sandboxed Run button writes to a shadow copy and does NOT count. **Default workflow is sync-only — do NOT rebuild the release zip after every small change (owner directive 2026-12-14: zip rebuilds are slow/wasteful). Zip + version bump happen only when the owner asks for a release/package, batching accumulated changes into one version. HARD RULE (owner re-issued 2026-12-15, frustrated): never bump the version or build a zip after a feature/fix unless the owner's current message literally asks for a release/package/zip — an "ok"/"done" confirmation is NOT a release request. Ship features sync-only; accumulate many changes per release. Do not end feature turns with "tell me ok and I'll package as X.Y.Z" — that pattern caused repeated wasteful 1.5.x/1.6.x zips of identical code.**
4. Bootstrap WP via CLI snippet in `docs/TESTING.md` to activate + smoke-test classes.
5. Browser: wp-admin → ACF CraftStudio pages; frontend (logged in as admin) → dev bar bottom-left.
6. Update `docs/TASKS.md` + `docs/BUILD-LOG.md` before finishing.

## Known limitations (honest)
- Auditor WP_Query checks now use balanced-parenthesis argument extraction (strings/comments aware); other checks (echo/superglobals) remain line heuristics — verify flagged lines manually.
- Dev bar tracks actually-loaded template parts via the `located_template` filter (relative paths) plus the resolved template.
- Frontend weight scan fetches `home_url('/')` server-side; local files sized from disk, remote/CDN files HEAD-probed with a decompressed-GET fallback (budget 20/scan). Note: WP transport measures gzip transfer size for jsDelivr (no Content-Length on HEAD) — remote sizes are transfer sizes, local sizes are true sizes.
- Flexible generator illustrates the first layout inline; use "Write partials" for per-layout files + dispatcher.
- Syncing source → `E:\...\wp-content\plugins\acf-craftstudio\` from the agent is often classifier-denied; reliable path is the owner's `scripts/sync-to-wp.ps1` from a real PowerShell in the plugin folder (sandboxed Run buttons do NOT write to the real drive). Verify by file timestamps changing + `cmp`, never by report alone.
