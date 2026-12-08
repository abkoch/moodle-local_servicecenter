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
 * External function checking the reachability of the configured feed URLs (admin overview).
 *
 * @package    local_servicecenter
 * @author     Andreas Koch (abkoch@posteo.de)
 * @copyright  2026 Andreas Koch (abkoch@posteo.de)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class check_feeds extends external_api {
    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([]);
    }

    /**
     * Checks all configured feed URLs.
     *
     * @return array
     */
    public static function execute(): array {
        $context = \context_system::instance();
        self::validate_context($context);
        require_capability('moodle/site:config', $context);

        $results = [];
        foreach (config::get_feed_urls() as $index => $feedurl) {
            $result = feed::check_url($feedurl['url']);
            $results[] = [
                'index' => $index,
                'url' => $feedurl['url'],
                'ok' => $result['ok'],
                'status' => $result['status'],
                'items' => $result['items'],
                'duration' => $result['duration'],
                'title' => $result['title'],
                'message' => $result['message'],
            ];
        }
        return ['feeds' => $results];
    }

    /**
     * Return structure.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'feeds' => new external_multiple_structure(new external_single_structure([
                'index' => new external_value(PARAM_INT, 'Index of the feed'),
                'url' => new external_value(PARAM_RAW, 'URL'),
                'ok' => new external_value(PARAM_BOOL, 'Reachable and valid'),
                'status' => new external_value(PARAM_INT, 'HTTP status'),
                'items' => new external_value(PARAM_INT, 'Number of items'),
                'duration' => new external_value(PARAM_INT, 'Duration in ms'),
                'title' => new external_value(PARAM_TEXT, 'Title of the feed'),
                'message' => new external_value(PARAM_TEXT, 'Error message'),
            ])),
        ]);
    }
}
