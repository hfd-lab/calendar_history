<?php

declare(strict_types=1);

namespace OCA\CalendarHistory\Controller;

use OCA\CalendarHistory\AppInfo\Application;
use OCA\CalendarHistory\Service\AccessService;
use OCA\CalendarHistory\Service\HistoryStore;
use OCA\CalendarHistory\Service\SettingsService;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\JSONResponse;
use OCP\IRequest;
use OCP\IUserManager;
use OCP\IUserSession;

class HistoryController extends Controller {
	private const CLASS_PUBLIC = 0;
	private const CLASS_PRIVATE = 1;

	public function __construct(
		IRequest $request,
		private IUserSession $userSession,
		private IUserManager $userManager,
		private AccessService $access,
		private SettingsService $settings,
		private HistoryStore $store,
	) {
		parent::__construct(Application::APP_ID, $request);
	}

	/**
	 * History of one calendar object, addressed as the Calendar app does:
	 * the calendar URI as the user sees it and the object URI (file name).
	 */
	#[NoAdminRequired]
	public function get(string $calendar = '', string $object = ''): JSONResponse {
		$user = $this->userSession->getUser();
		if ($user === null || $calendar === '' || $object === '') {
			return new JSONResponse(['error' => 'bad_request'], Http::STATUS_BAD_REQUEST);
		}

		// Resolving through the user's own calendars also checks that the user may open the calendar
		$calendarId = $this->access->resolveCalendarId($user, $calendar);
		if ($calendarId === null) {
			return new JSONResponse(['error' => 'not_found'], Http::STATUS_NOT_FOUND);
		}
		$owner = $this->access->getCalendarOwner($calendarId);
		if (!$this->access->mayViewCalendar($user, $owner)) {
			return new JSONResponse(['error' => 'forbidden'], Http::STATUS_FORBIDDEN);
		}

		$calendarObject = $this->store->findObject($calendarId, $object);
		if ($calendarObject === null) {
			return new JSONResponse(['error' => 'not_found'], Http::STATUS_NOT_FOUND);
		}

		$isOwner = $owner !== null && $owner === $user->getUID();
		$classification = $calendarObject['classification'];
		if ($classification === self::CLASS_PRIVATE && !$isOwner) {
			// Private events are hidden from everybody but the owner, so is their history
			return new JSONResponse(['error' => 'forbidden'], Http::STATUS_FORBIDDEN);
		}
		// Confidential events only show "busy" to others: show who and when, nothing about the content
		$restricted = $classification !== self::CLASS_PUBLIC && !$isOwner;
		$showDetails = $this->settings->get()['showDetails'] && !$restricted;

		$names = [];
		$entries = [];
		foreach ($this->store->findEntries($calendarObject['id']) as $row) {
			$actor = $row['actor'];
			if ($actor !== null && !array_key_exists($actor, $names)) {
				$names[$actor] = $this->userManager->getDisplayName($actor);
			}
			$changes = null;
			if ($showDetails && $row['changes'] !== null) {
				$changes = json_decode((string)$row['changes'], true);
				if (!is_array($changes)) {
					$changes = null;
				}
			}
			$entries[] = [
				'id' => (int)$row['id'],
				'op' => $row['op'],
				'time' => (int)$row['created_at'],
				'actor' => $actor,
				'actorName' => $actor === null ? null : ($names[$actor] ?? $row['actor_name'] ?? $actor),
				'calendar' => $row['calendar_name'],
				'summary' => $restricted ? null : $row['summary'],
				'changes' => $changes,
				'hasDetails' => $row['changes'] !== null,
				'origin' => $row['origin'],
			];
		}

		return new JSONResponse([
			'entries' => $entries,
			'detailsHidden' => !$showDetails,
			'restricted' => $restricted,
		]);
	}
}
