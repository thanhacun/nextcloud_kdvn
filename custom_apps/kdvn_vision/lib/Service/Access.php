<?php

declare(strict_types=1);

namespace OCA\KdvnVision\Service;

use OCA\KdvnVision\AppInfo\Application;
use OCP\IAppConfig;
use OCP\IGroupManager;
use OCP\IUser;

/** Editors = Nextcloud admins + members of the group in app config `editor_group` (default `vision_admin`). Everyone signed in may read. */
class Access {
	public function __construct(
		private IGroupManager $groups,
		private IAppConfig $config,
	) {
	}

	public function editorGroup(): string {
		return $this->config->getValueString(Application::APP_ID, 'editor_group', 'vision_admin');
	}

	public function mayEdit(?IUser $user): bool {
		if ($user === null) {
			return false;
		}
		return $this->groups->isAdmin($user->getUID()) || $this->groups->isInGroup($user->getUID(), $this->editorGroup());
	}
}
