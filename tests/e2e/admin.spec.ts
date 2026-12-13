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

    test('admin signs in, sees only the inbox, news and users, and opens a news post', async ({ page, isMobile }) => {
        await page.goto('/admin/login');
        await page.fill('#email', process.env.E2E_ADMIN_EMAIL ?? 'e2e-admin@fitsport.test');
        await page.fill('#password', process.env.E2E_ADMIN_PASSWORD ?? 'e2e-local-only-password-2026');
        await page.locator('button[type="submit"]').click();

        await expect(page).toHaveURL(/\/admin$/);
        await expect(page.locator('.adm-top h1')).toHaveText('Kontrolna tabla');
        await expect(page.locator('.adm-stat').first()).toBeVisible();

        // Site content changes through code; the admin only holds the daily work (owner, 03.12.2026).
        const menu = page.locator('.adm-side__nav .adm-side__link');
        await expect(menu).toHaveCount(5);
        for (const label of ['Kontrolna tabla', 'Poruke', 'Žalbe i sugestije', 'Novosti', 'Korisnici']) {
            await expect(menu.filter({ hasText: label })).toHaveCount(1);
        }
        const gone = await page.request.get('/admin/faqs');
        expect(gone.status()).toBe(404);

        await page.goto('/admin/news/create');
        await expect(page.locator('#cover')).toHaveAttribute('type', 'file');
        // A new post stays out of Google until the editor checks "Indeksiranje".
        await expect(page.locator('#is_indexable')).toBeVisible();
        await expect(page.locator('#is_indexable')).not.toBeChecked();

        if (isMobile) {
            // On phones the CMS menu is an off-canvas panel.
            await page.locator('.adm-menu-toggle').click();
            await expect(page.locator('#adm-side')).toHaveClass(/is-open/);
        }
        await page.locator('.adm-side__foot button').click();
        await expect(page).toHaveURL(/\/admin\/login$/);
    });
});
