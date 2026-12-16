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
 * Tests of the configuration helper.
 *
 * @package    local_servicecenter
 * @category   test
 * @author     Andreas Koch (abkoch@posteo.de)
 * @copyright  2026 Andreas Koch (abkoch@posteo.de)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_servicecenter\config
 */
final class config_test extends \advanced_testcase {
    /**
     * Link lists as JSON, as lines and as array.
     */
    public function test_decode_links(): void {
        $expected = [
            ['title' => 'Help', 'url' => 'https://example.org/help'],
            ['title' => '', 'url' => 'https://example.org/feed.xml'],
        ];
        $this->assertSame($expected, config::decode_links(json_encode($expected)));
        $this->assertSame($expected, config::decode_links("Help|https://example.org/help\nhttps://example.org/feed.xml"));
        $this->assertSame($expected, config::decode_links($expected));
        $this->assertSame([], config::decode_links('[{"title":"x","url":"not a url"}]'));
        $this->assertSame($expected, config::decode_links(config::encode_links($expected)));
    }

    /**
     * Pages need a title.
     */
    public function test_get_pages(): void {
        $this->resetAfterTest();
        set_config('pages', "Help|https://example.org/help\nhttps://example.org/notitle", 'local_servicecenter');
        $this->assertSame([['title' => 'Help', 'url' => 'https://example.org/help']], config::get_pages());
    }

    /**
     * Colour normalisation.
     */
    public function test_normalise_color(): void {
        $this->assertSame('#ffcc00', config::normalise_color('#FC0'));
        $this->assertSame('#fffc00', config::normalise_color('fffc00'));
        $this->assertNull(config::normalise_color('yellow'));
    }

    /**
     * Readable colours are calculated for light and dark accent colours.
     */
    public function test_get_colors(): void {
        $this->resetAfterTest();
        set_config('colorscheme', 'custom', 'local_servicecenter');
        set_config('colorcustom', '#fffc00', 'local_servicecenter');
        $colors = config::get_colors();
        $this->assertSame('#fffc00', $colors['accent']);
        $this->assertSame('#1d2125', $colors['onaccent']);
        $this->assertNotSame('#fffc00', $colors['text']);

        set_config('colorscheme', 'blue', 'local_servicecenter');
        $colors = config::get_colors();
        $this->assertSame('#0f6cbf', $colors['accent']);
        $this->assertSame('#ffffff', $colors['onaccent']);
        $this->assertStringContainsString('html:root{--li-accent:#0f6cbf;', config::get_color_css());
    }

    /**
     * Season selection.
     */
    public function test_get_active_season(): void {
        $this->resetAfterTest();
        $this->setTimezone('UTC');
        set_config('season_mode', 'off', 'local_servicecenter');
        $this->assertNull(config::get_active_season());

        set_config('season_mode', 'summer', 'local_servicecenter');
        $this->assertSame('summer', config::get_active_season());

        set_config('season_mode', 'auto', 'local_servicecenter');
        $this->assertSame('winter', config::get_active_season(gmmktime(12, 0, 0, 1, 15, 2027)));
        $this->assertSame('spring', config::get_active_season(gmmktime(12, 0, 0, 4, 15, 2027)));
        $this->assertSame('summer', config::get_active_season(gmmktime(12, 0, 0, 7, 15, 2027)));
        $this->assertSame('autumn', config::get_active_season(gmmktime(12, 0, 0, 10, 15, 2027)));

        // Custom season across the turn of the year.
        set_config('season_custom_css', 'body { color: red; }', 'local_servicecenter');
        set_config('season_custom_start', '12-20', 'local_servicecenter');
        set_config('season_custom_end', '01-06', 'local_servicecenter');
        $this->assertSame('custom', config::get_active_season(gmmktime(12, 0, 0, 12, 24, 2026)));
        $this->assertSame('custom', config::get_active_season(gmmktime(12, 0, 0, 1, 2, 2027)));
        $this->assertSame('winter', config::get_active_season(gmmktime(12, 0, 0, 1, 20, 2027)));
    }

    /**
     * Settings fixed in config.php.
     */
    public function test_is_forced(): void {
        global $CFG;
        $this->resetAfterTest();
        $this->assertFalse(config::is_forced('menutitle'));
        $CFG->forced_plugin_settings['local_servicecenter'] = ['menutitle' => 'Fixed'];
        $this->assertTrue(config::is_forced('menutitle'));
        $this->assertContains('menutitle', config::get_forced());
    }
}
