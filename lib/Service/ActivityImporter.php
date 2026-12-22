<?php

declare(strict_types=1);

namespace OCA\CalendarHistory\Service;

use OCP\AppFramework\Utility\ITimeFactory;
use OCP\DB\QueryBuilder\IQueryBuilder;
use OCP\IDBConnection;

/**
 * Copies "who and when" of calendar changes from the Activity app into the history,
 * for the time before this app was installed. The Activity app does not store what
 * was changed, so these entries have no details.
 *
 * Works in batches (by activity id), so it can run from the admin page without timeouts.
 */
class ActivityImporter {
	/** Activity subjects, longest prefix first ("object_move" is a prefix of "object_move_to_trash") */
	private const OPERATIONS = [
		'object_move_to_trash' => 'trashed',
		'object_restore' => 'restored',
		'object_delete' => 'deleted',
		'object_move' => 'moved',
		'object_add' => 'created',
		'object_update' => 'updated',
	];

	/** @var array<string, true> rows already handled in this process (the Activity app stores one row per person) */
	private array $seen = [];
	/** @var array<string, ?int> */
	private array $objectIds = [];

	public function __construct(
		private IDBConnection $db,
		private HistoryStore $store,
		private SettingsService $settings,
		private ITimeFactory $time,
	) {
	}

	public function isAvailable(): bool {
		return $this->db->tableExists('activity');
	}

	/**
	 * @return array{imported: int, skipped: int, lastId: int, done: bool}
	 */
	public function importBatch(int $afterActivityId, int $limit, bool $dryRun = false): array {
		$before = $this->settings->getInstalledAt() ?: $this->time->getTime();

		$qb = $this->db->getQueryBuilder();
		$qb->select('activity_id', 'timestamp', 'user', 'subject', 'subjectparams', 'object_id')
			->from('activity')
			->where($qb->expr()->gt('activity_id', $qb->createNamedParameter($afterActivityId, IQueryBuilder::PARAM_INT)))
			->andWhere($qb->expr()->eq('app', $qb->createNamedParameter('dav')))
			->andWhere($qb->expr()->in('type', $qb->createNamedParameter(['calendar_event', 'calendar_todo'], IQueryBuilder::PARAM_STR_ARRAY)))
			->andWhere($qb->expr()->eq('object_type', $qb->createNamedParameter('calendar')))
			->andWhere($qb->expr()->lt('timestamp', $qb->createNamedParameter($before, IQueryBuilder::PARAM_INT)))
			->orderBy('activity_id', 'ASC')
			->setMaxResults($limit);
		$result = $qb->executeQuery();

		$imported = 0;
		$skipped = 0;
		$rows = 0;
		$lastId = $afterActivityId;
		while ($row = $result->fetchAssociative()) {
			$rows++;
			$lastId = (int)$row['activity_id'];

			$op = $this->operation((string)$row['subject']);
			$params = json_decode((string)$row['subjectparams'], true);
			if ($op === null || !is_array($params) || !isset($params['object']['id'])
				|| in_array($params['calendar']['uri'] ?? '', HistoryStore::SKIPPED_CALENDAR_URIS, true)) {
				$skipped++;
				continue;
			}
			$calendarId = (int)($params['calendar']['id'] ?? $row['object_id']);
			$uid = (string)$params['object']['id'];
			$actor = isset($params['actor']) && $params['actor'] !== '' ? (string)$params['actor'] : ((string)$row['user'] ?: null);
			$timestamp = (int)$row['timestamp'];

			$key = implode('|', [$timestamp, $actor, $calendarId, $uid, $op]);
			if (isset($this->seen[$key])) {
				continue;
			}
			$this->seen[$key] = true;

			$cacheKey = $calendarId . '|' . $uid;
			if (!array_key_exists($cacheKey, $this->objectIds)) {
				$this->objectIds[$cacheKey] = $this->store->findObjectIdByUid($calendarId, $uid);
			}
			$objectId = $this->objectIds[$cacheKey];
			if ($objectId === null || $this->store->entryExists($objectId, $timestamp, $op, $actor)) {
				// Event no longer exists (its history could not be shown anyway) or already imported
				$skipped++;
				continue;
			}

			$classified = (bool)($params['object']['classified'] ?? false);
			if (!$dryRun) {
				$this->store->insertEntry([
					'object_id' => $objectId,
					'calendar_id' => $calendarId,
					'calendar_name' => isset($params['calendar']['name']) ? (string)$params['calendar']['name'] : null,
					'object_uri' => null,
					'uid' => $uid,
					'op' => $op,
					'actor' => $actor,
					'actor_name' => null,
					'summary' => $classified ? null : (isset($params['object']['name']) ? (string)$params['object']['name'] : null),
					'classification' => 0,
					'changes' => null,
					'origin' => 'activity',
					'created_at' => $timestamp,
				]);
			}
			$imported++;
		}
		$result->closeCursor();

		return ['imported' => $imported, 'skipped' => $skipped, 'lastId' => $lastId, 'done' => $rows < $limit];
	}

	private function operation(string $subject): ?string {
		foreach (self::OPERATIONS as $prefix => $op) {
			if (str_starts_with($subject, $prefix . '_')) {
				return $op;
			}
		}
		return null;
	}
}
