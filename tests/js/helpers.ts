import { mount, type VueWrapper } from '@vue/test-utils';
import { defineComponent, h, type Component } from 'vue';
import type { SiteInfo } from '@/types/models';

/** Inertia <Link> stand-in: a plain anchor that keeps attributes and slot content. */
export const LinkStub = defineComponent({
    name: 'Link',
    props: {
        href: { type: String, default: '#' },
    },
    render() {
        return h('a', { href: this.href }, this.$slots.default?.());
    },
});

export const testSite: SiteInfo = {
    name: 'Fit Sport',
    phone: '013 000 000',
    phoneHref: 'tel:+38113000000',
    email: 'info@example.test',
    address: null,
    hoursSummary: null,
    socials: [],
    sharedHours: null,
    app: {
        name: 'GoFitness',
        ios: 'https://apps.apple.com/rs/app/gofitness-app/id1',
        android: 'https://play.google.com/store/apps/details?id=example',
    },
    tracking: { gaId: null, pixelId: null },
    locations: [
        {
            id: 1,
            slug: 'big-fashion-pancevo',
            name: 'Big Fashion',
            demo: false,
            verified: true,
            openingSoon: false,
            address: 'Miloša Obrenovića 12, Pančevo',
            mapsHref: 'https://www.google.com/maps/search/?api=1&query=Milo%C5%A1a%20Obrenovi%C4%87a%2012',
            phone: '013 000 000',
            phoneHref: 'tel:+38113000000',
            email: null,
            hoursSummary: '06:00-23:00',
            href: '/lokacije/big-fashion-pancevo',
        },
        {
            id: 2,
            slug: 'centar-pancevo',
            name: 'Centar',
            demo: false,
            verified: false,
            openingSoon: false,
            address: null,
            mapsHref: null,
            phone: null,
            phoneHref: null,
            email: null,
            hoursSummary: null,
            href: '/lokacije/centar-pancevo',
        },
    ],
};

export interface MountPageOptions {
    props?: Record<string, unknown>;
    /** UI dictionary placed in $page.props.t. $t still returns keys, see below. */
    t?: Record<string, string>;
    locale?: 'sr' | 'en';
    site?: Partial<SiteInfo>;
    attachTo?: HTMLElement | string;
}

/**
 * $t returns the key itself; replacements are appended as "key[name=value]"
 * so specs can assert both the key and the values that were passed.
 */
export function fakeTranslate(key: string, replacements?: Record<string, string | number>): string {
    if (!replacements || Object.keys(replacements).length === 0) {
        return key;
    }
    const parts = Object.entries(replacements).map(([name, value]) => `${name}=${value}`);
    return `${key}[${parts.join(',')}]`;
}

export function mountPage(component: Component, options: MountPageOptions = {}): VueWrapper {
    const $page = {
        props: {
            site: { ...testSite, ...options.site },
            locale: options.locale ?? 'sr',
            t: options.t ?? {},
            urls: {},
            nav: [],
            alternates: {},
            flash: {},
            showDemo: true,
            auth: { user: null },
        },
    };

    return mount(component, {
        props: options.props ?? {},
        attachTo: options.attachTo,
        global: {
            mocks: {
                $t: fakeTranslate,
                $url: (key: string) => `/${key}`,
                $nb: (text: string) => text,
                $page,
            },
            stubs: { Link: LinkStub },
        },
    });
}

export function pagePayload(overrides: Record<string, unknown> = {}) {
    return {
        key: 'test',
        title: 'Naslov stranice',
        lead: 'Uvodni tekst',
        body: '<p>Telo stranice</p>',
        legalDraft: false,
        ...overrides,
    };
}
