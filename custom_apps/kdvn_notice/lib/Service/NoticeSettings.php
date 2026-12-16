<?php

declare(strict_types=1);

namespace OCA\KdvnNotice\Service;

use OCA\KdvnNotice\AppInfo\Application;
use OCP\IAppConfig;

/** Settings in oc_appconfig. Only Nextcloud admins change them (SettingsApi is not #[NoAdminRequired]). */
class NoticeSettings {
	public function __construct(
		private IAppConfig $config,
	) {
	}

	public function barEnabled(): bool {
		return $this->config->getValueString(Application::APP_ID, 'bar_enabled', '0') === '1';
	}

	/** @return list<string> app ids the admin has allowed to use the bar and the sticky dashboard */
	public function allowedApps(): array {
		$raw = json_decode($this->config->getValueString(Application::APP_ID, 'allowed_apps', '[]'), true);
		return is_array($raw) ? array_values(array_filter($raw, 'is_string')) : [];
	}

	public function deniedGroup(): string {
		return $this->config->getValueString(Application::APP_ID, 'denied_group', 'Limit');
	}

	/** @param list<string> $allowed */
	public function save(bool $bar, array $allowed, string $deniedGroup): void {
		$this->config->setValueString(Application::APP_ID, 'bar_enabled', $bar ? '1' : '0');
		$this->config->setValueString(Application::APP_ID, 'allowed_apps', json_encode(array_values(array_unique(array_filter($allowed, 'is_string')))));
		$this->config->setValueString(Application::APP_ID, 'denied_group', mb_substr(trim($deniedGroup), 0, 64));
	}
}
