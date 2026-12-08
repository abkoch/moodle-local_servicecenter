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
 * Season effects: decorative frame (CSS) and subtle particle animation (canvas).
 *
 * @module     local_servicecenter/season
 * @author     Andreas Koch (abkoch@posteo.de)
 * @copyright  2026 Andreas Koch (abkoch@posteo.de)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

const SEASONS = ['winter', 'spring', 'summer', 'autumn', 'custom'];
const COUNTS = {
    winter: {low: 60, medium: 110, high: 180},
    spring: {low: 12, medium: 24, high: 42},
    summer: {low: 14, medium: 26, high: 46},
    autumn: {low: 10, medium: 20, high: 36}
};
const COLORS = {
    spring: ['#f9c5d5', '#f7a8c4', '#fde2ea', '#ffffff', '#f4b6cf'],
    autumn: ['#d2691e', '#e07b1f', '#b5401f', '#c9a227', '#8b4513', '#a0522d']
};

const state = {
    season: null,
    canvas: null,
    ctx: null,
    frame: null,
    particles: [],
    raf: null,
    width: 0,
    height: 0,
    dpr: 1,
    last: 0
};

/**
 * Does the user prefer reduced motion?
 *
 * @returns {Boolean}
 */
const reducedMotion = function() {
    return window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
};

/**
 * Random number.
 *
 * @param {Number} min
 * @param {Number} max
 * @returns {Number}
 */
const rand = function(min, max) {
    return min + Math.random() * (max - min);
};

/**
 * Random list entry.
 *
 * @param {Array} list
 * @returns {*}
 */
const pick = function(list) {
    return list[Math.floor(Math.random() * list.length)];
};

/**
 * Sets the season classes on the html element.
 *
 * @param {String|null} season
 */
const setHtmlClasses = function(season) {
    const cl = document.documentElement.classList;
    cl.remove('local-servicecenter-season');
    SEASONS.forEach(function(s) {
        cl.remove('local-servicecenter-season-' + s);
    });
    if (season) {
        cl.add('local-servicecenter-season', 'local-servicecenter-season-' + season);
    }
    const style = document.getElementById('local-servicecenter-season-css');
    if (style) {
        style.media = season === 'custom' ? 'all' : 'not all';
    }
};

// Pre-rendered snowflake images (drawn once, then only copied - fast).
const sprites = {soft: null, crystals: []};

/**
 * Creates an offscreen canvas.
 *
 * @param {Number} size
 * @param {Function} draw Receives the 2D context.
 * @returns {HTMLCanvasElement}
 */
const makeSprite = function(size, draw) {
    const canvas = document.createElement('canvas');
    canvas.width = size;
    canvas.height = size;
    draw(canvas.getContext('2d'), size);
    return canvas;
};

/**
 * Creates the snowflake images: a soft flake and three crystal variants. A light blue shadow keeps them
 * visible on white page backgrounds.
 */
const createSnowSprites = function() {
    if (sprites.soft) {
        return;
    }
    sprites.soft = makeSprite(64, (ctx, size) => {
        const c = size / 2;
        // Bluish glow for contrast on white, then a white flake with a soft edge.
        const glow = ctx.createRadialGradient(c, c, 0, c, c, size * 0.5);
        glow.addColorStop(0, 'rgba(90, 130, 190, 0.45)');
        glow.addColorStop(0.45, 'rgba(90, 130, 190, 0.25)');
        glow.addColorStop(1, 'rgba(90, 130, 190, 0)');
        ctx.fillStyle = glow;
        ctx.fillRect(0, 0, size, size);
        const flake = ctx.createRadialGradient(c * 0.92, c * 0.88, 0, c, c, size * 0.32);
        flake.addColorStop(0, 'rgba(255, 255, 255, 1)');
        flake.addColorStop(0.7, 'rgba(255, 255, 255, 0.98)');
        flake.addColorStop(1, 'rgba(255, 255, 255, 0)');
        ctx.fillStyle = flake;
        ctx.beginPath();
        ctx.arc(c, c, size * 0.32, 0, Math.PI * 2);
        ctx.fill();
    });
    const branches = [[0.35, 0.18], [0.6, 0.14]];
    for (let variant = 0; variant < 3; variant++) {
        sprites.crystals.push(makeSprite(96, (ctx, size) => {
            const c = size / 2;
            const arm = size * 0.4;
            ctx.translate(c, c);
            ctx.lineCap = 'round';
            ctx.strokeStyle = '#ffffff';
            ctx.shadowColor = 'rgba(30, 70, 135, 0.8)';
            ctx.shadowBlur = 6;
            ctx.lineWidth = size * (variant === 1 ? 0.05 : 0.04);
            for (let i = 0; i < 6; i++) {
                ctx.save();
                ctx.rotate(i * Math.PI / 3);
                ctx.beginPath();
                ctx.moveTo(0, 0);
                ctx.lineTo(0, -arm);
                branches.forEach(([pos, len], index) => {
                    if (variant === 2 && index === 1) {
                        return;
                    }
                    const y = -arm * pos;
                    const l = arm * (variant === 1 ? len * 1.4 : len);
                    ctx.moveTo(0, y);
                    ctx.lineTo(-l, y - l);
                    ctx.moveTo(0, y);
                    ctx.lineTo(l, y - l);
                });
                ctx.stroke();
                ctx.restore();
            }
            ctx.fillStyle = '#ffffff';
            ctx.beginPath();
            ctx.arc(0, 0, size * (variant === 2 ? 0.09 : 0.06), 0, Math.PI * 2);
            ctx.fill();
        }));
    }
};

