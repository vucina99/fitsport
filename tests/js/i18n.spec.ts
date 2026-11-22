import { describe, expect, it } from 'vitest';
import { addDays, dayMonth, isoWeekday, todayInBelgrade } from '@/lib/dates';
import { buildUrl, interpolate, translate } from '@/lib/i18n';

describe('i18n helpers', () => {
    it('translates known keys and falls back to the key', () => {
        expect(translate({ 'nav.home': 'Početna' }, 'nav.home')).toBe('Početna');
        expect(translate({}, 'nav.missing')).toBe('nav.missing');
    });

    it('interpolates Laravel style placeholders', () => {
        expect(interpolate('Nedelja :from - :to', { from: '23.11.', to: '29.11.2026.' })).toBe(
            'Nedelja 23.11. - 29.11.2026.',
        );
    });

    it('builds localized URLs from route patterns', () => {
        const urls = { 'locations.show': '/en/locations/{location}', pricing: '/en/pricing' };
        expect(buildUrl(urls, 'locations.show', { location: 'big-fashion-pancevo' })).toBe(
            '/en/locations/big-fashion-pancevo',
        );
        expect(buildUrl(urls, 'pricing')).toBe('/en/pricing');
        expect(buildUrl(urls, 'unknown')).toBe('#');
    });
});

describe('date helpers', () => {
    it('computes the Belgrade calendar date across midnight UTC', () => {
        // 23:30 UTC on 21 Nov is already 22 Nov in Belgrade (UTC+1 in winter)
        expect(todayInBelgrade(new Date('2026-11-21T23:30:00Z'))).toBe('2026-11-22');
        // 22:30 UTC on 30 Jun is 1 Jul in Belgrade (UTC+2 in summer)
        expect(todayInBelgrade(new Date('2026-06-30T22:30:00Z'))).toBe('2026-07-01');
    });

    it('adds days across the DST change without drifting', () => {
        expect(addDays('2026-10-24', 2)).toBe('2026-10-26');
        expect(addDays('2027-03-27', 1)).toBe('2027-03-28');
    });

    it('returns ISO weekdays and short labels', () => {
        expect(isoWeekday('2026-11-23')).toBe(1);
        expect(isoWeekday('2026-11-29')).toBe(7);
        expect(dayMonth('2026-11-05')).toBe('5.11.');
    });
});
