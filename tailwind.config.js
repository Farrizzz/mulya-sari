export default {
    content: [
        './resources/views/**/*.blade.php',
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
    ],
    theme: {
        extend: {
            fontFamily: {
                display: ['Fraunces', 'Georgia', 'serif'],
                sans: ['"Plus Jakarta Sans"', 'ui-sans-serif', 'system-ui', 'sans-serif'],
            },
            colors: {
                bakery: {
                    paper: '#FAF8F4',
                    crust: '#F6C453',
                    crumb: '#FEF3C7',
                    navy: '#20345B',
                    navyDark: '#162440',
                },
            },
        },
    },
    plugins: [],
};
