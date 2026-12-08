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
 * Small news window in a corner of the page (resizable, collapsible).
 *
 * @module     local_servicecenter/widget
 * @author     Andreas Koch (abkoch@posteo.de)
 * @copyright  2026 Andreas Koch (abkoch@posteo.de)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Ajax from 'core/ajax';
import * as Prefs from 'local_servicecenter/prefs';

const POSITIONS = ['bottom-left', 'bottom-right', 'top-left', 'top-right'];
const MINW = 220;
const MINH = 140;

let root = null;
let cfg = null;
let str = {};
let items = [];
let multiple = false;
let current = 0;
let timer = null;
let paused = false;
let saveTimer = null;
const state = {position: 'bottom-left', collapsed: false, width: 340, height: 260};

/**
 * Escapes HTML.
 *
 * @param {*} value
 * @returns {String}
 */
const esc = (value) => (value === null || value === undefined ? '' : String(value))
    .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;').replace(/'/g, '&#39;');

/**
 * URL of an item on the news page.
 *
 * @param {Object} item
 * @returns {String}
 */
const itemUrl = (item) => {
    const url = new URL(cfg.newsUrl, window.location.href);
    url.searchParams.set('item', item.id);
    url.searchParams.set('returnurl', window.location.href);
    return url.toString();
};

/**
 * Keeps the size inside the viewport.
 */
const clampSize = () => {
    const maxw = Math.max(MINW, window.innerWidth - 32);
    const maxh = Math.max(MINH, window.innerHeight - 120);
    state.width = Math.round(Math.min(maxw, Math.max(MINW, state.width)));
    state.height = Math.round(Math.min(maxh, Math.max(MINH, state.height)));
};

/**
 * Saves the state (debounced).
 */
const persistState = () => {
    window.clearTimeout(saveTimer);
    saveTimer = window.setTimeout(() => {
        Prefs.save('local_servicecenter_widget_state', (state.collapsed ? 1 : 0) + ',' + state.width + ',' + state.height);
    }, 500);
};

/**
 * Applies position, size and collapsed state.
 */
const applyLayout = () => {
    if (!root) {
        return;
    }
    POSITIONS.forEach((p) => root.classList.remove('liw-pos-' + p));
    root.classList.add('liw-pos-' + state.position);
    root.classList.toggle('liw-collapsed', state.collapsed);
    clampSize();
    root.style.setProperty('--liw-width', state.width + 'px');
    root.style.setProperty('--liw-height', state.height + 'px');
    const toggle = root.querySelector('[data-action="collapse"]');
    if (toggle) {
        toggle.setAttribute('aria-expanded', state.collapsed ? 'false' : 'true');
    }
};

/**
 * Stops the automatic change.
 */
const stopTimer = () => {
    if (timer) {
        window.clearInterval(timer);
        timer = null;
    }
};

/**
 * Renders the current item.
 */
const render = () => {
    if (!root) {
        return;
    }
    const body = root.querySelector('[data-region="body"]');
    const counter = root.querySelector('[data-region="count"]');
    root.querySelector('[data-region="badge"]').textContent = items.length ? String(items.length) : '';
    if (!items.length) {
        body.innerHTML = '<div class="liw-empty"><i class="fa-regular fa-newspaper" aria-hidden="true"></i> ' +
            esc(str.widget_empty) + '</div>';
        counter.textContent = '';
        root.classList.add('liw-noitems');
        return;
    }
    root.classList.remove('liw-noitems');
    const item = items[current];
    let html = '<a class="liw-item' + (item.image ? ' has-image' : '') + '" href="' + esc(itemUrl(item)) + '">';
    if (item.image) {
        html += '<span class="liw-img" aria-hidden="true">' +
            '<img class="liw-img-bg" src="' + esc(item.image) + '" alt="">' +
            '<img class="liw-img-fg" src="' + esc(item.image) + '" alt=""></span>';
    }
    html += '<span class="liw-text"><span class="liw-meta">';
    if (item.date) {
        html += '<span class="liw-date">' + esc(item.date) + '</span>';
    }
    if (multiple && item.source) {
        html += '<span class="liw-source">' + esc(item.source) + '</span>';
    }
    html += '</span><span class="liw-item-title">' + esc(item.title) + '</span>';
    if (item.summary) {
        html += '<span class="liw-summary">' + esc(item.summary) + '</span>';
    }
    html += '</span></a>';
    body.innerHTML = html;
    body.querySelectorAll('img').forEach((img) => {
        img.addEventListener('error', () => {
            const box = img.closest('.liw-img');
            if (box) {
                box.remove();
            }
        });
    });
    counter.textContent = (current + 1) + ' / ' + items.length;
};

