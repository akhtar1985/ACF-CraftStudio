# Roadmap V2 — new features from deep review

Created: 2026-12-19. Built on top of ROADMAP.md (R1–R10 all done except R7-full/R8). Status: `[ ]` pending · `[~]` in progress · `[x]` done.
Same rules: lint PHP, run `tests/` suite, sync via `scripts/sync-to-wp.ps1`, verify live, log BUILD-LOG + TASKS.

Deep-review basis: every admin view, all 9 AJAX/admin-post endpoints, auditor's 28 rules, generator JSON pipeline (incl. the group_json local-JSON bug fixed today), dev bar, settings sanitizer.

---

## F1. Auditor: PHP 8-only syntax/function rule `[x]`

**Gap:** nothing warns when theme code requires PHP 8 while the site runs 7.4+ (plugin floor) or 8.x features break on older hosts.

**Files:** `includes/class-code-auditor.php` (new rule in `other`/`security` group via `scan_contents` patterns + `rule_map()`), maybe `info.php` doc line.

**Detect:** `str_contains(`, `str_starts_with(`, `str_ends_with(`, `match (`, `?->`, `enum `, `readonly `, `mixed` type hints — regex/token scan; severity `warning`, message notes required PHP version. Only flag when `PHP_VERSION_ID < 80000`? No — flag always as `notice` on PHP8 hosts, `warning` below 8.0 (version-aware severity = smarter).

**Acceptance:** fixture file with `str_contains` produces a finding; clean file doesn't; severity flips with PHP version.

---

## F2. Auditor: `acfcs-ignore` suppression comments `[x]`

**Gap:** known/accepted findings can't be silenced — baseline helps globally but per-line exceptions are standard practice (phpcs/psalm style).

**Files:** `includes/class-code-auditor.php` — in `scan_contents`/`add()`: skip issues whose line or preceding comment line contains `acfcs-ignore` (optionally `acfcs-ignore <rule-id>` to scope). Support `// acfcs-ignore` and `/* acfcs-ignore */` and file-level `// acfcs-ignore-file` at top.

**Acceptance:** `// acfcs-ignore unbounded-query` above an offense suppresses only that rule; `acfcs-ignore-file` suppresses all in file; documented in auditor view hint + Info & Guide.

---

## F3. acf-json validator `[x]`

**Gap:** drift card compares DB↔file but never validates the JSON files themselves (broken JSON, missing keys, duplicate field keys/names, orphans).

**Files:** `includes/class-acf-generator.php` (`validate_json_dir()`), `admin/views/acf-generator.php` (extend Sync Status card or new "JSON Health" card), WP-CLI later.

**Checks per file:** valid JSON decode · has `key`,`title`,`fields` array · `location` present · field `key`/`name` uniqueness within file · `key` matches filename · file decodes to group-shaped object (not an array of groups). Orphan files already listed.

**Acceptance:** tampered/broken fixture file shows specific error; clean files show "OK".

---

## F4. Orphaned / invisible field groups report `[x]`

**Gap:** groups with empty `location` rules or rules pointing at unregistered post types/taxonomies never render — silent dead weight.

**Files:** `includes/class-acf-generator.php` (`group_health()` returning per-group issues), `admin/views/acf-generator.php` (badge in Sync Status card or new card).

**Checks:** empty `location` → "never displays" · location `param` values vs `get_post_types()`/`get_taxonomies()` · `post_template`/`page_template` values vs existing template files (best-effort) · `block` param vs registered block types.

**Acceptance:** test group with `location:[]` flagged; normal group clean.

---

## F5. System doctor card `[x]`

**Gap:** prerequisites (writable theme dir, acf-json writable, PHP extensions, WP_Filesystem, cron) are discovered only when something fails.

**Files:** `includes/class-plugin.php` (`system_checks()` returning label/status/detail rows), `admin/views/dashboard.php` or `settings.php` (card rendering pass/warn/fail), `class-wpcli.php` (`acfcs doctor` command — cheap once method exists).

**Checks:** PHP ≥7.4 · WP ≥5.9 · `WP_Filesystem()` works · theme dir writable · acf-json dir writable/creatable · `mbstring`/`json`/`zip` extensions · ACF active (info not fail) · `acfcs_weekly_audit` scheduled if enabled · debug.log writable? (skip — too noisy).

**Acceptance:** card shows all green on healthy site; simulate unwritable → warn row.

---

## F6. Admin bar menu `[x]`

**Gap:** admins must navigate wp-admin menu; a frontend shortcut is standard for dev tools.

**Files:** `includes/class-plugin.php` or `class-frontend-bar.php` (`admin_bar_menu` hook, `manage_options` only, `is_admin_bar_showing()`).

**Items:** CraftStudio → Dashboard, Smart Enqueue, Auditor, Generator, Settings + "Toggle dev bar" link (only when dev bar enabled).

**Acceptance:** admin bar shows menu on frontend for admins; absent for subscribers; dev bar unaffected.

---

## F7. WP-CLI: doctor + json-validate + groups-report `[x]`

**Gap:** R1 commands cover scans/generation; new F1–F5 logic deserves CLI access for CI.

**Files:** `includes/class-wpcli.php` — `acfcs doctor` (F5 checks as table/JSON), `acfcs json-validate` (F3), `acfcs groups-report` (F4). `--format=json` on all (uses `wants_json()`).

**Acceptance:** all three run live; `--format=json` parses.

---

## F8. Group JSON import preview `[x]`

**Gap:** import is blind — user uploads JSON and finds out after it hits ACF's importer.

**Files:** `admin/views/acf-generator.php` + `class-acf-generator.php` (`summarize_group_json($data)` → title/key/field count/types/location count).

**Flow:** on `import_group_json` POST with file, BEFORE calling importer show a preview card ("About to import X: N fields, types: text×3, image×1 — location: post_type=page") with Confirm/Cancel; confirm re-posts with `acfcs_confirm_import=1`.

**Acceptance:** preview renders without importing; confirm imports; cancel does nothing.

---

## Order

F1 → F2 (auditor pair, self-contained) → F3 → F4 (generator pair) → F5 → F6 → F7 (needs F3–F5) → F8.
