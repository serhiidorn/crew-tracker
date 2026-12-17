import js from '@eslint/js';
import boundaries from 'eslint-plugin-boundaries';
import reactHooks from 'eslint-plugin-react-hooks';
import tseslint from 'typescript-eslint';

const features = ['absences', 'audit', 'auth', 'hours', 'invitation', 'map', 'money', 'overview', 'payroll', 'people', 'shift', 'sites', 'timesheets'];

export default tseslint.config(
    { ignores: ['dist', 'node_modules', '**/sw.js', 'eslint.config.js'] },
    js.configs.recommended,
    ...tseslint.configs.strict,
    { files: ['**/*.{ts,tsx}'], ...reactHooks.configs.flat.recommended },
    {
        files: ['packages/core/src/**'],
        rules: {
            // Business logic must run anywhere: no React, no network, no browser.
            'no-restricted-imports': ['error', { patterns: ['react', 'react-dom', '@tanstack/*', '@crew/api', 'zustand'] }],
            'no-restricted-globals': ['error', 'window', 'document', 'fetch', 'localStorage', 'navigator'],
        },
    },
    {
        files: ['apps/*/src/**/*.{ts,tsx}'],
        plugins: { boundaries },
        settings: {
            'import/resolver': { typescript: { project: './tsconfig.json' } },
            'boundaries/elements': [
                { type: 'feature', pattern: `apps/*/src/(${features.join('|')})` },
                { type: 'shared', pattern: 'apps/*/src/shared' },
                { type: 'ui', pattern: 'apps/*/src/ui' },
            ],
        },
        rules: {
            // Features do not know about each other.
            'boundaries/dependencies': ['error', {
                default: 'allow',
                policies: [
                    { from: { element: { type: 'feature' } }, disallow: [{ to: { element: { type: 'feature' } } }] },
                    { from: { element: { type: 'shared' } }, disallow: [{ to: { element: { type: 'feature' } } }] },
                    { from: { element: { type: 'ui' } }, disallow: [{ to: { element: { type: 'feature' } } }, { to: { element: { type: 'shared' } } }] },
                ],
            }],
            // And are used from outside only through index.ts.
            'no-restricted-imports': ['error', { patterns: [{ group: features.map((name) => `**/${name}/*`), message: 'Import a feature through its index.ts' }] }],
        },
    },
);
