<?php

declare(strict_types=1);

namespace OCA\KdvnGreeting\Controller;

use OCA\KdvnGreeting\AppInfo\Application;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\JSONResponse;
use OCP\Config\IUserConfig;
use OCP\IRequest;
use OCP\IUserSession;

class SeenController extends Controller {
	public function __construct(
		string $appName,
		IRequest $request,
		private IUserConfig $userConfig,
		private IUserSession $userSession,
	) {
		parent::__construct($appName, $request);
	}

	/** Remembers for the signed-in user only that the message was closed or watched to the end. */
	#[NoAdminRequired]
	public function save(): JSONResponse {
		$this->userConfig->setValueString($this->userSession->getUser()->getUID(), Application::APP_ID, 'seen', Application::EDITION);
		return new JSONResponse(['ok' => true]);
	}
}
