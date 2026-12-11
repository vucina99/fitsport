import { expect, test, type Page } from '@playwright/test';

/**
 * Visual regression baselines for key pages (desktop and mobile projects).
 * Regenerate after an approved design change: npx playwright test visual --update-snapshots
 * Regions that change by date (schedule, upcoming classes, "today" rows) are masked.
 */
const PAGES: { name: string; path: string }[] = [
    { name: 'home', path: '/' },
    { name: 'location-big-fashion', path: '/lokacije/big-fashion-pancevo' },
    { name: 'pricing', path: '/cenovnik' },
    { name: 'one-pass', path: '/one-pass' },
    { name: 'contact', path: '/kontakt' },
    { name: 'faq', path: '/faq' },
    { name: 'home-en', path: '/en' },
];

async function settle(page: Page): Promise<void> {
    // Load lazy images and let fonts finish before taking the picture.
    await page.evaluate(async () => {
        for (let y = 0; y < document.body.scrollHeight; y += 600) {
            window.scrollTo(0, y);
            await new Promise((resolve) => setTimeout(resolve, 50));
        }
        window.scrollTo(0, 0);
        await document.fonts.ready;
        // Visible images must be loaded, otherwise the baseline flips between runs.
        // (Lazy images inside the closed drawer never load and are skipped.)
        const visible = Array.from(document.images).filter(
            (img) => img.getClientRects().length > 0 && getComputedStyle(img).visibility !== 'hidden',
        );
        await Promise.race([
            Promise.all(
                visible.map((img) =>
                    img.complete
                        ? Promise.resolve()
                        : new Promise((resolve) => {
                              img.addEventListener('load', resolve, { once: true });
                              img.addEventListener('error', resolve, { once: true });
                          }),
                ),
            ),
            new Promise((resolve) => setTimeout(resolve, 5000)),
        ]);
    });
    await page.waitForTimeout(300);
}

test.describe('visual baselines', () => {
    for (const { name, path } of PAGES) {
        test(`${name} matches the approved design`, async ({ page }) => {
            await page.goto(path);
            await settle(page);
            await expect(page).toHaveScreenshot(`${name}.png`, {
                fullPage: true,
                animations: 'disabled',
                caret: 'hide',
                mask: [
                    page.locator('.fs-upcoming'),
                    page.locator('.fs-week'),
                    page.locator('.fs-schedule__week'),
                    page.locator('.fs-hours tr.is-today'),
                    page.locator('.fs-footer__bottom'),
                ],
                maxDiffPixelRatio: 0.01,
            });
        });
    }

    test('open drawer matches the approved design', async ({ page }) => {
        await page.goto('/');
        await page.locator('.fs-menu-btn').click();
        await expect(page.locator('#fs-drawer')).toHaveClass(/is-open/);
        await page.waitForTimeout(600);
        await expect(page).toHaveScreenshot('drawer-open.png', { animations: 'disabled', maxDiffPixelRatio: 0.01 });
    });
});
