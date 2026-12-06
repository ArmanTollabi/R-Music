// رابط صفحه‌ی رادیو روی موتور پخش سراسری (player/engine.js): پخش تصادفی آهنگ‌های سایت.
// - «بعدی» همیشه یک آهنگ تصادفی جدید از سرور می‌گیرد (موتور آن را با ?exclude= صدا می‌زند).
// - «قبلی» به آهنگی برمی‌گردد که واقعاً قبل از این پخش می‌شد (تاریخچه‌ی موتور).
// - با پایان آهنگ، خودکار آهنگ تصادفی بعدی؛ و چون موتور سراسری است، با عوض شدن صفحه ادامه پیدا می‌کند.
// - خودش صدا پخش نمی‌کند؛ اگر موتور چیز دیگری (مثلاً پلی‌لیست) پخش کند، این رابط بیکار می‌شود.

export function formatTime(seconds) {
    if (!Number.isFinite(seconds) || seconds < 0) return '--:--';
    const total = Math.floor(seconds);
    const m = Math.floor(total / 60);
    const s = String(total % 60).padStart(2, '0');
    return `${m}:${s}`;
}

export function createHistory() {
    const stack = [];
    let current = null;

    return {
        get current() {
            return current;
        },
        get canGoBack() {
            return stack.length > 0;
        },
        /** آهنگ تازه: جاری قبلی به تاریخچه می‌رود. */
        push(song) {
            if (current) stack.push(current);
            current = song;
        },
        /** برگشت به آهنگ قبلی؛ اگر نبود null. */
        back() {
            if (stack.length === 0) return null;
            current = stack.pop();
            return current;
        },
    };
}

import { getEngine } from './player/engine.js';
import { onPage } from './page.js';
import { createVisualizer } from './radio-visualizer.js';

const RADIO_KEY = 'radio';

