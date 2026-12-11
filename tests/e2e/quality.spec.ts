import AxeBuilder from '@axe-core/playwright';
import { expect, test } from '@playwright/test';

const PAGES = [
    '/',
    '/lokacije',
    '/lokacije/big-fashion-pancevo',
    '/cenovnik',
    '/one-pass',
    '/treninzi',
    '/raspored',
    '/oprema',
    '/galerija',
    '/korporativni-fitnes',
    '/partneri',
    '/faq',
    '/novosti',
    '/kontakt',
    '/zalbe-i-sugestije',
    '/o-nama',
    '/politika-privatnosti',
    '/en',
    '/en/locations/big-fashion-pancevo',
    '/en/schedule',
    '/en/one-pass',
];

const WIDTHS = [320, 360, 375, 390, 414, 768, 1024, 1440, 1920];

test.describe('accessibility', () => {
    for (const path of PAGES) {
        test(`no serious axe violations on ${path}`, async ({ page }) => {
            await page.goto(path);
            // Measure the settled page, not the frames of the short entrance animation. Looping
            // animations (the floating chip on the One Pass phone) never finish, so skip them.
            await page.evaluate(() =>
                Promise.all(
                    document
                        .getAnimations()
                        .filter((animation) => animation.effect?.getComputedTiming().iterations !== Infinity)
                        .map((animation) => animation.finished),
                ),
            );
            const results = await new AxeBuilder({ page }).withTags(['wcag2a', 'wcag2aa', 'wcag21aa']).analyze();
            const serious = results.violations.filter((v) => v.impact === 'serious' || v.impact === 'critical');
            expect(
                serious.map(
                    (v) =>
                        `${v.id}: ${v.nodes
                            .map((n) => n.target.join(' '))
                            .slice(0, 3)
                            .join(' | ')}`,
                ),
            ).toEqual([]);
        });
    }
});

test.describe('responsive layout', () => {
    test.skip(({ isMobile }) => isMobile, 'The viewport sweep runs once, in the desktop project.');

    for (const path of PAGES.slice(0, 17)) {
        test(`no horizontal overflow on ${path}`, async ({ page }) => {
            for (const width of WIDTHS) {
                await page.setViewportSize({ width, height: width < 768 ? 800 : 900 });
                await page.goto(path);
                const overflow = await page.evaluate(() => document.documentElement.scrollWidth - window.innerWidth);
                expect(overflow, `${path} at ${width}px`).toBeLessThanOrEqual(0);
            }
        });
    }

    // A section with overflow hidden hides a too-wide child instead of scrolling the page, so the
    // check above passes while a button or a line of text is cut at the screen edge.
    for (const path of PAGES.slice(0, 17)) {
        test(`nothing is cut off at the screen edge on ${path}`, async ({ page }) => {
            for (const width of [320, 360]) {
                await page.setViewportSize({ width, height: 800 });
                await page.goto(path);
                const cut = await page.evaluate(() => {
                    const vw = document.documentElement.clientWidth;
                    const scrolls = (el: Element) => {
                        for (let n = el.parentElement; n && n !== document.body; n = n.parentElement) {
                            if (['auto', 'scroll'].includes(getComputedStyle(n).overflowX)) return true;
                        }
                        return false;
                    };
                    return [...document.body.querySelectorAll('*')]
                        .filter((el) => {
                            const style = getComputedStyle(el);
                            const box = el.getBoundingClientRect();
                            const ownText = [...el.childNodes].some((n) => n.nodeType === 3 && n.textContent?.trim());
                            const control = ['A', 'BUTTON', 'INPUT', 'SELECT', 'TEXTAREA'].includes(el.tagName);
                            return (
                                (ownText || control) &&
                                style.visibility !== 'hidden' &&
                                style.position !== 'fixed' &&
                                box.width > 1 &&
                                !el.closest('[aria-hidden="true"], .visually-hidden') &&
                                (box.right > vw + 1 || box.left < -1) &&
                                !scrolls(el)
                            );
                        })
                        .map((el) => `${el.tagName.toLowerCase()}.${[...el.classList].join('.')}`);
                });
                expect(cut, `${path} at ${width}px`).toEqual([]);
            }
        });
    }

    test('primary tap targets are at least 44px on phones', async ({ page }) => {
        await page.setViewportSize({ width: 360, height: 780 });
        await page.goto('/');
        for (const selector of ['.fs-menu-btn', '.fs-hero__actions .fs-btn', '.fs-pickcard__phone']) {
            const boxes = await page
                .locator(selector)
                .evaluateAll((els) => els.map((el) => el.getBoundingClientRect().height));
            for (const height of boxes) {
                expect(height, selector).toBeGreaterThanOrEqual(44);
            }
        }
    });

    test('server renders the content and SEO head without JavaScript', async ({ browser }) => {
        const context = await browser.newContext({ javaScriptEnabled: false });
        const page = await context.newPage();
        await page.goto('/lokacije/big-fashion-pancevo');
        await expect(page.locator('h1')).toContainText('Big Fashion');
        await expect(page.locator('link[rel="canonical"]')).toHaveAttribute('href', /\/lokacije\/big-fashion-pancevo$/);
        await expect(page.locator('title')).toHaveCount(1);
        await context.close();
    });
});
