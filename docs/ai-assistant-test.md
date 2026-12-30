# Test: Nextcloud Assistant with Ollama on Thanh's MacBook (draft, 2026-12-03)

Goal: try the Nextcloud Assistant (text generation, summaries) on production .247 while Thanh is in the office, using a
model that runs on his MacBook (Apple M5 Max, 64 GB; Ollama, models `qwen3.8:27b` and `gemma4:e4b`).
Nothing here has been run. Show each server command and wait for approval (CLAUDE.md rules).

Checked 2026-12-03 against the app store for Nextcloud 35.0.3: `assistant` 4.2.0 (needs 35-36), `integration_openai` 5.0.0
(needs 35). `context_chat` is NOT part of this test.

## What flows where
Browser -> Nextcloud (.247) -> Assistant creates a task -> `integration_openai` sends an OpenAI-style request ->
Ollama on the Mac (`http://<MAC_IP>:11434/v1`) -> answer comes back. The Mac must be awake, on power and on the office
network for the whole test. Everything typed into the Assistant leaves .247 and reaches the Mac: use test text only.

## A. At home, before the office (Mac only, safe)
1. Models downloaded: `ollama list` shows `qwen3.8:27b` and `gemma4:e4b`.
2. Speed check: `ollama run qwen3.8:27b --verbose "Tóm tắt trong 3 câu: ..."` and note the `eval rate` (tokens/s).
3. Keep the model loaded: `launchctl setenv OLLAMA_KEEP_ALIVE 30m` then `brew services restart ollama` (first answer is
   slow otherwise while the 18 GB load).

## B. Mac side at the office
1. Find the Mac's office IP (System Settings > Network, or `ipconfig getifaddr en0`). It can change (DHCP): ask IT for a
   reservation, or re-check each time. Write it here: MAC_IP = ________
2. Let Ollama listen on the LAN. By default it listens on 127.0.0.1 only (checked), so .247 cannot reach it.
   Ollama has NO password: anyone on that network could use it. Restrict it to .247 (choose one at the office):
   - macOS Firewall is app-based, not IP-based: not enough on its own.
   - A `pf` rule that allows 172.16.10.247 to port 11434 and blocks the rest (we write it together), or
   - Tailscale: install on .247 only if the company allows it; then bind Ollama to the Tailscale IP.
   Then set the bind address: `launchctl setenv OLLAMA_HOST 0.0.0.0:11434` and `brew services restart ollama`.
   Check: `lsof -iTCP:11434 -sTCP:LISTEN -n -P` must show the new address.
3. Keep the Mac awake and plugged in: `caffeinate -dis` in a spare terminal.

## C. Reachability test from the server (read-only, only a GET)
Known (Thanh, at the office): the Mac can reach the office network over the KDVN wifi (Mac -> server direction). The
Assistant needs the opposite direction, .247 -> Mac, which wifi client isolation or a separate VLAN can block. Not yet tested.
`docker exec nextcloud-app curl -sS -m 5 http://<MAC_IP>:11434/api/version`
Expect `{"version":"0.40.19"}`. If it times out: the firewall or the IP is wrong. Do not go on until this works.

## D. Nextcloud side (server: /home/kdvn_admin/nextcloud-stack)
Read-only first:
1. `docker exec -u www-data nextcloud-app php occ app:list | grep -E 'assistant|integration_openai'` (expect none)
2. `docker exec -u www-data nextcloud-app php occ config:system:get allow_local_remote_servers` (empty = not set)
3. `docker exec -u www-data nextcloud-app php occ config:app:get core backgroundjobs_mode` (expect `cron`).
   Assistant tasks are background jobs; with plain 5-minute cron an answer can take minutes. For the test run a worker in a
   second terminal (see step 8; verify the command exists with `occ list | grep taskprocessing`).

