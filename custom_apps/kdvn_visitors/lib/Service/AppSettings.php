<?php

declare(strict_types=1);

namespace OCA\KdvnVisitors\Service;

use OCP\IAppConfig;
use OCP\Security\ICrypto;

/** One place for every setting the app stores (oc_appconfig, app "kdvn_visitors"). */
class AppSettings {
	private const APP = 'kdvn_visitors';

	public function __construct(
		private IAppConfig $config,
		private ICrypto $crypto,
	) {
	}

	public function companyName(): string {
		return $this->config->getValueString(self::APP, 'company_name', 'Kinden Vietnam');
	}

	public function officeAddress(): string {
		return $this->config->getValueString(self::APP, 'office_address', '');
	}

	public function talkUser(): string {
		return $this->config->getValueString(self::APP, 'talk_user', '');
	}

	public function talkPassword(): string {
		$encrypted = $this->config->getValueString(self::APP, 'talk_password', '');
		if ($encrypted === '') {
			return '';
		}
		try {
			return $this->crypto->decrypt($encrypted);
		} catch (\Throwable) {
			return '';
		}
	}

	public function hasTalkPassword(): bool {
		return $this->config->getValueString(self::APP, 'talk_password', '') !== '';
	}

	/** Optional override, e.g. "http://localhost" if calling the public URL from inside the container fails. */
	public function talkBaseUrl(): string {
		return rtrim($this->config->getValueString(self::APP, 'talk_base_url', ''), '/');
	}

	/** Group whose members act as reception. Empty = admins only. */
	public function receptionGroup(): string {
		return $this->config->getValueString(self::APP, 'reception_group', '');
	}

	/**
	 * Reception group of each office: building id => group id. Offices not listed use the default
	 * group above. @return array<int, string>
	 */
	public function officeGroups(): array {
		$raw = json_decode($this->config->getValueString(self::APP, 'office_groups', '{}'), true);
		$out = [];
		foreach (is_array($raw) ? $raw : [] as $buildingId => $gid) {
			if (is_string($gid) && $gid !== '') {
				$out[(int)$buildingId] = $gid;
			}
		}
		return $out;
	}

	/** The reception group that serves an office: its own, else the default group. '' = nobody but admins. */
	public function receptionGroupFor(?int $buildingId): string {
		return ($buildingId !== null ? ($this->officeGroups()[$buildingId] ?? '') : '') ?: $this->receptionGroup();
	}

	/** Every group that counts as reception somewhere (the default one and each office's). @return string[] */
	public function allReceptionGroups(): array {
		return array_values(array_unique(array_filter([$this->receptionGroup(), ...array_values($this->officeGroups())])));
	}

	public function setOfficeGroups(array $map): void {
		$clean = [];
		foreach ($map as $buildingId => $gid) {
			if (is_string($gid) && $gid !== '') {
				$clean[(int)$buildingId] = $gid;
			}
		}
		$this->config->setValueString(self::APP, 'office_groups', json_encode($clean, JSON_FORCE_OBJECT));
	}

	/** Staff group of each office (the people working there): building id => group id. Only used to preselect the office in the invite form. @return array<int, string> */
	public function officeStaffGroups(): array {
		$raw = json_decode($this->config->getValueString(self::APP, 'office_staff_groups', '{}'), true);
		$out = [];
		foreach (is_array($raw) ? $raw : [] as $buildingId => $gid) {
			if (is_string($gid) && $gid !== '') {
				$out[(int)$buildingId] = $gid;
			}
		}
		return $out;
	}

	public function setOfficeStaffGroups(array $map): void {
		$clean = [];
		foreach ($map as $buildingId => $gid) {
			if (is_string($gid) && $gid !== '') {
				$clean[(int)$buildingId] = $gid;
			}
		}
		$this->config->setValueString(self::APP, 'office_staff_groups', json_encode($clean, JSON_FORCE_OBJECT));
	}

	/** Users in these groups never show up in the staff search (service accounts, bots, ...). @return string[] */
	public function staffHiddenGroups(): array {
		$raw = json_decode($this->config->getValueString(self::APP, 'staff_hidden_groups', '[]'), true);
		return is_array($raw) ? array_values(array_filter($raw, 'is_string')) : [];
	}

	public function setStaffHiddenGroups(array $gids): void {
		$this->config->setValueString(self::APP, 'staff_hidden_groups', json_encode(array_values(array_unique(array_filter($gids, 'is_string')))));
	}

