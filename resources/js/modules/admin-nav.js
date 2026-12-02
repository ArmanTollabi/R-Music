// منوی پنل مدیریت در موبایل: دکمه‌ی همبرگری سایدبار را باز و بسته می‌کند.
const toggle = document.querySelector('[data-admin-toggle]');
const menu = document.querySelector('[data-admin-menu]');

if (toggle && menu) {
    const setOpen = (open) => {
        menu.classList.toggle('is-open', open);
        toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    };

    toggle.addEventListener('click', () => setOpen(!menu.classList.contains('is-open')));

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && menu.classList.contains('is-open')) {
            setOpen(false);
            toggle.focus();
        }
    });
}
