<?php

declare(strict_types=1);

namespace OCA\KdvnRooms\Service;

use OCA\DAV\CalDAV\CalDavBackend;
use OCP\DB\QueryBuilder\IQueryBuilder;
use OCP\IAppConfig;
use OCP\IDBConnection;
use Sabre\VObject\Component\VCalendar;
use Sabre\VObject\FreeBusyGenerator;
use Sabre\VObject\Reader;

/**
 * Rooms that can be joined: "Fuji-Sakura" is made of Fuji and Sakura.
 *
 * Nextcloud accepts or declines a booking by looking only at the booked room's own calendar. So every booking of
 * a linked room is copied as a plain "busy" block into the calendars of the rooms it is linked to: a combined room
 * and its parts block each other, the parts don't block one another. Calendar's own room picker and its
 * accept/decline then need no change.
 *
 * A block holds only the times: no title, people or description. A booking that Nextcloud is about to decline is not
 * copied, otherwise a refused Fuji-Sakura booking (Fuji taken) would keep Sakura busy for nothing.
 *
 * The links are app config "combined_rooms", JSON {"<combined room id>": [<part id>, ...]}; kdvn_visitors reads it too.
 */
class CombinedRooms {
	public const PREFIX = 'kdvn-link-';
	private const APP = 'kdvn_rooms';
	private const PRINCIPAL = 'principals/calendar-rooms/calendar_resource_management-';
	private const KEEP = ['UID', 'DTSTAMP', 'DTSTART', 'DTEND', 'DURATION', 'RRULE', 'RDATE', 'EXDATE', 'RECURRENCE-ID', 'SEQUENCE', 'STATUS', 'TRANSP'];

	public function __construct(
		private IAppConfig $appConfig,
		private IDBConnection $db,
		private CalDavBackend $calDav,
	) {
	}

	// ---------------------------------------------------------------- links

	/** @return array<int, int[]> combined room id => ids of its parts */
	public function all(): array {
		$raw = json_decode($this->appConfig->getValueString(self::APP, 'combined_rooms', '{}'), true);
		$out = [];
		foreach (is_array($raw) ? $raw : [] as $id => $parts) {
			if (is_array($parts) && $parts !== []) {
				$out[(int)$id] = array_values(array_map('intval', $parts));
			}
		}
		return $out;
	}

	/** Checked before the room is saved, so a wrong choice changes nothing. $id is null for a new room. */
	public function validate(?int $id, array $parts, array $roomIds): array {
		$parts = array_values(array_unique(array_map('intval', $parts)));
		if ($parts === []) {
			return [];
		}
		if (count($parts) < 2) {
			throw new UserError('A combined room needs at least two rooms.');
		}
		$all = $this->all();
		foreach ($parts as $part) {
			if ($part === $id || !in_array($part, $roomIds, true)) {
				throw new UserError('Pick other existing rooms for the combined room.');
			}
			if (isset($all[$part])) {
				throw new UserError('A combined room can\'t be part of another combined room.');
			}
		}
		if ($id !== null && $this->combinedOf($id) !== []) {
			throw new UserError('This room is already part of a combined room, so it can\'t be a combined room itself.');
		}
		return $parts;
	}

	public function setParts(int $id, array $parts): void {
		$all = $this->all();
		$before = $this->group($id, $all);
		unset($all[$id]);
		if ($parts !== []) {
			$all[$id] = $parts;
		}
		$this->appConfig->setValueString(self::APP, 'combined_rooms', json_encode((object)$all));
		$this->rebuild(array_unique(array_merge($before, $this->group($id, $all))));
	}

	/** @return int[] combined rooms that contain this room */
	public function combinedOf(int $id): array {
		return array_keys(array_filter($this->all(), fn ($parts) => in_array($id, $parts, true)));
	}

	/** Rooms that are busy whenever this one is: its parts, or the combined rooms it belongs to, and combined rooms sharing a part. */
	private function linked(int $id): array {
		$all = $this->all();
		$out = $all[$id] ?? [];
		foreach ($all as $combined => $parts) {
			if ($combined !== $id && (in_array($id, $parts, true) || array_intersect($parts, $all[$id] ?? []) !== [])) {
				$out[] = $combined;
			}
		}
		return array_values(array_unique($out));
	}

	/** Every room connected to this one, directly or not. */
	private function group(int $id, array $all): array {
		$group = [$id];
		do {
			$size = count($group);
			foreach ($all as $combined => $parts) {
				$set = array_merge([$combined], $parts);
				if (array_intersect($set, $group) !== []) {
					$group = array_values(array_unique(array_merge($group, $set)));
				}
			}
		} while (count($group) > $size);
		return $group;
	}

