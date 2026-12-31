<?php

declare(strict_types=1);

namespace OCA\KdvnGreeting\Listener;

use OCA\KdvnGreeting\AppInfo\Application;
use OCA\KdvnGreeting\Letter;
use OCP\AppFramework\Http\Events\BeforeTemplateRenderedEvent;
use OCP\AppFramework\Http\TemplateResponse;
use OCP\AppFramework\Services\IInitialState;
use OCP\Config\IUserConfig;
use OCP\EventDispatcher\Event;
use OCP\EventDispatcher\IEventListener;
use OCP\IAppConfig;
use OCP\IGroupManager;
use OCP\IRequest;
use OCP\IUserSession;
use OCP\Util;

/**
 * Adds the message to a normal page of a signed-in user who has not seen it. The letter goes out only here (initial state): files in js/
 * can be fetched without signing in, so the text must never be put there. Admins can preview it on any date with ?newyear=preview.
 */
class GreetingListener implements IEventListener {
	private const FROM = '2027-01-01 00:00';
	private const UNTIL = '2027-01-11 00:00';

	public function __construct(
		private IUserSession $userSession,
		private IUserConfig $userConfig,
		private IGroupManager $groups,
		private IAppConfig $appConfig,
		private IRequest $request,
		private IInitialState $initialState,
	) {
	}

	public function handle(Event $event): void {
		// RENDER_AS_USER only: no login, 2FA, share-link, tablet or TV pages
		if (!($event instanceof BeforeTemplateRenderedEvent) || !$event->isLoggedIn()
			|| $event->getResponse()->getRenderAs() !== TemplateResponse::RENDER_AS_USER) {
			return;
		}
		$user = $this->userSession->getUser();
		if ($user === null) {
			return;
		}
		$uid = $user->getUID();
		$admin = $this->groups->isAdmin($uid);
		$preview = $admin && $this->request->getParam('newyear') === 'preview';
		if (!$preview) {
			$tz = new \DateTimeZone('Asia/Ho_Chi_Minh');
			$now = new \DateTimeImmutable('now', $tz);
			if ($now < new \DateTimeImmutable(self::FROM, $tz) || $now >= new \DateTimeImmutable(self::UNTIL, $tz)) {
				return;
			}
			// the group that does not get company notices either
			$denied = $this->appConfig->getValueString('kdvn_notice', 'denied_group', 'Limit');
			if (!$admin && $denied !== '' && $this->groups->isInGroup($uid, $denied)) {
				return;
			}
			if ($this->userConfig->getValueString($uid, Application::APP_ID, 'seen', '') === Application::EDITION) {
				return;
			}
		}
		$this->initialState->provideInitialState('letter', ['ja' => Letter::JA, 'vi' => Letter::VI, 'html' => Letter::HTML, 'preview' => $preview]);
		Util::addScript(Application::APP_ID, 'greeting-2');
		Util::addStyle(Application::APP_ID, 'greeting');
	}
}
