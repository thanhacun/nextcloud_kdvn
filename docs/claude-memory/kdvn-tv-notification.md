---
name: kdvn-tv-notification
description: "Office TV guest-arrival feed in kdvn_visitors: written 2026-12-28, uncommitted, deploy to .247 pending approval"
metadata:
  node_type: memory
  type: project
  originSessionId: e70afdf2-f240-4bb2-b9be-d4e28acf07fe
  modified: 2026-12-30T02:12:20.287Z
---

Nextcloud side of docs/tv-notification-spec.md is written in custom_apps/kdvn_visitors (TvController, TvFeed, AppSettings tv_*, VisitStore::listForTv, admin section, js/admin-3.js, CLAUDE.md entry). NOT committed, NOT deployed, PHP never linted (no php on the Mac).

Decisions (Thanh, 2026-12-28): walk-ins with a host show from `waiting` and vanish on decline; visits with no host (walk-in, delivery) go to the GA/HR "reception area" TV; given name = last word for vi, first word for ja/en. Each Pi-TV has its own IP, so rate limit and brute-force throttle are per Pi.

**Why:** the Pi page (~/pi-signage/welcome, `~/work` session) polls this feed.
**How to apply:** version is still 0.8.0 in info.xml; I proposed reverting to 0.7.0 so deploy needs no occ upgrade or maintenance mode (docker cp + apachectl -k graceful, per docs/deploy-apps.md). Waiting on Thanh's approval for: read-only trusted_proxies check, commit, then push, backup, deploy to .247. Verify wrong key gives 404; unverified OCP calls and the CORS header are listed in the CLAUDE.md entry.
