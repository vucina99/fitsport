import { describe, expect, it } from 'vitest';
import Faq from '@/pages/public/Faq.vue';
import { mountPage, pagePayload } from './helpers';

const faqs = [
    {
        id: 1,
        question: 'Kako se plaća članarina?',
        answer: 'Gotovinom ili karticom.\nNa recepciji.',
        category: 'clanarina',
    },
    { id: 2, question: 'Ima li parkinga?', answer: 'Ima.', category: 'klub' },
    { id: 3, question: 'Da li postoji probni trening?', answer: 'Postoji.', category: 'clanarina' },
];

describe('Faq page', () => {
    it('groups questions by category in first-appearance order', () => {
        const wrapper = mountPage(Faq, {
            props: { page: pagePayload({ title: 'Česta pitanja', body: null }), faqs },
            t: { 'faq.categories.clanarina': 'Članarina i plaćanje' },
        });

        const groups = wrapper.findAll('section.fs-faqgroup');
        expect(groups).toHaveLength(2);
        expect(groups[0]!.attributes('id')).toBe('faq-clanarina');
        expect(groups[0]!.findAll('summary').map((s) => s.text())).toEqual([
            'Kako se plaća članarina?',
            'Da li postoji probni trening?',
        ]);
        expect(groups[1]!.findAll('summary').map((s) => s.text())).toEqual(['Ima li parkinga?']);

        // Known category key is translated, unknown free text is shown as written (capitalised).
        expect(groups[0]!.find('h2').text()).toContain('faq.categories.clanarina');
        expect(groups[1]!.find('h2').text()).toContain('Klub');

        // No jump links and no numbers in front of the group titles.
        expect(wrapper.find('.fs-faqpage__topics').exists()).toBe(false);
        expect(wrapper.find('.fs-faqgroup__num').exists()).toBe(false);
        expect(groups[0]!.find('h2').text()).toBe('faq.categories.clanarina');
    });

    it('renders every question as a native details element with plain text answers', () => {
        const wrapper = mountPage(Faq, {
            props: {
                page: pagePayload(),
                faqs: [{ id: 9, question: 'Q?', answer: '<b>not html</b>', category: null }],
            },
        });

        const details = wrapper.findAll('details');
        expect(details).toHaveLength(1);
        expect(details[0]!.find('.fs-faqitem__answer').text()).toBe('<b>not html</b>');
        expect(details[0]!.find('b').exists()).toBe(false);
        // A single uncategorised group gets no visible group heading or topic nav, only an accessible one.
        expect(wrapper.find('.fs-faqgroup__title').exists()).toBe(false);
        expect(wrapper.find('.fs-faqpage__topics').exists()).toBe(false);
        expect(wrapper.find('h2.visually-hidden').text()).toBe('faq.list_title');
    });

    it('shows the empty state and the contact aside', () => {
        const wrapper = mountPage(Faq, { props: { page: pagePayload(), faqs: [] } });

        expect(wrapper.text()).toContain('faq.empty');
        expect(wrapper.find('.fs-asidecta a[href="/contact"]').exists()).toBe(true);
        expect(wrapper.find('a[href="tel:+38113000000"]').exists()).toBe(true);
        expect(wrapper.findAll('h1')).toHaveLength(1);
    });
});
