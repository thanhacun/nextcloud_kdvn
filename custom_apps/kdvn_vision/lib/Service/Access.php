<?php

declare(strict_types=1);

namespace OCA\KdvnVision\Service;

use OCP\IGroupManager;
use OCP\IUser;

/**
 * Editors = Nextcloud admins + members of the editor group (default `vision_admin`).
 * Readers = everyone signed in except members of the denied group (default `Limit`, the temporary/guest accounts, the
 * same group the directory app denies). Admins and editors are never denied.
 */
class Access {
	public function __construct(
		private IGroupManager $groups,
		private VisionSettings $settings,
	) {
	}

	public function mayEdit(?IUser $user): bool {
		if ($user === null) {
			return false;
		}
		return $this->groups->isAdmin($user->getUID()) || $this->groups->isInGroup($user->getUID(), $this->settings->editorGroup());
	}

	public function mayRead(?IUser $user): bool {
		if ($user === null) {
			return false;
		}
		if ($this->mayEdit($user)) {
			return true;
		}
		$denied = $this->settings->deniedGroup();
		return $denied === '' || !$this->groups->isInGroup($user->getUID(), $denied);
	}
}
