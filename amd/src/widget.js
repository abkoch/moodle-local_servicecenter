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
import Templates from 'core/templates';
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
let renderToken = 0;
let building = false;
let wanted = false;
const state = {position: 'bottom-left', collapsed: false, width: 340, height: 260};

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
 * Renders the current item (template local_servicecenter/widget_item).
 *
 * @returns {Promise}
 */
const render = async() => {
    if (!root) {
        return;
    }
    const token = ++renderToken;
    const body = root.querySelector('[data-region="body"]');
    const counter = root.querySelector('[data-region="count"]');
    root.querySelector('[data-region="badge"]').textContent = items.length ? String(items.length) : '';
    root.classList.toggle('liw-noitems', !items.length);
    const item = items[current];
    const context = item ? {
        hasitem: true,
        url: itemUrl(item),
        image: item.image,
        date: item.date,
        source: item.source,
        showsource: multiple && !!item.source,
        title: item.title,
        summary: item.summary,
    } : {hasitem: false, empty: str.widget_empty};
    const {html, js} = await Templates.renderForPromise('local_servicecenter/widget_item', context);
    if (!root || token !== renderToken) {
        return;
    }
    Templates.replaceNodeContents(body, html, js);
    body.querySelectorAll('img').forEach((img) => {
        img.addEventListener('error', () => {
            const box = img.closest('.liw-img');
            if (box) {
                box.remove();
            }
        });
    });
    counter.textContent = item ? (current + 1) + ' / ' + items.length : '';
};

/**
 * Renders and logs errors.
 */
const update = () => {
    render().catch((e) => window.console.error(e));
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
    update();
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
        update();
        startTimer();
        return items;
    }).catch(() => {
        items = [];
        update();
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
 * Builds the DOM (template local_servicecenter/widget).
 *
 * @returns {Promise}
 */
const build = async() => {
    const listurl = new URL(cfg.newsUrl, window.location.href);
    listurl.searchParams.set('returnurl', window.location.href);
    const {html, js} = await Templates.renderForPromise('local_servicecenter/widget', {
        newsurl: listurl.toString(),
        title: str.widget_title,
        expand: str.widget_expand,
        open: str.widget_open,
        prev: str.widget_prev,
        next: str.widget_next,
        collapse: str.widget_collapse,
        resize: str.widget_resize,
        loading: str.loading,
    });
    root = document.createElement('section');
    root.className = 'local-servicecenter-widget';
    root.setAttribute('aria-label', str.widget_title);
    Templates.replaceNodeContents(root, html, js);
    document.body.appendChild(root);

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
 * Builds the window and loads the news.
 */
const start = async() => {
    try {
        await build();
        if (!wanted) {
            hide();
            return;
        }
        applyLayout();
        load();
    } catch (e) {
        window.console.error(e);
    } finally {
        building = false;
    }
};

/**
 * Shows the news window.
 *
 * @param {Object} data Page data.
 */
export const show = (data) => {
    wanted = true;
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
    if (building) {
        return;
    }
    building = true;
    start();
};

/**
 * Removes the news window.
 */
export const hide = () => {
    wanted = false;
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
