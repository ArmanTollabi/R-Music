// نمایش و پنهان کردن رمز عبور با دکمه‌ی کنار فیلد.
document.addEventListener('click', (event) => {
    const button = event.target.closest('[data-password-toggle]');

    if (!button) {
        return;
    }

    const input = document.getElementById(button.getAttribute('aria-controls'));

    if (!input) {
        return;
    }

    const show = input.type === 'password';

    input.type = show ? 'text' : 'password';
    button.setAttribute('aria-pressed', String(show));
    button.setAttribute('aria-label', show ? button.dataset.labelHide : button.dataset.labelShow);
    button.querySelector('[data-icon-show]').hidden = show;
    button.querySelector('[data-icon-hide]').hidden = !show;
});
