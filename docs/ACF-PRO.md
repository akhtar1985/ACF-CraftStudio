# ACF PRO Integration Map

Studied from the official ACF PRO repo mirror
(github.com/wordpress-premium/advanced-custom-fields-pro) on 2026-12-14.
**Understanding only** — this plugin ships no ACF PRO code; it generates
user code against the public PRO APIs below. PRO-only code must never be
copied into this plugin (license).

## PRO structure (what lives in pro/)

| File / dir | API / feature |
|---|---|
| `pro/fields/class-acf-field-repeater.php` | Repeater field; loops via `have_rows()`/`get_sub_field()` |
| `pro/fields/class-acf-field-flexible-content.php` | Flexible Content; `get_row_layout()` dispatch |
| `pro/fields/class-acf-field-gallery.php` | Gallery; returns array of images (array/url/id formats) |
| `pro/fields/class-acf-field-clone.php` | Clone field (flattens in generator output) |
| `pro/options-page.php` | `acf_add_options_page()`, `acf_add_options_sub_page()`, `acf_get_options_pages()` |
| `pro/blocks.php` | ACF Blocks pipeline (`acf_block_render_template`, block.json processing) |
| `pro/locations/class-acf-location-options-page.php` | "Options Page" location rule |
| `pro/locations/class-acf-location-block.php` | "Block" location rule |
| `includes/forms/form-front.php` | Front-end forms: `acf_form()` (PRO build) |

## What CraftStudio already does with PRO features

- **Detection**: topbar ACF pill shows "ACF PRO" when `acf_add_options_page`
  exists; an "Options Pages (PRO)" shortcut appears only with PRO active.
- **Generator support**: repeater, flexible (incl. per-layout partials),
  gallery, and clone fields are generated correctly on any install (the
  output is plain PHP). Only *creating* those field types in the ACF admin
  needs PRO.
- **ACF Blocks**: scaffolder emits `acf_register_block_type()` snippets
  (render_template based); on Free these blocks cannot render — Classic
  template part + shortcode is the Free path (verified live 2026-12-14).

## New: snippet generators (built against these APIs)

1. **Options Page / Sub-Page snippet** (ACF Generator page card)
   - Inputs: page title, menu title, menu slug, capability, optional parent slug (`acf_add_options_sub_page`), icon URL/dashicon, menu position, updated message, and redirect toggle.
   - Output: `acf/init`-hooked, `function_exists`-guarded `acf_add_options_page(...)` or `acf_add_options_sub_page(...)`.
   - Pasting into a theme functions.php (or writing to `inc/acfcs-options-page.php`) activates it on PRO sites only. Topbar shortcut dynamically links to the first registered ACF options page (or jumps to this card if none exist).
2. **Front-end Form snippet** (ACF Generator page card)
   - Inputs: target (`new_post`, current post, `options`), field groups
     (keys or `true` for all), submit button text.
   - Output: a two-part snippet — `acf_form_head()` for the top of the
     template (before `get_header()`/output) plus guarded `acf_form( array( 'post_id' => ..., 'field_groups' => ..., 'submit_value' => ... ) )`.
     The `new_post` target also gets `post_type`/`post_status` args.

## Deliberately not built

- No PRO code vendoring or re-implementation of PRO fields.
- No multisite field sync tooling (PRO multisite is a licensing territory;
  document only).
- No front-end form *submission* handling — ACF handles that when the
  generated `acf_form()` snippet runs on a PRO site.
