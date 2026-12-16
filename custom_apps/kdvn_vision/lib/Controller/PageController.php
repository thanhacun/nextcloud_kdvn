<?php

declare(strict_types=1);

namespace OCA\KdvnVision\Controller;

use OCA\KdvnVision\AppInfo\Application;
use OCA\KdvnVision\Service\Access;
use OCA\KdvnVision\Service\VersionStore;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\Attribute\NoCSRFRequired;
use OCP\AppFramework\Http\TemplateResponse;
use OCP\AppFramework\Services\IInitialState;
use OCP\IRequest;
use OCP\IURLGenerator;
use OCP\IUserSession;
use OCP\Util;

/** "Vision" in the top bar (read, print) and its editor page. */
class PageController extends Controller {
	public function __construct(
		string $appName,
		IRequest $request,
		private IUserSession $userSession,
		private VersionStore $store,
		private Access $access,
		private IURLGenerator $urlGenerator,
		private IInitialState $initialState,
	) {
		parent::__construct($appName, $request);
	}

	/** Without id: the published version. With id: any published/archived one; a draft only for editors. */
	#[NoAdminRequired]
	#[NoCSRFRequired]
	public function index(?int $id = null): TemplateResponse {
		$mayEdit = $this->access->mayEdit($this->userSession->getUser());
		if ($mayEdit) {
			$this->store->ensureSeeded();
		}
		$version = $id === null ? $this->store->current() : $this->store->find($id);
		if ($version !== null && $version['status'] === 'draft' && !$mayEdit) {
			$version = null;
		}
		Util::addScript(Application::APP_ID, 'page');
		Util::addStyle(Application::APP_ID, 'vision');
		return new TemplateResponse(Application::APP_ID, 'main', [
			'version' => $version,
			'versions' => $this->store->list($mayEdit),
			'mayEdit' => $mayEdit,
			'editUrl' => $this->urlGenerator->linkToRoute('kdvn_vision.page.edit'),
			'pageUrl' => $this->urlGenerator->linkToRoute('kdvn_vision.page.index'),
		]);
	}

	#[NoAdminRequired]
	#[NoCSRFRequired]
	public function edit(): TemplateResponse {
		if (!$this->access->mayEdit($this->userSession->getUser())) {
			return new TemplateResponse(Application::APP_ID, 'denied', [], 'user', Http::STATUS_FORBIDDEN);
		}
		$this->store->ensureSeeded();
		$this->initialState->provideInitialState('editor', [
			'apiUrl' => $this->urlGenerator->linkToRoute('kdvn_vision.api.list'),
			'pageUrl' => $this->urlGenerator->linkToRoute('kdvn_vision.page.index'),
		]);
		Util::addScript(Application::APP_ID, 'edit');
		Util::addStyle(Application::APP_ID, 'vision');
		return new TemplateResponse(Application::APP_ID, 'edit', []);
	}
}