/**
 * Shows the next / previous item.
 *
 * @param {Number} delta
 */
const go = (delta) => {
    if (!items.length) {
        return;
    }
    current = (current + delta + items.length) % items.length;
    render();
};

/**
 * Starts the automatic change.
 */
const startTimer = () => {
    stopTimer();
    const seconds = parseInt(cfg.widget.interval, 10) || 0;
    if (seconds <= 0 || items.length < 2) {
        return;
    }
    timer = window.setInterval(() => {
        if (!paused && !state.collapsed && !document.hidden) {
            go(1);
        }
    }, seconds * 1000);
};

/**
 * Loads the news.
 */
const load = () => {
    const request = Ajax.call([{
        methodname: 'local_servicecenter_get_news',
        args: {limit: parseInt(cfg.widget.items, 10) || 5},
    }], true, cfg.loggedIn)[0];
    Promise.resolve(request).then((result) => {
        items = (result && result.items) || [];
        multiple = !!(result && result.multiplesources);
        current = 0;
        render();
        startTimer();
        return items;
    }).catch(() => {
        items = [];
        render();
    });
};

/**
 * Collapses or expands the window.
 *
 * @param {Boolean} collapsed
 */
const setCollapsed = (collapsed) => {
    state.collapsed = collapsed;
    applyLayout();
    persistState();
    const focus = root.querySelector(collapsed ? '[data-action="expand"]' : '[data-action="collapse"]');
    if (focus) {
        focus.focus();
    }
};

/**
 * Resizing by dragging the handle or with the arrow keys.
 *
 * @param {HTMLElement} handle
 */
const initResize = (handle) => {
    let start = null;
    const onMove = (e) => {
        if (!start) {
            return;
        }
        const sx = state.position.indexOf('left') !== -1 ? 1 : -1;
        const sy = state.position.indexOf('top') === 0 ? 1 : -1;
        state.width = start.w + sx * (e.clientX - start.x);
        state.height = start.h + sy * (e.clientY - start.y);
        applyLayout();
    };
    const onUp = () => {
        if (!start) {
            return;
        }
        start = null;
        root.classList.remove('liw-resizing');
        document.removeEventListener('pointermove', onMove);
        document.removeEventListener('pointerup', onUp);
        persistState();
    };
    handle.addEventListener('pointerdown', (e) => {
        e.preventDefault();
        start = {x: e.clientX, y: e.clientY, w: state.width, h: state.height};
        root.classList.add('liw-resizing');
        document.addEventListener('pointermove', onMove);
        document.addEventListener('pointerup', onUp);
    });
    handle.addEventListener('keydown', (e) => {
        const step = e.shiftKey ? 40 : 10;
        const map = {ArrowRight: [step, 0], ArrowLeft: [-step, 0], ArrowDown: [0, step], ArrowUp: [0, -step]};
        if (!map[e.key]) {
            return;
        }
        e.preventDefault();
        state.width += map[e.key][0];
        state.height += map[e.key][1];
        applyLayout();
        persistState();
    });
};

/**
 * Button markup.
 *
 * @param {String} action
 * @param {String} icon
 * @param {String} label
 * @returns {String}
 */
const button = (action, icon, label) => '<button type="button" class="liw-btn" data-action="' + action + '" title="' +
    esc(label) + '" aria-label="' + esc(label) + '"><i class="fa-solid ' + icon + '" aria-hidden="true"></i></button>';

/**
 * Builds the DOM.
 */
