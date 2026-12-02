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
    // دراپ‌داون‌ها و زیردسته‌ها با delegation کار می‌کنند، چون بعد از ناوبری PJAX محتوای منو جایگزین می‌شود.
    document.addEventListener('click', (event) => {
        const dropdownButton = event.target.closest('[data-dropdown-button]');
        if (dropdownButton && header.contains(dropdownButton)) {
            const dropdown = dropdownButton.closest('[data-dropdown]');
            const open = !dropdown.classList.contains('is-open');
            closeDropdowns(dropdown);
            dropdown.classList.toggle('is-open', open);
            dropdownButton.setAttribute('aria-expanded', open ? 'true' : 'false');
            return;
        }

        const subgroupButton = event.target.closest('[data-subgroup-button]');
        if (subgroupButton) {
            const group = subgroupButton.closest('[data-subgroup]');
            const menu = group?.querySelector('[data-subgroup-menu]');
            if (menu) {
                const open = menu.hidden;
                menu.hidden = !open;
                subgroupButton.setAttribute('aria-expanded', open ? 'true' : 'false');
                group.classList.toggle('is-open', open);
            }
            return;
        }

        if (!event.target.closest('[data-dropdown]')) closeDropdowns();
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

