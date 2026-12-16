<?php

declare(strict_types=1);

namespace OCA\KdvnNotice\Service;

use OCA\KdvnNotice\Event\CollectNoticeItemsEvent;
use OCP\EventDispatcher\IEventDispatcher;
use OCP\IUser;

/** Asks the other apps what they offer (see CollectNoticeItemsEvent) and keeps only what an admin has allowed. */
class Sources {
	public function __construct(
		private IEventDispatcher $dispatcher,
		private NoticeSettings $settings,
	) {
	}

	private function collect(?IUser $user): CollectNoticeItemsEvent {
		$event = new CollectNoticeItemsEvent($user);
		$this->dispatcher->dispatchTyped($event);
		return $event;
	}

	/** @return array<string, string> appId => label of every app that offers itself */
	public function offers(): array {
		return $this->collect(null)->getOffers();
	}

	/** @return list<array{app: string, tag: string, url: string, items: list<array>}> */
	public function slidesFor(IUser $user): array {
		$allowed = $this->settings->allowedApps();
		return array_values(array_filter($this->collect($user)->getSlides(), fn ($s) => in_array($s['app'], $allowed, true)));
	}

	/** @return list<string> widget ids to keep in every dashboard */
	public function stickyWidgets(): array {
		$allowed = $this->settings->allowedApps();
		$ids = [];
		foreach ($this->collect(null)->getSticky() as $s) {
			if (in_array($s['app'], $allowed, true) && $s['widget'] !== '') {
				$ids[] = $s['widget'];
			}
		}
		return array_values(array_unique($ids));
	}
}
