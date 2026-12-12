// موتور پخش سراسری: یک <audio>، یک صف، یک وضعیت. همه‌ی رابط‌ها (نوار پایین، پلیر پلی‌لیست، رادیو، صفحه‌ی آهنگ)
// فقط به همین موتور وصل می‌شوند و خودشان صدا پخش نمی‌کنند؛ تا موسیقی هنگام عوض شدن صفحه قطع نشود.
//
// منبع (source): { key, label, url, type: 'list' | 'radio', next? }
//   - key  : شناسه‌ی منبع، مثل «playlist:12»؛ صفحه‌ها با آن می‌فهمند آهنگ جاری مال خودشان است.
//   - radio: next() یک آهنگ تصادفی تازه (Promise) برمی‌گرداند؛ صف ندارد و «قبلی» از تاریخچه می‌آید.
// آهنگ (track): { id, title, artists[], url, cover, src, listen? }
//   listen نشانی ثبت پخش معتبر است. اگر نباشد از url آهنگ ساخته می‌شود (/songs/{slug}/listens).
//
// رویدادها: change (آهنگ/پخش/حالت‌ها/منبع)، time (currentTime, duration)، error (آهنگ خراب)، end (پایان صف).

export const MAX_SKIPS = 3;
export const RESTART_AFTER = 3;
/** ثانیه‌های شنیدن واقعی، قبل از اینکه یک پخش شمرده شود. جابه‌جایی نوار (seek) داخل این حساب نمی‌آید. */
export const LISTEN_AFTER = 5;
const LISTEN_MAX_DELTA = 1.25;
export const STORAGE_KEY = 'rm-player';
export const VOLUME_KEY = 'rm-player-volume';
export const DEFAULT_VOLUME = 1;
const RESTORE_VOLUME = 0.5; // بعد از «بی‌صدا» با صدای صفر، بی‌صدا که برداشته شود به این مقدار برمی‌گردد
const SAVE_EVERY = 5;

