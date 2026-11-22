import { describe, expect, it } from 'vitest';
import ErrorPage from '@/pages/public/Error.vue';
import { mountPage } from './helpers';

describe('Error page', () => {
    it('shows the status code, a single h1 and a link home', () => {
        const wrapper = mountPage(ErrorPage, {
            props: { status: 404 },
            t: { 'errors.404_title': 'x', 'errors.404_text': 'y' },
        });

        expect(wrapper.find('.fs-errorpage__code').text()).toBe('404');
        expect(wrapper.text()).toContain('errors.code[status=404]');
        expect(wrapper.findAll('h1')).toHaveLength(1);
        expect(wrapper.find('h1').text()).toBe('errors.404_title');
        expect(wrapper.find('a[href="/home"]').text()).toContain('errors.home');
        expect(wrapper.find('.fs-errorpage__links').exists()).toBe(true);
    });

    it('uses status specific strings when the dictionary has them', () => {
        const wrapper = mountPage(ErrorPage, {
            props: { status: 500 },
            t: { 'errors.500_title': 'a', 'errors.500_text': 'b' },
        });

        expect(wrapper.find('.fs-errorpage__code').text()).toBe('500');
        expect(wrapper.find('h1').text()).toBe('errors.500_title');
        expect(wrapper.find('.fs-errorpage__text').text()).toBe('errors.500_text');
        expect(wrapper.find('.fs-errorpage__links').exists()).toBe(false);
    });

    it('falls back to the 404 copy for statuses without strings', () => {
        const wrapper = mountPage(ErrorPage, { props: { status: 503 }, t: {} });

        expect(wrapper.find('.fs-errorpage__code').text()).toBe('503');
        expect(wrapper.find('h1').text()).toBe('errors.404_title');
        expect(wrapper.find('.fs-errorpage__text').text()).toBe('errors.404_text');
    });
});
