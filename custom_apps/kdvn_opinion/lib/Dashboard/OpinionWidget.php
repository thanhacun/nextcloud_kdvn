<?php

declare(strict_types=1);

namespace OCA\KdvnOpinion\Dashboard;

use OCA\KdvnOpinion\AppInfo\Application;
use OCA\KdvnOpinion\Service\BoxStore;
use OCP\AppFramework\Services\IInitialState;
use OCP\Dashboard\IConditionalWidget;
use OCP\Dashboard\IIconWidget;
use OCP\Dashboard\IWidget;
use OCP\IURLGenerator;
use OCP\IUserSession;
use OCP\Util;

/** Dashboard card: one button per opinion box that is switched on. Shows no opinions, only the way in. */
class OpinionWidget implements IWidget, IIconWidget, IConditionalWidget {
	public function __construct(
		private BoxStore $boxes,
		private IURLGenerator $urlGenerator,
		private IInitialState $initialState,
		private IUserSession $userSession,
	) {
	}

	public function getId(): string {
		return Application::APP_ID;
	}

	public function getTitle(): string {
		return 'Hộp thư góp ý / 意見箱';
	}

	public function getOrder(): int {
		return 2;
	}

	public function getIconClass(): string {
		return 'icon-kdvn-opinion';
	}

	public function getIconUrl(): string {
		return $this->urlGenerator->getAbsoluteURL($this->urlGenerator->imagePath(Application::APP_ID, 'app-dark.svg'));
	}

	public function getUrl(): ?string {
		return null;
	}

	public function isEnabled(): bool {
		return $this->userSession->getUser() !== null && $this->open() !== [];
	}

	/** @return list<array<string, mixed>> */
	private function open(): array {
		return array_values(array_filter($this->boxes->all(), fn ($b) => $b['enabled']));
	}

	public function load(): void {
		$list = [];
		foreach ($this->open() as $b) {
			$list[] = [
				'name' => $b['name'], 'lang' => $b['lang'], 'anon' => $b['anonAllowed'],
				'url' => $this->urlGenerator->linkToRoute('kdvn_opinion.page.box', ['slug' => $b['slug']]),
			];
		}
		$this->initialState->provideInitialState('widget', ['boxes' => $list]);
		Util::addScript(Application::APP_ID, 'widget');
		Util::addStyle(Application::APP_ID, 'widget');
	}
}
