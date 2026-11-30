// پیام‌های فلش بالای صفحه. موفقیت بعد از چند ثانیه بسته می‌شود؛ با رفتن موس یا فوکوس کیبورد روی پیام، شمارش متوقف می‌شود.
// مقدار TIMEOUT باید با طول انیمیشن نوار پیشرفت در components.css (--toast-time) یکی باشد.
import { onPage } from './page.js';

const TIMEOUT = 5000;
const LEAVE_MS = 250;

const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

const dismiss = (toast) => {
    if (toast.dataset.leaving) {
        return;
    }

    toast.dataset.leaving = '1';

    if (reduceMotion) {
        toast.remove();
        return;
    }

    toast.classList.add('is-leaving');
    setTimeout(() => toast.remove(), LEAVE_MS);
};

onPage('[data-toast]', (toast) => {
    toast.querySelector('[data-toast-close]')?.addEventListener('click', () => dismiss(toast));

    if (!toast.hasAttribute('data-toast-autohide')) {
        return;
    }

    let remaining = TIMEOUT;
    let startedAt = Date.now();
    let timer = setTimeout(() => dismiss(toast), remaining);
    let paused = false;

    const pause = () => {
        if (paused) {
            return;
        }

        paused = true;
        clearTimeout(timer);
        remaining -= Date.now() - startedAt;
        toast.classList.add('is-paused');
    };

    const resume = () => {
        if (!paused) {
            return;
        }

        paused = false;
        startedAt = Date.now();
        timer = setTimeout(() => dismiss(toast), Math.max(remaining, 800));
        toast.classList.remove('is-paused');
    };

    toast.addEventListener('mouseenter', pause);
    toast.addEventListener('mouseleave', resume);
    toast.addEventListener('focusin', pause);
    toast.addEventListener('focusout', resume);
});
