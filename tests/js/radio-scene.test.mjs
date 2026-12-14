// اجرا: node tests/js/radio-scene.test.mjs  (jsdom لازم است)
import assert from 'node:assert/strict';
import { JSDOM } from 'jsdom';

const dom = new JSDOM('<!doctype html><title>R Music | رادیو</title><body></body>', { url: 'http://localhost/' });
Object.assign(globalThis, { window: dom.window, document: dom.window.document, Event: dom.window.Event, EventTarget: dom.window.EventTarget });
const { createEngine } = await import('../../resources/js/modules/player/engine.js');
const { initRadio } = await import('../../resources/js/modules/radio.js');

document.body.innerHTML = `<section class="onair" data-radio data-url="/radio/next" data-source-label="رادیو" data-source-url="/radio"
 data-msg-idle="شروع" data-msg-loading="بارگذاری" data-msg-error="خطا" data-msg-fetch-error="اتصال" data-label-play="پخش" data-label-pause="توقف">
 <div data-radio-cover><img hidden data-radio-image><svg></svg></div>
 <a data-radio-title hidden></a><p data-radio-artists></p><p data-radio-status></p>
 <span data-radio-current></span><input type="range" data-radio-seek><span data-radio-duration></span>
 <button data-radio-toggle><svg data-icon-play></svg><svg data-icon-pause hidden></svg></button>
 <button data-radio-prev></button><button data-radio-next></button><button data-radio-back></button><button data-radio-forward></button></section>`;

class FakeAudio extends EventTarget {
    constructor() { super(); this.paused = true; this.ended = false; this.currentTime = 0; this.duration = NaN; this._src = null; this.volume = 1; this.muted = false; }
    set src(v) { this._src = v; this.currentTime = 0; } get src() { return this._src; }
    getAttribute() { return this._src; } removeAttribute() { this._src = null; } load() {}
    play() { this.paused = false; this.dispatchEvent(new Event('play')); this.dispatchEvent(new Event('playing')); return Promise.resolve(); }
    pause() { if (!this.paused) { this.paused = true; this.dispatchEvent(new Event('pause')); } }
}
const songs = [
    { id: 1, title: 'یک', artists: ['الف'], url: '/songs/1', cover: '/c/1.jpg', src: '/f/1' },
    { id: 2, title: 'دو', artists: [], url: '/songs/2', cover: null, src: '/f/2' },
];
let n = 0;
const fetcher = async () => ({ ok: true, status: 200, json: async () => songs[n++ % 2] });
const engine = createEngine({ audio: new FakeAudio(), fetcher });
const root = document.querySelector('[data-radio]');
initRadio(root, { engine });
const tick = () => new Promise((r) => setTimeout(r, 0));
let pass = 0;
const test = async (name, fn) => { try { await fn(); pass++; console.log('PASS', name); } catch (e) { console.log('FAIL', name, e.message); process.exitCode = 1; } };

await test('idle: no classes and no cover variable', () => {
    for (const c of ['is-playing', 'has-track', 'has-cover']) assert.equal(root.classList.contains(c), false);
    assert.equal(root.style.getPropertyValue('--onair-cover'), '');
});
await test('start: has-track, is-playing, has-cover and the cover url variable', async () => {
    root.querySelector('[data-radio-toggle]').click(); await tick(); await tick();
    assert.ok(root.classList.contains('has-track')); assert.ok(root.classList.contains('is-playing')); assert.ok(root.classList.contains('has-cover'));
    assert.equal(root.style.getPropertyValue('--onair-cover'), 'url("/c/1.jpg")');
});
await test('pause keeps the track scene but stops the playing state', () => {
    root.querySelector('[data-radio-toggle]').click();
    assert.equal(root.classList.contains('is-playing'), false); assert.ok(root.classList.contains('has-track')); assert.ok(root.classList.contains('has-cover'));
});
await test('next song without a cover clears the cover variable and class', async () => {
    root.querySelector('[data-radio-next]').click(); await tick(); await tick();
    assert.equal(root.querySelector('[data-radio-title]').textContent, 'دو');
    assert.equal(root.classList.contains('has-cover'), false); assert.equal(root.style.getPropertyValue('--onair-cover'), '');
    assert.ok(root.classList.contains('has-track'));
});
console.log(`${pass}/4`);
