// شمارش عددها از صفر تا مقدار واقعی. عدد نهایی همیشه داخل HTML هست؛ اگر کاربر «کاهش حرکت» را روشن کرده باشد، انیمیشن اجرا نمی‌شود.
import { onPage } from './page.js';

const formatter = new Intl.NumberFormat('fa-IR');
const DURATION = 1400;

const easeOutCubic = (t) => 1 - (1 - t) ** 3;

const animate = (element) => {
    const target = Number(element.dataset.countTo);

    if (!Number.isFinite(target)) {
        return;
    }

    let start = null;

    const frame = (now) => {
        start ??= now;

        const progress = Math.min((now - start) / DURATION, 1);

        element.textContent = formatter.format(Math.round(target * easeOutCubic(progress)));

        if (progress < 1) {
            requestAnimationFrame(frame);
        }
    };

    element.textContent = formatter.format(0);
    requestAnimationFrame(frame);
};

const reduceMotion = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;

// هر عدد وقتی در دید آمد شمارش می‌شود؛ با عوض شدن صفحه (PJAX) observer رها می‌شود.
onPage('[data-count-to]', (element) => {
    if (reduceMotion() || typeof IntersectionObserver === 'undefined') return null;

    const observer = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            if (entry.isIntersecting) {
                observer.unobserve(entry.target);
                animate(entry.target);
            }
        });
    }, { threshold: 0.4 });

    observer.observe(element);

    return { destroy: () => observer.disconnect() };
});
