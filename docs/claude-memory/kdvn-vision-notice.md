---
name: kdvn-vision-notice
description: "kdvn_vision (company vision) and kdvn_notice (thin bar + sticky widgets) decisions of 2026-12-16/17, deploy state on .247, how Thanh likes to work on them"
metadata:
  node_type: memory
  type: project
  originSessionId: a007f9f1-39e7-429d-8491-6886bdf619ef
  modified: 2026-12-16T06:23:40.397Z
---

Board (BOD) wanted the yearly vision, as on Kinden Japan's portal, inside Nextcloud instead of a PDF in an announcement.

- kdvn_vision 0.1.0 deployed to .247 (ssh kdvn_admin@172.16.10.247) on 2026-12-16. Versions 2027 (published), 2026 and 2025 (archived), transcribed from the board's PDFs.
  Readers = everyone except group `Limit`; editors = admins + group `vision_admin` (to be created by hand).
- 2026-12-17: bar + sticky dashboard moved out into a NEW app kdvn_notice (admin-only config). Two keys: admin ticks the app in Notices AND the
  app's own editors switch their item on. Apps answer one event by class name. Deployed 2026-12-16 06:00-06:10 UTC (backup `backup/2026-12-16_06-00`).
  Not yet seen in a browser by Thanh at hand-over: Notices settings page, bar on Collabora/Talk, sticky layouts, opinion widget.
- Later 2026-12-16: sticky order set by admin Position numbers (Vision 1, Opinion 2), forced into every dashboard by an hourly job; users cannot drag or untick sticky widgets
  (kdvn_notice js/lock-2.js, worked on production). css/js are renamed with a -2 suffix whenever users must see a change (cache). Each kdvn_ app folder on .247 has an empty
  `.git` dir so the Overview page stops listing them under "Apps missing compatible version" (a version bump would not help).
- Open: optional "show the bar again to everyone" button;
  "I have read it" tracking and notification on publish were left out on purpose.

**Why:** the BOD asked for it; Thanh wants nothing too complicated.
**How to apply:** Thanh wants a MOCKUP (static HTML, opened in the browser) before building any new UI, then a short design agreement; he is learning macOS
(give shortcuts like Cmd+Shift+R). Details and lessons: docs/progress.md (2026-12-17), custom_apps/kdvn_vision/CLAUDE.md, custom_apps/kdvn_notice/CLAUDE.md.
Related: [[kdvn-opinion-app]], [[new-macbook-paths]].
