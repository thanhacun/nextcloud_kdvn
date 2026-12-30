---
name: kdvn-opinion-app
description: kdvn_opinion app (Union box + GD Opinion Box): built, deployed to .247 as 0.3.1 on 2026-12-02; decisions, state and open items
metadata:
  type: project
---

One Nextcloud app `custom_apps/kdvn_opinion`, many boxes (Union box `cong-doan`, vi; General Director box `gd-opinion`, en), each with own wording, topics, reader group, look (plain or green "union"), address `/apps/kdvn_opinion/b/<slug>` (`?embed=1` = no top bar). Replaces the Tally + n8n + JWT "Opinion Box" (n8n workflow YcoFtEaRb6DgvYGz, Tally XxNv1z; emailed the GD). Full state, lessons and open items: `docs/progress.md` (2026-12-02 section), app notes `custom_apps/kdvn_opinion/CLAUDE.md`, design `docs/union-opinion-box/design.md`.

Decided by Thanh: readers = one Nextcloud group per box, admins NOT readers; anonymous rows store no uid and only the date; logged-in submitters; list + status new/in progress/done + note + Excel export; daily no-content Nextcloud notification (no email); no QR in the app (Thanh makes QR with another app; poster with QR and logo is in docs/union-opinion-box/); no retention for now; Vietnamese for the Union box, English for the GD box.

State 2026-12-02: deployed 0.3.1 on .247 (backup 05:18 UTC first). Union box ON with TEST group `opinion-test` (holds test opinions to delete). `Opinion-GD` group (yudai-shinsha) created for the GD box. Local commits 13f8f6f and d12c6f3 (docs) NOT pushed.

**Why:** staff opinions leaked to too many people and could not be anonymous.
**How to apply:** open items before go-live: delete test opinions (through a tool in git, with approval), Union president approves consent wording and real reader group, phone QR/SSO + Excel-in-Excel + first notification tests, GD box + External sites link (Redirect), then deactivate the old n8n workflow and Tally form (ask Thanh). Server work: show commands, wait for approval; ssh kdvn_admin@172.16.10.247. `occ upgrade` can update store apps (it did on 2026-12-02: user_saml, calendar_resource_management, calendar, deck): re-test SSO and room booking. See [[new-macbook-paths]].

Update 2026-12-19: dashboard widget shows whole-row links (no buttons), title and note in ja or vi by user language, order set by app config `widget_order` (now `gd-opinion,cong-doan` on .247; occ config:app:set). Deployed, commit 8165a2f, Thanh confirmed it looks right.
