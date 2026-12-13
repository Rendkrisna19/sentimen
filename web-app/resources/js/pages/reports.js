import ApexCharts from 'apexcharts';
import { baseOptions, sentimentColors, syncWithTheme } from '../charts/theme';

const trend = JSON.parse(document.getElementById('report-trend-data').textContent);

const chart = new ApexCharts(document.querySelector('#report-trend'), {
    ...baseOptions(),
    chart: { ...baseOptions().chart, type: 'bar', height: 320, stacked: true },
    series: [
        { name: 'Positif', data: trend.rows.map((r) => r.positive) },
        { name: 'Netral', data: trend.rows.map((r) => r.neutral) },
        { name: 'Negatif', data: trend.rows.map((r) => r.negative) },
    ],
    xaxis: { categories: trend.rows.map((r) => r.label), axisBorder: { show: false }, axisTicks: { show: false }, labels: { rotate: -35, rotateAlways: trend.rows.length > 8, style: { fontSize: '11px' } } },
    colors: [sentimentColors.positive, sentimentColors.neutral, sentimentColors.negative],
    plotOptions: { bar: { columnWidth: '60%', borderRadius: 3, borderRadiusApplication: 'end' } },
    legend: { ...baseOptions().legend, position: 'top', horizontalAlign: 'right' },
    dataLabels: { enabled: false },
});

chart.render();
syncWithTheme([chart]);
