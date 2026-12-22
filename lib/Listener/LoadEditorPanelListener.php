<?php

declare(strict_types=1);

namespace OCA\CalendarHistory\Listener;

use OCA\CalendarHistory\AppInfo\Application;
use OCA\CalendarHistory\Service\AccessService;
use OCA\CalendarHistory\Service\SettingsService;
use OCP\AppFramework\Http\Events\BeforeTemplateRenderedEvent;
use OCP\AppFramework\Services\IInitialState;
use OCP\EventDispatcher\Event;
use OCP\EventDispatcher\IEventListener;
use OCP\IUserSession;
use OCP\Util;

/**
 * Loads the history panel into the pages of the Calendar app, but only for
 * people who may see a history at all.
 *
 * @template-implements IEventListener<Event>
 */
class LoadEditorPanelListener implements IEventListener {
	public function __construct(
		private IUserSession $userSession,
		private AccessService $access,
		private SettingsService $settings,
		private IInitialState $initialState,
	) {
	}

	public function handle(Event $event): void {
		if (!$event instanceof BeforeTemplateRenderedEvent || !$event->isLoggedIn()) {
			return;
		}
		if ($event->getResponse()->getApp() !== 'calendar') {
			return;
		}
		$user = $this->userSession->getUser();
		if ($user === null || !$this->access->mayUseHistory($user)) {
			return;
		}

		$settings = $this->settings->get();
		$this->initialState->provideInitialState('config', [
			'position' => $settings['panelPosition'],
			'collapsed' => $settings['collapsed'],
		]);
		Util::addScript(Application::APP_ID, 'editor-panel');
		Util::addStyle(Application::APP_ID, 'editor-panel');
	}
}
