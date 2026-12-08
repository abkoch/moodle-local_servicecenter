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
 * News page: search, sort, filter, page through the articles and close the page (Escape).
 *
 * @module     local_servicecenter/news
 * @author     Andreas Koch (abkoch@posteo.de)
 * @copyright  2026 Andreas Koch (abkoch@posteo.de)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Normalises a text for searching (lower case, without diacritics).
 *
 * @param {String} text
 * @returns {String}
 */
const normalise = (text) => String(text || '').toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '');

/**
 * Page to return to when the news page is closed.
 *
 * @param {String} returnurl
 * @returns {String}
 */
const getReturnUrl = (returnurl) => {
    if (returnurl) {
        return returnurl;
    }
    try {
        const referrer = new URL(document.referrer);
        if (referrer.origin === window.location.origin && referrer.pathname.indexOf('/local/servicecenter/news.php') === -1) {
            return document.referrer;
        }
    } catch (e) {
        // No usable referrer.
    }
    return window.M && window.M.cfg ? window.M.cfg.wwwroot + '/' : '/';
};

/**
 * Sets up a news view (news page or overlay).
 *
 * @param {HTMLElement} root Element with data-region="local-servicecenter-news".
 * @param {String} activeid Id of the initially shown item.
 * @param {Object} options {close: Function, updateUrl: Boolean}
 * @returns {Function} Function removing the global event listeners.
 */
