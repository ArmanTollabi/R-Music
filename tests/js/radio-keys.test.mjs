// اجرا: node tests/js/radio-keys.test.mjs  (jsdom لازم است)
import assert from 'node:assert/strict';
import { JSDOM } from 'jsdom';

const dom = new JSDOM('<!doctype html><title>x</title><body></body>', { url: 'http://localhost/' });
Object.assign(globalThis, { CustomEvent: dom.window.CustomEvent, window: dom.window, document: dom.window.document, Event: dom.window.Event, EventTarget: dom.window.EventTarget, KeyboardEvent: dom.window.KeyboardEvent });
const { createEngine } = await import('../../resources/js/modules/player/engine.js');
const { initRadio, shouldIgnoreKey } = await import('../../resources/js/modules/radio.js');

const page = (guest) => `<section class="onair" data-radio data-url="/radio/next" data-source-label="r" data-source-url="/radio"
 data-msg-idle="شروع" data-msg-loading="l" data-msg-error="e" data-msg-fetch-error="f" data-label-play="p" data-label-pause="s"
 data-msg-upnext-hint="هینت" data-msg-upnext-loading="در حال انتخاب…"
 data-label-like="پسندیدن" data-label-unlike="حذف" data-msg-like-error="خطا در پسند"
 ${guest ? 'data-login-url="/login"' : ''}>
 <div data-radio-cover><img hidden data-radio-image></div><a data-radio-title hidden></a><p data-radio-artists></p><p data-radio-status></p>
 <span data-radio-current></span><input type="range" data-radio-seek><span data-radio-duration></span>
 <button data-radio-toggle><svg data-icon-play></svg><svg data-icon-pause hidden></svg></button>
 <button data-radio-prev></button><button data-radio-next></button><button data-radio-back></button><button data-radio-forward></button>
 <button data-radio-like hidden aria-pressed="false"><svg data-radio-like-icon></svg><span data-radio-like-label>پسندیدن</span></button>
 <button data-radio-upnext disabled><span><img hidden data-radio-upnext-image></span><strong data-radio-upnext-title>هینت</strong><small data-radio-upnext-artists></small></button>
 <ol data-radio-recent></ol><p data-radio-recent-empty>خالی</p><input data-typing></section><meta name="csrf-token" content="tok">`;

class FakeAudio extends EventTarget {
    constructor() { super(); this.paused = true; this.ended = false; this.currentTime = 0; this.duration = NaN; this._src = null; this.volume = 1; this.muted = false; }
    set src(v) { this._src = v; } get src() { return this._src; }
    getAttribute() { return this._src; } removeAttribute() { this._src = null; } load() {}
    play() { this.paused = false; this.dispatchEvent(new Event('play')); this.dispatchEvent(new Event('playing')); return Promise.resolve(); }
    pause() { if (!this.paused) { this.paused = true; this.dispatchEvent(new Event('pause')); } }
}
const tick = () => new Promise((r) => setTimeout(r, 0));
const settle = async () => { for (let i = 0; i < 4; i++) await tick(); };
let pass = 0;
const test = async (name, fn) => { try { await fn(); pass++; console.log('PASS', name); } catch (e) { console.log('FAIL', name, e.message); process.exitCode = 1; } };

function setup({ guest = false, likeResponse } = {}) {
    document.body.innerHTML = page(guest);
    let n = 0;
    const fetcher = async () => { const id = ++n + 10; return { ok: true, status: 200, json: async () => ({ id, title: `آهنگ ${id}`, artists: ['الف'], url: `/songs/${id}`, cover: `/c/${id}.jpg`, thumb: `/t/${id}.webp`, liked: id === 11, like_url: `/songs/slug-${id}/like`, unlike_url: `/songs/slug-${id}/unlike`, src: `/f/${id}` }) }; };
    const audio = new FakeAudio();
    const engine = createEngine({ audio, fetcher });
    const calls = [];
    const likeFetcher = async (url, init) => {
        calls.push({ url, method: init.method, csrf: init.headers['X-CSRF-TOKEN'] });
        if (likeResponse) return likeResponse(url, init);
        return { ok: true, status: 200, json: async () => ({ liked: init.method === 'POST' }) };
    };
    const navigated = [];
    const root = document.querySelector('[data-radio]');
    const radio = initRadio(root, { engine, likeFetcher, navigate: (u) => navigated.push(u) });
    const $ = (s) => root.querySelector(s);
    return { engine, audio, calls, navigated, root, radio, $ };
}
const key = (code, opts = {}, target = document.body) => {
    const ev = new KeyboardEvent('keydown', { code, bubbles: true, cancelable: true, ...opts });
    target.dispatchEvent(ev);
    return ev;
};

