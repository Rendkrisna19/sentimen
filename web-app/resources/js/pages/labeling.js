import liveTable from '../components/live-table';
import labelRunner from '../components/label-runner';
import labelRow from '../components/label-row';

window.Alpine.data('labelRunner', labelRunner);
window.Alpine.data('labelRow', labelRow);

liveTable({ form: '#label-filters', target: '#label-results' });
