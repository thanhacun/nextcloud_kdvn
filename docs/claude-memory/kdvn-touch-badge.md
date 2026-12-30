---
name: kdvn-touch-badge
description: "Touch room screen (kdvn_visitors): face ID via Odoo demo plus name tag QR fallback, guest pass restyle, reception alert idea; state of 2026-12-16"
metadata:
  type: project
---

kdvn_visitors touch screen books a room only for a PROVEN person: face (Odoo kdvn_face_kiosk /kdvn_face/ext/identify), name tag QR (new, tested OK by Thanh
on 2026-12-16 against the Odoo demo thcn-demo), or phone QR + Nextcloud login. The tag QR carries a random token `KDVN1.<token>` (module kdvn_badge_scan in
~/work/odoo19, API /kdvn_face/ext/badge), never the Badge ID. Booking with a tag sends the owner a Talk message. Switches: appconfig badge_enabled and face_enabled in
Administration settings > Visitors. Deployed to .247 on 2026-12-16 (commits d0acd8b, 49dd0b8). Guest pass restyled like mockup option D.

**Why:** the new office issues name tags with a QR on the back; face ID can fail; a tag is faster than phone + SSO.
**How to apply:** never accept a guessable id in a QR (= "type a name", dropped on purpose). Open: production tags still Odoo 12 (decision pending), the receptionist may miss
the Talk message about a waiting guest (alert + reminder proposed, mockup first, see docs/progress.md), per-client Odoo limit of 10 unknown/min across all screens.
Details: custom_apps/kdvn_visitors/CLAUDE.md, docs/odoo-badge-token-prompt.md, docs/mockups/kdvn_visitors-badge-mockup.html. Related: [[kdvn-vision-notice]].
