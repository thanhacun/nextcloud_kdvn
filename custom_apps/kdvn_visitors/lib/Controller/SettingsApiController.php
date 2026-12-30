<?php

declare(strict_types=1);

namespace OCA\KdvnVisitors\Controller;

use OCA\KdvnVisitors\Service\AppSettings;
use OCA\KdvnVisitors\Service\Branding;
use OCA\KdvnVisitors\Service\RoomCatalog;
use OCA\KdvnVisitors\Service\FaceRelay;
use OCA\KdvnVisitors\Service\DepartmentDirectory;
use OCA\KdvnVisitors\Service\TalkService;
use OCA\KdvnVisitors\Service\UserError;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\DataResponse;
use OCP\IGroupManager;
use OCP\IRequest;
use OCP\IURLGenerator;
use OCP\IUserManager;
use OCP\IUserSession;
use OCP\Security\ISecureRandom;

/**
 * Admin settings. No attributes = Nextcloud's default: admins only, CSRF checked.
 */
class SettingsApiController extends Controller {
	/** A 64x64 gray JPEG without a face, for testFace(). */
	private const BLANK_JPEG = '/9j/4AAQSkZJRgABAgAAAQABAAD//gAQTGF2YzYyLjExLjEwMAD/2wBDAAgEBAQEBAUFBQUFBQYGBgYGBgYGBgYGBgYHBwcICAgHBwcGBgcHCAgICAkJCQgICAgJCQoKCgwMCwsODg4RERT/xABKAAEAAAAAAAAAAAAAAAAAAAAAAQEAAAAAAAAAAAAAAAAAAAAAEAEAAAAAAAAAAAAAAAAAAAAAEQEAAAAAAAAAAAAAAAAAAAAA/8AAEQgAQABAAwEiAAIRAAMRAP/aAAwDAQACEQMRAD8AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA/9k=';

	public function __construct(
		string $appName,
		IRequest $request,
		private AppSettings $settings,
		private Branding $branding,
		private RoomCatalog $rooms,
		private TalkService $talk,
		private FaceRelay $face,
		private IUserManager $userManager,
		private IGroupManager $groupManager,
		private IUserSession $userSession,
		private ISecureRandom $random,
		private DepartmentDirectory $departments,
		private IURLGenerator $urlGenerator,
	) {
		parent::__construct($appName, $request);
	}

	public function save(
		string $companyName = '',
		string $officeAddress = '',
		string $talkUser = '',
		string $talkPassword = '',
		string $receptionGroup = '',
		int $retentionDays = 90,
		string $officeTimezone = 'Asia/Ho_Chi_Minh',
		array $appearance = [],
		string $autoPassMode = 'room',
		string $displayGuestMode = 'company',
		string $displayTitleMode = 'title',
		array $buildingWorkdays = [],
		int $autoCheckoutMinutes = 60,
		?array $receptionBuildings = null,
		?string $purposes = null,
		string $hostNamePrivacy = 'full',
		?array $officeGroups = null,
		?array $officeStaffGroups = null,
		?array $staffHiddenGroups = null,
		?array $kioskTab = null,
	): DataResponse {
		$companyName = trim($companyName);
		$talkUser = trim($talkUser);
		if ($receptionGroup !== '' && !$this->groupManager->groupExists($receptionGroup)) {
			return new DataResponse(['message' => "There is no group \"$receptionGroup\"."], Http::STATUS_BAD_REQUEST);
		}
		foreach (array_merge($officeGroups ?? [], $officeStaffGroups ?? [], $staffHiddenGroups ?? []) as $gid) {
			if ($gid !== '' && !$this->groupManager->groupExists((string)$gid)) {
				return new DataResponse(['message' => "There is no group \"$gid\"."], Http::STATUS_BAD_REQUEST);
			}
		}
		if (!in_array($officeTimezone, \DateTimeZone::listIdentifiers(), true)) {
			return new DataResponse(['message' => 'Unknown time zone. Use a name like Asia/Ho_Chi_Minh.'], Http::STATUS_BAD_REQUEST);
		}
		if ($companyName === '') {
			return new DataResponse(['message' => 'Company name is required.'], Http::STATUS_BAD_REQUEST);
		}
		if ($talkUser !== '' && !$this->userManager->userExists($talkUser)) {
			return new DataResponse(['message' => "There is no Nextcloud user \"$talkUser\"."], Http::STATUS_BAD_REQUEST);
		}
		$this->settings->setCompanyName(mb_substr($companyName, 0, 255));
		$this->settings->setOfficeAddress(mb_substr(trim($officeAddress), 0, 500));
		$this->settings->setTalkUser($talkUser);
		if ($talkPassword !== '') {
			$this->settings->setTalkPassword($talkPassword); // empty = keep the saved one
		}
		$this->settings->setReceptionGroup($receptionGroup);
		$this->settings->setRetentionDays($retentionDays);
		$this->settings->setOfficeTimezone($officeTimezone);
		try {
			$this->settings->setAppearance($appearance);
			if ($kioskTab !== null) {
				$this->settings->setKioskTab($kioskTab);
			}
			$this->settings->setCalendarSettings($autoPassMode, $displayGuestMode, $displayTitleMode);
			$this->settings->setAutoCheckoutMinutes($autoCheckoutMinutes);
			$this->settings->setHostNamePrivacy($hostNamePrivacy);
			if ($purposes !== null) {
				$this->settings->setPurposesText($purposes);
			}
			if ($officeGroups !== null) {
				$this->settings->setOfficeGroups($officeGroups);
			}
			if ($officeStaffGroups !== null) {
				$this->settings->setOfficeStaffGroups($officeStaffGroups);
			}
			if ($staffHiddenGroups !== null) {
				$this->settings->setStaffHiddenGroups($staffHiddenGroups);
			}
			if ($receptionBuildings !== null) {
				$this->settings->setReceptionBuildings($receptionBuildings);
			}
			if ($buildingWorkdays !== []) {
				$this->settings->setBuildingWorkdays($buildingWorkdays);
			}
		} catch (UserError $e) {
			return new DataResponse(['message' => $e->getMessage()], Http::STATUS_BAD_REQUEST);
		}
		return new DataResponse(['ok' => true, 'hasTalkPassword' => $this->settings->hasTalkPassword()]);
	}

