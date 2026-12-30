import { fileURLToPath } from 'node:url'
import vue from '@vitejs/plugin-vue'
import laravel from 'laravel-vite-plugin'
import { defineConfig } from 'vite'

export default defineConfig({
  plugins: [laravel({ input: 'resources/js/app.js', refresh: true }), vue({ template: { transformAssetUrls: { base: null, includeAbsolute: false } } })],
  resolve: { alias: { '@': fileURLToPath(new URL('./resources/js', import.meta.url)) } },
  // Files of their own instead of data: addresses, so the security policy can stay strict.
  build: { assetsInlineLimit: 0, modulePreload: { polyfill: false } }
})
