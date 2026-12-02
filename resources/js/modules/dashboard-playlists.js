// «پلی‌لیست‌های من»: به‌روزرسانی صفحه بعد از ساخت/ویرایش، حذف پلی‌لیست و برداشتن آهنگ؛ همه ایجکسی.
// حذف‌ها فرم data-confirm هستند: اول مودال تأیید (confirm-modal.js) و بعد این فایل درخواست را می‌فرستد.
import { onPage } from './page.js';
import { visit } from './pjax.js';

const csrf = () => document.querySelector('meta[name="csrf-token"]')?.content ?? '';
const nf = new Intl.NumberFormat('fa-IR', { useGrouping: false });
const toEnglish = (text) => text.replace(/[۰-۹]/g, (d) => '۰۱۲۳۴۵۶۷۸۹'.indexOf(d));

export function initDashboardPlaylists(root, { fetcher = (...a) => fetch(...a), signal } = {}) {
    const page = root.dataset.page;
    const grid = root.querySelector('[data-playlists-grid]');
    const empty = root.querySelector('[data-playlists-empty]');
    const meta = root.querySelector('[data-playlists-meta]');
    const status = root.querySelector('[data-playlists-status]');

    const say = (text, isError = false) => {
        if (!status) return;
        status.textContent = text;
        status.classList.toggle('like-status--error', isError);
    };

    const toNode = (html) => {
        const holder = document.createElement('template');
        holder.innerHTML = (html ?? '').trim();
        return holder.content.firstElementChild;
    };

    const syncMeta = () => {
        if (!grid) return;
        const count = grid.children.length;
        grid.hidden = count === 0;
        if (empty) empty.hidden = count !== 0;
        if (meta) meta.textContent = meta.textContent.replace(/[۰-۹]+/, nf.format(count));
    };

    // --- بعد از ساخت/ویرایش در مودال ---
    document.addEventListener('playlist:saved', (event) => {
        const { mode, origin, data } = event.detail ?? {};
        if (origin) return; // ساخت از مودال «افزودن به پلی‌لیست» (صفحه‌ی آهنگ) به این صفحه ربطی ندارد.

        const playlist = data?.playlist;
        if (!playlist) return;

        if (mode === 'create' && grid) {
            const node = toNode(data.card);
            if (node) grid.prepend(node);
            syncMeta();
        }

        if (mode === 'edit') {
            const current = root.querySelector(`[data-playlist-card="${playlist.id}"]`);
            const node = toNode(data.card);
            if (current && node) current.replaceWith(node);

            const head = root.querySelector(`[data-playlist-head="${playlist.id}"]`);
            if (head) {
                head.querySelector('[data-playlist-title]').textContent = playlist.title;
                const desc = head.querySelector('[data-playlist-description]');
                desc.textContent = playlist.description ?? '';
                desc.hidden = !playlist.description;
                const badge = head.querySelector('[data-playlist-visibility]');
                badge.textContent = playlist.visibility_label;
                badge.className = `badge-pill badge-pill--${playlist.visibility}`;
                const holder = head.querySelector('[data-playlist-cover]');
                const img = holder.querySelector('[data-playlist-cover-img]');
                const emptyCover = holder.querySelector('[data-playlist-cover-empty]');
                if (playlist.cover_url) {
                    if (img) {
                        img.src = playlist.cover_url;
                    } else {
                        const created = document.createElement('img');
                        created.setAttribute('data-playlist-cover-img', '');
                        created.alt = '';
                        created.src = playlist.cover_url;
                        holder.prepend(created);
                    }
                    emptyCover?.setAttribute('hidden', '');
                } else {
                    img?.remove();
                    emptyCover?.removeAttribute('hidden');
                }
                const opener = head.querySelector('[data-playlist-open]');
                if (opener) {
                    opener.dataset.title = playlist.title;
                    opener.dataset.description = playlist.description ?? '';
                    opener.dataset.visibility = playlist.visibility;
                    opener.dataset.coverUrl = playlist.cover_url ?? '';
                }
                document.title = document.title.replace(/^.*?(?= \||$)/, playlist.title);
            }
        }

        say(data.message ?? '');
    }, { signal });

    // --- حذف پلی‌لیست و برداشتن آهنگ ---
    root.addEventListener('submit', async (event) => {
        const form = event.target.closest?.('[data-playlist-delete-form], [data-playlist-song-remove]');
        if (!form) return;
        if (form.hasAttribute('data-confirm') && form.dataset.confirmed !== '1') return;

        event.preventDefault();
        const isSong = form.hasAttribute('data-playlist-song-remove');

        try {
            const response = await fetcher(form.action, {
                method: 'DELETE',
                headers: { 'X-CSRF-TOKEN': csrf(), Accept: 'application/json' },
                credentials: 'same-origin',
            });

            if (response.status === 401 || response.status === 419) {
                window.location.reload();
                return;
            }

            if (!response.ok) throw new Error('failed');

            const data = await response.json().catch(() => ({}));

            if (isSong) {
                // صف پلی‌لیست‌خوان از روی صفحه ساخته شده؛ با برداشتن آهنگ، صفحه تازه می‌شود تا آهنگ حذف‌شده پخش نشود.
                if (root.querySelector('[data-playlist-player]')) {
                    visit(window.location.href, { push: false, scrollY: window.scrollY });
                    return;
                }

                form.closest('[data-playlist-song]')?.remove();
                const left = root.querySelectorAll('[data-playlist-song]').length;
                root.querySelector('[data-playlist-songs-empty]')?.toggleAttribute('hidden', left !== 0);
                root.querySelectorAll('[data-playlist-songs-count]').forEach((el) => {
                    el.textContent = el.textContent.replace(/[۰-۹]+/, nf.format(Number(data.count ?? left)));
                });
            } else if (page === 'show' && data.redirect) {
                visit(data.redirect);
                return;
            } else {
                form.closest('[data-playlist-card]')?.remove();
                syncMeta();
            }

            say(data.message ?? root.dataset.msgDeleted ?? '');
        } catch (error) {
            say(root.dataset.msgError ?? '', true);
        }
    });
}

onPage('[data-playlists-root]', (root, { signal }) => initDashboardPlaylists(root, { signal }));