	public function retentionDays(): int {
		return max(7, $this->config->getValueInt(self::APP, 'retention_days', 90));
	}

	public function officeTimezone(): \DateTimeZone {
		try {
			return new \DateTimeZone($this->config->getValueString(self::APP, 'office_timezone', 'Asia/Ho_Chi_Minh'));
		} catch (\Throwable) {
			return new \DateTimeZone('Asia/Ho_Chi_Minh');
		}
	}

	public function officeTimezoneName(): string {
		return $this->officeTimezone()->getName();
	}

	/** Token of the "Reception desk" Talk conversation of a reception group, created on first use. */
	public function receptionRoomToken(string $gid): string {
		$tokens = json_decode($this->config->getValueString(self::APP, 'reception_room_tokens', '{}'), true);
		if (is_array($tokens) && isset($tokens[$gid]) && is_string($tokens[$gid])) {
			return $tokens[$gid];
		}
		// Before 0.6 there was one conversation, for the one reception group.
		return $gid === $this->receptionGroup() ? $this->config->getValueString(self::APP, 'reception_room_token', '') : '';
	}

	public function setReceptionGroup(string $gid): void {
		if ($gid !== $this->receptionGroup()) {
			$this->config->setValueString(self::APP, 'reception_room_token', ''); // the old conversation was for the old group
		}
		$this->config->setValueString(self::APP, 'reception_group', $gid);
	}

	public function setRetentionDays(int $days): void {
		$this->config->setValueInt(self::APP, 'retention_days', max(7, min(3650, $days)));
	}

	public function setOfficeTimezone(string $name): void {
		new \DateTimeZone($name); // throws if invalid
		$this->config->setValueString(self::APP, 'office_timezone', $name);
	}

	public function setReceptionRoomToken(string $gid, string $token): void {
		$tokens = json_decode($this->config->getValueString(self::APP, 'reception_room_tokens', '{}'), true);
		$tokens = is_array($tokens) ? $tokens : [];
		$tokens[$gid] = $token;
		$this->config->setValueString(self::APP, 'reception_room_tokens', json_encode($tokens, JSON_FORCE_OBJECT));
	}

	// ---------------------------------------------- calendar sync and display

	/** off | room (a meeting room is booked) | all (any outside guest) */
	public function autoPassMode(): string {
		$mode = $this->config->getValueString(self::APP, 'auto_pass_mode', 'room');
		return in_array($mode, ['off', 'room', 'all'], true) ? $mode : 'room';
	}

	/** What the public room display shows about guests: company | names | count */
	public function displayGuestMode(): string {
		$mode = $this->config->getValueString(self::APP, 'display_guest_mode', 'company');
		return in_array($mode, ['company', 'names', 'count'], true) ? $mode : 'company';
	}

	/** What the display shows as the meeting title: title (private events hidden) | booked */
	public function displayTitleMode(): string {
		$mode = $this->config->getValueString(self::APP, 'display_title_mode', 'title');
		return in_array($mode, ['title', 'booked'], true) ? $mode : 'title';
	}

	public function setCalendarSettings(string $autoPass, string $guestMode, string $titleMode): void {
		if (!in_array($autoPass, ['off', 'room', 'all'], true) || !in_array($guestMode, ['company', 'names', 'count'], true)
			|| !in_array($titleMode, ['title', 'booked'], true)) {
			throw new UserError('Unknown option.');
		}
		$this->config->setValueString(self::APP, 'auto_pass_mode', $autoPass);
		$this->config->setValueString(self::APP, 'display_guest_mode', $guestMode);
		$this->config->setValueString(self::APP, 'display_title_mode', $titleMode);
	}

	/**
	 * Working days per building (ISO weekday numbers: 1 = Monday ... 7 = Sunday).
	 * Buildings without a setting use Monday–Friday.
	 * @return array<int, int[]>
	 */
	public function buildingWorkdays(): array {
		$raw = json_decode($this->config->getValueString(self::APP, 'building_workdays', '{}'), true);
		$out = [];
		foreach (is_array($raw) ? $raw : [] as $buildingId => $days) {
			$days = array_values(array_unique(array_filter(array_map('intval', (array)$days), fn ($d) => $d >= 1 && $d <= 7)));
			sort($days);
			if ($days !== []) {
				$out[(int)$buildingId] = $days;
			}
		}
		return $out;
	}

