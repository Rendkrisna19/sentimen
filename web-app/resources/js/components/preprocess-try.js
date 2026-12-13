// Panel "Coba Teks": mengirim satu kalimat ke layanan ML dan menampilkan hasil tiap tahap.

export default ({ url, stages }) => ({
    stages,
    text: '',
    result: null,
    loading: false,
    error: '',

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
        } catch (error) {
            this.result = null;
            this.error = error.response?.data?.errors?.text?.[0] ?? error.response?.data?.message ?? 'Gagal memproses teks.';
        } finally {
            this.loading = false;
        }
    },
});
