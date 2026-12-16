# Information centre (local_servicecenter)

Version 0.9.1 (beta) · Moodle 4.5 – 5.3 · Author: Andreas Koch (abkoch@posteo.de) · License: GNU GPL v3 or later

[English](#english) · [Deutsch](#deutsch)

---

## English

The information centre adds an info icon to the top right of the Moodle navigation bar. It opens a compact menu with news from RSS feeds, useful links, personal settings and optional seasonal effects – independent of the theme.

### Features

| Menu entry | Description |
|---|---|
| **News** | Any number of RSS/Atom feeds (URLs) and up to 10 uploaded RSS files. Shown combined and chronological, or as a separate group per feed. The news open as an **overlay above the current page** with search, sorting (newest/oldest first, title A–Z/Z–A), source filter and paging (arrows, arrow keys, swipe). Close it with the close button, **Esc** or a click on the free area – the page underneath is visible again. `local/servicecenter/news.php` remains available as a standalone page. |
| **Pages** | Submenu with configurable links; opens on hover (click/keyboard on touch devices). |
| **Settings** | Users show or hide the small news window and choose its corner. The window can be resized and collapsed (**Esc**); its state is remembered. |
| **Season mode** | Winter (snowflakes and ice crystals, snow frame), spring, summer, autumn and an optional custom season (CSS/JS); automatic by date or fixed. Respects *prefers-reduced-motion*. |
| **Special design** | Theme-independent design via SCSS/CSS and JavaScript, switchable by users. |

Further features: colour scheme (presets, theme colour or custom colour with automatic contrast), own info icon (Font Awesome, uploaded image or image URL), saved configurations (save, load, download, import incl. files), command line tool, settings can be fixed in `config.php`, privacy API, English and German language packs.

Site administration (six tabs): **Overview** (current configuration, reachability of the feeds, main switches), **Appearance**, **News (RSS feeds)**, **Season mode**, **Defaults** and **Configuration**.

### Installation

* Moodle 4.5 / 5.0: copy the folder to `local/servicecenter`.
* Moodle 5.1 and later: copy it to `public/local/servicecenter`.

Then visit *Site administration → Notifications*. The settings are found under *Site administration → Plugins → Local plugins → Information centre*.

If the former plugin `local_info` is installed, its settings, files, saved configurations and user preferences are taken over automatically during the installation; `local_info` can be uninstalled afterwards.

### Command line

```bash
php local/servicecenter/cli/manage.php --help
php local/servicecenter/cli/manage.php --status
php local/servicecenter/cli/manage.php --enable | --disable
php local/servicecenter/cli/manage.php --season-mode=winter --season-all=on      # season mode for all users
php local/servicecenter/cli/manage.php --special-all=off --widget-all=on
php local/servicecenter/cli/manage.php --feed-add="Example|https://example.org/feed.xml" --feed-check
php local/servicecenter/cli/manage.php --feed-list | --feed-remove=1 | --feed-clear
php local/servicecenter/cli/manage.php --page-add="Title|https://example.org" | --page-list | --page-remove=2
php local/servicecenter/cli/manage.php --color=#0f6cbf | --color=green
php local/servicecenter/cli/manage.php --set=widget_items=8 | --get=season_mode | --list-settings
php local/servicecenter/cli/manage.php --preset-import=preset.json | --preset-load=Standard | --preset-save=Backup
php local/servicecenter/cli/manage.php --preset-export=current --file=/tmp/backup.json
php local/servicecenter/cli/manage.php --purge-caches
```

(From Moodle 5.1: `public/local/servicecenter/cli/manage.php`.)

### Fixing settings in config.php

```php
$CFG->forced_plugin_settings['local_servicecenter'] = [
    'menutitle'   => 'Help & information',
    'colorscheme' => 'custom',
    'colorcustom' => '#0f6cbf',
    'feeds'       => "Example news|https://example.org/feed.xml",          // or JSON
    'pages'       => "Help desk|https://example.org/help\nLibrary|https://example.org/library",
    'season_mode' => 'auto',
];
```

Fixed settings are read-only in the GUI and are changed neither by loading a configuration nor by the command line tool. All setting names: `php local/servicecenter/cli/manage.php --list-settings`.

### Configurations

*Information centre → Configurations*: choose a configuration and load, download or delete it; save the current settings under a name; import a JSON file. "Standard" (plugin defaults) is always available. Files (icon, RSS files) are stored Base64-encoded or referenced by `"url"` and downloaded when loading.

### Privacy

The plugin only stores user preferences (news window on/off, position, size, season mode and special design on/off). Guests' choices are stored in the browser only.

### Development

* JavaScript: ES modules in `amd/src`, built to `amd/build` (`grunt amd`). HTML is rendered with Mustache templates (`templates/`), also in JavaScript (`core/templates`).
* PHPUnit tests in `tests/` (feed parser, configuration, configurations manager).
* Continuous integration: GitHub Actions with [moodle-plugin-ci](https://github.com/moodlehq/moodle-plugin-ci) for Moodle 4.5 to 5.3 (`.github/workflows/ci.yml`).
* Code check: `local_codechecker` (standards `moodle` and `moodle-extra`) without errors or warnings.

### License

GNU GPL v3 or later, see [LICENSE](LICENSE).

---

## Deutsch

Das Informationszentrum fügt oben rechts in der Moodle-Menüleiste ein Informationssymbol ein. Es öffnet ein kompaktes Menü mit Nachrichten aus RSS-Feeds, nützlichen Links, persönlichen Einstellungen und optionalen saisonalen Effekten – unabhängig vom Theme.

### Funktionen

| Menüeintrag | Beschreibung |
|---|---|
| **Nachrichten** | Beliebig viele RSS-/Atom-Feeds (URLs) und bis zu 10 hochgeladene RSS-Dateien. Anzeige zusammengefasst und chronologisch oder als eigene Gruppe pro Feed. Die Nachrichten öffnen sich als **Overlay über der aktuellen Seite** mit Suche, Sortierung (neueste/älteste zuerst, Titel A–Z/Z–A), Quellenfilter und Blättern (Pfeile, Pfeiltasten, Wischen). Geschlossen wird es über das Schließen-Symbol, **Esc** oder einen Klick auf die Freifläche – die Seite darunter ist dann wieder sichtbar. `local/servicecenter/news.php` bleibt als eigenständige Seite erhalten. |
| **Seiten** | Untermenü mit frei festlegbaren Links; öffnet beim Überfahren mit der Maus (per Klick/Tastatur auf Touch-Geräten). |
| **Einstellungen** | Nutzer/innen blenden das kleine Nachrichtenfenster ein oder aus und wählen die Ecke. Das Fenster lässt sich in der Größe ändern und einklappen (**Esc**); der Zustand wird gespeichert. |
| **Saisonmodus** | Winter (Schneeflocken und Eiskristalle, Schneerahmen), Frühling, Sommer, Herbst und optional eine eigene Saison (CSS/JS); automatisch nach Datum oder fest. Berücksichtigt *prefers-reduced-motion*. |
| **Spezialdesign** | Theme-unabhängiges Design über SCSS/CSS und JavaScript, von Nutzer/innen schaltbar. |

Weitere Funktionen: Farbschema (Vorgaben, Theme-Farbe oder eigene Farbe mit automatischem Kontrast), eigenes Informationssymbol (Font Awesome, hochgeladenes Bild oder Bild-URL), gespeicherte Konfigurationen (speichern, laden, herunterladen, importieren inkl. Dateien), Kommandozeilenwerkzeug, Festsetzen von Einstellungen in der `config.php`, Datenschutz-API, Sprachpakete Deutsch und Englisch.

Website-Administration (sechs Tabs): **Übersicht** (aktuelle Konfiguration, Erreichbarkeit der Feeds, Hauptschalter), **Darstellung**, **Nachrichten (RSS-Feeds)**, **Saisonmodus**, **Standardvorgaben** und **Konfiguration**.

### Installation

* Moodle 4.5 / 5.0: Ordner nach `local/servicecenter` kopieren.
* Moodle 5.1 und neuer: nach `public/local/servicecenter` kopieren.

Danach *Website-Administration → Mitteilungen* aufrufen. Die Einstellungen befinden sich unter *Website-Administration → Plugins → Lokale Plugins → Informationszentrum*.

Ist das frühere Plugin `local_info` installiert, werden dessen Einstellungen, Dateien, gespeicherte Konfigurationen und Nutzerpräferenzen bei der Installation automatisch übernommen; `local_info` kann danach deinstalliert werden.

### Kommandozeile

Alle Befehle wie im englischen Teil, z. B.:

```bash
php local/servicecenter/cli/manage.php --status
php local/servicecenter/cli/manage.php --season-mode=winter --season-all=on      # Saisonmodus für alle Nutzer/innen
php local/servicecenter/cli/manage.php --feed-add="Beispiel|https://example.org/feed.xml" --feed-check
php local/servicecenter/cli/manage.php --preset-import=konfiguration.json
```

(Ab Moodle 5.1: `public/local/servicecenter/cli/manage.php`; Übersicht aller Optionen mit `--help`.)

### Einstellungen in der config.php festsetzen

```php
$CFG->forced_plugin_settings['local_servicecenter'] = [
    'menutitle'   => 'Hilfe & Informationen',
    'colorscheme' => 'custom',
    'colorcustom' => '#0f6cbf',
    'feeds'       => "Beispielnachrichten|https://example.org/feed.xml",   // oder JSON
    'pages'       => "Helpdesk|https://example.org/hilfe\nBibliothek|https://example.org/bibliothek",
    'season_mode' => 'auto',
];
```

Festgesetzte Werte sind in der Oberfläche schreibgeschützt und werden weder durch das Laden einer Konfiguration noch durch die Kommandozeile geändert. Alle Namen: `php local/servicecenter/cli/manage.php --list-settings`.

### Konfigurationen

*Informationszentrum → Konfigurationen*: Konfiguration auswählen und laden, herunterladen oder löschen; aktuelle Einstellungen unter einem Namen speichern; JSON-Datei importieren. „Standard“ (Werkseinstellungen) ist immer vorhanden. Dateien (Symbol, RSS-Dateien) werden Base64-kodiert gespeichert oder per `"url"` referenziert und beim Laden heruntergeladen.

### Datenschutz

Das Plugin speichert nur Nutzerpräferenzen (Nachrichtenfenster ein/aus, Position, Größe, Saisonmodus und Spezialdesign ein/aus). Die Auswahl von Gästen wird nur im Browser gespeichert.

### Entwicklung

* JavaScript: ES-Module in `amd/src`, gebaut nach `amd/build` (`grunt amd`). HTML wird mit Mustache-Templates (`templates/`) erzeugt, auch in JavaScript (`core/templates`).
* PHPUnit-Tests in `tests/` (Feed-Parser, Konfiguration, Konfigurationsverwaltung).
* Continuous Integration: GitHub Actions mit [moodle-plugin-ci](https://github.com/moodlehq/moodle-plugin-ci) für Moodle 4.5 bis 5.3 (`.github/workflows/ci.yml`).
* Codeprüfung: `local_codechecker` (Standards `moodle` und `moodle-extra`) ohne Fehler und Warnungen.

### Lizenz

GNU GPL v3 oder später, siehe [LICENSE](LICENSE).
