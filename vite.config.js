import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

// Two isolated bundles: the public site never loads admin assets and vice versa.
// All assets are self-hosted; no third-party runtime scripts or fonts.
export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/site/app.css',
                'resources/js/site/app.js',
                'resources/css/admin/app.css',
                'resources/js/admin/app.js',
            ],
            refresh: true,
        }),
        tailwindcss(),
    ],
    build: {
        sourcemap: false,
    },
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
