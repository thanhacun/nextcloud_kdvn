<?php

declare(strict_types=1);

namespace OCA\KdvnOpinion\Controller;

use OCA\KdvnOpinion\AppInfo\Application;
use OCA\KdvnOpinion\Service\Access;
use OCA\KdvnOpinion\Service\BoxStore;
use OCA\KdvnOpinion\Service\Strings;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\Attribute\NoCSRFRequired;
use OCP\AppFramework\Http\TemplateResponse;
use OCP\IRequest;
use OCP\IURLGenerator;
use OCP\IUserSession;
use OCP\Util;

/** The address printed on a poster: /apps/kdvn_opinion/b/<slug>. Any signed-in user. */
class PageController extends Controller {
	public function __construct(
		string $appName,
		IRequest $request,
		private BoxStore $boxes,
		private IURLGenerator $urlGenerator,
		private IUserSession $userSession,
		private Access $access,
	) {
		parent::__construct($appName, $request);
	}

	#[NoAdminRequired]
	#[NoCSRFRequired]
	public function box(string $slug, string $embed = ''): TemplateResponse {
		// ?embed=1: no Nextcloud top bar, for a page framed inside Nextcloud (External sites entry)
		$embedded = $embed === '1';
		$renderAs = $embedded ? TemplateResponse::RENDER_AS_BASE : TemplateResponse::RENDER_AS_USER;
		$box = $this->boxes->findBySlug($slug);
		if ($box === null || !$box['enabled']) {
			return new TemplateResponse(Application::APP_ID, 'closed', ['t' => Strings::for($box['lang'] ?? 'en'), 'embed' => $embedded], $renderAs, Http::STATUS_NOT_FOUND);
		}
		Util::addScript(Application::APP_ID, 'box');
		Util::addStyle(Application::APP_ID, 'opinion');
		return new TemplateResponse(Application::APP_ID, 'box', [
			'box' => $box,
			't' => Strings::for($box['lang']),
			'embed' => $embedded,
			'readerUrl' => !$embedded && $this->access->isReader($this->userSession->getUser(), $box)
				? $this->urlGenerator->linkToRoute('kdvn_opinion.reader.opinions', ['slug' => $box['slug']]) : '',
			'submitUrl' => $this->urlGenerator->linkToRoute('kdvn_opinion.api.submit', ['slug' => $box['slug']]),
		], $renderAs);
	}
}
