import { flushPromises, type VueWrapper } from '@vue/test-utils';
import { renderToString } from '@vue/server-renderer';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { createSSRApp, h, nextTick } from 'vue';
import CookieConsent from '@/components/public/CookieConsent.vue';
import SiteDrawer from '@/components/public/SiteDrawer.vue';
import SiteFooter from '@/components/public/SiteFooter.vue';
import {
    CONSENT_COOKIE,
    CONSENT_MAX_AGE_SECONDS,
    CONSENT_VERSION,
    OPEN_SETTINGS_EVENT,
    cookieDomains,
    parseConsent,
    readCookie,
    serializeConsent,
} from '@/lib/consent';
import { isAdminPath, type TrackingWindow } from '@/lib/tracking';
import { fakeTranslate, mountPage } from './helpers';

const IDS = { gaId: 'G-TEST1234', pixelId: '1234567890123456' };

function clearCookies(): void {
    for (const part of document.cookie.split(';')) {
        const name = part.split('=')[0]?.trim();
        if (name) {
            document.cookie = `${name}=; Max-Age=0; Path=/`;
        }
    }
}

function storedConsent(): Record<string, unknown> | null {
    const raw = readCookie(CONSENT_COOKIE);
    return raw ? (JSON.parse(decodeURIComponent(raw)) as Record<string, unknown>) : null;
}

function setConsentCookie(value: Record<string, unknown>): void {
    document.cookie = `${CONSENT_COOKIE}=${encodeURIComponent(JSON.stringify(value))}; Path=/`;
}

function trackerScripts(): HTMLScriptElement[] {
    return Array.from(document.querySelectorAll<HTMLScriptElement>('script[data-fs-tracker]'));
}

function mountConsent(tracking: { gaId: string | null; pixelId: string | null } = { gaId: null, pixelId: null }) {
    return mountPage(CookieConsent, { site: { tracking }, attachTo: document.body });
}

let wrapper: VueWrapper | null = null;

beforeEach(() => {
    clearCookies();
    document.head.querySelectorAll('script').forEach((script) => script.remove());
    const win = window as TrackingWindow;
    delete win.gtag;
    delete win.dataLayer;
    delete win.fbq;
    delete win._fbq;
});

afterEach(() => {
    wrapper?.unmount();
    wrapper = null;
    document.body.innerHTML = '';
    vi.useRealTimers();
});

describe('consent cookie helpers', () => {
    it('round-trips the documented JSON shape', () => {
        const value = serializeConsent({
            v: CONSENT_VERSION,
            analytics: true,
            marketing: false,
            ts: '2026-11-22T10:00:00.000Z',
        });
        expect(decodeURIComponent(value)).toBe(
            '{"v":1,"analytics":true,"marketing":false,"ts":"2026-11-22T10:00:00.000Z"}',
        );
        expect(parseConsent(value)).toEqual({
            v: 1,
            analytics: true,
            marketing: false,
            ts: '2026-11-22T10:00:00.000Z',
        });
    });

    it('treats malformed values and older versions as no answer', () => {
        expect(parseConsent(null)).toBeNull();
        expect(parseConsent('not-json')).toBeNull();
        expect(parseConsent(encodeURIComponent('{"v":0,"analytics":true,"marketing":true}'))).toBeNull();
        expect(parseConsent(encodeURIComponent('{"v":1,"analytics":"yes","marketing":true}'))).toBeNull();
    });

    it('lists the host and parent domains, never a bare TLD or an IP', () => {
        expect(cookieDomains('www.fitsport.co.rs')).toEqual(['www.fitsport.co.rs', 'fitsport.co.rs', 'co.rs']);
        expect(cookieDomains('localhost')).toEqual([]);
        expect(cookieDomains('127.0.0.1')).toEqual([]);
    });

    it('recognises admin paths', () => {
        expect(isAdminPath('/admin')).toBe(true);
        expect(isAdminPath('/admin/settings')).toBe(true);
        expect(isAdminPath('/administracija-kluba')).toBe(false);
        expect(isAdminPath('/')).toBe(false);
    });
});

