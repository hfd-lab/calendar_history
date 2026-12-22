/**
 * Calendar History: admin settings (Administration settings → Groupware).
 */
(function () {
	'use strict'

	const APP = 'calendar_history'

	const MESSAGES = {
		de: {
			title: 'Kalender-Verlauf',
			intro: 'Zeigt im großen Termin-Editor der Kalender-App, wer einen Termin erstellt, geändert, verschoben oder gelöscht hat und was sich geändert hat.',
			who: 'Wer darf den Verlauf sehen?',
			admins: 'Administratoren',
			owner: 'Besitzer des Kalenders',
			all: 'Alle, die den Kalender öffnen können',
			groups: 'Mitglieder dieser Gruppen',
			groupSearch: 'Gruppe suchen …',
			noGroups: 'Keine Gruppe ausgewählt',
			noResults: 'Keine passende Gruppe gefunden',
			remove: '{name} entfernen',
			whoHint: 'Eine passende Regel genügt. Zusätzlich muss die Person den Kalender selbst öffnen dürfen. Private Termine sieht nur der Besitzer des Kalenders, bei vertraulichen Terminen werden anderen nur Person und Zeitpunkt angezeigt.',
			display: 'Anzeige',
			details: 'Geänderte Felder anzeigen (vorher → nachher)',
			detailsHint: 'Ausgeschaltet zeigt der Verlauf nur, wer wann etwas geändert hat.',
			collapsed: 'Verlauf im Editor zunächst eingeklappt',
			position: 'Position im Editor',
			positionFooter: 'Unten, in der rechten Spalte neben den Teilnehmenden',
			positionBody: 'Oben, in der rechten Spalte unter den Termin-Eigenschaften',
			positionHint: 'Sind Räume und Ressourcen eingerichtet, steht der Verlauf unten unter ihnen. In schmalen Fenstern stehen die Spalten untereinander, dann erscheint der Verlauf weiter unten.',
			retention: 'Aufbewahrung',
			retentionLabel: 'Einträge löschen nach (Tagen, 0 = nie)',
			save: 'Speichern',
			saved: 'Gespeichert',
			failed: 'Speichern fehlgeschlagen',
			data: 'Daten',
			dataStatus: 'Gesicherter Stand: {snapshots} von {objects} Terminen · {entries} Verlaufseinträge',
			baselineHint: 'Damit schon die erste Änderung „vorher → nachher“ zeigt, sichert die App nach der Installation den aktuellen Stand aller Termine im Hintergrund (per Cron). Mit dem Knopf geht es sofort.',
			baselineButton: 'Stand jetzt sichern',
			baselineProgress: '{count} Termine gesichert …',
			baselineDone: 'Fertig: {count} Termine gesichert',
			importHint: 'Übernimmt aus der Aktivitäten-App, wer Termine vor der Installation dieser App erstellt oder geändert hat. Die Aktivitäten-App speichert nicht, was geändert wurde, diese Einträge haben daher keine Details. Mehrfaches Ausführen erzeugt keine doppelten Einträge.',
			importButton: 'Aus der Aktivitäten-App übernehmen',
			importProgress: '{count} Einträge übernommen …',
			importDone: 'Fertig: {count} Einträge übernommen',
			importMissing: 'Die Aktivitäten-App ist nicht installiert.',
			failedAfter: 'Abgebrochen nach {count}. Bitte erneut versuchen.',
		},
		en: {
			title: 'Calendar History',
			intro: 'Shows in the large event editor of the Calendar app who created, changed, moved or deleted an event and what was changed.',
			who: 'Who may see the history?',
			admins: 'Administrators',
			owner: 'Owner of the calendar',
			all: 'Everyone who can open the calendar',
			groups: 'Members of these groups',
			groupSearch: 'Search group …',
			noGroups: 'No group selected',
			noResults: 'No matching group found',
			remove: 'Remove {name}',
			whoHint: 'One matching rule is enough. The person must also be allowed to open the calendar. Private events are only visible to the owner of the calendar; for confidential events others only see who changed them and when.',
			display: 'Display',
			details: 'Show changed fields (before → after)',
			detailsHint: 'When off, the history only shows who changed something and when.',
			collapsed: 'History starts collapsed in the editor',
			position: 'Position in the editor',
			positionFooter: 'At the bottom, in the right column next to the attendees',
			positionBody: 'At the top, in the right column below the event properties',
			positionHint: 'If rooms and resources are set up, the history appears below them. In narrow windows the columns are stacked, so the history appears further down.',
			retention: 'Retention',
			retentionLabel: 'Delete entries after (days, 0 = never)',
			save: 'Save',
			saved: 'Saved',
			failed: 'Saving failed',
			data: 'Data',
			dataStatus: 'Stored state: {snapshots} of {objects} events · {entries} history entries',
			baselineHint: 'So that the first change already shows "before → after", the app stores the current state of all events in the background (via cron) after installation. The button does it right away.',
			baselineButton: 'Store current state now',
			baselineProgress: '{count} events stored …',
			baselineDone: 'Done: {count} events stored',
			importHint: 'Takes over from the Activity app who created or changed events before this app was installed. The Activity app does not store what was changed, so these entries have no details. Running it again does not create duplicates.',
			importButton: 'Import from the Activity app',
			importProgress: '{count} entries imported …',
			importDone: 'Done: {count} entries imported',
			importMissing: 'The Activity app is not installed.',
			failedAfter: 'Stopped after {count}. Please try again.',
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

	function apiUrl(path) {
		if (window.OC && typeof window.OC.generateUrl === 'function') {
			return window.OC.generateUrl('/apps/' + APP + path)
		}
		return '/index.php/apps/' + APP + path
	}

	function requestToken() {
		return document.head.dataset.requesttoken || (window.OC && window.OC.requestToken) || ''
	}

	function el(tag, attrs, children) {
		const node = document.createElement(tag)
		for (const [key, value] of Object.entries(attrs || {})) {
			if (key === 'text') {
				node.textContent = value
			} else if (key === 'className') {
				node.className = value
			} else if (key.startsWith('on')) {
				node.addEventListener(key.slice(2), value)
			} else if (value === true) {
				node.setAttribute(key, '')
			} else if (value !== false && value !== null && value !== undefined) {
				node.setAttribute(key, value)
			}
		}
		for (const child of (children || [])) {
			node.appendChild(child)
		}
		return node
	}

	function checkbox(id, label, checked, hint) {
		const input = el('input', { type: 'checkbox', id: 'calhist-' + id, checked: !!checked })
		const row = el('div', { className: 'calhist-admin__row' }, [
			input,
			el('label', { for: 'calhist-' + id, text: label }),
		])
		if (hint) {
			row.appendChild(el('p', { className: 'calhist-admin__hint', text: hint }))
		}
		return { row, input }
	}

	function init() {
		const root = document.getElementById('calendar-history-admin')
		if (!root) {
			return
		}
		let state
		try {
			state = JSON.parse(root.dataset.state)
		} catch (e) {
			return
		}
		const settings = state.settings
		const selected = new Map(state.groups.map((g) => [g.id, g.displayName]))

		root.appendChild(el('h2', { text: t('title') }))
		root.appendChild(el('p', { className: 'settings-hint', text: t('intro') }))

		// Who
		root.appendChild(el('h3', { text: t('who') }))
		const admins = checkbox('admins', t('admins'), settings.visibleAdmins)
		const owner = checkbox('owner', t('owner'), settings.visibleOwner)
		const all = checkbox('all', t('all'), settings.visibleAll)
		root.append(admins.row, owner.row, all.row)

		const groupBox = el('div', { className: 'calhist-admin__groups' })
		const chips = el('ul', { className: 'calhist-admin__chips' })
		const search = el('input', { type: 'search', placeholder: t('groupSearch'), 'aria-label': t('groupSearch'), autocomplete: 'off' })
		const results = el('ul', { className: 'calhist-admin__results' })
		groupBox.append(el('label', { className: 'calhist-admin__label', text: t('groups') }), chips, search, results)
		root.appendChild(groupBox)
		root.appendChild(el('p', { className: 'calhist-admin__hint', text: t('whoHint') }))

		function renderChips() {
			chips.textContent = ''
			if (selected.size === 0) {
				chips.appendChild(el('li', { className: 'calhist-admin__empty', text: t('noGroups') }))
				return
			}
			for (const [id, name] of selected) {
				chips.appendChild(el('li', { className: 'calhist-admin__chip' }, [
					el('span', { text: name }),
					el('button', {
						type: 'button',
						'aria-label': t('remove', { name }),
						title: t('remove', { name }),
						text: '×',
						onclick: () => {
							selected.delete(id)
							renderChips()
						},
					}),
				]))
			}
		}
		renderChips()

		let searchTimer = null
		let searchRequest = 0
		search.addEventListener('input', () => {
			clearTimeout(searchTimer)
			searchTimer = setTimeout(async () => {
				const term = search.value.trim()
				const request = ++searchRequest
				results.textContent = ''
				if (term === '') {
					return
				}
				try {
					const response = await fetch(apiUrl('/api/groups') + '?search=' + encodeURIComponent(term), {
						credentials: 'same-origin',
						headers: { requesttoken: requestToken(), Accept: 'application/json' },
					})
					const groups = response.ok ? await response.json() : []
					if (request !== searchRequest) {
						return
					}
					const available = groups.filter((g) => !selected.has(g.id))
					if (available.length === 0) {
						results.appendChild(el('li', { className: 'calhist-admin__empty', text: t('noResults') }))
						return
					}
					for (const group of available) {
						results.appendChild(el('li', {}, [el('button', {
							type: 'button',
							text: group.displayName === group.id ? group.id : group.displayName + ' (' + group.id + ')',
							onclick: () => {
								selected.set(group.id, group.displayName)
								search.value = ''
								results.textContent = ''
								renderChips()
								search.focus()
							},
						})]))
					}
				} catch (e) {
					// ignore, the admin can type again
				}
			}, 250)
		})

		// Display
		root.appendChild(el('h3', { text: t('display') }))
		const details = checkbox('details', t('details'), settings.showDetails, t('detailsHint'))
		const collapsed = checkbox('collapsed', t('collapsed'), settings.collapsed)
		root.append(details.row, collapsed.row)

		const positionFooter = el('input', { type: 'radio', name: 'calhist-position', id: 'calhist-position-footer', value: 'footer', checked: settings.panelPosition !== 'body' })
		const positionBody = el('input', { type: 'radio', name: 'calhist-position', id: 'calhist-position-body', value: 'body', checked: settings.panelPosition === 'body' })
		root.appendChild(el('fieldset', { className: 'calhist-admin__fieldset' }, [
			el('legend', { className: 'calhist-admin__label', text: t('position') }),
			el('div', { className: 'calhist-admin__row' }, [positionFooter, el('label', { for: 'calhist-position-footer', text: t('positionFooter') })]),
			el('div', { className: 'calhist-admin__row' }, [positionBody, el('label', { for: 'calhist-position-body', text: t('positionBody') })]),
			el('p', { className: 'calhist-admin__hint', text: t('positionHint') }),
		]))

		// Retention
		root.appendChild(el('h3', { text: t('retention') }))
		const retention = el('input', { type: 'number', id: 'calhist-retention', min: '0', max: '36500', step: '1', value: String(settings.retentionDays) })
		root.appendChild(el('div', { className: 'calhist-admin__row' }, [
			el('label', { for: 'calhist-retention', text: t('retentionLabel') }),
			retention,
		]))

		// Save
		const status = el('span', { className: 'calhist-admin__status', role: 'status' })
		const save = el('button', { type: 'button', className: 'primary', text: t('save') })
		save.addEventListener('click', async () => {
			save.disabled = true
			status.textContent = ''
			try {
				const response = await fetch(apiUrl('/api/settings'), {
					method: 'PUT',
					credentials: 'same-origin',
					headers: {
						requesttoken: requestToken(),
						'Content-Type': 'application/json',
						Accept: 'application/json',
					},
					body: JSON.stringify({
						visibleAdmins: admins.input.checked,
						visibleGroups: [...selected.keys()],
						visibleOwner: owner.input.checked,
						visibleAll: all.input.checked,
						showDetails: details.input.checked,
						collapsed: collapsed.input.checked,
						panelPosition: positionBody.checked ? 'body' : 'footer',
						retentionDays: Math.max(0, parseInt(retention.value, 10) || 0),
					}),
				})
				if (!response.ok) {
					throw new Error('HTTP ' + response.status)
				}
				const saved = await response.json()
				retention.value = String(saved.retentionDays)
				for (const id of [...selected.keys()]) {
					if (!saved.visibleGroups.includes(id)) {
						selected.delete(id)
					}
				}
				renderChips()
				status.textContent = t('saved')
			} catch (e) {
				status.textContent = t('failed')
			} finally {
				save.disabled = false
			}
		})
		root.appendChild(el('div', { className: 'calhist-admin__actions' }, [save, status]))

		renderData(root)
	}

	async function api(method, path, body) {
		const response = await fetch(apiUrl(path), {
			method,
			credentials: 'same-origin',
			headers: {
				requesttoken: requestToken(),
				'Content-Type': 'application/json',
				Accept: 'application/json',
			},
			body: body === undefined ? undefined : JSON.stringify(body),
		})
		if (!response.ok) {
			throw new Error('HTTP ' + response.status)
		}
		return response.json()
	}

	/**
	 * Tasks that would otherwise need the command line (occ). Both run in small
	 * batches, one request per batch, so they also work on hosted instances.
	 */
	function renderData(root) {
		root.appendChild(el('h3', { text: t('data') }))

		const statusText = el('p', { className: 'calhist-admin__datastatus' })
		const baselineButton = el('button', { type: 'button', text: t('baselineButton') })
		const baselineResult = el('span', { className: 'calhist-admin__status', role: 'status' })
		root.appendChild(statusText)
		root.appendChild(el('p', { className: 'calhist-admin__hint', text: t('baselineHint') }))
		root.appendChild(el('div', { className: 'calhist-admin__actions calhist-admin__actions--inline' }, [baselineButton, baselineResult]))

		const importButton = el('button', { type: 'button', text: t('importButton') })
		const importResult = el('span', { className: 'calhist-admin__status', role: 'status' })
		root.appendChild(el('p', { className: 'calhist-admin__hint', text: t('importHint') }))
		root.appendChild(el('div', { className: 'calhist-admin__actions calhist-admin__actions--inline' }, [importButton, importResult]))

		async function refresh() {
			try {
				const s = await api('GET', '/api/status')
				statusText.textContent = t('dataStatus', { snapshots: s.snapshots, objects: s.objects, entries: s.entries })
				baselineButton.disabled = s.snapshots >= s.objects
				if (!s.activityAvailable) {
					importButton.disabled = true
					importResult.textContent = t('importMissing')
				}
			} catch (e) {
				statusText.textContent = ''
			}
		}

		async function runBatches(button, output, path, progressKey, doneKey, countField) {
			button.disabled = true
			let after = 0
			let total = 0
			try {
				for (;;) {
					const result = await api('POST', path, { after })
					total += result[countField]
					after = result.lastId
					output.textContent = t(progressKey, { count: total })
					if (result.done) {
						break
					}
				}
				output.textContent = t(doneKey, { count: total })
			} catch (e) {
				output.textContent = t('failedAfter', { count: total })
			} finally {
				button.disabled = false
				refresh()
			}
		}

		baselineButton.addEventListener('click', () => runBatches(baselineButton, baselineResult, '/api/baseline', 'baselineProgress', 'baselineDone', 'stored'))
		importButton.addEventListener('click', () => runBatches(importButton, importResult, '/api/import-activity', 'importProgress', 'importDone', 'imported'))

		refresh()
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', init)
	} else {
		init()
	}
})()