	// --------------------------------------------------------------- blocks

	/** A booking in a room's calendar was saved or removed (called by RoomCalendarListener, inside Calendar's transaction). */
	public function onChange(string $principalUri, int $calendarId, string $uri, ?string $ics): void {
		if (!str_starts_with($principalUri, self::PRINCIPAL) || str_starts_with($uri, self::PREFIX) || $this->all() === []) {
			return;
		}
		$rooms = $this->rooms();
		$id = array_search(substr($principalUri, strlen(self::PRINCIPAL)), array_column($rooms, 'uid', 'id'), true);
		$targets = $id === false ? [] : $this->linked($id);
		if ($targets === []) {
			return;
		}
		$this->copy($rooms, $id, $targets, $calendarId, $uri, $ics, []);
	}

	/** Removes all blocks of these rooms and makes them again from the present and future bookings, oldest first. */
	public function rebuild(array $roomIds): void {
		$rooms = $this->rooms();
		$this->db->beginTransaction();
		try {
			$sources = [];
			foreach ($roomIds as $id) {
				$calendar = isset($rooms[$id]) ? $this->calDav->getCalendarByUri(self::PRINCIPAL . $rooms[$id]['uid'], CalDavBackend::RESOURCE_BOOKING_CALENDAR_URI) : null;
				if ($calendar === null) {
					continue;
				}
				foreach ($this->objects((int)$calendar['id']) as $object) {
					if (str_starts_with($object['uri'], self::PREFIX)) {
						$this->calDav->deleteCalendarObject((int)$calendar['id'], $object['uri'], CalDavBackend::CALENDAR_TYPE_CALENDAR, true);
					} elseif ($object['last'] === null || $object['last'] >= time()) {
						$sources[$object['id']] = ['room' => $id, 'calendar' => (int)$calendar['id'], 'uri' => $object['uri']];
					}
				}
			}
			ksort($sources);
			// Bookings not looked at yet, and refused ones, don't count as a conflict for the older ones.
			$ignore = [];
			foreach ($sources as $s) {
				$ignore[$s['calendar'] . '/' . $s['uri']] = true;
			}
			foreach ($sources as $s) {
				$targets = $this->linked($s['room']);
				$object = $this->calDav->getCalendarObject($s['calendar'], $s['uri']);
				if ($object !== null && $this->copy($rooms, $s['room'], $targets, $s['calendar'], $s['uri'], (string)$object['calendardata'], $ignore)) {
					unset($ignore[$s['calendar'] . '/' . $s['uri']]);
				}
			}
			$this->db->commit();
		} catch (\Throwable $e) {
			$this->db->rollBack();
			throw $e;
		}
	}

	/** @return bool false when the booking is (going to be) refused, cancelled or gone */
	private function copy(array $rooms, int $roomId, array $targets, int $calendarId, string $uri, ?string $ics, array $ignore): bool {
		$name = self::PREFIX . sha1($calendarId . '/' . $uri);
		$block = null;
		if ($ics !== null) {
			$source = Reader::read($ics);
			if ($source instanceof VCalendar && isset($source->VEVENT) && !$this->cancelled($source) && !$this->refused($source, $calendarId, $uri, $ignore)) {
				$block = $this->block($source, $name, $rooms[$roomId]['name']);
			}
			$source->destroy();
		}
		foreach ($targets as $target) {
			if (!isset($rooms[$target])) {
				continue;
			}
			$calendar = $this->calendarId($rooms[$target]['uid'], $block !== null);
			if ($calendar === null) {
				continue;
			}
			$exists = $this->calDav->getCalendarObject($calendar, $name . '.ics') !== null;
			if ($block === null) {
				if ($exists) {
					$this->calDav->deleteCalendarObject($calendar, $name . '.ics', CalDavBackend::CALENDAR_TYPE_CALENDAR, true);
				}
			} elseif ($exists) {
				$this->calDav->updateCalendarObject($calendar, $name . '.ics', $block);
			} else {
				$this->calDav->createCalendarObject($calendar, $name . '.ics', $block);
			}
		}
		return $block !== null;
	}

	/** Taking a room off a meeting, or deleting the meeting, leaves it in the room's calendar as cancelled. */
	private function cancelled(VCalendar $source): bool {
		foreach ($source->select('VEVENT') as $event) {
			if (strtoupper((string)($event->STATUS ?? '')) !== 'CANCELLED') {
				return false;
			}
		}
		return true;
	}

