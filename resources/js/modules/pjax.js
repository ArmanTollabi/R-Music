// ناوبری PJAX سبک برای صفحه‌های عمومی: با کلیک روی لینک داخلی، صفحه از نو بارگذاری نمی‌شود؛
// فقط <main> (و عنوان، متاها، پیام‌های فلش و لینک فعال منو) عوض می‌شود. نوار پخش و <audio> بیرون از <main> می‌مانند،
// پس موسیقی هنگام گشتن در سایت قطع نمی‌شود.
//
// هر جا مطمئن نباشیم، ناوبری عادی مرورگر انجام می‌شود (نه خطا، نه صفحه‌ی نیمه‌کاره):
//   - لینک‌های خارجی، دانلود/استریم، target، کلید Ctrl/⌘/Shift، کلیک غیر چپ، data-no-pjax
//   - مسیرهای ادمین، ورود/ثبت‌نام/خروج و فرم‌ها (فقط لینک‌ها)
//   - پاسخ غیر ۲xx، غیر HTML، یا صفحه‌ای که نشانگر <meta name="site-pjax" content="1"> ندارد
//   - اگر صفحه‌ی مقصد فایل CSS/JS دارد که صفحه‌ی فعلی ندارد (نسخه‌ی تازه‌ی سایت). فایل اضافه‌ای که فقط در صفحه‌ی فعلی هست
//     (مثلاً چیزی که افزونه‌ی مرورگر یا بارگذاری تنبل اضافه کرده) مانع نیست.
//   - هر ناوبری کامل یک هشدار با دلیلش در کنسول می‌نویسد: [pjax] full reload: <reason>
//   - خطای شبکه یا پاسخ ۵xx یک بار دوباره تلاش می‌شود (مثلاً اولین درخواستِ کندِ سرور تازه‌روشن‌شده) تا موسیقی بی‌دلیل قطع نشود.
//
// اگر پاسخ دیر برسد (بیشتر از skeletonDelay)، محتوا با اسکلتِ مخصوصِ همان نوع صفحه (skeleton-map.js؛ قالب‌های #skeleton-* در layout) جایگزین می‌شود.
// فعال‌سازی در app.js است (فقط روی صفحه‌هایی که نشانگر site-pjax=1 دارند)؛ خاموش کردن کامل: همان یک بلوک را از app.js بردارید.
import { mount, unmount } from './page.js';
import { DEFAULT_SKELETON, skeletonTemplateId } from './skeleton-map.js';

export const EXCLUDED_PREFIXES = ['/admin', '/login', '/register', '/logout', '/forgot-password', '/reset-password', '/email', '/storage', '/up'];
const EXCLUDED_PATTERN = /\/(download|stream)(\/|$)/;
const FILE_EXTENSION = /\.[a-z0-9]{2,5}$/i;
const ASSET_SELECTOR = 'link[rel="stylesheet"][href], script[src]';

export function isEligibleUrl(url, origin) {
    if (url.origin !== origin) return false;
    if (url.protocol !== 'http:' && url.protocol !== 'https:') return false;

    const path = url.pathname;
    if (EXCLUDED_PREFIXES.some((prefix) => path === prefix || path.startsWith(`${prefix}/`))) return false;
    if (EXCLUDED_PATTERN.test(path)) return false;
    if (FILE_EXTENSION.test(path)) return false;

    return true;
}

const assetList = (doc) => [...doc.querySelectorAll(ASSET_SELECTOR)].map((el) => el.getAttribute('href') ?? el.getAttribute('src'));

/** همه‌ی فایل‌های صفحه‌ی مقصد باید در صفحه‌ی فعلی هم باشند؛ اضافه‌های صفحه‌ی فعلی مهم نیستند. فایل‌های کم را برمی‌گرداند. */
export function missingAssets(next, live) {
    const have = new Set(assetList(live));
    return assetList(next).filter((asset) => !have.has(asset));
}

/** تلاش دوباره فقط یک بار و با فاصله‌ی کوتاه. */
export const RETRY_DELAY = 400;

