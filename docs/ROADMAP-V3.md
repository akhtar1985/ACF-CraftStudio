# Roadmap V3 — final polish round

Created: 2026-12-19. Built on ROADMAP.md (R1–R10) and ROADMAP-V2.md (F1–F8, all done).
Status: `[ ]` pending · `[~]` in progress · `[x]` done.
Same rules: lint PHP, run `tests/` suite, sync via `scripts/sync-to-wp.ps1`, verify live, log BUILD-LOG + TASKS.

Baseline recap: auditor baseline (`acfcs_audit_baseline` option) exists and diff UI exists on the Auditor page, but is manual-only and not CI-usable.

---

## G1. `wp acfcs scan --baseline` CI diff mode `[x]`

**Gap:** baseline comparison exists only in the browser UI; CI/pre-commit can't gate on "new criticals since baseline".

**Files:** `includes/class-wpcli.php` (`scan` command), maybe `includes/class-code-auditor.php` (extract baseline-diff helper so UI + CLI share logic).

**Behavior:** `--baseline` flag compares current scan issues against `acfcs_audit_baseline` option items (`rule|file|line` keys — same format the view uses). Prints new/resolved counts + new criticals; `--baseline --fail-on-critical` exits 1 when new criticals exist (WP_CLI::error). `--format=json` emits `{current, previous_keys, new, resolved, new_critical}`.

**Acceptance:** with a baseline saved, scan shows diff; new critical → error exit; `--format=json` parses.

---

## G2. Auto-refresh baseline setting `[x]`

**Gap:** baseline only updates via the manual "Save baseline" button; teams wanting always-current baselines must click it.

**Files:** `includes/class-plugin.php` (`default_settings`, `sanitize_settings`, `sync_audit_schedule`-style init hook or inside scan path), `admin/views/settings.php` (checkbox), `class-wpcli.php` status output.

**Design:** new setting `audit_baseline_auto` (default 0). When on, saving a baseline is automatic: hook into the auditor scan path? Cheaper: on `acfcs_weekly_audit` cron AND after manual "Run audit"? Simplest correct: when enabled, `save_audit_baseline()` is called automatically at the end of `run_scheduled_audit()` (weekly snapshot already runs the scan) — baseline tracks the weekly scan, not every manual scan. Document that in the setting hint.

**Acceptance:** toggle on → next weekly snapshot also writes baseline; off → unchanged behavior.

---

## G3. Weekly snapshot: per-severity + top rules `[x]`

**Gap:** `acfcs_audit_history` snapshots store only `{files, critical, warning, notice, total}` — trend can't say *what* changed.

**Files:** `includes/class-plugin.php` (`run_scheduled_audit` snapshot shape), `get_audit_trend()`, `admin/views/dashboard.php` KPI note.

**Design:** extend snapshot with `top_rules` (top 5 rule slugs by count) and keep severity counts. Trend note shows total delta + which rules grew/shrank (compare top_rules keys). Backward compatible: old snapshots without `top_rules` render as before.

**Acceptance:** new snapshot contains top_rules; dashboard note mentions changed rules when they differ.

---

## G4. Dev bar: ACF group deep-links `[x]`

**Gap:** dev bar lists matched ACF groups but gives no way to jump to the group's editor.

**Files:** `includes/class-frontend-bar.php` (ACF tab markup), maybe `admin/assets/dev-bar.js`.

**Design:** next to each matched group key, render an edit link `post.php?post=<ID>&action=edit` when the group ID is resolvable (`acf_get_field_group` → ID, or lookup via `acf_get_field_group_posts`?). Groups are `acf-field-group` posts — resolve ID by key via `acf_get_field_group_id`? Check available ACF API; fallback: link to `edit.php?post_type=acf-field-group`. Only render for users who `current_user_can('manage_options')` (dev bar already admin-ish? check can_show()).

**Acceptance:** ACF tab shows clickable group titles for admins; subscribers see text only.

---

## G5. Generated snippets: self-annotating `acfcs-ignore` `[x]`

**Gap:** first audit run after scaffolding/generation flags patterns the plugin itself wrote (e.g. intentional patterns in starter theme), training users to ignore real findings.

**Files:** `includes/class-scaffolder.php` (starter/child theme templates), `includes/class-acf-generator.php` (snippet builders), `includes/class-code-auditor.php` only if a rule needs a scoped-ignore hint.

**Design:** audit starter-theme templates (`tpl_*`) and generated snippets for patterns the auditor flags (e.g. `posts_per_page => -1` in starter loops? `extract`? `wp_reset_postdata` presence). Add `// acfcs-ignore <rule>` ONLY where the pattern is intentional and correct-by-design (e.g. a starter `WP_Query` that already calls `wp_reset_postdata` won't flag anyway — verify first!). Do NOT blanket-ignore; each annotation must correspond to a verified false-positive.

**Acceptance:** scaffold a starter theme → run `wp acfcs scan` → zero findings attributable to generated code (or document why each remaining one is legit).

---

## Order

G1 → G2+G3 (settings/snapshot pair) → G4 → G5.
