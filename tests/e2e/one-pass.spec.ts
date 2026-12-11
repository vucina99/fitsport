import { expect, test } from '@playwright/test';

test.describe('One Pass', () => {
    test('the home page feature leads to the One Pass page with prices and answers', async ({ page }) => {
        await page.goto('/');
        const band = page.locator('.fs-onepass-band');
        await expect(band.getByRole('img', { name: 'One Pass' })).toBeVisible();
        await expect(band.getByRole('heading', { level: 2 })).toContainText('Jedna članarina za sve tri teretane');
        await expect(band).toContainText('40% popusta u odnosu na mesečnu pretplatu');
        await expect(band.locator('.fs-onepass-ticket__row.is-best')).toContainText('3.000');

        // Students have their own row, which leads to the student section.
        await expect(band.locator('.fs-onepass-ticket__link')).toContainText('Studentska, 12 meseci');
        await expect(band.locator('.fs-onepass-ticket')).toContainText('2.600');

        await band.getByRole('link', { name: 'Kako radi Fit Sport One Pass' }).click();
        await expect(page).toHaveURL(/\/one-pass$/);
        await expect(page.getByRole('heading', { level: 1, name: 'One Pass' })).toBeVisible();

        const cards = page.locator('.fs-onepass-plans .fs-opcard');
        await expect(cards).toHaveCount(3);
        await expect(cards.first()).toContainText('Ukupno 36.000 RSD');
        await expect(cards.first()).toContainText('Uštediš 24.000 RSD');

        const students = page.locator('#studenti');
        await expect(students.getByRole('heading', { level: 2 })).toHaveText('Glava se odmara dok telo radi');
        await expect(students.locator('.fs-opcard')).toContainText('2.600');
        await expect(students.locator('.fs-opcard')).toContainText('Ukupno 31.200 RSD');

        const yoga = page.getByRole('group').filter({ hasText: 'Da li je joga uključena?' });
        await yoga.locator('summary').click();
        await expect(yoga).toContainText('Hatha Yoga i Workout Yoga');
    });

    test('the menu and the price list link to One Pass in both languages', async ({ page }) => {
        await page.goto('/cenovnik');
        await expect(page.locator('.fs-pricegroup').first().getByRole('img', { name: 'One Pass' })).toBeVisible();

        // The student group links to the student section of the One Pass page.
        const students = page.locator('.fs-pricegroup').nth(1);
        await expect(students.getByRole('heading', { level: 3 })).toHaveText('Za studente');
        await students.getByRole('link', { name: 'Pročitaj više' }).click();
        await expect(page).toHaveURL(/\/one-pass#studenti$/);
        await expect(page.locator('#studenti')).toBeInViewport();

        await page.goto('/cenovnik');
        await page.locator('.fs-menu-btn').click();
        await page.locator('#fs-drawer .fs-drawer__onepass').click();
        await expect(page).toHaveURL(/\/one-pass$/);

        await page.goto('/en/one-pass');
        await expect(page.locator('.fs-onepass-hero__headline')).toContainText('One membership for all three gyms');
        await expect(page.locator('html')).toHaveAttribute('lang', 'en');
    });
});
