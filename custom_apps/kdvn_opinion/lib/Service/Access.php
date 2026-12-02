<?php

declare(strict_types=1);

namespace OCA\KdvnOpinion\Service;

use OCP\IGroupManager;
use OCP\IUser;

/**
 * Who may read the opinions of a box: members of that box's reader group, and nobody else.
 * Nextcloud administrators get NO special right here (design decision, docs/union-opinion-box/design.md).
 * Every route that returns an opinion must call isReader() with the box that owns it.
 */
class Access {
	public function __construct(
		private IGroupManager $groups,
		private BoxStore $boxes,
	) {
	}

	public function isReader(?IUser $user, array $box): bool {
		if ($user === null || $box['readerGroup'] === '') {
			return false;
		}
		return $this->groups->isInGroup($user->getUID(), $box['readerGroup']);
	}

	/** @return list<array<string, mixed>> the boxes this user reads */
	public function boxesFor(?IUser $user): array {
		return array_values(array_filter($this->boxes->all(), fn ($b) => $this->isReader($user, $b)));
	}
}
