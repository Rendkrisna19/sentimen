import WordCloud from 'wordcloud';

// Menggambar word cloud pada canvas di dalam $container. list = [[kata, jumlah], ...] terurut menurun.
// Warna dipilih dari palet berdasarkan kata (bukan acak) agar gambar stabil saat digambar ulang.
export default function drawCloud(container, list, palette, height = 360) {
    container.innerHTML = '';

    if (!list.length) {
        container.innerHTML = '<p class="py-16 text-center text-sm text-muted">Belum ada kata untuk ditampilkan.</p>';
        return;
    }

    const ratio = window.devicePixelRatio || 1;
    const width = container.clientWidth || 600;
    const canvas = document.createElement('canvas');
    canvas.width = width * ratio;
    canvas.height = height * ratio;
    canvas.style.width = `${width}px`;
    canvas.style.height = `${height}px`;
    container.appendChild(canvas);

    const max = list[0][1];
    const hash = (word) => [...word].reduce((sum, ch) => sum + ch.charCodeAt(0), 0);

    WordCloud(canvas, {
        list,
        gridSize: Math.round(8 * ratio),
        weightFactor: (size) => (12 + 36 * Math.sqrt(size / max)) * ratio,
        fontFamily: 'Poppins, ui-sans-serif, sans-serif',
        fontWeight: '600',
        color: (word) => palette[hash(word) % palette.length],
        backgroundColor: 'rgba(0,0,0,0)',
        rotateRatio: 0.15,
        rotationSteps: 2,
        shrinkToFit: true,
        drawOutOfBound: false,
    });
}
