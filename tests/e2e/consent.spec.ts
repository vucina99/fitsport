import AxeBuilder from '@axe-core/playwright';
import { expect, test, type Page } from '@playwright/test';

/**
 * Cookie banner and settings. These specs start without the fs_consent cookie
 * (the other specs get a stored choice from playwright.config.ts).
 * Locally no GA or Pixel id is configured, so no tracker may ever be requested.
 */
test.use({ storageState: { cookies: [], origins: [] } });

const TRACKER_HOSTS =
    /googletagmanager\.com|google-analytics\.com|analytics\.google\.com|facebook\.net|facebook\.com\/tr/;

function watchTrackers(page: Page): string[] {
    const hits: string[] = [];
    page.on('request', (request) => {
        if (TRACKER_HOSTS.test(request.url())) {
            hits.push(request.url());
        }
    });
    return hits;
}

async function consentCookie(page: Page): Promise<Record<string, unknown> | null> {
    const cookie = (await page.context().cookies()).find((c) => c.name === 'fs_consent');
    return cookie ? (JSON.parse(decodeURIComponent(cookie.value)) as Record<string, unknown>) : null;
}

/** Wait until Vue's enter transitions are done, so axe measures final colours, not a fading frame. */
async function settled(page: Page): Promise<void> {
    await expect(page.locator('[class*="-enter-"], [class*="-leave-"]')).toHaveCount(0);
    await page.evaluate(() => Promise.all(document.getAnimations().map((animation) => animation.finished)));
}

async function seriousAxe(page: Page): Promise<string[]> {
    const results = await new AxeBuilder({ page }).withTags(['wcag2a', 'wcag2aa', 'wcag21aa']).analyze();
    return results.violations
        .filter((v) => v.impact === 'serious' || v.impact === 'critical')
        .map((v) => `${v.id}: ${v.nodes.map((n) => n.target.join(' ')).join(' | ')}`);
}

