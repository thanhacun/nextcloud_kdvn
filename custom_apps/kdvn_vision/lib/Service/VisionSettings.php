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

	/** Offer the vision to the thin bar of kdvn_notice (until the user has opened the full page). */
	public function bannerEnabled(): bool {
		return $this->config->getValueString(Application::APP_ID, 'banner_enabled', '0') === '1';
	}

	/** Ask kdvn_notice to keep the Vision widget first in every dashboard. */
	public function forceWidget(): bool {
		return $this->config->getValueString(Application::APP_ID, 'force_widget', '0') === '1';
	}

	public function editorGroup(): string {
		return $this->config->getValueString(Application::APP_ID, 'editor_group', 'vision_admin');
	}

	public function deniedGroup(): string {
		return $this->config->getValueString(Application::APP_ID, 'denied_group', 'Limit');
	}

	/** Nextcloud admins (Administration settings > Vision). */
	public function saveGroups(string $editorGroup, string $deniedGroup): void {
		$this->config->setValueString(Application::APP_ID, 'editor_group', mb_substr(trim($editorGroup), 0, 64) ?: 'vision_admin');
		$this->config->setValueString(Application::APP_ID, 'denied_group', mb_substr(trim($deniedGroup), 0, 64));
	}

	/** Vision editors (editor page). They only take effect when an admin has allowed Vision in Notices. */
	public function saveSwitches(bool $bar, bool $sticky): void {
		$this->config->setValueString(Application::APP_ID, 'banner_enabled', $bar ? '1' : '0');
		$this->config->setValueString(Application::APP_ID, 'force_widget', $sticky ? '1' : '0');
	}
}