export const setup = (root, activeid, options) => {
    const close = options.close;
    const listeners = [];
    const listen = (target, type, handler) => {
        target.addEventListener(type, handler);
        listeners.push([target, type, handler]);
    };
    const destroy = () => listeners.forEach(([target, type, handler]) => target.removeEventListener(type, handler));
    root.querySelector('[data-action="close"]').addEventListener('click', (e) => {
        e.preventDefault();
        close();
    });

    const entries = Array.from(root.querySelectorAll('.local-servicecenter-news-entry'));
    const groups = Array.from(root.querySelectorAll('.local-servicecenter-news-group'));
    const articles = {};
    root.querySelectorAll('.local-servicecenter-news-article').forEach((article) => {
        articles[article.dataset.id] = article;
    });
    if (!entries.length) {
        listen(document, 'keydown', (e) => {
            if (e.key === 'Escape' && !document.querySelector('.modal.show, .dropdown-menu.show')) {
                e.preventDefault();
                close();
            }
        });
        return destroy;
    }
    entries.forEach((entry) => {
        entry.dataset.norm = normalise(entry.dataset.search);
    });

    const search = root.querySelector('[data-region="search"]');
    const sort = root.querySelector('[data-region="sort"]');
    const source = root.querySelector('[data-region="source"]');
    const counter = root.querySelector('[data-region="current"]');
    const totalEl = root.querySelector('[data-region="total"]');
    const countEl = root.querySelector('[data-region="count"]');
    const noresults = root.querySelector('[data-region="noresults"]');
    const detailempty = root.querySelector('[data-region="detailempty"]');
    const pager = root.querySelector('.local-servicecenter-news-pager');
    const prev = root.querySelector('[data-action="prev"]');
    const next = root.querySelector('[data-action="next"]');
    const detail = root.querySelector('.local-servicecenter-news-detail');
    let order = [];
    let current = null;

    const comparators = {
        newest: (a, b) => (b.dataset.time - a.dataset.time),
        oldest: (a, b) => (a.dataset.time - b.dataset.time),
        az: (a, b) => a.dataset.title.localeCompare(b.dataset.title),
        za: (a, b) => b.dataset.title.localeCompare(a.dataset.title),
    };

    const show = (id, focusEntry, scrollDetail) => {
        const index = order.indexOf(id);
        if (index === -1) {
            return;
        }
        current = id;
        entries.forEach((entry) => {
            const on = entry.dataset.id === id;
            entry.classList.toggle('active', on);
            entry.setAttribute('aria-selected', on ? 'true' : 'false');
            entry.tabIndex = on ? 0 : -1;
            if (on) {
                entry.scrollIntoView({block: 'nearest'});
                if (focusEntry) {
                    entry.focus();
                }
            }
        });
        Object.keys(articles).forEach((key) => {
            articles[key].hidden = key !== id;
        });
        counter.textContent = String(index + 1);
        prev.disabled = index === 0;
        next.disabled = index === order.length - 1;
        if (scrollDetail && window.matchMedia('(max-width: 991.98px)').matches) {
            detail.scrollIntoView({behavior: 'smooth', block: 'start'});
        }
        if (!options.updateUrl) {
            return;
        }
        try {
            const url = new URL(window.location.href);
            url.searchParams.set('item', id);
            window.history.replaceState(null, '', url.toString());
        } catch (e) {
            // Ignore.
        }
    };

    const apply = () => {
        const query = normalise(search.value).trim().split(/\s+/).filter((w) => w !== '');
        const sourcekey = source ? source.value : '';
        const compare = comparators[sort.value] || comparators.newest;
        order = [];
        groups.forEach((group) => {
            const list = group.querySelector('.local-servicecenter-news-items');
            const visible = [];
            Array.from(list.children).sort(compare).forEach((entry) => {
                list.appendChild(entry);
                const match = (!sourcekey || entry.dataset.source === sourcekey) &&
                    query.every((word) => entry.dataset.norm.indexOf(word) !== -1);
                entry.hidden = !match;
                if (match) {
                    visible.push(entry.dataset.id);
                }
            });
            group.hidden = visible.length === 0;
            order = order.concat(visible);
        });
        countEl.textContent = String(order.length);
        totalEl.textContent = String(order.length);
        noresults.hidden = order.length > 0;
        detailempty.hidden = order.length > 0;
        pager.hidden = order.length === 0;
        if (!order.length) {
            Object.keys(articles).forEach((key) => {
                articles[key].hidden = true;
            });
            current = null;
            return;
        }
        show(order.indexOf(current) !== -1 ? current : order[0], false, false);
    };

    const step = (delta) => {
        const index = order.indexOf(current) + delta;
        if (index >= 0 && index < order.length) {
            show(order[index], false, false);
        }
    };

    entries.forEach((entry) => {
        entry.addEventListener('click', () => show(entry.dataset.id, false, true));
        entry.addEventListener('keydown', (e) => {
            const index = order.indexOf(current);
            const keys = {ArrowDown: index + 1, ArrowUp: index - 1, Home: 0, End: order.length - 1};
            if (Object.prototype.hasOwnProperty.call(keys, e.key)) {
                e.preventDefault();
                const nextindex = Math.max(0, Math.min(order.length - 1, keys[e.key]));
                show(order[nextindex], true, false);
            } else if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                show(entry.dataset.id, false, true);
            }
        });
    });
    prev.addEventListener('click', () => step(-1));
    next.addEventListener('click', () => step(1));
    let searchTimer = null;
    search.addEventListener('input', () => {
        window.clearTimeout(searchTimer);
        searchTimer = window.setTimeout(apply, 150);
    });
    sort.addEventListener('change', apply);
    if (source) {
        source.addEventListener('change', apply);
    }

    listen(document, 'keydown', (e) => {
        const tag = (e.target.tagName || '').toLowerCase();
        const editing = tag === 'input' || tag === 'textarea' || tag === 'select' || e.target.isContentEditable;
        if (e.key === 'Escape') {
            // Escape first closes open dialogs and menus.
            if (document.querySelector('.modal.show, .dropdown-menu.show, .local-servicecenter-flyout.show')) {
                return;
            }
            if (e.target === search && search.value !== '') {
                search.value = '';
                apply();
                return;
            }
            e.preventDefault();
            close();
            return;
        }
        if (editing || e.altKey || e.ctrlKey || e.metaKey) {
            return;
        }
        if (e.key === 'ArrowLeft') {
            step(-1);
        } else if (e.key === 'ArrowRight') {
            step(1);
        } else if (e.key === '/') {
            e.preventDefault();
            search.focus();
        }
    });

    // Touch swipe on the article.
    let startX = null;
    detail.addEventListener('touchstart', (e) => {
        startX = e.touches[0].clientX;
    }, {passive: true});
    detail.addEventListener('touchend', (e) => {
        if (startX === null) {
            return;
        }
        const dx = e.changedTouches[0].clientX - startX;
        startX = null;
        if (Math.abs(dx) > 60) {
            step(dx < 0 ? 1 : -1);
        }
    }, {passive: true});

    // Hide images that cannot be loaded.
    root.querySelectorAll('.local-servicecenter-news-hero img, .local-servicecenter-news-thumb img').forEach((img) => {
        img.addEventListener('error', () => {
            const box = img.closest('.local-servicecenter-news-hero');
            if (box) {
                box.remove();
            } else {
                img.remove();
            }
        });
    });

    current = activeid;
    apply();
    const active = root.querySelector('.local-servicecenter-news-entry.active');
    if (active && options.focus) {
        active.focus();
    }
    return destroy;
};

/**
 * Initialise the news page.
 *
 * @param {String} activeid Id of the initially shown item.
 * @param {String} returnurl Page to return to.
 */
export const init = (activeid, returnurl) => {
    const root = document.querySelector('.local-servicecenter-news:not(.is-overlay)');
    if (!root) {
        return;
    }
    const target = getReturnUrl(returnurl);
    root.querySelector('[data-action="close"]').href = target;
    setup(root, activeid, {
        updateUrl: true,
        close: () => {
            window.location.href = target;
        },
    });
};
