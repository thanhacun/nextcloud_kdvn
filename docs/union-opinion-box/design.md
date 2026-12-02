# KDVN opinion boxes (kdvn_opinion): design draft, 2026-12-02

Status: DESIGN ONLY, nothing built. Replaces the Tally form + n8n + Nextcloud external-app JWT flow, and the
Nextcloud "Opinion Box" that sends a direct message to the GD. Decisions by Thanh on 2026-12-02 are marked (D).

Source files in this folder:
- `form-requirements-vi.docx`: wording, topic list, and two extra asks (QR code, Excel report like the Google Sheet).
- `poster-listen-to-you.png`: poster "Chung toi muon LANG NGHE BAN", blank white square where the QR goes, "BCH Cong doan
  tiep nhan y kien nguoi lao dong". The poster shows 5 topic tiles, the docx lists 8 topics (see open questions).

## Goals
1. A staff member chooses Public or Anonymous when sending an opinion.
2. Opinions are visible only to the people who must read them.

## Decisions (D)
- Readers: one Nextcloud group (setting `reader_group`, e.g. the Union committee). Nobody else sees the list, the
  count, or the export. Nextcloud admins are NOT readers by default (they can still read the database, see Limits).
- Anonymous means the user id is never stored for that row.
- Submitters: any logged-in Nextcloud user (SSO login); the QR opens the form after login. No public page.
- After submission: list, status (new / in progress / done), internal note, filter by topic and date, Excel export.

## Form (from the docx)
Public or Anonymous (choice, shown with a one-line explanation of what each stores), topic (tick one of the topics),
free text "Y kien cua ban", optional text when topic is "Khac". Thank-you text as in the docx. Languages: Vietnamese
first; English and Japanese like the other kdvn apps (to confirm).

## Data model (table `kdvn_opinion_items`, via migration)
id, topic (key), topic_other (text, nullable), body (text), anonymous (bool), submitter_uid (NULL when anonymous),
created_at (full timestamp for public rows; DATE ONLY, midnight, for anonymous rows), status, note, handled_at.
Settings in oc_appconfig: reader_group, topic list and labels (so the Union can edit without a release).

## Privacy rules (the point of the app)
- Anonymous rows: no uid, no IP, no user agent, no time of day. List order inside a day is shuffled in the UI so row
  order cannot be matched to the time someone submitted.
- Every read route (page, list, detail, export) checks `reader_group` on the server, not only in the UI. Submitters
  have no read route at all: they cannot list or reopen even their own opinions (the app does not know who sent an
  anonymous one anyway).
- Abuse limit without identity: a hashed counter in the distributed cache (key = hash of uid + server secret, short
  TTL, nothing in the database). Honest limit: it cannot distinguish "two anonymous posts from one person" later.
- Public rows show the submitter's name only to readers; the Excel export prints "Anonymous" for anonymous rows and the
  display name for public rows. Export is read-only, generated on request, never stored on disk.
- No opinion text in logs, Talk messages or notifications (a new-opinion notice, if added, says only "N new" + link).
- Delete / retention: setting "delete opinions after N months" (default off until HR and legal agree).

## Limits to tell the Union honestly
- Anonymous from the readers and from the app UI and database. The web server access log (Apache/HAProxy) still records
  that a logged-in user sent a POST to the submit route at a given second, and Nextcloud audit logging, if on, would too.
  Without the text it proves nothing about content, but the sender can in theory be correlated by someone with server
  access. Keep the submit route out of detailed logging where possible; to be checked with the real log settings.
- A very small group of readers or very distinctive wording can reveal a person; nothing the app can do about wording.

## QR code (superseded: not built, see "Poster and QR" above)
Admin page shows a QR for the form address (`/apps/kdvn_opinion/`) with a PNG/SVG download sized for the poster's white
square. Needs a small QR generator in the app (vanilla JS or PHP, no build step): library and licence to be chosen
and checked, or confirm whether core ships one. UNVERIFIED.

## Excel report
Same shape as the Google Sheet the Union uses today (columns to be taken from that sheet: Thanh to send it). Pattern and
code: `custom_apps/kdvn_rooms/lib/Service/SheetWriter.php` (needs PHP `zip`, and that writer was never opened in Excel
yet). Filters: date range, topic, status.

## Technical frame (same as the other kdvn apps)
Folder `custom_apps/kdvn_opinion`, plain PHP + vanilla JS, no build step, Nextcloud 30 to 35, PostgreSQL 17, its own
CLAUDE.md. A migration means deploy needs `occ upgrade` (maintenance mode, backup first; docs/deploy-apps.md). Check
every OCP call against stable35.

