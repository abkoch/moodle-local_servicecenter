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
use moodle_url;

/**
 * Builds the front end output (navbar menu, head and footer code).
 *
 * @package    local_servicecenter
 * @author     Andreas Koch (abkoch@posteo.de)
 * @copyright  2026 Andreas Koch (abkoch@posteo.de)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class frontend {
    /** @var array|null Cached user state for the request. */
    protected static $state = null;

    /** @var string[] Page layouts without any output of the plugin. */
    public const SKIPLAYOUTS = ['embedded', 'popup', 'print', 'redirect', 'maintenance', 'secure'];

    /**
     * Current page layout.
     *
     * @return string
     */
    protected static function layout(): string {
        global $PAGE;
        try {
            return (string)$PAGE->pagelayout;
        } catch (\Throwable $e) {
            return '';
        }
    }

    /**
     * Should the plugin output anything on the current page?
     *
     * @return bool
     */
    public static function should_output(): bool {
        if (CLI_SCRIPT || AJAX_SCRIPT || !config::is_enabled_for_user()) {
            return false;
        }
        return !in_array(self::layout(), self::SKIPLAYOUTS, true);
    }

    /**
     * Effective state for the current user (cached per request).
     *
     * @return array
     */
    public static function state(): array {
        if (self::$state === null) {
            self::$state = config::get_user_state();
        }
        return self::$state;
    }

    /**
     * Is Moodle running Bootstrap 5 (Moodle 5.0+)?
     *
     * @return bool
     */
    public static function is_bs5(): bool {
        global $CFG;
        return (int)$CFG->branch >= 500;
    }

    /**
     * URL of the news page with the current page as return URL.
     *
     * @return moodle_url
     */
    public static function news_url(): moodle_url {
        global $PAGE;
        $params = [];
        if ($PAGE->has_set_url()) {
            if ($PAGE->url->compare(new moodle_url('/local/servicecenter/news.php'), URL_MATCH_BASE)) {
                $return = $PAGE->url->get_param('returnurl');
                if ($return) {
                    $params['returnurl'] = $return;
                }
            } else {
                $params['returnurl'] = $PAGE->url->out_as_local_url(false);
            }
        }
        return new moodle_url('/local/servicecenter/news.php', $params);
    }

    /**
     * Context for the navbar template.
     *
     * @return array|null Null if no menu entries are visible.
     */
    public static function navbar_context(): ?array {
        $state = self::state();
        $iconurl = config::get_icon_url();
        $title = trim((string)config::get('menutitle'));
        $title = $title !== '' ? format_string($title) : get_string('menutitle_default', 'local_servicecenter');
        $newstitle = trim((string)config::get('news_title'));
        $newstitle = $newstitle !== '' ? format_string($newstitle) : get_string('news', 'local_servicecenter');

        $shownews = !empty(config::get('show_news')) && config::has_news_source();
        $pages = [];
        if (!empty(config::get('show_pages'))) {
            foreach (config::get_pages() as $page) {
                $host = parse_url($page['url'], PHP_URL_HOST);
                $pages[] = [
                    'title' => format_string($page['title']),
                    'url' => $page['url'],
                    'host' => $host ? preg_replace('/^www\./', '', $host) : '',
                ];
            }
        }
        $showpages = !empty($pages);
        $showsettings = !empty(config::get('show_settings')) && $state['widget']['available'];
        $showseason = $state['season']['usercontrol'];
        $showspecial = $state['special']['usercontrol'];
        if (!$shownews && !$showpages && !$showsettings && !$showseason && !$showspecial) {
            return null;
        }
        $season = $state['season']['season'];
        $specialname = trim((string)config::get('special_name'));
        return [
            'uniqid' => \html_writer::random_id('local-servicecenter-'),
            'bs5' => self::is_bs5(),
            'title' => $title,
            'iconurl' => $iconurl ? $iconurl->out(false) : '',
            'faicon' => config::get_fa_icon(),
            'iconsize' => max(16, min(48, (int)config::get('iconsize'))),
            'shownews' => $shownews,
            'newstitle' => $newstitle,
            'newsurl' => self::news_url()->out(false),
            'showpages' => $showpages,
            'pages' => $pages,
            'newwindow' => !empty(config::get('pages_newwindow')),
            'showsettings' => $showsettings,
            'showseason' => $showseason,
            'seasonname' => $season ? config::get_season_name($season) : '',
            'seasonicon' => self::season_icon($season),
            'seasonon' => $state['season']['enabled'],
            'showspecial' => $showspecial,
            'specialname' => $specialname !== '' ? format_string($specialname) : get_string('special', 'local_servicecenter'),
            'specialon' => $state['special']['enabled'],
            'hastoggles' => $showseason || $showspecial,
            'haslinks' => $shownews || $showpages || $showsettings,
        ];
    }

    /**
     * Font Awesome icon of a season.
     *
     * @param string|null $season
     * @return string
     */
    public static function season_icon(?string $season): string {
        $icons = [
            'winter' => 'fa-snowflake',
            'spring' => 'fa-seedling',
            'summer' => 'fa-sun',
            'autumn' => 'fa-leaf',
            'custom' => 'fa-wand-magic-sparkles',
        ];
        return $icons[$season] ?? 'fa-calendar';
    }

    /**
     * HTML for the head (colour scheme, early classes, inline CSS).
     *
     * @return string
     */
    public static function head_html(): string {
        $html = '<style id="local-servicecenter-colors">' . config::get_color_css() . '</style>';
        if (!self::should_output()) {
            return self::layout() === 'admin' ? $html : '';
        }
        $state = self::state();
        $classes = [];
        $season = $state['season']['season'];
        if ($season && $state['season']['enabled']) {
            $classes = ['local-servicecenter-season', 'local-servicecenter-season-' . $season];
        }
        if ($state['special']['enabled']) {
            $classes[] = 'local-servicecenter-special';
        }
        if ($classes) {
            $html .= '<script>document.documentElement.classList.add(' .
                implode(',', array_map('json_encode', $classes)) . ');</script>';
        }
        if ($season === 'custom') {
            $css = trim((string)config::get('season_custom_css'));
            if ($css !== '') {
                $media = $state['season']['enabled'] ? 'all' : 'not all';
                $html .= '<style id="local-servicecenter-season-css" media="' . $media . '">' . self::safe_css($css) . '</style>';
            }
        }
        if ($state['special']['available']) {
            $css = self::get_special_css();
            if ($css !== '') {
                $media = $state['special']['enabled'] ? 'all' : 'not all';
                $html .= '<style id="local-servicecenter-special-css" media="' . $media . '">' . self::safe_css($css) . '</style>';
            }
        }
        return $html;
    }

    /**
     * Prevents breaking out of a style element.
     *
     * @param string $css
     * @return string
     */
    protected static function safe_css(string $css): string {
        return str_ireplace('</style', '<\/style', $css);
    }

    /**
     * Compiled special design CSS (SCSS compiled with Moodle's compiler and cached).
     *
     * @return string
     */
    public static function get_special_css(): string {
        $scss = trim((string)config::get('special_scss'));
        if ($scss === '') {
            return '';
        }
        $cache = \cache::make('local_servicecenter', 'compiledcss');
        $key = 'special' . sha1($scss);
        $css = $cache->get($key);
        if ($css !== false) {
            return $css;
        }
        try {
            $compiler = new \core_scss();
            $compiler->append_raw_scss($scss);
            $css = (string)$compiler->to_css();
        } catch (\Throwable $e) {
            $message = 'local_servicecenter: SCSS of the special design could not be compiled: ' . $e->getMessage();
            debugging($message, DEBUG_DEVELOPER);
            $css = $scss;
        }
        $cache->set($key, $css);
        return $css;
    }

    /**
     * Wraps admin JavaScript into a guarded closure.
     *
     * @param string $js
     * @param string $id
     * @return string
     */
    protected static function script(string $js, string $id): string {
        $js = str_ireplace('</script', '<\/script', $js);
        return '<script id="' . $id . '">(function(){try{' . "\n" . $js . "\n" .
            '}catch(e){if(window.console){console.error("local_servicecenter", e);}}})();</script>';
    }

    /**
     * Footer HTML incl. JS initialisation.
     *
     * @return string
     */
    public static function footer_html(): string {
        global $PAGE, $USER;
        $state = self::state();
        $season = $state['season']['season'];
        $customjs = trim((string)config::get('season_custom_js'));
        $specialjs = trim((string)config::get('special_js'));
        $newstitle = trim((string)config::get('news_title'));

        $data = [
            'canSavePrefs' => config::can_save_preferences(),
            'loggedIn' => isloggedin() && !isguestuser(),
            'userId' => (int)($USER->id ?? 0),
            'newsUrl' => (new moodle_url('/local/servicecenter/news.php'))->out(false),
            'reloadOnToggle' => [
                'season' => $season === 'custom' && $customjs !== '',
                'special' => $specialjs !== '',
            ],
            'widget' => $state['widget'] + [
                'items' => max(1, min(20, (int)config::get('widget_items'))),
                'interval' => max(0, min(120, (int)config::get('widget_interval'))),
                'mode' => (string)config::get('widget_mode'),
                'defaultWidth' => max(220, (int)config::get('widget_width')),
                'defaultHeight' => max(140, (int)config::get('widget_height')),
            ],
            'season' => $state['season'] + [
                'intensity' => (string)config::get('season_intensity'),
            ],
            'special' => $state['special'],
            'strings' => self::js_strings($newstitle !== '' ? format_string($newstitle) : ''),
        ];
        $html = '<script type="application/json" id="local-servicecenter-data">' .
            json_encode($data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) . '</script>';
        $PAGE->requires->js_call_amd('local_servicecenter/main', 'init');

        if ($season === 'custom' && $state['season']['enabled'] && $customjs !== '') {
            $html .= self::script($customjs, 'local-servicecenter-season-js');
        }
        if ($state['special']['enabled'] && $specialjs !== '') {
            $html .= self::script($specialjs, 'local-servicecenter-special-js');
        }
        return $html;
    }

    /**
     * Strings needed by the JavaScript modules.
     *
     * @param string $newstitle
     * @return array
     */
    protected static function js_strings(string $newstitle): array {
        $keys = [
            'widget_title', 'widget_collapse', 'widget_expand', 'widget_prev', 'widget_next', 'widget_open',
            'widget_empty', 'widget_resize', 'settings_title', 'settings_widget_show', 'settings_widget_show_help',
            'settings_position', 'pos_bottom-left', 'pos_bottom-right', 'pos_top-left', 'pos_top-right',
            'settings_resetsize', 'settings_widget_forced', 'save', 'loading', 'news_loading', 'news_loaderror', 'news_close',
        ];
        $strings = [];
        foreach ($keys as $key) {
            $strings[$key] = get_string($key, 'local_servicecenter');
        }
        if ($newstitle !== '') {
            $strings['widget_title'] = $newstitle;
        }
        return $strings;
    }
}
