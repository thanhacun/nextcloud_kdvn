<?php

declare(strict_types=1);

namespace OCA\KdvnNotice\BackgroundJob;

use OCA\KdvnNotice\Service\DashboardForcer;
use OCP\AppFramework\Utility\ITimeFactory;
use OCP\BackgroundJob\TimedJob;

/** Hourly: put the sticky widgets back where a user removed them, and add newly switched-on ones. */
class StickyJob extends TimedJob {
	public function __construct(
		ITimeFactory $time,
		private DashboardForcer $forcer,
	) {
		parent::__construct($time);
		$this->setInterval(3600);
	}

	protected function run($argument): void {
		$this->forcer->apply();
	}
}