test.describe('cookie consent', () => {
    test('banner is centred, fully visible and nothing tracks before or after a choice', async ({ page }) => {
        const trackers = watchTrackers(page);
        await page.goto('/');

        const banner = page.locator('.fs-consent');
        await expect(banner).toBeVisible();
        await expect(banner.locator('a[href="/kolacici"]')).toBeVisible();

        // Owner's choice: a centred notice over a soft scrim. Google exempts consent notices
        // required by law; the page is not scroll locked and the settings dialog stays closed.
        await expect(page.locator('html')).not.toHaveClass(/is-scroll-locked/);
        await expect(page.locator('.fs-consent-dialog')).toHaveCount(0);
        await expect(page.locator('.fs-consent-scrim')).toBeVisible();
        const viewport = page.viewportSize() ?? { width: 0, height: 0 };
        const box = await banner.boundingBox();
        expect(box).not.toBeNull();
        if (box) {
            expect(Math.abs(box.x + box.width / 2 - viewport.width / 2)).toBeLessThanOrEqual(2);
            expect(Math.abs(box.y + box.height / 2 - viewport.height / 2)).toBeLessThanOrEqual(2);
            expect(box.y).toBeGreaterThanOrEqual(0);
            expect(box.y + box.height).toBeLessThanOrEqual(viewport.height);
        }

        // Accept and reject look the same.
        const accept = page.locator('[data-consent="accept"]');
        const reject = page.locator('[data-consent="reject"]');
        const [acceptBox, rejectBox] = [await accept.boundingBox(), await reject.boundingBox()];
        expect(Math.abs((acceptBox?.height ?? 0) - (rejectBox?.height ?? 0))).toBeLessThanOrEqual(1);
        const style = (el: Element) => {
            const s = getComputedStyle(el);
            return [s.backgroundColor, s.color, s.fontSize, s.fontWeight, s.borderColor].join('|');
        };
        expect(await accept.evaluate(style)).toBe(await reject.evaluate(style));
        expect(acceptBox?.height ?? 0).toBeGreaterThanOrEqual(44);

        await accept.click();
        await expect(banner).toBeHidden();
        expect(await consentCookie(page)).toMatchObject({ v: 1, analytics: true, marketing: true });

        await page.goto('/cenovnik');
        await expect(page.locator('.fs-consent')).toBeHidden();
        await expect(page.locator('script[data-fs-tracker]')).toHaveCount(0);
        expect(trackers).toEqual([]);
    });

    test('the consent cookie is first party, lax and lasts 180 days', async ({ page }) => {
        await page.goto('/');
        await page.locator('[data-consent="reject"]').click();

        const cookie = (await page.context().cookies()).find((c) => c.name === 'fs_consent');
        expect(cookie?.path).toBe('/');
        expect(cookie?.sameSite).toBe('Lax');
        expect(cookie?.httpOnly).toBe(false);
        const days = ((cookie?.expires ?? 0) * 1000 - Date.now()) / 86_400_000;
        expect(days).toBeGreaterThan(179);
        expect(days).toBeLessThanOrEqual(180.01);
        expect(await consentCookie(page)).toMatchObject({ v: 1, analytics: false, marketing: false });

        await page.reload();
        await expect(page.locator('.fs-consent')).toBeHidden();
    });

    test('settings dialog is keyboard accessible and saves the exact choice', async ({ page }) => {
        await page.goto('/');
        const settings = page.locator('[data-consent="settings"]');
        await settings.click();

        const dialog = page.getByRole('dialog', { name: 'Podešavanja kolačića' });
        await expect(dialog).toBeVisible();
        await expect(page.locator('.fs-consent-dialog__close')).toBeFocused();
        await expect(page.locator('#fs-consent-necessary')).toBeChecked();
        await expect(page.locator('#fs-consent-necessary')).toBeDisabled();
        await expect(page.locator('#fs-consent-analytics')).not.toBeChecked();
        await expect(page.locator('#fs-consent-marketing')).not.toBeChecked();

        // Tab stays inside the dialog.
        for (let i = 0; i < 8; i++) {
            await page.keyboard.press('Tab');
            expect(await dialog.evaluate((el) => el.contains(document.activeElement))).toBe(true);
        }

        // Escape closes without saving and focus goes back to the button that opened it.
        await page.keyboard.press('Escape');
        await expect(dialog).toBeHidden();
        await expect(settings).toBeFocused();
        expect(await consentCookie(page)).toBeNull();

        await settings.press('Enter');
        await expect(dialog).toBeVisible();
        await page.locator('#fs-consent-analytics').press('Space');
        await expect(page.locator('#fs-consent-analytics')).toBeChecked();
        await page.locator('[data-consent="save"]').click();
        await expect(dialog).toBeHidden();
        await expect(page.locator('.fs-consent')).toBeHidden();
        expect(await consentCookie(page)).toMatchObject({ analytics: true, marketing: false });
    });

    test('footer and menu links reopen the settings, in both languages', async ({ page }) => {
        await page.goto('/en');
        await page.locator('[data-consent="reject"]').click();

        const footerButton = page.locator('.fs-footer__bottom button', { hasText: 'Cookie settings' });
        await footerButton.scrollIntoViewIfNeeded();
        await footerButton.click();
        const dialog = page.getByRole('dialog', { name: 'Cookie settings' });
        await expect(dialog).toBeVisible();
        await expect(page.locator('#fs-consent-analytics')).not.toBeChecked();
        await page.locator('.fs-consent-dialog__close').click();
        await expect(dialog).toBeHidden();
        await expect(footerButton).toBeFocused();

        await page.locator('.fs-menu-btn').click();
        await page.locator('.fs-drawer__legal button').click();
        await expect(page.locator('#fs-drawer')).not.toHaveClass(/is-open/);
        await expect(dialog).toBeVisible();
        await expect(page.locator('.fs-consent-dialog__close')).toBeFocused();
        await page.keyboard.press('Escape');
        await expect(dialog).toBeHidden();
        await expect(page.locator('.fs-menu-btn')).toBeFocused();
    });

    test('banner and dialog have no serious accessibility issues', async ({ page }) => {
        await page.goto('/');
        await expect(page.locator('.fs-consent')).toBeVisible();
        await settled(page);
        expect(await seriousAxe(page)).toEqual([]);

        await page.locator('[data-consent="settings"]').click();
        await expect(page.getByRole('dialog')).toBeVisible();
        await settled(page);
        expect(await seriousAxe(page)).toEqual([]);
    });

    test('no horizontal overflow with the banner on a 320px screen', async ({ page }) => {
        await page.setViewportSize({ width: 320, height: 568 });
        await page.goto('/');
        await expect(page.locator('.fs-consent')).toBeVisible();
        const overflow = await page.evaluate(() => document.documentElement.scrollWidth - window.innerWidth);
        expect(overflow).toBeLessThanOrEqual(0);
        // The whole notice, including both choices, fits on the smallest phone screen.
        const box = await page.locator('.fs-consent').boundingBox();
        expect((box?.y ?? -1) >= 0 && (box?.y ?? 0) + (box?.height ?? 0) <= 568).toBe(true);
        await expect(page.locator('[data-consent="reject"]')).toBeInViewport();

        await page.locator('[data-consent="settings"]').click();
        const panel = page.locator('.fs-consent-dialog__panel');
        await expect(panel).toBeVisible();
        const panelBox = await panel.boundingBox();
        expect((panelBox?.x ?? 0) + (panelBox?.width ?? 0)).toBeLessThanOrEqual(320);
    });

    test('server HTML has no banner and the admin never shows it', async ({ page, request }) => {
        const html = await (await request.get('/')).text();
        expect(html).not.toContain('fs-consent__actions');
        expect(html).not.toContain('googletagmanager.com/gtag');
        expect(html).not.toContain('fbevents.js');

        await page.goto('/admin/login');
        await expect(page.locator('#email')).toBeVisible();
        await expect(page.locator('.fs-consent')).toHaveCount(0);
    });
});
