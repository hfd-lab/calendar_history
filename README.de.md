# Kalender-Verlauf (calendar_history)

🇬🇧 [English version](README.md)

Nextcloud-App, die bei Kalenderterminen aufzeichnet, **wer** sie **wann** angelegt,
geändert, verschoben, gelöscht oder wiederhergestellt hat und **was** sich dabei
geändert hat (vorher → nachher). Der Verlauf erscheint im großen Termin-Editor der
Kalender-App als einklappbares Feld. Wer den Verlauf sehen darf, legen Admins fest.

Getestet mit Nextcloud 33.0.12, Kalender-App 6.6.7, PostgreSQL 16 und MariaDB 11.4.

## Installation

**Über den App Store (empfohlen):** In Nextcloud unter *Apps* nach „Kalender-Verlauf“ suchen und
*Herunterladen und aktivieren* klicken. Danach unter *Verwaltungseinstellungen → Groupware →
Kalender-Verlauf* festlegen, wer den Verlauf sehen darf, und im Abschnitt *Daten*:

- **Stand jetzt sichern:** Damit zeigt schon die erste Änderung „vorher → nachher“. Ohne Klick
  erledigt das die App nach und nach im Hintergrund (per Cron).
- **Aus der Aktivitäten-App übernehmen** (optional): übernimmt „wer und wann“ für die Zeit vor der
  Installation. Die Aktivitäten-App speichert nicht, *was* geändert wurde, diese Einträge haben daher
  keine Details. Mehrfaches Klicken erzeugt keine doppelten Einträge.

**Von Hand (mit Zugriff auf den Server):**

1. Den Ordner `calendar_history` nach `custom_apps/` (oder `apps/`) kopieren und dem
   Webserver-Benutzer geben, z. B. `chown -R www-data:www-data custom_apps/calendar_history`
2. `sudo -u www-data php occ app:enable calendar_history`
3. Die beiden Knöpfe oben gibt es auch als Befehle:
   `occ calendar_history:baseline` und `occ calendar_history:import-activity [--dry-run]`

## Einstellungen

*Verwaltungseinstellungen → Groupware → Kalender-Verlauf*

**Wer darf den Verlauf sehen?** Eine passende Regel genügt:

- Administratoren
- Besitzer des Kalenders
- Alle, die den Kalender öffnen können
- Mitglieder ausgewählter Gruppen

Unabhängig davon gilt immer:

- Den Verlauf eines Termins sieht nur, wer den Kalender selbst öffnen darf.
- **Private** Termine: Den Verlauf sieht nur der Besitzer des Kalenders.
- **Vertrauliche** Termine: Andere sehen nur, wer wann etwas geändert hat, aber keine Titel oder Inhalte.

**Anzeige**

- Geänderte Felder anzeigen (vorher → nachher), oder nur „wer und wann“
- Position: unten in der rechten Spalte neben den Teilnehmenden (Standard; sind Räume und Ressourcen
  eingerichtet, darunter) oder oben in der rechten Spalte unter den Termin-Eigenschaften. In schmalen
  Fenstern stehen die Spalten untereinander.
- Verlauf zunächst eingeklappt (jeder Benutzer kann ein- und ausklappen, der Browser merkt sich das)

**Aufbewahrung:** Einträge werden nach der eingestellten Zahl von Tagen gelöscht (Standard 365, 0 = nie).

## Was aufgezeichnet wird

- Anlegen, Ändern, Verschieben in einen anderen Kalender, Löschen (Papierkorb), Wiederherstellen,
  endgültiges Löschen
- Unterschiede bei: Titel, Beginn, Ende, Ganztägig, Ort, Beschreibung, Status, Sichtbarkeit,
  Anzeigen als (frei/beschäftigt), Kategorien, Farbe, Link, Wiederholung, entfernten Einzelterminen
  einer Serie, einzeln geänderten Terminen einer Serie, Erinnerungen, Anhängen, Organisator,
  Teilnehmenden und deren Zu-/Absagen; bei Aufgaben zusätzlich Fälligkeit, Priorität, Fortschritt
- Egal, ob über die Weboberfläche oder per CalDAV (Handy, Thunderbird, Outlook …) geändert wurde

Nicht aufgezeichnet werden:

- Rein technische Änderungen ohne sichtbaren Unterschied (z. B. eine bestätigte Erinnerung in Thunderbird)
- Der Geburtstagskalender und abonnierte Kalender

Änderungen ohne angemeldeten Benutzer (z. B. eine Einladungsantwort per Link oder Aufräumarbeiten
im Hintergrund) erscheinen als „System“.

## Wie es funktioniert

- Die App hört auf die Ereignisse, die Nextcloud beim Speichern von Terminen auslöst. Sie speichert
  pro Termin eine Kopie des letzten Stands (`oc_calhist_snap`) und vergleicht bei jeder Änderung damit.
  Die Einträge stehen in `oc_calhist_log`.
- Speicherbedarf: ungefähr noch einmal so viel wie die Kalenderdaten selbst, plus die Verlaufseinträge.
- Fehler beim Aufzeichnen werden ins Nextcloud-Log geschrieben, verhindern aber nie das Speichern eines Termins.
- Das Feld im Editor ist ein kleines Skript, das die App nur auf Seiten der Kalender-App lädt, und nur
  für Personen, die nach den Einstellungen überhaupt einen Verlauf sehen dürfen. Die Kalender-App selbst
  wird **nicht** verändert.

## Nach Updates prüfen

Die Kalender-App bietet keine offizielle Schnittstelle für eigene Felder im Editor. Das Skript erkennt den
großen Editor an seiner Adresse (`…/edit/full/…`) und an den Bereichen `.app-full-footer__right` bzw.
`.app-full-body__right`. Ändert ein Update der Kalender-App diesen Aufbau, erscheint das Feld nicht mehr.
Der Kalender funktioniert dann trotzdem normal, und die Aufzeichnung läuft weiter. Nur das Skript
`js/editor-panel.js` muss dann angepasst werden.

Die App ist für Nextcloud 32 bis 33 freigegeben (`appinfo/info.xml`). Bei einem Update auf Nextcloud 34
deaktiviert Nextcloud die App, bis eine Version mit erhöhter `max-version` erscheint. Die gespeicherten
Daten bleiben dabei erhalten, aufgezeichnet wird in dieser Zeit aber nichts.

## Entfernen

Unter *Apps* bei „Kalender-Verlauf“ auf *Deaktivieren* (oder `occ app:disable calendar_history`).
Die Tabellen `oc_calhist_log` und `oc_calhist_snap` bleiben dabei erhalten und können bei Bedarf
von Hand gelöscht werden.

## Datenschutz

Der Verlauf speichert personenbezogene Daten (wer hat wann was geändert). Informiert die Beteiligten
darüber und wählt eine passende Aufbewahrungsfrist.

## Lizenz

AGPL-3.0-or-later, siehe [LICENSE](LICENSE).
