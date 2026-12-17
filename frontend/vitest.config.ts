import { defineConfig } from 'vitest/config';

// Business logic only: no DOM, no React, no network.
export default defineConfig({ test: { include: ['packages/*/test/**/*.test.ts'], environment: 'node' } });
