import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.vue',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['Figtree', ...defaultTheme.fontFamily.sans],
                display: ['Fraunces', 'Georgia', 'serif'],
            },
            colors: {
                bone: '#F7F4EF',
                ivory: '#FFFEFC',
                ink: '#161310',
                verde: {
                    DEFAULT: '#167A45',
                    light: '#2E9A5E',
                    dark: '#0E5A30',
                },
            },
        },
    },

    plugins: [forms],
};