// اجرا: node tests/js/skeleton-map.test.mjs  (بخش دوم jsdom لازم دارد)
import assert from 'node:assert/strict';
import { JSDOM } from 'jsdom';
import { skeletonTemplateId, DEFAULT_SKELETON } from '../../resources/js/modules/skeleton-map.js';

let pass = 0;
const test = async (name, fn) => { try { await fn(); pass++; console.log('PASS', name); } catch (e) { console.log('FAIL', name, e.message); process.exitCode = 1; } };

await test('every page type maps to its own skeleton', () => {
    const cases = {
        '/': 'skeleton-home',
        '/songs': 'skeleton-songs',
        '/songs/some-slug': 'skeleton-song',
        '/songs/%D8%A2%D9%87%D9%86%DA%AF-%DB%B1': 'skeleton-song',
        '/albums': 'skeleton-listing',
        '/albums/x': 'skeleton-album',
        '/artists': 'skeleton-artists',
        '/artists/x': 'skeleton-artist',
        '/artists/x/songs': 'skeleton-listing',
        '/categories': 'skeleton-categories',
        '/categories/pop': 'skeleton-category',
        '/playlists': 'skeleton-playlists',
        '/playlists/x': 'skeleton-playlist',
        '/radio': 'skeleton-radio',
        '/search': 'skeleton-listing',
    };
    for (const [path, id] of Object.entries(cases)) assert.equal(skeletonTemplateId(path), id, path);
});

await test('unknown paths and trailing slashes fall back safely', () => {
    assert.equal(skeletonTemplateId('/something-else'), DEFAULT_SKELETON);
    assert.equal(skeletonTemplateId('/songs/'), 'skeleton-songs');
    assert.equal(skeletonTemplateId('/radio/'), 'skeleton-radio');
});

// --- pjax واقعی: اسکلتِ درست داخل <main> گذاشته می‌شود ---
const dom = new JSDOM('<!doctype html><title>x</title><body></body>', { url: 'http://localhost/radio' });
Object.assign(globalThis, { window: dom.window, document: dom.window.document, Event: dom.window.Event, CustomEvent: dom.window.CustomEvent, HTMLElement: dom.window.HTMLElement });
const { initPjax } = await import('../../resources/js/modules/pjax.js');

const templates = ['grid', 'song', 'radio', 'categories', 'home'].map((n) => `<template id="skeleton-${n}"><div data-skeleton="${n}"></div></template>`).join('');
const live = `<meta name="site-pjax" content="1"><link rel="stylesheet" href="/a.css"><nav class="site-header"><div class="site-nav"></div></nav><main id="main">old</main>${templates}`;

async function skeletonFor(path) {
    document.body.innerHTML = live;
    const win = {
        history: dom.window.history, DOMParser: dom.window.DOMParser, AbortController: dom.window.AbortController, DOMException: dom.window.DOMException,
        CustomEvent: dom.window.CustomEvent, scrollY: 0, scrollTo() {}, setTimeout: (...a) => setTimeout(...a), clearTimeout: (...a) => clearTimeout(...a),
        location: { href: 'http://localhost/radio', origin: 'http://localhost', assign() {} }, addEventListener() {}, removeEventListener() {}, console: { warn() {} },
    };
    const api = initPjax({ win, doc: document, fetcher: () => new Promise(() => {}), skeletonDelay: 0 });
    api.navigate(new URL(`http://localhost${path}`));
    await new Promise((r) => setTimeout(r, 10));
    const shown = document.getElementById('main').querySelector('[data-skeleton]')?.dataset.skeleton ?? null;
    const busy = document.getElementById('main').getAttribute('aria-busy');
    api.destroy();
    return { shown, busy };
}

await test('slow navigation shows the skeleton of the target page type inside <main>', async () => {
    assert.deepEqual(await skeletonFor('/songs/abc'), { shown: 'song', busy: 'true' });
    assert.equal((await skeletonFor('/radio')).shown, 'radio');
    assert.equal((await skeletonFor('/categories')).shown, 'categories');
    assert.equal((await skeletonFor('/')).shown, 'home');
});

await test('a type whose template is missing in the page falls back to the default grid', async () => {
    assert.equal((await skeletonFor('/albums/x')).shown, 'grid');
});

console.log(`${pass} passed`);
