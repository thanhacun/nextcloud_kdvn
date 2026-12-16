# kdvn_notice

Thin bar under the Nextcloud header + sticky dashboard widgets. Admin-only configuration (Administration settings > Notices).
Design: docs/mockups/kdvn_vision-announce-mockup.html. Status 2026-12-17: written, PHP/JS syntax-linted only, not deployed.

## Rules
- Only Nextcloud admins configure anything here (no #[NoAdminRequired] in ApiController). Announcements: level info | warn | urgent, JA/VI
  text, optional link (https:// or /), start/end (Unix seconds, entered in the admin's browser time). While one is active the bar shows only
  announcements; urgent cannot be closed (users close info/warn in their browser: localStorage, no server state).
- Two keys: an app's items reach the bar / everyone's dashboard only if the admin ticked the app here (`allowed_apps`) AND that app's own
  editors switched their item on in that app. Apps tell Notices through ONE event, `Event\CollectNoticeItemsEvent` (offer, addSlides,
  addStickyWidget); they listen by class name and never import Notices code. Sources::slidesFor / stickyWidgets filter by allowed_apps.
- Sticky widgets: DashboardForcer pins them at the very FRONT in a fixed order (position = the admin's number per app in Administration settings > Notices, app config `app_order`; 1 = top left; if the admin set none, the app's own default priority passed to addStickyWidget is used: Vision 10, Opinion 20),
  the user's other widgets follow; a dragged sticky widget is put back at the next run. It writes the default layout (app config dashboard/layout) and in each reader's saved layout
  (user pref dashboard/layout) on Save and hourly (StickyJob). Keys read from DashboardService::getLayout on the 35.0.3 server. Users
  in the denied group (default `Limit`) and disabled users are skipped.
- The bar JS skips pages without #header and iframes; css pushes #content down 30 px (core: margin-top var(--header-height)).
- Never name a route URL parameter `action`, `caller` or `_route`.

## UNVERIFIED (check on the server before relying on it)
- OCP classes checked against stable35 on 2026-12-16/17: IEventDispatcher::dispatchTyped, BeforeTemplateRenderedEvent::isLoggedIn,
  IUserConfig::hasKey/getValueString/setValueString, IUserManager::callForAllUsers, TimedJob::setInterval, IInitialState, IAppConfig.
- Not seen in a browser: the settings page, the four bar colours, the 30 px shift on every app.

## Dashboard lock (2026-12-16)
- LockListener (dashboard page only) gives js/lock-2.js the sticky widget ids (initial state `lock`); the script blocks drag starts on their panel headers and the Customize rows
  (disables the checkbox, blocks click). Built on NC 35 dashboard markup read from dist/dashboard-main.mjs (div.panel > .panel--header + [data-id]; li.panel-<id>); NOT verified in a real browser. StickyJob stays the safety net.
- Cache busting: js/admin.js renamed admin-2.js (Nextcloud caches custom_apps js ~6 months at the same URL). Lock script now js/lock-2.js (the note is CSS label::after). Rename again when a file changes in a way users must see.
