<?php

declare(strict_types=1);

namespace OCA\KdvnVision\Service;

use OCA\KdvnVision\AppInfo\Application;
use OCP\IAppConfig;

/** App settings in oc_appconfig (Administration settings > Vision). */
class VisionSettings {
	public function __construct(
		private IAppConfig $config,
	) {
	}

	/** Thin bar under the Nextcloud header, shown until the user has opened the full page. */
	public function bannerEnabled(): bool {
		return $this->config->getValueString(Application::APP_ID, 'banner_enabled', '0') === '1';
	}

	/** The dashboard widget is kept in every user's dashboard layout (daily job + on save). */
	public function forceWidget(): bool {
		return $this->config->getValueString(Application::APP_ID, 'force_widget', '0') === '1';
	}

	public function editorGroup(): string {
		return $this->config->getValueString(Application::APP_ID, 'editor_group', 'vision_admin');
	}

	public function deniedGroup(): string {
		return $this->config->getValueString(Application::APP_ID, 'denied_group', 'Limit');
	}

	public function save(bool $banner, bool $force, string $editorGroup, string $deniedGroup): void {
		$this->config->setValueString(Application::APP_ID, 'banner_enabled', $banner ? '1' : '0');
		$this->config->setValueString(Application::APP_ID, 'force_widget', $force ? '1' : '0');
		$this->config->setValueString(Application::APP_ID, 'editor_group', mb_substr(trim($editorGroup), 0, 64) ?: 'vision_admin');
		$this->config->setValueString(Application::APP_ID, 'denied_group', mb_substr(trim($deniedGroup), 0, 64));
	}
}
