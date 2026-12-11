import { describe, expect, it } from 'vitest';
import { anchorHeadings, htmlToText, slugify } from '@/components/content/content-utils';
import About from '@/pages/public/About.vue';
import Corporate from '@/pages/public/Corporate.vue';
import Equipment from '@/pages/public/Equipment.vue';
import Feedback from '@/pages/public/Feedback.vue';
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
    const base = { category: null, benefit: null, url: null, logo: null, surface: 'light' as const, demo: false };
    const partners = [
        {
            ...base,
            id: 1,
            name: 'Sport Shop Pančevo',
            group: 'featured' as const,
            category: 'Suplementi',
            description: 'Opis',
            benefit: '10% popusta',
            url: 'https://example.test',
            logo: { src: '/img/partneri/shop.png', width: 400, height: 100 },
            surface: 'dark' as const,
            demo: true,
        },
        { ...base, id: 2, name: 'Bez linka', group: 'featured' as const, description: null },
        {
            ...base,
            id: 3,
            name: 'Technogym',
            group: 'equipment' as const,
            description: null,
            logo: { src: '/img/partneri/technogym.png', width: 900, height: 100 },
            surface: 'dark' as const,
        },
        { ...base, id: 4, name: 'Exigo', group: 'equipment' as const, description: null },
    ];

    it('shows featured partners as rows with a logo panel, category, benefit and safe external links', () => {
        const wrapper = mountPage(Partners, { props: { page: pagePayload(), partners } });

        const items = wrapper.findAll('.fs-partner');
        expect(items).toHaveLength(2);
        expect(items[0]!.find('h2').text()).toContain('Sport Shop Pančevo');
        expect(items[0]!.find('.fs-kicker').text()).toBe('Suplementi');
        expect(items[0]!.find('.fs-partner__mark').classes()).toContain('fs-partner__mark--dark');
        expect(items[0]!.find('.fs-partner__mark').attributes('aria-hidden')).toBe('true');
        expect(items[0]!.find('.fs-partner__benefit').text()).toContain('10% popusta');

        const logo = items[0]!.get('img');
        expect(logo.attributes('src')).toBe('/img/partneri/shop.png');
        expect(logo.attributes('alt')).toBe('');
        expect(logo.attributes('width')).toBe('400');
        // A 4:1 wordmark is drawn twice as wide as the base size (square root of the ratio).
        expect(logo.attributes('style')).toContain('--logo-sqrt: 2.000');

        expect(items[1]!.find('.fs-partner__initials').text()).toBe('BL');
        expect(items[1]!.find('.fs-partner__mark').classes()).toContain('fs-partner__mark--light');

        const link = items[0]!.find('a[target="_blank"]');
        expect(link.attributes('href')).toBe('https://example.test');
        expect(link.attributes('rel')).toContain('noopener');
        expect(link.text()).toContain('partners.visit');
        expect(items[1]!.find('a[target="_blank"]').exists()).toBe(false);
        expect(wrapper.find('[role="note"]').text()).toBe('partners.demo_note');
    });

    it('shows equipment brands as one logo collage under a text that names them', () => {
        const wrapper = mountPage(Partners, { props: { page: pagePayload(), partners } });

        const section = wrapper.get('section.fs-brands');
        expect(section.attributes('aria-labelledby')).toBe('partners-equipment');
        expect(section.get('#partners-equipment').text()).toBe('partners.equipment_title');
        expect(section.findAll('.fs-brands__lead').map((p) => p.text())).toEqual([
            'partners.equipment_lead',
            'partners.equipment_text',
        ]);

        const brands = section.findAll('.fs-brands__collage > li');
        expect(brands).toHaveLength(2);
        // In the collage the logo is the brand's only label, so it carries the name.
        const logo = brands[0]!.get('img');
        expect(logo.attributes('alt')).toBe('Technogym');
        expect(logo.attributes('style')).toContain('--logo-sqrt: 3.000');
        expect(brands[0]!.classes()).toContain('fs-brand--dark');
        expect(brands[1]!.classes()).toContain('fs-brand--light');
        expect(brands[1]!.find('img').exists()).toBe(false);
        expect(brands[1]!.text()).toBe('Exigo');
        expect(section.find('h3').exists()).toBe(false);
        expect(section.find('a[target="_blank"]').exists()).toBe(false);
    });

    it('leaves out the equipment section when there are no equipment brands', () => {
        const wrapper = mountPage(Partners, { props: { page: pagePayload(), partners: partners.slice(0, 2) } });
        expect(wrapper.find('section.fs-brands').exists()).toBe(false);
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

    it('Feedback marks the privacy note with the orange bar', () => {
        const wrapper = mountPage(Feedback, { props: { page: pagePayload() } });
        const note = wrapper.find('.fs-note');
        expect(note.text()).toBe('feedback.privacy');
        expect(note.classes()).toContain('fs-note--accent');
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
    });

    it('About lists what the club offers, with the saving and the hours from the CMS', () => {
        const wrapper = mountPage(About, {
            props: { page: pagePayload(), onePassSaving: 40 },
            site: { sharedHours: 'Svaki dan 06:00-23:00' },
        });
        const facts = wrapper.findAll('.fs-clubfact');

        expect(facts).toHaveLength(4);
        expect(facts[0]?.find('.fs-clubfact__value').text()).toBe('about.club_equipment_value');
        expect(facts[0]?.find('a').attributes('href')).toBe('/equipment');
        expect(facts[1]?.find('a').attributes('href')).toBe('/schedule');
        expect(facts[2]?.find('.fs-clubfact__value').text()).toBe('about.club_onepass_value[percent=40]');
        expect(facts[2]?.find('a').attributes('href')).toBe('/one-pass');
        expect(facts[3]?.find('.fs-clubfact__value').text()).toBe('Svaki dan 06:00-23:00');
        expect(facts[3]?.find('a').attributes('href')).toBe('/locations');
    });

    it('About leaves out the hours when the clubs differ and the percent when there is no saving', () => {
        const wrapper = mountPage(About, { props: { page: pagePayload() } });
        const facts = wrapper.findAll('.fs-clubfact');

        expect(facts).toHaveLength(3);
        expect(facts[2]?.find('.fs-clubfact__value').text()).toBe('about.club_onepass_value_plain');
        expect(wrapper.text()).not.toContain('about.club_hours');
    });
});
