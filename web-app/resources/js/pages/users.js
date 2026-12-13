import liveTable from '../components/live-table';

liveTable({ form: '#user-filters', target: '#user-results' });

// Tombol hapus (event delegation, tetap berfungsi setelah tabel dimuat ulang lewat AJAX)
document.addEventListener('click', (event) => {
    const button = event.target.closest('[data-delete]');
    if (!button) return;

    window.dispatchEvent(new CustomEvent('confirm', {
        detail: {
            action: button.dataset.delete,
            title: 'Hapus pengguna?',
            message: `Akun ${button.dataset.name} dihapus permanen dan tidak dapat masuk lagi.`,
        },
    }));
});
