import { afterEach, describe, expect, it } from 'vitest';
import type { VueWrapper } from '@vue/test-utils';
import Gallery from '@/pages/public/Gallery.vue';
import type { MediaItem } from '@/types/content';
import { mountPage, pagePayload } from './helpers';

function media(id: number, overrides: Partial<MediaItem> = {}): MediaItem {
    return {
        id,
        src: `/storage/g/${id}-md.webp`,
        thumb: `/storage/g/${id}-sm.webp`,
        large: `/storage/g/${id}-lg.webp`,
        srcset: `/storage/g/${id}-sm.webp 480w, /storage/g/${id}-md.webp 960w`,
        alt: `Fotografija ${id}`,
        caption: null,
        width: 960,
        height: 640,
        credit: null,
        demo: false,
        ...overrides,
    };
}

const locations = [
    { id: 1, slug: 'big-fashion', name: 'Big Fashion', demo: false },
    { id: 2, slug: 'nova-misa', name: 'Nova Misa', demo: true },
];

const FULL_PHOTO = '[role="dialog"] img.fs-viewer__img:not(.fs-viewer__img--placeholder)';

let wrapper: VueWrapper | null = null;

function mountGallery(props: Record<string, unknown> = {}): VueWrapper {
    wrapper = mountPage(Gallery, {
        attachTo: document.body,
        props: {
            page: pagePayload({ title: 'Galerija', body: null }),
            locations,
            selected: null,
            items: [media(1), media(2, { demo: true, credit: 'Autor' }), media(3)],
            pagination: { current: 1, last: 1, prev: null, next: null },
            ...props,
        },
    });
    return wrapper;
}

afterEach(() => {
    wrapper?.unmount();
    wrapper = null;
    document.documentElement.classList.remove('is-scroll-locked');
});

describe('Gallery page', () => {
    it('renders the location filter with aria-current on the active option', () => {
        const page = mountGallery({ selected: 'nova-misa' });
        const links = page.findAll('.fs-gallery-filter a');

        expect(links.map((a) => a.attributes('href'))).toEqual([
            '/gallery',
            '/gallery?location=big-fashion',
            '/gallery?location=nova-misa',
        ]);
        expect(links[0]!.attributes('aria-current')).toBeUndefined();
        expect(links[2]!.attributes('aria-current')).toBe('true');
        expect(links[2]!.find('.fs-demo-badge').exists()).toBe(true);
    });

    it('renders responsive, lazy loaded thumbnails with demo badges', () => {
        const page = mountGallery();
        const images = page.findAll('.fs-gallery-wall img');

        expect(images).toHaveLength(3);
        expect(images[0]!.attributes('srcset')).toContain('480w');
        expect(images[0]!.attributes('sizes')).toBeTruthy();
        expect(images[0]!.attributes('width')).toBe('960');
        expect(images[2]!.attributes('loading')).toBe('lazy');
        expect(page.findAll('.fs-gallery-wall .fs-demo-badge')).toHaveLength(1);
        expect(page.text()).toContain('gallery.credit[name=Autor]');
    });

    it('opens the lightbox, closes on Escape and returns focus to the trigger', async () => {
        const page = mountGallery();
        const trigger = page.findAll('.fs-gallery-wall__thumb')[1]!;
        (trigger.element as HTMLButtonElement).focus();

        await trigger.trigger('click');

        const dialog = page.find('[role="dialog"]');
        expect(dialog.exists()).toBe(true);
        expect(dialog.attributes('aria-modal')).toBe('true');
        // The small copy shows at once and the full photo stays hidden until it has loaded.
        const photo = dialog.find('img.fs-viewer__img:not(.fs-viewer__img--placeholder)');
        expect(photo.attributes('src')).toBe('/storage/g/2-lg.webp');
        expect(photo.classes()).not.toContain('is-loaded');
        expect(dialog.find('.fs-viewer__img--placeholder').attributes('src')).toBe('/storage/g/2-sm.webp');
        await photo.trigger('load');
        expect(photo.classes()).toContain('is-loaded');
        expect(dialog.find('.fs-viewer__img--placeholder').exists()).toBe(false);
        expect(document.documentElement.classList.contains('is-scroll-locked')).toBe(true);
        expect(dialog.element.contains(document.activeElement)).toBe(true);

        await dialog.trigger('keydown', { key: 'Escape' });
        await page.vm.$nextTick();

        expect(page.find('[role="dialog"]').exists()).toBe(false);
        expect(document.documentElement.classList.contains('is-scroll-locked')).toBe(false);
        expect(document.activeElement).toBe(trigger.element);
    });

    it('navigates with the arrow keys and wraps around', async () => {
        const page = mountGallery();
        await page.findAll('.fs-gallery-wall__thumb')[0]!.trigger('click');

        const dialog = page.find('[role="dialog"]');
        await dialog.trigger('keydown', { key: 'ArrowRight' });
        expect(page.find(FULL_PHOTO).attributes('src')).toBe('/storage/g/2-lg.webp');

        await dialog.trigger('keydown', { key: 'ArrowLeft' });
        await dialog.trigger('keydown', { key: 'ArrowLeft' });
        expect(page.find(FULL_PHOTO).attributes('src')).toBe('/storage/g/3-lg.webp');
    });

    it('changes the photo with a sideways swipe and ignores small or vertical moves', async () => {
        const page = mountGallery();
        await page.findAll('.fs-gallery-wall__thumb')[0]!.trigger('click');
        const figure = page.find('.fs-viewer__figure');

        const swipe = async (from: [number, number], to: [number, number]): Promise<void> => {
            await figure.trigger('touchstart', { changedTouches: [{ clientX: from[0], clientY: from[1] }] });
            await figure.trigger('touchend', { changedTouches: [{ clientX: to[0], clientY: to[1] }] });
        };

        await swipe([300, 200], [120, 210]);
        expect(page.find(FULL_PHOTO).attributes('src')).toBe('/storage/g/2-lg.webp');

        await swipe([300, 200], [280, 200]);
        await swipe([300, 100], [240, 400]);
        expect(page.find(FULL_PHOTO).attributes('src')).toBe('/storage/g/2-lg.webp');

        await swipe([100, 200], [300, 200]);
        expect(page.find(FULL_PHOTO).attributes('src')).toBe('/storage/g/1-lg.webp');
    });

    it('keeps keyboard focus inside the dialog', async () => {
        const page = mountGallery();
        await page.findAll('.fs-gallery-wall__thumb')[0]!.trigger('click');

        const buttons = page.findAll('[role="dialog"] button');
        const last = buttons[buttons.length - 1]!.element as HTMLButtonElement;
        last.focus();
        await page.find('[role="dialog"]').trigger('keydown', { key: 'Tab' });

        expect(document.activeElement).toBe(buttons[0]!.element);
    });

    it('shows an empty state when there are no photos', () => {
        const page = mountGallery({ items: [] });

        expect(page.find('.fs-gallery-wall').exists()).toBe(false);
        expect(page.text()).toContain('gallery.empty');
    });
});
