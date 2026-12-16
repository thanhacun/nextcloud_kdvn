<?php

declare(strict_types=1);

namespace OCA\KdvnOpinion\Settings;

use OCA\KdvnOpinion\AppInfo\Application;
use OCA\KdvnOpinion\Service\BoxStore;
use OCP\AppFramework\Http\TemplateResponse;
use OCP\IAppConfig;
use OCP\IGroupManager;
use OCP\IURLGenerator;
use OCP\Settings\ISettings;
use OCP\Util;

/** Administration settings > Opinion boxes (administrators only). */
class Admin implements ISettings {
	public function __construct(
		private BoxStore $boxes,
		private IGroupManager $groupManager,
		private IURLGenerator $urlGenerator,
		private IAppConfig $config,
	) {
	}

	public function getForm(): TemplateResponse {
		$this->boxes->seedDefaultsIfEmpty();
		Util::addScript(Application::APP_ID, 'admin');
		Util::addScript(Application::APP_ID, 'sticky');
		Util::addStyle(Application::APP_ID, 'opinion');
		$groups = array_map(
			fn ($g) => ['id' => $g->getGID(), 'name' => $g->getDisplayName()],
			$this->groupManager->search(''),
		);
		return new TemplateResponse(Application::APP_ID, 'admin', [
			'boxes' => $this->boxes->all(),
			'groups' => $groups,
			'sticky' => $this->config->getValueString(Application::APP_ID, 'sticky_widget', '0') === '1',
			'stickyUrl' => $this->urlGenerator->linkToRoute('kdvn_opinion.settings_api.sticky'),
			'saveUrl' => $this->urlGenerator->linkToRoute('kdvn_opinion.settings_api.save'),
			// the box address with a marker the script swaps for the slug
			'addressTemplate' => $this->urlGenerator->linkToRouteAbsolute('kdvn_opinion.page.box', ['slug' => 'SLUG-MARKER']),
		], '');
	}

	public function getSection(): string {
		return 'kdvn_opinion';
	}

	public function getPriority(): int {
		return 10;
	}
}
