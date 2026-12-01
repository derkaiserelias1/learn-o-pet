import { defineConfig } from 'vite';
import react from '@vitejs/plugin-react';

// PHP serves the pages, so Vite only bundles src/ into dist/app.js.
export default defineConfig({
  plugins: [react()],
  publicDir: false,
  build: {
    outDir: 'dist',
    rollupOptions: {
      input: 'src/main.jsx',
      output: { entryFileNames: 'app.js' },
    },
  },
});
