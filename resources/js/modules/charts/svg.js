// ابزارهای مشترک نمودارهای SVG سایت: ساخت المان، مقیاس «گرد» محور و منحنی یکنوا.
const NS = 'http://www.w3.org/2000/svg';

export function el(name, attrs = {}, children = []) {
    const node = document.createElementNS(NS, name);
    Object.entries(attrs).forEach(([key, value]) => {
        if (value !== null && value !== undefined && value !== false) node.setAttribute(key, String(value));
    });
    node.append(...children);
    return node;
}

export const clamp = (value, min, max) => Math.min(Math.max(value, min), max);

/** مقیاس محور عمودی برای شمارش‌های صحیح: گام ۱، ۲، ۵، ۱۰… و حداکثر گردشده. همیشه صفر را دارد. */
export function niceScale(rawMax, target = 5) {
    const max = Math.max(Number.isFinite(rawMax) ? rawMax : 0, 1);
    const rough = max / target;
    const pow = 10 ** Math.floor(Math.log10(rough));
    const fraction = rough / pow;
    const unit = fraction <= 1 ? 1 : fraction <= 2 ? 2 : fraction <= 5 ? 5 : 10;
    const step = Math.max(1, unit * pow);
    const top = Math.ceil(max / step) * step;
    const ticks = Array.from({ length: Math.round(top / step) + 1 }, (_, i) => i * step);

    return { step, top, ticks };
}

const sign = (x) => (x < 0 ? -1 : 1);

function tangents(points) {
    const n = points.length;
    const slopes = [];
    const t = new Array(n).fill(0);

    for (let i = 0; i < n - 1; i++) {
        const dx = points[i + 1][0] - points[i][0];
        slopes.push(dx === 0 ? 0 : (points[i + 1][1] - points[i][1]) / dx);
    }

    if (n === 2) {
        t[0] = slopes[0];
        t[1] = slopes[0];
        return t;
    }

    for (let i = 1; i < n - 1; i++) {
        const h0 = points[i][0] - points[i - 1][0];
        const h1 = points[i + 1][0] - points[i][0];
        const s0 = slopes[i - 1];
        const s1 = slopes[i];
        const p = (s0 * h1 + s1 * h0) / (h0 + h1 || 1);
        t[i] = (sign(s0) + sign(s1)) * Math.min(Math.abs(s0), Math.abs(s1), 0.5 * Math.abs(p)) || 0;
    }

    const end = (x0, y0, x1, y1, tt) => {
        const h = x1 - x0;
        return h ? (3 * (y1 - y0) / h - tt) / 2 : tt;
    };

    t[0] = end(points[0][0], points[0][1], points[1][0], points[1][1], t[1]);
    t[n - 1] = end(points[n - 1][0], points[n - 1][1], points[n - 2][0], points[n - 2][1], t[n - 2]);

    return t;
}

const round = (value) => Math.round(value * 100) / 100;

/**
 * منحنی یکنوا (Fritsch–Carlson): از هیچ نقطه‌ای بالاتر یا پایین‌تر نمی‌زند، پس مقدار منفی یا قله‌ی ساختگی نمی‌سازد.
 * points: [[x, y], …]، مرتب‌شده بر اساس x (صعودی یا نزولی).
 */
export function monotonePath(points) {
    if (points.length === 0) return '';
    if (points.length === 1) return `M${round(points[0][0])},${round(points[0][1])}`;

    const ascending = points[0][0] <= points[points.length - 1][0];
    const pts = ascending ? points : [...points].reverse();
    const t = tangents(pts);

    let d = `M${round(pts[0][0])},${round(pts[0][1])}`;

    for (let i = 0; i < pts.length - 1; i++) {
        const [x0, y0] = pts[i];
        const [x1, y1] = pts[i + 1];
        const h = (x1 - x0) / 3;
        d += `C${round(x0 + h)},${round(y0 + h * t[i])},${round(x1 - h)},${round(y1 - h * t[i + 1])},${round(x1)},${round(y1)}`;
    }

    return d;
}
