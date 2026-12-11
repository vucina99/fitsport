import { describe, expect, it } from 'vitest';
import LocationTile from '@/components/public/LocationTile.vue';
import Partners from '@/pages/public/Partners.vue';
import type { LocationCard } from '@/types/content';
import { mountPage, pagePayload } from './helpers';

/**
 * Link best practices (Google Search Central, "Link best practices for Google"):
 * crawlable <a href>, anchor text that describes the target, qualified outbound links.
 */
describe('SEO link markup', () => {
    const club = (overrides: Partial<LocationCard> = {}): LocationCard => ({
        id: 1,
        slug: 'big-fashion-pancevo',
        name: 'Big Fashion',
        tagline: null,
        intro: null,
        address: null,
        mapsHref: null,
        hoursSummary: null,
        accent: 'orange',
        demo: false,
        openingSoon: false,
        href: '/lokacije/big-fashion-pancevo',
        hero: null,
        ...overrides,
    });

    it('gives every location card link anchor text that names the club', () => {
        const tiles = [
            club(),
            club({ id: 2, slug: 'nova-misa-pancevo', name: 'Nova Misa', href: '/lokacije/nova-misa-pancevo' }),
        ].map((location) => mountPage(LocationTile, { props: { location } }));

        const anchors = tiles.map((tile) => tile.get('a'));
        expect(anchors[0]!.attributes('href')).toBe('/lokacije/big-fashion-pancevo');
        expect(anchors[0]!.text()).toContain('locations.open');
        expect(anchors[0]!.text()).toContain('Big Fashion');
        expect(anchors[1]!.text()).toContain('Nova Misa');
        // Same visible wording, but the anchors are no longer identical generic text.
        expect(anchors[0]!.text()).not.toBe(anchors[1]!.text());
    });

    it('qualifies partner links as sponsored and keeps them crawlable anchors', () => {
        const wrapper = mountPage(Partners, {
            props: {
                page: pagePayload(),
                partners: [
                    {
                        id: 1,
                        name: 'Partner',
                        group: 'featured',
                        category: null,
                        description: null,
                        benefit: null,
                        url: 'https://partner.example',
                        logo: null,
                        surface: 'light',
                        demo: false,
                    },
                ],
            },
        });

        const link = wrapper.get('a[href="https://partner.example"]');
        expect(link.attributes('rel')?.split(' ')).toEqual(expect.arrayContaining(['sponsored', 'noopener']));
        expect(link.text()).toContain('Partner');
    });
});
