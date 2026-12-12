# Slotwise – Online-Terminbuchung für TYPO3 14

Allgemein gehaltene Extension zur Terminbuchung, z. B. für Massage, Friseur, Physiotherapie oder Beratung. Ohne externen Dienst, ohne Cookies, ohne JavaScript.

| | |
|---|---|
| Composer | `andrelindner/slotwise` |
| Extension-Key | `slotwise` |
| Namensraum | `AndreLindner\Slotwise` |
| Site Set | `andrelindner/slotwise` (Einstellungen `slotwise.*`) |
| Tabellen | `tx_slotwise_*` |
| Plugin | `slotwise_booking` |
| Backend-Modul | `slotwise` („Termine“) |


## Ablauf für Kunden

1. Leistung wählen (Liste mit Spanne der Dauer und „ab X €“, aufklappbar), dann die Dauer mit Preis
2. Tag in der Wochenleiste und freie Uhrzeit wählen
3. Name, E-Mail, Telefon, Nachricht, Einwilligung
4. Bestätigungsseite und E-Mail mit Kalenderdatei (`.ics`) und Link zum Ansehen/Absagen

Die Schrittanzeige oben ist klickbar: Erledigte Schritte führen zurück (Behandlung mit der gewählten Leistung aufgeklappt, Termin mit gewähltem Tag und Ressource). Nach dem Absenden sind die Schritte keine Links mehr.

## Backend-Modul „Termine“

Eigenständiger Menüpunkt (`Configuration/Backend/Modules.php`, Controller `CalendarController` und `ManageController`), Reiter:

- **Kalender** (`slotwise`): Woche/Tag, Spalten je Ressource, Filter je Ressource, offene Anfragen. Klick auf freie Stelle → `slotwise.edit` mit `date`, `time`, `resource`. Termine eintragen (Status bestätigt, `source = backend`), ändern, Status setzen (`slotwise.save`, `slotwise.status`). Überschneidungen inkl. Puffer werden immer abgelehnt; außerhalb der Wochenzeiten oder an Schließtagen nur mit „Trotzdem eintragen“.
- **Leistungen**, **Team & Räume**, **Urlaub & Schließtage** (`slotwise.services`, `slotwise.team`, `slotwise.absences`): einfache Formulare statt FormEngine (`Domain/Catalog.php`). Nur sichtbar, wenn der Benutzer die jeweilige Tabelle bearbeiten darf.
- **Einstellungen** (`slotwise.settings`, `slotwise.settingsSave`): Werte aus `Config::OVERRIDABLE` (zurzeit nur `cancelHours`, 0–168) im Notfall überschreiben, ohne die Site-Konfiguration zu ändern. Gespeichert in `sys_registry` (Namespace `tx_slotwise`, Schlüssel `override:<Site-Identifier>`); `Config::fromSite()` legt sie über die Site-Settings. Sichtbar mit Schreibrecht auf `tx_slotwise_service`.

Datumsangaben im Backend mit führenden Nullen (`Format::numericDate`).

## Datensätze (alle in einem Ordner)

| Datensatz | Inhalt |
|---|---|
| Leistung | Bezeichnung, Kurztext, **Dauer und Preis** (eine Zeile pro Dauer), Pufferzeit danach (leer = Standard `slotwise.buffer`, 15 Min.), welche Ressourcen sie übernehmen können (leer = alle) |
| Ressource | Person, Raum oder Liege. Name, optionale E-Mail, **buchbare Zeiten pro Wochentag** (mehrere Zeilen pro Tag für Pausen) |
| Schließtag / Abwesenheit | Von–bis, für alle oder eine Ressource (Feiertage, Urlaub, Krankheit) |
| Buchung | Termin, Status, Kunde. Status: angefragt, bestätigt, abgesagt (durch Betrieb), storniert (durch Kunde) |

Freie Zeiten: Startzeiten im eingestellten Raster innerhalb der Wochenzeiten, nicht an Schließtagen, frühestens nach der Vorlaufzeit, höchstens bis zum Buchungshorizont, ohne Überschneidung mit angefragten oder bestätigten Buchungen derselben Ressource (inkl. Pufferzeit). Ein Termin ist frei, solange mindestens eine passende Ressource frei ist; die erste freie wird zugeteilt. Beim Speichern wird mit einer Datenbanksperre erneut geprüft, damit dieselbe Zeit nicht doppelt vergeben wird.

## Modi

- **Anfrage** (Standard): Die Zeit ist sofort reserviert. Der Betrieb bekommt eine Mail mit Link „Bestätigen oder absagen“; der Kunde bekommt danach automatisch eine Mail.
- **Sofortbuchung**: Der Termin ist sofort bestätigt.

Wird der Status im Backend (Inhalt → Datensätze → Buchung) auf „bestätigt“ oder „abgesagt“ geändert, bekommt der Kunde ebenfalls eine Mail. Telefonisch vergebene Termine als Buchung mit Status „bestätigt“ eintragen, damit sie online belegt sind.

## E-Mails

