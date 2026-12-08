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
 * Information centre menu: switches, pages submenu, settings dialog, news window, season and special design.
 *
 * @module     local_servicecenter/main
 * @author     Andreas Koch (abkoch@posteo.de)
 * @copyright  2026 Andreas Koch (abkoch@posteo.de)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import $ from 'jquery';
import ModalSaveCancel from 'core/modal_save_cancel';
import ModalEvents from 'core/modal_events';
import * as Prefs from 'local_servicecenter/prefs';
import * as Widget from 'local_servicecenter/widget';
import * as Season from 'local_servicecenter/season';
import * as Overlay from 'local_servicecenter/overlay';

const PREFS = {
    widget: 'local_servicecenter_widget',
    position: 'local_servicecenter_widget_pos',
    state: 'local_servicecenter_widget_state',
    season: 'local_servicecenter_season',
    special: 'local_servicecenter_special',
};
const POSITIONS = ['bottom-left', 'bottom-right', 'top-left', 'top-right'];
let data = null;
let initialised = false;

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
 * Applies the special design live.
 *
 * @param {Boolean} on
 */
const applySpecial = (on) => {
    data.special.enabled = on;
    document.documentElement.classList.toggle('local-servicecenter-special', on);
    const style = document.getElementById('local-servicecenter-special-css');
    if (style) {
        style.media = on ? 'all' : 'not all';
    }
};

/**
 * Applies the season mode live.
 *
 * @param {Boolean} on
 */
const applySeason = (on) => {
    data.season.enabled = on;
    if (on && data.season.season) {
        Season.start(data.season.season, data.season.intensity);
    } else {
        Season.stop();
    }
};

/**
 * Synchronises all switches of a preference.
 *
 * @param {String} key
 * @param {Boolean} on
 */
const syncSwitches = (key, on) => {
    document.querySelectorAll('[data-toggle-pref="' + key + '"]').forEach((input) => {
        input.checked = on;
    });
};

/**
 * Guests store their choices in localStorage only.
 */
const applyGuestOverrides = () => {
    if (data.canSavePrefs) {
        return;
    }
    let value;
    if (data.season.usercontrol) {
        value = Prefs.getLocal(PREFS.season);
        if (value !== undefined) {
            data.season.enabled = !!parseInt(value, 10);
            syncSwitches('season', data.season.enabled);
        }
    }
    if (data.special.usercontrol) {
        value = Prefs.getLocal(PREFS.special);
        if (value !== undefined) {
            applySpecial(!!parseInt(value, 10));
            syncSwitches('special', data.special.enabled);
        }
    }
    if (data.widget.usercontrol) {
        value = Prefs.getLocal(PREFS.widget);
        if (value !== undefined) {
            data.widget.enabled = !!parseInt(value, 10);
        }
    }
    value = Prefs.getLocal(PREFS.position);
    if (value !== undefined && POSITIONS.indexOf(value) !== -1) {
        data.widget.position = value;
    }
    value = Prefs.getLocal(PREFS.state);
    if (typeof value === 'string' && /^[01],\d+,\d+$/.test(value)) {
        const parts = value.split(',');
        data.widget.collapsed = parts[0] === '1';
        data.widget.width = parseInt(parts[1], 10);
        data.widget.height = parseInt(parts[2], 10);
    }
};

/**
 * Switches inside the dropdown (season / special design).
 */
const initSwitches = () => {
    document.querySelectorAll('[data-toggle-pref]').forEach((input) => {
        input.addEventListener('change', () => {
            const key = input.getAttribute('data-toggle-pref');
            const on = input.checked;
            syncSwitches(key, on);
            const reload = data.reloadOnToggle && data.reloadOnToggle[key];
            if (key === 'season') {
                applySeason(on);
            } else if (key === 'special') {
                applySpecial(on);
            }
            Prefs.save(PREFS[key], on ? 1 : 0).then(() => {
                if (reload) {
                    window.location.reload();
                }
                return true;
            }).catch(() => false);
        });
    });
    // Keep the dropdown open while using the switches.
    document.querySelectorAll('.local-servicecenter-toggles').forEach((el) => {
        el.addEventListener('click', (e) => e.stopPropagation());
    });
};

/**
 * Pages submenu. The submenu is shown as fly-out attached to the body, so that it is not clipped by the
 * scroll container of the dropdown (theme Boost limits the height of navbar dropdowns).
 *
 * @param {HTMLElement} sub
 */
