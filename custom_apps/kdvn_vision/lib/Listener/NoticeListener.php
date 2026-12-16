<?php

declare(strict_types=1);

namespace OCA\KdvnVision\Listener;

use OCA\KdvnVision\AppInfo\Application;
use OCA\KdvnVision\Service\Access;
use OCA\KdvnVision\Service\VersionStore;
use OCA\KdvnVision\Service\VisionSettings;
use OCP\Config\IUserConfig;
use OCP\EventDispatcher\Event;
use OCP\EventDispatcher\IEventListener;
use OCP\IURLGenerator;

/**
 * Answers kdvn_notice's CollectNoticeItemsEvent (contract: custom_apps/kdvn_notice/lib/Event/CollectNoticeItemsEvent.php).
 * The event is matched by class name, so this app has no code dependency on kdvn_notice; with Notices missing nothing calls this.
 * Notices uses the answers only if an admin allowed this app there; the two switches below are the Vision editors' choice.
 */
class NoticeListener implements IEventListener {
	public const EVENT = 'OCA\KdvnNotice\Event\CollectNoticeItemsEvent';

	public function __construct(
		private VisionSettings $settings,
		private VersionStore $store,
		private Access $access,
		private IUserConfig $userConfig,
		private IURLGenerator $urlGenerator,
	) {
	}

	public function handle(Event $event): void {
		if (!is_a($event, self::EVENT)) {
			return;
		}
		$event->offer(Application::APP_ID, 'Vision (company vision)');
		if ($this->settings->forceWidget()) {
			$event->addStickyWidget(Application::APP_ID, Application::APP_ID, 10); // default position; the admin's number in Notices overrides
		}
		$user = $event->getUser();
		if ($user === null || !$this->settings->bannerEnabled() || !$this->access->mayRead($user)) {
			return;
		}
		$v = $this->store->current();
		if ($v === null || $this->userConfig->getValueString($user->getUID(), Application::APP_ID, 'seen_version', '') === (string)$v['id']) {
			return;
		}
		$c = $v['content'];
		$first = $c['banner_ja'] !== '' ? $c['banner_ja'] : (preg_match('/^.*?。/u', $c['vision_ja'], $m) ? $m[0] : $c['vision_ja']);
		$items = [['n' => '', 'ja' => $first, 'vi' => $c['banner_vi']]];
		foreach ($c['priorities'] as $i => $p) {
			$items[] = ['n' => (string)($i + 1), 'ja' => $p['tja'], 'vi' => $p['tvi']];
		}
		$event->addSlides(Application::APP_ID, '経営ビジョン ' . $v['year'], $this->urlGenerator->linkToRoute('kdvn_vision.page.index'), $items);
	}
}
