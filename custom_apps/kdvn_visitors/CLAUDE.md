# kdvn_visitors

Guest invitations with QR pass, reception tablet check-in, walk-ins, reception desk, Talk
alerts, passes created from Calendar, and public meeting-room displays.

## Rules
- Public pages need no login: /apps/kdvn_visitors/pass/{token}, /kiosk/{key} (reception
  tablet), /display/{key} (room screens), /logo. Kiosk and display keys are separate
  secrets (appconfig kiosk_key_hash, display_key_hash). Never log or print them.
- Rate limits need real client IPs: trusted_proxies and forwarded_for_headers must be set
  behind internal-haproxy and Cloudflare. TODO: confirm set.
- Talk is used only through its OCS REST API (stable across Talk versions), never Talk's
  internal PHP.
- No SVG logo upload (scripts would be served from our domain). PNG, JPEG or WebP up to 2 MB.

## How it works
- Table oc_kdvnv_visits (migrations in lib/Migration). Pass token stored as sha256 plus an
  ICrypto-encrypted copy; a 6-character code can be typed at the tablet. Settings in
  oc_appconfig.
- Talk: TalkService calls the REST API at the public URL as a reception user (appconfig
  talk_user, talk_password encrypted, optional talk_base_url such as http://localhost).
  talk_user is a bot account (never a real person; hidden from the staff search).
  Hosts get 1:1 messages; arrivals, walk-ins and problems also go to the "Reception desk" group
  conversation of the visit's office (one per reception group, token by group in
  reception_room_tokens). Fallback: Nextcloud notification.
- Offices: an office = a calresources building. Every visit has building_id (null = unknown, open
  to every reception). Reception group per office: appconfig office_groups (building id => group),
  fallback reception_group. Access check is VisitService::canHandle(); never list or act on visits
  without it. Office comes from the room (CalendarSync, invite with room), the tablet key
  (kiosk_keys, per building; legacy kiosk_key_hash = no office) or the invite form's officeId.
  office_staff_groups only preselects the office in the invite form. kdvn_rooms Access.php reads
  reception_group and office_groups.
- Email uses Nextcloud's SMTP (IMailer). Calendar's invitation email and the visitor pass
  email are separate messages. The pass email is sent by queued job SendInvitationJob via
  the host crontab (cron.php every 5 minutes).
