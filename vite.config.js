/// <reference types="vitest/config" />
import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import { storybookTest } from '@storybook/addon-vitest/vitest-plugin';
import { playwright } from '@vitest/browser-playwright';
const dirname = typeof __dirname !== 'undefined' ? __dirname : path.dirname(fileURLToPath(import.meta.url));

// More info at: https://storybook.js.org/docs/next/writing-tests/integrations/vitest-addon
export default defineConfig({
  // Laravel serves the public directory; Vite must not copy public/ into public/build.
  publicDir: false,
  server: {
    host: '0.0.0.0',
    port: 5173,
    cors: true,
    hmr: {
      host: 'localhost',
    },
    watch: {
      ignored: [
        '**/storage/**',
        '**/.git/**',
        '**/node_modules/**',
        '**/.phpunit.result.cache',
        '**/scratch/**',
        '**/tests/**',
        '**/*.log',
        '**/vendor/**',
      ],
    },
    headers: {
      'Access-Control-Allow-Origin': '*',
      'Access-Control-Allow-Methods': 'GET, POST, PUT, DELETE, PATCH, OPTIONS',
      'Access-Control-Allow-Headers': 'X-Requested-With, content-type, Authorization',
    },
  },
  plugins: [laravel({
    input: [
      'resources/css/app.css', 
      'resources/js/app.js', 
      'resources/js/landing.js',
      'resources/js/csp-actions.js',
      'resources/js/echo.js',
      'resources/js/mobile/app.js',
      'resources/js/mobile/pages/homePage.js',
      'resources/js/mobile/pages/videosPage.js',
      'resources/js/mobile/pages/doctorProfilePage.js',
      'resources/js/mobile/pages/bookingPage.js',
      'resources/js/mobile/pages/onboardingPage.js',
      'resources/js/mobile/pages/gatewayPage.js',
      'resources/js/mobile/pages/activeDoctorPage.js',
      'resources/js/mobile/pages/workspaceSelectorPage.js',
      'resources/js/mobile/pages/scanWorkspaceQrPage.js',
      'resources/js/mobile/pages/loginPage.js',
      'resources/js/mobile/pages/loginOtpPage.js',
      'resources/js/mobile/pages/registerPage.js',
      'resources/js/mobile/pages/forgotPasswordPage.js',
      'resources/js/mobile/pages/newPasswordPage.js',
      'resources/js/mobile/pages/forceChangePasswordPage.js',
      'resources/js/mobile/pages/completeProfilePage.js',
      'resources/js/mobile/pages/servicesPage.js',
      'resources/js/mobile/pages/authWelcomePage.js',
      'resources/js/mobile/pages/preferencesPage.js'
    ],
    refresh: [
      'resources/views/**',
      'routes/**',
      'app/View/Components/**',
      'lang/**',
    ]
  })],
  test: {
    projects: [{
      extends: true,
      plugins: [
      // The plugin will run tests for the stories defined in your Storybook config
      // See options at: https://storybook.js.org/docs/next/writing-tests/integrations/vitest-addon#storybooktest
      storybookTest({
        configDir: path.join(dirname, '.storybook')
      })],
      test: {
        name: 'storybook',
        browser: {
          enabled: true,
          headless: true,
          provider: playwright({}),
          instances: [{
            browser: 'chromium'
          }]
        }
      }
    }]
  }
});
