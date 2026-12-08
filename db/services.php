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
 * External functions.
 *
 * @package    local_servicecenter
 * @author     Andreas Koch (abkoch@posteo.de)
 * @copyright  2026 Andreas Koch (abkoch@posteo.de)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$functions = [
    'local_servicecenter_get_news' => [
        'classname'     => \local_servicecenter\external\get_news::class,
        'description'   => 'Returns the latest news of the configured RSS feeds (short form).',
        'type'          => 'read',
        'ajax'          => true,
        'loginrequired' => false,
    ],
    'local_servicecenter_get_news_page' => [
        'classname'     => \local_servicecenter\external\get_news_page::class,
        'description'   => 'Returns the rendered news view for the news overlay.',
        'type'          => 'read',
        'ajax'          => true,
        'loginrequired' => false,
    ],
    'local_servicecenter_check_feeds' => [
        'classname'     => \local_servicecenter\external\check_feeds::class,
        'description'   => 'Checks the reachability of the configured RSS feed URLs.',
        'type'          => 'read',
        'ajax'          => true,
        'capabilities'  => 'moodle/site:config',
    ],
];
