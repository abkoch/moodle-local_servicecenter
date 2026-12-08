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
 * News overlay: shows the news above the current page. Closes with the close button, Escape or a click on
 * the free area around the window, the page underneath is visible again.
 *
 * @module     local_servicecenter/overlay
 * @author     Andreas Koch (abkoch@posteo.de)
 * @copyright  2026 Andreas Koch (abkoch@posteo.de)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Ajax from 'core/ajax';
import {setup} from 'local_servicecenter/news';

let overlay = null;
let destroyView = null;
let previousFocus = null;
let loading = false;

/**
 * Escapes HTML.
 *
 * @param {*} value
 * @returns {String}
 */
const esc = (value) => String(value === null || value === undefined ? '' : value)
    .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');

/**
 * Closes the overlay and restores the page.
 */
export const close = () => {
    if (!overlay) {
        return;
    }
    if (destroyView) {
        destroyView();
        destroyView = null;
    }
    document.removeEventListener('keydown', onKeydown, true);
    const element = overlay;
    overlay = null;
    element.classList.add('is-closing');
    document.documentElement.classList.remove('local-servicecenter-overlay-open');
    window.setTimeout(() => element.remove(), 180);
    if (previousFocus && document.contains(previousFocus)) {
        previousFocus.focus();
    }
};

/**
 * Escape while loading; keeps the focus inside the overlay.
 *
 * @param {KeyboardEvent} e
 */
const onKeydown = (e) => {
    if (!overlay) {
        return;
    }
    if (e.key === 'Escape' && !destroyView) {
        e.preventDefault();
        close();
        return;
    }
    if (e.key === 'Tab') {
        const focusable = Array.from(overlay.querySelectorAll(
            'a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), [tabindex="0"]'
        )).filter((el) => el.offsetParent !== null);
        if (!focusable.length) {
            return;
        }
        const first = focusable[0];
        const last = focusable[focusable.length - 1];
        if (e.shiftKey && document.activeElement === first) {
            e.preventDefault();
            last.focus();
        } else if (!e.shiftKey && document.activeElement === last) {
            e.preventDefault();
            first.focus();
        } else if (!overlay.contains(document.activeElement)) {
            e.preventDefault();
            first.focus();
        }
    }
};

/**
 * Opens the news overlay.
 *
 * @param {Object} options {itemid: String, loading: String, error: String, close: String, loggedIn: Boolean}
 * @returns {Promise}
 */
export const open = async(options) => {
    if (overlay || loading) {
        return;
    }
    loading = true;
    previousFocus = document.activeElement;
    overlay = document.createElement('div');
    overlay.className = 'local-servicecenter-overlay';
    overlay.setAttribute('role', 'dialog');
    overlay.setAttribute('aria-modal', 'true');
    overlay.setAttribute('aria-labelledby', 'local-servicecenter-overlay-title');
    overlay.innerHTML = '<div class="local-servicecenter-overlay-window" data-region="window">' +
        '<div class="local-servicecenter-overlay-loading"><span class="liw-spinner" aria-hidden="true"></span> ' +
        esc(options.loading) + '</div>' +
        '<button type="button" class="btn local-servicecenter-news-close local-servicecenter-overlay-close"' +
        ' data-action="overlay-close"' +
        ' title="' +
        esc(options.close) + '" aria-label="' + esc(options.close) + '">' +
        '<i class="fa-solid fa-xmark" aria-hidden="true"></i></button>' +
        '</div>';
    document.body.appendChild(overlay);
    document.documentElement.classList.add('local-servicecenter-overlay-open');
    document.addEventListener('keydown', onKeydown, true);
    // A click on the free area around the window closes the overlay.
    overlay.addEventListener('mousedown', (e) => {
        overlay.dataset.downOutside = e.target === overlay ? '1' : '';
    });
    overlay.addEventListener('click', (e) => {
        if (e.target === overlay && overlay.dataset.downOutside === '1') {
            close();
        } else if (e.target.closest('[data-action="overlay-close"]')) {
            close();
        }
    });
    overlay.querySelector('[data-action="overlay-close"]').focus();

    try {
        const result = await Ajax.call([{
            methodname: 'local_servicecenter_get_news_page',
            args: {itemid: options.itemid || ''},
        }], true, options.loggedIn)[0];
        if (!overlay) {
            return;
        }
        const win = overlay.querySelector('[data-region="window"]');
        win.innerHTML = result.html;
        const root = win.querySelector('[data-region="local-servicecenter-news"]');
        destroyView = setup(root, result.active, {close: close, updateUrl: false, focus: true});
        if (!root.querySelector('.local-servicecenter-news-entry')) {
            root.querySelector('[data-action="close"]').focus();
        }
    } catch (e) {
        if (overlay) {
            overlay.querySelector('.local-servicecenter-overlay-loading').textContent = options.error;
        }
        window.console.error(e);
    } finally {
        loading = false;
    }
};

/**
 * Is the overlay open?
 *
 * @returns {Boolean}
 */
export const isOpen = () => overlay !== null;