let active = null;

/** رفتن به یک آدرس بدون بارگذاری کامل (برای کدهایی که بعد از یک درخواست ایجکسی صفحه را عوض می‌کنند). بدون PJAX، ناوبری عادی. */
export function visit(href, options = {}) {
    const url = new URL(href, window.location.href);
    if (active && isEligibleUrl(url, window.location.origin)) return active.navigate(url, options);
    window.location.assign(url.href);
}

/**
 * صفحه‌ی فعلی را بی‌صدا دوباره می‌گیرد و محتوای آن، هدر و فوتر را عوض می‌کند (مثلاً بعد از ورود از پاپ‌آپ)؛
 * بدون اسکلت، بدون ورودی تازه در تاریخچه و بدون پریدن اسکرول؛ نوار پخش و موسیقی دست‌نخورده می‌مانند.
 * بدون PJAX، صفحه یک‌بار کامل بارگذاری می‌شود.
 */
export function refreshPage() {
    const url = new URL(window.location.href);
    if (active && isEligibleUrl(url, window.location.origin)) return active.navigate(url, { push: false, refresh: true, scrollY: window.scrollY });
    window.location.reload();
    return undefined;
}

/** مدت انتظار پیش از نمایش اسکلت (میلی‌ثانیه)؛ بارگذاری‌های سریع اصلاً اسکلت نمی‌بینند. */
export const SKELETON_DELAY = 180;

