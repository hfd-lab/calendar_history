<?php

declare(strict_types=1);

namespace OCA\CalendarHistory\Listener;

use OCA\CalendarHistory\Service\HistoryRecorder;
use OCP\Calendar\Events\CalendarObjectCreatedEvent;
use OCP\Calendar\Events\CalendarObjectDeletedEvent;
use OCP\Calendar\Events\CalendarObjectMovedEvent;
use OCP\Calendar\Events\CalendarObjectMovedToTrashEvent;
use OCP\Calendar\Events\CalendarObjectRestoredEvent;
use OCP\Calendar\Events\CalendarObjectUpdatedEvent;
use OCP\EventDispatcher\Event;
use OCP\EventDispatcher\IEventListener;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * @template-implements IEventListener<Event>
 */
class CalendarObjectListener implements IEventListener {
	public function __construct(
		private HistoryRecorder $recorder,
		private LoggerInterface $logger,
	) {
	}

	public function handle(Event $event): void {
		// These events are dispatched inside the transaction that saves the event.
		// Never let the history break saving a calendar event.
		try {
			match (true) {
				$event instanceof CalendarObjectCreatedEvent => $this->recorder->created($event->getCalendarData(), $event->getObjectData()),
				$event instanceof CalendarObjectUpdatedEvent => $this->recorder->updated($event->getCalendarData(), $event->getObjectData()),
				$event instanceof CalendarObjectMovedToTrashEvent => $this->recorder->movedToTrash($event->getCalendarData(), $event->getObjectData()),
				$event instanceof CalendarObjectRestoredEvent => $this->recorder->restored($event->getCalendarData(), $event->getObjectData()),
				$event instanceof CalendarObjectDeletedEvent => $this->recorder->deleted($event->getCalendarData(), $event->getObjectData()),
				$event instanceof CalendarObjectMovedEvent => $this->recorder->moved($event->getSourceCalendarData(), $event->getTargetCalendarData(), $event->getObjectData()),
				default => null,
			};
		} catch (Throwable $e) {
			$this->logger->error('Could not record calendar history: ' . $e->getMessage(), ['exception' => $e, 'app' => 'calendar_history']);
		}
	}
}