	public function workdaysFor(?int $buildingId): array {
		return $this->buildingWorkdays()[$buildingId ?? -1] ?? [1, 2, 3, 4, 5];
	}

	public function setBuildingWorkdays(array $in): void {
		$clean = [];
		foreach ($in as $buildingId => $days) {
			$days = array_values(array_unique(array_filter(array_map('intval', (array)$days), fn ($d) => $d >= 1 && $d <= 7)));
			if ($days === []) {
				throw new UserError('Every building needs at least one working day.');
			}
			sort($days);
			$clean[(int)$buildingId] = $days;
		}
		$this->config->setValueString(self::APP, 'building_workdays', json_encode($clean, JSON_FORCE_OBJECT));
	}

	/**
	 * Minutes after a visit's end time before a guest still "in the building" is checked out
	 * automatically. 0 = only overnight. Walk-ins and visits without an end time count as 2 hours long.
	 */
	public function autoCheckoutMinutes(): int {
		$minutes = $this->config->getValueInt(self::APP, 'auto_checkout_minutes', 60);
		return in_array($minutes, [0, 30, 60, 120, 240], true) ? $minutes : 60;
	}

	public function setAutoCheckoutMinutes(int $minutes): void {
		if (!in_array($minutes, [0, 30, 60, 120, 240], true)) {
			throw new UserError('Unknown check-out option.');
		}
		$this->config->setValueInt(self::APP, 'auto_checkout_minutes', $minutes);
	}

	/**
	 * Buildings (offices) that have a visitor reception. Visitor passes are only created for rooms
	 * in these buildings. null = not configured yet = every building (the behaviour before 0.4.5).
	 * @return int[]|null
	 */
	public function receptionBuildings(): ?array {
		$raw = $this->config->getValueString(self::APP, 'reception_buildings', '');
		if ($raw === '') {
			return null;
		}
		$ids = json_decode($raw, true);
		return is_array($ids) ? array_values(array_map('intval', $ids)) : null;
	}

	/** Rooms outside any building (no floor/building set) only count while nothing is configured. */
	public function hasReception(?int $buildingId): bool {
		$ids = $this->receptionBuildings();
		return $ids === null || ($buildingId !== null && in_array($buildingId, $ids, true));
	}

	public function setReceptionBuildings(array $ids): void {
		$this->config->setValueString(self::APP, 'reception_buildings', json_encode(array_values(array_unique(array_map('intval', $ids)))));
	}

	public function displayKeyHash(): string {
		return $this->config->getValueString(self::APP, 'display_key_hash', '');
	}

	public function displayKeyCreatedAt(): int {
		return $this->config->getValueInt(self::APP, 'display_key_created_at', 0);
	}

	public function setDisplayKeyHash(string $hash): void {
		$this->config->setValueString(self::APP, 'display_key_hash', $hash, false, true);
		$this->config->setValueInt(self::APP, 'display_key_created_at', time());
	}

	/** Key of the interactive (touch) room display. Separate from the read-only display key, so each can be revoked alone. */
	public function touchKeyHash(): string {
		return $this->config->getValueString(self::APP, 'touch_key_hash', '');
	}

	public function touchKeyCreatedAt(): int {
		return $this->config->getValueInt(self::APP, 'touch_key_created_at', 0);
	}

	public function setTouchKeyHash(string $hash): void {
		$this->config->setValueString(self::APP, 'touch_key_hash', $hash, false, true);
		$this->config->setValueInt(self::APP, 'touch_key_created_at', time());
	}

	// ------------------------------------------------ office TV notice (arrival feed)

	/** Key of the arrival feed read by the office TVs (/tv/{key}/arrivals). Separate from every other key. */
	public function tvKeyHash(): string {
		return $this->config->getValueString(self::APP, 'tv_key_hash', '');
	}

	public function tvKeyCreatedAt(): int {
		return $this->config->getValueInt(self::APP, 'tv_key_created_at', 0);
	}

	public function setTvKeyHash(string $hash): void {
		$this->config->setValueString(self::APP, 'tv_key_hash', $hash, false, true);
		$this->config->setValueInt(self::APP, 'tv_key_created_at', time());
	}