## Poster and QR (Thanh, 2026-12-02)
The Union designs and prints the poster itself. Thanh makes the QR codes with a Nextcloud app, so kdvn_opinion has NO QR
generator and no poster. What it must provide: a short, stable address per box (`/apps/kdvn_opinion/b/<slug>`, slug
never changes once printed), shown on the box's admin page with a copy button. A scan by a logged-out phone goes to
the Nextcloud login and then back to the form (to be tested with SSO).

## Decision round 3: one app, many boxes (Thanh, 2026-12-02)
The Union box and the General Director (GD) Opinion Box are logically separate, but they do the same thing, so ONE app
`kdvn_opinion` holds several "boxes", each set up on its own. Claude chose the simplest build: a `kdvn_opinion_boxes`
table plus the items table with a `box_id`.
Each box has: name, address slug (`/apps/kdvn_opinion/b/<slug>`), intro and consent text, topic list (own labels, with
or without "Khac"), reader group, whether Anonymous is allowed, on/off, a stable address, its own Excel export.
Readers of one box never see another box (checked on the server for every route, per box).
First two boxes: "Hom thu gop y Cong doan" (8 topics from the docx, readers = Union group) and the GD Opinion Box
(topics: none or a short list, readers = GD; text and consent: Thanh to confirm; the old one is English).
Language per box is Vietnamese for the Union box; the GD box wording is still to decide (the old form is English).
Box admins: Nextcloud admins create and edit boxes in Administration settings; they do NOT get to read opinions unless
they are also in that box's reader group.
Replaces the old flow: Tally form XxNv1z + n8n workflow "Opinion Box" (n8n id YcoFtEaRb6DgvYGz), which emails the GD.
Problems found there (do not repeat): the signed identity token is sent with every submission even when "Without name"
is chosen, and n8n's JWT node uses `decode` (no signature check), so name and email can be forged.
The old workflow is not exported into git (it names an SMTP credential and the GD's address).

## Decisions, round 2 (Thanh, 2026-12-02)
- Topics = the 8 in the docx (the poster is only a communication message, not the spec).
- Readers: the Union president, possibly also Union members: still one Nextcloud group, whose members the Union president
  chooses (name to be agreed).
- Vietnamese only (no en/ja).
- No import of old Tally answers. Excel columns are proposed by Claude (no Google Sheet needed): No., date, topic, topic
  detail (Khac), Public/Anonymous, submitter name (public only), opinion, status, note.
- Status: new / in progress / done, nothing more (simple is better). No replies in version 1.
- Retention: none for now (no automatic deletion).
- The old Opinion Box and the Tally + n8n + JWT link are switched off after the new app is live (what the old Opinion
  Box is: to be confirmed by Thanh, nothing about it is in this repo).

## Consent wording (Vietnamese, DRAFT for the Union president; legal/HR to review)
Shown above the form:
> Ý kiến của bạn chỉ được Chủ tịch/BCH Công đoàn đọc, nhằm tổng hợp và đề xuất cải tiến môi trường làm việc. Ý kiến không
> được dùng để đánh giá hay xử lý cá nhân người góp ý. Vui lòng không nhập thông tin mật của Công ty hoặc thông tin cá
> nhân của người khác.

Choice labels:
> **Ẩn danh**: hệ thống không lưu tên, tài khoản hay giờ gửi của bạn. Công đoàn không biết ai là người gửi và cũng không
> thể phản hồi riêng cho bạn.
> **Công khai**: họ tên của bạn được lưu cùng ý kiến và chỉ người được Công đoàn phân quyền xem được.

Under the Send button (public only, tick box required):
> Tôi đồng ý để Công đoàn lưu họ tên và nội dung ý kiến của tôi để xử lý góp ý này.

Footer, for honesty about IT:
> Dữ liệu được lưu trên máy chủ của Công ty. Bộ phận IT quản trị hệ thống nhưng không đọc nội dung ý kiến.

(The last line is a promise by IT: only keep it if Thanh agrees, because IT can technically read the database.)

## Still open
1. Name of the reader group and its members (Union president, members?).
2. Whether the old Opinion Box is what Thanh described (see answer in the chat) and when to switch it off.
3. Consent wording approval by the Union president, HR/legal.
4. GD box: language, topics (or none), consent wording, what the GD sees (email notice with text is dropped: the GD reads in the app).
