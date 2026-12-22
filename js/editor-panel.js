/**
 * Calendar History: history panel in the large event editor of the Calendar app.
 *
 * The Calendar app has no extension point for its editor, so this script watches
 * the page and adds its own panel to the right column of the editor when it opens.
 * If the Calendar app changes its layout, the panel simply does not appear; the
 * calendar itself is never touched.
 */
(function () {
	'use strict'

	const APP = 'calendar_history'
	const ROUTE = /\/edit\/(?:full|sidebar)\/([^/]+)\/([^/]+)\/?$/
	const VISIBLE_ENTRIES = 5
	const STORAGE_KEY = APP + '.collapsed'

	const MESSAGES = {
		de: {
			title: 'Verlauf',
			loading: 'Verlauf wird geladen …',
			empty: 'Noch keine Änderungen aufgezeichnet.',
			error: 'Der Verlauf konnte nicht geladen werden.',
			showAll: 'Alle {count} Einträge anzeigen',
			showLess: 'Weniger anzeigen',
			system: 'System',
			noDetails: 'Keine Details gespeichert',
			fromActivity: 'aus der Aktivitäten-App',
			restricted: 'Vertraulicher Termin: Inhalte der Änderungen werden nicht angezeigt.',
			'op.created': '{name} hat den Termin erstellt',
			'op.updated': '{name} hat den Termin geändert',
			'op.moved': '{name} hat den Termin in einen anderen Kalender verschoben',
			'op.trashed': '{name} hat den Termin gelöscht',
			'op.restored': '{name} hat den Termin wiederhergestellt',
			'op.deleted': '{name} hat den Termin endgültig gelöscht',
			'field.summary': 'Titel',
			'field.location': 'Ort',
			'field.description': 'Beschreibung',
			'field.status': 'Status',
			'field.class': 'Sichtbarkeit',
			'field.transp': 'Anzeigen als',
			'field.color': 'Farbe',
			'field.url': 'Link',
			'field.priority': 'Priorität',
			'field.percent': 'Fortschritt',
			'field.duration': 'Dauer',
			'field.start': 'Beginn',
			'field.end': 'Ende',
			'field.due': 'Fällig',
			'field.rrule': 'Wiederholung',
			'field.exdate': 'Einzeltermine der Serie',
			'field.categories': 'Kategorien',
			'field.attach': 'Anhänge',
			'field.alarms': 'Erinnerungen',
			'field.organizer': 'Organisator',
			'field.attendees': 'Teilnehmende',
			'field.allday': 'Ganztägig',
			'field.calendar': 'Kalender',
			occurrence: 'Termin am {date}',
			'exception.added': 'Einzeltermin am {date} abweichend von der Serie geändert',
			'exception.removed': 'Abweichende Änderung am Einzeltermin {date} entfernt',
			'exdate.add': 'entfernt: {list}',
			'exdate.del': 'wieder aufgenommen: {list}',
			partstat: 'Antwort von {who}: {old} → {new}',
			empty_value: '(leer)',
			yes: 'ja',
			no: 'nein',
			'class.PUBLIC': 'Öffentlich',
			'class.PRIVATE': 'Privat',
			'class.CONFIDENTIAL': 'Vertraulich',
			'transp.OPAQUE': 'Beschäftigt',
			'transp.TRANSPARENT': 'Frei',
			'status.CONFIRMED': 'Bestätigt',
			'status.TENTATIVE': 'Vorläufig',
			'status.CANCELLED': 'Abgesagt',
			'status.NEEDS-ACTION': 'Offen',
			'status.COMPLETED': 'Erledigt',
			'status.IN-PROCESS': 'In Bearbeitung',
			'partstat.ACCEPTED': 'zugesagt',
			'partstat.DECLINED': 'abgesagt',
			'partstat.TENTATIVE': 'vorläufig',
			'partstat.NEEDS-ACTION': 'keine Antwort',
			'partstat.DELEGATED': 'delegiert',
			'freq.DAILY': 'täglich',
			'freq.WEEKLY': 'wöchentlich',
			'freq.MONTHLY': 'monatlich',
			'freq.YEARLY': 'jährlich',
			'freq.every': 'alle {n} {unit}',
			'unit.DAILY': 'Tage',
			'unit.WEEKLY': 'Wochen',
			'unit.MONTHLY': 'Monate',
			'unit.YEARLY': 'Jahre',
			'rrule.count': '{n}-mal',
			'rrule.until': 'bis {date}',
			'alarm.at': 'am {date}',
			'alarm.start': 'zu Beginn',
			'alarm.before': '{d} vorher',
			'alarm.after': '{d} danach',
			'unit.w': '{n} Wo.',
			'unit.d': '{n} Tag(e)',
			'unit.h': '{n} Std.',
			'unit.m': '{n} Min.',
			'unit.s': '{n} Sek.',
			days: 'Mo,Di,Mi,Do,Fr,Sa,So',
		},
		en: {
			title: 'History',
			loading: 'Loading history …',
			empty: 'No changes recorded yet.',
			error: 'The history could not be loaded.',
			showAll: 'Show all {count} entries',
			showLess: 'Show less',
			system: 'System',
			noDetails: 'No details stored',
			fromActivity: 'from the Activity app',
			restricted: 'Confidential event: the content of changes is not shown.',
			'op.created': '{name} created the event',
			'op.updated': '{name} changed the event',
			'op.moved': '{name} moved the event to another calendar',
			'op.trashed': '{name} deleted the event',
			'op.restored': '{name} restored the event',
			'op.deleted': '{name} deleted the event permanently',
			'field.summary': 'Title',
			'field.location': 'Location',
			'field.description': 'Description',
			'field.status': 'Status',
			'field.class': 'Visibility',
			'field.transp': 'Show as',
			'field.color': 'Color',
			'field.url': 'Link',
			'field.priority': 'Priority',
			'field.percent': 'Progress',
			'field.duration': 'Duration',
			'field.start': 'Start',
			'field.end': 'End',
			'field.due': 'Due',
			'field.rrule': 'Repeat',
			'field.exdate': 'Occurrences of the series',
			'field.categories': 'Categories',
			'field.attach': 'Attachments',
			'field.alarms': 'Reminders',
			'field.organizer': 'Organizer',
			'field.attendees': 'Attendees',
			'field.allday': 'All day',
			'field.calendar': 'Calendar',
			occurrence: 'Occurrence on {date}',
			'exception.added': 'Occurrence on {date} changed separately from the series',
			'exception.removed': 'Separate change of the occurrence on {date} removed',
			'exdate.add': 'removed: {list}',
			'exdate.del': 'added back: {list}',
			partstat: 'Answer of {who}: {old} → {new}',
			empty_value: '(empty)',
			yes: 'yes',
			no: 'no',
			'class.PUBLIC': 'Public',
			'class.PRIVATE': 'Private',
			'class.CONFIDENTIAL': 'Confidential',
			'transp.OPAQUE': 'Busy',
			'transp.TRANSPARENT': 'Free',
			'status.CONFIRMED': 'Confirmed',
			'status.TENTATIVE': 'Tentative',
			'status.CANCELLED': 'Cancelled',
			'status.NEEDS-ACTION': 'Open',
			'status.COMPLETED': 'Completed',
			'status.IN-PROCESS': 'In progress',
			'partstat.ACCEPTED': 'accepted',
			'partstat.DECLINED': 'declined',
			'partstat.TENTATIVE': 'tentative',
			'partstat.NEEDS-ACTION': 'no answer',
			'partstat.DELEGATED': 'delegated',
			'freq.DAILY': 'daily',
			'freq.WEEKLY': 'weekly',
			'freq.MONTHLY': 'monthly',
			'freq.YEARLY': 'yearly',
			'freq.every': 'every {n} {unit}',
			'unit.DAILY': 'days',
			'unit.WEEKLY': 'weeks',
			'unit.MONTHLY': 'months',
			'unit.YEARLY': 'years',
			'rrule.count': '{n} times',
			'rrule.until': 'until {date}',
			'alarm.at': 'on {date}',
			'alarm.start': 'at start',
			'alarm.before': '{d} before',
			'alarm.after': '{d} after',
			'unit.w': '{n} wk',
			'unit.d': '{n} day(s)',
			'unit.h': '{n} h',
			'unit.m': '{n} min',
			'unit.s': '{n} s',
			days: 'Mo,Tu,We,Th,Fr,Sa,Su',
		},
	}

	const locale = document.documentElement.lang || navigator.language || 'en'
	const lang = locale.toLowerCase().startsWith('de') ? 'de' : 'en'

	function t(key, vars) {
		let text = MESSAGES[lang][key] ?? MESSAGES.en[key] ?? key
		for (const name in (vars || {})) {
			text = text.split('{' + name + '}').join(String(vars[name]))
		}
		return text
	}

	function loadConfig() {
		const defaults = { position: 'footer', collapsed: false }
		const input = document.getElementById('initial-state-' + APP + '-config')
		if (!input) {
			return defaults
		}
		try {
			return Object.assign(defaults, JSON.parse(atob(input.value)))
		} catch (e) {
			return defaults
		}
	}

	const config = loadConfig()

	// Events whose history the user may not see; not requested again until the page is reloaded
	const hidden = new Set()

	function isCollapsed() {
		const stored = window.localStorage?.getItem(STORAGE_KEY)
		return stored === null || stored === undefined ? !!config.collapsed : stored === '1'
	}

	function setCollapsed(value) {
		try {
			window.localStorage.setItem(STORAGE_KEY, value ? '1' : '0')
		} catch (e) {
			// private mode: ignore
		}
	}

	// ---------------------------------------------------------------- data

	function apiUrl(path) {
		if (window.OC && typeof window.OC.generateUrl === 'function') {
			return window.OC.generateUrl('/apps/' + APP + path)
		}
		return '/index.php/apps/' + APP + path
	}

	function requestToken() {
		return document.head.dataset.requesttoken || (window.OC && window.OC.requestToken) || ''
	}

	/**
	 * The editor URL contains the base64-encoded CalDAV URL of the event:
	 * /remote.php/dav/calendars/<user>/<calendar>/<object>.ics
	 */
	function currentObject() {
		const match = window.location.pathname.match(ROUTE)
		if (!match) {
			return null
		}
		let url
		try {
			url = atob(decodeURIComponent(match[1]))
		} catch (e) {
			return null
		}
		let path = url
		try {
			path = new URL(url, window.location.origin).pathname
		} catch (e) {
			// keep as is
		}
		const parts = path.split('/').filter(Boolean)
		const index = parts.lastIndexOf('calendars')
		if (index < 0 || parts.length < index + 4) {
			return null
		}
		try {
			return {
				key: match[1],
				calendar: decodeURIComponent(parts[index + 2]),
				object: decodeURIComponent(parts[index + 3]),
			}
		} catch (e) {
			return null
		}
	}

	async function fetchHistory(target) {
		const url = apiUrl('/api/history')
			+ '?calendar=' + encodeURIComponent(target.calendar)
			+ '&object=' + encodeURIComponent(target.object)
		const response = await fetch(url, {
			credentials: 'same-origin',
			headers: { requesttoken: requestToken(), Accept: 'application/json' },
		})
		if (response.status === 403 || response.status === 404) {
			return null
		}
		if (!response.ok) {
			throw new Error('HTTP ' + response.status)
		}
		return response.json()
	}

	// ---------------------------------------------------------- formatting

	const dateFormat = new Intl.DateTimeFormat(locale, { day: '2-digit', month: '2-digit', year: 'numeric' })
	const dateTimeFormat = new Intl.DateTimeFormat(locale, { day: '2-digit', month: '2-digit', year: 'numeric', hour: '2-digit', minute: '2-digit' })

	function formatTimestamp(seconds) {
		return dateTimeFormat.format(new Date(seconds * 1000))
	}

	/** Y-m-d, Y-m-dTH:i:s (floating) or Y-m-dTH:i:sZ (UTC) */
	function formatDate(value) {
		if (typeof value !== 'string') {
			return String(value)
		}
		let m = value.match(/^(\d{4})-(\d{2})-(\d{2})$/)
		if (m) {
			return dateFormat.format(new Date(+m[1], +m[2] - 1, +m[3]))
		}
		m = value.match(/^(\d{4})-(\d{2})-(\d{2})T(\d{2}):(\d{2}):(\d{2})(Z?)$/)
		if (m) {
			const date = m[7]
				? new Date(Date.UTC(+m[1], +m[2] - 1, +m[3], +m[4], +m[5], +m[6]))
				: new Date(+m[1], +m[2] - 1, +m[3], +m[4], +m[5], +m[6])
			return dateTimeFormat.format(date)
		}
		return value
	}

	function formatDuration(value) {
		const m = String(value).match(/^([+-])?P(?:(\d+)W)?(?:(\d+)D)?(?:T(?:(\d+)H)?(?:(\d+)M)?(?:(\d+)S)?)?$/)
		if (!m) {
			return { text: value, sign: '' }
		}
		const parts = []
		const units = [['w', m[2]], ['d', m[3]], ['h', m[4]], ['m', m[5]], ['s', m[6]]]
		for (const [unit, n] of units) {
			if (n && +n > 0) {
				parts.push(t('unit.' + unit, { n: +n }))
			}
		}
		return { text: parts.join(' '), sign: m[1] || '+' }
	}

	function formatAlarm(value) {
		if (value.startsWith('@')) {
			return t('alarm.at', { date: formatDate(value.slice(1)) })
		}
		const duration = formatDuration(value)
		if (duration.text === '') {
			return t('alarm.start')
		}
		return t(duration.sign === '-' ? 'alarm.before' : 'alarm.after', { d: duration.text })
	}

	function formatRrule(value) {
		const parts = {}
		for (const part of String(value).split(';')) {
			const [key, val] = part.split('=')
			parts[key] = val
		}
		const freq = parts.FREQ
		const interval = +(parts.INTERVAL || 1)
		let text = interval > 1
			? t('freq.every', { n: interval, unit: t('unit.' + freq) })
			: t('freq.' + freq)
		if (parts.BYDAY) {
			const names = t('days').split(',')
			const codes = ['MO', 'TU', 'WE', 'TH', 'FR', 'SA', 'SU']
			const days = parts.BYDAY.split(',').map((day) => {
				const code = day.slice(-2)
				const prefix = day.slice(0, -2)
				const index = codes.indexOf(code)
				return (prefix ? prefix + '. ' : '') + (index >= 0 ? names[index] : code)
			})
			text += ' (' + days.join(', ') + ')'
		}
		if (parts.COUNT) {
			text += ', ' + t('rrule.count', { n: parts.COUNT })
		}
		if (parts.UNTIL) {
			const until = parts.UNTIL.match(/^(\d{4})(\d{2})(\d{2})(?:T(\d{2})(\d{2})(\d{2})(Z?))?$/)
			const iso = until
				? until[1] + '-' + until[2] + '-' + until[3] + (until[4] ? 'T' + until[4] + ':' + until[5] + ':' + until[6] + until[7] : '')
				: parts.UNTIL
			text += ', ' + t('rrule.until', { date: formatDate(iso) })
		}
		return text
	}

	function formatValue(field, value) {
		if (value === null || value === undefined || value === '') {
			return t('empty_value')
		}
		switch (field) {
		case 'start':
		case 'end':
		case 'due':
			return formatDate(value)
		case 'class':
		case 'transp':
		case 'status':
			return t(field + '.' + value) === field + '.' + value ? value : t(field + '.' + value)
		case 'allday':
			return value ? t('yes') : t('no')
		case 'rrule':
			return formatRrule(value)
		case 'percent':
			return value + ' %'
		case 'duration':
			return formatDuration(value).text || value
		case 'description':
			return value.length > 300 ? value.slice(0, 299) + '…' : value
		default:
			return String(value)
		}
	}

	function formatList(field, values) {
		if (field === 'exdate') {
			return values.map(formatDate)
		}
		if (field === 'alarms') {
			return values.map(formatAlarm)
		}
		return values
	}

	function partstat(value) {
		const key = 'partstat.' + value
		return t(key) === key ? value : t(key)
	}

	// ------------------------------------------------------------- render

	function el(tag, className, text) {
		const node = document.createElement(tag)
		if (className) {
			node.className = className
		}
		if (text !== undefined && text !== null) {
			node.textContent = text
		}
		return node
	}

	function renderChange(change) {
		const item = el('li', 'calhist__change')
		if (change.occ && change.f !== 'exception') {
			item.appendChild(el('span', 'calhist__occ', t('occurrence', { date: formatDate(change.occ) }) + ' · '))
		}

		if (change.f === 'exception') {
			item.appendChild(document.createTextNode(t('exception.' + change.op, { date: formatDate(change.occ) })))
			return item
		}
		if (change.f === 'partstat') {
			item.appendChild(document.createTextNode(t('partstat', { who: change.who, old: partstat(change.o), new: partstat(change.n) })))
			return item
		}

		item.appendChild(el('span', 'calhist__field', t('field.' + change.f) + ': '))

		if (Array.isArray(change.add) || Array.isArray(change.del)) {
			const added = formatList(change.f, change.add || [])
			const removed = formatList(change.f, change.del || [])
			if (change.f === 'exdate') {
				const texts = []
				if (added.length) texts.push(t('exdate.add', { list: added.join(', ') }))
				if (removed.length) texts.push(t('exdate.del', { list: removed.join(', ') }))
				item.appendChild(document.createTextNode(texts.join('; ')))
				return item
			}
			for (const value of added) {
				item.appendChild(el('span', 'calhist__added', '+ ' + value))
			}
			for (const value of removed) {
				item.appendChild(el('span', 'calhist__removed', '− ' + value))
			}
			return item
		}

		const oldValue = el('span', 'calhist__old', formatValue(change.f, change.o))
		const newValue = el('span', 'calhist__new', formatValue(change.f, change.n))
		if (change.f === 'description') {
			oldValue.title = change.o || ''
			newValue.title = change.n || ''
		}
		if (change.f === 'color') {
			for (const [node, color] of [[oldValue, change.o], [newValue, change.n]]) {
				if (color && /^(#[0-9a-f]{3,8}|[a-z]+)$/i.test(color)) {
					const swatch = el('span', 'calhist__swatch')
					swatch.style.backgroundColor = color
					node.prepend(swatch)
				}
			}
		}
		item.appendChild(oldValue)
		item.appendChild(el('span', 'calhist__arrow', ' → '))
		item.appendChild(newValue)
		return item
	}

	function renderEntry(entry, data) {
		const item = el('li', 'calhist__entry calhist__entry--' + entry.op)
		const name = entry.actorName || entry.actor || t('system')

		const line = el('div', 'calhist__line')
		const text = t('op.' + entry.op, { name: '\u0000' })
		const [before, after] = text.split('\u0000')
		line.appendChild(document.createTextNode(before || ''))
		line.appendChild(el('strong', null, name))
		line.appendChild(document.createTextNode(after || ''))
		item.appendChild(line)

		const meta = el('div', 'calhist__time', formatTimestamp(entry.time))
		if (entry.origin === 'activity') {
			meta.textContent += ' · ' + t('fromActivity')
		} else if (entry.op === 'updated' && !entry.hasDetails && !data.detailsHidden) {
			meta.textContent += ' · ' + t('noDetails')
		}
		item.appendChild(meta)

		if (Array.isArray(entry.changes) && entry.changes.length > 0) {
			const list = el('ul', 'calhist__changes')
			for (const change of entry.changes) {
				list.appendChild(renderChange(change))
			}
			item.appendChild(list)
		}
		return item
	}

	function renderData(panel, data) {
		const body = panel.querySelector('.calhist__body')
		const count = panel.querySelector('.calhist__count')
		body.textContent = ''
		count.textContent = data.entries.length ? '(' + data.entries.length + ')' : ''

		if (data.restricted) {
			body.appendChild(el('p', 'calhist__hint', t('restricted')))
		}
		if (data.entries.length === 0) {
			body.appendChild(el('p', 'calhist__hint', t('empty')))
			return
		}

		const list = el('ol', 'calhist__list')
		data.entries.forEach((entry, index) => {
			const item = renderEntry(entry, data)
			if (index >= VISIBLE_ENTRIES) {
				item.classList.add('calhist__entry--extra')
			}
			list.appendChild(item)
		})
		body.appendChild(list)

		if (data.entries.length > VISIBLE_ENTRIES) {
			const more = el('button', 'calhist__more', t('showAll', { count: data.entries.length }))
			more.type = 'button'
			more.addEventListener('click', () => {
				const expanded = list.classList.toggle('calhist__list--all')
				more.textContent = expanded ? t('showLess') : t('showAll', { count: data.entries.length })
			})
			body.appendChild(more)
		}
	}

	function createPanel(target) {
		const panel = el('section', 'calhist')
		panel.dataset.key = target.key

		const toggle = el('button', 'calhist__toggle')
		toggle.type = 'button'
		toggle.appendChild(el('span', 'calhist__chevron'))
		toggle.appendChild(el('span', 'calhist__title', t('title')))
		toggle.appendChild(el('span', 'calhist__count'))
		panel.appendChild(toggle)

		const body = el('div', 'calhist__body')
		body.appendChild(el('p', 'calhist__hint', t('loading')))
		panel.appendChild(body)

		const apply = (collapsed) => {
			panel.classList.toggle('calhist--collapsed', collapsed)
			toggle.setAttribute('aria-expanded', collapsed ? 'false' : 'true')
		}
		apply(isCollapsed())
		toggle.addEventListener('click', () => {
			const collapsed = !panel.classList.contains('calhist--collapsed')
			setCollapsed(collapsed)
			apply(collapsed)
		})
		return panel
	}

	async function load(panel, target) {
		try {
			const data = await fetchHistory(target)
			if (data === null) {
				// Not allowed to see this history, or unknown event: do not ask again for this event
				hidden.add(target.key)
				panel.remove()
				return
			}
			renderData(panel, data)
		} catch (e) {
			const body = panel.querySelector('.calhist__body')
			body.textContent = ''
			body.appendChild(el('p', 'calhist__hint', t('error')))
		}
	}

	// --------------------------------------------------------------- wiring

	function findContainer() {
		const editor = document.querySelector('.app-full')
		if (!editor) {
			return null
		}
		const footer = editor.querySelector('.app-full-footer__right')
		const body = editor.querySelector('.app-full-body__right')
		return config.position === 'body' ? (body || footer) : (footer || body)
	}

	function sync() {
		const target = currentObject()
		const existing = document.querySelector('section.calhist')
		if (!target) {
			existing?.remove()
			return
		}
		const container = findContainer()
		if (!container) {
			return
		}
		if (existing && existing.dataset.key === target.key && container.contains(existing)) {
			return
		}
		existing?.remove()
		if (hidden.has(target.key)) {
			return
		}
		const panel = createPanel(target)
		container.appendChild(panel)
		load(panel, target)
	}

	// setTimeout instead of requestAnimationFrame: animation frames do not run while the tab is in the background
	let timer = null
	function schedule() {
		if (timer !== null) {
			return
		}
		timer = window.setTimeout(() => {
			timer = null
			sync()
		}, 50)
	}

	function start() {
		new MutationObserver(schedule).observe(document.body, { childList: true, subtree: true })
		window.addEventListener('popstate', schedule)
		document.addEventListener('visibilitychange', schedule)
		// Safety net in case the editor is rendered without a DOM change we notice
		window.setInterval(() => {
			if (ROUTE.test(window.location.pathname)) {
				schedule()
			}
		}, 1500)
		schedule()
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', start)
	} else {
		start()
	}
})()
