export type Locale = 'sr' | 'en';

export interface NavLink {
    key: string;
    label: string;
    href: string;
    description?: string | null;
    badge?: string | null;
    active: boolean;
}

export interface NavGroup {
    key: string;
    label: string;
    links: NavLink[];
    active: boolean;
}

export interface SeoAlternate {
    hreflang: string;
    href: string;
}

export interface SeoData {
    title: string;
    description: string;
    canonical: string | null;
    robots: string;
    alternates: SeoAlternate[];
    jsonLd: Record<string, unknown>[];
    ogImage: string | null;
    ogType: string;
    siteName: string;
}

export interface OpeningHourRow {
    day: number;
    label: string;
    opens: string | null;
    closes: string | null;
    closed: boolean;
}

export interface SiteLocation {
    id: number;
    slug: string;
    name: string;
    demo: boolean;
    verified: boolean;
    /** The gym is not open yet. */
    openingSoon: boolean;
    address: string | null;
    /** Google Maps link for the address (opens the Maps app on a phone); null without an address. */
    mapsHref: string | null;
    phone: string | null;
    phoneHref: string | null;
    email: string | null;
    hoursSummary: string | null;
    href: string;
}

/** The members' app and its store links; a store without a link is null. */
export interface SiteApp {
    name: string;
    ios: string | null;
    android: string | null;
}

export interface SiteInfo {
    name: string;
    phone: string | null;
    phoneHref: string | null;
    email: string | null;
    address: string | null;
    hoursSummary: string | null;
    /** href is null until the profile link is entered in the CMS settings. */
    socials: { key: string; label: string; href: string | null }[];
    locations: SiteLocation[];
    /** Set when every club keeps the same hours, so they are shown once. */
    sharedHours: string | null;
    app: SiteApp;
    /** Tracking ids from the CMS; scripts load only after cookie consent. */
    tracking: SiteTracking;
}

export interface SiteTracking {
    /** Google Analytics 4 measurement id (G-...), null when not configured. */
    gaId: string | null;
    /** Meta Pixel id (digits), null when not configured. */
    pixelId: string | null;
}

export interface FlashMessages {
    success?: string | null;
    error?: string | null;
    /** Newsletter sign-up result: 'pending' means the confirmation e-mail is on its way. */
    newsletter?: 'pending' | null;
}

export interface AdminUser {
    id: number;
    name: string;
    email: string;
    /** CMS role value (admin pages only); null when the stored role is unknown. */
    role?: 'admin' | 'editor' | 'reception' | null;
    roleLabel?: string | null;
}

/** What the signed-in CMS role may use. UI hints only; the server authorizes every request. */
export interface AdminPermissions {
    manageContent: boolean;
    manageUsers: boolean;
    useInbox: boolean;
}

export interface SharedProps {
    [key: string]: unknown;
    locale: Locale;
    htmlLang: string;
    alternates: Partial<Record<Locale, string | null>>;
    nav: NavGroup[];
    urls: Record<string, string>;
    site: SiteInfo;
    t: Record<string, string>;
    flash: FlashMessages;
    showDemo: boolean;
    auth: { user: AdminUser | null; permissions?: AdminPermissions };
    seo?: SeoData;
    ziggy?: unknown;
}
