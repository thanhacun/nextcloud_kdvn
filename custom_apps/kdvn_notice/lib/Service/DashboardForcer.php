<?php

declare(strict_types=1);

namespace OCA\KdvnNotice\Service;

use OCA\KdvnNotice\AppInfo\Application;
use OCP\Config\IUserConfig;
use OCP\IAppConfig;
use OCP\IUser;
use OCP\IUserManager;

/**
 * Pins the sticky widgets at the front of the dashboard layout of every enabled reader, Vision first (top left). Nextcloud stores a layout as the comma list in the
 * user preference dashboard/layout and the default as app config dashboard/layout (read from DashboardService::getLayout on the 35.0.3
 * server). A user who removed a sticky widget gets it back at the next run (hourly job). Users who never saved a layout follow the
 * default, which is changed here.
 */
class DashboardForcer {
	private const FALLBACK_DEFAULT = 'recommendations,spreed,mail,calendar';

	public function __construct(
		private IAppConfig $appConfig,
		private IUserConfig $userConfig,
		private IUserManager $users,
		private Access $access,
		private Sources $sources,
	) {
	}

	/**
	 * The sticky widgets go to the very front in their fixed order (first = top left of the dashboard), the user's other widgets follow
	 * in their own order. A user who dragged a sticky widget elsewhere gets it back at the next run.
	 * @param list<string> $list @param list<string> $widgets @return list<string>|null the new list, or null when it already is right
	 */
	private function withWidgets(array $list, array $widgets): ?array {
		$new = array_merge($widgets, array_values(array_diff($list, $widgets)));
		return $new === $list ? null : $new;
	}

	/** @return int number of users whose saved layout was changed */
	public function apply(): int {
		$widgets = $this->sources->stickyWidgets();
		if ($widgets === []) {
			return 0;
		}
		$default = array_values(array_filter(explode(',', $this->appConfig->getValueString('dashboard', 'layout', self::FALLBACK_DEFAULT))));
		$newDefault = $this->withWidgets($default, $widgets);
		if ($newDefault !== null) {
			$this->appConfig->setValueString('dashboard', 'layout', implode(',', $newDefault));
		}
		$changed = 0;
		$this->users->callForAllUsers(function (IUser $user) use ($widgets, &$changed): void {
			if (!$user->isEnabled() || !$this->access->mayRead($user)) {
				return;
			}
			$uid = $user->getUID();
			if (!$this->userConfig->hasKey($uid, 'dashboard', 'layout')) {
				return; // follows the default, which now contains the widgets
			}
			$list = array_values(array_filter(explode(',', $this->userConfig->getValueString($uid, 'dashboard', 'layout'))));
			$new = $this->withWidgets($list, $widgets);
			if ($new === null) {
				return;
			}
			$this->userConfig->setValueString($uid, 'dashboard', 'layout', implode(',', $new));
			$changed++;
		});
		return $changed;
	}
}
