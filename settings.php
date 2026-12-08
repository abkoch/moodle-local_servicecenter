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
 * Admin settings (tabbed).
 *
 * Every setting can be fixed in config.php, e.g.
 *   $CFG->forced_plugin_settings['local_servicecenter'] = ['enabled' => 1, 'show_special' => 0];
 *
 * @package    local_servicecenter
 * @author     Andreas Koch (abkoch@posteo.de)
 * @copyright  2026 Andreas Koch (abkoch@posteo.de)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

use local_servicecenter\config;

if ($hassiteconfig) {
    $str = function (string $key, $a = null) {
        return get_string($key, 'local_servicecenter', $a);
    };
    $d = config::defaults();
    $cb = 'local_servicecenter_settings_updated';

    $ADMIN->add('localplugins', new admin_category('local_servicecenter_category', $str('pluginname')));
    $settings = new \local_servicecenter\admin\settings_tabs('local_servicecenter', $str('settings_page'));

    if ($ADMIN->fulltree) {
        require_once($CFG->dirroot . '/local/servicecenter/lib.php');

        // Helpers.
        $checkbox = function (string $name) use ($str, $d) {
            return new admin_setting_configcheckbox('local_servicecenter/' . $name, $str($name), $str($name . '_desc'), $d[$name]);
        };
        $select = function (string $name, array $options) use ($str, $d) {
            $full = 'local_servicecenter/' . $name;
            return new admin_setting_configselect($full, $str($name), $str($name . '_desc'), $d[$name], $options);
        };
        $text = function (string $name, $type = PARAM_TEXT, int $size = 30) use ($str, $d) {
            $full = 'local_servicecenter/' . $name;
            return new admin_setting_configtext($full, $str($name), $str($name . '_desc'), $d[$name], $type, $size);
        };
        $heading = function (string $name, string $title = '') use ($str) {
            $full = 'local_servicecenter/' . $name;
            return new admin_setting_heading($full, $title !== '' ? $str($title) : '', $str($name . '_desc'));
        };
        $onoff = [0 => $str('off'), 1 => $str('on')];

        // Tab 1: Overview incl. the main switches.
        $tab = new admin_settingpage('local_servicecenter_overview', $str('tab_overview'));
        $tab->add(new \local_servicecenter\admin\setting_overview('local_servicecenter/overview'));
        $tab->add($heading('h_general', 'tab_general'));
        $tab->add($checkbox('enabled'));
        $tab->add($checkbox('showguests'));
        $settings->add_tab($tab, 'fa-gauge');

        // Tab 2: Appearance (colours, icon, menu entries, pages, special design).
        $tab = new admin_settingpage('local_servicecenter_appearance', $str('tab_appearance'));
        $tab->add($heading('h_colors', 'h_colors'));
        $schemes = [];
        foreach (array_keys(config::COLORSCHEMES) as $scheme) {
            $schemes[$scheme] = $str('color_' . $scheme);
        }
        $tab->add($select('colorscheme', $schemes));
        $tab->add(new admin_setting_configcolourpicker(
            'local_servicecenter/colorcustom',
            $str('colorcustom'),
            $str('colorcustom_desc'),
            $d['colorcustom']
        ));
        $tab->hide_if('local_servicecenter/colorcustom', 'local_servicecenter/colorscheme', 'neq', 'custom');

        $tab->add($heading('h_icon', 'h_icon'));
        $tab->add($text('menutitle'));
        $icons = [];
        foreach (config::ICONS as $icon) {
            $icons[$icon] = $str('icon_' . str_replace('fa-', '', $icon));
        }
        $tab->add($select('icon', $icons));
        $setting = new admin_setting_configstoredfile(
            'local_servicecenter/iconfile',
            $str('iconfile'),
            $str('iconfile_desc'),
            'iconfile',
            0,
            ['maxfiles' => 1, 'accepted_types' => ['.png', '.svg', '.webp', '.jpg', '.jpeg', '.gif']]
        );
        $setting->set_updatedcallback($cb);
        $tab->add($setting);
        $tab->add($text('iconurl', PARAM_URL));
        $tab->add($text('iconsize', PARAM_INT, 4));

        $tab->add($heading('h_menu', 'tab_menu'));
        foreach (['news', 'pages', 'settings', 'season', 'special'] as $entry) {
            $tab->add($checkbox('show_' . $entry));
        }

        $tab->add($heading('h_pages', 'tab_pages'));
        $tab->add(new \local_servicecenter\admin\setting_links(
            'local_servicecenter/pages',
            $str('pages'),
            $str('pages_desc'),
            true,
            'page_add'
        ));
        $tab->add($checkbox('pages_newwindow'));

        $tab->add($heading('h_special', 'special'));
        $tab->add($text('special_name'));
        $setting = new admin_setting_scsscode(
            'local_servicecenter/special_scss',
            $str('special_scss'),
            $str('special_scss_desc'),
            '',
            PARAM_RAW
        );
        $setting->set_updatedcallback($cb);
        $tab->add($setting);
        $tab->add(new \local_servicecenter\admin\setting_code(
            'local_servicecenter/special_js',
            $str('special_js'),
            $str('special_js_desc'),
            'js'
        ));
        $settings->add_tab($tab, 'fa-brush');

        // Tab 3: News (RSS feeds).
        $tab = new admin_settingpage('local_servicecenter_news', $str('tab_news'));
        $tab->add($heading('h_feeds', 'h_feeds'));
        $setting = new \local_servicecenter\admin\setting_links(
            'local_servicecenter/feeds',
            $str('feeds'),
            $str('feeds_desc'),
            false,
            'feed_add'
        );
        $setting->set_updatedcallback($cb);
        $tab->add($setting);
        $setting = new admin_setting_configstoredfile(
            'local_servicecenter/rssfiles',
            $str('rssfiles'),
            $str('rssfiles_desc'),
            'rssfiles',
            0,
            ['maxfiles' => 10, 'accepted_types' => ['.xml', '.rss', '.atom']]
        );
        $setting->set_updatedcallback($cb);
        $tab->add($setting);
        $tab->add($heading('h_newsdisplay', 'h_newsdisplay'));
        $tab->add($text('news_title'));
        $tab->add($select('news_display', ['merged' => $str('news_display_merged'), 'grouped' => $str('news_display_grouped')]));
        $tab->add($select('news_sort', ['newest' => $str('sort_newest'), 'oldest' => $str('sort_oldest')]));
        $setting = $text('rss_maxitems', PARAM_INT, 4);
        $setting->set_updatedcallback($cb);
        $tab->add($setting);
        $tab->add(new admin_setting_configduration(
            'local_servicecenter/rss_cachettl',
            $str('rss_cachettl'),
            $str('rss_cachettl_desc'),
            $d['rss_cachettl'],
            MINSECS
        ));
        $tab->add($heading('h_widgetcontent', 'tab_widget'));
        $tab->add($text('widget_items', PARAM_INT, 4));
        $tab->add($text('widget_interval', PARAM_INT, 4));
        $settings->add_tab($tab, 'fa-rss');

        // Tab 4: Season mode.
        $tab = new admin_settingpage('local_servicecenter_season', $str('tab_season'));
        $tab->add($heading('h_season', 'tab_season'));
        $seasonmodes = [];
        foreach (config::SEASON_MODES as $mode) {
            $seasonmodes[$mode] = in_array($mode, ['off', 'auto'], true) ? $str('season_mode_' . $mode) : $str('season_' . $mode);
        }
        $tab->add($select('season_mode', $seasonmodes));
        $tab->add($select('season_intensity', [
            'low' => $str('intensity_low'),
            'medium' => $str('intensity_medium'),
            'high' => $str('intensity_high'),
        ]));
        $tab->add($heading('h_season_custom', 'h_season_custom'));
        $tab->add($text('season_custom_name'));
        $monthday = '/^((0[1-9]|1[0-2])-(0[1-9]|[12]\d|3[01]))?$/';
        $tab->add($text('season_custom_start', $monthday, 6));
        $tab->add($text('season_custom_end', $monthday, 6));
        $tab->add(new \local_servicecenter\admin\setting_code(
            'local_servicecenter/season_custom_css',
            $str('season_custom_css'),
            $str('season_custom_css_desc'),
            'css'
        ));
        $tab->add(new \local_servicecenter\admin\setting_code(
            'local_servicecenter/season_custom_js',
            $str('season_custom_js'),
            $str('season_custom_js_desc'),
            'js'
        ));
        $settings->add_tab($tab, 'fa-snowflake');

        // Tab 5: Defaults for users.
        $tab = new admin_settingpage('local_servicecenter_defaults', $str('tab_defaults'));
        $tab->add($heading('h_defaults', 'tab_defaults'));
        $tab->add($heading('h_widget', 'tab_widget'));
        $modes = [];
        foreach (config::WIDGET_MODES as $mode) {
            $modes[$mode] = $str('widget_mode_' . $mode);
        }
        $tab->add($select('widget_mode', $modes));
        $tab->add($select('widget_default', [0 => $str('hidden'), 1 => $str('shown')]));
        $tab->hide_if('local_servicecenter/widget_default', 'local_servicecenter/widget_mode', 'neq', 'user');
        $positions = [];
        foreach (config::POSITIONS as $pos) {
            $positions[$pos] = $str('pos_' . $pos);
        }
        $tab->add($select('widget_position', $positions));
        $tab->add($text('widget_width', PARAM_INT, 5));
        $tab->add($text('widget_height', PARAM_INT, 5));
        $tab->add($heading('h_defaults_design', 'h_defaults_design'));
        $tab->add($select('season_default', $onoff));
        $tab->add($select('special_default', $onoff));
        $settings->add_tab($tab, 'fa-user-gear');

        // Tab 6: Configuration.
        $tab = new admin_settingpage('local_servicecenter_presets_tab', $str('tab_presets'));
        $tab->add(new \local_servicecenter\admin\setting_presets('local_servicecenter/presets_overview'));
        $settings->add_tab($tab, 'fa-floppy-disk');
    }

    $ADMIN->add('local_servicecenter_category', $settings);
    $ADMIN->add('local_servicecenter_category', new admin_externalpage(
        'local_servicecenter_presets',
        $str('presets'),
        new moodle_url('/local/servicecenter/presets.php'),
        'moodle/site:config'
    ));
    $settings = null;
}
