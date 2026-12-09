// نمودارهای SVG آمار: هندسه، نمودار خطی، دونات و sparkline. اجرا: node tests/js/charts.test.mjs (jsdom لازم است)
import assert from 'node:assert/strict';
import { JSDOM } from 'jsdom';

const dom = new JSDOM('<!doctype html><html dir="rtl"><body></body></html>', { url: 'http://localhost/admin/stats' });
Object.assign(globalThis, { window: dom.window, document: dom.window.document, getComputedStyle: dom.window.getComputedStyle.bind(dom.window), KeyboardEvent: dom.window.KeyboardEvent, Event: dom.window.Event });

const { niceScale, monotonePath } = await import('../../resources/js/modules/charts/svg.js');
const { createLineChart } = await import('../../resources/js/modules/charts/line-chart.js');
const { renderDonut } = await import('../../resources/js/modules/charts/donut.js');
const { renderSparkline } = await import('../../resources/js/modules/charts/sparkline.js');

let pass = 0;
const test = async (name, fn) => { try { await fn(); pass++; console.log('PASS', name); } catch (e) { console.log('FAIL', name, e.message); process.exitCode = 1; } };
const fa = new Intl.NumberFormat('fa-IR');
const nums = (d) => d.match(/-?\d+(\.\d+)?/g).map(Number);

await test('niceScale: always includes zero, integer steps, covers the max', () => {
    for (const max of [0, 1, 2, 3, 4, 5, 7, 9, 10, 17, 23, 99, 100, 101, 1234, 56789]) {
        const s = niceScale(max);
        assert.equal(s.ticks[0], 0, `zero tick for ${max}`);
        assert.ok(s.ticks.every(Number.isInteger), `integers for ${max}`);
        assert.ok(s.top >= max, `top covers ${max}`);
        assert.ok(s.ticks.length <= 7, `few ticks for ${max}`);
        assert.equal(s.ticks[s.ticks.length - 1], s.top);
    }
    assert.deepEqual(niceScale(0).ticks, [0, 1]);
    assert.deepEqual(niceScale(100).ticks, [0, 20, 40, 60, 80, 100]);
});

await test('monotonePath: no overshoot below the data minimum or above its maximum', () => {
    const ys = [0, 0, 5, 0, 0, 9, 9, 0];
    const points = ys.map((v, i) => [i * 10, 100 - v * 10]);
    const d = monotonePath(points);
    const n = nums(d);
    // M x y, then C x1 y1 x2 y2 x y × (n-1)
    assert.equal(n.length, 2 + 6 * (points.length - 1));
    const controlYs = [];
    for (let i = 2; i < n.length; i += 6) controlYs.push(n[i + 1], n[i + 3], n[i + 5]);
    assert.ok(Math.max(...controlYs) <= 100.0001, 'never below the zero line');
    assert.ok(Math.min(...controlYs) >= 10 - 0.0001, 'never above the highest point');
    assert.ok(n.every(Number.isFinite));
});

await test('monotonePath: handles 1, 2 points and descending x (RTL)', () => {
    assert.equal(monotonePath([]), '');
    assert.match(monotonePath([[5, 6]]), /^M5,6$/);
    assert.equal(nums(monotonePath([[0, 0], [10, 10]])).length, 8);
    const rtl = monotonePath([[30, 5], [20, 9], [10, 1]]);
    assert.ok(rtl.startsWith('M10,1'), 'starts from the smallest x');
});

