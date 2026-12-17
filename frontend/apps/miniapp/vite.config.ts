import { createHash } from 'node:crypto';
import { readFileSync } from 'node:fs';
import react from '@vitejs/plugin-react';
import tailwindcss from '@tailwindcss/vite';
import { defineConfig, type Plugin } from 'vite';

const BASE = '/app/';

/** Writes the service worker with the exact list of built files. Fonts for other alphabets are left out. */
function serviceWorker(): Plugin {
    return {
        name: 'crew-service-worker',
        apply: 'build',
        generateBundle(_, bundle) {
            const files = Object.keys(bundle).filter((name) => name.startsWith('assets/') && !/latin-ext|vietnamese|cyrillic-ext/.test(name));
            const version = createHash('sha256').update(files.join()).digest('hex').slice(0, 12);
            const source = readFileSync(new URL('./src/sw.js', import.meta.url), 'utf8')
                .replace("'crew-__VERSION__'", `'crew-${version}'`)
                .replace('= __FILES__', `= ${JSON.stringify([BASE, ...files.map((name) => BASE + name)])}`);
            this.emitFile({ type: 'asset', fileName: 'sw.js', source });
        },
    };
}

export default defineConfig({
    base: BASE,
    plugins: [react(), tailwindcss(), serviceWorker()],
    build: { outDir: '../../dist/app', emptyOutDir: true },
});