describe('CookieConsent', () => {
    it('renders nothing about consent on the server', async () => {
        const app = createSSRApp({ render: () => h(CookieConsent) });
        app.config.globalProperties.$t = fakeTranslate;
        app.config.globalProperties.$url = (key: string) => `/${key}`;
        app.config.globalProperties.$page = { props: { site: { tracking: IDS } } } as never;

        const html = await renderToString(app);

        expect(html).not.toContain('fs-consent__actions');
        expect(html).not.toContain('consent.accept_all');
        expect(html).not.toContain('<script');
    });

    it('shows the banner when there is no consent cookie, with equal accept and reject buttons', async () => {
        wrapper = mountConsent();
        await nextTick();

        const banner = wrapper.get('.fs-consent');
        expect(banner.isVisible()).toBe(true);
        expect(banner.attributes('role')).toBe('region');
        expect(banner.find('a[href="/cookies"]').exists()).toBe(true);

        const accept = wrapper.get('[data-consent="accept"]');
        const reject = wrapper.get('[data-consent="reject"]');
        expect(accept.text()).toBe('consent.accept_all');
        expect(reject.text()).toBe('consent.reject');
        expect(accept.classes()).toEqual(reject.classes());
        expect(wrapper.get('[data-consent="settings"]').attributes('aria-haspopup')).toBe('dialog');
    });

    it('stays hidden when a valid choice is stored and asks again after a version change', async () => {
        setConsentCookie({ v: CONSENT_VERSION, analytics: false, marketing: false, ts: '2026-11-01T00:00:00.000Z' });
        wrapper = mountConsent();
        await nextTick();
        expect(wrapper.get('.fs-consent').isVisible()).toBe(false);
        wrapper.unmount();

        setConsentCookie({ v: CONSENT_VERSION - 1, analytics: true, marketing: true, ts: '2026-01-01T00:00:00.000Z' });
        wrapper = mountConsent();
        await nextTick();
        expect(wrapper.get('.fs-consent').isVisible()).toBe(true);
    });

    it('accept all stores both categories for 180 days and hides the banner', async () => {
        const cookieSpy = vi.spyOn(document, 'cookie', 'set');
        wrapper = mountConsent();
        await nextTick();

        await wrapper.get('[data-consent="accept"]').trigger('click');

        const consent = storedConsent();
        expect(consent).toMatchObject({ v: 1, analytics: true, marketing: true });
        expect(Object.keys(consent ?? {})).toEqual(['v', 'analytics', 'marketing', 'ts']);
        expect(new Date(String(consent?.ts)).toISOString()).toBe(consent?.ts);

        const written = cookieSpy.mock.calls
            .map(([value]) => value)
            .find((value) => value.startsWith(`${CONSENT_COOKIE}=`));
        expect(written).toContain(`Max-Age=${CONSENT_MAX_AGE_SECONDS}`);
        expect(CONSENT_MAX_AGE_SECONDS).toBe(180 * 24 * 60 * 60);
        expect(written).toContain('Path=/');
        expect(written).toContain('SameSite=Lax');
        expect(written).not.toContain('Secure'); // jsdom runs on http
        cookieSpy.mockRestore();

        expect(wrapper.get('.fs-consent').isVisible()).toBe(false);
        expect(wrapper.get('[role="status"]').text()).toBe('consent.saved');
    });

    it('reject stores both categories as false', async () => {
        wrapper = mountConsent();
        await nextTick();

        await wrapper.get('[data-consent="reject"]').trigger('click');

        expect(storedConsent()).toMatchObject({ v: 1, analytics: false, marketing: false });
        expect(wrapper.get('.fs-consent').isVisible()).toBe(false);
    });

    it('settings dialog: necessary is locked on, toggles start off and save the exact choice', async () => {
        wrapper = mountConsent();
        await nextTick();

        await wrapper.get('[data-consent="settings"]').trigger('click');
        await nextTick();

        const dialog = wrapper.get('[role="dialog"]');
        expect(dialog.attributes('aria-modal')).toBe('true');
        expect(dialog.attributes('aria-labelledby')).toBe('fs-consent-dialog-title');
        expect(document.activeElement?.classList.contains('fs-consent-dialog__close')).toBe(true);

        const necessary = wrapper.get<HTMLInputElement>('input[data-category="necessary"]');
        const analytics = wrapper.get<HTMLInputElement>('input[data-category="analytics"]');
        const marketing = wrapper.get<HTMLInputElement>('input[data-category="marketing"]');
        expect(necessary.element.checked).toBe(true);
        expect(necessary.element.disabled).toBe(true);
        expect(analytics.element.checked).toBe(false);
        expect(marketing.element.checked).toBe(false);
        expect(analytics.attributes('role')).toBe('switch');
        expect(wrapper.get('label[for="fs-consent-analytics"]').text()).toBe('consent.analytics');

        await analytics.setValue(true);
        await wrapper.get('[data-consent="save"]').trigger('click');
        await nextTick();

        expect(storedConsent()).toMatchObject({ analytics: true, marketing: false });
        expect(wrapper.find('[role="dialog"]').exists()).toBe(false);
        expect(wrapper.get('.fs-consent').isVisible()).toBe(false);
    });

    it('Escape closes the dialog without saving, and the banner comes back', async () => {
        wrapper = mountConsent();
        await nextTick();
        await wrapper.get('[data-consent="settings"]').trigger('click');
        await nextTick();

        await wrapper.get('[role="dialog"]').trigger('keydown', { key: 'Escape' });
        await nextTick();

        expect(wrapper.find('[role="dialog"]').exists()).toBe(false);
        expect(storedConsent()).toBeNull();
        expect(wrapper.get('.fs-consent').isVisible()).toBe(true);
    });

    it('opens from the footer link and reflects the stored choice', async () => {
        setConsentCookie({ v: CONSENT_VERSION, analytics: true, marketing: false, ts: '2026-11-01T00:00:00.000Z' });
        wrapper = mountConsent();
        await nextTick();
        expect(wrapper.find('[role="dialog"]').exists()).toBe(false);

        const footer = mountPage(SiteFooter);
        const button = footer.get('.fs-footer__bottom button');
        expect(button.text()).toBe('consent.open_settings');
        await button.trigger('click');
        await nextTick();

        expect(wrapper.find('[role="dialog"]').exists()).toBe(true);
        expect(wrapper.get<HTMLInputElement>('input[data-category="analytics"]').element.checked).toBe(true);
        expect(wrapper.get<HTMLInputElement>('input[data-category="marketing"]').element.checked).toBe(false);
        footer.unmount();
    });

    it('lives in the footer only; the menu carries no legal or cookie links', () => {
        const drawer = mountPage(SiteDrawer, { props: { open: true } });
        expect(drawer.text()).not.toContain('consent.open_settings');
        expect(drawer.text()).not.toContain('nav.privacy');
        expect(drawer.text()).not.toContain('nav.cookies');
        expect(drawer.find('a[href="/politika-privatnosti"]').exists()).toBe(false);
        expect(drawer.find('a[href="/kolacici"]').exists()).toBe(false);
        drawer.unmount();
    });

    it('keeps focus inside the dialog with Tab', async () => {
        wrapper = mountConsent();
        await nextTick();
        window.dispatchEvent(new CustomEvent(OPEN_SETTINGS_EVENT));
        await nextTick();

        const dialog = wrapper.get('[role="dialog"]');
        const save = wrapper.get<HTMLButtonElement>('[data-consent="save"]');
        save.element.focus();
        await dialog.trigger('keydown', { key: 'Tab' });
        expect(document.activeElement?.classList.contains('fs-consent-dialog__close')).toBe(true);

        await dialog.trigger('keydown', { key: 'Tab', shiftKey: true });
        expect(document.activeElement).toBe(save.element);
    });
});

