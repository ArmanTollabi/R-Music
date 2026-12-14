// صفحه‌ی آمار سایت (پنل مدیریت): نمودارها، شاخص‌ها و عوض‌کردن بازه بدون بارگذاری دوباره.
// داده همیشه از سرور می‌آید (data-initial و endpoint admin/stats/data)؛ این فایل فقط رسم می‌کند و هیچ عددی نمی‌سازد.
// نمودارها SVG اختصاصی‌اند (modules/charts/*): ارقام و رنگ‌ها از خود سایت، بدون کتابخانه‌ی خارجی.
import { onPage } from './page.js';
import { renderDonut } from './charts/donut.js';
import { createLineChart } from './charts/line-chart.js';
import { renderSparkline } from './charts/sparkline.js';
import { createContentView } from './stats-content.js';
import { createTrafficView } from './stats-traffic.js';
import { createLivePoll, createLiveView } from './stats-live.js';

const nf = new Intl.NumberFormat('fa-IR');
const formatNumber = (value) => nf.format(value);

export function initStats(root, { fetcher = (...a) => fetch(...a) } = {}) {
    const rangeButtons = [...root.querySelectorAll('[data-stats-range] [data-days]')];
    const rangeLabel = root.querySelector('[data-stats-range-label]');
    const updated = root.querySelector('[data-stats-updated]');
    const insightsList = root.querySelector('[data-stats-insights]');
    const legend = root.querySelector('[data-stats-legend]');
    const tableHost = root.querySelector('[data-stats-table]');
    const donutHost = root.querySelector('[data-stats-donut]');
    const donutLegend = root.querySelector('[data-stats-donut-legend]');
    const errorBox = root.querySelector('[data-stats-error]');
    const chartHost = root.querySelector('[data-stats-chart]');

    const chart = chartHost ? createLineChart(chartHost, { format: formatNumber }) : null;
    const contentRoot = root.querySelector('[data-stats-content]');
    const content = contentRoot ? createContentView(contentRoot, { format: formatNumber }) : null;
    const trafficRoot = root.querySelector('[data-stats-traffic]');
    const traffic = trafficRoot ? createTrafficView(trafficRoot, { format: formatNumber }) : null;
    const exportLink = root.querySelector('[data-stats-export]');
    const printButton = root.querySelector('[data-stats-print]');
    const liveRoot = root.querySelector('[data-stats-live]');
    const live = liveRoot ? createLiveView(liveRoot) : null;
    const hidden = new Set();
    let current = null;
    let controller = null;
    let token = 0;

    function renderInsights(items) {
        if (!insightsList) return;

        insightsList.replaceChildren(...items.map((item) => {
            const li = document.createElement('li');
            li.className = `stats-insights__item stats-insights__item--${item.key}`;

            if (item.href) {
                const a = document.createElement('a');
                a.href = item.href;
                a.textContent = item.text;
                li.append(a);
            } else {
                li.textContent = item.text;
            }

            return li;
        }));
    }

    function renderKpis(kpis) {
        kpis.forEach((kpi) => {
            const card = root.querySelector(`[data-kpi="${kpi.key}"]`);
            if (!card) return;

            card.querySelector('[data-kpi-value]').textContent = kpi.display;

            const delta = card.querySelector('[data-kpi-delta]');
            if (delta && kpi.delta) {
                delta.className = `stat-delta stat-delta--${kpi.delta.direction}`;
                delta.querySelector('[data-kpi-delta-text]').textContent = kpi.delta.display;
                delta.querySelector('[data-kpi-delta-label]').textContent = kpi.delta.label;
            }

            const spark = card.querySelector('[data-kpi-spark]');
            if (spark && kpi.series) renderSparkline(spark, kpi.series);

            const total = card.querySelector('[data-kpi-total]');
            if (total && kpi.total_display) total.textContent = kpi.total_display;
        });
    }

    function renderLegend(datasets) {
        if (!legend) return;

        legend.replaceChildren(...datasets.map((set) => {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'sc-legend__btn';
            button.dataset.key = set.key;
            button.setAttribute('aria-pressed', hidden.has(set.key) ? 'false' : 'true');

            const swatch = document.createElement('span');
            swatch.className = `sc-swatch sc-swatch--${set.key}`;
            swatch.setAttribute('aria-hidden', 'true');
            const name = document.createElement('span');
            name.textContent = set.label;
            const total = document.createElement('strong');
            total.textContent = set.total_display;

            button.append(swatch, name, total);
            button.addEventListener('click', () => {
                // دست‌کم یک سری باید دیده شود.
                if (!hidden.has(set.key) && hidden.size >= datasets.length - 1) return;
                if (hidden.has(set.key)) hidden.delete(set.key);
                else hidden.add(set.key);
                button.setAttribute('aria-pressed', hidden.has(set.key) ? 'false' : 'true');
                chart?.update(current.activity, hidden);
            });

            return button;
        }));
    }

    function renderTable(activity) {
        if (!tableHost) return;

        const table = document.createElement('table');
        const head = table.createTHead().insertRow();
        const dateCell = document.createElement('th');
        dateCell.scope = 'col';
        dateCell.textContent = tableHost.dataset.dateLabel ?? '';
        head.append(dateCell);

        activity.datasets.forEach((set) => {
            const th = document.createElement('th');
            th.scope = 'col';
            th.textContent = set.label;
            head.append(th);
        });

        const body = table.createTBody();
        activity.titles.forEach((title, i) => {
            const row = body.insertRow();
            const th = document.createElement('th');
            th.scope = 'row';
            th.textContent = title;
            row.append(th);
            activity.datasets.forEach((set) => {
                row.insertCell().textContent = formatNumber(set.data[i]);
            });
        });

        tableHost.replaceChildren(table);
    }

    function renderComments(comments) {
        if (!donutHost) return;

        renderDonut(donutHost, {
            items: comments.items,
            total: comments.total,
            totalDisplay: comments.total_display,
            totalLabel: donutHost.dataset.totalLabel ?? '',
        });

        if (donutLegend) {
            [...donutLegend.querySelectorAll('li')].forEach((li, i) => {
                const item = comments.items[i];
                if (!item) return;
                li.querySelector('strong').textContent = item.display;
                li.querySelector('.sc-donut-legend__pct').textContent = item.percent_display;
            });
        }
    }

    function render(data, { withIntro = false } = {}) {
        current = data;

        rangeButtons.forEach((button) => {
            button.setAttribute('aria-pressed', Number(button.dataset.days) === data.range.days ? 'true' : 'false');
        });
        if (rangeLabel) rangeLabel.textContent = data.range.label;
        if (updated) updated.textContent = data.updated;

        renderInsights(data.insights);
        renderKpis(data.kpis);
        renderLegend(data.activity.datasets);
        chart?.update(data.activity, hidden, { withIntro });
        renderTable(data.activity);
        renderComments(data.comments);
        if (data.content) content?.render(data.content, { withIntro });
        if (data.traffic) traffic?.render(data.traffic);
        if (data.live) live?.render(data.live, { renderSpark: renderSparkline });
        if (exportLink && data.range?.days) {
            const next = new URL(exportLink.getAttribute('href'), window.location.href);
            next.searchParams.set('range', String(data.range.days));
            exportLink.setAttribute('href', `${next.pathname}${next.search}`);
        }
    }

    function showError(on) {
        if (errorBox) errorBox.hidden = !on;
    }

    async function load(days) {
        controller?.abort();
        controller = new AbortController();
        const mine = ++token;
        root.setAttribute('aria-busy', 'true');
        showError(false);

        try {
            const url = new URL(root.dataset.url, window.location.href);
            url.searchParams.set('range', String(days));
            const response = await fetcher(url.href, {
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
                signal: controller.signal,
            });

            if (!response.ok) throw new Error(`status ${response.status}`);
            const data = await response.json();
            if (mine !== token) return;

            render(data, { withIntro: true });
            window.history.replaceState(window.history.state, '', `?range=${days}`);
        } catch (error) {
            if (error?.name === 'AbortError' || mine !== token) return;
            showError(true);
            // دکمه‌ها دوباره بازه‌ی واقعی نمایش‌داده‌شده را نشان می‌دهند.
            rangeButtons.forEach((button) => {
                button.setAttribute('aria-pressed', Number(button.dataset.days) === current.range.days ? 'true' : 'false');
            });
        } finally {
            if (mine === token) root.removeAttribute('aria-busy');
        }
    }

    const onRange = (event) => {
        const button = event.target.closest('[data-days]');
        if (!button || Number(button.dataset.days) === current?.range.days) return;
        rangeButtons.forEach((b) => b.setAttribute('aria-pressed', b === button ? 'true' : 'false'));
        load(Number(button.dataset.days));
    };

    const onPrint = () => window.print?.();

    root.querySelector('[data-stats-range]')?.addEventListener('click', onRange);
    printButton?.addEventListener('click', onPrint);

    render(JSON.parse(root.dataset.initial), { withIntro: true });

    const livePoll = liveRoot?.dataset.liveUrl
        ? createLivePoll({
            url: liveRoot.dataset.liveUrl,
            fetcher,
            onData: (data) => live?.render(data, { renderSpark: renderSparkline }),
            onError: () => live?.showError(),
            onBusy: (busy) => liveRoot.toggleAttribute('aria-busy', busy),
        })
        : null;

    return {
        render,
        load,
        destroy() {
            controller?.abort();
            root.querySelector('[data-stats-range]')?.removeEventListener('click', onRange);
            printButton?.removeEventListener('click', onPrint);
            chart?.destroy();
            content?.destroy();
            traffic?.destroy();
            livePoll?.stop();
        },
    };
}

if (typeof document !== 'undefined') {
    onPage('[data-stats]', (element) => initStats(element));
}
