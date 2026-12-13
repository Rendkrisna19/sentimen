// Prediksi satu kalimat lewat AJAX; hasil ditambahkan ke riwayat tanpa memuat ulang halaman.

export default ({ url, history, algorithm }) => ({
    algorithm,
    history,
    text: '',
    result: null,
    loading: false,
    error: '',
    labels: { positive: 'Positif', neutral: 'Netral', negative: 'Negatif' },

    pct(value) {
        return value === null || value === undefined ? '—' : `${(value * 100).toFixed(1).replace('.', ',')}%`;
    },

    badgeClass(sentiment) {
        return {
            positive: 'badge-positive',
            neutral: 'badge-neutral',
            negative: 'badge-negative',
        }[sentiment] ?? 'bg-surface-2 text-muted ring-1 ring-inset ring-line';
    },

    barClass(sentiment) {
        return { positive: 'bg-positive', neutral: 'bg-neutral', negative: 'bg-negative' }[sentiment];
    },

    async run() {
        this.error = '';
        if (!this.text.trim()) {
            this.error = 'Tulis kalimat ulasan terlebih dahulu.';
            return;
        }

        this.loading = true;
        try {
            const { data } = await window.axios.post(url, { text: this.text });
            this.result = data;
            this.history = [data, ...this.history].slice(0, 8);
        } catch (error) {
            this.result = null;
            this.error = error.response?.data?.errors?.text?.[0] ?? error.response?.data?.message ?? 'Gagal memprediksi. Coba lagi.';
        } finally {
            this.loading = false;
        }
    },
});
