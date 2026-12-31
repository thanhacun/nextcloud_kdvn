# Spec: guest-arrival notice on the office TVs (draft 2026-12-28)

Written in the `~/work` session (Pi TV signage + office integration). Hand-off to a session started in this repo.
Built and live since 2026-12-30 (see docs/progress.md); kept as the original plan. Follow CLAUDE.md for every server step (show commands first, backup first, push only after approval).

## Goal
When a guest checks in for a host, the TV that covers the host's work area shows a short notice for about 90 seconds:
"Khách của <host first name>: <guest given name>, <company> đã đến lễ tân" (English: "<Guest>, <company>, is waiting at reception for <host>").
Staff see it without opening Talk. Talk and the Nextcloud bell stay as they are; this is one more channel.

## Context (already true)
- 5 Raspberry Pi 5 + Sony TVs in the Hanoi office run a Chromium kiosk page (static HTML in `~/pi-signage/welcome/` on the Mac, copied to each Pi).
  The page can poll an HTTPS address and draw an overlay. The Pis can reach the internal network (172.16.10.x and 192.168.100.x). The TVs are in
  standby 18:00 to 07:40 and on weekends, so no notice is needed then.
- `kdvn_visitors` already has the single hook: `Service/ArrivalNotifier::notifyHost(array $visit)`. A visit has `host_uid`, `guest_name`,
  `guest_company`, `room_name`, `start_at`, `building_id`, `status` (`checked_in`, `checked_in_at`).
- Public pages with their own secret key already exist (`/kiosk/{key}`, `/display/{key}`, `/touch/{key}`; hashes in appconfig). Follow the same pattern.

## What to build (Nextcloud side)
1. **Area map.** New admin setting "TV areas": a list of areas, each with a short slug (for example `it`, `east`, `west`), a label, and the Nextcloud
   groups whose members sit in that area. A host's area = the first area that contains one of their groups. Hosts in no area appear on no TV
   (the reception desk still gets its Talk message). Groups can be the existing area groups (`office_staff_groups` is an office preselect, not an
   area map, so a new setting is needed).
2. **Feed.** `GET /apps/kdvn_visitors/tv/{key}/arrivals?area=<slug>` returns JSON, no login, own secret key `tv_key_hash` (separate from the
   other keys, "Create TV link" button in the admin page like the touch links). Content: visits of that area with status `checked_in` and
   `checked_in_at` in the last N minutes (default 5, setting), newest first, at most 3:
   `{"now": <unix>, "arrivals": [{"id": 123, "at": <unix>, "host": "<host given name>", "guest": "<guest given name or initials>", "company": "...", "lang": "vi"}]}`.
   No email, phone, pass code, room link, or full names. Walk-ins use the same rule as the Talk message to the host (find where it is sent).
   Header `Access-Control-Allow-Origin: *` (the TV page is a local file, GET only, read-only), `Cache-Control: no-store`, short server cache
   (about 5 s), rate limit by IP, never log the key. 404 for a wrong key.
3. **Settings.** Window in minutes, show host name yes/no, show guest company yes/no, languages shown. Defaults as above.

## What to build (TV side, `~/pi-signage/welcome/` in the `~/work` session) - DONE 2026-12-28, tested against a mock feed
- The welcome page polls the feed every 10 s, shows an overlay for 90 s per new `id` (remember shown ids), and stays quiet if the feed fails
  (no error text on the TV). The exercise video and standby take priority. Optional soft chime: off by default.
- The key lives in a private file on each Pi (`chmod 600`), never in git or chat.
- Contract the TV code already expects: JSON `{"now":<unix>,"arrivals":[{"id","at","host","guest","company","lang"}],"show_seconds":90 (optional)}`; `lang` is `vi` or `en`; an arrival older than `show_seconds` is not shown; any non-200 answer is ignored silently; CORS `*` is required (the page is a local file).

## Privacy decisions (user, 2026-12-28)
Names on TVs are acceptable, but keep them minimal: host full name (Thanh, 2026-12-31: a given name alone is shared by too many people), guest given name and company only. Revisit if staff object.

## Open questions
1. The TV to area map: depends on the floor drawing (user will bring it) or a list of who sits near which TV. Areas can be defined later; the feed
   works with the groups first.
2. Can the Pis reach the Nextcloud address (public Cloudflare name or the internal .247 through HAProxy)? Test with curl from a Pi before building.
3. Is `checked_in` also the moment the Talk message to the host is sent for walk-ins ('waiting' then confirmed)? Use the same moment.
4. Does the host want a "Got it" to dismiss early? Skipped for now (the TV has no input).

## Acceptance
- Invite a test guest for a test host in area A, check in on the tablet: TV A shows the notice within 15 s, TV B does not, the notice ends after 90 s,
  and the same check-in never shows twice. A wrong key gives 404. Stopping Nextcloud leaves the TVs on their normal page.
- Deploy per `docs/deploy-apps.md` (backup first); re-test room displays and the reception tablet afterwards.