function chartHost() {
    document.body.innerHTML = '<div id="h" data-label="روند"></div>';
    const host = document.getElementById('h');
    Object.defineProperty(host, 'clientWidth', { value: 600, configurable: true });
    Object.defineProperty(host, 'clientHeight', { value: 288, configurable: true });
    return host;
}
const data = {
    labels: ['۱ آذر', '۲ آذر', '۳ آذر', '۴ آذر'],
    titles: ['۱ آذر ۱۴۰۵', '۲ آذر ۱۴۰۵', '۳ آذر ۱۴۰۵', '۴ آذر ۱۴۰۵'],
    datasets: [
        { key: 'users', label: 'کاربران', data: [0, 3, 1, 12], total: 16, total_display: '۱۶' },
        { key: 'songs', label: 'آهنگ‌ها', data: [1, 0, 0, 2], total: 3, total_display: '۳' },
        { key: 'comments', label: 'کامنت‌ها', data: [0, 0, 0, 0], total: 0, total_display: '۰' },
        { key: 'likes', label: 'پسندها', data: [2, 2, 5, 1], total: 10, total_display: '۱۰' },
    ],
};

await test('line chart: one path per visible series, y axis covers the real max with Persian digits', () => {
    const host = chartHost();
    const chart = createLineChart(host, { format: (n) => fa.format(n) });
    chart.update(data);
    assert.equal(host.querySelectorAll('.sc-line').length, 4);
    const ticks = [...host.querySelectorAll('.sc-axis text')].map((t) => t.textContent);
    assert.ok(ticks.includes(fa.format(0)));
    assert.ok(ticks.some((t) => t === fa.format(12) || t === fa.format(14) || t === fa.format(15) || t === fa.format(16)), `ticks ${ticks}`);
    assert.ok(ticks.includes('۱ آذر') && ticks.includes('۴ آذر'), 'first and last labels shown');
    assert.equal(host.querySelectorAll('.sc-area').length, 0, 'no area fill with several series');
    chart.destroy();
});

await test('line chart: hiding series re-scales the axis; a single series gets an area fill', () => {
    const host = chartHost();
    const chart = createLineChart(host, { format: (n) => fa.format(n) });
    chart.update(data, new Set(['users', 'comments', 'likes']));
    assert.equal(host.querySelectorAll('.sc-line').length, 1);
    assert.equal(host.querySelectorAll('.sc-area').length, 1);
    const top = Math.max(...[...host.querySelectorAll('.sc-axis text')].map((t) => t.textContent).filter((t) => /^[۰-۹]+$/.test(t)).map((t) => Number(t.replace(/[۰-۹]/g, (d) => '۰۱۲۳۴۵۶۷۸۹'.indexOf(d)))));
    assert.ok(top <= 3, `axis shrinks to the songs max (got ${top})`);
    chart.destroy();
});

await test('line chart: x positions run right-to-left (oldest on the right)', () => {
    const host = chartHost();
    const chart = createLineChart(host);
    chart.update(data);
    chart.showAt(0);
    const oldest = Number(host.querySelector('.sc-guide').getAttribute('x1'));
    chart.showAt(3);
    const newest = Number(host.querySelector('.sc-guide').getAttribute('x1'));
    assert.ok(oldest > newest, `oldest ${oldest} should be right of newest ${newest}`);
    chart.destroy();
});

await test('line chart: tooltip shows the exact values of the active point; keyboard moves between points', () => {
    const host = chartHost();
    const chart = createLineChart(host, { format: (n) => fa.format(n) });
    chart.update(data);
    chart.showAt(3);
    const tip = host.querySelector('.sc-tooltip');
    assert.equal(tip.hidden, false);
    assert.match(tip.textContent, /۴ آذر ۱۴۰۵/);
    assert.match(tip.textContent, new RegExp(`کاربران${fa.format(12)}`));
    assert.match(tip.textContent, new RegExp(`پسندها${fa.format(1)}`));
    assert.equal(host.querySelectorAll('.sc-dots > *').length, 4);

    // RTL: ArrowLeft = جدیدتر، ArrowRight = قدیمی‌تر
    chart.showAt(1);
    host.dispatchEvent(new KeyboardEvent('keydown', { key: 'ArrowRight', bubbles: true, cancelable: true }));
    assert.match(host.querySelector('.sc-tooltip__title').textContent, /۱ آذر/);
    host.dispatchEvent(new KeyboardEvent('keydown', { key: 'End', bubbles: true, cancelable: true }));
    assert.match(host.querySelector('.sc-tooltip__title').textContent, /۴ آذر/);
    assert.match(host.querySelector('[aria-live]').textContent, /۴ آذر ۱۴۰۵/);
    host.dispatchEvent(new KeyboardEvent('keydown', { key: 'Escape', bubbles: true, cancelable: true }));
    assert.equal(tip.hidden, true);
    chart.destroy();
});

