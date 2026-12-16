<?php

declare(strict_types=1);

namespace OCA\KdvnVision\Controller;

use OCA\KdvnVision\Service\DashboardForcer;
use OCA\KdvnVision\Service\VisionSettings;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http\JSONResponse;
use OCP\IRequest;

/** Administration settings. No #[NoAdminRequired]: Nextcloud admins only. */
class SettingsApiController extends Controller {
	public function __construct(
		string $appName,
		IRequest $request,
		private VisionSettings $settings,
		private DashboardForcer $forcer,
	) {
		parent::__construct($appName, $request);
	}

	public function save(bool $banner = false, bool $force = false, string $editorGroup = '', string $deniedGroup = ''): JSONResponse {
		$this->settings->save($banner, $force, $editorGroup, $deniedGroup);
		$changed = $force ? $this->forcer->apply() : 0;
		return new JSONResponse(['ok' => true, 'dashboardsChanged' => $changed]);
	}
}
