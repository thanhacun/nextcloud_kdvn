<?php

declare(strict_types=1);

namespace OCA\KdvnVision\Listener;

use OCA\KdvnVision\AppInfo\Application;
use OCA\KdvnVision\Service\Access;
use OCA\KdvnVision\Service\VersionStore;
use OCA\KdvnVision\Service\VisionSettings;
use OCP\AppFramework\Http\Events\BeforeTemplateRenderedEvent;
use OCP\AppFramework\Services\IInitialState;
use OCP\Config\IUserConfig;
use OCP\EventDispatcher\Event;
use OCP\EventDispatcher\IEventListener;
use OCP\IURLGenerator;
use OCP\IUserSession;
use OCP\Util;

/** Adds the thin vision bar to every page of a signed-in reader, until they have opened the full page (PageController::index). */
class BannerListener implements IEventListener {
	public function __construct(
		private VisionSettings $settings,
		private VersionStore $store,
		private Access $access,
		private IUserSession $userSession,
		private IUserConfig $userConfig,
		private IInitialState $initialState,
		private IURLGenerator $urlGenerator,
	) {
	}

	public function handle(Event $event): void {
		if (!($event instanceof BeforeTemplateRenderedEvent) || !$event->isLoggedIn() || !$this->settings->bannerEnabled()) {
			return;
		}
		$user = $this->userSession->getUser();
		if ($user === null || !$this->access->mayRead($user)) {
			return;
		}
		$v = $this->store->current();
		if ($v === null || $this->userConfig->getValueString($user->getUID(), Application::APP_ID, 'seen_version', '') === (string)$v['id']) {
			return;
		}
		$c = $v['content'];
		$first = $c['banner_ja'] !== '' ? $c['banner_ja'] : (preg_match('/^.*?。/u', $c['vision_ja'], $m) ? $m[0] : $c['vision_ja']);
		$slides = [['n' => '', 'ja' => $first, 'vi' => $c['banner_vi']]];
		foreach ($c['priorities'] as $i => $p) {
			$slides[] = ['n' => (string)($i + 1), 'ja' => $p['tja'], 'vi' => $p['tvi']];
		}
		$this->initialState->provideInitialState('banner', [
			'year' => $v['year'],
			'url' => $this->urlGenerator->linkToRoute('kdvn_vision.page.index'),
			'slides' => $slides,
		]);
		Util::addScript(Application::APP_ID, 'banner');
		Util::addStyle(Application::APP_ID, 'banner');
	}
}
