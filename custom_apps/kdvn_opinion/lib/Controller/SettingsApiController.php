<?php

declare(strict_types=1);

namespace OCA\KdvnOpinion\Controller;

use OCA\KdvnOpinion\Service\BoxStore;
use OCA\KdvnOpinion\Service\UserError;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCA\KdvnOpinion\AppInfo\Application;
use OCP\AppFramework\Http\DataResponse;
use OCP\IAppConfig;
use OCP\IRequest;

/** Create and edit boxes. No attributes = Nextcloud's default: administrators only, CSRF checked. */
class SettingsApiController extends Controller {
	public function __construct(
		string $appName,
		IRequest $request,
		private BoxStore $boxes,
		private IAppConfig $config,
	) {
		parent::__construct($appName, $request);
	}

	/** Ask kdvn_notice to keep the opinion widget first in every dashboard (it needs the admin's tick in Notices too). */
	public function sticky(bool $sticky = false): DataResponse {
		$this->config->setValueString(Application::APP_ID, 'sticky_widget', $sticky ? '1' : '0');
		return new DataResponse(['ok' => true]);
	}

	public function save(array $box = []): DataResponse {
		try {
			return new DataResponse(['box' => $this->boxes->save($box)]);
		} catch (UserError $e) {
			return new DataResponse(['message' => $e->getMessage()], Http::STATUS_BAD_REQUEST);
		}
	}
}
