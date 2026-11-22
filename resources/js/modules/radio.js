// رادیو: پخش تصادفی آهنگ‌های سایت.
// - «بعدی» همیشه یک آهنگ تصادفی جدید از سرور می‌گیرد.
// - «قبلی» به آهنگی برمی‌گردد که واقعاً قبل از این پخش می‌شد (پشته‌ی تاریخچه).
// - با پایان آهنگ، خودکار آهنگ تصادفی بعدی.

const MAX_SKIPS = 3;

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

export function initRadio(root, { fetcher = (...a) => fetch(...a) } = {}) {
    const audio = root.querySelector('[data-radio-audio]');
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

    const history = createHistory();
    const fmt = new Intl.NumberFormat('fa-IR', { useGrouping: false });
    const fa = (text) => text.replace(/\d/g, (d) => fmt.format(Number(d)));

    let busy = false;
    let skips = 0;
    let dragging = false;

    const setStatus = (text) => {
        statusEl.textContent = text;
    };

    function syncButtons() {
        const playing = !audio.paused && !audio.ended;
        // روی عنصر SVG ویژگی hidden کار نمی‌کند؛ باید خود attribute تنظیم شود.
        iconPlay.toggleAttribute('hidden', playing);
        iconPause.toggleAttribute('hidden', !playing);
        toggle.setAttribute('aria-label', playing ? root.dataset.labelPause : root.dataset.labelPlay);
        root.classList.toggle('is-playing', playing);
        prev.disabled = !history.canGoBack || busy;
        next.disabled = busy;
    }

    function render(song) {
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
        } else {
            image.removeAttribute('src');
            image.hidden = true;
            cover.classList.remove('has-image');
        }

        document.title = `${song.title} | ${document.title.split('|').pop().trim()}`;

        if ('mediaSession' in navigator && typeof MediaMetadata !== 'undefined') {
            navigator.mediaSession.metadata = new MediaMetadata({
                title: song.title,
                artist: song.artists.join('، '),
                artwork: song.cover ? [{ src: song.cover }] : [],
            });
        }
    }

    async function load(song) {
        render(song);
        audio.src = song.src;
        setStatus(root.dataset.msgLoading);
        try {
            await audio.play();
            setStatus('');
        } catch (error) {
            // مرورگر پخش خودکار را نپذیرفت؛ کاربر باید دکمه‌ی پخش را بزند.
            setStatus(root.dataset.msgIdle);
        }
        syncButtons();
    }

    async function fetchRandom() {
        const excludeId = history.current ? history.current.id : 0;
        const response = await fetcher(`${root.dataset.url}?exclude=${excludeId}`, {
            headers: { Accept: 'application/json' },
        });
        const data = await response.json();
        if (!response.ok) {
            const error = new Error(data.message || 'failed');
            error.userMessage = data.message;
            throw error;
        }
        return data;
    }

    async function playNext() {
        if (busy) return;
        busy = true;
        syncButtons();
        setStatus(root.dataset.msgLoading);
        try {
            const song = await fetchRandom();
            history.push(song);
            await load(song);
        } catch (error) {
            setStatus(error.userMessage || root.dataset.msgFetchError);
        } finally {
            busy = false;
            syncButtons();
        }
    }

    function playPrevious() {
        const song = history.back();
        if (song) load(song);
    }

    toggle.addEventListener('click', () => {
        if (!history.current) {
            playNext();
            return;
        }
        if (audio.paused) audio.play().catch(() => {});
        else audio.pause();
    });

    next.addEventListener('click', playNext);
    prev.addEventListener('click', playPrevious);

    audio.addEventListener('play', syncButtons);
    audio.addEventListener('pause', syncButtons);
    audio.addEventListener('ended', () => {
        skips = 0;
        playNext();
    });

    // فایلی که پخش نشد: آهنگ بعدی، با سقف تلاش تا حلقه‌ی بی‌پایان نشود.
    audio.addEventListener('error', () => {
        if (!audio.getAttribute('src')) return;
        skips += 1;
        if (skips > MAX_SKIPS) {
            setStatus(root.dataset.msgFetchError);
            skips = 0;
            return;
        }
        setStatus(root.dataset.msgError);
        playNext();
    });

    audio.addEventListener('playing', () => {
        skips = 0;
    });

    const paintSeek = () => {
        const max = Number(seek.max) || 0;
        const pct = max > 0 ? (Number(seek.value) / max) * 100 : 0;
        seek.style.setProperty('--seek', `${pct}%`);
    };

    const syncDuration = () => {
        if (!Number.isFinite(audio.duration) || audio.duration <= 0) return;
        seek.disabled = false;
        seek.max = String(Math.floor(audio.duration));
        durationEl.textContent = fa(formatTime(audio.duration));
        paintSeek();
    };

    audio.addEventListener('loadedmetadata', syncDuration);
    audio.addEventListener('durationchange', syncDuration);

    // آهنگ تازه: نوار از صفر شروع می‌شود تا وقتی متادیتا برسد.
    audio.addEventListener('emptied', () => {
        seek.value = '0';
        seek.disabled = true;
        currentEl.textContent = fa(formatTime(0));
        durationEl.textContent = '--:--';
        paintSeek();
    });

    audio.addEventListener('timeupdate', () => {
        currentEl.textContent = fa(formatTime(audio.currentTime));
        if (!dragging) {
            seek.value = String(Math.floor(audio.currentTime));
            paintSeek();
        }
    });

    // کشیدن نوار: زمان نمایش داده می‌شود و همان لحظه روی آهنگ هم اعمال می‌شود (جلو و عقب).
    seek.addEventListener('input', () => {
        dragging = true;
        currentEl.textContent = fa(formatTime(Number(seek.value)));
        paintSeek();
    });
    seek.addEventListener('change', () => {
        audio.currentTime = Number(seek.value);
        dragging = false;
    });

    // دکمه‌های ۱۰ ثانیه جلو/عقب (کلیدهای ← و → هم روی خود نوار کار می‌کنند).
    const skip = (delta) => {
        if (!Number.isFinite(audio.duration)) return;
        audio.currentTime = Math.min(Math.max(0, audio.currentTime + delta), audio.duration);
    };
    root.querySelector('[data-radio-back]')?.addEventListener('click', () => skip(-10));
    root.querySelector('[data-radio-forward]')?.addEventListener('click', () => skip(10));

    if ('mediaSession' in navigator) {
        try {
            navigator.mediaSession.setActionHandler('nexttrack', playNext);
            navigator.mediaSession.setActionHandler('previoustrack', () => history.canGoBack && playPrevious());
        } catch (error) {
            // بعضی مرورگرها این اکشن‌ها را ندارند؛ مشکلی نیست.
        }
    }

    syncButtons();
    return { history, playNext, playPrevious };
}

if (typeof document !== 'undefined') {
    document.querySelectorAll('[data-radio]').forEach((el) => initRadio(el));
}
