# Calendar History (calendar_history)

🇩🇪 [Deutsche Version](README.de.md)

A Nextcloud app that records **who** created, changed, moved, deleted or restored calendar events,
**when**, and **what** exactly changed (before → after). The history appears as a collapsible section
in the large event editor of the Calendar app. Administrators decide who may see it.

Tested with Nextcloud 33.0.12, Calendar 6.6.7, PostgreSQL 16 and MariaDB 11.4.

## Installation

**From the App Store (recommended):** In Nextcloud, open *Apps*, search for "Calendar History" and
click *Download and enable*. Then go to *Administration settings → Groupware → Calendar History*,
choose who may see the history, and in the *Data* section:

- **Store current state now:** makes the very first change already show "before → after". Without
  this, the app does it gradually in the background (via cron).
- **Import from the Activity app** (optional): adds "who and when" for the time before the
  installation. The Activity app does not store *what* was changed, so these entries have no details.
  Running it again does not create duplicates.

**Manually (with access to the server):**

1. Copy the `calendar_history` folder to `custom_apps/` (or `apps/`) and hand it to the web server
   user, e.g. `chown -R www-data:www-data custom_apps/calendar_history`
2. `sudo -u www-data php occ app:enable calendar_history`
3. Both buttons above are also available as commands:
   `occ calendar_history:baseline` and `occ calendar_history:import-activity [--dry-run]`

## Settings

*Administration settings → Groupware → Calendar History*

**Who may see the history?** One matching rule is enough:

- Administrators
- The owner of the calendar
- Everyone who can open the calendar
- Members of selected groups

These always apply in addition:

- Only people who can open the calendar themselves see the history of its events.
- **Private** events: only the owner of the calendar sees the history.
- **Confidential** events: others only see who changed something and when, but no titles or content.

**Display**

- Show changed fields (before → after), or only "who and when"
- Position: at the bottom in the right column next to the attendees (default; below rooms and
  resources if they are set up), or at the top in the right column below the event properties. In
  narrow windows the columns are stacked.
- Collapsed by default (every user can expand and collapse it; the browser remembers the choice)

**Retention:** entries are deleted after the configured number of days (default 365, 0 = never).

## What is recorded

- Creating, changing, moving to another calendar, deleting (trash bin), restoring, deleting permanently
- Differences in: title, start, end, all-day, location, description, status, visibility, show as
  (free/busy), categories, color, link, recurrence, removed occurrences of a series, individually
  changed occurrences of a series, reminders, attachments, organizer, attendees and their responses;
  for tasks also due date, priority and progress
- No matter whether the change was made in the web interface or via CalDAV (phones, Thunderbird,
  Outlook …)

Not recorded:

- Purely technical changes without a visible difference (e.g. a dismissed reminder in Thunderbird)
- The birthday calendar and subscribed calendars

Changes made without a logged-in user (e.g. an invitation response via link, or cleanup jobs in the
background) appear as "System".

## How it works

- The app listens to the events Nextcloud dispatches when calendar objects are saved. For every event
  it keeps a copy of the last state (`oc_calhist_snap`) and compares each change against it. The
  history entries are stored in `oc_calhist_log`.
- Storage: roughly the size of the calendar data once more, plus the history entries.
- Errors while recording are written to the Nextcloud log, but never prevent an event from being saved.
- The section in the editor is a small script that the app loads only on pages of the Calendar app,
  and only for people who may see any history according to the settings. The Calendar app itself is
  **not** modified.

## After updates

The Calendar app has no official extension point for custom sections in its editor. The script
recognizes the large editor by its URL (`…/edit/full/…`) and by the areas `.app-full-footer__right`
and `.app-full-body__right`. If a Calendar update changes this structure, the section no longer
appears. The calendar keeps working normally and recording continues; only `js/editor-panel.js` needs
to be adapted.

The app supports Nextcloud 32 to 33 (`appinfo/info.xml`). When updating to Nextcloud 34, Nextcloud
disables the app until a version with a higher `max-version` is released. Stored data is kept, but
nothing is recorded in the meantime.

## Uninstalling

In *Apps*, click *Disable* for "Calendar History" (or `occ app:disable calendar_history`). The tables
`oc_calhist_log` and `oc_calhist_snap` are kept and can be dropped manually if needed.

## Privacy

The history stores personal data (who changed what and when). Inform the people concerned and choose
a suitable retention period.

## License

AGPL-3.0-or-later, see [LICENSE](LICENSE).
