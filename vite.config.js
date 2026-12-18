import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import react from '@vitejs/plugin-react';
import path from 'path';

export default defineConfig({
  resolve: {
    alias: {
      '@': path.resolve(__dirname, './resources/js'),
    },
  },
  server: {
    host: '0.0.0.0',
    fs: {
      // Vite replaces its default deny list when a project supplies one.
      deny: [
        '.env',
        '.env.*',
        '*.{crt,pem,key,p12,pfx,cer,der}',
        '.npmrc',
        '.yarnrc.yml',
        '**/.git/**',
        '**/.postgres/**',
      ],
    },
    watch: {
      ignored: ['**/.postgres/**', '**/.racket/**'],
    },
    hmr: {
      host: 'localhost',
    },
  },
  css: {
    preprocessorOptions: {
      scss: {
        api: 'modern-compiler',
        silenceDeprecations: ['import', 'global-builtin', 'color-functions', 'if-function'],
      },
    },
  },
  plugins: [
    laravel({
      input: [
        'resources/js/app.tsx',
        'resources/js/bootstrap.js',
        'resources/js/custom.js',
        'resources/js/hljs.js',
        'resources/js/editor.js',
        'resources/sass/app.scss',
      ],
      refresh: true,
    }),
    react(),
  ],
});