	/**
	 * TV areas. A host belongs to every area that lists one of their groups or department codes.
	 * @return list<array{slug: string, label: string, groups: list<string>, departments: list<string>, building: ?int}>
	 */
	public function tvAreas(): array {
		$raw = json_decode($this->config->getValueString(self::APP, 'tv_areas', '[]'), true);
		$out = [];
		foreach (is_array($raw) ? $raw : [] as $a) {
			if (is_array($a) && is_string($a['slug'] ?? null) && $a['slug'] !== '') {
				$out[] = [
					'slug' => $a['slug'],
					'label' => (string)($a['label'] ?? $a['slug']),
					'groups' => array_values(array_map('strval', (array)($a['groups'] ?? []))),
					'departments' => array_values(array_map('strval', (array)($a['departments'] ?? []))),
					'building' => isset($a['building']) ? (int)$a['building'] : null,
				];
			}
		}
		return $out;
	}

	/** Text form for the admin page: one area per line, "slug | label | dept:CODE, group, ... | building id (optional)". */
	public function tvAreasText(): string {
		return implode("\n", array_map(
			fn ($a) => $a['slug'] . ' | ' . $a['label'] . ' | ' . implode(', ', array_merge(array_map(fn ($c) => 'dept:' . $c, $a['departments']), $a['groups'])) . ($a['building'] !== null ? ' | ' . $a['building'] : ''),
			$this->tvAreas()
		));
	}

	/** Parses the admin text into areas. Throws UserError on a bad line; group names are checked by the caller. */
	public static function parseTvAreas(string $text): array {
		$out = [];
		$seen = [];
		foreach (preg_split('/\R/u', $text) ?: [] as $n => $line) {
			if (trim($line) === '') {
				continue;
			}
			$p = array_map('trim', explode('|', $line));
			if (!preg_match('/^[a-z0-9-]{1,20}$/', $p[0])) {
				throw new UserError('Line ' . ($n + 1) . ': the short name must be 1 to 20 characters: a-z, 0-9 or "-".');
			}
			if (isset($seen[$p[0]])) {
				throw new UserError('Line ' . ($n + 1) . ': the short name "' . $p[0] . '" is used twice.');
			}
			$seen[$p[0]] = true;
			$groups = [];
			$departments = [];
			foreach (array_map('trim', explode(',', $p[2] ?? '')) as $entry) {
				if (preg_match('/^dept:\s*(.*)$/iu', $entry, $m)) {
					$code = mb_strtoupper($m[1]);
					if (!preg_match('/^[A-Z0-9._-]{1,16}$/', $code)) {
						throw new UserError('Line ' . ($n + 1) . ': "' . $entry . '" is not a department code. Write it like dept:CA00-01.');
					}
					$departments[] = $code;
				} elseif ($entry !== '') {
					$groups[] = $entry;
				}
			}
			if ($groups === [] && $departments === []) {
				throw new UserError('Line ' . ($n + 1) . ': give at least one department code or group.');
			}
			$building = ($p[3] ?? '') !== '' ? (int)$p[3] : null;
			$out[] = ['slug' => $p[0], 'label' => ($p[1] ?? '') !== '' ? mb_substr($p[1], 0, 60) : $p[0], 'groups' => array_values(array_unique($groups)), 'departments' => array_values(array_unique($departments)), 'building' => $building];
		}
		return $out;
	}

	/** Area whose TV also shows guests that have no host (walk-ins and deliveries for "reception"): GA/HR. '' = none. */
	public function tvReceptionArea(): string {
		return $this->config->getValueString(self::APP, 'tv_reception_area', '');
	}

	public function tvWindowMinutes(): int {
		return max(1, min(30, $this->config->getValueInt(self::APP, 'tv_window_min', 5)));
	}

	public function tvShowHost(): bool {
		return $this->config->getValueString(self::APP, 'tv_show_host', '1') === '1';
	}

	public function tvShowCompany(): bool {
		return $this->config->getValueString(self::APP, 'tv_show_company', '1') === '1';
	}

	/** @return list<string> languages the TV page should show (vi, en, ja) */
	public function tvLangs(): array {
		$langs = array_values(array_intersect(['vi', 'en', 'ja'], explode(',', $this->config->getValueString(self::APP, 'tv_langs', 'vi,en'))));
		return $langs === [] ? ['vi'] : $langs;
	}

