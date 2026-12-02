<?php

declare(strict_types=1);

namespace OCA\KdvnOpinion\Notification;

use OCA\KdvnOpinion\AppInfo\Application;
use OCP\IURLGenerator;
use OCP\Notification\INotification;
use OCP\Notification\INotifier;
use OCP\Notification\UnknownNotificationException;

/**
 * Turns the stored "new_opinions" notification into text. PRIVACY: the text holds only the box name and a count, never
 * an opinion, a name or a topic.
 */
class Notifier implements INotifier {
	public function __construct(
		private IURLGenerator $urlGenerator,
	) {
	}

	public function getID(): string {
		return Application::APP_ID;
	}

	public function getName(): string {
		return 'Opinion boxes';
	}

	public function prepare(INotification $notification, string $languageCode): INotification {
		if ($notification->getApp() !== Application::APP_ID || $notification->getSubject() !== 'new_opinions') {
			throw new UnknownNotificationException();
		}
		$p = $notification->getSubjectParameters();
		$count = (int)($p['count'] ?? 0);
		$box = (string)($p['box'] ?? '');
		if (($p['lang'] ?? 'en') === 'vi') {
			$text = 'Có ' . $count . ' ý kiến mới trong "' . $box . '"';
		} else {
			$text = $count === 1 ? '1 new opinion in "' . $box . '"' : $count . ' new opinions in "' . $box . '"';
		}
		$notification->setParsedSubject($text)
			->setLink($this->urlGenerator->linkToRouteAbsolute('kdvn_opinion.reader.opinions', ['slug' => (string)($p['slug'] ?? '')]))
			->setIcon($this->urlGenerator->getAbsoluteURL($this->urlGenerator->imagePath(Application::APP_ID, 'app-dark.svg')));
		return $notification;
	}
}