describe('tracking loader', () => {
    it('injects nothing without consent, even when ids are configured', async () => {
        wrapper = mountConsent(IDS);
        await flushPromises();

        expect(trackerScripts()).toHaveLength(0);
        expect((window as TrackingWindow).gtag).toBeUndefined();
        expect((window as TrackingWindow).fbq).toBeUndefined();
    });

    it('injects nothing after rejecting', async () => {
        wrapper = mountConsent(IDS);
        await nextTick();
        await wrapper.get('[data-consent="reject"]').trigger('click');

        expect(trackerScripts()).toHaveLength(0);
    });

    it('injects nothing after accepting when no ids are configured', async () => {
        wrapper = mountConsent({ gaId: null, pixelId: null });
        await nextTick();
        await wrapper.get('[data-consent="accept"]').trigger('click');

        expect(trackerScripts()).toHaveLength(0);
        expect((window as TrackingWindow).gtag).toBeUndefined();
    });

    it('loads only the category that was allowed', async () => {
        wrapper = mountConsent(IDS);
        await nextTick();
        await wrapper.get('[data-consent="settings"]').trigger('click');
        await nextTick();
        await wrapper.get('input[data-category="marketing"]').setValue(true);
        await wrapper.get('[data-consent="save"]').trigger('click');

        const scripts = trackerScripts();
        expect(scripts.map((script) => script.dataset.fsTracker)).toEqual(['pixel']);
        expect(scripts[0]?.src).toBe('https://connect.facebook.net/en_US/fbevents.js');
        expect((window as TrackingWindow).gtag).toBeUndefined();

        const queue = ((window as TrackingWindow).fbq?.queue ?? []) as unknown[][];
        expect(queue[0]).toEqual(['consent', 'grant']);
        expect(queue[1]).toEqual(['init', IDS.pixelId]);
        expect(queue[2]).toEqual(['track', 'PageView']);
        expect((window as TrackingWindow).fbq?.disablePushState).toBe(true);
    });

    it('sets consent mode defaults to denied before config, then grants analytics only', async () => {
        wrapper = mountConsent(IDS);
        await nextTick();
        await wrapper.get('[data-consent="settings"]').trigger('click');
        await nextTick();
        await wrapper.get('input[data-category="analytics"]').setValue(true);
        await wrapper.get('[data-consent="save"]').trigger('click');

        const scripts = trackerScripts();
        expect(scripts.map((script) => script.dataset.fsTracker)).toEqual(['ga']);
        expect(scripts[0]?.src).toBe('https://www.googletagmanager.com/gtag/js?id=G-TEST1234');
        expect(scripts[0]?.async).toBe(true);

        const calls = ((window as TrackingWindow).dataLayer ?? []).map((entry) =>
            Array.from(entry as ArrayLike<unknown>),
        );
        expect(calls[0]).toEqual([
            'consent',
            'default',
            { ad_storage: 'denied', ad_user_data: 'denied', ad_personalization: 'denied', analytics_storage: 'denied' },
        ]);
        expect(calls[1]?.[0]).toBe('js');
        expect(calls[2]).toEqual([
            'config',
            'G-TEST1234',
            { send_page_view: false, allow_google_signals: false, allow_ad_personalization_signals: false },
        ]);
        expect(calls[3]).toEqual(['consent', 'update', { analytics_storage: 'granted' }]);
        expect(calls[4]?.slice(0, 2)).toEqual(['event', 'page_view']);
        expect(calls).toHaveLength(5);
        expect((window as TrackingWindow).fbq).toBeUndefined();
    });

    it('records one page view per Inertia navigation to a new URL', async () => {
        vi.useFakeTimers();
        setConsentCookie({ v: CONSENT_VERSION, analytics: true, marketing: true, ts: '2026-11-01T00:00:00.000Z' });
        wrapper = mountConsent(IDS);
        await nextTick();

        const win = window as TrackingWindow;
        const pageViews = () =>
            (win.dataLayer ?? []).filter((entry) => Array.from(entry as ArrayLike<unknown>)[1] === 'page_view').length;
        const pixelViews = () =>
            ((win.fbq?.queue ?? []) as unknown[][]).filter((args) => args[1] === 'PageView').length;
        expect(pageViews()).toBe(1);
        expect(pixelViews()).toBe(1);

        // Same URL again (e.g. the initial navigate event): no duplicate.
        document.dispatchEvent(new CustomEvent('inertia:navigate', { detail: { page: {} } }));
        vi.advanceTimersByTime(100);
        expect(pageViews()).toBe(1);

        window.history.pushState({}, '', '/cenovnik');
        document.dispatchEvent(new CustomEvent('inertia:navigate', { detail: { page: {} } }));
        vi.advanceTimersByTime(100);
        expect(pageViews()).toBe(2);
        expect(pixelViews()).toBe(2);
        window.history.pushState({}, '', '/');
    });

    it('withdrawing consent revokes, stops page views and deletes the tracking cookies', async () => {
        setConsentCookie({ v: CONSENT_VERSION, analytics: true, marketing: true, ts: '2026-11-01T00:00:00.000Z' });
        wrapper = mountConsent(IDS);
        await nextTick();
        document.cookie = '_ga=GA1.1.123.456; Path=/';
        document.cookie = '_ga_TEST1234=GS1.1.789; Path=/';
        document.cookie = '_fbp=fb.1.123.456; Path=/';
        document.cookie = 'other=keep; Path=/';

        window.dispatchEvent(new CustomEvent(OPEN_SETTINGS_EVENT));
        await nextTick();
        await wrapper.get('[role="dialog"] .fs-consent__btn--quiet').trigger('click'); // reject all

        expect(storedConsent()).toMatchObject({ analytics: false, marketing: false });
        const win = window as TrackingWindow;
        const calls = (win.dataLayer ?? []).map((entry) => Array.from(entry as ArrayLike<unknown>));
        expect(calls.at(-1)).toEqual(['consent', 'update', { analytics_storage: 'denied' }]);
        expect((window as unknown as Record<string, unknown>)['ga-disable-G-TEST1234']).toBe(true);
        expect(((win.fbq?.queue ?? []) as unknown[][]).at(-1)).toEqual(['consent', 'revoke']);

        expect(readCookie('_ga')).toBeNull();
        expect(readCookie('_ga_TEST1234')).toBeNull();
        expect(readCookie('_fbp')).toBeNull();
        expect(readCookie('other')).toBe('keep');

        const before = calls.length;
        window.history.pushState({}, '', '/raspored');
        document.dispatchEvent(new CustomEvent('inertia:navigate', { detail: { page: {} } }));
        await new Promise((resolve) => setTimeout(resolve, 80));
        expect((win.dataLayer ?? []).length).toBe(before);
        window.history.pushState({}, '', '/');
    });
});

