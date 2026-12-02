<?php

declare(strict_types=1);

namespace OCA\KdvnOpinion\Controller;

use OCA\KdvnOpinion\Service\BoxStore;
use OCA\KdvnOpinion\Service\UserError;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\DataResponse;
use OCP\IRequest;

/** Create and edit boxes. No attributes = Nextcloud's default: administrators only, CSRF checked. */
class SettingsApiController extends Controller {
	public function __construct(
		string $appName,
		IRequest $request,
		private BoxStore $boxes,
	) {
		parent::__construct($appName, $request);
	}

	public function save(array $box = []): DataResponse {
		try {
			return new DataResponse(['box' => $this->boxes->save($box)]);
		} catch (UserError $e) {
			return new DataResponse(['message' => $e->getMessage()], Http::STATUS_BAD_REQUEST);
		}
	}
}
