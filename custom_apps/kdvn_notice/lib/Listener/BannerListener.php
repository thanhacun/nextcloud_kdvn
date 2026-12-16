<?php

declare(strict_types=1);

namespace OCA\KdvnNotice\Listener;

use OCA\KdvnNotice\AppInfo\Application;
use OCA\KdvnNotice\Service\Access;
use OCA\KdvnNotice\Service\AnnouncementStore;
use OCA\KdvnNotice\Service\NoticeSettings;
use OCA\KdvnNotice\Service\Sources;
use OCP\AppFramework\Http\Events\BeforeTemplateRenderedEvent;
use OCP\AppFramework\Services\IInitialState;
use OCP\EventDispatcher\Event;
use OCP\EventDispatcher\IEventListener;
use OCP\IUserSession;
use OCP\Util;

/**
 * Adds the thin bar to every page of a signed-in reader. Running announcements win: while one is active the bar shows only
 * announcements (urgent first). Otherwise it shows the slides of the allowed apps (for example the vision).
 */
class BannerListener implements IEventListener {
	private const TAGS = [
		'info' => 'ℹ Thông báo / お知らせ',
		'warn' => '⚠ Lưu ý / 注意',
		'urgent' => '🚨 Khẩn / 緊急',
	];

	public function __construct(
		private NoticeSettings $settings,
		private AnnouncementStore $store,
		private Sources $sources,
		private Access $access,
		private IUserSession $userSession,
		private IInitialState $initialState,
	) {
	}

	public function handle(Event $event): void {
		if (!($event instanceof BeforeTemplateRenderedEvent) || !$event->isLoggedIn() || !$this->settings->barEnabled()) {
			return;
		}
		$user = $this->userSession->getUser();
		if ($user === null || !$this->access->mayRead($user)) {
			return;
		}
		$slides = [];
		foreach ($this->store->active() as $a) {
			$slides[] = [
				'id' => 'a' . $a['id'], 'level' => $a['level'], 'tag' => self::TAGS[$a['level']], 'n' => '',
				'ja' => $a['textJa'], 'vi' => $a['textVi'], 'url' => $a['url'], 'closable' => $a['level'] !== 'urgent',
			];
		}
		if ($slides === []) {
			foreach ($this->sources->slidesFor($user) as $s) {
				foreach ($s['items'] as $it) {
					$slides[] = [
						'id' => '', 'level' => 'vision', 'tag' => $s['tag'], 'n' => (string)($it['n'] ?? ''),
						'ja' => (string)($it['ja'] ?? ''), 'vi' => (string)($it['vi'] ?? ''), 'url' => $s['url'], 'closable' => false,
					];
				}
			}
		}
		if ($slides === []) {
			return;
		}
		$this->initialState->provideInitialState('bar', ['slides' => $slides]);
		Util::addScript(Application::APP_ID, 'banner');
		Util::addStyle(Application::APP_ID, 'banner');
	}
}
