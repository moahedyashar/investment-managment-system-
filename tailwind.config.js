import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';
import typography from '@tailwindcss/typography';

/** @type {import('tailwindcss').Config} */
export default {
    darkMode: 'class',
    content: [
        './resources/**/*.blade.php',
        './resources/**/*.js',
        './app/Livewire/**/*.php',
        './app/View/**/*.php',
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
    ],
    theme: {
        extend: {
            fontFamily: {
                sans: ['Inter', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                // Ink / navy — mirrors the Filament panel primary so the
                // portal and back-office read as one product.
                navy: {
                    50: '#f1f5f9',
                    100: '#e2e8f0',
                    200: '#c7d3e2',
                    300: '#9fb1cb',
                    400: '#6d85a8',
                    500: '#4a6388',
                    600: '#374e6e',
                    700: '#2b3d57',
                    800: '#1f2d42',
                    900: '#162133',
                    950: '#0d1421',
                },
                // Single warm accent.
                accent: {
                    50: '#fffbeb',
                    100: '#fef3c7',
                    200: '#fde68a',
                    300: '#fcd34d',
                    400: '#fbbf24',
                    500: '#f59e0b',
                    600: '#d97706',
                    700: '#b45309',
                    800: '#92400e',
                    900: '#78350f',
                    950: '#451a03',
                },
            },
        },
    },
    plugins: [forms, typography],
};
