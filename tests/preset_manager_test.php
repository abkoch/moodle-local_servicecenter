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

namespace local_servicecenter;

/**
 * Tests of the configuration manager.
 *
 * @package    local_servicecenter
 * @category   test
 * @author     Andreas Koch (abkoch@posteo.de)
 * @copyright  2026 Andreas Koch (abkoch@posteo.de)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_servicecenter\preset_manager
 */
final class preset_manager_test extends \advanced_testcase {
    /**
     * Save, list, load and delete.
     */
    public function test_save_and_apply(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        set_config('menutitle', 'First', 'local_servicecenter');
        $id = preset_manager::save_current('Backup');
        $this->assertSame($id, preset_manager::find_by_name('backup'));
        $this->assertSame(0, preset_manager::find_by_name('Standard'));
        $this->assertCount(2, preset_manager::list_presets());

        set_config('menutitle', 'Second', 'local_servicecenter');
        $result = preset_manager::apply(preset_manager::get_preset($id));
        $this->assertSame([], $result['skipped']);
        $this->assertSame('First', get_config('local_servicecenter', 'menutitle'));

        preset_manager::apply(preset_manager::get_preset(0));
        $this->assertSame('', get_config('local_servicecenter', 'menutitle'));

        preset_manager::delete($id);
        $this->assertNull(preset_manager::find_by_name('Backup'));
    }

    /**
     * The name "Standard" is reserved.
     */
    public function test_reserved_name(): void {
        $this->resetAfterTest();
        $this->expectException(\moodle_exception::class);
        preset_manager::save_current('standard');
    }

    /**
     * Files are exported and imported with the configuration.
     */
    public function test_files_roundtrip(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $context = \context_system::instance();
        $fs = get_file_storage();
        $fs->create_file_from_string([
            'contextid' => $context->id,
            'component' => 'local_servicecenter',
            'filearea' => 'iconfile',
            'itemid' => 0,
            'filepath' => '/',
            'filename' => 'logo.png',
        ], 'PNGDATA');
        $export = preset_manager::export_current('Export');
        $this->assertSame('logo.png', $export['files']['iconfile'][0]['filename']);

        $fs->delete_area_files($context->id, 'local_servicecenter', 'iconfile');
        $data = preset_manager::decode(json_encode($export));
        preset_manager::apply($data);
        $files = config::get_stored_files('iconfile');
        $this->assertCount(1, $files);
        $this->assertSame('PNGDATA', $files[0]->get_content());
        $this->assertSame('/logo.png', get_config('local_servicecenter', 'iconfile'));
    }

    /**
     * Configurations of the former plugin local_info (version 1 format) are converted.
     */
    public function test_decode_old_format(): void {
        $json = json_encode([
            'format' => 'local_info_preset',
            'version' => 1,
            'name' => 'Old',
            'settings' => ['rss_url' => 'https://example.org/feed.xml', 'menutitle' => 'Old title'],
            'files' => ['iconfile' => ['filename' => 'a.png', 'content' => base64_encode('x')]],
        ]);
        $data = preset_manager::decode($json);
        $this->assertSame(preset_manager::FORMAT, $data['format']);
        $this->assertSame([['title' => '', 'url' => 'https://example.org/feed.xml']], $data['settings']['feeds']);
        $this->assertArrayNotHasKey('rss_url', $data['settings']);
        $this->assertSame('a.png', $data['files']['iconfile'][0]['filename']);
    }

    /**
     * Invalid files are rejected.
     */
    public function test_decode_invalid(): void {
        $this->expectException(\moodle_exception::class);
        preset_manager::decode('{"format":"something"}');
    }

    /**
     * Settings fixed in config.php are not changed.
     */
    public function test_forced_settings_are_skipped(): void {
        global $CFG;
        $this->resetAfterTest();
        $CFG->forced_plugin_settings['local_servicecenter'] = ['menutitle' => 'Fixed'];
        $result = preset_manager::apply(preset_manager::standard());
        $this->assertContains('menutitle', $result['skipped']);
        $this->assertSame('Fixed', get_config('local_servicecenter', 'menutitle'));
    }
}
