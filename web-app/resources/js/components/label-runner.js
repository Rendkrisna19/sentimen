// Pelabelan otomatis bertahap: memanggil /labeling/auto berulang sampai tidak ada ulasan tersisa
// (metode rating selesai dalam satu panggilan, leksikon dipecah per batch).

export default ({ runUrl, statusUrl, unpreprocessed, total }) => ({
    method: 'rating',
    scope: 'pending',
    online: null,
    running: false,
    finished: false,
    processed: 0,
    elapsed: 0,
    error: '',
    unpreprocessed,
    total,

    init() {
        this.checkStatus();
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

    async start() {
        this.running = true;
        this.finished = false;
        this.error = '';
        this.processed = 0;

        const startedAt = performance.now();
        let afterId = 0;

        try {
            while (true) {
                const { data } = await window.axios.post(runUrl, { method: this.method, scope: this.scope, after_id: afterId });
                this.processed += data.processed;
                afterId = data.last_id;
                if (data.remaining === 0 || data.processed === 0) break;
            }

            this.elapsed = ((performance.now() - startedAt) / 1000).toFixed(1);
            this.finished = true;
            setTimeout(() => window.location.reload(), 1500);
        } catch (error) {
            this.error = error.response?.data?.message ?? 'Terjadi kesalahan saat melabeli data. Coba lagi.';
            if (error.response?.status === 503) this.online = false;
        } finally {
            this.running = false;
        }
    },
});
