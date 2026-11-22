import { expect, test } from '@playwright/test';

test.describe('admin', () => {
    test('there is no public registration', async ({ request }) => {
        for (const path of ['/register', '/admin/register', '/en/register']) {
            const response = await request.get(path);
            expect(response.status()).toBe(404);
        }
    });

    test('login page is noindex and rejects wrong credentials without hints', async ({ page }) => {
        const response = await page.goto('/admin/login');
        expect(response?.headers()['x-robots-tag']).toContain('noindex');
        await page.fill('#email', 'nobody@example.com');
        await page.fill('#password', 'wrong-password');
        await page.locator('button[type="submit"]').click();
        await expect(page.locator('.alert-danger')).toHaveText('Mejl adresa ili lozinka nisu ispravni.');
    });

    test('admin signs in, sees the dashboard and edits an FAQ entry', async ({ page, isMobile }) => {
        await page.goto('/admin/login');
        await page.fill('#email', process.env.E2E_ADMIN_EMAIL ?? 'e2e-admin@fitsport.test');
        await page.fill('#password', process.env.E2E_ADMIN_PASSWORD ?? 'e2e-local-only-password-2026');
        await page.locator('button[type="submit"]').click();

        await expect(page).toHaveURL(/\/admin$/);
        await expect(page.locator('.adm-top h1')).toHaveText('Kontrolna tabla');
        await expect(page.locator('.adm-stat').first()).toBeVisible();

        await page.goto('/admin/faqs');
        await page.locator('.adm-table a').first().click();
        await expect(page.locator('#question-sr')).toBeVisible();
        await page.locator('button[type="submit"]').click();
        await expect(page.locator('.adm-flash')).toBeVisible();

        if (isMobile) {
            // On phones the CMS menu is an off-canvas panel.
            await page.locator('.adm-menu-toggle').click();
            await expect(page.locator('#adm-side')).toHaveClass(/is-open/);
        }
        await page.locator('.adm-side__foot button').click();
        await expect(page).toHaveURL(/\/admin\/login$/);
    });
});
