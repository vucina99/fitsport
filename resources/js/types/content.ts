// Shapes of the props produced by App\Http\Presenters\PublicPresenter.

export interface MediaItem {
    id: number;
    src: string;
    large: string;
    srcset: string;
    alt: string;
    caption: string | null;
    width: number | null;
    height: number | null;
    credit: string | null;
    demo: boolean;
}

export interface PagePayload {
    key: string;
    title: string;
    lead: string | null;
    body: string | null;
    legalDraft: boolean;
}

export interface LocationCard {
    id: number;
    slug: string;
    name: string;
    tagline: string | null;
    intro: string | null;
    address: string | null;
    hoursSummary: string | null;
    accent: 'orange' | 'teal' | 'ink';
    demo: boolean;
    href: string;
    hero: MediaItem | null;
}

export interface HourRow {
    day: number;
    label: string;
    opens: string | null;
    closes: string | null;
    closed: boolean;
    note: string | null;
    today: boolean;
}

export interface LocationDetail extends LocationCard {
    story: string | null;
    highlights: { title: string; text: string }[];
    amenities: string[];
    phone: string | null;
    phoneHref: string | null;
    email: string | null;
    mapUrl: string | null;
    verified: boolean;
    hours: HourRow[];
}

export interface PricePlanItem {
    id: number;
    name: string;
    description: string | null;
    conditions: string | null;
    price: number;
    priceFormatted: string;
    unit: 'month' | 'day' | 'session' | 'package' | 'period';
    featured: boolean;
    demo: boolean;
    needsConfirmation: boolean;
    validFrom: string | null;
}

export interface PriceGroup {
    key: string;
    title: string;
    description: string | null;
    plans: PricePlanItem[];
}

export interface Program {
    id: number;
    slug: string;
    name: string;
    summary: string | null;
    description: string | null;
    intensity: number | null;
    duration: number | null;
    demo: boolean;
}

export interface SessionItem {
    id: number;
    date: string;
    weekday: number;
    start: string;
    end: string;
    iso: string;
    minutes: number;
    type: string | null;
    typeSlug: string | null;
    trainer: string | null;
    location: string | null;
    locationSlug: string | null;
    cancelled: boolean;
    cancellationReason: string | null;
    /** Editor note for this class, e.g. "Sparing za takmičare". */
    note: string | null;
    full: boolean;
    demo: boolean;
}

export interface NewsItem {
    id: number;
    title: string;
    excerpt: string | null;
    href: string;
    date: string | null;
    dateLabel: string | null;
    cover: MediaItem | null;
    demo: boolean;
    body?: string | null;
}

export interface FaqItem {
    id: number;
    question: string;
    answer: string;
    category: string | null;
}

export interface PartnerItem {
    id: number;
    name: string;
    description: string | null;
    benefit: string | null;
    url: string | null;
    logo: MediaItem | null;
    demo: boolean;
}

export interface LocationOption {
    id: number;
    slug: string;
    name: string;
    demo: boolean;
}

export interface Pagination {
    current: number;
    last: number;
    prev: string | null;
    next: string | null;
}
