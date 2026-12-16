<?php

declare(strict_types=1);

namespace OCA\KdvnVision\Settings;

use OCA\KdvnVision\AppInfo\Application;
use OCA\KdvnVision\Service\VisionSettings;
use OCP\AppFramework\Http\TemplateResponse;
use OCP\IURLGenerator;
use OCP\Settings\ISettings;
use OCP\Util;

/** Administration settings > Vision (Nextcloud admins only). */
class Admin implements ISettings {
	public function __construct(
		private VisionSettings $settings,
		private IURLGenerator $urlGenerator,
	) {
	}

	public function getForm(): TemplateResponse {
		Util::addScript(Application::APP_ID, 'admin');
		return new TemplateResponse(Application::APP_ID, 'admin', [
			'banner' => $this->settings->bannerEnabled(),
			'force' => $this->settings->forceWidget(),
			'editorGroup' => $this->settings->editorGroup(),
			'deniedGroup' => $this->settings->deniedGroup(),
			'saveUrl' => $this->urlGenerator->linkToRoute('kdvn_vision.settings_api.save'),
		], '');
	}

	public function getSection(): string {
		return 'kdvn_vision';
	}

	public function getPriority(): int {
		return 10;
	}
}
