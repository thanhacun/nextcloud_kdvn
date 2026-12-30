# kdvn_rooms

Web page to manage Calendar Resource Management buildings, floors and meeting rooms, so
non-IT staff do not need occ.

## Rules
- Who may manage rooms: admins and the kdvn_visitors reception groups (appconfig
  kdvn_visitors/reception_group and office_groups, any of them), checked in Service/Access.php on every ApiController call.
  The API methods are #[NoAdminRequired]; never drop the Access check. The only page is
  Administration settings > Meeting rooms (0.3.0 removed the top-bar entry and PageController: Nextcloud 35's own
  resource management made a second entry redundant). Reception staff who are not admins need that page
  delegated: Administration settings > Administration privileges > Meeting rooms > add the group.
- Writes calresources_buildings/_stories/_rooms/_restricts directly, then must call
  OCP\Calendar\Room\IManager::update() so Calendar sees the change. Never change schema.
- Re-run the quick re-test (docs/deploy-apps.md, step 6) after any update of
  calendar_resource_management or of Nextcloud.

## How it works
- Flags rooms Calendar cannot book: missing, invalid, duplicate or user-shared email.
  A room with such an email cannot be booked.

- Combined rooms (written 2026-12-30, version stays 0.3.0): "Fuji-Sakura" is a normal room (own ID and email) with parts ticked in its dialog; stored in
  app config `combined_rooms` (JSON id => part ids). Nextcloud decides accept/decline and free/busy from the room's OWN calendar only, so
  Listener/RoomCalendarListener + Service/CombinedRooms copy each booking as a "busy" block (uri `kdvn-link-*`, times only, no title or people) into the
  linked rooms' calendars, inside Calendar's transaction. A booking Nextcloud will refuse is not copied. Saving the room rebuilds all its blocks. Uses
  OCA\DAV\CalDAV\CalDavBackend (not public API): re-test after every Nextcloud upgrade: book the combined room, then a part at the same time
  (must be declined), and the other way round. A part can't be deleted while it is in a combined room.
- js is versioned by name (js/admin-2.js). Rooms are listed by room number.
- Excel import (0.3.0): SheetReader (xlsx via ZipArchive + SimpleXML, or csv) -> RoomImporter (preview, then apply;
  existing rooms are skipped never changed; ResourceStore::batch refreshes Calendar's room cache once). Template is
  built by SheetWriter. Routes api#import and api#import_template: a new route needs `apachectl -k graceful`
  (docs/deploy-apps.md).

## Pitfalls
- The first release (0.1.1) wrongly locked the email field.
- If a room cannot be booked, look for the red warning in 0.1.1 or later; if none, check
  "Who can book this room".
