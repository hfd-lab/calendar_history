<?php

declare(strict_types=1);

namespace OCA\CalendarHistory\Controller;

use OCA\CalendarHistory\AppInfo\Application;
use OCA\CalendarHistory\Service\SettingsService;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http\JSONResponse;
use OCP\IGroupManager;
use OCP\IRequest;

/**
 * Admin only (no NoAdminRequired attribute).
 */
class SettingsController extends Controller {
	public function __construct(
		IRequest $request,
		private SettingsService $settings,
		private IGroupManager $groupManager,
	) {
		parent::__construct(Application::APP_ID, $request);
	}

	/**
	 * @param list<string> $visibleGroups
	 */
	public function save(
		bool $visibleAdmins = true,
		array $visibleGroups = [],
		bool $visibleOwner = false,
		bool $visibleAll = false,
		bool $showDetails = true,
		int $retentionDays = 365,
		string $panelPosition = 'footer',
		bool $collapsed = false,
	): JSONResponse {
		// Only keep groups that exist
		$groups = array_values(array_filter($visibleGroups, fn ($gid) => is_string($gid) && $this->groupManager->groupExists($gid)));
		$this->settings->save($visibleAdmins, $groups, $visibleOwner, $visibleAll, $showDetails, $retentionDays, $panelPosition, $collapsed);
		return new JSONResponse($this->settings->get());
	}

	public function searchGroups(string $search = ''): JSONResponse {
		$groups = [];
		foreach ($this->groupManager->search($search, 20) as $group) {
			$groups[] = ['id' => $group->getGID(), 'displayName' => $group->getDisplayName()];
		}
		return new JSONResponse($groups);
	}
}