Backup (needs Thanh's explicit approval; say when done):
4. `backup.sh` plus stack-back, and check the files are not empty. NEVER `backup-nextcloud.sh` (legacy, corrupts dumps).
   The app install adds tables and settings, so this is the rollback point.

Changes (each needs approval; no maintenance mode, no restart expected):
5. Tell Thanh first: `allow_local_remote_servers` also applies to EVERY server-side request Nextcloud makes. Then
   `docker exec -u www-data nextcloud-app php occ config:system:set allow_local_remote_servers --value=true --type=boolean`
   (this is also needed later for kdvn_sensors; the rollback in section F only removes it if it was not set before).
6. Install without enabling for everybody (verify the flag first with `occ app:install --help`):
   `docker exec -u www-data nextcloud-app php occ app:install --keep-disabled integration_openai`
   `docker exec -u www-data nextcloud-app php occ app:install --keep-disabled assistant`
   Apps from the store land in custom_apps (the volume), as for our own apps.
7. Enable ONLY for a test group (create `AI-Test` with Thanh in it, in Nextcloud or Authentik):
   `docker exec -u www-data nextcloud-app php occ app:enable --groups=AI-Test integration_openai`
   `docker exec -u www-data nextcloud-app php occ app:enable --groups=AI-Test assistant`
   Other users must not see the Assistant icon: check with a normal account.
8. Configure in the web UI: Administration settings > Artificial intelligence (or Connected accounts / OpenAI):
   - Service URL: `http://<MAC_IP>:11434/v1`
   - API key: empty or any text (Ollama ignores it). Never paste a real key anywhere.
   - Default model: `qwen3.8:27b`; for quick tests choose `gemma4:e4b`.
   - Leave image, speech and transcription OFF; only text generation.
   Worker for fast answers, in a second terminal during the test:
   `docker exec -u www-data nextcloud-app php occ taskprocessing:worker` (stop it with Ctrl+C afterwards)

## E. Test
As a member of AI-Test: open the Assistant (the sparkle icon in the top bar), try
1. a short Vietnamese summary of a pasted paragraph (test text, not company documents),
2. rewrite / change tone, 3. translate vi to en and ja, 4. ask the same with `gemma4:e4b` and compare speed and quality.
Watch: `docker exec -u www-data nextcloud-app php occ log:tail` (lines with `integration_openai`),
and on the Mac `ollama ps` and Activity Monitor (GPU history) for the load.
Judge: answer time, Vietnamese quality, whether the Mac stays usable, whether the server shows any slowdown.

## F. Rollback (all of it)
1. `occ app:disable assistant integration_openai`; then `occ app:remove` for both if not wanted.
2. `occ config:system:delete allow_local_remote_servers` ONLY if this test set it and kdvn_sensors is not deployed.
3. Mac: `launchctl unsetenv OLLAMA_HOST`, `brew services restart ollama` (back to 127.0.0.1), remove the `pf` rule, stop `caffeinate`.
4. If anything else looks wrong: restore from the backup of step 4 (restore.sh runbook), after approval.

## Open questions for Thanh
- Is it acceptable that test prompts travel to a personal laptop? (test text only)
- Which group is the test group? Is a Tailscale node on .247 allowed?
- Maintenance window is still TODO in CLAUDE.md: the app install should not need one, but pick a quiet hour.
- If the Assistant is liked, a permanent host (the NUC at home is not reachable from the office LAN; a small GPU/Mac
  server in the office would be) is a separate decision.

---

## RUN LOG 2026-12-04 (supersedes the "nothing run / expect none" assumptions above)

State found on .247 before the test (read-only checks): `assistant` 4.2.0 and `integration_openai` 5.0.0 were ALREADY installed and
enabled for everyone (`enabled: yes`); `allow_local_remote_servers` was already `true`; background jobs mode `cron`.
`integration_openai` pointed at an older backend `http://172.16.26.11:8080/api` (model `nextcloud-writer`), not needed any more (Thanh).
Group `AI Review` already existed (doan-thi-my-lien, nguyen-duc-phuong).

Checks passed: Mac on the office LAN (172.16.10.90, same subnet as .247), `llm-share` running (Ollama on *:11434, NO password, no pf rule yet),
`docker exec nextcloud-app curl http://172.16.10.90:11434/api/version` -> 0.40.19 (so .247 -> Mac works over the KDVN wifi).

Changes made (all by occ, no maintenance mode, no fresh backup: rollback point = the 2026-12-03 18:00 daily backup + the saved old values):
1. `group:adduser "AI Review" truong-quang-thanh`  (rollback: `group:removeuser`)
2. `app:enable --groups="AI Review" assistant`  (was `yes` = everyone; rollback: `app:enable assistant`)
3. `integration_openai`: `url` http://172.16.26.11:8080/api -> http://172.16.10.90:11434/v1; `default_completion_model_id`
   nextcloud-writer -> gemma4:e4b; `request_timeout` 240 -> 60 (so a missing Mac fails in ~1 min).
   Old values (incl. api_key, basic-auth password) are in the Mac scratchpad `nc-integration_openai-before.json` / `nc-assistant-before.json`
   (permissions 600; do not share). `integration_openai` itself is still enabled for all (admin-only settings, no user UI).
4. `taskprocessing:worker` run from the Mac for 1 h (`timeout 3600`), stops by itself.

Open / decisions:
- The MacBook goes home with Thanh: outside office hours the Assistant fails (error after <= 60 s). The 3 AI Review users were to be told.
- Permanent office host: only after the Mac test is judged OK (Thanh, 2026-12-04).
- Optional later: cron on .247 to disable/enable the Assistant by schedule; pf rule to restrict Ollama to .247.
- When the test is over: `llm-normal` on the Mac (closes the LAN bind). Decide what `url` should be afterwards (revert to old values or leave).
- Watch `max_tokens` (2000) with thinking models: raise it if answers are cut off (same cause as in the Odoo material module).
