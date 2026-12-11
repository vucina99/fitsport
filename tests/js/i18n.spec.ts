import { describe, expect, it } from 'vitest';
import { addDays, dayMonth, isoWeekday, todayInBelgrade } from '@/lib/dates';
import { buildUrl, interpolate, keepTogether, translate } from '@/lib/i18n';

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

    it('keeps brand names, units and phone numbers on one line', () => {
        const nb = '\u00A0';
        expect(keepTogether('Kako se plaća Fit Sport One Pass?')).toBe(`Kako se plaća Fit${nb}Sport One${nb}Pass?`);
        expect(keepTogether('Tae Bo ili HIIT, 1.100 m², 3.000 RSD')).toBe(
            `Tae${nb}Bo ili HIIT, 1.100${nb}m², 3.000${nb}RSD`,
        );
        expect(keepTogether('Pozovi +381 64 58 08 173.')).toBe(`Pozovi +381${nb}64${nb}58${nb}08${nb}173.`);
        // Only the gaps inside the names change; other words still wrap normally.
        expect(keepTogether('One more pass at Big Fashion')).toBe(`One more pass at Big${nb}Fashion`);
        expect(translate({ cta: 'Pitaj za Fit Sport One Pass' }, 'cta')).toBe(`Pitaj za Fit${nb}Sport One${nb}Pass`);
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
