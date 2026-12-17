<?php

declare(strict_types=1);

namespace OCA\KdvnVisitors\Controller;

use OCA\KdvnVisitors\AppInfo\Application;
use OCA\KdvnVisitors\Service\AppSettings;
use OCA\KdvnVisitors\Service\Branding;
use OCA\KdvnVisitors\Service\RegularService;
use OCA\KdvnVisitors\Service\UserError;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\Attribute\NoCSRFRequired;
use OCP\AppFramework\Http\DataResponse;
use OCP\AppFramework\Http\TemplateResponse;
use OCP\IRequest;
use OCP\IUserSession;
use OCP\Util;
use Psr\Log\LoggerInterface;

/** Reception's list of regular visitors (permanent QR cards) and the printable card. Permission checks live in RegularService. */
class RegularApiController extends Controller {
	public function __construct(
		string $appName,
		IRequest $request,
		private RegularService $regulars,
		private AppSettings $settings,
		private Branding $branding,
		private IUserSession $userSession,
		private LoggerInterface $logger,
	) {
		parent::__construct($appName, $request);
	}

	#[NoAdminRequired]
	public function list(): DataResponse {
		return $this->run(fn () => $this->regulars->list($this->uid()));
	}

	#[NoAdminRequired]
	public function create(): DataResponse {
		return $this->run(fn () => ['regular' => $this->regulars->add($this->uid(), $this->request->getParams())]);
	}

	#[NoAdminRequired]
	public function withdraw(int $id): DataResponse {
		return $this->run(fn () => ['regular' => $this->regulars->withdraw($this->uid(), $id)]);
	}

	/** The printable card (opened in a new window by "Print card"). */
	#[NoAdminRequired]
	#[NoCSRFRequired]
	public function card(int $id): TemplateResponse {
		try {
			$card = $this->regulars->card($this->uid(), $id);
		} catch (UserError $e) {
			return new TemplateResponse(Application::APP_ID, 'regular-card', ['error' => $e->getMessage()], TemplateResponse::RENDER_AS_BASE, $e->getCode() ?: Http::STATUS_BAD_REQUEST);
		}
		Util::addStyle(Application::APP_ID, 'pass-2');
		Util::addStyle(Application::APP_ID, 'regular-card-3');
		Util::addScript(Application::APP_ID, 'qrcode-generator');
		Util::addScript(Application::APP_ID, 'pass');
		Util::addScript(Application::APP_ID, 'regular-card-2');
		$look = $this->settings->appearance();
		$response = new TemplateResponse(Application::APP_ID, 'regular-card', $card + [
			'error' => '',
			'company' => $this->settings->companyName(),
			'logoUrl' => $this->branding->logoUrl($look['showLogo']),
		], TemplateResponse::RENDER_AS_BASE);
		$response->addHeader('Cache-Control', 'no-store'); // the page contains the card's QR
		return $response;
	}

	private function uid(): string {
		return $this->userSession->getUser()->getUID();
	}

	private function run(callable $action): DataResponse {
		try {
			return new DataResponse($action());
		} catch (UserError $e) {
			return new DataResponse(['message' => $e->getMessage()], $e->getCode() ?: Http::STATUS_BAD_REQUEST);
		} catch (\Throwable $e) {
			$this->logger->error('kdvn_visitors regulars: ' . $e->getMessage(), ['exception' => $e]);
			return new DataResponse(['message' => 'Something went wrong on the server. IT can find details in nextcloud.log.'], Http::STATUS_INTERNAL_SERVER_ERROR);
		}
	}
}
