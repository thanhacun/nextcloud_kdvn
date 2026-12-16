# kdvn_vision

Yearly company vision + priority policies (Japanese and Vietnamese), entered in a form, shown as a dashboard widget and a
full page that prints on one A4 landscape sheet in the look of the board's PDF. Design mockup: docs/mockups/kdvn_vision-mockup.html.
Status 2026-12-16: written, PHP syntax-linted only, NOT run on any Nextcloud yet, not deployed.

## Rules
- Table kdvn_vision_versions (migration Version000100Date20261216000000): one row per year, content = JSON, status
  draft | published | archived, at most one published (VersionStore::publish archives the previous). Only drafts can be deleted.
- Editors = Nextcloud admins + group in app config `editor_group` (default `vision_admin`; create the group by hand).
  Everyone signed in can read the published version; drafts only for editors. Check Access::mayEdit() in every controller method.
- The page is rendered by PHP (templates/main.php + sheet.php) with p() escaping; the print layout is the same markup (css/vision.css @media print).
- The 2027 draft is seeded by VersionStore::ensureSeeded() from seed/vision_2027.json when an editor first opens the app
  (postSchemaChange does not run on `occ app:enable`). It is a draft: publish it from the editor on or before 2027-01-01.
- Never name a route URL parameter `action`, `caller` or `_route`.

## Not in 0.1.0 (in the mockup, left out on purpose)
- "I have read it" confirmation, notification on publish, server-made PDF download (use the browser: Print > Save as PDF),
  optional PDF attachment picker. Add later if the board asks.

## UNVERIFIED (check on the test server before deploy)
- OCP classes checked against stable35 on 2026-12-16: IWidget, IIconWidget, IConditionalWidget, IRegistrationContext::registerDashboardWidget,
  IInitialState::provideInitialState, IQueryBuilder::getLastInsertId, IGroupManager::isAdmin/isInGroup, ITimeFactory.
- Not verified: `OCA.Dashboard.register(id, cb)` in js/widget.js on 35; initial-state element id `initial-state-kdvn_vision-widget`;
  print rules hiding the Nextcloud header/navigation (css/vision.css) give exactly one page; the widget shows by default only if added to the
  layout (default layout: app config dashboard/layout, check the key on 35).
