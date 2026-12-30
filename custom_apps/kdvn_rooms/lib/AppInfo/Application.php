<?php

declare(strict_types=1);

namespace OCA\KdvnRooms\AppInfo;

use OCA\KdvnRooms\Listener\RoomCalendarListener;
use OCP\AppFramework\App;
use OCP\AppFramework\Bootstrap\IBootContext;
use OCP\AppFramework\Bootstrap\IBootstrap;
use OCP\AppFramework\Bootstrap\IRegistrationContext;
use OCP\Calendar\Events\CalendarObjectCreatedEvent;
use OCP\Calendar\Events\CalendarObjectDeletedEvent;
use OCP\Calendar\Events\CalendarObjectMovedToTrashEvent;
use OCP\Calendar\Events\CalendarObjectRestoredEvent;
use OCP\Calendar\Events\CalendarObjectUpdatedEvent;

class Application extends App implements IBootstrap {
	public const APP_ID = 'kdvn_rooms';

	public function __construct(array $urlParams = []) {
		parent::__construct(self::APP_ID, $urlParams);
	}

	public function register(IRegistrationContext $context): void {
		// Combined rooms (Fuji-Sakura = Fuji + Sakura), see Service/CombinedRooms
		foreach ([CalendarObjectCreatedEvent::class, CalendarObjectUpdatedEvent::class, CalendarObjectRestoredEvent::class,
			CalendarObjectMovedToTrashEvent::class, CalendarObjectDeletedEvent::class] as $eventClass) {
			$context->registerEventListener($eventClass, RoomCalendarListener::class);
		}
	}

	public function boot(IBootContext $context): void {
		// No top-bar entry: the app lives in Administration settings > Meeting rooms (it had a top-bar entry
		// until 0.2.2; Nextcloud 35's own resource management made it redundant there).
	}
}
