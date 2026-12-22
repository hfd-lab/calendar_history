<?php

declare(strict_types=1);

namespace OCA\CalendarHistory\Service;

use OCA\DAV\CalDAV\CalendarImpl;
use OCP\Calendar\IManager as ICalendarManager;
use OCP\IDBConnection;
use OCP\IGroupManager;
use OCP\IUser;

class AccessService {
	public function __construct(
		private SettingsService $settings,
		private IGroupManager $groupManager,
		private ICalendarManager $calendarManager,
		private IDBConnection $db,
	) {
	}

	/**
	 * Whether the user could see the history of at least some calendar.
	 * Used to decide whether the editor panel is loaded at all.
	 */
	public function mayUseHistory(IUser $user): bool {
		$s = $this->settings->get();
		return $s['visibleAll']
			|| $s['visibleOwner']
			|| ($s['visibleAdmins'] && $this->groupManager->isAdmin($user->getUID()))
			|| $this->isInAnyGroup($user, $s['visibleGroups']);
	}

	/**
	 * Whether the user may see the history of a calendar owned by $ownerUid.
	 * The caller must make sure the user has access to the calendar.
	 */
	public function mayViewCalendar(IUser $user, ?string $ownerUid): bool {
		$s = $this->settings->get();
		return $s['visibleAll']
			|| ($s['visibleOwner'] && $ownerUid !== null && $ownerUid === $user->getUID())
			|| ($s['visibleAdmins'] && $this->groupManager->isAdmin($user->getUID()))
			|| $this->isInAnyGroup($user, $s['visibleGroups']);
	}

	/**
	 * Resolves a calendar as the user sees it (for shared calendars the URI ends with
	 * "_shared_by_<owner>"). Returns null if the user has no access to it.
	 */
	public function resolveCalendarId(IUser $user, string $calendarUri): ?int {
		$principal = 'principals/users/' . $user->getUID();
		foreach ($this->calendarManager->getCalendarsForPrincipal($principal, [$calendarUri]) as $calendar) {
			// Only local CalDAV calendars; federated calendars use other ids
			if ($calendar instanceof CalendarImpl && $calendar->getUri() === $calendarUri && ctype_digit($calendar->getKey())) {
				return (int)$calendar->getKey();
			}
		}
		return null;
	}

	public function getCalendarOwner(int $calendarId): ?string {
		$qb = $this->db->getQueryBuilder();
		$qb->select('principaluri')
			->from('calendars')
			->where($qb->expr()->eq('id', $qb->createNamedParameter($calendarId)));
		$result = $qb->executeQuery();
		$principal = $result->fetchOne();
		$result->closeCursor();
		if (!is_string($principal) || !str_starts_with($principal, 'principals/users/')) {
			return null;
		}
		return substr($principal, strlen('principals/users/'));
	}

	/**
	 * @param list<string> $groups
	 */
	private function isInAnyGroup(IUser $user, array $groups): bool {
		if ($groups === []) {
			return false;
		}
		return array_intersect($groups, $this->groupManager->getUserGroupIds($user)) !== [];
	}
}
