// مودال «ورود لازم است» (components/login-modal.blade.php) با فرم ورود و ثبت‌نام پاپ‌آپ.
// هر ماژولی با یک رویداد آن را باز می‌کند:
//   document.dispatchEvent(new CustomEvent('site:login-required', { cancelable: true, detail: { intent: 'like' } }))
// اگر مودال در صفحه باشد رویداد را «مصرف» می‌کند (preventDefault)؛ فرستنده در غیر این صورت می‌تواند به صفحه‌ی ورود برود.
// مرحله‌ها: prompt (پیام) ← login یا register (فرم‌ها، ایجکسی). بعد از موفقیت: توکن CSRF تازه می‌شود،
// صفحه بی‌صدا با PJAX تازه می‌شود (موسیقی قطع نمی‌شود) و رویداد site:logged-in با همان intent پخش می‌شود
// تا کار نیمه‌تمام (مثلاً پسندیدن) خودکار انجام شود.
import { refreshPage } from './pjax.js';

const csrfMeta = () => document.querySelector('meta[name="csrf-token"]');

export function initLoginModal(dialog, { fetcher = (...a) => fetch(...a), refresh = refreshPage } = {}) {
    const title = dialog.querySelector('[data-login-title]');
    const message = dialog.querySelector('[data-login-message]');
    const steps = new Map([...dialog.querySelectorAll('[data-login-step]')].map((el) => [el.dataset.loginStep, el]));
    const forms = [...dialog.querySelectorAll('[data-auth-form]')];

    let intent = null;
    let busy = false;
    let promptTitle = '';

    const copy = (key) => dialog.dataset[intent ? `${intent}${key[0].toUpperCase()}${key.slice(1)}` : key] ?? dialog.dataset[key] ?? '';
    const formOf = (step) => steps.get(step);

    function showStep(step) {
        steps.forEach((el, name) => {
            el.hidden = name !== step;
        });
        title.textContent = step === 'prompt' ? promptTitle : dialog.dataset[`${step}TitleText`] || promptTitle;
        if (step !== 'prompt') {
            const first = formOf(step).querySelector('input:not([type=checkbox])');
            first?.focus();
        }
    }

    function setError(form, text, fields = {}) {
        const general = form.querySelector('[data-login-error]');
        general.textContent = text ?? '';
        general.hidden = !text;

        form.querySelectorAll('[data-field-error]').forEach((el) => {
            const msg = fields[el.dataset.fieldError] ?? '';
            el.textContent = msg;
            el.hidden = !msg;
        });

        form.querySelectorAll('input:not([type=checkbox])').forEach((input) => {
            const invalid = Boolean(text) || Boolean(fields[input.name]);
            input.toggleAttribute('aria-invalid', invalid);
            input.classList.toggle('field--invalid', invalid);
        });
    }

    function reset() {
        forms.forEach((form) => {
            form.reset();
            setError(form, '');
        });
        showStep('prompt');
    }

    const onRequired = (event) => {
        intent = event.detail?.intent ?? null;
        promptTitle = event.detail?.title ?? copy('title');
        message.textContent = event.detail?.message ?? copy('message');
        reset();
        // step: 'login' | 'register' برای بازکردن مستقیم فرم (دکمه‌های هدر/فوتر)؛ بدون آن، اول پیام نشان داده می‌شود.
        if (event.detail?.step === 'login' || event.detail?.step === 'register') showStep(event.detail.step);
        if (!dialog.open) dialog.showModal();
        event.preventDefault();
    };

    /** لینک‌های ورود و ثبت‌نام سایت (data-auth-open) به‌جای رفتن به صفحه‌ی دیگر، همین مودال را باز می‌کنند؛ href برای بدون‌جاوااسکریپت می‌ماند. */
    const onOpenClick = (event) => {
        if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
        const link = event.target.closest?.('[data-auth-open]');
        if (!link) return;

        const request = new CustomEvent('site:login-required', {
            cancelable: true,
            detail: { step: link.dataset.authOpen, intent: link.dataset.authIntent || null },
        });
        if (!document.dispatchEvent(request)) event.preventDefault();
    };

    async function onSubmit(event) {
        event.preventDefault();
        const form = event.currentTarget;
        const kind = form.dataset.loginStep;
        const submit = form.querySelector('[data-login-submit]');
        if (busy) return;

        const empty = [...form.querySelectorAll('input[required]')].find((input) => !input.value.trim());
        if (empty) {
            setError(form, dialog.dataset.msgRequired || dialog.dataset.msgError);
            empty.focus();
            return;
        }

        busy = true;
        submit.disabled = true;
        setError(form, '');

        try {
            const response = await fetcher(dialog.dataset[`${kind}Action`], {
                method: 'POST',
                body: new FormData(form),
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': csrfMeta()?.content ?? '',
                },
                credentials: 'same-origin',
            });

            const type = response.headers?.get?.('content-type') ?? '';
            const data = type.includes('json') ? await response.json().catch(() => ({})) : null;

            if (response.status === 422) {
                const errors = data?.errors ?? {};
                const first = (name) => errors[name]?.[0];
                if (kind === 'login') {
                    // ورود: یک پیام کلی (ایمیل یا رمز اشتباه، یا محدودیت تعداد تلاش).
                    setError(form, first('email') ?? data?.message ?? dialog.dataset.msgError);
                } else {
                    setError(form, '', { name: first('name'), email: first('email'), password: first('password') });
                    form.querySelector('[aria-invalid]')?.focus();
                }
                form.querySelectorAll('input[type=password]').forEach((input) => {
                    input.value = '';
                });
                return;
            }

            // پاسخ غیر JSON با وضعیت موفق: کاربر همین حالا وارد شده است (مثلاً در تب دیگر) و سرور به صفحه‌ی خانه فرستاده.
            if (!response.ok || (data && data.ok !== true)) throw new Error('failed');

            if (data?.csrf && csrfMeta()) csrfMeta().content = data.csrf;

            const done = intent;
            dialog.close();
            await refresh();
            // مودال فقط برای مهمان لازم بود.
            dialog.remove();
            document.dispatchEvent(new CustomEvent('site:logged-in', { detail: { intent: done } }));
        } catch (error) {
            setError(form, dialog.dataset.msgError);
        } finally {
            busy = false;
            submit.disabled = false;
        }
    }

    document.addEventListener('site:login-required', onRequired);
    document.addEventListener('click', onOpenClick);
    forms.forEach((form) => form.addEventListener('submit', onSubmit));
    dialog.querySelector('[data-login-open]').addEventListener('click', () => showStep('login'));
    dialog.querySelectorAll('[data-auth-goto]').forEach((button) => button.addEventListener('click', () => showStep(button.dataset.authGoto)));
    dialog.querySelectorAll('[data-login-back]').forEach((button) => button.addEventListener('click', () => {
        forms.forEach((form) => setError(form, ''));
        showStep('prompt');
    }));
    dialog.querySelectorAll('[data-login-close]').forEach((button) => button.addEventListener('click', () => dialog.close()));
    dialog.addEventListener('click', (event) => {
        if (event.target === dialog) dialog.close();
    });
    dialog.addEventListener('close', () => {
        intent = null;
        reset();
    });

    return {
        destroy() {
            document.removeEventListener('site:login-required', onRequired);
            document.removeEventListener('click', onOpenClick);
        },
    };
}

if (typeof document !== 'undefined') {
    const dialog = document.getElementById('login-modal');
    if (dialog) initLoginModal(dialog);
}
