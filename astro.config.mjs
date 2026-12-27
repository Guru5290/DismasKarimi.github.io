import {defineConfig} from 'astro/config';
import tailwind from '@tailwindcss/vite';
export default defineConfig({
 site:'https://guru5290.github.io',
 base:'/DismasKarimi.github.io/',
 vite:{plugins:[tailwind()]},build:{inlineStylesheets:'always'}
});
