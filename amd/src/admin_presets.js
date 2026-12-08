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
 * Configurations page: confirmation before loading / deleting, no deleting of "Standard".
 *
 * @module     local_servicecenter/admin_presets
 * @author     Andreas Koch (abkoch@posteo.de)
 * @copyright  2026 Andreas Koch (abkoch@posteo.de)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Notification from 'core/notification';
import {getString} from 'core/str';

/**
 * Initialise.
 */
export const init = () => {
    const form = document.querySelector('.local-servicecenter-presets [data-region="choose"]');
    if (!form) {
        return;
    }
    const select = form.querySelector('select[name="id"]');
    const deleteButton = form.querySelector('[data-region="delete"]');
    const update = () => {
        const option = select.options[select.selectedIndex];
        deleteButton.disabled = !!(option && option.dataset.standard);
    };
    select.addEventListener('change', update);
    update();

    form.querySelectorAll('button[data-confirm]').forEach((button) => {
        button.addEventListener('click', async(e) => {
            if (button.dataset.confirmed) {
                return;
            }
            e.preventDefault();
            const name = select.options[select.selectedIndex].text;
            try {
                await Notification.saveCancelPromise(
                    await getString('confirm', 'moodle'),
                    button.dataset.confirm.replace('{$a}', name),
                    button.textContent.trim()
                );
            } catch (err) {
                return;
            }
            button.dataset.confirmed = '1';
            button.click();
        });
    });
};
