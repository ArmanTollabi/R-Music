// اجرا: node tests/js/pjax.test.mjs  (jsdom لازم است)
import assert from 'node:assert/strict';
import { JSDOM } from 'jsdom';

const html = (title, assets, { pjax = '1', body = 'x' } = {}) => `<!doctype html><html><head><title>${title}</title>
<meta name="site-pjax" content="${pjax}"><meta name="description" content="d"><meta name="robots" content="r"><meta name="csrf-token" content="t">
<link rel="canonical" href="http://localhost/"><link rel="stylesheet" href="/build/app.css">${assets}</head>
<body><nav class="site-header"><div class="site-nav"></div></nav><main id="main">${body}</main></body></html>`;

const dom = new JSDOM(html('رادیو', '<script type="module" src="/build/app.js"></script>', { body: 'radio' }), { url: 'http://localhost/radio' });
Object.assign(globalThis, { window: dom.window, document: dom.window.document, Event: dom.window.Event, CustomEvent: dom.window.CustomEvent, HTMLElement: dom.window.HTMLElement });
const { initPjax, missingAssets } = await import('../../resources/js/modules/pjax.js');

let pass = 0;
const test = async (name, fn) => { try { await fn(); pass++; console.log('PASS', name); } catch (e) { console.log('FAIL', name, e.message); process.exitCode = 1; } };

const reply = (body, status = 200, type = 'text/html; charset=UTF-8') => ({ ok: status >= 200 && status < 300, status, url: 'http://localhost/', headers: { get: () => type }, text: async () => body });

function setup(fetcher) {
    document.documentElement.innerHTML = new dom.window.DOMParser().parseFromString(html('رادیو', '<script type="module" src="/build/app.js"></script>', { body: 'radio' }), 'text/html').documentElement.innerHTML;
    const assigned = [];
    const warnings = [];
    const win = {
        history: dom.window.history, DOMParser: dom.window.DOMParser, AbortController: dom.window.AbortController, DOMException: dom.window.DOMException,
        CustomEvent: dom.window.CustomEvent, scrollY: 0, scrollTo() {}, setTimeout: (...a) => setTimeout(...a), clearTimeout: (...a) => clearTimeout(...a),
        location: { href: 'http://localhost/radio', origin: 'http://localhost', assign: (u) => assigned.push(u) },
        addEventListener() {}, removeEventListener() {}, console: { warn: (...a) => warnings.push(a.join(' ')) },
    };
    const api = initPjax({ win, doc: document, fetcher, skeletonDelay: 99999, retryDelay: 1 });
    return { api, assigned, warnings };
}
const home = (assets = '<script type="module" src="/build/app.js"></script>') => html('خانه', assets, { body: 'home' });
const go = (t) => t.api.navigate(new URL('http://localhost/'));

await test('missingAssets: extras on the live page are fine, missing ones are reported', () => {
    const live = new dom.window.DOMParser().parseFromString(html('a', '<script src="/x.js"></script><script src="/ext.js"></script>'), 'text/html');
    const next = new dom.window.DOMParser().parseFromString(html('b', '<script src="/x.js"></script>'), 'text/html');
    assert.deepEqual(missingAssets(next, live), []);
    assert.deepEqual(missingAssets(live, next), ['/ext.js']);
});

await test('the live page has an extra script (extension / lazy chunk): still swaps without reload', async () => {
    const t = setup(async () => reply(home()));
    const extra = document.createElement('script'); extra.src = '/injected.js'; document.head.append(extra);
    await go(t);
    assert.equal(document.getElementById('main').textContent, 'home');
    assert.deepEqual(t.assigned, []);
    t.api.destroy();
});

await test('target needs an asset the live page lacks: full reload with the reason in console', async () => {
    const t = setup(async () => reply(home('<script type="module" src="/build/app.js"></script><script src="/build/new.js"></script>')));
    await go(t);
    assert.equal(t.assigned.length, 1);
    assert.match(t.warnings[0], /\[pjax\] full reload: target needs assets this page lacks: \/build\/new\.js/);
    t.api.destroy();
});

await test('a network error on the first try is retried once and the swap succeeds', async () => {
    let n = 0;
    const t = setup(async () => { if (++n === 1) throw new TypeError('Failed to fetch'); return reply(home()); });
    await go(t);
    assert.equal(n, 2);
    assert.equal(document.getElementById('main').textContent, 'home');
    assert.deepEqual(t.assigned, []);
    t.api.destroy();
});

await test('a 500 on the first try is retried once and the swap succeeds', async () => {
    let n = 0;
    const t = setup(async () => (++n === 1 ? reply('err', 500) : reply(home())));
    await go(t);
    assert.equal(n, 2);
    assert.deepEqual(t.assigned, []);
    t.api.destroy();
});

await test('two failures in a row fall back to a full reload with the reason', async () => {
    let n = 0;
    const t = setup(async () => { n++; throw new TypeError('Failed to fetch'); });
    await go(t);
    assert.equal(n, 2);
    assert.equal(t.assigned.length, 1);
    assert.match(t.warnings[0], /error: Failed to fetch/);
    t.api.destroy();
});

await test('a 404 is not retried; non-html and a page without the marker reload with reasons', async () => {
    let n = 0;
    let t = setup(async () => { n++; return reply('nope', 404); });
    await go(t);
    assert.equal(n, 1);
    assert.match(t.warnings[0], /response 404/);
    t.api.destroy();

    t = setup(async () => reply(html('x', '', { pjax: '0' })));
    await go(t);
    assert.match(t.warnings[0], /no site-pjax marker/);
    t.api.destroy();
});

console.log(`${pass} passed`);
