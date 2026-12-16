<?php

declare(strict_types=1);

namespace OCA\KdvnNotice\Listener;

use OCA\KdvnNotice\AppInfo\Application;
use OCA\KdvnNotice\Service\Sources;
use OCP\AppFramework\Http\Events\BeforeTemplateRenderedEvent;
use OCP\AppFramework\Services\IInitialState;
use OCP\EventDispatcher\Event;
use OCP\EventDispatcher\IEventListener;
use OCP\Util;

/**
 * On the dashboard page only: hands js/lock.js the ids of the sticky widgets, so that script can stop users dragging them
 * or unticking them in Customize. The hourly StickyJob stays the safety net (Nextcloud has no way to lock a widget itself).
 */
class LockListener implements IEventListener {
	public function __construct(
		private Sources $sources,
		private IInitialState $initialState,
	) {
	}

	public function handle(Event $event): void {
		if (!($event instanceof BeforeTemplateRenderedEvent) || !$event->isLoggedIn() || $event->getResponse()->getApp() !== 'dashboard') {
			return;
		}
		$ids = $this->sources->stickyWidgets();
		if ($ids === []) {
			return;
		}
		$this->initialState->provideInitialState('lock', ['widgets' => $ids]);
		Util::addScript(Application::APP_ID, 'lock-2');
	}
}