describe('Google Tag Manager consent mode', () => {
    /** What resources/views/partials/google-tag-manager.blade.php sets up in the head. */
    function installHeadSnippet(): unknown[] {
        const win = window as TrackingWindow;
        const dataLayer: unknown[] = (win.dataLayer = []);
        win.gtag = function gtag() {
            // eslint-disable-next-line prefer-rest-params
            dataLayer.push(arguments);
        };
        return dataLayer;
    }

    function consentUpdates(dataLayer: unknown[]): unknown[] {
        return dataLayer
            .filter(
                (entry) => !Array.isArray(entry) && typeof entry === 'object' && entry !== null && 'length' in entry,
            )
            .map((entry) => Array.from(entry as ArrayLike<unknown>))
            .filter((call) => call[0] === 'consent' && call[1] === 'update')
            .map((call) => call[2]);
    }

    it('sends nothing while the visitor has not answered', async () => {
        const dataLayer = installHeadSnippet();
        wrapper = mountConsent();
        await flushPromises();

        expect(consentUpdates(dataLayer)).toEqual([]);
        expect(dataLayer).not.toContainEqual({ event: 'fs_consent_update' });
    });

    it('grants everything after accept all and tells the container', async () => {
        const dataLayer = installHeadSnippet();
        wrapper = mountConsent();
        await nextTick();
        await wrapper.get('[data-consent="accept"]').trigger('click');

        expect(consentUpdates(dataLayer)).toEqual([
            {
                analytics_storage: 'granted',
                ad_storage: 'granted',
                ad_user_data: 'granted',
                ad_personalization: 'granted',
            },
        ]);
        expect(dataLayer).toContainEqual({ event: 'fs_consent_update' });
        // GTM loads the tags itself: the site injects no script of its own.
        expect(trackerScripts()).toHaveLength(0);
    });

    it('grants only analytics when only analytics is chosen', async () => {
        const dataLayer = installHeadSnippet();
        wrapper = mountConsent();
        await nextTick();
        await wrapper.get('[data-consent="settings"]').trigger('click');
        await nextTick();
        await wrapper.get('input[data-category="analytics"]').setValue(true);
        await wrapper.get('[data-consent="save"]').trigger('click');

        expect(consentUpdates(dataLayer)).toEqual([
            {
                analytics_storage: 'granted',
                ad_storage: 'denied',
                ad_user_data: 'denied',
                ad_personalization: 'denied',
            },
        ]);
    });

    it('repeats a stored choice on load and denies again after a withdrawal', async () => {
        setConsentCookie({ v: CONSENT_VERSION, analytics: true, marketing: true, ts: '2026-11-01T00:00:00.000Z' });
        const dataLayer = installHeadSnippet();
        wrapper = mountConsent();
        await flushPromises();

        expect(consentUpdates(dataLayer)).toHaveLength(1);

        window.dispatchEvent(new Event(OPEN_SETTINGS_EVENT));
        await nextTick();
        await wrapper.get('input[data-category="analytics"]').setValue(false);
        await wrapper.get('input[data-category="marketing"]').setValue(false);
        await wrapper.get('[data-consent="save"]').trigger('click');

        expect(consentUpdates(dataLayer).at(-1)).toEqual({
            analytics_storage: 'denied',
            ad_storage: 'denied',
            ad_user_data: 'denied',
            ad_personalization: 'denied',
        });
    });
});
