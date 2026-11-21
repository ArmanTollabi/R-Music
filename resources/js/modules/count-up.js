// شمارش عددها از صفر تا مقدار واقعی. عدد نهایی همیشه داخل HTML هست؛ اگر کاربر «کاهش حرکت» را روشن کرده باشد، انیمیشن اجرا نمی‌شود.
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

const elements = document.querySelectorAll('[data-count-to]');

if (elements.length && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
    const observer = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            if (entry.isIntersecting) {
                observer.unobserve(entry.target);
                animate(entry.target);
            }
        });
    }, { threshold: 0.4 });

    elements.forEach((element) => observer.observe(element));
}
