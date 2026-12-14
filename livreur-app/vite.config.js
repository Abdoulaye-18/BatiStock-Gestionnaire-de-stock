import { defineConfig, loadEnv } from 'vite'
import vue from '@vitejs/plugin-vue'
import { VitePWA } from 'vite-plugin-pwa'

export default defineConfig(({ mode }) => {
  const env = loadEnv(mode, process.cwd(), '')
  // Adresse de Laravel pendant le développement (php artisan serve ou Laragon)
  const cible = env.VITE_API_TARGET || 'http://127.0.0.1:8000'

  return {
    base: '/livreur/',
    plugins: [
      vue(),
      VitePWA({
        registerType: 'autoUpdate',
        includeAssets: ['favicon.ico', 'favicon-mark.svg', 'logo.png', 'apple-touch-icon-180x180.png'],
        manifest: {
          name: 'BatiStock Livreur',
          short_name: 'BatiStock',
          description: 'Application de livraison BatiStock',
          lang: 'fr',
          theme_color: '#102A4C',
          background_color: '#F3F8FF',
          display: 'standalone',
          orientation: 'portrait',
          start_url: '/livreur/',
          scope: '/livreur/',
          icons: [
            { src: 'pwa-64x64.png', sizes: '64x64', type: 'image/png' },
            { src: 'pwa-192x192.png', sizes: '192x192', type: 'image/png' },
            { src: 'pwa-512x512.png', sizes: '512x512', type: 'image/png' },
            { src: 'maskable-icon-512x512.png', sizes: '512x512', type: 'image/png', purpose: 'maskable' },
          ],
        },
        workbox: {
          globPatterns: ['**/*.{js,css,html,svg,png,ico,woff2}'],
          navigateFallback: 'index.html',
          navigateFallbackDenylist: [/^\/api/, /^\/storage/],
          cleanupOutdatedCaches: true,
          runtimeCaching: [
            {
              // Photos de preuve déjà consultées
              urlPattern: ({ url }) => url.pathname.startsWith('/storage/'),
              handler: 'CacheFirst',
              options: { cacheName: 'preuves', expiration: { maxEntries: 60, maxAgeSeconds: 60 * 60 * 24 * 30 } },
            },
          ],
        },
      }),
    ],
    server: {
      proxy: {
        '/api': { target: cible, changeOrigin: true },
        '/storage': { target: cible, changeOrigin: true },
      },
    },
    build: { outDir: '../public/livreur', emptyOutDir: true },
  }
})