import ApexCharts from 'apexcharts';
import { baseOptions, brandColors, sentimentColors, syncWithTheme, cssColor } from '../charts/theme';

// --- Filter: setiap perubahan dropdown langsung diterapkan ---------------------------------------
window.Alpine.data('dashboardFilters', ({ period }) => ({
    period,

    onChange(event) {
        const el = event.target;

        if (el.name === 'period') {
            this.period = el.value;
            if (el.value === 'custom') {
                // Tampilkan isian tanggal; kirim setelah kedua tanggal terisi.
                this.$nextTick(() => this.$refs.from?.focus());
                if (!this.$refs.from.value || !this.$refs.to.value) return;
            }
        }

        if (el.type === 'date' && !(this.$refs.from.value && this.$refs.to.value)) return;

        this.$root.requestSubmit();
    },
}));

// --- Grafik ---------------------------------------------------------------------------------------
const dataElement = document.getElementById('dashboard-data');

if (dataElement) {
    const data = JSON.parse(dataElement.textContent);
    const order = ['positive', 'neutral', 'negative'];
    const names = { positive: 'Positif', neutral: 'Netral', negative: 'Negatif' };
    const colors = order.map((key) => sentimentColors[key]);
    const charts = [];

    // Distribusi sentimen (donut)
    const donutElement = document.querySelector('#chart-distribution');
    let donut = null;
    if (donutElement) {
        donut = new ApexCharts(donutElement, {
            ...baseOptions(),
            chart: { ...baseOptions().chart, type: 'donut', height: 300 },
            series: order.map((key) => data.distribution[key]),
            labels: order.map((key) => names[key]),
            colors,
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
                                label: 'Ulasan berlabel',
                                fontSize: '12px',
                                color: cssColor('muted'),
                                formatter: (w) => w.globals.seriesTotals.reduce((a, b) => a + b, 0).toLocaleString('id-ID'),
                            },
                        },
                    },
                },
            },
        });
        charts.push(donut);
    }

    // Tren sentimen per bulan/tahun
    const trendElement = document.querySelector('#chart-trend');
    let trend = null;
    if (trendElement) {
        const rows = data.trend.rows;
        trend = new ApexCharts(trendElement, {
            ...baseOptions(),
            chart: { ...baseOptions().chart, type: 'line', height: 300 },
            series: order.map((key) => ({ name: names[key], data: rows.map((r) => r[key]) })),
            xaxis: {
                categories: rows.map((r) => r.label),
                axisBorder: { show: false },
                axisTicks: { show: false },
                labels: { rotate: -35, rotateAlways: rows.length > 10, style: { fontSize: '11px' } },
            },
            yaxis: { labels: { formatter: (v) => Math.round(v).toLocaleString('id-ID') } },
            colors: [brandColors.primary, brandColors.light, sentimentColors.negative],
            stroke: { curve: 'smooth', width: [3, 2, 2.5] },
            markers: { size: rows.length > 18 ? 0 : 4, strokeWidth: 2, strokeColors: cssColor('surface'), hover: { size: 6 } },
            legend: { ...baseOptions().legend, position: 'top', horizontalAlign: 'center' },
        });
        charts.push(trend);
    }

    // Sentimen berdasarkan rating (batang horizontal bertumpuk)
    const ratingElement = document.querySelector('#chart-rating');
    if (ratingElement) {
        const stars = [5, 4, 3, 2, 1];
        charts.push(new ApexCharts(ratingElement, {
            ...baseOptions(),
            chart: { ...baseOptions().chart, type: 'bar', height: 300, stacked: true },
            series: order.map((key) => ({ name: names[key], data: stars.map((star) => data.byRating[star][key]) })),
            xaxis: { categories: stars.map((star) => `${star} ★`), axisBorder: { show: false }, axisTicks: { show: false } },
            colors,
            plotOptions: { bar: { horizontal: true, barHeight: '55%', borderRadius: 4, borderRadiusApplication: 'end' } },
            legend: { ...baseOptions().legend, position: 'top', horizontalAlign: 'right' },
        }));
    }

    charts.forEach((chart) => chart.render());
    syncWithTheme(charts);

    // Warna yang bergantung pada latar kartu ikut berganti saat tema berubah.
    window.addEventListener('theme-changed', () => {
        donut?.updateOptions({
            stroke: { colors: [cssColor('surface')] },
            plotOptions: { pie: { donut: { labels: { value: { color: cssColor('ink') }, total: { color: cssColor('muted') } } } } },
        }, false, false);
        trend?.updateOptions({ markers: { strokeColors: cssColor('surface') } }, false, false);
    });
}
