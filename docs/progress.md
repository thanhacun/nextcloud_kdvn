# Nextcloud stack and apps: status (dated 2026-12-30)

## 2026-12-31: host message, Meeting rooms tab (DEPLOYED 00:25 UTC, commit 735b584, backup backup/kdvn_visitors_before_rooms_tab.tgz); door cards (design only)
- Bug (Thanh): a guest invited on behalf of a colleague: the colleague got no Talk message. Messenger::inviteCreated told only the inviter. Now the host is told too.
- New tab "Meeting rooms" on the Visitors page for every logged-in user, read only (details: custom_apps/kdvn_visitors/CLAUDE.md). New route, so
  `apachectl -k graceful` after the copy. No migration, version stays 0.7.0. js/css renamed visitors-5.js, visitors-4.css.
- Tested on the NUC: php -l (8.3), 11 message checks with stand-ins, 33 checks in headless Chrome with mock data (desktop and phone). NOT tested: real Talk, real
  Nextcloud, real bookings.
- Staff card on the door terminal: belongs in the face hub (services/face_hub, source on the Mac), which already manages the people on the terminal. Checked read-only: the
  terminal has CardInfo (3000 cards, 50 per person, number up to 20 characters) and CaptureCardInfo (reads a card held to it); 74 people, 1 with a card.

## 2026-12-30 (evening): combined room, phone pass, app bookings now reach the room (commits 2076177, 8ae19ba, live on .247)
- Combined room Fuji-Sakura (M01-M02, 20 seats, parts Fuji and Sakura): booking it takes both, and it is refused when either is taken. How it works:
  custom_apps/kdvn_rooms/CLAUDE.md. Decision (Thanh): no own column on the meeting-room page, its bookings show under Fuji and Sakura.
- Rooms are listed by room number (G01, M01, M02). The visitor pass scrolls on phones (tested in Chrome only; iPhone still to try).
- Bug found and fixed: a room booked in Visitors ("Book the room") or on the touch screen never reached the room's calendar, so Calendar could double-book it.
  Bookings made before the fix stay that way: only Guest room, 2026-12-31 09:00. Not yet tried with a real booking on production.
- The weekly Monday 09:00 meeting of do-dang-viet moved from Fuji to Fuji-Sakura (Thanh's request), by script through Nextcloud's scheduling.
- Tested on a throwaway Nextcloud 35.0.4 (sqlite, php -S) on the NUC over real CalDAV: 49 checks. Not a repeatable test suite in this repo.
- Backups in backup/: kdvn_rooms_visitors_before_combined_2026-12-30_1104.tgz, kdvn_visitors_before_roomdelivery_2026-12-30_1123.tgz,
  meeting_mr-viet_before_fuji-sakura_2026-12-30_1123.ics.

## 2026-12-30 (afternoon): TV areas by department, all five TVs wired, guest bell, 21 days (commits 765554c, 1879855, live on .247)
- TV areas use att-hn department codes (`dept:CODE`; groups still work). First sync: 274 people, 106 codes. Reception area = tv-01. Language vi,ja, 5 minutes.
  tv-01 GA/HR/QSA/Procurement/Sales, tv-02 Account, tv-03 PM (BC) and IT, tv-04 Design E, tv-05 Design M. Safety and JP left out on purpose.
- All five Pis have the shared key and answer 200. Guest bell: loud, on all five (repo ~/work/pi-signage, folder doorbell/).
- Room display shows up to 21 working days (`&days=21`).
- Still to check: a real tablet check-in (delivery = tv-01 only; host in IT or PM = tv-01 and tv-03), the daily department sync running by itself.

## 2026-12-30: power outage, .247 down about 13.5 hours
- Power cut in the office on 2026-12-29 (confirmed by Thanh). .247 went off without a clean shutdown at 11:23 UTC (18:23 Vietnam) and was up again on
  2026-12-30 at 00:49 UTC (07:49 Vietnam). All containers came back by themselves; checked: status.php fine, all kdvn apps enabled.
- The nightly backup of 2026-12-29 18:00 UTC was missed. The manual `backup/2026-12-30_04-04` covers it.
- To do: ask IT whether .247 is on a UPS.

## 2026-12-30: wildcard TLS certificate renewed on .247 (it had expired 2026-12-26); Talk messages from kdvn_visitors were failing
- Symptom: the visitors app showed only the Nextcloud bell, no Talk message. Cause: HAProxy (internal-haproxy) served the `*.kinden.com.vn`
  Entrust certificate that expired 2026-12-26 23:59 UTC. nextcloud-app resolves cloud.kinden.com.vn to 172.16.10.247 (extra_hosts), so PHP's own
  call to the Talk API failed with "cURL error 60: certificate has expired" (log: `kdvn_visitors: Talk message to ... failed`). Through Cloudflare
  the site was fine, which hid the problem. The bell is the fallback when Talk fails (Messenger, ArrivalNotifier).
- Fix: new certificate (valid until **2027-06-30**) from `Cert 2027.7z`: `haproxy/certs/cert.pem` = leaf + chain (3 certs) + private key last.
  Old file kept as `haproxy/certs/cert.pem.expired-2026-12-26`. haproxy/certs/ is git-ignored (never commit it). Then
  `docker compose up -d --force-recreate internal-haproxy`.
- Mistake to avoid: the new file was first mode 600 and HAProxy (non-root user) could not read it, so it crash-looped, 503 for about 1 minute
  (about 03:12 to 03:14 UTC). cert.pem must be mode 644 like the old one.
- Checked after: status.php 200 from inside nextcloud-app with TLS verification ok; public URL fine. Talk message confirmed by Thanh on 2026-12-30: it arrives in Talk again.
- Next renewal: **2027-06-30**. Set a reminder for mid-June 2027. Check other users of the expired cert on .247 (notify_push, Collabora callbacks).

## 2026-12-30: TV arrival feed for kdvn_visitors DEPLOYED to .247 and tested on kd-tv-03
- Deployed at commit 9f989cb (TvController, TvFeed, AppSettings tv_*, VisitStore::listForTv, admin section, js/admin-3.js). The version stayed 0.7.0,
  so no `occ upgrade` was needed. Backup first: backup.sh `backup/2026-12-30_04-04`, all five files not empty; `rcb backup` was not run.
  Spec: docs/tv-notification-spec.md. PHP linted with php 8.3 on the NUC (no errors); `node --check` on js/admin-3.js still to do.
- Tested: a wrong key gives 404; a test check-in showed the notice on kd-tv-03, the only TV wired so far.
- Settings at that time: one test area, no reception area. Replaced the same afternoon, see above.
- ONE key for all TVs: the app stores a single tv_key_hash, and each press of "Create TV link" replaces it, so TVs with the old key stop showing notices
  without any error. Decision (Thanh, 2026-12-30): one shared key. Create all areas first, press the button once, then put each area's address in
  `~/welcome/feed-config.js` (mode 600) on its Pi, kd-tv-03 included. Thanh pastes the key himself.
- Pis: kd-tv-01 192.168.100.93, 02 .92, 03 .30 (was 172.16.10.116, DHCP changed), 04 .90, 05 .91. To do: ask IT for DHCP reservations.
- Proxy facts: trusted_proxies = 172.16.10.0/24, 172.18.0.0/16, 127.0.0.1, ::1; forwarded_for_headers = HTTP_X_FORWARDED_FOR, HTTP_X_FORWARDED_PROTO;
  overwriteprotocol = https. A Pi resolves cloud.kinden.com.vn to 113.190.244.118 and 172.16.10.129 (neither is .247). The feed's rate limit is per IP
  and works with the internal route.
- The key is in the URL path, so the web server access logs hold it: keep those logs private.
- Also uncommitted, left out on purpose: monitor/ (AI task monitor, runtime logs and task data), the `.mp4` mockup videos (large; the HTML source
  is in docs/mockups).
- Moving to a new PC: Claude's memory is NOT in git; a copy is in docs/claude-memory/ (copy the files into
  `~/.claude/projects/<project-folder-path-with-dashes>/memory/` on the new machine).

