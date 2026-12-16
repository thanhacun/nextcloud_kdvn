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

	/** @return list<string> widget ids to keep at the front of every dashboard, in the order they are pinned (lowest position first) */
	public function stickyWidgets(): array {
		$allowed = $this->settings->allowedApps();
		$order = $this->settings->appOrder();
		$sticky = array_filter($this->collect(null)->getSticky(), fn ($s) => in_array($s['app'], $allowed, true) && $s['widget'] !== '');
		foreach ($sticky as &$s) {
			$s['pos'] = $order[$s['app']] ?? $s['priority']; // the admin's number wins over the app's default
		}
		unset($s);
		usort($sticky, fn ($a, $b) => [$a['pos'], $a['app']] <=> [$b['pos'], $b['app']]);
		return array_values(array_unique(array_column($sticky, 'widget')));
	}

	/** @return array<string, int> app id => the position it would get now (the admin's number, else the app's default), for the settings page */
	public function positions(): array {
		$order = $this->settings->appOrder();
		$out = [];
		foreach ($this->collect(null)->getSticky() as $s) {
			$out[$s['app']] = $order[$s['app']] ?? $s['priority'];
		}
		foreach ($order as $app => $n) {
			$out[$app] = $n;
		}
		return $out;
	}
}
