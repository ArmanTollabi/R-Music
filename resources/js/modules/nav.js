// منوی هدر: دراپ‌داون‌ها، زیردسته‌ها و پنل موبایل.
// بسته شدن با کلیک بیرون و کلید Esc؛ دکمه‌ها aria-expanded را به‌روز می‌کنند.

const header = document.querySelector('.site-header');


function closeDropdowns(except = null) {
    document.querySelectorAll('[data-dropdown]').forEach((dropdown) => {
        if (dropdown === except) return;
        dropdown.classList.remove('is-open');
        dropdown.querySelector('[data-dropdown-button]')?.setAttribute('aria-expanded', 'false');
    });
}

if (header) {
    // دراپ‌داون‌های اصلی
    document.querySelectorAll('[data-dropdown]').forEach((dropdown) => {
        const button = dropdown.querySelector('[data-dropdown-button]');
        button.addEventListener('click', () => {
            const open = !dropdown.classList.contains('is-open');
            closeDropdowns(dropdown);
            dropdown.classList.toggle('is-open', open);
            button.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
    });

    // زیردسته‌ها (داخل دسته‌بندی‌ها)
    document.querySelectorAll('[data-subgroup]').forEach((group) => {
        const button = group.querySelector('[data-subgroup-button]');
        const menu = group.querySelector('[data-subgroup-menu]');
        if (!button || !menu) return;

        button.addEventListener('click', () => {
            const open = menu.hidden;
            menu.hidden = !open;
            button.setAttribute('aria-expanded', open ? 'true' : 'false');
            group.classList.toggle('is-open', open);
        });
    });

    // پنل موبایل
    const toggle = header.querySelector('[data-nav-toggle]');
    const panel = header.querySelector('[data-nav-panel]');
    if (toggle && panel) {
        toggle.addEventListener('click', () => {
            const open = !panel.classList.contains('is-open');
            panel.classList.toggle('is-open', open);
            toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
    }

    document.addEventListener('click', (event) => {
        if (!event.target.closest('[data-dropdown]')) closeDropdowns();
    });

    document.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape') return;
        closeDropdowns();
        const panel = header.querySelector('[data-nav-panel]');
        const toggle = header.querySelector('[data-nav-toggle]');
        if (panel?.classList.contains('is-open')) {
            panel.classList.remove('is-open');
            toggle?.setAttribute('aria-expanded', 'false');
            toggle?.focus();
        }
    });

    // بعد از ناوبری PJAX: منوهای باز و پنل موبایل بسته شوند.
    document.addEventListener('site:navigated', () => {
        closeDropdowns();
        const panel = header.querySelector('[data-nav-panel]');
        const toggle = header.querySelector('[data-nav-toggle]');
        if (panel?.classList.contains('is-open')) {
            panel.classList.remove('is-open');
            toggle?.setAttribute('aria-expanded', 'false');
        }
    });
}

