// نمودار خطی چندسری با SVG: راست‌به‌چپ (قدیمی‌ترین نقطه سمت راست)، محور عدد سمت راست، ارقام فارسی.
// هر عدد دقیقاً همان مقداری است که سرور فرستاده؛ هیچ درون‌یابی‌ای روی «مقدار» انجام نمی‌شود (فقط شکل منحنی نرم است).
// دسترسی‌پذیری: فوکوس با Tab، حرکت با کلیدهای چپ/راست/Home/End، خواندن مقدار با ناحیه‌ی aria-live و جدول داده در کنار نمودار.
import { clamp, el, monotonePath, niceScale } from './svg.js';

const PAD = { top: 14, right: 46, bottom: 30, left: 10 };
const FALLBACK = { width: 640, height: 288 };

export const MARKERS = { users: 'circle', songs: 'square', comments: 'triangle', likes: 'diamond' };

export function marker(shape, cx, cy, r, className) {
    const attrs = { class: className };

    if (shape === 'square') return el('rect', { ...attrs, x: cx - r, y: cy - r, width: r * 2, height: r * 2, rx: 1 });
    if (shape === 'triangle') return el('polygon', { ...attrs, points: `${cx},${cy - r - 1} ${cx + r + 1},${cy + r} ${cx - r - 1},${cy + r}` });
    if (shape === 'diamond') return el('polygon', { ...attrs, points: `${cx},${cy - r - 1} ${cx + r + 1},${cy} ${cx},${cy + r + 1} ${cx - r - 1},${cy}` });

    return el('circle', { ...attrs, cx, cy, r });
}

