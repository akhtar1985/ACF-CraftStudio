# Zidan Select integration map

Library: [github.com/akhtar1985/zidan-select](https://github.com/akhtar1985/zidan-select) ·
npm `zidan-select@2.6.2` (pinned, **bundled locally** in `admin/assets/zidan/` —
`zidan-form.min.js` + `plugin-core.min.css` + `plugin-theme.min.css`) — one runtime
for every control, per upstream guidance.
Enqueued **only on CraftStudio admin pages**, only when Settings → "Zidan Select input styling" is on.
Base URL filterable: `acfcs_zidan_cdn_base` (defaults to the bundled local path; point it
at a CDN mirror only if you accept the offload). Native controls stay in the DOM
(FormData/reset/submit unchanged).

## Used (matched to real fields in this plugin)

| Repo feature | Where in CraftStudio | How |
|---|---|---|
| Select mode (plain, non-searchable) | Short lists: asset type is now radio (see below); strategy, condition (≤4–6 opts), auditor kind | JS auto-tags by option count |
| Combobox (searchable + clearable) | Long lists: parent theme, ACF field group | JS auto-tags by option count |
| Remote AJAX (`fetchOptions`, paging, debounce, abort, cache) | Parent theme select; field-group selects (×2 in Generator) | `data-zidan-remote="themes|field_groups"` → WP `admin-ajax.php?action=acfcs_zidan_options` (nonce `acfcs_zidan`, `manage_options`, 20/page, `?q=&page=`). Server-rendered options remain the no-JS fallback. Endpoint also supports `source=post_types`. |
| Checkbox `switch` variant, `ios` style | Settings toggles (dev bar, query capture, JSON sync, Zidan itself) | Markup opts in via `data-zidan="checkbox" data-zidan-variant="switch" data-zidan-switch-style="ios"`. Other checkboxes (e.g. "overwrite") stay native — consequential one-off actions shouldn't look like persistent settings. |
| Radio group `button` variant | Dashboard theme type (Starter/Child); Enqueue asset type (script/style) ×2 forms | `<fieldset data-zidan="radio-group" data-zidan-variant="button">`, same `name`/values as before |
| Text & textarea inputs | Native WP styling in `.acfcs-wrap` (not wrapped by Zidan), except search filter inputs | Filter searches use Zidan `input` with `data-zidan-icon="search"` + `data-zidan-clear`. Other text fields stay native because Zidan's text-field wrapper collapsed label-wrapped inputs. |
| Checkbox `button` variant | Auditor scan checks (rule-group pills) | `<input type="checkbox" data-zidan="checkbox" data-zidan-variant="button" data-zidan-label="…">` inside `.acfcs-check-grid` (wrapper width forced auto in CSS) |
| Checkbox default variant | Generator include/empty/reset, force/overwrite, dequeue, slug checks; Settings reset confirm | `data-zidan="checkbox"` — one-off actions stay checkboxes (not switches) |
| File field `dropzone` | Generator → Import Groups Zip, Import Group JSON | `data-zidan="file" data-zidan-file-variant="dropzone"` with drop title/label |
| Radio group `button` | Theme type, block version, generator image return + strictness, HTML mapper image return, auditor scope, enqueue/dequeue type | `<fieldset data-zidan="radio-group" data-zidan-variant="button">` |
| Number stepper (`stacked`) | Settings scan limit + asset budget, generator WP_Query posts-per-page, PRO options page menu position | `data-zidan="input" data-zidan-stepper="stacked"` |
| Number stepper (`stacked`) | Settings scan-file-limit & asset-budget; auto-applied to `input[type="number"]` | `data-zidan-stepper="stacked"` |
| File field (`button` / `compact`) | JSON imports and Settings import (`#acfcs-settings-file`) | `data-zidan="file"` (`compact` + AJAX upload on Settings import) |

## Not used — deliberately (no matching field / would harm WP admin)

| Repo feature | Why not |
|---|---|
| File upload (dropzone/gallery/avatar, upload API) | Plugin has no file-upload fields; scaffolding writes server-side via WP_Filesystem |
| Phone formatting / country picker | No phone fields |
| Range sliders, date/time pickers | No such fields in admin UI |
| Tags mode (`maxTags`, free text) | No free-form tag entry; deps field is comma-text (converting it would change its submitted format) |
| Card/tile/minimal checkbox & radio skins | Settings/page semantics are clearer as switches/buttons; card skins would blow up dense admin forms |
| Subset builds (select-only etc.) | Full build is required since we use select + checkbox + radio + text together (upstream: subsets are alternatives, not add-ons) |
| Global auto-init on all WP admin | Scoped to `.acfcs-wrap` only; enhancement must never touch other plugins/core screens |

## WordPress specifics
- AJAX endpoint requires `manage_options` + nonce, returns `{items:[{value,label}], total, page, pages}`.
- Settings toggle is sanitized (`enable_zidan`), default on; turning it off removes all CDN enqueues.
- `data-no-zidan` on any wrapper opts a subtree out of enhancement.
