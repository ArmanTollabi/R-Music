// آهنگ‌های تکی آلبوم در پنل ادمین: «اضافه کردن تکی آهنگ» یک ردیف تازه (عنوان + دو آپلود ۱۲۸ و ۳۲۰) می‌سازد،
// و هر ردیف با «حذف این آهنگ» کامل برداشته می‌شود. ردیف‌های حذف‌شده با ذخیره‌ی فرم از سرور هم پاک می‌شوند.
import { initAudioUpload } from './audio-upload';

const nf = new Intl.NumberFormat('fa-IR', { useGrouping: false });

export function initAlbumTracks(root) {
    const list = root.querySelector('[data-track-list]');
    const template = root.querySelector('template[data-track-template]');
    const addButton = root.querySelector('[data-track-add]');
    const empty = root.querySelector('[data-track-empty]');
    const status = root.querySelector('[data-track-status]');
    let next = Number(root.dataset.nextIndex || 0);

    const renumber = () => {
        [...list.querySelectorAll('[data-track-row]')].forEach((row, position) => {
            const number = row.querySelector('[data-track-number]');
            if (number) number.textContent = nf.format(position + 1);
        });
        empty.hidden = list.querySelector('[data-track-row]') !== null;
    };

    const say = (text) => {
        if (status) status.textContent = text;
    };

    const add = () => {
        const html = template.innerHTML.replaceAll('__INDEX__', String(next++));
        const holder = document.createElement('div');
        holder.innerHTML = html.trim();
        const row = holder.firstElementChild;

        list.append(row);
        row.querySelectorAll('[data-audio-upload]').forEach((upload) => initAudioUpload(upload));
        renumber();
        row.querySelector('[data-track-title]')?.focus();
        say(root.dataset.msgAdded ?? '');
    };

    addButton.addEventListener('click', add);

    list.addEventListener('click', (event) => {
        const button = event.target.closest('[data-track-remove]');
        if (!button) return;

        const row = button.closest('[data-track-row]');
        const sibling = row.nextElementSibling ?? row.previousElementSibling;
        row.remove();
        renumber();
        say(root.dataset.msgRemoved ?? '');
        (sibling?.querySelector('[data-track-title]') ?? addButton).focus();
    });

    renumber();
}

if (typeof document !== 'undefined') {
    document.querySelectorAll('[data-album-tracks]').forEach((root) => initAlbumTracks(root));
}
