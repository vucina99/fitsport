import { defineConfig, devices } from '@playwright/test';

const baseURL = process.env.E2E_BASE_URL ?? 'http://127.0.0.1:8010';

/**
 * Every spec starts with a stored "reject" choice so the cookie banner does not
 * cover what the older specs click or photograph. consent.spec.ts clears it to
 * test the banner itself.
 */
const answeredConsent = {
    cookies: [
        {
            name: 'fs_consent',
            value: encodeURIComponent(
                JSON.stringify({ v: 1, analytics: false, marketing: false, ts: '2026-11-22T00:00:00.000Z' }),
            ),
            domain: new URL(baseURL).hostname,
            path: '/',
            expires: -1,
            httpOnly: false,
            secure: false,
            sameSite: 'Lax' as const,
        },
    ],
    origins: [],
};

export default defineConfig({
    testDir: 'tests/e2e',
    globalSetup: './tests/e2e/global-setup.ts',
    timeout: 45_000,
    fullyParallel: false,
    workers: 1,
    retries: 0,
    reporter: [['list'], ['html', { open: 'never' }]],
    use: { baseURL, trace: 'retain-on-failure', screenshot: 'only-on-failure', storageState: answeredConsent },
    projects: [
        { name: 'desktop', use: { ...devices['Desktop Chrome'], viewport: { width: 1440, height: 900 } } },
        { name: 'mobile', use: { ...devices['Pixel 7'] } },
    ],
});
