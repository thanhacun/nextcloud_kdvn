<?php

declare(strict_types=1);

namespace OCA\KdvnNotice\Event;

use OCP\EventDispatcher\Event;
use OCP\IUser;

/**
 * The contract between Notices and the apps that use it (kdvn_vision, kdvn_opinion). Other apps listen for this class by name
 * (`OCA\KdvnNotice\Event\CollectNoticeItemsEvent`) and never import Notices code, so they work when Notices is not installed.
 *
 * A listener calls:
 *  - offer($appId, $label)                    always: the app appears in Notices settings with an "Allowed" tick;
 *  - addSlides($appId, $tag, $url, $items)    only when $getUser() is not null, the app's own "show in the bar" switch is on and
 *                                             there is something to show for that user; $items = list of ['n' => '1', 'ja' => '', 'vi' => ''];
 *  - addStickyWidget($appId, $widgetId, $priority)  only when the app's own "keep in every dashboard" switch is on; the sticky
 *                                             widgets are pinned at the front of the dashboard in ascending priority (10 = first, top left).
 * Notices uses the slides and the widget only if an admin has allowed that app.
 */
class CollectNoticeItemsEvent extends Event {
	/** @var array<string, string> */
	private array $offers = [];
	/** @var list<array{app: string, tag: string, url: string, items: list<array>}> */
	private array $slides = [];
	/** @var list<array{app: string, widget: string, priority: int}> */
	private array $sticky = [];

	public function __construct(private ?IUser $user) {
		parent::__construct();
	}

	public function getUser(): ?IUser {
		return $this->user;
	}

	public function offer(string $appId, string $label): void {
		$this->offers[$appId] = $label;
	}

	public function addSlides(string $appId, string $tag, string $url, array $items): void {
		$this->slides[] = ['app' => $appId, 'tag' => $tag, 'url' => $url, 'items' => array_values($items)];
	}

	public function addStickyWidget(string $appId, string $widgetId, int $priority = 50): void {
		$this->sticky[] = ['app' => $appId, 'widget' => $widgetId, 'priority' => $priority];
	}

	/** @return array<string, string> */
	public function getOffers(): array {
		return $this->offers;
	}

	public function getSlides(): array {
		return $this->slides;
	}

	public function getSticky(): array {
		return $this->sticky;
	}
}
