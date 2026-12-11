import { afterEach, describe, expect, it, vi } from 'vitest';
import AppDownloadDialog from '@/components/public/AppDownloadDialog.vue';
import MapLink from '@/components/public/MapLink.vue';
import Home from '@/pages/public/Home.vue';
import { OPEN_APP_EVENT, openAppDownload } from '@/lib/app-download';
import { mountPage, pagePayload } from './helpers';

vi.mock('@inertiajs/vue3', async (importOriginal) => {
    const actual = await importOriginal<typeof import('@inertiajs/vue3')>();
    return { ...actual, router: { ...actual.router, on: () => () => undefined } };
});

afterEach(() => {
    document.body.innerHTML = '';
    document.documentElement.classList.remove('is-scroll-locked');
});

describe('AppDownloadDialog', () => {
    it('renders nothing until opened, so SSR and hydration agree', () => {
        const wrapper = mountPage(AppDownloadDialog, { attachTo: document.body });
        expect(wrapper.find('[role="dialog"]').exists()).toBe(false);
        wrapper.unmount();
    });

    it('opens from openAppDownload() with an App Store and a Google Play link in new tabs', async () => {
        const wrapper = mountPage(AppDownloadDialog, { attachTo: document.body });
        openAppDownload();
        await wrapper.vm.$nextTick();

        const dialog = wrapper.get('[role="dialog"]');
        expect(dialog.attributes('aria-modal')).toBe('true');
        expect(dialog.attributes('aria-labelledby')).toBe('fs-appdialog-title');
        expect(wrapper.get('#fs-appdialog-title').text()).toBe('app.title');
        expect(document.documentElement.classList.contains('is-scroll-locked')).toBe(true);

        const ios = wrapper.get('a[data-store="ios"]');
        const android = wrapper.get('a[data-store="android"]');
        expect(ios.attributes('href')).toBe('https://apps.apple.com/rs/app/gofitness-app/id1');
        expect(android.attributes('href')).toBe('https://play.google.com/store/apps/details?id=example');
        for (const store of [ios, android]) {
            expect(store.attributes('target')).toBe('_blank');
            expect(store.attributes('rel')).toBe('noopener');
            expect(store.find('svg').exists()).toBe(true);
        }
        expect(ios.attributes('aria-label')).toBe('app.ios_label');
        expect(android.text()).toContain('app.android');
        wrapper.unmount();
    });

    it('leaves out a store that has no link', async () => {
        const wrapper = mountPage(AppDownloadDialog, {
            attachTo: document.body,
            site: { app: { name: 'GoFitness', ios: null, android: 'https://play.google.com/store/apps/details?id=x' } },
        });
        window.dispatchEvent(new CustomEvent(OPEN_APP_EVENT));
        await wrapper.vm.$nextTick();

        expect(wrapper.find('a[data-store="ios"]').exists()).toBe(false);
        expect(wrapper.find('a[data-store="android"]').exists()).toBe(true);
        wrapper.unmount();
    });

    it('focuses the close button, keeps Tab inside, closes on Escape and returns focus', async () => {
        const trigger = document.createElement('button');
        document.body.appendChild(trigger);
        trigger.focus();

        const wrapper = mountPage(AppDownloadDialog, { attachTo: document.body });
        openAppDownload();
        await wrapper.vm.$nextTick();
        await wrapper.vm.$nextTick();

        const close = wrapper.get('.fs-appdialog__close').element as HTMLElement;
        expect(document.activeElement).toBe(close);

        const last = wrapper.get('a[data-store="android"]').element as HTMLElement;
        last.focus();
        await wrapper.get('[role="dialog"]').trigger('keydown', { key: 'Tab' });
        expect(document.activeElement).toBe(close);
        await wrapper.get('[role="dialog"]').trigger('keydown', { key: 'Tab', shiftKey: true });
        expect(document.activeElement).toBe(last);

        await wrapper.get('[role="dialog"]').trigger('keydown', { key: 'Escape' });
        await wrapper.vm.$nextTick();
        expect(wrapper.find('[role="dialog"]').exists()).toBe(false);
        expect(document.activeElement).toBe(trigger);
        expect(document.documentElement.classList.contains('is-scroll-locked')).toBe(false);
        wrapper.unmount();
    });

    it('closes from the backdrop', async () => {
        const wrapper = mountPage(AppDownloadDialog, { attachTo: document.body });
        openAppDownload();
        await wrapper.vm.$nextTick();
        await wrapper.get('.fs-appdialog__backdrop').trigger('click');
        expect(wrapper.find('[role="dialog"]').exists()).toBe(false);
        wrapper.unmount();
    });
});

describe('MapLink', () => {
    it('opens the address in Google Maps in a new tab and says so to screen readers', () => {
        const wrapper = mountPage(MapLink, {
            props: {
                address: 'Novoseljanski put 37A, 26000 Pančevo',
                href: 'https://www.google.com/maps/search/?api=1&query=x',
            },
        });
        const link = wrapper.get('a.fs-maplink');

        expect(link.attributes('href')).toBe('https://www.google.com/maps/search/?api=1&query=x');
        expect(link.attributes('target')).toBe('_blank');
        expect(link.attributes('rel')).toBe('noopener');
        expect(link.text()).toContain('Novoseljanski put 37A, 26000 Pančevo');
        expect(link.get('.visually-hidden').text()).toContain('locations.maps_hint');
    });

    it('shows plain text without a link', () => {
        const wrapper = mountPage(MapLink, { props: { address: 'Adresa 1', href: null } });
        expect(wrapper.find('a').exists()).toBe(false);
        expect(wrapper.text()).toBe('Adresa 1');
    });
});

describe('Home hero', () => {
    it('leads with Fit Sport One Pass and opens the GoFitness app dialog', async () => {
        const listener = vi.fn();
        window.addEventListener(OPEN_APP_EVENT, listener);
        const wrapper = mountPage(Home, { props: { page: pagePayload({ title: 'Teretana|tri lokacije' }) } });

        const actions = wrapper.get('.fs-hero__actions');
        const [onePass, app] = actions.findAll('.fs-btn');
        expect(onePass?.element.tagName).toBe('A');
        expect(onePass?.attributes('href')).toBe('/one-pass');
        expect(onePass?.text()).toContain('home.cta_onepass');
        expect(app?.element.tagName).toBe('BUTTON');
        expect(app?.attributes('aria-haspopup')).toBe('dialog');
        expect(app?.text()).toContain('home.cta_app');

        await app?.trigger('click');
        expect(listener).toHaveBeenCalledTimes(1);
        window.removeEventListener(OPEN_APP_EVENT, listener);
    });

    it('links every club address on the pick cards to Google Maps', () => {
        const wrapper = mountPage(Home, { props: { page: pagePayload({ title: 'Teretana' }) } });
        const link = wrapper.get('.fs-pickcard a.fs-maplink');

        expect(link.attributes('href')).toContain('https://www.google.com/maps/search/');
        expect(link.attributes('target')).toBe('_blank');
        // A club without an address keeps the "coming soon" text, not a link.
        expect(wrapper.findAll('.fs-pickcard a.fs-maplink')).toHaveLength(1);
        expect(wrapper.text()).toContain('locations.details_soon');
    });
});
