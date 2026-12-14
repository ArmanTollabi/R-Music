// بخش «محتوا و مشارکت» صفحه‌ی آمار: لیست‌های میله‌ای، رشد کتابخانه، هیت‌مپ انتشار و سلامت کتابخانه.
// هیچ عددی اینجا ساخته نمی‌شود؛ همه از JSON سرور (کلید content) می‌آید و فقط رسم می‌شود.
// متن‌ها از data-attributeهای بلید می‌آیند، نه از این فایل.
import { createLineChart } from './charts/line-chart.js';
import { el } from './charts/svg.js';

const fill = (template, values) => Object.entries(values).reduce(
    (text, [key, value]) => text.replaceAll(`:${key}`, String(value)),
    template ?? '',
);

const make = (tag, className, text) => {
    const node = document.createElement(tag);
    if (className) node.className = className;
    if (text !== undefined) node.textContent = text;

    return node;
};

/** نگاشت هر لیست به «عنوان، توضیح، مقدار نمایشی، حاشیه و درصد میله». */
const ADAPTERS = {
    top_songs: (item) => ({ title: item.title, sub: item.subtitle, value: item.display, href: item.href, percent: item.percent }),
    top_artists: (item) => ({ title: item.title, sub: '', value: item.display, href: item.href, percent: item.percent }),
    top_commenters: (item) => ({ title: item.title, sub: '', value: item.display, href: null, percent: item.percent }),
    categories: (item) => ({ title: item.title, sub: '', value: item.display, href: item.href, percent: item.percent }),
    funnel: (item) => ({ title: item.label, sub: '', value: item.display, extra: item.percent_display, href: null, percent: item.percent }),
};

const RANKED = new Set(['top_songs', 'top_artists', 'top_commenters', 'categories']);

