// آپلود ایجکسی فایل صوتی با درصد پیشرفت، لغو، تغییر و حذف.
// از XMLHttpRequest استفاده می‌شود چون fetch رویداد پیشرفت آپلود ندارد. سرور فقط یک توکن برمی‌گرداند؛
// فایل هنگام ذخیره‌ی فرم آهنگ نهایی می‌شود.
const digits = new Intl.NumberFormat('fa-IR');
const megabytes = (bytes) => new Intl.NumberFormat('fa-IR', { minimumFractionDigits: 1, maximumFractionDigits: 1 }).format(bytes / 1048576);

const csrf = document.querySelector('meta[name="csrf-token"]')?.content ?? '';

export function initAudioUpload(root) {
    if (root.dataset.audioReady === '1') return;
    root.dataset.audioReady = '1';

    const q = (selector) => root.querySelector(selector);
    const panels = root.querySelectorAll('[data-panel]');

    const input = q('[data-audio-input]');
    const token = q('[data-audio-token]');
    const remove = q('[data-audio-remove]');
    const status = q('[data-audio-status]');
    const progress = q('[data-audio-progress]');
    const percent = q('[data-audio-percent]');
    const uploadingName = q('[data-audio-uploading-name]');
    const name = q('[data-audio-name]');
    const size = q('[data-audio-size]');
    const player = q('[data-audio-player]');
    const form = root.closest('form');

    const messages = root.dataset;

    let xhr = null;
    let state = [...panels].find((panel) => !panel.hidden)?.dataset.panel ?? 'empty';

    const setState = (next) => {
        state = next;
        panels.forEach((panel) => {
            panel.hidden = panel.dataset.panel !== next;
        });
    };

    const setStatus = (text, isError = false) => {
        status.textContent = text;
        status.classList.toggle('image-upload__status--error', isError);
    };

    const stopPlayer = () => {
        player.pause();
    };

    root.querySelectorAll('[data-audio-choose]').forEach((button) => {
        button.addEventListener('click', () => input.click());
    });

    const upload = (file) => {
        const before = { state, token: token.value, remove: remove.value };

        uploadingName.textContent = file.name;
        progress.value = 0;
        percent.textContent = `${digits.format(0)}٪`;
        setStatus('');
        stopPlayer();
        setState('uploading');

        const body = new FormData();
        body.append('audio', file);

        xhr = new XMLHttpRequest();
        xhr.open('POST', root.dataset.uploadUrl);
        xhr.setRequestHeader('X-CSRF-TOKEN', csrf);
        xhr.setRequestHeader('Accept', 'application/json');
        xhr.responseType = 'json';

        const restore = (message, isError) => {
            xhr = null;
            token.value = before.token;
            remove.value = before.remove;
            setState(before.state);
            setStatus(message, isError);
        };

        xhr.upload.addEventListener('progress', (event) => {
            if (!event.lengthComputable) {
                return;
            }

            const value = Math.min(100, Math.floor((event.loaded / event.total) * 100));

            progress.value = value;
            percent.textContent = `${digits.format(value)}٪`;
        });

        xhr.addEventListener('load', () => {
            const data = xhr.response ?? {};

            if (xhr.status >= 200 && xhr.status < 300 && data.token) {
                xhr = null;
                token.value = data.token;
                remove.value = '';
                name.textContent = file.name;
                size.textContent = size.dataset.template.replace(':size', megabytes(file.size));
                player.src = data.url;
                player.load();
                setState('ready');
                setStatus(messages.msgReady);

                return;
            }

            restore(data?.errors?.audio?.[0] ?? data?.message ?? messages.msgFailed, true);
        });

        xhr.addEventListener('error', () => restore(messages.msgFailed, true));
        xhr.addEventListener('abort', () => restore(messages.msgCancelled, false));

        xhr.send(body);
    };

    input.addEventListener('change', () => {
        const file = input.files?.[0];

        input.value = '';

        if (!file) {
            return;
        }

        const isMp3 = file.type === 'audio/mpeg' || file.name.toLowerCase().endsWith('.mp3');

        if (!isMp3) {
            setStatus(messages.msgType, true);
            return;
        }

        if (file.size > Number(root.dataset.maxBytes)) {
            setStatus(messages.msgSize, true);
            return;
        }

        upload(file);
    });

    q('[data-audio-cancel]').addEventListener('click', () => xhr?.abort());

    q('[data-audio-delete]').addEventListener('click', () => {
        stopPlayer();
        player.removeAttribute('src');
        player.load();
        token.value = '';
        remove.value = root.dataset.hasSaved === '1' ? '1' : '';
        setState('empty');
        setStatus(root.dataset.hasSaved === '1' ? messages.msgRemoved : '');
    });

    // تا پایان آپلود، ارسال فرم ممکن نیست؛ وگرنه فایل ناقص ثبت می‌شود.
    form?.addEventListener('submit', (event) => {
        if (xhr) {
            event.preventDefault();
            setStatus(messages.msgWait, true);
        }
    });
}

if (typeof document !== 'undefined') {
    document.querySelectorAll('[data-audio-upload]').forEach(initAudioUpload);
}