	/** @param list<array> $areas from parseTvAreas() */
	public function setTv(array $areas, string $receptionArea, int $window, bool $showHost, bool $showCompany, array $langs): void {
		$slugs = array_column($areas, 'slug');
		if ($receptionArea !== '' && !in_array($receptionArea, $slugs, true)) {
			throw new UserError('The reception area "' . $receptionArea . '" is not in the list of areas.');
		}
		$langs = array_values(array_intersect(['vi', 'en', 'ja'], $langs));
		if ($langs === []) {
			throw new UserError('Choose at least one language.');
		}
		$this->config->setValueString(self::APP, 'tv_areas', json_encode($areas, JSON_UNESCAPED_UNICODE));
		$this->config->setValueString(self::APP, 'tv_reception_area', $receptionArea);
		$this->config->setValueInt(self::APP, 'tv_window_min', max(1, min(30, $window)));
		$this->config->setValueString(self::APP, 'tv_show_host', $showHost ? '1' : '0');
		$this->config->setValueString(self::APP, 'tv_show_company', $showCompany ? '1' : '0');
		$this->config->setValueString(self::APP, 'tv_langs', implode(',', $langs));
	}

	// ------------------------------------------------ department list for the TV areas (HN Odoo, read-only)

	public function departmentUrl(): string {
		return rtrim($this->config->getValueString(self::APP, 'department_url', ''), '/');
	}

	public function departmentDb(): string {
		return $this->config->getValueString(self::APP, 'department_db', '');
	}

	public function departmentUser(): string {
		return $this->config->getValueString(self::APP, 'department_user', '');
	}

	public function departmentPassword(): string {
		$encrypted = $this->config->getValueString(self::APP, 'department_password', '');
		if ($encrypted === '') {
			return '';
		}
		try {
			return $this->crypto->decrypt($encrypted);
		} catch (\Throwable) {
			return '';
		}
	}

	public function hasDepartmentPassword(): bool {
		return $this->config->getValueString(self::APP, 'department_password', '') !== '';
	}

	public function departmentSourceReady(): bool {
		return $this->departmentUrl() !== '' && $this->departmentDb() !== '' && $this->departmentUser() !== '' && $this->hasDepartmentPassword();
	}

	/** An empty password keeps the saved one, unless the address or the user changed (never send it somewhere new). */
	public function setDepartmentSource(string $url, string $db, string $user, string $password): void {
		$url = rtrim(trim($url), '/');
		if ($url !== '' && !preg_match('#^https?://[^/\s@]+$#i', $url)) {
			throw new UserError('Use the Odoo address without a path, for example https://odoo.example.com');
		}
		$changed = $url !== $this->departmentUrl() || trim($user) !== $this->departmentUser();
		if ($password === '' && $changed && $this->hasDepartmentPassword()) {
			throw new UserError('The address or user changed: type the password again.');
		}
		$this->config->setValueString(self::APP, 'department_url', $url);
		$this->config->setValueString(self::APP, 'department_db', trim($db));
		$this->config->setValueString(self::APP, 'department_user', trim($user));
		if ($password !== '') {
			$this->config->setValueString(self::APP, 'department_password', $this->crypto->encrypt($password), false, true);
		}
		$this->setDepartmentLastTry(0);
	}

	public function departmentLastTry(): int {
		return $this->config->getValueInt(self::APP, 'department_last_try', 0);
	}

	public function setDepartmentLastTry(int $at): void {
		$this->config->setValueInt(self::APP, 'department_last_try', $at);
	}

	/** @return array{at: int, codes: list<string>, users: array<string, list<string>>} last good list (lazy: loaded only when asked for) */
	public function departmentList(): array {
		$raw = json_decode($this->config->getValueString(self::APP, 'department_list', '', true), true);
		return [
			'at' => (int)($raw['at'] ?? 0),
			'codes' => array_map('strval', (array)($raw['codes'] ?? [])),
			'users' => (array)($raw['users'] ?? []),
		];
	}

	public function setDepartmentList(array $list): void {
		$this->config->setValueString(self::APP, 'department_list', json_encode($list, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), true, true);
	}

	// ------------------------------------------------ tablet / pass appearance

	public const DEFAULT_ACCENT = '#017101'; // Kinden green, from the logo

	/**
	 * Simple look-and-feel settings for the tablet and the guest pass.
	 * Empty texts mean "use the built-in text".
	 */
	public function appearance(): array {
		$get = fn (string $key, string $default = '') => $this->config->getValueString(self::APP, $key, $default);
		$texts = [];
		foreach (Texts::LANGUAGES as $lang) {
			$texts[$lang] = ['title' => $get('kiosk_title_' . $lang), 'message' => $get('kiosk_message_' . $lang)];
		}
		$accent = $get('accent_color', self::DEFAULT_ACCENT);
		return [
			'accent' => $accent,
			'accentText' => self::readableTextOn($accent),
			'showLogo' => $get('show_logo', '1') === '1',
			'walkIn' => $get('kiosk_walk_in', '1') === '1',
			'checkOut' => $get('kiosk_check_out', '1') === '1',
			'service' => $this->serviceEnabled(),
			'serviceKinds' => $this->serviceCompanies(),
			'texts' => $texts,
		];
	}

