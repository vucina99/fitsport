import { describe, expect, it } from 'vitest';
import SiteFooter from '@/components/public/SiteFooter.vue';
import { mountPage } from './helpers';

describe('SiteFooter', () => {
    it('stacks email, hours and social links without headings', () => {
        const wrapper = mountPage(SiteFooter, {
            site: {
                sharedHours: 'Svaki dan 06:00-23:00',
                socials: [{ key: 'instagram', label: 'Instagram', href: 'https://instagram.com/fitsport' }],
            },
        });
        const items = wrapper.findAll('.fs-footer__reach > li');

        expect(items).toHaveLength(3);
        expect(items[0]?.find('a').attributes('href')).toBe('mailto:info@example.test');
        expect(items[1]?.text()).toContain('Svaki dan 06:00-23:00');
        // The hours keep a label for screen readers only.
        expect(items[1]?.find('.visually-hidden').text()).toContain('footer.hours');
        expect(items[2]?.find('a[href="https://instagram.com/fitsport"]').exists()).toBe(true);
        expect(wrapper.find('.fs-footer__reach h2').exists()).toBe(false);
        expect(wrapper.text()).not.toContain('footer.follow');
        expect(wrapper.text()).not.toContain('footer.hours_all');
    });

    it('leaves out what the site does not have', () => {
        const wrapper = mountPage(SiteFooter);

        expect(wrapper.findAll('.fs-footer__reach > li')).toHaveLength(1);
    });
});
