import ApexCharts from 'apexcharts';
import liveTable from '../components/live-table';
import { baseOptions, sentimentColors, syncWithTheme } from '../charts/theme';

// Halaman detail aspek: filter ulasan tanpa reload (tidak berpengaruh di halaman daftar).
liveTable({ form: '#aspect-filters', target: '#aspect-results' });

// Halaman daftar aspek: komposisi sentimen per aspek (100% bertumpuk).
const dataElement = document.getElementById('aspect-chart-data');

if (dataElement) {
    const data = JSON.parse(dataElement.textContent);

    const chart = new ApexCharts(document.querySelector('#aspect-chart'), {
        ...baseOptions(),
        chart: { ...baseOptions().chart, type: 'bar', height: 70 + data.length * 46, stacked: true, stackType: '100%' },
        series: [
            { name: 'Positif', data: data.map((d) => d.positive) },
            { name: 'Netral', data: data.map((d) => d.neutral) },
            { name: 'Negatif', data: data.map((d) => d.negative) },
        ],
        yaxis: { labels: { maxWidth: 230 } },
        xaxis: { categories: data.map((d) => d.name), labels: { formatter: (v) => `${Math.round(v)}%` }, axisBorder: { show: false }, axisTicks: { show: false } },
        colors: [sentimentColors.positive, sentimentColors.neutral, sentimentColors.negative],
        plotOptions: { bar: { horizontal: true, barHeight: '62%', borderRadius: 4, borderRadiusApplication: 'end' } },
        legend: { ...baseOptions().legend, position: 'top', horizontalAlign: 'right' },
        tooltip: { ...baseOptions().tooltip, y: { formatter: (v) => `${v} ulasan` } },
        dataLabels: { enabled: false },
    });

    chart.render();
    syncWithTheme([chart]);
}