export function initRadio(root, { engine = getEngine(), visualizerFactory = createVisualizer } = {}) {
    if (!engine) return null;

    const toggle = root.querySelector('[data-radio-toggle]');
    const prev = root.querySelector('[data-radio-prev]');
    const next = root.querySelector('[data-radio-next]');
    const seek = root.querySelector('[data-radio-seek]');
    const currentEl = root.querySelector('[data-radio-current]');
    const durationEl = root.querySelector('[data-radio-duration]');
    const titleEl = root.querySelector('[data-radio-title]');
    const artistsEl = root.querySelector('[data-radio-artists]');
    const statusEl = root.querySelector('[data-radio-status]');
    const image = root.querySelector('[data-radio-image]');
    const cover = root.querySelector('[data-radio-cover]');
    const iconPlay = root.querySelector('[data-icon-play]');
    const iconPause = root.querySelector('[data-icon-pause]');
    const eq = root.querySelector('[data-radio-eq]');
    const upnext = root.querySelector('[data-radio-upnext]');
    const upnextTitle = root.querySelector('[data-radio-upnext-title]');
    const upnextArtists = root.querySelector('[data-radio-upnext-artists]');
    const upnextImage = root.querySelector('[data-radio-upnext-image]');
    const recentList = root.querySelector('[data-radio-recent]');
    const recentEmpty = root.querySelector('[data-radio-recent-empty]');
    const visualizer = eq && engine.audio ? visualizerFactory({ audio: engine.audio, eq }) : null;

    const fmt = new Intl.NumberFormat('fa-IR', { useGrouping: false });
    const fa = (text) => text.replace(/\d/g, (d) => fmt.format(Number(d)));
    const baseTitle = document.title.split('|').pop().trim();

    let busy = false;
    let dragging = false;
    let shownId = null;
    let notice = ''; // پیام خطا؛ تا آهنگ تازه یا تلاش دوباره می‌ماند و رندر بعدی پاکش نمی‌کند

    const source = {
        key: RADIO_KEY,
        label: root.dataset.sourceLabel,
        url: root.dataset.sourceUrl,
    };

    const setStatus = (text) => {
        statusEl.textContent = text ?? '';
    };

    const isMine = (state) => state.source?.key === RADIO_KEY && Boolean(state.track);

    const paintSeek = () => {
        const max = Number(seek.max) || 0;
        const pct = max > 0 ? (Number(seek.value) / max) * 100 : 0;
        seek.style.setProperty('--seek', `${pct}%`);
    };

    function resetTime() {
        seek.value = '0';
        seek.disabled = true;
        currentEl.textContent = fa(formatTime(0));
        durationEl.textContent = '--:--';
        paintSeek();
    }

    function clearCover() {
        image.removeAttribute('src');
        image.hidden = true;
        cover.classList.remove('has-image');
        root.style.removeProperty('--onair-cover');
        root.classList.remove('has-cover');
    }

    function renderTrack(song) {
        titleEl.textContent = song.title;
        titleEl.href = song.url;
        titleEl.hidden = false;
        // نام خواننده فقط اگر وجود دارد.
        artistsEl.textContent = song.artists.length ? song.artists.join('، ') : '';
        artistsEl.hidden = song.artists.length === 0;

        if (song.cover) {
            image.src = song.cover;
            image.hidden = false;
            cover.classList.add('has-image');
            // کاور برای پس‌زمینه‌ی تار و برچسب صفحه‌ی گرامافون (فقط CSS از آن استفاده می‌کند).
            root.style.setProperty('--onair-cover', `url(${JSON.stringify(song.cover)})`);
            root.classList.add('has-cover');
        } else {
            clearCover();
        }

        document.title = `${song.title} | ${baseTitle}`;
    }

    function renderIdle() {
        shownId = null;
        titleEl.hidden = true;
        titleEl.textContent = '';
        artistsEl.textContent = '';
        artistsEl.hidden = true;
        clearCover();
        resetTime();
        setStatus(root.dataset.msgIdle);
    }

    /** «بعدی در صف»: آهنگی که با دکمه‌ی بعدی دقیقاً همان پخش می‌شود. */
    function renderUpcoming(state, mine) {
        if (!upnext) return;
        const song = mine ? state.upcoming : null;
        upnext.disabled = !song || busy;
        upnext.classList.toggle('is-loading', mine && !song);
        upnextTitle.textContent = song ? song.title : (mine ? root.dataset.msgUpnextLoading : root.dataset.msgUpnextHint);
        upnextArtists.textContent = song ? (song.artists ?? []).join('، ') : '';
        if (song?.cover) {
            upnextImage.src = song.cover;
            upnextImage.hidden = false;
        } else {
            upnextImage.removeAttribute('src');
            upnextImage.hidden = true;
        }
    }

    /** «تازه پخش‌شده‌ها»: حداکثر ۵ آهنگ آخر (جدیدترین اول)، هرکدام لینک به صفحه‌ی آهنگ. با textContent ساخته می‌شود. */
    function renderRecent(state, mine) {
        if (!recentList) return;
        const songs = mine ? state.recent ?? [] : [];
        const key = songs.map((song) => song.id).join(',');
        if (recentList.dataset.key === key) return;
        recentList.dataset.key = key;
        recentList.replaceChildren(...songs.map((song) => {
            const item = document.createElement('li');
            const link = document.createElement('a');
            link.className = 'onair__recent-item';
            link.href = song.url;
            const art = document.createElement('span');
            art.className = 'onair__mini onair__mini--small';
            if (song.cover) {
                const img = document.createElement('img');
                img.alt = '';
                img.width = 64;
                img.height = 64;
                img.loading = 'lazy';
                img.src = song.cover;
                art.append(img);
            }
            const text = document.createElement('span');
            text.className = 'onair__next-text';
            const title = document.createElement('strong');
            title.textContent = song.title;
            const artists = document.createElement('small');
            artists.textContent = (song.artists ?? []).join('، ');
            text.append(title, artists);
            link.append(art, text);
            item.append(link);
            return item;
        }));
        recentEmpty.hidden = songs.length > 0;
    }

    function render(state) {
        const mine = isMine(state);
        const playing = mine && state.playing;

        // روی عنصر SVG ویژگی hidden کار نمی‌کند؛ باید خود attribute تنظیم شود.
        iconPlay.toggleAttribute('hidden', playing);
        iconPause.toggleAttribute('hidden', !playing);
        toggle.setAttribute('aria-label', playing ? root.dataset.labelPause : root.dataset.labelPlay);
        root.classList.toggle('is-playing', playing);
        root.classList.toggle('has-track', mine);
        if (playing) visualizer?.start();
        else visualizer?.stop();

        if (mine) {
            if (shownId !== state.track.id) {
                shownId = state.track.id;
                notice = '';
                renderTrack(state.track);
                resetTime();
            }
            if (state.loading) setStatus(root.dataset.msgLoading);
            else setStatus(notice || (playing ? '' : root.dataset.msgIdle));
        } else if (shownId !== null) {
            renderIdle();
        } else if (notice) {
            setStatus(notice);
        }

        renderUpcoming(state, mine);
        renderRecent(state, mine);
        prev.disabled = !mine || !state.canGoBack || busy;
        next.disabled = busy;
    }

    function renderTime({ currentTime, duration }) {
        if (!isMine(engine.snapshot())) return;
        if (Number.isFinite(duration) && duration > 0) {
            seek.disabled = false;
            seek.max = String(Math.floor(duration));
            durationEl.textContent = fa(formatTime(duration));
        }
        currentEl.textContent = dragging ? currentEl.textContent : fa(formatTime(currentTime));
        if (!dragging) seek.value = String(Math.floor(currentTime));
        paintSeek();
    }

    const mine = () => isMine(engine.snapshot());

    /** رادیو را از اول شروع می‌کند، یا (اگر در حال پخش رادیو هستیم) آهنگ تصادفی بعدی را می‌گیرد. */
    async function advance() {
        if (busy) return;
        busy = true;
        notice = '';
        render(engine.snapshot());
        setStatus(root.dataset.msgLoading);

        try {
            if (mine()) {
                await engine.next();
            } else {
                await engine.startRadio(root.dataset.url, source);
            }
        } catch (error) {
            notice = error.userMessage || root.dataset.msgFetchError;
        } finally {
            busy = false;
            render(engine.snapshot());
        }
    }

    toggle.addEventListener('click', () => {
        if (!mine()) {
            advance();
            return;
        }
        engine.toggle();
    });

    next.addEventListener('click', advance);
    upnext?.addEventListener('click', advance);
    prev.addEventListener('click', () => {
        if (mine()) engine.previous();
    });

    seek.addEventListener('input', () => {
        dragging = true;
        currentEl.textContent = fa(formatTime(Number(seek.value)));
        paintSeek();
    });
    seek.addEventListener('change', () => {
        if (mine()) engine.seek(Number(seek.value));
        dragging = false;
    });

    // دکمه‌های ۱۰ ثانیه جلو/عقب (کلیدهای ← و → هم روی خود نوار کار می‌کنند).
    const skip = (delta) => {
        const state = engine.snapshot();
        if (!isMine(state) || !Number.isFinite(state.duration) || state.duration <= 0) return;
        engine.seek(Math.min(Math.max(0, state.currentTime + delta), state.duration));
    };
    const backButton = root.querySelector('[data-radio-back]');
    const forwardButton = root.querySelector('[data-radio-forward]');
    const onBack = () => skip(-10);
    const onForward = () => skip(10);
    backButton?.addEventListener('click', onBack);
    forwardButton?.addEventListener('click', onForward);

    const offs = [
        engine.on('change', render),
        engine.on('time', renderTime),
        engine.on('error', ({ reason }) => {
            if (!mine()) return;
            notice = reason === 'radio' ? root.dataset.msgFetchError : root.dataset.msgError;
            setStatus(notice);
        }),
    ];

    resetTime();
    render(engine.snapshot());

    return {
        advance,
        /** رها کردن شنونده‌ها هنگام عوض شدن صفحه. */
        destroy() {
            offs.forEach((off) => off());
            visualizer?.destroy();
            upnext?.removeEventListener('click', advance);
            backButton?.removeEventListener('click', onBack);
            forwardButton?.removeEventListener('click', onForward);
        },
    };
}

if (typeof document !== 'undefined') {
    onPage('[data-radio]', (el) => initRadio(el));
}
