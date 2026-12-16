<?php

declare(strict_types=1);

namespace OCA\KdvnVision\Controller;

use OCA\KdvnVision\Service\VisionSettings;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http\JSONResponse;
use OCP\IRequest;

/** Administration settings (groups). No #[NoAdminRequired]: Nextcloud admins only. */
class SettingsApiController extends Controller {
	public function __construct(
		string $appName,
		IRequest $request,
		private VisionSettings $settings,
	) {
		parent::__construct($appName, $request);
	}

	public function save(string $editorGroup = '', string $deniedGroup = ''): JSONResponse {
		$this->settings->saveGroups($editorGroup, $deniedGroup);
		return new JSONResponse(['ok' => true]);
	}
}
