import process from 'node:process'
import { defineConfig, devices } from '@playwright/test'

/**
 * Lit les variables d'environnement depuis un fichier.
 * https://github.com/motdotla/dotenv
 */
// require('dotenv').config();

/**
 * Voir https://playwright.dev/docs/test-configuration.
 */
export default defineConfig({
  testDir: './e2e',
  /* Durée maximale d'un test. */
  timeout: 30 * 1000,
  expect: {
    /**
     * Durée maximale d'attente de expect().
     * Par exemple dans `await expect(locator).toHaveText();`
     */
    timeout: 5000,
  },
  /* En CI, échoue si un test.only a été oublié dans le code. */
  forbidOnly: !!process.env.CI,
  /* Nouvelles tentatives en CI seulement */
  retries: process.env.CI ? 2 : 0,
  /* Pas de tests en parallèle en CI. */
  workers: process.env.CI ? 1 : undefined,
  /* Format du rapport. Voir https://playwright.dev/docs/test-reporters */
  reporter: 'html',
  /* Réglages communs à tous les projets ci-dessous. Voir https://playwright.dev/docs/api/class-testoptions. */
  use: {
    /* Durée maximale d'une action comme `click()`. 0 par défaut (aucune limite). */
    actionTimeout: 0,
    /* URL de base des actions comme `await page.goto('/')`. */
    baseURL: process.env.CI ? 'http://localhost:4173' : 'http://localhost:5173',

    /* Enregistre une trace quand un test échoué est relancé. Voir https://playwright.dev/docs/trace-viewer */
    trace: 'on-first-retry',

    /* Sans interface graphique en CI seulement */
    headless: !!process.env.CI,
  },

  /* Projets pour les principaux navigateurs */
  projects: [
    {
      name: 'chromium',
      use: {
        ...devices['Desktop Chrome'],
      },
    },
    {
      name: 'firefox',
      use: {
        ...devices['Desktop Firefox'],
      },
    },
    {
      name: 'webkit',
      use: {
        ...devices['Desktop Safari'],
      },
    },

    /* Tests sur des écrans mobiles. */
    // {
    //   name: 'Mobile Chrome',
    //   use: {
    //     ...devices['Pixel 5'],
    //   },
    // },
    // {
    //   name: 'Mobile Safari',
    //   use: {
    //     ...devices['iPhone 12'],
    //   },
    // },

    /* Tests sur les navigateurs du marché. */
    // {
    //   name: 'Microsoft Edge',
    //   use: {
    //     channel: 'msedge',
    //   },
    // },
    // {
    //   name: 'Google Chrome',
    //   use: {
    //     channel: 'chrome',
    //   },
    // },
  ],

  /* Dossier des fichiers produits par les tests : captures, vidéos, traces, etc. */
  // outputDir: 'test-results/',

  /* Démarre le serveur local avant les tests */
  webServer: {
    /**
     * Serveur de développement par défaut, pour un retour plus rapide.
     * Serveur de prévisualisation en CI, pour des tests plus réalistes.
     * Playwright réutilise le serveur local s'il est déjà démarré.
     */
    command: process.env.CI ? 'npm run preview' : 'npm run dev',
    port: process.env.CI ? 4173 : 5173,
    reuseExistingServer: !process.env.CI,
  },
})
