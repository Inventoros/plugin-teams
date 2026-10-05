import { defineConfig, devices } from '@playwright/test';
import { fileURLToPath } from 'url';
import path from 'path';

/**
 * README screenshots of the Microsoft Teams pages. Run from the Inventoros root, with
 * the plugin installed at plugins/teams and activated, the E2E seeder run
 * and the app served:
 *
 *     php artisan db:seed --class=E2ETestSeeder --force
 *     php artisan plugin:activate teams
 *     php artisan serve --port=8000 &
 *     SCREENSHOTS=1 APP_URL=http://127.0.0.1:8000 npx playwright test -c plugins/teams/e2e/playwright.config.ts
 */
const here = path.dirname(fileURLToPath(import.meta.url));

export default defineConfig({
    testDir: here,
    testMatch: /.*\.spec\.ts/,
    fullyParallel: false,
    workers: 1,
    reporter: [['list']],
    timeout: 60000,
    expect: { timeout: 10000 },
    outputDir: path.join(here, 'test-results'),
    use: {
        baseURL: process.env.APP_URL || 'http://127.0.0.1:8000',
        trace: 'retain-on-failure',
    },
    projects: [
        { name: 'desktop', use: { ...devices['Desktop Chrome'], viewport: { width: 1280, height: 900 } } },
    ],
});
