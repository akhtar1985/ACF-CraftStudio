# UI design plan (frontend-design skill, 2026-12-13)

Subject: a drafting bench for WordPress theme builders — precision instruments,
code sheets, inspection marks. Audience: developer-admins inside wp-admin.
Job: make dense audit/enqueue data scannable without slowing the tool down.

## Tokens
- Color: Ink `#1B2430`, Cool paper `#F5F6F4`, Blueprint `#2B5CE6` (sparingly, for actions/links),
  Signal amber `#B45309` (warnings), Craft green `#137547` (ok), Hairline `#D8DDE6`, Code sheet `#141C26`.
- Type: system sans (WP-native, zero webfont cost) with a deliberate scale — 30px title / 15px lead / 13px body;
  ui-monospace only for handles, paths and code (data, not decoration).
- Layout: left-aligned, max-width 1240px. Cards lose their soft SaaS shadow and identical radius;
  instead a 3px ink top rule + 6px radius reads as a sheet on the bench. One memorable element:
  the dark code-sheet blocks (generated PHP/JS) framed like printed output with a copy button attached.
- Principles: quiet chrome, one loud surface (code sheets); severity color is information, never decoration;
  visible keyboard focus; prefers-reduced-motion respected; no entrance animation.

## Anti-default review
Rejected: indigo-gradient SaaS cards with uniform 12px radius + soft shadows (previous CSS);
cream/terracotta editorial; near-black + acid accent. Kept WP form controls native so the
plugin feels at home in wp-admin while the code sheets carry the identity.

## Dev bar — dark console (2026-12-18)
`public/assets/dev-bar.css` is a CSS-only redesign; markup and `dev-bar.js` are unchanged.
It is a dark inspector console that floats above the frontend and keeps the plugin's
"precision instrument" feel: one dark surface, quiet borders, clear focus.

- Custom properties on `.acfcs-devbar` (the only variables in the file):
  - `--db-line` `rgba(148,163,184,.2)` — dividers and borders
  - `--db-row` `#152132` — list card fill
  - `--db-text` `#e8eef8` — primary text
  - `--db-muted` `#93a4bc` — notes, labels, inactive tabs
  - `--db-accent` `#4f8cff` — hover and focus outlines
  - `--db-amber` `#f5a623` — status dot in the toggle
- Toggle dock: dark gradient pill, 12px radius, amber dot with soft ring, blue brand
  badge, mono meta text (query count and load time; hidden under 640px), and a chevron
  that turns when the panel opens (`[data-open="1"]`). Border and shadow ease in 0.18s.
- Panel: dark gradient sheet, 14px radius, 1px border plus inner top highlight,
  `width:min(680px,calc(100vw - 28px))`, `max-height:64vh`, styled thin scrollbar.
- Tabs: ghost buttons with muted text; hover lifts to light text; the active tab is
  solid blue `#2b5ce6`. Tabs wrap on small screens.
- Actions: ghost outline copy button that turns blue on hover; copied status uses
  green `#4ade80`.
- Content: small uppercase section labels; paragraphs 12px; lists become a vertical
  grid of card rows (rounded 8px, subtle border, `--db-row` fill); code chips use a
  blue tint with monospace text; the Query tab numbers each row with a CSS counter and
  marks slow queries in light red `#ff9b9b`.
- Tags: `dup` (amber `#b45309`) and `over` (red `#dc2626`) share one pill rule.
- Positions: `.acfcs-devbar--bottom-left` (default), `--bottom-right`, `--top-right`
  (top offset 46px clears the WordPress admin bar).
- Mobile (`max-width:640px`): one media block hides the meta text and
  `--hide-mobile`, and tightens panel padding to 12px.
- Motion: only the toggle chevron and hover colors use transitions; both are removed
  under `prefers-reduced-motion:reduce`. Focus uses a 2px `--db-accent` outline.
- Text never inherits theme styles: `box-sizing:border-box` applies inside the bar,
  buttons inherit the bar font, and base text is 13px/1.5.

## Applied to
`admin/assets/admin.css`, `admin/assets/admin.js` (copy-button placement unchanged),
`public/assets/dev-bar.css`. No markup/PHP changes were needed.
