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

test.describe('Centar, formerly Octagon', () => {
    test('is a verified club with its sourced address, phone, timetable and gym markup', async ({ page }) => {
        const response = await page.goto('/lokacije/centar-pancevo');
        expect(response?.status()).toBe(200);
        await expect(page.locator('h1')).toContainText('Centar');
        await expect(page.locator('.fs-demo-banner')).toHaveCount(0);
        await expect(page.getByText('Zmaj Jove Jovanovića 2').first()).toBeVisible();
        await expect(page.locator('main a[href="tel:+381645808173"]').first()).toBeVisible();
        await expect(page.locator('.fs-session__name', { hasText: 'Kick Box' }).first()).toBeVisible();
        // Gym markup ships only on indexable pages. With the design showcase seeded, the demo sister
        // club listed on the page keeps it noindex (and without markup); otherwise it is indexable.
        const robots = (await page.locator('meta[name="robots"]').getAttribute('content')) ?? '';
        const showcase = (await page.locator('.fs-demo-badge, .fs-badge-demo').count()) > 0;
        expect(robots.includes('noindex')).toBe(showcase);
        await expect(page.locator('script[type="application/ld+json"]', { hasText: 'ExerciseGym' })).toHaveCount(
            showcase ? 0 : 1,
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
        await expect(page.locator('h1')).toContainText('Nova Misa');
        // With the design showcase seeded (DemoShowcaseSeeder) the club is a labelled demo;
        // otherwise it is a real unverified club with no demo banner. Either way: noindex, no schema.
        const showcase = (await page.locator('.fs-badge-demo, .fs-demo-badge').count()) > 0;
        await expect(page.locator('.fs-demo-banner')).toHaveCount(showcase ? 1 : 0);
        await expect(page.locator('meta[name="robots"]')).toHaveAttribute('content', /noindex/);
        await expect(page.locator('script[type="application/ld+json"]', { hasText: 'ExerciseGym' })).toHaveCount(0);
    });
});

test.describe('every club on home and contact', () => {
    for (const path of ['/', '/kontakt']) {
        test(`${path} lists all three clubs`, async ({ page }) => {
            await page.goto(path);
            for (const name of ['Big Fashion', 'Nova Misa', 'Centar']) {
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
