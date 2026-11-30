// دکمه‌ی پخش صفحه‌ی آهنگ، روی موتور پخش سراسری (player/engine.js).
// صدا را موتور پخش می‌کند، پس هنگام رفتن به صفحه‌ی دیگر قطع نمی‌شود و نوار پایین هم همین آهنگ را نشان می‌دهد.
// «مال این صفحه» بودن با شناسه‌ی آهنگ تشخیص داده می‌شود؛ اگر همین آهنگ از پلی‌لیست یا رادیو هم پخش شود، همین دکمه آن را کنترل می‌کند.
import { formatTime } from './radio.js';
import { getEngine } from './player/engine.js';
import { onPage } from './page.js';

export function initSongPlay(root, { engine = getEngine() } = {}) {
    const track = JSON.parse(root.dataset.track || 'null');
    if (!track || !engine) return null;

    const toggle = root.querySelector('[data-sp-toggle]');
    const seek = root.querySelector('[data-sp-seek]');
    const currentEl = root.querySelector('[data-sp-current]');
    const durationEl = root.querySelector('[data-sp-duration]');
    const iconPlay = root.querySelector('[data-icon-play]');
    const iconPause = root.querySelector('[data-icon-pause]');

    const fmt = new Intl.NumberFormat('fa-IR', { useGrouping: false });
    const fa = (text) => text.replace(/\d/g, (d) => fmt.format(Number(d)));

    let dragging = false;

    const isMine = (state) => state.track?.id === track.id;
    const mine = () => isMine(engine.snapshot());

    const paintSeek = () => {
        const max = Number(seek.max) || 0;
        seek.style.setProperty('--seek', `${max > 0 ? (Number(seek.value) / max) * 100 : 0}%`);
    };

    function resetTime() {
        seek.value = '0';
        seek.disabled = true;
        currentEl.textContent = fa(formatTime(0));
        durationEl.textContent = '--:--';
        paintSeek();
    }

    let wasMine = false;

    function render(state) {
        const own = isMine(state);
        const playing = own && state.playing;

        iconPlay.toggleAttribute('hidden', playing);
        iconPause.toggleAttribute('hidden', !playing);
        toggle.setAttribute('aria-label', playing ? root.dataset.labelPause : root.dataset.labelPlay);
        root.classList.toggle('is-playing', playing);

        if (wasMine !== own) {
            wasMine = own;
            resetTime();
        }
    }

    function renderTime({ currentTime, duration }) {
        if (!mine()) return;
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

    toggle.addEventListener('click', () => {
        if (mine()) engine.toggle();
        else engine.load([track], { source: { key: `song:${track.id}` } });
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

    const offs = [engine.on('change', render), engine.on('time', renderTime)];

    resetTime();
    render(engine.snapshot());

    return {
        destroy() {
            offs.forEach((off) => off());
        },
    };
}

if (typeof document !== 'undefined') {
    onPage('[data-song-play]', (el) => initSongPlay(el));
}
