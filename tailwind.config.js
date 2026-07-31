import defaultTheme from 'tailwindcss/defaultTheme';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/**/*.blade.php',
        './resources/**/*.js',
        './resources/**/*.vue',
    ],
    theme: {
        extend: {
            fontFamily: {
                sans: ['Figtree', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                // Identitas Kuttab: hijau sebagai warna utama, emas sebagai aksen.
                kuttab: {
                    50: '#eefbf3',
                    100: '#d6f5e2',
                    200: '#b0e9c9',
                    300: '#7dd7a9',
                    400: '#46bd84',
                    500: '#22a068',
                    600: '#158053',
                    700: '#126745',
                    800: '#125138',
                    900: '#104330',
                },
                emas: {
                    400: '#e3b23c',
                    500: '#c9962a',
                },
            },
        },
    },
    plugins: [],
};
