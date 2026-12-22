<?php

declare(strict_types=1);

namespace OCA\CalendarHistory\BackgroundJob;

use OCA\CalendarHistory\Service\HistoryStore;
use OCA\CalendarHistory\Service\SettingsService;
use OCP\AppFramework\Utility\ITimeFactory;
use OCP\BackgroundJob\TimedJob;

/**
 * Daily: removes history entries older than the retention period and
 * snapshots of calendar objects that no longer exist.
 */
class CleanupJob extends TimedJob {
	public function __construct(
		ITimeFactory $time,
		private HistoryStore $store,
		private SettingsService $settings,
	) {
		parent::__construct($time);
		$this->setInterval(24 * 60 * 60);
		$this->setTimeSensitivity(self::TIME_INSENSITIVE);
	}

	protected function run($argument): void {
		$days = $this->settings->get()['retentionDays'];
		if ($days > 0) {
			$this->store->deleteEntriesBefore($this->time->getTime() - $days * 24 * 60 * 60);
		}
		do {
			$deleted = $this->store->deleteOrphanedSnapshots(1000);
		} while ($deleted === 1000);
	}
}
