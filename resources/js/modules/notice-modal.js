// مودال اطلاعیه (components/notice-modal.blade.php). هر ماژولی با یک رویداد آن را باز می‌کند و به این فایل وابسته نیست:
//   document.dispatchEvent(new CustomEvent('site:notice', { detail: { title: '...', message: '...' } }))
// مودال بیرون از <main> است، پس بین صفحه‌ها (PJAX) می‌ماند و فقط یک‌بار راه‌اندازی می‌شود.
const dialog = document.getElementById('notice-modal');

if (dialog) {
    const title = dialog.querySelector('[data-notice-title]');
    const message = dialog.querySelector('[data-notice-message]');

    document.addEventListener('site:notice', (event) => {
        const detail = event.detail ?? {};

        title.textContent = detail.title ?? '';
        title.hidden = !detail.title;
        message.textContent = detail.message ?? '';
        message.hidden = !detail.message;

        if (!dialog.open) dialog.showModal();
    });

    dialog.querySelector('[data-notice-close]').addEventListener('click', () => dialog.close());

    dialog.addEventListener('click', (event) => {
        if (event.target === dialog) dialog.close();
    });
}
