import { onPage } from './page.js';
// مودال مشترک ساخت و ویرایش پلی‌لیست (داشبورد و صفحه‌ی آهنگ).
// باز کردن: کلیک روی [data-playlist-open] (data-mode = create | edit) یا رویداد document «playlist:open».
// نتیجه: رویداد document «playlist:saved» با detail = { mode, origin, data }.
// آپلود و برش کاور را همان image-upload.js انجام می‌دهد؛ اینجا فقط توکن و نشانه‌ی حذف خوانده می‌شود.
const csrf = () => document.querySelector('meta[name="csrf-token"]')?.content ?? '';

export function initPlaylistForm(modal, { fetcher = (...a) => fetch(...a), signal } = {}) {
    const form = modal.querySelector('[data-playlist-form]');
    const heading = modal.querySelector('[data-playlist-form-title]');
    const save = modal.querySelector('[data-playlist-save]');
    const status = modal.querySelector('[data-playlist-status]');
    const title = form.querySelector('[name="title"]');
    const description = form.querySelector('[name="description"]');
    const radios = [...form.querySelectorAll('[name="visibility"]')];
    const cover = form.querySelector('[data-image-upload]');
    const token = cover?.querySelector('[data-image-token]');
    const remove = cover?.querySelector('[data-image-remove]');
    const preview = cover?.querySelector('[data-image-preview]');
    const placeholder = cover?.querySelector('[data-image-placeholder]');
    const clear = cover?.querySelector('[data-image-clear]');
    const coverStatus = cover?.querySelector('[data-image-status]');

    let mode = 'create';
    let updateUrl = null;
    let origin = null;
    let busy = false;

    const errorEl = (name) => form.querySelector(`[data-error-for="${name}"]`);

    const clearErrors = () => {
        form.querySelectorAll('[data-error-for]').forEach((el) => {
            el.hidden = true;
            el.textContent = '';
        });
        form.querySelectorAll('[aria-invalid]').forEach((el) => el.removeAttribute('aria-invalid'));
        status.textContent = '';
        status.classList.remove('like-status--error');
    };

    const showError = (name, message) => {
        const el = errorEl(name);
        if (!el) return;
        el.textContent = message;
        el.hidden = false;
        form.querySelector(`[name="${name}"]`)?.setAttribute('aria-invalid', 'true');
    };

    const setCover = (url) => {
        if (!cover) return;
        const has = Boolean(url);
        if (has) preview.src = url;
        else preview.removeAttribute('src');
        preview.hidden = !has;
        placeholder.hidden = has;
        clear.hidden = !has;
        token.value = '';
        remove.value = '';
        if (coverStatus) coverStatus.textContent = '';
    };

    const setBusy = (value) => {
        busy = value;
        save.disabled = value;
        save.textContent = value ? modal.dataset.msgSaving : mode === 'edit' ? modal.dataset.saveEdit : modal.dataset.saveCreate;
    };

    const open = (options = {}) => {
        mode = options.mode === 'edit' ? 'edit' : 'create';
        updateUrl = options.updateUrl ?? null;
        origin = options.origin ?? null;

        clearErrors();
        heading.textContent = mode === 'edit' ? modal.dataset.titleEdit : modal.dataset.titleCreate;
        title.value = options.title ?? '';
        description.value = options.description ?? '';
        const visibility = options.visibility === 'public' ? 'public' : 'private';
        radios.forEach((radio) => {
            radio.checked = radio.value === visibility;
        });
        setCover(options.coverUrl ?? null);
        setBusy(false);

        if (!modal.open) modal.showModal();
        title.focus();
    };

    const close = () => {
        if (modal.open) modal.close();
    };

    document.addEventListener('click', (event) => {
        const trigger = event.target.closest?.('[data-playlist-open]');
        if (!trigger) return;

        const d = trigger.dataset;
        open({
            mode: d.mode,
            updateUrl: d.updateUrl,
            origin: d.origin,
            title: d.title,
            description: d.description,
            visibility: d.visibility,
            coverUrl: d.coverUrl,
        });
    }, { signal });

    document.addEventListener('playlist:open', (event) => open(event.detail ?? {}), { signal });

    modal.querySelectorAll('[data-playlist-close]').forEach((button) => button.addEventListener('click', close));

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (busy) return;

        clearErrors();
        setBusy(true);

        const payload = {
            title: title.value,
            description: description.value,
            visibility: radios.find((radio) => radio.checked)?.value ?? 'private',
            cover_token: token?.value || null,
            remove_cover: remove?.value === '1',
        };

        try {
            const response = await fetcher(mode === 'edit' ? updateUrl : modal.dataset.storeUrl, {
                method: mode === 'edit' ? 'PUT' : 'POST',
                headers: { 'X-CSRF-TOKEN': csrf(), Accept: 'application/json', 'Content-Type': 'application/json' },
                credentials: 'same-origin',
                body: JSON.stringify(payload),
            });

            if (response.status === 401 || response.status === 419) {
                window.location.href = modal.dataset.loginUrl || window.location.href;
                return;
            }

            const data = await response.json().catch(() => ({}));

            if (response.status === 422) {
                const errors = data.errors ?? {};
                const names = Object.keys(errors);
                names.forEach((name) => showError(name, errors[name][0]));
                if (!names.length) {
                    status.textContent = data.message ?? modal.dataset.msgError;
                    status.classList.add('like-status--error');
                }
                form.querySelector('[aria-invalid="true"]')?.focus();
                return;
            }

            if (!response.ok) throw new Error('failed');

            close();
            document.dispatchEvent(new CustomEvent('playlist:saved', { detail: { mode, origin, data } }));
        } catch (error) {
            status.textContent = modal.dataset.msgError;
            status.classList.add('like-status--error');
        } finally {
            setBusy(false);
        }
    });

    return { open, close };
}

if (typeof document !== 'undefined') {
    onPage('#playlist-form-modal', (modal, { signal }) => {
        initPlaylistForm(modal, { signal });

        return { destroy: () => modal.open && modal.close() };
    });
}
