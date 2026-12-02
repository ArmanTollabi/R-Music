// جستجوی AJAX هدر.
// قانون: زیر ۲ حرف هیچ درخواستی ارسال نمی‌شود؛ از آخرین حرف تایپ‌شده باید ۱٫۵ ثانیه بگذرد.

export const MIN_LENGTH_DEFAULT = 2;
export const DEBOUNCE_MS = 1500;

export function initSearch(form, { debounce = DEBOUNCE_MS, fetcher = (...a) => fetch(...a) } = {}) {
    const input = form.querySelector('[data-search-input]');
    const box = form.querySelector('[data-search-results]');
    const status = form.querySelector('[data-search-status]');
    const list = form.querySelector('[data-search-list]');
    const template = form.querySelector('[data-search-template]');
    const all = form.querySelector('[data-search-all]');
    const min = Number(form.dataset.min) || MIN_LENGTH_DEFAULT;

    let timer = null;
    let controller = null;

    // state: idle | waiting (نوار ۱٫۵ ثانیه‌ای پر می‌شود) | loading (اسپینر)
    form.style.setProperty('--search-delay', `${debounce}ms`);

    const setState = (state) => {
        if (state === 'waiting') {
            // انیمیشن نوار با هر حرف تازه از اول شروع شود.
            delete form.dataset.state;
            void form.offsetWidth;
        }
        form.dataset.state = state;
    };

    const open = (isOpen) => {
        box.hidden = !isOpen;
        input.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
    };

    const cancel = () => {
        clearTimeout(timer);
        timer = null;
        controller?.abort();
        controller = null;
        setState('idle');
    };

    const nf = new Intl.NumberFormat('fa-IR', { useGrouping: false });

    // لینک «مشاهده‌ی همه‌ی نتایج» فقط وقتی سرور all_url بدهد (نتیجه‌ها بیش از ۳ تا باشند).
    const showAll = (url, total) => {
        if (!all) return;
        if (url) {
            all.href = url;
            all.textContent = (all.dataset.label || '').replace(':count', nf.format(total));
            all.hidden = false;
        } else {
            all.hidden = true;
        }
    };

    const show = (message, items = [], allUrl = null, total = 0) => {
        status.textContent = message;
        list.replaceChildren(...items);
        showAll(allUrl, total);
        open(Boolean(message) || items.length > 0);
    };

    function buildItem(result) {
        const node = template.content.firstElementChild.cloneNode(true);
        node.querySelector('[data-search-link]').href = result.url;
        node.querySelector('[data-search-title]').textContent = result.title;
        node.querySelector('[data-search-artists]').textContent = result.artists || '';
        const img = node.querySelector('[data-search-cover]');
        if (result.cover) {
            img.src = result.cover;
            img.hidden = false;
        }
        return node;
    }

    async function run(term) {
        controller = new AbortController();
        setState('loading');
        show(form.dataset.msgLoading);

        try {
            const response = await fetcher(`${form.dataset.url}?q=${encodeURIComponent(term)}`, {
                headers: { Accept: 'application/json' },
                signal: controller.signal,
            });
            if (!response.ok) throw new Error('bad status');
            const data = await response.json();
            const results = data.results || [];

            if (results.length === 0) {
                show(form.dataset.msgEmpty);
            } else {
                show('', results.map(buildItem), data.all_url, data.total);
            }
            setState('idle');
        } catch (error) {
            if (error.name === 'AbortError') return;
            show(form.dataset.msgError);
            setState('idle');
        }
    }

    input.addEventListener('input', () => {
        cancel();
        const term = input.value.trim();

        // زیر حداقل حروف: هیچ جستجویی انجام نمی‌شود و نتایج قبلی بسته می‌شوند.
        if (term.length < min) {
            show('');
            return;
        }


        setState('waiting');
        timer = setTimeout(() => run(term), debounce);
    });

    // Enter: با دست‌کم ۲ حرف به صفحه‌ی «همه‌ی نتایج» می‌رود؛ کمتر از آن هیچ اتفاقی نمی‌افتد.
    form.addEventListener('submit', (event) => {
        if (input.value.trim().length < min) {
            event.preventDefault();
            return;
        }
        cancel();
    });

    document.addEventListener('click', (event) => {
        if (!form.contains(event.target)) open(false);
    });

    input.addEventListener('focus', () => {
        if (list.children.length > 0 || status.textContent) open(true);
    });

    form.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            open(false);
            input.focus();
        }
    });

    // بعد از ناوبری PJAX: نتایج باز بسته شود.
    document.addEventListener('site:navigated', () => open(false));

    return { cancel };
}

if (typeof document !== 'undefined') {
    document.querySelectorAll('[data-search]').forEach((form) => initSearch(form));
}
