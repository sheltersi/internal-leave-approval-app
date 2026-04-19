import laravel from 'laravel-vite-plugin';
import { defineConfig } from 'vite';

export default defineConfig({
     server: {
        host: '192.168.1.65', // Your Mac IP
    },
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js'],
            refresh: true,
        }),
    ],
});
