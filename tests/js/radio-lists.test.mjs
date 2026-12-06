// اجرا: node tests/js/radio-lists.test.mjs  (jsdom لازم است)
import assert from 'node:assert/strict';
import { JSDOM } from 'jsdom';

const dom = new JSDOM('<!doctype html><title>x</title><body></body>', { url: 'http://localhost/' });
Object.assign(globalThis, { window: dom.window, document: dom.window.document, Event: dom.window.Event, EventTarget: dom.window.EventTarget });
const { createEngine } = await import('../../resources/js/modules/player/engine.js');
const { initRadio } = await import('../../resources/js/modules/radio.js');

document.body.innerHTML = `<section class="onair" data-radio data-url="/radio/next" data-source-label="r" data-source-url="/radio"
 data-msg-idle="شروع" data-msg-loading="l" data-msg-error="e" data-msg-fetch-error="f" data-label-play="p" data-label-pause="s"
 data-msg-upnext-hint="با شروع پخش…" data-msg-upnext-loading="در حال انتخاب…">
 <div data-radio-cover><img hidden data-radio-image></div><a data-radio-title hidden></a><p data-radio-artists></p><p data-radio-status></p>
 <span data-radio-current></span><input type="range" data-radio-seek><span data-radio-duration></span>
 <button data-radio-toggle><svg data-icon-play></svg><svg data-icon-pause hidden></svg></button>
 <button data-radio-prev></button><button data-radio-next></button><button data-radio-back></button><button data-radio-forward></button>
 <button data-radio-upnext disabled><span><img hidden data-radio-upnext-image></span><strong data-radio-upnext-title>با شروع پخش…</strong><small data-radio-upnext-artists></small></button>
 <ol data-radio-recent></ol><p data-radio-recent-empty>خالی</p></section>`;

class FakeAudio extends EventTarget {
    constructor() { super(); this.paused = true; this.ended = false; this.currentTime = 0; this.duration = NaN; this._src = null; this.volume = 1; this.muted = false; }
    set src(v) { this._src = v; } get src() { return this._src; }
    getAttribute() { return this._src; } removeAttribute() { this._src = null; } load() {}
    play() { this.paused = false; this.dispatchEvent(new Event('play')); this.dispatchEvent(new Event('playing')); return Promise.resolve(); }
    pause() { if (!this.paused) { this.paused = true; this.dispatchEvent(new Event('pause')); } }
}
let n = 0;
const fetcher = async () => { const id = ++n + 10; return { ok: true, status: 200, json: async () => ({ id, title: `آهنگ ${id}`, artists: ['الف', 'ب'], url: `/songs/${id}`, cover: id % 2 ? `/c/${id}.jpg` : null, src: `/f/${id}` }) }; };
const engine = createEngine({ audio: new FakeAudio(), fetcher });
const root = document.querySelector('[data-radio]');
initRadio(root, { engine });
const tick = () => new Promise((r) => setTimeout(r, 0));
const $ = (s) => root.querySelector(s);
let pass = 0;
const test = async (name, fn) => { try { await fn(); pass++; console.log('PASS', name); } catch (e) { console.log('FAIL', name, e.message); process.exitCode = 1; } };

await test('idle: hint shown, up-next button disabled, recent empty message visible', () => {
    assert.equal($('[data-radio-upnext-title]').textContent, 'با شروع پخش…');
    assert.equal($('[data-radio-upnext]').disabled, true);
    assert.equal($('[data-radio-recent-empty]').hidden, false);
    assert.equal($('[data-radio-recent]').children.length, 0);
});
await test('after start: loading text first, then the previewed song with artists and cover', async () => {
    $('[data-radio-toggle]').click(); await tick(); await tick(); await tick();
    assert.equal($('[data-radio-title]').textContent, 'آهنگ 11');
    assert.equal($('[data-radio-upnext-title]').textContent, 'آهنگ 12');
    assert.equal($('[data-radio-upnext-artists]').textContent, 'الف، ب');
    assert.equal($('[data-radio-upnext]').disabled, false);
    assert.equal($('[data-radio-upnext-image]').hidden, true); // ۱۲ کاور ندارد
});
await test('clicking the up-next card plays exactly that song', async () => {
    $('[data-radio-upnext]').click(); await tick(); await tick(); await tick();
    assert.equal($('[data-radio-title]').textContent, 'آهنگ 12');
    assert.equal($('[data-radio-upnext-title]').textContent, 'آهنگ 13');
    assert.equal($('[data-radio-upnext-image]').getAttribute('src'), '/c/13.jpg');
});
await test('recent list: newest first, links to the song pages, empty message hidden, text escaped', async () => {
    const items = [...$('[data-radio-recent]').querySelectorAll('a')];
    assert.deepEqual(items.map((a) => a.getAttribute('href')), ['/songs/11']);
    assert.equal($('[data-radio-recent-empty]').hidden, true);
    $('[data-radio-next]').click(); await tick(); await tick(); await tick();
    const hrefs = [...$('[data-radio-recent]').querySelectorAll('a')].map((a) => a.getAttribute('href'));
    assert.deepEqual(hrefs, ['/songs/12', '/songs/11']);
    const covers = [...$('[data-radio-recent]').querySelectorAll('a')].map((a) => a.querySelector('img')?.getAttribute('src') ?? null);
    assert.deepEqual(covers, [null, '/c/11.jpg']); // ۱۲ کاور ندارد، ۱۱ دارد
});
await test('titles are inserted as text, never as HTML', async () => {
    const bad = { id: 99, title: '<img src=x onerror=alert(1)>', artists: ['<b>x</b>'], url: '/songs/99', cover: null, src: '/f/99' };
    let first = true;
    const e2 = createEngine({ audio: new FakeAudio(), fetcher: async () => ({ ok: true, json: async () => (first ? (first = false, { ...bad, id: 98, title: 'اول' }) : bad) }) });
    const host = document.createElement('div'); host.innerHTML = root.outerHTML; document.body.append(host);
    const r2 = host.querySelector('[data-radio]'); initRadio(r2, { engine: e2 });
    r2.querySelector('[data-radio-toggle]').click(); await tick(); await tick(); await tick();
    const title = r2.querySelector('[data-radio-upnext-title]');
    assert.equal(title.textContent, bad.title); assert.equal(title.children.length, 0);
    assert.equal(r2.querySelectorAll('img[onerror]').length, 0);
});
await test('stopping the radio returns the cards to their idle state', async () => {
    engine.stop(); await tick();
    assert.equal($('[data-radio-upnext]').disabled, true);
    assert.equal($('[data-radio-upnext-title]').textContent, 'با شروع پخش…');
    assert.equal($('[data-radio-recent]').children.length, 0);
    assert.equal($('[data-radio-recent-empty]').hidden, false);
});
console.log(`${pass}/6`);
