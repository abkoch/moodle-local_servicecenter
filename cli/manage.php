<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * Command line control of the information centre.
 *
 * @package    local_servicecenter
 * @author     Andreas Koch (abkoch@posteo.de)
 * @copyright  2026 Andreas Koch (abkoch@posteo.de)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('CLI_SCRIPT', true);

require(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/clilib.php');

use local_servicecenter\config;
use local_servicecenter\feed;
use local_servicecenter\preset_manager;

[$options, $unrecognised] = cli_get_params([
    'help' => false,
    'status' => false,
    'enable' => false,
    'disable' => false,
    'season-mode' => null,
    'season-all' => null,
    'special-all' => null,
    'widget-mode' => null,
    'widget-all' => null,
    'feed-list' => false,
    'feed-add' => null,
    'feed-remove' => null,
    'feed-clear' => false,
    'feed-check' => false,
    'page-list' => false,
    'page-add' => null,
    'page-remove' => null,
    'color' => null,
    'set' => null,
    'get' => null,
    'list-settings' => false,
    'preset-list' => false,
    'preset-load' => null,
    'preset-save' => null,
    'preset-import' => null,
    'preset-export' => null,
    'file' => null,
    'purge-caches' => false,
], [
    'h' => 'help',
    's' => 'status',
]);

if ($unrecognised) {
    cli_error(get_string('cliunknowoption', 'admin', implode("\n  ", $unrecognised)));
}

$help = <<<EOT
Information centre (local_servicecenter) - command line control.

Options:
  -h, --help                 Print this help.
  -s, --status               Show the current configuration.
      --enable / --disable   Switch the information centre on or off.
      --season-mode=MODE     off | auto | winter | spring | summer | autumn | custom
      --season-all=on|off    Switch the season mode on/off for ALL users (sets the default and resets
                             the personal choice of all users).
      --special-all=on|off   Same for the special design.
      --widget-mode=MODE     user | always | never (news window).
      --widget-all=on|off    Show/hide the news window for ALL users (mode "user").
      --feed-list            List the RSS feed URLs.
      --feed-add="Title|URL" Add an RSS feed (title optional: --feed-add=URL).
      --feed-remove=N|URL    Remove a feed by number (see --feed-list) or URL.
      --feed-clear           Remove all feed URLs.
      --feed-check           Check the reachability of all feed URLs.
      --page-list            List the pages.
      --page-add="Title|URL" Add a page.
      --page-remove=N|URL    Remove a page by number or URL.
      --color=SCHEME|#HEX    Colour scheme (blue, teal, green, yellow, orange, red, pink, purple, slate, theme)
                             or a custom colour, e.g. --color=#fffd00
      --set=NAME=VALUE       Set any setting, e.g. --set=widget_items=8
      --get=NAME             Show a setting.
      --list-settings        List all settings with their current value.
      --preset-list          List the saved configurations.
      --preset-load=NAME     Load a configuration ("Standard" = plugin defaults).
      --preset-save=NAME     Save the current settings as configuration.
      --preset-import=FILE   Import a configuration file (JSON) and load it.
      --preset-export=NAME   Export a configuration ("current" = current settings) to --file (default: stdout).
      --file=PATH            Target file for --preset-export.
      --purge-caches         Purge the feed and CSS caches.

Settings fixed in config.php cannot be changed.

Examples:
  php local/servicecenter/cli/manage.php --status
  php local/servicecenter/cli/manage.php --season-mode=winter --season-all=on
  php local/servicecenter/cli/manage.php --feed-add="ZSL|https://cdn.web.zsl-server.de/rss/feed.xml" --feed-check
  php local/servicecenter/cli/manage.php --preset-import=/tmp/local_servicecenter_preset_ZSL.json

EOT;

$actions = array_filter($options, function ($value, $key) {
    return $key !== 'file' && $value !== null && $value !== false;
}, ARRAY_FILTER_USE_BOTH);
if (!empty($options['help']) || !$actions) {
    echo $help;
    exit(0);
}

/**
 * Sets a setting unless it is forced in config.php.
 *
 * @param string $name
 * @param mixed $value
 */
function local_servicecenter_cli_set(string $name, $value): void {
    if (config::is_forced($name)) {
        cli_problem("'{$name}' is fixed in config.php and was not changed.");
        return;
    }
    set_config($name, (string)$value, 'local_servicecenter');
    cli_writeln("{$name} = " . (string)$value);
}

/**
 * Parses on/off.
 *
 * @param string $value
 * @return int
 */
function local_servicecenter_cli_bool(string $value): int {
    $value = strtolower(trim($value));
    if (in_array($value, ['1', 'on', 'yes', 'true', 'ein', 'an'], true)) {
        return 1;
    }
    if (in_array($value, ['0', 'off', 'no', 'false', 'aus'], true)) {
        return 0;
    }
    cli_error("Invalid value '{$value}', use on or off.");
    return 0;
}

/**
 * Sets a boolean preference default for all users and removes the personal choices.
 *
 * @param string $setting Setting holding the default.
 * @param string $pref Preference name.
 * @param int $value
 */
function local_servicecenter_cli_all_users(string $setting, string $pref, int $value): void {
    global $DB;
    local_servicecenter_cli_set($setting, $value);
    $userids = $DB->get_fieldset_select('user_preferences', 'DISTINCT userid', 'name = ?', [$pref]);
    $DB->delete_records('user_preferences', ['name' => $pref]);
    foreach ($userids as $userid) {
        mark_user_preferences_changed($userid);
    }
    cli_writeln('Personal choices reset: ' . count($userids));
}

/**
 * Finds a link in a list by number (1-based) or URL.
 *
 * @param array $links
 * @param string $needle
 * @return int|null Index.
 */
function local_servicecenter_cli_find(array $links, string $needle): ?int {
    if (ctype_digit($needle) && isset($links[(int)$needle - 1])) {
        return (int)$needle - 1;
    }
    foreach ($links as $index => $link) {
        if ($link['url'] === $needle || $link['title'] === $needle) {
            return $index;
        }
    }
    return null;
}

/**
 * Parses "Title|URL" or "URL".
 *
 * @param string $value
 * @return array
 */
function local_servicecenter_cli_link(string $value): array {
    $parts = array_map('trim', explode('|', $value, 2));
    $link = count($parts) === 2 ? ['title' => $parts[0], 'url' => $parts[1]] : ['title' => '', 'url' => $parts[0]];
    $link['url'] = clean_param($link['url'], PARAM_URL);
    if ($link['url'] === '') {
        cli_error("Invalid URL in '{$value}'.");
    }
    return $link;
}

/**
 * Prints a list of links.
 *
 * @param array $links
 */
function local_servicecenter_cli_print_links(array $links): void {
    if (!$links) {
        cli_writeln('  (none)');
    }
    foreach ($links as $index => $link) {
        cli_writeln(sprintf('  %2d. %s%s', $index + 1, $link['title'] !== '' ? $link['title'] . ' - ' : '', $link['url']));
    }
}

$defaults = config::defaults();

if ($options['enable']) {
    local_servicecenter_cli_set('enabled', 1);
}
if ($options['disable']) {
    local_servicecenter_cli_set('enabled', 0);
}
if ($options['season-mode'] !== null) {
    if (!in_array($options['season-mode'], config::SEASON_MODES, true)) {
        cli_error('Invalid season mode. Allowed: ' . implode(', ', config::SEASON_MODES));
    }
    local_servicecenter_cli_set('season_mode', $options['season-mode']);
}
if ($options['season-all'] !== null) {
    local_servicecenter_cli_all_users('season_default', config::PREF_SEASON, local_servicecenter_cli_bool($options['season-all']));
}
if ($options['special-all'] !== null) {
    $value = local_servicecenter_cli_bool($options['special-all']);
    local_servicecenter_cli_all_users('special_default', config::PREF_SPECIAL, $value);
}
if ($options['widget-mode'] !== null) {
    if (!in_array($options['widget-mode'], config::WIDGET_MODES, true)) {
        cli_error('Invalid widget mode. Allowed: ' . implode(', ', config::WIDGET_MODES));
    }
    local_servicecenter_cli_set('widget_mode', $options['widget-mode']);
}
if ($options['widget-all'] !== null) {
    local_servicecenter_cli_all_users('widget_default', config::PREF_WIDGET, local_servicecenter_cli_bool($options['widget-all']));
}

// Feeds and pages.
foreach (['feed' => 'feeds', 'page' => 'pages'] as $prefix => $setting) {
    $links = config::decode_links(config::get($setting));
    $changed = false;
    if ($options[$prefix . '-add'] !== null) {
        $link = local_servicecenter_cli_link($options[$prefix . '-add']);
        if ($prefix === 'page' && $link['title'] === '') {
            cli_error('Pages need a title: --page-add="Title|URL"');
        }
        $links[] = $link;
        $changed = true;
    }
    if ($options[$prefix . '-remove'] !== null) {
        $index = local_servicecenter_cli_find($links, $options[$prefix . '-remove']);
        if ($index === null) {
            cli_error('Entry not found: ' . $options[$prefix . '-remove']);
        }
        array_splice($links, $index, 1);
        $changed = true;
    }
    if ($prefix === 'feed' && $options['feed-clear']) {
        $links = [];
        $changed = true;
    }
    if ($changed) {
        local_servicecenter_cli_set($setting, config::encode_links($links));
        feed::purge();
    }
    if ($options[$prefix . '-list']) {
        cli_heading(get_string($setting === 'feeds' ? 'feeds' : 'pages', 'local_servicecenter'));
        local_servicecenter_cli_print_links(config::decode_links(config::get($setting)));
    }
}

if ($options['color'] !== null) {
    $color = trim($options['color']);
    if (array_key_exists($color, config::COLORSCHEMES) && $color !== 'custom') {
        local_servicecenter_cli_set('colorscheme', $color);
    } else if ($hex = config::normalise_color($color)) {
        local_servicecenter_cli_set('colorscheme', 'custom');
        local_servicecenter_cli_set('colorcustom', $hex);
    } else {
        cli_error('Invalid colour scheme or colour.');
    }
}

if ($options['set'] !== null) {
    $parts = explode('=', $options['set'], 2);
    if (count($parts) !== 2 || !array_key_exists($parts[0], $defaults)) {
        cli_error('Use --set=NAME=VALUE with a valid setting name (see --list-settings).');
    }
    local_servicecenter_cli_set($parts[0], $parts[1]);
    preset_manager::purge_caches();
}

if ($options['get'] !== null) {
    if (!array_key_exists($options['get'], $defaults)) {
        cli_error('Unknown setting: ' . $options['get']);
    }
    cli_writeln((string)config::get($options['get']));
}

if ($options['list-settings']) {
    foreach (array_keys($defaults) as $name) {
        $value = str_replace(["\r", "\n"], ' ', (string)config::get($name));
        $value = core_text::strlen($value) > 70 ? core_text::substr($value, 0, 67) . '...' : $value;
        cli_writeln(sprintf('%-22s %s%s', $name, $value, config::is_forced($name) ? '   [config.php]' : ''));
    }
}

// Configurations.
if ($options['preset-list']) {
    cli_heading(get_string('presets', 'local_servicecenter'));
    foreach (preset_manager::list_presets() as $preset) {
        $time = $preset->timemodified ? userdate($preset->timemodified, '%Y-%m-%d %H:%M') : '';
        cli_writeln(sprintf('  %-30s %s', $preset->name, $time));
    }
}
if ($options['preset-save'] !== null) {
    preset_manager::save_current($options['preset-save']);
    cli_writeln(get_string('preset_saved', 'local_servicecenter', $options['preset-save']));
}
if ($options['preset-import'] !== null) {
    $path = $options['preset-import'];
    if (!is_readable($path)) {
        cli_error("File not readable: {$path}");
    }
    $preset = preset_manager::decode((string)file_get_contents($path));
    $name = trim((string)($preset['name'] ?? '')) ?: pathinfo($path, PATHINFO_FILENAME);
    $id = preset_manager::store($preset, $name);
    cli_writeln(get_string('preset_imported', 'local_servicecenter', $name));
    $options['preset-load'] = $options['preset-load'] ?? $name;
}
if ($options['preset-load'] !== null) {
    $id = preset_manager::find_by_name($options['preset-load']);
    if ($id === null) {
        cli_error('Configuration not found: ' . $options['preset-load']);
    }
    $result = preset_manager::apply(preset_manager::get_preset($id));
    cli_writeln(get_string('preset_loaded', 'local_servicecenter', preset_manager::get_name($id)));
    if ($result['skipped']) {
        cli_writeln(get_string('preset_skipped', 'local_servicecenter', implode(', ', $result['skipped'])));
    }
    foreach ($result['warnings'] as $warning) {
        cli_problem(html_to_text($warning, 0, false));
    }
}
if ($options['preset-export'] !== null) {
    if ($options['preset-export'] === 'current') {
        $data = preset_manager::export_current('current');
    } else {
        $id = preset_manager::find_by_name($options['preset-export']);
        if ($id === null) {
            cli_error('Configuration not found: ' . $options['preset-export']);
        }
        $data = preset_manager::get_preset($id);
    }
    $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n";
    if ($options['file']) {
        file_put_contents($options['file'], $json);
        cli_writeln('Written: ' . $options['file']);
    } else {
        echo $json;
    }
}

if ($options['purge-caches']) {
    preset_manager::purge_caches();
    cli_writeln('Caches purged.');
}

if ($options['feed-check']) {
    cli_heading(get_string('overview_feedcheck', 'local_servicecenter'));
    foreach (config::get_feed_urls() as $index => $feedurl) {
        $result = feed::check_url($feedurl['url']);
        $state = $result['ok'] ? 'OK   ' : 'ERROR';
        $detail = $result['ok'] ? $result['items'] . ' items' : $result['message'];
        $line = sprintf('  %2d. [%s] HTTP %3d %5d ms  ', $index + 1, $state, $result['status'], $result['duration']);
        cli_writeln($line . $feedurl['url'] . '  (' . $detail . ')');
    }
    foreach (config::get_stored_files('rssfiles') as $file) {
        $parsed = feed::parse($file->get_content());
        $state = $parsed['error'] === null ? 'OK   ' : 'ERROR';
        cli_writeln(sprintf('      [%s] file  %s  (%d items)', $state, $file->get_filename(), count($parsed['items'])));
    }
}

if ($options['status']) {
    $colors = config::get_colors();
    $season = config::get_active_season();
    cli_heading(get_string('pluginname', 'local_servicecenter'));
    $rows = [
        'enabled' => config::get('enabled') ? 'on' : 'off',
        'guests' => config::get('showguests') ? 'on' : 'off',
        'colour scheme' => $colors['scheme'] . ' (' . $colors['accent'] . ')',
        'feeds' => count(config::get_feed_urls()) . ' URL(s), ' . count(config::get_stored_files('rssfiles')) . ' file(s), '
            . config::get('news_display') . ', ' . config::get('news_sort'),
        'pages' => (string)count(config::get_pages()),
        'news window' => config::get('widget_mode') . ', default ' . (config::get('widget_default') ? 'on' : 'off'),
        'season' => config::get('season_mode') . ($season ? ' -> ' . $season : '') . ', default ' .
            (config::get('season_default') ? 'on' : 'off'),
        'special design' => (config::has_special_design() ? 'configured' : 'not configured') . ', default ' .
            (config::get('special_default') ? 'on' : 'off'),
        'fixed in config.php' => implode(', ', config::get_forced()) ?: '-',
    ];
    foreach ($rows as $label => $value) {
        cli_writeln(sprintf('  %-22s %s', $label . ':', $value));
    }
}

exit(0);
