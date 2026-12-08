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

namespace local_servicecenter\output;

use local_servicecenter\config;
use local_servicecenter\feed;
use local_servicecenter\preset_manager;

/**
 * Data of the admin overview (first settings tab).
 *
 * @package    local_servicecenter
 * @author     Andreas Koch (abkoch@posteo.de)
 * @copyright  2026 Andreas Koch (abkoch@posteo.de)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class overview {
    /**
     * Shortcut for plugin strings.
     *
     * @param string $key
     * @param mixed $a
     * @return string
     */
    protected static function str(string $key, $a = null): string {
        return get_string($key, 'local_servicecenter', $a);
    }

    /**
     * Yes/no row.
     *
     * @param string $label
     * @param bool $on
     * @return array
     */
    protected static function flag(string $label, bool $on): array {
        return ['label' => $label, 'value' => $on ? self::str('on') : self::str('off'), 'on' => $on, 'off' => !$on];
    }

    /**
     * Text row.
     *
     * @param string $label
     * @param string $value
     * @return array
     */
    protected static function row(string $label, string $value): array {
        return ['label' => $label, 'value' => $value, 'on' => false, 'off' => false];
    }

    /**
     * Template context.
     *
     * @return array
     */
    public static function export(): array {
        $colors = config::get_colors();
        $iconurl = config::get_icon_url();
        $title = trim((string)config::get('menutitle'));

        // Menu entries.
        $menu = [];
        foreach (['news', 'pages', 'settings', 'season', 'special'] as $entry) {
            $menu[] = self::flag(self::str('show_' . $entry), !empty(config::get('show_' . $entry)));
        }

        // News sources.
        $feeds = [];
        foreach (config::get_feed_urls() as $index => $feedurl) {
            $feeds[] = [
                'index' => $index,
                'title' => $feedurl['title'] !== '' ? $feedurl['title'] : parse_url($feedurl['url'], PHP_URL_HOST),
                'url' => $feedurl['url'],
            ];
        }
        $files = [];
        foreach (config::get_stored_files('rssfiles') as $file) {
            $parsed = feed::parse($file->get_content());
            $files[] = [
                'name' => $file->get_filename(),
                'ok' => $parsed['error'] === null,
                'info' => $parsed['error'] ?? self::str('overview_items', count($parsed['items'])),
            ];
        }

        // Pages.
        $pages = array_map(function ($page) {
            return ['title' => format_string($page['title']), 'url' => $page['url']];
        }, config::get_pages());

        // Season.
        $mode = (string)config::get('season_mode');
        $active = config::get_active_season();
        $modelabel = in_array($mode, ['off', 'auto'], true) ? self::str('season_mode_' . $mode) : config::get_season_name($mode);

        $special = config::has_special_design();
        $specialname = trim((string)config::get('special_name'));
        $presets = preset_manager::list_presets();

        return [
            'enabled' => !empty(config::get('enabled')),
            'general' => [
                self::flag(self::str('enabled'), !empty(config::get('enabled'))),
                self::flag(self::str('showguests'), !empty(config::get('showguests'))),
                self::row(self::str('menutitle'), $title !== '' ? format_string($title) : self::str('menutitle_default')),
            ],
            'iconurl' => $iconurl ? $iconurl->out(false) : '',
            'faicon' => config::get_fa_icon(),
            'colorname' => self::str('color_' . $colors['scheme']),
            'accent' => $colors['accent'],
            'onaccent' => $colors['onaccent'],
            'menu' => $menu,
            'news' => [
                self::row(self::str('news_display'), self::str('news_display_' . config::get('news_display'))),
                self::row(self::str('news_sort'), self::str('sort_' . config::get('news_sort'))),
                self::row(self::str('rss_maxitems'), (string)(int)config::get('rss_maxitems')),
                self::row(self::str('rss_cachettl'), format_time((int)config::get('rss_cachettl'))),
            ],
            'feeds' => $feeds,
            'hasfeeds' => !empty($feeds),
            'files' => $files,
            'hasfiles' => !empty($files),
            'nosource' => empty($feeds) && empty($files),
            'pages' => $pages,
            'haspages' => !empty($pages),
            'pagecount' => count($pages),
            'widget' => [
                self::row(self::str('widget_mode'), self::str('widget_mode_' . config::get('widget_mode'))),
                self::flag(self::str('widget_default'), !empty(config::get('widget_default'))),
                self::row(self::str('widget_position'), self::str('pos_' . config::get('widget_position'))),
                self::row(
                    self::str('overview_size'),
                    (int)config::get('widget_width') . ' × ' . (int)config::get('widget_height') . ' px'
                ),
            ],
            'season' => [
                self::row(self::str('season_mode'), $modelabel),
                self::row(self::str('overview_season_now'), $active ? config::get_season_name($active) : '–'),
                self::flag(self::str('season_default'), !empty(config::get('season_default'))),
                self::row(self::str('season_intensity'), self::str('intensity_' . config::get('season_intensity'))),
                self::flag(self::str('season_custom'), config::has_custom_season()),
            ],
            'special' => [
                self::flag(self::str('overview_configured'), $special),
                self::row(self::str('special_name'), $specialname !== '' ? format_string($specialname) : '–'),
                self::flag(self::str('special_default'), !empty(config::get('special_default'))),
            ],
            'presetcount' => count($presets),
            'presetsurl' => (new \moodle_url('/local/servicecenter/presets.php'))->out(false),
            'forced' => implode(', ', config::get_forced()),
            'hasforced' => !empty(config::get_forced()),
        ];
    }
}