export function createLineChart(host, { format = (n) => String(n) } = {}) {
    let data = { labels: [], titles: [], datasets: [] };
    let hidden = new Set();
    let layout = null;
    let active = null;
    let intro = false;

    const svg = el('svg', { class: 'sc-svg', 'aria-hidden': 'true', focusable: 'false' });
    const tooltip = document.createElement('div');
    tooltip.className = 'sc-tooltip';
    tooltip.hidden = true;
    const live = document.createElement('div');
    live.className = 'sr-only';
    live.setAttribute('aria-live', 'polite');

    host.replaceChildren(svg, tooltip, live);
    host.tabIndex = 0;
    host.setAttribute('role', 'group');
    if (host.dataset.label) host.setAttribute('aria-label', host.dataset.label);

    const visibleSets = () => data.datasets.filter((set) => !hidden.has(set.key));
    const count = () => data.labels.length;

    function measure() {
        return {
            width: host.clientWidth || FALLBACK.width,
            height: host.clientHeight || FALLBACK.height,
        };
    }

    function render() {
        const { width, height } = measure();
        const n = count();
        const sets = visibleSets();
        const plotW = width - PAD.left - PAD.right;
        const plotH = height - PAD.top - PAD.bottom;
        const max = sets.reduce((m, set) => Math.max(m, ...set.data, 0), 0);
        const scale = niceScale(max);

        const x = (i) => (n <= 1 ? PAD.left + plotW / 2 : PAD.left + plotW * (1 - i / (n - 1)));
        const y = (v) => PAD.top + plotH * (1 - v / scale.top);

        layout = { width, height, plotW, plotH, x, y, n };

        svg.replaceChildren();
        svg.setAttribute('viewBox', `0 0 ${width} ${height}`);

        const grid = el('g', { class: 'sc-grid' });
        const axis = el('g', { class: 'sc-axis' });

        scale.ticks.forEach((tick) => {
            grid.append(el('line', { x1: PAD.left, x2: width - PAD.right, y1: y(tick), y2: y(tick) }));
            const label = el('text', { x: width - PAD.right + 8, y: y(tick), 'text-anchor': 'start', 'dominant-baseline': 'central' });
            label.textContent = format(tick);
            axis.append(label);
        });

        const labelCount = n <= 1 ? 1 : clamp(Math.floor(plotW / 78), 2, 8);

        for (let k = 0; k < labelCount && n > 0; k++) {
            const i = labelCount === 1 ? 0 : Math.round((k * (n - 1)) / (labelCount - 1));
            const px = x(i);
            const anchor = px < PAD.left + 26 ? 'end' : px > width - PAD.right - 26 ? 'start' : 'middle'; // SVG در RTL: start=راست، end=چپ
            const label = el('text', { x: px, y: height - 8, 'text-anchor': anchor });
            label.textContent = data.labels[i];
            axis.append(label);
        }

        const plot = el('g', { class: `sc-plot${intro ? ' is-intro' : ''}` });

        sets.forEach((set) => {
            const points = set.data.map((value, i) => [x(i), y(value)]);
            const line = monotonePath(points);

            if (sets.length === 1 && points.length > 1) {
                const base = y(0);
                plot.append(el('path', {
                    class: `sc-area sc-area--${set.key}`,
                    d: `${line}L${points[points.length - 1][0]},${base}L${points[0][0]},${base}Z`,
                }));
            }

            plot.append(el('path', { class: `sc-line sc-line--${set.key}`, d: line, 'data-key': set.key }));

            if (points.length === 1) {
                plot.append(marker(MARKERS[set.key], points[0][0], points[0][1], 4, `sc-marker sc-marker--${set.key}`));
            }
        });

        const guide = el('line', { class: 'sc-guide', y1: PAD.top, y2: PAD.top + plotH, hidden: true });
        const dots = el('g', { class: 'sc-dots' });
        const hit = el('rect', { class: 'sc-hit', x: PAD.left, y: 0, width: plotW, height, fill: 'transparent' });

        svg.append(grid, axis, plot, guide, dots, hit);
        layout.guide = guide;
        layout.dots = dots;
        layout.hit = hit;

        hit.addEventListener('pointermove', onPointer);
        hit.addEventListener('pointerdown', onPointer);
        hit.addEventListener('pointerleave', () => hide());

        intro = false;

        if (active !== null && active < n) show(active, { announce: false });
        else hide();
    }

    function indexFromPointer(event) {
        const rect = svg.getBoundingClientRect();
        const n = layout.n;
        if (n <= 1) return 0;

        const scaleX = rect.width ? layout.width / rect.width : 1;
        const px = (event.clientX - rect.left) * scaleX;
        const ratio = clamp((px - PAD.left) / layout.plotW, 0, 1);

        return clamp(Math.round((1 - ratio) * (n - 1)), 0, n - 1);
    }

    function onPointer(event) {
        if (count() === 0) return;
        show(indexFromPointer(event), { announce: false });
    }

    function summary(i) {
        const rows = visibleSets().map((set) => `${set.label}: ${format(set.data[i])}`);

        return `${data.titles[i] ?? data.labels[i]}. ${rows.join('، ')}`;
    }

    function show(i, { announce }) {
        if (!layout || i < 0 || i >= layout.n) return;
        active = i;

        const px = layout.x(i);
        layout.guide.removeAttribute('hidden');
        layout.guide.setAttribute('x1', px);
        layout.guide.setAttribute('x2', px);

        layout.dots.replaceChildren(...visibleSets().map((set) => marker(MARKERS[set.key], px, layout.y(set.data[i]), 4.5, `sc-marker sc-marker--${set.key}`)));

        tooltip.replaceChildren();
        const title = document.createElement('strong');
        title.className = 'sc-tooltip__title';
        title.textContent = data.titles[i] ?? data.labels[i];
        tooltip.append(title);

        visibleSets().forEach((set) => {
            const row = document.createElement('div');
            row.className = 'sc-tooltip__row';
            const swatch = document.createElement('span');
            swatch.className = `sc-swatch sc-swatch--${set.key}`;
            swatch.setAttribute('aria-hidden', 'true');
            const name = document.createElement('span');
            name.className = 'sc-tooltip__name';
            name.textContent = set.label;
            const value = document.createElement('strong');
            value.textContent = format(set.data[i]);
            row.append(swatch, name, value);
            tooltip.append(row);
        });

        tooltip.hidden = false;
        const tw = tooltip.offsetWidth || 0;
        tooltip.style.left = `${clamp(px - tw / 2, 4, Math.max(layout.width - tw - 4, 4))}px`;

        if (announce) live.textContent = summary(i);
    }

    function hide() {
        active = null;
        tooltip.hidden = true;
        if (layout?.guide) layout.guide.setAttribute('hidden', '');
        layout?.dots?.replaceChildren();
    }

    function onKey(event) {
        const n = count();
        if (n === 0) return;

        const rtl = getComputedStyle(host).direction === 'rtl' || document.documentElement.dir === 'rtl';
        // راست‌به‌چپ: قدیمی‌ترین نقطه راست است؛ چپ = جدیدتر.
        const newer = rtl ? 'ArrowLeft' : 'ArrowRight';
        const older = rtl ? 'ArrowRight' : 'ArrowLeft';
        let next = null;

        if (event.key === newer) next = active === null ? n - 1 : Math.min(active + 1, n - 1);
        else if (event.key === older) next = active === null ? n - 1 : Math.max(active - 1, 0);
        else if (event.key === 'Home') next = 0;
        else if (event.key === 'End') next = n - 1;
        else if (event.key === 'Escape') {
            hide();
            return;
        } else return;

        event.preventDefault();
        show(next, { announce: true });
    }

    const onBlur = () => hide();

    host.addEventListener('keydown', onKey);
    host.addEventListener('blur', onBlur);

    const observer = typeof ResizeObserver === 'undefined' ? null : new ResizeObserver(() => {
        if (count() > 0 && layout && (host.clientWidth !== layout.width || host.clientHeight !== layout.height)) render();
    });
    observer?.observe(host);

    return {
        /** داده‌ی تازه؛ hiddenKeys: کلید سری‌های پنهان؛ withIntro: انیمیشن ورود (فقط بار اول و با عوض‌شدن بازه). */
        update(next, hiddenKeys = new Set(), { withIntro = false } = {}) {
            data = next;
            hidden = new Set(hiddenKeys);
            intro = withIntro;
            if (active !== null && active >= count()) active = null;
            render();
        },
        /** برای تست: نقطه‌ی فعال را مثل اشاره‌گر نشان می‌دهد. */
        showAt(index) {
            show(index, { announce: true });
        },
        destroy() {
            host.removeEventListener('keydown', onKey);
            host.removeEventListener('blur', onBlur);
            observer?.disconnect();
            host.replaceChildren();
        },
    };
}
