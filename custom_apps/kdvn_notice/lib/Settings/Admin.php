<?php

declare(strict_types=1);

namespace OCA\KdvnNotice\Settings;

use OCA\KdvnNotice\AppInfo\Application;
use OCP\AppFramework\Http\TemplateResponse;
use OCP\IURLGenerator;
use OCP\Settings\ISettings;
use OCP\Util;

/** Administration settings > Notices (Nextcloud admins only). The page is filled by js/admin.js from the API. */
class Admin implements ISettings {
	public function __construct(
		private IURLGenerator $urlGenerator,
	) {
	}

	public function getForm(): TemplateResponse {
		Util::addScript(Application::APP_ID, 'admin-2');
		return new TemplateResponse(Application::APP_ID, 'admin', [
			'apiBase' => rtrim($this->urlGenerator->linkToRoute('kdvn_notice.api.admin'), '/'),
		], '');
	}

	public function getSection(): string {
		return 'kdvn_notice';
	}

	public function getPriority(): int {
		return 10;
	}
}
