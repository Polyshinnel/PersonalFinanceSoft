import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import react from '@vitejs/plugin-react';
import tailwindcss from '@tailwindcss/vite';

const port = Number(process.env.VITE_PORT ?? 5178);

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.jsx'],
            refresh: true,
        }),
        react(),
        tailwindcss(),
    ],
    server: {
        host: process.env.VITE_HOST ?? '127.0.0.1',
        port,
        strictPort: true,
        origin: `http://localhost:${port}`,
        cors: true,
        hmr: {
            host: 'localhost',
            port,
        },
        watch: {
            ignored: ['**/storage/framework/views/**'],
            usePolling: process.env.VITE_USE_POLLING === 'true',
        },
    },
});
