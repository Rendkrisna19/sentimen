// Satu baris pada tabel pelabelan: koreksi manual tanpa memuat ulang halaman.

export default ({ url, sentiment, source, score }) => ({
    sentiment,
    source,
    score,
    busy: false,

    async set(value) {
        if (this.busy || value === this.sentiment && this.source === 'manual') return;
        this.busy = true;
        const previous = { sentiment: this.sentiment, source: this.source, score: this.score };

        // Tampilkan perubahan lebih dulu; dikembalikan bila server menolak.
        Object.assign(this, { sentiment: value, source: 'manual', score: null });
        try {
            await window.axios.patch(url, { sentiment: value });
        } catch {
            Object.assign(this, previous);
        } finally {
            this.busy = false;
        }
    },

    async clear() {
        if (this.busy) return;
        this.busy = true;
        try {
            await window.axios.delete(url);
            Object.assign(this, { sentiment: null, source: null, score: null });
        } finally {
            this.busy = false;
        }
    },
});
