import { defineConfig, devices } from '@playwright/test';

/**
 * Browser checks intentionally target an already-running, isolated FINEX
 * environment. Credentials are supplied by the operator through the test
 * itself or an approved auth state; none are stored in the repository.
 */
export default defineConfig({
    testDir: './tests/Browser',
    timeout: 30_000,
    expect: { timeout: 10_000 },
    fullyParallel: false,
    forbidOnly: !!process.env.CI,
    retries: process.env.CI ? 2 : 0,
    reporter: process.env.CI ? 'dot' : 'list',
    use: {
        baseURL: process.env.E2E_BASE_URL ?? 'https://finex.test',
        ignoreHTTPSErrors: true,
        trace: 'retain-on-failure',
        screenshot: 'only-on-failure',
        video: 'retain-on-failure',
    },
    projects: [
        {
            name: 'chromium',
            use: { ...devices['Desktop Chrome'] },
        },
    ],
});
