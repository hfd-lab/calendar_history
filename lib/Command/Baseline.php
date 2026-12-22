<?php

declare(strict_types=1);

namespace OCA\CalendarHistory\Command;

use OCA\CalendarHistory\BackgroundJob\BaselineJob;
use OCA\CalendarHistory\Service\HistoryStore;
use OCP\AppFramework\Utility\ITimeFactory;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * occ calendar_history:baseline
 * Stores the current state of all calendar objects that have no snapshot yet.
 * The same runs automatically as a background job after installation.
 */
class Baseline extends Command {
	public function __construct(
		private HistoryStore $store,
		private ITimeFactory $time,
	) {
		parent::__construct();
	}

	protected function configure(): void {
		$this->setName('calendar_history:baseline')
			->setDescription('Store the current state of all calendar events, so the first change already shows details');
	}

	protected function execute(InputInterface $input, OutputInterface $output): int {
		$total = 0;
		$lastId = 0;
		do {
			$result = $this->store->baselineBatch($lastId, BaselineJob::BATCH, $this->time->getTime());
			$total += $result['stored'];
			$lastId = $result['lastId'];
		} while ($result['processed'] === BaselineJob::BATCH);

		$output->writeln(sprintf('<info>%d calendar objects stored.</info>', $total));
		return self::SUCCESS;
	}
}
