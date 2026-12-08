# local_servicecenter – Informationszentrum für Moodle

Version 0.1 · Moodle 4.5 bis 5.3 · Autor: Andreas Koch (abkoch@posteo.de) · Lizenz: GNU GPL v3 oder später

Lokales Moodle-Plugin, das oben rechts in der Menüleiste ein Informationszentrum einfügt.

## Funktionen

| Menüeintrag | Beschreibung |
|---|---|
| **Nachrichten** | Beliebig viele RSS-/Atom-Feeds (URLs) und bis zu 10 hochgeladene RSS-Dateien. Anzeige wahlweise zusammengefasst und chronologisch oder als eigene Gruppe pro Feed. Die Nachrichten öffnen sich als **Overlay über der aktuellen Seite** – mit Suche, Sortierung (neueste/älteste zuerst, Titel A–Z/Z–A), Quellenfilter und Blättern (Pfeile, Pfeiltasten, Wischen). Geschlossen wird es über das Schließen-Symbol, **Esc** oder einen Klick auf die Freifläche; die Seite darunter ist dann wieder sichtbar. Die Adresse `local/servicecenter/news.php` bleibt als eigenständige Seite erhalten (z. B. für Links in neuem Tab). |
| **Seiten** | Untermenü mit frei konfigurierbaren Links, öffnet beim Überfahren mit der Maus (per Klick/Tastatur auf Touch-Geräten). |
| **Einstellungen** | Nachrichtenfenster ein-/ausblenden und Position wählen. Das Fenster lässt sich in der Größe ändern und mit **Esc** einklappen; der Zustand wird gespeichert. |
| **Saisonmodus** | Winter (Schneeflocken und Eiskristalle, auch auf hellem Hintergrund gut sichtbar), Frühling, Sommer, Herbst und eine eigene Saison (CSS/JS); automatisch nach Datum oder fest. |
| **Spezialdesign** | Theme-unabhängiges Design über SCSS/CSS und JavaScript. |

Administration in sechs Tabs: **Übersicht** (Stand aller Einstellungen, Erreichbarkeit der Feeds, Ein-/Ausschalter), **Darstellung** (Farbschema, Symbol, Menüeinträge, Seiten, Spezialdesign), **Nachrichten** (RSS-Feeds, Anordnung, Inhalt des Nachrichtenfensters), **Saisonmodus**, **Standardvorgaben** (Vorgaben für Nutzer/innen: Nachrichtenfenster, Saisonmodus, Spezialdesign) und **Konfiguration**.

## Installation

Das Plugin hieß früher `local_info`. Ist `local_info` installiert, übernimmt `local_servicecenter` bei der Installation automatisch dessen Einstellungen, Dateien, gespeicherte Konfigurationen und Nutzerpräferenzen. Danach kann `local_info` deinstalliert werden. Werte in der config.php müssen auf `$CFG->forced_plugin_settings['local_servicecenter']` umgestellt werden.


* Moodle 4.5 / 5.0: Ordner nach `local/servicecenter` kopieren.
* Moodle 5.1 und neuer: nach `public/local/servicecenter` kopieren.

Danach *Website-Administration → Mitteilungen* aufrufen. Ein Update von der ersten Version übernimmt RSS-URL und RSS-Datei automatisch in die neuen Listen.

## Kommandozeile

```bash
php local/servicecenter/cli/manage.php --help
php local/servicecenter/cli/manage.php --status
php local/servicecenter/cli/manage.php --enable | --disable
php local/servicecenter/cli/manage.php --season-mode=winter --season-all=on   # Saisonmodus für alle Nutzer/innen
php local/servicecenter/cli/manage.php --special-all=off --widget-all=on
php local/servicecenter/cli/manage.php --feed-add="ZSL|https://cdn.web.zsl-server.de/rss/feed.xml" --feed-check
php local/servicecenter/cli/manage.php --feed-list | --feed-remove=1 | --feed-clear
php local/servicecenter/cli/manage.php --page-add="Titel|https://…" | --page-list | --page-remove=2
php local/servicecenter/cli/manage.php --color=#fffd00 | --color=blue
php local/servicecenter/cli/manage.php --set=widget_items=8 | --get=season_mode | --list-settings
php local/servicecenter/cli/manage.php --preset-import=local_servicecenter_preset_ZSL.json
php local/servicecenter/cli/manage.php --preset-list | --preset-load=Standard | --preset-save=Backup
php local/servicecenter/cli/manage.php --preset-export=current --file=/tmp/backup.json
php local/servicecenter/cli/manage.php --purge-caches
```

(Ab Moodle 5.1 jeweils `public/local/servicecenter/cli/manage.php`.)

## Werte in der config.php festsetzen

```php
$CFG->forced_plugin_settings['local_servicecenter'] = [
    'enabled'     => 1,
    'colorscheme' => 'custom',
    'colorcustom' => '#fffd00',
    'feeds'       => "ZSL|https://cdn.web.zsl-server.de/rss/feed.xml",   // oder JSON
    'pages'       => "ZSL Homepage|https://www.zsl-bw.de\nKI@School|https://ki.zsl-bw.de",
    'season_mode' => 'auto',
];
```

Festgesetzte Werte sind in der Oberfläche schreibgeschützt und werden weder durch Konfigurationen noch durch die CLI geändert. Alle Namen: `php local/servicecenter/cli/manage.php --list-settings`.

## Konfigurationen

*Informationszentrum → Konfigurationen*: Konfiguration auswählen und laden, herunterladen oder löschen; aktuelle Einstellungen unter einem Namen speichern; JSON-Datei importieren. „Standard“ (Werkseinstellungen) ist fest vorhanden. Dateien (Symbol, RSS-Dateien) werden Base64-kodiert mitgespeichert oder per `"url"` referenziert und beim Laden heruntergeladen.

## Entwicklung

* JavaScript: ES-Module in `amd/src`, gebaut nach `amd/build` (nach Änderungen `grunt amd`).
* Codeprüfung: `local_codechecker` (Standards `moodle` und `moodle-extra`) ohne Fehler und Warnungen.
