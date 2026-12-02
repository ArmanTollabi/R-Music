// نمودارهای آمار سایت. رنگ‌ها از متغیرهای CSS (design tokens) خوانده می‌شوند.
import {
    ArcElement, BarController, BarElement, CategoryScale, Chart, DoughnutController, Filler, Legend,
    LineController, LineElement, LinearScale, PointElement, Tooltip,
} from 'chart.js';

Chart.register(
    ArcElement, BarController, BarElement, CategoryScale, DoughnutController, Filler, Legend,
    LineController, LineElement, LinearScale, PointElement, Tooltip,
);

const css = getComputedStyle(document.documentElement);
const token = (name, fallback) => css.getPropertyValue(name).trim() || fallback;

const colors = {
    text: token('--text', '#f5f5f5'),
    muted: token('--muted', '#a3a3a3'),
    border: token('--border', '#262626'),
    surface: token('--surface', '#141414'),
    primary: token('--primary', '#dc2626'),
    link: token('--accent-text', '#f87171'),
};

// سه سری باید بدون تکیه بر رنگ هم قابل تشخیص باشند: خط‌چین و شکل نقطه متفاوت است.
const seriesStyle = {
    users: { color: colors.link, dash: [], point: 'circle' },
    songs: { color: colors.text, dash: [6, 4], point: 'rect' },
    comments: { color: colors.muted, dash: [2, 3], point: 'triangle' },
};

const number = new Intl.NumberFormat('fa-IR');
const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

Chart.defaults.font.family = getComputedStyle(document.body).fontFamily;
Chart.defaults.color = colors.muted;
Chart.defaults.animation = reduceMotion ? false : { duration: 1200, easing: 'easeOutCubic' };


document.querySelectorAll('canvas[data-activity]').forEach((canvas) => {
    const config = JSON.parse(canvas.dataset.activity);

    new Chart(canvas, {
        type: 'line',
        data: {
            labels: config.labels,
            datasets: config.datasets.map((set) => {
                const style = seriesStyle[set.key] ?? seriesStyle.users;

                return {
                    label: set.label,
                    data: set.data,
                    borderColor: style.color,
                    backgroundColor: style.color,
                    borderDash: style.dash,
                    pointStyle: style.point,
                    pointRadius: 3,
                    pointHoverRadius: 5,
                    borderWidth: 2,
                    tension: 0.3,
                };
            }),
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: { mode: 'index', intersect: false },
            scales: {
                x: { reverse: true, grid: { color: colors.border }, ticks: { maxTicksLimit: 8, maxRotation: 0 } },
                y: {
                    position: 'right',
                    beginAtZero: true,
                    grid: { color: colors.border },
                    ticks: { precision: 0, callback: (value) => number.format(value) },
                },
            },
            plugins: {
                legend: { rtl: true, labels: { usePointStyle: true, color: colors.text } },
                tooltip: {
                    rtl: true,
                    textDirection: 'rtl',
                    backgroundColor: colors.surface,
                    borderColor: colors.border,
                    borderWidth: 1,
                    callbacks: { label: (item) => `${item.dataset.label}: ${number.format(item.parsed.y)}` },
                },
            },
        },
    });
});

document.querySelectorAll('canvas[data-comments]').forEach((canvas) => {
    const config = JSON.parse(canvas.dataset.comments);

    new Chart(canvas, {
        type: 'doughnut',
        data: {
            labels: config.labels,
            datasets: [{
                data: config.data,
                backgroundColor: [colors.primary, colors.muted],
                borderColor: colors.surface,
                borderWidth: 3,
            }],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '62%',
            plugins: {
                legend: { rtl: true, position: 'bottom', labels: { usePointStyle: true, color: colors.text } },
                tooltip: {
                    rtl: true,
                    textDirection: 'rtl',
                    backgroundColor: colors.surface,
                    borderColor: colors.border,
                    borderWidth: 1,
                    callbacks: { label: (item) => ` ${item.label}: ${number.format(item.parsed)}` },
                },
            },
        },
    });
});
