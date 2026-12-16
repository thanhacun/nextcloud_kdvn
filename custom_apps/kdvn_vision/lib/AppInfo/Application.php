<?php

declare(strict_types=1);

namespace OCA\KdvnVision\AppInfo;

use OCA\KdvnVision\Dashboard\VisionWidget;
use OCP\AppFramework\App;
use OCP\AppFramework\Bootstrap\IBootstrap;
use OCP\AppFramework\Bootstrap\IRegistrationContext;
use OCP\AppFramework\Bootstrap\IBootContext;

class Application extends App implements IBootstrap {
	public const APP_ID = 'kdvn_vision';

	public function __construct(array $urlParams = []) {
		parent::__construct(self::APP_ID, $urlParams);
	}

	public function register(IRegistrationContext $context): void {
		$context->registerDashboardWidget(VisionWidget::class);
	}

	public function boot(IBootContext $context): void {
	}
}
