<?php

declare(strict_types=1);

namespace OCA\KdvnRooms\Listener;

use OCA\KdvnRooms\Service\CombinedRooms;
use OCP\Calendar\Events\AbstractCalendarObjectEvent;
use OCP\Calendar\Events\CalendarObjectDeletedEvent;
use OCP\Calendar\Events\CalendarObjectMovedToTrashEvent;
use OCP\EventDispatcher\Event;
use OCP\EventDispatcher\IEventListener;
use Psr\Container\ContainerInterface;

/**
 * Keeps combined rooms and their parts in step, see Service\CombinedRooms. It must run at once, not in a job: Nextcloud decides
 * about the next booking from what is in the room's calendar at that moment. People's own calendars are skipped before
 * anything is loaded.
 *
 * @template-implements IEventListener<Event>
 */
class RoomCalendarListener implements IEventListener {
	public function __construct(
		private ContainerInterface $container,
	) {
	}

	public function handle(Event $event): void {
		if (!$event instanceof AbstractCalendarObjectEvent) {
			return;
		}
		$principal = (string)($event->getCalendarData()['principaluri'] ?? '');
		if (!str_starts_with($principal, 'principals/calendar-rooms/')) {
			return;
		}
		$object = $event->getObjectData();
		$gone = $event instanceof CalendarObjectDeletedEvent || $event instanceof CalendarObjectMovedToTrashEvent;
		$this->container->get(CombinedRooms::class)->onChange($principal, $event->getCalendarId(), (string)$object['uri'],
			$gone ? null : (string)$object['calendardata']);
	}
}
