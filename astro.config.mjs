import {defineConfig} from 'astro/config';
import tailwind from '@tailwindcss/vite';

export default defineConfig({
  site: 'https://dismaskarimi.com',
  base: '/',
  vite: { plugins: [tailwind()] },
  build: { inlineStylesheets: 'always' },
});
