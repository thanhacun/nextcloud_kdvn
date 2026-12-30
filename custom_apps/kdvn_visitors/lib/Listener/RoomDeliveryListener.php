<?php

declare(strict_types=1);

namespace OCA\KdvnVisitors\Listener;

use OCA\DAV\Events\SabrePluginAuthInitEvent;
use OCP\EventDispatcher\Event;
use OCP\EventDispatcher\IEventListener;

/**
 * Lets a booking made by an app reach the room.
 *
 * ICreateFromString (used by CalendarBooking) runs on Nextcloud's embedded calendar server, which looks for invited
 * principals among users and groups only (seen in 35.0.4, EmbeddedCalDavServer). The room was "not found", its calendar
 * stayed empty and Calendar let someone else book it. The normal server already has the rooms, so nothing changes there.
 *
 * @template-implements IEventListener<Event>
 */
class RoomDeliveryListener implements IEventListener {
	public function handle(Event $event): void {
		if (!$event instanceof SabrePluginAuthInitEvent) {
			return;
		}
		$server = $event->getServer();
		// The ACL plugin is added after this event, so wait for the first message; 1 = before the delivery itself (100).
		$server->on('schedule', function () use ($server): void {
			$acl = $server->getPlugin('acl');
			if ($acl instanceof \Sabre\DAVACL\Plugin) {
				$acl->principalCollectionSet = array_values(array_unique(array_merge($acl->principalCollectionSet,
					['principals/calendar-resources', 'principals/calendar-rooms'])));
			}
		}, 1);
	}
}
