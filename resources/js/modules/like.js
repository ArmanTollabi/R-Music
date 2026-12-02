import { onPage } from './page.js';
// پسند و حذف پسند به‌صورت ایجکسی. بدون جاوااسکریپت، فرم‌ها همچنان با ارسال عادی کار می‌کنند.
const csrf = () => document.querySelector('meta[name="csrf-token"]')?.content ?? '';
const nf = new Intl.NumberFormat('fa-IR', { useGrouping: false });

export function initLikeForm(form, { fetcher = (...a) => fetch(...a), onLeave = (el, done) => setTimeout(done, 250) } = {}) {
    const button = form.querySelector('[data-like-button]');
    const label = form.querySelector('[data-like-label]');
    const icon = form.querySelector('[data-like-icon]');
    const scope = form.closest('[data-likes], .song-hero__like') ?? form.parentElement;
    const status = scope?.querySelector('[data-like-status]');
    const counter = scope?.querySelector('[data-like-count]');
    const removeMode = form.hasAttribute('data-like-remove');

    const say = (text, isError = false) => {
        if (!status) return;
        status.textContent = text;
        status.classList.toggle('like-status--error', isError);
    };

    const render = (liked) => {
        form.dataset.liked = liked ? '1' : '0';
        button.classList.toggle('is-liked', liked);
        button.setAttribute('aria-pressed', liked ? 'true' : 'false');
        if (label && form.dataset.labelAdd) label.textContent = liked ? form.dataset.labelRemove : form.dataset.labelAdd;
        icon?.setAttribute('fill', liked ? 'currentColor' : 'none');
        form.action = liked ? form.dataset.unlikeUrl : form.dataset.likeUrl;
    };

    form.addEventListener('submit', async (event) => {
        // فرم‌های دارای data-confirm اول مودال تأیید را می‌گیرند (confirm-modal.js)؛ بعد از تأیید دوباره با data-confirmed ارسال می‌شوند.
        if (form.hasAttribute('data-confirm') && form.dataset.confirmed !== '1') return;

        event.preventDefault();
        if (button.disabled) return;

        const liked = form.dataset.liked === '1';
        const method = liked ? 'DELETE' : 'POST';
        const url = liked ? form.dataset.unlikeUrl : form.dataset.likeUrl;

        button.disabled = true;
        say('');

        try {
            const response = await fetcher(url, {
                method,
                headers: { 'X-CSRF-TOKEN': csrf(), Accept: 'application/json' },
                credentials: 'same-origin',
            });

            if (response.status === 401 || response.status === 419) {
                if (form.dataset.loginUrl) window.location.href = form.dataset.loginUrl;
                else window.location.reload();
                return;
            }

            const data = await response.json().catch(() => ({}));
            if (!response.ok) throw new Error('failed');

            if (counter) {
                const template = counter.dataset.template || ':count';
                counter.textContent = template.replace(':count', nf.format(data.count));
            }

            say(data.message ?? '');

            if (removeMode) {
                const item = form.closest('.liked-item');
                item?.classList.add('is-leaving');
                onLeave(item, () => {
                    const list = item?.parentElement;
                    // فوکوس بعد از حذف روی دکمه‌ی آیتم بعدی/قبلی می‌ماند تا کاربر کیبورد گم نشود.
                    const neighbour = item?.nextElementSibling ?? item?.previousElementSibling;
                    item?.remove();
                    if (list && list.children.length === 0) {
                        list.hidden = true;
                        const emptyNote = document.querySelector('[data-likes-empty]');
                        emptyNote?.removeAttribute('hidden');
                        emptyNote?.setAttribute('tabindex', '-1');
                        emptyNote?.focus?.();
                    } else {
                        neighbour?.querySelector('[data-like-button]')?.focus?.();
                    }
                });
            } else {
                render(Boolean(data.liked));
            }
        } catch (error) {
            say(form.dataset.msgError ?? '', true);
        } finally {
            button.disabled = false;
        }
    });
}

if (typeof document !== 'undefined') {
    onPage('[data-like-form]', (form) => {
        initLikeForm(form);
    });
}
