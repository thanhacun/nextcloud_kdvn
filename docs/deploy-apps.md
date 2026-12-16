# Deploying kdvn_rooms / kdvn_visitors / kdvn_sensors

Run on the server from /home/kdvn_admin/nextcloud-stack (the apps are in custom_apps/), one app at a time. Show each
command and wait for approval. Steps 2 to 4 change the server.

1. Get the new source onto the server: `git pull` in this stack repo on the server (TODO:
   confirm the server folder is a git clone), or copy/unzip the app folder. Then
   `grep '<version>' custom_apps/kdvn_visitors/appinfo/info.xml` must show the new version.
   (`occ upgrade` once answered "No upgrade required" because the zip was never unpacked.)
2. `docker cp custom_apps/kdvn_visitors nextcloud-app:/var/www/html/custom_apps/`
   A single changed file can be copied alone; no restart needed. `docker cp` never deletes
   files removed in a newer version.
   Exception, found 2026-11-27 (kdvn_visitors touch display): when `appinfo/routes.php` gains NEW routes and the version
   is not bumped, the web workers keep the old route list (`occ router:list` already shows the new ones, the web gives 404).
   Fix without downtime: `docker exec nextcloud-app apachectl -k graceful`, then test a new route with a bad key (expect 403/401).
   Browser cache gotcha, found 2026-11-28: Nextcloud serves custom_apps css/js with `max-age` of about 6 months, so a tablet or
   display that already has the page may run NEW js with OLD css (the new second tab on the reception tablet looked dead).
   A private window shows the truth. After changing css/js of a tablet or display, clear the site data on those devices
   (Safari: Settings > Safari > Advanced > Website Data), or bump the app version so the `?v=` in the URLs changes.
3. `docker exec nextcloud-app chown -R www-data:www-data /var/www/html/custom_apps/kdvn_visitors`
4. `docker exec -u www-data nextcloud-app php occ upgrade`
   Needed whenever the version changed or a migration was added (a few seconds of
   maintenance mode). WARNING: as soon as step 2 puts a new `<version>` into the container,
   Nextcloud shows an upgrade-required screen to every user (and `occ log:tail` stops working)
   until this step has run. So run steps 2 to 4 back to back in one command, outside busy hours,
   with approval for the maintenance mode. If the version in info.xml did not change, no
   `occ upgrade` is needed. Side effect seen on 2026-11-14: `occ upgrade` also updates the
   store apps that have updates waiting (forms, memories, nc_gantt, notes, passwords, spreed).
   Run `occ app:list` before to note their versions, and check Talk afterwards (Visitors uses it).
   First install: `docker exec -u www-data nextcloud-app php occ app:enable kdvn_visitors`.
5. Health check: `docker exec -u www-data nextcloud-app php occ app:list | grep -A1 kdvn_`
   shows the new version, and `app:list --disabled` does not list the apps. Hard refresh
   browsers (Ctrl+F5) and reload the tablet and display pages.
6. Watch `docker exec -u www-data nextcloud-app php occ log:tail` for lines with `kdvn_`
   while doing the quick re-test:
   - edit and save a room (still found in Calendar)
   - book a test meeting with a room and an outside email (pass arrives in about 5 minutes)
   - the meeting shows on the display
   - tablet check-in notifies the host in Talk
   - from 0.6 (offices): the migration adds oc_kdvnv_visits.building_id, so take a fresh backup first
     (backup.sh). Deploy kdvn_visitors and kdvn_rooms together (kdvn_rooms 0.2.1 reads office_groups).
     Then in Administration settings > Visitors: set each office's reception group, create each
     office's tablet link, tick the groups to hide from the staff search, and click "Test the
     Reception desk conversation". An invited guest arriving must reach the host and only that
     office's reception group; a Hanoi reception user must not see another office's guests.

## kdvn_sensors with the supplier source (0.3.0)
- Nextcloud's HTTP client refuses addresses on the internal network. Before choosing "Supplier API" run once
  (config.php change, no restart; it also applies to every other server-side request Nextcloud makes, so state it
  to Thanh first):
  `docker exec -u www-data nextcloud-app php occ config:system:set allow_local_remote_servers --value=true --type=boolean`
- Firewall: the Base Station (Azbil BACnet Service) must accept inbound TCP on its API port from the Nextcloud
  server's IP only. Check from the server: `docker exec nextcloud-app curl -sS -m 5 -o /dev/null -w '%{http_code}\n' -H 'X-API-Key: <key>' <url>`
  (200 = works, 401 = wrong key). Never paste the real key into chat or git.
- Then in Administration settings > Office sensors: Data source "Supplier API", URL, key, the point names per sensor.
  Test with one sensor first. Look at `occ log:tail` for "kdvn_sensors supplier".
- Version bump 0.3.0: `occ upgrade` is needed (see step 4).

## The "Apps missing compatible version" list (Administration > Overview, shown when a newer Nextcloud is available)
Nextcloud lists every installed app that is not in the app store for the new version, except apps whose folder contains `.git`
(updatenotification APIController: "Ignore apps that are deployed from git"; Installer.php checks `.git/` as a directory too).
Our apps are not in the store, so they all show up. Bumping `<version>` does not help (and forces `occ upgrade`); our declared
range is already 30 to 35. Fix: an empty `.git` directory in each kdvn_ app folder inside the container volume (git cannot track a
path named `.git`, so it is not in the repo). It survives `docker cp` (cp never deletes) but not a recreated volume: after a
restore.sh or a fresh volume run it again for each app (kdvn_directory kdvn_notice kdvn_opinion kdvn_rooms kdvn_sensors kdvn_vision kdvn_visitors):
`docker exec nextcloud-app sh -c 'for a in /var/www/html/custom_apps/kdvn_*; do mkdir -p $a/.git && chown www-data:www-data $a/.git; done'`
Side effect (wanted): the app store can no longer update or remove these apps from the UI.
