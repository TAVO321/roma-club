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
                bone: '#F4EBDD',
                ivory: '#FBF8F2',
                beige: '#E4D5BF',
                ink: '#080B09',
                'ink-soft': '#151A17',
                verde: {
                    DEFAULT: '#10C970',
                    light: '#5BE6A0',
                    dark: '#087A46',
                    deep: '#063B26',
                },
            },
        },
    },

    plugins: [forms],
};