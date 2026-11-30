import { onPage } from './page.js';
// مودال «افزودن به پلی‌لیست» در صفحه‌ی آهنگ: فهرست پلی‌لیست‌های کاربر، افزودن/برداشتن با یک کلیک و
// ساخت پلی‌لیست تازه در همان لحظه (مودال دوم از playlist-form.js؛ بعد از ساخت آهنگ خودکار اضافه می‌شود).
const csrf = () => document.querySelector('meta[name="csrf-token"]')?.content ?? '';
const nf = new Intl.NumberFormat('fa-IR', { useGrouping: false });

export function initPlaylistPicker(modal, { fetcher = (...a) => fetch(...a), signal } = {}) {
    const list = modal.querySelector('[data-picker-list]');
    const loading = modal.querySelector('[data-picker-loading]');
    const empty = modal.querySelector('[data-picker-empty]');
    const status = modal.querySelector('[data-picker-status]');

    const say = (text, isError = false) => {
        status.textContent = text;
        status.classList.toggle('like-status--error', isError);
    };

    const headers = (json = false) => ({
        'X-CSRF-TOKEN': csrf(),
        Accept: 'application/json',
        ...(json ? { 'Content-Type': 'application/json' } : {}),
    });

    const toLogin = () => {
        window.location.href = modal.dataset.loginUrl || window.location.href;
    };

    const load = async ({ quiet = false } = {}) => {
        if (!quiet) {
            list.replaceChildren();
            loading.hidden = false;
        }
        empty.hidden = true;

        try {
            const response = await fetcher(modal.dataset.listUrl, { headers: headers(), credentials: 'same-origin' });

            if (response.status === 401 || response.status === 419) return toLogin();
            if (!response.ok) throw new Error('failed');

            const data = await response.json();
            list.innerHTML = data.html ?? '';
            empty.hidden = Number(data.count) > 0;
        } catch (error) {
            say(modal.dataset.msgError, true);
        } finally {
            loading.hidden = true;
        }
    };

    const open = () => {
        say('');
        if (!modal.open) modal.showModal();
        load();
    };

    const close = () => {
        if (modal.open) modal.close();
    };

    document.addEventListener('click', (event) => {
        if (event.target.closest?.('[data-picker-open]')) open();
    }, { signal });

    modal.querySelectorAll('[data-picker-close]').forEach((button) => button.addEventListener('click', close));

    // افزودن یا برداشتن آهنگ با کلیک روی پلی‌لیست.
    list.addEventListener('click', async (event) => {
        const button = event.target.closest('[data-picker-item]');
        if (!button || button.disabled) return;

        const has = button.getAttribute('aria-pressed') === 'true';
        button.disabled = true;
        say('');

        try {
            const response = await fetcher(has ? button.dataset.removeUrl : button.dataset.addUrl, {
                method: has ? 'DELETE' : 'POST',
                headers: headers(),
                credentials: 'same-origin',
            });

            if (response.status === 401 || response.status === 419) return toLogin();

            const data = await response.json().catch(() => ({}));

            if (response.status === 422) {
                say(Object.values(data.errors ?? {})[0]?.[0] ?? data.message ?? modal.dataset.msgError, true);
                return;
            }

            if (!response.ok) throw new Error('failed');

            button.setAttribute('aria-pressed', has ? 'false' : 'true');
            const counter = button.querySelector('[data-picker-count]');
            if (counter && data.count !== undefined) counter.textContent = counter.textContent.replace(/[۰-۹]+/, nf.format(Number(data.count)));
            say(data.message ?? '');
        } catch (error) {
            say(modal.dataset.msgError, true);
        } finally {
            button.disabled = false;
        }
    });

    // ساخت پلی‌لیست تازه: مودال دوم باز می‌شود؛ بعد از ساخت همین آهنگ در آن گذاشته می‌شود.
    modal.querySelector('[data-picker-create]').addEventListener('click', () => {
        document.dispatchEvent(new CustomEvent('playlist:open', { detail: { mode: 'create', origin: 'picker' } }));
    });

    document.addEventListener('playlist:saved', async (event) => {
        const { mode, origin, data } = event.detail ?? {};
        if (origin !== 'picker' || mode !== 'create' || !data?.playlist) return;

        const url = modal.dataset.addTemplate.replace('__SLUG__', encodeURIComponent(data.playlist.slug));

        try {
            const response = await fetcher(url, { method: 'POST', headers: headers(), credentials: 'same-origin' });
            const body = await response.json().catch(() => ({}));

            if (!response.ok) {
                say(Object.values(body.errors ?? {})[0]?.[0] ?? body.message ?? modal.dataset.msgError, true);
            } else {
                say(modal.dataset.msgCreated.replace(':playlist', data.playlist.title));
            }
        } catch (error) {
            say(modal.dataset.msgError, true);
        }

        await load({ quiet: true });
    }, { signal });

    return { open, close, load };
}

if (typeof document !== 'undefined') {
    onPage('#playlist-picker', (modal, { signal }) => {
        initPlaylistPicker(modal, { signal });

        // صفحه‌ی بعدی عوض می‌شود: مودال باز (اگر باشد) بسته می‌شود.
        return { destroy: () => modal.open && modal.close() };
    });
}