export function initPjax({ win = window, doc = document, fetcher = (...args) => fetch(...args), skeletonDelay = SKELETON_DELAY, retryDelay = RETRY_DELAY } = {}) {
    if (!win.history?.pushState || typeof win.DOMParser === 'undefined' || typeof win.AbortController === 'undefined') return null;

    const root = doc.documentElement;
    const key = (url) => url.pathname + url.search;

    let currentKey = key(new URL(win.location.href));
    let controller = null;
    let skeletonTimer = null;
    let skeletonShown = false;
    // جای اسکرول صفحه‌ای که ترکش می‌کنیم؛ پیش از نمایش اسکلت (که اسکرول را بالا می‌برد) ذخیره می‌شود.
    let leftScrollY = null;

    const enabled = (document_ = doc) => document_.querySelector('meta[name="site-pjax"]')?.getAttribute('content') === '1';
    const mainOf = (document_ = doc) => document_.getElementById('main');

    if ('scrollRestoration' in win.history) win.history.scrollRestoration = 'manual';
    win.history.replaceState({ ...(win.history.state ?? {}), pjax: true }, '');

    const hardNavigate = (url, reason = 'unknown') => {
        win.console?.warn?.(`[pjax] full reload: ${reason}`, url.href ?? url);
        win.location.assign(url.href ?? url);
    };

    const wait = (ms) => new Promise((resolve) => win.setTimeout(resolve, ms));

    /** صفحه را می‌گیرد؛ خطای شبکه یا ۵xx را یک بار دوباره امتحان می‌کند. لغو (AbortError) هرگز تلاش دوباره ندارد. */
    async function fetchPage(url, signal) {
        const request = () => fetcher(url.href, {
            headers: { Accept: 'text/html', 'X-Requested-With': 'pjax' },
            credentials: 'same-origin',
            signal,
        });

        try {
            const response = await request();
            if (response.status < 500) return response;
        } catch (error) {
            if (error?.name === 'AbortError') throw error;
        }

        await wait(retryDelay);
        if (signal.aborted) throw new win.DOMException('Aborted', 'AbortError');

        return request();
    }

    function syncHead(next) {
        doc.title = next.title;

        const copyContent = (selector) => {
            const from = next.querySelector(selector);
            const to = doc.querySelector(selector);
            if (from && to) to.setAttribute('content', from.getAttribute('content') ?? '');
        };
        copyContent('meta[name="description"]');
        copyContent('meta[name="robots"]');
        copyContent('meta[name="csrf-token"]');

        const canonical = next.querySelector('link[rel="canonical"]');
        const liveCanonical = doc.querySelector('link[rel="canonical"]');
        if (canonical && liveCanonical) liveCanonical.setAttribute('href', canonical.getAttribute('href') ?? '');

        // og:* و داده‌ی ساخت‌یافته هر صفحه فرق دارد؛ کامل جایگزین می‌شوند.
        doc.head.querySelectorAll('meta[property^="og:"], script[type="application/ld+json"]').forEach((el) => el.remove());
        next.head.querySelectorAll('meta[property^="og:"], script[type="application/ld+json"]').forEach((el) => doc.head.appendChild(doc.importNode(el, true)));
    }

    function syncToasts(next) {
        doc.querySelectorAll('.toasts').forEach((el) => {
            unmount(el);
            el.remove();
        });

        const toasts = next.querySelector('.toasts');
        if (!toasts) return;

        const node = doc.importNode(toasts, true);
        doc.body.insertBefore(node, doc.querySelector('.site-header') ?? mainOf());
        mount(node);
    }

    // منوی هدر کامل از صفحه‌ی تازه جایگزین می‌شود: حالت فعال (خانه، دسته و زیردسته، خواننده) و حتی مورد فعالی که در
    // فهرست کشویی فعلی نبود درست می‌آید. رفتار منوها در nav.js با delegation است، پس با جایگزینی از کار نمی‌افتد.
    // بعد از ورود/تغییر حساب: دکمه‌های ورود هدر و ستون حساب فوتر هم باید تازه شوند (فقط در حالت refresh).
    function syncChrome(next) {
        ['.site-header__actions', '.site-footer'].forEach((selector) => {
            const live = doc.querySelector(selector);
            const fresh = next.querySelector(selector);
            if (live && fresh) live.innerHTML = fresh.innerHTML;
        });
    }

    function syncNav(next) {
        const nav = doc.querySelector('.site-header .site-nav');
        const nextNav = next.querySelector('.site-header .site-nav');
        if (nav && nextNav) nav.innerHTML = nextNav.innerHTML;
    }

    /**
     * اسکلت را نشان می‌دهد. داخل داشبورد فقط بخش محتوا اسکلت می‌شود تا منوی کناری نپرد؛ جاهای دیگر کل <main>.
     */
    function showSkeleton(url) {
        const main = mainOf();
        if (!main || skeletonShown) return;

        const panel = url.pathname.startsWith('/dashboard') ? main.querySelector('.dashboard__main') : null;
        // هر نوع صفحه قالب خودش را دارد (skeleton-map.js)؛ اگر قالبش در صفحه نبود، پیش‌فرض.
        const template = doc.getElementById(panel ? 'skeleton-panel' : skeletonTemplateId(url.pathname)) ?? doc.getElementById(DEFAULT_SKELETON);
        if (!template) return;

        const host = panel ?? main;
        unmount(host);
        host.replaceChildren(template.content.cloneNode(true));
        host.setAttribute('aria-busy', 'true');
        skeletonShown = true;
        win.scrollTo(0, 0);
    }

    function clearSkeletonTimer() {
        if (skeletonTimer !== null) win.clearTimeout(skeletonTimer);
        skeletonTimer = null;
    }

    function scrollAfter(url, { push, scrollY }) {
        if (!push) {
            win.scrollTo(0, scrollY ?? 0);
            return;
        }

        const target = url.hash ? doc.getElementById(decodeURIComponent(url.hash.slice(1))) : null;
        if (target) target.scrollIntoView();
        else win.scrollTo(0, 0);
    }

    async function navigate(url, { push = true, scrollY = 0, refresh = false } = {}) {
        controller?.abort();
        controller = new win.AbortController();
        const { signal } = controller;

        root.classList.add('pjax-loading');

        if (!skeletonShown) leftScrollY = win.scrollY;
        clearSkeletonTimer();
        if (!refresh) skeletonTimer = win.setTimeout(() => showSkeleton(url), skeletonDelay);

        try {
            const response = await fetchPage(url, signal);

            const finalUrl = new URL(response.url || url.href, win.location.href);
            const type = response.headers?.get?.('content-type') ?? '';

            if (!response.ok || !type.includes('text/html') || !isEligibleUrl(finalUrl, win.location.origin)) {
                hardNavigate(url, `response ${response.status} ${type || 'no content-type'} -> ${finalUrl.pathname}`);
                return;
            }

            const next = new win.DOMParser().parseFromString(await response.text(), 'text/html');
            const nextMain = mainOf(next);

            const missing = nextMain ? missingAssets(next, doc) : [];

            if (!enabled(next) || !nextMain || missing.length > 0) {
                const why = !nextMain ? 'no #main in response' : !enabled(next) ? 'target page has no site-pjax marker' : `target needs assets this page lacks: ${missing.join(', ')}`;
                hardNavigate(url, why);
                return;
            }

            const main = mainOf();
            clearSkeletonTimer();

            // جای اسکرول صفحه‌ی فعلی برای دکمه‌ی «بازگشت» (نه جایی که اسکلت ما را به آن برده).
            win.history.replaceState({ ...(win.history.state ?? {}), pjax: true, scrollY: leftScrollY ?? win.scrollY }, '');

            doc.dispatchEvent(new win.CustomEvent('site:before-swap', { detail: { url: finalUrl.href } }));
            unmount(main);

            if (push) win.history.pushState({ pjax: true }, '', finalUrl.href);
            currentKey = key(finalUrl);

            syncHead(next);
            main.innerHTML = nextMain.innerHTML;
            main.removeAttribute('aria-busy');
            skeletonShown = false;
            leftScrollY = null;
            syncToasts(next);
            syncNav(next);
            if (refresh) syncChrome(next);
            mount(main);

            if (refresh) {
                win.scrollTo(0, scrollY ?? 0);
            } else {
                scrollAfter(finalUrl, { push, scrollY });
                main.setAttribute('tabindex', '-1');
                main.focus({ preventScroll: true });
            }

            doc.dispatchEvent(new win.CustomEvent('site:navigated', { detail: { url: finalUrl.href, refresh } }));
        } catch (error) {
            if (error?.name === 'AbortError') return;
            hardNavigate(url, `error: ${error?.message ?? error}`);
        } finally {
            if (controller?.signal === signal) {
                controller = null;
                clearSkeletonTimer();
                root.classList.remove('pjax-loading');
            }
        }
    }

    function onClick(event) {
        if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
        if (!enabled()) return;

        const anchor = event.target.closest?.('a[href]');
        if (!anchor) return;
        if ((anchor.target && anchor.target !== '_self') || anchor.hasAttribute('download') || anchor.hasAttribute('data-no-pjax')) return;
        if ((anchor.getAttribute('rel') ?? '').split(/\s+/).includes('external')) return;

        let url;
        try {
            url = new URL(anchor.href, win.location.href);
        } catch {
            return;
        }

        if (!isEligibleUrl(url, win.location.origin)) return;

        // فقط پرش به # در همین صفحه: کار خود مرورگر است.
        if (key(url) === currentKey && url.hash) return;

        event.preventDefault();
        navigate(url);
    }

    function onPopState(event) {
        const url = new URL(win.location.href);
        // تغییر فقط در hash را مرورگر خودش انجام می‌دهد.
        if (key(url) === currentKey) return;

        if (!enabled() || !isEligibleUrl(url, win.location.origin)) {
            hardNavigate(url, 'popstate to a page without pjax');
            return;
        }

        navigate(url, { push: false, scrollY: event.state?.scrollY ?? 0 });
    }

    doc.addEventListener('click', onClick);
    win.addEventListener('popstate', onPopState);

    const api = {
        navigate,
        destroy() {
            if (active === api) active = null;
            doc.removeEventListener('click', onClick);
            win.removeEventListener('popstate', onPopState);
            controller?.abort();
        },
    };

    active = api;
    return api;
}
