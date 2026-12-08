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

use moodle_url;

/**
 * Central access to the plugin configuration including defaults and the computed user state.
 *
 * All settings can be forced in config.php:
 *   $CFG->forced_plugin_settings['local_servicecenter']['enabled'] = 1;
 * Forced settings are shown read-only in the admin GUI and are never overwritten by configurations or the CLI.
 *
 * @package    local_servicecenter
 * @author     Andreas Koch (abkoch@posteo.de)
 * @copyright  2026 Andreas Koch (abkoch@posteo.de)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class config {
    /** @var string Component name. */
    public const COMPONENT = 'local_servicecenter';

    /** @var string[] Built-in seasons. */
    public const SEASONS = ['winter', 'spring', 'summer', 'autumn'];

    /** @var string[] Season modes. */
    public const SEASON_MODES = ['off', 'auto', 'winter', 'spring', 'summer', 'autumn', 'custom'];

    /** @var string[] Widget positions. */
    public const POSITIONS = ['bottom-left', 'bottom-right', 'top-left', 'top-right'];

    /** @var string[] Widget modes. */
    public const WIDGET_MODES = ['user', 'always', 'never'];

    /** @var string[] Font Awesome icons offered as info icon. */
    public const ICONS = [
        'fa-circle-info', 'fa-info', 'fa-circle-question', 'fa-lightbulb', 'fa-bullhorn', 'fa-newspaper',
        'fa-bell', 'fa-compass', 'fa-star', 'fa-graduation-cap', 'fa-book-open', 'fa-life-ring',
        'fa-bars', 'fa-ellipsis-vertical', 'fa-wand-magic-sparkles', 'fa-school',
    ];

    /** @var array Colour schemes (null = theme colour / custom colour). */
    public const COLORSCHEMES = [
        'blue' => '#0f6cbf',
        'teal' => '#0f766e',
        'green' => '#2e7d32',
        'yellow' => '#fffd00',
        'orange' => '#e8590c',
        'red' => '#c62828',
        'pink' => '#c2185b',
        'purple' => '#6a1b9a',
        'slate' => '#475569',
        'theme' => null,
        'custom' => null,
    ];

    /** @var string Preference: widget on/off. */
    public const PREF_WIDGET = 'local_servicecenter_widget';
    /** @var string Preference: widget position. */
    public const PREF_WIDGET_POS = 'local_servicecenter_widget_pos';
    /** @var string Preference: widget state "collapsed,width,height". */
    public const PREF_WIDGET_STATE = 'local_servicecenter_widget_state';
    /** @var string Preference: season mode on/off. */
    public const PREF_SEASON = 'local_servicecenter_season';
    /** @var string Preference: special design on/off. */
    public const PREF_SPECIAL = 'local_servicecenter_special';

    /**
     * Default values of all (non-file) settings.
     *
     * @return array
     */
    public static function defaults(): array {
        return [
            // General.
            'enabled' => 1,
            'showguests' => 0,
            'menutitle' => '',
            // Appearance.
            'colorscheme' => 'blue',
            'colorcustom' => '#0f6cbf',
            'icon' => 'fa-circle-info',
            'iconurl' => '',
            'iconsize' => 22,
            // Menu entries.
            'show_news' => 1,
            'show_pages' => 1,
            'show_settings' => 1,
            'show_season' => 1,
            'show_special' => 0,
            // News.
            'news_title' => '',
            'feeds' => '[]',
            'news_display' => 'merged',
            'news_sort' => 'newest',
            'rss_maxitems' => 20,
            'rss_cachettl' => 900,
            // Pages.
            'pages' => '[]',
            'pages_newwindow' => 1,
            // News window (widget).
            'widget_mode' => 'user',
            'widget_default' => 0,
            'widget_position' => 'bottom-left',
            'widget_width' => 340,
            'widget_height' => 260,
            'widget_items' => 5,
            'widget_interval' => 8,
            // Season mode.
            'season_mode' => 'auto',
            'season_default' => 0,
            'season_intensity' => 'medium',
            'season_custom_name' => '',
            'season_custom_start' => '',
            'season_custom_end' => '',
            'season_custom_css' => '',
            'season_custom_js' => '',
            // Special design.
            'special_name' => '',
            'special_default' => 0,
            'special_scss' => '',
            'special_js' => '',
        ];
    }

    /**
     * File settings: config name => [file area, maximum number of files].
     *
     * @return array
     */
    public static function file_settings(): array {
        return [
            'iconfile' => ['area' => 'iconfile', 'maxfiles' => 1],
            'rssfiles' => ['area' => 'rssfiles', 'maxfiles' => 10],
        ];
    }

    /**
     * Returns a setting (forced value from config.php wins, then DB, then default).
     *
     * @param string $name
     * @return mixed
     */
    public static function get(string $name) {
        $value = get_config(self::COMPONENT, $name);
        if ($value === false || $value === null) {
            $defaults = self::defaults();
            return $defaults[$name] ?? null;
        }
        return $value;
    }

    /**
     * Is the setting forced in config.php?
     *
     * @param string $name
     * @return bool
     */
    public static function is_forced(string $name): bool {
        global $CFG;
        return !empty($CFG->forced_plugin_settings[self::COMPONENT])
            && array_key_exists($name, $CFG->forced_plugin_settings[self::COMPONENT]);
    }

    /**
     * Names of all settings forced in config.php.
     *
     * @return string[]
     */
    public static function get_forced(): array {
        $names = array_merge(array_keys(self::defaults()), array_keys(self::file_settings()));
        return array_values(array_filter($names, [self::class, 'is_forced']));
    }

    /**
     * Decodes a link list (JSON, PHP array or lines "Title|URL").
     *
     * @param mixed $raw
     * @return array List of ['title' => string, 'url' => string]
     */
    public static function decode_links($raw): array {
        $list = [];
        if (is_array($raw)) {
            $list = $raw;
        } else if (is_string($raw)) {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                $list = $decoded;
            } else {
                foreach (preg_split('/\R/', $raw) as $line) {
                    $parts = array_map('trim', explode('|', $line, 2));
                    if (count($parts) === 2) {
                        $list[] = ['title' => $parts[0], 'url' => $parts[1]];
                    } else if (count($parts) === 1 && preg_match('#^https?://#i', $parts[0])) {
                        $list[] = ['title' => '', 'url' => $parts[0]];
                    }
                }
            }
        }
        $links = [];
        foreach ($list as $key => $entry) {
            if (is_string($entry)) {
                $entry = ['title' => is_string($key) ? $key : '', 'url' => $entry];
            }
            if (!is_array($entry)) {
                continue;
            }
            $url = clean_param(trim((string)($entry['url'] ?? '')), PARAM_URL);
            if ($url === '') {
                continue;
            }
            $links[] = ['title' => trim((string)($entry['title'] ?? '')), 'url' => $url];
        }
        return $links;
    }

    /**
     * Encodes a link list as JSON.
     *
     * @param array $links
     * @return string
     */
    public static function encode_links(array $links): string {
        return json_encode(array_values($links), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /**
     * Configured pages (only entries with title).
     *
     * @return array
     */
    public static function get_pages(): array {
        return array_values(array_filter(self::decode_links(self::get('pages')), function ($page) {
            return $page['title'] !== '';
        }));
    }

    /**
     * Configured feed URLs.
     *
     * @return array
     */
    public static function get_feed_urls(): array {
        return self::decode_links(self::get('feeds'));
    }

    /**
     * URL of the custom info icon image (uploaded file or URL) or null when a Font Awesome icon is used.
     *
     * @return moodle_url|null
     */
    public static function get_icon_url(): ?moodle_url {
        $files = self::get_stored_files('iconfile');
        if ($files) {
            $file = reset($files);
            return moodle_url::make_pluginfile_url(
                \context_system::instance()->id,
                self::COMPONENT,
                'iconfile',
                $file->get_timemodified(),
                '/',
                $file->get_filename()
            );
        }
        $url = clean_param(trim((string)self::get('iconurl')), PARAM_URL);
        return $url !== '' ? new moodle_url($url) : null;
    }

    /**
     * Returns the stored files of a file area.
     *
     * @param string $area
     * @return \stored_file[]
     */
    public static function get_stored_files(string $area): array {
        $fs = get_file_storage();
        return array_values($fs->get_area_files(
            \context_system::instance()->id,
            self::COMPONENT,
            $area,
            0,
            'sortorder, filename',
            false
        ));
    }

    /**
     * Font Awesome class of the configured icon.
     *
     * @return string
     */
    public static function get_fa_icon(): string {
        $icon = (string)self::get('icon');
        return preg_match('/^fa-[a-z0-9-]+$/', $icon) ? $icon : 'fa-circle-info';
    }

    /**
     * Is at least one news source configured?
     *
     * @return bool
     */
    public static function has_news_source(): bool {
        return !empty(self::get_feed_urls()) || !empty(self::get_stored_files('rssfiles'));
    }

    /**
     * Normalises a hex colour.
     *
     * @param string $color
     * @return string|null
     */
    public static function normalise_color(string $color): ?string {
        $color = strtolower(trim($color));
        if (preg_match('/^#?([0-9a-f])([0-9a-f])([0-9a-f])$/', $color, $m)) {
            return '#' . $m[1] . $m[1] . $m[2] . $m[2] . $m[3] . $m[3];
        }
        if (preg_match('/^#?([0-9a-f]{6})$/', $color, $m)) {
            return '#' . $m[1];
        }
        return null;
    }

    /**
     * Relative luminance of a colour (WCAG).
     *
     * @param array $rgb
     * @return float
     */
    protected static function luminance(array $rgb): float {
        $channels = array_map(function ($c) {
            $c = $c / 255;
            return $c <= 0.03928 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4;
        }, $rgb);
        return 0.2126 * $channels[0] + 0.7152 * $channels[1] + 0.0722 * $channels[2];
    }

    /**
     * Contrast ratio of two luminances.
     *
     * @param float $l1
     * @param float $l2
     * @return float
     */
    protected static function contrast(float $l1, float $l2): float {
        return (max($l1, $l2) + 0.05) / (min($l1, $l2) + 0.05);
    }

    /**
     * Colours of the configured colour scheme.
     *
     * @return array ['scheme', 'accent', 'onaccent', 'text'] - CSS values.
     */
    public static function get_colors(): array {
        $scheme = (string)self::get('colorscheme');
        if (!array_key_exists($scheme, self::COLORSCHEMES)) {
            $scheme = 'blue';
        }
        if ($scheme === 'theme') {
            $themecolor = 'var(--bs-primary, var(--primary, #0f6cbf))';
            return ['scheme' => $scheme, 'accent' => $themecolor, 'onaccent' => '#ffffff', 'text' => $themecolor];
        }
        $hex = $scheme === 'custom' ? self::normalise_color((string)self::get('colorcustom')) : self::COLORSCHEMES[$scheme];
        $hex = $hex ?? '#0f6cbf';
        $rgb = array_map('hexdec', str_split(substr($hex, 1), 2));
        $lum = self::luminance($rgb);
        $onaccent = self::contrast($lum, 1.0) >= self::contrast($lum, 0.0) ? '#ffffff' : '#1d2125';
        // Readable variant of the accent colour for text on white backgrounds.
        $text = $rgb;
        for ($i = 0; $i < 20 && self::contrast(self::luminance($text), 1.0) < 4.5; $i++) {
            $text = array_map(function ($c) {
                return (int)round($c * 0.88);
            }, $text);
        }
        return [
            'scheme' => $scheme,
            'accent' => $hex,
            'onaccent' => $onaccent,
            'text' => sprintf('#%02x%02x%02x', $text[0], $text[1], $text[2]),
        ];
    }

    /**
     * CSS custom properties of the colour scheme.
     *
     * @return string
     */
    public static function get_color_css(): string {
        $c = self::get_colors();
        return 'html:root{--li-accent:' . $c['accent'] . ';--li-on-accent:' . $c['onaccent'] .
            ';--li-accent-text:' . $c['text'] . ';}';
    }

    /**
     * Determines the season that is currently active (independent of the user switch).
     *
     * @param int|null $time Timestamp, defaults to now.
     * @return string|null winter|spring|summer|autumn|custom or null if the season mode is off.
     */
    public static function get_active_season(?int $time = null): ?string {
        $mode = (string)self::get('season_mode');
        if ($mode === 'off' || $mode === '') {
            return null;
        }
        if ($mode === 'custom') {
            return self::has_custom_season() ? 'custom' : null;
        }
        if (in_array($mode, self::SEASONS, true)) {
            return $mode;
        }
        $date = new \DateTime('@' . ($time ?? time()));
        $date->setTimezone(\core_date::get_user_timezone_object());
        $md = $date->format('m-d');
        if (self::has_custom_season()) {
            $start = (string)self::get('season_custom_start');
            $end = (string)self::get('season_custom_end');
            if (self::is_valid_monthday($start) && self::is_valid_monthday($end)) {
                $inrange = $start <= $end ? ($md >= $start && $md <= $end) : ($md >= $start || $md <= $end);
                if ($inrange) {
                    return 'custom';
                }
            }
        }
        $month = (int)$date->format('n');
        if ($month === 12 || $month <= 2) {
            return 'winter';
        } else if ($month <= 5) {
            return 'spring';
        } else if ($month <= 8) {
            return 'summer';
        }
        return 'autumn';
    }

    /**
     * Is a custom season configured?
     *
     * @return bool
     */
    public static function has_custom_season(): bool {
        return trim((string)self::get('season_custom_css')) !== '' || trim((string)self::get('season_custom_js')) !== '';
    }

    /**
     * Validates a "MM-DD" string.
     *
     * @param string $value
     * @return bool
     */
    public static function is_valid_monthday(string $value): bool {
        if (!preg_match('/^(\d{2})-(\d{2})$/', $value, $m)) {
            return false;
        }
        return checkdate((int)$m[1], (int)$m[2], 2024);
    }

    /**
     * Display name of a season.
     *
     * @param string $season
     * @return string
     */
    public static function get_season_name(string $season): string {
        if ($season === 'custom') {
            $name = trim((string)self::get('season_custom_name'));
            return $name !== '' ? format_string($name) : get_string('season_custom', self::COMPONENT);
        }
        return get_string('season_' . $season, self::COMPONENT);
    }

    /**
     * Is a special design configured?
     *
     * @return bool
     */
    public static function has_special_design(): bool {
        return trim((string)self::get('special_scss')) !== '' || trim((string)self::get('special_js')) !== '';
    }

    /**
     * Can the current user store preferences on the server?
     *
     * @return bool
     */
    public static function can_save_preferences(): bool {
        return isloggedin() && !isguestuser();
    }

    /**
     * Should the plugin output anything for the current user?
     *
     * @return bool
     */
    public static function is_enabled_for_user(): bool {
        global $CFG;
        if (during_initial_install() || !empty($CFG->upgraderunning)) {
            return false;
        }
        if (empty(self::get('enabled'))) {
            return false;
        }
        if (!isloggedin() || isguestuser()) {
            return !empty(self::get('showguests'));
        }
        return true;
    }

    /**
     * Returns a boolean user preference with admin default.
     *
     * @param string $pref
     * @param bool $default
     * @return bool
     */
    protected static function bool_pref(string $pref, bool $default): bool {
        if (!self::can_save_preferences()) {
            return $default;
        }
        $value = get_user_preferences($pref, null);
        return $value === null ? $default : (bool)(int)$value;
    }

    /**
     * Computes the effective state of all user facing features for the current user.
     *
     * @return array
     */
    public static function get_user_state(): array {
        // News window.
        $widgetmode = (string)self::get('widget_mode');
        $widgetavailable = $widgetmode !== 'never' && self::has_news_source();
        $widgetuser = $widgetavailable && $widgetmode === 'user' && !empty(self::get('show_settings'));
        if ($widgetmode === 'always') {
            $widgeton = $widgetavailable;
        } else if ($widgetuser) {
            $widgeton = self::bool_pref(self::PREF_WIDGET, !empty(self::get('widget_default')));
        } else {
            $widgeton = $widgetavailable && !empty(self::get('widget_default'));
        }
        $position = (string)self::get('widget_position');
        $collapsed = false;
        $width = max(220, (int)self::get('widget_width'));
        $height = max(140, (int)self::get('widget_height'));
        if (self::can_save_preferences()) {
            $pos = get_user_preferences(self::PREF_WIDGET_POS, null);
            if ($pos !== null && in_array($pos, self::POSITIONS, true)) {
                $position = $pos;
            }
            $state = (string)get_user_preferences(self::PREF_WIDGET_STATE, '');
            if (preg_match('/^([01]),(\d{2,4}),(\d{2,4})$/', $state, $m)) {
                $collapsed = $m[1] === '1';
                $width = (int)$m[2];
                $height = (int)$m[3];
            }
        }
        if (!in_array($position, self::POSITIONS, true)) {
            $position = 'bottom-left';
        }

        // Season.
        $season = self::get_active_season();
        $seasonuser = $season !== null && !empty(self::get('show_season'));
        $seasondefault = !empty(self::get('season_default'));
        $seasonon = $season !== null && ($seasonuser ? self::bool_pref(self::PREF_SEASON, $seasondefault) : $seasondefault);

        // Special design.
        $special = self::has_special_design();
        $specialuser = $special && !empty(self::get('show_special'));
        $specialdefault = !empty(self::get('special_default'));
        $specialon = $special && ($specialuser ? self::bool_pref(self::PREF_SPECIAL, $specialdefault) : $specialdefault);

        return [
            'widget' => [
                'available' => $widgetavailable,
                'usercontrol' => $widgetuser,
                'enabled' => $widgeton,
                'position' => $position,
                'collapsed' => $collapsed,
                'width' => $width,
                'height' => $height,
            ],
            'season' => [
                'season' => $season,
                'usercontrol' => $seasonuser,
                'enabled' => $seasonon,
            ],
            'special' => [
                'available' => $special,
                'usercontrol' => $specialuser,
                'enabled' => $specialon,
            ],
        ];
    }
}
