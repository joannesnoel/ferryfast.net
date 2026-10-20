/* eslint-env node */

// Configuration for your app
// https://v2.quasar.dev/quasar-cli-vite/quasar-config-file

const { configure } = require('quasar/wrappers');
const path = require('path');

module.exports = configure(function (/* ctx */) {
  return {
    eslint: {
      warnings: false,
      errors: false,
    },

    boot: ['axios', 'auth'],

    css: ['app.scss'],

    extras: [
      'roboto-font',
      'mdi-v7',
    ],

    build: {
      target: {
        browser: ['es2019', 'edge88', 'firefox78', 'chrome87', 'safari13.1'],
        node: 'node20',
      },
      vueRouterMode: 'history',
      env: {
        API_URL: process.env.API_URL,
      },
      alias: {
        '@': path.resolve(__dirname, './src'),
        'src': path.resolve(__dirname, './src'),
        'components': path.resolve(__dirname, './src/components'),
        'layouts': path.resolve(__dirname, './src/layouts'),
        'pages': path.resolve(__dirname, './src/pages'),
        'stores': path.resolve(__dirname, './src/stores'),
        'services': path.resolve(__dirname, './src/services'),
        'types': path.resolve(__dirname, './src/types'),
        'composables': path.resolve(__dirname, './src/composables'),
      },
    },

    devServer: {
      port: 3000,
      open: false,
      // Disable HMR for reverse proxy access
      hot: false,
      liveReload: false,
      // Optional: point the dev server's /api at a remote backend, e.g.
      //   DEV_API_PROXY=http://192.168.0.241 DEV_API_HOST=ocean.ferryfast.net VITE_API_URL=/api/v1 quasar dev
      proxy: process.env.DEV_API_PROXY
        ? {
            '/api': {
              target: process.env.DEV_API_PROXY,
              changeOrigin: true,
              headers: process.env.DEV_API_HOST ? { Host: process.env.DEV_API_HOST } : undefined,
            },
          }
        : undefined,
    },

    framework: {
      // Use Material Design Icons for Quasar's own component icons too, so the
      // whole app shares one icon family.
      iconSet: 'mdi-v7',
      config: {
        brand: {
          primary: '#0B63B3', // deep ocean blue
          secondary: '#0E9F8E', // sea teal
          accent: '#F08C1F', // sunrise orange, used for infants/highlights
          dark: '#1D2A3A',
          'dark-page': '#121a24',
          positive: '#2E9E5B',
          negative: '#D64545',
          info: '#2F8FD6',
          warning: '#E9A23B',
        },
        notify: {
          position: 'top-right',
          timeout: 3000,
        },
        loading: {
          delay: 400,
          spinnerColor: 'primary',
        },
      },
      plugins: [
        'Notify',
        'Dialog',
        'Loading',
        'LocalStorage',
        'SessionStorage',
        'Meta',
      ],
    },

    animations: ['fadeIn', 'fadeOut', 'slideInUp', 'slideOutDown'],

    pwa: {
      workboxMode: 'generateSW',
      injectPwaMetaTags: true,
      swFilename: 'sw.js',
      manifestFilename: 'manifest.json',
      useCredentialsForManifestTag: false,

      extendGenerateSWOptions(cfg) {
        cfg.skipWaiting = true;
        cfg.clientsClaim = true;
      },

      manifest: {
        name: 'Ferry Fast',
        short_name: 'FerryTix',
        description: 'Book ferry tickets online - Fast, easy, and secure',
        display: 'standalone',
        orientation: 'portrait',
        background_color: '#ffffff',
        theme_color: '#0B63B3',
        start_url: '/',
        icons: [
          {
            src: 'icons/icon-128x128.png',
            sizes: '128x128',
            type: 'image/png',
          },
          {
            src: 'icons/icon-192x192.png',
            sizes: '192x192',
            type: 'image/png',
          },
          {
            src: 'icons/icon-256x256.png',
            sizes: '256x256',
            type: 'image/png',
          },
          {
            src: 'icons/icon-384x384.png',
            sizes: '384x384',
            type: 'image/png',
          },
          {
            src: 'icons/icon-512x512.png',
            sizes: '512x512',
            type: 'image/png',
          },
        ],
      },
    },

    sourceFiles: {
      rootComponent: 'src/App.vue',
      router: 'src/router/index',
      store: 'src/stores/index',
    },
  };
});
