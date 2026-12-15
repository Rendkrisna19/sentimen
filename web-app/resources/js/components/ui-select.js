// Dropdown buatan sendiri (pengganti <select> bawaan browser) yang tetap kompatibel dengan form:
//  - nilai disimpan pada <input type="hidden" name="..."> sehingga ikut terkirim saat form disubmit;
//  - setiap perubahan oleh pengguna memicu event "change" pada input itu (menggelembung ke form),
//    sehingga filter AJAX (live-table) dan filter dashboard bekerja tanpa perubahan;
//  - mendukung keyboard (panah, Home/End, Enter, Spasi, Esc, ketik huruf awal) dan atribut ARIA.

export default ({ value, items }) => ({
    value,
    items,
    open: false,
    active: -1,
    dropUp: false,
    typed: '',
    typedTimer: null,

    get current() {
        return this.items.find((item) => item.value === this.value);
    },

    get label() {
        return this.current?.label ?? this.items[0]?.label ?? '';
    },

    /** Teks abu-abu bila yang tampil adalah placeholder (mis. "Semua"). */
    get muted() {
        return this.current ? this.current.muted === true : false;
    },

    toggle() {
        this.open ? this.close() : this.show();
    },

    show() {
        if (this.open) return;

        // Buka ke atas bila ruang di bawah tombol tidak cukup.
        const rect = this.$refs.button.getBoundingClientRect();
        this.dropUp = window.innerHeight - rect.bottom < 280 && rect.top > 280;

        this.active = Math.max(0, this.items.findIndex((item) => item.value === this.value));
        this.open = true;
        this.$nextTick(() => this.reveal());
    },

    close(refocus = true) {
        this.open = false;
        this.active = -1;
        if (refocus) this.$refs.button.focus();
    },

    reveal() {
        this.$refs.list?.querySelectorAll('[role=option]')[this.active]?.scrollIntoView({ block: 'nearest' });
    },

    move(step) {
        if (!this.open) return this.show();
        this.active = (this.active + step + this.items.length) % this.items.length;
        this.reveal();
    },

    choose(index) {
        const item = this.items[index];
        if (!item) return;

        this.set(item.value, true);
        this.close();
    },

    set(value, emit) {
        this.value = value;
        this.$refs.input.value = value;
        if (emit) this.$refs.input.dispatchEvent(new Event('change', { bubbles: true }));
    },

    /** Dikembalikan ke pilihan kosong (atau pilihan pertama) oleh tombol Reset pada filter. */
    reset() {
        const blank = this.items.find((item) => item.value === '') ?? this.items[0];
        this.set(blank?.value ?? '', false);
    },

    onKeydown(event) {
        switch (event.key) {
            case 'ArrowDown': event.preventDefault(); this.move(1); break;
            case 'ArrowUp': event.preventDefault(); this.move(-1); break;
            case 'Home': if (this.open) { event.preventDefault(); this.active = 0; this.reveal(); } break;
            case 'End': if (this.open) { event.preventDefault(); this.active = this.items.length - 1; this.reveal(); } break;
            case 'Enter':
            case ' ':
                event.preventDefault();
                this.open ? this.choose(this.active) : this.show();
                break;
            case 'Escape': if (this.open) { event.preventDefault(); this.close(); } break;
            case 'Tab': this.close(false); break;
            default:
                // Ketik huruf awal untuk melompat ke pilihan yang cocok.
                if (event.key.length === 1 && !event.ctrlKey && !event.metaKey && !event.altKey) {
                    this.typed += event.key.toLowerCase();
                    clearTimeout(this.typedTimer);
                    this.typedTimer = setTimeout(() => (this.typed = ''), 600);

                    const index = this.items.findIndex((item) => item.label.toLowerCase().startsWith(this.typed));
                    if (index >= 0) {
                        if (this.open) { this.active = index; this.reveal(); } else this.choose(index);
                    }
                }
        }
    },
});
