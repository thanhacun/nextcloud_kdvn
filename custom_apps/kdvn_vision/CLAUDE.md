# kdvn_vision

Yearly company vision + priority policies (Japanese and Vietnamese), entered in a form, shown as a dashboard widget and a
full page that prints on one A4 landscape sheet in the look of the board's PDF. Design mockup: docs/mockups/kdvn_vision-mockup.html.
Status 2026-12-17: 0.1.0 deployed to .247. Bar and sticky code moved out to kdvn_notice (written, not deployed): this refactor is not deployed yet.

## Rules
- Cache busting: Nextcloud serves custom_apps css/js with max-age about 6 months at the same URL and the version is not bumped (that would force `occ upgrade`), so when css/js
  changes in a way users must see, rename the file (now css/vision-2.css, css/widget-3.css, js/widget-3.js) and the name in PageController / VisionWidget. The old file stays
  on the server (docker cp never deletes), harmless. Print rule: the narrow-screen media query must be `@media screen and (...)`, plain `max-width: 860px` also matched while printing
  and collapsed the two columns onto a second page (found 2026-12-16 with a headless print test).
- Table kdvn_vision_versions (migration Version000100Date20261216000000): one row per year, content = JSON, status
  draft | published | archived, at most one published (VersionStore::publish archives the previous). Only drafts can be deleted.
- Readers = everyone signed in except group `Limit` (app config `denied_group`; admins and editors never denied): page returns 403, widget is hidden.
- Editors = Nextcloud admins + group in app config `editor_group` (default `vision_admin`; create the group by hand).
  The published version is readable by every reader (see above); drafts only for editors. Check Access::mayEdit() in every controller method.
- The page is rendered by PHP (templates/main.php + sheet.php) with p() escaping; the print layout is the same markup (css/vision.css @media print).
- Seeds: VersionStore::ensureSeeded() adds each seed/vision_<year>.json once when an editor opens the app (2027 as a draft to publish,
  2026 and 2025 as archived, transcribed from the board's PDFs on 2026-12-16 (2025 is dated 2025-06-13, a differently laid-out signed scan); years done are kept in app config `seeded_years`)
  (postSchemaChange does not run on `occ app:enable`). It is a draft: publish it from the editor on or before 2027-01-01.
- Administration settings > Vision (admins only): editor group and denied group only.
- The thin bar and the sticky dashboard now live in kdvn_notice (docs: custom_apps/kdvn_notice/CLAUDE.md). Vision only answers its event
  through NoticeListener (matched by class name, no code dependency): it offers itself, adds the slides (editor field banner_ja/banner_vi or
  the first sentence of the vision, then the priority titles, only for a user who has not opened the published version) and asks to be
  sticky. Two switches, chosen by the Vision EDITORS on the editor page (POST /api/switches, app config banner_enabled and force_widget),
  take effect only when an admin ticked Vision in Administration settings > Notices (two keys).
- "Seen" rule: PageController::index stores user pref kdvn_vision/seen_version = version id when the user opens the published version;
  a new version shows the vision in the bar again.
- Never name a route URL parameter `action`, `caller` or `_route`.

## Not in 0.1.0 (in the mockup, left out on purpose)
- "I have read it" confirmation, notification on publish, server-made PDF download (use the browser: Print > Save as PDF),
  optional PDF attachment picker. Add later if the board asks.

## UNVERIFIED (check on the test server before deploy)
- OCP classes checked against stable35 on 2026-12-16: IWidget, IIconWidget, IConditionalWidget, IRegistrationContext::registerDashboardWidget,
  IInitialState::provideInitialState, IQueryBuilder::getLastInsertId, IGroupManager::isAdmin/isInGroup, ITimeFactory.
- Deploy note for the refactor: info.xml lost the background job and routes.php gained api#switches, version stays 0.1.0 (a bump would need
  `occ upgrade`). docker cp never deletes: remove the old container copy of the app first (old BannerListener / DashboardForcer / ForceWidgetJob
  files) and delete the stale `ForceWidgetJob` row (`occ background-job:list`, `background-job:delete`). Then disable/enable and graceful.
- Not verified: `OCA.Dashboard.register(id, cb)` in js/widget.js on 35; initial-state element id `initial-state-kdvn_vision-widget`;
  print rules hiding the Nextcloud header/navigation (css/vision.css) give exactly one page; the widget shows by default only if added to the
  layout (default layout: app config dashboard/layout, check the key on 35).
