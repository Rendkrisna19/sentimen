import liveTable from '../components/live-table';

liveTable();

// Satu listener untuk semua tombol hapus (event delegation), sehingga tetap berfungsi
// setelah isi tabel diganti lewat AJAX.
document.addEventListener('click', (event) => {
    const button = event.target.closest('[data-delete]');
    if (!button) return;

    window.dispatchEvent(new CustomEvent('confirm', {
        detail: {
            action: button.dataset.delete,
            title: 'Hapus ulasan ini?',
            message: `Ulasan dari ${button.dataset.name} beserta labelnya akan dihapus permanen.`,
        },
    }));
});