	/** White text on dark colors, dark text on light colors (WCAG relative luminance). */
	public static function readableTextOn(string $hex): string {
		if (!preg_match('/^#([0-9a-f]{2})([0-9a-f]{2})([0-9a-f]{2})$/i', $hex, $m)) {
			return '#ffffff';
		}
		$channel = function (string $h): float {
			$c = hexdec($h) / 255;
			return $c <= 0.03928 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4;
		};
		$luminance = 0.2126 * $channel($m[1]) + 0.7152 * $channel($m[2]) + 0.0722 * $channel($m[3]);
		// Contrast with white = 1.05 / (L + 0.05); pick white while it reaches 4.5:1.
		return (1.05 / ($luminance + 0.05)) >= 4.5 ? '#ffffff' : '#141614';
	}

	// ------------------------------------------------ "Delivery and service" button on the reception tablet

	/** The kinds of service visit, in the order shown on the tablet. */
	public const SERVICE_KINDS = ['delivery', 'supplier', 'technician', 'building'];
	private const SERVICE_DEFAULTS = [
		'delivery' => ['Vietnam Post', 'Viettel Post', 'GHN', 'J&T Express', 'Grab', 'ShopeeFood'],
		'supplier' => [],
		'technician' => ['Viettel', 'VNPT', 'FPT'],
		'building' => [],
	];

	public function serviceEnabled(): bool {
		return $this->config->getValueString(self::APP, 'kiosk_service', '0') === '1';
	}

	/** @return array<string, list<string>> kind => company names shown as one-tap chips (an empty list = only "Other") */
	public function serviceCompanies(): array {
		$raw = json_decode($this->config->getValueString(self::APP, 'service_companies', ''), true);
		$out = [];
		foreach (self::SERVICE_KINDS as $kind) {
			$list = is_array($raw) && isset($raw[$kind]) && is_array($raw[$kind]) ? $raw[$kind] : self::SERVICE_DEFAULTS[$kind];
			$out[$kind] = array_values(array_filter(array_map(fn ($x) => is_string($x) ? trim($x) : '', $list), fn ($x) => $x !== ''));
		}
		return $out;
	}

	public function setAppearance(array $in): void {
		$accent = (string)($in['accent'] ?? self::DEFAULT_ACCENT);
		if (!preg_match('/^#[0-9a-fA-F]{6}$/', $accent)) {
			throw new UserError('The accent color must look like #017101.');
		}
		$set = fn (string $key, string $value) => $this->config->setValueString(self::APP, $key, $value);
		$set('accent_color', strtolower($accent));
		$set('show_logo', !empty($in['showLogo']) ? '1' : '0');
		$set('kiosk_walk_in', !empty($in['walkIn']) ? '1' : '0');
		$set('kiosk_check_out', !empty($in['checkOut']) ? '1' : '0');
		$set('kiosk_service', !empty($in['service']) ? '1' : '0');
		if (isset($in['serviceCompanies']) && is_array($in['serviceCompanies'])) {
			$clean = [];
			foreach (self::SERVICE_KINDS as $kind) {
				$lines = is_array($in['serviceCompanies'][$kind] ?? null) ? $in['serviceCompanies'][$kind] : [];
				$names = [];
				foreach ($lines as $line) {
					$name = mb_substr(trim((string)$line), 0, 60);
					if ($name !== '' && !in_array($name, $names, true)) {
						$names[] = $name;
					}
				}
				$clean[$kind] = array_slice($names, 0, 12);
			}
			$set('service_companies', json_encode($clean, JSON_UNESCAPED_UNICODE));
		}
		foreach (Texts::LANGUAGES as $lang) {
			$text = $in['texts'][$lang] ?? [];
			$set('kiosk_title_' . $lang, mb_substr(trim((string)($text['title'] ?? '')), 0, 120));
			$set('kiosk_message_' . $lang, mb_substr(trim((string)($text['message'] ?? '')), 0, 300));
		}
	}

