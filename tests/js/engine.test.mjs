import assert from 'node:assert/strict';
import { createEngine, STORAGE_KEY, MAX_SKIPS, VOLUME_KEY, LISTEN_AFTER } from '../../resources/js/modules/player/engine.js';

class FakeAudio extends EventTarget {
    constructor() { super(); this.paused = true; this.ended = false; this.currentTime = 0; this.duration = NaN; this._src = null; this.failPlay = false; this.volume = 1; this.muted = false; }
    get src() { return this._src; }
    set src(v) { this._src = v; this.currentTime = 0; }
    getAttribute(n) { return n === 'src' ? this._src : null; }
    removeAttribute() { this._src = null; }
    load() {}
    play() { if (this.failPlay) return Promise.reject(new Error('blocked')); this.paused = false; this.ended = false; this.dispatchEvent(new Event('play')); if (!this.noPlaying) this.dispatchEvent(new Event('playing')); return Promise.resolve(); }
    pause() { if (!this.paused) { this.paused = true; this.dispatchEvent(new Event('pause')); } }
    end() { this.ended = true; this.paused = true; this.dispatchEvent(new Event('ended')); }
    fail() { this.dispatchEvent(new Event('error')); }
}
const mem = () => { const m = new Map(); return { getItem: (k) => m.get(k) ?? null, setItem: (k, v) => m.set(k, v), removeItem: (k) => m.delete(k), m }; };
const t = (id) => ({ id, title: 'T' + id, artists: id % 2 ? ['A'] : [], url: '/s/' + id, cover: null, src: '/f/' + id });
const tick = () => new Promise((r) => setTimeout(r, 0));
let pass = 0;
const test = async (name, fn) => { try { await fn(); pass++; console.log('PASS', name); } catch (e) { console.log('FAIL', name, e.message); process.exitCode = 1; } };
const make = (opts = {}) => { const audio = new FakeAudio(); const storage = opts.storage ?? null; return { audio, storage, e: createEngine({ audio, storage, prefs: opts.prefs ?? null, random: opts.random, fetcher: opts.fetcher }) }; };

