// بخش شنیدن و دانلود صفحه‌ی آمار. اجرا: node tests/js/stats-traffic.test.mjs
// بدون jsdom؛ فقط همان DOMی که این ماژول واقعاً استفاده می‌کند.
import assert from 'node:assert/strict';

class MiniNode {
    constructor(tag, ns = null) {
        this.localName = String(tag).toLowerCase();
        this.namespaceURI = ns;
        this.childNodes = [];
        this.parentNode = null;
        this.attrs = new Map();
        this._className = '';
        this._text = '';
        this.style = {};
    }

    get className() {
        return this._className;
    }

    set className(value) {
        this._className = String(value);
        this.attrs.set('class', this._className);
    }

    get textContent() {
        if (this.childNodes.length === 0) return this._text;

        return this.childNodes.map((child) => child.textContent).join('');
    }

    set textContent(value) {
        this._text = value == null ? '' : String(value);
        this.childNodes = [];
    }

    get dataset() {
        const data = {};

        for (const [key, value] of this.attrs) {
            if (!key.startsWith('data-')) continue;
            const name = key.slice(5).replace(/-([a-z])/g, (_, letter) => letter.toUpperCase());
            data[name] = value;
        }

        return data;
    }

    get href() {
        return this.getAttribute('href') ?? '';
    }

    set href(value) {
        this.setAttribute('href', value);
    }

    setAttribute(key, value) {
        this.attrs.set(key, String(value));
        if (key === 'class') this._className = String(value);
    }

    getAttribute(key) {
        return this.attrs.has(key) ? this.attrs.get(key) : null;
    }

    append(...nodes) {
        nodes.flat().forEach((node) => {
            if (!node) return;
            node.parentNode = this;
            this.childNodes.push(node);
        });
    }

    replaceChildren(...nodes) {
        this.childNodes = [];
        this._text = '';
        this.append(...nodes);
    }

    addEventListener() {}

    querySelector(selector) {
        return this.querySelectorAll(selector)[0] ?? null;
    }

    querySelectorAll(selector) {
        const found = [];
        const walk = (node) => {
            node.childNodes.forEach((child) => {
                found.push(child);
                walk(child);
            });
        };
        walk(this);

        return found.filter((node) => matches(node, selector));
    }
}

function matchesSimple(node, simple) {
    if (simple.startsWith('[')) return node.attrs.has(simple.slice(1, -1));

    let rest = simple;
    let tag = null;

    if (!rest.startsWith('.')) {
        const dot = rest.indexOf('.');
        tag = (dot === -1 ? rest : rest.slice(0, dot)).toLowerCase();
        rest = dot === -1 ? '' : rest.slice(dot);
    }

    if (tag && node.localName !== tag) return false;

    const classes = rest.split('.').filter(Boolean);
    const own = new Set(node._className.split(/\s+/).filter(Boolean));

    return classes.every((name) => own.has(name));
}

function matches(node, selector) {
    const parts = selector.trim().split(/\s+/);
    if (!matchesSimple(node, parts.at(-1))) return false;

    let index = parts.length - 2;
    let parent = node.parentNode;

    while (index >= 0 && parent) {
        if (matchesSimple(parent, parts[index])) index -= 1;
        parent = parent.parentNode;
    }

    return index < 0;
}

function h(tag, attrs = {}, children = []) {
    const node = new MiniNode(tag);
    Object.entries(attrs).forEach(([key, value]) => node.setAttribute(key, value));
    node.append(...children);

    return node;
}

const document = {
    createElement: (tag) => new MiniNode(tag),
    createElementNS: (_ns, tag) => new MiniNode(tag, _ns),
    body: new MiniNode('body'),
    querySelector(selector) {
        return this.body.querySelector(selector);
    },
};

globalThis.document = document;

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
    const root = h('div', { 'data-stats-traffic': '' }, [
        h('div', { 'data-traffic-meters': '', 'data-listens-label': 'پخش معتبر', 'data-radio-label': 'از رادیو', 'data-downloads-label': 'دانلود' }),
        h('div', { 'data-traffic-top': '', 'data-empty': 'پخشی نیست' }),
        h('div', { 'data-traffic-share': '', 'data-total-label': 'پخش', 'data-empty': 'پخشی نیست' }),
        h('ul', { 'data-traffic-share-legend': '' }),
        h('p', { 'data-traffic-peak': '', 'data-template': 'بیشترین: :day ساعت :hour (:count)' }),
        h('div', { 'data-traffic-heatmap': '', 'data-label': 'ساعت‌ها', 'data-cell-label': ':day، ساعت :hour — :count پخش', 'data-empty': 'پخشی نیست' }),
    ]);
    document.body.replaceChildren(root);

    return root;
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
