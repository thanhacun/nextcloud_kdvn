<?php

declare(strict_types=1);

namespace OCA\KdvnVision\Settings;

use OCP\IURLGenerator;
use OCP\Settings\IIconSection;

class Section implements IIconSection {
	public function __construct(
		private IURLGenerator $urlGenerator,
	) {
	}

	public function getID(): string {
		return 'kdvn_vision';
	}

	public function getName(): string {
		return 'Vision';
	}

	public function getPriority(): int {
		return 78;
	}

	public function getIcon(): string {
		return $this->urlGenerator->imagePath('kdvn_vision', 'app-dark.svg');
	}
}
