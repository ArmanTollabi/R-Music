// اطلاعات کاربری در داشبورد: ذخیره‌ی ایجکسی نام. خطای اعتبارسنجی کنار فیلد می‌آید و بعد از ذخیره مودال «ذخیره شد» باز می‌شود و نام در منوی بالا،
// کنار آواتار و حرف اول آواتار همین‌جا عوض می‌شود. بدون JS همان فرم عادی و ریدایرکت کار می‌کند.
import { onPage } from './page.js';

const csrf = () => document.querySelector('meta[name="csrf-token"]')?.content ?? '';

export function initProfileForm(form, { fetcher = (...args) => fetch(...args), signal } = {}) {
    const button = form.querySelector('[data-profile-save]');
    const status = form.querySelector('[data-profile-status]');

    const say = (text, isError = false) => {
        if (!status) return;
        status.textContent = text;
        status.classList.toggle('is-error', isError);
    };

    function clearErrors() {
        form.querySelectorAll('.field-error').forEach((el) => el.remove());
        form.querySelectorAll('[aria-invalid]').forEach((el) => {
            el.removeAttribute('aria-invalid');
            el.classList.remove('field--invalid');
        });
    }

    function showError(name, message) {
        const input = form.querySelector(`[name="${name}"]`);
        if (!input) return;

        const id = `${name}-error`;
        let el = form.querySelector(`#${id}`);
        if (!el) {
            el = document.createElement('p');
            el.id = id;
            el.className = 'field-error';
            input.closest('.form-group')?.appendChild(el);
        }
        el.textContent = message;
        input.setAttribute('aria-invalid', 'true');
        input.classList.add('field--invalid');
        const describedBy = new Set((input.getAttribute('aria-describedby') ?? '').split(/\s+/).filter(Boolean));
        describedBy.add(id);
        input.setAttribute('aria-describedby', [...describedBy].join(' '));
    }

    function syncName(name, initial) {
        document.querySelectorAll('.dashboard__name, .user-menu__name').forEach((el) => {
            el.textContent = name;
        });
        document.querySelectorAll('[data-user-initial]').forEach((el) => {
            el.textContent = initial;
        });
    }

    form.addEventListener(
        'submit',
        async (event) => {
            event.preventDefault();
            if (button?.disabled) return;

            clearErrors();
            say(form.dataset.msgSaving ?? '');
            if (button) button.disabled = true;

            try {
                const response = await fetcher(form.action, {
                    method: 'POST', // با _method=PUT در بدنه، مثل فرم عادی
                    headers: { 'X-CSRF-TOKEN': csrf(), Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    credentials: 'same-origin',
                    body: new FormData(form),
                });

                if (response.status === 401 || response.status === 419) {
                    window.location.reload();
                    return;
                }

                const data = await response.json().catch(() => ({}));

                if (response.status === 422) {
                    say('');
                    Object.entries(data.errors ?? {}).forEach(([name, messages]) => showError(name, messages[0]));
                    form.querySelector('[aria-invalid="true"]')?.focus();
                    return;
                }

                if (!response.ok) throw new Error('failed');

                const input = form.querySelector('[name="name"]');
                if (input && data.name) input.value = data.name;
                syncName(data.name ?? '', data.initial ?? '');
                // موفقیت: مودال اطلاعیه؛ پیام وضعیت کنار دکمه فقط برای «در حال ذخیره» و خطاهاست.
                say('');
                document.dispatchEvent(new CustomEvent('site:notice', { detail: { title: form.dataset.msgSavedTitle ?? '', message: data.message ?? '' } }));
            } catch (error) {
                say(form.dataset.msgError ?? '', true);
            } finally {
                if (button) button.disabled = false;
            }
        },
        { signal },
    );
}

onPage('[data-profile-form]', (form, { signal }) => initProfileForm(form, { signal }));
