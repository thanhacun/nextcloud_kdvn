<?php

declare(strict_types=1);

namespace OCA\KdvnGreeting\AppInfo;

use OCA\KdvnGreeting\Listener\GreetingListener;
use OCP\AppFramework\App;
use OCP\AppFramework\Bootstrap\IBootContext;
use OCP\AppFramework\Bootstrap\IBootstrap;
use OCP\AppFramework\Bootstrap\IRegistrationContext;
use OCP\AppFramework\Http\Events\BeforeTemplateRenderedEvent;

class Application extends App implements IBootstrap {
	public const APP_ID = 'kdvn_greeting';
	public const EDITION = '2027';

	public function __construct(array $urlParams = []) {
		parent::__construct(self::APP_ID, $urlParams);
	}

	public function register(IRegistrationContext $context): void {
		$context->registerEventListener(BeforeTemplateRenderedEvent::class, GreetingListener::class);
	}

	public function boot(IBootContext $context): void {
	}
}