	// ------------------------------------------------ optional second tab on the reception tablet

	/**
	 * An optional second tab on the reception tablet (label + address of a page shown inside the tablet page).
	 * The iPad runs in kiosk mode and cannot open other browser tabs, so the page is framed. Empty url = no tab.
	 * Kept apart from appearance(): the address may hold a secret key (a touch display link) and appearance()
	 * also feeds the public guest pass.
	 *
	 * @return array{label: string, url: string}
	 */
	public function kioskTab(): array {
		return [
			'label' => $this->config->getValueString(self::APP, 'kiosk_tab_label', ''),
			'url' => $this->config->getValueString(self::APP, 'kiosk_tab_url', ''),
		];
	}

	/** @throws UserError when the address is not an https address or a path on this server */
	public function setKioskTab(array $in): void {
		$url = trim((string)($in['url'] ?? ''));
		$label = mb_substr(trim((string)($in['label'] ?? '')), 0, 40);
		if ($url !== '') {
			// https only: the tablet page is https, so the browser would block an http page inside it anyway.
			$ok = mb_strlen($url) <= 600 && !preg_match('/[\s<>"\'\\\\]/', $url)
				&& (preg_match('#^https://[^/?\#]+#i', $url) === 1 || preg_match('#^/(?!/)#', $url) === 1);
			if (!$ok) {
				throw new UserError('The tablet tab address must start with https:// (or be a path on this server such as /apps/...), with no spaces.');
			}
		}
		$this->config->setValueString(self::APP, 'kiosk_tab_label', $label);
		$this->config->setValueString(self::APP, 'kiosk_tab_url', $url, false, true);
	}

	// ------------------------------------------------ purpose of visit, host privacy

	public const DEFAULT_PURPOSES = "Meeting | Họp | 会議\nSales | Bán hàng | 営業\nInterview | Phỏng vấn | 面接\nDelivery | Giao hàng | 配達";

	/** The list exactly as typed in the settings: one purpose per line, "English | Tiếng Việt | 日本語". */
	public function purposesText(): string {
		return $this->config->getValueString(self::APP, 'purpose_options', self::DEFAULT_PURPOSES);
	}

	/**
	 * Purposes for the drop-down. The English label is what gets stored with the visit, so reception
	 * reads one language whatever language the guest used.
	 * @return list<array{value: string, labels: array<string, string>}>
	 */
	public function purposes(): array {
		$out = [];
		foreach (preg_split('/\R/u', $this->purposesText()) ?: [] as $line) {
			$parts = array_map('trim', explode('|', $line));
			if ($parts[0] === '') {
				continue;
			}
			$out[] = ['value' => $parts[0], 'labels' => [
				'en' => $parts[0],
				'vi' => ($parts[1] ?? '') !== '' ? $parts[1] : $parts[0],
				'ja' => ($parts[2] ?? '') !== '' ? $parts[2] : $parts[0],
			]];
		}
		return $out;
	}

	public function setPurposesText(string $text): void {
		$lines = array_filter(array_map(fn ($l) => mb_substr(trim($l), 0, 120), preg_split('/\R/u', $text) ?: []), fn ($l) => $l !== '' && !str_starts_with($l, '|'));
		if (count($lines) > 20) {
			throw new UserError('Use at most 20 purposes of visit.');
		}
		$this->config->setValueString(self::APP, 'purpose_options', implode("\n", $lines));
	}

	/** full = show staff names on the tablet; masked = "N*** V*** A***" (guest still picks by recognising it). */
	public function hostNamePrivacy(): string {
		return $this->config->getValueString(self::APP, 'host_name_privacy', 'full') === 'masked' ? 'masked' : 'full';
	}

	public function setHostNamePrivacy(string $mode): void {
		if (!in_array($mode, ['full', 'masked'], true)) {
			throw new UserError('Unknown privacy option.');
		}
		$this->config->setValueString(self::APP, 'host_name_privacy', $mode);
	}

