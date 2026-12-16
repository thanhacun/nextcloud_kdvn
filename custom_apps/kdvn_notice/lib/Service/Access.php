<?php

declare(strict_types=1);

namespace OCA\KdvnNotice\Service;

use OCP\IGroupManager;
use OCP\IUser;

/** Readers = every signed-in user except members of the denied group (default `Limit`); admins are never denied. */
class Access {
	public function __construct(
		private IGroupManager $groups,
		private NoticeSettings $settings,
	) {
	}

	public function mayRead(?IUser $user): bool {
		if ($user === null) {
			return false;
		}
		if ($this->groups->isAdmin($user->getUID())) {
			return true;
		}
		$denied = $this->settings->deniedGroup();
		return $denied === '' || !$this->groups->isInGroup($user->getUID(), $denied);
	}
}
