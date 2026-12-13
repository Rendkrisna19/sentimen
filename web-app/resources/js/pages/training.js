import ApexCharts from 'apexcharts';
import { baseOptions, brandColors, sentimentColors, syncWithTheme } from '../charts/theme';

const data = JSON.parse(document.getElementById('training-chart-data').textContent);

const chart = new ApexCharts(document.querySelector('#training-chart'), {
    ...baseOptions(),
    chart: { ...baseOptions().chart, type: 'bar', height: 340 },
    series: [
        { name: 'Accuracy', data: data.map((d) => d.accuracy) },
        { name: 'F1-score', data: data.map((d) => d.f1) },
        { name: 'F1 Makro', data: data.map((d) => d.macro_f1) },
    ],
    xaxis: { categories: data.map((d) => d.label), labels: { rotate: -25, trim: true, style: { fontSize: '11px' } } },
    yaxis: { min: 0, max: 100, labels: { formatter: (v) => `${v}%` } },
    colors: [brandColors.primary, brandColors.accent, sentimentColors.neutral],
    plotOptions: { bar: { columnWidth: '60%', borderRadius: 4 } },
    dataLabels: { enabled: data.length <= 6, formatter: (v) => `${v}`, style: { fontSize: '11px' }, offsetY: -18 },
    legend: { ...baseOptions().legend, position: 'top', horizontalAlign: 'right' },
    tooltip: { ...baseOptions().tooltip, y: { formatter: (v) => `${v}%` } },
});

chart.render();
syncWithTheme([chart]);
