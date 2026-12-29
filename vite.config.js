import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/admin.css',
                'resources/css/app.css',
                'resources/js/app.js',
                'resources/js/cbt/banksoal/editor.js',
                'resources/js/cbt/banksoal/detail.js',
                'resources/js/cbt/banksoal/add.js',
                'resources/js/cbt/banksoal/import.js',
                'resources/js/cbt/banksoal/cleanup.js',
                'resources/js/cbt/banksoal/cetak.js',
            ],
            refresh: true,
        }),
        tailwindcss(),
    ],
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