- Calendar to passes: CalendarListener on calendar object events calls CalendarSync
  (organizer's own copy only; rooms in buildings listed in reception_buildings; outside
  guest = not a room, not a Nextcloud user, not on the organizer's email domain).
  Recurring meetings create no passes.
- Room display: DisplayService reads oc_calendarobjects and parses with Sabre VObject,
  30 s cache. Link option `&sensors=1` (tick in the link builder) adds a `sensors`
  list (this office's room-display sensors) from kdvn_sensors (DisplayController::sensorReadings(), after the room cache, null on any failure) and
  the header strip in display.js. "Book the room in Calendar" creates an event with the room as ROOM attendee
  in the host's calendar. It replaced the n8n "Booking_Rooms" webhook.
- Touch display: /touch/{key} (TouchController, own key touch_key_hash, own "Create touch links" button) reuses display.php and
  display.js with data-touch="1"; the read-only /display/{key} never gets the buttons. Who books is proven, not typed:
  claim (QR) -> logged-in phone page /confirm/{nonce} (ConfirmController, user from the session) -> screen collects a TouchTicket
  (HMAC, 60 s, once) -> /book redeems it -> CalendarBooking::book for that user, 15/30/60 min from now, room re-checked on the
  server, DisplayService::forgetCache() afterwards. Claims and used tickets live in the distributed cache. A face check is the
  same thing without the phone: its endpoint must issue a ticket (contract in docs/progress.md; the uid is the Odoo login without the
  domain part); the UI for it is in display.js
  and shows only when the page has data-face-url (set when appconfig face_enabled, face_url and the encrypted face_key
  are set: TouchController::face relays the JPEG through FaceRelay to Odoo and never stores it or logs it; the Odoo side is a
  separate task in ~/odoo19_thcn). Never put the face key in git, chat or logs.
- Optional second tab on the reception tablet (appconfig kiosk_tab_label, kiosk_tab_url, set in the Visitors admin page, saved
  with the normal Save; empty url = no tab). The iPad is in kiosk mode, so the page is framed inside the tablet page (never a new
  browser tab): KioskController adds the address' origin to the CSP frame-src; js/kiosk-4.js keeps the iframe in its own layer so
  the 30 s redraw never reloads it. https or a /path only. Stored apart from appearance() because the address can hold a secret
  touch key and appearance() also feeds the public guest pass. Other websites work only if they allow framing.

- Name tag QR on the touch screen (written 2026-12-16, mockup docs/mockups/kdvn_visitors-badge-mockup.html; this side deployed, see docs/claude-memory/kdvn-touch-badge.md for the Odoo side:
  prompt in docs/odoo-badge-token-prompt.md). Appconfig `badge_enabled` (Administration settings > Visitors, next to the face switch; same Odoo
  address and key; Odoo has its own switch). The touch page then loads jsQR and js/display-2.js looks for a QR about 4 times a second while the camera
  is open (also when face recognition is off). Only text of the form `KDVN1.<16-64 chars of A-Za-z0-9_->` is accepted in the browser and POSTed to
  /touch/{key}/badge (TouchController::badge): the server relays it to Odoo `POST /kdvn_face/ext/badge` (form field `token`, header X-KDVN-Key,
  FaceRelay::lookupBadge) and gets `{state: ok|unknown, login, name}`; ok issues a TouchTicket with via='badge'. The picture of the tag never leaves the
  browser. Unknown, withdrawn, malformed and user-less tags all answer `unknown` and are throttled (BruteForceProtection action kdvn_visitors_badge);
  the token is never logged. A booking made with a tag also sends the owner a Talk message (Messenger::touchBookedByBadge, text talk_touch_badge).
  The tag must carry a random token, NOT the Badge ID (hr.employee.barcode is short and guessable = "type a name").
- "Delivery and service" button on the reception tablet (written 2026-12-16, mockup docs/mockups/kdvn_visitors-courier-mockup.html, part A only; the
  regulars card = part B is not built). Appconfig `kiosk_service` (off by default; checkbox in Administration settings > Visitors) and `service_companies`
  (JSON kind => company chips; defaults in AppSettings::SERVICE_DEFAULTS). Route POST /kiosk/{key}/service -> KioskController::service ->
  VisitService::serviceVisit: stored as a walk-in (kind walk_in, guest_name = company, guest_company = kind label, purpose starts with the mark
  VisitService::SERVICE_MARK, phone optional, no schema change, no version bump). Messenger::walkInArrived recognises the mark and uses the
  rc_service / talk_service_host texts. Optional "Who is it for?" picker (written 2026-12-17, same host search as the walk-in form: hostPicker() in js/kiosk-4.js; the server already took hostUid): the person gets a Talk message too and reception is told as before; no choice = Reception only. The tablet files were renamed kiosk-2.js / kiosk-2.css and the
  desk script visitors-5.js (css visitors-4.css) for cache busting. Desk list marks: visitMark() in visitors-5.js reads the purpose marks and shows a pill "🔁 Regular visitor" (amber) or "📦 Delivery / service" next to the name, the time label "Regular" / "Service", "For: reception" instead of "Host: not chosen", no repeated purpose line; the search box also matches the words regular / delivery.
- Regular visitors card (part B, written 2026-12-16, version 0.7.0, table kdvnv_regulars, mockup docs/mockups/kdvn_visitors-courier-mockup.html): RegularService (reception
  only: add / withdraw / print card, permission by VisitService::canHandle), RegularStore (SQL), RegularApiController (routes /api/regulars, /api/regulars/{id}/card, view js in
  js/visitors-5.js tab "Regular visitors", card template templates/regular-card.php + css/regular-card-3.css (@page must stay top level, not inside @media print) + js/regular-card-2.js: "Download PDF" draws the card on a canvas and wraps it in a hand-written one-page A4 PDF, because browser printing was unreliable, Safari printed blank). The QR text is `KDVNR1.<32 alphanumerics>`;
  only sha256 of the token is looked up, an ICrypto copy lets reception print again; never log it. The tablet needs no new screen: the scan screen sends the text to
  /kiosk/{key}/check-in (or check-out) and KioskController hands texts starting with RegularService::PREFIX to RegularService::scan / scanOut. VisitService::regularVisit
  makes the visit (checked_in at once, purpose starts with REGULAR_MARK, end_at = now); Messenger::regularArrived tells reception.
- Contact QR on the walk-in form (part 3, written 2026-12-17): button "Fill in from a contact QR" opens the camera screen `contact` (same camera and jsQR loop as the pass
  scan). parseContact() in js/kiosk-4.js reads a phone contact (vCard) or business-card (MECARD) QR into name, company and phone only (e-mail, address dropped; control
  characters stripped; length limits). The fields are filled in the browser, the guest checks them and ticks the consent box; nothing is sent before the normal submit, so no
  server change and no new route. No OCR and no ID-card scanning by decision (CCCD never stored). Tablet files are now kiosk-4.js / kiosk-3.css.
- Arrival notice on the office TVs (deployed 2026-12-30 as 0.7.0, tested on kd-tv-03, spec docs/tv-notification-spec.md; the Pi page is built in the `~/work` session).
  Public read-only feed `GET /tv/{key}/arrivals?area=<slug>` (TvController, own key appconfig tv_key_hash, "Create TV link" in the admin page, brute-force action
  kdvn_visitors_tv, 404 for a wrong key or area, `Access-Control-Allow-Origin: *`, no-store). TvFeed builds it from the visits table (VisitStore::listForTv), no hook
  in the check-in code (ArrivalNotifier::notifyHost is unused; the real messages are Messenger::invitedArrived / walkInArrived). Counts: invited guests by
  checked_in_at; walk-ins by start_at while `waiting` or `checked_in` (the host's Talk message goes at that moment; a decline removes the notice). Areas of a visit =
  every area (appconfig tv_areas, text form "slug | label | dept:CODE, group | office id") listing a group or department code of the host; no host named (walk-in, delivery for reception) = the
  area in tv_reception_area (GA/HR); host in no area = no TV. Service visits get kind `service` (guest = company, company = kind label). Output is minimal:
  the host's full name (since 2026-12-31: half of the staff share a given name), the guest's given name only (vi = last word, ja/en = first word), company, kind, lang; never email, phone, code, room or purpose. 5 s cache per area. Options: tv_window_min,
  tv_show_host, tv_show_company, tv_langs. Never log or print the key.
  One key for ALL TVs: "Create TV link" replaces it, so every Pi needs the new address after each press.
- Department codes for the TV areas (deployed 2026-12-30, version stays 0.7.0): DepartmentDirectory reads hr.department, hr.employee and res.users.login
  from the HN Odoo (att-hn, Odoo 12) over /jsonrpc, read-only, with a separate ordinary internal account (appconfig department_url, department_db, department_user,
  department_password encrypted). Kept: login => codes only (department_list, lazy), no names. A person has the code of their hr.department row and of all rows above
  it. Once a day from Housekeeping, or "Sync now"; a failed sync keeps the old list. New routes: `apachectl -k graceful` after the copy (docs/deploy-apps.md).
- Phone scrolling: Nextcloud's public base page pins html, body, #content (clipped) and any <footer> to one screen; css/pass-3.css undoes that for the
  guest pass and the regular card. Any new public page longer than a phone needs the same.
- Rooms booked by an app: Nextcloud's embedded calendar server (behind ICreateFromString) knows users and groups only, so until 2026-12-30 a "Book the
  room" or touch booking never reached the room's calendar and Calendar could double-book it. Listener/RoomDeliveryListener adds the rooms. Re-test after
  every Nextcloud upgrade: book on the touch screen, then the same time in Calendar must be declined.
- Combined rooms (kdvn_rooms app config `combined_rooms`, see its CLAUDE.md): RoomCatalog gives each room `parts` and sorts by building, room number, name.
  DisplayService gives a combined room no card; its bookings show on each part's card, with the room name after the organizer. roomConflict checks
  RoomCatalog::blockingEmails (itself, parts, combined rooms). The touch screen therefore can't book the combined room, only Calendar and Visitors can.
- Meeting rooms tab (written 2026-12-31): every logged-in user sees the room schedule on the Visitors page. Route GET /api/room-schedule
  (VisitApiController::schedule) returns DisplayService::data for one building, 10 working days, so the display's privacy settings (private events, guest names)
  apply here too. Read only; view roomsView() in js/visitors-5.js, css visitors-4.css, office time zone, one row per room, a list on a phone.
- Invitation on behalf of someone (fixed 2026-12-31): Messenger::inviteCreated told only the inviter; now the host gets the same details too (text
  talk_invited_host, in the host's language; bell notification guest_invited if Talk fails). Passes made from Calendar still send no Talk message.
- Caches: Nextcloud serves custom_apps js/css for about 6 months at one URL, so js files here are versioned by name (js/display-2.js, js/admin-4.js,
  css/pass-3.css): rename again when users must see a change. The guest pass (templates/pass.php, css/pass-3.css) follows the mockup "Visitor card"
  (option D): accent band with VISITOR, logo, name, ruled facts, QR, dark footer with the typed code.

## Decisions
- Touch booking has no typed names and no shared login: only a ticket from a verified identity books a room. Do not add a
  "type your name" path back: anyone could then book in any colleague's name (the old first version did, and was dropped).
  The audit line in nextcloud.log ("touch booking: room N by uid") shows who. Someone photographing the QR can book a room for
  themselves, no more (2 minute code).
- Display is built inside Visitors, not n8n: the n8n flow had SQL injection via
  `?building=`, missed recurring and UTC events, and showed private titles.
- The tablet is a secret URL key, not a logged-in account: a logged-in public tablet can
  be tapped out of the kiosk page.
- Passes only for rooms in offices ticked "Visitor reception" (the calendar is company-wide
  and other offices have no tablet). Auto-pass mode defaults to "room" so online meetings
  create no passes.
- Display defaults: English, company names only, real titles (private events show
  "Booked"), 5 working days. Layout per screen: `condensed` for a 15-inch monitor,
  `timeline` for big screens.
- Retention 90 days with a consent checkbox for walk-ins; auto check-out 60 minutes after
  the visit ends. TODO: confirm wording and period with HR/legal.

- Waiting-guest alert (visitors-5.js, css visitors-4.css): banner above the header on every tab while a visit has status `waiting` today (reception: the office's desk list, fetched with today's date on every refresh whatever the tab; others: their own visits), chime (WebAudio, needs one click, switch "Sound on/off" in localStorage `kdvn_visitors_sound`) on a new guest and every 60 s, tab title `(N) Waiting - ...` (⏰ when hidden and late), red banner after LATE = 180 s. The 10 s refresh keeps polling the alert only when the tab is hidden or a dialog is open. Server: Housekeeping now runs every 5 minutes and first calls `remindWaiting()` (visits waiting 3 min to 4 h): `Messenger::stillWaiting` posts one `rc_late` message to the Reception desk (flag `late-<id>` in the distributed cache, 24 h). The old 15-minute tidy-up is gated by app value `housekeeping_last`. No route, migration or version change.