	/**
	 * Tablet keys: one per office (building id => [hash, createdAt]). The key from before 0.6 has
	 * no office: it counts as "unassigned" (office unknown, default reception group).
	 * @return array<string, array{hash: string, at: int}> keyed by building id, '' = unassigned
	 */
	public function kioskKeys(): array {
		$out = [];
		$legacy = $this->config->getValueString(self::APP, 'kiosk_key_hash', '');
		if ($legacy !== '') {
			$out[''] = ['hash' => $legacy, 'at' => $this->config->getValueInt(self::APP, 'kiosk_key_created_at', 0)];
		}
		$raw = json_decode($this->config->getValueString(self::APP, 'kiosk_keys', '{}'), true);
		foreach (is_array($raw) ? $raw : [] as $buildingId => $entry) {
			if (is_array($entry) && is_string($entry['hash'] ?? null) && $entry['hash'] !== '') {
				$out[(string)(int)$buildingId] = ['hash' => $entry['hash'], 'at' => (int)($entry['at'] ?? 0)];
			}
		}
		return $out;
	}

	/**
	 * Which office a tablet key belongs to. null = key not valid.
	 * @return array{building: ?int}|null
	 */
	public function kioskOffice(string $key): ?array {
		$hash = hash('sha256', $key);
		foreach ($this->kioskKeys() as $buildingId => $entry) {
			if (hash_equals($entry['hash'], $hash)) {
				return ['building' => $buildingId === '' ? null : (int)$buildingId];
			}
		}
		return null;
	}

	public function setCompanyName(string $value): void {
		$this->config->setValueString(self::APP, 'company_name', $value);
	}

	public function setOfficeAddress(string $value): void {
		$this->config->setValueString(self::APP, 'office_address', $value);
	}

	public function setTalkUser(string $value): void {
		$this->config->setValueString(self::APP, 'talk_user', $value);
	}

	public function setTalkPassword(string $plain): void {
		// Encrypted with the instance secret, and marked sensitive so it is hidden in occ/config listings.
		$this->config->setValueString(self::APP, 'talk_password', $this->crypto->encrypt($plain), false, true);
	}

	// ------------------------------------------------ face recognition for the touch screen (Odoo)

	/** Base URL of the Odoo server, e.g. https://odoo.example.com (no path). */
	public function faceUrl(): string {
		return rtrim($this->config->getValueString(self::APP, 'face_url', ''), '/');
	}

	public function faceEnabled(): bool {
		return $this->config->getValueString(self::APP, 'face_enabled', '0') === '1';
	}

	public function faceKey(): string {
		$encrypted = $this->config->getValueString(self::APP, 'face_key', '');
		if ($encrypted === '') {
			return '';
		}
		try {
			return $this->crypto->decrypt($encrypted);
		} catch (\Throwable) {
			return '';
		}
	}

	public function hasFaceKey(): bool {
		return $this->config->getValueString(self::APP, 'face_key', '') !== '';
	}

	/** Switched on, with an address and a key: the touch page offers the camera. */
	public function faceReady(): bool {
		return $this->faceEnabled() && $this->faceUrl() !== '' && $this->hasFaceKey();
	}

	/** The name tag QR is accepted on touch screens (same Odoo address and key as the face check; Odoo has its own switch too). */
	public function badgeEnabled(): bool {
		return $this->config->getValueString(self::APP, 'badge_enabled', '0') === '1';
	}

	public function badgeReady(): bool {
		return $this->badgeEnabled() && $this->faceUrl() !== '' && $this->hasFaceKey();
	}

	/** @param string|null $key null or '' keeps the saved key */
	public function setFace(bool $enabled, string $url, ?string $key, bool $badge = false): void {
		$url = rtrim(trim($url), '/');
		if ($url !== '' && !preg_match('#^https?://[^/\s]+$#i', $url)) {
			throw new UserError('Use the Odoo address without a path, for example https://odoo.example.com');
		}
		$this->config->setValueString(self::APP, 'face_url', $url);
		$this->config->setValueString(self::APP, 'face_enabled', $enabled ? '1' : '0');
		$this->config->setValueString(self::APP, 'badge_enabled', $badge ? '1' : '0');
		if ($key !== null && trim($key) !== '') {
			$this->config->setValueString(self::APP, 'face_key', $this->crypto->encrypt(trim($key)), false, true);
		}
	}

	/** Replaces the tablet key of an office (the old link stops working). */
	public function setKioskKeyHash(int $buildingId, string $hash): void {
		$raw = json_decode($this->config->getValueString(self::APP, 'kiosk_keys', '{}'), true);
		$raw = is_array($raw) ? $raw : [];
		$raw[(string)$buildingId] = ['hash' => $hash, 'at' => time()];
		$this->config->setValueString(self::APP, 'kiosk_keys', json_encode($raw, JSON_FORCE_OBJECT), false, true);
	}
}
