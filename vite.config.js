import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/css/target-show.css', 'resources/js/target-show.js'],
            refresh: true,
        }),
    ],
});
