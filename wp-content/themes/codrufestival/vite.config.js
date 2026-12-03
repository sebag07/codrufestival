import { fileURLToPath } from 'node:url';
import { defineConfig } from 'vite';
import react from '@vitejs/plugin-react';

// The careers form and its shadcn/Radix dependencies ship as a second bundle so
// that only job pages download them. It reuses React from the main bundle
// (two React copies would break hooks), so it must load after react-islands.js.
const CAREERS_FORM_MODE = 'careers-form';

export default defineConfig(({ mode }) => {
  const isCareersForm = mode === CAREERS_FORM_MODE;

  return {
    plugins: [react()],
    resolve: {
      alias: {
        '@': fileURLToPath(new URL('./assets/react-islands/src', import.meta.url)),
      },
    },
    define: {
      'process.env.NODE_ENV': JSON.stringify('production'),
      'process.env': JSON.stringify({ NODE_ENV: 'production' }),
    },
    build: {
      emptyOutDir: false,
      outDir: 'assets/react-islands/dist',
      lib: {
        entry: isCareersForm ? 'assets/react-islands/src/careers-form.jsx' : 'assets/react-islands/src/main.jsx',
        name: isCareersForm ? 'CodruFestivalCareersForm' : 'CodruFestivalReactIslands',
        formats: ['iife'],
        fileName: () => (isCareersForm ? 'careers-form.js' : 'react-islands.js'),
        cssFileName: 'react-islands',
      },
      rollupOptions: {
        external: isCareersForm ? ['react', 'react-dom'] : [],
        output: {
          banner: 'var process = window.process || { env: { NODE_ENV: "production" } }; window.process = process;',
          globals: isCareersForm
            ? {
                react: 'CodruFestivalReactIslands.React',
                'react-dom': 'CodruFestivalReactIslands.ReactDOM',
              }
            : {},
          assetFileNames: (assetInfo) => {
            if (assetInfo.name === 'style.css') {
              return 'react-islands.css';
            }

            return '[name].[ext]';
          },
        },
      },
    },
  };
});
