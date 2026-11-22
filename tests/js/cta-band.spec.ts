import { describe, expect, it } from 'vitest';
import CtaBand from '@/components/public/CtaBand.vue';
import type { SiteLocation } from '@/types/models';
import { mountPage, testSite } from './helpers';

const club = testSite.locations[0] as SiteLocation;

describe('CtaBand', () => {
    it('shows the club count, the shared hours and both actions', () => {
        const locations = [club, { ...club, id: 2, slug: 'b' }, { ...club, id: 3, slug: 'c' }];
        const wrapper = mountPage(CtaBand, { site: { locations, sharedHours: 'Svaki dan 06:00-23:00' } });

        const facts = wrapper.findAll('.fs-ctaband__facts li');
        expect(facts[0]?.text()).toContain('3');
        expect(facts[0]?.text()).toContain('cta.clubs_few');
        expect(facts[1]?.text()).toContain('06:00-23:00');
        expect(wrapper.findAll('.fs-ctaband__actions a').map((a) => a.attributes('href'))).toEqual([
            '/contact',
            '/locations',
        ]);
        expect(wrapper.find('h2').text()).toBe('home.cta_title');
    });

    it('uses Serbian plural forms and hides hours that differ per club', () => {
        const one = mountPage(CtaBand, { site: { locations: [club], sharedHours: null } });
        expect(one.text()).toContain('cta.clubs_one');
        expect(one.text()).not.toContain('cta.every_day');

        const five = Array.from({ length: 5 }, (_, i) => ({ ...club, id: i + 1, slug: `c${i}` }));
        expect(mountPage(CtaBand, { site: { locations: five } }).text()).toContain('cta.clubs_many');
    });

    it('accepts a page specific title and text', () => {
        const wrapper = mountPage(CtaBand, { props: { title: 'Pokreni svoj tim', text: 'Pošalji upit.' } });
        expect(wrapper.find('h2').text()).toBe('Pokreni svoj tim');
        expect(wrapper.text()).toContain('Pošalji upit.');
    });
});