await test('line chart: one point and all-zero data do not break', () => {
    const host = chartHost();
    const chart = createLineChart(host);
    chart.update({ labels: ['۱ آذر'], titles: ['۱ آذر'], datasets: [{ key: 'users', label: 'کاربران', data: [0], total: 0, total_display: '۰' }] });
    assert.equal(host.querySelectorAll('.sc-line').length, 1);
    assert.equal(host.querySelectorAll('.sc-marker').length, 1);
    chart.update({ labels: [], titles: [], datasets: [] });
    assert.equal(host.querySelectorAll('.sc-line').length, 0);
    chart.destroy();
});

await test('line chart: every drawn number in the path is finite', () => {
    const host = chartHost();
    const chart = createLineChart(host);
    chart.update(data);
    host.querySelectorAll('.sc-line').forEach((p) => assert.ok(nums(p.getAttribute('d')).every(Number.isFinite)));
    chart.destroy();
});

const items = [
    { key: 'approved', label: 'تأییدشده', value: 3, display: '۳', percent_display: '۷۵٪' },
    { key: 'pending', label: 'در انتظار', value: 1, display: '۱', percent_display: '۲۵٪' },
];

await test('donut: slices add up to the whole ring; center shows the total', () => {
    const host = document.createElement('div');
    renderDonut(host, { items, total: 4, totalDisplay: '۴', totalLabel: 'کل' });
    const slices = [...host.querySelectorAll('.sc-slice')];
    assert.equal(slices.length, 2);
    const C = 2 * Math.PI * 46;
    const lengths = slices.map((s) => Number(s.getAttribute('stroke-dasharray').split(' ')[0]));
    assert.ok(Math.abs(lengths[0] - (0.75 * C - 2)) < 0.01);
    assert.ok(Math.abs(lengths[1] - (0.25 * C - 2)) < 0.01);
    assert.equal(host.querySelector('.sc-donut__value').textContent, '۴');
});

await test('donut: zero total draws only the track; one slice has no gap', () => {
    const host = document.createElement('div');
    renderDonut(host, { items: items.map((i) => ({ ...i, value: 0 })), total: 0, totalDisplay: '۰', totalLabel: 'کل' });
    assert.equal(host.querySelectorAll('.sc-slice').length, 0);
    assert.equal(host.querySelectorAll('.sc-donut__track').length, 1);
    renderDonut(host, { items: [{ ...items[0], value: 5 }, { ...items[1], value: 0 }], total: 5, totalDisplay: '۵', totalLabel: 'کل' });
    const only = host.querySelector('.sc-slice');
    assert.ok(Math.abs(Number(only.getAttribute('stroke-dasharray').split(' ')[0]) - 2 * Math.PI * 46) < 0.01);
});

await test('sparkline: line + area for data, a flat dashed line for zeros, nothing for empty', () => {
    const svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
    renderSparkline(svg, [0, 2, 5, 1]);
    assert.equal(svg.querySelectorAll('.spark__line').length, 1);
    assert.equal(svg.querySelectorAll('.spark__area').length, 1);
    assert.ok(nums(svg.querySelector('.spark__line').getAttribute('d')).every(Number.isFinite));
    renderSparkline(svg, [0, 0, 0]);
    assert.equal(svg.querySelectorAll('.spark__flat').length, 1);
    assert.equal(svg.querySelectorAll('.spark__line').length, 0);
    renderSparkline(svg, []);
    assert.equal(svg.children.length, 0);
    renderSparkline(svg, [4]);
    assert.equal(svg.querySelectorAll('.spark__line').length, 1);
});

console.log(`${pass} passed`);
