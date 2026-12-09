// نمودار دونات ساده. هر برش با کلاس sc-slice--{key} رنگ می‌گیرد (رنگ‌ها فقط در CSS و از توکن‌های تم).
import { el } from './svg.js';

const R = 46;
const C = 2 * Math.PI * R;
const GAP = 2; // فاصله‌ی کوچک بین برش‌ها

export function renderDonut(host, { items, total, totalDisplay, totalLabel }) {
    host.replaceChildren();

    const svg = el('svg', { class: 'sc-donut__svg', viewBox: '0 0 120 120', 'aria-hidden': 'true', focusable: 'false' });
    svg.append(el('circle', { class: 'sc-donut__track', cx: 60, cy: 60, r: R }));

    const visible = items.filter((item) => item.value > 0);
    const center = el('text', { class: 'sc-donut__value', x: 60, y: 60, 'text-anchor': 'middle', 'dominant-baseline': 'central' });
    const caption = el('text', { class: 'sc-donut__caption', x: 60, y: 78, 'text-anchor': 'middle' });
    center.textContent = totalDisplay;
    caption.textContent = totalLabel;

    // شروع از بالا و چرخش ساعت‌گرد؛ هر برش با dasharray و dashoffset کشیده می‌شود.
    let offset = 0;
    const gap = visible.length > 1 ? GAP : 0;

    visible.forEach((item) => {
        const length = (item.value / total) * C;
        const slice = el('circle', {
            class: `sc-slice sc-slice--${item.key}`,
            cx: 60,
            cy: 60,
            r: R,
            'stroke-dasharray': `${Math.max(length - gap, 0.01)} ${C}`,
            'stroke-dashoffset': -offset,
            transform: 'rotate(-90 60 60)',
            'data-key': item.key,
        });

        svg.append(slice);
        offset += length;

        slice.addEventListener('pointerenter', () => {
            center.textContent = item.display;
            caption.textContent = `${item.label} · ${item.percent_display}`;
        });
        slice.addEventListener('pointerleave', () => {
            center.textContent = totalDisplay;
            caption.textContent = totalLabel;
        });
    });

    svg.append(center, caption);
    host.append(svg);
}
