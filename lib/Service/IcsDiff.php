<?php

declare(strict_types=1);

namespace OCA\CalendarHistory\Service;

use DateTimeInterface;
use DateTimeZone;
use Sabre\VObject\Component;
use Sabre\VObject\Component\VCalendar;
use Sabre\VObject\Property;
use Sabre\VObject\Property\ICalendar\DateTime as VDateTime;
use Sabre\VObject\Reader;
use Throwable;

/**
 * Compares two versions of a calendar object and returns the changed fields.
 *
 * Change formats (stored as JSON):
 *  - ['f' => field, 'o' => old, 'n' => new]                 single value fields
 *  - ['f' => field, 'add' => [...], 'del' => [...]]         list fields
 *  - ['f' => 'partstat', 'who' => name, 'o' => .., 'n' => ..] attendee answer
 *  - ['f' => 'exception', 'op' => 'added'|'removed']        single occurrence of a series
 * Every change of a single occurrence carries 'occ' => recurrence id.
 */
class IcsDiff {
	private const TEXT_FIELDS = [
		'SUMMARY' => 'summary',
		'LOCATION' => 'location',
		'DESCRIPTION' => 'description',
		'STATUS' => 'status',
		'CLASS' => 'class',
		'TRANSP' => 'transp',
		'COLOR' => 'color',
		'URL' => 'url',
		'PRIORITY' => 'priority',
		'PERCENT-COMPLETE' => 'percent',
		'DURATION' => 'duration',
	];

	private const DATE_FIELDS = [
		'DTSTART' => 'start',
		'DTEND' => 'end',
		'DUE' => 'due',
	];

	private const DEFAULTS = [
		'class' => 'PUBLIC',
		'transp' => 'OPAQUE',
	];

	/** Fields compared against the series when a single occurrence is changed for the first time */
	private const OCCURRENCE_FIELDS = ['summary', 'location', 'description', 'status', 'class', 'transp', 'color', 'url', 'attendees'];

	private const MAX_TEXT = 1000;

	public function parse(?string $ics): ?VCalendar {
		if ($ics === null || $ics === '') {
			return null;
		}
		try {
			$doc = Reader::read($ics, Reader::OPTION_FORGIVING);
			return $doc instanceof VCalendar ? $doc : null;
		} catch (Throwable) {
			return null;
		}
	}

	/**
	 * Title and UID of the main component, for display.
	 *
	 * @return array{summary: ?string, uid: ?string}
	 */
	public function describe(?string $ics): array {
		$doc = $this->parse($ics);
		if ($doc === null) {
			return ['summary' => null, 'uid' => null];
		}
		$components = $this->components($doc);
		$main = $components[''] ?? reset($components) ?: null;
		if ($main === null) {
			return ['summary' => null, 'uid' => null];
		}
		return [
			'summary' => isset($main->SUMMARY) ? $this->cut((string)$main->SUMMARY, 255) : null,
			'uid' => isset($main->UID) ? (string)$main->UID : null,
		];
	}

	/**
	 * @return list<array<string, mixed>>|null null if one of the versions can not be read
	 */
	public function diff(string $oldIcs, string $newIcs): ?array {
		$old = $this->parse($oldIcs);
		$new = $this->parse($newIcs);
		if ($old === null || $new === null) {
			return null;
		}

		$oldComponents = array_map(fn (Component $c) => $this->normalize($c), $this->components($old));
		$newComponents = array_map(fn (Component $c) => $this->normalize($c), $this->components($new));

		$changes = [];
		foreach ($newComponents as $key => $values) {
			$occ = $key === '' ? null : $key;
			if (isset($oldComponents[$key])) {
				array_push($changes, ...$this->compare($oldComponents[$key], $values, $occ));
				continue;
			}
			if ($occ === null) {
				continue;
			}
			// A single occurrence of a series got its own data: compare it with the series
			$changes[] = ['f' => 'exception', 'op' => 'added', 'occ' => $occ];
			$base = array_intersect_key($oldComponents[''] ?? [], array_flip(self::OCCURRENCE_FIELDS));
			$base['start'] = $occ;
			$compareTo = array_intersect_key($values, array_flip([...self::OCCURRENCE_FIELDS, 'start']));
			array_push($changes, ...$this->compare($base, $compareTo, $occ));
		}
		foreach ($oldComponents as $key => $values) {
			if ($key !== '' && !isset($newComponents[$key])) {
				$changes[] = ['f' => 'exception', 'op' => 'removed', 'occ' => $key];
			}
		}

		return $this->withoutRepeatedOccurrenceChanges($changes);
	}

