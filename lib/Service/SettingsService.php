<?php

declare(strict_types=1);

namespace OCA\CalendarHistory\Service;

use OCA\CalendarHistory\AppInfo\Application;
use OCP\IAppConfig;

/**
 * Admin settings of the app.
 *
 * Who may see the history (any rule is enough; the person must also have access to the calendar):
 *  - visibleAdmins: members of the admin group
 *  - visibleGroups: members of these groups
 *  - visibleOwner:  the owner of the calendar
 *  - visibleAll:    everyone who can open the calendar
 */
class SettingsService {
	public const POSITIONS = ['footer', 'body'];

	public function __construct(
		private IAppConfig $appConfig,
	) {
	}

	/**
	 * @return array{visibleAdmins: bool, visibleGroups: list<string>, visibleOwner: bool, visibleAll: bool, showDetails: bool, retentionDays: int, panelPosition: string, collapsed: bool}
	 */
	public function get(): array {
		$app = Application::APP_ID;
		$position = $this->appConfig->getValueString($app, 'panel_position', 'footer');
		return [
			'visibleAdmins' => $this->appConfig->getValueBool($app, 'visible_admins', true),
			'visibleGroups' => array_values(array_filter($this->appConfig->getValueArray($app, 'visible_groups', []), 'is_string')),
			'visibleOwner' => $this->appConfig->getValueBool($app, 'visible_owner', false),
			'visibleAll' => $this->appConfig->getValueBool($app, 'visible_all', false),
			'showDetails' => $this->appConfig->getValueBool($app, 'show_details', true),
			'retentionDays' => max(0, $this->appConfig->getValueInt($app, 'retention_days', 365)),
			'panelPosition' => in_array($position, self::POSITIONS, true) ? $position : 'footer',
			'collapsed' => $this->appConfig->getValueBool($app, 'collapsed', false),
		];
	}

	/**
	 * @param list<string> $visibleGroups
	 */
	public function save(
		bool $visibleAdmins,
		array $visibleGroups,
		bool $visibleOwner,
		bool $visibleAll,
		bool $showDetails,
		int $retentionDays,
		string $panelPosition,
		bool $collapsed,
	): void {
		$app = Application::APP_ID;
		$groups = array_values(array_unique(array_filter($visibleGroups, fn ($g) => is_string($g) && $g !== '')));

		$this->appConfig->setValueBool($app, 'visible_admins', $visibleAdmins);
		$this->appConfig->setValueArray($app, 'visible_groups', $groups);
		$this->appConfig->setValueBool($app, 'visible_owner', $visibleOwner);
		$this->appConfig->setValueBool($app, 'visible_all', $visibleAll);
		$this->appConfig->setValueBool($app, 'show_details', $showDetails);
		$this->appConfig->setValueInt($app, 'retention_days', max(0, min($retentionDays, 36500)));
		$this->appConfig->setValueString($app, 'panel_position', in_array($panelPosition, self::POSITIONS, true) ? $panelPosition : 'footer');
		$this->appConfig->setValueBool($app, 'collapsed', $collapsed);
	}

	public function getInstalledAt(): int {
		return $this->appConfig->getValueInt(Application::APP_ID, 'installed_at', 0);
	}

	public function setInstalledAt(int $timestamp): void {
		$this->appConfig->setValueInt(Application::APP_ID, 'installed_at', $timestamp);
	}
}
