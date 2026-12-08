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

namespace local_servicecenter\admin;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/adminlib.php');

/**
 * Admin settings page with a tab navigation.
 *
 * @package    local_servicecenter
 * @author     Andreas Koch (abkoch@posteo.de)
 * @copyright  2026 Andreas Koch (abkoch@posteo.de)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class settings_tabs extends \admin_settingpage {
    /** @var array Tabs: [['page' => admin_settingpage, 'icon' => string]]. */
    protected $tabs = [];

    /**
     * Adds a tab.
     *
     * @param \admin_settingpage $tab
     * @param string $icon Font Awesome icon class.
     * @return bool
     */
    public function add_tab(\admin_settingpage $tab, string $icon = 'fa-gear'): bool {
        foreach ($tab->settings as $setting) {
            $this->settings->{$setting->name} = $setting;
        }
        // Keep hide_if() dependencies of the tab working.
        if (property_exists($tab, 'dependencies') && !empty($tab->dependencies)) {
            $this->dependencies = array_merge($this->dependencies ?? [], $tab->dependencies);
        }
        $this->tabs[] = ['page' => $tab, 'icon' => $icon];
        return true;
    }

    /**
     * Adding settings directly is mapped to tabs.
     *
     * @param \admin_setting|\admin_settingpage $setting
     * @return bool
     */
    public function add($setting) {
        if ($setting instanceof \admin_settingpage) {
            return $this->add_tab($setting);
        }
        return parent::add($setting);
    }

    /**
     * Renders the tabs.
     *
     * @return string
     */
    public function output_html() {
        global $OUTPUT;
        $activetab = optional_param('activetab', '', PARAM_ALPHANUMEXT);
        $context = ['tabs' => [], 'uniqid' => \html_writer::random_id('local-servicecenter-tabs-')];
        $hasactive = false;
        foreach ($this->tabs as $tab) {
            $page = $tab['page'];
            $active = $activetab === $page->name;
            $hasactive = $hasactive || $active;
            // Errors of this tab?
            $haserror = false;
            foreach ($page->settings as $setting) {
                if (isset($GLOBALS['adminroot']->errors[$setting->get_full_name()])) {
                    $haserror = true;
                }
            }
            $context['tabs'][] = [
                'name' => $page->name,
                'displayname' => $page->visiblename,
                'icon' => $tab['icon'],
                'html' => $page->output_html(),
                'active' => $active,
                'haserror' => $haserror,
            ];
        }
        if (empty($context['tabs'])) {
            return '';
        }
        if (!$hasactive) {
            $context['tabs'][0]['active'] = true;
        }
        return $OUTPUT->render_from_template('local_servicecenter/admin_tabs', $context);
    }
}
