<?php

declare(strict_types=1);

namespace OCA\KdvnOpinion\Listener;

use OCA\KdvnOpinion\AppInfo\Application;
use OCP\EventDispatcher\Event;
use OCP\EventDispatcher\IEventListener;
use OCP\IAppConfig;

/**
 * Answers kdvn_notice's CollectNoticeItemsEvent (contract: custom_apps/kdvn_notice/lib/Event/CollectNoticeItemsEvent.php), matched by
 * class name so this app does not depend on kdvn_notice. It only asks to be sticky; Notices pins the widget only if an admin ticked
 * this app in Administration settings > Notices. The switch (app config `sticky_widget`) is in Administration settings > Opinion boxes.
 */
class NoticeListener implements IEventListener {
	public const EVENT = 'OCA\KdvnNotice\Event\CollectNoticeItemsEvent';

	public function __construct(
		private IAppConfig $config,
	) {
	}

	public function handle(Event $event): void {
		if (!is_a($event, self::EVENT)) {
			return;
		}
		$event->offer(Application::APP_ID, 'Opinion boxes');
		if ($this->config->getValueString(Application::APP_ID, 'sticky_widget', '0') === '1') {
			$event->addStickyWidget(Application::APP_ID, Application::APP_ID, 20); // default position; the admin's number in Notices overrides
		}
	}
}
