<?php

declare(strict_types=1);

namespace OCA\CalendarHistory\Controller;

use OCA\CalendarHistory\AppInfo\Application;
use OCA\CalendarHistory\BackgroundJob\BaselineJob;
use OCA\CalendarHistory\Service\ActivityImporter;
use OCA\CalendarHistory\Service\HistoryStore;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\JSONResponse;
use OCP\AppFramework\Utility\ITimeFactory;
use OCP\IRequest;

/**
 * Admin only (no NoAdminRequired attribute): the tasks that would otherwise need occ.
 * Both run in small batches; the admin page calls them repeatedly until done.
 */
class MaintenanceController extends Controller {
	private const IMPORT_BATCH = 2000;

	public function __construct(
		IRequest $request,
		private HistoryStore $store,
		private ActivityImporter $importer,
		private ITimeFactory $time,
	) {
		parent::__construct(Application::APP_ID, $request);
	}

	public function status(): JSONResponse {
		return new JSONResponse([
			...$this->store->counts(),
			'activityAvailable' => $this->importer->isAvailable(),
		]);
	}

	/** Stores the current state of calendar events that have none yet */
	public function baseline(int $after = 0): JSONResponse {
		$result = $this->store->baselineBatch(max(0, $after), BaselineJob::BATCH, $this->time->getTime());
		return new JSONResponse([
			'stored' => $result['stored'],
			'lastId' => $result['lastId'],
			'done' => $result['processed'] < BaselineJob::BATCH,
		]);
	}

	/** Imports who and when from the Activity app, for the time before the installation */
	public function importActivity(int $after = 0): JSONResponse {
		if (!$this->importer->isAvailable()) {
			return new JSONResponse(['error' => 'activity_missing'], Http::STATUS_CONFLICT);
		}
		return new JSONResponse($this->importer->importBatch(max(0, $after), self::IMPORT_BATCH));
	}
}
