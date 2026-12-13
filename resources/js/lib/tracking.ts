import { ANALYTICS_COOKIE_PATTERNS, MARKETING_COOKIE_PATTERNS, deleteCookies, type ConsentChoice } from '@/lib/consent';

/**
 * Loads Google Analytics 4 and Meta Pixel only after consent, and only when
 * the owner configured an id in the CMS. Nothing here runs during SSR: the
 * loader is created in a component's mounted() hook.
 */

export interface TrackingIds {
    gaId: string | null;
    pixelId: string | null;
}

type Gtag = (...args: unknown[]) => void;

interface Fbq {
    (...args: unknown[]): void;
    callMethod?: (...args: unknown[]) => void;
    queue: unknown[];
    push: Fbq;
    loaded: boolean;
    version: string;
    disablePushState?: boolean;
}

export type TrackingWindow = Window & {
    dataLayer?: unknown[];
    gtag?: Gtag;
    fbq?: Fbq;
    _fbq?: Fbq;
};

export const GA_SCRIPT_ORIGIN = 'https://www.googletagmanager.com';
export const PIXEL_SCRIPT_SRC = 'https://connect.facebook.net/en_US/fbevents.js';

/** Admin pages never load trackers, even when a public error page is rendered under /admin. */
export function isAdminPath(pathname: string): boolean {
    return /^\/admin(\/|$)/.test(pathname);
}

export class TrackingLoader {
    private gaLoaded = false;
    private gaActive = false;
    private pixelLoaded = false;
    private pixelActive = false;
    private lastGaUrl: string | null = null;
    private lastPixelUrl: string | null = null;

    constructor(
        private readonly ids: TrackingIds,
        private readonly win: TrackingWindow = window as TrackingWindow,
        private readonly doc: Document = document,
    ) {}

    get analyticsActive(): boolean {
        return this.gaActive;
    }

    get marketingActive(): boolean {
        return this.pixelActive;
    }

    /** Bring trackers in line with the visitor's choice (null = no answer yet = nothing loads). */
    apply(consent: ConsentChoice | null): void {
        if (isAdminPath(this.win.location.pathname)) {
            return;
        }

        this.updateConsentMode(consent);

        if (consent?.analytics && this.ids.gaId) {
            this.enableAnalytics(this.ids.gaId);
        } else {
            this.disableAnalytics(consent !== null && !consent.analytics);
        }

        if (consent?.marketing && this.ids.pixelId) {
            this.enableMarketing(this.ids.pixelId);
        } else {
            this.disableMarketing(consent !== null && !consent.marketing);
        }
    }

    /** Record a page view for the current URL (once per URL change). */
    pageView(): void {
        const url = this.win.location.href;

        if (this.gaActive && this.win.gtag && url !== this.lastGaUrl) {
            this.lastGaUrl = url;
            this.win.gtag('event', 'page_view', { page_location: url, page_title: this.doc.title });
        }

        if (this.pixelActive && this.win.fbq && url !== this.lastPixelUrl) {
            this.lastPixelUrl = url;
            this.win.fbq('track', 'PageView');
        }
    }

    private enableAnalytics(id: string): void {
        if (this.gaActive) {
            return;
        }

        if (!this.gaLoaded) {
            const dataLayer = (this.win.dataLayer = this.win.dataLayer ?? []);
            // gtag must queue the arguments object itself, not an array.
            this.win.gtag = function gtag() {
                // eslint-disable-next-line prefer-rest-params
                dataLayer.push(arguments);
            };
            const gtag = this.win.gtag;
            gtag('consent', 'default', {
                ad_storage: 'denied',
                ad_user_data: 'denied',
                ad_personalization: 'denied',
                analytics_storage: 'denied',
            });
            gtag('js', new Date());
            gtag('config', id, {
                send_page_view: false,
                allow_google_signals: false,
                allow_ad_personalization_signals: false,
            });
            this.injectScript(`${GA_SCRIPT_ORIGIN}/gtag/js?id=${encodeURIComponent(id)}`, 'ga');
            this.gaLoaded = true;
        }

        this.setGaDisabled(id, false);
        this.win.gtag?.('consent', 'update', { analytics_storage: 'granted' });
        this.gaActive = true;
        this.lastGaUrl = null;
        this.pageView();
    }

    private disableAnalytics(clearCookies: boolean): void {
        if (this.gaActive && this.ids.gaId) {
            this.win.gtag?.('consent', 'update', { analytics_storage: 'denied' });
            this.setGaDisabled(this.ids.gaId, true);
        }
        this.gaActive = false;
        this.lastGaUrl = null;
        if (clearCookies) {
            deleteCookies(ANALYTICS_COOKIE_PATTERNS);
        }
    }

    private enableMarketing(id: string): void {
        if (this.pixelActive) {
            return;
        }

        if (!this.pixelLoaded) {
            this.installPixelStub();
            const fbq = this.win.fbq as Fbq;
            // Inertia changes pages with pushState; we send PageView ourselves, so turn off the pixel's own history tracking.
            fbq.disablePushState = true;
            fbq('consent', 'grant');
            fbq('init', id);
            this.injectScript(PIXEL_SCRIPT_SRC, 'pixel');
            this.pixelLoaded = true;
        } else {
            this.win.fbq?.('consent', 'grant');
        }

        this.pixelActive = true;
        this.lastPixelUrl = null;
        this.pageView();
    }

    private disableMarketing(clearCookies: boolean): void {
        if (this.pixelActive) {
            this.win.fbq?.('consent', 'revoke');
        }
        this.pixelActive = false;
        this.lastPixelUrl = null;
        if (clearCookies) {
            deleteCookies(MARKETING_COOKIE_PATTERNS);
        }
    }

    /**
     * Google Tag Manager (resources/views/partials/google-tag-manager.blade.php) starts with every
     * storage type denied. Pass the visitor's answer on, and tell the container it changed.
     */
    private updateConsentMode(consent: ConsentChoice | null): void {
        if (consent === null || typeof this.win.gtag !== 'function') {
            return;
        }
        const marketing = consent.marketing ? 'granted' : 'denied';
        this.win.gtag('consent', 'update', {
            analytics_storage: consent.analytics ? 'granted' : 'denied',
            ad_storage: marketing,
            ad_user_data: marketing,
            ad_personalization: marketing,
        });
        this.win.dataLayer?.push({ event: 'fs_consent_update' });
    }

    /** Google's documented opt-out flag: while true, gtag.js sends nothing for this id. */
    private setGaDisabled(id: string, disabled: boolean): void {
        (this.win as unknown as Record<string, unknown>)[`ga-disable-${id}`] = disabled;
    }

    /** The standard Meta Pixel base code, without the inline script tag. */
    private installPixelStub(): void {
        if (this.win.fbq) {
            return;
        }
        const fbq = function (...args: unknown[]) {
            if (fbq.callMethod) {
                fbq.callMethod(...args);
            } else {
                fbq.queue.push(args);
            }
        } as Fbq;
        fbq.push = fbq;
        fbq.loaded = true;
        fbq.version = '2.0';
        fbq.queue = [];
        this.win.fbq = fbq;
        if (!this.win._fbq) {
            this.win._fbq = fbq;
        }
    }

    private injectScript(src: string, name: string): void {
        const script = this.doc.createElement('script');
        script.async = true;
        script.src = src;
        script.dataset.fsTracker = name;
        this.doc.head.appendChild(script);
    }
}
