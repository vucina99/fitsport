import { describe, expect, it } from 'vitest';
import News from '@/pages/public/News.vue';
import NewsShow from '@/pages/public/NewsShow.vue';
import type { NewsItem } from '@/types/content';
import { mountPage, pagePayload } from './helpers';

function post(id: number, overrides: Partial<NewsItem> = {}): NewsItem {
    return {
        id,
        title: `Vest ${id}`,
        excerpt: `Kratak opis ${id}`,
        href: `/novosti/vest-${id}`,
        date: '2026-11-20',
        dateLabel: '20. novembar 2026.',
        cover: null,
        demo: false,
        ...overrides,
    };
}

describe('News listing', () => {
    it('lists every post as a notice row, newest first, with no lead story', () => {
        const wrapper = mountPage(News, {
            props: {
                page: pagePayload({ title: 'Novosti' }),
                posts: [post(1), post(2, { demo: true }), post(3)],
                pagination: { current: 1, last: 2, prev: null, next: '/novosti?page=2' },
            },
        });

        const rows = wrapper.findAll('.fs-noticelist .fs-notice--row');
        expect(rows).toHaveLength(3);
        expect(rows[0]?.find('h3 a').attributes('href')).toBe('/novosti/vest-1');
        expect(wrapper.find('.fs-leadstory').exists()).toBe(false);
        expect(wrapper.find('[role="note"]').text()).toBe('news.demo_note');

        const pager = wrapper.find('nav.fs-pager');
        expect(pager.find('[aria-current="page"]').text()).toContain('pagination.status[current=1,last=2]');
        expect(pager.find('a[rel="next"]').attributes('href')).toBe('/novosti?page=2');
        expect(pager.find('a[rel="prev"]').exists()).toBe(false);
    });

    it('uses the brand tile for posts without a photo and the photo otherwise', () => {
        const wrapper = mountPage(News, {
            props: {
                page: pagePayload(),
                posts: [
                    post(4),
                    post(5, {
                        cover: {
                            id: 1,
                            src: '/storage/x-md.webp',
                            large: '/storage/x-lg.webp',
                            srcset: '',
                            alt: 'Sala',
                            caption: null,
                            width: 800,
                            height: 600,
                            credit: null,
                            demo: false,
                        },
                    }),
                ],
                pagination: { current: 2, last: 2, prev: '/novosti', next: null },
            },
        });

        const thumbs = wrapper.findAll('.fs-newsthumb');
        expect(thumbs[0]?.classes()).toContain('fs-newsthumb--brand');
        expect(thumbs[0]?.find('img').attributes('alt')).toBe('');
        expect(thumbs[1]?.classes()).not.toContain('fs-newsthumb--brand');
        expect(thumbs[1]?.find('img').attributes('src')).toBe('/storage/x-md.webp');
    });

    it('shows an empty state and no pager when there are no posts', () => {
        const wrapper = mountPage(News, { props: { page: pagePayload(), posts: [] } });

        expect(wrapper.text()).toContain('news.empty');
        expect(wrapper.find('nav.fs-pager').exists()).toBe(false);
    });
});

describe('News article', () => {
    it('renders the body with more notices and an all news link beside it', () => {
        const wrapper = mountPage(NewsShow, {
            props: {
                post: { ...post(7, { demo: true }), body: '<p>Prvi pasus</p><h2>Podnaslov</h2>' },
                more: [post(8), post(9), post(10), post(11), post(12)],
            },
        });

        expect(wrapper.find('h1').text()).toContain('Vest 7');
        expect(wrapper.find('h1 .fs-demo-badge').exists()).toBe(true);
        expect(wrapper.find('time').attributes('datetime')).toBe('2026-11-20');
        expect(wrapper.find('.fs-prose h2').text()).toBe('Podnaslov');
        expect(wrapper.findAll('.fs-noticepage__more .fs-notice')).toHaveLength(5);
        expect(wrapper.find('.fs-noticepage__aside > a.fs-btn').attributes('href')).toBe('/news');
        expect(wrapper.find('.fs-noticepage__figure .fs-newsthumb--brand').exists()).toBe(true);
    });
});