	/**
	 * A change to the whole series is usually copied into every changed occurrence.
	 * Show it once, for the series.
	 *
	 * @param list<array<string, mixed>> $changes
	 * @return list<array<string, mixed>>
	 */
	private function withoutRepeatedOccurrenceChanges(array $changes): array {
		$seriesChanges = [];
		foreach ($changes as $change) {
			if (!isset($change['occ'])) {
				$seriesChanges[] = json_encode($change);
			}
		}
		return array_values(array_filter($changes, function (array $change) use ($seriesChanges): bool {
			if (!isset($change['occ']) || $change['f'] === 'exception') {
				return true;
			}
			$withoutOcc = $change;
			unset($withoutOcc['occ']);
			return !in_array(json_encode($withoutOcc), $seriesChanges, true);
		}));
	}

	/**
	 * @return array<string, Component> keyed by recurrence id, '' for the main component
	 */
	private function components(VCalendar $doc): array {
		$result = [];
		foreach ($doc->getComponents() as $component) {
			if ($component->name !== 'VEVENT' && $component->name !== 'VTODO') {
				continue;
			}
			$key = isset($component->{'RECURRENCE-ID'}) ? $this->dateValue($component->{'RECURRENCE-ID'}) : '';
			$result[$key ?? ''] = $component;
		}
		return $result;
	}

	/**
	 * @return array<string, mixed>
	 */
	private function normalize(Component $c): array {
		$v = [];
		foreach (self::TEXT_FIELDS as $prop => $field) {
			if (isset($c->{$prop})) {
				$value = trim((string)$c->{$prop});
				if ($value !== '') {
					$v[$field] = $this->cut($value, self::MAX_TEXT);
				}
			}
		}
		foreach (self::DEFAULTS as $field => $default) {
			$v[$field] = isset($v[$field]) ? strtoupper($v[$field]) : $default;
		}
		if (isset($v['status'])) {
			$v['status'] = strtoupper($v['status']);
		}

		$allDay = false;
		foreach (self::DATE_FIELDS as $prop => $field) {
			if (isset($c->{$prop})) {
				$property = $c->{$prop};
				if ($property instanceof VDateTime && !$property->hasTime()) {
					$allDay = true;
					if ($prop === 'DTEND') {
						// DTEND of all-day events is exclusive, show the last day instead
						$v[$field] = $property->getDateTime()->modify('-1 day')->format('Y-m-d');
						continue;
					}
				}
				$v[$field] = $this->dateValue($property);
			}
		}
		$v['allday'] = $allDay ? '1' : '0';

		if (isset($c->RRULE)) {
			$v['rrule'] = $this->normalizeRrule($c->RRULE);
		}

		$v['exdate'] = $this->collect($c, 'EXDATE', fn (Property $p) => $this->dateValues($p));
		$v['categories'] = $this->collect($c, 'CATEGORIES', fn (Property $p) => array_map('trim', $p->getParts()));
		$v['attach'] = $this->collect($c, 'ATTACH', function (Property $p) {
			if (isset($p['FILENAME'])) {
				return [(string)$p['FILENAME']];
			}
			$value = (string)$p->getValue();
			return [strlen($value) > 200 ? 'Datei' : rawurldecode(basename(parse_url($value, PHP_URL_PATH) ?: $value))];
		});

		$alarms = [];
		foreach ($c->select('VALARM') as $alarm) {
			if (isset($alarm->TRIGGER)) {
				$trigger = $alarm->TRIGGER;
				$alarms[] = $trigger instanceof VDateTime ? ('@' . $this->dateValue($trigger)) : strtoupper((string)$trigger->getValue());
			}
		}
		sort($alarms);
		$v['alarms'] = $alarms;

		if (isset($c->ORGANIZER)) {
			$v['organizer'] = $this->personName($c->ORGANIZER);
		}

		$attendees = [];
		foreach ($c->select('ATTENDEE') as $attendee) {
			$email = $this->email($attendee);
			$attendees[$email] = [
				'name' => $this->personName($attendee),
				'partstat' => isset($attendee['PARTSTAT']) ? strtoupper((string)$attendee['PARTSTAT']) : 'NEEDS-ACTION',
			];
		}
		ksort($attendees);
		$v['attendees'] = $attendees;

		return $v;
	}

