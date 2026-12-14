// موج صوتی زنده‌ی رادیو (Web Audio). فقط ظاهر است و هیچ‌وقت نباید پخش را خراب کند:
// - اگر مرورگر Web Audio ندارد، یا آدرس فایل صوتی هم‌مبدأ صفحه نیست (در آن حالت createMediaElementSource
//   صدا را بی‌صدا می‌کند)، یا کاربر «حرکت کم» خواسته، یا AudioContext اجرا نشد، هیچ اتصالی ساخته نمی‌شود
//   و همان انیمیشن CSS (کلاس is-live ندارد) کار می‌کند.
// - یک <audio> فقط یک‌بار می‌تواند به گراف وصل شود؛ پس گراف برای هر عنصر کش می‌شود (PJAX صفحه را عوض می‌کند، عنصر نه).

const FLOOR = 0.12;
const FFT_SIZE = 256;
const graphs = new WeakMap();

/** طیف (بایت‌های ۰ تا ۲۵۵) را به سطح ۰٫۱۲ تا ۱ برای هر میله تبدیل می‌کند؛ فرکانس‌ها لگاریتمی گروه می‌شوند. */
export function levelsFromSpectrum(data, bars, floor = FLOOR) {
    const usable = Math.max(2, Math.floor(data.length * 0.75));
    const levels = [];

    for (let i = 0; i < bars; i += 1) {
        const from = Math.max(1, Math.floor(usable ** (i / bars)));
        const to = Math.max(from + 1, Math.floor(usable ** ((i + 1) / bars)));
        let sum = 0;
        for (let k = from; k < to; k += 1) sum += data[k] ?? 0;
        let value = sum / (to - from) / 255;
        value *= 1 + (i / bars) * 0.9; // فرکانس‌های بالا ضعیف‌ترند؛ کمی تقویت
        levels.push(floor + (1 - floor) * Math.min(1, Math.max(0, value)));
    }

    return levels;
}

/** صاف‌کردن حرکت: بالا رفتن سریع، پایین آمدن نرم. */
export function smooth(previous, next, attack = 0.65, release = 0.18) {
    return previous + (next - previous) * (next > previous ? attack : release);
}

function sameOrigin(audio, win) {
    try {
        const src = audio.currentSrc || audio.src || '';
        return new URL(src, win.location.href).origin === win.location.origin;
    } catch (error) {
        return false;
    }
}

export function createVisualizer({
    audio,
    eq,
    win = typeof window !== 'undefined' ? window : null,
    raf = (cb) => win.requestAnimationFrame(cb),
    caf = (id) => win.cancelAnimationFrame(id),
}) {
    const bars = [...eq.children];
    const reduced = () => Boolean(win?.matchMedia?.('(prefers-reduced-motion: reduce)').matches);
    let levels = bars.map(() => FLOOR);
    let frame = null;
    let wanted = false;
    let giveUp = false;

    async function ensureGraph() {
        if (graphs.has(audio)) return graphs.get(audio);
        if (giveUp) return null;

        const AudioContextClass = win?.AudioContext || win?.webkitAudioContext;
        if (!AudioContextClass || !sameOrigin(audio, win) || reduced()) {
            giveUp = true;
            return null;
        }

        let context = null;
        try {
            context = new AudioContextClass();
            await context.resume();
            // اگر context اجرا نمی‌شد و صدا را به آن وصل می‌کردیم، پخش بی‌صدا می‌شد؛ پس قبل از اتصال بررسی می‌کنیم.
            if (context.state !== 'running') throw new Error('suspended');

            const analyser = context.createAnalyser();
            analyser.fftSize = FFT_SIZE;
            analyser.smoothingTimeConstant = 0.7;
            const source = context.createMediaElementSource(audio);
            source.connect(analyser);
            analyser.connect(context.destination);

            const graph = { context, analyser, data: new Uint8Array(analyser.frequencyBinCount) };
            graphs.set(audio, graph);
            return graph;
        } catch (error) {
            giveUp = true;
            try {
                await context?.close();
            } catch (closeError) {
                // بی‌اهمیت
            }
            return null;
        }
    }

    function tick(graph) {
        frame = null;
        if (!wanted) return;
        graph.analyser.getByteFrequencyData(graph.data);
        const target = levelsFromSpectrum(graph.data, bars.length);
        levels = levels.map((value, i) => smooth(value, target[i]));
        bars.forEach((bar, i) => bar.style.setProperty('--level', levels[i].toFixed(3)));
        frame = raf(() => tick(graph));
    }

    async function start() {
        if (wanted) return;
        wanted = true;
        const graph = await ensureGraph();
        if (!graph || !wanted) return;
        try {
            if (graph.context.state === 'suspended') await graph.context.resume();
        } catch (error) {
            return;
        }
        eq.classList.add('is-live');
        if (frame === null) frame = raf(() => tick(graph));
    }

    function stop() {
        wanted = false;
        if (frame !== null) {
            caf(frame);
            frame = null;
        }
        eq.classList.remove('is-live');
        levels = bars.map(() => FLOOR);
        bars.forEach((bar) => bar.style.removeProperty('--level'));
    }

    return { start, stop, destroy: stop };
}
