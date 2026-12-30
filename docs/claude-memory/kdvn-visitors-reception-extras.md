---
name: kdvn-visitors-reception-extras
description: kdvn_visitors tablet extras built 2026-12-16/17 (delivery button, who-is-it-for, regular QR cards with PDF, contact-QR autofill): all deployed and confirmed by Thanh; what is still open
metadata:
  type: project
---

On the reception tablet of kdvn_visitors (all deployed to .247, last commit cdf4783, app version 0.7.0): (A) "Delivery and service" button (off by default, appconfig
kiosk_service, chips in Administration settings > Visitors), (B) regular visitor permanent QR card (tab "Regular visitors" on the Visitors page, table kdvnv_regulars,
QR `KDVNR1.<32>`, scanned on "I have a visitor pass"), (3) walk-in form "Fill in from a contact QR" (vCard/MECARD, browser only, name+company+phone). Thanh's own
name-card QR worked on the real iPad.

**Why:** postmen, couriers and cleaners come daily and should not fill a form each time; guests with a phone contact or business-card QR should not type.
Also deployed: "Who is it for?" picker on the delivery screen; the regular card is downloaded as a PDF (browser printing was unreliable, Safari printed blank): drawn in the
browser, A4, card at 54 x 86 mm. Thanh confirmed 2026-12-17: delivery button works, printed regular card checks in on the tablet and shows in the guest register.

**How to apply:** do not fight browser printing again (use the PDF). Never print a card token or the tablet key (log lines contain the tablet key in the URL: filter them). Skip OCR and
ID-card scanning (CCCD never stored). The tablet greeting and the Reception desk Talk message also worked. Untested: check-out with a card, withdraw. Built and deployed 2026-12-18: regular/delivery pills on the desk list and the waiting-guest alert (banner, chime, tab title, red after 3 min; Housekeeping every 5 min sends one Talk reminder rc_late). Thanh watches the desk on a PC and Talk on the phone. Not yet seen by Thanh on production; reminder untested with real Talk.
Also 2026-12-18/19: Nextcloud upgraded to 35.0.4 (PHP 8.5.14, mod_php flaws of the Dec 2026 PHP release), Vision widget shows one language by user language, Docker cleanup done (26 to 37 GB free), Odoo badge limit is now a system parameter (30 on thcn-demo, not yet on production Odoo).
Details: docs/progress.md, custom_apps/kdvn_visitors/CLAUDE.md. Related: [[kdvn-touch-badge]].
Decided 2026-12-19 (Thanh): consent wording and 90-day retention are approved. Odoo badge limit 30 is tested on thcn-demo first; production Odoo only after that test.
