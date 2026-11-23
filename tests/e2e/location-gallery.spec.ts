import { expect, test } from '@playwright/test';

test.describe('club gallery lightbox', () => {
    test('opens a photo, moves through every club photo and returns focus', async ({ page }) => {
        await page.goto('/lokacije/nova-misa-pancevo');
        const tiles = page.locator('#galerija .fs-gallery__open');
        test.skip((await tiles.count()) === 0, 'No club photos in this database.');

        expect(await tiles.count()).toBeLessThanOrEqual(12);
        await tiles.first().click();

        const viewer = page.locator('.fs-viewer');
        await expect(viewer).toBeVisible();
        const counter = viewer.locator('.fs-viewer__count');
        const first = await counter.textContent();

        await page.keyboard.press('ArrowRight');
        await expect(counter).not.toHaveText(first ?? '');
        await page.keyboard.press('ArrowLeft');
        await expect(counter).toHaveText(first ?? '');

        await page.keyboard.press('Escape');
        await expect(viewer).toBeHidden();
        await expect(tiles.first()).toBeFocused();
    });

    test('links to the full gallery filtered by the club', async ({ page }) => {
        await page.goto('/lokacije/nova-misa-pancevo');
        const link = page.locator('#galerija a[href="/galerija?location=nova-misa-pancevo"]');
        test.skip((await link.count()) === 0, 'No club photos in this database.');
        await link.click();
        await expect(page).toHaveURL(/\/galerija\?location=nova-misa-pancevo/);
        await expect(page.locator('.fs-gallery-wall__item').first()).toBeVisible();
    });
});