/**
 * Creates a particle.
 *
 * @param {String} season
 * @param {Boolean} initial Distribute over the whole screen.
 * @returns {Object}
 */
const createParticle = function(season, initial) {
    const w = state.width;
    const h = state.height;
    const p = {
        x: rand(0, w),
        y: initial ? rand(-h, h) : rand(-60, -10),
        phase: rand(0, Math.PI * 2),
        rot: rand(0, Math.PI * 2),
        vrot: rand(-0.02, 0.02)
    };
    switch (season) {
        case 'winter':
            // Soft flakes and some crystals; bigger flakes are nearer and therefore faster.
            p.crystal = Math.random() < 0.3;
            p.variant = Math.floor(Math.random() * 3);
            p.size = p.crystal ? rand(14, 28) : rand(8, 20);
            p.vy = rand(0.4, 0.7) + p.size / 26;
            p.sway = rand(0.3, 1.1);
            p.alpha = rand(0.75, 1);
            p.vrot = rand(-0.012, 0.012);
            if (initial) {
                p.y = rand(-h * 0.1, h);
            }
            break;
        case 'spring':
            p.r = rand(4, 8);
            p.vy = rand(0.4, 1);
            p.sway = rand(0.6, 1.4);
            p.alpha = rand(0.7, 0.95);
            p.color = pick(COLORS.spring);
            break;
        case 'summer':
            p.y = initial ? rand(0, h) : h + rand(10, 60);
            p.r = rand(1.2, 3.2);
            p.vy = -rand(0.15, 0.5);
            p.sway = rand(0.2, 0.6);
            p.alpha = rand(0.35, 0.8);
            break;
        case 'autumn':
            p.r = rand(6, 11);
            p.vy = rand(0.5, 1.2);
            p.sway = rand(0.8, 1.8);
            p.alpha = rand(0.75, 0.95);
            p.vrot = rand(-0.04, 0.04);
            p.color = pick(COLORS.autumn);
            break;
    }
    return p;
};

/**
 * Draws a particle.
 *
 * @param {CanvasRenderingContext2D} ctx
 * @param {Object} p
 * @param {String} season
 * @param {Number} t Time stamp.
 */
const drawParticle = function(ctx, p, season, t) {
    ctx.globalAlpha = p.alpha;
    if (season === 'winter') {
        const sprite = p.crystal ? sprites.crystals[p.variant] : sprites.soft;
        if (p.crystal) {
            ctx.save();
            ctx.translate(p.x, p.y);
            ctx.rotate(p.rot);
            ctx.drawImage(sprite, -p.size / 2, -p.size / 2, p.size, p.size);
            ctx.restore();
        } else {
            ctx.drawImage(sprite, p.x - p.size / 2, p.y - p.size / 2, p.size, p.size);
        }
    } else if (season === 'spring') {
        ctx.save();
        ctx.translate(p.x, p.y);
        ctx.rotate(p.rot);
        ctx.fillStyle = p.color;
        ctx.beginPath();
        ctx.ellipse(0, 0, p.r, p.r * 0.55, 0, 0, Math.PI * 2);
        ctx.fill();
        ctx.fillStyle = 'rgba(255,255,255,0.5)';
        ctx.beginPath();
        ctx.ellipse(-p.r * 0.25, -p.r * 0.1, p.r * 0.35, p.r * 0.18, 0, 0, Math.PI * 2);
        ctx.fill();
        ctx.restore();
    } else if (season === 'summer') {
        const flicker = 0.6 + 0.4 * Math.sin(t / 400 + p.phase);
        const grad = ctx.createRadialGradient(p.x, p.y, 0, p.x, p.y, p.r * 4);
        grad.addColorStop(0, 'rgba(255, 236, 150,' + (0.9 * flicker) + ')');
        grad.addColorStop(0.4, 'rgba(255, 200, 80,' + (0.35 * flicker) + ')');
        grad.addColorStop(1, 'rgba(255, 190, 60, 0)');
        ctx.fillStyle = grad;
        ctx.beginPath();
        ctx.arc(p.x, p.y, p.r * 4, 0, Math.PI * 2);
        ctx.fill();
    } else if (season === 'autumn') {
        const s = p.r;
        ctx.save();
        ctx.translate(p.x, p.y);
        ctx.rotate(p.rot);
        ctx.scale(1, 0.75 + 0.25 * Math.sin(t / 300 + p.phase));
        ctx.fillStyle = p.color;
        ctx.beginPath();
        ctx.moveTo(0, -s);
        ctx.quadraticCurveTo(s * 0.95, -s * 0.35, 0, s);
        ctx.quadraticCurveTo(-s * 0.95, -s * 0.35, 0, -s);
        ctx.fill();
        ctx.strokeStyle = 'rgba(90, 40, 10, 0.55)';
        ctx.lineWidth = 1;
        ctx.beginPath();
        ctx.moveTo(0, -s * 0.8);
        ctx.lineTo(0, s * 1.25);
        ctx.stroke();
        ctx.restore();
    }
    ctx.globalAlpha = 1;
};

