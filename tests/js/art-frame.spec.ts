import { describe, expect, it } from 'vitest';
import ArtFrame from '@/components/public/ArtFrame.vue';
import { mountPage } from './helpers';

describe('ArtFrame placeholder', () => {
    it('shows the full brand mark centred when asked and there is no photo', () => {
        const wrapper = mountPage(ArtFrame, { props: { brand: true } });

        expect(wrapper.classes()).toContain('fs-art--brand');
        expect(wrapper.find('img.fs-art__brandmark').attributes('src')).toBe('/img/brand/monogram-negative-1080.webp');
        expect(wrapper.find('img.fs-art__mark').exists()).toBe(false);
    });

    it('keeps the photo when there is one, and the quiet mark by default', () => {
        const photo = mountPage(ArtFrame, { props: { brand: true, image: { src: '/x.webp', alt: 'Sala' } } });
        expect(photo.classes()).not.toContain('fs-art--brand');
        expect(photo.find('img').attributes('src')).toBe('/x.webp');

        expect(mountPage(ArtFrame).find('img.fs-art__mark').exists()).toBe(true);
    });
});
