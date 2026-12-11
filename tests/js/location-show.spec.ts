import { describe, expect, it } from 'vitest';
import LocationShow from '@/pages/public/LocationShow.vue';
import type { LocationDetail } from '@/types/content';
import { mountPage } from './helpers';

const location: LocationDetail = {
    id: 3,
    slug: 'centar-pancevo',
    name: 'Centar',
    tagline: null,
    intro: 'Fit Sport Centar nalazi se u Ulici Zmaj Jove Jovanovića 2.',
    address: 'Zmaj Jove Jovanovića 2, 26000 Pančevo',
    mapsHref: 'https://www.google.com/maps/place/example',
    hoursSummary: 'Svaki dan 06:00-23:00',
    accent: 'ink',
    demo: false,
    openingSoon: false,
    href: '/lokacije/centar-pancevo',
    hero: null,
    story: null,
    highlights: [],
    amenities: [],
    phone: '+381 64 58 08 173',
    phoneHref: 'tel:+381645808173',
    email: null,
    mapUrl: null,
    verified: true,
    hasSchedule: true,
    hours: [],
};

describe('LocationShow', () => {
    it('says once that the timetable is coming soon when no classes are published', () => {
        const wrapper = mountPage(LocationShow, { props: { location, weekStart: '2026-11-30', sessions: [] } });
        const section = wrapper.get('#raspored');

        // Owner, 03.12.2026: one "Raspored uskoro" instead of "Nema treninga" under every day.
        expect(section.find('.fs-week').exists()).toBe(false);
        expect(section.text()).not.toContain('schedule.no_sessions');
        const days = section.get('.fs-week-soon__days');
        expect(days.attributes('aria-hidden')).toBe('true');
        expect(days.findAll('li')).toHaveLength(7);
        expect(days.findAll('li')[0]!.text()).toContain('days_short.1');

        const panel = section.get('.fs-week-soon__panel');
        expect(panel.findAll('h3')).toHaveLength(1);
        expect(panel.get('h3').text()).toBe('schedule.soon');
        expect(panel.text()).toContain('locations.no_schedule_text');
        expect(panel.get('a[href="tel:+381645808173"]').text()).toContain('+381 64 58 08 173');
        expect(section.find('a[href="/schedule?location=centar-pancevo"]').exists()).toBe(true);
    });

    it('shows no note above a week that has classes', () => {
        const session = {
            id: 1,
            date: '2026-11-30',
            weekday: 1,
            start: '09:00',
            end: '10:00',
            iso: '2026-11-30T09:00:00+01:00',
            minutes: 60,
            type: 'Tae Bo',
            typeSlug: 'tae-bo',
            trainer: 'Anja Obradović',
            location: 'Big Fashion',
            locationSlug: 'big-fashion-pancevo',
            cancelled: false,
            cancellationReason: null,
            note: null,
            full: false,
            demo: false,
        };
        const wrapper = mountPage(LocationShow, { props: { location, weekStart: '2026-11-30', sessions: [session] } });

        expect(wrapper.find('#raspored .fs-week-soon').exists()).toBe(false);
        expect(wrapper.findAll('#raspored .fs-day')).toHaveLength(7);
        expect(wrapper.get('#raspored .fs-session').text()).toContain('Tae Bo');
    });

    it('shows the club photo from its card next to the text', () => {
        const photo = (name: string) => ({
            id: 1,
            src: `/img/oct/md/${name}.webp`,
            thumb: `/img/oct/sm/${name}.webp`,
            large: `/img/oct/${name}.webp`,
            srcset: '',
            alt: name,
            caption: null,
            width: 1200,
            height: 1200,
            credit: null,
            demo: false,
        });

        const wrapper = mountPage(LocationShow, {
            props: { location: { ...location, hero: photo('img_9598') }, weekStart: '2026-11-30' },
        });
        expect(wrapper.find('img[src="/img/oct/md/img_9598.webp"]').exists()).toBe(true);
    });

    it('leaves out the call button for a club without a phone', () => {
        const wrapper = mountPage(LocationShow, {
            props: { location: { ...location, phone: null, phoneHref: null }, weekStart: '2026-11-30' },
        });

        expect(wrapper.find('.fs-week-soon__panel').exists()).toBe(true);
        expect(wrapper.find('.fs-week-soon__panel a[href^="tel:"]').exists()).toBe(false);
    });

    it('marks a gym that opens soon and says its number is coming', () => {
        const wrapper = mountPage(LocationShow, {
            props: {
                location: { ...location, phone: null, phoneHref: null, openingSoon: true },
                weekStart: '2026-11-30',
            },
        });

        expect(wrapper.get('h1 .fs-soon-badge').text()).toBe('locations.opening_soon');
        const card = wrapper.get('.fs-lochero__card');
        expect(card.text()).toContain('locations.phone');
        expect(card.text()).toContain('locations.phone_soon');
        expect(card.find('a[href^="tel:"]').exists()).toBe(false);
    });

    it('shows no opening-soon badge or placeholder for an open gym', () => {
        const wrapper = mountPage(LocationShow, { props: { location, weekStart: '2026-11-30' } });

        expect(wrapper.find('.fs-soon-badge').exists()).toBe(false);
        expect(wrapper.text()).not.toContain('locations.phone_soon');
    });

    it('leaves out the timetable for a gym without group classes, including its links', () => {
        const wrapper = mountPage(LocationShow, {
            props: { location: { ...location, hasSchedule: false }, weekStart: '2026-11-30' },
        });

        expect(wrapper.find('#raspored').exists()).toBe(false);
        expect(wrapper.find('a[href="#raspored"]').exists()).toBe(false);
        expect(wrapper.find('a[href="#galerija"]').exists()).toBe(true);
    });

    it('shows a designed "photos coming soon" panel when the gym has no photos', () => {
        const wrapper = mountPage(LocationShow, { props: { location, weekStart: '2026-11-30', gallery: [] } });
        const panel = wrapper.get('#galerija .fs-gallery-soon');

        expect(panel.get('h3').text()).toBe('locations.gallery_soon_title');
        expect(panel.text()).toContain('locations.no_gallery');
        expect(panel.get('.fs-gallery-soon__frames').attributes('aria-hidden')).toBe('true');
        expect(panel.findAll('.fs-gallery-soon__frame')).toHaveLength(3);
    });
});
