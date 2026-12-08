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
 * Library callbacks for local_servicecenter.
 *
 * @package    local_servicecenter
 * @author     Andreas Koch (abkoch@posteo.de)
 * @copyright  2026 Andreas Koch (abkoch@posteo.de)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_servicecenter\config;
use local_servicecenter\output\frontend;

/**
 * Renders the info menu into the navbar (top right, next to notifications / messages).
 *
 * @param renderer_base $renderer
 * @return string
 */
function local_servicecenter_render_navbar_output(\renderer_base $renderer) {
    try {
        if (!frontend::should_output()) {
            return '';
        }
        $context = frontend::navbar_context();
        if ($context === null) {
            return '';
        }
        return $renderer->render_from_template('local_servicecenter/navbar', $context);
    } catch (\Throwable $e) {
        debugging('local_servicecenter: ' . $e->getMessage(), DEBUG_DEVELOPER);
        return '';
    }
}

/**
 * Serves the plugin files (info icon).
 *
 * @param stdClass $course
 * @param stdClass $cm
 * @param context $context
 * @param string $filearea
 * @param array $args
 * @param bool $forcedownload
 * @param array $options
 * @return bool
 */
function local_servicecenter_pluginfile($course, $cm, $context, $filearea, $args, $forcedownload, array $options = []) {
    if ($context->contextlevel != CONTEXT_SYSTEM || $filearea !== 'iconfile') {
        return false;
    }
    array_shift($args); // Revision.
    $filename = array_pop($args);
    $filepath = $args ? '/' . implode('/', $args) . '/' : '/';
    $fs = get_file_storage();
    $file = $fs->get_file($context->id, 'local_servicecenter', $filearea, 0, $filepath, $filename);
    if (!$file || $file->is_directory()) {
        return false;
    }
    send_stored_file($file, YEARSECS, 0, false, $options);
}

/**
 * User preferences of the plugin (allowed to be set via core_user_set_user_preferences).
 *
 * @return array
 */
function local_servicecenter_user_preferences() {
    $own = [core_user::class, 'is_current_user'];
    return [
        config::PREF_WIDGET => [
            'type' => PARAM_INT, 'null' => NULL_NOT_ALLOWED, 'default' => 0, 'choices' => [0, 1],
            'permissioncallback' => $own,
        ],
        config::PREF_WIDGET_POS => [
            'type' => PARAM_ALPHAEXT, 'null' => NULL_NOT_ALLOWED, 'default' => 'bottom-left',
            'choices' => config::POSITIONS, 'permissioncallback' => $own,
        ],
        config::PREF_WIDGET_STATE => [
            'type' => PARAM_SEQUENCE, 'null' => NULL_ALLOWED, 'default' => null, 'permissioncallback' => $own,
        ],
        config::PREF_SEASON => [
            'type' => PARAM_INT, 'null' => NULL_NOT_ALLOWED, 'default' => 0, 'choices' => [0, 1],
            'permissioncallback' => $own,
        ],
        config::PREF_SPECIAL => [
            'type' => PARAM_INT, 'null' => NULL_NOT_ALLOWED, 'default' => 0, 'choices' => [0, 1],
            'permissioncallback' => $own,
        ],
    ];
}

/**
 * Settings updated: purge caches.
 */
function local_servicecenter_settings_updated() {
    \local_servicecenter\preset_manager::purge_caches();
}
