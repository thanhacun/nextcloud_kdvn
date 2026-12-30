---
name: kdvn-tv-notification
description: "Office TV guest-arrival feed in kdvn_visitors: deployed to .247 on 2026-12-30, all five TVs wired; areas by att-hn department; one shared key"
metadata:
  node_type: memory
  type: project
  originSessionId: e70afdf2-f240-4bb2-b9be-d4e28acf07fe
  modified: 2026-12-30T04:45:00.000Z
---

Nextcloud side of docs/tv-notification-spec.md is DEPLOYED to .247 (commit 9f989cb, kdvn_visitors 0.7.0, 2026-12-30) and tested. Since the same afternoon all five TVs are wired, areas use att-hn department codes (`dept:CODE`), the reception area is tv-01 and a loud guest bell rings on every TV. Not yet seen: a real tablet check-in on the right TVs. Areas, Pi addresses and proxy facts: docs/progress.md, 2026-12-30.

Decisions (Thanh, 2026-12-28): walk-ins with a host show from `waiting` and vanish on decline; visits with no host (walk-in, delivery) go to the GA/HR "reception area" TV; given name = last word for vi, first word for ja/en. Each Pi-TV has its own IP, so rate limit and brute-force throttle are per Pi.

Decision (Thanh, 2026-12-30): ONE shared key for all TVs, no code change.

**Why:** the app stores a single key hash; pressing "Create TV link" replaces it and the TVs with the old key go quiet without an error.
**How to apply:** create all TV areas first, press the button once, then Thanh pastes each area's address into `~/welcome/feed-config.js` (mode 600) on its Pi, kd-tv-03 again too. Never print the key; it is also in the web server access logs.
