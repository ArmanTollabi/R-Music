// بخش شنیدن و دانلود صفحه‌ی آمار. اجرا: node tests/js/stats-traffic.test.mjs
import assert from 'node:assert/strict';
import { JSDOM } from 'jsdom';

const dom = new JSDOM('<!doctype html><html dir="rtl"><body></body></html>', { url: 'http://localhost/admin/stats' });
Object.assign(globalThis, {
    window: dom.window, document: dom.window.document, getComputedStyle: dom.window.getComputedStyle.bind(dom.window),
    Event: dom.window.Event,
});
const { createTrafficView } = await import('../../resources/js/modules/stats-traffic.js');

const nf = new Intl.NumberFormat('fa-IR');
const f = (n) => nf.format(n);
const cells = Array.from({ length: 7 }, () => Array(24).fill(0));
cells[4][13] = 5;

const traffic = (over = {}) => ({
    listens_display: '۵',
    radio_display: '۱',
    downloads_display: '۲',
    share: {
        total: 5,
        total_display: '۵',
        items: [
            { key: 'play', label: 'پخش عادی', value: 4, display: '۴', percent: 80, percent_display: '۸۰٪' },
            { key: 'radio', label: 'رادیو', value: 1, display: '۱', percent: 20, percent_display: '۲۰٪' },
        ],
    },
    top_songs: { items: [
        { title: 'اول', subtitle: 'خواننده الف', extra: '۳ پخش عادی', href: '/admin/songs/one/edit', display: '۴', percent: 100 },
    ] },
    heatmap: {
        cells, max: 5, total: 5,
        weekdays: ['شنبه', 'یکشنبه', 'دوشنبه', 'سه‌شنبه', 'چهارشنبه', 'پنجشنبه', 'جمعه'],
        peak: { weekday: 4, hour: 13, weekday_label: 'چهارشنبه', hour_display: '۱۳:۰۰', value: 5, display: '۵' },
    },
    ...over,
});

function page() {
    document.body.innerHTML = `
    <div data-stats-traffic>
      <div data-traffic-meters data-listens-label="پخش معتبر" data-radio-label="از رادیو" data-downloads-label="دانلود"></div>
      <div data-traffic-top data-empty="پخشی نیست"></div>
      <div data-traffic-share data-total-label="پخش" data-empty="پخشی نیست"></div>
      <ul data-traffic-share-legend></ul>
      <p data-traffic-peak data-template="بیشترین: :day ساعت :hour (:count)"></p>
      <div data-traffic-heatmap data-label="ساعت‌ها" data-cell-label=":day، ساعت :hour — :count پخش" data-empty="پخشی نیست"></div>
    </div>`;

    return document.querySelector('[data-stats-traffic]');
}

let pass = 0;
const test = (name, fn) => { try { fn(); pass++; console.log('PASS', name); } catch (e) { console.log('FAIL', name, e.message); process.exitCode = 1; } };

test('meters, ranking, share and heatmap all come from the JSON', () => {
    const root = page();
    createTrafficView(root, { format: f }).render(traffic());
    assert.equal(root.querySelectorAll('.stats-meter__value')[0].textContent, '۵');
    assert.equal(root.querySelectorAll('.stats-meter__label')[2].textContent, 'دانلود');
    const row = root.querySelector('[data-traffic-top] .sc-bar');
    assert.equal(row.querySelector('.sc-bar__title').textContent, 'اول');
    assert.equal(row.querySelector('a').getAttribute('href'), '/admin/songs/one/edit');
    assert.equal(row.querySelector('.sc-bar__sub').textContent, 'خواننده الف');
    assert.equal(row.querySelector('.sc-bar__extra').textContent, '۳ پخش عادی');
    assert.equal(row.querySelector('.sc-bar__fill').style.width, '100%');
    assert.equal(root.querySelectorAll('.sc-slice').length, 2);
    assert.equal(root.querySelector('[data-traffic-share-legend] .sc-donut-legend__pct').textContent, '۸۰٪');
    assert.equal(root.querySelectorAll('.sc-heat__cell.is-peak').length, 1);
    assert.equal(root.querySelector('[data-traffic-peak]').textContent, 'بیشترین: چهارشنبه ساعت ۱۳:۰۰ (۵)');
});

test('an empty range shows the empty messages and no donut', () => {
    const root = page();
    const emptyCells = Array.from({ length: 7 }, () => Array(24).fill(0));
    createTrafficView(root, { format: f }).render(traffic({
        top_songs: { items: [] },
        share: { total: 0, total_display: '۰', items: [] },
        heatmap: { cells: emptyCells, max: 0, total: 0, weekdays: [], peak: null },
    }));
    assert.equal(root.querySelector('[data-traffic-top] .stats-empty').textContent, 'پخشی نیست');
    assert.equal(root.querySelector('[data-traffic-share] .stats-empty').textContent, 'پخشی نیست');
    assert.equal(root.querySelector('.sc-slice'), null);
    assert.equal(root.querySelector('[data-traffic-heatmap] .stats-empty').textContent, 'پخشی نیست');
    assert.equal(root.querySelector('[data-traffic-peak]').textContent, '');
});

console.log('passed', pass);
