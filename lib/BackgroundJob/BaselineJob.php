<?php

declare(strict_types=1);

namespace OCA\CalendarHistory\BackgroundJob;

use OCA\CalendarHistory\Service\HistoryStore;
use OCP\AppFramework\Utility\ITimeFactory;
use OCP\BackgroundJob\IJobList;
use OCP\BackgroundJob\QueuedJob;

/**
 * Runs once after installation: stores the current state of all existing
 * calendar objects, so the first change after installing already shows details.
 * Works in batches and queues itself again until everything is done.
 */
class BaselineJob extends QueuedJob {
	public const BATCH = 500;

	public function __construct(
		ITimeFactory $time,
		private HistoryStore $store,
		private IJobList $jobList,
	) {
		parent::__construct($time);
	}

	protected function run($argument): void {
		$afterId = is_array($argument) ? (int)($argument['lastId'] ?? 0) : 0;
		$result = $this->store->baselineBatch($afterId, self::BATCH, $this->time->getTime());
		if ($result['processed'] === self::BATCH) {
			$this->jobList->add(self::class, ['lastId' => $result['lastId']]);
		}
	}
}
