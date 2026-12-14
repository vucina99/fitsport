import { execFileSync } from 'node:child_process';
import { expect, test } from '@playwright/test';

/** The confirmation token of a local test address, read from the database of the server under test. */
function tokenFor(email: string): string {
    const code = `echo App\\Models\\NewsletterSubscriber::query()->where('email', '${email}')->value('token');`;
    return execFileSync('php', ['artisan', 'tinker', '--execute', code], { encoding: 'utf8' }).trim();
}

test.describe('newsletter', () => {
    test('home page signs up with validation first, then asks to check the inbox', async ({ page }) => {
        await page.goto('/');
        const band = page.locator('[data-testid="newsletter"]');
        await expect(page.locator('.fs-ctaband:not(.fs-newsletter)')).toHaveCount(0);

        await band.getByRole('button', { name: 'Prijavi me' }).click();
        await expect(band.locator('.fs-newsletter__error')).toHaveCount(2);
        await expect(band.getByLabel('Tvoja mejl adresa')).toBeFocused();

        const email = `e2e-${Date.now()}@example.com`;
        await band.getByLabel('Tvoja mejl adresa').fill(email);
        await band.locator('label.fs-switch').click();
        await band.getByRole('button', { name: 'Prijavi me' }).click();

        const success = band.locator('[data-testid="newsletter-success"]');
        await expect(success).toBeVisible();
        await expect(success).toBeFocused();
        await expect(success).toContainText('Proveri svoj inbox');

        // The link from the confirmation e-mail confirms, the unsubscribe link asks first.
        const token = tokenFor(email);
        await page.goto(`/newsletter/potvrda/${token}`);
        await expect(page.getByRole('heading', { level: 1 })).toHaveText('Prijava je potvrđena');
        await expect(page.locator('meta[name="robots"]')).toHaveAttribute('content', /noindex/);

        await page.goto(`/newsletter/odjava/${token}`);
        await expect(page.getByRole('heading', { level: 1 })).toHaveText('Odjava sa newslettera');
        await page.getByRole('button', { name: 'Da, odjavi me' }).click();
        await expect(page.getByRole('heading', { level: 1 })).toHaveText('Odjava je uspela');
    });

    test('English news page carries the sign-up and other pages keep the trial band', async ({ page }) => {
        await page.goto('/en/news');
        await expect(page.locator('[data-testid="newsletter"]')).toContainText('Newsletter');

        await page.goto('/cenovnik');
        await expect(page.locator('[data-testid="newsletter"]')).toHaveCount(0);
        await expect(page.locator('.fs-ctaband')).toHaveCount(1);
        await expect(page.locator('.fs-ctaband')).not.toHaveClass(/fs-newsletter/);
    });
});
