import { describe, expect, it } from 'vitest';
import Legal from '@/pages/public/Legal.vue';
import { mountPage, pagePayload } from './helpers';

const body =
    '<h2>Ko smo mi</h2><p>Tekst.</p><h2>Koje podatke &amp; zašto</h2><p>Još teksta.</p><h2>Ko smo mi</h2><p>Ponovo.</p>';

describe('Legal page', () => {
    it('shows the draft notice only when the document is a legal draft', () => {
        const draft = mountPage(Legal, { props: { page: pagePayload({ legalDraft: true, body }) } });
        const notice = draft.find('[role="note"]');
        expect(notice.exists()).toBe(true);
        expect(notice.text()).toContain('draft_banner');

        const approved = mountPage(Legal, { props: { page: pagePayload({ legalDraft: false, body }) } });
        expect(approved.find('[role="note"]').exists()).toBe(false);
        expect(approved.text()).not.toContain('draft_banner');
    });

    it('builds a table of contents with unique anchors from the h2 headings', () => {
        const wrapper = mountPage(Legal, { props: { page: pagePayload({ body }) } });

        const links = wrapper.findAll('.fs-legal__toc a');
        expect(links.map((a) => a.text())).toEqual(['Ko smo mi', 'Koje podatke & zašto', 'Ko smo mi']);
        expect(links.map((a) => a.attributes('href'))).toEqual(['#ko-smo-mi', '#koje-podatke-zasto', '#ko-smo-mi-2']);

        const headings = wrapper.findAll('.fs-legal__body h2');
        expect(headings.map((h) => h.attributes('id'))).toEqual(['ko-smo-mi', 'koje-podatke-zasto', 'ko-smo-mi-2']);
        expect(wrapper.findAll('h1')).toHaveLength(1);
    });

    it('falls back to a pending message without a body', () => {
        const wrapper = mountPage(Legal, { props: { page: pagePayload({ body: null }) } });

        expect(wrapper.find('.fs-legal__toc').exists()).toBe(false);
        expect(wrapper.text()).toContain('content.pending');
    });
});
