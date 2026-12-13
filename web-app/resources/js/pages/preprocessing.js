import liveTable from '../components/live-table';
import preprocessRunner from '../components/preprocess-runner';
import preprocessTry from '../components/preprocess-try';

// Komponen Alpine harus terdaftar sebelum Alpine.start() (dipanggil saat DOMContentLoaded, lihat app.js).
window.Alpine.data('preprocessRunner', preprocessRunner);
window.Alpine.data('preprocessTry', preprocessTry);

liveTable({ form: '#pre-filters', target: '#pre-results' });
