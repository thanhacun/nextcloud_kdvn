<?php

declare(strict_types=1);

namespace OCA\KdvnOpinion\Dashboard;

use OCA\KdvnOpinion\AppInfo\Application;
use OCA\KdvnOpinion\Service\BoxStore;
use OCP\AppFramework\Services\IInitialState;
use OCP\Dashboard\IConditionalWidget;
use OCP\Dashboard\IIconWidget;
use OCP\Dashboard\IWidget;
use OCP\IConfig;
use OCP\IURLGenerator;
use OCP\IUserSession;
use OCP\Util;

/** Dashboard card: one whole-row link per opinion box that is switched on. Shows no opinions, only the way in. */
class OpinionWidget implements IWidget, IIconWidget, IConditionalWidget {
	public function __construct(
		private BoxStore $boxes,
		private IURLGenerator $urlGenerator,
		private IInitialState $initialState,
		private IUserSession $userSession,
		private IConfig $config,
	) {
	}

	public function getId(): string {
		return Application::APP_ID;
	}

	public function getTitle(): string {
		return $this->language() === 'ja' ? '意見箱' : 'Hộp thư góp ý';
	}

	/** One language: Japanese for users whose Nextcloud language is Japanese, otherwise Vietnamese. */
	private function language(): string {
		$uid = $this->userSession->getUser()?->getUID();
		$lang = $uid === null ? '' : $this->config->getUserValue($uid, 'core', 'lang', '');
		return str_starts_with($lang, 'ja') ? 'ja' : 'vi';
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
		$open = array_values(array_filter($this->boxes->all(), fn ($b) => $b['enabled']));
		// Order on the card: app config `widget_order` = slugs separated by commas (first = top); boxes not listed follow by id.
		$order = array_flip(array_values(array_filter(array_map('trim', explode(',', $this->config->getAppValue(Application::APP_ID, 'widget_order', ''))))));
		usort($open, fn ($a, $b) => ($order[$a['slug']] ?? PHP_INT_MAX) <=> ($order[$b['slug']] ?? PHP_INT_MAX) ?: $a['id'] <=> $b['id']);
		return $open;
	}

	public function load(): void {
		$list = [];
		foreach ($this->open() as $b) {
			$list[] = [
				'name' => $b['name'], 'lang' => $b['lang'], 'anon' => $b['anonAllowed'],
				'url' => $this->urlGenerator->linkToRoute('kdvn_opinion.page.box', ['slug' => $b['slug']]),
			];
		}
		$this->initialState->provideInitialState('widget', ['lang' => $this->language(), 'boxes' => $list]);
		Util::addScript(Application::APP_ID, 'widget-2');
		Util::addStyle(Application::APP_ID, 'widget-2');
	}
}
