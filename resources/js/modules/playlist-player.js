// رابط پخش‌کننده‌ی پلی‌لیست (کارت بزرگ صفحه‌ی پلی‌لیست) روی موتور پخش سراسری (player/engine.js).
// خودش صدا پخش نمی‌کند؛ صف را به موتور می‌دهد و از وضعیت موتور خودش را می‌کشد. پس اگر همین پلی‌لیست از جای دیگر
// (نوار پایین) کنترل شود یا صفحه عوض شود و برگردد، این رابط همان وضعیت را نشان می‌دهد.
// «مال این صفحه» بودن با source.key (مثل playlist:12) تشخیص داده می‌شود؛ اگر موتور چیز دیگری پخش کند، این رابط بیکار است.
import { formatTime } from './radio.js';
import { getEngine } from './player/engine.js';
import { onPage } from './page.js';

export function initPlaylistPlayer(root, { engine = getEngine(), rows = null } = {}) {
    const tracks = JSON.parse(root.dataset.tracks || '[]');
    if (!tracks.length || !engine) return null;

    const fallbackCover = root.dataset.fallbackCover || null;
    const queue = tracks.map((track) => ({ ...track, cover: track.cover || fallbackCover }));
    const source = {
        key: root.dataset.sourceKey,
        label: root.dataset.sourceLabel,
        url: root.dataset.sourceUrl,
        type: 'list',
    };

    const q = (name) => root.querySelector(`[data-pl-${name}]`);
    const toggle = q('toggle');
    const prev = q('prev');
    const next = q('next');
    const shuffleButton = q('shuffle');
    const repeatButton = q('repeat');
    const seek = q('seek');
    const currentEl = q('current');
    const durationEl = q('duration');
    const titleEl = q('title');
    const artistsEl = q('artists');
    const statusEl = q('status');
    const image = q('image');
    const cover = q('cover');
    const iconPlay = root.querySelector('[data-icon-play]');
    const iconPause = root.querySelector('[data-icon-pause]');
    const trackRows = rows ?? [...document.querySelectorAll('[data-playlist-track][data-index]')];

    const fmt = new Intl.NumberFormat('fa-IR', { useGrouping: false });
    const fa = (text) => text.replace(/\d/g, (d) => fmt.format(Number(d)));

    // انتخاب‌های کاربر وقتی هنوز چیزی از این پلی‌لیست پخش نمی‌شود؛ هنگام شروع به موتور داده می‌شوند.
    let shuffle = false;
    let repeat = false;
    let dragging = false;
    let shownId = null;
    let ended = false;

    const say = (text) => {
        statusEl.textContent = text ?? '';
    };

    const isMine = (state) => state.source?.key === source.key && Boolean(state.track);

    function paintSeek() {
        const max = Number(seek.max) || 0;
        seek.style.setProperty('--seek', `${max > 0 ? (Number(seek.value) / max) * 100 : 0}%`);
    }

    function resetTime() {
        seek.value = '0';
        seek.disabled = true;
        currentEl.textContent = fa(formatTime(0));
        durationEl.textContent = '--:--';
        paintSeek();
    }

    function renderTrack(track) {
        titleEl.textContent = track.title;
        titleEl.href = track.url;
        titleEl.hidden = false;
        // آهنگ بدون خواننده «بی‌کلام» است؛ همان برچسبی که در لیست آهنگ‌ها هست، تا زیر عنوان خالی نماند.
        const artistsText = track.artists?.length ? track.artists.join('، ') : root.dataset.msgInstrumental ?? '';
        artistsEl.textContent = artistsText;
        artistsEl.hidden = artistsText === '';

        if (track.cover) {
            image.src = track.cover;
            image.hidden = false;
            cover.classList.add('has-image');
        } else {
            image.removeAttribute('src');
            image.hidden = true;
            cover.classList.remove('has-image');
        }
    }

    function renderIdle() {
        shownId = null;
        ended = false;
        titleEl.hidden = true;
        titleEl.textContent = '';
        artistsEl.textContent = '';
        artistsEl.hidden = true;
        image.removeAttribute('src');
        image.hidden = true;
        cover.classList.remove('has-image');
        resetTime();
        say(root.dataset.msgIdle);
    }

    function renderRows(state, mine) {
        trackRows.forEach((row) => {
            const track = queue[Number(row.dataset.index)];
            const current = mine && track?.id === state.track.id;
            row.classList.toggle('is-current', current);
            row.classList.toggle('is-playing', current && state.playing);
            if (current) row.setAttribute('aria-current', 'true');
            else row.removeAttribute('aria-current');
            row.querySelector('[data-track-play]')?.setAttribute('aria-pressed', current && state.playing ? 'true' : 'false');
        });
    }

    function render(state) {
        const mine = isMine(state);
        const playing = mine && state.playing;

        iconPlay.toggleAttribute('hidden', playing);
        iconPause.toggleAttribute('hidden', !playing);
        toggle.setAttribute('aria-label', playing ? root.dataset.labelPause : root.dataset.labelPlay);
        root.classList.toggle('is-playing', playing);

        if (mine) {
            shuffle = state.shuffle;
            repeat = state.repeat;
            if (shownId !== state.track.id) {
                shownId = state.track.id;
                renderTrack(state.track);
                resetTime();
            }
            if (state.loading || playing) ended = false;
            // بعد از پایان صف، پیام «تمام شد» می‌ماند تا کاربر دوباره شروع کند.
            say(state.loading ? root.dataset.msgLoading : playing ? '' : ended ? root.dataset.msgEnd : root.dataset.msgIdle);
        } else if (shownId !== null) {
            renderIdle();
        }

        shuffleButton.setAttribute('aria-pressed', String(shuffle));
        repeatButton.setAttribute('aria-pressed', String(repeat));
        prev.disabled = !mine;
        next.disabled = !mine || !state.hasNext;
        renderRows(state, mine);
    }

    function renderTime({ currentTime, duration }) {
        if (!isMine(engine.snapshot())) return;
        if (Number.isFinite(duration) && duration > 0) {
            seek.disabled = false;
            seek.max = String(Math.floor(duration));
            durationEl.textContent = fa(formatTime(duration));
        }
        if (!dragging) {
            seek.value = String(Math.floor(currentTime));
            currentEl.textContent = fa(formatTime(currentTime));
        }
        paintSeek();
    }

    /** پخش این پلی‌لیست از آهنگ i؛ حالت‌های شافل/تکرار انتخاب‌شده هم اعمال می‌شود. */
    function start(i) {
        engine.setShuffle(shuffle);
        engine.setRepeat(repeat);
        engine.load(queue, { index: i, source });
    }

    const mine = () => isMine(engine.snapshot());

    toggle.addEventListener('click', () => {
        if (mine()) engine.toggle();
        else start(0);
    });
    next.addEventListener('click', () => {
        if (mine()) engine.next();
    });
    prev.addEventListener('click', () => {
        if (mine()) engine.previous();
    });

    shuffleButton.addEventListener('click', () => {
        shuffle = !shuffle;
        if (mine()) engine.setShuffle(shuffle);
        else render(engine.snapshot());
    });
    repeatButton.addEventListener('click', () => {
        repeat = !repeat;
        if (mine()) engine.setRepeat(repeat);
        else render(engine.snapshot());
    });

    // کلیک روی ردیف آهنگ: همان آهنگ پخش می‌شود؛ روی آهنگ جاری مکث/ادامه.
    const rowHandlers = trackRows.map((row) => {
        const button = row.querySelector('[data-track-play]');
        const handler = () => {
            const i = Number(row.dataset.index);
            if (mine()) engine.playIndex(i);
            else start(i);
        };
        button?.addEventListener('click', handler);
        return () => button?.removeEventListener('click', handler);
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

    const offs = [
        engine.on('change', render),
        engine.on('time', renderTime),
        engine.on('error', () => {
            if (mine()) say(root.dataset.msgError);
        }),
        engine.on('end', (state) => {
            if (isMine(state)) {
                ended = true;
                say(root.dataset.msgEnd);
            }
        }),
    ];

    seek.disabled = true;
    render(engine.snapshot());

    return {
        /** رها کردن شنونده‌ها (هنگام عوض شدن صفحه، وقتی این المان‌ها از DOM می‌روند). */
        destroy() {
            offs.forEach((off) => off());
            rowHandlers.forEach((remove) => remove());
        },
    };
}

if (typeof document !== 'undefined') {
    onPage('[data-playlist-player]', (el) => initPlaylistPlayer(el));
}
