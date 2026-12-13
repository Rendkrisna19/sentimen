import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/*
 * Palet warna Sistem Analisis Sentimen RSUD.
 *
 * - brand    : biru royal, warna utama (menu aktif, judul, tombol).
 * - accent   : hijau toska, warna pendamping (logo, highlight).
 * - navy     : biru gelap untuk bar status dan sidebar mode gelap.
 * - positive / negative / neutral : warna tetap untuk label sentimen,
 *   dipakai konsisten di badge, grafik, dan laporan.
 * - canvas / surface / ink / muted / line : token permukaan yang berganti
 *   otomatis antara mode terang dan gelap (lihat resources/css/app.css).
 */
const token = (name) => `rgb(var(--${name}) / <alpha-value>)`;

/** @type {import('tailwindcss').Config} */
export default {
    darkMode: 'class',

    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.js',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['Poppins', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                brand: {
                    50: '#EEF3FF',
                    100: '#DCE6FE',
                    200: '#B9CCFD',
                    300: '#8AA9FA',
                    400: '#5B82F4',
                    500: '#3461EA',
                    600: '#1F4FD8',
                    700: '#1A40B0',
                    800: '#1A378C',
                    900: '#1B316F',
                    950: '#121E43',
                },
                accent: {
                    50: '#EBFBF7',
                    100: '#CFF5EB',
                    200: '#A2EBD9',
                    300: '#68DAC2',
                    400: '#33C2A7',
                    500: '#16A68D',
                    600: '#0E8573',
                    700: '#106A5D',
                    800: '#12554B',
                    900: '#13463F',
                },
                navy: {
                    700: '#1E2A44',
                    800: '#162034',
                    900: '#0F1726',
                    950: '#0A101C',
                },
                positive: { DEFAULT: '#22B07D', soft: '#E3F6EE', strong: '#17895F' },
                negative: { DEFAULT: '#F0592A', soft: '#FDEAE3', strong: '#C9431A' },
                neutral: { DEFAULT: '#F4B740', soft: '#FDF4E1', strong: '#B9831A' },
                chart: {
                    purple: '#8B7FE8',
                    sky: '#2E9BE6',
                },
                canvas: token('canvas'),
                surface: token('surface'),
                'surface-2': token('surface-2'),
                ink: token('ink'),
                muted: token('muted'),
                line: token('line'),
            },
            boxShadow: {
                card: '0 1px 2px rgb(16 24 40 / 0.04), 0 4px 16px rgb(16 24 40 / 0.06)',
                'card-hover': '0 2px 4px rgb(16 24 40 / 0.06), 0 12px 28px rgb(16 24 40 / 0.10)',
                brand: '0 8px 20px -6px rgb(31 79 216 / 0.55)',
            },
            borderRadius: {
                xl: '0.875rem',
            },
        },
    },

    plugins: [forms],
};
