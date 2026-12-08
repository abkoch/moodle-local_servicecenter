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
 * Admin: editor for link lists (pages, RSS feeds) - add, remove, sort incl. drag and drop.
 *
 * @module     local_servicecenter/admin_links
 * @author     Andreas Koch (abkoch@posteo.de)
 * @copyright  2026 Andreas Koch (abkoch@posteo.de)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Informs Moodle's change checker about a change.
 *
 * @param {HTMLElement} root
 */
const markChanged = (root) => {
    const input = root.querySelector('input');
    if (input) {
        input.dispatchEvent(new Event('change', {bubbles: true}));
    }
};

/**
 * Enables drag and drop for a row.
 *
 * @param {HTMLElement} root
 * @param {HTMLElement} row
 */
const enableDrag = (root, row) => {
    const handle = row.querySelector('.local-servicecenter-links-handle');
    if (!handle) {
        return;
    }
    handle.addEventListener('mousedown', () => {
        row.draggable = true;
    });
    row.addEventListener('dragstart', (e) => {
        row.classList.add('dragging');
        e.dataTransfer.effectAllowed = 'move';
        e.dataTransfer.setData('text/plain', '');
    });
    row.addEventListener('dragend', () => {
        row.classList.remove('dragging');
        row.draggable = false;
        markChanged(root);
    });
};

/**
 * Initialise.
 *
 * @param {String} id Element id.
 */
export const init = (id) => {
    const root = document.getElementById(id);
    if (!root || root.dataset.initialised) {
        return;
    }
    root.dataset.initialised = '1';
    const rows = root.querySelector('[data-region="rows"]');
    const template = root.querySelector('template[data-region="template"]');

    rows.addEventListener('dragover', (e) => {
        const dragging = rows.querySelector('.dragging');
        if (!dragging) {
            return;
        }
        e.preventDefault();
        const after = Array.from(rows.querySelectorAll('[data-region="row"]:not(.dragging)')).find((row) => {
            const box = row.getBoundingClientRect();
            return e.clientY < box.top + box.height / 2;
        });
        if (after) {
            rows.insertBefore(dragging, after);
        } else {
            rows.appendChild(dragging);
        }
    });
    rows.querySelectorAll('[data-region="row"]').forEach((row) => enableDrag(root, row));

    root.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-action]');
        if (!btn || !root.contains(btn)) {
            return;
        }
        const action = btn.getAttribute('data-action');
        const row = btn.closest('[data-region="row"]');
        if (action === 'add') {
            const fragment = template.content.cloneNode(true);
            const newrow = fragment.querySelector('[data-region="row"]');
            rows.appendChild(fragment);
            enableDrag(root, newrow);
            newrow.querySelector('input').focus();
        } else if (action === 'remove' && row) {
            row.remove();
        } else if (action === 'up' && row && row.previousElementSibling) {
            rows.insertBefore(row, row.previousElementSibling);
        } else if (action === 'down' && row && row.nextElementSibling) {
            rows.insertBefore(row.nextElementSibling, row);
        }
        markChanged(root);
    });
};
