// نوار پخش ثابت پایین صفحه: فقط نمایش و کنترل موتور پخش (engine.js)؛ خودش صدا پخش نمی‌کند.
// تا آهنگی نباشد پنهان است. وقتی دیده شود، body کلاس has-player-bar می‌گیرد تا محتوا و فوتر زیر نوار نروند.
import { getEngine } from './engine.js';
import { formatTime } from '../radio.js';

export function initPlayerBar(root, engine) {
    const q = (name) => root.querySelector(`[data-pbar-${name}]`);
    const seek = q('seek');
    const toggle = q('toggle');
    const prev = q('prev');
    const next = q('next');
    const close = q('close');
    const titleEl = q('title');
    const artistsEl = q('artists');
    const sourceEl = q('source');
    const image = q('image');
    const cover = q('cover');
    const currentEl = q('current');
    const durationEl = q('duration');
    const muteBtn = q('mute');
    const volumeEl = q('volume');
    const volumeIcons = [...root.querySelectorAll('[data-vol-icon]')];
    const iconPlay = root.querySelector('[data-icon-play]');
    const iconPause = root.querySelector('[data-icon-pause]');

    const fmt = new Intl.NumberFormat('fa-IR', { useGrouping: false });
    const fa = (text) => text.replace(/\d/g, (d) => fmt.format(Number(d)));

    let dragging = false;
    let draggingVolume = false;
    let shownTrackId = null;

    const paintSeek = () => {
        const max = Number(seek.max) || 0;
        seek.style.setProperty('--seek', `${max > 0 ? (Number(seek.value) / max) * 100 : 0}%`);
    };

    // صدا: وقتی بی‌صدا یا صفر است نوار روی صفر می‌رود، بی‌آنکه مقدار ذخیره‌شده عوض شود.
    function renderVolume({ volume, muted }) {
        const silent = muted || volume === 0;
        const percent = silent ? 0 : Math.round(volume * 100);
        const level = silent ? 'off' : volume < 0.5 ? 'low' : 'high';

        if (!draggingVolume) volumeEl.value = String(percent);
        const shown = draggingVolume ? Number(volumeEl.value) : percent;
        volumeEl.style.setProperty('--vol', `${shown}%`);
        volumeEl.setAttribute('aria-valuetext', fa((root.dataset.msgVolume ?? ':percent').replace(':percent', String(shown))));

        volumeIcons.forEach((icon) => icon.toggleAttribute('hidden', icon.dataset.volIcon !== level));
        muteBtn.setAttribute('aria-label', silent ? root.dataset.labelUnmute : root.dataset.labelMute);
        muteBtn.setAttribute('aria-pressed', silent ? 'true' : 'false');
        root.classList.toggle('is-muted', silent);
    }

    function renderTrack(state) {
        const { track, source } = state;
        titleEl.textContent = track.title;
        titleEl.href = track.url || '#';

        const artists = track.artists?.length ? track.artists.join('، ') : root.dataset.msgInstrumental ?? '';
        artistsEl.textContent = artists;
        artistsEl.hidden = artists === '';

        if (source?.label && source.url) {
            sourceEl.textContent = (root.dataset.msgSource ?? ':label').replace(':label', source.label);
            sourceEl.href = source.url;
            sourceEl.hidden = false;
        } else {
            sourceEl.hidden = true;
        }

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

    function render(state) {
        renderVolume(state);
        const visible = Boolean(state.track);
        root.hidden = !visible;
        document.body.classList.toggle('has-player-bar', visible);
        if (!visible) return;

        if (shownTrackId !== `${state.track.id}|${state.source?.key ?? ''}`) {
            shownTrackId = `${state.track.id}|${state.source?.key ?? ''}`;
            renderTrack(state);
            // آهنگ تازه: زمان از صفر.
            seek.value = '0';
            seek.disabled = true;
            currentEl.textContent = fa(formatTime(0));
            durationEl.textContent = '--:--';
            paintSeek();
        }

        iconPlay.toggleAttribute('hidden', state.playing);
        iconPause.toggleAttribute('hidden', !state.playing);
        toggle.setAttribute('aria-label', state.playing ? root.dataset.labelPause : root.dataset.labelPlay);
        root.classList.toggle('is-playing', state.playing);
        next.disabled = !state.hasNext;
    }

    function renderTime({ currentTime, duration }) {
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

    toggle.addEventListener('click', () => engine.toggle());
    prev.addEventListener('click', () => engine.previous());
    next.addEventListener('click', () => engine.next());
    close.addEventListener('click', () => engine.stop());

    muteBtn.addEventListener('click', () => engine.toggleMute());
    volumeEl.addEventListener('input', () => {
        draggingVolume = true;
        engine.setVolume(Number(volumeEl.value) / 100);
    });
    volumeEl.addEventListener('change', () => {
        draggingVolume = false;
        renderVolume(engine.snapshot());
    });

    seek.addEventListener('input', () => {
        dragging = true;
        currentEl.textContent = fa(formatTime(Number(seek.value)));
        paintSeek();
    });
    seek.addEventListener('change', () => {
        engine.seek(Number(seek.value));
        dragging = false;
    });

    engine.on('change', (state) => {
        if (!state.track) shownTrackId = null;
        render(state);
    });
    engine.on('time', renderTime);

    render(engine.snapshot());

    return { render };
}

if (typeof document !== 'undefined') {
    const root = document.querySelector('[data-player-bar]');
    const engine = root ? getEngine() : null;

    if (root && engine) {
        initPlayerBar(root, engine);
        // فقط در حالت توسعه (npm run dev) برای عیب‌یابی در کنسول: rmPlayer.snapshot(). در نسخه‌ی ساخته‌شده وجود ندارد.
        if (import.meta.env?.DEV) window.rmPlayer = engine;
        engine.restore();
    }
}
