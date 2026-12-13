// Menjalankan preprocessing bertahap: browser memanggil /preprocessing/run berulang
// (satu batch per permintaan) sampai tidak ada ulasan tersisa. Cara ini menjaga setiap
// permintaan tetap singkat sehingga tidak terkena batas waktu server, dan progress bisa ditampilkan.

export default ({ runUrl, statusUrl, total, pending }) => ({
    online: null,
    running: false,
    finished: false,
    processed: 0,
    target: 0,
    elapsed: 0,
    error: '',
    total,
    pending,

    init() {
        this.checkStatus();
    },

    get percent() {
        return this.target ? Math.min(100, Math.round((this.processed / this.target) * 100)) : 0;
    },

    async checkStatus() {
        this.online = null;
        try {
            const { data } = await window.axios.get(statusUrl);
            this.online = data.online;
        } catch {
            this.online = false;
        }
    },

    async start(reprocess) {
        this.running = true;
        this.finished = false;
        this.error = '';
        this.processed = 0;
        this.target = reprocess ? this.total : this.pending;

        const startedAt = performance.now();
        let afterId = 0;

        try {
            while (true) {
                const { data } = await window.axios.post(runUrl, { after_id: afterId, reprocess });
                this.processed += data.processed;
                afterId = data.last_id;
                if (data.remaining === 0 || data.processed === 0) break;
            }

            this.elapsed = ((performance.now() - startedAt) / 1000).toFixed(1);
            this.finished = true;
            setTimeout(() => window.location.reload(), 1500);
        } catch (error) {
            this.error = error.response?.data?.message ?? 'Terjadi kesalahan saat memproses data. Coba lagi.';
            if (error.response?.status === 503) this.online = false;
        } finally {
            this.running = false;
        }
    },
});
