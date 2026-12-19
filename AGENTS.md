# AGENTS.md — start here

Read `docs/HANDOFF.md` (rules, environment, structure), then `docs/TASKS.md` (what's done / next).
Test loop: `docs/TESTING.md`. Append every change to `docs/BUILD-LOG.md` and update `docs/TASKS.md` before finishing.

Short version: edit in `D:\Projects\gaps\acf-craftstudio`, lint with Local's PHP 8.3 binary, copy to
`E:\sitepath\app\public\wp-content\plugins\acf-craftstudio`, activate via CLI bootstrap in TESTING.md, verify in browser.
Never deregister core jQuery; always `manage_options` + nonces; escape output by context.
