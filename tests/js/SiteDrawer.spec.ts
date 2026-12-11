import { mount } from '@vue/test-utils';
import { describe, expect, it, vi } from 'vitest';
import { defineComponent, h } from 'vue';
import SiteDrawer from '@/components/public/SiteDrawer.vue';
import { OPEN_APP_EVENT } from '@/lib/app-download';

const LinkStub = defineComponent({
    props: { href: { type: String, default: '' } },
    render() {
        return h('a', { ...this.$attrs, href: this.href }, this.$slots.default?.());
    },
});

const page = {
    props: {
        locale: 'sr',
        alternates: { sr: '/', en: '/en' },
        site: {
            name: 'Fit Sport',
            phone: '+381 13 332 303',
            phoneHref: 'tel:+38113332303',
            email: 'kontakt@fitsport.co.rs',
            address: 'Adresa',
            hoursSummary: 'Svaki dan 06:00-23:00',
            socials: [],
        },
        nav: [
            {
                key: 'club',
                label: 'Klub',
                active: false,
                links: [{ key: 'home', label: 'Početna', href: '/', active: false, description: null, badge: null }],
            },
            {
                key: 'locations',
                label: 'Lokacije',
                active: true,
                links: [
                    {
                        key: 'locations',
                        label: 'Sve lokacije',
                        href: '/lokacije',
                        active: false,
                        description: null,
                        badge: null,
                    },
                    {
                        key: 'location:nova-misa-pancevo',
                        label: 'Nova Misa',
                        href: '/lokacije/nova-misa-pancevo',
                        active: true,
                        description: null,
                        badge: 'DEMO',
                    },
                ],
            },
        ],
    },
};

function mountDrawer(open = false) {
    return mount(SiteDrawer, {
        props: { open },
        attachTo: document.body,
        global: {
            stubs: { Link: LinkStub },
            mocks: {
                $page: page,
                $t: (key: string) => key,
                $url: (key: string) => `/${key}`,
            },
        },
    });
}

describe('SiteDrawer', () => {
    it('is hidden from assistive tech while closed', () => {
        const wrapper = mountDrawer(false);
        const panel = wrapper.get('#fs-drawer');
        expect(panel.attributes('aria-hidden')).toBe('true');
        expect(panel.classes()).not.toContain('is-open');
        wrapper.unmount();
    });

    it('shows every group at once, without numbering, and marks the current link', async () => {
        const wrapper = mountDrawer(false);
        await wrapper.setProps({ open: true });
        expect(wrapper.get('#fs-drawer').classes()).toContain('is-open');
        expect(wrapper.get('#navgroup-club').text()).toBe('Klub');
        expect(wrapper.get('#navgroup-locations').text()).toBe('Lokacije');
        expect(wrapper.find('#navpanel-club').isVisible()).toBe(true);
        expect(wrapper.find('#navpanel-locations').isVisible()).toBe(true);
        expect(wrapper.text()).not.toMatch(/(^|\s)0[1-9](\s|$)/);
        const current = wrapper.find('[aria-current="page"]');
        expect(current.exists()).toBe(true);
        expect(current.text()).toContain('Nova Misa');
        expect(current.text()).toContain('DEMO');
        wrapper.unmount();
    });

    it('emits close on Escape and from the close button', async () => {
        const wrapper = mountDrawer(true);
        await wrapper.get('#fs-drawer').trigger('keydown', { key: 'Escape' });
        expect(wrapper.emitted('close')).toHaveLength(1);
        await wrapper.get('.fs-drawer__close').trigger('click');
        expect(wrapper.emitted('close')).toHaveLength(2);
        wrapper.unmount();
    });

    it('offers the GoFitness app: closes the menu first, then opens the app dialog', async () => {
        vi.useFakeTimers();
        const listener = vi.fn();
        window.addEventListener(OPEN_APP_EVENT, listener);
        const wrapper = mountDrawer(true);

        const button = wrapper.get('button.fs-drawer__app');
        expect(button.attributes('aria-haspopup')).toBe('dialog');
        expect(button.text()).toContain('drawer.app_title');
        expect(button.findAll('.fs-drawer__app-store')).toHaveLength(2);

        await button.trigger('click');
        expect(wrapper.emitted('close')).toHaveLength(1);
        expect(listener).not.toHaveBeenCalled();
        vi.runAllTimers();
        expect(listener).toHaveBeenCalledTimes(1);

        window.removeEventListener(OPEN_APP_EVENT, listener);
        vi.useRealTimers();
        wrapper.unmount();
    });

    it('drops the trial-training button and the legal links from the menu', () => {
        const wrapper = mountDrawer(true);
        expect(wrapper.text()).not.toContain('drawer.cta');
        expect(wrapper.find('a[href="/contact"].fs-btn').exists()).toBe(false);
        expect(wrapper.find('a[href="/privacy"]').exists()).toBe(false);
        expect(wrapper.find('a[href="/cookies"]').exists()).toBe(false);
        expect(wrapper.text()).not.toContain('consent.open_settings');
        wrapper.unmount();
    });

    it('keeps Tab focus inside the open drawer', async () => {
        const wrapper = mountDrawer(true);
        const panel = wrapper.get('#fs-drawer').element as HTMLElement;
        // jsdom has no layout, so give every focusable element an offsetParent.
        panel.querySelectorAll<HTMLElement>('a, button').forEach((element) => {
            Object.defineProperty(element, 'offsetParent', { get: () => panel, configurable: true });
        });
        const focusables = Array.from(panel.querySelectorAll<HTMLElement>('a[href], button'));
        const first = focusables[0]!;
        const last = focusables[focusables.length - 1]!;

        last.focus();
        await wrapper.get('#fs-drawer').trigger('keydown', { key: 'Tab' });
        expect(document.activeElement).toBe(first);

        first.focus();
        await wrapper.get('#fs-drawer').trigger('keydown', { key: 'Tab', shiftKey: true });
        expect(document.activeElement).toBe(last);
        wrapper.unmount();
    });
});
