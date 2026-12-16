<?php

declare(strict_types=1);

namespace OCA\KdvnOpinion\AppInfo;

use OCA\KdvnOpinion\Dashboard\OpinionWidget;
use OCA\KdvnOpinion\Listener\NoticeListener;
use OCA\KdvnOpinion\Notification\Notifier;
use OCP\AppFramework\App;
use OCP\AppFramework\Bootstrap\IBootContext;
use OCP\AppFramework\Bootstrap\IBootstrap;
use OCP\AppFramework\Bootstrap\IRegistrationContext;

class Application extends App implements IBootstrap {
	public const APP_ID = 'kdvn_opinion';

	public function __construct(array $urlParams = []) {
		parent::__construct(self::APP_ID, $urlParams);
	}

	public function register(IRegistrationContext $context): void {
		$context->registerNotifierService(Notifier::class);
		$context->registerDashboardWidget(OpinionWidget::class);
		// Notices (kdvn_notice) asks every app what it offers; listening by class name keeps this app independent of it.
		$context->registerEventListener(NoticeListener::EVENT, NoticeListener::class);
	}

	public function boot(IBootContext $context): void {
	}
}