export function createContentView(root, { format = String } = {}) {
    const bars = {};
    root.querySelectorAll('[data-content-bars]').forEach((host) => { bars[host.dataset.contentBars] = host; });

    const growthHost = root.querySelector('[data-content-growth]');
    const growthSummary = root.querySelector('[data-content-growth-summary]');
    const uncategorized = root.querySelector('[data-content-uncategorized]');
    const qualityTotal = root.querySelector('[data-content-quality-total]');
    const peakHost = root.querySelector('[data-content-peak]');
    const heatHost = root.querySelector('[data-content-heatmap]');
    const healthHost = root.querySelector('[data-content-health]');

    const growthChart = growthHost ? createLineChart(growthHost, { format }) : null;

    function empty(host) {
        return make('p', 'stats-empty', host.dataset.empty ?? '');
    }

    function renderList(host, key, rows) {
        if (!host) return;

        if (rows.length === 0) {
            host.replaceChildren(empty(host));
            return;
        }

        const ranked = RANKED.has(key);
        const list = make(ranked ? 'ol' : 'ul', `sc-bars${ranked ? ' sc-bars--ranked' : ''}`);

        rows.forEach((row, index) => {
            const item = make('li', 'sc-bar');
            const head = make('div', 'sc-bar__head');

            if (ranked) item.append(make('span', 'sc-bar__rank', format(index + 1)));

            const title = row.href ? make('a', 'sc-bar__title', row.title) : make('span', 'sc-bar__title', row.title);
            if (row.href) title.href = row.href;
            head.append(title);

            if (row.sub) head.append(make('span', 'sc-bar__sub', row.sub));
            if (row.extra) head.append(make('span', 'sc-bar__extra', row.extra));
            head.append(make('strong', 'sc-bar__value', row.value));

            const track = make('div', 'sc-bar__track');
            track.setAttribute('aria-hidden', 'true');
            const bar = make('span', 'sc-bar__fill');
            bar.style.width = `${Math.max(0, Math.min(100, row.percent))}%`;
            track.append(bar);

            const body = make('div', 'sc-bar__body');
            body.append(head, track);
            item.append(body);
            list.append(item);
        });

        host.replaceChildren(list);
    }

    function renderQuality(quality) {
        const host = bars.quality;
        if (!host) return;

        const filesLabel = host.dataset.filesLabel ?? '';
        const averageLabel = host.dataset.averageLabel ?? '';

        const rows = quality.items.map((item) => ({
            title: item.label,
            sub: `${item.files_display} ${filesLabel} · ${averageLabel} ${item.average_display}`,
            value: item.size_display,
            href: null,
            percent: item.percent,
        }));

        renderList(host, 'quality', quality.items.some((item) => item.files > 0) ? rows : []);

        if (qualityTotal) {
            qualityTotal.textContent = quality.items.some((item) => item.files > 0)
                ? fill(qualityTotal.dataset.template, { size: quality.total_size_display })
                : '';
        }
    }

    function renderGrowth(growth, withIntro) {
        if (!growthChart) return;

        growthChart.update({
            labels: growth.labels,
            titles: growth.titles,
            datasets: [{
                key: 'songs',
                label: growthHost.dataset.seriesLabel ?? '',
                // نسبت به ابتدای بازه می‌کشیم تا افزایش کوچک روی پایه‌ی چند‌صد‌تایی کتابخانه صاف دیده نشود.
                data: growth.data.map((value) => value - growth.start),
                total: growth.added,
                total_display: growth.added_display,
            }],
        }, new Set(), { withIntro });

        if (growthSummary) {
            growthSummary.textContent = fill(growthSummary.dataset.template, {
                start: growth.start_display,
                end: growth.end_display,
                added: growth.added_display,
            });
        }
    }

    const hourText = (hour) => `${hour < 10 ? format(0) : ''}${format(hour)}:${format(0)}${format(0)}`;

    function renderHeatmap(heatmap) {
        if (!heatHost) return;

        if (heatmap.total === 0) {
            heatHost.replaceChildren(empty(heatHost));
            if (peakHost) peakHost.textContent = '';
            return;
        }

        const CELL = 22;
        const GAP = 3;
        const LABEL_W = 64;
        const AXIS_H = 22;
        const width = LABEL_W + 24 * (CELL + GAP);
        const height = AXIS_H + 7 * (CELL + GAP);
        const template = heatHost.dataset.cellLabel ?? '';

        const svg = el('svg', {
            class: 'sc-heat',
            viewBox: `0 0 ${width} ${height}`,
            role: 'img',
            'aria-label': heatHost.dataset.label ?? '',
            focusable: 'false',
        });

        // ستون ساعت ۰ سمت راست (جهت RTL)، ردیف شنبه بالا.
        const colX = (hour) => width - LABEL_W - (hour + 1) * (CELL + GAP) + GAP;
        const rowY = (day) => AXIS_H + day * (CELL + GAP);

        for (let hour = 0; hour < 24; hour += 3) {
            const label = el('text', { class: 'sc-heat__tick', x: colX(hour) + CELL / 2, y: 13, 'text-anchor': 'middle' });
            label.textContent = format(hour);
            svg.append(label);
        }

        heatmap.weekdays.forEach((name, day) => {
            const label = el('text', { class: 'sc-heat__day', x: width - 4, y: rowY(day) + CELL / 2, 'text-anchor': 'start', 'dominant-baseline': 'central' });
            label.textContent = name;
            svg.append(label);

            heatmap.cells[day].forEach((value, hour) => {
                const level = value === 0 || heatmap.max === 0 ? 0 : Math.min(4, Math.ceil((value / heatmap.max) * 4));
                const isPeak = heatmap.peak && heatmap.peak.weekday === day && heatmap.peak.hour === hour;

                const rect = el('rect', {
                    class: `sc-heat__cell sc-heat__cell--l${level}${isPeak ? ' is-peak' : ''}`,
                    x: colX(hour),
                    y: rowY(day),
                    width: CELL,
                    height: CELL,
                    rx: 4,
                });
                const title = el('title');
                title.textContent = fill(template, { day: name, hour: hourText(hour), count: format(value) });
                rect.append(title);
                svg.append(rect);

                if (value > 0) {
                    const text = el('text', { class: 'sc-heat__value', x: colX(hour) + CELL / 2, y: rowY(day) + CELL / 2, 'text-anchor': 'middle', 'dominant-baseline': 'central' });
                    text.textContent = format(value);
                    svg.append(text);
                }
            });
        });

        heatHost.replaceChildren(svg);

        if (peakHost && heatmap.peak) {
            peakHost.textContent = fill(peakHost.dataset.template, {
                day: heatmap.peak.weekday_label,
                hour: heatmap.peak.hour_display,
                count: heatmap.peak.display,
            });
        }
    }

    function renderHealth(health) {
        if (!healthHost) return;

        const okLabel = healthHost.dataset.okLabel ?? '';
        const moreLabel = healthHost.dataset.moreLabel ?? '';

        healthHost.replaceChildren(...health.items.map((check) => {
            const li = make('li', `sc-health__item${check.count === 0 ? ' is-ok' : ''}`);

            if (check.count === 0) {
                li.append(make('span', 'sc-health__label', check.label), make('span', 'sc-health__ok', okLabel));
                return li;
            }

            const details = make('details', 'sc-health__details');
            const summary = make('summary', 'sc-health__summary');
            summary.append(make('span', 'sc-health__label', check.label), make('strong', 'sc-health__count', check.count_display));

            const songs = make('ul', 'sc-health__songs');
            check.songs.forEach((song) => {
                const row = make('li');
                const link = make('a', null, song.title);
                link.href = song.href;
                row.append(link);
                songs.append(row);
            });

            if (check.more > 0) songs.append(make('li', 'sc-health__more', fill(moreLabel, { count: check.more_display })));

            details.append(summary, songs);
            li.append(details);

            return li;
        }));
    }

    function render(content, { withIntro = false } = {}) {
        renderList(bars.top_songs, 'top_songs', content.top_songs.items.map(ADAPTERS.top_songs));
        renderList(bars.top_artists, 'top_artists', content.top_artists.items.map(ADAPTERS.top_artists));
        renderList(bars.top_commenters, 'top_commenters', content.top_commenters.items.map(ADAPTERS.top_commenters));
        renderList(bars.funnel, 'funnel', content.funnel.total === 0 ? [] : content.funnel.items.map(ADAPTERS.funnel));
        renderList(bars.categories, 'categories', content.categories.items.map(ADAPTERS.categories));

        if (uncategorized) {
            uncategorized.textContent = content.categories.uncategorized > 0
                ? fill(uncategorized.dataset.template, { count: content.categories.uncategorized_display })
                : '';
        }

        renderQuality(content.quality);
        renderGrowth(content.growth, withIntro);
        renderHeatmap(content.heatmap);
        renderHealth(content.health);
    }

    return { render, destroy: () => growthChart?.destroy() };
}
