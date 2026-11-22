import { expect, test } from '@playwright/test';

test.describe('contact and feedback forms', () => {
    test('contact form shows validation errors, then succeeds', async ({ page }) => {
        await page.goto('/kontakt');
        const form = page.locator('form.fs-form');

        await form.locator('button[type="submit"]').click();
        await expect(form.locator('.fs-alert--error')).toBeVisible();
        await expect(form.locator('.invalid-feedback').first()).toBeVisible();

        await page.fill('#contact-name', 'E2E Posetilac');
        await page.fill('#contact-email', 'e2e@example.com');
        await page.fill('#contact-message', 'Zanima me probni trening u utorak posle posla.');
        await page.check('#contact-consent');
        await form.locator('button[type="submit"]').click();

        await expect(page.locator('[data-testid="form-success"]')).toBeVisible();
        await expect(page.locator('#contact-name')).toHaveValue('');
    });

    test('feedback form returns a reference number', async ({ page }) => {
        await page.goto('/zalbe-i-sugestije');
        await page.locator('.fs-segmented [role="radio"]').nth(1).click();
        await page.fill('#fb-email', 'e2e@example.com');
        await page.fill('#fb-subject', 'Predlog za raspored');
        await page.fill('#fb-message', 'Bilo bi dobro da postoji još jedan večernji HIIT termin.');
        await page.check('#fb-consent');
        await page.locator('form.fs-form button[type="submit"]').click();

        await expect(page.locator('[data-testid="form-success"]')).toContainText(/FS-\d{4}-[A-Z0-9]{4}/);
    });

    test('English contact page validates in English', async ({ page }) => {
        await page.goto('/en/contact');
        await page.locator('form.fs-form button[type="submit"]').click();
        await expect(page.locator('form.fs-form .fs-alert--error')).toContainText('Please check');
    });
});
