import { describe, expect, it } from 'vitest';
import ClubList from '@/components/public/ClubList.vue';
import SocialLinks from '@/components/public/SocialLinks.vue';
import { mountPage, testSite } from './helpers';

const socials = [
    { key: 'instagram', label: 'Instagram', href: 'https://www.instagram.com/fitsport.pancevo/' },
    { key: 'facebook', label: 'Facebook', href: 'https://www.facebook.com/FitSportHealthFitnessClub' },
    { key: 'tiktok', label: 'TikTok', href: 'https://www.tiktok.com/@example' },
    { key: 'myspace', label: 'MySpace', href: 'https://myspace.example' },
];

describe('SocialLinks', () => {
    it('renders an accessible icon link per known network and skips unknown ones', () => {
        const wrapper = mountPage(SocialLinks, { site: { socials } });
        const links = wrapper.findAll('a');

        expect(links).toHaveLength(3);
        expect(links.map((link) => link.attributes('href'))).toEqual(socials.slice(0, 3).map((s) => s.href));
        for (const link of links) {
            expect(link.attributes('target')).toBe('_blank');
            expect(link.attributes('rel')).toContain('noopener');
            expect(link.attributes('aria-label')).toMatch(/^social_open\[name=/);
            expect(link.find('svg path').attributes('d')).toBeTruthy();
            // Icon only: no visible text inside the link.
            expect(link.text()).toBe('');
        }
    });

    it('keeps a placeholder icon for a network whose link is not entered yet', () => {
        const wrapper = mountPage(SocialLinks, {
            site: { socials: [{ key: 'tiktok', label: 'TikTok', href: null }] },
        });
        const link = wrapper.find('a');

        expect(link.attributes('href')).toBe('#');
        expect(link.attributes('target')).toBeUndefined();
        expect(link.attributes('data-placeholder')).toBe('true');
        expect(link.attributes('aria-label')).toBe('TikTok');
    });

    it('renders nothing without social profiles', () => {
        const wrapper = mountPage(SocialLinks, { site: { socials: [] } });
        expect(wrapper.find('ul').exists()).toBe(false);
    });
});

describe('ClubList hours', () => {
    const clubs = testSite.locations.map((club) => ({ ...club, hoursSummary: 'Svaki dan 06:00-23:00' }));

    it('hides per-club hours when every club shares them', () => {
        const wrapper = mountPage(ClubList, { site: { locations: clubs, sharedHours: 'Svaki dan 06:00-23:00' } });
        expect(wrapper.text()).not.toContain('06:00-23:00');
        expect(wrapper.text()).toContain('Fit Sport Big Fashion');
    });

    it('shows hours under each club when they differ', () => {
        const wrapper = mountPage(ClubList, { site: { locations: clubs, sharedHours: null } });
        expect(wrapper.findAll('.fs-club__line.tabular')).toHaveLength(2);
    });
});
