// بخش «شنیدن و دانلود» صفحه‌ی آمار. هیچ عددی اینجا ساخته نمی‌شود؛ همه از JSON سرور (کلید traffic) می‌آید.
// متن‌ها از data-attributeهای بلید می‌آیند.
import { renderDonut } from './charts/donut.js';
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

export function createTrafficView(root, { format = String } = {}) {
    const meters = root.querySelector('[data-traffic-meters]');
    const topHost = root.querySelector('[data-traffic-top]');
    const shareHost = root.querySelector('[data-traffic-share]');
    const shareLegend = root.querySelector('[data-traffic-share-legend]');
    const peakHost = root.querySelector('[data-traffic-peak]');
    const heatHost = root.querySelector('[data-traffic-heatmap]');

    const hourText = (hour) => `${hour < 10 ? format(0) : ''}${format(hour)}:${format(0)}${format(0)}`;

    function renderMeters(traffic) {
        if (!meters) return;

        const tiles = [
            [meters.dataset.listensLabel, traffic.listens_display],
            [meters.dataset.radioLabel, traffic.radio_display],
            [meters.dataset.downloadsLabel, traffic.downloads_display],
        ];

        meters.replaceChildren(...tiles.map(([label, value]) => {
            const tile = make('div', 'stats-meter');
            tile.append(make('p', 'stats-meter__value', value), make('p', 'stats-meter__label', label ?? ''));

            return tile;
        }));
    }

    function renderTop(items) {
        if (!topHost) return;

        if (items.length === 0) {
            topHost.replaceChildren(make('p', 'stats-empty', topHost.dataset.empty ?? ''));
            return;
        }

        const list = make('ol', 'sc-bars sc-bars--ranked');

        items.forEach((row, index) => {
            const item = make('li', 'sc-bar');
            item.append(make('span', 'sc-bar__rank', format(index + 1)));

            const head = make('div', 'sc-bar__head');
            const title = row.href ? make('a', 'sc-bar__title', row.title) : make('span', 'sc-bar__title', row.title);
            if (row.href) title.href = row.href;
            head.append(title);
            if (row.subtitle) head.append(make('span', 'sc-bar__sub', row.subtitle));
            if (row.extra) head.append(make('span', 'sc-bar__extra', row.extra));
            head.append(make('strong', 'sc-bar__value', row.display));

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

        topHost.replaceChildren(list);
    }

    function renderShare(share) {
        if (!shareHost) return;

        if (!share || share.total === 0) {
            shareHost.replaceChildren(make('p', 'stats-empty', shareHost.dataset.empty ?? ''));
            if (shareLegend) shareLegend.replaceChildren();
            return;
        }

        renderDonut(shareHost, {
            items: share.items,
            total: share.total,
            totalDisplay: share.total_display,
            totalLabel: shareHost.dataset.totalLabel ?? '',
        });

        if (!shareLegend) return;

        shareLegend.replaceChildren(...share.items.map((item) => {
            const li = make('li');
            const swatch = make('span', `sc-swatch sc-swatch--${item.key}`);
            swatch.setAttribute('aria-hidden', 'true');
            li.append(swatch, make('span', 'sc-donut-legend__label', item.label), make('strong', null, item.display), make('span', 'sc-donut-legend__pct', item.percent_display));

            return li;
        }));
    }

    function renderHeatmap(heatmap) {
        if (!heatHost) return;

        if (!heatmap || heatmap.total === 0) {
            heatHost.replaceChildren(make('p', 'stats-empty', heatHost.dataset.empty ?? ''));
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

    function render(traffic) {
        renderMeters(traffic);
        renderTop(traffic.top_songs?.items ?? []);
        renderShare(traffic.share);
        renderHeatmap(traffic.heatmap);
    }

    return { render, destroy() {} };
}
