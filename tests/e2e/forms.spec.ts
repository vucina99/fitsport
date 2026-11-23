import { expect, test } from '@playwright/test';

test.describe('contact and feedback forms', () => {
    test('contact form shows validation errors, then succeeds', async ({ page }) => {
        await page.goto('/kontakt');
        const form = page.locator('form.fs-form');

        await form.locator('button[type="submit"]').click();
        await expect(form.locator('.fs-alert--error')).toBeVisible();
        await expect(form.locator('.invalid-feedback').first()).toBeVisible();

        // The contact form asks only for what an answer needs: no topic chips, no club picker.
        await expect(form.locator('.fs-chip')).toHaveCount(0);
        await expect(page.locator('#contact-location')).toHaveCount(0);
        await page.fill('#contact-subject', 'Probni trening');

        await page.fill('#contact-name', 'E2E Posetilac');
        await page.fill('#contact-email', 'e2e@example.com');
        await page.fill('#contact-message', 'Zanima me probni trening u utorak posle posla.');
        await page.locator('label.fs-switch').click();
        await form.locator('button[type="submit"]').click();

        await expect(page.locator('[data-testid="form-success"]')).toBeVisible();
        await page.getByRole('button', { name: 'Pošalji novu poruku' }).click();
        await expect(page.locator('#contact-name')).toHaveValue('');
    });

    test('feedback form returns a reference number', async ({ page }) => {
        await page.goto('/zalbe-i-sugestije');
        await page.locator('.fs-chip').nth(1).click();
        await page.fill('#fb-email', 'e2e@example.com');
        await page.fill('#fb-subject', 'Predlog za raspored');
        await page.fill('#fb-message', 'Bilo bi dobro da postoji još jedan večernji HIIT termin.');
        await page.locator('label.fs-switch').click();
        await page.locator('form.fs-form button[type="submit"]').click();

        await expect(page.locator('[data-testid="form-success"]')).toContainText(/FS-\d{4}-[A-Z0-9]{4}/);
    });

    test('English contact page validates in English', async ({ page }) => {
        await page.goto('/en/contact');
        await page.locator('form.fs-form button[type="submit"]').click();
        await expect(page.locator('form.fs-form .fs-alert--error')).toContainText('Please check');
    });
});
