<?php

declare(strict_types=1);

namespace OCA\CalendarHistory\Command;

use OCA\CalendarHistory\Service\ActivityImporter;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * occ calendar_history:import-activity
 * Same as the button "Import from the Activity app" in the admin settings.
 */
class ImportActivity extends Command {
	private const BATCH = 2000;

	public function __construct(
		private ActivityImporter $importer,
	) {
		parent::__construct();
	}

	protected function configure(): void {
		$this->setName('calendar_history:import-activity')
			->setDescription('Import who created or changed calendar events from the Activity app (before this app was installed)')
			->addOption('dry-run', null, InputOption::VALUE_NONE, 'Only count, do not write anything');
	}

	protected function execute(InputInterface $input, OutputInterface $output): int {
		if (!$this->importer->isAvailable()) {
			$output->writeln('<error>The Activity app is not installed (table "activity" not found).</error>');
			return self::FAILURE;
		}
		$dryRun = (bool)$input->getOption('dry-run');

		$imported = 0;
		$skipped = 0;
		$lastId = 0;
		do {
			$result = $this->importer->importBatch($lastId, self::BATCH, $dryRun);
			$imported += $result['imported'];
			$skipped += $result['skipped'];
			$lastId = $result['lastId'];
		} while (!$result['done']);

		$output->writeln(sprintf(
			'<info>%d entries %s, %d skipped (event no longer exists, already imported or unknown type).</info>',
			$imported,
			$dryRun ? 'would be imported' : 'imported',
			$skipped,
		));
		return self::SUCCESS;
	}
}
