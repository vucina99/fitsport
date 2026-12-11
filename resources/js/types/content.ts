// Shapes of the props produced by App\Http\Presenters\PublicPresenter.

export interface MediaItem {
    id: number;
    src: string;
    /** The smallest copy (480 px): grid tiles and the placeholder while the full photo loads. */
    thumb: string;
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
    /** Google Maps link for the address (opens the Maps app on a phone); null without an address. */
    mapsHref: string | null;
    hoursSummary: string | null;
    accent: 'orange' | 'teal' | 'ink';
    demo: boolean;
    /** The gym is not open yet. */
    openingSoon: boolean;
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
    /** False for a gym without group classes: no timetable section. */
    hasSchedule: boolean;
    hours: HourRow[];
}

export interface PricePlanItem {
    id: number;
    name: string;
    description: string | null;
    conditions: string | null;
    price: number;
    priceFormatted: string;
    unit: 'month' | 'day' | 'session' | 'package' | 'period' | 'year';
    /** Monthly instalments the member commits to (One Pass); null for plans without a commitment. */
    commitmentMonths: number | null;
    /** price x commitmentMonths, formatted for the locale; null without a commitment. */
    commitmentTotalFormatted: string | null;
    featured: boolean;
    demo: boolean;
    needsConfirmation: boolean;
    validFrom: string | null;
    /** For a group class One Pass covers: its monthly price on each One Pass term, longest first. */
    onePassRates?: OnePassRate[];
}

export interface OnePassRate {
    months: number;
    price: number;
    priceFormatted: string;
}

export interface OnePassPlan extends PricePlanItem {
    months: number;
    total: number;
    totalFormatted: string;
    monthlySaving: number;
    monthlySavingFormatted: string | null;
    savingPercent: number;
    saving: number;
    savingFormatted: string | null;
}

/** The student One Pass: an instalment plan plus how much less a month it is than the regular one. */
export interface OnePassStudentPlan extends OnePassPlan {
    regularMonths: number;
    belowRegular: number;
    belowRegularFormatted: string | null;
}

export interface OnePassAnnualPlan extends PricePlanItem {
    perMonthFormatted: string;
    saving: number;
    savingFormatted: string | null;
}

export interface OnePassYearRow {
    key: 'monthly' | 'one-pass' | 'annual';
    label: string;
    amount: number;
    formatted: string;
    savingFormatted: string | null;
}

/** The One Pass offer of the main club, built from its price list (App\Services\Pricing\OnePassOffer). */
export interface OnePassOffer {
    location: string;
    plans: OnePassPlan[];
    best: OnePassPlan;
    student: OnePassStudentPlan | null;
    monthly: PricePlanItem | null;
    annual: OnePassAnnualPlan | null;
    day: PricePlanItem | null;
    group: PricePlanItem[];
    yearly: OnePassYearRow[];
    demo: boolean;
}

export interface OnePassClass {
    type: string;
    slug: string | null;
    trainer: string | null;
    demo: boolean;
    included: boolean;
    slots: { time: string; days: number[] }[];
}

export interface PriceGroup {
    key: string;
    title: string;
    description: string | null;
    /** What the group means at this gym, e.g. that its classes run elsewhere. */
    note?: string | null;
    /** How the note shows: a plain info note, or a FitPass card that says it is (or is not) accepted. */
    noteKind?: 'info' | 'fitpass' | 'fitpass-no' | null;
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
    /** Coaches of the upcoming classes; only sent by the trainings page. */
    trainers?: string[];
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

export interface PartnerLogo {
    src: string;
    width: number;
    height: number;
}

export interface PartnerItem {
    id: number;
    name: string;
    /** 'featured': a large row with text; 'equipment': a tile in the brand grid. */
    group: 'featured' | 'equipment';
    category: string | null;
    description: string | null;
    benefit: string | null;
    url: string | null;
    logo: PartnerLogo | null;
    /** Background of the logo panel in a featured row. */
    surface: 'dark' | 'light';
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
