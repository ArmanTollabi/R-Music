// انتخاب تصویر، برش توسط کاربر (Cropper.js) و آپلود ایجکسی.
// سرور فقط یک توکن برمی‌گرداند؛ فایل هنگام ذخیره‌ی فرم اصلی نهایی می‌شود.
import { onPage } from './page.js';

const MAX_BYTES = 2 * 1024 * 1024;
const TYPES = ['image/jpeg', 'image/png', 'image/webp'];

// راه‌اندازی فیلدهای انتخاب تصویر و مودال برش. هر صفحه یک مودال برش دارد؛ با PJAX برای مودال هر صفحه دوباره اجرا می‌شود.
function initImageUploads(modal) {
    const fields = document.querySelectorAll('[data-image-upload]');
    if (!fields.length) return;

    const stage = modal.querySelector('[data-crop-image]');
    const accept = modal.querySelector('[data-crop-accept]');
    const cancel = modal.querySelector('[data-crop-cancel]');
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content ?? '';

    let cropper = null;
    let active = null; // فیلدی که در حال برش است
    let objectUrl = null;

    const loadCropper = async () => {
        const [{ default: Cropper }] = await Promise.all([
            import('cropperjs'),
            import('cropperjs/dist/cropper.css'),
        ]);

        return Cropper;
    };

    const destroyCropper = () => {
        cropper?.destroy();
        cropper = null;

        if (objectUrl) {
            URL.revokeObjectURL(objectUrl);
            objectUrl = null;
        }
    };

    const ui = (root) => ({
        root,
        input: root.querySelector('[data-image-input]'),
        token: root.querySelector('[data-image-token]'),
        remove: root.querySelector('[data-image-remove]'),
        preview: root.querySelector('[data-image-preview]'),
        placeholder: root.querySelector('[data-image-placeholder]'),
        choose: root.querySelector('[data-image-choose]'),
        clear: root.querySelector('[data-image-clear]'),
        status: root.querySelector('[data-image-status]'),
    });

    const setStatus = (field, text, isError = false) => {
        field.status.textContent = text;
        field.status.classList.toggle('image-upload__status--error', isError);
    };

    // تصویر هدر (اگر وجود دارد) هم با آواتار تازه هماهنگ می‌شود.
    const syncHeaderAvatar = (url) => {
        document.querySelectorAll('[data-user-avatar]').forEach((img) => {
            if (url) img.src = url;
            img.hidden = !url;
        });
        document.querySelectorAll('[data-user-initial]').forEach((el) => {
            el.hidden = Boolean(url);
        });
    };

    // ذخیره‌ی خودکار: بعد از آپلود موقت، همان لحظه آواتار نهایی (یا حذف) می‌شود.
    const autosave = async (field, payload) => {
        setStatus(field, modal.dataset.msgUploading);
        field.root.classList.add('is-busy');
        field.choose.disabled = true;

        try {
            const response = await fetch(field.root.dataset.autosaveUrl, {
                method: 'PUT',
                body: JSON.stringify(payload),
                headers: { 'X-CSRF-TOKEN': csrf, Accept: 'application/json', 'Content-Type': 'application/json' },
                credentials: 'same-origin',
            });
            const data = await response.json().catch(() => ({}));

            if (!response.ok) {
                const message = data?.errors?.avatar_token?.[0] ?? data?.message ?? modal.dataset.msgFailed;
                setStatus(field, message, true);
                return false;
            }

            showPreview(field, data.url);
            syncHeaderAvatar(data.url);
            setStatus(field, data.message ?? '');
            return true;
        } catch {
            setStatus(field, modal.dataset.msgFailed, true);
            return false;
        } finally {
            field.root.classList.remove('is-busy');
            field.choose.disabled = false;
        }
    };

    const showPreview = (field, url) => {
        const has = Boolean(url);

        if (has) {
            field.preview.src = url;
        } else {
            field.preview.removeAttribute('src');
        }

        field.preview.hidden = !has;
        field.placeholder.hidden = has;
        field.clear.hidden = !has;
    };

    const openCropper = async (field, file) => {
        active = field;
        objectUrl = URL.createObjectURL(file);
        stage.src = objectUrl;

        modal.showModal();

        const Cropper = await loadCropper();
        const aspect = Number(field.root.dataset.aspect) || 1;

        cropper = new Cropper(stage, {
            aspectRatio: aspect,
            viewMode: 1,
            dragMode: 'move',
            autoCropArea: 1,
            background: false,
            responsive: true,
            checkOrientation: true,
        });
    };

    fields.forEach((root) => {
        const field = ui(root);

        const box = field.root.querySelector('.image-upload__preview');
        if (box) box.style.aspectRatio = String(Number(root.dataset.aspect) || 1);

        field.choose.addEventListener('click', () => field.input.click());

        field.input.addEventListener('change', () => {
            const file = field.input.files?.[0];

            field.input.value = '';

            if (!file) {
                return;
            }

            if (!TYPES.includes(file.type)) {
                setStatus(field, modal.dataset.msgType, true);
                return;
            }

            if (file.size > MAX_BYTES) {
                setStatus(field, modal.dataset.msgSize, true);
                return;
            }

            setStatus(field, '');
            openCropper(field, file);
        });

        field.clear.addEventListener('click', async () => {
            // حالت ذخیره‌ی خودکار (آواتار): حذف همان لحظه و ایجکسی انجام می‌شود.
            if (field.root.dataset.autosaveUrl) {
                await autosave(field, { remove_avatar: true });
                return;
            }

            field.token.value = '';
            field.remove.value = '1';
            showPreview(field, null);
            setStatus(field, modal.dataset.msgRemoved);
        });
    });

    const closeModal = () => {
        modal.close();
    };

    cancel.addEventListener('click', closeModal);

    modal.addEventListener('close', () => {
        destroyCropper();
        stage.removeAttribute('src');
        accept.disabled = false;
        active = null;
    });

    accept.addEventListener('click', async () => {
        if (!cropper || !active) {
            return;
        }

        const field = active;
        const size = Number(field.root.dataset.size) || 800;
        const aspect = Number(field.root.dataset.aspect) || 1;

        const canvas = cropper.getCroppedCanvas({
            maxWidth: aspect >= 1 ? size : size * aspect,
            maxHeight: aspect >= 1 ? size / aspect : size,
            fillColor: '#fff',
            imageSmoothingQuality: 'high',
        });

        accept.disabled = true;

        const blob = await new Promise((resolve) => canvas.toBlob(resolve, 'image/jpeg', 0.9));

        closeModal();

        if (!blob) {
            setStatus(field, modal.dataset.msgFailed, true);
            return;
        }

        setStatus(field, modal.dataset.msgUploading);
        field.choose.disabled = true;

        const body = new FormData();
        body.append('image', blob, 'image.jpg');

        try {
            const response = await fetch(field.root.dataset.uploadUrl, {
                method: 'POST',
                body,
                headers: { 'X-CSRF-TOKEN': csrf, Accept: 'application/json' },
                credentials: 'same-origin',
            });

            const data = await response.json().catch(() => ({}));

            if (!response.ok) {
                const message = data?.errors?.image?.[0] ?? data?.message ?? modal.dataset.msgFailed;
                setStatus(field, message, true);
                return;
            }

            if (field.root.dataset.autosaveUrl) {
                field.choose.disabled = false;
                await autosave(field, { avatar_token: data.token });
                return;
            }

            field.token.value = data.token;
            field.remove.value = '';
            showPreview(field, data.url);
            setStatus(field, modal.dataset.msgReady);
        } catch {
            setStatus(field, modal.dataset.msgFailed, true);
        } finally {
            field.choose.disabled = false;
        }
    });
}

onPage('#image-crop-modal', (modal) => {
    initImageUploads(modal);
});
