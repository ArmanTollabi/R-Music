// آپلود ایجکسی و تکه‌تکه‌ی فایل zip/rar آلبوم (تا ۵۰۰ مگابایت) با درصد پیشرفت، لغو، تغییر و حذف.
// فایل در تکه‌های چندمگابایتی پشت‌سرهم فرستاده می‌شود (هر تکه تا ۳ بار دوباره تلاش می‌شود)؛ سرور در آخرین تکه
// فایل را می‌سازد و توکن موقت می‌دهد. مثل آپلود mp3، فایل با ذخیره‌ی فرم نهایی می‌شود.
const digits = new Intl.NumberFormat('fa-IR');
const megabytes = (bytes) => new Intl.NumberFormat('fa-IR', { minimumFractionDigits: 1, maximumFractionDigits: 1 }).format(bytes / 1048576);
const csrf = () => document.querySelector('meta[name="csrf-token"]')?.content ?? '';
const RETRIES = 3;

const newUploadId = () => {
    const bytes = new Uint8Array(16);
    (globalThis.crypto ?? window.crypto).getRandomValues(bytes);

    return [...bytes].map((b) => b.toString(16).padStart(2, '0')).join('');
};

export function initArchiveUpload(root, { createXhr = () => new XMLHttpRequest() } = {}) {
    if (root.dataset.archiveReady === '1') return;
    root.dataset.archiveReady = '1';

    const q = (selector) => root.querySelector(selector);
    const panels = root.querySelectorAll('[data-panel]');
    const input = q('[data-archive-input]');
    const token = q('[data-archive-token]');
    const remove = q('[data-archive-remove]');
    const status = q('[data-archive-status]');
    const progress = q('[data-archive-progress]');
    const percent = q('[data-archive-percent]');
    const detail = q('[data-archive-detail]');
    const uploadingName = q('[data-archive-uploading-name]');
    const name = q('[data-archive-name]');
    const size = q('[data-archive-size]');
    const form = root.closest('form');
    const messages = root.dataset;
    const chunkBytes = Number(root.dataset.chunkBytes);

    let xhr = null;
    let cancelled = false;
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

    root.querySelectorAll('[data-archive-choose]').forEach((button) => button.addEventListener('click', () => input.click()));

    const sendChunk = (url, body, onProgress) => new Promise((resolve, reject) => {
        xhr = createXhr();
        xhr.open('POST', url);
        xhr.setRequestHeader('X-CSRF-TOKEN', csrf());
        xhr.setRequestHeader('Accept', 'application/json');
        xhr.responseType = 'json';
        xhr.upload?.addEventListener('progress', (event) => event.lengthComputable && onProgress(event.loaded));
        xhr.addEventListener('load', () => {
            const data = xhr.response ?? {};
            if (xhr.status >= 200 && xhr.status < 300) resolve(data);
            // خطای اعتبارسنجی/دسترسی تلاش دوباره ندارد؛ فقط خطای شبکه و سرور.
            else reject({ fatal: xhr.status >= 400 && xhr.status < 500, data });
        });
        xhr.addEventListener('error', () => reject({ fatal: false, data: {} }));
        xhr.addEventListener('abort', () => reject({ aborted: true }));
        xhr.send(body);
    });

    const upload = async (file) => {
        const before = { state, token: token.value, remove: remove.value };
        const total = Math.max(1, Math.ceil(file.size / chunkBytes));
        const uploadId = newUploadId();
        cancelled = false;

        uploadingName.textContent = file.name;
        progress.value = 0;
        percent.textContent = `${digits.format(0)}٪`;
        detail.textContent = '';
        setStatus('');
        setState('uploading');

        const restore = (message, isError) => {
            xhr = null;
            token.value = before.token;
            remove.value = before.remove;
            setState(before.state);
            setStatus(message, isError);
        };

        const paint = (loadedBytes) => {
            const value = Math.min(100, Math.floor((loadedBytes / file.size) * 100));
            progress.value = value;
            percent.textContent = `${digits.format(value)}٪`;
            detail.textContent = `${megabytes(loadedBytes)} / ${megabytes(file.size)}`;
        };

        try {
            let result = null;

            for (let index = 0; index < total; index++) {
                if (cancelled) throw { aborted: true };
                const start = index * chunkBytes;
                const piece = file.slice(start, Math.min(file.size, start + chunkBytes));

                for (let attempt = 1; ; attempt++) {
                    const body = new FormData();
                    body.append('chunk', piece, 'chunk.part');
                    body.append('upload_id', uploadId);
                    body.append('index', String(index));
                    body.append('total', String(total));
                    body.append('name', file.name);

                    try {
                        result = await sendChunk(root.dataset.uploadUrl, body, (loaded) => paint(start + loaded));
                        break;
                    } catch (error) {
                        if (error.aborted || error.fatal || attempt >= RETRIES) throw error;
                    }
                }

                if (cancelled) throw { aborted: true };
                paint(Math.min(file.size, (index + 1) * chunkBytes));
            }

            if (!result?.complete || !result.token) throw { fatal: false, data: {} };

            xhr = null;
            token.value = result.token;
            remove.value = '';
            name.textContent = file.name;
            size.textContent = size.dataset.template.replace(':size', megabytes(file.size));
            setState('ready');
            setStatus(messages.msgReady);
        } catch (error) {
            if (error?.aborted) {
                restore(messages.msgCancelled, false);
            } else {
                const first = error?.data?.errors ? Object.values(error.data.errors)[0]?.[0] : null;
                restore(first ?? error?.data?.message ?? messages.msgFailed, true);
            }
        }
    };

    input.addEventListener('change', () => {
        const file = input.files?.[0];
        input.value = '';
        if (!file) return;

        if (!/\.(zip|rar)$/i.test(file.name)) {
            setStatus(messages.msgType, true);
            return;
        }

        if (file.size > Number(root.dataset.maxBytes)) {
            setStatus(messages.msgSize, true);
            return;
        }

        upload(file);
    });

    q('[data-archive-cancel]').addEventListener('click', () => {
        cancelled = true;
        xhr?.abort();
    });

    q('[data-archive-delete]').addEventListener('click', () => {
        token.value = '';
        remove.value = root.dataset.hasSaved === '1' ? '1' : '';
        setState('empty');
        setStatus(root.dataset.hasSaved === '1' ? messages.msgRemoved : '');
    });

    form?.addEventListener('submit', (event) => {
        if (state === 'uploading') {
            event.preventDefault();
            setStatus(messages.msgWait, true);
        }
    });
}

if (typeof document !== 'undefined') {
    document.querySelectorAll('[data-archive-upload]').forEach((root) => initArchiveUpload(root));
}
