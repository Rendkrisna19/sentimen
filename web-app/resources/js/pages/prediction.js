import liveTable from '../components/live-table';
import predictSingle from '../components/predict-single';

window.Alpine.data('predictSingle', predictSingle);

// Halaman detail hasil: filter tanpa reload (tidak berpengaruh di halaman utama).
liveTable({ form: '#batch-filters', target: '#batch-results' });
