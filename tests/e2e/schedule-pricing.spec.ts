import { expect, test } from '@playwright/test';

test.describe('schedule calendar', () => {
    test('shows the same classes every week and filters by location', async ({ page }) => {
        await page.goto('/raspored');
        await expect(page.locator('.fs-schedule__week strong')).toHaveText('Isti termini svake sedmice');
        // The timetable is fixed, so there is no week to page through.
        await expect(page.locator('a[aria-label="Sledeća nedelja"]')).toHaveCount(0);

        await page.selectOption('#f-location', 'big-fashion-pancevo');
        await expect(page).toHaveURL(/location=big-fashion-pancevo/);
        await expect(page).not.toHaveURL(/week=/);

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

        // Misa is not verified yet, but the owner confirmed its prices (04.12.2026): real prices,
        // no sample-price note, and the filtered view stays noindex.
        const misa = page.locator('.fs-segmented a', { hasText: 'Misa' });
        if (await misa.count()) {
            await misa.click();
            await expect(page).toHaveURL(/location=nova-misa-pancevo/);
            await expect(page.locator('.fs-pricegroup h3', { hasText: 'Za studente' })).toBeVisible();
            await expect(page.locator('.fs-note')).toHaveCount(0);
            await expect(page.locator('meta[name="robots"]')).toHaveAttribute('content', /noindex/);
        }
    });
});

test.describe('Centar, formerly Octagon', () => {
    test('is a verified club with its sourced address, phone, One Pass prices and gym markup', async ({ page }) => {
        const response = await page.goto('/lokacije/centar-pancevo');
        expect(response?.status()).toBe(200);
        await expect(page.locator('h1')).toContainText('Centar');
        await expect(page.locator('.fs-demo-banner')).toHaveCount(0);
        await expect(page.getByText('Zmaj Jove Jovanovića 2').first()).toBeVisible();
        await expect(page.locator('main a[href="tel:+381645808173"]').first()).toBeVisible();
        // Owner, 30.11.2026: the Octagon programmes are hidden for now; the network price list is shown.
        await expect(page.locator('.fs-session__name', { hasText: 'Kick Box' })).toHaveCount(0);
        await expect(page.locator('.fs-pricegroup').first().getByRole('img', { name: 'One Pass' })).toBeVisible();
        // Gym markup ships only on indexable pages. Outside production indexing is switched off
        // (SEO_ALLOW_INDEXING), so there the page is noindex and carries no markup.
        const robots = (await page.locator('meta[name="robots"]').getAttribute('content')) ?? '';
        const indexable = !robots.includes('noindex');
        await expect(page.locator('script[type="application/ld+json"]', { hasText: 'ExerciseGym' })).toHaveCount(
            indexable ? 1 : 0,
        );
    });

    test('the old Zagrebacka address redirects to Centar', async ({ page }) => {
        await page.goto('/lokacije/zagrebacka-pancevo');
        await expect(page).toHaveURL(/\/lokacije\/centar-pancevo$/);
    });
});

test.describe('club not yet verified', () => {
    test('is public, honest about missing details and never indexable', async ({ page }) => {
        const response = await page.goto('/lokacije/nova-misa-pancevo');
        expect(response?.status()).toBe(200);
        await expect(page.locator('h1')).toContainText('Misa');
        // A real club that is not verified yet: no demo banner, but noindex and no schema.
        await expect(page.locator('.fs-demo-banner')).toHaveCount(0);
        await expect(page.locator('meta[name="robots"]')).toHaveAttribute('content', /noindex/);
        await expect(page.locator('script[type="application/ld+json"]', { hasText: 'ExerciseGym' })).toHaveCount(0);
    });
});

test.describe('every club on home and contact', () => {
    for (const path of ['/', '/kontakt']) {
        test(`${path} lists all three clubs`, async ({ page }) => {
            await page.goto(path);
            for (const name of ['Big Fashion', 'Misa', 'Centar']) {
                await expect(
                    page
                        .locator('main')
                        .getByRole('link', { name: new RegExp(name, 'i') })
                        .first(),
                ).toBeVisible();
            }
            await expect(page.locator('main a[href="tel:+38113332303"]').first()).toBeVisible();
        });
    }
});
