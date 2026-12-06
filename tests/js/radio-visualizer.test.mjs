// اجرا: node tests/js/radio-visualizer.test.mjs  (jsdom لازم است)
import assert from 'node:assert/strict';
import { JSDOM } from 'jsdom';

const dom = new JSDOM('<!doctype html><body></body>', { url: 'http://localhost:8000/radio' });
Object.assign(globalThis, { window: dom.window, document: dom.window.document, Event: dom.window.Event, EventTarget: dom.window.EventTarget });
const { createVisualizer, levelsFromSpectrum, smooth } = await import('../../resources/js/modules/radio-visualizer.js');

let pass = 0;
const test = async (name, fn) => { try { await fn(); pass++; console.log('PASS', name); } catch (e) { console.log('FAIL', name, e.message); process.exitCode = 1; } };

function makeEq(n = 8) {
    const eq = document.createElement('div');
    for (let i = 0; i < n; i += 1) eq.appendChild(document.createElement('span'));
    return eq;
}

function makeEnv({ state = 'running', src = 'http://localhost:8000/storage/a.mp3', reduced = false, withAudio = true } = {}) {
    const calls = { contexts: 0, sources: 0, closed: 0 };
    const queue = [];
    class FakeContext {
        constructor() { calls.contexts++; this.state = 'suspended'; this.destination = {}; }
        async resume() { this.state = state; }
        async close() { calls.closed++; }
        createAnalyser() { return { fftSize: 0, frequencyBinCount: 128, connect() {}, getByteFrequencyData(d) { d.fill(200); } }; }
        createMediaElementSource() { calls.sources++; return { connect() {} }; }
    }
    const win = {
        location: { href: 'http://localhost:8000/radio', origin: 'http://localhost:8000' },
        matchMedia: () => ({ matches: reduced }),
        ...(withAudio ? { AudioContext: FakeContext } : {}),
    };
    const audio = { currentSrc: src, src };
    return { calls, queue, win, audio, raf: (cb) => queue.push(cb), caf: () => {}, flush() { const cb = queue.shift(); cb?.(); } };
}

await test('levelsFromSpectrum: silence = floor, loud = near 1, always within bounds', () => {
    const quiet = levelsFromSpectrum(new Uint8Array(128), 32);
    assert.equal(quiet.length, 32);
    assert.ok(quiet.every((v) => v === 0.12));
    const loud = levelsFromSpectrum(new Uint8Array(128).fill(255), 32);
    assert.ok(loud.every((v) => v <= 1 && v >= 0.12));
    const mid = levelsFromSpectrum(new Uint8Array(128).fill(100), 32);
    assert.ok(mid[31] > mid[0]); // فرکانس‌های بالا کمی تقویت می‌شوند
    const bass = new Uint8Array(128); bass.fill(255, 1, 4);
    const levels = levelsFromSpectrum(bass, 32);
    assert.ok(levels[0] > 0.9 && levels[31] === 0.12);
});

await test('smooth: rises fast and falls slowly', () => {
    assert.ok(smooth(0, 1) > 0.5);
    assert.ok(1 - smooth(1, 0) < 0.25);
});

await test('start builds one graph, turns on is-live and writes --level each frame; stop clears them', async () => {
    const env = makeEnv(); const eq = makeEq();
    const viz = createVisualizer({ audio: env.audio, eq, win: env.win, raf: env.raf, caf: env.caf });
    await viz.start();
    assert.equal(env.calls.sources, 1);
    assert.ok(eq.classList.contains('is-live'));
    env.flush();
    const value = eq.firstChild.style.getPropertyValue('--level');
    assert.ok(Number(value) > 0.12, value);
    viz.stop();
    assert.equal(eq.classList.contains('is-live'), false);
    assert.equal(eq.firstChild.style.getPropertyValue('--level'), '');
});

await test('a second visualizer for the same <audio> reuses the graph (no second source)', async () => {
    const env = makeEnv();
    for (let i = 0; i < 2; i += 1) {
        const viz = createVisualizer({ audio: env.audio, eq: makeEq(), win: env.win, raf: env.raf, caf: env.caf });
        await viz.start(); viz.destroy();
    }
    assert.equal(env.calls.sources, 1); assert.equal(env.calls.contexts, 1);
});

