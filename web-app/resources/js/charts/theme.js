// Warna dan opsi dasar ApexCharts yang mengikuti palet aplikasi.

export const sentimentColors = {
    positive: '#22B07D',
    neutral: '#F4B740',
    negative: '#F0592A',
};

export const brandColors = {
    primary: '#1F4FD8',
    light: '#8AA9FA',
    accent: '#16A68D',
    purple: '#8B7FE8',
    sky: '#2E9BE6',
};

// Ambil token CSS (mis. --muted) sebagai warna rgb() sesuai mode aktif.
export const cssColor = (name) =>
    `rgb(${getComputedStyle(document.documentElement).getPropertyValue(`--${name}`).trim().split(' ').join(',')})`;

export function baseOptions() {
    return {
        chart: {
            fontFamily: 'Poppins, ui-sans-serif, system-ui, sans-serif',
            foreColor: cssColor('muted'),
            toolbar: { show: false },
            zoom: { enabled: false },
            background: 'transparent',
        },
        grid: { borderColor: cssColor('line'), strokeDashArray: 4 },
        legend: { labels: { colors: cssColor('ink') }, markers: { strokeWidth: 0, offsetX: -4 }, itemMargin: { horizontal: 12 } },
        tooltip: { theme: document.documentElement.classList.contains('dark') ? 'dark' : 'light' },
        dataLabels: { enabled: false },
    };
}

// Perbarui warna teks dan grid semua grafik saat tema berganti.
export function syncWithTheme(charts) {
    window.addEventListener('theme-changed', () => {
        charts.forEach((chart) => chart.updateOptions(baseOptions(), false, false));
    });
}
