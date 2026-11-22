import { describe, expect, it } from 'vitest';
import { anchorHeadings, htmlToText, slugify } from '@/components/content/content-utils';
import About from '@/pages/public/About.vue';
import Corporate from '@/pages/public/Corporate.vue';
import Equipment from '@/pages/public/Equipment.vue';
import Partners from '@/pages/public/Partners.vue';
import { mountPage, pagePayload } from './helpers';

describe('content utils', () => {
    it('slugifies Serbian Latin text', () => {
        expect(slugify('Čišćenje i đubrivo: Žuta zona')).toBe('ciscenje-i-djubrivo-zuta-zona');
        expect(slugify('  ---  ')).toBe('');
    });

    it('extracts plain text from HTML', () => {
        expect(htmlToText('<strong>A</strong> &amp; <em>B</em>&nbsp;C')).toBe('A & B C');
    });

    it('keeps existing heading ids and leaves the rest of the markup untouched', () => {
        const { html, headings } = anchorHeadings('<h2 id="custom">Prvi</h2><h3>Ostaje</h3><h2 class="x">Drugi</h2>');
        expect(headings).toEqual([
            { id: 'custom', text: 'Prvi' },
            { id: 'drugi', text: 'Drugi' },
        ]);
        expect(html).toBe('<h2 id="custom">Prvi</h2><h3>Ostaje</h3><h2 class="x" id="drugi">Drugi</h2>');
    });
});

describe('Partners page', () => {
    const partners = [
        {
            id: 1,
            name: 'Sport Shop Pančevo',
            description: 'Opis',
            benefit: '10% popusta',
            url: 'https://example.test',
            logo: null,
            demo: true,
        },
        { id: 2, name: 'Bez linka', description: null, benefit: null, url: null, logo: null, demo: false },
    ];

    it('lists partners with highlighted benefit and safe external links', () => {
        const wrapper = mountPage(Partners, { props: { page: pagePayload(), partners } });

        const items = wrapper.findAll('.fs-partner');
        expect(items).toHaveLength(2);
        expect(items[0]!.find('.fs-partner__benefit').text()).toContain('10% popusta');
        expect(items[0]!.find('.fs-partner__initials').text()).toBe('SS');

        const link = items[0]!.find('a[target="_blank"]');
        expect(link.attributes('href')).toBe('https://example.test');
        expect(link.attributes('rel')).toContain('noopener');
        expect(link.text()).toContain('partners.visit');
        expect(items[1]!.find('a[target="_blank"]').exists()).toBe(false);
        expect(wrapper.find('[role="note"]').text()).toBe('partners.demo_note');
    });

    it('shows the empty state', () => {
        const wrapper = mountPage(Partners, { props: { page: pagePayload(), partners: [] } });
        expect(wrapper.text()).toContain('partners.empty');
    });
});

describe('Editorial pages', () => {
    it('Equipment renders the CMS body as zones next to the call to action', () => {
        const wrapper = mountPage(Equipment, { props: { page: pagePayload({ body: '<h2>Snaga</h2><p>Opis</p>' }) } });

        expect(wrapper.find('.fs-prose--zones h2').text()).toBe('Snaga');
        expect(wrapper.find('.fs-asidecta a[href="/contact"]').exists()).toBe(true);
        expect(wrapper.findAll('h1')).toHaveLength(1);
    });

    it('Corporate ends with a customised CTA band pointing to contact', () => {
        const wrapper = mountPage(Corporate, { props: { page: pagePayload() } });

        const band = wrapper.find('.fs-ctaband');
        expect(band.find('h2').text()).toBe('corporate.cta_title');
        expect(band.find('a[href="/contact"]').exists()).toBe(true);
        expect(wrapper.findAll('.fs-steps li')).toHaveLength(3);
    });

    it('About shows the story and the location tiles', () => {
        const wrapper = mountPage(About, {
            props: {
                page: pagePayload({ body: '<p>Priča kluba</p>' }),
                locations: [
                    {
                        id: 1,
                        slug: 'big-fashion',
                        name: 'Big Fashion',
                        tagline: null,
                        intro: null,
                        address: null,
                        hoursSummary: null,
                        accent: 'orange',
                        demo: false,
                        href: '/lokacije/big-fashion',
                        hero: null,
                    },
                ],
            },
        });

        expect(wrapper.find('.fs-story .fs-prose').text()).toBe('Priča kluba');
        expect(wrapper.findAll('.fs-loc')).toHaveLength(1);
        expect(wrapper.findAll('.fs-values li')).toHaveLength(4);
    });
});