await test('load plays first track and reports snapshot', async () => {
    const { e, audio } = make();
    e.load([t(1), t(2), t(3)], { source: { key: 'playlist:1', label: 'P' } });
    await tick();
    const s = e.snapshot();
    assert.equal(audio.src, '/f/1'); assert.equal(s.playing, true); assert.equal(s.track.id, 1); assert.equal(s.source.key, 'playlist:1'); assert.equal(s.hasNext, true);
});
await test('empty queue is ignored', async () => { const { e } = make(); e.load([]); assert.equal(e.snapshot().track, null); });
await test('autoplay false loads paused', async () => {
    const { e, audio } = make(); e.load([t(1), t(2)], { index: 1, autoplay: false }); await tick();
    assert.equal(audio.paused, true); assert.equal(e.snapshot().track.id, 2);
});
await test('next/ended advance, last stops with end event', async () => {
    const { e, audio } = make(); let ended = 0; e.on('end', () => ended++);
    e.load([t(1), t(2)]); await tick();
    audio.end(); await tick(); assert.equal(e.snapshot().track.id, 2);
    audio.end(); await tick(); assert.equal(ended, 1); assert.equal(e.snapshot().playing, false); assert.equal(e.snapshot().hasNext, false);
});
await test('repeat wraps to first', async () => {
    const { e, audio } = make(); e.load([t(1), t(2)]); await tick(); e.setRepeat(true);
    e.playIndex(1); await tick(); audio.end(); await tick(); assert.equal(e.snapshot().track.id, 1);
});
await test('shuffle never repeats the same index', async () => {
    const seq = [0, 0, 1, 1, 2]; let i = 0;
    const { e } = make({ random: () => seq[i++ % seq.length] / 3 });
    e.load([t(1), t(2), t(3)]); await tick(); e.setShuffle(true);
    for (let k = 0; k < 10; k++) { const before = e.snapshot().index; e.next(); await tick(); assert.notEqual(e.snapshot().index, before); }
});
await test('previous: restart after 3s, else history, else index-1', async () => {
    const { e, audio } = make(); e.load([t(1), t(2), t(3)]); await tick();
    e.next(); await tick(); e.next(); await tick(); assert.equal(e.snapshot().track.id, 3);
    audio.currentTime = 10; e.previous(); assert.equal(audio.currentTime, 0); assert.equal(e.snapshot().track.id, 3);
    e.previous(); await tick(); assert.equal(e.snapshot().track.id, 2);
    e.previous(); await tick(); assert.equal(e.snapshot().track.id, 1);
    e.previous(); await tick(); assert.equal(e.snapshot().track.id, 1);
});
await test('playIndex on current toggles; other index switches', async () => {
    const { e, audio } = make(); e.load([t(1), t(2)]); await tick();
    e.playIndex(0); assert.equal(audio.paused, true); e.playIndex(0); await tick(); assert.equal(audio.paused, false);
    e.playIndex(1); await tick(); assert.equal(e.snapshot().track.id, 2);
});
await test('blocked autoplay leaves it paused without throwing', async () => {
    const { e, audio } = make(); audio.failPlay = true; e.load([t(1)]); await tick();
    assert.equal(e.snapshot().playing, false); assert.equal(e.snapshot().loading, false);
});
await test('file error skips to next, caps at MAX_SKIPS', async () => {
    const { e, audio } = make(); audio.noPlaying = true; const errs = []; e.on('error', (d) => errs.push(d));
    e.load(Array.from({ length: 10 }, (_, i) => t(i + 1))); await tick();
    for (let k = 0; k < MAX_SKIPS + 1; k++) { audio.fail(); await tick(); }
    assert.equal(errs.length, MAX_SKIPS + 1);
    assert.equal(e.snapshot().track.id, MAX_SKIPS + 1); // بعد از سقف، دیگر رد نمی‌کند
});
await test('error without src is ignored', async () => { const { e, audio } = make(); let n = 0; e.on('error', () => n++); audio.fail(); assert.equal(n, 0); });
await test('stop clears everything', async () => {
    const { e, audio } = make({}); e.load([t(1)]); await tick(); e.stop();
    assert.equal(e.snapshot().track, null); assert.equal(audio.src, null); assert.equal(e.snapshot().source, null);
});
await test('radio: start, next fetches new, previous uses history, ended continues', async () => {
    const { e, audio } = make(); let n = 0; const next = async () => t(++n);
    assert.equal(await e.startRadio(next, { label: 'R' }), true);
    assert.equal(e.snapshot().source.type, 'radio'); assert.equal(e.snapshot().hasNext, true);
    await tick(); // پیش‌نمایش (۲) برسد
    await e.next(); assert.equal(e.snapshot().track.id, 2);
    e.previous(); await tick(); assert.equal(e.snapshot().track.id, 1);
    // بعد از «قبلی»، پیش‌نمایشِ تازه‌ای گرفته می‌شود (۴؛ ۳ دور ریخته شد)، و پایان آهنگ همان را پخش می‌کند.
    audio.end(); await tick(); assert.equal(e.snapshot().track.id, 4);
});
await test('radio fetch failure emits error and keeps current', async () => {
    const { e } = make(); let calls = 0; const next = async () => { if (++calls > 1) throw new Error('x'); return t(1); }; // درخواست اول (شروع) موفق؛ پیش‌نمایش و next ناموفق
    await e.startRadio(next); await tick(); let errs = 0; e.on('error', () => errs++); await e.next();
    assert.equal(errs, 1); assert.equal(e.snapshot().track.id, 1);
});
await test('radio with empty first track returns false', async () => { const { e } = make(); assert.equal(await e.startRadio(async () => null), false); });
await test('change events fire for track/play/pause/modes', async () => {
    const { e, audio } = make(); let c = 0; e.on('change', () => c++); e.load([t(1)]); await tick(); const a = c; e.pause(); e.setShuffle(true);
    assert.ok(c > a);
});
await test('time events forward audio time', async () => {
    const { e, audio } = make(); const seen = []; e.on('time', (d) => seen.push(d)); e.load([t(1)]); await tick();
    audio.currentTime = 7; audio.dispatchEvent(new Event('timeupdate')); assert.equal(seen.at(-1).currentTime, 7);
});
await test('off() unsubscribes', async () => { const { e } = make(); let c = 0; const off = e.on('change', () => c++); off(); e.load([t(1)]); await tick(); assert.equal(c, 0); });
await test('persist + restore: paused at saved time, radio becomes list', async () => {
    const storage = mem(); const a = make({ storage }); a.e.load([t(1), t(2)], { source: { key: 'playlist:9', label: 'P' } }); await tick();
    a.e.next(); await tick(); a.audio.currentTime = 42; a.audio.dispatchEvent(new Event('timeupdate')); a.audio.pause();
    const saved = JSON.parse(storage.getItem(STORAGE_KEY)); assert.equal(saved.index, 1); assert.equal(saved.time, 42);
    const b = make({ storage }); assert.equal(b.e.restore(), true); await tick();
    const s = b.e.snapshot(); assert.equal(s.track.id, 2); assert.equal(s.playing, false); assert.equal(s.source.key, 'playlist:9');
    b.audio.duration = 200; b.audio.dispatchEvent(new Event('loadedmetadata')); assert.equal(b.audio.currentTime, 42);
});
await test('radio with a custom function persists only current track as list (no url to restore from)', async () => {
    const storage = mem(); const a = make({ storage }); let n = 0; await a.e.startRadio(async () => t(++n), { label: 'R' });
    const saved = JSON.parse(storage.getItem(STORAGE_KEY)); assert.equal(saved.queue.length, 1); assert.equal(saved.source.type, 'list'); assert.equal(saved.source.key, 'radio');
});
await test('restore ignores corrupt/empty storage and live engine', async () => {
    const s1 = mem(); s1.setItem(STORAGE_KEY, '{bad'); assert.equal(make({ storage: s1 }).e.restore(), false);
    const s2 = mem(); assert.equal(make({ storage: s2 }).e.restore(), false);
    const s3 = mem(); s3.setItem(STORAGE_KEY, JSON.stringify({ queue: [t(1)], index: 5 })); assert.equal(make({ storage: s3 }).e.restore(), false);
    const s4 = mem(); const a = make({ storage: s4 }); a.e.load([t(1)]); await tick(); assert.equal(a.e.restore(), false);
});
await test('stop removes persisted state; broken storage does not throw', async () => {
    const storage = mem(); const a = make({ storage }); a.e.load([t(1)]); await tick(); a.e.stop(); assert.equal(storage.getItem(STORAGE_KEY), null);
    const bad = { getItem() { throw new Error('x'); }, setItem() { throw new Error('x'); }, removeItem() { throw new Error('x'); } };
    const b = make({ storage: bad }); b.e.load([t(1)]); await tick(); assert.equal(b.e.restore(), false);
});
await test('mediaSession handlers registered and drive engine', async () => {
    const handlers = {}; const ms = { setActionHandler: (k, f) => { handlers[k] = f; }, metadata: null };
    const audio = new FakeAudio(); const e = createEngine({ audio, mediaSession: ms });
    assert.deepEqual(Object.keys(handlers).sort(), ['nexttrack', 'pause', 'play', 'previoustrack', 'seekto']);
    e.load([t(1), t(2)]); await tick(); handlers.nexttrack(); await tick(); assert.equal(e.snapshot().track.id, 2);
    handlers.seekto({ seekTime: 33 }); assert.equal(audio.currentTime, 33);
});
await test('seek ignored without track; negative clamps', async () => {
    const { e, audio } = make(); e.seek(10); assert.equal(audio.currentTime, 0); e.load([t(1)]); await tick(); e.seek(-5); assert.equal(audio.currentTime, 0);
});
const radioFetcher = () => { let n = 0; const calls = []; const f = async (url) => { calls.push(url); if (f.fail) return { ok: false, json: async () => ({ message: 'خالی' }) }; return { ok: true, json: async () => t(++n + 10) }; }; f.calls = calls; return f; };
await test('radio by url: fetches with exclude, history/prev, canGoBack', async () => {
    const fetcher = radioFetcher(); const { e } = make({ fetcher });
    assert.equal(await e.startRadio('/radio/next', { label: 'R', url: '/radio' }), true);
    assert.equal(fetcher.calls[0], '/radio/next?exclude=0'); assert.equal(e.snapshot().canGoBack, false);
    await tick(); // پیش‌نمایش آهنگ بعدی (۱۲) از قبل گرفته می‌شود
    assert.equal(fetcher.calls[1], '/radio/next?exclude=11'); assert.equal(e.snapshot().upcoming.id, 12);
    await e.next(); assert.equal(e.snapshot().track.id, 12); assert.equal(e.snapshot().canGoBack, true);
    e.previous(); await tick(); assert.equal(e.snapshot().track.id, 11);
});
await test('radio: next plays exactly the previewed track, then previews a new one (excluding the new current)', async () => {
    const fetcher = radioFetcher(); const { e } = make({ fetcher });
    await e.startRadio('/radio/next'); await tick();
    const previewed = e.snapshot().upcoming; const callsBefore = fetcher.calls.length;
    await e.next();
    assert.equal(e.snapshot().track.id, previewed.id);
    await tick();
    assert.equal(fetcher.calls.length, callsBefore + 1); // فقط پیش‌نمایش بعدی؛ خود next درخواستی نزد
    assert.equal(fetcher.calls.at(-1), `/radio/next?exclude=${previewed.id}`); assert.equal(e.snapshot().upcoming.id, 13);
});
await test('radio: recent keeps the last 5 played tracks, newest first; it is empty outside radio', async () => {
    const fetcher = radioFetcher(); const { e } = make({ fetcher });
    assert.deepEqual(e.snapshot().recent, []);
    await e.startRadio('/radio/next'); await tick(); assert.deepEqual(e.snapshot().recent, []);
    for (let i = 0; i < 7; i += 1) { await e.next(); await tick(); }
    const ids = e.snapshot().recent.map((x) => x.id);
    assert.equal(ids.length, 5); assert.deepEqual(ids, [17, 16, 15, 14, 13]); assert.equal(e.snapshot().track.id, 18);
    e.load([t(1), t(2)]); await tick();
    assert.deepEqual(e.snapshot().recent, []); assert.equal(e.snapshot().upcoming, null);
});
await test('radio: a stale preview that arrives after the track changed is discarded', async () => {
    let release; const gate = new Promise((r) => { release = r; }); let n = 0;
    const fetcher = async () => { const mine = ++n; if (mine === 2) await gate; return { ok: true, json: async () => t(mine + 10) }; };
    const { e } = make({ fetcher });
    await e.startRadio('/radio/next'); // ۱۱؛ پیش‌نمایش (درخواست ۲) معطل است
    await e.next(); // پیش‌نمایش نرسیده، پس next خودش درخواست ۳ را می‌زند
    assert.equal(e.snapshot().track.id, 13); release(); await tick(); await tick();
    assert.notEqual(e.snapshot().upcoming?.id, 12);
});
const flakyFetcher = (failAt) => { let n = 0; const calls = []; const f = async (url) => { const mine = ++n; calls.push(url); if (failAt.includes(mine)) return { ok: false, json: async () => ({ message: 'خالی' }) }; return { ok: true, json: async () => t(mine + 10) }; }; f.calls = calls; return f; };
await test('radio: a failing preview is harmless and next still works afterwards', async () => {
    const { e } = make({ fetcher: flakyFetcher([2]) });
    await e.startRadio('/radio/next'); await tick();
    assert.equal(e.snapshot().upcoming, null);
    await e.next(); assert.equal(e.snapshot().track.id, 13);
});
await test('radio by url: server error carries userMessage on start, emits error on next', async () => {
    const { e } = make({ fetcher: flakyFetcher([3, 4]) }); await e.startRadio('/radio/next'); await tick();
    await e.next(); await tick(); // پیش‌نمایش (۱۲) مصرف شد؛ پیش‌نمایش بعدی و درخواست next هر دو ناموفق‌اند
    assert.equal(e.snapshot().track.id, 12);
    let errs = 0; e.on('error', () => errs++); await e.next(); assert.equal(errs, 1); assert.equal(e.snapshot().track.id, 12);
    const f2 = radioFetcher(); f2.fail = true; const b = make({ fetcher: f2 });
    await assert.rejects(() => b.e.startRadio('/radio/next'), (err) => err.userMessage === 'خالی');
});
await test('radio by url persists as radio and restores with working next', async () => {
    const storage = mem(); const fetcher = radioFetcher(); const a = make({ storage, fetcher }); await a.e.startRadio('/radio/next', { label: 'R', url: '/radio' }); a.audio.currentTime = 9; a.audio.pause();
    const saved = JSON.parse(storage.getItem(STORAGE_KEY)); assert.equal(saved.source.type, 'radio'); assert.equal(saved.source.nextUrl, '/radio/next');
    const f2 = radioFetcher(); const b = make({ storage, fetcher: f2 }); assert.equal(b.e.restore(), true); await tick();
    const s = b.e.snapshot(); assert.equal(s.source.type, 'radio'); assert.equal(s.track.id, 11); assert.equal(s.playing, false); assert.equal(s.hasNext, true);
    await b.e.next(); assert.equal(f2.calls[0], '/radio/next?exclude=11'); assert.equal(b.e.snapshot().track.id, 11 /* fetcher دوم از اول می‌شمارد */);
});

