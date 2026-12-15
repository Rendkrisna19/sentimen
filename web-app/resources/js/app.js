import './bootstrap';

import Alpine from 'alpinejs';
import uiSelect from './components/ui-select';

// Toggle mode terang/gelap. Pilihan disimpan di localStorage dan
// diumumkan lewat event "theme-changed" supaya grafik ikut menyesuaikan warna.
Alpine.data('themeToggle', () => ({
    dark: document.documentElement.classList.contains('dark'),
    toggle() {
        this.dark = !this.dark;
        document.documentElement.classList.toggle('dark', this.dark);
        localStorage.setItem('theme', this.dark ? 'dark' : 'light');
        window.dispatchEvent(new CustomEvent('theme-changed', { detail: { dark: this.dark } }));
    },
}));

// Dropdown kustom dipakai di hampir semua halaman, jadi didaftarkan global.
Alpine.data('uiSelect', uiSelect);

window.Alpine = Alpine;

// Dijalankan saat DOMContentLoaded agar skrip halaman (yang dimuat setelah file ini) sempat
// mendaftarkan komponen Alpine miliknya lebih dulu.
document.addEventListener('DOMContentLoaded', () => Alpine.start());
