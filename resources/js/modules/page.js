// ثبت و راه‌اندازی ماژول‌های هر صفحه. چون با ناوبری PJAX فقط <main> عوض می‌شود و صفحه از نو بارگذاری نمی‌شود،
// هر ماژولی که به المان‌های صفحه وصل می‌شود با onPage ثبت می‌شود و بعد از هر عوض‌شدن محتوا دوباره روی محتوای تازه اجرا می‌شود.
//
// onPage(selector, init): init(element, { signal }) هنگام mount صدا زده می‌شود.
//   - هر شنونده‌ای که روی document یا window گذاشته می‌شود باید { signal } بگیرد تا هنگام unmount رها شود.
//   - init می‌تواند { destroy() } برگرداند.
// mount(root) روی root و فرزندانش؛ unmount(root) قبل از برداشتن محتوای قدیمی. هر المان فقط یک‌بار mount می‌شود.
const defs = [];
const mounted = new Map();

export function onPage(selector, init) {
    defs.push({ selector, init });
}

export function mount(root = document) {
    defs.forEach(({ selector, init }) => {
        const nodes = [...root.querySelectorAll(selector)];
        if (root !== document && root.matches?.(selector)) nodes.unshift(root);

        nodes.forEach((element) => {
            if (mounted.has(element)) return;

            const controller = new AbortController();
            let instance = null;
            try {
                instance = init(element, { signal: controller.signal }) ?? null;
            } catch (error) {
                // یک ماژول خراب نباید بقیه‌ی صفحه را از کار بیندازد.
                console.error(error);
            }
            mounted.set(element, { controller, instance });
        });
    });
}

export function unmount(root = document) {
    [...mounted.entries()].forEach(([element, { controller, instance }]) => {
        if (root !== document && root !== element && !root.contains(element)) return;
        controller.abort();
        try {
            instance?.destroy?.();
        } catch (error) {
            console.error(error);
        }
        mounted.delete(element);
    });
}

/** فقط برای تست. */
export function mountedCount() {
    return mounted.size;
}
