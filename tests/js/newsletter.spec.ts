import { flushPromises, mount } from '@vue/test-utils';
import { beforeEach, describe, expect, it, vi } from 'vitest';
import { LinkStub, mountPage } from './helpers';

const post = vi.fn();
vi.mock('@inertiajs/vue3', async (importOriginal) => ({
    ...(await importOriginal<typeof import('@inertiajs/vue3')>()),
    router: { post: (...args: unknown[]) => post(...args) },
}));

const { default: NewsletterBand } = await import('@/components/public/NewsletterBand.vue');
const { default: NewsletterPage } = await import('@/pages/public/Newsletter.vue');

describe('NewsletterBand', () => {
    beforeEach(() => {
        post.mockReset();
    });

    it('is the orange closing band with the newsletter title and no e-mail preview', () => {
        const wrapper = mountPage(NewsletterBand);

        expect(wrapper.classes()).toEqual(expect.arrayContaining(['fs-ctaband', 'fs-newsletter']));
        expect(wrapper.find('h2').text()).toBe('newsletter.title');
        expect(wrapper.text()).toContain('newsletter.text');
        expect(wrapper.find('.fs-newsletter__preview').exists()).toBe(false);
        expect(wrapper.find('button[type="submit"]').classes()).toContain('fs-ctaband__primary');
    });

    it('has a labelled e-mail field, a consent switch with the privacy link and a hidden honeypot', () => {
        const wrapper = mountPage(NewsletterBand);
        const input = wrapper.find('input[type="email"]');

        expect(wrapper.find(`label[for="${input.attributes('id')}"]`).text()).toBe('newsletter.email');
        expect(input.attributes('autocomplete')).toBe('email');
        expect(wrapper.find('.fs-switch a').attributes('href')).toBe('/privacy');
        expect(wrapper.find('.fs-hp').attributes('aria-hidden')).toBe('true');
        expect(wrapper.find('.fs-hp input').attributes('tabindex')).toBe('-1');
    });

    it('checks the address and the consent before posting', async () => {
        const wrapper = mountPage(NewsletterBand, { attachTo: document.body });

        await wrapper.find('form').trigger('submit');
        expect(post).not.toHaveBeenCalled();
        expect(wrapper.text()).toContain('forms.errors.required');
        expect(wrapper.text()).toContain('newsletter.errors.consent');

        await wrapper.find('input[type="email"]').setValue('nije-adresa');
        await wrapper.find('form').trigger('submit');
        expect(wrapper.text()).toContain('forms.errors.email');
        expect(post).not.toHaveBeenCalled();
        wrapper.unmount();
    });

    it('posts to the newsletter route and shows the check-your-inbox message', async () => {
        post.mockImplementation((_url: string, _data: unknown, options: Record<string, (page?: unknown) => void>) => {
            options.onStart?.();
            options.onSuccess?.({ props: { flash: { newsletter: 'pending' } } });
            options.onFinish?.();
        });
        const wrapper = mountPage(NewsletterBand, { attachTo: document.body });

        await wrapper.find('input[type="email"]').setValue('ana@example.test');
        await wrapper.find('input[type="checkbox"]').setValue(true);
        await wrapper.find('form').trigger('submit');
        await flushPromises();

        expect(post).toHaveBeenCalledWith(
            '/newsletter',
            { email: 'ana@example.test', consent: true, website: '' },
            expect.objectContaining({ preserveScroll: true }),
        );
        const success = wrapper.find('[data-testid="newsletter-success"]');
        expect(success.attributes('role')).toBe('status');
        expect(success.text()).toContain('newsletter.success_title');
        expect(document.activeElement).toBe(success.element);

        await wrapper.find('.fs-newsletter__again').trigger('click');
        expect(wrapper.find('form').exists()).toBe(true);
        expect((wrapper.find('input[type="email"]').element as HTMLInputElement).value).toBe('');
        wrapper.unmount();
    });

    it('shows server errors from its own error bag', () => {
        const wrapper = mount(NewsletterBand, {
            global: {
                mocks: {
                    $t: (key: string) => key,
                    $url: (key: string) => `/${key}`,
                    $page: { props: { errors: { newsletter: { email: 'Adresa nije ispravna.' } }, flash: {} } },
                },
                stubs: { Link: LinkStub },
            },
        });

        expect(wrapper.find('.fs-newsletter__error').text()).toBe('Adresa nije ispravna.');
        expect(wrapper.find('input[type="email"]').attributes('aria-invalid')).toBe('true');
    });
});

describe('Newsletter e-mail link page', () => {
    beforeEach(() => {
        post.mockReset();
    });

    it.each(['confirmed', 'invalid', 'unsubscribed'])('%s: one heading and a way back to the news', (state) => {
        const wrapper = mountPage(NewsletterPage, { props: { state } });

        expect(wrapper.find('h1').text()).toBe(`newsletter.pages.${state}_title`);
        expect(wrapper.find('a').attributes('href')).toBe('/news');
        expect(wrapper.find('[data-testid="newsletter-unsubscribe"]').exists()).toBe(false);
    });

    it('asks before unsubscribing and posts to the same link', async () => {
        const wrapper = mountPage(NewsletterPage, { props: { state: 'unsubscribe' } });
        (wrapper.vm.$page as unknown as { url: string }).url = '/newsletter/odjava/abc';

        await wrapper.find('[data-testid="newsletter-unsubscribe"]').trigger('click');

        expect(post).toHaveBeenCalledWith('/newsletter/odjava/abc', {}, expect.any(Object));
    });
});

describe('Newsletter placement', () => {
    it('replaces the trial band at the end of the home page', async () => {
        const { default: Home } = await import('@/pages/public/Home.vue');
        const wrapper = mountPage(Home, {
            props: { page: { key: 'home', title: 'Fit Sport', lead: '', body: '', legalDraft: false } },
        });

        // The only orange band left on the home page is the newsletter.
        expect(wrapper.findAll('.fs-ctaband')).toHaveLength(1);
        expect(wrapper.element.lastElementChild?.classList.contains('fs-newsletter')).toBe(true);
    });
});