await test('Space starts the radio, then toggles pause/play; page scroll is prevented', async () => {
    const t = setup();
    const ev = key('Space'); await settle();
    assert.equal(ev.defaultPrevented, true);
    assert.equal(t.$('[data-radio-title]').textContent, 'آهنگ 11');
    assert.equal(t.audio.paused, false);
    key('Space'); await settle();
    assert.equal(t.audio.paused, true);
    key('Space'); await settle();
    assert.equal(t.audio.paused, false);
    t.radio.destroy();
});

await test('N plays the next random song; works even before the radio started', async () => {
    const t = setup();
    key('KeyN'); await settle();
    assert.equal(t.$('[data-radio-title]').textContent, 'آهنگ 11');
    key('KeyN'); await settle();
    assert.equal(t.$('[data-radio-title]').textContent, 'آهنگ 12');
    t.radio.destroy();
});

await test('arrow keys seek ±10s, clamped, and only while radio plays', async () => {
    const t = setup();
    const idle = key('ArrowRight');
    assert.equal(idle.defaultPrevented, false);
    key('Space'); await settle();
    t.audio.duration = 100; t.audio.currentTime = 50; t.audio.dispatchEvent(new Event('loadedmetadata')); await tick();
    key('ArrowRight'); assert.equal(t.audio.currentTime, 60);
    key('ArrowLeft'); key('ArrowLeft'); assert.equal(t.audio.currentTime, 40);
    t.audio.currentTime = 4; key('ArrowLeft'); assert.equal(t.audio.currentTime, 0);
    t.audio.currentTime = 95; key('ArrowRight'); assert.equal(t.audio.currentTime, 100);
    t.radio.destroy();
});

await test('shortcuts are ignored: modifiers, typing in inputs, Space on a focused button', async () => {
    const t = setup();
    key('Space', { ctrlKey: true }); key('KeyN', { metaKey: true }); key('KeyN', { altKey: true }); await settle();
    assert.equal(t.$('[data-radio-title]').hidden, true);
    key('Space', {}, t.$('[data-typing]')); key('KeyN', {}, t.$('[data-typing]')); await settle();
    assert.equal(t.$('[data-radio-title]').hidden, true);
    key('Space', {}, t.$('[data-radio-next]')); await settle();
    assert.equal(t.$('[data-radio-title]').hidden, true);
    assert.equal(shouldIgnoreKey({ code: 'Space', target: t.$('[data-radio-next]') }), true);
    assert.equal(shouldIgnoreKey({ code: 'KeyN', target: t.$('[data-radio-next]') }), false);
    t.radio.destroy();
});

await test('destroy removes the keyboard listener', async () => {
    const t = setup();
    t.radio.destroy();
    key('KeyN'); await settle();
    assert.equal(t.$('[data-radio-title]').hidden, true);
});

await test('like button: hidden until playing; shows server liked state; click DELETEs, again POSTs with the URLs the server gave', async () => {
    const t = setup();
    assert.equal(t.$('[data-radio-like]').hidden, true);
    key('Space'); await settle();
    const btn = t.$('[data-radio-like]');
    assert.equal(btn.hidden, false);
    assert.equal(btn.getAttribute('aria-pressed'), 'true'); // آهنگ ۱۱ از سرور liked آمده
    assert.equal(t.$('[data-radio-like-label]').textContent, 'حذف');
    btn.click(); await settle();
    assert.deepEqual(t.calls[0], { url: '/songs/slug-11/unlike', method: 'DELETE', csrf: 'tok' });
    assert.equal(btn.getAttribute('aria-pressed'), 'false');
    assert.equal(btn.classList.contains('is-liked'), false);
    btn.click(); await settle();
    assert.deepEqual(t.calls[1], { url: '/songs/slug-11/like', method: 'POST', csrf: 'tok' });
    assert.equal(btn.getAttribute('aria-pressed'), 'true');
    assert.equal(btn.disabled, false);
    t.radio.destroy();
});

await test('L toggles like; the choice is remembered when going back to the song', async () => {
    const t = setup();
    key('Space'); await settle();
    key('KeyL'); await settle(); // ۱۱ از liked به unliked
    assert.equal(t.$('[data-radio-like]').getAttribute('aria-pressed'), 'false');
    key('KeyN'); await settle();
    assert.equal(t.$('[data-radio-title]').textContent, 'آهنگ 12');
    assert.equal(t.$('[data-radio-like]').getAttribute('aria-pressed'), 'false');
    t.$('[data-radio-prev]').click(); await settle();
    assert.equal(t.$('[data-radio-title]').textContent, 'آهنگ 11');
    assert.equal(t.$('[data-radio-like]').getAttribute('aria-pressed'), 'false'); // نه true اولیه‌ی سرور
    t.radio.destroy();
});

