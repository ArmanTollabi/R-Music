// مودال تأیید برای فرم‌هایی که با data-confirm علامت‌گذاری شده‌اند (خروج، حذف، ...).
// این فقط تجربه‌ی کاربری است؛ دسترسی واقعی همچنان سمت سرور با Policy بررسی می‌شود.
const dialog = document.getElementById('confirm-modal');

if (dialog) {
    const title = dialog.querySelector('[data-confirm-title]');
    const message = dialog.querySelector('[data-confirm-message]');
    const accept = dialog.querySelector('[data-confirm-accept]');
    const cancel = dialog.querySelector('[data-confirm-cancel]');

    let pendingForm = null;

    document.addEventListener('submit', (event) => {
        const form = event.target;

        if (!(form instanceof HTMLFormElement) || !form.hasAttribute('data-confirm')) {
            return;
        }

        if (form.dataset.confirmed === '1') {
            return;
        }

        event.preventDefault();
        pendingForm = form;

        title.textContent = form.dataset.confirmTitle || dialog.dataset.defaultTitle;
        message.textContent = form.dataset.confirmMessage || dialog.dataset.defaultMessage;
        accept.textContent = form.dataset.confirmButton || dialog.dataset.defaultButton;

        const danger = form.dataset.confirmVariant === 'danger';
        accept.classList.toggle('btn-danger', danger);
        accept.classList.toggle('btn-primary', !danger);

        dialog.showModal();
    });

    accept.addEventListener('click', () => {
        const form = pendingForm;

        pendingForm = null;
        dialog.close();

        if (!form) {
            return;
        }

        form.dataset.confirmed = '1';
        form.requestSubmit();
        delete form.dataset.confirmed;
    });

    cancel.addEventListener('click', () => dialog.close());

    dialog.addEventListener('click', (event) => {
        if (event.target === dialog) {
            dialog.close();
        }
    });

    dialog.addEventListener('close', () => {
        pendingForm = null;
    });
}
