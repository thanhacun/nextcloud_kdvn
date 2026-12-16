<?php

declare(strict_types=1);

namespace OCA\KdvnVision\Service;

use OCA\KdvnVision\AppInfo\Application;
use OCP\Config\IUserConfig;
use OCP\IAppConfig;
use OCP\IUser;
use OCP\IUserManager;

/**
 * Keeps the widget in the dashboard layout of every enabled reader. Nextcloud stores a layout as the comma list in the
 * user preference dashboard/layout, and the default as app config dashboard/layout (read from DashboardService::getLayout
 * on the 35.0.3 server). A user who removed the widget gets it back at the next run (daily job). Users who never saved a
 * layout follow the default, which is changed once here.
 */
class DashboardForcer {
	private const FALLBACK_DEFAULT = 'recommendations,spreed,mail,calendar';

	public function __construct(
		private IAppConfig $appConfig,
		private IUserConfig $userConfig,
		private IUserManager $users,
		private Access $access,
	) {
	}

	/** @return int number of users whose saved layout was changed */
	public function apply(): int {
		$id = Application::APP_ID;
		$default = array_values(array_filter(explode(',', $this->appConfig->getValueString('dashboard', 'layout', self::FALLBACK_DEFAULT))));
		if (!in_array($id, $default, true)) {
			array_unshift($default, $id);
			$this->appConfig->setValueString('dashboard', 'layout', implode(',', $default));
		}
		$changed = 0;
		$this->users->callForAllUsers(function (IUser $user) use ($id, &$changed): void {
			if (!$user->isEnabled() || !$this->access->mayRead($user)) {
				return;
			}
			$uid = $user->getUID();
			if (!$this->userConfig->hasKey($uid, 'dashboard', 'layout')) {
				return; // follows the default, which now contains the widget
			}
			$list = array_values(array_filter(explode(',', $this->userConfig->getValueString($uid, 'dashboard', 'layout'))));
			if (in_array($id, $list, true)) {
				return;
			}
			array_unshift($list, $id);
			$this->userConfig->setValueString($uid, 'dashboard', 'layout', implode(',', $list));
			$changed++;
		});
		return $changed;
	}
}
