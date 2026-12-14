// نمودار کوچک (sparkline) داخل کارت‌های شاخص. راست‌به‌چپ: قدیمی‌ترین مقدار سمت راست.
import { el, monotonePath } from './svg.js';

const W = 100;
const H = 32;
const PAD = 3;

export function renderSparkline(svg, values) {
    svg.replaceChildren();

    const n = values.length;
    if (n === 0) return;

    const max = Math.max(...values);
    const flat = max === 0;
    const x = (i) => (n === 1 ? W / 2 : PAD + (W - PAD * 2) * (1 - i / (n - 1)));
    const y = (v) => (flat ? H - PAD : PAD + (H - PAD * 2) * (1 - v / max));
    const points = values.map((v, i) => [x(i), y(v)]);

    if (flat) {
        svg.append(el('line', { class: 'spark__flat', x1: PAD, x2: W - PAD, y1: H - PAD, y2: H - PAD }));
        return;
    }

    const line = monotonePath(points);
    const first = points[0];
    const last = points[n - 1];

    svg.append(
        el('path', { class: 'spark__area', d: `${line}L${last[0]},${H}L${first[0]},${H}Z` }),
        el('path', { class: 'spark__line', d: line }),
    );
}
