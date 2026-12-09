// ماژول صفحه‌ی آمار: رسم از JSON، عوض‌کردن بازه، خطا و پاسخ‌های کهنه. اجرا: node tests/js/stats.test.mjs
import assert from 'node:assert/strict';
import { JSDOM } from 'jsdom';

const dom = new JSDOM('<!doctype html><html dir="rtl"><body></body></html>', { url: 'http://localhost/admin/stats' });
Object.assign(globalThis, {
    window: dom.window, document: dom.window.document, getComputedStyle: dom.window.getComputedStyle.bind(dom.window),
    Event: dom.window.Event, KeyboardEvent: dom.window.KeyboardEvent, AbortController: dom.window.AbortController,
    IntersectionObserver: undefined, MutationObserver: dom.window.MutationObserver,
});
const { initStats } = await import('../../resources/js/modules/stats.js');

const kpi = (key, value, series, delta, total) => ({
    key, label: key, value, display: String(value), previous: 1, delta, series,
    total, total_display: String(total), total_label: 'کل',
});
const up = { direction: 'up', display: '+۲۰۰٪', label: 'افزایش ۲۰۰٪ نسبت به دوره‌ی قبل', percent: 200 };
const payload = (days, users = [0, 1, 2]) => ({
    range: { days, granularity: 'day', label: `بازه ${days}`, options: [] },
    updated: 'به‌روزرسانی: امروز ۱۳:۳۰',
    insights: [{ key: 'growth', text: `رشد ${days}` }, { key: 'pending', text: '۲ کامنت', href: '/admin/comments' }],
    kpis: [
        kpi('users', users.reduce((a, b) => a + b, 0), users, up, 9),
        kpi('songs', 0, [0, 0, 0], { direction: 'flat', display: '—', label: 'بدون تغییر', percent: null }, 4),
        { key: 'pending', label: 'p', value: 2, display: '۲', href: '/admin/comments', cta: 'بررسی' },
    ],
    activity: {
        labels: ['a', 'b', 'c'], titles: ['A', 'B', 'C'],
        datasets: [
            { key: 'users', label: 'کاربران', data: users, total: 3, total_display: '۳' },
            { key: 'songs', label: 'آهنگ‌ها', data: [0, 0, 0], total: 0, total_display: '۰' },
        ],
    },
    comments: { total: 4, total_display: '۴', items: [
        { key: 'approved', label: 'تأییدشده', value: 3, display: '۳', percent: 75, percent_display: '۷۵٪' },
        { key: 'pending', label: 'در انتظار', value: 1, display: '۱', percent: 25, percent_display: '۲۵٪' },
    ] },
});

function page(initial) {
    document.body.innerHTML = `
    <div data-stats data-url="/admin/stats/data" data-initial='${JSON.stringify(initial).replace(/'/g, '&#39;')}'>
      <span data-stats-range-label></span><span data-stats-updated></span>
      <div data-stats-range>${[7, 30, 90].map((d) => `<button type="button" data-days="${d}" aria-pressed="false">${d}</button>`).join('')}</div>
      <p data-stats-error hidden>err</p>
      <ul data-stats-insights></ul>
      <article data-kpi="users"><p data-kpi-value></p><p data-kpi-delta><span data-kpi-delta-text></span><span data-kpi-delta-label></span></p><svg data-kpi-spark></svg><strong data-kpi-total></strong></article>
      <article data-kpi="songs"><p data-kpi-value></p><p data-kpi-delta><span data-kpi-delta-text></span><span data-kpi-delta-label></span></p><svg data-kpi-spark></svg><strong data-kpi-total></strong></article>
      <article data-kpi="pending"><p data-kpi-value></p></article>
      <div data-stats-legend></div>
      <div data-stats-chart data-label="x"></div>
      <div data-stats-table data-date-label="تاریخ"></div>
      <div data-stats-donut data-total-label="کل"></div>
      <ul data-stats-donut-legend><li><strong></strong><span class="sc-donut-legend__pct"></span></li><li><strong></strong><span class="sc-donut-legend__pct"></span></li></ul>
    </div>`;
    return document.querySelector('[data-stats]');
}

const settle = async () => { for (let i = 0; i < 5; i++) await new Promise((r) => setTimeout(r, 0)); };
let pass = 0;
const test = async (name, fn) => { try { await fn(); pass++; console.log('PASS', name); } catch (e) { console.log('FAIL', name, e.message); process.exitCode = 1; } };
const ok = (json) => ({ ok: true, status: 200, json: async () => json });

await test('initial render: numbers, delta, sparkline, insights, legend, table, donut all come from the JSON', () => {
    const root = page(payload(30));
    const stats = initStats(root, { fetcher: async () => { throw new Error('no fetch on first paint'); } });
    const $ = (s) => root.querySelector(s);
    assert.equal($('[data-kpi="users"] [data-kpi-value]').textContent, '3');
    assert.equal($('[data-kpi="users"] [data-kpi-delta]').className, 'stat-delta stat-delta--up');
    assert.equal($('[data-kpi="users"] [data-kpi-delta-text]').textContent, '+۲۰۰٪');
    assert.equal($('[data-kpi="users"] [data-kpi-total]').textContent, '9');
    assert.equal($('[data-kpi="users"] svg .spark__line') !== null, true);
    assert.equal($('[data-kpi="songs"] svg .spark__flat') !== null, true);
    assert.equal($('[data-kpi="pending"] [data-kpi-value]').textContent, '۲');
    assert.equal(root.querySelectorAll('[data-stats-insights] li').length, 2);
    assert.equal($('[data-stats-insights] a').getAttribute('href'), '/admin/comments');
    assert.equal(root.querySelectorAll('.sc-legend__btn').length, 2);
    assert.equal(root.querySelectorAll('[data-stats-table] tbody tr').length, 3);
    assert.equal(root.querySelectorAll('.sc-slice').length, 2);
    assert.equal(root.querySelectorAll('[data-stats-donut-legend] strong')[0].textContent, '۳');
    assert.equal($('[data-days="30"]').getAttribute('aria-pressed'), 'true');
    assert.equal($('[data-days="7"]').getAttribute('aria-pressed'), 'false');
    stats.destroy();
});