await test('cross-origin audio never touches Web Audio (it would be silenced)', async () => {
    const env = makeEnv({ src: 'http://127.0.0.1:8000/storage/a.mp3' }); const eq = makeEq();
    const viz = createVisualizer({ audio: env.audio, eq, win: env.win, raf: env.raf, caf: env.caf });
    await viz.start();
    assert.equal(env.calls.contexts, 0); assert.equal(env.calls.sources, 0);
    assert.equal(eq.classList.contains('is-live'), false);
});

await test('a context that stays suspended is closed before the audio is connected', async () => {
    const env = makeEnv({ state: 'suspended' }); const eq = makeEq();
    const viz = createVisualizer({ audio: env.audio, eq, win: env.win, raf: env.raf, caf: env.caf });
    await viz.start();
    assert.equal(env.calls.sources, 0); assert.equal(env.calls.closed, 1);
    assert.equal(eq.classList.contains('is-live'), false);
});

await test('no Web Audio support or reduced motion: silently stays on the CSS animation', async () => {
    for (const opts of [{ withAudio: false }, { reduced: true }]) {
        const env = makeEnv(opts); const eq = makeEq();
        const viz = createVisualizer({ audio: env.audio, eq, win: env.win, raf: env.raf, caf: env.caf });
        await viz.start();
        assert.equal(env.calls.contexts, 0);
        assert.equal(eq.classList.contains('is-live'), false);
    }
});

await test('stop during the async setup cancels going live', async () => {
    const env = makeEnv(); const eq = makeEq();
    const viz = createVisualizer({ audio: env.audio, eq, win: env.win, raf: env.raf, caf: env.caf });
    const started = viz.start(); viz.stop(); await started;
    assert.equal(eq.classList.contains('is-live'), false);
});

// یکپارچگی با radio.js: روی پخش start و روی مکث stop صدا زده می‌شود.
const { createEngine } = await import('../../resources/js/modules/player/engine.js');
const { initRadio } = await import('../../resources/js/modules/radio.js');
await test('radio.js drives the visualizer: start on play, stop on pause, destroy on leave', async () => {
    document.body.innerHTML = `<section class="onair" data-radio data-url="/radio/next" data-source-label="r" data-source-url="/radio" data-msg-idle="i" data-msg-loading="l" data-msg-error="e" data-msg-fetch-error="f" data-label-play="p" data-label-pause="s">
      <div data-radio-cover><img hidden data-radio-image></div><a data-radio-title hidden></a><p data-radio-artists></p><p data-radio-status></p>
      <span data-radio-current></span><input type="range" data-radio-seek><span data-radio-duration></span>
      <div data-radio-eq><span></span></div>
      <button data-radio-toggle><svg data-icon-play></svg><svg data-icon-pause hidden></svg></button>
      <button data-radio-prev></button><button data-radio-next></button><button data-radio-back></button><button data-radio-forward></button></section>`;
    class FakeAudio extends EventTarget {
        constructor() { super(); this.paused = true; this.ended = false; this.currentTime = 0; this.duration = NaN; this._src = null; this.volume = 1; this.muted = false; }
        set src(v) { this._src = v; } get src() { return this._src; }
        getAttribute() { return this._src; } removeAttribute() { this._src = null; } load() {}
        play() { this.paused = false; this.dispatchEvent(new Event('play')); this.dispatchEvent(new Event('playing')); return Promise.resolve(); }
        pause() { if (!this.paused) { this.paused = true; this.dispatchEvent(new Event('pause')); } }
    }
    const audio = new FakeAudio();
    const engine = createEngine({ audio, fetcher: async () => ({ ok: true, status: 200, json: async () => ({ id: 1, title: 'a', artists: [], url: '/s', cover: null, src: '/f' }) }) });
    assert.equal(engine.audio, audio);
    const log = [];
    const root = document.querySelector('[data-radio]');
    const radio = initRadio(root, { engine, visualizerFactory: ({ audio: a, eq }) => { assert.equal(a, audio); assert.ok(eq); return { start: () => log.push('start'), stop: () => log.push('stop'), destroy: () => log.push('destroy') }; } });
    const tick = () => new Promise((r) => setTimeout(r, 0));
    root.querySelector('[data-radio-toggle]').click(); await tick(); await tick();
    assert.ok(log.includes('start'));
    root.querySelector('[data-radio-toggle]').click();
    assert.equal(log.at(-1), 'stop');
    radio.destroy();
    assert.equal(log.at(-1), 'destroy');
});
console.log(`${pass}/9`);
