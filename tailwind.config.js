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
                sans: ['"Sarabun"', '"Noto Sans Thai"', 'ui-sans-serif', 'system-ui', 'sans-serif'],
            },
            colors: {
                hospital: {
                    teal: '#0F766E',
                    blue: '#0284C7',
                },
            },
        },
    },
    plugins: [],
};