/**
 * Adapts the canvas to the window size.
 */
const resize = function() {
    if (!state.canvas) {
        return;
    }
    state.dpr = Math.min(window.devicePixelRatio || 1, 2);
    state.width = window.innerWidth;
    state.height = window.innerHeight;
    state.canvas.width = Math.round(state.width * state.dpr);
    state.canvas.height = Math.round(state.height * state.dpr);
    state.canvas.style.width = state.width + 'px';
    state.canvas.style.height = state.height + 'px';
    state.ctx.setTransform(state.dpr, 0, 0, state.dpr, 0, 0);
};

/**
 * Animation loop.
 *
 * @param {Number} t
 */
const loop = function(t) {
    state.raf = window.requestAnimationFrame(loop);
    if (document.hidden) {
        return;
    }
    const dt = state.last ? Math.min(3, (t - state.last) / 16.7) : 1;
    state.last = t;
    const ctx = state.ctx;
    const season = state.season;
    ctx.clearRect(0, 0, state.width, state.height);
    for (let i = 0; i < state.particles.length; i++) {
        const p = state.particles[i];
        p.phase += 0.01 * dt;
        p.y += p.vy * dt;
        p.x += Math.sin(p.phase) * p.sway * 0.5 * dt;
        p.rot += p.vrot * dt;
        const out = season === 'summer' ? p.y < -40 : p.y > state.height + 30;
        if (out || p.x < -40 || p.x > state.width + 40) {
            state.particles[i] = createParticle(season, false);
            continue;
        }
        drawParticle(ctx, p, season, t);
    }
};

/**
 * Resize handler.
 */
const onResize = function() {
    resize();
};

/**
 * Starts the particle animation.
 *
 * @param {String} season
 * @param {String} intensity
 */
const startAnimation = function(season, intensity) {
    if (!COUNTS[season] || reducedMotion()) {
        return;
    }
    const canvas = document.createElement('canvas');
    canvas.className = 'local-servicecenter-season-canvas';
    canvas.setAttribute('aria-hidden', 'true');
    document.body.appendChild(canvas);
    state.canvas = canvas;
    state.ctx = canvas.getContext('2d');
    resize();
    if (season === 'winter') {
        createSnowSprites();
    }
    const base = COUNTS[season][intensity] || COUNTS[season].medium;
    const scale = Math.max(0.35, Math.min(1.5, (state.width * state.height) / (1440 * 900)));
    const count = Math.round(base * scale);
    state.particles = [];
    for (let i = 0; i < count; i++) {
        state.particles.push(createParticle(season, true));
    }
    state.last = 0;
    state.raf = window.requestAnimationFrame(loop);
    window.addEventListener('resize', onResize);
};

/**
 * Stops all season effects.
 */
export const stop = function() {
    if (state.raf) {
        window.cancelAnimationFrame(state.raf);
        state.raf = null;
    }
    window.removeEventListener('resize', onResize);
    if (state.canvas) {
        state.canvas.remove();
        state.canvas = null;
        state.ctx = null;
    }
    if (state.frame) {
        state.frame.remove();
        state.frame = null;
    }
    state.particles = [];
    state.season = null;
    setHtmlClasses(null);
};

/**
 * Starts the effects of a season.
 *
 * @param {String} season
 * @param {String} intensity
 */
export const start = function(season, intensity) {
    stop();
    if (SEASONS.indexOf(season) === -1) {
        return;
    }
    state.season = season;
    setHtmlClasses(season);
    if (season !== 'custom') {
        const frame = document.createElement('div');
        frame.className = 'local-servicecenter-season-frame';
        frame.setAttribute('aria-hidden', 'true');
        document.body.appendChild(frame);
        state.frame = frame;
    }
    startAnimation(season, intensity || 'medium');
};
