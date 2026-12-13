import ApexCharts from 'apexcharts';
import { baseOptions, brandColors, sentimentColors, syncWithTheme, cssColor } from '../charts/theme';

const data = JSON.parse(document.getElementById('dashboard-data').textContent);
const charts = [];

// Distribusi sentimen (donut)
const donut = new ApexCharts(document.querySelector('#chart-distribution'), {
    ...baseOptions(),
    chart: { ...baseOptions().chart, type: 'donut', height: 300 },
    series: data.distribution.map((d) => d.value),
    labels: data.distribution.map((d) => d.label),
    colors: [sentimentColors.positive, sentimentColors.neutral, sentimentColors.negative],
    stroke: { width: 3, colors: [cssColor('surface')] },
    legend: { show: false },
    plotOptions: {
        pie: {
            donut: {
                size: '62%',
                labels: {
                    show: true,
                    value: { fontSize: '24px', fontWeight: 700, color: cssColor('ink') },
                    total: {
                        show: true,
                        label: 'Total Ulasan',
                        fontSize: '12px',
                        color: cssColor('muted'),
                        formatter: (w) => w.globals.seriesTotals.reduce((a, b) => a + b, 0).toLocaleString('id-ID'),
                    },
                },
            },
        },
    },
});

// Tren sentimen per bulan (garis halus seperti referensi)
const trend = new ApexCharts(document.querySelector('#chart-trend'), {
    ...baseOptions(),
    chart: { ...baseOptions().chart, type: 'line', height: 300 },
    series: [
        { name: 'Positif', data: data.trend.positive },
        { name: 'Negatif', data: data.trend.negative },
        { name: 'Netral', data: data.trend.neutral },
    ],
    xaxis: {
        categories: data.trend.months,
        axisBorder: { show: false },
        axisTicks: { show: false },
    },
    yaxis: { labels: { formatter: (v) => Math.round(v) } },
    colors: [brandColors.primary, sentimentColors.negative, brandColors.light],
    stroke: { curve: 'smooth', width: [3, 2.5, 2] },
    markers: { size: 4, strokeWidth: 2, strokeColors: cssColor('surface'), hover: { size: 6 } },
    legend: { ...baseOptions().legend, position: 'top', horizontalAlign: 'center' },
});

// Sentimen per rating bintang (batang bertumpuk)
const byRating = new ApexCharts(document.querySelector('#chart-rating'), {
    ...baseOptions(),
    chart: { ...baseOptions().chart, type: 'bar', height: 300, stacked: true },
    series: [
        { name: 'Positif', data: data.rating.positive },
        { name: 'Netral', data: data.rating.neutral },
        { name: 'Negatif', data: data.rating.negative },
    ],
    xaxis: { categories: data.rating.labels, axisBorder: { show: false }, axisTicks: { show: false } },
    colors: [sentimentColors.positive, sentimentColors.neutral, sentimentColors.negative],
    plotOptions: { bar: { horizontal: true, barHeight: '55%', borderRadius: 4, borderRadiusApplication: 'end' } },
    legend: { ...baseOptions().legend, position: 'top', horizontalAlign: 'right' },
});

[donut, trend, byRating].forEach((chart) => {
    chart.render();
    charts.push(chart);
});

syncWithTheme(charts);

// Warna yang bergantung pada latar kartu juga ikut diganti.
window.addEventListener('theme-changed', () => {
    donut.updateOptions({
        stroke: { colors: [cssColor('surface')] },
        plotOptions: { pie: { donut: { labels: { value: { color: cssColor('ink') }, total: { color: cssColor('muted') } } } } },
    }, false, false);
    trend.updateOptions({ markers: { strokeColors: cssColor('surface') } }, false, false);
});
