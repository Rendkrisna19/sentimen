import liveTable from '../components/live-table';
import dictRow from '../components/dict-row';

window.Alpine.data('dictRow', dictRow);

liveTable({ form: '#dict-filters', target: '#dict-results' });

// Tombol hapus (event delegation, tetap berfungsi setelah tabel dimuat ulang lewat AJAX)
document.addEventListener('click', (event) => {
    const button = event.target.closest('[data-delete]');
    if (!button) return;

    window.dispatchEvent(new CustomEvent('confirm', {
        detail: {
            action: button.dataset.delete,
            title: 'Hapus dari kamus?',
            message: `Kata “${button.dataset.name}” dihapus. Berlaku pada preprocessing berikutnya.`,
        },
    }));
});
