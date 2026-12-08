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
 * Installation: takes over settings, files, configurations and user preferences of the former plugin local_info.
 *
 * @package    local_servicecenter
 * @author     Andreas Koch (abkoch@posteo.de)
 * @copyright  2026 Andreas Koch (abkoch@posteo.de)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Takes over the data of local_info (if it was installed before).
 *
 * @return bool
 */
function xmldb_local_servicecenter_install() {
    global $DB;

    $old = (array)get_config('local_info');
    unset($old['version']);
    if (!$old) {
        return true;
    }

    // Settings (legacy single RSS URL of the very first version becomes the feed list).
    $defaults = \local_servicecenter\config::defaults();
    foreach ($old as $name => $value) {
        if (array_key_exists($name, $defaults) || in_array($name, ['iconfile', 'rssfiles'], true)) {
            set_config($name, $value, 'local_servicecenter');
        }
    }
    if (!empty($old['rss_url']) && (empty($old['feeds']) || $old['feeds'] === '[]')) {
        $feeds = json_encode([['title' => '', 'url' => $old['rss_url']]], JSON_UNESCAPED_SLASHES);
        set_config('feeds', $feeds, 'local_servicecenter');
    }

    // Files.
    $context = context_system::instance();
    $fs = get_file_storage();
    foreach (['iconfile' => 'iconfile', 'rssfiles' => 'rssfiles', 'rssfile' => 'rssfiles'] as $oldarea => $newarea) {
        foreach ($fs->get_area_files($context->id, 'local_info', $oldarea, 0, 'id', false) as $file) {
            if (!$fs->file_exists($context->id, 'local_servicecenter', $newarea, 0, '/', $file->get_filename())) {
                $fs->create_file_from_storedfile(['component' => 'local_servicecenter', 'filearea' => $newarea], $file);
            }
        }
    }

    // Saved configurations.
    if ($DB->get_manager()->table_exists('local_info_presets')) {
        foreach ($DB->get_records('local_info_presets') as $record) {
            unset($record->id);
            $record->data = str_replace('"local_info_preset"', '"local_servicecenter_preset"', $record->data);
            if (!$DB->record_exists('local_servicecenter_presets', ['name' => $record->name])) {
                $DB->insert_record('local_servicecenter_presets', $record);
            }
        }
    }

    // User preferences.
    foreach (['widget', 'widget_pos', 'widget_state', 'season', 'special'] as $pref) {
        if (!$DB->record_exists('user_preferences', ['name' => 'local_servicecenter_' . $pref])) {
            $DB->set_field('user_preferences', 'name', 'local_servicecenter_' . $pref, ['name' => 'local_info_' . $pref]);
        }
    }
    return true;
}