const initSubmenu = (sub) => {
    const toggle = sub.querySelector('.local-servicecenter-submenu-toggle');
    const menu = sub.querySelector('.local-servicecenter-submenu-menu');
    const dropdown = sub.closest('.dropdown-menu');
    let closeTimer = null;

    const isNarrow = () => window.matchMedia('(max-width: 575.98px)').matches;

    const place = () => {
        const r = toggle.getBoundingClientRect();
        const d = (dropdown || toggle).getBoundingClientRect();
        const w = menu.offsetWidth;
        const h = menu.offsetHeight;
        let left = d.left - w - 6;
        if (left < 8) {
            left = Math.min(d.right + 6, window.innerWidth - w - 8);
        }
        const top = Math.max(8, Math.min(r.top - 6, window.innerHeight - h - 8));
        menu.style.left = Math.max(8, left) + 'px';
        menu.style.top = top + 'px';
    };

    const close = () => {
        window.clearTimeout(closeTimer);
        sub.classList.remove('open');
        menu.classList.remove('show');
        toggle.setAttribute('aria-expanded', 'false');
    };

    const open = () => {
        window.clearTimeout(closeTimer);
        if (isNarrow()) {
            if (menu.parentNode !== sub) {
                sub.appendChild(menu);
            }
            menu.classList.remove('local-servicecenter-flyout');
            menu.style.left = '';
            menu.style.top = '';
        } else {
            if (menu.parentNode !== document.body) {
                document.body.appendChild(menu);
            }
            menu.classList.add('local-servicecenter-flyout');
        }
        sub.classList.add('open');
        menu.classList.add('show');
        toggle.setAttribute('aria-expanded', 'true');
        if (!isNarrow()) {
            place();
        }
    };

    const scheduleClose = () => {
        window.clearTimeout(closeTimer);
        closeTimer = window.setTimeout(close, 300);
    };

    const focusLink = (index) => {
        const links = Array.from(menu.querySelectorAll('a'));
        if (links.length) {
            links[(index + links.length) % links.length].focus();
        }
    };

    toggle.addEventListener('mouseenter', () => {
        if (!isNarrow()) {
            open();
        }
    });
    toggle.addEventListener('mouseleave', scheduleClose);
    menu.addEventListener('mouseenter', () => window.clearTimeout(closeTimer));
    menu.addEventListener('mouseleave', () => {
        if (!isNarrow()) {
            scheduleClose();
        }
    });
    toggle.addEventListener('click', (e) => {
        e.preventDefault();
        e.stopPropagation();
        if (menu.classList.contains('show')) {
            close();
        } else {
            open();
        }
    });
    toggle.addEventListener('keydown', (e) => {
        if (['ArrowLeft', 'ArrowRight', 'Enter', ' '].indexOf(e.key) !== -1) {
            e.preventDefault();
            e.stopPropagation();
            open();
            focusLink(0);
        }
    });
    menu.addEventListener('keydown', (e) => {
        const links = Array.from(menu.querySelectorAll('a'));
        const index = links.indexOf(document.activeElement);
        if (e.key === 'Escape' || e.key === 'ArrowRight' || e.key === 'Tab') {
            if (e.key !== 'Tab') {
                e.preventDefault();
            }
            e.stopPropagation();
            close();
            toggle.focus();
        } else if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
            e.preventDefault();
            e.stopPropagation();
            focusLink(e.key === 'ArrowDown' ? index + 1 : index - 1);
        }
    });
    menu.addEventListener('click', (e) => {
        e.stopPropagation();
        if (e.target.closest('a')) {
            window.setTimeout(close, 0);
        }
    });
    document.addEventListener('click', (e) => {
        if (menu.classList.contains('show') && !menu.contains(e.target) && !toggle.contains(e.target)) {
            close();
        }
    });
    window.addEventListener('resize', close);
    $(sub.closest('.local-servicecenter-navbar')).on('hide.bs.dropdown', close);
};

/**
 * HTML of the settings dialog.
 *
 * @returns {String}
 */
const settingsBody = () => {
    const s = data.strings;
    const w = data.widget;
    let html = '<div class="local-servicecenter-settings">';
    if (w.usercontrol) {
        html += '<label class="local-servicecenter-switch-row local-servicecenter-settings-row"' +
            ' for="local-servicecenter-set-widget">' +
            '<span class="local-servicecenter-item-icon"><i class="fa-solid fa-window-restore" aria-hidden="true"></i></span>' +
            '<span class="local-servicecenter-item-label">' + esc(s.settings_widget_show) +
            '<small class="local-servicecenter-sublabel">' + esc(s.settings_widget_show_help) + '</small></span>' +
            '<span class="local-servicecenter-switch"><input type="checkbox" role="switch" id="local-servicecenter-set-widget"' +
            (w.enabled ? ' checked' : '') + '><span class="local-servicecenter-switch-slider" aria-hidden="true"></span></span>' +
            '</label>';
    } else if (w.mode === 'always') {
        html += '<div class="alert alert-info">' + esc(s.settings_widget_forced) + '</div>';
    }
    const disabled = w.usercontrol && !w.enabled ? ' disabled' : '';
    html += '<fieldset class="local-servicecenter-posgrid" data-region="positions"' + disabled +
        '><legend>' + esc(s.settings_position) + '</legend><div class="local-servicecenter-posgrid-items">';
    ['top-left', 'top-right', 'bottom-left', 'bottom-right'].forEach((pos) => {
        html += '<label class="local-servicecenter-poscard">' +
            '<input type="radio" name="local-servicecenter-position" value="' + pos + '"' +
            (w.position === pos ? ' checked' : '') + '>' +
            '<span class="local-servicecenter-poscard-screen" aria-hidden="true">' +
            '<span class="local-servicecenter-poscard-win pos-' + pos +
            '"></span></span><span class="local-servicecenter-poscard-label">' + esc(s['pos_' + pos]) + '</span></label>';
    });
    html += '</div></fieldset>';
    html += '<button type="button" class="btn btn-link px-0" data-action="local-servicecenter-resetsize">' +
        '<i class="fa-solid fa-up-right-and-down-left-from-center" aria-hidden="true"></i> ' +
        esc(s.settings_resetsize) + '</button></div>';
    return html;
};

