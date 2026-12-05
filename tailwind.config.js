export default {
    content: [
        './resources/views/**/*.blade.php',
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
    ],
    theme: {
        extend: {
            colors: {
                bakery: {
                    navy: '#1e293b',
                    gold: '#fbbf24',
                    cream: '#fef3c7',
                    paper: '#faf9f5',
                },
            },
        },
    },
    plugins: [],
};