export function createEngine({ audio, storage = null, prefs = null, random = Math.random, mediaSession = null, fetcher = (...args) => fetch(...args), reporter = null } = {}) {
    const listeners = { change: new Set(), time: new Set(), error: new Set(), end: new Set() };

    let queue = [];
    let index = -1;
    let source = null;
    let current = null; // آهنگ جاری (در رادیو جدا از queue است)
    const history = []; // لیست: ایندکس‌ها؛ رادیو: آهنگ‌ها
    let shuffle = false;
    let repeat = false;
    let skips = 0;
    let loading = false;
    let lastSaved = 0;
    let pendingSeek = null;
    let volume = DEFAULT_VOLUME; // ۰ تا ۱
    let muted = false;
    let upcoming = null; // رادیو: آهنگ بعدی که از قبل از سرور گرفته شده (پیش‌نمایش «بعدی»)
    let prefetchToken = 0;
    let heard = 0;
    let heardMark = 0;
    let listenCounted = false;

    const emit = (name, detail) => listeners[name].forEach((fn) => fn(detail));
    const isRadio = () => source?.type === 'radio';
    const isPlaying = () => !audio.paused && !audio.ended;

    function on(name, fn) {
        listeners[name].add(fn);
        return () => listeners[name].delete(fn);
    }

    const hasNext = () => {
        if (!current) return false;
        if (isRadio()) return true;
        return shuffle ? queue.length > 1 : repeat || index < queue.length - 1;
    };

    const hasPrevious = () => Boolean(current);

    function snapshot() {
        return {
            track: current,
            index,
            queueLength: queue.length,
            playing: isPlaying(),
            loading,
            shuffle,
            repeat,
            currentTime: audio.currentTime || 0,
            duration: Number.isFinite(audio.duration) ? audio.duration : 0,
            source: source ? { key: source.key ?? null, label: source.label ?? '', url: source.url ?? null, type: source.type ?? 'list' } : null,
            hasNext: hasNext(),
            hasPrevious: hasPrevious(),
            // رادیو: «قبلی» فقط وقتی آهنگ واقعاً قبلی در تاریخچه هست معنا دارد.
            canGoBack: history.length > 0,
            // رادیو: آهنگ بعدیِ از پیش‌انتخاب‌شده و ۵ آهنگ آخر (جدیدترین اول). «بعدی» دقیقاً همین آهنگ را پخش می‌کند.
            upcoming: isRadio() ? upcoming : null,
            recent: isRadio() ? history.slice(-5).reverse() : [],
            volume,
            muted,
        };
    }

    /** تابع گرفتن آهنگ تصادفی بعدی از سرور؛ آهنگ جاری از خود صفحه کنار گذاشته می‌شود. */
    function radioNext(url) {
        return async () => {
            const response = await fetcher(`${url}?exclude=${current ? current.id : 0}`, { headers: { Accept: 'application/json' } });
            const data = await response.json().catch(() => ({}));
            if (!response.ok) {
                const error = new Error(data.message || 'failed');
                error.userMessage = data.message;
                throw error;
            }
            return data;
        };
    }

    function updateMediaSession() {
        if (!mediaSession || !current) return;
        try {
            if (typeof MediaMetadata !== 'undefined') {
                mediaSession.metadata = new MediaMetadata({
                    title: current.title,
                    artist: (current.artists ?? []).join('، '),
                    artwork: current.cover ? [{ src: current.cover }] : [],
                });
            }
        } catch (error) {
            // مرورگر پشتیبانی کامل ندارد؛ مشکلی نیست.
        }
    }

    function persist(force = false) {
        if (!storage) return;
        const now = Math.floor(audio.currentTime || 0);
        if (!force && Math.abs(now - lastSaved) < SAVE_EVERY) return;
        lastSaved = now;

        try {
            if (!current) {
                storage.removeItem(STORAGE_KEY);
                return;
            }
            // رادیو صف ندارد؛ فقط آهنگ جاری و نشانی گرفتن آهنگ بعدی ذخیره می‌شود.
            const radio = isRadio() && source.nextUrl;
            const list = isRadio() ? [current] : queue;
            storage.setItem(STORAGE_KEY, JSON.stringify({
                queue: list,
                index: isRadio() ? 0 : index,
                source: {
                    key: source?.key ?? null,
                    label: source?.label ?? '',
                    url: source?.url ?? null,
                    type: radio ? 'radio' : 'list',
                    nextUrl: radio ? source.nextUrl : null,
                },
                shuffle,
                repeat,
                time: now,
            }));
        } catch (error) {
            // فضای ذخیره پر یا ممنوع است؛ پخش بدون آن هم کار می‌کند.
        }
    }

    function changed() {
        persist(true);
        emit('change', snapshot());
    }

    /** رادیو: آهنگ بعدی را همین حالا از سرور می‌گیرد؛ اگر در این بین آهنگ جاری عوض شد، نتیجه دور ریخته می‌شود. */
    function prefetchUpcoming() {
        const token = ++prefetchToken;
        const forId = current?.id;
        upcoming = null;
        Promise.resolve()
            .then(() => source.next())
            .then((track) => {
                if (token !== prefetchToken || !track || !isRadio() || current?.id !== forId) return;
                upcoming = track;
                emit('change', snapshot());
            })
            .catch(() => {
                // پیش‌نمایش اختیاری است؛ «بعدی» در این حالت مثل قبل خودش از سرور می‌گیرد.
            });
    }

    /** نشانی ثبت پخش. فیلد listen اولویت دارد؛ وگرنه از صفحه‌ی آهنگ ساخته می‌شود تا صف ذخیره‌شده‌ی قدیمی هم کار کند. */
    function listenUrl(track) {
        if (!track) return null;
        if (typeof track.listen === 'string' && track.listen !== '') return track.listen;
        if (typeof track.url !== 'string' || track.url === '') return null;

        try {
            const url = new URL(track.url, 'http://local');
            const path = url.pathname.replace(/\/$/, '');
            if (!path.startsWith('/songs/')) return null;

            return `${path}/listens`;
        } catch (error) {
            return null;
        }
    }

    function armListen() {
        heard = 0;
        heardMark = audio.currentTime || 0;
        listenCounted = false;
    }

    /** فقط زمانِ در حال پخش و بدون پرش شمرده می‌شود. هر شروع آهنگ حداکثر یک‌بار گزارش می‌شود؛ شکست شبکه دوباره شمرده نمی‌شود. */
    function noteListen() {
        const mark = audio.currentTime || 0;

        if (listenCounted || !current || audio.paused || audio.ended) {
            heardMark = mark;
            return;
        }

        const delta = mark - heardMark;
        heardMark = mark;

        if (delta > 0 && delta <= LISTEN_MAX_DELTA) heard += delta;
        if (heard < LISTEN_AFTER || typeof reporter !== 'function') return;

        const url = listenUrl(current);
        if (!url) return;

        listenCounted = true;
        const source = isRadio() ? 'radio' : 'play';

        try {
            Promise.resolve(reporter(url, source)).catch(() => {});
        } catch (error) {
            // گزارش نشدن پخش نباید پخش را قطع کند.
        }
    }

    async function start(track) {
        current = track;
        loading = true;
        audio.src = track.src;
        armListen();
        updateMediaSession();
        changed();
        if (isRadio()) prefetchUpcoming();
        else {
            prefetchToken += 1;
            upcoming = null;
        }

        try {
            await audio.play();
        } catch (error) {
            // مرورگر پخش خودکار را نپذیرفت (یا آهنگ عوض شد)؛ کاربر با دکمه ادامه می‌دهد.
        }

        loading = false;
        emit('change', snapshot());
    }

    /** صف تازه. به‌طور پیش‌فرض همان‌جا شروع به پخش می‌کند. */
    function load(tracks, { index: startIndex = 0, source: src = {}, autoplay = true } = {}) {
        if (!Array.isArray(tracks) || tracks.length === 0) return;
        queue = tracks;
        source = { type: 'list', ...src };
        history.length = 0;
        index = Math.min(Math.max(startIndex, 0), queue.length - 1);
        skips = 0;

        if (autoplay) {
            start(queue[index]);
        } else {
            current = queue[index];
            audio.src = current.src;
            armListen();
            updateMediaSession();
            changed();
        }
    }

    /**
     * رادیو: آهنگ تصادفی از سرور. next یا تابع async برمی‌گرداند آهنگ است، یا نشانی (string) که
     * موتور خودش با ?exclude= صدا می‌زند؛ حالت نشانی بعد از رفرش هم بازیابی می‌شود.
     */
    async function startRadio(nextOrUrl, src = {}) {
        const nextUrl = typeof nextOrUrl === 'string' ? nextOrUrl : null;
        const next = nextUrl ? radioNext(nextUrl) : nextOrUrl;
        const track = await next();
        if (!track) return false;
        queue = [];
        index = -1;
        source = { key: 'radio', type: 'radio', ...src, next, nextUrl };
        history.length = 0;
        skips = 0;
        await start(track);
        return true;
    }

    function playIndex(i) {
        if (isRadio() || i < 0 || i >= queue.length) return;
        if (i === index && current) {
            toggle();
            return;
        }
        if (index >= 0) history.push(index);
        index = i;
        start(queue[i]);
    }

    function pickNext() {
        if (shuffle && queue.length > 1) {
            let n;
            do n = Math.floor(random() * queue.length);
            while (n === index);
            return n;
        }
        if (index + 1 < queue.length) return index + 1;
        return repeat ? 0 : null;
    }

    async function next() {
        if (!current) return;

        if (isRadio()) {
            try {
                const track = upcoming ?? (await source.next());
                if (!track) throw new Error('empty');
                upcoming = null;
                history.push(current);
                await start(track);
            } catch (error) {
                emit('error', { track: current, reason: 'radio' });
            }
            return;
        }

        const n = pickNext();
        if (n === null) {
            audio.pause();
            emit('end', snapshot());
            changed();
            return;
        }
        history.push(index);
        index = n;
        start(queue[n]);
    }

    function previous() {
        if (!current) return;
        if (audio.currentTime > RESTART_AFTER) {
            audio.currentTime = 0;
            return;
        }

        if (isRadio()) {
            const back = history.pop();
            if (back) start(back);
            else audio.currentTime = 0;
            return;
        }

        if (history.length) {
            index = history.pop();
            start(queue[index]);
        } else if (index > 0) {
            index -= 1;
            start(queue[index]);
        } else {
            audio.currentTime = 0;
        }
    }

    function play() {
        if (!current) return;
        audio.play().catch(() => {});
    }

    function pause() {
        audio.pause();
    }

    function toggle() {
        if (!current) return;
        if (audio.paused || audio.ended) play();
        else pause();
    }

    function seek(seconds) {
        if (!current) return;
        audio.currentTime = Math.max(0, Number(seconds) || 0);
    }

    function setShuffle(value) {
        shuffle = Boolean(value);
        changed();
    }

    function setRepeat(value) {
        repeat = Boolean(value);
        changed();
    }

    /** پخش را کامل می‌بندد (دکمه‌ی بستن نوار). */
    const clamp01 = (value) => Math.min(1, Math.max(0, Number(value) || 0));

    function applyVolume() {
        audio.volume = volume;
        audio.muted = muted;
    }

    // ترجیح صدا مال کاربر است نه آهنگ، پس جدا از وضعیت صف و در prefs (localStorage) ذخیره می‌شود.
    function saveVolume() {
        if (!prefs) return;
        try {
            prefs.setItem(VOLUME_KEY, JSON.stringify({ volume, muted }));
        } catch (error) {
            // حافظه پر یا بسته است؛ فقط ماندگار نمی‌شود.
        }
    }

    function setVolume(value) {
        volume = clamp01(value);
        if (volume > 0) muted = false;
        applyVolume();
        saveVolume();
        emit('change', snapshot());
    }

    function setMuted(value) {
        muted = Boolean(value);
        if (!muted && volume === 0) volume = RESTORE_VOLUME;
        applyVolume();
        saveVolume();
        emit('change', snapshot());
    }

    const toggleMute = () => setMuted(!(muted || volume === 0));

    function stop() {
        audio.pause();
        audio.removeAttribute('src');
        if (typeof audio.load === 'function') audio.load();
        queue = [];
        index = -1;
        current = null;
        source = null;
        upcoming = null;
        prefetchToken += 1;
        history.length = 0;
        skips = 0;
        loading = false;
        changed();
    }

    /** بعد از رفرش کامل: آخرین وضعیت را «مکث‌شده» برمی‌گرداند (مرورگر پخش خودکار را نمی‌پذیرد). */
    function restore() {
        if (!storage || current) return false;

        let saved;
        try {
            saved = JSON.parse(storage.getItem(STORAGE_KEY) || 'null');
        } catch (error) {
            saved = null;
        }
        if (!saved || !Array.isArray(saved.queue) || saved.queue.length === 0 || !saved.queue[saved.index]?.src) return false;

        shuffle = Boolean(saved.shuffle);
        repeat = Boolean(saved.repeat);
        pendingSeek = Number(saved.time) || 0;

        if (saved.source?.type === 'radio' && saved.source.nextUrl) {
            // رادیوی بازیابی‌شده: همان آهنگ جاری (مکث‌شده) و بعدی‌ها باز از سرور.
            queue = [];
            index = -1;
            history.length = 0;
            source = { ...saved.source, next: radioNext(saved.source.nextUrl) };
            current = saved.queue[0];
            audio.src = current.src;
            armListen();
            updateMediaSession();
            changed();
            return true;
        }

        load(saved.queue, { index: saved.index, source: saved.source ?? {}, autoplay: false });
        return true;
    }

    audio.addEventListener('play', () => emit('change', snapshot()));
    audio.addEventListener('pause', () => {
        persist(true);
        emit('change', snapshot());
    });
    audio.addEventListener('playing', () => {
        skips = 0;
        loading = false;
        emit('change', snapshot());
    });
    audio.addEventListener('ended', () => {
        skips = 0;
        next();
    });
    audio.addEventListener('loadedmetadata', () => {
        if (pendingSeek) {
            audio.currentTime = pendingSeek;
            pendingSeek = null;
        }
        emit('time', { currentTime: audio.currentTime || 0, duration: audio.duration });
    });
    audio.addEventListener('durationchange', () => emit('time', { currentTime: audio.currentTime || 0, duration: audio.duration }));
    audio.addEventListener('timeupdate', () => {
        noteListen();
        emit('time', { currentTime: audio.currentTime || 0, duration: audio.duration });
        persist();
    });

    // فایلی که پخش نشد: رد می‌شود، با سقف تلاش تا حلقه‌ی بی‌پایان نشود.
    audio.addEventListener('error', () => {
        if (!audio.getAttribute('src') || !current) return;
        skips += 1;
        emit('error', { track: current, reason: 'file' });
        if (skips > MAX_SKIPS) {
            skips = 0;
            loading = false;
            emit('change', snapshot());
            return;
        }
        next();
    });

    // صدای ذخیره‌شده‌ی کاربر؛ داده‌ی خراب نادیده گرفته می‌شود.
    try {
        const savedVolume = JSON.parse(prefs?.getItem(VOLUME_KEY) || 'null');
        if (savedVolume && typeof savedVolume === 'object') {
            volume = clamp01(savedVolume.volume ?? DEFAULT_VOLUME);
            muted = savedVolume.muted === true;
        }
    } catch (error) {
        volume = DEFAULT_VOLUME;
        muted = false;
    }
    applyVolume();

    if (mediaSession) {
        const handlers = {
            play,
            pause,
            nexttrack: next,
            previoustrack: previous,
            seekto: (details) => seek(details?.seekTime),
        };
        Object.entries(handlers).forEach(([action, handler]) => {
            try {
                mediaSession.setActionHandler(action, handler);
            } catch (error) {
                // بعضی مرورگرها این اکشن را ندارند.
            }
        });
    }

    // عنصر <audio> فقط برای خواندن (مثلاً موج صوتی)؛ کنترل پخش فقط از راه همین موتور است.
    return { audio, on, snapshot, load, startRadio, playIndex, next, previous, play, pause, toggle, seek, setShuffle, setRepeat, setVolume, setMuted, toggleMute, stop, restore };
}

let instance = null;

/** گزارش پخش به سرور. کوکی نشست برای CSRF لازم است؛ بدنه‌ی درخواست فقط «عادی یا رادیو» است. */
function reportListen(url, source) {
    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';

    return fetch(url, {
        method: 'POST',
        credentials: 'same-origin',
        keepalive: true,
        headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': token,
            'X-Requested-With': 'XMLHttpRequest',
        },
        body: JSON.stringify({ source }),
    });
}

/** موتور سراسری؛ فقط یک‌بار و فقط در مرورگر ساخته می‌شود. */
export function getEngine() {
    if (instance) return instance;
    if (typeof Audio === 'undefined' || typeof document === 'undefined') return null;

    const audio = new Audio();
    audio.preload = 'none';

    let storage = null;
    try {
        storage = window.sessionStorage;
    } catch (error) {
        storage = null;
    }

    let prefs = null;
    try {
        prefs = window.localStorage;
    } catch (error) {
        prefs = null;
    }

    instance = createEngine({
        audio,
        storage,
        prefs,
        mediaSession: 'mediaSession' in navigator ? navigator.mediaSession : null,
        reporter: reportListen,
    });

    return instance;
}
