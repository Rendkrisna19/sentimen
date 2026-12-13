// Satu baris kamus: ubah kata langsung di tabel tanpa memuat ulang halaman.

export default ({ url, word, replacement }) => ({
    word,
    replacement,
    form: { word, replacement },
    editing: false,
    saving: false,
    error: '',

    start() {
        this.form = { word: this.word, replacement: this.replacement };
        this.error = '';
        this.editing = true;
    },

    cancel() {
        this.editing = false;
        this.error = '';
    },

    async save() {
        if (this.saving) return;
        this.saving = true;
        this.error = '';

        try {
            const { data } = await window.axios.patch(url, this.form);
            this.word = data.word;
            this.replacement = data.replacement ?? null;
            this.editing = false;
        } catch (error) {
            const errors = error.response?.data?.errors;
            this.error = errors?.word?.[0] ?? errors?.replacement?.[0] ?? 'Gagal menyimpan. Coba lagi.';
        } finally {
            this.saving = false;
        }
    },
});
