import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import react from '@vitejs/plugin-react';
import tailwindcss from '@tailwindcss/vite';
import { resolve } from 'node:path';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/js/app.tsx'],
            refresh: true,
        }),
        react(),
        tailwindcss(),
    ],
    resolve: {
        alias: {
            '@': resolve(__dirname, 'resources/js'),
        },
    },
    build: {
        rollupOptions: {
            output: {
                // Split the heavy, lazily-loaded libraries into their own chunks so they
                // never weigh down the initial route (Arch §10.4, §20.2). Only triggers
                // once a sprint actually imports them.
                manualChunks(id: string) {
                    if (id.includes('node_modules')) {
                        // apexcharts AND its React wrapper both belong in the charts chunk so the
                        // whole charting stack stays off the initial route (React.lazy + this).
                        if (id.includes('apexcharts')) return 'apexcharts';
                        if (id.includes('mathjs')) return 'mathjs';
                        if (id.includes('react-grid-layout')) return 'react-grid-layout';
                    }
                    return undefined;
                },
            },
        },
    },
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
