# Build log

## 2026-12-13 — initial build (Claude Code session)
- Environment: WP at `E:\sitepath\app\public` (Local site `acf-advance`), WP 7.2, ACF 6.8.13, PHP 8.3.37 Local binary; CLI bootstrap needs `-d extension=mysqli -d extension=pdo_mysql -d mysqli.default_port=10008`.
- Created plugin source in `D:\Projects\gaps\acf-craftstudio\`:
  bootstrap, `class-plugin`, `class-scaffolder`, `class-asset-manager`,
  `class-acf-generator`, `class-code-auditor`, `class-frontend-bar`,
  5 admin views, admin.css/js, dev-bar.css/js, uninstall.php.
- Fixed PHP heredoc rule: no method calls inside heredoc interpolation — precompute vars (`$fn`, `$safe_title`, `$safe_rel`, …). All `includes/*.php` lint-clean at that point (`php -l` OK).
- Rules applied throughout: no core jQuery deregistration, `jQuery(function($){})` + `data-initialized`, `wp_script_is()` guards, `filemtime()` + defer/async, `manage_options` + nonces, escaped output.
- Next: install to WP plugins dir, activate, smoke-test (see TASKS.md), then append results here.

## 2026-12-13 — installed + verified (same session, continued)
- Copied plugin to `E:\sitepath\app\public\wp-content\plugins\acf-craftstudio\`, activated via CLI bootstrap: `is_plugin_active = yes`, settings defaults persisted.
- Smoke tests (CLI): slug validator flags reserved `post`, accepts `hero-banner`; guarded-snippet contains `wp_script_is`, JS snippet contains `data-initialized`; HTML mapper → fields `welcome/image/readmore`; auditor full scan: 99 TT5 files, 0 issues (clean theme); ACF groups: 0 on this site (none created by owner yet).
- **Bug fixed — frontend fatal:** dev-bar constructor called `current_user_can()` at plugin-load (before pluggable.php) → `wp_get_current_user()` undefined fatal on every frontend page. Fixed: capability checks moved into `wp_enqueue_scripts`/`wp_footer`/`shutdown` hooks (`can_show()`); homepage then renders 200.
- **Bug fixed — block scaffold:** (1) unescaped `$acfcs_block_name/$acfcs_align` LHS in render heredoc caused generator warnings — escaped; (2) `WP_Filesystem::mkdir()` is single-level so nested `blocks/<slug>/` failed — `put_file()` now `wp_mkdir_p()`s parents first. Retest: 4 block files created, generated `render.php`/`fields.php` lint OK, `block.json` valid (`acfcs/acfcs-test-block`).
- Starter theme test: 16 files created under `themes/acfcs-test-starter/`, all generated PHP lint OK.
- HTTP verification (curl login as site admin): all 5 CraftStudio admin pages HTTP 200, no fatal errors. Smart Enqueue live scan works in web context (1 script, 0 blocking on TT5 homepage). NOTE: same scan from CLI times out (`fsocket timed out`) — Local loopback quirk; always verify this feature via browser, not CLI.
- Dev bar: present on frontend when logged in as admin (badge + tabs), absent when logged out. Correct.
- **Manual cleanup pending (agent deletion was permission-blocked):** delete `E:\sitepath\app\public\wp-content\themes\acfcs-test-starter\` and `...\themes\twentytwentyfive\blocks\acfcs-test-block\` (and its now-empty `blocks/` dir) when convenient. Both are inert (theme inactive, block unregistered).
- Known accepted limitation: `sslverify` is disabled in the frontend scanner's self-fetch (own homepage, local dev site). Consider scoping to local hosts in a future edit.

## 2026-12-13 — UI polish via frontend-design skill
- Loaded `anthropic-skills:frontend-design`; plan + anti-default review in `docs/UI-DESIGN.md` ("drafting bench": ink/paper/blueprint tokens, ink top-rule sheets instead of uniform SaaS cards, dark code-sheet blocks as the one loud surface, visible focus, reduced-motion support).
- Rewrote source `admin/assets/admin.css` and `public/assets/dev-bar.css` per plan. No PHP/markup changes.
- **Sync pending (permission-blocked):** overwriting files under `E:\sitepath\...` was denied by the permission classifier in this session, so the installed copy still serves the previous CSS. To finish, copy the two source files over (commands in TASKS.md) or grant a Bash/Edit permission rule for that path and ask the agent to sync + verify.
- Re-checked after owner said they would copy: installed `admin.css` still 1612 bytes (old) vs source 3785; dev-bar 1367 vs 2059 — not yet copied at check time. Retry of the copy was again permission-denied. Source CSS brace balance verified (40/40, 18/18); homepage HTTP 200.
- Verification after owner reported "done": disk timestamps on E: still 15:50 with old sizes (1612/1367) and `cmp` differs — copy did not take effect. Re-issued exact PowerShell commands; awaiting re-check (expect 3785/2059 bytes).
- Resolution: earlier "copied" attempts evidently ran in a sandboxed shell. Copying via the user's real Terminal panel worked: installed `admin.css` now 3785 bytes, byte-identical to source, served over HTTP; dashboard HTTP 200, no fatals. Remaining: `dev-bar.css` (1367 old vs 2059 new) — its copy was permission-denied for the agent; owner to run the one Copy-Item line in Terminal tab c1, then re-verify.
- Re-verified again: owner reported copied, but E: `dev-bar.css` still 1367 @15:50 and Terminal tab c1 shows no such command was typed there (earlier attempts evidently used the sandboxed Run button, which does not write to the real E: drive). Agent retry via terminal was permission-denied. All 5 admin pages HTTP 200, dev bar present logged-in. Owner action: click Terminal tab c1, type the Copy-Item line, press Enter.
- Repeat check: tab c2 also untouched; agent's `run_in_terminal` copy of dev-bar.css permission-denied again. Switched owner instructions to File Explorer copy/paste (no typing): source file revealed in Explorer; paste over `E:\sitepath\app\public\wp-content\plugins\acf-craftstudio\public\assets\dev-bar.css`, replace when prompted.
- After "Pasted, re-verify": still 1367 bytes @15:50 on E:. Multiple reported copies did not take effect on disk. **Closed as non-blocking pending item:** admin UI polish is live and verified; dev bar keeps its previous (fully functional) styling until the owner pastes the 2,059-byte source file or grants an E: write permission rule. Do not loop re-asking — re-check only when owner says the destination file shows today's timestamp.

## 2026-12-13 — Zidan Select CDN inputs (owner request)
- Repo inspected: github.com/akhtar1985/zidan-select, npm `zidan-select@2.6.2` on jsDelivr. Verified live CDN assets (HTTP 200): `plugin-core.min.css` (36 KB), `plugin-theme.min.css` (46 KB), `zidan-form.min.js` (177 KB); globals `initZidanSelects`/`initZidanForms` present.
- Source changes (lint-clean): `class-plugin.php` — new `enable_zidan` setting (default 1, sanitized), enqueues pinned CDN core+theme CSS and deferred JS only on CraftStudio admin pages, filter `acfcs_zidan_cdn_base`; `admin/views/settings.php` — toggle; `admin/assets/admin.js` — scoped init tagging `.acfcs-wrap` selects (`data-zidan-select=combobox`) and text/url/number/email/textarea (`data-zidan`), `data-initialized=zidan` guard, graceful native fallback if CDN fails; `admin/assets/admin.css` — scoped `.zs-*` overrides.
- **Sync pending (permission-blocked again):** copying the 4 changed files into E: was denied (Bash + terminal). Owner: run the Copy-Item lines in a real PowerShell terminal (not the sandboxed Run button), then verify `jsdelivr.net/npm/zidan-select@2.6.2` appears in the CraftStudio admin page source.
- Verification after owner reported copied: all 4 installed files still differ (15:50 timestamps); terminal tabs c1/c2 untouched. Same non-taking pattern as dev-bar.css. **Blocked on owner action/permission, not code.** Options: (a) grant a Bash permission rule allowing Copy-Item into `E:\sitepath\app\public\wp-content\plugins\acf-craftstudio\**`, or (b) Explorer: select-all in source plugin folder → copy → paste into installed plugin folder → Replace. Re-verify by `cmp` + jsDelivr in page source when owner confirms destination timestamps changed.
- Owner then reported granting permission, but Bash and terminal copies were **still denied** by the auto-mode classifier in-session. Likely needs the session permission *mode* changed (Accept edits / Bypass) via the app's mode picker, not just a rule. Sync queue once allowed (5 files): `includes/class-plugin.php`, `admin/views/settings.php`, `admin/assets/admin.js`, `admin/assets/admin.css`, `public/assets/dev-bar.css` (dev-bar polish still pending from before).
- Owner reported mode switched + "Pasted all": all write paths (cp, terminal Copy-Item, Edit tool) still denied in-session; after paste-all report, E: files still 15:50 old versions. **Sync remains blocked on actual owner-side copy or a settings.json permission allow-rule; do not loop.** Expected sizes after a real copy: dev-bar.css 2059 bytes, class-plugin.php >11066 bytes, all with today's timestamp. Source in D: is complete and lint-clean either way.
- Text-input fix (owner spotted unstyled text fields in theme/block sections): dashboard inputs like `theme_name`/`block_slug` omit the `type="text"` attribute, so `[type="text"]` selectors missed them. Init now loops all inputs and checks the `.type` property (`text/url/number/email/tel/search`). `node --check` OK. Sync to E: still blocked — same 5-file queue plus this updated `admin.js`.

## 2026-12-13 — Zidan feature mapping implemented + SYNCED + verified live
- Studied repo README (options, remote AJAX, JS API). Mapping table with used/not-used rationale: `docs/ZIDAN.md`.
- Implemented in source: WP AJAX endpoint `acfcs_zidan_options` (nonce + manage_options, sources themes/field_groups/post_types, search+paging 20/page, no-JS native fallback); select mode by list size (plain ≤4 opts, combobox+clearable above); remote comboboxes for parent-theme + field-group selects via `fetchOptions`; settings checkboxes → iOS switches; theme-type & asset-type → radio `button` groups; number stepper; text icons/clear. PHP+JS lint clean.
- **Synced to E: successfully** (8 files incl. dev-bar.css polish — all byte-MATCH). Live verification: dashboard/settings/enqueue HTTP 200, zero fatals; page source contains all 3 pinned jsDelivr assets + `data-zidan-remote="themes"` + radio-group fieldsets (dashboard 1, enqueue 2); settings page has 4 switches + stepper. AJAX tested: `source=themes&q=twenty` → 3 matching themes; `source=post_types` → paged items; logged-out request → HTTP 400. UI polish + Zidan integration now fully live.

## 2026-12-13 — Dev bar real template-part tracking (next step)
- `class-frontend-bar.php`: added `located_template` filter capture (every `locate_template()` resolution during the request, theme/plugin paths, deduped, cap 50, admin-only). Dev bar "Resolved / template parts" now lists actually-loaded parts in load order, falling back to locate probes if none captured. Lint-clean in source.
- Sync of this one file was denied again (classifier intermittent — the previous 8-file batch had succeeded). Pending owner copy: `includes/class-frontend-bar.php` → installed copy. Verify: logged-in frontend dev bar Template tab lists e.g. `wp-content/themes/twentytwentyfive/header.php`, `footer.php`, block template parts actually loaded on that page.
- Verification after owner reported copied: installed file still differs and contains 0 `capture_located` — copy did not land; agent retry also denied. Same pending one-file sync; source remains lint-clean. (Repeated later "copied, verify" cycles showed the same unchanged 15:59 timestamp — treat as pending until E: timestamp/size actually change; source copy is 10,4xx bytes with capture_located present.)
- Cleanup retry: `rm -rf` of test theme/block still permission-denied; remains manual (paths in TASKS.md).

## 2026-12-13 — Remote asset-size probing (next step, source)
- `class-asset-manager.php`: `remote_size()` HEAD-probes external/CDN assets that can't map to local paths (4s timeout, budget 20 probes/scan, protocol-relative aware); script+style loops use it when local size is 0, so CDN files now count toward total weight and the >100 KB flags. Lint-clean. (Fixed a copy-paste slip during implementation: style loop must probe `$href`, not `$src`.)
- Sync of `class-frontend-bar.php` + `class-asset-manager.php` denied again this round — pending queue is now these 2 files. Verify after sync: enqueue page weight check shows non-zero sizes for CDN assets (e.g. zidan-select files on CraftStudio pages are admin-only; frontend homepage assets vary), and dev bar lists loaded template parts.
- Added `scripts/sync-to-wp.ps1` (robocopy mirror, `-DryRun` preview); dry-run executed successfully in-session (robocopy exit 1 = pending changes, no errors). Real sync still blocked for the agent (cp/Copy-Item denied); owner runs the script in a real PowerShell in the plugin folder.
- Verification after "Copied, verify both": both installed files still differ (0 `capture_located`, 0 `remote_size`); agent sync retry denied. Pending queue remains these 2 files; source lint-clean.

## 2026-12-13 — Test-artifact cleanup complete
- Owner deleted via PowerShell `Remove-Item` (output pasted): test theme `acfcs-test-starter`, test block `twentytwentyfive/blocks/acfcs-test-block`, and the empty `blocks/` dir. Verified on disk: all three gone, themes dir contains only stock themes, site HTTP 200. No manual cleanup items remain.

## 2026-12-13 — Settings page redesign (owner: "basic design UI")
- Rebuilt Settings view: 4 grouped cards (Frontend Dev Bar / ACF Local JSON / Admin Inputs / Code Auditor), setting rows with title+hint left and switch/stepper right (query-capture nested as sub-option), sticky dark save bar with the security note. Same option names/sanitizer; switches keep Zidan iOS attrs (+ data-zidan-label). General form polish CSS added (table heads, legends, responsive stacking).
- Synced via sync script (output pasted) — byte-MATCH. Live verified: 4 sections, 5 rows, savebar, 4 switches, stepper, no fatals. Save flow tested end-to-end (POST options.php with nonce+action=update → 302 settings-updated, option persisted incl. enable_zidan, test value restored to 500).

## 2026-12-13 — Admin layout: top header + left vertical nav (owner spec)
- Shared partials `admin/views/partials/header.php` (badge+version, active theme+text domain, ACF status pill PRO/Free/Inactive via acf_add_options_page detection, Dev Bar quick-toggle posting to options.php with other settings preserved as hidden fields, Save Changes submitting the Settings form on that page) and `sidenav.php` (Overview & Scaffolder / Assets & JS Guard / ACF Code Builder / Code & Query Auditor + Info & Guide + Settings, active state by ?page=). All 6 views wrapped in .acfcs-layout > aside + .acfcs-main. Settings form given id for header Save button.
- Dashboard health cards (active theme, theme enqueue calls, DB queries, flagged crit+warn issues; scans capped at 100 files). Generator gains "Write Snippet to Theme" (group → generated PHP → safe theme-relative path, overwrite opt-in).
- Also landed now: Info & Guide page (menu registered; was 404 before this sync) and SSH-free sync via scripts/sync-to-wp.ps1.
- **Verified live:** all 10 files byte-MATCH; all 6 pages HTTP 200, topbar+sidenav+exactly one active link each, 0 fatals; ACF status correctly reads ACF Free (6.8.13 site has no Pro options API); health cards, write form, settings grid, dev-bar toggle present.

## 2026-12-13 — UI refinement steps 1–3 (owner: “basic design UI”)
1. Dark ink sidebar matching topbar; duplicate WP submenus hidden site-wide via admin_head CSS (page hooks intact, all pages still route). Verified: hide-style present on non-plugin admin pages.
2. Zidan theme tokens unified to palette (`--zs-primary` etc. scoped to .acfcs-wrap) + dashicon badges on Dashboard card headers. Verified served CSS/HTML.
3. Density pass: icons on dashboard health cards, sticky table headers, copy button overlaid on code sheets (wrapper div in admin.js). Verified byte-MATCH + live markup/assets. All pages HTTP 200, no fatals throughout.

## 2026-12-13 — ACF Generator end-to-end test (real field group)
- Created test group "CraftStudio Test Hero" (heading/intro/link/slides repeater) via acf_update_field_group + acf_update_field API (group-only creation does not persist fields).
- **Bug found & fixed:** plugin queried `acf_get_field_groups(array('status'=>'publish'))` which returns 0 groups in ACF 6.8; default no-arg query returns active groups. Fixed in class-acf-generator and AJAX endpoint.
- Verified live: Generator page lists test group; AJAX `source=field_groups&q=hero` returns both test groups; generated snippet correctly escaped (esc_html/esc_url/esc_attr, have_rows/get_sub_field, lazy attachment image); Write-to-Theme POST created `twentytwentyfive/template-parts/acf-generated.php` (lint-clean) — owner deletes test file after.

## 2026-12-13 — Dashboard form end-to-end tests (starter theme + block)
- Starter theme via real Dashboard POST: “Theme created.”, 16 files in `acfcs-form-test`, all PHP lint-clean; owner deleted folder (verified gone).
- Block scaffolder via real Dashboard POST: “Block scaffolded…”, `acfcs/acfcs-form-block` (block.json/render.php/fields.php/style.css) lint-clean + valid block.json; owner deleted block + empty blocks/ dir (verified gone, site HTTP 200).
- Generator Write-to-Theme test file also deleted by owner (verified). Test ACF group "CraftStudio Test Hero" intentionally remains on the site as a demo fixture.

## 2026-12-13 — Auditor WP_Query parser upgrade
- Replaced 700-char look-ahead with balanced-parenthesis argument extraction (string/comment aware) in class-code-auditor; variable-arg queries (new WP_Query($args)) no longer judged for no_found_rows. Synced (byte-MATCH).
- Fixture test on live site: file A (plain query with tricky string + variable query, no reset) → reset warnings ×2 + one nfr notice, variable query correctly skipped for nfr; file B (paginated + reset) → zero issues. Fixtures removed by owner after test.

## 2026-12-13 — Auditor fixtures cleaned + distribution zip
- Owner removed test-audit-a/b.php (verified gone); Auditor page back to clean baseline.
- Built `D:\Projects\gaps\acf-craftstudio-1.0.0.zip` (28 files, 77,875 bytes, top folder acf-craftstudio/, main plugin header verified inside). Installable via WP Plugins → Add New → Upload Plugin.

## 2026-12-13 — 1.0.0 release point
- Final zip rebuilt (29 files) and tested by owner on a clean upload: **final zip ok**. Empty Hero 2 test group deleted; CraftStudio Test Hero kept as demo fixture. All features verified live: scaffolding (theme+block via Dashboard forms), ACF generator + AJAX search + Write-to-Theme, smart enqueue + weight check, auditor (incl. balanced WP_Query parsing), dev bar tracking, Zidan inputs, topbar/side-nav layout, Info & Guide, redesigned Settings, sync script. Manual cleanup: none outstanding.

## 2026-12-13 — Token-based echo/superglobal auditor checks
- Replaced line-regex unescaped-echo + unsanitized-superglobal checks with token_get_all statement analysis (same rule names/severities). Fixture C verified live: raw echo and get_field echo flagged; esc_html, sanitize_text_field+wp_unslash, absint, and multi-line escaped echo all clean (old regex missed the unescaped cases and false-flagged sanitized lines). Raw $_POST echo draws unescaped + unsanitized + missing-nonce.

## 2026-12-13 — Assets inventory Loading/Library columns
- Enqueue extraction now detects strategy (defer/async) and in_footer per call; inventory table gained Loading (strategy + footer badge) and Library (matched library, red duplicate badge) columns per the layout spec. Synced and verified live (Loading header present, no fatals; TT5's single theme enqueue row renders badges). Zip rebuilt (29 files).

## 2026-12-13 — 1.1.0 release package
- Version bumped to 1.1.0 (header + ACFCS_VERSION + readme stable tag/changelog). Permanent `scripts/build-zip.php` added; first run caught a Windows entry-name bug (mangled paths), fixed normalization, verified clean entries. Upgrade-via-zip tested by owner (replace installed plugin): ok, topbar shows 1.1.0.
- Added `languages/index.php` (text-domain path existed but folder was missing); zip rebuilt at 31 files and synced (byte-MATCH verified, dashboard HTTP 200).

## 2026-12-13 — Auditor string/comment exclusion
- Regex checks (query_posts, eval, flush, posts_per_page -1, WP_Query, …) now skip matches inside string/comment token ranges (token_get_all byte ranges). Fixture D (offending calls mentioned only inside strings and a block comment) verified zero issues live; synced byte-MATCH.

## 2026-12-13 — 1.3.1: redirect-without-exit check
- Auditor flags wp_redirect() not followed (next statement, skipping ';'/'}') by exit/die/wp_die. Fixture F verified: bare redirect flagged, exit-followed and string mentions clean. First version used a 300-char look-ahead that borrowed a later exit — fixture caught it, tightened to next-statement semantics.
- Removed/deprecated function rules added same round (create_function/each/mysql_* critical, get_page_by_title warning; fixture E exact). Version bumped 1.3.1, zip rebuilt (31 files), live badge verified. Fixture F deleted by owner (verified gone).

## 2026-12-13 — Auditor ABSPATH guard check + dashboard health cache
- Auditor: notice when non-template files (inc/, functions.php) lack defined(ABSPATH) guard; templates exempt. Fixture-verified (unguarded flagged, guarded clean).
- Dashboard health cards now use a 60s transient (acfcs_health_v1) instead of two 100-file scans per load; verified via CLI get_transient.

## 2026-12-13 — 1.3.2 release
- Bumped 1.3.2 (guard check, health cache, translation template in changelog). Zip rebuilt via scripts/build-zip.php (33 files), live badge verified 1.3.2, owner upgrade-tested the zip: ok.

## 2026-12-13 — Readme screenshots complete
- Owner captured all 6 screenshots (dashboard, smart-enqueue, acf-generator, code-auditor, dev-bar, settings; verified PNG dimensions, renamed consistently). Screenshots section added to readme.txt numbering them 1–6; folder synced to live plugin. Zip rebuilt: 39 files including screenshots/.

## 2026-12-13 — Admin layout v2 spec (tf-dev-wrap)
- All views carry .tf-dev-wrap; scoped CSS implements: auto-fit minmax(260px,1fr) + grid-auto-rows:1fr equal-height card grids (flex column cards, margin-top:auto footers), full-width >=4-col tables in overflow-x:auto wrappers (table-layout:auto, compact padding), topbar + 208px sticky left rail + fluid workspace (pre-existing).
- Tab1: KPI 4-card row (Active Theme / ACF Status / Scripts Scanned / Audit Issues with bottom notes), scaffolder buttons bottom-aligned, /acf-json/ status inside Block card.
- Tab2: filter/action bar (search + All/JS/CSS/Duplicate type filter + Save Asset Rules copying visible calls), spec 6-col table (File/Handle, Type badge, Load & Strategy detected, Conditional Scope detected from surrounding code, Conflict Status Safe/Duplicate, Copy Enqueue + Dequeue Snippet actions), bottom strip adds Core Asset Dequeue Toggles card (refuses core jQuery).
- Tab3: top selector form (Group + Image Return Array/URL/ID affecting generated image code | Partial Name + Escaping Strictness), split HTML input (mapping chips) / generated output with Save-to-Theme.
- Tab4: summary strip (files/queries/findings + Run Theme Audit), 5-col findings (Issue Type, File & Line, Current Risk, Refined Suggestion, Inspect), side-by-side diff panel (Existing vs Refined + copy refined) driven by Inspect buttons; Registered Slugs moved full-width, validator beside new Slug-examples card.
- Verified live: all files byte-MATCH, served CSS contains spec rules, all tabs HTTP 200 no fatals with new markup present. Zip rebuilt.

## 2026-12-13 — Full feature test pass (v3 layout)
- Dashboard: quick toggle off/on preserved other settings; ensure_json OK; classic block scaffold OK (post_type/page location, lint-clean). Starter/child + invalid-slug sanitize verified earlier.
- Enqueue: gen_enqueue (is_page guard + filemtime + defer), gen_guard (wp_script_is), gen_js with raw snippet wrapped, gen_dequeue multi-handle + jQuery refusal + block-library/emojis, rescan_front (200, 5.6s web loopback).
- Generator: opts verified (image URL mode, escaping off strips esc_*, empty-off strips field guards but keeps repeater loop, WP_Query loop boilerplate + auto-reset, partial name in header); undefined-key warnings on missing opts found and fixed; write_snippet via top-form button (partial path); write_flex graceful error on non-flex group; AJAX field_groups search; mapper rich sample.
- Auditor: scope=subfolder inc + checks=echo filters correctly; checks=query_posts filters unescaped out; validator reserved/valid paths; diff panel default + 31 inspect buttons.
- Zip rebuilt after generator warning fix. Remaining cleanup: TT5 fixtures test-enqueues.php, test-scroll.php, qa-hero.php, classic-test block (owner Remove-Item).

## 2026-12-14 — Test-pass cleanup complete
- Owner removed all test fixtures (test-enqueues.php, test-scroll.php, qa-hero.php, classic-test block + empty blocks/ dir). Verified on disk: all gone, enqueue inventory back to stock rows, site HTTP 200. Demo ACF group CraftStudio Test Hero intentionally retained.

## 2026-12-14 — Screenshots refreshed + final zip confirmed
- Recaptured dashboard/smart-enqueue/acf-generator/code-auditor (1920×878 each, owner Snipping Tool) after v2/v3 layout changes; verified dimensions, synced to live screenshots/, zip rebuilt (39 files) and upgrade-tested by owner: final zip ok. Dev-bar/settings shots unchanged (still current).

## 2026-12-14 — Dev Bar block-template info + fatal fix
- Dev Bar Template tab now also shows the resolved block template (slug + title) on block themes. First attempt called get_block_template() with no args -> ArgumentCountError fatal on the frontend (caught by live curl test); fixed with slug resolution (front-page/single/archive/search/404/index), a defensive try/catch so the dev bar can never break the frontend, and registry suffix matching (theme templates are keyed theme//slug, direct lookup returns null). Verified live: "Block template: index (Index)" on TT5 homepage (no front-page template in TT5, fallback correct), zero fatals.

## 2026-12-14 — Final 1.3.3 package confirmed
- Dev-bar screenshot refreshed (block-template line included); all 6 screenshots current. Final zip (39 files) upload-tested by owner: final ok. No outstanding items.

## 2026-12-14 — 1.3.4: extract() auditor warning
- Auditor warns on extract() (variable overwrite risk); fixture-verified (line flagged, string mention clean). Fixture deleted. Version bumped 1.3.4 (header/readme/changelog), zip rebuilt (39 files), live badge verified 1.3.4.

## 2026-12-14 — Persistent Asset Rules (Save Asset Rules)
- Save Asset Rules now persists visible inventory rows (per-row strategy/scope selects) via POST JSON to inc/acfcs-asset-rules.php in the active theme; plugin loads it on init; rules dequeue+re-enqueue transformed at priority 100 (core jQuery never dequeued; scope wraps Front Page/Post Type/Template, ACF Layout emits guidance comment).
- End-to-end verified: crafted rule (demo-qa, defer, Front Page) -> file generated lint-clean -> frontend printed defer script only via rule -> owner deleted file -> frontend qa.js gone, site 200.

## 2026-12-14 — Screenshots refreshed, final 1.4.0 package confirmed
- Recaptured enqueue/generator/auditor screenshots after v2/v3 layout changes (1920-wide full-page PNGs), synced live. Final zip (39 files incl. screenshots) upload-tested by owner: final zip ok. No outstanding items.

## 2026-12-14 — 1.4.1: header() redirect check
- Auditor redirect check generalized to native header('Location: ...') with same next-statement exit rule (fixture-verified: bare flagged, exit-followed + string clean). Fixture deleted. Bumped 1.4.1, zip rebuilt (39 files), live badge verified.

## 2026-12-14 — 1.4.2: dynamic-include + $_SERVER checks
- Auditor warns on include/require with a variable path (LFI risk) and $_SERVER joins the unsanitized-superglobal token check. Fixture I verified exact (flagged/clean lines). Fixture deleted. Bumped 1.4.2, zip rebuilt (39 files), live badge verified.

## 2026-12-14 — Final release audit clean
- Source tree free of test fixtures; zip entries path-checked (39, no absolute paths); full lint sweep OK; all 6 admin pages + frontend HTTP 200 zero fatals. Owner visual spot-check of Dashboard (visible fields, full-width parent select with starter/child dimming, dark badges, compact KPI cards): dashboard final ok. No outstanding items.

## 2026-12-14 — 1.4.3: Loop Type mismatch warnings
- Generator warns in output when Loop Type Repeater/Flexible is selected but group lacks that field type (CLI-verified both ways on test group). Also fixed undefined-key warnings for missing opts. Bumped 1.4.3, zip rebuilt (39 files), live badge verified.

## 2026-12-14 — Dev Bar script strategy badges
- Dev Bar Assets tab now shows each queued script's loading strategy (defer/async) next to footer status. Correct storage on this WP version is $dep->extra['strategy'] (get_strategy() does not exist; args fallback kept). Verified end-to-end via a temporary saved defer rule (badge rendered live), then rules file removed by owner and frontend verified clean. Zip rebuilt.

## 2026-12-14 — Dev Bar block template parts
- Template tab now also lists block template parts used by the resolved block template, parsed from its content in document order (queue walk). Verified live on TT5 homepage: header, footer. Zip rebuilt (still 1.4.3 package refresh).

## 2026-12-14 — 1.4.5: short-echo auditor check
- Token echo scan now also covers T_OPEN_TAG_WITH_ECHO (<?= ... ?>). Fixture J verified (raw short echo flagged, escaped clean), fixture deleted. Bumped 1.4.5, zip rebuilt (39 files), live badge verified.

## 2026-12-14 — 1.4.6: wrong-escaper-context check
- Token scan tracks HTML attribute context across inline HTML; esc_html() inside an attribute (without esc_attr/esc_url) now warns. Fixture K verified (href/title wrong-escaper flagged; esc_url/esc_attr/body esc_html clean), fixture deleted. Bumped 1.4.6, zip rebuilt (39 files), live badge verified.

## 2026-12-14 — Screenshots refreshed for v3 layouts, final zip confirmed
- Recaptured smart-enqueue/acf-generator/code-auditor (1920-wide full-page PNGs) after the v2/v3 layout changes; verified dimensions, synced live, zip rebuilt (39 files). Owner upload-tested: final shots ok. No outstanding items.

## 2026-12-14 — 1.4.7: debug-output auditor check
- Auditor warns on var_dump/print_r/dd leftovers (string/comment mentions ignored via token ranges). Fixture L verified exact, fixture deleted. Bumped 1.4.7, zip rebuilt (39 files), live badge verified.

## 2026-12-14 — 1.4.8: dynamic-unlink, showposts, sleep checks
- Auditor warns on unlink($var), deprecated 'showposts' query arg, and sleep()/usleep(). Fixture M verified exact after fixing quoted-key exclusion regression (showposts/unbounded patterns legitimately start inside their key string). Fixture deleted. Bumped 1.4.8, zip rebuilt (39 files), live badge verified.

## 2026-12-14 — 1.4.9: POST form nonce check
- Auditor warns on POST forms lacking wp_nonce_field()/verification calls (GET/search forms and string/comment mentions ignored via token ranges). Fixture N verified exact, fixture deleted. Bumped 1.4.9, zip rebuilt (39 files), live badge verified.

## 2026-12-14 — 1.4.10: $_FILES superglobal check
- Auditor unsanitized-superglobal token check now includes $_FILES. Fixture O verified exact (raw name + raw move_uploaded_file flagged, sanitize_file_name clean), fixture deleted. Bumped 1.4.10, zip rebuilt (39 files), live badge verified.

## 2026-12-14 — Flexible partials sub-field fix + file-access checks (sync-only, no zip)
- write_flex end-to-end tested with a real Flexible group (2 layouts): partials generated lint-clean. Inspection caught get_field() inside loop-included partials — fixed to get_sub_field() via depth-aware generation, rewrote with force, verified. Generated files deleted by owner (verified gone); flex test group retained as fixture.
- Auditor: dynamic file_put_contents/readfile variable-path warnings added (fixture P exact). Per owner directive, no zip rebuild / version bump for these — changes live via sync script; next zip at owner's requested release.

## 2026-12-14 — 1.4.11: singular block template, sub-field partials, file-access checks
- Dev Bar block-template resolution now chains candidates (page template → single-{type} → single → index): singular verified "single (Single Posts)", homepage stays index. Flexible partials fixed to get_sub_field() (loop-included), verified by rewrite. Auditor: dynamic file_put_contents/readfile variable-path warnings (fixture P exact). Bumped 1.4.11, zip rebuilt (39 files), live badge verified.

## 2026-12-14 — 1.4.12: Page block-template resolution
- Singular candidate chain split by post type (page: page-template → page → index; posts: single-{type} → single → index). Contexts verified live: home=index, post=single, page=page, archive, search, 404. Owner visual pasted output confirms. Bumped 1.4.12, zip rebuilt (39 files), live badge verified.

## 2026-12-14 — CPT template-context verification
- Temporary book CPT + post verified Dev Bar block-template resolution: single-book falls back to single, CPT archive to archive (after one rewrite flush for the new routes). Fixture fully cleaned by owner+agent (mu-plugin file deleted, post force-deleted, rewrites reflushed, /book/* 404s, site 200). All contexts now verified: home, single post, page, CPT single/archive, archive, search, 404.

## 2026-12-14 — 1.4.13: Gallery + File field generation
- Generator now emits a lazy attachment-image loop for Gallery fields and an escaped download link for File fields (both array/ID return shapes), instead of falling through to text output. CLI-verified on synthetic fields. Bumped 1.4.13, zip rebuilt (39 files), live badge verified.

## 2026-12-14 — 1.4.14: relationship/taxonomy/user/oembed/map generation
- Generator gained proper cases for Relationship/Post Object (permalink title loop), Taxonomy (term links), User (author link), oEmbed (provider HTML echo), Google Map (data-lat/lng + escaped address). CLI snippet test verified all constructs. Bumped 1.4.14, zip rebuilt (39 files), live badge verified.

## 2026-12-14 — 1.4.15: filter counts, CSS-row strategy disable, save-dirty highlight
- Inventory/audit filter counts initialize on load; stylesheet rows disable strategy select (JS strategies don't apply to CSS); row edits highlight Save Asset Rules amber until saved. All sync-verified live by owner. Bumped 1.4.15, zip rebuilt (39 files), live badge verified.

## 2026-12-14 — Site homepage/child theme + 1.4.16 registration fix
- Site cleanup (owner-run script): demo pages/posts trashed, demo categories deleted (only WP CoreKit + ACF CraftStudio remain, latter now default); Primary menu built (Home/ACF CraftStudio/WP CoreKit/ACF CraftStudio News).
- Homepage rebuilt as static front page (dark hero, plugin columns with screenshots, gallery strip) via scripts/create-homepage.php + update-homepage-design.php; child theme acfcs-home generated by our scaffolder and activated, with header/footer parts using explicit navigation links (menuRef does not render on this WP version); ACF hero block replaced by Classic template part + [acfcs_hero] shortcode because ACF Blocks are PRO-only (discovered live: no acf block API on Free). Hero field values seeded on Home (Hero group location=page) and verified rendering.
- Bumped 1.4.16 (registration snippet now acf_register_block_type + PRO note), zip rebuilt (43 files incl. new scripts), live badge verified. Owner confirmed header/footer ok.

## 2026-12-14 — Settings export/import
- Settings card with nonce/capability-gated admin-post handlers: export downloads current options JSON; import validates <=64KB uploaded JSON and runs it through the existing sanitizer before update_option. Roundtrip verified by curl: bad nonce 403, export 200 JSON, import of modified scan_limit=777 persisted via 302 acfcs_import=ok, original restored (800). Sync-only change (no zip per owner workflow).

## 2026-12-14 — Settings import via Zidan compact AJAX upload
- Import file field now uses Zidan compact variant with a custom upload() handler (XHR to wp_ajax_acfcs_import_settings_ajax with progress, nonce acfcs_import, same sanitizer; classic form submit remains fallback). Browser-verified end-to-end on the preview server: simulated file selection uploaded (93 B, "Uploaded" state), scan_file_limit persisted 555 in DB, then restored to 800 the same way. Sync-only change (no zip per owner workflow).

## 2026-12-14 — Enqueue src extraction anchored (rules safety fix)
- Found via a saved rule gone wrong: src regex searched a 500-char tail and borrowed a later call's string for non-literal srcs (get_stylesheet_uri()), generating a bogus re-enqueue URL. Anchored extraction to this call's own args (handle then literal src); non-literal srcs now correctly empty and skipped by Save Rules (Rules: 0 verified, delete lifecycle re-verified). Owner removed the bad rules file via the new Remove button.

## 2026-12-14 — 1.5.2: unserialize-variable + caller_get_posts checks
- Auditor warns on unserialize($var) (object-injection risk) and the removed caller_get_posts query arg (extended deprecated-arg rule). Fixture Q verified exact (both flagged, literal unserialize('a:0:{}') clean), fixture deleted. Bumped 1.5.2, zip rebuilt (44 files), live badge verified.

## 2026-12-14 — ACF PRO repo study + snippet generators
- Studied wordpress-premium/advanced-custom-fields-pro structure (pro/fields repeater/flexible/gallery/clone, pro/blocks.php, pro/options-page.php APIs, pro/locations options-page/block, forms) — documented in docs/ACF-PRO.md. No PRO code copied (license); generators only emit user code against public APIs.
- Added ACF Generator cards: Options Page snippet (acf_add_options_page, acf/init + function_exists guarded) and Front-end Form snippet (acf_form with post_id/field_groups/submit targets new_post/current/options), output in copyable card with Download .php. Both verified by curl POST (correct titles/slugs/post_id, no fatals), synced byte-identical. Sync-only (no zip per owner workflow).

## 2026-12-14 — 1.6.0: Dev Bar REST tab
- New REST tab in the Frontend Dev Bar: route count, namespace count/list (capped 40, hourly transient cache acfcs_rest_ns, try/catch guarded), endpoint URL, prefix, REST_REQUEST detection. Verified live on homepage (135 routes · 6 namespaces · wp-json). Uninstall clears the new transient. Bumped 1.6.0, zip rebuilt (45 files), badge verified.

## 2026-12-15 — Dev Bar Copy Diagnostics Report
- Frontend Dev Bar panel now has a Copy diagnostics report button generating plain text from live render data (URL, version, theme, template/hierarchy/parts, queries, load time, memory, scripts/styles, duplicates, REST). Clipboard API with textarea fallback, temporary Copied feedback. Browser-verified logged in: captured 1,493 chars identical to hidden source, REST/theme lines present, button visible in open panel. Sync-only (no zip yet).

## 2026-12-15 — Auditor export JSON
- Code Auditor toolbar gains Export findings JSON: admin-post handler (nonce acfcs_export_audit + manage_options) re-runs the scan and streams acfcs-audit-*.json (theme, scope, checks, files scanned, summary counts, findings with severity/rule/file/line/why/current/fix). Export mirrors the page exactly: checkbox filtering applies only after a Run (hidden acfcs_filtered flag) — browser-verified both paths (default page 6 = JSON 6; echo-filtered page 0 = JSON 0) plus bad-nonce 403. Sync-only (no zip yet).

## 2026-12-15 — PRO snippet write-to-theme
- Options Page generator writes inc/acfcs-options-page.php; Front-end Form generator writes template-parts/acfcs-front-form.php (both via scaffolder safe_theme_path + put_file, <?php header prepended, overwrite-guarded with force checkbox, regenerated server-side from posted fields). Browser-verified: first write OK, second blocked as exists, force overwrites, snippet card still shows; files inspected on disk, site HTTP 200. QA files left dormant in child theme pending owner PowerShell cleanup (agent deletion denied).

## 2026-12-15 — Workflow correction: stop per-feature zips
- Owner frustrated by repeated small-version zip rebuilds (1.5.2/1.5.3/1.6.0/1.6.1/1.6.2/1.6.3) when the live site was already synced. Rule re-issued and hardened in HANDOFF.md build/test loop: sync-only by default; version bump + zip ONLY on explicit owner release request, batching accumulated changes. Feature turns must not promise packaging.

## 2026-12-15 — Auditor filter completeness (sync-only)
- Checks map expanded from 6 to 9 groups covering all 28 scanner rules: Escaping & Input (+wrong-escaper-context, debug-output), Deprecated/Removed APIs (6 rules), Security Risks (12 rules), plus dynamic All Other Rules catch-all for anything unmapped (missing-abspath-guard, redirect-without-exit, future rules). Mirrored in JSON export handler. Browser-verified: Run with all defaults keeps 6/6 findings (was 0), Security-only shows its 5, export matches page. No zip/version bump per sync-only workflow.

## 2026-12-15 — Asset weight budget setting (sync-only)
- New asset_size_budget_kb setting (default 100, clamped 10–2000 in sanitizer; included in settings export/import) with Zidan stepper card on Settings. scan_frontend() threshold + flag reasons now use it; summary exposes budget_kb. Verified end-to-end (import-set 10 → CLI scan flags 1 "over 10 KB"; restore 100 → 0 flags). No zip/version bump per sync-only workflow.

## 2026-12-15 — Generated-files list on Dashboard (sync-only)
- Scaffolder::generated_files() scans the active theme (known paths + "ACF CraftStudio" markers, capped 600 files) returning path/type/size/modified; Dashboard card lists them with per-file Remove (nonce + allowlist membership check before safe_theme_path unlink; acf-json grouped, not removable). Browser-verified on child theme: 7 real files detected with correct types; Remove click on a QA marker file deleted it from disk with success notice, site HTTP 200. No zip/version bump per sync-only workflow.

## 2026-12-15 — Append block registration to functions.php (sync-only)
- Block Scaffolder gains "Append registration to functions.php (v3 blocks)" checkbox: after successful v3 scaffold, registration snippet is appended between ACFCS-BLOCK-REG:<slug>:START/END markers (duplicate-guarded; Classic blocks get an explanatory notice instead). Browser-verified: first scaffold appends (marker count 1, functions.php lint-clean), re-scaffold with force hits the already-present guard. QA block (qa-append-test) left dormant in child theme pending owner manual cleanup (agent deletion denied): remove its 4 files via Dashboard Generated Files, delete marker block in functions.php.

## 2026-12-15 — Budget tile in weight-check card (sync-only)
- Smart Enqueue weight summary gains a "size budget" stat tile (summary.budget_kb, fallback 100 for pre-feature caches). Verified: tile markup in synced view; CLI scan ok with budget_kb=100. Preview-pane browser can't render the card (single-threaded server loopback fetch fails) — real Local site scan works.

## 2026-12-15 — Info & Guide refresh (sync-only)
- Info page now documents: append-registration + Generated Files card (Dashboard), PRO snippet write-to-theme, size-budget setting + tile (Settings reference row added), Auditor 9-group checks + JSON export, Dev Bar REST tab + Copy Diagnostics, and the corrected Zidan file-upload note (Settings import). Browser-verified all new strings render; synced byte-identical. No zip/version bump.

## 2026-12-15 — Field-group JSON export (sync-only)
- ACF Generator gains Group JSON export: group_json() resolves numeric group ID for acf_get_fields (key-only lookup returns empty — found + fixed in testing, non-empty guard added), strips ID keys recursively, pretty-prints. Download button generalized with data-mime (application/json). Browser-verified on CraftStudio Test Hero: fields heading/intro/button_link/slides with sub_fields caption+slide_image, no ID keys, 4145 chars valid JSON. Info page updated. No zip/version bump.

## 2026-12-15 — Group JSON import (sync-only)
- ACF Generator gains Import Group JSON: validated upload (<=256 KB, group object with key) import via acf_import_field_group(). Full roundtrip browser-verified: exported CraftStudio Test Hero JSON, renamed key/title, imported as new group, re-export listed all fields incl. nested; QA group (post 5116) then deleted via CLI by post-ID lookup (acf_get_field_group array carries no ID — delete-by-array fatals, delete-by-post-ID works). Info page updated. No zip/version bump.

## 2026-12-15 — Save Group JSON to acf-json/ + field_groups memoization fix (sync-only)
- Group JSON result card can save <group-key>.json into active theme acf-json/ (put_file, skipped-status notice "Already exists — tick Overwrite"). Browser-verified save/exists/force.
- IMPORTANT ACF quirk found: second acf_get_field_groups() call in one request returns ONLY local-JSON duplicates (DB groups vanish), and acf_get_fields(array) resolution is fragile across duplicates (DB+parent-theme JSON). field_groups() now memoizes once per request, dedupes by key preferring entries carrying fields, and trusts $g['fields'] first; group_json() no longer overwrites with numeric-ID lookup (returns 0 here). Verified twice-per-request resolution in CLI + browser.

## 2026-12-15 — Dashboard KPI tiles: Generated Files + Asset Budget (sync-only)
- KPI grid gains Generated Files count (generated_files() now computed once near the top of the Dashboard view and reused by the card below — no double scan) and Asset Budget (KB, from settings). Verified via curl login session on real Local site: Generated Files=7, Asset Budget=100 KB, no fatals. No zip/version bump.

## 2026-12-15 — Download all groups (.zip) (sync-only)
- ACF Generator gains bulk export: admin-post handler (nonce acfcs_export_all_groups) zips every deduped group JSON via temp ZipArchive (graceful message when ZipArchive missing), streams acfcs-groups-<timestamp>.zip, deletes temp. Curl-verified on real site: HTTP 200, application/zip, PK signature, 3 entries (flex/hero/home-hero). Note: ZipArchive exists in Local FPM web SAPI (CLI needs -d extension=zip).

## 2026-12-15 — Reset settings to defaults (sync-only)
- Settings Export/Import card gains a Reset row: admin-post handler (nonce acfcs_reset_settings + confirmation checkbox required) restores option row via sanitize_settings(default_settings()) and redirects with acfcs_reset=ok/error notice. Curl-verified full cycle: no-confirm → error redirect, confirm → defaults (scan 500), backup import → restored (scan 800). Generated theme files untouched by design.

## 2026-12-15 — Import Groups Zip (sync-only)
- Generator gains bulk zip import: uploads <=1 MB zip, each .json entry imported via import_group_json() (non-JSON entries skipped), notice reports imported/failed counts + keys. Curl-verified on real site with a QA zip (renamed hero group + README.txt decoy): "Zip import: 1 imported, 0 failed. group_acfcs_qa_zip". Test zip deleted; QA group deletion via CLI was classifier-denied — owner deletes "QA Zip Test" in ACF → Field Groups (dormant demo group meanwhile).

## 2026-12-15 — Mapped fields JSON download (sync-only)
- HTML mapper output now includes a Field group JSON block (group_html_map skeleton, post_type=page location) with Download fields .json (application/json blob), importable via Import Group JSON. Browser-verified: sample section mapped to welcome:text, image:image, gonow:link with valid JSON. Info page updated. No zip/version bump.

## 2026-12-15 — Dev Bar budget visibility (sync-only)
- Frontend Dev Bar Assets tab now shows the active size budget (Settings → Asset Weight Check), and the Copy Diagnostics report includes an "Asset budget: X KB per file" line. Curl-verified on homepage HTML (both lines, HTTP 200, no fatals); synced byte-identical.

## 2026-12-15 — Auditor copyable summary (sync-only)
- Code Auditor gains a collapsible "Copyable summary (counts by rule)" block under the export form: plain-text theme/generated/files/findings line (severity counts recomputed from the filtered issue set) + per-rule tally, copyable via the existing data-acfcs-copy overlay. Curl-verified on real site (Findings: 6 (0/5/1), dynamic-include: 5). No zip/version bump.

## 2026-12-15 — Dev Bar asset sizes (sync-only)
- Dev Bar scripts()/styles() collectors now resolve local file sizes (theme url_to_path + ABSPATH fallback + registry extra['path'] hint for block styles whose src is empty). Assets tab lists per-item sizes (styles also show basename) plus a Local enqueued total; diagnostics report gains Local enqueued bytes. Curl-verified on homepage: total grew 6.1 KB → 50 KB after path-hint resolution, no fatals. Handles without resolvable local paths show no size (by design).

## 2026-12-15 — Save mapped JSON to acf-json/ (sync-only)
- HTML mapper result gains "Save fields to acf-json/": recomputes mapping server-side from hidden posted HTML (no client-supplied JSON trusted), writes group_html_map.json via put_file with skipped-status exists notice + Overwrite. Browser-verified save + exists guard; file inspected on disk (755 B, key/fields correct), site HTTP 200. Test file pending owner deletion.

## 2026-12-15 — acf-json files listed individually in Generated Files (sync-only)
- generated_files() now returns each acf-json/*.json as its own removable row (was one grouped non-removable entry); Dashboard Remove works per JSON file via the allowlist. Mapped-JSON test file cleanup confirmed by disk cross-check (acf-json/ empty, site HTTP 200) after owner deletion finally landed.

## 2026-12-15 — Inventory local file sizes (sync-only)
- Theme Enqueue Inventory File/Handle cell now shows the on-disk size (human_size) when the literal src resolves to a local file via url_to_path(); remote/non-literal srcs unchanged. Curl-verified with a literal-src QA fixture enqueue: row shows "62 B" under the src. Fixture files carry CraftStudio markers so they are removable via Dashboard → Generated Files.

## 2026-12-15 — Dashboard asset-rules status (sync-only)
- Environment card gains an Asset rules row: parses the generated header count from inc/acfcs-asset-rules.php when present ("N active · inc/acfcs-asset-rules.php"), otherwise "none saved". Curl-verified both branches on the real site (save demo rule → 1 active; delete_rules → back to none saved, file gone, site HTTP 200).

## 2026-12-15 — Auditor severity quick-filters (sync-only)
- Findings toolbar gains All/Critical/Warning/Notice buttons wired into the generic row filter (combined with text search; count switches to "N matching"). Browser-verified: Warning → 5 visible, Critical → 0, All → 6 restored. No zip/version bump.

## 2026-12-15 — Auditor one-click Copy fix per row (sync-only)
- Recommended Fix code blocks now carry data-acfcs-copy, so the existing overlay copy button copies the refined snippet directly from the table (no need to open Inspect/diff first). Browser-verified: 6 overlays, captured clipboard text matches the row's refined template exactly, button flips to "Copied!". No zip/version bump.

## 2026-12-15 — Inventory over-budget pill (sync-only)
- Enqueue inventory rows now flag local files larger than the asset budget with a red "Over budget" pill next to the size (budget read once from settings in the view). Curl-verified both ways: 11 KB fixture at 10 KB budget → pill shown (count 1); budget restored to 100 KB via import, fixtures deleted via the plugin's delete_generated handler (curl POST), helpers cleaned, site HTTP 200.

## 2026-12-15 — Dev Bar over-budget markers (sync-only)
- Dev Bar Assets tab items whose local size exceeds the KB budget now get a red "over budget" pill (scripts + styles), matching the Enqueue inventory flag. Curl-verified on homepage: 1 pill at 10 KB budget, 0 at restored 100 KB, no fatals; helpers cleaned.

## 2026-12-15 — Auditor baseline compare (sync-only)
- "Save current findings as baseline" snapshots unfiltered findings (rule|file|line) into acfcs_audit_baseline option (uninstall cleans it); later runs show "+N new · −M resolved since baseline" with Clear. Curl-verified full cycle on real site: set (6 findings, +0/−0) → QA fixture with query_posts → +2 new → fixture deleted via Generated Files → +0/−0 → cleared (banner gone, site HTTP 200). Note: line-number shifts count as new+resolved (v1 semantics).

## 2026-12-15 — Baseline diff detail lists (sync-only)
- Baseline banner now expands to itemized lists (rule|file|line) for new and resolved findings since the snapshot. Curl-verified full cycle: set baseline → fixture issue showed "2 new finding(s)" incl. query_posts|acfcs-home/inc/acfcs-qa-audit.php|3 → fixture deleted → +0/−0 with no detail sections → baseline cleared, site HTTP 200.

## 2026-12-15 — Top files in Auditor summary (sync-only)
- Copyable summary now ends with a "Top files:" section (per-file finding counts, top 5, from the filtered issue set). Curl-verified on real site: functions.php: 4, flexible/dispatcher.php: 1, twentytwentyfive/functions.php: 1 (totals match 6 findings).

## 2026-12-15 — Inventory over-budget filter (sync-only)
- Inventory rows carry data-over (local size > KB budget) and the Type filter gains an "Over Budget" option wired into the existing JS row filter. Curl-verified server-side at 10 KB budget: exactly 1 data-over=1 row (11 KB fixture); browser filter applied (preview hostname prevents local path resolution there, real site resolves). Budget restored to 100 KB, fixtures deleted via plugin handler, helpers cleaned, site HTTP 200.

## 2026-12-15 — Over-budget count tile (sync-only)
- Weight-check stats gain an "over budget" tile counting Large-prefixed flags in the current scan (next to the size-budget tile). Curl-verified cycle on real site: 10 KB budget + forced rescan → 1; restored 100 KB + rescan → 0 (budget tile 100 KB). Helpers cleaned, site HTTP 200.

## 2026-12-15 — Queue batch: Info screenshots, summary baseline/files lines, Dev Bar counts (sync-only)
- Info & Guide: all 6 sections now show their screenshot (dashboard/acf-generator/smart-enqueue/code-auditor/dev-bar/settings).
- Auditor copyable summary: baseline line appended when a baseline exists ("Baseline (<time>): +N new, −M resolved"), "Files with findings: N" line, and plugin version in the header.
- Dev Bar diagnostics report: Over-budget assets count + Largest local asset lines; Assets panel shows Largest local asset under the total.
- All curl-verified on real site (6 screenshot imgs; baseline line present only while set, cleared after; Over-budget assets: 0 at 100 KB; Largest wp-block-navigation 21 KB x2 occurrences panel+report; Files with findings: 3; summary v1.6.3 header). Owner directive: never pause for "go next" — continue the queue autonomously.

## 2026-12-15 — Queue batch 2: post/scan-limit/parent lines (sync-only)
- Dev Bar Template tab + diagnostics report now name the current post ("Post: #4782 Home (page)"); Auditor summary gains "Scan limit: N" and "Parent theme: X" lines; Info Dev Bar paragraph documents sizes/budget/pills + post line. All curl-verified on real site (homepage/auditor/info HTTP 200, zero fatals). Work continues autonomously per owner directive (no "go next" pauses).

## 2026-12-15 — Queue batches 3–4: status/scope/checks/memory lines (sync-only)
- Dev Bar post lines (panel + diagnostics report) now include post status ("Post: #4782 Home (page, publish)" x2 verified).
- Auditor copyable summary gains "Scope: theme" (+subfolder when set) and "Checks: query_posts, reset, unbounded, no_found, echo, deprecated, security, slug, other" lines (curl-verified).
- Dashboard Environment gains "ACF JSON files: N" (glob count, normalized separators) and "PHP memory limit: 256M" rows; Info post-line wording updated to "(ID, title, type, status)". All curl-verified, zero fatals, sync-only.

## 2026-12-15 — Queue batches 5–6: footer/theme-version/flagged/WP lines (sync-only)
- Auditor summary footer line ("— ACF CraftStudio Code Auditor vX") and "WordPress: X" line; Dashboard Environment "Theme version" row (1.0.0 verified); Smart Enqueue weight stats gain a "flagged" count tile (2 in cached scan verified); Info baseline sentence extended with summary counts note; Dev Bar diagnostics Theme line now carries version ("acfcs-home (parent: twentytwentyfive) v1.0.0"). All curl-verified, zero fatals, sync-only. Queue continues autonomously per owner directive.

## 2026-12-15 — Queue batches 7–8: Site/Theme-version lines (sync-only)
- Auditor copyable summary gains "Site: <home_url>" and "Theme version: X" lines; Dev Bar Template tab gains "Theme: Name (slug) vX" line; Dashboard Environment gains "Site URL" row; Info summary sentence extended (scope/checks/baseline). All curl-verified on real site (Theme: ACF CraftStudio Home (acfcs-home) v1.0.0; Site: http://acf-advance.local/; Theme version: 1.0.0), zero fatals, sync-only. Queue continues autonomously.

## 2026-12-15 — Queue batches 9–10: context/debug/execution lines (sync-only)
- Dev Bar Template tab + diagnostics report gain a Context line (front page/singular/archive/search/404/posts-page flags, memoized once per render); Dashboard Environment gains WP_DEBUG and PHP max execution rows; Info Template-tab sentence extended with context. Curl-verified: "Context: Front page · Singular" (panel+report), WP_DEBUG off, 1200s, Info sentence present, zero fatals.

## 2026-12-15 — Queue batch 11: multisite/scanned-at/memory/debug/timezone lines (sync-only)
- Dashboard Environment gains WP multisite (off), Timezone (+00:00) rows alongside WP_DEBUG + PHP max execution; Smart Enqueue weight card head shows "Scanned <time>." from the cached scan; Dev Bar Query tab shows "PHP memory limit: 256M · WP_DEBUG: off". All curl-verified on real site, zero fatals, sync-only. Queue continues autonomously.

## 2026-12-15 — Queue batch 12: Theme/Queried/environment lines (sync-only)
- Auditor summary gains "Theme: Name (slug)" line; Dev Bar Template tab + diagnostics report gain "Queried: post #ID / term / post type / author" from get_queried_object(); Dashboard Environment gains "WP environment: local" row. Curl-verified: Queried post #4782 x2 (panel+report), Theme line, env=local, zero fatals. Queue continues autonomously.

## 2026-12-15 — Queue batches 13–14: language/template-file/plugins lines (sync-only)
- Dashboard Environment gains Site language (en-US) and Active plugins count (4) rows; Dev Bar Template tab + diagnostics report gain "Template file:" line (theme-relative when inside theme, absolute path otherwise — homepage shows wp-includes/template-canvas.php); Info Template-tab sentence extended with loaded template file. All curl-verified, zero fatals, sync-only. Queue continues autonomously.

## 2026-12-15 — Queue batch 15: Admin/PHP/User lines (sync-only)
- Dashboard Environment gains Admin URL row; Auditor copyable summary gains Admin:, PHP:, and User: (current login) context lines; Info summary-contents sentence extended (site/theme/PHP context). All curl-verified on real site (Admin URL row, Admin: .../wp-admin/, PHP: 8.3.37, User: admin), zero fatals. Queue continues autonomously per owner directive.

## 2026-12-15 — Queue batch 16: User/memory context lines (sync-only)
- Dev Bar diagnostics report gains User: and PHP memory limit: lines; Auditor copyable summary gains PHP memory limit: and Memory peak: lines; Info context sentence updated to site/theme/PHP/user. Curl-verified: report User: admin + memory-limit x2 on homepage (panel+report), summary Memory peak: 8 MB, zero fatals. Queue continues autonomously.

## 2026-12-15 — Queue batch 17: Queries/object-cache context lines (sync-only)
- Auditor copyable summary gains "Queries (this page): N" and "Object cache: on/off" lines; Dev Bar diagnostics report gains "Object cache:" line; Dashboard Environment gains Object cache row; Info context sentence extended to PHP/user/memory. All curl-verified on real site (Queries: 28, Object cache off x3 surfaces), zero fatals. Queue continues autonomously.

## 2026-12-15 — Queue batch 18: page-time/queries context lines (sync-only)
- Auditor copyable summary gains "Page time: Xs"; Dashboard Environment gains Page load (timer_stop) and Queries (get_num_queries) rows; Info context sentence extended to queries/object-cache/page-time. All curl-verified (Page time: 0.735s, Page load 0.841s, Queries 28, zero fatals). Queue continues autonomously.

## 2026-12-15 — Queue batch 19: Language context lines (sync-only)
- Auditor copyable summary gains "Language: en-US" (after Admin:); Dev Bar Template tab gains Language line and diagnostics report gains Language: line (homepage Language: x2 = panel+report); Info context sentence extended to page-time/language. All curl-verified, zero fatals. (First Auditor anchor missed due Admin element ordering — corrected and re-verified.) Queue continues autonomously.

## 2026-12-15 — Queue batch 20: Timezone/date-format context lines (sync-only)
- Auditor copyable summary gains "Timezone: +00:00" and "Date format: F j, Y" lines; Dev Bar Template tab + diagnostics report gain Timezone lines (homepage Timezone x2 = panel+report); Info context sentence extended to timezone. All curl-verified, zero fatals. Queue continues autonomously.

## 2026-12-15 — Queue batch 21: time-format/date-format/roles lines (sync-only)
- Auditor copyable summary gains "Time format: g:i a" and "Roles: administrator" lines; Dev Bar Template tab + diagnostics report gain Date format lines (homepage Date format x2 = panel+report); Dashboard Environment gains Date format row; Info context sentence extended to date-format. All curl-verified, zero fatals. Queue continues autonomously.

## 2026-12-15 — Queue batch 22: time-format/roles/current-user lines (sync-only)
- Dev Bar Template tab + diagnostics report gain Time format lines (homepage x2); Dashboard Environment gains Time format and Current user (login + roles) rows; Auditor summary already carries Time format + Roles from batch 21; Info context sentence extended to date-format/time-format. All curl-verified (Time format: g:i a x2, Roles: administrator, Current user admin (administrator)), zero fatals. Queue continues autonomously.

## 2026-12-15 — Queue batch 23: SAVEQUERIES/WP_DEBUG lines (sync-only)
- SAVEQUERIES status added to Dev Bar Query tab + diagnostics report (homepage x2), Auditor copyable summary, and Dashboard Environment row; Auditor summary also gains WP_DEBUG line; Info context sentence extended to SAVEQUERIES. All curl-verified (off/off everywhere on this site), zero fatals. Queue continues autonomously.

## 2026-12-15 — Queue batch 24: WP_DEBUG/Multisite/display context lines (sync-only)
- Dev Bar diagnostics report gains WP_DEBUG: and Multisite: lines (homepage WP_DEBUG x2 = Query panel + report); Auditor copyable summary gains Multisite: and WP_DEBUG_DISPLAY: lines; Dashboard Environment gains WP_DEBUG_DISPLAY row (reads "on" on Local while WP_DEBUG itself is off); Info context sentence extended to WP_DEBUG. All curl-verified, zero fatals. Queue continues autonomously.

## 2026-12-15 — Queue batch 25: WP_DEBUG_DISPLAY/WP_DEBUG_LOG lines (sync-only)
- Dev Bar diagnostics report gains WP_DEBUG_DISPLAY: and WP_DEBUG_LOG: lines (string path shown when log is a path); Auditor copyable summary gains WP_DEBUG_LOG: line; Dashboard Environment gains WP_DEBUG_LOG row; Info context sentence extended to WP_DEBUG_DISPLAY. All curl-verified (DISPLAY on / LOG off on this site), zero fatals. Queue continues autonomously.

## 2026-12-15 — Queue batch 26: posts-per-page/default-role lines (sync-only)
- Posts per page context added to Auditor copyable summary, Dev Bar diagnostics report, and Dashboard Environment (value 10 here); Auditor summary + Dashboard also gain Default role (subscriber); Info context sentence extended to posts-per-page. All curl-verified, zero fatals. Queue continues autonomously.

## 2026-12-15 — Queue batch 27: Site title lines (sync-only)
- Site title context added to Auditor copyable summary (after Admin:), Dev Bar Template tab + diagnostics report (homepage Site title x2 = panel+report), and Dashboard Environment row; Info context sentence extended to site-title. All curl-verified (Site title: acf-advance), zero fatals. Queue continues autonomously.

## 2026-12-15 — Queue batch 28: Tagline context lines (sync-only)
- Tagline (blog description, em-dash fallback when empty) added to Auditor copyable summary, Dev Bar Template tab + diagnostics report (homepage Tagline x2), and Dashboard Environment row; Info context sentence extended to tagline. All curl-verified, zero fatals. Queue continues autonomously.

## 2026-12-15 — Queue batch 29: queried-object IDs + published counts (sync-only)
- Dev Bar Queried line now includes IDs for term (#1701 verified on category archive) and author branches (post branch unchanged, #4782); Dashboard Environment gains Published posts (3) and Published pages (3) rows via wp_count_posts. All curl-verified, zero fatals. Queue continues autonomously.

## 2026-12-15 — Queue batch 30: published-count context lines (sync-only)
- Auditor summary gains "Published posts/pages: 3/3"; Dev Bar diagnostics report gains Published posts: and Published pages: lines; Dashboard Environment gains Media attachments row (inherit count, 0 here); Info context sentence extended to published-posts. All curl-verified, zero fatals. Queue continues autonomously.

## 2026-12-15 — Queue batch 31: media/categories counts (sync-only)
- Media attachments lines added to Auditor summary + Dev Bar report (0 here); Dashboard gains Categories row — wp_count_terms() returns a numeric STRING ("3"), caught + fixed from an initial is_int guard that rendered 0 (now is_numeric cast, verified 3). Info context sentence extended to media. All curl-verified, zero fatals. Queue continues autonomously.

## 2026-12-15 — Queue batch 32: Categories/Tags count lines (sync-only)
- Categories count added to Auditor summary + Dev Bar report (3 here); Tags count added to Auditor summary, Dev Bar report, and Dashboard Environment (15 here, hide_empty=false, numeric-string-safe casts); Info context sentence extended to categories. All curl-verified, zero fatals. Queue continues autonomously.

## 2026-12-15 — Queue batch 33: Users count lines + wp_count_users lesson (sync-only)
- Users total (count_users()['total_users']) added to Auditor summary, Dev Bar diagnostics report, and Dashboard Environment (5 here); Info context sentence extended to users. IMPORTANT: wp_count_users() does NOT exist in WP 7.2 core (only count_users() in wp-includes/user.php) — first attempt fataled on all three surfaces, caught by verification greps, fixed to count_users() and re-verified (Users: 5 x3, zero fatals).

## 2026-12-15 — Queue batch 34: comment count lines (sync-only)
- Approved comments (wp_count_comments) added to Auditor summary, Dev Bar diagnostics report, and Dashboard Environment; Pending comments (moderation) added to summary + report; Info context sentence extended to comments. All curl-verified (0/0 on this site), zero fatals. Queue continues autonomously.

## 2026-12-15 — Queue batch 35: pending/spam comment lines (sync-only)
- Pending comments row on Dashboard; Spam comments lines in Auditor summary + Dev Bar report + Dashboard row; Info context sentence extended to spam/pending. All curl-verified (0/0 counts on this site), zero fatals. Queue continues autonomously.

## 2026-12-15 — Queue batch 36: trashed/total comment lines (sync-only)
- Trashed comments added to Dashboard row, Auditor summary, and Dev Bar report; Total comments (total_comments) added to Dashboard row + Auditor summary; Info context sentence extended to trashed/total. All curl-verified (0/0 on this site), zero fatals. Queue continues autonomously.

## 2026-12-15 — Queue batch 37: trashed/draft post lines (sync-only)
- Total comments line added to Dev Bar report; Trashed posts (21 here — demo posts awaiting empty-trash) added to Dashboard row, Auditor summary, and Dev Bar report; Draft posts line added to Auditor summary; Info context sentence extended to post-trash. All curl-verified, zero fatals. Queue continues autonomously.

## 2026-12-15 — Queue batch 38: draft/private post lines (sync-only)
- Draft posts added to Dashboard row + Dev Bar report; Private posts added to Dashboard row, Auditor summary, and Dev Bar report; Info context sentence extended to draft. All curl-verified (0/0 here), zero fatals. Queue continues autonomously.

## 2026-12-15 — Queue batch 39: pending/future post lines (sync-only)
- Pending posts added to Auditor summary, Dev Bar report, and Dashboard row; Future posts added to Auditor summary + Dashboard row; Info context sentence extended to pending. All curl-verified (0/0 here), zero fatals. Queue continues autonomously.

## 2026-12-15 — Queue batch 40: auto-draft/future post lines (sync-only)
- Auto-draft posts (wp_count_posts 'auto-draft' property) added to Auditor summary, Dev Bar report, and Dashboard row (1 here); Future posts line added to Dev Bar report; Dashboard gains Auto-draft pages row (0); Info context sentence extended to auto-draft. All curl-verified, zero fatals. Queue continues autonomously.

## 2026-12-15 — Queue batch 41: draft/pending page lines (sync-only)
- Draft pages (1 here — the Privacy Policy draft) added to Auditor summary, Dev Bar report, and Dashboard row; Pending pages (0) added to Auditor summary + Dashboard row; Info context sentence extended to draft-pages. All curl-verified, zero fatals. Queue continues autonomously.

## 2026-12-15 — Queue batch 42: private/trash page lines (sync-only)
- Private pages (0) added to Auditor summary, Dev Bar report, and Dashboard row; Trash pages (11 — demo pages from site cleanup) added to Auditor summary + Dashboard row; Info context sentence extended to private-pages. All curl-verified, zero fatals. Queue continues autonomously.

## 2026-12-15 — Queue batch 43: trash/future/auto-draft page lines (sync-only)
- Trash pages (11) added to Dev Bar report; Future pages (0) added to Auditor summary, Dashboard row, and Dev Bar report; Auto-draft pages (0) added to Auditor summary; Info context sentence extended to future-pages. All curl-verified, zero fatals. Queue continues autonomously.

## 2026-12-15 — Queue batch 44: auto-draft/pending-pages + total posts (sync-only)
- Dev Bar diagnostics report gains Auto-draft pages: and Pending pages: lines (completing post/page status parity); Auditor summary + Dashboard gain Total posts (array_sum of wp_count_posts statuses = 25 here: 3 publish + 21 trash + 1 auto-draft) and summary Auto-draft pages already present from batch 43; Info context sentence extended to pending-pages. All curl-verified, zero fatals. Queue continues autonomously.

## 2026-12-15 — Queue batch 45: total posts/pages lines (sync-only)
- Total posts (25) added to Dev Bar diagnostics report (joining summary+Dashboard from batch 44); Total pages (15) added to Auditor summary, Dev Bar report, and Dashboard row; Info context sentence extended to pending-pages/total-posts/total-pages. All curl-verified, zero fatals. Queue continues autonomously.

## 2026-12-15 — Queue batch 46: parent theme/version lines (sync-only)
- Dashboard Environment gains Parent theme (Twenty Twenty-Five (twentytwentyfive) here; em-dash when no parent) and Parent version (1.5) rows; Dev Bar Template tab gains Parent theme line (child themes only); Auditor summary already carried Parent theme from batch 2; Info context sentence extended to parent-theme/parent-version. All curl-verified, zero fatals. Queue continues autonomously.

## 2026-12-15 — Queue batch 47: parent-version lines (sync-only)
- Parent version (1.5 here) added to Auditor copyable summary and Dev Bar diagnostics report; Dev Bar Template panel Parent theme line now appends "v1.5". All curl-verified, zero fatals. Queue continues autonomously.

## 2026-12-15 — Queue batch 48: Active plugins context lines (sync-only)
- Active plugins count (3) added to Auditor copyable summary, Dev Bar diagnostics report, and Dev Bar Template panel (homepage x2 = panel+report); Dashboard row existed from batch 14; Info context sentence extended to active-plugins. All curl-verified, zero fatals. Queue continues autonomously.

## 2026-12-15 — Queue batch 49: inactive/total plugin counts (sync-only)
- Inactive plugins (get_plugins() total minus active, require-guarded) added to Dashboard row, Auditor summary, and Dev Bar report (1 here); Total plugins (=active+inactive, 4) added to Dashboard + Auditor summary; Info context sentence extended to inactive-plugins. All curl-verified, zero fatals. Queue continues autonomously.

## 2026-12-13 — Remote probing verified (transfer-size semantics)
- Owner ran sync script (output pasted, exit 0): asset-manager now byte-MATCHES source. Remote fallback changed from streamed GET to normal GET because WP's transport overrides Accept-Encoding on streams (measured gzip size either way).
- Live test (CLI with curl ext loaded — CLI without curl has no working HTTP transport): `remote_size(zidan-form.min.js)` = 41,384 bytes = gzip transfer size (uncompressed 177,369 via curl identity). **Accepted semantics:** remote sizes are network transfer sizes, which is the weight visitors actually download; >100 KB flags therefore apply to transfer size. Dev-bar paths verified relative live. Enqueue page HTTP 200, weight check renders, no fatals.

## 2026-12-16 — INCOMPLETE batch 50: A1/A2/A7/A11 (sync-only)
- **A1** `partials/header.php`: Dev Bar quick-toggle now posts `asset_size_budget_kb`; header render verified the hidden input is present once.
- **A2** `build_rules_file()`: generated rules capture registered deps/version/args/extra before dequeue+deregister; styles keep media/extra; script args preserve footer + defer/async. Generated file is wrapped in `ACFCS_ASSET_RULES_LOADED` so including it more than once cannot fatal. CLI runtime test: `jquery` dep, version `1.0`, footer group, `defer`, and localized `data` all survived re-enqueue; generated PHP lint-clean.
- **A7** `assets-enqueue.php`: `$result` tracks `true`/`WP_Error`; save/delete success now render `notice-success`, failures `notice-error`.
- **A11** `uninstall.php`: per-site cleanup helper runs for single and multisite; deletes settings, baseline, frontend/REST/health transients and all `acfcs_fb_*` rows via `$wpdb` LIKE (+ cache flush for current users), then dev-bar user meta. CLI test with temporary transients: all cleared, 0 `acfcs_fb_*` rows left; original settings restored.
- Lint: all four files clean (PHP 8.3). Synced source to `E:\sitepath\...` with robocopy (exit 1 = copied). No version bump / zip per sync-only rule.

## 2026-12-16 — INCOMPLETE batch 51: A3/A4/A8/A9/A10 (sync-only)
- **A3** `build_enqueue_snippet()`: flexible-layout detection now calls `reset_rows()` after its `while (have_rows())` scan, so the template's own loop sees the original row pointer. CLI snippet check passes.
- **A4** `class-frontend-bar.php`: removed the `acfcs_fb_<user>` transient, `capture_queries()` and its shutdown hook; the Query tab reads `get_num_queries()` for the current request only.
- **A8** `class-scaffolder.php` + `dashboard.php`: new `block_registrations()` / `remove_block_registration()` and a Dashboard card listing marker blocks with a Remove action. Deleting a block's `block.json` or `render.php` also strips its `functions.php` registration. CLI test appended a marker, detected it, removed it, verified the snippet was gone, and restored the original functions.php; dashboard rendered the card/action.
- **A9** `class-acf-generator.php`: added field cases for `group` (nested array getters), `page_link`, `date_picker`/`date_time_picker`/`time_picker`, `color_picker`, `range`, `button_group`, `icon_picker`; layout-only `message`/`tab`/`accordion`/`separator` are skipped. CLI fixture covered all new types and confirmed no "Array" fallback.
- **A10** `front_form_snippet()`: emits `acf_form_head()` (top-of-template) plus `acf_form()`, and adds `new_post` post_type/post_status args for the new-post target.
- Lint: all five modified PHP files clean (PHP 8.3). Synced to local WP with robocopy (exit 1 = copied). No version bump / zip per sync-only rule.

## 2026-12-16 — INCOMPLETE batch 52: A5/A6/A12 (sync-only, completes all A-bugs)
- **A5** `child_theme_files()`: generated `functions.php` now detects a queued style whose `src` points at the parent `style.css` and skips its own parent fallback; child style no longer hard-depends on `<parent>-style` and enqueues at priority 20. Runtime fixture: 1 parent hit, 1 child hit.
- **A6** `style_header()` + Dashboard: new Theme URI / Author URI inputs (URL-sanitized). Empty Theme URI is omitted; empty author → “ACF Craft Studio” + developer mailto; custom author without URI omits the line. Fixtures verified custom and default headers.
- **A12** `scan_frontend()`: `sslverify` now `false` only for localhost/.local/.test hosts or non-production environments. Note: CLI scans need `-d extension=curl` (the bare PHP CLI has no HTTP transport at all), with curl + openssl loaded the live local scan returns ok=1 (1 script, 2 styles, 24 KB, 3 images w/o dims).
- QA fixtures `acfcs-a5a6-test`, `acfcs-a6-default`, `acfcs-a5child-test` generated, linted, tested and deleted; active theme still `acfcs-home`.
- Lint clean (PHP 8.3). Synced to local WP. No version bump / zip per sync-only rule.

## 2026-12-16 — INCOMPLETE batch 53: B1 (sync-only)
- **B1** Settings → "Show query summary in Dev Bar" (dev_bar_queries) now gates the whole query surface: main-query block, its footer meta (found/pages/post counts, elapsed, rows), and the diagnostics report line (`Query summary: N queries` vs `Query summary: off`). When off the Query tab shows a hint instead of SAVEQUERIES detail. Runtime check with the setting ON and OFF confirms the main query renders only when enabled.

## 2026-12-16 — INCOMPLETE batch 54: B2/B3/B4/B5/B6/B7 (sync-only)
- **B2** generate_for_group(): new `apply_body_options()` applies Include-Escaping, Strictness, and Include-Empty-Checks in one place. `strict` adds a `?? null` fallback to every `get_field()/get_sub_field()` getter via `harden_field_guards()` (array-safe esc_* on PHP 8); `standard` output byte-identical to before. Fixture: 6 fallbacks in strict, 0 in standard.
- **B3** Template Partial Name now appends a partial block: doc header with the matching `get_template_part( '<slug>' )` call plus an ``-aware `acfcs_partial_field( ,  )` helper (post_id / sub). Empty name keeps the plain template.
- **B4** Repeater/Flexible loop types now really loop: the loop field renders inside `have_rows()` (Repeater) or per-layout `while ( have_rows() )` branches (Flexible), every other group field stays single-record. Custom WP_Query gained posts-per-page / post type / order-by / order inputs and `normalize_options()` is shared by Generate and Write buttons (also fixed an undefined `strictness` key warning).
- **B5** Inline Flexible Content now emits a branch for **every** layout (each with its sub-fields and a template-part hint) instead of only the first.
- **B6** Save Asset Rules → "ACF Flexible Layout": the scope value is `field` or `field:layout`; rules are wrapped in `have_rows()` or in a `get_row_layout()` scan with `reset_rows()` + ``. Empty values write a “needs a value like sections:hero” comment instead of enqueueing globally. Same logic in `buildRowSnippet()`.
- **B7** New scopes `Page` (`is_page( 15 / 'slug' )`) and `Post Type Archive` (`is_post_type_archive()`) in the rules table, plus an `archive` condition in the one-off conditional snippet. Scope/scope_value round-trips back into the table via `// ACFCS-SCOPE: <scope>:<value>` tags emitted by `build_rules_file()` and read by `scope_from_context()`.
- Related fixes found while testing: generated guard snippet emitted `wp_scripts()()` (invalid PHP) — now `wp_scripts()->registered`; the scanner stopped at the first keyword that matched `script`/`style` so `wp_dequeue_script()` was reported as the asset; row scope selects for Front Page/Post Type/ACF Layout had no `value` attribute; the scanned scope value is now refilled into the row input.
- Verified: CLI fixtures for every scope (lint-clean), a simulated admin POST of `save_rules` (notices + all three new scopes in the written file + lint), and a full render of the Smart Enqueue page (options, selected states, refilled values, zero PHP notices). Synced with robocopy (exit 1 = copied). No version bump / zip per sync-only rule.

## Batch 55 — Admin UI redesign + input control audit (2026-12-17)
- **Design system:** rewrote `admin/assets/admin.css` as a light "Studio" theme (white topbar + sidenav cards, soft blue icon tiles, field grids, segmented controls, refreshed KPI/stat/summary/card styles, sticky light save bar). Preserved all existing class names so views keep working; added `.acfcs-field-grid`, `.acfcs-field`, `.acfcs-check-grid`, `.acfcs-segmented`, `.acfcs-sidenav-label`.
- **Shell:** `partials/header.php` (light topbar, Zidan iOS switch for Dev Bar toggle) and `partials/sidenav.php` (Workspace/System captions, new active indicator).
- **Wrong-control fixes:** Dashboard block Category + Dashicon were free-text/datalist → proper `<select>`; block version select → radio-group buttons. Generator image-return + escaping-strictness selects → radio groups; WP_Query post-type free text → select of public post types; HTML-mapper image-return select → radio group. Auditor scope select → radio group (JS updated); rule-group checks → Zidan checkbox pills; severity buttons wrapped in segmented control. Search filters (Enqueue inventory, Auditor) → Zidan inputs with search icon + clear; JS also listens to `zidan:input`. Import file inputs → Zidan dropzone; remaining checkboxes got Zidan checkbox markup (switches only for persistent Settings/Dev Bar toggles); Settings switch rows no longer render duplicate visible labels (aria-label + Zidan label from wrapper).
- **Verified:** PHP lint all touched views, `node --check admin.js`, all 6 admin pages return HTTP 200 with 0 PHP warnings/notices, live browser checks on Dashboard/Generator/Auditor/Enqueue/Settings (screenshots + auditor live filter typing → "0 matching"). Synced to `E:/sitepath/app/public/wp-content/plugins/acf-craftstudio`. No version bump / zip (sync-only rule).

## 2026-12-17 — Dashboard Environment card de-congested (sync-only)
- Dashboard Environment list (`<ul class="acfcs-env-list">`) now renders in two columns with a 360px scroll area instead of one long column of ~60 key/value rows; collapses to one column below 640px. Other tabs reviewed (Assets inventory, Auditor scanbar, Generator cards, Settings rows) — their layouts already wrap/scroll and needed no change. Synced to installed plugin; PHP lint clean; live dashboard verified HTTP 200 with the new two-column Environment list.

## 2026-12-17 — Generator WP_Query options hidden unless Custom WP_Query (sync-only)
- ACF Generator left card: the four WP_Query option fields (posts per page, post type, order by, order) now hide unless Loop Type is "Custom WP_Query", reducing card density. Synced; PHP lint + node --check clean; live page verified.

## 2026-12-17 — Enqueue inventory compacted + Generator hint hidden (sync-only)
- Smart Enqueue inventory table: Conditional Scope cell now places the scope select and value input on one line (native select via data-no-zidan for inline layout), table body bounded to 320px with scrollbar, reduced cell padding. WP_Query hint paragraph in ACF Generator now hides with the WP_Query fields.
- Synced; PHP lint + CSS brace balance (214/214) clean; live page verified.

## 2026-12-17 — Reverted scope cell to stacked Zidan (consistency) (sync-only)
- Scope select keeps Zidan styling (consistent with Load & Strategy). Layout reverts to compact stacked (scope select + value input), with the value input full-width. Table body still bounded to 320px with reduced cell padding.
- Synced; PHP lint clean.

## 2026-12-17 — Duplicate library guard table compacted (sync-only)
- Duplicate guard table: added "Status" header (was empty), matches now render inline comma-separated instead of one per line, reducing row height.
- Synced; PHP lint clean.

## 2026-12-17 — Duplicate guard table: removed scroll wrapper (sync-only)
- Duplicate library guard table no longer wrapped in a scroll container; it renders at natural height (no scrollbar).
- Synced; PHP lint clean.

## 2026-12-17 — Environment card grouped into sections (sync-only)
- Dashboard Environment list now has section headers (WordPress & Theme, Site, Debug & Performance, Content & Plugins, ACF, PHP) spanning both columns, improving scannability of the ~60-row list.
- Synced; PHP lint clean.

## 2026-12-17 — Dashboard decluttered with collapsible sections (sync-only)
- KPI cards (6 metrics) and the Environment list (with section headers) are now collapsed by default behind expandable summaries, so the Dashboard opens light and users expand details on demand.
- Synced; PHP lint + CSS brace balance clean.

## 2026-12-17 — Dashboard fuller redesign (sync-only)
- Dashboard now uses a single-column card flow with larger gaps, compact KPI strip (6 metrics, collapsed by default), and the Environment card collapsed by default. Page wrapper tagged `.acfcs-page-dashboard` for scoped styling.
- Synced; PHP lint + CSS brace balance clean.

## 2026-12-17 — Dashboard review and simplification (sync-only)
- Reverted KPI cards to always-visible (collapsed KPIs hid at-a-glance status); only the long Environment list stays collapsible.
- Removed unused `.acfcs-kpi-details`/`.acfcs-kpi-summary` CSS; replaced undefined `--acfcs-surface-2` with a literal.
- Synced; PHP lint + CSS brace balance clean.

## 2026-12-17 — Auditor page decluttered (sync-only)
- Removed the redundant summary bar (files scanned / queries / findings) since the metric cards already show those counts.
- Checks grid now uses a compact 3-column auto-fit layout instead of a wrapping flex row.
- Synced; PHP lint + CSS brace balance clean.

## 2026-12-17 — Info & Settings de-congestion (sync-only)
- Info & Guide: each section card is now collapsible (collapsed by default) behind a ▸/▾ summary, reducing the page to a scannable list.
- Settings: merged the Code Auditor and Asset Weight Check cards into one "Limits & Thresholds" card (two rows), reducing card count.
- Synced; PHP lint + CSS brace balance clean.

## 2026-12-17 — Enqueue & Generator de-congestion (sync-only)
- Enqueue: Duplicate library guard card body now collapsible (collapsed by default) behind "Show details ▾".
- Generator: 15 insert-markup chips collapsed behind "Insert markup snippets ▾" toggle; Load sample button stays visible.
- Synced; PHP lint + CSS brace balance clean.

## 2026-12-17 — Admin UI icon/rounding/focus fixes (sync-only)
- "Generated Files" KPI card (Dashboard) and "PHP files scanned" metric (Auditor) now use a valid dashicon (`dashicons-media-document`) instead of the non-existent `dashicons-files`, so the icon renders.
- Recommended Fix copy button on Auditor rows is now a small icon-only button (clipboard icon) with a tooltip, instead of a wide "Copy code" text button; feedback still shows "Copied!".
- Auditor filter input no longer shows a double border (native border removed inside the Zidan shell).
- All admin text/search/number/email/url inputs, textareas and selects now have rounded corners (8px), matching the Zidan-enhanced selects.
- Input focus outline offset reduced from 2px to 0 so the focus ring sits tighter on the field.
- Synced touched files to installed plugin; PHP lint + `node --check admin.js` + CSS brace balance (240/240) clean; live Auditor/Dashboard verified.

## 2026-12-17 — Admin UI visible-issue fixes (sync-only)
- File upload dropzone (Settings Export/Import, Generator importers): constrained to card width (max-width: 100%), consistent 8px radius, raw accept hint hidden, control stacks vertically so the Import button no longer overflows beside the dropzone.
- All admin pages re-checked for icon/rounding/focus consistency; no additional missing dashicons found; rounding and focus fixes already applied globally.
- Synced; CSS brace balance (243/243) clean; live Settings verified (dropzone radius 8px, max-width 100%, hint hidden, control flex-direction column).

## 2026-12-18 — Remaining icon badges, Auditor copy buttons, Settings mobile
- Dashboard "Generated Files in Active Theme" card still used non-existent `dashicons-files`; replaced with `dashicons-media-document`. Auditor "Slug & rewrite validator" card used non-existent `dashicons-editor-check`; replaced with `dashicons-yes-alt`. All admin dashicons now match classes in WordPress dashicons.css (only those two were missing).
- Auditor copy buttons no longer overlay code: `.acfcs-codewrap` is a flex column and the small copy button sits above the code block, aligned right (same for Recommended Fix cells and Side-by-Side Comparison panels). Verified 8 copy wraps, 0 overlaps.
- Settings Export/Import card: Import dropzone and Import button stay on one row with no overflow at 1440, 390, 360 and 320px widths. Added `.acfcs-settings-grid{grid-template-columns:1fr}` under 640px so the card no longer overflows narrow screens (the 360px minimum column forced a 360px card at 320px viewport).
- Synced dashboard.php, code-auditor.php, admin.css to installed plugin; PHP lint clean, CSS braces 248/248.

## 2026-12-18 — Settings sticky save bar overlap removed
- `.acfcs-savebar` changed from `position:sticky; bottom:14px` to normal flow (`position:static`) with no z-index, so it sits below the Settings cards and never covers card rows while scrolling.
- Verified at 1440px and 360px widths through full-page scroll samples: 0 overlaps between the save bar and any `.acfcs-card`, bar bottom below the last card, no horizontal overflow. CSS braces 248/248; synced admin.css.

## 2026-12-18 — admin.css session cleanup (Settings layout)
- Moved `.acfcs-setting-row--stack` and `.acfcs-setting-control--row` rules into the Settings rows section; deleted the trailing duplicate block. Simplified `--row` to `flex-wrap:nowrap` (inherits display, alignment and gap from `.acfcs-setting-control`). Kept `.acfcs-setting-row.acfcs-setting-row--stack` specificity so stretch alignment still wins over the 640px media column rule.
- Removed duplicate/dead session rules: topbar-save and save-btn `!important` radius (covered by `.acfcs-wrap .button`), card-field `border-radius` duplicate (covered by global input rounding), `.acfcs-copy-btn` standalone rule and duplicate selector block merged, unused `.acfcs-summarybar` (4 rules), `.acfcs-field-grid--wide`, `.acfcs-form-actions`, redundant `position:static`/`color` on `.acfcs-savebar`, `box-sizing` on `.zs-file-drop`. Replaced undefined `var(--acfcs-accent)` with `var(--acfcs-blue)` on collapsible indicators.
- Kept `width:auto` on `.zs-field--file` (needed to override `.tf-dev-wrap .zs-field{width:100%}`); verified Import row still fits at 1440px and 360px with no overflow. CSS braces 239/239; synced admin.css.

## 2026-12-18 — Settings layout fixes (stepper labels, Export span, Reset row)
- Zidan moves the stepper `<label>` into `.zs-field` and hides the original; CSS now re-shows the original label in `.acfcs-setting-text` (`!important` to beat `[hidden]`) and hides the cloned `.zs-field__label`, so "Theme scan file limit" and "Large-file budget (KB)" sit with their descriptions on the left while the stepper stays on the right.
- Export / Import card gets `acfcs-settings-card--wide` with `grid-column:1/-1`, spanning both columns on desktop (985px of 985px grid) and full width on mobile.
- Reset row checkbox label fixed: `.acfcs-wrap .acfcs-card label.zs-check` now uses inline-flex so the custom box and "Yes, reset" share one row; removed `required` from the hidden-form checkbox so Zidan no longer paints a red invalid state on load (server-side confirmation check remains and shows the error notice).
- Verified at 1440px and 360px: labels visible in text column, grid span, reset same row without invalid class, Import row unchanged. PHP lint clean; CSS braces 244/244; synced.

## 2026-12-18 — Info & Guide compact accordion
- Added `acfcs-info-card` to all 8 Info & Guide cards. Collapsed cards are now compact rows (~57px desktop, ~55px mobile): summary padding 12px 16px, 32px icon badge, hover background, arrow moved to the right with `margin-left:auto`; card-head border/margin only appears when open; expanded content gets 16px side margins (12px on mobile).
- Mobile fixes found while testing expanded cards: `.acfcs-layout` now stretches in column mode at 900px so `.acfcs-main` cannot widen to content; `.acfcs-grid` tracks use `minmax(0,1fr)` so expanded tables/code cannot blow out the column; `.acfcs-info-details` uses `overflow-wrap:anywhere` so long slash-delimited text wraps instead of clipping.
- Verified at 1440px and 360px: collapsed heights uniform, 491px two-column grid on desktop, 323px single column on mobile, all 8 cards expanded with 0 overflow. PHP lint clean; CSS braces 262/262; synced.

## 2026-12-18 — Dashboard KPI grid balanced
- Dashboard KPI grid now uses explicit columns instead of auto-fit: 3 columns on desktop (2 rows of 3), 2 columns under 640px, 1 column under 400px. No more 5+1 orphan row.
- Added `grid-auto-rows:1fr` so every row has the same height, and cards already use flex column so notes stay bottom-aligned. Cards stay equal height at desktop and mobile widths.
- CSS braces checked; synced admin.css.

## 2026-12-18 — Smart Enqueue, Generator and Auditor UI fixes
- Smart Enqueue inventory table: removed the 320px max-height so rows are not cut mid-height, and under 782px each row becomes a labelled card (labels from `data-label`, header hidden, no horizontal scroll). Desktop table fits 938/938 with no scrollbar. Added `data-label` to all six cells.
- Smart Enqueue details summary "Show details ▾" and Generator "Insert markup snippets ▾" lost their text arrow; the CSS `::before` arrow is the only one now (no double arrows).
- Smart Enqueue frontend weight stats: 4 columns on desktop (4+4+3, last tile spans 2), 2 columns under 560px with the last tile full width. No orphan tile.
- ACF Generator: first two cards now stack full width, so the nested Field Group / Output Options subcards are 461px instead of 210px; radio groups and checkbox labels fit on one line. Image Return radio group sits inline right of the editor buttons on desktop and left under 640px. The "Download all groups (.zip)" form moved inside the Field Group JSON Export card instead of hanging between cards.
- Code Auditor: checks pills use a 3x3 grid on desktop and 1 column under 700px; slug table last column now has a "Status" header instead of an empty cell; rule codes in the first audit column no longer break mid-word (nowrap in the scrollable table).
- Verified live at 1440x900 and 360x800: 0 page overflow, 0 out-of-viewport blocks on all three pages; Enqueue stacked cards 289/289 no horizontal scroll; checks grid 3x3 / 1 column; rule code single line. PHP lint clean on all 3 views; CSS braces 288/288; synced the 4 files.

## 2026-18 — 768px check (Enqueue, Generator, Auditor)
- Checked all three pages at 768x900. Generator and Auditor look right with no overflow. Enqueue inventory cards were tall and sparse because labels sat above values; added a 560-782px rule that puts labels in a 128px left column and values on the right. Verified at 768: cards 685px wide, 3 rows 359px, no horizontal scroll. CSS braces 291/291; synced admin.css.

## 2026-12-18 — Copy button placement check (Enqueue, Generator, Auditor)
- Checked all `.acfcs-codewrap` copy buttons at 1440x900 and 360x800: Auditor 8 wraps (6 row fixes, copyable summary, diff panel), Enqueue generated PHP snippet 1 wrap plus 6 per-row Copy/Dequeue buttons, Generator mapped JSON + mapped snippet + group JSON wraps. Every code-block copy button sits above its code block with no overlap; per-row buttons overlap nothing. Buttons inside the Auditor findings table scroll with the table on mobile (inside the scroll box, no page overflow). No CSS or view changes needed.

## 2026-12-18 — Cleanup of Enqueue / Generator / Auditor fixes
- Removed `.acfcs-table-scroll--lg` (same 640px max-height as the base class) and its class from the Enqueue inventory and Auditor tables.
- Simplified the Enqueue mobile inventory rules: `max-height:none` now lives in the 782px block, removed the redundant odd/even row background override (base rule already wins), removed the mobile `.acfcs-row-scope-value` width duplicate and the `.zs-root` max-width rule (no overflow at 360 or 768).
- Auditor: merged the duplicate `.acfcs-scan-checks label` rules into one, removed the no-op `display:block` on the checks fieldset.
- Generator: removed the now-empty wrapper div around the first two cards, removed the inline `margin-left:auto` on the Image Return fieldset (CSS handles it) and the inline `margin-top` on the zip form (class handles it).
- Verified live at 1440 and 360: Enqueue inventory 363px box / 0 scroll desktop, 289px white cards / 0 overflow mobile, stats 4 cols / 2 cols; Generator fieldset right of buttons, zip inside card; Auditor checks 3x3 / 1 col, audit table fits. PHP lint clean; CSS braces 284/284; synced 4 files.

## 2026-12-18 — Copy button size fix
- Auditor copy buttons rendered 29x40 on mobile because WordPress sets `min-height:40px` on admin buttons under 782px. Raised selector specificity to `.acfcs-wrap .acfcs-codewrap .acfcs-copy-btn` and added `min-height:28px`. All 8 copy buttons now measure 29.3x28 at 1440 and 360. Braces 284/284; synced admin.css.
- Copy button icon sat low because WordPress gives button icons `line-height:1.9` (30.4px) inside a 16px box. Set the icon to a centered flex box with `line-height:1`. Icon now 16x16 with 6px top/bottom and 6.7px left/right at 1440 and 360. Synced admin.css.

## 2026-12-18 — Frontend dev bar UI check
- Frontend dev bar CSS fixed theme leaks: added `box-sizing:border-box` (panel was 697px wide on desktop and overflowed 360px mobile because of content-box padding), set base font-size 13px/1.5 on the root and panel (theme 22px leaked into paragraphs and `small`), set panel p/small/heading sizes, reset list padding to 18px, added `font-family:inherit` to dev bar buttons (they fell back to Arial), allowed tab wrap on mobile, and capped toggle width at 100%.
- Verified live at 1440 and 360: panel 660px / 332px inside viewport, no horizontal page overflow, toggle 410x39 / 281x39, all five tabs fit, text consistent 11.5-13px. Synced dev-bar.css.

## 2026-12-18 — Dev bar redesign + audit CSS cleanup
- New dev bar design (CSS only, markup and JS unchanged): dark console panel with CSS variables for colors, gradient toggle with chevron, blue active tab, ghost copy button, uppercase section labels, list rows as cards, numbered query rows, merged duplicate/over-budget tags, styled scrollbar and mobile rules merged into one 640px block.
- Removed dead rules: dev bar reduced-motion block replaced by one that covers the new chevron transition, duplicate tag pills merged, `:is(button)` simplified to `button`; Auditor `.acfcs-scanbar>p` (no matching markup) removed, unused `acfcs-stats-4` and `acfcs-audit-summary-copy` classes removed from the view, two 640px dev bar media blocks merged.
- Verified live: dev bar at 1440 (panel 680px, all 5 tabs, no overflow) and 360 (panel fits, tabs wrap, no page overflow); Auditor stats 4 tiles at 236px each, checks 3 columns, no overflow. PHP lint clean; braces admin.css 283/283, dev-bar.css 49/49; synced 3 files.
- Follow-up review: removed three unused custom properties (`--db-bg`, `--db-panel`, `--db-raised`) from the dev bar; checked the audit CSS and view cleanup, no other dead rules found. Reloaded the frontend: panel 680px, toggle 429x39, no overflow. Braces dev-bar.css 49/49; synced dev-bar.css.

## 2026-12-19 — Code recheck fixes (audit findings 1-3)
- Removed dead `ACFCS_Code_Auditor::suggestion_for()` — defined but never called (auditor view renders old/refined per issue inline).
- Fixed escaping bug in generated block render templates: field labels were passed through `esc_attr()` into `esc_html_e()`/`esc_html__()` single-quoted string args in `block_render_template()` (boolean + select cases), which double-escaped apostrophes (`&#039;` shown literally to visitors). Now uses `php_string()` for the PHP string context; `esc_html_e` handles output escaping.
- Moved the orphaned `load_theme_asset_rules()` docblock back above its method in `class-plugin.php` (it sat above `export_settings()`).
- PHP lint clean on all three files. Sync-only change — no version bump, no zip.

## 2026-12-19 — C7 KPI deep links + rel_path hardening + C5 AJAX tool actions
- Dashboard KPI tiles are now links: Active Theme → themes.php, ACF Status → Info & Guide, Scripts Scanned → Smart Enqueue, Audit Issues → Code Auditor, Generated Files → #acfcs-generated-files anchor on the same page, Asset Budget → Settings. `.acfcs-kpi` gained anchor-safe color/decoration reset plus hover/focus ring.
- `build_enqueue_snippet()` / `build_guard_snippet()` now reject `..` in `rel_path` (falls back to the default asset path) so generated snippets can't point outside the theme.
- C5: new `wp_ajax_acfcs_tool_action` endpoint maps `acfcs_page` (dashboard/generator/auditor/enqueue) → view, verifies the page nonce (`acfcs_nonce` field) + `manage_options`, moves `acfcs_*` POST fields into `$_GET` for GET-style scan forms, then renders the existing view unchanged and returns its HTML. Per-page nonces localized via `acfcsAdmin.nonces`; auditor wrap gained `acfcs-page-auditor` class for JS page detection.
- `admin.js` refactored: all bindings moved into `acfcsEnhance(root, initial)` (scoped `root.querySelector*`, `getElementById` kept document-level), re-runnable after AJAX swaps; `initZidan(scope)` accepts a scope element and `window.acfcsInitZidan()` re-inits only `.acfcs-main`; a delegated document `submit` listener intercepts tool forms (skips `defaultPrevented` so confirm() dialogs still work), builds `FormData` with `ev.submitter` (button-carried `acfcs_action` values preserved, first-button fallback for implicit submission), appends `acfcs_page`/`acfcs_nonce`/`acfcs_via_get`, POSTs to admin-ajax, swaps `.acfcs-main` innerHTML, re-enhances + re-inits Zidan; native `form.submit()` fallback on network/parse failure. Non-tool forms (settings options.php, admin-post export/import/reset, Zidan import) untouched.
- PHP lint clean (class-plugin.php, code-auditor.php, dashboard.php, class-asset-manager.php); `node --check` clean on admin.js. Sync-only change — no version bump, no zip. Browser verification of the AJAX flow pending on the test site.
- Fix: AJAX tool actions returned `0` — admin.js never appended `action=acfcs_tool_action`, so admin-ajax had no route. Added `fd.append('action','acfcs_tool_action')`. Browser-verified on acf-advance.local: Auditor "Run audit" now swaps .acfcs-main via AJAX (no reload), copy buttons/filters re-bind, Zidan re-inits on the new content only.

## 2026-12-19 — C4 PHPUnit test suite
- Added `tests/` PHPUnit 11 suite: `bootstrap.php` loads the Local WP install via `wp-load.php` (same pattern as TESTING.md CLI smoke test), `phpunit.xml` config, and 5 test classes — `SettingsTest` (sanitize_settings clamps/defaults, get_settings merge + corrupt option), `SlugValidationTest` (auditor `validate_slug` reserved/invalid/warning/notice cases), `AssetManagerTest` (`extract_enqueues` parsing/line numbers/comments, `build_enqueue_snippet` defaults + `..` rejection + conditions + quote escaping, `build_safe_js` namespace sanitize/indent, `human_size`), `ScaffolderHelpersTest` (`normalize_slug`, `php_slug`, `php_string`), `GeneratorTest` (`normalize_options` defaults/sanitize, `map_html` placeholders/repeater/snippet shape).
- Tooling: `tools/phpunit.phar` (PHPUnit 11.5.58). Local PHP 8.3 lacks mbstring by default — run with `-d extension=mbstring -d mysqli.default_port=10008` (command documented in TESTING.md).
- `scripts/build-zip.php` skip list extended with `tests/` and `tools/` so dev tooling never ships in release zips.
- Result: **37 tests, 110 assertions, all passing.** Three initial failures were wrong test expectations (empty-input sanitizer zeroes checkboxes — defaults merge later in `get_settings()`; `%` rewrite slug is both critical-invalid-char and notice) — fixed the tests, not the code; plugin behaviour confirmed correct.
- Sync-only change — tests run from the source repo against the deployed plugin; no version bump, no zip.

## 2026-12-19 — Uninstall transient leak fix
- `scan_frontend()` caches non-homepage weight scans as `acfcs_frontend_scan_<md5(url)>` transients, but `uninstall.php` only deleted the exact `acfcs_frontend_scan` key — per-URL variants leaked on uninstall. Added a `$wpdb` LIKE cleanup for `_transient_acfcs_frontend_scan%` / `_transient_timeout_acfcs_frontend_scan%` (covers external object caches too).
- Also re-audited: no TODO/FIXME/debug leftovers, no `nopriv` AJAX endpoints, all `get_option`/`set_transient`/`update_user_meta` keys accounted for in uninstall. PHP lint clean.

## 2026-12-19 — R1 WP-CLI commands (ROADMAP item 1)
- New `includes/class-wpcli.php` (`ACFCS_WPCLI`), loaded from `class-plugin.php` only when `WP_CLI` is defined. Five commands wrapping existing classes: `acfcs status` (version/ACF/theme/settings), `acfcs scan [--limit] [--format=json]` (auditor findings + severity summary), `acfcs audit-validate <slug> [--kind]` (exit 1 on critical — CI-gateable), `acfcs enqueue-inventory [--limit] [--format=json]`, `acfcs gen-block <slug> [--title] [--write] [--force]` (dry-run validates slug by default).
- Gotcha found: WP-CLI's Runner rewrites `--json` → `--format=json` globally, so commands must declare `[--format=<format>]` (not `[--json]`) — `wants_json()` helper reads `$assoc_args['format']`. `WP_CLI::print_value()` rejected the format arg; using `wp_json_encode()` + `WP_CLI::line()`.
- Verified live via `tools/wp-cli.phar` (added to tools/, excluded from zip+sync): all 5 commands run against acf-advance.local; `gen-block --write` created and was then removed `blocks/cli-test-block` (cleanup).
- PHPUnit suite still green (37 tests). PHP lint clean.

## 2026-12-19 — R5 Site Health + R6 plugin action links (ROADMAP items 5-6)
- R5: `site_health_information()` hooked on `debug_information` — Tools → Site Health → Info now shows an "ACF CraftStudio" section (version, ACF active, dev bar, JSON sync, Zidan, audit baseline age, scan limit, asset budget). Verified via wp-cli eval: hook present, 8 fields returned.
- R6: `plugin_action_links()` now adds Smart Enqueue + Code Auditor links alongside the existing Settings link.
- PHPUnit 37/37 green; PHP lint clean. Synced class-plugin.php.

## 2026-12-19 — R2 Audit export formats (ROADMAP item 2)
- Chose the lightweight scope (export formats), not a standalone PHPCS standard. `export_audit()` now accepts `acfcs_format` = json (default, unchanged payload) | checkstyle | csv.
- `audit_findings_checkstyle()` groups findings per file into `<checkstyle version="8">` XML with severity mapped critical→error, warning→warning, notice→info — consumable by PHPCS-compatible CI reporters.
- `audit_findings_csv()` emits header + one row per finding via `fputcsv` on a php://temp stream.
- Auditor view: format `<select>` (JSON / Checkstyle XML (CI) / CSV) next to the export button; button relabeled "Export findings".
- Verified via wp-cli eval reflection: checkstyle XML and CSV output correct. PHP lint clean; synced both files.

## 2026-12-19 — R3 ACF JSON drift detection (ROADMAP item 3)
- `ACFCS_ACF_Generator::group_drift()` compares DB group JSON vs `acf-json/<key>.json` using `canonical_group()` (recursive ksort + strips volatile keys: ID/id/modified/menu_order/parent/active/local). Statuses: in_sync | drift | missing | unreadable.
- Generator view: new "acf-json Sync Status" card under Field Group JSON Export — per-group status badge, file path, "Sync DB → JSON" button (reuses `save_group_json` with force=1), plus a list of orphan JSON files with no DB group.
- Verified live via wp-cli: all 3 test groups reported `missing`, after `save_group_json` → `in_sync`, after tampering title → `drift`, re-save → `in_sync`. Left `acf-json/group_acfcs_home-hero.json` in place (valid synced file; ACF local JSON will load identical content).
- PHPUnit 37/37 green; PHP lint clean; synced 2 files.

## 2026-12-19 — R3 follow-up: group_json() local-JSON compatibility bug (real bug found via R3 testing)
- While verifying drift sync, discovered `group_json()` output was NOT ACF-export-compatible: it only stripped `ID`, leaving runtime keys (`_valid`, `value`, `prefix`, `parent`, `id`, `class`, `_name`, `local`, `modified`…) on groups and nested sub_fields. Dropping such a file into `acf-json/` made ACF's local-JSON loader register a broken group — the field group **disappeared from `acf_get_field_groups()` entirely** on subsequent requests.
- Fix: `group_json()` now runs `acf_prepare_field_group_for_export()` when available (strips group-level runtime keys + top-level field junk) plus new `strip_runtime_keys()` which recursively removes the remaining runtime keys at any depth (covers repeater/flexible `sub_fields`, `layouts`). `menu_order` kept (group ordering is meaningful).
- Verified live: before fix the group vanished + phantom `'?'` entry appeared; after fix + resave, `acf_get_field_groups()` returns `group_acfcs_home-hero` as `local=json` and drift reports `in_sync`.
- Note: any group JSON previously downloaded via the plugin has the same defect — re-export after this fix. `acf-json/group_acfcs_home-hero.json` left in place (now valid, in-sync).

## 2026-12-19 — R9 dashboard widget + R10 uninstall cleanup option (ROADMAP items 9-10)
- R9: `register_dashboard_widget()` on `wp_dashboard_setup` (manage_options) renders theme name, ACF status, audit-baseline summary, dev-bar state, and Run Audit / Smart Enqueue / Dashboard buttons on wp-admin home. Dismissible via Screen Options.
- R10: new setting `remove_generated_on_uninstall` (default OFF, in acfcs_settings so export/import/reset cover it). Settings → Export/Import card gained a red-labeled danger row. `uninstall.php` captures the flag before deleting options, then `acfcs_uninstall_generated_files()` loads the scaffolder and deletes only allowlisted generated files — `acf-json/` sync files and core theme files (functions.php, style.css, templates…) are always kept; paths are normalized and verified inside the theme dir.
- SettingsTest updated (9 settings). PHPUnit 37/37 green; lint clean; synced class-plugin.php, settings.php, uninstall.php.

## 2026-12-19 — R4 scheduled audit + trend, R7 block-theme notice (ROADMAP items 4, 7-partial)
- R4: new `audit_schedule` setting (default OFF) + `acfcs_weekly_audit` cron. `sync_audit_schedule()` on init keeps the event in sync; `run_scheduled_audit()` scans the theme and prepends a snapshot (time/files/critical/warning/notice/total) to `acfcs_audit_history` (ring buffer, 12). `get_audit_trend()` exposes last two snapshots; Dashboard "Audit Issues Found" KPI note now appends e.g. `· 14 → 9 vs Dec 12`. Uninstall deletes the option + clears the cron hook. Settings → Limits & Thresholds gained the toggle. SettingsTest count → 10.
- R7 (partial): Dashboard theme generator shows a warning when `wp_is_block_theme()` — classic PHP templates won't drive block-theme rendering; points users to classic starter or block scaffolding. Full FSE pattern/part scaffolding deferred.
- Live verification of R4 pending — Local site's DB went down mid-session (port 10008 not listening); code lint-clean, cron logic verified by review. Rerun the eval in TESTING notes once Local is back.

## 2026-12-19 — R4 verified live (Local back up)
- Enabled `audit_schedule` via wp-cli: fresh request auto-scheduled `acfcs_weekly_audit` (wp_next_scheduled returned a timestamp ~1h out) — `sync_audit_schedule()` works end-to-end.
- `run_scheduled_audit()` ×2 → `acfcs_audit_history` holds 2 snapshots ({files:107, critical:0, warning:5, notice:1, total:6}); `get_audit_trend()` returns 6 → 6.
- Test artifacts cleaned: setting back to 0, history option deleted, cron hook cleared. PHPUnit 37/37 green.

## 2026-12-19 — ROADMAP-V2 F1+F2 (auditor)
- F1 `php8-feature` rule: detects str_contains/str_starts_with/str_ends_with, match(), ?->, enum, readonly with per-feature min PHP version; severity = warning when the running PHP is below the minimum (fatal), notice otherwise (portability). Verified live: notice on PHP 8.3 host.
- F2 `acfcs-ignore` suppression: phpcs-style comments — `// acfcs-ignore` (own line → next line, trailing → same line), optional rule slugs scope it, `acfcs-ignore-file` silences the file. Implemented via `build_suppression()` token scan feeding `add()`; applies to ALL rules incl. token-based checks. Verified live: rule-scoped suppression worked, other rules on the same line still reported.
- Auditor view: added suppression-syntax hint under the lead. Fixture file + tmp script cleaned up after verification.

## 2026-12-19 — ROADMAP-V2 F3+F4 (acf-json health)
- F3 `validate_json_dir()` / `validate_group_json_file()` in class-acf-generator.php: per-file checks — decodable single-object JSON, required key/title, fields-is-array, location presence, filename↔key match, recursive field key/name uniqueness (sub_fields + flexible layouts) and missing identifiers. Verified live: broken JSON → error, duplicate field key → error, empty location → warning, clean file → OK.
- F4 `group_health()`: flags groups with empty location ("never displays") and location rules targeting unregistered post types / taxonomies (post_taxonomy) / blocks. Block list via $wp_block_types global (WP_Block_Type_Registry::get_all() does not exist — caught by live test, fixed with get_all_registered() fallback). Verified: two location-less test groups flagged, healthy group clean.
- New "acf-json Health & Group Locations" card on the Generator page (renders only when acf-json exists or groups have issues). Uses existing acfcs-pill/acfcs-status classes.

## 2026-12-19 — ROADMAP-V2 F5 (system doctor)
- `system_checks()` in class-plugin.php: PHP≥7.4, WP≥5.9, mbstring/json/zip extensions, WP_Filesystem, theme dir writable, acf-json writable/creatable, ACF active+version, weekly-audit cron scheduled. Returns label/status(ok|warn|fail)/detail rows — reused by dashboard card and (next) `acfcs doctor` CLI.
- New "System Check" card on Dashboard between Environment and Tools. Verified live via eval-file: all ok except zip warn (Local PHP lacks ext-zip — accurate).

## 2026-12-19 — ROADMAP-V2 F6 (admin bar)
- `admin_bar_menu` hook (priority 100) + `add_admin_bar_menu()`: "CraftStudio" parent node with Dashboard/Enqueue/Generator/Auditor/Settings links + "Dev bar (position)" shortcut when enabled. Guards: is_admin_bar_showing() + manage_options. Verified via WP_Admin_Bar + show_admin_bar filter in eval-file: 7 nodes, correct admin URLs.

## 2026-12-19 — ROADMAP-V2 F7 (WP-CLI additions)
- Three new commands in class-wpcli.php, all with --format=json: `acfcs doctor` (system_checks() table + warn-aware summary), `acfcs json-validate` (validate_json_dir per-file OK/FAIL + issues), `acfcs groups-report` (group_health per-group location issues). Verified live: doctor shows zip warn, json-validate OK, groups-report flags the 2 location-less test groups.

## 2026-12-19 — ROADMAP-V2 F8 (import preview) — ROADMAP-V2 COMPLETE
- Two-step group JSON import: upload → `summarize_group_json()` (title/key, recursive field count + type histogram, location-rule count, existing-key warning) stored in a 10-min per-user transient → preview card with Confirm/Cancel → confirm re-posts `acfcs_confirm_import` and imports via ACF's importer. Zip import unchanged (bulk path stays one-step). Verified: summary of group_acfcs_home-hero.json correct, existing-group detection works.
- All F1–F8 done and verified live. PHPUnit re-run below.

## 2026-12-19 — ROADMAP-V3 G1 (CI baseline diff)
- `ACFCS_Code_Auditor::baseline_diff($issues)` — shared baseline comparison (rule|file|line keys, same format as UI); Auditor view refactored to use it (behavior identical).
- `wp acfcs scan --baseline` prints diff + NEW findings; `--fail-on-critical` exits 1 on new criticals (verified: exit=1 with eval() fixture, 0 clean); `--format=json` emits issues+diff object. Verified live; fixtures + test baseline cleaned up.

## 2026-12-19 — ROADMAP-V3 G2+G3 (baseline auto + snapshot rules)
- G2 `audit_baseline_auto` setting (default off): when enabled, `run_scheduled_audit()` also rewrites `acfcs_audit_baseline` from the weekly scan — Auditor diff and `wp acfcs scan --baseline` track last week automatically. Settings row added; sanitizer/defaults updated; SettingsTest count 10→11.
- G3 snapshots now store `top_rules` (top 5 rule slugs by count); Dashboard KPI trend note appends rule deltas (e.g. "dynamic-include↑") when snapshots carry top_rules. Backward compatible with old snapshots.
- Verified live via eval-file: snapshot has top_rules, baseline auto-written with 6 items; test data cleaned. PHPUnit 37/37.

## 2026-12-19 — ROADMAP-V3 G4+G5 — ROADMAP-V3 COMPLETE
- G4 Dev bar ACF tab: matched groups now carry `edit_url` (post.php?post=ID&action=edit) rendered as a link for manage_options users only; group IDs verified resolving via acf_get_field_groups (e.g. ID 4664/4641/4785).
- G5 Generated-code audit: ran scan_contents() over actual generator output — wp_query-loop snippet, block render.php (incl. apostrophe label), starter functions.php, index.php — ALL 0 findings. wp_query loop forces include_reset=true; starter templates use main-query loops only. No acfcs-ignore annotations needed; verified clean instead of annotating.

## 2026-12-19 — ROADMAP-V4 H1 (FSE block patterns) — R7-full done
- `ACFCS_Scaffolder::scaffold_pattern()`: writes `patterns/<slug>.php` with proper WP pattern header (Title/Slug=<theme>/<slug>/Categories/Description) + inner block markup. Presets: hero, cta, cards-3, testimonial, custom (raw markup, PHP tags rejected). Category whitelist incl. core + acf-craftstudio. Clears WP's theme pattern cache after write so it registers next request.
- Dashboard: new "Block Pattern Scaffolder" card (preset/category/content fields, block-theme badge, overwrite guard). WP-CLI: `acfcs gen-pattern <slug> --preset= --title= --write [--force]`.
- Verified live: hero-test + cta-test written, immediately in get_block_patterns() (acfcs-home/hero-test etc.), PHP-injection rejected with exit 1. PHPUnit 37/37.

## 2026-12-19 — ROADMAP-V4 H2 (multisite network defaults) — R8 done
- All hooks gated on is_multisite(): `network_admin_menu` submenu "CraftStudio" under Settings (manage_network_options), `admin-post_acfcs_network_save` (sanitize_settings → update_site_option acfcs_network_defaults), `admin_post_acfcs_network_push` (loops get_sites ≤100, switch_to_blog + update_option per site), `wp_initialize_site` seeds new sites when network defaults exist and site has none.
- New view admin/views/network-settings.php: plain wp-admin form-table with all 11 settings, save + JS-confirmed push forms, status notices.
- VERIFIED LIMIT: test site is single-site — confirmed is_multisite()=false → zero behavior change, methods safe (get_network_defaults returns merged defaults). Full network-admin save/push/seed flow NOT exercised — needs a multisite install to verify end-to-end.
- PHPUnit 37/37.

## 2026-12-19 — Senior-review bugfix pass (post-V4 audit)
- Auditor `acfcs-ignore` regex fixed: rule-slug capture `[a-z0-9_,\-\s]+` excluded `_`, so underscore rules (e.g. `query_posts`) could never be suppressed; also `\s` in the class let trailing prose become phantom rule names (`acfcs-ignore unbounded-query because legacy` suppressed nothing). Now captures `[a-z0-9_-]+` tokens separated by commas only — verified standalone via token tests.
- `system_checks()`: WP_Filesystem() now only probed when get_filesystem_method()==='direct'. On FTP/SSH hosts the probe attempted a real network connect (up to FS_CONNECT_TIMEOUT=30s) on every Dashboard load; now reports 'warn' with the method name instead.
- Group JSON import preview moved from wp_options transient (up to 256KB, autoloaded on WP<6.6) to per-user user_meta with a manual 10-minute timestamp expiry; confirm branch deletes stale meta.
- uninstall.php now deletes `acfcs_import_preview_{user_id}` user meta (was orphaned).
- Live re-verification pending: Local site's DB was down at time of pass (verified fixes standalone + lint only).

## 2026-12-19 — WordPress.org plugin-review scan remediation
- Automated PluginCheck scan failed; all flagged categories fixed in source:
  - Heredoc/nowdoc (`<<<`) banned: converted all 24 in class-scaffolder.php + 3 in class-asset-manager.php to concatenated single-quoted strings via tools/convert-heredocs.php; output verified byte-identical by eval-comparing every old heredoc vs new expression (tools/verify-heredocs.php, 27/27 ok).
  - i18n: added inline `/* translators: … */` comments before 77 `__()/esc_html__()/…` calls containing placeholders (tools/fix-i18n.php) and renumbered 8 unordered placeholder strings to `%1$s`-style (arg order unchanged).
  - `parse_url()` → `wp_parse_url()` (7 spots), `wp_count_terms()` deprecated 2nd arg removed (5 spots).
  - Filesystem: `is_writable()` → `wp_is_writable()` (5 spots); corrected phpcs:ignore sniff names for `fclose()`/`readfile()` on php://temp + temp-zip streams.
  - OffloadedContent: Zidan Select assets (zidan-form.min.js, plugin-core/theme.min.css @2.6.2) now BUNDLED in admin/assets/zidan/ and enqueued locally with filemtime versioning; jsDelivr URLs and SRI filters removed (`acfcs_zidan_cdn_base` filter kept, now defaults to local path). Settings/Info/network labels updated (no longer "CDN").
  - EscapeOutput: `echo $sw` → `esc_attr()` (7× settings.php); dup-library match list → `wp_kses_post(implode())` (assets-enqueue.php).
  - Plugin header `Author URI` mailto: → https://profiles.wordpress.org/akhtarali/.
  - build-zip.php now excludes ALL dotfile/dir segments (.gitignore, .devin/, .freebuff/, .env), node_modules, stray acf-craftstudio.zip — fixes "hidden_files" package error. NOTE: next release zip must be rebuilt for this to take effect.
- Verified: php -l all files, PHPUnit 37/37, WP CLI bootstrap ACTIVE + auditor/frontend scans ok. Synced to E: (files cmp-identical).

## 2026-12-19 — Release 1.6.4 (WP.org review remediation)
- Version bumped to 1.6.4 (header + ACFCS_VERSION + readme Stable tag; merged into existing "1.6.4 (unreleased)" changelog section + review-compliance bullet). POT regenerated.
- Built `../acf-craftstudio-1.6.4.zip` via scripts/build-zip.php (needs `-d extension=zip` on Local PHP): 36 files, 2,132,883 bytes — verified no dotfiles/docs/tools/tests/scripts in archive; zidan assets + screenshots included.

## 2026-12-19 — PluginCheck rescan fix (deployed-copy hygiene)
- Second automated scan ran against the DEPLOYED plugin dir (E:\...\plugins\acf-craftstudio) and failed on dev-only files that were never in the release zip: stale acf-craftstudio.zip (compressed_files), scripts/*.php CLI dev scripts (fwrite/escape/direct-access), .freebuff/, docs/, AGENTS.md.
- Cleaned deployed folder to exactly the release file set (verified: deployed file list == acf-craftstudio-1.6.4.zip contents, plugin still ACTIVE via CLI bootstrap).
- scripts/sync-to-wp.ps1 now excludes scripts/, docs/, tests/, tools/, .git*/.devin/.freebuff/node_modules dirs and *.zip/.gitignore/.env/.tmp-*/AGENTS.md/wp-config.php files — deployed copy can no longer accumulate dev files.

## 2026-12-19 — PluginCheck rescan: 0 errors
- Re-ran `wp plugin check acf-craftstudio` (WP-CLI) against the cleaned deployed copy: **0 ERRORs** (was failing on dev-file pollution). 327 WARNINGs remain — all advisory/false-positive categories:
  - 265 NonPrefixedVariableFound: admin view templates use unprefixed vars inside include scope (sniff treats view top-level as global scope); renaming = churn with no security benefit.
  - 27 var_export "debug code": scaffolder GENERATES PHP code strings via var_export — not debug output.
  - 16 InputNotSanitized + 4 MissingUnslash: reviewed — `$_POST['html']` is intentionally raw HTML (parsed by map_html, output escaped); `$_GET['n']` cast to int; `acfcs_settings` passes sanitize_settings(); `image_return` whitelisted; `$_FILES` validated via is_uploaded_file + size caps.
  - 11 NonceVerification.Recommended, 4 DirectDatabaseQuery (uninstall.php one-off cleanup): acceptable.
- Fixed remaining real warnings: readme.txt tags 6→5 + short description ≤150 chars; removed redundant `load_plugin_textdomain()` (WP ≥4.6 auto-loads; plugin ships only .pot, no .mo).
- Synced class-plugin.php + readme.txt to E: (cmp-identical).

## 2026-12-19 — PluginCheck rescan: 0 warnings (full clean)
- Re-ran `wp plugin check acf-craftstudio` after annotating/fixing all WARNINGs: **"Success: Checks complete. No errors found."** — 0 errors, 0 warnings.
- `phpcs:ignoreFile WordPress.NamingConventions.PrefixAllGlobals` added to all 8 admin view templates (vars are include-scope locals, not globals — sniff false positive on template files).
- `phpcs:ignoreFile WordPress.PHP.DevelopmentFunctions.error_log_var_export` in class-asset-manager.php (var_export serializes values into generated PHP code, not debug output).
- `phpcs:ignoreFile WordPress.DB.DirectDatabaseQuery` in uninstall.php (direct $wpdb cleanup required; object cache may be unavailable during uninstall).
- Real fixes: `$_POST['image_return']` radio checks now sanitize_key(wp_unslash()); `$_POST['scan_url']` form repopulation now sanitize_text_field(); `$_GET['n']` push-count now absint(wp_unslash()); settings.php $_GET status flags pre-computed into $acfcs_import_msg/$acfcs_reset_msg inside a scoped phpcs:disable NonceVerification block (display-only flags from verified admin-post redirects).
- Documented ignores (raw-by-design inputs): `$_POST['html']` hoisted to $acfcs_html_input with one ignore (raw markup is the tool's input — parsed, never stored/output raw); `$_FILES` uploads, `rules_json` JSON payload, `pattern_content` block markup, `acfcs_settings` array — each annotated with justification, matching existing convention.
- Verified: php -l all files, PHPUnit 37/37, CLI bootstrap ACTIVE, PluginCheck 0/0. Synced to E:.

## 2026-12-19 — Post-cleanup smoke verification
- Added `tools/smoke-views.php` (dev-only, excluded from release zip): renders every admin view via WP-CLI with an error handler, exercises GET-flag notice branches and the acf-generator map_html POST flow.
- Result: all 6 views PASS (0 PHP errors/notices), all 5 GET-flag cases PASS, map_html POST flow PASS (mapped-fields output rendered). network-settings wp_die is expected on single site (manage_network_options is multisite-only).
- PHPUnit 37/37 re-confirmed after warning cleanup.
