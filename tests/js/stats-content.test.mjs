// بخش «محتوا و مشارکت» صفحه‌ی آمار. اجرا: node tests/js/stats-content.test.mjs
import assert from 'node:assert/strict';
import { JSDOM } from 'jsdom';

const dom = new JSDOM('<!doctype html><html dir="rtl"><body></body></html>', { url: 'http://localhost/admin/stats' });
Object.assign(globalThis, {
    window: dom.window, document: dom.window.document, getComputedStyle: dom.window.getComputedStyle.bind(dom.window),
    Event: dom.window.Event, KeyboardEvent: dom.window.KeyboardEvent, AbortController: dom.window.AbortController,
    IntersectionObserver: undefined, MutationObserver: dom.window.MutationObserver,
});
const { createContentView } = await import('../../resources/js/modules/stats-content.js');

const nf = new Intl.NumberFormat('fa-IR');
const f = (n) => nf.format(n);

const cells = Array.from({ length: 7 }, () => Array(24).fill(0));
cells[4][13] = 4;
cells[0][11] = 1;
cells[2][0] = 2;

const content = (over = {}) => ({
    range: { days: 30 },
    top_songs: { items: [
        { id: 1, title: 'اول', subtitle: 'خواننده الف', href: '/admin/songs/1/edit', value: 3, display: '۳', percent: 100 },
        { id: 2, title: 'دوم', subtitle: '', href: '/admin/songs/2/edit', value: 1, display: '۱', percent: 33 },
    ] },
    top_artists: { items: [{ id: 5, title: 'هنرمند', subtitle: '', href: '/admin/artists/5/edit', value: 2, display: '۲', percent: 100 }] },
    top_commenters: { items: [{ id: 9, title: 'کاربر', subtitle: '', href: null, value: 7, display: '۷', percent: 100 }] },
    funnel: { total: 4, total_display: '۴', items: [
        { key: 'submitted', label: 'کامنت ثبت‌شده', value: 4, display: '۴', percent: 100, percent_display: '۱۰۰٪' },
        { key: 'approved', label: 'تأییدشده', value: 2, display: '۲', percent: 50, percent_display: '۵۰٪' },
    ] },
    growth: { labels: ['a', 'b', 'c'], titles: ['A', 'B', 'C'], data: [600, 600, 603], start: 600, start_display: '۶۰۰', end: 603, end_display: '۶۰۳', added: 3, added_display: '۳' },
    categories: { total: 10, total_display: '۱۰', uncategorized: 2, uncategorized_display: '۲', items: [{ id: 1, title: 'پاپ', subtitle: '', href: '/admin/categories/1/edit', value: 6, display: '۶', percent: 60 }] },
    heatmap: {
        cells, max: 4, total: 7,
        weekdays: ['شنبه', 'یکشنبه', 'دوشنبه', 'سه‌شنبه', 'چهارشنبه', 'پنجشنبه', 'جمعه'],
        peak: { weekday: 4, hour: 13, weekday_label: 'چهارشنبه', hour_display: '۱۳:۰۰', value: 4, display: '۴' },
    },
    quality: { total_size_display: '۱۶٫۰ مگابایت', items: [
        { key: '128', label: 'کیفیت ۱۲۸', files: 2, files_display: '۲', bytes: 6, size_display: '۶٫۰ مگابایت', average_display: '۳٫۰ مگابایت', percent: 60 },
        { key: '320', label: 'کیفیت ۳۲۰', files: 1, files_display: '۱', bytes: 10, size_display: '۱۰٫۰ مگابایت', average_display: '۱۰٫۰ مگابایت', percent: 100 },
    ] },
    health: { total: 3, total_display: '۳', items: [
        { key: 'no_cover', label: 'بدون کاور', count: 7, count_display: '۷', more: 2, more_display: '۲', songs: [{ id: 1, title: 'آهنگ ۱', href: '/admin/songs/1/edit' }, { id: 2, title: 'آهنگ ۲', href: '/admin/songs/2/edit' }] },
        { key: 'no_lyrics', label: 'بدون متن', count: 0, count_display: '۰', more: 0, more_display: '۰', songs: [] },
    ] },
    ...over,
});

