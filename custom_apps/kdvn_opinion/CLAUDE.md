# kdvn_opinion

Opinion boxes (Union box, General Director box, more later). One app, many boxes; each box has its own wording, topics,
reader group and address `/apps/kdvn_opinion/b/<slug>`. Design and decisions: docs/union-opinion-box/design.md
(nextcloud repo root). Mockup: docs/union-opinion-box/mockup.html.

## Build status (0.2.0; 0.1.0 was deployed to .247 on 2026-12-02 and tested by Thanh)
1. DONE: skeleton, migration (kdvno_boxes, kdvno_items, two default boxes OFF without reader group), admin page.
2. DONE: the submit form `/b/<slug>` (public/anonymous, topics, "Other", consent tick, thank-you text, one language per
   box), ApiController::submit (checks box on, mode, tick, topic, length 5 to 4000, 5 opinions per account per box per
   hour in the Redis cache), ItemStore::add. No route returns opinions yet. Reader checks (Access service, group
   membership) arrive with the list in step 3, because nothing reads opinions before that.
3. DONE: reader side. `Access::isReader()` = member of the box's reader group (admins get nothing extra); ReaderController:
   `/read` (boxes I read), `/b/<slug>/opinions` (page), `GET /api/b/<slug>/items` (filters status, topic, from, to, q;
   max 1000 newest), `POST /api/items/<id>` (status new/progress/done + note). The box of an item comes from the item,
   never from the request. Order inside a day: named by time, then anonymous rows in a keyed-hash order (not send order).
   Reading is not logged. Readers of a box see a link on its form page; there is no top-bar entry yet (would need
   INavigationManager, unchecked).
4. DONE: Excel export `GET /api/b/<slug>/export` (same filters as the list, all matches up to 20000, reader check first,
   button on the reader page). Columns: No., date, topic, other topic, type, name, opinion, status, note, in the box's
   language. Named rows: date and time in Vietnam time; anonymous: date only, empty name. Cells are text only
   (inline strings): "=1+1" stays text. SheetWriter is a copy of kdvn_rooms' with widths, wrapping and a Normal style.
   Checked: built in a php container with zip, read back with openpyxl (values, widths, wrap, bold). NOT opened in Excel.
5. DONE (0.3.0): daily notification for readers. Job `DailyDigest` (hourly job, acts on its first run after 08:00 Vietnam time, once a day):
   per box with a reader group, if there are opinions with status "new" and id above `last_item_<boxId>` (appconfig), every enabled
   reader gets a Nextcloud notification "N new opinions in <box>" (Notifier; only box name and count, link to the reader page).
   Daily on purpose: a notification per opinion would show readers the minute an anonymous opinion was sent. No email.
   Registered by info.xml, so it needs `occ upgrade` (version 0.3.0). OCP signatures checked against stable35 (INotifier,
   IManager, INotification, TimedJob, IBootstrap, IGroup::searchUsers, IAppConfig::getValueInt/setValueInt).
6. DONE (0.3.1): `?embed=1` on the form page (`/b/<slug>?embed=1`): rendered with the "base" layout (no Nextcloud top bar), for an External
   sites entry that frames the page (otherwise the Nextcloud header appears twice). Version bump so browsers fetch the new CSS
   (custom_apps css/js are cached for ~6 months, see docs/deploy-apps.md). The reader list is not embeddable (it would repeat the header).
No QR generator here: Thanh makes QR codes with another Nextcloud app from the box address.

## Privacy rules (do not weaken)
- Anonymous opinion: submitter_uid NULL, created_at = midnight, no IP, no user agent, no log line with the text.
- Every read route (list, detail, export) checks the box's reader_group on the server. Nextcloud admins are not readers
  unless in the group. Submitters have no read route.
- The slug is locked once a box has an opinion (it may be printed). A box cannot be switched on without a reader group.

## Rules
- Plain PHP and vanilla JS, no build step. Never name a route URL parameter `action`, `caller` or `_route`.
- A version bump or the first enable runs the migration: `occ upgrade` / app:enable, backup first (docs/deploy-apps.md).
- OCP calls to verify against stable35 before deploy: IDBConnection/IQueryBuilder (getLastInsertId, executeQuery),
  IGroupManager::groupExists/search, IURLGenerator::linkToRouteAbsolute, ICacheFactory::createDistributed, IConfig::getSystemValueString, Http attributes NoAdminRequired/NoCSRFRequired.
  All except getLastInsertId are used the same way in kdvn_directory/kdvn_visitors; NOT yet checked against stable35 for this app.

## Lessons
- Nextcloud does NOT run a migration's postSchemaChange on `occ app:enable` (schema only; it runs on `occ upgrade`). Seed data from app code
  (BoxStore::seedDefaultsIfEmpty, called when the admin page opens), not from the migration. Found on .247, 2026-12-02.
- Pages sit on the user's theme background image: every page is a solid `.ko-wrap` card (var(--color-main-background)). The "union" look
  (box field `theme`, added in 0.2.0) is a light card in the Union poster's tone: sky blue to white, green title, pastel topic tiles.

## Dashboard widget (written 2026-12-17, not deployed)
- `Dashboard\OpinionWidget`: one button per box that is switched on (any signed-in user; no opinions are shown). Admin switch in Administration settings > Opinion boxes
  (app config `sticky_widget`, route POST /api/sticky, admins only) asks kdvn_notice to keep the widget first in every dashboard; it works only if an admin also ticked
  "Opinion boxes" in Administration settings > Notices. `Listener\NoticeListener` answers kdvn_notice's event by class name (no code dependency).
- UNVERIFIED: the widget in a real dashboard. A new route (api/sticky) needs `apachectl -k graceful` after docker cp (docs/deploy-apps.md).

- Dashboard widget (js/widget-2.js, css/widget-2.css, lib/Dashboard/OpinionWidget.php; renamed for cache busting): the title and note are in ONE language, Japanese when the user's Nextcloud language is Japanese, else Vietnamese. Each open box is one whole-row link (no separate button, the name wraps). Order on the card: app config `widget_order` = box slugs separated by commas, first = top (`occ config:app:set kdvn_opinion widget_order --value=gd-opinion,cong-doan`); boxes not listed follow in id order; empty = id order. No migration, no admin field.
