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

use core\hook\output\before_footer_html_generation;
use core\hook\output\before_standard_head_html_generation;
use local_servicecenter\output\frontend;

/**
 * Hook callbacks.
 *
 * @package    local_servicecenter
 * @author     Andreas Koch (abkoch@posteo.de)
 * @copyright  2026 Andreas Koch (abkoch@posteo.de)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class hook_callbacks {
    /**
     * Adds the colour scheme, season classes and the CSS of the custom season / special design to the head.
     *
     * @param before_standard_head_html_generation $hook
     */
    public static function before_standard_head_html_generation(before_standard_head_html_generation $hook): void {
        if (during_initial_install() || CLI_SCRIPT || AJAX_SCRIPT) {
            return;
        }
        try {
            $hook->add_html(frontend::head_html());
        } catch (\Throwable $e) {
            debugging('local_servicecenter: ' . $e->getMessage(), DEBUG_DEVELOPER);
        }
    }

    /**
     * Adds the JS data and initialisation to the footer.
     *
     * @param before_footer_html_generation $hook
     */
    public static function before_footer_html_generation(before_footer_html_generation $hook): void {
        try {
            if (frontend::should_output()) {
                $hook->add_html(frontend::footer_html());
            }
        } catch (\Throwable $e) {
            debugging('local_servicecenter: ' . $e->getMessage(), DEBUG_DEVELOPER);
        }
    }
}
