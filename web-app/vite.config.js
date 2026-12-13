import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/app.css',
                'resources/js/app.js',
                'resources/js/pages/dashboard.js',
                'resources/js/pages/reviews.js',
                'resources/js/pages/preprocessing.js',
                'resources/js/pages/labeling.js',
                'resources/js/pages/training.js',
                'resources/js/pages/aspects.js',
                'resources/js/pages/visualization.js',
                'resources/js/pages/prediction.js',
                'resources/js/pages/reports.js',
                'resources/js/pages/dictionary.js',
                'resources/js/pages/users.js',
            ],
            refresh: true,
        }),
    ],
});
