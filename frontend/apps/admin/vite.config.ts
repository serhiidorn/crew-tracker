import react from '@vitejs/plugin-react';
import tailwindcss from '@tailwindcss/vite';
import { defineConfig } from 'vite';

export default defineConfig({
    base: '/admin/',
    plugins: [react(), tailwindcss()],
    worker: { format: 'es' },
    build: { outDir: '../../dist/admin', emptyOutDir: true, chunkSizeWarningLimit: 1200 },
});