	/**
	 * Creates a new tablet link for an office. The office's old link stops working. Only the hash is
	 * stored, so this is the only time it is shown.
	 */
	public function newKioskLink(int $buildingId = 0): DataResponse {
		$known = array_column($this->rooms->buildings(), 'id');
		if (!in_array($buildingId, $known, true)) {
			return new DataResponse(['message' => 'Unknown office.'], Http::STATUS_BAD_REQUEST);
		}
		$key = $this->random->generate(48, ISecureRandom::CHAR_ALPHANUMERIC);
		$this->settings->setKioskKeyHash($buildingId, hash('sha256', $key));
		return new DataResponse([
			'url' => $this->urlGenerator->linkToRouteAbsolute('kdvn_visitors.kiosk.show', ['key' => $key]),
		]);
	}

	/** New secret link for the room displays, with one ready-made link per building. Shown only once. */
	public function newDisplayLink(): DataResponse {
		$key = $this->random->generate(48, ISecureRandom::CHAR_ALPHANUMERIC);
		$this->settings->setDisplayKeyHash(hash('sha256', $key));
		$base = $this->urlGenerator->linkToRouteAbsolute('kdvn_visitors.display.show', ['key' => $key]);
		$links = [['name' => 'All buildings', 'url' => $base]];
		foreach ($this->rooms->buildings() as $building) {
			$links[] = ['name' => $building['name'], 'url' => $base . '?building=' . $building['id']];
		}
		return new DataResponse(['links' => $links]);
	}

	/** New secret link for the interactive touch displays (separate from the read-only ones). Shown only once. */
	public function newTouchLink(): DataResponse {
		$key = $this->random->generate(48, ISecureRandom::CHAR_ALPHANUMERIC);
		$this->settings->setTouchKeyHash(hash('sha256', $key));
		$base = $this->urlGenerator->linkToRouteAbsolute('kdvn_visitors.touch.show', ['key' => $key]);
		$links = [];
		foreach ($this->rooms->buildings() as $building) {
			$links[] = ['name' => $building['name'], 'url' => $base . '?building=' . $building['id']];
		}
		return new DataResponse(['links' => $links]);
	}

	/** New secret key for the office TV arrival feed. One address per TV area, shown only once. */
	public function newTvLink(): DataResponse {
		$key = $this->random->generate(48, ISecureRandom::CHAR_ALPHANUMERIC);
		$this->settings->setTvKeyHash(hash('sha256', $key));
		$base = $this->urlGenerator->linkToRouteAbsolute('kdvn_visitors.tv.arrivals', ['key' => $key]);
		$links = [];
		foreach ($this->settings->tvAreas() as $area) {
			$links[] = ['name' => $area['label'], 'url' => $base . '?area=' . $area['slug']];
		}
		return new DataResponse(['links' => $links]);
	}

	/** Areas and options of the TV notice. One line per area: "slug | label | dept:CODE, group, ... | building id (optional)". */
	public function saveTv(string $areasText = '', string $receptionArea = '', int $window = 5, bool $showHost = true, bool $showCompany = true, array $langs = []): DataResponse {
		try {
			$areas = AppSettings::parseTvAreas($areasText);
			foreach ($areas as $area) {
				foreach ($area['groups'] as $gid) {
					if (!$this->groupManager->groupExists($gid)) {
						throw new UserError("Area \"{$area['slug']}\": there is no group \"$gid\".");
					}
				}
				foreach ($area['departments'] as $code) {
					if (!$this->departments->mayExist($code)) {
						throw new UserError("Area \"{$area['slug']}\": there is no department \"$code\" in the list from Odoo.");
					}
				}
			}
			$this->settings->setTv($areas, trim($receptionArea), $window, $showHost, $showCompany, $langs);
		} catch (UserError $e) {
			return new DataResponse(['message' => $e->getMessage()], Http::STATUS_BAD_REQUEST);
		}
		return new DataResponse(['ok' => true]);
	}

