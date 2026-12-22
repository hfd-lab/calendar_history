<?php

declare(strict_types=1);

namespace OCA\CalendarHistory\Settings;

use OCA\CalendarHistory\AppInfo\Application;
use OCA\CalendarHistory\Service\SettingsService;
use OCP\AppFramework\Http\TemplateResponse;
use OCP\IGroupManager;
use OCP\Settings\ISettings;
use OCP\Util;

class AdminSettings implements ISettings {
	public function __construct(
		private SettingsService $settings,
		private IGroupManager $groupManager,
	) {
	}

	public function getForm(): TemplateResponse {
		$settings = $this->settings->get();
		$groups = [];
		foreach ($settings['visibleGroups'] as $gid) {
			$group = $this->groupManager->get($gid);
			$groups[] = ['id' => $gid, 'displayName' => $group?->getDisplayName() ?? $gid];
		}

		Util::addScript(Application::APP_ID, 'admin');
		Util::addStyle(Application::APP_ID, 'admin');

		return new TemplateResponse(Application::APP_ID, 'admin', [
			'state' => [
				'settings' => $settings,
				'groups' => $groups,
			],
		], '');
	}

	public function getSection(): string {
		return 'groupware';
	}

	public function getPriority(): int {
		return 60;
	}
}
