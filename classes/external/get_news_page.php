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

namespace local_servicecenter\external;

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_single_structure;
use core_external\external_value;
use local_servicecenter\config;
use local_servicecenter\output\newspage;

/**
 * External function returning the rendered news view for the news overlay.
 *
 * @package    local_servicecenter
 * @author     Andreas Koch (abkoch@posteo.de)
 * @copyright  2026 Andreas Koch (abkoch@posteo.de)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class get_news_page extends external_api {
    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'itemid' => new external_value(PARAM_ALPHANUM, 'Initially shown item', VALUE_DEFAULT, ''),
        ]);
    }

    /**
     * Renders the news view.
     *
     * @param string $itemid
     * @return array
     */
    public static function execute(string $itemid = ''): array {
        global $PAGE;
        $params = self::validate_parameters(self::execute_parameters(), ['itemid' => $itemid]);
        $context = \context_system::instance();
        self::validate_context($context);
        if (!config::is_enabled_for_user()) {
            throw new \moodle_exception('news_disabled', 'local_servicecenter');
        }
        $data = newspage::export($params['itemid'], '', true);
        $output = $PAGE->get_renderer('core');
        return [
            'title' => $data['title'],
            'html' => $output->render_from_template('local_servicecenter/news', $data),
            'active' => $data['active'],
        ];
    }

    /**
     * Return structure.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'title' => new external_value(PARAM_TEXT, 'Title'),
            'html' => new external_value(PARAM_RAW, 'Rendered news view'),
            'active' => new external_value(PARAM_ALPHANUM, 'Initially shown item'),
        ]);
    }
}
