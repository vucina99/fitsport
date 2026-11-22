import { describe, expect, it } from 'vitest';
import CtaBand from '@/components/public/CtaBand.vue';
import { mountPage } from './helpers';

describe('CtaBand', () => {
    it('shows the default copy and both actions', () => {
        const wrapper = mountPage(CtaBand);

        expect(wrapper.find('h2').text()).toBe('home.cta_title');
        expect(wrapper.text()).toContain('home.cta_text');
        expect(wrapper.findAll('.fs-ctaband__actions a').map((a) => a.attributes('href'))).toEqual([
            '/contact',
            '/locations',
        ]);
    });

    it('accepts a page specific title and text', () => {
        const wrapper = mountPage(CtaBand, { props: { title: 'Pokreni svoj tim', text: 'Pošalji upit.' } });

        expect(wrapper.find('h2').text()).toBe('Pokreni svoj tim');
        expect(wrapper.text()).toContain('Pošalji upit.');
    });
});
