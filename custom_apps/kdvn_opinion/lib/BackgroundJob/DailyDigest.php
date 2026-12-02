<?php

declare(strict_types=1);

namespace OCA\KdvnOpinion\BackgroundJob;

use OCA\KdvnOpinion\AppInfo\Application;
use OCA\KdvnOpinion\Service\BoxStore;
use OCA\KdvnOpinion\Service\ItemStore;
use OCP\AppFramework\Utility\ITimeFactory;
use OCP\BackgroundJob\IJob;
use OCP\BackgroundJob\TimedJob;
use OCP\IAppConfig;
use OCP\IGroupManager;
use OCP\Notification\IManager;

/**
 * Once a day (first run after 08:00 Vietnam time) tells the readers of each box how many new opinions arrived, in a
 * Nextcloud notification without any content. PRIVACY: a notification per opinion would show readers the minute an
 * anonymous opinion was sent, which the app deliberately does not store; a daily digest shows only the day.
 */
class DailyDigest extends TimedJob {
	public function __construct(
		ITimeFactory $time,
		private BoxStore $boxes,
		private ItemStore $items,
		private IGroupManager $groups,
		private IManager $notifications,
		private IAppConfig $config,
	) {
		parent::__construct($time);
		$this->setInterval(3600);
		$this->setTimeSensitivity(IJob::TIME_INSENSITIVE);
	}

	protected function run($argument): void {
		$now = new \DateTimeImmutable('now', new \DateTimeZone('Asia/Ho_Chi_Minh'));
		if ((int)$now->format('G') < 8) {
			return;
		}
		$today = $now->format('Y-m-d');
		if ($this->config->getValueString(Application::APP_ID, 'digest_date', '') === $today) {
			return;
		}
		$this->config->setValueString(Application::APP_ID, 'digest_date', $today);

		foreach ($this->boxes->all() as $box) {
			$group = $box['readerGroup'] === '' ? null : $this->groups->get($box['readerGroup']);
			if ($group === null) {
				continue;
			}
			$key = 'last_item_' . $box['id'];
			['count' => $count, 'max' => $max] = $this->items->countNewAfter($box['id'], $this->config->getValueInt(Application::APP_ID, $key, 0));
			if ($count === 0) {
				continue;
			}
			// drop yesterday's notice of this box for every reader, then send the new one
			$old = $this->notifications->createNotification();
			$old->setApp(Application::APP_ID)->setObject('box', (string)$box['id']);
			$this->notifications->markProcessed($old);
			foreach ($group->searchUsers('') as $user) {
				if (!$user->isEnabled()) {
					continue;
				}
				$n = $this->notifications->createNotification();
				$n->setApp(Application::APP_ID)
					->setUser($user->getUID())
					->setDateTime(new \DateTime())
					->setObject('box', (string)$box['id'])
					->setSubject('new_opinions', ['count' => $count, 'box' => $box['name'], 'lang' => $box['lang'], 'slug' => $box['slug']]);
				$this->notifications->notify($n);
			}
			$this->config->setValueInt(Application::APP_ID, $key, $max);
		}
	}
}
