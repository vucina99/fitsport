import { expect, test } from '@playwright/test';

test.describe('schedule calendar', () => {
    test('moves between weeks and filters by location', async ({ page }) => {
        await page.goto('/raspored');
        const label = page.locator('.fs-schedule__week strong');
        const first = await label.textContent();

        await page.locator('a[aria-label="Sledeća nedelja"]').click();
        await expect(page).toHaveURL(/week=\d{4}-W\d{2}/);
        await expect(label).not.toHaveText(first ?? '');

        await page.selectOption('#f-location', 'big-fashion-pancevo');
        await expect(page).toHaveURL(/location=big-fashion-pancevo/);
        // The browsed week is kept when a filter changes.
        await expect(page).toHaveURL(/week=\d{4}-W\d{2}/);

        // Seven day columns are always rendered, each with sessions or an empty state.
        await expect(page.locator('.fs-day')).toHaveCount(7);
    });

    test('filtered schedule views are noindex', async ({ page }) => {
        await page.goto('/raspored?program=hiit');
        await expect(page.locator('meta[name="robots"]')).toHaveAttribute('content', /noindex/);
    });
});

test.describe('pricing', () => {
    test('lists Big Fashion prices in RSD and switches location', async ({ page }) => {
        await page.goto('/cenovnik');
        await expect(page.locator('.fs-price-row').first()).toBeVisible();
        await expect(page.locator('.fs-price-row__amount').first()).toContainText('RSD');
        await expect(page.getByText('5.000').first()).toBeVisible();

        const demoLink = page.locator('.fs-segmented a', { hasText: 'Nova Misa' });
        if (await demoLink.count()) {
            await demoLink.click();
            await expect(page).toHaveURL(/location=nova-misa-pancevo/);
            await expect(page.locator('.fs-note').first()).toBeVisible();
            await expect(page.locator('meta[name="robots"]')).toHaveAttribute('content', /noindex/);
        }
    });
});

test.describe('demo location preview', () => {
    test('is clearly labelled and never indexable', async ({ page }) => {
        const response = await page.goto('/lokacije/nova-misa-pancevo');
        test.skip(response?.status() === 404, 'Demo previews are disabled in this environment.');
        await expect(page.locator('.fs-demo-banner')).toBeVisible();
        await expect(page.locator('meta[name="robots"]')).toHaveAttribute('content', 'noindex, nofollow');
        await expect(page.locator('script[type="application/ld+json"]', { hasText: 'ExerciseGym' })).toHaveCount(0);
    });
});
