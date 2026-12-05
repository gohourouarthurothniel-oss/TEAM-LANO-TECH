export default {
    content: [
        "./resources/**/*.blade.php",
        "./resources/**/*.js",
        "./vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php",
    ],
    theme: {
        extend: {
            colors: {
                brand: { 50: "#eef6ff", 600: "#1d6fd6", 700: "#1556a8" },
            },
        },
    },
};
