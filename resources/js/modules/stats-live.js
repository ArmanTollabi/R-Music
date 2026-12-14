// پنل «همین حالا». عددها از سرور می‌آیند. تازه شدن هر ۶۰ ثانیه است و فقط وقتی تب دیده می‌شود.
export const LIVE_INTERVAL = 60_000;

export function createLiveView(root) {
    const listens = root.querySelector('[data-live-listens]');
    const hour = root.querySelector('[data-live-hour]');
    const downloads = root.querySelector('[data-live-downloads]');
    const clock = root.querySelector('[data-live-clock]');
    const day = root.querySelector('[data-live-day]');
    const empty = root.querySelector('[data-live-empty]');
    const error = root.querySelector('[data-live-error]');
    const top = root.querySelector('[data-live-top]');
    const spark = root.querySelector('[data-live-spark]');

    function render(data, { renderSpark } = {}) {
        if (listens) listens.textContent = data.listens_display;
        if (hour) hour.textContent = data.hour_display;
        if (downloads) downloads.textContent = data.downloads_display;
        if (clock) clock.textContent = data.clock;
        if (day) day.textContent = data.day_label;
        if (empty) empty.hidden = !data.empty;
        if (error) error.hidden = true;

        if (top) {
            top.replaceChildren();

            if (data.top) {
                const label = document.createElement('span');
                label.className = 'stats-live__top-label';
                label.textContent = top.dataset.topLabel ?? '';
                const link = document.createElement('a');
                link.className = 'stats-live__top-link';
                link.href = data.top.href;
                link.textContent = data.top.title;
                const value = document.createElement('strong');
                value.textContent = data.top.display;
                top.append(label, link, value);
            }
        }

        if (spark && renderSpark && Array.isArray(data.hours)) renderSpark(spark, data.hours);
    }

    function showError() {
        if (error) error.hidden = false;
    }

    return { render, showError };
}

/**
 * تایمر تازه شدن. تب پنهان هیچ درخواستی نمی‌زند.
 * با برگشتن به تب یک‌بار فوری می‌خواند، بعد دوباره هر interval.
 */
export function createLivePoll({
    url,
    fetcher,
    interval = LIVE_INTERVAL,
    doc = document,
    setTimer = (fn, ms) => setInterval(fn, ms),
    clearTimer = (id) => clearInterval(id),
    onData,
    onError,
    onBusy,
}) {
    let timer = null;
    let token = 0;
    let controller = null;

    const visible = () => doc.visibilityState !== 'hidden';

    function clear() {
        if (timer != null) clearTimer(timer);
        timer = null;
    }

    async function pull() {
        if (!visible()) return;

        controller?.abort();
        const current = new AbortController();
        controller = current;
        const mine = ++token;
        onBusy?.(true);

        try {
            const response = await fetcher(url, {
                signal: current.signal,
                headers: { Accept: 'application/json' },
                cache: 'no-store',
            });

            if (!response.ok) throw new Error(`status ${response.status}`);

            const data = await response.json();
            if (mine !== token) return;
            onData(data);
        } catch (error) {
            if (error?.name === 'AbortError' || mine !== token) return;
            onError?.();
        } finally {
            if (mine === token) onBusy?.(false);
        }
    }

    function arm() {
        clear();
        if (!visible()) return;
        timer = setTimer(() => {
            pull();
        }, interval);
    }

    function onVisibility() {
        if (visible()) {
            pull();
            arm();
        } else {
            clear();
            controller?.abort();
        }
    }

    doc.addEventListener('visibilitychange', onVisibility);
    arm();

    return {
        stop() {
            clear();
            controller?.abort();
            doc.removeEventListener('visibilitychange', onVisibility);
        },
    };
}