await test('table cells show exactly the series numbers (Persian digits)', () => {
    const root = page(payload(30, [0, 1, 12]));
    const stats = initStats(root);
    const cells = [...root.querySelectorAll('[data-stats-table] tbody tr')].map((tr) => tr.children[1].textContent);
    assert.deepEqual(cells, ['۰', '۱', '۱۲']);
    stats.destroy();
});

await test('range click: fetches that range, re-renders, keeps the URL in sync', async () => {
    const root = page(payload(30));
    const calls = [];
    const stats = initStats(root, { fetcher: async (url, init) => { calls.push({ url, init }); return ok(payload(7, [5, 0, 1])); } });
    root.querySelector('[data-days="7"]').click();
    await settle();
    assert.equal(calls.length, 1);
    assert.match(calls[0].url, /\/admin\/stats\/data\?range=7$/);
    assert.equal(calls[0].init.headers.Accept, 'application/json');
    assert.equal(root.querySelector('[data-kpi="users"] [data-kpi-value]').textContent, '6');
    assert.equal(root.querySelector('[data-days="7"]').getAttribute('aria-pressed'), 'true');
    assert.equal(root.querySelector('[data-days="30"]').getAttribute('aria-pressed'), 'false');
    assert.equal(root.querySelector('[data-stats-range-label]').textContent, 'بازه 7');
    assert.equal(window.location.search, '?range=7');
    assert.equal(root.hasAttribute('aria-busy'), false);
    // کلیک روی بازه‌ی فعلی درخواست تازه نمی‌سازد.
    root.querySelector('[data-days="7"]').click();
    await settle();
    assert.equal(calls.length, 1);
    stats.destroy();
});

await test('failure: shows the error, restores the pressed state of the real range, then recovers', async () => {
    const root = page(payload(30));
    let fail = true;
    const stats = initStats(root, { fetcher: async () => (fail ? { ok: false, status: 500, json: async () => ({}) } : ok(payload(90))) });
    root.querySelector('[data-days="90"]').click();
    await settle();
    assert.equal(root.querySelector('[data-stats-error]').hidden, false);
    assert.equal(root.querySelector('[data-days="30"]').getAttribute('aria-pressed'), 'true');
    assert.equal(root.querySelector('[data-days="90"]').getAttribute('aria-pressed'), 'false');
    assert.equal(root.querySelector('[data-kpi="users"] [data-kpi-value]').textContent, '3', 'old numbers stay');
    fail = false;
    root.querySelector('[data-days="90"]').click();
    await settle();
    assert.equal(root.querySelector('[data-stats-error]').hidden, true);
    assert.equal(root.querySelector('[data-days="90"]').getAttribute('aria-pressed'), 'true');
    stats.destroy();
});

await test('a slow stale response never overwrites a newer one', async () => {
    const root = page(payload(30));
    const resolvers = {};
    const stats = initStats(root, { fetcher: (url) => new Promise((resolve) => { resolvers[new URL(url).searchParams.get('range')] = resolve; }) });
    root.querySelector('[data-days="7"]').click();
    root.querySelector('[data-days="90"]').click();
    resolvers['90'](ok(payload(90, [9, 9, 9])));
    await settle();
    resolvers['7'](ok(payload(7, [1, 1, 1])));
    await settle();
    assert.equal(root.querySelector('[data-kpi="users"] [data-kpi-value]').textContent, '27');
    assert.equal(root.querySelector('[data-days="90"]').getAttribute('aria-pressed'), 'true');
    stats.destroy();
});

await test('legend toggle hides a series but never the last visible one', () => {
    const root = page(payload(30));
    const stats = initStats(root);
    const [users, songs] = root.querySelectorAll('.sc-legend__btn');
    songs.click();
    assert.equal(songs.getAttribute('aria-pressed'), 'false');
    assert.equal(root.querySelectorAll('.sc-line').length, 1);
    users.click();
    assert.equal(users.getAttribute('aria-pressed'), 'true', 'last visible series stays');
    assert.equal(root.querySelectorAll('.sc-line').length, 1);
    songs.click();
    assert.equal(root.querySelectorAll('.sc-line').length, 2);
    stats.destroy();
});

await test('text from the server is never parsed as HTML', () => {
    const evil = payload(30);
    evil.insights = [{ key: 'growth', text: '<img src=x onerror=alert(1)>' }];
    evil.activity.titles = ['<b>x</b>', 'B', 'C'];
    const root = page(evil);
    const stats = initStats(root);
    assert.equal(root.querySelectorAll('[data-stats-insights] img').length, 0);
    assert.equal(root.querySelectorAll('[data-stats-table] b').length, 0);
    stats.destroy();
});

console.log(`${pass} passed`);
