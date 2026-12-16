<?php

declare(strict_types=1);

namespace OCA\KdvnNotice\Settings;

use OCP\IURLGenerator;
use OCP\Settings\IIconSection;

class Section implements IIconSection {
	public function __construct(
		private IURLGenerator $urlGenerator,
	) {
	}

	public function getID(): string {
		return 'kdvn_notice';
	}

	public function getName(): string {
		return 'Notices';
	}

	public function getPriority(): int {
		return 79;
	}

	public function getIcon(): string {
		return $this->urlGenerator->imagePath('kdvn_notice', 'app-dark.svg');
	}
}
