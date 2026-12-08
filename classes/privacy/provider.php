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

namespace local_servicecenter\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\writer;
use local_servicecenter\config;

/**
 * Privacy provider: the plugin only stores user preferences.
 *
 * @package    local_servicecenter
 * @author     Andreas Koch (abkoch@posteo.de)
 * @copyright  2026 Andreas Koch (abkoch@posteo.de)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\user_preference_provider {
    /**
     * Preference names.
     *
     * @return string[]
     */
    protected static function preferences(): array {
        return [config::PREF_WIDGET, config::PREF_WIDGET_POS, config::PREF_WIDGET_STATE, config::PREF_SEASON,
            config::PREF_SPECIAL];
    }

    /**
     * Metadata.
     *
     * @param collection $collection
     * @return collection
     */
    public static function get_metadata(collection $collection): collection {
        foreach (self::preferences() as $pref) {
            $collection->add_user_preference($pref, 'privacy:metadata:preference:' . $pref);
        }
        return $collection;
    }

    /**
     * Export preferences.
     *
     * @param int $userid
     */
    public static function export_user_preferences(int $userid) {
        foreach (self::preferences() as $pref) {
            $value = get_user_preferences($pref, null, $userid);
            if ($value !== null) {
                writer::export_user_preference(
                    'local_servicecenter',
                    $pref,
                    $value,
                    get_string('privacy:metadata:preference:' . $pref, 'local_servicecenter')
                );
            }
        }
    }
}
