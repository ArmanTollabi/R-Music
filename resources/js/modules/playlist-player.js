// پخش‌کننده‌ی پلی‌لیست (ظاهر رادیو): صف آهنگ‌ها از data-tracks می‌آید و همه‌چیز سمت کلاینت است.
// - قبلی/بعدی، پخش خودکار آهنگ بعدی، پخش تصادفی و تکرار، کلیک روی هر ردیف = پخش همان آهنگ.
// - «قبلی»: بعد از ۳ ثانیه پخش، همان آهنگ را از اول می‌گذارد؛ وگرنه به آهنگ واقعاً قبلی (تاریخچه) برمی‌گردد.
import { formatTime } from './radio.js';

const MAX_SKIPS = 3;
const RESTART_AFTER = 3;

export function initPlaylistPlayer(root, { rows = null } = {}) {
    const tracks = JSON.parse(root.dataset.tracks || '[]');
    if (!tracks.length) return null;

    const q = (name) => root.querySelector(`[data-pl-${name}]`);
    const audio = q('audio');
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

    let index = -1;
    const history = [];
    let shuffle = false;
    let repeat = false;
    let skips = 0;
    let dragging = false;

    const say = (text) => {
        statusEl.textContent = text;
    };

    const isPlaying = () => !audio.paused && !audio.ended;

    const hasNext = () => shuffle ? tracks.length > 1 : repeat || index < tracks.length - 1;

    function sync() {
        const playing = isPlaying();
        iconPlay.toggleAttribute('hidden', playing);
        iconPause.toggleAttribute('hidden', !playing);
        toggle.setAttribute('aria-label', playing ? root.dataset.labelPause : root.dataset.labelPlay);
        root.classList.toggle('is-playing', playing);
        next.disabled = index >= 0 && !hasNext();
        trackRows.forEach((row) => {
            const current = Number(row.dataset.index) === index;
            row.classList.toggle('is-current', current);
            row.classList.toggle('is-playing', current && playing);
            row.querySelector('[data-track-play]')?.setAttribute('aria-pressed', current && playing ? 'true' : 'false');
        });
    }

    function render(track) {
        titleEl.textContent = track.title;
        titleEl.href = track.url;
        titleEl.hidden = false;
        // آهنگ بدون خواننده «بی‌کلام» است؛ همان برچسبی که در لیست آهنگ‌ها هست، تا زیر عنوان خالی نماند.
        const artistsText = track.artists.length ? track.artists.join('، ') : root.dataset.msgInstrumental ?? '';
        artistsEl.textContent = artistsText;
        artistsEl.hidden = artistsText === '';

        const art = track.cover || root.dataset.fallbackCover;
        if (art) {
            image.src = art;
            image.hidden = false;
            cover.classList.add('has-image');
        } else {
            image.removeAttribute('src');
            image.hidden = true;
            cover.classList.remove('has-image');
        }

        if ('mediaSession' in navigator && typeof MediaMetadata !== 'undefined') {
            navigator.mediaSession.metadata = new MediaMetadata({
                title: track.title,
                artist: track.artists.join('، '),
                artwork: art ? [{ src: art }] : [],
            });
        }
    }

    async function load(i) {
        index = i;
        render(tracks[i]);
        audio.src = tracks[i].src;
        say(root.dataset.msgLoading);

        try {
            await audio.play();
            say('');
        } catch (error) {
            say(root.dataset.msgIdle);
        }

        sync();
    }

    const pickNext = () => {
        if (shuffle && tracks.length > 1) {
            let n;
            do n = Math.floor(Math.random() * tracks.length);
            while (n === index);
            return n;
        }

        if (index + 1 < tracks.length) return index + 1;
        return repeat ? 0 : null;
    };

    function playNext() {
        const n = pickNext();
        if (n === null) {
            audio.pause();
            say(root.dataset.msgEnd);
            sync();
            return;
        }
        if (index >= 0) history.push(index);
        load(n);
    }

    function playPrevious() {
        if (index < 0) return;
        if (audio.currentTime > RESTART_AFTER) {
            audio.currentTime = 0;
            return;
        }
        if (history.length) {
            load(history.pop());
        } else if (index > 0) {
            load(index - 1);
        } else {
            audio.currentTime = 0;
        }
    }

    toggle.addEventListener('click', () => {
        if (index < 0) {
            load(0);
            return;
        }
        if (audio.paused) audio.play().catch(() => {});
        else audio.pause();
    });

    next.addEventListener('click', playNext);
    prev.addEventListener('click', playPrevious);

    shuffleButton.addEventListener('click', () => {
        shuffle = !shuffle;
        shuffleButton.setAttribute('aria-pressed', String(shuffle));
        sync();
    });

    repeatButton.addEventListener('click', () => {
        repeat = !repeat;
        repeatButton.setAttribute('aria-pressed', String(repeat));
        sync();
    });

    // کلیک روی ردیف آهنگ در فهرست: همان آهنگ پخش می‌شود؛ روی آهنگ جاری مکث/ادامه.
    trackRows.forEach((row) => {
        row.querySelector('[data-track-play]')?.addEventListener('click', () => {
            const i = Number(row.dataset.index);
            if (i === index) {
                if (audio.paused) audio.play().catch(() => {});
                else audio.pause();
                return;
            }
            if (index >= 0) history.push(index);
            load(i);
        });
    });

    audio.addEventListener('play', sync);
    audio.addEventListener('pause', sync);
    audio.addEventListener('playing', () => {
        skips = 0;
    });
    audio.addEventListener('ended', () => {
        skips = 0;
        playNext();
    });

    // فایلی که پخش نشد: آهنگ بعدی، با سقف تلاش تا حلقه‌ی بی‌پایان نشود.
    audio.addEventListener('error', () => {
        if (!audio.getAttribute('src')) return;
        skips += 1;
        say(root.dataset.msgError);
        if (skips > MAX_SKIPS) {
            skips = 0;
            return;
        }
        playNext();
    });

    const paintSeek = () => {
        const max = Number(seek.max) || 0;
        seek.style.setProperty('--seek', `${max > 0 ? (Number(seek.value) / max) * 100 : 0}%`);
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
    seek.addEventListener('input', () => {
        dragging = true;
        currentEl.textContent = fa(formatTime(Number(seek.value)));
        paintSeek();
    });
    seek.addEventListener('change', () => {
        audio.currentTime = Number(seek.value);
        dragging = false;
    });

    if ('mediaSession' in navigator) {
        try {
            navigator.mediaSession.setActionHandler('nexttrack', playNext);
            navigator.mediaSession.setActionHandler('previoustrack', playPrevious);
        } catch (error) {
            // بعضی مرورگرها این اکشن‌ها را ندارند؛ مشکلی نیست.
        }
    }

    sync();

    return {
        playNext,
        playPrevious,
        get index() {
            return index;
        },
        get history() {
            return history;
        },
    };
}

if (typeof document !== 'undefined') {
    document.querySelectorAll('[data-playlist-player]').forEach((el) => initPlaylistPlayer(el));
}