await test('volume defaults to full and is clamped', async () => {
    const { e, audio } = make();
    assert.equal(e.snapshot().volume, 1); assert.equal(e.snapshot().muted, false);
    e.setVolume(0.4); assert.equal(audio.volume, 0.4); assert.equal(e.snapshot().volume, 0.4);
    e.setVolume(5); assert.equal(audio.volume, 1);
    e.setVolume(-2); assert.equal(audio.volume, 0);
    e.setVolume('abc'); assert.equal(audio.volume, 0);
});
await test('volume change emits change and raising it unmutes', async () => {
    const { e, audio } = make(); let n = 0; let last; e.on('change', (s) => { n++; last = s; });
    e.setMuted(true); assert.equal(audio.muted, true); assert.equal(last.muted, true);
    e.setVolume(0.6); assert.equal(audio.muted, false); assert.equal(last.muted, false); assert.equal(last.volume, 0.6); assert.ok(n >= 2);
});
await test('toggleMute keeps volume, and from zero restores half', async () => {
    const { e, audio } = make();
    e.setVolume(0.7); e.toggleMute(); assert.equal(audio.muted, true); assert.equal(e.snapshot().volume, 0.7);
    e.toggleMute(); assert.equal(audio.muted, false); assert.equal(audio.volume, 0.7);
    e.setVolume(0); e.toggleMute(); assert.equal(audio.muted, false); assert.equal(audio.volume, 0.5);
});
await test('volume is saved and restored from prefs, separate from queue storage', async () => {
    const prefs = mem(); const storage = mem();
    const a = make({ prefs, storage }); a.e.setVolume(0.3); a.e.setMuted(true);
    assert.deepEqual(JSON.parse(prefs.m.get(VOLUME_KEY)), { volume: 0.3, muted: true });
    assert.equal(storage.m.has(VOLUME_KEY), false);
    const b = make({ prefs, storage }); assert.equal(b.audio.volume, 0.3); assert.equal(b.audio.muted, true); assert.equal(b.e.snapshot().volume, 0.3);
});
await test('corrupt or out-of-range saved volume falls back safely', async () => {
    const p1 = mem(); p1.setItem(VOLUME_KEY, '{oops'); const a = make({ prefs: p1 }); assert.equal(a.audio.volume, 1); assert.equal(a.audio.muted, false);
    const p2 = mem(); p2.setItem(VOLUME_KEY, JSON.stringify({ volume: 9, muted: 'yes' })); const b = make({ prefs: p2 }); assert.equal(b.audio.volume, 1); assert.equal(b.audio.muted, false);
});
await test('volume survives stop and new tracks (it is the user preference)', async () => {
    const { e, audio } = make(); e.setVolume(0.2); e.load([t(1), t(2)]); await tick(); e.next(); await tick(); e.stop();
    assert.equal(audio.volume, 0.2); assert.equal(e.snapshot().volume, 0.2);
});

