// تازه شدن پنل «همین حالا». اجرا: node tests/js/stats-live.test.mjs
import assert from 'node:assert/strict';
import { LIVE_INTERVAL, createLivePoll, createLiveView } from '../../resources/js/modules/stats-live.js';

class MiniNode {
    constructor(tag) {
        this.localName = tag;
        this.childNodes = [];
        this.attrs = new Map();
        this.hidden = false;
        this.parentNode = null;
    }

    set textContent(value) {
        this._text = value == null ? '' : String(value);
        this.childNodes = [];
    }

    get textContent() {
        if (this.childNodes.length === 0) return this._text ?? '';

        return this.childNodes.map((child) => child.textContent).join('');
    }

    get dataset() {
        const data = {};

        for (const [key, value] of this.attrs) {
            if (!key.startsWith('data-')) continue;
            data[key.slice(5).replace(/-([a-z])/g, (_, letter) => letter.toUpperCase())] = value;
        }

        return data;
    }

    setAttribute(key, value) {
        this.attrs.set(key, String(value));
    }

    append(...nodes) {
        nodes.flat().forEach((node) => {
            node.parentNode = this;
            this.childNodes.push(node);
        });
    }

    replaceChildren(...nodes) {
        this.childNodes = [];
        this._text = '';
        this.append(...nodes);
    }

    querySelector(selector) {
        const found = [];
        const walk = (node) => node.childNodes.forEach((child) => {
            found.push(child);
            walk(child);
        });
        walk(this);
        const name = selector.slice(1, -1);

        return found.find((node) => node.attrs.has(name)) ?? null;
    }
}

function h(tag, attrs = {}) {
    const node = new MiniNode(tag);
    Object.entries(attrs).forEach(([key, value]) => node.setAttribute(key, value));

    return node;
}

const document = {
    createElement: (tag) => new MiniNode(tag),
};
globalThis.document = document;

let pass = 0;
const test = async (name, fn) => {
    try {
        await fn();
        pass++;
        console.log('PASS', name);
    } catch (error) {
        console.log('FAIL', name, error.message);
        process.exitCode = 1;
    }
};

function fakeDoc(state) {
    const listeners = new Set();

    return {
        visibilityState: state,
        addEventListener(type, fn) {
            if (type === 'visibilitychange') listeners.add(fn);
        },
        removeEventListener(type, fn) {
            listeners.delete(fn);
        },
        hide() {
            this.visibilityState = 'hidden';
            listeners.forEach((fn) => fn());
        },
        show() {
            this.visibilityState = 'visible';
            listeners.forEach((fn) => fn());
        },
    };
}

function clock() {
    const timers = new Map();
    let next = 1;

    return {
        timers,
        setTimer(fn) {
            const id = next++;
            timers.set(id, fn);

            return id;
        },
        clearTimer(id) {
            timers.delete(id);
        },
    };
}

const ok = (data) => ({ ok: true, json: async () => data });

await test('a visible tab waits one minute and does not fetch early', async () => {
    const calls = [];
    const time = clock();
    const poll = createLivePoll({
        url: '/admin/stats/live',
        fetcher: (url) => {
            calls.push(url);

            return Promise.resolve(ok({ listens_display: '۱' }));
        },
        doc: fakeDoc('visible'),
        setTimer: time.setTimer,
        clearTimer: time.clearTimer,
        onData() {},
    });

    assert.equal(calls.length, 0);
    assert.equal(time.timers.size, 1);
    time.timers.get(1)();
    await Promise.resolve();
    await Promise.resolve();
    assert.deepEqual(calls, ['/admin/stats/live']);
    assert.equal(LIVE_INTERVAL, 60_000);
    poll.stop();
    assert.equal(time.timers.size, 0);
});

await test('a hidden tab never polls, and coming back fetches once', async () => {
    const calls = [];
    const time = clock();
    const doc = fakeDoc('hidden');
    createLivePoll({
        url: '/live',
        fetcher: () => {
            calls.push('go');

            return Promise.resolve(ok({}));
        },
        doc,
        setTimer: time.setTimer,
        clearTimer: time.clearTimer,
        onData() {},
    });

    assert.equal(time.timers.size, 0);
    assert.equal(calls.length, 0);
    doc.show();
    await Promise.resolve();
    await Promise.resolve();
    assert.equal(calls.length, 1);
    assert.equal(time.timers.size, 1);
    doc.hide();
    assert.equal(time.timers.size, 0);
});

await test('a slow older response cannot overwrite a newer one', async () => {
    const pending = [];
    const seen = [];
    const doc = fakeDoc('hidden');
    createLivePoll({
        url: '/live',
        fetcher: () => new Promise((resolve) => pending.push(resolve)),
        doc,
        setTimer() {
            return 1;
        },
        clearTimer() {},
        onData: (data) => seen.push(data.n),
    });

    doc.show();
    doc.hide();
    doc.show();
    pending[0](ok({ n: 1 }));
    pending[1](ok({ n: 2 }));
    await Promise.resolve();
    await Promise.resolve();
    assert.deepEqual(seen, [2]);
});

await test('the view writes the server numbers and the empty note', () => {
    const root = h('section');
    root.append(
        h('dd', { 'data-live-listens': '' }),
        h('dd', { 'data-live-hour': '' }),
        h('dd', { 'data-live-downloads': '' }),
        h('p', { 'data-live-empty': '' }),
        h('div', { 'data-live-top': '', 'data-top-label': 'برتر' }),
        h('svg', { 'data-live-spark': '' }),
    );
    const sparks = [];
    createLiveView(root).render({
        listens_display: '۵',
        hour_display: '۴',
        downloads_display: '۲',
        empty: false,
        top: { title: 'اول', href: '/edit', display: '۵' },
        hours: [0, 1],
    }, { renderSpark: (node, values) => sparks.push(values) });

    assert.equal(root.querySelector('[data-live-listens]').textContent, '۵');
    assert.equal(root.querySelector('[data-live-hour]').textContent, '۴');
    assert.equal(root.querySelector('[data-live-downloads]').textContent, '۲');
    assert.equal(root.querySelector('[data-live-empty]').hidden, true);
    assert.equal(root.querySelector('[data-live-top]').textContent.includes('اول'), true);
    assert.deepEqual(sparks, [[0, 1]]);
});

console.log('passed', pass);
