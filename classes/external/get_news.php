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
use core_external\external_multiple_structure;
use core_external\external_single_structure;
use core_external\external_value;
use local_servicecenter\config;
use local_servicecenter\feed;

/**
 * External function returning the latest news in short form (used by the news window).
 *
 * @package    local_servicecenter
 * @author     Andreas Koch (abkoch@posteo.de)
 * @copyright  2026 Andreas Koch (abkoch@posteo.de)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class get_news extends external_api {
    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'limit' => new external_value(PARAM_INT, 'Maximum number of items', VALUE_DEFAULT, 5),
        ]);
    }

    /**
     * Returns the news in the configured order (merged or grouped by source).
     *
     * @param int $limit
     * @return array
     */
    public static function execute(int $limit = 5): array {
        $params = self::validate_parameters(self::execute_parameters(), ['limit' => $limit]);
        $context = \context_system::instance();
        self::validate_context($context);

        if (!config::is_enabled_for_user() || !config::has_news_source()) {
            return ['multiplesources' => false, 'items' => []];
        }
        $limit = max(1, min(20, $params['limit']));
        $data = feed::get_data();
        $list = [];
        if ($data['grouped']) {
            // Round robin over the sources so that every source is represented.
            $pointer = 0;
            while (count($list) < $limit) {
                $added = false;
                foreach ($data['sources'] as $source) {
                    if (isset($source['items'][$pointer]) && count($list) < $limit) {
                        $list[] = $source['items'][$pointer];
                        $added = true;
                    }
                }
                if (!$added) {
                    break;
                }
                $pointer++;
            }
        } else {
            $list = array_slice($data['items'], 0, $limit);
        }
        $items = [];
        foreach ($list as $item) {
            $items[] = [
                'id' => $item['id'],
                'title' => $item['title'],
                'link' => $item['link'],
                'image' => $item['image'],
                'summary' => $item['summary'],
                'source' => $item['source'],
                'date' => $item['timestamp'] ? userdate($item['timestamp'], get_string('strftimedatefullshort', 'langconfig')) : '',
                'timestamp' => (int)$item['timestamp'],
            ];
        }
        return ['multiplesources' => count($data['sources']) > 1, 'items' => $items];
    }

    /**
     * Return structure.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'multiplesources' => new external_value(PARAM_BOOL, 'More than one source configured'),
            'items' => new external_multiple_structure(new external_single_structure([
                'id' => new external_value(PARAM_ALPHANUM, 'Item id'),
                'title' => new external_value(PARAM_TEXT, 'Title'),
                'link' => new external_value(PARAM_RAW, 'Link'),
                'image' => new external_value(PARAM_RAW, 'Image URL'),
                'summary' => new external_value(PARAM_TEXT, 'Short summary'),
                'source' => new external_value(PARAM_TEXT, 'Name of the source'),
                'date' => new external_value(PARAM_TEXT, 'Formatted date'),
                'timestamp' => new external_value(PARAM_INT, 'Timestamp'),
            ])),
        ]);
    }
}
