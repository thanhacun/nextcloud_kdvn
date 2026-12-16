<?php

declare(strict_types=1);

namespace OCA\KdvnVision\Controller;

use OCA\KdvnVision\Service\Access;
use OCA\KdvnVision\Service\VersionStore;
use OCA\KdvnVision\Service\VisionSettings;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\JSONResponse;
use OCP\IRequest;
use OCP\IUserSession;

/** Editor API. Every method checks Access::mayEdit(); the read side is the server-rendered page, not this API. */
class ApiController extends Controller {
	public function __construct(
		string $appName,
		IRequest $request,
		private IUserSession $userSession,
		private VersionStore $store,
		private Access $access,
		private VisionSettings $settings,
	) {
		parent::__construct($appName, $request);
	}

	private function forbidden(): ?JSONResponse {
		return $this->access->mayEdit($this->userSession->getUser())
			? null
			: new JSONResponse(['message' => 'Only the vision editors may do this.'], Http::STATUS_FORBIDDEN);
	}

	#[NoAdminRequired]
	public function list(): JSONResponse {
		return $this->forbidden() ?? new JSONResponse(['versions' => $this->store->list(true)]);
	}

	#[NoAdminRequired]
	public function get(int $id): JSONResponse {
		if ($r = $this->forbidden()) {
			return $r;
		}
		$v = $this->store->find($id);
		return $v === null ? new JSONResponse(['message' => 'Version not found.'], Http::STATUS_NOT_FOUND) : new JSONResponse($v);
	}

	/** Create (id null) or update. Returns the saved version. */
	#[NoAdminRequired]
	public function save(?int $id = null, int $year = 0, string $effectiveDate = '', string $signerJa = '', string $signerVi = '', array $content = []): JSONResponse {
		if ($r = $this->forbidden()) {
			return $r;
		}
		try {
			return new JSONResponse($this->store->save($id, $year, $effectiveDate, $signerJa, $signerVi, $content));
		} catch (\InvalidArgumentException $e) {
			return new JSONResponse(['message' => $e->getMessage()], Http::STATUS_BAD_REQUEST);
		}
	}

	/** The editors' two switches: show the vision in the Notices bar, keep the Vision widget in every dashboard. */
	#[NoAdminRequired]
	public function switches(bool $bar = false, bool $sticky = false): JSONResponse {
		if ($r = $this->forbidden()) {
			return $r;
		}
		$this->settings->saveSwitches($bar, $sticky);
		return new JSONResponse(['ok' => true]);
	}

	#[NoAdminRequired]
	public function publish(int $id): JSONResponse {
		if ($r = $this->forbidden()) {
			return $r;
		}
		$v = $this->store->publish($id);
		return $v === null ? new JSONResponse(['message' => 'Version not found.'], Http::STATUS_NOT_FOUND) : new JSONResponse($v);
	}

	#[NoAdminRequired]
	public function delete(int $id): JSONResponse {
		if ($r = $this->forbidden()) {
			return $r;
		}
		return $this->store->deleteDraft($id)
			? new JSONResponse(['ok' => true])
			: new JSONResponse(['message' => 'Only a draft can be deleted.'], Http::STATUS_BAD_REQUEST);
	}
}
