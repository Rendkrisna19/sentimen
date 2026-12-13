import ApexCharts from 'apexcharts';
import { baseOptions, sentimentColors, syncWithTheme, cssColor } from '../charts/theme';
import drawCloud from '../components/wordcloud';
import topWords from '../components/top-words';

window.Alpine.data('topWords', topWords);

const data = JSON.parse(document.getElementById('viz-data').textContent);
const labels = { positive: 'Positif', neutral: 'Netral', negative: 'Negatif' };
const order = ['positive', 'neutral', 'negative'];
const charts = [];

// Diagram lingkaran: distribusi sentimen
const donut = new ApexCharts(document.querySelector('#chart-distribution'), {
    ...baseOptions(),
    chart: { ...baseOptions().chart, type: 'donut', height: 320 },
    series: order.map((s) => data.distribution[s]),
    labels: order.map((s) => labels[s]),
    colors: order.map((s) => sentimentColors[s]),
    stroke: { width: 3, colors: [cssColor('surface')] },
    legend: { ...baseOptions().legend, position: 'bottom' },
    dataLabels: { enabled: true, formatter: (v) => `${v.toFixed(1)}%`, dropShadow: { enabled: false } },
    plotOptions: { pie: { donut: { size: '60%', labels: { show: true, value: { fontSize: '26px', fontWeight: 700, color: cssColor('ink') },
        total: { show: true, label: 'Ulasan berlabel', fontSize: '12px', color: cssColor('muted'), formatter: (w) => w.globals.seriesTotals.reduce((a, b) => a + b, 0).toLocaleString('id-ID') } } } } },
});

// Diagram batang: sentimen berdasarkan rating bintang 1-5
const stars = [1, 2, 3, 4, 5];
const byRating = new ApexCharts(document.querySelector('#chart-rating'), {
    ...baseOptions(),
    chart: { ...baseOptions().chart, type: 'bar', height: 320, stacked: true },
    series: order.map((s) => ({ name: labels[s], data: stars.map((r) => data.byRating[r][s]) })),
    xaxis: { categories: stars.map((r) => `${r} ★`), axisBorder: { show: false }, axisTicks: { show: false } },
    colors: order.map((s) => sentimentColors[s]),
    plotOptions: { bar: { columnWidth: '52%', borderRadius: 4, borderRadiusApplication: 'end' } },
    legend: { ...baseOptions().legend, position: 'top', horizontalAlign: 'right' },
    dataLabels: { enabled: false },
});

[donut, byRating].forEach((chart) => { chart.render(); charts.push(chart); });
syncWithTheme(charts);

window.addEventListener('theme-changed', () => {
    donut.updateOptions({
        stroke: { colors: [cssColor('surface')] },
        plotOptions: { pie: { donut: { labels: { value: { color: cssColor('ink') }, total: { color: cssColor('muted') } } } } },
    }, false, false);
});

// Word cloud: warna tetap per sentimen sehingga terbaca di mode terang maupun gelap
const palettes = {
    positive: ['#22B07D', '#2DC58F', '#16A68D', '#33C2A7', '#1F9E72'],
    negative: ['#F0592A', '#F77A4D', '#E8501F', '#FF8A5B', '#D9481C'],
};

const clouds = () => {
    drawCloud(document.querySelector('#cloud-positive'), data.words.positive, palettes.positive);
    drawCloud(document.querySelector('#cloud-negative'), data.words.negative, palettes.negative);
};

// Tunggu font Poppins siap supaya ukuran kata dihitung dengan benar.
(document.fonts?.ready ?? Promise.resolve()).then(clouds);

let timer;
window.addEventListener('resize', () => {
    clearTimeout(timer);
    timer = setTimeout(clouds, 250);
});
