<?php

declare(strict_types=1);

namespace OCA\CalendarHistory\AppInfo;

use OCA\CalendarHistory\Listener\CalendarObjectListener;
use OCA\CalendarHistory\Listener\LoadEditorPanelListener;
use OCP\AppFramework\App;
use OCP\AppFramework\Bootstrap\IBootContext;
use OCP\AppFramework\Bootstrap\IBootstrap;
use OCP\AppFramework\Bootstrap\IRegistrationContext;
use OCP\AppFramework\Http\Events\BeforeTemplateRenderedEvent;
use OCP\Calendar\Events\CalendarObjectCreatedEvent;
use OCP\Calendar\Events\CalendarObjectDeletedEvent;
use OCP\Calendar\Events\CalendarObjectMovedEvent;
use OCP\Calendar\Events\CalendarObjectMovedToTrashEvent;
use OCP\Calendar\Events\CalendarObjectRestoredEvent;
use OCP\Calendar\Events\CalendarObjectUpdatedEvent;

class Application extends App implements IBootstrap {
	public const APP_ID = 'calendar_history';

	public function __construct(array $urlParams = []) {
		parent::__construct(self::APP_ID, $urlParams);
	}

	public function register(IRegistrationContext $context): void {
		$context->registerEventListener(CalendarObjectCreatedEvent::class, CalendarObjectListener::class);
		$context->registerEventListener(CalendarObjectUpdatedEvent::class, CalendarObjectListener::class);
		$context->registerEventListener(CalendarObjectMovedEvent::class, CalendarObjectListener::class);
		$context->registerEventListener(CalendarObjectMovedToTrashEvent::class, CalendarObjectListener::class);
		$context->registerEventListener(CalendarObjectRestoredEvent::class, CalendarObjectListener::class);
		$context->registerEventListener(CalendarObjectDeletedEvent::class, CalendarObjectListener::class);

		$context->registerEventListener(BeforeTemplateRenderedEvent::class, LoadEditorPanelListener::class);
	}

	public function boot(IBootContext $context): void {
	}
}