const build = () => {
    root = document.createElement('section');
    root.className = 'local-servicecenter-widget';
    root.setAttribute('aria-label', str.widget_title);
    root.innerHTML =
        '<button type="button" class="liw-pill" data-action="expand" title="' + esc(str.widget_expand) + '">' +
            '<i class="fa-solid fa-newspaper" aria-hidden="true"></i>' +
            '<span class="liw-pill-title">' + esc(str.widget_title) + '</span>' +
            '<span class="liw-badge" data-region="badge"></span>' +
        '</button>' +
        '<div class="liw-panel">' +
            '<div class="liw-head">' +
                '<span class="liw-icon"><i class="fa-solid fa-newspaper" aria-hidden="true"></i></span>' +
                '<a class="liw-title" href="' + esc(cfg.newsUrl) + '" title="' + esc(str.widget_open) + '">' +
                    esc(str.widget_title) + '</a>' +
                '<span class="liw-nav">' +
                    button('prev', 'fa-chevron-left', str.widget_prev) +
                    '<span class="liw-count" data-region="count"></span>' +
                    button('next', 'fa-chevron-right', str.widget_next) +
                '</span>' +
                button('collapse', 'fa-minus', str.widget_collapse) +
            '</div>' +
            '<div class="liw-body" data-region="body" aria-live="polite">' +
                '<div class="liw-empty"><span class="liw-spinner" aria-hidden="true"></span> ' + esc(str.loading) + '</div>' +
            '</div>' +
            '<span class="liw-resize" role="separator" tabindex="0" aria-label="' + esc(str.widget_resize) +
                '" title="' + esc(str.widget_resize) + '"></span>' +
        '</div>';
    document.body.appendChild(root);
    const listurl = new URL(cfg.newsUrl, window.location.href);
    listurl.searchParams.set('returnurl', window.location.href);
    root.querySelector('.liw-title').href = listurl.toString();

    root.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-action]');
        if (!btn || !root.contains(btn)) {
            return;
        }
        const action = btn.getAttribute('data-action');
        if (action === 'prev' || action === 'next') {
            go(action === 'prev' ? -1 : 1);
            startTimer();
        } else if (action === 'collapse' || action === 'expand') {
            setCollapsed(action === 'collapse');
        }
    });
    // Links open the news overlay above the current page.
    root.addEventListener('click', (e) => {
        const link = e.target.closest('a.liw-item, a.liw-title');
        if (!link || typeof cfg.openNews !== 'function') {
            return;
        }
        const item = link.classList.contains('liw-item') ? items[current] : null;
        if (cfg.openNews(item ? item.id : '', e)) {
            e.preventDefault();
        }
    });
    root.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && !state.collapsed) {
            e.preventDefault();
            setCollapsed(true);
        }
    });
    root.addEventListener('mouseenter', () => {
        paused = true;
    });
    root.addEventListener('mouseleave', () => {
        paused = false;
    });
    root.addEventListener('focusin', () => {
        paused = true;
    });
    root.addEventListener('focusout', () => {
        paused = false;
    });
    initResize(root.querySelector('.liw-resize'));
    window.addEventListener('resize', applyLayout);
};

/**
 * Shows the news window.
 *
 * @param {Object} data Page data.
 */
export const show = (data) => {
    cfg = data;
    str = data.strings || {};
    state.position = POSITIONS.indexOf(data.widget.position) !== -1 ? data.widget.position : 'bottom-left';
    state.collapsed = !!data.widget.collapsed;
    state.width = parseInt(data.widget.width, 10) || 340;
    state.height = parseInt(data.widget.height, 10) || 260;
    if (root) {
        root.hidden = false;
        applyLayout();
        return;
    }
    build();
    applyLayout();
    load();
};

/**
 * Removes the news window.
 */
export const hide = () => {
    stopTimer();
    window.removeEventListener('resize', applyLayout);
    if (root) {
        root.remove();
        root = null;
    }
};

/**
 * Changes the position.
 *
 * @param {String} position
 */
export const setPosition = (position) => {
    if (POSITIONS.indexOf(position) !== -1) {
        state.position = position;
        if (cfg) {
            cfg.widget.position = position;
        }
        applyLayout();
    }
};

/**
 * Restores the default size.
 */
export const resetSize = () => {
    if (!cfg) {
        return;
    }
    state.width = parseInt(cfg.widget.defaultWidth, 10) || 340;
    state.height = parseInt(cfg.widget.defaultHeight, 10) || 260;
    state.collapsed = false;
    applyLayout();
    persistState();
};

/**
 * Current state.
 *
 * @returns {Object}
 */
export const getState = () => Object.assign({}, state);
