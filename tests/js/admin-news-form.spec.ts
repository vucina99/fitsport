import { mount } from '@vue/test-utils';
import { beforeEach, describe, expect, it, vi } from 'vitest';

const post = vi.fn();
vi.mock('@inertiajs/vue3', async (importOriginal) => ({
    ...(await importOriginal<typeof import('@inertiajs/vue3')>()),
    router: { post: (...args: unknown[]) => post(...args) },
}));

const { default: NewsForm } = await import('@/pages/admin/news/Form.vue');

const LinkStub = { name: 'Link', props: ['href'], template: '<a :href="href"><slot /></a>' };
const pair = (sr: string, en = '') => ({ sr, en });

const existing = {
    id: 7,
    title: pair('Nova grupa joge', 'New yoga group'),
    slug: pair('nova-grupa-joge', 'new-yoga-group'),
    excerpt: pair(''),
    body: pair('<p>Tekst</p>'),
    seo_title: pair(''),
    seo_description: pair(''),
    cover: { url: '/storage/media/cover-sm.webp', alt: 'Nova grupa joge' },
    published_at: null,
    status: 'draft',
    is_demo: false,
    is_indexable: false,
    is_live: false,
    translation_status: 'approved',
    preview_url: null,
};

function mountForm(postProp: typeof existing | null) {
    return mount(NewsForm, {
        props: { post: postProp },
        global: {
            mocks: {
                $page: {
                    url: '/admin/news',
                    props: {
                        auth: { user: null },
                        flash: {},
                        errors: {},
                        ziggy: { location: 'http://localhost/admin/news' },
                    },
                },
                $route: (name: string, id?: number) => `/${name.replace(/\./g, '/')}${id ? `/${id}` : ''}`,
            },
            stubs: {
                Link: LinkStub,
                Head: true,
                RichTextEditor: true,
                TranslatableField: true,
                TranslationReview: true,
            },
        },
    });
}

describe('News form cover photo', () => {
    beforeEach(() => {
        post.mockReset();
        URL.createObjectURL = vi.fn(() => 'blob:cover');
        URL.revokeObjectURL = vi.fn();
    });

    it('shows the current cover and lets the editor remove it', async () => {
        const wrapper = mountForm(existing);

        expect(wrapper.get('.adm-cover-preview img').attributes('src')).toBe('/storage/media/cover-sm.webp');
        expect(wrapper.get('#cover').attributes('accept')).toBe('image/jpeg,image/png,image/webp');

        await wrapper.get('#remove_cover').setValue(true);
        expect(wrapper.find('.adm-cover-preview img').exists()).toBe(false);
    });

    it('uploads a picked cover as multipart data and updates through _method put', async () => {
        const wrapper = mountForm(existing);
        const file = new File(['x'], 'cover.jpg', { type: 'image/jpeg' });
        const input = wrapper.get('#cover');
        Object.defineProperty(input.element, 'files', { value: [file] });
        await input.trigger('change');

        expect(wrapper.get('.adm-cover-preview img').attributes('src')).toBe('blob:cover');
        // A new photo replaces the old one, so there is nothing to remove any more.
        expect(wrapper.find('#remove_cover').exists()).toBe(false);

        await wrapper.get('form').trigger('submit');

        expect(post).toHaveBeenCalledTimes(1);
        const [url, data, options] = post.mock.calls[0] as [string, Record<string, unknown>, Record<string, unknown>];
        expect(url).toBe('/admin/news/update/7');
        expect(data._method).toBe('put');
        expect(data.cover).toBe(file);
        expect(options.forceFormData).toBe(true);
    });

    it('sends a new post without a cover as plain data', async () => {
        const wrapper = mountForm(null);

        expect(wrapper.text()).toContain('Nema slike');
        await wrapper.get('form').trigger('submit');

        const [url, data, options] = post.mock.calls[0] as [string, Record<string, unknown>, Record<string, unknown>];
        expect(url).toBe('/admin/news/store');
        expect(data._method).toBeUndefined();
        expect(data.cover).toBeNull();
        expect(options.forceFormData).toBe(false);
    });
});

describe('News form indexing checkbox', () => {
    beforeEach(() => post.mockReset());

    it('starts unchecked for a new post and sends the choice', async () => {
        const wrapper = mountForm(null);
        const box = wrapper.get<HTMLInputElement>('#is_indexable');

        expect(box.element.checked).toBe(false);
        expect(wrapper.get('label[for="is_indexable"]').text()).toContain('Indeksiranje');

        await wrapper.get('form').trigger('submit');
        expect((post.mock.calls[0] as [string, Record<string, unknown>])[1].is_indexable).toBe(false);

        await box.setValue(true);
        await wrapper.get('form').trigger('submit');
        expect((post.mock.calls[1] as [string, Record<string, unknown>])[1].is_indexable).toBe(true);
    });

    it('shows the saved choice when editing and lets the editor turn it off', async () => {
        const wrapper = mountForm({ ...existing, is_indexable: true });
        const box = wrapper.get<HTMLInputElement>('#is_indexable');

        expect(box.element.checked).toBe(true);
        await box.setValue(false);
        await wrapper.get('form').trigger('submit');

        expect((post.mock.calls[0] as [string, Record<string, unknown>])[1].is_indexable).toBe(false);
    });
});