/**
 * Saves the settings dialog.
 *
 * @param {HTMLElement} root
 * @returns {Promise}
 */
const saveSettings = (root) => {
    const promises = [];
    const checked = root.querySelector('input[name="local-servicecenter-position"]:checked');
    const position = checked ? checked.value : data.widget.position;
    if (position !== data.widget.position) {
        data.widget.position = position;
        promises.push(Prefs.save(PREFS.position, position));
        Widget.setPosition(position);
    }
    const widgetSwitch = root.querySelector('#local-servicecenter-set-widget');
    if (widgetSwitch && widgetSwitch.checked !== data.widget.enabled) {
        data.widget.enabled = widgetSwitch.checked;
        promises.push(Prefs.save(PREFS.widget, data.widget.enabled ? 1 : 0));
    }
    if (data.widget.enabled && data.widget.available) {
        const st = Widget.getState();
        Object.assign(data.widget, {width: st.width, height: st.height, collapsed: st.collapsed});
        Widget.show(data);
    } else {
        Widget.hide();
    }
    return Promise.all(promises);
};

/**
 * Opens the settings dialog.
 */
const openSettings = async() => {
    const modal = await ModalSaveCancel.create({
        title: data.strings.settings_title,
        body: settingsBody(),
        buttons: {save: data.strings.save},
        removeOnClose: true,
        show: true,
    });
    const root = modal.getRoot()[0];
    const widgetSwitch = root.querySelector('#local-servicecenter-set-widget');
    const grid = root.querySelector('[data-region="positions"]');
    if (widgetSwitch && grid) {
        widgetSwitch.addEventListener('change', () => {
            grid.disabled = !widgetSwitch.checked;
        });
    }
    const reset = root.querySelector('[data-action="local-servicecenter-resetsize"]');
    if (reset) {
        reset.addEventListener('click', () => {
            Widget.resetSize();
            Object.assign(data.widget, {width: data.widget.defaultWidth, height: data.widget.defaultHeight, collapsed: false});
        });
    }
    modal.getRoot().on(ModalEvents.save, () => saveSettings(root));
};

/**
 * Opens the news overlay (not on the news page itself).
 *
 * @param {String} itemid Item to show first (optional).
 * @returns {Boolean} True if the overlay is used.
 */
const openNews = (itemid) => {
    if (document.querySelector('.local-servicecenter-news:not(.is-overlay)')) {
        return false;
    }
    Overlay.open({
        itemid: itemid || '',
        loggedIn: data.loggedIn,
        loading: data.strings.news_loading,
        error: data.strings.news_loaderror,
        close: data.strings.news_close,
    }).catch((err) => window.console.error(err));
    return true;
};

/**
 * Plain left click without modifier keys (others open the link normally, e.g. in a new tab)?
 *
 * @param {MouseEvent} e
 * @returns {Boolean}
 */
const isPlainClick = (e) => e.button === 0 && !e.ctrlKey && !e.metaKey && !e.shiftKey && !e.altKey;

/**
 * Initialise all front end features.
 */
export const init = () => {
    if (initialised) {
        return;
    }
    const el = document.getElementById('local-servicecenter-data');
    if (!el) {
        return;
    }
    try {
        data = JSON.parse(el.textContent);
    } catch (e) {
        return;
    }
    initialised = true;
    Prefs.init(data);
    applyGuestOverrides();
    initSwitches();
    document.querySelectorAll('[data-region="local-servicecenter-submenu"]').forEach(initSubmenu);
    document.querySelectorAll('[data-action="local-servicecenter-settings"]').forEach((btn) => {
        btn.addEventListener('click', (e) => {
            e.preventDefault();
            openSettings().catch((err) => window.console.error(err));
        });
    });
    document.querySelectorAll('[data-action="local-servicecenter-news"]').forEach((link) => {
        link.addEventListener('click', (e) => {
            if (!isPlainClick(e) || !openNews('')) {
                return;
            }
            e.preventDefault();
            const navbar = link.closest('.local-servicecenter-navbar');
            const menu = link.closest('.dropdown-menu');
            if (navbar && menu && menu.classList.contains('show')) {
                navbar.querySelector('.local-servicecenter-toggle').click();
            }
        });
    });
    data.openNews = (itemid, e) => {
        if (e && !isPlainClick(e)) {
            return false;
        }
        return openNews(itemid);
    };
    if (data.season.season && data.season.enabled) {
        Season.start(data.season.season, data.season.intensity);
    } else {
        Season.stop();
    }
    if (data.widget.available && data.widget.enabled) {
        Widget.show(data);
    }
};
