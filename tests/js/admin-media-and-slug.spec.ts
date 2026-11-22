import { mount } from '@vue/test-utils';
import { describe, expect, it } from 'vitest';
import MediaUploader from '@/components/admin/MediaUploader.vue';
import { SLUG_PATTERN, slugify } from '@/components/admin/slug';

describe('slugify', () => {
    it('transliterates Serbian Latin letters', () => {
        expect(slugify('Čučnjevi, ćevapi, šetnja, žurka i Đorđe')).toBe('cucnjevi-cevapi-setnja-zurka-i-djordje');
    });

    it('produces slugs accepted by the server pattern', () => {
        for (const title of [
            '  Nova grupa: JOGA!  ',
            'Fit Sport -- Big Fashion',
            'Popust 20% za studente',
            'Été à Pančevo',
        ]) {
            const slug = slugify(title);
            expect(slug).toMatch(SLUG_PATTERN);
        }
        expect(slugify('Popust 20% za studente')).toBe('popust-20-za-studente');
    });

    it('returns an empty string for text without letters or digits and respects the max length', () => {
        expect(slugify('!!! ---')).toBe('');
        const long = slugify('reč '.repeat(80), 20);
        expect(long.length).toBeLessThanOrEqual(20);
        expect(long.endsWith('-')).toBe(false);
    });
});

describe('MediaUploader', () => {
    const mountUploader = () =>
        mount(MediaUploader, {
            props: { id: 'up', maxKb: 1, maxFiles: 2 },
            global: { mocks: { $page: { props: { errors: {} } }, $route: () => '/admin/media' } },
        });

    const choose = async (wrapper: ReturnType<typeof mountUploader>, files: File[]) => {
        const input = wrapper.get('input[type="file"]');
        Object.defineProperty(input.element, 'files', { value: files, configurable: true });
        await input.trigger('change');
    };

    it('rejects SVG and oversize files before upload and keeps the button disabled', async () => {
        const wrapper = mountUploader();
        await choose(wrapper, [
            new File(['<svg/>'], 'logo.svg', { type: 'image/svg+xml' }),
            new File([new Uint8Array(4096)], 'big.jpg', { type: 'image/jpeg' }),
        ]);

        const text = wrapper.text();
        expect(text).toContain('logo.svg: dozvoljeni formati su JPG, PNG i WebP.');
        expect(text).toContain('big.jpg: slika je veća od');
        expect(wrapper.get('button[type="submit"]').attributes('disabled')).toBeDefined();
    });

    it('accepts valid images and labels the file input', async () => {
        const wrapper = mountUploader();
        await choose(wrapper, [new File([new Uint8Array(10)], 'a.png', { type: 'image/png' })]);

        expect(wrapper.find('.invalid-feedback').exists()).toBe(false);
        expect(wrapper.get('button[type="submit"]').attributes('disabled')).toBeUndefined();
        expect(wrapper.get('label[for="up-files"]').text()).toContain('JPG, PNG ili WebP');
    });
});
