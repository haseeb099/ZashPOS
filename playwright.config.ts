import { defineConfig, devices } from '@playwright/test';
import { config } from 'dotenv';

/**
 * Load Laravel's .env file so variables like APP_URL, TEST_USERNAME,
 * and TEST_PASSWORD are available to Playwright without needing to
 * export them manually in the shell first.
 */
config(); // reads .env from the project root

/**
 * NexoPOS Playwright Configuration
 * @see https://playwright.dev/docs/test-configuration
 */
export default defineConfig({
    testDir: './playwright',
    timeout: 90_000,
    expect: {
        timeout: 15_000,
    },
    fullyParallel: true,
    forbidOnly: !!process.env.CI,
    retries: process.env.CI ? 2 : 0,
    workers: process.env.CI ? 1 : undefined,
    reporter: [
        ['list'],
        ['html', { outputFolder: 'playwright-report', open: 'never' }],
    ],
    use: {
        baseURL: process.env.APP_URL || 'http://localhost:8000',
        ignoreHTTPSErrors: true,
        screenshot: 'only-on-failure',
        video: 'retain-on-failure',
        trace: 'retain-on-failure',
        headless: true,
    },
    projects: [
        /**
         * Authentication setup — runs first to save session state.
         * Other projects depend on this to skip re-logging-in.
         */
        {
            name: 'setup',
            testMatch: /.*\.setup\.ts/,
        },

        /**
         * Chromium - main browser for all tests.
         * Uses previously saved authentication state.
         */
        {
            name: 'chromium',
            testIgnore: [/auth\.spec\.ts/, /oxen-launcher\.spec\.ts/],
            use: {
                ...devices['Desktop Chrome'],
                storageState: 'playwright/.auth/user.json',
            },
            dependencies: ['setup'],
        },

        /**
         * Oxen launcher tests mock the page and need the module build.
         * They skip when that build is absent, and they do not log in.
         */
        {
            name: 'oxen',
            testMatch: /oxen-launcher\.spec\.ts/,
            use: {
                ...devices['Desktop Chrome'],
                storageState: { cookies: [], origins: [] },
            },
        },

        /**
         * Sign-in specs use a fresh context. Logging in again on the shared
         * storageState regenerates that session and logs the other tests out.
         */
        {
            name: 'signin',
            testMatch: /auth\.spec\.ts/,
            use: {
                ...devices['Desktop Chrome'],
                storageState: { cookies: [], origins: [] },
            },
            dependencies: ['setup'],
        },
    ],
    outputDir: 'playwright-results/',
});