function page() {
    document.body.innerHTML = `
    <div data-stats-content>
      ${['top_songs', 'top_artists', 'top_commenters', 'funnel', 'categories'].map((k) => `<div data-content-bars="${k}" data-empty="خالی"></div>`).join('')}
      <div data-content-bars="quality" data-empty="خالی" data-files-label="فایل" data-average-label="میانگین"></div>
      <p data-content-uncategorized data-template="بدون دسته: :count"></p>
      <p data-content-quality-total data-template="مجموع: :size"></p>
      <p data-content-growth-summary data-template="از :start به :end (:added تازه)"></p>
      <div data-content-growth data-label="رشد" data-series-label="افزوده‌شده"></div>
      <p data-content-peak data-template="بیشترین: :day ساعت :hour (:count)"></p>
      <div data-content-heatmap data-label="هیت‌مپ" data-cell-label=":day، ساعت :hour — :count آهنگ" data-empty="بدون داده"></div>
      <ul data-content-health data-ok-label="بدون مشکل" data-more-label="و :count مورد دیگر"></ul>
    </div>`;

    return document.querySelector('[data-stats-content]');
}

let pass = 0;
const test = async (name, fn) => { try { await fn(); pass++; console.log('PASS', name); } catch (e) { console.log('FAIL', name, e.message); process.exitCode = 1; } };

await test('ranked bar lists: order, numbers, links, widths all come from the JSON', () => {
    const root = page();
    const view = createContentView(root, { format: f });
    view.render(content());
    const rows = root.querySelectorAll('[data-content-bars="top_songs"] .sc-bar');
    assert.equal(rows.length, 2);
    assert.equal(rows[0].querySelector('.sc-bar__title').textContent, 'اول');
    assert.equal(rows[0].querySelector('a.sc-bar__title').getAttribute('href'), '/admin/songs/1/edit');
    assert.equal(rows[0].querySelector('.sc-bar__sub').textContent, 'خواننده الف');
    assert.equal(rows[0].querySelector('.sc-bar__value').textContent, '۳');
    assert.equal(rows[0].querySelector('.sc-bar__rank').textContent, '۱');
    assert.equal(rows[1].querySelector('.sc-bar__rank').textContent, '۲');
    assert.equal(rows[0].querySelector('.sc-bar__fill').style.width, '100%');
    assert.equal(rows[1].querySelector('.sc-bar__fill').style.width, '33%');
    // کامنت‌گذار لینک ندارد.
    assert.equal(root.querySelector('[data-content-bars="top_commenters"] a'), null);
    view.destroy();
});

await test('funnel is unranked and shows value and percent', () => {
    const root = page();
    const view = createContentView(root, { format: f });
    view.render(content());
    assert.equal(root.querySelectorAll('[data-content-bars="funnel"] .sc-bar__rank').length, 0);
    const second = root.querySelectorAll('[data-content-bars="funnel"] .sc-bar')[1];
    assert.equal(second.querySelector('.sc-bar__extra').textContent, '۵۰٪');
    assert.equal(second.querySelector('.sc-bar__value').textContent, '۲');
    view.destroy();
});

await test('empty lists show the empty message, a zero-comment funnel too', () => {
    const root = page();
    const view = createContentView(root, { format: f });
    view.render(content({ top_songs: { items: [] }, funnel: { total: 0, total_display: '۰', items: [] } }));
    assert.equal(root.querySelector('[data-content-bars="top_songs"] .stats-empty').textContent, 'خالی');
    assert.equal(root.querySelector('[data-content-bars="funnel"] .stats-empty').textContent, 'خالی');
    view.destroy();
});

await test('categories show uncategorized count only when there is one', () => {
    const root = page();
    const view = createContentView(root, { format: f });
    view.render(content());
    assert.equal(root.querySelector('[data-content-uncategorized]').textContent, 'بدون دسته: ۲');
    view.render(content({ categories: { total: 1, total_display: '۱', uncategorized: 0, uncategorized_display: '۰', items: [] } }));
    assert.equal(root.querySelector('[data-content-uncategorized]').textContent, '');
    view.destroy();
});

await test('quality rows carry size, files and average; the total line is filled', () => {
    const root = page();
    const view = createContentView(root, { format: f });
    view.render(content());
    const rows = root.querySelectorAll('[data-content-bars="quality"] .sc-bar');
    assert.equal(rows[0].querySelector('.sc-bar__value').textContent, '۶٫۰ مگابایت');
    assert.equal(rows[0].querySelector('.sc-bar__sub').textContent, '۲ فایل · میانگین ۳٫۰ مگابایت');
    assert.equal(root.querySelector('[data-content-quality-total]').textContent, 'مجموع: ۱۶٫۰ مگابایت');
    view.destroy();
});

