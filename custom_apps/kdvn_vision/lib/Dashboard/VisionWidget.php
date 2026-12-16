<?php

declare(strict_types=1);

namespace OCA\KdvnVision\Dashboard;

use OCA\KdvnVision\AppInfo\Application;
use OCA\KdvnVision\Service\VersionStore;
use OCP\AppFramework\Services\IInitialState;
use OCP\Dashboard\IConditionalWidget;
use OCP\Dashboard\IIconWidget;
use OCP\Dashboard\IWidget;
use OCP\IURLGenerator;
use OCP\Util;

/** Home-screen card: vision statement + priority items of the published version. Hidden while nothing is published. */
class VisionWidget implements IWidget, IIconWidget, IConditionalWidget {
	public function __construct(
		private VersionStore $store,
		private IURLGenerator $urlGenerator,
		private IInitialState $initialState,
	) {
	}

	public function getId(): string {
		return Application::APP_ID;
	}

	public function getTitle(): string {
		return 'Tầm nhìn / 経営ビジョン';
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
		return $this->store->current() !== null;
	}

	public function load(): void {
		$v = $this->store->current();
		if ($v === null) {
			return;
		}
		$this->initialState->provideInitialState('widget', [
			'year' => $v['year'],
			'url' => $this->getUrl(),
			'visionJa' => $v['content']['vision_ja'],
			'visionVi' => $v['content']['vision_vi'],
			'priorities' => $v['content']['priorities'],
		]);
		Util::addScript(Application::APP_ID, 'widget');
		Util::addStyle(Application::APP_ID, 'widget');
	}
}
