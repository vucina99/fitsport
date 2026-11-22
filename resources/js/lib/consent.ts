/**
 * Cookie consent state, stored client side in the first-party `fs_consent` cookie.
 *
 * Contract (the cookie policy text describes exactly this, keep them in sync):
 * - name `fs_consent`, path `/`, SameSite=Lax, Secure on https, valid 180 days;
 * - value: url-encoded JSON `{"v":1,"analytics":bool,"marketing":bool,"ts":"ISO date"}`;
 * - a different `v` counts as "no answer yet", so bumping CONSENT_VERSION asks everyone again.
 *
 * Every function is safe to import during SSR: nothing touches `document` unless it exists.
 */

export const CONSENT_COOKIE = 'fs_consent';
export const CONSENT_VERSION = 1;
export const CONSENT_MAX_AGE_DAYS = 180;
export const CONSENT_MAX_AGE_SECONDS = CONSENT_MAX_AGE_DAYS * 24 * 60 * 60;

/** Window event that opens the cookie settings dialog (footer and menu links dispatch it). */
export const OPEN_SETTINGS_EVENT = 'fs:cookie-settings';
/** Window event fired after a choice is saved, with the new Consent as detail. */
export const CONSENT_CHANGED_EVENT = 'fs:consent-changed';

export interface ConsentChoice {
    analytics: boolean;
    marketing: boolean;
}

export interface Consent extends ConsentChoice {
    v: number;
    ts: string;
}

/** Third-party cookies set by GA4 and Meta Pixel on our own domain, removed when consent is withdrawn. */
export const ANALYTICS_COOKIE_PATTERNS: RegExp[] = [/^_ga$/, /^_ga_.+$/, /^_gid$/, /^_gat(_.+)?$/];
export const MARKETING_COOKIE_PATTERNS: RegExp[] = [/^_fbp$/, /^_fbc$/];

function hasDocument(): boolean {
    return typeof document !== 'undefined';
}

/** Read one cookie value (raw, still url-encoded) from a cookie header string. */
export function readCookie(name: string, cookieString?: string): string | null {
    const source = cookieString ?? (hasDocument() ? document.cookie : '');
    for (const part of source.split(';')) {
        const index = part.indexOf('=');
        if (index === -1) {
            continue;
        }
        if (part.slice(0, index).trim() === name) {
            return part.slice(index + 1).trim();
        }
    }
    return null;
}

/** Parse a stored value; anything malformed or from an older version returns null (ask again). */
export function parseConsent(raw: string | null): Consent | null {
    if (!raw) {
        return null;
    }
    try {
        const data = JSON.parse(decodeURIComponent(raw)) as Partial<Consent> | null;
        if (
            !data ||
            typeof data !== 'object' ||
            data.v !== CONSENT_VERSION ||
            typeof data.analytics !== 'boolean' ||
            typeof data.marketing !== 'boolean'
        ) {
            return null;
        }
        return {
            v: data.v,
            analytics: data.analytics,
            marketing: data.marketing,
            ts: typeof data.ts === 'string' ? data.ts : '',
        };
    } catch {
        return null;
    }
}

export function readConsent(): Consent | null {
    return parseConsent(readCookie(CONSENT_COOKIE));
}

export function buildConsent(choice: ConsentChoice, now: Date = new Date()): Consent {
    return { v: CONSENT_VERSION, analytics: choice.analytics, marketing: choice.marketing, ts: now.toISOString() };
}

export function serializeConsent(consent: Consent): string {
    return encodeURIComponent(
        JSON.stringify({ v: consent.v, analytics: consent.analytics, marketing: consent.marketing, ts: consent.ts }),
    );
}

/** Persist the choice for 180 days and tell the tracking loader about it. */
export function saveConsent(choice: ConsentChoice): Consent {
    const consent = buildConsent(choice);
    if (!hasDocument()) {
        return consent;
    }
    const expires = new Date(Date.now() + CONSENT_MAX_AGE_SECONDS * 1000).toUTCString();
    const secure = window.location.protocol === 'https:' ? '; Secure' : '';
    document.cookie = `${CONSENT_COOKIE}=${serializeConsent(consent)}; Max-Age=${CONSENT_MAX_AGE_SECONDS}; Expires=${expires}; Path=/; SameSite=Lax${secure}`;
    window.dispatchEvent(new CustomEvent<Consent>(CONSENT_CHANGED_EVENT, { detail: consent }));
    return consent;
}

/**
 * Domains a tracking cookie may have been written to: the host itself and every
 * parent domain except the bare TLD (GA writes to the registrable domain, e.g.
 * .fitsport.co.rs). Browsers ignore deletes on public suffixes such as co.rs.
 */
export function cookieDomains(hostname: string): string[] {
    if (!hostname || /^[\d.]+$/.test(hostname) || hostname.includes(':') || !hostname.includes('.')) {
        return [];
    }
    const labels = hostname.split('.');
    const domains: string[] = [];
    for (let i = 0; i < labels.length - 1; i++) {
        domains.push(labels.slice(i).join('.'));
    }
    return domains;
}

/** Delete first-party cookies whose names match, on the current host and its parent domains. */
export function deleteCookies(patterns: RegExp[]): string[] {
    if (!hasDocument()) {
        return [];
    }
    const names = document.cookie
        .split(';')
        .map((part) => part.split('=')[0]?.trim() ?? '')
        .filter((name) => name !== '' && patterns.some((pattern) => pattern.test(name)));
    const expired = 'Expires=Thu, 01 Jan 1970 00:00:00 GMT; Max-Age=0; Path=/';
    const domains = cookieDomains(window.location.hostname);
    for (const name of names) {
        document.cookie = `${name}=; ${expired}`;
        for (const domain of domains) {
            document.cookie = `${name}=; ${expired}; Domain=.${domain}`;
        }
    }
    return names;
}

/** Ask the consent component (if mounted) to open the settings dialog. */
export function openCookieSettings(): void {
    if (typeof window !== 'undefined') {
        window.dispatchEvent(new CustomEvent(OPEN_SETTINGS_EVENT));
    }
}