| An | Wann |
|---|---|
| Kunde | Anfrage eingegangen / gebucht (mit `.ics`), bestätigt (mit `.ics`), abgesagt, storniert |
| Betrieb (`slotwise.notifyEmail`, zusätzlich E-Mail der Ressource) | neue Anfrage/Buchung (mit Bestätigen-/Absagen-Link), Storno durch Kunden |

Vorlagen: `Resources/Private/Email/Templates/{Customer,Business}.{html,txt}`. SMS gibt es nicht.

Die Texte der Kundenmails (Betreff, Text vor den Termindaten, Schlusstext) sind im Modul unter **E-Mails** pflegbar (Tabelle `tx_slotwise_mailtext`, ein Datensatz je Mailart, Editor-Preset `slotwise_mail`). Ohne Datensatz gelten die Standardtexte aus `Domain/MailTexts.php`. Platzhalter `{name}`, `{behandlung}`, `{datum}`, `{uhrzeit}`, `{firma}`; Seitenlinks (`t3://page`) werden zu absoluten Adressen. Unter dem Gruß stehen Impressum (`slotwise.imprintPage`) und Datenschutz (`slotwise.privacyPage`).

Der Link „Termin ansehen oder absagen“ zeigt auf die Seite, auf der gebucht wurde. Bei Terminen aus dem Backend-Kalender gibt es keine solche Seite: dann gilt `slotwise.bookingPage`, und wenn die leer ist, die erste sichtbare Seite dieser Site mit dem Plugin.

Deaktivierte Leistungen sind auch über alte Direktlinks auf eine Dauer nicht mehr buchbar; im Backend-Kalender bleiben sie wählbar. Eine Leistung braucht mindestens eine zugeordnete Ressource (alle angehakt = alle, auch künftige).

## Einrichtung

1. Site Set „Online-Terminbuchung“ (`andrelindner/slotwise`) als Abhängigkeit der Site oder des Sitepackages eintragen.
2. Ordner anlegen, darin Ressourcen (mit Zeiten), Leistungen (mit Dauer/Preis), ggf. Schließtage.
3. Seite mit dem Inhaltselement „Online-Terminbuchung“ (Gruppe Plugins) anlegen.
4. Einstellungen unter *Sites → Einstellungen → Online-Terminbuchung*: Ordner, Modus, Raster, Vorlaufzeit, Horizont, Storno-Frist, Benachrichtigungsadresse, Absender, Telefon, Ort, Datenschutz- und Impressumsseite.
5. `SYS/phpTimeZone` passend setzen (sonst zeigt das Backend Uhrzeiten in UTC).

## Aussehen

`Resources/Public/Css/slotwise.css` wird vom Plugin eingebunden und ist über CSS-Variablen (`--slotwise-accent`, `--slotwise-active`, `--slotwise-border`, `--slotwise-radius`, `--slotwise-head-font` …) anpassbar. Weil die Datei nach dem Seiten-CSS geladen wird, Überschreibungen mit höherer Spezifität schreiben, z. B. `html .tx-slotwise { … }`.

## Datenschutz

Eingaben werden nur für die Terminvereinbarung gespeichert; Einwilligung per Pflicht-Checkbox mit Link zur Datenschutzseite. Vergangene Buchungen löscht

```bash
vendor/bin/typo3 slotwise:cleanup            # nach slotwise.retentionDays (Standard 180 Tage)
vendor/bin/typo3 slotwise:cleanup --days=90
```

Das sollte regelmäßig laufen (Cronjob).

## Spamschutz

Jede Buchung schickt eine Mail an die eingegebene Adresse. Damit das Formular nicht zum Versand an fremde Adressen missbraucht wird, prüft `Service/SpamGuard.php` (ohne Captcha, ohne Cookies):

- verstecktes Feld (Honeypot) und signierter Zeitstempel: ohne gültigen Stempel wird still verworfen; schneller als 3 Sekunden oder älter als 2 Stunden ergibt einen Hinweis
- keine Links oder Domains im Namen und in der Nachricht, keine E-Mail-Adresse im Namen
- Rate-Limiter von TYPO3 (Cache `ratelimiter`): je IP 3 pro Stunde und 8 pro Tag, je E-Mail-Adresse 3 pro Tag, insgesamt 20 pro Stunde
- höchstens 3 offene künftige Termine je E-Mail-Adresse

Grenzen anpassen über `$GLOBALS['TYPO3_CONF_VARS']['SYS']['rateLimiter']['slotwise-booking-ip'|'slotwise-booking-ip-day'|'slotwise-booking-email'|'slotwise-booking-all'] = ['limit' => …, 'interval' => '…']`. Abgewiesene Versuche stehen als Warnung im TYPO3-Log (IP gekürzt). Termine aus dem Backend-Modul sind nicht begrenzt.

## Noch nicht enthalten

Erinnerungsmail am Vortag (braucht Cronjob), SMS, Online-Zahlung, Drag & Drop im Kalender, Mehrsprachigkeit, Verschieben durch den Kunden (geht über Absagen und neu buchen).