	/**
	 * @param array<string, mixed> $old
	 * @param array<string, mixed> $new
	 * @return list<array<string, mixed>>
	 */
	private function compare(array $old, array $new, ?string $occ): array {
		$changes = [];
		$fields = array_unique([...array_keys($old), ...array_keys($new)]);
		foreach ($fields as $field) {
			if ($field === 'allday') {
				continue;
			}
			$o = $old[$field] ?? null;
			$n = $new[$field] ?? null;

			if ($field === 'attendees') {
				array_push($changes, ...$this->compareAttendees($o ?? [], $n ?? [], $occ));
				continue;
			}

			if (is_array($o) || is_array($n)) {
				$o = $o ?? [];
				$n = $n ?? [];
				$added = array_values(array_diff($n, $o));
				$removed = array_values(array_diff($o, $n));
				if ($added !== [] || $removed !== []) {
					$changes[] = $this->withOcc(['f' => $field, 'add' => $added, 'del' => $removed], $occ);
				}
				continue;
			}

			if ($o !== $n) {
				$changes[] = $this->withOcc(['f' => $field, 'o' => $o, 'n' => $n], $occ);
			}
		}

		// Switching between all-day and timed is visible through start/end, but say it explicitly
		if (isset($old['allday'], $new['allday']) && $old['allday'] !== $new['allday']) {
			$changes[] = $this->withOcc(['f' => 'allday', 'o' => $old['allday'] === '1', 'n' => $new['allday'] === '1'], $occ);
		}

		return $changes;
	}

	/**
	 * @return list<array<string, mixed>>
	 */
	private function compareAttendees(array $old, array $new, ?string $occ): array {
		$changes = [];
		$added = array_diff_key($new, $old);
		$removed = array_diff_key($old, $new);
		if ($added !== [] || $removed !== []) {
			$changes[] = $this->withOcc([
				'f' => 'attendees',
				'add' => array_values(array_column($added, 'name')),
				'del' => array_values(array_column($removed, 'name')),
			], $occ);
		}
		foreach (array_intersect_key($new, $old) as $email => $attendee) {
			if ($attendee['partstat'] !== $old[$email]['partstat']) {
				$changes[] = $this->withOcc([
					'f' => 'partstat',
					'who' => $attendee['name'],
					'o' => $old[$email]['partstat'],
					'n' => $attendee['partstat'],
				], $occ);
			}
		}
		return $changes;
	}

	private function withOcc(array $change, ?string $occ): array {
		if ($occ !== null) {
			$change['occ'] = $occ;
		}
		return $change;
	}

	/**
	 * @param callable(Property): list<string> $extract
	 * @return list<string>
	 */
	private function collect(Component $c, string $name, callable $extract): array {
		$values = [];
		foreach ($c->select($name) as $property) {
			foreach ($extract($property) as $value) {
				if ($value !== '' && $value !== null) {
					$values[] = $this->cut((string)$value, 255);
				}
			}
		}
		$values = array_values(array_unique($values));
		sort($values);
		return $values;
	}

	/**
	 * Date-only values as Y-m-d, floating times without zone, all other times in UTC.
	 */
	private function dateValue(Property $property): ?string {
		if (!$property instanceof VDateTime) {
			return trim((string)$property->getValue()) ?: null;
		}
		try {
			return $this->formatDate($property->getDateTime(), $property->hasTime(), $property->isFloating());
		} catch (Throwable) {
			return trim((string)$property->getValue()) ?: null;
		}
	}

	/**
	 * @return list<string>
	 */
	private function dateValues(Property $property): array {
		if (!$property instanceof VDateTime) {
			return [trim((string)$property->getValue())];
		}
		try {
			$values = [];
			foreach ($property->getDateTimes() as $dateTime) {
				$values[] = $this->formatDate($dateTime, $property->hasTime(), $property->isFloating());
			}
			return $values;
		} catch (Throwable) {
			return [trim((string)$property->getValue())];
		}
	}

	private function formatDate(DateTimeInterface $dateTime, bool $hasTime, bool $floating): string {
		if (!$hasTime) {
			return $dateTime->format('Y-m-d');
		}
		if ($floating) {
			return $dateTime->format('Y-m-d\TH:i:s');
		}
		$utc = \DateTimeImmutable::createFromInterface($dateTime)->setTimezone(new DateTimeZone('UTC'));
		return $utc->format('Y-m-d\TH:i:s\Z');
	}

	private function normalizeRrule(Property $rrule): string {
		try {
			$parts = $rrule->getParts();
		} catch (Throwable) {
			return strtoupper((string)$rrule->getValue());
		}
		ksort($parts);
		$result = [];
		foreach ($parts as $key => $value) {
			$value = is_array($value) ? implode(',', $value) : (string)$value;
			$result[] = strtoupper((string)$key) . '=' . strtoupper($value);
		}
		return implode(';', $result);
	}

	private function email(Property $person): string {
		$value = strtolower(trim((string)$person->getValue()));
		return str_starts_with($value, 'mailto:') ? substr($value, 7) : $value;
	}

	private function personName(Property $person): string {
		if (isset($person['CN']) && trim((string)$person['CN']) !== '') {
			return $this->cut(trim((string)$person['CN']), 255);
		}
		return $this->cut($this->email($person), 255);
	}

	private function cut(string $value, int $length): string {
		return mb_strlen($value) > $length ? mb_substr($value, 0, $length - 1) . '…' : $value;
	}
}
