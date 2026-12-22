<?php

declare(strict_types=1);

namespace OCA\CalendarHistory\Service;

use OCP\AppFramework\Utility\ITimeFactory;
use OCP\IUserSession;

/**
 * Turns calendar object events into history entries.
 */
class HistoryRecorder {
	public function __construct(
		private HistoryStore $store,
		private IcsDiff $diff,
		private IUserSession $userSession,
		private ITimeFactory $time,
	) {
	}

	public function created(array $calendar, array $object): void {
		if (!$this->isTracked($calendar) || !isset($object['id'])) {
			return;
		}
		$ics = (string)($object['calendardata'] ?? '');
		$this->log($calendar, $object, 'created', null, $ics);
		$this->store->saveSnapshot((int)$object['id'], (int)$calendar['id'], $ics, $this->now());
	}

	public function updated(array $calendar, array $object): void {
		if (!$this->isTracked($calendar) || !isset($object['id'])) {
			return;
		}
		$objectId = (int)$object['id'];
		$ics = (string)($object['calendardata'] ?? '');
		$previous = $this->store->getSnapshot($objectId);

		if ($previous === null) {
			// Changed for the first time since the app was installed: who and when is known, the details are not
			$this->log($calendar, $object, 'updated', null, $ics);
		} elseif ($previous !== $ics) {
			$changes = $this->diff->diff($previous, $ics);
			// null: unreadable data, record without details; []: only technical changes (e.g. acknowledged reminder)
			if ($changes === null || $changes !== []) {
				$this->log($calendar, $object, 'updated', $changes, $ics);
			}
		}
		$this->store->saveSnapshot($objectId, (int)$calendar['id'], $ics, $this->now());
	}

	public function movedToTrash(array $calendar, array $object): void {
		if (!$this->isTracked($calendar) || !isset($object['id'])) {
			return;
		}
		$this->log($calendar, $object, 'trashed', null, (string)($object['calendardata'] ?? ''));
	}

	public function restored(array $calendar, array $object): void {
		if (!$this->isTracked($calendar)) {
			return;
		}
		// The restore event carries no object id, look it up by its (restored) URI
		$found = $this->store->findObject((int)$calendar['id'], (string)($object['uri'] ?? ''));
		if ($found === null) {
			return;
		}
		$object['id'] = $found['id'];
		$object['classification'] = $found['classification'];
		$this->log($calendar, $object, 'restored', null, (string)($object['calendardata'] ?? ''));
	}

	public function deleted(array $calendar, array $object): void {
		if (!isset($object['id'])) {
			return;
		}
		if ($this->isTracked($calendar)) {
			$this->log($calendar, $object, 'deleted', null, (string)($object['calendardata'] ?? ''));
		}
		$this->store->deleteSnapshot((int)$object['id']);
	}

	public function moved(array $sourceCalendar, array $targetCalendar, array $object): void {
		if (!isset($object['id']) || (!$this->isTracked($sourceCalendar) && !$this->isTracked($targetCalendar))) {
			return;
		}
		$change = [
			'f' => 'calendar',
			'o' => $this->calendarName($sourceCalendar),
			'n' => $this->calendarName($targetCalendar),
		];
		$ics = (string)($object['calendardata'] ?? '');
		$this->log($targetCalendar, $object, 'moved', [$change], $ics);
		$this->store->saveSnapshot((int)$object['id'], (int)$targetCalendar['id'], $ics, $this->now());
	}

	private function log(array $calendar, array $object, string $op, ?array $changes, string $ics): void {
		$user = $this->userSession->getUser();
		$described = $this->diff->describe($ics);
		$uri = (string)($object['uri'] ?? '');
		$this->store->insertEntry([
			'object_id' => (int)$object['id'],
			'calendar_id' => (int)$calendar['id'],
			'calendar_name' => $this->calendarName($calendar),
			// Objects in the trash bin carry a "-deleted" suffix
			'object_uri' => $uri === '' ? null : str_replace('-deleted.ics', '.ics', $uri),
			'uid' => $described['uid'] ?? (isset($object['uid']) ? (string)$object['uid'] : null),
			'op' => $op,
			'actor' => $user?->getUID(),
			'actor_name' => $user?->getDisplayName(),
			'summary' => $described['summary'],
			'classification' => (int)($object['classification'] ?? 0),
			'changes' => $changes,
			'created_at' => $this->now(),
		]);
	}

	private function isTracked(array $calendar): bool {
		return isset($calendar['id']) && !in_array($calendar['uri'] ?? '', HistoryStore::SKIPPED_CALENDAR_URIS, true);
	}

	private function calendarName(array $calendar): ?string {
		$name = $calendar['{DAV:}displayname'] ?? null;
		return is_string($name) && $name !== '' ? $name : ($calendar['uri'] ?? null);
	}

	private function now(): int {
		return $this->time->getTime();
	}
}