	/**
	 * Will Nextcloud decline this booking? Same rule as OCA\DAV\CalDAV\Schedule\Plugin: the room already has something in that
	 * time. Nextcloud doesn't answer for recurring meetings, so those are always copied.
	 */
	private function refused(VCalendar $source, int $calendarId, string $uri, array $ignore): bool {
		$event = $source->VEVENT;
		if (isset($event->RRULE) || isset($event->RDATE) || count($source->select('VEVENT')) > 1) {
			return false;
		}
		$start = $event->DTSTART->getDateTime();
		if (isset($event->DTEND)) {
			$end = $event->DTEND->getDateTime();
		} elseif (isset($event->DURATION)) {
			$end = $start->add($event->DURATION->getDateInterval());
		} else {
			$end = $event->DTSTART->hasTime() ? $start : $start->modify('+1 day');
		}
		if ($end <= $start) {
			return false;
		}
		$found = $this->calDav->calendarQuery($calendarId, [
			'name' => 'VCALENDAR',
			'comp-filters' => [[
				'name' => 'VEVENT', 'is-not-defined' => false, 'comp-filters' => [], 'prop-filters' => [],
				'time-range' => ['start' => $start, 'end' => $end],
			]],
			'prop-filters' => [], 'is-not-defined' => false, 'time-range' => null,
		]);
		$objects = [];
		foreach ($found as $other) {
			if ($other !== $uri && !isset($ignore[$calendarId . '/' . $other])) {
				$objects[] = (string)$this->calDav->getCalendarObject($calendarId, $other)['calendardata'];
			}
		}
		if ($objects === []) {
			return false;
		}
		$generator = new FreeBusyGenerator($start, $end, $objects, new \DateTimeZone('UTC'));
		return count($generator->getResult()->VFREEBUSY->select('FREEBUSY')) > 0;
	}

	/** The same times, nothing about who or what. */
	private function block(VCalendar $source, string $uid, string $roomName): string {
		$copy = clone $source;
		unset($copy->METHOD);
		foreach ($copy->select('VEVENT') as $event) {
			foreach ($event->children() as $child) {
				if (!in_array($child->name, self::KEEP, true)) {
					$event->remove($child);
				}
			}
			$event->UID = $uid;
			$event->SUMMARY = 'Booked: ' . $roomName;
		}
		$ics = $copy->serialize();
		$copy->destroy();
		return $ics;
	}

	/** The room's booking calendar; Nextcloud makes it at the first booking, so it may have to be made here. */
	private function calendarId(string $uid, bool $create): ?int {
		$principal = self::PRINCIPAL . $uid;
		$calendar = $this->calDav->getCalendarByUri($principal, CalDavBackend::RESOURCE_BOOKING_CALENDAR_URI);
		if ($calendar !== null) {
			return (int)$calendar['id'];
		}
		return $create ? (int)$this->calDav->createCalendar($principal, CalDavBackend::RESOURCE_BOOKING_CALENDAR_URI,
			['{DAV:}displayname' => CalDavBackend::RESOURCE_BOOKING_CALENDAR_NAME]) : null;
	}

	/** @return array<int, array{id: int, uid: string, name: string}> */
	private function rooms(): array {
		$qb = $this->db->getQueryBuilder();
		$result = $qb->select('id', 'uid', 'display_name')->from('calresources_rooms')->executeQuery();
		$rooms = [];
		while ($row = $result->fetch()) {
			$rooms[(int)$row['id']] = ['id' => (int)$row['id'], 'uid' => (string)$row['uid'], 'name' => (string)$row['display_name']];
		}
		$result->closeCursor();
		return $rooms;
	}

	/** @return array<int, array{id: int, uri: string, last: ?int}> */
	private function objects(int $calendarId): array {
		$qb = $this->db->getQueryBuilder();
		$qb->select('id', 'uri', 'lastoccurence')->from('calendarobjects')
			->where($qb->expr()->eq('calendarid', $qb->createNamedParameter($calendarId, IQueryBuilder::PARAM_INT)))
			->andWhere($qb->expr()->eq('calendartype', $qb->createNamedParameter(CalDavBackend::CALENDAR_TYPE_CALENDAR, IQueryBuilder::PARAM_INT)))
			->andWhere($qb->expr()->isNull('deleted_at'));
		$result = $qb->executeQuery();
		$out = [];
		while ($row = $result->fetch()) {
			$out[] = ['id' => (int)$row['id'], 'uri' => (string)$row['uri'], 'last' => $row['lastoccurence'] === null ? null : (int)$row['lastoccurence']];
		}
		$result->closeCursor();
		return $out;
	}
}
