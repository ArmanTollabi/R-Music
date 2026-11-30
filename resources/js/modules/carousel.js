// کاروسل: با موس کشیده می‌شود (لمس، اسکرول طبیعی مرورگر)، دکمه‌های قبلی/بعدی، RTL-aware.

import { onPage } from './page.js';

const DRAG_THRESHOLD = 5;

function init(root, { signal } = {}) {
    const track = root.querySelector('[data-carousel-track]');
    const prev = root.querySelector('[data-carousel-prev]');
    const next = root.querySelector('[data-carousel-next]');
    if (!track) return;

    // در RTL ابتدای لیست سمت راست است و scrollLeft منفی می‌شود؛ جهت را از CSS می‌خوانیم.
    const dir = () => (getComputedStyle(track).direction === 'rtl' ? -1 : 1);

    const step = () => Math.max(track.clientWidth * 0.8, 200);

    function update() {
        const max = track.scrollWidth - track.clientWidth;
        const pos = Math.abs(track.scrollLeft);
        const overflow = max > 2;
        root.classList.toggle('has-overflow', overflow);
        if (prev) prev.disabled = !overflow || pos <= 2;
        if (next) next.disabled = !overflow || pos >= max - 2;
    }

    // prev = به‌سمت ابتدا، next = به‌سمت انتها
    prev?.addEventListener('click', () => track.scrollBy({ left: -dir() * step(), behavior: 'smooth' }));
    next?.addEventListener('click', () => track.scrollBy({ left: dir() * step(), behavior: 'smooth' }));

    track.addEventListener('scroll', update, { passive: true });
    window.addEventListener('resize', update, { signal });
    update();

    // کشیدن با موس
    let startX = 0;
    let startScroll = 0;
    let dragging = false;
    let moved = false;

    track.addEventListener('pointerdown', (event) => {
        if (event.pointerType !== 'mouse' || event.button !== 0) return;
        dragging = true;
        moved = false;
        startX = event.clientX;
        startScroll = track.scrollLeft;
    });

    window.addEventListener('pointermove', (event) => {
        if (!dragging) return;
        const delta = event.clientX - startX;
        if (!moved && Math.abs(delta) > DRAG_THRESHOLD) {
            moved = true;
            track.classList.add('is-dragging');
        }
        if (moved) track.scrollLeft = startScroll - delta;
    }, { signal });

    const stop = () => {
        if (!dragging) return;
        dragging = false;
        track.classList.remove('is-dragging');
    };
    window.addEventListener('pointerup', stop, { signal });
    window.addEventListener('pointercancel', stop, { signal });

    // بعد از کشیدن، کلیک روی کارت (لینک) نباید باز شود.
    track.addEventListener('click', (event) => {
        if (moved) {
            event.preventDefault();
            event.stopPropagation();
            moved = false;
        }
    }, true);

    // کلیدهای جهت‌نما وقتی روی لیست فوکوس است
    track.addEventListener('keydown', (event) => {
        if (event.target !== track) return;
        if (event.key === 'ArrowLeft') track.scrollBy({ left: -step(), behavior: 'smooth' });
        if (event.key === 'ArrowRight') track.scrollBy({ left: step(), behavior: 'smooth' });
    });
}

onPage('[data-carousel]', (root, options) => init(root, options));
