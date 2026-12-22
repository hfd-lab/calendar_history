<?php

declare(strict_types=1);

namespace OCA\CalendarHistory\Migration;

use OCA\CalendarHistory\BackgroundJob\BaselineJob;
use OCA\CalendarHistory\Service\SettingsService;
use OCP\AppFramework\Utility\ITimeFactory;
use OCP\BackgroundJob\IJobList;
use OCP\Migration\IOutput;
use OCP\Migration\IRepairStep;

class InstallStep implements IRepairStep {
	public function __construct(
		private SettingsService $settings,
		private IJobList $jobList,
		private ITimeFactory $time,
	) {
	}

	public function getName(): string {
		return 'Calendar History: remember the installation time and queue the baseline snapshot';
	}

	public function run(IOutput $output): void {
		if ($this->settings->getInstalledAt() === 0) {
			$this->settings->setInstalledAt($this->time->getTime());
		}
		$this->jobList->add(BaselineJob::class, ['lastId' => 0]);
	}
}