await test('growth chart is drawn relative to the start of the range with a summary line', () => {
    const root = page();
    const view = createContentView(root, { format: f });
    view.render(content());
    assert.equal(root.querySelector('[data-content-growth] .sc-line--songs') !== null, true);
    assert.equal(root.querySelector('[data-content-growth-summary]').textContent, 'از ۶۰۰ به ۶۰۳ (۳ تازه)');
    view.destroy();
});

await test('heatmap: 168 cells, levels, peak outline, Persian titles, values only in used cells', () => {
    const root = page();
    const view = createContentView(root, { format: f });
    view.render(content());
    const svg = root.querySelector('[data-content-heatmap] svg.sc-heat');
    assert.equal(svg.getAttribute('role'), 'img');
    assert.equal(svg.querySelectorAll('rect.sc-heat__cell').length, 168);
    assert.equal(svg.querySelectorAll('.sc-heat__cell.is-peak').length, 1);
    assert.equal(svg.querySelectorAll('.sc-heat__cell--l4').length, 1);
    assert.equal(svg.querySelectorAll('.sc-heat__cell--l0').length, 165);
    assert.equal(svg.querySelectorAll('text.sc-heat__value').length, 3);
    assert.equal(svg.querySelectorAll('text.sc-heat__day').length, 7);
    assert.ok([...svg.querySelectorAll('title')].some((t) => t.textContent === 'چهارشنبه، ساعت ۱۳:۰۰ — ۴ آهنگ'));
    assert.ok([...svg.querySelectorAll('title')].some((t) => t.textContent === 'شنبه، ساعت ۰۰:۰۰ — ۰ آهنگ'));
    assert.equal(root.querySelector('[data-content-peak]').textContent, 'بیشترین: چهارشنبه ساعت ۱۳:۰۰ (۴)');
    view.destroy();
});

await test('heatmap with no published songs shows the empty text and no svg', () => {
    const root = page();
    const view = createContentView(root, { format: f });
    view.render(content({ heatmap: { ...content().heatmap, total: 0, max: 0, peak: null } }));
    assert.equal(root.querySelector('[data-content-heatmap] svg'), null);
    assert.equal(root.querySelector('[data-content-heatmap]').textContent, 'بدون داده');
    assert.equal(root.querySelector('[data-content-peak]').textContent, '');
    view.destroy();
});

await test('health: details with links and the "more" line, ok row for zero', () => {
    const root = page();
    const view = createContentView(root, { format: f });
    view.render(content());
    const items = root.querySelectorAll('[data-content-health] > li');
    assert.equal(items.length, 2);
    assert.equal(items[0].querySelector('.sc-health__count').textContent, '۷');
    const links = items[0].querySelectorAll('.sc-health__songs a');
    assert.equal(links.length, 2);
    assert.equal(links[0].getAttribute('href'), '/admin/songs/1/edit');
    assert.equal(items[0].querySelector('.sc-health__more').textContent, 'و ۲ مورد دیگر');
    assert.equal(items[1].classList.contains('is-ok'), true);
    assert.equal(items[1].querySelector('.sc-health__ok').textContent, 'بدون مشکل');
    assert.equal(items[1].querySelector('details'), null);
    view.destroy();
});

await test('titles are set with textContent: markup in names is never interpreted', () => {
    const root = page();
    const view = createContentView(root, { format: f });
    view.render(content({ top_songs: { items: [{ id: 1, title: '<img src=x onerror=alert(1)>', subtitle: '<b>x</b>', href: null, value: 1, display: '۱', percent: 100 }] } }));
    assert.equal(root.querySelector('[data-content-bars="top_songs"] img'), null);
    assert.equal(root.querySelector('[data-content-bars="top_songs"] b'), null);
    assert.equal(root.querySelector('.sc-bar__title').textContent, '<img src=x onerror=alert(1)>');
    view.destroy();
});

await test('re-render replaces content instead of appending', () => {
    const root = page();
    const view = createContentView(root, { format: f });
    view.render(content());
    view.render(content());
    assert.equal(root.querySelectorAll('[data-content-bars="top_songs"] .sc-bar').length, 2);
    assert.equal(root.querySelectorAll('[data-content-heatmap] svg').length, 1);
    assert.equal(root.querySelectorAll('[data-content-health] > li').length, 2);
    view.destroy();
});

console.log(`\n${pass} passed`);
