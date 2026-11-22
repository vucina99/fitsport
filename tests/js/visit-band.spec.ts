import { describe, expect, it } from 'vitest';
import VisitBand from '@/components/public/VisitBand.vue';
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

const location = (hours: HourRow[]): LocationDetail =>
    ({
        id: 1,
        slug: 'centar-pancevo',
        name: 'Centar',
        address: 'Zmaj Jove Jovanovića 2, 26000 Pančevo',
        phone: '+381 64 58 08 173',
        phoneHref: 'tel:+381645808173',
        email: 'info@octagonpancevo.rs',
        mapUrl: 'https://www.google.com/maps/place/example',
        hours,
    }) as unknown as LocationDetail;

describe('VisitBand', () => {
    it('shows one range instead of a table when every day has the same hours', () => {
        const hours = Array.from({ length: 7 }, (_, i) => day(i + 1, '06:00', '23:00'));
        const wrapper = mountPage(VisitBand, { props: { location: location(hours) } });

        expect(wrapper.find('.fs-visit__big').text()).toBe('06:00-23:00');
        expect(wrapper.find('table').exists()).toBe(false);
        expect(wrapper.find('a[href="https://www.google.com/maps/place/example"]').attributes('rel')).toContain(
            'noopener',
        );
        expect(wrapper.find('a[href="tel:+381645808173"]').text()).toBe('+381 64 58 08 173');
        expect(wrapper.find('a[href="mailto:info@octagonpancevo.rs"]').exists()).toBe(true);
    });

    it('falls back to the full table when hours differ between days', () => {
        const hours = Array.from({ length: 7 }, (_, i) =>
            i === 6 ? day(7, null, null, true) : day(i + 1, '07:00', '22:00'),
        );
        const wrapper = mountPage(VisitBand, { props: { location: location(hours) } });

        expect(wrapper.findAll('.fs-visit__big').map((el) => el.text())).not.toContain('07:00-22:00');
        expect(wrapper.findComponent({ name: 'HoursTable' }).exists()).toBe(true);
    });

    it('tells visitors the map is pending when there is no map link', () => {
        const wrapper = mountPage(VisitBand, {
            props: { location: { ...location([]), mapUrl: null } as unknown as LocationDetail },
        });
        expect(wrapper.text()).toContain('locations.map_pending');
    });
});
