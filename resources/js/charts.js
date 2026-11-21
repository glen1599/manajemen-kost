import {
    BarController,
    BarElement,
    CategoryScale,
    Chart,
    Legend,
    LinearScale,
    LineController,
    LineElement,
    PointElement,
    Tooltip,
} from 'chart.js';

Chart.register(BarController, BarElement, CategoryScale, LinearScale, LineController, LineElement, PointElement, Tooltip, Legend);

const fontFamily = "'Plus Jakarta Sans Variable', ui-sans-serif, system-ui, sans-serif";
Chart.defaults.font.family = fontFamily;

/*
 * Grafik dibuat dari elemen <canvas data-chart="..."> berisi JSON:
 *   { "type": "money" | "percent", "labels": [...], "series": [{ "name", "color", "values": [...] }] }
 * Satu grafik = satu satuan (rupiah ATAU persen), tidak pernah dua sumbu Y.
 */

const ink = '#18201c';
const inkSoft = '#56615b';
const grid = '#eef1ef';

const rupiah = new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 });

function compactRupiah(value) {
    if (Math.abs(value) >= 1_000_000) {
        return 'Rp' + (value / 1_000_000).toLocaleString('id-ID', { maximumFractionDigits: 1 }) + ' jt';
    }
    if (Math.abs(value) >= 1_000) {
        return 'Rp' + (value / 1_000).toLocaleString('id-ID', { maximumFractionDigits: 0 }) + ' rb';
    }
    return 'Rp' + value;
}

function buildChart(canvas) {
    const spec = JSON.parse(canvas.dataset.chart);
    const isMoney = spec.type === 'money';
    const isLine = spec.type === 'percent';
    const format = (value) => (value === null ? 'Belum ada data' : isMoney ? rupiah.format(value) : value + '%');

    return new Chart(canvas, {
        type: isLine ? 'line' : 'bar',
        data: {
            labels: spec.labels,
            datasets: spec.series.map((series) => ({
                label: series.name,
                data: series.values,
                backgroundColor: series.color,
                borderColor: isLine ? series.color : '#ffffff',
                borderWidth: isLine ? 2 : { top: 0, right: 2, bottom: 0, left: 2 },
                borderRadius: isLine ? 0 : { topLeft: 4, topRight: 4 },
                borderSkipped: false,
                maxBarThickness: 22,
                pointRadius: 4,
                pointHoverRadius: 6,
                pointBackgroundColor: series.color,
                pointBorderColor: '#ffffff',
                pointBorderWidth: 2,
                spanGaps: false,
                tension: 0,
            })),
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            animation: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? false : { duration: 300 },
            interaction: { mode: 'index', intersect: false },
            plugins: {
                legend: {
                    display: spec.series.length > 1,
                    position: 'top',
                    align: 'start',
                    labels: { color: inkSoft, boxWidth: 10, boxHeight: 10, useBorderRadius: true, borderRadius: 2, font: { family: fontFamily, size: 12 } },
                },
                tooltip: {
                    backgroundColor: '#ffffff',
                    titleColor: ink,
                    bodyColor: ink,
                    borderColor: '#e3e8e5',
                    borderWidth: 1,
                    padding: 10,
                    boxPadding: 4,
                    usePointStyle: true,
                    titleFont: { family: fontFamily, weight: '700' },
                    bodyFont: { family: fontFamily },
                    callbacks: { label: (context) => ` ${context.dataset.label}: ${format(context.raw)}` },
                },
            },
            scales: {
                x: {
                    grid: { display: false },
                    border: { color: '#e3e8e5' },
                    ticks: { color: inkSoft, font: { family: fontFamily, size: 11 } },
                },
                y: {
                    beginAtZero: true,
                    max: isLine ? 100 : undefined,
                    grid: { color: grid },
                    border: { display: false },
                    ticks: {
                        color: inkSoft,
                        maxTicksLimit: 5,
                        font: { family: fontFamily, size: 11 },
                        callback: (value) => (isMoney ? compactRupiah(value) : value + '%'),
                    },
                },
            },
        },
    });
}

// Tunggu font selesai dimuat agar teks grafik tidak memakai huruf cadangan.
document.fonts.ready.then(() => document.querySelectorAll('canvas[data-chart]').forEach(buildChart));
