<?php

declare(strict_types=1);

namespace OCA\KdvnNotice\Controller;

use OCA\KdvnNotice\Service\AnnouncementStore;
use OCA\KdvnNotice\Service\DashboardForcer;
use OCA\KdvnNotice\Service\NoticeSettings;
use OCA\KdvnNotice\Service\Sources;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\JSONResponse;
use OCP\IRequest;

/** Nextcloud admins only: no #[NoAdminRequired] on any method. */
class ApiController extends Controller {
	public function __construct(
		string $appName,
		IRequest $request,
		private NoticeSettings $settings,
		private AnnouncementStore $store,
		private Sources $sources,
		private DashboardForcer $forcer,
	) {
		parent::__construct($appName, $request);
	}

	public function admin(): JSONResponse {
		$offers = [];
		$positions = $this->sources->positions();
		foreach ($this->sources->offers() as $app => $label) {
			$offers[] = ['app' => $app, 'label' => $label, 'position' => $positions[$app] ?? null];
		}
		return new JSONResponse([
			'settings' => ['bar' => $this->settings->barEnabled(), 'allowed' => $this->settings->allowedApps(), 'deniedGroup' => $this->settings->deniedGroup()],
			'offers' => $offers,
			'announcements' => $this->store->all(),
		]);
	}

	public function saveSettings(bool $bar = false, array $allowed = [], string $deniedGroup = '', array $order = []): JSONResponse {
		$this->settings->save($bar, $allowed, $deniedGroup, $order);
		return new JSONResponse(['ok' => true, 'dashboardsChanged' => $this->forcer->apply()]);
	}

	public function saveAnnouncement(?int $id = null, string $level = 'info', string $textJa = '', string $textVi = '', string $url = '', ?int $startsAt = null, ?int $endsAt = null): JSONResponse {
		try {
			return new JSONResponse($this->store->save($id, $level, $textJa, $textVi, $url, $startsAt, $endsAt));
		} catch (\InvalidArgumentException $e) {
			return new JSONResponse(['message' => $e->getMessage()], Http::STATUS_BAD_REQUEST);
		}
	}

	public function deleteAnnouncement(int $id): JSONResponse {
		return $this->store->delete($id)
			? new JSONResponse(['ok' => true])
			: new JSONResponse(['message' => 'Announcement not found.'], Http::STATUS_NOT_FOUND);
	}
}