const playSeconds = (audio, seconds) => {
    for (let i = 1; i <= seconds; i++) {
        audio.currentTime += 1;
        audio.dispatchEvent(new Event('timeupdate'));
    }
};

await test('listen: five real seconds report once; a seek does not count', async () => {
    const calls = [];
    const audio = new FakeAudio();
    const e = createEngine({ audio, reporter: (url, source) => { calls.push([url, source]); } });
    e.load([{ ...t(1), listen: '/songs/one/listens', url: '/songs/one' }]);
    await tick();
    audio.currentTime = 40;
    audio.dispatchEvent(new Event('timeupdate'));
    assert.equal(calls.length, 0);
    playSeconds(audio, LISTEN_AFTER - 1);
    assert.equal(calls.length, 0);
    playSeconds(audio, 1);
    assert.deepEqual(calls, [['/songs/one/listens', 'play']]);
    playSeconds(audio, 3);
    assert.equal(calls.length, 1);
});

await test('listen: radio is tagged, pause does not count, and url can build the endpoint', async () => {
    const calls = [];
    const audio = new FakeAudio();
    const e = createEngine({ audio, reporter: (url, source) => { calls.push([url, source]); } });
    await e.startRadio(async () => ({ ...t(2), url: 'https://example.test/songs/two' }));
    await tick();
    audio.pause();
    playSeconds(audio, LISTEN_AFTER);
    assert.equal(calls.length, 0);
    audio.play();
    playSeconds(audio, LISTEN_AFTER);
    assert.deepEqual(calls, [['/songs/two/listens', 'radio']]);
});

console.log('passed', pass);
