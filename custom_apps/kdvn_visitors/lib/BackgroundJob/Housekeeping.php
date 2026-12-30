<?php

declare(strict_types=1);

namespace OCA\KdvnVisitors\BackgroundJob;

use OCA\KdvnVisitors\Service\AppSettings;
use OCA\KdvnVisitors\Service\Messenger;
use OCA\KdvnVisitors\Service\RegularStore;
use OCA\KdvnVisitors\Service\DepartmentDirectory;
use OCA\KdvnVisitors\Service\VisitStore;
use OCP\AppFramework\Utility\ITimeFactory;
use OCP\BackgroundJob\IJob;
use OCP\BackgroundJob\TimedJob;
use OCP\IConfig;
use Psr\Log\LoggerInterface;

/**
 * Runs every 5 minutes with Nextcloud's cron (your host crontab runs cron.php every 5 minutes). Reminders every run; the tidy-up below about every 15 minutes.
 *  - Guests waiting 3 minutes or more: one Talk reminder to the Reception desk.
 *  - Guests still "in the building" are checked out a set time after their visit ends
 *    (Administration settings > Visitors), and at the latest after midnight.
 *  - Walk-ins nobody answered from a previous day are marked declined.
 *  - Once a day the department list for the TV areas is read from Odoo (when set up).
 *  - Visits older than the retention period (default 90 days) are deleted.
 */
class Housekeeping extends TimedJob {
	/** Walk-ins and visits without an end time are assumed to last this long. */
	private const ASSUMED_LENGTH = 2 * 3600;

	public function __construct(
		ITimeFactory $time,
		private VisitStore $store,
		private RegularStore $regulars,
		private AppSettings $settings,
		private LoggerInterface $logger,
		private Messenger $messenger,
		private IConfig $config,
		private DepartmentDirectory $departments,
	) {
		parent::__construct($time);
		$this->setInterval(300); // every 5 minutes: waiting-guest reminders; the tidy-up below still runs every 15
		$this->setTimeSensitivity(IJob::TIME_INSENSITIVE);
	}

	/** Guests waiting 3 minutes or more get one reminder in the Reception desk conversation. */
	private function remindWaiting(int $now): void {
		$after = 180;
		foreach ($this->store->listWaitingSince($now - 4 * 3600, $now - $after) as $visit) {
			$this->messenger->stillWaiting($visit, max($after / 60, intdiv($now - (int)$visit['start_at'], 60)));
		}
	}

	protected function run($argument): void {
		$now = $this->time->getTime();
		$this->remindWaiting($now);

		$last = (int)$this->config->getAppValue('kdvn_visitors', 'housekeeping_last', '0');
		if ($now - $last < 840) {
			return; // tidy-up ran less than about 15 minutes ago
		}
		$this->config->setAppValue('kdvn_visitors', 'housekeeping_last', (string)$now);
		$startOfToday = (new \DateTimeImmutable('today', $this->settings->officeTimezone()))->getTimestamp();

		// Guests still "in the building": checked out a while after their visit ended (setting),
		// and in any case once the day is over.
		$grace = $this->settings->autoCheckoutMinutes() * 60;
		foreach ($this->store->listStale('checked_in', 'checked_in_at', $now) as $visit) {
			$end = $visit['end_at'] ?? ($visit['start_at'] + self::ASSUMED_LENGTH);
			$checkedOutAt = null;
			if ($grace > 0 && $now >= $end + $grace) {
				$checkedOutAt = $end + $grace; // record the time it became due, not when cron noticed
			} elseif ((int)$visit['checked_in_at'] < $startOfToday) {
				$checkedOutAt = $now;
			}
			if ($checkedOutAt !== null) {
				$this->store->update($visit['id'], ['status' => 'checked_out', 'checked_out_at' => min($checkedOutAt, $now)]);
			}
		}
		foreach ($this->store->listStale('waiting', 'start_at', $startOfToday) as $visit) {
			$this->store->update($visit['id'], ['status' => 'declined', 'decided_by' => 'auto']);
		}

		$this->regulars->deleteEndedBefore($now - $this->settings->retentionDays() * 86400); // old expired / withdrawn cards

		$deleted = $this->store->deleteStartedBefore($now - $this->settings->retentionDays() * 86400);
		if ($deleted > 0) {
			$this->logger->info("kdvn_visitors: deleted $deleted visit(s) older than {$this->settings->retentionDays()} days");
		}

		try {
			$this->departments->syncIfDue($now);
		} catch (\RuntimeException $e) {
			$this->logger->warning('kdvn_visitors: department list not updated, the old one stays in use: ' . $e->getMessage());
		}
	}
}
