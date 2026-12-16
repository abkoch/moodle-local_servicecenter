# Changes

## 0.9.1 (2026-12-16)

* Added the LICENSE file (GNU GPL v3).
* Fixed: on Moodle 5.3 the settings page showed "Undefined property: ...setting_code::$rows". The code editor setting now keeps the number of rows in its own property.
* The news window, the news overlay and the settings dialog are rendered with Mustache templates via `core/templates` instead of HTML strings.
* Added GitHub Actions (moodle-plugin-ci) for Moodle 4.5 to 5.3 and PHPUnit tests.

## 0.9 (2026-12-08)

* First public release (beta).
