<?php

declare(strict_types=1);

namespace OCA\KdvnVision\BackgroundJob;

use OCA\KdvnVision\Service\DashboardForcer;
use OCA\KdvnVision\Service\VisionSettings;
use OCP\AppFramework\Utility\ITimeFactory;
use OCP\BackgroundJob\TimedJob;

/** Daily: put the widget back into dashboards where it was removed (only when "force" is ticked). */
class ForceWidgetJob extends TimedJob {
	public function __construct(
		ITimeFactory $time,
		private VisionSettings $settings,
		private DashboardForcer $forcer,
	) {
		parent::__construct($time);
		$this->setInterval(24 * 3600);
	}

	protected function run($argument): void {
		if ($this->settings->forceWidget()) {
			$this->forcer->apply();
		}
	}
}
