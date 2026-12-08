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
 * Stores user preferences (on the server for users, in localStorage for guests).
 *
 * @module     local_servicecenter/prefs
 * @author     Andreas Koch (abkoch@posteo.de)
 * @copyright  2026 Andreas Koch (abkoch@posteo.de)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Ajax from 'core/ajax';

const STORAGEKEY = 'local_servicecenter_prefs';
let config = {canSavePrefs: false, userId: 0};

/**
 * Reads all locally stored values.
 *
 * @returns {Object}
 */
const readLocal = () => {
    try {
        const value = JSON.parse(window.localStorage.getItem(STORAGEKEY) || '{}');
        return value && typeof value === 'object' ? value : {};
    } catch (e) {
        return {};
    }
};

/**
 * Stores a value locally.
 *
 * @param {String} name
 * @param {*} value
 */
const writeLocal = (name, value) => {
    try {
        const all = readLocal();
        all[name] = value;
        window.localStorage.setItem(STORAGEKEY, JSON.stringify(all));
    } catch (e) {
        // Storage not available - ignore.
    }
};

/**
 * Initialise.
 *
 * @param {Object} data Page data.
 */
export const init = (data) => {
    config = data || config;
};

/**
 * Locally stored value (guests only).
 *
 * @param {String} name
 * @returns {*}
 */
export const getLocal = (name) => {
    if (config.canSavePrefs) {
        return undefined;
    }
    const all = readLocal();
    return Object.prototype.hasOwnProperty.call(all, name) ? all[name] : undefined;
};

/**
 * Saves a preference.
 *
 * @param {String} name
 * @param {*} value
 * @returns {Promise}
 */
export const save = (name, value) => {
    if (!config.canSavePrefs) {
        writeLocal(name, value);
        return Promise.resolve(true);
    }
    return Promise.resolve(Ajax.call([{
        methodname: 'core_user_set_user_preferences',
        args: {preferences: [{name: name, value: String(value), userid: config.userId}]},
    }])[0]).catch((e) => {
        window.console.warn('local_servicecenter: preference could not be saved', e);
        return false;
    });
};
