import { describe, expect, it } from 'vitest';
import ClubContactCards from '@/components/public/ClubContactCards.vue';
import type { HourRow, LocationDetail } from '@/types/content';
import { mountPage } from './helpers';

const day = (n: number, opens: string | null, closes: string | null, closed = false): HourRow => ({
    day: n,
    label: `day ${n}`,
    opens,
    closes,
    closed,
    note: null,
    today: false,
});

const location = (overrides: Partial<LocationDetail> = {}): LocationDetail =>
    ({
        id: 1,
        slug: 'centar-pancevo',
        name: 'Centar',
        address: 'Zmaj Jove Jovanovića 2, 26000 Pančevo',
        phone: '+381 64 58 08 173',
        phoneHref: 'tel:+381645808173',
        email: 'info@octagonpancevo.rs',
        mapUrl: 'https://www.google.com/maps/place/example',
        mapsHref: 'https://www.google.com/maps/place/example',
        hoursSummary: 'Svaki dan 06:00-23:00',
        hours: Array.from({ length: 7 }, (_, i) => day(i + 1, '06:00', '23:00')),
        ...overrides,
    }) as unknown as LocationDetail;

const socials = [
    { key: 'instagram', label: 'Instagram', href: 'https://www.instagram.com/fitsport.pancevo/' },
    { key: 'facebook', label: 'Facebook', href: null },
    { key: 'tiktok', label: 'TikTok', href: null },
];

describe('ClubContactCards', () => {
    it('shows address with map link, phone, hours once, email and social icons', () => {
        const wrapper = mountPage(ClubContactCards, { props: { location: location() }, site: { socials } });

        // The whole address card opens Google Maps (the Maps app on a phone) in a new tab.
        const address = wrapper.get('a[href="https://www.google.com/maps/place/example"]');
        expect(address.text()).toContain('Zmaj Jove Jovanovića 2, 26000 Pančevo');
        expect(address.attributes('target')).toBe('_blank');
        expect(address.attributes('rel')).toBe('noopener');
        expect(address.text()).toContain('locations.maps_hint');
        expect(wrapper.find('a[href="tel:+381645808173"]').text()).toContain('+381 64 58 08 173');
        expect(wrapper.text()).toContain('locations.every_day 06:00-23:00');
        expect(wrapper.find('a[href="mailto:info@octagonpancevo.rs"]').text()).toContain('locations.email');
        expect(wrapper.findAll('.fs-socials a')).toHaveLength(3);
        // As on the contact page: the social icons sit under a plain heading, not inside a card.
        expect(wrapper.find('.fs-contact__social h3').text()).toBe('footer.follow');
        expect(wrapper.find('.fs-way .fs-socials').exists()).toBe(false);
    });

    it('shows the general Fit Sport email when it is the club address or the club has none', () => {
        for (const email of ['info@example.test', null]) {
            const wrapper = mountPage(ClubContactCards, { props: { location: location({ email }) } });
            const mail = wrapper.find('a[href="mailto:info@example.test"]');

            expect(mail.exists()).toBe(true);
            expect(mail.text()).toContain('contact.general_title');
        }
    });

    it('falls back to the summary when hours differ and hides missing fields', () => {
        const hours = Array.from({ length: 7 }, (_, i) =>
            i === 6 ? day(7, null, null, true) : day(i + 1, '07:00', '22:00'),
        );
        const wrapper = mountPage(ClubContactCards, {
            props: { location: location({ hours, hoursSummary: null, email: null, mapUrl: null, mapsHref: null }) },
            site: { email: null },
        });

        expect(wrapper.text()).not.toContain('07:00-22:00');
        expect(wrapper.find('a[href^="mailto:"]').exists()).toBe(false);
        expect(wrapper.find('.fs-contact__social').exists()).toBe(false);
        expect(wrapper.find('a[href*="google.com/maps"]').exists()).toBe(false);
        // Without a link the address is still shown, as plain text.
        expect(wrapper.text()).toContain('Zmaj Jove Jovanovića 2, 26000 Pančevo');
    });
});