await test('guest without a login modal on the page: falls back to the login page, no request', async () => {
    const t = setup({ guest: true });
    key('Space'); await settle();
    t.$('[data-radio-like]').click(); await settle();
    assert.deepEqual(t.navigated, ['/login']);
    assert.equal(t.calls.length, 0);
    t.radio.destroy();
});

await test('guest with the login modal: event fires, no navigation, music keeps playing; after login the like is sent once', async () => {
    const t = setup({ guest: true });
    key('Space'); await settle();
    key('KeyN'); await settle(); // آهنگ دوم؛ در داده‌ی تستی فقط آهنگ اول «پسندیده» است، در عمل برای مهمان liked همیشه false است
    const seen = [];
    const onReq = (e) => { seen.push(e.detail); e.preventDefault(); };
    document.addEventListener('site:login-required', onReq);
    try {
    t.$('[data-radio-like]').click(); await settle();
    assert.deepEqual(seen, [{ intent: 'like' }]);
    assert.deepEqual(t.navigated, []);
    assert.equal(t.calls.length, 0);
    assert.equal(t.audio.paused, false);
    // بعد از ورود، صفحه تازه می‌شود و نمونه‌ی تازه‌ی رادیو (بدون data-login-url) روی همان موتور سوار می‌شود.
    t.radio.destroy();
    document.body.innerHTML = page(false);
    const root2 = document.querySelector('[data-radio]');
    const calls = [];
    const radio2 = initRadio(root2, { engine: t.engine, likeFetcher: async (url, init) => { calls.push({ url, method: init.method }); return { ok: true, status: 200, json: async () => ({ liked: true }) }; } });
    document.dispatchEvent(new CustomEvent('site:logged-in', { detail: { intent: 'like' } })); await settle();
    assert.equal(calls.length, 1);
    assert.equal(calls[0].method, 'POST');
    assert.match(calls[0].url, /\/like$/);
    assert.equal(root2.querySelector('[data-radio-like]').getAttribute('aria-pressed'), 'true');
    // دومین رویداد (یا پسند از قبل انجام‌شده) دوباره درخواست نمی‌دهد؛ و intent دیگر کاری نمی‌کند.
    document.dispatchEvent(new CustomEvent('site:logged-in', { detail: { intent: 'like' } })); await settle();
    document.dispatchEvent(new CustomEvent('site:logged-in', { detail: { intent: null } })); await settle();
    assert.equal(calls.length, 1);
    assert.equal(t.audio.paused, false);
    radio2.destroy();
    } finally {
        document.removeEventListener('site:login-required', onReq);
    }
});

await test('shortcuts are ignored while a modal dialog is open', () => {
    document.body.innerHTML = '<dialog open><button id="b">x</button></dialog>';
    const ev = new KeyboardEvent('keydown', { code: 'KeyN', bubbles: true, cancelable: true });
    document.getElementById('b').dispatchEvent(ev);
    assert.equal(shouldIgnoreKey(Object.defineProperty(ev, 'target', { value: document.getElementById('b') })), true);
});

await test('401 from the server goes to login; a failure shows the error and keeps the old state', async () => {
    let t = setup({ likeResponse: async () => ({ ok: false, status: 401, json: async () => ({}) }) });
    key('Space'); await settle();
    t.$('[data-radio-like]').click(); await settle();
    assert.equal(t.navigated.length, 1); // مودالی در صفحه نیست: صفحه‌ی ورود
    t.radio.destroy();

    t = setup({ likeResponse: async () => ({ ok: false, status: 500, json: async () => ({}) }) });
    key('Space'); await settle();
    t.$('[data-radio-like]').click(); await settle();
    assert.equal(t.$('[data-radio-status]').textContent, 'خطا در پسند');
    assert.equal(t.$('[data-radio-like]').getAttribute('aria-pressed'), 'true');
    assert.equal(t.$('[data-radio-like]').disabled, false);
    t.radio.destroy();
});

await test('up-next and recent use the small thumb, not the big cover', async () => {
    const t = setup();
    key('Space'); await settle();
    assert.equal(t.$('[data-radio-upnext-image]').getAttribute('src'), '/t/12.webp');
    key('KeyN'); await settle();
    const recentImg = t.$('[data-radio-recent] img');
    assert.equal(recentImg.getAttribute('src'), '/t/11.webp');
    assert.equal(t.$('[data-radio-image]').getAttribute('src'), '/c/12.jpg'); // کاور بزرگ همان اصل است
    t.radio.destroy();
});

console.log(`${pass} passed`);
