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
}

export interface OpeningHourRow {
    day: number;
    label: string;
    opens: string | null;
    closes: string | null;
    closed: boolean;
}

export interface SiteInfo {
    name: string;
    phone: string | null;
    phoneHref: string | null;
    email: string | null;
    address: string | null;
    hoursSummary: string | null;
    socials: { key: string; label: string; href: string }[];
}

export interface FlashMessages {
    success?: string | null;
    error?: string | null;
}

export interface AdminUser {
    id: number;
    name: string;
    email: string;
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
    auth: { user: AdminUser | null };
    seo?: SeoData;
    ziggy?: unknown;
}
