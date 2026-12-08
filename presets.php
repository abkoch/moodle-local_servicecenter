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
 * Configurations: choose from a list, load, download, delete, save the current settings, import a file.
 *
 * @package    local_servicecenter
 * @author     Andreas Koch (abkoch@posteo.de)
 * @copyright  2026 Andreas Koch (abkoch@posteo.de)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');

use core\output\notification;
use local_servicecenter\preset_manager;

admin_externalpage_setup('local_servicecenter_presets');

$baseurl = new moodle_url('/local/servicecenter/presets.php');
$PAGE->set_url($baseurl);
$PAGE->set_title(get_string('presets', 'local_servicecenter'));
$PAGE->set_heading(get_string('pluginname', 'local_servicecenter'));

$action = optional_param('action', '', PARAM_ALPHA);
$id = optional_param('id', 0, PARAM_INT);

if ($action !== '') {
    require_sesskey();
    try {
        switch ($action) {
            case 'load':
                $name = preset_manager::get_name($id);
                $result = preset_manager::apply(preset_manager::get_preset($id));
                $message = get_string('preset_loaded', 'local_servicecenter', format_string($name));
                if ($result['skipped']) {
                    $message .= '<br>' . get_string('preset_skipped', 'local_servicecenter', implode(', ', $result['skipped']));
                }
                foreach ($result['warnings'] as $warning) {
                    $message .= '<br>' . $warning;
                }
                $type = $result['warnings'] ? notification::NOTIFY_WARNING : notification::NOTIFY_SUCCESS;
                redirect($baseurl, $message, null, $type);
                break;

            case 'export':
                if ($id === -1) {
                    $data = preset_manager::export_current(get_string('preset_current', 'local_servicecenter'));
                    $filename = 'local_servicecenter_' . date('Ymd-His');
                } else {
                    $data = preset_manager::get_preset($id);
                    $data['exported'] = date('c');
                    $filename = 'local_servicecenter_' . clean_filename($data['name']);
                }
                $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                send_file($json, $filename . '.json', 0, 0, true, true, 'application/json');
                break;

            case 'delete':
                $name = preset_manager::get_name($id);
                preset_manager::delete($id);
                $message = get_string('preset_deleted', 'local_servicecenter', format_string($name));
                redirect($baseurl, $message, null, notification::NOTIFY_SUCCESS);
                break;

            case 'save':
                $name = trim(required_param('name', PARAM_TEXT));
                preset_manager::save_current($name);
                redirect($baseurl, get_string('preset_saved', 'local_servicecenter', s($name)), null, notification::NOTIFY_SUCCESS);
                break;

            case 'import':
                $upload = $_FILES['presetfile'] ?? null;
                if (empty($upload['tmp_name']) || !is_uploaded_file($upload['tmp_name'])) {
                    throw new moodle_exception('preset_nofile', 'local_servicecenter');
                }
                $preset = preset_manager::decode((string)file_get_contents($upload['tmp_name']));
                $name = trim((string)($preset['name'] ?? ''));
                if ($name === '' || core_text::strtolower($name) === core_text::strtolower(preset_manager::STANDARD)) {
                    $name = pathinfo(clean_param($upload['name'], PARAM_FILE), PATHINFO_FILENAME);
                }
                $newid = preset_manager::store($preset, $name);
                $message = get_string('preset_imported', 'local_servicecenter', s($name));
                $type = notification::NOTIFY_SUCCESS;
                if (optional_param('apply', 0, PARAM_BOOL)) {
                    $result = preset_manager::apply(preset_manager::get_preset($newid));
                    $message .= ' ' . get_string('preset_loaded', 'local_servicecenter', s($name));
                    foreach ($result['warnings'] as $warning) {
                        $message .= '<br>' . $warning;
                        $type = notification::NOTIFY_WARNING;
                    }
                }
                redirect($baseurl, $message, null, $type);
                break;
        }
    } catch (moodle_exception $e) {
        redirect($baseurl, $e->getMessage(), null, notification::NOTIFY_ERROR);
    }
}

$presets = [];
foreach (preset_manager::list_presets() as $preset) {
    $time = $preset->timemodified ? userdate($preset->timemodified, get_string('strftimedatetimeshort', 'langconfig')) : '';
    $presets[] = [
        'id' => (int)$preset->id,
        'name' => format_string($preset->name),
        'label' => $preset->id ? format_string($preset->name) . ($time ? ' (' . $time . ')' : '')
            : get_string('preset_standard_label', 'local_servicecenter'),
        'standard' => (int)$preset->id === 0,
    ];
}
$forced = \local_servicecenter\config::get_forced();

echo $OUTPUT->header();
echo $OUTPUT->render_from_template('local_servicecenter/presets', [
    'action' => $baseurl->out(false),
    'sesskey' => sesskey(),
    'presets' => $presets,
    'settingsurl' => (new moodle_url('/admin/settings.php', ['section' => 'local_servicecenter']))->out(false),
    'hasforced' => !empty($forced),
    'forced' => implode(', ', $forced),
]);
$PAGE->requires->js_call_amd('local_servicecenter/admin_presets', 'init');
echo $OUTPUT->footer();