	/** Odoo account used to read who belongs to which department. An empty password keeps the saved one. */
	public function saveDepartments(string $url = '', string $db = '', string $user = '', string $password = ''): DataResponse {
		try {
			$this->settings->setDepartmentSource($url, $db, $user, $password);
		} catch (UserError $e) {
			return new DataResponse(['message' => $e->getMessage()], Http::STATUS_BAD_REQUEST);
		}
		return new DataResponse(['ok' => true, 'hasPassword' => $this->settings->hasDepartmentPassword()]);
	}

	/** Reads the department list now. On an error the old list stays. */
	public function syncDepartments(): DataResponse {
		try {
			$this->departments->sync(time());
		} catch (\RuntimeException $e) {
			return new DataResponse(['message' => $e->getMessage()], Http::STATUS_BAD_GATEWAY);
		}
		$summary = $this->departments->summary();
		$codes = [];
		foreach ($summary['codes'] as $code => $people) {
			$codes[] = ['code' => (string)$code, 'people' => $people];
		}
		return new DataResponse(['people' => $summary['people'], 'codes' => $codes]);
	}

	/** Upload form field "logo" (multipart). Admins only, CSRF checked. */
	public function uploadLogo(): DataResponse {
		try {
			$this->branding->saveUpload($this->request->getUploadedFile('logo'));
		} catch (UserError $e) {
			return new DataResponse(['message' => $e->getMessage()], Http::STATUS_BAD_REQUEST);
		}
		return new DataResponse(['logoUrl' => $this->branding->logoUrl(true)]);
	}

	public function removeLogo(): DataResponse {
		$this->branding->removeOwnLogo();
		return new DataResponse(['logoUrl' => $this->branding->logoUrl(true)]);
	}

	/** Posts a test message in every "Reception desk" conversation (one per reception group; creates them if needed). */
	public function testReception(): DataResponse {
		$groups = $this->settings->allReceptionGroups();
		if ($groups === []) {
			return new DataResponse(['message' => 'No reception group is set.'], Http::STATUS_BAD_REQUEST);
		}
		foreach ($groups as $gid) {
			$error = $this->talk->sendToGroupDesk($gid, '✅ Test from the Visitors app: walk-in guests, arrivals and check-in problems of your office will appear in this conversation.');
			if ($error !== null) {
				return new DataResponse(['message' => "Group \"$gid\": $error"], Http::STATUS_BAD_GATEWAY);
			}
		}
		return new DataResponse(['ok' => true, 'groups' => count($groups)]);
	}

	/** Face recognition (Odoo) settings. An empty key keeps the saved one. */
	public function saveFace(bool $faceEnabled = false, string $faceUrl = '', string $faceKey = '', bool $badgeEnabled = false): DataResponse {
		try {
			$this->settings->setFace($faceEnabled, $faceUrl, $faceKey, $badgeEnabled);
		} catch (UserError $e) {
			return new DataResponse(['message' => $e->getMessage()], Http::STATUS_BAD_REQUEST);
		}
		return new DataResponse(['ok' => true, 'hasFaceKey' => $this->settings->hasFaceKey()]);
	}

	/** Sends a tiny blank picture to Odoo: any answer with a state proves the address and the key work. */
	public function testFace(): DataResponse {
		try {
			$answer = $this->face->identify((string)base64_decode(self::BLANK_JPEG));
		} catch (\Throwable $e) {
			return new DataResponse(['message' => $e->getMessage()], Http::STATUS_BAD_GATEWAY);
		}
		$result = ['ok' => true, 'state' => $answer['state']];
		if ($this->settings->badgeReady()) {
			// A made-up tag: Odoo answers "unknown" when the Badge API is on; a 403 means it is switched off there.
			try {
				$result['badge'] = $this->face->lookupBadge('KDVN1.connection-test-not-a-real-tag')['state'];
			} catch (\Throwable $e) {
				return new DataResponse(['message' => 'Face check works, but the name tag check failed: ' . $e->getMessage()], Http::STATUS_BAD_GATEWAY);
			}
		}
		return new DataResponse($result);
	}

	/** Sends a test Talk message to the admin who clicks the button. */
	public function testTalk(): DataResponse {
		$me = $this->userSession->getUser()->getUID();
		$error = $this->talk->send($me, '✅ Test from the Visitors app: arrival messages will look like this.');
		return $error === null
			? new DataResponse(['ok' => true])
			: new DataResponse(['message' => $error], Http::STATUS_BAD_GATEWAY);
	}
}