## 2026-12-17: kdvn_vision (company vision), kdvn_notice (thin bar, sticky widgets) and an opinion widget
- kdvn_vision 0.1.0 deployed to .247 on 2026-12-16 (backup `backup/2026-12-16_03-45`, all five files not empty, maintenance mode about 2 min 15 s).
  Yearly versions (2027 published, 2026 and 2025 archived, transcribed from the board's PDFs: read them against the PDFs), full page with
  JA / VI / both switch, one-page A4 print layout, dashboard widget, readers = everyone except group `Limit`, editors = admins + group
  `vision_admin` (create the group by hand). Mockups and the video: docs/mockups/. Commits 75dad14, 84eb273, ef11913 (later: 2025 seed, widget file rename).
- Deploy lessons: `app:disable` + `app:enable` re-reads info.xml without a version bump (a bump forces `occ upgrade`); Nextcloud caches custom_apps
  css/js for about 6 months at the same URL, so after a css/js change users need Cmd+Shift+R (private window to test); `null` initial state is
  rejected ("Invalid widget data" warning), pass an array; a user who opens the full page gets pref kdvn_vision/seen_version and the bar stops for them.
- Decision 2026-12-17: the thin bar and the sticky dashboard do NOT belong in Vision. New app kdvn_notice (admin-only configuration): bar with announcements
  (info / warn / urgent, JA/VI, start and end) and a list of sticky dashboard widgets. Two keys: an admin ticks an app in Administration settings > Notices
  AND that app's own editors switch their item on (Vision editors on the Vision editor page, opinion in Administration settings > Opinion boxes).
  Apps talk to Notices through one event matched by class name (custom_apps/kdvn_notice/lib/Event/CollectNoticeItemsEvent.php).
- (Deployed since: on 2026-12-30 the live kdvn_notice, kdvn_vision and kdvn_opinion were identical to git.) Written, only syntax-linted (php -l in a php:8.3-cli container, node --check): kdvn_notice 0.1.0 (new table kdvn_notice_items),
  the Vision refactor (bar and forcing code removed, NoticeListener, switches), kdvn_opinion widget + NoticeListener + sticky switch.
  Deploy order: backup.sh; git pull; kdvn_notice (cp, chown, app:enable, set bar_enabled=1 and allowed_apps=["kdvn_vision"]); Vision (delete the 5 obsolete files in the
  container, cp, chown, disable/enable, delete the stale ForceWidgetJob row, apachectl graceful); opinion (cp, chown, graceful for the new route).
- Not verified in a browser: the bar position on every app (Collabora, Talk), the Notices settings page, sticky layouts, the opinion widget.

## 2026-12-11: health check of .247, indices added, db shm_size 256mb
- Check (setupchecks, nextcloud.log, `docker compose logs`): Nextcloud 35.0.3 up, cron fine, disk 66% (31 GB free), memory fine.
- Added the 3 missing Tables indices with `occ db:add-missing-indices` (`tables_row_cells_number_cv`, `_datetime_cv`, `_usergroup_cv`);
  setupcheck now shows none missing. No restart, no maintenance mode.
- Postgres ran out of `/dev/shm` once (2026-12-10 20:30 UTC, "could not resize shared memory segment ... No space left on device";
  Docker default is 64 MB). Fix: `shm_size: 256mb` for `db` in docker-compose.override.yml (commit 30af590). Applied 2026-12-11 after
  backup.sh (`backup/2026-12-11_02-46`, all five files not empty, maintenance mode about 2 min) and `rcb backup` (44 snapshots):
  `git pull` and `docker compose up -d db`, about 10 to 30 s of downtime. Checked: `ShmSize=268435456`, status.php, login 302, no errors in the logs.
- Still open from the check:
  1. SMB external storage errors "Storage unauthorized" (about 2100 log errors since 2026-12-04): mount 3 `/vtrm` (172.16.10.77, share
     Public, global credentials; `occ files_external:verify 3` says ok, yet truong-quang-thanh and nguyen-manh still fail) and mount 17
     `/tamada-it` (172.16.10.157, per-user credentials; vu-ngoc-duong fails every day, probably a wrong or expired password: re-enter it in
     Settings, Personal, External storage). Not caused by the move to the Mac: the mounts are server-side.
  2. Task Processing failures and "worker not running" (last run 2026-12-10 10:02 UTC): expected while the Mac Ollama of
     docs/ai-assistant-test.md is off.
  3. About hourly duplicate-key errors in Postgres (`oc_filecache_extended_pkey`, `fs_storage_path_hash`, `previews_file_uniq_idx`), together with
     "user still has unscanned files" (hoang-thanh-bang, truong-quang-thanh) from cron. Harmless race; watch it. If it grows, run
     `occ files:scan --unscanned` in the 18:00 to 22:00 UTC window.
  4. One 503 at 2026-12-10 18:00 UTC (cron, share info); not repeated. The setupcheck also lists "2 database checks failing" (details not read).

## 2026-12-02: kdvn_opinion (opinion boxes) built and deployed to .247; new MacBook
- New MacBook: projects moved from `~/` to `~/work` (nextcloud_kdvn, odoo12, odoo19; the small projects are plain copies in
  `~/work/pc-copy/<name>`, not git repos; `~/collabora`, `~/odoo19-src` are not on the Mac). The Mac has docker, node, gh, ssh but
  no php: lint with `docker run --rm -v "$PWD":/app:ro php:8.4-cli sh -c 'find /app -name "*.php" -print0 | xargs -0 -n1 php -l'`.
- New app `custom_apps/kdvn_opinion` (CLAUDE.md in the folder, design and decisions in docs/union-opinion-box/design.md, mockup,
  poster and the Union's form requirements next to it). One app, many boxes: each box has its own wording, topics, reader group,
  language, look and address `/apps/kdvn_opinion/b/<slug>`. Replaces the Tally + n8n + JWT "Opinion Box" (emailed the GD) and gives the Union
  its own box. Staff choose Anonymous or With name. Anonymous rows store no account and only the date; readers are the members of the
  box's reader group only (Nextcloud admins are NOT readers unless in the group); status new/in progress/done, note, filters, Excel export;
  a daily Nextcloud notification (no content, only a count) to the readers after 08:00 Vietnam time; `?embed=1` for a framed page.
  No QR code in the app: Thanh makes it with another Nextcloud app from the box address.
- Deployed on .247 in steps, 0.1.0 to 0.3.1 (commits a91aebb to 8f565c5). Backup first: backup.sh 05:18 to 05:20 UTC into
  `backup/2026-12-02_05-18` (all five files not empty, maintenance mode 2 min 13 s). 0.1.0 by `app:enable`; 0.2.0 (theme column), 0.3.0 (daily job)
  and 0.3.1 (embed) by `occ upgrade`.
- SIDE EFFECT of the 0.2.0 `occ upgrade`: it updated four store apps without being asked (known behaviour, see deploy-apps.md):
  calendar 6.7.0 to 6.7.1, calendar_resource_management 1.0.0 to 1.1.0, deck 1.19.2 to 1.19.3, user_saml 8.5.0 to 8.6.0. The 0.3.0 and
  0.3.1 upgrades updated none. NOT re-tested yet: SSO login (user_saml) and room booking in the calendar and on a room display
  (calendar_resource_management: its calresources_* tables must stay unchanged, see CLAUDE.md).
- `occ upgrade` also prints "database schema does not match": unexpected index `fs_storage_path_prefix` on oc_filecache and
  `fed_inv_open_email_uniq` on oc_federated_invites. Not looked at yet; probably core or federation, not ours. Was there before 0.2.0? Unknown.
- State on .247 (2026-12-02): box `cong-doan` (Union, Vietnamese, green look) is ON with the TEST reader group `opinion-test`
  (member: truong-quang-thanh), holding test opinions that must be deleted before the Union members test. Box `gd-opinion` (General
  Director, English) was being set up by Thanh: reader group `Opinion-GD` (member: yudai-shinsha, created 2026-12-02), look green,
  External sites entry 6 to be pointed at `/apps/kdvn_opinion/b/gd-opinion` with "Redirect" (or `?embed=1` when framed).
  Check both boxes' settings before the Union and the GD start using them.
- Lessons (also in kdvn_opinion/CLAUDE.md): Nextcloud does not run a migration's postSchemaChange on `occ app:enable` (seed data from app
  code); a page must sit inside `<div id="app-content">` or it cannot scroll; a plain link to a GET route needs `#[NoCSRFRequired]`
  (Excel download gave "CSRF check failed"); a framed Nextcloud page repeats the top bar unless it is rendered without it (`?embed=1`).
- Privacy limits to tell the Union and the GD: anonymous is anonymous from the readers, the app screens and the database, but the web
  server access log still shows that a logged-in user posted to the submit route at a given second; the rate limit counter (5 per hour
  per account per box) lives one hour in Redis, keyed by a hash.
- Old flow still ACTIVE until the new boxes are accepted: n8n workflow "Opinion Box" (id YcoFtEaRb6DgvYGz, emails the GD) and the Tally form
  XxNv1z. Its weakness: the identity token is sent with every submission even for "Without name", and n8n's JWT node uses `decode` (no
  signature check), so a name and email can be forged. Plan: deactivate the workflow and the Tally form after acceptance (needs Thanh's OK).
- Open items for kdvn_opinion:
  1. Delete the test opinions of box `cong-doan` (through a small tool in git, with Thanh's approval, not by hand).
  2. Union president approves the Vietnamese consent wording; HR/legal review; set the real Union reader group in place of `opinion-test`.
  3. Test: non-reader gets 403 on `/opinions`; a QR scan on a logged-out phone returns to the form after SSO; the Excel file opens in Excel;
     the first daily notification arrives (after 08:00 Vietnam time); the embedded or redirected External sites entry looks right.
  4. Not decided: retention (none for now), replies to named submitters (not in version 1), a top-bar entry for readers (INavigationManager unchecked).
  5. Not verified against the stable35 source: IDBConnection/IQueryBuilder calls in BoxStore/ItemStore, IGroupManager::isInGroup/groupExists,
     ICacheFactory::createDistributed, IConfig::getSystemValueString, the NoAdminRequired/NoCSRFRequired attributes. (Checked: the notification,
     background job, IBootstrap, IGroup::searchUsers and IAppConfig int calls.)
- Also still open from this session: the two unexpected-index warnings above, the SSO and room-booking re-checks, and `kdvn_rooms`' SheetWriter
  (copied into kdvn_opinion with a Normal style entry that the rooms copy lacks) still not opened in Excel.

## 2026-11-27: room display hardware, BMS scope with Azbil, HR leavers workflow (n8n)
- Room display hardware: MSI Pro MP165 E6 (16 inch, 1920x1080) plus Raspberry Pi 5, `layout=condensed`, 3 rooms per screen
  fits. Checks, Pi setup steps and what is still open: docs/pi-display-kiosk.md. The same page also fixed the old plan of a
  15-inch screen below.
- BMS scope (Azbil): Azbil proposes dropping the SVC and savic-net G5; the DDC (BTL BACnet device) would send data only
  through the BACnet Service REST API (read only). Consequences for kdvn_sensors, history and alerting, plus the questions to
  send Azbil: end of docs/plan-sensor-display.md. Decision pending, nothing deployed.
- n8n HR sync (workflows live in n8n, notes in ~/n8n/sync-ak-users/PROGRESS.md): 18 overdue leavers (7 Hanoi, 11 HCMC) were
  deactivated in Authentik and disabled in Nextcloud on 2026-11-27 with a new approval-gated bulk workflow, verified by a
  re-read. Step 2 now reports a failed Nextcloud disable instead of marking it done. Nextcloud side effects: 10 accounts
  disabled (5 Database, 5 user_saml). The 8 others never had a Nextcloud account.
- Touch room display (committed 28acea5 and pushed; DEPLOYED to production .247 on 2026-11-27 without a version bump, then
  `apachectl -k graceful` made the new routes work; rollback copy /home/kdvn_admin/backup-kdvn_visitors-20261127; TESTED by Thanh on
  production 2026-11-27: QR booking and face booking (Odoo identify API, key pasted by him) both worked end to end. Then added (not deployed yet): when the face is not recognised after 15 s, or is ambiguous, the screen
  shows "We could not recognise you" with Try again and Use my phone instead (no automatic jump to the QR), and the screen says in
  vi/en/ja that the picture is only used to recognise the person and is not saved (QR: only the booking is saved). Odoo still keeps
  one log row per identify call (time, state, employee, ms; 30 days): HR should know. Still to do: HR
  consent before staff see the camera, the tablet hardware and its https kiosk setup, delete the test bookings, proxy_mode in Odoo): new interactive link `/touch/{key}` in kdvn_visitors, the read-only
  `/display/{key}` is unchanged. Tap Details for a room's meetings, or Book now for 15/30/60 minutes starting now. Nobody types
  a name: the person is PROVEN. Stage 1 (built): QR code on the screen, the phone (Nextcloud login, SSO included) opens
  `/confirm/{nonce}` and taps Confirm, the screen collects a signed single-use ticket (`TouchTicket`, 60 s) and `book` accepts
  nothing but a ticket; the event goes into that person's calendar with the room invited (CalendarBooking), the server re-checks
  the room, 10 bookings per minute per IP. Stage 2 (Nextcloud side built; Odoo side built 2026-11-27, kdvn_face_kiosk 19.0.0.10.0 installed in odoo19_dev, switch OFF, route
  404 until the dev server is restarted; full chain NOT tested; frames 640 px q0.8 once a second, give up after 15 s as Odoo advises): when the page has `data-face-url` (only when "Use face recognition on touch
  screens" is on in Administration settings > Visitors, with the Odoo address and key; the key is stored encrypted, the picture is
  never kept), Book opens the
  camera, posts a frame every 0.5 s and shows "Hello X (3, 2, 1) Cancel"; "Use my phone" falls back to the QR.
  The relay (`TouchController::face` + `FaceRelay`) calls Odoo `POST /kdvn_face/ext/identify` with header `X-KDVN-Key`,
  allowed to reach a private address like Talk; Odoo errors, wrong key or a missing Nextcloud account send the screen to the QR.
  Odoo answers 403 (key, address or switch), 400 bad_image, 429 rate_limit (screen waits), 503 engine; setup in Odoo Face ID menu:
  client with allowed address = the Nextcloud server, "New key" (shown once), "Identify API: switch". The contract: POST form `image` (jpeg), `roomId`, `minutes`,
  `building` -> JSON `state` none | many | unknown | ambiguous | ok, and for ok `name` and `ticket` (= `TouchTicket::issue(uid,
  roomId, minutes, building)`). Odoo returns the employee's user login; the Nextcloud uid is that login without the domain
  part (Thanh, 2026-11-27: same user name in Odoo and Nextcloud), checked with `IUserManager::get()` before the ticket is issued. Own key
  (`touch_key_hash`), created with "Create touch links" in Administration settings > Visitors. Demos with fake data and a cartoon
  avatar instead of a camera (no real faces), plus the harness: ~/room-display-demo/ (room-display-demo.mp4 = read-only board,
  touch-booking-demo.mp4 = touch booking, face then QR). Untested on the real server: routes, the cache (needs a distributed
  cache for tickets, Redis is in the stack), booking into a real calendar, the `requesttoken` header on the confirm page on
  NC 35. Not decided: HR/legal consent for a face camera (Thanh asks HR), the Odoo endpoint (separate task in ~/odoo19_thcn,
  kdvn_face_kiosk is a prototype on odoo19_dev), the touch hardware (a tablet with camera, not the MSI plus Pi). Deploy:
  docs/deploy-apps.md; a new `<version>` means `occ upgrade` (maintenance mode), a copied file without a version change does
  not, but we have not checked whether Nextcloud then picks up the new routes.
- Open: fresh app password for the n8n credential "Cloud (admin)" (401), then drop the personal "Cloud (tqthanh)".

## 2026-11-24: Nextcloud 35.0.3 upgrade COMPLETE, Dropbox backup, backup audit
Status: the upgrade 34.0.6 to 35.0.3 is finished (Thanh did the browser checks: Office, Talk video, group folders, SSO,
tablets and displays). Runbook and rehearsal results: docs/upgrade-35-runbook.md. Short version:
- Production upgraded 34.0.6 to 35.0.3 (image kdvn/nextcloud-app:35 from nextcloud:35.0.3-apache, PHP 8.5.13). Core upgrade
  about 75 s; the upgrade disabled 11 store apps until their 35 releases were installed (assistant, deck, external,
  files_accesscontrol, files_automatedtagging, groupfolders, impersonate, integration_openai, richdocuments, spreed,
  workflow_script); `sharing` is new. kdvn_rooms 0.2.2, kdvn_visitors 0.6.4, kdvn_sensors 0.3.1 declare 30 to 35 (deployed
  on 34 first).
- Outage of about 8 min (01:59 to 02:07 UTC): HAProxy kept the old nextcloud-app IP after the recreate (503 for users).
  Fix applied: `docker restart internal-haproxy`. Proper fix done at 05:01 UTC (commit 8c0e5c0): haproxy.cfg has a
  `resolvers docker` section (127.0.0.11:53) and `resolvers docker init-addr libc,none` on the nextcloud-app, notify and
  harp servers, so HAProxy follows a new container IP by itself; recreated with
  `docker compose up -d --force-recreate internal-haproxy`. Not yet tested by a real recreate of nextcloud-app: after the
  next one still check `curl -s https://cloud.kinden.com.vn/status.php`.
- After the upgrade: `occ db:add-missing-indices` (3 indices) and `occ maintenance:repair --include-expensive` done.
- Talk signaling server (HPB) done 2026-11-24: it runs on the external host `website@128.199.215.193` (a shared server with Odoo and KBM;
  turn.kinden.com.vn), project `~/Projects/talk-hpb` (docker-compose.yml with the image pinned by digest, secrets in
  `talk-secrets.env`, mode 600; old image pins kept as comments in the compose file, `docker-compose.yml.bak-2026-11-24` kept;
  the env backup with the old, leaked secret was deleted after Thanh's successful video call test). Upgraded 2.1.1 to 2.2.0 (aio-talk image of 2026-11-19) and SIGNALING_SECRET
  rotated (twice: the first new value was also printed into a chat by mistake; `occ config:app:set` echoes its value, so
  send its output to /dev/null; never run `occ talk:signaling:list`, it prints the secret). Nextcloud setup check for
  the high-performance backend is green. Rotation recipe: new value from `openssl rand -hex 32` sent over ssh through
  stdin to `talk-secrets.env`, `docker compose up -d` there, then the same value into `spreed signaling_servers` on
  the Nextcloud host (about 45 s without Talk signaling). TURN_SECRET and INTERNAL_SECRET were not rotated.
- Open after the upgrade:
  - notify_push: app 1.4.2 = newest; the push server runs the binary shipped inside the app (also 1.4.2). The self-test
    failed right after the upgrade ("invalid digit found in string") only because it ran during the 8-minute HAProxy outage
    (the push server calls Nextcloud through the public URL via HAProxy and got the HTML 503 page). Re-run at 12:2x UTC after the
    fix: all 6 checks pass. Lesson: run `occ notify_push:self-test` only when the public URL answers.
  - Server info warning "Buffer cache hit ratio 97.3% (aim 99%)": cumulative since the DB started on 2026-11-03; live
    shared_buffers is already 1GB; last 90 s was 100%. The nightly dumps are NOT the cause (oc_filecache had 121M block
    reads vs about 128k per dump). Thanh decided to watch it. If it stays low: snapshot pg_stat_database blks_hit and
    blks_read now and after a night (do NOT run pg_stat_reset(), autovacuum uses those counters), consider pg_stat_statements.
  - SMB mounts: /scan-ho FIXED (below). /vtrm works through the smbclient binary on Linux Samba (`lost+found`
    AccessDenied noise in the log). Why the others fail: 172.16.10.77 is Linux Samba; 192.168.100.4 is a Windows PC that cannot
    answer the share-root stat; 192.168.1.249 (/hcmc-tamada, share Japanese/Tama Ino) and 172.16.10.157 (/tamada-it, share
    Tamada$, folder IT, domain kinden.com.vn) are reachable on 445 but reject logins. /hcmc-tamada: credentials file
    `~/.smb-credentials-hcmc-tamada` exists on .247 but the server answers NT_STATUS_LOGON_FAILURE (4 attempts, stop retrying
    to avoid an account lockout); needs the exact Windows account name and domain from Thanh. /tamada-it: no password, skipped.
  - The Settings hint "The php-smbclient library provides improved compatibility and performance" is expected while the
    `/dev/null` override keeps the PHP extension off (only /vtrm uses SMB code now).
  - Checked 2026-11-24: every store app we had installed has a 35 release (app store API), and `occ setupchecks` shows
    no warnings apart from the items above and "Database configuration" (the cache hit ratio one).
- Backups: backup.sh (2 min, maintenance mode) and stack-back (40 s) both write to the SAME root disk as the live data.
  New: `~/dropbox_uploads/nextcloud` on Thanh's PC pulls the newest backup/ folder daily at 02:00 (Vietnam), zips, age-encrypts
  and uploads to Dropbox `/nextcloud` (Healthchecks ping). From 2026-11-24 the nightly file `nextcloud.tar.zip.age` holds only
  the DB dump, roles, config and themes (about 350 MB); `custom_apps.tar.gz` goes weekly (Sundays) as
  `nextcloud-apps.tar.zip.age` (about 295 MB); `FORCE_APPS=1 ./pull_server.sh` forces it. After a restore from a mid-week file the app
  code can be older than the DB: run `occ app:update --all`. The job lives on Thanh's PC (`~/dropbox_uploads/nextcloud`), not in git. User files (639 GB on the separate disk /dev/sdb1) have no backup
  that Claude could see; Thanh says it is handled. Restore from Dropbox needs the age private key (restore tested once).
- restore.sh fixed: roles (db_globals.sql.gz) are restored before the database dump.
- /scan-ho via a host mount (option D, done 2026-11-24 04:31 UTC): on .247 `cifs-utils` installed, `/etc/fstab` line
  `//192.168.100.4/admin /mnt/scan-ho cifs credentials=/etc/smb-credentials-scan-ho,uid=33,gid=33,file_mode=0660,dir_mode=0770,vers=3.0,noperm,_netdev,nofail`,
  credentials file root-only (the account has an EMPTY password). docker-compose.override.yml binds `/mnt/scan-ho:/mnt/scan-ho:rshared`.
  Nextcloud mount 19 (SMB, broken) was deleted and replaced by mount 20 (Local, datadir /mnt/scan-ho, user truong-quang-thanh,
  filesystem_check_changes 1). Verified: 19 files visible, no errors. Recreate took 13 s including `docker restart internal-haproxy`.
  Optional: add `x-systemd.automount` to the fstab line so the share is retried if the Windows PC was down at boot.
  To do the same for /hcmc-tamada and /tamada-it: create a root-only credentials file per share (Thanh types the password,
  Claude never sees it), fstab line, one more volume line, one recreate.

## 2026-11-20 to 23: BentoPDF and check-in routing in haproxy.cfg (Thanh, other session; committed 2026-11-24)
These edits were made on the server only and committed from there on 2026-11-24 (the running container uses the same file).
Written from the file's own comments and the diff: Thanh please correct if wrong. Server copies before each step:
`haproxy/haproxy.cfg.bak-*` on .247 (untracked).
- `/pdf/` now goes to `bentopdf_backend` = BentoPDF on 172.16.10.57:8084 (client-side PDF tools, built with BASE_URL=/pdf/),
  not to `stirlingpdf_fat_backend` any more (that backend stays defined, unused). Visitors without a Nextcloud login cookie are
  redirected to https://cloud.kinden.com.vn/login.
- `/checkins-hcm/` goes to `checkin_hcm_backend` = 192.168.1.18:3000 (combined viewer+listener, HCM instance with
  ROUTE_PREFIX=/checkins-hcm, host "atthcm"), same login redirect; the backend sets `X-Real-IP` to the client address.
- `checkin_viewer` backend moved from 172.16.10.57:3000 to 172.16.10.198:3000 (check-in cutover of 2026-11-23).

## 2026-11-20: 504 bursts fixed, Nextcloud 34.0.6, Collabora instead of ONLYOFFICE
Details, commands and evidence: docs/previews-and-504.md. Short version:
- Cause of the 504 bursts: ~200 `/core/preview` requests in minutes, each waiting on ONLYOFFICE thumbnails
  (+ no Ghostscript) until Apache hit MaxRequestWorkers 150. Fixed: ghostscript in the image, ONLYOFFICE `preview`
  off, preview providers trimmed, concurrency limits (occ config, not in git).
- Nextcloud is 34.0.6 (the image rebuild pulled it; not rehearsed). calendar_resource_management went 0.12.2 to 1.0.0
  by the app store during the upgrade: room booking still to be re-tested.
- HaRP: image `:release` (0.4.8). Its FRP certificates had expired on 2026-11-07; regenerated (valid to 2040).
- Office editor: Nextcloud now uses Collabora (richdocuments) on 172.16.10.57, image `kdvn/collabora:26.04.6.1.1-jp`
  (project `~/collabora` there). HAProxy `collabora_backend` points to it. ONLYOFFICE app is DISABLED, container
  `onlyoffice` on 172.16.10.57 is STOPPED but kept for rollback (see memory/previews doc). ONLYOFFICE 10.0.0 was
  trialled and stopped: vanilla 10.0.0 is view-only on mobile; Thanh will not use it until the licence is clear.
- Public share links: no switch to force download; a read-only public xlsx opens in Collabora view mode (fast).
- Host cron (UTC; Vietnam = +7): backup.sh 18:00, preview jobs, ClamAV at 20:00/20:30. The old 02:00 job used the
  legacy backup-nextcloud.sh and wrote CRLF-corrupted dumps; replaced.

## Versions
- UPDATE 2026-11-20: production now runs Nextcloud 34.0.6 (see docs/previews-and-504.md).
- Production ran Nextcloud 34.0.5 (checked on the server 2026-10-26: not in maintenance
  mode, no DB upgrade pending). The image history shows 32.0.15, then 33, then 34, all
  built on 2026-10-23. Earlier note said "from 32.0.3"; the upgrade date is therefore
  about 2026-10-23 (Thanh: confirm).
- UPDATE 2026-11-24: production runs Nextcloud 35.0.3 (34.0.5 to 34.0.6 to 35.0.3). Upgrade plan of Thanh (2026-11-13) is
  done: one major at a time, rehearsed on a test server (172.16.10.57, now deleted), fresh backup before. The SMB problem
  was NOT fixed by the 35 image (same Samba 4.22.11); worked around with a host mount for /scan-ho, see above.
- Calendar Resource Management: 0.12.2 installed (checked 2026-10-26). 1.0.0-rc.2 is the
  release for Nextcloud 34 (its tables are unchanged from 0.12.2); upgrading it is TODO.
- Custom image in use: nextcloud-app runs kdvn/nextcloud-app:35, built from
  Dockerfile/nextcloud-app/Dockerfile via docker-compose.override.yml (NC_TAG 35.0.3-apache, an exact tag on purpose).
  Base docker-compose.yml still says nextcloud:32.0.15, which the override replaces (still to be cleaned up). A
  recreate of nextcloud-app still needs a fresh backup. The 34, 33 and 32.0.15 images are still on .247 (34 = rollback).
- Apps as found on the server on 2026-10-26 (since upgraded, see next item): kdvn_rooms 0.1.3 and kdvn_visitors
  0.4.6, both declaring Nextcloud 30 to 34. Whether the 0.4.1 to 0.4.6 features work
  (readable room names, auto check-out, newest-first lists, readable errors, reception-office
  setting, display layouts) is not tested yet: see Phase 1 tests.
- Apps as of 0.5.2 / 0.2.0 (superseded by 0.6.0 / 0.2.1 below, deployed 2026-10-31):
  - kdvn_rooms 0.2.0: admins and the kdvn_visitors reception group can manage rooms (top-bar
    page plus every API call, via Service/Access.php). Delegating the old admin settings page
    to a group no longer grants API access. Needs the reception_group setting of kdvn_visitors.
  - kdvn_visitors 0.5.2: walk-in form with required-field marks and a purpose drop-down; accent-
    insensitive host search (needs PHP `intl`, present in production); phone layout of the staff
    page; Talk message to the inviter; the Talk reception account is searchable as a host;
    "guest comes early" display message (0.4.x); External sites icons for the mobile app.
  - Deployed, but not yet tested by Claude on the live server (Thanh's Phase 1 tests pending). Open: whether Visitors opens
    inside the Nextcloud mobile app without a new login (test on one phone).
- Earlier checks by Claude were only lint, API checks against stable32/34 and replayed
  scenarios with Sabre VObject; nothing was verified on a live server by Claude.

## Open items
- SECURITY: the old n8n workflow Booking_Rooms.json exposed an API token and had SQL
  injection. Revoke the token, deactivate the webhook, remove or limit the "NC Readonly"
  database user. TODO: confirm done. Never copy that file's contents into git.
- Reverse proxy: check trusted_proxies and forwarded_for_headers in config.php behind
  internal-haproxy and Cloudflare (rate limits need real client IPs). TODO: confirm set.
- Maintenance window: TODO: confirm.
- The meeting room that could not be booked: see custom_apps/kdvn_rooms/CLAUDE.md pitfalls.
- After deploying 0.4.5: untick every office except head office under Visitor reception and
  save (until saved, all offices count).
- Retention and consent wording with HR/legal. IT contact in the reception plan.
- Test plan Phase 1 not run yet (Thanh is starting careful testing).
- Collabora (2026-11-20): test two users on one file and editing on a phone; check the CODE (Development Edition)
  licence terms for ~430 users (Thanh does this); Windows Japanese font names (MS Mincho, MS Gothic, Meiryo, Yu *)
  still fall back to Noto Sans SC (Chinese glyph shapes); fonts uploaded in the Office app work (remote_font_config).
- Re-test room booking after calendar_resource_management 1.0.0 (tables calresources_* must stay unchanged).
- Check the first runs of the new crons: ~/logs/nextcloud-backup.log (backup.sh, maintenance mode ~3 min at 01:00 VN)
  and ~/logs/preview-generate-all.log (one-time, 2026-11-20 18:30 UTC).
- Port 9980 on 172.16.10.57 is open to the LAN. A DOCKER-USER rule failed once and caused an outage: retry only with a
  self-undoing command (docs/previews-and-504.md).
- Setup checks still open: missing DB indices (`occ db:add-missing-indices`), Talk expensive repair steps. ExApp
  test-deploy fails to enable (old frpc cert; test app only). Unused: ONLYOFFICE container/image/volumes and the
  `/onlyoffice/` HAProxy route (503 while stopped): remove when the rollback is no longer needed.
- Not decided: large-file upload block (Flow rule with files_accesscontrol: untested); default quota is 5 GB.
- Direct login block (done 2026-11-20, commit 5ebfed0): haproxy.cfg denies `/login?direct=1` and POST `/login` unless the
  request comes from the front HAProxy (172.16.10.129) and the last X-Forwarded-For entry is 192.168.100.38 (admin
  desktop). Break-glass = local `admin` (password + TOTP; disabled in Authentik on purpose). From the desktop the name
  must resolve to 172.16.10.129 (hosts entry, browser restart, secure DNS off), because via the public name the office
  appears as 101.99.23.25 (hairpin NAT). Rollback: haproxy/haproxy.cfg.bak-2026-11-20 on the server, then recreate
  internal-haproxy. Open: remove the temporary hosts line when not needed; ask the colleague who manages the front
  HAProxy about passing the real client IP (X-Real-IP is overwritten here with the front's address, so rate limits
  and brute-force protection see one IP; see the reverse proxy item above); decide whether to allow more admin IPs;
  WebDAV/desktop clients with real passwords are not blocked.
- Group clean-up (started 2026-11-20): make Authentik the single source of truth for all `SAML_*` groups. SSO is not
  enforced yet (mixed SSO and local logins; 339 Database vs 88 user_saml users), and user_saml only syncs groups when a
  user logs in via SSO, so Nextcloud groups drift. Example: `SAML_Japanese` had 22 members (5 disabled, UI shows 17)
  vs 8 in Authentik; yusuke-tamada added in Authentik on 2026-11-20 (needs a fresh SSO login to sync). Needs, per
  group: Authentik member list (usernames) to diff against `occ group:list`; then decide per extra member (add in
  Authentik or remove with `occ group:removeuser`, backup first). Also decide: enforce SSO-only, and whether groups
  used for access (shares, group folders, Talk) should be plain Nextcloud groups instead of `SAML_*`. Check the
  `Tamada` uid (possible duplicate of yusuke-tamada) and `Japanese HAN` (12 members) vs `SAML_Japanese`.

## SMB external storage broken after the 34 image (found 2026-11-13)
Status 2026-11-13: workaround applied on the server (PHP smbclient extension off). /vtrm works again.
/scan-ho (mount 19) still fails and waits for a decision (see "Open decision" below).

- Symptom: after the upgrade every SMB/CIFS external storage failed (`occ files_external:verify <id>`
  printed `Bad SMB2 (sign_algo_id=N) signature for message`, with an all-zero signature in the first
  dump). The edit form in the web UI has no Save button; the blue "Edit" button at the bottom is it.
  Everything can be done with `occ files_external:*` (list, config, option, applicable, verify,
  create, delete, export, import).
- Cause found: the image is now Debian 13 with Samba 4.22.11 (libsmbclient, smbclient) and PECL
  `smbclient` 1.2.0dev. Nextcloud's SMB library (icewind/smb, `Native/NativeState.php` line 111) always
  sets `SMBCLIENT_OPT_ENCRYPT_LEVEL` to `SMBCLIENT_ENCRYPTLEVEL_REQUEST`. A small PHP test against
  192.168.100.4 gave: encrypt NONE works, REQUEST fails, REQUIRE fails (errno 13). The `smbclient`
  command line works on the same share with the same login. So it is not the servers, the
  credentials, the mount config, nor the signing algorithm.
- Dead ends (do not repeat): re-entering the password, deleting and recreating the mount,
  `client smb3 signing algorithms = AES-128-CMAC HMAC-SHA256` in a mounted /etc/samba/smb.conf (error
  then showed sign_algo_id=1 but still failed), Samba debug log level 3 (nothing useful), capping the
  protocol (PHP test with encryption REQUEST and max protocol SMB3_02, SMB3_00 and SMB2_10: all fail,
  so a `client max protocol` in smb.conf cannot fix it). An smb.conf setting cannot override the
  encryption level that the extension sets through its API.
- Workaround, applied 2026-11-13 (docker-compose.override.yml, commit 35155d2): an empty file is
  bind-mounted over `/usr/local/etc/php/conf.d/docker-php-ext-smbclient.ini`. Without the PHP extension
  Nextcloud uses the `smbclient` binary, which asks for no encryption (`Wrapped/Server.php` only passes
  min/max protocol). Check: `php -m | grep -i smbclient` prints nothing, `which smbclient` prints
  /usr/bin/smbclient. The Settings page now shows "The php-smbclient library provides improved
  compatibility and performance": expected. Slower, and it affects every SMB mount. Remove the line when
  the extension works again.
- Results after the workaround: /vtrm (mount 3) is green in the UI. /scan-ho (mount 19) fails:
  `verify` says `NT_STATUS_OBJECT_NAME_INVALID for /` and the Files app shows "External mount error".
  Reason: the command-line backend cannot stat the root of that Windows share (`stat('')` and `stat('/')`
  fail; listing the share works, 29 entries). Plain `smbclient -c 'allinfo ...'` on the root gives
  `NT_STATUS_OBJECT_NAME_NOT_FOUND getting alt name for \` or INVALID for `.`, so no other spelling
  helps. The share root is a flat scan folder (PDFs only, no subfolders), so a Remote subfolder on the
  same share is not possible.
- SMB mounts (ids from `occ files_external:list`): 19 /scan-ho (Thanh's own test mount, keep), 3 /vtrm
  (works now), 6 /hcmc-tamada and 17 /tamada-it (HCMC server, skipped by Thanh, not re-checked; they
  returned an empty message before the workaround). 15 was a duplicate of 19 and is deleted. Mount 4
  /kdvn_db is Local storage, not SMB, and did not work before the upgrade either: ignore.

### Open decision: /scan-ho (waiting for answers from the Windows PC at 192.168.100.4)
Questions to ask: (1) the local path of the "Admin" share on that PC (for example D:\Scan); (2) whether the
account used (tqhanh) is an administrator on that PC (needed for C$).
- A. Windows side: share the parent folder (or use C$ if admin), then `occ files_external:config 19 share
  <share>` and `... root <path to the scan folder>`. The mount root becomes a normal subfolder, so no share
  root is stat'd. No downtime, reversible. Not proven yet: first test that `stat` of a real subfolder works
  through the command-line backend (read-only PHP script with `Icewind\SMB\ServerFactory`, as used on
  2026-11-13). With C$ Nextcloud gets admin access to that drive (Remote subfolder limits what is shown).
- D. Host mount: mount the share on the Docker host with the kernel CIFS client (it handles encryption)
  and bind it into nextcloud-app as local storage, like /kdvn_db. Host-level change plus a volume line in the
  override: recreate of nextcloud-app (backup, approval, downtime).
- B. Fix the image on the 35 upgrade: try another PECL `smbclient` version (1.2.0dev may be at fault, not
  sure) or another Samba version, rehearsed on the test server (restore.sh) first, then remove the
  /dev/null line. Needs backup, approval and downtime for everyone.

### Re-test on the 35 image (and whenever the Samba version changes)
Password typed at the prompt, nothing stored. Needs `read -rs` in bash, not sh. The extension is off in the
container while the workaround is in the override, so load it for the test with `-d extension=smbclient.so`
(or remove the /dev/null line first):
```
read -rs -p "Password: " SMBP; echo; export SMBP
docker exec -i -u www-data -e SMBP nextcloud-app php -d extension=smbclient.so 2>&1 <<'EOF2'
<?php
foreach (['NONE'=>SMBCLIENT_ENCRYPTLEVEL_NONE,'REQUEST'=>SMBCLIENT_ENCRYPTLEVEL_REQUEST] as $n=>$l) {
    $s = smbclient_state_new();
    smbclient_option_set($s, SMBCLIENT_OPT_AUTO_ANONYMOUS_LOGIN, false);
    smbclient_option_set($s, SMBCLIENT_OPT_ENCRYPT_LEVEL, $l);
    smbclient_state_init($s, 'WORKGROUP', '<user>', getenv('SMBP'));
    $d = @smbclient_opendir($s, 'smb://<host>/<share>');
    echo "encrypt=$n => ".($d ? 'OK' : 'FAIL errno='.smbclient_state_errno($s)).PHP_EOL;
}
EOF2
unset SMBP
```
If REQUEST works on the new image, remove the /dev/null line from the override and verify every SMB mount.
If not, fix it in the Dockerfile (nextcloud-app), rehearsed on the test server first. Do not edit vendored
PHP inside the container. To read the real error behind an empty `verify` message, the log is
/mnt/ncdata/nextcloud.log (`occ log:file`); `/var/www/html/data/nextcloud.log` is an old file.

## Offices (kdvn_visitors 0.6.0, kdvn_rooms 0.2.1): deployed 2026-10-31
- Deployed to production on 2026-10-31 (backup.sh at 11:06, files copied with docker cp, `occ upgrade`
  successful, migration added building_id; 16 of 31 old visits got an office from their room).
  Thanh's first checks: "so far so good". Full Phase 1 and cross-office tests still to do.
- Each visit has an office (building). Per-office reception group, Talk "Reception desk" conversation
  and tablet link; reception sees only its own office's guests; anyone can invite to any office
  (new Office field). Reception desk also gets a Talk message when an invited guest arrives.
- The Talk sender is now a bot account (hidden from the host search); more service accounts can be
  hidden by group. The 0.5.2 "reception account is searchable" behaviour is gone.
- Settings to finish in Administration settings > Visitors (see docs/deploy-apps.md step 6): office
  reception groups, hidden groups, a tablet link per office (the old link works as "no office").
- Not tested by Claude on the live server; the 15 old visits without an office are open to every reception.

## Office sensors (kdvn_sensors 0.2.0, kdvn_visitors 0.6.2): deployed 2026-11-14 and 2026-11-15
- kdvn_sensors: public display page (secret link, `&building=ID`, `&lang`, `&theme`) with one block per sensor, and an
  admin page: data source (Off or Mock), a list of sensors, default thresholds, display link. A sensor has a name, an
  office (a Calendar Resource Management building, read-only from calresources_buildings), the metrics it measures,
  a point name at the source, "show on the room display" and optional own thresholds (e.g. server room). At HO the
  plan is "Office area" and "Server room"; other offices follow by adding rows. With no list saved, one implicit sensor
  "Office" is shown.
- kdvn_visitors: `&sensors=1` on a room display link (tick "Show the indoor sensor strip" in the Room displays link
  builder) shows the header strip with that screen's office sensors that have "show on the room display".
- Deployed in two steps (0.1.0/0.6.1 on 2026-11-14, 0.2.0/0.6.2 on 2026-11-15). Thanh confirmed "it worked" and "so far so
  good". Each version bump needed `occ upgrade`, which also updated store apps (forms, memories, nc_gantt, notes,
  passwords, spreed 24.0.8, then nc_gantt 2.5.0). The list before the second upgrade is in
  /tmp/apps-before-sensors-0.2.txt on the server (may be lost on reboot).
- The sensor values are still MOCK (fake). Do not show `&sensors=1` on a screen staff will see, and do not describe
  the Mock source as real, until the supplier provider exists.
- Supplier (Azbil) answered on 2026-11-19: see docs/plan-sensor-display.md section 7 (REST GET /api/points/values,
  X-API-Key header, one sensor per room, no rate limit, NA when offline or stale). Still open: IP, port, HTTP or
  HTTPS, the point list (comes with the budget). Not built: weather fallback.
- TODO: check that Talk Reception desk messages still arrive after Talk updated to 24.0.8.

- kdvn_sensors 0.3.0 (code written 2026-11-19, NOT deployed, not tested against the real service): supplier provider
  from the sample JSON, admin fields, point names per metric, optional fan mark, CO2 default bands 600/1000 from the
  Azbil diagram E-14. Parser unit-tested with the sample (17 checks). Deploy notes: docs/deploy-apps.md (needs
  `allow_local_remote_servers`, a firewall rule, `occ upgrade`). The fan is controlled by Azbil's DDC, not Nextcloud.
  Questions to send Azbil: end of docs/plan-sensor-display.md.
- (2026-11-25) Azbil proposes dropping SVC and savic-net G5 (DDC data via the BACnet Service only). Impact on kdvn_sensors,
  history and alerting, and the new questions for Azbil: end of docs/plan-sensor-display.md. Decision pending.

## Hardware plan
- Reception tablet: iPad 10th generation or newer (or Galaxy Tab A9+ with Fully Kiosk).
- Room display: MSI Pro MP165 E6 (16 inch, 1920x1080, chosen 2026-11-27) as plain monitor plus Raspberry Pi 5 2 GB running
  Chromium kiosk with `layout=condensed` (setup: docs/pi-display-kiosk.md).

## Next
- (2026-11-20) Finish the Collabora checks above, then decide what to do with the stopped ONLYOFFICE.
- SMB external storage: workaround applied; /scan-ho waits for the answers from the Windows PC (see "Open
  decision" in the SMB section), then re-test on the 35 image.
- Indoor sensors: waiting for the supplier answers (docs/plan-sensor-display.md section 6), then write the
  supplier provider. Meanwhile keep `&sensors=1` off staff-facing screens (mock values).
- Re-run the quick re-test of the apps on 34 (docs/deploy-apps.md step 6) and note the result.
- kdvn_visitors 0.6.0 and kdvn_rooms 0.2.1 are deployed: run Phase 1 tests, set reception offices, then a go-live dry run on site before the office
  move.

## Visitors 0.6.3: tablet name search ranking (deployed 2026-11-15)
- Thanh could not find his own name ("Truong Quang Thanh") by typing "Thanh": results were capped at 8, sorted
  alphabetically among equal scores, and nothing said more people matched.
- Fix (`StaffDirectory::score()`): the LAST word of the name ranks first (Vietnamese given name; Japanese staff are
  stored "Given Family" and searched by family name, also the last word), then a word start, then anywhere.
- The tablet shows "More people match, type another word of the name" when there are more than 8 matches
  (`more` flag from `KioskController::hosts`, text in kiosk.js in vi/en/ja).
- Deployed 2026-11-15: backup.sh (14:01) and stack-back snapshot first, then git pull, docker cp, chown, `occ upgrade`
  (no store apps updated this time). Still to do: hard-refresh the iPad and test "Thanh". The reception invite search
  (`VisitApiController`, limit 8) is unchanged.

## Before upgrading to Nextcloud 35: PHP `intl` and Visitors name search
- Visitors 0.5.0 (`custom_apps/kdvn_visitors/lib/Service/StaffDirectory.php`) ignores accents in
  the "Who are you visiting?" search. It uses PHP's `intl` Transliterator when present, and falls
  back to a Vietnamese letter table when not.
- The PHP on the dev machine has no `intl`, so only the fallback was tested here. Thanh checked
  production on 2026-10-27: `intl` IS installed in nextcloud-app, so the full transliterator is
  used. Re-check the same way after the image change for 35:
  `docker exec -u www-data nextcloud-app php -m | grep -i intl`
- If `intl` is ever missing: the fallback covers Vietnamese only (other accents, e.g. Japanese romaji
  or "ü", are not folded). Install `intl` through the Dockerfile (nextcloud-app image), which
  needs a rebuild and recreate of nextcloud-app, so take a fresh backup first (CLAUDE.md).
- On the 35 upgrade: check the Nextcloud 35 admin manual for its PHP version and required
  extensions, make sure `intl` is on the list for the new image, and re-test the walk-in host
  search with "nguyen van a" against a user named "Nguyễn Văn A".
- SMB external storage: on the 35 image check the Samba version (`docker exec nextcloud-app smbclient
  --version`) and run the encryption re-test from the SMB section above.
- Also re-check the OCP calls added in 0.5.0 against stable35:
  `IUserManager::searchDisplayName('')` (empty pattern = all users) and `ICacheFactory`.

## Cowork-only files to export into docs/
- "Visitors and Meeting Rooms: Test and Upgrade Plan" (test cases R1-R12, V, T, W, P, C, D,
  J, S, upgrade rehearsal, production runbook, reception contingency plan)
- claude_incident-2026-10-15-talk-hpb-invalid-token.md
- claude_authentik-migration-runbook.md
- claude_sitepin-app-design.md (SitePin app design, not built)
- KDVN_Logo_cropped.png (the Dockerfile is exported already)


## 2026-11-28: tablet second tab, rooms moved to Settings with Excel import (deployed to .247, eb6d14b)
- kdvn_visitors: optional second tab on the reception tablet (default name "Book a room"), framed inside the kiosk page because
  the iPad is in kiosk mode. Admin: Visitors settings > Second tab. Tested in a browser harness (tab switch, frame not reloaded,
  return to Visitors). No route change: file copy only.
- kdvn_rooms 0.3.0: top-bar entry and page removed (only Administration settings > Meeting rooms; non-admin reception staff need
  Administration privileges delegation). New: Import from Excel (.xlsx/.csv) with template download and a preview. New routes:
  deploy needs `apachectl -k graceful` (see deploy-apps.md). Importer logic tested on a real openpyxl file; SheetWriter (template) not
  yet tested because the local PHP lacks zip: open the downloaded template in Excel after deploy.
- Deployed 2026-11-28 (rooms 0.3.0 via occ upgrade, apachectl graceful; backups ~/backup-kdvn_{rooms,visitors}-20261128 on .247). The tablet's second tab looked dead on a
  device with cached old css; fixed by inline layer styles (see deploy-apps.md cache gotcha). Excel template download still to be checked in Excel.

## 2026-11-28: kdvn_directory 0.1.0, staff directory (deployed to .247, cb68bb0)
- Why: NC users cannot see members of the groups they belong to (normal Nextcloud behaviour; the auto-created group Teams are
  hidden too). Read-only app: Administration settings > Directory, tick groups to list, optional label, "Denied" groups
  (Limit = temporary/guest users) get 403. Disabled accounts are never listed. No migration, no occ upgrade.
- Deployed by git pull + docker cp + app:enable, no maintenance mode. Tested by Thanh: works.
- Data found the same day: SAML_Japanese has 21 members, 5 disabled (never logged in); Okudaira and Mizobata are in
  "Japanese HAN" but not in SAML_Japanese. Fix in Authentik (add the two, remove the 5), then 18 active. Not done yet.
- Open: list SAML_Japanese and other real department groups in the directory; check why the HR sync leaves disabled users in groups.
- Team folder facts (2026-11-28): "1. Construction" is 3.55 GiB of 5 GB, "IT Store" 105 GB unlimited quota.

## 2026-11-29: reception tablet second tab, one button per screen (deployed to .247, 8035d4f)
- Thanh's feedback on the "Book a room" tab: the label must match the language of the framed page, and two buttons took header space.
- kdvn_visitors kiosk.js: the framed page's language is its `?lang=` (English when absent); the button labels follow it, a custom
  "Tab name" only applies on the visitor screen. One button per screen: visitor screen shows only "Book a room"; the framed page
  shows only a small "‹ Visitors" back button.
- Own display page (same origin) is opened with `&embed=1`; display.js then draws the back button inside its own header
  (between logo and sensors/clock, so `&sensors=1` is not covered) and tells the tablet with postMessage `{kdvnBack:true}`.
  A tab address on another site gets a floating button over the frame's header line instead.
- Deploy: git pull + docker cp of js/kiosk.js, js/display.js, css/kiosk.css; no version bump, no occ upgrade. Devices need
  site data cleared (6-month cache gotcha, deploy-apps.md). Not yet seen on the real iPad; checked with `node --check` only.
- Open: test on the iPad with and without `&sensors=1`, in vi/en/ja.

- 2026-12-16 (evening, DEPLOYED to .247 08:57 UTC, commits d0acd8b and 49dd0b8, rollback copy /home/kdvn_admin/rollback-20261216-0857; graceful restart done): kdvn_visitors guest pass restyled like the "Visitor card" mockup (option D); name tag QR as a room-booking
  fallback on the touch screen (face, tag, phone in that order; mockup docs/mockups/kdvn_visitors-badge-mockup.html, Odoo prompt
  docs/odoo-badge-token-prompt.md). Nextcloud side written and tested in headless Chrome with a fake camera and mock answers (valid tag, refused tag,
  foreign QR, tag only, face and tag together, face answering late, server error): one booking each time, no request for a foreign QR. NOT tested:
  PHP at run time (only `php -l`), the real Odoo endpoint (does not exist yet), a real camera and a printed tag, the Talk message.
  kdvn_notice: sticky widgets locked (lock-2.js, checkbox disabled in Customize; worked on production), admin-2.js renamed (cache). Visitors admin
  and pass files renamed for the cache. The `.git` marker directory in each kdvn_ app folder on .247 (created by hand 2026-12-16 with approval)
  hides the apps from the "Apps missing compatible version" list; see docs/deploy-apps.md. Deploy of all of this: pending Thanh's word; new route
  touch#badge needs `apachectl -k graceful` after the copy (as on 2026-11-27).
  Result 2026-12-16 late: Thanh tested the name tag QR end to end against the Odoo demo (thcn-demo, https://demo-odoo19.kinden.com.vn, module
  kdvn_badge_scan 19.0.0.1.0, tag token `KDVN1.<token>`, API POST /kdvn_face/ext/badge): worked well. The Visitors `face_url` on .247 now points at the demo
  Odoo; `badge_enabled` was switched on by Thanh for the test. Production decision for tags in Odoo 12 (kderp_employee_card still prints the Badge ID as QR) is open.
  Known limit: Odoo counts 10 unknown answers per minute per client = all screens together. Pass look not yet checked live on a phone; Vision print not checked in Nextcloud.
- 2026-12-16 night: kdvn_visitors "Delivery and service" button (part A) DEPLOYED to .247 (commit ebac4da, no version bump, rollback copy
  /home/kdvn_admin/rollback-20261216-1445): third choice on the reception tablet for post / delivery, suppliers, technicians, building services; company chips
  set in Administration settings > Visitors (appconfig service_companies), off by default (kiosk_service); stored as a walk-in with the mark "📦 ". Thanh: "Look good".
- 2026-12-16: kdvn_visitors REGULARS CARD (part B) DEPLOYED 15:21 UTC, commit 9ebdea6, version 0.7.0 (backup backup/2026-12-16_15-18, rollback ~/rollback-20261216-1521; `occ upgrade` also updated assistant 4.3.0, contacts 8.10.2, externalportal 3.1.0, memories 11.1.5). Checked after deploy: status.php, table created, routes, anonymous 401, wrong key 403, Housekeeping run, no kdvn errors.
  New table oc_kdvnv_regulars (migration Version000700Date20261216000000: name, company, kind, building_id, token_hash, token_enc, valid_until, status, created_by,
  last_used_at, ended_at). Reception tab "Regular visitors" on the Visitors page: add (name, company, kind, office, valid until, max 5 years), Print card (54 x 86 mm,
  /api/regulars/{id}/card, QR text `KDVNR1.<32 chars>`, different prefix from the staff tag KDVN1.), Withdraw (works at once, no sync). Tablet: the existing QR scan screen
  accepts the card (KioskController::checkIn / checkOut route texts starting KDVNR1. to RegularService): creates a checked-in visit (purpose mark "🔁 ", end_at = now so the
  usual auto check-out applies), tells the Reception desk conversation (rc_regular), a second scan while the visit is open adds nothing, scanning at "Leaving?" checks out.
  Unknown code = throttled not_found; withdrawn or expired = card_invalid message. Housekeeping deletes cards that ended more than the retention period ago.
  Tested before deploy: php -l, node --check, 29 PHP logic checks with in-memory stand-ins (scratchpad regtest.php), tablet result screens in headless Chrome, card page render with QR.
- 2026-12-17 morning: Part B bug: "Print card" opened /api/regulars/1/card but the route was /regulars/{id}/card (404 in Thanh's browser; my PHP tests called the controller directly). Fixed (route under /api).
  Part 3 DEPLOYED with it: walk-in form button "Fill in from a contact QR" (vCard / MECARD read in the browser into name, company, phone only; the guest still ticks consent; no server change; kiosk-3.js / kiosk-3.css). Commit cdf4783, rollback ~/rollback-20261217-0137, graceful restart only (no upgrade). Thanh's own name-card QR filled the form on the real iPad: WORKS.
  Dense card QR on the real iPad: a TEST card picture (fake code, same length) was read by the tablet camera (contact screen said "not a contact", pass screen said "card not found"), so camera and card format are fine.
  OPEN: the first real card (id 1, "Anh Giao Liên") was not recognised on the tablet and last_used_at is still empty. Likely cause not found yet (the card was probably shown too small on a screen). Next: Thanh scans the real card on "Tôi có thẻ khách" with the card zoomed or printed. If it answers "not found", compare token hash on .247 with a yes/no check that never prints the token (show the command first, wait for approval). Also not yet tested: real printer, Talk message rc_regular, desk tab list after a scan, Part A on production (switch kiosk_service on).
- 2026-12-17: "Who is it for?" picker on the Delivery and service screen WRITTEN (kiosk-4.js, shared hostPicker with the walk-in form; no server change, the service route already took hostUid). Tested in headless Chrome with a mock server. NOT committed, NOT deployed.
- 2026-12-17: regular card PRINT FIX written (Thanh's print preview showed A4 with a small card, no amber band, invisible foot): @page was inside @media print (ignored) -> top level; print-color-adjust: exact for band and foot; <header>/<footer> elements replaced by divs; QR 30 -> 36 mm; css renamed regular-card-2.css. Checked: headless Chrome PDF with Background graphics OFF = one page 54 x 86 mm, band and foot kept. NOT committed, NOT deployed.
- 2026-12-17 later: regular card print fix 2 WRITTEN (4ddd47d was not enough). Thanh's Chrome dialog (paper A4, margins Default, scale Custom 70, headers on) showed Chrome DOES honour @page 54 x 86 mm as a page box inside the A4 sheet, but my print rules gave html/body a fixed size and left the dark theme background, so a dark block appeared and the card was offset; my earlier headless PDF test forced preferCSSPageSize, which the real dialog does not. Now: white page, auto height, card at 54 x 86 mm with a hairline, css regular-card-3.css. Checked in headless Chrome as A4 with 10 mm margins in dark colour scheme: card 54 x 86 mm centred, white background, band and foot kept. NOT committed, NOT deployed. Tell the user: Scale Default (100), Headers and footers off, Background graphics on, then cut out.
- 2026-12-17 later: regular card PDF WRITTEN. d822282 did not help: Thanh's Safari printed a blank page. Decision (Thanh): stop fighting browser printing, offer "Download PDF". js/regular-card-2.js draws the card on a canvas in the browser (Vietnamese/Japanese text by system fonts, QR from qrcode-generator in whole-pixel modules) and wraps the JPEG in a small hand-written PDF: one A4 page, card at true size 54 x 86 mm, 10 mm from the top-left, hairline to cut along. No server change, nothing sent. Tested in headless Chrome (download event, PDF opens in QuickLook, Vietnamese name OK, QR decoded from the rendered PDF with jsQR). NOT tested: Safari download, Preview printing at 100%. NOT committed, NOT deployed.
- 2026-12-17: regular card CONFIRMED by Thanh on the real setup: Download PDF (27ea895) works in Safari, the printed card checked in at the reception tablet and appeared in the guest register. The earlier "card not recognised" was the card being shown too small, not a server bug. The greeting on the tablet and the Reception desk Talk message (rc_regular) also worked (Thanh, same day). Still untested: check-out with a card, withdrawing a card, Part A/"Who is it for?" with a real colleague (Thanh tested the delivery button earlier and says it works).
- 2026-12-17: regular / service MARKER on the desk list WRITTEN (visitors-3.js, visitors-2.css; no server change): pill next to the name, time label, "For: reception", search matches the marker words. Tested in headless Chrome with mock data (rows, filter, no errors). NOT committed, NOT deployed.
- 2026-12-18: WAITING-GUEST ALERT WRITTEN after Thanh approved the mockup (docs/mockups/kdvn_visitors-alert-mockup.html) and said reception watches both a PC and Talk on the phone. Page: banner, chime every minute, tab title, Sound switch, red after 3 min (visitors-4.js, visitors-3.css). Server: Housekeeping every 5 min sends one Talk reminder `rc_late` per guest waiting 3 min or more (vi/en/ja texts), cache flag, tidy-up still every ~15 min. No route/migration/version change: deploy = file copy + graceful restart. Tested: node --check, php -l, headless Chrome with mock data (banner, red after 3 min, title, chime count with a stubbed AudioContext, Open Reception button, cleared when nobody waits, no page errors). NOT tested: the PHP reminder with real Talk, real sound on the PC, phone Talk notification (Thanh to set Talk notifications on the Reception desk conversation to "All messages"). NOT committed, NOT deployed.
- Open (2026-12-16): the receptionist may miss the Talk message about a waiting guest. Proposed, not built: chime + banner + tab title on the reception desk page
  (it already refreshes every 10 s, no sound today), a reminder after about 3 minutes (flag in the distributed cache, no migration), Talk settings for the
  receptionists (All messages, sounds, Important conversation; Vietnamese steps given to Thanh), `@all` untested. Mockup first, waiting for Thanh's answer on which
  device she watches (desk PC or phone).
- 2026-12-18: kdvn_visitors WAITING-GUEST ALERT DEPLOYED (5439609, rollback ~/rollback-20261218-0351; no upgrade). Not yet seen on production by Thanh; Talk reminder `rc_late` untested with real Talk (needs a guest waiting 3+ min). Thanh watches the desk on a PC and Talk on the phone (set the Reception desk conversation to "All messages").
- 2026-12-18: Nextcloud 35.0.3 to 35.0.4 DONE for the December PHP security fixes (PHP 8.5.13 to 8.5.14; the mod_php flaws CVE-2026-151113 and -150630 matter because our image is -apache). Commit 42af859 (NC_TAG 35.0.4-apache), backup backup/2026-12-18_04-27 + stack-back snapshot, app list before/after saved in ~/applist-*-35.0.4.txt (only patch bumps of bundled apps, nothing disabled). Downtime about 4 min (503 until the upgrade finished). Checked: status.php 35.0.4, php -v, kdvn apps enabled. Read-only findings: mod_include not loaded, only ErrorDocument 403/404 (Nextcloud .htaccess) go to PHP, JIT is on (8M) in zzz-nextcloud.ini and opcache-recommended.ini. Old image nextcloud:35.0.3-apache layers can be pruned later. Vision app PDF download: not needed (Thanh, 2026-12-18).
- 2026-12-19: Vision dashboard widget one language (99c5fb3, deployed, Thanh: looks better). Docker cleanup on .247 approved by Thanh: removed images nextcloud:35.0.3-apache and kdvn/nextcloud-app:34, build cache, and 14 unused volumes (old AIO install = Nextcloud 31.0.8 code + logs, old netdata cache, empty leftovers). Disk 26 GB to 37 GB free. Kept: volumes vscode and nc_app_flow_data; about 3 GB of unused old images (e.g. test-deploy, still used by a running container). Nightly backup/ folders clean themselves after 7 days. JIT left ON (the flaw is fixed in PHP 8.5.14). Open: alert tests (Thanh), HR/legal consent + retention wording, Odoo: system parameter for the unknown-attempts limit (suggest 30, test on demo first), tablet key not rotated (Thanh accepts).
- 2026-12-19: Thanh: consent wording of the Visitors tablet (vi/en/ja) and the 90-day retention are OK (HR/legal item closed). The Odoo badge limit (parameter kdvn_face_kiosk.ext_badge_unknown_per_minute, 30) stays on thcn-demo for testing first; production Odoo later, after the test.
- 2026-12-31 (afternoon): setting `office_address` changed from CMC Tower to 5F PVI Tower (guest pass + invitation email; `occ config:app:set`, approved by Thanh). Idea for later: use the address of the meeting's building, this setting only as fallback.
- 2026-12-31 (afternoon): kdvn_visitors EXPIRING GUEST PASS (no version bump, no new route): an invited pass past the check-in limit (2 h after the end, 8 h after the start without an end; one rule `VisitService::checkInCloses` for tablet and page) says it has expired and to ask the host for a new invitation; ended passes (expired, checked out, cancelled, declined) hide QR, code, room and address; after check-in the QR stays for checking out, with its own hint. 13 cases checked with made-up visits on the server's PHP, nothing written. DEPLOYED the same afternoon (commit b205e39, backup backup/kdvn_visitors_before_pass_expiry.tgz), real passes checked: valid, expired, ended.
- 2026-12-31 (afternoon): the office TV notice shows the HOST'S FULL NAME (Thanh: a given name does not tell whose guest it is; 125 of 229 users share theirs). Guest stays given name + company. TvFeed only, nothing on the Pis, no version bump. Backup on the server: backup/kdvn_visitors_before_tv_fullname.tgz.
