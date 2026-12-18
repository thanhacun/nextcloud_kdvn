<?php

declare(strict_types=1);

namespace OCA\KdvnVision\Dashboard;

use OCA\KdvnVision\AppInfo\Application;
use OCA\KdvnVision\Service\Access;
use OCA\KdvnVision\Service\VersionStore;
use OCP\AppFramework\Services\IInitialState;
use OCP\Dashboard\IConditionalWidget;
use OCP\Dashboard\IIconWidget;
use OCP\Dashboard\IWidget;
use OCP\IConfig;
use OCP\IURLGenerator;
use OCP\IUserSession;
use OCP\Util;

/** Home-screen card: vision statement + priority items of the published version (a short note while nothing is published). */
class VisionWidget implements IWidget, IIconWidget, IConditionalWidget {
	public function __construct(
		private VersionStore $store,
		private IURLGenerator $urlGenerator,
		private IInitialState $initialState,
		private Access $access,
		private IUserSession $userSession,
		private IConfig $config,
	) {
	}

	public function getId(): string {
		return Application::APP_ID;
	}

	public function getTitle(): string {
		return $this->language() === 'ja' ? '経営ビジョン' : 'Tầm nhìn';
	}

	/** The widget shows one language: Japanese for users whose Nextcloud language is Japanese, otherwise Vietnamese. */
	private function language(): string {
		$uid = $this->userSession->getUser()?->getUID();
		$lang = $uid === null ? '' : $this->config->getUserValue($uid, 'core', 'lang', '');
		return str_starts_with($lang, 'ja') ? 'ja' : 'vi';
	}

	public function getOrder(): int {
		return 1;
	}

	public function getIconClass(): string {
		return 'icon-kdvn-vision';
	}

	public function getIconUrl(): string {
		return $this->urlGenerator->getAbsoluteURL($this->urlGenerator->imagePath(Application::APP_ID, 'app-dark.svg'));
	}

	public function getUrl(): ?string {
		return $this->urlGenerator->linkToRoute('kdvn_vision.page.index');
	}

	public function isEnabled(): bool {
		return $this->access->mayRead($this->userSession->getUser());
	}

	public function load(): void {
		$v = $this->store->current();
		if (!$this->access->mayRead($this->userSession->getUser())) {
			return;
		}
		$this->initialState->provideInitialState('widget', $v === null ? ['empty' => true] : [
			'lang' => $this->language(),
			'year' => $v['year'],
			'url' => $this->getUrl(),
			'visionJa' => $v['content']['vision_ja'],
			'visionVi' => $v['content']['vision_vi'],
			'priorities' => $v['content']['priorities'],
		]);
		Util::addScript(Application::APP_ID, 'widget-3');
		Util::addStyle(Application::APP_ID, 'widget-3');
	}
}
