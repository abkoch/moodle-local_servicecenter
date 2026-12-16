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
 * Admin overview: checks the reachability of the RSS feed URLs.
 *
 * @module     local_servicecenter/admin_overview
 * @author     Andreas Koch (abkoch@posteo.de)
 * @copyright  2026 Andreas Koch (abkoch@posteo.de)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Ajax from 'core/ajax';
import {getStrings} from 'core/str';

/**
 * Initialise.
 */
export const init = async() => {
    const list = document.querySelector('[data-region="local-servicecenter-feeds"]');
    if (!list || list.dataset.checked) {
        return;
    }
    list.dataset.checked = '1';
    const [ok, error, items] = await getStrings([
        {key: 'overview_reachable', component: 'local_servicecenter'},
        {key: 'overview_unreachable', component: 'local_servicecenter'},
        {key: 'overview_itemsjs', component: 'local_servicecenter'},
    ]);
    let result;
    try {
        result = await Ajax.call([{methodname: 'local_servicecenter_check_feeds', args: {}}])[0];
    } catch (e) {
        list.querySelectorAll('[data-region="status"]').forEach((el) => {
            el.className = 'local-servicecenter-ov-status is-error';
            el.textContent = error;
        });
        return;
    }
    result.feeds.forEach((feed) => {
        const li = list.querySelector('[data-index="' + feed.index + '"]');
        if (!li) {
            return;
        }
        const status = li.querySelector('[data-region="status"]');
        const detail = li.querySelector('[data-region="detail"]');
        status.className = 'local-servicecenter-ov-status ' + (feed.ok ? 'is-ok' : 'is-error');
        status.textContent = '';
        const icon = document.createElement('i');
        icon.className = 'fa-solid ' + (feed.ok ? 'fa-circle-check' : 'fa-circle-xmark');
        icon.setAttribute('aria-hidden', 'true');
        status.append(icon, ' ' + (feed.ok ? ok : error));
        const parts = [];
        if (feed.status) {
            parts.push('HTTP ' + feed.status);
        }
        if (feed.ok) {
            parts.push(items.replace('{$a}', feed.items));
        } else if (feed.message && feed.message !== 'HTTP ' + feed.status) {
            parts.push(feed.message);
        }
        parts.push(feed.duration + ' ms');
        detail.textContent = parts.join(' · ');
    });
};
