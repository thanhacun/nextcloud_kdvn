# Prompt for the Odoo session (repo ~/work/odoo19): name-tag QR as a room-booking fallback

Paste everything below the line into a Claude session started in ~/work/odoo19. Written 2026-12-16.

---

Follow this repo's CLAUDE.md and its HANDOFF rules (every new addon is tested on thcn-demo first; never touch production; never print or log a key or a badge token).

## Why
The Nextcloud "Visitors" app has touch screens for meeting-room booking. A person is proven by face (your `POST /kdvn_face/ext/identify`, X-KDVN-Key, already working against thcn-demo) or by a QR + phone. We add a third, faster fallback: the person holds the QR on the back of their name tag in front of the screen's camera. The screen decodes the QR in the browser and sends only its text to Nextcloud; Nextcloud asks Odoo "who owns this tag?" exactly as it does for faces, and gets back the same kind of answer.

## What exists (read it first)
- `addons/kdvn_face_kiosk`: `controllers/main.py` `ext_identify` (client key via `kdvn.face.ext.client._authenticate`, allowed IPs, switch `kdvn_face_kiosk.ext_enabled`, `_ext_rate_ok`, uniform 403 `{}`, log row in `kdvn.face.ext.log`), `models/face_ext.py`.
- `addons/kdvn_employee_card`: prints the name tag; today the QR holds `hr.employee.barcode` (the Badge ID, e.g. 77001234), see `models/card.py` `_qr()` and `report/card_templates.xml`.

## Decision to build (Thanh agreed in principle, check anything you find wrong and say so)
A Badge ID is short and guessable, so it must NOT be what authenticates a person at a screen (that would equal "type your name"). Use a separate random, revocable badge token. Keep `hr.employee.barcode` as it is (Odoo attendance may use it) and keep printing it as text (Mã NV).

## Build
1. New addon `kdvn_badge_scan` (depends on `kdvn_face_kiosk` and `kdvn_employee_card`; if you see a better split, explain and use it).
2. Model `kdvn.badge.token`: `employee_id` (index, ondelete cascade), `token_hash` (sha256 hex of the token, unique, index; the token itself is never stored), `state` active | revoked, `created_at`, `created_by`, `revoked_at`, `revoked_by`, `note`. Token = `secrets.token_urlsafe(16)`; the QR text is `KDVN1.<token>`.
3. Issuing: when General Affairs prints a tag (the existing print flow in `kdvn_employee_card`) a new token is made and its QR is rendered into that PDF; by default the employee's older active tokens are revoked (checkbox "keep the older tag valid" to opt out). Because only the hash is kept, a token cannot be shown again: a re-print = a new token. Also add an admin-only button "Issue token and show QR once" for testing on thcn-demo. QR for every printed tag (no more "no Badge ID, no QR").
4. Revoke: a button on the employee (HR / General Affairs group only) "Withdraw name tags" (all active tokens), with a note; plus revoking one token. Withdrawn at once.
5. Endpoint `POST /kdvn_face/ext/badge` (http, auth public, csrf False), same pattern as `ext_identify`: header `X-KDVN-Key`, same client / allowed IPs, its own switch `kdvn_face_kiosk.ext_badge_enabled` (so badge can be on without face and the other way round), uniform 403 `{}` for bad key / client off / address not allowed / switch off. Form field `token` (text, 1 to 64 chars, must start with `KDVN1.`; else 400 `{"error":"bad_request"}`). Answer `{"state":"ok","login":<res.users login>,"name":<employee name>}` when the token is active and the employee has an active user with a login, otherwise `{"state":"unknown"}` (unknown, revoked, no user: ALL the same answer, no hint which). Rate limit: reuse `_ext_rate_ok`, and add a failed-lookup limit per client (more than 10 unknown answers in a minute: 429 `{"error":"rate_limit"}`). Look up by hash only (no scanning of employees, no enumeration).
6. Log each call in `kdvn.face.ext.log` (extend `state` with `badge_ok` / `badge_unknown`, employee, ms), same 30 day retention. Never log the token. Do not create `kdvn.face.event`, do not touch attendance or payroll.
7. Tests in the new addon: issue / verify / revoke, hash only stored, old tokens revoked on re-issue, 403 cases, 400, unknown for revoked or user-less, rate limits, no attendance rows created, QR of the printed tag decodes to `KDVN1.` + token. Update `kdvn_employee_card` tests that assume the QR is the Badge ID.

## Do not
- Do not use the token for door access or attendance, and do not put the Badge ID inside the QR.
- Do not change `ext_identify` behaviour.

## Deliver
Install and test on thcn-demo, then report: the module name and version, how to switch `ext_badge_enabled` on, how to make a test token and QR for one demo employee, and the exact request/response (with a placeholder key) so the Nextcloud side can be built against it. Add the HANDOFF entry the repo asks for.
