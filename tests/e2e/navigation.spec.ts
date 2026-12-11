import { expect, test } from '@playwright/test';

test.describe('menu overlay', () => {
    test('opens with focus inside, traps Tab, closes on Escape and restores focus', async ({ page }) => {
        await page.goto('/');
        const toggle = page.locator('.fs-menu-btn');
        await expect(toggle).toHaveAttribute('aria-expanded', 'false');

        await toggle.click();
        const drawer = page.locator('#fs-drawer');
        await expect(drawer).toHaveClass(/is-open/);
        await expect(toggle).toHaveAttribute('aria-expanded', 'true');
        await expect(page.locator('.fs-drawer__close')).toBeFocused();

        // Page behind the menu is inert and does not scroll.
        await expect(page.locator('.fs-page')).toHaveAttribute('inert', /.*/);
        await expect(page.locator('html')).toHaveClass(/is-scroll-locked/);

        // Shift+Tab from the first focusable element wraps to the last one inside the menu.
        await page.keyboard.press('Shift+Tab');
        const insideDrawer = await page.evaluate(
            () => document.getElementById('fs-drawer')?.contains(document.activeElement) ?? false,
        );
        expect(insideDrawer).toBe(true);

        await page.keyboard.press('Escape');
        await expect(drawer).not.toHaveClass(/is-open/);
        await expect(page.locator('html')).not.toHaveClass(/is-scroll-locked/);
        await expect(toggle).toBeFocused();
    });

    test('shows every group without numbering and closes after navigating', async ({ page }) => {
        await page.goto('/');
        await page.locator('.fs-menu-btn').click();
        for (const group of ['club', 'locations', 'training', 'business', 'info']) {
            await expect(page.locator(`#navpanel-${group}`)).toBeVisible();
        }
        // No "01 Klub" style numbering on the menu groups. Checked on the menu itself, because the
        // club contacts below it hold real phone numbers such as +381 64 58 08 173.
        await expect(page.locator('#fs-drawer .fs-drawer__nav')).not.toContainText(/(^|\s)0[1-9](\s|$)/);

        await page.locator('#navpanel-training a[href="/cenovnik"]').click();
        await expect(page).toHaveURL(/\/cenovnik$/);
        await expect(page.locator('#fs-drawer')).not.toHaveClass(/is-open/);

        await page.locator('.fs-menu-btn').click();
        await expect(page.locator('#navpanel-training a[aria-current="page"]')).toHaveAttribute('href', '/cenovnik');
        await page.locator('.fs-drawer__close').click();
        await expect(page.locator('#fs-drawer')).not.toHaveClass(/is-open/);
    });

    test('header stays in place while scrolling', async ({ page }) => {
        await page.goto('/');
        const header = page.locator('.fs-header');
        await page.mouse.wheel(0, 1600);
        await page.waitForTimeout(400);
        const down = await header.boundingBox();
        await page.mouse.wheel(0, -400);
        await page.waitForTimeout(400);
        const up = await header.boundingBox();
        expect(down?.y).toBe(0);
        expect(up?.y).toBe(0);
        await expect(header).toHaveClass(/is-solid/);
        await expect(page.locator('.fs-mobile-cta')).toHaveCount(0);
    });

    test('long menu stays usable on a 320px wide screen', async ({ page }) => {
        await page.setViewportSize({ width: 320, height: 568 });
        await page.goto('/');
        await page.locator('.fs-menu-btn').click();
        const scroller = page.locator('.fs-drawer__scroll');
        const scrollable = await scroller.evaluate((el) => el.scrollHeight > el.clientHeight);
        expect(scrollable).toBe(true);
        const lastLink = page.locator('.fs-drawer__card a').last();
        await lastLink.scrollIntoViewIfNeeded();
        await expect(lastLink).toBeVisible();
        const overflow = await page.evaluate(() => document.documentElement.scrollWidth > window.innerWidth);
        expect(overflow).toBe(false);
        const box = await page.locator('.fs-navlink').first().boundingBox();
        expect(box?.height ?? 0).toBeGreaterThanOrEqual(44);
    });
});

test.describe('language switch', () => {
    test('switches to the equivalent English page and back', async ({ page }) => {
        await page.goto('/cenovnik');
        await expect(page.locator('html')).toHaveAttribute('lang', 'sr-Latn-RS');

        await page.locator('.fs-menu-btn').click();
        await page.locator('#fs-drawer .fs-lang a[hreflang="en"]').click();
        await expect(page).toHaveURL(/\/en\/pricing$/);
        await expect(page.locator('html')).toHaveAttribute('lang', 'en');
        await expect(page.locator('h1')).toBeVisible();

        await page.locator('.fs-menu-btn').click();
        await page.locator('#fs-drawer .fs-lang a[hreflang="sr-Latn"]').click();
        await expect(page).toHaveURL(/\/cenovnik$/);
    });

    test('location pages keep the same slug across languages', async ({ page }) => {
        await page.goto('/lokacije/big-fashion-pancevo');
        await page.locator('.fs-menu-btn').click();
        await page.locator('#fs-drawer .fs-lang a[hreflang="en"]').click();
        await expect(page).toHaveURL(/\/en\/locations\/big-fashion-pancevo$/);
    });
});
